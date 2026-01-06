<?php
session_start();
include 'db.php';

// Verificar autenticação e caixa aberto
if (!isset($_SESSION['usuario_id']) || !isset($_SESSION['caixa_id'])) {
    header("Location: nova_venda.php");
    exit();
}

$usuario_id = $_SESSION['usuario_id'];
$caixa_id = $_SESSION['caixa_id'];
$sessao_venda = $_GET['sessao'] ?? session_id();

// Verificar se caixa está aberto
$query = "SELECT * FROM caixas WHERE id = ? AND status = 'aberto'";
$stmt = $mysqli->prepare($query);
$stmt->bind_param("i", $caixa_id);
$stmt->execute();
$result = $stmt->get_result();
$caixa = $result->fetch_assoc();
$stmt->close();

if (!$caixa) {
    header("Location: abrir_caixa.php?redirecionar=venda");
    exit();
}

// Processar ações
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['adicionar_item'])) {
        // Adicionar item ao carrinho
        $produto_id = intval($_POST['produto_id']);
        $quantidade = floatval(str_replace(',', '.', $_POST['quantidade']));
        
        // Buscar produto
        $query = "SELECT * FROM produtos WHERE id = ? AND ativo = TRUE";
        $stmt = $mysqli->prepare($query);
        $stmt->bind_param("i", $produto_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $produto = $result->fetch_assoc();
        $stmt->close();
        
        if ($produto && $quantidade > 0) {
            if ($quantidade > $produto['quantidade_estoque']) {
                $_SESSION['erro'] = "Quantidade indisponível em estoque. Disponível: " . $produto['quantidade_estoque'];
            } else {
                // Verificar se item já existe no carrinho
                $query = "SELECT * FROM vendas_temp WHERE usuario_id = ? AND produto_id = ? AND sessao_id = ?";
                $stmt = $mysqli->prepare($query);
                $stmt->bind_param("iis", $usuario_id, $produto_id, $sessao_venda);
                $stmt->execute();
                $result = $stmt->get_result();
                
                if ($result->num_rows > 0) {
                    // Atualizar quantidade
                    $query = "UPDATE vendas_temp SET quantidade = quantidade + ?, 
                              subtotal = (quantidade + ?) * preco_unitario 
                              WHERE usuario_id = ? AND produto_id = ? AND sessao_id = ?";
                    $stmt = $mysqli->prepare($query);
                    $stmt->bind_param("ddiis", $quantidade, $quantidade, $usuario_id, $produto_id, $sessao_venda);
                } else {
                    // Inserir novo item
                    $query = "INSERT INTO vendas_temp (usuario_id, sessao_id, produto_id, quantidade, preco_unitario, subtotal) 
                              VALUES (?, ?, ?, ?, ?, ?)";
                    $stmt = $mysqli->prepare($query);
                    $subtotal = $quantidade * $produto['preco_venda'];
                    $stmt->bind_param("isiddd", $usuario_id, $sessao_venda, $produto_id, $quantidade, $produto['preco_venda'], $subtotal);
                }
                
                $stmt->execute();
                $stmt->close();
                
                $_SESSION['sucesso'] = "Produto adicionado ao carrinho!";
            }
        } else {
            $_SESSION['erro'] = "Produto não encontrado!";
        }
        
        header("Location: processar_venda.php?sessao=$sessao_venda");
        exit();
        
    } elseif (isset($_POST['remover_item'])) {
        // Remover item do carrinho
        $item_id = intval($_POST['item_id']);
        
        $query = "DELETE FROM vendas_temp WHERE id = ? AND usuario_id = ? AND sessao_id = ?";
        $stmt = $mysqli->prepare($query);
        $stmt->bind_param("iis", $item_id, $usuario_id, $sessao_venda);
        $stmt->execute();
        $stmt->close();
        
        $_SESSION['sucesso'] = "Item removido do carrinho!";
        header("Location: processar_venda.php?sessao=$sessao_venda");
        exit();
        
    } elseif (isset($_POST['atualizar_quantidade'])) {
        // Atualizar quantidade do item
        $item_id = intval($_POST['item_id']);
        $quantidade = floatval(str_replace(',', '.', $_POST['quantidade']));
        
        if ($quantidade > 0) {
            // Verificar estoque
            $query = "SELECT vt.produto_id, p.quantidade_estoque 
                      FROM vendas_temp vt 
                      JOIN produtos p ON vt.produto_id = p.id 
                      WHERE vt.id = ?";
            $stmt = $mysqli->prepare($query);
            $stmt->bind_param("i", $item_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $item = $result->fetch_assoc();
            $stmt->close();
            
            if ($item && $quantidade <= $item['quantidade_estoque']) {
                $query = "UPDATE vendas_temp SET quantidade = ?, 
                          subtotal = quantidade * preco_unitario 
                          WHERE id = ? AND usuario_id = ?";
                $stmt = $mysqli->prepare($query);
                $stmt->bind_param("dii", $quantidade, $item_id, $usuario_id);
                $stmt->execute();
                $stmt->close();
                
                $_SESSION['sucesso'] = "Quantidade atualizada!";
            } else {
                $_SESSION['erro'] = "Quantidade indisponível em estoque!";
            }
        }
        
        header("Location: processar_venda.php?sessao=$sessao_venda");
        exit();
        
    } elseif (isset($_POST['finalizar_venda'])) {
        // Finalizar venda
        $cliente_id = isset($_POST['cliente_id']) ? intval($_POST['cliente_id']) : null;
        $metodo_pagamento_id = intval($_POST['metodo_pagamento_id']);
        $desconto = floatval(str_replace(',', '.', $_POST['desconto'] ?? 0));
        $observacoes = trim($_POST['observacoes'] ?? '');
        
        // Iniciar transação
        $mysqli->begin_transaction();
        
        try {
            // Buscar itens do carrinho
            $query = "SELECT vt.*, p.quantidade_estoque as estoque_atual 
                      FROM vendas_temp vt 
                      JOIN produtos p ON vt.produto_id = p.id 
                      WHERE vt.usuario_id = ? AND vt.sessao_id = ?";
            $stmt = $mysqli->prepare($query);
            $stmt->bind_param("is", $usuario_id, $sessao_venda);
            $stmt->execute();
            $itens_carrinho = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmt->close();
            
            if (empty($itens_carrinho)) {
                throw new Exception("Nenhum item no carrinho!");
            }
            
            // Calcular total
            $total = 0;
            foreach ($itens_carrinho as $item) {
                $total += $item['subtotal'];
            }
            $total -= $desconto;
            
            // Verificar estoque
            foreach ($itens_carrinho as $item) {
                if ($item['quantidade'] > $item['estoque_atual']) {
                    throw new Exception("Produto '" . $item['produto_id'] . "' sem estoque suficiente!");
                }
            }
            
            // Gerar código da venda
            $codigo_venda = 'VEN' . date('Ymd') . str_pad(rand(1000, 9999), 4, '0', STR_PAD_LEFT);
            
            // Inserir venda
            $query = "INSERT INTO vendas (codigo, cliente_id, usuario_id, caixa_id, total, desconto, 
                      total_pago, metodo_pagamento_id, status, status_pagamento, observacoes) 
                      VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'concluida', 'pago', ?)";
            $stmt = $mysqli->prepare($query);
            $stmt->bind_param("siiidddis", $codigo_venda, $cliente_id, $usuario_id, $caixa_id, 
                             $total, $desconto, $total, $metodo_pagamento_id, $observacoes);
            $stmt->execute();
            $venda_id = $stmt->insert_id;
            $stmt->close();
            
            // Inserir itens da venda e atualizar estoque
            foreach ($itens_carrinho as $item) {
                // Inserir item da venda
                $query = "INSERT INTO itens_venda (venda_id, produto_id, quantidade, preco_unitario, subtotal) 
                          VALUES (?, ?, ?, ?, ?)";
                $stmt = $mysqli->prepare($query);
                $stmt->bind_param("iiddd", $venda_id, $item['produto_id'], $item['quantidade'], 
                                 $item['preco_unitario'], $item['subtotal']);
                $stmt->execute();
                $stmt->close();
                
                // Atualizar estoque do produto
                $query = "UPDATE produtos SET quantidade_estoque = quantidade_estoque - ? 
                          WHERE id = ?";
                $stmt = $mysqli->prepare($query);
                $stmt->bind_param("di", $item['quantidade'], $item['produto_id']);
                $stmt->execute();
                $stmt->close();
                
                // Registrar histórico de estoque
                $query = "INSERT INTO historico_estoque (produto_id, tipo, quantidade, 
                          quantidade_anterior, quantidade_atual, motivo, referencia_id, 
                          referencia_tipo, usuario_id) 
                          VALUES (?, 'saida', ?, ?, ?, 'Venda #$venda_id', ?, 'venda', ?)";
                $stmt = $mysqli->prepare($query);
                $nova_quantidade = $item['estoque_atual'] - $item['quantidade'];
                $stmt->bind_param("idddii", $item['produto_id'], $item['quantidade'], 
                                 $item['estoque_atual'], $nova_quantidade, $venda_id, $usuario_id);
                $stmt->execute();
                $stmt->close();
            }
            
            // Atualizar saldo do caixa
            $query = "UPDATE caixas SET saldo_atual = saldo_atual + ? WHERE id = ?";
            $stmt = $mysqli->prepare($query);
            $stmt->bind_param("di", $total, $caixa_id);
            $stmt->execute();
            $stmt->close();
            
            // Registrar movimentação no caixa
            $query = "INSERT INTO movimentacoes_caixa (caixa_id, tipo, valor, descricao, 
                      metodo_pagamento_id, venda_id, usuario_id) 
                      VALUES (?, 'entrada', ?, ?, ?, ?, ?)";
            $stmt = $mysqli->prepare($query);
            $descricao = "Venda #$codigo_venda";
            $stmt->bind_param("idsdii", $caixa_id, $total, $descricao, $metodo_pagamento_id, $venda_id, $usuario_id);
            $stmt->execute();
            $stmt->close();
            
            // Limpar carrinho
            $query = "DELETE FROM vendas_temp WHERE usuario_id = ? AND sessao_id = ?";
            $stmt = $mysqli->prepare($query);
            $stmt->bind_param("is", $usuario_id, $sessao_venda);
            $stmt->execute();
            $stmt->close();
            
            // Commit transação
            $mysqli->commit();
            
            $_SESSION['venda_concluida'] = [
                'id' => $venda_id,
                'codigo' => $codigo_venda,
                'total' => $total,
                'data' => date('d/m/Y H:i')
            ];
            
            header("Location: recibo_venda.php?id=$venda_id");
            exit();
            
        } catch (Exception $e) {
            $mysqli->rollback();
            $_SESSION['erro'] = "Erro ao finalizar venda: " . $e->getMessage();
            header("Location: processar_venda.php?sessao=$sessao_venda");
            exit();
        }
    }
}

// Buscar itens do carrinho
$query = "SELECT vt.*, p.nome as produto_nome, p.codigo_barras, p.tipo_quantidade
          FROM vendas_temp vt 
          JOIN produtos p ON vt.produto_id = p.id 
          WHERE vt.usuario_id = ? AND vt.sessao_id = ?
          ORDER BY vt.data_adicao DESC";
$stmt = $mysqli->prepare($query);
$stmt->bind_param("is", $usuario_id, $sessao_venda);
$stmt->execute();
$itens_carrinho = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Calcular total do carrinho
$total_carrinho = 0;
foreach ($itens_carrinho as $item) {
    $total_carrinho += $item['subtotal'];
}

// Buscar clientes
$clientes = [];
$query = "SELECT id, nome, documento FROM clientes WHERE ativo = TRUE ORDER BY nome";
$result = $mysqli->query($query);
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $clientes[] = $row;
    }
}

// Buscar métodos de pagamento
$metodos_pagamento = [];
$query = "SELECT id, nome, taxa FROM metodos_pagamento WHERE ativo = TRUE ORDER BY nome";
$result = $mysqli->query($query);
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $metodos_pagamento[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Processar Venda - Sistema de Caixa</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            overflow: hidden;
        }

        .header {
            background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%);
            color: white;
            padding: 25px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: relative;
        }

        .header h1 {
            font-size: 28px;
            font-weight: 700;
        }

        .header-info {
            text-align: right;
        }

        .header-info .caixa {
            font-size: 18px;
            font-weight: 600;
            margin-bottom: 5px;
        }

        .header-info .usuario {
            font-size: 14px;
            opacity: 0.9;
        }

        .back-button {
            position: absolute;
            left: 30px;
            top: 50%;
            transform: translateY(-50%);
            background: rgba(255,255,255,0.2);
            border: none;
            color: white;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.3s;
        }

        .back-button:hover {
            background: rgba(255,255,255,0.3);
            transform: translateY(-50%) scale(1.1);
        }

        .main-content {
            display: grid;
            grid-template-columns: 1fr 400px;
            min-height: 700px;
        }

        .products-section {
            padding: 30px;
            border-right: 1px solid #e5e7eb;
        }

        .products-section h2 {
            font-size: 22px;
            color: #1f2937;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .products-section h2 i {
            color: #4f46e5;
        }

        .search-container {
            margin-bottom: 25px;
            position: relative;
        }

        .search-container input {
            width: 100%;
            padding: 15px 50px 15px 20px;
            border: 2px solid #e5e7eb;
            border-radius: 12px;
            font-size: 16px;
            transition: all 0.3s;
        }

        .search-container input:focus {
            outline: none;
            border-color: #4f46e5;
            box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.1);
        }

        .search-container button {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            background: #4f46e5;
            border: none;
            color: white;
            width: 35px;
            height: 35px;
            border-radius: 8px;
            cursor: pointer;
        }

        .products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 20px;
            max-height: 500px;
            overflow-y: auto;
            padding: 5px;
        }

        .product-card {
            background: white;
            border-radius: 15px;
            padding: 20px;
            border: 2px solid #f3f4f6;
            transition: all 0.3s;
            cursor: pointer;
            position: relative;
        }

        .product-card:hover {
            border-color: #4f46e5;
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        }

        .product-card.best-seller::before {
            content: '🔥';
            position: absolute;
            top: -10px;
            right: -10px;
            background: #f59e0b;
            color: white;
            width: 30px;
            height: 30px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
        }

        .product-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 15px;
        }

        .product-name {
            font-size: 16px;
            font-weight: 600;
            color: #1f2937;
            line-height: 1.4;
        }

        .product-price {
            font-size: 20px;
            font-weight: 700;
            color: #059669;
            white-space: nowrap;
        }

        .product-details {
            color: #6b7280;
            font-size: 14px;
            margin-bottom: 20px;
        }

        .product-actions {
            display: flex;
            gap: 10px;
        }

        .quantity-input {
            flex: 1;
            padding: 10px;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            text-align: center;
            font-size: 16px;
        }

        .add-button {
            background: #4f46e5;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.3s;
        }

        .add-button:hover {
            background: #4338ca;
        }

        .cart-section {
            background: #f9fafb;
            padding: 30px;
            display: flex;
            flex-direction: column;
        }

        .cart-section h2 {
            font-size: 22px;
            color: #1f2937;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .cart-section h2 i {
            color: #4f46e5;
        }

        .cart-items {
            flex: 1;
            overflow-y: auto;
            max-height: 400px;
            margin-bottom: 20px;
        }

        .cart-item {
            background: white;
            padding: 15px;
            border-radius: 12px;
            margin-bottom: 15px;
            border: 1px solid #e5e7eb;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .cart-item-info h4 {
            font-size: 15px;
            color: #1f2937;
            margin-bottom: 5px;
        }

        .cart-item-info p {
            color: #6b7280;
            font-size: 14px;
        }

        .cart-item-actions {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .cart-item-quantity {
            width: 60px;
            padding: 5px;
            text-align: center;
            border: 1px solid #d1d5db;
            border-radius: 6px;
        }

        .remove-button {
            background: #ef4444;
            color: white;
            border: none;
            width: 30px;
            height: 30px;
            border-radius: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
        }

        .cart-summary {
            background: white;
            padding: 25px;
            border-radius: 15px;
            border: 2px solid #e5e7eb;
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 15px;
            font-size: 16px;
        }

        .summary-row.total {
            font-size: 24px;
            font-weight: 700;
            color: #059669;
            border-top: 2px solid #e5e7eb;
            padding-top: 15px;
            margin-top: 15px;
        }

        .payment-form {
            margin-top: 25px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            color: #4b5563;
            font-size: 14px;
            margin-bottom: 8px;
            font-weight: 500;
        }

        .form-group select, .form-group input {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e5e7eb;
            border-radius: 10px;
            font-size: 16px;
            transition: all 0.3s;
        }

        .form-group select:focus, .form-group input:focus {
            outline: none;
            border-color: #4f46e5;
            box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.1);
        }

        .checkout-button {
            width: 100%;
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
            border: none;
            padding: 20px;
            border-radius: 12px;
            font-size: 18px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .checkout-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(16, 185, 129, 0.3);
        }

        .empty-cart {
            text-align: center;
            padding: 40px 20px;
            color: #9ca3af;
        }

        .empty-cart i {
            font-size: 60px;
            margin-bottom: 20px;
            opacity: 0.5;
        }

        .toast {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 15px 25px;
            border-radius: 10px;
            color: white;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 10px;
            animation: slideIn 0.3s ease;
            z-index: 1000;
        }

        .toast.success {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
        }

        .toast.error {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateX(100%);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        @media (max-width: 1024px) {
            .main-content {
                grid-template-columns: 1fr;
            }
            
            .products-section {
                border-right: none;
                border-bottom: 1px solid #e5e7eb;
            }
        }

        @media (max-width: 768px) {
            body {
                padding: 10px;
            }
            
            .header h1 {
                font-size: 22px;
            }
            
            .products-grid {
                grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            }
            
            .back-button {
                position: relative;
                left: 0;
                margin-bottom: 15px;
            }
            
            .header {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <button class="back-button" onclick="window.history.back()">
                <i class="fas fa-arrow-left"></i>
            </button>
            <h1><i class="fas fa-cash-register"></i> Processar Venda</h1>
            <div class="header-info">
                <div class="caixa">Caixa: #<?= $caixa['nome'] ?></div>
                <div class="usuario">Operador: <?= $_SESSION['nome'] ?? 'Usuário' ?></div>
            </div>
        </div>
        
        <div class="main-content">
            <div class="products-section">
                <h2><i class="fas fa-boxes"></i> Produtos Disponíveis</h2>
                
                <div class="search-container">
                    <input type="text" id="productSearch" placeholder="Buscar produtos por nome ou código..." autocomplete="off">
                    <button onclick="searchProducts()">
                        <i class="fas fa-search"></i>
                    </button>
                </div>
                
                <div class="products-grid" id="productsList">
                    <!-- Produtos serão carregados via JavaScript -->
                </div>
            </div>
            
            <div class="cart-section">
                <h2><i class="fas fa-shopping-cart"></i> Carrinho de Compras</h2>
                
                <div class="cart-items" id="cartItems">
                    <?php if (empty($itens_carrinho)): ?>
                        <div class="empty-cart">
                            <i class="fas fa-shopping-cart"></i>
                            <p>Carrinho vazio</p>
                            <p class="text-muted">Adicione produtos para continuar</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($itens_carrinho as $item): ?>
                            <div class="cart-item" id="cartItem-<?= $item['id'] ?>">
                                <div class="cart-item-info">
                                    <h4><?= htmlspecialchars($item['produto_nome']) ?></h4>
                                    <p><?= number_format($item['preco_unitario'], 2, ',', '.') ?> × <?= $item['quantidade'] ?> <?= $item['tipo_quantidade'] ?></p>
                                    <p class="text-success">Subtotal: MZN <?= number_format($item['subtotal'], 2, ',', '.') ?></p>
                                </div>
                                <div class="cart-item-actions">
                                    <input type="number" class="cart-item-quantity" value="<?= $item['quantidade'] ?>" 
                                           min="0.001" step="0.001" onchange="updateQuantity(<?= $item['id'] ?>, this.value)">
                                    <button class="remove-button" onclick="removeItem(<?= $item['id'] ?>)">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                
                <div class="cart-summary">
                    <div class="summary-row">
                        <span>Subtotal:</span>
                        <span id="subtotal">MZN <?= number_format($total_carrinho, 2, ',', '.') ?></span>
                    </div>
                    
                    <form method="POST" action="processar_venda.php?sessao=<?= $sessao_venda ?>" id="checkoutForm">
                        <div class="form-group">
                            <label for="desconto">Desconto (MZN)</label>
                            <input type="number" id="desconto" name="desconto" min="0" step="0.01" 
                                   value="0" oninput="calcularTotal()">
                        </div>
                        
                        <div class="form-group">
                            <label for="cliente_id">Cliente</label>
                            <select id="cliente_id" name="cliente_id">
                                <option value="">Consumidor Final</option>
                                <?php foreach ($clientes as $cliente): ?>
                                    <option value="<?= $cliente['id'] ?>">
                                        <?= htmlspecialchars($cliente['nome']) ?> (<?= $cliente['documento'] ?? 'N/A' ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="metodo_pagamento_id">Método de Pagamento</label>
                            <select id="metodo_pagamento_id" name="metodo_pagamento_id" required>
                                <option value="">Selecione...</option>
                                <?php foreach ($metodos_pagamento as $metodo): ?>
                                    <option value="<?= $metodo['id'] ?>" data-taxa="<?= $metodo['taxa'] ?>">
                                        <?= htmlspecialchars($metodo['nome']) ?> 
                                        <?php if ($metodo['taxa'] > 0): ?>(Taxa: <?= $metodo['taxa'] ?>%)<?php endif; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="observacoes">Observações</label>
                            <input type="text" id="observacoes" name="observacoes" placeholder="Observações da venda...">
                        </div>
                        
                        <div class="summary-row total" id="totalDisplay">
                            <span>Total:</span>
                            <span>MZN <?= number_format($total_carrinho, 2, ',', '.') ?></span>
                        </div>
                        
                        <button type="submit" name="finalizar_venda" class="checkout-button" 
                                <?= empty($itens_carrinho) ? 'disabled' : '' ?>>
                            <i class="fas fa-check-circle"></i>
                            FINALIZAR VENDA
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    
    <?php if (isset($_SESSION['sucesso'])): ?>
        <div class="toast success" id="successToast">
            <i class="fas fa-check-circle"></i>
            <?= $_SESSION['sucesso'] ?>
        </div>
        <?php unset($_SESSION['sucesso']); ?>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['erro'])): ?>
        <div class="toast error" id="errorToast">
            <i class="fas fa-exclamation-circle"></i>
            <?= $_SESSION['erro'] ?>
        </div>
        <?php unset($_SESSION['erro']); ?>
    <?php endif; ?>
    
    <script>
        // Carregar produtos via AJAX
        function loadProducts(search = '') {
            fetch(`ajax/buscar_produtos.php?termo=${encodeURIComponent(search)}`)
                .then(response => response.json())
                .then(data => {
                    const productsList = document.getElementById('productsList');
                    
                    if (data.success && data.produtos.length > 0) {
                        productsList.innerHTML = '';
                        
                        data.produtos.forEach(produto => {
                            const productCard = document.createElement('div');
                            productCard.className = 'product-card';
                            productCard.innerHTML = `
                                <div class="product-header">
                                    <h3 class="product-name">${produto.nome}</h3>
                                    <div class="product-price">MZN ${parseFloat(produto.preco_venda).toLocaleString('pt-BR', {minimumFractionDigits: 2})}</div>
                                </div>
                                <div class="product-details">
                                    <p>Estoque: ${produto.quantidade_estoque} ${produto.tipo_quantidade}</p>
                                    <p>Código: ${produto.codigo_barras || 'N/A'}</p>
                                </div>
                                <div class="product-actions">
                                    <input type="number" class="quantity-input" value="1" min="0.001" step="0.001" 
                                           id="qty-${produto.id}" placeholder="Qtd">
                                    <button class="add-button" onclick="addToCart(${produto.id})">
                                        <i class="fas fa-plus"></i> Adicionar
                                    </button>
                                </div>
                            `;
                            productsList.appendChild(productCard);
                        });
                    } else {
                        productsList.innerHTML = `
                            <div style="grid-column: 1 / -1; text-align: center; padding: 40px; color: #6b7280;">
                                <i class="fas fa-search" style="font-size: 48px; margin-bottom: 20px;"></i>
                                <p>Nenhum produto encontrado</p>
                            </div>
                        `;
                    }
                })
                .catch(error => {
                    console.error('Erro ao carregar produtos:', error);
                });
        }
        
        // Adicionar produto ao carrinho
        function addToCart(produtoId) {
            const quantidade = document.getElementById(`qty-${produtoId}`).value;
            
            if (!quantidade || parseFloat(quantidade) <= 0) {
                showToast('Informe uma quantidade válida', 'error');
                return;
            }
            
            const formData = new FormData();
            formData.append('adicionar_item', '1');
            formData.append('produto_id', produtoId);
            formData.append('quantidade', quantidade.replace('.', ','));
            
            fetch('processar_venda.php?sessao=<?= $sessao_venda ?>', {
                method: 'POST',
                body: formData
            })
            .then(response => {
                if (response.ok) {
                    window.location.reload();
                }
            });
        }
        
        // Remover item do carrinho
        function removeItem(itemId) {
            if (confirm('Remover este item do carrinho?')) {
                const formData = new FormData();
                formData.append('remover_item', '1');
                formData.append('item_id', itemId);
                
                fetch('processar_venda.php?sessao=<?= $sessao_venda ?>', {
                    method: 'POST',
                    body: formData
                })
                .then(response => {
                    if (response.ok) {
                        window.location.reload();
                    }
                });
            }
        }
        
        // Atualizar quantidade do item
        function updateQuantity(itemId, quantidade) {
            if (quantidade <= 0) {
                removeItem(itemId);
                return;
            }
            
            const formData = new FormData();
            formData.append('atualizar_quantidade', '1');
            formData.append('item_id', itemId);
            formData.append('quantidade', quantidade.replace('.', ','));
            
            fetch('processar_venda.php?sessao=<?= $sessao_venda ?>', {
                method: 'POST',
                body: formData
            })
            .then(response => {
                if (response.ok) {
                    window.location.reload();
                }
            });
        }
        
        // Calcular total com desconto
        function calcularTotal() {
            const subtotal = <?= $total_carrinho ?>;
            const desconto = parseFloat(document.getElementById('desconto').value) || 0;
            const total = subtotal - desconto;
            
            document.getElementById('totalDisplay').innerHTML = `
                <span>Total:</span>
                <span>MZN ${total.toLocaleString('pt-BR', {minimumFractionDigits: 2})}</span>
            `;
        }
        
        // Buscar produtos
        function searchProducts() {
            const searchTerm = document.getElementById('productSearch').value;
            loadProducts(searchTerm);
        }
        
        // Mostrar toast
        function showToast(message, type = 'success') {
            const toast = document.createElement('div');
            toast.className = `toast ${type}`;
            toast.innerHTML = `
                <i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-circle'}"></i>
                ${message}
            `;
            
            document.body.appendChild(toast);
            
            setTimeout(() => {
                toast.style.animation = 'slideOut 0.3s ease';
                setTimeout(() => toast.remove(), 300);
            }, 3000);
        }
        
        // Remover toasts automáticos
        setTimeout(() => {
            const toasts = document.querySelectorAll('.toast');
            toasts.forEach(toast => {
                toast.style.animation = 'slideOut 0.3s ease';
                setTimeout(() => toast.remove(), 300);
            });
        }, 5000);
        
        // Carregar produtos ao iniciar
        document.addEventListener('DOMContentLoaded', function() {
            loadProducts();
            
            // Adicionar listener para busca em tempo real
            document.getElementById('productSearch').addEventListener('input', function() {
                searchProducts();
            });
            
            // Adicionar listener para tecla Enter
            document.getElementById('productSearch').addEventListener('keypress', function(e) {
                if (e.key === 'Enter') {
                    searchProducts();
                }
            });
        });
        
        // Atalhos de teclado
        document.addEventListener('keydown', function(e) {
            // Ctrl + F - Focar na busca
            if (e.ctrlKey && e.key === 'f') {
                e.preventDefault();
                document.getElementById('productSearch').focus();
            }
            
            // F2 - Finalizar venda
            if (e.key === 'F2' && !document.querySelector('.checkout-button').disabled) {
                document.querySelector('.checkout-button').click();
            }
            
            // Esc - Limpar busca
            if (e.key === 'Escape') {
                document.getElementById('productSearch').value = '';
                searchProducts();
            }
        });
    </script>
</body>
</html>