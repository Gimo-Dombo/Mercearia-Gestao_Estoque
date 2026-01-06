<?php
// cart.php
session_start();
require_once 'api/config/database.php';

$database = new Database();
$db = $database->getConnection();

$user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;
$cart_items = [];
$subtotal = 0;
$shipping = 0;
$total = 0;

// Se usuário está logado, buscar carrinho do banco
if ($user_id) {
    $sql = "SELECT 
                ci.*,
                p.name,
                p.price,
                p.discount_price,
                p.quantity as stock,
                pi.image_url,
                s.store_name,
                s.store_slug
            FROM cart_items ci
            JOIN products p ON ci.product_id = p.id
            LEFT JOIN product_images pi ON p.id = pi.product_id AND pi.is_primary = 1
            JOIN seller_stores s ON p.seller_id = s.user_id
            WHERE ci.user_id = ?
            ORDER BY ci.created_at DESC";
    
    $stmt = $db->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $cart_items = $result->fetch_all(MYSQLI_ASSOC);
    
    // Calcular totais
    foreach ($cart_items as $item) {
        $price = $item['discount_price'] ? $item['discount_price'] : $item['price'];
        $item_total = $price * $item['quantity'];
        $subtotal += $item_total;
    }
    
} else {
    // Carrinho da sessão para usuários não logados
    $cart_items = isset($_SESSION['cart']) ? $_SESSION['cart'] : [];
    
    foreach ($cart_items as $item) {
        // Buscar informações do produto
        $sql = "SELECT 
                    p.*,
                    pi.image_url,
                    s.store_name
                FROM products p
                LEFT JOIN product_images pi ON p.id = pi.product_id AND pi.is_primary = 1
                JOIN seller_stores s ON p.seller_id = s.user_id
                WHERE p.id = ?";
        
        $stmt = $db->prepare($sql);
        $stmt->bind_param("i", $item['product_id']);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($product = $result->fetch_assoc()) {
            $price = $product['discount_price'] ? $product['discount_price'] : $product['price'];
            $item_total = $price * $item['quantity'];
            $subtotal += $item_total;
            
            $cart_items[$item['product_id']] = array_merge($product, $item);
        }
    }
}

// Calcular frete
$shipping = $subtotal > 50000 ? 0 : 1500; // Frete grátis acima de 50,000 Kz
$total = $subtotal + $shipping;

// Obter endereços do usuário se logado
$addresses = [];
if ($user_id) {
    $address_sql = "SELECT * FROM user_addresses WHERE user_id = ? ORDER BY is_default DESC";
    $address_stmt = $db->prepare($address_sql);
    $address_stmt->bind_param("i", $user_id);
    $address_stmt->execute();
    $address_result = $address_stmt->get_result();
    $addresses = $address_result->fetch_all(MYSQLI_ASSOC);
}

// Obter métodos de pagamento
$payment_methods = [
    ['id' => 'mpesa', 'name' => 'M-Pesa', 'icon' => 'fas fa-mobile-alt'],
    ['id' => 'emola', 'name' => 'e-Mola', 'icon' => 'fas fa-wallet'],
    ['id' => 'bank_transfer', 'name' => 'Transferência Bancária', 'icon' => 'fas fa-university'],
    ['id' => 'card', 'name' => 'Cartão de Crédito/Débito', 'icon' => 'fas fa-credit-card'],
    ['id' => 'cash', 'name' => 'Pagamento na Entrega', 'icon' => 'fas fa-money-bill-wave']
];

// Cupons ativos
$active_coupons = [];
$coupon_sql = "SELECT * FROM coupons WHERE status = 'active' AND (expires_at IS NULL OR expires_at > NOW())";
$coupon_result = $db->query($coupon_sql);
while ($row = $coupon_result->fetch_assoc()) {
    $active_coupons[] = $row;
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Carrinho de Compras - FashionHub</title>
    <?php include 'includes/head.php'; ?>
    <link rel="stylesheet" href="styles/cart.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="cart-page">
        <div class="container">
            <div class="page-header">
                <div class="breadcrumb">
                    <a href="index.html">Início</a>
                    <span>/</span>
                    <span>Carrinho</span>
                </div>
                <h1>Meu Carrinho</h1>
            </div>
            
            <?php if (empty($cart_items)): ?>
            <div class="empty-cart">
                <div class="empty-cart-icon">
                    <i class="fas fa-shopping-cart"></i>
                </div>
                <h2>Seu carrinho está vazio</h2>
                <p>Adicione produtos para continuar comprando</p>
                <a href="products.php" class="btn-primary">Continuar Comprando</a>
            </div>
            <?php else: ?>
            <div class="cart-container">
                <div class="cart-items-section">
                    <div class="cart-items-header">
                        <h3>Produtos (<?php echo count($cart_items); ?>)</h3>
                        <button class="clear-cart" id="clearCartBtn">Limpar Carrinho</button>
                    </div>
                    
                    <div class="cart-items" id="cartItems">
                        <?php foreach ($cart_items as $item): ?>
                        <div class="cart-item" data-id="<?php echo $item['product_id']; ?>">
                            <div class="item-image">
                                <img src="<?php echo htmlspecialchars($item['image_url'] ?? 'https://via.placeholder.com/100'); ?>" 
                                     alt="<?php echo htmlspecialchars($item['name']); ?>">
                            </div>
                            <div class="item-details">
                                <div class="item-header">
                                    <h4 class="item-title">
                                        <a href="product-details.php?id=<?php echo $item['product_id']; ?>">
                                            <?php echo htmlspecialchars($item['name']); ?>
                                        </a>
                                    </h4>
                                    <button class="remove-item" data-id="<?php echo $item['product_id']; ?>">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                                
                                <div class="item-seller">
                                    <span>Vendedor:</span>
                                    <a href="store.php?slug=<?php echo $item['store_slug']; ?>" 
                                       class="seller-name">
                                        <?php echo htmlspecialchars($item['store_name']); ?>
                                    </a>
                                </div>
                                
                                <div class="item-options">
                                    <?php if (!empty($item['size'])): ?>
                                    <div class="item-option">
                                        <span>Tamanho:</span>
                                        <select class="item-size" data-id="<?php echo $item['product_id']; ?>">
                                            <option value="<?php echo $item['size']; ?>" selected>
                                                <?php echo $item['size']; ?>
                                            </option>
                                        </select>
                                    </div>
                                    <?php endif; ?>
                                    
                                    <?php if (!empty($item['color'])): ?>
                                    <div class="item-option">
                                        <span>Cor:</span>
                                        <div class="color-selector">
                                            <span class="color-display" 
                                                  style="background-color: <?php echo $item['color']; ?>;"></span>
                                            <span class="color-name"><?php echo $item['color']; ?></span>
                                        </div>
                                    </div>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="item-footer">
                                    <div class="quantity-selector">
                                        <button class="quantity-btn minus" 
                                                data-id="<?php echo $item['product_id']; ?>">
                                            <i class="fas fa-minus"></i>
                                        </button>
                                        <input type="number" 
                                               class="quantity-input" 
                                               value="<?php echo $item['quantity']; ?>" 
                                               min="1" 
                                               max="<?php echo $item['stock']; ?>"
                                               data-id="<?php echo $item['product_id']; ?>">
                                        <button class="quantity-btn plus" 
                                                data-id="<?php echo $item['product_id']; ?>">
                                            <i class="fas fa-plus"></i>
                                        </button>
                                    </div>
                                    
                                    <div class="item-price">
                                        <?php 
                                        $price = $item['discount_price'] ? $item['discount_price'] : $item['price'];
                                        $item_total = $price * $item['quantity'];
                                        ?>
                                        <span class="item-total">
                                            <?php echo number_format($item_total, 2, ',', '.'); ?> Kz
                                        </span>
                                        <span class="item-unit-price">
                                            <?php echo number_format($price, 2, ',', '.'); ?> Kz cada
                                        </span>
                                        <?php if ($item['discount_price']): ?>
                                        <span class="item-original-price">
                                            <?php echo number_format($item['price'], 2, ',', '.'); ?> Kz
                                        </span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <div class="cart-suggestions">
                        <h4>Você também pode gostar</h4>
                        <div class="suggestions-grid" id="suggestionsGrid">
                            <!-- Sugestões serão carregadas via JS -->
                        </div>
                    </div>
                </div>
                
                <div class="cart-summary-section">
                    <div class="summary-card">
                        <h3>Resumo do Pedido</h3>
                        
                        <div class="summary-details">
                            <div class="summary-row">
                                <span>Subtotal</span>
                                <span id="subtotal"><?php echo number_format($subtotal, 2, ',', '.'); ?> Kz</span>
                            </div>
                            
                            <div class="summary-row">
                                <span>Frete</span>
                                <span id="shipping"><?php echo number_format($shipping, 2, ',', '.'); ?> Kz</span>
                            </div>
                            
                            <div class="coupon-section">
                                <div class="coupon-input">
                                    <input type="text" id="couponCode" placeholder="Código do cupom">
                                    <button id="applyCouponBtn" class="btn-outline">Aplicar</button>
                                </div>
                                <div id="couponMessage" class="coupon-message"></div>
                                
                                <?php if (!empty($active_coupons)): ?>
                                <div class="available-coupons">
                                    <h5>Cupons disponíveis:</h5>
                                    <?php foreach ($active_coupons as $coupon): ?>
                                    <div class="coupon-item">
                                        <strong><?php echo $coupon['code']; ?></strong>
                                        <span><?php echo $coupon['description']; ?></span>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="summary-row discount-row" style="display: none;">
                                <span>Desconto</span>
                                <span id="discountAmount">0,00 Kz</span>
                            </div>
                            
                            <div class="summary-divider"></div>
                            
                            <div class="summary-row total-row">
                                <span>Total</span>
                                <span id="totalAmount"><?php echo number_format($total, 2, ',', '.'); ?> Kz</span>
                            </div>
                        </div>
                        
                        <button class="btn-primary btn-block" id="checkoutBtn">
                            <i class="fas fa-lock"></i> Finalizar Compra
                        </button>
                        
                        <div class="secure-payment">
                            <i class="fas fa-shield-alt"></i>
                            <span>Pagamento 100% seguro</span>
                        </div>
                        
                        <div class="payment-methods-preview">
                            <h4>Métodos de pagamento:</h4>
                            <div class="payment-icons">
                                <?php foreach ($payment_methods as $method): ?>
                                <div class="payment-icon" title="<?php echo $method['name']; ?>">
                                    <i class="<?php echo $method['icon']; ?>"></i>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                    
                    <div class="shipping-info">
                        <h4>Informações de Entrega</h4>
                        <?php if (!empty($addresses)): ?>
                            <?php foreach ($addresses as $address): ?>
                            <div class="address-card <?php echo $address['is_default'] ? 'default' : ''; ?>">
                                <div class="address-header">
                                    <h5><?php echo htmlspecialchars($address['title']); ?></h5>
                                    <?php if ($address['is_default']): ?>
                                    <span class="default-badge">Principal</span>
                                    <?php endif; ?>
                                </div>
                                <p><?php echo htmlspecialchars($address['street']); ?></p>
                                <p><?php echo htmlspecialchars($address['city'] . ', ' . $address['province']); ?></p>
                                <p><?php echo htmlspecialchars($address['postal_code']); ?></p>
                                <p>Tel: <?php echo htmlspecialchars($address['phone']); ?></p>
                                <button class="btn-small btn-outline select-address" 
                                        data-id="<?php echo $address['id']; ?>">
                                    Usar este endereço
                                </button>
                            </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p>Nenhum endereço cadastrado</p>
                        <?php endif; ?>
                        
                        <button class="btn-outline btn-block" id="addAddressBtn">
                            <i class="fas fa-plus"></i> Adicionar Novo Endereço
                        </button>
                    </div>
                    
                    <div class="return-policy">
                        <h4><i class="fas fa-undo"></i> Política de Devolução</h4>
                        <p>• 30 dias para devolução</p>
                        <p>• Produtos devem estar em perfeito estado</p>
                        <p>• Reembolso em até 7 dias úteis</p>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Modal de Adicionar Endereço -->
    <div id="addressModal" class="modal">
        <div class="modal-content">
            <span class="close-modal">&times;</span>
            <h3>Adicionar Novo Endereço</h3>
            <form id="addressForm">
                <div class="form-group">
                    <input type="text" id="addressTitle" placeholder="Título (ex: Casa, Trabalho)" required>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <input type="text" id="firstName" placeholder="Primeiro Nome" required>
                    </div>
                    <div class="form-group">
                        <input type="text" id="lastName" placeholder="Sobrenome" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <input type="text" id="street" placeholder="Rua, Número, Bairro" required>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <input type="text" id="city" placeholder="Cidade" required>
                    </div>
                    <div class="form-group">
                        <input type="text" id="province" placeholder="Província" required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <input type="text" id="postalCode" placeholder="Código Postal">
                    </div>
                    <div class="form-group">
                        <input type="tel" id="phone" placeholder="Telefone" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <textarea id="additionalInfo" placeholder="Informações adicionais (opcional)" rows="3"></textarea>
                </div>
                
                <div class="form-group">
                    <label class="checkbox">
                        <input type="checkbox" id="setAsDefault">
                        <span>Definir como endereço principal</span>
                    </label>
                </div>
                
                <button type="submit" class="btn-primary btn-block">Salvar Endereço</button>
            </form>
        </div>
    </div>
    
    <?php include 'includes/footer.php'; ?>
    
    <script src="scripts/cart.js"></script>
    <script>
        $(document).ready(function() {
            // Inicializar funcionalidades do carrinho
            initCartActions();
            loadSuggestions();
            
            <?php if (!empty($cart_items)): ?>
            // Atualizar totais em tempo real
            updateCartTotals();
            <?php endif; ?>
        });
    </script>
</body>
</html>