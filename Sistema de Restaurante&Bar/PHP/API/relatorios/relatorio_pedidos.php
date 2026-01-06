<?php
// Start session and check authentication
session_start();

// Database configuration
include '../../Conexao-e-Acesso-Seguranca/conexao.php';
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

// Get date range for reports (default: last 7 days)
$data_inicio = isset($_GET['data_inicio']) ? $_GET['data_inicio'] : date('Y-m-d', strtotime('-7 days'));
$data_fim = isset($_GET['data_fim']) ? $_GET['data_fim'] : date('Y-m-d');

// Get orders report data
$relatorio_pedidos = [];
$stmt = $mysqli->prepare("
    SELECT 
        p.id,
        p.codigo_pedido,
        p.nome_cliente,
        p.valor_total,
        p.status,
        p.data_pedido,
        p.mesa_numero,
        p.mesa_nome,
        p.forma_pagamento,
        p.metodo_pagamento,
        p.taxa_entrega,
        p.desconto,
        p.valor_final,
        p.tipo_pedido,
        p.ocupantes,
        p.data_confirmacao,
        p.data_preparacao,
        p.data_pronto,
        p.data_cancelamento,
        p.data_pagamento,
        p.valor_pago,
        p.troco,
        u.nome as funcionario,
        COUNT(pi.id) as total_itens
    FROM 
        pedidos p
    LEFT JOIN 
        usuarios u ON p.usuario_id = u.id
    LEFT JOIN
        pedido_itens pi ON p.id = pi.pedido_id
    WHERE 
        p.data_pedido BETWEEN ? AND ? + INTERVAL 1 DAY
    GROUP BY
        p.id
    ORDER BY 
        p.data_pedido DESC
");
$stmt->bind_param('ss', $data_inicio, $data_fim);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $relatorio_pedidos[] = $row;
}
$stmt->close();

// Calculate totals
$total_pedidos = 0;
$total_valor = 0;
$total_valor_pago = 0;
$total_descontos = 0;
$total_taxas = 0;
$status_counts = [
    'pendente' => 0,
    'confirmado' => 0,
    'preparando' => 0,
    'pronto' => 0,
    'pago' => 0,
    'cancelado' => 0
];

$tipo_pedido_counts = [
    'mesa' => 0,
    'entrega' => 0,
    'balcao' => 0,
    'outros' => 0
];

$forma_pagamento_counts = [
    'dinheiro' => 0,
    'cartao_credito' => 0,
    'cartao_debito' => 0,
    'pix' => 0,
    'transferencia' => 0,
    'outro' => 0
];

foreach ($relatorio_pedidos as $pedido) {
    $total_pedidos++;
    $total_valor += $pedido['valor_total'];
    $total_valor_pago += $pedido['valor_pago'] ?? 0;
    $total_descontos += $pedido['desconto'] ?? 0;
    $total_taxas += $pedido['taxa_entrega'] ?? 0;
    
    $status_counts[strtolower($pedido['status'])]++;
    
    // Contagem por tipo de pedido
    if (isset($pedido['tipo_pedido'])) {
        $tipo = strtolower($pedido['tipo_pedido']);
        if (array_key_exists($tipo, $tipo_pedido_counts)) {
            $tipo_pedido_counts[$tipo]++;
        } else {
            $tipo_pedido_counts['outros']++;
        }
    }
    
    // Contagem por forma de pagamento
    if (isset($pedido['metodo_pagamento'])) {
        $forma = strtolower($pedido['metodo_pagamento']);
        if (array_key_exists($forma, $forma_pagamento_counts)) {
            $forma_pagamento_counts[$forma]++;
        } else {
            $forma_pagamento_counts['outro']++;
        }
    }
}

// Get most popular items
$itens_populares = [];
$stmt = $mysqli->prepare("
    SELECT 
        pi.item_nome,
        COUNT(pi.id) as total_vendido,
        SUM(pi.subtotal) as total_receita,
        SUM(pi.quantidade) as total_quantidade,
        AVG(pi.preco_unitario) as preco_medio
    FROM 
        pedido_itens pi
    JOIN 
        pedidos p ON pi.pedido_id = p.id
    WHERE 
        p.data_pedido BETWEEN ? AND ? + INTERVAL 1 DAY
    GROUP BY 
        pi.item_nome
    ORDER BY 
        total_vendido DESC,
        total_receita DESC
    LIMIT 10
");
$stmt->bind_param('ss', $data_inicio, $data_fim);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $itens_populares[] = $row;
}
$stmt->close();

// Get sales data for the period
$vendas_periodo = [];
$stmt = $mysqli->prepare("
    SELECT 
        SUM(valor_total) as total_vendas,
        COUNT(id) as total_transacoes,
        AVG(valor_total) as ticket_medio
    FROM 
        vendas
    WHERE 
        data_venda BETWEEN ? AND ? + INTERVAL 1 DAY
");
$stmt->bind_param('ss', $data_inicio, $data_fim);
$stmt->execute();
$result = $stmt->get_result();
$vendas_periodo = $result->fetch_assoc();
$stmt->close();

// Get reservations for the period
$reservas_periodo = [];
$stmt = $mysqli->prepare("
    SELECT 
        COUNT(id) as total_reservas,
        SUM(num_pessoas) as total_pessoas,
        SUM(CASE WHEN status = 'confirmada' THEN 1 ELSE 0 END) as confirmadas,
        SUM(CASE WHEN status = 'cancelada' THEN 1 ELSE 0 END) as canceladas
    FROM 
        reservas
    WHERE 
        data_reserva BETWEEN ? AND ? + INTERVAL 1 DAY
");
$stmt->bind_param('ss', $data_inicio, $data_fim);
$stmt->execute();
$result = $stmt->get_result();
$reservas_periodo = $result->fetch_assoc();
$stmt->close();
?>

<!DOCTYPE html>
<html lang="pt-BR" data-theme="<?= isset($_COOKIE['theme']) ? htmlspecialchars($_COOKIE['theme']) : 'light' ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Relatório de Pedidos - <?= htmlspecialchars($user['nome'], ENT_QUOTES, 'UTF-8') ?></title>
  <link rel="stylesheet" href="../../../CSS/balcao2.css">
  <link rel="stylesheet" href="../../../CSS/admin1.css">
  <link rel="stylesheet" href="../../../CSS/relatorio_pedido.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

  <!--
  <style>
    .report-container {
      margin: 20px;
      padding: 20px;
      background-color: var(--bg-color-light);
      border-radius: 8px;
      box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    }
    
    .report-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 20px;
      padding-bottom: 10px;
      border-bottom: 1px solid var(--border-color);
    }
    
    .report-title {
      font-size: 1.5rem;
      color: var(--text-color);
    }
    
    .report-filters {
      display: flex;
      gap: 10px;
      align-items: center;
    }
    
    .report-summary {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
      gap: 15px;
      margin-bottom: 20px;
    }
    
    .summary-card {
      padding: 15px;
      background-color: var(--bg-color);
      border-radius: 8px;
      box-shadow: 0 2px 5px rgba(0,0,0,0.05);
    }
    
    .summary-card h3 {
      margin-top: 0;
      color: var(--text-color-light);
      font-size: 0.9rem;
    }
    
    .summary-card .value {
      font-size: 1.5rem;
      font-weight: bold;
      color: var(--primary-color);
    }
    
    .status-badge {
      display: inline-block;
      padding: 3px 8px;
      border-radius: 4px;
      font-size: 0.8rem;
      font-weight: bold;
    }
    
    .status-pendente { background-color: #ffc107; color: #000; }
    .status-confirmado { background-color: #17a2b8; color: #fff; }
    .status-preparando { background-color: #007bff; color: #fff; }
    .status-pronto { background-color: #28a745; color: #fff; }
    .status-pago { background-color: #6c757d; color: #fff; }
    .status-cancelado { background-color: #dc3545; color: #fff; }
    
    .payment-badge {
      display: inline-block;
      padding: 3px 8px;
      border-radius: 4px;
      font-size: 0.8rem;
      font-weight: bold;
      background-color: #6f42c1;
      color: #fff;
    }
    
    .type-badge {
      display: inline-block;
      padding: 3px 8px;
      border-radius: 4px;
      font-size: 0.8rem;
      font-weight: bold;
      background-color: #fd7e14;
      color: #fff;
    }
    
    .chart-container {
      margin: 20px 0;
      height: 300px;
    }
    
    .chart-row {
      display: flex;
      flex-wrap: wrap;
      gap: 20px;
      margin-bottom: 20px;
    }
    
    .chart-box {
      flex: 1;
      min-width: 300px;
      height: 300px;
    }
    
    .timeline {
      margin: 20px 0;
      padding: 15px;
      background-color: var(--bg-color);
      border-radius: 8px;
    }
    
    .timeline-item {
      display: flex;
      margin-bottom: 10px;
      padding-bottom: 10px;
      border-bottom: 1px solid var(--border-color-light);
    }
    
    .timeline-time {
      width: 120px;
      font-weight: bold;
      color: var(--text-color-light);
    }
    
    .timeline-content {
      flex: 1;
    }
    
    @media print {
      .no-print {
        display: none !important;
      }
      
      body {
        background: none;
        padding: 0;
        margin: 0;
      }
      
      .report-container {
        box-shadow: none;
        padding: 0;
      }
      
      .chart-container {
        height: 250px;
      }
    }
  </style>
-->


</head>
<body>
  <div class="sidebar">
    <div class="logo">
      <span class="icon" aria-hidden="true">🍽️</span>
      <span class="title">Restaurante & Bar</span>
    </div>
    <nav aria-label="Navegação principal">
      <ul>
        <li><a href="/funcionario_balcao.php"><i class="fas fa-home"></i> Dashboard</a></li>
        <li><a href="#pedidos-section"><i class="fas fa-clipboard-list"></i> Pedidos</a></li>
        <li><a href="#vendas-section"><i class="fas fa-cash-register"></i> Vendas</a></li>
        <li><a href="#caixa-section"><i class="fas fa-calculator"></i> Caixa</a></li>
        <li><a href="#"><i class="fas fa-users"></i> Funcionários</a></li>
        <li><a href="#"><i class="fas fa-utensils"></i> Produtos</a></li>
        <li><a href="relatorio_pedidos.php" class="active" aria-current="page"><i class="fas fa-chart-bar"></i> Relatórios</a></li>
        <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Sair</a></li>
      </ul>
    </nav>
    <div class="theme-toggle no-print">
      <label class="switch">
        <input type="checkbox" id="themeToggle" aria-label="Alternar tema escuro">
        <span class="slider"></span>
      </label>
      <span>Tema Escuro</span>
    </div>
  </div>

  <canvas id="bgEffect" aria-hidden="true"></canvas>

  <main class="main-content">
    <div class="report-container">
      <div class="report-header">
        <h1 class="report-title">Relatório de Pedidos</h1>
        <div class="report-filters no-print">
          <form method="GET" action="relatorio_pedidos.php" class="filter-form">
            <div class="form-row">
              <div class="form-group">
                <label for="data_inicio">Data Início:</label>
                <input type="date" id="data_inicio" name="data_inicio" value="<?= htmlspecialchars($data_inicio) ?>">
              </div>
              <div class="form-group">
                <label for="data_fim">Data Fim:</label>
                <input type="date" id="data_fim" name="data_fim" value="<?= htmlspecialchars($data_fim) ?>">
              </div>
              <button type="submit" class="btn btn-primary"><i class="fas fa-filter"></i> Filtrar</button>
              <button type="button" id="imprimirRelatorio" class="btn btn-secondary"><i class="fas fa-print"></i> Imprimir</button>
              <button type="button" id="exportarRelatorio" class="btn btn-success"><i class="fas fa-file-export"></i> Exportar</button>
            </div>
          </form>
        </div>
      </div>
      
      <div class="report-summary">
        <div class="summary-card">
          <h3>Período do Relatório</h3>
          <p class="value"><?= date('d/m/Y', strtotime($data_inicio)) ?> - <?= date('d/m/Y', strtotime($data_fim)) ?></p>
        </div>
        <div class="summary-card">
          <h3>Total de Pedidos</h3>
          <p class="value"><?= $total_pedidos ?></p>
        </div>
        <div class="summary-card">
          <h3>Valor Total</h3>
          <p class="value"><?= number_format($total_valor, 2, ',', '.') ?> MZN</p>
        </div>
        <div class="summary-card">
          <h3>Valor Pago</h3>
          <p class="value"><?= number_format($total_valor_pago, 2, ',', '.') ?> MZN</p>
        </div>
      </div>
      
      <div class="report-summary">
        <div class="summary-card">
          <h3>Descontos</h3>
          <p class="value"><?= number_format($total_descontos, 2, ',', '.') ?> MZN</p>
        </div>
        <div class="summary-card">
          <h3>Taxas de Entrega</h3>
          <p class="value"><?= number_format($total_taxas, 2, ',', '.') ?> MZN</p>
        </div>
        <div class="summary-card">
          <h3>Ticket Médio</h3>
          <p class="value"><?= $total_pedidos > 0 ? number_format($total_valor / $total_pedidos, 2, ',', '.') : '0,00' ?> MZN</p>
        </div>
        <div class="summary-card">
          <h3>Vendas Diretas</h3>
          <p class="value"><?= number_format($vendas_periodo['total_vendas'] ?? 0, 2, ',', '.') ?> MZN</p>
        </div>
      </div>
      
      <div class="chart-row no-print">
        <div class="chart-box">
          <canvas id="statusChart"></canvas>
        </div>
        <div class="chart-box">
          <canvas id="tipoPedidoChart"></canvas>
        </div>
        <div class="chart-box">
          <canvas id="pagamentoChart"></canvas>
        </div>
      </div>
      
      <h2>Distribuição por Status</h2>
      <div class="report-summary">
        <div class="summary-card">
          <h3>Pendentes</h3>
          <p class="value"><?= $status_counts['pendente'] ?></p>
        </div>
        <div class="summary-card">
          <h3>Confirmados</h3>
          <p class="value"><?= $status_counts['confirmado'] ?></p>
        </div>
        <div class="summary-card">
          <h3>Em Preparo</h3>
          <p class="value"><?= $status_counts['preparando'] ?></p>
        </div>
        <div class="summary-card">
          <h3>Prontos</h3>
          <p class="value"><?= $status_counts['pronto'] ?></p>
        </div>
        <div class="summary-card">
          <h3>Pagamentos</h3>
          <p class="value"><?= $status_counts['pago'] ?></p>
        </div>
        <div class="summary-card">
          <h3>Cancelados</h3>
          <p class="value"><?= $status_counts['cancelado'] ?></p>
        </div>
      </div>
      
      <h2>Distribuição por Tipo de Pedido</h2>
      <div class="report-summary">
        <div class="summary-card">
          <h3>Mesa</h3>
          <p class="value"><?= $tipo_pedido_counts['mesa'] ?></p>
        </div>
        <div class="summary-card">
          <h3>Entrega</h3>
          <p class="value"><?= $tipo_pedido_counts['entrega'] ?></p>
        </div>
        <div class="summary-card">
          <h3>Balcão</h3>
          <p class="value"><?= $tipo_pedido_counts['balcao'] ?></p>
        </div>
        <div class="summary-card">
          <h3>Outros</h3>
          <p class="value"><?= $tipo_pedido_counts['outros'] ?></p>
        </div>
      </div>
      
      <h2>Formas de Pagamento</h2>
      <div class="report-summary">
        <div class="summary-card">
          <h3>Dinheiro</h3>
          <p class="value"><?= $forma_pagamento_counts['dinheiro'] ?></p>
        </div>
        <div class="summary-card">
          <h3>Cartão Crédito</h3>
          <p class="value"><?= $forma_pagamento_counts['cartao_credito'] ?></p>
        </div>
        <div class="summary-card">
          <h3>Cartão Débito</h3>
          <p class="value"><?= $forma_pagamento_counts['cartao_debito'] ?></p>
        </div>
        <div class="summary-card">
          <h3>PIX</h3>
          <p class="value"><?= $forma_pagamento_counts['pix'] ?></p>
        </div>
        <div class="summary-card">
          <h3>Transferência</h3>
          <p class="value"><?= $forma_pagamento_counts['transferencia'] ?></p>
        </div>
        <div class="summary-card">
          <h3>Outros</h3>
          <p class="value"><?= $forma_pagamento_counts['outro'] ?></p>
        </div>
      </div>
      
      <h2>Reservas no Período</h2>
      <div class="report-summary">
        <div class="summary-card">
          <h3>Total Reservas</h3>
          <p class="value"><?= $reservas_periodo['total_reservas'] ?? 0 ?></p>
        </div>
        <div class="summary-card">
          <h3>Pessoas Esperadas</h3>
          <p class="value"><?= $reservas_periodo['total_pessoas'] ?? 0 ?></p>
        </div>
        <div class="summary-card">
          <h3>Confirmadas</h3>
          <p class="value"><?= $reservas_periodo['confirmadas'] ?? 0 ?></p>
        </div>
        <div class="summary-card">
          <h3>Canceladas</h3>
          <p class="value"><?= $reservas_periodo['canceladas'] ?? 0 ?></p>
        </div>
      </div>
      
      <h2>Itens Mais Vendidos</h2>
      <div class="table-responsive">
        <table class="table">
          <thead>
            <tr>
              <th>Item</th>
              <th>Quantidade Vendida</th>
              <th>Total Unidades</th>
              <th>Preço Médio</th>
              <th>Total Gerado</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($itens_populares as $item): ?>
              <tr>
                <td><?= htmlspecialchars($item['item_nome'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= $item['total_vendido'] ?></td>
                <td><?= $item['total_quantidade'] ?></td>
                <td><?= number_format($item['preco_medio'], 2, ',', '.') ?> MZN</td>
                <td><?= number_format($item['total_receita'], 2, ',', '.') ?> MZN</td>
              </tr>
            <?php endforeach; ?>
            <?php if (empty($itens_populares)): ?>
              <tr>
                <td colspan="5" class="text-center">Nenhum item encontrado no período</td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
      
      <h2>Detalhes dos Pedidos</h2>
      <div class="table-responsive">
        <table class="table">
          <thead>
            <tr>
              <th>Código</th>
              <th>Data/Hora</th>
              <th>Cliente</th>
              <th>Mesa</th>
              <th>Ocupantes</th>
              <th>Itens</th>
              <th>Valor</th>
              <th>Status</th>
              <th>Tipo</th>
              <th>Pagamento</th>
              <th>Atendente</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($relatorio_pedidos as $pedido): ?>
              <tr>
                <td><?= htmlspecialchars($pedido['codigo_pedido'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= date('d/m/Y H:i', strtotime($pedido['data_pedido'])) ?></td>
                <td><?= htmlspecialchars($pedido['nome_cliente'] ?: 'Não informado', ENT_QUOTES, 'UTF-8') ?></td>
                <td>
                  <?php if ($pedido['mesa_numero']): ?>
                    <?= $pedido['mesa_numero'] ?> - <?= htmlspecialchars($pedido['mesa_nome'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                  <?php else: ?>
                    -
                  <?php endif; ?>
                </td>
                <td><?= $pedido['ocupantes'] ?? '-' ?></td>
                <td><?= $pedido['total_itens'] ?></td>
                <td><?= number_format($pedido['valor_total'], 2, ',', '.') ?> MZN</td>
                <td>
                  <span class="status-badge status-<?= strtolower($pedido['status']) ?>">
                    <?= ucfirst($pedido['status']) ?>
                  </span>
                </td>
                <td>
                  <span class="type-badge">
                    <?= ucfirst($pedido['tipo_pedido'] ?? 'outros') ?>
                  </span>
                </td>
                <td>
                  <span class="payment-badge">
                    <?= ucfirst(str_replace('_', ' ', $pedido['metodo_pagamento'] ?? 'não informado')) ?>
                  </span>
                </td>
                <td><?= htmlspecialchars($pedido['funcionario'], ENT_QUOTES, 'UTF-8') ?></td>
              </tr>
            <?php endforeach; ?>
            <?php if (empty($relatorio_pedidos)): ?>
              <tr>
                <td colspan="11" class="text-center">Nenhum pedido encontrado no período</td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
      
      <h2>Linha do Tempo dos Pedidos</h2>
      <div class="timeline no-print">
        <?php 
        // Sort orders by date
        usort($relatorio_pedidos, function($a, $b) {
          return strtotime($a['data_pedido']) - strtotime($b['data_pedido']);
        });
        
        foreach ($relatorio_pedidos as $pedido): 
          $eventos = [];
          
          if ($pedido['data_pedido']) {
            $eventos[] = [
              'hora' => $pedido['data_pedido'],
              'acao' => 'Pedido criado',
              'detalhes' => 'Pedido #' . $pedido['codigo_pedido'] . ' iniciado'
            ];
          }
          
          if ($pedido['data_confirmacao']) {
            $eventos[] = [
              'hora' => $pedido['data_confirmacao'],
              'acao' => 'Pedido confirmado',
              'detalhes' => 'Pedido confirmado pelo sistema'
            ];
          }
          
          if ($pedido['data_preparacao']) {
            $eventos[] = [
              'hora' => $pedido['data_preparacao'],
              'acao' => 'Preparação iniciada',
              'detalhes' => 'Cozinha iniciou preparo'
            ];
          }
          
          if ($pedido['data_pronto']) {
            $eventos[] = [
              'hora' => $pedido['data_pronto'],
              'acao' => 'Pedido pronto',
              'detalhes' => 'Pedido pronto para entrega/servir'
            ];
          }
          
          if ($pedido['data_pagamento']) {
            $eventos[] = [
              'hora' => $pedido['data_pagamento'],
              'acao' => 'Pagamento realizado',
              'detalhes' => 'Valor pago: ' . number_format($pedido['valor_pago'], 2, ',', '.') . ' MZN'
            ];
          }
          
          if ($pedido['data_cancelamento']) {
            $eventos[] = [
              'hora' => $pedido['data_cancelamento'],
              'acao' => 'Pedido cancelado',
              'detalhes' => 'Motivo: ' . ($pedido['motivo_cancelamento'] ?? 'não informado')
            ];
          }
          
          // Sort events by time
          usort($eventos, function($a, $b) {
            return strtotime($a['hora']) - strtotime($b['hora']);
          });
          
          foreach ($eventos as $evento): ?>
            <div class="timeline-item">
              <div class="timeline-time">
                <?= date('H:i', strtotime($evento['hora'])) ?>
              </div>
              <div class="timeline-content">
                <strong><?= $evento['acao'] ?></strong> - <?= $evento['detalhes'] ?>
                <br>
                <small>Pedido #<?= $pedido['codigo_pedido'] ?> - <?= $pedido['nome_cliente'] ?></small>
              </div>
            </div>
          <?php endforeach; ?>
        <?php endforeach; ?>
        
        <?php if (empty($relatorio_pedidos)): ?>
          <p class="text-center">Nenhum evento encontrado no período</p>
        <?php endif; ?>
      </div>
    </div>
  </main>

  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <script>
    // Restaurant Dashboard Application
    const RestauranteApp = (function() {
      // Private state
      const state = {
        theme: document.documentElement.getAttribute('data-theme') || 'light'
      };

      // DOM elements cache
      const DOM = {
        themeToggle: null,
        imprimirRelatorio: null,
        exportarRelatorio: null,
        statusChart: null,
        tipoPedidoChart: null,
        pagamentoChart: null
      };

      // Initialize application
      function init() {
        cacheDOM();
        setupEventListeners();
        applyTheme(state.theme);
        setupCanvasEffect();
        initCharts();
      }

      // Cache DOM elements
      function cacheDOM() {
        DOM.themeToggle = document.getElementById('themeToggle');
        DOM.imprimirRelatorio = document.getElementById('imprimirRelatorio');
        DOM.exportarRelatorio = document.getElementById('exportarRelatorio');
        DOM.statusChart = document.getElementById('statusChart');
        DOM.tipoPedidoChart = document.getElementById('tipoPedidoChart');
        DOM.pagamentoChart = document.getElementById('pagamentoChart');
      }

      // Setup event listeners
      function setupEventListeners() {
        if (DOM.themeToggle) {
          DOM.themeToggle.addEventListener('change', toggleTheme);
        }
        
        if (DOM.imprimirRelatorio) {
          DOM.imprimirRelatorio.addEventListener('click', () => {
            window.print();
          });
        }
        
        if (DOM.exportarRelatorio) {
          DOM.exportarRelatorio.addEventListener('click', exportReport);
        }
      }

      // Toggle theme
      function toggleTheme() {
        const newTheme = state.theme === 'light' ? 'dark' : 'light';
        applyTheme(newTheme);
        document.cookie = `theme=${newTheme}; path=/; max-age=31536000; SameSite=Lax`;
        state.theme = newTheme;
        
        // Update charts with new theme colors
        initCharts();
      }

      // Apply theme
      function applyTheme(theme) {
        document.documentElement.setAttribute('data-theme', theme);
        if (DOM.themeToggle) {
          DOM.themeToggle.checked = theme === 'dark';
        }
      }

      // Export report
      function exportReport() {
        // In a real application, this would generate a CSV or Excel file
        alert('Funcionalidade de exportação será implementada aqui.\nEm produção, isso geraria um arquivo CSV ou Excel.');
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

      // Initialize charts
      function initCharts() {
        const textColor = state.theme === 'dark' ? '#ffffff' : '#333333';
        const gridColor = state.theme === 'dark' ? 'rgba(255, 255, 255, 0.1)' : 'rgba(0, 0, 0, 0.1)';
        
        // Status Chart
        if (DOM.statusChart) {
          const ctx = DOM.statusChart.getContext('2d');
          const statusData = {
            labels: ['Pendentes', 'Confirmados', 'Em Preparo', 'Prontos', 'Pagos', 'Cancelados'],
            datasets: [{
              data: [
                <?= $status_counts['pendente'] ?>,
                <?= $status_counts['confirmado'] ?>,
                <?= $status_counts['preparando'] ?>,
                <?= $status_counts['pronto'] ?>,
                <?= $status_counts['pago'] ?>,
                <?= $status_counts['cancelado'] ?>
              ],
              backgroundColor: [
                '#ffc107',
                '#17a2b8',
                '#007bff',
                '#28a745',
                '#6c757d',
                '#dc3545'
              ],
              borderWidth: 1
            }]
          };
          
          new Chart(ctx, {
            type: 'doughnut',
            data: statusData,
            options: {
              responsive: true,
              maintainAspectRatio: false,
              plugins: {
                legend: {
                  position: 'right',
                  labels: {
                    color: textColor
                  }
                },
                title: {
                  display: true,
                  text: 'Distribuição de Pedidos por Status',
                  font: {
                    size: 16
                  },
                  color: textColor
                }
              }
            }
          });
        }
        
        // Tipo Pedido Chart
        if (DOM.tipoPedidoChart) {
          const ctx = DOM.tipoPedidoChart.getContext('2d');
          const tipoData = {
            labels: ['Mesa', 'Entrega', 'Balcão', 'Outros'],
            datasets: [{
              data: [
                <?= $tipo_pedido_counts['mesa'] ?>,
                <?= $tipo_pedido_counts['entrega'] ?>,
                <?= $tipo_pedido_counts['balcao'] ?>,
                <?= $tipo_pedido_counts['outros'] ?>
              ],
              backgroundColor: [
                '#4e73df',
                '#1cc88a',
                '#36b9cc',
                '#f6c23e'
              ],
              borderWidth: 1
            }]
          };
          
          new Chart(ctx, {
            type: 'pie',
            data: tipoData,
            options: {
              responsive: true,
              maintainAspectRatio: false,
              plugins: {
                legend: {
                  position: 'right',
                  labels: {
                    color: textColor
                  }
                },
                title: {
                  display: true,
                  text: 'Distribuição por Tipo de Pedido',
                  font: {
                    size: 16
                  },
                  color: textColor
                }
              }
            }
          });
        }
        
        // Pagamento Chart
        if (DOM.pagamentoChart) {
          const ctx = DOM.pagamentoChart.getContext('2d');
          const pagamentoData = {
            labels: ['Dinheiro', 'Cartão Crédito', 'Cartão Débito', 'PIX', 'Transferência', 'Outros'],
            datasets: [{
              data: [
                <?= $forma_pagamento_counts['dinheiro'] ?>,
                <?= $forma_pagamento_counts['cartao_credito'] ?>,
                <?= $forma_pagamento_counts['cartao_debito'] ?>,
                <?= $forma_pagamento_counts['pix'] ?>,
                <?= $forma_pagamento_counts['transferencia'] ?>,
                <?= $forma_pagamento_counts['outro'] ?>
              ],
              backgroundColor: [
                '#2e59d9',
                '#17a673',
                '#20c9a6',
                '#d63384',
                '#fd7e14',
                '#6f42c1'
              ],
              borderWidth: 1
            }]
          };
          
          new Chart(ctx, {
            type: 'bar',
            data: pagamentoData,
            options: {
              responsive: true,
              maintainAspectRatio: false,
              plugins: {
                legend: {
                  display: false,
                  labels: {
                    color: textColor
                  }
                },
                title: {
                  display: true,
                  text: 'Formas de Pagamento Utilizadas',
                  font: {
                    size: 16
                  },
                  color: textColor
                }
              },
              scales: {
                y: {
                  beginAtZero: true,
                  grid: {
                    color: gridColor
                  },
                  ticks: {
                    color: textColor
                  }
                },
                x: {
                  grid: {
                    display: false
                  },
                  ticks: {
                    color: textColor
                  }
                }
              }
            }
          });
        }
      }

      // Public API
      return {
        init,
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