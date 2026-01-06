// Main Application Controller
class XhalungaApp {
    constructor() {
        this.currentUser = null;
        this.cart = [];
        this.init();
    }

    init() {
        this.loadUser();
        this.setupEventListeners();
        this.setupMobileMenu();
        this.setupBackToTop();
        this.setupModals();
    }

    loadUser() {
        const userData = localStorage.getItem('xhalunga_user');
        if (userData) {
            this.currentUser = JSON.parse(userData);
            this.updateUserUI();
        }
    }

    setupEventListeners() {
        // Search
        const searchBtn = document.getElementById('searchBtn');
        const searchInput = document.getElementById('globalSearch');
        
        if (searchBtn && searchInput) {
            searchBtn.addEventListener('click', () => this.handleSearch());
            searchInput.addEventListener('keypress', (e) => {
                if (e.key === 'Enter') this.handleSearch();
            });
        }

        // Auth triggers
        const loginTrigger = document.getElementById('loginTrigger');
        const registerTrigger = document.getElementById('registerTrigger');
        
        if (loginTrigger) loginTrigger.addEventListener('click', () => this.showAuthModal('login'));
        if (registerTrigger) registerTrigger.addEventListener('click', () => this.showAuthModal('register'));

        // Logout
        const logoutBtn = document.getElementById('logoutBtn');
        if (logoutBtn) logoutBtn.addEventListener('click', () => this.logout());
    }

    setupMobileMenu() {
        const menuToggle = document.getElementById('mobileMenuToggle');
        const closeBtn = document.getElementById('closeMobileNav');
        const mobileNav = document.getElementById('mobileNav');

        if (menuToggle && mobileNav) {
            menuToggle.addEventListener('click', () => {
                mobileNav.classList.add('active');
                document.body.style.overflow = 'hidden';
            });

            if (closeBtn) {
                closeBtn.addEventListener('click', () => {
                    mobileNav.classList.remove('active');
                    document.body.style.overflow = '';
                });
            }

            // Close when clicking outside
            mobileNav.addEventListener('click', (e) => {
                if (e.target === mobileNav) {
                    mobileNav.classList.remove('active');
                    document.body.style.overflow = '';
                }
            });
        }
    }

    setupBackToTop() {
        const backToTopBtn = document.getElementById('backToTop');
        
        if (backToTopBtn) {
            window.addEventListener('scroll', () => {
                if (window.pageYOffset > 300) {
                    backToTopBtn.classList.add('visible');
                } else {
                    backToTopBtn.classList.remove('visible');
                }
            });

            backToTopBtn.addEventListener('click', () => {
                window.scrollTo({ top: 0, behavior: 'smooth' });
            });
        }
    }

    setupModals() {
        // Close modals when clicking X
        document.querySelectorAll('.close-modal').forEach(closeBtn => {
            closeBtn.addEventListener('click', () => {
                const modal = closeBtn.closest('.modal');
                modal.classList.remove('active');
                document.body.style.overflow = '';
            });
        });

        // Close modals when clicking outside
        document.querySelectorAll('.modal').forEach(modal => {
            modal.addEventListener('click', (e) => {
                if (e.target === modal) {
                    modal.classList.remove('active');
                    document.body.style.overflow = '';
                }
            });
        });
    }

    handleSearch() {
        const searchInput = document.getElementById('globalSearch');
        const categorySelect = document.getElementById('searchCategory');
        
        const query = searchInput.value.trim();
        const category = categorySelect.value;
        
        if (query) {
            // Redirect to search results page
            window.location.href = `search.html?q=${encodeURIComponent(query)}&category=${category}`;
        }
    }

    showAuthModal(tab = 'login') {
        const modal = document.getElementById('authModal');
        if (modal) {
            modal.classList.add('active');
            document.body.style.overflow = 'hidden';
            
            // Load auth content
            this.loadAuthContent(tab);
        }
    }

    async loadAuthContent(tab) {
        const modalContent = document.querySelector('.auth-modal');
        if (!modalContent) return;

        try {
            const response = await fetch('components/auth-modal.html');
            const html = await response.text();
            modalContent.innerHTML = html;
            
            // Initialize auth component
            this.initAuthComponent(tab);
        } catch (error) {
            console.error('Error loading auth modal:', error);
        }
    }

    initAuthComponent(tab) {
        // Switch tabs
        document.querySelectorAll('.auth-tab').forEach(tabBtn => {
            tabBtn.addEventListener('click', (e) => {
                const targetTab = e.currentTarget.dataset.tab;
                this.switchAuthTab(targetTab);
            });
        });

        // Set initial tab
        this.switchAuthTab(tab);

        // Setup form submissions
        this.setupAuthForms();
    }

    switchAuthTab(tab) {
        // Update active tab
        document.querySelectorAll('.auth-tab').forEach(tabBtn => {
            tabBtn.classList.toggle('active', tabBtn.dataset.tab === tab);
        });

        // Show active content
        document.querySelectorAll('.auth-tab-content').forEach(content => {
            content.classList.toggle('active', content.id === `${tab}Tab`);
        });
    }

    setupAuthForms() {
        // Login form
        const loginForm = document.getElementById('loginForm');
        if (loginForm) {
            loginForm.addEventListener('submit', (e) => {
                e.preventDefault();
                this.handleLogin();
            });
        }

        // Register form
        const registerForm = document.getElementById('registerForm');
        if (registerForm) {
            registerForm.addEventListener('submit', (e) => {
                e.preventDefault();
                this.handleRegister();
            });
        }
    }

    async handleLogin() {
        const email = document.getElementById('loginEmail').value;
        const password = document.getElementById('loginPassword').value;

        // In a real app, you would make an API call here
        // For demo purposes, we'll simulate a successful login
        
        this.currentUser = {
            id: 1,
            name: 'John Doe',
            email: email,
            type: 'customer'
        };

        localStorage.setItem('xhalunga_user', JSON.stringify(this.currentUser));
        this.updateUserUI();
        
        // Show success message
        this.showToast('Login realizado com sucesso!', 'success');
        
        // Close modal
        document.getElementById('authModal').classList.remove('active');
        document.body.style.overflow = '';
    }

    async handleRegister() {
        const name = document.getElementById('regName').value;
        const email = document.getElementById('regEmail').value;
        const password = document.getElementById('regPassword').value;

        // In a real app, you would make an API call here
        
        this.currentUser = {
            id: 1,
            name: name,
            email: email,
            type: 'customer'
        };

        localStorage.setItem('xhalunga_user', JSON.stringify(this.currentUser));
        this.updateUserUI();
        
        this.showToast('Conta criada com sucesso!', 'success');
        
        document.getElementById('authModal').classList.remove('active');
        document.body.style.overflow = '';
    }

    logout() {
        localStorage.removeItem('xhalunga_user');
        this.currentUser = null;
        this.updateUserUI();
        this.showToast('Sessão terminada', 'info');
    }

    updateUserUI() {
        const userInfo = document.querySelector('.user-info');
        if (!userInfo) return;

        const guestState = userInfo.querySelector('.guest-state');
        const loggedState = userInfo.querySelector('.logged-state');
        
        if (this.currentUser) {
            guestState.style.display = 'none';
            loggedState.style.display = 'block';
            
            // Update user details
            const userName = loggedState.querySelector('#userName');
            const userEmail = loggedState.querySelector('#userEmail');
            
            if (userName) userName.textContent = this.currentUser.name;
            if (userEmail) userEmail.textContent = this.currentUser.email;
        } else {
            guestState.style.display = 'block';
            loggedState.style.display = 'none';
        }
    }

    showToast(message, type = 'info') {
        // Create toast element
        const toast = document.createElement('div');
        toast.className = `toast toast-${type}`;
        toast.innerHTML = `
            <div class="toast-content">
                <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'exclamation-circle' : 'info-circle'}"></i>
                <span>${message}</span>
            </div>
            <button class="toast-close">&times;</button>
        `;

        // Add to container
        const container = document.getElementById('toastContainer') || this.createToastContainer();
        container.appendChild(toast);

        // Remove after 5 seconds
        setTimeout(() => {
            toast.classList.add('fade-out');
            setTimeout(() => toast.remove(), 300);
        }, 5000);

        // Close on click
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
}

// Initialize app when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    window.XhalungaApp = new XhalungaApp();
});

// Load initial data functions
async function loadCategories() {
    try {
        // In a real app, fetch from API
        const categories = [
            { id: 1, name: 'Eletrônicos', image: 'https://images.unsplash.com/photo-1498049794561-7780e7231661', count: 1250 },
            { id: 2, name: 'Moda', image: 'https://images.unsplash.com/photo-1445205170230-053b83016050', count: 3420 },
            { id: 3, name: 'Casa & Jardim', image: 'https://images.unsplash.com/photo-1484101403633-562f891dc89a', count: 1890 },
            { id: 4, name: 'Beleza', image: 'https://images.unsplash.com/photo-1522335789203-aabd1fc54bc9', count: 1560 },
            { id: 5, name: 'Desporto', image: 'https://images.unsplash.com/photo-1571019613454-1cb2f99b2d8b', count: 980 },
            { id: 6, name: 'Veículos', image: 'https://images.unsplash.com/photo-1492144534655-ae79c964c9d7', count: 540 }
        ];

        const container = document.querySelector('.categories-grid');
        if (!container) return;

        container.innerHTML = categories.map(category => `
            <div class="category-card" onclick="window.location.href='category.html?id=${category.id}'">
                <div class="category-image">
                    <img src="${category.image}" alt="${category.name}" loading="lazy">
                </div>
                <div class="category-content">
                    <h3>${category.name}</h3>
                    <p>${category.count.toLocaleString()} produtos</p>
                </div>
            </div>
        `).join('');
    } catch (error) {
        console.error('Error loading categories:', error);
    }
}

async function loadFeaturedProducts() {
    try {
        // Sample product data
        const products = [
            {
                id: 1,
                name: 'Smartphone Android 128GB',
                price: 12500,
                originalPrice: 15000,
                image: 'https://images.unsplash.com/photo-1598327105666-5b89351aff97',
                rating: 4.5,
                reviews: 128,
                store: 'Tech Store'
            },
            // Add more products...
        ];

        const container = document.querySelector('.products-grid');
        if (!container) return;

        container.innerHTML = products.map(product => {
            const discount = product.originalPrice ? 
                Math.round(((product.originalPrice - product.price) / product.originalPrice) * 100) : 0;
            
            return `
                <div class="product-card">
                    <div class="product-image">
                        <img src="${product.image}" alt="${product.name}" loading="lazy">
                        ${discount > 0 ? `<span class="product-discount">-${discount}%</span>` : ''}
                        <button class="product-wishlist" data-product="${product.id}">
                            <i class="far fa-heart"></i>
                        </button>
                    </div>
                    <div class="product-content">
                        <h3 class="product-title">${product.name}</h3>
                        <div class="product-price">
                            <span class="current-price" data-price-mzn="${product.price}">
                                MT ${product.price.toLocaleString()}
                            </span>
                            ${product.originalPrice ? 
                                `<span class="original-price">MT ${product.originalPrice.toLocaleString()}</span>` : 
                                ''
                            }
                        </div>
                        <div class="product-meta">
                            <span class="store-name">${product.store}</span>
                            <div class="product-rating">
                                <i class="fas fa-star"></i>
                                <span>${product.rating} (${product.reviews})</span>
                            </div>
                        </div>
                        <button class="btn btn-primary btn-block add-to-cart" data-product="${product.id}">
                            Adicionar ao Carrinho
                        </button>
                    </div>
                </div>
            `;
        }).join('');

        // Initialize product interactions
        initProductInteractions();
    } catch (error) {
        console.error('Error loading products:', error);
    }
}

function initProductInteractions() {
    // Wishlist
    document.querySelectorAll('.product-wishlist').forEach(btn => {
        btn.addEventListener('click', function() {
            const icon = this.querySelector('i');
            icon.classList.toggle('far');
            icon.classList.toggle('fas');
            icon.classList.toggle('active');
        });
    });

    // Add to cart
    document.querySelectorAll('.add-to-cart').forEach(btn => {
        btn.addEventListener('click', function() {
            const productId = this.dataset.product;
            addToCart(productId);
        });
    });
}

function addToCart(productId) {
    // Add to cart logic
    showToast('Produto adicionado ao carrinho!', 'success');
    updateCartCount();
}

function updateCartCount() {
    const cartCount = document.querySelector('.cart-count');
    if (cartCount) {
        // In a real app, get from localStorage or API
        const count = parseInt(localStorage.getItem('cart_count') || '0');
        cartCount.textContent = count;
        cartCount.style.display = count > 0 ? 'flex' : 'none';
    }
}

function startFlashCountdown() {
    const countdownElement = document.getElementById('flashCountdown');
    if (!countdownElement) return;

    const hoursElement = countdownElement.querySelector('.hours');
    const minutesElement = countdownElement.querySelector('.minutes');
    const secondsElement = countdownElement.querySelector('.seconds');

    let hours = 12;
    let minutes = 45;
    let seconds = 30;

    const updateCountdown = () => {
        seconds--;
        if (seconds < 0) {
            seconds = 59;
            minutes--;
            if (minutes < 0) {
                minutes = 59;
                hours--;
                if (hours < 0) {
                    hours = 23;
                }
            }
        }

        hoursElement.textContent = hours.toString().padStart(2, '0');
        minutesElement.textContent = minutes.toString().padStart(2, '0');
        secondsElement.textContent = seconds.toString().padStart(2, '0');
    };

    updateCountdown();
    setInterval(updateCountdown, 1000);
}