$(document).ready(function() {
    let currentMode = 'fullscreen';
    let products = [];
    let currentIndex = 0;
    let slideInterval;
    const slideDuration = 5000; // 5 segundos por slide
    
    // Carrega os produtos via AJAX
    function loadProducts() {
        $.getJSON('api/produtos.php', function(data) {
            products = data;
            if (products.length > 0) {
                initDisplay();
            } else {
                $('#display-area').html('<p>Nenhum produto disponível</p>');
            }
        }).fail(function() {
            $('#display-area').html('<p>Erro ao carregar produtos</p>');
        });
    }
    
    // Inicializa o display com o modo padrão
    function initDisplay() {
        switch(currentMode) {
            case 'fullscreen':
                startFullscreenMode();
                break;
            case 'grid':
                showGridMode();
                break;
            case 'mixed':
                showMixedMode();
                break;
        }
        
        // Atualiza relógio e data
        updateClock();
        setInterval(updateClock, 1000);
    }
    
    // Modo tela cheia (slides)
    function startFullscreenMode() {
        clearInterval(slideInterval);
        showFullscreenSlide(currentIndex);
        
        slideInterval = setInterval(function() {
            currentIndex = (currentIndex + 1) % products.length;
            showFullscreenSlide(currentIndex);
        }, slideDuration);
    }
    
    function showFullscreenSlide(index) {
        if (!products[index]) return;
        
        const product = products[index];
        const html = `
            <div class="fullscreen-item">
                ${product.imagem ? `<img src="${product.imagem}" alt="${product.nome}">` : '<div class="no-image">Sem imagem</div>'}
                <h2>${product.nome}</h2>
                <div class="description">${product.descricao || 'Sem descrição'}</div>
                <div class="price">${formatPrice(product.preco_venda)}</div>
                <div class="stock">Estoque: ${product.quantidade_estoque} ${product.unidade_medida}</div>
            </div>
        `;
        
        $('#display-area').html(html);
    }
    
    // Modo grade
    function showGridMode() {
        clearInterval(slideInterval);
        
        let html = '<div class="grid-container">';
        products.forEach(product => {
            html += `
                <div class="grid-item">
                    ${product.imagem ? `<img src="${product.imagem}" alt="${product.nome}">` : '<div class="no-image">Sem imagem</div>'}
                    <h3>${product.nome}</h3>
                    <div class="price">${formatPrice(product.preco_venda)}</div>
                    <div class="stock">Estoque: ${product.quantidade_estoque} ${product.unidade_medida}</div>
                </div>
            `;
        });
        html += '</div>';
        
        $('#display-area').html(html);
    }
    
    // Modo misto
    function showMixedMode() {
        clearInterval(slideInterval);
        
        if (products.length === 0) return;
        
        // Primeiro produto em destaque
        const featured = products[0];
        let html = `
            <div class="mixed-container">
                <div class="featured-item">
                    ${featured.imagem ? `<img src="${featured.imagem}" alt="${featured.nome}">` : '<div class="no-image">Sem imagem</div>'}
                    <div class="details">
                        <h2>${featured.nome}</h2>
                        <div class="description">${featured.descricao || 'Sem descrição'}</div>
                        <div class="price">${formatPrice(featured.preco_venda)}</div>
                        <div class="stock">Estoque: ${featured.quantidade_estoque} ${featured.unidade_medida}</div>
                    </div>
                </div>
                <div class="other-items">
        `;
        
        // Demais produtos em grade
        for (let i = 1; i < products.length; i++) {
            const product = products[i];
            html += `
                <div class="other-item">
                    ${product.imagem ? `<img src="${product.imagem}" alt="${product.nome}">` : '<div class="no-image">Sem imagem</div>'}
                    <h3>${product.nome}</h3>
                    <div class="price">${formatPrice(product.preco_venda)}</div>
                </div>
            `;
        }
        
        html += '</div></div>';
        $('#display-area').html(html);
    }
    
    // Formata preço
    function formatPrice(price) {
        return parseFloat(price).toFixed(2) + ' MT';
    }
    
    // Atualiza relógio e data
    function updateClock() {
        const now = new Date();
        const timeStr = now.toLocaleTimeString();
        const dateStr = now.toLocaleDateString('pt-PT', { 
            weekday: 'long', 
            year: 'numeric', 
            month: 'long', 
            day: 'numeric' 
        });
        
        $('#clock').text(timeStr);
        $('#date').text(dateStr.charAt(0).toUpperCase() + dateStr.slice(1));
    }
    
    // Event listeners para os botões de modo
    $('#fullscreen-mode').click(function() {
        currentMode = 'fullscreen';
        currentIndex = 0;
        initDisplay();
    });
    
    $('#grid-mode').click(function() {
        currentMode = 'grid';
        initDisplay();
    });
    
    $('#mixed-mode').click(function() {
        currentMode = 'mixed';
        initDisplay();
    });
    
    // Inicializa o sistema
    loadProducts();
});