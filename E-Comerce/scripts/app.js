// scripts/app.js
class FashionHubApp {
    constructor() {
        this.initializeComponents();
        this.setupEventListeners();
        this.init();
    }
    
    init() {
        this.checkAuth();
        this.loadCartCount();
        this.loadWishlistCount();
        this.loadNotificationCount();
        this.setupLiveStreams();
        this.setupQuickView();
        this.setupSearch();
    }
    
    initializeComponents() {
        // Inicializar Swiper
        if (typeof Swiper !== 'undefined') {
            this.swiper = new Swiper('.hero-swiper', {
                slidesPerView: 1,
                spaceBetween: 0,
                loop: true,
                autoplay: {
                    delay: 5000,
                    disableOnInteraction: false,
                },
                pagination: {
                    el: '.swiper-pagination',
                    clickable: true,
                },
                navigation: {
                    nextEl: '.swiper-button-next',
                    prevEl: '.swiper-button-prev',
                },
                effect: 'fade',
                fadeEffect: {
                    crossFade: true
                }
            });
        }
        
        // Inicializar contador
        this.initCountdown();
        
        // Inicializar botão voltar ao topo
        this.initBackToTop();
    }
    
    setupEventListeners() {
        // Pesquisa
        $('#searchBtn').click(() => this.handleSearch());
        $('#searchInput').on('keypress', (e) => {
            if (e.which === 13) this.handleSearch();
        });
        
        // Carrinho rápido
        $(document).on('click', '.add-to-cart', (e) => this.handleAddToCart(e));
        $(document).on('click', '.buy-now', (e) => this.handleBuyNow(e));
        
        // Wishlist
        $(document).on('click', '.wishlist-btn', (e) => this.handleWishlist(e));
        
        // Visualização rápida
        $(document).on('click', '.quick-view-btn', (e) => this.handleQuickView(e));
        
        // Seguir loja
        $(document).on('click', '.follow-store-btn', (e) => this.handleFollowStore(e));
        
        // Menu mobile
        $('#mobileMenuToggle').click(() => this.toggleMobileMenu());
        $('#closeMobileNav').click(() => this.closeMobileMenu());
        
        // Notificações
        $(document).on('click', '#notificationBtn', () => this.showNotifications());
    }
    
    checkAuth() {
        const token = Utils.getAuthToken();
        if (token) {
            this.updateUserMenu();
        }
    }
    
    updateUserMenu() {
        const userData = Utils.getUserData();
        if (userData) {
            $('#loginBtn, #registerBtn').hide();
            $('#userMenu').show();
            
            $('#userDisplayName').text(userData.name || 'Usuário');
            $('#userEmail').text(userData.email || '');
            
            const avatarUrl = userData.avatar || 
                `https://ui-avatars.com/api/?name=${encodeURIComponent(userData.name)}&background=ff6b6b&color=fff`;
            $('#userAvatar img').attr('src', avatarUrl);
        }
    }
    
    async loadCartCount() {
        try {
            const response = await Utils.apiRequest('cart/count.php');
            if (response.success) {
                $('#cartCount').text(response.count);
                if (response.count > 0) {
                    $('#cartCount').addClass('has-items');
                }
            }
        } catch (error) {
            console.error('Erro ao carregar contador do carrinho:', error);
        }
    }
    
    async loadWishlistCount() {
        try {
            const response = await Utils.apiRequest('wishlist/count.php');
            if (response.success) {
                $('#wishlistCount').text(response.count);
                if (response.count > 0) {
                    $('#wishlistCount').addClass('has-items');
                }
            }
        } catch (error) {
            console.error('Erro ao carregar contador da wishlist:', error);
        }
    }
    
    async loadNotificationCount() {
        try {
            const response = await Utils.apiRequest('notifications/count.php');
            if (response.success) {
                $('#notificationCount').text(response.count);
                if (response.count > 0) {
                    $('#notificationCount').addClass('has-items');
                }
            }
        } catch (error) {
            console.error('Erro ao carregar contador de notificações:', error);
        }
    }
    
    handleSearch() {
        const query = $('#searchInput').val().trim();
        if (query) {
            window.location.href = `products.php?search=${encodeURIComponent(query)}`;
        }
    }
    
    async handleAddToCart(e) {
        e.preventDefault();
        e.stopPropagation();
        
        const button = $(e.currentTarget);
        const productId = button.data('product');
        
        try {
            const response = await Utils.apiRequest('cart/add.php', 'POST', {
                product_id: productId,
                quantity: 1
            });
            
            if (response.success) {
                Utils.showToast('Produto adicionado ao carrinho!', 'success');
                this.loadCartCount();
                
                // Atualizar badge
                const count = parseInt($('#cartCount').text()) + 1;
                $('#cartCount').text(count).addClass('has-items');
                
                // Mostrar modal rápido do carrinho
                if (response.cart_items) {
                    this.showQuickCart(response.cart_items);
                }
            } else {
                Utils.showToast(response.message, 'error');
            }
        } catch (error) {
            Utils.showToast('Erro ao adicionar ao carrinho', 'error');
        }
    }
    
    async handleBuyNow(e) {
        e.preventDefault();
        e.stopPropagation();
        
        const button = $(e.currentTarget);
        const productId = button.data('product');
        
        try {
            const response = await Utils.apiRequest('cart/add.php', 'POST', {
                product_id: productId,
                quantity: 1
            });
            
            if (response.success) {
                window.location.href = 'checkout.php';
            } else {
                Utils.showToast(response.message, 'error');
            }
        } catch (error) {
            Utils.showToast('Erro ao processar compra', 'error');
        }
    }
    
    async handleWishlist(e) {
        e.preventDefault();
        e.stopPropagation();
        
        const button = $(e.currentTarget);
        const productId = button.data('product');
        const isActive = button.hasClass('active');
        
        try {
            const response = await Utils.apiRequest(
                isActive ? 'wishlist/remove.php' : 'wishlist/add.php',
                'POST',
                { product_id: productId }
            );
            
            if (response.success) {
                button.toggleClass('active');
                this.loadWishlistCount();
                
                const message = isActive ? 'Removido dos favoritos' : 'Adicionado aos favoritos';
                Utils.showToast(message, 'success');
            }
        } catch (error) {
            Utils.showToast('Erro ao atualizar favoritos', 'error');
        }
    }
    
    async handleQuickView(e) {
        e.preventDefault();
        e.stopPropagation();
        
        const button = $(e.currentTarget);
        const productId = button.data('id');
        
        try {
            const response = await Utils.apiRequest(`products/details.php?id=${productId}`);
            if (response.success) {
                this.showQuickView(response.product);
            }
        } catch (error) {
            Utils.showToast('Erro ao carregar produto', 'error');
        }
    }
    
    async handleFollowStore(e) {
        e.preventDefault();
        e.stopPropagation();
        
        const button = $(e.currentTarget);
        const storeId = button.data('store');
        const isFollowing = button.text().includes('Seguindo');
        
        try {
            const response = await Utils.apiRequest(
                isFollowing ? 'stores/unfollow.php' : 'stores/follow.php',
                'POST',
                { store_id: storeId }
            );
            
            if (response.success) {
                if (isFollowing) {
                    button.html('<i class="fas fa-plus"></i> Seguir');
                    Utils.showToast('Loja removida dos seguidos', 'info');
                } else {
                    button.html('<i class="fas fa-check"></i> Seguindo');
                    Utils.showToast('Loja adicionada aos seguidos', 'success');
                }
            }
        } catch (error) {
            Utils.showToast('Erro ao atualizar seguimento', 'error');
        }
    }
    
    showQuickView(product) {
        const modal = $('#quickViewModal');
        const content = $('#quickViewContent');
        
        const html = `
            <div class="quick-view-grid">
                <div class="quick-view-images">
                    <div class="main-image">
                        <img src="${product.main_image || 'https://via.placeholder.com/400'}" 
                             alt="${product.name}">
                    </div>
                    <div class="thumbnails">
                        ${product.images && product.images.slice(0, 4).map(img => `
                            <img src="${img}" alt="Thumbnail">
                        `).join('')}
                    </div>
                </div>
                
                <div class="quick-view-info">
                    <h2>${product.name}</h2>
                    
                    <div class="quick-view-meta">
                        <div class="store-info">
                            <span>Vendido por:</span>
                            <a href="store.php?slug=${product.store_slug}">${product.store_name}</a>
                        </div>
                        
                        <div class="rating-info">
                            <div class="stars">
                                ${this.generateStars(product.rating)}
                            </div>
                            <span>(${product.review_count} avaliações)</span>
                        </div>
                    </div>
                    
                    <div class="quick-view-price">
                        ${product.discount_price ? `
                            <span class="original-price">${Utils.formatPrice(product.price)}</span>
                            <span class="discount-price">${Utils.formatPrice(product.discount_price)}</span>
                            <span class="discount-percentage">-${product.discount_percentage}%</span>
                        ` : `
                            <span class="current-price">${Utils.formatPrice(product.price)}</span>
                        `}
                    </div>
                    
                    <div class="quick-view-description">
                        <h4>Descrição</h4>
                        <p>${product.description || 'Sem descrição disponível.'}</p>
                    </div>
                    
                    <div class="quick-view-options">
                        <div class="option-group">
                            <label>Tamanho:</label>
                            <div class="size-options">
                                ${product.sizes && product.sizes.map(size => `
                                    <button class="size-option" data-size="${size}">${size}</button>
                                `).join('')}
                            </div>
                        </div>
                        
                        <div class="option-group">
                            <label>Cor:</label>
                            <div class="color-options">
                                ${product.colors && product.colors.map(color => `
                                    <button class="color-option" 
                                            data-color="${color}" 
                                            style="background-color: ${color}" 
                                            title="${color}"></button>
                                `).join('')}
                            </div>
                        </div>
                        
                        <div class="option-group">
                            <label>Quantidade:</label>
                            <div class="quantity-selector">
                                <button class="quantity-btn minus"><i class="fas fa-minus"></i></button>
                                <input type="number" value="1" min="1" max="${product.stock}">
                                <button class="quantity-btn plus"><i class="fas fa-plus"></i></button>
                                <span class="stock-info">${product.stock} disponíveis</span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="quick-view-actions">
                        <button class="btn-outline add-to-cart-quick" data-product="${product.id}">
                            <i class="fas fa-shopping-cart"></i> Adicionar ao Carrinho
                        </button>
                        <button class="btn-primary buy-now-quick" data-product="${product.id}">
                            Comprar Agora
                        </button>
                        <button class="wishlist-btn-quick ${product.in_wishlist ? 'active' : ''}" 
                                data-product="${product.id}">
                            <i class="fas fa-heart"></i>
                        </button>
                    </div>
                    
                    <div class="quick-view-shipping">
                        <h4><i class="fas fa-truck"></i> Entrega</h4>
                        <p>• Entrega em 2-5 dias úteis</p>
                        <p>• Frete grátis acima de 50,000 Kz</p>
                        <p>• Devolução gratuita em 30 dias</p>
                    </div>
                </div>
            </div>
        `;
        
        content.html(html);
        modal.fadeIn();
    }
    
    showQuickCart(items) {
        const modal = $('#quickCartModal');
        const container = $('#quickCartItems');
        const total = $('#quickCartTotal');
        
        let html = '';
        let subtotal = 0;
        
        items.forEach(item => {
            const price = item.discount_price || item.price;
            const itemTotal = price * item.quantity;
            subtotal += itemTotal;
            
            html += `
                <div class="quick-cart-item">
                    <div class="item-image">
                        <img src="${item.image_url || 'https://via.placeholder.com/60'}" 
                             alt="${item.name}">
                    </div>
                    <div class="item-info">
                        <h4>${item.name}</h4>
                        <div class="item-meta">
                            <span>Tamanho: ${item.size || 'Único'}</span>
                            <span>Quantidade: ${item.quantity}</span>
                        </div>
                        <div class="item-price">
                            ${Utils.formatPrice(itemTotal)}
                        </div>
                    </div>
                </div>
            `;
        });
        
        container.html(html);
        total.text(Utils.formatPrice(subtotal));
        modal.fadeIn();
    }
    
    showNotifications() {
        const modal = $('#notificationsModal');
        const list = $('#notificationsList');
        
        // Carregar notificações
        this.loadNotifications().then(notifications => {
            let html = '';
            
            if (notifications.length === 0) {
                html = '<div class="no-notifications">Nenhuma notificação</div>';
            } else {
                notifications.forEach(notification => {
                    html += `
                        <div class="notification-item ${notification.is_read ? 'read' : 'unread'}">
                            <div class="notification-icon">
                                <i class="fas ${this.getNotificationIcon(notification.type)}"></i>
                            </div>
                            <div class="notification-content">
                                <h4>${notification.title}</h4>
                                <p>${notification.message}</p>
                                <span class="notification-time">${Utils.timeAgo(notification.created_at)}</span>
                            </div>
                            ${!notification.is_read ? '<div class="unread-dot"></div>' : ''}
                        </div>
                    `;
                });
            }
            
            list.html(html);
            modal.fadeIn();
        });
    }
    
    async loadNotifications() {
        try {
            const response = await Utils.apiRequest('notifications/list.php');
            return response.success ? response.notifications : [];
        } catch (error) {
            return [];
        }
    }
    
    getNotificationIcon(type) {
        const icons = {
            'order': 'fa-shopping-bag',
            'promotion': 'fa-tag',
            'message': 'fa-envelope',
            'system': 'fa-cog',
            'warning': 'fa-exclamation-triangle',
            'success': 'fa-check-circle'
        };
        return icons[type] || 'fa-bell';
    }
    
    generateStars(rating) {
        let stars = '';
        const fullStars = Math.floor(rating);
        const hasHalfStar = rating % 1 >= 0.5;
        
        for (let i = 1; i <= 5; i++) {
            if (i <= fullStars) {
                stars += '<i class="fas fa-star filled"></i>';
            } else if (i === fullStars + 1 && hasHalfStar) {
                stars += '<i class="fas fa-star-half-alt"></i>';
            } else {
                stars += '<i class="fas fa-star"></i>';
            }
        }
        
        return stars;
    }
    
    initCountdown() {
        const endTime = new Date();
        endTime.setHours(endTime.getHours() + 12); // 12 horas a partir de agora
        
        const updateCountdown = () => {
            const now = new Date();
            const diff = endTime - now;
            
            if (diff <= 0) {
                $('#flashSaleCountdown').html('<span class="expired">Oferta expirada</span>');
                return;
            }
            
            const hours = Math.floor(diff / (1000 * 60 * 60));
            const minutes = Math.floor((diff % (1000 * 60 * 60)) / (1000 * 60));
            const seconds = Math.floor((diff % (1000 * 60)) / 1000);
            
            $('#countdownHours').text(hours.toString().padStart(2, '0'));
            $('#countdownMinutes').text(minutes.toString().padStart(2, '0'));
            $('#countdownSeconds').text(seconds.toString().padStart(2, '0'));
        };
        
        updateCountdown();
        setInterval(updateCountdown, 1000);
    }
    
    initBackToTop() {
        const $backToTop = $('#backToTop');
        
        $(window).scroll(() => {
            if ($(window).scrollTop() > 300) {
                $backToTop.addClass('visible');
            } else {
                $backToTop.removeClass('visible');
            }
        });
        
        $backToTop.click(() => {
            $('html, body').animate({ scrollTop: 0 }, 500);
        });
    }
    
    toggleMobileMenu() {
        $('#mobileNav').toggleClass('open');
    }
    
    closeMobileMenu() {
        $('#mobileNav').removeClass('open');
    }
    
    setupLiveStreams() {
        // Carregar streams ativos
        this.loadLiveStreams().then(streams => {
            const container = $('#streamsContainer');
            let html = '';
            
            streams.forEach(stream => {
                html += `
                    <div class="stream-card" data-stream="${stream.id}">
                        <div class="stream-thumbnail">
                            <img src="${stream.thumbnail}" alt="${stream.title}">
                            <span class="live-badge">LIVE</span>
                            <div class="viewer-count">
                                <i class="fas fa-eye"></i> ${stream.viewers}
                            </div>
                        </div>
                        <div class="stream-info">
                            <div class="streamer-info">
                                <img src="${stream.avatar}" alt="${stream.streamer_name}">
                                <div>
                                    <h4 class="stream-title">${stream.title}</h4>
                                    <p class="streamer-name">${stream.streamer_name}</p>
                                </div>
                            </div>
                            <div class="stream-stats">
                                <span><i class="fas fa-shopping-bag"></i> ${stream.products_count} produtos</span>
                                <span><i class="fas fa-comments"></i> ${stream.chat_messages}</span>
                            </div>
                            <button class="btn-primary watch-stream-btn" data-stream="${stream.id}">
                                Assistir
                            </button>
                        </div>
                    </div>
                `;
            });
            
            container.html(html);
        });
    }
    
    async loadLiveStreams() {
        try {
            const response = await Utils.apiRequest('live/streams.php');
            return response.success ? response.streams : [];
        } catch (error) {
            return [];
        }
    }
    
    setupQuickView() {
        // Fechar modal ao clicar fora
        $(document).on('click', '.modal', function(e) {
            if (e.target === this) {
                $(this).fadeOut();
            }
        });
        
        // Fechar modal com ESC
        $(document).keyup(function(e) {
            if (e.key === 'Escape') {
                $('.modal').fadeOut();
            }
        });
    }
    
    setupSearch() {
        let searchTimeout;
        
        $('#searchInput').on('input', function() {
            clearTimeout(searchTimeout);
            const query = $(this).val().trim();
            
            if (query.length < 2) {
                $('#searchSuggestions').hide();
                return;
            }
            
            searchTimeout = setTimeout(() => {
                this.searchProducts(query);
            }, 300);
        });
        
        $('#searchInput').on('focus', function() {
            if ($(this).val().trim().length >= 2) {
                $('#searchSuggestions').show();
            }
        });
        
        $(document).on('click', function(e) {
            if (!$(e.target).closest('.search-bar').length) {
                $('#searchSuggestions').hide();
            }
        });
    }
    
    async searchProducts(query) {
        try {
            const response = await Utils.apiRequest(`products/search.php?q=${encodeURIComponent(query)}&limit=5`);
            
            if (response.success) {
                const suggestions = $('#searchSuggestions');
                suggestions.empty();
                
                if (response.products.length === 0) {
                    suggestions.html('<div class="no-results">Nenhum produto encontrado</div>');
                } else {
                    response.products.forEach(product => {
                        suggestions.append(`
                            <a href="product-details.php?id=${product.id}" class="search-suggestion">
                                <img src="${product.image_url}" alt="${product.name}">
                                <div>
                                    <h4>${product.name}</h4>
                                    <p>${Utils.formatPrice(product.price)}</p>
                                </div>
                            </a>
                        `);
                    });
                }
                
                suggestions.show();
            }
        } catch (error) {
            console.error('Erro na busca:', error);
        }
    }
    
    // Carregar produtos em destaque
    async loadTrendingProducts() {
        try {
            const response = await Utils.apiRequest('products/trending.php?limit=8');
            if (response.success) {
                this.displayProducts('#trendingProducts', response.products);
            }
        } catch (error) {
            console.error('Erro ao carregar produtos em alta:', error);
        }
    }
    
    // Carregar produtos em oferta
    async loadFlashSaleProducts() {
        try {
            const response = await Utils.apiRequest('products/flash-sale.php?limit=4');
            if (response.success) {
                this.displayProducts('#flashSaleProducts', response.products);
            }
        } catch (error) {
            console.error('Erro ao carregar ofertas:', error);
        }
    }
    
    // Carregar lojas em destaque
    async loadTopSellers() {
        try {
            const response = await Utils.apiRequest('stores/top.php?limit=6');
            if (response.success) {
                this.displayStores('#topSellersContainer', response.stores);
            }
        } catch (error) {
            console.error('Erro ao carregar lojas:', error);
        }
    }
    
    displayProducts(selector, products) {
        const container = $(selector);
        let html = '';
        
        products.forEach(product => {
            html += `
                <div class="product-card">
                    <!-- Template do produto -->
                </div>
            `;
        });
        
        container.html(html);
    }
    
    displayStores(selector, stores) {
        const container = $(selector);
        let html = '';
        
        stores.forEach(store => {
            html += `
                <div class="seller-card">
                    <!-- Template da loja -->
                </div>
            `;
        });
        
        container.html(html);
    }
}

// Inicializar a aplicação quando o DOM estiver pronto
$(document).ready(function() {
    window.app = new FashionHubApp();
});