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
$categoria_id = isset($_GET['categoria_id']) ? intval($_GET['categoria_id']) : 0;
$fornecedor_id = isset($_GET['fornecedor_id']) ? intval($_GET['fornecedor_id']) : 0;

// Validar datas
if ($data_inicio > $data_fim) {
    $data_inicio = $data_fim;
}

$data_relatorio = date('d/m/Y H:i');

// Consulta dados financeiros
$where_produtos = "WHERE p.ativo = TRUE";
$where_movimentacoes = "WHERE DATE(h.data_movimento) BETWEEN ? AND ?";

$params_produtos = [];
$params_mov = [$data_inicio, $data_fim];

if ($categoria_id > 0) {
    $where_produtos .= " AND p.categoria_id = ?";
    $where_movimentacoes .= " AND p.categoria_id = ?";
    $params_produtos[] = $categoria_id;
    $params_mov[] = $categoria_id;
}

if ($fornecedor_id > 0) {
    $where_produtos .= " AND p.fornecedor_id = ?";
    $where_movimentacoes .= " AND p.fornecedor_id = ?";
    $params_produtos[] = $fornecedor_id;
    $params_mov[] = $fornecedor_id;
}

// Estatísticas gerais
$query_geral = "SELECT 
    COUNT(*) as total_produtos,
    SUM(p.quantidade_estoque) as total_estoque,
    SUM(p.quantidade_estoque * p.preco_compra) as valor_total_estoque,
    SUM(p.quantidade_estoque * p.preco_venda) as valor_total_venda,
    AVG(p.preco_venda) as preco_medio_venda,
    AVG((p.preco_venda - p.preco_compra) / p.preco_compra * 100) as margem_media,
    SUM(CASE WHEN p.quantidade_estoque <= p.estoque_minimo AND p.estoque_minimo > 0 THEN 1 ELSE 0 END) as produtos_baixo_estoque,
    SUM(CASE WHEN p.quantidade_estoque = 0 THEN 1 ELSE 0 END) as produtos_sem_estoque
FROM produtos p
$where_produtos";

$stmt_geral = $mysqli->prepare($query_geral);
if (!empty($params_produtos)) {
    $types = str_repeat('i', count($params_produtos));
    $stmt_geral->bind_param($types, ...$params_produtos);
}
$stmt_geral->execute();
$estatisticas = $stmt_geral->get_result()->fetch_assoc();
$stmt_geral->close();

// Movimentações financeiras
$query_mov_financeiro = "SELECT 
    h.tipo_movimento,
    SUM(h.quantidade) as quantidade_total,
    SUM(h.quantidade * p.preco_compra) as valor_custo,
    SUM(h.quantidade * p.preco_venda) as valor_venda,
    COUNT(*) as total_movimentacoes
FROM historico_estoque h
JOIN produtos p ON h.produto_id = p.id
$where_movimentacoes
GROUP BY h.tipo_movimento";

$stmt_mov = $mysqli->prepare($query_mov_financeiro);
$types_mov = str_repeat('s', count($params_mov));
$stmt_mov->bind_param($types_mov, ...$params_mov);
$stmt_mov->execute();
$movimentacoes_financeiras = $stmt_mov->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt_mov->close();

// Extrair valores
$entradas_valor = 0;
$saidas_valor = 0;
foreach ($movimentacoes_financeiras as $mov) {
    if ($mov['tipo_movimento'] == 'entrada') {
        $entradas_valor = $mov['valor_custo'];
    } else {
        $saidas_valor = $mov['valor_venda'];
    }
}

// Produtos por categoria
$query_categorias = "SELECT 
    c.nome,
    COUNT(p.id) as total_produtos,
    SUM(p.quantidade_estoque) as total_estoque,
    SUM(p.quantidade_estoque * p.preco_compra) as valor_estoque,
    SUM(p.quantidade_estoque * p.preco_venda) as valor_venda,
    AVG((p.preco_venda - p.preco_compra) / p.preco_compra * 100) as margem_media
FROM produtos p
JOIN categorias c ON p.categoria_id = c.id
$where_produtos
GROUP BY c.id, c.nome
ORDER BY valor_venda DESC";

$stmt_cat = $mysqli->prepare($query_categorias);
if (!empty($params_produtos)) {
    $types = str_repeat('i', count($params_produtos));
    $stmt_cat->bind_param($types, ...$params_produtos);
}
$stmt_cat->execute();
$categorias_data = $stmt_cat->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt_cat->close();

// Produtos mais rentáveis
$query_rentaveis = "SELECT 
    p.nome,
    p.codigo_barras,
    c.nome as categoria_nome,
    p.quantidade_estoque,
    p.preco_compra,
    p.preco_venda,
    (p.preco_venda - p.preco_compra) as lucro_unitario,
    ((p.preco_venda - p.preco_compra) / p.preco_compra * 100) as margem_percentual,
    (p.quantidade_estoque * (p.preco_venda - p.preco_compra)) as lucro_total_potencial
FROM produtos p
JOIN categorias c ON p.categoria_id = c.id
$where_produtos
ORDER BY lucro_total_potencial DESC
LIMIT 10";

$stmt_rent = $mysqli->prepare($query_rentaveis);
if (!empty($params_produtos)) {
    $types = str_repeat('i', count($params_produtos));
    $stmt_rent->bind_param($types, ...$params_produtos);
}
$stmt_rent->execute();
$produtos_rentaveis = $stmt_rent->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt_rent->close();

// Produtos menos rentáveis
$query_menos_rentaveis = "SELECT 
    p.nome,
    p.codigo_barras,
    c.nome as categoria_nome,
    p.quantidade_estoque,
    p.preco_compra,
    p.preco_venda,
    (p.preco_venda - p.preco_compra) as lucro_unitario,
    ((p.preco_venda - p.preco_compra) / p.preco_compra * 100) as margem_percentual
FROM produtos p
JOIN categorias c ON p.categoria_id = c.id
$where_produtos AND p.preco_compra > 0
ORDER BY margem_percentual ASC
LIMIT 10";

$stmt_menos = $mysqli->prepare($query_menos_rentaveis);
if (!empty($params_produtos)) {
    $types = str_repeat('i', count($params_produtos));
    $stmt_menos->bind_param($types, ...$params_produtos);
}
$stmt_menos->execute();
$produtos_menos_rentaveis = $stmt_menos->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt_menos->close();

// Obter dados para filtros
$categorias = $mysqli->query("SELECT id, nome FROM categorias WHERE ativo = 1 ORDER BY nome")->fetch_all(MYSQLI_ASSOC);
$fornecedores = $mysqli->query("SELECT id, nome FROM fornecedores WHERE ativo = 1 ORDER BY nome")->fetch_all(MYSQLI_ASSOC);

// Exportação
if (isset($_GET['export'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=relatorio_financeiro_' . date('Y-m-d') . '.csv');
    
    $output = fopen('php://output', 'w');
    
    // Cabeçalho
    fputcsv($output, ['RELATÓRIO FINANCEIRO - ' . date('d/m/Y')], ';');
    fputcsv($output, ['Período:', date('d/m/Y', strtotime($data_inicio)) . ' a ' . date('d/m/Y', strtotime($data_fim))], ';');
    fputcsv($output, [], ';');
    
    // Estatísticas
    fputcsv($output, ['ESTATÍSTICAS GERAIS'], ';');
    fputcsv($output, [
        'Total Produtos', 'Total Estoque', 'Valor Total Estoque', 
        'Valor Total Venda', 'Preço Médio Venda', 'Margem Média',
        'Produtos Estoque Baixo', 'Produtos Sem Estoque'
    ], ';');
    
    fputcsv($output, [
        $estatisticas['total_produtos'],
        $estatisticas['total_estoque'],
        number_format($estatisticas['valor_total_estoque'], 2, ',', '.'),
        number_format($estatisticas['valor_total_venda'], 2, ',', '.'),
        number_format($estatisticas['preco_medio_venda'], 2, ',', '.'),
        number_format($estatisticas['margem_media'], 2, ',', '.') . '%',
        $estatisticas['produtos_baixo_estoque'],
        $estatisticas['produtos_sem_estoque']
    ], ';');
    
    fputcsv($output, [], ';');
    
    // Categorias
    fputcsv($output, ['DISTRIBUIÇÃO POR CATEGORIA'], ';');
    fputcsv($output, ['Categoria', 'Produtos', 'Estoque', 'Valor Estoque', 'Valor Venda', 'Margem Média'], ';');
    
    foreach ($categorias_data as $cat) {
        fputcsv($output, [
            $cat['nome'],
            $cat['total_produtos'],
            $cat['total_estoque'],
            number_format($cat['valor_estoque'], 2, ',', '.'),
            number_format($cat['valor_venda'], 2, ',', '.'),
            number_format($cat['margem_media'], 2, ',', '.') . '%'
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
    <title>Relatório Financeiro</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body {
            background: #f8f9fa;
            font-family: 'Segoe UI', system-ui, sans-serif;
        }
        .header-relatorio {
            background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
            color: white;
            padding: 2rem;
            border-radius: 10px;
            margin-bottom: 2rem;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .card-financeiro {
            border: none;
            border-radius: 10px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
            transition: transform 0.2s;
            height: 100%;
        }
        .card-financeiro:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
        .valor-financeiro {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }
        .text-lucro { color: #10b981; }
        .text-prejuizo { color: #ef4444; }
        .text-investimento { color: #3b82f6; }
        .badge-margem {
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        .badge-alta { background: #d1fae5; color: #065f46; }
        .badge-media { background: #fef3c7; color: #92400e; }
        .badge-baixa { background: #fee2e2; color: #991b1b; }
        .filtros-relatorio {
            background: white;
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
        }
        .chart-container {
            position: relative;
            height: 300px;
            width: 100%;
        }
        .progress-margem {
            height: 8px;
            border-radius: 4px;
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
                    <h1 class="h3 mb-2">💰 Relatório Financeiro</h1>
                    <p class="mb-0">Análise de rentabilidade e desempenho financeiro</p>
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
                    <input type="date" class="form-control" name="data_inicio" value="<?= $data_inicio ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Data Fim</label>
                    <input type="date" class="form-control" name="data_fim" value="<?= $data_fim ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Categoria</label>
                    <select class="form-select" name="categoria_id">
                        <option value="">Todas categorias</option>
                        <?php foreach ($categorias as $cat): ?>
                            <option value="<?= $cat['id'] ?>" <?= $categoria_id == $cat['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($cat['nome']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Fornecedor</label>
                    <select class="form-select" name="fornecedor_id">
                        <option value="">Todos fornecedores</option>
                        <?php foreach ($fornecedores as $forn): ?>
                            <option value="<?= $forn['id'] ?>" <?= $fornecedor_id == $forn['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($forn['nome']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12 text-end">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-filter"></i> Aplicar Filtros
                    </button>
                </div>
            </form>
        </div>

        <!-- KPIs Financeiros -->
        <div class="row mb-4">
            <div class="col-md-3 mb-3">
                <div class="card card-financeiro border-primary">
                    <div class="card-body text-center">
                        <div class="valor-financeiro text-investimento">
                            MZN <?= number_format($estatisticas['valor_total_estoque'] ?? 0, 2, ',', '.') ?>
                        </div>
                        <div class="text-muted">Valor Investido</div>
                        <small class="text-muted">
                            <?= $estatisticas['total_produtos'] ?? 0 ?> produtos em estoque
                        </small>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card card-financeiro border-success">
                    <div class="card-body text-center">
                        <div class="valor-financeiro text-lucro">
                            MZN <?= number_format($estatisticas['valor_total_venda'] ?? 0, 2, ',', '.') ?>
                        </div>
                        <div class="text-muted">Valor Potencial</div>
                        <small class="text-muted">
                            Se todos forem vendidos
                        </small>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card card-financeiro border-warning">
                    <div class="card-body text-center">
                        <div class="valor-financeiro text-warning">
                            <?= number_format($estatisticas['margem_media'] ?? 0, 1) ?>%
                        </div>
                        <div class="text-muted">Margem Média</div>
                        <small class="text-muted">
                            Baseada nos preços atuais
                        </small>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card card-financeiro border-danger">
                    <div class="card-body text-center">
                        <div class="valor-financeiro <?= ($estatisticas['produtos_sem_estoque'] ?? 0) > 0 ? 'text-prejuizo' : 'text-muted' ?>">
                            <?= ($estatisticas['produtos_sem_estoque'] ?? 0) + ($estatisticas['produtos_baixo_estoque'] ?? 0) ?>
                        </div>
                        <div class="text-muted">Alertas</div>
                        <small class="text-muted">
                            <?= $estatisticas['produtos_sem_estoque'] ?? 0 ?> sem estoque
                        </small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Gráficos -->
        <div class="row mb-4">
            <div class="col-lg-6">
                <div class="card card-financeiro">
                    <div class="card-body">
                        <h5 class="card-title"><i class="bi bi-bar-chart"></i> Distribuição por Categoria</h5>
                        <div class="chart-container">
                            <canvas id="chartCategorias"></canvas>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="card card-financeiro">
                    <div class="card-body">
                        <h5 class="card-title"><i class="bi bi-pie-chart"></i> Margens por Categoria</h5>
                        <div class="chart-container">
                            <canvas id="chartMargens"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tabela de Categorias -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card card-financeiro">
                    <div class="card-body">
                        <h5 class="card-title"><i class="bi bi-table"></i> Desempenho por Categoria</h5>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Categoria</th>
                                        <th>Produtos</th>
                                        <th>Estoque</th>
                                        <th>Valor Investido</th>
                                        <th>Valor Potencial</th>
                                        <th>Margem Média</th>
                                        <th>Rentabilidade</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($categorias_data as $cat): 
                                        $margem = $cat['margem_media'] ?? 0;
                                        $badge_class = $margem > 30 ? 'badge-alta' : ($margem > 15 ? 'badge-media' : 'badge-baixa');
                                    ?>
                                    <tr>
                                        <td><strong><?= htmlspecialchars($cat['nome']) ?></strong></td>
                                        <td><?= $cat['total_produtos'] ?></td>
                                        <td><?= number_format($cat['total_estoque'], 0, ',', '.') ?></td>
                                        <td>MZN <?= number_format($cat['valor_estoque'], 2, ',', '.') ?></td>
                                        <td>MZN <?= number_format($cat['valor_venda'], 2, ',', '.') ?></td>
                                        <td>
                                            <span class="badge-margem <?= $badge_class ?>">
                                                <?= number_format($margem, 1) ?>%
                                            </span>
                                            <div class="progress progress-margem mt-1">
                                                <div class="progress-bar" 
                                                     style="width: <?= min(100, $margem) ?>%;
                                                            background-color: <?= $margem > 30 ? '#10b981' : ($margem > 15 ? '#f59e0b' : '#ef4444') ?>;">
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <?php if ($cat['valor_estoque'] > 0): 
                                                $rentabilidade = (($cat['valor_venda'] - $cat['valor_estoque']) / $cat['valor_estoque']) * 100;
                                            ?>
                                                <span class="badge <?= $rentabilidade > 20 ? 'bg-success' : 'bg-warning' ?>">
                                                    <?= number_format($rentabilidade, 1) ?>%
                                                </span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary">N/A</span>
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
        </div>

        <!-- Produtos Mais Rentáveis -->
        <div class="row mb-4">
            <div class="col-lg-6">
                <div class="card card-financeiro">
                    <div class="card-body">
                        <h5 class="card-title"><i class="bi bi-arrow-up-circle"></i> Top 10 Mais Rentáveis</h5>
                        <div class="table-responsive">
                            <table class="table table-sm table-hover">
                                <thead>
                                    <tr>
                                        <th>Produto</th>
                                        <th>Categoria</th>
                                        <th>Margem</th>
                                        <th>Lucro Potencial</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($produtos_rentaveis as $produto): 
                                        $margem = $produto['margem_percentual'] ?? 0;
                                        $badge_class = $margem > 30 ? 'badge-alta' : ($margem > 15 ? 'badge-media' : 'badge-baixa');
                                    ?>
                                    <tr>
                                        <td>
                                            <small class="text-muted"><?= substr($produto['codigo_barras'] ?? '', 0, 8) ?>...</small><br>
                                            <?= htmlspecialchars($produto['nome']) ?>
                                        </td>
                                        <td><?= htmlspecialchars($produto['categoria_nome']) ?></td>
                                        <td>
                                            <span class="badge-margem <?= $badge_class ?>">
                                                <?= number_format($margem, 1) ?>%
                                            </span>
                                        </td>
                                        <td class="text-success fw-bold">
                                            MZN <?= number_format($produto['lucro_total_potencial'], 2, ',', '.') ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="card card-financeiro">
                    <div class="card-body">
                        <h5 class="card-title"><i class="bi bi-arrow-down-circle"></i> Top 10 Menos Rentáveis</h5>
                        <div class="table-responsive">
                            <table class="table table-sm table-hover">
                                <thead>
                                    <tr>
                                        <th>Produto</th>
                                        <th>Categoria</th>
                                        <th>Margem</th>
                                        <th>Lucro/Unidade</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($produtos_menos_rentaveis as $produto): 
                                        $margem = $produto['margem_percentual'] ?? 0;
                                        $badge_class = $margem > 30 ? 'badge-alta' : ($margem > 15 ? 'badge-media' : 'badge-baixa');
                                    ?>
                                    <tr>
                                        <td>
                                            <small class="text-muted"><?= substr($produto['codigo_barras'] ?? '', 0, 8) ?>...</small><br>
                                            <?= htmlspecialchars($produto['nome']) ?>
                                        </td>
                                        <td><?= htmlspecialchars($produto['categoria_nome']) ?></td>
                                        <td>
                                            <span class="badge-margem <?= $badge_class ?>">
                                                <?= number_format($margem, 1) ?>%
                                            </span>
                                        </td>
                                        <td class="text-danger fw-bold">
                                            MZN <?= number_format($produto['lucro_unitario'], 2, ',', '.') ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Resumo de Movimentações -->
        <div class="row">
            <div class="col-12">
                <div class="card card-financeiro">
                    <div class="card-body">
                        <h5 class="card-title"><i class="bi bi-arrow-left-right"></i> Movimentações Financeiras</h5>
                        <div class="row">
                            <div class="col-md-4 text-center">
                                <div class="valor-financeiro text-success">
                                    MZN <?= number_format($entradas_valor, 2, ',', '.') ?>
                                </div>
                                <div class="text-muted">Total em Entradas</div>
                            </div>
                            <div class="col-md-4 text-center">
                                <div class="valor-financeiro text-danger">
                                    MZN <?= number_format($saidas_valor, 2, ',', '.') ?>
                                </div>
                                <div class="text-muted">Total em Saídas</div>
                            </div>
                            <div class="col-md-4 text-center">
                                <div class="valor-financeiro <?= ($saidas_valor - $entradas_valor) > 0 ? 'text-lucro' : 'text-prejuizo' ?>">
                                    MZN <?= number_format($saidas_valor - $entradas_valor, 2, ',', '.') ?>
                                </div>
                                <div class="text-muted">Lucro Bruto</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Rodapé -->
        <div class="text-center mt-4 text-muted no-print">
            <small>Relatório gerado em: <?= $data_relatorio ?></small>
        </div>
    </div>

    <script>
        // Gráfico de distribuição por categoria
        const ctxCategorias = document.getElementById('chartCategorias').getContext('2d');
        const categoriasLabels = <?= json_encode(array_column($categorias_data, 'nome')) ?>;
        const categoriasValores = <?= json_encode(array_column($categorias_data, 'valor_venda')) ?>;

        new Chart(ctxCategorias, {
            type: 'bar',
            data: {
                labels: categoriasLabels,
                datasets: [{
                    label: 'Valor Potencial (MZN)',
                    data: categoriasValores,
                    backgroundColor: [
                        '#6366f1', '#10b981', '#f59e0b', '#ef4444', '#8b5cf6',
                        '#3b82f6', '#ec4899', '#14b8a6', '#f97316', '#84cc16'
                    ],
                    borderWidth: 1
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
                        ticks: {
                            callback: function(value) {
                                return 'MZN ' + value.toLocaleString('pt-MZ');
                            }
                        }
                    }
                }
            }
        });

        // Gráfico de margens
        const ctxMargens = document.getElementById('chartMargens').getContext('2d');
        const margensData = <?= json_encode(array_column($categorias_data, 'margem_media')) ?>;

        new Chart(ctxMargens, {
            type: 'pie',
            data: {
                labels: categoriasLabels,
                datasets: [{
                    data: margensData,
                    backgroundColor: [
                        '#6366f1', '#10b981', '#f59e0b', '#ef4444', '#8b5cf6',
                        '#3b82f6', '#ec4899', '#14b8a6', '#f97316', '#84cc16'
                    ],
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'right'
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return context.label + ': ' + context.parsed.toFixed(1) + '%';
                            }
                        }
                    }
                }
            }
        });
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>