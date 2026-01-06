<?php
// Start session and check authentication
session_start();
/*
if (!isset($_SESSION['usuario_id'])) {
    header('Location: /logout.php');
    exit();
}
    */

// Database connection
require __DIR__ . '/../Conexao-e-Acesso-Seguranca/conexao.php';
//require __DIR__ . '/../../../acesso.php';

// Fetch user data
$uid = (int)$_SESSION['usuario_id'];
$user = ['nome' => 'Guest', 'nivel_acesso' => 'user']; // Default values

$stmt = $mysqli->prepare("SELECT nome, nivel_acesso FROM usuarios WHERE id = ?");
if ($stmt) {
    $stmt->bind_param('i', $uid);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result) {
        $user = $result->fetch_assoc() ?: $user;
    }
    $stmt->close();
}

// Fetch available tables
$mesas = [];
$resMesas = $mysqli->query("SELECT id, nome, numero, capacidade FROM mesas WHERE ativa = 1 ORDER BY numero");
if ($resMesas) {
    $mesas = $resMesas->fetch_all(MYSQLI_ASSOC);
    $resMesas->free();
}

// Status de pedidos permitidos
$statusPedidos = ['pendente', 'pago', 'cancelado', 'preparando', 'confirmado', 'pronto'];
?>

<!DOCTYPE html>
<html lang="pt-BR" data-theme="<?= isset($_COOKIE['theme']) ? htmlspecialchars($_COOKIE['theme']) : 'light' ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard - <?= htmlspecialchars($user['nome'], ENT_QUOTES, 'UTF-8') ?></title>
  
  <link rel="stylesheet" href="../../CSS/interacao.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

  <style>
    /* Consolidated CSS */
    :root {
      --primary: #4361ee;
      --secondary: #3f37c9;
      --success: #4cc9f0;
      --danger: #f72585;
      --warning: #f8961e;
      --light: #f8f9fa;
      --dark: #212529;
      --text: #333;
      --bg: #fff;
      --border: #dee2e6;
    }
    
    [data-theme="dark"] {
      --text: #f8f9fa;
      --bg: #212529;
      --border: #495057;
    }
    
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }
    
    body {
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      color: var(--text);
      background-color: var(--bg);
      transition: all 0.3s ease;
      overflow-x: hidden;
    }
    
    .sidebar {
      width: 250px;
      height: 100vh;
      position: fixed;
      left: 0;
      top: 0;
      background-color: var(--primary);
      color: white;
      padding: 1rem;
      transition: transform 0.3s ease;
      z-index: 1000;
    }
    
    .logo {
      display: flex;
      align-items: center;
      gap: 0.5rem;
      margin-bottom: 2rem;
      font-size: 1.25rem;
      font-weight: bold;
    }
    
    .sidebar nav ul {
      list-style: none;
    }
    
    .sidebar nav a {
      display: flex;
      align-items: center;
      gap: 0.5rem;
      padding: 0.75rem 1rem;
      color: white;
      text-decoration: none;
      border-radius: 0.5rem;
      margin-bottom: 0.5rem;
      transition: background-color 0.2s;
    }
    
    .sidebar nav a:hover, 
    .sidebar nav a.active {
      background-color: rgba(255, 255, 255, 0.2);
    }
    
    .theme-toggle {
      position: absolute;
      bottom: 1rem;
      left: 1rem;
      right: 1rem;
      display: flex;
      align-items: center;
      gap: 0.5rem;
    }
    
    .switch {
      position: relative;
      display: inline-block;
      width: 50px;
      height: 24px;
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
      border-radius: 24px;
    }
    
    .slider:before {
      position: absolute;
      content: "";
      height: 16px;
      width: 16px;
      left: 4px;
      bottom: 4px;
      background-color: white;
      transition: .4s;
      border-radius: 50%;
    }
    
    input:checked + .slider {
      background-color: var(--success);
    }
    
    input:checked + .slider:before {
      transform: translateX(26px);
    }
    
    .main-content {
      margin-left: 250px;
      padding: 2rem;
      min-height: 100vh;
    }
    
    h1, h2, h3 {
      margin-bottom: 1rem;
      color: var(--primary);
    }
    
    .form-group {
      margin-bottom: 1rem;
    }
    
    label {
      display: block;
      margin-bottom: 0.5rem;
      font-weight: 500;
    }
    
    input, select, textarea {
      width: 100%;
      padding: 0.75rem;
      border: 1px solid var(--border);
      border-radius: 0.5rem;
      background-color: var(--bg);
      color: var(--text);
      font-size: 1rem;
    }
    
    .form-row {
      display: flex;
      gap: 1rem;
      margin-bottom: 1rem;
    }
    
    .form-row .form-group {
      flex: 1;
    }
    
    .btn {
      display: inline-flex;
      align-items: center;
      gap: 0.5rem;
      padding: 0.75rem 1.5rem;
      border: none;
      border-radius: 0.5rem;
      font-size: 1rem;
      font-weight: 500;
      cursor: pointer;
      transition: all 0.2s;
    }
    
    .btn-primary {
      background-color: var(--primary);
      color: white;
    }
    
    .btn-secondary {
      background-color: var(--secondary);
      color: white;
    }
    
    .btn-success {
      background-color: var(--success);
      color: white;
    }
    
    .btn-danger {
      background-color: var(--danger);
      color: white;
    }
    
    .btn-warning {
      background-color: var(--warning);
      color: white;
    }
    
    .btn-info {
      background-color: #3a86ff;
      color: white;
    }
    
    .btn:hover {
      opacity: 0.9;
      transform: translateY(-2px);
    }
    
    .botoes-pedido {
      display: flex;
      gap: 1rem;
      margin: 1.5rem 0;
      flex-wrap: wrap;
    }
    
    .table-responsive {
      overflow-x: auto;
      margin-bottom: 2rem;
    }
    
    table {
      width: 100%;
      border-collapse: collapse;
    }
    
    th, td {
      padding: 1rem;
      text-align: left;
      border-bottom: 1px solid var(--border);
    }
    
    th {
      background-color: var(--primary);
      color: white;
    }
    
    tr:nth-child(even) {
      background-color: rgba(0, 0, 0, 0.05);
    }
    
    .resumo-pedido {
      display: flex;
      justify-content: space-between;
      margin: 1.5rem 0;
      font-size: 1.25rem;
    }
    
    #mensagem_pedido {
      padding: 1rem;
      margin: 1rem 0;
      border-radius: 0.5rem;
      display: none;
    }
    
    .alert-success {
      background-color: #d4edda;
      color: #155724;
    }
    
    .alert-error {
      background-color: #f8d7da;
      color: #721c24;
    }
    
    .alert-warning {
      background-color: #fff3cd;
      color: #856404;
    }
    
    .fade-in {
      animation: fadeIn 0.5s;
    }
    
    @keyframes fadeIn {
      from { opacity: 0; }
      to { opacity: 1; }
    }
    
    .menu-toggle {
      display: none;
      position: fixed;
      top: 1rem;
      left: 1rem;
      z-index: 1100;
      background: var(--primary);
      color: white;
      border: none;
      border-radius: 50%;
      width: 40px;
      height: 40px;
      align-items: center;
      justify-content: center;
      cursor: pointer;
    }
    
    .modal-overlay {
      position: fixed;
      top: 0;
      left: 0;
      right: 0;
      bottom: 0;
      background: rgba(0, 0, 0, 0.5);
      display: flex;
      align-items: center;
      justify-content: center;
      z-index: 2000;
    }
    
    .modal {
      background: var(--bg);
      border-radius: 0.5rem;
      width: 90%;
      max-width: 500px;
      overflow: hidden;
    }
    
    .modal-header {
      padding: 1rem;
      background: var(--primary);
      color: white;
      display: flex;
      justify-content: space-between;
    }
    
    .modal-body {
      padding: 1.5rem;
    }
    
    .modal-footer {
      padding: 1rem;
      display: flex;
      justify-content: flex-end;
      gap: 0.5rem;
    }
    
    .fullscreen-loader {
      position: fixed;
      top: 0;
      left: 0;
      right: 0;
      bottom: 0;
      background: rgba(0, 0, 0, 0.5);
      display: flex;
      align-items: center;
      justify-content: center;
      z-index: 2000;
    }
    
    .loader-spinner {
      width: 50px;
      height: 50px;
      border: 5px solid rgba(255, 255, 255, 0.3);
      border-radius: 50%;
      border-top-color: var(--primary);
      animation: spin 1s ease-in-out infinite;
    }
    
    @keyframes spin {
      to { transform: rotate(360deg); }
    }
    
    .badge {
      display: inline-block;
      padding: 0.25rem 0.5rem;
      border-radius: 0.25rem;
      font-size: 0.75rem;
      font-weight: bold;
    }
    
    .badge-pendente {
      background-color: #ffc107;
      color: #212529;
    }
    
    .badge-pago {
      background-color: #28a745;
      color: white;
    }
    
    .badge-cancelado {
      background-color: #dc3545;
      color: white;
    }
    
    .badge-preparando {
      background-color: #17a2b8;
      color: white;
    }
    
    .badge-confirmado {
      background-color: #007bff;
      color: white;
    }
    
    .badge-pronto {
      background-color: #6f42c1;
      color: white;
    }
    
    .status-selector {
      display: flex;
      gap: 0.5rem;
      margin-bottom: 1rem;
      flex-wrap: wrap;
    }
    
    .status-btn {
      padding: 0.5rem 1rem;
      border: none;
      border-radius: 0.25rem;
      cursor: pointer;
      transition: all 0.2s;
    }
    
    .status-btn.active {
      transform: scale(1.05);
      box-shadow: 0 0 0 2px var(--primary);
    }
    
    .action-buttons {
      display: flex;
      gap: 0.5rem;
    }
    
    .action-btn {
      padding: 0.25rem 0.5rem;
      border: none;
      border-radius: 0.25rem;
      cursor: pointer;
      display: inline-flex;
      align-items: center;
      justify-content: center;
    }
    
    .btn-sm {
      padding: 0.25rem 0.5rem;
      font-size: 0.875rem;
    }
    
    .search-container {
      margin-bottom: 1rem;
    }
    
    .pedido-details {
      background-color: rgba(0, 0, 0, 0.05);
      padding: 1rem;
      border-radius: 0.5rem;
      margin-bottom: 1rem;
    }
    
    .pedido-details h4 {
      margin-bottom: 0.5rem;
    }
    
    .pedido-items {
      margin-left: 1rem;
    }
    
    .pedido-item {
      display: flex;
      justify-content: space-between;
      margin-bottom: 0.25rem;
    }
    
    @media (max-width: 768px) {
      .sidebar {
        transform: translateX(-100%);
      }
      
      .sidebar.active {
        transform: translateX(0);
      }
      
      .main-content {
        margin-left: 0;
      }
      
      .menu-toggle {
        display: flex;
      }
      
      .form-row {
        flex-direction: column;
        gap: 0;
      }
      
      .botoes-pedido {
        flex-direction: column;
      }
    }
  </style>
</head>
<body>
  <div class="sidebar">
    <div class="logo">
      <span class="icon" aria-hidden="true">🍽️</span>
      <span class="title">Restaurante & Bar</span>
    </div>
    <nav aria-label="Navegação principal">
      <ul>
        <li><a href="/dashboard.php" class="active" aria-current="page"><i class="fas fa-home"></i> Dashboard</a></li>
        <li><a href="#"><i class="fas fa-users"></i> Funcionários</a></li>
        <li><a href="#"><i class="fas fa-utensils"></i> Produtos</a></li>
        <li><a href="relatorio_pedidos.php"><i class="fas fa-chart-bar"></i> Relatórios</a></li>
        <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Sair</a></li>
      </ul>
    </nav>
    <div class="theme-toggle">
      <label class="switch">
        <input type="checkbox" id="themeToggle" aria-label="Alternar tema escuro">
        <span class="slider"></span>
      </label>
      <span>Tema Escuro</span>
    </div>
  </div>

  <canvas id="bgEffect" aria-hidden="true"></canvas>

  <main class="main-content">
    <h1>Bem-vindo, <span id="nome-usuario"><?= htmlspecialchars($user['nome'], ENT_QUOTES, 'UTF-8') ?></span></h1>

    <section id="perfil" aria-labelledby="perfil-heading">
      <h2 id="perfil-heading">Seu Perfil</h2>
      <div class="profile-info">
        <p>Nível de Acesso: <span class="badge"><?= htmlspecialchars($user['nivel_acesso'], ENT_QUOTES, 'UTF-8') ?></span></p>
      </div>
    </section>

    <section id="pedido_cardapio_dia" aria-labelledby="pedido-heading">
      <h2 id="pedido-heading">Registar Pedido / Atendimento</h2>
      
      <form id="formPedido" novalidate>
        <div class="form-group">
          <label for="mesa">Selecione uma Mesa:</label>
          <select id="mesa" name="mesa" required aria-required="true">
            <option value="" disabled selected>Selecione uma mesa</option>
            <?php foreach ($mesas as $mesa): ?>
              <option value="<?= (int)$mesa['id'] ?>"
                data-nome="<?= htmlspecialchars($mesa['nome'], ENT_QUOTES, 'UTF-8') ?>"
                data-numero="<?= (int)$mesa['numero'] ?>"
                data-lugares="<?= (int)$mesa['capacidade'] ?>">
                <?= (int)$mesa['numero'] ?> - <?= htmlspecialchars($mesa['nome'], ENT_QUOTES, 'UTF-8') ?> (<?= (int)$mesa['capacidade'] ?> Lugares)
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label for="mesa_nome">Nome da Mesa:</label>
            <input type="text" id="mesa_nome" name="mesa_nome" readonly required>
          </div>

          <div class="form-group">
            <label for="mesa_numero">Número da Mesa:</label>
            <input type="number" id="mesa_numero" name="mesa_numero" readonly required>
          </div>

          <div class="form-group">
            <label for="ocupantes">Ocupantes:</label>
            <input type="number" id="ocupantes" name="capacidade" min="1" max="20" required>
          </div>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label for="selectUpdateCardapio">Selecione um Prato:</label>
            <select id="selectUpdateCardapio" name="prato" aria-label="Selecionar prato do cardápio">
              <option value="" disabled selected>Selecione um prato</option>
            </select>
          </div>

          <div class="form-group">
            <label for="selectUpdateBar">Selecione uma Bebida:</label>
            <select id="selectUpdateBar" name="bebida" aria-label="Selecionar bebida do bar">
              <option value="" disabled selected>Selecione uma bebida</option>
            </select>
          </div>
        </div>

        <div class="form-group">
          <label for="observacoes">Observações:</label>
          <textarea id="observacoes" name="observacoes" rows="2" maxlength="255"></textarea>
        </div>

        <div class="botoes-pedido">
          <button type="button" id="adicionarPedido" class="btn btn-primary"><i class="fas fa-plus"></i> Adicionar Pedido</button>
          <button type="button" id="removerPedido" class="btn btn-danger" disabled><i class="fas fa-minus"></i> Remover Último</button>
          <button type="button" id="limparPedido" class="btn btn-secondary" disabled><i class="fas fa-trash"></i> Limpar Tudo</button>
        </div>
      </form>

      <div class="table-responsive">
        <table id="tabelaPedidos" class="table" aria-describedby="pedido-heading">
          <caption>Lista de pedidos realizados</caption>
          <thead>
            <tr>
              <th scope="col">Mesa</th>
              <th scope="col">Nº</th>
              <th scope="col">Prato</th>
              <th scope="col">Bebida</th>
              <th scope="col">Preço</th>
              <th scope="col">Status</th>
              <th scope="col">Ações</th>
            </tr>
          </thead>
          <tbody></tbody>
          <tfoot>
            <tr>
              <td colspan="4" class="text-end"><strong>Total:</strong></td>
              <td id="precoTotalFooter">0.00 MZN</td>
              <td></td>
              <td></td>
            </tr>
          </tfoot>
        </table>
      </div>

      <form id="formEnviarPedido" method="POST" action="php/salvar_pedido.php">
        <div class="form-group">
          <label for="pedido_status">Status do Pedido:</label>
          <select id="pedido_status" name="status" required>
            <?php foreach ($statusPedidos as $status): ?>
              <option value="<?= $status ?>" <?= $status === 'pendente' ? 'selected' : '' ?>>
                <?= ucfirst($status) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="resumo-pedido">
          <p>Total de Itens: <span id="totalItens" aria-live="polite">0</span></p>
          <p>Preço Total: <span id="precoTotal" aria-live="polite">0.00 MZN</span></p>
        </div>
        <input type="hidden" name="dados_pedido" id="dados_pedido">
        <input type="hidden" name="usuario_id" value="<?= $uid ?>">
        <button type="submit" class="btn btn-success" disabled><i class="fas fa-check"></i> Confirmar Pedido</button>
      </form>

      <div id="mensagem_pedido" role="alert" aria-live="assertive"></div>
    </section>
    
    <div class="mural-link">
      <a href="mural.php" class="btn btn-link"><i class="fas fa-clipboard-list"></i> Acessar Mural de Pedidos</a>
    </div>
  </main>

  <script>
    // Restaurant Dashboard Application
    const RestauranteApp = (function() {
      // Private state
      const state = {
        pedidos: [],
        cardapio: [],
        bebidas: [],
        mesaSelecionada: null,
        usuario_id: <?= $uid ?>,
        theme: document.documentElement.getAttribute('data-theme') || 'light',
        statusPedidos: <?= json_encode($statusPedidos) ?>,
        currentStatus: 'pendente'
      };

      // DOM elements cache
      const DOM = {
        selectMesa: null,
        mesaNome: null,
        mesaNumero: null,
        selectPrato: null,
        selectBebida: null,
        tabelaPedidos: null,
        formEnviarPedido: null,
        totalItens: null,
        precoTotal: null,
        precoTotalFooter: null,
        dadosPedido: null,
        mensagemPedido: null,
        themeToggle: null,
        adicionarPedidoBtn: null,
        removerPedidoBtn: null,
        limparPedidoBtn: null,
        enviarPedidoBtn: null,
        pedidoStatus: null
      };

      // Initialize application
      function init() {
        cacheDOM();
        setupEventListeners();
        applyTheme(state.theme);
        loadInitialData();
        setupCanvasEffect();
      }

      // Cache DOM elements
      function cacheDOM() {
        DOM.selectMesa = document.getElementById('mesa');
        DOM.mesaNome = document.getElementById('mesa_nome');
        DOM.mesaNumero = document.getElementById('mesa_numero');
        DOM.selectPrato = document.getElementById('selectUpdateCardapio');
        DOM.selectBebida = document.getElementById('selectUpdateBar');
        DOM.tabelaPedidos = document.getElementById('tabelaPedidos');
        DOM.formEnviarPedido = document.getElementById('formEnviarPedido');
        DOM.totalItens = document.getElementById('totalItens');
        DOM.precoTotal = document.getElementById('precoTotal');
        DOM.precoTotalFooter = document.getElementById('precoTotalFooter');
        DOM.dadosPedido = document.getElementById('dados_pedido');
        DOM.mensagemPedido = document.getElementById('mensagem_pedido');
        DOM.themeToggle = document.getElementById('themeToggle');
        DOM.adicionarPedidoBtn = document.getElementById('adicionarPedido');
        DOM.removerPedidoBtn = document.getElementById('removerPedido');
        DOM.limparPedidoBtn = document.getElementById('limparPedido');
        DOM.enviarPedidoBtn = document.getElementById('formEnviarPedido')?.querySelector('button[type="submit"]');
        DOM.pedidoStatus = document.getElementById('pedido_status');
      }

      // Load initial data
      function loadInitialData() {
        // Mock data - in a real app, this would come from API calls
        state.cardapio = [
          { id: 1, nome: "Frango Grelhado", preco: 250 },
          { id: 2, nome: "Bife à Portuguesa", preco: 300 },
          { id: 3, nome: "Peixe Grelhado", preco: 350 }
        ];
        
        state.bebidas = [
          { id: 1, nome: "Água Mineral", preco: 50 },
          { id: 2, nome: "Refrigerante", preco: 80 },
          { id: 3, nome: "Suco Natural", preco: 100 }
        ];
        
        populateSelects();
        checkPendingOrders();
      }

      // Populate select dropdowns
      function populateSelects() {
        populateSelect(DOM.selectPrato, state.cardapio, 'prato');
        populateSelect(DOM.selectBebida, state.bebidas, 'bebida');
      }

      // Populate a single select element
      function populateSelect(select, items, type) {
        if (!select || !items) return;
        
        select.innerHTML = `<option value="" disabled selected>Selecione um ${type}</option>`;
        
        items.forEach(item => {
          const option = new Option(
            `${item.nome} - ${parseFloat(item.preco).toFixed(2)} MZN`,
            item.id
          );
          option.dataset.preco = item.preco;
          select.add(option);
        });
      }

      // Fill mesa fields when selected
      function fillMesaFields() {
        const selectedOption = DOM.selectMesa.options[DOM.selectMesa.selectedIndex];
        
        if (!selectedOption || !selectedOption.value) {
          DOM.mesaNome.value = '';
          DOM.mesaNumero.value = '';
          state.mesaSelecionada = null;
          return;
        }
        
        DOM.mesaNome.value = selectedOption.dataset.nome;
        DOM.mesaNumero.value = selectedOption.dataset.numero;
        
        state.mesaSelecionada = {
          id: selectedOption.value,
          nome: selectedOption.dataset.nome,
          numero: selectedOption.dataset.numero,
          capacidade: selectedOption.dataset.lugares
        };
      }

      // Add new order
      function addOrder() {
        if (!validateOrder()) return;
        
        const newOrder = createOrder();
        state.pedidos.push(newOrder);
        
        updateUI();
        showMessage('Item adicionado ao pedido', 'success');
      }

      // Validate order before adding
      function validateOrder() {
        if (!state.mesaSelecionada) {
          showMessage('Selecione uma mesa primeiro', 'error');
          DOM.selectMesa.focus();
          return false;
        }

        if (!DOM.selectPrato.value && !DOM.selectBebida.value) {
          showMessage('Selecione pelo menos um item', 'error');
          return false;
        }

        const ocupantes = parseInt(document.getElementById('ocupantes').value);
        if (isNaN(ocupantes) || ocupantes < 1 || ocupantes > 20) {
          showMessage('Número de ocupantes inválido (1-20)', 'error');
          return false;
        }

        return true;
      }

      // Create order object
      function createOrder() {
        const order = {
          mesaId: state.mesaSelecionada.id,
          mesaNome: state.mesaSelecionada.nome,
          mesaNumero: state.mesaSelecionada.numero,
          prato: null,
          bebida: null,
          preco: 0,
          observacoes: document.getElementById('observacoes').value.trim(),
          ocupantes: parseInt(document.getElementById('ocupantes').value) || 1,
          timestamp: new Date().toISOString(),
          status: state.currentStatus
        };

        // Add prato if selected
        if (DOM.selectPrato.value) {
          const selected = DOM.selectPrato.options[DOM.selectPrato.selectedIndex];
          order.prato = {
            id: DOM.selectPrato.value,
            nome: selected.text.split(' - ')[0],
            preco: parseFloat(selected.dataset.preco)
          };
          order.preco += order.prato.preco;
        }

        // Add bebida if selected
        if (DOM.selectBebida.value) {
          const selected = DOM.selectBebida.options[DOM.selectBebida.selectedIndex];
          order.bebida = {
            id: DOM.selectBebida.value,
            nome: selected.text.split(' - ')[0],
            preco: parseFloat(selected.dataset.preco)
          };
          order.preco += order.bebida.preco;
        }

        return order;
      }

      // Remove order by index
      function removeOrder(index) {
        if (index < 0 || index >= state.pedidos.length) return;
        
        state.pedidos.splice(index, 1);
        updateUI();
        showMessage('Item removido do pedido', 'success');
      }

      // Clear all orders
      function clearOrders() {
        if (state.pedidos.length === 0) return;
        
        showConfirmationModal(
          'Limpar Pedido',
          'Tem certeza que deseja limpar todos os itens do pedido?',
          () => {
            state.pedidos = [];
            updateUI();
            showMessage('Pedido limpo com sucesso', 'success');
          }
        );
      }

      // Update UI after changes
      function updateUI() {
        updateOrdersTable();
        updateOrderSummary();
        toggleButtonsState();
      }

      // Update orders table
      function updateOrdersTable() {
        const tbody = DOM.tabelaPedidos.querySelector('tbody');
        tbody.innerHTML = '';

        state.pedidos.forEach((pedido, index) => {
          const row = document.createElement('tr');
          row.className = 'fade-in';
          row.innerHTML = `
            <td>${pedido.mesaNome}</td>
            <td>${pedido.mesaNumero}</td>
            <td>${pedido.prato?.nome || '-'}</td>
            <td>${pedido.bebida?.nome || '-'}</td>
            <td>${pedido.preco.toFixed(2)} MZN</td>
            <td><span class="badge badge-${pedido.status}">${pedido.status}</span></td>
            <td>
              <div class="action-buttons">
                <button class="btn btn-danger btn-sm" aria-label="Remover pedido" title="Remover">
                  <i class="fas fa-trash"></i>
                </button>
                <button class="btn btn-info btn-sm" aria-label="Editar pedido" title="Editar">
                  <i class="fas fa-edit"></i>
                </button>
                <button class="btn btn-success btn-sm" aria-label="Confirmar pedido" title="Confirmar">
                  <i class="fas fa-check"></i>
                </button>
              </div>
            </td>
          `;
          
          // Add event listeners to action buttons
          const buttons = row.querySelectorAll('button');
          buttons[0].addEventListener('click', () => removeOrder(index));
          buttons[1].addEventListener('click', () => editOrder(index));
          buttons[2].addEventListener('click', () => confirmOrder(index));
          
          tbody.appendChild(row);
        });
      }

      // Edit order
      function editOrder(index) {
        if (index < 0 || index >= state.pedidos.length) return;
        
        const pedido = state.pedidos[index];
        DOM.selectMesa.value = pedido.mesaId;
        fillMesaFields();
        document.getElementById('ocupantes').value = pedido.ocupantes;
        
        if (pedido.prato) {
          DOM.selectPrato.value = pedido.prato.id;
        }
        
        if (pedido.bebida) {
          DOM.selectBebida.value = pedido.bebida.id;
        }
        
        document.getElementById('observacoes').value = pedido.observacoes;
        DOM.pedidoStatus.value = pedido.status;
        state.currentStatus = pedido.status;
        
        // Remove the edited order
        state.pedidos.splice(index, 1);
        
        updateUI();
        showMessage('Pedido pronto para edição', 'success');
      }

      // Confirm order
      function confirmOrder(index) {
        if (index < 0 || index >= state.pedidos.length) return;
        
        state.pedidos[index].status = 'confirmado';
        updateUI();
        showMessage('Pedido confirmado com sucesso', 'success');
      }

      // Update order summary
      function updateOrderSummary() {
        const totalItems = state.pedidos.length;
        const totalPrice = state.pedidos.reduce((sum, pedido) => sum + pedido.preco, 0);
        
        DOM.totalItens.textContent = totalItems;
        DOM.precoTotal.textContent = totalPrice.toFixed(2) + ' MZN';
        DOM.precoTotalFooter.textContent = totalPrice.toFixed(2) + ' MZN';
        DOM.dadosPedido.value = JSON.stringify(state.pedidos);
      }

      // Toggle buttons state based on orders
      function toggleButtonsState() {
        const hasOrders = state.pedidos.length > 0;
        
        if (DOM.removerPedidoBtn) DOM.removerPedidoBtn.disabled = !hasOrders;
        if (DOM.limparPedidoBtn) DOM.limparPedidoBtn.disabled = !hasOrders;
        if (DOM.enviarPedidoBtn) DOM.enviarPedidoBtn.disabled = !hasOrders;
      }

      // Submit order to server
      async function submitOrder(event) {
        event.preventDefault();
        
        if (state.pedidos.length === 0) {
          showMessage('Adicione itens ao pedido antes de enviar', 'error');
          return;
        }

        showLoader();
        
        try {
          // In a real app, this would be an actual API call
          // Simulating API call with timeout
          await new Promise(resolve => setTimeout(resolve, 1000));
          
          // Simulate successful response
          const success = Math.random() > 0.2; // 80% chance of success for demo
          
          if (success) {
            showMessage('Pedido enviado com sucesso!', 'success');
            resetForm();
          } else {
            throw new Error('Erro simulado ao enviar pedido');
          }
        } catch (error) {
          console.error('Error:', error);
          showMessage(error.message || 'Erro ao enviar pedido', 'error');
        } finally {
          hideLoader();
        }
      }

      // Reset form after submission
      function resetForm() {
        state.pedidos = [];
        updateUI();
        document.getElementById('formPedido').reset();
        state.mesaSelecionada = null;
        DOM.pedidoStatus.value = 'pendente';
        state.currentStatus = 'pendente';
      }

      // Check for pending orders
      function checkPendingOrders() {
        if (!state.usuario_id) return;
        
        // Simulate checking for pending orders
        setTimeout(() => {
          const hasPending = Math.random() > 0.5;
          if (hasPending) {
            showMessage('Você tem pedido(s) pendente(s)', 'warning');
          }
        }, 1500);
      }

      // Show message to user
      function showMessage(text, type) {
        if (!DOM.mensagemPedido) return;
        
        DOM.mensagemPedido.textContent = text;
        DOM.mensagemPedido.className = `alert alert-${type}`;
        DOM.mensagemPedido.style.display = 'block';
        
        setTimeout(() => {
          DOM.mensagemPedido.style.display = 'none';
        }, 5000);
      }

      // Show confirmation modal
      function showConfirmationModal(title, message, confirmCallback) {
        const modal = document.createElement('div');
        modal.className = 'modal-overlay';
        modal.innerHTML = `
          <div class="modal">
            <div class="modal-header">
              <h3>${title}</h3>
              <button class="modal-close" aria-label="Fechar modal">&times;</button>
            </div>
            <div class="modal-body">
              <p>${message}</p>
            </div>
            <div class="modal-footer">
              <button class="btn btn-danger" id="modalConfirm">Confirmar</button>
              <button class="btn btn-secondary" id="modalCancel">Cancelar</button>
            </div>
          </div>
        `;
        
        document.body.appendChild(modal);
        
        const confirm = () => {
          confirmCallback();
          modal.remove();
        };
        
        const close = () => modal.remove();
        
        document.getElementById('modalConfirm').addEventListener('click', confirm);
        document.getElementById('modalCancel').addEventListener('click', close);
        document.querySelector('.modal-close').addEventListener('click', close);
        modal.addEventListener('click', (e) => e.target === modal && close());
      }

      // Show loading indicator
      function showLoader() {
        const loader = document.createElement('div');
        loader.className = 'fullscreen-loader';
        loader.innerHTML = '<div class="loader-spinner"></div>';
        document.body.appendChild(loader);
      }

      // Hide loading indicator
      function hideLoader() {
        const loader = document.querySelector('.fullscreen-loader');
        if (loader) loader.remove();
      }

      // Toggle theme
      function toggleTheme() {
        const newTheme = state.theme === 'light' ? 'dark' : 'light';
        applyTheme(newTheme);
        document.cookie = `theme=${newTheme}; path=/; max-age=31536000; SameSite=Lax`;
        state.theme = newTheme;
      }

      // Apply theme
      function applyTheme(theme) {
        document.documentElement.setAttribute('data-theme', theme);
        if (DOM.themeToggle) {
          DOM.themeToggle.checked = theme === 'dark';
        }
      }

      // Setup canvas background effect
      function setupCanvasEffect() {
        const canvas = document.getElementById('bgEffect');
        if (!canvas) return;
        
        const ctx = canvas.getContext('2d');
        let particles = [];
        let animationId = null;

        function initParticles() {
          particles = [];
          const particleCount = Math.floor(canvas.width / 10);
          
          for (let i = 0; i < particleCount; i++) {
            particles.push({
              x: Math.random() * canvas.width,
              y: Math.random() * canvas.height,
              size: Math.random() * 3 + 1,
              speedX: (Math.random() - 0.5) * 0.5,
              speedY: (Math.random() - 0.5) * 0.5
            });
          }
        }

        function animate() {
          ctx.clearRect(0, 0, canvas.width, canvas.height);
          ctx.fillStyle = state.theme === 'dark' ? 'rgba(255,255,255,0.1)' : 'rgba(0,0,0,0.1)';
          
          particles.forEach(p => {
            ctx.beginPath();
            ctx.arc(p.x, p.y, p.size, 0, Math.PI * 2);
            ctx.fill();
            
            p.x += p.speedX;
            p.y += p.speedY;
            
            if (p.x < 0 || p.x > canvas.width) p.speedX *= -1;
            if (p.y < 0 || p.y > canvas.height) p.speedY *= -1;
          });
          
          animationId = requestAnimationFrame(animate);
        }

        function resizeCanvas() {
          canvas.width = window.innerWidth;
          canvas.height = window.innerHeight;
          initParticles();
        }

        function startAnimation() {
          if (!animationId) {
            resizeCanvas();
            animate();
          }
        }

        function stopAnimation() {
          if (animationId) {
            cancelAnimationFrame(animationId);
            animationId = null;
          }
        }

        // Handle visibility changes
        document.addEventListener('visibilitychange', () => {
          document.visibilityState === 'visible' ? startAnimation() : stopAnimation();
        });

        // Handle window resize
        window.addEventListener('resize', () => {
          resizeCanvas();
        });

        startAnimation();
      }

      // Setup event listeners
      function setupEventListeners() {
        // Mesa selection
        if (DOM.selectMesa) {
          DOM.selectMesa.addEventListener('change', fillMesaFields);
        }

        // Order buttons
        if (DOM.adicionarPedidoBtn) {
          DOM.adicionarPedidoBtn.addEventListener('click', addOrder);
        }

        if (DOM.removerPedidoBtn) {
          DOM.removerPedidoBtn.addEventListener('click', () => {
            state.pedidos.length > 0 
              ? removeOrder(state.pedidos.length - 1)
              : showMessage('Nenhum item para remover', 'error');
          });
        }

        if (DOM.limparPedidoBtn) {
          DOM.limparPedidoBtn.addEventListener('click', clearOrders);
        }

        // Form submission
        if (DOM.formEnviarPedido) {
          DOM.formEnviarPedido.addEventListener('submit', submitOrder);
        }

        // Theme toggle
        if (DOM.themeToggle) {
          DOM.themeToggle.addEventListener('change', toggleTheme);
        }

        // Status change
        if (DOM.pedidoStatus) {
          DOM.pedidoStatus.addEventListener('change', (e) => {
            state.currentStatus = e.target.value;
          });
        }

        // Mobile menu toggle
        const menuToggle = document.createElement('button');
        menuToggle.className = 'menu-toggle';
        menuToggle.innerHTML = '<i class="fas fa-bars"></i>';
        menuToggle.setAttribute('aria-label', 'Alternar menu');
        menuToggle.addEventListener('click', () => {
          document.querySelector('.sidebar')?.classList.toggle('active');
        });
        document.body.appendChild(menuToggle);
      }

      // Public API
      return {
        init,
        fillMesaFields,
        removeOrder,
        toggleTheme
      };
    })();

    // Initialize when DOM is ready
    if (document.readyState !== 'loading') {
      RestauranteApp.init();
    } else {
      document.addEventListener('DOMContentLoaded', () => RestauranteApp.init());
    }
  </script>
</body>
</html>