<?php
require 'db.php';
//require 'auth.php';
//requireAnyNivelAcesso(['admin', 'gerente']);

// Configurações de timezone
date_default_timezone_set('Africa/Maputo');

// Filtros
$data_inicio = $_GET['data_inicio'] ?? date('Y-m-01');
$data_fim = $_GET['data_fim'] ?? date('Y-m-t');
$categoria_id = $_GET['categoria_id'] ?? 0;
$tipo_relatorio = $_GET['tipo_relatorio'] ?? 'estoque_atual';
$ordenar_por = $_GET['ordenar_por'] ?? 'nome';

// Consultas base
$where_conditions = [];
$params = [];
$types = '';

// Aplicar filtros
if ($categoria_id > 0) {
    $where_conditions[] = "p.categoria_id = ?";
    $params[] = $categoria_id;
    $types .= 'i';
}

$where_sql = $where_conditions ? "WHERE " . implode(" AND ", $where_conditions) : "";

// CORREÇÃO: Estatísticas gerais usando prepared statements
$estatisticas = [];
if (!empty($where_conditions)) {
    $stmt = $mysqli->prepare("
        SELECT 
            COUNT(*) as total_produtos,
            SUM(p.quantidade_estoque) as total_estoque,
            SUM(p.quantidade_estoque * p.preco_custo) as valor_total_estoque,
            SUM(CASE WHEN p.quantidade_estoque < p.estoque_minimo THEN 1 ELSE 0 END) as produtos_baixo_estoque,
            SUM(CASE WHEN p.data_validade < CURDATE() THEN 1 ELSE 0 END) as produtos_vencidos,
            AVG(p.preco_venda) as preco_medio_venda
        FROM produtos p
        $where_sql
    ");
    
    if ($stmt) {
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $result = $stmt->get_result();
        $estatisticas = $result->fetch_assoc();
        $stmt->close();
    }
} else {
    $result = $mysqli->query("
        SELECT 
            COUNT(*) as total_produtos,
            SUM(p.quantidade_estoque) as total_estoque,
            SUM(p.quantidade_estoque * p.preco_custo) as valor_total_estoque,
            SUM(CASE WHEN p.quantidade_estoque < p.estoque_minimo THEN 1 ELSE 0 END) as produtos_baixo_estoque,
            SUM(CASE WHEN p.data_validade < CURDATE() THEN 1 ELSE 0 END) as produtos_vencidos,
            AVG(p.preco_venda) as preco_medio_venda
        FROM produtos p
    ");
    $estatisticas = $result->fetch_assoc();
}

// CORREÇÃO: Produtos por categoria (sem parâmetros, então pode usar query direto)
$produtos_por_categoria = [];
$result = $mysqli->query("
    SELECT 
        c.nome as categoria,
        COUNT(*) as total_produtos,
        SUM(p.quantidade_estoque) as total_estoque,
        SUM(p.quantidade_estoque * p.preco_custo) as valor_estoque,
        AVG(p.preco_venda) as preco_medio
    FROM produtos p
    JOIN categorias c ON p.categoria_id = c.id
    GROUP BY c.id, c.nome
    ORDER BY valor_estoque DESC
");
if ($result) {
    $produtos_por_categoria = $result->fetch_all(MYSQLI_ASSOC);
}

// CORREÇÃO: Movimentações do período (usando prepared statements para segurança)
$movimentacoes = [];
$stmt = $mysqli->prepare("
    SELECT 
        DATE(h.data_movimento) as data,
        COUNT(*) as total_movimentacoes,
        SUM(CASE WHEN h.tipo_movimento = 'entrada' THEN h.quantidade ELSE 0 END) as entradas,
        SUM(CASE WHEN h.tipo_movimento = 'saida' THEN h.quantidade ELSE 0 END) as saidas,
        SUM(CASE WHEN h.tipo_movimento = 'entrada' THEN h.quantidade * h.preco_custo ELSE 0 END) as valor_entradas,
        SUM(CASE WHEN h.tipo_movimento = 'saida' THEN h.quantidade * h.preco_custo ELSE 0 END) as valor_saidas
    FROM historico_estoque h
    WHERE h.data_movimento BETWEEN ? AND ?
    GROUP BY DATE(h.data_movimento)
    ORDER BY data DESC
    LIMIT 30
");

if ($stmt) {
    $data_fim_completa = $data_fim . ' 23:59:59';
    $stmt->bind_param('ss', $data_inicio, $data_fim_completa);
    $stmt->execute();
    $result = $stmt->get_result();
    $movimentacoes = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}

// CORREÇÃO: Produtos mais vendidos (usando prepared statements)
$produtos_mais_vendidos = [];
$stmt = $mysqli->prepare("
    SELECT 
        p.nome,
        p.codigo_barras,
        c.nome as categoria,
        SUM(iv.quantidade) as total_vendido,
        SUM(iv.subtotal) as valor_total_vendas,
        p.quantidade_estoque
    FROM itens_venda iv
    JOIN produtos p ON iv.produto_id = p.id
    JOIN categorias c ON p.categoria_id = c.id
    JOIN vendas v ON iv.venda_id = v.id
    WHERE v.data_venda BETWEEN ? AND ?
    GROUP BY p.id, p.nome, p.codigo_barras, c.nome, p.quantidade_estoque
    ORDER BY total_vendido DESC
    LIMIT 10
");

if ($stmt) {
    $data_fim_completa = $data_fim . ' 23:59:59';
    $stmt->bind_param('ss', $data_inicio, $data_fim_completa);
    $stmt->execute();
    $result = $stmt->get_result();
    $produtos_mais_vendidos = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}

// Obter categorias para filtro
$categorias = [];
$result = $mysqli->query("SELECT id, nome FROM categorias WHERE ativo = 1 ORDER BY nome");
if ($result) {
    $categorias = $result->fetch_all(MYSQLI_ASSOC);
}

// CORREÇÃO: Garantir que os arrays existam mesmo quando vazios
$estatisticas = $estatisticas ?: [
    'total_produtos' => 0,
    'total_estoque' => 0,
    'valor_total_estoque' => 0,
    'produtos_baixo_estoque' => 0,
    'produtos_vencidos' => 0,
    'preco_medio_venda' => 0
];

$produtos_por_categoria = $produtos_por_categoria ?: [];
$movimentacoes = $movimentacoes ?: [];
$produtos_mais_vendidos = $produtos_mais_vendidos ?: [];
$categorias = $categorias ?: [];
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Relatórios de Estoque - Sistema Mercearia</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        /* O restante do CSS permanece igual */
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

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: var(--border-radius);
            box-shadow: var(--shadow-md);
            padding: 1.5rem;
            text-align: center;
            transition: var(--transition);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
        }

        .stat-number {
            font-size: 2rem;
            font-weight: 800;
            margin-bottom: 0.5rem;
        }

        .stat-card.total .stat-number { color: var(--primary-color); }
        .stat-card.valor .stat-number { color: var(--success-color); }
        .stat-card.baixo .stat-number { color: var(--warning-color); }
        .stat-card.vencido .stat-number { color: var(--danger-color); }

        .filtros-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: var(--border-radius-lg);
            box-shadow: var(--shadow-md);
            padding: 1.5rem;
            margin-bottom: 2rem;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .filtros-form {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            align-items: end;
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        .form-label {
            font-weight: 600;
            margin-bottom: 0.5rem;
            color: var(--dark-color);
        }

        .form-control {
            padding: 0.75rem 1rem;
            border: 2px solid #e2e8f0;
            border-radius: var(--border-radius);
            font-size: 0.9rem;
            transition: var(--transition);
            background: rgba(255, 255, 255, 0.8);
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
        }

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

        .table-responsive {
            border-radius: var(--border-radius);
            overflow: hidden;
            box-shadow: var(--shadow-sm);
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            background: white;
        }

        .data-table th {
            background: var(--light-color);
            font-weight: 600;
            color: var(--secondary-color);
            border: none;
            padding: 1rem;
            text-align: left;
        }

        .data-table td {
            padding: 1rem;
            border-bottom: 1px solid #f1f5f9;
            vertical-align: middle;
        }

        .data-table tbody tr {
            transition: var(--transition);
        }

        .data-table tbody tr:hover {
            background: #f8fafc;
        }

        .btn {
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: var(--border-radius);
            font-size: 0.9rem;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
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

        .btn-warning {
            background: var(--warning-color);
            color: white;
        }

        .btn-outline {
            background: transparent;
            border: 2px solid var(--secondary-color);
            color: var(--secondary-color);
        }

        .export-buttons {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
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

        .progress {
            height: 8px;
            background: #e2e8f0;
            border-radius: 10px;
            overflow: hidden;
            margin: 0.5rem 0;
        }

        .progress-bar {
            height: 100%;
            background: var(--gradient-success);
            transition: width 0.3s ease;
        }

        @media (max-width: 768px) {
            .dashboard-container {
                padding: 10px;
            }

            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .filtros-form {
                grid-template-columns: 1fr;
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
                        <h1>Relatórios de Estoque 📊</h1>
                        <p class="text-muted">Análise completa do inventário e movimentações</p>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="user-menu justify-content-end">
                        <a href="gerenciar_produtos.php" class="btn btn-outline me-2">
                            <i class="bi bi-arrow-left"></i> Voltar
                        </a>
                        <div class="export-buttons">
                            <button type="button" class="btn btn-success" onclick="relatorioManager.exportar('pdf')">
                                <i class="bi bi-file-pdf"></i> PDF
                            </button>
                            <button type="button" class="btn btn-warning" onclick="relatorioManager.exportar('excel')">
                                <i class="bi bi-file-spreadsheet"></i> Excel
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Estatísticas Gerais -->
        <div class="stats-grid fade-in-up">
            <div class="stat-card total">
                <div class="stat-number"><?= $estatisticas['total_produtos'] ?></div>
                <div>Total de Produtos</div>
            </div>
            <div class="stat-card valor">
                <div class="stat-number"><?= number_format($estatisticas['valor_total_estoque'] ?? 0, 2, ',', '.') ?></div>
                <div>Valor em Estoque</div>
                <small>MZN</small>
            </div>
            <div class="stat-card baixo">
                <div class="stat-number"><?= $estatisticas['produtos_baixo_estoque'] ?></div>
                <div>Estoque Baixo</div>
                <small>Produtos</small>
            </div>
            <div class="stat-card vencido">
                <div class="stat-number"><?= $estatisticas['produtos_vencidos'] ?></div>
                <div>Produtos Vencidos</div>
                <small>Itens</small>
            </div>
        </div>

        <!-- Filtros -->
        <div class="filtros-card fade-in-up">
            <form method="GET" class="filtros-form">
                <div class="form-group">
                    <label class="form-label" for="data_inicio">Data Início</label>
                    <input type="date" id="data_inicio" name="data_inicio" class="form-control" 
                           value="<?= $data_inicio ?>">
                </div>
                
                <div class="form-group">
                    <label class="form-label" for="data_fim">Data Fim</label>
                    <input type="date" id="data_fim" name="data_fim" class="form-control" 
                           value="<?= $data_fim ?>">
                </div>
                
                <div class="form-group">
                    <label class="form-label" for="categoria_id">Categoria</label>
                    <select id="categoria_id" name="categoria_id" class="form-control">
                        <option value="0">Todas as categorias</option>
                        <?php foreach ($categorias as $categoria): ?>
                        <option value="<?= $categoria['id'] ?>" <?= $categoria_id == $categoria['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($categoria['nome']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label class="form-label" for="tipo_relatorio">Tipo de Relatório</label>
                    <select id="tipo_relatorio" name="tipo_relatorio" class="form-control">
                        <option value="estoque_atual" <?= $tipo_relatorio == 'estoque_atual' ? 'selected' : '' ?>>Estoque Atual</option>
                        <option value="movimentacoes" <?= $tipo_relatorio == 'movimentacoes' ? 'selected' : '' ?>>Movimentações</option>
                        <option value="vendas" <?= $tipo_relatorio == 'vendas' ? 'selected' : '' ?>>Produtos Mais Vendidos</option>
                        <option value="categorias" <?= $tipo_relatorio == 'categorias' ? 'selected' : '' ?>>Por Categoria</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-filter"></i> Aplicar Filtros
                    </button>
                    <a href="relatorios_estoque.php" class="btn btn-outline">Limpar</a>
                </div>
            </form>
        </div>

        <!-- Gráfico de Distribuição por Categoria -->
        <?php if (!empty($produtos_por_categoria)): ?>
        <div class="chart-container fade-in-up">
            <div class="card-header">
                <h4><i class="bi bi-pie-chart"></i> Distribuição por Categoria</h4>
                <span class="text-muted">Valor em estoque por categoria</span>
            </div>
            <div class="chart-wrapper">
                <canvas id="categoriaChart"></canvas>
            </div>
        </div>
        <?php endif; ?>

        <!-- Produtos por Categoria -->
        <?php if (!empty($produtos_por_categoria)): ?>
        <div class="info-card fade-in-up">
            <div class="card-header">
                <h4><i class="bi bi-grid"></i> Estoque por Categoria</h4>
                <span class="text-muted">Resumo por categoria</span>
            </div>

            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Categoria</th>
                            <th>Produtos</th>
                            <th>Estoque Total</th>
                            <th>Valor em Estoque</th>
                            <th>Preço Médio</th>
                            <th>% do Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $valor_total = array_sum(array_column($produtos_por_categoria, 'valor_estoque'));
                        foreach ($produtos_por_categoria as $categoria): 
                            $percentual = $valor_total > 0 ? ($categoria['valor_estoque'] / $valor_total) * 100 : 0;
                        ?>
                        <tr>
                            <td><?= htmlspecialchars($categoria['categoria']) ?></td>
                            <td><?= $categoria['total_produtos'] ?></td>
                            <td><?= number_format($categoria['total_estoque'], 0, ',', '.') ?></td>
                            <td><?= number_format($categoria['valor_estoque'], 2, ',', '.') ?> MZN</td>
                            <td><?= number_format($categoria['preco_medio'], 2, ',', '.') ?> MZN</td>
                            <td>
                                <div class="progress" style="width: 100px;">
                                    <div class="progress-bar" style="width: <?= $percentual ?>%"></div>
                                </div>
                                <small><?= number_format($percentual, 1) ?>%</small>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>

        <!-- Produtos Mais Vendidos -->
        <?php if (!empty($produtos_mais_vendidos)): ?>
        <div class="info-card fade-in-up">
            <div class="card-header">
                <h4><i class="bi bi-trophy"></i> Produtos Mais Vendidos</h4>
                <span class="text-muted">Período: <?= date('d/m/Y', strtotime($data_inicio)) ?> - <?= date('d/m/Y', strtotime($data_fim)) ?></span>
            </div>

            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Produto</th>
                            <th>Categoria</th>
                            <th>Quantidade Vendida</th>
                            <th>Valor Total</th>
                            <th>Estoque Atual</th>
                            <th>Giro</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($produtos_mais_vendidos as $produto): ?>
                        <tr>
                            <td>
                                <strong><?= htmlspecialchars($produto['nome']) ?></strong>
                                <?php if ($produto['codigo_barras']): ?>
                                <br><small class="text-muted"><?= $produto['codigo_barras'] ?></small>
                                <?php endif; ?>
                            </td>
                            <td><?= htmlspecialchars($produto['categoria']) ?></td>
                            <td class="fw-bold text-success"><?= number_format($produto['total_vendido'], 0, ',', '.') ?></td>
                            <td><?= number_format($produto['valor_total_vendas'], 2, ',', '.') ?> MZN</td>
                            <td><?= number_format($produto['quantidade_estoque'], 0, ',', '.') ?></td>
                            <td>
                                <?php 
                                $giro = $produto['quantidade_estoque'] > 0 ? ($produto['total_vendido'] / $produto['quantidade_estoque']) : 0;
                                $cor = $giro > 1 ? 'text-success' : ($giro > 0.5 ? 'text-warning' : 'text-danger');
                                ?>
                                <span class="fw-bold <?= $cor ?>"><?= number_format($giro, 2) ?>x</span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>

        <!-- Movimentações Recentes -->
        <?php if (!empty($movimentacoes)): ?>
        <div class="info-card fade-in-up">
            <div class="card-header">
                <h4><i class="bi bi-arrow-left-right"></i> Movimentações Recentes</h4>
                <span class="text-muted">Últimas 30 dias</span>
            </div>

            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Data</th>
                            <th>Entradas</th>
                            <th>Saídas</th>
                            <th>Saldo</th>
                            <th>Valor Entradas</th>
                            <th>Valor Saídas</th>
                            <th>Saldo Financeiro</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($movimentacoes as $movimento): 
                            $saldo = $movimento['entradas'] - $movimento['saidas'];
                            $saldo_financeiro = $movimento['valor_entradas'] - $movimento['valor_saidas'];
                        ?>
                        <tr>
                            <td><?= date('d/m/Y', strtotime($movimento['data'])) ?></td>
                            <td class="text-success">+<?= number_format($movimento['entradas'], 0, ',', '.') ?></td>
                            <td class="text-danger">-<?= number_format($movimento['saidas'], 0, ',', '.') ?></td>
                            <td class="fw-bold <?= $saldo >= 0 ? 'text-success' : 'text-danger' ?>">
                                <?= $saldo >= 0 ? '+' : '' ?><?= number_format($saldo, 0, ',', '.') ?>
                            </td>
                            <td class="text-success"><?= number_format($movimento['valor_entradas'], 2, ',', '.') ?> MZN</td>
                            <td class="text-danger"><?= number_format($movimento['valor_saidas'], 2, ',', '.') ?> MZN</td>
                            <td class="fw-bold <?= $saldo_financeiro >= 0 ? 'text-success' : 'text-danger' ?>">
                                <?= $saldo_financeiro >= 0 ? '+' : '' ?><?= number_format($saldo_financeiro, 2, ',', '.') ?> MZN
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>

        <?php if (empty($produtos_por_categoria) && empty($produtos_mais_vendidos) && empty($movimentacoes)): ?>
        <div class="info-card fade-in-up">
            <div class="card-header">
                <h4><i class="bi bi-info-circle"></i> Informação</h4>
            </div>
            <div class="text-center py-4">
                <p class="text-muted">Nenhum dado encontrado para os filtros selecionados.</p>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Sistema Avançado de Relatórios
        class RelatorioManager {
            constructor() {
                this.init();
            }

            init() {
                this.initializeCharts();
                this.bindEvents();
            }

            initializeCharts() {
                // Gráfico de Pizza - Distribuição por Categoria
                const categoriaCtx = document.getElementById('categoriaChart');
                if (categoriaCtx) {
                    const categoriaChart = new Chart(categoriaCtx, {
                        type: 'doughnut',
                        data: {
                            labels: <?= json_encode(array_column($produtos_por_categoria, 'categoria')) ?>,
                            datasets: [{
                                data: <?= json_encode(array_column($produtos_por_categoria, 'valor_estoque')) ?>,
                                backgroundColor: [
                                    '#6366f1', '#10b981', '#f59e0b', '#ef4444', '#8b5cf6',
                                    '#06b6d4', '#84cc16', '#f97316', '#8b5cf6', '#ec4899'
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
                                    position: 'right',
                                    labels: {
                                        padding: 20,
                                        usePointStyle: true
                                    }
                                },
                                tooltip: {
                                    callbacks: {
                                        label: function(context) {
                                            const label = context.label || '';
                                            const value = context.parsed;
                                            const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                            const percentage = Math.round((value / total) * 100);
                                            return `${label}: ${value.toLocaleString('pt-BR', {style: 'currency', currency: 'MZN'})} (${percentage}%)`;
                                        }
                                    }
                                }
                            },
                            cutout: '60%'
                        }
                    });
                }
            }

            bindEvents() {
                // Atualização automática ao alterar filtros
                const tipoRelatorio = document.getElementById('tipo_relatorio');
                if (tipoRelatorio) {
                    tipoRelatorio.addEventListener('change', () => {
                        this.atualizarRelatorio();
                    });
                }

                // Atalhos de teclado
                document.addEventListener('keydown', (e) => {
                    if (e.ctrlKey || e.metaKey) {
                        switch(e.key) {
                            case 'p':
                                e.preventDefault();
                                this.exportar('pdf');
                                break;
                            case 'e':
                                e.preventDefault();
                                this.exportar('excel');
                                break;
                        }
                    }
                });
            }

            atualizarRelatorio() {
                // Em produção, isso faria uma requisição AJAX para atualizar os dados
                this.mostrarToast('Atualizando relatório...', 'info');
            }

            exportar(formato) {
                const filtros = new URLSearchParams(window.location.search);
                filtros.set('export', formato);
                
                this.mostrarToast(`Gerando relatório em ${formato.toUpperCase()}...`, 'info');
                
                // Simulação de geração de relatório
                setTimeout(() => {
                    window.open(`exportar_relatorio_estoque.php?${filtros.toString()}`, '_blank');
                    this.mostrarToast('Relatório gerado com sucesso!', 'success');
                }, 1500);
            }

            mostrarToast(mensagem, tipo = 'info', duracao = 5000) {
                const toast = document.createElement('div');
                toast.className = `toast align-items-center text-bg-${tipo} border-0 position-fixed`;
                toast.style.cssText = 'top: 20px; right: 20px; z-index: 9999;';
                toast.innerHTML = `
                    <div class="d-flex">
                        <div class="toast-body">${mensagem}</div>
                        <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
                    </div>
                `;
                
                document.body.appendChild(toast);
                const bsToast = new bootstrap.Toast(toast);
                bsToast.show();
                
                toast.addEventListener('hidden.bs.toast', () => {
                    toast.remove();
                });

                if (duracao > 0) {
                    setTimeout(() => bsToast.hide(), duracao);
                }
            }
        }

        // Inicializar gerenciador de relatórios
        const relatorioManager = new RelatorioManager();

        // Mostrar atalhos disponíveis
        document.addEventListener('keydown', (e) => {
            if (e.key === 'F1') {
                e.preventDefault();
                relatorioManager.mostrarToast(`
                    <strong>Atalhos do Teclado:</strong><br>
                    Ctrl+P - Exportar PDF<br>
                    Ctrl+E - Exportar Excel<br>
                    F1 - Ajuda
                `, 'info', 8000);
            }
        });
    </script>
</body>
</html>