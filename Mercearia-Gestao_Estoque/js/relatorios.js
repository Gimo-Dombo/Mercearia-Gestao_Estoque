// relatorios.js - Sistema de Relatórios Interativo

class RelatoriosManager {
    constructor() {
        this.charts = {};
        this.filtersVisible = false;
        this.currentData = {};
        this.init();
    }

    init() {
        this.setupCharts();
        this.setupEventListeners();
        this.setupRealTimeUpdates();
        this.loadSavedSettings();
        this.setupKeyboardShortcuts();
    }

    setupCharts() {
        this.initSalesTrendChart();
        this.initPaymentMethodsChart();
        this.initHourlySalesChart();
        this.initCategoriesChart();
    }

    initSalesTrendChart() {
        const ctx = document.getElementById('salesTrendChart').getContext('2d');
        
        this.charts.salesTrend = new Chart(ctx, {
            type: 'line',
            data: {
                labels: <?= json_encode(array_map(function($v) { return date('d/m', strtotime($v['data'])); }, $vendas_por_dia)) ?>,
                datasets: [{
                    label: 'Valor de Vendas (MZN)',
                    data: <?= json_encode(array_column($vendas_por_dia, 'valor_total')) ?>,
                    borderColor: '#1a73e8',
                    backgroundColor: 'rgba(26, 115, 232, 0.1)',
                    borderWidth: 3,
                    fill: true,
                    tension: 0.4,
                    yAxisID: 'y'
                }, {
                    label: 'Quantidade de Vendas',
                    data: <?= json_encode(array_column($vendas_por_dia, 'quantidade')) ?>,
                    borderColor: '#34a853',
                    backgroundColor: 'rgba(52, 168, 83, 0.1)',
                    borderWidth: 2,
                    fill: true,
                    tension: 0.4,
                    yAxisID: 'y1',
                    hidden: true
                }, {
                    label: 'Ticket Médio (MZN)',
                    data: <?= json_encode(array_column($vendas_por_dia, 'ticket_medio')) ?>,
                    borderColor: '#f9ab00',
                    backgroundColor: 'rgba(249, 171, 0, 0.1)',
                    borderWidth: 2,
                    fill: true,
                    tension: 0.4,
                    yAxisID: 'y2',
                    hidden: true
                }]
            },
            options: {
                responsive: true,
                interaction: {
                    mode: 'index',
                    intersect: false,
                },
                scales: {
                    x: {
                        grid: {
                            display: false
                        }
                    },
                    y: {
                        type: 'linear',
                        display: true,
                        position: 'left',
                        title: {
                            display: true,
                            text: 'Valor (MZN)'
                        },
                        ticks: {
                            callback: function(value) {
                                return 'MZN ' + value.toLocaleString('pt-PT');
                            }
                        }
                    },
                    y1: {
                        type: 'linear',
                        display: false,
                        position: 'right',
                        title: {
                            display: true,
                            text: 'Quantidade'
                        },
                        grid: {
                            drawOnChartArea: false,
                        },
                    },
                    y2: {
                        type: 'linear',
                        display: false,
                        position: 'right',
                        title: {
                            display: true,
                            text: 'Ticket Médio (MZN)'
                        },
                        grid: {
                            drawOnChartArea: false,
                        },
                        ticks: {
                            callback: function(value) {
                                return 'MZN ' + value.toLocaleString('pt-PT', {minimumFractionDigits: 2});
                            }
                        }
                    }
                },
                plugins: {
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                let label = context.dataset.label || '';
                                if (label) {
                                    label += ': ';
                                }
                                if (context.parsed.y !== null) {
                                    if (context.dataset.yAxisID === 'y' || context.dataset.yAxisID === 'y2') {
                                        label += 'MZN ' + context.parsed.y.toLocaleString('pt-PT', {minimumFractionDigits: 2});
                                    } else {
                                        label += context.parsed.y.toLocaleString('pt-PT');
                                    }
                                }
                                return label;
                            }
                        }
                    }
                }
            }
        });
    }

    initPaymentMethodsChart() {
        const ctx = document.getElementById('paymentMethodsChart').getContext('2d');
        
        this.charts.paymentMethods = new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: <?= json_encode(array_map(function($v) { 
                    return ucfirst(str_replace('_', ' ', $v['forma_pagamento'])); 
                }, $formas_pagamento)) ?>,
                datasets: [{
                    data: <?= json_encode(array_column($formas_pagamento, 'valor_total')) ?>,
                    backgroundColor: [
                        '#1a73e8', '#34a853', '#f9ab00', '#ea4335', '#9334e8',
                        '#00bcd4', '#ff5722', '#9c27b0', '#607d8b', '#795548'
                    ],
                    borderWidth: 2,
                    borderColor: '#ffffff'
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            padding: 20,
                            usePointStyle: true
                        }
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                const label = context.label || '';
                                const value = context.parsed;
                                const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                const percentage = Math.round((value / total) * 100);
                                return `${label}: MZN ${value.toLocaleString('pt-PT', {minimumFractionDigits: 2})} (${percentage}%)`;
                            }
                        }
                    }
                },
                cutout: '60%'
            }
        });
    }

    initHourlySalesChart() {
        const ctx = document.getElementById('hourlySalesChart').getContext('2d');
        
        // Preparar dados para 24 horas
        const hourlyData = Array(24).fill(0);
        <?php foreach ($vendas_por_hora as $venda): ?>
            hourlyData[<?= $venda['hora'] ?>] = <?= $venda['valor_total'] ?>;
        <?php endforeach; ?>

        this.charts.hourlySales = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: Array.from({length: 24}, (_, i) => `${i.toString().padStart(2, '0')}h`),
                datasets: [{
                    label: 'Valor de Vendas (MZN)',
                    data: hourlyData,
                    backgroundColor: 'rgba(26, 115, 232, 0.8)',
                    borderColor: '#1a73e8',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return 'MZN ' + value.toLocaleString('pt-PT');
                            }
                        }
                    }
                },
                plugins: {
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return `Vendas: MZN ${context.parsed.y.toLocaleString('pt-PT', {minimumFractionDigits: 2})}`;
                            }
                        }
                    }
                }
            }
        });
    }

    initCategoriesChart() {
        const ctx = document.getElementById('categoriesChart').getContext('2d');
        
        this.charts.categories = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: <?= json_encode(array_column($categorias_mais_vendidas, 'categoria')) ?>,
                datasets: [{
                    label: 'Valor Total (MZN)',
                    data: <?= json_encode(array_column($categorias_mais_vendidas, 'valor_total')) ?>,
                    backgroundColor: 'rgba(147, 52, 232, 0.8)',
                    borderColor: '#9334e8',
                    borderWidth: 1
                }]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                scales: {
                    x: {
                        ticks: {
                            callback: function(value) {
                                return 'MZN ' + value.toLocaleString('pt-PT');
                            }
                        }
                    }
                },
                plugins: {
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return `Valor: MZN ${context.parsed.x.toLocaleString('pt-PT', {minimumFractionDigits: 2})}`;
                            }
                        }
                    }
                }
            }
        });
    }

    setupEventListeners() {
        // Botões de métricas do gráfico
        document.querySelectorAll('.btn-chart').forEach(btn => {
            btn.addEventListener('click', (e) => {
                this.toggleChartMetric(e.target);
            });
        });

        // Filtros de data rápida
        this.setupQuickDateFilters();

        // Exportação
        this.setupExportHandlers();

        // Atualização em tempo real
        this.setupAutoRefresh();
    }

    toggleChartMetric(button) {
        const metric = button.getAttribute('data-metric');
        const chart = this.charts.salesTrend;
        
        // Atualizar botões
        document.querySelectorAll('.btn-chart').forEach(btn => {
            btn.classList.remove('active');
        });
        button.classList.add('active');

        // Mostrar/ocultar datasets
        chart.data.datasets.forEach((dataset, index) => {
            chart.setDatasetVisibility(index, index === 0); // Sempre mostrar o primeiro dataset (valor)
            
            if (metric === 'quantidade' && index === 1) {
                chart.setDatasetVisibility(index, true);
            } else if (metric === 'ticket' && index === 2) {
                chart.setDatasetVisibility(index, true);
            }
        });

        chart.update();
    }

    setupQuickDateFilters() {
        const quickFilters = {
            'hoje': () => {
                const today = new Date().toISOString().split('T')[0];
                return { inicio: today, fim: today };
            },
            'ontem': () => {
                const yesterday = new Date();
                yesterday.setDate(yesterday.getDate() - 1);
                const date = yesterday.toISOString().split('T')[0];
                return { inicio: date, fim: date };
            },
            'esta_semana': () => {
                const today = new Date();
                const startOfWeek = new Date(today);
                startOfWeek.setDate(today.getDate() - today.getDay());
                return { 
                    inicio: startOfWeek.toISOString().split('T')[0], 
                    fim: today.toISOString().split('T')[0] 
                };
            },
            'este_mes': () => {
                const today = new Date();
                const startOfMonth = new Date(today.getFullYear(), today.getMonth(), 1);
                return { 
                    inicio: startOfMonth.toISOString().split('T')[0], 
                    fim: today.toISOString().split('T')[0] 
                };
            },
            'mes_anterior': () => {
                const today = new Date();
                const startOfLastMonth = new Date(today.getFullYear(), today.getMonth() - 1, 1);
                const endOfLastMonth = new Date(today.getFullYear(), today.getMonth(), 0);
                return { 
                    inicio: startOfLastMonth.toISOString().split('T')[0], 
                    fim: endOfLastMonth.toISOString().split('T')[0] 
                };
            }
        };

        // Adicionar botões de filtro rápido se necessário
        this.createQuickFilterButtons(quickFilters);
    }

    createQuickFilterButtons(quickFilters) {
        const filterContainer = document.querySelector('.filter-actions');
        if (!filterContainer) return;

        const quickFilterDiv = document.createElement('div');
        quickFilterDiv.className = 'quick-filters';
        quickFilterDiv.innerHTML = `
            <div class="quick-filter-buttons">
                <button class="btn btn-sm btn-outline" data-range="hoje">Hoje</button>
                <button class="btn btn-sm btn-outline" data-range="ontem">Ontem</button>
                <button class="btn btn-sm btn-outline" data-range="esta_semana">Esta Semana</button>
                <button class="btn btn-sm btn-outline" data-range="este_mes">Este Mês</button>
                <button class="btn btn-sm btn-outline" data-range="mes_anterior">Mês Anterior</button>
            </div>
        `;

        filterContainer.parentNode.insertBefore(quickFilterDiv, filterContainer);

        // Adicionar event listeners
        quickFilterDiv.querySelectorAll('button').forEach(btn => {
            btn.addEventListener('click', (e) => {
                const range = e.target.getAttribute('data-range');
                const dates = quickFilters[range]();
                this.applyQuickFilter(dates);
            });
        });
    }

    applyQuickFilter(dates) {
        document.querySelector('input[name="data_inicio"]').value = dates.inicio;
        document.querySelector('input[name="data_fim"]').value = dates.fim;
        document.querySelector('.filter-form').submit();
    }

    setupExportHandlers() {
        // Handlers serão implementados nas funções globais
    }

    setupAutoRefresh() {
        // Atualizar dados a cada 5 minutos
        setInterval(() => {
            this.refreshData();
        }, 300000);
    }

    async refreshData() {
        try {
            // Mostrar indicador de loading
            this.showLoading(true);
            
            // Em produção, faria uma requisição AJAX para atualizar os dados
            await new Promise(resolve => setTimeout(resolve, 1000));
            
            // Recarregar a página para atualizar dados
            // location.reload();
            
        } catch (error) {
            console.error('Erro ao atualizar dados:', error);
        } finally {
            this.showLoading(false);
        }
    }

    showLoading(show) {
        const loader = document.getElementById('loadingIndicator') || this.createLoader();
        loader.style.display = show ? 'block' : 'none';
    }

    createLoader() {
        const loader = document.createElement('div');
        loader.id = 'loadingIndicator';
        loader.innerHTML = `
            <div class="loading-overlay">
                <div class="loading-spinner"></div>
                <p>Atualizando dados...</p>
            </div>
        `;
        loader.style.cssText = `
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(255, 255, 255, 0.9);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 9999;
            flex-direction: column;
            gap: 1rem;
        `;
        document.body.appendChild(loader);
        return loader;
    }

    setupKeyboardShortcuts() {
        document.addEventListener('keydown', (e) => {
            // Ctrl/Cmd + F - Mostrar/ocultar filtros
            if ((e.ctrlKey || e.metaKey) && e.key === 'f') {
                e.preventDefault();
                this.toggleFilters();
            }
            
            // Ctrl/Cmd + E - Exportar
            if ((e.ctrlKey || e.metaKey) && e.key === 'e') {
                e.preventDefault();
                this.showExportModal();
            }
            
            // Ctrl/Cmd + P - Imprimir
            if ((e.ctrlKey || e.metaKey) && e.key === 'p') {
                e.preventDefault();
                this.printReport();
            }
        });
    }

    loadSavedSettings() {
        // Carregar configurações salvas do localStorage
        const savedFilters = localStorage.getItem('relatorio_filters');
        if (savedFilters) {
            const filters = JSON.parse(savedFilters);
            // Aplicar filtros salvos
        }
    }

    saveSettings() {
        // Salvar configurações atuais
        const settings = {
            filters: {
                data_inicio: document.querySelector('input[name="data_inicio"]').value,
                data_fim: document.querySelector('input[name="data_fim"]').value,
                // ... outros filtros
            },
            chartSettings: {
                // Configurações dos gráficos
            }
        };
        
        localStorage.setItem('relatorio_settings', JSON.stringify(settings));
    }
}

// Funções globais
function toggleFilters() {
    const panel = document.getElementById('filtersPanel');
    panel.classList.toggle('show');
    
    const button = document.querySelector('[onclick="toggleFilters()"]');
    const icon = button.querySelector('i');
    icon.className = panel.classList.contains('show') ? 'fas fa-times' : 'fas fa-filter';
}

function exportReport() {
    window.relatoriosManager.showExportModal();
}

function printReport() {
    window.print();
}

function exportToPDF() {
    // Simular geração de PDF
    const modal = document.getElementById('exportModal');
    const content = document.getElementById('exportContent');
    
    content.innerHTML = `
        <div class="export-preview">
            <h4>Exportar para PDF</h4>
            <p>Preparando relatório para exportação...</p>
            <div class="export-options">
                <label>
                    <input type="checkbox" checked> Incluir gráficos
                </label>
                <label>
                    <input type="checkbox" checked> Incluir tabelas
                </label>
                <label>
                    <input type="checkbox"> Incluir métricas detalhadas
                </label>
            </div>
            <div class="export-actions">
                <button class="btn btn-primary" onclick="generatePDF()">
                    <i class="fas fa-download"></i> Gerar PDF
                </button>
            </div>
        </div>
    `;
    
    modal.classList.add('show');
}

function exportToExcel() {
    // Simular exportação para Excel
    alert('Exportação para Excel será implementada em breve.');
    // Em produção, integrar com bibliotecas como SheetJS
}

function exportToCSV() {
    // Simular exportação para CSV
    alert('Exportação para CSV será implementada em breve.');
}

function generatePDF() {
    // Simular geração de PDF
    alert('Gerando PDF... Esta funcionalidade requer integração com bibliotecas como jsPDF ou servidor.');
    document.getElementById('exportModal').classList.remove('show');
}

// Inicializar quando o DOM estiver carregado
document.addEventListener('DOMContentLoaded', () => {
    window.relatoriosManager = new RelatoriosManager();
});

// Adicionar CSS para loading
const loaderStyles = `
.loading-overlay {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 1rem;
}

.loading-spinner {
    width: 40px;
    height: 40px;
    border: 4px solid #f3f3f3;
    border-top: 4px solid #1a73e8;
    border-radius: 50%;
    animation: spin 1s linear infinite;
}

@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

.quick-filters {
    margin-bottom: 1rem;
    padding: 1rem;
    background: #f8f9fa;
    border-radius: 8px;
}

.quick-filter-buttons {
    display: flex;
    gap: 0.5rem;
    flex-wrap: wrap;
}

.export-preview {
    text-align: left;
}

.export-preview h4 {
    margin-bottom: 1rem;
    color: #202124;
}

.export-options {
    display: flex;
    flex-direction: column;
    gap: 0.75rem;
    margin: 1.5rem 0;
}

.export-options label {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    cursor: pointer;
}

.export-actions {
    text-align: center;
}
`;

const styleSheet = document.createElement('style');
styleSheet.textContent = loaderStyles;
document.head.appendChild(styleSheet);