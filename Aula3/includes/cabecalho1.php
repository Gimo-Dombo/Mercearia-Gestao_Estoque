<?php
//session_start();
require_once '../db.php';

// Carrega as configurações da empresa
$configEmpresa = [];
if (file_exists('../config/empresa_config.json')) {
    $configEmpresa = json_decode(file_get_contents('../config/empresa_config.json'), true);
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($configEmpresa['nome'] ?? 'Sistema de Gestão de Estoque') ?></title>
    <link rel="stylesheet" href="../css/estilo.css">
    <link rel="stylesheet" href="../css/cabecalho.css">
    <link rel="stylesheet" href="../css/cabecalho1.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>
<body>
    <header class="main-header">
        <div class="container">
            <div class="logo">
                <a href="index.php">
                    <img src="<?= !empty($configEmpresa['logo']) ? '../' . htmlspecialchars($configEmpresa['logo']) : '../assets/logo.png' ?>" 
                         alt="Logo <?= htmlspecialchars($configEmpresa['nome'] ?? 'EstoqueMaster') ?>">
                    <span><?= htmlspecialchars($configEmpresa['nome'] ?? 'EstoqueMaster') ?></span>
                </a>
            </div>
            
            <nav class="main-nav">
                <ul>
                    <li><a href="index00.php"><i class="fas fa-home"></i> Início</a></li>
                    <li><a href="produtos.php"><i class="fas fa-boxes"></i> Produtos</a></li>
                    
                    <?php if (isset($_SESSION['usuario_id'])): ?>
                        <li><a href="comunicacao00/chat.php"><i class="fas fa-comments"></i> Chat</a></li>
                        <?php if ($_SESSION['nivel_acesso'] === 'admin' || $_SESSION['nivel_acesso'] === 'gerente'): ?>
                            <li><a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                        <?php endif; ?>
                    <?php endif; ?>
                </ul>
            </nav>
            
            <div class="user-area">
                <?php if (isset($_SESSION['usuario_id'])): ?>
                    <div class="dropdown">
                        <button class="dropdown-btn">
                            <img src="<?= $_SESSION['foto_perfil'] ? '../uploads/' . htmlspecialchars($_SESSION['foto_perfil']) : '../assets/avatar-placeholder.png' ?>" 
                                 alt="<?= htmlspecialchars($_SESSION['usuario_nome']) ?>" class="user-avatar">
                            <span><?= htmlspecialchars($_SESSION['usuario_nome']) ?></span>
                            <i class="fas fa-caret-down"></i>
                        </button>
                        <div class="dropdown-content">
                            <a href="perfil.php"><i class="fas fa-user"></i> Perfil</a>
                            <a href="configuracoes.php"><i class="fas fa-cog"></i> Configurações</a>
                            <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Sair</a>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="auth-buttons">
                        <a href="../login.php" class="btn btn-outline">Login</a>
                        <a href="../register.php" class="btn">Cadastre-se</a>
                    </div>
                <?php endif; ?>
            </div>
            
            <button class="mobile-menu-btn">
                <i class="fas fa-bars"></i>
            </button>
        </div>
    </header>

    <div class="mobile-menu">
        <nav>
            <ul>
                <li><a href="index00.php"><i class="fas fa-home"></i> Início</a></li>
                <li><a href="produtos.php"><i class="fas fa-boxes"></i> Produtos</a></li>
                
                <?php if (isset($_SESSION['usuario_id'])): ?>
                    <li><a href="chat.php"><i class="fas fa-comments"></i> Chat</a></li>
                    <?php if ($_SESSION['nivel_acesso'] === 'admin' || $_SESSION['nivel_acesso'] === 'gerente'): ?>
                        <li><a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                    <?php endif; ?>
                    
                    <li class="divider"></li>
                    <li><a href="perfil.php"><i class="fas fa-user"></i> Perfil</a></li>
                    <li><a href="configuracoes.php"><i class="fas fa-cog"></i> Configurações</a></li>
                    <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Sair</a></li>
                <?php else: ?>
                    <li><a href="login.php"><i class="fas fa-sign-in-alt"></i> Login</a></li>
                    <li><a href="cadastro.php"><i class="fas fa-user-plus"></i> Cadastre-se</a></li>
                <?php endif; ?>
            </ul>
        </nav>
    </div>

    <main class="container">