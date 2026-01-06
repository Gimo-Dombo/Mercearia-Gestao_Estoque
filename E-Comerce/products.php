<?php
// products.php
session_start();
require_once 'api/config/database.php';

$database = new Database();
$db = $database->getConnection();

// Obter parâmetros da URL
$category = isset($_GET['category']) ? $_GET['category'] : 'all';
$subcategory = isset($_GET['subcategory']) ? $_GET['subcategory'] : '';
$search = isset($_GET['search']) ? $_GET['search'] : '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

// Construir query
$where = "WHERE p.status = 'active' AND s.status = 'approved'";
$params = [];
$types = "";

if ($category !== 'all') {
    $where .= " AND p.category = ?";
    $params[] = $category;
    $types .= "s";
}

if ($subcategory) {
    $where .= " AND p.subcategory = ?";
    $params[] = $subcategory;
    $types .= "s";
}

if ($search) {
    $where .= " AND (p.name LIKE ? OR p.description LIKE ? OR s.store_name LIKE ?)";
    $searchTerm = "%$search%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $types .= "sss";
}

// Obter produtos
$sql = "SELECT 
            p.*,
            s.store_name,
            s.store_slug,
            pi.image_url as main_image,
            AVG(r.rating) as avg_rating,
            COUNT(r.id) as review_count
        FROM products p
        JOIN seller_stores s ON p.seller_id = s.user_id
        LEFT JOIN product_images pi ON p.id = pi.product_id AND pi.is_primary = 1
        LEFT JOIN reviews r ON p.id = r.product_id
        $where
        GROUP BY p.id
        ORDER BY p.created_at DESC
        LIMIT ? OFFSET ?";

$params[] = $limit;
$params[] = $offset;
$types .= "ii";

$stmt = $db->prepare($sql);

if ($types) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$result = $stmt->get_result();
$products = $result->fetch_all(MYSQLI_ASSOC);

// Obter contagem total
$count_sql = "SELECT COUNT(*) as total FROM products p 
              JOIN seller_stores s ON p.seller_id = s.user_id 
              $where";
$count_stmt = $db->prepare($count_sql);

if ($types) {
    $count_stmt->bind_param(substr($types, 0, -2), ...array_slice($params, 0, -2));
}

$count_stmt->execute();
$count_result = $count_stmt->get_result();
$total_count = $count_result->fetch_assoc()['total'];
$total_pages = ceil($total_count / $limit);

// Obter filtros disponíveis
$filters_sql = "SELECT DISTINCT 
                    p.brand,
                    p.color,
                    p.size,
                    MIN(p.price) as min_price,
                    MAX(p.price) as max_price
                FROM products p
                JOIN seller_stores s ON p.seller_id = s.user_id
                $where
                GROUP BY p.brand, p.color, p.size";

$filters_stmt = $db->prepare($filters_sql);

if ($types) {
    $filters_stmt->bind_param(substr($types, 0, -2), ...array_slice($params, 0, -2));
}

$filters_stmt->execute();
$filters_result = $filters_stmt->get_result();
$filters = $filters_result->fetch_all(MYSQLI_ASSOC);

// Processar filtros
$brands = [];
$colors = [];
$sizes = [];
$min_price = PHP_INT_MAX;
$max_price = 0;

foreach ($filters as $filter) {
    if ($filter['brand']) $brands[] = $filter['brand'];
    if ($filter['color']) $colors[] = $filter['color'];
    if ($filter['size']) $sizes[] = $filter['size'];
    if ($filter['min_price'] < $min_price) $min_price = $filter['min_price'];
    if ($filter['max_price'] > $max_price) $max_price = $filter['max_price'];
}

$brands = array_unique($brands);
$colors = array_unique($colors);
$sizes = array_unique($sizes);

// Obter categorias
$categories_sql = "SELECT DISTINCT category, COUNT(*) as count 
                   FROM products 
                   WHERE status = 'active' 
                   GROUP BY category";
$categories_result = $db->query($categories_sql);
$categories = $categories_result->fetch_all(MYSQLI_ASSOC);

// Verificar se é favorito para usuários logados
$user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;
$wishlist_items = [];

if ($user_id) {
    $wishlist_sql = "SELECT product_id FROM wishlist WHERE user_id = ?";
    $wishlist_stmt = $db->prepare($wishlist_sql);
    $wishlist_stmt->bind_param("i", $user_id);
    $wishlist_stmt->execute();
    $wishlist_result = $wishlist_stmt->get_result();
    while ($row = $wishlist_result->fetch_assoc()) {
        $wishlist_items[] = $row['product_id'];
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars(ucfirst($category)); ?> - FashionHub</title>
    <?php include 'includes/head.php'; ?>
    <link rel="stylesheet" href="styles/products.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="products-page">
        <div class="container">
            <div class="page-header">
                <div class="breadcrumb">
                    <a href="index.html">Início</a>
                    <span>/</span>
                    <a href="products.php">Produtos</a>
                    <?php if ($category !== 'all'): ?>
                    <span>/</span>
                    <span><?php echo htmlspecialchars(ucfirst($category)); ?></span>
                    <?php endif; ?>
                </div>
                <h1><?php echo htmlspecialchars(ucfirst($category)); ?></h1>
                <p class="page-subtitle"><?php echo $total_count; ?> produtos encontrados</p>
            </div>
            
            <div class="products-container">
                <!-- Sidebar de Filtros -->
                <aside class="filters-sidebar">
                    <div class="filters-header">
                        <h3>Filtros</h3>
                        <button class="clear-filters" id="clearFilters">Limpar</button>
                    </div>
                    
                    <div class="filter-group">
                        <h4>Categoria</h4>
                        <div class="filter-options">
                            <a href="products.php" class="filter-option <?php echo $category === 'all' ? 'active' : ''; ?>">
                                <span>Todas</span>
                                <span class="filter-count"><?php echo $total_count; ?></span>
                            </a>
                            <?php foreach ($categories as $cat): ?>
                            <a href="products.php?category=<?php echo $cat['category']; ?>" 
                               class="filter-option <?php echo $category === $cat['category'] ? 'active' : ''; ?>">
                                <span><?php echo htmlspecialchars(ucfirst($cat['category'])); ?></span>
                                <span class="filter-count"><?php echo $cat['count']; ?></span>
                            </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    
                    <div class="filter-group">
                        <h4>Preço</h4>
                        <div class="price-filter">
                            <div class="price-inputs">
                                <input type="number" id="minPrice" placeholder="Min" 
                                       value="<?php echo floor($min_price); ?>">
                                <span>-</span>
                                <input type="number" id="maxPrice" placeholder="Max" 
                                       value="<?php echo ceil($max_price); ?>">
                            </div>
                            <input type="range" id="priceRange" min="<?php echo floor($min_price); ?>" 
                                   max="<?php echo ceil($max_price); ?>" 
                                   value="<?php echo ceil($max_price); ?>">
                        </div>
                    </div>
                    
                    <?php if (!empty($brands)): ?>
                    <div class="filter-group">
                        <h4>Marca</h4>
                        <div class="filter-options">
                            <?php foreach ($brands as $brand): ?>
                            <label class="filter-checkbox">
                                <input type="checkbox" name="brand" value="<?php echo htmlspecialchars($brand); ?>">
                                <span><?php echo htmlspecialchars($brand); ?></span>
                            </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($colors)): ?>
                    <div class="filter-group">
                        <h4>Cor</h4>
                        <div class="color-options">
                            <?php foreach ($colors as $color): ?>
                            <label class="color-option" style="background-color: <?php echo $color; ?>;" 
                                   title="<?php echo htmlspecialchars($color); ?>">
                                <input type="checkbox" name="color" value="<?php echo htmlspecialchars($color); ?>">
                            </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($sizes)): ?>
                    <div class="filter-group">
                        <h4>Tamanho</h4>
                        <div class="size-options">
                            <?php foreach ($sizes as $size): ?>
                            <label class="size-option">
                                <input type="checkbox" name="size" value="<?php echo htmlspecialchars($size); ?>">
                                <span><?php echo htmlspecialchars($size); ?></span>
                            </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <button class="btn-primary apply-filters">Aplicar Filtros</button>
                </aside>
                
                <!-- Produtos -->
                <main class="products-main">
                    <div class="products-toolbar">
                        <div class="sort-options">
                            <label>Ordenar por:</label>
                            <select id="sortBy">
                                <option value="newest">Mais Recentes</option>
                                <option value="price_asc">Preço: Menor para Maior</option>
                                <option value="price_desc">Preço: Maior para Menor</option>
                                <option value="popular">Mais Populares</option>
                                <option value="rating">Melhor Avaliados</option>
                            </select>
                        </div>
                        
                        <div class="view-options">
                            <button class="view-btn active" data-view="grid">
                                <i class="fas fa-th"></i>
                            </button>
                            <button class="view-btn" data-view="list">
                                <i class="fas fa-list"></i>
                            </button>
                        </div>
                    </div>
                    
                    <div class="products-grid" id="productsGrid">
                        <?php if (empty($products)): ?>
                        <div class="no-products">
                            <i class="fas fa-search"></i>
                            <h3>Nenhum produto encontrado</h3>
                            <p>Tente ajustar seus filtros ou buscar outro termo</p>
                            <a href="products.php" class="btn-primary">Ver todos os produtos</a>
                        </div>
                        <?php else: ?>
                            <?php foreach ($products as $product): ?>
                            <div class="product-card" data-id="<?php echo $product['id']; ?>">
                                <div class="product-image">
                                    <a href="product-details.php?id=<?php echo $product['id']; ?>">
                                        <img src="<?php echo htmlspecialchars($product['main_image'] ?? 'https://via.placeholder.com/300'); ?>" 
                                             alt="<?php echo htmlspecialchars($product['name']); ?>"
                                             onerror="this.src='https://via.placeholder.com/300'">
                                    </a>
                                    <?php if ($product['discount_percentage']): ?>
                                    <span class="discount-badge">-<?php echo $product['discount_percentage']; ?>%</span>
                                    <?php endif; ?>
                                    <button class="wishlist-btn <?php echo in_array($product['id'], $wishlist_items) ? 'active' : ''; ?>" 
                                            data-product="<?php echo $product['id']; ?>">
                                        <i class="fas fa-heart"></i>
                                    </button>
                                    <button class="quick-view-btn" data-id="<?php echo $product['id']; ?>">
                                        <i class="fas fa-eye"></i> Vista Rápida
                                    </button>
                                </div>
                                <div class="product-info">
                                    <div class="product-meta">
                                        <a href="store.php?slug=<?php echo $product['store_slug']; ?>" 
                                           class="store-name">
                                            <?php echo htmlspecialchars($product['store_name']); ?>
                                        </a>
                                        <?php if ($product['avg_rating']): ?>
                                        <div class="product-rating">
                                            <div class="stars">
                                                <?php 
                                                $rating = round($product['avg_rating']);
                                                for ($i = 1; $i <= 5; $i++): 
                                                ?>
                                                <i class="fas fa-star <?php echo $i <= $rating ? 'filled' : ''; ?>"></i>
                                                <?php endfor; ?>
                                            </div>
                                            <span>(<?php echo $product['review_count']; ?>)</span>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                    <h3 class="product-title">
                                        <a href="product-details.php?id=<?php echo $product['id']; ?>">
                                            <?php echo htmlspecialchars($product['name']); ?>
                                        </a>
                                    </h3>
                                    <div class="product-price">
                                        <?php if ($product['discount_price']): ?>
                                        <span class="original-price">
                                            <?php echo number_format($product['price'], 2, ',', '.'); ?> Kz
                                        </span>
                                        <span class="discount-price">
                                            <?php echo number_format($product['discount_price'], 2, ',', '.'); ?> Kz
                                        </span>
                                        <?php else: ?>
                                        <span class="current-price">
                                            <?php echo number_format($product['price'], 2, ',', '.'); ?> Kz
                                        </span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="product-actions">
                                        <button class="btn-outline add-to-cart" 
                                                data-product="<?php echo $product['id']; ?>">
                                            <i class="fas fa-shopping-cart"></i> Adicionar
                                        </button>
                                        <button class="btn-primary buy-now" 
                                                data-product="<?php echo $product['id']; ?>">
                                            Comprar
                                        </button>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Paginação -->
                    <?php if ($total_pages > 1): ?>
                    <div class="pagination">
                        <?php if ($page > 1): ?>
                        <a href="?category=<?php echo $category; ?>&page=<?php echo $page - 1; ?>" 
                           class="page-prev">
                            <i class="fas fa-chevron-left"></i> Anterior
                        </a>
                        <?php endif; ?>
                        
                        <div class="page-numbers">
                            <?php 
                            $start = max(1, $page - 2);
                            $end = min($total_pages, $page + 2);
                            
                            for ($i = $start; $i <= $end; $i++): 
                            ?>
                            <a href="?category=<?php echo $category; ?>&page=<?php echo $i; ?>" 
                               class="<?php echo $i === $page ? 'active' : ''; ?>">
                                <?php echo $i; ?>
                            </a>
                            <?php endfor; ?>
                        </div>
                        
                        <?php if ($page < $total_pages): ?>
                        <a href="?category=<?php echo $category; ?>&page=<?php echo $page + 1; ?>" 
                           class="page-next">
                            Próxima <i class="fas fa-chevron-right"></i>
                        </a>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                </main>
            </div>
        </div>
    </div>
    
    <?php include 'includes/footer.php'; ?>
    
    <script src="scripts/products.js"></script>
    <script>
        $(document).ready(function() {
            // Inicializar filtros
            initFilters();
            
            // Inicializar ordenação
            initSorting();
            
            // Inicializar wishlist
            initWishlist();
            
            // Inicializar carrinho
            initCart();
        });
    </script>
</body>
</html>