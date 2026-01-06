<?php
session_start();
include '../../Conexao-e-Acesso-Seguranca/conexao.php';
require '../../Conexao-e-Acesso-Seguranca/acesso.php';
require '.././../Conexao-e-Acesso-Seguranca/funcoes_logs.php';

verificar_acesso(['gerente','funcionario-plus']);

// Dados do usuário logado
$uid = (int)$_SESSION['usuario_id'];
$user = $mysqli->query("SELECT id, nome, cargo, email, celular, bairro, foto_perfil FROM usuarios WHERE id=$uid")->fetch_assoc();

// Parâmetros de filtro
$periodo = isset($_GET['periodo']) ? $_GET['periodo'] : '30';
$ordenar = isset($_GET['ordenar']) ? $_GET['ordenar'] : 'pedidos';
$limite = isset($_GET['limite']) ? (int)$_GET['limite'] : 20;

// Validar valores
$periodos_validos = ['7', '30', '90', '180', '365', 'todos'];
if (!in_array($periodo, $periodos_validos)) {
    $periodo = '30';
}

$ordenacoes_validas = ['pedidos', 'valor', 'recencia'];
if (!in_array($ordenar, $ordenacoes_validas)) {
    $ordenar = 'pedidos';
}

// Construir a consulta SQL
$sql_where = $periodo !== 'todos' ? 
    "WHERE p.data_pedido >= DATE_SUB(CURDATE(), INTERVAL $periodo DAY)" : 
    "WHERE p.data_pedido IS NOT NULL";

$sql_order = "";
switch ($ordenar) {
    case 'valor':
        $sql_order = "ORDER BY total_gasto DESC";
        break;
    case 'recencia':
        $sql_order = "ORDER BY ultima_visita DESC";
        break;
    default:
        $sql_order = "ORDER BY total_pedidos DESC";
}

// Consulta principal
$clientes_frequentes = $mysqli->query("
    SELECT 
        p.nome_cliente,
        COUNT(p.id) as total_pedidos,
        SUM(p.valor_total) as total_gasto,
        MAX(p.data_pedido) as ultima_visita,
        GROUP_CONCAT(DISTINCT p.mesa_nome ORDER BY p.mesa_nome SEPARATOR ', ') as mesas_utilizadas,
        GROUP_CONCAT(DISTINCT DATE_FORMAT(p.data_pedido, '%d/%m/%Y') ORDER BY p.data_pedido DESC SEPARATOR '; ') as datas_pedidos
    FROM pedidos p
    $sql_where
    GROUP BY p.nome_cliente
    $sql_order
    LIMIT $limite
");

// Consulta para estatísticas
$estatisticas = $mysqli->query("
    SELECT 
        COUNT(DISTINCT nome_cliente) as total_clientes,
        AVG(total_pedidos) as media_pedidos,
        AVG(total_gasto) as media_gasto
    FROM (
        SELECT 
            p.nome_cliente,
            COUNT(p.id) as total_pedidos,
            SUM(p.valor_total) as total_gasto
        FROM pedidos p
        $sql_where
        GROUP BY p.nome_cliente
    ) as subquery
")->fetch_assoc();

// Formatar valores monetários
function formatarMoeda($valor) {
    return 'MZN ' . number_format($valor, 2, ',', '.');
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Relatório de Clientes Frequentes - Restaurante & Bar</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link rel="stylesheet" href="./../../css/admin3.css">
  <style>
    .relatorio-container {
      background: white;
      border-radius: 10px;
      box-shadow: 0 2px 10px rgba(0,0,0,0.1);
      padding: 20px;
      margin-top: 20px;
    }
    
    .filtros-relatorio {
      display: flex;
      gap: 15px;
      margin-bottom: 20px;
      flex-wrap: wrap;
      align-items: center;
    }
    
    .filtro-group {
      display: flex;
      align-items: center;
      gap: 8px;
    }
    
    .filtro-label {
      font-weight: bold;
      font-size: 0.9rem;
    }
    
    .filtro-select {
      padding: 8px 12px;
      border-radius: 4px;
      border: 1px solid #ddd;
      background: white;
    }
    
    .btn-exportar {
      padding: 8px 15px;
      background: #4CAF50;
      color: white;
      border: none;
      border-radius: 4px;
      cursor: pointer;
      display: flex;
      align-items: center;
      gap: 5px;
    }
    
    .btn-exportar:hover {
      background: #3e8e41;
    }
    
    .estatisticas {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
      gap: 15px;
      margin-bottom: 20px;
    }
    
    .estatistica-card {
      background: #f8f9fa;
      border-radius: 8px;
      padding: 15px;
    }
    
    .estatistica-valor {
      font-size: 1.5rem;
      font-weight: bold;
      color: #333;
    }
    
    .estatistica-label {
      font-size: 0.9rem;
      color: #666;
    }
    
    .tabela-clientes {
      width: 100%;
      border-collapse: collapse;
    }
    
    .tabela-clientes th {
      background: #f0f0f0;
      padding: 12px 15px;
      text-align: left;
      font-weight: bold;
      color: #333;
    }
    
    .tabela-clientes td {
      padding: 12px 15px;
      border-bottom: 1px solid #eee;
    }
    
    .tabela-clientes tr:hover {
      background: #f5f5f5;
    }
    
    .badge-pedidos {
      background: #e3f2fd;
      color: #1976d2;
      padding: 3px 8px;
      border-radius: 12px;
      font-size: 0.8rem;
      font-weight: bold;
    }
    
    .badge-valor {
      background: #e8f5e9;
      color: #2e7d32;
      padding: 3px 8px;
      border-radius: 12px;
      font-size: 0.8rem;
      font-weight: bold;
    }
    
    .sem-dados {
      text-align: center;
      padding: 40px;
      color: #666;
    }
    
    .sem-dados i {
      font-size: 3rem;
      margin-bottom: 15px;
      color: #ddd;
    }
    
    .paginacao {
      display: flex;
      justify-content: center;
      margin-top: 20px;
      gap: 5px;
    }
    
    .pagina-btn {
      padding: 8px 12px;
      border: 1px solid #ddd;
      background: white;
      cursor: pointer;
      border-radius: 4px;
    }
    
    .pagina-btn.active {
      background: #4CAF50;
      color: white;
      border-color: #4CAF50;
    }
    
    .pagina-btn:hover:not(.active) {
      background: #f0f0f0;
    }
    
    @media (max-width: 768px) {
      .tabela-clientes {
        display: block;
        overflow-x: auto;
      }
      
      .filtros-relatorio {
        flex-direction: column;
        align-items: flex-start;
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
      <h1>Relatório de Clientes Frequentes</h1>
      <div class="header-actions">
        <div class="search-box">
          <input type="text" placeholder="Pesquisar cliente...">
          <i class="fas fa-search"></i>
        </div>
      </div>
    </header>

    <!-- Filtros do Relatório -->
    <div class="relatorio-container">
      <form method="get" class="filtros-relatorio">
        <div class="filtro-group">
          <label class="filtro-label">Período:</label>
          <select name="periodo" class="filtro-select" onchange="this.form.submit()">
            <option value="7" <?= $periodo === '7' ? 'selected' : '' ?>>Últimos 7 dias</option>
            <option value="30" <?= $periodo === '30' ? 'selected' : '' ?>>Últimos 30 dias</option>
            <option value="90" <?= $periodo === '90' ? 'selected' : '' ?>>Últimos 90 dias</option>
            <option value="180" <?= $periodo === '180' ? 'selected' : '' ?>>Últimos 6 meses</option>
            <option value="365" <?= $periodo === '365' ? 'selected' : '' ?>>Últimos 12 meses</option>
            <option value="todos" <?= $periodo === 'todos' ? 'selected' : '' ?>>Todo o período</option>
          </select>
        </div>
        
        <div class="filtro-group">
          <label class="filtro-label">Ordenar por:</label>
          <select name="ordenar" class="filtro-select" onchange="this.form.submit()">
            <option value="pedidos" <?= $ordenar === 'pedidos' ? 'selected' : '' ?>>Nº de Pedidos</option>
            <option value="valor" <?= $ordenar === 'valor' ? 'selected' : '' ?>>Valor Gasto</option>
            <option value="recencia" <?= $ordenar === 'recencia' ? 'selected' : '' ?>>Data Recente</option>
          </select>
        </div>
        
        <div class="filtro-group">
          <label class="filtro-label">Limite:</label>
          <select name="limite" class="filtro-select" onchange="this.form.submit()">
            <option value="10" <?= $limite === 10 ? 'selected' : '' ?>>10 clientes</option>
            <option value="20" <?= $limite === 20 ? 'selected' : '' ?>>20 clientes</option>
            <option value="50" <?= $limite === 50 ? 'selected' : '' ?>>50 clientes</option>
            <option value="100" <?= $limite === 100 ? 'selected' : '' ?>>100 clientes</option>
          </select>
        </div>
        
        <button type="button" class="btn-exportar" onclick="exportarParaExcel()">
          <i class="fas fa-file-excel"></i> Exportar
        </button>
      </form>

      <!-- Estatísticas Resumidas -->
      <div class="estatisticas">
        <div class="estatistica-card">
          <div class="estatistica-valor"><?= $estatisticas['total_clientes'] ?? 0 ?></div>
          <div class="estatistica-label">Clientes Únicos</div>
        </div>
        
        <div class="estatistica-card">
          <div class="estatistica-valor"><?= number_format($estatisticas['media_pedidos'] ?? 0, 1) ?></div>
          <div class="estatistica-label">Média de Pedidos por Cliente</div>
        </div>
        
        <div class="estatistica-card">
          <div class="estatistica-valor"><?= formatarMoeda($estatisticas['media_gasto'] ?? 0) ?></div>
          <div class="estatistica-label">Ticket Médio</div>
        </div>
      </div>

      <!-- Tabela de Clientes -->
      <?php if ($clientes_frequentes && $clientes_frequentes->num_rows > 0): ?>
        <div class="table-responsive">
          <table class="tabela-clientes">
            <thead>
              <tr>
                <th>Cliente</th>
                <th>Pedidos</th>
                <th>Total Gasto</th>
                <th>Última Visita</th>
                <th>Mesas Utilizadas</th>
                <th>Ações</th>
              </tr>
            </thead>
            <tbody>
              <?php while ($cliente = $clientes_frequentes->fetch_assoc()): ?>
                <tr>
                  <td>
                    <strong><?= htmlspecialchars($cliente['nome_cliente']) ?></strong>
                    <div class="text-muted small"><?= substr($cliente['datas_pedidos'], 0, 50) ?>...</div>
                  </td>
                  <td><span class="badge-pedidos"><?= $cliente['total_pedidos'] ?></span></td>
                  <td><span class="badge-valor"><?= formatarMoeda($cliente['total_gasto']) ?></span></td>
                  <td><?= date('d/m/Y H:i', strtotime($cliente['ultima_visita'])) ?></td>
                  <td><?= $cliente['mesas_utilizadas'] ?: '--' ?></td>
                  <td>
                    <button class="action-btn action-btn-secondary" onclick="window.location.href='detalhes_cliente.php?nome=<?= urlencode($cliente['nome_cliente']) ?>'">
                      <i class="fas fa-eye"></i> Detalhes
                    </button>
                  </td>
                </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
        </div>
        
        <div class="paginacao">
          <button class="pagina-btn"><i class="fas fa-angle-left"></i></button>
          <button class="pagina-btn active">1</button>
          <button class="pagina-btn">2</button>
          <button class="pagina-btn">3</button>
          <button class="pagina-btn"><i class="fas fa-angle-right"></i></button>
        </div>
      <?php else: ?>
        <div class="sem-dados">
          <i class="fas fa-users-slash"></i>
          <h3>Nenhum cliente encontrado</h3>
          <p>Não há dados de clientes para o período selecionado.</p>
        </div>
      <?php endif; ?>
    </div>
  </main>

  <!-- Scripts -->
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/exceljs/dist/exceljs.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/file-saver/dist/FileSaver.min.js"></script>
  <script>
  // Exportar para Excel
  function exportarParaExcel() {
    // Criar um workbook Excel
    const workbook = new ExcelJS.Workbook();
    const worksheet = workbook.addWorksheet('Clientes Frequentes');
    
    // Adicionar cabeçalhos
    worksheet.addRow([
      'Cliente', 
      'Total de Pedidos', 
      'Total Gasto', 
      'Última Visita', 
      'Mesas Utilizadas',
      'Datas dos Pedidos'
    ]);
    
    // Formatar cabeçalhos
    worksheet.getRow(1).font = { bold: true };
    worksheet.getRow(1).fill = {
      type: 'pattern',
      pattern: 'solid',
      fgColor: { argb: 'FF4CAF50' }
    };
    worksheet.getRow(1).alignment = { vertical: 'middle', horizontal: 'center' };
    
    // Adicionar dados (simulação - na prática, você faria uma requisição AJAX para obter todos os dados)
    <?php 
    // Re-executar a consulta para exportação (sem limite)
    $export_query = $mysqli->query(str_replace("LIMIT $limite", "", $mysqli->query));
    if ($export_query && $export_query->num_rows > 0): 
    ?>
      <?php while ($cliente = $export_query->fetch_assoc()): ?>
        worksheet.addRow([
          '<?= addslashes($cliente['nome_cliente']) ?>',
          <?= $cliente['total_pedidos'] ?>,
          <?= $cliente['total_gasto'] ?>,
          '<?= date('d/m/Y H:i', strtotime($cliente['ultima_visita'])) ?>',
          '<?= addslashes($cliente['mesas_utilizadas'] ?: '--') ?>',
          '<?= addslashes($cliente['datas_pedidos']) ?>'
        ]);
      <?php endwhile; ?>
    <?php endif; ?>
    
    // Auto-filtrar colunas
    worksheet.autoFilter = {
      from: { row: 1, column: 1 },
      to: { row: 1, column: 6 }
    };
    
    // Ajustar largura das colunas
    worksheet.columns = [
      { width: 30 }, // Cliente
      { width: 15 }, // Pedidos
      { width: 15 }, // Total Gasto
      { width: 20 }, // Última Visita
      { width: 20 }, // Mesas
      { width: 40 }  // Datas
    ];
    
    // Formatar coluna de valores monetários
    worksheet.getColumn(3).numFmt = '"R$"#,##0.00';
    
    // Gerar arquivo Excel
    workbook.xlsx.writeBuffer().then(function(buffer) {
      const blob = new Blob([buffer], {type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'});
      saveAs(blob, 'Clientes_Frequentes_<?= date('Y-m-d') ?>.xlsx');
    });
  }
  
  // Pesquisa de clientes
  $('.search-box input').on('keyup', function(e) {
    if (e.key === 'Enter') {
      const termo = $(this).val().trim();
      if (termo) {
        window.location.href = `relatorio_clientes.php?search=${encodeURIComponent(termo)}`;
      }
    }
  });
  </script>
</body>
</html>