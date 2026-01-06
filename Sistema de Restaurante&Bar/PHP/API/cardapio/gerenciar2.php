<?php
session_start();
include '../../Conexao-e-Acesso-Seguranca/conexao.php';

if (!isset($_SESSION['usuario_id'])) {
    header("Location: ./../../../login.html");
    exit;
}

$uid = (int)$_SESSION['usuario_id'];
$sql = "SELECT id, nome, email, cargo, foto_perfil, ultimo_login, nivel_acesso FROM usuarios WHERE id = ?";
$stmt = $mysqli->prepare($sql);
$stmt->bind_param("i", $uid);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user) {
    session_destroy();
    header("Location: ./../../../login.html?error=invalid_user");
    exit;
}

// Proteção CSRF
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Atualiza último acesso
$mysqli->query("UPDATE usuarios SET ultimo_login = NOW() WHERE id = $uid");

// Verifica permissões
$isAdmin = in_array($user['nivel_acesso'], ['gerente', 'patrao', 'admin', 'administrador']);

// CRUD do Cardápio
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verifica CSRF
    if (!isset($_POST['csrf_token']) || empty($_POST['csrf_token'])) {
        $_SESSION['mensagem'] = ['tipo' => 'erro', 'texto' => 'Token de segurança não fornecido!'];
        header("Location: gerenciar.php");
        exit;
    }
    
    if ($_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $_SESSION['mensagem'] = ['tipo' => 'erro', 'texto' => 'Token de segurança inválido!'];
        header("Location: gerenciar.php");
        exit;
    }

    // Adicionar Produto
    if (isset($_POST['adicionar'])) {
        $requiredFields = ['nome', 'descricao', 'categoria_id', 'preco', 'tipo_cardapio'];
        foreach ($requiredFields as $field) {
            if (empty($_POST[$field])) {
                $_SESSION['mensagem'] = ['tipo' => 'erro', 'texto' => "O campo $field é obrigatório!"];
                header("Location: gerenciar.php");
                exit;
            }
        }

        // Preparar dados
        $nome = $mysqli->real_escape_string($_POST['nome']);
        $descricao = $mysqli->real_escape_string($_POST['descricao']);
        $categoria = $mysqli->real_escape_string($_POST['categoria'] ?? '');
        $preco = (float)$_POST['preco'];
        $custo = (float)($_POST['custo'] ?? 0);
        $estoque = (int)($_POST['quantidade_estoque'] ?? 0);
        $categoria_id = (int)$_POST['categoria_id'];
        $tempo_preparo = (int)($_POST['tempo_preparo'] ?? 15);
        $tipo_cardapio = $mysqli->real_escape_string($_POST['tipo_cardapio']);
        $destaque = isset($_POST['destaque']) ? 1 : 0;
        $disponivel = isset($_POST['disponivel']) ? 1 : 0;
        $preco_promocional = !empty($_POST['preco_promocional']) ? (float)$_POST['preco_promocional'] : null;

        // Determina a tabela correta
        $tabela = ($tipo_cardapio === 'bar') ? 'cardapio_bar' : 'cardapio_dia';

        // Inserir produto
        $sql = "INSERT INTO $tabela (
                    nome, descricao, categoria, preco, custo, categoria_id, 
                    data_registro, tempo_preparo, ativo, destaque, disponivel,
                    preco_promocional
                ) VALUES (
                    ?, ?, ?, ?, ?, ?, NOW(), ?, 1, ?, ?, ?
                )";

        $stmt = $mysqli->prepare($sql);
        $stmt->bind_param("ssddiiiiid", $nome, $descricao, $categoria, $preco, $custo, 
                          $categoria_id, $tempo_preparo, $destaque, $disponivel, $preco_promocional);

        if ($stmt->execute()) {
            $_SESSION['mensagem'] = ['tipo' => 'sucesso', 'texto' => 'Item adicionado com sucesso!'];
            
            // Registrar atividade
            $acao = "Adicionou item ao cardápio ($tipo_cardapio): $nome";
            $mysqli->query("INSERT INTO logs_atividade (funcionario_id, nome_funcionario, acao, setor, data_hora) 
                           VALUES ($uid, '{$user['nome']}', '$acao', 'Cardápio', NOW())");
        } else {
            $_SESSION['mensagem'] = ['tipo' => 'erro', 'texto' => 'Erro ao adicionar item: ' . $stmt->error];
        }
        $stmt->close();
    }

    // Editar Produto
    if (isset($_POST['editar'])) {
        $id = (int)$_POST['id'];
        $tipo_cardapio = $mysqli->real_escape_string($_POST['tipo_cardapio']);
        $nome = $mysqli->real_escape_string($_POST['nome']);
        $descricao = $mysqli->real_escape_string($_POST['descricao']);
        $categoria = $mysqli->real_escape_string($_POST['categoria'] ?? '');
        $preco = (float)$_POST['preco'];
        $custo = (float)($_POST['custo'] ?? 0);
        $tempo_preparo = (int)($_POST['tempo_preparo'] ?? 15);
        $destaque = isset($_POST['destaque']) ? 1 : 0;
        $disponivel = isset($_POST['disponivel']) ? 1 : 0;
        $preco_promocional = !empty($_POST['preco_promocional']) ? (float)$_POST['preco_promocional'] : null;

        $tabela = ($tipo_cardapio === 'bar') ? 'cardapio_bar' : 'cardapio_dia';

        $sql = "UPDATE $tabela SET 
                nome=?, descricao=?, categoria=?, preco=?, custo=?, tempo_preparo=?,
                destaque=?, disponivel=?, preco_promocional=?
                WHERE id=?";

        $stmt = $mysqli->prepare($sql);
        $stmt->bind_param("sssddiiidi", $nome, $descricao, $categoria, $preco, $custo, 
                         $tempo_preparo, $destaque, $disponivel, $preco_promocional, $id);

        if ($stmt->execute()) {
            $_SESSION['mensagem'] = ['tipo' => 'sucesso', 'texto' => 'Item atualizado com sucesso!'];
            
            // Registrar atividade
            $acao = "Atualizou item do cardápio ($tipo_cardapio): $nome";
            $mysqli->query("INSERT INTO logs_atividade (funcionario_id, nome_funcionario, acao, setor, data_hora) 
                           VALUES ($uid, '{$user['nome']}', '$acao', 'Cardápio', NOW())");
        } else {
            $_SESSION['mensagem'] = ['tipo' => 'erro', 'texto' => 'Erro ao atualizar item: ' . $stmt->error];
        }
        $stmt->close();
    }

    // Excluir Produto
    if (isset($_POST['excluir'])) {
        $id = (int)$_POST['id'];
        $tipo_cardapio = $mysqli->real_escape_string($_POST['tipo_cardapio']);
        $tabela = ($tipo_cardapio === 'bar') ? 'cardapio_bar' : 'cardapio_dia';
        
        // Primeiro obtemos o nome do item para registrar no log
        $sql_nome = "SELECT nome FROM $tabela WHERE id = ?";
        $stmt_nome = $mysqli->prepare($sql_nome);
        $stmt_nome->bind_param("i", $id);
        $stmt_nome->execute();
        $result = $stmt_nome->get_result();
        $item = $result->fetch_assoc();
        $stmt_nome->close();
        
        $stmt = $mysqli->prepare("DELETE FROM $tabela WHERE id = ?");
        $stmt->bind_param("i", $id);

        if ($stmt->execute()) {
            $_SESSION['mensagem'] = ['tipo' => 'sucesso', 'texto' => 'Item excluído com sucesso!'];
            
            // Registrar atividade
            if ($item) {
                $acao = "Removeu item do cardápio ($tipo_cardapio): {$item['nome']}";
                $mysqli->query("INSERT INTO logs_atividade (funcionario_id, nome_funcionario, acao, setor, data_hora) 
                               VALUES ($uid, '{$user['nome']}', '$acao', 'Cardápio', NOW())");
            }
        } else {
            $_SESSION['mensagem'] = ['tipo' => 'erro', 'texto' => 'Erro ao excluir item: ' . $stmt->error];
        }
        $stmt->close();
    }

    header("Location: gerenciar.php");
    exit;
}

// Estatísticas do Cardápio 
$estatisticas = [
    'alertas' => 0,
    'pedidos_hoje' => 0,
    'novos_clientes' => 0
];  
// Obtém estatísticas do banco de dados 
$result = $mysqli->query("SELECT COUNT(*) as total FROM pedidos WHERE DATE(data_pedido) = CURDATE()");  
if ($result) {
    $estatisticas['pedidos_hoje'] = $result->fetch_assoc()['total'];
}   
$result = $mysqli->query("SELECT COUNT(*) as total FROM clientes WHERE DATE(data_cadastro) = CURDATE()");   
if ($result) {
    $estatisticas['novos_clientes'] = $result->fetch_assoc()['total'];
}   
// Obtém o nome da empresa e a versão do sistema    
$configs = [];  
$result = $mysqli->query("SELECT nome_restaurante, versao_sistema FROM configuracoes LIMIT 1"); 
if ($result) {
    $configs = $result->fetch_assoc();
} else {
    $configs = ['nome_restaurante' => 'Sistema', 'versao_sistema' => '1.0.0'];
}   

// Listar produtos dos dois cardápios
$cardapio_dia = $mysqli->query("SELECT *, 'dia' as tipo_cardapio FROM cardapio_dia WHERE ativo = 1 ORDER BY categoria, nome");
$cardapio_bar = $mysqli->query("SELECT *, 'bar' as tipo_cardapio FROM cardapio_bar WHERE ativo = 1 ORDER BY categoria, nome");

// Listar categorias para o formulário
$categorias = $mysqli->query("SELECT id, nome FROM categorias ORDER BY nome");
?>

<!DOCTYPE html>
<html lang="pt-BR" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Gerenciamento de Cardápio">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <meta name="csrf-token" content="<?= $_SESSION['csrf_token'] ?>">

    <title>Gerenciar Cardápio | <?= htmlspecialchars($configs['nome_empresa'] ?? 'Sistema') ?></title>

    <!-- Fontes Google -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- CSS Principal do Admin -->
    <link rel="stylesheet" href="../../css/admin5bb.css?v=<?= $configs['versao_sistema'] ?? '1.0.0' ?>">
    <link rel="stylesheet" href="../../../CSS/admin5bb.css">

    <!-- Estilo personalizado com tema azul e branco -->
    <style>
        :root {
            --primary-color: #1a73e8;
            --primary-light: #4285f4;
            --primary-dark: #0d47a1;
            --secondary-color: #f8f9fa;
            --text-color: #202124;
            --text-light: #5f6368;
            --border-color: #dadce0;
            --success-color: #34a853;
            --warning-color: #fbbc05;
            --danger-color: #ea4335;
            --info-color: #4285f4;
            --bg-color: #ffffff;
            --sidebar-bg: #1a73e8;
            --sidebar-text: #ffffff;
            --sidebar-hover: #0d47a1;
        }

        body, html {
            font-family: 'Poppins', Arial, sans-serif;
            background: var(--bg-color);
            color: var(--text-color);
            margin: 0;
            padding: 0;
        }

        .admin-container {
            display: flex;
            min-height: 100vh;
        }

        .admin-sidebar {
            background: var(--sidebar-bg);
            color: var(--sidebar-text);
            width: 260px;
            min-width: 220px;
            transition: width 0.2s;
        }

        .admin-main {
            flex: 1;
            background: var(--bg-color);
            padding: 2rem 2.5rem;
        }

        .admin-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: var(--bg-color);
            padding: 1.2rem 0;
            border-bottom: 1px solid var(--border-color);
        }

        .cardapio-table table {
            width: 100%;
            border-collapse: collapse;
            background: var(--bg-color);
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .cardapio-table th, .cardapio-table td {
            padding: 0.85rem 1rem;
            text-align: left;
            border-bottom: 1px solid var(--border-color);
        }

        .cardapio-table th {
            background: #f3f4f6;
            font-weight: 600;
            color: var(--text-color);
        }

        .btn-primary {
            background: var(--primary-color);
            color: white;
            border: none;
            border-radius: 4px;
            padding: 0.6em 1.2em;
            font-size: 1em;
            cursor: pointer;
            transition: background 0.2s;
        }

        .btn-primary:hover {
            background: var(--primary-dark);
        }

        .btn-secondary {
            background: #e5e7eb;
            color: var(--text-color);
            border: none;
            border-radius: 4px;
            padding: 0.6em 1.2em;
            font-size: 1em;
            cursor: pointer;
            transition: background 0.2s;
        }

        .btn-secondary:hover {
            background: #d1d5db;
        }

        .btn-editar, .btn-excluir {
            background: none;
            border: none;
            cursor: pointer;
            font-size: 1.1em;
            margin-right: 0.5em;
        }

        .btn-editar {
            color: var(--primary-color);
        }

        .btn-excluir {
            color: var(--danger-color);
        }

        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0; top: 0; right: 0; bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            align-items: center;
            justify-content: center;
        }

        .modal-content {
            background: var(--bg-color);
            border-radius: 8px;
            padding: 2rem;
            max-width: 600px;
            margin: auto;
            position: relative;
            box-shadow: 0 8px 32px rgba(0,0,0,0.1);
        }

        .close-modal {
            position: absolute;
            right: 1.2rem;
            top: 1.2rem;
            font-size: 1.3em;
            color: var(--text-color);
            cursor: pointer;
        }

        .form-group label {
            font-weight: 500;
            margin-bottom: 0.3em;
            display: block;
            color: var(--text-color);
        }

        .form-group input, .form-group textarea, .form-group select {
            width: 100%;
            padding: 0.5em 0.8em;
            border: 1px solid var(--border-color);
            border-radius: 4px;
            font-size: 1em;
            margin-bottom: 1em;
            background: var(--bg-color);
            color: var(--text-color);
        }

        .form-row {
            display: flex;
            gap: 1.2em;
        }

        .form-row .form-group {
            flex: 1;
        }

        .form-actions {
            display: flex;
            justify-content: flex-end;
            gap: 1em;
            margin-top: 1.2em;
        }

        .alert {
            padding: 1em 1.5em;
            border-radius: 4px;
            margin-bottom: 1.5em;
            font-size: 1em;
        }

        .alert-sucesso, .alert-success {
            background: #e6f4ea;
            color: #34a853;
            border-left: 4px solid #34a853;
        }

        .alert-erro, .alert-error {
            background: #fce8e6;
            color: #d93025;
            border-left: 4px solid #d93025;
        }

        .alert-dismissible .close-alert {
            background: none;
            border: none;
            float: right;
            font-size: 1.1em;
            color: inherit;
            cursor: pointer;
        }

        .badge {
            display: inline-block;
            padding: 0.25em 0.4em;
            font-size: 75%;
            font-weight: 700;
            line-height: 1;
            text-align: center;
            white-space: nowrap;
            vertical-align: baseline;
            border-radius: 0.25rem;
        }

        .badge-primary {
            color: #fff;
            background-color: var(--primary-color);
        }

        .badge-success {
            color: #fff;
            background-color: var(--success-color);
        }

        .badge-warning {
            color: #212529;
            background-color: var(--warning-color);
        }

        .badge-danger {
            color: #fff;
            background-color: var(--danger-color);
        }

        .cardapio-tabs {
            display: flex;
            margin-bottom: 1.5rem;
            border-bottom: 1px solid var(--border-color);
        }

        .cardapio-tab {
            padding: 0.75rem 1.5rem;
            cursor: pointer;
            border-bottom: 3px solid transparent;
            font-weight: 500;
        }

        .cardapio-tab.active {
            border-bottom-color: var(--primary-color);
            color: var(--primary-color);
        }

        .cardapio-section {
            background: var(--bg-color);
            border-radius: 8px;
            box-shadow: 0 1px 2px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
            overflow: hidden;
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem 1.5rem;
            border-bottom: 1px solid var(--border-color);
        }

        .section-header h2 {
            margin: 0;
            font-size: 1.25rem;
            color: var(--text-color);
        }

        .status-badge {
            display: inline-block;
            padding: 0.25em 0.4em;
            font-size: 75%;
            font-weight: 700;
            line-height: 1;
            text-align: center;
            white-space: nowrap;
            vertical-align: baseline;
            border-radius: 0.25rem;
        }

        .status-ativo {
            color: #fff;
            background-color: var(--success-color);
        }

        .status-inativo {
            color: #fff;
            background-color: var(--danger-color);
        }

        .status-destaque {
            color: #212529;
            background-color: var(--warning-color);
        }

        .checkbox-container {
            display: flex;
            align-items: center;
            margin-bottom: 1em;
        }

        .checkbox-container input[type="checkbox"] {
            margin-right: 0.5em;
        }

        .preco-promocional {
            color: var(--danger-color);
            text-decoration: line-through;
            margin-right: 0.5em;
        }

        .preco-atual {
            font-weight: bold;
            color: var(--success-color);
        }

        @media (max-width: 900px) {
            .admin-main {
                padding: 1rem;
            }
            .modal-content {
                padding: 1.2rem;
                width: 90%;
            }
            .form-row {
                flex-direction: column;
                gap: 0;
            }
        }
    </style>   
</head>
<body class="admin-dashboard">
    <!-- Loading overlay -->
    <div id="loading-overlay">
        <div class="spinner"></div>
    </div>
    
    <div class="admin-container">
        <!-- Sidebar -->
        <aside class="admin-sidebar" id="admin-sidebar">
            <div class="sidebar-header">
                <div class="logo-container">
                    <span class="logo-text"><?= htmlspecialchars($configs['nome_empresa'] ?? 'Admin') ?></span>
                </div>
                <button class="sidebar-toggle" id="sidebar-toggle">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <div class="profile-card">
                <div class="profile-image">
                    <img src="<?= htmlspecialchars($user['foto_perfil'] ? '/uploads/' . $user['foto_perfil'] : '/assets/img/default-avatar.jpg') ?>" 
                         alt="Foto de <?= htmlspecialchars($user['nome']) ?>">
                    <form id="form-foto" method="post" enctype="multipart/form-data" class="ajax-form">
                        <input type="file" name="foto_perfil" id="foto-perfil" accept="image/*">
                        <label for="foto-perfil" class="edit-icon" title="Alterar foto">
                            <i class="fas fa-camera"></i>
                        </label>
                        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                        <input type="hidden" name="action" value="update_profile_pic">
                    </form>
                </div>
                <div class="profile-info">
                    <h3><?= htmlspecialchars($user['nome']) ?></h3>
                    <p class="role-badge badge-<?= $user['cargo'] ?>">
                        <?= htmlspecialchars(ucfirst($user['cargo'])) ?>
                    </p>
                    <p class="profile-email">
                        <i class="fas fa-envelope"></i> <?= htmlspecialchars($user['email']) ?>
                    </p>
                </div>
            </div>

            <nav class="admin-menu" id="admin-menu">
                <ul>
                    <li class="">
                        <a href="/php/dashboards/dashboard.php">
                            <i class="fas fa-tachometer-alt"></i>
                            <span class="menu-text">Dashboard</span>
                            <span class="badge badge-primary"><?= $estatisticas['alertas'] > 0 ? $estatisticas['alertas'] : '' ?></span>
                        </a>
                    </li>
                    
                    <li class="menu-section">Gerenciamento</li>
                    
                    <li class="active">
                        <a href="/php/dashboards/cardapio/gerenciar.php">
                            <i class="fas fa-utensils"></i>
                            <span class="menu-text">Cardápio</span>
                        </a>
                    </li>
                    
                    <li class="">
                        <a href="/php/dashboards/pedidos/lista.php">
                            <i class="fas fa-receipt"></i>
                            <span class="menu-text">Pedidos</span>
                            <span class="badge badge-warning"><?= $estatisticas['pedidos_hoje'] > 0 ? $estatisticas['pedidos_hoje'] : '' ?></span>
                        </a>
                    </li>
                    
                    <li class="">
                        <a href="/php/dashboards/clientes/">
                            <i class="fas fa-users"></i>
                            <span class="menu-text">Clientes</span>
                            <span class="badge badge-success"><?= $estatisticas['novos_clientes'] > 0 ? $estatisticas['novos_clientes'] : '' ?></span>
                        </a>
                    </li>
                    
                    <li class="menu-section">Administração</li>
                    
                    <li class="">
                        <a href="/php/dashboards/funcionarios/">
                            <i class="fas fa-users-cog"></i>
                            <span class="menu-text">Funcionários</span>
                        </a>
                    </li>
                    
                    <li class="">
                        <a href="/php/dashboards/relatorios/">
                            <i class="fas fa-chart-bar"></i>
                            <span class="menu-text">Relatórios</span>
                        </a>
                    </li>
                    
                    <li class="">
                        <a href="/php/dashboards/comunicacao/">
                            <i class="fas fa-comments"></i>
                            <span class="menu-text">Comunicação</span>
                        </a>
                    </li>
                    
                    <li class="">
                        <a href="/php/dashboards/configuracoes/">
                            <i class="fas fa-cog"></i>
                            <span class="menu-text">Configurações</span>
                        </a>
                    </li>
                </ul>
            </nav>

            <div class="system-status">
                <h4>Status do Sistema</h4>
                <div class="status-item <?= $estatisticas['alertas'] > 0 ? 'warning' : 'success' ?>">
                    <i class="fas fa-<?= $estatisticas['alertas'] > 0 ? 'exclamation-triangle' : 'check-circle' ?>"></i>
                    <span><?= $estatisticas['alertas'] > 0 ? $estatisticas['alertas'].' alertas' : 'Tudo ok' ?></span>
                </div>
                <div class="status-item info">
                    <i class="fas fa-server"></i>
                    <span>v<?= $configs['versao_sistema'] ?? '1.0.0' ?></span>
                </div>
            </div>
            
            <div class="sidebar-footer">
                <button class="btn-collapse" id="sidebar-collapse">
                    <i class="fas fa-chevron-left"></i>
                    <span>Recolher</span>
                </button>
            </div>
        </aside>
        
        <main class="admin-main">
            <header class="admin-header">
                <div class="header-left">
                    <div class="mobile-menu-toggle">
                        <i class="fas fa-bars"></i>
                    </div>
                    <h1>Gerenciar Cardápio</h1>
                    <p class="welcome-message">
                        Bem-vindo, <strong><?= htmlspecialchars($user['nome']) ?></strong>
                        <span class="last-login">Último acesso: <?= date('d/m/Y H:i', strtotime($user['ultimo_login'])) ?></span>
                    </p>
                </div>
                
                <div class="header-right">
                    <div class="theme-toggle">
                        <i class="fas fa-moon"></i>
                        <i class="fas fa-sun"></i>
                    </div>
                    
                    <div class="notifications-dropdown-container">
                        <div class="notifications" id="notifications-bell">
                            <i class="fas fa-bell"></i>
                            <span class="badge pulse" id="notification-count">0</span>
                        </div>
                        <div class="notifications-dropdown" id="notifications-dropdown">
                            <div class="dropdown-header">
                                <h4>Notificações</h4>
                                <a href="../../api/notificacoes.php" class="mark-all-read">Marcar todas como lidas</a>
                            </div>
                            <div class="notifications-list" id="notifications-list">
                                <div class="loading-notifications">
                                    <i class="fas fa-spinner fa-spin"></i>
                                </div>
                            </div>
                            <div class="dropdown-footer">
                                <a href="./../comunicacao/">Ver todas</a>
                            </div>
                        </div>
                    </div>
                    
                    <div class="user-dropdown">
                        <div class="user-avatar">
                            <img src="<?= htmlspecialchars($user['foto_perfil'] ? '/uploads/' . $user['foto_perfil'] : '/assets/img/default-avatar.jpg') ?>" 
                                 alt="<?= htmlspecialchars($user['nome']) ?>">
                        </div>
                        <span class="user-name"><?= htmlspecialchars(explode(' ', $user['nome'])[0]) ?></span>
                        <i class="fas fa-chevron-down"></i>
                        
                        <div class="user-dropdown-menu">
                            <a href="./../perfil/">
                                <i class="fas fa-user"></i> Meu Perfil
                            </a>
                            <a href="/php/dashboards/configuracoes/">
                                <i class="fas fa-cog"></i> Configurações
                            </a>
                            <div class="dropdown-divider"></div>
                            <a href="/php/logout.php" class="logout-link">
                                <i class="fas fa-sign-out-alt"></i> Sair
                            </a>
                        </div>
                    </div>
                </div>
            </header>

            <?php if (isset($_SESSION['mensagem'])): ?>
                <div class="alert alert-<?= $_SESSION['mensagem']['tipo'] ?> alert-dismissible">
                    <?= $_SESSION['mensagem']['texto'] ?>
                    <button type="button" class="close-alert" aria-label="Fechar">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <?php unset($_SESSION['mensagem']); ?>
            <?php endif; ?>

            <div class="cardapio-grid">
                <div class="cardapio-tabs">
                    <div class="cardapio-tab active" data-tab="dia">Cardápio do Dia</div>
                    <div class="cardapio-tab" data-tab="bar">Cardápio do Bar</div>
                </div>
                
                <section class="cardapio-section" id="cardapio-dia">
                    <div class="section-header">
                        <h2><i class="fas fa-utensils"></i> Cardápio do Dia</h2>
                        <button class="btn-primary" id="abrir-modal-dia">
                            <i class="fas fa-plus"></i> Adicionar Item
                        </button>
                    </div>
                    
                    <div class="cardapio-table">
                        <table>
                            <thead>
                                <tr>
                                    <th>Nome</th>
                                    <th>Descrição</th>
                                    <th>Categoria</th>
                                    <th>Preço</th>
                                    <th>Tempo Prep.</th>
                                    <th>Status</th>
                                    <th>Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($item = $cardapio_dia->fetch_assoc()): ?>
                                <tr>
                                    <td><?= htmlspecialchars($item['nome']) ?></td>
                                    <td><?= htmlspecialchars($item['descricao']) ?></td>
                                    <td><?= htmlspecialchars($item['categoria']) ?></td>
                                    <td>
                                        <?php if ($item['preco_promocional']): ?>
                                            <span class="preco-promocional">MZN <?= number_format($item['preco'], 2, ',', '.') ?></span>
                                            <span class="preco-atual">MZN <?= number_format($item['preco_promocional'], 2, ',', '.') ?></span>
                                        <?php else: ?>
                                            MZN <?= number_format($item['preco'], 2, ',', '.') ?>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= $item['tempo_preparo'] ?> min</td>
                                    <td>
                                        <?php if ($item['destaque']): ?>
                                            <span class="status-badge status-destaque">Destaque</span>
                                        <?php endif; ?>
                                        <?php if ($item['disponivel']): ?>
                                            <span class="status-badge status-ativo">Disponível</span>
                                        <?php else: ?>
                                            <span class="status-badge status-inativo">Indisponível</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <button class="btn-editar" data-id="<?= $item['id'] ?>" data-tipo="dia">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <?php if ($isAdmin): ?>
                                        <button class="btn-excluir" data-id="<?= $item['id'] ?>" data-tipo="dia">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </section>
                
                <section class="cardapio-section" id="cardapio-bar" style="display: none;">
                    <div class="section-header">
                        <h2><i class="fas fa-glass-cheers"></i> Cardápio do Bar</h2>
                        <button class="btn-primary" id="abrir-modal-bar">
                            <i class="fas fa-plus"></i> Adicionar Item
                        </button>
                    </div>
                    
                    <div class="cardapio-table">
                        <table>
                            <thead>
                                <tr>
                                    <th>Nome</th>
                                    <th>Descrição</th>
                                    <th>Categoria</th>
                                    <th>Preço</th>
                                    <th>Tempo Prep.</th>
                                    <th>Status</th>
                                    <th>Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($item = $cardapio_bar->fetch_assoc()): ?>
                                <tr>
                                    <td><?= htmlspecialchars($item['nome']) ?></td>
                                    <td><?= htmlspecialchars($item['descricao']) ?></td>
                                    <td><?= htmlspecialchars($item['categoria']) ?></td>
                                    <td>
                                        <?php if ($item['preco_promocional']): ?>
                                            <span class="preco-promocional">MZN <?= number_format($item['preco'], 2, ',', '.') ?></span>
                                            <span class="preco-atual">MZN <?= number_format($item['preco_promocional'], 2, ',', '.') ?></span>
                                        <?php else: ?>
                                            MZN <?= number_format($item['preco'], 2, ',', '.') ?>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= $item['tempo_preparo'] ?> min</td>
                                    <td>
                                        <?php if ($item['destaque']): ?>
                                            <span class="status-badge status-destaque">Destaque</span>
                                        <?php endif; ?>
                                        <?php if ($item['disponivel']): ?>
                                            <span class="status-badge status-ativo">Disponível</span>
                                        <?php else: ?>
                                            <span class="status-badge status-inativo">Indisponível</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <button class="btn-editar" data-id="<?= $item['id'] ?>" data-tipo="bar">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <?php if ($isAdmin): ?>
                                        <button class="btn-excluir" data-id="<?= $item['id'] ?>" data-tipo="bar">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>
        </main>
    </div>

    <!-- Modal Adicionar/Editar -->
    <div class="modal" id="modal-produto">
        <div class="modal-content">
            <span class="close-modal">&times;</span>
            <h2 id="modal-titulo">Adicionar Novo Item</h2>
            
            <form method="POST" id="form-produto">
                <input type="hidden" name="id" id="produto-id">
                <input type="hidden" name="tipo_cardapio" id="tipo-cardapio" value="dia">
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                
                <div class="form-group">
                    <label for="nome">Nome do Item *</label>
                    <input type="text" id="nome" name="nome" required>
                </div>
                
                <div class="form-group">
                    <label for="descricao">Descrição</label>
                    <textarea id="descricao" name="descricao" rows="3"></textarea>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="categoria">Categoria</label>
                        <input type="text" id="categoria" name="categoria">
                    </div>
                    
                    <div class="form-group">
                        <label for="categoria_id">Categoria (ID) *</label>
                        <select name="categoria_id" id="categoria_id" required>
                            <option value="">Selecione uma categoria</option>
                            <?php 
                            $categorias->data_seek(0); // Reinicia o ponteiro do resultado
                            while ($cat = $categorias->fetch_assoc()): ?>
                                <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['nome']) ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="preco">Preço (MZN) *</label>
                        <input type="number" id="preco" name="preco" step="0.01" min="0" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="preco_promocional">Preço Promocional (MZN)</label>
                        <input type="number" id="preco_promocional" name="preco_promocional" step="0.01" min="0">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="custo">Custo (MZN)</label>
                        <input type="number" id="custo" name="custo" step="0.01" min="0">
                    </div>
                    
                    <div class="form-group">
                        <label for="tempo_preparo">Tempo de Preparo (min)</label>
                        <input type="number" id="tempo_preparo" name="tempo_preparo" min="1" value="15">
                    </div>
                </div>
                
                <div class="checkbox-container">
                    <input type="checkbox" id="destaque" name="destaque" value="1">
                    <label for="destaque">Destacar este item</label>
                </div>
                
                <div class="checkbox-container">
                    <input type="checkbox" id="disponivel" name="disponivel" value="1" checked>
                    <label for="disponivel">Item disponível</label>
                </div>
                
                <div class="form-actions">
                    <button type="button" class="btn-secondary" id="cancelar">Cancelar</button>
                    <button type="submit" class="btn-primary" name="adicionar" id="btn-submit">Adicionar Item</button>
                </div>
            </form>
        </div>
    </div>

    <script src="../../js/admin.js"></script>
    <script>
        // Controle do sidebar
        document.addEventListener('DOMContentLoaded', function() {
            const sidebar = document.getElementById('admin-sidebar');
            const toggleBtn = document.getElementById('sidebar-toggle');
            const collapseBtn = document.getElementById('sidebar-collapse');
            const mobileToggle = document.querySelector('.mobile-menu-toggle');
            
            // Toggle mobile menu
            mobileToggle.addEventListener('click', function() {
                sidebar.classList.add('mobile-open');
            });
            
            toggleBtn.addEventListener('click', function() {
                sidebar.classList.remove('mobile-open');
            });
            
            // Collapse/expand sidebar
            collapseBtn.addEventListener('click', function() {
                document.body.classList.toggle('sidebar-collapsed');
                localStorage.setItem('sidebarCollapsed', document.body.classList.contains('sidebar-collapsed'));
                
                const icon = this.querySelector('i');
                if (document.body.classList.contains('sidebar-collapsed')) {
                    icon.classList.remove('fa-chevron-left');
                    icon.classList.add('fa-chevron-right');
                    this.querySelector('span').textContent = 'Expandir';
                } else {
                    icon.classList.remove('fa-chevron-right');
                    icon.classList.add('fa-chevron-left');
                    this.querySelector('span').textContent = 'Recolher';
                }
            });
            
            // Restaurar estado do sidebar
            if (localStorage.getItem('sidebarCollapsed') === 'true') {
                document.body.classList.add('sidebar-collapsed');
                collapseBtn.querySelector('i').classList.remove('fa-chevron-left');
                collapseBtn.querySelector('i').classList.add('fa-chevron-right');
                collapseBtn.querySelector('span').textContent = 'Expandir';
            }
            
            // Toggle de tema
            const themeToggle = document.querySelector('.theme-toggle');
            themeToggle.addEventListener('click', function() {
                document.body.classList.toggle('dark-mode');
                localStorage.setItem('darkMode', document.body.classList.contains('dark-mode'));
            });
            
            // Restaurar tema
            if (localStorage.getItem('darkMode') === 'true') {
                document.body.classList.add('dark-mode');
            }
            
            // Notificações dropdown
            const notificationsBell = document.getElementById('notifications-bell');
            const notificationsDropdown = document.getElementById('notifications-dropdown');
            
            notificationsBell.addEventListener('click', function(e) {
                e.stopPropagation();
                notificationsDropdown.classList.toggle('show');
                
                // Carregar notificações
                if (notificationsDropdown.classList.contains('show')) {
                    fetchNotifications();
                }
            });
            
            // Fechar dropdown quando clicar fora
            document.addEventListener('click', function() {
                notificationsDropdown.classList.remove('show');
            });
            
            function fetchNotifications() {
                fetch('/php/api/notificacoes.php')
                    .then(response => response.json())
                    .then(data => {
                        const notificationsList = document.getElementById('notifications-list');
                        notificationsList.innerHTML = '';
                        
                        if (data.length === 0) {
                            notificationsList.innerHTML = '<div class="no-notifications">Nenhuma notificação</div>';
                            return;
                        }
                        
                        data.forEach(notification => {
                            const notificationItem = document.createElement('div');
                            notificationItem.className = `notification-item ${notification.lida ? '' : 'unread'}`;
                            notificationItem.innerHTML = `
                                <div class="notification-icon">
                                    <i class="fas fa-${notification.icone}"></i>
                                </div>
                                <div class="notification-content">
                                    <p>${notification.mensagem}</p>
                                    <small>${notification.data}</small>
                                </div>
                            `;
                            notificationsList.appendChild(notificationItem);
                        });
                    });
            }
            
            // Atualizar contador de notificações
            function updateNotificationCount() {
                fetch('/php/api/notificacoes.php?count=true')
                    .then(response => response.json())
                    .then(data => {
                        const countElement = document.getElementById('notification-count');
                        countElement.textContent = data.count > 0 ? data.count : '';
                    });
            }
            
            // Atualizar a cada 5 minutos
            updateNotificationCount();
            setInterval(updateNotificationCount, 300000);
            
            // Controle das abas do cardápio
            const tabs = document.querySelectorAll('.cardapio-tab');
            tabs.forEach(tab => {
                tab.addEventListener('click', function() {
                    // Remove a classe active de todas as tabs
                    tabs.forEach(t => t.classList.remove('active'));
                    
                    // Adiciona a classe active apenas na tab clicada
                    this.classList.add('active');
                    
                    // Esconde todas as seções
                    document.getElementById('cardapio-dia').style.display = 'none';
                    document.getElementById('cardapio-bar').style.display = 'none';
                    
                    // Mostra apenas a seção correspondente
                    const tabName = this.getAttribute('data-tab');
                    document.getElementById(`cardapio-${tabName}`).style.display = 'block';
                });
            });
        });

        // Lógica para o modal e CRUD
        const modal = document.getElementById('modal-produto');
        const btnAbrirDia = document.getElementById('abrir-modal-dia');
        const btnAbrirBar = document.getElementById('abrir-modal-bar');
        const btnFechar = document.querySelector('.close-modal');
        const btnCancelar = document.getElementById('cancelar');
        const form = document.getElementById('form-produto');
        const btnSubmit = document.getElementById('btn-submit');
        const modalTitulo = document.getElementById('modal-titulo');
        const tipoCardapio = document.getElementById('tipo-cardapio');
        
        // Abrir modal para adicionar item do dia
        btnAbrirDia.addEventListener('click', () => {
            form.reset();
            form.querySelector('input[name="id"]').value = '';
            btnSubmit.name = 'adicionar';
            btnSubmit.textContent = 'Adicionar Item';
            modalTitulo.textContent = 'Adicionar Item - Cardápio do Dia';
            tipoCardapio.value = 'dia';
            modal.style.display = 'block';
        });
        
        // Abrir modal para adicionar item do bar
        btnAbrirBar.addEventListener('click', () => {
            form.reset();
            form.querySelector('input[name="id"]').value = '';
            btnSubmit.name = 'adicionar';
            btnSubmit.textContent = 'Adicionar Item';
            modalTitulo.textContent = 'Adicionar Item - Cardápio do Bar';
            tipoCardapio.value = 'bar';
            modal.style.display = 'block';
        });
        
        // Fechar modal
        function fecharModal() {
            modal.style.display = 'none';
        }
        
        btnFechar.addEventListener('click', fecharModal);
        btnCancelar.addEventListener('click', fecharModal);
        
        // Abrir modal para editar
        document.querySelectorAll('.btn-editar').forEach(btn => {
            btn.addEventListener('click', () => {
                const id = btn.getAttribute('data-id');
                const tipo = btn.getAttribute('data-tipo');
                
                fetch(`/php/api/cardapio.php?tipo=${tipo}&id=${id}`)
                    .then(response => response.json())
                    .then(item => {
                        document.getElementById('produto-id').value = item.id;
                        document.getElementById('nome').value = item.nome;
                        document.getElementById('descricao').value = item.descricao;
                        document.getElementById('categoria').value = item.categoria;
                        document.getElementById('categoria_id').value = item.categoria_id;
                        document.getElementById('preco').value = item.preco;
                        document.getElementById('preco_promocional').value = item.preco_promocional || '';
                        document.getElementById('custo').value = item.custo;
                        document.getElementById('tempo_preparo').value = item.tempo_preparo;
                        document.getElementById('destaque').checked = item.destaque == 1;
                        document.getElementById('disponivel').checked = item.disponivel == 1;
                        
                        btnSubmit.name = 'editar';
                        btnSubmit.textContent = 'Salvar Alterações';
                        modalTitulo.textContent = `Editar Item - Cardápio do ${tipo === 'dia' ? 'Dia' : 'Bar'}`;
                        tipoCardapio.value = tipo;
                        modal.style.display = 'block';
                    });
            });
        });
        
        // Excluir produto
        document.querySelectorAll('.btn-excluir').forEach(btn => {
            btn.addEventListener('click', () => {
                if (confirm('Tem certeza que deseja excluir este item?')) {
                    const id = btn.getAttribute('data-id');
                    const tipo = btn.getAttribute('data-tipo');
                    
                    const formData = new FormData();
                    formData.append('id', id);
                    formData.append('tipo_cardapio', tipo);
                    formData.append('excluir', true);
                    formData.append('csrf_token', '<?= $_SESSION['csrf_token'] ?>');
                    
                    fetch('gerenciar.php', {
                        method: 'POST',
                        body: formData
                    }).then(() => window.location.reload());
                }
            });
        });
        
        // Fechar modal ao clicar fora
        window.addEventListener('click', (event) => {
            if (event.target === modal) {
                fecharModal();
            }
        });
    </script>
</body>
</html>