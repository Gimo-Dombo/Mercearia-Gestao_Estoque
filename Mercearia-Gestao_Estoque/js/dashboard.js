// dashboard.js - Funcionalidades e Interatividade do Dashboard

class DashboardManager {
    constructor() {
        this.init();
    }

    init() {
        this.updateClock();
        this.initCharts();
        this.initEventListeners();
        this.startAutoRefresh();
        this.initAnimations();
    }

    // Atualizar relógio em tempo real
    updateClock() {
        const updateTime = () => {
            const now = new Date();
            const options = { 
                weekday: 'long', 
                year: 'numeric', 
                month: 'long', 
                day: 'numeric',
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit'
            };
            const timeElement = document.getElementById('currentTime');
            if (timeElement) {
                timeElement.textContent = now.toLocaleDateString('pt-PT', options);
            }
        };

        updateTime();
        setInterval(updateTime, 1000);
    }

    // Inicializar gráficos
    initCharts() {
        this.initSalesChart();
        this.initCategoriesChart();
        this.initPerformanceCharts();
    }

    initSalesChart() {
        const ctx = document.getElementById('salesChart');
        if (!ctx) return;

        const salesData = JSON.parse(ctx.getAttribute('data-sales') || '[]');
        
        this.salesChart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: salesData.map(item => item.data),
                datasets: [{
                    label: 'Vendas (MZN)',
                    data: salesData.map(item => item.total),
                    borderColor: '#667eea',
                    backgroundColor: 'rgba(102, 126, 234, 0.1)',
                    borderWidth: 3,
                    fill: true,
                    tension: 0.4,
                    pointBackgroundColor: '#667eea',
                    pointBorderColor: '#ffffff',
                    pointBorderWidth: 2,
                    pointRadius: 5,
                    pointHoverRadius: 7
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        mode: 'index',
                        intersect: false,
                        callbacks: {
                            label: function(context) {
                                return `Vendas: MZN ${context.parsed.y.toLocaleString('pt-PT')}`;
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: {
                            drawBorder: false
                        },
                        ticks: {
                            callback: function(value) {
                                return 'MZN ' + value.toLocaleString('pt-PT');
                            }
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        }
                    }
                },
                interaction: {
                    intersect: false,
                    mode: 'nearest'
                }
            }
        });
    }

    initCategoriesChart() {
        const ctx = document.getElementById('categoriesChart');
        if (!ctx) return;

        const categoriesData = JSON.parse(ctx.getAttribute('data-categories') || '[]');
        
        this.categoriesChart = new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: categoriesData.map(item => item.nome),
                datasets: [{
                    data: categoriesData.map(item => item.total_vendas),
                    backgroundColor: [
                        '#667eea', '#4facfe', '#43e97b', '#f093fb', '#fa709a',
                        '#ffd166', '#06d6a0', '#118ab2', '#ef476f', '#073b4c'
                    ],
                    borderWidth: 0,
                    hoverOffset: 15
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            padding: 20,
                            usePointStyle: true,
                            pointStyle: 'circle'
                        }
                    }
                },
                cutout: '60%',
                animation: {
                    animateScale: true,
                    animateRotate: true
                }
            }
        });
    }

    initPerformanceCharts() {
        // Inicializar gráficos de performance se existirem
        const performanceElements = document.querySelectorAll('.performance-fill');
        performanceElements.forEach(element => {
            this.animateValue(element, 0, parseInt(element.style.width), 2000);
        });
    }

    // Animar valores numéricos
    animateValue(element, start, end, duration) {
        let startTimestamp = null;
        const step = (timestamp) => {
            if (!startTimestamp) startTimestamp = timestamp;
            const progress = Math.min((timestamp - startTimestamp) / duration, 1);
            const value = Math.floor(progress * (end - start) + start);
            element.style.width = value + '%';
            
            if (progress < 1) {
                window.requestAnimationFrame(step);
            }
        };
        window.requestAnimationFrame(step);
    }

    // Inicializar event listeners
    initEventListeners() {
        // Botões de período do gráfico
        document.querySelectorAll('.btn-chart').forEach(btn => {
            btn.addEventListener('click', (e) => {
                this.handleChartPeriodChange(e.target);
            });
        });

        // Cards clicáveis
        document.querySelectorAll('.card-clickable').forEach(card => {
            card.addEventListener('click', (e) => {
                this.handleCardClick(e.currentTarget);
            });
        });

        // Tooltips
        this.initTooltips();

        // Filtros responsivos
        this.initResponsiveFilters();
    }

    handleChartPeriodChange(button) {
        // Remover classe active de todos os botões
        document.querySelectorAll('.btn-chart').forEach(btn => {
            btn.classList.remove('active');
        });

        // Adicionar classe active ao botão clicado
        button.classList.add('active');

        // Aqui você pode adicionar a lógica para carregar dados do período selecionado
        const period = button.getAttribute('data-period');
        this.loadChartData(period);
    }

    loadChartData(period) {
        // Simular carregamento de dados
        const loadingIndicator = document.createElement('div');
        loadingIndicator.className = 'chart-loading';
        loadingIndicator.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Carregando dados...';
        
        const chartContainer = document.querySelector('.card-chart .card-body');
        chartContainer.appendChild(loadingIndicator);

        // Simular requisição AJAX
        setTimeout(() => {
            loadingIndicator.remove();
            this.showNotification('Dados atualizados com sucesso!', 'success');
        }, 1000);
    }

    handleCardClick(card) {
        // Adicionar efeito visual de clique
        card.style.transform = 'scale(0.95)';
        setTimeout(() => {
            card.style.transform = '';
        }, 150);

        // Aqui você pode adicionar lógica específica para cada tipo de card
        const metricType = card.getAttribute('data-metric');
        if (metricType) {
            this.showMetricDetails(metricType);
        }
    }

    showMetricDetails(metricType) {
        // Implementar modal ou página de detalhes da métrica
        console.log(`Mostrar detalhes da métrica: ${metricType}`);
    }

    // Inicializar tooltips
    initTooltips() {
        const tooltipElements = document.querySelectorAll('[title]');
        tooltipElements.forEach(element => {
            element.addEventListener('mouseenter', this.showTooltip);
            element.addEventListener('mouseleave', this.hideTooltip);
        });
    }

    showTooltip(e) {
        const tooltip = document.createElement('div');
        tooltip.className = 'custom-tooltip';
        tooltip.textContent = this.getAttribute('title');
        document.body.appendChild(tooltip);

        const rect = this.getBoundingClientRect();
        tooltip.style.left = rect.left + (rect.width / 2) - (tooltip.offsetWidth / 2) + 'px';
        tooltip.style.top = rect.top - tooltip.offsetHeight - 5 + 'px';

        this.tooltipElement = tooltip;
    }

    hideTooltip() {
        if (this.tooltipElement) {
            this.tooltipElement.remove();
            this.tooltipElement = null;
        }
    }

    // Filtros responsivos
    initResponsiveFilters() {
        const filterForm = document.querySelector('.filter-form');
        if (!filterForm) return;

        const select = filterForm.querySelector('select[name="periodo"]');
        if (select) {
            select.addEventListener('change', (e) => {
                if (e.target.value === 'custom') {
                    this.showCustomDateInput();
                }
            });
        }
    }

    showCustomDateInput() {
        const filterForm = document.querySelector('.filter-form');
        let dateInput = filterForm.querySelector('input[type="date"]');
        
        if (!dateInput) {
            dateInput = document.createElement('input');
            dateInput.type = 'date';
            dateInput.name = 'data';
            dateInput.value = new Date().toISOString().split('T')[0];
            filterForm.appendChild(dateInput);
        }
        
        dateInput.style.display = 'block';
    }

    // Inicializar animações
    initAnimations() {
        this.animateOnScroll();
        this.initCounterAnimations();
    }

    // Animar contadores
    initCounterAnimations() {
        const counters = document.querySelectorAll('.card-metric-value');
        counters.forEach(counter => {
            this.animateCounter(counter);
        });
    }

    animateCounter(element) {
        const target = parseInt(element.textContent.replace(/[^\d]/g, ''));
        const duration = 2000;
        const step = 20;
        let current = 0;
        
        const increment = target / (duration / step);
        const timer = setInterval(() => {
            current += increment;
            if (current >= target) {
                element.textContent = this.formatNumber(target);
                clearInterval(timer);
            } else {
                element.textContent = this.formatNumber(Math.floor(current));
            }
        }, step);
    }

    formatNumber(num) {
        if (num >= 1000) {
            return 'MZN ' + (num / 1000).toFixed(1) + 'K';
        }
        return 'MZN ' + num.toLocaleString('pt-PT');
    }

    // Animar elementos no scroll
    animateOnScroll() {
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.style.animationPlayState = 'running';
                }
            });
        });

        document.querySelectorAll('.card').forEach(card => {
            card.style.animationPlayState = 'paused';
            observer.observe(card);
        });
    }

    // Atualização automática
    startAutoRefresh() {
        setInterval(() => {
            this.refreshDashboardData();
        }, 300000); // 5 minutos
    }

    refreshDashboardData() {
        // Simular atualização de dados
        console.log('Atualizando dados do dashboard...');
        
        // Aqui você pode implementar uma requisição AJAX para atualizar os dados
        this.showNotification('Dados atualizados', 'info');
    }

    // Exportar dados
    exportDashboardData() {
        const data = {
            timestamp: new Date().toISOString(),
            metrics: this.collectMetrics(),
            charts: this.collectChartData()
        };

        const blob = new Blob([JSON.stringify(data, null, 2)], { 
            type: 'application/json' 
        });
        
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = `dashboard-export-${new Date().toISOString().split('T')[0]}.json`;
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        URL.revokeObjectURL(url);

        this.showNotification('Dados exportados com sucesso!', 'success');
    }

    collectMetrics() {
        const metrics = {};
        document.querySelectorAll('.card-metric').forEach(card => {
            const label = card.querySelector('.card-metric-label').textContent;
            const value = card.querySelector('.card-metric-value').textContent;
            metrics[label] = value;
        });
        return metrics;
    }

    collectChartData() {
        return {
            sales: this.salesChart ? this.salesChart.data : null,
            categories: this.categoriesChart ? this.categoriesChart.data : null
        };
    }

    // Notificações
    showNotification(message, type = 'info') {
        const notification = document.createElement('div');
        notification.className = `notification notification-${type}`;
        notification.innerHTML = `
            <i class="fas fa-${this.getNotificationIcon(type)}"></i>
            <span>${message}</span>
            <button class="notification-close">&times;</button>
        `;

        document.body.appendChild(notification);

        // Animação de entrada
        setTimeout(() => notification.classList.add('show'), 100);

        // Fechar notificação
        notification.querySelector('.notification-close').addEventListener('click', () => {
            notification.classList.remove('show');
            setTimeout(() => notification.remove(), 300);
        });

        // Auto-remover após 5 segundos
        setTimeout(() => {
            if (notification.parentNode) {
                notification.classList.remove('show');
                setTimeout(() => notification.remove(), 300);
            }
        }, 5000);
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

    throttle(func, limit) {
        let inThrottle;
        return function() {
            const args = arguments;
            const context = this;
            if (!inThrottle) {
                func.apply(context, args);
                inThrottle = true;
                setTimeout(() => inThrottle = false, limit);
            }
        };
    }
}

// CSS para notificações
const notificationStyles = `
.notification {
    position: fixed;
    top: 20px;
    right: 20px;
    padding: 1rem 1.5rem;
    border-radius: 8px;
    color: white;
    z-index: 10000;
    transform: translateX(400px);
    transition: transform 0.3s ease;
    display: flex;
    align-items: center;
    gap: 0.75rem;
    max-width: 400px;
    box-shadow: 0 10px 25px rgba(0,0,0,0.2);
}

.notification.show {
    transform: translateX(0);
}

.notification-success { background: var(--success-color); }
.notification-error { background: var(--danger-color); }
.notification-warning { background: var(--warning-color); }
.notification-info { background: var(--info-color); }

.notification-close {
    background: none;
    border: none;
    color: white;
    font-size: 1.25rem;
    cursor: pointer;
    margin-left: auto;
}

.custom-tooltip {
    position: absolute;
    background: rgba(0,0,0,0.8);
    color: white;
    padding: 0.5rem 0.75rem;
    border-radius: 4px;
    font-size: 0.875rem;
    z-index: 1000;
    pointer-events: none;
}

.chart-loading {
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    background: rgba(255,255,255,0.9);
    padding: 1rem 2rem;
    border-radius: 8px;
    display: flex;
    align-items: center;
    gap: 0.5rem;
    box-shadow: 0 4px 6px rgba(0,0,0,0.1);
}
`;

// Adicionar estilos dinamicamente
const styleSheet = document.createElement('style');
styleSheet.textContent = notificationStyles;
document.head.appendChild(styleSheet);

// Inicializar dashboard quando o DOM estiver carregado
document.addEventListener('DOMContentLoaded', () => {
    window.dashboard = new DashboardManager();
});

// Exportar funções globais
window.exportDashboardData = () => window.dashboard.exportDashboardData();