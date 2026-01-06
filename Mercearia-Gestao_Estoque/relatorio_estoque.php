<?php
session_start();
require 'db.php';

// Verificar autenticação
if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit();
}

// Filtros
$filtro_categoria = isset($_GET['categoria']) ? intval($_GET['categoria']) : 0;
$filtro_status = isset($_GET['status']) ? $_GET['status'] : '';
$filtro_fornecedor = isset($_GET['fornecedor']) ? intval($_GET['fornecedor']) : 0;
$data_relatorio = date('d/m/Y H:i');

// Consulta produtos com filtros
$where = "WHERE p.ativo = TRUE";
$params = [];

if ($filtro_categoria > 0) {
    $where .= " AND p.categoria_id = ?";
    $params[] = $filtro_categoria;
}

if ($filtro_fornecedor > 0) {
    $where .= " AND p.fornecedor_id = ?";
    $params[] = $filtro_fornecedor;
}

switch ($filtro_status) {
    case 'baixo':
        $where .= " AND p.quantidade_estoque <= p.estoque_minimo AND p.estoque_minimo > 0";
        break;
    case 'critico':
        $where .= " AND p.quantidade_estoque = 0";
        break;
    case 'excesso':
        $where .= " AND p.quantidade_estoque > p.estoque_maximo AND p.estoque_maximo > 0";
        break;
    case 'normal':
        $where .= " AND p.quantidade_estoque > p.estoque_minimo AND (p.estoque_maximo = 0 OR p.quantidade_estoque <= p.estoque_maximo)";
        break;
}

// Construir query
$query = "SELECT 
    p.id,
    p.nome,
    p.codigo_barras,
    p.codigo_interno,
    c.nome as categoria_nome,
    f.nome as fornecedor_nome,
    p.tipo_quantidade,
    p.quantidade_estoque,
    p.estoque_minimo,
    p.estoque_maximo,
    p.preco_compra,
    p.preco_venda,
    p.localizacao,
    p.data_ultima_movimentacao,
    (p.quantidade_estoque * p.preco_compra) as valor_estoque,
    (p.quantidade_estoque * p.preco_venda) as valor_venda,
    ((p.preco_venda - p.preco_compra) / p.preco_compra * 100) as margem_percentual
FROM produtos p
LEFT JOIN categorias c ON p.categoria_id = c.id
LEFT JOIN fornecedores f ON p.fornecedor_id = f.id
$where
ORDER BY p.nome";

$stmt = $mysqli->prepare($query);

if (!empty($params)) {
    $types = str_repeat('i', count($params));
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$produtos = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Estatísticas
$total_produtos = count($produtos);
$total_estoque = array_sum(array_column($produtos, 'quantidade_estoque'));
$valor_total_estoque = array_sum(array_column($produtos, 'valor_estoque'));
$valor_total_venda = array_sum(array_column($produtos, 'valor_venda'));

// Produtos com estoque baixo
$produtos_baixo = array_filter($produtos, function($p) {
    return $p['quantidade_estoque'] <= $p['estoque_minimo'] && $p['estoque_minimo'] > 0;
});

// Produtos sem estoque
$produtos_sem_estoque = array_filter($produtos, function($p) {
    return $p['quantidade_estoque'] == 0;
});

// Obter categorias e fornecedores para filtros
$categorias = $mysqli->query("SELECT id, nome FROM categorias WHERE ativo = 1 ORDER BY nome")->fetch_all(MYSQLI_ASSOC);
$fornecedores = $mysqli->query("SELECT id, nome FROM fornecedores WHERE ativo = 1 ORDER BY nome")->fetch_all(MYSQLI_ASSOC);

// Exportação
if (isset($_GET['export'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=relatorio_estoque_' . date('Y-m-d') . '.csv');
    
    $output = fopen('php://output', 'w');
    fputcsv($output, [
        'ID', 'Nome', 'Código Barras', 'Categoria', 'Fornecedor', 
        'Estoque', 'Mínimo', 'Máximo', 'Preço Compra', 'Preço Venda',
        'Valor Estoque', 'Valor Venda', 'Margem %', 'Localização', 'Última Mov.'
    ], ';');
    
    foreach ($produtos as $produto) {
        fputcsv($output, [
            $produto['id'],
            $produto['nome'],
            $produto['codigo_barras'],
            $produto['categoria_nome'],
            $produto['fornecedor_nome'],
            $produto['quantidade_estoque'] . ' ' . $produto['tipo_quantidade'],
            $produto['estoque_minimo'],
            $produto['estoque_maximo'],
            number_format($produto['preco_compra'], 2, ',', '.'),
            number_format($produto['preco_venda'], 2, ',', '.'),
            number_format($produto['valor_estoque'], 2, ',', '.'),
            number_format($produto['valor_venda'], 2, ',', '.'),
            number_format($produto['margem_percentual'], 2, ',', '.'),
            $produto['localizacao'],
            $produto['data_ultima_movimentacao']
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
    <title>Relatório de Estoque</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        body {
            background: #f8f9fa;
            font-family: 'Segoe UI', system-ui, sans-serif;
        }
        .header-relatorio {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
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
        .card-estatistica .card-body {
            padding: 1.5rem;
        }
        .valor-estatistica {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }
        .badge-estoque {
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        .badge-baixo { background: #fef3c7; color: #92400e; }
        .badge-critico { background: #fee2e2; color: #991b1b; }
        .badge-normal { background: #d1fae5; color: #065f46; }
        .badge-excesso { background: #dbeafe; color: #1e40af; }
        .table-relatorio th {
            background: #f8f9fa;
            font-weight: 600;
            color: #495057;
            border-top: none;
        }
        .progress-estoque {
            height: 6px;
            border-radius: 3px;
        }
        .filtros-relatorio {
            background: white;
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
        }
        @media print {
            .no-print { display: none !important; }
            .header-relatorio { background: #fff !important; color: #000 !important; }
            .table-relatorio { font-size: 12px; }
        }
    </style>
</head>
<body>
    <div class="container-fluid py-4">
        <!-- Cabeçalho -->
        <div class="header-relatorio">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h1 class="h3 mb-2">📊 Relatório de Estoque</h1>
                    <p class="mb-0">Análise completa do estoque atual</p>
                    <small>Gerado em: <?= $data_relatorio ?></small>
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
                    <label class="form-label">Categoria</label>
                    <select class="form-select" name="categoria">
                        <option value="">Todas categorias</option>
                        <?php foreach ($categorias as $cat): ?>
                            <option value="<?= $cat['id'] ?>" <?= $filtro_categoria == $cat['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($cat['nome']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Status Estoque</label>
                    <select class="form-select" name="status">
                        <option value="">Todos status</option>
                        <option value="baixo" <?= $filtro_status == 'baixo' ? 'selected' : '' ?>>Estoque Baixo</option>
                        <option value="critico" <?= $filtro_status == 'critico' ? 'selected' : '' ?>>Sem Estoque</option>
                        <option value="excesso" <?= $filtro_status == 'excesso' ? 'selected' : '' ?>>Estoque Excesso</option>
                        <option value="normal" <?= $filtro_status == 'normal' ? 'selected' : '' ?>>Estoque Normal</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Fornecedor</label>
                    <select class="form-select" name="fornecedor">
                        <option value="">Todos fornecedores</option>
                        <?php foreach ($fornecedores as $forn): ?>
                            <option value="<?= $forn['id'] ?>" <?= $filtro_fornecedor == $forn['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($forn['nome']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-filter"></i> Aplicar Filtros
                    </button>
                </div>
            </form>
        </div>

        <!-- Estatísticas -->
        <div class="row mb-4">
            <div class="col-md-3 mb-3">
                <div class="card card-estatistica">
                    <div class="card-body text-center">
                        <div class="valor-estatistica text-primary"><?= number_format($total_produtos) ?></div>
                        <div class="text-muted">Produtos no Estoque</div>
                        <small class="text-muted"><?= count($produtos_baixo) ?> com estoque baixo</small>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card card-estatistica">
                    <div class="card-body text-center">
                        <div class="valor-estatistica text-success"><?= number_format($total_estoque, 0, ',', '.') ?></div>
                        <div class="text-muted">Total de Itens</div>
                        <small class="text-muted"><?= count($produtos_sem_estoque) ?> sem estoque</small>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card card-estatistica">
                    <div class="card-body text-center">
                        <div class="valor-estatistica text-warning">MZN <?= number_format($valor_total_estoque, 2, ',', '.') ?></div>
                        <div class="text-muted">Valor Total em Estoque</div>
                        <small class="text-muted">Custo de aquisição</small>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card card-estatistica">
                    <div class="card-body text-center">
                        <div class="valor-estatistica text-danger">MZN <?= number_format($valor_total_venda, 2, ',', '.') ?></div>
                        <div class="text-muted">Valor Potencial de Venda</div>
                        <small class="text-muted">Se tudo for vendido</small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tabela de Produtos -->
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h5 class="card-title mb-0">
                        <i class="bi bi-table"></i> Produtos em Estoque (<?= $total_produtos ?>)
                    </h5>
                    <div class="text-muted">
                        <?php if ($filtro_status): ?>
                            <span class="badge bg-primary">Filtro: <?= $filtro_status ?></span>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover table-relatorio">
                        <thead>
                            <tr>
                                <th width="50">ID</th>
                                <th>Produto</th>
                                <th width="120">Categoria</th>
                                <th width="150">Estoque</th>
                                <th width="100">Preço Compra</th>
                                <th width="100">Preço Venda</th>
                                <th width="80">Margem</th>
                                <th width="100">Valor Estoque</th>
                                <th width="120">Status</th>
                                <th width="100">Localização</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($produtos as $produto): 
                                $status = '';
                                $badge_class = '';
                                $progress = 0;
                                
                                if ($produto['quantidade_estoque'] == 0) {
                                    $status = 'Crítico';
                                    $badge_class = 'badge-critico';
                                } elseif ($produto['estoque_minimo'] > 0 && $produto['quantidade_estoque'] <= $produto['estoque_minimo']) {
                                    $status = 'Baixo';
                                    $badge_class = 'badge-baixo';
                                    $progress = $produto['estoque_minimo'] > 0 ? ($produto['quantidade_estoque'] / $produto['estoque_minimo']) * 100 : 0;
                                } elseif ($produto['estoque_maximo'] > 0 && $produto['quantidade_estoque'] > $produto['estoque_maximo']) {
                                    $status = 'Excesso';
                                    $badge_class = 'badge-excesso';
                                } else {
                                    $status = 'Normal';
                                    $badge_class = 'badge-normal';
                                }
                            ?>
                            <tr>
                                <td class="fw-bold">#<?= $produto['id'] ?></td>
                                <td>
                                    <div class="fw-bold"><?= htmlspecialchars($produto['nome']) ?></div>
                                    <small class="text-muted"><?= $produto['codigo_barras'] ?></small>
                                </td>
                                <td><?= htmlspecialchars($produto['categoria_nome']) ?></td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="me-2">
                                            <strong><?= number_format($produto['quantidade_estoque'], 2, ',', '.') ?></strong>
                                            <small class="text-muted"><?= $produto['tipo_quantidade'] ?></small>
                                        </div>
                                        <?php if ($produto['estoque_minimo'] > 0): ?>
                                            <div class="flex-grow-1">
                                                <div class="progress progress-estoque">
                                                    <div class="progress-bar <?= $progress <= 50 ? 'bg-danger' : ($progress <= 75 ? 'bg-warning' : 'bg-success') ?>" 
                                                         style="width: <?= min(100, $progress) ?>%">
                                                    </div>
                                                </div>
                                                <small class="text-muted">Mín: <?= $produto['estoque_minimo'] ?></small>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td>MZN <?= number_format($produto['preco_compra'], 2, ',', '.') ?></td>
                                <td>MZN <?= number_format($produto['preco_venda'], 2, ',', '.') ?></td>
                                <td class="fw-bold <?= $produto['margem_percentual'] >= 30 ? 'text-success' : ($produto['margem_percentual'] >= 15 ? 'text-warning' : 'text-danger') ?>">
                                    <?= number_format($produto['margem_percentual'], 1) ?>%
                                </td>
                                <td>MZN <?= number_format($produto['valor_estoque'], 2, ',', '.') ?></td>
                                <td>
                                    <span class="badge-estoque <?= $badge_class ?>">
                                        <?= $status ?>
                                    </span>
                                </td>
                                <td>
                                    <small class="text-muted"><?= $produto['localizacao'] ?: 'N/D' ?></small>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            
                            <?php if (empty($produtos)): ?>
                            <tr>
                                <td colspan="10" class="text-center text-muted py-4">
                                    <i class="bi bi-inbox display-4"></i>
                                    <p class="mt-3">Nenhum produto encontrado com os filtros aplicados</p>
                                </td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Rodapé da Tabela -->
                <div class="mt-4 pt-3 border-top">
                    <div class="row">
                        <div class="col-md-6">
                            <small class="text-muted">
                                <i class="bi bi-info-circle"></i> 
                                Total de produtos: <?= $total_produtos ?> | 
                                Valor total em estoque: MZN <?= number_format($valor_total_estoque, 2, ',', '.') ?>
                            </small>
                        </div>
                        <div class="col-md-6 text-end">
                            <small class="text-muted">
                                Gerado em <?= $data_relatorio ?> | 
                                Filtros aplicados: 
                                <?= $filtro_categoria ? 'Categoria ' : '' ?>
                                <?= $filtro_status ? 'Status: ' . $filtro_status . ' ' : '' ?>
                                <?= $filtro_fornecedor ? 'Fornecedor ' : '' ?>
                            </small>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Alertas -->
        <?php if (!empty($produtos_baixo) || !empty($produtos_sem_estoque)): ?>
        <div class="row mt-4">
            <?php if (!empty($produtos_baixo)): ?>
            <div class="col-md-6">
                <div class="card border-warning">
                    <div class="card-header bg-warning text-white">
                        <i class="bi bi-exclamation-triangle"></i> Produtos com Estoque Baixo
                    </div>
                    <div class="card-body">
                        <div class="list-group list-group-flush">
                            <?php foreach (array_slice($produtos_baixo, 0, 5) as $produto): ?>
                                <div class="list-group-item">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <strong><?= htmlspecialchars($produto['nome']) ?></strong>
                                            <br>
                                            <small class="text-muted">
                                                Estoque: <?= $produto['quantidade_estoque'] ?> | 
                                                Mínimo: <?= $produto['estoque_minimo'] ?>
                                            </small>
                                        </div>
                                        <span class="badge bg-warning">Repor</span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <?php if (count($produtos_baixo) > 5): ?>
                            <div class="text-center mt-2">
                                <small class="text-muted">
                                    +<?= count($produtos_baixo) - 5 ?> produtos com estoque baixo
                                </small>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <?php if (!empty($produtos_sem_estoque)): ?>
            <div class="col-md-6">
                <div class="card border-danger">
                    <div class="card-header bg-danger text-white">
                        <i class="bi bi-exclamation-octagon"></i> Produtos sem Estoque
                    </div>
                    <div class="card-body">
                        <div class="list-group list-group-flush">
                            <?php foreach (array_slice($produtos_sem_estoque, 0, 5) as $produto): ?>
                                <div class="list-group-item">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <strong><?= htmlspecialchars($produto['nome']) ?></strong>
                                            <br>
                                            <small class="text-muted">
                                                Última movimentação: <?= $produto['data_ultima_movimentacao'] ?>
                                            </small>
                                        </div>
                                        <span class="badge bg-danger">Crítico</span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <?php if (count($produtos_sem_estoque) > 5): ?>
                            <div class="text-center mt-2">
                                <small class="text-muted">
                                    +<?= count($produtos_sem_estoque) - 5 ?> produtos sem estoque
                                </small>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <!-- Botões de Ação -->
        <div class="mt-4 text-center no-print">
            <a href="produtos.php" class="btn btn-secondary">
                <i class="bi bi-arrow-left"></i> Voltar para Produtos
            </a>
            <a href="relatorio_movimentacoes.php" class="btn btn-outline-primary ms-2">
                <i class="bi bi-arrow-left-right"></i> Relatório de Movimentações
            </a>
            <a href="relatorio_financeiro.php" class="btn btn-outline-success ms-2">
                <i class="bi bi-graph-up"></i> Relatório Financeiro
            </a>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Auto-print se solicitado
        <?php if (isset($_GET['print'])): ?>
        window.onload = function() {
            window.print();
        };
        <?php endif; ?>
    </script>
</body>
</html>