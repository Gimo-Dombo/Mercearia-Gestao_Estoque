<?php
include 'db.php';

// Iniciar sessão se não estiver iniciada
if (session_status() === PHP_SESSION_NONE) {
    //session_start();
}

// Carregar configurações
if (!isset($_SESSION['configuracoes'])) {
    $result = $mysqli->query("SELECT * FROM configuracoes WHERE id = 1");
    $_SESSION['configuracoes'] = $result && $result->num_rows > 0 
        ? $result->fetch_assoc() 
        : [
            'nome_mercearia' => 'Mercearia Excelência',
            'telefone' => '+258 84 123 4567',
            'endereco' => 'Av. 25 de Setembro, nº 1234, Maputo',
            'moeda' => 'MZN',
            'logo_path' => ''
        ];
}

$configuracoes = $_SESSION['configuracoes'];

// Contar notificações não lidas
$notificacoes_count = 0;
if (isset($_SESSION['usuario_id'])) {
    $result = $mysqli->query("
        SELECT COUNT(*) as total FROM notificacoes 
        WHERE usuario_id = {$_SESSION['usuario_id']} 
        AND lida = FALSE
    ");
    $notificacoes_count = $result ? $result->fetch_assoc()['total'] : 0;
}

// Contar mensagens não lidas no chat
$chat_notifications = 0;
if (isset($_SESSION['usuario_id'])) {
    $result = $mysqli->query("
        SELECT COUNT(*) as total FROM mensagens 
        WHERE destinatario_id = {$_SESSION['usuario_id']} 
        AND lida = FALSE
    ");
    $chat_notifications = $result ? $result->fetch_assoc()['total'] : 0;
}
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title ?? 'Sistema de Estoque') ?></title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/header.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <?= $extra_css ?? '' ?>
</head>
<body>
    <header class="header-admin">
        <div class="header-content">
            <!-- Logo e Nome da Mercearia -->
            <div class="logo">
                <?php if (!empty($configuracoes['logo_path'])): ?>
                    <img src="<?= $configuracoes['logo_path'] ?>" alt="<?= htmlspecialchars($configuracoes['nome_mercearia']) ?>" class="logo-img">
                <?php else: ?>
                    <i class="fas fa-store"></i>
                <?php endif; ?>
                <span><?= htmlspecialchars($configuracoes['nome_mercearia']) ?></span>
            </div>

            <!-- Menu Mobile -->
            <button class="menu-toggle" aria-label="Toggle menu">
                <i class="fas fa-bars"></i>
            </button>

            <!-- Menu Principal -->
            <nav class="nav-menu">
                <a href="dashboard_admin.php" class="nav-item <?= basename($_SERVER['PHP_SELF']) == 'dashboard_admin.php' ? 'active' : '' ?>">
                    <i class="fas fa-home"></i> Dashboard
                </a>
                <a href="produtos_analise.php" class="nav-item <?= basename($_SERVER['PHP_SELF']) == 'produtos_analise.php' ? 'active' : '' ?>">
                    <i class="fas fa-boxes"></i> Produtos
                </a>
                <a href="lucros_admin.php" class="nav-item <?= basename($_SERVER['PHP_SELF']) == 'lucros.php' ? 'active' : '' ?>">
                    <i class="fas fa-shopping-cart"></i> Ganhos/Despesas
                </a>
                <a href="relatorios_admin.php" class="nav-item <?= basename($_SERVER['PHP_SELF']) == 'relatorios.php' ? 'active' : '' ?>">
                    <i class="fas fa-chart-line"></i> Relatórios
                </a>
                
                <!-- Ações Rápidas -->
                <div class="quick-actions">
                    <a href="adicionar_produto_admin.php" class="quick-action" title="Adicionar Produto">
                        <i class="fas fa-plus-circle"></i>
                    </a>
                    <a href="registrar_venda.php" class="quick-action" title="Nova Venda">
                        <i class="fas fa-cash-register"></i>
                    </a>
                    <a href="cadastrar_usuario.php" class="quick-action" title="Novo Usuário">
                        <i class="fas fa-user-plus"></i>
                    </a>
                </div>
            </nav>

            <!-- Área do Usuário -->
            <div class="user-actions">
                <!-- Chat -->
                <div class="action-icon chat-icon-container">
                    <a href="comunicacao/chat.php" id="chat-toggle">
                        <i class="fas fa-comment-dots"></i>
                        <?php if ($chat_notifications > 0): ?>
                            <span class="notification-badge"><?= $chat_notifications ?></span>
                        <?php endif; ?>
                    </a>
                </div>

                <!-- Notificações -->
                <div class="action-icon">
                    <a href="notificacoes_admin.php">
                        <i class="fas fa-bell"></i>
                        <?php if ($notificacoes_count > 0): ?>
                            <span class="notification-badge"><?= $notificacoes_count ?></span>
                        <?php endif; ?>
                    </a>
                </div>

                <!-- Redes Sociais -->
                <div class="social-dropdown">
                    <button class="social-toggle">
                        <i class="fas fa-share-alt"></i>
                    </button>
                    <div class="social-menu">
                        <a href="#" class="social-item facebook" data-network="facebook">
                            <i class="fab fa-facebook-f"></i> Facebook
                        </a>
                        <a href="#" class="social-item instagram" data-network="instagram">
                            <i class="fab fa-instagram"></i> Instagram
                        </a>
                        <a href="#" class="social-item whatsapp" data-network="whatsapp">
                            <i class="fab fa-whatsapp"></i> WhatsApp
                        </a>
                    </div>
                </div>

                <!-- Perfil do Usuário -->
                <div class="user-profile">
                    <img src="<?= $_SESSION['foto_perfil'] ?? 'img/default-user.png' ?>" alt="Foto do usuário">
                    <div class="user-info">
                        <span class="user-name"><?= htmlspecialchars($_SESSION['nome'] ?? 'Usuário') ?></span>
                        <span class="user-role"><?= ucfirst($_SESSION['nivel_acesso'] ?? 'funcionario') ?></span>
                    </div>
                    <div class="profile-menu">
                        <a href="perfil_admin.php"><i class="fas fa-user"></i> Meu Perfil</a>
                        <a href="configuracoes.php"><i class="fas fa-cog"></i> Configurações</a>
                        <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Sair</a>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <main class="container">
        <!-- Mensagens de feedback -->
        <?php if (isset($_SESSION['mensagem_erro'])): ?>
            <div class="alert alert-danger">
                <?= htmlspecialchars($_SESSION['mensagem_erro']) ?>
                <?php unset($_SESSION['mensagem_erro']) ?>
            </div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['mensagem_sucesso'])): ?>
            <div class="alert alert-success">
                <?= htmlspecialchars($_SESSION['mensagem_sucesso']) ?>
                <?php unset($_SESSION['mensagem_sucesso']) ?>
            </div>
        <?php endif; ?>