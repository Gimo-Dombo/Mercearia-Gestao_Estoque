<?php
session_start();
include 'db.php';

if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit();
}

// Configuração de timezone
date_default_timezone_set('Africa/Maputo');

$data_inicio = $_GET['data_inicio'] ?? date('Y-m-01');
$data_fim = $_GET['data_fim'] ?? date('Y-m-d');
$usuario_id = $_GET['usuario_id'] ?? '';
$categoria_id = $_GET['categoria_id'] ?? '';
$forma_pagamento = $_GET['forma_pagamento'] ?? '';

// Construir query base com filtros
$where_conditions = ["DATE(data_venda) BETWEEN ? AND ?"];
$params = [$data_inicio, $data_fim];
$param_types = "ss";

if ($usuario_id) {
    $where_conditions[] = "usuario_id = ?";
    $params[] = $usuario_id;
    $param_types .= "i";
}

if ($categoria_id) {
    $where_conditions[] = "v.id IN (SELECT venda_id FROM itens_venda iv 
                                  JOIN produtos p ON iv.produto_id = p.id 
                                  WHERE p.categoria_id = ?)";
    $params[] = $categoria_id;
    $param_types .= "i";
}

if ($forma_pagamento) {
    $where_conditions[] = "forma_pagamento = ?";
    $params[] = $forma_pagamento;
    $param_types .= "s";
}

$where_clause = implode(" AND ", $where_conditions);

// Estatísticas gerais
$query = "SELECT 
            COUNT(*) as total_vendas,
            SUM(total) as total_valor,
            AVG(total) as media_venda,
            MAX(total) as maior_venda,
            MIN(total) as menor_venda,
            COUNT(DISTINCT cliente_id) as clientes_atendidos,
            COUNT(DISTINCT usuario_id) as vendedores_ativos,
            SUM(total) / COUNT(DISTINCT DATE(data_venda)) as media_diaria
          FROM vendas 
          WHERE $where_clause";

$stmt = $mysqli->prepare($query);
$stmt->bind_param($param_types, ...$params);
$stmt->execute();
$estatisticas = $stmt->get_result()->fetch_assoc();

// Vendas por dia (últimos 30 dias)
$query = "SELECT DATE(data_venda) as data, 
                 COUNT(*) as quantidade, 
                 SUM(total) as valor_total,
                 AVG(total) as ticket_medio
          FROM vendas 
          WHERE DATE(data_venda) BETWEEN ? AND ?
          GROUP BY DATE(data_venda)
          ORDER BY data DESC
          LIMIT 30";
$stmt = $mysqli->prepare($query);
$stmt->bind_param("ss", $data_inicio, $data_fim);
$stmt->execute();
$vendas_por_dia = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Produtos mais vendidos
$query = "SELECT p.nome, 
                 p.codigo_barras,
                 SUM(iv.quantidade) as total_vendido,
                 SUM(iv.quantidade * iv.preco_unitario) as valor_total,
                 AVG(iv.preco_unitario) as preco_medio,
                 c.nome as categoria_nome
          FROM itens_venda iv
          JOIN produtos p ON iv.produto_id = p.id
          JOIN categorias c ON p.categoria_id = c.id
          JOIN vendas v ON iv.venda_id = v.id
          WHERE DATE(v.data_venda) BETWEEN ? AND ?
          GROUP BY p.id, p.nome, p.codigo_barras, c.nome
          ORDER BY total_vendido DESC
          LIMIT 15";
$stmt = $mysqli->prepare($query);
$stmt->bind_param("ss", $data_inicio, $data_fim);
$stmt->execute();
$produtos_mais_vendidos = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Formas de pagamento
$query = "SELECT forma_pagamento, 
                 COUNT(*) as quantidade,
                 SUM(total) as valor_total,
                 (SUM(total) / (SELECT SUM(total) FROM vendas WHERE DATE(data_venda) BETWEEN ? AND ?)) * 100 as percentual
          FROM vendas 
          WHERE DATE(data_venda) BETWEEN ? AND ?
          GROUP BY forma_pagamento";
$stmt = $mysqli->prepare($query);
$stmt->bind_param("ssss", $data_inicio, $data_fim, $data_inicio, $data_fim);
$stmt->execute();
$formas_pagamento = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Vendas por vendedor
$query = "SELECT u.nome, 
                 COUNT(*) as total_vendas,
                 SUM(v.total) as valor_total,
                 AVG(v.total) as ticket_medio,
                 COUNT(DISTINCT v.cliente_id) as clientes_unicos
          FROM vendas v
          JOIN usuarios u ON v.usuario_id = u.id
          WHERE DATE(v.data_venda) BETWEEN ? AND ?
          GROUP BY u.id, u.nome
          ORDER BY valor_total DESC";
$stmt = $mysqli->prepare($query);
$stmt->bind_param("ss", $data_inicio, $data_fim);
$stmt->execute();
$vendas_por_vendedor = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Vendas por hora do dia
$query = "SELECT HOUR(data_venda) as hora,
                 COUNT(*) as total_vendas,
                 SUM(total) as valor_total
          FROM vendas 
          WHERE DATE(data_venda) BETWEEN ? AND ?
          GROUP BY HOUR(data_venda)
          ORDER BY hora";
$stmt = $mysqli->prepare($query);
$stmt->bind_param("ss", $data_inicio, $data_fim);
$stmt->execute();
$vendas_por_hora = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Categorias mais vendidas
$query = "SELECT c.nome as categoria,
                 COUNT(DISTINCT v.id) as total_vendas,
                 SUM(iv.quantidade) as total_itens,
                 SUM(iv.quantidade * iv.preco_unitario) as valor_total
          FROM categorias c
          JOIN produtos p ON c.id = p.categoria_id
          JOIN itens_venda iv ON p.id = iv.produto_id
          JOIN vendas v ON iv.venda_id = v.id
          WHERE DATE(v.data_venda) BETWEEN ? AND ?
          GROUP BY c.id, c.nome
          ORDER BY valor_total DESC
          LIMIT 10";
$stmt = $mysqli->prepare($query);
$stmt->bind_param("ss", $data_inicio, $data_fim);
$stmt->execute();
$categorias_mais_vendidas = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Buscar dados para filtros
$usuarios = $mysqli->query("SELECT id, nome FROM usuarios WHERE ativo = TRUE")->fetch_all(MYSQLI_ASSOC);
$categorias = $mysqli->query("SELECT id, nome FROM categorias WHERE ativo = TRUE")->fetch_all(MYSQLI_ASSOC);
$formas_pagamento_list = $mysqli->query("SELECT DISTINCT forma_pagamento FROM vendas WHERE forma_pagamento IS NOT NULL")->fetch_all(MYSQLI_ASSOC);

// Calcular crescimento vs período anterior
$periodo_anterior_inicio = date('Y-m-d', strtotime($data_inicio . ' -1 month'));
$periodo_anterior_fim = date('Y-m-d', strtotime($data_fim . ' -1 month'));

$query = "SELECT SUM(total) as total_anterior FROM vendas WHERE DATE(data_venda) BETWEEN ? AND ?";
$stmt = $mysqli->prepare($query);
$stmt->bind_param("ss", $periodo_anterior_inicio, $periodo_anterior_fim);
$stmt->execute();
$periodo_anterior = $stmt->get_result()->fetch_assoc();

$crescimento = 0;
if ($periodo_anterior['total_anterior'] > 0) {
    $crescimento = (($estatisticas['total_valor'] - $periodo_anterior['total_anterior']) / $periodo_anterior['total_anterior']) * 100;
}
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Relatório de Vendas - Sistema de Caixa</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chartjs-adapter-date-fns"></script>
    <link rel="stylesheet" href="css/relatorios.css">
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="report-header">
            <div class="header-content">
                <h1><i class="fas fa-chart-network"></i> Dashboard de Vendas</h1>
                <p class="periodo-info">
                    Período: <?= date('d/m/Y', strtotime($data_inicio)) ?> - <?= date('d/m/Y', strtotime($data_fim)) ?>
                    <?php if ($crescimento != 0): ?>
                        <span class="crescimento <?= $crescimento >= 0 ? 'positivo' : 'negativo' ?>">
                            <i class="fas fa-arrow-<?= $crescimento >= 0 ? 'up' : 'down' ?>"></i>
                            <?= number_format(abs($crescimento), 1) ?>%
                        </span>
                    <?php endif; ?>
                </p>
            </div>
            <div class="header-actions">
                <button class="btn btn-outline" onclick="toggleFilters()">
                    <i class="fas fa-filter"></i> Filtros
                </button>
                <button class="btn btn-primary" onclick="exportReport()">
                    <i class="fas fa-file-export"></i> Exportar
                </button>
                <button class="btn btn-secondary" onclick="printReport()">
                    <i class="fas fa-print"></i> Imprimir
                </button>
            </div>
        </div>

        <!-- Filtros Avançados -->
        <div class="filters-panel" id="filtersPanel">
            <form method="GET" class="advanced-filters">
                <div class="filter-grid">
                    <div class="filter-group">
                        <label>Data Início</label>
                        <input type="date" name="data_inicio" class="form-control" value="<?= $data_inicio ?>">
                    </div>

                    <div class="filter-group">
                        <label>Data Fim</label>
                        <input type="date" name="data_fim" class="form-control" value="<?= $data_fim ?>">
                    </div>

                    <div class="filter-group">
                        <label>Vendedor</label>
                        <select name="usuario_id" class="form-control">
                            <option value="">Todos os vendedores</option>
                            <?php foreach ($usuarios as $usuario): ?>
                                <option value="<?= $usuario['id'] ?>" <?= $usuario_id == $usuario['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($usuario['nome']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="filter-group">
                        <label>Categoria</label>
                        <select name="categoria_id" class="form-control">
                            <option value="">Todas as categorias</option>
                            <?php foreach ($categorias as $categoria): ?>
                                <option value="<?= $categoria['id'] ?>" <?= $categoria_id == $categoria['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($categoria['nome']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="filter-group">
                        <label>Forma de Pagamento</label>
                        <select name="forma_pagamento" class="form-control">
                            <option value="">Todas as formas</option>
                            <?php foreach ($formas_pagamento_list as $forma): ?>
                                <option value="<?= $forma['forma_pagamento'] ?>" <?= $forma_pagamento == $forma['forma_pagamento'] ? 'selected' : '' ?>>
                                    <?= ucfirst(str_replace('_', ' ', $forma['forma_pagamento'])) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="filter-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-search"></i> Aplicar Filtros
                        </button>
                        <a href="?" class="btn btn-secondary">
                            <i class="fas fa-undo"></i> Limpar
                        </a>
                    </div>
                </div>
            </form>
        </div>

        <!-- Métricas Principais -->
        <div class="metrics-grid">
            <div class="metric-card primary">
                <div class="metric-icon">
                    <i class="fas fa-shopping-cart"></i>
                </div>
                <div class="metric-content">
                    <div class="metric-value"><?= $estatisticas['total_vendas'] ?? 0 ?></div>
                    <div class="metric-label">Total de Vendas</div>
                    <div class="metric-trend">
                        <i class="fas fa-chart-line"></i>
                        <?= number_format($estatisticas['total_vendas'] / max(1, date('d')), 1) ?> por dia
                    </div>
                </div>
            </div>

            <div class="metric-card success">
                <div class="metric-icon">
                    <i class="fas fa-money-bill-wave"></i>
                </div>
                <div class="metric-content">
                    <div class="metric-value">MZN <?= number_format($estatisticas['total_valor'] ?? 0, 0, ',', '.') ?></div>
                    <div class="metric-label">Faturamento Total</div>
                    <div class="metric-trend">
                        <i class="fas fa-<?= $crescimento >= 0 ? 'arrow-up' : 'arrow-down' ?>"></i>
                        <?= number_format(abs($crescimento), 1) ?>% vs mês anterior
                    </div>
                </div>
            </div>

            <div class="metric-card warning">
                <div class="metric-icon">
                    <i class="fas fa-receipt"></i>
                </div>
                <div class="metric-content">
                    <div class="metric-value">MZN <?= number_format($estatisticas['media_venda'] ?? 0, 2, ',', '.') ?></div>
                    <div class="metric-label">Ticket Médio</div>
                    <div class="metric-trend">
                        <i class="fas fa-balance-scale"></i>
                        Maior: MZN <?= number_format($estatisticas['maior_venda'] ?? 0, 2, ',', '.') ?>
                    </div>
                </div>
            </div>

            <div class="metric-card info">
                <div class="metric-icon">
                    <i class="fas fa-users"></i>
                </div>
                <div class="metric-content">
                    <div class="metric-value"><?= $estatisticas['clientes_atendidos'] ?? 0 ?></div>
                    <div class="metric-label">Clientes Atendidos</div>
                    <div class="metric-trend">
                        <i class="fas fa-user-tie"></i>
                        <?= $estatisticas['vendedores_ativos'] ?? 0 ?> vendedores ativos
                    </div>
                </div>
            </div>
        </div>

        <!-- Gráficos Principais -->
        <div class="charts-grid">
            <div class="chart-card large">
                <div class="chart-header">
                    <h3><i class="fas fa-chart-line"></i> Evolução de Vendas</h3>
                    <div class="chart-actions">
                        <button class="btn-chart active" data-metric="valor">Valor</button>
                        <button class="btn-chart" data-metric="quantidade">Quantidade</button>
                        <button class="btn-chart" data-metric="ticket">Ticket Médio</button>
                    </div>
                </div>
                <div class="chart-container">
                    <canvas id="salesTrendChart"></canvas>
                </div>
            </div>

            <div class="chart-card">
                <div class="chart-header">
                    <h3><i class="fas fa-credit-card"></i> Formas de Pagamento</h3>
                </div>
                <div class="chart-container">
                    <canvas id="paymentMethodsChart"></canvas>
                </div>
            </div>

            <div class="chart-card">
                <div class="chart-header">
                    <h3><i class="fas fa-clock"></i> Vendas por Hora</h3>
                </div>
                <div class="chart-container">
                    <canvas id="hourlySalesChart"></canvas>
                </div>
            </div>

            <div class="chart-card">
                <div class="chart-header">
                    <h3><i class="fas fa-tags"></i> Categorias Mais Vendidas</h3>
                </div>
                <div class="chart-container">
                    <canvas id="categoriesChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Tabelas Detalhadas -->
        <div class="tables-grid">
            <div class="table-card">
                <div class="table-header">
                    <h3><i class="fas fa-star"></i> Produtos Mais Vendidos</h3>
                    <span class="badge"><?= count($produtos_mais_vendidos) ?> produtos</span>
                </div>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Produto</th>
                                <th>Categoria</th>
                                <th>Quantidade</th>
                                <th>Valor Total</th>
                                <th>Preço Médio</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($produtos_mais_vendidos as $produto): ?>
                                <tr>
                                    <td>
                                        <div class="product-info">
                                            <strong><?= htmlspecialchars($produto['nome']) ?></strong>
                                            <?php if ($produto['codigo_barras']): ?>
                                                <small><?= $produto['codigo_barras'] ?></small>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td><?= htmlspecialchars($produto['categoria_nome']) ?></td>
                                    <td class="text-center"><?= $produto['total_vendido'] ?></td>
                                    <td class="text-right">MZN <?= number_format($produto['valor_total'], 2, ',', '.') ?></td>
                                    <td class="text-right">MZN <?= number_format($produto['preco_medio'], 2, ',', '.') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="table-card">
                <div class="table-header">
                    <h3><i class="fas fa-user-tie"></i> Performance por Vendedor</h3>
                    <span class="badge"><?= count($vendas_por_vendedor) ?> vendedores</span>
                </div>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Vendedor</th>
                                <th>Vendas</th>
                                <th>Faturamento</th>
                                <th>Ticket Médio</th>
                                <th>Clientes Únicos</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($vendas_por_vendedor as $vendedor): ?>
                                <tr>
                                    <td><?= htmlspecialchars($vendedor['nome']) ?></td>
                                    <td class="text-center"><?= $vendedor['total_vendas'] ?></td>
                                    <td class="text-right">MZN <?= number_format($vendedor['valor_total'], 2, ',', '.') ?></td>
                                    <td class="text-right">MZN <?= number_format($vendedor['ticket_medio'], 2, ',', '.') ?></td>
                                    <td class="text-center"><?= $vendedor['clientes_unicos'] ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Insights e Análises -->
        <div class="insights-grid">
            <div class="insight-card">
                <h4><i class="fas fa-lightbulb"></i> Insights do Período</h4>
                <div class="insights-list">
                    <div class="insight-item positive">
                        <i class="fas fa-thumbs-up"></i>
                        <div>
                            <strong>Melhor horário:</strong> 
                            <?php 
                                $melhor_hora = array_reduce($vendas_por_hora, function($carry, $item) {
                                    return $item['valor_total'] > ($carry['valor_total'] ?? 0) ? $item : $carry;
                                }, []);
                                echo $melhor_hora ? $melhor_hora['hora'] . 'h - MZN ' . number_format($melhor_hora['valor_total'], 0, ',', '.') : 'N/A';
                            ?>
                        </div>
                    </div>
                    <div class="insight-item info">
                        <i class="fas fa-chart-pie"></i>
                        <div>
                            <strong>Categoria líder:</strong> 
                            <?= $categorias_mais_vendidas[0]['categoria'] ?? 'N/A' ?> 
                            (MZN <?= number_format($categorias_mais_vendidas[0]['valor_total'] ?? 0, 0, ',', '.') ?>)
                        </div>
                    </div>
                    <div class="insight-item warning">
                        <i class="fas fa-exclamation-triangle"></i>
                        <div>
                            <strong>Média diária:</strong> 
                            MZN <?= number_format($estatisticas['media_diaria'] ?? 0, 0, ',', '.') ?>
                        </div>
                    </div>
                </div>
            </div>

            <div class="insight-card">
                <h4><i class="fas fa-bullseye"></i> Metas e Objetivos</h4>
                <div class="goals-list">
                    <div class="goal-item">
                        <div class="goal-info">
                            <span class="goal-label">Faturamento Mensal</span>
                            <span class="goal-value">MZN <?= number_format($estatisticas['total_valor'] ?? 0, 0, ',', '.') ?></span>
                        </div>
                        <div class="goal-progress">
                            <div class="progress-bar">
                                <div class="progress-fill" style="width: <?= min(100, ($estatisticas['total_valor'] / 50000) * 100) ?>%"></div>
                            </div>
                            <span class="goal-target">Meta: MZN 50.000</span>
                        </div>
                    </div>
                    <div class="goal-item">
                        <div class="goal-info">
                            <span class="goal-label">Ticket Médio</span>
                            <span class="goal-value">MZN <?= number_format($estatisticas['media_venda'] ?? 0, 2, ',', '.') ?></span>
                        </div>
                        <div class="goal-progress">
                            <div class="progress-bar">
                                <div class="progress-fill" style="width: <?= min(100, ($estatisticas['media_venda'] / 150) * 100) ?>%"></div>
                            </div>
                            <span class="goal-target">Meta: MZN 150,00</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Exportação -->
        <div class="export-panel">
            <h3><i class="fas fa-download"></i> Exportar Relatório</h3>
            <div class="export-options">
                <button class="btn-export pdf" onclick="exportToPDF()">
                    <i class="fas fa-file-pdf"></i>
                    <span>PDF</span>
                </button>
                <button class="btn-export excel" onclick="exportToExcel()">
                    <i class="fas fa-file-excel"></i>
                    <span>Excel</span>
                </button>
                <button class="btn-export csv" onclick="exportToCSV()">
                    <i class="fas fa-file-csv"></i>
                    <span>CSV</span>
                </button>
                <button class="btn-export print" onclick="printReport()">
                    <i class="fas fa-print"></i>
                    <span>Imprimir</span>
                </button>
            </div>
        </div>
    </div>

    <!-- Modal de Exportação -->
    <div id="exportModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Exportar Relatório</h3>
                <button class="close-modal">&times;</button>
            </div>
            <div class="modal-body">
                <div id="exportContent"></div>
            </div>
        </div>
    </div>

    <script src="js/relatorios.js"></script>
</body>
</html>