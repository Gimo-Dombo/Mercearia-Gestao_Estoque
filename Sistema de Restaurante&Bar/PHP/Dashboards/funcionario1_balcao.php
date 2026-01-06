<?php
/* ============================================================================
 * INICIALIZAÇÃO E SEGURANÇA
 * ========================================================================== */
session_start();
require __DIR__ . '/../Conexao-e-Acesso-Seguranca/conexao.php';

// Verificação de autenticação
if (!isset($_SESSION['usuario_id'])) {
    header('Location: /login.php');
    exit();
}

$uid = (int)$_SESSION['usuario_id'];

// Verificação de nível de acesso
$niveisPermitidos = ['funcionario-balcao', 'gerente', 'admin'];
$stmt = $mysqli->prepare("SELECT id, nome, nivel_acesso FROM usuarios WHERE id = ?");
$stmt->bind_param('i', $uid);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

/* if (!$user || !in_array($user['nivel_acesso'], $niveisPermitidos)) {
    header('Location: /acesso-negado.php');
    exit();
} */

/* ============================================================================
 * FUNÇÕES AUXILIARES
 * ========================================================================== */
function sanitizeInput($data) {
    if (is_array($data)) {
        return array_map('sanitizeInput', $data);
    }
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

function executeQuery($mysqli, $sql, $params = []) {
    $stmt = $mysqli->prepare($sql);
    if (!$stmt) return false;
    
    if (!empty($params)) {
        $types = '';
        foreach ($params as $param) {
            if (is_int($param)) $types .= 'i';
            elseif (is_double($param)) $types .= 'd';
            else $types .= 's';
        }
        $stmt->bind_param($types, ...$params);
    }
    
    if (!$stmt->execute()) return false;
    return $stmt->get_result();
}

/* ============================================================================
 * CONSULTAS AO BANCO DE DADOS
 * ========================================================================== */
// Turno atual
$turno_aberto = null;
$stmt = $mysqli->prepare("SELECT * FROM turnos_caixa WHERE usuario_id = ? AND data_fechamento IS NULL ORDER BY data_abertura DESC LIMIT 1");
$stmt->bind_param('i', $uid);
$stmt->execute();
$turno_aberto = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Mesas ativas
$mesas = [];
$stmt = $mysqli->prepare("SELECT id, numero, nome, capacidade, localizacao, status FROM mesas WHERE ativa = 1 ORDER BY numero");
$stmt->execute();
$mesas = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Cardápio do bar
$bebidas = [];
$stmt = $mysqli->prepare("SELECT id, nome, preco, categoria FROM cardapio_bar WHERE ativo = 1 ORDER BY nome");
$stmt->execute();
$bebidas = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Cardápio do dia
$pratos = [];
$stmt = $mysqli->prepare("SELECT id, nome, preco, categoria FROM cardapio_dia WHERE ativo = 1 AND disponivel = 1 ORDER BY nome");
$stmt->execute();
$pratos = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Clientes ativos
$clientes = [];
$stmt = $mysqli->prepare("SELECT id, nome, telefone FROM clientes WHERE ativo = 1 ORDER BY nome");
$stmt->execute();
$clientes = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Produtos ativos
$produtos = [];
$stmt = $mysqli->prepare("SELECT id_produto, nome_produto, preco FROM produtos WHERE ativo = 1 ORDER BY nome_produto");
$stmt->execute();
$produtos = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Pedidos pendentes
$pedidos_pendentes = [];
$sql = "SELECT p.id, p.nome_cliente, p.valor_total, p.status, 
        p.data_pedido, p.codigo_pedido, p.mesa_numero,
        c.nome as cliente_nome, c.telefone as cliente_telefone
        FROM pedidos p
        LEFT JOIN clientes c ON p.cliente_id = c.id
        WHERE p.status IN ('pendente', 'confirmado') 
        AND p.valor_pago IS NULL
        ORDER BY p.data_pedido DESC";
$result = $mysqli->query($sql);
$pedidos_pendentes = $result->fetch_all(MYSQLI_ASSOC);

// Configurações
$statusPedidos = ['pendente', 'pago', 'cancelado', 'preparando', 'confirmado', 'pronto'];
$theme = isset($_COOKIE['theme']) ? sanitizeInput($_COOKIE['theme']) : 'light';

// Fechar conexão
$mysqli->close();
?>
<!DOCTYPE html>
<html lang="pt-BR" data-theme="<?= $theme ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard - <?= sanitizeInput($user['nome']) ?></title>
  <link rel="stylesheet" href="../../CSS/balcao2.css">
  <link rel="stylesheet" href="../../CSS/admin1.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
  <style>
    /* Estilos adicionais para melhorar a responsividade */
    @media (max-width: 768px) {
      .sidebar {
        width: 70px;
        overflow: hidden;
      }
      .sidebar .title {
        display: none;
      }
      .main-content {
        margin-left: 70px;
      }
      .form-row {
        flex-direction: column;
      }
      .form-group {
        width: 100%;
        margin-bottom: 10px;
      }
    }
    
    /* Efeitos visuais */
    .fade-in {
      animation: fadeIn 0.3s ease-in;
    }
    @keyframes fadeIn {
      from { opacity: 0; transform: translateY(10px); }
      to { opacity: 1; transform: translateY(0); }
    }
    
    /* Temas */
    [data-theme="dark"] {
      --bg-color: #1a1a1a;
      --text-color: #f0f0f0;
      --primary-color: #4a6fa5;
      --secondary-color: #333;
      --card-bg: #2d2d2d;
    }
    [data-theme="light"] {
      --bg-color: #f5f5f5;
      --text-color: #333;
      --primary-color: #4a6fa5;
      --secondary-color: #ddd;
      --card-bg: #fff;
    }
    body {
      background-color: var(--bg-color);
      color: var(--text-color);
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
        <li><a href="../Dashboards/funcionario_balcao.php" class="active" aria-current="page"><i class="fas fa-home"></i> <span class="nav-text">Dashboard</span></a></li>
        <li><a href="#pedidos-section"><i class="fas fa-clipboard-list"></i> <span class="nav-text">Pedidos</span></a></li>
        <li><a href="#vendas-section"><i class="fas fa-cash-register"></i> <span class="nav-text">Vendas</span></a></li>
        <li><a href="#caixa-section"><i class="fas fa-calculator"></i> <span class="nav-text">Caixa</span></a></li>
        <li><a href="#"><i class="fas fa-users"></i> <span class="nav-text">Funcionários</span></a></li>
        <li><a href="#"><i class="fas fa-utensils"></i> <span class="nav-text">Produtos</span></a></li>
        <li><a href="../API/relatorios/relatorio_pedidos.php"><i class="fas fa-chart-bar"></i> <span class="nav-text">Relatórios</span></a></li>
        <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> <span class="nav-text">Sair</span></a></li>
      </ul>
    </nav>
    <div class="theme-toggle">
      <label class="switch">
        <input type="checkbox" id="themeToggle" aria-label="Alternar tema escuro">
        <span class="slider"></span>
      </label>
      <span class="theme-label">Tema Escuro</span>
    </div>
  </div>

  <canvas id="bgEffect" aria-hidden="true"></canvas>

  <main class="main-content">
    <h1>Bem-vindo, <span id="nome-usuario"><?= sanitizeInput($user['nome']) ?></span></h1>

    <!-- Seção de Caixa -->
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
                data-nome="<?= sanitizeInput($mesa['nome']) ?>"
                data-numero="<?= (int)$mesa['numero'] ?>"
                data-capacidade="<?= (int)$mesa['capacidade'] ?>"
                data-localizacao="<?= sanitizeInput($mesa['localizacao']) ?>"
                data-status="<?= sanitizeInput($mesa['status']) ?>">
                <?= (int)$mesa['numero'] ?> - <?= sanitizeInput($mesa['nome']) ?> 
                (Capacidade: <?= (int)$mesa['capacidade'] ?>, <?= sanitizeInput($mesa['localizacao']) ?>)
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
                <option value="<?= (int)$prato['id'] ?>" data-preco="<?= (float)$prato['preco'] ?>" data-categoria="<?= sanitizeInput($prato['categoria']) ?>">
                  <?= sanitizeInput($prato['nome']) ?> - <?= number_format($prato['preco'], 2, ',', '.') ?> MZN
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-group">
            <label for="selectUpdateBar">Selecione uma Bebida:</label>
            <select id="selectUpdateBar" name="bebida" aria-label="Selecionar bebida do bar">
              <option value="" disabled selected>Selecione uma bebida</option>
              <?php foreach ($bebidas as $bebida): ?>
                <option value="<?= (int)$bebida['id'] ?>"
                  data-preco="<?= (float)$bebida['preco'] ?>"
                  data-categoria="<?= sanitizeInput($bebida['categoria']) ?>">
                  <?= sanitizeInput($bebida['nome']) ?> - <?= number_format($bebida['preco'], 2, ',', '.') ?> MZN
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
              <option value="<?= (int)$produto['id_produto'] ?>" data-preco="<?= (float)$produto['preco'] ?>">
                <?= sanitizeInput($produto['nome_produto']) ?> - <?= number_format($produto['preco'], 2, ',', '.') ?> MZN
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
              <option value="<?= sanitizeInput($status) ?>" <?= $status === 'pendente' ? 'selected' : '' ?>>
                <?= ucfirst(sanitizeInput($status)) ?>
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
              <option value="<?= (int)$cliente['id'] ?>" 
                data-telefone="<?= sanitizeInput($cliente['telefone'] ?? '') ?>"
                data-email="<?= sanitizeInput($cliente['email'] ?? '') ?>">
                <?= sanitizeInput($cliente['nome']) ?> 
                (<?= sanitizeInput($cliente['telefone'] ?? 'Sem telefone') ?>)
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
            <option value="<?= (int)$pedido['id'] ?>" 
              data-valor="<?= (float)$pedido['valor_total'] ?>"
              data-cliente="<?= sanitizeInput($pedido['nome_cliente'] ?? $pedido['cliente_nome'] ?? '') ?>"
              data-mesa="<?= (int)($pedido['mesa_numero'] ?? 0) ?>">
              Pedido #<?= sanitizeInput($pedido['codigo_pedido']) ?> - 
              <?= sanitizeInput($pedido['nome_cliente'] ?? $pedido['cliente_nome'] ?? 'Cliente não identificado') ?> - 
              <?= number_format($pedido['valor_total'], 2, ',', '.') ?> MZN
              <?= $pedido['mesa_numero'] ? '(Mesa ' . (int)$pedido['mesa_numero'] . ')' : '' ?>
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
              <option value="<?= (int)$produto['id_produto'] ?>" data-preco="<?= (float)$produto['preco'] ?>">
                <?= sanitizeInput($produto['nome_produto']) ?> - <?= number_format($produto['preco'], 2, ',', '.') ?> MZN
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
  // ==========================================================================
  // RESTAURANTE APP - LÓGICA PRINCIPAL
  // ==========================================================================
  const RestauranteApp = (function() {
      // Estado da aplicação
      const state = {
          pedidos: [],
          pratos: <?= json_encode(array_map(function($item) {
              return [
                  'id' => (int)$item['id'],
                  'nome' => sanitizeInput($item['nome']),
                  'preco' => (float)$item['preco'],
                  'categoria' => sanitizeInput($item['categoria'])
              ];
          }, $pratos)) ?>,
          bebidas: <?= json_encode(array_map(function($item) {
              return [
                  'id' => (int)$item['id'],
                  'nome' => sanitizeInput($item['nome']),
                  'preco' => (float)$item['preco'],
                  'categoria' => sanitizeInput($item['categoria'])
              ];
          }, $bebidas)) ?>,
          produtos: <?= json_encode(array_map(function($item) {
              return [
                  'id_produto' => (int)$item['id_produto'],
                  'nome_produto' => sanitizeInput($item['nome_produto']),
                  'preco' => (float)$item['preco']
              ];
          }, $produtos)) ?>,
          mesaSelecionada: null,
          usuario_id: <?= $uid ?>,
          theme: "<?= $theme ?>",
          statusPedidos: <?= json_encode($statusPedidos) ?>,
          currentStatus: 'pendente',
          caixaAberto: <?= $turno_aberto ? 'true' : 'false' ?>,
          turnoId: <?= $turno_aberto ? $turno_aberto['id'] : 'null' ?>,
          vendas: [],
          clienteSelecionado: null,
          formaPagamento: 'dinheiro'
      };

      // Cache de elementos DOM
      const DOM = {
          selectMesa: document.getElementById('mesa'),
          mesaNome: document.getElementById('mesa_nome'),
          mesaNumero: document.getElementById('mesa_numero'),
          mesaCapacidade: document.getElementById('mesa_capacidade'),
          mesaLocalizacao: document.getElementById('mesa_localizacao'),
          mesaStatus: document.getElementById('mesa_status'),
          selectPrato: document.getElementById('selectUpdateCardapio'),
          selectBebida: document.getElementById('selectUpdateBar'),
          produtoOpcional: document.getElementById('produto_opcional'),
          tabelaPedidos: document.getElementById('tabelaPedidos'),
          formEnviarPedido: document.getElementById('formEnviarPedido'),
          totalItens: document.getElementById('totalItens'),
          precoTotal: document.getElementById('precoTotal'),
          precoTotalFooter: document.getElementById('precoTotalFooter'),
          dadosPedido: document.getElementById('dados_pedido'),
          mensagemPedido: document.getElementById('mensagem_pedido'),
          themeToggle: document.getElementById('themeToggle'),
          adicionarPedidoBtn: document.getElementById('adicionarPedido'),
          removerPedidoBtn: document.getElementById('removerPedido'),
          limparPedidoBtn: document.getElementById('limparPedido'),
          enviarPedidoBtn: document.querySelector('#formEnviarPedido button[type="submit"]'),
          pedidoStatus: document.getElementById('pedido_status'),
          abrirCaixaBtn: document.getElementById('abrir-caixa'),
          fecharCaixaBtn: document.getElementById('fechar-caixa'),
          caixaModal: document.getElementById('caixa-modal'),
          valorCaixa: document.getElementById('valor-caixa'),
          confirmarCaixaBtn: document.getElementById('confirmar-caixa'),
          cancelarCaixaBtn: document.getElementById('cancelar-caixa'),
          produtoVenda: document.getElementById('produto-venda'),
          quantidadeVenda: document.getElementById('quantidade-venda'),
          precoUnitario: document.getElementById('preco-unitario'),
          adicionarVendaBtn: document.getElementById('adicionar-venda'),
          limparVendaBtn: document.getElementById('limpar-venda'),
          tabelaVendas: document.getElementById('tabela-vendas'),
          totalVenda: document.getElementById('total-venda'),
          clienteSelect: document.getElementById('cliente-select'),
          clienteNome: document.getElementById('cliente-nome'),
          clienteTelefone: document.getElementById('cliente-telefone'),
          pedidoSelect: document.getElementById('pedido-select'),
          paymentMethods: document.querySelectorAll('.payment-method'),
          formaPagamento: document.getElementById('forma-pagamento'),
          valorPago: document.getElementById('valor-pago'),
          troco: document.getElementById('troco'),
          observacoesPagamento: document.getElementById('observacoes-pagamento'),
          finalizarVendaBtn: document.getElementById('finalizar-venda'),
          mensagemVenda: document.getElementById('mensagem-venda')
      };

      // ======================================================================
      // FUNÇÕES PRINCIPAIS
      // ======================================================================

      /**
       * Inicializa a aplicação
       */
      function init() {
          cacheDOM();
          setupEventListeners();
          applyTheme(state.theme);
          setupCanvasEffect();
      }

      /**
       * Preenche os campos da mesa quando selecionada
       */
      function fillMesaFields() {
          const selectedOption = DOM.selectMesa.options[DOM.selectMesa.selectedIndex];
          
          if (!selectedOption || !selectedOption.value) {
              resetMesaFields();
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

      /**
       * Reseta os campos da mesa
       */
      function resetMesaFields() {
          DOM.mesaNome.value = '';
          DOM.mesaNumero.value = '';
          DOM.mesaCapacidade.value = '';
          DOM.mesaLocalizacao.value = '';
          DOM.mesaStatus.value = '';
          state.mesaSelecionada = null;
      }

      /**
       * Adiciona um novo pedido
       */
      function addOrder() {
          if (!validateOrder()) return;
          
          const newOrder = createOrder();
          state.pedidos.push(newOrder);
          
          updateUI();
          showMessage('Item adicionado ao pedido', 'success');
      }

      /**
       * Valida os dados do pedido antes de adicionar
       */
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

      /**
       * Cria um objeto de pedido com os dados atuais
       */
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

          // Adiciona prato se selecionado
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

          // Adiciona bebida se selecionado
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

          // Adiciona produto opcional se selecionado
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

      /**
       * Remove um pedido pelo índice
       */
      function removeOrder(index) {
          if (index < 0 || index >= state.pedidos.length) return;
          
          state.pedidos.splice(index, 1);
          updateUI();
          showMessage('Item removido do pedido', 'success');
      }

      /**
       * Limpa todos os pedidos
       */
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

      /**
       * Atualiza a interface do usuário
       */
      function updateUI() {
          updateOrdersTable();
          updateOrderSummary();
          toggleButtonsState();
      }

      /**
       * Atualiza a tabela de pedidos
       */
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
              
              // Adiciona event listeners aos botões de ação
              const buttons = row.querySelectorAll('button');
              buttons[0].addEventListener('click', () => removeOrder(index));
              buttons[1].addEventListener('click', () => editOrder(index));
              buttons[2].addEventListener('click', () => confirmOrder(index));
              
              tbody.appendChild(row);
          });
      }

      /**
       * Edita um pedido existente
       */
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
          
          // Remove o pedido editado
          state.pedidos.splice(index, 1);
          
          updateUI();
          showMessage('Pedido pronto para edição', 'success');
      }

      /**
       * Confirma um pedido
       */
      function confirmOrder(index) {
          if (index < 0 || index >= state.pedidos.length) return;
          
          state.pedidos[index].status = 'confirmado';
          updateUI();
          showMessage('Pedido confirmado com sucesso', 'success');
      }

      /**
       * Atualiza o resumo do pedido
       */
      function updateOrderSummary() {
          const totalItems = state.pedidos.length;
          const totalPrice = state.pedidos.reduce((sum, pedido) => sum + pedido.preco, 0);
          
          DOM.totalItens.textContent = totalItems;
          DOM.precoTotal.textContent = totalPrice.toFixed(2) + ' MZN';
          DOM.precoTotalFooter.textContent = totalPrice.toFixed(2) + ' MZN';
          DOM.dadosPedido.value = JSON.stringify(state.pedidos);
      }

      /**
       * Atualiza o estado dos botões
       */
      function toggleButtonsState() {
          const hasOrders = state.pedidos.length > 0;
          
          if (DOM.removerPedidoBtn) DOM.removerPedidoBtn.disabled = !hasOrders;
          if (DOM.limparPedidoBtn) DOM.limparPedidoBtn.disabled = !hasOrders;
          if (DOM.enviarPedidoBtn) DOM.enviarPedidoBtn.disabled = !hasOrders;
      }

      /**
       * Envia o pedido para o servidor
       */
      async function submitOrder(event) {
          event.preventDefault();
          
          if (state.pedidos.length === 0) {
              showMessage('Adicione itens ao pedido antes de enviar', 'error');
              return;
          }

          showLoader();
          
          try {
              // Simulação de envio para o servidor
              const formData = new FormData(DOM.formEnviarPedido);
              const response = await fetch('php/salvar_pedidos.php', {
                  method: 'POST',
                  body: formData
              });
              
              if (!response.ok) throw new Error('Erro ao enviar pedido');
              
              const result = await response.json();
              
              if (result.success) {
                  showMessage('Pedido enviado com sucesso!', 'success');
                  resetForm();
              } else {
                  throw new Error(result.message || 'Erro ao processar pedido');
              }
          } catch (error) {
              console.error('Error:', error);
              showMessage(error.message || 'Erro ao enviar pedido', 'error');
          } finally {
              hideLoader();
          }
      }

      /**
       * Reseta o formulário após envio
       */
      function resetForm() {
          state.pedidos = [];
          updateUI();
          document.getElementById('formPedido').reset();
          resetMesaFields();
          DOM.pedidoStatus.value = 'pendente';
          state.currentStatus = 'pendente';
      }

      /**
       * Mostra uma mensagem para o usuário
       */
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

      /**
       * Mostra um modal de confirmação
       */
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

      /**
       * Mostra o indicador de carregamento
       */
      function showLoader() {
          const loader = document.createElement('div');
          loader.className = 'fullscreen-loader';
          loader.innerHTML = '<div class="loader-spinner"></div>';
          document.body.appendChild(loader);
      }

      /**
       * Esconde o indicador de carregamento
       */
      function hideLoader() {
          const loader = document.querySelector('.fullscreen-loader');
          if (loader) loader.remove();
      }

      /**
       * Alterna entre temas claro/escuro
       */
      function toggleTheme() {
          const newTheme = state.theme === 'light' ? 'dark' : 'light';
          applyTheme(newTheme);
          document.cookie = `theme=${newTheme}; path=/; max-age=31536000; SameSite=Lax`;
          state.theme = newTheme;
      }

      /**
       * Aplica o tema selecionado
       */
      function applyTheme(theme) {
          document.documentElement.setAttribute('data-theme', theme);
          if (DOM.themeToggle) {
              DOM.themeToggle.checked = theme === 'dark';
          }
      }

      /**
       * Configura o efeito de fundo do canvas
       */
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

          // Lidar com mudanças de visibilidade
          document.addEventListener('visibilitychange', () => {
              document.visibilityState === 'visible' ? startAnimation() : stopAnimation();
          });

          // Lidar com redimensionamento
          window.addEventListener('resize', () => {
              resizeCanvas();
          });

          startAnimation();
      }

      /**
       * Abre o caixa
       */
      function openCashRegister() {
          DOM.caixaModal.style.display = 'flex';
          document.querySelector('#modal-caixa-title').textContent = 'Abrir Caixa';
          DOM.valorCaixa.value = '0.00';
      }

      /**
       * Fecha o caixa
       */
      function closeCashRegister() {
          DOM.caixaModal.style.display = 'flex';
          document.querySelector('#modal-caixa-title').textContent = 'Fechar Caixa';
          DOM.valorCaixa.value = '0.00';
      }

      /**
       * Confirma ação de abertura/fechamento de caixa
       */
      function confirmCashRegisterAction() {
          const valor = parseFloat(DOM.valorCaixa.value);
          if (isNaN(valor)) {
              showMessage('Valor inválido', 'error');
              return;
          }

          const action = document.querySelector('#modal-caixa-title').textContent;
          
          showLoader();
          
          // Simular chamada à API
          setTimeout(() => {
              if (action === 'Abrir Caixa') {
                  state.caixaAberto = true;
                  state.turnoId = Math.floor(Math.random() * 1000); // ID de turno simulado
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

      /**
       * Atualiza a UI do caixa
       */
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

      /**
       * Atualiza o preço do produto quando selecionado
       */
      function updateProductPrice() {
          const selected = DOM.produtoVenda.options[DOM.produtoVenda.selectedIndex];
          if (selected && selected.value) {
              DOM.precoUnitario.value = parseFloat(selected.dataset.preco).toFixed(2);
          } else {
              DOM.precoUnitario.value = '0.00';
          }
      }

      /**
       * Adiciona produto à venda
       */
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
          
          // Resetar formulário
          DOM.produtoVenda.value = '';
          DOM.quantidadeVenda.value = '1';
          DOM.precoUnitario.value = '0.00';
      }

      /**
       * Remove produto da venda
       */
      function removeProductFromSale(index) {
          if (index < 0 || index >= state.vendas.length) return;
          
          state.vendas.splice(index, 1);
          updateSalesTable();
          updateSaleSummary();
      }

      /**
       * Atualiza tabela de vendas
       */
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

      /**
       * Atualiza resumo da venda
       */
      function updateSaleSummary() {
          const total = state.vendas.reduce((sum, item) => sum + item.total, 0);
          DOM.totalVenda.textContent = total.toFixed(2);
          
          // Calcular troco automaticamente se pagamento for em dinheiro
          if (state.formaPagamento === 'dinheiro' && DOM.valorPago.value) {
              calculateChange();
          }
      }

      /**
       * Seleciona método de pagamento
       */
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
          
          // Calcular troco automaticamente se pagamento for em dinheiro
          if (method === 'dinheiro' && DOM.valorPago.value) {
              calculateChange();
          } else {
              DOM.troco.value = '0.00';
          }
      }

      /**
       * Calcula o troco
       */
      function calculateChange() {
          const total = state.vendas.reduce((sum, item) => sum + item.total, 0);
          const valorPago = parseFloat(DOM.valorPago.value) || 0;
          const troco = valorPago - total;
          
          DOM.troco.value = troco > 0 ? troco.toFixed(2) : '0.00';
      }

      /**
       * Finaliza a venda
       */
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

      /**
       * Configura os event listeners
       */
      function setupEventListeners() {
          // Pedidos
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

          // Caixa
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

          // Vendas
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

          // Cliente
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

          // Pedido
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

          // Métodos de pagamento
          DOM.paymentMethods.forEach(method => {
              method.addEventListener('click', () => {
                  selectPaymentMethod(method.dataset.value);
              });
          });

          // Valor pago
          if (DOM.valorPago) {
              DOM.valorPago.addEventListener('input', () => {
                  if (state.formaPagamento === 'dinheiro') {
                      calculateChange();
                  }
              });
          }

          // Finalizar venda
          if (DOM.finalizarVendaBtn) {
              DOM.finalizarVendaBtn.addEventListener('click', finalizeSale);
          }

          // Menu mobile
          const menuToggle = document.createElement('button');
          menuToggle.className = 'menu-toggle';
          menuToggle.innerHTML = '<i class="fas fa-bars"></i>';
          menuToggle.setAttribute('aria-label', 'Alternar menu');
          menuToggle.addEventListener('click', () => {
              document.querySelector('.sidebar')?.classList.toggle('active');
          });
          document.body.appendChild(menuToggle);
      }

      // API Pública
      return {
          init,
          fillMesaFields,
          removeOrder,
          toggleTheme
      };
  })();

  // Inicializar quando o DOM estiver pronto
  if (document.readyState !== 'loading') {
      RestauranteApp.init();
  } else {
      document.addEventListener('DOMContentLoaded', () => RestauranteApp.init());
  }
  </script>
</body>
</html>