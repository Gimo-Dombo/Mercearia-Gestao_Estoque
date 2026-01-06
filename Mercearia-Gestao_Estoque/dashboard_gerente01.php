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

// Obter equipe do gerente
$sqlEquipe = "SELECT id, nome, email, nivel_acesso, ativo FROM usuarios WHERE gerente_id = ?";
$stmtEquipe = $mysqli->prepare($sqlEquipe);
$stmtEquipe->bind_param("i", $gerente_id);
$stmtEquipe->execute();
$equipe = $stmtEquipe->get_result()->fetch_all(MYSQLI_ASSOC);

// Obter estatísticas (filtradas por loja/equipe do gerente)
$stats = [];
$queries = [
    'total_vendas_hoje' => "SELECT COUNT(*) as total FROM vendas 
                            WHERE DATE(data_venda) = CURDATE() 
                            AND usuario_id IN (SELECT id FROM usuarios WHERE gerente_id = ?)",
    'valor_vendas_hoje' => "SELECT SUM(total) as total FROM vendas 
                            WHERE DATE(data_venda) = CURDATE() 
                            AND usuario_id IN (SELECT id FROM usuarios WHERE gerente_id = ?)",
    'total_vendas_mes' => "SELECT COUNT(*) as total FROM vendas 
                          WHERE MONTH(data_venda) = MONTH(CURRENT_DATE()) 
                          AND YEAR(data_venda) = YEAR(CURRENT_DATE())
                          AND usuario_id IN (SELECT id FROM usuarios WHERE gerente_id = ?)",
    'valor_vendas_mes' => "SELECT SUM(total) as total FROM vendas 
                          WHERE MONTH(data_venda) = MONTH(CURRENT_DATE()) 
                          AND YEAR(data_venda) = YEAR(CURRENT_DATE())
                          AND usuario_id IN (SELECT id FROM usuarios WHERE gerente_id = ?)",
    'produtos_baixo_estoque' => "SELECT COUNT(*) as total FROM produtos 
                                 WHERE quantidade_estoque < estoque_minimo AND ativo = 1",
    'clientes_novos_mes' => "SELECT COUNT(*) as total FROM clientes 
                            WHERE MONTH(data_cadastro) = MONTH(CURRENT_DATE()) 
                            AND YEAR(data_cadastro) = YEAR(CURRENT_DATE())",
    'ticket_medio' => "SELECT AVG(total) as total FROM vendas 
                      WHERE DATE(data_venda) = CURDATE() 
                      AND usuario_id IN (SELECT id FROM usuarios WHERE gerente_id = ?)",
    'vendas_pendentes' => "SELECT COUNT(*) as total FROM vendas 
                          WHERE status_pagamento = 'pendente' 
                          AND usuario_id IN (SELECT id FROM usuarios WHERE gerente_id = ?)"
];

foreach ($queries as $key => $query) {
    $stmt = $mysqli->prepare($query);
    if (strpos($query, '?') !== false) {
        $stmt->bind_param("i", $gerente_id);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    $stats[$key] = $result->fetch_assoc()['total'] ?? 0;
    $stmt->close();
}

// Meta mensal
$sqlMeta = "SELECT meta FROM metas WHERE mes = MONTH(CURRENT_DATE()) AND ano = YEAR(CURRENT_DATE())";
$resultMeta = $mysqli->query($sqlMeta);
$meta_mensal = $resultMeta->fetch_assoc()['meta'] ?? 10000;

// Calcular progresso da meta
$progresso_meta = $meta_mensal > 0 ? 
    min(100, ($stats['valor_vendas_mes'] / $meta_mensal) * 100) : 0;

// Últimas vendas da equipe
$sqlVendas = "SELECT v.id, v.data_venda, v.total, v.status_pagamento, u.nome as vendedor, c.nome as cliente
              FROM vendas v 
              JOIN usuarios u ON v.usuario_id = u.id 
              LEFT JOIN clientes c ON v.cliente_id = c.id
              WHERE u.gerente_id = ?
              ORDER BY v.data_venda DESC LIMIT 8";
$stmtVendas = $mysqli->prepare($sqlVendas);
$stmtVendas->bind_param("i", $gerente_id);
$stmtVendas->execute();
$ultimas_vendas = $stmtVendas->get_result()->fetch_all(MYSQLI_ASSOC);

// Top vendedores do mês
$sqlTopVendedores = "SELECT u.id, u.nome, u.foto_perfil, 
                     COUNT(v.id) as total_vendas, 
                     SUM(v.total) as valor_total,
                     AVG(v.total) as ticket_medio
                     FROM vendas v
                     JOIN usuarios u ON v.usuario_id = u.id
                     WHERE u.gerente_id = ?
                     AND MONTH(v.data_venda) = MONTH(CURRENT_DATE())
                     AND YEAR(v.data_venda) = YEAR(CURRENT_DATE())
                     GROUP BY u.id, u.nome, u.foto_perfil
                     ORDER BY valor_total DESC
                     LIMIT 5";
$stmtTopVendedores = $mysqli->prepare($sqlTopVendedores);
$stmtTopVendedores->bind_param("i", $gerente_id);
$stmtTopVendedores->execute();
$top_vendedores = $stmtTopVendedores->get_result()->fetch_all(MYSQLI_ASSOC);

// Produtos mais vendidos
$sqlProdutosVendidos = "SELECT p.nome, p.codigo_barras, SUM(iv.quantidade) as quantidade_vendida,
                       SUM(iv.quantidade * iv.preco_unitario) as valor_total
                       FROM itens_venda iv
                       JOIN produtos p ON iv.produto_id = p.id
                       JOIN vendas v ON iv.venda_id = v.id
                       WHERE v.usuario_id IN (SELECT id FROM usuarios WHERE gerente_id = ?)
                       AND MONTH(v.data_venda) = MONTH(CURRENT_DATE())
                       GROUP BY p.id, p.nome, p.codigo_barras
                       ORDER BY quantidade_vendida DESC
                       LIMIT 6";
$stmtProdutos = $mysqli->prepare($sqlProdutosVendidos);
$stmtProdutos->bind_param("i", $gerente_id);
$stmtProdutos->execute();
$produtos_mais_vendidos = $stmtProdutos->get_result()->fetch_all(MYSQLI_ASSOC);

// Alertas e notificações
$alertas = [];

if ($stats['produtos_baixo_estoque'] > 0) {
    $alertas[] = [
        'tipo' => 'warning',
        'mensagem' => $stats['produtos_baixo_estoque'] . ' produtos com estoque baixo',
        'icone' => 'exclamation-triangle',
        'link' => 'estoque_baixo.php'
    ];
}

if ($stats['vendas_pendentes'] > 0) {
    $alertas[] = [
        'tipo' => 'danger',
        'mensagem' => $stats['vendas_pendentes'] . ' vendas pendentes de pagamento',
        'icone' => 'clock',
        'link' => 'vendas_pendentes.php'
    ];
}

// Comparação com o mês anterior
$sqlMesAnterior = "SELECT SUM(total) as total FROM vendas 
                  WHERE MONTH(data_venda) = MONTH(CURRENT_DATE() - INTERVAL 1 MONTH)
                  AND YEAR(data_venda) = YEAR(CURRENT_DATE() - INTERVAL 1 MONTH)
                  AND usuario_id IN (SELECT id FROM usuarios WHERE gerente_id = ?)";
$stmtMesAnterior = $mysqli->prepare($sqlMesAnterior);
$stmtMesAnterior->bind_param("i", $gerente_id);
$stmtMesAnterior->execute();
$valor_mes_anterior = $stmtMesAnterior->get_result()->fetch_assoc()['total'] ?? 0;

$crescimento = $valor_mes_anterior > 0 ? 
    (($stats['valor_vendas_mes'] - $valor_mes_anterior) / $valor_mes_anterior) * 100 : 0;
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Gerente - Sistema Mercearia</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/dashboard.css">
    <link rel="stylesheet" href="css/index.css">
    <link rel="stylesheet" href="css/mobile.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root {
            --primary-color: #1a73e8;
            --secondary-color: #34a853;
            --warning-color: #f9ab00;
            --danger-color: #ea4335;
            --info-color: #17a2b8;
            --dark-color: #202124;
            --light-color: #f8f9fa;
            --gray-color: #5f6368;
        }

        .dashboard-header {
            background: linear-gradient(135deg, var(--primary-color), #0d62d9);
            color: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 25px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .dashboard-header h1 {
            margin-bottom: 10px;
            font-size: 28px;
        }

        .user-welcome {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 15px;
        }

        .user-avatar {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid white;
        }

        .default-avatar {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: rgba(255,255,255,0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            border: 3px solid white;
        }

        .stats-overview {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 25px;
        }

        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.08);
            border-left: 4px solid var(--primary-color);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.15);
        }

        .stat-card.warning {
            border-left-color: var(--warning-color);
        }

        .stat-card.danger {
            border-left-color: var(--danger-color);
        }

        .stat-card.success {
            border-left-color: var(--secondary-color);
        }

        .stat-card.info {
            border-left-color: var(--info-color);
        }

        .stat-header {
            display: flex;
            justify-content: between;
            align-items: center;
            margin-bottom: 15px;
        }

        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 20px;
        }

        .stat-icon.blue { background: var(--primary-color); }
        .stat-icon.green { background: var(--secondary-color); }
        .stat-icon.orange { background: var(--warning-color); }
        .stat-icon.red { background: var(--danger-color); }
        .stat-icon.teal { background: var(--info-color); }

        .stat-value {
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 5px;
        }

        .stat-label {
            font-size: 14px;
            color: var(--gray-color);
            margin-bottom: 8px;
        }

        .stat-comparison {
            font-size: 12px;
            font-weight: 500;
        }

        .stat-comparison.positive { color: var(--secondary-color); }
        .stat-comparison.negative { color: var(--danger-color); }

        .dashboard-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 25px;
            margin-bottom: 25px;
        }

        .grid-section {
            background: white;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.08);
        }

        .grid-section h2 {
            margin-bottom: 20px;
            color: var(--dark-color);
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 18px;
        }

        .performance-grid {
            display: grid;
            gap: 15px;
        }

        .performance-card {
            display: flex;
            align-items: center;
            padding: 15px;
            border: 1px solid #e1e5e9;
            border-radius: 10px;
            transition: all 0.3s ease;
        }

        .performance-card:hover {
            border-color: var(--primary-color);
            box-shadow: 0 3px 10px rgba(0,0,0,0.1);
        }

        .vendedor-avatar {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            object-fit: cover;
            margin-right: 15px;
        }

        .vendedor-info {
            flex: 1;
        }

        .vendedor-info h3 {
            margin-bottom: 5px;
            font-size: 14px;
        }

        .vendedor-stats {
            text-align: right;
        }

        .valor-total {
            font-weight: 600;
            color: var(--primary-color);
            display: block;
            margin-bottom: 5px;
        }

        .progress-bar {
            width: 120px;
            height: 6px;
            background: #e1e5e9;
            border-radius: 3px;
            overflow: hidden;
        }

        .progress {
            height: 100%;
            background: var(--primary-color);
            border-radius: 3px;
            transition: width 0.5s ease;
        }

        .table-responsive {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        table th, table td {
            padding: 12px 8px;
            text-align: left;
            border-bottom: 1px solid #e1e5e9;
        }

        table th {
            font-weight: 500;
            color: var(--gray-color);
            font-size: 13px;
        }

        .status-badge {
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 500;
        }

        .status-pago { background: #e6f4ea; color: var(--secondary-color); }
        .status-pendente { background: #fef7e0; color: var(--warning-color); }

        .alertas-section {
            margin-bottom: 25px;
        }

        .alertas-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 15px;
        }

        .alerta {
            display: flex;
            align-items: center;
            padding: 15px;
            border-radius: 10px;
            border-left: 4px solid;
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .alerta.warning {
            background: #fff8e6;
            border-left-color: var(--warning-color);
            color: #856404;
        }

        .alerta.danger {
            background: #fde8e8;
            border-left-color: var(--danger-color);
            color: #721c24;
        }

        .alerta-icon {
            font-size: 20px;
            margin-right: 12px;
        }

        .quick-actions {
            margin-bottom: 25px;
        }

        .actions-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
        }

        .action-card {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 25px 15px;
            border-radius: 10px;
            text-decoration: none;
            transition: all 0.3s ease;
            text-align: center;
        }

        .action-card.primary {
            background: var(--primary-color);
            color: white;
        }

        .action-card.secondary {
            background: #f8f9fa;
            color: var(--dark-color);
            border: 1px solid #e1e5e9;
        }

        .action-card.warning {
            background: var(--warning-color);
            color: white;
        }

        .action-card.success {
            background: var(--secondary-color);
            color: white;
        }

        .action-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }

        .action-card i {
            font-size: 32px;
            margin-bottom: 10px;
        }

        .chart-container {
            height: 300px;
            margin-top: 20px;
        }

        .products-list {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .product-item {
            display: flex;
            justify-content: between;
            align-items: center;
            padding: 12px;
            border: 1px solid #e1e5e9;
            border-radius: 8px;
            transition: all 0.3s ease;
        }

        .product-item:hover {
            border-color: var(--primary-color);
        }

        .product-info {
            flex: 1;
        }

        .product-name {
            font-weight: 500;
            margin-bottom: 4px;
        }

        .product-sales {
            text-align: right;
        }

        .sales-count {
            font-weight: 600;
            color: var(--primary-color);
        }

        @media (max-width: 1024px) {
            .dashboard-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 768px) {
            .stats-overview {
                grid-template-columns: 1fr;
            }
            
            .actions-grid {
                grid-template-columns: 1fr;
            }
            
            .alertas-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <?php include 'includes/header_gerente.php'; ?>
    
    <div class="container">
        <div class="dashboard-header">
            <div class="user-welcome">
                <?php if (!empty($gerente['foto_perfil'])): ?>
                    <img src="<?= htmlspecialchars($gerente['foto_perfil']) ?>" alt="Foto" class="user-avatar">
                <?php else: ?>
                    <div class="default-avatar">
                        <i class="fas fa-user-tie"></i>
                    </div>
                <?php endif; ?>
                <div>
                    <h1>Painel de Gerência</h1>
                    <p>Bem-vindo, <?= htmlspecialchars($gerente['nome']) ?> | <?= count($equipe) ?> membros na equipe</p>
                </div>
            </div>
        </div>

        <!-- Alertas -->
        <?php if (!empty($alertas)): ?>
        <div class="alertas-section">
            <div class="alertas-grid">
                <?php foreach ($alertas as $alerta): ?>
                <a href="<?= $alerta['link'] ?>" class="alerta <?= $alerta['tipo'] ?>">
                    <div class="alerta-icon">
                        <i class="fas fa-<?= $alerta['icone'] ?>"></i>
                    </div>
                    <div>
                        <strong><?= $alerta['mensagem'] ?></strong>
                    </div>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Estatísticas -->
        <div class="stats-overview">
            <div class="stat-card">
                <div class="stat-header">
                    <div class="stat-icon blue">
                        <i class="fas fa-shopping-cart"></i>
                    </div>
                </div>
                <div class="stat-value"><?= $stats['total_vendas_hoje'] ?></div>
                <div class="stat-label">Vendas Hoje</div>
                <div class="stat-value" style="font-size: 18px; color: var(--primary-color);">
                    MZN <?= number_format($stats['valor_vendas_hoje'], 2, ',', '.') ?>
                </div>
            </div>

            <div class="stat-card success">
                <div class="stat-header">
                    <div class="stat-icon green">
                        <i class="fas fa-bullseye"></i>
                    </div>
                </div>
                <div class="stat-value"><?= number_format($progresso_meta, 0) ?>%</div>
                <div class="stat-label">Meta Mensal</div>
                <div class="stat-comparison <?= $crescimento >= 0 ? 'positive' : 'negative' ?>">
                    <i class="fas fa-<?= $crescimento >= 0 ? 'arrow-up' : 'arrow-down' ?>"></i>
                    <?= number_format(abs($crescimento), 1) ?>% vs mês anterior
                </div>
            </div>

            <div class="stat-card warning">
                <div class="stat-header">
                    <div class="stat-icon orange">
                        <i class="fas fa-box-open"></i>
                    </div>
                </div>
                <div class="stat-value"><?= $stats['produtos_baixo_estoque'] ?></div>
                <div class="stat-label">Estoque Baixo</div>
                <a href="estoque_baixo.php" style="font-size: 12px; color: var(--warning-color); text-decoration: none;">
                    Ver detalhes <i class="fas fa-arrow-right"></i>
                </a>
            </div>

            <div class="stat-card info">
                <div class="stat-header">
                    <div class="stat-icon teal">
                        <i class="fas fa-chart-line"></i>
                    </div>
                </div>
                <div class="stat-value">MZN <?= number_format($stats['ticket_medio'], 2, ',', '.') ?></div>
                <div class="stat-label">Ticket Médio</div>
                <div class="stat-label"><?= $stats['total_vendas_mes'] ?> vendas este mês</div>
            </div>
        </div>

        <!-- Grid Principal -->
        <div class="dashboard-grid">
            <!-- Coluna Esquerda -->
            <div>
                <!-- Performance da Equipe -->
                <div class="grid-section">
                    <h2><i class="fas fa-trophy"></i> Top Vendedores do Mês</h2>
                    <div class="performance-grid">
                        <?php foreach ($top_vendedores as $index => $vendedor): ?>
                        <div class="performance-card">
                            <div style="display: flex; align-items: center; flex: 1;">
                                <div style="width: 30px; text-align: center; margin-right: 15px; font-weight: 700; color: var(--primary-color);">
                                    #<?= $index + 1 ?>
                                </div>
                                <?php if (!empty($vendedor['foto_perfil'])): ?>
                                    <img src="<?= htmlspecialchars($vendedor['foto_perfil']) ?>" alt="Avatar" class="vendedor-avatar">
                                <?php else: ?>
                                    <div class="vendedor-avatar" style="background: #e1e5e9; display: flex; align-items: center; justify-content: center; color: var(--gray-color);">
                                        <i class="fas fa-user"></i>
                                    </div>
                                <?php endif; ?>
                                <div class="vendedor-info">
                                    <h3><?= htmlspecialchars($vendedor['nome']) ?></h3>
                                    <small><?= $vendedor['total_vendas'] ?> vendas | Ticket: MZN <?= number_format($vendedor['ticket_medio'], 2, ',', '.') ?></small>
                                </div>
                            </div>
                            <div class="vendedor-stats">
                                <span class="valor-total">MZN <?= number_format($vendedor['valor_total'], 2, ',', '.') ?></span>
                                <div class="progress-bar">
                                    <div class="progress" style="width: <?= min(100, ($vendedor['valor_total'] / $meta_mensal) * 100) ?>%"></div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Últimas Vendas -->
                <div class="grid-section">
                    <h2><i class="fas fa-history"></i> Últimas Vendas da Equipe</h2>
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Data</th>
                                    <th>Cliente</th>
                                    <th>Valor</th>
                                    <th>Vendedor</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($ultimas_vendas as $venda): ?>
                                <tr>
                                    <td>#<?= $venda['id'] ?></td>
                                    <td><?= date('d/m H:i', strtotime($venda['data_venda'])) ?></td>
                                    <td><?= $venda['cliente'] ?: 'Consumidor Final' ?></td>
                                    <td>MZN <?= number_format($venda['total'], 2, ',', '.') ?></td>
                                    <td><?= $venda['vendedor'] ?></td>
                                    <td>
                                        <span class="status-badge status-<?= $venda['status_pagamento'] ?>">
                                            <?= ucfirst($venda['status_pagamento']) ?>
                                        </span>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Coluna Direita -->
            <div>
                <!-- Produtos Mais Vendidos -->
                <div class="grid-section">
                    <h2><i class="fas fa-fire"></i> Produtos Mais Vendidos</h2>
                    <div class="products-list">
                        <?php foreach ($produtos_mais_vendidos as $produto): ?>
                        <div class="product-item">
                            <div class="product-info">
                                <div class="product-name"><?= htmlspecialchars($produto['nome']) ?></div>
                                <small style="color: var(--gray-color);">
                                    Cód: <?= $produto['codigo_barras'] ?>
                                </small>
                            </div>
                            <div class="product-sales">
                                <div class="sales-count"><?= $produto['quantidade_vendida'] ?> un</div>
                                <small>MZN <?= number_format($produto['valor_total'], 2, ',', '.') ?></small>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Ações Rápidas -->
                <div class="grid-section">
                    <h2><i class="fas fa-bolt"></i> Ações Rápidas</h2>
                    <div class="actions-grid">
                        <a href="nova_venda.php" class="action-card primary">
                            <i class="fas fa-cash-register"></i>
                            <span>Registrar Venda</span>
                        </a>
                        <a href="relatorios.php" class="action-card secondary">
                            <i class="fas fa-chart-bar"></i>
                            <span>Relatórios</span>
                        </a>
                        <a href="gerenciar_equipe.php" class="action-card secondary">
                            <i class="fas fa-users"></i>
                            <span>Minha Equipe</span>
                        </a>
                        <a href="reuniao_equipe.php" class="action-card success">
                            <i class="fas fa-comments"></i>
                            <span>Reunião</span>
                        </a>
                    </div>
                </div>

                <!-- Meta do Mês -->
                <div class="grid-section">
                    <h2><i class="fas fa-target"></i> Progresso da Meta</h2>
                    <div style="text-align: center; padding: 20px 0;">
                        <div style="font-size: 32px; font-weight: 700; color: var(--primary-color); margin-bottom: 10px;">
                            <?= number_format($progresso_meta, 1) ?>%
                        </div>
                        <div style="height: 12px; background: #e1e5e9; border-radius: 6px; overflow: hidden; margin-bottom: 10px;">
                            <div style="height: 100%; background: var(--primary-color); width: <?= $progresso_meta ?>%; transition: width 1s ease;"></div>
                        </div>
                        <div style="font-size: 14px; color: var(--gray-color);">
                            MZN <?= number_format($stats['valor_vendas_mes'], 2, ',', '.') ?> / 
                            MZN <?= number_format($meta_mensal, 2, ',', '.') ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Gráfico de Performance -->
        <div class="grid-section">
            <h2><i class="fas fa-chart-line"></i> Performance da Equipe (Últimos 7 Dias)</h2>
            <div class="chart-container">
                <canvas id="performanceChart"></canvas>
            </div>
        </div>
    </div>

    <script>
        // Gráfico de Performance
        const ctx = document.getElementById('performanceChart').getContext('2d');
        const performanceChart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: ['Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb', 'Dom'],
                datasets: [{
                    label: 'Vendas (MZN)',
                    data: [1200, 1900, 1500, 2200, 1800, 2500, 2100],
                    borderColor: '#1a73e8',
                    backgroundColor: 'rgba(26, 115, 232, 0.1)',
                    fill: true,
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: {
                            color: 'rgba(0,0,0,0.05)'
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        }
                    }
                }
            }
        });

        // Atualização automática de dados
        setInterval(function() {
            fetch('ajax/update_gerente_dashboard.php')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        updateDashboard(data.data);
                    }
                })
                .catch(error => console.error('Erro ao atualizar dashboard:', error));
        }, 30000);

        function updateDashboard(data) {
            // Atualizar contadores
            document.querySelectorAll('.stat-value').forEach((element, index) => {
                if (data.stats && Object.values(data.stats)[index]) {
                    element.textContent = Object.values(data.stats)[index];
                }
            });

            // Atualizar progresso da meta
            const progressElement = document.querySelector('.progress');
            if (progressElement && data.progresso_meta) {
                progressElement.style.width = data.progresso_meta + '%';
            }
        }

        // Animações de entrada
        document.addEventListener('DOMContentLoaded', function() {
            const cards = document.querySelectorAll('.stat-card, .grid-section');
            cards.forEach((card, index) => {
                card.style.opacity = '0';
                card.style.transform = 'translateY(20px)';
                
                setTimeout(() => {
                    card.style.transition = 'all 0.5s ease';
                    card.style.opacity = '1';
                    card.style.transform = 'translateY(0)';
                }, index * 100);
            });
        });

        // Tooltips para os cards
        document.querySelectorAll('.stat-card').forEach(card => {
            card.addEventListener('mouseenter', function() {
                this.style.transform = 'translateY(-5px)';
            });
            
            card.addEventListener('mouseleave', function() {
                this.style.transform = 'translateY(0)';
            });
        });
    </script>
    
    <?php include 'includes/footer.php'; ?>
</body>
</html>