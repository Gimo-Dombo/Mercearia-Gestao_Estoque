<?php
session_start();
include '../../Conexao-e-Acesso-Seguranca/conexao.php';
require '../../Conexao-e-Acesso-Seguranca/acesso.php';
require '../../Conexao-e-Acesso-Seguranca/funcoes_logs.php';

verificar_acesso(['gerente','funcionario-plus']);

// Dados do usuário logado
$uid = (int)$_SESSION['usuario_id'];
$user = $mysqli->query("SELECT id, nome, cargo, email, celular, bairro, foto_perfil FROM usuarios WHERE id=$uid")->fetch_assoc();

// Parâmetros de filtro
$periodo = isset($_GET['periodo']) ? $_GET['periodo'] : '30';
$categoria = isset($_GET['categoria']) ? $_GET['categoria'] : 'todas';
$limite = isset($_GET['limite']) ? (int)$_GET['limite'] : 10;

// Validar valores
$periodos_validos = ['7', '30', '90', '180', '365', 'todos'];
if (!in_array($periodo, $periodos_validos)) {
    $periodo = '30';
}

// Obter categorias disponíveis
$categorias = $mysqli->query("SELECT DISTINCT categoria FROM cardapio_dia WHERE categoria IS NOT NULL");
$categorias_disponiveis = [];
while ($cat = $categorias->fetch_assoc()) {
    $categorias_disponiveis[] = $cat['categoria'];
}

// Construir a consulta SQL
$sql_where = "WHERE 1=1";

if ($periodo !== 'todos') {
    $sql_where .= " AND DATE(pedidos.data_pedido) >= DATE_SUB(CURDATE(), INTERVAL $periodo DAY)";
}

if ($categoria !== 'todas' && in_array($categoria, $categorias_disponiveis)) {
    $sql_where .= " AND cardapio_dia.categoria = '" . $mysqli->real_escape_string($categoria) . "'";
}

// Consulta principal
$produtos_mais_vendidos = $mysqli->query("
    SELECT 
        cardapio_dia.id,
        cardapio_dia.nome,
        cardapio_dia.categoria,
        cardapio_dia.preco,
        COUNT(pedidos.id) as total_vendido,
        SUM(pedidos.valor_total) as total_faturado,
        GROUP_CONCAT(DISTINCT DATE_FORMAT(pedidos.data_pedido, '%d/%m/%Y') ORDER BY pedidos.data_pedido DESC SEPARATOR '; ') as datas_vendas
    FROM pedidos
    JOIN cardapio_dia ON pedidos.produto_id = cardapio_dia.id
    $sql_where
    GROUP BY pedidos.produto_id
    ORDER BY total_vendido DESC
    LIMIT $limite
");

// Consulta para estatísticas
$estatisticas = $mysqli->query("
    SELECT 
        COUNT(DISTINCT pedidos.produto_id) as total_produtos,
        SUM(pedidos.valor_total) as faturamento_total,
        AVG(subquery.media_vendas) as media_vendas
    FROM pedidos
    JOIN (
        SELECT 
            produto_id, 
            COUNT(id) as media_vendas
        FROM pedidos
        $sql_where
        GROUP BY produto_id
    ) as subquery ON pedidos.produto_id = subquery.produto_id
")->fetch_assoc();

// Formatar valores monetários
function formatarMoeda($valor) {
    return 'MZN ' . number_format($valor ?: 0, 2, ',', '.');
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Relatório de Produtos Mais Vendidos - Restaurante & Bar</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link rel="stylesheet" href="./../../css/admin3.css">
   <link rel="stylesheet" href="./../../css/mais_vendido.css">
  <style>
    /* Estilos mantidos iguais */
    .relatorio-container {
      background: white;
      border-radius: 10px;
      box-shadow: 0 2px 10px rgba(0,0,0,0.1);
      padding: 20px;
      margin-top: 20px;
    }
    
    /* ... (outros estilos permanecem iguais) ... */
  </style>
</head>
<body class="dashboard-gerente">

  <!-- Conteúdo Principal -->
  <main class="main-content">
    <header class="main-header">
      <h1>Relatório de Produtos Mais Vendidos</h1>
      <div class="header-actions">
        <div class="search-box">
          <input type="text" placeholder="Pesquisar produto..." id="searchInput">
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
          <label class="filtro-label">Categoria:</label>
          <select name="categoria" class="filtro-select" onchange="this.form.submit()">
            <option value="todas" <?= $categoria === 'todas' ? 'selected' : '' ?>>Todas Categorias</option>
            <?php foreach ($categorias_disponiveis as $cat): ?>
              <option value="<?= htmlspecialchars($cat) ?>" <?= $categoria === $cat ? 'selected' : '' ?>>
                <?= htmlspecialchars($cat) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        
        <div class="filtro-group">
          <label class="filtro-label">Limite:</label>
          <select name="limite" class="filtro-select" onchange="this.form.submit()">
            <option value="5" <?= $limite === 5 ? 'selected' : '' ?>>Top 5</option>
            <option value="10" <?= $limite === 10 ? 'selected' : '' ?>>Top 10</option>
            <option value="20" <?= $limite === 20 ? 'selected' : '' ?>>Top 20</option>
            <option value="50" <?= $limite === 50 ? 'selected' : '' ?>>Top 50</option>
          </select>
        </div>
        
        <button type="button" class="btn-exportar" onclick="exportarParaExcel()">
          <i class="fas fa-file-excel"></i> Exportar
        </button>
      </form>

      <!-- Estatísticas Resumidas -->
      <div class="estatisticas">
        <div class="estatistica-card">
          <div class="estatistica-valor"><?= $estatisticas['total_produtos'] ?? 0 ?></div>
          <div class="estatistica-label">Produtos Vendidos</div>
        </div>
        
        <div class="estatistica-card">
          <div class="estatistica-valor"><?= formatarMoeda($estatisticas['faturamento_total'] ?? 0) ?></div>
          <div class="estatistica-label">Faturamento Total</div>
        </div>
        
        <div class="estatistica-card">
          <div class="estatistica-valor"><?= number_format($estatisticas['media_vendas'] ?? 0, 1) ?></div>
          <div class="estatistica-label">Média de Vendas por Produto</div>
        </div>
      </div>

      <!-- Lista de Produtos -->
      <?php if ($produtos_mais_vendidos && $produtos_mais_vendidos->num_rows > 0): ?>
        <?php 
          // Calcular máximo de vendas para a barra de progresso
          $max_vendas = 0;
          $produtos_data = [];
          while ($produto = $produtos_mais_vendidos->fetch_assoc()) {
            if ($produto['total_vendido'] > $max_vendas) {
              $max_vendas = $produto['total_vendido'];
            }
            $produtos_data[] = $produto;
          }
        ?>
        
        <div class="lista-produtos" id="produtosList">
          <?php foreach ($produtos_data as $produto): ?>
            <div class="produto-item">
              <div class="produto-info">
                <div class="produto-nome"><?= htmlspecialchars($produto['nome']) ?></div>
                <div class="produto-categoria"><?= htmlspecialchars($produto['categoria']) ?></div>
                <div class="produto-datas">Vendido em: <?= substr($produto['datas_vendas'], 0, 50) ?>...</div>
              </div>
              
              <div class="produto-stats">
                <div class="produto-vendas"><?= $produto['total_vendido'] ?> vendas</div>
                <div class="produto-faturamento"><?= formatarMoeda($produto['total_faturado']) ?></div>
              </div>
              
              <div class="progress-container">
                <div class="progress-bar" style="width: <?= ($produto['total_vendido'] / $max_vendas) * 100 ?>%"></div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php else: ?>
        <div class="sem-dados">
          <i class="fas fa-box-open"></i>
          <h3>Nenhum produto encontrado</h3>
          <p>Não há dados de vendas para o período e filtros selecionados.</p>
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
    const worksheet = workbook.addWorksheet('Produtos Mais Vendidos');
    
    // Adicionar cabeçalhos
    worksheet.addRow([
      'Produto', 
      'Categoria',
      'Preço Unitário',
      'Total Vendido', 
      'Total Faturado',
      'Datas das Vendas'
    ]);
    
    // Formatar cabeçalhos
    worksheet.getRow(1).font = { bold: true };
    worksheet.getRow(1).fill = {
      type: 'pattern',
      pattern: 'solid',
      fgColor: { argb: 'FF4CAF50' }
    };
    worksheet.getRow(1).alignment = { vertical: 'middle', horizontal: 'center' };
    
    // Adicionar dados via AJAX para garantir todos os registros
    fetch('exportar_produtos.php?<?= http_build_query($_GET) ?>')
      .then(response => response.json())
      .then(data => {
        data.forEach(produto => {
          worksheet.addRow([
            produto.nome,
            produto.categoria,
            produto.preco,
            produto.total_vendido,
            produto.total_faturado,
            produto.datas_vendas
          ]);
        });
        
        // Auto-filtrar colunas
        worksheet.autoFilter = {
          from: { row: 1, column: 1 },
          to: { row: 1, column: 6 }
        };
        
        // Ajustar largura das colunas
        worksheet.columns = [
          { width: 30 }, // Produto
          { width: 20 }, // Categoria
          { width: 15 }, // Preço
          { width: 15 }, // Vendido
          { width: 15 }, // Faturado
          { width: 40 }  // Datas
        ];
        
        // Formatar colunas monetárias
        worksheet.getColumn(3).numFmt = '"MZN"#,##0.00';
        worksheet.getColumn(5).numFmt = '"MZN"#,##0.00';
        
        // Gerar arquivo Excel
        return workbook.xlsx.writeBuffer();
      })
      .then(buffer => {
        const blob = new Blob([buffer], {type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'});
        saveAs(blob, 'Produtos_Mais_Vendidos_<?= date('Y-m-d') ?>.xlsx');
      })
      .catch(error => {
        console.error('Erro ao exportar:', error);
        alert('Erro ao exportar os dados. Por favor, tente novamente.');
      });
  }
  
  // Pesquisa de produtos na lista
  $('#searchInput').on('keyup', function() {
    const value = $(this).val().toLowerCase();
    $('#produtosList .produto-item').filter(function() {
      $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1)
    });
  });
  </script>
</body>
</html>