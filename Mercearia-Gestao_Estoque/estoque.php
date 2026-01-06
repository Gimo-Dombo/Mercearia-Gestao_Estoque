<?php
session_start();
include 'db.php';

if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit();
}

// Configuração de timezone
date_default_timezone_set('Africa/Maputo');

// Filtros
$categoria_id = $_GET['categoria_id'] ?? '';
$fornecedor_id = $_GET['fornecedor_id'] ?? '';
$estoque_minimo = $_GET['estoque_minimo'] ?? '';
$search = $_GET['search'] ?? '';

// Construir query com filtros
$where_conditions = ["p.ativo = TRUE"];
$params = [];
$param_types = "";

if ($categoria_id) {
    $where_conditions[] = "p.categoria_id = ?";
    $params[] = $categoria_id;
    $param_types .= "i";
}

if ($fornecedor_id) {
    $where_conditions[] = "p.fornecedor_id = ?";
    $params[] = $fornecedor_id;
    $param_types .= "i";
}

if ($estoque_minimo) {
    $where_conditions[] = "p.estoque_atual <= p.estoque_minimo";
}

if ($search) {
    $where_conditions[] = "(p.nome LIKE ? OR p.codigo_barras LIKE ? OR p.descricao LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $param_types .= "sss";
}

$where_clause = implode(" AND ", $where_conditions);

// Buscar produtos
$query = "SELECT p.*, 
                 c.nome as categoria_nome, 
                 c.cor as categoria_cor,
                 f.nome as fornecedor_nome,
                 (p.estoque_atual * p.preco_custo) as valor_estoque,
                 (p.estoque_atual * p.preco_venda) as valor_venda,
                 CASE 
                    WHEN p.estoque_atual <= 0 THEN 'esgotado'
                    WHEN p.estoque_atual <= p.estoque_minimo THEN 'baixo'
                    ELSE 'normal'
                 END as status_estoque
          FROM produtos p
          LEFT JOIN categorias c ON p.categoria_id = c.id
          LEFT JOIN fornecedores f ON p.fornecedor_id = f.id
          WHERE $where_clause
          ORDER BY p.estoque_atual ASC, p.nome ASC";

$stmt = $mysqli->prepare($query);
if ($params) {
    $stmt->bind_param($param_types, ...$params);
}
$stmt->execute();
$produtos = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Estatísticas do estoque
$query = "SELECT 
            COUNT(*) as total_produtos,
            SUM(p.estoque_atual) as total_itens,
            SUM(p.estoque_atual * p.preco_custo) as valor_total_estoque,
            SUM(p.estoque_atual * p.preco_venda) as valor_total_venda,
            COUNT(CASE WHEN p.estoque_atual <= 0 THEN 1 END) as produtos_esgotados,
            COUNT(CASE WHEN p.estoque_atual <= p.estoque_minimo AND p.estoque_atual > 0 THEN 1 END) as produtos_baixo_estoque,
            AVG(p.estoque_atual) as media_estoque,
            SUM(CASE WHEN p.estoque_atual <= p.estoque_minimo THEN (p.estoque_minimo - p.estoque_atual) ELSE 0 END) as itens_reposicao
          FROM produtos p
          WHERE p.ativo = TRUE";

$estatisticas = $mysqli->query($query)->fetch_assoc();

// Movimentações recentes (últimos 30 dias)
$query = "SELECT 
            p.nome as produto_nome,
            m.tipo_movimentacao,
            m.quantidade,
            m.data_movimentacao,
            m.motivo,
            u.nome as usuario_nome
          FROM movimentacoes_estoque m
          JOIN produtos p ON m.produto_id = p.id
          JOIN usuarios u ON m.usuario_id = u.id
          WHERE m.data_movimentacao >= DATE_SUB(NOW(), INTERVAL 30 DAY)
          ORDER BY m.data_movimentacao DESC
          LIMIT 10";

$movimentacoes_recentes = $mysqli->query($query)->fetch_all(MYSQLI_ASSOC);

// Produtos mais vendidos (últimos 30 dias)
$query = "SELECT 
            p.nome,
            p.codigo_barras,
            SUM(iv.quantidade) as total_vendido,
            SUM(iv.quantidade * iv.preco_unitario) as valor_total,
            p.estoque_atual,
            (SUM(iv.quantidade) / 30) as media_diaria,
            p.estoque_atual / (SUM(iv.quantidade) / 30) as dias_estoque
          FROM itens_venda iv
          JOIN produtos p ON iv.produto_id = p.id
          JOIN vendas v ON iv.venda_id = v.id
          WHERE v.data_venda >= DATE_SUB(NOW(), INTERVAL 30 DAY)
          GROUP BY p.id, p.nome, p.codigo_barras, p.estoque_atual
          ORDER BY total_vendido DESC
          LIMIT 10";

$produtos_mais_vendidos = $mysqli->query($query)->fetch_all(MYSQLI_ASSOC);

// Evolução do estoque (últimos 6 meses)
$query = "SELECT 
            DATE_FORMAT(m.data_movimentacao, '%Y-%m') as mes,
            SUM(CASE WHEN m.tipo_movimentacao = 'entrada' THEN m.quantidade ELSE 0 END) as entradas,
            SUM(CASE WHEN m.tipo_movimentacao = 'saida' THEN m.quantidade ELSE 0 END) as saidas,
            SUM(CASE WHEN m.tipo_movimentacao = 'entrada' THEN m.quantidade ELSE -m.quantidade END) as saldo_mensal
          FROM movimentacoes_estoque m
          WHERE m.data_movimentacao >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
          GROUP BY DATE_FORMAT(m.data_movimentacao, '%Y-%m')
          ORDER BY mes";

$evolucao_estoque = $mysqli->query($query)->fetch_all(MYSQLI_ASSOC);

// Buscar dados para filtros
$categorias = $mysqli->query("SELECT id, nome FROM categorias WHERE ativo = TRUE ORDER BY nome")->fetch_all(MYSQLI_ASSOC);
$fornecedores = $mysqli->query("SELECT id, nome FROM fornecedores WHERE ativo = TRUE ORDER BY nome")->fetch_all(MYSQLI_ASSOC);

// Calcular giro de estoque
$query = "SELECT 
            p.id,
            p.nome,
            p.estoque_atual,
            COALESCE(SUM(iv.quantidade), 0) as vendas_ultimo_mes,
            CASE 
                WHEN p.estoque_atual > 0 THEN COALESCE(SUM(iv.quantidade), 0) / p.estoque_atual
                ELSE 0
            END as giro_estoque
          FROM produtos p
          LEFT JOIN itens_venda iv ON p.id = iv.produto_id
          LEFT JOIN vendas v ON iv.venda_id = v.id AND v.data_venda >= DATE_SUB(NOW(), INTERVAL 30 DAY)
          WHERE p.ativo = TRUE
          GROUP BY p.id, p.nome, p.estoque_atual
          HAVING vendas_ultimo_mes > 0
          ORDER BY giro_estoque DESC
          LIMIT 10";

$giro_estoque = $mysqli->query($query)->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestão de Estoque - Sistema de Caixa</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="stylesheet" href="css/estoque.css">
    <link rel="stylesheet" href="css/estoque1.css">
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="page-header">
            <div class="header-content">
                <h1><i class="fas fa-boxes"></i> Gestão de Estoque</h1>
                <p class="page-subtitle">Controle completo do inventário e movimentações</p>
            </div>
            <div class="header-actions">
                <button class="btn btn-outline" onclick="toggleAdvancedFilters()">
                    <i class="fas fa-filter"></i> Filtros
                </button>
                <a href="cadastrar_produto.php" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Novo Produto
                </a>
                <button class="btn btn-success" onclick="showMovimentacaoModal()">
                    <i class="fas fa-exchange-alt"></i> Movimentação
                </button>
                <button class="btn btn-secondary" onclick="exportarEstoque()">
                    <i class="fas fa-file-export"></i> Exportar
                </button>
            </div>
        </div>

        <!-- Filtros Avançados -->
        <div class="filters-panel" id="filtersPanel">
            <form method="GET" class="advanced-filters">
                <div class="filter-grid">
                    <div class="filter-group">
                        <label>Pesquisar</label>
                        <input type="text" name="search" class="form-control" 
                               value="<?= htmlspecialchars($search) ?>" 
                               placeholder="Nome, código de barras ou descrição...">
                    </div>

                    <div class="filter-group">
                        <label>Categoria</label>
                        <select name="categoria_id" class="form-control">
                            <option value="">Todas as categorias</option>
                            <?php foreach ($categorias as $categoria): ?>
                                <option value="<?= $categoria['id'] ?>" 
                                    <?= $categoria_id == $categoria['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($categoria['nome']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="filter-group">
                        <label>Fornecedor</label>
                        <select name="fornecedor_id" class="form-control">
                            <option value="">Todos os fornecedores</option>
                            <?php foreach ($fornecedores as $fornecedor): ?>
                                <option value="<?= $fornecedor['id'] ?>" 
                                    <?= $fornecedor_id == $fornecedor['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($fornecedor['nome']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="filter-group">
                        <label class="checkbox-label">
                            <input type="checkbox" name="estoque_minimo" value="1" 
                                <?= $estoque_minimo ? 'checked' : '' ?>>
                            <span class="checkmark"></span>
                            Mostrar apenas estoque baixo
                        </label>
                    </div>

                    <div class="filter-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-search"></i> Aplicar Filtros
                        </button>
                        <a href="estoque.php" class="btn btn-secondary">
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
                    <i class="fas fa-box"></i>
                </div>
                <div class="metric-content">
                    <div class="metric-value"><?= $estatisticas['total_produtos'] ?></div>
                    <div class="metric-label">Produtos Cadastrados</div>
                    <div class="metric-trend">
                        <i class="fas fa-chart-line"></i>
                        <?= $estatisticas['total_itens'] ?> itens no total
                    </div>
                </div>
            </div>

            <div class="metric-card success">
                <div class="metric-icon">
                    <i class="fas fa-money-bill-wave"></i>
                </div>
                <div class="metric-content">
                    <div class="metric-value">MZN <?= number_format($estatisticas['valor_total_estoque'], 0, ',', '.') ?></div>
                    <div class="metric-label">Valor em Estoque</div>
                    <div class="metric-trend">
                        <i class="fas fa-tag"></i>
                        Valor de venda: MZN <?= number_format($estatisticas['valor_total_venda'], 0, ',', '.') ?>
                    </div>
                </div>
            </div>

            <div class="metric-card warning">
                <div class="metric-icon">
                    <i class="fas fa-exclamation-triangle"></i>
                </div>
                <div class="metric-content">
                    <div class="metric-value"><?= $estatisticas['produtos_baixo_estoque'] ?></div>
                    <div class="metric-label">Estoque Baixo</div>
                    <div class="metric-trend">
                        <i class="fas fa-shopping-cart"></i>
                        <?= $estatisticas['itens_reposicao'] ?> itens para reposição
                    </div>
                </div>
            </div>

            <div class="metric-card danger">
                <div class="metric-icon">
                    <i class="fas fa-times-circle"></i>
                </div>
                <div class="metric-content">
                    <div class="metric-value"><?= $estatisticas['produtos_esgotados'] ?></div>
                    <div class="metric-label">Produtos Esgotados</div>
                    <div class="metric-trend">
                        <i class="fas fa-box-open"></i>
                        Média: <?= number_format($estatisticas['media_estoque'], 1) ?> itens/produto
                    </div>
                </div>
            </div>
        </div>

        <!-- Gráficos e Análises -->
        <div class="charts-grid">
            <div class="chart-card large">
                <div class="chart-header">
                    <h3><i class="fas fa-chart-line"></i> Evolução do Estoque (Últimos 6 Meses)</h3>
                    <div class="chart-actions">
                        <button class="btn-chart active" data-metric="entradas">Entradas</button>
                        <button class="btn-chart" data-metric="saidas">Saídas</button>
                        <button class="btn-chart" data-metric="saldo">Saldo</button>
                    </div>
                </div>
                <div class="chart-container">
                    <canvas id="evolucaoEstoqueChart"></canvas>
                </div>
            </div>

            <div class="chart-card">
                <div class="chart-header">
                    <h3><i class="fas fa-chart-pie"></i> Distribuição por Categoria</h3>
                </div>
                <div class="chart-container">
                    <canvas id="categoriasChart"></canvas>
                </div>
            </div>

            <div class="chart-card">
                <div class="chart-header">
                    <h3><i class="fas fa-fire"></i> Giro de Estoque</h3>
                </div>
                <div class="chart-container">
                    <canvas id="giroEstoqueChart"></canvas>
                </div>
            </div>

            <div class="chart-card">
                <div class="chart-header">
                    <h3><i class="fas fa-star"></i> Produtos Mais Vendidos</h3>
                </div>
                <div class="chart-container">
                    <canvas id="produtosVendidosChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Alertas e Ações Rápidas -->
        <div class="alerts-grid">
            <?php if ($estatisticas['produtos_esgotados'] > 0): ?>
            <div class="alert-card danger">
                <div class="alert-icon">
                    <i class="fas fa-exclamation-circle"></i>
                </div>
                <div class="alert-content">
                    <h4>Produtos Esgotados</h4>
                    <p><?= $estatisticas['produtos_esgotados'] ?> produtos estão sem estoque</p>
                    <a href="?estoque_minimo=1" class="btn btn-sm btn-outline">Ver Produtos</a>
                </div>
            </div>
            <?php endif; ?>

            <?php if ($estatisticas['produtos_baixo_estoque'] > 0): ?>
            <div class="alert-card warning">
                <div class="alert-icon">
                    <i class="fas fa-exclamation-triangle"></i>
                </div>
                <div class="alert-content">
                    <h4>Estoque Baixo</h4>
                    <p><?= $estatisticas['produtos_baixo_estoque'] ?> produtos abaixo do estoque mínimo</p>
                    <a href="?estoque_minimo=1" class="btn btn-sm btn-outline">Ver Produtos</a>
                </div>
            </div>
            <?php endif; ?>

            <div class="alert-card info">
                <div class="alert-icon">
                    <i class="fas fa-sync-alt"></i>
                </div>
                <div class="alert-content">
                    <h4>Reposição Necessária</h4>
                    <p><?= $estatisticas['itens_reposicao'] ?> itens precisam ser repostos</p>
                    <button class="btn btn-sm btn-outline" onclick="gerarRelatorioReposicao()">Gerar Relatório</button>
                </div>
            </div>

            <div class="alert-card success">
                <div class="alert-icon">
                    <i class="fas fa-chart-bar"></i>
                </div>
                <div class="alert-content">
                    <h4>Análise de Vendas</h4>
                    <p>Monitoramento ativo de produtos mais vendidos</p>
                    <button class="btn btn-sm btn-outline" onclick="analiseVendas()">Ver Análise</button>
                </div>
            </div>
        </div>

        <!-- Lista de Produtos -->
        <div class="products-section">
            <div class="section-header">
                <h3><i class="fas fa-list"></i> Lista de Produtos</h3>
                <span class="badge"><?= count($produtos) ?> produtos</span>
            </div>

            <div class="table-responsive">
                <table class="products-table">
                    <thead>
                        <tr>
                            <th>Produto</th>
                            <th>Categoria</th>
                            <th>Estoque Atual</th>
                            <th>Estoque Mínimo</th>
                            <th>Preço Custo</th>
                            <th>Preço Venda</th>
                            <th>Valor Estoque</th>
                            <th>Status</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($produtos as $produto): ?>
                            <tr class="status-<?= $produto['status_estoque'] ?>">
                                <td>
                                    <div class="product-info">
                                        <div class="product-name"><?= htmlspecialchars($produto['nome']) ?></div>
                                        <?php if ($produto['codigo_barras']): ?>
                                            <div class="product-barcode"><?= $produto['codigo_barras'] ?></div>
                                        <?php endif; ?>
                                        <?php if ($produto['fornecedor_nome']): ?>
                                            <div class="product-supplier">Fornecedor: <?= htmlspecialchars($produto['fornecedor_nome']) ?></div>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td>
                                    <span class="category-badge" style="background-color: <?= $produto['categoria_cor'] ?>20; color: <?= $produto['categoria_cor'] ?>;">
                                        <?= htmlspecialchars($produto['categoria_nome']) ?>
                                    </span>
                                </td>
                                <td class="text-center">
                                    <span class="stock-value"><?= $produto['estoque_atual'] ?></span>
                                </td>
                                <td class="text-center">
                                    <span class="min-stock"><?= $produto['estoque_minimo'] ?></span>
                                </td>
                                <td class="text-right">
                                    MZN <?= number_format($produto['preco_custo'], 2, ',', '.') ?>
                                </td>
                                <td class="text-right">
                                    MZN <?= number_format($produto['preco_venda'], 2, ',', '.') ?>
                                </td>
                                <td class="text-right">
                                    <div class="stock-value-amount">
                                        MZN <?= number_format($produto['valor_estoque'], 2, ',', '.') ?>
                                    </div>
                                </td>
                                <td>
                                    <span class="status-badge <?= $produto['status_estoque'] ?>">
                                        <i class="fas fa-circle"></i>
                                        <?= ucfirst($produto['status_estoque']) ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <button class="btn-action btn-edit" 
                                                onclick="editarProduto(<?= $produto['id'] ?>)"
                                                title="Editar Produto">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button class="btn-action btn-movement" 
                                                onclick="movimentarEstoque(<?= $produto['id'] ?>)"
                                                title="Movimentar Estoque">
                                            <i class="fas fa-exchange-alt"></i>
                                        </button>
                                        <button class="btn-action btn-history" 
                                                onclick="verHistorico(<?= $produto['id'] ?>)"
                                                title="Ver Histórico">
                                            <i class="fas fa-history"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Painel Lateral com Informações Adicionais -->
        <div class="sidebar-panels">
            <!-- Movimentações Recentes -->
            <div class="sidebar-card">
                <div class="card-header">
                    <h4><i class="fas fa-history"></i> Movimentações Recentes</h4>
                </div>
                <div class="card-body">
                    <div class="movements-list">
                        <?php foreach ($movimentacoes_recentes as $movimentacao): ?>
                            <div class="movement-item">
                                <div class="movement-header">
                                    <span class="product-name"><?= htmlspecialchars($movimentacao['produto_nome']) ?></span>
                                    <span class="movement-type <?= $movimentacao['tipo_movimentacao'] ?>">
                                        <?= strtoupper($movimentacao['tipo_movimentacao']) ?>
                                    </span>
                                </div>
                                <div class="movement-details">
                                    <span class="quantity"><?= $movimentacao['quantidade'] ?> unidades</span>
                                    <span class="date"><?= date('d/m H:i', strtotime($movimentacao['data_movimentacao'])) ?></span>
                                </div>
                                <div class="movement-meta">
                                    <span class="user"><?= htmlspecialchars($movimentacao['usuario_nome']) ?></span>
                                    <?php if ($movimentacao['motivo']): ?>
                                        <span class="reason"><?= htmlspecialchars($movimentacao['motivo']) ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Produtos com Maior Giro -->
            <div class="sidebar-card">
                <div class="card-header">
                    <h4><i class="fas fa-tachometer-alt"></i> Maior Giro de Estoque</h4>
                </div>
                <div class="card-body">
                    <div class="rotation-list">
                        <?php foreach ($giro_estoque as $produto): ?>
                            <div class="rotation-item">
                                <div class="rotation-info">
                                    <span class="product-name"><?= htmlspecialchars($produto['nome']) ?></span>
                                    <span class="rotation-value">
                                        <?= number_format($produto['giro_estoque'], 2) ?>x
                                    </span>
                                </div>
                                <div class="rotation-details">
                                    <span>Vendas: <?= $produto['vendas_ultimo_mes'] ?></span>
                                    <span>Estoque: <?= $produto['estoque_atual'] ?></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal de Movimentação -->
    <div id="movimentacaoModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Movimentação de Estoque</h3>
                <button class="close-modal">&times;</button>
            </div>
            <div class="modal-body">
                <form id="movimentacaoForm">
                    <div class="form-grid">
                        <div class="form-group">
                            <label>Tipo de Movimentação</label>
                            <select name="tipo_movimentacao" class="form-control" required>
                                <option value="entrada">Entrada</option>
                                <option value="saida">Saída</option>
                                <option value="ajuste">Ajuste</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Produto</label>
                            <select name="produto_id" class="form-control" required>
                                <option value="">Selecione um produto</option>
                                <?php foreach ($produtos as $produto): ?>
                                    <option value="<?= $produto['id'] ?>">
                                        <?= htmlspecialchars($produto['nome']) ?> 
                                        (Estoque: <?= $produto['estoque_atual'] ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Quantidade</label>
                            <input type="number" name="quantidade" class="form-control" 
                                   min="0.001" step="0.001" required>
                        </div>
                        <div class="form-group">
                            <label>Motivo</label>
                            <input type="text" name="motivo" class="form-control" 
                                   placeholder="Ex: Compra, Venda, Ajuste de inventário...">
                        </div>
                        <div class="form-group">
                            <label>Observações</label>
                            <textarea name="observacoes" class="form-control" rows="3"></textarea>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="fecharModal()">Cancelar</button>
                <button type="button" class="btn btn-primary" onclick="salvarMovimentacao()">Salvar Movimentação</button>
            </div>
        </div>
    </div>

    <script src="js/estoque.js"></script>
    <script>
        // Inicializar gráficos
        document.addEventListener('DOMContentLoaded', function() {
            inicializarGraficosEstoque();
        });

        function inicializarGraficosEstoque() {
            // Gráfico de Evolução do Estoque
            const ctxEvolucao = document.getElementById('evolucaoEstoqueChart').getContext('2d');
            new Chart(ctxEvolucao, {
                type: 'line',
                data: {
                    labels: <?= json_encode(array_column($evolucao_estoque, 'mes')) ?>,
                    datasets: [{
                        label: 'Entradas',
                        data: <?= json_encode(array_column($evolucao_estoque, 'entradas')) ?>,
                        borderColor: '#34a853',
                        backgroundColor: 'rgba(52, 168, 83, 0.1)',
                        borderWidth: 3,
                        fill: true,
                        tension: 0.4
                    }, {
                        label: 'Saídas',
                        data: <?= json_encode(array_column($evolucao_estoque, 'saidas')) ?>,
                        borderColor: '#ea4335',
                        backgroundColor: 'rgba(234, 67, 53, 0.1)',
                        borderWidth: 3,
                        fill: true,
                        tension: 0.4,
                        hidden: true
                    }, {
                        label: 'Saldo Mensal',
                        data: <?= json_encode(array_column($evolucao_estoque, 'saldo_mensal')) ?>,
                        borderColor: '#1a73e8',
                        backgroundColor: 'rgba(26, 115, 232, 0.1)',
                        borderWidth: 3,
                        fill: true,
                        tension: 0.4,
                        hidden: true
                    }]
                },
                options: {
                    responsive: true,
                    interaction: {
                        mode: 'index',
                        intersect: false,
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                callback: function(value) {
                                    return value.toLocaleString('pt-PT') + ' un';
                                }
                            }
                        }
                    }
                }
            });

            // Outros gráficos serão implementados no estoque.js
        }
    </script>
</body>
</html>