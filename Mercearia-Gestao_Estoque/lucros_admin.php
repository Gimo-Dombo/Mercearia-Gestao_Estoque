<?php
session_start();
require 'db.php';

// Verificar se o usuário está logado
/*
if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit();
}
// Verificar se o usuário é gerente

if ($_SESSION['nivel_acesso'] !== 'gerente' && $_SESSION['nivel_acesso'] !== 'admin') {
    header("Location: acesso_negado.php");
    exit();
}

// Verificar se o usuário tem permissão para acessar esta página
require 'auth.php';
requireNivelAcesso('gerente') ;
requireNivelAcesso('admin');
*/

// Verificar se usuário_id está definido na sessão ou definir um padrão
$usuario_id = $_SESSION['usuario_id'] ?? 0; // Usar 0 como fallback

// Processar filtro de datas
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['filtrar'])) {
    $dataInicio = $_POST['data_inicio'];
    $dataFim = $_POST['data_fim'];
} else {
    // Definir período padrão (este mês)
    $dataInicio = date('Y-m-01');
    $dataFim = date('Y-m-t');
}   

// Consultar vendas no período
$queryVendas = "SELECT SUM(total) as total_vendas FROM vendas 
                WHERE status = 'concluida' 
                AND data_venda BETWEEN ? AND ?";
$stmt = $mysqli->prepare($queryVendas);
$stmt->bind_param("ss", $dataInicio, $dataFim);
$stmt->execute();
$resultVendas = $stmt->get_result();
$totalVendas = $resultVendas->fetch_assoc()['total_vendas'] ?? 0;

// Consultar custo dos produtos vendidos
$queryCusto = "SELECT SUM(p.preco_compra * iv.quantidade) as custo_total
               FROM itens_venda iv
               JOIN produtos p ON iv.produto_id = p.id
               JOIN vendas v ON iv.venda_id = v.id
               WHERE v.status = 'concluida'
               AND v.data_venda BETWEEN ? AND ?";
$stmt = $mysqli->prepare($queryCusto);
$stmt->bind_param("ss", $dataInicio, $dataFim);
$stmt->execute();
$resultCusto = $stmt->get_result();
$custoProdutos = $resultCusto->fetch_assoc()['custo_total'] ?? 0;

// Calcular lucro bruto
$lucroBruto = $totalVendas - $custoProdutos;

// Processar despesas adicionais
$despesasAdicionais = 0;
$aluguel = 0;
$funcionarios = 0;
$horasExtras = 0;

if (isset($_POST['calcular'])) {
    // Aluguel
    if (isset($_POST['aluguel_valor']) && $_POST['aluguel_valor'] > 0) {
        $aluguelValor = (float)$_POST['aluguel_valor'];
        $aluguelPeriodo = $_POST['aluguel_periodo'];
        
        switch ($aluguelPeriodo) {
            case 'diario':
                $aluguel = $aluguelValor * 30; // Aproximação mensal
                break;
            case 'semanal':
                $aluguel = $aluguelValor * 4; // Aproximação mensal
                break;
            case 'quinzenal':
                $aluguel = $aluguelValor * 2;
                break;
            case 'mensal':
                $aluguel = $aluguelValor;
                break;
            case 'trimestral':
                $aluguel = $aluguelValor / 3;
                break;
            case 'semestral':
                $aluguel = $aluguelValor / 6;
                break;
            case 'anual':
                $aluguel = $aluguelValor / 12;
                break;
        }
        
        $despesasAdicionais += $aluguel;
    }
    
    // Funcionários
    if (isset($_POST['funcionarios'])) {
        foreach ($_POST['funcionarios'] as $funcionario) {
            if (!empty($funcionario['cargo']) && isset($funcionario['salario'])) {
                $salario = (float)$funcionario['salario'];
                $funcionarios += $salario;
                $despesasAdicionais += $salario;
            }
        }
    }
    
    // Horas extras
    if (isset($_POST['horas_extras_valor']) && $_POST['horas_extras_valor'] > 0) {
        $horasExtras = (float)$_POST['horas_extras_valor'];
        $despesasAdicionais += $horasExtras;
    }
}

// Calcular lucro líquido
$lucroLiquido = $lucroBruto - $despesasAdicionais;

// Obter produtos mais vendidos
$queryProdutosVendidos = "SELECT p.id, p.nome, SUM(iv.quantidade) as quantidade_vendida, 
                         SUM(iv.subtotal) as total_vendido, 
                         SUM(iv.subtotal) - SUM(p.preco_compra * iv.quantidade) as lucro
                         FROM itens_venda iv
                         JOIN produtos p ON iv.produto_id = p.id
                         JOIN vendas v ON iv.venda_id = v.id
                         WHERE v.status = 'concluida'
                         AND v.data_venda BETWEEN ? AND ?
                         GROUP BY p.id
                         ORDER BY quantidade_vendida DESC
                         LIMIT 5";
$stmt = $mysqli->prepare($queryProdutosVendidos);
$stmt->bind_param("ss", $dataInicio, $dataFim);
$stmt->execute();
$produtosMaisVendidos = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Obter produtos com mais lucro
$queryProdutosLucrativos = "SELECT p.id, p.nome, 
                           SUM(iv.subtotal) - SUM(p.preco_compra * iv.quantidade) as lucro
                           FROM itens_venda iv
                           JOIN produtos p ON iv.produto_id = p.id
                           JOIN vendas v ON iv.venda_id = v.id
                           WHERE v.status = 'concluida'
                           AND v.data_venda BETWEEN ? AND ?
                           GROUP BY p.id
                           ORDER BY lucro DESC
                           LIMIT 5";
$stmt = $mysqli->prepare($queryProdutosLucrativos);
$stmt->bind_param("ss", $dataInicio, $dataFim);
$stmt->execute();
$produtosMaisLucrativos = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Obter produtos menos vendidos
$queryProdutosMenosVendidos = "SELECT p.id, p.nome, SUM(iv.quantidade) as quantidade_vendida
                              FROM itens_venda iv
                              JOIN produtos p ON iv.produto_id = p.id
                              JOIN vendas v ON iv.venda_id = v.id
                              WHERE v.status = 'concluida'
                              AND v.data_venda BETWEEN ? AND ?
                              GROUP BY p.id
                              ORDER BY quantidade_vendida ASC
                              LIMIT 5";
$stmt = $mysqli->prepare($queryProdutosMenosVendidos);
$stmt->bind_param("ss", $dataInicio, $dataFim);
$stmt->execute();
$produtosMenosVendidos = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Calcular ativos (estoque atual)
$queryAtivos = "SELECT SUM(preco_compra * quantidade_estoque) as valor_ativos 
               FROM produtos 
               WHERE ativo = 1";
$resultAtivos = $mysqli->query($queryAtivos);
$valorAtivos = $resultAtivos->fetch_assoc()['valor_ativos'] ?? 0;

// Processar perdas (produtos estragados/defeituosos)
$perdas = 0;
$perdasDetalhes = [];

if (isset($_POST['adicionar_perda'])) {
    $produtoId = $_POST['produto_id'];
    $quantidade = (float)$_POST['quantidade'];
    $motivo = $_POST['motivo'];
    $observacao = $_POST['observacao'];
    
    // Obter preço de compra do produto
    $queryProduto = "SELECT preco_compra FROM produtos WHERE id = ?";
    $stmt = $mysqli->prepare($queryProduto);
    $stmt->bind_param("i", $produtoId);
    $stmt->execute();
    $resultProduto = $stmt->get_result();
    $precoCompra = $resultProduto->fetch_assoc()['preco_compra'];
    
    $valorPerda = $precoCompra * $quantidade;
    $perdas += $valorPerda;
    
    // Registrar a perda (em um sistema real, você gravaria no banco de dados)
    $perdasDetalhes[] = [
        'produto_id' => $produtoId,
        'quantidade' => $quantidade,
        'motivo' => $motivo,
        'observacao' => $observacao,
        'valor' => $valorPerda
    ];
    
    // Atualizar estoque (em um sistema real)
    // $queryUpdate = "UPDATE produtos SET quantidade_estoque = quantidade_estoque - ? WHERE id = ?";
    // $stmt = $mysqli->prepare($queryUpdate);
    // $stmt->bind_param("di", $quantidade, $produtoId);
    // $stmt->execute();
}

// Ajustar lucro líquido considerando perdas
$lucroLiquidoAjustado = $lucroLiquido - $perdas;

// Obter lista de produtos para o dropdown de perdas
$queryProdutos = "SELECT id, nome FROM produtos WHERE ativo = 1 ORDER BY nome";
$resultProdutos = $mysqli->query($queryProdutos);
$produtos = $resultProdutos->fetch_all(MYSQLI_ASSOC);

// Dados para gráficos
$queryVendasPorDia = "SELECT DATE(data_venda) as data, SUM(total) as total 
                      FROM vendas 
                      WHERE status = 'concluida' 
                      AND data_venda BETWEEN ? AND ?
                      GROUP BY DATE(data_venda)
                      ORDER BY data";
$stmt = $mysqli->prepare($queryVendasPorDia);
$stmt->bind_param("ss", $dataInicio, $dataFim);
$stmt->execute();
$vendasPorDia = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Margem de lucro por categoria
$queryMargemCategoria = "SELECT c.nome, 
                        SUM(iv.subtotal) - SUM(p.preco_compra * iv.quantidade) as lucro,
                        SUM(iv.subtotal) as receita
                        FROM itens_venda iv
                        JOIN produtos p ON iv.produto_id = p.id
                        JOIN categorias c ON p.categoria_id = c.id
                        JOIN vendas v ON iv.venda_id = v.id
                        WHERE v.status = 'concluida'
                        AND v.data_venda BETWEEN ? AND ?
                        GROUP BY c.id
                        ORDER BY lucro DESC";
$stmt = $mysqli->prepare($queryMargemCategoria);
$stmt->bind_param("ss", $dataInicio, $dataFim);
$stmt->execute();
$margemCategoria = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard de Lucros - Sistema Mercearia</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root {
            --primary-color: #1a73e8;
            --primary-dark: #0d62d9;
            --success-color: #34a853;
            --warning-color: #f9ab00;
            --danger-color: #ea4335;
            --info-color: #4285f4;
            --purple-color: #9334e8;
            
            --text-primary: #202124;
            --text-secondary: #5f6368;
            --text-light: #80868b;
            
            --bg-primary: #ffffff;
            --bg-secondary: #f8f9fa;
            --bg-tertiary: #e8f0fe;
            
            --border-light: #dadce0;
            --border-medium: #e8eaed;
            
            --shadow-sm: 0 1px 3px rgba(0,0,0,0.12), 0 1px 2px rgba(0,0,0,0.24);
            --shadow-md: 0 4px 6px rgba(0,0,0,0.1), 0 1px 3px rgba(0,0,0,0.08);
            --shadow-lg: 0 10px 25px rgba(0,0,0,0.1), 0 5px 10px rgba(0,0,0,0.05);
            
            --border-radius: 8px;
            --border-radius-lg: 12px;
            
            --transition: all 0.3s ease;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            color: var(--text-primary);
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            line-height: 1.6;
            min-height: 100vh;
        }

        .main-content {
            padding: 20px;
            max-width: 1400px;
            margin: 0 auto;
        }

        /* Header da Página */
        .page-header {
            background: var(--bg-primary);
            border-radius: var(--border-radius-lg);
            box-shadow: var(--shadow-lg);
            padding: 2rem;
            margin-bottom: 2rem;
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .page-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--primary-color), var(--success-color), var(--warning-color));
        }

        .page-header h1 {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--primary-color);
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 1rem;
        }

        .page-header p {
            color: var(--text-secondary);
            font-size: 1.1rem;
        }

        /* Cartões de Métricas */
        .stats-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: var(--bg-primary);
            border-radius: var(--border-radius-lg);
            box-shadow: var(--shadow-md);
            padding: 1.5rem;
            display: flex;
            align-items: center;
            gap: 1rem;
            transition: var(--transition);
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

        .stat-card.total::before { background: var(--primary-color); }
        .stat-card.revenue::before { background: var(--success-color); }
        .stat-card.average::before { background: var(--warning-color); }
        .stat-card.customers::before { background: var(--info-color); }
        .stat-card.discounts::before { background: var(--purple-color); }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: var(--border-radius);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: white;
            flex-shrink: 0;
        }

        .stat-card.total .stat-icon { background: var(--primary-color); }
        .stat-card.revenue .stat-icon { background: var(--success-color); }
        .stat-card.average .stat-icon { background: var(--warning-color); }
        .stat-card.customers .stat-icon { background: var(--info-color); }
        .stat-card.discounts .stat-icon { background: var(--purple-color); }

        .stat-content h3 {
            font-size: 1.8rem;
            font-weight: 700;
            margin-bottom: 0.25rem;
            color: var(--text-primary);
        }

        .stat-content p {
            color: var(--text-secondary);
            font-size: 0.9rem;
            margin: 0;
        }

        /* Filtros */
        .filters-section {
            background: var(--bg-primary);
            border-radius: var(--border-radius-lg);
            box-shadow: var(--shadow-md);
            padding: 2rem;
            margin-bottom: 2rem;
            transition: var(--transition);
        }

        .filters-section:hover {
            box-shadow: var(--shadow-lg);
        }

        .filter-form {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
        }

        .form-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }

        .form-group label {
            font-weight: 600;
            color: var(--text-secondary);
            font-size: 0.9rem;
        }

        .form-group input,
        .form-group select {
            padding: 0.75rem 1rem;
            border: 2px solid var(--border-light);
            border-radius: var(--border-radius);
            font-size: 0.9rem;
            transition: var(--transition);
            background: var(--bg-primary);
        }

        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(26, 115, 232, 0.1);
        }

        .form-actions {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
            justify-content: center;
            padding-top: 1rem;
            border-top: 1px solid var(--border-light);
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem 1.5rem;
            border: 2px solid transparent;
            border-radius: var(--border-radius);
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            transition: var(--transition);
            font-size: 0.9rem;
        }

        .btn-primary {
            background: var(--primary-color);
            color: white;
        }

        .btn-primary:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }

        .btn-success {
            background: var(--success-color);
            color: white;
        }

        .btn-success:hover {
            background: #2d9248;
            transform: translateY(-2px);
        }

        .btn-secondary {
            background: var(--bg-secondary);
            color: var(--text-primary);
            border-color: var(--border-light);
        }

        .btn-secondary:hover {
            background: var(--border-medium);
        }

        .btn-outline {
            background: transparent;
            border-color: var(--border-light);
            color: var(--text-primary);
        }

        .btn-outline:hover {
            background: var(--bg-secondary);
            border-color: var(--primary-color);
        }

        /* Gráficos */
        .charts-section {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        @media (max-width: 1200px) {
            .charts-section {
                grid-template-columns: 1fr;
            }
        }

        .chart-container {
            background: var(--bg-primary);
            border-radius: var(--border-radius-lg);
            box-shadow: var(--shadow-md);
            padding: 1.5rem;
            transition: var(--transition);
        }

        .chart-container:hover {
            box-shadow: var(--shadow-lg);
        }

        .chart-container.large {
            grid-column: 1 / -1;
        }

        .chart-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }

        .chart-header h3 {
            color: var(--text-primary);
            font-size: 1.1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin: 0;
        }

        .chart-wrapper {
            position: relative;
            height: 300px;
        }

        /* Seções do Formulário */
        .form-section {
            background: var(--bg-secondary);
            border-radius: var(--border-radius);
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            border-left: 4px solid var(--primary-color);
        }

        .form-section h5 {
            color: var(--text-primary);
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        /* Tabelas */
        .table-responsive {
            border-radius: var(--border-radius);
            overflow: hidden;
            box-shadow: var(--shadow-sm);
        }

        .table th {
            background: var(--bg-secondary);
            font-weight: 600;
            color: var(--text-secondary);
            border-bottom: 2px solid var(--border-light);
        }

        .positive {
            color: var(--success-color);
        }

        .negative {
            color: var(--danger-color);
        }

        /* Animações */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .fade-in {
            animation: fadeIn 0.6s ease-out;
        }

        /* Responsividade */
        @media (max-width: 768px) {
            .main-content {
                padding: 10px;
            }
            
            .page-header {
                padding: 1.5rem;
            }
            
            .page-header h1 {
                font-size: 2rem;
            }
            
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .stats-cards {
                grid-template-columns: 1fr;
            }
            
            .form-actions {
                flex-direction: column;
            }
            
            .btn {
                width: 100%;
                justify-content: center;
            }
        }
    </style>
</head>
<body>

<?php include 'includes/header_admin1.php'; ?>

<main class="main-content">
    <div class="page-header fade-in">
        <h1><i class="bi bi-graph-up-arrow"></i> Dashboard de Lucros</h1>
        <p>Análise detalhada de lucratividade e desempenho financeiro</p>
    </div>

    <!-- Cartões de Métricas -->
    <div class="stats-cards">
        <div class="stat-card total fade-in">
            <div class="stat-icon">
                <i class="bi bi-currency-dollar"></i>
            </div>
            <div class="stat-content">
                <h3><?= number_format($totalVendas, 2, ',', '.') ?> MT</h3>
                <p>Vendas Brutas</p>
            </div>
        </div>
        <div class="stat-card revenue fade-in">
            <div class="stat-icon">
                <i class="bi bi-graph-up"></i>
            </div>
            <div class="stat-content">
                <h3 class="<?= $lucroBruto >= 0 ? 'positive' : 'negative' ?>">
                    <?= number_format($lucroBruto, 2, ',', '.') ?> MT
                </h3>
                <p>Lucro Bruto</p>
            </div>
        </div>
        <div class="stat-card average fade-in">
            <div class="stat-icon">
                <i class="bi bi-cash-stack"></i>
            </div>
            <div class="stat-content">
                <h3 class="<?= $lucroLiquidoAjustado >= 0 ? 'positive' : 'negative' ?>">
                    <?= number_format($lucroLiquidoAjustado, 2, ',', '.') ?> MT
                </h3>
                <p>Lucro Líquido</p>
            </div>
        </div>
        <div class="stat-card customers fade-in">
            <div class="stat-icon">
                <i class="bi bi-box-seam"></i>
            </div>
            <div class="stat-content">
                <h3><?= number_format($valorAtivos, 2, ',', '.') ?> MT</h3>
                <p>Valor dos Ativos</p>
            </div>
        </div>
    </div>

    <!-- Filtros -->
    <div class="filters-section fade-in">
        <form method="POST" class="filter-form">
            <div class="form-row">
                <div class="form-group">
                    <label for="data_inicio"><i class="bi bi-calendar"></i> Data Início</label>
                    <input type="date" class="form-control" id="data_inicio" name="data_inicio" value="<?= $dataInicio ?>" required>
                </div>
                <div class="form-group">
                    <label for="data_fim"><i class="bi bi-calendar"></i> Data Fim</label>
                    <input type="date" class="form-control" id="data_fim" name="data_fim" value="<?= $dataFim ?>" required>
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" name="filtrar" class="btn btn-primary">
                    <i class="bi bi-funnel"></i> Aplicar Filtros
                </button>
                <button type="button" onclick="exportarRelatorio()" class="btn btn-success">
                    <i class="bi bi-file-earmark-excel"></i> Exportar Relatório
                </button>
                <button type="button" onclick="imprimirRelatorio()" class="btn btn-secondary">
                    <i class="bi bi-printer"></i> Imprimir
                </button>
            </div>
        </form>
    </div>

    <!-- Gráficos -->
    <div class="charts-section">
        <div class="chart-container">
            <div class="chart-header">
                <h3><i class="bi bi-bar-chart"></i> Vendas por Dia</h3>
                <button onclick="toggleChartType('vendasChart')" class="btn btn-outline btn-sm">
                    <i class="bi bi-arrow-repeat"></i> Alternar
                </button>
            </div>
            <div class="chart-wrapper">
                <canvas id="vendasChart"></canvas>
            </div>
        </div>

        <div class="chart-container">
            <div class="chart-header">
                <h3><i class="bi bi-pie-chart"></i> Margem por Categoria</h3>
            </div>
            <div class="chart-wrapper">
                <canvas id="margemCategoriaChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Formulário de Despesas -->
    <div class="card mt-4">
        <div class="card-header bg-primary text-white">
            <i class="bi bi-calculator"></i> Cálculo de Despesas e Lucros
        </div>
        <div class="card-body">
            <form method="POST" id="despesasForm">
                <!-- Aluguel -->
                <div class="form-section">
                    <h5><i class="bi bi-shop"></i> Aluguel do Espaço</h5>
                    <div class="row g-3">
                        <div class="col-md-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="aluguel_check" name="aluguel_check" <?= isset($_POST['aluguel_valor']) ? 'checked' : '' ?>>
                                <label class="form-check-label" for="aluguel_check">Incluir aluguel</label>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <label for="aluguel_valor" class="form-label">Valor</label>
                            <input type="number" step="0.01" class="form-control" id="aluguel_valor" name="aluguel_valor" value="<?= isset($_POST['aluguel_valor']) ? $_POST['aluguel_valor'] : '' ?>">
                        </div>
                        <div class="col-md-5">
                            <label for="aluguel_periodo" class="form-label">Período</label>
                            <select class="form-select" id="aluguel_periodo" name="aluguel_periodo">
                                <option value="diario" <?= (isset($_POST['aluguel_periodo']) && $_POST['aluguel_periodo'] == 'diario') ? 'selected' : '' ?>>Diário</option>
                                <option value="semanal" <?= (isset($_POST['aluguel_periodo']) && $_POST['aluguel_periodo'] == 'semanal') ? 'selected' : '' ?>>Semanal</option>
                                <option value="quinzenal" <?= (isset($_POST['aluguel_periodo']) && $_POST['aluguel_periodo'] == 'quinzenal') ? 'selected' : '' ?>>Quinzenal</option>
                                <option value="mensal" <?= (isset($_POST['aluguel_periodo']) && $_POST['aluguel_periodo'] == 'mensal') ? 'selected' : '' ?>>Mensal</option>
                                <option value="trimestral" <?= (isset($_POST['aluguel_periodo']) && $_POST['aluguel_periodo'] == 'trimestral') ? 'selected' : '' ?>>Trimestral</option>
                                <option value="semestral" <?= (isset($_POST['aluguel_periodo']) && $_POST['aluguel_periodo'] == 'semestral') ? 'selected' : '' ?>>Semestral</option>
                                <option value="anual" <?= (isset($_POST['aluguel_periodo']) && $_POST['aluguel_periodo'] == 'anual') ? 'selected' : '' ?>>Anual</option>
                            </select>
                        </div>
                    </div>
                </div>
                
                <!-- Funcionários -->
                <div class="form-section">
                    <h5><i class="bi bi-people"></i> Pagamento de Funcionários</h5>
                    <div id="funcionarios-container">
                        <?php if (isset($_POST['funcionarios'])): ?>
                            <?php foreach ($_POST['funcionarios'] as $index => $funcionario): ?>
                                <div class="funcionario-item">
                                    <div class="row g-3">
                                        <div class="col-md-5">
                                            <label class="form-label">Cargo</label>
                                            <select class="form-select" name="funcionarios[<?= $index ?>][cargo]">
                                                <option value="">Selecione...</option>
                                                <option value="simples" <?= ($funcionario['cargo'] ?? '') == 'simples' ? 'selected' : '' ?>>Funcionário Simples</option>
                                                <option value="gerente" <?= ($funcionario['cargo'] ?? '') == 'gerente' ? 'selected' : '' ?>>Gerente</option>
                                                <option value="limpeza" <?= ($funcionario['cargo'] ?? '') == 'limpeza' ? 'selected' : '' ?>>Limpeza</option>
                                                <option value="outro" <?= ($funcionario['cargo'] ?? '') == 'outro' ? 'selected' : '' ?>>Outro</option>
                                            </select>
                                        </div>
                                        <div class="col-md-5">
                                            <label class="form-label">Salário (MT)</label>
                                            <input type="number" step="0.01" class="form-control" name="funcionarios[<?= $index ?>][salario]" value="<?= $funcionario['salario'] ?? '' ?>">
                                        </div>
                                        <div class="col-md-2 d-flex align-items-end">
                                            <button type="button" class="btn btn-danger btn-sm remove-funcionario">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </div>
                                    </div>
                                    <?php if (($funcionario['cargo'] ?? '') == 'outro'): ?>
                                        <div class="row mt-2">
                                            <div class="col-md-12">
                                                <label class="form-label">Especificar Cargo</label>
                                                <input type="text" class="form-control" name="funcionarios[<?= $index ?>][outro_cargo]" value="<?= $funcionario['outro_cargo'] ?? '' ?>">
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="funcionario-item">
                                <div class="row g-3">
                                    <div class="col-md-5">
                                        <label class="form-label">Cargo</label>
                                        <select class="form-select" name="funcionarios[0][cargo]">
                                            <option value="">Selecione...</option>
                                            <option value="simples">Funcionário Simples</option>
                                            <option value="gerente">Gerente</option>
                                            <option value="limpeza">Limpeza</option>
                                            <option value="outro">Outro</option>
                                        </select>
                                    </div>
                                    <div class="col-md-5">
                                        <label class="form-label">Salário (MT)</label>
                                        <input type="number" step="0.01" class="form-control" name="funcionarios[0][salario]">
                                    </div>
                                    <div class="col-md-2 d-flex align-items-end">
                                        <button type="button" class="btn btn-danger btn-sm remove-funcionario">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                    <button type="button" id="add-funcionario" class="btn btn-secondary btn-sm mt-2">
                        <i class="bi bi-plus-circle"></i> Adicionar Funcionário
                    </button>
                </div>
                
                <!-- Horas Extras -->
                <div class="form-section">
                    <h5><i class="bi bi-clock"></i> Horas Extras</h5>
                    <div class="row g-3">
                        <div class="col-md-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="horas_extras_check" name="horas_extras_check" <?= isset($_POST['horas_extras_valor']) ? 'checked' : '' ?>>
                                <label class="form-check-label" for="horas_extras_check">Incluir horas extras</label>
                            </div>
                        </div>
                        <div class="col-md-9">
                            <label for="horas_extras_valor" class="form-label">Valor Total (MT)</label>
                            <input type="number" step="0.01" class="form-control" id="horas_extras_valor" name="horas_extras_valor" value="<?= isset($_POST['horas_extras_valor']) ? $_POST['horas_extras_valor'] : '' ?>">
                        </div>
                    </div>
                </div>
                
                <!-- Perdas -->
                <div class="form-section">
                    <h5><i class="bi bi-exclamation-triangle"></i> Perdas (Produtos Estragados/Defeituosos)</h5>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label for="produto_id" class="form-label">Produto</label>
                            <select class="form-select" id="produto_id" name="produto_id">
                                <option value="">Selecione um produto...</option>
                                <?php foreach ($produtos as $produto): ?>
                                    <option value="<?= $produto['id'] ?>"><?= htmlspecialchars($produto['nome']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label for="quantidade" class="form-label">Quantidade</label>
                            <input type="number" step="0.01" class="form-control" id="quantidade" name="quantidade">
                        </div>
                        <div class="col-md-3">
                            <label for="motivo" class="form-label">Motivo</label>
                            <select class="form-select" id="motivo" name="motivo">
                                <option value="validade">Validade</option>
                                <option value="defeito_fabrico">Defeito de Fabricação</option>
                                <option value="defeito_interno">Defeito Causado Internamente</option>
                                <option value="acidente">Acidentado</option>
                                <option value="roubo">Roubo</option>
                                <option value="sabotagem">Sabotagem</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="observacao" class="form-label">Observação</label>
                            <input type="text" class="form-control" id="observacao" name="observacao">
                        </div>
                    </div>
                    <div class="mt-3">
                        <button type="submit" name="adicionar_perda" class="btn btn-warning">
                            <i class="bi bi-plus-circle"></i> Adicionar Perda
                        </button>
                    </div>
                </div>
                
                <!-- Botão Calcular -->
                <div class="text-center mt-4">
                    <button type="submit" name="calcular" class="btn btn-primary btn-lg">
                        <i class="bi bi-calculator"></i> Calcular Lucros
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Detalhes das Despesas -->
    <div class="card mt-4">
        <div class="card-header">
            <i class="bi bi-receipt"></i> Detalhes das Despesas
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-3">
                    <h5>Aluguel</h5>
                    <p><?= number_format($aluguel, 2, ',', '.') ?> MT</p>
                </div>
                <div class="col-md-3">
                    <h5>Funcionários</h5>
                    <p><?= number_format($funcionarios, 2, ',', '.') ?> MT</p>
                </div>
                <div class="col-md-3">
                    <h5>Horas Extras</h5>
                    <p><?= number_format($horasExtras, 2, ',', '.') ?> MT</p>
                </div>
                <div class="col-md-3">
                    <h5>Perdas</h5>
                    <p><?= number_format($perdas, 2, ',', '.') ?> MT</p>
                </div>
            </div>
            <?php if (!empty($perdasDetalhes)): ?>
                <div class="mt-3">
                    <h6>Detalhes das Perdas:</h6>
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Produto</th>
                                    <th>Quantidade</th>
                                    <th>Motivo</th>
                                    <th>Observação</th>
                                    <th>Valor</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($perdasDetalhes as $perda): ?>
                                    <tr>
                                        <td>
                                            <?php 
                                                $produtoNome = '';
                                                foreach ($produtos as $produto) {
                                                    if ($produto['id'] == $perda['produto_id']) {
                                                        $produtoNome = $produto['nome'];
                                                        break;
                                                    }
                                                }
                                                echo htmlspecialchars($produtoNome);
                                            ?>
                                        </td>
                                        <td><?= $perda['quantidade'] ?></td>
                                        <td><?= htmlspecialchars($perda['motivo']) ?></td>
                                        <td><?= htmlspecialchars($perda['observacao']) ?></td>
                                        <td><?= number_format($perda['valor'], 2, ',', '.') ?> MT</td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Produtos -->
    <div class="row mt-4">
        <div class="col-md-4">
            <div class="card h-100">
                <div class="card-header bg-primary text-white">
                    <i class="bi bi-trophy"></i> Produtos Mais Vendidos
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Produto</th>
                                    <th>Quantidade</th>
                                    <th>Total Vendido</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($produtosMaisVendidos as $produto): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($produto['nome']) ?></td>
                                        <td><?= number_format($produto['quantidade_vendida'], 2, ',', '.') ?></td>
                                        <td><?= number_format($produto['total_vendido'], 2, ',', '.') ?> MT</td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <div class="card h-100">
                <div class="card-header bg-success text-white">
                    <i class="bi bi-currency-dollar"></i> Produtos Mais Lucrativos
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Produto</th>
                                    <th>Lucro</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($produtosMaisLucrativos as $produto): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($produto['nome']) ?></td>
                                        <td class="<?= $produto['lucro'] >= 0 ? 'positive' : 'negative' ?>">
                                            <?= number_format($produto['lucro'], 2, ',', '.') ?> MT
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <div class="card h-100">
                <div class="card-header bg-warning text-dark">
                    <i class="bi bi-exclamation-triangle"></i> Produtos Menos Vendidos
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Produto</th>
                                    <th>Quantidade</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($produtosMenosVendidos as $produto): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($produto['nome']) ?></td>
                                        <td><?= number_format($produto['quantidade_vendida'], 2, ',', '.') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>
<div>
<a href="dashboard_lucro.php"></a>
</div>

<?php include 'includes/footer1.php'; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Gráfico de Vendas por Dia
    const vendasCtx = document.getElementById('vendasChart').getContext('2d');
    let vendasChart = new Chart(vendasCtx, {
        type: 'bar',
        data: {
            labels: <?= json_encode(array_map(function($item) {
                return date('d/m', strtotime($item['data']));
            }, $vendasPorDia)) ?>,
            datasets: [{
                label: 'Vendas (MT)',
                data: <?= json_encode(array_column($vendasPorDia, 'total')) ?>,
                backgroundColor: 'rgba(78, 115, 223, 0.8)',
                borderColor: 'rgba(78, 115, 223, 1)',
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: true,
                    position: 'top'
                },
                tooltip: {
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
                    ticks: {
                        callback: function(value) {
                            return value.toLocaleString('pt-PT', {
                                minimumFractionDigits: 2
                            }) + ' MT';
                        }
                    }
                }
            }
        }
    });

    // Gráfico de Margem por Categoria
    const margemCategoriaCtx = document.getElementById('margemCategoriaChart').getContext('2d');
    const margemCategoriaChart = new Chart(margemCategoriaCtx, {
        type: 'doughnut',
        data: {
            labels: <?= json_encode(array_column($margemCategoria, 'nome')) ?>,
            datasets: [{
                data: <?= json_encode(array_column($margemCategoria, 'lucro')) ?>,
                backgroundColor: [
                    '#1a73e8', '#34a853', '#f9ab00', '#ea4335', '#9334e8',
                    '#00bcd4', '#ff9800', '#4caf50', '#9c27b0', '#607d8b'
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
                        padding: 15
                    }
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            const label = context.label || '';
                            const value = context.raw || 0;
                            const total = context.dataset.data.reduce((a, b) => a + b, 0);
                            const percentage = Math.round((value / total) * 100);
                            return `${label}: ${value.toLocaleString('pt-PT', {minimumFractionDigits: 2})} MT (${percentage}%)`;
                        }
                    }
                }
            }
        }
    });

    // Alternar tipo de gráfico
    function toggleChartType(chartId) {
        if (vendasChart.config.type === 'bar') {
            vendasChart.config.type = 'line';
            vendasChart.update();
        } else {
            vendasChart.config.type = 'bar';
            vendasChart.update();
        }
    }

    // Adicionar funcionário
    document.getElementById('add-funcionario').addEventListener('click', function() {
        const container = document.getElementById('funcionarios-container');
        const index = container.children.length;
        
        const div = document.createElement('div');
        div.className = 'funcionario-item';
        div.innerHTML = `
            <div class="row g-3">
                <div class="col-md-5">
                    <label class="form-label">Cargo</label>
                    <select class="form-select" name="funcionarios[${index}][cargo]">
                        <option value="">Selecione...</option>
                        <option value="simples">Funcionário Simples</option>
                        <option value="gerente">Gerente</option>
                        <option value="limpeza">Limpeza</option>
                        <option value="outro">Outro</option>
                    </select>
                </div>
                <div class="col-md-5">
                    <label class="form-label">Salário (MT)</label>
                    <input type="number" step="0.01" class="form-control" name="funcionarios[${index}][salario]">
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button type="button" class="btn btn-danger btn-sm remove-funcionario">
                        <i class="bi bi-trash"></i>
                    </button>
                </div>
            </div>
        `;
        
        container.appendChild(div);
        
        // Adicionar evento para mostrar campo "Outro cargo" quando selecionado
        const select = div.querySelector('select');
        select.addEventListener('change', function() {
            if (this.value === 'outro') {
                const outroDiv = document.createElement('div');
                outroDiv.className = 'row mt-2';
                outroDiv.innerHTML = `
                    <div class="col-md-12">
                        <label class="form-label">Especificar Cargo</label>
                        <input type="text" class="form-control" name="funcionarios[${index}][outro_cargo]">
                    </div>
                `;
                
                // Verificar se já existe um campo "outro cargo" antes de adicionar
                if (!div.querySelector('.row.mt-2')) {
                    div.appendChild(outroDiv);
                }
            } else {
                // Remover campo "outro cargo" se existir
                const outroDiv = div.querySelector('.row.mt-2');
                if (outroDiv) {
                    div.removeChild(outroDiv);
                }
            }
        });
    });
    
    // Remover funcionário
    document.addEventListener('click', function(e) {
        if (e.target.classList.contains('remove-funcionario')) {
            const item = e.target.closest('.funcionario-item');
            if (document.querySelectorAll('.funcionario-item').length > 1) {
                item.remove();
                
                // Reindexar os funcionários
                const container = document.getElementById('funcionarios-container');
                const items = container.querySelectorAll('.funcionario-item');
                items.forEach((item, index) => {
                    // Atualizar os nomes dos campos
                    const select = item.querySelector('select');
                    select.name = `funcionarios[${index}][cargo]`;
                    
                    const inputSalario = item.querySelector('input[type="number"]');
                    if (inputSalario) inputSalario.name = `funcionarios[${index}][salario]`;
                    
                    const inputOutro = item.querySelector('input[type="text"]');
                    if (inputOutro) inputOutro.name = `funcionarios[${index}][outro_cargo]`;
                });
            } else {
                alert('Você deve ter pelo menos um funcionário.');
            }
        }
    });
    
    // Mostrar/ocultar campos de aluguel
    document.getElementById('aluguel_check').addEventListener('change', function() {
        const aluguelFields = document.querySelectorAll('#aluguel_valor, #aluguel_periodo');
        aluguelFields.forEach(field => {
            field.disabled = !this.checked;
        });
    });
    
    // Mostrar/ocultar campo de horas extras
    document.getElementById('horas_extras_check').addEventListener('change', function() {
        document.getElementById('horas_extras_valor').disabled = !this.checked;
    });
    
    // Inicializar campos desabilitados
    document.addEventListener('DOMContentLoaded', function() {
        document.getElementById('aluguel_valor').disabled = !document.getElementById('aluguel_check').checked;
        document.getElementById('aluguel_periodo').disabled = !document.getElementById('aluguel_check').checked;
        document.getElementById('horas_extras_valor').disabled = !document.getElementById('horas_extras_check').checked;
    });

    // Validação de datas
    document.getElementById('data_inicio').addEventListener('change', function() {
        const dataFim = document.getElementById('data_fim');
        if (this.value > dataFim.value) {
            dataFim.value = this.value;
        }
    });

    document.getElementById('data_fim').addEventListener('change', function() {
        const dataInicio = document.getElementById('data_inicio');
        if (this.value < dataInicio.value) {
            dataInicio.value = this.value;
        }
    });

    // Exportar relatório
    function exportarRelatorio() {
        // Simular exportação (em produção, faria uma requisição ao servidor)
        alert('Relatório exportado com sucesso!');
        // Em produção: window.location.href = 'exportar_lucros.php?' + new URLSearchParams(new FormData(document.querySelector('form')));
    }

    // Imprimir relatório
    function imprimirRelatorio() {
        window.print();
    }

    // Animações de entrada
    document.addEventListener('DOMContentLoaded', function() {
        const elements = document.querySelectorAll('.fade-in');
        elements.forEach((el, index) => {
            el.style.animationDelay = `${index * 0.1}s`;
        });
    });

    // Efeitos de hover nos cartões
    document.querySelectorAll('.stat-card').forEach(card => {
        card.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-5px) scale(1.02)';
        });
        
        card.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0) scale(1)';
        });
    });
</script>
</body>
</html>