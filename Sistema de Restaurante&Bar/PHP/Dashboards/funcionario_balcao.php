<?php
// Start session and check authentication
session_start();

// Database configuration
require __DIR__ . '/../Conexao-e-Acesso-Seguranca/conexao.php';
//require __DIR__ . '/../../../acesso.php';

// Verify user access
// verificar_acesso(['funcionario-balcao']);

// Get logged-in user info using prepared statement
$uid = (int)$_SESSION['usuario_id'];
$stmt = $mysqli->prepare("SELECT nome, nivel_acesso FROM usuarios WHERE id = ?");
$stmt->bind_param('i', $uid);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Get current shift if exists
$turno_aberto = null;
$stmt = $mysqli->prepare("SELECT * FROM turnos_caixa WHERE usuario_id = ? AND data_fechamento IS NULL ORDER BY data_abertura DESC LIMIT 1");
$stmt->bind_param('i', $uid);
$stmt->execute();
$turno_aberto = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Get pending orders
$pedidos = [];
$stmt = $mysqli->prepare("SELECT * FROM pedidos WHERE status = 'pendente'");
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $pedidos[] = $row;
}
$stmt->close();

// Get tables information - only active tables
$mesas = [];
$stmt = $mysqli->prepare("SELECT id, numero, nome, capacidade, localizacao, status FROM mesas WHERE ativa = 1 ORDER BY numero");
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $mesas[] = $row;
}
$stmt->close();

// Get drinks from cardapio_bar (only available)
$bebidas = [];
$stmt = $mysqli->prepare("SELECT id, nome, preco, categoria FROM cardapio_bar ORDER BY nome");
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $bebidas[] = $row;
}
$stmt->close();

// Get dishes from cardapio_dia (only available)
$pratos = [];
$stmt = $mysqli->prepare("SELECT id, nome, preco, categoria FROM cardapio_dia WHERE ativo = 1 AND disponivel = 1 ORDER BY nome");
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $pratos[] = $row;
}
$stmt->close();

// Get clients
$clientes = [];
$stmt = $mysqli->prepare("SELECT id, nome, telefone FROM clientes WHERE ativo = 1");
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $clientes[] = $row;
}
$stmt->close();

// Get products for sales
$produtos = [];
$stmt = $mysqli->prepare("SELECT id_produto, nome_produto, preco FROM produtos WHERE ativo = 1");
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $produtos[] = $row;
}
$stmt->close();

// Get pending orders for payment
$pedidos_pendentes = [];
$stmt = $mysqli->prepare("SELECT p.id, p.nome_cliente, p.valor_total, p.status, 
                         p.data_pedido, p.codigo_pedido, p.mesa_numero,
                         c.nome as cliente_nome, c.telefone as cliente_telefone
                         FROM pedidos p
                         LEFT JOIN clientes c ON p.cliente_id = c.id
                         WHERE p.status IN ('pendente', 'confirmado') 
                         AND p.valor_pago IS NULL
                         ORDER BY p.data_pedido DESC");
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $pedidos_pendentes[] = $row;
}
$stmt->close();

// Status de pedidos permitidos
$statusPedidos = ['pendente', 'pago', 'cancelado', 'preparando', 'confirmado', 'pronto'];
?>

<!DOCTYPE html>
<html lang="pt-BR" data-theme="<?= isset($_COOKIE['theme']) ? htmlspecialchars($_COOKIE['theme']) : 'light' ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard - <?= htmlspecialchars($user['nome'], ENT_QUOTES, 'UTF-8') ?></title>
  <link rel="stylesheet" href="../../CSS/balcao2.css">
  <link rel="stylesheet" href="../../CSS/admin1.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

</head>
<body>
  <div class="sidebar">
    <div class="logo">
      <span class="icon" aria-hidden="true">🍽️</span>
      <span class="title">Restaurante & Bar</span>
    </div>
    <nav aria-label="Navegação principal">
      <ul>
        <li><a href="../Dashboards/funcionario_balcao.php" class="active" aria-current="page"><i class="fas fa-home"></i> Dashboard</a></li>
        <li><a href="#pedidos-section"><i class="fas fa-clipboard-list"></i> Pedidos</a></li>
        <li><a href="#vendas-section"><i class="fas fa-cash-register"></i> Vendas</a></li>
        <li><a href="#caixa-section"><i class="fas fa-calculator"></i> Caixa</a></li>
        <li><a href="#"><i class="fas fa-users"></i> Funcionários</a></li>
        <li><a href="#"><i class="fas fa-utensils"></i> Produtos</a></li>
        <li><a href="../API/relatorios/relatorio_pedidos.php"><i class="fas fa-chart-bar"></i> Relatórios</a></li>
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

    <!-- Caixa Status -->
    <section id="caixa-section" class="caixa-status <?= $turno_aberto ? 'caixa-aberta' : 'caixa-fechada' ?>">
      <div>
        <h3><?= $turno_aberto ? 'Caixa Aberto' : 'Caixa Fechado' ?></h3>
        <?php if ($turno_aberto): ?>
          <p>Aberto em: <?= date('d/m/Y H:i', strtotime($turno_aberto['data_abertura'])) ?></p>
          <p>Valor de abertura: <?= number_format($turno_aberto['valor_abertura'], 2, ',', '.') ?> MZN</p>
        <?php endif; ?>
      </div>
      <div>
        <?php if ($turno_aberto): ?>
          <button id="fechar-caixa" class="btn btn-danger"><i class="fas fa-lock"></i> Fechar Caixa</button>
        <?php else: ?>
          <button id="abrir-caixa" class="btn btn-success"><i class="fas fa-lock-open"></i> Abrir Caixa</button>
        <?php endif; ?>
      </div>
    </section>

    <!-- Seção de Pedidos -->
    <section id="pedidos-section" aria-labelledby="pedido-heading">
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
                data-capacidade="<?= (int)$mesa['capacidade'] ?>"
                data-localizacao="<?= htmlspecialchars($mesa['localizacao'], ENT_QUOTES, 'UTF-8') ?>"
                data-status="<?= htmlspecialchars($mesa['status'], ENT_QUOTES, 'UTF-8') ?>">
                <?= (int)$mesa['numero'] ?> - <?= htmlspecialchars($mesa['nome'], ENT_QUOTES, 'UTF-8') ?> 
                (Capacidade: <?= (int)$mesa['capacidade'] ?>, <?= htmlspecialchars($mesa['localizacao'], ENT_QUOTES, 'UTF-8') ?>)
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
            <label for="mesa_capacidade">Capacidade:</label>
            <input type="number" id="mesa_capacidade" name="mesa_capacidade" readonly>
          </div>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label for="ocupantes">Ocupantes:</label>
            <input type="number" id="ocupantes" name="ocupantes" min="1" max="20" required>
          </div>
          
          <div class="form-group">
            <label for="mesa_localizacao">Localização:</label>
            <input type="text" id="mesa_localizacao" name="mesa_localizacao" readonly>
          </div>
          
          <div class="form-group">
            <label for="mesa_status">Status:</label>
            <input type="text" id="mesa_status" name="mesa_status" readonly>
          </div>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label for="selectUpdateCardapio">Selecione um Prato:</label>
            <select id="selectUpdateCardapio" name="prato" aria-label="Selecionar prato do cardápio">
              <option value="" disabled selected>Selecione um prato</option>
              <?php foreach ($pratos as $prato): ?>
                <option value="<?= $prato['id'] ?>" data-preco="<?= $prato['preco'] ?? '' ?>" data-categoria="<?= htmlspecialchars($prato['categoria'], ENT_QUOTES, 'UTF-8') ?>">
                  <?= htmlspecialchars($prato['nome'], ENT_QUOTES, 'UTF-8') ?> - <?= number_format($prato['preco'], 2, ',', '.') ?> MZN
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-group">
            <label for="selectUpdateBar">Selecione uma Bebida:</label>
            <select id="selectUpdateBar" name="bebida" aria-label="Selecionar bebida do bar">
                <option value="" disabled selected>Selecione uma bebida</option>
                <?php foreach ($bebidas as $bebida): ?>
                    <option 
                        value="<?= $bebida['id'] ?>"
                        data-preco="<?= $bebida['preco'] ?? '' ?>"
                        data-categoria="<?= htmlspecialchars($bebida['categoria'], ENT_QUOTES, 'UTF-8') ?>"
                    >
                        <?= htmlspecialchars($bebida['nome'], ENT_QUOTES, 'UTF-8') ?> - <?= number_format($bebida['preco'], 2, ',', '.') ?> MZN
                    </option>
                <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="form-group">
          <label for="produto_opcional">Produto Opcional:</label>
          <select id="produto_opcional" name="produto_opcional">
            <option value="" selected>Nenhum produto adicional</option>
            <?php foreach ($produtos as $produto): ?>
              <option value="<?= $produto['id_produto'] ?>" data-preco="<?= $produto['preco'] ?>">
                <?= htmlspecialchars($produto['nome_produto'], ENT_QUOTES, 'UTF-8') ?> - <?= number_format($produto['preco'], 2, ',', '.') ?> MZN
              </option>
            <?php endforeach; ?>
          </select>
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

      <form id="formEnviarPedido" method="POST" action="php/salvar_pedidos.php" novalidate>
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
    
    <!-- Seção de Vendas -->
    <section id="vendas-section" aria-labelledby="vendas-heading">
      <h2 id="vendas-heading">Registro de Vendas</h2>
      
      <div class="form-row">
        <div class="form-group">
          <label for="cliente-select">Cliente:</label>
          <select id="cliente-select">
            <option value="" selected>Selecione um cliente</option>
            <option value="anonimo">Cliente Anônimo</option>
            <?php foreach ($clientes as $cliente): ?>
              <option value="<?= $cliente['id'] ?>" 
                data-telefone="<?= htmlspecialchars($cliente['telefone'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                data-email="<?= htmlspecialchars($cliente['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                <?= htmlspecialchars($cliente['nome'], ENT_QUOTES, 'UTF-8') ?> 
                (<?= htmlspecialchars($cliente['telefone'] ?? 'Sem telefone', ENT_QUOTES, 'UTF-8') ?>)
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        
        <div class="form-group">
          <label for="cliente-nome">Ou digite o nome:</label>
          <input type="text" id="cliente-nome" placeholder="Nome do cliente (opcional)">
        </div>
        
        <div class="form-group">
          <label for="cliente-telefone">Telefone:</label>
          <input type="text" id="cliente-telefone" placeholder="Telefone (opcional)">
        </div>
      </div>
      
      <div class="form-group">
        <label for="pedido-select">Pedido para Pagamento (opcional):</label>
        <select id="pedido-select">
          <option value="" selected>Nenhum pedido selecionado</option>
          <?php foreach ($pedidos_pendentes as $pedido): ?>
            <option value="<?= $pedido['id'] ?>" 
              data-valor="<?= $pedido['valor_total'] ?>"
              data-cliente="<?= htmlspecialchars($pedido['nome_cliente'] ?? $pedido['cliente_nome'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
              data-mesa="<?= $pedido['mesa_numero'] ?? '' ?>">
              Pedido #<?= $pedido['codigo_pedido'] ?> - 
              <?= htmlspecialchars($pedido['nome_cliente'] ?? $pedido['cliente_nome'] ?? 'Cliente não identificado', ENT_QUOTES, 'UTF-8') ?> - 
              <?= number_format($pedido['valor_total'], 2, ',', '.') ?> MZN
              <?= $pedido['mesa_numero'] ? '(Mesa ' . $pedido['mesa_numero'] . ')' : '' ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      
      <div class="form-row">
        <div class="form-group">
          <label for="produto-venda">Produto:</label>
          <select id="produto-venda">
            <option value="" disabled selected>Selecione um produto</option>
            <?php foreach ($produtos as $produto): ?>
              <option value="<?= $produto['id_produto'] ?>" data-preco="<?= $produto['preco'] ?>">
                <?= htmlspecialchars($produto['nome_produto'], ENT_QUOTES, 'UTF-8') ?> - <?= number_format($produto['preco'], 2, ',', '.') ?> MZN
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label for="quantidade-venda">Quantidade:</label>
          <input type="number" id="quantidade-venda" min="1" value="1">
        </div>
        <div class="form-group">
          <label for="preco-unitario">Preço Unitário:</label>
          <input type="number" id="preco-unitario" step="0.01" readonly>
        </div>
      </div>
      
      <div class="botoes-pedido">
        <button type="button" id="adicionar-venda" class="btn btn-primary"><i class="fas fa-plus"></i> Adicionar</button>
        <button type="button" id="limpar-venda" class="btn btn-secondary" disabled><i class="fas fa-trash"></i> Limpar</button>
      </div>
      
      <div class="table-responsive">
        <table id="tabela-vendas" class="table">
          <thead>
            <tr>
              <th>Produto</th>
              <th>Quantidade</th>
              <th>Preço Unitário</th>
              <th>Total</th>
              <th>Ações</th>
            </tr>
          </thead>
          <tbody></tbody>
        </table>
      </div>
      
      <div class="venda-total">
        Total: <span id="total-venda">0.00</span> MZN
      </div>
      
      <div class="form-group">
        <label for="forma-pagamento">Forma de Pagamento:</label>
        <div class="payment-methods">
          <div class="payment-method active" data-value="dinheiro">Dinheiro</div>
          <div class="payment-method" data-value="multicaixa">Multicaixa</div>
          <div class="payment-method" data-value="visa">Visa</div>
          <div class="payment-method" data-value="mastercard">Mastercard</div>
          <div class="payment-method" data-value="transferencia">Transferência</div>
          <div class="payment-method" data-value="pix">PIX</div>
        </div>
        <input type="hidden" id="forma-pagamento" value="dinheiro">
      </div>
      
      <div class="form-row">
        <div class="form-group">
          <label for="valor-pago">Valor Pago:</label>
          <input type="number" id="valor-pago" step="0.01" min="0">
        </div>
        <div class="form-group">
          <label for="troco">Troco:</label>
          <input type="number" id="troco" step="0.01" readonly>
        </div>
      </div>
      
      <div class="form-group">
        <label for="observacoes-pagamento">Observações do Pagamento:</label>
        <textarea id="observacoes-pagamento" rows="2"></textarea>
      </div>
      
      <button type="button" id="finalizar-venda" class="btn btn-success" disabled><i class="fas fa-check-circle"></i> Finalizar Venda</button>
      <div id="mensagem-venda" role="alert" aria-live="assertive"></div>
    </section>
  </main>

  <!-- Modal para abertura/fechamento de caixa -->
  <div class="modal-overlay" id="caixa-modal" style="display: none;">
    <div class="modal">
      <div class="modal-header">
        <h3 id="modal-caixa-title">Abrir Caixa</h3>
        <button class="modal-close">&times;</button>
      </div>
      <div class="modal-body">
        <div class="form-group">
          <label for="valor-caixa">Valor de Abertura:</label>
          <input type="number" id="valor-caixa" step="0.01" min="0" value="0.00">
        </div>
      </div>
      <div class="modal-footer">
        <button class="btn btn-secondary" id="cancelar-caixa">Cancelar</button>
        <button class="btn btn-primary" id="confirmar-caixa">Confirmar</button>
      </div>
    </div>
  </div>

  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <script>
    // Restaurant Dashboard Application
    const RestauranteApp = (function() {
      // Private state
      const state = {
        pedidos: [],
        pratos: <?= json_encode($pratos) ?>,
        bebidas: <?= json_encode($bebidas) ?>,
        produtos: <?= json_encode($produtos) ?>,
        mesaSelecionada: null,
        usuario_id: <?= $uid ?>,
        theme: document.documentElement.getAttribute('data-theme') || 'light',
        statusPedidos: <?= json_encode($statusPedidos) ?>,
        currentStatus: 'pendente',
        caixaAberto: <?= $turno_aberto ? 'true' : 'false' ?>,
        turnoId: <?= $turno_aberto ? $turno_aberto['id'] : 'null' ?>,
        vendas: [],
        clienteSelecionado: null,
        formaPagamento: 'dinheiro'
      };

      // DOM elements cache
      const DOM = {
        selectMesa: null,
        mesaNome: null,
        mesaNumero: null,
        mesaCapacidade: null,
        mesaLocalizacao: null,
        mesaStatus: null,
        selectPrato: null,
        selectBebida: null,
        produtoOpcional: null,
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
        pedidoStatus: null,
        abrirCaixaBtn: null,
        fecharCaixaBtn: null,
        caixaModal: null,
        valorCaixa: null,
        confirmarCaixaBtn: null,
        cancelarCaixaBtn: null,
        produtoVenda: null,
        quantidadeVenda: null,
        precoUnitario: null,
        adicionarVendaBtn: null,
        limparVendaBtn: null,
        tabelaVendas: null,
        totalVenda: null,
        clienteSelect: null,
        clienteNome: null,
        clienteTelefone: null,
        pedidoSelect: null,
        paymentMethods: null,
        formaPagamento: null,
        valorPago: null,
        troco: null,
        observacoesPagamento: null,
        finalizarVendaBtn: null,
        mensagemVenda: null
      };

      // Initialize application
      function init() {
        cacheDOM();
        setupEventListeners();
        applyTheme(state.theme);
        checkPendingOrders();
        setupCanvasEffect();
      }

      // Cache DOM elements
      function cacheDOM() {
        // Pedidos section
        DOM.selectMesa = document.getElementById('mesa');
        DOM.mesaNome = document.getElementById('mesa_nome');
        DOM.mesaNumero = document.getElementById('mesa_numero');
        DOM.mesaCapacidade = document.getElementById('mesa_capacidade');
        DOM.mesaLocalizacao = document.getElementById('mesa_localizacao');
        DOM.mesaStatus = document.getElementById('mesa_status');
        DOM.selectPrato = document.getElementById('selectUpdateCardapio');
        DOM.selectBebida = document.getElementById('selectUpdateBar');
        DOM.produtoOpcional = document.getElementById('produto_opcional');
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
        DOM.enviarPedidoBtn = DOM.formEnviarPedido?.querySelector('button[type="submit"]');
        DOM.pedidoStatus = document.getElementById('pedido_status');
        
        // Caixa section
        DOM.abrirCaixaBtn = document.getElementById('abrir-caixa');
        DOM.fecharCaixaBtn = document.getElementById('fechar-caixa');
        DOM.caixaModal = document.getElementById('caixa-modal');
        DOM.valorCaixa = document.getElementById('valor-caixa');
        DOM.confirmarCaixaBtn = document.getElementById('confirmar-caixa');
        DOM.cancelarCaixaBtn = document.getElementById('cancelar-caixa');
        
        // Vendas section
        DOM.produtoVenda = document.getElementById('produto-venda');
        DOM.quantidadeVenda = document.getElementById('quantidade-venda');
        DOM.precoUnitario = document.getElementById('preco-unitario');
        DOM.adicionarVendaBtn = document.getElementById('adicionar-venda');
        DOM.limparVendaBtn = document.getElementById('limpar-venda');
        DOM.tabelaVendas = document.getElementById('tabela-vendas');
        DOM.totalVenda = document.getElementById('total-venda');
        DOM.clienteSelect = document.getElementById('cliente-select');
        DOM.clienteNome = document.getElementById('cliente-nome');
        DOM.clienteTelefone = document.getElementById('cliente-telefone');
        DOM.pedidoSelect = document.getElementById('pedido-select');
        DOM.paymentMethods = document.querySelectorAll('.payment-method');
        DOM.formaPagamento = document.getElementById('forma-pagamento');
        DOM.valorPago = document.getElementById('valor-pago');
        DOM.troco = document.getElementById('troco');
        DOM.observacoesPagamento = document.getElementById('observacoes-pagamento');
        DOM.finalizarVendaBtn = document.getElementById('finalizar-venda');
        DOM.mensagemVenda = document.getElementById('mensagem-venda');
      }

      // Fill mesa fields when selected
      function fillMesaFields() {
        const selectedOption = DOM.selectMesa.options[DOM.selectMesa.selectedIndex];
        
        if (!selectedOption || !selectedOption.value) {
          DOM.mesaNome.value = '';
          DOM.mesaNumero.value = '';
          DOM.mesaCapacidade.value = '';
          DOM.mesaLocalizacao.value = '';
          DOM.mesaStatus.value = '';
          state.mesaSelecionada = null;
          return;
        }
        
        DOM.mesaNome.value = selectedOption.dataset.nome;
        DOM.mesaNumero.value = selectedOption.dataset.numero;
        DOM.mesaCapacidade.value = selectedOption.dataset.capacidade;
        DOM.mesaLocalizacao.value = selectedOption.dataset.localizacao;
        DOM.mesaStatus.value = selectedOption.dataset.status;
        
        state.mesaSelecionada = {
          id: selectedOption.value,
          nome: selectedOption.dataset.nome,
          numero: selectedOption.dataset.numero,
          capacidade: selectedOption.dataset.capacidade,
          localizacao: selectedOption.dataset.localizacao,
          status: selectedOption.dataset.status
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

        if (!DOM.selectPrato.value && !DOM.selectBebida.value && !DOM.produtoOpcional.value) {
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
          produtoOpcional: null,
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
            preco: parseFloat(selected.dataset.preco),
            categoria: selected.dataset.categoria
          };
          order.preco += order.prato.preco;
        }

        // Add bebida if selected
        if (DOM.selectBebida.value) {
          const selected = DOM.selectBebida.options[DOM.selectBebida.selectedIndex];
          order.bebida = {
            id: DOM.selectBebida.value,
            nome: selected.text.split(' - ')[0],
            preco: parseFloat(selected.dataset.preco),
            categoria: selected.dataset.categoria
          };
          order.preco += order.bebida.preco;
        }

        // Add produto opcional if selected
        if (DOM.produtoOpcional.value) {
          const selected = DOM.produtoOpcional.options[DOM.produtoOpcional.selectedIndex];
          order.produtoOpcional = {
            id: DOM.produtoOpcional.value,
            nome: selected.text.split(' - ')[0],
            preco: parseFloat(selected.dataset.preco)
          };
          order.preco += order.produtoOpcional.preco;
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
        
        if (pedido.produtoOpcional) {
          DOM.produtoOpcional.value = pedido.produtoOpcional.id;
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
      function showMessage(text, type, element = 'pedido') {
        const target = element === 'pedido' ? DOM.mensagemPedido : DOM.mensagemVenda;
        if (!target) return;
        
        target.textContent = text;
        target.className = `alert alert-${type}`;
        target.style.display = 'block';
        
        setTimeout(() => {
          target.style.display = 'none';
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

      // Open cash register
      function openCashRegister() {
        DOM.caixaModal.style.display = 'flex';
        document.querySelector('#modal-caixa-title').textContent = 'Abrir Caixa';
        DOM.valorCaixa.value = '0.00';
      }

      // Close cash register
      function closeCashRegister() {
        DOM.caixaModal.style.display = 'flex';
        document.querySelector('#modal-caixa-title').textContent = 'Fechar Caixa';
        DOM.valorCaixa.value = '0.00';
      }

      // Confirm cash register action
      function confirmCashRegisterAction() {
        const valor = parseFloat(DOM.valorCaixa.value);
        if (isNaN(valor)) {
          showMessage('Valor inválido', 'error');
          return;
        }

        const action = document.querySelector('#modal-caixa-title').textContent;
        
        showLoader();
        
        // Simulate API call
        setTimeout(() => {
          if (action === 'Abrir Caixa') {
            state.caixaAberto = true;
            state.turnoId = Math.floor(Math.random() * 1000); // Simulated shift ID
            showMessage('Caixa aberto com sucesso', 'success');
          } else {
            state.caixaAberto = false;
            state.turnoId = null;
            showMessage('Caixa fechado com sucesso', 'success');
          }
          
          updateCashRegisterUI();
          hideLoader();
          DOM.caixaModal.style.display = 'none';
        }, 1000);
      }

      // Update cash register UI
      function updateCashRegisterUI() {
        const caixaStatus = document.querySelector('#caixa-section');
        if (state.caixaAberto) {
          caixaStatus.className = 'caixa-status caixa-aberta';
          document.querySelector('#abrir-caixa').style.display = 'none';
          document.querySelector('#fechar-caixa').style.display = 'block';
        } else {
          caixaStatus.className = 'caixa-status caixa-fechada';
          document.querySelector('#abrir-caixa').style.display = 'block';
          document.querySelector('#fechar-caixa').style.display = 'none';
        }
      }

      // Update product price when selected
      function updateProductPrice() {
        const selected = DOM.produtoVenda.options[DOM.produtoVenda.selectedIndex];
        if (selected && selected.value) {
          DOM.precoUnitario.value = parseFloat(selected.dataset.preco).toFixed(2);
        } else {
          DOM.precoUnitario.value = '0.00';
        }
      }

      // Add product to sale
      function addProductToSale() {
        const produtoId = DOM.produtoVenda.value;
        const quantidade = parseInt(DOM.quantidadeVenda.value) || 1;
        const precoUnitario = parseFloat(DOM.precoUnitario.value) || 0;
        
        if (!produtoId) {
          showMessage('Selecione um produto', 'error', 'venda');
          return;
        }
        
        if (quantidade < 1) {
          showMessage('Quantidade inválida', 'error', 'venda');
          return;
        }
        
        const selected = DOM.produtoVenda.options[DOM.produtoVenda.selectedIndex];
        const produtoNome = selected.text.split(' - ')[0];
        
        const item = {
          id: produtoId,
          nome: produtoNome,
          quantidade: quantidade,
          precoUnitario: precoUnitario,
          total: quantidade * precoUnitario
        };
        
        state.vendas.push(item);
        updateSalesTable();
        updateSaleSummary();
        
        // Reset form
        DOM.produtoVenda.value = '';
        DOM.quantidadeVenda.value = '1';
        DOM.precoUnitario.value = '0.00';
      }

      // Remove product from sale
      function removeProductFromSale(index) {
        if (index < 0 || index >= state.vendas.length) return;
        
        state.vendas.splice(index, 1);
        updateSalesTable();
        updateSaleSummary();
      }

      // Update sales table
      function updateSalesTable() {
        const tbody = DOM.tabelaVendas.querySelector('tbody');
        tbody.innerHTML = '';
        
        state.vendas.forEach((item, index) => {
          const row = document.createElement('tr');
          row.innerHTML = `
            <td>${item.nome}</td>
            <td>${item.quantidade}</td>
            <td>${item.precoUnitario.toFixed(2)} MZN</td>
            <td>${item.total.toFixed(2)} MZN</td>
            <td>
              <button class="btn btn-danger btn-sm" data-index="${index}">
                <i class="fas fa-trash"></i>
              </button>
            </td>
          `;
          
          row.querySelector('button').addEventListener('click', () => removeProductFromSale(index));
          tbody.appendChild(row);
        });
        
        DOM.limparVendaBtn.disabled = state.vendas.length === 0;
        DOM.finalizarVendaBtn.disabled = state.vendas.length === 0;
      }

      // Update sale summary
      function updateSaleSummary() {
        const total = state.vendas.reduce((sum, item) => sum + item.total, 0);
        DOM.totalVenda.textContent = total.toFixed(2);
        
        // Auto calculate change if payment is cash
        if (state.formaPagamento === 'dinheiro' && DOM.valorPago.value) {
          calculateChange();
        }
      }

      // Select payment method
      function selectPaymentMethod(method) {
        state.formaPagamento = method;
        DOM.formaPagamento.value = method;
        
        DOM.paymentMethods.forEach(el => {
          if (el.dataset.value === method) {
            el.classList.add('active');
          } else {
            el.classList.remove('active');
          }
        });
        
        // Auto calculate change if payment is cash
        if (method === 'dinheiro' && DOM.valorPago.value) {
          calculateChange();
        } else {
          DOM.troco.value = '0.00';
        }
      }

      // Calculate change
      function calculateChange() {
        const total = state.vendas.reduce((sum, item) => sum + item.total, 0);
        const valorPago = parseFloat(DOM.valorPago.value) || 0;
        const troco = valorPago - total;
        
        DOM.troco.value = troco > 0 ? troco.toFixed(2) : '0.00';
      }

      // Finalize sale
      function finalizeSale() {
        if (state.vendas.length === 0) {
          showMessage('Adicione itens à venda', 'error', 'venda');
          return;
        }
        
        if (!state.caixaAberto) {
          showMessage('Caixa fechado. Abra o caixa para registrar vendas.', 'error', 'venda');
          return;
        }
        
        const total = state.vendas.reduce((sum, item) => sum + item.total, 0);
        const valorPago = parseFloat(DOM.valorPago.value) || 0;
        const observacoes = DOM.observacoesPagamento.value.trim();
        
        // Validação para pagamento em dinheiro
        if (state.formaPagamento === 'dinheiro' && valorPago < total) {
          showMessage('Valor pago insuficiente', 'error', 'venda');
          return;
        }
        
        // Preparar dados do cliente
        const clienteNome = DOM.clienteNome.value.trim() || 
                          (state.clienteSelecionado?.nome || 'Cliente Anônimo');
        const clienteTelefone = DOM.clienteTelefone.value.trim() || 
                              state.clienteSelecionado?.telefone || '';
        const clienteId = state.clienteSelecionado?.id || null;
        
        showLoader();
        
        // Simular envio para o servidor
        setTimeout(() => {
          // Sucesso (80% de chance para demonstração)
          const success = Math.random() > 0.2;
          
          if (success) {
            showMessage('Venda registrada com sucesso!', 'success', 'venda');
            
            // Resetar formulário
            state.vendas = [];
            updateSalesTable();
            updateSaleSummary();
            DOM.clienteSelect.value = '';
            DOM.clienteNome.value = '';
            DOM.clienteTelefone.value = '';
            DOM.pedidoSelect.value = '';
            DOM.valorPago.value = '';
            DOM.troco.value = '0.00';
            DOM.observacoesPagamento.value = '';
            state.clienteSelecionado = null;
          } else {
            showMessage('Erro ao registrar venda', 'error', 'venda');
          }
          
          hideLoader();
        }, 1000);
      }

      // Setup event listeners
      function setupEventListeners() {
        // Pedidos section
        if (DOM.selectMesa) {
          DOM.selectMesa.addEventListener('change', fillMesaFields);
        }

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

        if (DOM.formEnviarPedido) {
          DOM.formEnviarPedido.addEventListener('submit', submitOrder);
        }

        if (DOM.themeToggle) {
          DOM.themeToggle.addEventListener('change', toggleTheme);
        }

        if (DOM.pedidoStatus) {
          DOM.pedidoStatus.addEventListener('change', (e) => {
            state.currentStatus = e.target.value;
          });
        }

        // Caixa section
        if (DOM.abrirCaixaBtn) {
          DOM.abrirCaixaBtn.addEventListener('click', openCashRegister);
        }

        if (DOM.fecharCaixaBtn) {
          DOM.fecharCaixaBtn.addEventListener('click', closeCashRegister);
        }

        if (DOM.confirmarCaixaBtn) {
          DOM.confirmarCaixaBtn.addEventListener('click', confirmCashRegisterAction);
        }

        if (DOM.cancelarCaixaBtn) {
          DOM.cancelarCaixaBtn.addEventListener('click', () => {
            DOM.caixaModal.style.display = 'none';
          });
        }

        // Vendas section
        if (DOM.produtoVenda) {
          DOM.produtoVenda.addEventListener('change', updateProductPrice);
        }

        if (DOM.adicionarVendaBtn) {
          DOM.adicionarVendaBtn.addEventListener('click', addProductToSale);
        }

        if (DOM.limparVendaBtn) {
          DOM.limparVendaBtn.addEventListener('click', () => {
            state.vendas = [];
            updateSalesTable();
            updateSaleSummary();
          });
        }

        // Cliente select change
        if (DOM.clienteSelect) {
          DOM.clienteSelect.addEventListener('change', function() {
            const selected = this.options[this.selectedIndex];
            
            if (selected.value === 'anonimo') {
              DOM.clienteNome.value = '';
              DOM.clienteTelefone.value = '';
              state.clienteSelecionado = {
                id: null,
                nome: 'Cliente Anônimo',
                telefone: ''
              };
            } else if (selected.value) {
              DOM.clienteNome.value = selected.text.split(' (')[0];
              DOM.clienteTelefone.value = selected.dataset.telefone || '';
              state.clienteSelecionado = {
                id: selected.value,
                nome: selected.text.split(' (')[0],
                telefone: selected.dataset.telefone || '',
                email: selected.dataset.email || ''
              };
            }
          });
        }

        // Pedido select change
        if (DOM.pedidoSelect) {
          DOM.pedidoSelect.addEventListener('change', function() {
            const selected = this.options[this.selectedIndex];
            
            if (selected.value) {
              // Preenche automaticamente o cliente se existir no pedido
              if (selected.dataset.cliente) {
                DOM.clienteNome.value = selected.dataset.cliente;
                state.clienteSelecionado = {
                  id: null,
                  nome: selected.dataset.cliente,
                  telefone: ''
                };
              }
              
              // Adiciona o valor do pedido à venda
              const valorPedido = parseFloat(selected.dataset.valor) || 0;
              if (valorPedido > 0) {
                state.vendas = [{
                  id: 'pedido_' + selected.value,
                  nome: 'Pedido #' + selected.value,
                  quantidade: 1,
                  precoUnitario: valorPedido,
                  total: valorPedido
                }];
                
                updateSalesTable();
                updateSaleSummary();
              }
            }
          });
        }

        DOM.paymentMethods.forEach(method => {
          method.addEventListener('click', () => {
            selectPaymentMethod(method.dataset.value);
          });
        });

        if (DOM.valorPago) {
          DOM.valorPago.addEventListener('input', () => {
            if (state.formaPagamento === 'dinheiro') {
              calculateChange();
            }
          });
        }

        if (DOM.finalizarVendaBtn) {
          DOM.finalizarVendaBtn.addEventListener('click', finalizeSale);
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