<?php
include 'db.php';

// Carregar configurações se não estiverem na sessão
if (!isset($_SESSION['configuracoes'])) {
    $result = $mysqli->query("SELECT * FROM configuracoes WHERE id = 1");
    if ($result && $result->num_rows > 0) {
        $_SESSION['configuracoes'] = $result->fetch_assoc();
    } else {
        // Configurações padrão
        $_SESSION['configuracoes'] = [
            'nome_mercearia' => 'Mercearia Excelência',
            'telefone' => '+258 84 123 4567',
            'endereco' => 'Av. 25 de Setembro, nº 1234, Maputo',
            'moeda' => 'MZN'
        ];
    }
}

$configuracoes = $_SESSION['configuracoes'];
$notificacoes_count = 0;

if (isset($_SESSION['usuario_id'])) {
    $query = "SELECT COUNT(*) as total FROM notificacoes 
              WHERE usuario_id = {$_SESSION['usuario_id']} 
              AND lida = FALSE";
    $result = $mysqli->query($query);
    if ($result) {
        $row = $result->fetch_assoc();
        $notificacoes_count = $row['total'];
    }
}
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title ?? 'Sistema de Estoque'); ?></title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <?php if (isset($extra_css)) echo $extra_css; ?>
</head>
<body>
    <?php
    // Start session if not already started
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    // Security checks
    $current_page = basename($_SERVER['PHP_SELF']);
    $allowed_pages = ['login.php', 'recuperar_senha.php'];
   /* 
    if (!isset($_SESSION['usuario_id']) && !in_array($current_page, $allowed_pages)) {
        header("Location: login.php");
        exit();
    }
    */

    // Set default values for session variables
    $_SESSION['nivel_acesso'] = $_SESSION['nivel_acesso'] ?? 'funcionario';
    $_SESSION['usuario_nome'] = $_SESSION['usuario_nome'] ?? 'Usuário';
    ?>
    
    <header>
  <div class="header-content">
    <div class="logo">
<?php if (!empty($configuracoes['logo_path'])): ?>
        <img src="<?= $configuracoes['logo_path'] ?>" alt="<?= htmlspecialchars($configuracoes['nome_mercearia']) ?>" class="logo-img">
    <?php else: ?>
        <i class="fas fa-store"></i>
    <?php endif; ?>
    <span><?= htmlspecialchars($configuracoes['nome_mercearia']) ?></span>

            </div>
    
    <button class="menu-toggle" aria-label="Toggle menu">
      <i class="fas fa-bars"></i>
    </button>
    
    <nav class="nav-menu">
      <a href="dashboard_admin.php" class="nav-item active">
        <i class="fas fa-home"></i> Dashboard
      </a>
      <a href="produtos_analise.php" class="nav-item">
        <i class="fas fa-boxes"></i> Produtos
      </a>
      <a href="lucros.php" class="nav-item">
        <i class="fas fa-shopping-cart"></i> Calculo de Ganhos e Despesa
      </a>
      <a href="relatorios_admin.php" class="nav-item">
        <i class="fas fa-chart-line"></i> Relatórios
      </a>
      <a href="configuracoes.php" class="nav-item">
        <i class="fas fa-cog"></i> Configurações
      </a>

      <a href="perfil.php" class="nav-item">
    <i class="fas fa-user"></i> Meu Perfil
</a>

      <a href="logout.php" class="nav-item">
        <i class="fas fa-sign-out-alt"></i> Sair
      </a>

      
      
      <!-- Notificação exemplo -->
      <div class="nav-item" style="position: relative;">
       
<a href="notificacoes.php" class="nav-item" style="position: relative;">
    <i class="fas fa-bell"></i>
    <?php if ($notificacoes_count > 0): ?>
    <span class="notification-badge"><?= $notificacoes_count ?></span>
    <?php endif; ?>
</a>


      </div>

      <!-- No header_admin.php, adicionar no menu de navegação -->
<div class="quick-actions">
    <a href="adicionar_produto.php" class="quick-action" title="Adicionar Produto">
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
  </div>
  <style>
    .logo-img {
        height: 40px;
        margin-right: 10px;
        vertical-align: middle;
    }
    
    .logo {
        display: flex;
        align-items: center;
    }

    
</style>
</header>


    <main class="container">
        <!-- Error/success messages display -->
        <?php if (isset($_SESSION['mensagem_erro'])): ?>
            <div class="alert alert-danger">
                <?php 
                echo htmlspecialchars($_SESSION['mensagem_erro']); 
                unset($_SESSION['mensagem_erro']);
                ?>
            </div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['mensagem_sucesso'])): ?>
            <div class="alert alert-success">
                <?php 
                echo htmlspecialchars($_SESSION['mensagem_sucesso']); 
                unset($_SESSION['mensagem_sucesso']);
                ?>
            </div>
        <?php endif; ?>