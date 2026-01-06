<?php
session_start();
require 'db.php';

// Verificar autenticação
if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit();
}

// Filtros
$data_inicio = isset($_GET['data_inicio']) ? $_GET['data_inicio'] : date('Y-m-01');
$data_fim = isset($_GET['data_fim']) ? $_GET['data_fim'] : date('Y-m-d');
$tipo_movimento = isset($_GET['tipo_movimento']) ? $_GET['tipo_movimento'] : '';
$produto_id = isset($_GET['produto_id']) ? intval($_GET['produto_id']) : 0;
$usuario_id = isset($_GET['usuario_id']) ? intval($_GET['usuario_id']) : 0;

// Validar datas
if ($data_inicio > $data_fim) {
    $data_inicio = $data_fim;
}

$data_relatorio = date('d/m/Y H:i');

// Consulta movimentações com filtros
$where = "WHERE DATE(h.data_movimento) BETWEEN ? AND ?";
$params = [$data_inicio, $data_fim];

if ($tipo_movimento) {
    $where .= " AND h.tipo_movimento = ?";
    $params[] = $tipo_movimento;
}

if ($produto_id > 0) {
    $where .= " AND h.produto_id = ?";
    $params[] = $produto_id;
}

if ($usuario_id > 0) {
    $where .= " AND h.usuario_id = ?";
    $params[] = $usuario_id;
}

// Query principal
$query = "SELECT 
    h.id,
    h.data_movimento,
    h.tipo_movimento,
    h.quantidade,
    h.estoque_anterior,
    h.estoque_atual,
    h.motivo,
    p.nome as produto_nome,
    p.codigo_barras,
    p.tipo_quantidade,
    u.nome as usuario_nome,
    c.nome as categoria_nome,
    ABS(h.quantidade * p.preco_compra) as valor_movimentacao,
    ABS(h.quantidade * p.preco_venda) as valor_potencial
FROM historico_estoque h
JOIN produtos p ON h.produto_id = p.id
LEFT JOIN categorias c ON p.categoria_id = c.id
LEFT JOIN usuarios u ON h.usuario_id = u.id
$where
ORDER BY h.data_movimento DESC";

$stmt = $mysqli->prepare($query);

if (!empty($params)) {
    $types = str_repeat('s', count($params));
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$movimentacoes = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Estatísticas
$total_movimentacoes = count($movimentacoes);
$total_entradas = 0;
$total_saidas = 0;
$valor_total_entradas = 0;
$valor_total_saidas = 0;

foreach ($movimentacoes as $mov) {
    if ($mov['tipo_movimento'] == 'entrada') {
        $total_entradas += $mov['quantidade'];
        $valor_total_entradas += $mov['valor_movimentacao'];
    } else {
        $total_saidas += $mov['quantidade'];
        $valor_total_saidas += $mov['valor_movimentacao'];
    }
}

// Movimentações por dia (para gráfico)
$query_diario = "SELECT 
    DATE(data_movimento) as data,
    SUM(CASE WHEN tipo_movimento = 'entrada' THEN quantidade ELSE 0 END) as entradas,
    SUM(CASE WHEN tipo_movimento = 'saida' THEN quantidade ELSE 0 END) as saidas,
    COUNT(*) as total_movimentacoes
FROM historico_estoque 
WHERE DATE(data_movimento) BETWEEN ? AND ?
GROUP BY DATE(data_movimento)
ORDER BY data";

$stmt_diario = $mysqli->prepare($query_diario);
$stmt_diario->bind_param("ss", $data_inicio, $data_fim);
$stmt_diario->execute();
$movimentacoes_diarias = $stmt_diario->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt_diario->close();

// Top produtos movimentados
$query_top = "SELECT 
    p.nome,
    SUM(CASE WHEN h.tipo_movimento = 'entrada' THEN h.quantidade ELSE 0 END) as total_entrada,
    SUM(CASE WHEN h.tipo_movimento = 'saida' THEN h.quantidade ELSE 0 END) as total_saida,
    COUNT(*) as movimentacoes
FROM historico_estoque h
JOIN produtos p ON h.produto_id = p.id
WHERE DATE(h.data_movimento) BETWEEN ? AND ?
GROUP BY p.id, p.nome
ORDER BY movimentacoes DESC
LIMIT 10";

$stmt_top = $mysqli->prepare($query_top);
$stmt_top->bind_param("ss", $data_inicio, $data_fim);
$stmt_top->execute();
$top_produtos = $stmt_top->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt_top->close();

// Obter dados para filtros
$produtos = $mysqli->query("SELECT id, nome FROM produtos WHERE ativo = TRUE ORDER BY nome LIMIT 100")->fetch_all(MYSQLI_ASSOC);
$usuarios = $mysqli->query("SELECT id, nome FROM usuarios WHERE ativo = TRUE ORDER BY nome")->fetch_all(MYSQLI_ASSOC);

// Exportação CSV
if (isset($_GET['export'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=relatorio_movimentacoes_' . date('Y-m-d') . '.csv');
    
    $output = fopen('php://output', 'w');
    fputcsv($output, [
        'Data/Hora', 'Tipo', 'Produto', 'Categoria', 'Quantidade', 
        'Estoque Anterior', 'Estoque Atual', 'Valor Movimentação', 
        'Valor Potencial', 'Motivo', 'Usuário'
    ], ';');
    
    foreach ($movimentacoes as $mov) {
        fputcsv($output, [
            $mov['data_movimento'],
            $mov['tipo_movimento'] == 'entrada' ? 'Entrada' : 'Saída',
            $mov['produto_nome'],
            $mov['categoria_nome'],
            $mov['quantidade'] . ' ' . $mov['tipo_quantidade'],
            $mov['estoque_anterior'],
            $mov['estoque_atual'],
            'MZN ' . number_format($mov['valor_movimentacao'], 2, ',', '.'),
            'MZN ' . number_format($mov['valor_potencial'], 2, ',', '.'),
            $mov['motivo'],
            $mov['usuario_nome']
        ], ';');
    }
    
    fclose($output);
    exit;
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Relatório de Movimentações</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body {
            background: #f8f9fa;
            font-family: 'Segoe UI', system-ui, sans-serif;
        }
        .header-relatorio {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
            padding: 2rem;
            border-radius: 10px;
            margin-bottom: 2rem;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .card-estatistica {
            border: none;
            border-radius: 10px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
            transition: transform 0.2s;
            height: 100%;
        }
        .card-estatistica:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
        .valor-estatistica {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }
        .badge-entrada { background: #d1fae5; color: #065f46; }
        .badge-saida { background: #fee2e2; color: #991b1b; }
        .filtros-relatorio {
            background: white;
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
        }
        .timeline-movimentacao {
            position: relative;
            padding-left: 30px;
        }
        .timeline-movimentacao::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            bottom: 0;
            width: 2px;
            background: #e5e7eb;
        }
        .timeline-item {
            position: relative;
            margin-bottom: 1.5rem;
            padding-left: 20px;
        }
        .timeline-item::before {
            content: '';
            position: absolute;
            left: -9px;
            top: 5px;
            width: 16px;
            height: 16px;
            border-radius: 50%;
            border: 3px solid white;
        }
        .timeline-entrada::before { background: #10b981; box-shadow: 0 0 0 2px #10b981; }
        .timeline-saida::before { background: #ef4444; box-shadow: 0 0 0 2px #ef4444; }
        .chart-container {
            position: relative;
            height: 300px;
            width: 100%;
        }
        @media print {
            .no-print { display: none !important; }
            .header-relatorio { background: #fff !important; color: #000 !important; }
        }
    </style>
</head>
<body>
    <div class="container-fluid py-4">
        <!-- Cabeçalho -->
        <div class="header-relatorio">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h1 class="h3 mb-2">📈 Relatório de Movimentações</h1>
                    <p class="mb-0">Histórico de entradas e saídas do estoque</p>
                    <small>Período: <?= date('d/m/Y', strtotime($data_inicio)) ?> a <?= date('d/m/Y', strtotime($data_fim)) ?></small>
                </div>
                <div class="col-md-4 text-end">
                    <button class="btn btn-light me-2 no-print" onclick="window.print()">
                        <i class="bi bi-printer"></i> Imprimir
                    </button>
                    <a href="?export=csv<?= $_SERVER['QUERY_STRING'] ? '&' . $_SERVER['QUERY_STRING'] : '' ?>" 
                       class="btn btn-success">
                        <i class="bi bi-download"></i> Exportar CSV
                    </a>
                </div>
            </div>
        </div>

        <!-- Filtros -->
        <div class="filtros-relatorio no-print">
            <h5 class="mb-3"><i class="bi bi-funnel"></i> Filtros do Relatório</h5>
            <form method="GET" class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">Data Início</label>
                    <input type="date" class="form-control" name="data_inicio" value="<?= $data_inicio ?>" max="<?= date('Y-m-d') ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Data Fim</label>
                    <input type="date" class="form-control" name="data_fim" value="<?= $data_fim ?>" max="<?= date('Y-m-d') ?>">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Tipo</label>
                    <select class="form-select" name="tipo_movimento">
                        <option value="">Todos tipos</option>
                        <option value="entrada" <?= $tipo_movimento == 'entrada' ? 'selected' : '' ?>>Entradas</option>
                        <option value="saida" <?= $tipo_movimento == 'saida' ? 'selected' : '' ?>>Saídas</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Produto</label>
                    <select class="form-select" name="produto_id">
                        <option value="">Todos produtos</option>
                        <?php foreach ($produtos as $prod): ?>
                            <option value="<?= $prod['id'] ?>" <?= $produto_id == $prod['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($prod['nome']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-filter"></i> Filtrar
                    </button>
                </div>
            </form>
        </div>

        <!-- Estatísticas -->
        <div class="row mb-4">
            <div class="col-md-3 mb-3">
                <div class="card card-estatistica">
                    <div class="card-body text-center">
                        <div class="valor-estatistica text-primary"><?= number_format($total_movimentacoes) ?></div>
                        <div class="text-muted">Total Movimentações</div>
                        <small class="text-muted"><?= count($movimentacoes_diarias) ?> dias</small>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card card-estatistica border-success">
                    <div class="card-body text-center">
                        <div class="valor-estatistica text-success"><?= number_format($total_entradas, 0, ',', '.') ?></div>
                        <div class="text-muted">Entradas</div>
                        <small class="text-muted">Valor: MZN <?= number_format($valor_total_entradas, 2, ',', '.') ?></small>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card card-estatistica border-danger">
                    <div class="card-body text-center">
                        <div class="valor-estatistica text-danger"><?= number_format($total_saidas, 0, ',', '.') ?></div>
                        <div class="text-muted">Saídas</div>
                        <small class="text-muted">Valor: MZN <?= number_format($valor_total_saidas, 2, ',', '.') ?></small>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card card-estatistica">
                    <div class="card-body text-center">
                        <div class="valor-estatistica text-warning">
                            <?= number_format($total_entradas - $total_saidas, 0, ',', '.') ?>
                        </div>
                        <div class="text-muted">Saldo Líquido</div>
                        <small class="text-muted">
                            <?= ($total_entradas - $total_saidas) >= 0 ? 'Positivo' : 'Negativo' ?>
                        </small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Gráfico e Timeline -->
        <div class="row mb-4">
            <div class="col-md-8">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <h5 class="card-title mb-3">
                            <i class="bi bi-graph-up"></i> Movimentações por Dia
                        </h5>
                        <div class="chart-container">
                            <canvas id="movimentacoesChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <h5 class="card-title mb-3">
                            <i class="bi bi-trophy"></i> Top 10 Produtos Movimentados
                        </h5>
                        <div class="list-group list-group-flush">
                            <?php foreach ($top_produtos as $index => $prod): ?>
                                <div class="list-group-item border-0 px-0 py-2">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div class="d-flex align-items-center">
                                            <span class="badge bg-primary me-2">#<?= $index + 1 ?></span>
                                            <div>
                                                <div class="fw-bold small"><?= htmlspecialchars($prod['nome']) ?></div>
                                                <small class="text-muted">
                                                    Ent: <?= $prod['total_entrada'] ?> | 
                                                    Sai: <?= $prod['total_saida'] ?>
                                                </small>
                                            </div>
                                        </div>
                                        <span class="badge bg-secondary"><?= $prod['movimentacoes'] ?></span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tabela de Movimentações -->
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h5 class="card-title mb-0">
                        <i class="bi bi-list"></i> Histórico de Movimentações (<?= $total_movimentacoes ?>)
                    </h5>
                    <div class="text-muted">
                        <span class="badge bg-success">Entradas: <?= $total_entradas ?></span>
                        <span class="badge bg-danger ms-2">Saídas: <?= $total_saidas ?></span>
                    </div>
                </div>

                <?php if (!empty($movimentacoes)): ?>
                <div class="timeline-movimentacao">
                    <?php foreach ($movimentacoes as $mov): ?>
                    <div class="timeline-item <?= $mov['tipo_movimento'] == 'entrada' ? 'timeline-entrada' : 'timeline-saida' ?>">
                        <div class="card mb-3 border-<?= $mov['tipo_movimento'] == 'entrada' ? 'success' : 'danger' ?>">
                            <div class="card-body p-3">
                                <div class="row align-items-center">
                                    <div class="col-md-2">
                                        <small class="text-muted"><?= date('d/m H:i', strtotime($mov['data_movimento'])) ?></small>
                                        <div>
                                            <span class="badge <?= $mov['tipo_movimento'] == 'entrada' ? 'badge-entrada' : 'badge-saida' ?>">
                                                <?= $mov['tipo_movimento'] == 'entrada' ? 'Entrada' : 'Saída' ?>
                                            </span>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <strong><?= htmlspecialchars($mov['produto_nome']) ?></strong>
                                        <div class="small text-muted">
                                            <?= $mov['categoria_nome'] ?> | <?= $mov['codigo_barras'] ?>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="d-flex align-items-center">
                                            <span class="<?= $mov['tipo_movimento'] == 'entrada' ? 'text-success' : 'text-danger' ?> fw-bold">
                                                <?= $mov['tipo_movimento'] == 'entrada' ? '+' : '-' ?>
                                                <?= number_format($mov['quantidade'], 2, ',', '.') ?>
                                                <?= $mov['tipo_quantidade'] ?>
                                            </span>
                                            <small class="text-muted ms-2">
                                                (<?= $mov['estoque_anterior'] ?> → <?= $mov['estoque_atual'] ?>)
                                            </small>
                                        </div>
                                        <small class="text-muted"><?= $mov['motivo'] ?></small>
                                    </div>
                                    <div class="col-md-2">
                                        <small class="text-muted">Valor:</small>
                                        <div class="fw-bold">
                                            MZN <?= number_format($mov['valor_movimentacao'], 2, ',', '.') ?>
                                        </div>
                                    </div>
                                    <div class="col-md-1 text-end">
                                        <small class="text-muted"><?= $mov['usuario_nome'] ?: 'Sistema' ?></small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                <div class="text-center text-muted py-5">
                    <i class="bi bi-inbox display-4"></i>
                    <p class="mt-3">Nenhuma movimentação encontrada no período selecionado</p>
                </div>
                <?php endif; ?>

                <!-- Resumo -->
                <div class="mt-4 pt-3 border-top">
                    <div class="row">
                        <div class="col-md-6">
                            <small class="text-muted">
                                <i class="bi bi-info-circle"></i> 
                                Período: <?= date('d/m/Y', strtotime($data_inicio)) ?> a <?= date('d/m/Y', strtotime($data_fim)) ?> | 
                                Valor total entradas: MZN <?= number_format($valor_total_entradas, 2, ',', '.') ?>
                            </small>
                        </div>
                        <div class="col-md-6 text-end">
                            <small class="text-muted">
                                Gerado em <?= $data_relatorio ?>
                            </small>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Botões de Ação -->
        <div class="mt-4 text-center no-print">
            <a href="produtos.php" class="btn btn-secondary">
                <i class="bi bi-arrow-left"></i> Voltar para Produtos
            </a>
            <a href="relatorio_estoque.php" class="btn btn-outline-primary ms-2">
                <i class="bi bi-box"></i> Relatório de Estoque
            </a>
            <a href="relatorio_financeiro.php" class="btn btn-outline-success ms-2">
                <i class="bi bi-graph-up"></i> Relatório Financeiro
            </a>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Gráfico de movimentações
        const ctx = document.getElementById('movimentacoesChart').getContext('2d');
        const movimentacoesChart = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: [<?php 
                    foreach ($movimentacoes_diarias as $mov) {
                        echo '"' . date('d/m', strtotime($mov['data'])) . '",';
                    }
                ?>],
                datasets: [{
                    label: 'Entradas',
                    data: [<?php foreach ($movimentacoes_diarias as $mov) echo $mov['entradas'] . ','; ?>],
                    backgroundColor: '#10b981',
                    borderColor: '#059669',
                    borderWidth: 1
                }, {
                    label: 'Saídas',
                    data: [<?php foreach ($movimentacoes_diarias as $mov) echo $mov['saidas'] . ','; ?>],
                    backgroundColor: '#ef4444',
                    borderColor: '#dc2626',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        title: {
                            display: true,
                            text: 'Quantidade'
                        }
                    },
                    x: {
                        title: {
                            display: true,
                            text: 'Data'
                        }
                    }
                }
            }
        });

        // Auto-print
        <?php if (isset($_GET['print'])): ?>
        window.onload = function() {
            window.print();
        };
        <?php endif; ?>
    </script>
</body>
</html>