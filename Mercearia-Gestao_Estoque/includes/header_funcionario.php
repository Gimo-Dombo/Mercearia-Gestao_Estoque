<?php
// Verificar se a sessão já foi iniciada
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Verificar se o usuário está logado e é funcionário/admin
if (!isset($_SESSION['usuario_id']) || !in_array($_SESSION['nivel_acesso'], ['admin', 'funcionario'])) {
    header("Location: login.php");
    exit();
}

// Obter dados do usuário
require 'db.php';
$usuario_id = $_SESSION['usuario_id'];
$usuario = $mysqli->query("SELECT * FROM usuarios WHERE id = $usuario_id")->fetch_assoc();

// Estatísticas rápidas para o header
$estatisticas = $mysqli->query("
    SELECT 
        (SELECT COUNT(*) FROM pedidos WHERE status = 'ativo') as pedidos_ativos,
        (SELECT COUNT(*) FROM mesas WHERE status = 'ocupada') as mesas_ocupadas,
        (SELECT COUNT(*) FROM vendas WHERE DATE(data_venda) = CURDATE()) as vendas_hoje
")->fetch_assoc();

// Notificações do sistema
$notificacoes = $mysqli->query("
    SELECT 
        (SELECT COUNT(*) FROM produtos WHERE quantidade_estoque < estoque_minimo) as estoque_baixo,
        (SELECT COUNT(*) FROM produtos WHERE data_validade < CURDATE() AND ativo = 1) as produtos_vencidos,
        (SELECT COUNT(*) FROM tickets_suporte WHERE status = 'aberto') as tickets_abertos
")->fetch_assoc();

$total_notificacoes = array_sum($notificacoes);
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema Mercearia - Funcionário</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/header_funcionario.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <!-- Header -->
    <header class="header-funcionario">
        <div class="header-container">
            <!-- Logo e Navegação Principal -->
            <div class="header-main">
                <!-- Logo -->
                <div class="header-logo">
                    <a href="dashboard_cliente_funcionario.php" class="logo-link">
                        <div class="logo-icon">
                            <i class="fas fa-store"></i>
                        </div>
                        <div class="logo-text">
                            <span class="logo-title">Mercearia</span>
                            <span class="logo-subtitle">Área do Funcionário</span>
                        </div>
                    </a>
                </div>

                <!-- Menu de Navegação -->
                <nav class="header-nav">
                    <ul class="nav-list">
                        <li class="nav-item">
                            <a href="dashboard_cliente_funcionario.php" class="nav-link">
                                <i class="fas fa-tachometer-alt"></i>
                                <span>Dashboard</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="gestao_mesas.php" class="nav-link">
                                <i class="fas fa-chair"></i>
                                <span>Mesas</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="gestao_pedidos.php" class="nav-link">
                                <i class="fas fa-concierge-bell"></i>
                                <span>Pedidos</span>
                                <?php if ($estatisticas['pedidos_ativos'] > 0): ?>
                                <span class="nav-badge"><?= $estatisticas['pedidos_ativos'] ?></span>
                                <?php endif; ?>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="gestao_produtos.php" class="nav-link">
                                <i class="fas fa-boxes"></i>
                                <span>Produtos</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="vendas.php" class="nav-link">
                                <i class="fas fa-cash-register"></i>
                                <span>Vendas</span>
                                <?php if ($estatisticas['vendas_hoje'] > 0): ?>
                                <span class="nav-badge success"><?= $estatisticas['vendas_hoje'] ?></span>
                                <?php endif; ?>
                            </a>
                        </li>
                    </ul>
                </nav>
            </div>

            <!-- Ações e Status -->
            <div class="header-actions">
                <!-- Status Rápidos -->
                <div class="status-items">
                    <div class="status-item">
                        <div class="status-icon pedidos">
                            <i class="fas fa-concierge-bell"></i>
                        </div>
                        <div class="status-info">
                            <span class="status-value"><?= $estatisticas['pedidos_ativos'] ?></span>
                            <span class="status-label">Pedidos</span>
                        </div>
                    </div>
                    
                    <div class="status-item">
                        <div class="status-icon mesas">
                            <i class="fas fa-chair"></i>
                        </div>
                        <div class="status-info">
                            <span class="status-value"><?= $estatisticas['mesas_ocupadas'] ?></span>
                            <span class="status-label">Mesas Ocup.</span>
                        </div>
                    </div>
                    
                    <div class="status-item">
                        <div class="status-icon vendas">
                            <i class="fas fa-chart-line"></i>
                        </div>
                        <div class="status-info">
                            <span class="status-value"><?= $estatisticas['vendas_hoje'] ?></span>
                            <span class="status-label">Vendas Hoje</span>
                        </div>
                    </div>
                </div>

                <!-- Botões de Ação Rápida -->
                <div class="quick-actions">
                    <button class="btn-action" onclick="abrirModalRapido('novoPedido')" title="Novo Pedido">
                        <i class="fas fa-plus-circle"></i>
                    </button>
                    <button class="btn-action" onclick="abrirModalRapido('novaVenda')" title="Nova Venda">
                        <i class="fas fa-cash-register"></i>
                    </button>
                    <button class="btn-action" onclick="abrirModalRapido('adicionarProduto')" title="Adicionar Produto">
                        <i class="fas fa-box"></i>
                    </button>
                </div>

                <!-- Notificações -->
                <div class="action-item notification-item">
                    <a href="#" class="action-link" id="notificationToggle">
                        <i class="fas fa-bell"></i>
                        <?php if ($total_notificacoes > 0): ?>
                        <span class="action-badge"><?= $total_notificacoes ?></span>
                        <?php endif; ?>
                    </a>
                    <div class="notification-dropdown" id="notificationDropdown">
                        <div class="notification-header">
                            <h4>Notificações do Sistema</h4>
                            <span class="notification-count"><?= $total_notificacoes ?></span>
                        </div>
                        <div class="notification-list">
                            <?php if ($notificacoes['estoque_baixo'] > 0): ?>
                            <div class="notification-item alert">
                                <div class="notification-icon warning">
                                    <i class="fas fa-exclamation-triangle"></i>
                                </div>
                                <div class="notification-content">
                                    <p><strong><?= $notificacoes['estoque_baixo'] ?> produtos</strong> com estoque baixo</p>
                                    <span class="notification-time">Requer atenção</span>
                                </div>
                                <a href="estoque_baixo.php" class="notification-action">
                                    <i class="fas fa-arrow-right"></i>
                                </a>
                            </div>
                            <?php endif; ?>
                            
                            <?php if ($notificacoes['produtos_vencidos'] > 0): ?>
                            <div class="notification-item alert">
                                <div class="notification-icon danger">
                                    <i class="fas fa-skull-crossbones"></i>
                                </div>
                                <div class="notification-content">
                                    <p><strong><?= $notificacoes['produtos_vencidos'] ?> produtos</strong> vencidos</p>
                                    <span class="notification-time">Ação urgente</span>
                                </div>
                                <a href="produtos_vencidos.php" class="notification-action">
                                    <i class="fas fa-arrow-right"></i>
                                </a>
                            </div>
                            <?php endif; ?>
                            
                            <?php if ($notificacoes['tickets_abertos'] > 0): ?>
                            <div class="notification-item">
                                <div class="notification-icon info">
                                    <i class="fas fa-headset"></i>
                                </div>
                                <div class="notification-content">
                                    <p><strong><?= $notificacoes['tickets_abertos'] ?> tickets</strong> de suporte abertos</p>
                                    <span class="notification-time">Precisa de resposta</span>
                                </div>
                                <a href="suporte.php" class="notification-action">
                                    <i class="fas fa-arrow-right"></i>
                                </a>
                            </div>
                            <?php endif; ?>
                            
                            <?php if ($total_notificacoes == 0): ?>
                            <div class="notification-empty">
                                <i class="fas fa-check-circle"></i>
                                <p>Nenhuma notificação</p>
                                <span>Tudo sob controle!</span>
                            </div>
                            <?php endif; ?>
                        </div>
                        <div class="notification-footer">
                            <a href="notificacoes.php" class="view-all">Ver todas as notificações</a>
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
                            <span class="user-role">
                                <?= $usuario['nivel_acesso'] === 'admin' ? 'Administrador' : 'Funcionário' ?>
                            </span>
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
                                <span class="user-badge <?= $usuario['nivel_acesso'] ?>">
                                    <?= $usuario['nivel_acesso'] === 'admin' ? 'Administrador' : 'Funcionário' ?>
                                </span>
                            </div>
                        </div>
                        <div class="dropdown-menu">
                            <a href="perfil.php" class="dropdown-item">
                                <i class="fas fa-user"></i>
                                Meu Perfil
                            </a>
                            <a href="minhas_vendas.php" class="dropdown-item">
                                <i class="fas fa-chart-bar"></i>
                                Minhas Vendas
                            </a>
                            <a href="relatorios.php" class="dropdown-item">
                                <i class="fas fa-file-alt"></i>
                                Relatórios
                            </a>
                            <div class="dropdown-divider"></div>
                            
                            <?php if ($usuario['nivel_acesso'] === 'admin'): ?>
                            <a href="admin_dashboard.php" class="dropdown-item admin">
                                <i class="fas fa-crown"></i>
                                Painel Admin
                            </a>
                            <a href="gerenciar_usuarios.php" class="dropdown-item admin">
                                <i class="fas fa-users-cog"></i>
                                Gerenciar Usuários
                            </a>
                            <div class="dropdown-divider"></div>
                            <?php endif; ?>
                            
                            <a href="configuracoes.php" class="dropdown-item">
                                <i class="fas fa-cog"></i>
                                Configurações
                            </a>
                            <a href="suporte.php" class="dropdown-item">
                                <i class="fas fa-headset"></i>
                                Suporte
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
                        <span class="user-badge <?= $usuario['nivel_acesso'] ?>">
                            <?= $usuario['nivel_acesso'] === 'admin' ? 'Administrador' : 'Funcionário' ?>
                        </span>
                    </div>
                </div>
                <button class="close-mobile-menu" id="closeMobileMenu">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <!-- Status Mobile -->
            <div class="mobile-status">
                <div class="status-row">
                    <div class="status-item-mobile">
                        <i class="fas fa-concierge-bell"></i>
                        <span><?= $estatisticas['pedidos_ativos'] ?> Pedidos</span>
                    </div>
                    <div class="status-item-mobile">
                        <i class="fas fa-chair"></i>
                        <span><?= $estatisticas['mesas_ocupadas'] ?> Mesas Ocup.</span>
                    </div>
                </div>
                <div class="status-row">
                    <div class="status-item-mobile">
                        <i class="fas fa-chart-line"></i>
                        <span><?= $estatisticas['vendas_hoje'] ?> Vendas Hoje</span>
                    </div>
                </div>
            </div>

            <nav class="mobile-nav">
                <a href="dashboard_cliente_funcionario.php" class="mobile-nav-link">
                    <i class="fas fa-tachometer-alt"></i>
                    <span>Dashboard</span>
                </a>
                <a href="gestao_mesas.php" class="mobile-nav-link">
                    <i class="fas fa-chair"></i>
                    <span>Mesas</span>
                </a>
                <a href="gestao_pedidos.php" class="mobile-nav-link">
                    <i class="fas fa-concierge-bell"></i>
                    <span>Pedidos</span>
                    <?php if ($estatisticas['pedidos_ativos'] > 0): ?>
                    <span class="mobile-badge"><?= $estatisticas['pedidos_ativos'] ?></span>
                    <?php endif; ?>
                </a>
                <a href="gestao_produtos.php" class="mobile-nav-link">
                    <i class="fas fa-boxes"></i>
                    <span>Produtos</span>
                </a>
                <a href="vendas.php" class="mobile-nav-link">
                    <i class="fas fa-cash-register"></i>
                    <span>Vendas</span>
                    <?php if ($estatisticas['vendas_hoje'] > 0): ?>
                    <span class="mobile-badge success"><?= $estatisticas['vendas_hoje'] ?></span>
                    <?php endif; ?>
                </a>
                
                <?php if ($usuario['nivel_acesso'] === 'admin'): ?>
                <div class="mobile-nav-divider">Administração</div>
                <a href="admin_dashboard.php" class="mobile-nav-link admin">
                    <i class="fas fa-crown"></i>
                    <span>Painel Admin</span>
                </a>
                <a href="gerenciar_usuarios.php" class="mobile-nav-link admin">
                    <i class="fas fa-users-cog"></i>
                    <span>Gerenciar Usuários</span>
                </a>
                <?php endif; ?>
                
                <div class="mobile-nav-divider">Conta</div>
                <a href="perfil.php" class="mobile-nav-link">
                    <i class="fas fa-user"></i>
                    <span>Meu Perfil</span>
                </a>
                <a href="configuracoes.php" class="mobile-nav-link">
                    <i class="fas fa-cog"></i>
                    <span>Configurações</span>
                </a>
                <a href="suporte.php" class="mobile-nav-link">
                    <i class="fas fa-headset"></i>
                    <span>Suporte</span>
                </a>
            </nav>
            
            <div class="mobile-menu-footer">
                <div class="quick-actions-mobile">
                    <button class="btn btn-primary btn-sm" onclick="abrirModalRapido('novoPedido')">
                        <i class="fas fa-plus-circle"></i> Novo Pedido
                    </button>
                    <button class="btn btn-success btn-sm" onclick="abrirModalRapido('novaVenda')">
                        <i class="fas fa-cash-register"></i> Nova Venda
                    </button>
                </div>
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

        // Função para modais rápidos (placeholder)
        function abrirModalRapido(tipo) {
            switch(tipo) {
                case 'novoPedido':
                    window.location.href = 'dashboard_cliente_funcionario.php#novo-pedido';
                    break;
                case 'novaVenda':
                    window.location.href = 'vendas.php?nova-venda=true';
                    break;
                case 'adicionarProduto':
                    window.location.href = 'gestao_produtos.php?adicionar=true';
                    break;
            }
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

        // Atualização automática de status a cada 30 segundos
        setInterval(() => {
            // Em produção, você pode implementar AJAX para atualizar os contadores
            console.log('Atualizando status...');
        }, 30000);

        // Adicionar classe scroll ao header
        window.addEventListener('scroll', function() {
            const header = document.querySelector('.header-funcionario');
            if (window.scrollY > 50) {
                header.classList.add('scrolled');
            } else {
                header.classList.remove('scrolled');
            }
        });

        // Inicializar classe scroll
        document.addEventListener('DOMContentLoaded', function() {
            const header = document.querySelector('.header-funcionario');
            if (window.scrollY > 50) {
                header.classList.add('scrolled');
            }
        });
    </script>
</body>
</html>