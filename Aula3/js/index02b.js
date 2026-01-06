// Sistema de Exibição de Produtos - Mercearia Dombo
$(document).ready(function() {
    // Configurações iniciais
    const config = {
        defaultMode: 'fullscreen',
        transitionSpeed: 5000,
        theme: 'light',
        showPrices: true,
        showStock: true,
        currentCategory: 'all'
    };
    
    // Estado do sistema
    const state = {
        products: [],
        promotions: [],
        currentIndex: 0,
        slideInterval: null,
        isOnline: true,
        lastUpdate: new Date(),
        adminPanelOpen: false
    };
    
    // Inicialização do sistema
    function initSystem() {
        loadConfig();
        setupEventListeners();
        checkNetworkStatus();
        loadProducts();
        loadPromotions();
        updateClock();
        setInterval(updateClock, 1000);
        setInterval(checkNetworkStatus, 30000);
        setInterval(updateSystemInfo, 60000);
        
        // Iniciar modo padrão
        switch(config.defaultMode) {
            case 'fullscreen':
                startFullscreenMode();
                break;
            case 'grid':
                showGridMode();
                break;
            case 'mixed':
                showMixedMode();
                break;
            case 'slideshow':
                startSlideshowMode();
                break;
            default:
                startFullscreenMode();
        }
    }
    
    // Carregar configurações do sistema
    function loadConfig() {
        // Pode ser carregado via AJAX ou localStorage
        const savedConfig = localStorage.getItem('displayConfig');
        if (savedConfig) {
            Object.assign(config, JSON.parse(savedConfig));
            applyConfig();
        }
    }
    
    // Aplicar configurações visuais
    function applyConfig() {
        // Aplicar tema
        document.documentElement.setAttribute('data-theme', config.theme);
        
        // Aplicar velocidade
        $('.speed-value').text(config.transitionSpeed / 1000 + 's');
        
        // Ativar modo selecionado
        $('.view-modes button').removeClass('active');
        $(`#${config.defaultMode}-mode`).addClass('active');
        
        // Salvar no localStorage
        localStorage.setItem('displayConfig', JSON.stringify(config));
    }
    
    // Configurar listeners de eventos
    function setupEventListeners() {
        // Botões de modo
        $('#fullscreen-mode').click(() => {
            config.defaultMode = 'fullscreen';
            applyConfig();
            startFullscreenMode();
        });
        
        $('#grid-mode').click(() => {
            config.defaultMode = 'grid';
            applyConfig();
            showGridMode();
        });
        
        $('#mixed-mode').click(() => {
            config.defaultMode = 'mixed';
            applyConfig();
            showMixedMode();
        });
        
        $('#slideshow-mode').click(() => {
            config.defaultMode = 'slideshow';
            applyConfig();
            startSlideshowMode();
        });
        
        // Controles de configuração
        $('#change-theme').click(toggleTheme);
        $('#change-speed').click(changeTransitionSpeed);
        $('#product-category').change(updateProductCategory);
        
        // Painel admin
        $('#admin-panel').click(toggleAdminPanel);
        $('.close-panel').click(toggleAdminPanel);
        $('.tab-btn').click(switchAdminTab);
        
        // Eventos de teclado
        $(document).keydown(function(e) {
            // Espaço: pausar/continuar slideshow
            if (e.keyCode === 32) {
                e.preventDefault();
                toggleSlideshow();
            }
            
            // Setas: navegar entre produtos
            if (e.keyCode === 37) { // Esquerda
                navigateProducts(-1);
            } else if (e.keyCode === 39) { // Direita
                navigateProducts(1);
            }
        });
    }
    
    // Carregar produtos via AJAX
    function loadProducts() {
        showLoading();
        
        $.ajax({
            url: 'api/produtos.php',
            dataType: 'json',
            data: { category: config.currentCategory },
            success: function(data) {
                if (data.success && data.products.length > 0) {
                    state.products = data.products;
                    state.lastUpdate = new Date();
                    updateLastUpdateTime();
                    renderCurrentMode();
                } else {
                    showErrorMessage('Nenhum produto disponível');
                }
            },
            error: function() {
                showErrorMessage('Erro ao carregar produtos');
                state.isOnline = false;
                updateNetworkStatus();
            }
        });
    }
    
    // Carregar promoções
    function loadPromotions() {
        $.getJSON('api/promocoes.php', function(data) {
            if (data.success) {
                state.promotions = data.promotions;
                updatePromoBar();
            }
        });
    }
    
    // Modo tela cheia
    function startFullscreenMode() {
        clearSlideInterval();
        state.currentIndex = 0;
        renderFullscreenSlide();
        
        state.slideInterval = setInterval(() => {
            state.currentIndex = (state.currentIndex + 1) % state.products.length;
            renderFullscreenSlide();
        }, config.transitionSpeed);
    }
    
    // Renderizar slide tela cheia
    function renderFullscreenSlide() {
        if (!state.products[state.currentIndex]) return;
        
        const product = state.products[state.currentIndex];
        const priceVisibility = config.showPrices ? '' : 'hidden';
        const stockVisibility = config.showStock ? '' : 'hidden';
        
        const html = `
            <div class="fullscreen-item">
                <div class="product-image">
                    ${product.imagem ? 
                        `<img src="${product.imagem}" alt="${product.nome}" class="product-img">` : 
                        '<div class="no-image"><i class="fas fa-box-open"></i></div>'}
                    ${product.data_validade && new Date(product.data_validade) < new Date() ? 
                        '<div class="expired-badge">Vencido</div>' : ''}
                </div>
                
                <div class="product-details">
                    <h2>${product.nome}</h2>
                    
                    <div class="product-meta">
                        <span class="product-code">Cód: ${product.codigo_barras || 'N/A'}</span>
                        ${product.categoria ? `<span class="product-category">${product.categoria}</span>` : ''}
                    </div>
                    
                    <div class="product-description">${product.descricao || 'Descrição não disponível'}</div>
                    
                    <div class="product-pricing ${priceVisibility}">
                        <div class="price">${formatPrice(product.preco_venda)}</div>
                        ${product.preco_original ? 
                            `<div class="original-price">${formatPrice(product.preco_original)}</div>` : ''}
                    </div>
                    
                    <div class="product-stock ${stockVisibility}">
                        <div class="stock-level">
                            <div class="stock-bar" style="width: ${calculateStockPercentage(product)}%"></div>
                        </div>
                        <div class="stock-info">
                            Estoque: ${product.quantidade_estoque} ${product.unidade_medida}
                        </div>
                    </div>
                </div>
                
                <div class="product-controls">
                    <button class="nav-btn prev-btn" onclick="navigateProducts(-1)"><i class="fas fa-chevron-left"></i></button>
                    <div class="slide-counter">${state.currentIndex + 1}/${state.products.length}</div>
                    <button class="nav-btn next-btn" onclick="navigateProducts(1)"><i class="fas fa-chevron-right"></i></button>
                </div>
            </div>
        `;
        
        $('#display-area').html(html);
        updateDynamicTitle(product.nome);
    }
    
    // Modo grade
    function showGridMode() {
        clearSlideInterval();
        
        const priceVisibility = config.showPrices ? '' : 'hidden';
        const stockVisibility = config.showStock ? '' : 'hidden';
        
        let html = '<div class="grid-container">';
        
        state.products.forEach((product, index) => {
            html += `
                <div class="grid-item" data-id="${product.id}">
                    <div class="product-image">
                        ${product.imagem ? 
                            `<img src="${product.imagem}" alt="${product.nome}" class="product-img">` : 
                            '<div class="no-image"><i class="fas fa-box-open"></i></div>'}
                        ${product.data_validade && new Date(product.data_validade) < new Date() ? 
                            '<div class="expired-badge">Vencido</div>' : ''}
                    </div>
                    
                    <h3>${product.nome}</h3>
                    
                    <div class="product-meta">
                        <span class="product-code">${product.codigo_barras || ''}</span>
                    </div>
                    
                    <div class="product-pricing ${priceVisibility}">
                        <div class="price">${formatPrice(product.preco_venda)}</div>
                        ${product.preco_original ? 
                            `<div class="original-price">${formatPrice(product.preco_original)}</div>` : ''}
                    </div>
                    
                    <div class="product-stock ${stockVisibility}">
                        <div class="stock-info">
                            ${product.quantidade_estoque} ${product.unidade_medida}
                        </div>
                    </div>
                    
                    <button class="quick-view-btn" data-id="${product.id}">
                        <i class="fas fa-eye"></i> Ver detalhes
                    </button>
                </div>
            `;
        });
        
        html += '</div>';
        $('#display-area').html(html);
        updateDynamicTitle('Todos os Produtos');
        
        // Adicionar eventos para quick view
        $('.quick-view-btn').click(function() {
            const productId = $(this).data('id');
            showQuickView(productId);
        });
    }
    
    // Modo misto
    function showMixedMode() {
        clearSlideInterval();
        
        if (state.products.length === 0) return;
        
        const featured = state.products[0];
        const priceVisibility = config.showPrices ? '' : 'hidden';
        const stockVisibility = config.showStock ? '' : 'hidden';
        
        let html = `
            <div class="mixed-container">
                <div class="featured-item">
                    <div class="product-image">
                        ${featured.imagem ? 
                            `<img src="${featured.imagem}" alt="${featured.nome}" class="product-img">` : 
                            '<div class="no-image"><i class="fas fa-box-open"></i></div>'}
                        ${featured.data_validade && new Date(featured.data_validade) < new Date() ? 
                            '<div class="expired-badge">Vencido</div>' : ''}
                    </div>
                    
                    <div class="product-details">
                        <h2>${featured.nome}</h2>
                        <div class="product-meta">
                            <span class="product-code">Cód: ${featured.codigo_barras || 'N/A'}</span>
                            ${featured.categoria ? `<span class="product-category">${featured.categoria}</span>` : ''}
                        </div>
                        
                        <div class="product-description">${featured.descricao || 'Descrição não disponível'}</div>
                        
                        <div class="product-pricing ${priceVisibility}">
                            <div class="price">${formatPrice(featured.preco_venda)}</div>
                            ${featured.preco_original ? 
                                `<div class="original-price">${formatPrice(featured.preco_original)}</div>` : ''}
                        </div>
                        
                        <div class="product-stock ${stockVisibility}">
                            <div class="stock-level">
                                <div class="stock-bar" style="width: ${calculateStockPercentage(featured)}%"></div>
                            </div>
                            <div class="stock-info">
                                Estoque: ${featured.quantidade_estoque} ${featured.unidade_medida}
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="other-items-title">
                    <h3>Outros Produtos</h3>
                </div>
                
                <div class="other-items">
        `;
        
        // Demais produtos
        for (let i = 1; i < Math.min(state.products.length, 9); i++) {
            const product = state.products[i];
            html += `
                <div class="other-item" data-id="${product.id}">
                    <div class="product-image">
                        ${product.imagem ? 
                            `<img src="${product.imagem}" alt="${product.nome}" class="product-img">` : 
                            '<div class="no-image"><i class="fas fa-box-open"></i></div>'}
                    </div>
                    
                    <h4>${product.nome}</h4>
                    
                    <div class="product-pricing ${priceVisibility}">
                        <div class="price">${formatPrice(product.preco_venda)}</div>
                    </div>
                    
                    <button class="quick-view-btn" data-id="${product.id}">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>
            `;
        }
        
        html += '</div></div>';
        $('#display-area').html(html);
        updateDynamicTitle(featured.nome);
        
        // Adicionar eventos para quick view
        $('.quick-view-btn').click(function() {
            const productId = $(this).data('id');
            showQuickView(productId);
        });
    }
    
    // Modo apresentação (slideshow)
    function startSlideshowMode() {
        clearSlideInterval();
        state.currentIndex = 0;
        renderSlideshowSlide();
        
        state.slideInterval = setInterval(() => {
            state.currentIndex = (state.currentIndex + 1) % state.products.length;
            renderSlideshowSlide();
        }, config.transitionSpeed);
    }
    
    // Renderizar slide do slideshow
    function renderSlideshowSlide() {
        if (!state.products[state.currentIndex]) return;
        
        const product = state.products[state.currentIndex];
        const priceVisibility = config.showPrices ? '' : 'hidden';
        
        const html = `
            <div class="slideshow-item">
                <div class="slideshow-background"></div>
                
                <div class="slideshow-content">
                    <div class="product-image">
                        ${product.imagem ? 
                            `<img src="${product.imagem}" alt="${product.nome}" class="product-img">` : 
                            '<div class="no-image"><i class="fas fa-box-open"></i></div>'}
                    </div>
                    
                    <div class="product-info">
                        <h2>${product.nome}</h2>
                        <div class="product-description">${product.descricao || ''}</div>
                        
                        <div class="product-pricing ${priceVisibility}">
                            <div class="price">${formatPrice(product.preco_venda)}</div>
                            ${product.preco_original ? 
                                `<div class="original-price">${formatPrice(product.preco_original)}</div>` : ''}
                        </div>
                        
                        <div class="slideshow-counter">${state.currentIndex + 1}/${state.products.length}</div>
                    </div>
                </div>
            </div>
        `;
        
        $('#display-area').html(html);
        updateDynamicTitle(product.nome);
    }
    
    // Navegar entre produtos
    function navigateProducts(direction) {
        state.currentIndex = (state.currentIndex + direction + state.products.length) % state.products.length;
        
        if (config.defaultMode === 'fullscreen' || config.defaultMode === 'slideshow') {
            renderCurrentMode();
            resetSlideInterval();
        }
    }
    
    // Mostrar quick view
    function showQuickView(productId) {
        const product = state.products.find(p => p.id == productId);
        if (!product) return;
        
        const priceVisibility = config.showPrices ? '' : 'hidden';
        const stockVisibility = config.showStock ? '' : 'hidden';
        
        const html = `
            <div class="quick-view">
                <div class="product-image">
                    ${product.imagem ? 
                        `<img src="${product.imagem}" alt="${product.nome}" class="product-img">` : 
                        '<div class="no-image"><i class="fas fa-box-open"></i></div>'}
                    ${product.data_validade && new Date(product.data_validade) < new Date() ? 
                        '<div class="expired-badge">Vencido</div>' : ''}
                </div>
                
                <div class="product-details">
                    <h2>${product.nome}</h2>
                    
                    <div class="product-meta">
                        <span class="product-code">Cód: ${product.codigo_barras || 'N/A'}</span>
                        ${product.categoria ? `<span class="product-category">${product.categoria}</span>` : ''}
                    </div>
                    
                    <div class="product-description">${product.descricao || 'Descrição não disponível'}</div>
                    
                    <div class="product-specs">
                        <div class="spec">
                            <span class="spec-label">Tipo:</span>
                            <span class="spec-value">${product.tipo_quantidade}</span>
                        </div>
                        
                        <div class="spec">
                            <span class="spec-label">Unidade:</span>
                            <span class="spec-value">${product.unidade_medida}</span>
                        </div>
                        
                        <div class="spec">
                            <span class="spec-label">Fornecedor:</span>
                            <span class="spec-value">${product.fornecedor || 'N/A'}</span>
                        </div>
                        
                        ${product.data_validade ? `
                            <div class="spec">
                                <span class="spec-label">Validade:</span>
                                <span class="spec-value ${new Date(product.data_validade) < new Date() ? 'expired' : ''}">
                                    ${formatDate(product.data_validade)}
                                </span>
                            </div>
                        ` : ''}
                    </div>
                    
                    <div class="product-pricing ${priceVisibility}">
                        <div class="price">${formatPrice(product.preco_venda)}</div>
                        ${product.preco_original ? 
                            `<div class="original-price">${formatPrice(product.preco_original)}</div>` : ''}
                    </div>
                    
                    <div class="product-stock ${stockVisibility}">
                        <div class="stock-level">
                            <div class="stock-bar" style="width: ${calculateStockPercentage(product)}%"></div>
                        </div>
                        <div class="stock-info">
                            Estoque: ${product.quantidade_estoque} ${product.unidade_medida}
                            ${product.estoque_minimo ? 
                                `(Mínimo: ${product.estoque_minimo})` : ''}
                        </div>
                    </div>
                </div>
                
                <button class="close-quick-view"><i class="fas fa-times"></i></button>
            </div>
        `;
        
        $('#display-area').append(`<div class="quick-view-overlay">${html}</div>`);
        
        $('.close-quick-view').click(function() {
            $('.quick-view-overlay').remove();
        });
    }
    
    // Renderizar o modo atual
    function renderCurrentMode() {
        switch(config.defaultMode) {
            case 'fullscreen':
                renderFullscreenSlide();
                break;
            case 'grid':
                showGridMode();
                break;
            case 'mixed':
                showMixedMode();
                break;
            case 'slideshow':
                renderSlideshowSlide();
                break;
        }
    }
    
    // Limpar intervalo do slideshow
    function clearSlideInterval() {
        if (state.slideInterval) {
            clearInterval(state.slideInterval);
            state.slideInterval = null;
        }
    }
    
    // Reiniciar intervalo do slideshow
    function resetSlideInterval() {
        clearSlideInterval();
        
        if (config.defaultMode === 'fullscreen' || config.defaultMode === 'slideshow') {
            state.slideInterval = setInterval(() => {
                state.currentIndex = (state.currentIndex + 1) % state.products.length;
                renderCurrentMode();
            }, config.transitionSpeed);
        }
    }
    
    // Pausar/continuar slideshow
    function toggleSlideshow() {
        if (state.slideInterval) {
            clearSlideInterval();
            showNotification('Slideshow pausado');
        } else {
            resetSlideInterval();
            showNotification('Slideshow continuado');
        }
    }
    
    // Alternar tema
    function toggleTheme() {
        const themes = ['light', 'dark', 'blue', 'green'];
        const currentIndex = themes.indexOf(config.theme);
        config.theme = themes[(currentIndex + 1) % themes.length];
        applyConfig();
        
        // Mostrar notificação
        const themeNames = {
            'light': 'Claro',
            'dark': 'Escuro',
            'blue': 'Azul',
            'green': 'Verde'
        };
        showNotification(`Tema alterado para ${themeNames[config.theme]}`);
    }
    
    // Alterar velocidade de transição
    function changeTransitionSpeed() {
        const speeds = [3000, 5000, 8000, 10000];
        const currentIndex = speeds.indexOf(config.transitionSpeed);
        config.transitionSpeed = speeds[(currentIndex + 1) % speeds.length];
        applyConfig();
        resetSlideInterval();
        
        showNotification(`Velocidade alterada para ${config.transitionSpeed / 1000} segundos`);
    }
    
    // Atualizar categoria de produtos
    function updateProductCategory() {
        config.currentCategory = $(this).val();
        loadProducts();
    }
    
    // Verificar status da rede
    function checkNetworkStatus() {
        // Simulação - em produção, usar uma chamada AJAX real
        const online = Math.random() > 0.1; // 90% de chance de estar online
        
        if (online !== state.isOnline) {
            state.isOnline = online;
            updateNetworkStatus();
            
            if (online) {
                showNotification('Conexão restabelecida');
                loadProducts();
            } else {
                showNotification('Sem conexão com a internet', 'error');
            }
        }
    }
    
    // Atualizar indicador de status da rede
    function updateNetworkStatus() {
        const $status = $('#network-status');
        $status.html(state.isOnline ? 
            '<i class="fas fa-wifi"></i> Online' : 
            '<i class="fas fa-wifi-slash"></i> Offline');
        $status.toggleClass('online', state.isOnline);
    }
    
    // Atualizar hora da última atualização
    function updateLastUpdateTime() {
        $('.update-time').text(state.lastUpdate.toLocaleTimeString());
    }
    
    // Atualizar barra de promoções
    function updatePromoBar() {
        if (state.promotions.length > 0) {
            const promoText = state.promotions.map(p => p.mensagem).join(' ••• ');
            $('.promo-scroll').html(promoText);
            
            // Animar a barra de promoções
            animatePromoBar();
        }
    }
    
    // Animar barra de promoções
    function animatePromoBar() {
        const $promoScroll = $('.promo-scroll');
        const textWidth = $promoScroll.width();
        const containerWidth = $('.promo-bar').width();
        
        if (textWidth > containerWidth) {
            const duration = (textWidth / 50) * 1000; // Velocidade baseada no comprimento do texto
            
            $promoScroll.css('transition', 'none');
            $promoScroll.css('transform', 'translateX(0)');
            
            setTimeout(() => {
                $promoScroll.css('transition', `transform ${duration}ms linear`);
                $promoScroll.css('transform', `translateX(-${textWidth - containerWidth}px)`);
            }, 50);
            
            // Reiniciar a animação quando terminar
            setTimeout(animatePromoBar, duration + 2000);
        }
    }
    
    // Atualizar informações do sistema
    function updateSystemInfo() {
        // Simular dados do sistema
        $('#ram-usage').text(Math.floor(Math.random() * 30 + 20) + '%');
        $('#cpu-usage').text(Math.floor(Math.random() * 30 + 10) + '%');
        
        // Atualizar tempo de atividade (simulado)
        const hours = Math.floor((Date.now() - state.lastUpdate) / 3600000);
        $('#system-uptime').text(`${hours}h`);
    }
    
    // Atualizar relógio e data
    function updateClock() {
        const now = new Date();
        const timeStr = now.toLocaleTimeString('pt-PT', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
        const dateStr = now.toLocaleDateString('pt-PT', { 
            weekday: 'long', 
            year: 'numeric', 
            month: 'long', 
            day: 'numeric' 
        });
        
        $('#clock').text(timeStr);
        $('#date').text(dateStr.charAt(0).toUpperCase() + dateStr.slice(1));
    }
    
    // Atualizar título dinâmico
    function updateDynamicTitle(title) {
        $('.dynamic-title').text(title || $('.dynamic-title').data('default'));
    }
    
    // Mostrar animação de carregamento
    function showLoading() {
        $('#display-area').html(`
            <div class="loading-animation">
                <div class="spinner"></div>
                <p>Carregando produtos...</p>
            </div>
        `);
    }
    
    // Mostrar mensagem de erro
    function showErrorMessage(message) {
        $('#display-area').html(`
            <div class="error-message">
                <i class="fas fa-exclamation-triangle"></i>
                <p>${message}</p>
                <button class="retry-btn" onclick="location.reload()">Tentar novamente</button>
            </div>
        `);
    }
    
    // Mostrar notificação
    function showNotification(message, type = 'info') {
        const $notification = $(`
            <div class="notification ${type}">
                <i class="fas fa-${type === 'error' ? 'exclamation-circle' : 'info-circle'}"></i>
                <span>${message}</span>
            </div>
        `);
        
        $('body').append($notification);
        
        setTimeout(() => {
            $notification.addClass('hide');
            setTimeout(() => $notification.remove(), 500);
        }, 3000);
    }
    
    // Alternar painel de administração
    function toggleAdminPanel() {
        state.adminPanelOpen = !state.adminPanelOpen;
        $('.admin-panel-overlay').toggleClass('active', state.adminPanelOpen);
        
        if (state.adminPanelOpen) {
            loadAdminStats();
            loadAdminProducts();
        }
    }
    
    // Alternar abas do painel admin
    function switchAdminTab() {
        const tabId = $(this).data('tab');
        
        $('.tab-btn').removeClass('active');
        $(this).addClass('active');
        
        $('.tab-content').removeClass('active');
        $(`#${tabId}-tab`).addClass('active');
    }
    
    // Carregar estatísticas para o painel admin
    function loadAdminStats() {
        // Simular dados
        $('#total-products').text(state.products.length);
        $('#today-sales').text(formatPrice(Math.random() * 5000 + 1000));
        $('#online-clients').text(Math.floor(Math.random() * 10) + 1);
        
        // Criar gráficos
        createProductsChart();
        createSalesChart();
        createClientsChart();
    }
    
    // Carregar produtos para o painel admin
    function loadAdminProducts() {
        let html = '';
        
        state.products.forEach(product => {
            html += `
                <div class="admin-product-item" data-id="${product.id}">
                    <div class="product-image">
                        ${product.imagem ? 
                            `<img src="${product.imagem}" alt="${product.nome}">` : 
                            '<div class="no-image"><i class="fas fa-box-open"></i></div>'}
                    </div>
                    
                    <div class="product-info">
                        <h4>${product.nome}</h4>
                        <div class="product-meta">
                            <span class="product-code">${product.codigo_barras || ''}</span>
                            <span class="product-category">${product.categoria || ''}</span>
                        </div>
                    </div>
                    
                    <div class="product-stock">
                        <div class="stock-level">
                            <div class="stock-bar" style="width: ${calculateStockPercentage(product)}%"></div>
                        </div>
                    </div>
                    
                    <div class="product-actions">
                        <button class="edit-btn" data-id="${product.id}"><i class="fas fa-edit"></i></button>
                        <button class="delete-btn" data-id="${product.id}"><i class="fas fa-trash"></i></button>
                    </div>
                </div>
            `;
        });
        
        $('#admin-product-list').html(html);
    }
    
    // Criar gráfico de produtos
    function createProductsChart() {
        const ctx = $('#products-chart');
        if (!ctx.length) return;
        
        new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: ['Disponível', 'Em Falta'],
                datasets: [{
                    data: [
                        state.products.filter(p => p.quantidade_estoque > 0).length,
                        state.products.filter(p => p.quantidade_estoque <= 0).length
                    ],
                    backgroundColor: ['#4CAF50', '#F44336']
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '70%',
                plugins: {
                    legend: {
                        display: false
                    }
                }
            }
        });
    }
    
    // Criar gráfico de vendas
    function createSalesChart() {
        const ctx = $('#sales-chart');
        if (!ctx.length) return;
        
        // Dados simulados para a semana
        const days = ['Dom', 'Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb'];
        const salesData = days.map(() => Math.floor(Math.random() * 5000) + 1000);
        
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: days,
                datasets: [{
                    data: salesData,
                    borderColor: '#2196F3',
                    tension: 0.3,
                    fill: true,
                    backgroundColor: 'rgba(33, 150, 243, 0.1)'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });
    }
    
    // Criar gráfico de clientes
    function createClientsChart() {
        const ctx = $('#clients-chart');
        if (!ctx.length) return;
        
        // Dados simulados por horário
        const hours = Array.from({length: 12}, (_, i) => `${i + 7}h`);
        const clientsData = hours.map(() => Math.floor(Math.random() * 10) + 1);
        
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: hours,
                datasets: [{
                    data: clientsData,
                    backgroundColor: '#9C27B0'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1
                        }
                    }
                }
            }
        });
    }
    
    // Funções auxiliares
    function formatPrice(price, currency = 'MT') {
        return parseFloat(price).toFixed(2).replace('.', ',') + ' ' + currency;
    }
    
    function calculateStockPercentage(product) {
        if (!product.estoque_minimo || product.estoque_minimo <= 0) return 100;
        return Math.min(100, (product.quantidade_estoque / product.estoque_minimo) * 100);
    }
    
    function formatDate(dateString) {
        if (!dateString) return 'N/A';
        const date = new Date(dateString);
        return date.toLocaleDateString('pt-PT');
    }
    
    // Inicializar o sistema
    initSystem();
    
    // Expor funções globais necessárias
    window.navigateProducts = navigateProducts;
});