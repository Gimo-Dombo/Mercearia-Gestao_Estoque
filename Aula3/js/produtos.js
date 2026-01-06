document.addEventListener('DOMContentLoaded', function() {
    // Filtro por categoria
    const tabButtons = document.querySelectorAll('.tab-btn');
    const productCards = document.querySelectorAll('.product-card');
    
    tabButtons.forEach(button => {
        button.addEventListener('click', function() {
            // Ativar botão clicado
            tabButtons.forEach(btn => btn.classList.remove('active'));
            this.classList.add('active');
            
            // Filtrar produtos
            const categoryId = this.getAttribute('data-category');
            productCards.forEach(card => {
                if (categoryId === 'all' || card.getAttribute('data-category') === categoryId) {
                    card.style.display = 'block';
                } else {
                    card.style.display = 'none';
                }
            });
            
            // Atualizar URL sem recarregar a página
            history.pushState(null, '', `?categoria=${categoryId}`);
        });
    });
    
    // Filtro de pesquisa
    const searchInput = document.getElementById('search-input');
    searchInput.addEventListener('input', function() {
        const searchTerm = this.value.toLowerCase();
        
        productCards.forEach(card => {
            const productName = card.querySelector('h3').textContent.toLowerCase();
            const productDesc = card.querySelector('.description').textContent.toLowerCase();
            
            if (productName.includes(searchTerm) || productDesc.includes(searchTerm)) {
                card.style.display = 'block';
            } else {
                card.style.display = 'none';
            }
        });
    });
    
    // Filtro por categoria dropdown
    const categoryFilter = document.getElementById('category-filter');
    if (categoryFilter) {
        categoryFilter.addEventListener('change', function() {
            const categoryId = this.value;
            
            productCards.forEach(card => {
                if (categoryId === '' || card.getAttribute('data-category') === categoryId) {
                    card.style.display = 'block';
                } else {
                    card.style.display = 'none';
                }
            });
        });
    }
    
    // Verificar parâmetro de categoria na URL
    const urlParams = new URLSearchParams(window.location.search);
    const categoriaParam = urlParams.get('categoria');
    
    if (categoriaParam) {
        const tabToActivate = document.querySelector(`.tab-btn[data-category="${categoriaParam}"]`);
        if (tabToActivate) {
            tabToActivate.click();
        }
    }
    
    // Efeito de ripple nos botões
    const buttons = document.querySelectorAll('.btn, .tab-btn, .page-link');
    buttons.forEach(button => {
        button.addEventListener('click', function(e) {
            // Criar elemento de ripple
            const ripple = document.createElement('span');
            ripple.classList.add('ripple-effect');
            
            // Posicionar o ripple
            const rect = this.getBoundingClientRect();
            const size = Math.max(rect.width, rect.height);
            const x = e.clientX - rect.left - size / 2;
            const y = e.clientY - rect.top - size / 2;
            
            ripple.style.width = ripple.style.height = `${size}px`;
            ripple.style.left = `${x}px`;
            ripple.style.top = `${y}px`;
            
            this.appendChild(ripple);
            
            // Remover após animação
            setTimeout(() => {
                ripple.remove();
            }, 600);
        });
    });
    
    // Ativar produto (para admin)
    const activateButtons = document.querySelectorAll('.btn-activate');
    activateButtons.forEach(button => {
        button.addEventListener('click', function() {
            const productId = this.getAttribute('data-id');
            
            if (confirm('Tem certeza que deseja ativar este produto?')) {
                fetch(`../api/ativar_produto.php?id=${productId}`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    }
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Produto ativado com sucesso!');
                        location.reload();
                    } else {
                        alert('Erro ao ativar produto: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Erro ao comunicar com o servidor');
                });
            }
        });
    });
    
    // Imprimir código de barras
    const printButtons = document.querySelectorAll('.btn-print-barcode');
    printButtons.forEach(button => {
        button.addEventListener('click', function() {
            const productId = this.getAttribute('data-id');
            window.open(`../imprimir_codigo_barras.php?id=${productId}`, '_blank');
        });
    });
});

// Adicionar estilos dinâmicos para o efeito ripple
const rippleStyle = document.createElement('style');
rippleStyle.textContent = `
    .ripple-effect {
        position: absolute;
        border-radius: 50%;
        background-color: rgba(255, 255, 255, 0.7);
        transform: scale(0);
        animation: ripple 0.6s linear;
        pointer-events: none;
    }
    
    @keyframes ripple {
        to {
            transform: scale(4);
            opacity: 0;
        }
    }
`;
document.head.appendChild(rippleStyle);