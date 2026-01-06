<?php
session_start();
require 'db.php';
require 'auth.php';

// Verificar se o usuário é cliente
if ($_SESSION['nivel_acesso'] !== 'cliente') {
    header("Location: acesso_negado.php");
    exit();
}

$carrinho = isset($_SESSION['carrinho']) ? $_SESSION['carrinho'] : [];

// Processar atualizações do carrinho
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['atualizar_carrinho'])) {
        foreach ($_POST['quantidade'] as $produto_id => $quantidade) {
            $quantidade = intval($quantidade);
            if ($quantidade > 0 && isset($carrinho[$produto_id])) {
                $carrinho[$produto_id]['quantidade'] = $quantidade;
            } elseif ($quantidade == 0 && isset($carrinho[$produto_id])) {
                unset($carrinho[$produto_id]);
            }
        }
        $_SESSION['carrinho'] = $carrinho;
        $sucesso = "Carrinho atualizado com sucesso!";
    } elseif (isset($_POST['limpar_carrinho'])) {
        $_SESSION['carrinho'] = [];
        $carrinho = [];
        $sucesso = "Carrinho limpo com sucesso!";
    }
}

// Processar remoção individual
if (isset($_GET['remover'])) {
    $produto_id = intval($_GET['remover']);
    if (isset($carrinho[$produto_id])) {
        unset($carrinho[$produto_id]);
        $_SESSION['carrinho'] = $carrinho;
        header("Location: carrinho.php");
        exit();
    }
}

// Calcular totais
$subtotal = 0;
$quantidade_total = 0;
foreach ($carrinho as $item) {
    if (isset($item['preco']) && isset($item['quantidade'])) {
        $subtotal += floatval($item['preco']) * intval($item['quantidade']);
        $quantidade_total += intval($item['quantidade']);
    }
}

// Calcular IVA (17%)
$iva = $subtotal * 0.17;
$total = $subtotal + $iva;
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Carrinho de Compras - Sistema Mercearia</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/dashboard_cliente.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <?php include 'includes/header_cliente.php'; ?>

    <div class="container">
        <div class="page-header">
            <h1><i class="fas fa-shopping-cart"></i> Carrinho de Compras</h1>
        </div>

        <?php if (isset($sucesso)): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i> <?= $sucesso ?>
        </div>
        <?php endif; ?>

        <?php if (empty($carrinho)): ?>
        <div class="empty-state">
            <i class="fas fa-shopping-cart"></i>
            <h3>Seu carrinho está vazio</h3>
            <p>Adicione alguns produtos para continuar</p>
            <a href="dashboard_cliente.php" class="btn btn-primary">
                <i class="fas fa-arrow-left"></i> Continuar Comprando
            </a>
        </div>
        <?php else: ?>
        <div class="cart-page">
            <div class="cart-items-section">
                <form method="POST">
                    <div class="cart-header">
                        <h3>Itens no Carrinho (<?= $quantidade_total ?>)</h3>
                        <button type="submit" name="limpar_carrinho" class="btn btn-outline-danger" 
                                onclick="return confirm('Deseja limpar todo o carrinho?')">
                            <i class="fas fa-trash"></i> Limpar Carrinho
                        </button>
                    </div>
                    
                    <div class="cart-items-list">
                        <?php foreach ($carrinho as $id => $item): 
                            if (isset($item['preco']) && isset($item['quantidade'])):
                            $subtotal_item = floatval($item['preco']) * intval($item['quantidade']);
                        ?>
                        <div class="cart-item-detail">
                            <div class="item-image">
                                <img src="<?= $item['imagem'] ?: 'images/produto-sem-imagem.jpg' ?>" 
                                     alt="<?= htmlspecialchars($item['nome']) ?>"
                                     onerror="this.src='images/produto-sem-imagem.jpg'">
                            </div>
                            <div class="item-details">
                                <h4><?= htmlspecialchars($item['nome']) ?></h4>
                                <div class="item-price-info">
                                    <span class="price"><?= number_format($item['preco'], 2, ',', '.') ?> MZN</span>
                                    <?php if ($item['desconto'] > 0): ?>
                                    <span class="discount">-<?= $item['desconto'] ?>%</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="item-quantity-controls">
                                <input type="number" name="quantidade[<?= $id ?>]" 
                                       value="<?= $item['quantidade'] ?>" min="0" 
                                       class="quantity-input">
                            </div>
                            <div class="item-subtotal">
                                <?= number_format($subtotal_item, 2, ',', '.') ?> MZN
                            </div>
                            <div class="item-actions">
                                <a href="?remover=<?= $id ?>" class="btn-remove" 
                                   onclick="return confirm('Deseja remover este item?')">
                                    <i class="fas fa-times"></i>
                                </a>
                            </div>
                        </div>
                        <?php endif; endforeach; ?>
                    </div>
                    
                    <div class="cart-actions">
                        <a href="dashboard_cliente.php" class="btn btn-outline">
                            <i class="fas fa-arrow-left"></i> Continuar Comprando
                        </a>
                        <button type="submit" name="atualizar_carrinho" class="btn btn-primary">
                            <i class="fas fa-sync"></i> Atualizar Carrinho
                        </button>
                    </div>
                </form>
            </div>
            
            <div class="cart-summary">
                <div class="summary-card">
                    <h3>Resumo do Pedido</h3>
                    <div class="summary-details">
                        <div class="summary-row">
                            <span>Subtotal:</span>
                            <span><?= number_format($subtotal, 2, ',', '.') ?> MZN</span>
                        </div>
                        <div class="summary-row">
                            <span>IVA (17%):</span>
                            <span><?= number_format($iva, 2, ',', '.') ?> MZN</span>
                        </div>
                        <div class="summary-row total">
                            <span>Total:</span>
                            <span><?= number_format($total, 2, ',', '.') ?> MZN</span>
                        </div>
                    </div>
                    <a href="checkout.php" class="btn btn-success btn-block">
                        <i class="fas fa-credit-card"></i> Finalizar Compra
                    </a>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <?php include 'includes/footer.php'; ?>
</body>
</html>