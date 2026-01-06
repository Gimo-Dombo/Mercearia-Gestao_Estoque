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
    'clientes_novos_mes' => "SELECT COUNT(*) as total FROM usuarios WHERE MONTH(data_cadastro) = MONTH(CURRENT_DATE()) AND YEAR(data_cadastro) = YEAR(CURRENT_DATE()) AND tipo = 'cliente'"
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
try {
    $vendas_mes_anterior_result = $mysqli->query("
        SELECT COALESCE(SUM(total), 0) as total 
        FROM vendas 
        WHERE MONTH(data_venda) = MONTH(CURRENT_DATE() - INTERVAL 1 MONTH) 
        AND YEAR(data_venda) = YEAR(CURRENT_DATE() - INTERVAL 1 MONTH)
    ");
    $vendas_mes_anterior = $vendas_mes_anterior_result ? $vendas_mes_anterior_result->fetch_assoc()['total'] : 0;
} catch (Exception $e) {
    $vendas_mes_anterior = 0;
    error_log("Erro ao calcular vendas mês anterior: " . $e->getMessage());
}

$crescimento_vendas = $vendas_mes_anterior > 0 ? 
    (($stats['total_vendas_mes'] - $vendas_mes_anterior) / $vendas_mes_anterior) * 100 : 0;

// Obter dados para filtro
$filtro_data = isset($_GET['data']) ? $mysqli->real_escape_string($_GET['data']) : date('Y-m-d');
$filtro_periodo = isset($_GET['periodo']) ? $mysqli->real_escape_string($_GET['periodo']) : 'hoje';

// Dados para gráficos
$vendas_ultimos_7_dias = [];
for ($i = 6; $i >= 0; $i--) {
    $data = date('Y-m-d', strtotime("-$i days"));
    try {
        $result = $mysqli->query("
            SELECT COALESCE(SUM(total), 0) as total 
            FROM vendas 
            WHERE DATE(data_venda) = '$data'
        ");
        $total_vendas = $result ? $result->fetch_assoc()['total'] : 0;
    } catch (Exception $e) {
        $total_vendas = 0;
    }
    $vendas_ultimos_7_dias[] = [
        'data' => date('d/m', strtotime($data)),
        'total' => floatval($total_vendas)
    ];
}

// Produtos mais vendidos
try {
    $produtos_mais_vendidos = $mysqli->query("
        SELECT p.nome, SUM(iv.quantidade) as total_vendido
        FROM produtos p
        JOIN itens_venda iv ON p.id = iv.produto_id
        JOIN vendas v ON iv.venda_id = v.id
        WHERE v.data_venda >= DATE_SUB(CURRENT_DATE(), INTERVAL 30 DAY)
        GROUP BY p.id, p.nome
        ORDER BY total_vendido DESC
        LIMIT 5
    ")->fetch_all(MYSQLI_ASSOC);
} catch (Exception $e) {
    $produtos_mais_vendidos = [];
    error_log("Erro ao buscar produtos mais vendidos: " . $e->getMessage());
}

// Últimas vendas com filtro
$query_vendas = "
    SELECT v.id, v.data_venda, v.total, v.status, u.nome as vendedor, c.nome as cliente
    FROM vendas v 
    JOIN usuarios u ON v.usuario_id = u.id 
    LEFT JOIN clientes c ON v.cliente_id = c.id
";

switch ($filtro_periodo) {
    case 'hoje':
        $query_vendas .= " WHERE DATE(v.data_venda) = CURDATE()";
        break;
    case 'semana':
        $query_vendas .= " WHERE YEARWEEK(v.data_venda) = YEARWEEK(CURRENT_DATE())";
        break;
    case 'mes':
        $query_vendas .= " WHERE MONTH(v.data_venda) = MONTH(CURRENT_DATE()) AND YEAR(v.data_venda) = YEAR(CURRENT_DATE())";
        break;
    default:
        $query_vendas .= " WHERE DATE(v.data_venda) = '$filtro_data'";
}

$query_vendas .= " ORDER BY v.data_venda DESC LIMIT 10";

try {
    $ultimas_vendas = $mysqli->query($query_vendas)->fetch_all(MYSQLI_ASSOC);
} catch (Exception $e) {
    $ultimas_vendas = [];
    error_log("Erro ao buscar últimas vendas: " . $e->getMessage());
}

// Verificar se a tabela logs_sistema existe e tem as colunas necessárias
$ultimas_atividades = [];
try {
    // Verificar se a tabela existe
    $table_exists = $mysqli->query("SHOW TABLES LIKE 'logs_sistema'")->num_rows > 0;
    
    if ($table_exists) {
        // Verificar se as colunas existem
        $columns_check = $mysqli->query("SHOW COLUMNS FROM logs_sistema LIKE 'data_acao'");
        if ($columns_check->num_rows > 0) {
            $ultimas_atividades = $mysqli->query("
                SELECT acao, usuario, data_acao, detalhes
                FROM logs_sistema 
                ORDER BY data_acao DESC 
                LIMIT 10
            ")->fetch_all(MYSQLI_ASSOC);
        } else {
            // Tentar buscar com colunas alternativas
            $ultimas_atividades = $mysqli->query("
                SELECT * FROM logs_sistema 
                ORDER BY id DESC 
                LIMIT 10
            ")->fetch_all(MYSQLI_ASSOC);
        }
    }
} catch (Exception $e) {
    // Se houver erro, usar atividades simuladas baseadas nas vendas
    error_log("Erro ao buscar logs do sistema: " . $e->getMessage());
    $ultimas_atividades = [];
}

// Últimos usuários
try {
    $ultimos_usuarios = $mysqli->query("
        SELECT id, nome, email, data_cadastro, nivel_acesso 
        FROM usuarios 
        ORDER BY data_cadastro DESC 
        LIMIT 8
    ")->fetch_all(MYSQLI_ASSOC);
} catch (Exception $e) {
    $ultimos_usuarios = [];
    error_log("Erro ao buscar últimos usuários: " . $e->getMessage());
}

// Calcular ticket médio com tratamento de erro
try {
    $total_vendas_mes = $mysqli->query("SELECT COUNT(*) as total FROM vendas WHERE MONTH(data_venda) = MONTH(CURRENT_DATE())")->fetch_assoc()['total'];
    $ticket_medio = $stats['total_vendas_mes'] > 0 && $total_vendas_mes > 0 ? 
        $stats['total_vendas_mes'] / $total_vendas_mes : 0;
} catch (Exception $e) {
    $ticket_medio = 0;
}
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - Sistema Mercearia</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/dashboard_admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .metrics-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .metric-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            border-left: 4px solid #4e73df;
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .metric-card.revenue { border-left-color: #4e73df; }
        .metric-card.sales { border-left-color: #1cc88a; }
        .metric-card.customers { border-left-color: #36b9cc; }
        .metric-card.products { border-left-color: #f6c23e; }
        
        .metric-icon {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.2rem;
        }
        
        .metric-card.revenue .metric-icon { background: #4e73df; }
        .metric-card.sales .metric-icon { background: #1cc88a; }
        .metric-card.customers .metric-icon { background: #36b9cc; }
        .metric-card.products .metric-icon { background: #f6c23e; }
        
        .metric-content h3 {
            margin: 0 0 5px 0;
            font-size: 0.9rem;
            color: #6c757d;
        }
        
        .metric-value {
            margin: 0 0 5px 0;
            font-size: 1.5rem;
            font-weight: bold;
            color: #2e59d9;
        }
        
        .metric-trend {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            font-size: 0.8rem;
            padding: 2px 8px;
            border-radius: 20px;
        }
        
        .metric-trend.positive {
            background: #d1f7e4;
            color: #0f9d58;
        }
        
        .metric-trend.negative {
            background: #fde8e8;
            color: #e74c3c;
        }
        
        .metric-label {
            font-size: 0.75rem;
            color: #6c757d;
        }
        
        .metric-detail {
            font-size: 0.8rem;
            color: #6c757d;
        }
        
        .metric-detail .warning {
            color: #e74c3c;
            font-weight: bold;
        }
        
        .charts-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .chart-container {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .chart-header {
            display: flex;
            justify-content: between;
            align-items: center;
            margin-bottom: 20px;
        }
        
        .chart-header h3 {
            margin: 0;
            color: #2e59d9;
        }
        
        .chart-actions {
            display: flex;
            gap: 5px;
        }
        
        .btn-chart {
            padding: 5px 10px;
            border: 1px solid #ddd;
            background: white;
            border-radius: 5px;
            cursor: pointer;
            font-size: 0.8rem;
        }
        
        .btn-chart.active {
            background: #2e59d9;
            color: white;
            border-color: #2e59d9;
        }
        
        .top-products {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        
        .product-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px;
            border-radius: 5px;
            background: #f8f9fc;
        }
        
        .product-rank {
            width: 25px;
            height: 25px;
            background: #2e59d9;
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.8rem;
            font-weight: bold;
        }
        
        .product-info {
            flex: 1;
        }
        
        .product-name {
            font-weight: bold;
            margin-bottom: 2px;
        }
        
        .product-sales {
            font-size: 0.8rem;
            color: #6c757d;
        }
        
        .tables-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .table-container {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        
        .table-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 20px;
            background: #f8f9fc;
            border-bottom: 1px solid #e3e6f0;
        }
        
        .table-header h3 {
            margin: 0;
            color: #2e59d9;
        }
        
        .btn-link {
            color: #2e59d9;
            text-decoration: none;
            font-size: 0.9rem;
        }
        
        .table-responsive {
            overflow-x: auto;
        }
        
        .data-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .data-table th,
        .data-table td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #e3e6f0;
        }
        
        .data-table th {
            background: #f8f9fc;
            font-weight: 600;
            color: #6c757d;
            font-size: 0.8rem;
            text-transform: uppercase;
        }
        
        .amount {
            font-weight: bold;
            color: #2e59d9;
        }
        
        .status-badge {
            padding: 4px 8px;
            border-radius: 15px;
            font-size: 0.75rem;
            font-weight: bold;
        }
        
        .status-completed { background: #d1f7e4; color: #0f9d58; }
        .status-pendente { background: #fff3cd; color: #856404; }
        .status-cancelado { background: #fde8e8; color: #e74c3c; }
        
        .role-badge {
            padding: 4px 8px;
            border-radius: 15px;
            font-size: 0.75rem;
            font-weight: bold;
        }
        
        .role-admin { background: #e3f2fd; color: #1976d2; }
        .role-user { background: #f3e5f5; color: #7b1fa2; }
        .role-cliente { background: #e8f5e8; color: #388e3c; }
        
        .action-buttons {
            display: flex;
            gap: 5px;
        }
        
        .btn-icon {
            width: 30px;
            height: 30px;
            border-radius: 5px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f8f9fc;
            color: #6c757d;
            text-decoration: none;
            transition: all 0.3s;
        }
        
        .btn-icon:hover {
            background: #2e59d9;
            color: white;
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .user-avatar {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            background: #2e59d9;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 0.8rem;
        }
        
        .alerts-section {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }
        
        .alerts-section h3 {
            margin: 0 0 15px 0;
            color: #2e59d9;
        }
        
        .alerts-grid {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        
        .alert {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 15px;
            border-radius: 8px;
            border-left: 4px solid;
        }
        
        .alert-warning {
            background: #fffbf0;
            border-left-color: #ffc107;
        }
        
        .alert-danger {
            background: #fef2f2;
            border-left-color: #e74c3c;
        }
        
        .alert-info {
            background: #f0f9ff;
            border-left-color: #36b9cc;
        }
        
        .alert i {
            font-size: 1.2rem;
        }
        
        .alert-warning i { color: #ffc107; }
        .alert-danger i { color: #e74c3c; }
        .alert-info i { color: #36b9cc; }
        
        .alert-content {
            flex: 1;
        }
        
        .alert-content strong {
            color: #2d3748;
        }
        
        .quick-actions {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .quick-actions h3 {
            margin: 0 0 15px 0;
            color: #2e59d9;
        }
        
        .actions-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
        }
        
        .action-card {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 10px;
            padding: 20px;
            background: #f8f9fc;
            border-radius: 8px;
            text-decoration: none;
            color: #6c757d;
            transition: all 0.3s;
            text-align: center;
        }
        
        .action-card:hover {
            background: #2e59d9;
            color: white;
            transform: translateY(-2px);
        }
        
        .action-card i {
            font-size: 1.5rem;
        }
        
        .dashboard-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding: 20px;
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .welcome-section h1 {
            margin: 0 0 5px 0;
            color: #2e59d9;
        }
        
        .admin-badge {
            background: #2e59d9;
            color: white;
            padding: 2px 8px;
            border-radius: 10px;
            font-size: 0.7rem;
            margin-left: 10px;
        }
        
        .current-time {
            color: #6c757d;
            font-size: 0.9rem;
        }
        
        .filters-section {
            display: flex;
            gap: 10px;
            align-items: center;
        }
        
        .filter-form {
            display: flex;
            gap: 10px;
            align-items: center;
        }
        
        .filter-form select,
        .filter-form input {
            padding: 8px 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
        }
        
        @media (max-width: 768px) {
            .charts-grid,
            .tables-grid {
                grid-template-columns: 1fr;
            }
            
            .metrics-grid {
                grid-template-columns: 1fr;
            }
            
            .dashboard-header {
                flex-direction: column;
                gap: 15px;
                align-items: flex-start;
            }
            
            .filter-form {
                flex-direction: column;
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <?php include 'includes/header_admin1.php'; ?>

    <div class="container">
        <div class="dashboard-header">
            <div class="welcome-section">
                <h1>Painel de Administração</h1>
                <p>Bem-vindo, <?= htmlspecialchars($_SESSION['nome']) ?> <span class="admin-badge">Administrador</span></p>
                <div class="current-time" id="currentTime"></div>
            </div>
            
            <div class="filters-section">
                <form method="GET" class="filter-form">
                    <select name="periodo" onchange="this.form.submit()">
                        <option value="hoje" <?= $filtro_periodo == 'hoje' ? 'selected' : '' ?>>Hoje</option>
                        <option value="semana" <?= $filtro_periodo == 'semana' ? 'selected' : '' ?>>Esta Semana</option>
                        <option value="mes" <?= $filtro_periodo == 'mes' ? 'selected' : '' ?>>Este Mês</option>
                        <option value="custom" <?= $filtro_periodo == 'custom' ? 'selected' : '' ?>>Personalizado</option>
                    </select>
                    <?php if($filtro_periodo == 'custom'): ?>
                    <input type="date" name="data" value="<?= $filtro_data ?>" onchange="this.form.submit()">
                    <?php endif; ?>
                    <button type="button" onclick="window.print()" class="btn btn-secondary">
                        <i class="fas fa-print"></i> Imprimir
                    </button>
                </form>
            </div>
        </div>
        
        <!-- Cards de Métricas -->
        <div class="metrics-grid">
            <div class="metric-card revenue">
                <div class="metric-icon">
                    <i class="fas fa-money-bill-wave"></i>
                </div>
                <div class="metric-content">
                    <h3>Receita Mensal</h3>
                    <p class="metric-value"><?= number_format($stats['total_vendas_mes'], 2, ',', '.') ?> MZN</p>
                    <div class="metric-trend <?= $crescimento_vendas >= 0 ? 'positive' : 'negative' ?>">
                        <i class="fas fa-arrow-<?= $crescimento_vendas >= 0 ? 'up' : 'down' ?>"></i>
                        <?= number_format(abs($crescimento_vendas), 1) ?>%
                    </div>
                    <span class="metric-label">vs mês anterior</span>
                </div>
            </div>
            
            <div class="metric-card sales">
                <div class="metric-icon">
                    <i class="fas fa-shopping-cart"></i>
                </div>
                <div class="metric-content">
                    <h3>Vendas Hoje</h3>
                    <p class="metric-value"><?= number_format($stats['total_vendas_hoje'], 2, ',', '.') ?> MZN</p>
                    <div class="metric-detail">
                        <span>
                            <?php 
                            try {
                                $vendas_hoje_count = $mysqli->query("SELECT COUNT(*) as total FROM vendas WHERE DATE(data_venda) = CURDATE()")->fetch_assoc()['total'];
                                echo $vendas_hoje_count . " transações";
                            } catch (Exception $e) {
                                echo "0 transações";
                            }
                            ?>
                        </span>
                    </div>
                </div>
            </div>
            
            <div class="metric-card customers">
                <div class="metric-icon">
                    <i class="fas fa-users"></i>
                </div>
                <div class="metric-content">
                    <h3>Total de Usuários</h3>
                    <p class="metric-value"><?= $stats['total_usuarios'] ?></p>
                    <div class="metric-detail">
                        <span><?= $stats['clientes_novos_mes'] ?> novos este mês</span>
                    </div>
                </div>
            </div>
            
            <div class="metric-card products">
                <div class="metric-icon">
                    <i class="fas fa-boxes"></i>
                </div>
                <div class="metric-content">
                    <h3>Produtos em Estoque</h3>
                    <p class="metric-value"><?= $stats['total_produtos'] ?></p>
                    <div class="metric-detail">
                        <span class="warning"><?= $stats['produtos_baixo_estoque'] ?> com estoque baixo</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Gráficos e Visualizações -->
        <div class="charts-grid">
            <div class="chart-container">
                <div class="chart-header">
                    <h3><i class="fas fa-chart-line"></i> Vendas dos Últimos 7 Dias</h3>
                    <div class="chart-actions">
                        <button class="btn-chart active" data-period="7d">7D</button>
                        <button class="btn-chart" data-period="30d">30D</button>
                    </div>
                </div>
                <canvas id="salesChart" height="250"></canvas>
            </div>
            
            <div class="chart-container">
                <div class="chart-header">
                    <h3><i class="fas fa-star"></i> Produtos Mais Vendidos</h3>
                </div>
                <div class="top-products">
                    <?php if(!empty($produtos_mais_vendidos)): ?>
                        <?php foreach ($produtos_mais_vendidos as $index => $produto): ?>
                        <div class="product-item">
                            <div class="product-rank"><?= $index + 1 ?></div>
                            <div class="product-info">
                                <div class="product-name"><?= htmlspecialchars($produto['nome']) ?></div>
                                <div class="product-sales"><?= $produto['total_vendido'] ?> vendas</div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="no-data">Nenhum dado disponível</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Tabelas de Dados -->
        <div class="tables-grid">
            <div class="table-container">
                <div class="table-header">
                    <h3><i class="fas fa-receipt"></i> Últimas Vendas</h3>
                    <a href="relatorios_vendas.php" class="btn-link">Ver Todos</a>
                </div>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Data/Hora</th>
                                <th>Cliente</th>
                                <th>Valor</th>
                                <th>Status</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if(!empty($ultimas_vendas)): ?>
                                <?php foreach ($ultimas_vendas as $venda): ?>
                                <tr>
                                    <td>#<?= $venda['id'] ?></td>
                                    <td><?= date('d/m/Y H:i', strtotime($venda['data_venda'])) ?></td>
                                    <td><?= $venda['cliente'] ?: 'Consumidor Final' ?></td>
                                    <td class="amount"><?= number_format($venda['total'], 2, ',', '.') ?> MZN</td>
                                    <td>
                                        <span class="status-badge status-<?= $venda['status'] ?? 'completed' ?>">
                                            <?= ucfirst($venda['status'] ?? 'completed') ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <a href="detalhes_venda.php?id=<?= $venda['id'] ?>" class="btn-icon" title="Ver Detalhes">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <a href="editar_venda.php?id=<?= $venda['id'] ?>" class="btn-icon" title="Editar">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" style="text-align: center;">Nenhuma venda encontrada</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
            <div class="table-container">
                <div class="table-header">
                    <h3><i class="fas fa-user-plus"></i> Últimos Usuários Cadastrados</h3>
                    <a href="gerenciar_usuarios.php" class="btn-link">Ver Todos</a>
                </div>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Nome</th>
                                <th>Email</th>
                                <th>Tipo</th>
                                <th>Cadastro</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if(!empty($ultimos_usuarios)): ?>
                                <?php foreach ($ultimos_usuarios as $usuario): ?>
                                <tr>
                                    <td>
                                        <div class="user-info">
                                            <div class="user-avatar">
                                                <?= strtoupper(substr($usuario['nome'], 0, 1)) ?>
                                            </div>
                                            <?= htmlspecialchars($usuario['nome']) ?>
                                        </div>
                                    </td>
                                    <td><?= $usuario['email'] ?></td>
                                    <td>
                                        <span class="role-badge role-<?= $usuario['nivel_acesso'] ?>">
                                            <?= ucfirst($usuario['nivel_acesso']) ?>
                                        </span>
                                    </td>
                                    <td><?= date('d/m/Y', strtotime($usuario['data_cadastro'])) ?></td>
                                    <td>
                                        <div class="action-buttons">
                                            <a href="editar_usuario.php?id=<?= $usuario['id'] ?>" class="btn-icon" title="Editar">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="perfil_usuario.php?id=<?= $usuario['id'] ?>" class="btn-icon" title="Ver Perfil">
                                                <i class="fas fa-user"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" style="text-align: center;">Nenhum usuário encontrado</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Alertas e Notificações -->
        <div class="alerts-section">
            <h3><i class="fas fa-bell"></i> Alertas do Sistema</h3>
            <div class="alerts-grid">
                <?php if($stats['produtos_baixo_estoque'] > 0): ?>
                <div class="alert alert-warning">
                    <i class="fas fa-exclamation-triangle"></i>
                    <div class="alert-content">
                        <strong><?= $stats['produtos_baixo_estoque'] ?> produtos</strong> com estoque abaixo do mínimo
                    </div>
                    <a href="estoque_baixo.php" class="btn btn-sm">Resolver</a>
                </div>
                <?php endif; ?>
                
                <?php if($stats['produtos_vencidos'] > 0): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-skull-crossbones"></i>
                    <div class="alert-content">
                        <strong><?= $stats['produtos_vencidos'] ?> produtos</strong> com data vencida
                    </div>
                    <a href="produtos_vencidos.php" class="btn btn-sm">Verificar</a>
                </div>
                <?php endif; ?>
                
                <?php if($stats['vendas_pendentes'] > 0): ?>
                <div class="alert alert-info">
                    <i class="fas fa-clock"></i>
                    <div class="alert-content">
                        <strong><?= $stats['vendas_pendentes'] ?> vendas</strong> pendentes de processamento
                    </div>
                    <a href="vendas_pendentes.php" class="btn btn-sm">Processar</a>
                </div>
                <?php endif; ?>
                
                <?php if($stats['produtos_baixo_estoque'] == 0 && $stats['produtos_vencidos'] == 0 && $stats['vendas_pendentes'] == 0): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <div class="alert-content">
                        <strong>Tudo sob controle!</strong> Nenhum alerta crítico no momento.
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Ferramentas Rápidas -->
        <div class="quick-actions">
            <h3><i class="fas fa-rocket"></i> Ações Rápidas</h3>
            <div class="actions-grid">
                <a href="adicionar_produto.php" class="action-card">
                    <i class="fas fa-plus-circle"></i>
                    <span>Novo Produto</span>
                </a>
                <a href="nova_venda.php" class="action-card">
                    <i class="fas fa-cash-register"></i>
                    <span>Nova Venda</span>
                </a>
                <a href="relatorios.php" class="action-card">
                    <i class="fas fa-chart-bar"></i>
                    <span>Relatórios</span>
                </a>
                <a href="backup.php" class="action-card">
                    <i class="fas fa-database"></i>
                    <span>Backup</span>
                </a>
                <a href="configuracoes.php" class="action-card">
                    <i class="fas fa-cog"></i>
                    <span>Configurações</span>
                </a>
                <a href="suporte.php" class="action-card">
                    <i class="fas fa-headset"></i>
                    <span>Suporte</span>
                </a>
            </div>
        </div>
    </div>
    
    <?php include 'includes/footer.php'; ?>

    <script>
        // Atualizar relógio em tempo real
        function updateClock() {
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
                now.toLocaleDateString('pt-PT', options);
        }
        setInterval(updateClock, 1000);
        updateClock();

        // Gráfico de Vendas
        const salesCtx = document.getElementById('salesChart').getContext('2d');
        const salesChart = new Chart(salesCtx, {
            type: 'line',
            data: {
                labels: <?= json_encode(array_column($vendas_ultimos_7_dias, 'data')) ?>,
                datasets: [{
                    label: 'Vendas (MZN)',
                    data: <?= json_encode(array_column($vendas_ultimos_7_dias, 'total')) ?>,
                    borderColor: '#4e73df',
                    backgroundColor: 'rgba(78, 115, 223, 0.1)',
                    borderWidth: 2,
                    fill: true,
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: {
                            drawBorder: false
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

        // Botões de período do gráfico
        document.querySelectorAll('.btn-chart').forEach(btn => {
            btn.addEventListener('click', function() {
                document.querySelectorAll('.btn-chart').forEach(b => b.classList.remove('active'));
                this.classList.add('active');
                // Aqui você pode adicionar a lógica para carregar dados do período selecionado
            });
        });
    </script>
</body>
</html>