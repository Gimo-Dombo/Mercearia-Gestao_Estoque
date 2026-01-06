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
        
        // Obter dados do formulário
        $cliente_id = !empty($_POST['cliente_id']) ? (int)$_POST['cliente_id'] : null;
        $caixa_id = (int)$_POST['caixa_id']; // Deve ser obtido da sessão ou formulário
        $itens = json_decode($_POST['itens'], true);
        $forma_pagamento = $_POST['forma_pagamento'];
        $observacoes = $_POST['observacoes'] ?? '';
        $desconto = isset($_POST['desconto']) ? (float)$_POST['desconto'] : 0.00;
        
        // Validar itens
        if (empty($itens) || !is_array($itens)) {
            throw new Exception("Nenhum item foi adicionado à venda");
        }
        
        // Calcular total
        $total = 0;
        foreach ($itens as $item) {
            $total += $item['subtotal'];
        }
        $total -= $desconto;
        
        // Inserir venda
        $query = "INSERT INTO vendas (cliente_id, usuario_id, caixa_id, total, forma_pagamento, observacoes, status, desconto) 
                  VALUES (?, ?, ?, ?, ?, ?, 'concluida', ?)";
        $stmt = $mysqli->prepare($query);
        
        // Bind parameters
        $stmt->bind_param("iiidssd", 
            $cliente_id, 
            $_SESSION['usuario_id'], 
            $caixa_id, 
            $total, 
            $forma_pagamento, 
            $observacoes,
            $desconto
        );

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
            $stmt->bind_param("iiidd", 
                $venda_id, 
                $item['id'], 
                $item['quantidade'], 
                $item['preco'], 
                $item['subtotal']
            );
            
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

// Buscar dados necessários
$produtos = $mysqli->query("SELECT id, nome, preco_venda, quantidade_estoque FROM produtos WHERE ativo = TRUE AND quantidade_estoque > 0 ORDER BY nome");
$clientes = $mysqli->query("SELECT id, nome FROM clientes WHERE ativo = TRUE ORDER BY nome");
$caixa_aberto = $mysqli->query("SELECT id FROM caixa WHERE status = 'aberto' AND usuario_id = {$_SESSION['usuario_id']} LIMIT 1")->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <title>Nova Venda - Sistema de Vendas</title>
    <link rel="stylesheet" href="css/style.css">
     <link rel="stylesheet" href="css/vendas.css">
    <link rel="stylesheet" href="css/promocoes1.css">
    <link rel="stylesheet" href="css/index.css">
    <link rel="stylesheet" href="css/mobile.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container">
        <h1>Nova Venda</h1>
        
        <?php if (isset($_SESSION['erro_venda'])): ?>
            <div class="alert alert-danger"><?= $_SESSION['erro_venda'] ?></div>
            <?php unset($_SESSION['erro_venda']); ?>
        <?php endif; ?>
        
        <?php if (!$caixa_aberto): ?>
            <div class="alert alert-warning">
                Nenhum caixa aberto encontrado. <a href="abrir_caixa.php">Abrir caixa</a> antes de registrar vendas.
            </div>
        <?php else: ?>
            <form id="venda-form" method="POST">
                <input type="hidden" name="caixa_id" value="<?= $caixa_aberto['id'] ?>">
                
                <div class="form-group">
                    <label>Cliente</label>
                    <select name="cliente_id" class="form-control">
                        <option value="">Cliente não identificado</option>
                        <?php while ($cliente = $clientes->fetch_assoc()): ?>
                        <option value="<?= $cliente['id'] ?>"><?= $cliente['nome'] ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Forma de Pagamento</label>
                    <select name="forma_pagamento" class="form-control" required>
                        <option value="dinheiro">Dinheiro</option>
                        <option value="cartao">Cartão</option>
                        <option value="transferencia">Transferência</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Desconto (MZN)</label>
                    <input type="number" name="desconto" class="form-control" min="0" step="0.01" value="0.00">
                </div>
                
                <div class="form-group">
                    <label>Observações</label>
                    <textarea name="observacoes" class="form-control" rows="3"></textarea>
                </div>
                
                <h2>Produtos</h2>
                <div class="produto-search">
                    <input type="text" id="produto-search" placeholder="Buscar produto..." class="form-control">
                </div>
                
                <div class="produtos-list">
                    <?php while ($produto = $produtos->fetch_assoc()): ?>
                    <div class="produto-item" data-id="<?= $produto['id'] ?>" 
                         data-preco="<?= $produto['preco_venda'] ?>" 
                         data-estoque="<?= $produto['quantidade_estoque'] ?>">
                        <span><?= $produto['nome'] ?></span>
                        <span><?= number_format($produto['preco_venda'], 2, ',', '.') ?> MZN</span>
                        <button type="button" class="btn add-produto">Adicionar</button>
                    </div>
                    <?php endwhile; ?>
                </div>
                
                <h2>Itens da Venda</h2>
                <div id="itens-venda" class="itens-list"></div>
                
                <div class="venda-total">
                    <h3>Total: <span id="venda-total">0,00</span> MZN</h3>
                </div>
                
                <input type="hidden" name="itens" id="itens-json">
                
                <div class="form-actions">
                    <button type="button" id="cancelar-venda" class="btn btn-secondary">Cancelar</button>
                    <button type="submit" id="finalizar-venda" class="btn btn-primary" disabled>Finalizar Venda</button>
                </div>
            </form>
        <?php endif; ?>
    </div>
    
    <?php include 'includes/footer.php'; ?>
    
    <script src="js/nova_venda2.js"></script>
    <script src="js/nova_venda7.js"></script>
</body>
</html>