<?php
session_start();
include '../../Conexao-e-Acesso-Seguranca/conexao.php';
require '../../Conexao-e-Acesso-Seguranca/acesso.php';
require '../../Conexao-e-Acesso-Seguranca/funcoes_logs.php';
require '../../../../funcoes_restaurantes.php';

verificar_acesso(['gerente','funcionario-plus']);

// Dados do usuário logado
$uid = (int)$_SESSION['usuario_id'];
$user = $mysqli->query("SELECT id, nome, cargo, email, celular, bairro, foto_perfil FROM usuarios WHERE id=$uid")->fetch_assoc();

// Filtro de status
$status = isset($_GET['status']) ? $_GET['status'] : 'todos';

// Processamento de formulários
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['atualizar_status'])) {
        $pedido_id = (int)$_POST['pedido_id'];
        $novo_status = $mysqli->real_escape_string($_POST['novo_status']);
        
        $stmt = $mysqli->prepare("UPDATE pedidos SET status = ? WHERE id = ?");
        $stmt->bind_param("si", $novo_status, $pedido_id);
        
        if ($stmt->execute()) {
            registrarLog($mysqli, $uid, "Atualizou status do pedido #$pedido_id para $novo_status");
            $_SESSION['mensagem'] = ['tipo' => 'success', 'texto' => 'Status do pedido atualizado com sucesso!'];
        } else {
            $_SESSION['mensagem'] = ['tipo' => 'danger', 'texto' => 'Erro ao atualizar status do pedido.'];
        }
        
        $stmt->close();
        header("Location: pedidos.php?status=$status");
        exit();
    }
}

// Obter pedidos com base no filtro
if ($status === 'todos') {
    $pedidos = $mysqli->query("
        SELECT p.*, c.nome as produto_nome, c.categoria 
        FROM pedidos p
        JOIN cardapio_dia c ON p.produto_id = c.id
        ORDER BY p.data_pedido DESC
    ");
} else {
    $status = $mysqli->real_escape_string($status);
    $pedidos = $mysqli->query("
        SELECT p.*, c.nome as produto_nome, c.categoria 
        FROM pedidos p
        JOIN cardapio_dia c ON p.produto_id = c.id
        WHERE p.status = '$status'
        ORDER BY p.data_pedido DESC
    ");
}

// Contagem de pedidos por status para os filtros
$contagem_pedidos = [
    'todos' => $mysqli->query("SELECT COUNT(*) as total FROM pedidos")->fetch_assoc()['total'],
    'pendente' => $mysqli->query("SELECT COUNT(*) as total FROM pedidos WHERE status = 'pendente'")->fetch_assoc()['total'],
    'preparando' => $mysqli->query("SELECT COUNT(*) as total FROM pedidos WHERE status = 'preparando'")->fetch_assoc()['total'],
    'pronto' => $mysqli->query("SELECT COUNT(*) as total FROM pedidos WHERE status = 'pronto'")->fetch_assoc()['total'],
    'entregue' => $mysqli->query("SELECT COUNT(*) as total FROM pedidos WHERE status = 'entregue'")->fetch_assoc()['total'],
    'cancelado' => $mysqli->query("SELECT COUNT(*) as total FROM pedidos WHERE status = 'cancelado'")->fetch_assoc()['total']
];
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Gerenciar Pedidos - Restaurante & Bar</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link rel="stylesheet" href="./../../css/admin3.css">
  <style>
    .pedidos-container {
      background: white;
      border-radius: 10px;
      box-shadow: 0 2px 10px rgba(0,0,0,0.1);
      padding: 20px;
      margin-top: 20px;
    }
    
    .filtros-pedidos {
      display: flex;
      gap: 10px;
      margin-bottom: 20px;
      flex-wrap: wrap;
    }
    
    .filtro-btn {
      padding: 8px 15px;
      border-radius: 20px;
      background: #f0f0f0;
      border: none;
      cursor: pointer;
      transition: all 0.3s;
      font-size: 0.9rem;
    }
    
    .filtro-btn:hover {
      background: #e0e0e0;
    }
    
    .filtro-btn.active {
      background: #4CAF50;
      color: white;
    }
    
    .filtro-btn .badge {
      background: rgba(255,255,255,0.2);
      padding: 2px 6px;
      border-radius: 10px;
      margin-left: 5px;
      font-size: 0.8rem;
    }
    
    .pedido-card {
      border: 1px solid #eee;
      border-radius: 8px;
      padding: 15px;
      margin-bottom: 15px;
      transition: all 0.3s;
    }
    
    .pedido-card:hover {
      box-shadow: 0 5px 15px rgba(0,0,0,0.1);
    }
    
    .pedido-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 10px;
      padding-bottom: 10px;
      border-bottom: 1px dashed #eee;
    }
    
    .pedido-id {
      font-weight: bold;
      color: #333;
    }
    
    .pedido-data {
      color: #666;
      font-size: 0.9rem;
    }
    
    .pedido-status {
      padding: 5px 10px;
      border-radius: 20px;
      font-size: 0.8rem;
      font-weight: bold;
    }
    
    .status-pendente {
      background: #FFF3CD;
      color: #856404;
    }
    
    .status-preparando {
      background: #CCE5FF;
      color: #004085;
    }
    
    .status-pronto {
      background: #D4EDDA;
      color: #155724;
    }
    
    .status-entregue {
      background: #E2E3E5;
      color: #383D41;
    }
    
    .status-cancelado {
      background: #F8D7DA;
      color: #721C24;
    }
    
    .pedido-body {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 15px;
    }
    
    .pedido-info {
      margin-bottom: 10px;
    }
    
    .pedido-info-label {
      font-weight: bold;
      color: #666;
      font-size: 0.9rem;
    }
    
    .pedido-info-value {
      color: #333;
    }
    
    .pedido-produtos {
      margin-top: 10px;
    }
    
    .produto-item {
      display: flex;
      justify-content: space-between;
      padding: 8px 0;
      border-bottom: 1px solid #f5f5f5;
    }
    
    .produto-nome {
      font-weight: 500;
    }
    
    .produto-preco {
      color: #4CAF50;
      font-weight: bold;
    }
    
    .pedido-total {
      text-align: right;
      margin-top: 10px;
      font-weight: bold;
      font-size: 1.1rem;
    }
    
    .pedido-actions {
      display: flex;
      gap: 10px;
      margin-top: 15px;
      justify-content: flex-end;
    }
    
    .action-btn {
      padding: 8px 15px;
      border-radius: 4px;
      border: none;
      cursor: pointer;
      font-size: 0.9rem;
      transition: all 0.3s;
    }
    
    .action-btn i {
      margin-right: 5px;
    }
    
    .action-btn-primary {
      background: #4CAF50;
      color: white;
    }
    
    .action-btn-primary:hover {
      background: #3e8e41;
    }
    
    .action-btn-secondary {
      background: #f0f0f0;
      color: #333;
    }
    
    .action-btn-secondary:hover {
      background: #e0e0e0;
    }
    
    .action-btn-danger {
      background: #dc3545;
      color: white;
    }
    
    .action-btn-danger:hover {
      background: #c82333;
    }
    
    .modal-form-group {
      margin-bottom: 15px;
    }
    
    .modal-form-group label {
      display: block;
      margin-bottom: 5px;
      font-weight: bold;
    }
    
    .modal-form-group select {
      width: 100%;
      padding: 8px;
      border-radius: 4px;
      border: 1px solid #ddd;
    }
    
    .no-pedidos {
      text-align: center;
      padding: 40px;
      color: #666;
    }
    
    .no-pedidos i {
      font-size: 3rem;
      margin-bottom: 15px;
      color: #ddd;
    }
    
    @media (max-width: 768px) {
      .pedido-body {
        grid-template-columns: 1fr;
      }
      
      .pedido-actions {
        justify-content: flex-start;
      }
    }
  </style>
</head>
<body class="dashboard-gerente">

  <!-- Sidebar (mantido igual) -->
  <!-- ... -->

  <!-- Conteúdo Principal -->
  <main class="main-content">
    <header class="main-header">
      <h1>Gerenciar Pedidos</h1>
      <div class="header-actions">
        <div class="notifications">
          <i class="fas fa-bell"></i>
          <span class="badge"><?= $contagem_pedidos['pendente'] ?></span>
        </div>
        <div class="search-box">
          <input type="text" placeholder="Pesquisar pedido...">
          <i class="fas fa-search"></i>
        </div>
      </div>
    </header>

    <!-- Filtros de Pedidos -->
    <div class="filtros-pedidos">
      <button class="filtro-btn <?= $status === 'todos' ? 'active' : '' ?>" onclick="window.location.href='pedidos.php?status=todos'">
        Todos <span class="badge"><?= $contagem_pedidos['todos'] ?></span>
      </button>
      <button class="filtro-btn <?= $status === 'pendente' ? 'active' : '' ?>" onclick="window.location.href='pedidos.php?status=pendente'">
        Pendentes <span class="badge"><?= $contagem_pedidos['pendente'] ?></span>
      </button>
      <button class="filtro-btn <?= $status === 'preparando' ? 'active' : '' ?>" onclick="window.location.href='pedidos.php?status=preparando'">
        Preparando <span class="badge"><?= $contagem_pedidos['preparando'] ?></span>
      </button>
      <button class="filtro-btn <?= $status === 'pronto' ? 'active' : '' ?>" onclick="window.location.href='pedidos.php?status=pronto'">
        Prontos <span class="badge"><?= $contagem_pedidos['pronto'] ?></span>
      </button>
      <button class="filtro-btn <?= $status === 'entregue' ? 'active' : '' ?>" onclick="window.location.href='pedidos.php?status=entregue'">
        Entregues <span class="badge"><?= $contagem_pedidos['entregue'] ?></span>
      </button>
      <button class="filtro-btn <?= $status === 'cancelado' ? 'active' : '' ?>" onclick="window.location.href='pedidos.php?status=cancelado'">
        Cancelados <span class="badge"><?= $contagem_pedidos['cancelado'] ?></span>
      </button>
    </div>

    <!-- Lista de Pedidos -->
    <div class="pedidos-container">
      <?php if ($pedidos && $pedidos->num_rows > 0): ?>
        <?php while ($pedido = $pedidos->fetch_assoc()): ?>
          <div class="pedido-card">
            <div class="pedido-header">
              <div>
                <span class="pedido-id">Pedido #<?= $pedido['id'] ?></span>
                <span class="pedido-data"><?= date('d/m/Y H:i', strtotime($pedido['data_pedido'])) ?></span>
              </div>
              <div class="pedido-status status-<?= $pedido['status'] ?>">
                <?= ucfirst($pedido['status']) ?>
              </div>
            </div>
            
            <div class="pedido-body">
              <div>
                <div class="pedido-info">
                  <div class="pedido-info-label">Cliente</div>
                  <div class="pedido-info-value"><?= htmlspecialchars($pedido['nome_cliente']) ?></div>
                </div>
                
                <div class="pedido-info">
                  <div class="pedido-info-label">Mesa/Comanda</div>
                  <div class="pedido-info-value">
                    <?= $pedido['mesa'] ? 'Mesa ' . $pedido['mesa'] : 'Comanda ' . $pedido['comanda'] ?>
                  </div>
                </div>
                
                <div class="pedido-info">
                  <div class="pedido-info-label">Observações</div>
                  <div class="pedido-info-value">
                    <?= $pedido['observacoes'] ? htmlspecialchars($pedido['observacoes']) : 'Nenhuma' ?>
                  </div>
                </div>
              </div>
              
              <div>
                <div class="pedido-produtos">
                  <div class="produto-item">
                    <span class="produto-nome"><?= htmlspecialchars($pedido['produto_nome']) ?> (<?= $pedido['categoria'] ?>)</span>
                    <span class="produto-preco">R$ <?= number_format($pedido['valor'], 2, ',', '.') ?></span>
                  </div>
                  
                  <?php if ($pedido['acompanhamentos']): ?>
                    <?php $acompanhamentos = json_decode($pedido['acompanhamentos'], true); ?>
                    <?php foreach ($acompanhamentos as $acomp): ?>
                      <div class="produto-item" style="padding-left: 15px;">
                        <span class="produto-nome">+ <?= htmlspecialchars($acomp['nome']) ?></span>
                        <span class="produto-preco">R$ <?= number_format($acomp['preco'], 2, ',', '.') ?></span>
                      </div>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </div>
                
                <div class="pedido-total">
                  <?php
                    $acompanhamentos = json_decode($pedido['acompanhamentos'] ?? '[]', true);
                    $total_acompanhamentos = is_array($acompanhamentos) ? array_sum(array_column($acompanhamentos, 'preco')) : 0;
                    $total = $pedido['valor'] + $total_acompanhamentos;
                  ?>
                  Total: R$ <?= number_format($total, 2, ',', '.') ?>
                </div>
              </div>
            </div>
            
            <div class="pedido-actions">
              <?php if ($pedido['status'] !== 'cancelado' && $pedido['status'] !== 'entregue'): ?>
                <button class="action-btn action-btn-primary" onclick="abrirModalStatus(<?= $pedido['id'] ?>, '<?= $pedido['status'] ?>')">
                  <i class="fas fa-sync-alt"></i> Alterar Status
                </button>
              <?php endif; ?>
              
              <button class="action-btn action-btn-secondary" onclick="window.location.href='detalhes_pedido.php?id=<?= $pedido['id'] ?>'">
                <i class="fas fa-eye"></i> Detalhes
              </button>
              
              <?php if ($pedido['status'] === 'pendente' || $pedido['status'] === 'preparando'): ?>
                <button class="action-btn action-btn-danger" onclick="cancelarPedido(<?= $pedido['id'] ?>)">
                  <i class="fas fa-times"></i> Cancelar
                </button>
              <?php endif; ?>
            </div>
          </div>
        <?php endwhile; ?>
      <?php else: ?>
        <div class="no-pedidos">
          <i class="fas fa-clipboard-list"></i>
          <h3>Nenhum pedido encontrado</h3>
          <p>Não há pedidos com o status selecionado no momento.</p>
        </div>
      <?php endif; ?>
    </div>
  </main>

  <!-- Modal Alterar Status -->
  <div id="modalStatus" class="modal">
    <div class="modal-content">
      <span class="close-modal" onclick="fecharModalStatus()">&times;</span>
      <h2>Alterar Status do Pedido</h2>
      
      <form id="formStatus" method="POST">
        <input type="hidden" name="pedido_id" id="pedido_id">
        <input type="hidden" name="atualizar_status" value="1">
        
        <div class="modal-form-group">
          <label for="novo_status">Novo Status</label>
          <select name="novo_status" id="novo_status" required>
            <option value="pendente">Pendente</option>
            <option value="preparando">Preparando</option>
            <option value="pronto">Pronto</option>
            <option value="entregue">Entregue</option>
          </select>
        </div>
        
        <div class="modal-actions">
          <button type="button" class="action-btn action-btn-secondary" onclick="fecharModalStatus()">Cancelar</button>
          <button type="submit" class="action-btn action-btn-primary">Salvar Alterações</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Scripts -->
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <script>
  // Funções do modal
  function abrirModalStatus(pedidoId, statusAtual) {
    $('#pedido_id').val(pedidoId);
    $('#novo_status').val(statusAtual);
    $('#modalStatus').fadeIn();
  }
  
  function fecharModalStatus() {
    $('#modalStatus').fadeOut();
  }
  
  // Fechar modal ao clicar fora
  $(document).click(function(event) {
    if ($(event.target).is('#modalStatus')) {
      fecharModalStatus();
    }
  });
  
  // Cancelar pedido
  function cancelarPedido(pedidoId) {
    if (confirm('Tem certeza que deseja cancelar este pedido?')) {
      $.post('cancelar_pedido.php', { 
        pedido_id: pedidoId 
      }, function(response) {
        if (response.success) {
          alert('Pedido cancelado com sucesso!');
          window.location.reload();
        } else {
          alert('Erro ao cancelar pedido: ' + response.message);
        }
      }).fail(function() {
        alert('Erro na comunicação com o servidor');
      });
    }
  }
  
  // Pesquisa de pedidos
  $('.search-box input').on('keyup', function(e) {
    if (e.key === 'Enter') {
      const termo = $(this).val().trim();
      if (termo) {
        window.location.href = `pedidos.php?search=${encodeURIComponent(termo)}`;
      }
    }
  });
  
  // Atualizar contagem de pedidos pendentes em tempo real
  setInterval(function() {
    $.get('atualizar_contagem_pedidos.php', function(data) {
      if (data.pendentes !== undefined) {
        $('.notifications .badge').text(data.pendentes);
      }
    });
  }, 30000); // 30 segundos
  </script>
</body>
</html>