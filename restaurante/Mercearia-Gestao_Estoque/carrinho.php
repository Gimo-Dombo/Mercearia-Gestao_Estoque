<?php
// carrinho.php - Sistema de Carrinho de Compras
session_start();
require_once 'db.php';

// Verificar se o usuário está logado
if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php?redirect=carrinho.php");
    exit();
}

$usuario_id = $_SESSION['usuario_id'];

// Obter configurações da mercearia
$config_result = $mysqli->query("SELECT nome_mercearia, telefone, endereco, moeda, logo_path FROM configuracoes LIMIT 1");
$config = $config_result->fetch_assoc();
$nome_mercearia = $config['nome_mercearia'] ?? 'Mercearia Excelência';
$telefone_mercearia = $config['telefone'] ?? '';
$endereco_mercearia = $config['endereco'] ?? '';
$moeda = $config['moeda'] ?? 'MZN';
$logo_mercearia = $config['logo_path'] ?? '';

// Inicializar carrinho se não existir
if (!isset($_SESSION['carrinho'])) {
    $_SESSION['carrinho'] = [];
}

// Processar ações do carrinho
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = $_POST['acao'] ?? '';
    $produto_id = $_POST['produto_id'] ?? '';
    $quantidade = $_POST['quantidade'] ?? 1;
    
    switch ($acao) {
        case 'adicionar':
            // Verificar se o produto existe e tem estoque
            $sql = "SELECT id, nome, preco_venda, quantidade_estoque, imagem FROM produtos WHERE id = ? AND ativo = 1";
            $stmt = $mysqli->prepare($sql);
            $stmt->bind_param("i", $produto_id);
            $stmt->execute();
            $produto = $stmt->get_result()->fetch_assoc();
            
            if ($produto && $quantidade > 0 && $quantidade <= $produto['quantidade_estoque']) {
                // Verificar se o produto já está no carrinho
                $produto_encontrado = false;
                foreach ($_SESSION['carrinho'] as &$item) {
                    if ($item['produto_id'] == $produto_id) {
                        $nova_quantidade = $item['quantidade'] + $quantidade;
                        if ($nova_quantidade <= $produto['quantidade_estoque']) {
                            $item['quantidade'] = $nova_quantidade;
                            $_SESSION['success_message'] = "Quantidade atualizada no carrinho!";
                        } else {
                            $_SESSION['error_message'] = "Quantidade solicitada excede o estoque disponível.";
                        }
                        $produto_encontrado = true;
                        break;
                    }
                }
                
                // Se não encontrou, adicionar novo item
                if (!$produto_encontrado) {
                    $_SESSION['carrinho'][] = [
                        'produto_id' => $produto_id,
                        'quantidade' => $quantidade,
                        'preco_unitario' => $produto['preco_venda'],
                        'nome' => $produto['nome'],
                        'imagem' => $produto['imagem']
                    ];
                    $_SESSION['success_message'] = "Produto adicionado ao carrinho!";
                }
            } else {
                $_SESSION['error_message'] = "Produto não encontrado ou quantidade inválida.";
            }
            break;
            
        case 'atualizar':
            $novas_quantidades = $_POST['quantidades'] ?? [];
            
            foreach ($novas_quantidades as $index => $nova_quantidade) {
                if (isset($_SESSION['carrinho'][$index])) {
                    $produto_id = $_SESSION['carrinho'][$index]['produto_id'];
                    
                    // Verificar estoque
                    $sql = "SELECT quantidade_estoque FROM produtos WHERE id = ?";
                    $stmt = $mysqli->prepare($sql);
                    $stmt->bind_param("i", $produto_id);
                    $stmt->execute();
                    $estoque = $stmt->get_result()->fetch_assoc()['quantidade_estoque'];
                    
                    if ($nova_quantidade > 0 && $nova_quantidade <= $estoque) {
                        $_SESSION['carrinho'][$index]['quantidade'] = $nova_quantidade;
                    } elseif ($nova_quantidade == 0) {
                        // Remover item se quantidade for zero
                        unset($_SESSION['carrinho'][$index]);
                    }
                }
            }
            // Reindexar array
            $_SESSION['carrinho'] = array_values($_SESSION['carrinho']);
            $_SESSION['success_message'] = "Carrinho atualizado!";
            break;
            
        case 'remover':
            $index = $_POST['index'] ?? '';
            if (isset($_SESSION['carrinho'][$index])) {
                unset($_SESSION['carrinho'][$index]);
                // Reindexar array
                $_SESSION['carrinho'] = array_values($_SESSION['carrinho']);
                $_SESSION['success_message'] = "Produto removido do carrinho!";
            }
            break;
            
        case 'limpar':
            $_SESSION['carrinho'] = [];
            $_SESSION['success_message'] = "Carrinho limpo!";
            break;
    }
    
    header("Location: carrinho.php");
    exit();
}

// Obter informações completas dos produtos no carrinho
$carrinho_completo = [];
$subtotal = 0;
$total_itens = 0;

foreach ($_SESSION['carrinho'] as $index => $item) {
    $sql = "SELECT p.*, c.nome as categoria_nome 
            FROM produtos p 
            LEFT JOIN categorias c ON p.categoria_id = c.id 
            WHERE p.id = ? AND p.ativo = 1";
    $stmt = $mysqli->prepare($sql);
    $stmt->bind_param("i", $item['produto_id']);
    $stmt->execute();
    $produto = $stmt->get_result()->fetch_assoc();
    
    if ($produto) {
        $preco_unitario = $item['preco_unitario'];
        $preco_total = $preco_unitario * $item['quantidade'];
        $subtotal += $preco_total;
        $total_itens += $item['quantidade'];
        
        $carrinho_completo[] = [
            'index' => $index,
            'produto_id' => $produto['id'],
            'nome' => $produto['nome'],
            'imagem' => $produto['imagem'],
            'categoria' => $produto['categoria_nome'],
            'preco_unitario' => $preco_unitario,
            'quantidade' => $item['quantidade'],
            'preco_total' => $preco_total,
            'estoque' => $produto['quantidade_estoque'],
            'unidade_medida' => $produto['unidade_medida']
        ];
    }
}

// Calcular totais
$taxa_entrega = 50.00; // Taxa fixa de entrega
$desconto = 0;
$total = $subtotal + $taxa_entrega - $desconto;

// Obter endereço do cliente se existir
$endereco_cliente = null;
$sql_cliente = "SELECT endereco FROM clientes WHERE id IN (SELECT cliente_id FROM usuarios WHERE id = ?)";
$stmt = $mysqli->prepare($sql_cliente);
$stmt->bind_param("i", $usuario_id);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows > 0) {
    $endereco_cliente = $result->fetch_assoc()['endereco'];
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Carrinho de Compras - <?php echo $nome_mercearia; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --azul-principal: #1e88e5;
            --azul-escuro: #0d47a1;
            --azul-claro: #bbdefb;
            --branco: #ffffff;
            --cinza-claro: #f5f5f5;
            --cinza-escuro: #424242;
            --verde: #4caf50;
            --vermelho: #f44336;
            --laranja: #ff9800;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background-color: #f8f9fa;
            color: var(--cinza-escuro);
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 15px;
        }
        
        /* Header */
        header {
            background: linear-gradient(135deg, var(--azul-principal), var(--azul-escuro));
            color: var(--branco);
            padding: 15px 0;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .logo {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 24px;
            font-weight: bold;
        }
        
        .logo-img {
            width: 50px;
            height: 50px;
            border-radius: 8px;
            object-fit: cover;
        }
        
        .user-actions {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
        }
        
        .btn-primary {
            background: var(--branco);
            color: var(--azul-principal);
        }
        
        .btn-primary:hover {
            background: #f8f9fa;
            transform: translateY(-2px);
        }
        
        .btn-secondary {
            background: transparent;
            color: var(--branco);
            border: 2px solid var(--branco);
        }
        
        .btn-secondary:hover {
            background: rgba(255,255,255,0.1);
        }
        
        .btn-success {
            background: var(--verde);
            color: var(--branco);
        }
        
        .btn-success:hover {
            background: #388e3c;
        }
        
        .btn-danger {
            background: var(--vermelho);
            color: var(--branco);
        }
        
        .btn-danger:hover {
            background: #d32f2f;
        }
        
        .btn-large {
            padding: 15px 30px;
            font-size: 16px;
        }
        
        /* Breadcrumb */
        .breadcrumb {
            padding: 15px 0;
            margin-bottom: 20px;
            font-size: 14px;
            color: #666;
        }
        
        .breadcrumb a {
            color: var(--azul-principal);
            text-decoration: none;
        }
        
        .breadcrumb a:hover {
            text-decoration: underline;
        }
        
        /* Page Title */
        .page-title {
            text-align: center;
            margin: 30px 0;
            color: var(--azul-escuro);
        }
        
        .page-title i {
            font-size: 2.5rem;
            margin-bottom: 15px;
            display: block;
        }
        
        /* Cart Content */
        .cart-container {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 30px;
            margin-bottom: 50px;
        }
        
        @media (max-width: 968px) {
            .cart-container {
                grid-template-columns: 1fr;
            }
        }
        
        /* Cart Items */
        .cart-items {
            background: var(--branco);
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
        }
        
        .cart-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid var(--cinza-claro);
        }
        
        .cart-title {
            font-size: 1.5rem;
            color: var(--azul-escuro);
        }
        
        .cart-count {
            color: var(--cinza-escuro);
            font-weight: 600;
        }
        
        .empty-cart {
            text-align: center;
            padding: 40px 20px;
        }
        
        .empty-cart i {
            font-size: 4rem;
            color: var(--azul-claro);
            margin-bottom: 20px;
        }
        
        .empty-cart h3 {
            color: var(--azul-escuro);
            margin-bottom: 15px;
        }
        
        .empty-cart p {
            color: var(--cinza-escuro);
            margin-bottom: 25px;
        }
        
        /* Cart Item */
        .cart-item {
            display: grid;
            grid-template-columns: 100px 1fr auto;
            gap: 20px;
            padding: 20px 0;
            border-bottom: 1px solid var(--cinza-claro);
        }
        
        .cart-item:last-child {
            border-bottom: none;
        }
        
        .cart-item-image {
            width: 100px;
            height: 100px;
            object-fit: contain;
            border-radius: 8px;
            background: var(--cinza-claro);
            padding: 10px;
        }
        
        .cart-item-placeholder {
            width: 100px;
            height: 100px;
            background: linear-gradient(45deg, var(--azul-claro), #e3f2fd);
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--azul-principal);
            font-size: 1.5rem;
        }
        
        .cart-item-info {
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        
        .cart-item-name {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--azul-escuro);
            margin-bottom: 5px;
        }
        
        .cart-item-category {
            color: var(--azul-principal);
            font-size: 0.9rem;
            margin-bottom: 10px;
        }
        
        .cart-item-price {
            font-weight: bold;
            color: var(--verde);
            font-size: 1.1rem;
        }
        
        .cart-item-actions {
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            align-items: flex-end;
        }
        
        .quantity-controls {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .quantity-btn {
            width: 35px;
            height: 35px;
            border: 2px solid var(--azul-principal);
            background: white;
            border-radius: 6px;
            font-size: 16px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .quantity-input {
            width: 50px;
            height: 35px;
            border: 2px solid #ddd;
            border-radius: 6px;
            text-align: center;
            font-size: 14px;
            font-weight: bold;
        }
        
        .remove-btn {
            background: none;
            border: none;
            color: var(--vermelho);
            cursor: pointer;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .remove-btn:hover {
            text-decoration: underline;
        }
        
        /* Cart Summary */
        .cart-summary {
            background: var(--branco);
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            height: fit-content;
            position: sticky;
            top: 20px;
        }
        
        .summary-title {
            font-size: 1.3rem;
            color: var(--azul-escuro);
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid var(--cinza-claro);
        }
        
        .summary-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 15px;
        }
        
        .summary-label {
            color: var(--cinza-escuro);
        }
        
        .summary-value {
            font-weight: 600;
        }
        
        .summary-total {
            display: flex;
            justify-content: space-between;
            font-size: 1.2rem;
            font-weight: bold;
            color: var(--azul-escuro);
            margin: 20px 0;
            padding-top: 15px;
            border-top: 2px solid var(--cinza-claro);
        }
        
        .summary-actions {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        
        /* Checkout Form */
        .checkout-form {
            margin-top: 25px;
            padding-top: 20px;
            border-top: 2px solid var(--cinza-claro);
        }
        
        .form-group {
            margin-bottom: 15px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--azul-escuro);
        }
        
        .form-control {
            width: 100%;
            padding: 12px;
            border: 2px solid #e9ecef;
            border-radius: 6px;
            font-size: 14px;
        }
        
        textarea.form-control {
            min-height: 80px;
            resize: vertical;
        }
        
        /* Alertas */
        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        
        .alert-success {
            background: #e8f5e9;
            color: #2e7d32;
            border: 1px solid #a5d6a7;
        }
        
        .alert-danger {
            background: #ffebee;
            color: #c62828;
            border: 1px solid #ef9a9a;
        }
        
        .alert-info {
            background: #e3f2fd;
            color: #1565c0;
            border: 1px solid #90caf9;
        }
        
        /* Continue Shopping */
        .continue-shopping {
            text-align: center;
            margin: 30px 0;
        }
        
        /* Footer */
        footer {
            background: var(--azul-escuro);
            color: var(--branco);
            padding: 50px 0 20px;
            margin-top: 50px;
        }
        
        .footer-content {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 30px;
            margin-bottom: 30px;
        }
        
        .footer-section h3 {
            font-size: 1.3rem;
            margin-bottom: 20px;
            color: var(--azul-claro);
        }
        
        .footer-section p {
            margin-bottom: 10px;
        }
        
        .footer-section a {
            color: var(--branco);
            text-decoration: none;
        }
        
        .footer-section a:hover {
            text-decoration: underline;
        }
        
        .social-links {
            display: flex;
            gap: 15px;
            margin-top: 15px;
        }
        
        .social-link {
            width: 40px;
            height: 40px;
            background: rgba(255,255,255,0.1);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: background 0.3s ease;
        }
        
        .social-link:hover {
            background: var(--azul-principal);
        }
        
        .footer-bottom {
            text-align: center;
            padding-top: 20px;
            border-top: 1px solid rgba(255,255,255,0.1);
        }
        
        /* Responsivo */
        @media (max-width: 768px) {
            .header-content {
                flex-direction: column;
                gap: 15px;
            }
            
            .cart-item {
                grid-template-columns: 1fr;
                text-align: center;
                gap: 15px;
            }
            
            .cart-item-actions {
                align-items: center;
            }
            
            .quantity-controls {
                justify-content: center;
            }
            
            .summary-actions {
                flex-direction: column;
            }
            
            .btn {
                width: 100%;
                justify-content: center;
            }
        }
        
        @media (max-width: 480px) {
            .cart-header {
                flex-direction: column;
                gap: 10px;
                text-align: center;
            }
            
            .page-title h1 {
                font-size: 1.5rem;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header>
        <div class="container">
            <div class="header-content">
                <div class="logo">
                    <?php if (!empty($logo_mercearia)): ?>
                        <img src="<?php echo $logo_mercearia; ?>" alt="<?php echo $nome_mercearia; ?>" class="logo-img">
                    <?php else: ?>
                        <i class="fas fa-store"></i>
                    <?php endif; ?>
                    <span><?php echo $nome_mercearia; ?></span>
                </div>
                
                <div class="user-actions">
                    <a href="index.php" class="btn btn-primary">
                        <i class="fas fa-home"></i> Início
                    </a>
                    <a href="produtos.php" class="btn btn-secondary">
                        <i class="fas fa-box"></i> Produtos
                    </a>
                    <?php if (isset($_SESSION['usuario_id'])): ?>
                        <a href="logout.php" class="btn btn-secondary">
                            <i class="fas fa-sign-out-alt"></i> Sair
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="container">
        <!-- Breadcrumb -->
        <div class="breadcrumb">
            <a href="index.php">Home</a> > 
            <span>Carrinho de Compras</span>
        </div>

        <!-- Page Title -->
        <div class="page-title">
            <i class="fas fa-shopping-cart"></i>
            <h1>Meu Carrinho de Compras</h1>
            <p>Revise seus produtos antes de finalizar o pedido</p>
        </div>

        <!-- Mensagens de feedback -->
        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="alert alert-success">
                <?php echo $_SESSION['success_message']; unset($_SESSION['success_message']); ?>
            </div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error_message'])): ?>
            <div class="alert alert-danger">
                <?php echo $_SESSION['error_message']; unset($_SESSION['error_message']); ?>
            </div>
        <?php endif; ?>

        <div class="cart-container">
            <!-- Cart Items -->
            <div class="cart-items">
                <div class="cart-header">
                    <h2 class="cart-title">Itens no Carrinho</h2>
                    <span class="cart-count"><?php echo $total_itens; ?> item(s)</span>
                </div>
                
                <?php if (count($carrinho_completo) === 0): ?>
                    <div class="empty-cart">
                        <i class="fas fa-shopping-cart"></i>
                        <h3>Seu carrinho está vazio</h3>
                        <p>Adicione produtos incríveis ao seu carrinho e aproveite nossas ofertas!</p>
                        <a href="index.php" class="btn btn-primary">
                            <i class="fas fa-shopping-bag"></i> Continuar Comprando
                        </a>
                    </div>
                <?php else: ?>
                    <form method="POST" id="cart-form">
                        <input type="hidden" name="acao" value="atualizar">
                        
                        <?php foreach ($carrinho_completo as $item): ?>
                            <div class="cart-item">
                                <div>
                                    <?php if (!empty($item['imagem'])): ?>
                                        <img src="<?php echo $item['imagem']; ?>" alt="<?php echo htmlspecialchars($item['nome']); ?>" class="cart-item-image">
                                    <?php else: ?>
                                        <div class="cart-item-placeholder">
                                            <i class="fas fa-box"></i>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="cart-item-info">
                                    <div>
                                        <h3 class="cart-item-name"><?php echo htmlspecialchars($item['nome']); ?></h3>
                                        <p class="cart-item-category"><?php echo htmlspecialchars($item['categoria']); ?></p>
                                        <p class="cart-item-price">
                                            <?php echo number_format($item['preco_unitario'], 2, ',', '.'); ?> <?php echo $moeda; ?> 
                                            × <?php echo $item['quantidade']; ?> <?php echo $item['unidade_medida']; ?>
                                        </p>
                                    </div>
                                    
                                    <div>
                                        <p style="color: var(--verde); font-weight: bold;">
                                            Total: <?php echo number_format($item['preco_total'], 2, ',', '.'); ?> <?php echo $moeda; ?>
                                        </p>
                                        <?php if ($item['quantidade'] > $item['estoque']): ?>
                                            <p style="color: var(--vermelho); font-size: 0.9rem;">
                                                <i class="fas fa-exclamation-triangle"></i> 
                                                Estoque insuficiente. Máximo: <?php echo $item['estoque']; ?>
                                            </p>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                
                                <div class="cart-item-actions">
                                    <div class="quantity-controls">
                                        <button type="button" class="quantity-btn" onclick="decrementQuantity(<?php echo $item['index']; ?>)">-</button>
                                        <input type="number" name="quantidades[<?php echo $item['index']; ?>]" 
                                               value="<?php echo $item['quantidade']; ?>" 
                                               min="0" max="<?php echo $item['estoque']; ?>"
                                               class="quantity-input" id="quantity-<?php echo $item['index']; ?>">
                                        <button type="button" class="quantity-btn" onclick="incrementQuantity(<?php echo $item['index']; ?>, <?php echo $item['estoque']; ?>)">+</button>
                                    </div>
                                    
                                    <button type="submit" name="acao" value="remover" class="remove-btn"
                                            onclick="event.preventDefault(); document.getElementById('remove-form-<?php echo $item['index']; ?>').submit();">
                                        <i class="fas fa-trash"></i> Remover
                                    </button>
                                </div>
                            </div>
                            
                            <!-- Formulário individual para remoção -->
                            <form method="POST" id="remove-form-<?php echo $item['index']; ?>" style="display: none;">
                                <input type="hidden" name="acao" value="remover">
                                <input type="hidden" name="index" value="<?php echo $item['index']; ?>">
                            </form>
                        <?php endforeach; ?>
                        
                        <div style="display: flex; justify-content: space-between; margin-top: 25px; padding-top: 20px; border-top: 2px solid var(--cinza-claro);">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-sync"></i> Atualizar Carrinho
                            </button>
                            
                            <button type="submit" name="acao" value="limpar" class="btn btn-danger"
                                    onclick="return confirm('Tem certeza que deseja limpar todo o carrinho?')">
                                <i class="fas fa-trash"></i> Limpar Carrinho
                            </button>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
            
            <!-- Cart Summary -->
            <?php if (count($carrinho_completo) > 0): ?>
            <div class="cart-summary">
                <h2 class="summary-title">Resumo do Pedido</h2>
                
                <div class="summary-item">
                    <span class="summary-label">Subtotal (<?php echo $total_itens; ?> itens):</span>
                    <span class="summary-value"><?php echo number_format($subtotal, 2, ',', '.'); ?> <?php echo $moeda; ?></span>
                </div>
                
                <div class="summary-item">
                    <span class="summary-label">Taxa de Entrega:</span>
                    <span class="summary-value"><?php echo number_format($taxa_entrega, 2, ',', '.'); ?> <?php echo $moeda; ?></span>
                </div>
                
                <?php if ($desconto > 0): ?>
                <div class="summary-item">
                    <span class="summary-label">Desconto:</span>
                    <span class="summary-value" style="color: var(--verde);">-<?php echo number_format($desconto, 2, ',', '.'); ?> <?php echo $moeda; ?></span>
                </div>
                <?php endif; ?>
                
                <div class="summary-total">
                    <span>Total:</span>
                    <span><?php echo number_format($total, 2, ',', '.'); ?> <?php echo $moeda; ?></span>
                </div>
                
                <div class="summary-actions">
                    <a href="checkout.php" class="btn btn-success btn-large">
                        <i class="fas fa-credit-card"></i> Finalizar Compra
                    </a>
                    
                    <a href="index.php" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Continuar Comprando
                    </a>
                </div>
                
                <!-- Checkout Form -->
                <div class="checkout-form">
                    <h3 style="font-size: 1.1rem; margin-bottom: 15px; color: var(--azul-escuro);">
                        <i class="fas fa-truck"></i> Informações de Entrega
                    </h3>
                    
                    <?php if ($endereco_cliente): ?>
                        <div class="form-group">
                            <label>Endereço de Entrega:</label>
                            <p style="background: var(--cinza-claro); padding: 10px; border-radius: 6px; margin-top: 5px;">
                                <?php echo nl2br(htmlspecialchars($endereco_cliente)); ?>
                            </p>
                            <a href="perfil.php" style="font-size: 0.9rem; color: var(--azul-principal);">
                                <i class="fas fa-edit"></i> Alterar endereço
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle"></i> 
                            Você precisa cadastrar um endereço para entrega.
                            <a href="perfil.php" style="color: var(--azul-escuro); font-weight: bold;">
                                Clique aqui para cadastrar.
                            </a>
                        </div>
                    <?php endif; ?>
                    
                    <div class="form-group">
                        <label for="observacoes">Observações da Entrega:</label>
                        <textarea name="observacoes" class="form-control" placeholder="Ex: Horário de entrega, ponto de referência..."></textarea>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Continue Shopping -->
        <?php if (count($carrinho_completo) > 0): ?>
        <div class="continue-shopping">
            <a href="index.php" class="btn btn-primary">
                <i class="fas fa-arrow-left"></i> Continuar Comprando
            </a>
        </div>
        <?php endif; ?>
    </main>

    <!-- Footer -->
    <footer>
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <h3><?php echo $nome_mercearia; ?></h3>
                    <p><?php echo $endereco_mercearia; ?></p>
                    <p>Telefone: <?php echo $telefone_mercearia; ?></p>
                    <p>Email: contato@<?php echo strtolower(str_replace(' ', '', $nome_mercearia)); ?>.com</p>
                </div>
                
                <div class="footer-section">
                    <h3>Horário de Funcionamento</h3>
                    <p>Segunda a Sexta: 7h às 20h</p>
                    <p>Sábado: 7h às 18h</p>
                    <p>Domingo: 8h às 12h</p>
                </div>
                
                <div class="footer-section">
                    <h3>Redes Sociais</h3>
                    <div class="social-links">
                        <a href="#" class="social-link"><i class="fab fa-facebook-f"></i></a>
                        <a href="#" class="social-link"><i class="fab fa-instagram"></i></a>
                        <a href="#" class="social-link"><i class="fab fa-whatsapp"></i></a>
                        <a href="#" class="social-link"><i class="fab fa-twitter"></i></a>
                    </div>
                </div>
            </div>
            
            <div class="footer-bottom">
                <p>&copy; 2024 <?php echo $nome_mercearia; ?>. Todos os direitos reservados.</p>
            </div>
        </div>
    </footer>

    <script>
    // Funções para o controle de quantidade
    function incrementQuantity(index, max) {
        const input = document.getElementById('quantity-' + index);
        let value = parseInt(input.value);
        
        if (value < max) {
            input.value = value + 1;
        }
    }
    
    function decrementQuantity(index) {
        const input = document.getElementById('quantity-' + index);
        let value = parseInt(input.value);
        
        if (value > 1) {
            input.value = value - 1;
        }
    }
    
    // Validar quantidade ao mudar o input
    document.querySelectorAll('.quantity-input').forEach(input => {
        input.addEventListener('change', function() {
            const max = parseInt(this.getAttribute('max'));
            let value = parseInt(this.value);
            
            if (isNaN(value) || value < 0) {
                this.value = 0;
            } else if (value > max) {
                this.value = max;
            }
        });
    });
    
    // Atualizar automaticamente ao mudar quantidade
    document.querySelectorAll('.quantity-input').forEach(input => {
        input.addEventListener('change', function() {
            document.getElementById('cart-form').submit();
        });
    });
    
    // Confirmar limpeza do carrinho
    function confirmClearCart() {
        return confirm('Tem certeza que deseja limpar todo o carrinho? Esta ação não pode ser desfeita.');
    }
    </script>
</body>
</html>