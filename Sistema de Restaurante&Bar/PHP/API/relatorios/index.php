<?php
session_start();
include '../../Conexao-e-Acesso-Seguranca/conexao.php';


if (!isset($_SESSION['usuario_id'])) {
    header("Location: ./PHP/Login-RegistoUtilizadores/login.html?erro=nao_autenticado");
    exit;
}

$uid = (int)$_SESSION['usuario_id'];
$sql = "SELECT * FROM usuarios WHERE id = $uid";
$res = $mysqli->query($sql);
$user = $res->fetch_assoc();

// Filtros
$relatorio = isset($_GET['relatorio']) ? $_GET['relatorio'] : 'vendas';
$periodo = isset($_GET['periodo']) ? $_GET['periodo'] : 'mes';
$data_inicio = isset($_GET['data_inicio']) ? $_GET['data_inicio'] : '';
$data_fim = isset($_GET['data_fim']) ? $_GET['data_fim'] : '';

// Dados para os relatórios
$dados = [];
$titulo = '';

switch ($relatorio) {
    case 'vendas':
        $titulo = 'Relatório de Vendas';
        
        $sql = "SELECT DATE(data_pedido) as data, SUM(valor_total) as total, COUNT(*) as pedidos 
                FROM pedidos";
        
        if ($periodo === 'personalizado' && $data_inicio && $data_fim) {
            $sql .= " WHERE DATE(data_pedido) BETWEEN '$data_inicio' AND '$data_fim'";
        } elseif ($periodo === 'hoje') {
            $sql .= " WHERE DATE(data_pedido) = CURDATE()";
        } elseif ($periodo === 'semana') {
            $sql .= " WHERE YEARWEEK(data_pedido, 1) = YEARWEEK(CURDATE(), 1)";
        } elseif ($periodo === 'mes') {
            $sql .= " WHERE MONTH(data_pedido) = MONTH(CURDATE()) 
                      AND YEAR(data_pedido) = YEAR(CURDATE())";
        } elseif ($periodo === 'ano') {
            $sql .= " WHERE YEAR(data_pedido) = YEAR(CURDATE())";
        }
        
        $sql .= " GROUP BY DATE(data_pedido) ORDER BY data";
        
        $dados = $mysqli->query($sql);
        break;
        
    case 'clientes':
        $titulo = 'Relatório de Clientes';
        // Consulta para clientes
        break;
        
    case 'produtos':
        $titulo = 'Relatório de Produtos Mais Vendidos';
        // Consulta para produtos
        break;
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $titulo ?> | <?= htmlspecialchars($user['nome']) ?></title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../../../CSS/admin5.css">
</head>
<body class="admin-dashboard">
   
    
    <div class="admin-container">
  
        
        <main class="admin-main">
            <header class="admin-header">
                <div class="header-left">
                    <h1><?= $titulo ?></h1>
                    <p class="welcome-message">Bem-vindo, <?= htmlspecialchars($user['nome']) ?></p>
                </div>
                <div class="header-right">
                    <button class="btn-primary" id="btn-exportar">
                        <i class="fas fa-file-export"></i> Exportar
                    </button>
                </div>
            </header>

            <div class="relatorios-grid">
                <section class="filtros-section">
                    <h2><i class="fas fa-filter"></i> Filtros</h2>
                    
                    <form method="GET" class="form-filtros">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="relatorio">Relatório</label>
                                <select id="relatorio" name="relatorio">
                                    <option value="vendas" <?= $relatorio === 'vendas' ? 'selected' : '' ?>>Vendas</option>
                                    <option value="clientes" <?= $relatorio === 'clientes' ? 'selected' : '' ?>>Clientes</option>
                                    <option value="produtos" <?= $relatorio === 'produtos' ? 'selected' : '' ?>>Produtos</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="periodo">Período</label>
                                <select id="periodo" name="periodo">
                                    <option value="hoje" <?= $periodo === 'hoje' ? 'selected' : '' ?>>Hoje</option>
                                    <option value="semana" <?= $periodo === 'semana' ? 'selected' : '' ?>>Esta Semana</option>
                                    <option value="mes" <?= $periodo === 'mes' ? 'selected' : '' ?>>Este Mês</option>
                                    <option value="ano" <?= $periodo === 'ano' ? 'selected' : '' ?>>Este Ano</option>
                                    <option value="personalizado" <?= $periodo === 'personalizado' ? 'selected' : '' ?>>Personalizado</option>
                                </select>
                            </div>
                            
                            <div class="form-group" id="grupo-data-inicio" style="<?= $periodo !== 'personalizado' ? 'display: none;' : '' ?>">
                                <label for="data_inicio">Data Início</label>
                                <input type="date" id="data_inicio" name="data_inicio" value="<?= $data_inicio ?>">
                            </div>
                            
                            <div class="form-group" id="grupo-data-fim" style="<?= $periodo !== 'personalizado' ? 'display: none;' : '' ?>">
                                <label for="data_fim">Data Fim</label>
                                <input type="date" id="data_fim" name="data_fim" value="<?= $data_fim ?>">
                            </div>
                            
                            <div class="form-group">
                                <button type="submit" class="btn-primary">
                                    <i class="fas fa-filter"></i> Aplicar Filtros
                                </button>
                            </div>
                        </div>
                    </form>
                </section>
                
                <section class="dados-section">
                    <h2><i class="fas fa-chart-bar"></i> Dados</h2>
                    
                    <div class="chart-container">
                        <canvas id="relatorioChart"></canvas>
                    </div>
                    
                    <div class="tabela-dados">
                        <table>
                            <thead>
                                <tr>
                                    <th>Data</th>
                                    <th>Total de Vendas</th>
                                    <th>Nº de Pedidos</th>
                                    <th>Ticket Médio</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($dados && $dados->num_rows > 0): ?>
                                    <?php while ($linha = $dados->fetch_assoc()): ?>
                                    <tr>
                                        <td><?= date('d/m/Y', strtotime($linha['data'])) ?></td>
                                        <td>R$ <?= number_format($linha['total'], 2, ',', '.') ?></td>
                                        <td><?= $linha['pedidos'] ?></td>
                                        <td>R$ <?= number_format($linha['total'] / $linha['pedidos'], 2, ',', '.') ?></td>
                                    </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="4">Nenhum dado encontrado para os filtros selecionados.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>
        </main>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="../../js/admin.js"></script>
    <script>
        // Mostrar/ocultar datas personalizadas
        document.getElementById('periodo').addEventListener('change', function() {
            const isPersonalizado = this.value === 'personalizado';
            document.getElementById('grupo-data-inicio').style.display = isPersonalizado ? 'block' : 'none';
            document.getElementById('grupo-data-fim').style.display = isPersonalizado ? 'block' : 'none';
        });
        
        // Gráfico
        const ctx = document.getElementById('relatorioChart').getContext('2d');
        const chart = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: [
                    <?php 
                    if ($dados && $dados->num_rows > 0) {
                        $dados->data_seek(0); // Reset pointer
                        while ($linha = $dados->fetch_assoc()) {
                            echo "'" . date('d/m', strtotime($linha['data'])) . "',";
                        }
                    }
                    ?>
                ],
                datasets: [{
                    label: 'Total de Vendas (MZN)',
                    data: [
                        <?php 
                        if ($dados && $dados->num_rows > 0) {
                            $dados->data_seek(0); // Reset pointer
                            while ($linha = $dados->fetch_assoc()) {
                                echo $linha['total'] . ",";
                            }
                        }
                        ?>
                    ],
                    backgroundColor: 'rgba(67, 97, 238, 0.7)',
                    borderColor: 'rgba(67, 97, 238, 1)',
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
        
        // Exportar
        document.getElementById('btn-exportar').addEventListener('click', function() {
            // Implementar lógica de exportação (PDF, Excel, etc.)
            alert('Exportar relatório para PDF ou Excel');
        });
    </script>
</body>
</html>