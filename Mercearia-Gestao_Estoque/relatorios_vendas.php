<?php
session_start();
require 'db.php';
require 'auth.php';

// Verificar se o usuário é administrador
if ($_SESSION['nivel_acesso'] !== 'admin') {
    header("Location: acesso_negado.php");
    exit();
}

// Configurações de timezone
date_default_timezone_set('Africa/Maputo');

// Filtros com validação
$data_inicio = isset($_GET['data_inicio']) ? $_GET['data_inicio'] : date('Y-m-01');
$data_fim = isset($_GET['data_fim']) ? $_GET['data_fim'] : date('Y-m-d');
$vendedor_id = isset($_GET['vendedor_id']) ? intval($_GET['vendedor_id']) : 0;
$status = isset($_GET['status']) ? $_GET['status'] : '';
$categoria_id = isset($_GET['categoria_id']) ? intval($_GET['categoria_id']) : 0;

// Preparar parâmetros para as queries
$params = [];
$types = "";
$query_where = "WHERE 1=1";

// Adicionar filtros condicionais
if (!empty($data_inicio) && !empty($data_fim)) {
    $query_where .= " AND DATE(v.data_venda) BETWEEN ? AND ?";
    $params[] = $data_inicio;
    $params[] = $data_fim;
    $types .= "ss";
}

if ($vendedor_id > 0) {
    $query_where .= " AND v.usuario_id = ?";
    $params[] = $vendedor_id;
    $types .= "i";
}

if (!empty($status)) {
    $query_where .= " AND v.status = ?";
    $params[] = $status;
    $types .= "s";
}

if ($categoria_id > 0) {
    $query_where .= " AND p.categoria_id = ?";
    $params[] = $categoria_id;
    $types .= "i";
}

// Inicializar variáveis para evitar erros
$estatisticas = [
    'total_vendas' => 0,
    'total_receita' => 0,
    'ticket_medio' => 0,
    'clientes_ativos' => 0,
    'vendedores_ativos' => 0,
    'total_descontos' => 0
];

$vendas_por_dia = [];
$top_produtos = [];
$top_vendedores = [];
$vendas_por_pagamento = [];
$vendas_detalhadas = [];

// Estatísticas gerais com prepared statement
try {
    $sql_estatisticas = "
        SELECT 
            COUNT(*) as total_vendas,
            COALESCE(SUM(v.total_final), 0) as total_receita,
            COALESCE(AVG(v.total_final), 0) as ticket_medio,
            COUNT(DISTINCT v.cliente_id) as clientes_ativos,
            COUNT(DISTINCT v.usuario_id) as vendedores_ativos,
            COALESCE(SUM(v.desconto), 0) as total_descontos
        FROM vendas v
        $query_where
    ";
    
    $stmt = $mysqli->prepare($sql_estatisticas);
    
    if ($params) {
        $stmt->bind_param($types, ...$params);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result) {
        $estatisticas = $result->fetch_assoc() ?: $estatisticas;
    }
    $stmt->close();
} catch (Exception $e) {
    error_log("Erro nas estatísticas: " . $e->getMessage());
}

// Vendas por dia (para gráfico)
try {
    $sql_vendas_dia = "
        SELECT 
            DATE(v.data_venda) as data,
            COUNT(*) as quantidade,
            COALESCE(SUM(v.total_final), 0) as total
        FROM vendas v
        $query_where
        GROUP BY DATE(v.data_venda)
        ORDER BY data
    ";
    
    $stmt = $mysqli->prepare($sql_vendas_dia);
    
    if ($params) {
        $stmt->bind_param($types, ...$params);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result) {
        $vendas_por_dia = $result->fetch_all(MYSQLI_ASSOC);
    }
    $stmt->close();
} catch (Exception $e) {
    error_log("Erro em vendas por dia: " . $e->getMessage());
}

// Top produtos - CORRIGIDO: usando itens_venda em vez de venda_detalhes
try {
    $sql_top_produtos = "
        SELECT 
            p.nome,
            p.codigo_barras,
            SUM(iv.quantidade) as quantidade_vendida,
            SUM(iv.quantidade * iv.preco_unitario) as total_vendido
        FROM produtos p
        JOIN itens_venda iv ON p.id = iv.produto_id
        JOIN vendas v ON iv.venda_id = v.id
        $query_where
        GROUP BY p.id, p.nome, p.codigo_barras
        ORDER BY total_vendido DESC
        LIMIT 10
    ";
    
    $stmt = $mysqli->prepare($sql_top_produtos);
    
    if ($params) {
        $stmt->bind_param($types, ...$params);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result) {
        $top_produtos = $result->fetch_all(MYSQLI_ASSOC);
    }
    $stmt->close();
} catch (Exception $e) {
    error_log("Erro no top produtos: " . $e->getMessage());
}

// Top vendedores
try {
    $sql_top_vendedores = "
        SELECT 
            u.nome,
            u.email,
            COUNT(v.id) as vendas_realizadas,
            COALESCE(SUM(v.total_final), 0) as total_vendido,
            COALESCE(AVG(v.total_final), 0) as ticket_medio_vendedor
        FROM usuarios u
        JOIN vendas v ON u.id = v.usuario_id
        $query_where
        GROUP BY u.id, u.nome, u.email
        ORDER BY total_vendido DESC
        LIMIT 10
    ";
    
    $stmt = $mysqli->prepare($sql_top_vendedores);
    
    if ($params) {
        $stmt->bind_param($types, ...$params);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result) {
        $top_vendedores = $result->fetch_all(MYSQLI_ASSOC);
    }
    $stmt->close();
} catch (Exception $e) {
    error_log("Erro no top vendedores: " . $e->getMessage());
}

// Vendas por forma de pagamento
try {
    $sql_pagamento = "
        SELECT 
            forma_pagamento,
            COUNT(*) as quantidade,
            COALESCE(SUM(total_final), 0) as total
        FROM vendas
        $query_where
        GROUP BY forma_pagamento
        ORDER BY total DESC
    ";
    
    $stmt = $mysqli->prepare($sql_pagamento);
    
    if ($params) {
        $stmt->bind_param($types, ...$params);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result) {
        $vendas_por_pagamento = $result->fetch_all(MYSQLI_ASSOC);
    }
    $stmt->close();
} catch (Exception $e) {
    error_log("Erro em vendas por pagamento: " . $e->getMessage());
}

// Lista de vendedores para filtro
try {
    $vendedores = $mysqli->query("SELECT id, nome FROM usuarios WHERE nivel_acesso IN ('admin', 'vendedor') AND ativo = 1")->fetch_all(MYSQLI_ASSOC);
} catch (Exception $e) {
    $vendedores = [];
    error_log("Erro ao carregar vendedores: " . $e->getMessage());
}

// Lista de categorias para filtro
try {
    $categorias = $mysqli->query("SELECT id, nome FROM categorias WHERE ativo = 1")->fetch_all(MYSQLI_ASSOC);
} catch (Exception $e) {
    $categorias = [];
    error_log("Erro ao carregar categorias: " . $e->getMessage());
}

// Lista de vendas detalhadas - CORRIGIDO: usando itens_venda
try {
    $sql_vendas_detalhadas = "
        SELECT 
            v.id,
            v.numero_venda,
            v.data_venda,
            v.total_final as total,
            v.status,
            v.forma_pagamento,
            u.nome as vendedor,
            c.nome as cliente,
            (SELECT COUNT(*) FROM itens_venda WHERE venda_id = v.id) as itens
        FROM vendas v
        JOIN usuarios u ON v.usuario_id = u.id
        LEFT JOIN clientes c ON v.cliente_id = c.id
        $query_where
        ORDER BY v.data_venda DESC
        LIMIT 200
    ";
    
    $stmt = $mysqli->prepare($sql_vendas_detalhadas);
    
    if ($params) {
        $stmt->bind_param($types, ...$params);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result) {
        $vendas_detalhadas = $result->fetch_all(MYSQLI_ASSOC);
    }
    $stmt->close();
} catch (Exception $e) {
    error_log("Erro em vendas detalhadas: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Relatórios de Vendas - Sistema Mercearia</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2.0.0"></script>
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

        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px;
        }

        /* Header */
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

        /* Cartões de Estatísticas */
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
            justify-content: between;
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

        /* Tabelas */
        .tables-section {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
        }

        .table-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.5rem;
        }

        @media (max-width: 1200px) {
            .table-row {
                grid-template-columns: 1fr;
            }
        }

        .table-container {
            background: var(--bg-primary);
            border-radius: var(--border-radius-lg);
            box-shadow: var(--shadow-md);
            overflow: hidden;
            transition: var(--transition);
        }

        .table-container:hover {
            box-shadow: var(--shadow-lg);
        }

        .table-container.full-width {
            grid-column: 1 / -1;
        }

        .table-header {
            padding: 1.5rem;
            background: var(--bg-secondary);
            border-bottom: 1px solid var(--border-light);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .table-header h3 {
            color: var(--text-primary);
            font-size: 1.1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin: 0;
        }

        .table-count {
            color: var(--text-secondary);
            font-size: 0.9rem;
            font-weight: 600;
        }

        .table-responsive {
            overflow-x: auto;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
        }

        .data-table th {
            background: var(--bg-secondary);
            padding: 1rem;
            text-align: left;
            font-weight: 600;
            color: var(--text-secondary);
            font-size: 0.9rem;
            border-bottom: 1px solid var(--border-light);
        }

        .data-table td {
            padding: 1rem;
            border-bottom: 1px solid var(--border-light);
            font-size: 0.9rem;
        }

        .data-table tr:last-child td {
            border-bottom: none;
        }

        .data-table tr:hover {
            background: var(--bg-tertiary);
        }

        .number, .amount {
            text-align: right;
            font-family: 'Courier New', monospace;
            font-weight: 600;
        }

        .amount {
            color: var(--success-color);
        }

        .status-badge {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
        }

        .status-concluida { background: #e6f4ea; color: var(--success-color); }
        .status-pendente { background: #fef7e0; color: var(--warning-color); }
        .status-cancelada { background: #fce8e6; color: var(--danger-color); }

        .action-buttons {
            display: flex;
            gap: 0.5rem;
        }

        .btn-icon {
            width: 32px;
            height: 32px;
            border-radius: var(--border-radius);
            display: flex;
            align-items: center;
            justify-content: center;
            background: var(--bg-secondary);
            color: var(--text-secondary);
            text-decoration: none;
            transition: var(--transition);
        }

        .btn-icon:hover {
            background: var(--primary-color);
            color: white;
            transform: scale(1.1);
        }

        /* Resumo Executivo */
        .executive-summary {
            background: var(--bg-primary);
            border-radius: var(--border-radius-lg);
            box-shadow: var(--shadow-md);
            overflow: hidden;
            margin-top: 2rem;
        }

        .summary-header {
            padding: 1.5rem;
            background: var(--bg-secondary);
            border-bottom: 1px solid var(--border-light);
        }

        .summary-header h3 {
            color: var(--text-primary);
            font-size: 1.1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin: 0;
        }

        .summary-content {
            padding: 1.5rem;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1.5rem;
        }

        .summary-item h4 {
            color: var(--text-primary);
            margin-bottom: 0.5rem;
            font-size: 1rem;
        }

        .summary-item p {
            color: var(--text-secondary);
            line-height: 1.5;
        }

        /* Animações */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @keyframes slideIn {
            from { transform: translateX(-100%); }
            to { transform: translateX(0); }
        }

        .fade-in {
            animation: fadeIn 0.6s ease-out;
        }

        .slide-in {
            animation: slideIn 0.5s ease-out;
        }

        /* Loading */
        .loading {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid #f3f3f3;
            border-top: 3px solid var(--primary-color);
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        /* Responsividade */
        @media (max-width: 768px) {
            .container {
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

        /* Dark mode support */
        @media (prefers-color-scheme: dark) {
            :root {
                --bg-primary: #1e1e1e;
                --bg-secondary: #2d2d2d;
                --bg-tertiary: #3d3d3d;
                --text-primary: #ffffff;
                --text-secondary: #b0b0b0;
                --border-light: #404040;
                --border-medium: #505050;
            }
        }
    </style>
</head>
<body>
    <?php include 'includes/header_admin1.php'; ?>

    <div class="container">
        <div class="page-header fade-in">
            <h1><i class="fas fa-chart-network"></i> Relatórios de Vendas</h1>
            <p>Análise detalhada do desempenho de vendas com insights avançados</p>
        </div>

        <!-- Filtros Expandíveis -->
        <div class="filters-section fade-in">
            <form method="GET" class="filter-form" id="filterForm">
                <div class="form-row">
                    <div class="form-group">
                        <label for="data_inicio"><i class="fas fa-calendar-alt"></i> Data Início</label>
                        <input type="date" id="data_inicio" name="data_inicio" value="<?= $data_inicio ?>">
                    </div>
                    <div class="form-group">
                        <label for="data_fim"><i class="fas fa-calendar-alt"></i> Data Fim</label>
                        <input type="date" id="data_fim" name="data_fim" value="<?= $data_fim ?>">
                    </div>
                    <div class="form-group">
                        <label for="vendedor_id"><i class="fas fa-user-tie"></i> Vendedor</label>
                        <select id="vendedor_id" name="vendedor_id">
                            <option value="">Todos os Vendedores</option>
                            <?php foreach ($vendedores as $vendedor): ?>
                            <option value="<?= $vendedor['id'] ?>" <?= $vendedor_id == $vendedor['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($vendedor['nome']) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="status"><i class="fas fa-tag"></i> Status</label>
                        <select id="status" name="status">
                            <option value="">Todos os Status</option>
                            <option value="concluida" <?= $status == 'concluida' ? 'selected' : '' ?>>Concluída</option>
                            <option value="pendente" <?= $status == 'pendente' ? 'selected' : '' ?>>Pendente</option>
                            <option value="cancelada" <?= $status == 'cancelada' ? 'selected' : '' ?>>Cancelada</option>
                        </select>
                    </div>
                </div>
                
                <!-- Filtros Avançados -->
                <div class="form-row" id="advancedFilters" style="display: none;">
                    <div class="form-group">
                        <label for="categoria_id"><i class="fas fa-tags"></i> Categoria</label>
                        <select id="categoria_id" name="categoria_id">
                            <option value="">Todas as Categorias</option>
                            <?php foreach ($categorias as $categoria): ?>
                            <option value="<?= $categoria['id'] ?>" <?= $categoria_id == $categoria['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($categoria['nome']) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary" id="filterBtn">
                        <i class="fas fa-filter"></i> Aplicar Filtros
                    </button>
                    <button type="button" onclick="exportarRelatorio('excel')" class="btn btn-success">
                        <i class="fas fa-file-excel"></i> Exportar Excel
                    </button>
                    <button type="button" onclick="exportarRelatorio('pdf')" class="btn btn-danger">
                        <i class="fas fa-file-pdf"></i> Exportar PDF
                    </button>
                    <button type="button" onclick="imprimirRelatorio()" class="btn btn-secondary">
                        <i class="fas fa-print"></i> Imprimir
                    </button>
                    <button type="button" onclick="toggleAdvancedFilters()" class="btn btn-outline">
                        <i class="fas fa-cogs"></i> Filtros Avançados
                    </button>
                    <a href="?" class="btn btn-outline">
                        <i class="fas fa-sync"></i> Limpar Filtros
                    </a>
                </div>
            </form>
        </div>

        <!-- Cartões de Estatísticas -->
        <div class="stats-cards">
            <div class="stat-card total fade-in">
                <div class="stat-icon">
                    <i class="fas fa-shopping-cart"></i>
                </div>
                <div class="stat-content">
                    <h3><?= $estatisticas['total_vendas'] ?></h3>
                    <p>Total de Vendas</p>
                </div>
            </div>
            <div class="stat-card revenue fade-in">
                <div class="stat-icon">
                    <i class="fas fa-money-bill-wave"></i>
                </div>
                <div class="stat-content">
                    <h3><?= number_format($estatisticas['total_receita'], 2, ',', '.') ?> MZN</h3>
                    <p>Receita Total</p>
                </div>
            </div>
            <div class="stat-card average fade-in">
                <div class="stat-icon">
                    <i class="fas fa-receipt"></i>
                </div>
                <div class="stat-content">
                    <h3><?= number_format($estatisticas['ticket_medio'], 2, ',', '.') ?> MZN</h3>
                    <p>Ticket Médio</p>
                </div>
            </div>
            <div class="stat-card customers fade-in">
                <div class="stat-icon">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-content">
                    <h3><?= $estatisticas['clientes_ativos'] ?></h3>
                    <p>Clientes Ativos</p>
                </div>
            </div>
            <div class="stat-card discounts fade-in">
                <div class="stat-icon">
                    <i class="fas fa-tag"></i>
                </div>
                <div class="stat-content">
                    <h3><?= number_format($estatisticas['total_descontos'], 2, ',', '.') ?> MZN</h3>
                    <p>Total em Descontos</p>
                </div>
            </div>
        </div>

        <!-- Gráficos -->
        <div class="charts-section">
            <div class="chart-container">
                <div class="chart-header">
                    <h3><i class="fas fa-chart-line"></i> Vendas por Dia</h3>
                    <div class="chart-actions">
                        <button onclick="toggleChartType('vendasChart')" class="btn-icon" title="Alternar tipo de gráfico">
                            <i class="fas fa-sync"></i>
                        </button>
                    </div>
                </div>
                <div class="chart-wrapper">
                    <canvas id="vendasChart"></canvas>
                </div>
            </div>

            <div class="chart-container">
                <div class="chart-header">
                    <h3><i class="fas fa-credit-card"></i> Formas de Pagamento</h3>
                </div>
                <div class="chart-wrapper">
                    <canvas id="pagamentoChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Tabelas -->
        <div class="tables-section">
            <div class="table-row">
                <!-- Top Produtos -->
                <div class="table-container">
                    <div class="table-header">
                        <h3><i class="fas fa-cube"></i> Top 10 Produtos</h3>
                        <span class="table-count"><?= count($top_produtos) ?> produtos</span>
                    </div>
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Produto</th>
                                    <th>Quantidade</th>
                                    <th>Total Vendido</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($top_produtos as $produto): ?>
                                <tr>
                                    <td>
                                        <strong><?= htmlspecialchars($produto['nome']) ?></strong>
                                        <?php if ($produto['codigo_barras']): ?>
                                        <br><small style="color: var(--text-light);"><?= $produto['codigo_barras'] ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td class="number"><?= number_format($produto['quantidade_vendida'], 0, ',', '.') ?></td>
                                    <td class="amount"><?= number_format($produto['total_vendido'], 2, ',', '.') ?> MZN</td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Top Vendedores -->
                <div class="table-container">
                    <div class="table-header">
                        <h3><i class="fas fa-user-tie"></i> Top 10 Vendedores</h3>
                        <span class="table-count"><?= count($top_vendedores) ?> vendedores</span>
                    </div>
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Vendedor</th>
                                    <th>Vendas</th>
                                    <th>Total</th>
                                    <th>Ticket Médio</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($top_vendedores as $vendedor): ?>
                                <tr>
                                    <td>
                                        <strong><?= htmlspecialchars($vendedor['nome']) ?></strong>
                                        <?php if ($vendedor['email']): ?>
                                        <br><small style="color: var(--text-light);"><?= $vendedor['email'] ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td class="number"><?= $vendedor['vendas_realizadas'] ?></td>
                                    <td class="amount"><?= number_format($vendedor['total_vendido'], 2, ',', '.') ?> MZN</td>
                                    <td class="amount"><?= number_format($vendedor['ticket_medio_vendedor'], 2, ',', '.') ?> MZN</td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Vendas Detalhadas -->
            <div class="table-container full-width">
                <div class="table-header">
                    <h3><i class="fas fa-list"></i> Vendas Detalhadas</h3>
                    <div>
                        <span class="table-count"><?= count($vendas_detalhadas) ?> vendas</span>
                        <button onclick="toggleVendasTable()" class="btn-icon" style="margin-left: 1rem;" title="Expandir/Recolher">
                            <i class="fas fa-chevron-down"></i>
                        </button>
                    </div>
                </div>
                <div class="table-responsive" id="vendasTable">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Nº Venda</th>
                                <th>Data/Hora</th>
                                <th>Vendedor</th>
                                <th>Cliente</th>
                                <th>Itens</th>
                                <th>Total</th>
                                <th>Pagamento</th>
                                <th>Status</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($vendas_detalhadas as $venda): ?>
                            <tr>
                                <td><strong>#<?= $venda['numero_venda'] ?></strong></td>
                                <td><?= date('d/m/Y H:i', strtotime($venda['data_venda'])) ?></td>
                                <td><?= htmlspecialchars($venda['vendedor']) ?></td>
                                <td><?= $venda['cliente'] ? htmlspecialchars($venda['cliente']) : '<span style="color: var(--text-light);">Consumidor Final</span>' ?></td>
                                <td class="number"><?= $venda['itens'] ?></td>
                                <td class="amount"><?= number_format($venda['total'], 2, ',', '.') ?> MZN</td>
                                <td>
                                    <span class="status-badge" style="background: #e8f0fe; color: var(--primary-color);">
                                        <?= ucfirst($venda['forma_pagamento']) ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="status-badge status-<?= $venda['status'] ?>">
                                        <?= ucfirst($venda['status']) ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="detalhes_venda.php?id=<?= $venda['id'] ?>" class="btn-icon" title="Ver Detalhes">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <?php if ($venda['status'] == 'pendente'): ?>
                                        <a href="editar_venda.php?id=<?= $venda['id'] ?>" class="btn-icon" title="Editar">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Resumo Executivo -->
        <div class="executive-summary fade-in">
            <div class="summary-header">
                <h3><i class="fas fa-file-alt"></i> Resumo Executivo</h3>
            </div>
            <div class="summary-content">
                <div class="summary-item">
                    <h4>📅 Período Analisado</h4>
                    <p><?= date('d/m/Y', strtotime($data_inicio)) ?> a <?= date('d/m/Y', strtotime($data_fim)) ?></p>
                </div>
                <div class="summary-item">
                    <h4>📊 Desempenho Geral</h4>
                    <p>
                        <?= $estatisticas['total_vendas'] ?> vendas realizadas, 
                        gerando <?= number_format($estatisticas['total_receita'], 2, ',', '.') ?> MZN em receita.
                        Ticket médio de <?= number_format($estatisticas['ticket_medio'], 2, ',', '.') ?> MZN.
                    </p>
                </div>
                <div class="summary-item">
                    <h4>👥 Participação no Mercado</h4>
                    <p>
                        <?= $estatisticas['clientes_ativos'] ?> clientes ativos e 
                        <?= $estatisticas['vendedores_ativos'] ?> vendedores ativos no período.
                    </p>
                </div>
            </div>
        </div>
    </div>

    <?php include 'includes/footer.php'; ?>

    <script>
        // Gráfico de Vendas por Dia
        const vendasCtx = document.getElementById('vendasChart').getContext('2d');
        let vendasChart = new Chart(vendasCtx, {
            type: 'bar',
            data: {
                labels: <?= json_encode(array_map(function($item) {
                    return date('d/m', strtotime($item['data']));
                }, $vendas_por_dia)) ?>,
                datasets: [{
                    label: 'Quantidade de Vendas',
                    data: <?= json_encode(array_column($vendas_por_dia, 'quantidade')) ?>,
                    backgroundColor: 'rgba(78, 115, 223, 0.8)',
                    borderColor: 'rgba(78, 115, 223, 1)',
                    borderWidth: 1,
                    yAxisID: 'y'
                }, {
                    label: 'Total (MZN)',
                    data: <?= json_encode(array_column($vendas_por_dia, 'total')) ?>,
                    type: 'line',
                    borderColor: 'rgba(28, 200, 138, 1)',
                    backgroundColor: 'rgba(28, 200, 138, 0.1)',
                    borderWidth: 2,
                    fill: true,
                    tension: 0.4,
                    yAxisID: 'y1'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: {
                    mode: 'index',
                    intersect: false,
                },
                plugins: {
                    tooltip: {
                        backgroundColor: 'rgba(0, 0, 0, 0.8)',
                        titleFont: { size: 14 },
                        bodyFont: { size: 13 },
                        padding: 12,
                        cornerRadius: 6
                    },
                    legend: {
                        labels: {
                            font: { size: 12 },
                            usePointStyle: true
                        }
                    }
                },
                scales: {
                    y: {
                        type: 'linear',
                        display: true,
                        position: 'left',
                        title: {
                            display: true,
                            text: 'Quantidade de Vendas',
                            font: { size: 12 }
                        },
                        grid: {
                            color: 'rgba(0, 0, 0, 0.1)'
                        }
                    },
                    y1: {
                        type: 'linear',
                        display: true,
                        position: 'right',
                        title: {
                            display: true,
                            text: 'Total (MZN)',
                            font: { size: 12 }
                        },
                        grid: {
                            drawOnChartArea: false,
                        },
                    }
                }
            }
        });

        // Gráfico de Formas de Pagamento
        const pagamentoCtx = document.getElementById('pagamentoChart').getContext('2d');
        const pagamentoChart = new Chart(pagamentoCtx, {
            type: 'doughnut',
            data: {
                labels: <?= json_encode(array_column($vendas_por_pagamento, 'forma_pagamento')) ?>,
                datasets: [{
                    data: <?= json_encode(array_column($vendas_por_pagamento, 'total')) ?>,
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
                            padding: 15,
                            font: { size: 11 }
                        }
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                const label = context.label || '';
                                const value = context.raw || 0;
                                const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                const percentage = Math.round((value / total) * 100);
                                return `${label}: ${value.toLocaleString('pt-PT', {minimumFractionDigits: 2})} MZN (${percentage}%)`;
                            }
                        }
                    }
                }
            }
        });

        // Funções JavaScript Avançadas
        function toggleAdvancedFilters() {
            const advancedFilters = document.getElementById('advancedFilters');
            const btn = event.target;
            
            if (advancedFilters.style.display === 'none') {
                advancedFilters.style.display = 'block';
                btn.innerHTML = '<i class="fas fa-cogs"></i> Ocultar Filtros';
                advancedFilters.classList.add('slide-in');
            } else {
                advancedFilters.style.display = 'none';
                btn.innerHTML = '<i class="fas fa-cogs"></i> Filtros Avançados';
            }
        }

        function toggleVendasTable() {
            const table = document.getElementById('vendasTable');
            const btn = event.target.closest('button');
            const icon = btn.querySelector('i');
            
            if (table.style.display === 'none') {
                table.style.display = 'block';
                icon.className = 'fas fa-chevron-up';
            } else {
                table.style.display = 'none';
                icon.className = 'fas fa-chevron-down';
            }
        }

        function toggleChartType(chartId) {
            if (vendasChart.config.type === 'bar') {
                vendasChart.config.type = 'line';
                vendasChart.update();
            } else {
                vendasChart.config.type = 'bar';
                vendasChart.update();
            }
        }

        function exportarRelatorio(tipo) {
            const btn = event.target;
            const originalHTML = btn.innerHTML;
            
            // Mostrar loading
            btn.innerHTML = '<div class="loading"></div> Exportando...';
            btn.disabled = true;
            
            // Simular processamento
            setTimeout(() => {
                if (tipo === 'excel') {
                    alert('Relatório exportado para Excel com sucesso!');
                    // Em produção: window.location.href = 'exportar_excel.php?' + new URLSearchParams(new FormData(document.getElementById('filterForm')));
                } else if (tipo === 'pdf') {
                    alert('Relatório exportado para PDF com sucesso!');
                    // Em produção: window.location.href = 'exportar_pdf.php?' + new URLSearchParams(new FormData(document.getElementById('filterForm')));
                }
                
                // Restaurar botão
                btn.innerHTML = originalHTML;
                btn.disabled = false;
            }, 2000);
        }

        function imprimirRelatorio() {
            window.print();
        }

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

        // Efeitos de hover nos cartões
        document.querySelectorAll('.stat-card').forEach(card => {
            card.addEventListener('mouseenter', function() {
                this.style.transform = 'translateY(-5px) scale(1.02)';
            });
            
            card.addEventListener('mouseleave', function() {
                this.style.transform = 'translateY(0) scale(1)';
            });
        });

        // Busca em tempo real nas tabelas
        function filtrarTabela(inputId, tableId) {
            const input = document.getElementById(inputId);
            const table = document.getElementById(tableId);
            const filter = input.value.toLowerCase();
            const rows = table.getElementsByTagName('tr');
            
            for (let i = 1; i < rows.length; i++) {
                const cells = rows[i].getElementsByTagName('td');
                let found = false;
                
                for (let j = 0; j < cells.length; j++) {
                    if (cells[j].textContent.toLowerCase().includes(filter)) {
                        found = true;
                        break;
                    }
                }
                
                rows[i].style.display = found ? '' : 'none';
            }
        }

        // Atualizar estatísticas em tempo real
        function atualizarEstatisticas() {
            // Em produção, faria uma requisição AJAX para atualizar as estatísticas
            console.log('Atualizando estatísticas...');
        }

        // Inicialização
        document.addEventListener('DOMContentLoaded', function() {
            // Adicionar animações de entrada
            const elements = document.querySelectorAll('.fade-in');
            elements.forEach((el, index) => {
                el.style.animationDelay = `${index * 0.1}s`;
            });
            
            // Configurar tooltips
            const tooltips = document.querySelectorAll('[title]');
            tooltips.forEach(tooltip => {
                tooltip.addEventListener('mouseenter', function(e) {
                    // Implementar tooltip customizado se necessário
                });
            });
        });

        // Modo escuro/claro
        function toggleDarkMode() {
            document.body.classList.toggle('dark-mode');
            localStorage.setItem('darkMode', document.body.classList.contains('dark-mode'));
        }

        // Carregar preferência do modo
        if (localStorage.getItem('darkMode') === 'true') {
            document.body.classList.add('dark-mode');
        }
    </script>
</body>
</html>