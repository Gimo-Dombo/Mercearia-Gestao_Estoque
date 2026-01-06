// estoque.js - Sistema Avançado de Gestão de Estoque

class EstoqueManager {
    constructor() {
        this.charts = {};
        this.filtersVisible = false;
        this.init();
    }

    init() {
        this.setupCharts();
        this.setupEventListeners();
        this.setupRealTimeUpdates();
        this.setupKeyboardShortcuts();
    }

    setupCharts() {
        this.initCategoriasChart();
        this.initGiroEstoqueChart();
        this.initProdutosVendidosChart();
    }

    initCategoriasChart() {
        const ctx = document.getElementById('categoriasChart').getContext('2d');
        
        // Em produção, esses dados viriam do PHP
        const categoriasData = {
            labels: ['Eletrônicos', 'Roupas', 'Alimentação', 'Casa', 'Esportes'],
            datasets: [{
                data: [30, 25, 20, 15, 10],
                backgroundColor: [
                    '#1a73e8', '#34a853', '#f9ab00', '#ea4335', '#9334e8'
                ],
                borderWidth: 2,
                borderColor: '#ffffff'
            }]
        };

        this.charts.categorias = new Chart(ctx, {
            type: 'doughnut',
            data: categoriasData,
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            padding: 15,
                            usePointStyle: true
                        }
                    }
                },
                cutout: '60%'
            }
        });
    }

    initGiroEstoqueChart() {
        const ctx = document.getElementById('giroEstoqueChart').getContext('2d');
        
        // Dados de exemplo - em produção viriam do PHP
        const giroData = {
            labels: ['Produto A', 'Produto B', 'Produto C', 'Produto D', 'Produto E'],
            datasets: [{
                label: 'Giro de Estoque',
                data: [2.5, 1.8, 3.2, 0.9, 2.1],
                backgroundColor: 'rgba(26, 115, 232, 0.8)',
                borderColor: '#1a73e8',
                borderWidth: 1
            }]
        };

        this.charts.giroEstoque = new Chart(ctx, {
            type: 'bar',
            data: giroData,
            options: {
                indexAxis: 'y',
                responsive: true,
                scales: {
                    x: {
                        beginAtZero: true,
                        title: {
                            display: true,
                            text: 'Giro (vezes/mês)'
                        }
                    }
                }
            }
        });
    }

    initProdutosVendidosChart() {
        const ctx = document.getElementById('produtosVendidosChart').getContext('2d');
        
        // Dados de exemplo
        const vendidosData = {
            labels: ['Produto 1', 'Produto 2', 'Produto 3', 'Produto 4', 'Produto 5'],
            datasets: [{
                label: 'Unidades Vendidas',
                data: [150, 120, 90, 80, 70],
                backgroundColor: 'rgba(52, 168, 83, 0.8)',
                borderColor: '#34a853',
                borderWidth: 1
            }]
        };

        this.charts.produtosVendidos = new Chart(ctx, {
            type: 'bar',
            data: vendidosData,
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true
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

        // Filtros rápidos
        this.setupQuickFilters();

        // Exportação
        this.setupExportHandlers();
    }

    toggleChartMetric(button) {
        const metric = button.getAttribute('data-metric');
        const chart = this.charts.evolucaoEstoque;
        
        if (!chart) return;

        // Atualizar botões
        document.querySelectorAll('.btn-chart').forEach(btn => {
            btn.classList.remove('active');
        });
        button.classList.add('active');

        // Mostrar/ocultar datasets baseado na métrica selecionada
        // Esta lógica seria implementada baseada na estrutura do gráfico
    }

    setupQuickFilters() {
        const quickFilters = {
            'estoque_baixo': () => {
                window.location.href = '?estoque_minimo=1';
            },
            'produtos_esgotados': () => {
                // Filtro para produtos esgotados
                window.location.href = '?estoque_zero=1';
            },
            'alta_rotacao': () => {
                // Filtro para alta rotação
                window.location.href = '?alta_rotacao=1';
            }
        };

        // Adicionar event listeners para botões de ação rápida
        document.querySelectorAll('[data-quick-filter]').forEach(btn => {
            btn.addEventListener('click', (e) => {
                const filter = e.target.getAttribute('data-quick-filter');
                if (quickFilters[filter]) {
                    quickFilters[filter]();
                }
            });
        });
    }

    setupExportHandlers() {
        // Configurar handlers de exportação
        window.exportarEstoque = this.exportarEstoque.bind(this);
        window.gerarRelatorioReposicao = this.gerarRelatorioReposicao.bind(this);
    }

    exportarEstoque() {
        const format = confirm('Exportar em formato Excel? (Cancelar para PDF)') ? 'excel' : 'pdf';
        
        // Simular exportação
        this.showLoading('Exportando dados do estoque...');
        
        setTimeout(() => {
            this.hideLoading();
            alert(`Estoque exportado com sucesso em formato ${format.toUpperCase()}!`);
        }, 2000);
    }

    gerarRelatorioReposicao() {
        this.showLoading('Gerando relatório de reposição...');
        
        // Simular geração de relatório
        setTimeout(() => {
            this.hideLoading();
            
            const relatorio = {
                titulo: 'Relatório de Reposição de Estoque',
                data: new Date().toLocaleDateString('pt-PT'),
                itens: this.calcularItensReposicao(),
                total: this.calcularTotalReposicao()
            };
            
            this.mostrarRelatorioReposicao(relatorio);
        }, 1500);
    }

    calcularItensReposicao() {
        // Em produção, calcularia baseado nos dados reais
        return [
            { produto: 'Produto A', estoque_atual: 2, estoque_minimo: 10, repor: 8 },
            { produto: 'Produto B', estoque_atual: 5, estoque_minimo: 15, repor: 10 },
            { produto: 'Produto C', estoque_atual: 0, estoque_minimo: 5, repor: 5 }
        ];
    }

    calcularTotalReposicao() {
        return this.calcularItensReposicao().reduce((total, item) => total + item.repor, 0);
    }

    mostrarRelatorioReposicao(relatorio) {
        const modal = document.createElement('div');
        modal.className = 'modal show';
        modal.innerHTML = `
            <div class="modal-content">
                <div class="modal-header">
                    <h3>${relatorio.titulo}</h3>
                    <button class="close-modal" onclick="this.closest('.modal').remove()">&times;</button>
                </div>
                <div class="modal-body">
                    <div class="relatorio-info">
                        <p><strong>Data:</strong> ${relatorio.data}</p>
                        <p><strong>Total de itens para reposição:</strong> ${relatorio.total}</p>
                    </div>
                    <div class="relatorio-table">
                        <table class="products-table">
                            <thead>
                                <tr>
                                    <th>Produto</th>
                                    <th>Estoque Atual</th>
                                    <th>Estoque Mínimo</th>
                                    <th>Repor</th>
                                </tr>
                            </thead>
                            <tbody>
                                ${relatorio.itens.map(item => `
                                    <tr>
                                        <td>${item.produto}</td>
                                        <td class="text-center">${item.estoque_atual}</td>
                                        <td class="text-center">${item.estoque_minimo}</td>
                                        <td class="text-center"><strong>${item.repor}</strong></td>
                                    </tr>
                                `).join('')}
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-secondary" onclick="this.closest('.modal').remove()">Fechar</button>
                    <button class="btn btn-primary" onclick="estoqueManager.imprimirRelatorio()">Imprimir</button>
                    <button class="btn btn-success" onclick="estoqueManager.exportarRelatorio()">Exportar</button>
                </div>
            </div>
        `;
        
        document.body.appendChild(modal);
    }

    setupRealTimeUpdates() {
        // Atualizar estoque a cada 2 minutos
        setInterval(() => {
            this.verificarAtualizacoes();
        }, 120000);
    }

    async verificarAtualizacoes() {
        try {
            // Em produção, faria uma requisição AJAX para verificar atualizações
            const hasUpdates = await this.checkForUpdates();
            
            if (hasUpdates) {
                this.mostrarNotificacao('Estoque atualizado. Recarregando dados...');
                setTimeout(() => {
                    location.reload();
                }, 2000);
            }
        } catch (error) {
            console.error('Erro ao verificar atualizações:', error);
        }
    }

    async checkForUpdates() {
        // Simular verificação de atualizações
        return Math.random() > 0.7; // 30% chance de ter atualizações
    }

    setupKeyboardShortcuts() {
        document.addEventListener('keydown', (e) => {
            // Ctrl/Cmd + N - Novo produto
            if ((e.ctrlKey || e.metaKey) && e.key === 'n') {
                e.preventDefault();
                window.location.href = 'cadastrar_produto.php';
            }
            
            // Ctrl/Cmd + F - Filtros
            if ((e.ctrlKey || e.metaKey) && e.key === 'f') {
                e.preventDefault();
                this.toggleFilters();
            }
            
            // Ctrl/Cmd + E - Exportar
            if ((e.ctrlKey || e.metaKey) && e.key === 'e') {
                e.preventDefault();
                this.exportarEstoque();
            }
        });
    }

    toggleFilters() {
        const panel = document.getElementById('filtersPanel');
        panel.classList.toggle('show');
        
        const button = document.querySelector('[onclick="toggleAdvancedFilters()"]');
        if (button) {
            const icon = button.querySelector('i');
            icon.className = panel.classList.contains('show') ? 'fas fa-times' : 'fas fa-filter';
        }
    }

    showLoading(message = 'Processando...') {
        let loader = document.getElementById('loadingOverlay');
        
        if (!loader) {
            loader = document.createElement('div');
            loader.id = 'loadingOverlay';
            loader.innerHTML = `
                <div class="loading-content">
                    <div class="loading-spinner"></div>
                    <p>${message}</p>
                </div>
            `;
            document.body.appendChild(loader);
        }
        
        loader.style.display = 'flex';
    }

    hideLoading() {
        const loader = document.getElementById('loadingOverlay');
        if (loader) {
            loader.style.display = 'none';
        }
    }

    mostrarNotificacao(mensagem, tipo = 'info') {
        const notification = document.createElement('div');
        notification.className = `notification ${tipo}`;
        notification.innerHTML = `
            <div class="notification-content">
                <i class="fas fa-${this.getNotificationIcon(tipo)}"></i>
                <span>${mensagem}</span>
            </div>
            <button class="notification-close" onclick="this.parentElement.remove()">&times;</button>
        `;
        
        document.body.appendChild(notification);
        
        // Animar entrada
        setTimeout(() => notification.classList.add('show'), 100);
        
        // Auto-remover após 5 segundos
        setTimeout(() => {
            notification.classList.remove('show');
            setTimeout(() => notification.remove(), 300);
        }, 5000);
    }

    getNotificationIcon(tipo) {
        const icons = {
            'info': 'info-circle',
            'success': 'check-circle',
            'warning': 'exclamation-triangle',
            'error': 'times-circle'
        };
        return icons[tipo] || 'info-circle';
    }

    // Métodos para modal de movimentação
    showMovimentacaoModal() {
        const modal = document.getElementById('movimentacaoModal');
        modal.classList.add('show');
    }

    fecharModal() {
        const modal = document.getElementById('movimentacaoModal');
        modal.classList.remove('show');
    }

    async salvarMovimentacao() {
        const form = document.getElementById('movimentacaoForm');
        const formData = new FormData(form);
        
        // Validação básica
        if (!formData.get('produto_id') || !formData.get('quantidade')) {
            this.mostrarNotificacao('Preencha todos os campos obrigatórios', 'error');
            return;
        }

        this.showLoading('Salvando movimentação...');

        try {
            // Em produção, faria uma requisição AJAX
            await new Promise(resolve => setTimeout(resolve, 1000));
            
            this.mostrarNotificacao('Movimentação salva com sucesso!', 'success');
            this.fecharModal();
            form.reset();
            
            // Recarregar a página para atualizar dados
            setTimeout(() => location.reload(), 1000);
            
        } catch (error) {
            this.mostrarNotificacao('Erro ao salvar movimentação', 'error');
            console.error('Erro:', error);
        } finally {
            this.hideLoading();
        }
    }

    // Análise de vendas
    analiseVendas() {
        this.showLoading('Gerando análise de vendas...');
        
        setTimeout(() => {
            this.hideLoading();
            this.mostrarAnaliseVendas();
        }, 1500);
    }

    mostrarAnaliseVendas() {
        const modal = document.createElement('div');
        modal.className = 'modal show';
        modal.innerHTML = `
            <div class="modal-content large">
                <div class="modal-header">
                    <h3><i class="fas fa-chart-bar"></i> Análise de Vendas e Estoque</h3>
                    <button class="close-modal" onclick="this.closest('.modal').remove()">&times;</button>
                </div>
                <div class="modal-body">
                    <div class="analysis-grid">
                        <div class="analysis-card">
                            <h4>Produtos com Maior Giro</h4>
                            <div class="analysis-content">
                                <!-- Conteúdo da análise -->
                            </div>
                        </div>
                        <div class="analysis-card">
                            <h4>Previsão de Reposição</h4>
                            <div class="analysis-content">
                                <!-- Conteúdo da previsão -->
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        `;
        
        document.body.appendChild(modal);
    }
}

// Funções globais
function toggleAdvancedFilters() {
    window.estoqueManager.toggleFilters();
}

function showMovimentacaoModal() {
    window.estoqueManager.showMovimentacaoModal();
}

function fecharModal() {
    window.estoqueManager.fecharModal();
}

function salvarMovimentacao() {
    window.estoqueManager.salvarMovimentacao();
}

function exportarEstoque() {
    window.estoqueManager.exportarEstoque();
}

function gerarRelatorioReposicao() {
    window.estoqueManager.gerarRelatorioReposicao();
}

function analiseVendas() {
    window.estoqueManager.analiseVendas();
}

// Inicializar quando o DOM estiver carregado
document.addEventListener('DOMContentLoaded', function() {
    window.estoqueManager = new EstoqueManager();
});

// Adicionar estilos para notificações e loading
const additionalStyles = `
.loading-overlay {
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
}

.loading-content {
    text-align: center;
}

.loading-spinner {
    width: 40px;
    height: 40px;
    border: 4px solid #f3f3f3;
    border-top: 4px solid #1a73e8;
    border-radius: 50%;
    animation: spin 1s linear infinite;
    margin: 0 auto 1rem;
}

@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

.notification {
    position: fixed;
    top: 20px;
    right: 20px;
    background: white;
    border-radius: 8px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
    padding: 1rem 1.5rem;
    display: flex;
    align-items: center;
    gap: 1rem;
    z-index: 10000;
    transform: translateX(400px);
    transition: transform 0.3s ease;
    border-left: 4px solid #1a73e8;
}

.notification.show {
    transform: translateX(0);
}

.notification.info {
    border-left-color: #1a73e8;
}

.notification.success {
    border-left-color: #34a853;
}

.notification.warning {
    border-left-color: #f9ab00;
}

.notification.error {
    border-left-color: #ea4335;
}

.notification-content {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    flex: 1;
}

.notification-close {
    background: none;
    border: none;
    font-size: 1.2rem;
    cursor: pointer;
    color: #5f6368;
}

.notification-close:hover {
    color: #202124;
}

.modal-content.large {
    max-width: 800px;
}

.analysis-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 1.5rem;
}

.analysis-card {
    background: #f8f9fa;
    border-radius: 8px;
    padding: 1.5rem;
}

.analysis-card h4 {
    margin-bottom: 1rem;
    color: #202124;
}

@media (max-width: 768px) {
    .analysis-grid {
        grid-template-columns: 1fr;
    }
    
    .notification {
        left: 20px;
        right: 20px;
        transform: translateY(-100px);
    }
    
    .notification.show {
        transform: translateY(0);
    }
}
`;

const styleSheet = document.createElement('style');
styleSheet.textContent = additionalStyles;
document.head.appendChild(styleSheet);