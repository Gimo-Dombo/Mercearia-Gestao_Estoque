<?php
session_start();
include 'db.php';

if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit();
}

// Processar nova venda
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $mysqli->begin_transaction();
        
        // Tratar cliente_id corretamente (pode ser NULL)
        $cliente_id = !empty($_POST['cliente_id']) ? (int)$_POST['cliente_id'] : null;
        $itens = json_decode($_POST['itens'], true);
        $forma_pagamento = $_POST['forma_pagamento'];
        $observacoes = $_POST['observacoes'] ?? '';
        
        // Validar itens
        if (empty($itens) || !is_array($itens)) {
            throw new Exception("Nenhum item foi adicionado à venda");
        }
        
        // Calcular total
        $total = 0;
        foreach ($itens as $item) {
            $total += $item['subtotal'];
        }
        
        // Inserir venda (tratando cliente_id corretamente)
        $query = "INSERT INTO vendas (cliente_id, usuario_id, total, forma_pagamento, observacoes, status) 
                  VALUES (?, ?, ?, ?, ?, 'concluida')";
        $stmt = $mysqli->prepare($query);
        
      // Preparar a query
$query = "INSERT INTO vendas (cliente_id, usuario_id, total, forma_pagamento, observacoes, status) 
          VALUES (?, ?, ?, ?, ?, 'concluida')";
$stmt = $mysqli->prepare($query);

// Solução para o problema do NULL
if ($cliente_id === null) {
    // Criamos uma variável temporária com NULL
    $nullVar = null;
    $stmt->bind_param("iidss", $nullVar, $_SESSION['usuario_id'], $total, $forma_pagamento, $observacoes);
} else {
    $stmt->bind_param("iidss", $cliente_id, $_SESSION['usuario_id'], $total, $forma_pagamento, $observacoes);
}

if (!$stmt->execute()) {
    throw new Exception("Erro ao registrar venda: " . $stmt->error);
}

$venda_id = $stmt->insert_id;
$stmt->close();
        
        // Inserir itens da venda e atualizar estoque
        foreach ($itens as $item) {
            // Verificar estoque
            $query = "SELECT quantidade_estoque FROM produtos WHERE id = ? FOR UPDATE";
            $stmt = $mysqli->prepare($query);
            $stmt->bind_param("i", $item['id']);
            $stmt->execute();
            $result = $stmt->get_result();
            $produto = $result->fetch_assoc();
            $stmt->close();
            
            if (!$produto || $produto['quantidade_estoque'] < $item['quantidade']) {
                throw new Exception("Estoque insuficiente para o produto ID: " . $item['id']);
            }
            
            // Inserir item
            $query = "INSERT INTO itens_venda (venda_id, produto_id, quantidade, preco_unitario, subtotal) 
                      VALUES (?, ?, ?, ?, ?)";
            $stmt = $mysqli->prepare($query);
            $stmt->bind_param("iiidd", $venda_id, $item['id'], $item['quantidade'], $item['preco'], $item['subtotal']);
            
            if (!$stmt->execute()) {
                throw new Exception("Erro ao registrar item: " . $stmt->error);
            }
            $stmt->close();
            
            // Atualizar estoque
            $query = "UPDATE produtos SET quantidade_estoque = quantidade_estoque - ? WHERE id = ?";
            $stmt = $mysqli->prepare($query);
            $stmt->bind_param("ii", $item['quantidade'], $item['id']);
            
            if (!$stmt->execute()) {
                throw new Exception("Erro ao atualizar estoque: " . $stmt->error);
            }
            $stmt->close();
        }
        
        $mysqli->commit();
        header("Location: detalhes_venda.php?id=$venda_id");
        exit();
        
    } catch (Exception $e) {
        $mysqli->rollback();
        $_SESSION['erro_venda'] = $e->getMessage();
        header("Location: nova_venda.php");
        exit();
    }
}

// Buscar produtos e clientes ativos
$produtos = $mysqli->query("SELECT id, nome, preco_venda, quantidade_estoque FROM produtos WHERE ativo = TRUE AND quantidade_estoque > 0 ORDER BY nome");
$clientes = $mysqli->query("SELECT id, nome FROM clientes WHERE ativo = TRUE ORDER BY nome");
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nova Venda - Mercearia Excelência</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/vendas1.css">
    <link rel="stylesheet" href="css/vendas.css">
    <link rel="stylesheet" href="css/promocoes1.css">
    <link rel="stylesheet" href="css/index.css">
    <link rel="stylesheet" href="css/mobile.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container">
        <h1>Nova Venda</h1>
        
        <form id="venda-form" method="POST">
            <div class="venda-grid">
                <div class="cliente-section">
                    <h2>Cliente</h2>
                    <select id="cliente_id" name="cliente_id" class="form-control">
                        <option value="">Cliente não identificado</option>
                        <?php while ($cliente = $clientes->fetch_assoc()): ?>
                        <option value="<?= $cliente['id'] ?>"><?= $cliente['nome'] ?></option>
                        <?php endwhile; ?>
                    </select>
                    
                    <h2>Pagamento</h2>
                    <select id="forma_pagamento" name="forma_pagamento" class="form-control" required>
                        <option value="dinheiro">Dinheiro</option>
                        <option value="cartao_credito">Cartão de Crédito</option>
                        <option value="cartao_debito">Cartão de Débito</option>
                        <option value="transferencia">Transferência</option>
                        <option value="outro">Outro</option>
                    </select>
                    
                    <h2>Observações</h2>
                    <textarea name="observacoes" rows="3" class="form-control"></textarea>
                </div>
                
                <div class="produtos-section">
                    <h2>Produtos</h2>
                    <div class="produto-search">
                        <input type="text" id="produto-search" placeholder="Buscar produto...">
                        <button type="button" id="scan-barcode" class="btn btn-secondary">
                            <i class="fas fa-barcode"></i> Ler Código
                        </button>
                    </div>
                    
                    <div class="produtos-list">
                        <?php while ($produto = $produtos->fetch_assoc()): ?>
                        <div class="produto-item" data-id="<?= $produto['id'] ?>" data-preco="<?= $produto['preco_venda'] ?>" data-estoque="<?= $produto['quantidade_estoque'] ?>">
                            <span class="produto-nome"><?= $produto['nome'] ?></span>
                            <span class="produto-preco"><?= number_format($produto['preco_venda'], 2, ',', '.') ?> MZN</span>
                            <span class="produto-estoque">Estoque: <?= $produto['quantidade_estoque'] ?></span>
                            <button type="button" class="btn btn-sm btn-primary add-produto">
                                <i class="fas fa-plus"></i> Adicionar
                            </button>
                        </div>
                        <?php endwhile; ?>
                    </div>
                </div>
                
                <div class="itens-section">
                    <h2>Itens da Venda</h2>
                    <div class="itens-list" id="itens-venda">
                        <p class="empty-message">Nenhum produto adicionado</p>
                    </div>
                    
                    <div class="venda-total">
                        <h3>Total: <span id="venda-total">0,00</span> MZN</h3>
                    </div>
                    
                    <input type="hidden" name="itens" id="itens-json">
                    
                    <div class="venda-actions">
                        <button type="button" id="cancelar-venda" class="btn btn-danger">
                            <i class="fas fa-times"></i> Cancelar
                        </button>
                        <button type="submit" id="finalizar-venda" class="btn btn-success" disabled>
                            <i class="fas fa-check"></i> Finalizar Venda
                        </button>
                    </div>
                </div>
            </div>
        </form>
    </div>
    
    <?php include 'includes/footer.php'; ?>
    
    <script src="js/script.js"></script>
    <script src="js/nova_venda1.js"></script>
    <script src="js/nova_venda.js"></script>

</body>
</html>