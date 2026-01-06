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

// Mesas ocupadas
$query = "SELECT COUNT(*) as total FROM mesas WHERE status = 'ocupada'";
$result = $mysqli->query($query);
if ($result) {
    $row = $result->fetch_assoc();
    $mesas_ocupadas = $row['total'];
}

// Pedidos pendentes
$query = "SELECT COUNT(*) as total FROM pedidos WHERE status = 'pendente'";
$result = $mysqli->query($query);
if ($result) {
    $row = $result->fetch_assoc();
    $pedidos_pendentes = $row['total'];
}

// Lucro mensal
$mes_atual = date('Y-m');
$query = "SELECT SUM(total) as total FROM vendas WHERE DATE_FORMAT(data_venda, '%Y-%m') = '$mes_atual'";
$result = $mysqli->query($query);
if ($result) {
    $row = $result->fetch_assoc();
    $lucro_mensal = $row['total'] ? $row['total'] : 0;
}

// Total de clientes
$query = "SELECT COUNT(*) as total FROM clientes WHERE ativo = TRUE";
$result = $mysqli->query($query);
if ($result) {
    $row = $result->fetch_assoc();
    $clientes_cadastrados = $row['total'];
}

// Comparação com o dia anterior
$ontem = date('Y-m-d', strtotime('-1 day'));
$query = "SELECT COUNT(*) as total_vendas, SUM(total) as total_valor FROM vendas WHERE DATE(data_venda) = '$ontem'";
$result = $mysqli->query($query);
$vendas_ontem = 0;
$valor_ontem = 0;
if ($result) {
    $row = $result->fetch_assoc();
    $vendas_ontem = $row['total_vendas'];
    $valor_ontem = $row['total_valor'] ? $row['total_valor'] : 0;
}

// Calcular variação percentual
$variacao_vendas = $vendas_ontem > 0 ? (($total_vendas_hoje - $vendas_ontem) / $vendas_ontem) * 100 : ($total_vendas_hoje > 0 ? 100 : 0);
$variacao_valor = $valor_ontem > 0 ? (($total_valor_hoje - $valor_ontem) / $valor_ontem) * 100 : ($total_valor_hoje > 0 ? 100 : 0);

// Vendas da semana para gráfico
$semana_inicio = date('Y-m-d', strtotime('monday this week'));
$semana_fim = date('Y-m-d', strtotime('sunday this week'));
$query = "SELECT DATE(data_venda) as data, COUNT(*) as quantidade, SUM(total) as total 
          FROM vendas 
          WHERE data_venda BETWEEN '$semana_inicio' AND '$semana_fim 23:59:59'
          GROUP BY DATE(data_venda)
          ORDER BY data";
$result = $mysqli->query($query);
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $vendas_semana[] = $row;
    }
}

// Metas mensais
$query = "SELECT meta_vendas, meta_lucro, meta_clientes FROM metas WHERE mes_ano = '$mes_atual'";
$result = $mysqli->query($query);
if ($result && $result->num_rows > 0) {
    $metas_mensais = $result->fetch_assoc();
} else {
    $metas_mensais = [
        'meta_vendas' => 100000,
        'meta_lucro' => 75000,
        'meta_clientes' => 500
    ];
}

// Calcular progresso das metas
$progresso_vendas = $metas_mensais['meta_vendas'] > 0 ? ($lucro_mensal / $metas_mensais['meta_vendas']) * 100 : 0;
$progresso_clientes = $metas_mensais['meta_clientes'] > 0 ? ($clientes_cadastrados / $metas_mensais['meta_clientes']) * 100 : 0;

// Últimas vendas
$ultimas_vendas = [];
$query = "SELECT v.id, v.data_venda, v.total, u.nome as usuario, c.nome as cliente, v.forma_pagamento
          FROM vendas v 
          JOIN usuarios u ON v.usuario_id = u.id 
          LEFT JOIN clientes c ON v.cliente_id = c.id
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
$query = "SELECT p.nome, p.quantidade_estoque, SUM(iv.quantidade) as total_vendido,
          (SUM(iv.subtotal) - SUM(p.preco_compra * iv.quantidade)) as lucro_total
          FROM itens_venda iv
          JOIN produtos p ON iv.produto_id = p.id
          JOIN vendas v ON iv.venda_id = v.id
          WHERE v.data_venda >= DATE_SUB(NOW(), INTERVAL 30 DAY)
          GROUP BY p.id, p.nome, p.quantidade_estoque
          ORDER BY total_vendido DESC
          LIMIT 5";
$result = $mysqli->query($query);
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $produtos_vendidos[] = $row;
    }
}

// Pedidos recentes
$pedidos_recentes = [];
$query = "SELECT p.id, c.nome as cliente, p.total, p.status, p.data_pedido, m.numero as mesa
          FROM pedidos p 
          LEFT JOIN clientes c ON p.cliente_id = c.id
          LEFT JOIN mesas m ON p.mesa_id = m.id
          ORDER BY p.data_pedido DESC 
          LIMIT 5";
$result = $mysqli->query($query);
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $pedidos_recentes[] = $row;
    }
}

// Alertas e notificações
$alertas = [];

// Verificar produtos com estoque crítico
if ($produtos_baixo_estoque > 0) {
    $alertas[] = [
        'tipo' => 'warning',
        'mensagem' => "$produtos_baixo_estoque produto(s) com estoque baixo",
        'icone' => 'exclamation-triangle',
        'link' => 'estoque_baixo.php'
    ];
}

// Verificar pedidos pendentes
if ($pedidos_pendentes > 0) {
    $alertas[] = [
        'tipo' => 'danger',
        'mensagem' => "$pedidos_pendentes pedido(s) pendente(s)",
        'icone' => 'clock',
        'link' => 'pedidos_pendentes.php'
    ];
}

// Verificar mesas ocupadas
if ($mesas_ocupadas > 0) {
    $alertas[] = [
        'tipo' => 'info',
        'mensagem' => "$mesas_ocupadas mesa(s) ocupada(s)",
        'icone' => 'chair',
        'link' => 'mesas.php'
    ];
}

// Notificações do sistema
$notificacoes = [];
$query = "SELECT id, titulo, mensagem, tipo, data_criacao, lida 
          FROM notificacoes 
          WHERE (usuario_id IS NULL OR usuario_id = ?) 
          AND data_criacao >= DATE_SUB(NOW(), INTERVAL 7 DAY)
          ORDER BY data_criacao DESC 
          LIMIT 10";
$stmt = $mysqli->prepare($query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $notificacoes[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Sistema Restaurante</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&display=swap">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
    <style>
        :root {
            --primary-color: #1a73e8;
            --primary-light: #e8f0fe;
            --secondary-color: #34a853;
            --warning-color: #f9ab00;
            --danger-color: #ea4335;
            --info-color: #17a2b8;
            --purple-color: #9334e8;
            --dark-color: #202124;
            --light-color: #f8f9fa;
            --gray-color: #5f6368;
            --border-radius: 16px;
            --card-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            --hover-shadow: 0 8px 30px rgba(0, 0, 0, 0.12);
            --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Roboto', sans-serif;
        }

        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            color: var(--dark-color);
            line-height: 1.6;
            min-height: 100vh;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px;
        }

        /* Header Section */
        .header-section {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 24px;
            padding: 24px;
            background: white;
            border-radius: var(--border-radius);
            box-shadow: var(--card-shadow);
            position: relative;
            overflow: hidden;
        }

        .header-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--primary-color), var(--secondary-color), var(--warning-color));
        }

        .welcome-content h1 {
            font-size: 28px;
            font-weight: 600;
            margin-bottom: 8px;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .welcome-content p {
            color: var(--gray-color);
            font-size: 16px;
        }

        .header-actions {
            display: flex;
            gap: 12px;
            align-items: center;
        }

        /* Quick Stats */
        .quick-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 16px;
            margin-bottom: 24px;
        }

        .stat-item {
            background: white;
            padding: 20px;
            border-radius: var(--border-radius);
            box-shadow: var(--card-shadow);
            display: flex;
            align-items: center;
            gap: 16px;
            transition: var(--transition);
            cursor: pointer;
        }

        .stat-item:hover {
            transform: translateY(-5px);
            box-shadow: var(--hover-shadow);
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: white;
        }

        .stat-content {
            flex: 1;
        }

        .stat-value {
            font-size: 24px;
            font-weight: 700;
            margin-bottom: 4px;
        }

        .stat-label {
            font-size: 14px;
            color: var(--gray-color);
        }

        /* Main Grid */
        .main-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 24px;
            margin-bottom: 24px;
        }

        @media (max-width: 1024px) {
            .main-grid {
                grid-template-columns: 1fr;
            }
        }

        /* Cards */
        .card {
            background: white;
            border-radius: var(--border-radius);
            padding: 24px;
            box-shadow: var(--card-shadow);
            transition: var(--transition);
        }

        .card:hover {
            box-shadow: var(--hover-shadow);
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .card-title {
            font-size: 18px;
            font-weight: 600;
            color: var(--dark-color);
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .card-actions {
            display: flex;
            gap: 8px;
        }

        /* Alertas */
        .alertas-section {
            margin-bottom: 24px;
        }

        .alertas-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 16px;
        }

        .alerta {
            display: flex;
            align-items: center;
            padding: 16px;
            border-radius: var(--border-radius);
            box-shadow: var(--card-shadow);
            text-decoration: none;
            transition: var(--transition);
            border-left: 4px solid;
        }

        .alerta:hover {
            transform: translateY(-2px);
            box-shadow: var(--hover-shadow);
        }

        .alerta.warning {
            background-color: #fff8e6;
            border-left-color: var(--warning-color);
            color: #856404;
        }

        .alerta.danger {
            background-color: #fde8e8;
            border-left-color: var(--danger-color);
            color: #721c24;
        }

        .alerta.info {
            background-color: #e6f3f7;
            border-left-color: var(--info-color);
            color: #0c5460;
        }

        /* Action Buttons */
        .action-buttons {
            margin-bottom: 24px;
        }

        .buttons-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 16px;
        }

        .btn {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 16px 20px;
            border-radius: var(--border-radius);
            text-decoration: none;
            font-weight: 500;
            font-size: 14px;
            transition: var(--transition);
            box-shadow: var(--card-shadow);
            border: none;
            cursor: pointer;
            gap: 8px;
        }

        .btn-primary {
            background-color: var(--primary-color);
            color: white;
        }

        .btn-secondary {
            background-color: white;
            color: var(--primary-color);
            border: 1px solid #dadce0;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: var(--hover-shadow);
        }

        .pulse {
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0% {
                box-shadow: 0 0 0 0 rgba(26, 115, 232, 0.4);
            }
            70% {
                box-shadow: 0 0 0 10px rgba(26, 115, 232, 0);
            }
            100% {
                box-shadow: 0 0 0 0 rgba(26, 115, 232, 0);
            }
        }

        /* Tables */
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
            border-bottom: 1px solid #e8eaed;
        }

        table th {
            font-weight: 500;
            color: var(--gray-color);
            font-size: 14px;
        }

        table td {
            font-size: 14px;
        }

        .status-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
        }

        .status-pending {
            background-color: #fef7e0;
            color: var(--warning-color);
        }

        .status-preparing {
            background-color: #e6f4ea;
            color: var(--secondary-color);
        }

        .status-ready {
            background-color: #e8f0fe;
            color: var(--primary-color);
        }

        .status-completed {
            background-color: #e6f4ea;
            color: var(--secondary-color);
        }

        /* Progress Bars */
        .progress-container {
            margin: 8px 0;
        }

        .progress-label {
            display: flex;
            justify-content: space-between;
            margin-bottom: 4px;
            font-size: 12px;
            color: var(--gray-color);
        }

        .progress-bar {
            height: 8px;
            background-color: #e8eaed;
            border-radius: 4px;
            overflow: hidden;
        }

        .progress {
            height: 100%;
            border-radius: 4px;
            transition: width 0.5s ease;
        }

        /* Charts */
        .chart-container {
            height: 300px;
            margin-top: 16px;
        }

        /* Notifications */
        .notifications-panel {
            position: fixed;
            top: 0;
            right: -400px;
            width: 400px;
            height: 100vh;
            background: white;
            box-shadow: -4px 0 20px rgba(0, 0, 0, 0.1);
            transition: var(--transition);
            z-index: 1000;
            padding: 24px;
            overflow-y: auto;
        }

        .notifications-panel.active {
            right: 0;
        }

        .notification-item {
            padding: 16px;
            border-radius: var(--border-radius);
            margin-bottom: 12px;
            border-left: 4px solid;
            background: var(--light-color);
        }

        .notification-item.unread {
            background: white;
            box-shadow: var(--card-shadow);
        }

        /* Bottom Navigation */
        .bottom-nav {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            background: white;
            display: flex;
            justify-content: space-around;
            padding: 12px 0;
            box-shadow: 0 -2px 20px rgba(0, 0, 0, 0.1);
            z-index: 1000;
            display: none;
        }

        .nav-item {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 4px;
            text-decoration: none;
            color: var(--gray-color);
            font-size: 12px;
            transition: var(--transition);
        }

        .nav-item.active {
            color: var(--primary-color);
        }

        .nav-item:hover {
            transform: translateY(-2px);
        }

        /* Theme Toggle */
        .theme-toggle {
            background: white;
            border: none;
            border-radius: 50%;
            width: 48px;
            height: 48px;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: var(--card-shadow);
            cursor: pointer;
            transition: var(--transition);
        }

        .theme-toggle:hover {
            transform: rotate(15deg);
        }

        /* Responsive */
        @media (max-width: 768px) {
            .container {
                padding: 16px;
            }
            
            .header-section {
                flex-direction: column;
                gap: 16px;
                text-align: center;
            }
            
            .quick-stats {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .buttons-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .alertas-grid {
                grid-template-columns: 1fr;
            }
            
            .notifications-panel {
                width: 100%;
                right: -100%;
            }
            
            .bottom-nav {
                display: flex;
            }
        }

        @media (max-width: 480px) {
            .quick-stats {
                grid-template-columns: 1fr;
            }
            
            .buttons-grid {
                grid-template-columns: 1fr;
            }
        }

        /* Animations */
        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .animate-in {
            animation: slideIn 0.5s ease-out;
        }

        /* Dark Mode */
        .dark-mode {
            --primary-color: #8ab4f8;
            --primary-light: #202124;
            --secondary-color: #81c995;
            --warning-color: #fdd663;
            --danger-color: #f28b82;
            --info-color: #78d9ec;
            --dark-color: #e8eaed;
            --light-color: #121212;
            --gray-color: #9aa0a6;
            background: linear-gradient(135deg, #0f0f0f 0%, #2d2d2d 100%);
        }

        .dark-mode .card,
        .dark-mode .stat-item,
        .dark-mode .header-section {
            background-color: #1e1e1e;
            color: #e8eaed;
        }

        .dark-mode .btn-secondary {
            background-color: #1e1e1e;
            color: var(--primary-color);
            border-color: #5f6368;
        }

        .dark-mode table th,
        .dark-mode table td {
            border-color: #333;
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container">
        <!-- Header Section -->
        <div class="header-section animate-in">
            <div class="welcome-content">
                <h1>Painel <?php echo $is_admin ? 'Administrativo' : 'do Funcionário'; ?></h1>
                <p>Bem-vindo, <?= htmlspecialchars($user_name) ?> • Hoje é <?php echo date('d/m/Y'); ?> • <span id="live-clock"></span></p>
            </div>
            <div class="header-actions">
                <button class="theme-toggle" onclick="toggleDarkMode()">
                    <i class="fas fa-moon"></i>
                </button>
                <button class="btn btn-secondary" onclick="toggleNotifications()">
                    <i class="fas fa-bell"></i>
                    <?php if (count(array_filter($notificacoes, fn($n) => !$n['lida'])) > 0): ?>
                        
                    <span class="notification-badge"><?php echo count(array_filter($notificacoes, fn($n) => !$n['lida'])); ?></span>
                    <?php endif; ?>
                </button>
                <button class="btn btn-primary" onclick="refreshDashboard()">
                    <i class="fas fa-sync-alt"></i> Atualizar
                </button>
            </div>
        </div>

        <!-- Quick Stats -->
        <div class="quick-stats">
            <div class="stat-item animate-in" style="animation-delay: 0.1s">
                <div class="stat-icon" style="background: var(--primary-color)">
                    <i class="fas fa-boxes"></i>
                </div>
                <div class="stat-content">
                    <div class="stat-value"><?php echo $total_produtos; ?></div>
                    <div class="stat-label">Produtos em Estoque</div>
                </div>
            </div>
            
            <div class="stat-item animate-in" style="animation-delay: 0.2s">
                <div class="stat-icon" style="background: var(--secondary-color)">
                    <i class="fas fa-shopping-cart"></i>
                </div>
                <div class="stat-content">
                    <div class="stat-value"><?php echo $total_vendas_hoje; ?></div>
                    <div class="stat-label">Vendas Hoje</div>
                    <div class="stat-trend <?php echo $variacao_vendas >= 0 ? 'positive' : 'negative'; ?>">
                        <i class="fas fa-<?php echo $variacao_vendas >= 0 ? 'arrow-up' : 'arrow-down'; ?>"></i>
                        <?php echo number_format(abs($variacao_vendas), 1); ?>%
                    </div>
                </div>
            </div>
            
            <div class="stat-item animate-in" style="animation-delay: 0.3s">
                <div class="stat-icon" style="background: var(--warning-color)">
                    <i class="fas fa-money-bill-wave"></i>
                </div>
                <div class="stat-content">
                    <div class="stat-value"><?php echo number_format($total_valor_hoje, 0, ',', '.'); ?> MZN</div>
                    <div class="stat-label">Faturamento Hoje</div>
                    <div class="stat-trend <?php echo $variacao_valor >= 0 ? 'positive' : 'negative'; ?>">
                        <i class="fas fa-<?php echo $variacao_valor >= 0 ? 'arrow-up' : 'arrow-down'; ?>"></i>
                        <?php echo number_format(abs($variacao_valor), 1); ?>%
                    </div>
                </div>
            </div>
            
            <div class="stat-item animate-in" style="animation-delay: 0.4s">
                <div class="stat-icon" style="background: var(--danger-color)">
                    <i class="fas fa-exclamation-triangle"></i>
                </div>
                <div class="stat-content">
                    <div class="stat-value"><?php echo $produtos_baixo_estoque; ?></div>
                    <div class="stat-label">Produtos com Estoque Baixo</div>
                </div>
            </div>
        </div>

        <!-- Alertas -->
        <?php if (!empty($alertas)): ?>
        <div class="alertas-section">
            <div class="alertas-grid">
                <?php foreach ($alertas as $alerta): ?>
                <a href="<?php echo $alerta['link']; ?>" class="alerta <?php echo $alerta['tipo']; ?> animate-in">
                    <div class="alerta-icon">
                        <i class="fas fa-<?php echo $alerta['icone']; ?>"></i>
                    </div>
                    <div class="alerta-content">
                        <h3><?php echo $alerta['mensagem']; ?></h3>
                        <p>Clique para ver detalhes</p>
                    </div>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Ações Rápidas -->
        <div class="action-buttons">
            <div class="buttons-grid">
                <?php if ($is_admin): ?>
                <a href="novo_produto.php" class="btn btn-primary btn-icon pulse">
                    <i class="fas fa-plus"></i> Novo Produto
                </a>
                <?php endif; ?>
                
                <a href="nova_venda.php" class="btn btn-primary btn-icon">
                    <i class="fas fa-cash-register"></i> Nova Venda
                </a>
                
                <?php if ($is_admin): ?>
                <a href="novo_pedido.php" class="btn btn-success btn-icon">
                    <i class="fas fa-utensils"></i> Novo Pedido
                </a>
                <?php endif; ?>
                
                <a href="relatorio_diario.php" class="btn btn-secondary btn-icon">
                    <i class="fas fa-chart-bar"></i> Relatórios
                </a>
                
                <a href="estoque_baixo.php" class="btn btn-warning btn-icon">
                    <i class="fas fa-exclamation-triangle"></i> Estoque Baixo
                </a>
                
                <?php if ($is_admin): ?>
                <a href="pedidos_pendentes.php" class="btn btn-danger btn-icon">
                    <i class="fas fa-clock"></i> Pedidos Pendentes
                </a>
                <?php endif; ?>
            </div>
        </div>

        <!-- Main Grid -->
        <div class="main-grid">
            <!-- Left Column -->
            <div class="left-column">
                <!-- Sales Chart -->
                <div class="card animate-in">
                    <div class="card-header">
                        <h2 class="card-title"><i class="fas fa-chart-line"></i> Vendas da Semana</h2>
                        <div class="card-actions">
                            <select id="chart-range" onchange="updateChart(this.value)">
                                <option value="week">Esta Semana</option>
                                <option value="month">Este Mês</option>
                            </select>
                        </div>
                    </div>
                    <div class="chart-container">
                        <canvas id="salesChart"></canvas>
                    </div>
                </div>

                <!-- Recent Sales -->
                <div class="card animate-in" style="animation-delay: 0.2s">
                    <div class="card-header">
                        <h2 class="card-title"><i class="fas fa-history"></i> Últimas Vendas</h2>
                        <a href="vendas.php" class="btn btn-secondary btn-sm">Ver Todas</a>
                    </div>
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Data</th>
                                    <th>Cliente</th>
                                    <th>Valor</th>
                                    <th>Pagamento</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($ultimas_vendas as $venda): ?>
                                <tr>
                                    <td>#<?php echo $venda['id']; ?></td>
                                    <td><?php echo date('H:i', strtotime($venda['data_venda'])); ?></td>
                                    <td><?php echo $venda['cliente'] ?: 'Consumidor Final'; ?></td>
                                    <td><?php echo number_format($venda['total'], 2, ',', '.'); ?> MZN</td>
                                    <td>
                                        <span class="badge"><?php echo ucfirst($venda['forma_pagamento']); ?></span>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Right Column -->
            <div class="right-column">
                <!-- Top Products -->
                <div class="card animate-in" style="animation-delay: 0.1s">
                    <div class="card-header">
                        <h2 class="card-title"><i class="fas fa-fire"></i> Produtos Mais Vendidos</h2>
                    </div>
                    <div class="products-list">
                        <?php foreach ($produtos_vendidos as $index => $produto): ?>
                        <div class="product-item">
                            <div class="product-header">
                                <span class="product-name"><?php echo $produto['nome']; ?></span>
                                <span class="product-sales"><?php echo $produto['total_vendido']; ?> vendas</span>
                            </div>
                            <div class="progress-container">
                                <div class="progress-label">
                                    <span>Estoque: <?php echo $produto['quantidade_estoque']; ?></span>
                                    <span>Lucro: <?php echo number_format($produto['lucro_total'], 2, ',', '.'); ?> MZN</span>
                                </div>
                                <div class="progress-bar">
                                    <?php 
                                    $max_vendas = $produtos_vendidos[0]['total_vendido'];
                                    $percentual = $max_vendas > 0 ? ($produto['total_vendido'] / $max_vendas) * 100 : 0;
                                    ?>
                                    <div class="progress" style="width: <?php echo $percentual; ?>%; background: var(--primary-color);"></div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Goals -->
                <div class="card animate-in" style="animation-delay: 0.3s">
                    <div class="card-header">
                        <h2 class="card-title"><i class="fas fa-bullseye"></i> Metas do Mês</h2>
                    </div>
                    <div class="goals-list">
                        <div class="goal-item">
                            <div class="goal-label">Meta de Vendas</div>
                            <div class="progress-container">
                                <div class="progress-label">
                                    <span><?php echo number_format($lucro_mensal, 0, ',', '.'); ?> MZN</span>
                                    <span><?php echo number_format($progresso_vendas, 1); ?>%</span>
                                </div>
                                <div class="progress-bar">
                                    <div class="progress" style="width: <?php echo min($progresso_vendas, 100); ?>%; background: var(--secondary-color);"></div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="goal-item">
                            <div class="goal-label">Novos Clientes</div>
                            <div class="progress-container">
                                <div class="progress-label">
                                    <span><?php echo $clientes_cadastrados; ?> clientes</span>
                                    <span><?php echo number_format($progresso_clientes, 1); ?>%</span>
                                </div>
                                <div class="progress-bar">
                                    <div class="progress" style="width: <?php echo min($progresso_clientes, 100); ?>%; background: var(--info-color);"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Orders -->
        <?php if ($is_admin && !empty($pedidos_recentes)): ?>
        <div class="card animate-in" style="animation-delay: 0.4s">
            <div class="card-header">
                <h2 class="card-title"><i class="fas fa-clipboard-list"></i> Pedidos Recentes</h2>
                <a href="pedidos.php" class="btn btn-secondary btn-sm">Ver Todos</a>
            </div>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Cliente</th>
                            <th>Mesa</th>
                            <th>Valor</th>
                            <th>Status</th>
                            <th>Data</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pedidos_recentes as $pedido): ?>
                        <tr>
                            <td>#<?php echo $pedido['id']; ?></td>
                            <td><?php echo $pedido['cliente'] ?: 'Não informado'; ?></td>
                            <td><?php echo $pedido['mesa'] ?: 'Balcão'; ?></td>
                            <td><?php echo number_format($pedido['total'], 2, ',', '.'); ?> MZN</td>
                            <td>
                                <span class="status-badge status-<?php echo strtolower($pedido['status']); ?>">
                                    <?php echo $pedido['status']; ?>
                                </span>
                            </td>
                            <td><?php echo date('H:i', strtotime($pedido['data_pedido'])); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- Notifications Panel -->
    <div class="notifications-panel" id="notificationsPanel">
        <div class="card-header">
            <h2 class="card-title"><i class="fas fa-bell"></i> Notificações</h2>
            <button class="btn btn-secondary btn-sm" onclick="toggleNotifications()">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="notifications-list">
            <?php foreach ($notificacoes as $notificacao): ?>
            <div class="notification-item <?php echo $notificacao['lida'] ? '' : 'unread'; ?>">
                <div class="notification-title"><?php echo $notificacao['titulo']; ?></div>
                <div class="notification-message"><?php echo $notificacao['mensagem']; ?></div>
                <div class="notification-time"><?php echo date('d/m H:i', strtotime($notificacao['data_criacao'])); ?></div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Bottom Navigation -->
    <div class="bottom-nav">
        <a href="dashboard.php" class="nav-item active">
            <i class="fas fa-home"></i>
            <span>Início</span>
        </a>
        <a href="pedidos.php" class="nav-item">
            <i class="fas fa-utensils"></i>
            <span>Pedidos</span>
        </a>
        <a href="vendas.php" class="nav-item">
            <i class="fas fa-cash-register"></i>
            <span>Vendas</span>
        </a>
        <a href="produtos.php" class="nav-item">
            <i class="fas fa-boxes"></i>
            <span>Produtos</span>
        </a>
        <a href="perfil.php" class="nav-item">
            <i class="fas fa-user"></i>
            <span>Perfil</span>
        </a>
    </div>

    <?php include 'includes/footer.php'; ?>

    <script>
        // Live Clock
        function updateClock() {
            const now = new Date();
            const timeString = now.toLocaleTimeString('pt-BR', { 
                hour: '2-digit', 
                minute: '2-digit',
                second: '2-digit'
            });
            document.getElementById('live-clock').textContent = timeString;
        }
        setInterval(updateClock, 1000);
        updateClock();

        // Sales Chart
        const salesChart = new Chart(document.getElementById('salesChart'), {
            type: 'line',
            data: {
                labels: <?php echo json_encode(array_map(fn($v) => date('d/m', strtotime($v['data'])), $vendas_semana)); ?>,
                datasets: [{
                    label: 'Vendas (MZN)',
                    data: <?php echo json_encode(array_column($vendas_semana, 'total')); ?>,
                    borderColor: '#1a73e8',
                    backgroundColor: 'rgba(26, 115, 232, 0.1)',
                    borderWidth: 3,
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
                            color: 'rgba(0, 0, 0, 0.1)'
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

        // Dark Mode Toggle
        function toggleDarkMode() {
            document.body.classList.toggle('dark-mode');
            const icon = document.querySelector('.theme-toggle i');
            if (document.body.classList.contains('dark-mode')) {
                icon.classList.replace('fa-moon', 'fa-sun');
                localStorage.setItem('darkMode', 'enabled');
            } else {
                icon.classList.replace('fa-sun', 'fa-moon');
                localStorage.setItem('darkMode', 'disabled');
            }
        }

        // Check for saved dark mode preference
        if (localStorage.getItem('darkMode') === 'enabled') {
            document.body.classList.add('dark-mode');
            document.querySelector('.theme-toggle i').classList.replace('fa-moon', 'fa-sun');
        }

        // Notifications Panel
        function toggleNotifications() {
            document.getElementById('notificationsPanel').classList.toggle('active');
        }

        // Refresh Dashboard
        function refreshDashboard() {
            const btn = event.target;
            const originalHTML = btn.innerHTML;
            
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Atualizando...';
            btn.disabled = true;
            
            fetch('ajax/update_dashboard.php')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        location.reload();
                    }
                })
                .catch(error => {
                    console.error('Erro ao atualizar:', error);
                    btn.innerHTML = originalHTML;
                    btn.disabled = false;
                });
        }

        // Auto-refresh every 2 minutes
        setInterval(() => {
            fetch('ajax/update_dashboard.php')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        updateDashboard(data.data);
                    }
                });
        }, 120000);

        function updateDashboard(data) {
            // Update stats
            document.querySelectorAll('.stat-value')[0].textContent = data.total_produtos;
            document.querySelectorAll('.stat-value')[1].textContent = data.total_vendas_hoje;
            document.querySelectorAll('.stat-value')[2].textContent = data.total_valor_hoje + ' MZN';
            document.querySelectorAll('.stat-value')[3].textContent = data.produtos_baixo_estoque;
            
            // Update trends
            const trends = document.querySelectorAll('.stat-trend');
            trends[0].innerHTML = `<i class="fas fa-${data.variacao_vendas >= 0 ? 'arrow-up' : 'arrow-down'}"></i> ${Math.abs(data.variacao_vendas).toFixed(1)}%`;
            trends[1].innerHTML = `<i class="fas fa-${data.variacao_valor >= 0 ? 'arrow-up' : 'arrow-down'}"></i> ${Math.abs(data.variacao_valor).toFixed(1)}%`;
            
            trends[0].className = `stat-trend ${data.variacao_vendas >= 0 ? 'positive' : 'negative'}`;
            trends[1].className = `stat-trend ${data.variacao_valor >= 0 ? 'positive' : 'negative'}`;
        }

        // Real-time notifications
        function checkNewNotifications() {
            fetch('ajax/check_notifications.php')
                .then(response => response.json())
                .then(data => {
                    if (data.has_new) {
                        showNotification(data.notification);
                    }
                });
        }

        function showNotification(notification) {
            if ('Notification' in window && Notification.permission === 'granted') {
                new Notification('Sistema Restaurante', {
                    body: notification.titulo + ': ' + notification.mensagem,
                    icon: '/favicon.ico'
                });
            }
            
            // Update notification badge
            const badge = document.querySelector('.notification-badge');
            if (badge) {
                badge.textContent = parseInt(badge.textContent) + 1;
            } else {
                const btn = document.querySelector('.btn-secondary .fa-bell').parentNode;
                btn.innerHTML += '<span class="notification-badge">1</span>';
            }
        }

        // Request notification permission
        if ('Notification' in window) {
            Notification.requestPermission();
        }

        // Check for new notifications every minute
        setInterval(checkNewNotifications, 60000);

        // Smooth scrolling for anchor links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                document.querySelector(this.getAttribute('href')).scrollIntoView({
                    behavior: 'smooth'
                });
            });
        });

        // Add loading animation to cards
        document.addEventListener('DOMContentLoaded', function() {
            const cards = document.querySelectorAll('.card');
            cards.forEach((card, index) => {
                card.style.animationDelay = `${index * 0.1}s`;
            });
        });

        // Keyboard shortcuts
        document.addEventListener('keydown', function(e) {
            if (e.ctrlKey || e.metaKey) {
                switch(e.key) {
                    case 'r':
                        e.preventDefault();
                        refreshDashboard();
                        break;
                    case 'n':
                        e.preventDefault();
                        toggleNotifications();
                        break;
                    case 'd':
                        e.preventDefault();
                        toggleDarkMode();
                        break;
                }
            }
        });

        // Performance monitoring
        window.addEventListener('load', function() {
            const loadTime = performance.timing.loadEventEnd - performance.timing.navigationStart;
            console.log(`Dashboard carregado em ${loadTime}ms`);
        });
    </script>
</body>
</html>