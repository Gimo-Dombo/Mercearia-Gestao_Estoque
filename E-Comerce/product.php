<?php
// product.php
require_once 'api/config/database.php';

$database = new Database();
$db = $database->getConnection();

$product_id = $_GET['id'] ?? 0;
$product_slug = $_GET['slug'] ?? '';

if (empty($product_id) && empty($product_slug)) {
    header("Location: index.html");
    exit();
}

// Buscar produto
if ($product_id) {
    $sql = "SELECT p.*, 
                   c.name as category_name,
                   c.slug as category_slug,
                   u.store_name,
                   u.store_slug,
                   u.avatar_url as seller_avatar,
                   u.rating as seller_rating,
                   u.total_ratings as seller_total_ratings
            FROM products p 
            LEFT JOIN categories c ON p.category_id = c.id 
            LEFT JOIN users u ON p.seller_id = u.id 
            WHERE p.id = ? AND p.status = 'active'";
    $stmt = $db->prepare($sql);
    $stmt->bind_param("i", $product_id);
} else {
    $sql = "SELECT p.*, 
                   c.name as category_name,
                   c.slug as category_slug,
                   u.store_name,
                   u.store_slug,
                   u.avatar_url as seller_avatar,
                   u.rating as seller_rating,
                   u.total_ratings as seller_total_ratings
            FROM products p 
            LEFT JOIN categories c ON p.category_id = c.id 
            LEFT JOIN users u ON p.seller_id = u.id 
            WHERE p.slug = ? AND p.status = 'active'";
    $stmt = $db->prepare($sql);
    $stmt->bind_param("s", $product_slug);
}

$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header("Location: 404.html");
    exit();
}

$product = $result->fetch_assoc();

// Incrementar contador de visualizações
$db->query("UPDATE products SET view_count = view_count + 1 WHERE id = {$product['id']}");

// Buscar imagens do produto
$images_sql = "SELECT * FROM product_images WHERE product_id = ? ORDER BY is_primary DESC, display_order";
$images_stmt = $db->prepare($images_sql);
$images_stmt->bind_param("i", $product['id']);
$images_stmt->execute();
$images_result = $images_stmt->get_result();

// Buscar atributos
$attrs_sql = "SELECT * FROM product_attributes WHERE product_id = ? ORDER BY display_order";
$attrs_stmt = $db->prepare($attrs_sql);
$attrs_stmt->bind_param("i", $product['id']);
$attrs_stmt->execute();
$attrs_result = $attrs_stmt->get_result();

// Buscar variações
$vars_sql = "SELECT * FROM product_variations WHERE product_id = ? ORDER BY is_default DESC";
$vars_stmt = $db->prepare($vars_sql);
$vars_stmt->bind_param("i", $product['id']);
$vars_stmt->execute();
$vars_result = $vars_stmt->get_result();

// Buscar produtos relacionados
$related_sql = "SELECT p.*, pi.image_url as primary_image 
               FROM products p 
               LEFT JOIN product_images pi ON p.id = pi.product_id AND pi.is_primary = 1
               WHERE p.category_id = ? AND p.id != ? AND p.status = 'active' 
               ORDER BY RAND() LIMIT 4";
$related_stmt = $db->prepare($related_sql);
$related_stmt->bind_param("ii", $product['category_id'], $product['id']);
$related_stmt->execute();
$related_result = $related_stmt->get_result();

// Buscar avaliações
$reviews_sql = "SELECT r.*, u.name, u.avatar_url 
               FROM reviews r 
               LEFT JOIN users u ON r.user_id = u.id 
               WHERE r.product_id = ? AND r.status = 'approved' 
               ORDER BY r.created_at DESC 
               LIMIT 10";
$reviews_stmt = $db->prepare($reviews_sql);
$reviews_stmt->bind_param("i", $product['id']);
$reviews_stmt->execute();
$reviews_result = $reviews_stmt->get_result();

// Definir meta tags para SEO
$meta_title = $product['seo_title'] ?: $product['name'];
$meta_description = $product['seo_description'] ?: $product['short_description'];
$meta_keywords = $product['seo_keywords'] ?: '';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($meta_title); ?> - FashionHub</title>
    <meta name="description" content="<?php echo htmlspecialchars($meta_description); ?>">
    <meta name="keywords" content="<?php echo htmlspecialchars($meta_keywords); ?>">
    <meta property="og:title" content="<?php echo htmlspecialchars($product['name']); ?>">
    <meta property="og:description" content="<?php echo htmlspecialchars($product['short_description']); ?>">
    <meta property="og:image" content="<?php echo htmlspecialchars($images_result->fetch_assoc()['image_url'] ?? ''); ?>">
    <meta property="og:type" content="product">
    <link rel="stylesheet" href="styles/main.css">
    <link rel="stylesheet" href="styles/product.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@9/swiper-bundle.min.css" />
</head>
<body>
    <!-- Header -->
    <?php include 'includes/header.php'; ?>
    
    <!-- Breadcrumb -->
    <nav class="breadcrumb">
        <div class="container">
            <a href="index.html">Início</a>
            <i class="fas fa-chevron-right"></i>
            <a href="category/<?php echo $product['category_slug']; ?>"><?php echo htmlspecialchars($product['category_name']); ?></a>
            <i class="fas fa-chevron-right"></i>
            <span><?php echo htmlspecialchars($product['name']); ?></span>
        </div>
    </nav>
    
    <!-- Product Details -->
    <main class="product-details">
        <div class="container">
            <div class="product-container">
                <!-- Product Gallery -->
                <div class="product-gallery">
                    <div class="gallery-main">
                        <div class="swiper main-swiper">
                            <div class="swiper-wrapper">
                                <?php 
                                $images_result->data_seek(0); // Reset pointer
                                while ($image = $images_result->fetch_assoc()): 
                                ?>
                                <div class="swiper-slide">
                                    <img src="<?php echo htmlspecialchars($image['image_url']); ?>" 
                                         alt="<?php echo htmlspecialchars($image['alt_text'] ?: $product['name']); ?>"
                                         class="product-main-image"
                                         data-zoom="<?php echo htmlspecialchars($image['image_url']); ?>">
                                </div>
                                <?php endwhile; ?>
                            </div>
                            <div class="swiper-button-next"></div>
                            <div class="swiper-button-prev"></div>
                        </div>
                    </div>
                    
                    <div class="gallery-thumbs">
                        <div class="swiper thumbs-swiper">
                            <div class="swiper-wrapper">
                                <?php 
                                $images_result->data_seek(0); // Reset pointer
                                while ($image = $images_result->fetch_assoc()): 
                                ?>
                                <div class="swiper-slide">
                                    <img src="<?php echo htmlspecialchars($image['thumbnail_url'] ?: $image['image_url']); ?>" 
                                         alt="<?php echo htmlspecialchars($image['alt_text'] ?: $product['name']); ?>">
                                </div>
                                <?php endwhile; ?>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Product Info -->
                <div class="product-info">
                    <div class="product-header">
                        <h1 class="product-title"><?php echo htmlspecialchars($product['name']); ?></h1>
                        
                        <div class="product-meta">
                            <div class="product-rating">
                                <div class="stars">
                                    <?php
                                    $rating = $product['rating'];
                                    $full_stars = floor($rating);
                                    $half_star = $rating - $full_stars >= 0.5;
                                    
                                    for ($i = 1; $i <= 5; $i++):
                                        if ($i <= $full_stars):
                                            echo '<i class="fas fa-star"></i>';
                                        elseif ($i == $full_stars + 1 && $half_star):
                                            echo '<i class="fas fa-star-half-alt"></i>';
                                        else:
                                            echo '<i class="far fa-star"></i>';
                                        endif;
                                    endfor;
                                    ?>
                                </div>
                                <span class="rating-value"><?php echo number_format($rating, 1); ?></span>
                                <span class="rating-count">(<?php echo $product['total_ratings']; ?> avaliações)</span>
                            </div>
                            
                            <div class="product-sku">
                                SKU: <span><?php echo $product['sku'] ?: 'N/A'; ?></span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="product-price">
                        <span class="current-price"><?php echo number_format($product['price'], 2, ',', '.'); ?> Kz</span>
                        <?php if ($product['compare_price']): ?>
                            <span class="compare-price"><?php echo number_format($product['compare_price'], 2, ',', '.'); ?> Kz</span>
                            <span class="discount-badge">
                                <?php 
                                $discount = (($product['compare_price'] - $product['price']) / $product['compare_price']) * 100;
                                echo '-' . round($discount) . '%';
                                ?>
                            </span>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Seller Info -->
                    <div class="seller-info">
                        <div class="seller-avatar">
                            <img src="<?php echo htmlspecialchars($product['seller_avatar']); ?>" 
                                 alt="<?php echo htmlspecialchars($product['store_name']); ?>">
                        </div>
                        <div class="seller-details">
                            <h3>Vendido por</h3>
                            <a href="store/<?php echo $product['store_slug']; ?>" class="store-name">
                                <?php echo htmlspecialchars($product['store_name']); ?>
                            </a>
                            <div class="seller-rating">
                                <div class="stars">
                                    <?php
                                    $seller_rating = $product['seller_rating'];
                                    $seller_full_stars = floor($seller_rating);
                                    
                                    for ($i = 1; $i <= 5; $i++):
                                        if ($i <= $seller_full_stars):
                                            echo '<i class="fas fa-star"></i>';
                                        else:
                                            echo '<i class="far fa-star"></i>';
                                        endif;
                                    endfor;
                                    ?>
                                </div>
                                <span>(<?php echo $product['seller_total_ratings']; ?>)</span>
                            </div>
                        </div>
                        <button class="btn-outline follow-store">
                            <i class="fas fa-store"></i> Seguir Loja
                        </button>
                    </div>
                    
                    <!-- Product Description -->
                    <div class="product-description">
                        <p><?php echo nl2br(htmlspecialchars($product['short_description'])); ?></p>
                    </div>
                    
                    <!-- Product Attributes -->
                    <?php if ($attrs_result->num_rows > 0): ?>
                    <div class="product-attributes">
                        <h3>Características</h3>
                        <div class="attributes-grid">
                            <?php while ($attr = $attrs_result->fetch_assoc()): ?>
                            <div class="attribute">
                                <strong><?php echo htmlspecialchars($attr['attribute_name']); ?>:</strong>
                                <span><?php echo htmlspecialchars($attr['attribute_value']); ?></span>
                            </div>
                            <?php endwhile; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Product Variations -->
                    <?php if ($vars_result->num_rows > 0): ?>
                    <div class="product-variations">
                        <h3>Opções Disponíveis</h3>
                        <div class="variations-list">
                            <?php while ($variation = $vars_result->fetch_assoc()): ?>
                            <div class="variation-option" data-variation-id="<?php echo $variation['id']; ?>">
                                <input type="radio" 
                                       name="variation" 
                                       id="variation-<?php echo $variation['id']; ?>" 
                                       value="<?php echo $variation['id']; ?>"
                                       <?php echo $variation['is_default'] ? 'checked' : ''; ?>>
                                <label for="variation-<?php echo $variation['id']; ?>">
                                    <span class="variation-name"><?php echo htmlspecialchars($variation['combination']); ?></span>
                                    <?php if ($variation['price']): ?>
                                        <span class="variation-price">+ <?php echo number_format($variation['price'], 2, ',', '.'); ?> Kz</span>
                                    <?php endif; ?>
                                    <?php if ($variation['quantity'] <= 0): ?>
                                        <span class="variation-stock out-of-stock">Esgotado</span>
                                    <?php elseif ($variation['quantity'] <= 10): ?>
                                        <span class="variation-stock low-stock">Poucas unidades</span>
                                    <?php endif; ?>
                                </label>
                            </div>
                            <?php endwhile; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Add to Cart -->
                    <div class="add-to-cart-section">
                        <div class="quantity-selector">
                            <button class="quantity-btn minus"><i class="fas fa-minus"></i></button>
                            <input type="number" id="productQuantity" value="1" min="1" max="<?php echo $product['quantity']; ?>">
                            <button class="quantity-btn plus"><i class="fas fa-plus"></i></button>
                            <div class="stock-info">
                                <?php if ($product['quantity'] <= 0): ?>
                                    <span class="out-of-stock">Esgotado</span>
                                <?php elseif ($product['quantity'] <= 10): ?>
                                    <span class="low-stock">Apenas <?php echo $product['quantity']; ?> disponíveis</span>
                                <?php else: ?>
                                    <span class="in-stock">Em estoque</span>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="cart-actions">
                            <button class="btn-primary btn-large add-to-cart-btn" 
                                    data-product-id="<?php echo $product['id']; ?>"
                                    <?php echo $product['quantity'] <= 0 ? 'disabled' : ''; ?>>
                                <i class="fas fa-shopping-cart"></i>
                                Adicionar ao Carrinho
                            </button>
                            
                            <button class="btn-outline btn-large add-to-wishlist" 
                                    data-product-id="<?php echo $product['id']; ?>">
                                <i class="fas fa-heart"></i>
                            </button>
                            
                            <button class="btn-outline btn-large share-product">
                                <i class="fas fa-share-alt"></i>
                            </button>
                        </div>
                        
                        <div class="buy-now-btn">
                            <button class="btn-secondary btn-large" 
                                    data-product-id="<?php echo $product['id']; ?>"
                                    <?php echo $product['quantity'] <= 0 ? 'disabled' : ''; ?>>
                                Comprar Agora
                            </button>
                        </div>
                    </div>
                    
                    <!-- Product Stats -->
                    <div class="product-stats">
                        <div class="stat">
                            <i class="fas fa-eye"></i>
                            <span><?php echo number_format($product['view_count']); ?> visualizações</span>
                        </div>
                        <div class="stat">
                            <i class="fas fa-shopping-bag"></i>
                            <span><?php echo number_format($product['total_sales']); ?> vendidos</span>
                        </div>
                        <div class="stat">
                            <i class="fas fa-box"></i>
                            <span><?php echo $product['quantity']; ?> em estoque</span>
                        </div>
                    </div>
                    
                    <!-- Shipping Info -->
                    <div class="shipping-info">
                        <h3><i class="fas fa-shipping-fast"></i> Entrega</h3>
                        <div class="shipping-options">
                            <div class="shipping-option">
                                <i class="fas fa-truck"></i>
                                <div>
                                    <strong>Entrega Padrão</strong>
                                    <p>5-7 dias úteis • 1.500 Kz</p>
                                </div>
                            </div>
                            <div class="shipping-option">
                                <i class="fas fa-bolt"></i>
                                <div>
                                    <strong>Entrega Expressa</strong>
                                    <p>2-3 dias úteis • 2.500 Kz</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Product Tabs -->
            <div class="product-tabs">
                <div class="tab-headers">
                    <button class="tab-header active" data-tab="description">Descrição</button>
                    <button class="tab-header" data-tab="specifications">Especificações</button>
                    <button class="tab-header" data-tab="reviews">Avaliações (<?php echo $product['total_ratings']; ?>)</button>
                    <button class="tab-header" data-tab="shipping">Entrega & Devoluções</button>
                    <button class="tab-header" data-tab="questions">Perguntas</button>
                </div>
                
                <div class="tab-contents">
                    <!-- Description Tab -->
                    <div class="tab-content active" id="descriptionTab">
                        <div class="product-full-description">
                            <?php echo nl2br(htmlspecialchars($product['description'])); ?>
                        </div>
                    </div>
                    
                    <!-- Specifications Tab -->
                    <div class="tab-content" id="specificationsTab">
                        <div class="specifications-grid">
                            <?php
                            $attrs_result->data_seek(0); // Reset pointer
                            while ($attr = $attrs_result->fetch_assoc()):
                            ?>
                            <div class="spec-row">
                                <div class="spec-label"><?php echo htmlspecialchars($attr['attribute_name']); ?></div>
                                <div class="spec-value"><?php echo htmlspecialchars($attr['attribute_value']); ?></div>
                            </div>
                            <?php endwhile; ?>
                            
                            <?php if (!empty($product['brand'])): ?>
                            <div class="spec-row">
                                <div class="spec-label">Marca</div>
                                <div class="spec-value"><?php echo htmlspecialchars($product['brand']); ?></div>
                            </div>
                            <?php endif; ?>
                            
                            <div class="spec-row">
                                <div class="spec-label">Condição</div>
                                <div class="spec-value">
                                    <?php 
                                    $conditions = [
                                        'new' => 'Novo',
                                        'used' => 'Usado',
                                        'refurbished' => 'Recondicionado'
                                    ];
                                    echo $conditions[$product['condition']] ?? $product['condition'];
                                    ?>
                                </div>
                            </div>
                            
                            <div class="spec-row">
                                <div class="spec-label">SKU</div>
                                <div class="spec-value"><?php echo $product['sku'] ?: 'N/A'; ?></div>
                            </div>
                            
                            <div class="spec-row">
                                <div class="spec-label">Categoria</div>
                                <div class="spec-value"><?php echo htmlspecialchars($product['category_name']); ?></div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Reviews Tab -->
                    <div class="tab-content" id="reviewsTab">
                        <div class="reviews-summary">
                            <div class="overall-rating">
                                <h3>Avaliações dos Clientes</h3>
                                <div class="rating-average">
                                    <span class="average-number"><?php echo number_format($product['rating'], 1); ?></span>
                                    <div class="average-stars">
                                        <?php for ($i = 1; $i <= 5; $i++): ?>
                                            <?php if ($i <= floor($product['rating'])): ?>
                                                <i class="fas fa-star"></i>
                                            <?php elseif ($i == ceil($product['rating']) && fmod($product['rating'], 1) >= 0.5): ?>
                                                <i class="fas fa-star-half-alt"></i>
                                            <?php else: ?>
                                                <i class="far fa-star"></i>
                                            <?php endif; ?>
                                        <?php endfor; ?>
                                    </div>
                                    <p><?php echo $product['total_ratings']; ?> avaliações</p>
                                </div>
                            </div>
                            
                            <div class="rating-distribution">
                                <?php
                                // Calcular distribuição de avaliações
                                $ratings = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
                                
                                $dist_sql = "SELECT rating, COUNT(*) as count FROM reviews 
                                            WHERE product_id = ? AND status = 'approved' 
                                            GROUP BY rating";
                                $dist_stmt = $db->prepare($dist_sql);
                                $dist_stmt->bind_param("i", $product['id']);
                                $dist_stmt->execute();
                                $dist_result = $dist_stmt->get_result();
                                
                                $total_reviews = 0;
                                while ($row = $dist_result->fetch_assoc()) {
                                    $ratings[$row['rating']] = $row['count'];
                                    $total_reviews += $row['count'];
                                }
                                
                                for ($i = 5; $i >= 1; $i--):
                                    $percentage = $total_reviews > 0 ? ($ratings[$i] / $total_reviews) * 100 : 0;
                                ?>
                                <div class="rating-bar">
                                    <span class="star-count"><?php echo $i; ?> <i class="fas fa-star"></i></span>
                                    <div class="bar-container">
                                        <div class="bar" style="width: <?php echo $percentage; ?>%"></div>
                                    </div>
                                    <span class="rating-count"><?php echo $ratings[$i]; ?></span>
                                </div>
                                <?php endfor; ?>
                            </div>
                        </div>
                        
                        <div class="reviews-list">
                            <?php if ($reviews_result->num_rows > 0): ?>
                                <?php while ($review = $reviews_result->fetch_assoc()): ?>
                                <div class="review-item">
                                    <div class="review-header">
                                        <div class="reviewer-info">
                                            <img src="<?php echo htmlspecialchars($review['avatar_url']); ?>" 
                                                 alt="<?php echo htmlspecialchars($review['name']); ?>">
                                            <div>
                                                <h4><?php echo htmlspecialchars($review['name']); ?></h4>
                                                <div class="review-stars">
                                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                                        <?php if ($i <= $review['rating']): ?>
                                                            <i class="fas fa-star"></i>
                                                        <?php else: ?>
                                                            <i class="far fa-star"></i>
                                                        <?php endif; ?>
                                                    <?php endfor; ?>
                                                </div>
                                            </div>
                                        </div>
                                        <span class="review-date">
                                            <?php echo date('d/m/Y', strtotime($review['created_at'])); ?>
                                        </span>
                                    </div>
                                    
                                    <?php if (!empty($review['title'])): ?>
                                    <h5 class="review-title"><?php echo htmlspecialchars($review['title']); ?></h5>
                                    <?php endif; ?>
                                    
                                    <p class="review-comment"><?php echo nl2br(htmlspecialchars($review['comment'])); ?></p>
                                    
                                    <?php if ($review['is_verified_purchase']): ?>
                                    <span class="verified-badge">
                                        <i class="fas fa-check-circle"></i> Compra verificada
                                    </span>
                                    <?php endif; ?>
                                    
                                    <div class="review-helpful">
                                        <button class="helpful-btn" data-review-id="<?php echo $review['id']; ?>">
                                            <i class="fas fa-thumbs-up"></i> Útil (<?php echo $review['helpful_count']; ?>)
                                        </button>
                                        <button class="not-helpful-btn" data-review-id="<?php echo $review['id']; ?>">
                                            <i class="fas fa-thumbs-down"></i> Não útil (<?php echo $review['not_helpful_count']; ?>)
                                        </button>
                                    </div>
                                </div>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <div class="no-reviews">
                                    <i class="fas fa-comment-alt"></i>
                                    <p>Este produto ainda não possui avaliações.</p>
                                    <p>Seja o primeiro a avaliar!</p>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <?php if (isset($_SESSION['user_id'])): ?>
                        <div class="add-review-section">
                            <h3>Deixe sua avaliação</h3>
                            <form id="reviewForm" class="review-form">
                                <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                
                                <div class="form-group">
                                    <label>Sua avaliação</label>
                                    <div class="rating-input">
                                        <?php for ($i = 5; $i >= 1; $i--): ?>
                                            <input type="radio" name="rating" id="star<?php echo $i; ?>" value="<?php echo $i; ?>">
                                            <label for="star<?php echo $i; ?>"><i class="fas fa-star"></i></label>
                                        <?php endfor; ?>
                                    </div>
                                </div>
                                
                                <div class="form-group">
                                    <label for="reviewTitle">Título da avaliação</label>
                                    <input type="text" id="reviewTitle" name="title" maxlength="200">
                                </div>
                                
                                <div class="form-group">
                                    <label for="reviewComment">Comentário</label>
                                    <textarea id="reviewComment" name="comment" rows="5" required></textarea>
                                </div>
                                
                                <button type="submit" class="btn-primary">Enviar Avaliação</button>
                            </form>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Shipping Tab -->
                    <div class="tab-content" id="shippingTab">
                        <div class="shipping-policies">
                            <div class="policy">
                                <h4><i class="fas fa-shipping-fast"></i> Política de Entrega</h4>
                                <ul>
                                    <li>Entregamos em todo o território nacional</li>
                                    <li>Prazo de entrega: 5-7 dias úteis (padrão) ou 2-3 dias úteis (expresso)</li>
                                    <li>Frete calculado no checkout</li>
                                    <li>Acompanhe seu pedido pelo código de rastreamento</li>
                                </ul>
                            </div>
                            
                            <div class="policy">
                                <h4><i class="fas fa-exchange-alt"></i> Política de Devolução</h4>
                                <ul>
                                    <li>Devolução gratuita em até 30 dias após o recebimento</li>
                                    <li>Produto deve estar nas mesmas condições de entrega</li>
                                    <li>Reembolso processado em até 7 dias úteis</li>
                                    <li>Troca disponível para produtos com defeito</li>
                                </ul>
                            </div>
                            
                            <div class="policy">
                                <h4><i class="fas fa-shield-alt"></i> Garantia</h4>
                                <ul>
                                    <li>Garantia de 3 meses para defeitos de fabricação</li>
                                    <li>Suporte ao cliente via email e telefone</li>
                                    <li>Compra 100% segura</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Questions Tab -->
                    <div class="tab-content" id="questionsTab">
                        <div class="questions-container">
                            <div class="ask-question">
                                <h3>Faça uma pergunta sobre este produto</h3>
                                <form id="questionForm" class="question-form">
                                    <div class="form-group">
                                        <textarea placeholder="Digite sua pergunta aqui..." rows="4" required></textarea>
                                    </div>
                                    <button type="submit" class="btn-primary">Enviar Pergunta</button>
                                </form>
                            </div>
                            
                            <div class="questions-list">
                                <h3>Perguntas frequentes</h3>
                                <div class="question-item">
                                    <div class="question">
                                        <h4>O produto tem garantia?</h4>
                                        <button class="toggle-answer"><i class="fas fa-chevron-down"></i></button>
                                    </div>
                                    <div class="answer">
                                        <p>Sim, todos os nossos produtos têm garantia de 3 meses para defeitos de fabricação.</p>
                                    </div>
                                </div>
                                
                                <div class="question-item">
                                    <div class="question">
                                        <h4>Qual o prazo de entrega?</h4>
                                        <button class="toggle-answer"><i class="fas fa-chevron-down"></i></button>
                                    </div>
                                    <div class="answer">
                                        <p>O prazo de entrega é de 5-7 dias úteis para entrega padrão e 2-3 dias úteis para entrega expressa.</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Related Products -->
            <?php if ($related_result->num_rows > 0): ?>
            <section class="related-products">
                <h2>Produtos Relacionados</h2>
                <div class="products-grid">
                    <?php while ($related = $related_result->fetch_assoc()): ?>
                    <div class="product-card">
                        <div class="product-image">
                            <a href="product.php?id=<?php echo $related['id']; ?>">
                                <img src="<?php echo htmlspecialchars($related['primary_image'] ?: 'https://via.placeholder.com/300'); ?>" 
                                     alt="<?php echo htmlspecialchars($related['name']); ?>">
                            </a>
                            <?php if ($related['compare_price']): ?>
                                <?php 
                                $discount = (($related['compare_price'] - $related['price']) / $related['compare_price']) * 100;
                                ?>
                                <span class="discount-badge">-<?php echo round($discount); ?>%</span>
                            <?php endif; ?>
                        </div>
                        <div class="product-info">
                            <h3>
                                <a href="product.php?id=<?php echo $related['id']; ?>">
                                    <?php echo htmlspecialchars($related['name']); ?>
                                </a>
                            </h3>
                            <div class="product-price">
                                <span class="current-price"><?php echo number_format($related['price'], 2, ',', '.'); ?> Kz</span>
                                <?php if ($related['compare_price']): ?>
                                    <span class="compare-price"><?php echo number_format($related['compare_price'], 2, ',', '.'); ?> Kz</span>
                                <?php endif; ?>
                            </div>
                            <button class="btn-primary btn-small add-to-cart" 
                                    data-product-id="<?php echo $related['id']; ?>">
                                <i class="fas fa-cart-plus"></i> Adicionar
                            </button>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
            </section>
            <?php endif; ?>
        </div>
    </main>
    
    <!-- Footer -->
    <?php include 'includes/footer.php'; ?>
    
    <!-- Scripts -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/swiper@9/swiper-bundle.min.js"></script>
    <script src="scripts/product.js"></script>
    <script src="scripts/cart-manager.js"></script>
    <script>
    $(document).ready(function() {
        // Inicializar Swiper
        const thumbsSwiper = new Swiper('.thumbs-swiper', {
            spaceBetween: 10,
            slidesPerView: 4,
            freeMode: true,
            watchSlidesProgress: true,
        });
        
        const mainSwiper = new Swiper('.main-swiper', {
            spaceBetween: 10,
            navigation: {
                nextEl: '.swiper-button-next',
                prevEl: '.swiper-button-prev',
            },
            thumbs: {
                swiper: thumbsSwiper,
            },
        });
        
        // Alternar abas
        $('.tab-header').click(function() {
            const tabId = $(this).data('tab');
            
            $('.tab-header').removeClass('active');
            $(this).addClass('active');
            
            $('.tab-content').removeClass('active');
            $(`#${tabId}Tab`).addClass('active');
        });
        
        // Controle de quantidade
        $('.quantity-btn.plus').click(function() {
            const input = $('#productQuantity');
            let value = parseInt(input.val());
            const max = parseInt(input.attr('max'));
            
            if (value < max) {
                input.val(value + 1);
            }
        });
        
        $('.quantity-btn.minus').click(function() {
            const input = $('#productQuantity');
            let value = parseInt(input.val());
            const min = parseInt(input.attr('min'));
            
            if (value > min) {
                input.val(value - 1);
            }
        });
        
        // Adicionar ao carrinho
        $('.add-to-cart-btn').click(function() {
            const productId = $(this).data('product-id');
            const quantity = parseInt($('#productQuantity').val());
            
            if (cartManager) {
                cartManager.addToCart(productId, quantity);
            }
        });
        
        // Comprar agora
        $('.buy-now-btn button').click(function() {
            const productId = $(this).data('product-id');
            const quantity = parseInt($('#productQuantity').val());
            
            if (cartManager) {
                cartManager.addToCart(productId, quantity)
                    .then(() => {
                        window.location.href = 'checkout.php';
                    });
            }
        });
        
        // Alternar respostas das perguntas
        $('.toggle-answer').click(function() {
            const answer = $(this).closest('.question-item').find('.answer');
            const icon = $(this).find('i');
            
            answer.slideToggle();
            icon.toggleClass('fa-chevron-down fa-chevron-up');
        });
        
        // Formulário de avaliação
        $('#reviewForm').submit(function(e) {
            e.preventDefault();
            
            const formData = $(this).serialize();
            
            $.ajax({
                url: 'api/reviews/create.php',
                method: 'POST',
                data: formData,
                success: function(response) {
                    alert('Avaliação enviada com sucesso!');
                    $('#reviewForm')[0].reset();
                    location.reload();
                },
                error: function(xhr) {
                    alert('Erro ao enviar avaliação: ' + xhr.responseText);
                }
            });
        });
        
        // Adicionar aos favoritos
        $('.add-to-wishlist').click(function() {
            const productId = $(this).data('product-id');
            
            $.ajax({
                url: 'api/wishlist/add.php',
                method: 'POST',
                data: { product_id: productId },
                success: function() {
                    alert('Produto adicionado aos favoritos!');
                },
                error: function() {
                    alert('Por favor, faça login para adicionar aos favoritos.');
                }
            });
        });
        
        // Compartilhar produto
        $('.share-product').click(function() {
            if (navigator.share) {
                navigator.share({
                    title: '<?php echo addslashes($product["name"]); ?>',
                    text: 'Confira este produto no FashionHub!',
                    url: window.location.href,
                });
            } else {
                // Fallback para copiar link
                navigator.clipboard.writeText(window.location.href);
                alert('Link copiado para a área de transferência!');
            }
        });
    });
    </script>
</body>
</html>