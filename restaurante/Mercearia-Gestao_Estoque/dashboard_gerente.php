<?php
session_start();
require 'db.php';
require 'auth.php';

// Verificar se o usuário é gerente

if ($_SESSION['nivel_acesso'] !== 'gerente' && $_SESSION['nivel_acesso'] !== 'admin') {
    header("Location: acesso_negado.php");
    exit();
}
// Obter informações do gerente
$gerente_id = $_SESSION['usuario_id'];
$sqlGerente = "SELECT id, nome, email, foto_perfil FROM usuarios WHERE id = ?";
$stmtGerente = $mysqli->prepare($sqlGerente);
$stmtGerente->bind_param("i", $gerente_id);
$stmtGerente->execute();
$resultGerente = $stmtGerente->get_result();
if ($resultGerente->num_rows === 0) {
    header("Location: acesso_negado.php");
    exit();
}   
$gerente = $resultGerente->fetch_assoc();
// Obter produtos
$sqlProdutos = "SELECT p.*, c.nome as categoria_nome, f.nome as fornecedor_nome 
                FROM produtos_itens p
                LEFT JOIN categorias c ON p.categoria_id = c.id
                LEFT JOIN fornecedores f ON p.fornecedor_id = f.id
                WHERE p.ativo = 1
                ORDER BY p.nome";   
$stmtProdutos = $mysqli->prepare($sqlProdutos);
$stmtProdutos->execute();   
$resultProdutos = $stmtProdutos->get_result();
$produtos = $resultProdutos->fetch_all(MYSQLI_ASSOC);   
// Verificar se o gerente tem permissões para acessar a página
if ($_SESSION['nivel_acesso'] !== 'gerente' && $_SESSION['nivel_acesso'] !== 'admin') {
    header("Location: acesso_negado.php");
    exit();
}   

    

// Obter estatísticas (filtradas por loja/equipe do gerente)
$stats = [];
$queries = [
    'total_vendas_hoje' => "SELECT COUNT(*) as total FROM vendas 
                            WHERE DATE(data_venda) = CURDATE() 
                            AND usuario_id IN (SELECT id FROM usuarios WHERE gerente_id = {$_SESSION['usuario_id']})",
    'valor_vendas_hoje' => "SELECT SUM(total) as total FROM vendas 
                            WHERE DATE(data_venda) = CURDATE() 
                            AND usuario_id IN (SELECT id FROM usuarios WHERE gerente_id = {$_SESSION['usuario_id']})",
    'produtos_baixo_estoque' => "SELECT COUNT(*) as total FROM produtos 
                                 WHERE quantidade_estoque < estoque_minimo AND ativo = 1",
    'meta_mensal' => "SELECT meta FROM metas WHERE mes = MONTH(CURRENT_DATE()) AND ano = YEAR(CURRENT_DATE())"
];

foreach ($queries as $key => $query) {
    $result = $mysqli->query($query);
    $stats[$key] = $result->fetch_assoc()['total'] ?? 0;
}

// Calcular progresso da meta
$progresso_meta = $stats['meta_mensal'] > 0 ? 
    min(100, ($stats['valor_vendas_hoje'] / $stats['meta_mensal']) * 100) : 0;

// Últimas vendas da equipe
$ultimas_vendas = $mysqli->query("
    SELECT v.id, v.data_venda, v.total, u.nome as vendedor 
    FROM vendas v 
    JOIN usuarios u ON v.usuario_id = u.id 
    WHERE u.gerente_id = {$_SESSION['usuario_id']}
    ORDER BY v.data_venda DESC LIMIT 5
")->fetch_all(MYSQLI_ASSOC);

// Top vendedores
$top_vendedores = $mysqli->query("
    SELECT u.nome, COUNT(v.id) as total_vendas, SUM(v.total) as valor_total
    FROM vendas v
    JOIN usuarios u ON v.usuario_id = u.id
    WHERE u.gerente_id = {$_SESSION['usuario_id']}
    AND MONTH(v.data_venda) = MONTH(CURRENT_DATE())
    GROUP BY u.id
    ORDER BY valor_total DESC
    LIMIT 3
")->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Gerente - Sistema Mercearia</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/dashboard.css">
    <link rel="stylesheet" href="css/index.css"
    link rel="stylesheet" href="css/mobile.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <?php include 'includes/header_gerente.php'; ?>
    
    <div class="container">
        <h1>Painel de Gerência</h1>
         
    <p>Bem-vindo, <?= htmlspecialchars($_SESSION['nome']) ?> (Gerente)</p>
        
        <div class="card-container">
            <div class="card gerente-card">
                <div class="card-icon blue">
                    <i class="fas fa-shopping-cart"></i>
                </div>
                <div class="card-content">
                    <h3>Vendas Hoje</h3>
                    <p><?= $stats['total_vendas_hoje'] ?></p>
                    <small><?= number_format($stats['valor_vendas_hoje'], 2, ',', '.') ?> MZN</small>
                </div>
            </div>
            
            <div class="card gerente-card">
                <div class="card-icon green">
                    <i class="fas fa-bullseye"></i>
                </div>
                <div class="card-content">
                    <h3>Meta Mensal</h3>
                    <p><?= number_format($progresso_meta, 0) ?>%</p>
                    <small><?= number_format($stats['valor_vendas_hoje'], 2, ',', '.') ?> / <?= number_format($stats['meta_mensal'], 2, ',', '.') ?> MZN</small>
                </div>
            </div>
            
            <div class="card gerente-card">
                <div class="card-icon orange">
                    <i class="fas fa-box-open"></i>
                </div>
                <div class="card-content">
                    <h3>Estoque Baixo</h3>
                    <p><?= $stats['produtos_baixo_estoque'] ?></p>
                    <a href="estoque_baixo.php" class="btn btn-sm btn-secondary">Ver Lista</a>
                </div>
            </div>
            
            <div class="card gerente-card">
                <div class="card-icon purple">
                    <i class="fas fa-users"></i>
                </div>
                <div class="card-content">
                    <h3>Minha Equipe</h3>
                    <p><?= count($top_vendedores) ?> vendedores</p>
                    <a href="gerenciar_equipe.php" class="btn btn-sm btn-secondary">Gerenciar</a>
                </div>
            </div>
        </div>
        
        <div class="grid-container">
            <div class="recent-activity">
                <h2><i class="fas fa-chart-line"></i> Performance da Equipe</h2>
                <div class="performance-grid">
                    <?php foreach ($top_vendedores as $vendedor): ?>
                    <div class="performance-card">
                        <div class="vendedor-info">
                            <h3><?= $vendedor['nome'] ?></h3>
                            <p><?= $vendedor['total_vendas'] ?> vendas</p>
                        </div>
                        <div class="vendedor-stats">
                            <span class="valor-total"><?= number_format($vendedor['valor_total'], 2, ',', '.') ?> MZN</span>
                            <div class="progress-bar">
                                <div class="progress" style="width: <?= min(100, ($vendedor['valor_total'] / $stats['meta_mensal']) * 100) ?>%"></div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            
            <div class="recent-activity">
                <h2><i class="fas fa-history"></i> Últimas Vendas da Equipe</h2>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Data</th>
                            <th>Valor</th>
                            <th>Vendedor</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($ultimas_vendas as $venda): ?>
                        <tr>
                            <td><?= $venda['id'] ?></td>
                            <td><?= date('d/m/Y H:i', strtotime($venda['data_venda'])) ?></td>
                            <td><?= number_format($venda['total'], 2, ',', '.') ?> MZN</td>
                            <td><?= $venda['vendedor'] ?></td>
                            <td>
                                <a href="detalhes_venda.php?id=<?= $venda['id'] ?>" class="btn btn-xs btn-primary">
                                    <i class="fas fa-eye"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <div class="gerente-tools">
            <h2><i class="fas fa-tasks"></i> Ações Rápidas</h2>
            <div class="actions-grid">
                <a href="nova_venda.php" class="action-card primary">
                    <i class="fas fa-cash-register"></i>
                    <span>Registrar Venda</span>
                </a>
                <a href="relatorios.php" class="action-card secondary">
                    <i class="fas fa-file-alt"></i>
                    <span>Gerar Relatórios</span>
                </a>
                <a href="reuniao_equipe.php" class="action-card secondary">
                    <i class="fas fa-users"></i>
                    <span>Reunião com Equipe</span>
                </a>
                <a href="pedidos_reposicao.php" class="action-card warning">
                    <i class="fas fa-truck"></i>
                    <span>Pedir Reposição</span>
                </a>
            </div>
        </div>
    </div>

    <script src="js/dashboard_gerente.js"></script>
    
    <?php include 'includes/footer.php'; ?>
</body>
</html>