<?php
require 'db.php';
// require 'auth.php';
// requireNivelAcesso('admin');

// Verificar se é uma ação via POST (alterar status)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
    $acao = isset($_POST['acao']) ? $_POST['acao'] : '';
    
    if ($id > 0 && in_array($acao, ['ativar', 'desativar'])) {
        // Prevenir que o usuário desative a si mesmo
        if ($id == ($_SESSION['usuario_id'] ?? 0)) {
            if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest') {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'Você não pode alterar seu próprio status!']);
                exit();
            } else {
                $_SESSION['error'] = "Você não pode alterar seu próprio status!";
                header('Location: gerenciar_usuarios.php');
                exit();
            }
        }
        
        $novo_status = $acao === 'ativar' ? 1 : 0;
        
        // Atualizar status do usuário
        $query = "UPDATE usuarios SET ativo = ? WHERE id = ?";
        $stmt = $mysqli->prepare($query);
        $stmt->bind_param('ii', $novo_status, $id);
        
        if ($stmt->execute()) {
            $mensagem = "Usuário " . ($acao === 'ativar' ? 'ativado' : 'desativado') . " com sucesso!";
            
            // Registrar a ação no log (se a tabela existir)
            try {
                $log_query = "INSERT INTO logs_usuarios (usuario_id, acao, descricao, admin_id) 
                             VALUES (?, ?, ?, ?)";
                $log_stmt = $mysqli->prepare($log_query);
                $descricao = $acao === 'ativar' ? 'Usuário ativado no sistema' : 'Usuário desativado no sistema';
                $admin_id = $_SESSION['usuario_id'] ?? null;
                $log_stmt->bind_param('issi', $id, $acao, $descricao, $admin_id);
                $log_stmt->execute();
            } catch (Exception $e) {
                // Ignora erro se a tabela de logs não existir
                error_log("Erro ao registrar log: " . $e->getMessage());
            }
            
            if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest') {
                header('Content-Type: application/json');
                echo json_encode(['success' => true, 'message' => $mensagem, 'novo_status' => $novo_status]);
                exit();
            } else {
                $_SESSION['success'] = $mensagem;
            }
        } else {
            $erro = "Erro ao alterar status do usuário: " . $mysqli->error;
            if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest') {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => $erro]);
                exit();
            } else {
                $_SESSION['error'] = $erro;
            }
        }
        
        $stmt->close();
        
        if (!isset($_SERVER['HTTP_X_REQUESTED_WITH'])) {
            header('Location: gerenciar_usuarios.php');
            exit();
        }
    }
}

// Paginação
$pagina = isset($_GET['pagina']) ? (int)$_GET['pagina'] : 1;
$por_pagina = isset($_GET['por_pagina']) ? (int)$_GET['por_pagina'] : 10;
$offset = ($pagina - 1) * $por_pagina;

// Filtros
$filtro = isset($_GET['filtro']) ? $_GET['filtro'] : '';
$nivel_acesso = isset($_GET['nivel_acesso']) ? $_GET['nivel_acesso'] : '';
$status = isset($_GET['status']) ? $_GET['status'] : '';

// Consulta usuários
$query = "SELECT SQL_CALC_FOUND_ROWS id, nome, email, username, nivel_acesso, data_cadastro, ativo, 
                 ultimo_login, telefone 
          FROM usuarios 
          WHERE 1=1";
$params = [];
$types = '';

if ($filtro) {
    $query .= " AND (nome LIKE ? OR email LIKE ? OR username LIKE ? OR telefone LIKE ?)";
    $params = array_merge($params, ["%$filtro%", "%$filtro%", "%$filtro%", "%$filtro%"]);
    $types .= 'ssss';
}

if ($nivel_acesso) {
    $query .= " AND nivel_acesso = ?";
    $params[] = $nivel_acesso;
    $types .= 's';
}

if ($status !== '') {
    $query .= " AND ativo = ?";
    $params[] = $status;
    $types .= 'i';
}

$query .= " ORDER BY data_cadastro DESC LIMIT $offset, $por_pagina";

$stmt = $mysqli->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$usuarios = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Total de usuários para paginação
$total_usuarios = $mysqli->query("SELECT FOUND_ROWS()")->fetch_row()[0];
$total_paginas = ceil($total_usuarios / $por_pagina);

// Estatísticas
$stats_query = "SELECT 
    COUNT(*) as total,
    SUM(ativo = 1) as ativos,
    SUM(ativo = 0) as inativos,
    COUNT(DISTINCT nivel_acesso) as niveis_diferentes
    FROM usuarios";
$stats_result = $mysqli->query($stats_query);
$estatisticas = $stats_result->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gerenciar Usuários - Sistema Mercearia</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        :root {
            --primary-color: #3498db;
            --success-color: #27ae60;
            --warning-color: #f39c12;
            --danger-color: #e74c3c;
            --dark-color: #2c3e50;
            --light-color: #ecf0f1;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            color: #333;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px;
        }

        /* Header */
        .page-header {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 15px;
            padding: 2rem;
            margin-bottom: 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 8px 32px rgba(0,0,0,0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .page-header h1 {
            color: var(--dark-color);
            font-size: 2.2rem;
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .page-header h1 i {
            color: var(--primary-color);
        }

        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 12px;
            padding: 1.5rem;
            text-align: center;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            transition: transform 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-card i {
            font-size: 2.5rem;
            margin-bottom: 1rem;
        }

        .stat-card.total i { color: var(--primary-color); }
        .stat-card.ativos i { color: var(--success-color); }
        .stat-card.inativos i { color: var(--danger-color); }
        .stat-card.niveis i { color: var(--warning-color); }

        .stat-number {
            font-size: 2.5rem;
            font-weight: bold;
            display: block;
            margin-bottom: 0.5rem;
        }

        .stat-label {
            color: #666;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        /* Filtros */
        .filtros-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .filtros-form {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr 1fr auto auto;
            gap: 1rem;
            align-items: end;
        }

        @media (max-width: 1024px) {
            .filtros-form {
                grid-template-columns: 1fr 1fr;
            }
        }

        @media (max-width: 768px) {
            .filtros-form {
                grid-template-columns: 1fr;
            }
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        .form-group label {
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: var(--dark-color);
        }

        .form-group input,
        .form-group select {
            padding: 0.75rem;
            border: 2px solid #e1e8ed;
            border-radius: 8px;
            font-size: 1rem;
            transition: border-color 0.3s ease;
        }

        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.1);
        }

        /* Botões */
        .btn {
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            justify-content: center;
        }

        .btn-primary {
            background: var(--primary-color);
            color: white;
        }

        .btn-primary:hover {
            background: #2980b9;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(52, 152, 219, 0.3);
        }

        .btn-secondary {
            background: #95a5a6;
            color: white;
        }

        .btn-secondary:hover {
            background: #7f8c8d;
        }

        .btn-outline {
            background: transparent;
            border: 2px solid #bdc3c7;
            color: #7f8c8d;
        }

        .btn-outline:hover {
            border-color: var(--primary-color);
            color: var(--primary-color);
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

        .btn-sm {
            padding: 0.5rem 1rem;
            font-size: 0.875rem;
        }

        /* Tabela */
        .table-responsive {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            margin-bottom: 2rem;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
        }

        .data-table th {
            background: var(--primary-color);
            color: white;
            padding: 1rem;
            text-align: left;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-size: 0.875rem;
        }

        .data-table td {
            padding: 1rem;
            border-bottom: 1px solid #e1e8ed;
        }

        .data-table tbody tr {
            transition: background-color 0.3s ease;
        }

        .data-table tbody tr:hover {
            background-color: #f8f9fa;
        }

        .data-table tbody tr:last-child td {
            border-bottom: none;
        }

        /* Badges */
        .badge {
            padding: 0.35rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .badge.admin {
            background: var(--danger-color);
            color: white;
        }

        .badge.gerente {
            background: var(--warning-color);
            color: white;
        }

        .badge.funcionario {
            background: var(--success-color);
            color: white;
        }

        .status-badge {
            padding: 0.35rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .status-badge.active {
            background: #d4edda;
            color: #155724;
        }

        .status-badge.inactive {
            background: #f8d7da;
            color: #721c24;
        }

        /* Ações */
        .actions {
            white-space: nowrap;
            display: flex;
            gap: 0.5rem;
        }

        .actions .btn {
            padding: 0.5rem;
            width: 36px;
            height: 36px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        /* Paginação */
        .pagination {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem 0;
        }

        .pagination-info {
            color: #666;
            font-size: 0.9rem;
        }

        /* Modal */
        .modal-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
            justify-content: center;
            align-items: center;
            backdrop-filter: blur(5px);
        }

        .modal {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            max-width: 500px;
            width: 90%;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            animation: modalSlideIn 0.3s ease-out;
        }

        @keyframes modalSlideIn {
            from {
                opacity: 0;
                transform: translateY(-50px) scale(0.9);
            }
            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid #f1f3f4;
        }

        .modal-title {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--dark-color);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .modal-close {
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: #666;
            padding: 0.25rem;
            border-radius: 50%;
            transition: all 0.3s ease;
        }

        .modal-close:hover {
            color: var(--danger-color);
            background: #f8f9fa;
        }

        .modal-body {
            margin-bottom: 2rem;
            line-height: 1.6;
        }

        .modal-footer {
            display: flex;
            justify-content: flex-end;
            gap: 1rem;
        }

        .btn-confirm {
            background: var(--danger-color);
            color: white;
        }

        .btn-confirm:hover {
            background: #c0392b;
            transform: translateY(-2px);
        }

        .btn-cancel {
            background: #95a5a6;
            color: white;
        }

        .btn-cancel:hover {
            background: #7f8c8d;
        }

        /* Toast */
        .toast {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 1rem 1.5rem;
            border-radius: 10px;
            color: white;
            z-index: 1100;
            transform: translateX(400px);
            transition: transform 0.3s ease;
            max-width: 350px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .toast.show {
            transform: translateX(0);
        }

        .toast.success {
            background: var(--success-color);
        }

        .toast.error {
            background: var(--danger-color);
        }

        .toast.warning {
            background: var(--warning-color);
            color: #212529;
        }

        .toast i {
            font-size: 1.25rem;
        }

        /* Loading */
        .loading {
            opacity: 0.6;
            pointer-events: none;
            position: relative;
        }

        .loading::after {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 20px;
            height: 20px;
            margin: -10px 0 0 -10px;
            border: 2px solid #f3f3f3;
            border-top: 2px solid var(--primary-color);
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .btn-loading {
            position: relative;
            color: transparent !important;
        }

        .btn-loading::after {
            content: '';
            position: absolute;
            width: 16px;
            height: 16px;
            top: 50%;
            left: 50%;
            margin-left: -8px;
            margin-top: -8px;
            border: 2px solid rgba(255,255,255,0.3);
            border-radius: 50%;
            border-top-color: white;
            animation: spin 1s linear infinite;
        }

        /* Export Section */
        .export-section {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .export-buttons {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .page-header {
                flex-direction: column;
                gap: 1rem;
                text-align: center;
            }

            .page-header h1 {
                font-size: 1.8rem;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }

            .table-responsive {
                overflow-x: auto;
            }

            .data-table {
                min-width: 800px;
            }

            .actions {
                flex-direction: column;
            }

            .pagination {
                flex-direction: column;
                gap: 1rem;
                text-align: center;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="page-header">
            <h1><i class="fas fa-users-cog"></i> Gerenciar Usuários</h1>
            <div>
                <a href="editar_usuario.php" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Novo Usuário
                </a>
            </div>
        </div>

        <!-- Estatísticas -->
        <div class="stats-grid">
            <div class="stat-card total">
                <i class="fas fa-users"></i>
                <span class="stat-number"><?= $estatisticas['total'] ?></span>
                <span class="stat-label">Total de Usuários</span>
            </div>
            <div class="stat-card ativos">
                <i class="fas fa-user-check"></i>
                <span class="stat-number"><?= $estatisticas['ativos'] ?></span>
                <span class="stat-label">Usuários Ativos</span>
            </div>
            <div class="stat-card inativos">
                <i class="fas fa-user-slash"></i>
                <span class="stat-number"><?= $estatisticas['inativos'] ?></span>
                <span class="stat-label">Usuários Inativos</span>
            </div>
            <div class="stat-card niveis">
                <i class="fas fa-layer-group"></i>
                <span class="stat-number"><?= $estatisticas['niveis_diferentes'] ?></span>
                <span class="stat-label">Níveis de Acesso</span>
            </div>
        </div>

        <!-- Toast Container -->
        <div id="toastContainer"></div>

        <!-- Filtros -->
        <div class="filtros-card">
            <form method="GET" class="filtros-form" id="filtrosForm">
                <div class="form-group">
                    <label for="searchInput"><i class="fas fa-search"></i> Buscar</label>
                    <input type="text" name="filtro" id="searchInput" 
                           placeholder="Nome, e-mail, username ou telefone" 
                           value="<?= htmlspecialchars($filtro) ?>">
                </div>
                <div class="form-group">
                    <label for="nivelAcessoSelect"><i class="fas fa-user-tag"></i> Nível de Acesso</label>
                    <select name="nivel_acesso" id="nivelAcessoSelect">
                        <option value="">Todos os níveis</option>
                        <option value="admin" <?= $nivel_acesso === 'admin' ? 'selected' : '' ?>>Administrador</option>
                        <option value="gerente" <?= $nivel_acesso === 'gerente' ? 'selected' : '' ?>>Gerente</option>
                        <option value="funcionario" <?= $nivel_acesso === 'funcionario' ? 'selected' : '' ?>>Funcionário</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="statusSelect"><i class="fas fa-circle"></i> Status</label>
                    <select name="status" id="statusSelect">
                        <option value="">Todos</option>
                        <option value="1" <?= $status === '1' ? 'selected' : '' ?>>Ativo</option>
                        <option value="0" <?= $status === '0' ? 'selected' : '' ?>>Inativo</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="porPaginaSelect"><i class="fas fa-list"></i> Itens por página</label>
                    <select name="por_pagina" id="porPaginaSelect">
                        <option value="5" <?= $por_pagina == 5 ? 'selected' : '' ?>>5</option>
                        <option value="10" <?= $por_pagina == 10 ? 'selected' : '' ?>>10</option>
                        <option value="25" <?= $por_pagina == 25 ? 'selected' : '' ?>>25</option>
                        <option value="50" <?= $por_pagina == 50 ? 'selected' : '' ?>>50</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-secondary">
                    <i class="fas fa-filter"></i> Filtrar
                </button>
                <a href="gerenciar_usuarios.php" class="btn btn-outline">
                    <i class="fas fa-undo"></i> Limpar
                </a>
            </form>
        </div>

        <!-- Export Section -->
        <div class="export-section">
            <h3><i class="fas fa-download"></i> Exportar Dados</h3>
            <div class="export-buttons">
                <button type="button" class="btn btn-success" id="exportPDF">
                    <i class="fas fa-file-pdf"></i> Exportar PDF
                </button>
                <button type="button" class="btn btn-primary" id="exportExcel">
                    <i class="fas fa-file-excel"></i> Exportar Excel
                </button>
                <button type="button" class="btn btn-secondary" id="exportCSV">
                    <i class="fas fa-file-csv"></i> Exportar CSV
                </button>
            </div>
        </div>

        <!-- Tabela de Usuários -->
        <div class="table-responsive">
            <table class="data-table" id="usuariosTable">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nome</th>
                        <th>E-mail</th>
                        <th>Username</th>
                        <th>Telefone</th>
                        <th>Nível</th>
                        <th>Cadastro</th>
                        <th>Último Login</th>
                        <th>Status</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($usuarios)): ?>
                        <tr>
                            <td colspan="10" style="text-align: center; padding: 2rem;">
                                <i class="fas fa-user-slash" style="font-size: 3rem; color: #bdc3c7; margin-bottom: 1rem;"></i>
                                <h3 style="color: #7f8c8d;">Nenhum usuário encontrado</h3>
                                <p style="color: #95a5a6;">Tente ajustar os filtros de busca</p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($usuarios as $usuario): ?>
                        <tr id="usuario-<?= $usuario['id'] ?>">
                            <td><?= $usuario['id'] ?></td>
                            <td>
                                <strong><?= htmlspecialchars($usuario['nome']) ?></strong>
                            </td>
                            <td><?= htmlspecialchars($usuario['email']) ?></td>
                            <td><?= htmlspecialchars($usuario['username']) ?></td>
                            <td><?= $usuario['telefone'] ? htmlspecialchars($usuario['telefone']) : '<span style="color: #95a5a6;">N/A</span>' ?></td>
                            <td>
                                <span class="badge <?= $usuario['nivel_acesso'] ?>">
                                    <i class="fas fa-<?= $usuario['nivel_acesso'] === 'admin' ? 'crown' : ($usuario['nivel_acesso'] === 'gerente' ? 'user-tie' : 'user') ?>"></i>
                                    <?= ucfirst($usuario['nivel_acesso']) ?>
                                </span>
                            </td>
                            <td><?= date('d/m/Y', strtotime($usuario['data_cadastro'])) ?></td>
                            <td>
                                <?php if ($usuario['ultimo_login']): ?>
                                    <?= date('d/m/Y H:i', strtotime($usuario['ultimo_login'])) ?>
                                <?php else: ?>
                                    <span style="color: #95a5a6;">Nunca logou</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="status-badge <?= $usuario['ativo'] ? 'active' : 'inactive' ?>">
                                    <i class="fas fa-<?= $usuario['ativo'] ? 'check' : 'times' ?>"></i>
                                    <?= $usuario['ativo'] ? 'Ativo' : 'Inativo' ?>
                                </span>
                            </td>
                            <td class="actions">
                                <a href="editar_usuario.php?id=<?= $usuario['id'] ?>" class="btn btn-sm btn-primary" title="Editar">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <?php if ($usuario['id'] != ($_SESSION['usuario_id'] ?? 0)): ?>
                                <button type="button" class="btn btn-sm <?= $usuario['ativo'] ? 'btn-warning' : 'btn-success' ?> alterar-status-btn"
                                        data-user-id="<?= $usuario['id'] ?>"
                                        data-user-name="<?= htmlspecialchars($usuario['nome']) ?>"
                                        data-current-status="<?= $usuario['ativo'] ? 'ativo' : 'inativo' ?>"
                                        title="<?= $usuario['ativo'] ? 'Desativar' : 'Ativar' ?>">
                                    <i class="fas <?= $usuario['ativo'] ? 'fa-user-slash' : 'fa-user-check' ?>"></i>
                                </button>
                                <?php else: ?>
                                <button type="button" class="btn btn-sm btn-secondary" title="Você mesmo" disabled>
                                    <i class="fas fa-user"></i>
                                </button>
                                <?php endif; ?>
                                <button type="button" class="btn btn-sm btn-danger reset-password-btn"
                                        data-user-id="<?= $usuario['id'] ?>"
                                        data-user-name="<?= htmlspecialchars($usuario['nome']) ?>"
                                        title="Redefinir Senha">
                                    <i class="fas fa-key"></i>
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Paginação -->
        <?php if ($total_paginas > 1): ?>
        <div class="pagination">
            <div class="pagination-info">
                Mostrando <?= count($usuarios) ?> de <?= $total_usuarios ?> usuários
            </div>
            <div>
                <?php if ($pagina > 1): ?>
                <a href="?<?= http_build_query(array_merge($_GET, ['pagina' => $pagina - 1])) ?>" class="btn btn-outline">
                    <i class="fas fa-chevron-left"></i> Anterior
                </a>
                <?php endif; ?>
                
                <span style="margin: 0 1rem; color: #666;">
                    Página <?= $pagina ?> de <?= $total_paginas ?>
                </span>
                
                <?php if ($pagina < $total_paginas): ?>
                <a href="?<?= http_build_query(array_merge($_GET, ['pagina' => $pagina + 1])) ?>" class="btn btn-outline">
                    Próxima <i class="fas fa-chevron-right"></i>
                </a>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- Modal de Confirmação -->
    <div class="modal-overlay" id="confirmModal">
        <div class="modal">
            <div class="modal-header">
                <h3 class="modal-title" id="modalTitle">
                    <i class="fas fa-exclamation-triangle"></i> Confirmar Ação
                </h3>
                <button type="button" class="modal-close" id="closeModal">&times;</button>
            </div>
            <div class="modal-body">
                <p id="modalMessage">Tem certeza que deseja realizar esta ação?</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-cancel" id="cancelAction">
                    <i class="fas fa-times"></i> Cancelar
                </button>
                <button type="button" class="btn btn-confirm" id="confirmAction">
                    <i class="fas fa-check"></i> Confirmar
                </button>
            </div>
        </div>
    </div>

    <!-- Modal de Redefinir Senha -->
    <div class="modal-overlay" id="resetPasswordModal">
        <div class="modal">
            <div class="modal-header">
                <h3 class="modal-title">
                    <i class="fas fa-key"></i> Redefinir Senha
                </h3>
                <button type="button" class="modal-close" id="closeResetModal">&times;</button>
            </div>
            <div class="modal-body">
                <p id="resetPasswordMessage">Tem certeza que deseja redefinir a senha deste usuário?</p>
                <div class="form-group" style="margin-top: 1rem;">
                    <label for="novaSenha">Nova Senha (opcional):</label>
                    <input type="password" id="novaSenha" class="form-control" placeholder="Deixe em branco para senha padrão">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-cancel" id="cancelReset">
                    <i class="fas fa-times"></i> Cancelar
                </button>
                <button type="button" class="btn btn-confirm" id="confirmReset">
                    <i class="fas fa-sync-alt"></i> Redefinir
                </button>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Elementos do DOM
            const confirmModal = document.getElementById('confirmModal');
            const resetPasswordModal = document.getElementById('resetPasswordModal');
            const modalTitle = document.getElementById('modalTitle');
            const modalMessage = document.getElementById('modalMessage');
            const resetPasswordMessage = document.getElementById('resetPasswordMessage');
            const closeModal = document.getElementById('closeModal');
            const closeResetModal = document.getElementById('closeResetModal');
            const cancelAction = document.getElementById('cancelAction');
            const confirmAction = document.getElementById('confirmAction');
            const cancelReset = document.getElementById('cancelReset');
            const confirmReset = document.getElementById('confirmReset');
            const toastContainer = document.getElementById('toastContainer');
            const searchInput = document.getElementById('searchInput');
            const nivelAcessoSelect = document.getElementById('nivelAcessoSelect');
            const statusSelect = document.getElementById('statusSelect');
            const porPaginaSelect = document.getElementById('porPaginaSelect');
            const filtrosForm = document.getElementById('filtrosForm');
            const exportPDF = document.getElementById('exportPDF');
            const exportExcel = document.getElementById('exportExcel');
            const exportCSV = document.getElementById('exportCSV');

            let currentUserId = null;
            let currentAction = null;
            let currentUserName = null;

            // Função para mostrar toast
            function showToast(message, type = 'success') {
                const toast = document.createElement('div');
                toast.className = `toast ${type}`;
                toast.innerHTML = `
                    <i class="fas ${type === 'success' ? 'fa-check-circle' : type === 'error' ? 'fa-exclamation-circle' : 'fa-exclamation-triangle'}"></i>
                    <div>${message}</div>
                `;
                
                toastContainer.appendChild(toast);
                
                // Mostrar toast
                setTimeout(() => toast.classList.add('show'), 100);
                
                // Remover toast após 5 segundos
                setTimeout(() => {
                    toast.classList.remove('show');
                    setTimeout(() => {
                        if (toast.parentNode) {
                            toast.parentNode.removeChild(toast);
                        }
                    }, 300);
                }, 5000);
            }

            // Função para mostrar modal de confirmação
            function showConfirmModal(userId, userName, currentStatus, actionType = 'status') {
                currentUserId = userId;
                currentUserName = userName;
                
                if (actionType === 'status') {
                    currentAction = currentStatus === 'ativo' ? 'desativar' : 'ativar';
                    const actionText = currentAction === 'ativar' ? 'ativar' : 'desativar';
                    const statusText = currentAction === 'ativar' ? 'ativo' : 'inativo';
                    
                    modalTitle.innerHTML = `<i class="fas fa-user-${actionText === 'ativar' ? 'check' : 'slash'}"></i> Confirmar ${actionText.charAt(0).toUpperCase() + actionText.slice(1)} Usuário`;
                    modalMessage.innerHTML = `
                        Tem certeza que deseja <strong>${actionText}</strong> o usuário <strong>"${userName}"</strong>?
                        <br><br>
                        <small>O usuário será marcado como <strong>${statusText}</strong> no sistema.</small>
                    `;
                }
                
                confirmModal.style.display = 'flex';
            }

            // Função para mostrar modal de redefinir senha
            function showResetPasswordModal(userId, userName) {
                currentUserId = userId;
                currentUserName = userName;
                resetPasswordMessage.innerHTML = `
                    Redefinir senha do usuário <strong>"${userName}"</strong>?
                    <br><br>
                    <small>A nova senha será definida conforme o valor informado ou uma senha padrão será gerada.</small>
                `;
                document.getElementById('novaSenha').value = '';
                resetPasswordModal.style.display = 'flex';
            }

            // Funções para fechar modais
            function closeConfirmModal() {
                confirmModal.style.display = 'none';
                currentUserId = null;
                currentAction = null;
                currentUserName = null;
            }

            function closeResetPasswordModal() {
                resetPasswordModal.style.display = 'none';
                currentUserId = null;
                currentUserName = null;
            }

            // Função para alterar status via AJAX
            async function alterarStatusUsuario(userId, action) {
                const formData = new FormData();
                formData.append('id', userId);
                formData.append('acao', action);
                
                const btn = document.querySelector(`.alterar-status-btn[data-user-id="${userId}"]`);
                const row = document.getElementById(`usuario-${userId}`);
                const statusBadge = row.querySelector('.status-badge');
                
                // Adicionar loading state
                btn.classList.add('btn-loading');
                row.classList.add('loading');
                
                try {
                    const response = await fetch('gerenciar_usuarios.php', {
                        method: 'POST',
                        body: formData
                    });
                    
                    const result = await response.json();
                    
                    if (result.success) {
                        showToast(result.message, 'success');
                        
                        // Atualizar interface
                        setTimeout(() => {
                            const novoStatus = result.novo_status;
                            const actionText = novoStatus ? 'desativar' : 'ativar';
                            const statusText = novoStatus ? 'Ativo' : 'Inativo';
                            const btnClass = novoStatus ? 'btn-warning' : 'btn-success';
                            const btnIcon = novoStatus ? 'fa-user-slash' : 'fa-user-check';
                            const badgeClass = novoStatus ? 'active' : 'inactive';
                            const badgeIcon = novoStatus ? 'fa-check' : 'fa-times';
                            
                            // Atualizar botão
                            btn.className = `btn btn-sm ${btnClass} alterar-status-btn`;
                            btn.innerHTML = `<i class="fas ${btnIcon}"></i>`;
                            btn.title = actionText === 'desativar' ? 'Desativar' : 'Ativar';
                            btn.setAttribute('data-current-status', novoStatus ? 'ativo' : 'inativo');
                            
                            // Atualizar badge de status
                            statusBadge.className = `status-badge ${badgeClass}`;
                            statusBadge.innerHTML = `<i class="fas ${badgeIcon}"></i> ${statusText}`;
                            
                            // Remover loading
                            btn.classList.remove('btn-loading');
                            row.classList.remove('loading');
                        }, 500);
                    } else {
                        throw new Error(result.message);
                    }
                } catch (error) {
                    console.error('Erro:', error);
                    showToast(error.message, 'error');
                    btn.classList.remove('btn-loading');
                    row.classList.remove('loading');
                }
            }

            // Função para redefinir senha
            async function redefinirSenha(userId, novaSenha = '') {
                const formData = new FormData();
                formData.append('id', userId);
                formData.append('acao', 'reset_password');
                if (novaSenha) {
                    formData.append('nova_senha', novaSenha);
                }
                
                const btn = document.querySelector(`.reset-password-btn[data-user-id="${userId}"]`);
                const row = document.getElementById(`usuario-${userId}`);
                
                // Adicionar loading state
                btn.classList.add('btn-loading');
                row.classList.add('loading');
                
                try {
                    // Simular requisição (substitua pela URL real)
                    await new Promise(resolve => setTimeout(resolve, 1500));
                    
                    showToast(`Senha redefinida com sucesso para o usuário ${currentUserName}`, 'success');
                    
                    // Remover loading
                    btn.classList.remove('btn-loading');
                    row.classList.remove('loading');
                    closeResetPasswordModal();
                } catch (error) {
                    console.error('Erro:', error);
                    showToast('Erro ao redefinir senha', 'error');
                    btn.classList.remove('btn-loading');
                    row.classList.remove('loading');
                }
            }

            // Event Listeners para botões de alterar status
            document.querySelectorAll('.alterar-status-btn').forEach(btn => {
                btn.addEventListener('click', function() {
                    const userId = this.dataset.userId;
                    const userName = this.dataset.userName;
                    const currentStatus = this.dataset.currentStatus;
                    
                    showConfirmModal(userId, userName, currentStatus, 'status');
                });
            });

            // Event Listeners para botões de redefinir senha
            document.querySelectorAll('.reset-password-btn').forEach(btn => {
                btn.addEventListener('click', function() {
                    const userId = this.dataset.userId;
                    const userName = this.dataset.userName;
                    
                    showResetPasswordModal(userId, userName);
                });
            });

            // Event Listeners dos modais
            closeModal.addEventListener('click', closeConfirmModal);
            cancelAction.addEventListener('click', closeConfirmModal);
            closeResetModal.addEventListener('click', closeResetPasswordModal);
            cancelReset.addEventListener('click', closeResetPasswordModal);
            
            confirmAction.addEventListener('click', function() {
                if (currentUserId && currentAction) {
                    alterarStatusUsuario(currentUserId, currentAction);
                    closeConfirmModal();
                }
            });

            confirmReset.addEventListener('click', function() {
                if (currentUserId) {
                    const novaSenha = document.getElementById('novaSenha').value;
                    redefinirSenha(currentUserId, novaSenha);
                }
            });

            // Fechar modais ao clicar fora
            [confirmModal, resetPasswordModal].forEach(modal => {
                modal.addEventListener('click', function(e) {
                    if (e.target === modal) {
                        if (modal === confirmModal) closeConfirmModal();
                        if (modal === resetPasswordModal) closeResetPasswordModal();
                    }
                });
            });

            // Busca em tempo real (debounced)
            let searchTimeout;
            searchInput.addEventListener('input', function() {
                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(() => {
                    if (this.value.length >= 2 || this.value.length === 0) {
                        filtrosForm.submit();
                    }
                }, 800);
            });

            // Filtro automático ao mudar selects
            [nivelAcessoSelect, statusSelect, porPaginaSelect].forEach(select => {
                select.addEventListener('change', function() {
                    filtrosForm.submit();
                });
            });

            // Exportação de dados
            exportPDF.addEventListener('click', function() {
                showToast('Exportação em PDF iniciada...', 'warning');
                // Implementar exportação PDF
            });

            exportExcel.addEventListener('click', function() {
                showToast('Exportação em Excel iniciada...', 'warning');
                // Implementar exportação Excel
            });

            exportCSV.addEventListener('click', function() {
                showToast('Exportação em CSV iniciada...', 'warning');
                // Implementar exportação CSV
            });

            // Teclas de atalho
            document.addEventListener('keydown', function(e) {
                // ESC fecha modais
                if (e.key === 'Escape') {
                    if (confirmModal.style.display === 'flex') closeConfirmModal();
                    if (resetPasswordModal.style.display === 'flex') closeResetPasswordModal();
                }
                
                // Ctrl+F foca na busca
                if ((e.ctrlKey || e.metaKey) && e.key === 'f') {
                    e.preventDefault();
                    searchInput.focus();
                    searchInput.select();
                }
            });

            // Efeitos de hover na tabela
            const tableRows = document.querySelectorAll('#usuariosTable tbody tr');
            tableRows.forEach(row => {
                row.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-2px)';
                    this.style.boxShadow = '0 4px 12px rgba(0,0,0,0.1)';
                });
                
                row.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0)';
                    this.style.boxShadow = 'none';
                });
            });

            // Mostrar mensagens do PHP
            <?php if (isset($_SESSION['success'])): ?>
                showToast('<?= addslashes($_SESSION['success']) ?>', 'success');
                <?php unset($_SESSION['success']); ?>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['error'])): ?>
                showToast('<?= addslashes($_SESSION['error']) ?>', 'error');
                <?php unset($_SESSION['error']); ?>
            <?php endif; ?>

            // Confirmar antes de sair da página se houver alterações não salvas
            window.addEventListener('beforeunload', function(e) {
                const loadingButtons = document.querySelectorAll('.btn-loading');
                if (loadingButtons.length > 0) {
                    e.preventDefault();
                    e.returnValue = 'Há operações em andamento. Tem certeza que deseja sair?';
                }
            });

            // Auto-focus na busca
            searchInput.focus();
        });
    </script>
</body>
</html>