/**
 * Products Management System
 * Gerenciamento de produtos e categorias
 */

class ProductsSystem {
    constructor() {
        this.products = [];
        this.categories = [];
        this.filters = {
            category: 'all',
            priceRange: { min: 0, max: 100000 },
            rating: 0,
            sortBy: 'popular',
            searchQuery: ''
        };
        this.currentPage = 1;
        this.productsPerPage = 12;
        this.init();
    }

    async init() {
        await this.loadCategories();
        await this.loadProducts();
        this.setupEventListeners();
        this.renderProducts();
        this.renderCategories();
        this.setupFilterSystem();
    }

    async loadCategories() {
        try {
            // Simulação de API
            this.categories = [
                { id: 1, name: 'Eletrônicos', slug: 'electronics', icon: 'fas fa-laptop', count: 1250, image: 'https://images.unsplash.com/photo-1498049794561-7780e7231661' },
                { id: 2, name: 'Moda Feminina', slug: 'womens-fashion', icon: 'fas fa-tshirt', count: 3420, image: 'https://images.unsplash.com/photo-1445205170230-053b83016050' },
                { id: 3, name: 'Moda Masculina', slug: 'mens-fashion', icon: 'fas fa-tshirt', count: 2890, image: 'https://images.unsplash.com/photo-1520975867596-8ce9c0b05f14' },
                { id: 4, name: 'Calçados', slug: 'shoes', icon: 'fas fa-shoe-prints', count: 1560, image: 'https://images.unsplash.com/photo-1542291026-7eec264c27ff' },
                { id: 5, name: 'Cosméticos', slug: 'cosmetics', icon: 'fas fa-palette', count: 980, image: 'https://images.unsplash.com/photo-1522335789203-aabd1fc54bc9' },
                { id: 6, name: 'Acessórios', slug: 'accessories', icon: 'fas fa-gem', count: 750, image: 'https://images.unsplash.com/photo-1492707892479-7bc8d5a4ee93' },
                { id: 7, name: 'Casa & Jardim', slug: 'home-garden', icon: 'fas fa-home', count: 1890, image: 'https://images.unsplash.com/photo-1484101403633-562f891dc89a' },
                { id: 8, name: 'Desporto', slug: 'sports', icon: 'fas fa-futbol', count: 1120, image: 'https://images.unsplash.com/photo-1571019613454-1cb2f99b2d8b' },
                { id: 9, name: 'Veículos', slug: 'vehicles', icon: 'fas fa-car', count: 540, image: 'https://images.unsplash.com/photo-1492144534655-ae79c964c9d7' },
                { id: 10, name: 'Imóveis', slug: 'real-estate', icon: 'fas fa-building', count: 320, image: 'https://images.unsplash.com/photo-1518780664697-55e3ad937233' }
            ];
        } catch (error) {
            console.error('Error loading categories:', error);
            this.showError('Erro ao carregar categorias');
        }
    }

    async loadProducts() {
        try {
            // Simulação de API com produtos de exemplo
            this.products = [
                {
                    id: 1,
                    name: 'Smartphone Android 128GB',
                    slug: 'smartphone-android-128gb',
                    description: 'Smartphone Android com 128GB de armazenamento, 6GB RAM, câmera tripla 48MP',
                    price: 12500,
                    originalPrice: 15000,
                    currency: 'MZN',
                    category: 'electronics',
                    subcategory: 'phones',
                    brand: 'Samsung',
                    images: [
                        'https://images.unsplash.com/photo-1598327105666-5b89351aff97',
                        'https://images.unsplash.com/photo-1598327105666-5b89351aff97'
                    ],
                    thumbnail: 'https://images.unsplash.com/photo-1598327105666-5b89351aff97',
                    rating: 4.5,
                    reviews: 128,
                    stock: 50,
                    sellerId: 1,
                    sellerName: 'Tech Store',
                    sellerRating: 4.8,
                    tags: ['novo', 'tecnologia', 'android', 'smartphone'],
                    specifications: {
                        tela: '6.5" AMOLED',
                        processador: 'Snapdragon 888',
                        memoria: '128GB + 6GB RAM',
                        camera: '48MP + 12MP + 5MP',
                        bateria: '5000mAh'
                    },
                    createdAt: '2024-01-15',
                    updatedAt: '2024-01-15'
                },
                // Adicionar mais produtos...
            ];

            // Adicionar mais produtos variados
            for (let i = 2; i <= 50; i++) {
                const categories = ['electronics', 'womens-fashion', 'mens-fashion', 'shoes', 'cosmetics', 'accessories', 'home-garden', 'sports', 'vehicles', 'real-estate'];
                const category = categories[Math.floor(Math.random() * categories.length)];
                
                this.products.push({
                    id: i,
                    name: `Produto ${i} - ${category}`,
                    slug: `produto-${i}-${category}`,
                    description: `Descrição do produto ${i} na categoria ${category}`,
                    price: Math.floor(Math.random() * 100000) + 1000,
                    originalPrice: Math.floor(Math.random() * 120000) + 1000,
                    currency: 'MZN',
                    category: category,
                    subcategory: 'default',
                    brand: ['Samsung', 'Apple', 'Nike', 'Adidas', 'Sony', 'LG'][Math.floor(Math.random() * 6)],
                    images: ['https://images.unsplash.com/photo-1505740420928-5e560c06d30e'],
                    thumbnail: 'https://images.unsplash.com/photo-1505740420928-5e560c06d30e',
                    rating: (Math.random() * 2 + 3).toFixed(1),
                    reviews: Math.floor(Math.random() * 200),
                    stock: Math.floor(Math.random() * 100),
                    sellerId: Math.floor(Math.random() * 10) + 1,
                    sellerName: `Loja ${Math.floor(Math.random() * 10) + 1}`,
                    sellerRating: (Math.random() * 1 + 4).toFixed(1),
                    tags: ['novo', 'oferta', 'popular'],
                    createdAt: '2024-01-15',
                    updatedAt: '2024-01-15'
                });
            }
        } catch (error) {
            console.error('Error loading products:', error);
            this.showError('Erro ao carregar produtos');
        }
    }

    setupEventListeners() {
        // Filtro de categoria
        document.querySelectorAll('.category-filter').forEach(filter => {
            filter.addEventListener('click', (e) => {
                const category = e.target.dataset.category;
                this.filters.category = category;
                this.currentPage = 1;
                this.renderProducts();
                this.updateActiveFilter(category);
            });
        });

        // Ordenação
        document.getElementById('sortProducts')?.addEventListener('change', (e) => {
            this.filters.sortBy = e.target.value;
            this.currentPage = 1;
            this.renderProducts();
        });

        // Busca
        document.getElementById('productSearch')?.addEventListener('input', (e) => {
            this.filters.searchQuery = e.target.value.toLowerCase();
            this.currentPage = 1;
            this.renderProducts();
        });

        // Filtro de preço
        const priceSlider = document.getElementById('priceRange');
        if (priceSlider) {
            noUiSlider.create(priceSlider, {
                start: [0, 100000],
                connect: true,
                range: {
                    'min': 0,
                    'max': 100000
                },
                step: 1000,
                format: {
                    to: value => Math.round(value),
                    from: value => Math.round(value)
                }
            });

            priceSlider.noUiSlider.on('update', (values) => {
                this.filters.priceRange = {
                    min: values[0],
                    max: values[1]
                };
                document.getElementById('priceMin').textContent = this.formatPrice(values[0]);
                document.getElementById('priceMax').textContent = this.formatPrice(values[1]);
                this.currentPage = 1;
                this.renderProducts();
            });
        }

        // Filtro de avaliação
        document.querySelectorAll('.rating-filter').forEach(filter => {
            filter.addEventListener('click', (e) => {
                this.filters.rating = parseInt(e.target.dataset.rating);
                this.currentPage = 1;
                this.renderProducts();
                this.updateRatingFilter(this.filters.rating);
            });
        });

        // Paginação
        document.addEventListener('click', (e) => {
            if (e.target.classList.contains('page-link')) {
                e.preventDefault();
                this.currentPage = parseInt(e.target.dataset.page);
                this.renderProducts();
                this.scrollToProducts();
            }
        });

        // Wishlist
        document.addEventListener('click', (e) => {
            if (e.target.closest('.product-wishlist')) {
                const productId = parseInt(e.target.closest('.product-wishlist').dataset.product);
                this.toggleWishlist(productId);
            }
        });

        // Quick view
        document.addEventListener('click', (e) => {
            if (e.target.closest('.quick-view-btn')) {
                const productId = parseInt(e.target.closest('.quick-view-btn').dataset.product);
                this.showQuickView(productId);
            }
        });
    }

    setupFilterSystem() {
        // Toggle filters mobile
        document.getElementById('toggleFilters')?.addEventListener('click', () => {
            const filtersSidebar = document.getElementById('filtersSidebar');
            filtersSidebar.classList.toggle('active');
        });

        // Clear filters
        document.getElementById('clearFilters')?.addEventListener('click', () => {
            this.clearFilters();
        });

        // Apply filters
        document.getElementById('applyFilters')?.addEventListener('click', () => {
            this.applyFilters();
        });
    }

    renderProducts() {
        const container = document.getElementById('productsContainer');
        if (!container) return;

        const filteredProducts = this.filterProducts();
        const paginatedProducts = this.paginateProducts(filteredProducts);
        
        if (paginatedProducts.length === 0) {
            container.innerHTML = this.getEmptyStateHTML();
            return;
        }

        container.innerHTML = paginatedProducts.map(product => this.getProductHTML(product)).join('');

        // Update pagination
        this.updatePagination(filteredProducts.length);

        // Update product count
        this.updateProductCount(filteredProducts.length);
    }

    filterProducts() {
        return this.products.filter(product => {
            // Filtro de categoria
            if (this.filters.category !== 'all' && product.category !== this.filters.category) {
                return false;
            }

            // Filtro de preço
            if (product.price < this.filters.priceRange.min || product.price > this.filters.priceRange.max) {
                return false;
            }

            // Filtro de avaliação
            if (product.rating < this.filters.rating) {
                return false;
            }

            // Filtro de busca
            if (this.filters.searchQuery && 
                !product.name.toLowerCase().includes(this.filters.searchQuery) &&
                !product.description.toLowerCase().includes(this.filters.searchQuery) &&
                !product.tags.some(tag => tag.toLowerCase().includes(this.filters.searchQuery))) {
                return false;
            }

            return true;
        }).sort((a, b) => {
            // Ordenação
            switch(this.filters.sortBy) {
                case 'price-low':
                    return a.price - b.price;
                case 'price-high':
                    return b.price - a.price;
                case 'rating':
                    return b.rating - a.rating;
                case 'newest':
                    return new Date(b.createdAt) - new Date(a.createdAt);
                case 'popular':
                default:
                    return b.reviews - a.reviews;
            }
        });
    }

    paginateProducts(products) {
        const startIndex = (this.currentPage - 1) * this.productsPerPage;
        const endIndex = startIndex + this.productsPerPage;
        return products.slice(startIndex, endIndex);
    }

    getProductHTML(product) {
        const discount = product.originalPrice ? 
            Math.round(((product.originalPrice - product.price) / product.originalPrice) * 100) : 0;
        
        const isInWishlist = this.isInWishlist(product.id);
        
        return `
            <div class="product-card" data-product="${product.id}">
                <div class="product-image">
                    <img src="${product.thumbnail}" alt="${product.name}" loading="lazy">
                    ${discount > 0 ? `<span class="product-discount">-${discount}%</span>` : ''}
                    <button class="product-wishlist ${isInWishlist ? 'active' : ''}" data-product="${product.id}">
                        <i class="${isInWishlist ? 'fas' : 'far'} fa-heart"></i>
                    </button>
                    <button class="quick-view-btn" data-product="${product.id}">
                        <i class="fas fa-eye"></i>
                        Visualização Rápida
                    </button>
                </div>
                <div class="product-content">
                    <div class="product-category">
                        <i class="fas fa-tag"></i>
                        ${this.getCategoryName(product.category)}
                    </div>
                    <h3 class="product-title">
                        <a href="product.html?id=${product.id}">${product.name}</a>
                    </h3>
                    <div class="product-price-container">
                        <div class="current-price" data-price-mzn="${product.price}">
                            <span class="currency-symbol">MT</span>
                            <span class="price-value">${this.formatPrice(product.price)}</span>
                        </div>
                        ${product.originalPrice ? `
                            <div class="price-details">
                                <span class="original-price">MT ${this.formatPrice(product.originalPrice)}</span>
                                <span class="discount-percent">-${discount}%</span>
                            </div>
                        ` : ''}
                    </div>
                    <div class="product-meta">
                        <div class="store-info">
                            <i class="fas fa-store"></i>
                            <span class="store-name">${product.sellerName}</span>
                        </div>
                        <div class="product-rating">
                            <div class="rating-stars">
                                ${this.getRatingStars(product.rating)}
                            </div>
                            <span class="rating-value">${product.rating}</span>
                            <span class="rating-count">(${product.reviews})</span>
                        </div>
                    </div>
                    <div class="product-actions">
                        <button class="btn btn-primary add-to-cart" data-product="${product.id}">
                            <i class="fas fa-shopping-cart"></i>
                            Adicionar ao Carrinho
                        </button>
                        <button class="btn btn-outline view-details" onclick="window.location.href='product.html?id=${product.id}'">
                            <i class="fas fa-info-circle"></i>
                            Detalhes
                        </button>
                    </div>
                </div>
            </div>
        `;
    }

    getCategoryName(slug) {
        const category = this.categories.find(cat => cat.slug === slug);
        return category ? category.name : slug;
    }

    getRatingStars(rating) {
        let stars = '';
        const fullStars = Math.floor(rating);
        const hasHalfStar = rating % 1 >= 0.5;
        
        for (let i = 1; i <= 5; i++) {
            if (i <= fullStars) {
                stars += '<i class="fas fa-star"></i>';
            } else if (i === fullStars + 1 && hasHalfStar) {
                stars += '<i class="fas fa-star-half-alt"></i>';
            } else {
                stars += '<i class="far fa-star"></i>';
            }
        }
        
        return stars;
    }

    renderCategories() {
        const container = document.getElementById('categoriesContainer');
        if (!container) return;

        container.innerHTML = this.categories.map(category => `
            <div class="category-card" onclick="window.location.href='category.html?slug=${category.slug}'">
                <div class="category-image">
                    <img src="${category.image}" alt="${category.name}" loading="lazy">
                    <div class="category-count">${category.count}</div>
                </div>
                <div class="category-content">
                    <div class="category-icon">
                        <i class="${category.icon}"></i>
                    </div>
                    <h3>${category.name}</h3>
                    <p>${category.count} produtos</p>
                </div>
            </div>
        `).join('');
    }

    updatePagination(totalProducts) {
        const paginationContainer = document.getElementById('pagination');
        if (!paginationContainer) return;

        const totalPages = Math.ceil(totalProducts / this.productsPerPage);
        
        if (totalPages <= 1) {
            paginationContainer.innerHTML = '';
            return;
        }

        let paginationHTML = `
            <li class="page-item ${this.currentPage === 1 ? 'disabled' : ''}">
                <a class="page-link prev" href="#" data-page="${this.currentPage - 1}">
                    <i class="fas fa-chevron-left"></i>
                </a>
            </li>
        `;

        // Mostrar números de página
        for (let i = 1; i <= totalPages; i++) {
            if (i === 1 || i === totalPages || (i >= this.currentPage - 2 && i <= this.currentPage + 2)) {
                paginationHTML += `
                    <li class="page-item ${this.currentPage === i ? 'active' : ''}">
                        <a class="page-link" href="#" data-page="${i}">${i}</a>
                    </li>
                `;
            } else if (i === this.currentPage - 3 || i === this.currentPage + 3) {
                paginationHTML += `<li class="page-item disabled"><span class="page-link">...</span></li>`;
            }
        }

        paginationHTML += `
            <li class="page-item ${this.currentPage === totalPages ? 'disabled' : ''}">
                <a class="page-link next" href="#" data-page="${this.currentPage + 1}">
                    <i class="fas fa-chevron-right"></i>
                </a>
            </li>
        `;

        paginationContainer.innerHTML = paginationHTML;
    }

    updateProductCount(count) {
        const countElement = document.getElementById('productCount');
        if (countElement) {
            countElement.textContent = `${count} produtos encontrados`;
        }
    }

    updateActiveFilter(category) {
        document.querySelectorAll('.category-filter').forEach(filter => {
            filter.classList.toggle('active', filter.dataset.category === category);
        });
    }

    updateRatingFilter(rating) {
        document.querySelectorAll('.rating-filter').forEach(filter => {
            filter.classList.toggle('active', parseInt(filter.dataset.rating) === rating);
        });
    }

    clearFilters() {
        this.filters = {
            category: 'all',
            priceRange: { min: 0, max: 100000 },
            rating: 0,
            sortBy: 'popular',
            searchQuery: ''
        };
        
        // Reset UI
        document.querySelectorAll('.category-filter').forEach(filter => {
            filter.classList.remove('active');
        });
        document.querySelector('.category-filter[data-category="all"]')?.classList.add('active');
        
        document.querySelectorAll('.rating-filter').forEach(filter => {
            filter.classList.remove('active');
        });
        document.querySelector('.rating-filter[data-rating="0"]')?.classList.add('active');
        
        document.getElementById('productSearch').value = '';
        document.getElementById('sortProducts').value = 'popular';
        
        // Reset price slider
        const priceSlider = document.getElementById('priceRange');
        if (priceSlider && priceSlider.noUiSlider) {
            priceSlider.noUiSlider.set([0, 100000]);
        }
        
        this.currentPage = 1;
        this.renderProducts();
    }

    applyFilters() {
        // Fechar sidebar no mobile
        const filtersSidebar = document.getElementById('filtersSidebar');
        filtersSidebar.classList.remove('active');
        
        this.currentPage = 1;
        this.renderProducts();
    }

    toggleWishlist(productId) {
        let wishlist = JSON.parse(localStorage.getItem('wishlist')) || [];
        const index = wishlist.indexOf(productId);
        
        if (index === -1) {
            wishlist.push(productId);
            this.showToast('Produto adicionado aos favoritos', 'success');
        } else {
            wishlist.splice(index, 1);
            this.showToast('Produto removido dos favoritos', 'info');
        }
        
        localStorage.setItem('wishlist', JSON.stringify(wishlist));
        
        // Atualizar UI
        const wishlistBtn = document.querySelector(`.product-wishlist[data-product="${productId}"]`);
        if (wishlistBtn) {
            const icon = wishlistBtn.querySelector('i');
            if (index === -1) {
                wishlistBtn.classList.add('active');
                icon.classList.remove('far');
                icon.classList.add('fas');
            } else {
                wishlistBtn.classList.remove('active');
                icon.classList.remove('fas');
                icon.classList.add('far');
            }
        }
        
        // Atualizar contador
        this.updateWishlistCount();
    }

    isInWishlist(productId) {
        const wishlist = JSON.parse(localStorage.getItem('wishlist')) || [];
        return wishlist.includes(productId);
    }

    async showQuickView(productId) {
        const product = this.products.find(p => p.id === productId);
        if (!product) return;

        const modalContent = document.getElementById('quickViewContent');
        if (!modalContent) return;

        const discount = product.originalPrice ? 
            Math.round(((product.originalPrice - product.price) / product.originalPrice) * 100) : 0;

        modalContent.innerHTML = `
            <div class="quick-view-product">
                <div class="product-gallery">
                    <div class="main-image">
                        <img src="${product.images[0]}" alt="${product.name}">
                    </div>
                    <div class="thumbnails">
                        ${product.images.slice(0, 4).map((img, index) => `
                            <div class="thumbnail ${index === 0 ? 'active' : ''}" data-image="${img}">
                                <img src="${img}" alt="${product.name}">
                            </div>
                        `).join('')}
                    </div>
                </div>
                <div class="product-details">
                    <h2>${product.name}</h2>
                    <div class="product-meta">
                        <div class="product-rating">
                            ${this.getRatingStars(product.rating)}
                            <span>${product.rating} (${product.reviews} avaliações)</span>
                        </div>
                        <div class="product-sku">
                            <span>SKU: ${product.id.toString().padStart(6, '0')}</span>
                        </div>
                    </div>
                    
                    <div class="product-price-container">
                        <div class="current-price" data-price-mzn="${product.price}">
                            <span class="currency-symbol">MT</span>
                            <span class="price-value">${this.formatPrice(product.price)}</span>
                        </div>
                        ${product.originalPrice ? `
                            <div class="price-details">
                                <span class="original-price">MT ${this.formatPrice(product.originalPrice)}</span>
                                <span class="discount-percent">-${discount}%</span>
                            </div>
                        ` : ''}
                    </div>
                    
                    <div class="product-description">
                        <p>${product.description}</p>
                    </div>
                    
                    <div class="product-specifications">
                        <h4>Especificações:</h4>
                        <ul>
                            ${Object.entries(product.specifications || {}).map(([key, value]) => `
                                <li><strong>${key}:</strong> ${value}</li>
                            `).join('')}
                        </ul>
                    </div>
                    
                    <div class="product-stock">
                        <span class="stock-status ${product.stock > 0 ? 'in-stock' : 'out-of-stock'}">
                            <i class="fas ${product.stock > 0 ? 'fa-check-circle' : 'fa-times-circle'}"></i>
                            ${product.stock > 0 ? `Em stock (${product.stock} unidades)` : 'Esgotado'}
                        </span>
                    </div>
                    
                    <div class="seller-info">
                        <h4>Vendedor:</h4>
                        <div class="seller-details">
                            <img src="https://ui-avatars.com/api/?name=${encodeURIComponent(product.sellerName)}&background=4CAF50&color=fff" alt="${product.sellerName}">
                            <div>
                                <h5>${product.sellerName}</h5>
                                <div class="seller-rating">
                                    ${this.getRatingStars(product.sellerRating)}
                                    <span>${product.sellerRating}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="product-actions">
                        <div class="quantity-selector">
                            <button class="qty-btn minus"><i class="fas fa-minus"></i></button>
                            <input type="number" class="qty-input" value="1" min="1" max="${product.stock}">
                            <button class="qty-btn plus"><i class="fas fa-plus"></i></button>
                        </div>
                        <div class="action-buttons">
                            <button class="btn btn-primary add-to-cart-quick" data-product="${product.id}">
                                <i class="fas fa-shopping-cart"></i>
                                Adicionar ao Carrinho
                            </button>
                            <button class="btn btn-outline buy-now" data-product="${product.id}">
                                <i class="fas fa-bolt"></i>
                                Comprar Agora
                            </button>
                            <button class="btn btn-text add-to-wishlist" data-product="${product.id}">
                                <i class="${this.isInWishlist(product.id) ? 'fas' : 'far'} fa-heart"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        `;

        // Abrir modal
        const modal = document.getElementById('quickViewModal');
        modal.classList.add('active');
        document.body.style.overflow = 'hidden';

        // Configurar eventos no modal
        this.setupQuickViewEvents(product);
    }

    setupQuickViewEvents(product) {
        // Thumbnails
        document.querySelectorAll('.thumbnail').forEach(thumb => {
            thumb.addEventListener('click', () => {
                document.querySelectorAll('.thumbnail').forEach(t => t.classList.remove('active'));
                thumb.classList.add('active');
                document.querySelector('.main-image img').src = thumb.dataset.image;
            });
        });

        // Quantidade
        const qtyInput = document.querySelector('.qty-input');
        document.querySelector('.qty-btn.minus').addEventListener('click', () => {
            if (parseInt(qtyInput.value) > 1) {
                qtyInput.value = parseInt(qtyInput.value) - 1;
            }
        });
        document.querySelector('.qty-btn.plus').addEventListener('click', () => {
            if (parseInt(qtyInput.value) < product.stock) {
                qtyInput.value = parseInt(qtyInput.value) + 1;
            }
        });

        // Adicionar ao carrinho
        document.querySelector('.add-to-cart-quick').addEventListener('click', () => {
            const quantity = parseInt(qtyInput.value);
            window.CartSystem?.addToCart(product.id, quantity);
            this.showToast('Produto adicionado ao carrinho', 'success');
        });

        // Comprar agora
        document.querySelector('.buy-now').addEventListener('click', () => {
            const quantity = parseInt(qtyInput.value);
            window.CartSystem?.addToCart(product.id, quantity);
            window.location.href = 'checkout.html';
        });

        // Wishlist
        document.querySelector('.add-to-wishlist').addEventListener('click', () => {
            this.toggleWishlist(product.id);
            const icon = document.querySelector('.add-to-wishlist i');
            if (this.isInWishlist(product.id)) {
                icon.classList.remove('far');
                icon.classList.add('fas');
            } else {
                icon.classList.remove('fas');
                icon.classList.add('far');
            }
        });
    }

    scrollToProducts() {
        const productsSection = document.getElementById('productsSection');
        if (productsSection) {
            window.scrollTo({
                top: productsSection.offsetTop - 100,
                behavior: 'smooth'
            });
        }
    }

    formatPrice(price) {
        return new Intl.NumberFormat('pt-MZ').format(price);
    }

    getEmptyStateHTML() {
        return `
            <div class="empty-state">
                <div class="empty-state-icon">
                    <i class="fas fa-search"></i>
                </div>
                <h3>Nenhum produto encontrado</h3>
                <p>Não encontramos produtos que correspondam aos seus critérios de busca.</p>
                <button class="btn btn-primary" onclick="window.ProductsSystem.clearFilters()">
                    <i class="fas fa-filter"></i>
                    Limpar Filtros
                </button>
            </div>
        `;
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

    showError(message) {
        this.showToast(message, 'error');
    }

    updateWishlistCount() {
        const wishlist = JSON.parse(localStorage.getItem('wishlist')) || [];
        const countElements = document.querySelectorAll('.wishlist-count');
        countElements.forEach(el => {
            el.textContent = wishlist.length;
            el.style.display = wishlist.length > 0 ? 'flex' : 'none';
        });
    }
}

// Initialize when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    if (document.getElementById('productsContainer') || document.getElementById('categoriesContainer')) {
        window.ProductsSystem = new ProductsSystem();
    }
});

// Export for use in other modules
if (typeof module !== 'undefined' && module.exports) {
    module.exports = ProductsSystem;
}