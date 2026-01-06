<?php
session_start();
include '../../Conexao-e-Acesso-Seguranca/conexao.php';
require '../../Conexao-e-Acesso-Seguranca/acesso.php';
require '../../Conexao-e-Acesso-Seguranca/funcoes_logs.php';

verificar_acesso(['patrao', 'gerente']);

// Dados do usuário logado
$uid = (int)$_SESSION['usuario_id'];
$user = $mysqli->query("SELECT id, nome, cargo, foto_perfil FROM usuarios WHERE id=$uid")->fetch_assoc();

// Processar formulário de configurações
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($_POST['config'] as $chave => $valor) {
        $chave = $mysqli->real_escape_string($chave);
        $valor = $mysqli->real_escape_string($valor);
        
        $query = "UPDATE configuracoes SET valor = ? WHERE chave = ?";
        $stmt = $mysqli->prepare($query);
        $stmt->bind_param("ss", $valor, $chave);
        $stmt->execute();
    }
    
    registrarLog($mysqli, $uid, "Atualizou configurações do sistema");
    $_SESSION['sucesso'] = "Configurações atualizadas com sucesso!";
    header("Location: configuracoes.php");
    exit;
}

// Obter configurações atuais
$configuracoes = $mysqli->query("SELECT * FROM configuracoes")->fetch_all(MYSQLI_ASSOC);
$configs = [];
foreach ($configuracoes as $config) {
    $configs[$config['chave']] = $config['valor'];
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Configurações - Restaurante & Bar</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link rel="stylesheet" href="../../css/admin3.css">
  <style>
    .configuracoes-container {
      max-width: 800px;
      margin: 0 auto;
    }
    
    .config-card {
      background: white;
      border-radius: 10px;
      padding: 20px;
      box-shadow: 0 2px 10px rgba(0,0,0,0.1);
      margin-bottom: 20px;
    }
    
    .config-card h3 {
      margin-top: 0;
      padding-bottom: 10px;
      border-bottom: 1px solid #eee;
    }
    
    .form-group {
      margin-bottom: 15px;
    }
    
    .form-group label {
      display: block;
      margin-bottom: 5px;
      font-weight: 500;
    }
    
    .form-group input, 
    .form-group select, 
    .form-group textarea {
      width: 100%;
      padding: 8px;
      border: 1px solid #ddd;
      border-radius: 4px;
    }
    
    .form-row {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 15px;
    }
    
    .switch {
      position: relative;
      display: inline-block;
      width: 60px;
      height: 34px;
    }
    
    .switch input {
      opacity: 0;
      width: 0;
      height: 0;
    }
    
    .slider {
      position: absolute;
      cursor: pointer;
      top: 0;
      left: 0;
      right: 0;
      bottom: 0;
      background-color: #ccc;
      transition: .4s;
      border-radius: 34px;
    }
    
    .slider:before {
      position: absolute;
      content: "";
      height: 26px;
      width: 26px;
      left: 4px;
      bottom: 4px;
      background-color: white;
      transition: .4s;
      border-radius: 50%;
    }
    
    input:checked + .slider {
      background-color: #4CAF50;
    }
    
    input:checked + .slider:before {
      transform: translateX(26px);
    }
    
    .config-descricao {
      font-size: 0.9rem;
      color: #666;
      margin-top: 5px;
    }
  </style>
</head>
<body class="dashboard-gerente">

  <!-- Sidebar -->
  <aside class="sidebar">
    <div class="sidebar-header">
      <div class="logo">
        <img src="../img/logo-restaurante.png" alt="Restaurante & Bar">
        <span class="nome-restaurante">Restaurante & Bar</span>
      </div>
      <button class="sidebar-toggle"><i class="fas fa-bars"></i></button>
    </div>

    <div class="user-profile">
      <img src="<?= htmlspecialchars($user['foto_perfil'] ?? '../img/default-avatar.jpg') ?>" alt="Foto do Usuário">
      <div class="user-info">
        <h4><?= htmlspecialchars($user['nome']) ?></h4>
        <span class="cargo"><?= ucfirst(htmlspecialchars($user['cargo'])) ?></span>
      </div>
    </div>

    <nav class="sidebar-nav">
      <ul>
        <li><a href="../dashboard_gerente.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
        <li><a href="../funcionarios.php"><i class="fas fa-users"></i> Funcionários</a></li>
        <li><a href="../mural.php"><i class="fas fa-comment-alt"></i> Mural</a></li>
        <li class="menu-section">Restaurante</li>
        <li><a href="../cardapio.php"><i class="fas fa-utensils"></i> Cardápio</a></li>
        <li><a href="../mesas.php"><i class="fas fa-chair"></i> Mesas</a></li>
        <li><a href="../pedidos.php"><i class="fas fa-receipt"></i> Pedidos</a></li>
        <li><a href="../reservas.php"><i class="fas fa-calendar-check"></i> Reservas</a></li>
        <li class="menu-section">Bar</li>
        <li><a href="../bebidas.php"><i class="fas fa-glass-martini-alt"></i> Bebidas</a></li>
        <li><a href="../estoque-bar.php"><i class="fas fa-warehouse"></i> Estoque Bar</a></li>
        <li class="menu-section">Administração</li>
        <li><a href="../relatorios.php"><i class="fas fa-chart-line"></i> Relatórios</a></li>
        <li class="active"><a href="../configuracoes.php"><i class="fas fa-cog"></i> Configurações</a></li>
      </ul>
    </nav>

    <div class="sidebar-footer">
      <a href="../logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Sair</a>
    </div>
  </aside>

  <!-- Conteúdo Principal -->
  <main class="main-content">
    <header class="main-header">
      <h1>Configurações do Sistema</h1>
    </header>

    <?php if (isset($_SESSION['sucesso'])): ?>
      <div class="alert alert-success">
        <?= $_SESSION['sucesso'] ?>
        <?php unset($_SESSION['sucesso']); ?>
      </div>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['erro'])): ?>
      <div class="alert alert-danger">
        <?= $_SESSION['erro'] ?>
        <?php unset($_SESSION['erro']); ?>
      </div>
    <?php endif; ?>

    <div class="configuracoes-container">
      <form method="post">
        <!-- Configurações Gerais -->
        <div class="config-card">
          <h3><i class="fas fa-cog"></i> Configurações Gerais</h3>
          
          <div class="form-row">
            <div class="form-group">
              <label for="horario_abertura">Horário de Abertura</label>
              <input type="time" id="horario_abertura" name="config[horario_abertura]" value="<?= htmlspecialchars($configs['horario_abertura'] ?? '') ?>">
              <div class="config-descricao">Horário que o restaurante abre para funcionamento</div>
            </div>
            
            <div class="form-group">
              <label for="horario_fechamento">Horário de Fechamento</label>
              <input type="time" id="horario_fechamento" name="config[horario_fechamento]" value="<?= htmlspecialchars($configs['horario_fechamento'] ?? '') ?>">
              <div class="config-descricao">Horário que o restaurante fecha</div>
            </div>
          </div>
          
          <div class="form-row">
            <div class="form-group">
              <label for="taxa_servico">Taxa de Serviço (%)</label>
              <input type="number" id="taxa_servico" name="config[taxa_servico]" min="0" max="20" step="0.1" value="<?= htmlspecialchars($configs['taxa_servico'] ?? '') ?>">
              <div class="config-descricao">Percentual adicionado como taxa de serviço</div>
            </div>
            
            <div class="form-group">
              <label for="capacidade_maxima">Capacidade Máxima</label>
              <input type="number" id="capacidade_maxima" name="config[capacidade_maxima]" min="1" value="<?= htmlspecialchars($configs['capacidade_maxima'] ?? '') ?>">
              <div class="config-descricao">Número máximo de clientes simultâneos</div>
            </div>
          </div>
        </div>
        
        <!-- Configurações de Reservas -->
        <div class="config-card">
          <h3><i class="fas fa-calendar-alt"></i> Configurações de Reservas</h3>
          
          <div class="form-row">
            <div class="form-group">
              <label for="tempo_limite_reserva">Tempo Limite de Reserva (horas)</label>
              <input type="number" id="tempo_limite_reserva" name="config[tempo_limite_reserva]" min="1" value="<?= htmlspecialchars($configs['tempo_limite_reserva'] ?? '') ?>">
              <div class="config-descricao">Tempo máximo que uma mesa pode ficar reservada</div>
            </div>
          </div>
        </div>
        
        <!-- Configurações de Estoque -->
        <div class="config-card">
          <h3><i class="fas fa-warehouse"></i> Configurações de Estoque</h3>
          
          <div class="form-row">
            <div class="form-group">
              <label for="estoque_minimo">Estoque Mínimo</label>
              <input type="number" id="estoque_minimo" name="config[estoque_minimo]" min="1" value="<?= htmlspecialchars($configs['estoque_minimo'] ?? '') ?>">
              <div class="config-descricao">Quantidade mínima para alerta de estoque baixo</div>
            </div>
          </div>
        </div>
        
        <!-- Configurações do Sistema -->
        <div class="config-card">
          <h3><i class="fas fa-server"></i> Configurações do Sistema</h3>
          
          <div class="form-group">
            <label>
              Modo Manutenção
              <label class="switch">
                <input type="checkbox" name="config[modo_manutencao]" value="1" <?= ($configs['modo_manutencao'] ?? '0') == '1' ? 'checked' : '' ?>>
                <span class="slider"></span>
              </label>
            </label>
            <div class="config-descricao">Quando ativado, apenas administradores podem acessar o sistema</div>
          </div>
        </div>
        
        <button type="submit" class="btn-submit">
          <i class="fas fa-save"></i> Salvar Configurações
        </button>
      </form>
    </div>
  </main>

  <!-- Scripts -->
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <script>
  $(document).ready(function() {
    // Sidebar responsivo
    $('.sidebar-toggle').click(function() {
      $('.sidebar').toggleClass('active');
    });
  });
  </script>
</body>
</html>