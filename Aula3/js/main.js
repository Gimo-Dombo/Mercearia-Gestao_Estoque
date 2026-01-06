/**
 * main.js - Arquivo principal de JavaScript para o Sistema de Gestão de Estoque
 * Contém todas as funcionalidades necessárias para o rodapé e componentes compartilhados
 */

document.addEventListener('DOMContentLoaded', function() {
    // =============================================
    // FUNCIONALIDADES DO MENU MOBILE
    // =============================================
    const mobileMenuBtn = document.querySelector('.mobile-menu-btn');
    const mobileMenu = document.querySelector('.mobile-menu');
    
    if (mobileMenuBtn && mobileMenu) {
        mobileMenuBtn.addEventListener('click', function(e) {
            e.preventDefault();
            mobileMenu.classList.toggle('active');
            this.classList.toggle('open');
        });
    }

    // Fechar menu mobile ao clicar fora
    document.addEventListener('click', function(e) {
        if (!mobileMenu.contains(e.target) && !mobileMenuBtn.contains(e.target)) {
            mobileMenu.classList.remove('active');
            mobileMenuBtn.classList.remove('open');
        }
    });

    // =============================================
    // FUNCIONALIDADES DO DROPDOWN DO USUÁRIO
    // =============================================
    const dropdownBtns = document.querySelectorAll('.dropdown-btn');
    
    dropdownBtns.forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.stopPropagation();
            const dropdownContent = this.nextElementSibling;
            dropdownContent.classList.toggle('show');
            
            // Fechar outros dropdowns abertos
            document.querySelectorAll('.dropdown-content').forEach(content => {
                if (content !== dropdownContent) {
                    content.classList.remove('show');
                }
            });
        });
    });

    // Fechar dropdowns ao clicar fora
    document.addEventListener('click', function() {
        document.querySelectorAll('.dropdown-content').forEach(content => {
            content.classList.remove('show');
        });
    });

    // =============================================
    // FUNCIONALIDADES DO FAQ (se existir na página)
    // =============================================
    const faqQuestions = document.querySelectorAll('.faq-question');
    
    if (faqQuestions.length > 0) {
        faqQuestions.forEach(question => {
            question.addEventListener('click', function() {
                this.classList.toggle('active');
                const answer = this.nextElementSibling;
                
                if (answer.style.maxHeight) {
                    answer.style.maxHeight = null;
                    answer.style.padding = '0';
                } else {
                    answer.style.maxHeight = answer.scrollHeight + 'px';
                    answer.style.padding = '20px';
                }
            });
        });
    }

    // =============================================
    // MANIPULAÇÃO DE MENSAGENS DO SISTEMA
    // =============================================
    function showSystemMessage(type, message) {
        const alertDiv = document.createElement('div');
        alertDiv.className = `alert alert-${type}`;
        alertDiv.textContent = message;
        
        const mainContainer = document.querySelector('main.container');
        if (mainContainer) {
            mainContainer.insertBefore(alertDiv, mainContainer.firstChild);
            
            // Remover após 5 segundos
            setTimeout(() => {
                alertDiv.style.opacity = '0';
                setTimeout(() => alertDiv.remove(), 300);
            }, 5000);
        }
    }

    // Verificar parâmetros da URL para exibir mensagens
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.has('success')) {
        showSystemMessage('success', urlParams.get('success') || 'Operação realizada com sucesso!');
    }
    if (urlParams.has('error')) {
        showSystemMessage('error', urlParams.get('error') || 'Ocorreu um erro durante a operação.');
    }

    // =============================================
    // FUNCIONALIDADES DO RODAPÉ DINÂMICO
    // =============================================
    function updateCurrentYear() {
        const yearElements = document.querySelectorAll('.current-year');
        if (yearElements.length > 0) {
            const currentYear = new Date().getFullYear();
            yearElements.forEach(el => {
                el.textContent = currentYear;
            });
        }
    }

    updateCurrentYear();

    // =============================================
    // FUNÇÕES AUXILIARES
    // =============================================
    function debounce(func, wait = 100) {
        let timeout;
        return function(...args) {
            clearTimeout(timeout);
            timeout = setTimeout(() => {
                func.apply(this, args);
            }, wait);
        };
    }

    // Ajustar altura dos itens do FAQ quando a janela for redimensionada
    window.addEventListener('resize', debounce(function() {
        document.querySelectorAll('.faq-question.active').forEach(question => {
            const answer = question.nextElementSibling;
            answer.style.maxHeight = answer.scrollHeight + 'px';
        });
    }));
});

// =============================================
// FUNÇÕES GLOBAIS PARA O SISTEMA
// =============================================

/**
 * Formata números para o padrão monetário
 * @param {number} value - Valor a ser formatado
 * @param {string} currency - Código da moeda (padrão: 'MZN')
 * @returns {string} Valor formatado
 */
function formatCurrency(value, currency = 'MZN') {
    return new Intl.NumberFormat('pt-PT', {
        style: 'currency',
        currency: currency,
        minimumFractionDigits: 2
    }).format(value);
}

/**
 * Valida um endereço de e-mail
 * @param {string} email - E-mail a ser validado
 * @returns {boolean} True se o e-mail for válido
 */
function validateEmail(email) {
    const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return re.test(String(email).toLowerCase());
}

/**
 * Mostra um loader durante requisições AJAX
 * @param {boolean} show - Mostrar ou esconder o loader
 */
function toggleLoader(show = true) {
    let loader = document.getElementById('global-loader');
    
    if (!loader && show) {
        loader = document.createElement('div');
        loader.id = 'global-loader';
        loader.innerHTML = '<div class="loader-spinner"></div>';
        document.body.appendChild(loader);
    } else if (loader && !show) {
        loader.remove();
    }
}

// Adiciona estilos dinâmicos para o loader
const loaderStyles = document.createElement('style');
loaderStyles.textContent = `
    #global-loader {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background-color: rgba(0,0,0,0.5);
        display: flex;
        justify-content: center;
        align-items: center;
        z-index: 9999;
    }
    .loader-spinner {
        border: 5px solid #f3f3f3;
        border-top: 5px solid #f39c12;
        border-radius: 50%;
        width: 50px;
        height: 50px;
        animation: spin 1s linear infinite;
    }
    @keyframes spin {
        0% { transform: rotate(0deg); }
        100% { transform: rotate(360deg); }
    }
`;
document.head.appendChild(loaderStyles);