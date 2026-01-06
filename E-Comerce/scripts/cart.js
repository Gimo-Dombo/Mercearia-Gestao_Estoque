/**
 * Shopping Cart System
 * Sistema de carrinho de compras com múltiplas lojas
 */

class CartSystem {
    constructor() {
        this.cart = this.loadCart();
        this.selectedCurrency = localStorage.getItem('preferredCurrency') || 'MZN';
        this.exchangeRates = {
            'MZN': 1,
            'USD': 64.5,
            'ZAR': 3.4,
            'EUR': 70.2
        };
        this.currencySymbols = {
            'MZN': 'MT',
            'USD': '$',
            'ZAR': 'R',
            'EUR': '€'
        };
        this.init();
    }

    init() {
        this.renderCart();
        this.setupEventListeners();
        this.updateCartCount();
        this.setupCurrency();
    }

    loadCart() {
        const savedCart = localStorage.getItem('cart');
        return savedCart ? JSON.parse(savedCart) : [];
    }

    saveCart() {
        localStorage.setItem('cart', JSON.stringify(this.cart));
        this.updateCartCount();
    }

    setupEventListeners() {
        // Quantidade
        document.addEventListener('click', (e) => {
            if (e.target.closest('.qty-btn')) {
                const button = e.target.closest('.qty-btn');
                const productId = parseInt(button.dataset.product);
                const action = button.classList.contains('minus') ? 'decrease' : 'increase';
                this.updateQuantity(productId, action);
            }
        });

        // Remover item
        document.addEventListener('click', (e) => {
            if (e.target.closest('.remove-item')) {
                const productId = parseInt(e.target.closest('.remove-item').dataset.product);
                this.removeItem(productId);
            }
        });

        // Wishlist
        document.addEventListener('click', (e) => {
            if (e.target.closest('.move-to-wishlist')) {
                const productId = parseInt(e.target.closest('.move-to-wishlist').dataset.product);
                this.moveToWishlist(productId);
            }
        });

        // Limpar carrinho
        document.getElementById('clearCart')?.addEventListener('click', () => {
            this.clearCart();
        });

        // Atualizar carrinho
        document.getElementById('updateCart')?.addEventListener('click', () => {
            this.updateAllQuantities();
        });

        // Checkout
        document.getElementById('checkoutBtn')?.addEventListener('click', () => {
            this.proceedToCheckout();
        });

        // Continuar comprando
        document.getElementById('continueShopping')?.addEventListener('click', () => {
            window.history.back();
        });

        // Modal do carrinho rápido
        document.addEventListener('click', (e) => {
            if (e.target.closest('.add-to-cart')) {
                const button = e.target.closest('.add-to-cart');
                const productId = parseInt(button.dataset.product);
                const quantity = parseInt(button.dataset.quantity) || 1;
                this.addToCart(productId, quantity);
            }
        });

        // Abrir carrinho
        document.querySelectorAll('.cart-btn').forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.preventDefault();
                this.openCartModal();
            });
        });

        // Fechar modal
        document.addEventListener('click', (e) => {
            if (e.target.closest('.close-cart') || e.target.id === 'cartModal') {
                this.closeCartModal();
            }
        });
    }

    setupCurrency() {
        // Atualizar quando moeda mudar
        document.addEventListener('currencyChanged', (e) => {
            this.selectedCurrency = e.detail.currency;
            this.renderCart();
        });

        // Alternar moeda
        document.getElementById('toggleCurrency')?.addEventListener('click', () => {
            const summary = document.querySelector('.cart-summary');
            summary.classList.toggle('show-mzn');
        });
    }

    addToCart(productId, quantity = 1) {
        // Buscar informações do produto
        const product = window.ProductsSystem?.products.find(p => p.id === productId);
        if (!product) {
            this.showToast('Produto não encontrado', 'error');
            return;
        }

        // Verificar stock
        if (product.stock < quantity) {
            this.showToast('Quantidade solicitada excede o stock disponível', 'error');
            return;
        }

        // Verificar se já está no carrinho
        const existingItem = this.cart.find(item => item.id === productId);
        
        if (existingItem) {
            // Atualizar quantidade
            const newQuantity = existingItem.quantity + quantity;
            if (newQuantity > product.stock) {
                this.showToast('Quantidade excede o stock disponível', 'error');
                return;
            }
            existingItem.quantity = newQuantity;
        } else {
            // Adicionar novo item
            this.cart.push({
                id: productId,
                productId: productId,
                name: product.name,
                price: product.price,
                originalPrice: product.originalPrice,
                currency: product.currency,
                quantity: quantity,
                image: product.thumbnail,
                sellerId: product.sellerId,
                sellerName: product.sellerName,
                maxQuantity: product.stock,
                specifications: product.specifications || {}
            });
        }

        this.saveCart();
        this.renderCart();
        this.showToast('Produto adicionado ao carrinho', 'success');
        this.openCartModal();
    }

    updateQuantity(productId, action) {
        const item = this.cart.find(item => item.id === productId);
        if (!item) return;

        if (action === 'increase') {
            if (item.quantity < item.maxQuantity) {
                item.quantity++;
            } else {
                this.showToast('Quantidade máxima atingida', 'warning');
                return;
            }
        } else if (action === 'decrease') {
            if (item.quantity > 1) {
                item.quantity--;
            } else {
                this.removeItem(productId);
                return;
            }
        }

        this.saveCart();
        this.renderCart();
    }

    updateAllQuantities() {
        const quantityInputs = document.querySelectorAll('.qty-input');
        let hasChanges = false;

        quantityInputs.forEach(input => {
            const productId = parseInt(input.dataset.product);
            const newQuantity = parseInt(input.value);
            const item = this.cart.find(item => item.id === productId);

            if (item && item.quantity !== newQuantity) {
                if (newQuantity > 0 && newQuantity <= item.maxQuantity) {
                    item.quantity = newQuantity;
                    hasChanges = true;
                } else if (newQuantity > item.maxQuantity) {
                    this.showToast(`Quantidade máxima para ${item.name} é ${item.maxQuantity}`, 'warning');
                }
            }
        });

        if (hasChanges) {
            this.saveCart();
            this.renderCart();
            this.showToast('Carrinho atualizado', 'success');
        }
    }

    removeItem(productId) {
        this.cart = this.cart.filter(item => item.id !== productId);
        this.saveCart();
        this.renderCart();
        this.showToast('Produto removido do carrinho', 'info');
    }

    moveToWishlist(productId) {
        const item = this.cart.find(item => item.id === productId);
        if (!item) return;

        // Adicionar à wishlist
        let wishlist = JSON.parse(localStorage.getItem('wishlist')) || [];
        if (!wishlist.includes(productId)) {
            wishlist.push(productId);
            localStorage.setItem('wishlist', JSON.stringify(wishlist));
        }

        // Remover do carrinho
        this.removeItem(productId);
        
        // Atualizar contador wishlist
        window.ProductsSystem?.updateWishlistCount();
        
        this.showToast('Produto movido para os favoritos', 'success');
    }

    clearCart() {
        if (this.cart.length === 0) return;

        if (confirm('Tem certeza que deseja esvaziar o carrinho?')) {
            this.cart = [];
            this.saveCart();
            this.renderCart();
            this.showToast('Carrinho esvaziado', 'info');
        }
    }

    renderCart() {
        const container = document.getElementById('cartItems');
        if (!container) return;

        if (this.cart.length === 0) {
            container.innerHTML = this.getEmptyCartHTML();
            this.updateSummary();
            return;
        }

        // Agrupar por vendedor
        const itemsBySeller = this.groupItemsBySeller();
        
        container.innerHTML = Object.entries(itemsBySeller).map(([sellerId, items]) => {
            const seller = items[0];
            return this.getSellerCartHTML(seller.sellerName, items);
        }).join('');

        this.updateSummary();
        this.setupCartEvents();
    }

    groupItemsBySeller() {
        const groups = {};
        
        this.cart.forEach(item => {
            if (!groups[item.sellerId]) {
                groups[item.sellerId] = [];
            }
            groups[item.sellerId].push(item);
        });

        return groups;
    }

    getSellerCartHTML(sellerName, items) {
        const itemsHTML = items.map(item => this.getCartItemHTML(item)).join('');
        const sellerTotal = this.calculateSellerTotal(items);
        
        return `
            <div class="seller-cart-section">
                <div class="seller-header">
                    <div class="seller-info">
                        <i class="fas fa-store"></i>
                        <h4>${sellerName}</h4>
                    </div>
                    <div class="seller-actions">
                        <button class="btn-text select-all" data-seller="${items[0].sellerId}">
                            <i class="far fa-square"></i>
                            Selecionar todos
                        </button>
                    </div>
                </div>
                <div class="cart-items">
                    ${itemsHTML}
                </div>
                <div class="seller-summary">
                    <div class="seller-total">
                        <span>Subtotal (${items.length} produtos):</span>
                        <span class="seller-total-price" data-price-mzn="${sellerTotal}">
                            ${this.formatPrice(sellerTotal, this.selectedCurrency)}
                        </span>
                    </div>
                </div>
            </div>
        `;
    }

    getCartItemHTML(item) {
        const product = window.ProductsSystem?.products.find(p => p.id === item.productId);
        const discount = item.originalPrice ? 
            Math.round(((item.originalPrice - item.price) / item.originalPrice) * 100) : 0;
        
        const itemTotal = item.price * item.quantity;
        const originalTotal = item.originalPrice ? item.originalPrice * item.quantity : null;

        return `
            <div class="cart-item" data-product="${item.id}">
                <div class="item-select">
                    <input type="checkbox" class="item-checkbox" data-product="${item.id}" checked>
                </div>
                <div class="item-image">
                    <img src="${item.image}" alt="${item.name}" loading="lazy">
                </div>
                <div class="item-details">
                    <div class="item-header">
                        <h4 class="item-title">
                            <a href="product.html?id=${item.productId}">${item.name}</a>
                        </h4>
                        <div class="item-actions">
                            <button class="btn-text move-to-wishlist" data-product="${item.id}" title="Mover para favoritos">
                                <i class="far fa-heart"></i>
                            </button>
                            <button class="btn-text remove-item" data-product="${item.id}" title="Remover">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    </div>
                    
                    ${product?.specifications ? `
                        <div class="item-specs">
                            ${Object.entries(product.specifications).slice(0, 2).map(([key, value]) => `
                                <span class="spec">${key}: ${value}</span>
                            `).join('')}
                        </div>
                    ` : ''}
                    
                    <div class="item-price-info">
                        <div class="item-price">
                            <span class="current-price" data-price-mzn="${item.price}">
                                ${this.formatPrice(item.price, this.selectedCurrency)}
                            </span>
                            ${item.originalPrice ? `
                                <span class="original-price">
                                    ${this.formatPrice(item.originalPrice, this.selectedCurrency)}
                                </span>
                                <span class="discount">-${discount}%</span>
                            ` : ''}
                        </div>
                        
                        <div class="item-quantity">
                            <button class="qty-btn minus" data-product="${item.id}">
                                <i class="fas fa-minus"></i>
                            </button>
                            <input type="number" 
                                   class="qty-input" 
                                   data-product="${item.id}" 
                                   value="${item.quantity}" 
                                   min="1" 
                                   max="${item.maxQuantity}">
                            <button class="qty-btn plus" data-product="${item.id}">
                                <i class="fas fa-plus"></i>
                            </button>
                        </div>
                        
                        <div class="item-total">
                            <span>Total:</span>
                            <span class="total-price" data-price-mzn="${itemTotal}">
                                ${this.formatPrice(itemTotal, this.selectedCurrency)}
                            </span>
                            ${originalTotal ? `
                                <span class="original-total">
                                    ${this.formatPrice(originalTotal, this.selectedCurrency)}
                                </span>
                            ` : ''}
                        </div>
                    </div>
                </div>
            </div>
        `;
    }

    getEmptyCartHTML() {
        return `
            <div class="empty-cart">
                <div class="empty-icon">
                    <i class="fas fa-shopping-cart"></i>
                </div>
                <h3>Seu carrinho está vazio</h3>
                <p>Adicione produtos ao carrinho para continuar</p>
                <div class="empty-actions">
                    <a href="index.html" class="btn btn-primary">
                        <i class="fas fa-home"></i>
                        Voltar à Loja
                    </a>
                    <a href="products.html" class="btn btn-outline">
                        <i class="fas fa-search"></i>
                        Explorar Produtos
                    </a>
                </div>
            </div>
        `;
    }

    updateSummary() {
        const selectedItems = this.cart; // Todos selecionados por padrão
        const subtotal = this.calculateSubtotal(selectedItems);
        const shipping = this.calculateShipping(selectedItems);
        const tax = this.calculateTax(subtotal);
        const total = subtotal + shipping + tax;
        const savings = this.calculateSavings(selectedItems);

        // Atualizar valores
        this.updateElement('cartSubtotal', subtotal);
        this.updateElement('cartShipping', shipping);
        this.updateElement('cartTax', tax);
        this.updateElement('cartTotal', total);
        this.updateElement('cartSavings', savings);

        // Atualizar contagem
        const itemCount = selectedItems.reduce((sum, item) => sum + item.quantity, 0);
        document.getElementById('itemCount')?.textContent = `${itemCount} ite${itemCount !== 1 ? 'ns' : 'm'}`;
    }

    calculateSubtotal(items) {
        return items.reduce((sum, item) => sum + (item.price * item.quantity), 0);
    }

    calculateShipping(items) {
        // Lógica de cálculo de frete simplificada
        const groups = this.groupItemsBySeller();
        const sellerCount = Object.keys(groups).length;
        return sellerCount * 250; // 250 MZN por vendedor
    }

    calculateTax(subtotal) {
        // IVA 17% em Moçambique
        return subtotal * 0.17;
    }

    calculateSavings(items) {
        return items.reduce((sum, item) => {
            if (item.originalPrice) {
                return sum + ((item.originalPrice - item.price) * item.quantity);
            }
            return sum;
        }, 0);
    }

    calculateSellerTotal(items) {
        return items.reduce((sum, item) => sum + (item.price * item.quantity), 0);
    }

    updateElement(elementId, amount) {
        const element = document.getElementById(elementId);
        if (!element) return;

        element.innerHTML = `
            <span class="current-price" data-price-mzn="${amount}">
                ${this.formatPrice(amount, this.selectedCurrency)}
            </span>
        `;

        // Adicionar valor em MZN se moeda diferente
        if (this.selectedCurrency !== 'MZN') {
            element.innerHTML += `
                <small class="original-price">MT ${this.formatPrice(amount)}</small>
            `;
        }
    }

    setupCartEvents() {
        // Selecionar/desselecionar itens
        document.querySelectorAll('.item-checkbox').forEach(checkbox => {
            checkbox.addEventListener('change', (e) => {
                const productId = parseInt(e.target.dataset.product);
                this.toggleItemSelection(productId, e.target.checked);
            });
        });

        // Selecionar todos de um vendedor
        document.querySelectorAll('.select-all').forEach(button => {
            button.addEventListener('click', (e) => {
                const sellerId = parseInt(e.target.closest('.select-all').dataset.seller);
                this.toggleSellerSelection(sellerId);
            });
        });

        // Alterar quantidade via input
        document.querySelectorAll('.qty-input').forEach(input => {
            input.addEventListener('change', (e) => {
                const productId = parseInt(e.target.dataset.product);
                const newQuantity = parseInt(e.target.value);
                const item = this.cart.find(item => item.id === productId);
                
                if (item && newQuantity > 0 && newQuantity <= item.maxQuantity) {
                    item.quantity = newQuantity;
                    this.saveCart();
                    this.renderCart();
                } else {
                    e.target.value = item.quantity;
                }
            });
        });

        // Input quantity validation
        document.querySelectorAll('.qty-input').forEach(input => {
            input.addEventListener('blur', (e) => {
                const value = parseInt(e.target.value);
                const max = parseInt(e.target.max);
                const min = parseInt(e.target.min);
                
                if (isNaN(value) || value < min) {
                    e.target.value = min;
                } else if (value > max) {
                    e.target.value = max;
                    this.showToast('Quantidade máxima atingida', 'warning');
                }
            });
        });
    }

    toggleItemSelection(productId, selected) {
        const item = this.cart.find(item => item.id === productId);
        if (item) {
            item.selected = selected;
            this.saveCart();
            this.updateSummary();
        }
    }

    toggleSellerSelection(sellerId) {
        const sellerItems = this.cart.filter(item => item.sellerId === sellerId);
        const allSelected = sellerItems.every(item => item.selected);
        
        sellerItems.forEach(item => {
            item.selected = !allSelected;
        });

        this.saveCart();
        this.renderCart();
        this.updateSummary();
    }

    proceedToCheckout() {
        if (this.cart.length === 0) {
            this.showToast('Adicione produtos ao carrinho antes de finalizar', 'warning');
            return;
        }

        // Verificar se usuário está logado
        const user = JSON.parse(localStorage.getItem('xhalunga_user'));
        if (!user) {
            this.showToast('Faça login para continuar com a compra', 'warning');
            window.XhalungaApp?.showAuthModal('login');
            return;
        }

        // Salvar carrinho para checkout
        localStorage.setItem('checkoutCart', JSON.stringify(this.cart));
        
        // Redirecionar para checkout
        window.location.href = 'checkout.html';
    }

    openCartModal() {
        const modal = document.getElementById('cartModal');
        if (modal) {
            modal.classList.add('active');
            document.body.style.overflow = 'hidden';
            this.renderCart();
        }
    }

    closeCartModal() {
        const modal = document.getElementById('cartModal');
        if (modal) {
            modal.classList.remove('active');
            document.body.style.overflow = '';
        }
    }

    updateCartCount() {
        const totalItems = this.cart.reduce((sum, item) => sum + item.quantity, 0);
        const countElements = document.querySelectorAll('.cart-count');
        
        countElements.forEach(el => {
            el.textContent = totalItems;
            el.style.display = totalItems > 0 ? 'flex' : 'none';
        });
    }

    formatPrice(price, currency = null) {
        const targetCurrency = currency || this.selectedCurrency;
        const rate = this.exchangeRates[targetCurrency] || 1;
        const symbol = this.currencySymbols[targetCurrency] || 'MT';
        const convertedPrice = price / rate;
        
        return `${symbol} ${convertedPrice.toLocaleString('pt-MZ', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        })}`;
    }

    convertPrice(price, toCurrency = 'MZN') {
        const rate = this.exchangeRates[toCurrency] || 1;
        return price / rate;
    }

    showToast(message, type = 'info') {
        const toast = document.createElement('div');
        toast.className = `toast toast-${type}`;
        toast.innerHTML = `
            <div class="toast-content">
                <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'exclamation-circle' : 'info-circle'}"></i>
                <span>${message}</span>
            </div>
            <button class="toast-close">&times;</button>
        `;

        const container = document.getElementById('toastContainer') || this.createToastContainer();
        container.appendChild(toast);

        setTimeout(() => {
            toast.classList.add('fade-out');
            setTimeout(() => toast.remove(), 300);
        }, 5000);

        const closeBtn = toast.querySelector('.toast-close');
        closeBtn.addEventListener('click', () => toast.remove());
    }

    createToastContainer() {
        const container = document.createElement('div');
        container.id = 'toastContainer';
        container.className = 'toast-container';
        document.body.appendChild(container);
        return container;
    }

    getCartSummary() {
        return {
            items: this.cart,
            subtotal: this.calculateSubtotal(this.cart),
            shipping: this.calculateShipping(this.cart),
            tax: this.calculateTax(this.calculateSubtotal(this.cart)),
            total: this.calculateSubtotal(this.cart) + 
                  this.calculateShipping(this.cart) + 
                  this.calculateTax(this.calculateSubtotal(this.cart)),
            itemCount: this.cart.reduce((sum, item) => sum + item.quantity, 0),
            sellerCount: new Set(this.cart.map(item => item.sellerId)).size
        };
    }

    // Métodos para API externa
    async syncWithServer() {
        try {
            const user = JSON.parse(localStorage.getItem('xhalunga_user'));
            if (!user) return;

            // Simulação de sync com servidor
            const response = await fetch('/api/cart/sync', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Authorization': `Bearer ${user.token}`
                },
                body: JSON.stringify({
                    cart: this.cart,
                    userId: user.id
                })
            });

            if (response.ok) {
                const data = await response.json();
                if (data.cart) {
                    this.cart = data.cart;
                    this.saveCart();
                    this.renderCart();
                }
            }
        } catch (error) {
            console.error('Error syncing cart:', error);
        }
    }

    // Exportar carrinho para PDF
    async exportToPDF() {
        // Implementação simplificada
        const summary = this.getCartSummary();
        const content = `
            Carrinho de Compras - Xhalunga Inc.
            Data: ${new Date().toLocaleDateString('pt-MZ')}
            
            Itens (${summary.itemCount}):
            ${this.cart.map(item => `
                - ${item.name}
                  Quantidade: ${item.quantity}
                  Preço unitário: MT ${item.price}
                  Total: MT ${item.price * item.quantity}
            `).join('\n')}
            
            Resumo:
            Subtotal: MT ${summary.subtotal}
            Frete: MT ${summary.shipping}
            IVA (17%): MT ${summary.tax}
            Total: MT ${summary.total}
        `;

        // Criar e baixar arquivo
        const blob = new Blob([content], { type: 'text/plain' });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = `carrinho-${Date.now()}.txt`;
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        URL.revokeObjectURL(url);
    }
}

// Initialize when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    if (document.getElementById('cartItems') || document.querySelector('.cart-count')) {
        window.CartSystem = new CartSystem();
    }
});

// Export for use in other modules
if (typeof module !== 'undefined' && module.exports) {
    module.exports = CartSystem;
}