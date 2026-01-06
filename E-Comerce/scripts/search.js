// scripts/search.js
$(document).ready(function() {
    // Sistema de Busca Avançada
    let searchIndex = [];
    let searchFilters = {
        category: 'all',
        minPrice: 0,
        maxPrice: 10000,
        sortBy: 'relevance',
        sellers: [],
        rating: 0
    };
    
    // Inicializar sistema de busca
    function initSearchSystem() {
        buildSearchIndex();
        setupSearchEvents();
    }
    
    // Construir índice de busca
    function buildSearchIndex() {
        // Em produção, isso viria da API
        searchIndex = sampleProducts.map(product => ({
            id: product.id,
            name: product.name,
            description: `Produto de ${product.category} vendido por ${product.seller}`,
            category: product.category,
            seller: product.seller,
            price: product.price,
            tags: [product.category, product.seller.toLowerCase().split(' ')[0]]
        }));
    }
    
    // Configurar eventos de busca
    function setupSearchEvents() {
        // Busca em tempo real
        $('#searchInput').on('input', debounce(function() {
            const query = $(this).val().trim();
            if (query.length >= 2) {
                showSearchSuggestions(query);
            } else {
                hideSearchSuggestions();
            }
        }, 300));
        
        // Busca ao pressionar Enter ou clicar no botão
        $('#searchBtn').click(performAdvancedSearch);
        $('#searchInput').keypress(function(e) {
            if (e.which === 13) {
                performAdvancedSearch();
            }
        });
        
        // Abrir filtros avançados
        $('#advancedSearchBtn').click(function(e) {
            e.preventDefault();
            openAdvancedFilters();
        });
    }
    
    // Debounce para busca em tempo real
    function debounce(func, wait) {
        let timeout;
        return function executedFunction(...args) {
            const later = () => {
                clearTimeout(timeout);
                func(...args);
            };
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
        };
    }
    
    // Mostrar sugestões de busca
    function showSearchSuggestions(query) {
        const results = searchProducts(query, 5);
        
        if (results.length === 0) {
            hideSearchSuggestions();
            return;
        }
        
        let suggestionsHTML = `
            <div class="search-suggestions">
                <div class="suggestions-header">
                    <h4>Sugestões</h4>
                    <button class="close-suggestions">&times;</button>
                </div>
                <div class="suggestions-list">
        `;
        
        results.forEach(result => {
            suggestionsHTML += `
                <div class="suggestion-item" data-id="${result.id}">
                    <i class="fas fa-search"></i>
                    <div>
                        <strong>${result.name}</strong>
                        <p>${result.category} • ${result.seller}</p>
                    </div>
                </div>
            `;
        });
        
        suggestionsHTML += `
                </div>
                <div class="suggestions-footer">
                    <button id="viewAllResults">Ver todos os resultados para "${query}"</button>
                </div>
            </div>
        `;
        
        // Remover sugestões anteriores
        $('.search-suggestions').remove();
        
        // Adicionar novas sugestões
        $('#searchInput').after(suggestionsHTML);
        
        // Configurar eventos
        $('.close-suggestions').click(hideSearchSuggestions);
        
        $('.suggestion-item').click(function() {
            const productId = $(this).data('id');
            viewProductDetails(productId);
            hideSearchSuggestions();
        });
        
        $('#viewAllResults').click(function() {
            performAdvancedSearch(query);
            hideSearchSuggestions();
        });
        
        // Fechar ao clicar fora
        $(document).on('click', function(e) {
            if (!$(e.target).closest('.search-bar, .search-suggestions').length) {
                hideSearchSuggestions();
            }
        });
    }
    
    // Esconder sugestões de busca
    function hideSearchSuggestions() {
        $('.search-suggestions').remove();
    }
    
    // Buscar produtos
    function searchProducts(query, limit = null) {
        if (!query.trim()) return [];
        
        const searchTerms = query.toLowerCase().split(' ');
        
        // Pesquisa por relevância
        const scoredResults = searchIndex.map(item => {
            let score = 0;
            
            // Verificar cada termo de busca
            searchTerms.forEach(term => {
                if (item.name.toLowerCase().includes(term)) score += 10;
                if (item.description.toLowerCase().includes(term)) score += 5;
                if (item.seller.toLowerCase().includes(term)) score += 3;
                if (item.tags.some(tag => tag.includes(term))) score += 2;
            });
            
            return { ...item, score };
        });
        
        // Filtrar e ordenar
        const filteredResults = scoredResults
            .filter(item => item.score > 0)
            .sort((a, b) => b.score - a.score);
        
        return limit ? filteredResults.slice(0, limit) : filteredResults;
    }
    
    // Realizar busca avançada
    function performAdvancedSearch(query = null) {
        const searchQuery = query || $('#searchInput').val().trim();
        
        if (!searchQuery) {
            showNotification('Por favor, digite algo para buscar.', 'warning');
            return;
        }
        
        // Mostrar tela de resultados
        showSearchResults(searchQuery);
    }
    
    // Mostrar resultados da busca
    function showSearchResults(query) {
        const results = searchProducts(query);
        
        const resultsHTML = `
            <div id="searchResultsModal" class="modal">
                <div class="modal-content search-results-modal" style="max-width: 1200px; max-height: 90vh;">
                    <span class="close-modal">&times;</span>
                    <div class="search-results-header">
                        <h2>Resultados para: "${query}"</h2>
                        <p>${results.length} produto${results.length !== 1 ? 's' : ''} encontrado${results.length !== 1 ? 's' : ''}</p>
                        <button id="advancedFiltersBtn" class="btn-outline">
                            <i class="fas fa-filter"></i> Filtros Avançados
                        </button>
                    </div>
                    
                    <div class="search-results-container">
                        <div class="results-sidebar">
                            <div class="filters-section">
                                <h4>Categoria</h4>
                                <div class="filter-options">
                                    <label>
                                        <input type="checkbox" name="category" value="clothing" checked> Roupas
                                    </label>
                                    <label>
                                        <input type="checkbox" name="category" value="shoes" checked> Calçados
                                    </label>
                                    <label>
                                        <input type="checkbox" name="category" value="cosmetics" checked> Cosméticos
                                    </label>
                                    <label>
                                        <input type="checkbox" name="category" value="accessories" checked> Acessórios
                                    </label>
                                </div>
                            </div>
                            
                            <div class="filters-section">
                                <h4>Faixa de Preço</h4>
                                <div class="price-range">
                                    <input type="range" id="priceRange" min="0" max="10000" value="10000">
                                    <div class="range-values">
                                        <span>0 Kz</span>
                                        <span id="maxPriceValue">10000 Kz</span>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="filters-section">
                                <h4>Ordenar por</h4>
                                <select id="sortResults">
                                    <option value="relevance">Relevância</option>
                                    <option value="price_asc">Preço: Menor para Maior</option>
                                    <option value="price_desc">Preço: Maior para Menor</option>
                                    <option value="newest">Mais Recentes</option>
                                    <option value="popular">Mais Populares</option>
                                </select>
                            </div>
                            
                            <button id="applyFiltersBtn" class="btn-primary">Aplicar Filtros</button>
                            <button id="resetFiltersBtn" class="btn-outline">Limpar Filtros</button>
                        </div>
                        
                        <div class="results-main">
                            <div class="results-grid" id="resultsGrid">
                                ${generateResultsGrid(results)}
                            </div>
                            
                            ${results.length === 0 ? 
                                '<div class="no-results"><p>Nenhum produto encontrado. Tente outros termos de busca.</p></div>' : 
                                ''
                            }
                        </div>
                    </div>
                </div>
            </div>
        `;
        
        $('body').append(resultsHTML);
        $('#searchResultsModal').fadeIn();
        
        // Configurar eventos
        $('#searchResultsModal .close-modal').click(function() {
            $('#searchResultsModal').fadeOut();
            setTimeout(() => $('#searchResultsModal').remove(), 300);
        });
        
        $('#advancedFiltersBtn').click(openAdvancedFilters);
        
        // Configurar filtros
        $('#priceRange').on('input', function() {
            $('#maxPriceValue').text($(this).val() + ' Kz');
        });
        
        $('#applyFiltersBtn').click(function() {
            applySearchFilters();
        });
        
        $('#resetFiltersBtn').click(function() {
            resetSearchFilters();
        });
    }
    
    // Gerar grid de resultados
    function generateResultsGrid(results) {
        if (results.length === 0) return '';
        
        let html = '';
        results.forEach(product => {
            const fullProduct = sampleProducts.find(p => p.id === product.id);
            if (fullProduct) {
                html += `
                    <div class="result-card">
                        <div class="result-image">
                            <img src="${fullProduct.image}" alt="${fullProduct.name}">
                        </div>
                        <div class="result-info">
                            <h3>${fullProduct.name}</h3>
                            <p class="result-category">${fullProduct.category}</p>
                            <p class="result-seller"><i class="fas fa-store"></i> ${fullProduct.seller}</p>
                            <p class="result-price">${fullProduct.price.toFixed(2)} Kz</p>
                            <div class="result-actions">
                                <button class="btn-primary btn-small add-to-cart" data-id="${fullProduct.id}">
                                    <i class="fas fa-cart-plus"></i> Adicionar
                                </button>
                                <button class="btn-outline btn-small view-details" data-id="${fullProduct.id}">
                                    <i class="fas fa-eye"></i> Ver
                                </button>
                            </div>
                        </div>
                    </div>
                `;
            }
        });
        
        return html;
    }
    
    // Abrir filtros avançados
    function openAdvancedFilters() {
        const filtersHTML = `
            <div id="advancedFiltersModal" class="modal">
                <div class="modal-content" style="max-width: 600px;">
                    <span class="close-modal">&times;</span>
                    <h2>Filtros Avançados</h2>
                    
                    <div class="advanced-filters">
                        <div class="filter-group">
                            <h4>Avaliação Mínima</h4>
                            <div class="rating-filter">
                                ${[5, 4, 3, 2, 1].map(rating => `
                                    <label class="rating-option">
                                        <input type="radio" name="minRating" value="${rating}">
                                        <div class="stars">
                                            ${'★'.repeat(rating)}${'☆'.repeat(5 - rating)}
                                        </div>
                                        <span>${rating}+ estrelas</span>
                                    </label>
                                `).join('')}
                            </div>
                        </div>
                        
                        <div class="filter-group">
                            <h4>Vendedores</h4>
                            <div class="sellers-filter">
                                <input type="text" id="searchSeller" placeholder="Buscar vendedor...">
                                <div class="sellers-list">
                                    ${[...new Set(sampleProducts.map(p => p.seller))].slice(0, 10).map(seller => `
                                        <label>
                                            <input type="checkbox" name="seller" value="${seller}">
                                            ${seller}
                                        </label>
                                    `).join('')}
                                </div>
                            </div>
                        </div>
                        
                        <div class="filter-group">
                            <h4>Tipo de Entrega</h4>
                            <div class="delivery-filter">
                                <label>
                                    <input type="checkbox" name="delivery" value="free"> Frete Grátis
                                </label>
                                <label>
                                    <input type="checkbox" name="delivery" value="fast"> Entrega Rápida
                                </label>
                                <label>
                                    <input type="checkbox" name="delivery" value="pickup"> Retirada na Loja
                                </label>
                            </div>
                        </div>
                        
                        <div class="filter-group">
                            <h4>Condição do Produto</h4>
                            <div class="condition-filter">
                                <label>
                                    <input type="radio" name="condition" value="new" checked> Novo
                                </label>
                                <label>
                                    <input type="radio" name="condition" value="used"> Usado
                                </label>
                                <label>
                                    <input type="radio" name="condition" value="both"> Ambos
                                </label>
                            </div>
                        </div>
                    </div>
                    
                    <div class="filter-actions">
                        <button id="saveFiltersBtn" class="btn-primary">Aplicar Filtros</button>
                        <button id="cancelFiltersBtn" class="btn-outline">Cancelar</button>
                    </div>
                </div>
            </div>
        `;
        
        $('body').append(filtersHTML);
        $('#advancedFiltersModal').fadeIn();
        
        // Configurar eventos
        $('#advancedFiltersModal .close-modal, #cancelFiltersBtn').click(function() {
            $('#advancedFiltersModal').fadeOut();
            setTimeout(() => $('#advancedFiltersModal').remove(), 300);
        });
        
        $('#saveFiltersBtn').click(function() {
            saveAdvancedFilters();
        });
    }
    
    // Aplicar filtros de busca
    function applySearchFilters() {
        // Obter valores dos filtros
        const categories = [];
        $('input[name="category"]:checked').each(function() {
            categories.push($(this).val());
        });
        
        const maxPrice = $('#priceRange').val();
        const sortBy = $('#sortResults').val();
        
        // Atualizar resultados
        filterAndSortResults(categories, maxPrice, sortBy);
    }
    
    // Resetar filtros
    function resetSearchFilters() {
        $('input[name="category"]').prop('checked', true);
        $('#priceRange').val(10000);
        $('#maxPriceValue').text('10000 Kz');
        $('#sortResults').val('relevance');
        
        applySearchFilters();
    }
    
    // Filtrar e ordenar resultados
    function filterAndSortResults(categories, maxPrice, sortBy) {
        // Em produção, isso seria feito no servidor
        // Aqui é apenas uma simulação
        
        let filteredResults = sampleProducts.filter(product => {
            const categoryMatch = categories.length === 0 || categories.includes(product.category);
            const priceMatch = product.price <= maxPrice;
            
            return categoryMatch && priceMatch;
        });
        
        // Ordenar
        switch(sortBy) {
            case 'price_asc':
                filteredResults.sort((a, b) => a.price - b.price);
                break;
            case 'price_desc':
                filteredResults.sort((a, b) => b.price - a.price);
                break;
            case 'newest':
                // Já ordenado por ID
                break;
            case 'popular':
                // Simulação - produtos com IDs pares são mais populares
                filteredResults.sort((a, b) => (b.id % 2) - (a.id % 2));
                break;
        }
        
        // Atualizar grid
        $('#resultsGrid').html(generateResultsGrid(filteredResults));
    }
    
    // Salvar filtros avançados
    function saveAdvancedFilters() {
        // Obter valores dos filtros avançados
        const minRating = $('input[name="minRating"]:checked').val() || 0;
        const sellers = [];
        $('input[name="seller"]:checked').each(function() {
            sellers.push($(this).val());
        });
        
        // Aplicar filtros
        // (Implementação simplificada)
        
        showNotification('Filtros aplicados com sucesso!', 'success');
        $('#advancedFiltersModal').fadeOut();
        setTimeout(() => $('#advancedFiltersModal').remove(), 300);
    }
    
    // Ver detalhes do produto
    function viewProductDetails(productId) {
        // Em produção, redirecionaria para página do produto
        const product = sampleProducts.find(p => p.id === productId);
        if (product) {
            showNotification(`Abrindo detalhes de: ${product.name}`, 'info');
            // Aqui você abriria um modal ou redirecionaria
        }
    }
    
    // Inicializar sistema
    initSearchSystem();
});