<?php
session_start();
include '../../Conexao-e-Acesso-Seguranca/conexao.php';
require '../../Conexao-e-Acesso-Seguranca/acesso.php';
require '../../Conexao-e-Acesso-Seguranca/funcoes_logs.php';

verificar_acesso(['gerente', 'funcionario-plus']);

// Dados do usuário logado
$uid = (int)$_SESSION['usuario_id'];
$user = $mysqli->query("SELECT id, nome, cargo, foto_perfil FROM usuarios WHERE id=$uid")->fetch_assoc();

// Processamento de formulários
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['adicionar_reserva'])) {
        $nome_cliente = $mysqli->real_escape_string($_POST['nome_cliente']);
        $telefone = $mysqli->real_escape_string($_POST['telefone']);
        $data_reserva = $mysqli->real_escape_string($_POST['data_reserva']);
        $hora_reserva = $mysqli->real_escape_string($_POST['hora_reserva']);
        $num_pessoas = (int)$_POST['num_pessoas'];
        $mesa_id = (int)$_POST['mesa_id'];
        $observacoes = $mysqli->real_escape_string($_POST['observacoes']);
        
        $query = "INSERT INTO reservas (nome_cliente, telefone, data_reserva, hora_reserva, num_pessoas, mesa_id, observacoes, usuario_id)
                  VALUES ('$nome_cliente', '$telefone', '$data_reserva', '$hora_reserva', $num_pessoas, $mesa_id, '$observacoes', $uid)";
        
        if ($mysqli->query($query)) {
            registrarLog($mysqli, $uid, "Adicionou reserva para $nome_cliente");
            $_SESSION['sucesso'] = "Reserva adicionada com sucesso!";
        } else {
            $_SESSION['erro'] = "Erro ao adicionar reserva: " . $mysqli->error;
        }
        header("Location: reservas.php");
        exit;
    }
    
    if (isset($_POST['editar_reserva'])) {
        $reserva_id = (int)$_POST['reserva_id'];
        $nome_cliente = $mysqli->real_escape_string($_POST['nome_cliente']);
        $telefone = $mysqli->real_escape_string($_POST['telefone']);
        $data_reserva = $mysqli->real_escape_string($_POST['data_reserva']);
        $hora_reserva = $mysqli->real_escape_string($_POST['hora_reserva']);
        $num_pessoas = (int)$_POST['num_pessoas'];
        $mesa_id = (int)$_POST['mesa_id'];
        $observacoes = $mysqli->real_escape_string($_POST['observacoes']);
        $status = $mysqli->real_escape_string($_POST['status']);
        
        $query = "UPDATE reservas SET 
                  nome_cliente = '$nome_cliente',
                  telefone = '$telefone',
                  data_reserva = '$data_reserva',
                  hora_reserva = '$hora_reserva',
                  num_pessoas = $num_pessoas,
                  mesa_id = $mesa_id,
                  observacoes = '$observacoes',
                  status = '$status'
                  WHERE id = $reserva_id";
        
        if ($mysqli->query($query)) {
            registrarLog($mysqli, $uid, "Editou reserva ID $reserva_id");
            $_SESSION['sucesso'] = "Reserva atualizada com sucesso!";
        } else {
            $_SESSION['erro'] = "Erro ao atualizar reserva: " . $mysqli->error;
        }
        header("Location: reservas.php");
        exit;
    }
    
    if (isset($_POST['cancelar_reserva'])) {
        $reserva_id = (int)$_POST['reserva_id'];
        $motivo = $mysqli->real_escape_string($_POST['motivo']);
        
        $query = "UPDATE reservas SET status = 'cancelada', observacoes = CONCAT(observacoes, '\nCancelamento: ', '$motivo') 
                  WHERE id = $reserva_id";
        
        if ($mysqli->query($query)) {
            registrarLog($mysqli, $uid, "Cancelou reserva ID $reserva_id");
            $_SESSION['sucesso'] = "Reserva cancelada com sucesso!";
        } else {
            $_SESSION['erro'] = "Erro ao cancelar reserva: " . $mysqli->error;
        }
        header("Location: reservas.php");
        exit;
    }
}

// Obter parâmetros de filtro
$filtro_data = $_GET['data'] ?? date('Y-m-d');
$filtro_status = $_GET['status'] ?? 'todas';

// Consulta base para reservas
$query = "SELECT r.*, m.numero as mesa_numero, u.nome as responsavel 
          FROM reservas r
          LEFT JOIN mesas m ON r.mesa_id = m.id
          LEFT JOIN usuarios u ON r.usuario_id = u.id
          WHERE DATE(r.data_reserva) = '$filtro_data'";

if ($filtro_status !== 'todas') {
    $query .= " AND r.status = '$filtro_status'";
}

$query .= " ORDER BY r.hora_reserva ASC";
$reservas = $mysqli->query($query);

// Consulta para mesas disponíveis
$mesas_disponiveis = $mysqli->query("SELECT id, numero, capacidade FROM mesas WHERE ativa = 1 ORDER BY numero");

// Consulta para estatísticas
$reservas_hoje = $mysqli->query("
    SELECT status, COUNT(*) as total 
    FROM reservas 
    WHERE DATE(data_reserva) = CURDATE()
    GROUP BY status
")->fetch_all(MYSQLI_ASSOC);

// Calcular totais
$totais = [
    'confirmadas' => 0,
    'pendentes' => 0,
    'canceladas' => 0,
    'concluidas' => 0
];

foreach ($reservas_hoje as $item) {
    $totais[$item['status']] = $item['total'];
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Gestão de Reservas - Restaurante & Bar</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
  <link rel="stylesheet" href="./../../css/admin3.css">
  <style>
    /* Estilos específicos para a página de reservas */
    .reservas-container {
      display: grid;
      grid-template-columns: 300px 1fr;
      gap: 20px;
    }
    
    .reservas-stats {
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
    
    .stat-confirmada { background-color: #4CAF50; }
    .stat-pendente { background-color: #FFC107; }
    .stat-cancelada { background-color: #F44336; }
    .stat-concluida { background-color: #2196F3; }
    
    .stat-info h3 {
      margin: 0;
      font-size: 1.2rem;
    }
    
    .stat-info p {
      margin: 0;
      color: #666;
      font-size: 0.9rem;
    }
    
    .reserva-card {
      background: white;
      border-radius: 8px;
      padding: 15px;
      margin-bottom: 15px;
      box-shadow: 0 2px 5px rgba(0,0,0,0.1);
      border-left: 4px solid #4CAF50;
    }
    
    .reserva-card.pendente { border-left-color: #FFC107; }
    .reserva-card.cancelada { border-left-color: #F44336; }
    .reserva-card.concluida { border-left-color: #2196F3; }
    
    .reserva-header {
      display: flex;
      justify-content: space-between;
      margin-bottom: 10px;
    }
    
    .reserva-cliente {
      font-weight: bold;
      font-size: 1.1rem;
    }
    
    .reserva-horario {
      color: #333;
      font-weight: 500;
    }
    
    .reserva-detalhes {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
      gap: 10px;
      margin-bottom: 10px;
    }
    
    .reserva-mesa {
      background: #f5f5f5;
      padding: 5px 10px;
      border-radius: 4px;
      font-size: 0.9rem;
    }
    
    .reserva-pessoas {
      background: #e3f2fd;
      padding: 5px 10px;
      border-radius: 4px;
      font-size: 0.9rem;
    }
    
    .reserva-telefone {
      color: #666;
      font-size: 0.9rem;
    }
    
    .reserva-acoes {
      display: flex;
      gap: 10px;
      margin-top: 10px;
    }
    
    .btn-sm {
      padding: 5px 10px;
      font-size: 0.8rem;
    }
    
    .filtros {
      display: flex;
      gap: 10px;
      margin-bottom: 20px;
    }
    
    .calendar-container {
      margin-top: 20px;
    }
    
    .fc-event {
      cursor: pointer;
    }
    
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
        <li><a href="funcionarios.php"><i class="fas fa-users"></i> Funcionários</a></li>
        <li><a href="mural.php"><i class="fas fa-comment-alt"></i> Mural</a></li>
        <li class="menu-section">Restaurante</li>
        <li><a href="cardapio.php"><i class="fas fa-utensils"></i> Cardápio</a></li>
        <li><a href="mesas.php"><i class="fas fa-chair"></i> Mesas</a></li>
        <li><a href="pedidos.php"><i class="fas fa-receipt"></i> Pedidos</a></li>
        <li class="active"><a href="reservas.php"><i class="fas fa-calendar-check"></i> Reservas</a></li>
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
      <h1>Gestão de Reservas</h1>
      <div class="header-actions">
        <button class="btn-primary" id="addReservaBtn">
          <i class="fas fa-plus"></i> Nova Reserva
        </button>
      </div>
    </header>

    <!-- Filtros -->
    <div class="filtros">
      <div class="form-group">
        <label for="data">Data</label>
        <input type="date" id="data" name="data" value="<?= htmlspecialchars($filtro_data) ?>" 
               onchange="window.location.href='reservas.php?data='+this.value+'&status=<?= $filtro_status ?>'">
      </div>
      
      <div class="form-group">
        <label for="status">Status</label>
        <select id="status" name="status" onchange="window.location.href='reservas.php?data=<?= $filtro_data ?>&status='+this.value">
          <option value="todas" <?= $filtro_status === 'todas' ? 'selected' : '' ?>>Todas</option>
          <option value="confirmada" <?= $filtro_status === 'confirmada' ? 'selected' : '' ?>>Confirmadas</option>
          <option value="pendente" <?= $filtro_status === 'pendente' ? 'selected' : '' ?>>Pendentes</option>
          <option value="cancelada" <?= $filtro_status === 'cancelada' ? 'selected' : '' ?>>Canceladas</option>
          <option value="concluida" <?= $filtro_status === 'concluida' ? 'selected' : '' ?>>Concluídas</option>
        </select>
      </div>
    </div>

    <div class="reservas-container">
      <!-- Estatísticas -->
      <div class="reservas-stats">
        <h3>Reservas Hoje</h3>
        
        <div class="stat-card">
          <div class="stat-icon stat-confirmada">
            <i class="fas fa-check"></i>
          </div>
          <div class="stat-info">
            <h3><?= $totais['confirmadas'] ?></h3>
            <p>Confirmadas</p>
          </div>
        </div>
        
        <div class="stat-card">
          <div class="stat-icon stat-pendente">
            <i class="fas fa-clock"></i>
          </div>
          <div class="stat-info">
            <h3><?= $totais['pendentes'] ?></h3>
            <p>Pendentes</p>
          </div>
        </div>
        
        <div class="stat-card">
          <div class="stat-icon stat-cancelada">
            <i class="fas fa-times"></i>
          </div>
          <div class="stat-info">
            <h3><?= $totais['canceladas'] ?></h3>
            <p>Canceladas</p>
          </div>
        </div>
        
        <div class="stat-card">
          <div class="stat-icon stat-concluida">
            <i class="fas fa-calendar-check"></i>
          </div>
          <div class="stat-info">
            <h3><?= $totais['concluidas'] ?></h3>
            <p>Concluídas</p>
          </div>
        </div>
        
        <div class="calendar-container">
          <h3>Calendário</h3>
          <div id="calendar"></div>
        </div>
      </div>
      
      <!-- Lista de Reservas -->
      <div class="reservas-lista">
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
        
        <h2>Reservas para <?= date('d/m/Y', strtotime($filtro_data)) ?></h2>
        
        <?php if ($reservas && $reservas->num_rows > 0): ?>
          <?php while ($reserva = $reservas->fetch_assoc()): ?>
            <div class="reserva-card <?= $reserva['status'] ?>">
              <div class="reserva-header">
                <div class="reserva-cliente"><?= htmlspecialchars($reserva['nome_cliente']) ?></div>
                <div class="reserva-horario">
                  <?= date('H:i', strtotime($reserva['hora_reserva'])) ?>
                  <span class="badge"><?= ucfirst($reserva['status']) ?></span>
                </div>
              </div>
              
              <div class="reserva-detalhes">
                <div class="reserva-mesa">
                  <i class="fas fa-chair"></i> Mesa <?= htmlspecialchars($reserva['mesa_numero'] ?? '--') ?>
                </div>
                <div class="reserva-pessoas">
                  <i class="fas fa-users"></i> <?= $reserva['num_pessoas'] ?> pessoas
                </div>
                <div class="reserva-telefone">
                  <i class="fas fa-phone"></i> <?= htmlspecialchars($reserva['telefone']) ?>
                </div>
              </div>
              
              <?php if (!empty($reserva['observacoes'])): ?>
                <div class="reserva-observacoes">
                  <p><small><?= nl2br(htmlspecialchars($reserva['observacoes'])) ?></small></p>
                </div>
              <?php endif; ?>
              
              <div class="reserva-acoes">
                <button class="btn-sm btn-edit" 
                        onclick="abrirModalEditar(
                          <?= $reserva['id'] ?>, 
                          '<?= htmlspecialchars($reserva['nome_cliente'], ENT_QUOTES) ?>',
                          '<?= htmlspecialchars($reserva['telefone'], ENT_QUOTES) ?>',
                          '<?= $reserva['data_reserva'] ?>',
                          '<?= $reserva['hora_reserva'] ?>',
                          <?= $reserva['num_pessoas'] ?>,
                          <?= $reserva['mesa_id'] ?>,
                          '<?= htmlspecialchars($reserva['observacoes'], ENT_QUOTES) ?>',
                          '<?= $reserva['status'] ?>'
                        )">
                  <i class="fas fa-edit"></i> Editar
                </button>
                
                <?php if ($reserva['status'] !== 'cancelada'): ?>
                  <button class="btn-sm btn-danger" 
                          onclick="abrirModalCancelar(<?= $reserva['id'] ?>, '<?= htmlspecialchars($reserva['nome_cliente'], ENT_QUOTES) ?>')">
                    <i class="fas fa-times"></i> Cancelar
                  </button>
                <?php endif; ?>
                
                <?php if ($reserva['status'] === 'pendente'): ?>
                  <button class="btn-sm btn-success" 
                          onclick="confirmarReserva(<?= $reserva['id'] ?>)">
                    <i class="fas fa-check"></i> Confirmar
                  </button>
                <?php endif; ?>
                
                <?php if ($reserva['status'] === 'confirmada' && date('Y-m-d') === $reserva['data_reserva']): ?>
                  <button class="btn-sm btn-info" 
                          onclick="marcarConcluida(<?= $reserva['id'] ?>)">
                    <i class="fas fa-calendar-check"></i> Concluir
                  </button>
                <?php endif; ?>
              </div>
            </div>
          <?php endwhile; ?>
        <?php else: ?>
          <div class="alert alert-info">
            Nenhuma reserva encontrada para esta data/filtro.
          </div>
        <?php endif; ?>
      </div>
    </div>
  </main>

  <!-- Modal Adicionar Reserva -->
  <div class="modal" id="addReservaModal">
    <div class="modal-content">
      <div class="modal-header">
        <h3>Nova Reserva</h3>
        <button class="close-modal">&times;</button>
      </div>
      <div class="modal-body">
        <form id="addReservaForm" method="POST">
          <input type="hidden" name="adicionar_reserva" value="1">
          
          <div class="form-group">
            <label for="nome_cliente">Nome do Cliente *</label>
            <input type="text" id="nome_cliente" name="nome_cliente" required>
          </div>
          
          <div class="form-group">
            <label for="telefone">Telefone *</label>
            <input type="tel" id="telefone" name="telefone" required>
          </div>
          
          <div class="form-row">
            <div class="form-group">
              <label for="data_reserva">Data *</label>
              <input type="date" id="data_reserva" name="data_reserva" required>
            </div>
            
            <div class="form-group">
              <label for="hora_reserva">Hora *</label>
              <input type="time" id="hora_reserva" name="hora_reserva" required>
            </div>
          </div>
          
          <div class="form-row">
            <div class="form-group">
              <label for="num_pessoas">Nº de Pessoas *</label>
              <input type="number" id="num_pessoas" name="num_pessoas" min="1" required>
            </div>
            
            <div class="form-group">
              <label for="mesa_id">Mesa</label>
              <select id="mesa_id" name="mesa_id">
                <option value="">-- Selecionar --</option>
                <?php while ($mesa = $mesas_disponiveis->fetch_assoc()): ?>
                  <option value="<?= $mesa['id'] ?>">
                    Mesa <?= $mesa['numero'] ?> (Capacidade: <?= $mesa['capacidade'] ?>)
                  </option>
                <?php endwhile; ?>
              </select>
            </div>
          </div>
          
          <div class="form-group">
            <label for="observacoes">Observações</label>
            <textarea id="observacoes" name="observacoes" rows="3"></textarea>
          </div>
          
          <button type="submit" class="btn-submit">Salvar Reserva</button>
        </form>
      </div>
    </div>
  </div>

  <!-- Modal Editar Reserva -->
  <div class="modal" id="editReservaModal">
    <div class="modal-content">
      <div class="modal-header">
        <h3>Editar Reserva</h3>
        <button class="close-modal">&times;</button>
      </div>
      <div class="modal-body">
        <form id="editReservaForm" method="POST">
          <input type="hidden" name="editar_reserva" value="1">
          <input type="hidden" id="edit_reserva_id" name="reserva_id">
          
          <div class="form-group">
            <label for="edit_nome_cliente">Nome do Cliente *</label>
            <input type="text" id="edit_nome_cliente" name="nome_cliente" required>
          </div>
          
          <div class="form-group">
            <label for="edit_telefone">Telefone *</label>
            <input type="tel" id="edit_telefone" name="telefone" required>
          </div>
          
          <div class="form-row">
            <div class="form-group">
              <label for="edit_data_reserva">Data *</label>
              <input type="date" id="edit_data_reserva" name="data_reserva" required>
            </div>
            
            <div class="form-group">
              <label for="edit_hora_reserva">Hora *</label>
              <input type="time" id="edit_hora_reserva" name="hora_reserva" required>
            </div>
          </div>
          
          <div class="form-row">
            <div class="form-group">
              <label for="edit_num_pessoas">Nº de Pessoas *</label>
              <input type="number" id="edit_num_pessoas" name="num_pessoas" min="1" required>
            </div>
            
            <div class="form-group">
              <label for="edit_mesa_id">Mesa</label>
              <select id="edit_mesa_id" name="mesa_id">
                <option value="">-- Selecionar --</option>
                <?php 
                // Reset pointer para reutilizar a query
                $mesas_disponiveis->data_seek(0);
                while ($mesa = $mesas_disponiveis->fetch_assoc()): ?>
                  <option value="<?= $mesa['id'] ?>">
                    Mesa <?= $mesa['numero'] ?> (Capacidade: <?= $mesa['capacidade'] ?>)
                  </option>
                <?php endwhile; ?>
              </select>
            </div>
          </div>
          
          <div class="form-group">
            <label for="edit_observacoes">Observações</label>
            <textarea id="edit_observacoes" name="observacoes" rows="3"></textarea>
          </div>
          
          <div class="form-group">
            <label for="edit_status">Status</label>
            <select id="edit_status" name="status">
              <option value="pendente">Pendente</option>
              <option value="confirmada">Confirmada</option>
              <option value="cancelada">Cancelada</option>
              <option value="concluida">Concluída</option>
            </select>
          </div>
          
          <button type="submit" class="btn-submit">Atualizar Reserva</button>
        </form>
      </div>
    </div>
  </div>

  <!-- Modal Cancelar Reserva -->
  <div class="modal" id="cancelReservaModal">
    <div class="modal-content">
      <div class="modal-header">
        <h3>Cancelar Reserva</h3>
        <button class="close-modal">&times;</button>
      </div>
      <div class="modal-body">
        <form id="cancelReservaForm" method="POST">
          <input type="hidden" name="cancelar_reserva" value="1">
          <input type="hidden" id="cancel_reserva_id" name="reserva_id">
          
          <p id="cancel-message">Tem certeza que deseja cancelar a reserva de <strong id="cliente-nome"></strong>?</p>
          
          <div class="form-group">
            <label for="motivo">Motivo do Cancelamento</label>
            <textarea id="motivo" name="motivo" rows="3" required></textarea>
          </div>
          
          <button type="submit" class="btn-danger">Confirmar Cancelamento</button>
          <button type="button" class="btn-secondary close-modal">Voltar</button>
        </form>
      </div>
    </div>
  </div>

  <!-- Scripts -->
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
  <script src="https://cdn.jsdelivr.net/npm/flatpickr/dist/l10n/pt.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <script>
  $(document).ready(function() {
    // Inicializar datepickers
    flatpickr("#data_reserva", {
      dateFormat: "Y-m-d",
      minDate: "today",
      locale: "pt"
    });
    
    flatpickr("#hora_reserva", {
      enableTime: true,
      noCalendar: true,
      dateFormat: "H:i",
      time_24hr: true
    });
    
    flatpickr("#edit_data_reserva", {
      dateFormat: "Y-m-d",
      minDate: "today",
      locale: "pt"
    });
    
    flatpickr("#edit_hora_reserva", {
      enableTime: true,
      noCalendar: true,
      dateFormat: "H:i",
      time_24hr: true
    });
    
    // Modal adicionar reserva
    $('#addReservaBtn').click(function() {
      $('#addReservaModal').fadeIn();
      // Definir data atual como padrão
      $('#data_reserva').val('<?= date('Y-m-d') ?>');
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
  });
  
  function abrirModalEditar(id, nome, telefone, data, hora, pessoas, mesa, observacoes, status) {
    $('#edit_reserva_id').val(id);
    $('#edit_nome_cliente').val(nome);
    $('#edit_telefone').val(telefone);
    $('#edit_data_reserva').val(data);
    $('#edit_hora_reserva').val(hora);
    $('#edit_num_pessoas').val(pessoas);
    $('#edit_mesa_id').val(mesa);
    $('#edit_observacoes').val(observacoes);
    $('#edit_status').val(status);
    
    $('#editReservaModal').fadeIn();
  }
  
  function abrirModalCancelar(id, nome) {
    $('#cancel_reserva_id').val(id);
    $('#cliente-nome').text(nome);
    $('#cancelReservaModal').fadeIn();
  }
  
  function confirmarReserva(id) {
    Swal.fire({
      title: 'Confirmar Reserva',
      text: 'Deseja confirmar esta reserva?',
      icon: 'question',
      showCancelButton: true,
      confirmButtonText: 'Sim, confirmar',
      cancelButtonText: 'Cancelar'
    }).then((result) => {
      if (result.isConfirmed) {
        $.post('reservas.php', {
          editar_reserva: 1,
          reserva_id: id,
          status: 'confirmada'
        }, function() {
          window.location.reload();
        });
      }
    });
  }
  
  function marcarConcluida(id) {
    Swal.fire({
      title: 'Concluir Reserva',
      text: 'Deseja marcar esta reserva como concluída?',
      icon: 'question',
      showCancelButton: true,
      confirmButtonText: 'Sim, concluir',
      cancelButtonText: 'Cancelar'
    }).then((result) => {
      if (result.isConfirmed) {
        $.post('reservas.php', {
          editar_reserva: 1,
          reserva_id: id,
          status: 'concluida'
        }, function() {
          window.location.reload();
        });
      }
    });
  }
  
  // Verificar conflitos de reserva para a mesma mesa/horário
  $('#addReservaForm, #editReservaForm').on('submit', function(e) {
    const form = $(this);
    const mesaId = form.find('[name="mesa_id"]').val();
    const data = form.find('[name="data_reserva"]').val();
    const hora = form.find('[name="hora_reserva"]').val();
    const reservaId = form.find('[name="reserva_id"]').val() || 0;
    
    if (mesaId) {
      e.preventDefault();
      
      $.post('verificar_reserva.php', {
        mesa_id: mesaId,
        data_reserva: data,
        hora_reserva: hora,
        reserva_id: reservaId
      }, function(response) {
        if (response.disponivel) {
          form.off('submit').submit();
        } else {
          Swal.fire({
            title: 'Conflito de Reserva',
            html: `A mesa ${response.mesa_numero} já está reservada para este horário por ${response.nome_cliente}.<br><br>
                  Deseja continuar mesmo assim?`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Sim, reservar',
            cancelButtonText: 'Cancelar'
          }).then((result) => {
            if (result.isConfirmed) {
              form.off('submit').submit();
            }
          });
        }
      }, 'json');
    }
  });
  </script>
</body>
</html>