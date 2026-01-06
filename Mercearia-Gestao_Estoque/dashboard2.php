<?php
session_start();
include 'db.php';

/*
if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit();
}
*/

// Verificar permissões do usuário
$is_admin = $_SESSION['is_admin'] ?? false;
$user_name = $_SESSION['nome'] ?? 'Usuário';
$user_id = $_SESSION['usuario_id'] ?? null;

// Obter estatísticas para os cards
$total_produtos = 0;
$total_vendas_hoje = 0;
$total_valor_hoje = 0;
$produtos_baixo_estoque = 0;
$mesas_ocupadas = 0;
$pedidos_pendentes = 0;
$lucro_mensal = 0;
$clientes_cadastrados = 0;
$vendas_semana = [];
$metas_mensais = [];

// Inicializar variáveis que estavam causando erros
$variacao_valor = 0;
$variacao_vendas = 0;
$progresso_vendas = 0;
$progresso_clientes = 0;
$ultimas_vendas = [];
$produtos_vendidos = [];
$pedidos_recentes = [];
$alertas = [];

// [O código de estatísticas permanece o mesmo...]
// ... (mantenha todo o código PHP de estatísticas anterior)

?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Sistema Mercearia</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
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
            --transition-slow: all 0.5s cubic-bezier(0.4, 0, 0.2, 1);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            background-attachment: fixed;
            color: var(--dark-color);
            font-family: 'Inter', 'Segoe UI', system-ui, -apple-system, sans-serif;
            line-height: 1.6;
            min-height: 100vh;
            overflow-x: hidden;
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

        /* Header */
        .dashboard-header {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: var(--border-radius-lg);
            box-shadow: var(--shadow-lg);
            padding: 2rem;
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
            font-size: 2.5rem;
            font-weight: 800;
            background: var(--gradient-primary);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 0.5rem;
        }

        .welcome-section p {
            color: var(--secondary-color);
            font-size: 1.1rem;
        }

        .date-section {
            text-align: right;
        }

        .current-date {
            font-size: 1.2rem;
            font-weight: 600;
            color: var(--primary-color);
        }

        .current-time {
            font-size: 2rem;
            font-weight: 700;
            color: var(--dark-color);
        }

        /* Stats Grid */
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
            transform: translateY(-8px) scale(1.02);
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

        /* Main Grid Layout */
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

        /* Charts Section */
        .charts-section {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        @media (max-width: 768px) {
            .charts-section {
                grid-template-columns: 1fr;
            }
        }

        .chart-container {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: var(--border-radius-lg);
            box-shadow: var(--shadow-md);
            padding: 1.5rem;
            transition: var(--transition);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .chart-container:hover {
            box-shadow: var(--shadow-lg);
        }

        .chart-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }

        .chart-header h3 {
            color: var(--dark-color);
            font-size: 1.1rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin: 0;
        }

        .chart-wrapper {
            position: relative;
            height: 300px;
        }

        /* Cards Section */
        .cards-section {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1.5rem;
        }

        .info-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: var(--border-radius-lg);
            box-shadow: var(--shadow-md);
            padding: 1.5rem;
            transition: var(--transition);
            border: 1px solid rgba(255, 255, 255, 0.2);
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

        /* Progress Bars */
        .progress-container {
            margin: 1rem 0;
        }

        .progress-label {
            display: flex;
            justify-content: space-between;
            margin-bottom: 0.5rem;
            font-size: 0.9rem;
            color: var(--secondary-color);
        }

        .progress-bar {
            height: 8px;
            background: #e2e8f0;
            border-radius: 10px;
            overflow: hidden;
        }

        .progress-fill {
            height: 100%;
            border-radius: 10px;
            transition: width 1s ease-in-out;
        }

        .progress-vendas { background: var(--gradient-primary); }
        .progress-clientes { background: var(--gradient-success); }

        /* Tables */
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

        .table tbody tr {
            transition: var(--transition);
        }

        .table tbody tr:hover {
            background: #f8fafc;
            transform: translateX(4px);
        }

        /* Status Badges */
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
        .badge-info { background: #dbeafe; color: #1e40af; }

        /* Quick Actions */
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

        /* Notifications */
        .notification-bell {
            position: relative;
            cursor: pointer;
        }

        .notification-count {
            position: absolute;
            top: -8px;
            right: -8px;
            background: var(--danger-color);
            color: white;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            font-size: 0.75rem;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
        }

        /* Animations */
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

        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.05); }
        }

        .fade-in-up {
            animation: fadeInUp 0.6s ease-out;
        }

        .pulse {
            animation: pulse 2s infinite;
        }

        /* Loading States */
        .skeleton {
            background: linear-gradient(90deg, #f0f0f0 25%, #e0e0e0 50%, #f0f0f0 75%);
            background-size: 200% 100%;
            animation: loading 1.5s infinite;
            border-radius: 4px;
        }

        @keyframes loading {
            0% { background-position: 200% 0; }
            100% { background-position: -200% 0; }
        }

        /* Dark Mode Support */
        @media (prefers-color-scheme: dark) {
            body {
                background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);
                color: #e2e8f0;
            }

            .dashboard-header,
            .stat-card,
            .chart-container,
            .info-card,
            .action-btn {
                background: rgba(30, 41, 59, 0.95);
                color: #e2e8f0;
                border-color: rgba(255, 255, 255, 0.1);
            }

            .table th {
                background: #1e293b;
                color: #94a3b8;
            }

            .table td {
                background: #1e293b;
                border-color: #334155;
                color: #e2e8f0;
            }

            .table tbody tr:hover {
                background: #334155;
            }
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .dashboard-container {
                padding: 10px;
            }

            .dashboard-header {
                padding: 1.5rem;
                text-align: center;
            }

            .date-section {
                text-align: center;
                margin-top: 1rem;
            }

            .welcome-section h1 {
                font-size: 2rem;
            }

            .stat-card {
                padding: 1rem;
            }

            .stat-icon {
                width: 50px;
                height: 50px;
                font-size: 1.5rem;
            }

            .stat-content h3 {
                font-size: 1.5rem;
            }

            .main-grid {
                gap: 1rem;
            }

            .quick-actions {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        /* Custom Scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
        }

        ::-webkit-scrollbar-track {
            background: #f1f5f9;
            border-radius: 10px;
        }

        ::-webkit-scrollbar-thumb {
            background: var(--primary-color);
            border-radius: 10px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: var(--primary-dark);
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <!-- Header -->
        <div class="dashboard-header fade-in-up">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <div class="welcome-section">
                        <h1>Olá, <?php echo htmlspecialchars($user_name); ?>! 👋</h1>
                        <p>Bem-vindo ao painel de controle da sua mercearia</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="date-section">
                        <div class="current-date" id="currentDate"></div>
                        <div class="current-time" id="currentTime"></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="quick-actions fade-in-up">
            <a href="nova_venda.php" class="action-btn">
                <i class="bi bi-cart-plus action-icon text-primary"></i>
                Nova Venda
            </a>
            <a href="produtos.php" class="action-btn">
                <i class="bi bi-box-seam action-icon text-success"></i>
                Produtos
            </a>
            <a href="estoque.php" class="action-btn">
                <i class="bi bi-clipboard-data action-icon text-warning"></i>
                Estoque
            </a>
            <a href="relatorios.php" class="action-btn">
                <i class="bi bi-graph-up action-icon text-info"></i>
                Relatórios
            </a>
            <a href="clientes.php" class="action-btn">
                <i class="bi bi-people action-icon text-danger"></i>
                Clientes
            </a>
            <a href="configuracoes.php" class="action-btn">
                <i class="bi bi-gear action-icon text-secondary"></i>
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
                    <h3><?= number_format($total_valor_hoje, 2, ',', '.') ?> MT</h3>
                    <p>Vendas Hoje</p>
                    <div class="stat-trend <?= $variacao_valor >= 0 ? 'trend-up' : 'trend-down' ?>">
                        <i class="bi bi-arrow-<?= $variacao_valor >= 0 ? 'up' : 'down' ?>"></i>
                        <?= number_format(abs($variacao_valor), 1) ?>%
                    </div>
                </div>
            </div>

            <div class="stat-card success fade-in-up">
                <div class="stat-icon">
                    <i class="bi bi-cart-check"></i>
                </div>
                <div class="stat-content">
                    <h3><?= $total_vendas_hoje ?></h3>
                    <p>Pedidos Hoje</p>
                    <div class="stat-trend <?= $variacao_vendas >= 0 ? 'trend-up' : 'trend-down' ?>">
                        <i class="bi bi-arrow-<?= $variacao_vendas >= 0 ? 'up' : 'down' ?>"></i>
                        <?= number_format(abs($variacao_vendas), 1) ?>%
                    </div>
                </div>
            </div>

            <div class="stat-card warning fade-in-up">
                <div class="stat-icon">
                    <i class="bi bi-exclamation-triangle"></i>
                </div>
                <div class="stat-content">
                    <h3><?= $produtos_baixo_estoque ?></h3>
                    <p>Produtos com Estoque Baixo</p>
                    <small class="text-muted">Atenção necessária</small>
                </div>
            </div>

            <div class="stat-card danger fade-in-up">
                <div class="stat-icon">
                    <i class="bi bi-clock"></i>
                </div>
                <div class="stat-content">
                    <h3><?= $pedidos_pendentes ?></h3>
                    <p>Pedidos Pendentes</p>
                    <small class="text-muted">Precisa de ação</small>
                </div>
            </div>
        </div>

        <!-- Main Grid -->
        <div class="main-grid">
            <!-- Left Column -->
            <div class="left-column">
                <!-- Charts Section -->
                <div class="charts-section">
                    <div class="chart-container fade-in-up">
                        <div class="chart-header">
                            <h3><i class="bi bi-bar-chart"></i> Vendas da Semana</h3>
                            <div class="btn-group">
                                <button class="btn btn-sm btn-outline-primary active" data-chart-type="bar">Barras</button>
                                <button class="btn btn-sm btn-outline-primary" data-chart-type="line">Linhas</button>
                            </div>
                        </div>
                        <div class="chart-wrapper">
                            <canvas id="salesChart"></canvas>
                        </div>
                    </div>

                    <div class="chart-container fade-in-up">
                        <div class="chart-header">
                            <h3><i class="bi bi-pie-chart"></i> Métricas do Mês</h3>
                        </div>
                        <div class="chart-wrapper">
                            <canvas id="metricsChart"></canvas>
                        </div>
                    </div>
                </div>

                <!-- Recent Sales -->
                <div class="info-card fade-in-up">
                    <div class="card-header">
                        <h4><i class="bi bi-receipt"></i> Últimas Vendas</h4>
                        <a href="vendas.php" class="btn btn-sm btn-outline-primary">Ver Todas</a>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Data/Hora</th>
                                    <th>Cliente</th>
                                    <th>Valor</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($ultimas_vendas)): ?>
                                <?php foreach ($ultimas_vendas as $venda): ?>
                                <tr>
                                    <td><?= date('d/m H:i', strtotime($venda['data_venda'])) ?></td>
                                    <td><?= htmlspecialchars($venda['cliente'] ?? 'Cliente não identificado') ?></td>
                                    <td><?= number_format($venda['total'], 2, ',', '.') ?> MT</td>
                                    <td>
                                        <span class="status-badge badge-success">Concluída</span>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                <?php else: ?>
                                <tr>
                                    <td colspan="4" class="text-center text-muted">Nenhuma venda encontrada</td>
                                </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Right Column -->
            <div class="right-column">
                <!-- Goals Progress -->
                <div class="info-card fade-in-up">
                    <div class="card-header">
                        <h4><i class="bi bi-bullseye"></i> Metas do Mês</h4>
                    </div>
                    
                    <div class="progress-container">
                        <div class="progress-label">
                            <span>Vendas</span>
                            <span><?= number_format($progresso_vendas, 1) ?>%</span>
                        </div>
                        <div class="progress-bar">
                            <div class="progress-fill progress-vendas" style="width: <?= $progresso_vendas ?>%"></div>
                        </div>
                    </div>

                    <div class="progress-container">
                        <div class="progress-label">
                            <span>Novos Clientes</span>
                            <span><?= number_format($progresso_clientes, 1) ?>%</span>
                        </div>
                        <div class="progress-bar">
                            <div class="progress-fill progress-clientes" style="width: <?= $progresso_clientes ?>%"></div>
                        </div>
                    </div>

                    <div class="mt-3 p-3 bg-light rounded">
                        <div class="row text-center">
                            <div class="col-6">
                                <h5 class="mb-1"><?= number_format($lucro_mensal, 2, ',', '.') ?> MT</h5>
                                <small class="text-muted">Vendas Mensais</small>
                            </div>
                            <div class="col-6">
                                <h5 class="mb-1"><?= $clientes_cadastrados ?></h5>
                                <small class="text-muted">Total Clientes</small>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Top Products -->
                <div class="info-card fade-in-up">
                    <div class="card-header">
                        <h4><i class="bi bi-trophy"></i> Produtos Mais Vendidos</h4>
                    </div>
                    <div class="list-group list-group-flush">
                        <?php if (!empty($produtos_vendidos)): ?>
                        <?php foreach ($produtos_vendidos as $index => $produto): ?>
                        <div class="list-group-item d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="mb-1"><?= htmlspecialchars($produto['nome']) ?></h6>
                                <small class="text-muted">Estoque: <?= $produto['quantidade_estoque'] ?></small>
                            </div>
                            <div class="text-end">
                                <span class="badge bg-primary rounded-pill"><?= $produto['total_vendido'] ?> vendas</span>
                                <div class="text-success small">+<?= number_format($produto['lucro_total'], 2, ',', '.') ?> MT</div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        <?php else: ?>
                        <div class="list-group-item text-center text-muted">
                            Nenhum produto vendido ainda
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- System Alerts -->
                <?php if (!empty($alertas)): ?>
                <div class="info-card fade-in-up">
                    <div class="card-header">
                        <h4><i class="bi bi-bell"></i> Alertas do Sistema</h4>
                        <span class="notification-count"><?= count($alertas) ?></span>
                    </div>
                    <div class="list-group list-group-flush">
                        <?php foreach ($alertas as $alerta): ?>
                        <a href="<?= $alerta['link'] ?>" class="list-group-item list-group-item-action">
                            <div class="d-flex align-items-center">
                                <i class="bi bi-<?= $alerta['icone'] ?> text-<?= $alerta['tipo'] ?> me-2"></i>
                                <span><?= $alerta['mensagem'] ?></span>
                            </div>
                        </a>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Recent Orders -->
        <div class="info-card fade-in-up">
            <div class="card-header">
                <h4><i class="bi bi-clock-history"></i> Pedidos Recentes</h4>
                <a href="pedidos.php" class="btn btn-sm btn-outline-primary">Ver Todos</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Pedido</th>
                            <th>Cliente</th>
                            <th>Mesa</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($pedidos_recentes)): ?>
                        <?php foreach ($pedidos_recentes as $pedido): ?>
                        <tr>
                            <td>#<?= str_pad($pedido['id'], 4, '0', STR_PAD_LEFT) ?></td>
                            <td><?= htmlspecialchars($pedido['cliente']) ?></td>
                            <td><?= htmlspecialchars($pedido['mesa']) ?></td>
                            <td><?= number_format($pedido['total'], 2, ',', '.') ?> MT</td>
                            <td>
                                <?php
                                $status_class = [
                                    'pendente' => 'warning',
                                    'preparando' => 'info',
                                    'pronto' => 'primary',
                                    'entregue' => 'success',
                                    'cancelado' => 'danger'
                                ][$pedido['status']] ?? 'secondary';
                                ?>
                                <span class="status-badge badge-<?= $status_class ?>">
                                    <?= ucfirst($pedido['status']) ?>
                                </span>
                            </td>
                            <td>
                                <button class="btn btn-sm btn-outline-primary" onclick="verPedido(<?= $pedido['id'] ?>)">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php else: ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted">Nenhum pedido recente</td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Atualizar data e hora em tempo real
        function updateDateTime() {
            const now = new Date();
            const options = { 
                weekday: 'long', 
                year: 'numeric', 
                month: 'long', 
                day: 'numeric' 
            };
            
            document.getElementById('currentDate').textContent = 
                now.toLocaleDateString('pt-BR', options);
            document.getElementById('currentTime').textContent = 
                now.toLocaleTimeString('pt-BR');
        }

        // Inicializar e atualizar a cada segundo
        updateDateTime();
        setInterval(updateDateTime, 1000);

        // Gráfico de Vendas da Semana
        const salesCtx = document.getElementById('salesChart').getContext('2d');
        let salesChart = new Chart(salesCtx, {
            type: 'bar',
            data: {
                labels: <?= json_encode(array_map(function($item) {
                    return date('d/m', strtotime($item['data']));
                }, $vendas_semana)) ?>,
                datasets: [{
                    label: 'Vendas (MT)',
                    data: <?= json_encode(array_column($vendas_semana, 'total')) ?>,
                    backgroundColor: 'rgba(99, 102, 241, 0.8)',
                    borderColor: 'rgba(99, 102, 241, 1)',
                    borderWidth: 2,
                    borderRadius: 8,
                    borderSkipped: false,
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

        // Gráfico de Métricas
        const metricsCtx = document.getElementById('metricsChart').getContext('2d');
        const metricsChart = new Chart(metricsCtx, {
            type: 'doughnut',
            data: {
                labels: ['Vendas Concluídas', 'Pedidos Pendentes', 'Estoque Baixo'],
                datasets: [{
                    data: [<?= $total_vendas_hoje ?>, <?= $pedidos_pendentes ?>, <?= $produtos_baixo_estoque ?>],
                    backgroundColor: [
                        '#10b981',
                        '#f59e0b',
                        '#ef4444'
                    ],
                    borderWidth: 3,
                    borderColor: '#ffffff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '70%',
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            color: '#64748b',
                            padding: 20,
                            usePointStyle: true
                        }
                    },
                    tooltip: {
                        backgroundColor: 'rgba(30, 41, 59, 0.9)',
                        titleColor: '#f8fafc',
                        bodyColor: '#f8fafc'
                    }
                }
            }
        });

        // Alternar tipo de gráfico
        document.querySelectorAll('[data-chart-type]').forEach(button => {
            button.addEventListener('click', function() {
                const chartType = this.dataset.chartType;
                
                // Atualizar botões ativos
                document.querySelectorAll('[data-chart-type]').forEach(btn => {
                    btn.classList.remove('active');
                });
                this.classList.add('active');
                
                // Alterar tipo do gráfico
                salesChart.config.type = chartType;
                salesChart.update();
            });
        });

        // Animações de entrada
        document.addEventListener('DOMContentLoaded', function() {
            const elements = document.querySelectorAll('.fade-in-up');
            elements.forEach((el, index) => {
                el.style.animationDelay = `${index * 0.1}s`;
            });
        });

        // Efeitos de hover nos cards
        document.querySelectorAll('.stat-card, .info-card, .action-btn').forEach(card => {
            card.addEventListener('mouseenter', function() {
                this.style.transform = 'translateY(-8px) scale(1.02)';
            });
            
            card.addEventListener('mouseleave', function() {
                this.style.transform = 'translateY(0) scale(1)';
            });
        });

        // Função para ver pedido
        function verPedido(pedidoId) {
            // Em produção, redirecionar para a página do pedido
            console.log('Visualizando pedido:', pedidoId);
            alert(`Visualizando pedido #${pedidoId}`);
        }

        // Notificações em tempo real (simulação)
        function simularNovaVenda() {
            const notification = new Notification('Nova Venda Realizada!', {
                body: 'Uma nova venda foi registrada no sistema.',
                icon: '/favicon.ico'
            });
        }

        // Pedir permissão para notificações
        if ('Notification' in window && Notification.permission === 'default') {
            Notification.requestPermission();
        }

        // Atualizar dados a cada 30 segundos
        setInterval(() => {
            // Em produção, fazer uma requisição AJAX para atualizar os dados
            console.log('Atualizando dados do dashboard...');
        }, 30000);

        // Modo escuro automático
        function updateTheme() {
            const isDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
            document.body.setAttribute('data-bs-theme', isDark ? 'dark' : 'light');
        }

        window.matchMedia('(prefers-color-scheme: dark)').addListener(updateTheme);
        updateTheme();
    </script>
</body>
</html>