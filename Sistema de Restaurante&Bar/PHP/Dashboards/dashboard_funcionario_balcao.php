<?php
session_start();
require __DIR__ . '/../Conexao-e-Acesso-Seguranca/conexao.php';

// Função para obter informações do funcionário
function getFuncionario($mysqli, $uid) {
  $stmt = $mysqli->prepare("SELECT nome, tipo FROM usuarios WHERE id = ?");
  $stmt->bind_param('i', $uid);
  $stmt->execute();
  $result = $stmt->get_result()->fetch_assoc();
  $stmt->close();
  return $result;
}

// Função para buscar pedidos filtrados
function getPedidos($mysqli, $estado, $data) {
  $query = "SELECT p.*, m.nome AS nome_mesa, m.numero AS numero_mesa, 
           m.capacidade AS lugares, u.nome AS nome_cliente, 
           f.nome AS funcionario_atendente, fb.nome AS funcionario_balcao,
           (SELECT SUM(quantidade * preco_unitario) FROM pedido_itens WHERE pedido_id = p.id) AS total
        FROM pedidos p
        LEFT JOIN mesas m ON p.mesa_id = m.id
        LEFT JOIN usuarios u ON p.cliente_id = u.id
        LEFT JOIN usuarios f ON p.usuario_id = f.id
        LEFT JOIN usuarios fb ON p.funcionario_balcao_id = fb.id
        WHERE p.estado = ? AND DATE(p.data_pedido) = ?
        ORDER BY p.data_pedido DESC";
  $stmt = $mysqli->prepare($query);
  $stmt->bind_param('ss', $estado, $data);
  $stmt->execute();
  $result = $stmt->get_result();
  $stmt->close();
  return $result;
}

// Função para buscar estatísticas dos pedidos
function getStats($mysqli) {
  return $mysqli->query("
    SELECT estado, COUNT(*) as total 
    FROM pedidos 
    WHERE DATE(data_pedido) = CURDATE()
    GROUP BY estado
  ");
}

// Função para buscar mesas ocupadas
function getMesas($mysqli) {
  return $mysqli->query("
    SELECT m.*, p.id as pedido_id, p.ocupantes
    FROM mesas m
    LEFT JOIN pedidos p ON m.id = p.mesa_id AND p.estado IN ('confirmado', 'preparando')
    WHERE m.status != 'livre'
  ");
}

// Função para contar itens do pedido
function getTotalItens($mysqli, $pedido_id) {
  $stmt = $mysqli->prepare("SELECT COUNT(*) as total FROM pedido_itens WHERE pedido_id = ?");
  $stmt->bind_param('i', $pedido_id);
  $stmt->execute();
  $result = $stmt->get_result()->fetch_assoc();
  $stmt->close();
  return $result['total'];
}

// Variáveis de filtro
$uid = (int)$_SESSION['usuario_id'];
$estado = $_GET['estado'] ?? 'confirmado';
$data = $_GET['data'] ?? date('Y-m-d');

// Dados
$funcionario = getFuncionario($mysqli, $uid);
$resPedidos = getPedidos($mysqli, $estado, $data);
$resStats = getStats($mysqli);
$resMesas = getMesas($mysqli);

// Função para ícone de estado
function estadoIcon($estado) {
  switch ($estado) {
    case 'confirmado': return 'clock';
    case 'entregue': return 'check-circle';
    default: return 'utensils';
  }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard - <?= htmlspecialchars($funcionario['nome']) ?></title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link rel="stylesheet" href="../../CSS/balcao.css">
</head>
<body>
  <div class="dashboard-container">
  <!-- Sidebar -->
  <aside class="sidebar">
    <div class="sidebar-header">
    <div class="logo">
      <i class="fas fa-utensils"></i>
      <span>Restaurante</span>
    </div>
    <div class="user-info">
      <span><?= htmlspecialchars($funcionario['nome']?? '') ?></span>
      <small><?= ucfirst($funcionario['tipo'] ?? '') ?></small>
    </div>
    </div>
    <nav class="sidebar-nav">
    <a href="#" class="active"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
    <a href="../API/funcionarios/caixa_balcao1.php"><i class="fas fa-list"></i> Todos Pedidos</a>
    <a href="../API/funcionarios/caixa_balcao2.php"><i class="fas fa-list"></i> Alguns Pedidos</a>
    <a href="mesas.php"><i class="fas fa-chair"></i> Mesas</a>
    <a href="clientes.php"><i class="fas fa-users"></i> Clientes</a>
    <a href="relatorios.php"><i class="fas fa-chart-bar"></i> Relatórios</a>
    <?php if($funcionario['tipo'] === 'gerente' ): ?>
      <a href="funcionarios.php"><i class="fas fa-user-tie"></i> Funcionários</a>
      <a href="cardapio.php"><i class="fas fa-book-open"></i> Cardápio</a>
    <?php endif; ?>
    <a href="../logout.php" class="logout"><i class="fas fa-sign-out-alt"></i> Sair</a>
    </nav>
    <div class="sidebar-footer">
    <div class="status-indicator">
      <div class="status online"></div>
      <span>Online</span>
    </div>
    </div>
  </aside>
  <!-- Main Content -->
  <main class="main-content">
    <header class="main-header">
    <h1>Dashboard</h1>
    <div class="header-actions">
      <div class="date-selector">
      <input type="date" id="data-selecionada" value="<?= $data ?>">
      </div>
      <div class="notifications">
      <i class="fas fa-bell"></i>
      <span class="badge">3</span>
      </div>
    </div>
    </header>
    <!-- Cards de Estatísticas -->
    <section class="stats-cards">
    <?php while($stat = $resStats->fetch_assoc()): ?>
      <div class="stat-card <?= $stat['estado'] ?>">
      <h3><?= ucfirst($stat['estado']) ?></h3>
      <span><?= $stat['total'] ?></span>
      <i class="fas fa-<?= estadoIcon($stat['estado']) ?>"></i>
      </div>
    <?php endwhile; ?>
    </section>
    <!-- Filtros e Ações -->
    <section class="filters-actions">
    <div class="filters">
      <select id="filtro-estado">
      <?php
      $estados = [
        'confirmado' => 'Confirmados',
        'preparando' => 'Em Preparo',
        'pronto' => 'Prontos',
        'entregue' => 'Entregues'
      ];
      foreach ($estados as $key => $label): ?>
        <option value="<?= $key ?>" <?= $estado === $key ? 'selected' : '' ?>><?= $label ?></option>
      <?php endforeach; ?>
      </select>
      <button id="btn-atualizar" class="btn-primary">
      <i class="fas fa-sync-alt"></i> Atualizar
      </button>
    </div>
    <div class="actions">
      <button id="btn-novo-pedido" class="btn-success">
      <i class="fas fa-plus"></i> Novo Pedido
      </button>
    </div>
    </section>
    <!-- Mesas Ocupadas -->
    <section class="mesas-section">
    <h2><i class="fas fa-chair"></i> Mesas Ocupadas</h2>
    <div class="mesas-grid">
      <?php while($mesa = $resMesas->fetch_assoc()): ?>
      <div class="mesa-card <?= $mesa['pedido_id'] ? 'ocupada' : 'reservada' ?>">
        <h3><?= htmlspecialchars($mesa['nome']) ?></h3>
        <p>Nº <?= htmlspecialchars($mesa['numero']) ?></p>
        <div class="mesa-info">
        <span><i class="fas fa-users"></i> <?= $mesa['ocupantes'] ?: '--' ?>/<?= $mesa['capacidade'] ?></span>
        <?php if($mesa['pedido_id']): ?>
          <a href="pedido_detalhes.php?id=<?= $mesa['pedido_id'] ?>" class="btn-small">
          <i class="fas fa-eye"></i> Ver Pedido
          </a>
        <?php endif; ?>
        </div>
      </div>
      <?php endwhile; ?>
    </div>
    </section>
    <!-- Tabela de Pedidos -->
    <section class="pedidos-section">
    <h2><i class="fas fa-list"></i> Pedidos <?= ucfirst($estado) ?></h2>
    <div class="table-responsive">
      <table class="pedidos-table">
      <thead>
        <tr>
        <th>ID</th>
        <th>Mesa</th>
        <th>Cliente</th>
        <th>Itens</th>
        <th>Total</th>
        <th>Atendente</th>
        <th>Data</th>
        <th>Ações</th>
        </tr>
      </thead>
      <tbody>
        <?php while($pedido = $resPedidos->fetch_assoc()): ?>
        <tr>
          <td>#<?= $pedido['id'] ?></td>
          <td>
          <?php if($pedido['mesa_id']): ?>
            <span class="badge mesa"><?= htmlspecialchars($pedido['numero']) ?></span>
          <?php else: ?>
            <span class="badge delivery">Delivery</span>
          <?php endif; ?>
          </td>
          <td><?= $pedido['nome_cliente'] ? htmlspecialchars($pedido['nome_cliente']) : '--' ?></td>
          <td><?= getTotalItens($mysqli, $pedido['id']) ?></td>
          <td>R$ <?= number_format($pedido['total'], 2, ',', '.') ?></td>
          <td><?= htmlspecialchars($pedido['funcionario_atendente']) ?></td>
          <td><?= date('H:i', strtotime($pedido['data_pedido'])) ?></td>
          <td>
          <div class="action-buttons">
            <a href="pedido_detalhes.php?id=<?= $pedido['id'] ?>" class="btn-icon" title="Detalhes">
            <i class="fas fa-eye"></i>
            </a>
            <?php if($estado === 'confirmado' || $estado === 'preparando'): ?>
            <button class="btn-icon btn-marcar-pronto" data-id="<?= $pedido['id'] ?>" title="Marcar como Pronto">
              <i class="fas fa-check"></i>
            </button>
            <?php endif; ?>
            <?php if($estado === 'pronto'): ?>
            <button class="btn-icon btn-entregar" data-id="<?= $pedido['id'] ?>" title="Confirmar Entrega">
              <i class="fas fa-truck"></i>
            </button>
            <?php endif; ?>
          </div>
          </td>
        </tr>
        <?php endwhile; ?>
      </tbody>
      </table>
    </div>
    </section>
  </main>
  </div>
  <!-- Modal (hidden by default) -->
  <div id="modal-confirmacao" class="modal">
  <div class="modal-content">
    <span class="close-modal">&times;</span>
    <h3 id="modal-title">Confirmar Ação</h3>
    <p id="modal-message">Deseja realmente confirmar esta ação?</p>
    <div class="modal-actions">
    <button id="modal-cancel" class="btn-secondary">Cancelar</button>
    <button id="modal-confirm" class="btn-primary">Confirmar</button>
    </div>
  </div>
  </div>
  <!-- Scripts -->
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <script src="./funcionarios/balcao.js"></script>

  <script>
    $(document).ready(function() {
      // Inicializar eventos
      initDashboard();
    }); 

    // Função para inicializar o dashboard
    function initDashboard() {  
      // Atualizar pedidos ao mudar o estado
      $('#filtro-estado').change(function() {
        const estado = $(this).val();
        const data = $('#data-selecionada').val();
        window.location.href = `?estado=${estado}&data=${data}`;
      });

      // Atualizar pedidos ao clicar no botão
      $('#btn-atualizar').click(function() {
        const estado = $('#filtro-estado').val();
        const data = $('#data-selecionada').val();
        window.location.href = `?estado=${estado}&data=${data}`;
      });

      // Abrir modal de confirmação
      $('.btn-marcar-pronto, .btn-entregar').click(function() {
        const pedidoId = $(this).data('id');
        openModal(pedidoId, $(this).hasClass('btn-marcar-pronto') ? 'pronto' : 'entregar');
      });
    // Função para abrir o modal de confirmação
    function openModal(pedidoId, action) {  
      $('#modal-confirm').data('pedido-id', pedidoId);
      $('#modal-confirm').data('action', action);
      $('#modal-message').text(`Deseja realmente marcar o pedido #${pedidoId} como ${action === 'pronto' ? 'pronto' : 'entregue'}?`);
      $('#modal-confirmacao').show();
    } 
    // Fechar modal ao clicar no "X"
    $('.close-modal').click(function() {
      $('#modal-confirmacao').hide();
    }); 
    // Fechar modal ao clicar no botão "Cancelar"
    $('#modal-cancel').click(function() {
      $('#modal-confirmacao').hide();
    }); 

    // Confirmar ação ao clicar no botão "Confirmar"
    $('#modal-confirm').click(function() {  
      const pedidoId = $(this).data('pedido-id');
      const action = $(this).data('action');
      $.ajax({
        url: `./funcionarios/confirmar_pedido.php`,
        method: 'POST',
        data: { id: pedidoId, action: action },
        success: function(response) {
          if (response.success) {
            alert(`Pedido #${pedidoId} ${action === 'pronto' ? 'marcado como pronto' : 'entregue'} com sucesso!`);
            window.location.reload();
          } else {
            alert(`Erro ao confirmar o pedido: ${response.message}`);
          }
        },
        error: function() {
          alert('Erro ao processar a solicitação. Tente novamente.');
        }
      });
      $('#modal-confirmacao').hide();
    });   

  // Fechar modal ao clicar fora dele
  $(window).click(function(event) { 
    if ($(event.target).is('#modal-confirmacao')) {
      $('#modal-confirmacao').hide();
    }
  });

  // Fechar modal ao pressionar a tecla ESC
  $(document).keydown(function(event) { 
    if (event.key === "Escape") {
      $('#modal-confirmacao').hide();
    }
  });
  } 

  

  </script> 


</body>
</html>