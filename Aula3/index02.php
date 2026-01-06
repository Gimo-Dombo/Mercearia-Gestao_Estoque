<?php
session_start();
require 'db.php';

// Configurações do sistema
define('PRODUTOS_POR_PAGINA', 12);
define('IMAGEM_PADRAO', '../images/default-product.jpg');

// Função para sanitizar dados
function sanitize($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

// Buscar todas as categorias com produtos ativos
$query_categorias = "SELECT c.id, c.nome, COUNT(p.id) as total_produtos 
                     FROM categorias c
                     JOIN produtos p ON p.categoria_id = c.id
                     WHERE p.ativo = 1
                     GROUP BY c.id, c.nome
                     ORDER BY c.nome";
$categorias = $mysqli->query($query_categorias);

// Configurações para paginação
$pagina_atual = isset($_GET['pagina']) ? max(1, (int)$_GET['pagina']) : 1;
$offset = ($pagina_atual - 1) * PRODUTOS_POR_PAGINA;

// Obter categoria ativa (da URL ou primeira categoria)
$categoria_ativa = isset($_GET['categoria']) ? (int)$_GET['categoria'] : null;
if (!$categoria_ativa && $categorias->num_rows > 0) {
    $categorias->data_seek(0);
    $primeira_categoria = $categorias->fetch_assoc();
    $categoria_ativa = $primeira_categoria['id'];
}

// Buscar produtos da categoria ativa
$produtos = [];
$total_produtos = 0;
$total_paginas = 1;

if ($categoria_ativa) {
    $query_produtos = "SELECT p.*, c.nome as categoria_nome 
                      FROM produtos p
                      JOIN categorias c ON p.categoria_id = c.id
                      WHERE p.categoria_id = ? AND p.ativo = 1
                      LIMIT ? OFFSET ?";
    
    $limit = PRODUTOS_POR_PAGINA;
    $offset_value = $offset;
    
    $stmt = $mysqli->prepare($query_produtos);
    if ($stmt === false) {
        die("Erro na preparação da query: " . $mysqli->error);
    }
    
    $stmt->bind_param("iii", $categoria_ativa, $limit, $offset_value);
    
    if (!$stmt->execute()) {
        die("Erro na execução da query: " . $stmt->error);
    }
    
    $produtos = $stmt->get_result();
    if ($produtos === false) {
        die("Erro ao obter resultados: " . $stmt->error);
    }

    // Calcular total de páginas
    $query_total = "SELECT COUNT(*) as total FROM produtos WHERE categoria_id = ? AND ativo = 1";
    $stmt_total = $mysqli->prepare($query_total);
    $stmt_total->bind_param("i", $categoria_ativa);
    $stmt_total->execute();
    $total_produtos = $stmt_total->get_result()->fetch_assoc()['total'];
    $total_paginas = ceil($total_produtos / PRODUTOS_POR_PAGINA);
}
?>

<!DOCTYPE html>
<html lang="pt" class="no-js">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0">
    <meta name="description" content="Catálogo completo de produtos disponíveis">
    <title>Catálogo de Produtos | Sua Empresa</title>
    
    <!-- Favicon -->
    <link rel="icon" href="../images/favicon.ico" type="image/x-icon">
    
    <!-- CSS -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">
    <link rel="stylesheet" href="css/main.min.css">
    <link rel="stylesheet" href="css/catalog.css">
    <link rel="stylesheet" href="css/index.css">
  
    <!-- Preload de fontes -->
    <link rel="preload" href="fonts/roboto.woff2" as="font" type="font/woff2" crossorigin>
    
    <!-- Meta tags para SEO -->
    <meta property="og:title" content="Catálogo de Produtos | Sua Empresa">
    <meta property="og:description" content="Explore nossa variedade de produtos de alta qualidade">
    <meta property="og:image" content="../images/og-image.jpg">
    <meta property="og:url" content="<?= 'https://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'] ?>">
    <meta name="twitter:card" content="summary_large_image">
</head>
<body class="catalog-page">
    <!-- Barra de carregamento -->
    <div class="page-loader">
        <div class="loader-spinner"></div>
    </div>
    
    <?php include 'includes/header.php'; ?>
    
    <main class="main-content">
        <div class="container">
            <!-- Cabeçalho do catálogo -->
            <section class="catalog-header">
                <div class="breadcrumb">
                    <a href="/">Home</a> &raquo; <span>Catálogo</span>
                </div>
                
                <h1 class="page-title animate__animated animate__fadeIn">
                    <i class="fas fa-box-open"></i> Nossos Produtos
                </h1>
                
                <div class="catalog-controls">
                    <div class="search-box">
                        <i class="fas fa-search"></i>
                        <input type="text" id="search-input" placeholder="Buscar produtos..." aria-label="Buscar produtos">
                        <button id="clear-search" aria-label="Limpar busca"><i class="fas fa-times"></i></button>
                    </div>
                    
                    <div class="filter-group">
                        <select id="category-filter" class="custom-select" aria-label="Filtrar por categoria">
                            <option value="">Todas as categorias</option>
                            <?php 
                            $categorias->data_seek(0);
                            while($categoria = $categorias->fetch_assoc()): 
                            ?>
                                <option value="<?= $categoria['id'] ?>" <?= $categoria['id'] == $categoria_ativa ? 'selected' : '' ?>>
                                    <?= sanitize($categoria['nome']) ?> (<?= $categoria['total_produtos'] ?>)
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                </div>
            </section>
            
            <!-- Abas de categorias -->
            <section class="category-tabs">
                <div class="tabs-container">
                    <button class="tab-btn active" data-category="all">
                        <i class="fas fa-th"></i> Todos
                    </button>
                    
                    <?php 
                    $categorias->data_seek(0);
                    while($categoria = $categorias->fetch_assoc()): 
                    ?>
                        <button class="tab-btn <?= $categoria['id'] == $categoria_ativa ? 'active' : '' ?>" 
                                data-category="<?= $categoria['id'] ?>">
                            <?= sanitize($categoria['nome']) ?> 
                            <span class="badge"><?= $categoria['total_produtos'] ?></span>
                        </button>
                    <?php endwhile; ?>
                </div>
            </section>
            
            <!-- Container de produtos -->
            <section class="products-container">
                <?php if ($produtos && $produtos->num_rows > 0): ?>
                    <div class="product-grid">
                        <?php while($produto = $produtos->fetch_assoc()): 
                            // Definir valor padrão para 'destaque' se não existir
                            $produto['destaque'] = $produto['destaque'] ?? false;
                        ?>
                            <article class="product-card" data-category="<?= $produto['categoria_id'] ?>" 
                                     data-id="<?= $produto['id'] ?>">
                                <div class="product-image-container">
                                    <img src="../uploads/produtos/<?= $produto['id'] ?>.jpg" 
                                         alt="<?= sanitize($produto['nome']) ?>" 
                                         class="product-image"
                                         onerror="this.src='<?= IMAGEM_PADRAO ?>'"
                                         <?= isset($_SESSION['usuario_id']) ? 'data-href="produtos/detalhes.php?id='.$produto['id'].'"' : 'data-modal="login-modal"' ?>>
                                    
                                    <?php if($produto['destaque']): ?>
                                        <span class="product-badge featured">
                                            <i class="fas fa-star"></i> Destaque
                                        </span>
                                    <?php endif; ?>
                                    
                                    <div class="product-actions">
                                        <?php if(isset($_SESSION['usuario_id'])): ?>
                                            <a href="produtos/detalhes.php?id=<?= $produto['id'] ?>" 
                                               class="btn-action view-details" 
                                               aria-label="Ver detalhes do produto">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                        <?php else: ?>
                                            <button class="btn-action view-details" 
                                                    data-modal="login-modal"
                                                    aria-label="Faça login para ver detalhes">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                
                                <div class="product-info">
                                    <h3 class="product-title"><?= sanitize($produto['nome']) ?></h3>
                                    
                                    <div class="product-meta">
                                        <span class="product-category">
                                            <i class="fas fa-tag"></i> <?= sanitize($produto['categoria_nome']) ?>
                                        </span>
                                        <span class="product-price">
                                            <?= number_format($produto['preco_venda'], 2, ',', '.') ?> MZN
                                        </span>
                                    </div>
                                    
                                    <p class="product-description">
                                        <?= sanitize(substr($produto['descricao'], 0, 100)) ?>
                                        <?= strlen($produto['descricao']) > 100 ? '...' : '' ?>
                                    </p>
                                    
                                    <div class="product-stock <?= $produto['quantidade_estoque'] < $produto['estoque_minimo'] ? 'low' : 'ok' ?>">
                                        <i class="fas fa-<?= $produto['quantidade_estoque'] < $produto['estoque_minimo'] ? 'exclamation-triangle' : 'check-circle' ?>"></i>
                                        <?= $produto['quantidade_estoque'] ?> <?= $produto['unidade_medida'] ?> disponíveis
                                    </div>
                                    
                                    <?php if(isset($_SESSION['usuario_id'])): ?>
                                        <button class="btn-add-to-cart" data-id="<?= $produto['id'] ?>">
                                            <i class="fas fa-cart-plus"></i> Adicionar
                                        </button>
                                    <?php else: ?>
                                        <button class="btn-add-to-cart" data-modal="login-modal">
                                            <i class="fas fa-lock"></i> Login para comprar
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </article>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-state animate__animated animate__fadeIn">
                        <i class="fas fa-box-open fa-3x"></i>
                        <h3>Nenhum produto encontrado</h3>
                        <p>Não encontramos produtos nesta categoria. Tente outra categoria ou busca.</p>
                        <button class="btn-reset-filters">Limpar todos os filtros</button>
                    </div>
                <?php endif; ?>
            </section>
            
            <!-- Paginação -->
            <?php if ($total_paginas > 1): ?>
                <nav class="pagination" aria-label="Navegação de páginas">
                    <?php if ($pagina_atual > 1): ?>
                        <a href="?pagina=<?= $pagina_atual - 1 ?>&categoria=<?= $categoria_ativa ?>" 
                           class="page-link prev" 
                           aria-label="Página anterior">
                            <i class="fas fa-chevron-left"></i>
                        </a>
                    <?php endif; ?>
                    
                    <?php 
                    $inicio = max(1, $pagina_atual - 2);
                    $fim = min($total_paginas, $pagina_atual + 2);
                    
                    if ($inicio > 1) {
                        echo '<span class="page-dots">...</span>';
                    }
                    
                    for ($i = $inicio; $i <= $fim; $i++): 
                    ?>
                        <a href="?pagina=<?= $i ?>&categoria=<?= $categoria_ativa ?>" 
                           class="page-link <?= $i == $pagina_atual ? 'active' : '' ?>"
                           aria-label="Página <?= $i ?>">
                            <?= $i ?>
                        </a>
                    <?php endfor; ?>
                    
                    <?php if ($fim < $total_paginas): ?>
                        <span class="page-dots">...</span>
                    <?php endif; ?>
                    
                    <?php if ($pagina_atual < $total_paginas): ?>
                        <a href="?pagina=<?= $pagina_atual + 1 ?>&categoria=<?= $categoria_ativa ?>" 
                           class="page-link next"
                           aria-label="Próxima página">
                            <i class="fas fa-chevron-right"></i>
                        </a>
                    <?php endif; ?>
                </nav>
            <?php endif; ?>
        </div>
    </main>
    
    <!-- Modal de Login -->
    <div id="login-modal" class="modal">
        <div class="modal-content animate__animated animate__fadeInDown">
            <button class="modal-close" aria-label="Fechar modal">&times;</button>
            
            <div class="modal-header">
                <h3><i class="fas fa-lock"></i> Acesso Restrito</h3>
            </div>
            
            <div class="modal-body">
                <p>Para acessar os detalhes dos produtos e realizar compras, você precisa estar logado.</p>
                
                <div class="auth-options">
                    <a href="../login.php" class="btn-login">
                        <i class="fas fa-sign-in-alt"></i> Fazer Login
                    </a>
                    <a href="../registro.php" class="btn-register">
                        <i class="fas fa-user-plus"></i> Criar Conta
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <?php include 'includes/footer.php'; ?>
    
    <!-- JavaScript -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
    <script src="js/main.min.js" defer></script>
    <script src="js/catalog.min.js" defer></script>
</body>
</html>