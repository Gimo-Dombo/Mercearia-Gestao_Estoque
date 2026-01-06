<?php
// Verificar se a sessão já foi iniciada
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Verificar se o usuário está logado
if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit();
}

// Obter dados do usuário
require 'db.php';
$usuario_id = $_SESSION['usuario_id'];
$usuario = $mysqli->query("SELECT * FROM usuarios WHERE id = $usuario_id")->fetch_assoc();

// Contar itens no carrinho
$quantidade_carrinho = 0;
if (isset($_SESSION['carrinho']) && is_array($_SESSION['carrinho'])) {
    foreach ($_SESSION['carrinho'] as $item) {
        $quantidade_carrinho += intval($item['quantidade'] ?? 0);
    }
}
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema Mercearia</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/header_cliente.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <!-- Header -->
    <header class="header-cliente">
        <div class="header-container">
            <!-- Logo -->
            <div class="header-logo">
                <a href="dashboard_cliente.php" class="logo-link">
                    <div class="logo-icon">
                        <i class="fas fa-store"></i>
                    </div>
                    <div class="logo-text">
                        <span class="logo-title">Mercearia</span>
                        <span class="logo-subtitle">Gestão & Estoque</span>
                    </div>
                </a>
            </div>

            <!-- Barra de Pesquisa -->
            <div class="header-search">
                <form method="GET" action="dashboard_cliente.php" class="search-form">
                    <div class="search-box">
                        <input type="text" name="busca" placeholder="Pesquisar produtos..." 
                               value="<?= isset($_GET['busca']) ? htmlspecialchars($_GET['busca']) : '' ?>">
                        <button type="submit" class="search-btn">
                            <i class="fas fa-search"></i>
                        </button>
                    </div>
                </form>
            </div>

            <!-- Menu de Navegação -->
            <nav class="header-nav">
                <ul class="nav-list">
                    <li class="nav-item">
                        <a href="dashboard_cliente.php" class="nav-link">
                            <i class="fas fa-home"></i>
                            <span>Início</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="produtos.php" class="nav-link">
                            <i class="fas fa-boxes"></i>
                            <span>Produtos</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="categorias.php" class="nav-link">
                            <i class="fas fa-tags"></i>
                            <span>Categorias</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="promocoes.php" class="nav-link">
                            <i class="fas fa-percentage"></i>
                            <span>Promoções</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="sobre.php" class="nav-link">
                            <i class="fas fa-info-circle"></i>
                            <span>Sobre</span>
                        </a>
                    </li>
                </ul>
            </nav>

            <!-- Ações do Usuário -->
            <div class="header-actions">
                <!-- Carrinho -->
                <div class="action-item cart-item">
                    <a href="carrinho.php" class="action-link">
                        <i class="fas fa-shopping-cart"></i>
                        <?php if ($quantidade_carrinho > 0): ?>
                        <span class="cart-badge"><?= $quantidade_carrinho ?></span>
                        <?php endif; ?>
                        <span class="action-text">Carrinho</span>
                    </a>
                </div>

                <!-- Notificações -->
                <div class="action-item notification-item">
                    <a href="#" class="action-link" id="notificationToggle">
                        <i class="fas fa-bell"></i>
                        <span class="action-text">Notificações</span>
                    </a>
                    <div class="notification-dropdown" id="notificationDropdown">
                        <div class="notification-header">
                            <h4>Notificações</h4>
                            <span class="notification-count">3</span>
                        </div>
                        <div class="notification-list">
                            <div class="notification-item unread">
                                <div class="notification-icon">
                                    <i class="fas fa-tag"></i>
                                </div>
                                <div class="notification-content">
                                    <p>Novas promoções disponíveis!</p>
                                    <span class="notification-time">Há 2 minutos</span>
                                </div>
                            </div>
                            <div class="notification-item">
                                <div class="notification-icon">
                                    <i class="fas fa-shipping-fast"></i>
                                </div>
                                <div class="notification-content">
                                    <p>Seu pedido #12345 foi enviado</p>
                                    <span class="notification-time">Há 1 hora</span>
                                </div>
                            </div>
                            <div class="notification-item">
                                <div class="notification-icon">
                                    <i class="fas fa-star"></i>
                                </div>
                                <div class="notification-content">
                                    <p>Avalie seus últimos pedidos</p>
                                    <span class="notification-time">Há 1 dia</span>
                                </div>
                            </div>
                        </div>
                        <div class="notification-footer">
                            <a href="notificacoes.php" class="view-all">Ver todas</a>
                        </div>
                    </div>
                </div>

                <!-- Perfil do Usuário -->
                <div class="action-item profile-item">
                    <div class="user-profile" id="profileToggle">
                        <div class="user-avatar">
                            <?= strtoupper(substr($usuario['nome'], 0, 1)) ?>
                        </div>
                        <div class="user-info">
                            <span class="user-name"><?= htmlspecialchars($usuario['nome']) ?></span>
                            <span class="user-role">Cliente</span>
                        </div>
                        <i class="fas fa-chevron-down"></i>
                    </div>
                    <div class="profile-dropdown" id="profileDropdown">
                        <div class="dropdown-header">
                            <div class="user-avatar large">
                                <?= strtoupper(substr($usuario['nome'], 0, 1)) ?>
                            </div>
                            <div class="user-details">
                                <h4><?= htmlspecialchars($usuario['nome']) ?></h4>
                                <p><?= $usuario['email'] ?></p>
                            </div>
                        </div>
                        <div class="dropdown-menu">
                            <a href="perfil.php" class="dropdown-item">
                                <i class="fas fa-user"></i>
                                Meu Perfil
                            </a>
                            <a href="pedidos.php" class="dropdown-item">
                                <i class="fas fa-shopping-bag"></i>
                                Meus Pedidos
                            </a>
                            <a href="favoritos.php" class="dropdown-item">
                                <i class="fas fa-heart"></i>
                                Favoritos
                            </a>
                            <a href="configuracoes.php" class="dropdown-item">
                                <i class="fas fa-cog"></i>
                                Configurações
                            </a>
                            <div class="dropdown-divider"></div>
                            <a href="ajuda.php" class="dropdown-item">
                                <i class="fas fa-question-circle"></i>
                                Ajuda & Suporte
                            </a>
                            <div class="dropdown-divider"></div>
                            <a href="logout.php" class="dropdown-item logout">
                                <i class="fas fa-sign-out-alt"></i>
                                Sair
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Menu Mobile Toggle -->
                <div class="mobile-toggle" id="mobileToggle">
                    <span></span>
                    <span></span>
                    <span></span>
                </div>
            </div>
        </div>

        <!-- Menu Mobile -->
        <div class="mobile-menu" id="mobileMenu">
            <div class="mobile-menu-header">
                <div class="user-info-mobile">
                    <div class="user-avatar">
                        <?= strtoupper(substr($usuario['nome'], 0, 1)) ?>
                    </div>
                    <div class="user-details">
                        <h4><?= htmlspecialchars($usuario['nome']) ?></h4>
                        <p><?= $usuario['email'] ?></p>
                    </div>
                </div>
                <button class="close-mobile-menu" id="closeMobileMenu">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <nav class="mobile-nav">
                <a href="dashboard_cliente.php" class="mobile-nav-link">
                    <i class="fas fa-home"></i>
                    <span>Início</span>
                </a>
                <a href="produtos.php" class="mobile-nav-link">
                    <i class="fas fa-boxes"></i>
                    <span>Produtos</span>
                </a>
                <a href="categorias.php" class="mobile-nav-link">
                    <i class="fas fa-tags"></i>
                    <span>Categorias</span>
                </a>
                <a href="promocoes.php" class="mobile-nav-link">
                    <i class="fas fa-percentage"></i>
                    <span>Promoções</span>
                </a>
                <a href="carrinho.php" class="mobile-nav-link">
                    <i class="fas fa-shopping-cart"></i>
                    <span>Carrinho</span>
                    <?php if ($quantidade_carrinho > 0): ?>
                    <span class="mobile-badge"><?= $quantidade_carrinho ?></span>
                    <?php endif; ?>
                </a>
                <a href="pedidos.php" class="mobile-nav-link">
                    <i class="fas fa-shopping-bag"></i>
                    <span>Meus Pedidos</span>
                </a>
                <a href="favoritos.php" class="mobile-nav-link">
                    <i class="fas fa-heart"></i>
                    <span>Favoritos</span>
                </a>
                <a href="perfil.php" class="mobile-nav-link">
                    <i class="fas fa-user"></i>
                    <span>Meu Perfil</span>
                </a>
                <a href="configuracoes.php" class="mobile-nav-link">
                    <i class="fas fa-cog"></i>
                    <span>Configurações</span>
                </a>
                <a href="ajuda.php" class="mobile-nav-link">
                    <i class="fas fa-question-circle"></i>
                    <span>Ajuda</span>
                </a>
            </nav>
            <div class="mobile-menu-footer">
                <a href="logout.php" class="btn btn-outline btn-block">
                    <i class="fas fa-sign-out-alt"></i>
                    Sair
                </a>
            </div>
        </div>
    </header>

    <!-- Overlay para menu mobile -->
    <div class="mobile-overlay" id="mobileOverlay"></div>

    <script>
        // Toggle do dropdown de perfil
        const profileToggle = document.getElementById('profileToggle');
        const profileDropdown = document.getElementById('profileDropdown');

        if (profileToggle && profileDropdown) {
            profileToggle.addEventListener('click', function(e) {
                e.stopPropagation();
                profileDropdown.classList.toggle('active');
            });

            // Fechar dropdown ao clicar fora
            document.addEventListener('click', function() {
                profileDropdown.classList.remove('active');
            });
        }

        // Toggle do dropdown de notificações
        const notificationToggle = document.getElementById('notificationToggle');
        const notificationDropdown = document.getElementById('notificationDropdown');

        if (notificationToggle && notificationDropdown) {
            notificationToggle.addEventListener('click', function(e) {
                e.stopPropagation();
                notificationDropdown.classList.toggle('active');
            });

            // Fechar dropdown ao clicar fora
            document.addEventListener('click', function() {
                notificationDropdown.classList.remove('active');
            });
        }

        // Menu mobile
        const mobileToggle = document.getElementById('mobileToggle');
        const mobileMenu = document.getElementById('mobileMenu');
        const mobileOverlay = document.getElementById('mobileOverlay');
        const closeMobileMenu = document.getElementById('closeMobileMenu');

        if (mobileToggle && mobileMenu && mobileOverlay && closeMobileMenu) {
            mobileToggle.addEventListener('click', function() {
                mobileMenu.classList.add('active');
                mobileOverlay.classList.add('active');
                document.body.style.overflow = 'hidden';
            });

            closeMobileMenu.addEventListener('click', function() {
                mobileMenu.classList.remove('active');
                mobileOverlay.classList.remove('active');
                document.body.style.overflow = '';
            });

            mobileOverlay.addEventListener('click', function() {
                mobileMenu.classList.remove('active');
                mobileOverlay.classList.remove('active');
                document.body.style.overflow = '';
            });
        }

        // Fechar dropdowns ao redimensionar a janela
        window.addEventListener('resize', function() {
            if (profileDropdown) profileDropdown.classList.remove('active');
            if (notificationDropdown) notificationDropdown.classList.remove('active');
            if (mobileMenu) {
                mobileMenu.classList.remove('active');
                mobileOverlay.classList.remove('active');
                document.body.style.overflow = '';
            }
        });

        // Adicionar classe scroll ao header
        window.addEventListener('scroll', function() {
            const header = document.querySelector('.header-cliente');
            if (window.scrollY > 50) {
                header.classList.add('scrolled');
            } else {
                header.classList.remove('scrolled');
            }
        });

        // Inicializar classe scroll
        document.addEventListener('DOMContentLoaded', function() {
            const header = document.querySelector('.header-cliente');
            if (window.scrollY > 50) {
                header.classList.add('scrolled');
            }
        });
    </script>
</body>
</html>