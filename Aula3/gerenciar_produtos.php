<?php
require 'db.php';
//require 'auth.php';
//requireAnyNivelAcesso(['admin', 'gerente']);

// Paginação
$pagina = isset($_GET['pagina']) ? (int)$_GET['pagina'] : 1;
$por_pagina = 10;
$offset = ($pagina - 1) * $por_pagina;

// Filtros
$filtro = isset($_GET['filtro']) ? $_GET['filtro'] : '';
$categoria_id = isset($_GET['categoria_id']) ? (int)$_GET['categoria_id'] : 0;
$estoque_baixo = isset($_GET['estoque_baixo']) ? 1 : 0;

// Consulta produtos
$query = "SELECT SQL_CALC_FOUND_ROWS p.id, p.nome, p.codigo_barras, p.preco_venda, 
                 p.quantidade_estoque, p.estoque_minimo, p.ativo,
                 c.nome as categoria
          FROM produtos p
          LEFT JOIN categorias c ON p.categoria_id = c.id
          WHERE (p.nome LIKE ? OR p.codigo_barras LIKE ?)";
$params = ["%$filtro%", "%$filtro%"];

if ($categoria_id > 0) {
    $query .= " AND p.categoria_id = ?";
    $params[] = $categoria_id;
}

if ($estoque_baixo) {
    $query .= " AND p.quantidade_estoque < p.estoque_minimo";
}

$query .= " ORDER BY p.nome ASC LIMIT $offset, $por_pagina";

$stmt = $mysqli->prepare($query);
$stmt->bind_param(str_repeat('s', count($params)), ...$params);
$stmt->execute();
$produtos = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Total de produtos para paginação
$total_produtos = $mysqli->query("SELECT FOUND_ROWS()")->fetch_row()[0];
$total_paginas = ceil($total_produtos / $por_pagina);

// Buscar categorias para o filtro
$categorias = $mysqli->query("SELECT id, nome FROM categorias WHERE ativo = 1 ORDER BY nome")->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gerenciar Produtos - Sistema Mercearia</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/dashboard.css">
    <link rel="stylesheet" href="css/index.css">
    <link rel="stylesheet" href="css/mobile.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <?php include 'includes/header_admin1.php'; ?>
    
    <div class="container">
        <div class="page-header">
            <h1><i class="fas fa-boxes"></i> Gerenciar Produtos</h1>
            <div>
                <a href="novo_produto_admin.php" class="btn btn-primary"><i class="fas fa-plus"></i> Novo Produto</a>
                <a href="importar_produtos.php" class="btn btn-secondary"><i class="fas fa-file-import"></i> Importar</a>
            </div>
        </div>
        
        <div class="filtros-card">
            <form method="GET" class="filtros-form">
                <div class="form-group">
                    <input type="text" name="filtro" placeholder="Buscar por nome ou código" value="<?= htmlspecialchars($filtro) ?>">
                </div>
                <div class="form-group">
                    <select name="categoria_id">
                        <option value="0">Todas categorias</option>
                        <?php foreach ($categorias as $categoria): ?>
                        <option value="<?= $categoria['id'] ?>" <?= $categoria_id == $categoria['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($categoria['nome']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group checkbox-group">
                    <input type="checkbox" id="estoque_baixo" name="estoque_baixo" <?= $estoque_baixo ? 'checked' : '' ?>>
                    <label for="estoque_baixo">Apenas estoque baixo</label>
                </div>
                <button type="submit" class="btn btn-secondary"><i class="fas fa-filter"></i> Filtrar</button>
                <a href="gerenciar_produtos.php" class="btn btn-outline">Limpar</a>
            </form>
        </div>
        
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Código</th>
                        <th>Produto</th>
                        <th>Categoria</th>
                        <th>Preço</th>
                        <th>Estoque</th>
                        <th>Status</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($produtos as $produto): ?>
                    <tr class="<?= $produto['quantidade_estoque'] < $produto['estoque_minimo'] ? 'warning-row' : '' ?>">
                        <td><?= $produto['codigo_barras'] ?: 'N/A' ?></td>
                        <td><?= htmlspecialchars($produto['nome']) ?></td>
                        <td><?= htmlspecialchars($produto['categoria'] ?? 'Sem categoria') ?></td>
                        <td><?= number_format($produto['preco_venda'], 2, ',', '.') ?> MZN</td>
                        <td>
                            <div class="stock-info">
                                <span><?= $produto['quantidade_estoque'] ?></span>
                                <?php if ($produto['estoque_minimo'] > 0): ?>
                                <small>Mín: <?= $produto['estoque_minimo'] ?></small>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td>
                            <span class="status-badge <?= $produto['ativo'] ? 'active' : 'inactive' ?>">
                                <?= $produto['ativo'] ? 'Ativo' : 'Inativo' ?>
                            </span>
                        </td>
                        <td class="actions">
                            <a href="editar_produto.php?id=<?= $produto['id'] ?>" class="btn btn-sm btn-primary" title="Editar">
                                <i class="fas fa-edit"></i>
                            </a>
                            <a href="reabastecer.php?id=<?= $produto['id'] ?>" class="btn btn-sm btn-success" title="Reabastecer">
                                <i class="fas fa-cart-plus"></i>
                            </a>
                            <form action="alterar_status_produto.php" method="POST" class="inline-form">
                                <input type="hidden" name="id" value="<?= $produto['id'] ?>">
                                <input type="hidden" name="acao" value="<?= $produto['ativo'] ? 'desativar' : 'ativar' ?>">
                                <button type="submit" class="btn btn-sm <?= $produto['ativo'] ? 'btn-warning' : 'btn-success' ?>" title="<?= $produto['ativo'] ? 'Desativar' : 'Ativar' ?>">
                                    <i class="fas <?= $produto['ativo'] ? 'fa-eye-slash' : 'fa-eye' ?>"></i>
                                </button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <?php if ($total_paginas > 1): ?>
        <div class="pagination">
            <?php if ($pagina > 1): ?>
            <a href="?<?= http_build_query(array_merge($_GET, ['pagina' => $pagina - 1])) ?>" class="btn btn-outline">
                <i class="fas fa-chevron-left"></i> Anterior
            </a>
            <?php endif; ?>
            
            <span>Página <?= $pagina ?> de <?= $total_paginas ?></span>
            
            <?php if ($pagina < $total_paginas): ?>
            <a href="?<?= http_build_query(array_merge($_GET, ['pagina' => $pagina + 1])) ?>" class="btn btn-outline">
                Próxima <i class="fas fa-chevron-right"></i>
            </a>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
    
    <?php include 'includes/footer.php'; ?>
</body>
</html>