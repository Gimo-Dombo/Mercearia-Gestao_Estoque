<?php
session_start();
require 'db.php';
require 'auth.php';

// Verificar se o usuário é administrador
if ($_SESSION['nivel_acesso'] !== 'admin') {
    header("Location: acesso_negado.php");
    exit();
}

// Configurações de timezone
date_default_timezone_set('Africa/Maputo');

// Obter estatísticas com tratamento de erros
$stats = [];
$queries = [
    'total_usuarios' => "SELECT COUNT(*) as total FROM usuarios",
    'total_produtos' => "SELECT COUNT(*) as total FROM produtos WHERE ativo = 1",
    'total_vendas_mes' => "SELECT COALESCE(SUM(total), 0) as total FROM vendas WHERE MONTH(data_venda) = MONTH(CURRENT_DATE()) AND YEAR(data_venda) = YEAR(CURRENT_DATE())",
    'total_vendas_semana' => "SELECT COALESCE(SUM(total), 0) as total FROM vendas WHERE YEARWEEK(data_venda) = YEARWEEK(CURRENT_DATE())",
    'total_vendas_hoje' => "SELECT COALESCE(SUM(total), 0) as total FROM vendas WHERE DATE(data_venda) = CURDATE()",
    'produtos_baixo_estoque' => "SELECT COUNT(*) as total FROM produtos WHERE quantidade_estoque < estoque_minimo AND ativo = 1",
    'produtos_vencidos' => "SELECT COUNT(*) as total FROM produtos WHERE data_validade < CURRENT_DATE() AND ativo = 1",
    'produtos_sem_venda' => "SELECT COUNT(*) as total FROM produtos WHERE id NOT IN (SELECT DISTINCT produto_id FROM itens_venda) AND ativo = 1",
    'promocoes_ativas' => "SELECT COUNT(*) as total FROM promocoes WHERE data_inicio <= CURRENT_DATE() AND data_fim >= CURRENT_DATE() AND ativo = 1",
    'vendas_pendentes' => "SELECT COUNT(*) as total FROM vendas WHERE status = 'pendente'",
    'clientes_novos_mes' => "SELECT COUNT(*) as total FROM usuarios WHERE MONTH(data_cadastro) = MONTH(CURRENT_DATE()) AND YEAR(data_cadastro) = YEAR(CURRENT_DATE()) AND tipo = 'cliente'",
    'total_clientes' => "SELECT COUNT(*) as total FROM clientes"
];

// Executar todas as queries com tratamento de erro
foreach ($queries as $key => $query) {
    try {
        $result = $mysqli->query($query);
        $stats[$key] = $result ? ($result->fetch_assoc()['total'] ?? 0) : 0;
    } catch (Exception $e) {
        $stats[$key] = 0;
        error_log("Erro na query $key: " . $e->getMessage());
    }
}

// Calcular crescimento em relação ao mês anterior
$vendas_mes_anterior = $mysqli->query("
    SELECT COALESCE(SUM(total), 0) as total 
    FROM vendas 
    WHERE MONTH(data_venda) = MONTH(CURRENT_DATE() - INTERVAL 1 MONTH) 
    AND YEAR(data_venda) = YEAR(CURRENT_DATE() - INTERVAL 1 MONTH)
")->fetch_assoc()['total'];

$crescimento_vendas = $vendas_mes_anterior > 0 ? 
    (($stats['total_vendas_mes'] - $vendas_mes_anterior) / $vendas_mes_anterior) * 100 : 0;

// Dados para gráficos
$vendas_ultimos_7_dias = [];
for ($i = 6; $i >= 0; $i--) {
    $data = date('Y-m-d', strtotime("-$i days"));
    $result = $mysqli->query("
        SELECT COALESCE(SUM(total), 0) as total 
        FROM vendas 
        WHERE DATE(data_venda) = '$data'
    ")->fetch_assoc();
    $vendas_ultimos_7_dias[] = [
        'data' => date('d/m', strtotime($data)),
        'total' => floatval($result['total'])
    ];
}

// Produtos mais vendidos
$produtos_mais_vendidos = $mysqli->query("
    SELECT p.nome, SUM(iv.quantidade) as total_vendido, COALESCE(SUM(iv.subtotal), 0) as valor_total
    FROM produtos p
    JOIN itens_venda iv ON p.id = iv.produto_id
    JOIN vendas v ON iv.venda_id = v.id
    WHERE v.data_venda >= DATE_SUB(CURRENT_DATE(), INTERVAL 30 DAY)
    GROUP BY p.id, p.nome
    ORDER BY total_vendido DESC
    LIMIT 5
")->fetch_all(MYSQLI_ASSOC);

// Últimas vendas
$ultimas_vendas = $mysqli->query("
    SELECT v.id, v.data_venda, v.total, c.nome as cliente, u.nome as vendedor
    FROM vendas v 
    LEFT JOIN clientes c ON v.cliente_id = c.id 
    LEFT JOIN usuarios u ON v.usuario_id = u.id
    ORDER BY v.data_venda DESC 
    LIMIT 8
")->fetch_all(MYSQLI_ASSOC);

// Últimos usuários
$ultimos_usuarios = $mysqli->query("
    SELECT id, nome, email, data_cadastro, nivel_acesso 
    FROM usuarios 
    ORDER BY data_cadastro DESC 
    LIMIT 8
")->fetch_all(MYSQLI_ASSOC);

// Vendas por categoria
$vendas_por_categoria = $mysqli->query("
    SELECT c.nome as categoria, COALESCE(SUM(iv.subtotal), 0) as total
    FROM categorias c
    JOIN produtos p ON c.id = p.categoria_id
    JOIN itens_venda iv ON p.id = iv.produto_id
    JOIN vendas v ON iv.venda_id = v.id
    WHERE v.data_venda >= DATE_SUB(CURRENT_DATE(), INTERVAL 30 DAY)
    GROUP BY c.id, c.nome
    ORDER BY total DESC
    LIMIT 5
")->fetch_all(MYSQLI_ASSOC);

// Métricas de performance
$ticket_medio = $stats['total_vendas_mes'] > 0 ? 
    $stats['total_vendas_mes'] / $mysqli->query("SELECT COUNT(*) as total FROM vendas WHERE MONTH(data_venda) = MONTH(CURRENT_DATE())")->fetch_assoc()['total'] : 0;

// Alertas do sistema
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

if ($stats['produtos_vencidos'] > 0) {
    $alertas[] = [
        'tipo' => 'danger',
        'mensagem' => $stats['produtos_vencidos'] . ' produtos vencidos',
        'icone' => 'calendar-x',
        'link' => 'produtos_vencidos.php'
    ];
}
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - Sistema Mercearia</title>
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
            cursor: pointer;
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

        .current-time {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--primary-color);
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
                        <h1>Painel Administrativo 👑</h1>
                        <p class="text-muted">Bem-vindo, <?php echo htmlspecialchars($_SESSION['nome']); ?> | Controle total do sistema</p>
                        <div class="current-time" id="currentTime"></div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="user-menu justify-content-end">
                        <div class="user-avatar">
                            <?php echo strtoupper(substr($_SESSION['nome'], 0, 1)); ?>
                        </div>
                        <a href="dashboard.php" class="btn btn-outline-primary me-2">
                            <i class="bi bi-speedometer2"></i> Dashboard Geral
                        </a>
                        <a href="logout.php" class="btn btn-danger" onclick="return confirm('Tem certeza que deseja sair?')">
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
            <a href="gerenciar_usuarios.php" class="action-btn">
                <i class="bi bi-people action-icon text-primary"></i>
                Gerenciar Usuários
            </a>
            <a href="gerenciar_produtos.php" class="action-btn">
                <i class="bi bi-box-seam action-icon text-success"></i>
                Gerenciar Produtos
            </a>
            <a href="relatorios.php" class="action-btn">
                <i class="bi bi-graph-up action-icon text-warning"></i>
                Relatórios
            </a>
            <a href="configuracoes.php" class="action-btn">
                <i class="bi bi-gear action-icon text-danger"></i>
                Configurações
            </a>
            <a href="backup.php" class="action-btn">
                <i class="bi bi-database action-icon text-info"></i>
                Backup
            </a>
            <a href="logs.php" class="action-btn">
                <i class="bi bi-list-check action-icon text-secondary"></i>
                Logs do Sistema
            </a>
        </div>

        <!-- Stats Grid -->
        <div class="stats-grid">
            <div class="stat-card primary fade-in-up" onclick="sistemaAdmin.navegarPara('relatorios_vendas.php')">
                <div class="stat-icon">
                    <i class="bi bi-currency-dollar"></i>
                </div>
                <div class="stat-content">
                    <h3><?= number_format($stats['total_vendas_mes'], 2, ',', '.') ?> MT</h3>
                    <p>Receita Mensal</p>
                    <div class="stat-trend <?= $crescimento_vendas >= 0 ? 'trend-up' : 'trend-down' ?>">
                        <i class="bi bi-arrow-<?= $crescimento_vendas >= 0 ? 'up' : 'down' ?>"></i>
                        <?= number_format(abs($crescimento_vendas), 1) ?>% vs mês anterior
                    </div>
                </div>
            </div>

            <div class="stat-card success fade-in-up" onclick="sistemaAdmin.navegarPara('vendas.php')">
                <div class="stat-icon">
                    <i class="bi bi-cart-check"></i>
                </div>
                <div class="stat-content">
                    <h3><?= number_format($stats['total_vendas_hoje'], 2, ',', '.') ?> MT</h3>
                    <p>Vendas Hoje</p>
                    <div class="stat-trend trend-up">
                        <i class="bi bi-arrow-up"></i>
                        <?= $stats['total_vendas_semana'] > 0 ? number_format(($stats['total_vendas_hoje'] / $stats['total_vendas_semana']) * 100, 1) : '0' ?>% da semana
                    </div>
                </div>
            </div>

            <div class="stat-card warning fade-in-up" onclick="sistemaAdmin.navegarPara('gerenciar_usuarios.php')">
                <div class="stat-icon">
                    <i class="bi bi-people"></i>
                </div>
                <div class="stat-content">
                    <h3><?= $stats['total_usuarios'] ?></h3>
                    <p>Total de Usuários</p>
                    <small class="text-muted"><?= $stats['clientes_novos_mes'] ?> novos este mês</small>
                </div>
            </div>

            <div class="stat-card danger fade-in-up" onclick="sistemaAdmin.navegarPara('gerenciar_produtos.php')">
                <div class="stat-icon">
                    <i class="bi bi-box-seam"></i>
                </div>
                <div class="stat-content">
                    <h3><?= $stats['total_produtos'] ?></h3>
                    <p>Produtos Cadastrados</p>
                    <small class="text-muted"><?= $stats['produtos_baixo_estoque'] ?> com estoque baixo</small>
                </div>
            </div>
        </div>

        <!-- Main Grid -->
        <div class="main-grid">
            <!-- Left Column -->
            <div class="left-column">
                <!-- Performance Charts -->
                <div class="chart-container fade-in-up">
                    <div class="card-header">
                        <h4><i class="bi bi-bar-chart"></i> Performance de Vendas</h4>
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
                <!-- Vendas por Categoria -->
                <div class="chart-container fade-in-up">
                    <div class="card-header">
                        <h4><i class="bi bi-pie-chart"></i> Vendas por Categoria</h4>
                    </div>
                    <div class="chart-wrapper">
                        <canvas id="categoriaChart"></canvas>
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
                                <small class="text-muted"><?= $produto['total_vendido'] ?> unidades vendidas</small>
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

                <!-- Últimos Usuários -->
                <div class="info-card fade-in-up">
                    <div class="card-header">
                        <h4><i class="bi bi-person-plus"></i> Últimos Usuários</h4>
                        <a href="gerenciar_usuarios.php" class="btn btn-sm btn-outline-primary">Ver Todos</a>
                    </div>
                    <div class="list-group list-group-flush">
                        <?php if (!empty($ultimos_usuarios)): ?>
                        <?php foreach ($ultimos_usuarios as $usuario): ?>
                        <div class="list-group-item d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="mb-1"><?= htmlspecialchars($usuario['nome']) ?></h6>
                                <small class="text-muted"><?= $usuario['email'] ?></small>
                            </div>
                            <div class="text-end">
                                <span class="badge <?= $usuario['nivel_acesso'] == 'admin' ? 'bg-danger' : 'bg-success' ?> rounded-pill">
                                    <?= $usuario['nivel_acesso'] == 'admin' ? 'Admin' : 'Usuário' ?>
                                </span>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        <?php else: ?>
                        <div class="list-group-item text-center text-muted">
                            Nenhum usuário cadastrado
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Sistema Metrics -->
        <div class="info-card fade-in-up">
            <div class="card-header">
                <h4><i class="bi bi-graph-up"></i> Métricas do Sistema</h4>
            </div>
            <div class="row text-center">
                <div class="col-md-3 mb-3">
                    <div class="text-primary fw-bold fs-4"><?= number_format($ticket_medio, 2, ',', '.') ?> MT</div>
                    <small class="text-muted">Ticket Médio</small>
                </div>
                <div class="col-md-3 mb-3">
                    <div class="text-success fw-bold fs-4"><?= $stats['total_clientes'] ?></div>
                    <small class="text-muted">Total Clientes</small>
                </div>
                <div class="col-md-3 mb-3">
                    <div class="text-warning fw-bold fs-4"><?= $stats['clientes_novos_mes'] ?></div>
                    <small class="text-muted">Novos Clientes/Mês</small>
                </div>
                <div class="col-md-3 mb-3">
                    <div class="text-info fw-bold fs-4"><?= number_format($stats['total_vendas_semana'], 2, ',', '.') ?> MT</div>
                    <small class="text-muted">Vendas na Semana</small>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Sistema Administrativo Avançado
        class SistemaAdmin {
            constructor() {
                this.charts = {};
                this.init();
            }

            init() {
                this.initializeCharts();
                this.bindEvents();
                this.initializeAnimations();
                this.startAutoRefresh();
                this.updateClock();
            }

            initializeCharts() {
                // Gráfico de Performance
                const performanceCtx = document.getElementById('performanceChart').getContext('2d');
                this.charts.performance = new Chart(performanceCtx, {
                    type: 'line',
                    data: {
                        labels: <?= json_encode(array_column($vendas_ultimos_7_dias, 'data')) ?>,
                        datasets: [{
                            label: 'Vendas (MT)',
                            data: <?= json_encode(array_column($vendas_ultimos_7_dias, 'total')) ?>,
                            borderColor: '#6366f1',
                            backgroundColor: 'rgba(99, 102, 241, 0.1)',
                            borderWidth: 3,
                            fill: true,
                            tension: 0.4,
                            pointBackgroundColor: '#6366f1',
                            pointBorderColor: '#ffffff',
                            pointBorderWidth: 2,
                            pointRadius: 5,
                            pointHoverRadius: 7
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
                                        return 'Vendas: ' + context.parsed.y.toLocaleString('pt-BR', {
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
                                        return value.toLocaleString('pt-BR', {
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

                // Gráfico de Categorias
                const categoriaCtx = document.getElementById('categoriaChart').getContext('2d');
                this.charts.categoria = new Chart(categoriaCtx, {
                    type: 'doughnut',
                    data: {
                        labels: <?= json_encode(array_column($vendas_por_categoria, 'categoria')) ?>,
                        datasets: [{
                            data: <?= json_encode(array_column($vendas_por_categoria, 'total')) ?>,
                            backgroundColor: [
                                '#6366f1',
                                '#10b981',
                                '#f59e0b',
                                '#ef4444',
                                '#8b5cf6'
                            ],
                            borderWidth: 2,
                            borderColor: '#ffffff'
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                position: 'bottom',
                                labels: {
                                    padding: 20,
                                    usePointStyle: true
                                }
                            }
                        },
                        cutout: '60%'
                    }
                });
            }

            bindEvents() {
                // Navegação por clique nos cards
                document.querySelectorAll('.stat-card').forEach(card => {
                    card.addEventListener('click', () => {
                        const url = card.getAttribute('onclick')?.match(/navegarPara\('([^']+)'\)/)?.[1];
                        if (url) this.navegarPara(url);
                    });
                });
            }

            initializeAnimations() {
                // Animações de entrada
                const elements = document.querySelectorAll('.fade-in-up');
                elements.forEach((el, index) => {
                    el.style.animationDelay = `${index * 0.1}s`;
                });
            }

            startAutoRefresh() {
                // Atualizar dados a cada 5 minutos
                setInterval(() => {
                    this.refreshData();
                }, 300000);
            }

            async refreshData() {
                try {
                    // Simulação de atualização - em produção, faria uma requisição AJAX
                    console.log('Atualizando dados do dashboard...');
                } catch (error) {
                    console.error('Erro ao atualizar dashboard:', error);
                }
            }

            navegarPara(url) {
                window.location.href = url;
            }

            updateClock() {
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
                
                document.getElementById('currentTime').textContent = 
                    now.toLocaleDateString('pt-BR', options);

                // Atualizar a cada segundo
                setTimeout(() => this.updateClock(), 1000);
            }
        }

        // Inicializar sistema
        const sistemaAdmin = new SistemaAdmin();

        // Atalhos de teclado
        document.addEventListener('keydown', (e) => {
            // F5 para atualizar
            if (e.key === 'F5') {
                e.preventDefault();
                sistemaAdmin.refreshData();
            }
            
            // Ctrl+U para gerenciar usuários
            if (e.ctrlKey && e.key === 'u') {
                e.preventDefault();
                sistemaAdmin.navegarPara('gerenciar_usuarios.php');
            }
            
            // Ctrl+P para gerenciar produtos
            if (e.ctrlKey && e.key === 'p') {
                e.preventDefault();
                sistemaAdmin.navegarPara('gerenciar_produtos.php');
            }
        });
    </script>
</body>
</html>