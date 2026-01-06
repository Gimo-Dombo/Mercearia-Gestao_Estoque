<?php
session_start();
require 'db.php';

// Buscar todas as categorias com produtos ativos
$query_categorias = "SELECT c.id, c.nome, COUNT(p.id) as total_produtos 
                     FROM categorias c
                     JOIN produtos p ON p.categoria_id = c.id
                     WHERE p.ativo = 1
                     GROUP BY c.id, c.nome
                     ORDER BY c.nome";
$categorias = $mysqli->query($query_categorias);

// Configurações para paginação
$produtos_por_pagina = 12;
$pagina_atual = isset($_GET['pagina']) ? (int)$_GET['pagina'] : 1;
$offset = ($pagina_atual - 1) * $produtos_por_pagina;
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Catálogo de Produtos</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/produtos.css">
    <link rel="stylesheet" href="css/index.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <div class="container">
        <div class="catalog-header">
            <h1><i class="fas fa-boxes"></i> Catálogo de Produtos</h1>
            <div class="search-filter">
                <input type="text" id="search-input" placeholder="Pesquisar produtos...">
                <select id="category-filter">
                    <option value="">Todas as categorias</option>
                    <?php while($categoria = $categorias->fetch_assoc()): ?>
                        <option value="<?= $categoria['id'] ?>"><?= htmlspecialchars($categoria['nome']) ?> (<?= $categoria['total_produtos'] ?>)</option>
                    <?php endwhile; ?>
                </select>
            </div>
        </div>

        <div class="category-tabs">
            <?php 
            // Reset pointer para reutilizar o resultado
            $categorias->data_seek(0); 
            $first = true;
            while($categoria = $categorias->fetch_assoc()): 
            ?>
                <button class="tab-btn <?= $first ? 'active' : '' ?>" data-category="<?= $categoria['id'] ?>">
                    <?= htmlspecialchars($categoria['nome']) ?> 
                    <span class="badge"><?= $categoria['total_produtos'] ?></span>
                </button>
                <?php $first = false; ?>
            <?php endwhile; ?>
        </div>

        <div class="products-container">
            <?php
            // Mostrar produtos da primeira categoria por padrão
            $categorias->data_seek(0);
            $primeira_categoria = $categorias->fetch_assoc();
            
            $query_produtos = "SELECT p.*, c.nome as categoria_nome 
                              FROM produtos p
                              JOIN categorias c ON p.categoria_id = c.id
                              WHERE p.categoria_id = ? AND p.ativo = 1
                              LIMIT ? OFFSET ?";
            $stmt = $mysqli->prepare($query_produtos);
            $stmt->bind_param("iii", $primeira_categoria['id'], $produtos_por_pagina, $offset);
            $stmt->execute();
            $produtos = $stmt->get_result();
            
            if ($produtos->num_rows > 0):
                while($produto = $produtos->fetch_assoc()):
            ?>
                    <div class="product-card" data-category="<?= $produto['categoria_id'] ?>">
                        <div class="product-image">
                            <img src="../uploads/produtos/<?= $produto['id'] ?>.jpg" alt="<?= htmlspecialchars($produto['nome']) ?>" 
                                 onerror="this.src='../images/default-product.jpg'">
                            <?php if(isset($_SESSION['usuario_id'])): ?>
                                <a href="produtos/detalhes.php?= $produto['id'] ?>" class="view-details">
                                    <i class="fas fa-eye"></i> Detalhes
                                </a>
                            <?php else: ?>
                                <div class="login-prompt">
                                    <p>Faça login para ver detalhes</p>
                                    <a href="../login.php" class="btn-login">Login</a>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="product-info">
                            <h3><?= htmlspecialchars($produto['nome']) ?></h3>
                            <div class="product-meta">
                                <span class="category"><?= htmlspecialchars($produto['categoria_nome']) ?></span>
                                <span class="price"><?= number_format($produto['preco_venda'], 2, ',', '.') ?> MZN</span>
                            </div>
                            <p class="description"><?= htmlspecialchars(substr($produto['descricao'], 0, 100)) ?>...</p>
                            <div class="stock-status <?= $produto['quantidade_estoque'] < $produto['estoque_minimo'] ? 'low' : 'ok' ?>">
                                <i class="fas fa-<?= $produto['quantidade_estoque'] < $produto['estoque_minimo'] ? 'exclamation-triangle' : 'check-circle' ?>"></i>
                                <?= $produto['quantidade_estoque'] ?> <?= $produto['unidade_medida'] ?>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="no-products">
                    <i class="fas fa-box-open"></i>
                    <p>Nenhum produto encontrado nesta categoria.</p>
                </div>
            <?php endif; ?>
        </div>

        <div class="pagination">
            <?php
            // Calcular total de páginas
            $query_total = "SELECT COUNT(*) as total FROM produtos WHERE categoria_id = ? AND ativo = 1";
            $stmt_total = $mysqli->prepare($query_total);
            $stmt_total->bind_param("i", $primeira_categoria['id']);
            $stmt_total->execute();
            $total_produtos = $stmt_total->get_result()->fetch_assoc()['total'];
            $total_paginas = ceil($total_produtos / $produtos_por_pagina);
            
            if ($total_paginas > 1):
                if ($pagina_atual > 1):
                    echo '<a href="?pagina='.($pagina_atual - 1).'" class="page-link"><i class="fas fa-chevron-left"></i></a>';
                endif;
                
                for ($i = 1; $i <= $total_paginas; $i++):
                    echo '<a href="?pagina='.$i.'" class="page-link '.($i == $pagina_atual ? 'active' : '').'">'.$i.'</a>';
                endfor;
                
                if ($pagina_atual < $total_paginas):
                    echo '<a href="?pagina='.($pagina_atual + 1).'" class="page-link"><i class="fas fa-chevron-right"></i></a>';
                endif;
            endif;
            ?>
        </div>
    </div>

    <?php include 'includes/footer.php'; ?>

    <script src="js/produtos.js"></script>
</body>
</html>