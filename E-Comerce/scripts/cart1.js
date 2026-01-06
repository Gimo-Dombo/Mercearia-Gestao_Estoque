// scripts/cart.js - Sistema de Carrinho Avançado

class CartSystem {
    constructor() {
        this.cart = [];
        this.coupon = null;
        this.shipping = null;
        this.tax = null;
        this.init();
    }
    
    init() {
        this.loadCart();
        this.setupEventListeners();
        this.setupCartAutoSave();
        this.setupCartSync();
    }
    
    async loadCart() {
        try {
            const response = await Utils.apiRequest('cart/get.php');
            if (response.success) {
                this.cart = response.items || [];
                this.coupon = response.coupon || null;
                this.shipping = response.shipping || null;
                this.tax = response.tax || null;
                this.updateCartUI();
            }
        } catch (error) {
            console.error('Erro ao carregar carrinho:', error);
            // Tentar carregar do localStorage
            this.loadFromLocalStorage();
        }
    }
    
    loadFromLocalStorage() {
        const savedCart = Utils.getCartData();
        if (savedCart) {
            this.cart = savedCart;
            this.updateCartUI();
        }
    }
    
    saveToLocalStorage() {
        Utils.setCartData(this.cart);
    }
    
    setupEventListeners() {
        // Adicionar ao carrinho
        $(document).on('click', '.add-to-cart', (e) => {
            e.preventDefault();
            const productId = $(e.currentTarget).data('product');
            this.addToCart(productId);
        });
        
        // Remover do carrinho
        $(document).on('click', '.remove-from-cart', (e) => {
            e.preventDefault();
            const itemId = $(e.currentTarget).data('id');
            this.removeFromCart(itemId);
        });
        
        // Atualizar quantidade
        $(document).on('change', '.quantity-input', (e) => {
            const itemId = $(e.target).data('id');
            const quantity = parseInt($(e.target).val());
            this.updateQuantity(itemId, quantity);
        });
        
        $(document).on('click', '.quantity-btn', (e) => {
            const button = $(e.currentTarget);
            const itemId = button.data('id');
            const isPlus = button.hasClass('plus');
            this.adjustQuantity(itemId, isPlus ? 1 : -1);
        });
        
        // Aplicar cupom
        $('#applyCouponBtn').click(() => {
            this.applyCoupon();
        });
        
        // Limpar carrinho
        $('#clearCartBtn').click(() => {
            this.clearCart();
        });
        
        // Finalizar compra
        $('#checkoutBtn').click(() => {
            this.checkout();
        });
        
        // Carrinho rápido
        $(document).on('click', '.add-to-cart-quick', (e) => {
            const productId = $(e.currentTarget).data('product');
            this.addToCart(productId, true);
        });
    }
    
    setupCartAutoSave() {
        // Salvar automaticamente após alterações
        $(document).on('cart:updated', () => {
            this.saveCart();
        });
    }
    
    setupCartSync() {
        // Sincronizar carrinho entre abas
        window.addEventListener('storage', (e) => {
            if (e.key === 'cart_data') {
                this.loadFromLocalStorage();
            }
        });
        
        // Sincronizar com servidor periodicamente
        setInterval(() => {
            if (this.cart.length > 0) {
                this.syncWithServer();
            }
        }, 30000); // Sincronizar a cada 30 segundos
    }
    
    async syncWithServer() {
        if (!Utils.isAuthenticated()) return;
        
        try {
            await Utils.apiRequest('cart/sync.php', 'POST', {
                cart: this.cart
            });
        } catch (error) {
            console.error('Erro ao sincronizar carrinho:', error);
        }
    }
    
    async addToCart(productId, showNotification = true) {
        try {
            const response = await Utils.apiRequest('cart/add.php', 'POST', {
                product_id: productId,
                quantity: 1
            });
            
            if (response.success) {
                this.cart = response.items;
                
                if (showNotification) {
                    Utils.showToast('Produto adicionado ao carrinho!', 'success');
                    
                    // Mostrar carrinho rápido
                    this.showQuickCart();
                }
                
                this.updateCartUI();
                $(document).trigger('cart:updated');
            } else {
                Utils.showToast(response.message, 'error');
            }
        } catch (error) {
            Utils.showToast('Erro ao adicionar produto', 'error');
        }
    }
    
    async removeFromCart(itemId) {
        if (!confirm('Remover produto do carrinho?')) return;
        
        try {
            const response = await Utils.apiRequest('cart/remove.php', 'POST', {
                item_id: itemId
            });
            
            if (response.success) {
                this.cart = response.items;
                Utils.showToast('Produto removido do carrinho', 'info');
                this.updateCartUI();
                $(document).trigger('cart:updated');
            }
        } catch (error) {
            Utils.showToast('Erro ao remover produto', 'error');
        }
    }
    
    async updateQuantity(itemId, quantity) {
        if (quantity < 1) {
            this.removeFromCart(itemId);
            return;
        }
        
        try {
            const response = await Utils.apiRequest('cart/update.php', 'POST', {
                item_id: itemId,
                quantity: quantity
            });
            
            if (response.success) {
                this.cart = response.items;
                this.updateCartUI();
                $(document).trigger('cart:updated');
            }
        } catch (error) {
            Utils.showToast('Erro ao atualizar quantidade', 'error');
        }
    }
    
    async adjustQuantity(itemId, delta) {
        const item = this.cart.find(i => i.id == itemId);
        if (!item) return;
        
        const newQuantity = item.quantity + delta;
        if (newQuantity < 1) return;
        
        await this.updateQuantity(itemId, newQuantity);
    }
    
    async applyCoupon() {
        const code = $('#couponCode').val().trim();
        if (!code) {
            Utils.showToast('Digite um código de cupom', 'warning');
            return;
        }
        
        try {
            const response = await Utils.apiRequest('cart/apply-coupon.php', 'POST', {
                code: code
            });
            
            if (response.success) {
                this.coupon = response.coupon;
                Utils.showToast('Cupom aplicado com sucesso!', 'success');
                this.updateCartUI();
                $(document).trigger('cart:updated');
            } else {
                Utils.showToast(response.message, 'error');
            }
        } catch (error) {
            Utils.showToast('Erro ao aplicar cupom', 'error');
        }
    }
    
    async removeCoupon() {
        try {
            const response = await Utils.apiRequest('cart/remove-coupon.php', 'POST');
            
            if (response.success) {
                this.coupon = null;
                Utils.showToast('Cupom removido', 'info');
                this.updateCartUI();
                $(document).trigger('cart:updated');
            }
        } catch (error) {
            Utils.showToast('Erro ao remover cupom', 'error');
        }
    }
    
    async clearCart() {
        if (!confirm('Limpar todo o carrinho?')) return;
        
        try {
            const response = await Utils.apiRequest('cart/clear.php', 'POST');
            
            if (response.success) {
                this.cart = [];
                this.coupon = null;
                Utils.showToast('Carrinho limpo', 'info');
                this.updateCartUI();
                $(document).trigger('cart:updated');
            }
        } catch (error) {
            Utils.showToast('Erro ao limpar carrinho', 'error');
        }
    }
    
    async checkout() {
        if (this.cart.length === 0) {
            Utils.showToast('Seu carrinho está vazio', 'warning');
            return;
        }
        
        try {
            const response = await Utils.apiRequest('cart/checkout.php', 'POST', {
                coupon_code: this.coupon?.code
            });
            
            if (response.success) {
                window.location.href = 'checkout.php';
            } else {
                Utils.showToast(response.message, 'error');
            }
        } catch (error) {
            Utils.showToast('Erro ao finalizar compra', 'error');
        }
    }
    
    updateCartUI() {
        this.updateCartCount();
        this.updateCartItems();
        this.updateCartSummary();
        this.updateCartTotal();
    }
    
    updateCartCount() {
        const count = this.cart.reduce((total, item) => total + item.quantity, 0);
        $('#cartCount').text(count);
        
        if (count > 0) {
            $('#cartCount').addClass('has-items');
        } else {
            $('#cartCount').removeClass('has-items');
        }
    }
    
    updateCartItems() {
        const container = $('#cartItems');
        
        if (this.cart.length === 0) {
            container.html(`
                <div class="empty-cart">
                    <i class="fas fa-shopping-cart"></i>
                    <p>Seu carrinho está vazio</p>
                </div>
            `);
            return;
        }
        
        let html = '';
        this.cart.forEach(item => {
            const price = item.discount_price || item.price;
            const total = price * item.quantity;
            
            html += `
                <div class="cart-item" data-id="${item.id}">
                    <div class="item-image">
                        <img src="${item.image_url}" alt="${item.name}">
                    </div>
                    <div class="item-details">
                        <div class="item-header">
                            <h4>${item.name}</h4>
                            <button class="remove-from-cart" data-id="${item.id}">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                        
                        <div class="item-meta">
                            ${item.size ? `<span>Tamanho: ${item.size}</span>` : ''}
                            ${item.color ? `<span>Cor: ${item.color}</span>` : ''}
                            <span>Vendedor: ${item.store_name}</span>
                        </div>
                        
                        <div class="item-footer">
                            <div class="quantity-controls">
                                <button class="quantity-btn minus" data-id="${item.id}">
                                    <i class="fas fa-minus"></i>
                                </button>
                                <input type="number" class="quantity-input" 
                                       value="${item.quantity}" min="1" 
                                       max="${item.stock}" data-id="${item.id}">
                                <button class="quantity-btn plus" data-id="${item.id}">
                                    <i class="fas fa-plus"></i>
                                </button>
                            </div>
                            
                            <div class="item-pricing">
                                <div class="item-total">${Utils.formatPrice(total)}</div>
                                <div class="item-unit-price">
                                    ${Utils.formatPrice(price)} cada
                                </div>
                                ${item.discount_price ? `
                                    <div class="item-original-price">
                                        ${Utils.formatPrice(item.price)}
                                    </div>
                                ` : ''}
                            </div>
                        </div>
                    </div>
                </div>
            `;
        });
        
        container.html(html);
    }
    
    updateCartSummary() {
        const subtotal = this.calculateSubtotal();
        const discount = this.calculateDiscount();
        const shipping = this.calculateShipping(subtotal);
        const tax = this.calculateTax(subtotal - discount);
        const total = subtotal - discount + shipping + tax;
        
        $('#subtotal').text(Utils.formatPrice(subtotal));
        $('#discount').text(Utils.formatPrice(discount));
        $('#shipping').text(Utils.formatPrice(shipping));
        $('#tax').text(Utils.formatPrice(tax));
        $('#total').text(Utils.formatPrice(total));
        
        // Atualizar cupom
        if (this.coupon) {
            $('#couponCode').val(this.coupon.code);
            $('#couponMessage').html(`
                <span class="coupon-applied">
                    <i class="fas fa-check"></i> Cupom aplicado: ${this.coupon.code}
                    <button class="remove-coupon-btn">Remover</button>
                </span>
            `);
            
            $('.remove-coupon-btn').click(() => this.removeCoupon());
        } else {
            $('#couponMessage').empty();
        }
    }
    
    updateCartTotal() {
        const total = this.calculateTotal();
        $('.cart-total-amount').text(Utils.formatPrice(total));
    }
    
    calculateSubtotal() {
        return this.cart.reduce((total, item) => {
            const price = item.discount_price || item.price;
            return total + (price * item.quantity);
        }, 0);
    }
    
    calculateDiscount() {
        if (!this.coupon) return 0;
        
        const subtotal = this.calculateSubtotal();
        
        if (this.coupon.type === 'percentage') {
            return subtotal * (this.coupon.value / 100);
        } else if (this.coupon.type === 'fixed') {
            return Math.min(this.coupon.value, subtotal);
        }
        
        return 0;
    }
    
    calculateShipping(subtotal) {
        if (subtotal >= 50000) return 0; // Frete grátis acima de 50,000 Kz
        
        // Calcular baseado nos produtos
        let shipping = 0;
        this.cart.forEach(item => {
            shipping += (item.shipping_cost || 1500);
        });
        
        return shipping;
    }
    
    calculateTax(subtotal) {
        // 14% de IVA
        return subtotal * 0.14;
    }
    
    calculateTotal() {
        const subtotal = this.calculateSubtotal();
        const discount = this.calculateDiscount();
        const shipping = this.calculateShipping(subtotal);
        const tax = this.calculateTax(subtotal - discount);
        
        return subtotal - discount + shipping + tax;
    }
    
    showQuickCart() {
        const modal = $('#quickCartModal');
        const itemsContainer = $('#quickCartItems');
        const totalElement = $('#quickCartTotal');
        
        let html = '';
        let total = 0;
        
        this.cart.slice(-3).forEach(item => { // Últimos 3 itens
            const itemTotal = (item.discount_price || item.price) * item.quantity;
            total += itemTotal;
            
            html += `
                <div class="quick-cart-item">
                    <div class="item-image">
                        <img src="${item.image_url}" alt="${item.name}">
                    </div>
                    <div class="item-info">
                        <h5>${item.name}</h5>
                        <div class="item-meta">
                            <span>Quantidade: ${item.quantity}</span>
                            <span>${Utils.formatPrice(itemTotal)}</span>
                        </div>
                    </div>
                </div>
            `;
        });
        
        itemsContainer.html(html);
        totalElement.text(Utils.formatPrice(total));
        modal.fadeIn();
    }
    
    async saveCart() {
        if (Utils.isAuthenticated()) {
            try {
                await Utils.apiRequest('cart/save.php', 'POST', {
                    items: this.cart,
                    coupon: this.coupon
                });
            } catch (error) {
                console.error('Erro ao salvar carrinho no servidor:', error);
            }
        } else {
            this.saveToLocalStorage();
        }
    }
    
    // Recursos avançados
    setupCartAbandonment() {
        // Salvar carrinho abandonado
        $(window).on('beforeunload', () => {
            if (this.cart.length > 0) {
                this.saveAbandonedCart();
            }
        });
    }
    
    async saveAbandonedCart() {
        if (!Utils.isAuthenticated()) return;
        
        try {
            await Utils.apiRequest('cart/save-abandoned.php', 'POST', {
                cart: this.cart,
                url: window.location.href
            });
        } catch (error) {
            console.error('Erro ao salvar carrinho abandonado:', error);
        }
    }
    
    async loadAbandonedCart() {
        if (!Utils.isAuthenticated()) return;
        
        try {
            const response = await Utils.apiRequest('cart/get-abandoned.php');
            if (response.success && response.cart && response.cart.length > 0) {
                // Mostrar modal para recuperar carrinho
                this.showCartRecoveryModal(response.cart);
            }
        } catch (error) {
            console.error('Erro ao carregar carrinho abandonado:', error);
        }
    }
    
    showCartRecoveryModal(abandonedCart) {
        const modal = $('#cartRecoveryModal');
        const itemsList = $('#abandonedCartItems');
        
        let html = '';
        abandonedCart.forEach(item => {
            html += `
                <div class="abandoned-item">
                    <img src="${item.image_url}" alt="${item.name}">
                    <div>
                        <h5>${item.name}</h5>
                        <p>${Utils.formatPrice(item.price)} × ${item.quantity}</p>
                    </div>
                </div>
            `;
        });
        
        itemsList.html(html);
        modal.fadeIn();
    }
    
    async recoverAbandonedCart() {
        try {
            const response = await Utils.apiRequest('cart/recover.php', 'POST');
            if (response.success) {
                this.cart = response.items;
                this.updateCartUI();
                Utils.showToast('Carrinho recuperado com sucesso!', 'success');
                $('#cartRecoveryModal').fadeOut();
            }
        } catch (error) {
            Utils.showToast('Erro ao recuperar carrinho', 'error');
        }
    }
    
    // Comparação de preços
    async checkPriceDrops() {
        if (this.cart.length === 0) return;
        
        try {
            const productIds = this.cart.map(item => item.product_id);
            const response = await Utils.apiRequest('cart/check-prices.php', 'POST', {
                product_ids: productIds
            });
            
            if (response.success && response.price_drops.length > 0) {
                this.showPriceDropNotification(response.price_drops);
            }
        } catch (error) {
            console.error('Erro ao verificar quedas de preço:', error);
        }
    }
    
    showPriceDropNotification(priceDrops) {
        const notification = `
            <div class="price-drop-notification">
                <i class="fas fa-tag"></i>
                <div>
                    <strong>Queda de preço!</strong>
                    <p>${priceDrops.length} produto(s) no seu carrinho estão mais baratos!</p>
                </div>
                <button class="btn-small update-cart-prices">Atualizar</button>
            </div>
        `;
        
        $('body').append(notification);
        
        $('.update-cart-prices').click(() => {
            this.updateCartPrices(priceDrops);
            $('.price-drop-notification').remove();
        });
    }
    
    async updateCartPrices(priceDrops) {
        try {
            const response = await Utils.apiRequest('cart/update-prices.php', 'POST', {
                price_drops: priceDrops
            });
            
            if (response.success) {
                this.cart = response.items;
                this.updateCartUI();
                Utils.showToast('Preços atualizados com sucesso!', 'success');
            }
        } catch (error) {
            Utils.showToast('Erro ao atualizar preços', 'error');
        }
    }
    
    // Estimativa de entrega
    async calculateDeliveryEstimate() {
        if (this.cart.length === 0) return;
        
        try {
            const response = await Utils.apiRequest('cart/delivery-estimate.php', 'POST', {
                items: this.cart
            });
            
            if (response.success) {
                this.showDeliveryEstimate(response.estimate);
            }
        } catch (error) {
            console.error('Erro ao calcular entrega:', error);
        }
    }
    
    showDeliveryEstimate(estimate) {
        $('#deliveryEstimate').html(`
            <div class="delivery-estimate">
                <i class="fas fa-truck"></i>
                <div>
                    <strong>Entrega estimada:</strong>
                    <p>${estimate.date} (${estimate.days} dias úteis)</p>
                </div>
            </div>
        `);
    }
    
    // Carrinho compartilhável
    async createShareableCart() {
        try {
            const response = await Utils.apiRequest('cart/create-shareable.php', 'POST', {
                cart: this.cart
            });
            
            if (response.success) {
                this.showShareableCartLink(response.share_id);
            }
        } catch (error) {
            Utils.showToast('Erro ao criar carrinho compartilhável', 'error');
        }
    }
    
    showShareableCartLink(shareId) {
        const url = `${window.location.origin}/cart/shared/${shareId}`;
        
        $('#shareCartModal').find('.share-link').val(url);
        $('#shareCartModal').fadeIn();
    }
    
    async loadSharedCart(shareId) {
        try {
            const response = await Utils.apiRequest(`cart/shared/${shareId}`);
            if (response.success) {
                this.cart = response.items;
                this.updateCartUI();
                Utils.showToast('Carrinho compartilhado carregado!', 'success');
            }
        } catch (error) {
            Utils.showToast('Erro ao carregar carrinho compartilhado', 'error');
        }
    }
    
    // Carrinho múltiplo (salvar diferentes carrinhos)
    async saveCartAsList(name) {
        try {
            const response = await Utils.apiRequest('cart/save-list.php', 'POST', {
                name: name,
                items: this.cart
            });
            
            if (response.success) {
                Utils.showToast('Carrinho salvo como lista!', 'success');
            }
        } catch (error) {
            Utils.showToast('Erro ao salvar lista', 'error');
        }
    }
    
    async loadCartList(listId) {
        try {
            const response = await Utils.apiRequest(`cart/load-list.php?id=${listId}`);
            if (response.success) {
                this.cart = response.items;
                this.updateCartUI();
                Utils.showToast('Lista carregada com sucesso!', 'success');
            }
        } catch (error) {
            Utils.showToast('Erro ao carregar lista', 'error');
        }
    }
}

// Inicializar sistema de carrinho
$(document).ready(function() {
    window.cartSystem = new CartSystem();
});