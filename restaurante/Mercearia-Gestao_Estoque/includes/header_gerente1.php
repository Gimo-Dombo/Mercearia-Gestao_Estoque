<?php
// Verificar se o usuário está logado e é gerente
if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit();
}

if ($_SESSION['nivel_acesso'] !== 'gerente') {
    header("Location: acesso_negado.php");
    exit();
}
?>

<header class="header">
    <div class="header-content">
        <div class="logo">
            <img src="img/logo-mercearia.png" alt="Logo da Mercearia">
            <h1>Mercearia Xhalunga Inc</h1>
        </div>
        
        <nav class="nav-menu">
            <a href="dashboard_gerente.php" class="nav-link"><i class="bi bi-speedometer2"></i> Dashboard</a>
            <a href="gerenciar_produtos1.php" class="nav-link"><i class="bi bi-box-seam"></i>Gerenciar Produtos</a>
            <a href="lucros.php" class="nav-link"><i class="bi bi-cash-stack"></i> Calculo de Ganhos e Despesa</a>
            <a href="relatorios.php" class="nav-link"><i class="bi bi-graph-up"></i> Relatórios</a>
            <a href="dashboard.php" class="nav-link"><i class="bi bi-people"></i> Funcionários</a>
        </nav>
        
        <div class="user-menu">
            <span class="me-2">Olá, <?= htmlspecialchars($_SESSION['nome']) ?></span>
            <div class="user-avatar" id="userAvatar">
                <?= strtoupper(substr($_SESSION['nome'], 0, 1)) ?>
            </div>
            
            <!-- Menu dropdown do usuário -->
            <div class="dropdown-menu" id="userDropdown" style="display: none;">
                <a href="perfil.php" class="dropdown-item"><i class="bi bi-person"></i> Perfil</a>
                <a href="configuracoes.php" class="dropdown-item"><i class="bi bi-gear"></i> Configurações</a>
                <div class="dropdown-divider"></div>
                <a href="logout.php" class="dropdown-item text-danger"><i class="bi bi-box-arrow-right"></i> Sair</a>
            </div>
        </div>
    </div>
</header>