<?php
/**
 * Header do Sistema de Gestão de Restaurante
 * 
 * @package RestauranteSys
 * @version 2.1.0
 */

// Verificação robusta de sessão e segurança

if (!isset($_SESSION['usuario_id']) || empty($_SESSION['usuario_id'])) {
    header('Location: /login.php');
    exit();
}

// Configurações de segurança
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('X-XSS-Protection: 1; mode=block');

// Inclusão segura da conexão com o banco de dados
require __DIR__ . '/../../../../php/conexao.php';

/**
 * Obtém informações do usuário com validação
 */
$usuarioId = (int)$_SESSION['usuario_id'];
$usuarioNome = isset($_SESSION['usuario_nome']) ? htmlspecialchars($_SESSION['usuario_nome'], ENT_QUOTES, 'UTF-8') : 'Usuário';
$usuarioCargo = isset($_SESSION['usuario_cargo']) ? htmlspecialchars($_SESSION['usuario_cargo'], ENT_QUOTES, 'UTF-8') : 'visitante';
$usuarioFoto = 'default.jpg';

if (isset($_SESSION['usuario_foto']) && !empty($_SESSION['usuario_foto'])) {
    $foto = basename($_SESSION['usuario_foto']);
    if (file_exists(__DIR__ . '/../uploads/profiles/' . $foto)) {
        $usuarioFoto = $foto;
    }
}

/**
 * Conta notificações não lidas de forma segura
 */
$notificacoesNaoLidas = 0;
try {
    $query = "SELECT COUNT(*) as total FROM notificacoes WHERE usuario_id = ? AND lida = 0";
    $stmt = $mysqli->prepare($query);
    $stmt->bind_param("i", $usuarioId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result) {
        $row = $result->fetch_assoc();
        $notificacoesNaoLidas = (int)$row['total'];
    }
} catch (Exception $e) {
    error_log("Erro ao contar notificações: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="pt-BR" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Sistema de gestão para restaurantes">
    <meta name="author" content="RestauranteSys">
    
    <title><?= htmlspecialchars($pageTitle ?? 'RestauranteSys', ENT_QUOTES, 'UTF-8') ?></title>
    
    <!-- Favicon -->
    <link rel="icon" href="/assets/favicon.ico" type="image/x-icon">
    <link rel="apple-touch-icon" href="/assets/apple-touch-icon.png">
    
    <!-- CSS Principal -->
    <link rel="stylesheet" href="./../../css/patrao2.css?v=<?= filemtime($_SERVER['DOCUMENT_ROOT'] . './../../css/patrao1.css') ?>">
 
    <!-- CSS Específico da Página -->
    <?php if (!empty($pageCSS) && is_string($pageCSS)): ?>
    <link rel="stylesheet" href="/css/<?= htmlspecialchars(basename($pageCSS), ENT_QUOTES, 'UTF-8') ?>?v=<?= filemtime($_SERVER['DOCUMENT_ROOT'] . '/css/' . basename($pageCSS)) ?>">
    <?php endif; ?>
    
    <!-- Font Awesome (local fallback) -->
    <link rel="stylesheet" href="/vendor/fontawesome/css/all.min.css">
    <noscript>
        <style>
            .fa { display: none !important; }
        </style>
    </noscript>
    
    <!-- Google Fonts com fallback -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Pré-carregamento de recursos críticos -->
    <link rel="preload" href="/js/main.js" as="script">
    
    <!-- JavaScript Head (apenas se necessário) -->
    <?php if (!empty($headJS) && is_string($headJS)): ?>
    <script src="/js/<?= htmlspecialchars(basename($headJS), ENT_QUOTES, 'UTF-8') ?>" defer></script>
    <?php endif; ?>
    
    <!-- Meta tags para redes sociais -->
    <meta property="og:title" content="<?= htmlspecialchars($pageTitle ?? 'RestauranteSys', ENT_QUOTES, 'UTF-8') ?>">
    <meta property="og:type" content="website">
    <meta property="og:url" content="<?= htmlspecialchars((isset($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'], ENT_QUOTES, 'UTF-8') ?>">
    <meta property="og:image" content="/assets/og-image.jpg">
    <meta property="og:description" content="Sistema de gestão para restaurantes">
</head>
<body>
    <!-- Header -->
    <header class="main-header" role="banner">
        <div class="header-left">
            <h1 id="page-title"><?= htmlspecialchars($pageTitle ?? 'Dashboard', ENT_QUOTES, 'UTF-8') ?></h1>
            <nav aria-label="Navegação estrutural" class="breadcrumbs">
                <?= $breadcrumbs ?? '<a href="/dashboard.php">Dashboard</a>' ?>
            </nav>
        </div>
        
        <div class="header-right">
            <!-- Search Box -->
            <div class="search-box" role="search">
                <label for="globalSearch" class="sr-only">Pesquisar no sistema</label>
                <input type="search" id="globalSearch" placeholder="Pesquisar..." aria-label="Campo de pesquisa">
                <button type="button" aria-label="Executar pesquisa"><i class="fas fa-search" aria-hidden="true"></i></button>
            </div>
            
            <!-- Notificações -->
            <div class="notification-dropdown">
                <button class="notification-btn" id="notificationBtn" aria-label="Notificações" aria-expanded="false">
                    <i class="fas fa-bell" aria-hidden="true"></i>
                    <?php if ($notificacoesNaoLidas > 0): ?>
                    <span class="notification-badge" aria-live="polite"><?= $notificacoesNaoLidas ?></span>
                    <?php endif; ?>
                </button>
                <div class="notification-dropdown-content" id="notificationDropdown" aria-hidden="true">
                    <div class="notification-header">
                        <h4>Notificações</h4>
                        <a href="/notificacoes.php">Ver todas</a>
                    </div>
                    <div class="notification-list" role="list">
                        <?php
                        try {
                            $query = "SELECT * FROM notificacoes WHERE usuario_id = ? ORDER BY data DESC LIMIT 5";
                            $stmt = $mysqli->prepare($query);
                            $stmt->bind_param("i", $usuarioId);
                            $stmt->execute();
                            $notificacoes = $stmt->get_result();
                            
                            if ($notificacoes->num_rows > 0) {
                                while ($notificacao = $notificacoes->fetch_assoc()) {
                                    $isRead = (bool)$notificacao['lida'];
                                    echo '
                                    <div class="notification-item ' . ($isRead ? '' : 'unread') . '" role="listitem">
                                        <div class="notification-icon">
                                            ' . ($isRead ? '<i class="far fa-bell" aria-hidden="true"></i>' : '<i class="fas fa-bell" aria-hidden="true"></i>') . '
                                        </div>
                                        <div class="notification-content">
                                            <p>' . htmlspecialchars($notificacao['mensagem'], ENT_QUOTES, 'UTF-8') . '</p>
                                            <time datetime="' . date('Y-m-d\TH:i:s', strtotime($notificacao['data'])) . '">' . date('d/m/Y H:i', strtotime($notificacao['data'])) . '</time>
                                        </div>
                                    </div>';
                                }
                            } else {
                                echo '<div class="notification-empty">Nenhuma notificação</div>';
                            }
                        } catch (Exception $e) {
                            error_log("Erro ao carregar notificações: " . $e->getMessage());
                            echo '<div class="notification-error">Erro ao carregar notificações</div>';
                        }
                        ?>
                    </div>
                </div>
            </div>
            
            <!-- Perfil do Usuário -->
            <div class="profile-dropdown">
                <button class="profile-btn" id="profileBtn" aria-label="Menu do usuário" aria-expanded="false">
                    <img src="/uploads/profiles/<?= htmlspecialchars($usuarioFoto, ENT_QUOTES, 'UTF-8') ?>" alt="Foto de Perfil" width="40" height="40">
                    <span><?= htmlspecialchars($usuarioNome, ENT_QUOTES, 'UTF-8') ?></span>
                    <i class="fas fa-chevron-down" aria-hidden="true"></i>
                </button>
                <div class="profile-dropdown-content" id="profileDropdown" aria-hidden="true">
                    <div class="profile-info">
                        <img src="/uploads/profiles/<?= htmlspecialchars($usuarioFoto, ENT_QUOTES, 'UTF-8') ?>" alt="Foto de Perfil" width="60" height="60">
                        <div>
                            <h4><?= htmlspecialchars($usuarioNome, ENT_QUOTES, 'UTF-8') ?></h4>
                            <small><?= ucfirst(htmlspecialchars($usuarioCargo, ENT_QUOTES, 'UTF-8')) ?></small>
                        </div>
                    </div>
                    <a href="/perfil.php"><i class="fas fa-user" aria-hidden="true"></i> Meu Perfil</a>
                    <a href="/configuracoes.php"><i class="fas fa-cog" aria-hidden="true"></i> Configurações</a>
                    <div class="dropdown-divider"></div>
                    <a href="/logout.php" class="logout-link"><i class="fas fa-sign-out-alt" aria-hidden="true"></i> Sair</a>
                </div>
            </div>
        </div>
    </header>

    <!-- Container Principal -->
    <main id="main-content" class="content-wrapper" role="main">