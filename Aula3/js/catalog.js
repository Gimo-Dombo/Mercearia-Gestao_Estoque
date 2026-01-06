/**
 * Catálogo de Produtos - Interatividade
 * Versão: 1.0.0
 * Autor: Seu Nome
 */

class ProductCatalog {
    constructor() {
        this.initElements();
        this.initEvents();
        this.checkUrlParams();
        this.initModals();
    }
    
    initElements() {
        // Elementos principais
        this.$body = $('body');
        this.$productGrid = $('.product-grid');
        this.$productCards = $('.product-card');
        this.$tabButtons = $('.tab-btn');
        this.$searchInput = $('#search-input');
        this.$categoryFilter = $('#category-filter');
        this.$clearSearch = $('#clear-search');
        this.$resetFilters = $('.btn-reset-filters');
        this.$pageLoader = $('.page-loader');
        
        // Configurações
        this.animationDuration = 300;
        this.loaderTimeout = null;
    }
    
    initEvents() {
        // Filtro por abas de categoria
        this.$tabButtons.on('click', (e) => this.filterByCategory(e));
        
        // Filtro por pesquisa
        this.$searchInput.on('input', () => this.filterBySearch());
        this.$clearSearch.on('click', () => this.clearSearch());
        
        // Filtro por dropdown de categoria
        this.$categoryFilter.on('change', () => this.filterByDropdown());
        
        // Resetar filtros
        this.$resetFilters.on('click', () => this.resetAllFilters());
        
        // Clicar na imagem do produto
        $('.product-image').on('click', (e) => this.handleProductClick(e));
        
        // Adicionar ao carrinho
        $('.btn-add-to-cart').on('click', (e) => this.addToCart(e));
        
        // Mostrar loader ao navegar
        $(window).on('beforeunload', () => {
            this.showLoader();
        });
        
        // Esconder loader quando a página carregar
        $(window).on('load', () => {
            clearTimeout(this.loaderTimeout);
            this.loaderTimeout = setTimeout(() => {
                this.hideLoader();
            }, 500);
        });
    }
    
    initModals() {
        // Inicializar modais
        $('[data-modal]').on('click', (e) => {
            e.preventDefault();
            const modalId = $(e.currentTarget).data('modal');
            this.openModal(modalId);
        });
        
        $('.modal-close, .modal').on('click', (e) => {
            if ($(e.target).hasClass('modal') || $(e.target).hasClass('modal-close')) {
                this.closeModal($(e.currentTarget).closest('.modal'));
            }
        });
        
        $(document).on('keyup', (e) => {
            if (e.key === 'Escape') {
                $('.modal').each((index, modal) => {
                    this.closeModal($(modal));
                });
            }
        });
    }
    
    filterByCategory(e) {
        const $button = $(e.currentTarget);
        const categoryId = $button.data('category');
        
        // Ativar aba clicada
        this.$tabButtons.removeClass('active');
        $button.addClass('active');
        
        // Atualizar dropdown para corresponder
        this.$categoryFilter.val(categoryId === 'all' ? '' : categoryId);
        
        // Filtrar produtos
        if (categoryId === 'all') {
            this.$productCards.removeClass('filtered').fadeIn(this.animationDuration);
        } else {
            this.$productCards.removeClass('filtered').fadeOut(this.animationDuration);
            $(`.product-card[data-category="${categoryId}"]`)
                .addClass('filtered')
                .fadeIn(this.animationDuration);
        }
        
        // Atualizar URL sem recarregar
        const newUrl = categoryId === 'all' ? 
            window.location.pathname : 
            `${window.location.pathname}?categoria=${categoryId}`;
        
        history.pushState(null, '', newUrl);
        
        // Verificar se há produtos visíveis
        this.checkVisibleProducts();
    }
    
    filterBySearch() {
        const searchTerm = this.$searchInput.val().toLowerCase();
        
        if (searchTerm.length > 0) {
            this.$clearSearch.fadeIn();
        } else {
            this.$clearSearch.fadeOut();
        }
        
        this.$productCards.each((index, card) => {
            const $card = $(card);
            const productName = $card.find('.product-title').text().toLowerCase();
            const productDesc = $card.find('.product-description').text().toLowerCase();
            
            if (productName.includes(searchTerm) || productDesc.includes(searchTerm)) {
                $card.addClass('search-match').fadeIn(this.animationDuration);
            } else {
                $card.removeClass('search-match').fadeOut(this.animationDuration);
            }
        });
        
        this.checkVisibleProducts();
    }
    
    filterByDropdown() {
        const categoryId = this.$categoryFilter.val();
        
        if (!categoryId) {
            // Mostrar todos os produtos
            this.$productCards.removeClass('filtered').fadeIn(this.animationDuration);
            
            // Ativar aba "Todos"
            this.$tabButtons.removeClass('active');
            this.$tabButtons.first().addClass('active');
            
            // Atualizar URL
            history.pushState(null, '', window.location.pathname);
        } else {
            // Filtrar por categoria selecionada
            this.$productCards.removeClass('filtered').fadeOut(this.animationDuration);
            $(`.product-card[data-category="${categoryId}"]`)
                .addClass('filtered')
                .fadeIn(this.animationDuration);
                
            // Ativar aba correspondente
            this.$tabButtons.removeClass('active');
            $(`.tab-btn[data-category="${categoryId}"]`).addClass('active');
            
            // Atualizar URL
            history.pushState(null, '', `${window.location.pathname}?categoria=${categoryId}`);
        }
        
        this.checkVisibleProducts();
    }
    
    clearSearch() {
        this.$searchInput.val('').trigger('input');
        this.$clearSearch.fadeOut();
    }
    
    resetAllFilters() {
        this.clearSearch();
        this.$categoryFilter.val('').trigger('change');
        this.$tabButtons.removeClass('active');
        this.$tabButtons.first().addClass('active');
        history.pushState(null, '', window.location.pathname);
    }
    
    checkVisibleProducts() {
        const visibleProducts = $('.product-card:visible').length;
        
        if (visibleProducts === 0) {
            $('.empty-state').fadeIn();
        } else {
            $('.empty-state').fadeOut();
        }
    }
    
    checkUrlParams() {
        const urlParams = new URLSearchParams(window.location.search);
        const categoriaParam = urlParams.get('categoria');
        
        if (categoriaParam) {
            const $tabToActivate = $(`.tab-btn[data-category="${categoriaParam}"]`);
            if ($tabToActivate.length) {
                $tabToActivate.trigger('click');
            }
        }
    }
    
    handleProductClick(e) {
        const $target = $(e.currentTarget);
        
        if ($target.data('href')) {
            // Usuário logado - redirecionar para detalhes
            window.location.href = $target.data('href');
        } else if ($target.data('modal')) {
            // Usuário não logado - mostrar modal de login
            e.preventDefault();
            this.openModal($target.data('modal'));
        }
    }
    
    addToCart(e) {
        e.preventDefault();
        const $button = $(e.currentTarget);
        
        if ($button.data('modal')) {
            // Usuário não logado - mostrar modal de login
            this.openModal($button.data('modal'));
            return;
        }
        
        const productId = $button.data('id');
        
        // Mostrar feedback visual
        $button.html('<i class="fas fa-spinner fa-spin"></i> Adicionando...')
               .prop('disabled', true);
        
        // Simular requisição AJAX (substitua pela sua implementação real)
        setTimeout(() => {
            $button.html('<i class="fas fa-check"></i> Adicionado!')
                   .addClass('added');
            
            // Atualizar contador do carrinho (se existir)
            this.updateCartCounter(1);
            
            // Resetar botão após alguns segundos
            setTimeout(() => {
                $button.html('<i class="fas fa-cart-plus"></i> Adicionar')
                       .removeClass('added')
                       .prop('disabled', false);
            }, 2000);
        }, 1000);
    }
    
    updateCartCounter(quantity) {
        const $cartCounter = $('.cart-counter');
        if ($cartCounter.length) {
            const current = parseInt($cartCounter.text()) || 0;
            $cartCounter.text(current + quantity).addClass('pulse');
            
            setTimeout(() => {
                $cartCounter.removeClass('pulse');
            }, 500);
        }
    }
    
    openModal(modalId) {
        $(`#${modalId}`).fadeIn().css('display', 'flex');
        $('body').css('overflow', 'hidden');
    }
    
    closeModal($modal) {
        $modal.fadeOut();
        $('body').css('overflow', 'auto');
    }
    
    showLoader() {
        this.$pageLoader.fadeIn();
    }
    
    hideLoader() {
        this.$pageLoader.fadeOut();
    }
}

// Inicializar quando o DOM estiver pronto
$(document).ready(() => {
    new ProductCatalog();
    
    // Adicionar efeito de hover nos cards de produto
    $('.product-card').hover(
        function() {
            $(this).addClass('hover').find('.product-actions').fadeIn(200);
        },
        function() {
            $(this).removeClass('hover').find('.product-actions').fadeOut(200);
        }
    );
    
    // Suavizar rolagem para topo
    $('a[href="#top"]').on('click', (e) => {
        e.preventDefault();
        $('html, body').animate({ scrollTop: 0 }, 'smooth');
    });
});