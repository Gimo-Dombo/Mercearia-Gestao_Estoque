<?php
// listar_produtos.php
session_start();
require 'db.php';

if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit();
}
    



// Filtros
$filtroNome = isset($_GET['nome']) ? trim($_GET['nome']) : '';
$filtroCategoria = isset($_GET['categoria_id']) ? intval($_GET['categoria_id']) : '';
$filtroAtivo = isset($_GET['ativo']) ? intval($_GET['ativo']) : 1;

// Construir query com filtros
$sql = "SELECT p.*, c.nome as categoria_nome, f.nome as fornecedor_nome 
        FROM produtos_itens p
        LEFT JOIN categorias c ON p.categoria_id = c.id
        LEFT JOIN fornecedores f ON p.fornecedor_id = f.id
        WHERE p.ativo = ?";

$params = [$filtroAtivo];
$types = "i";

if (!empty($filtroNome)) {
    $sql .= " AND p.nome LIKE ?";
    $params[] = "%$filtroNome%";
    $types .= "s";
}

if (!empty($filtroCategoria)) {
    $sql .= " AND p.categoria_id = ?";
    $params[] = $filtroCategoria;
    $types .= "i";
}

$sql .= " ORDER BY p.nome";

$stmt = $mysqli->prepare($sql);

if ($types === "i") {
    $stmt->bind_param($types, $params[0]);
} else {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$result = $stmt->get_result();
$produtos = $result->fetch_all(MYSQLI_ASSOC);

// Obter categorias para o filtro
$sqlCategorias = "SELECT id, nome FROM categorias WHERE ativo = TRUE ORDER BY nome";
$resultCategorias = $mysqli->query($sqlCategorias);
$categorias = $resultCategorias->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lista de Produtos</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="css/index.css">
    <link rel="stylesheet" href="css/mobile.css">
    <style>
        .table-responsive {
            margin-top: 20px;
        }
        .actions-column {
            white-space: nowrap;
        }
        .positive {
            color: #28a745;
        }
        .negative {
            color: #dc3545;
        }
        .filter-section {
            background-color: #f8f9fa;
            padding: 20px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1 class="my-4"><i class="bi bi-box-seam"></i> Lista de Produtos</h1>
        
        <div class="filter-section">
            <form method="GET" class="row g-3">
                <div class="col-md-4">
                    <label for="nome" class="form-label">Nome do Produto</label>
                    <input type="text" class="form-control" id="nome" name="nome" value="<?= htmlspecialchars($filtroNome) ?>">
                </div>
                
                <div class="col-md-3">
                    <label for="categoria_id" class="form-label">Categoria</label>
                    <select class="form-select" id="categoria_id" name="categoria_id">
                        <option value="">Todas</option>
                        <?php foreach ($categorias as $categoria): ?>
                            <option value="<?= $categoria['id'] ?>" <?= $filtroCategoria == $categoria['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($categoria['nome']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="col-md-3">
                    <label for="ativo" class="form-label">Status</label>
                    <select class="form-select" id="ativo" name="ativo">
                        <option value="1" <?= $filtroAtivo == 1 ? 'selected' : '' ?>>Ativos</option>
                        <option value="0" <?= $filtroAtivo == 0 ? 'selected' : '' ?>>Inativos</option>
                    </select>
                </div>
                
                <div class="col-md-2 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-funnel"></i> Filtrar
                    </button>
                </div>
            </form>
        </div>
        
        <div class="d-flex justify-content-between mb-3">
            <a href="cadastrar_produto.php" class="btn btn-success">
                <i class="bi bi-plus-circle"></i> Novo Produto
            </a>
            <span class="badge bg-primary">
                Total: <?= count($produtos) ?> produto(s)
            </span>
        </div>
        
        <div class="table-responsive">
            <table class="table table-striped table-hover">
                <thead class="table-dark">
                    <tr>
                        <th>Nome</th>
                        <th>Categoria</th>
                        <th>Quantidade</th>
                        <th>Preço Compra</th>
                        <th>Preço Venda</th>
                        <th>Lucro</th>
                        <th>Série</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($produtos as $produto): 
    $lucroUnidade = $produto['preco_venda'] - $produto['preco_compra'];
    $lucroTotal = $lucroUnidade * $produto['quantidade_estoque'];
    
    // Cálculo seguro da margem de lucro
    if ($produto['preco_compra'] > 0) {
        $margemLucro = ($lucroUnidade / $produto['preco_compra']) * 100;
    } else {
        $margemLucro = 0; // Ou outro valor padrão que faça sentido para seu sistema
    }
?>
                        <tr>
                            <td><?= htmlspecialchars($produto['nome']) ?></td>
                            <td><?= htmlspecialchars($produto['categoria_nome'] ?? '') ?></td>
                            <td>
                                <?= number_format($produto['quantidade_estoque'], 2, ',', '.') ?>
                                <small class="text-muted"><?= $produto['tipo_quantidade'] ?></small>
                            </td>
                            <td><?= number_format($produto['preco_compra'], 2, ',', '.') ?> MT</td>
                            <td><?= number_format($produto['preco_venda'], 2, ',', '.') ?> MT</td>
                            <td class="<?= $lucroUnidade >= 0 ? 'positive' : 'negative' ?>">
                                <?= number_format($lucroUnidade, 2, ',', '.') ?> MT
                                <small class="d-block"><?= number_format($margemLucro, 2, ',', '.') ?>%</small>
                            </td>
                            <td>
                                <small><?= $produto['serie_produto'] ?></small>
                                <?php if ($produto['serie_embalagem']): ?>
                                    <small class="d-block"><?= $produto['serie_embalagem'] ?></small>
                                <?php endif; ?>
                            </td>
                            <td class="actions-column">
                                <a href="editar_produto.php?id=<?= $produto['id'] ?>" class="btn btn-sm btn-warning" title="Editar">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <?php if ($produto['ativo']): ?>
                                    <a href="desativar_produto.php?id=<?= $produto['id'] ?>" class="btn btn-sm btn-danger" title="Desativar">
                                        <i class="bi bi-trash"></i>
                                    </a>
                                <?php else: ?>
                                    <a href="ativar_produto.php?id=<?= $produto['id'] ?>" class="btn btn-sm btn-success" title="Ativar">
                                        <i class="bi bi-check-circle"></i>
                                    </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>