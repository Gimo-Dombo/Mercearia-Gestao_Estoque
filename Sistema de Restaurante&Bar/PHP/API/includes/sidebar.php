<?php
/**
 * Sidebar do Painel Administrativo
 * 
 * @version 2.0
 */

// Verifica se o usuário tem permissão para itens específicos
$isAdmin = ($user['cargo'] === 'administrador');
$isManager = ($isAdmin || $user['cargo'] === 'gerente');
?>
<aside class="admin-sidebar" id="admin-sidebar">
    <div class="sidebar-header">
        <div class="logo-container">
            <img src="/assets/img/logo-white.png" alt="<?= htmlspecialchars($configs['nome_empresa'] ?? 'Logo') ?>" class="logo">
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
            <li class="<?= basename($_SERVER['PHP_SELF']) === 'dashboard.php' ? 'active' : '' ?>">
                <a href="/php/dashboards/dashboard.php">
                    <i class="fas fa-tachometer-alt"></i>
                    <span class="menu-text">Dashboard</span>
                    <span class="badge badge-primary"><?= $estatisticas['alertas'] > 0 ? $estatisticas['alertas'] : '' ?></span>
                </a>
            </li>
            
            <li class="menu-section">Gerenciamento</li>
            
            <li class="<?= strpos($_SERVER['REQUEST_URI'], 'cardapio') !== false ? 'active' : '' ?>">
                <a href="/php/dashboards/cardapio/gerenciar.php">
                    <i class="fas fa-utensils"></i>
                    <span class="menu-text">Cardápio</span>
                </a>
            </li>
            
            <li class="<?= strpos($_SERVER['REQUEST_URI'], 'pedidos') !== false ? 'active' : '' ?>">
                <a href="/php/dashboards/pedidos/lista.php">
                    <i class="fas fa-receipt"></i>
                    <span class="menu-text">Pedidos</span>
                    <span class="badge badge-warning"><?= $estatisticas['pedidos_hoje'] > 0 ? $estatisticas['pedidos_hoje'] : '' ?></span>
                </a>
            </li>
            
            <li class="<?= strpos($_SERVER['REQUEST_URI'], 'clientes') !== false ? 'active' : '' ?>">
                <a href="/php/dashboards/clientes/">
                    <i class="fas fa-users"></i>
                    <span class="menu-text">Clientes</span>
                    <span class="badge badge-success"><?= $estatisticas['novos_clientes'] > 0 ? $estatisticas['novos_clientes'] : '' ?></span>
                </a>
            </li>
            
            <?php if ($isManager): ?>
            <li class="menu-section">Administração</li>
            
            <li class="<?= strpos($_SERVER['REQUEST_URI'], 'funcionarios') !== false ? 'active' : '' ?>">
                <a href="/php/dashboards/funcionarios/">
                    <i class="fas fa-users-cog"></i>
                    <span class="menu-text">Funcionários</span>
                </a>
            </li>
            
            <li class="<?= strpos($_SERVER['REQUEST_URI'], 'relatorios') !== false ? 'active' : '' ?>">
                <a href="/php/dashboards/relatorios/">
                    <i class="fas fa-chart-bar"></i>
                    <span class="menu-text">Relatórios</span>
                </a>
            </li>
            
            <li class="<?= strpos($_SERVER['REQUEST_URI'], 'comunicacao') !== false ? 'active' : '' ?>">
                <a href="/php/dashboards/comunicacao/">
                    <i class="fas fa-comments"></i>
                    <span class="menu-text">Comunicação</span>
                    <span class="badge badge-info"><?= $estatisticas['mensagens_nao_lidas'] ?? '' ?></span>
                </a>
            </li>
            
            <li class="<?= strpos($_SERVER['REQUEST_URI'], 'configuracoes') !== false ? 'active' : '' ?>">
                <a href="/php/dashboards/configuracoes/">
                    <i class="fas fa-cog"></i>
                    <span class="menu-text">Configurações</span>
                </a>
            </li>
            <?php endif; ?>
            
            <?php if ($isAdmin): ?>
            <li class="menu-section">Sistema</li>
            
            <li class="<?= strpos($_SERVER['REQUEST_URI'], 'backup') !== false ? 'active' : '' ?>">
                <a href="/php/dashboards/backup/">
                    <i class="fas fa-database"></i>
                    <span class="menu-text">Backup</span>
                </a>
            </li>
            
            <li class="<?= strpos($_SERVER['REQUEST_URI'], 'logs') !== false ? 'active' : '' ?>">
                <a href="/php/dashboards/logs/">
                    <i class="fas fa-clipboard-list"></i>
                    <span class="menu-text">Logs do Sistema</span>
                </a>
            </li>
            <?php endif; ?>
        </ul>
    </nav>

    <div class="system-status">
        <h4>Status do Sistema</h4>
        <div class="status-item <?= $estatisticas['alertas'] > 0 ? 'warning' : 'success' ?>">
            <i class="fas fa-<?= $estatisticas['alertas'] > 0 ? 'exclamation-triangle' : 'check-circle' ?>"></i>
            <span><?= $estatisticas['alertas'] > 0 ? $estatisticas['alertas'].' alertas' : 'Tudo ok' ?></span>
        </div>
        <div class="status-item <?= ($estatisticas['pedidos_pendentes'] ?? 0) > 5 ? 'warning' : 'info' ?>">
            <i class="fas fa-clipboard-list"></i>
            <span><?= $estatisticas['pedidos_pendentes'] ?? 0 ?> pedidos pendentes</span>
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

<!-- Script para controle do sidebar -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const sidebar = document.getElementById('admin-sidebar');
    const toggleBtn = document.getElementById('sidebar-toggle');
    const collapseBtn = document.getElementById('sidebar-collapse');
    
    // Toggle mobile menu
    toggleBtn.addEventListener('click', function() {
        sidebar.classList.toggle('mobile-open');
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
    
    // Fechar menu ao clicar em um item (mobile)
    const menuItems = document.querySelectorAll('#admin-menu a');
    menuItems.forEach(item => {
        item.addEventListener('click', function() {
            if (window.innerWidth < 992) {
                sidebar.classList.remove('mobile-open');
            }
        });
    });
});
</script>