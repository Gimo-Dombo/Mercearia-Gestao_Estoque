<!-- checkout.php -->
<?php
session_start();
require_once 'api/config/database.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);

// Verificar autenticação
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php?redirect=checkout");
    exit();
}

$user_id = $_SESSION['user_id'];

// Obter endereços do usuário
$addresses_sql = "SELECT * FROM addresses WHERE user_id = ? ORDER BY is_default DESC";
$addresses_stmt = $db->prepare($addresses_sql);
$addresses_stmt->bind_param("i", $user_id);
$addresses_stmt->execute();
$addresses_result = $addresses_stmt->get_result();

// Obter métodos de pagamento disponíveis
$payment_methods = [
    'mpesa' => ['name' => 'M-Pesa', 'icon' => 'fas fa-mobile-alt', 'description' => 'Pagamento via móvel'],
    'emola' => ['name' => 'e-Mola', 'icon' => 'fas fa-wallet', 'description' => 'Carteira digital'],
    'ebanking' => ['name' => 'e-Banking', 'icon' => 'fas fa-university', 'description' => 'Transferência bancária'],
    'credit_card' => ['name' => 'Cartão de Crédito', 'icon' => 'fas fa-credit-card', 'description' => 'Mastercard, Visa'],
    'cash_on_delivery' => ['name' => 'Pagamento na Entrega', 'icon' => 'fas fa-money-bill-wave', 'description' => 'Pague quando receber']
];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - FashionHub</title>
    <link rel="stylesheet" href="styles/main.css">
    <link rel="stylesheet" href="styles/checkout.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>
<body>
    <!-- Header -->
    <?php include 'includes/header.php'; ?>
    
    <!-- Checkout Container -->
    <main class="checkout-container">
        <div class="container">
            <div class="checkout-header">
                <h1>Finalizar Compra</h1>
                <div class="checkout-steps">
                    <div class="step active">
                        <span class="step-number">1</span>
                        <span class="step-label">Endereço</span>
                    </div>
                    <div class="step">
                        <span class="step-number">2</span>
                        <span class="step-label">Pagamento</span>
                    </div>
                    <div class="step">
                        <span class="step-number">3</span>
                        <span class="step-label">Confirmação</span>
                    </div>
                </div>
            </div>
            
            <div class="checkout-content">
                <!-- Resumo do Pedido -->
                <aside class="order-summary">
                    <h2>Resumo do Pedido</h2>
                    
                    <div class="summary-items" id="cartItems">
                        <!-- Itens serão carregados via JavaScript -->
                    </div>
                    
                    <div class="summary-totals">
                        <div class="total-row">
                            <span>Subtotal</span>
                            <span id="subtotal">0,00 Kz</span>
                        </div>
                        <div class="total-row">
                            <span>Frete</span>
                            <span id="shipping">0,00 Kz</span>
                        </div>
                        <div class="total-row">
                            <span>Taxas (IVA 15%)</span>
                            <span id="tax">0,00 Kz</span>
                        </div>
                        <div class="total-row discount-row" style="display: none;">
                            <span>Desconto</span>
                            <span id="discount">-0,00 Kz</span>
                        </div>
                        <div class="total-row grand-total">
                            <strong>Total</strong>
                            <strong id="total">0,00 Kz</strong>
                        </div>
                    </div>
                    
                    <div class="coupon-section">
                        <input type="text" id="couponCode" placeholder="Código do cupom">
                        <button id="applyCoupon" class="btn-outline">Aplicar</button>
                        <div id="couponMessage" class="coupon-message"></div>
                    </div>
                    
                    <div class="secure-checkout">
                        <i class="fas fa-lock"></i>
                        <span>Checkout 100% seguro</span>
                    </div>
                </aside>
                
                <!-- Formulário de Checkout -->
                <div class="checkout-form-container">
                    <!-- Endereço de Entrega -->
                    <div class="checkout-section active" id="addressSection">
                        <h2>Endereço de Entrega</h2>
                        
                        <div class="address-options">
                            <?php if ($addresses_result->num_rows > 0): ?>
                                <?php while ($address = $addresses_result->fetch_assoc()): ?>
                                <div class="address-option">
                                    <input type="radio" 
                                           name="shipping_address" 
                                           id="address-<?php echo $address['id']; ?>" 
                                           value="<?php echo $address['id']; ?>"
                                           <?php echo $address['is_default'] ? 'checked' : ''; ?>
                                           data-address='<?php echo json_encode($address); ?>'>
                                    <label for="address-<?php echo $address['id']; ?>">
                                        <div class="address-details">
                                            <h4><?php echo htmlspecialchars($address['address_type'] === 'both' ? 'Endereço Principal' : 'Endereço de Entrega'); ?></h4>
                                            <p><?php echo htmlspecialchars($address['street_address']); ?></p>
                                            <p><?php echo htmlspecialchars($address['city'] . ', ' . $address['state']); ?></p>
                                            <p><?php echo htmlspecialchars($address['postal_code'] . ' - ' . $address['country']); ?></p>
                                        </div>
                                        <?php if ($address['is_default']): ?>
                                            <span class="default-badge">Padrão</span>
                                        <?php endif; ?>
                                    </label>
                                </div>
                                <?php endwhile; ?>
                            <?php endif; ?>
                            
                            <div class="address-option new-address">
                                <input type="radio" name="shipping_address" id="new-address" value="new">
                                <label for="new-address">
                                    <i class="fas fa-plus"></i>
                                    <span>Adicionar novo endereço</span>
                                </label>
                            </div>
                        </div>
                        
                        <!-- Formulário de Novo Endereço -->
                        <div class="new-address-form" id="newAddressForm" style="display: none;">
                            <h3>Novo Endereço</h3>
                            <form id="addressForm">
                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="addressType">Tipo de Endereço</label>
                                        <select id="addressType" name="address_type">
                                            <option value="shipping">Endereço de Entrega</option>
                                            <option value="both">Endereço Principal (Entrega e Cobrança)</option>
                                        </select>
                                    </div>
                                </div>
                                
                                <div class="form-group">
                                    <label for="streetAddress">Endereço *</label>
                                    <input type="text" id="streetAddress" name="street_address" required>
                                </div>
                                
                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="city">Cidade *</label>
                                        <input type="text" id="city" name="city" required>
                                    </div>
                                    <div class="form-group">
                                        <label for="state">Província *</label>
                                        <input type="text" id="state" name="state" required>
                                    </div>
                                </div>
                                
                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="postalCode">Código Postal</label>
                                        <input type="text" id="postalCode" name="postal_code">
                                    </div>
                                    <div class="form-group">
                                        <label for="country">País</label>
                                        <input type="text" id="country" name="country" value="Angola" readonly>
                                    </div>
                                </div>
                                
                                <div class="form-group">
                                    <label>
                                        <input type="checkbox" id="setAsDefault" name="is_default">
                                        Definir como endereço padrão
                                    </label>
                                </div>
                                
                                <button type="submit" class="btn-primary">Salvar Endereço</button>
                            </form>
                        </div>
                        
                        <!-- Método de Entrega -->
                        <div class="shipping-methods">
                            <h3>Método de Entrega</h3>
                            <div class="shipping-options">
                                <div class="shipping-option">
                                    <input type="radio" 
                                           name="shipping_method" 
                                           id="shipping-standard" 
                                           value="standard" 
                                           checked 
                                           data-price="1500">
                                    <label for="shipping-standard">
                                        <i class="fas fa-truck"></i>
                                        <div>
                                            <h4>Entrega Padrão</h4>
                                            <p>5-7 dias úteis</p>
                                            <p class="shipping-price">1.500 Kz</p>
                                        </div>
                                    </label>
                                </div>
                                
                                <div class="shipping-option">
                                    <input type="radio" 
                                           name="shipping_method" 
                                           id="shipping-express" 
                                           value="express" 
                                           data-price="2500">
                                    <label for="shipping-express">
                                        <i class="fas fa-bolt"></i>
                                        <div>
                                            <h4>Entrega Expressa</h4>
                                            <p>2-3 dias úteis</p>
                                            <p class="shipping-price">2.500 Kz</p>
                                        </div>
                                    </label>
                                </div>
                                
                                <div class="shipping-option">
                                    <input type="radio" 
                                           name="shipping_method" 
                                           id="shipping-pickup" 
                                           value="pickup" 
                                           data-price="0">
                                    <label for="shipping-pickup">
                                        <i class="fas fa-store"></i>
                                        <div>
                                            <h4>Retirada na Loja</h4>
                                            <p>Retire em nossas lojas físicas</p>
                                            <p class="shipping-price">Grátis</p>
                                        </div>
                                    </label>
                                </div>
                            </div>
                        </div>
                        
                        <div class="checkout-navigation">
                            <button class="btn-primary btn-next" data-next="payment">
                                Continuar para Pagamento <i class="fas fa-arrow-right"></i>
                            </button>
                        </div>
                    </div>
                    
                    <!-- Método de Pagamento -->
                    <div class="checkout-section" id="paymentSection">
                        <h2>Método de Pagamento</h2>
                        
                        <div class="payment-methods">
                            <?php foreach ($payment_methods as $method => $details): ?>
                            <div class="payment-method">
                                <input type="radio" 
                                       name="payment_method" 
                                       id="payment-<?php echo $method; ?>" 
                                       value="<?php echo $method; ?>"
                                       <?php echo $method === 'mpesa' ? 'checked' : ''; ?>>
                                <label for="payment-<?php echo $method; ?>">
                                    <div class="payment-icon">
                                        <i class="<?php echo $details['icon']; ?>"></i>
                                    </div>
                                    <div class="payment-details">
                                        <h4><?php echo $details['name']; ?></h4>
                                        <p><?php echo $details['description']; ?></p>
                                    </div>
                                </label>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <!-- Formulários de Pagamento Dinâmicos -->
                        <div class="payment-forms">
                            <!-- M-Pesa Form -->
                            <div class="payment-form mpesa-form active">
                                <h3>Pagamento via M-Pesa</h3>
                                <div class="form-group">
                                    <label for="mpesaPhone">Número de Telefone *</label>
                                    <input type="tel" id="mpesaPhone" placeholder="Ex: 841234567" required>
                                    <p class="form-help">Digite o número associado à sua conta M-Pesa</p>
                                </div>
                                <div class="payment-info">
                                    <p><strong>Instruções:</strong></p>
                                    <ol>
                                        <li>Clique em "Pagar com M-Pesa"</li>
                                        <li>Confirme o pagamento no seu telefone</li>
                                        <li>Aguarde a confirmação automática</li>
                                    </ol>
                                </div>
                            </div>
                            
                            <!-- e-Mola Form -->
                            <div class="payment-form emola-form">
                                <h3>Pagamento via e-Mola</h3>
                                <div class="form-group">
                                    <label for="emolaPhone">Número da Carteira *</label>
                                    <input type="tel" id="emolaPhone" placeholder="Número da carteira e-Mola" required>
                                </div>
                                <div class="form-group">
                                    <label for="emolaPIN">PIN *</label>
                                    <input type="password" id="emolaPIN" placeholder="PIN de 4 dígitos" maxlength="4" required>
                                </div>
                            </div>
                            
                            <!-- e-Banking Form -->
                            <div class="payment-form ebanking-form">
                                <h3>Transferência Bancária</h3>
                                <div class="bank-details">
                                    <div class="bank-info">
                                        <h4>Dados para Transferência</h4>
                                        <p><strong>Banco:</strong> Banco FashionHub</p>
                                        <p><strong>Conta:</strong> 1234567890</p>
                                        <p><strong>NIB:</strong> 1234.5678.9012.3456.7890</p>
                                        <p><strong>Titular:</strong> FashionHub Lda.</p>
                                        <p><strong>Montante:</strong> <span id="bankAmount">0,00 Kz</span></p>
                                    </div>
                                    <div class="form-group">
                                        <label for="bankReference">Referência do Pagamento *</label>
                                        <input type="text" id="bankReference" placeholder="Seu nome ou NIF" required>
                                        <p class="form-help">Use esta referência no campo "descrição" da transferência</p>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Cartão de Crédito Form -->
                            <div class="payment-form creditcard-form">
                                <h3>Cartão de Crédito</h3>
                                <div class="form-group">
                                    <label for="cardNumber">Número do Cartão *</label>
                                    <input type="text" id="cardNumber" placeholder="1234 5678 9012 3456" required>
                                </div>
                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="cardExpiry">Validade *</label>
                                        <input type="text" id="cardExpiry" placeholder="MM/AA" required>
                                    </div>
                                    <div class="form-group">
                                        <label for="cardCVC">CVC *</label>
                                        <input type="text" id="cardCVC" placeholder="123" maxlength="3" required>
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label for="cardName">Nome no Cartão *</label>
                                    <input type="text" id="cardName" placeholder="Como aparece no cartão" required>
                                </div>
                            </div>
                            
                            <!-- Pagamento na Entrega Form -->
                            <div class="payment-form cash-form">
                                <h3>Pagamento na Entrega</h3>
                                <div class="payment-info">
                                    <p><i class="fas fa-info-circle"></i> Você pagará quando receber o pedido.</p>
                                    <p><strong>Importante:</strong> Tenha o valor exato disponível.</p>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Notas do Pedido -->
                        <div class="order-notes">
                            <h3>Notas do Pedido (Opcional)</h3>
                            <textarea id="orderNotes" placeholder="Alguma instrução especial para a entrega?"></textarea>
                        </div>
                        
                        <div class="checkout-navigation">
                            <button class="btn-outline btn-prev" data-prev="address">
                                <i class="fas fa-arrow-left"></i> Voltar
                            </button>
                            <button class="btn-primary btn-next" data-next="confirmation">
                                Revisar Pedido <i class="fas fa-arrow-right"></i>
                            </button>
                        </div>
                    </div>
                    
                    <!-- Confirmação -->
                    <div class="checkout-section" id="confirmationSection">
                        <h2>Confirmação do Pedido</h2>
                        
                        <div class="order-review">
                            <!-- Endereço de Entrega -->
                            <div class="review-section">
                                <h3>Endereço de Entrega</h3>
                                <div id="reviewShippingAddress">
                                    <!-- Será preenchido via JavaScript -->
                                </div>
                                <button class="btn-small btn-outline edit-section" data-section="address">
                                    <i class="fas fa-edit"></i> Alterar
                                </button>
                            </div>
                            
                            <!-- Método de Entrega -->
                            <div class="review-section">
                                <h3>Método de Entrega</h3>
                                <div id="reviewShippingMethod">
                                    <!-- Será preenchido via JavaScript -->
                                </div>
                                <button class="btn-small btn-outline edit-section" data-section="address">
                                    <i class="fas fa-edit"></i> Alterar
                                </button>
                            </div>
                            
                            <!-- Método de Pagamento -->
                            <div class="review-section">
                                <h3>Método de Pagamento</h3>
                                <div id="reviewPaymentMethod">
                                    <!-- Será preenchido via JavaScript -->
                                </div>
                                <button class="btn-small btn-outline edit-section" data-section="payment">
                                    <i class="fas fa-edit"></i> Alterar
                                </button>
                            </div>
                            
                            <!-- Itens do Pedido -->
                            <div class="review-section">
                                <h3>Itens do Pedido</h3>
                                <div class="review-items" id="reviewItems">
                                    <!-- Será preenchido via JavaScript -->
                                </div>
                            </div>
                            
                            <!-- Total Final -->
                            <div class="review-totals">
                                <h3>Total do Pedido</h3>
                                <div class="total-breakdown">
                                    <div class="total-row">
                                        <span>Subtotal</span>
                                        <span id="reviewSubtotal">0,00 Kz</span>
                                    </div>
                                    <div class="total-row">
                                        <span>Frete</span>
                                        <span id="reviewShipping">0,00 Kz</span>
                                    </div>
                                    <div class="total-row">
                                        <span>Taxas (IVA 15%)</span>
                                        <span id="reviewTax">0,00 Kz</span>
                                    </div>
                                    <div class="total-row discount-row" style="display: none;">
                                        <span>Desconto</span>
                                        <span id="reviewDiscount">-0,00 Kz</span>
                                    </div>
                                    <div class="total-row grand-total">
                                        <strong>Total a Pagar</strong>
                                        <strong id="reviewTotal">0,00 Kz</strong>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Termos e Condições -->
                            <div class="terms-section">
                                <label>
                                    <input type="checkbox" id="acceptTerms" required>
                                    <span>Eu concordo com os <a href="terms.php" target="_blank">Termos e Condições</a> e <a href="privacy.php" target="_blank">Política de Privacidade</a> do FashionHub.</span>
                                </label>
                            </div>
                        </div>
                        
                        <div class="checkout-navigation">
                            <button class="btn-outline btn-prev" data-prev="payment">
                                <i class="fas fa-arrow-left"></i> Voltar
                            </button>
                            <button id="placeOrderBtn" class="btn-primary" disabled>
                                <i class="fas fa-check-circle"></i> Finalizar Compra
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
    
    <!-- Footer -->
    <?php include 'includes/footer.php'; ?>
    
    <!-- Modal de Processamento -->
    <div id="processingModal" class="modal">
        <div class="modal-content processing-modal">
            <div class="processing-content">
                <div class="processing-spinner">
                    <i class="fas fa-circle-notch fa-spin"></i>
                </div>
                <h3>Processando seu pedido...</h3>
                <p id="processingMessage">Por favor, aguarde enquanto processamos sua compra.</p>
                <div class="processing-details" id="processingDetails"></div>
            </div>
        </div>
    </div>
    
    <!-- Scripts -->
    <script src="scripts/checkout.js"></script>
    <script>
    $(document).ready(function() {
        // Inicializar checkout
        const checkout = new CheckoutManager();
        checkout.init();
        
        // Alternar seções do checkout
        $('.btn-next').click(function() {
            const nextSection = $(this).data('next');
            checkout.goToSection(nextSection);
        });
        
        $('.btn-prev').click(function() {
            const prevSection = $(this).data('prev');
            checkout.goToSection(prevSection);
        });
        
        // Editar seção
        $('.edit-section').click(function() {
            const section = $(this).data('section');
            checkout.goToSection(section);
        });
        
        // Alternar endereço novo
        $('input[name="shipping_address"]').change(function() {
            if ($(this).val() === 'new') {
                $('#newAddressForm').slideDown();
            } else {
                $('#newAddressForm').slideUp();
            }
        });
        
        // Salvar novo endereço
        $('#addressForm').submit(function(e) {
            e.preventDefault();
            
            const formData = $(this).serialize();
            
            $.ajax({
                url: 'api/addresses/create.php',
                method: 'POST',
                data: formData,
                success: function(response) {
                    alert('Endereço salvo com sucesso!');
                    location.reload();
                },
                error: function(xhr) {
                    alert('Erro ao salvar endereço: ' + xhr.responseText);
                }
            });
        });
        
        // Alternar métodos de pagamento
        $('input[name="payment_method"]').change(function() {
            const method = $(this).val();
            
            // Esconder todos os formulários
            $('.payment-form').removeClass('active').hide();
            
            // Mostrar formulário correspondente
            $(`.${method}-form`).addClass('active').show();
        });
        
        // Aplicar cupom
        $('#applyCoupon').click(function() {
            const couponCode = $('#couponCode').val().trim();
            
            if (!couponCode) {
                $('#couponMessage').html('<span class="error">Digite um código de cupom</span>');
                return;
            }
            
            checkout.applyCoupon(couponCode);
        });
        
        // Aceitar termos
        $('#acceptTerms').change(function() {
            $('#placeOrderBtn').prop('disabled', !$(this).is(':checked'));
        });
        
        // Finalizar compra
        $('#placeOrderBtn').click(function() {
            checkout.placeOrder();
        });
    });
    
    // Classe para gerenciar checkout
    class CheckoutManager {
        constructor() {
            this.cart = null;
            this.orderData = {
                shipping_address: null,
                shipping_method: 'standard',
                payment_method: 'mpesa',
                payment_data: {},
                coupon_code: null,
                discount: 0,
                notes: ''
            };
            
            this.couponApplied = false;
        }
        
        async init() {
            await this.loadCart();
            this.setupEventListeners();
            this.calculateTotals();
        }
        
        async loadCart() {
            try {
                const response = await fetch('api/cart/cart.php', {
                    headers: {
                        'Authorization': 'Bearer <?php echo $_SESSION["token"] ?? ""; ?>'
                    }
                });
                
                const data = await response.json();
                
                if (data.success) {
                    this.cart = data.data;
                    this.renderCartItems();
                    this.calculateTotals();
                } else {
                    window.location.href = 'cart.php';
                }
            } catch (error) {
                console.error('Erro ao carregar carrinho:', error);
            }
        }
        
        renderCartItems() {
            const cartItemsContainer = $('#cartItems');
            const reviewItemsContainer = $('#reviewItems');
            
            cartItemsContainer.empty();
            reviewItemsContainer.empty();
            
            if (!this.cart || this.cart.items.length === 0) {
                cartItemsContainer.html('<p class="empty-cart">Carrinho vazio</p>');
                reviewItemsContainer.html('<p class="empty-cart">Carrinho vazio</p>');
                return;
            }
            
            this.cart.items.forEach(item => {
                // Resumo do pedido
                const cartItemHtml = `
                    <div class="summary-item">
                        <img src="${item.image || 'https://via.placeholder.com/60'}" 
                             alt="${item.name}">
                        <div class="item-details">
                            <h4>${item.name}</h4>
                            <p>${item.quantity} x ${this.formatPrice(item.price)}</p>
                        </div>
                        <span class="item-total">${this.formatPrice(item.item_total)}</span>
                    </div>
                `;
                cartItemsContainer.append(cartItemHtml);
                
                // Revisão do pedido
                const reviewItemHtml = `
                    <div class="review-item">
                        <img src="${item.image || 'https://via.placeholder.com/60'}" 
                             alt="${item.name}">
                        <div>
                            <h4>${item.name}</h4>
                            <p>Quantidade: ${item.quantity}</p>
                            <p>Vendedor: ${item.seller_name}</p>
                        </div>
                        <span class="item-price">${this.formatPrice(item.item_total)}</span>
                    </div>
                `;
                reviewItemsContainer.append(reviewItemHtml);
            });
        }
        
        calculateTotals() {
            if (!this.cart) return;
            
            const subtotal = this.cart.total;
            const shipping = this.getShippingCost();
            const tax = subtotal * 0.15;
            const discount = this.orderData.discount || 0;
            const total = subtotal + shipping + tax - discount;
            
            // Atualizar totais no resumo
            $('#subtotal').text(this.formatPrice(subtotal));
            $('#shipping').text(this.formatPrice(shipping));
            $('#tax').text(this.formatPrice(tax));
            $('#total').text(this.formatPrice(total));
            
            if (discount > 0) {
                $('.discount-row').show();
                $('#discount').text('-' + this.formatPrice(discount));
            }
            
            // Atualizar totais na revisão
            $('#reviewSubtotal').text(this.formatPrice(subtotal));
            $('#reviewShipping').text(this.formatPrice(shipping));
            $('#reviewTax').text(this.formatPrice(tax));
            $('#reviewTotal').text(this.formatPrice(total));
            
            if (discount > 0) {
                $('#reviewDiscount').text('-' + this.formatPrice(discount));
            }
            
            // Atualizar valor para transferência bancária
            $('#bankAmount').text(this.formatPrice(total));
            
            // Atualizar dados do pedido
            this.orderData.shipping_cost = shipping;
            this.orderData.tax = tax;
            this.orderData.total = total;
        }
        
        getShippingCost() {
            const shippingMethod = $('input[name="shipping_method"]:checked');
            
            if (shippingMethod.length > 0) {
                return parseFloat(shippingMethod.data('price')) || 0;
            }
            
            return 0;
        }
        
        formatPrice(amount) {
            return new Intl.NumberFormat('pt-AO', {
                style: 'currency',
                currency: 'AOA',
                minimumFractionDigits: 2
            }).format(amount);
        }
        
        setupEventListeners() {
            // Atualizar frete quando mudar método
            $('input[name="shipping_method"]').change(() => {
                this.calculateTotals();
                this.updateReviewShipping();
            });
            
            // Atualizar endereço selecionado
            $('input[name="shipping_address"]').change(() => {
                this.updateReviewAddress();
            });
            
            // Atualizar método de pagamento
            $('input[name="payment_method"]').change(() => {
                this.updateReviewPayment();
            });
            
            // Notas do pedido
            $('#orderNotes').on('input', (e) => {
                this.orderData.notes = e.target.value;
            });
            
            // Validação de formulário de pagamento
            $('.payment-form input').on('input', () => {
                this.validatePaymentForm();
            });
        }
        
        updateReviewShipping() {
            const shippingMethod = $('input[name="shipping_method"]:checked');
            const label = shippingMethod.next('label').find('h4').text();
            const price = this.getShippingCost();
            
            $('#reviewShippingMethod').html(`
                <p><strong>${label}</strong></p>
                <p>${this.formatPrice(price)}</p>
                <p>${shippingMethod.data('price') === 0 ? 'Grátis' : ''}</p>
            `);
        }
        
        updateReviewAddress() {
            const addressInput = $('input[name="shipping_address"]:checked');
            
            if (addressInput.val() === 'new') {
                $('#reviewShippingAddress').html('<p>Novo endereço será cadastrado</p>');
                this.orderData.shipping_address = 'new';
            } else {
                const addressData = addressInput.data('address');
                
                if (addressData) {
                    $('#reviewShippingAddress').html(`
                        <p><strong>${addressData.address_type === 'both' ? 'Endereço Principal' : 'Endereço de Entrega'}</strong></p>
                        <p>${addressData.street_address}</p>
                        <p>${addressData.city}, ${addressData.state}</p>
                        <p>${addressData.postal_code} - ${addressData.country}</p>
                    `);
                    
                    this.orderData.shipping_address = {
                        street_address: addressData.street_address,
                        city: addressData.city,
                        state: addressData.state,
                        postal_code: addressData.postal_code,
                        country: addressData.country
                    };
                }
            }
        }
        
        updateReviewPayment() {
            const paymentMethod = $('input[name="payment_method"]:checked');
            const label = paymentMethod.next('label').find('h4').text();
            const description = paymentMethod.next('label').find('p').text();
            
            $('#reviewPaymentMethod').html(`
                <p><strong>${label}</strong></p>
                <p>${description}</p>
            `);
            
            this.orderData.payment_method = paymentMethod.val();
        }
        
        validatePaymentForm() {
            const method = $('input[name="payment_method"]:checked').val();
            let isValid = true;
            
            switch (method) {
                case 'mpesa':
                    isValid = $('#mpesaPhone').val().trim().length >= 9;
                    break;
                    
                case 'emola':
                    isValid = $('#emolaPhone').val().trim().length >= 9 && 
                             $('#emolaPIN').val().trim().length === 4;
                    break;
                    
                case 'ebanking':
                    isValid = $('#bankReference').val().trim().length > 0;
                    break;
                    
                case 'credit_card':
                    isValid = $('#cardNumber').val().trim().length >= 16 &&
                             $('#cardExpiry').val().trim().length === 5 &&
                             $('#cardCVC').val().trim().length === 3 &&
                             $('#cardName').val().trim().length > 0;
                    break;
                    
                case 'cash_on_delivery':
                    isValid = true;
                    break;
            }
            
            $('.btn-next[data-next="confirmation"]').prop('disabled', !isValid);
            return isValid;
        }
        
        async applyCoupon(couponCode) {
            try {
                const response = await fetch('api/coupons/validate.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Authorization': 'Bearer <?php echo $_SESSION["token"] ?? ""; ?>'
                    },
                    body: JSON.stringify({
                        coupon_code: couponCode,
                        subtotal: this.cart.total
                    })
                });
                
                const data = await response.json();
                
                if (data.success) {
                    this.orderData.coupon_code = couponCode;
                    this.orderData.discount = data.data.discount_amount;
                    this.couponApplied = true;
                    
                    $('#couponMessage').html(`
                        <span class="success">
                            <i class="fas fa-check-circle"></i>
                            Cupom aplicado! Desconto: ${this.formatPrice(data.data.discount_amount)}
                        </span>
                    `);
                    
                    this.calculateTotals();
                } else {
                    $('#couponMessage').html(`
                        <span class="error">
                            <i class="fas fa-times-circle"></i>
                            ${data.error}
                        </span>
                    `);
                }
            } catch (error) {
                console.error('Erro ao validar cupom:', error);
                $('#couponMessage').html(`
                    <span class="error">
                        <i class="fas fa-times-circle"></i>
                        Erro ao validar cupom
                    </span>
                `);
            }
        }
        
        goToSection(sectionName) {
            // Validar seção atual
            if (sectionName === 'payment' && !this.validateAddressSection()) {
                return;
            }
            
            if (sectionName === 'confirmation' && !this.validatePaymentSection()) {
                return;
            }
            
            // Esconder todas as seções
            $('.checkout-section').removeClass('active').hide();
            
            // Mostrar seção desejada
            $(`#${sectionName}Section`).addClass('active').show();
            
            // Atualizar steps
            $('.step').removeClass('active');
            $(`.step:has(.step-label:contains("${this.getStepLabel(sectionName)}"))`).addClass('active');
            
            // Atualizar dados da revisão
            if (sectionName === 'confirmation') {
                this.updateReviewAddress();
                this.updateReviewShipping();
                this.updateReviewPayment();
            }
        }
        
        getStepLabel(sectionName) {
            const labels = {
                'address': 'Endereço',
                'payment': 'Pagamento',
                'confirmation': 'Confirmação'
            };
            return labels[sectionName] || sectionName;
        }
        
        validateAddressSection() {
            const addressSelected = $('input[name="shipping_address"]:checked').length > 0;
            
            if (!addressSelected) {
                alert('Por favor, selecione um endereço de entrega');
                return false;
            }
            
            if ($('input[name="shipping_address"]:checked').val() === 'new') {
                // Validar formulário de novo endereço
                const street = $('#streetAddress').val().trim();
                const city = $('#city').val().trim();
                const state = $('#state').val().trim();
                
                if (!street || !city || !state) {
                    alert('Por favor, preencha todos os campos obrigatórios do endereço');
                    return false;
                }
            }
            
            return true;
        }
        
        validatePaymentSection() {
            return this.validatePaymentForm();
        }
        
        async placeOrder() {
            // Coletar dados do formulário
            this.collectPaymentData();
            
            // Preparar dados do pedido
            const orderData = {
                ...this.orderData,
                email: '<?php echo $_SESSION["user_email"] ?? ""; ?>',
                phone: '<?php echo $_SESSION["user_phone"] ?? ""; ?>',
                name: '<?php echo $_SESSION["user_name"] ?? ""; ?>'
            };
            
            // Mostrar modal de processamento
            $('#processingModal').fadeIn();
            $('#processingMessage').text('Processando seu pedido...');
            
            try {
                const response = await fetch('api/orders/orders.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Authorization': 'Bearer <?php echo $_SESSION["token"] ?? ""; ?>'
                    },
                    body: JSON.stringify(orderData)
                });
                
                const data = await response.json();
                
                if (data.success) {
                    if (data.data.payment_required) {
                        // Redirecionar para processamento de pagamento
                        await this.processPayment(data.data.order);
                    } else {
                        // Redirecionar para confirmação
                        this.showOrderConfirmation(data.data.order);
                    }
                } else {
                    throw new Error(data.error || 'Erro ao criar pedido');
                }
            } catch (error) {
                console.error('Erro ao criar pedido:', error);
                $('#processingMessage').html(`
                    <p class="error">Erro ao processar pedido: ${error.message}</p>
                    <button onclick="location.reload()" class="btn-primary">Tentar Novamente</button>
                `);
            }
        }
        
        collectPaymentData() {
            const method = this.orderData.payment_method;
            
            switch (method) {
                case 'mpesa':
                    this.orderData.payment_data = {
                        phone: $('#mpesaPhone').val().trim()
                    };
                    break;
                    
                case 'emola':
                    this.orderData.payment_data = {
                        phone: $('#emolaPhone').val().trim(),
                        pin: $('#emolaPIN').val().trim()
                    };
                    break;
                    
                case 'ebanking':
                    this.orderData.payment_data = {
                        reference: $('#bankReference').val().trim()
                    };
                    break;
                    
                case 'credit_card':
                    this.orderData.payment_data = {
                        card_number: $('#cardNumber').val().trim(),
                        expiry: $('#cardExpiry').val().trim(),
                        cvc: $('#cardCVC').val().trim(),
                        name: $('#cardName').val().trim()
                    };
                    break;
            }
        }
        
        async processPayment(order) {
            $('#processingMessage').text('Processando pagamento...');
            
            try {
                const response = await fetch('api/payments/process.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Authorization': 'Bearer <?php echo $_SESSION["token"] ?? ""; ?>'
                    },
                    body: JSON.stringify({
                        order_id: order.id,
                        payment_method: order.payment_method,
                        payment_data: this.orderData.payment_data
                    })
                });
                
                const data = await response.json();
                
                if (data.success) {
                    if (data.data.requires_action) {
                        // Mostrar instruções para ação do usuário
                        this.showPaymentInstructions(data.data);
                    } else {
                        // Redirecionar para confirmação
                        this.showOrderConfirmation(order);
                    }
                } else {
                    throw new Error(data.error || 'Erro no pagamento');
                }
            } catch (error) {
                console.error('Erro no pagamento:', error);
                $('#processingMessage').html(`
                    <p class="error">Erro no pagamento: ${error.message}</p>
                    <p>Seu pedido foi criado, mas o pagamento falhou.</p>
                    <button onclick="this.showOrderConfirmation(${order})" class="btn-primary">
                        Ver Pedido
                    </button>
                `);
            }
        }
        
        showPaymentInstructions(paymentData) {
            $('#processingDetails').html(`
                <div class="payment-instructions">
                    <h4>Instruções de Pagamento</h4>
                    ${paymentData.instructions}
                    <div class="payment-status">
                        <p>Aguardando confirmação do pagamento...</p>
                        <div class="status-indicator">
                            <i class="fas fa-circle-notch fa-spin"></i>
                            <span>Verificando</span>
                        </div>
                    </div>
                </div>
            `);
            
            // Iniciar verificação do pagamento
            this.checkPaymentStatus(paymentData.transaction_id, paymentData.order_id);
        }
        
        async checkPaymentStatus(transactionId, orderId) {
            try {
                const response = await fetch(`api/payments/status.php?transaction_id=${transactionId}`);
                const data = await response.json();
                
                if (data.success) {
                    if (data.data.status === 'completed') {
                        this.showOrderConfirmation({ id: orderId });
                    } else if (data.data.status === 'pending') {
                        // Continuar verificando
                        setTimeout(() => {
                            this.checkPaymentStatus(transactionId, orderId);
                        }, 3000);
                    } else {
                        throw new Error('Pagamento falhou');
                    }
                } else {
                    throw new Error(data.error || 'Erro ao verificar status');
                }
            } catch (error) {
                console.error('Erro ao verificar pagamento:', error);
                $('#processingDetails').append(`
                    <p class="error">Erro: ${error.message}</p>
                `);
            }
        }
        
        showOrderConfirmation(order) {
            window.location.href = `order-confirmation.php?id=${order.id}`;
        }
    }
    </script>
</body>
</html>