<?php
session_start();
include 'db.php';

if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit();
}

$cliente_id = $_GET['id'] ?? null;

if (!$cliente_id) {
    header("Location: clientes.php");
    exit();
}

// Buscar dados do cliente
$query = "SELECT * FROM clientes WHERE id = ? AND ativo = TRUE";
$stmt = $mysqli->prepare($query);
$stmt->bind_param("i", $cliente_id);
$stmt->execute();
$result = $stmt->get_result();
$cliente = $result->fetch_assoc();

if (!$cliente) {
    $_SESSION['erro'] = "Cliente não encontrado.";
    header("Location: clientes.php");
    exit();
}

// Buscar estatísticas avançadas
$query = "SELECT 
            COUNT(*) as total_compras,
            SUM(total) as valor_total,
            AVG(total) as ticket_medio,
            MIN(data_venda) as primeira_compra,
            MAX(data_venda) as ultima_compra,
            COUNT(DISTINCT DATE(data_venda)) as dias_com_compra
          FROM vendas 
          WHERE cliente_id = ? AND status = 'concluida'";

$stmt = $mysqli->prepare($query);
$stmt->bind_param("i", $cliente_id);
$stmt->execute();
$estatisticas = $stmt->get_result()->fetch_assoc();

// Buscar evolução mensal
$query = "SELECT 
            YEAR(data_venda) as ano,
            MONTH(data_venda) as mes,
            COUNT(*) as total_vendas,
            SUM(total) as valor_total
          FROM vendas 
          WHERE cliente_id = ? AND status = 'concluida'
          GROUP BY YEAR(data_venda), MONTH(data_venda)
          ORDER BY ano DESC, mes DESC
          LIMIT 12";

$stmt = $mysqli->prepare($query);
$stmt->bind_param("i", $cliente_id);
$stmt->execute();
$evolucao_mensal = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Buscar categorias mais compradas
$query = "SELECT 
            c.nome as categoria,
            SUM(vd.quantidade) as total_itens,
            SUM(vd.quantidade * vd.preco_unitario) as valor_total
          FROM venda_detalhes vd
          JOIN produtos p ON vd.produto_id = p.id
          JOIN categorias c ON p.categoria_id = c.id
          JOIN vendas v ON vd.venda_id = v.id
          WHERE v.cliente_id = ?
          GROUP BY c.id
          ORDER BY valor_total DESC
          LIMIT 8";

$stmt = $mysqli->prepare($query);
$stmt->bind_param("i", $cliente_id);
$stmt->execute();
$categorias = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Calcular segmentação
$segmento = 'Não Definido';
$valor_cliente = 'Baixo';

if ($estatisticas['valor_total'] > 0) {
    // Segmentação por valor
    if ($estatisticas['valor_total'] > 10000) {
        $valor_cliente = 'Alto';
    } elseif ($estatisticas['valor_total'] > 5000) {
        $valor_cliente = 'Médio';
    }
    
    // Segmentação por frequência
    if ($estatisticas['total_compras'] > 0) {
        $dias_atividade = (strtotime($estatisticas['ultima_compra']) - strtotime($estatisticas['primeira_compra'])) / (60 * 60 * 24);
        $frequencia = $dias_atividade > 0 ? $estatisticas['total_compras'] / $dias_atividade * 30 : 0;
        
        if ($frequencia > 4) {
            $segmento = 'Muito Frequente';
        } elseif ($frequencia > 2) {
            $segmento = 'Frequente';
        } elseif ($frequencia > 0.5) {
            $segmento = 'Moderado';
        } else {
            $segmento = 'Ocasional';
        }
    }
}

// Calcular potencial de crescimento
$potencial_crescimento = 'Moderado';
if ($estatisticas['ticket_medio'] > 0) {
    if ($estatisticas['ticket_medio'] < 100) {
        $potencial_crescimento = 'Alto';
    } elseif ($estatisticas['ticket_medio'] < 500) {
        $potencial_crescimento = 'Moderado';
    } else {
        $potencial_crescimento = 'Estável';
    }
}
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Análise do Cliente - Sistema de Caixa</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="stylesheet" href="css/cadastrar_cliente.css">
    <style>
        .metrics-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .metric-card {
            background: white;
            padding: 1.5rem;
            border-radius: var(--border-radius-lg);
            box-shadow: var(--shadow-md);
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .metric-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--primary-color);
        }

        .metric-value {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--primary-color);
            margin-bottom: 0.5rem;
            line-height: 1;
        }

        .metric-label {
            color: var(--text-secondary);
            font-size: 0.9rem;
            font-weight: 600;
        }

        .metric-trend {
            font-size: 0.8rem;
            margin-top: 0.5rem;
        }

        .trend-up { color: var(--success-color); }
        .trend-down { color: var(--danger-color); }
        .trend-neutral { color: var(--text-light); }

        .chart-container {
            background: white;
            border-radius: var(--border-radius-lg);
            box-shadow: var(--shadow-md);
            padding: 1.5rem;
            margin-bottom: 1.5rem;
        }

        .chart-header {
            display: flex;
            justify-content: between;
            align-items: center;
            margin-bottom: 1.5rem;
        }

        .chart-header h3 {
            color: var(--text-primary);
            font-size: 1.1rem;
            margin: 0;
        }

        .chart-actions {
            display: flex;
            gap: 0.5rem;
        }

        .chart-wrapper {
            position: relative;
            height: 300px;
        }

        .segmentation-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
        }

        .segment-card {
            background: var(--bg-secondary);
            padding: 1.5rem;
            border-radius: var(--border-radius);
            text-align: center;
        }

        .segment-value {
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }

        .segment-label {
            color: var(--text-secondary);
            font-size: 0.9rem;
        }

        .segment-high { color: var(--success-color); }
        .segment-medium { color: var(--warning-color); }
        .segment-low { color: var(--danger-color); }

        .insights-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1.5rem;
        }

        .insight-card {
            background: white;
            border-radius: var(--border-radius-lg);
            box-shadow: var(--shadow-md);
            overflow: hidden;
        }

        .insight-header {
            padding: 1rem 1.5rem;
            background: var(--bg-secondary);
            border-bottom: 1px solid var(--border-light);
        }

        .insight-header h4 {
            margin: 0;
            font-size: 1rem;
            color: var(--text-primary);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .insight-body {
            padding: 1.5rem;
        }

        .recommendation-list {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .recommendation-item {
            padding: 0.75rem 0;
            border-bottom: 1px solid var(--border-light);
            display: flex;
            align-items: flex-start;
            gap: 0.75rem;
        }

        .recommendation-item:last-child {
            border-bottom: none;
        }

        .recommendation-icon {
            width: 24px;
            height: 24px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.8rem;
            flex-shrink: 0;
            margin-top: 0.1rem;
        }

        .icon-success { background: var(--success-color); color: white; }
        .icon-warning { background: var(--warning-color); color: white; }
        .icon-info { background: var(--info-color); color: white; }

        .recommendation-content {
            flex: 1;
        }

        .recommendation-content strong {
            display: block;
            margin-bottom: 0.25rem;
            color: var(--text-primary);
        }

        .recommendation-content span {
            color: var(--text-secondary);
            font-size: 0.8rem;
            line-height: 1.4;
        }

        .empty-state {
            text-align: center;
            padding: 3rem;
            color: var(--text-light);
        }

        .empty-state i {
            font-size: 3rem;
            margin-bottom: 1rem;
            color: var(--border-light);
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="page-header">
            <div class="header-content">
                <h1><i class="fas fa-chart-line"></i> Análise do Cliente</h1>
                <p class="page-subtitle">Análise detalhada do comportamento e potencial de <?= htmlspecialchars($cliente['nome']) ?></p>
            </div>
            <div class="header-actions">
                <a href="clientes.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Voltar aos Clientes
                </a>
                <a href="editar_cliente.php?id=<?= $cliente_id ?>" class="btn btn-outline">
                    <i class="fas fa-edit"></i> Editar Cliente
                </a>
                <a href="historico_cliente.php?id=<?= $cliente_id ?>" class="btn btn-outline">
                    <i class="fas fa-history"></i> Histórico
                </a>
            </div>
        </div>

        <!-- Métricas Principais -->
        <div class="metrics-grid">
            <div class="metric-card">
                <div class="metric-value"><?= $estatisticas['total_compras'] ?? 0 ?></div>
                <div class="metric-label">Total de Compras</div>
                <div class="metric-trend trend-neutral">
                    <i class="fas fa-minus"></i> Sem comparação anterior
                </div>
            </div>
            <div class="metric-card">
                <div class="metric-value">MZN <?= number_format($estatisticas['valor_total'] ?? 0, 0, ',', '.') ?></div>
                <div class="metric-label">Valor Total Gasto</div>
                <div class="metric-trend trend-neutral">
                    <i class="fas fa-minus"></i> Valor acumulado
                </div>
            </div>
            <div class="metric-card">
                <div class="metric-value">MZN <?= number_format($estatisticas['ticket_medio'] ?? 0, 2, ',', '.') ?></div>
                <div class="metric-label">Ticket Médio</div>
                <div class="metric-trend trend-neutral">
                    <i class="fas fa-chart-line"></i> Por compra
                </div>
            </div>
            <div class="metric-card">
                <div class="metric-value">
                    <?= $estatisticas['ultima_compra'] ? date('d/m/Y', strtotime($estatisticas['ultima_compra'])) : '-' ?>
                </div>
                <div class="metric-label">Última Compra</div>
                <div class="metric-trend trend-neutral">
                    <?php if ($estatisticas['ultima_compra']): ?>
                        <?php
                        $dias_ultima_compra = floor((time() - strtotime($estatisticas['ultima_compra'])) / (60 * 60 * 24));
                        echo $dias_ultima_compra . ' dias atrás';
                        ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="content-grid">
            <!-- Gráficos e Análises -->
            <div class="form-section">
                <!-- Evolução Mensal -->
                <div class="chart-container">
                    <div class="chart-header">
                        <h3><i class="fas fa-chart-bar"></i> Evolução Mensal de Compras</h3>
                        <div class="chart-actions">
                            <button class="btn btn-outline" style="padding: 0.25rem 0.5rem; font-size: 0.8rem;" onclick="exportChart('evolucaoChart')">
                                <i class="fas fa-download"></i> Exportar
                            </button>
                        </div>
                    </div>
                    <div class="chart-wrapper">
                        <canvas id="evolucaoChart"></canvas>
                    </div>
                </div>

                <!-- Categorias Preferidas -->
                <div class="chart-container">
                    <div class="chart-header">
                        <h3><i class="fas fa-tags"></i> Categorias Mais Compradas</h3>
                    </div>
                    <div class="chart-wrapper">
                        <canvas id="categoriasChart"></canvas>
                    </div>
                </div>

                <!-- Segmentação do Cliente -->
                <div class="chart-container">
                    <div class="chart-header">
                        <h3><i class="fas fa-user-tag"></i> Segmentação do Cliente</h3>
                    </div>
                    <div class="segmentation-grid">
                        <div class="segment-card">
                            <div class="segment-value segment-<?= strtolower($valor_cliente) ?>"><?= $valor_cliente ?></div>
                            <div class="segment-label">Valor do Cliente</div>
                        </div>
                        <div class="segment-card">
                            <div class="segment-value"><?= $segmento ?></div>
                            <div class="segment-label">Frequência</div>
                        </div>
                        <div class="segment-card">
                            <div class="segment-value segment-<?= strtolower(explode(' ', $potencial_crescimento)[0]) ?>"><?= $potencial_crescimento ?></div>
                            <div class="segment-label">Potencial de Crescimento</div>
                        </div>
                        <div class="segment-card">
                            <div class="segment-value">
                                <?= $estatisticas['dias_com_compra'] ?? 0 ?>
                            </div>
                            <div class="segment-label">Dias com Compra</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Sidebar com Insights -->
            <div class="sidebar-section">
                <!-- Perfil do Cliente -->
                <div class="preview-card">
                    <div class="preview-header">
                        <h4><i class="fas fa-user-chart"></i> Perfil do Cliente</h4>
                    </div>
                    <div class="preview-body">
                        <div class="client-preview">
                            <div class="preview-avatar">
                                <i class="fas fa-user"></i>
                            </div>
                            <div class="preview-info">
                                <h5><?= htmlspecialchars($cliente['nome']) ?></h5>
                                <div class="preview-document">
                                    <?= $cliente['tipo'] == 'juridica' ? 'CNPJ' : 'CPF' ?>: <?= $cliente['cpf_cnpj'] ?: '-' ?>
                                </div>
                                <div class="preview-contact">
                                    <div class="contact-item">
                                        <i class="fas fa-envelope"></i>
                                        <span><?= $cliente['email'] ?: 'E-mail não informado' ?></span>
                                    </div>
                                    <div class="contact-item">
                                        <i class="fas fa-phone"></i>
                                        <span><?= $cliente['celular'] ?: $cliente['telefone'] ?: 'Telefone não informado' ?></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Recomendações -->
                <div class="insight-card">
                    <div class="insight-header">
                        <h4><i class="fas fa-lightbulb"></i> Recomendações</h4>
                    </div>
                    <div class="insight-body">
                        <ul class="recommendation-list">
                            <?php if ($estatisticas['total_compras'] == 0): ?>
                            <li class="recommendation-item">
                                <div class="recommendation-icon icon-info">
                                    <i class="fas fa-bullhorn"></i>
                                </div>
                                <div class="recommendation-content">
                                    <strong>Oferta de Boas-Vindas</strong>
                                    <span>Envie uma oferta especial para incentivar a primeira compra</span>
                                </div>
                            </li>
                            <?php else: ?>
                                <?php if ($valor_cliente == 'Alto'): ?>
                                <li class="recommendation-item">
                                    <div class="recommendation-icon icon-success">
                                        <i class="fas fa-crown"></i>
                                    </div>
                                    <div class="recommendation-content">
                                        <strong>Programa de Fidelidade</strong>
                                        <span>Ofereça benefícios exclusivos para clientes de alto valor</span>
                                    </div>
                                </li>
                                <?php endif; ?>

                                <?php if ($segmento == 'Ocasional' && $estatisticas['ultima_compra']): ?>
                                    <?php
                                    $dias_inatividade = floor((time() - strtotime($estatisticas['ultima_compra'])) / (60 * 60 * 24));
                                    if ($dias_inatividade > 60):
                                    ?>
                                    <li class="recommendation-item">
                                        <div class="recommendation-icon icon-warning">
                                            <i class="fas fa-clock"></i>
                                        </div>
                                        <div class="recommendation-content">
                                            <strong>Campanha de Reengajamento</strong>
                                            <span>Cliente inativo há <?= $dias_inatividade ?> dias. Envie uma oferta especial</span>
                                        </div>
                                    </li>
                                    <?php endif; ?>
                                <?php endif; ?>

                                <?php if ($potencial_crescimento == 'Alto'): ?>
                                <li class="recommendation-item">
                                    <div class="recommendation-icon icon-info">
                                        <i class="fas fa-rocket"></i>
                                    </div>
                                    <div class="recommendation-content">
                                        <strong>Upsell Estratégico</strong>
                                        <span>Cliente tem alto potencial para compras de maior valor</span>
                                    </div>
                                </li>
                                <?php endif; ?>

                                <?php if (!empty($categorias)): ?>
                                <li class="recommendation-item">
                                    <div class="recommendation-icon icon-success">
                                        <i class="fas fa-tags"></i>
                                    </div>
                                    <div class="recommendation-content">
                                        <strong>Ofertas Personalizadas</strong>
                                        <span>Ofereça produtos das categorias preferidas do cliente</span>
                                    </div>
                                </li>
                                <?php endif; ?>
                            <?php endif; ?>
                        </ul>
                    </div>
                </div>

                <!-- Estatísticas Rápidas -->
                <div class="stats-card">
                    <div class="stats-header">
                        <h4><i class="fas fa-chart-pie"></i> Estatísticas</h4>
                    </div>
                    <div class="stats-body">
                        <div class="stat-item">
                            <div class="stat-icon primary">
                                <i class="fas fa-calendar-day"></i>
                            </div>
                            <div class="stat-content">
                                <div class="stat-value"><?= $estatisticas['dias_com_compra'] ?? 0 ?></div>
                                <div class="stat-label">Dias com Compra</div>
                            </div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-icon success">
                                <i class="fas fa-shopping-basket"></i>
                            </div>
                            <div class="stat-content">
                                <div class="stat-value"><?= number_format($estatisticas['total_compras'] > 0 && $estatisticas['dias_com_compra'] > 0 ? $estatisticas['total_compras'] / $estatisticas['dias_com_compra'] : 0, 1) ?></div>
                                <div class="stat-label">Compras por Dia</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            initCharts();
        });

        function initCharts() {
            // Dados para os gráficos (em produção, viriam do PHP via JSON)
            const evolucaoData = {
                labels: <?= json_encode(array_map(function($item) {
                    return date('M/Y', strtotime($item['ano'] . '-' . $item['mes'] . '-01'));
                }, array_reverse($evolucao_mensal))) ?>,
                valores: <?= json_encode(array_map(function($item) {
                    return $item['valor_total'];
                }, array_reverse($evolucao_mensal))) ?>,
                vendas: <?= json_encode(array_map(function($item) {
                    return $item['total_vendas'];
                }, array_reverse($evolucao_mensal))) ?>
            };

            const categoriasData = {
                labels: <?= json_encode(array_map(function($item) {
                    return $item['categoria'];
                }, $categorias)) ?>,
                valores: <?= json_encode(array_map(function($item) {
                    return $item['valor_total'];
                }, $categorias)) ?>,
                quantidades: <?= json_encode(array_map(function($item) {
                    return $item['total_itens'];
                }, $categorias)) ?>
            };

            // Gráfico de Evolução
            const evolucaoCtx = document.getElementById('evolucaoChart').getContext('2d');
            new Chart(evolucaoCtx, {
                type: 'line',
                data: {
                    labels: evolucaoData.labels,
                    datasets: [
                        {
                            label: 'Valor (MZN)',
                            data: evolucaoData.valores,
                            borderColor: '#1a73e8',
                            backgroundColor: 'rgba(26, 115, 232, 0.1)',
                            yAxisID: 'y',
                            fill: true,
                            tension: 0.4
                        },
                        {
                            label: 'Número de Vendas',
                            data: evolucaoData.vendas,
                            borderColor: '#34a853',
                            backgroundColor: 'rgba(52, 168, 83, 0.1)',
                            yAxisID: 'y1',
                            fill: true,
                            tension: 0.4
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: {
                        mode: 'index',
                        intersect: false,
                    },
                    scales: {
                        y: {
                            type: 'linear',
                            display: true,
                            position: 'left',
                            title: {
                                display: true,
                                text: 'Valor (MZN)'
                            }
                        },
                        y1: {
                            type: 'linear',
                            display: true,
                            position: 'right',
                            title: {
                                display: true,
                                text: 'Número de Vendas'
                            },
                            grid: {
                                drawOnChartArea: false,
                            },
                        }
                    }
                }
            });

            // Gráfico de Categorias
            const categoriasCtx = document.getElementById('categoriasChart').getContext('2d');
            new Chart(categoriasCtx, {
                type: 'doughnut',
                data: {
                    labels: categoriasData.labels,
                    datasets: [{
                        data: categoriasData.valores,
                        backgroundColor: [
                            '#1a73e8', '#34a853', '#f9ab00', '#ea4335',
                            '#9334e8', '#00bcd4', '#ff9800', '#4caf50'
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
                                boxWidth: 12,
                                padding: 20
                            }
                        }
                    }
                }
            });
        }

        function exportChart(chartId) {
            const chartCanvas = document.getElementById(chartId);
            const link = document.createElement('a');
            link.download = 'grafico-cliente-<?= $cliente_id ?>.png';
            link.href = chartCanvas.toDataURL();
            link.click();
        }
    </script>

    <style>
        .segment-high { color: var(--success-color); }
        .segment-medium { color: var(--warning-color); }
        .segment-low { color: var(--danger-color); }
        .segment-alto { color: var(--success-color); }
        .segment-estavel { color: var(--warning-color); }
        .segment-moderado { color: var(--info-color); }
    </style>
</body>
</html>