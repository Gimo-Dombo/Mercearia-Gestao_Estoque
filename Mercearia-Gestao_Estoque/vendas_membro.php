<?php
session_start();
require 'db.php';
require 'auth.php';

// Verificar se é gerente
if ($_SESSION['nivel_acesso'] !== 'gerente' && $_SESSION['nivel_acesso'] !== 'admin') {
    header("Location: acesso_negado.php");
    exit();
}

$membro_id = $_GET['id'] ?? 0;
$gerente_id = $_SESSION['usuario_id'];

// Verificar se o membro pertence à equipe do gerente
$sqlVerificar = "SELECT id FROM usuarios WHERE id = ? AND gerente_id = ?";
$stmtVerificar = $mysqli->prepare($sqlVerificar);
$stmtVerificar->bind_param("ii", $membro_id, $gerente_id);
$stmtVerificar->execute();
$membro_valido = $stmtVerificar->get_result()->fetch_assoc();

if (!$membro_valido) {
    header("Location: acesso_negado.php");
    exit();
}

// Obter informações do membro
$sqlMembro = "SELECT id, nome, email, foto_perfil, data_cadastro FROM usuarios WHERE id = ?";
$stmtMembro = $mysqli->prepare($sqlMembro);
$stmtMembro->bind_param("i", $membro_id);
$stmtMembro->execute();
$membro = $stmtMembro->get_result()->fetch_assoc();

// Filtros
$data_inicio = $_GET['data_inicio'] ?? date('Y-m-01');
$data_fim = $_GET['data_fim'] ?? date('Y-m-d');
$status_pagamento = $_GET['status_pagamento'] ?? '';

// Estatísticas do membro
$sqlStats = "SELECT 
    COUNT(*) as total_vendas,
    SUM(total) as valor_total,
    AVG(total) as ticket_medio,
    MAX(total) as maior_venda,
    COUNT(DISTINCT cliente_id) as clientes_atendidos,
    SUM(CASE WHEN status_pagamento = 'pendente' THEN total ELSE 0 END) as valor_pendente
FROM vendas 
WHERE usuario_id = ? 
AND DATE(data_venda) BETWEEN ? AND ?";

$stmtStats = $mysqli->prepare($sqlStats);
$stmtStats->bind_param("iss", $membro_id, $data_inicio, $data_fim);
$stmtStats->execute();
$estatisticas = $stmtStats->get_result()->fetch_assoc();

// Vendas do membro
$sqlVendas = "SELECT 
    v.id, v.data_venda, v.total, v.status_pagamento, v.forma_pagamento,
    c.nome as cliente_nome,
    COUNT(iv.id) as total_itens
FROM vendas v
LEFT JOIN clientes c ON v.cliente_id = c.id
LEFT JOIN itens_venda iv ON v.id = iv.venda_id
WHERE v.usuario_id = ?
AND DATE(v.data_venda) BETWEEN ? AND ?
";

if ($status_pagamento) {
    $sqlVendas .= " AND v.status_pagamento = ?";
    $sqlVendas .= " GROUP BY v.id, v.data_venda, v.total, v.status_pagamento, v.forma_pagamento, c.nome
                    ORDER BY v.data_venda DESC";
    $stmtVendas = $mysqli->prepare($sqlVendas);
    $stmtVendas->bind_param("isss", $membro_id, $data_inicio, $data_fim, $status_pagamento);
} else {
    $sqlVendas .= " GROUP BY v.id, v.data_venda, v.total, v.status_pagamento, v.forma_pagamento, c.nome
                    ORDER BY v.data_venda DESC";
    $stmtVendas = $mysqli->prepare($sqlVendas);
    $stmtVendas->bind_param("iss", $membro_id, $data_inicio, $data_fim);
}

$stmtVendas->execute();
$vendas = $stmtVendas->get_result()->fetch_all(MYSQLI_ASSOC);

// Produtos mais vendidos pelo membro
$sqlProdutos = "SELECT 
    p.nome, p.codigo_barras,
    SUM(iv.quantidade) as quantidade_vendida,
    SUM(iv.quantidade * iv.preco_unitario) as valor_total,
    COUNT(DISTINCT v.id) as vezes_vendido
FROM itens_venda iv
JOIN produtos p ON iv.produto_id = p.id
JOIN vendas v ON iv.venda_id = v.id
WHERE v.usuario_id = ?
AND DATE(v.data_venda) BETWEEN ? AND ?
GROUP BY p.id, p.nome, p.codigo_barras
ORDER BY quantidade_vendida DESC
LIMIT 10";

$stmtProdutos = $mysqli->prepare($sqlProdutos);
$stmtProdutos->bind_param("iss", $membro_id, $data_inicio, $data_fim);
$stmtProdutos->execute();
$produtos_mais_vendidos = $stmtProdutos->get_result()->fetch_all(MYSQLI_ASSOC);

// Vendas por dia (para gráfico)
$sqlVendasDia = "SELECT 
    DATE(data_venda) as data,
    COUNT(*) as quantidade,
    SUM(total) as valor_total
FROM vendas 
WHERE usuario_id = ?
AND DATE(data_venda) BETWEEN ? AND ?
GROUP BY DATE(data_venda)
ORDER BY data";

$stmtVendasDia = $mysqli->prepare($sqlVendasDia);
$stmtVendasDia->bind_param("iss", $membro_id, $data_inicio, $data_fim);
$stmtVendasDia->execute();
$vendas_por_dia = $stmtVendasDia->get_result()->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vendas do Membro - Sistema Mercearia</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/dashboard.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root {
            --primary-color: #1a73e8;
            --secondary-color: #34a853;
            --warning-color: #f9ab00;
            --danger-color: #ea4335;
        }

        .page-header {
            background: linear-gradient(135deg, var(--primary-color), #0d62d9);
            color: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 25px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .member-info {
            display: flex;
            align-items: center;
            gap: 20px;
            margin-bottom: 20px;
        }

        .member-avatar {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid white;
        }

        .default-avatar {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background: rgba(255,255,255,0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 32px;
            border: 4px solid white;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.08);
            text-align: center;
            border-left: 4px solid var(--primary-color);
        }

        .stat-card.success { border-left-color: var(--secondary-color); }
        .stat-card.warning { border-left-color: var(--warning-color); }
        .stat-card.danger { border-left-color: var(--danger-color); }

        .stat-value {
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 5px;
        }

        .stat-label {
            font-size: 14px;
            color: #666;
        }

        .filters-card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.08);
            margin-bottom: 25px;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr auto;
            gap: 15px;
            align-items: end;
        }

        .dashboard-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 25px;
            margin-bottom: 25px;
        }

        .grid-section {
            background: white;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.08);
        }

        .chart-container {
            height: 300px;
            margin-top: 20px;
        }

        .products-list {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .product-item {
            display: flex;
            justify-content: between;
            align-items: center;
            padding: 15px;
            border: 1px solid #e1e5e9;
            border-radius: 8px;
            transition: all 0.3s ease;
        }

        .product-item:hover {
            border-color: var(--primary-color);
        }

        .product-info {
            flex: 1;
        }

        .product-name {
            font-weight: 500;
            margin-bottom: 4px;
        }

        .product-sales {
            text-align: right;
        }

        .sales-count {
            font-weight: 600;
            color: var(--primary-color);
        }

        .status-badge {
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 500;
        }

        .status-pago { background: #e6f4ea; color: var(--secondary-color); }
        .status-pendente { background: #fef7e0; color: var(--warning-color); }

        .table-responsive {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        table th, table td {
            padding: 12px 8px;
            text-align: left;
            border-bottom: 1px solid #e1e5e9;
        }

        table th {
            font-weight: 500;
            color: #666;
            font-size: 13px;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 8px 12px;
            border: none;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 500;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .btn-primary { background: var(--primary-color); color: white; }
        .btn-secondary { background: #6c757d; color: white; }

        @media (max-width: 1024px) {
            .dashboard-grid {
                grid-template-columns: 1fr;
            }
            
            .form-row {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <?php include 'includes/header_gerente.php'; ?>
    
    <div class="container">
        <div class="page-header">
            <div class="member-info">
                <?php if (!empty($membro['foto_perfil'])): ?>
                    <img src="<?= htmlspecialchars($membro['foto_perfil']) ?>" alt="Avatar" class="member-avatar">
                <?php else: ?>
                    <div class="default-avatar">
                        <i class="fas fa-user"></i>
                    </div>
                <?php endif; ?>
                <div>
                    <h1>Vendas de <?= htmlspecialchars($membro['nome']) ?></h1>
                    <p><?= htmlspecialchars($membro['email']) ?> | Membro desde <?= date('d/m/Y', strtotime($membro['data_cadastro'])) ?></p>
                </div>
            </div>
        </div>

        <!-- Estatísticas -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-value"><?= $estatisticas['total_vendas'] ?? 0 ?></div>
                <div class="stat-label">Total de Vendas</div>
            </div>
            <div class="stat-card success">
                <div class="stat-value">MZN <?= number_format($estatisticas['valor_total'] ?? 0, 2, ',', '.') ?></div>
                <div class="stat-label">Valor Total</div>
            </div>
            <div class="stat-card warning">
                <div class="stat-value">MZN <?= number_format($estatisticas['ticket_medio'] ?? 0, 2, ',', '.') ?></div>
                <div class="stat-label">Ticket Médio</div>
            </div>
            <div class="stat-card danger">
                <div class="stat-value">MZN <?= number_format($estatisticas['valor_pendente'] ?? 0, 2, ',', '.') ?></div>
                <div class="stat-label">Valor Pendente</div>
            </div>
        </div>

        <!-- Filtros -->
        <div class="filters-card">
            <form method="GET" id="filters-form">
                <input type="hidden" name="id" value="<?= $membro_id ?>">
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Data Início</label>
                        <input type="date" name="data_inicio" value="<?= $data_inicio ?>" class="form-control">
                    </div>
                    
                    <div class="form-group">
                        <label>Data Fim</label>
                        <input type="date" name="data_fim" value="<?= $data_fim ?>" class="form-control">
                    </div>
                    
                    <div class="form-group">
                        <label>Status Pagamento</label>
                        <select name="status_pagamento" class="form-control">
                            <option value="">Todos</option>
                            <option value="pago" <?= $status_pagamento === 'pago' ? 'selected' : '' ?>>Pago</option>
                            <option value="pendente" <?= $status_pagamento === 'pendente' ? 'selected' : '' ?>>Pendente</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-filter"></i> Filtrar
                        </button>
                        <a href="vendas_membro.php?id=<?= $membro_id ?>" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Limpar
                        </a>
                    </div>
                </div>
            </form>
        </div>

        <!-- Grid Principal -->
        <div class="dashboard-grid">
            <!-- Coluna Esquerda -->
            <div>
                <!-- Gráfico de Vendas -->
                <div class="grid-section">
                    <h2><i class="fas fa-chart-line"></i> Evolução de Vendas</h2>
                    <div class="chart-container">
                        <canvas id="vendasChart"></canvas>
                    </div>
                </div>

                <!-- Lista de Vendas -->
                <div class="grid-section">
                    <h2><i class="fas fa-receipt"></i> Últimas Vendas</h2>
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Data</th>
                                    <th>Cliente</th>
                                    <th>Itens</th>
                                    <th>Valor</th>
                                    <th>Status</th>
                                    <th>Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($vendas as $venda): ?>
                                <tr>
                                    <td>#<?= $venda['id'] ?></td>
                                    <td><?= date('d/m H:i', strtotime($venda['data_venda'])) ?></td>
                                    <td><?= $venda['cliente_nome'] ?: 'Consumidor Final' ?></td>
                                    <td><?= $venda['total_itens'] ?> itens</td>
                                    <td>MZN <?= number_format($venda['total'], 2, ',', '.') ?></td>
                                    <td>
                                        <span class="status-badge status-<?= $venda['status_pagamento'] ?>">
                                            <?= ucfirst($venda['status_pagamento']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="detalhes_venda.php?id=<?= $venda['id'] ?>" class="btn btn-primary">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Coluna Direita -->
            <div>
                <!-- Produtos Mais Vendidos -->
                <div class="grid-section">
                    <h2><i class="fas fa-fire"></i> Produtos Mais Vendidos</h2>
                    <div class="products-list">
                        <?php foreach ($produtos_mais_vendidos as $produto): ?>
                        <div class="product-item">
                            <div class="product-info">
                                <div class="product-name"><?= htmlspecialchars($produto['nome']) ?></div>
                                <small style="color: #666;">
                                    Cód: <?= $produto['codigo_barras'] ?> | 
                                    <?= $produto['vezes_vendido'] ?> vendas
                                </small>
                            </div>
                            <div class="product-sales">
                                <div class="sales-count"><?= $produto['quantidade_vendida'] ?> un</div>
                                <small>MZN <?= number_format($produto['valor_total'], 2, ',', '.') ?></small>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Métodos de Pagamento -->
                <div class="grid-section">
                    <h2><i class="fas fa-credit-card"></i> Resumo por Pagamento</h2>
                    <div id="pagamentosChartContainer">
                        <!-- Gráfico será gerado via JavaScript -->
                    </div>
                </div>
            </div>
        </div>

        <!-- Ações -->
        <div style="text-align: center; margin-top: 30px;">
            <a href="gerenciar_equipe.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Voltar para Equipe
            </a>
            <button onclick="window.print()" class="btn btn-primary">
                <i class="fas fa-print"></i> Imprimir Relatório
            </button>
            <button onclick="exportToPDF()" class="btn btn-primary">
                <i class="fas fa-download"></i> Exportar PDF
            </button>
        </div>
    </div>

    <script>
        // Gráfico de Vendas por Dia
        const vendasData = {
            labels: [<?php echo implode(',', array_map(function($v) { return "'" . date('d/m', strtotime($v['data'])) . "'"; }, $vendas_por_dia)); ?>],
            datasets: [{
                label: 'Valor de Vendas (MZN)',
                data: [<?php echo implode(',', array_column($vendas_por_dia, 'valor_total')); ?>],
                borderColor: '#1a73e8',
                backgroundColor: 'rgba(26, 115, 232, 0.1)',
                fill: true,
                tension: 0.4
            }]
        };

        new Chart(document.getElementById('vendasChart'), {
            type: 'line',
            data: vendasData,
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: {
                            color: 'rgba(0,0,0,0.05)'
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        }
                    }
                }
            }
        });

        function exportToPDF() {
            alert('Funcionalidade de exportação PDF será implementada.');
            // Integrar com jsPDF ou similar
        }

        // Atualização automática
        setInterval(function() {
            // Atualizar estatísticas em tempo real
            console.log('Atualizando dados de vendas...');
        }, 30000);

        // Animações de entrada
        document.addEventListener('DOMContentLoaded', function() {
            const elements = document.querySelectorAll('.stat-card, .grid-section');
            elements.forEach((element, index) => {
                element.style.opacity = '0';
                element.style.transform = 'translateY(20px)';
                
                setTimeout(() => {
                    element.style.transition = 'all 0.5s ease';
                    element.style.opacity = '1';
                    element.style.transform = 'translateY(0)';
                }, index * 100);
            });
        });
    </script>
    
    <?php include 'includes/footer.php'; ?>
</body>
</html>