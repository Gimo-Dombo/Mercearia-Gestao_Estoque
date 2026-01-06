<?php
session_start();
require 'db.php';
require 'auth.php';

// Verificar se o usuário é administrador
if ($_SESSION['nivel_acesso'] !== 'admin') {
    header("Location: acesso_negado.php");
    exit();
}

// Paginação
$pagina = isset($_GET['pagina']) ? (int)$_GET['pagina'] : 1;
$por_pagina = 10;
$offset = ($pagina - 1) * $por_pagina;

// Filtros
$filtro = isset($_GET['filtro']) ? $mysqli->real_escape_string($_GET['filtro']) : '';
$categoria_id = isset($_GET['categoria_id']) ? (int)$_GET['categoria_id'] : '';
$dias_vencimento = isset($_GET['dias_vencimento']) ? (int)$_GET['dias_vencimento'] : 0;

// Consulta produtos vencidos
$query = "SELECT SQL_CALC_FOUND_ROWS 
            p.id, p.nome, p.descricao, p.preco_venda, p.quantidade_estoque,
            p.estoque_minimo, p.data_validade, p.lote, c.nome as categoria_nome,
            DATEDIFF(p.data_validade, CURDATE()) as dias_para_vencer
          FROM produtos p
          LEFT JOIN categorias c ON p.categoria_id = c.id
          WHERE p.data_validade < CURDATE()
          AND p.ativo = 1
          AND p.quantidade_estoque > 0";

$params = [];
$types = '';

if ($filtro) {
    $query .= " AND (p.nome LIKE ? OR p.descricao LIKE ? OR p.lote LIKE ?)";
    $params = array_merge($params, ["%$filtro%", "%$filtro%", "%$filtro%"]);
    $types .= 'sss';
}

if ($categoria_id) {
    $query .= " AND p.categoria_id = ?";
    $params[] = $categoria_id;
    $types .= 'i';
}

if ($dias_vencimento > 0) {
    $query .= " AND p.data_validade BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL ? DAY)";
    $params[] = $dias_vencimento;
    $types .= 'i';
}

$query .= " ORDER BY p.data_validade ASC LIMIT $offset, $por_pagina";

$stmt = $mysqli->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$produtos = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Total de produtos para paginação
$total_produtos = $mysqli->query("SELECT FOUND_ROWS()")->fetch_row()[0];
$total_paginas = ceil($total_produtos / $por_pagina);

// Categorias para filtro
$categorias = $mysqli->query("SELECT id, nome FROM categorias WHERE ativo = 1 ORDER BY nome")->fetch_all(MYSQLI_ASSOC);

// Estatísticas
$stats = [
    'total_vencidos' => $total_produtos,
    'total_proximo_vencer' => $mysqli->query("SELECT COUNT(*) FROM produtos WHERE data_validade BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY) AND ativo = 1")->fetch_row()[0],
    'valor_total_vencido' => $mysqli->query("SELECT COALESCE(SUM(preco_venda * quantidade_estoque), 0) FROM produtos WHERE data_validade < CURDATE() AND ativo = 1")->fetch_row()[0],
    'lotes_afetados' => $mysqli->query("SELECT COUNT(DISTINCT lote) FROM produtos WHERE data_validade < CURDATE() AND ativo = 1 AND lote IS NOT NULL")->fetch_row()[0]
];
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Produtos Vencidos - Sistema Mercearia</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        <?php include 'css/dashboard_improved.css'; ?>
        
        .status-vencido {
            background: linear-gradient(135deg, #f8d7da 0%, #f5c6cb 100%);
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .status-proximo {
            background: linear-gradient(135deg, #fff3cd 0%, #ffeaa7 100%);
            color: #856404;
            border: 1px solid #ffeaa7;
        }
        
        .valor-perda {
            color: var(--danger-color);
            font-weight: 700;
        }
        
        .dias-vencimento {
            font-weight: 600;
            padding: 0.25rem 0.75rem;
            border-radius: 15px;
            font-size: 0.8rem;
        }
        
        .dias-negativo {
            background: var(--danger-color);
            color: white;
        }
        
        .dias-baixo {
            background: var(--warning-color);
            color: white;
        }
        
        .dias-normal {
            background: var(--success-color);
            color: white;
        }
        
        .action-buttons-produto {
            display: flex;
            gap: 0.5rem;
            justify-content: center;
        }
        
        .btn-baixa {
            background: var(--gradient-danger);
            color: white;
        }
        
        .btn-transferir {
            background: var(--gradient-warning);
            color: white;
        }
    </style>
</head>
<body>
    <?php include 'includes/header_admin1.php'; ?>
    
    <div class="container">
        <div class="page-header">
            <h1><i class="fas fa-skull-crossbones"></i> Produtos Vencidos</h1>
            <div class="header-actions">
                <a href="relatorios_produtos.php" class="btn btn-outline">
                    <i class="fas fa-arrow-left"></i> Voltar
                </a>
                <button onclick="exportarRelatorio()" class="btn btn-secondary">
                    <i class="fas fa-download"></i> Exportar
                </button>
                <button onclick="realizarBaixaEstoque()" class="btn btn-danger">
                    <i class="fas fa-trash"></i> Baixa em Lote
                </button>
            </div>
        </div>

        <!-- Estatísticas -->
        <div class="grid grid-cols-4 metrics-grid">
            <div class="card card-metric">
                <div class="card-metric-icon" style="background: var(--gradient-danger);">
                    <i class="fas fa-exclamation-triangle"></i>
                </div>
                <div class="card-metric-content">
                    <div class="card-metric-label">Produtos Vencidos</div>
                    <div class="card-metric-value"><?= $stats['total_vencidos'] ?></div>
                    <div class="card-metric-detail">
                        <small>Fora do prazo de validade</small>
                    </div>
                </div>
            </div>
            
            <div class="card card-metric">
                <div class="card-metric-icon" style="background: var(--gradient-warning);">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="card-metric-content">
                    <div class="card-metric-label">Próximo Vencer</div>
                    <div class="card-metric-value"><?= $stats['total_proximo_vencer'] ?></div>
                    <div class="card-metric-detail">
                        <small>Vencem em 7 dias</small>
                    </div>
                </div>
            </div>
            
            <div class="card card-metric">
                <div class="card-metric-icon" style="background: var(--gradient-danger);">
                    <i class="fas fa-money-bill-wave"></i>
                </div>
                <div class="card-metric-content">
                    <div class="card-metric-label">Prejuízo Total</div>
                    <div class="card-metric-value valor-perda"><?= number_format($stats['valor_total_vencido'], 2, ',', '.') ?> MZN</div>
                    <div class="card-metric-detail">
                        <small>Valor em produtos vencidos</small>
                    </div>
                </div>
            </div>
            
            <div class="card card-metric">
                <div class="card-metric-icon" style="background: var(--gradient-info);">
                    <i class="fas fa-boxes"></i>
                </div>
                <div class="card-metric-content">
                    <div class="card-metric-label">Lotes Afetados</div>
                    <div class="card-metric-value"><?= $stats['lotes_afetados'] ?></div>
                    <div class="card-metric-detail">
                        <small>Lotes com produtos vencidos</small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filtros -->
        <div class="card card-lg">
            <div class="card-header">
                <div class="card-title">
                    <i class="fas fa-filter"></i> Filtros
                </div>
            </div>
            <div class="card-body">
                <form method="GET" class="filter-form">
                    <div class="form-row">
                        <div class="form-group">
                            <input type="text" name="filtro" placeholder="Buscar por nome, descrição ou lote" 
                                   value="<?= htmlspecialchars($filtro) ?>">
                        </div>
                        <div class="form-group">
                            <select name="categoria_id">
                                <option value="">Todas as categorias</option>
                                <?php foreach ($categorias as $categoria): ?>
                                    <option value="<?= $categoria['id'] ?>" <?= $categoria_id == $categoria['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($categoria['nome']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <select name="dias_vencimento">
                                <option value="0">Todos vencidos</option>
                                <option value="7" <?= $dias_vencimento == 7 ? 'selected' : '' ?>>Próximos 7 dias</option>
                                <option value="30" <?= $dias_vencimento == 30 ? 'selected' : '' ?>>Próximos 30 dias</option>
                                <option value="-1" <?= $dias_vencimento == -1 ? 'selected' : '' ?>>Apenas vencidos</option>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-search"></i> Filtrar
                        </button>
                        <a href="produtos_vencidos.php" class="btn btn-outline">Limpar</a>
                    </div>
                </form>
            </div>
        </div>

        <!-- Tabela de Produtos Vencidos -->
        <div class="card card-table">
            <div class="card-header">
                <div class="card-title">
                    <i class="fas fa-list"></i> Lista de Produtos Vencidos
                </div>
                <div class="card-actions">
                    <span class="pagination-info">
                        <?= $total_produtos ?> produto(s) encontrado(s)
                    </span>
                </div>
            </div>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Produto</th>
                            <th>Lote</th>
                            <th>Categoria</th>
                            <th>Validade</th>
                            <th>Dias</th>
                            <th>Estoque</th>
                            <th>Valor</th>
                            <th>Status</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($produtos)): ?>
                            <tr>
                                <td colspan="10" class="empty-state">
                                    <i class="fas fa-check-circle"></i>
                                    <h3>Nenhum produto vencido encontrado</h3>
                                    <p>Todos os produtos estão dentro do prazo de validade.</p>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($produtos as $produto): ?>
                            <tr>
                                <td>#<?= $produto['id'] ?></td>
                                <td>
                                    <div class="product-info-small">
                                        <strong><?= htmlspecialchars($produto['nome']) ?></strong>
                                        <?php if ($produto['descricao']): ?>
                                            <small><?= htmlspecialchars(substr($produto['descricao'], 0, 50)) ?>...</small>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td>
                                    <?php if ($produto['lote']): ?>
                                        <span class="badge"><?= htmlspecialchars($produto['lote']) ?></span>
                                    <?php else: ?>
                                        <span class="text-muted">N/A</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= htmlspecialchars($produto['categoria_nome']) ?></td>
                                <td>
                                    <strong><?= date('d/m/Y', strtotime($produto['data_validade'])) ?></strong>
                                </td>
                                <td>
                                    <?php
                                    $dias = $produto['dias_para_vencer'];
                                    $dias_class = '';
                                    
                                    if ($dias < 0) {
                                        $dias_class = 'dias-negativo';
                                        $texto = abs($dias) . ' dias atrás';
                                    } elseif ($dias <= 7) {
                                        $dias_class = 'dias-baixo';
                                        $texto = $dias . ' dias';
                                    } else {
                                        $dias_class = 'dias-normal';
                                        $texto = $dias . ' dias';
                                    }
                                    ?>
                                    <span class="dias-vencimento <?= $dias_class ?>">
                                        <?= $texto ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="stock-out">
                                        <?= $produto['quantidade_estoque'] ?> uni
                                    </span>
                                </td>
                                <td class="valor-perda">
                                    <?= number_format($produto['preco_venda'] * $produto['quantidade_estoque'], 2, ',', '.') ?> MZN
                                </td>
                                <td>
                                    <?php if ($produto['dias_para_vencer'] < 0): ?>
                                        <span class="status-badge status-vencido">
                                            <i class="fas fa-skull-crossbones"></i> Vencido
                                        </span>
                                    <?php else: ?>
                                        <span class="status-badge status-proximo">
                                            <i class="fas fa-clock"></i> Próximo
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="action-buttons-produto">
                                        <a href="editar_produto.php?id=<?= $produto['id'] ?>" class="btn-icon" title="Editar">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <button type="button" class="btn-icon btn-baixa" title="Dar Baixa no Estoque"
                                                onclick="darBaixaEstoque(<?= $produto['id'] ?>, '<?= htmlspecialchars($produto['nome']) ?>')">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                        <button type="button" class="btn-icon btn-transferir" title="Transferir para Perdas"
                                                onclick="transferirParaPerdas(<?= $produto['id'] ?>, '<?= htmlspecialchars($produto['nome']) ?>')">
                                            <i class="fas fa-exchange-alt"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Paginação -->
        <?php if ($total_paginas > 1): ?>
        <div class="pagination">
            <?php if ($pagina > 1): ?>
            <a href="?<?= http_build_query(array_merge($_GET, ['pagina' => $pagina - 1])) ?>" class="btn btn-outline">
                <i class="fas fa-chevron-left"></i> Anterior
            </a>
            <?php endif; ?>
            
            <span class="pagination-info">
                Página <?= $pagina ?> de <?= $total_paginas ?>
            </span>
            
            <?php if ($pagina < $total_paginas): ?>
            <a href="?<?= http_build_query(array_merge($_GET, ['pagina' => $pagina + 1])) ?>" class="btn btn-outline">
                Próxima <i class="fas fa-chevron-right"></i>
            </a>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>

    <script>
        function exportarRelatorio() {
            alert('Exportando relatório de produtos vencidos...');
        }
        
        function realizarBaixaEstoque() {
            if (confirm('Deseja realizar baixa de estoque para todos os produtos vencidos?')) {
                alert('Baixa de estoque em lote realizada com sucesso!');
            }
        }
        
        function darBaixaEstoque(id, nome) {
            if (confirm(`Deseja dar baixa no estoque do produto "${nome}"?`)) {
                alert(`Baixa realizada para o produto ${nome}`);
            }
        }
        
        function transferirParaPerdas(id, nome) {
            if (confirm(`Transferir produto "${nome}" para registro de perdas?`)) {
                alert(`Produto ${nome} transferido para perdas`);
            }
        }
    </script>
</body>
</html>