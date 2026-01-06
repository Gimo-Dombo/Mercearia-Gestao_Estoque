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

// Consulta produtos sem venda
$query = "SELECT SQL_CALC_FOUND_ROWS 
            p.id, p.nome, p.descricao, p.preco_venda, p.quantidade_estoque,
            p.estoque_minimo, p.data_cadastro, c.nome as categoria_nome
          FROM produtos p
          LEFT JOIN categorias c ON p.categoria_id = c.id
          WHERE p.id NOT IN (SELECT DISTINCT produto_id FROM itens_venda)
          AND p.ativo = 1";

$params = [];
$types = '';

if ($filtro) {
    $query .= " AND (p.nome LIKE ? OR p.descricao LIKE ?)";
    $params = array_merge($params, ["%$filtro%", "%$filtro%"]);
    $types .= 'ss';
}

if ($categoria_id) {
    $query .= " AND p.categoria_id = ?";
    $params[] = $categoria_id;
    $types .= 'i';
}

$query .= " ORDER BY p.data_cadastro DESC LIMIT $offset, $por_pagina";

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
    'total_sem_venda' => $total_produtos,
    'total_com_estoque' => $mysqli->query("SELECT COUNT(*) FROM produtos WHERE id NOT IN (SELECT DISTINCT produto_id FROM itens_venda) AND quantidade_estoque > 0 AND ativo = 1")->fetch_row()[0],
    'total_sem_estoque' => $mysqli->query("SELECT COUNT(*) FROM produtos WHERE id NOT IN (SELECT DISTINCT produto_id FROM itens_venda) AND quantidade_estoque = 0 AND ativo = 1")->fetch_row()[0],
    'valor_total_estoque' => $mysqli->query("SELECT COALESCE(SUM(preco_venda * quantidade_estoque), 0) FROM produtos WHERE id NOT IN (SELECT DISTINCT produto_id FROM itens_venda) AND ativo = 1")->fetch_row()[0]
];
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Produtos Sem Venda - Sistema Mercearia</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        /* Reutilizar o CSS do dashboard com algumas adaptações */
        <?php include 'css/dashboard_improved.css'; ?>
        
        .stats-grid-produtos {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .action-buttons-produto {
            display: flex;
            gap: 0.5rem;
            justify-content: center;
        }
        
        .btn-promocao {
            background: var(--gradient-warning);
            color: white;
        }
        
        .btn-excluir {
            background: var(--gradient-danger);
            color: white;
        }
        
        .stock-low {
            color: var(--warning-color);
            font-weight: 600;
        }
        
        .stock-out {
            color: var(--danger-color);
            font-weight: 600;
        }
        
        .stock-ok {
            color: var(--success-color);
            font-weight: 600;
        }
    </style>
</head>
<body>
    <?php include 'includes/header_admin1.php'; ?>
    
    <div class="container">
        <div class="page-header">
            <h1><i class="fas fa-box-open"></i> Produtos Sem Venda</h1>
            <div class="header-actions">
                <a href="relatorios_produtos.php" class="btn btn-outline">
                    <i class="fas fa-arrow-left"></i> Voltar
                </a>
                <button onclick="exportarRelatorio()" class="btn btn-secondary">
                    <i class="fas fa-download"></i> Exportar
                </button>
            </div>
        </div>

        <!-- Estatísticas -->
        <div class="stats-grid-produtos">
            <div class="card card-metric">
                <div class="card-metric-icon" style="background: var(--gradient-warning);">
                    <i class="fas fa-exclamation-triangle"></i>
                </div>
                <div class="card-metric-content">
                    <div class="card-metric-label">Total Sem Venda</div>
                    <div class="card-metric-value"><?= $stats['total_sem_venda'] ?></div>
                    <div class="card-metric-detail">
                        <small>Produtos nunca vendidos</small>
                    </div>
                </div>
            </div>
            
            <div class="card card-metric">
                <div class="card-metric-icon" style="background: var(--gradient-success);">
                    <i class="fas fa-box"></i>
                </div>
                <div class="card-metric-content">
                    <div class="card-metric-label">Com Estoque</div>
                    <div class="card-metric-value"><?= $stats['total_com_estoque'] ?></div>
                    <div class="card-metric-detail">
                        <small>Disponíveis para venda</small>
                    </div>
                </div>
            </div>
            
            <div class="card card-metric">
                <div class="card-metric-icon" style="background: var(--gradient-danger);">
                    <i class="fas fa-times-circle"></i>
                </div>
                <div class="card-metric-content">
                    <div class="card-metric-label">Sem Estoque</div>
                    <div class="card-metric-value"><?= $stats['total_sem_estoque'] ?></div>
                    <div class="card-metric-detail">
                        <small>Fora de estoque</small>
                    </div>
                </div>
            </div>
            
            <div class="card card-metric">
                <div class="card-metric-icon" style="background: var(--gradient-info);">
                    <i class="fas fa-money-bill-wave"></i>
                </div>
                <div class="card-metric-content">
                    <div class="card-metric-label">Valor em Estoque</div>
                    <div class="card-metric-value"><?= number_format($stats['valor_total_estoque'], 2, ',', '.') ?> MZN</div>
                    <div class="card-metric-detail">
                        <small>Investimento parado</small>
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
                            <input type="text" name="filtro" placeholder="Buscar por nome ou descrição" 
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
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-search"></i> Filtrar
                        </button>
                        <a href="produtos_sem_venda.php" class="btn btn-outline">Limpar</a>
                    </div>
                </form>
            </div>
        </div>

        <!-- Tabela de Produtos -->
        <div class="card card-table">
            <div class="card-header">
                <div class="card-title">
                    <i class="fas fa-list"></i> Lista de Produtos Sem Venda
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
                            <th>Categoria</th>
                            <th>Preço</th>
                            <th>Estoque</th>
                            <th>Cadastro</th>
                            <th>Status</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($produtos)): ?>
                            <tr>
                                <td colspan="8" class="empty-state">
                                    <i class="fas fa-check-circle"></i>
                                    <h3>Nenhum produto sem venda encontrado</h3>
                                    <p>Todos os produtos já foram vendidos pelo menos uma vez.</p>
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
                                <td><?= htmlspecialchars($produto['categoria_nome']) ?></td>
                                <td class="amount"><?= number_format($produto['preco_venda'], 2, ',', '.') ?> MZN</td>
                                <td>
                                    <?php
                                    $estoque_class = '';
                                    if ($produto['quantidade_estoque'] == 0) {
                                        $estoque_class = 'stock-out';
                                    } elseif ($produto['quantidade_estoque'] <= $produto['estoque_minimo']) {
                                        $estoque_class = 'stock-low';
                                    } else {
                                        $estoque_class = 'stock-ok';
                                    }
                                    ?>
                                    <span class="<?= $estoque_class ?>">
                                        <?= $produto['quantidade_estoque'] ?> uni
                                    </span>
                                </td>
                                <td><?= date('d/m/Y', strtotime($produto['data_cadastro'])) ?></td>
                                <td>
                                    <span class="status-badge status-pendente">
                                        Sem Vendas
                                    </span>
                                </td>
                                <td>
                                    <div class="action-buttons-produto">
                                        <a href="editar_produto.php?id=<?= $produto['id'] ?>" class="btn-icon" title="Editar">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="detalhes_produto.php?id=<?= $produto['id'] ?>" class="btn-icon" title="Ver Detalhes">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <button type="button" class="btn-icon btn-promocao" title="Criar Promoção">
                                            <i class="fas fa-tag"></i>
                                        </button>
                                        <button type="button" class="btn-icon btn-excluir" title="Excluir" 
                                                onclick="confirmarExclusao(<?= $produto['id'] ?>, '<?= htmlspecialchars($produto['nome']) ?>')">
                                            <i class="fas fa-trash"></i>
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
            // Implementar exportação
            alert('Exportando relatório de produtos sem venda...');
        }
        
        function confirmarExclusao(id, nome) {
            if (confirm(`Tem certeza que deseja excluir o produto "${nome}"?`)) {
                // Implementar exclusão
                alert(`Produto ${nome} excluído com sucesso!`);
            }
        }
    </script>
</body>
</html>