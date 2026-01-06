// clientes.js - Sistema de Gestão de Clientes

class ClientesManager {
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
        this.initStatusClientesChart();
        this.initTopClientesChart();
    }

    initStatusClientesChart() {
        const ctx = document.getElementById('statusClientesChart').getContext('2d');
        
        // Dados de exemplo - em produção viriam do PHP
        const statusData = {
            labels: ['Ativos', 'Ociosos', 'Inativos', 'Novos'],
            datasets: [{
                data: [45, 25, 15, 15],
                backgroundColor: [
                    '#34a853', '#f9ab00', '#ea4335', '#1a73e8'
                ],
                borderWidth: 2,
                borderColor: '#ffffff'
            }]
        };

        this.charts.statusClientes = new Chart(ctx, {
            type: 'doughnut',
            data: statusData,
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

    initTopClientesChart() {
        const ctx = document.getElementById('topClientesChart').getContext('2d');
        
        // Dados de exemplo
        const topData = {
            labels: ['Cliente A', 'Cliente B', 'Cliente C', 'Cliente D', 'Cliente E'],
            datasets: [{
                label: 'Faturamento (MZN)',
                data: [12500, 9800, 7600, 5400, 4200],
                backgroundColor: 'rgba(147, 52, 232, 0.8)',
                borderColor: '#9334e8',
                borderWidth: 1
            }]
        };

        this.charts.topClientes = new Chart(ctx, {
            type: 'bar',
            data: topData,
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
                }
            }
        });
    }

    setupEventListeners() {
        // Filtros rápidos
        this.setupQuickFilters();

        // Exportação
        this.setupExportHandlers();

        // Modal de campanha
        this.setupCampaignHandlers();
    }

    setupQuickFilters() {
        const quickFilters = {
            'inativos': () => {
                window.location.href = '?status=inativo';
            },
            'ociosos': () => {
                window.location.href = '?status=ocioso';
            },
            'novos': () => {
                window.location.href = '?status=novo';
            },
            'vip': () => {
                this.mostrarClientesVIP();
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
        window.exportarClientes = this.exportarClientes.bind(this);
        window.exportarRelatorio = this.exportarRelatorio.bind(this);
    }

    setupCampaignHandlers() {
        window.showCampaignModal = this.showCampaignModal.bind(this);
        window.salvarCampanha = this.salvarCampanha.bind(this);
        window.fecharModal = this.fecharModal.bind(this);
    }

    exportarClientes() {
        const format = confirm('Exportar em formato Excel? (Cancelar para PDF)') ? 'excel' : 'pdf';
        
        this.showLoading('Exportando dados dos clientes...');
        
        setTimeout(() => {
            this.hideLoading();
            this.mostrarNotificacao(`Clientes exportados com sucesso em formato ${format.toUpperCase()}!`, 'success');
        }, 2000);
    }

    exportarRelatorio() {
        this.showLoading('Gerando relatório completo...');
        
        setTimeout(() => {
            this.hideLoading();
            this.mostrarRelatorioCompleto();
        }, 1500);
    }

    mostrarRelatorioCompleto() {
        const modal = document.createElement('div');
        modal.className = 'modal show';
        modal.innerHTML = `
            <div class="modal-content large">
                <div class="modal-header">
                    <h3><i class="fas fa-chart-bar"></i> Relatório de Clientes</h3>
                    <button class="close-modal" onclick="this.closest('.modal').remove()">&times;</button>
                </div>
                <div class="modal-body">
                    <div class="report-sections">
                        <div class="report-section">
                            <h4>Resumo Geral</h4>
                            <div class="report-stats">
                                <div class="report-stat">
                                    <span class="stat-value"><?= $estatisticas['total_clientes'] ?></span>
                                    <span class="stat-label">Total de Clientes</span>
                                </div>
                                <div class="report-stat">
                                    <span class="stat-value"><?= $estatisticas['clientes_ativos'] ?></span>
                                    <span class="stat-label">Clientes Ativos</span>
                                </div>
                                <div class="report-stat">
                                    <span class="stat-value">MZN <?= number_format($estatisticas['faturamento_total'] ?? 0, 0, ',', '.') ?></span>
                                    <span class="stat-label">Faturamento Total</span>
                                </div>
                            </div>
                        </div>
                        
                        <div class="report-section">
                            <h4>Recomendações</h4>
                            <div class="recommendations">
                                <div class="recommendation">
                                    <i class="fas fa-exclamation-triangle"></i>
                                    <span>${this.calcularClientesInativos()} clientes inativos precisam de atenção</span>
                                </div>
                                <div class="recommendation">
                                    <i class="fas fa-birthday-cake"></i>
                                    <span>${this.calcularAniversariantes()} aniversariantes este mês</span>
                                </div>
                                <div class="recommendation">
                                    <i class="fas fa-chart-line"></i>
                                    <span>Oportunidade de aumentar o ticket médio em 15%</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-secondary" onclick="this.closest('.modal').remove()">Fechar</button>
                    <button class="btn btn-primary" onclick="clientesManager.imprimirRelatorio()">Imprimir</button>
                    <button class="btn btn-success" onclick="clientesManager.exportarRelatorioPDF()">Exportar PDF</button>
                </div>
            </div>
        `;
        
        document.body.appendChild(modal);
    }

    calcularClientesInativos() {
        // Em produção, calcularia baseado nos dados reais
        return document.querySelectorAll('.status-inativo').length;
    }

    calcularAniversariantes() {
        return document.querySelectorAll('.birthday-item').length;
    }

    setupRealTimeUpdates() {
        // Atualizar dados a cada 5 minutos
        setInterval(() => {
            this.verificarAtualizacoes();
        }, 300000);
    }

    async verificarAtualizacoes() {
        try {
            // Em produção, faria uma requisição AJAX para verificar atualizações
            const hasUpdates = await this.checkForUpdates();
            
            if (hasUpdates) {
                this.mostrarNotificacao('Dados dos clientes atualizados. Recarregando...', 'info');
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
        return Math.random() > 0.8; // 20% chance de ter atualizações
    }

    setupKeyboardShortcuts() {
        document.addEventListener('keydown', (e) => {
            // Ctrl/Cmd + N - Novo cliente
            if ((e.ctrlKey || e.metaKey) && e.key === 'n') {
                e.preventDefault();
                window.location.href = 'cadastrar_cliente.php';
            }
            
            // Ctrl/Cmd + F - Filtros
            if ((e.ctrlKey || e.metaKey) && e.key === 'f') {
                e.preventDefault();
                this.toggleFilters();
            }
            
            // Ctrl/Cmd + E - Exportar
            if ((e.ctrlKey || e.metaKey) && e.key === 'e') {
                e.preventDefault();
                this.exportarClientes();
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

    showCampaignModal() {
        const modal = document.getElementById('campaignModal');
        modal.classList.add('show');
    }

    fecharModal() {
        const modal = document.getElementById('campaignModal');
        modal.classList.remove('show');
    }

    async salvarCampanha() {
        const form = document.getElementById('campaignForm');
        const formData = new FormData(form);
        
        // Validação básica
        if (!formData.get('campaign_name') || !formData.get('segment') || !formData.get('message')) {
            this.mostrarNotificacao('Preencha todos os campos obrigatórios', 'error');
            return;
        }

        const channels = formData.getAll('channels[]');
        if (channels.length === 0) {
            this.mostrarNotificacao('Selecione pelo menos um canal de envio', 'error');
            return;
        }

        this.showLoading('Criando campanha...');

        try {
            // Em produção, faria uma requisição AJAX
            await new Promise(resolve => setTimeout(resolve, 2000));
            
            this.mostrarNotificacao('Campanha criada com sucesso!', 'success');
            this.fecharModal();
            form.reset();
            
        } catch (error) {
            this.mostrarNotificacao('Erro ao criar campanha', 'error');
            console.error('Erro:', error);
        } finally {
            this.hideLoading();
        }
    }

    // Métodos para ações específicas
    filtrarInativos() {
        window.location.href = '?status=inativo';
    }

    mostrarAniversariantes() {
        const aniversariantes = document.querySelectorAll('.birthday-item');
        if (aniversariantes.length > 0) {
            this.mostrarNotificacao(`${aniversariantes.length} aniversariantes encontrados`, 'info');
        } else {
            this.mostrarNotificacao('Nenhum aniversariante este mês', 'warning');
        }
    }

    criarCampanhaOciosos() {
        this.showCampaignModal();
        // Preencher automaticamente para clientes ociosos
        const form = document.getElementById('campaignForm');
        form.querySelector('[name="segment"]').value = 'inactive';
        form.querySelector('[name="message"]').value = 'Olá! Notamos que faz um tempo que você não compra conosco. Temos novidades e ofertas especiais para você!';
    }

    mostrarClientesVIP() {
        const vipCount = document.querySelectorAll('.vip-item').length;
        this.mostrarNotificacao(`${vipCount} clientes VIP encontrados`, 'info');
    }

    editarCliente(id) {
        window.location.href = `editar_cliente.php?id=${id}`;
    }

    verHistorico(id) {
        window.open(`historico_cliente.php?id=${id}`, '_blank');
    }

    enviarMensagem(id) {
        this.mostrarNotificacao('Funcionalidade de mensagem em desenvolvimento', 'info');
    }

    analiseCliente(id) {
        window.open(`analise_cliente.php?id=${id}`, '_blank');
    }

    editarClienteFromVIP(nome) {
        this.mostrarNotificacao(`Editando cliente: ${nome}`, 'info');
        // Em produção, redirecionaria para edição
    }

    parabenizarCliente(nome, telefone) {
        if (confirm(`Enviar parabéns para ${nome}?`)) {
            this.mostrarNotificacao(`Parabéns enviado para ${nome} (${telefone})`, 'success');
        }
    }

    importarClientes() {
        this.mostrarNotificacao('Funcionalidade de importação em desenvolvimento', 'info');
    }

    enviarNewsletter() {
        this.showCampaignModal();
    }

    limparBase() {
        if (confirm('Tem certeza que deseja limpar clientes inativos? Esta ação não pode ser desfeita.')) {
            this.mostrarNotificacao('Funcionalidade de limpeza em desenvolvimento', 'warning');
        }
    }

    // Utilitários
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
}

// Funções globais
function toggleAdvancedFilters() {
    window.clientesManager.toggleFilters();
}

function filtrarInativos() {
    window.clientesManager.filtrarInativos();
}

function mostrarAniversariantes() {
    window.clientesManager.mostrarAniversariantes();
}

function criarCampanhaOciosos() {
    window.clientesManager.criarCampanhaOciosos();
}

function mostrarClientesVIP() {
    window.clientesManager.mostrarClientesVIP();
}

function editarCliente(id) {
    window.clientesManager.editarCliente(id);
}

function verHistorico(id) {
    window.clientesManager.verHistorico(id);
}

function enviarMensagem(id) {
    window.clientesManager.enviarMensagem(id);
}

function analiseCliente(id) {
    window.clientesManager.analiseCliente(id);
}

function editarClienteFromVIP(nome) {
    window.clientesManager.editarClienteFromVIP(nome);
}

function parabenizarCliente(nome, telefone) {
    window.clientesManager.parabenizarCliente(nome, telefone);
}

function importarClientes() {
    window.clientesManager.importarClientes();
}

function enviarNewsletter() {
    window.clientesManager.enviarNewsletter();
}

function limparBase() {
    window.clientesManager.limparBase();
}

// Inicializar quando o DOM estiver carregado
document.addEventListener('DOMContentLoaded', function() {
    window.clientesManager = new ClientesManager();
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

.report-sections {
    display: flex;
    flex-direction: column;
    gap: 2rem;
}

.report-section h4 {
    margin-bottom: 1rem;
    color: #202124;
}

.report-stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
    gap: 1rem;
}

.report-stat {
    text-align: center;
    padding: 1.5rem;
    background: #f8f9fa;
    border-radius: 8px;
}

.stat-value {
    display: block;
    font-size: 2rem;
    font-weight: 700;
    color: #1a73e8;
    margin-bottom: 0.5rem;
}

.stat-label {
    color: #5f6368;
    font-size: 0.9rem;
}

.recommendations {
    display: flex;
    flex-direction: column;
    gap: 1rem;
}

.recommendation {
    display: flex;
    align-items: center;
    gap: 1rem;
    padding: 1rem;
    background: #e8f0fe;
    border-radius: 8px;
    border-left: 4px solid #1a73e8;
}

.recommendation i {
    color: #1a73e8;
}

@media (max-width: 768px) {
    .notification {
        left: 20px;
        right: 20px;
        transform: translateY(-100px);
    }
    
    .notification.show {
        transform: translateY(0);
    }
    
    .report-stats {
        grid-template-columns: 1fr;
    }
}
`;

const styleSheet = document.createElement('style');
styleSheet.textContent = additionalStyles;
document.head.appendChild(styleSheet);