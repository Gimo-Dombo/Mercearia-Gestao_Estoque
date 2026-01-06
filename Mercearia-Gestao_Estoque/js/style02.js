// style02.js - Sistema de Funcionalidades Unificado

class Style02System {
    constructor() {
        this.init();
    }

    init() {
        this.initSidebar();
        this.initAuthSystem();
        this.initCards();
        this.initModals();
        this.initNotifications();
        this.initParticles();
        this.initForms();
        this.initResponsive();
    }

    // Sistema de Sidebar
    initSidebar() {
        const sidebar = document.querySelector('.sidebar');
        const toggleBtn = document.querySelector('.sidebar-toggle');
        const mainContent = document.querySelector('.main-content');

        if (toggleBtn && sidebar) {
            toggleBtn.addEventListener('click', () => {
                sidebar.classList.toggle('collapsed');
                if (mainContent) {
                    mainContent.classList.toggle('expanded');
                }
                
                // Salvar estado no localStorage
                const isCollapsed = sidebar.classList.contains('collapsed');
                localStorage.setItem('sidebarCollapsed', isCollapsed);
            });
        }

        // Restaurar estado do sidebar
        const savedState = localStorage.getItem('sidebarCollapsed');
        if (savedState === 'true' && sidebar) {
            sidebar.classList.add('collapsed');
            if (mainContent) {
                mainContent.classList.add('expanded');
            }
        }

        // Fechar sidebar no mobile ao clicar em um link
        if (window.innerWidth < 992) {
            const navLinks = document.querySelectorAll('.nav-item');
            navLinks.forEach(link => {
                link.addEventListener('click', () => {
                    sidebar.classList.remove('mobile-open');
                });
            });
        }
    }

    // Sistema de Autenticação
    initAuthSystem() {
        const authToggle = document.querySelector('.auth-toggle');
        const authContainer = document.querySelector('.auth-container');

        if (authToggle && authContainer) {
            authToggle.addEventListener('click', () => {
                authContainer.classList.toggle('active');
                
                const icon = authToggle.querySelector('i');
                if (icon) {
                    if (authContainer.classList.contains('active')) {
                        icon.className = 'fas fa-sign-in-alt';
                    } else {
                        icon.className = 'fas fa-user-plus';
                    }
                }
            });
        }

        // Animações de entrada nos formulários
        this.animateAuthForms();
    }

    animateAuthForms() {
        const forms = document.querySelectorAll('.auth-form');
        forms.forEach((form, index) => {
            form.style.animationDelay = `${index * 0.1}s`;
        });
    }

    // Sistema de Cards
    initCards() {
        const cards = document.querySelectorAll('.card');
        
        cards.forEach(card => {
            // Efeito de hover melhorado
            card.addEventListener('mouseenter', () => {
                card.style.transform = 'translateY(-8px) scale(1.02)';
            });
            
            card.addEventListener('mouseleave', () => {
                card.style.transform = 'translateY(0) scale(1)';
            });

            // Click nos cards de métrica
            if (card.classList.contains('card-metric')) {
                card.style.cursor = 'pointer';
                card.addEventListener('click', () => {
                    this.showMetricDetails(card);
                });
            }
        });
    }

    showMetricDetails(card) {
        const title = card.querySelector('.card-title')?.textContent || 'Detalhes';
        const value = card.querySelector('.metric-value')?.textContent || '';
        
        this.showModal({
            title: `Detalhes - ${title}`,
            content: `
                <div class="text-center">
                    <h3 style="color: var(--primary-color); margin-bottom: 1rem;">${value}</h3>
                    <p>Informações detalhadas sobre esta métrica.</p>
                    <div class="mt-4">
                        <button class="btn btn-primary" onclick="style02System.closeModal()">Fechar</button>
                    </div>
                </div>
            `
        });
    }

    // Sistema de Modais
    initModals() {
        // Fechar modal ao clicar fora
        document.addEventListener('click', (e) => {
            if (e.target.classList.contains('modal')) {
                this.closeModal();
            }
        });

        // Fechar modal com ESC
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                this.closeModal();
            }
        });
    }

    showModal(options) {
        const modal = document.createElement('div');
        modal.className = 'modal';
        modal.innerHTML = `
            <div class="modal-content">
                <div class="modal-header">
                    <h3>${options.title}</h3>
                    <button class="modal-close">&times;</button>
                </div>
                <div class="modal-body p-4">
                    ${options.content}
                </div>
            </div>
        `;

        document.body.appendChild(modal);

        // Animar entrada
        setTimeout(() => modal.classList.add('show'), 10);

        // Botão fechar
        const closeBtn = modal.querySelector('.modal-close');
        closeBtn.addEventListener('click', () => this.closeModal());

        this.currentModal = modal;
    }

    closeModal() {
        if (this.currentModal) {
            this.currentModal.classList.remove('show');
            setTimeout(() => {
                if (this.currentModal.parentNode) {
                    this.currentModal.parentNode.removeChild(this.currentModal);
                }
            }, 300);
        }
    }

    // Sistema de Notificações
    initNotifications() {
        this.notificationContainer = document.createElement('div');
        this.notificationContainer.className = 'notification-container';
        this.notificationContainer.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 1070;
            max-width: 400px;
        `;
        document.body.appendChild(this.notificationContainer);
    }

    showNotification(message, type = 'info', duration = 5000) {
        const notification = document.createElement('div');
        notification.className = `alert alert-${type}`;
        notification.innerHTML = `
            <i class="fas fa-${this.getNotificationIcon(type)}"></i>
            <span>${message}</span>
            <button class="notification-close" onclick="this.parentElement.remove()">&times;</button>
        `;

        this.notificationContainer.appendChild(notification);

        // Auto-remover após duração
        if (duration > 0) {
            setTimeout(() => {
                if (notification.parentNode) {
                    notification.remove();
                }
            }, duration);
        }

        return notification;
    }

    getNotificationIcon(type) {
        const icons = {
            success: 'check-circle',
            error: 'exclamation-circle',
            warning: 'exclamation-triangle',
            info: 'info-circle'
        };
        return icons[type] || 'info-circle';
    }

    // Sistema de Partículas
    initParticles() {
        const particlesContainer = document.querySelector('.particles');
        if (!particlesContainer) return;

        const particleCount = 15;
        
        for (let i = 0; i < particleCount; i++) {
            this.createParticle(particlesContainer);
        }
    }

    createParticle(container) {
        const particle = document.createElement('div');
        particle.className = 'particle';
        
        // Posição e tamanho aleatórios
        const size = Math.random() * 20 + 5;
        const left = Math.random() * 100;
        const animationDelay = Math.random() * 5;
        
        particle.style.cssText = `
            width: ${size}px;
            height: ${size}px;
            left: ${left}%;
            animation-delay: ${animationDelay}s;
        `;
        
        container.appendChild(particle);

        // Recriar partícula quando a animação terminar
        setTimeout(() => {
            if (particle.parentNode) {
                particle.remove();
                this.createParticle(container);
            }
        }, 6000);
    }

    // Sistema de Formulários
    initForms() {
        const forms = document.querySelectorAll('form');
        
        forms.forEach(form => {
            // Validação em tempo real
            const inputs = form.querySelectorAll('input, select, textarea');
            inputs.forEach(input => {
                input.addEventListener('blur', () => {
                    this.validateField(input);
                });
                
                input.addEventListener('input', () => {
                    this.clearFieldError(input);
                });
            });

            // Submit com loading
            form.addEventListener('submit', (e) => {
                if (!this.validateForm(form)) {
                    e.preventDefault();
                    return;
                }
                
                this.showFormLoading(form);
            });
        });
    }

    validateField(field) {
        const value = field.value.trim();
        let isValid = true;
        let errorMessage = '';

        // Validações básicas
        if (field.required && !value) {
            isValid = false;
            errorMessage = 'Este campo é obrigatório.';
        } else if (field.type === 'email' && value) {
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(value)) {
                isValid = false;
                errorMessage = 'Por favor, insira um email válido.';
            }
        } else if (field.type === 'password' && value.length < 6) {
            isValid = false;
            errorMessage = 'A senha deve ter pelo menos 6 caracteres.';
        }

        if (!isValid) {
            this.showFieldError(field, errorMessage);
        } else {
            this.clearFieldError(field);
        }

        return isValid;
    }

    showFieldError(field, message) {
        this.clearFieldError(field);
        
        field.classList.add('error');
        
        const errorDiv = document.createElement('div');
        errorDiv.className = 'field-error';
        errorDiv.style.cssText = `
            color: var(--error-color);
            font-size: var(--font-size-sm);
            margin-top: var(--space-xs);
        `;
        errorDiv.textContent = message;
        
        field.parentNode.appendChild(errorDiv);
    }

    clearFieldError(field) {
        field.classList.remove('error');
        const existingError = field.parentNode.querySelector('.field-error');
        if (existingError) {
            existingError.remove();
        }
    }

    validateForm(form) {
        const inputs = form.querySelectorAll('input, select, textarea');
        let isValid = true;

        inputs.forEach(input => {
            if (!this.validateField(input)) {
                isValid = false;
            }
        });

        if (!isValid) {
            this.showNotification('Por favor, corrija os erros no formulário.', 'error');
        }

        return isValid;
    }

    showFormLoading(form) {
        const submitBtn = form.querySelector('button[type="submit"]');
        if (submitBtn) {
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<div class="loading"></div> Processando...';
            submitBtn.disabled = true;

            // Restaurar após 3 segundos (simulação)
            setTimeout(() => {
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            }, 3000);
        }
    }

    // Sistema Responsivo
    initResponsive() {
        this.handleResize();
        window.addEventListener('resize', () => this.handleResize());
    }

    handleResize() {
        const sidebar = document.querySelector('.sidebar');
        
        if (window.innerWidth < 992) {
            // Modo mobile
            if (sidebar && !sidebar.classList.contains('mobile-open')) {
                sidebar.style.transform = 'translateX(-100%)';
            }
        } else {
            // Modo desktop
            if (sidebar) {
                sidebar.style.transform = '';
            }
        }
    }

    // Métodos utilitários
    debounce(func, wait) {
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

    // Mobile menu toggle
    toggleMobileMenu() {
        const sidebar = document.querySelector('.sidebar');
        if (sidebar) {
            sidebar.classList.toggle('mobile-open');
        }
    }
}

// Inicializar sistema quando o DOM estiver carregado
document.addEventListener('DOMContentLoaded', () => {
    window.style02System = new Style02System();
});

// Funções globais para uso em outros scripts
window.showNotification = (message, type, duration) => {
    return window.style02System.showNotification(message, type, duration);
};

window.showModal = (options) => {
    return window.style02System.showModal(options);
};

window.toggleMobileMenu = () => {
    return window.style02System.toggleMobileMenu();
};