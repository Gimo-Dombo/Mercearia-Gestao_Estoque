// scripts/app.js
$(document).ready(function() {
    // Dados de exemplo para a demonstração
    const sampleProducts = [
        {
            id: 1,
            name: "Vestido Floral Elegante",
            price: 125.99,
            category: "clothing",
            seller: "Moda Feminina & Cia",
            image: "https://images.unsplash.com/photo-1595777457583-95e059d581b8?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80"
        },
        {
            id: 2,
            name: "Tênis Esportivo Premium",
            price: 89.99,
            category: "shoes",
            seller: "SportShoes Store",
            image: "https://images.unsplash.com/photo-1542291026-7eec264c27ff?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80"
        },
        {
            id: 3,
            name: "Kit Maquiagem Profissional",
            price: 45.50,
            category: "cosmetics",
            seller: "Beleza Total",
            image: "https://images.unsplash.com/photo-1522335789203-aabd1fc54bc9?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80"
        },
        {
            id: 4,
            name: "Bolsa de Couro Legítimo",
            price: 75.25,
            category: "accessories",
            seller: "Acessórios Elegantes",
            image: "https://images.unsplash.com/photo-1584917865442-de89df76afd3?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80"
        },
        {
            id: 5,
            name: "Camisa Social Masculina",
            price: 35.99,
            category: "clothing",
            seller: "Moda Masculina Premium",
            image: "https://images.unsplash.com/photo-1596755094514-f87e34085b2c?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80"
        },
        {
            id: 6,
            name: "Perfume Importado 100ml",
            price: 120.00,
            category: "cosmetics",
            seller: "Fragrâncias Exclusivas",
            image: "https://images.unsplash.com/photo-1541643600914-78b084683601?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80"
        }
    ];

    const sampleStreams = [
        {
            id: 1,
            title: "Novidades de Verão 2023",
            streamer: "Ana Modas",
            viewers: 128,
            thumbnail: "https://images.unsplash.com/photo-1523381210434-271e8be1f52b?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80"
        },
        {
            id: 2,
            title: "Maquiagem para Iniciantes",
            streamer: "Beleza com Maria",
            viewers: 89,
            thumbnail: "https://images.unsplash.com/photo-1515377905703-c4788e51af15?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80"
        },
        {
            id: 3,
            title: "Lançamento Coleção Outono",
            streamer: "Fashion Store",
            viewers: 210,
            thumbnail: "https://images.unsplash.com/photo-1445205170230-053b83016050?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80"
        }
    ];

    // Estado do aplicativo
    const appState = {
        currentUser: null,
        cart: [],
        isLoggedIn: false,
        currentStream: null
    };

    // Inicialização
    function initApp() {
        loadProducts();
        loadStreams();
        setupEventListeners();
        checkLoginStatus();
    }

    // Carregar produtos
    function loadProducts() {
        const productsContainer = $('#productsContainer');
        productsContainer.empty();
        
        sampleProducts.forEach(product => {
            const productCard = `
                <div class="product-card" data-category="${product.category}">
                    <div class="product-img">
                        <img src="${product.image}" alt="${product.name}">
                    </div>
                    <div class="product-info">
                        <h3 class="product-title">${product.name}</h3>
                        <p class="product-price">${product.price.toFixed(2)} Kz</p>
                        <p class="product-seller"><i class="fas fa-store"></i> ${product.seller}</p>
                        <div class="product-actions">
                            <button class="btn-primary btn-small add-to-cart" data-id="${product.id}">
                                <i class="fas fa-cart-plus"></i> Adicionar
                            </button>
                            <button class="btn-outline btn-small view-details" data-id="${product.id}">
                                <i class="fas fa-eye"></i> Detalhes
                            </button>
                        </div>
                    </div>
                </div>
            `;
            productsContainer.append(productCard);
        });
    }

    // Carregar streams
    function loadStreams() {
        const streamsContainer = $('#streamsContainer');
        streamsContainer.empty();
        
        sampleStreams.forEach(stream => {
            const streamCard = `
                <div class="stream-card">
                    <div class="stream-thumbnail">
                        <img src="${stream.thumbnail}" alt="${stream.title}">
                        <div class="live-badge"><i class="fas fa-circle"></i> AO VIVO</div>
                    </div>
                    <div class="stream-info">
                        <h4 class="stream-title">${stream.title}</h4>
                        <div class="stream-meta">
                            <span><i class="fas fa-user"></i> ${stream.streamer}</span>
                            <span><i class="fas fa-eye"></i> ${stream.viewers}</span>
                        </div>
                        <button class="btn-primary btn-small watch-stream" data-id="${stream.id}" style="width: 100%; margin-top: 10px;">
                            <i class="fas fa-play"></i> Assistir
                        </button>
                    </div>
                </div>
            `;
            streamsContainer.append(streamCard);
        });
    }

    // Configurar event listeners
    function setupEventListeners() {
        // Modal de autenticação
        $('#loginBtn, #registerBtn, #becomeSellerBtn').click(function(e) {
            e.preventDefault();
            $('#authModal').fadeIn();
        });

        $('.close-modal').click(function() {
            $('#authModal').fadeOut();
        });

        $(window).click(function(e) {
            if ($(e.target).is('#authModal')) {
                $('#authModal').fadeOut();
            }
        });

        // Tabs do modal
        $('.tab-btn').click(function() {
            const tabId = $(this).data('tab');
            $('.tab-btn').removeClass('active');
            $(this).addClass('active');
            
            $('.tab-content').removeClass('active');
            $(`#${tabId}Tab`).addClass('active');
        });

        // Formulários de autenticação
        $('#loginForm').submit(function(e) {
            e.preventDefault();
            const email = $('#loginEmail').val();
            const password = $('#loginPassword').val();
            
            // Simulação de login
            if (email && password) {
                simulateLogin(email);
                showNotification('Login realizado com sucesso!', 'success');
                $('#authModal').fadeOut();
            } else {
                showNotification('Por favor, preencha todos os campos.', 'error');
            }
        });

        $('#registerForm').submit(function(e) {
            e.preventDefault();
            const name = $('#regName').val();
            const email = $('#regEmail').val();
            const password = $('#regPassword').val();
            const confirmPassword = $('#regConfirmPassword').val();
            
            if (password !== confirmPassword) {
                showNotification('As senhas não coincidem.', 'error');
                return;
            }
            
            // Simulação de registro
            if (name && email && password) {
                simulateRegistration(name, email);
                showNotification('Conta criada com sucesso!', 'success');
                $('#authModal').fadeOut();
            } else {
                showNotification('Por favor, preencha todos os campos.', 'error');
            }
        });

        // Adicionar ao carrinho
        $(document).on('click', '.add-to-cart', function() {
            if (!appState.isLoggedIn) {
                showNotification('Por favor, faça login para adicionar itens ao carrinho.', 'warning');
                $('#authModal').fadeIn();
                return;
            }
            
            const productId = $(this).data('id');
            const product = sampleProducts.find(p => p.id === productId);
            
            if (product) {
                appState.cart.push(product);
                updateCartCount();
                showNotification(`${product.name} adicionado ao carrinho!`, 'success');
            }
        });

        // Assistir stream
        $(document).on('click', '.watch-stream', function() {
            const streamId = $(this).data('id');
            const stream = sampleStreams.find(s => s.id === streamId);
            
            if (stream) {
                openLivePlayer(stream);
            }
        });

        // Fechar player de live
        $('#closePlayer').click(function() {
            $('#livePlayer').fadeOut();
        });

        // Iniciar live
        $('#startLiveBtn').click(function(e) {
            e.preventDefault();
            if (!appState.isLoggedIn) {
                showNotification('Por favor, faça login para iniciar uma live.', 'warning');
                $('#authModal').fadeIn();
                return;
            }
            
            showNotification('Funcionalidade de live será implementada em breve!', 'info');
        });

        // Filtros de produtos
        $('#categoryFilter, #sortFilter').change(function() {
            filterAndSortProducts();
        });

        // Busca
        $('#searchBtn').click(function() {
            performSearch();
        });

        $('#searchInput').keypress(function(e) {
            if (e.which === 13) {
                performSearch();
            }
        });
    }

    // Simular login
    function simulateLogin(email) {
        appState.isLoggedIn = true;
        appState.currentUser = {
            name: email.split('@')[0],
            email: email,
            isSeller: false
        };
        
        updateUIAfterLogin();
    }

    // Simular registro
    function simulateRegistration(name, email) {
        appState.isLoggedIn = true;
        appState.currentUser = {
            name: name,
            email: email,
            isSeller: false
        };
        
        updateUIAfterLogin();
    }

    // Atualizar UI após login
    function updateUIAfterLogin() {
        $('#loginBtn').text(appState.currentUser.name);
        $('#registerBtn').hide();
        $('#becomeSellerBtn').show();
        
        if (appState.currentUser.isSeller) {
            $('#startLiveBtn').show();
        }
    }

    // Verificar status de login (simulado)
    function checkLoginStatus() {
        // Em uma aplicação real, isso verificaria cookies ou localStorage
        const savedUser = localStorage.getItem('fashionhub_user');
        if (savedUser) {
            appState.currentUser = JSON.parse(savedUser);
            appState.isLoggedIn = true;
            updateUIAfterLogin();
        }
    }

    // Atualizar contador do carrinho
    function updateCartCount() {
        $('.cart-count').text(appState.cart.length);
    }

    // Abrir player de live
    function openLivePlayer(stream) {
        $('#streamTitle').text(stream.title);
        $('#streamerName').text(stream.streamer);
        $('#streamerViewers').text(`${stream.viewers} espectadores`);
        
        // Simular chat
        loadSampleChat();
        
        $('#livePlayer').fadeIn();
    }

    // Carregar chat de exemplo
    function loadSampleChat() {
        const messages = [
            { user: "Maria", text: "Adorei esse vestido!" },
            { user: "João", text: "Qual o preço da bolsa?" },
            { user: "Ana", text: "Tem em outras cores?" },
            { user: "Carlos", text: "Show ao vivo muito bom!" },
            { user: "Sofia", text: "Como faço para comprar?" }
        ];
        
        const chatContainer = $('#chatMessages');
        chatContainer.empty();
        
        messages.forEach(msg => {
            const messageElement = `
                <div class="chat-message">
                    <strong>${msg.user}:</strong> ${msg.text}
                </div>
            `;
            chatContainer.append(messageElement);
        });
        
        chatContainer.scrollTop(chatContainer[0].scrollHeight);
    }

    // Filtrar e ordenar produtos
    function filterAndSortProducts() {
        const category = $('#categoryFilter').val();
        const sort = $('#sortFilter').val();
        
        let filteredProducts = category === 'all' 
            ? [...sampleProducts] 
            : sampleProducts.filter(p => p.category === category);
        
        // Ordenar
        switch(sort) {
            case 'price_low':
                filteredProducts.sort((a, b) => a.price - b.price);
                break;
            case 'price_high':
                filteredProducts.sort((a, b) => b.price - a.price);
                break;
            case 'newest':
                // Já está ordenado por ID (simulando mais recentes)
                break;
            case 'popular':
                // Simulação - produtos com IDs pares são mais "populares"
                filteredProducts.sort((a, b) => (b.id % 2) - (a.id % 2));
                break;
        }
        
        // Atualizar display
        const productsContainer = $('#productsContainer');
        productsContainer.empty();
        
        filteredProducts.forEach(product => {
            const productCard = `
                <div class="product-card">
                    <div class="product-img">
                        <img src="${product.image}" alt="${product.name}">
                    </div>
                    <div class="product-info">
                        <h3 class="product-title">${product.name}</h3>
                        <p class="product-price">${product.price.toFixed(2)} Kz</p>
                        <p class="product-seller"><i class="fas fa-store"></i> ${product.seller}</p>
                        <div class="product-actions">
                            <button class="btn-primary btn-small add-to-cart" data-id="${product.id}">
                                <i class="fas fa-cart-plus"></i> Adicionar
                            </button>
                            <button class="btn-outline btn-small view-details" data-id="${product.id}">
                                <i class="fas fa-eye"></i> Detalhes
                            </button>
                        </div>
                    </div>
                </div>
            `;
            productsContainer.append(productCard);
        });
    }

    // Realizar busca
    function performSearch() {
        const query = $('#searchInput').val().toLowerCase();
        
        if (!query.trim()) {
            loadProducts();
            return;
        }
        
        const filteredProducts = sampleProducts.filter(product => 
            product.name.toLowerCase().includes(query) || 
            product.seller.toLowerCase().includes(query) ||
            product.category.toLowerCase().includes(query)
        );
        
        const productsContainer = $('#productsContainer');
        productsContainer.empty();
        
        if (filteredProducts.length === 0) {
            productsContainer.html('<div class="no-results"><p>Nenhum produto encontrado para sua busca.</p></div>');
            return;
        }
        
        filteredProducts.forEach(product => {
            const productCard = `
                <div class="product-card">
                    <div class="product-img">
                        <img src="${product.image}" alt="${product.name}">
                    </div>
                    <div class="product-info">
                        <h3 class="product-title">${product.name}</h3>
                        <p class="product-price">${product.price.toFixed(2)} Kz</p>
                        <p class="product-seller"><i class="fas fa-store"></i> ${product.seller}</p>
                        <div class="product-actions">
                            <button class="btn-primary btn-small add-to-cart" data-id="${product.id}">
                                <i class="fas fa-cart-plus"></i> Adicionar
                            </button>
                            <button class="btn-outline btn-small view-details" data-id="${product.id}">
                                <i class="fas fa-eye"></i> Detalhes
                            </button>
                        </div>
                    </div>
                </div>
            `;
            productsContainer.append(productCard);
        });
    }

    // Mostrar notificação
    function showNotification(message, type = 'info') {
        // Criar elemento de notificação
        const notification = $(`
            <div class="notification notification-${type}">
                <p>${message}</p>
            </div>
        `);
        
        // Adicionar ao corpo
        $('body').append(notification);
        
        // Estilizar
        notification.css({
            position: 'fixed',
            top: '20px',
            right: '20px',
            padding: '15px 20px',
            borderRadius: '5px',
            color: 'white',
            zIndex: '9999',
            minWidth: '300px',
            boxShadow: '0 5px 15px rgba(0,0,0,0.2)'
        });
        
        // Cor baseada no tipo
        switch(type) {
            case 'success':
                notification.css('background-color', '#4CAF50');
                break;
            case 'error':
                notification.css('background-color', '#f44336');
                break;
            case 'warning':
                notification.css('background-color', '#ff9800');
                break;
            default:
                notification.css('background-color', '#2196F3');
        }
        
        // Remover após 3 segundos
        setTimeout(() => {
            notification.fadeOut(300, function() {
                $(this).remove();
            });
        }, 3000);
    }

    // Inicializar aplicativo
    initApp();
});