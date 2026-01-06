<?php
session_start();
require 'db.php';

// Verify admin access
if (!isset($_SESSION['usuario_id']) || $_SESSION['nivel_acesso'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Get all products for the dropdown
$query_produtos = "SELECT id, nome, codigo_barras FROM produtos ORDER BY nome";
$produtos = $mysqli->query($query_produtos)->fetch_all(MYSQLI_ASSOC);

// Initialize variables
$produto_id = 0;
$produto = [];
$atividades = [];
$estatisticas = [
    'total_vendido' => 0,
    'lucro_total' => 0,
    'perda_total' => 0,
    'demanda' => 'Média'
];

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['produto_id'])) {
    $produto_id = intval($_POST['produto_id']);
    
    // Get selected product info
    $query_produto = "SELECT p.*, c.nome as categoria 
                     FROM produtos p 
                     LEFT JOIN categorias c ON p.categoria_id = c.id 
                     WHERE p.id = $produto_id";
    $result = $mysqli->query($query_produto);
    if ($result && $result->num_rows > 0) {
        $produto = $result->fetch_assoc();
    }

    // Get product activities if a product is selected
    if ($produto_id > 0) {
        $query_atividades = "(
            SELECT 
                'entrada' as tipo,
                e.quantidade,
                e.data_registro as data,
                u.nome as responsavel,
                NULL as cliente,
                e.preco_unitario as preco_compra,
                NULL as preco_venda,
                'Entrada no estoque' as descricao
            FROM entradas_estoque e
            JOIN usuarios u ON e.usuario_id = u.id
            WHERE e.produto_id = $produto_id
        ) UNION ALL (
            SELECT 
                'saida' as tipo,
                s.quantidade,
                s.data_registro as data,
                u.nome as responsavel,
                NULL as cliente,
                NULL as preco_compra,
                NULL as preco_venda,
                'Saída do estoque' as descricao
            FROM saidas_estoque s
            JOIN usuarios u ON s.usuario_id = u.id
            WHERE s.produto_id = $produto_id
        ) UNION ALL (
            SELECT 
                'venda' as tipo,
                iv.quantidade,
                v.data_venda as data,
                u.nome as responsavel,
                c.nome as cliente,
                iv.preco_compra,
                iv.preco_venda,
                CONCAT('Venda #', v.id) as descricao
            FROM itens_venda iv
            JOIN vendas v ON iv.venda_id = v.id
            JOIN usuarios u ON v.usuario_id = u.id
            LEFT JOIN clientes c ON v.cliente_id = c.id
            WHERE iv.produto_id = $produto_id
        ) UNION ALL (
            SELECT 
                'ajuste' as tipo,
                a.quantidade_anterior - a.quantidade_nova as quantidade,
                a.data_ajuste as data,
                u.nome as responsavel,
                NULL as cliente,
                NULL as preco_compra,
                NULL as preco_venda,
                CONCAT('Ajuste de estoque: ', a.motivo) as descricao
            FROM ajustes_estoque a
            JOIN usuarios u ON a.usuario_id = u.id
            WHERE a.produto_id = $produto_id
        )
        ORDER BY data DESC";

        $result = $mysqli->query($query_atividades);
        if ($result) {
            $atividades = $result->fetch_all(MYSQLI_ASSOC);
        }

        // Calculate product statistics
        // Total sold and profit
        $query_vendas = "SELECT 
                         SUM(quantidade) as total_vendido,
                         SUM((preco_venda - preco_compra) * quantidade) as lucro_total
                         FROM itens_venda 
                         WHERE produto_id = $produto_id";
        $result = $mysqli->query($query_vendas);
        if ($result && $row = $result->fetch_assoc()) {
            $estatisticas['total_vendido'] = $row['total_vendido'] ?? 0;
            $estatisticas['lucro_total'] = $row['lucro_total'] ?? 0;
        }

        // Calculate demand level
        $query_demanda = "SELECT 
                          COUNT(*) as total_vendas,
                          DATEDIFF(MAX(data_venda), MIN(data_venda)) as dias_periodo
                          FROM vendas v
                          JOIN itens_venda iv ON v.id = iv.venda_id
                          WHERE iv.produto_id = $produto_id";
        $result = $mysqli->query($query_demanda);
        if ($result && $row = $result->fetch_assoc()) {
            $total_vendas = $row['total_vendas'];
            $dias_periodo = max($row['dias_periodo'], 1); // Avoid division by zero
            
            $vendas_por_dia = $total_vendas / $dias_periodo;
            
            if ($vendas_por_dia > 1) {
                $estatisticas['demanda'] = 'Alta';
            } elseif ($vendas_por_dia > 0.3) {
                $estatisticas['demanda'] = 'Média';
            } else {
                $estatisticas['demanda'] = 'Baixa';
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Relatório de Produto</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/produtos_analise.css">
    <link rel="stylesheet" href="css/index.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        .product-select-form {
            background: white;
            padding: 1.5rem;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            margin-bottom: 2rem;
        }
        .product-select-form select {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 1rem;
        }
        .product-select-form button {
            margin-top: 1rem;
        }
        .product-header {
            background-color: #f8f9fa;
            padding: 1.5rem;
            border-radius: 8px;
            margin-bottom: 2rem;
            display: flex;
            align-items: center;
            gap: 2rem;
        }
        .product-image {
            width: 120px;
            height: 120px;
            border-radius: 8px;
            object-fit: cover;
            border: 2px solid #dee2e6;
        }
        .product-stats {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        .stat-card {
            background: white;
            border-radius: 8px;
            padding: 1.5rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        .stat-card h3 {
            margin-top: 0;
            color: #6c757d;
            font-size: 1rem;
        }
        .stat-card .value {
            font-size: 1.5rem;
            font-weight: bold;
            color: #1e88e5;
        }
        .activity-table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        .activity-table th {
            background-color: #1e88e5;
            color: white;
            padding: 1rem;
            text-align: left;
        }
        .activity-table td {
            padding: 1rem;
            border-bottom: 1px solid #f1f1f1;
        }
        .activity-table tr:last-child td {
            border-bottom: none;
        }
        .activity-table tr:hover {
            background-color: #f8f9fa;
        }
        .badge {
            display: inline-block;
            padding: 0.35em 0.65em;
            font-size: 0.75em;
            font-weight: 700;
            line-height: 1;
            text-align: center;
            white-space: nowrap;
            vertical-align: baseline;
            border-radius: 0.25rem;
        }
        .badge-success {
            color: #fff;
            background-color: #28a745;
        }
        .badge-warning {
            color: #212529;
            background-color: #ffc107;
        }
        .badge-danger {
            color: #fff;
            background-color: #dc3545;
        }
        .badge-info {
            color: #fff;
            background-color: #17a2b8;
        }
        .text-success { color: #28a745; }
        .text-warning { color: #ffc107; }
        .text-danger { color: #dc3545; }
        .text-muted { color: #6c757d; }
    </style>
</head>
<body>
    <?php include 'includes/header_admin.php'; ?>
    
    <div class="container">
        <h1><i class="fas fa-chart-bar"></i> Relatório de Produto</h1>
        
        <form method="POST" class="product-select-form">
            <div class="form-group">
                <label for="produto_id">Selecione o Produto:</label>
                <select name="produto_id" id="produto_id" required>
                    <option value="">-- Selecione um produto --</option>
                    <?php foreach ($produtos as $p): ?>
                        <option value="<?= $p['id'] ?>" <?= $produto_id == $p['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($p['codigo_barras'] . ' - ' . $p['nome']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-search"></i> Buscar Informações
            </button>
        </form>
        
        <?php if ($produto_id > 0 && !empty($produto)): ?>
            <div class="product-header">
                <?php if (!empty($produto['imagem'])): ?>
                    <img src="<?= htmlspecialchars($produto['imagem']) ?>" alt="<?= htmlspecialchars($produto['nome']) ?>" class="product-image">
                <?php else: ?>
                    <div class="product-image" style="background: #eee; display: flex; align-items: center; justify-content: center;">
                        <i class="fas fa-box-open" style="font-size: 2rem; color: #aaa;"></i>
                    </div>
                <?php endif; ?>
                <div>
                    <h2><?= htmlspecialchars($produto['nome']) ?></h2>
                    <p class="text-muted">Código: <?= htmlspecialchars($produto['codigo_barras'] ?? '') ?> | Categoria: <?= htmlspecialchars($produto['categoria']) ?></p>
                    <p>Estoque atual: <strong><?= htmlspecialchars($produto['quantidade_estoque']) ?></strong></p>
                    <p>Status: 
                        <?php if ($produto['ativo'] && $produto['quantidade_estoque'] > 0): ?>
                            <span class="badge badge-success">Disponível para venda</span>
                        <?php elseif ($produto['ativo']): ?>
                            <span class="badge badge-warning">Ativo (sem estoque)</span>
                        <?php else: ?>
                            <span class="badge badge-danger">Inativo</span>
                        <?php endif; ?>
                    </p>
                </div>
            </div>
            
            <div class="product-stats">
                <div class="stat-card">
                    <h3>Valor de Compra</h3>
                    <div class="value"><?= number_format($produto['preco_compra'], 2, ',', '.') ?> MZN</div>
                </div>
                <div class="stat-card">
                    <h3>Valor de Venda</h3>
                    <div class="value"><?= number_format($produto['preco_venda'], 2, ',', '.') ?> MZN</div>
                </div>
                <div class="stat-card">
                    <h3>Total Vendido</h3>
                    <div class="value"><?= $estatisticas['total_vendido'] ?></div>
                </div>
                <div class="stat-card">
                    <h3>Lucro Total</h3>
                    <div class="value"><?= number_format($estatisticas['lucro_total'], 2, ',', '.') ?> MZN</div>
                </div>
                <div class="stat-card">
                    <h3>Demanda</h3>
                    <div class="value">
                        <?php if ($estatisticas['demanda'] == 'Alta'): ?>
                            <span class="badge badge-success">Alta</span>
                        <?php elseif ($estatisticas['demanda'] == 'Média'): ?>
                            <span class="badge badge-warning">Média</span>
                        <?php else: ?>
                            <span class="badge badge-danger">Baixa</span>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="stat-card">
                    <h3>Margem de Lucro</h3>
                    <div class="value">
                        <?php if ($produto['preco_compra'] > 0): ?>
                            <?= number_format((($produto['preco_venda'] - $produto['preco_compra']) / $produto['preco_compra']) * 100, 2) ?>%
                        <?php else: ?>
                            N/A
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <h2><i class="fas fa-history"></i> Histórico de Atividades</h2>
            <div class="table-responsive">
                <table class="activity-table">
                    <thead>
                        <tr>
                            <th>Data</th>
                            <th>Tipo</th>
                            <th>Quantidade</th>
                            <th>Responsável</th>
                            <th>Cliente</th>
                            <th>Preço Compra</th>
                            <th>Preço Venda</th>
                            <th>Descrição</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($atividades as $atividade): ?>
                            <tr>
                                <td><?= date('d/m/Y H:i', strtotime($atividade['data'])) ?></td>
                                <td>
                                    <?php switch($atividade['tipo']):
                                        case 'entrada': ?>
                                            <span class="badge badge-success">Entrada</span>
                                            <?php break; ?>
                                        <?php case 'saida': ?>
                                            <span class="badge badge-warning">Saída</span>
                                            <?php break; ?>
                                        <?php case 'venda': ?>
                                            <span class="badge badge-info">Venda</span>
                                            <?php break; ?>
                                        <?php case 'ajuste': ?>
                                            <span class="badge badge-secondary">Ajuste</span>
                                            <?php break; ?>
                                    <?php endswitch; ?>
                                </td>
                                <td><?= $atividade['quantidade'] ?></td>
                                <td><?= htmlspecialchars($atividade['responsavel']) ?></td>
                                <td><?= htmlspecialchars($atividade['cliente'] ?? '-') ?></td>
                                <td><?= $atividade['preco_compra'] ? number_format($atividade['preco_compra'], 2, ',', '.') . ' MZN' : '-' ?></td>
                                <td><?= $atividade['preco_venda'] ? number_format($atividade['preco_venda'], 2, ',', '.') . ' MZN' : '-' ?></td>
                                <td><?= htmlspecialchars($atividade['descricao']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($atividades)): ?>
                            <tr>
                                <td colspan="8" class="text-center">Nenhuma atividade registrada para este produto</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
            <div class="mt-4">
                <h2><i class="fas fa-lightbulb"></i> Recomendações do Sistema</h2>
                <div class="stat-card">
                    <div class="recommendations">
                        <?php if ($estatisticas['demanda'] == 'Alta' && $produto['quantidade_estoque'] < 10): ?>
                            <p class="text-success"><i class="fas fa-exclamation-circle"></i> <strong>Aumentar estoque:</strong> Produto com alta demanda e estoque baixo.</p>
                        <?php elseif ($estatisticas['demanda'] == 'Baixa' && $produto['quantidade_estoque'] > 20): ?>
                            <p class="text-warning"><i class="fas fa-exclamation-triangle"></i> <strong>Reduzir estoque:</strong> Produto com baixa demanda e estoque alto.</p>
                        <?php endif; ?>
                        
                        <?php if (($produto['preco_venda'] - $produto['preco_compra']) / $produto['preco_compra'] < 0.2): ?>
                            <p class="text-warning"><i class="fas fa-exclamation-triangle"></i> <strong>Margem baixa:</strong> Considere aumentar o preço de venda ou negociar melhor o preço de compra.</p>
                        <?php endif; ?>
                        
                        <?php if ($produto['quantidade_estoque'] == 0 && $produto['ativo']): ?>
                            <p class="text-danger"><i class="fas fa-exclamation-circle"></i> <strong>Produto esgotado:</strong> Desative o produto ou faça uma nova entrada no estoque.</p>
                        <?php endif; ?>
                        
                        <?php if ($estatisticas['demanda'] == 'Alta' && ($produto['preco_venda'] - $produto['preco_compra']) / $produto['preco_compra'] > 0.3): ?>
                            <p class="text-success"><i class="fas fa-thumbs-up"></i> <strong>Produto estratégico:</strong> Alta demanda com boa margem de lucro.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
        <?php elseif ($produto_id > 0): ?>
            <div class="alert alert-danger">
                Produto não encontrado.
            </div>
        <?php endif; ?>
    </div>
    
    <?php include 'includes/footer.php'; ?>
</body>
</html>