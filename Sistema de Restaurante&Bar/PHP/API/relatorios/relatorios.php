<?php
session_start();
include '../../Conexao-e-Acesso-Seguranca/conexao.php';
require '../../Conexao-e-Acesso-Seguranca/acesso.php';
require '../../Conexao-e-Acesso-Seguranca/funcoes_logs.php';

verificar_acesso(['patrao', 'gerente']);

// Dados do usuário logado
$uid = (int)$_SESSION['usuario_id'];
$user = $mysqli->query("SELECT id, nome, cargo, foto_perfil FROM usuarios WHERE id=$uid")->fetch_assoc();

// Processar filtros
$filtro_tipo = $_GET['tipo'] ?? 'vendas';
$filtro_data_inicio = $_GET['data_inicio'] ?? date('Y-m-01');
$filtro_data_fim = $_GET['data_fim'] ?? date('Y-m-d');

// Consultas para relatórios
$relatorio = [];
$titulo = '';

switch ($filtro_tipo) {
    case 'vendas':
        $titulo = 'Relatório de Vendas';
        $relatorio = $mysqli->query("
            SELECT DATE(p.data_pedido) as data, 
                   COUNT(*) as total_pedidos,
                   SUM(p.valor_total) as valor_total,
                   AVG(p.valor_total) as ticket_medio
            FROM pedidos p
            WHERE p.data_pedido BETWEEN '$filtro_data_inicio 00:00:00' AND '$filtro_data_fim 23:59:59'
            AND p.status = 'pago'
            GROUP BY DATE(p.data_pedido)
            ORDER BY data DESC
        ")->fetch_all(MYSQLI_ASSOC);
        break;
        
    case 'produtos':
        $titulo = 'Relatório de Produtos Mais Vendidos';
        $relatorio = $mysqli->query("
            SELECT c.nome, 
                   SUM(pi.quantidade) as total_vendido,
                   SUM(pi.quantidade * pi.preco_unitario) as valor_total
            FROM pedido_itens pi
            JOIN cardapio_dia c ON pi.produto_id = c.id
            JOIN pedidos p ON pi.pedido_id = p.id
            WHERE p.data_pedido BETWEEN '$filtro_data_inicio 00:00:00' AND '$filtro_data_fim 23:59:59'
            AND p.status = 'pago'
            GROUP BY pi.produto_id
            ORDER BY total_vendido DESC
            LIMIT 10
        ")->fetch_all(MYSQLI_ASSOC);
        break;
        
    case 'bebidas':
        $titulo = 'Relatório de Bebidas Mais Vendidas';
        $relatorio = $mysqli->query("
            SELECT b.nome, 
                   SUM(pi.quantidade) as total_vendido,
                   SUM(pi.quantidade * pi.preco_unitario) as valor_total
            FROM pedido_itens pi
            JOIN bebidas b ON pi.produto_id = b.id
            JOIN pedidos p ON pi.pedido_id = p.id
            WHERE p.data_pedido BETWEEN '$filtro_data_inicio 00:00:00' AND '$filtro_data_fim 23:59:59'
            AND p.status = 'pago'
            GROUP BY pi.produto_id
            ORDER BY total_vendido DESC
            LIMIT 10
        ")->fetch_all(MYSQLI_ASSOC);
        break;
        
    case 'reservas':
        $titulo = 'Relatório de Reservas';
        $relatorio = $mysqli->query("
            SELECT DATE(r.data_reserva) as data,
                   COUNT(*) as total_reservas,
                   SUM(r.num_pessoas) as total_pessoas,
                   AVG(r.num_pessoas) as media_pessoas
            FROM reservas r
            WHERE r.data_reserva BETWEEN '$filtro_data_inicio' AND '$filtro_data_fim'
            GROUP BY DATE(r.data_reserva)
            ORDER BY data DESC
        ")->fetch_all(MYSQLI_ASSOC);
        break;
        
    case 'movimentacoes':
        $titulo = 'Relatório de Movimentações do Bar';
        $relatorio = $mysqli->query("
            SELECT b.nome, 
                   m.tipo,
                   SUM(m.quantidade) as quantidade,
                   m.motivo,
                   u.nome as responsavel,
                   DATE(m.data_movimentacao) as data
            FROM movimentacoes_bar m
            JOIN bebidas b ON m.bebida_id = b.id
            LEFT JOIN usuarios u ON m.usuario_id = u.id
            WHERE m.data_movimentacao BETWEEN '$filtro_data_inicio 00:00:00' AND '$filtro_data_fim 23:59:59'
            GROUP BY m.bebida_id, m.tipo, DATE(m.data_movimentacao)
            ORDER BY m.data_movimentacao DESC
        ")->fetch_all(MYSQLI_ASSOC);
        break;
}

// Gerar CSV se solicitado
if (isset($_GET['exportar']) && $_GET['exportar'] == 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=relatorio_' . $filtro_tipo . '.csv');
    
    $output = fopen('php://output', 'w');
    
    // Cabeçalho
    if (!empty($relatorio)) {
        fputcsv($output, array_keys($relatorio[0]));
    }
    
    // Dados
    foreach ($relatorio as $linha) {
        fputcsv($output, $linha);
    }
    
    fclose($output);
    exit;
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Relatórios - Restaurante & Bar</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link rel="stylesheet" href="../../css/admin3.css">
  <style>
    .relatorios-container {
      display: grid;
      grid-template-columns: 250px 1fr;
      gap: 20px;
    }
    
    .filtros-relatorio {
      background: white;
      border-radius: 10px;
      padding: 20px;
      box-shadow: 0 2px 10px rgba(0,0,0,0.1);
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
    .form-group select {
      width: 100%;
      padding: 8px;
      border: 1px solid #ddd;
      border-radius: 4px;
    }
    
    .relatorio-tabela {
      width: 100%;
      border-collapse: collapse;
      margin-top: 20px;
    }
    
    .relatorio-tabela th, 
    .relatorio-tabela td {
      padding: 12px 15px;
      text-align: left;
      border-bottom: 1px solid #ddd;
    }
    
    .relatorio-tabela th {
      background-color: #f5f5f5;
      font-weight: 600;
    }
    
    .relatorio-tabela tr:hover {
      background-color: #f9f9f9;
    }
    
    .numero {
      text-align: right;
    }
    
    .acoes-relatorio {
      margin-top: 20px;
      display: flex;
      gap: 10px;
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
        <li class="active"><a href="../relatorios.php"><i class="fas fa-chart-line"></i> Relatórios</a></li>
        <li><a href="../configuracoes.php"><i class="fas fa-cog"></i> Configurações</a></li>
      </ul>
    </nav>

    <div class="sidebar-footer">
      <a href="../logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Sair</a>
    </div>
  </aside>

  <!-- Conteúdo Principal -->
  <main class="main-content">
    <header class="main-header">
      <h1><?= $titulo ?></h1>
      <div class="header-actions">
        <a href="?<?= http_build_query(array_merge($_GET, ['exportar' => 'csv'])) ?>" class="btn-primary">
          <i class="fas fa-file-export"></i> Exportar CSV
        </a>
      </div>
    </header>

    <div class="relatorios-container">
      <!-- Filtros -->
      <div class="filtros-relatorio">
        <h3>Filtros</h3>
        <form method="get">
          <div class="form-group">
            <label for="tipo">Tipo de Relatório</label>
            <select id="tipo" name="tipo">
              <option value="vendas" <?= $filtro_tipo == 'vendas' ? 'selected' : '' ?>>Vendas</option>
              <option value="produtos" <?= $filtro_tipo == 'produtos' ? 'selected' : '' ?>>Produtos Mais Vendidos</option>
              <option value="bebidas" <?= $filtro_tipo == 'bebidas' ? 'selected' : '' ?>>Bebidas Mais Vendidas</option>
              <option value="reservas" <?= $filtro_tipo == 'reservas' ? 'selected' : '' ?>>Reservas</option>
              <option value="movimentacoes" <?= $filtro_tipo == 'movimentacoes' ? 'selected' : '' ?>>Movimentações do Bar</option>
            </select>
          </div>
          
          <div class="form-group">
            <label for="data_inicio">Data Início</label>
            <input type="date" id="data_inicio" name="data_inicio" value="<?= $filtro_data_inicio ?>">
          </div>
          
          <div class="form-group">
            <label for="data_fim">Data Fim</label>
            <input type="date" id="data_fim" name="data_fim" value="<?= $filtro_data_fim ?>">
          </div>
          
          <button type="submit" class="btn-submit">Aplicar Filtros</button>
        </form>
      </div>
      
      <!-- Resultados -->
      <div class="relatorio-resultados">
        <h3>Resultados: <?= date('d/m/Y', strtotime($filtro_data_inicio)) ?> a <?= date('d/m/Y', strtotime($filtro_data_fim)) ?></h3>
        
        <?php if (!empty($relatorio)): ?>
          <table class="relatorio-tabela">
            <thead>
              <tr>
                <?php foreach (array_keys($relatorio[0]) as $coluna): ?>
                  <th><?= ucfirst(str_replace('_', ' ', $coluna)) ?></th>
                <?php endforeach; ?>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($relatorio as $linha): ?>
                <tr>
                  <?php foreach ($linha as $valor): ?>
                    <td class="<?= is_numeric($valor) ? 'numero' : '' ?>">
                      <?php 
                        if (is_numeric($valor)) {
                          echo number_format($valor, 2, ',', '.');
                        } else {
                          echo htmlspecialchars($valor);
                        }
                      ?>
                    </td>
                  <?php endforeach; ?>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        <?php else: ?>
          <div class="alert alert-info">
            Nenhum dado encontrado para os filtros selecionados.
          </div>
        <?php endif; ?>
        
        <div class="acoes-relatorio">
          <a href="?<?= http_build_query(array_merge($_GET, ['exportar' => 'csv'])) ?>" class="btn-primary">
            <i class="fas fa-file-export"></i> Exportar CSV
          </a>
        </div>
      </div>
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