<?php
// stores.php
session_start();

// Verifica se o arquivo de configuração do banco de dados existe
$database_file = 'api/config/database.php';
if (!file_exists($database_file)) {
    die("Erro: Arquivo de configuração do banco de dados não encontrado em: " . $database_file);
}

require_once $database_file;

// Cria a instância do banco de dados
$database = new Database();
$db = $database->getConnection();

// Verifica se a conexão foi estabelecida com sucesso
if (!$db) {
    $error_message = isset($_SESSION['error']) ? $_SESSION['error'] : 'Erro na conexão com o banco de dados.';
    unset($_SESSION['error']);
    
    die("<div style='padding: 20px; text-align: center;'>
            <h2>Erro de Conexão</h2>
            <p>$error_message</p>
            <p>Por favor, tente novamente mais tarde ou entre em contato com o suporte.</p>
         </div>");
}

// Parâmetros
$category = isset($_GET['category']) ? $_GET['category'] : 'all';
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'rating';
$search = isset($_GET['search']) ? $_GET['search'] : '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 12;
$offset = ($page - 1) * $limit;

// Construir query
$where = "WHERE s.status = 'approved'";
$params = [];
$types = "";

if ($category !== 'all') {
    $where .= " AND s.category = ?";
    $params[] = $category;
    $types .= "s";
}

if ($search) {
    $where .= " AND (s.store_name LIKE ? OR s.description LIKE ?)";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
    $types .= "ss";
}

// Ordenação
$order_by = "";
switch ($sort) {
    case 'rating':
        $order_by = "s.rating DESC, s.total_sales DESC";
        break;
    case 'sales':
        $order_by = "s.total_sales DESC";
        break;
    case 'newest':
        $order_by = "s.created_at DESC";
        break;
    case 'name':
        $order_by = "s.store_name ASC";
        break;
    default:
        $order_by = "s.rating DESC";
}

// Inicializa variáveis
$stores = [];
$total_count = 0;
$total_pages = 0;
$categories = [];
$featured_stores = [];

try {
    // Buscar lojas
    $sql = "SELECT 
                s.*,
                u.first_name,
                u.last_name,
                u.email,
                u.avatar_url as owner_avatar,
                COUNT(DISTINCT p.id) as products_count,
                AVG(COALESCE(r.rating, 0)) as avg_rating,
                COUNT(DISTINCT r.id) as reviews_count
            FROM seller_stores s
            JOIN users u ON s.user_id = u.id
            LEFT JOIN products p ON s.user_id = p.seller_id AND p.status = 'active'
            LEFT JOIN reviews r ON p.id = r.product_id
            $where
            GROUP BY s.id
            ORDER BY $order_by
            LIMIT ? OFFSET ?";

    // Adiciona LIMIT e OFFSET aos parâmetros
    $params[] = $limit;
    $params[] = $offset;
    $types .= "ii";

    $stmt = $db->prepare($sql);
    if (!$stmt) {
        throw new Exception("Erro ao preparar a consulta: " . $db->error);
    }
    
    // Bind parameters apenas se houver tipos
    if (!empty($types)) {
        $stmt->bind_param($types, ...$params);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    $stores = $result->fetch_all(MYSQLI_ASSOC);

    // Contagem total
    $count_sql = "SELECT COUNT(DISTINCT s.id) as total 
                  FROM seller_stores s
                  WHERE s.status = 'approved'";
    
    if ($category !== 'all' || $search) {
        // Remove a cláusula WHERE inicial e mantém apenas as condições específicas
        $where_conditions = substr($where, 6); // Remove "WHERE "
        $count_sql .= " AND " . $where_conditions;
    }

    // Para a contagem, precisamos apenas dos parâmetros sem LIMIT e OFFSET
    $count_params = array_slice($params, 0, -2);
    $count_types = substr($types, 0, -2);
    
    $count_stmt = $db->prepare($count_sql);
    if ($count_stmt) {
        // Bind parameters apenas se houver tipos
        if (!empty($count_types)) {
            $count_stmt->bind_param($count_types, ...$count_params);
        }
        $count_stmt->execute();
        $count_result = $count_stmt->get_result();
        $total_row = $count_result->fetch_assoc();
        $total_count = $total_row['total'] ?? 0;
    } else {
        // Fallback: consulta simples
        $fallback_result = $db->query("SELECT COUNT(*) as total FROM seller_stores WHERE status = 'approved'");
        $total_row = $fallback_result->fetch_assoc();
        $total_count = $total_row['total'] ?? 0;
    }
    
    $total_pages = ceil($total_count / $limit);

    // Categorias disponíveis
    $categories_sql = "SELECT DISTINCT category, COUNT(*) as count 
                       FROM seller_stores 
                       WHERE status = 'approved' 
                       GROUP BY category 
                       ORDER BY category ASC";
    $categories_result = $db->query($categories_sql);
    if ($categories_result) {
        $categories = $categories_result->fetch_all(MYSQLI_ASSOC);
    }

    // Lojas em destaque (melhor avaliadas)
    $featured_sql = "SELECT 
                        s.*,
                        u.first_name,
                        u.last_name
                     FROM seller_stores s
                     JOIN users u ON s.user_id = u.id
                     WHERE s.status = 'approved'
                     ORDER BY COALESCE(s.rating, 0) DESC, s.total_sales DESC
                     LIMIT 6";
    $featured_result = $db->query($featured_sql);
    if ($featured_result) {
        $featured_stores = $featured_result->fetch_all(MYSQLI_ASSOC);
    }

} catch (Exception $e) {
    error_log("Erro na consulta: " . $e->getMessage());
    $error_message = "Ocorreu um erro ao carregar as lojas. Por favor, tente novamente.";
}

// Se não houver lojas em destaque, mostra uma mensagem
if (empty($featured_stores)) {
    $featured_stores = [];
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lojas - FashionHub</title>
    <?php include 'includes/head.php'; ?>
    <link rel="stylesheet" href="styles/stores.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="stores-page">
        <div class="container">
            <?php if (isset($error_message)): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-triangle"></i>
                <?php echo htmlspecialchars($error_message); ?>
            </div>
            <?php endif; ?>
            
            <div class="page-header">
                <div class="breadcrumb">
                    <a href="index.php">Início</a>
                    <span>/</span>
                    <span>Lojas</span>
                </div>
                <h1>Lojas</h1>
                <p class="page-subtitle"><?php echo $total_count; ?> lojas encontradas</p>
            </div>
            
            <!-- Lojas em Destaque -->
            <section class="featured-stores">
                <h2>Lojas em Destaque</h2>
                <?php if (!empty($featured_stores)): ?>
                <div class="featured-grid">
                    <?php foreach ($featured_stores as $store): ?>
                    <div class="featured-store-card">
                        <div class="store-banner">
                            <?php if (!empty($store['banner_url'])): ?>
                            <img src="<?php echo htmlspecialchars($store['banner_url']); ?>" 
                                 alt="<?php echo htmlspecialchars($store['store_name']); ?>">
                            <?php else: ?>
                            <div class="banner-placeholder"></div>
                            <?php endif; ?>
                        </div>
                        <div class="store-info">
                            <div class="store-logo">
                                <?php if (!empty($store['logo_url'])): ?>
                                <img src="<?php echo htmlspecialchars($store['logo_url']); ?>" 
                                     alt="<?php echo htmlspecialchars($store['store_name']); ?>">
                                <?php else: ?>
                                <div class="logo-placeholder">
                                    <?php echo substr($store['store_name'], 0, 1); ?>
                                </div>
                                <?php endif; ?>
                            </div>
                            <div class="store-details">
                                <h3>
                                    <a href="store.php?slug=<?php echo urlencode($store['store_slug'] ?? ''); ?>">
                                        <?php echo htmlspecialchars($store['store_name'] ?? 'Loja sem nome'); ?>
                                    </a>
                                </h3>
                                <div class="store-rating">
                                    <div class="stars">
                                        <?php 
                                        $rating = round($store['rating'] ?? 0);
                                        for ($i = 1; $i <= 5; $i++): 
                                        ?>
                                        <i class="fas fa-star <?php echo $i <= $rating ? 'filled' : ''; ?>"></i>
                                        <?php endfor; ?>
                                    </div>
                                    <span>(<?php echo $store['total_sales'] ?? 0; ?> vendas)</span>
                                </div>
                                <p class="store-category">
                                    <?php echo htmlspecialchars(ucfirst($store['category'] ?? 'geral')); ?>
                                </p>
                            </div>
                        </div>
                        <div class="store-actions">
                            <button class="btn-outline follow-store-btn" 
                                    data-store="<?php echo $store['id'] ?? ''; ?>">
                                <i class="fas fa-plus"></i> Seguir
                            </button>
                            <a href="store.php?slug=<?php echo urlencode($store['store_slug'] ?? ''); ?>" 
                               class="btn-primary">
                                Ver Loja
                            </a>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                <div class="no-featured">
                    <p>Nenhuma loja em destaque no momento.</p>
                </div>
                <?php endif; ?>
            </section>
            
            <!-- Todas as Lojas -->
            <section class="all-stores">
                <div class="stores-header">
                    <h2>Todas as Lojas</h2>
                    <div class="stores-toolbar">
                        <div class="search-stores">
                            <form method="GET" action="">
                                <input type="hidden" name="category" value="<?php echo htmlspecialchars($category); ?>">
                                <input type="hidden" name="sort" value="<?php echo htmlspecialchars($sort); ?>">
                                <input type="text" name="search" placeholder="Buscar lojas..." 
                                       value="<?php echo htmlspecialchars($search); ?>">
                                <button type="submit"><i class="fas fa-search"></i></button>
                            </form>
                        </div>
                        
                        <div class="sort-options">
                            <label>Ordenar por:</label>
                            <select id="sortStores" onchange="updateSort(this.value)">
                                <option value="rating" <?php echo $sort === 'rating' ? 'selected' : ''; ?>>Melhor Avaliadas</option>
                                <option value="sales" <?php echo $sort === 'sales' ? 'selected' : ''; ?>>Mais Vendas</option>
                                <option value="newest" <?php echo $sort === 'newest' ? 'selected' : ''; ?>>Mais Recentes</option>
                                <option value="name" <?php echo $sort === 'name' ? 'selected' : ''; ?>>Ordem Alfabética</option>
                            </select>
                        </div>
                    </div>
                </div>
                
                <div class="stores-container">
                    <!-- Categorias -->
                    <aside class="stores-sidebar">
                        <div class="categories-filter">
                            <h3>Categorias</h3>
                            <div class="categories-list">
                                <a href="stores.php?sort=<?php echo urlencode($sort); ?>&search=<?php echo urlencode($search); ?>" 
                                   class="category-item <?php echo $category === 'all' ? 'active' : ''; ?>">
                                    <span>Todas as Lojas</span>
                                    <span class="category-count"><?php echo $total_count; ?></span>
                                </a>
                                <?php if (!empty($categories)): ?>
                                <?php foreach ($categories as $cat): ?>
                                <a href="stores.php?category=<?php echo urlencode($cat['category']); ?>&sort=<?php echo urlencode($sort); ?>&search=<?php echo urlencode($search); ?>" 
                                   class="category-item <?php echo $category === $cat['category'] ? 'active' : ''; ?>">
                                    <span><?php echo htmlspecialchars(ucfirst($cat['category'])); ?></span>
                                    <span class="category-count"><?php echo $cat['count']; ?></span>
                                </a>
                                <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="store-filters">
                            <h3>Filtros</h3>
                            <div class="filter-group">
                                <h4>Avaliação Mínima</h4>
                                <div class="rating-filter">
                                    <?php for ($i = 5; $i >= 1; $i--): ?>
                                    <label class="rating-option">
                                        <input type="checkbox" name="min_rating" value="<?php echo $i; ?>">
                                        <div class="stars">
                                            <?php for ($j = 1; $j <= 5; $j++): ?>
                                            <i class="fas fa-star <?php echo $j <= $i ? 'filled' : ''; ?>"></i>
                                            <?php endfor; ?>
                                        </div>
                                        <span>e acima</span>
                                    </label>
                                    <?php endfor; ?>
                                </div>
                            </div>
                        </div>
                    </aside>
                    
                    <!-- Lista de Lojas -->
                    <main class="stores-grid">
                        <?php if (empty($stores)): ?>
                        <div class="no-stores">
                            <i class="fas fa-store"></i>
                            <h3>Nenhuma loja encontrada</h3>
                            <p>Tente ajustar seus filtros ou buscar outro termo</p>
                        </div>
                        <?php else: ?>
                            <?php foreach ($stores as $store): ?>
                            <div class="store-card">
                                <div class="store-header">
                                    <div class="store-logo">
                                        <?php if (!empty($store['logo_url'])): ?>
                                        <img src="<?php echo htmlspecialchars($store['logo_url']); ?>" 
                                             alt="<?php echo htmlspecialchars($store['store_name']); ?>">
                                        <?php else: ?>
                                        <div class="logo-placeholder">
                                            <?php echo substr($store['store_name'], 0, 1); ?>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="store-title">
                                        <h3>
                                            <a href="store.php?slug=<?php echo urlencode($store['store_slug'] ?? ''); ?>">
                                                <?php echo htmlspecialchars($store['store_name'] ?? 'Loja sem nome'); ?>
                                            </a>
                                        </h3>
                                        <p class="store-owner">
                                            <i class="fas fa-user"></i>
                                            <?php echo htmlspecialchars(($store['first_name'] ?? '') . ' ' . ($store['last_name'] ?? '')); ?>
                                        </p>
                                    </div>
                                </div>
                                
                                <div class="store-body">
                                    <?php if (!empty($store['description'])): ?>
                                    <p class="store-description">
                                        <?php echo htmlspecialchars(substr($store['description'], 0, 100)); ?>
                                        <?php if (strlen($store['description']) > 100): ?>...<?php endif; ?>
                                    </p>
                                    <?php endif; ?>
                                    
                                    <div class="store-stats">
                                        <div class="stat-item">
                                            <i class="fas fa-star"></i>
                                            <div>
                                                <strong><?php echo number_format($store['avg_rating'] ?? 0, 1); ?></strong>
                                                <span>(<?php echo $store['reviews_count'] ?? 0; ?>)</span>
                                            </div>
                                        </div>
                                        <div class="stat-item">
                                            <i class="fas fa-shopping-bag"></i>
                                            <div>
                                                <strong><?php echo $store['products_count'] ?? 0; ?></strong>
                                                <span>Produtos</span>
                                            </div>
                                        </div>
                                        <div class="stat-item">
                                            <i class="fas fa-chart-line"></i>
                                            <div>
                                                <strong><?php echo $store['total_sales'] ?? 0; ?></strong>
                                                <span>Vendas</span>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="store-meta">
                                        <span class="store-category">
                                            <i class="fas fa-tag"></i>
                                            <?php echo htmlspecialchars(ucfirst($store['category'] ?? 'geral')); ?>
                                        </span>
                                        <?php if (!empty($store['country'])): ?>
                                        <span class="store-country">
                                            <i class="fas fa-globe"></i>
                                            <?php echo htmlspecialchars($store['country']); ?>
                                        </span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                
                                <div class="store-footer">
                                    <button class="btn-outline follow-store-btn" 
                                            data-store="<?php echo $store['id'] ?? ''; ?>">
                                        <i class="fas fa-plus"></i> Seguir
                                    </button>
                                    <a href="store.php?slug=<?php echo urlencode($store['store_slug'] ?? ''); ?>" 
                                       class="btn-primary">
                                        Visitar Loja
                                    </a>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </main>
                </div>
                
                <!-- Paginação -->
                <?php if ($total_pages > 1): ?>
                <div class="pagination">
                    <?php if ($page > 1): ?>
                    <a href="?category=<?php echo urlencode($category); ?>&sort=<?php echo urlencode($sort); ?>&search=<?php echo urlencode($search); ?>&page=<?php echo $page - 1; ?>" 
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
                        <a href="?category=<?php echo urlencode($category); ?>&sort=<?php echo urlencode($sort); ?>&search=<?php echo urlencode($search); ?>&page=<?php echo $i; ?>" 
                           class="<?php echo $i === $page ? 'active' : ''; ?>">
                            <?php echo $i; ?>
                        </a>
                        <?php endfor; ?>
                    </div>
                    
                    <?php if ($page < $total_pages): ?>
                    <a href="?category=<?php echo urlencode($category); ?>&sort=<?php echo urlencode($sort); ?>&search=<?php echo urlencode($search); ?>&page=<?php echo $page + 1; ?>" 
                       class="page-next">
                        Próxima <i class="fas fa-chevron-right"></i>
                    </a>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </section>
            
            <!-- Benefícios para Vendedores -->
            <section class="seller-benefits">
                <div class="benefits-header">
                    <h2>Venda no FashionHub</h2>
                    <p>Comece a vender hoje e alcance milhares de clientes</p>
                </div>
                
                <div class="benefits-grid">
                    <div class="benefit-card">
                        <div class="benefit-icon">
                            <i class="fas fa-users"></i>
                        </div>
                        <h3>Milhares de Clientes</h3>
                        <p>Acesse nossa base de clientes ativos em toda a região</p>
                    </div>
                    <div class="benefit-card">
                        <div class="benefit-icon">
                            <i class="fas fa-tools"></i>
                        </div>
                        <h3>Ferramentas Completas</h3>
                        <p>Dashboard intuitivo para gerenciar produtos, pedidos e análises</p>
                    </div>
                    <div class="benefit-card">
                        <div class="benefit-icon">
                            <i class="fas fa-shield-alt"></i>
                        </div>
                        <h3>Pagamento Seguro</h3>
                        <p>Sistema de pagamento seguro com múltiplas opções</p>
                    </div>
                    <div class="benefit-card">
                        <div class="benefit-icon">
                            <i class="fas fa-headset"></i>
                        </div>
                        <h3>Suporte Dedicado</h3>
                        <p>Equipe de suporte especializada para vendedores</p>
                    </div>
                </div>
                
                <div class="benefits-cta">
                    <a href="vendor/register.php" class="btn-primary">
                        <i class="fas fa-store"></i> Abrir Sua Loja
                    </a>
                    <a href="vendor/faq.php" class="btn-outline">
                        Saiba Mais
                    </a>
                </div>
            </section>
        </div>
    </div>
    
    <?php include 'includes/footer.php'; ?>
    
    <script src="scripts/stores.js"></script>
    <script>
        function updateSort(sortValue) {
            const url = new URL(window.location.href);
            url.searchParams.set('sort', sortValue);
            window.location.href = url.toString();
        }
        
        $(document).ready(function() {
            // Inicializar funcionalidades das lojas
            initStoreFollow();
        });
    </script>
</body>
</html>