<?php
session_start();
include '../../Conexao-e-Acesso-Seguranca/conexao.php';
require '../../Conexao-e-Acesso-Seguranca/acesso.php';
require '../../Conexao-e-Acesso-Seguranca/funcoes_logs.php';

verificar_acesso(['patrao', 'gerente']);

// Dados do usuário logado
$uid = (int)$_SESSION['usuario_id'];
$user = $mysqli->query("SELECT id, nome, cargo, foto_perfil FROM usuarios WHERE id=$uid")->fetch_assoc();

// Processamento de formulários
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['adicionar_funcionario'])) {
        $nome = $mysqli->real_escape_string($_POST['nome']);
        $email = $mysqli->real_escape_string($_POST['email']);
        $senha = password_hash($_POST['senha'], PASSWORD_DEFAULT);
        $cargo = $mysqli->real_escape_string($_POST['cargo']);
        $celular = $mysqli->real_escape_string($_POST['celular'] ?? '');
        $bairro = $mysqli->real_escape_string($_POST['bairro'] ?? '');
        
        $query = "INSERT INTO usuarios (nome, email, senha, cargo, celular, bairro) 
                  VALUES ('$nome', '$email', '$senha', '$cargo', '$celular', '$bairro')";
        
        if ($mysqli->query($query)) {
            $novo_id = $mysqli->insert_id;
            registrarLog($mysqli, $uid, "Adicionou funcionário ID $novo_id - $nome");
            $_SESSION['sucesso'] = "Funcionário adicionado com sucesso!";
        } else {
            $_SESSION['erro'] = "Erro ao adicionar funcionário: " . $mysqli->error;
        }
        header("Location: funcionarios.php");
        exit;
    }
    
    if (isset($_POST['editar_funcionario'])) {
        $funcionario_id = (int)$_POST['funcionario_id'];
        $nome = $mysqli->real_escape_string($_POST['nome']);
        $email = $mysqli->real_escape_string($_POST['email']);
        $cargo = $mysqli->real_escape_string($_POST['cargo']);
        $celular = $mysqli->real_escape_string($_POST['celular'] ?? '');
        $bairro = $mysqli->real_escape_string($_POST['bairro'] ?? '');
        $modo_plus = isset($_POST['modo_plus']) ? 1 : 0;
        
        $query = "UPDATE usuarios SET 
                  nome = '$nome',
                  email = '$email',
                  cargo = '$cargo',
                  celular = '$celular',
                  bairro = '$bairro',
                  modo_plus = $modo_plus
                  WHERE id = $funcionario_id";
        
        if ($mysqli->query($query)) {
            registrarLog($mysqli, $uid, "Editou funcionário ID $funcionario_id");
            $_SESSION['sucesso'] = "Funcionário atualizado com sucesso!";
        } else {
            $_SESSION['erro'] = "Erro ao atualizar funcionário: " . $mysqli->error;
        }
        header("Location: funcionarios.php");
        exit;
    }
    
    if (isset($_POST['alterar_status'])) {
        $funcionario_id = (int)$_POST['funcionario_id'];
        $acao = $mysqli->real_escape_string($_POST['acao']);
        
        if ($acao === 'desativar') {
            $query = "UPDATE usuarios SET ativo = 0 WHERE id = $funcionario_id";
            $mensagem = "desativado";
        } else {
            $query = "UPDATE usuarios SET ativo = 1 WHERE id = $funcionario_id";
            $mensagem = "reativado";
        }
        
        if ($mysqli->query($query)) {
            registrarLog($mysqli, $uid, "$mensagem funcionário ID $funcionario_id");
            $_SESSION['sucesso'] = "Funcionário $mensagem com sucesso!";
        } else {
            $_SESSION['erro'] = "Erro ao $mensagem funcionário: " . $mysqli->error;
        }
        header("Location: funcionarios.php");
        exit;
    }
    
    if (isset($_POST['redefinir_senha'])) {
        $funcionario_id = (int)$_POST['funcionario_id'];
        $senha = password_hash($_POST['nova_senha'], PASSWORD_DEFAULT);
        
        $query = "UPDATE usuarios SET senha = '$senha' WHERE id = $funcionario_id";
        
        if ($mysqli->query($query)) {
            registrarLog($mysqli, $uid, "Redefiniu senha do funcionário ID $funcionario_id");
            $_SESSION['sucesso'] = "Senha redefinida com sucesso!";
        } else {
            $_SESSION['erro'] = "Erro ao redefinir senha: " . $mysqli->error;
        }
        header("Location: funcionarios.php");
        exit;
    }
}

// Obter lista de funcionários (exceto o patrão)
$query = "SELECT id, nome, email, cargo, celular, bairro, foto_perfil, ativo, modo_plus 
          FROM usuarios 
          WHERE cargo != 'patrao'
          ORDER BY ativo DESC, nome ASC";
$funcionarios = $mysqli->query($query);

// Contar funcionários por status
$estatisticas = $mysqli->query("
    SELECT 
        SUM(CASE WHEN ativo = 1 THEN 1 ELSE 0 END) as ativos,
        SUM(CASE WHEN ativo = 0 THEN 1 ELSE 0 END) as inativos,
        COUNT(*) as total
    FROM usuarios
    WHERE cargo != 'patrao'
")->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Gestão de Funcionários - Restaurante & Bar</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link rel="stylesheet" href="./../../css/admin3.css">
   <link rel="stylesheet" href="./../../css/mais_vendido1.css">
  <style>
    /* Estilos específicos para a página de funcionários */
    .funcionarios-container {
      display: grid;
      grid-template-columns: 250px 1fr;
      gap: 20px;
    }
    
    .funcionarios-stats {
      background: white;
      border-radius: 10px;
      padding: 20px;
      box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    }
    
    .stat-card {
      display: flex;
      align-items: center;
      margin-bottom: 15px;
      padding-bottom: 15px;
      border-bottom: 1px solid #eee;
    }
    
    .stat-icon {
      width: 40px;
      height: 40px;
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      margin-right: 15px;
      color: white;
    }
    
    .stat-ativos { background-color: #4CAF50; }
    .stat-inativos { background-color: #F44336; }
    .stat-total { background-color: #2196F3; }
    
    .stat-info h3 {
      margin: 0;
      font-size: 1.2rem;
    }
    
    .stat-info p {
      margin: 0;
      color: #666;
      font-size: 0.9rem;
    }
    
    .funcionario-card {
      background: white;
      border-radius: 8px;
      padding: 15px;
      margin-bottom: 15px;
      box-shadow: 0 2px 5px rgba(0,0,0,0.1);
      display: grid;
      grid-template-columns: 80px 1fr auto;
      gap: 15px;
      align-items: center;
    }
    
    .funcionario-card.inativo {
      opacity: 0.7;
      background-color: #f9f9f9;
    }
    
    .funcionario-avatar {
      width: 80px;
      height: 80px;
      border-radius: 50%;
      object-fit: cover;
      border: 3px solid #eee;
    }
    
    .funcionario-info h3 {
      margin: 0 0 5px 0;
      display: flex;
      align-items: center;
      gap: 10px;
    }
    
    .funcionario-cargo {
      display: inline-block;
      background: #e3f2fd;
      color: #1976d2;
      padding: 3px 8px;
      border-radius: 4px;
      font-size: 0.8rem;
      font-weight: 500;
    }
    
    .funcionario-plus {
      display: inline-block;
      background: #fff8e1;
      color: #ff8f00;
      padding: 3px 8px;
      border-radius: 4px;
      font-size: 0.8rem;
      font-weight: 500;
    }
    
    .funcionario-contato {
      color: #666;
      font-size: 0.9rem;
      margin: 5px 0;
    }
    
    .funcionario-acoes {
      display: flex;
      flex-direction: column;
      gap: 10px;
    }
    
    .btn-sm {
      padding: 5px 10px;
      font-size: 0.8rem;
      white-space: nowrap;
    }
    
    .badge-status {
      display: inline-block;
      padding: 3px 8px;
      border-radius: 4px;
      font-size: 0.8rem;
      font-weight: 500;
    }
    
    .status-ativo { background: #e8f5e9; color: #2e7d32; }
    .status-inativo { background: #ffebee; color: #c62828; }
    
    /* Modal styles */
    .modal-body .form-group {
      margin-bottom: 15px;
    }
    
    .modal-body label {
      display: block;
      margin-bottom: 5px;
      font-weight: 500;
    }
    
    .modal-body input, 
    .modal-body select, 
    .modal-body textarea {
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
    
    .password-strength {
      height: 5px;
      background: #f0f0f0;
      border-radius: 3px;
      margin-top: 5px;
      overflow: hidden;
    }
    
    .password-strength-bar {
      height: 100%;
      width: 0%;
      transition: width 0.3s;
    }
  </style>
</head>
<body class="dashboard-gerente">

  <!-- Sidebar -->
  <aside class="sidebar">
    <div class="sidebar-header">
      <div class="logo">
        <img src="img/logo-restaurante.png" alt="Restaurante & Bar">
        <span class="nome-restaurante">Restaurante & Bar</span>
      </div>
      <button class="sidebar-toggle"><i class="fas fa-bars"></i></button>
    </div>

    <div class="user-profile">
      <img src="<?= htmlspecialchars($user['foto_perfil'] ?? 'img/default-avatar.jpg') ?>" alt="Foto do Usuário">
      <div class="user-info">
        <h4><?= htmlspecialchars($user['nome']) ?></h4>
        <span class="cargo"><?= ucfirst(htmlspecialchars($user['cargo'])) ?></span>
      </div>
    </div>

    <nav class="sidebar-nav">
      <ul>
        <li><a href="dashboard_gerente.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
        <li class="active"><a href="funcionarios.php"><i class="fas fa-users"></i> Funcionários</a></li>
        <li><a href="mural.php"><i class="fas fa-comment-alt"></i> Mural</a></li>
        <li class="menu-section">Restaurante</li>
        <li><a href="cardapio.php"><i class="fas fa-utensils"></i> Cardápio</a></li>
        <li><a href="mesas.php"><i class="fas fa-chair"></i> Mesas</a></li>
        <li><a href="pedidos.php"><i class="fas fa-receipt"></i> Pedidos</a></li>
        <li><a href="reservas.php"><i class="fas fa-calendar-check"></i> Reservas</a></li>
        <li class="menu-section">Bar</li>
        <li><a href="bebidas.php"><i class="fas fa-glass-martini-alt"></i> Bebidas</a></li>
        <li><a href="estoque-bar.php"><i class="fas fa-warehouse"></i> Estoque Bar</a></li>
        <li class="menu-section">Administração</li>
        <li><a href="relatorios.php"><i class="fas fa-chart-line"></i> Relatórios</a></li>
        <li><a href="configuracoes.php"><i class="fas fa-cog"></i> Configurações</a></li>
      </ul>
    </nav>

    <div class="sidebar-footer">
      <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Sair</a>
    </div>
  </aside>

  <!-- Conteúdo Principal -->
  <main class="main-content">
    <header class="main-header">
      <h1>Gestão de Funcionários</h1>
      <div class="header-actions">
        <button class="btn-primary" id="addFuncionarioBtn">
          <i class="fas fa-plus"></i> Novo Funcionário
        </button>
      </div>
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

    <div class="funcionarios-container">
      <!-- Estatísticas -->
      <div class="funcionarios-stats">
        <h3>Visão Geral</h3>
        
        <div class="stat-card">
          <div class="stat-icon stat-ativos">
            <i class="fas fa-user-check"></i>
          </div>
          <div class="stat-info">
            <h3><?= $estatisticas['ativos'] ?></h3>
            <p>Ativos</p>
          </div>
        </div>
        
        <div class="stat-card">
          <div class="stat-icon stat-inativos">
            <i class="fas fa-user-times"></i>
          </div>
          <div class="stat-info">
            <h3><?= $estatisticas['inativos'] ?></h3>
            <p>Inativos</p>
          </div>
        </div>
        
        <div class="stat-card">
          <div class="stat-icon stat-total">
            <i class="fas fa-users"></i>
          </div>
          <div class="stat-info">
            <h3><?= $estatisticas['total'] ?></h3>
            <p>Total</p>
          </div>
        </div>
        
        <div class="filtros">
          <h3>Filtros</h3>
          <div class="form-group">
            <label for="filtro_status">Status</label>
            <select id="filtro_status" class="filtro-select">
              <option value="todos">Todos</option>
              <option value="ativos">Ativos</option>
              <option value="inativos">Inativos</option>
            </select>
          </div>
          
          <div class="form-group">
            <label for="filtro_cargo">Cargo</label>
            <select id="filtro_cargo" class="filtro-select">
              <option value="todos">Todos</option>
              <option value="gerente">Gerentes</option>
              <option value="funcionario-plus">Funcionários Plus</option>
              <option value="funcionario">Funcionários</option>
            </select>
          </div>
        </div>
      </div>
      
      <!-- Lista de Funcionários -->
      <div class="funcionarios-lista">
        <h2>Todos os Funcionários</h2>
        
        <?php if ($funcionarios && $funcionarios->num_rows > 0): ?>
          <?php while ($func = $funcionarios->fetch_assoc()): ?>
            <div class="funcionario-card <?= $func['ativo'] ? '' : 'inativo' ?>" 
                 data-status="<?= $func['ativo'] ? 'ativo' : 'inativo' ?>"
                 data-cargo="<?= $func['cargo'] ?>">
              <img src="<?= htmlspecialchars($func['foto_perfil'] ?? 'img/default-avatar.jpg') ?>" 
                   alt="<?= htmlspecialchars($func['nome']) ?>" 
                   class="funcionario-avatar">
              
              <div class="funcionario-info">
                <h3>
                  <?= htmlspecialchars($func['nome']) ?>
                  <span class="funcionario-cargo"><?= ucfirst($func['cargo']) ?></span>
                  <?php if ($func['modo_plus']): ?>
                    <span class="funcionario-plus">Plus</span>
                  <?php endif; ?>
                </h3>
                
                <div class="funcionario-contato">
                  <div><i class="fas fa-envelope"></i> <?= htmlspecialchars($func['email']) ?></div>
                  <?php if (!empty($func['celular'])): ?>
                    <div><i class="fas fa-phone"></i> <?= htmlspecialchars($func['celular']) ?></div>
                  <?php endif; ?>
                  <?php if (!empty($func['bairro'])): ?>
                    <div><i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($func['bairro']) ?></div>
                  <?php endif; ?>
                </div>
                
                <div>
                  <span class="badge-status status-<?= $func['ativo'] ? 'ativo' : 'inativo' ?>">
                    <i class="fas fa-<?= $func['ativo'] ? 'check' : 'times' ?>"></i>
                    <?= $func['ativo'] ? 'Ativo' : 'Inativo' ?>
                  </span>
                </div>
              </div>
              
              <div class="funcionario-acoes">
                <button class="btn-sm btn-edit" 
                        onclick="abrirModalEditar(
                          <?= $func['id'] ?>, 
                          '<?= htmlspecialchars($func['nome'], ENT_QUOTES) ?>',
                          '<?= htmlspecialchars($func['email'], ENT_QUOTES) ?>',
                          '<?= $func['cargo'] ?>',
                          '<?= htmlspecialchars($func['celular'] ?? '', ENT_QUOTES) ?>',
                          '<?= htmlspecialchars($func['bairro'] ?? '', ENT_QUOTES) ?>',
                          <?= $func['modo_plus'] ? 'true' : 'false' ?>
                        )">
                  <i class="fas fa-edit"></i> Editar
                </button>
                
                <?php if ($func['ativo']): ?>
                  <button class="btn-sm btn-danger" 
                          onclick="confirmarAcao('desativar', <?= $func['id'] ?>, '<?= htmlspecialchars($func['nome'], ENT_QUOTES) ?>')">
                    <i class="fas fa-user-times"></i> Desativar
                  </button>
                <?php else: ?>
                  <button class="btn-sm btn-success" 
                          onclick="confirmarAcao('ativar', <?= $func['id'] ?>, '<?= htmlspecialchars($func['nome'], ENT_QUOTES) ?>')">
                    <i class="fas fa-user-check"></i> Reativar
                  </button>
                <?php endif; ?>
                
                <button class="btn-sm btn-warning" 
                        onclick="abrirModalRedefinirSenha(<?= $func['id'] ?>, '<?= htmlspecialchars($func['nome'], ENT_QUOTES) ?>')">
                  <i class="fas fa-key"></i> Redefinir Senha
                </button>
              </div>
            </div>
          <?php endwhile; ?>
        <?php else: ?>
          <div class="alert alert-info">
            Nenhum funcionário cadastrado.
          </div>
        <?php endif; ?>
      </div>
    </div>
  </main>

  <!-- Modal Adicionar Funcionário -->
  <div class="modal" id="addFuncionarioModal">
    <div class="modal-content">
      <div class="modal-header">
        <h3>Novo Funcionário</h3>
        <button class="close-modal">&times;</button>
      </div>
      <div class="modal-body">
        <form id="addFuncionarioForm" method="POST">
          <input type="hidden" name="adicionar_funcionario" value="1">
          
          <div class="form-group">
            <label for="nome">Nome Completo *</label>
            <input type="text" id="nome" name="nome" required>
          </div>
          
          <div class="form-group">
            <label for="email">Email *</label>
            <input type="email" id="email" name="email" required>
          </div>
          
          <div class="form-row">
            <div class="form-group">
              <label for="senha">Senha *</label>
              <input type="password" id="senha" name="senha" required minlength="6">
              <div class="password-strength">
                <div class="password-strength-bar" id="passwordStrengthBar"></div>
              </div>
              <small id="passwordHelp" class="text-muted">Mínimo 6 caracteres</small>
            </div>
            
            <div class="form-group">
              <label for="cargo">Cargo *</label>
              <select id="cargo" name="cargo" required>
                <option value="">-- Selecione --</option>
                <option value="gerente">Gerente</option>
                <option value="funcionario-plus">Funcionário Plus</option>
                <option value="funcionario">Funcionário</option>
              </select>
            </div>
          </div>
          
          <div class="form-row">
            <div class="form-group">
              <label for="celular">Celular</label>
              <input type="tel" id="celular" name="celular">
            </div>
            
            <div class="form-group">
              <label for="bairro">Bairro</label>
              <input type="text" id="bairro" name="bairro">
            </div>
          </div>
          
          <button type="submit" class="btn-submit">Cadastrar Funcionário</button>
        </form>
      </div>
    </div>
  </div>

  <!-- Modal Editar Funcionário -->
  <div class="modal" id="editFuncionarioModal">
    <div class="modal-content">
      <div class="modal-header">
        <h3>Editar Funcionário</h3>
        <button class="close-modal">&times;</button>
      </div>
      <div class="modal-body">
        <form id="editFuncionarioForm" method="POST">
          <input type="hidden" name="editar_funcionario" value="1">
          <input type="hidden" id="edit_funcionario_id" name="funcionario_id">
          
          <div class="form-group">
            <label for="edit_nome">Nome Completo *</label>
            <input type="text" id="edit_nome" name="nome" required>
          </div>
          
          <div class="form-group">
            <label for="edit_email">Email *</label>
            <input type="email" id="edit_email" name="email" required>
          </div>
          
          <div class="form-row">
            <div class="form-group">
              <label for="edit_cargo">Cargo *</label>
              <select id="edit_cargo" name="cargo" required>
                <option value="gerente">Gerente</option>
                <option value="funcionario-plus">Funcionário Plus</option>
                <option value="funcionario">Funcionário</option>
              </select>
            </div>
            
            <div class="form-group">
              <label for="edit_modo_plus">
                <input type="checkbox" id="edit_modo_plus" name="modo_plus" value="1">
                Modo Plus
              </label>
              <small class="text-muted">Acesso a funcionalidades adicionais</small>
            </div>
          </div>
          
          <div class="form-row">
            <div class="form-group">
              <label for="edit_celular">Celular</label>
              <input type="tel" id="edit_celular" name="celular">
            </div>
            
            <div class="form-group">
              <label for="edit_bairro">Bairro</label>
              <input type="text" id="edit_bairro" name="bairro">
            </div>
          </div>
          
          <button type="submit" class="btn-submit">Atualizar Funcionário</button>
        </form>
      </div>
    </div>
  </div>

  <!-- Modal Redefinir Senha -->
  <div class="modal" id="redefinirSenhaModal">
    <div class="modal-content">
      <div class="modal-header">
        <h3>Redefinir Senha</h3>
        <button class="close-modal">&times;</button>
      </div>
      <div class="modal-body">
        <form id="redefinirSenhaForm" method="POST">
          <input type="hidden" name="redefinir_senha" value="1">
          <input type="hidden" id="senha_funcionario_id" name="funcionario_id">
          
          <p id="senha-message">Redefinir senha para <strong id="funcionario-nome"></strong></p>
          
          <div class="form-group">
            <label for="nova_senha">Nova Senha *</label>
            <input type="password" id="nova_senha" name="nova_senha" required minlength="6">
            <div class="password-strength">
              <div class="password-strength-bar" id="novaPasswordStrengthBar"></div>
            </div>
            <small id="novaPasswordHelp" class="text-muted">Mínimo 6 caracteres</small>
          </div>
          
          <div class="form-group">
            <label for="confirmar_senha">Confirmar Senha *</label>
            <input type="password" id="confirmar_senha" name="confirmar_senha" required minlength="6">
          </div>
          
          <button type="submit" class="btn-submit">Redefinir Senha</button>
        </form>
      </div>
    </div>
  </div>

  <!-- Scripts -->
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <script>
  $(document).ready(function() {
    // Filtros
    $('.filtro-select').change(function() {
      const status = $('#filtro_status').val();
      const cargo = $('#filtro_cargo').val();
      
      $('.funcionario-card').each(function() {
        const cardStatus = $(this).data('status');
        const cardCargo = $(this).data('cargo');
        
        const statusMatch = (status === 'todos') || 
                          (status === 'ativos' && cardStatus === 'ativo') || 
                          (status === 'inativos' && cardStatus === 'inativo');
        
        const cargoMatch = (cargo === 'todos') || 
                         (cargo === 'gerente' && cardCargo === 'gerente') || 
                         (cargo === 'funcionario-plus' && cardCargo.includes('funcionario') && $(this).find('.funcionario-plus').length > 0) || 
                         (cargo === 'funcionario' && cardCargo === 'funcionario' && $(this).find('.funcionario-plus').length === 0);
        
        $(this).toggle(statusMatch && cargoMatch);
      });
    });
    
    // Modal adicionar funcionário
    $('#addFuncionarioBtn').click(function() {
      $('#addFuncionarioModal').fadeIn();
    });
    
    // Fechar modais
    $('.close-modal').click(function() {
      $(this).closest('.modal').fadeOut();
    });
    
    // Fechar modal ao clicar fora
    $(document).click(function(e) {
      if ($(e.target).hasClass('modal')) {
        $(e.target).fadeOut();
      }
    });
    
    // Validar força da senha
    $('#senha, #nova_senha').on('input', function() {
      const senha = $(this).val();
      const strengthBar = $(this).siblings('.password-strength').find('.password-strength-bar');
      let strength = 0;
      
      if (senha.length > 0) strength += 1;
      if (senha.length >= 6) strength += 1;
      if (senha.match(/[A-Z]/)) strength += 1;
      if (senha.match(/[0-9]/)) strength += 1;
      if (senha.match(/[^A-Za-z0-9]/)) strength += 1;
      
      const width = (strength / 5) * 100;
      strengthBar.css('width', width + '%');
      
      if (strength < 2) {
        strengthBar.css('background-color', '#f44336');
      } else if (strength < 4) {
        strengthBar.css('background-color', '#ffc107');
      } else {
        strengthBar.css('background-color', '#4CAF50');
      }
    });
    
    // Validar confirmação de senha
    $('#confirmar_senha').on('input', function() {
      if ($(this).val() !== $('#nova_senha').val()) {
        $(this).css('border-color', '#f44336');
      } else {
        $(this).css('border-color', '#4CAF50');
      }
    });
    
    // Validar formulário de redefinição de senha
    $('#redefinirSenhaForm').submit(function(e) {
      if ($('#nova_senha').val() !== $('#confirmar_senha').val()) {
        e.preventDefault();
        Swal.fire({
          title: 'Erro',
          text: 'As senhas não coincidem',
          icon: 'error'
        });
      }
    });
  });
  
  function abrirModalEditar(id, nome, email, cargo, celular, bairro, modoPlus) {
    $('#edit_funcionario_id').val(id);
    $('#edit_nome').val(nome);
    $('#edit_email').val(email);
    $('#edit_cargo').val(cargo);
    $('#edit_celular').val(celular);
    $('#edit_bairro').val(bairro);
    $('#edit_modo_plus').prop('checked', modoPlus);
    
    $('#editFuncionarioModal').fadeIn();
  }
  
  function abrirModalRedefinirSenha(id, nome) {
    $('#senha_funcionario_id').val(id);
    $('#funcionario-nome').text(nome);
    $('#redefinirSenhaModal').fadeIn();
  }
  
  function confirmarAcao(acao, id, nome) {
    Swal.fire({
      title: acao === 'desativar' ? 'Desativar Funcionário' : 'Reativar Funcionário',
      html: `Deseja ${acao === 'desativar' ? 'desativar' : 'reativar'} o funcionário <strong>${nome}</strong>?`,
      icon: 'question',
      showCancelButton: true,
      confirmButtonText: `Sim, ${acao === 'desativar' ? 'desativar' : 'reativar'}`,
      cancelButtonText: 'Cancelar'
    }).then((result) => {
      if (result.isConfirmed) {
        $.post('funcionarios.php', {
          alterar_status: 1,
          funcionario_id: id,
          acao: acao
        }, function() {
          window.location.reload();
        });
      }
    });
  }
  </script>
</body>
</html>