<?php
// admin.php - Dashboard de Administração
session_start();
require_once 'db.php';

// Verificar autenticação e permissões
if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit();
}

$usuario_id = $_SESSION['usuario_id'];
$nivel_acesso = $_SESSION['nivel_acesso'] ?? '';

if (!in_array($nivel_acesso, ['admin', 'gerente'])) {
    header("Location: acesso_negado.php");
    exit();
}

// Obter configurações
$config_result = $mysqli->query("SELECT nome_mercearia, moeda FROM configuracoes LIMIT 1");
$config = $config_result->fetch_assoc();
$nome_mercearia = $config['nome_mercearia'] ?? 'Mercearia Excelência';
$moeda = $config['moeda'] ?? 'MZN';

// Estatísticas para o dashboard
$estatisticas = [];

// Total de vendas hoje
$sql_vendas_hoje = "SELECT COUNT(*) as total, COALESCE(SUM(valor_final), 0) as valor 
                   FROM vendas 
                   WHERE DATE(data_venda) = CURDATE() AND status = 'concluida'";
$result = $mysqli->query($sql_vendas_hoje);
$estatisticas['vendas_hoje'] = $result->fetch_assoc();

// Total de produtos
$sql_produtos = "SELECT COUNT(*) as total FROM produtos WHERE ativo = 1";
$result = $mysqli->query($sql_produtos);
$estatisticas['total_produtos'] = $result->fetch_assoc()['total'];

// Total de clientes
$sql_clientes = "SELECT COUNT(*) as total FROM clientes WHERE ativo = 1";
$result = $mysqli->query($sql_clientes);
$estatisticas['total_clientes'] = $result->fetch_assoc()['total'];

// Produtos com estoque baixo
$sql_estoque_baixo = "SELECT COUNT(*) as total FROM produtos 
                     WHERE ativo = 1 AND quantidade_estoque <= estoque_minimo AND quantidade_estoque > 0";
$result = $mysqli->query($sql_estoque_baixo);
$estatisticas['estoque_baixo'] = $result->fetch_assoc()['total'];

// Produtos com estoque zerado
$sql_estoque_zerado = "SELECT COUNT(*) as total FROM produtos 
                      WHERE ativo = 1 AND quantidade_estoque = 0";
$result = $mysqli->query($sql_estoque_zerado);
$estatisticas['estoque_zerado'] = $result->fetch_assoc()['total'];

// Vendas dos últimos 7 dias para gráfico
$sql_vendas_7dias = "SELECT DATE(data_venda) as data, COUNT(*) as quantidade, SUM(valor_final) as valor
                    FROM vendas 
                    WHERE data_venda >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) AND status = 'concluida'
                    GROUP BY DATE(data_venda)
                    ORDER BY data";
$vendas_7dias = $mysqli->query($sql_vendas_7dias)->fetch_all(MYSQLI_ASSOC);

// Últimas vendas
$sql_ultimas_vendas = "SELECT v.*, c.nome as cliente_nome, u.nome as vendedor_nome
                      FROM vendas v
                      LEFT JOIN clientes c ON v.cliente_id = c.id
                      LEFT JOIN usuarios u ON v.usuario_id = u.id
                      ORDER BY v.data_venda DESC
                      LIMIT 10";
$ultimas_vendas = $mysqli->query($sql_ultimas_vendas)->fetch_all(MYSQLI_ASSOC);

// Produtos mais vendidos
$sql_produtos_vendidos = "SELECT p.nome, SUM(iv.quantidade) as total_vendido, SUM(iv.preco_total) as total_receita
                         FROM itens_venda iv
                         JOIN produtos p ON iv.produto_id = p.id
                         JOIN vendas v ON iv.venda_id = v.id
                         WHERE v.status = 'concluida' AND v.data_venda >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
                         GROUP BY p.id
                         ORDER BY total_vendido DESC
                         LIMIT 5";
$produtos_vendidos = $mysqli->query($sql_produtos_vendidos)->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - <?php echo $nome_mercearia; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root {
            --azul-principal: #1e88e5;
            --azul-escuro: #0d47a1;
            --azul-claro: #bbdefb;
            --branco: #ffffff;
            --cinza-claro: #f5f5f5;
            --cinza-escuro: #424242;
            --verde: #4caf50;
            --vermelho: #f44336;
            --laranja: #ff9800;
            --roxo: #9c27b0;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background-color: #f8f9fa;
            color: var(--cinza-escuro);
        }
        
        .admin-container {
            display: flex;
            min-height: 100vh;
        }
        
        /* Sidebar */
        .sidebar {
            width: 250px;
            background: var(--azul-escuro);
            color: var(--branco);
            padding: 20px 0;
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
        }
        
        .sidebar-header {
            padding: 0 20px 20px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            text-align: center;
        }
        
        .sidebar-logo {
            font-size: 24px;
            font-weight: bold;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        
        .sidebar-user {
            text-align: center;
            margin-top: 10px;
        }
        
        .user-avatar {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: linear-gradient(45deg, var(--azul-principal), var(--roxo));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            font-size: 20px;
            margin: 0 auto 10px;
        }
        
        .sidebar-menu {
            list-style: none;
            padding: 20px 0;
            margin: 0;
        }
        
        .sidebar-menu li {
            margin: 5px 0;
        }
        
        .sidebar-menu a {
            color: var(--branco);
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 20px;
            transition: all 0.3s ease;
            border-left: 4px solid transparent;
        }
        
        .sidebar-menu a:hover, .sidebar-menu a.active {
            background: rgba(255,255,255,0.1);
            border-left-color: var(--azul-principal);
        }
        
        .sidebar-menu i {
            width: 20px;
            text-align: center;
        }
        
        /* Main Content */
        .main-content {
            flex: 1;
            padding: 20px;
            overflow-y: auto;
        }
        
        .admin-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 15px;
            border-bottom: 2px solid var(--cinza-claro);
        }
        
        .page-title {
            display: flex;
            align-items: center;
            gap: 10px;
            color: var(--azul-escuro);
        }
        
        .header-actions {
            display: flex;
            gap: 10px;
        }
        
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
        }
        
        .btn-primary {
            background: var(--azul-principal);
            color: var(--branco);
        }
        
        .btn-primary:hover {
            background: var(--azul-escuro);
        }
        
        .btn-secondary {
            background: var(--cinza-claro);
            color: var(--cinza-escuro);
        }
        
        .btn-secondary:hover {
            background: #e9ecef;
        }
        
        /* Dashboard Stats */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: var(--branco);
            border-radius: 10px;
            padding: 25px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            display: flex;
            align-items: center;
            gap: 20px;
        }
        
        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
        }
        
        .icon-vendas {
            background: linear-gradient(45deg, var(--verde), #2e7d32);
            color: white;
        }
        
        .icon-produtos {
            background: linear-gradient(45deg, var(--azul-principal), var(--azul-escuro));
            color: white;
        }
        
        .icon-clientes {
            background: linear-gradient(45deg, var(--roxo), #6a1b9a);
            color: white;
        }
        
        .icon-estoque {
            background: linear-gradient(45deg, var(--laranja), #ef6c00);
            color: white;
        }
        
        .stat-info {
            flex: 1;
        }
        
        .stat-value {
            font-size: 28px;
            font-weight: bold;
            margin-bottom: 5px;
        }
        
        .stat-label {
            color: var(--cinza-escuro);
            font-size: 14px;
        }
        
        /* Charts and Tables */
        .dashboard-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .chart-container, .table-container {
            background: var(--branco);
            border-radius: 10px;
            padding: 25px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
        }
        
        .chart-header, .table-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        
        .chart-title, .table-title {
            font-size: 18px;
            font-weight: 600;
            color: var(--azul-escuro);
        }
        
        /* Tables */
        .table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .table th, .table td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid var(--cinza-claro);
        }
        
        .table th {
            background: var(--azul-claro);
            font-weight: 600;
            color: var(--azul-escuro);
        }
        
        .table tr:hover {
            background: #fafbfc;
        }
        
        .status-badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .status-success {
            background: #e8f5e9;
            color: #2e7d32;
        }
        
        .status-warning {
            background: #fff3e0;
            color: #ef6c00;
        }
        
        .status-danger {
            background: #ffebee;
            color: #c62828;
        }
        
        /* Responsive */
        @media (max-width: 1024px) {
            .dashboard-grid {
                grid-template-columns: 1fr;
            }
        }
        
        @media (max-width: 768px) {
            .admin-container {
                flex-direction: column;
            }
            
            .sidebar {
                width: 100%;
                height: auto;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .sidebar-menu {
                display: flex;
                overflow-x: auto;
                padding: 10px 0;
            }
            
            .sidebar-menu li {
                margin: 0 5px;
            }
            
            .sidebar-menu a {
                border-left: none;
                border-bottom: 3px solid transparent;
                padding: 10px 15px;
                white-space: nowrap;
            }
            
            .sidebar-menu a:hover, .sidebar-menu a.active {
                border-left-color: transparent;
                border-bottom-color: var(--azul-principal);
            }
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <div class="sidebar-logo">
                    <i class="fas fa-store"></i>
                    <span><?php echo $nome_mercearia; ?></span>
                </div>
                <div class="sidebar-user">
                    <div class="user-avatar">
                        <?php echo strtoupper(substr($_SESSION['usuario_nome'], 0, 1)); ?>
                    </div>
                    <div><?php echo $_SESSION['usuario_nome']; ?></div>
                    <small><?php echo ucfirst($nivel_acesso); ?></small>
                </div>
            </div>
            
            <ul class="sidebar-menu">
                <li><a href="admin.php" class="active"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                <li><a href="admin_vendas.php"><i class="fas fa-shopping-cart"></i> Vendas</a></li>
                <li><a href="admin_produtos.php"><i class="fas fa-box"></i> Produtos</a></li>
                <li><a href="admin_categorias.php"><i class="fas fa-tags"></i> Categorias</a></li>
                <li><a href="admin_fornecedores.php"><i class="fas fa-truck"></i> Fornecedores</a></li>
                <li><a href="admin_usuarios.php"><i class="fas fa-users"></i> Usuários</a></li>
                <li><a href="admin_clientes.php"><i class="fas fa-address-book"></i> Clientes</a></li>
                <li><a href="index.php" target="_blank"><i class="fas fa-store"></i> Loja Virtual</a></li>
                <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Sair</a></li>
            </ul>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <div class="admin-header">
                <h1 class="page-title"><i class="fas fa-tachometer-alt"></i> Dashboard de Administração</h1>
                <div class="header-actions">
                    <span><?php echo date('d/m/Y H:i'); ?></span>
                </div>
            </div>

            <!-- Estatísticas -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon icon-vendas">
                        <i class="fas fa-shopping-cart"></i>
                    </div>
                    <div class="stat-info">
                        <div class="stat-value"><?php echo $estatisticas['vendas_hoje']['total']; ?></div>
                        <div class="stat-label">Vendas Hoje</div>
                        <div class="stat-subvalue"><?php echo number_format($estatisticas['vendas_hoje']['valor'], 2, ',', '.'); ?> <?php echo $moeda; ?></div>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon icon-produtos">
                        <i class="fas fa-box"></i>
                    </div>
                    <div class="stat-info">
                        <div class="stat-value"><?php echo $estatisticas['total_produtos']; ?></div>
                        <div class="stat-label">Produtos Ativos</div>
                        <div class="stat-subvalue"><?php echo $estatisticas['estoque_baixo']; ?> com estoque baixo</div>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon icon-clientes">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-info">
                        <div class="stat-value"><?php echo $estatisticas['total_clientes']; ?></div>
                        <div class="stat-label">Clientes Ativos</div>
                        <div class="stat-subvalue">Cadastrados no sistema</div>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon icon-estoque">
                        <i class="fas fa-exclamation-triangle"></i>
                    </div>
                    <div class="stat-info">
                        <div class="stat-value"><?php echo $estatisticas['estoque_zerado']; ?></div>
                        <div class="stat-label">Produtos Esgotados</div>
                        <div class="stat-subvalue">Necessitam de reposição</div>
                    </div>
                </div>
            </div>

            <!-- Gráficos e Tabelas -->
            <div class="dashboard-grid">
                <!-- Gráfico de Vendas -->
                <div class="chart-container">
                    <div class="chart-header">
                        <h3 class="chart-title">Vendas dos Últimos 7 Dias</h3>
                    </div>
                    <canvas id="vendasChart" height="250"></canvas>
                </div>
                
                <!-- Produtos Mais Vendidos -->
                <div class="table-container">
                    <div class="table-header">
                        <h3 class="table-title">Produtos Mais Vendidos</h3>
                    </div>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Produto</th>
                                    <th>Quantidade</th>
                                    <th>Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($produtos_vendidos as $produto): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($produto['nome']); ?></td>
                                        <td><?php echo $produto['total_vendido']; ?></td>
                                        <td><?php echo number_format($produto['total_receita'], 2, ',', '.'); ?> <?php echo $moeda; ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Últimas Vendas -->
            <div class="table-container">
                <div class="table-header">
                    <h3 class="table-title">Últimas Vendas</h3>
                    <a href="admin_vendas.php" class="btn btn-primary">Ver Todas</a>
                </div>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Nº Venda</th>
                                <th>Data</th>
                                <th>Cliente</th>
                                <th>Valor</th>
                                <th>Status</th>
                                <th>Vendedor</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($ultimas_vendas as $venda): ?>
                                <tr>
                                    <td>#<?php echo $venda['id']; ?></td>
                                    <td><?php echo date('d/m/Y H:i', strtotime($venda['data_venda'])); ?></td>
                                    <td><?php echo htmlspecialchars($venda['cliente_nome'] ?? 'Consumidor Final'); ?></td>
                                    <td><?php echo number_format($venda['valor_final'], 2, ',', '.'); ?> <?php echo $moeda; ?></td>
                                    <td>
                                        <span class="status-badge status-<?php 
                                            echo $venda['status'] === 'concluida' ? 'success' : 
                                                 ($venda['status'] === 'pendente' ? 'warning' : 'danger');
                                        ?>">
                                            <?php echo ucfirst($venda['status']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo htmlspecialchars($venda['vendedor_nome']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    <script>
    // Gráfico de vendas
    document.addEventListener('DOMContentLoaded', function() {
        const ctx = document.getElementById('vendasChart').getContext('2d');
        
        // Preparar dados para o gráfico
        const datas = <?php echo json_encode(array_column($vendas_7dias, 'data')); ?>;
        const valores = <?php echo json_encode(array_column($vendas_7dias, 'valor')); ?>;
        const quantidades = <?php echo json_encode(array_column($vendas_7dias, 'quantidade')); ?>;
        
        // Formatar datas para exibição
        const datasFormatadas = datas.map(data => {
            const date = new Date(data);
            return date.toLocaleDateString('pt-BR', { day: '2-digit', month: '2-digit' });
        });
        
        const vendasChart = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: datasFormatadas,
                datasets: [
                    {
                        label: 'Valor em <?php echo $moeda; ?>',
                        data: valores,
                        backgroundColor: 'rgba(30, 136, 229, 0.7)',
                        borderColor: 'rgba(30, 136, 229, 1)',
                        borderWidth: 1,
                        yAxisID: 'y'
                    },
                    {
                        label: 'Quantidade de Vendas',
                        data: quantidades,
                        type: 'line',
                        fill: false,
                        borderColor: 'rgba(244, 67, 54, 1)',
                        tension: 0.1,
                        yAxisID: 'y1'
                    }
                ]
            },
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true,
                        title: {
                            display: true,
                            text: 'Valor (<?php echo $moeda; ?>)'
                        },
                        position: 'left'
                    },
                    y1: {
                        beginAtZero: true,
                        title: {
                            display: true,
                            text: 'Quantidade'
                        },
                        position: 'right',
                        grid: {
                            drawOnChartArea: false
                        }
                    }
                }
            }
        });
    });
    </script>
</body>
</html>