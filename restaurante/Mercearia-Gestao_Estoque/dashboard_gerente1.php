<?php
session_start();
require 'db.php';
//require 'auth.php';

// Verificar se o usuário está logado e é gerente
/*
if (!isset($_SESSION['usuario_id']) || $_SESSION['nivel_acesso'] !== 'gerente') {
    header("Location: acesso_negado.php");
    exit();
}
*/

// Verificar se usuário_id está definido na sessão ou definir um padrão
$usuario_id = $_SESSION['usuario_id'] ?? 0; // Usar 0 como fallback

// Obter estatísticas (filtradas por loja/equipe do gerente)
$stats = [];
$queries = [
    'total_vendas_hoje' => "SELECT COUNT(*) as total FROM vendas 
                            WHERE DATE(data_venda) = CURDATE() 
                            AND usuario_id IN (SELECT id FROM usuarios WHERE gerente_id = $usuario_id)",
    'valor_vendas_hoje' => "SELECT SUM(total) as total FROM vendas 
                            WHERE DATE(data_venda) = CURDATE() 
                            AND usuario_id IN (SELECT id FROM usuarios WHERE gerente_id = $usuario_id)",
    'produtos_baixo_estoque' => "SELECT COUNT(*) as total FROM produtos 
                                 WHERE quantidade_estoque < estoque_minimo AND ativo = 1",
    'meta_mensal' => "SELECT meta FROM metas WHERE mes = MONTH(CURRENT_DATE()) AND ano = YEAR(CURRENT_DATE()) LIMIT 1"
];

foreach ($queries as $key => $query) {
    $result = $mysqli->query($query);
    if ($result) {
        $row = $result->fetch_assoc();
        $stats[$key] = $row['total'] ?? 0;
    } else {
        $stats[$key] = 0;
        // Logar erro se necessário
        error_log("Erro na query: " . $mysqli->error);
    }
}

// Calcular progresso da meta
$progresso_meta = ($stats['meta_mensal'] > 0) ? 
    min(100, ($stats['valor_vendas_hoje'] / $stats['meta_mensal']) * 100) : 0;

// Últimas vendas da equipe
$ultimas_vendas = [];
$query_vendas = "SELECT v.id, v.data_venda, v.total, u.nome as vendedor 
                FROM vendas v 
                JOIN usuarios u ON v.usuario_id = u.id 
                WHERE u.gerente_id = $usuario_id
                ORDER BY v.data_venda DESC LIMIT 5";
$result_vendas = $mysqli->query($query_vendas);
if ($result_vendas) {
    $ultimas_vendas = $result_vendas->fetch_all(MYSQLI_ASSOC);
}

// Top vendedores
$top_vendedores = [];
$query_vendedores = "SELECT u.nome, COUNT(v.id) as total_vendas, SUM(v.total) as valor_total
                    FROM vendas v
                    JOIN usuarios u ON v.usuario_id = u.id
                    WHERE u.gerente_id = $usuario_id
                    AND MONTH(v.data_venda) = MONTH(CURRENT_DATE())
                    GROUP BY u.id
                    ORDER BY valor_total DESC
                    LIMIT 3";
$result_vendedores = $mysqli->query($query_vendedores);
if ($result_vendedores) {
    $top_vendedores = $result_vendedores->fetch_all(MYSQLI_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Gerente - Sistema Mercearia</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/dashboard1.css">
    <link rel="stylesheet" href="css/dashboard.css">
    <link rel="stylesheet" href="css/index.css">
    <link rel="stylesheet" href="css/mobile.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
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
                    <p><?= htmlspecialchars($stats['total_vendas_hoje']) ?></p>
                    <small><?= htmlspecialchars(number_format($stats['valor_vendas_hoje'] ?? 0, 2, ',', '.')) ?> MZN</small>
                </div>
            </div>
            
            <div class="card gerente-card">
                <div class="card-icon green">
                    <i class="fas fa-bullseye"></i>
                </div>
                <div class="card-content">
                    <h3>Meta Mensal</h3>
                    <p><?= htmlspecialchars(number_format($progresso_meta, 0)) ?>%</p>
                    <small><?= htmlspecialchars(number_format($stats['valor_vendas_hoje'] ?? 0, 2, ',', '.')) ?> / <?= htmlspecialchars(number_format($stats['meta_mensal'] ?? 0, 2, ',', '.')) ?> MZN</small>
                </div>
            </div>
            
            <div class="card gerente-card">
                <div class="card-icon orange">
                    <i class="fas fa-box-open"></i>
                </div>
                <div class="card-content">
                    <h3>Estoque Baixo</h3>
                    <p><?= htmlspecialchars($stats['produtos_baixo_estoque']) ?></p>
                    <a href="estoque_baixo.php" class="btn btn-sm btn-secondary">Ver Lista</a>
                </div>
            </div>
            
            <div class="card gerente-card">
                <div class="card-icon purple">
                    <i class="fas fa-users"></i>
                </div>
                <div class="card-content">
                    <h3>Minha Equipe</h3>
                    <p><?= htmlspecialchars(count($top_vendedores)) ?> vendedores</p>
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
                            <h3><?= htmlspecialchars($vendedor['nome']) ?></h3>
                            <p><?= htmlspecialchars($vendedor['total_vendas']) ?> vendas</p>
                        </div>
                        <div class="vendedor-stats">
                            <span class="valor-total"><?= htmlspecialchars(number_format($vendedor['valor_total'] ?? 0, 2, ',', '.')) ?> MZN</span>
                            <div class="progress-bar">
                                <div class="progress" style="width: <?= htmlspecialchars(min(100, (($vendedor['valor_total'] ?? 0) / ($stats['meta_mensal'] ?? 1)) * 100)) ?>%"></div>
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
                            <td><?= htmlspecialchars($venda['id']) ?></td>
                            <td><?= htmlspecialchars(date('d/m/Y H:i', strtotime($venda['data_venda']))) ?></td>
                            <td><?= htmlspecialchars(number_format($venda['total'], 2, ',', '.')) ?> MZN</td>
                            <td><?= htmlspecialchars($venda['vendedor']) ?></td>
                            <td>
                                <a href="detalhes_venda.php?id=<?= htmlspecialchars($venda['id']) ?>" class="btn btn-xs btn-primary">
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
    
    <?php include 'includes/footer.php'; ?>
</body>
</html>