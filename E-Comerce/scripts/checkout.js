// scripts/checkout.js
$(document).ready(function() {
    // Sistema de Checkout
    let checkoutCart = [];
    let selectedPaymentMethod = null;
    
    // Inicializar sistema de checkout
    function initCheckoutSystem() {
        loadCartFromStorage();
        setupCheckoutEvents();
    }
    
    // Carregar carrinho do localStorage
    function loadCartFromStorage() {
        const savedCart = localStorage.getItem('fashionhub_cart');
        if (savedCart) {
            checkoutCart = JSON.parse(savedCart);
            updateCartDisplay();
        }
    }
    
    // Salvar carrinho no localStorage
    function saveCartToStorage() {
        localStorage.setItem('fashionhub_cart', JSON.stringify(checkoutCart));
    }
    
    // Configurar eventos do checkout
    function setupCheckoutEvents() {
        // Abrir checkout
        $(document).on('click', '#openCheckoutBtn', function() {
            openCheckoutModal();
        });
        
        // Fechar checkout
        $(document).on('click', '.close-checkout', function() {
            $('#checkoutModal').fadeOut();
        });
        
        // Remover item do carrinho
        $(document).on('click', '.remove-from-cart', function() {
            const productId = $(this).data('id');
            removeFromCart(productId);
        });
        
        // Alterar quantidade
        $(document).on('change', '.cart-quantity', function() {
            const productId = $(this).data('id');
            const quantity = parseInt($(this).val());
            updateQuantity(productId, quantity);
        });
        
        // Selecionar método de pagamento
        $(document).on('click', '.payment-method', function() {
            selectPaymentMethod($(this).data('method'));
        });
        
        // Finalizar compra
        $(document).on('click', '#completePurchaseBtn', function() {
            processPayment();
        });
    }
    
    // Abrir modal de checkout
    function openCheckoutModal() {
        if (!appState.isLoggedIn) {
            showNotification('Por favor, faça login para finalizar a compra.', 'warning');
            $('#authModal').fadeIn();
            return;
        }
        
        if (checkoutCart.length === 0) {
            showNotification('Seu carrinho está vazio.', 'warning');
            return;
        }
        
        const modalHTML = `
            <div id="checkoutModal" class="modal">
                <div class="modal-content checkout-modal" style="max-width: 900px;">
                    <span class="close-modal close-checkout">&times;</span>
                    <h2>Finalizar Compra</h2>
                    
                    <div class="checkout-container">
                        <div class="checkout-steps">
                            <div class="step active" data-step="1">
                                <span class="step-number">1</span>
                                <span class="step-title">Carrinho</span>
                            </div>
                            <div class="step" data-step="2">
                                <span class="step-number">2</span>
                                <span class="step-title">Pagamento</span>
                            </div>
                            <div class="step" data-step="3">
                                <span class="step-number">3</span>
                                <span class="step-title">Confirmação</span>
                            </div>
                        </div>
                        
                        <div class="checkout-content">
                            <!-- Etapa 1: Carrinho -->
                            <div id="checkoutStep1" class="checkout-step active">
                                <div class="cart-items-container">
                                    <h3>Seus Itens (${checkoutCart.length})</h3>
                                    <div id="checkoutItemsList" class="cart-items-list">
                                        ${generateCartItemsHTML()}
                                    </div>
                                </div>
                                
                                <div class="cart-summary">
                                    <h3>Resumo do Pedido</h3>
                                    <div class="summary-details">
                                        <div class="summary-row">
                                            <span>Subtotal</span>
                                            <span id="cartSubtotal">${calculateSubtotal().toFixed(2)} Kz</span>
                                        </div>
                                        <div class="summary-row">
                                            <span>Frete</span>
                                            <span id="shippingCost">0.00 Kz</span>
                                        </div>
                                        <div class="summary-row">
                                            <span>Taxas</span>
                                            <span id="taxes">0.00 Kz</span>
                                        </div>
                                        <div class="summary-row total">
                                            <strong>Total</strong>
                                            <strong id="cartTotal">${calculateSubtotal().toFixed(2)} Kz</strong>
                                        </div>
                                    </div>
                                    
                                    <button id="proceedToPaymentBtn" class="btn-primary">
                                        Continuar para Pagamento <i class="fas fa-arrow-right"></i>
                                    </button>
                                </div>
                            </div>
                            
                            <!-- Etapa 2: Pagamento -->
                            <div id="checkoutStep2" class="checkout-step">
                                <div class="payment-methods-container">
                                    <h3>Selecione o Método de Pagamento</h3>
                                    
                                    <div class="payment-methods-grid">
                                        <div class="payment-method" data-method="mpesa">
                                            <div class="payment-icon">
                                                <i class="fas fa-mobile-alt"></i>
                                            </div>
                                            <div class="payment-info">
                                                <h4>M-Pesa</h4>
                                                <p>Pagamento via móvel</p>
                                            </div>
                                            <div class="payment-check">
                                                <i class="fas fa-check-circle"></i>
                                            </div>
                                        </div>
                                        
                                        <div class="payment-method" data-method="emola">
                                            <div class="payment-icon">
                                                <i class="fas fa-wallet"></i>
                                            </div>
                                            <div class="payment-info">
                                                <h4>e-Mola</h4>
                                                <p>Carteira digital</p>
                                            </div>
                                            <div class="payment-check">
                                                <i class="fas fa-check-circle"></i>
                                            </div>
                                        </div>
                                        
                                        <div class="payment-method" data-method="ebanking">
                                            <div class="payment-icon">
                                                <i class="fas fa-university"></i>
                                            </div>
                                            <div class="payment-info">
                                                <h4>e-Banking</h4>
                                                <p>Transferência bancária</p>
                                            </div>
                                            <div class="payment-check">
                                                <i class="fas fa-check-circle"></i>
                                            </div>
                                        </div>
                                        
                                        <div class="payment-method" data-method="credit_card">
                                            <div class="payment-icon">
                                                <i class="fas fa-credit-card"></i>
                                            </div>
                                            <div class="payment-info">
                                                <h4>Cartão de Crédito</h4>
                                                <p>Mastercard, Visa</p>
                                            </div>
                                            <div class="payment-check">
                                                <i class="fas fa-check-circle"></i>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <!-- Formulários de pagamento dinâmicos -->
                                    <div id="paymentForms">
                                        <!-- Será preenchido dinamicamente -->
                                    </div>
                                    
                                    <div class="checkout-actions">
                                        <button id="backToCartBtn" class="btn-outline">
                                            <i class="fas fa-arrow-left"></i> Voltar ao Carrinho
                                        </button>
                                        <button id="processPaymentBtn" class="btn-primary" disabled>
                                            Processar Pagamento
                                        </button>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Etapa 3: Confirmação -->
                            <div id="checkoutStep3" class="checkout-step">
                                <div class="confirmation-container">
                                    <div class="confirmation-success" id="successConfirmation" style="display: none;">
                                        <div class="success-icon">
                                            <i class="fas fa-check-circle"></i>
                                        </div>
                                        <h3>Pagamento Realizado com Sucesso!</h3>
                                        <p>Seu pedido foi processado e confirmado.</p>
                                        <p class="order-number">Nº do Pedido: <span id="orderNumber">---</span></p>
                                        <div class="confirmation-actions">
                                            <button id="viewOrderBtn" class="btn-primary">
                                                Ver Detalhes do Pedido
                                            </button>
                                            <button id="continueShoppingBtn" class="btn-outline">
                                                Continuar Comprando
                                            </button>
                                        </div>
                                    </div>
                                    
                                    <div class="confirmation-error" id="errorConfirmation" style="display: none;">
                                        <div class="error-icon">
                                            <i class="fas fa-times-circle"></i>
                                        </div>
                                        <h3>Falha no Pagamento</h3>
                                        <p id="errorMessage">Ocorreu um erro ao processar seu pagamento.</p>
                                        <div class="confirmation-actions">
                                            <button id="tryAgainBtn" class="btn-primary">
                                                Tentar Novamente
                                            </button>
                                            <button id="changePaymentBtn" class="btn-outline">
                                                Alterar Método
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        `;
        
        $('body').append(modalHTML);
        $('#checkoutModal').fadeIn();
        
        // Configurar eventos específicos do checkout
        $('#proceedToPaymentBtn').click(function() {
            goToStep(2);
        });
        
        $('#backToCartBtn').click(function() {
            goToStep(1);
        });
        
        $('#processPaymentBtn').click(function() {
            processPayment();
        });
    }
    
    // Gerar HTML dos itens do carrinho
    function generateCartItemsHTML() {
        if (checkoutCart.length === 0) {
            return '<p class="empty-cart">Seu carrinho está vazio.</p>';
        }
        
        let html = '';
        checkoutCart.forEach(item => {
            html += `
                <div class="cart-item" data-id="${item.id}">
                    <img src="${item.image}" alt="${item.name}">
                    <div class="cart-item-info">
                        <h4>${item.name}</h4>
                        <p class="seller">Vendido por: ${item.seller}</p>
                        <p class="price">${item.price.toFixed(2)} Kz</p>
                    </div>
                    <div class="cart-item-controls">
                        <div class="quantity-control">
                            <label>Qtd:</label>
                            <input type="number" 
                                   class="cart-quantity" 
                                   data-id="${item.id}"
                                   value="${item.quantity || 1}" 
                                   min="1" 
                                   max="10">
                        </div>
                        <button class="btn-small btn-outline remove-from-cart" data-id="${item.id}">
                            <i class="fas fa-trash"></i> Remover
                        </button>
                    </div>
                </div>
            `;
        });
        
        return html;
    }
    
    // Calcular subtotal
    function calculateSubtotal() {
        return checkoutCart.reduce((total, item) => {
            return total + (item.price * (item.quantity || 1));
        }, 0);
    }
    
    // Atualizar display do carrinho
    function updateCartDisplay() {
        const cartCount = checkoutCart.reduce((count, item) => count + (item.quantity || 1), 0);
        $('.cart-count').text(cartCount);
        saveCartToStorage();
    }
    
    // Adicionar ao carrinho
    function addToCart(product) {
        const existingItem = checkoutCart.find(item => item.id === product.id);
        
        if (existingItem) {
            existingItem.quantity = (existingItem.quantity || 1) + 1;
        } else {
            product.quantity = 1;
            checkoutCart.push(product);
        }
        
        updateCartDisplay();
        showNotification(`${product.name} adicionado ao carrinho!`, 'success');
    }
    
    // Remover do carrinho
    function removeFromCart(productId) {
        checkoutCart = checkoutCart.filter(item => item.id !== productId);
        
        if ($('#checkoutItemsList').length) {
            $('#checkoutItemsList').html(generateCartItemsHTML());
            updateCartSummary();
        }
        
        updateCartDisplay();
        showNotification('Item removido do carrinho.', 'info');
    }
    
    // Atualizar quantidade
    function updateQuantity(productId, quantity) {
        const item = checkoutCart.find(item => item.id === productId);
        if (item && quantity > 0) {
            item.quantity = quantity;
            updateCartSummary();
            updateCartDisplay();
        }
    }
    
    // Atualizar resumo do carrinho
    function updateCartSummary() {
        const subtotal = calculateSubtotal();
        $('#cartSubtotal').text(subtotal.toFixed(2) + ' Kz');
        $('#cartTotal').text(subtotal.toFixed(2) + ' Kz');
    }
    
    // Navegar entre etapas
    function goToStep(stepNumber) {
        // Atualizar indicador de etapas
        $('.checkout-step').removeClass('active');
        $(`#checkoutStep${stepNumber}`).addClass('active');
        
        $('.step').removeClass('active');
        $(`.step[data-step="${stepNumber}"]`).addClass('active');
        
        // Configurar etapa 2 (pagamento)
        if (stepNumber === 2 && !selectedPaymentMethod) {
            // Selecionar primeiro método por padrão
            selectPaymentMethod('mpesa');
        }
    }
    
    // Selecionar método de pagamento
    function selectPaymentMethod(method) {
        selectedPaymentMethod = method;
        
        // Atualizar UI
        $('.payment-method').removeClass('selected');
        $(`.payment-method[data-method="${method}"]`).addClass('selected');
        
        // Habilitar botão de processamento
        $('#processPaymentBtn').prop('disabled', false);
        
        // Mostrar formulário específico
        showPaymentForm(method);
    }
    
    // Mostrar formulário de pagamento
    function showPaymentForm(method) {
        const formsContainer = $('#paymentForms');
        formsContainer.empty();
        
        let formHTML = '';
        
        switch(method) {
            case 'mpesa':
                formHTML = `
                    <div class="payment-form mpesa-form">
                        <h4>Pagamento via M-Pesa</h4>
                        <div class="form-group">
                            <label for="mpesaPhone">Número de Telefone</label>
                            <input type="tel" id="mpesaPhone" placeholder="Ex: 841234567" required>
                            <p class="form-help">Digite o número associado à sua conta M-Pesa</p>
                        </div>
                        <div class="form-group">
                            <label>Valor a Pagar</label>
                            <div class="payment-amount">
                                ${calculateSubtotal().toFixed(2)} Kz
                            </div>
                        </div>
                        <div class="form-notice">
                            <i class="fas fa-info-circle"></i>
                            Você receberá um prompt de confirmação no seu telefone.
                        </div>
                    </div>
                `;
                break;
                
            case 'emola':
                formHTML = `
                    <div class="payment-form emola-form">
                        <h4>Pagamento via e-Mola</h4>
                        <div class="form-group">
                            <label for="emolaPhone">Número da Carteira</label>
                            <input type="tel" id="emolaPhone" placeholder="Número da carteira e-Mola" required>
                        </div>
                        <div class="form-group">
                            <label for="emolaPIN">PIN</label>
                            <input type="password" id="emolaPIN" placeholder="PIN de 4 dígitos" maxlength="4" required>
                        </div>
                    </div>
                `;
                break;
                
            case 'ebanking':
                formHTML = `
                    <div class="payment-form ebanking-form">
                        <h4>Transferência Bancária</h4>
                        <div class="bank-details">
                            <div class="bank-info">
                                <h5>Dados para Transferência</h5>
                                <p><strong>Banco:</strong> Banco FashionHub</p>
                                <p><strong>Conta:</strong> 1234567890</p>
                                <p><strong>NIB:</strong> 1234.5678.9012.3456.7890</p>
                                <p><strong>Titular:</strong> FashionHub Lda.</p>
                                <p><strong>Montante:</strong> ${calculateSubtotal().toFixed(2)} Kz</p>
                            </div>
                            <div class="form-group">
                                <label for="bankReference">Referência do Pagamento</label>
                                <input type="text" id="bankReference" placeholder="Seu nome ou NIF" required>
                                <p class="form-help">Use esta referência no campo "descrição" da transferência</p>
                            </div>
                        </div>
                    </div>
                `;
                break;
                
            case 'credit_card':
                formHTML = `
                    <div class="payment-form creditcard-form">
                        <h4>Cartão de Crédito</h4>
                        <div class="form-group">
                            <label for="cardNumber">Número do Cartão</label>
                            <input type="text" id="cardNumber" placeholder="1234 5678 9012 3456" required>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="cardExpiry">Validade</label>
                                <input type="text" id="cardExpiry" placeholder="MM/AA" required>
                            </div>
                            <div class="form-group">
                                <label for="cardCVC">CVC</label>
                                <input type="text" id="cardCVC" placeholder="123" maxlength="3" required>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="cardName">Nome no Cartão</label>
                            <input type="text" id="cardName" placeholder="Como aparece no cartão" required>
                        </div>
                    </div>
                `;
                break;
        }
        
        formsContainer.html(formHTML);
    }
    
    // Processar pagamento
    function processPayment() {
        if (!selectedPaymentMethod) {
            showNotification('Por favor, selecione um método de pagamento.', 'warning');
            return;
        }
        
        // Validar formulário
        if (!validatePaymentForm()) {
            return;
        }
        
        // Simular processamento
        showProcessingOverlay();
        
        // Simular delay de processamento
        setTimeout(() => {
            hideProcessingOverlay();
            
            // Simular sucesso (80% de chance) ou falha (20%)
            const success = Math.random() > 0.2;
            
            if (success) {
                completePaymentSuccess();
            } else {
                showPaymentError('Falha no processamento do pagamento. Tente novamente.');
            }
        }, 3000);
    }
    
    // Validar formulário de pagamento
    function validatePaymentForm() {
        switch(selectedPaymentMethod) {
            case 'mpesa':
                const mpesaPhone = $('#mpesaPhone').val();
                if (!mpesaPhone || mpesaPhone.length < 9) {
                    showNotification('Por favor, insira um número de telefone válido.', 'warning');
                    return false;
                }
                break;
                
            case 'emola':
                const emolaPhone = $('#emolaPhone').val();
                const emolaPIN = $('#emolaPIN').val();
                if (!emolaPhone || !emolaPIN || emolaPIN.length !== 4) {
                    showNotification('Por favor, preencha todos os campos corretamente.', 'warning');
                    return false;
                }
                break;
                
            case 'ebanking':
                const bankRef = $('#bankReference').val();
                if (!bankRef) {
                    showNotification('Por favor, insira uma referência para a transferência.', 'warning');
                    return false;
                }
                break;
                
            case 'credit_card':
                const cardNumber = $('#cardNumber').val();
                const cardExpiry = $('#cardExpiry').val();
                const cardCVC = $('#cardCVC').val();
                const cardName = $('#cardName').val();
                
                if (!cardNumber || !cardExpiry || !cardCVC || !cardName) {
                    showNotification('Por favor, preencha todos os campos do cartão.', 'warning');
                    return false;
                }
                
                // Validação simples do cartão
                if (cardNumber.replace(/\s/g, '').length !== 16) {
                    showNotification('Número do cartão inválido.', 'warning');
                    return false;
                }
                break;
        }
        
        return true;
    }
    
    // Mostrar overlay de processamento
    function showProcessingOverlay() {
        const overlayHTML = `
            <div id="processingOverlay" class="modal" style="background: rgba(0,0,0,0.8);">
                <div class="processing-container">
                    <div class="processing-spinner">
                        <i class="fas fa-circle-notch fa-spin"></i>
                    </div>
                    <h3>Processando Pagamento...</h3>
                    <p>Aguarde enquanto processamos sua transação.</p>
                    <p class="processing-details">Método: ${selectedPaymentMethod.toUpperCase()}</p>
                </div>
            </div>
        `;
        
        $('body').append(overlayHTML);
    }
    
    // Esconder overlay de processamento
    function hideProcessingOverlay() {
        $('#processingOverlay').remove();
    }
    
    // Completar pagamento com sucesso
    function completePaymentSuccess() {
        // Gerar número de pedido
        const orderNumber = 'FH' + Date.now().toString().slice(-8);
        
        // Ir para etapa de confirmação
        goToStep(3);
        
        // Mostrar confirmação de sucesso
        $('#orderNumber').text(orderNumber);
        $('#successConfirmation').show();
        $('#errorConfirmation').hide();
        
        // Configurar eventos da confirmação
        $('#viewOrderBtn').off('click').on('click', function() {
            viewOrderDetails(orderNumber);
        });
        
        $('#continueShoppingBtn').off('click').on('click', function() {
            continueShopping();
        });
        
        // Limpar carrinho
        checkoutCart = [];
        updateCartDisplay();
        
        // Salvar pedido no histórico
        saveOrderToHistory(orderNumber);
    }
    
    // Mostrar erro de pagamento
    function showPaymentError(message) {
        goToStep(3);
        
        $('#errorMessage').text(message);
        $('#successConfirmation').hide();
        $('#errorConfirmation').show();
        
        // Configurar eventos
        $('#tryAgainBtn').off('click').on('click', function() {
            goToStep(2);
        });
        
        $('#changePaymentBtn').off('click').on('click', function() {
            goToStep(2);
        });
    }
    
    // Salvar pedido no histórico
    function saveOrderToHistory(orderNumber) {
        const order = {
            id: orderNumber,
            date: new Date().toISOString(),
            items: [...checkoutCart],
            total: calculateSubtotal(),
            paymentMethod: selectedPaymentMethod,
            status: 'processing'
        };
        
        // Salvar no localStorage
        let orders = JSON.parse(localStorage.getItem('fashionhub_orders') || '[]');
        orders.push(order);
        localStorage.setItem('fashionhub_orders', JSON.stringify(orders));
    }
    
    // Ver detalhes do pedido
    function viewOrderDetails(orderNumber) {
        // Em produção, redirecionaria para página de detalhes
        showNotification(`Redirecionando para pedido ${orderNumber}...`, 'info');
        setTimeout(() => {
            $('#checkoutModal').fadeOut();
        }, 1000);
    }
    
    // Continuar comprando
    function continueShopping() {
        $('#checkoutModal').fadeOut();
        showNotification('Continue explorando nossos produtos!', 'success');
    }
    
    // Inicializar sistema de checkout
    initCheckoutSystem();
    
    // Exportar funções para uso global
    window.addToCart = addToCart;
    window.removeFromCart = removeFromCart;
    window.openCheckoutModal = openCheckoutModal;
});