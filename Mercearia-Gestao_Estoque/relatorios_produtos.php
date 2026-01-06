<?php
session_start();
require 'db.php';
require 'auth.php';

// Verificar se o usuário é administrador
if ($_SESSION['nivel_acesso'] !== 'admin') {
    header("Location: acesso_negado.php");
    exit();
}

// Filtros
$data_inicio = isset($_GET['data_inicio']) ? $mysqli->real_escape_string($_GET['data_inicio']) : date('Y-m-01');
$data_fim = isset($_GET['data_fim']) ? $mysqli->real_escape_string($_GET['data_fim']) : date('Y-m-t');
$categoria_id = isset($_GET['categoria_id']) ? (int)$_GET['categoria_id'] : '';
$tipo_relatorio = isset($_GET['tipo_relatorio']) ? $mysqli->real_escape_string($_GET['tipo_relatorio']) : 'vendas';

// Estatísticas Gerais
$stats = [
    'total_produtos' => $mysqli->query("SELECT COUNT(*) FROM produtos WHERE ativo = 1")->fetch_row()[0],
    'total_categorias' => $mysqli->query("SELECT COUNT(*) FROM categorias WHERE ativo = 1")->fetch_row()[0],
    'produtos_estoque_baixo' => $mysqli->query("SELECT COUNT(*) FROM produtos WHERE quantidade_estoque <= estoque_minimo AND ativo = 1")->fetch_row()[0],
    'produtos_sem_estoque' => $mysqli->query("SELECT COUNT(*) FROM produtos WHERE quantidade_estoque = 0 AND ativo = 1")->fetch_row()[0],
    'valor_total_estoque' => $mysqli->query("SELECT COALESCE(SUM(preco_venda * quantidade_estoque), 0) FROM produtos WHERE ativo = 1")->fetch_row()[0],
    'produtos_vencidos' => $mysqli->query("SELECT COUNT(*) FROM produtos WHERE data_validade < CURDATE() AND ativo = 1")->fetch_row()[0]
];

// Produtos Mais Vendidos
$produtos_mais_vendidos = $mysqli->query("
    SELECT p.id, p.nome, c.nome as categoria, 
           SUM(iv.quantidade) as total_vendido,
           SUM(iv.quantidade * iv.preco_unitario) as valor_total,
           COUNT(DISTINCT v.id) as num_vendas
    FROM produtos p
    LEFT JOIN categorias c ON p.categoria_id = c.id
    LEFT JOIN itens_venda iv ON p.id = iv.produto_id
    LEFT JOIN vendas v ON iv.venda_id = v.id
    WHERE v.data_venda BETWEEN '$data_inicio' AND '$data_fim 23:59:59'
    GROUP BY p.id, p.nome, c.nome
    ORDER BY total_vendido DESC
    LIMIT 10
")->fetch_all(MYSQLI_ASSOC);

// Categorias Mais Vendidas
$categorias_mais_vendidas = $mysqli->query("
    SELECT c.id, c.nome,
           COUNT(iv.id) as total_itens,
           SUM(iv.quantidade * iv.preco_unitario) as valor_total,
           COUNT(DISTINCT v.id) as num_vendas
    FROM categorias c
    LEFT JOIN produtos p ON c.id = p.categoria_id
    LEFT JOIN itens_venda iv ON p.id = iv.produto_id
    LEFT JOIN vendas v ON iv.venda_id = v.id
    WHERE v.data_venda BETWEEN '$data_inicio' AND '$data_fim 23:59:59'
    GROUP BY c.id, c.nome
    ORDER BY valor_total DESC
    LIMIT 8
")->fetch_all(MYSQLI_ASSOC);

// Produtos com Maior Lucro
$produtos_maior_lucro = $mysqli->query("
    SELECT p.id, p.nome, c.nome as categoria,
           SUM(iv.quantidade) as total_vendido,
           SUM(iv.quantidade * (iv.preco_unitario - p.preco_custo)) as lucro_total,
           AVG(iv.preco_unitario - p.preco_custo) as margem_media
    FROM produtos p
    LEFT JOIN categorias c ON p.categoria_id = c.id
    LEFT JOIN itens_venda iv ON p.id = iv.produto_id
    LEFT JOIN vendas v ON iv.venda_id = v.id
    WHERE v.data_venda BETWEEN '$data_inicio' AND '$data_fim 23:59:59'
    AND p.preco_custo > 0
    GROUP BY p.id, p.nome, c.nome
    ORDER BY lucro_total DESC
    LIMIT 10
")->fetch_all(MYSQLI_ASSOC);

// Movimentação de Estoque
$movimentacao_estoque = $mysqli->query("
    SELECT 
        DATE_FORMAT(data_movimentacao, '%Y-%m') as mes,
        SUM(CASE WHEN tipo = 'entrada' THEN quantidade ELSE 0 END) as entradas,
        SUM(CASE WHEN tipo = 'saida' THEN quantidade ELSE 0 END) as saidas,
        SUM(CASE WHEN tipo = 'entrada' THEN quantidade ELSE -quantidade END) as saldo
    FROM movimentacoes_estoque
    WHERE data_movimentacao BETWEEN '$data_inicio' AND '$data_fim 23:59:59'
    GROUP BY DATE_FORMAT(data_movimentacao, '%Y-%m')
    ORDER BY mes DESC
    LIMIT 12
")->fetch_all(MYSQLI_ASSOC);

// Categorias para filtro
$categorias = $mysqli->query("SELECT id, nome FROM categorias WHERE ativo = 1 ORDER BY nome")->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Relatórios de Produtos - Sistema Mercearia</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        <?php include 'css/dashboard_improved.css'; ?>
        
        .reports-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
            margin-bottom: 2rem;
        }
        
        .report-card {
            min-height: 400px;
        }
        
        .stats-grid-relatorios {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }
        
        .stat-card-relatorio {
            text-align: center;
            padding: 1.5rem;
        }
        
        .stat-value-relatorio {
            font-size: 2rem;
            font-weight: 800;
            margin-bottom: 0.5rem;
        }
        
        .stat-label-relatorio {
            color: #666;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .nav-relatorios {
            display: flex;
            gap: 0.5rem;
            margin-bottom: 2rem;
            background: rgba(255,255,255,0.1);
            padding: 1rem;
            border-radius: 15px;
            backdrop-filter: blur(10px);
        }
        
        .nav-relatorios .btn {
            flex: 1;
        }
        
        .chart-container {
            position: relative;
            height: 300px;
            width: 100%;
        }
        
        .product-rank {
            width: 30px;
            height: 30px;
            background: var(--gradient-primary);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 0.8rem;
        }
        
        .margem-alta { color: var(--success-color); font-weight: 600; }
        .margem-media { color: var(--warning-color); font-weight: 600; }
        .margem-baixa { color: var(--danger-color); font-weight: 600; }
    </style>
</head>
<body>
    <?php include 'includes/header_admin1.php'; ?>
    
    <div class="container">
        <div class="page-header">
            <h1><i class="fas fa-chart-bar"></i> Relatórios de Produtos</h1>
            <div class="header-actions">
                <a href="dashboard_admin.php" class="btn btn-outline">
                    <i class="fas fa-arrow-left"></i> Voltar
                </a>
                <button onclick="imprimirRelatorio()" class="btn btn-secondary">
                    <i class="fas fa-print"></i> Imprimir
                </button>
                <button onclick="exportarRelatorio()" class="btn btn-primary">
                    <i class="fas fa-download"></i> Exportar PDF
                </button>
            </div>
        </div>

        <!-- Filtros -->
        <div class="card card-lg">
            <div class="card-header">
                <div class="card-title">
                    <i class="fas fa-filter"></i> Filtros do Relatório
                </div>
            </div>
            <div class="card-body">
                <form method="GET" class="filter-form">
                    <div class="form-row">
                        <div class="form-group">
                            <label>Data Início</label>
                            <input type="date" name="data_inicio" value="<?= $data_inicio ?>">
                        </div>
                        <div class="form-group">
                            <label>Data Fim</label>
                            <input type="date" name="data_fim" value="<?= $data_fim ?>">
                        </div>
                        <div class="form-group">
                            <label>Categoria</label>
                            <select name="categoria_id">
                                <option value="">Todas as categorias</option>
                                <?php foreach ($categorias as $categoria): ?>
                                    <option value="<?= $categoria['id'] ?>" <?= $categoria_id == $categoria['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($categoria['nome']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Tipo de Relatório</label>
                            <select name="tipo_relatorio">
                                <option value="vendas" <?= $tipo_relatorio == 'vendas' ? 'selected' : '' ?>>Vendas</option>
                                <option value="lucro" <?= $tipo_relatorio == 'lucro' ? 'selected' : '' ?>>Lucratividade</option>
                                <option value="estoque" <?= $tipo_relatorio == 'estoque' ? 'selected' : '' ?>>Estoque</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-chart-line"></i> Gerar Relatório
                        </button>
                        <a href="relatorios_produtos.php" class="btn btn-outline">Limpar</a>
                    </div>
                </form>
            </div>
        </div>

        <!-- Navegação Rápida -->
        <div class="nav-relatorios">
            <a href="produtos_sem_venda.php" class="btn btn-warning">
                <i class="fas fa-box-open"></i> Sem Venda
            </a>
            <a href="produtos_vencidos.php" class="btn btn-danger">
                <i class="fas fa-skull-crossbones"></i> Vencidos
            </a>
            <a href="estoque_baixo.php" class="btn btn-warning">
                <i class="fas fa-exclamation-triangle"></i> Estoque Baixo
            </a>
            <a href="relatorios_produtos.php" class="btn btn-primary">
                <i class="fas fa-chart-bar"></i> Relatórios
            </a>
        </div>

        <!-- Estatísticas Rápidas -->
        <div class="stats-grid-relatorios">
            <div class="card stat-card-relatorio">
                <div class="stat-value-relatorio"><?= $stats['total_produtos'] ?></div>
                <div class="stat-label-relatorio">Total Produtos</div>
            </div>
            <div class="card stat-card-relatorio">
                <div class="stat-value-relatorio"><?= $stats['total_categorias'] ?></div>
                <div class="stat-label-relatorio">Categorias</div>
            </div>
            <div class="card stat-card-relatorio">
                <div class="stat-value-relatorio" style="color: var(--warning-color);"><?= $stats['produtos_estoque_baixo'] ?></div>
                <div class="stat-label-relatorio">Estoque Baixo</div>
            </div>
            <div class="card stat-card-relatorio">
                <div class="stat-value-relatorio" style="color: var(--danger-color);"><?= $stats['produtos_sem_estoque'] ?></div>
                <div class="stat-label-relatorio">Sem Estoque</div>
            </div>
            <div class="card stat-card-relatorio">
                <div class="stat-value-relatorio" style="color: var(--success-color);"><?= number_format($stats['valor_total_estoque'], 0, ',', '.') ?> MZN</div>
                <div class="stat-label-relatorio">Valor em Estoque</div>
            </div>
            <div class="card stat-card-relatorio">
                <div class="stat-value-relatorio" style="color: var(--danger-color);"><?= $stats['produtos_vencidos'] ?></div>
                <div class="stat-label-relatorio">Vencidos</div>
            </div>
        </div>

        <!-- Gráficos e Relatórios -->
        <div class="reports-grid">
            <!-- Produtos Mais Vendidos -->
            <div class="card card-lg report-card">
                <div class="card-header">
                    <div class="card-title">
                        <i class="fas fa-trophy"></i> Top 10 Produtos Mais Vendidos
                    </div>
                </div>
                <div class="card-body">
                    <div class="top-products">
                        <?php foreach ($produtos_mais_vendidos as $index => $produto): ?>
                        <div class="product-item">
                            <div class="product-rank"><?= $index + 1 ?></div>
                            <div class="product-info">
                                <div class="product-name"><?= htmlspecialchars($produto['nome']) ?></div>
                                <div class="product-sales">
                                    <?= $produto['total_vendido'] ?> unidades vendidas • 
                                    <?= number_format($produto['valor_total'], 2, ',', '.') ?> MZN
                                </div>
                                <small>Categoria: <?= htmlspecialchars($produto['categoria']) ?> • 
                                <?= $produto['num_vendas'] ?> vendas</small>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Categorias Mais Vendidas -->
            <div class="card card-lg report-card">
                <div class="card-header">
                    <div class="card-title">
                        <i class="fas fa-chart-pie"></i> Categorias Mais Vendidas
                    </div>
                </div>
                <div class="card-body">
                    <div class="chart-container">
                        <canvas id="categoriasChart"></canvas>
                    </div>
                </div>
            </div>

            <!-- Produtos com Maior Lucro -->
            <div class="card card-lg report-card">
                <div class="card-header">
                    <div class="card-title">
                        <i class="fas fa-money-bill-wave"></i> Produtos Mais Lucrativos
                    </div>
                </div>
                <div class="card-body">
                    <div class="top-products">
                        <?php foreach ($produtos_maior_lucro as $index => $produto): ?>
                        <div class="product-item">
                            <div class="product-rank"><?= $index + 1 ?></div>
                            <div class="product-info">
                                <div class="product-name"><?= htmlspecialchars($produto['nome']) ?></div>
                                <div class="product-sales">
                                    Lucro: <?= number_format($produto['lucro_total'], 2, ',', '.') ?> MZN
                                </div>
                                <small>
                                    <?= $produto['total_vendido'] ?> unidades • 
                                    Margem: 
                                    <span class="<?= $produto['margem_media'] > 50 ? 'margem-alta' : ($produto['margem_media'] > 20 ? 'margem-media' : 'margem-baixa') ?>">
                                        <?= number_format($produto['margem_media'], 1, ',', '.') ?>%
                                    </span>
                                </small>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Movimentação de Estoque -->
            <div class="card card-lg report-card">
                <div class="card-header">
                    <div class="card-title">
                        <i class="fas fa-exchange-alt"></i> Movimentação de Estoque
                    </div>
                </div>
                <div class="card-body">
                    <div class="chart-container">
                        <canvas id="estoqueChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Gráfico de Categorias
        const categoriasCtx = document.getElementById('categoriasChart').getContext('2d');
        const categoriasChart = new Chart(categoriasCtx, {
            type: 'doughnut',
            data: {
                labels: <?= json_encode(array_column($categorias_mais_vendidas, 'nome')) ?>,
                datasets: [{
                    data: <?= json_encode(array_column($categorias_mais_vendidas, 'valor_total')) ?>,
                    backgroundColor: [
                        '#3498db', '#2ecc71', '#e74c3c', '#f39c12', 
                        '#9b59b6', '#1abc9c', '#34495e', '#d35400'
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
                            padding: 20,
                            usePointStyle: true
                        }
                    }
                },
                cutout: '60%'
            }
        });

        // Gráfico de Movimentação de Estoque
        const estoqueCtx = document.getElementById('estoqueChart').getContext('2d');
        const estoqueChart = new Chart(estoqueCtx, {
            type: 'bar',
            data: {
                labels: <?= json_encode(array_column($movimentacao_estoque, 'mes')) ?>,
                datasets: [
                    {
                        label: 'Entradas',
                        data: <?= json_encode(array_column($movimentacao_estoque, 'entradas')) ?>,
                        backgroundColor: '#2ecc71',
                        borderColor: '#27ae60',
                        borderWidth: 1
                    },
                    {
                        label: 'Saídas',
                        data: <?= json_encode(array_column($movimentacao_estoque, 'saidas')) ?>,
                        backgroundColor: '#e74c3c',
                        borderColor: '#c0392b',
                        borderWidth: 1
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        title: {
                            display: true,
                            text: 'Quantidade'
                        }
                    }
                }
            }
        });

        function imprimirRelatorio() {
            window.print();
        }
        
        function exportarRelatorio() {
            alert('Exportando relatório em PDF...');
        }
        
        // Atualizar dados em tempo real
        setInterval(() => {
            // Aqui você pode implementar atualização automática dos dados
            console.log('Atualizando dados do relatório...');
        }, 30000); // 30 segundos
    </script>
</body>
</html>