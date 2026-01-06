<?php
session_start();
include 'db.php';

if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit();
}


// Definir período padrão (mês atual)
$data_inicio = date('Y-m-01');
$data_fim = date('Y-m-t');

// Processar filtro
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $periodo = $_POST['periodo'];
    
    switch ($periodo) {
        case 'hoje':
            $data_inicio = $data_fim = date('Y-m-d');
            break;
        case 'semana':
            $data_inicio = date('Y-m-d', strtotime('monday this week'));
            $data_fim = date('Y-m-d', strtotime('sunday this week'));
            break;
        case 'mes':
            $data_inicio = date('Y-m-01');
            $data_fim = date('Y-m-t');
            break;
        case 'trimestre':
            $mes_atual = date('n');
            $trimestre = ceil($mes_atual / 3);
            $primeiro_mes_trimestre = (($trimestre - 1) * 3) + 1;
            $ultimo_mes_trimestre = $trimestre * 3;
            
            $data_inicio = date('Y') . '-' . str_pad($primeiro_mes_trimestre, 2, '0', STR_PAD_LEFT) . '-01';
            $data_fim = date('Y') . '-' . str_pad($ultimo_mes_trimestre, 2, '0', STR_PAD_LEFT) . '-' . 
                        date('t', strtotime(date('Y') . '-' . str_pad($ultimo_mes_trimestre, 2, '0', STR_PAD_LEFT) . '-01'));
            break;
        case 'semestre':
            $mes_atual = date('n');
            $semestre = ceil($mes_atual / 6);
            $primeiro_mes_semestre = (($semestre - 1) * 6) + 1;
            $ultimo_mes_semestre = $semestre * 6;
            
            $data_inicio = date('Y') . '-' . str_pad($primeiro_mes_semestre, 2, '0', STR_PAD_LEFT) . '-01';
            $data_fim = date('Y') . '-' . str_pad($ultimo_mes_semestre, 2, '0', STR_PAD_LEFT) . '-' . 
                        date('t', strtotime(date('Y') . '-' . str_pad($ultimo_mes_semestre, 2, '0', STR_PAD_LEFT) . '-01'));
            break;
        case 'personalizado':
            $data_inicio = $_POST['data_inicio'];
            $data_fim = $_POST['data_fim'];
            break;
    }
}

// Obter dados para o relatório
$total_vendas = 0;
$quantidade_vendas = 0;
$produtos_vendidos = 0;
$media_diaria = 0;

// Total de vendas e quantidade
$query = "SELECT COUNT(*) as quantidade, SUM(total) as total 
          FROM vendas 
          WHERE DATE(data_venda) BETWEEN '$data_inicio' AND '$data_fim'";
$result = $mysqli->query($query);
if ($result && $row = $result->fetch_assoc()) {
    $quantidade_vendas = $row['quantidade'];
    $total_vendas = $row['total'] ? $row['total'] : 0;
}

// Produtos vendidos
$query = "SELECT SUM(quantidade) as total 
          FROM itens_venda iv 
          JOIN vendas v ON iv.venda_id = v.id 
          WHERE DATE(v.data_venda) BETWEEN '$data_inicio' AND '$data_fim'";
$result = $mysqli->query($query);
if ($result && $row = $result->fetch_assoc()) {
    $produtos_vendidos = $row['total'] ? $row['total'] : 0;
}

// Média diária
$dias = (strtotime($data_fim) - strtotime($data_inicio)) / (60 * 60 * 24) + 1;
$media_diaria = $dias > 0 ? $total_vendas / $dias : 0;

// Vendas por categoria
$vendas_por_categoria = [];
$query = "SELECT c.nome as categoria, SUM(iv.subtotal) as total 
          FROM itens_venda iv 
          JOIN produtos p ON iv.produto_id = p.id 
          JOIN categorias c ON p.categoria_id = c.id 
          JOIN vendas v ON iv.venda_id = v.id 
          WHERE DATE(v.data_venda) BETWEEN '$data_inicio' AND '$data_fim' 
          GROUP BY c.nome 
          ORDER BY total DESC";
$result = $mysqli->query($query);
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $vendas_por_categoria[] = $row;
    }
}

// Vendas por dia (para gráfico)
$vendas_por_dia = [];
$query = "SELECT DATE(data_venda) as dia, SUM(total) as total 
          FROM vendas 
          WHERE DATE(data_venda) BETWEEN '$data_inicio' AND '$data_fim' 
          GROUP BY DATE(data_venda) 
          ORDER BY dia";
$result = $mysqli->query($query);
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $vendas_por_dia[] = $row;
    }
}

// Produtos mais vendidos
$produtos_mais_vendidos = [];
$query = "SELECT p.nome, SUM(iv.quantidade) as quantidade, SUM(iv.subtotal) as total 
          FROM itens_venda iv 
          JOIN produtos p ON iv.produto_id = p.id 
          JOIN vendas v ON iv.venda_id = v.id 
          WHERE DATE(v.data_venda) BETWEEN '$data_inicio' AND '$data_fim' 
          GROUP BY p.nome 
          ORDER BY quantidade DESC 
          LIMIT 10";
$result = $mysqli->query($query);
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $produtos_mais_vendidos[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Relatórios - Sistema de Estoque</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/index.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <?php include 'includes/header_gerente1.php'; ?>
    
    <div class="container">
        <h1>Relatórios de Vendas</h1>
        
        <div class="filtro-relatorio">
            <form method="POST" action="relatorios.php">
                <div class="form-row">
                    <div class="form-group">
                        <label for="periodo">Período:</label>
                        <select id="periodo" name="periodo" onchange="toggleCustomDate()">
                            <option value="hoje">Hoje</option>
                            <option value="semana">Esta Semana</option>
                            <option value="mes" selected>Este Mês</option>
                            <option value="trimestre">Este Trimestre</option>
                            <option value="semestre">Este Semestre</option>
                            <option value="personalizado">Personalizado</option>
                        </select>
                    </div>
                    
                    <div id="custom-date" style="display: none;">
                        <div class="form-group">
                            <label for="data_inicio">Data Início:</label>
                            <input type="date" id="data_inicio" name="data_inicio" value="<?php echo $data_inicio; ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="data_fim">Data Fim:</label>
                            <input type="date" id="data_fim" name="data_fim" value="<?php echo $data_fim; ?>">
                        </div>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">Filtrar</button>
                </div>
            </form>
        </div>
        
        <div class="resumo-periodo">
            <h2>Resumo do Período: <?php echo date('d/m/Y', strtotime($data_inicio)); ?> a <?php echo date('d/m/Y', strtotime($data_fim)); ?></h2>
            
            <div class="card-container">
                <div class="card">
                    <div class="card-icon blue">
                        <i class="fas fa-shopping-cart"></i>
                    </div>
                    <div class="card-content">
                        <h3>Vendas Realizadas</h3>
                        <p><?php echo $quantidade_vendas; ?></p>
                    </div>
                </div>
                
                <div class="card">
                    <div class="card-icon green">
                        <i class="fas fa-money-bill-wave"></i>
                    </div>
                    <div class="card-content">
                        <h3>Total em Vendas</h3>
                        <p><?php echo number_format($total_vendas, 2, ',', '.'); ?> MZN</p>
                    </div>
                </div>
                
                <div class="card">
                    <div class="card-icon orange">
                        <i class="fas fa-box-open"></i>
                    </div>
                    <div class="card-content">
                        <h3>Produtos Vendidos</h3>
                        <p><?php echo $produtos_vendidos; ?></p>
                    </div>
                </div>
                
                <div class="card">
                    <div class="card-icon purple">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <div class="card-content">
                        <h3>Média Diária</h3>
                        <p><?php echo number_format($media_diaria, 2, ',', '.'); ?> MZN</p>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="grid-container">
            <div class="grafico-container">
                <h2>Vendas por Dia</h2>
                <canvas id="graficoVendas"></canvas>
            </div>
            
            <div class="tabela-container">
                <h2>Vendas por Categoria</h2>
                <table>
                    <thead>
                        <tr>
                            <th>Categoria</th>
                            <th>Total (MZN)</th>
                            <th>%</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($vendas_por_categoria as $categoria): ?>
                        <tr>
                            <td><?php echo $categoria['categoria']; ?></td>
                            <td><?php echo number_format($categoria['total'], 2, ',', '.'); ?></td>
                            <td><?php echo $total_vendas > 0 ? number_format(($categoria['total'] / $total_vendas) * 100, 2, ',', '.') : '0.00'; ?>%</td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <div class="produtos-mais-vendidos">
            <h2>Produtos Mais Vendidos</h2>
            <table>
                <thead>
                    <tr>
                        <th>Produto</th>
                        <th>Quantidade</th>
                        <th>Total (MZN)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($produtos_mais_vendidos as $produto): ?>
                    <tr>
                        <td><?php echo $produto['nome']; ?></td>
                        <td><?php echo $produto['quantidade']; ?></td>
                        <td><?php echo number_format($produto['total'], 2, ',', '.'); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <?php include 'includes/footer.php'; ?>
    <script src="js/script.js"></script>
    <script src="js/index.js"></script>
    <script>
        function toggleCustomDate() {
            const periodo = document.getElementById('periodo').value;
            const customDate = document.getElementById('custom-date');
            
            if (periodo === 'personalizado') {
                customDate.style.display = 'flex';
            } else {
                customDate.style.display = 'none';
            }
        }
        
        // Gráfico de vendas por dia
        const ctx = document.getElementById('graficoVendas').getContext('2d');
        const vendasPorDia = <?php echo json_encode($vendas_por_dia); ?>;
        
        const labels = vendasPorDia.map(item => item.dia);
        const data = vendasPorDia.map(item => item.total);
        
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Vendas por Dia (MZN)',
                    data: data,
                    backgroundColor: 'rgba(54, 162, 235, 0.5)',
                    borderColor: 'rgba(54, 162, 235, 1)',
                    borderWidth: 1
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
        
        // Verificar se precisa mostrar datas personalizadas
        toggleCustomDate();
    </script>
</body>
</html>