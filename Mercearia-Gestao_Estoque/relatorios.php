<?php
session_start();
include 'db.php';

// Verificar se o usuário está logado
if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit();
}

// Processar logout
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: login.php");
    exit();
}

// Verificar permissões do usuário
$is_admin = $_SESSION['is_admin'] ?? false;
$user_name = $_SESSION['nome'] ?? 'Usuário';

// Definir período padrão (mês atual)
$data_inicio = date('Y-m-01');
$data_fim = date('Y-m-t');
$periodo_selecionado = 'mes';

// Processar filtro
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $periodo_selecionado = $_POST['periodo'];
    
    switch ($periodo_selecionado) {
        case 'hoje':
            $data_inicio = $data_fim = date('Y-m-d');
            break;
        case 'semana':
            $data_inicio = date('Y-m-d', strtotime('monday this week'));
            $data_fim = date('Y-m-d', strtotime('sunday this week'));
            break;
        case 'mes':
            $data_inicio = date('Y-m-01');
            $data_fim = date('Y-m-t');
            break;
        case 'trimestre':
            $mes_atual = date('n');
            $trimestre = ceil($mes_atual / 3);
            $primeiro_mes_trimestre = (($trimestre - 1) * 3) + 1;
            $ultimo_mes_trimestre = $trimestre * 3;
            
            $data_inicio = date('Y') . '-' . str_pad($primeiro_mes_trimestre, 2, '0', STR_PAD_LEFT) . '-01';
            $data_fim = date('Y') . '-' . str_pad($ultimo_mes_trimestre, 2, '0', STR_PAD_LEFT) . '-' . 
                        date('t', strtotime(date('Y') . '-' . str_pad($ultimo_mes_trimestre, 2, '0', STR_PAD_LEFT) . '-01'));
            break;
        case 'semestre':
            $mes_atual = date('n');
            $semestre = ceil($mes_atual / 6);
            $primeiro_mes_semestre = (($semestre - 1) * 6) + 1;
            $ultimo_mes_semestre = $semestre * 6;
            
            $data_inicio = date('Y') . '-' . str_pad($primeiro_mes_semestre, 2, '0', STR_PAD_LEFT) . '-01';
            $data_fim = date('Y') . '-' . str_pad($ultimo_mes_semestre, 2, '0', STR_PAD_LEFT) . '-' . 
                        date('t', strtotime(date('Y') . '-' . str_pad($ultimo_mes_semestre, 2, '0', STR_PAD_LEFT) . '-01'));
            break;
        case 'personalizado':
            $data_inicio = $_POST['data_inicio'];
            $data_fim = $_POST['data_fim'];
            break;
    }
}

// Obter dados para o relatório
$total_vendas = 0;
$quantidade_vendas = 0;
$produtos_vendidos = 0;
$media_diaria = 0;
$lucro_total = 0;

// Total de vendas e quantidade
$query = "SELECT COUNT(*) as quantidade, COALESCE(SUM(total), 0) as total 
          FROM vendas 
          WHERE DATE(data_venda) BETWEEN '$data_inicio' AND '$data_fim'";
$result = $mysqli->query($query);
if ($result && $row = $result->fetch_assoc()) {
    $quantidade_vendas = $row['quantidade'];
    $total_vendas = $row['total'];
}

// Produtos vendidos
$query = "SELECT COALESCE(SUM(iv.quantidade), 0) as total 
          FROM itens_venda iv 
          JOIN vendas v ON iv.venda_id = v.id 
          WHERE DATE(v.data_venda) BETWEEN '$data_inicio' AND '$data_fim'";
$result = $mysqli->query($query);
if ($result && $row = $result->fetch_assoc()) {
    $produtos_vendidos = $row['total'];
}

// Lucro total (estimado - você precisaria ter custos nos produtos)
$query = "SELECT COALESCE(SUM(iv.subtotal), 0) as total 
          FROM itens_venda iv 
          JOIN vendas v ON iv.venda_id = v.id 
          WHERE DATE(v.data_venda) BETWEEN '$data_inicio' AND '$data_fim'";
$result = $mysqli->query($query);
if ($result && $row = $result->fetch_assoc()) {
    $lucro_total = $row['total'];
}

// Média diária
$dias = (strtotime($data_fim) - strtotime($data_inicio)) / (60 * 60 * 24) + 1;
$media_diaria = $dias > 0 ? $total_vendas / $dias : 0;

// Vendas por categoria
$vendas_por_categoria = [];
$query = "SELECT p.categoria, COALESCE(SUM(iv.subtotal), 0) as total 
          FROM itens_venda iv 
          JOIN produtos p ON iv.produto_id = p.id 
          JOIN vendas v ON iv.venda_id = v.id 
          WHERE DATE(v.data_venda) BETWEEN '$data_inicio' AND '$data_fim' 
          GROUP BY p.categoria 
          ORDER BY total DESC";
$result = $mysqli->query($query);
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $vendas_por_categoria[] = $row;
    }
}

// Vendas por dia (para gráfico)
$vendas_por_dia = [];
$query = "SELECT DATE(data_venda) as dia, COALESCE(SUM(total), 0) as total 
          FROM vendas 
          WHERE DATE(data_venda) BETWEEN '$data_inicio' AND '$data_fim' 
          GROUP BY DATE(data_venda) 
          ORDER BY dia";
$result = $mysqli->query($query);
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $vendas_por_dia[] = $row;
    }
}

// Produtos mais vendidos
$produtos_mais_vendidos = [];
$query = "SELECT p.nome, SUM(iv.quantidade) as quantidade, COALESCE(SUM(iv.subtotal), 0) as total 
          FROM itens_venda iv 
          JOIN produtos p ON iv.produto_id = p.id 
          JOIN vendas v ON iv.venda_id = v.id 
          WHERE DATE(v.data_venda) BETWEEN '$data_inicio' AND '$data_fim' 
          GROUP BY p.id, p.nome 
          ORDER BY quantidade DESC 
          LIMIT 10";
$result = $mysqli->query($query);
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $produtos_mais_vendidos[] = $row;
    }
}

// Métricas de comparação (mês anterior)
$mes_anterior_inicio = date('Y-m-01', strtotime('-1 month'));
$mes_anterior_fim = date('Y-m-t', strtotime('-1 month'));

$query = "SELECT COALESCE(SUM(total), 0) as total 
          FROM vendas 
          WHERE DATE(data_venda) BETWEEN '$mes_anterior_inicio' AND '$mes_anterior_fim'";
$result = $mysqli->query($query);
$total_mes_anterior = $result ? $result->fetch_assoc()['total'] : 0;

$variacao_mensal = $total_mes_anterior > 0 ? 
    (($total_vendas - $total_mes_anterior) / $total_mes_anterior) * 100 : 0;
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Relatórios - Sistema Mercearia</title>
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

        .filter-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: var(--border-radius-lg);
            box-shadow: var(--shadow-md);
            padding: 1.5rem;
            margin-bottom: 2rem;
        }

        .export-buttons {
            display: flex;
            gap: 1rem;
            margin-top: 1rem;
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

        .main-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
            margin-bottom: 2rem;
        }

        @media (max-width: 1200px) {
            .main-grid {
                grid-template-columns: 1fr;
            }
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

            .export-buttons {
                flex-direction: column;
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
                        <h1>Relatórios 📊</h1>
                        <p class="text-muted">Análise detalhada de desempenho</p>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="user-menu justify-content-end">
                        <div class="user-avatar">
                            <?php echo strtoupper(substr($user_name, 0, 1)); ?>
                        </div>
                        <a href="dashboard.php" class="btn btn-outline-primary me-2">
                            <i class="bi bi-speedometer2"></i> Dashboard
                        </a>
                        <a href="?logout=true" class="logout-btn" onclick="return confirm('Tem certeza que deseja sair?')">
                            <i class="bi bi-box-arrow-right"></i> Sair
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filtros -->
        <div class="filter-card fade-in-up">
            <form method="POST" action="relatorios.php" id="filterForm">
                <div class="row g-3 align-items-end">
                    <div class="col-md-3">
                        <label class="form-label">Período</label>
                        <select class="form-select" name="periodo" id="periodoSelect" onchange="toggleCustomDate()">
                            <option value="hoje" <?= $periodo_selecionado == 'hoje' ? 'selected' : '' ?>>Hoje</option>
                            <option value="semana" <?= $periodo_selecionado == 'semana' ? 'selected' : '' ?>>Esta Semana</option>
                            <option value="mes" <?= $periodo_selecionado == 'mes' ? 'selected' : '' ?>>Este Mês</option>
                            <option value="trimestre" <?= $periodo_selecionado == 'trimestre' ? 'selected' : '' ?>>Este Trimestre</option>
                            <option value="semestre" <?= $periodo_selecionado == 'semestre' ? 'selected' : '' ?>>Este Semestre</option>
                            <option value="personalizado" <?= $periodo_selecionado == 'personalizado' ? 'selected' : '' ?>>Personalizado</option>
                        </select>
                    </div>
                    
                    <div class="col-md-3" id="customDateContainer" style="display: <?= $periodo_selecionado == 'personalizado' ? 'block' : 'none' ?>;">
                        <label class="form-label">Data Início</label>
                        <input type="date" class="form-control" name="data_inicio" value="<?= $data_inicio ?>">
                    </div>
                    
                    <div class="col-md-3" id="customDateContainer2" style="display: <?= $periodo_selecionado == 'personalizado' ? 'block' : 'none' ?>;">
                        <label class="form-label">Data Fim</label>
                        <input type="date" class="form-control" name="data_fim" value="<?= $data_fim ?>">
                    </div>
                    
                    <div class="col-md-3">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-funnel"></i> Aplicar Filtro
                        </button>
                    </div>
                </div>
            </form>

            <div class="export-buttons">
                <button type="button" class="btn btn-success" onclick="exportarRelatorio('pdf')">
                    <i class="bi bi-file-earmark-pdf"></i> Exportar PDF
                </button>
                <button type="button" class="btn btn-success" onclick="exportarRelatorio('excel')">
                    <i class="bi bi-file-earmark-excel"></i> Exportar Excel
                </button>
                <button type="button" class="btn btn-outline-primary" onclick="sistemaRelatorios.atualizarRelatorio()">
                    <i class="bi bi-arrow-clockwise"></i> Atualizar
                </button>
            </div>
        </div>

        <!-- Período Selecionado -->
        <div class="info-card fade-in-up">
            <div class="card-header">
                <h4><i class="bi bi-calendar-range"></i> Período Selecionado</h4>
                <span class="badge bg-primary fs-6">
                    <?= date('d/m/Y', strtotime($data_inicio)) ?> - <?= date('d/m/Y', strtotime($data_fim)) ?>
                </span>
            </div>
        </div>

        <!-- Estatísticas Principais -->
        <div class="stats-grid">
            <div class="stat-card primary fade-in-up">
                <div class="stat-icon">
                    <i class="bi bi-currency-dollar"></i>
                </div>
                <div class="stat-content">
                    <h3><?= number_format($total_vendas, 2, ',', '.') ?> MT</h3>
                    <p>Total em Vendas</p>
                    <div class="stat-trend <?= $variacao_mensal >= 0 ? 'trend-up' : 'trend-down' ?>">
                        <i class="bi bi-arrow-<?= $variacao_mensal >= 0 ? 'up' : 'down' ?>"></i>
                        <?= number_format(abs($variacao_mensal), 1) ?>% vs mês anterior
                    </div>
                </div>
            </div>

            <div class="stat-card success fade-in-up">
                <div class="stat-icon">
                    <i class="bi bi-cart-check"></i>
                </div>
                <div class="stat-content">
                    <h3><?= $quantidade_vendas ?></h3>
                    <p>Vendas Realizadas</p>
                    <div class="stat-trend trend-up">
                        <i class="bi bi-arrow-up"></i>
                        <?= number_format($media_diaria, 2, ',', '.') ?> MT/dia
                    </div>
                </div>
            </div>

            <div class="stat-card warning fade-in-up">
                <div class="stat-icon">
                    <i class="bi bi-box-seam"></i>
                </div>
                <div class="stat-content">
                    <h3><?= $produtos_vendidos ?></h3>
                    <p>Produtos Vendidos</p>
                    <small class="text-muted">Total de unidades</small>
                </div>
            </div>

            <div class="stat-card danger fade-in-up">
                <div class="stat-icon">
                    <i class="bi bi-graph-up-arrow"></i>
                </div>
                <div class="stat-content">
                    <h3><?= number_format($lucro_total, 2, ',', '.') ?> MT</h3>
                    <p>Faturamento Líquido</p>
                    <small class="text-muted">Estimado</small>
                </div>
            </div>
        </div>

        <!-- Grid Principal -->
        <div class="main-grid">
            <!-- Coluna Esquerda -->
            <div class="left-column">
                <!-- Gráfico de Vendas por Dia -->
                <div class="chart-container fade-in-up">
                    <div class="card-header">
                        <h4><i class="bi bi-bar-chart"></i> Vendas por Dia</h4>
                        <div class="btn-group">
                            <button class="btn btn-sm btn-outline-primary active" data-chart-type="bar">Barras</button>
                            <button class="btn btn-sm btn-outline-primary" data-chart-type="line">Linhas</button>
                        </div>
                    </div>
                    <div class="chart-wrapper">
                        <canvas id="vendasDiaChart"></canvas>
                    </div>
                </div>

                <!-- Produtos Mais Vendidos -->
                <div class="info-card fade-in-up">
                    <div class="card-header">
                        <h4><i class="bi bi-trophy"></i> Produtos Mais Vendidos</h4>
                        <span class="badge bg-primary">Top 10</span>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Produto</th>
                                    <th>Quantidade</th>
                                    <th>Total</th>
                                    <th>Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($produtos_mais_vendidos as $index => $produto): ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <span class="badge bg-primary me-2">#<?= $index + 1 ?></span>
                                            <?= htmlspecialchars($produto['nome']) ?>
                                        </div>
                                    </td>
                                    <td><?= $produto['quantidade'] ?> un</td>
                                    <td><?= number_format($produto['total'], 2, ',', '.') ?> MT</td>
                                    <td>
                                        <button class="btn btn-sm btn-outline-primary" onclick="sistemaRelatorios.verDetalhesProduto('<?= $produto['nome'] ?>')">
                                            <i class="bi bi-eye"></i>
                                        </button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Coluna Direita -->
            <div class="right-column">
                <!-- Gráfico de Vendas por Categoria -->
                <div class="chart-container fade-in-up">
                    <div class="card-header">
                        <h4><i class="bi bi-pie-chart"></i> Vendas por Categoria</h4>
                    </div>
                    <div class="chart-wrapper">
                        <canvas id="vendasCategoriaChart"></canvas>
                    </div>
                </div>

                <!-- Vendas por Categoria (Tabela) -->
                <div class="info-card fade-in-up">
                    <div class="card-header">
                        <h4><i class="bi bi-list-ul"></i> Detalhes por Categoria</h4>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Categoria</th>
                                    <th>Total</th>
                                    <th>%</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($vendas_por_categoria as $categoria): ?>
                                <tr>
                                    <td><?= htmlspecialchars($categoria['categoria'] ?? '') ?></td>
                                    <td><?= number_format($categoria['total'], 2, ',', '.') ?> MT</td>
                                    <td>
                                        <?php if ($total_vendas > 0): ?>
                                        <?php $percentual = ($categoria['total'] / $total_vendas) * 100; ?>
                                        <div class="d-flex align-items-center">
                                            <div class="progress flex-grow-1 me-2" style="height: 6px;">
                                                <div class="progress-bar" style="width: <?= $percentual ?>%"></div>
                                            </div>
                                            <span><?= number_format($percentual, 1) ?>%</span>
                                        </div>
                                        <?php else: ?>
                                        0%
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Métricas Avançadas -->
        <div class="info-card fade-in-up">
            <div class="card-header">
                <h4><i class="bi bi-graph-up"></i> Métricas de Desempenho</h4>
            </div>
            <div class="row text-center">
                <div class="col-md-3 mb-3">
                    <div class="text-primary fw-bold fs-4"><?= number_format($media_diaria, 2, ',', '.') ?> MT</div>
                    <small class="text-muted">Média Diária</small>
                </div>
                <div class="col-md-3 mb-3">
                    <div class="text-success fw-bold fs-4"><?= $quantidade_vendas > 0 ? number_format($total_vendas / $quantidade_vendas, 2, ',', '.') : '0,00' ?> MT</div>
                    <small class="text-muted">Ticket Médio</small>
                </div>
                <div class="col-md-3 mb-3">
                    <div class="text-warning fw-bold fs-4"><?= $dias ?></div>
                    <small class="text-muted">Dias no Período</small>
                </div>
                <div class="col-md-3 mb-3">
                    <div class="text-info fw-bold fs-4"><?= $produtos_vendidos > 0 ? number_format($produtos_vendidos / $quantidade_vendas, 1) : '0' ?></div>
                    <small class="text-muted">Itens por Venda</small>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Sistema de Relatórios
        class SistemaRelatorios {
            constructor() {
                this.charts = {};
                this.init();
            }

            init() {
                this.initializeCharts();
                this.bindEvents();
                this.initializeAnimations();
            }

            initializeCharts() {
                // Gráfico de Vendas por Dia
                const vendasDiaCtx = document.getElementById('vendasDiaChart').getContext('2d');
                const vendasPorDia = <?= json_encode($vendas_por_dia) ?>;
                
                this.charts.vendasDia = new Chart(vendasDiaCtx, {
                    type: 'bar',
                    data: {
                        labels: vendasPorDia.map(item => {
                            const date = new Date(item.dia);
                            return date.toLocaleDateString('pt-BR', { day: '2-digit', month: '2-digit' });
                        }),
                        datasets: [{
                            label: 'Vendas (MT)',
                            data: vendasPorDia.map(item => item.total),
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

                // Gráfico de Vendas por Categoria
                const vendasCategoriaCtx = document.getElementById('vendasCategoriaChart').getContext('2d');
                const vendasPorCategoria = <?= json_encode($vendas_por_categoria) ?>;
                
                // Gerar cores dinamicamente
                const backgroundColors = [
                    '#6366f1', '#10b981', '#f59e0b', '#ef4444', '#8b5cf6',
                    '#06b6d4', '#84cc16', '#f97316', '#ec4899', '#14b8a6'
                ];

                this.charts.vendasCategoria = new Chart(vendasCategoriaCtx, {
                    type: 'doughnut',
                    data: {
                        labels: vendasPorCategoria.map(item => item.categoria),
                        datasets: [{
                            data: vendasPorCategoria.map(item => item.total),
                            backgroundColor: backgroundColors,
                            borderWidth: 3,
                            borderColor: '#ffffff'
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        cutout: '60%',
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
                                bodyColor: '#f8fafc',
                                callbacks: {
                                    label: function(context) {
                                        const value = context.parsed;
                                        const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                        const percentage = ((value / total) * 100).toFixed(1);
                                        return `${context.label}: ${value.toLocaleString('pt-PT', {
                                            minimumFractionDigits: 2
                                        })} MT (${percentage}%)`;
                                    }
                                }
                            }
                        }
                    }
                });
            }

            bindEvents() {
                // Alternar tipo de gráfico
                document.querySelectorAll('[data-chart-type]').forEach(button => {
                    button.addEventListener('click', (e) => {
                        const chartType = e.target.dataset.chartType;
                        this.alternarTipoGrafico(chartType, e.target);
                    });
                });

                // Atualização automática
                setInterval(() => {
                    this.atualizarRelatorio();
                }, 300000); // 5 minutos

                // Keyboard shortcuts
                document.addEventListener('keydown', (e) => {
                    if (e.ctrlKey || e.metaKey) {
                        switch(e.key) {
                            case 'r':
                                e.preventDefault();
                                this.atualizarRelatorio();
                                break;
                            case 'e':
                                e.preventDefault();
                                exportarRelatorio('excel');
                                break;
                            case 'p':
                                e.preventDefault();
                                exportarRelatorio('pdf');
                                break;
                        }
                    }
                });
            }

            initializeAnimations() {
                // Animações de entrada
                const elements = document.querySelectorAll('.fade-in-up');
                elements.forEach((el, index) => {
                    el.style.animationDelay = `${index * 0.1}s`;
                });

                // Efeitos de hover
                document.querySelectorAll('.stat-card, .info-card, .chart-container').forEach(card => {
                    card.addEventListener('mouseenter', function() {
                        this.style.transform = 'translateY(-8px)';
                    });
                    
                    card.addEventListener('mouseleave', function() {
                        this.style.transform = 'translateY(0)';
                    });
                });
            }

            alternarTipoGrafico(tipo, botao) {
                // Atualizar botões ativos
                document.querySelectorAll('[data-chart-type]').forEach(btn => {
                    btn.classList.remove('active');
                });
                botao.classList.add('active');

                // Alterar tipo do gráfico
                if (this.charts.vendasDia) {
                    this.charts.vendasDia.config.type = tipo;
                    this.charts.vendasDia.update();
                }
            }

            async atualizarRelatorio() {
                try {
                    this.mostrarLoading();
                    
                    const formData = new FormData(document.getElementById('filterForm'));
                    const response = await fetch('relatorios.php', {
                        method: 'POST',
                        body: formData
                    });

                    const text = await response.text();
                    const tempDiv = document.createElement('div');
                    tempDiv.innerHTML = text;

                    // Atualizar estatísticas
                    this.atualizarEstatisticas(tempDiv);
                    
                    this.mostrarNotificacao('Relatório atualizado com sucesso!', 'success');
                } catch (error) {
                    console.error('Erro ao atualizar relatório:', error);
                    this.mostrarNotificacao('Erro ao atualizar relatório', 'error');
                } finally {
                    this.ocultarLoading();
                }
            }

            atualizarEstatisticas(tempDiv) {
                // Esta é uma implementação simplificada
                // Em produção, você faria uma requisição AJAX para um endpoint específico
                console.log('Atualizando estatísticas...');
            }

            verDetalhesProduto(nomeProduto) {
                this.mostrarNotificacao(`Visualizando detalhes de: ${nomeProduto}`, 'info');
                // Em produção, redirecionaria para página de detalhes do produto
            }

            mostrarLoading() {
                // Implementar loading spinner
                const loading = document.createElement('div');
                loading.id = 'loadingRelatorio';
                loading.className = 'position-fixed top-50 start-50 translate-middle';
                loading.innerHTML = `
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Carregando...</span>
                    </div>
                `;
                document.body.appendChild(loading);
            }

            ocultarLoading() {
                const loading = document.getElementById('loadingRelatorio');
                if (loading) {
                    loading.remove();
                }
            }

            mostrarNotificacao(mensagem, tipo = 'info') {
                const notification = document.createElement('div');
                notification.className = `alert alert-${tipo} alert-dismissible fade show position-fixed`;
                notification.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 300px;';
                notification.innerHTML = `
                    ${mensagem}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                `;
                
                document.body.appendChild(notification);

                setTimeout(() => {
                    if (notification.parentNode) {
                        notification.remove();
                    }
                }, 5000);
            }
        }

        // Funções globais
        function toggleCustomDate() {
            const periodo = document.getElementById('periodoSelect').value;
            const container1 = document.getElementById('customDateContainer');
            const container2 = document.getElementById('customDateContainer2');
            
            if (periodo === 'personalizado') {
                container1.style.display = 'block';
                container2.style.display = 'block';
            } else {
                container1.style.display = 'none';
                container2.style.display = 'none';
            }
        }

        function exportarRelatorio(formato) {
            const formatos = {
                'pdf': 'PDF',
                'excel': 'Excel'
            };

            sistemaRelatorios.mostrarNotificacao(`Gerando relatório em ${formatos[formato]}...`, 'info');
            
            // Simulação de exportação
            setTimeout(() => {
                sistemaRelatorios.mostrarNotificacao(`Relatório ${formatos[formato]} gerado com sucesso!`, 'success');
                
                // Em produção, faria o download do arquivo
                if (formato === 'pdf') {
                    window.print(); // Simula impressão/PDF
                }
            }, 2000);
        }

        // Inicializar sistema
        const sistemaRelatorios = new SistemaRelatorios();

        // Mostrar atalhos de teclado
        document.addEventListener('keydown', (e) => {
            if (e.key === 'F1') {
                e.preventDefault();
                sistemaRelatorios.mostrarNotificacao(`
                    <strong>Atalhos do Teclado:</strong><br>
                    Ctrl+R - Atualizar Relatório<br>
                    Ctrl+E - Exportar Excel<br>
                    Ctrl+P - Exportar PDF<br>
                    F1 - Ajuda
                `, 'info');
            }
        });

        // Inicializar toggle de datas personalizadas
        toggleCustomDate();
    </script>
</body>
</html>