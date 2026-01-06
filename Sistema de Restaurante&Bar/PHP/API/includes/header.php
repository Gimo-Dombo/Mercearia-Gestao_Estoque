<?php
/**
 * Header do Painel Administrativo
 * 
 * @version 2.0
 * @author Seu Nome <seu@email.com>
 */

// Inicia a sessão se não estiver ativa
if (session_status() === PHP_SESSION_NONE) {
    session_start([
        'cookie_lifetime' => 86400, // 24 horas
        'cookie_secure'   => true,
        'cookie_httponly' => true,
        'use_strict_mode' => true
    ]);
}

// Verificação de segurança básica
//defined('BASE_PATH') or die('Acesso restrito');

// Redireciona se não estiver logado
if (!isset($_SESSION['usuario_id'])) {
    header("Location: /login.php?redirect=" . urlencode($_SERVER['REQUEST_URI']));
    exit;
}

// Proteção contra CSRF
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Conexão com o banco de dados
require_once __DIR__ . '/../../Conexao-e-Acesso-Seguranca/conexao.php';

// Dados do usuário atual
$uid = (int)$_SESSION['usuario_id'];
$sql = "SELECT id, nome, email, cargo, foto_perfil, ultimo_login FROM usuarios WHERE id = ?";
$stmt = $mysqli->prepare($sql);
$stmt->bind_param("i", $uid);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user) {
    session_destroy();
    header("Location: /login.php?error=invalid_user");
    exit;
}

// Atualiza último acesso
$mysqli->query("UPDATE usuarios SET ultimo_login = NOW() WHERE id = $uid");

// Estatísticas do sistema
require_once __DIR__ . '/estatisticas.php';

// Configurações do sistema
$configs = [];
$result = $mysqli->query("SELECT chave, valor FROM configuracoes");
while ($row = $result->fetch_assoc()) {
    $configs[$row['chave']] = $row['valor'];
}

// Define o título da página
$page_title = $titulo_pagina ?? 'Painel Administrativo';
?>
<!DOCTYPE html>
<html lang="pt-BR" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?= htmlspecialchars($configs['descricao_sistema'] ?? 'Sistema de Gerenciamento') ?>">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <meta name="csrf-token" content="<?= $_SESSION['csrf_token'] ?>">
    
    <title><?= htmlspecialchars($page_title) ?> | <?= htmlspecialchars($configs['nome_empresa'] ?? 'Sistema') ?></title>
    
    <!-- Favicon -->
    <link rel="icon" href="/assets/img/favicon.ico" type="image/x-icon">
    <link rel="apple-touch-icon" href="/assets/img/apple-touch-icon.png">
    
    <!-- Fontes -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
    
    <!-- Ícones -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- CSS Principal -->
    <link rel="stylesheet" href="/assets/css/admin.min.css?v=<?= $configs['versao_sistema'] ?? '1.0.0' ?>">
     <link rel="stylesheet" href="../../../CSS/header.css ">
    
    <!-- CSS específico da página -->
    <?php if (isset($css_files)): ?>
        <?php foreach ($css_files as $css_file): ?>
            <link rel="stylesheet" href="<?= $css_file ?>">
        <?php endforeach; ?>
    <?php endif; ?>
</head>
<body class="admin-dashboard <?= isset($body_class) ? $body_class : '' ?>" data-user-role="<?= $user['cargo'] ?>">
    <!-- Loading overlay -->
    <div id="loading-overlay">
        <div class="spinner"></div>
    </div>
    
    <div class="admin-container">
        <?php include __DIR__ . '/sidebar.php'; ?>
        
        <main class="admin-main">
            <header class="admin-header">
                <div class="header-left">
                    <div class="mobile-menu-toggle">
                        <i class="fas fa-bars"></i>
                    </div>
                    <h1><?= htmlspecialchars($page_title) ?></h1>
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
                                <a href="#" class="mark-all-read">Marcar todas como lidas</a>
                            </div>
                            <div class="notifications-list" id="notifications-list">
                                <!-- Notificações serão carregadas via AJAX -->
                                <div class="loading-notifications">
                                    <i class="fas fa-spinner fa-spin"></i>
                                </div>
                            </div>
                            <div class="dropdown-footer">
                                <a href="/php/dashboards/comunicacao/">Ver todas</a>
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
                            <a href="/php/dashboards/perfil/">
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

            <!-- Sistema de mensagens/alerts -->
            <?php if (isset($_SESSION['mensagem'])): ?>
                <div class="alert alert-<?= $_SESSION['mensagem']['tipo'] ?> alert-dismissible">
                    <?= $_SESSION['mensagem']['texto'] ?>
                    <button type="button" class="close-alert" aria-label="Fechar">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <?php unset($_SESSION['mensagem']); ?>
            <?php endif; ?>
            
            <!-- Conteúdo principal será inserido aqui -->
            <div class="content-wrapper">