<?php
session_start();
include 'db.php';

if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit();
}

// Configuração de timezone
date_default_timezone_set('Africa/Maputo');

$venda_id = $_GET['id'] ?? null;

if (!$venda_id) {
    header("Location: vendas.php");
    exit();
}

// Buscar dados da venda
$query = "SELECT v.*, c.nome as cliente_nome, c.telefone as cliente_telefone, 
                 u.nome as vendedor_nome, u.id as vendedor_id
          FROM vendas v 
          LEFT JOIN clientes c ON v.cliente_id = c.id 
          JOIN usuarios u ON v.usuario_id = u.id 
          WHERE v.id = ?";
$stmt = $mysqli->prepare($query);
$stmt->bind_param("i", $venda_id);
$stmt->execute();
$venda = $stmt->get_result()->fetch_assoc();

if (!$venda) {
    header("Location: vendas.php");
    exit();
}

// Buscar itens da venda
$query = "SELECT iv.*, p.nome as produto_nome, p.codigo_barras, p.estoque_atual,
                 c.nome as categoria_nome, c.id as categoria_id
          FROM itens_venda iv 
          JOIN produtos p ON iv.produto_id = p.id 
          JOIN categorias c ON p.categoria_id = c.id 
          WHERE iv.venda_id = ?";
$stmt = $mysqli->prepare($query);
$stmt->bind_param("i", $venda_id);
$stmt->execute();
$itens_venda = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Buscar produtos disponíveis
$produtos = $mysqli->query("
    SELECT p.id, p.nome, p.preco_venda, p.estoque_atual, p.codigo_barras,
           c.nome as categoria_nome, c.cor as categoria_cor
    FROM produtos p 
    JOIN categorias c ON p.categoria_id = c.id 
    WHERE p.ativo = TRUE AND p.estoque_atual > 0
    ORDER BY p.nome
")->fetch_all(MYSQLI_ASSOC);

// Buscar clientes
$clientes = $mysqli->query("SELECT id, nome, telefone FROM clientes WHERE ativo = TRUE ORDER BY nome")->fetch_all(MYSQLI_ASSOC);

// Buscar formas de pagamento disponíveis
$formas_pagamento = ['dinheiro', 'cartao_credito', 'cartao_debito', 'transferencia', 'multicaixa', 'cheque'];

// Processar atualização da venda
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $mysqli->begin_transaction();

        // Atualizar dados da venda
        $cliente_id = $_POST['cliente_id'] ?: NULL;
        $forma_pagamento = $_POST['forma_pagamento'];
        $observacoes = $_POST['observacoes'] ?? '';
        $desconto = floatval($_POST['desconto'] ?? 0);
        $acrescimo = floatval($_POST['acrescimo'] ?? 0);

        // Calcular novo total baseado nos itens
        $total_itens = 0;
        $itens_post = $_POST['itens'] ?? [];

        foreach ($itens_post as $item) {
            if (!empty($item['produto_id']) && !empty($item['quantidade'])) {
                $preco_unitario = floatval($item['preco_unitario']);
                $quantidade = floatval($item['quantidade']);
                $total_itens += $preco_unitario * $quantidade;
            }
        }

        $total_venda = $total_itens - $desconto + $acrescimo;

        // Atualizar venda
        $query = "UPDATE vendas SET 
                  cliente_id = ?, forma_pagamento = ?, observacoes = ?, 
                  desconto = ?, acrescimo = ?, total = ?
                  WHERE id = ?";
        $stmt = $mysqli->prepare($query);
        $stmt->bind_param("issdddi", $cliente_id, $forma_pagamento, $observacoes, 
                         $desconto, $acrescimo, $total_venda, $venda_id);
        $stmt->execute();

        // Remover itens antigos
        $query = "DELETE FROM itens_venda WHERE venda_id = ?";
        $stmt = $mysqli->prepare($query);
        $stmt->bind_param("i", $venda_id);
        $stmt->execute();

        // Inserir novos itens
        foreach ($itens_post as $item) {
            if (!empty($item['produto_id']) && !empty($item['quantidade'])) {
                $produto_id = intval($item['produto_id']);
                $quantidade = floatval($item['quantidade']);
                $preco_unitario = floatval($item['preco_unitario']);
                
                $query = "INSERT INTO itens_venda (venda_id, produto_id, quantidade, preco_unitario) 
                          VALUES (?, ?, ?, ?)";
                $stmt = $mysqli->prepare($query);
                $stmt->bind_param("iidd", $venda_id, $produto_id, $quantidade, $preco_unitario);
                $stmt->execute();

                // Atualizar estoque (subtrair a diferença)
                $query = "UPDATE produtos SET estoque_atual = estoque_atual - ? WHERE id = ?";
                $stmt = $mysqli->prepare($query);
                $stmt->bind_param("di", $quantidade, $produto_id);
                $stmt->execute();
            }
        }

        $mysqli->commit();
        $_SESSION['sucesso'] = "Venda atualizada com sucesso!";
        header("Location: vendas.php");
        exit();

    } catch (Exception $e) {
        $mysqli->rollback();
        $_SESSION['erro'] = "Erro ao atualizar venda: " . $e->getMessage();
    }
}

// Buscar estatísticas para gráficos
$query = "SELECT 
            COUNT(*) as total_vendas_dia,
            SUM(total) as faturamento_dia,
            AVG(total) as ticket_medio_dia
          FROM vendas 
          WHERE DATE(data_venda) = DATE(?) 
          AND usuario_id = ?";
$stmt = $mysqli->prepare($query);
$stmt->bind_param("si", $venda['data_venda'], $venda['vendedor_id']);
$stmt->execute();
$estatisticas_dia = $stmt->get_result()->fetch_assoc();

// Vendas do vendedor no mês
$query = "SELECT 
            DATE(data_venda) as data,
            COUNT(*) as quantidade,
            SUM(total) as valor_total
          FROM vendas 
          WHERE usuario_id = ? 
          AND MONTH(data_venda) = MONTH(?)
          AND YEAR(data_venda) = YEAR(?)
          GROUP BY DATE(data_venda)
          ORDER BY data";
$stmt = $mysqli->prepare($query);
$stmt->bind_param("iss", $venda['vendedor_id'], $venda['data_venda'], $venda['data_venda']);
$stmt->execute();
$vendas_mensais = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Produtos mais vendidos do vendedor
$query = "SELECT 
            p.nome,
            SUM(iv.quantidade) as total_vendido,
            COUNT(DISTINCT v.id) as vezes_vendido
          FROM itens_venda iv
          JOIN produtos p ON iv.produto_id = p.id
          JOIN vendas v ON iv.venda_id = v.id
          WHERE v.usuario_id = ?
          AND MONTH(v.data_venda) = MONTH(?)
          GROUP BY p.id, p.nome
          ORDER BY total_vendido DESC
          LIMIT 8";
$stmt = $mysqli->prepare($query);
$stmt->bind_param("is", $venda['vendedor_id'], $venda['data_venda']);
$stmt->execute();
$produtos_top = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Venda - Sistema de Caixa</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="stylesheet" href="css/editar_venda.css">
    <link rel="stylesheet" href="css/editar_venda1.css">
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="page-header">
            <div class="header-content">
                <h1><i class="fas fa-edit"></i> Editar Venda #<?= $venda_id ?></h1>
                <div class="header-info">
                    <span class="info-item">
                        <i class="fas fa-calendar"></i>
                        <?= date('d/m/Y H:i', strtotime($venda['data_venda'])) ?>
                    </span>
                    <span class="info-item">
                        <i class="fas fa-user-tie"></i>
                        <?= htmlspecialchars($venda['vendedor_nome']) ?>
                    </span>
                    <span class="info-item status-badge <?= strtolower($venda['status'] ?? 'completa') ?>">
                        <i class="fas fa-circle"></i>
                        <?= ucfirst($venda['status'] ?? 'Completa') ?>
                    </span>
                </div>
            </div>
            <div class="header-actions">
                <a href="vendas.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Voltar
                </a>
                <button type="submit" form="formEditarVenda" class="btn btn-primary">
                    <i class="fas fa-save"></i> Salvar Alterações
                </button>
                <button class="btn btn-outline" onclick="imprimirVenda()">
                    <i class="fas fa-print"></i> Imprimir
                </button>
            </div>
        </div>

        <div class="content-grid">
            <!-- Formulário de Edição -->
            <div class="form-section">
                <form id="formEditarVenda" method="POST" class="venda-form">
                    <div class="form-grid">
                        <!-- Informações do Cliente -->
                        <div class="form-card">
                            <div class="card-header">
                                <h3><i class="fas fa-user"></i> Informações do Cliente</h3>
                            </div>
                            <div class="card-body">
                                <div class="form-group">
                                    <label>Cliente</label>
                                    <select name="cliente_id" class="form-control select2">
                                        <option value="">Cliente não identificado</option>
                                        <?php foreach ($clientes as $cliente): ?>
                                            <option value="<?= $cliente['id'] ?>" 
                                                <?= $venda['cliente_id'] == $cliente['id'] ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($cliente['nome']) ?> 
                                                (<?= $cliente['telefone'] ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div class="form-group">
                                    <label>Forma de Pagamento</label>
                                    <select name="forma_pagamento" class="form-control" required>
                                        <?php foreach ($formas_pagamento as $forma): ?>
                                            <option value="<?= $forma ?>" 
                                                <?= $venda['forma_pagamento'] == $forma ? 'selected' : '' ?>>
                                                <?= ucfirst(str_replace('_', ' ', $forma)) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="form-group">
                                    <label>Observações</label>
                                    <textarea name="observacoes" class="form-control" rows="3" 
                                              placeholder="Observações sobre a venda..."><?= htmlspecialchars($venda['observacoes'] ?? '') ?></textarea>
                                </div>
                            </div>
                        </div>

                        <!-- Itens da Venda -->
                        <div class="form-card">
                            <div class="card-header">
                                <h3><i class="fas fa-shopping-cart"></i> Itens da Venda</h3>
                                <button type="button" class="btn btn-sm btn-primary" onclick="adicionarItem()">
                                    <i class="fas fa-plus"></i> Adicionar Item
                                </button>
                            </div>
                            <div class="card-body">
                                <div class="itens-container" id="itensContainer">
                                    <?php foreach ($itens_venda as $index => $item): ?>
                                        <div class="item-row" data-index="<?= $index ?>">
                                            <div class="item-grid">
                                                <div class="form-group">
                                                    <label>Produto</label>
                                                    <select name="itens[<?= $index ?>][produto_id]" 
                                                            class="form-control select-produto" required 
                                                            onchange="atualizarProduto(this, <?= $index ?>)">
                                                        <option value="">Selecione um produto</option>
                                                        <?php foreach ($produtos as $produto): ?>
                                                            <option value="<?= $produto['id'] ?>" 
                                                                data-preco="<?= $produto['preco_venda'] ?>"
                                                                data-estoque="<?= $produto['estoque_atual'] ?>"
                                                                <?= $item['produto_id'] == $produto['id'] ? 'selected' : '' ?>>
                                                                <?= htmlspecialchars($produto['nome']) ?> 
                                                                - MZN <?= number_format($produto['preco_venda'], 2, ',', '.') ?>
                                                                (Estoque: <?= $produto['estoque_atual'] ?>)
                                                            </option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>
                                                
                                                <div class="form-group">
                                                    <label>Quantidade</label>
                                                    <input type="number" name="itens[<?= $index ?>][quantidade]" 
                                                           class="form-control quantidade" 
                                                           value="<?= $item['quantidade'] ?>" 
                                                           min="0.001" step="0.001" required
                                                           onchange="calcularTotalItem(<?= $index ?>)">
                                                </div>
                                                
                                                <div class="form-group">
                                                    <label>Preço Unitário</label>
                                                    <input type="number" name="itens[<?= $index ?>][preco_unitario]" 
                                                           class="form-control preco-unitario" 
                                                           value="<?= $item['preco_unitario'] ?>" 
                                                           min="0" step="0.01" required
                                                           onchange="calcularTotalItem(<?= $index ?>)">
                                                </div>
                                                
                                                <div class="form-group">
                                                    <label>Total</label>
                                                    <input type="text" class="form-control total-item" 
                                                           value="MZN <?= number_format($item['quantidade'] * $item['preco_unitario'], 2, ',', '.') ?>" 
                                                           readonly>
                                                </div>
                                                
                                                <div class="form-group item-actions">
                                                    <label>&nbsp;</label>
                                                    <button type="button" class="btn btn-danger btn-sm" 
                                                            onclick="removerItem(this)">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>

                        <!-- Totais e Ajustes -->
                        <div class="form-card">
                            <div class="card-header">
                                <h3><i class="fas fa-calculator"></i> Totais</h3>
                            </div>
                            <div class="card-body">
                                <div class="totais-grid">
                                    <div class="total-item">
                                        <span class="total-label">Subtotal:</span>
                                        <span class="total-value" id="subtotal">MZN 0,00</span>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label>Desconto (MZN)</label>
                                        <input type="number" name="desconto" class="form-control" 
                                               value="<?= number_format($venda['desconto'] ?? 0, 2, '.', '') ?>" 
                                               min="0" step="0.01" onchange="calcularTotalGeral()">
                                    </div>
                                    
                                    <div class="form-group">
                                        <label>Acréscimo (MZN)</label>
                                        <input type="number" name="acrescimo" class="form-control" 
                                               value="<?= number_format($venda['acrescimo'] ?? 0, 2, '.', '') ?>" 
                                               min="0" step="0.01" onchange="calcularTotalGeral()">
                                    </div>
                                    
                                    <div class="total-item grand-total">
                                        <span class="total-label">Total Geral:</span>
                                        <span class="total-value" id="totalGeral">MZN 0,00</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Sidebar com Gráficos e Estatísticas -->
            <div class="sidebar-section">
                <!-- Estatísticas Rápidas -->
                <div class="stats-card">
                    <div class="stats-header">
                        <h4><i class="fas fa-chart-bar"></i> Estatísticas do Dia</h4>
                        <span class="stats-date"><?= date('d/m/Y', strtotime($venda['data_venda'])) ?></span>
                    </div>
                    <div class="stats-grid">
                        <div class="stat-item">
                            <div class="stat-icon primary">
                                <i class="fas fa-shopping-cart"></i>
                            </div>
                            <div class="stat-content">
                                <div class="stat-value"><?= $estatisticas_dia['total_vendas_dia'] ?? 0 ?></div>
                                <div class="stat-label">Vendas</div>
                            </div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-icon success">
                                <i class="fas fa-money-bill-wave"></i>
                            </div>
                            <div class="stat-content">
                                <div class="stat-value">MZN <?= number_format($estatisticas_dia['faturamento_dia'] ?? 0, 0, ',', '.') ?></div>
                                <div class="stat-label">Faturamento</div>
                            </div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-icon warning">
                                <i class="fas fa-receipt"></i>
                            </div>
                            <div class="stat-content">
                                <div class="stat-value">MZN <?= number_format($estatisticas_dia['ticket_medio_dia'] ?? 0, 2, ',', '.') ?></div>
                                <div class="stat-label">Ticket Médio</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Gráfico de Vendas Diárias -->
                <div class="chart-card">
                    <div class="chart-header">
                        <h4><i class="fas fa-chart-line"></i> Vendas do Mês</h4>
                    </div>
                    <div class="chart-container">
                        <canvas id="vendasMensaisChart"></canvas>
                    </div>
                </div>

                <!-- Produtos Mais Vendidos -->
                <div class="chart-card">
                    <div class="chart-header">
                        <h4><i class="fas fa-star"></i> Top Produtos</h4>
                    </div>
                    <div class="chart-container">
                        <canvas id="produtosTopChart"></canvas>
                    </div>
                </div>

                <!-- Informações da Venda -->
                <div class="info-card">
                    <div class="info-header">
                        <h4><i class="fas fa-info-circle"></i> Informações</h4>
                    </div>
                    <div class="info-content">
                        <div class="info-item">
                            <span class="info-label">Data da Venda:</span>
                            <span class="info-value"><?= date('d/m/Y H:i', strtotime($venda['data_venda'])) ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Vendedor:</span>
                            <span class="info-value"><?= htmlspecialchars($venda['vendedor_nome']) ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Status:</span>
                            <span class="info-value status-badge <?= strtolower($venda['status'] ?? 'completa') ?>">
                                <?= ucfirst($venda['status'] ?? 'Completa') ?>
                            </span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Total Original:</span>
                            <span class="info-value">MZN <?= number_format($venda['total'], 2, ',', '.') ?></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="js/editar_venda.js"></script>
    <script src="js/editar_venda1.js"></script>
    <script>
        // Inicializar gráficos
        document.addEventListener('DOMContentLoaded', function() {
            inicializarGraficos();
            calcularTotalGeral();
        });

        function inicializarGraficos() {
            // Gráfico de Vendas Mensais
            const ctxVendas = document.getElementById('vendasMensaisChart').getContext('2d');
            new Chart(ctxVendas, {
                type: 'bar',
                data: {
                    labels: <?= json_encode(array_map(function($v) { 
                        return date('d/m', strtotime($v['data'])); 
                    }, $vendas_mensais)) ?>,
                    datasets: [{
                        label: 'Valor de Vendas (MZN)',
                        data: <?= json_encode(array_column($vendas_mensais, 'valor_total')) ?>,
                        backgroundColor: 'rgba(26, 115, 232, 0.8)',
                        borderColor: '#1a73e8',
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                callback: function(value) {
                                    return 'MZN ' + value.toLocaleString('pt-PT');
                                }
                            }
                        }
                    },
                    plugins: {
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    return `Vendas: MZN ${context.parsed.y.toLocaleString('pt-PT', {minimumFractionDigits: 2})}`;
                                }
                            }
                        }
                    }
                }
            });

            // Gráfico de Produtos Top
            const ctxProdutos = document.getElementById('produtosTopChart').getContext('2d');
            new Chart(ctxProdutos, {
                type: 'doughnut',
                data: {
                    labels: <?= json_encode(array_column($produtos_top, 'nome')) ?>,
                    datasets: [{
                        data: <?= json_encode(array_column($produtos_top, 'total_vendido')) ?>,
                        backgroundColor: [
                            '#1a73e8', '#34a853', '#f9ab00', '#ea4335', '#9334e8',
                            '#00bcd4', '#ff5722', '#9c27b0'
                        ],
                        borderWidth: 2,
                        borderColor: '#ffffff'
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: {
                                padding: 15,
                                usePointStyle: true
                            }
                        }
                    },
                    cutout: '60%'
                }
            });
        }

        function imprimirVenda() {
            window.open('imprimir_venda.php?id=<?= $venda_id ?>', '_blank');
        }
    </script>
</body>
</html>