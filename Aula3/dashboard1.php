<?php
session_start();
include 'db.php';
/*
if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit();
}
    */

 

// Obter estatísticas para os cards
$total_produtos = 0;
$total_vendas_hoje = 0;
$total_valor_hoje = 0;
$produtos_baixo_estoque = 0;

// Total de produtos
$query = "SELECT COUNT(*) as total FROM produtos WHERE ativo = TRUE";
$result = $mysqli->query($query);
if ($result) {
    $row = $result->fetch_assoc();
    $total_produtos = $row['total'];
}

// Vendas hoje
$hoje = date('Y-m-d');
$query = "SELECT COUNT(*) as total_vendas, SUM(total) as total_valor FROM vendas WHERE DATE(data_venda) = '$hoje'";
$result = $mysqli->query($query);
if ($result) {
    $row = $result->fetch_assoc();
    $total_vendas_hoje = $row['total_vendas'];
    $total_valor_hoje = $row['total_valor'] ? $row['total_valor'] : 0;
}

// Produtos com baixo estoque (menos de 10 unidades)
$query = "SELECT COUNT(*) as total FROM produtos WHERE quantidade_estoque < 10 AND ativo = TRUE";
$result = $mysqli->query($query);
if ($result) {
    $row = $result->fetch_assoc();
    $produtos_baixo_estoque = $row['total'];
}

// Últimas vendas
$ultimas_vendas = [];
$query = "SELECT v.id, v.data_venda, v.total, u.nome as usuario 
          FROM vendas v 
          JOIN usuarios u ON v.usuario_id = u.id 
          ORDER BY v.data_venda DESC 
          LIMIT 5";
$result = $mysqli->query($query);
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $ultimas_vendas[] = $row;
    }
}

// Produtos mais vendidos
$produtos_vendidos = [];
$query = "SELECT p.nome, SUM(iv.quantidade) as total_vendido
          FROM itens_venda iv
          JOIN produtos p ON iv.produto_id = p.id
          GROUP BY p.nome
          ORDER BY total_vendido DESC
          LIMIT 5";
$result = $mysqli->query($query);
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $produtos_vendidos[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Sistema de Estoque</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/index.css">
    <link rel="stylesheet" href="css/mobile.css">
    <link rel="stylesheet" href="css/configuracoes.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <?php include 'includes/header_gerente.php'; ?>
    
    <div class="container">
          <h1>Painel do Funcionário</h1>
    <p>Bem-vindo, <?= htmlspecialchars($_SESSION['nome']) ?></p>
        
        <!-- Ações Rápidas -->
        <div class="action-buttons">
            <h2>Ações Rápidas</h2>
            <div class="buttons-grid">
                <a href="novo_produto.php" class="btn btn-primary btn-icon pulse">
                    <i class="fas fa-plus"></i> Novo Produto
                </a>
                <a href="nova_venda.php" class="btn btn-primary btn-icon">
                    <i class="fas fa-cash-register"></i> Nova Venda
                </a>
                <a href="relatorio_diario.php" class="btn btn-secondary btn-icon">
                    <i class="fas fa-file-alt"></i> Relatório Diário
                </a>
                <a href="estoque_baixo.php" class="btn btn-secondary btn-icon">
                    <i class="fas fa-exclamation-triangle"></i> Estoque Baixo
                </a>
            </div>
        </div>
        
        <!-- Cards de Estatísticas -->
        <div class="card-container">
            <div class="card">
                <div class="card-icon blue">
                    <i class="fas fa-boxes"></i>
                </div>
                <div class="card-content">
                    <h3>Produtos</h3>
                    <p><?php echo $total_produtos; ?></p>
                    <small>Total em estoque</small>
                </div>
            </div>
            
            <div class="card">
                <div class="card-icon green">
                    <i class="fas fa-shopping-cart"></i>
                </div>
                <div class="card-content">
                    <h3>Vendas Hoje</h3>
                    <p><?php echo $total_vendas_hoje; ?></p>
                    <small>Transações realizadas</small>
                </div>
            </div>
            
            <div class="card">
                <div class="card-icon orange">
                    <i class="fas fa-money-bill-wave"></i>
                </div>
                <div class="card-content">
                    <h3>Valor Hoje</h3>
                    <p><?php echo number_format($total_valor_hoje, 2, ',', '.'); ?> MZN</p>
                    <small>Total vendido hoje</small>
                </div>
            </div>
            
            <div class="card">
                <div class="card-icon red">
                    <i class="fas fa-exclamation-triangle"></i>
                </div>
                <div class="card-content">
                    <h3>Baixo Estoque</h3>
                    <p><?php echo $produtos_baixo_estoque; ?></p>
                    <small>Produtos com estoque crítico</small>
                </div>
            </div>
        </div>
        
        <!-- Grid de Informações -->
        <div class="grid-container">
            <div class="recent-sales">
                <h2>Últimas Vendas</h2>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Data</th>
                            <th>Valor</th>
                            <th>Atendente</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($ultimas_vendas as $venda): ?>
                        <tr>
                            <td><?php echo $venda['id']; ?></td>
                            <td><?php echo date('d/m/Y H:i', strtotime($venda['data_venda'])); ?></td>
                            <td><?php echo number_format($venda['total'], 2, ',', '.'); ?> MZN</td>
                            <td><?php echo $venda['usuario']; ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <div class="top-products">
                <h2>Produtos Mais Vendidos</h2>
                <div class="products-list">
                    <?php foreach ($produtos_vendidos as $produto): ?>
                    <div class="product-item">
                        <div class="product-name"><?php echo $produto['nome']; ?></div>
                        <div class="product-sales">
                            <span class="badge"><?php echo $produto['total_vendido']; ?> vendas</span>
                        </div>
                        <div class="progress-bar">
                            <div class="progress" style="width: <?php echo min(100, $produto['total_vendido'] * 10); ?>%"></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
    
    <?php include 'includes/footer.php'; ?>
    <script src="js/script.js"></script>
    <script src="js/dashboard.js"></script>
</body>
</html>