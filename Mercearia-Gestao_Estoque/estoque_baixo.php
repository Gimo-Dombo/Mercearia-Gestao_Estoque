<?php
session_start();
require_once 'db.php';
require_once 'security_functions.php';

// Verificar autenticação e acesso
requireAuth();
verificarAcesso('funcionario'); // Nível mínimo requerido

// Consulta produtos com estoque baixo - CORRIGIDA
$query = "SELECT p.*, c.nome as categoria 
          FROM produtos p 
          LEFT JOIN categorias c ON p.categoria_id = c.id 
          WHERE p.estoque_atual <= p.estoque_minimo
          AND p.ativo = 1 
          AND p.controla_estoque = 1
          ORDER BY p.estoque_atual ASC";

$stmt = $mysqli->prepare($query);
$produtos = [];

if ($stmt) {
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $produtos[] = $row;
        }
    }
    $stmt->close();
}

// Registrar log de acesso
registrarLog([
    'acao' => 'Consulta estoque baixo',
    'descricao' => 'Visualizou relatório de produtos com estoque baixo',
    'tipo' => 'consulta',
    'tabela_afetada' => 'produtos'
]);
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Estoque Baixo - Mercearia Excelência</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/index.css">
    <link rel="stylesheet" href="css/mobile.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        .danger-row {
            background-color: #ffe6e6 !important;
            border-left: 4px solid #dc3545;
        }
        
        .warning-row {
            background-color: #fff3cd !important;
            border-left: 4px solid #ffc107;
        }
        
        .critical-row {
            background-color: #f8d7da !important;
            border-left: 4px solid #721c24;
            font-weight: bold;
        }
        
        .stock-info {
            display: flex;
            gap: 1rem;
            margin-bottom: 1.5rem;
            flex-wrap: wrap;
        }
        
        .stock-card {
            background: white;
            padding: 1rem;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            flex: 1;
            min-width: 200px;
        }
        
        .stock-card.critical {
            border-left: 4px solid #dc3545;
        }
        
        .stock-card.warning {
            border-left: 4px solid #ffc107;
        }
        
        .stock-card.good {
            border-left: 4px solid #28a745;
        }
        
        .stock-number {
            font-size: 2rem;
            font-weight: bold;
            margin: 0.5rem 0;
        }
        
        .stock-label {
            font-size: 0.9rem;
            color: #666;
        }
        
        .print-only {
            display: none;
        }
        
        @media print {
            .no-print {
                display: none !important;
            }
            
            .print-only {
                display: block;
            }
            
            .action-buttons {
                display: none !important;
            }
            
            .btn {
                display: none !important;
            }
            
            body {
                background: white;
                font-size: 12px;
            }
            
            .container {
                width: 100%;
                margin: 0;
                padding: 0;
            }
            
            table {
                width: 100%;
                font-size: 10px;
            }
            
            .danger-row, .warning-row, .critical-row {
                background-color: transparent !important;
                border-left: none !important;
            }
        }
        
        .action-buttons {
            display: flex;
            gap: 1rem;
            margin-bottom: 1.5rem;
            flex-wrap: wrap;
        }
        
        .btn-icon {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .table-responsive {
            overflow-x: auto;
        }
        
        .empty-state {
            text-align: center;
            padding: 3rem;
            color: #666;
        }
        
        .empty-state i {
            font-size: 3rem;
            margin-bottom: 1rem;
            color: #ccc;
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container">
        <div class="page-header">
            <h1><i class="fas fa-exclamation-triangle"></i> Produtos com Estoque Baixo</h1>
            <p class="page-subtitle">Monitoramento de produtos que necessitam de reabastecimento</p>
        </div>
        
        <!-- Cards de Resumo -->
        <div class="stock-info no-print">
            <div class="stock-card critical">
                <div class="stock-label">Crítico</div>
                <div class="stock-number">
                    <?= count(array_filter($produtos, function($p) { 
                        return ($p['estoque_minimo'] - $p['estoque_atual']) > 10; 
                    })) ?>
                </div>
                <small>Mais de 10 unidades abaixo</small>
            </div>
            
            <div class="stock-card warning">
                <div class="stock-label">Alerta</div>
                <div class="stock-number">
                    <?= count(array_filter($produtos, function($p) { 
                        $diff = $p['estoque_minimo'] - $p['estoque_atual'];
                        return $diff > 0 && $diff <= 10; 
                    })) ?>
                </div>
                <small>1-10 unidades abaixo</small>
            </div>
            
            <div class="stock-card good">
                <div class="stock-label">Total Produtos</div>
                <div class="stock-number"><?= count($produtos) ?></div>
                <small>Necessitando atenção</small>
            </div>
        </div>
        
        <div class="action-buttons no-print">
            <a href="novo_produto.php" class="btn btn-primary btn-icon">
                <i class="fas fa-plus"></i> Novo Produto
            </a>
            <a href="produtos.php" class="btn btn-outline btn-icon">
                <i class="fas fa-boxes"></i> Ver Todos Produtos
            </a>
            <button id="print-report" class="btn btn-secondary btn-icon">
                <i class="fas fa-print"></i> Imprimir Relatório
            </button>
            <button id="export-csv" class="btn btn-success btn-icon">
                <i class="fas fa-file-export"></i> Exportar CSV
            </button>
        </div>
        
        <div class="print-only">
            <h2>Relatório de Estoque Baixo</h2>
            <p>Data: <?= date('d/m/Y H:i') ?></p>
            <p>Total de produtos: <?= count($produtos) ?></p>
        </div>
        
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>Código</th>
                        <th>Produto</th>
                        <th>Categoria</th>
                        <th>Estoque Atual</th>
                        <th>Mínimo</th>
                        <th>Diferença</th>
                        <th>Status</th>
                        <th class="no-print">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($produtos)): ?>
                    <tr>
                        <td colspan="8">
                            <div class="empty-state">
                                <i class="fas fa-check-circle"></i>
                                <h3>Estoque em dia!</h3>
                                <p>Nenhum produto com estoque abaixo do mínimo</p>
                            </div>
                        </td>
                    </tr>
                    <?php else: ?>
                        <?php foreach ($produtos as $produto): 
                            $diferenca = $produto['estoque_minimo'] - $produto['estoque_atual'];
                            $percentual = $produto['estoque_minimo'] > 0 ? 
                                ($produto['estoque_atual'] / $produto['estoque_minimo']) * 100 : 0;
                            
                            // Definir classe baseada na severidade
                            if ($diferenca > 10) {
                                $classe = 'critical-row';
                                $status = 'Crítico';
                                $status_class = 'status-critical';
                            } elseif ($diferenca > 5) {
                                $classe = 'danger-row';
                                $status = 'Alto';
                                $status_class = 'status-danger';
                            } else {
                                $classe = 'warning-row';
                                $status = 'Atenção';
                                $status_class = 'status-warning';
                            }
                        ?>
                        <tr class="<?= $classe ?>">
                            <td><?= htmlspecialchars($produto['codigo_barras'] ?? 'N/A') ?></td>
                            <td>
                                <strong><?= htmlspecialchars($produto['nome']) ?></strong>
                                <?php if (!empty($produto['descricao'])): ?>
                                <br><small class="text-muted"><?= htmlspecialchars($produto['descricao']) ?></small>
                                <?php endif; ?>
                            </td>
                            <td><?= htmlspecialchars($produto['categoria'] ?? 'Sem categoria') ?></td>
                            <td>
                                <strong><?= number_format($produto['estoque_atual'], 2, ',', '.') ?></strong>
                                <small><?= $produto['unidade_medida'] ?? 'un' ?></small>
                            </td>
                            <td><?= number_format($produto['estoque_minimo'], 2, ',', '.') ?></td>
                            <td>
                                <span class="<?= $diferenca > 0 ? 'text-danger' : 'text-success' ?>">
                                    <?= number_format($diferenca, 2, ',', '.') ?>
                                </span>
                            </td>
                            <td>
                                <span class="status-badge <?= $status_class ?>">
                                    <?= $status ?>
                                </span>
                                <br>
                                <small><?= number_format($percentual, 1) ?>% do mínimo</small>
                            </td>
                            <td class="no-print">
                                <div class="action-buttons-small">
                                    <a href="editar_produto.php?id=<?= $produto['id'] ?>" class="btn btn-sm btn-secondary" title="Editar Produto">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="reabastecer.php?id=<?= $produto['id'] ?>" class="btn btn-sm btn-primary" title="Reabastecer Estoque">
                                        <i class="fas fa-cart-plus"></i>
                                    </a>
                                    <a href="historico_produto.php?id=<?= $produto['id'] ?>" class="btn btn-sm btn-info" title="Ver Histórico">
                                        <i class="fas fa-history"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        
        <?php if (!empty($produtos)): ?>
        <div class="table-footer no-print">
            <div class="table-summary">
                <p><strong>Total:</strong> <?= count($produtos) ?> produtos necessitando de atenção</p>
                <p><strong>Última atualização:</strong> <?= date('d/m/Y H:i') ?></p>
            </div>
        </div>
        <?php endif; ?>
    </div>
    
    <?php include 'includes/footer.php'; ?>
    
    <script src="js/script.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Impressão do relatório
        document.getElementById('print-report').addEventListener('click', function() {
            window.print();
        });
        
        // Exportação para CSV
        document.getElementById('export-csv').addEventListener('click', function() {
            exportToCSV();
        });
        
        function exportToCSV() {
            const rows = [];
            const headers = ['Código', 'Produto', 'Categoria', 'Estoque Atual', 'Mínimo', 'Diferença', 'Status'];
            
            rows.push(headers.join(','));
            
            // Coletar dados da tabela
            document.querySelectorAll('tbody tr').forEach(row => {
                if (row.querySelector('.empty-state')) return;
                
                const cells = row.querySelectorAll('td');
                const rowData = [
                    cells[0].textContent.trim(),
                    `"${cells[1].querySelector('strong').textContent.trim()}"`,
                    cells[2].textContent.trim(),
                    cells[3].textContent.trim().split(' ')[0],
                    cells[4].textContent.trim(),
                    cells[5].textContent.trim(),
                    cells[6].querySelector('.status-badge').textContent.trim()
                ];
                
                rows.push(rowData.join(','));
            });
            
            const csvContent = "data:text/csv;charset=utf-8," + rows.join('\n');
            const encodedUri = encodeURI(csvContent);
            const link = document.createElement("a");
            link.setAttribute("href", encodedUri);
            link.setAttribute("download", "estoque_baixo_" + new Date().toISOString().split('T')[0] + ".csv");
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        }
        
        // Adicionar filtros dinâmicos
        const filterInput = document.createElement('input');
        filterInput.type = 'text';
        filterInput.placeholder = 'Filtrar produtos...';
        filterInput.className = 'filter-input';
        filterInput.style.cssText = 'margin-bottom: 1rem; padding: 0.5rem; width: 100%; max-width: 300px;';
        
        document.querySelector('.action-buttons').after(filterInput);
        
        filterInput.addEventListener('input', function(e) {
            const filter = e.target.value.toLowerCase();
            const rows = document.querySelectorAll('tbody tr');
            
            rows.forEach(row => {
                if (row.querySelector('.empty-state')) return;
                
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(filter) ? '' : 'none';
            });
        });
    });
    </script>
</body>
</html>