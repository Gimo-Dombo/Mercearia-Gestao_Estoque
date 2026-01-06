// scripts/cart-manager.js
class CartManager {
    constructor() {
        this.cart = {
            items: [],
            total: 0,
            count: 0,
            cart_id: null
        };
        
        this.sessionId = this.getSessionId();
        this.init();
    }
    
    init() {
        this.loadCart();
        this.setupEventListeners();
    }
    
    getSessionId() {
        let sessionId = localStorage.getItem('cart_session_id');
        
        if (!sessionId) {
            sessionId = 'cart_' + Date.now() + '_' + Math.random().toString(36).substr(2, 9);
            localStorage.setItem('cart_session_id', sessionId);
        }
        
        return sessionId;
    }
    
    async loadCart() {
        try {
            const response = await this.makeRequest('GET', '../api/cart/cart.php');
            this.cart = response.data;
            this.updateCartUI();
            this.dispatchCartUpdate();
        } catch (error) {
            console.error('Erro ao carregar carrinho:', error);
        }
    }
    
    async addToCart(productId, quantity = 1) {
        try {
            const response = await this.makeRequest('POST', '../api/cart/cart.php', {
                product_id: productId,
                quantity: quantity
            });
            
            this.cart = response.data.cart;
            this.updateCartUI();
            this.dispatchCartUpdate();
            
            this.showNotification('Produto adicionado ao carrinho!', 'success');
            
            return response.data.cart;
        } catch (error) {
            console.error('Erro ao adicionar ao carrinho:', error);
            this.showNotification(error.message || 'Erro ao adicionar produto', 'error');
            throw error;
        }
    }
    
    async updateQuantity(productId, quantity) {
        try {
            const response = await this.makeRequest('PUT', '../api/cart/cart.php', {
                product_id: productId,
                quantity: quantity
            });
            
            this.cart = response.data.cart;
            this.updateCartUI();
            this.dispatchCartUpdate();
            
            return response.data.cart;
        } catch (error) {
            console.error('Erro ao atualizar quantidade:', error);
            this.showNotification(error.message || 'Erro ao atualizar quantidade', 'error');
            throw error;
        }
    }
    
    async removeFromCart(productId) {
        try {
            const response = await this.makeRequest('DELETE', `../api/cart/cart.php?product_id=${productId}`);
            
            this.cart = response.data.cart;
            this.updateCartUI();
            this.dispatchCartUpdate();
            
            this.showNotification('Produto removido do carrinho', 'info');
            
            return response.data.cart;
        } catch (error) {
            console.error('Erro ao remover do carrinho:', error);
            this.showNotification('Erro ao remover produto', 'error');
            throw error;
        }
    }
    
    async clearCart() {
        try {
            const response = await this.makeRequest('DELETE', '../api/cart/cart.php?clear=true');
            
            this.cart = {
                items: [],
                total: 0,
                count: 0,
                cart_id: null
            };
            
            this.updateCartUI();
            this.dispatchCartUpdate();
            
            this.showNotification('Carrinho limpo', 'info');
            
            return response.data;
        } catch (error) {
            console.error('Erro ao limpar carrinho:', error);
            this.showNotification('Erro ao limpar carrinho', 'error');
            throw error;
        }
    }
    
    async mergeWithUserCart(userToken) {
        try {
            const response = await this.makeRequest('POST', '../api/cart/cart.php', {
                action: 'merge'
            }, userToken);
            
            this.cart = response.data;
            this.updateCartUI();
            this.dispatchCartUpdate();
            
            return response.data;
        } catch (error) {
            console.error('Erro ao mesclar carrinhos:', error);
            throw error;
        }
    }
    
    updateCartUI() {
        // Atualizar contador no header
        const cartCountElements = document.querySelectorAll('.cart-count, .cart-count-badge');
        cartCountElements.forEach(el => {
            el.textContent = this.cart.count;
            el.style.display = this.cart.count > 0 ? 'inline-block' : 'none';
        });
        
        // Atualizar minicart se existir
        this.updateMiniCart();
        
        // Atualizar página do carrinho se estiver aberta
        this.updateCartPage();
    }
    
    updateMiniCart() {
        const miniCart = document.getElementById('miniCart');
        if (!miniCart) return;
        
        const itemsContainer = miniCart.querySelector('.cart-items');
        const totalElement = miniCart.querySelector('.cart-total');
        const emptyMessage = miniCart.querySelector('.empty-cart-message');
        const itemsList = miniCart.querySelector('.cart-items-list');
        
        if (this.cart.items.length === 0) {
            if (emptyMessage) emptyMessage.style.display = 'block';
            if (itemsList) itemsList.style.display = 'none';
            if (totalElement) totalElement.style.display = 'none';
            return;
        }
        
        if (emptyMessage) emptyMessage.style.display = 'none';
        if (itemsList) itemsList.style.display = 'block';
        if (totalElement) {
            totalElement.style.display = 'block';
            totalElement.textContent = `Total: ${this.cart.total.toFixed(2)} Kz`;
        }
        
        // Atualizar itens
        if (itemsContainer) {
            itemsContainer.innerHTML = '';
            
            this.cart.items.forEach(item => {
                const itemElement = document.createElement('div');
                itemElement.className = 'mini-cart-item';
                itemElement.innerHTML = `
                    <img src="${item.image || 'https://via.placeholder.com/60'}" alt="${item.name}">
                    <div class="item-info">
                        <h4>${item.name}</h4>
                        <p>${item.quantity} x ${item.price.toFixed(2)} Kz</p>
                        <p class="item-total">${item.item_total.toFixed(2)} Kz</p>
                    </div>
                    <button class="remove-item" data-id="${item.product_id}">
                        <i class="fas fa-times"></i>
                    </button>
                `;
                itemsContainer.appendChild(itemElement);
            });
        }
    }
    
    updateCartPage() {
        if (!document.getElementById('cartPage')) return;
        
        const itemsContainer = document.getElementById('cartItems');
        const subtotalElement = document.getElementById('cartSubtotal');
        const totalElement = document.getElementById('cartTotal');
        const emptyCartElement = document.getElementById('emptyCart');
        const cartContent = document.getElementById('cartContent');
        
        if (this.cart.items.length === 0) {
            if (emptyCartElement) emptyCartElement.style.display = 'block';
            if (cartContent) cartContent.style.display = 'none';
            return;
        }
        
        if (emptyCartElement) emptyCartElement.style.display = 'none';
        if (cartContent) cartContent.style.display = 'block';
        
        // Atualizar itens
        if (itemsContainer) {
            itemsContainer.innerHTML = '';
            
            this.cart.items.forEach(item => {
                const itemElement = document.createElement('div');
                itemElement.className = 'cart-item';
                itemElement.innerHTML = `
                    <div class="cart-item-image">
                        <img src="${item.image || 'https://via.placeholder.com/100'}" alt="${item.name}">
                    </div>
                    <div class="cart-item-details">
                        <h3><a href="../product/${item.slug}">${item.name}</a></h3>
                        <p class="seller">Vendedor: ${item.seller_name}</p>
                        <div class="item-price">${item.price.toFixed(2)} Kz</div>
                    </div>
                    <div class="cart-item-quantity">
                        <button class="quantity-btn minus" data-id="${item.product_id}">-</button>
                        <input type="number" value="${item.quantity}" min="1" max="${item.max_quantity}" 
                               data-id="${item.product_id}" class="quantity-input">
                        <button class="quantity-btn plus" data-id="${item.product_id}">+</button>
                    </div>
                    <div class="cart-item-total">
                        ${item.item_total.toFixed(2)} Kz
                    </div>
                    <div class="cart-item-actions">
                        <button class="btn-small btn-outline remove-item" data-id="${item.product_id}">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                `;
                itemsContainer.appendChild(itemElement);
            });
        }
        
        // Atualizar totais
        if (subtotalElement) {
            subtotalElement.textContent = this.cart.total.toFixed(2) + ' Kz';
        }
        
        if (totalElement) {
            totalElement.textContent = this.cart.total.toFixed(2) + ' Kz';
        }
    }
    
    setupEventListeners() {
        // Adicionar ao carrinho
        document.addEventListener('click', async (e) => {
            const addToCartBtn = e.target.closest('.add-to-cart');
            if (addToCartBtn) {
                e.preventDefault();
                const productId = addToCartBtn.dataset.id;
                const quantity = parseInt(addToCartBtn.dataset.quantity) || 1;
                
                // Mostrar loading
                const originalText = addToCartBtn.innerHTML;
                addToCartBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Adicionando...';
                addToCartBtn.disabled = true;
                
                try {
                    await this.addToCart(productId, quantity);
                } finally {
                    // Restaurar botão
                    addToCartBtn.innerHTML = originalText;
                    addToCartBtn.disabled = false;
                }
            }
        });
        
        // Remover item
        document.addEventListener('click', async (e) => {
            const removeBtn = e.target.closest('.remove-item');
            if (removeBtn) {
                e.preventDefault();
                const productId = removeBtn.dataset.id;
                await this.removeFromCart(productId);
            }
        });
        
        // Atualizar quantidade
        document.addEventListener('change', async (e) => {
            if (e.target.classList.contains('quantity-input')) {
                const productId = e.target.dataset.id;
                const quantity = parseInt(e.target.value);
                
                if (quantity > 0) {
                    await this.updateQuantity(productId, quantity);
                }
            }
        });
        
        // Botões de incremento/decremento
        document.addEventListener('click', async (e) => {
            const quantityBtn = e.target.closest('.quantity-btn');
            if (quantityBtn) {
                const productId = quantityBtn.dataset.id;
                const input = document.querySelector(`.quantity-input[data-id="${productId}"]`);
                
                if (!input) return;
                
                let quantity = parseInt(input.value);
                
                if (quantityBtn.classList.contains('plus')) {
                    quantity++;
                } else if (quantityBtn.classList.contains('minus')) {
                    quantity--;
                }
                
                if (quantity < 1) quantity = 1;
                
                input.value = quantity;
                await this.updateQuantity(productId, quantity);
            }
        });
        
        // Limpar carrinho
        document.addEventListener('click', async (e) => {
            if (e.target.id === 'clearCartBtn' || e.target.closest('#clearCartBtn')) {
                if (confirm('Tem certeza que deseja limpar o carrinho?')) {
                    await this.clearCart();
                }
            }
        });
    }
    
    dispatchCartUpdate() {
        const event = new CustomEvent('cartUpdated', { detail: this.cart });
        document.dispatchEvent(event);
    }
    
    showNotification(message, type = 'info') {
        // Implementar sistema de notificação
        console.log(`${type}: ${message}`);
    }
    
    async makeRequest(method, url, data = null, token = null) {
        const headers = {
            'Content-Type': 'application/json'
        };
        
        if (token) {
            headers['Authorization'] = `Bearer ${token}`;
        }
        
        const options = {
            method: method,
            headers: headers
        };
        
        if (data && (method === 'POST' || method === 'PUT')) {
            options.body = JSON.stringify(data);
        }
        
        const response = await fetch(url, options);
        const result = await response.json();
        
        if (!response.ok) {
            throw new Error(result.error || 'Erro na requisição');
        }
        
        return result;
    }
    
    // Métodos públicos
    getCart() {
        return this.cart;
    }
    
    getItemCount() {
        return this.cart.count;
    }
    
    getTotal() {
        return this.cart.total;
    }
    
    getItems() {
        return this.cart.items;
    }
    
    isEmpty() {
        return this.cart.items.length === 0;
    }
}

// Inicializar gerenciador de carrinho
let cartManager = null;

document.addEventListener('DOMContentLoaded', () => {
    cartManager = new CartManager();
    window.cartManager = cartManager;
});