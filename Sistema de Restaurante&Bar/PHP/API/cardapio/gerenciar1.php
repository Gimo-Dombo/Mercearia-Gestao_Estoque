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
    if (!isset($_POST['csrf_token'])) {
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
    // Redireciona após ação    
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32)); // Regenera o token CSRF   

 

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
/*
// Verifica se o usuário é administrador    
$isAdmin = in_array($user['nivel_acesso'], ['gerente', 'patrao', 'admin', 'administrador']);    
// Verifica se o usuário tem permissão para gerenciar cardápios
if (!$isAdmin) {
    $_SESSION['mensagem'] = ['tipo' => 'erro', 'texto' => 'Você não tem permissão para acessar esta página.'];
    header("Location: ./../../../login.html");
    exit;
}   
// Verifica se o usuário tem permissão para gerenciar cardápios 
if (!in_array($user['nivel_acesso'], ['gerente', 'patrao', 'admin', 'administrador'])) {
    $_SESSION['mensagem'] = ['tipo' => 'erro', 'texto' => 'Você não tem permissão para gerenciar cardápios.'];
    header("Location: ./../../../login.html");
    exit;
}
    */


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
            <!-- Modal para Adicionar/Editar Item -->
            <div class="modal" id="modal-cardapio"> 
                <div class="modal-content">
                    <span class="close-modal" id="close-modal">&times;</span>
                    <h2 id="modal-title">Adicionar Item ao Cardápio</h2>
                    <form id="form-cardapio" method="post" enctype="multipart/form-data" class="ajax-form">
                        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                        <input type="hidden" name="id" id="item-id">
                        <input type="hidden" name="tipo_cardapio" id="tipo-cardapio">

                        <div class="form-group      ">
                            <label for="nome">Nome do Item</label>
                            <input type="text" name="nome" id="nome" required>  
                        </div>
                        <div class="form-group">
                            <label for="descricao">Descrição</label>
                            <textarea name="descricao" id="descricao" rows="3"></textarea>  
                        </div>
                        <div class="form-row">
                            <div class="form-group  ">
                                <label for="categoria">Categoria</label>
                                <select name="categoria" id="categoria" required>
                                    <option value="">Selecione uma categoria</option>
                                    <?php while ($categoria = $categorias->fetch_assoc()): ?>
                                        <option value="<?= $categoria['id'] ?>"><?= htmlspecialchars($categoria['nome']) ?></option>
                                    <?php endwhile; ?>
                                </select>   
                            </div>
                            <div class="form-group  ">
                                <label for="preco">Preço</label>
                                <input type="number" name="preco" id="preco" step="0.01" min="0" required>      
                            </div>
                            <div class="form-group  ">
                                <label for="preco_promocional">Preço Promocional (opcional)</label>
                                <input type="number" name="preco_promocional" id="preco_promocional" step="0.01" min="0">       
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group  ">
                                <label for="tempo_preparo">Tempo de Preparo (minutos)</label>
                                <input type="number" name="tempo_preparo" id="tempo_preparo" min="1" required>  
                            </div>
                            <div class="form-group  ">
                                <label for="foto">Foto do Item (opcional)</label>
                                <input type="file" name="foto" id="foto" accept="image/*">      
                            </div>
                        </div>  
                        <div class="form-group">
                            <label for="disponivel">Disponível</label>
                            <input type="checkbox" name="disponivel" id="disponivel" checked>       
                        </div>
                        <div class="form-group  ">
                            <label for="destaque">Destaque</label>
                            <input type="checkbox" name="destaque" id="destaque">   
                        </div>
                        <div class="form-actions">  
                            <button type="submit" class="btn-primary" id="btn-salvar">Salvar</button>
                            <button type="button" class="btn-secondary" id="btn-cancelar">Cancelar</button>     
                        </div>
                    </form>     
                </div>
            </div>  
        </main>
    </div>  
    <script src="/assets/js/jquery.min.js"></script>
    <script src="/assets/js/popper.min.js"></script>    
    <script src="/assets/js/bootstrap.min.js"></script>
    <script src="/assets/js/fontawesome.min.js"></script>   
    <script src="/assets/js/admin.js"></script>
    <script src="/assets/js/cardapio.js"></script>  
    <script>
        // Função para carregar notificações    
        function loadNotifications() {
            $.ajax({
                url: '/php/API/notificacoes/listar.php',
                method: 'GET',
                dataType: 'json',
                success: function(data) {
                    $('#notification-count').text(data.count);
                    $('#notifications-list').empty();
                    if (data.notifications.length > 0) {
                        data.notifications.forEach(function(notification) {
                            $('#notifications-list').append(`
                                <div class="notification-item ${notification.lida ? '' : 'unread'}">
                                    <p>${notification.mensagem}</p>
                                    <span class="timestamp">${new Date(notification.data).toLocaleString()}</span>
                                </div>
                            `);
                        });
                    } else {
                        $('#notifications-list').html('<p>Nenhuma notificação.</p>');
                    }
                },
                error: function() {
                    $('#notifications-list').html('<p>Erro ao carregar notificações.</p>');
                }
            });
        }   
        // Função para exibir o modal de cardápio   
        function showModal(tipo) {
            $('#modal-cardapio').show();
            $('#modal-title').text(tipo === 'dia' ? 'Adicionar Item ao Cardápio do Dia' : 'Adicionar Item ao Cardápio do Bar');
            $('#tipo-cardapio').val(tipo);
            $('#item-id').val('');
            $('#form-cardapio')[0].reset();
            $('#foto').val('');
        }   
        // Evento de clique para abrir o modal do cardápio do dia   
        $('#abrir-modal-dia').on('click', function() {
            showModal('dia');
        }); 
        // Evento de clique para abrir o modal do cardápio do bar   
        $('#abrir-modal-bar').on('click', function() {
            showModal('bar');
        }); 
        // Evento de clique para editar um item do cardápio 
        $(document).on('click', '.btn-editar', function() {
            const id = $(this).data('id');
            const tipo = $(this).data('tipo');
            $.ajax({
                url: '/php/API/cardapio/obter_item.php',
                method: 'POST',
                data: { id, tipo, csrf_token: '<?= $_SESSION['csrf_token'] ?>' },
                dataType: 'json',
                success: function(item) {
                    $('#modal-title').text(`Editar Item do Cardápio ${tipo === 'dia' ? 'do Dia' : 'do Bar'}`);
                    $('#item-id').val(item.id);
                    $('#tipo-cardapio').val(tipo);
                    $('#nome').val(item.nome);
                    $('#descricao').val(item.descricao);
                    $('#categoria').val(item.categoria_id);
                    $('#preco').val(item.preco);
                    $('#preco_promocional').val(item.preco_promocional || '');
                    $('#tempo_preparo').val(item.tempo_preparo);
                    $('#disponivel').prop('checked', item.disponivel);
                    $('#destaque').prop('checked', item.destaque);
                    if (item.foto) {
                        $('#foto').after(`<img src="/uploads/${item.foto}" alt="Foto do Item" class="item-foto">`);
                    }
                    showModal(tipo);
                },
                error: function() {
                    alert('Erro ao carregar os dados do item.');
                }
            });
        });     
        // Evento de clique para excluir um item do cardápio    
        $(document).on('click', '.btn-excluir', function() {
            const id = $(this).data('id');
            const tipo = $(this).data('tipo');
            if (confirm('Tem certeza que deseja excluir este item?')) {
                $.ajax({
                    url: '/php/API/cardapio/excluir_item.php',
                    method: 'POST',
                    data: { id, tipo, csrf_token: '<?= $_SESSION['csrf_token'] ?>' },
                    success: function(response) {
                        if (response.success) {
                            alert('Item excluído com sucesso.');
                            location.reload();
                        } else {
                            alert('Erro ao excluir o item: ' + response.message);
                        }
                    },
                    error: function() {
                        alert('Erro ao excluir o item.');
                    }
                });
            }
        });     
        // Evento de envio do formulário de cardápio    
        $('#form-cardapio').on('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            formData.append('csrf_token', '<?= $_SESSION['csrf_token'] ?>');
            $.ajax({
                url: '/php/API/cardapio/salvar_item.php',
                method: 'POST',
                data: formData,
                contentType: false,
                processData: false,
                success: function(response) {
                    if (response.success) {
                        alert('Item salvo com sucesso.');
                        $('#modal-cardapio').hide();
                        location.reload();
                    } else {
                        alert('Erro ao salvar o item: ' + response.message);
                    }
                },
                error: function() {
                    alert('Erro ao salvar o item.');
                }
            });
        }); 
        // Evento de clique para fechar o modal 
        $('#close-modal').on('click', function() {
            $('#modal-cardapio').hide();
        }); 

        // Evento de clique para cancelar no modal
        $('#btn-cancelar').on('click', function() { 
            $('#modal-cardapio').hide();
        }); 
        // Inicializa o carregamento de notificações    
        loadNotifications();    
        // Configura o modal de cardápio    
        $('#modal-cardapio').on('show.bs.modal', function() {
            $(this).find('.item-foto').remove(); // Remove foto anterior
        }); 

        // Configura o menu lateral
        $('#sidebar-toggle').on('click', function() {   
            $('#admin-sidebar').toggleClass('collapsed');
            $(this).find('i').toggleClass('fa-times fa-bars');
        }); 
        $('#sidebar-collapse').on('click', function() {
            $('#admin-sidebar').toggleClass('collapsed');
            $(this).find('i').toggleClass('fa-chevron-left fa-chevron-right');
        }); 
        // Configura o menu de notificações 
        $('#notifications-bell').on('click', function() {
            $('#notifications-dropdown').toggle();
            $(this).find('.badge').removeClass('pulse');
            $('#notification-count').text('0'); // Reseta contador
        }); 
        $(document).on('click', function(e) {
            if (!$(e.target).closest('#notifications-bell, #notifications-dropdown').length) {
                $('#notifications-dropdown').hide();
            }
        }); 
        // Configura o tema claro/escuro    
        $('.theme-toggle').on('click', function() {
            $('body').toggleClass('dark-theme');
            $(this).find('i').toggleClass('fa-moon fa-sun');
        }); 
        // Configura o carregamento da página
        $(window).on('load', function() {
            $('#loading-overlay').fadeOut(300);
        }); 
        // Configura o modal de cardápio    
        $('#modal-cardapio').on('show.bs.modal', function() {
            $(this).find('.item-foto').remove(); // Remove foto anterior
        }); 
        // Configura o carregamento de notificações 
        $('#notification-count').text('0'); // Reseta contador  
        $('#notifications-list').html('<div class="loading-notifications"><i class="fas fa-spinner fa-spin"></i></div>');   
        loadNotifications(); // Carrega notificações ao iniciar 
        // Configura o carregamento da página   
        $(window).on('load', function() {
            $('#loading-overlay').fadeOut(300);
        }); 
        // Configura o modal de cardápio    
        $('#modal-cardapio').on('show.bs.modal', function() {
            $(this).find('.item-foto').remove(); // Remove foto anterior
        }); 
        // Configura o carregamento de notificações 
        $('#notification-count').text('0'); // Reseta contador  
        $('#notifications-list').html('<div class="loading-notifications"><i class="fas fa-spinner fa-spin"></i></div>');   
        loadNotifications(); // Carrega notificações ao iniciar 
    


        $(document).ready(function() {
            // Inicializa o modal
            $('#modal-cardapio').modal({
                backdrop: 'static',
                keyboard: false
            });

            // Carrega as notificações
            loadNotifications();

            // Configura o formulário de foto de perfil
            $('#foto-perfil').on('change', function() {
                $('#form-foto').submit();
            });

            // Configura o botão de fechar modal
            $('#close-modal').on('click', function() {
                $('#modal-cardapio').hide();
            });

            // Configura o botão de cancelar no modal
            $('#btn-cancelar').on('click', function() {
                $('#modal-cardapio').hide();
            });
        });     
    </script>
    <style> 
        :root {
            --bg-color: #f8f9fa;
            --text-color: #343a40;
            --primary-color: #007bff;
            --primary-dark: #0056b3;
            --success-color: #28a745;
            --warning-color: #ffc107;
            --danger-color: #dc3545;
            --border-color: #dee2e6;
        }

        body.admin-dashboard {
            font-family: 'Arial', sans-serif;
            background: var(--bg-color);
            color: var(--text-color);
        }

        .admin-container {
            display: flex;
            height: 100vh;
        }

        .admin-sidebar {
            width: 250px;
            background: var(--bg-color);
            border-right: 1px solid var(--border-color);
            overflow-y: auto;
        }

        .admin-header {     
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem 1.5rem;
            background: var(--bg-color);
            border-bottom: 1px solid var(--border-color);
        }       
        .admin-header h1 {
            margin: 0;
            font-size: 1.5rem;
            color: var(--text-color);
        }       
        .admin-header .welcome-message {
            font-size: 0.9rem;
            color: var(--text-color);
        }   
        .admin-main {
            flex: 1;
            padding: 1.5rem;
            overflow-y: auto;
            background: var(--bg-color);
        }   
        .admin-menu ul {
            list-style: none;
            padding: 0;
            margin: 0;
        }   
        .admin-menu li {
            padding: 0.75rem 1.5rem;
            border-bottom: 1px solid var(--border-color);
        }   
        .admin-menu li a {
            text-decoration: none;
            color: var(--text-color);
            display: flex;
            align-items: center;
        }   
        .admin-menu li a i {
            margin-right: 0.75rem;
            color: var(--primary-color);
        }   
        .admin-menu li a .menu-text {
            flex: 1;
        }   
        .admin-menu li a .badge {
            margin-left: 0.5rem;
            font-size: 0.8rem;
        }   
        .admin-menu li.active a {
            background: var(--primary-color);
            color: #fff;
        }   
        .admin-menu li.active a i {
            color: #fff;
        }   
        .admin-menu li.menu-section {
            font-weight: bold;
            color: var(--text-color);
            padding: 0.75rem 1.5rem;
            text-transform: uppercase;
        }   
        .admin-sidebar .sidebar-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem 1.5rem;
            border-bottom: 1px solid var(--border-color);
        }   
        .admin-sidebar .logo-container {
            display: flex;
            align-items: center;
        }   
        .admin-sidebar .logo-text {
            font-size: 1.2rem;
            font-weight: bold;
            color: var(--text-color);
        }   
        .admin-sidebar .sidebar-toggle {
            background: none;
            border: none;
            font-size: 1.5rem;
            color: var(--text-color);
            cursor: pointer;
        }   
        .admin-sidebar .profile-card {
            display: flex;
            align-items: center;
            padding: 1rem 1.5rem;
            border-bottom: 1px solid var(--border-color);
        }   
        .admin-sidebar .profile-image {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            overflow: hidden;
            margin-right: 1rem;
        }   
        .admin-sidebar .profile-image img {
            width: 100%;
            height: auto;
        }   
        .admin-sidebar .profile-info {
            flex: 1;
        }   
        .admin-sidebar .profile-info h3 {
            margin: 0;
            font-size: 1.1rem;
            color: var(--text-color);
        }   
        .admin-sidebar .profile-info .role-badge {
            font-size: 0.8rem;
            padding: 0.2em 0.5em;
            border-radius: 0.25rem;
            color: #fff;
        }   
        .admin-sidebar .profile-info .profile-email {
            font-size: 0.9rem;
            color: var(--text-color);
            display: flex;
            align-items: center;
        }   
        .admin-sidebar .profile-info .profile-email i {
            margin-right: 0.5rem;
            color: var(--primary-color);
        }   
        .admin-sidebar .system-status {
            padding: 1rem 1.5rem;
            border-top: 1px solid var(--border-color);
        }   
        .admin-sidebar .system-status h4 {
            margin: 0 0 0.5rem;
            font-size: 1rem;
            color: var(--text-color);
        }   
        .admin-sidebar .system-status .status-item {
            display: flex;
            align-items: center;
            margin-bottom: 0.5rem;
        }   
        .admin-sidebar .system-status .status-item i {
            margin-right: 0.5rem;
            color: var(--text-color);
        }   
        .admin-sidebar .system-status .status-item.warning {
            color: var(--danger-color);
        }   
        .admin-sidebar .system-status .status-item.success {
            color: var(--success-color);
        }   
        .admin-sidebar .sidebar-footer {
            padding: 1rem 1.5rem;
            border-top: 1px solid var(--border-color);
            text-align: center;
        }   
        .admin-sidebar .sidebar-footer .btn-collapse {
            background: none;
            border: none;
            color: var(--text-color);
            font-size: 1rem;
            cursor: pointer;
        }   
        .admin-main .cardapio-grid {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
        }   
        .admin-main .cardapio-tabs {
            display: flex;
            border-bottom: 1px solid var(--border-color);
        }   
        .admin-main .cardapio-tab {
            padding: 0.75rem 1.5rem;
            cursor: pointer;
            color: var(--text-color);
            font-weight: bold;
        }   
        .admin-main .cardapio-tab.active {
            border-bottom: 2px solid var(--primary-color);
            color: var(--primary-color);
        }   
        .admin-main .cardapio-section {
            display: none;
        }   
        .admin-main .cardapio-section.active {
            display: block;
        }   
        .admin-main .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
        }   
        .admin-main .section-header h2 {
            font-size: 1.2rem;
            color: var(--text-color);
        }   
        .admin-main .section-header .btn-primary {
            background: var(--primary-color);
            color: #fff;
            padding: 0.5rem 1rem;
            border: none;
            border-radius: 0.25rem;
            cursor: pointer;
        }
        .admin-main .section-header .btn-primary:hover {
            background: var(--primary-dark);
        }   
        .admin-main .cardapio-table {
            overflow-x: auto;
        }   
        .admin-main .cardapio-table table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 1.5rem;
        }   
        .admin-main .cardapio-table th, 
        .admin-main .cardapio-table td {
            padding: 0.75rem 1rem;
            border: 1px solid var(--border-color);
            text-align: left;
        }   
        .admin-main .cardapio-table th {
            background: var(--bg-color);
            color: var(--text-color);
            font-weight: bold;
        }   
        .admin-main .cardapio-table td {
            color: var(--text-color);
        }   
        .admin-main .cardapio-table .preco-promocional {
            text-decoration: line-through;
            color: var(--warning-color);
            margin-right: 0.5rem;
        }   
        .admin-main .cardapio-table .preco-atual {
            color: var(--success-color);
            font-weight: bold;
        }   
        .admin-main .cardapio-table .status-badge {
            padding: 0.25em 0.5em;
            border-radius: 0.25rem;
            font-size: 0.8rem;
            color: #fff;
        }   
        .admin-main .cardapio-table .status-destaque {
            background: var(--primary-color);
        }   
        .admin-main .cardapio-table .status-ativo {
            background: var(--success-color);
        }   
        .admin-main .cardapio-table .status-inativo {
            background: var(--danger-color);
        }       
        .admin-main .cardapio-table .btn-editar,    

        .admin-main .cardapio-table .btn-excluir {
            background: none;
            border: none;
            cursor: pointer;
            color: var(--text-color);
            font-size: 1.2rem;
        }       
        .admin-main .cardapio-table .btn-editar:hover,
        .admin-main .cardapio-table .btn-excluir:hover {    
            color: var(--primary-color);
        }   
        .admin-main .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            overflow: auto;
            background-color: rgba(0, 0, 0, 0.5);
        }       
        .admin-main .modal-content {
            background: #fff;
            margin: 5% auto;
            padding: 2rem;
            border-radius: 0.5rem;
            width: 80%;
            max-width: 600px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }       
        .admin-main .modal-content h2 {
            margin-top: 0;
            font-size: 1.5rem;
            color: var(--text-color);
        }   
        .admin-main .modal-content .close-modal {
            position: absolute;
            top: 1rem;
            right: 1rem;
            font-size: 1.5rem;
            color: var(--text-color);
            cursor: pointer;
        }   
        .admin-main .modal-content form {
            display: flex;
            flex-direction: column;
        }   
        .admin-main .modal-content form .form-group {
            margin-bottom: 1rem;
        }   
        .admin-main .modal-content form .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            color: var(--text-color);
        }   
        .admin-main .modal-content form .form-group input,  
        .admin-main .modal-content form .form-group select, 
        .admin-main .modal-content form .form-group textarea {
            width: 100%;
            padding: 0.5rem;
            border: 1px solid var(--border-color);
            border-radius: 0.25rem;
            font-size: 1rem;
            color: var(--text-color);
        }   
        .admin-main .modal-content form .form-group input[type="checkbox"] {
            width: auto;
            margin-right: 0.5rem;
        }   
        .admin-main .modal-content form .form-row {
            display: flex;
            gap: 1rem;
        }   
        .admin-main .modal-content form .form-row .form-group {
            flex: 1;
        }   
        .admin-main .modal-content form .form-actions {
            display: flex;
            justify-content: flex-end;
            gap: 1rem;
        }   
        .admin-main .modal-content form .form-actions button {
            padding: 0.5rem 1rem;
            border: none;
            border-radius: 0.25rem;
            cursor: pointer;
        }   
        .admin-main .modal-content form .form-actions .btn-primary {
            background: var(--primary-color);
            color: #fff;
        }   
        .admin-main .modal-content form .form-actions .btn-primary:hover {
            background: var(--primary-dark);
        }   
        .admin-main .modal-content form .form-actions .btn-secondary {
            background: var(--bg-color);
            color: var(--text-color);
        }   
        .admin-main .modal-content form .form-actions .btn-secondary:hover {
            background: var(--border-color);
        }   
        .admin-main .alert {
            padding: 1rem;
            margin-bottom: 1.5rem;
            border-radius: 0.25rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }   
        .admin-main .alert.alert-success {
            background: #d4edda;
            color: #155724;
        }   
        .admin-main .alert.alert-danger {
            background: #f8d7da;
            color: #721c24;
        }   
        .admin-main .alert.alert-warning {
            background: #fff3cd;
            color: #856404;
        }   
        .admin-main .alert .close-alert {
            background: none;
            border: none;
            font-size: 1.2rem;
            color: var(--text-color);
            cursor: pointer;
        }   
        .admin-main .alert .close-alert:hover {
            color: var(--primary-color);
        }   
        .admin-main .loading-notifications {
            text-align: center;
            padding: 1rem;
            color: var(--text-color);
        }   
        .admin-main .loading-notifications i {
            font-size: 2rem;
            color: var(--primary-color);
        }   
        .admin-main .notifications-dropdown {
            position: absolute;
            right: 1.5rem;
            top: 3.5rem;
            width: 300px;
            background: #fff;
            border: 1px solid var(--border-color);
            border-radius: 0.25rem;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            z-index: 1000;
            display: none;
        }   
        .admin-main .notifications-dropdown.active {
            display: block;
        }   
        .admin-main .notifications-dropdown .dropdown-header {
            padding: 1rem;
            border-bottom: 1px solid var(--border-color);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }   
        .admin-main .notifications-dropdown .dropdown-header h4 {
            margin: 0;
            font-size: 1.2rem;
            color: var(--text-color);
        }   
        .admin-main .notifications-dropdown .dropdown-header .mark-all-read {
            color: var(--primary-color);
            text-decoration: none;
            font-size: 0.9rem;
        }   
        .admin-main .notifications-dropdown .dropdown-header .mark-all-read:hover {
            text-decoration: underline;
        }   
        .admin-main .notifications-dropdown .notifications-list {
            max-height: 300px;
            overflow-y: auto;
        }   
        .admin-main .notifications-dropdown .notifications-list .notification-item {
            padding: 0.75rem 1rem;
            border-bottom: 1px solid var(--border-color);
            color: var(--text-color);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }   
        .admin-main .notifications-dropdown .notifications-list .notification-item:hover {
            background: var(--bg-color);
        }   
        .admin-main .notifications-dropdown .notifications-list .notification-item .notification-text {
            flex: 1;
            margin-right: 1rem;
        }   
        .admin-main .notifications-dropdown .notifications-list .notification-item .notification-time {
            font-size: 0.8rem;
            color: var(--text-color);
        }   
        .admin-main .notifications-dropdown .notifications-list .notification-item .notification-time.read {
            color: var(--text-color);
        }   
        .admin-main .notifications-dropdown .notifications-list .notification-item .notification-time.unread {
            color: var(--primary-color);
        }   
        .admin-main .notifications-dropdown .notifications-list .notification-item .notification-actions {
            display: flex;
            gap: 0.5rem;
        }   
        .admin-main .notifications-dropdown .notifications-list .notification-item .notification-actions button {
            background: none;
            border: none;
            cursor: pointer;
            color: var(--text-color);
            font-size: 1rem;
        }   
        .admin-main .notifications-dropdown .notifications-list .notification-item .notification-actions button:hover {
            color: var(--primary-color);
        }   
        .admin-main .notifications-dropdown .notifications-list .notification-item .notification-actions .btn-delete {
            color: var(--danger-color);
        }   
        .admin-main .notifications-dropdown .notifications-list .notification-item .notification-actions .btn-delete:hover {
            color: var(--danger-color);
        }   
        .admin-main .notifications-dropdown .notifications-list .notification-item .notification-actions .btn-mark-read {
            color: var(--success-color);
        }   
        .admin-main .notifications-dropdown .notifications-list .notification-item .notification-actions .btn-mark-read:hover {
            color: var(--success-color);
        }   
        .admin-main .notifications-dropdown .notifications-list .notification-item .notification-actions .btn-mark-unread {
            color: var(--warning-color);
        }   
        .admin-main .notifications-dropdown .notifications-list .notification-item .notification-actions .btn-mark-unread:hover {
            color: var(--warning-color);
        }   
        .admin-main .notifications-dropdown .notifications-list .notification-item .notification-actions .btn-close {
            color: var(--text-color);
        }   
        .admin-main .notifications-dropdown .notifications-list .notification-item .notification-actions .btn-close:hover {
            color: var(--primary-color);
        }   
        .admin-main .notifications-dropdown .notifications-list .notification-item .notification-actions .btn-close i {
            font-size: 1.2rem;
        }   
        .admin-main .notifications-dropdown .notifications-list .notification-item .notification-actions .btn-close:hover i {
            color: var(--primary-color);
        }   
        .admin-main .notifications-dropdown .notifications-list .notification-item .notification-actions .btn-close:focus {
            outline: none;
        }   
        .admin-main .notifications-dropdown .notifications-list .notification-item .notification-actions .btn-close:focus i {
            outline: none;
        }   
        .admin-main .notifications-dropdown .notifications-list .notification-item .notification-actions .btn-close:focus-visible {
            outline: 2px solid var(--primary-color);
        }   
        .admin-main .notifications-dropdown .notifications-list .notification-item .notification-actions .btn-close:focus-visible i {
            outline: 2px solid var(--primary-color);
        }   
        .admin-main .notifications-dropdown .notifications-list .notification-item .notification-actions .btn-close:focus:not(:focus-visible) {
            outline: none;
        }   
        .admin-main .notifications-dropdown .notifications-list .notification-item .notification-actions .btn-close:focus:not(:focus-visible) i {
            outline: none;
        }   
        .admin-main .notifications-dropdown .notifications-list .notification-item .notification-actions .btn-close:focus:not(:focus-visible) i:hover {
            color: var(--primary-color);
        }
        .admin-main .notifications-dropdown .notifications-list .notification-item .notification-actions .btn-close:focus:not(:focus-visible) i:focus {
            outline: 2px solid var(--primary-color);
        }   
        .admin-main .notifications-dropdown .notifications-list .notification-item .notification-actions .btn-close:focus:not(:focus-visible) i:focus-visible {
            outline: 2px solid var(--primary-color);
        }   
        .admin-main .notifications-dropdown .notifications-list .notification-item .notification-actions .btn-close:focus:not(:focus-visible) i:focus:not(:focus-visible) {
            outline: none;
        }   
        .admin-main .notifications-dropdown .notifications-list .notification-item .notification-actions .btn-close:focus:not(:focus-visible) i:focus:not(:focus-visible):hover {
            color: var(--primary-color);
        }   
        .admin-main .notifications-dropdown .notifications-list .notification-item .notification-actions .btn-close:focus:not(:focus-visible) i:focus:not(:focus-visible):focus {
            outline: 2px solid var(--primary-color);
        }   
        .admin-main .notifications-dropdown .notifications-list .notification-item .notification-actions .btn-close:focus:not(:focus-visible) i:focus:not(:focus-visible):focus-visible {
            outline: 2px solid var(--primary-color);
        }   
        .admin-main .notifications-dropdown .notifications-list .notification-item .notification-actions .btn-close:focus:not(:focus-visible) i:focus:not(:focus-visible):focus:not(:focus-visible) {
            outline: none;
        }   
        .admin-main .notifications-dropdown .notifications-list .notification-item .notification-actions .btn-close:focus:not(:focus-visible) i:focus:not(:focus-visible):focus:not(:focus-visible):hover {
            color: var(--primary-color);
        }   
        .admin-main .notifications-dropdown .notifications-list .notification-item .notification-actions .btn-close:focus:not(:focus-visible) i:focus:not(:focus-visible):focus:not(:focus-visible):focus {
            outline: 2px solid var(--primary-color);
        }   
        .admin-main .notifications-dropdown .notifications-list .notification-item .notification-actions .btn-close:focus:not(:focus-visible) i:focus:not(:focus-visible):focus:not(:focus-visible):focus-visible {
            outline: 2px solid var(--primary-color);
        }
        .admin-main .notifications-dropdown .notifications-list .notification-item .notification-actions .btn-close:focus:not(:focus-visible) i:focus:not(:focus-visible):focus:not(:focus-visible):focus:not(:focus-visible) {
            outline: none;
        }   
        .admin-main .notifications-dropdown .notifications-list .notification-item .notification-actions .btn-close:focus:not(:focus-visible) i:focus:not(:focus-visible):focus:not(:focus-visible):focus:not(:focus-visible):hover {
            color: var(--primary-color);
        }       
        .admin-main .notifications-dropdown .notifications-list .notification-item .notification-actions .btn-close:focus:not(:focus-visible) i:focus:not(:focus-visible):focus:not(:focus-visible):focus:not(:focus-visible):focus {
            outline: 2px solid var(--primary-color);
        }   
        .admin-main .notifications-dropdown .notifications-list .notification-item .notification-actions .btn-close:focus:not(:focus-visible) i:focus:not(:focus-visible):focus:not(:focus-visible):focus:not(:focus-visible):focus-visible {
            outline: 2px solid var(--primary-color);
        }   
        .admin-main .notifications-dropdown .notifications-list .notification-item .notification-actions .btn-close:focus:not(:focus-visible) i:focus:not(:focus-visible):focus:not(:focus-visible):focus:not(:focus-visible):focus:not(:focus-visible) {
            outline: none;
        }   
        .admin-main .notifications-dropdown .notifications-list .notification-item .notification-actions .btn-close:focus:not(:focus-visible) i:focus:not(:focus-visible):focus:not(:focus-visible):focus:not(:focus-visible):focus:not(:focus-visible):hover {
            color: var(--primary-color);
        }   
        .admin-main .notifications-dropdown .notifications-list .notification-item .notification-actions .btn-close:focus:not(:focus-visible) i:focus:not(:focus-visible):focus:not(:focus-visible):focus:not(:focus-visible):focus:not(:focus-visible):focus {
            outline: 2px solid var(--primary-color);
        }   

        .admin-main .notifications-dropdown .notifications-list .notification-item .notification-actions .btn-close:focus:not(:focus-visible) i:focus:not(:focus-visible):focus:not(:focus-visible):focus:not(:focus-visible):focus:not(:focus-visible):focus-visible {
            outline: 2px solid var(--primary-color);
        }   
        .admin-main .notifications-dropdown .notifications-list .notification-item .notification-actions .btn-close:focus:not(:focus-visible) i:focus:not(:focus-visible):focus:not(:focus-visible):focus:not(:focus-visible):focus:not(:focus-visible):focus:not(:focus-visible) {
            outline: none;
        }   
        .admin-main .notifications-dropdown .notifications-list .notification-item .notification-actions .btn-close:focus:not(:focus-visible) i:focus:not(:focus-visible):focus:not(:focus-visible):focus:not(:focus-visible):focus:not(:focus-visible):focus:not(:focus-visible):hover {
            color: var(--primary-color);
        }   
        .admin-main .notifications-dropdown .notifications-list .notification-item .notification-actions .btn-close:focus:not(:focus-visible) i:focus:not(:focus-visible):focus:not(:focus-visible):focus:not(:focus-visible):focus:not(:focus-visible):focus:not(:focus-visible):focus {
            outline: 2px solid var(--primary-color);
        }   

        </style>
</body>
</html>
<?php
// Finaliza a conexão com o banco de dados
$mysqli->close();   
?>
