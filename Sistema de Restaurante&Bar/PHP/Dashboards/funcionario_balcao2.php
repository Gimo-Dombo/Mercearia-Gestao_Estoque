<?php
// Inicia a sessão e verifica autenticação
session_start();

// Configuração do banco de dados
require __DIR__ . '/../Conexao-e-Acesso-Seguranca/conexao.php';
// require __DIR__ . '/../../../acesso.php';

// Verifica acesso do usuário
// verificar_acesso(['funcionario-balcao']);

// Se este arquivo for chamado via AJAX esperando JSON, envie JSON e pare a execução
if (
    (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') ||
    (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false)
) {
    header('Content-Type: application/json; charset=utf-8');

    // Exemplo: envie um status de erro se não autenticado
    if (!isset($_SESSION['usuario_id'])) {
        echo json_encode(['success' => false, 'message' => 'Usuário não autenticado']);
        exit;
    }

    // Aqui você pode retornar dados reais em JSON conforme necessário
    // Exemplo: retornar produtos e estoque
    echo json_encode([
        'success' => true,
        'produtos' => $produtos,
        'estoque_baixo' => $estoque_baixo,
        'mensagem' => 'Dados carregados com sucesso'
    ]);
    exit;
}

// Obtém informações do usuário logado
$uid = (int)$_SESSION['usuario_id'];
$stmt = $mysqli->prepare("SELECT nome, nivel_acesso FROM usuarios WHERE id = ?");
$stmt->bind_param('i', $uid);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Verifica turno aberto
$turno_aberto = null;
$stmt = $mysqli->prepare("SELECT * FROM turnos_caixa WHERE usuario_id = ? AND data_fechamento IS NULL ORDER BY data_abertura DESC LIMIT 1");
$stmt->bind_param('i', $uid);
$stmt->execute();
$turno_aberto = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Obtém pedidos pendentes
$pedidos = [];
$stmt = $mysqli->prepare("SELECT * FROM pedidos WHERE status = 'pendente'");
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $pedidos[] = $row;
}
$stmt->close();

// Obtém mesas ativas
$mesas = [];
$stmt = $mysqli->prepare("SELECT id, numero, nome, capacidade, localizacao, status FROM mesas WHERE ativa = 1 ORDER BY numero");
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $mesas[] = $row;
}
$stmt->close();

// Obtém bebidas disponíveis
$bebidas = [];
$stmt = $mysqli->prepare("SELECT id, nome, preco, categoria FROM cardapio_bar ORDER BY nome");
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $bebidas[] = $row;
}
$stmt->close();

// Obtém pratos disponíveis
$pratos = [];
$stmt = $mysqli->prepare("SELECT id, nome, preco, categoria FROM cardapio_dia WHERE ativo = 1 AND disponivel = 1 ORDER BY nome");
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $pratos[] = $row;
}
$stmt->close();

// Obtém clientes ativos
$clientes = [];
$stmt = $mysqli->prepare("SELECT id, nome, telefone, email FROM clientes WHERE ativo = 1");
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $clientes[] = $row;
}
$stmt->close();

// Obtém produtos para venda
$produtos = [];
$stmt = $mysqli->prepare("SELECT id_produto, nome_produto, preco, estoque FROM produtos WHERE ativo = 1");
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $produtos[] = $row;
}
$stmt->close();

// Obtém pedidos pendentes para pagamento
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

// Obtém resumo de vendas do dia
$resumo_vendas = [];
$stmt = $mysqli->prepare("SELECT 
                         SUM(CASE WHEN forma_pagamento = 'dinheiro' THEN valor_total ELSE 0 END) as total_dinheiro,
                         SUM(CASE WHEN forma_pagamento = 'multicaixa' THEN valor_total ELSE 0 END) as total_multicaixa,
                         SUM(CASE WHEN forma_pagamento = 'visa' THEN valor_total ELSE 0 END) as total_visa,
                         SUM(CASE WHEN forma_pagamento = 'mastercard' THEN valor_total ELSE 0 END) as total_mastercard,
                         SUM(CASE WHEN forma_pagamento = 'transferencia' THEN valor_total ELSE 0 END) as total_transferencia,
                         SUM(CASE WHEN forma_pagamento = 'pix' THEN valor_total ELSE 0 END) as total_pix,
                         SUM(valor_total) as total_geral
                         FROM vendas 
                         WHERE DATE(data_venda) = CURDATE()");
$stmt->execute();
$resumo_vendas = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Obtém produtos com estoque baixo
$estoque_baixo = [];
$stmt = $mysqli->prepare("SELECT nome_produto, estoque FROM produtos WHERE estoque < 5 AND ativo = 1 LIMIT 5");
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $estoque_baixo[] = $row;
}
$stmt->close();

// Obtém pedidos recentes
$pedidos_recentes = [];
$stmt = $mysqli->prepare("SELECT p.codigo_pedido, p.status, p.valor_total, m.nome as mesa_nome
                         FROM pedidos p
                         LEFT JOIN mesas m ON p.mesa_id = m.id
                         ORDER BY p.data_pedido DESC LIMIT 5");
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $pedidos_recentes[] = $row;
}
$stmt->close();

// Status de pedidos permitidos
$statusPedidos = ['pendente', 'pago', 'cancelado', 'preparando', 'confirmado', 'pronto', 'entregue'];
?>

<!DOCTYPE html>
<html lang="pt-BR" data-theme="<?= isset($_COOKIE['theme']) ? htmlspecialchars($_COOKIE['theme']) : 'light' ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard - <?= htmlspecialchars($user['nome'], ENT_QUOTES, 'UTF-8') ?></title>
 
  <link rel="stylesheet" href="../../CSS/balcao3a.css">
  <link rel="stylesheet" href="../../CSS/admin1.css">

  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700&family=Montserrat:wght@300;400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
  <style>
    /* Estilos consolidados e otimizados */
    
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
        <li><a href="#pedidos-section"><i class="fas fa-clipboard-list"></i> Pedidos</a></li>
        <li><a href="#vendas-section"><i class="fas fa-cash-register"></i> Vendas</a></li>
        <li><a href="#caixa-section"><i class="fas fa-calculator"></i> Caixa</a></li>
        <li><a href="#relatorios-section"><i class="fas fa-chart-bar"></i> Relatórios</a></li>
        <li><a href="#estoque-section"><i class="fas fa-boxes"></i> Estoque</a></li>
        <li><a href="#"><i class="fas fa-users"></i> Funcionários</a></li>
        <li><a href="#"><i class="fas fa-utensils"></i> Produtos</a></li>
        <li><a href="relatorio_pedidos.php"><i class="fas fa-file-alt"></i> Relatórios Detalhados</a></li>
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

  <button class="menu-toggle" aria-label="Abrir menu"><i class="fas fa-bars"></i></button>

  <main class="main-content">
    <h1>Bem-vindo, <span id="nome-usuario"><?= htmlspecialchars($user['nome'], ENT_QUOTES, 'UTF-8') ?></span></h1>
    <p id="data-hora-atual" class="text-muted"></p>

    <!-- Alertas de estoque baixo -->
    <?php if (!empty($estoque_baixo)): ?>
    <div class="alerta-estoque">
      <h4><i class="fas fa-exclamation-triangle"></i> Atenção - Estoque Baixo</h4>
      <ul>
        <?php foreach ($estoque_baixo as $produto): ?>
          <li><?= htmlspecialchars($produto['nome_produto'], ENT_QUOTES, 'UTF-8') ?> - <?= (int)$produto['estoque'] ?> unidades</li>
        <?php endforeach; ?>
      </ul>
    </div>
    <?php endif; ?>

    <!-- Ações rápidas -->
    <div class="quick-actions">
      <div class="quick-action" onclick="RestauranteApp.abrirPedidoRapido()">
        <i class="fas fa-plus-circle"></i>
        <p>Novo Pedido</p>
      </div>
      <div class="quick-action" onclick="RestauranteApp.abrirVendaRapida()">
        <i class="fas fa-cash-register"></i>
        <p>Nova Venda</p>
      </div>
      <div class="quick-action" onclick="RestauranteApp.abrirCadastroCliente()">
        <i class="fas fa-user-plus"></i>
        <p>Novo Cliente</p>
      </div>
      <div class="quick-action" onclick="RestauranteApp.abrirRelatorioDiario()">
        <i class="fas fa-file-alt"></i>
        <p>Relatório Diário</p>
      </div>
    </div>

    <!-- Dashboard Cards -->
    <section class="dashboard-cards">
      <div class="card card-dinheiro">
        <h3 class="card-title"><i class="fas fa-money-bill-wave card-icon"></i> Dinheiro</h3>
        <p class="card-value"><?= number_format($resumo_vendas['total_dinheiro'] ?? 0, 2, ',', '.') ?> MZN</p>
      </div>
      
      <div class="card card-multicaixa">
        <h3 class="card-title"><i class="fas fa-credit-card card-icon"></i> Multicaixa</h3>
        <p class="card-value"><?= number_format($resumo_vendas['total_multicaixa'] ?? 0, 2, ',', '.') ?> MZN</p>
      </div>
      
      <div class="card card-visa">
        <h3 class="card-title"><i class="fab fa-cc-visa card-icon"></i> Visa</h3>
        <p class="card-value"><?= number_format($resumo_vendas['total_visa'] ?? 0, 2, ',', '.') ?> MZN</p>
      </div>
      
      <div class="card card-mastercard">
        <h3 class="card-title"><i class="fab fa-cc-mastercard card-icon"></i> Mastercard</h3>
        <p class="card-value"><?= number_format($resumo_vendas['total_mastercard'] ?? 0, 2, ',', '.') ?> MZN</p>
      </div>
      
      <div class="card card-transferencia">
        <h3 class="card-title"><i class="fas fa-exchange-alt card-icon"></i> Transferência</h3>
        <p class="card-value"><?= number_format($resumo_vendas['total_transferencia'] ?? 0, 2, ',', '.') ?> MZN</p>
      </div>
      
      <div class="card card-pix">
        <h3 class="card-title"><i class="fas fa-qrcode card-icon"></i> PIX</h3>
        <p class="card-value"><?= number_format($resumo_vendas['total_pix'] ?? 0, 2, ',', '.') ?> MZN</p>
      </div>
      
      <div class="card card-total">
        <h3 class="card-title"><i class="fas fa-wallet card-icon"></i> Total Hoje</h3>
        <p class="card-value"><?= number_format($resumo_vendas['total_geral'] ?? 0, 2, ',', '.') ?> MZN</p>
      </div>
    </section>

    <!-- Pedidos recentes -->
    <div class="recent-orders">
      <h3><i class="fas fa-history"></i> Pedidos Recentes</h3>
      <div class="table-responsive">
        <table class="table">
          <thead>
            <tr>
              <th>Código</th>
              <th>Mesa</th>
              <th>Valor</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($pedidos_recentes as $pedido): ?>
              <tr>
                <td><?= htmlspecialchars($pedido['codigo_pedido'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($pedido['mesa_nome'] ?? 'Balcão', ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= number_format($pedido['valor_total'], 2, ',', '.') ?> MZN</td>
                <td>
                  <div class="order-status">
                    <span class="badge badge-<?= $pedido['status'] ?>"><?= $pedido['status'] ?></span>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Caixa Status -->
    <section id="caixa-section" class="caixa-status <?= $turno_aberto ? 'caixa-aberta' : 'caixa-fechada' ?>">
      <div>
        <h3><?= $turno_aberto ? 'Caixa Aberto' : 'Caixa Fechado' ?></h3>
        <?php if ($turno_aberto): ?>
          <p>Aberto em: <?= date('d/m/Y H:i', strtotime($turno_aberto['data_abertura'])) ?></p>
          <p>Valor de abertura: <?= number_format($turno_aberto['valor_abertura'], 2, ',', '.') ?> MZN</p>
          <p>Vendas hoje: <?= number_format($resumo_vendas['total_geral'] ?? 0, 2, ',', '.') ?> MZN</p>
        <?php endif; ?>
      </div>
      <div>
        <?php if ($turno_aberto): ?>
          <button id="fechar-caixa" class="btn btn-danger"><i class="fas fa-lock"></i> Fechar Caixa</button>
          <button id="extrato-caixa" class="btn btn-info"><i class="fas fa-file-alt"></i> Extrato</button>
        <?php else: ?>
          <button id="abrir-caixa" class="btn btn-success"><i class="fas fa-lock-open"></i> Abrir Caixa</button>
        <?php endif; ?>
      </div>
    </section>

    <!-- Seção de Pedidos -->
    <section id="pedidos-section" aria-labelledby="pedido-heading">
      <h2 id="pedido-heading"><i class="fas fa-clipboard-list"></i> Registar Pedido / Atendimento</h2>
      
      <div class="comanda-digital" id="gerar-comanda">
        <i class="fas fa-qrcode"></i> Gerar Comanda Digital
      </div>
      <div id="qr-code-container" class="qr-code-container" style="display: none;"></div>
      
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
    
    <!-- Seção de Vendas -->
    <section id="vendas-section" aria-labelledby="vendas-heading">
      <h2 id="vendas-heading"><i class="fas fa-cash-register"></i> Registo de Vendas</h2>
      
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

    <!-- Seção de Relatórios -->
    <section id="relatorios-section">
      <h2><i class="fas fa-chart-bar"></i> Relatórios</h2>
      
      <div class="grafico-container">
        <h3 class="grafico-titulo"><i class="fas fa-chart-pie"></i> Vendas por Forma de Pagamento</h3>
        <canvas id="grafico-pagamentos"></canvas>
      </div>
      
      <div class="grafico-container">
        <h3 class="grafico-titulo"><i class="fas fa-chart-line"></i> Vendas por Hora</h3>
        <canvas id="grafico-vendas-hora"></canvas>
      </div>
    </section>
    
    <!-- Seção de Estoque -->
    <section id="estoque-section">
      <h2><i class="fas fa-boxes"></i> Gestão de Estoque</h2>
      
      <div class="table-responsive">
        <table class="table">
          <thead>
            <tr>
              <th>Produto</th>
              <th>Estoque Atual</th>
              <th>Estoque Mínimo</th>
              <th>Status</th>
              <th>Ações</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($produtos as $produto): 
              $is_estoque_baixo = isset($produto['estoque']) && $produto['estoque'] < 5; // Considerando 5 como estoque mínimo
            ?>
              <tr>
                <td><?= htmlspecialchars($produto['nome_produto'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= isset($produto['estoque']) ? (int)$produto['estoque'] : 0 ?></td>
                <td>5</td>
                <td>
                  <?php if ($is_estoque_baixo): ?>
                    <span class="badge badge-danger">Baixo</span>
                  <?php else: ?>
                    <span class="badge badge-success">Normal</span>
                  <?php endif; ?>
                </td>
                <td>
                  <button class="btn btn-sm btn-primary" onclick="RestauranteApp.abrirModalReposicao(<?= (int)($produto['id_produto'] ?? 0) ?>, '<?= htmlspecialchars($produto['nome_produto'] ?? '', ENT_QUOTES, 'UTF-8') ?>')">
                    <i class="fas fa-plus"></i> Repor
                  </button>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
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
  
  <!-- Modal para extrato do caixa -->
  <div class="modal-overlay" id="extrato-modal" style="display: none;">
    <div class="modal" style="max-width: 800px;">
      <div class="modal-header">
        <h3>Extrato do Caixa</h3>
        <button class="modal-close">&times;</button>
      </div>
      <div class="modal-body">
        <div id="extrato-conteudo"></div>
      </div>
      <div class="modal-footer">
        <button class="btn btn-success" id="imprimir-extrato"><i class="fas fa-print"></i> Imprimir</button>
        <button class="btn btn-secondary" id="fechar-extrato">Fechar</button>
      </div>
    </div>
  </div>
  
  <!-- Modal para reposição de estoque -->
  <div class="modal-overlay" id="reposicao-modal" style="display: none;">
    <div class="modal">
      <div class="modal-header">
        <h3 id="modal-reposicao-title">Repor Estoque</h3>
        <button class="modal-close">&times;</button>
      </div>
      <div class="modal-body">
        <p id="produto-reposicao-nome"></p>
        <div class="form-group">
          <label for="quantidade-reposicao">Quantidade a Adicionar:</label>
          <input type="number" id="quantidade-reposicao" min="1" value="1">
        </div>
        <div class="form-group">
          <label for="observacao-reposicao">Observação:</label>
          <textarea id="observacao-reposicao" rows="2"></textarea>
        </div>
      </div>
      <div class="modal-footer">
        <button class="btn btn-secondary" id="cancelar-reposicao">Cancelar</button>
        <button class="btn btn-primary" id="confirmar-reposicao">Confirmar</button>
      </div>
    </div>
  </div>

  <!-- Modal para pedido rápido -->
  <div class="modal-overlay" id="pedido-rapido-modal" style="display: none;">
    <div class="modal" style="max-width: 600px;">
      <div class="modal-header">
        <h3>Pedido Rápido</h3>
        <button class="modal-close">&times;</button>
      </div>
      <div class="modal-body">
        <div class="form-group">
          <label for="prato-rapido">Prato:</label>
          <select id="prato-rapido">
            <option value="" selected>Selecione um prato</option>
            <?php foreach ($pratos as $prato): ?>
              <option value="<?= $prato['id'] ?>"><?= htmlspecialchars($prato['nome'], ENT_QUOTES, 'UTF-8') ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label for="bebida-rapida">Bebida:</label>
          <select id="bebida-rapida">
            <option value="" selected>Selecione uma bebida</option>
            <?php foreach ($bebidas as $bebida): ?>
              <option value="<?= $bebida['id'] ?>"><?= htmlspecialchars($bebida['nome'], ENT_QUOTES, 'UTF-8') ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label for="quantidade-rapida">Quantidade:</label>
          <input type="number" id="quantidade-rapida" min="1" value="1">
        </div>
      </div>
      <div class="modal-footer">
        <button class="btn btn-secondary" id="cancelar-pedido-rapido">Cancelar</button>
        <button class="btn btn-primary" id="confirmar-pedido-rapido">Confirmar</button>
      </div>
    </div>
  </div>

  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/qrcodejs/qrcode.min.js"></script>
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
        formaPagamento: 'dinheiro',
        produtoReposicao: null
      };

      // DOM elements cache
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
        enviarPedidoBtn: document.getElementById('formEnviarPedido')?.querySelector('button[type="submit"]'),
        pedidoStatus: document.getElementById('pedido_status'),
        abrirCaixaBtn: document.getElementById('abrir-caixa'),
        fecharCaixaBtn: document.getElementById('fechar-caixa'),
        extratoCaixaBtn: document.getElementById('extrato-caixa'),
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
        mensagemVenda: document.getElementById('mensagem-venda'),
        extratoModal: document.getElementById('extrato-modal'),
        extratoConteudo: document.getElementById('extrato-conteudo'),
        imprimirExtratoBtn: document.getElementById('imprimir-extrato'),
        fecharExtratoBtn: document.getElementById('fechar-extrato'),
        reposicaoModal: document.getElementById('reposicao-modal'),
        produtoReposicaoNome: document.getElementById('produto-reposicao-nome'),
        quantidadeReposicao: document.getElementById('quantidade-reposicao'),
        observacaoReposicao: document.getElementById('observacao-reposicao'),
        confirmarReposicaoBtn: document.getElementById('confirmar-reposicao'),
        cancelarReposicaoBtn: document.getElementById('cancelar-reposicao'),
        gerarComandaBtn: document.getElementById('gerar-comanda'),
        qrCodeContainer: document.getElementById('qr-code-container'),
        dataHoraAtual: document.getElementById('data-hora-atual'),
        pedidoRapidoModal: document.getElementById('pedido-rapido-modal'),
        pratoRapido: document.getElementById('prato-rapido'),
        bebidaRapida: document.getElementById('bebida-rapida'),
        quantidadeRapida: document.getElementById('quantidade-rapida'),
        confirmarPedidoRapidoBtn: document.getElementById('confirmar-pedido-rapido'),
        cancelarPedidoRapidoBtn: document.getElementById('cancelar-pedido-rapido'),
        menuToggle: document.querySelector('.menu-toggle')
      };

      // Initialize application
      function init() {
        setupEventListeners();
        applyTheme(state.theme);
        updateDateTime();
        setupCharts();
        
        // Atualizar a cada minuto
        setInterval(updateDateTime, 60000);
      }

      // Atualizar data e hora
      function updateDateTime() {
        const now = new Date();
        const options = { 
          weekday: 'long', 
          year: 'numeric', 
          month: 'long', 
          day: 'numeric',
          hour: '2-digit',
          minute: '2-digit'
        };
        DOM.dataHoraAtual.textContent = now.toLocaleDateString('pt-BR', options);
      }

      // Configurar gráficos
      function setupCharts() {
        // Gráfico de vendas por forma de pagamento
        const ctxPagamentos = document.getElementById('grafico-pagamentos').getContext('2d');
        new Chart(ctxPagamentos, {
          type: 'doughnut',
          data: {
            labels: ['Dinheiro', 'Multicaixa', 'Visa', 'Mastercard', 'Transferência', 'PIX'],
            datasets: [{
              data: [
                <?= $resumo_vendas['total_dinheiro'] ?? 0 ?>,
                <?= $resumo_vendas['total_multicaixa'] ?? 0 ?>,
                <?= $resumo_vendas['total_visa'] ?? 0 ?>,
                <?= $resumo_vendas['total_mastercard'] ?? 0 ?>,
                <?= $resumo_vendas['total_transferencia'] ?? 0 ?>,
                <?= $resumo_vendas['total_pix'] ?? 0 ?>
              ],
              backgroundColor: [
                '#28a745',
                '#17a2b8',
                '#007bff',
                '#6f42c1',
                '#fd7e14',
                '#20c997'
              ]
            }]
          },
          options: {
            responsive: true,
            plugins: {
              legend: {
                position: 'bottom',
              }
            }
          }
        });

        // Gráfico de vendas por hora (dados simulados)
        const ctxVendasHora = document.getElementById('grafico-vendas-hora').getContext('2d');
        new Chart(ctxVendasHora, {
          type: 'bar',
          data: {
            labels: ['08h', '09h', '10h', '11h', '12h', '13h', '14h', '15h', '16h', '17h', '18h', '19h'],
            datasets: [{
              label: 'Vendas por Hora',
              data: [120, 190, 300, 500, 200, 300, 400, 350, 420, 380, 450, 500],
              backgroundColor: '#4361ee'
            }]
          },
          options: {
            responsive: true,
            scales: {
              y: {
                beginAtZero: true
              }
            }
          }
        });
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
          status: 'pendente', 
          observacoes: document.getElementById('observacoes').value.trim(),
          ocupantes: parseInt(document.getElementById('ocupantes').value),        
          usuarioId: state.usuario_id,
          dataHora: new Date().toISOString()      
        };  
        
        const pratoOption = DOM.selectPrato.options[DOM.selectPrato.selectedIndex];
        if (pratoOption && pratoOption.value) { 
          order.prato = {
            id: pratoOption.value,
            nome: pratoOption.text.split(' - ')[0],
            preco: parseFloat(pratoOption.dataset.preco),
            categoria: pratoOption.dataset.categoria
          };
          order.preco += order.prato.preco;
        }   
        
        const bebidaOption = DOM.selectBebida.options[DOM.selectBebida.selectedIndex];
        if (bebidaOption && bebidaOption.value) {
          order.bebida = {
            id: bebidaOption.value,
            nome: bebidaOption.text.split(' - ')[0],
            preco: parseFloat(bebidaOption.dataset.preco),
            categoria: bebidaOption.dataset.categoria
          };
          order.preco += order.bebida.preco;
        }       
        
        const produtoOption = DOM.produtoOpcional.options[DOM.produtoOpcional.selectedIndex];
        if (produtoOption && produtoOption.value) {     
          order.produtoOpcional = {
            id: produtoOption.value,
            nome: produtoOption.text.split(' - ')[0],
            preco: parseFloat(produtoOption.dataset.preco)
          };
          order.preco += order.produtoOpcional.preco;
        }       
        
        order.preco = parseFloat(order.preco.toFixed(2)); // Arredondar para 2 casas decimais   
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
          const response = await fetch('php/salvar_pedido.php', {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
            },
            body: JSON.stringify({
              pedidos: state.pedidos,
              usuario_id: state.usuario_id,
              status: state.currentStatus
            })
          });
          
          const data = await response.json();
          
          if (data.success) {
            showMessage('Pedido enviado com sucesso!', 'success');
            resetForm();
          } else {
            throw new Error(data.message || 'Erro ao enviar pedido');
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

      // Show cash register statement
      function showCashRegisterStatement() {
        if (!state.caixaAberto) {
          showMessage('Caixa não está aberto', 'warning');
          return;
        }
        
        // Simulate fetching statement data
        showLoader();
        
        setTimeout(() => {
          DOM.extratoConteudo.innerHTML = `
            <h4>Extrato do Caixa</h4>
            <p><strong>Turno:</strong> ${state.turnoId}</p>
            <p><strong>Aberto em:</strong> ${new Date().toLocaleString()}</p>
            <p><strong>Valor de abertura:</strong> ${DOM.valorCaixa.value} MZN</p>
            <p><strong>Total de vendas:</strong> ${state.vendas.reduce((sum, v) => sum + v.total, 0).toFixed(2)} MZN</p>
          `;
          
          DOM.extratoModal.style.display = 'flex';
          hideLoader();
        }, 500);
      }

      // Print cash register statement
      function printCashRegisterStatement() {
        const content = DOM.extratoConteudo.innerHTML;
        const printWindow = window.open('', '', 'width=800,height=600');
        printWindow.document.write(`
          <html>
          <head>
            <title>Extrato do Caixa</title>
            <style>
              body { font-family: Arial, sans-serif; padding: 20px; }
              h4 { text-align: center; }
              p { margin: 10px 0; }
            </style>
          </head>
          <body>
            ${content}
          </body>
          </html>
        `);
        printWindow.document.close();
        printWindow.print();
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

      // Open stock replenishment modal
      function abrirModalReposicao(id, nome) {
        state.produtoReposicao = { id, nome };
        DOM.produtoReposicaoNome.textContent = nome;
        DOM.quantidadeReposicao.value = '1';
        DOM.observacaoReposicao.value = '';
        DOM.reposicaoModal.style.display = 'flex';
      }

      // Confirm stock replenishment
      function confirmStockReplenishment() {
        const quantidade = parseInt(DOM.quantidadeReposicao.value);
        const observacao = DOM.observacaoReposicao.value.trim();

        if (isNaN(quantidade) || quantidade <= 0) {
          showMessage('Quantidade inválida para reposição', 'error');
          return;
        }

        if (!state.produtoReposicao) {
          showMessage('Selecione um produto para reposição', 'error');
          return;
        }

        showLoader();
        
        // Simulate API call
        setTimeout(() => {
          showMessage(`Estoque do produto ${state.produtoReposicao.nome} atualizado com sucesso!`, 'success');
          closeStockReplenishmentModal();
          hideLoader();
        }, 1000);
      }

      // Close stock replenishment modal
      function closeStockReplenishmentModal() {
        DOM.reposicaoModal.style.display = 'none';
        state.produtoReposicao = null;
      }

      // Open quick order modal
      function abrirPedidoRapido() {
        DOM.pedidoRapidoModal.style.display = 'flex';
        DOM.pratoRapido.value = '';
        DOM.bebidaRapida.value = '';
        DOM.quantidadeRapida.value = '1';
      }

      // Confirm quick order
      function confirmQuickOrder() {
        const pratoId = DOM.pratoRapido.value;
        const bebidaId = DOM.bebidaRapida.value;
        const quantidade = parseInt(DOM.quantidadeRapida.value);

        if (!pratoId && !bebidaId) {
          showMessage('Selecione pelo menos um prato ou bebida', 'error');
          return;
        }

        if (isNaN(quantidade) || quantidade <= 0) {
          showMessage('Quantidade inválida', 'error');
          return;
        }

        showLoader();
        
        // Simulate API call
        setTimeout(() => {
          showMessage('Pedido rápido confirmado com sucesso!', 'success');
          closeQuickOrderModal();
          hideLoader();
        }, 1000);
      }

      // Close quick order modal
      function closeQuickOrderModal() {
        DOM.pedidoRapidoModal.style.display = 'none';
      }

      // Open quick sale modal
      function abrirVendaRapida() {
        // Implementação similar ao pedido rápido
        showMessage('Funcionalidade de venda rápida em desenvolvimento', 'info');
      }

      // Open customer registration modal
      function abrirCadastroCliente() {
        // Implementação similar ao pedido rápido
        showMessage('Funcionalidade de cadastro rápido em desenvolvimento', 'info');
      }

      // Open daily report modal
      function abrirRelatorioDiario() {
        // Implementação similar ao pedido rápido
        showMessage('Funcionalidade de relatório diário em desenvolvimento', 'info');
      }

      // Generate QR code for digital menu
      function gerarComandaDigital() {
        if (!state.mesaSelecionada) {
          showMessage('Selecione uma mesa primeiro', 'error');
          return;
        }

        DOM.qrCodeContainer.innerHTML = '';
        const qrCode = new QRCode(DOM.qrCodeContainer, {
          text: `https://restaurante.com/comanda?mesa=${state.mesaSelecionada.id}`,
          width: 200,
          height: 200,
          colorDark: "#000000",
          colorLight: "#ffffff",
          correctLevel: QRCode.CorrectLevel.H
        });

        DOM.qrCodeContainer.style.display = 'flex';
      }

      // Setup event listeners
      function setupEventListeners() {
        // Pedidos section
        DOM.selectMesa.addEventListener('change', fillMesaFields);
        DOM.adicionarPedidoBtn.addEventListener('click', addOrder);
        DOM.removerPedidoBtn.addEventListener('click', () => removeOrder(state.pedidos.length - 1));
        DOM.limparPedidoBtn.addEventListener('click', clearOrders);
        DOM.formEnviarPedido.addEventListener('submit', submitOrder);
        DOM.themeToggle.addEventListener('change', toggleTheme);
        DOM.pedidoStatus.addEventListener('change', (e) => {
          state.currentStatus = e.target.value;
        });
        
        // Caixa section
        DOM.abrirCaixaBtn?.addEventListener('click', openCashRegister);
        DOM.fecharCaixaBtn?.addEventListener('click', closeCashRegister);
        DOM.extratoCaixaBtn?.addEventListener('click', showCashRegisterStatement);
        DOM.confirmarCaixaBtn?.addEventListener('click', confirmCashRegisterAction);
        DOM.cancelarCaixaBtn?.addEventListener('click', () => {
          DOM.caixaModal.style.display = 'none';
        });
        
        // Extrato section
        DOM.imprimirExtratoBtn?.addEventListener('click', printCashRegisterStatement);
        DOM.fecharExtratoBtn?.addEventListener('click', () => {
          DOM.extratoModal.style.display = 'none';
        });
        
        // Vendas section
        DOM.produtoVenda.addEventListener('change', updateProductPrice);
        DOM.adicionarVendaBtn.addEventListener('click', addProductToSale);
        DOM.limparVendaBtn.addEventListener('click', () => {
          state.vendas = [];
          updateSalesTable();
          updateSaleSummary();
        });
        DOM.finalizarVendaBtn.addEventListener('click', finalizeSale);
        
        // Cliente select change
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
        
        // Pedido select change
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
        
        // Payment methods
        DOM.paymentMethods.forEach(method => {
          method.addEventListener('click', () => {
            selectPaymentMethod(method.dataset.value);
          });
        });
        
        // Valor pago change
        DOM.valorPago.addEventListener('input', () => {
          if (state.formaPagamento === 'dinheiro') {
            calculateChange();
          }
        });
        
        // Reposição de estoque
        DOM.confirmarReposicaoBtn.addEventListener('click', confirmStockReplenishment);
        DOM.cancelarReposicaoBtn.addEventListener('click', closeStockReplenishmentModal);
        
        // Pedido rápido
        DOM.confirmarPedidoRapidoBtn.addEventListener('click', confirmQuickOrder);
        DOM.cancelarPedidoRapidoBtn.addEventListener('click', closeQuickOrderModal);
        
        // Comanda digital
        DOM.gerarComandaBtn.addEventListener('click', gerarComandaDigital);
        
        // Menu toggle for mobile
        DOM.menuToggle.addEventListener('click', () => {
          document.querySelector('.sidebar').classList.toggle('active');
        });
        
        // Close modals when clicking outside
        document.addEventListener('click', (e) => {
          if (e.target.classList.contains('modal-overlay')) {
            e.target.style.display = 'none';
          }
        });
      }

      // Public API
      return {
        init,
        removeOrder,
        abrirModalReposicao,
        abrirPedidoRapido,
        abrirVendaRapida,
        abrirCadastroCliente,
        abrirRelatorioDiario
      };
    })();

    // Initialize when DOM is ready
    document.addEventListener('DOMContentLoaded', () => RestauranteApp.init());
  </script>
</body>
</html>