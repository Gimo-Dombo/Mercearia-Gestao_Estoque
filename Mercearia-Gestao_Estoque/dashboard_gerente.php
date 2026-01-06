<?php
session_start();
include 'db.php';

// Verificar se o usuário está logado
if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit();
}

// Verificar se o usuário é gerente ou admin
$is_admin = $_SESSION['is_admin'] ?? false;
$user_name = $_SESSION['nome'] ?? 'Gerente';
$user_id = $_SESSION['usuario_id'] ?? null;

// Se não for admin, verificar se é gerente (você pode adicionar lógica específica para gerentes)
if (!$is_admin) {
    // Aqui você pode adicionar verificação específica para gerentes
    // Por exemplo, verificar se o usuário tem permissão de gerente na tabela usuarios
}

// Processar logout
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: login.php");
    exit();
}

// Obter informações do gerente
$gerente_id = $_SESSION['usuario_id'];
$sqlGerente = "SELECT id, nome, email FROM usuarios WHERE id = ?";
$stmtGerente = $mysqli->prepare($sqlGerente);
$stmtGerente->bind_param("i", $gerente_id);
$stmtGerente->execute();
$resultGerente = $stmtGerente->get_result();

if ($resultGerente->num_rows === 0) {
    header("Location: acesso_negado.php");
    exit();
}

$gerente = $resultGerente->fetch_assoc();

// Obter estatísticas do sistema
$stats = [];
$queries = [
    'total_vendas_hoje' => "SELECT COUNT(*) as total FROM vendas WHERE DATE(data_venda) = CURDATE()",
    'valor_vendas_hoje' => "SELECT COALESCE(SUM(total), 0) as total FROM vendas WHERE DATE(data_venda) = CURDATE()",
    'total_vendas_mes' => "SELECT COUNT(*) as total FROM vendas WHERE MONTH(data_venda) = MONTH(CURRENT_DATE()) AND YEAR(data_venda) = YEAR(CURRENT_DATE())",
    'valor_vendas_mes' => "SELECT COALESCE(SUM(total), 0) as total FROM vendas WHERE MONTH(data_venda) = MONTH(CURRENT_DATE()) AND YEAR(data_venda) = YEAR(CURRENT_DATE())",
    'produtos_baixo_estoque' => "SELECT COUNT(*) as total FROM produtos WHERE quantidade_estoque <= estoque_minimo",
    'clientes_novos_mes' => "SELECT COUNT(*) as total FROM clientes WHERE MONTH(data_criacao) = MONTH(CURRENT_DATE()) AND YEAR(data_criacao) = YEAR(CURRENT_DATE())",
    'ticket_medio' => "SELECT COALESCE(AVG(total), 0) as total FROM vendas WHERE DATE(data_venda) = CURDATE()",
    'vendas_pendentes' => "SELECT COUNT(*) as total FROM pedidos WHERE status = 'pendente'",
    'total_produtos' => "SELECT COUNT(*) as total FROM produtos",
    'total_clientes' => "SELECT COUNT(*) as total FROM clientes"
];

foreach ($queries as $key => $query) {
    $result = $mysqli->query($query);
    if ($result) {
        $row = $result->fetch_assoc();
        $stats[$key] = $row['total'] ?? 0;
    } else {
        $stats[$key] = 0;
    }
}

// Meta mensal (valor fixo para exemplo)
$meta_mensal = 50000;

// Calcular progresso da meta
$progresso_meta = $meta_mensal > 0 ? min(100, ($stats['valor_vendas_mes'] / $meta_mensal) * 100) : 0;

// Últimas vendas
$sqlVendas = "SELECT v.id, v.data_venda, v.total, c.nome as cliente, u.nome as vendedor
              FROM vendas v 
              LEFT JOIN clientes c ON v.cliente_id = c.id 
              LEFT JOIN usuarios u ON v.id = u.id
              ORDER BY v.data_venda DESC LIMIT 8";
$resultVendas = $mysqli->query($sqlVendas);
$ultimas_vendas = [];
while ($row = $resultVendas->fetch_assoc()) {
    $ultimas_vendas[] = $row;
}

// Top produtos mais vendidos
$sqlProdutosVendidos = "SELECT p.nome, SUM(iv.quantidade) as quantidade_vendida,
                       SUM(iv.subtotal) as valor_total
                       FROM itens_venda iv
                       JOIN produtos p ON iv.produto_id = p.id
                       JOIN vendas v ON iv.venda_id = v.id
                       WHERE MONTH(v.data_venda) = MONTH(CURRENT_DATE())
                       GROUP BY p.id, p.nome
                       ORDER BY quantidade_vendida DESC
                       LIMIT 6";
$resultProdutos = $mysqli->query($sqlProdutosVendidos);
$produtos_mais_vendidos = [];
while ($row = $resultProdutos->fetch_assoc()) {
    $produtos_mais_vendidos[] = $row;
}

// Alertas e notificações
$alertas = [];

if ($stats['produtos_baixo_estoque'] > 0) {
    $alertas[] = [
        'tipo' => 'warning',
        'mensagem' => $stats['produtos_baixo_estoque'] . ' produtos com estoque baixo',
        'icone' => 'exclamation-triangle',
        'link' => 'estoque.php'
    ];
}

if ($stats['vendas_pendentes'] > 0) {
    $alertas[] = [
        'tipo' => 'danger',
        'mensagem' => $stats['vendas_pendentes'] . ' pedidos pendentes',
        'icone' => 'clock',
        'link' => 'pedidos.php'
    ];
}

// Comparação com o mês anterior
$sqlMesAnterior = "SELECT COALESCE(SUM(total), 0) as total FROM vendas 
                  WHERE MONTH(data_venda) = MONTH(CURRENT_DATE() - INTERVAL 1 MONTH)
                  AND YEAR(data_venda) = YEAR(CURRENT_DATE() - INTERVAL 1 MONTH)";
$resultMesAnterior = $mysqli->query($sqlMesAnterior);
$valor_mes_anterior = $resultMesAnterior->fetch_assoc()['total'] ?? 0;

$crescimento = $valor_mes_anterior > 0 ? 
    (($stats['valor_vendas_mes'] - $valor_mes_anterior) / $valor_mes_anterior) * 100 : 0;

// Dados para gráfico (últimos 7 dias)
$vendas_ultimos_7_dias = [];
for ($i = 6; $i >= 0; $i--) {
    $data = date('Y-m-d', strtotime("-$i days"));
    $sqlDia = "SELECT COALESCE(SUM(total), 0) as total FROM vendas WHERE DATE(data_venda) = '$data'";
    $resultDia = $mysqli->query($sqlDia);
    $total_dia = $resultDia->fetch_assoc()['total'];
    $vendas_ultimos_7_dias[] = $total_dia;
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Gerente - Sistema Mercearia</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root {
            --primary-color: #6366f1;
            --primary-dark: #4f46e5;
            --primary-light: #8b5cf6;
            --secondary-color: #64748b;
            --success-color: #10b981;
            --warning-color: #f59e0b;
            --danger-color: #ef4444;
            --info-color: #06b6d4;
            --dark-color: #1e293b;
            --light-color: #f8fafc;
            
            --gradient-primary: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            --gradient-success: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
            --gradient-warning: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            --gradient-danger: linear-gradient(135deg, #fd746c 0%, #ff9068 100%);
            
            --shadow-sm: 0 1px 3px rgba(0,0,0,0.12), 0 1px 2px rgba(0,0,0,0.24);
            --shadow-md: 0 4px 6px rgba(0,0,0,0.1), 0 1px 3px rgba(0,0,0,0.08);
            --shadow-lg: 0 10px 25px rgba(0,0,0,0.1), 0 5px 10px rgba(0,0,0,0.05);
            --shadow-xl: 0 20px 40px rgba(0,0,0,0.15);
            
            --border-radius: 12px;
            --border-radius-lg: 16px;
            --border-radius-xl: 20px;
            
            --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            background-attachment: fixed;
            color: var(--dark-color);
            font-family: 'Inter', 'Segoe UI', system-ui, -apple-system, sans-serif;
            min-height: 100vh;
        }

        .dashboard-container {
            min-height: 100vh;
            padding: 20px;
            position: relative;
        }

        .dashboard-container::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            height: 100vh;
            background: linear-gradient(135deg, rgba(102, 126, 234, 0.1) 0%, rgba(118, 75, 162, 0.1) 100%);
            z-index: -1;
        }

        .dashboard-header {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: var(--border-radius-lg);
            box-shadow: var(--shadow-lg);
            padding: 1.5rem 2rem;
            margin-bottom: 2rem;
            border: 1px solid rgba(255, 255, 255, 0.2);
            position: relative;
            overflow: hidden;
        }

        .dashboard-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--gradient-primary);
        }

        .welcome-section h1 {
            font-size: 2.2rem;
            font-weight: 800;
            background: var(--gradient-primary);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 0.5rem;
        }

        .user-menu {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .user-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: var(--gradient-primary);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            font-size: 1.2rem;
            box-shadow: var(--shadow-md);
        }

        .logout-btn {
            background: var(--danger-color);
            color: white;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: var(--border-radius);
            font-weight: 600;
            transition: var(--transition);
            display: flex;
            align-items: center;
            gap: 0.5rem;
            text-decoration: none;
        }

        .logout-btn:hover {
            background: #dc2626;
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
            color: white;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: var(--border-radius-lg);
            box-shadow: var(--shadow-md);
            padding: 1.5rem;
            display: flex;
            align-items: center;
            gap: 1rem;
            transition: var(--transition);
            border: 1px solid rgba(255, 255, 255, 0.2);
            position: relative;
            overflow: hidden;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
        }

        .stat-card.primary::before { background: var(--gradient-primary); }
        .stat-card.success::before { background: var(--gradient-success); }
        .stat-card.warning::before { background: var(--gradient-warning); }
        .stat-card.danger::before { background: var(--gradient-danger); }

        .stat-card:hover {
            transform: translateY(-8px);
            box-shadow: var(--shadow-xl);
        }

        .stat-icon {
            width: 70px;
            height: 70px;
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            color: white;
            flex-shrink: 0;
            box-shadow: var(--shadow-md);
        }

        .stat-card.primary .stat-icon { background: var(--gradient-primary); }
        .stat-card.success .stat-icon { background: var(--gradient-success); }
        .stat-card.warning .stat-icon { background: var(--gradient-warning); }
        .stat-card.danger .stat-icon { background: var(--gradient-danger); }

        .stat-content {
            flex: 1;
        }

        .stat-content h3 {
            font-size: 2rem;
            font-weight: 800;
            margin-bottom: 0.25rem;
            color: var(--dark-color);
        }

        .stat-content p {
            color: var(--secondary-color);
            font-size: 0.9rem;
            margin-bottom: 0.5rem;
        }

        .stat-trend {
            display: flex;
            align-items: center;
            gap: 0.25rem;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .trend-up { color: var(--success-color); }
        .trend-down { color: var(--danger-color); }

        .main-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 2rem;
            margin-bottom: 2rem;
        }

        @media (max-width: 1200px) {
            .main-grid {
                grid-template-columns: 1fr;
            }
        }

        .info-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: var(--border-radius-lg);
            box-shadow: var(--shadow-md);
            padding: 1.5rem;
            transition: var(--transition);
            border: 1px solid rgba(255, 255, 255, 0.2);
            margin-bottom: 1.5rem;
        }

        .info-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
            padding-bottom: 0.75rem;
            border-bottom: 2px solid var(--light-color);
        }

        .card-header h4 {
            color: var(--dark-color);
            font-size: 1.1rem;
            font-weight: 600;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .table-responsive {
            border-radius: var(--border-radius);
            overflow: hidden;
            box-shadow: var(--shadow-sm);
        }

        .table th {
            background: var(--light-color);
            font-weight: 600;
            color: var(--secondary-color);
            border: none;
            padding: 1rem;
        }

        .table td {
            padding: 1rem;
            border-color: #f1f5f9;
            vertical-align: middle;
        }

        .status-badge {
            padding: 0.35rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
        }

        .badge-success { background: #dcfce7; color: #166534; }
        .badge-warning { background: #fef3c7; color: #92400e; }
        .badge-danger { background: #fee2e2; color: #991b1b; }

        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 1rem;
            margin: 2rem 0;
        }

        .action-btn {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: var(--border-radius);
            padding: 1.5rem 1rem;
            text-align: center;
            text-decoration: none;
            color: var(--dark-color);
            transition: var(--transition);
            box-shadow: var(--shadow-sm);
        }

        .action-btn:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
            color: var(--primary-color);
            text-decoration: none;
        }

        .action-icon {
            font-size: 2rem;
            margin-bottom: 0.5rem;
            display: block;
        }

        .chart-container {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: var(--border-radius-lg);
            box-shadow: var(--shadow-md);
            padding: 1.5rem;
            margin-bottom: 1.5rem;
        }

        .chart-wrapper {
            position: relative;
            height: 300px;
        }

        .alert-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: var(--border-radius);
            padding: 1rem;
            margin-bottom: 1rem;
            border-left: 4px solid;
            transition: var(--transition);
        }

        .alert-card.warning {
            border-left-color: var(--warning-color);
            background: rgba(245, 158, 11, 0.05);
        }

        .alert-card.danger {
            border-left-color: var(--danger-color);
            background: rgba(239, 68, 68, 0.05);
        }

        .alert-card:hover {
            transform: translateX(5px);
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .fade-in-up {
            animation: fadeInUp 0.6s ease-out;
        }

        @media (max-width: 768px) {
            .dashboard-container {
                padding: 10px;
            }

            .dashboard-header {
                padding: 1.5rem;
            }

            .welcome-section h1 {
                font-size: 1.8rem;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }

            .main-grid {
                gap: 1rem;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <!-- Header -->
        <div class="dashboard-header fade-in-up">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <div class="welcome-section">
                        <h1>Painel Gerencial 🎯</h1>
                        <p class="text-muted">Bem-vindo, <?php echo htmlspecialchars($gerente['nome']); ?></p>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="user-menu justify-content-end">
                        <div class="user-avatar">
                            <?php echo strtoupper(substr($gerente['nome'], 0, 1)); ?>
                        </div>
                        <a href="dashboard.php" class="btn btn-outline-primary me-2">
                            <i class="bi bi-speedometer2"></i> Dashboard Geral
                        </a>
                        <a href="?logout=true" class="logout-btn" onclick="return confirm('Tem certeza que deseja sair?')">
                            <i class="bi bi-box-arrow-right"></i> Sair
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Alertas -->
        <?php if (!empty($alertas)): ?>
        <div class="fade-in-up">
            <?php foreach ($alertas as $alerta): ?>
            <a href="<?= $alerta['link'] ?>" class="alert-card <?= $alerta['tipo'] ?> text-decoration-none">
                <div class="d-flex align-items-center">
                    <i class="bi bi-<?= $alerta['icone'] ?> text-<?= $alerta['tipo'] ?> me-2 fs-5"></i>
                    <span class="text-dark"><?= $alerta['mensagem'] ?></span>
                </div>
            </a>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <!-- Quick Actions -->
        <div class="quick-actions fade-in-up">
            <a href="nova_venda.php" class="action-btn">
                <i class="bi bi-cart-plus action-icon text-primary"></i>
                Nova Venda
            </a>
            <a href="relatorios.php" class="action-btn">
                <i class="bi bi-graph-up action-icon text-success"></i>
                Relatórios
            </a>
            <a href="gerenciar_equipe.php" class="action-btn">
                <i class="bi bi-people action-icon text-warning"></i>
                Equipe
            </a>
            <a href="estoque.php" class="action-btn">
                <i class="bi bi-clipboard-data action-icon text-danger"></i>
                Estoque
            </a>
            <a href="configuracoes.php" class="action-btn">
                <i class="bi bi-gear action-icon text-info"></i>
                Configurações
            </a>
        </div>

        <!-- Stats Grid -->
        <div class="stats-grid">
            <div class="stat-card primary fade-in-up">
                <div class="stat-icon">
                    <i class="bi bi-currency-dollar"></i>
                </div>
                <div class="stat-content">
                    <h3><?= number_format($stats['valor_vendas_hoje'], 2, ',', '.') ?> MT</h3>
                    <p>Vendas Hoje</p>
                    <div class="stat-trend <?= $stats['valor_vendas_hoje'] > 0 ? 'trend-up' : 'trend-down' ?>">
                        <i class="bi bi-arrow-<?= $stats['valor_vendas_hoje'] > 0 ? 'up' : 'down' ?>"></i>
                        <?= $stats['total_vendas_hoje'] ?> transações
                    </div>
                </div>
            </div>

            <div class="stat-card success fade-in-up">
                <div class="stat-icon">
                    <i class="bi bi-bullseye"></i>
                </div>
                <div class="stat-content">
                    <h3><?= number_format($progresso_meta, 1) ?>%</h3>
                    <p>Meta Mensal</p>
                    <div class="stat-trend <?= $crescimento >= 0 ? 'trend-up' : 'trend-down' ?>">
                        <i class="bi bi-arrow-<?= $crescimento >= 0 ? 'up' : 'down' ?>"></i>
                        <?= number_format(abs($crescimento), 1) ?>%
                    </div>
                </div>
            </div>

            <div class="stat-card warning fade-in-up">
                <div class="stat-icon">
                    <i class="bi bi-exclamation-triangle"></i>
                </div>
                <div class="stat-content">
                    <h3><?= $stats['produtos_baixo_estoque'] ?></h3>
                    <p>Estoque Baixo</p>
                    <small class="text-muted">Atenção necessária</small>
                </div>
            </div>

            <div class="stat-card danger fade-in-up">
                <div class="stat-icon">
                    <i class="bi bi-clock"></i>
                </div>
                <div class="stat-content">
                    <h3><?= $stats['vendas_pendentes'] ?></h3>
                    <p>Pedidos Pendentes</p>
                    <small class="text-muted">Precisa de ação</small>
                </div>
            </div>
        </div>

        <!-- Main Grid -->
        <div class="main-grid">
            <!-- Left Column -->
            <div class="left-column">
                <!-- Performance Chart -->
                <div class="chart-container fade-in-up">
                    <div class="card-header">
                        <h4><i class="bi bi-bar-chart"></i> Performance (Últimos 7 Dias)</h4>
                    </div>
                    <div class="chart-wrapper">
                        <canvas id="performanceChart"></canvas>
                    </div>
                </div>

                <!-- Últimas Vendas -->
                <div class="info-card fade-in-up">
                    <div class="card-header">
                        <h4><i class="bi bi-receipt"></i> Últimas Vendas</h4>
                        <a href="vendas.php" class="btn btn-sm btn-outline-primary">Ver Todas</a>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Data/Hora</th>
                                    <th>Cliente</th>
                                    <th>Valor</th>
                                    <th>Vendedor</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($ultimas_vendas)): ?>
                                <?php foreach ($ultimas_vendas as $venda): ?>
                                <tr>
                                    <td>#<?= str_pad($venda['id'], 4, '0', STR_PAD_LEFT) ?></td>
                                    <td><?= date('d/m H:i', strtotime($venda['data_venda'])) ?></td>
                                    <td><?= htmlspecialchars($venda['cliente'] ?? 'Consumidor Final') ?></td>
                                    <td><?= number_format($venda['total'], 2, ',', '.') ?> MT</td>
                                    <td><?= htmlspecialchars($venda['vendedor'] ?? 'Sistema') ?></td>
                                </tr>
                                <?php endforeach; ?>
                                <?php else: ?>
                                <tr>
                                    <td colspan="5" class="text-center text-muted">Nenhuma venda encontrada</td>
                                </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Right Column -->
            <div class="right-column">
                <!-- Meta Progress -->
                <div class="info-card fade-in-up">
                    <div class="card-header">
                        <h4><i class="bi bi-bullseye"></i> Progresso da Meta</h4>
                    </div>
                    
                    <div class="text-center py-3">
                        <div class="mb-3">
                            <h2 class="text-primary"><?= number_format($progresso_meta, 1) ?>%</h2>
                            <p class="text-muted mb-0">Concluído</p>
                        </div>
                        
                        <div class="progress" style="height: 12px; margin-bottom: 1rem;">
                            <div class="progress-bar bg-primary" role="progressbar" 
                                 style="width: <?= $progresso_meta ?>%" 
                                 aria-valuenow="<?= $progresso_meta ?>" 
                                 aria-valuemin="0" 
                                 aria-valuemax="100">
                            </div>
                        </div>
                        
                        <div class="row text-center">
                            <div class="col-6">
                                <small class="text-muted">Atual</small>
                                <div class="fw-bold"><?= number_format($stats['valor_vendas_mes'], 2, ',', '.') ?> MT</div>
                            </div>
                            <div class="col-6">
                                <small class="text-muted">Meta</small>
                                <div class="fw-bold"><?= number_format($meta_mensal, 2, ',', '.') ?> MT</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Produtos Mais Vendidos -->
                <div class="info-card fade-in-up">
                    <div class="card-header">
                        <h4><i class="bi bi-trophy"></i> Produtos Mais Vendidos</h4>
                    </div>
                    <div class="list-group list-group-flush">
                        <?php if (!empty($produtos_mais_vendidos)): ?>
                        <?php foreach ($produtos_mais_vendidos as $index => $produto): ?>
                        <div class="list-group-item d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="mb-1"><?= htmlspecialchars($produto['nome']) ?></h6>
                                <small class="text-muted"><?= $produto['quantidade_vendida'] ?> unidades</small>
                            </div>
                            <div class="text-end">
                                <span class="badge bg-primary rounded-pill"><?= number_format($produto['valor_total'], 2, ',', '.') ?> MT</span>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        <?php else: ?>
                        <div class="list-group-item text-center text-muted">
                            Nenhum produto vendido este mês
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Estatísticas Rápidas -->
                <div class="info-card fade-in-up">
                    <div class="card-header">
                        <h4><i class="bi bi-info-circle"></i> Estatísticas</h4>
                    </div>
                    <div class="row text-center">
                        <div class="col-6 mb-3">
                            <div class="text-primary fw-bold fs-4"><?= $stats['total_produtos'] ?></div>
                            <small class="text-muted">Produtos</small>
                        </div>
                        <div class="col-6 mb-3">
                            <div class="text-success fw-bold fs-4"><?= $stats['total_clientes'] ?></div>
                            <small class="text-muted">Clientes</small>
                        </div>
                        <div class="col-6">
                            <div class="text-warning fw-bold fs-4"><?= $stats['total_vendas_mes'] ?></div>
                            <small class="text-muted">Vendas/Mês</small>
                        </div>
                        <div class="col-6">
                            <div class="text-info fw-bold fs-4"><?= number_format($stats['ticket_medio'], 2, ',', '.') ?> MT</div>
                            <small class="text-muted">Ticket Médio</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Gráfico de Performance
        const performanceCtx = document.getElementById('performanceChart').getContext('2d');
        const performanceChart = new Chart(performanceCtx, {
            type: 'line',
            data: {
                labels: <?= json_encode(array_map(function($i) {
                    return date('d/m', strtotime("-$i days"));
                }, range(6, 0))) ?>,
                datasets: [{
                    label: 'Vendas (MT)',
                    data: <?= json_encode($vendas_ultimos_7_dias) ?>,
                    borderColor: '#6366f1',
                    backgroundColor: 'rgba(99, 102, 241, 0.1)',
                    borderWidth: 3,
                    fill: true,
                    tension: 0.4,
                    pointBackgroundColor: '#6366f1',
                    pointBorderColor: '#ffffff',
                    pointBorderWidth: 2,
                    pointRadius: 6,
                    pointHoverRadius: 8
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        backgroundColor: 'rgba(30, 41, 59, 0.9)',
                        titleColor: '#f8fafc',
                        bodyColor: '#f8fafc',
                        borderColor: '#6366f1',
                        borderWidth: 1,
                        callbacks: {
                            label: function(context) {
                                return 'Vendas: ' + context.parsed.y.toLocaleString('pt-PT', {
                                    minimumFractionDigits: 2
                                }) + ' MT';
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: {
                            color: 'rgba(148, 163, 184, 0.1)'
                        },
                        ticks: {
                            color: '#64748b',
                            callback: function(value) {
                                return value.toLocaleString('pt-PT', {
                                    minimumFractionDigits: 2
                                }) + ' MT';
                            }
                        }
                    },
                    x: {
                        grid: {
                            color: 'rgba(148, 163, 184, 0.1)'
                        },
                        ticks: {
                            color: '#64748b'
                        }
                    }
                }
            }
        });

        // Sistema de Atualização em Tempo Real
        class DashboardGerente {
            constructor() {
                this.init();
                this.startAutoRefresh();
            }

            init() {
                this.bindEvents();
                this.initializeAnimations();
            }

            bindEvents() {
                // Filtro rápido por período
                document.addEventListener('click', (e) => {
                    if (e.target.closest('[data-period]')) {
                        this.filterByPeriod(e.target.closest('[data-period]').dataset.period);
                    }
                });

                // Exportar dados
                document.addEventListener('click', (e) => {
                    if (e.target.closest('[data-export]')) {
                        this.exportData(e.target.closest('[data-export]').dataset.export);
                    }
                });
            }

            initializeAnimations() {
                // Animações de entrada
                const elements = document.querySelectorAll('.fade-in-up');
                elements.forEach((el, index) => {
                    el.style.animationDelay = `${index * 0.1}s`;
                });

                // Efeitos de hover nos cards
                document.querySelectorAll('.stat-card, .info-card, .action-btn').forEach(card => {
                    card.addEventListener('mouseenter', function() {
                        this.style.transform = 'translateY(-8px)';
                    });
                    
                    card.addEventListener('mouseleave', function() {
                        this.style.transform = 'translateY(0)';
                    });
                });
            }

            async startAutoRefresh() {
                // Atualizar dados a cada 60 segundos
                setInterval(() => {
                    this.refreshData();
                }, 60000);
            }

            async refreshData() {
                try {
                    const response = await fetch('ajax/update_gerente_dashboard.php');
                    const data = await response.json();

                    if (data.success) {
                        this.updateDashboard(data);
                        this.showNotification('Dados atualizados com sucesso!', 'success');
                    }
                } catch (error) {
                    console.error('Erro ao atualizar dashboard:', error);
                    this.showNotification('Erro ao atualizar dados', 'error');
                }
            }

            updateDashboard(data) {
                // Atualizar estatísticas
                if (data.stats) {
                    Object.keys(data.stats).forEach(key => {
                        const element = document.querySelector(`[data-stat="${key}"]`);
                        if (element) {
                            element.textContent = data.stats[key];
                        }
                    });
                }

                // Atualizar progresso da meta
                if (data.progresso_meta) {
                    const progressBar = document.querySelector('.progress-bar');
                    const progressText = document.querySelector('.progress-percent');
                    
                    if (progressBar) {
                        progressBar.style.width = data.progresso_meta + '%';
                        progressBar.setAttribute('aria-valuenow', data.progresso_meta);
                    }
                    
                    if (progressText) {
                        progressText.textContent = data.progresso_meta.toFixed(1) + '%';
                    }
                }

                // Atualizar gráfico
                if (data.chartData) {
                    performanceChart.data.datasets[0].data = data.chartData;
                    performanceChart.update();
                }
            }

            filterByPeriod(period) {
                const periods = {
                    'today': 'Hoje',
                    'week': 'Esta Semana',
                    'month': 'Este Mês',
                    'year': 'Este Ano'
                };

                this.showNotification(`Filtrando por: ${periods[period]}`, 'info');
                
                // Aqui você implementaria a lógica de filtro
                console.log('Filtrando por período:', period);
            }

            exportData(type) {
                const types = {
                    'vendas': 'vendas',
                    'produtos': 'produtos',
                    'clientes': 'clientes'
                };

                this.showNotification(`Exportando dados de ${types[type]}...`, 'info');
                
                // Simulação de exportação
                setTimeout(() => {
                    this.showNotification('Exportação concluída com sucesso!', 'success');
                }, 2000);
            }

            showNotification(message, type = 'info') {
                // Criar notificação
                const notification = document.createElement('div');
                notification.className = `alert alert-${type} alert-dismissible fade show position-fixed`;
                notification.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 300px;';
                notification.innerHTML = `
                    ${message}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                `;
                
                document.body.appendChild(notification);

                // Remover após 5 segundos
                setTimeout(() => {
                    if (notification.parentNode) {
                        notification.remove();
                    }
                }, 5000);
            }

            // Método para buscar dados em tempo real
            async fetchRealTimeData() {
                try {
                    const response = await fetch('ajax/real_time_data.php');
                    const data = await response.json();
                    
                    if (data.success) {
                        this.updateRealTimeWidgets(data);
                    }
                } catch (error) {
                    console.error('Erro ao buscar dados em tempo real:', error);
                }
            }

            updateRealTimeWidgets(data) {
                // Atualizar widgets em tempo real
                if (data.vendas_hoje) {
                    const element = document.querySelector('[data-realtime="vendas_hoje"]');
                    if (element) {
                        element.textContent = data.vendas_hoje;
                    }
                }

                if (data.valor_hoje) {
                    const element = document.querySelector('[data-realtime="valor_hoje"]');
                    if (element) {
                        element.textContent = data.valor_hoje.toLocaleString('pt-BR', {
                            minimumFractionDigits: 2
                        }) + ' MT';
                    }
                }
            }
        }

        // Inicializar dashboard
        const dashboard = new DashboardGerente();

        // Atualizar data e hora em tempo real
        function updateDateTime() {
            const now = new Date();
            const options = { 
                weekday: 'long', 
                year: 'numeric', 
                month: 'long', 
                day: 'numeric',
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit'
            };
            
            const dateTimeString = now.toLocaleDateString('pt-BR', options);
            const dateTimeElement = document.getElementById('currentDateTime');
            
            if (dateTimeElement) {
                dateTimeElement.textContent = dateTimeString;
            }
        }

        // Inicializar e atualizar a cada segundo
        updateDateTime();
        setInterval(updateDateTime, 1000);

        // Keyboard shortcuts
        document.addEventListener('keydown', (e) => {
            if (e.ctrlKey || e.metaKey) {
                switch(e.key) {
                    case '1':
                        e.preventDefault();
                        window.location.href = 'nova_venda.php';
                        break;
                    case '2':
                        e.preventDefault();
                        window.location.href = 'relatorios.php';
                        break;
                    case '3':
                        e.preventDefault();
                        window.location.href = 'estoque.php';
                        break;
                    case 'r':
                        e.preventDefault();
                        dashboard.refreshData();
                        break;
                }
            }
        });

        // Mostrar atalhos de teclado
        document.addEventListener('keydown', (e) => {
            if (e.key === 'F1') {
                e.preventDefault();
                dashboard.showNotification(`
                    <strong>Atalhos do Teclado:</strong><br>
                    Ctrl+1 - Nova Venda<br>
                    Ctrl+2 - Relatórios<br>
                    Ctrl+3 - Estoque<br>
                    Ctrl+R - Atualizar<br>
                    F1 - Ajuda
                `, 'info');
            }
        });
    </script>
</body>
</html>