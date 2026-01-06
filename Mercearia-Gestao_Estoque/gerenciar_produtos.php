<?php
require 'db.php';
//require 'auth.php';
//requireAnyNivelAcesso(['admin', 'gerente']);

// Configurações de timezone
date_default_timezone_set('Africa/Maputo');

// Paginação
$pagina = isset($_GET['pagina']) ? (int)$_GET['pagina'] : 1;
$por_pagina = 15;
$offset = ($pagina - 1) * $por_pagina;

// Filtros
$filtro = isset($_GET['filtro']) ? $_GET['filtro'] : '';
$categoria_id = isset($_GET['categoria_id']) ? (int)$_GET['categoria_id'] : 0;
$estoque_baixo = isset($_GET['estoque_baixo']) ? 1 : 0;
$status = isset($_GET['status']) ? $_GET['status'] : '';
$ordenar_por = isset($_GET['ordenar_por']) ? $_GET['ordenar_por'] : 'nome';
$ordenar_direcao = isset($_GET['ordenar_direcao']) ? $_GET['ordenar_direcao'] : 'ASC';

// Consulta produtos
$query = "SELECT SQL_CALC_FOUND_ROWS 
                 p.id, p.nome, p.codigo_barras, p.preco_venda, p.preco_custo,
                 p.quantidade_estoque, p.estoque_minimo, p.ativo, p.data_criacao,
                 p.data_validade, p.descricao, p.imagem,
                 c.nome as categoria,
                 (SELECT COUNT(*) FROM itens_venda iv WHERE iv.produto_id = p.id) as total_vendas
          FROM produtos p
          LEFT JOIN categorias c ON p.categoria_id = c.id
          WHERE (p.nome LIKE ? OR p.codigo_barras LIKE ? OR p.descricao LIKE ?)";
$params = ["%$filtro%", "%$filtro%", "%$filtro%"];

if ($categoria_id > 0) {
    $query .= " AND p.categoria_id = ?";
    $params[] = $categoria_id;
}

if ($estoque_baixo) {
    $query .= " AND p.quantidade_estoque < p.estoque_minimo";
}

if ($status === 'ativo') {
    $query .= " AND p.ativo = 1";
} elseif ($status === 'inativo') {
    $query .= " AND p.ativo = 0";
}

// Ordenação
$ordenacoes_validas = ['nome', 'preco_venda', 'quantidade_estoque', 'data_criacao', 'total_vendas'];
$ordenar_por = in_array($ordenar_por, $ordenacoes_validas) ? $ordenar_por : 'nome';
$ordenar_direcao = $ordenar_direcao === 'DESC' ? 'DESC' : 'ASC';

$query .= " ORDER BY $ordenar_por $ordenar_direcao LIMIT $offset, $por_pagina";

$stmt = $mysqli->prepare($query);
if ($params) {
    $stmt->bind_param(str_repeat('s', count($params)), ...$params);
}
$stmt->execute();
$produtos = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Total de produtos para paginação
$total_produtos = $mysqli->query("SELECT FOUND_ROWS()")->fetch_row()[0];
$total_paginas = ceil($total_produtos / $por_pagina);

// Buscar categorias para o filtro
$categorias = $mysqli->query("SELECT id, nome FROM categorias WHERE ativo = 1 ORDER BY nome")->fetch_all(MYSQLI_ASSOC);

// Estatísticas rápidas
$stats = $mysqli->query("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN ativo = 1 THEN 1 ELSE 0 END) as ativos,
        SUM(CASE WHEN quantidade_estoque < estoque_minimo THEN 1 ELSE 0 END) as estoque_baixo,
        SUM(CASE WHEN data_validade < CURDATE() THEN 1 ELSE 0 END) as vencidos,
        AVG(preco_venda) as preco_medio
    FROM produtos
")->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gerenciar Produtos - Sistema Mercearia</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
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
        .stat-card.ativos .stat-number { color: var(--success-color); }
        .stat-card.estoque-baixo .stat-number { color: var(--warning-color); }
        .stat-card.vencidos .stat-number { color: var(--danger-color); }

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

        .form-group label {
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

        .checkbox-group {
            flex-direction: row;
            align-items: center;
            gap: 0.5rem;
        }

        .checkbox-group input[type="checkbox"] {
            width: 18px;
            height: 18px;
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
            cursor: pointer;
            user-select: none;
            transition: var(--transition);
        }

        .data-table th:hover {
            background: #e2e8f0;
        }

        .data-table th.sortable::after {
            content: '↕';
            margin-left: 0.5rem;
            opacity: 0.5;
        }

        .data-table th.sorted-asc::after {
            content: '↑';
            opacity: 1;
        }

        .data-table th.sorted-desc::after {
            content: '↓';
            opacity: 1;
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
            transform: translateX(5px);
        }

        .warning-row {
            background: #fef3c7 !important;
            border-left: 4px solid var(--warning-color);
        }

        .danger-row {
            background: #fee2e2 !important;
            border-left: 4px solid var(--danger-color);
        }

        .stock-info {
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
        }

        .stock-info small {
            color: var(--secondary-color);
            font-size: 0.8rem;
        }

        .status-badge {
            padding: 0.35rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
        }

        .status-badge.active {
            background: #dcfce7;
            color: #166534;
        }

        .status-badge.inactive {
            background: #fef3c7;
            color: #92400e;
        }

        .actions {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
        }

        .btn {
            padding: 0.5rem 1rem;
            border: none;
            border-radius: var(--border-radius);
            font-size: 0.875rem;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .btn-sm {
            padding: 0.375rem 0.75rem;
            font-size: 0.8rem;
        }

        .btn-primary {
            background: var(--primary-color);
            color: white;
        }

        .btn-primary:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
        }

        .btn-success {
            background: var(--success-color);
            color: white;
        }

        .btn-warning {
            background: var(--warning-color);
            color: white;
        }

        .btn-danger {
            background: var(--danger-color);
            color: white;
        }

        .btn-secondary {
            background: var(--secondary-color);
            color: white;
        }

        .btn-outline {
            background: transparent;
            border: 2px solid var(--secondary-color);
            color: var(--secondary-color);
        }

        .btn-outline:hover {
            background: var(--secondary-color);
            color: white;
        }

        .inline-form {
            display: inline;
            margin: 0;
        }

        .pagination {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 2rem;
            padding: 1rem;
            background: rgba(255, 255, 255, 0.95);
            border-radius: var(--border-radius);
            box-shadow: var(--shadow-sm);
        }

        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 1rem;
            margin: 2rem 0;
        }

        .action-btn {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: var(--border-radius);
            padding: 1.5rem 1rem;
            text-align: center;
            text-decoration: none;
            color: var(--dark-color);
            transition: var(--transition);
            box-shadow: var(--shadow-sm);
        }

        .action-btn:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
            color: var(--primary-color);
            text-decoration: none;
        }

        .action-icon {
            font-size: 2rem;
            margin-bottom: 0.5rem;
            display: block;
        }

        .search-box {
            position: relative;
        }

        .search-box .form-control {
            padding-left: 2.5rem;
        }

        .search-box i {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: var(--secondary-color);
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

        .export-buttons {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
        }

        @media (max-width: 768px) {
            .dashboard-container {
                padding: 10px;
            }

            .filtros-form {
                grid-template-columns: 1fr;
            }

            .actions {
                flex-direction: column;
            }

            .pagination {
                flex-direction: column;
                gap: 1rem;
                text-align: center;
            }

            .quick-actions {
                grid-template-columns: repeat(2, 1fr);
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
                        <h1>Gerenciar Produtos 📦</h1>
                        <p class="text-muted">Controle completo do inventário de produtos</p>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="user-menu justify-content-end">
                        <a href="dashboard.php" class="btn btn-outline-primary me-2">
                            <i class="bi bi-speedometer2"></i> Dashboard
                        </a>
                        <div class="export-buttons">
                            <button type="button" class="btn btn-success" onclick="produtoManager.exportar('csv')">
                                <i class="bi bi-file-earmark-spreadsheet"></i> CSV
                            </button>
                            <button type="button" class="btn btn-warning" onclick="produtoManager.exportar('pdf')">
                                <i class="bi bi-file-pdf"></i> PDF
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Stats Grid -->
        <div class="stats-grid fade-in-up">
            <div class="stat-card total">
                <div class="stat-number"><?= $stats['total'] ?></div>
                <div>Total Produtos</div>
            </div>
            <div class="stat-card ativos">
                <div class="stat-number"><?= $stats['ativos'] ?></div>
                <div>Produtos Ativos</div>
            </div>
            <div class="stat-card estoque-baixo">
                <div class="stat-number"><?= $stats['estoque_baixo'] ?></div>
                <div>Estoque Baixo</div>
            </div>
            <div class="stat-card vencidos">
                <div class="stat-number"><?= $stats['vencidos'] ?></div>
                <div>Produtos Vencidos</div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="quick-actions fade-in-up">
            <a href="novo_produto_admin.php" class="action-btn">
                <i class="bi bi-plus-circle action-icon text-primary"></i>
                Novo Produto
            </a>
            <a href="importar_produtos.php" class="action-btn">
                <i class="bi bi-upload action-icon text-success"></i>
                Importar
            </a>
            <a href="categorias.php" class="action-btn">
                <i class="bi bi-tags action-icon text-warning"></i>
                Categorias
            </a>
            <a href="relatorios_estoque.php" class="action-btn">
                <i class="bi bi-graph-up action-icon text-danger"></i>
                Relatórios
            </a>
            <a href="backup_estoque.php" class="action-btn">
                <i class="bi bi-database action-icon text-info"></i>
                Backup
            </a>
        </div>

        <!-- Filtros -->
        <div class="filtros-card fade-in-up">
            <form method="GET" class="filtros-form" id="filtrosForm">
                <div class="form-group">
                    <label for="filtro">Buscar Produtos</label>
                    <div class="search-box">
                        <i class="bi bi-search"></i>
                        <input type="text" id="filtro" name="filtro" class="form-control" 
                               placeholder="Nome, código ou descrição..." value="<?= htmlspecialchars($filtro) ?>">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="categoria_id">Categoria</label>
                    <select id="categoria_id" name="categoria_id" class="form-control">
                        <option value="0">Todas categorias</option>
                        <?php foreach ($categorias as $categoria): ?>
                        <option value="<?= $categoria['id'] ?>" <?= $categoria_id == $categoria['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($categoria['nome']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="status">Status</label>
                    <select id="status" name="status" class="form-control">
                        <option value="">Todos</option>
                        <option value="ativo" <?= $status === 'ativo' ? 'selected' : '' ?>>Ativos</option>
                        <option value="inativo" <?= $status === 'inativo' ? 'selected' : '' ?>>Inativos</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="ordenar_por">Ordenar por</label>
                    <select id="ordenar_por" name="ordenar_por" class="form-control">
                        <option value="nome" <?= $ordenar_por === 'nome' ? 'selected' : '' ?>>Nome</option>
                        <option value="preco_venda" <?= $ordenar_por === 'preco_venda' ? 'selected' : '' ?>>Preço</option>
                        <option value="quantidade_estoque" <?= $ordenar_por === 'quantidade_estoque' ? 'selected' : '' ?>>Estoque</option>
                        <option value="data_criacao" <?= $ordenar_por === 'data_criacao' ? 'selected' : '' ?>>Data</option>
                        <option value="total_vendas" <?= $ordenar_por === 'total_vendas' ? 'selected' : '' ?>>Vendas</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="ordenar_direcao">Direção</label>
                    <select id="ordenar_direcao" name="ordenar_direcao" class="form-control">
                        <option value="ASC" <?= $ordenar_direcao === 'ASC' ? 'selected' : '' ?>>Crescente</option>
                        <option value="DESC" <?= $ordenar_direcao === 'DESC' ? 'selected' : '' ?>>Decrescente</option>
                    </select>
                </div>
                
                <div class="form-group checkbox-group">
                    <input type="checkbox" id="estoque_baixo" name="estoque_baixo" <?= $estoque_baixo ? 'checked' : '' ?>>
                    <label for="estoque_baixo">Apenas estoque baixo</label>
                </div>
                
                <div class="form-group">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-filter"></i> Aplicar Filtros
                    </button>
                    <a href="gerenciar_produtos.php" class="btn btn-outline">Limpar</a>
                </div>
            </form>
        </div>

        <!-- Tabela de Produtos -->
        <div class="info-card fade-in-up">
            <div class="card-header">
                <h4><i class="bi bi-box-seam"></i> Lista de Produtos</h4>
                <div class="d-flex align-items-center gap-2">
                    <span class="text-muted"><?= $total_produtos ?> produtos encontrados</span>
                    <button type="button" class="btn btn-sm btn-outline" onclick="produtoManager.toggleView()">
                        <i class="bi bi-grid" id="viewIcon"></i>
                    </button>
                </div>
            </div>
            
            <div class="table-responsive" id="tableView">
                <table class="data-table" id="produtosTable">
                    <thead>
                        <tr>
                            <th class="sortable <?= $ordenar_por === 'codigo_barras' ? 'sorted-' . strtolower($ordenar_direcao) : '' ?>" 
                                data-sort="codigo_barras">Código</th>
                            <th class="sortable <?= $ordenar_por === 'nome' ? 'sorted-' . strtolower($ordenar_direcao) : '' ?>" 
                                data-sort="nome">Produto</th>
                            <th class="sortable <?= $ordenar_por === 'categoria' ? 'sorted-' . strtolower($ordenar_direcao) : '' ?>" 
                                data-sort="categoria">Categoria</th>
                            <th class="sortable <?= $ordenar_por === 'preco_venda' ? 'sorted-' . strtolower($ordenar_direcao) : '' ?>" 
                                data-sort="preco_venda">Preço</th>
                            <th class="sortable <?= $ordenar_por === 'quantidade_estoque' ? 'sorted-' . strtolower($ordenar_direcao) : '' ?>" 
                                data-sort="quantidade_estoque">Estoque</th>
                            <th class="sortable <?= $ordenar_por === 'total_vendas' ? 'sorted-' . strtolower($ordenar_direcao) : '' ?>" 
                                data-sort="total_vendas">Vendas</th>
                            <th>Status</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($produtos as $produto): 
                            $isLowStock = $produto['quantidade_estoque'] < $produto['estoque_minimo'];
                            $isExpired = $produto['data_validade'] && strtotime($produto['data_validade']) < time();
                            $rowClass = '';
                            if ($isExpired) $rowClass = 'danger-row';
                            elseif ($isLowStock) $rowClass = 'warning-row';
                        ?>
                        <tr class="<?= $rowClass ?>" data-produto-id="<?= $produto['id'] ?>">
                            <td>
                                <div class="fw-bold"><?= $produto['codigo_barras'] ?: 'N/A' ?></div>
                                <?php if ($produto['codigo_barras']): ?>
                                <small class="text-muted cursor-pointer" onclick="produtoManager.copiarCodigo('<?= $produto['codigo_barras'] ?>')">
                                    <i class="bi bi-copy"></i> copiar
                                </small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="fw-bold"><?= htmlspecialchars($produto['nome']) ?></div>
                                <?php if ($produto['descricao']): ?>
                                <small class="text-muted"><?= htmlspecialchars(substr($produto['descricao'], 0, 50)) ?>...</small>
                                <?php endif; ?>
                            </td>
                            <td><?= htmlspecialchars($produto['categoria'] ?? 'Sem categoria') ?></td>
                            <td>
                                <div class="fw-bold text-success"><?= number_format($produto['preco_venda'], 2, ',', '.') ?> MZN</div>
                                <?php if ($produto['preco_custo'] > 0): ?>
                                <small class="text-muted">Custo: <?= number_format($produto['preco_custo'], 2, ',', '.') ?> MZN</small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="stock-info">
                                    <span class="fw-bold <?= $isLowStock ? 'text-warning' : 'text-success' ?>">
                                        <?= $produto['quantidade_estoque'] ?>
                                    </span>
                                    <?php if ($produto['estoque_minimo'] > 0): ?>
                                    <small>Mín: <?= $produto['estoque_minimo'] ?></small>
                                    <?php endif; ?>
                                    <?php if ($isLowStock): ?>
                                    <small class="text-warning"><i class="bi bi-exclamation-triangle"></i> Baixo</small>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td>
                                <span class="fw-bold"><?= $produto['total_vendas'] ?></span>
                                <small class="text-muted d-block">vendas</small>
                            </td>
                            <td>
                                <span class="status-badge <?= $produto['ativo'] ? 'active' : 'inactive' ?>">
                                    <?= $produto['ativo'] ? 'Ativo' : 'Inativo' ?>
                                </span>
                            </td>
                            <td class="actions">
                                <a href="editar_produto.php?id=<?= $produto['id'] ?>" class="btn btn-sm btn-primary" title="Editar">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <a href="reabastecer.php?id=<?= $produto['id'] ?>" class="btn btn-sm btn-success" title="Reabastecer">
                                    <i class="bi bi-cart-plus"></i>
                                </a>
                                <button type="button" class="btn btn-sm btn-info" onclick="produtoManager.verDetalhes(<?= $produto['id'] ?>)" title="Detalhes">
                                    <i class="bi bi-eye"></i>
                                </button>
                                <form action="alterar_status_produto.php" method="POST" class="inline-form">
                                    <input type="hidden" name="id" value="<?= $produto['id'] ?>">
                                    <input type="hidden" name="acao" value="<?= $produto['ativo'] ? 'desativar' : 'ativar' ?>">
                                    <button type="submit" class="btn btn-sm <?= $produto['ativo'] ? 'btn-warning' : 'btn-success' ?>" 
                                            title="<?= $produto['ativo'] ? 'Desativar' : 'Ativar' ?>">
                                        <i class="bi <?= $produto['ativo'] ? 'bi-eye-slash' : 'bi-eye' ?>"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Grid View (Hidden by Default) -->
            <div class="row d-none" id="gridView">
                <?php foreach ($produtos as $produto): 
                    $isLowStock = $produto['quantidade_estoque'] < $produto['estoque_minimo'];
                    $isExpired = $produto['data_validade'] && strtotime($produto['data_validade']) < time();
                ?>
                <div class="col-md-4 mb-3">
                    <div class="card h-100 <?= $isExpired ? 'border-danger' : ($isLowStock ? 'border-warning' : '') ?>">
                        <div class="card-body">
                            <h6 class="card-title"><?= htmlspecialchars($produto['nome']) ?></h6>
                            <p class="card-text text-muted small"><?= $produto['codigo_barras'] ?: 'Sem código' ?></p>
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="fw-bold text-success"><?= number_format($produto['preco_venda'], 2, ',', '.') ?> MZN</span>
                                <span class="status-badge <?= $produto['ativo'] ? 'active' : 'inactive' ?>">
                                    <?= $produto['ativo'] ? 'Ativo' : 'Inativo' ?>
                                </span>
                            </div>
                            <div class="stock-info mb-2">
                                <span class="<?= $isLowStock ? 'text-warning' : 'text-success' ?>">
                                    Estoque: <?= $produto['quantidade_estoque'] ?>
                                </span>
                                <?php if ($isLowStock): ?>
                                <small class="text-warning d-block"><i class="bi bi-exclamation-triangle"></i> Estoque baixo</small>
                                <?php endif; ?>
                            </div>
                            <div class="actions d-grid gap-1">
                                <a href="editar_produto.php?id=<?= $produto['id'] ?>" class="btn btn-sm btn-primary">Editar</a>
                                <a href="reabastecer.php?id=<?= $produto['id'] ?>" class="btn btn-sm btn-success">Reabastecer</a>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        
        <?php if ($total_paginas > 1): ?>
        <div class="pagination fade-in-up">
            <div>
                <?php if ($pagina > 1): ?>
                <a href="?<?= http_build_query(array_merge($_GET, ['pagina' => $pagina - 1])) ?>" class="btn btn-outline">
                    <i class="bi bi-chevron-left"></i> Anterior
                </a>
                <?php endif; ?>
            </div>
            
            <div class="text-center">
                <span>Página <?= $pagina ?> de <?= $total_paginas ?></span>
                <small class="d-block text-muted"><?= $total_produtos ?> produtos no total</small>
            </div>
            
            <div>
                <?php if ($pagina < $total_paginas): ?>
                <a href="?<?= http_build_query(array_merge($_GET, ['pagina' => $pagina + 1])) ?>" class="btn btn-outline">
                    Próxima <i class="bi bi-chevron-right"></i>
                </a>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Sistema Avançado de Gerenciamento de Produtos
        class ProdutoManager {
            constructor() {
                this.currentView = 'table';
                this.init();
            }

            init() {
                this.bindEvents();
                this.initializeSorting();
                this.initializeSearch();
                this.initializeAnimations();
            }

            bindEvents() {
                // Auto-submit do formulário de filtros
                document.querySelectorAll('#filtrosForm select').forEach(select => {
                    select.addEventListener('change', () => {
                        this.debounce(() => document.getElementById('filtrosForm').submit(), 500);
                    });
                });

                // Busca em tempo real
                const searchInput = document.getElementById('filtro');
                if (searchInput) {
                    searchInput.addEventListener('input', this.debounce(() => {
                        document.getElementById('filtrosForm').submit();
                    }, 800));
                }

                // Atalhos de teclado
                document.addEventListener('keydown', (e) => {
                    if (e.ctrlKey || e.metaKey) {
                        switch(e.key) {
                            case 'n':
                                e.preventDefault();
                                window.location.href = 'novo_produto_admin.php';
                                break;
                            case 'f':
                                e.preventDefault();
                                document.getElementById('filtro').focus();
                                break;
                            case 'g':
                                e.preventDefault();
                                this.toggleView();
                                break;
                        }
                    }
                });
            }

            initializeSorting() {
                document.querySelectorAll('.sortable').forEach(header => {
                    header.addEventListener('click', () => {
                        const sortBy = header.dataset.sort;
                        const currentSort = new URLSearchParams(window.location.search).get('ordenar_por');
                        const currentDirection = new URLSearchParams(window.location.search).get('ordenar_direcao');
                        
                        let newDirection = 'ASC';
                        if (currentSort === sortBy) {
                            newDirection = currentDirection === 'ASC' ? 'DESC' : 'ASC';
                        }
                        
                        const url = new URL(window.location.href);
                        url.searchParams.set('ordenar_por', sortBy);
                        url.searchParams.set('ordenar_direcao', newDirection);
                        window.location.href = url.toString();
                    });
                });
            }

            initializeSearch() {
                // Highlight dos termos de busca
                const filtro = '<?= addslashes($filtro) ?>';
                if (filtro) {
                    const regex = new RegExp(`(${filtro})`, 'gi');
                    document.querySelectorAll('#produtosTable td').forEach(td => {
                        td.innerHTML = td.innerHTML.replace(regex, '<mark class="bg-warning">$1</mark>');
                    });
                }
            }

            initializeAnimations() {
                // Animações de entrada
                const elements = document.querySelectorAll('.fade-in-up');
                elements.forEach((el, index) => {
                    el.style.animationDelay = `${index * 0.1}s`;
                });

                // Efeitos de hover
                document.querySelectorAll('.stat-card, .action-btn').forEach(card => {
                    card.addEventListener('mouseenter', function() {
                        this.style.transform = 'translateY(-5px)';
                    });
                    
                    card.addEventListener('mouseleave', function() {
                        this.style.transform = 'translateY(0)';
                    });
                });
            }

            toggleView() {
                const tableView = document.getElementById('tableView');
                const gridView = document.getElementById('gridView');
                const viewIcon = document.getElementById('viewIcon');
                
                if (this.currentView === 'table') {
                    tableView.classList.add('d-none');
                    gridView.classList.remove('d-none');
                    viewIcon.className = 'bi bi-list';
                    this.currentView = 'grid';
                } else {
                    gridView.classList.add('d-none');
                    tableView.classList.remove('d-none');
                    viewIcon.className = 'bi bi-grid';
                    this.currentView = 'table';
                }
            }

            async verDetalhes(produtoId) {
                try {
                    // Simulação de carregamento de detalhes
                    const response = await fetch(`ajax/detalhes_produto.php?id=${produtoId}`);
                    const data = await response.json();
                    
                    if (data.success) {
                        this.mostrarModalDetalhes(data.produto);
                    }
                } catch (error) {
                    console.error('Erro ao carregar detalhes:', error);
                    this.mostrarToast('Erro ao carregar detalhes do produto', 'error');
                }
            }

            mostrarModalDetalhes(produto) {
                // Implementar modal de detalhes
                const modalHtml = `
                    <div class="modal fade" id="detalhesModal" tabindex="-1">
                        <div class="modal-dialog modal-lg">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title">${produto.nome}</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body">
                                    <p>Detalhes do produto aqui...</p>
                                </div>
                            </div>
                        </div>
                    </div>
                `;
                
                document.body.insertAdjacentHTML('beforeend', modalHtml);
                const modal = new bootstrap.Modal(document.getElementById('detalhesModal'));
                modal.show();
            }

            copiarCodigo(codigo) {
                navigator.clipboard.writeText(codigo).then(() => {
                    this.mostrarToast('Código copiado para a área de transferência!', 'success');
                }).catch(() => {
                    this.mostrarToast('Erro ao copiar código', 'error');
                });
            }

            exportar(formato) {
                const filtros = new URLSearchParams(window.location.search);
                filtros.set('export', formato);
                
                this.mostrarToast(`Exportando produtos em ${formato.toUpperCase()}...`, 'info');
                
                // Simulação de exportação
                setTimeout(() => {
                    window.open(`exportar_produtos.php?${filtros.toString()}`, '_blank');
                    this.mostrarToast('Exportação concluída!', 'success');
                }, 1000);
            }

            mostrarToast(mensagem, tipo = 'info') {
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
            }

            debounce(func, wait) {
                let timeout;
                return function executedFunction(...args) {
                    const later = () => {
                        clearTimeout(timeout);
                        func(...args);
                    };
                    clearTimeout(timeout);
                    timeout = setTimeout(later, wait);
                };
            }

            // Métodos adicionais para funcionalidades avançadas
            async atualizarEstoqueRapido(produtoId, novaQuantidade) {
                try {
                    const response = await fetch('ajax/atualizar_estoque.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ produtoId, novaQuantidade })
                    });
                    
                    const data = await response.json();
                    if (data.success) {
                        this.mostrarToast('Estoque atualizado com sucesso!', 'success');
                        // Atualizar a linha da tabela
                        const linha = document.querySelector(`[data-produto-id="${produtoId}"]`);
                        if (linha) {
                            linha.querySelector('.stock-info span').textContent = novaQuantidade;
                        }
                    }
                } catch (error) {
                    this.mostrarToast('Erro ao atualizar estoque', 'error');
                }
            }

            aplicarFiltroRapido(tipo) {
                const url = new URL(window.location.href);
                
                switch(tipo) {
                    case 'estoque-baixo':
                        url.searchParams.set('estoque_baixo', '1');
                        break;
                    case 'ativos':
                        url.searchParams.set('status', 'ativo');
                        break;
                    case 'inativos':
                        url.searchParams.set('status', 'inativo');
                        break;
                    case 'vencidos':
                        url.searchParams.set('filtro', 'vencido');
                        break;
                }
                
                window.location.href = url.toString();
            }
        }

        // Inicializar o gerenciador de produtos
        const produtoManager = new ProdutoManager();

        // Mostrar atalhos disponíveis
        document.addEventListener('keydown', (e) => {
            if (e.key === 'F1') {
                e.preventDefault();
                produtoManager.mostrarToast(`
                    <strong>Atalhos do Teclado:</strong><br>
                    Ctrl+N - Novo Produto<br>
                    Ctrl+F - Buscar<br>
                    Ctrl+G - Alternar Visualização<br>
                    F1 - Ajuda
                `, 'info');
            }
        });
    </script>
</body>
</html>