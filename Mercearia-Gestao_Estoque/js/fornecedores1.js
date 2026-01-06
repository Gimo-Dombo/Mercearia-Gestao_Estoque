// fornecedores.js - Sistema de Gestão de Fornecedores

class FornecedoresManager {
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
        this.initStatusFornecedoresChart();
        this.initTopFornecedoresChart();
    }

    initCategoriasChart() {
        const ctx = document.getElementById('categoriasChart').getContext('2d');
        
        // Dados de exemplo - em produção viriam do PHP
        const categoriasData = {
            labels: ['Alimentação', 'Eletrônicos', 'Vestuário', 'Casa', 'Automotivo'],
            datasets: [{
                label: 'Fornecedores por Categoria',
                data: [25, 20, 18, 15, 12],
                backgroundColor: [
                    '#1a73e8', '#34a853', '#f9ab00', '#ea4335', '#9334e8'
                ],
                borderWidth: 1
            }]
        };

        this.charts.categorias = new Chart(ctx, {
            type: 'bar',
            data: categoriasData,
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

    initStatusFornecedoresChart() {
        const ctx = document.getElementById('statusFornecedoresChart').getContext('2d');
        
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

        this.charts.statusFornecedores = new Chart(ctx, {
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

    initTopFornecedoresChart() {
        const ctx = document.getElementById('topFornecedoresChart').getContext('2d');
        
        const topData = {
            labels: ['Fornecedor A', 'Fornecedor B', 'Fornecedor C', 'Fornecedor D', 'Fornecedor E'],
            datasets: [{
                label: 'Valor em Estoque (MZN)',
                data: [125000, 98000, 76000, 54000, 42000],
                backgroundColor: 'rgba(147, 52, 232, 0.8)',
                borderColor: '#9334e8',
                borderWidth: 1
            }]
        };

        this.charts.topFornecedores = new Chart(ctx, {
            type: 'bar',
            data: topData,
            options: {
                indexAxis: 'y',
                responsive: true,
                scales: {
                    x: {
                        ticks: {
                            callback: function(value) {
                                return 'MZN ' + (value / 1000).toLocaleString('pt-PT') + 'K';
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

        // Modal de relatório
        this.setupReportHandlers();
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
            'estrategicos': () => {
                this.mostrarFornecedoresEstrategicos();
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
        window.exportarFornecedores = this.exportarFornecedores.bind(this);
        window.exportarRelatorio = this.exportarRelatorio.bind(this);
    }

    setupReportHandlers() {
        window.showRelatorioModal = this.showRelatorioModal.bind(this);
        window.gerarRelatorio = this.gerarRelatorio.bind(this);
        window.fecharModal = this.fecharModal.bind(this);
    }

    exportarFornecedores() {
        const format = confirm('Exportar em formato Excel? (Cancelar para PDF)') ? 'excel' : 'pdf';
        
        this.showLoading('Exportando dados dos fornecedores...');
        
        setTimeout(() => {
            this.hideLoading();
            this.mostrarNotificacao(`Fornecedores exportados com sucesso em formato ${format.toUpperCase()}!`, 'success');
        }, 2000);
    }

    exportarRelatorio() {
        this.showRelatorioModal();
    }

    showRelatorioModal() {
        const modal = document.getElementById('relatorioModal');
        modal.classList.add('show');
    }

    fecharModal() {
        const modal = document.getElementById('relatorioModal');
        modal.classList.remove('show');
    }

    gerarRelatorio() {
        const periodo = document.querySelector('.report-options select').value;
        const tipo = document.querySelectorAll('.report-options select')[1].value;
        const formato = document.querySelector('input[name="format"]:checked').value;

        this.showLoading('Gerando relatório...');

        setTimeout(() => {
            this.hideLoading();
            this.fecharModal();
            this.mostrarNotificacao(`Relatório gerado com sucesso em formato ${formato.toUpperCase()}!`, 'success');
        }, 2000);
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
                this.mostrarNotificacao('Dados dos fornecedores atualizados. Recarregando...', 'info');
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
            // Ctrl/Cmd + N - Novo fornecedor
            if ((e.ctrlKey || e.metaKey) && e.key === 'n') {
                e.preventDefault();
                window.location.href = 'cadastrar_fornecedor.php';
            }
            
            // Ctrl/Cmd + F - Filtros
            if ((e.ctrlKey || e.metaKey) && e.key === 'f') {
                e.preventDefault();
                this.toggleFilters();
            }
            
            // Ctrl/Cmd + E - Exportar
            if ((e.ctrlKey || e.metaKey) && e.key === 'e') {
                e.preventDefault();
                this.exportarFornecedores();
            }
            
            // Ctrl/Cmd + R - Relatório
            if ((e.ctrlKey || e.metaKey) && e.key === 'r') {
                e.preventDefault();
                this.showRelatorioModal();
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

    // Métodos para ações específicas
    filtrarInativos() {
        window.location.href = '?status=inativo';
    }

    mostrarVencimentos() {
        const vencimentos = document.querySelectorAll('.contract-item');
        if (vencimentos.length > 0) {
            this.mostrarNotificacao(`${vencimentos.length} contratos a vencer encontrados`, 'info');
        } else {
            this.mostrarNotificacao('Nenhum contrato a vencer', 'success');
        }
    }

    contatarFornecedoresOciosos() {
        const ociosos = document.querySelectorAll('.status-ocioso');
        if (ociosos.length > 0) {
            this.mostrarNotificacao(`Contatando ${ociosos.length} fornecedores ociosos...`, 'info');
            // Em produção, enviaria e-mails ou mensagens
        } else {
            this.mostrarNotificacao('Nenhum fornecedor ocioso encontrado', 'warning');
        }
    }

    mostrarFornecedoresEstrategicos() {
        const estrategicos = document.querySelectorAll('.strategic-item');
        this.mostrarNotificacao(`${estrategicos.length} fornecedores estratégicos encontrados`, 'info');
    }

    editarFornecedor(id) {
        window.location.href = `editar_fornecedor.php?id=${id}`;
    }

    verProdutos(id) {
        window.open(`produtos.php?fornecedor_id=${id}`, '_blank');
    }

    enviarMensagem(id) {
        this.mostrarNotificacao('Funcionalidade de mensagem em desenvolvimento', 'info');
    }

    analiseFornecedor(id) {
        window.open(`analise_fornecedor.php?id=${id}`, '_blank');
    }

    editarFornecedorFromStrategic(nome) {
        this.mostrarNotificacao(`Editando fornecedor: ${nome}`, 'info');
        // Em produção, redirecionaria para edição
    }

    renovarContrato(nome, telefone) {
        if (confirm(`Renovar contrato com ${nome}?`)) {
            this.mostrarNotificacao(`Solicitação de renovação enviada para ${nome} (${telefone})`, 'success');
        }
    }

    importarFornecedores() {
        this.mostrarNotificacao('Funcionalidade de importação em desenvolvimento', 'info');
    }

    enviarLembretePagamento() {
        this.mostrarNotificacao('Lembretes de pagamento enviados com sucesso!', 'success');
    }

    avaliarFornecedores() {
        this.mostrarNotificacao('Abrindo painel de avaliação de fornecedores...', 'info');
        // Em produção, abriria um modal de avaliação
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
    window.fornecedoresManager.toggleFilters();
}

function filtrarInativos() {
    window.fornecedoresManager.filtrarInativos();
}

function mostrarVencimentos() {
    window.fornecedoresManager.mostrarVencimentos();
}

function contatarFornecedoresOciosos() {
    window.fornecedoresManager.contatarFornecedoresOciosos();
}

function mostrarFornecedoresEstrategicos() {
    window.fornecedoresManager.mostrarFornecedoresEstrategicos();
}

function editarFornecedor(id) {
    window.fornecedoresManager.editarFornecedor(id);
}

function verProdutos(id) {
    window.fornecedoresManager.verProdutos(id);
}

function enviarMensagem(id) {
    window.fornecedoresManager.enviarMensagem(id);
}

function analiseFornecedor(id) {
    window.fornecedoresManager.analiseFornecedor(id);
}

function editarFornecedorFromStrategic(nome) {
    window.fornecedoresManager.editarFornecedorFromStrategic(nome);
}

function renovarContrato(nome, telefone) {
    window.fornecedoresManager.renovarContrato(nome, telefone);
}

function importarFornecedores() {
    window.fornecedoresManager.importarFornecedores();
}

function enviarLembretePagamento() {
    window.fornecedoresManager.enviarLembretePagamento();
}

function avaliarFornecedores() {
    window.fornecedoresManager.avaliarFornecedores();
}

function showRelatorioModal() {
    window.fornecedoresManager.showRelatorioModal();
}

function gerarRelatorio() {
    window.fornecedoresManager.gerarRelatorio();
}

function fecharModal() {
    window.fornecedoresManager.fecharModal();
}

// Inicializar quando o DOM estiver carregado
document.addEventListener('DOMContentLoaded', function() {
    window.fornecedoresManager = new FornecedoresManager();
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

@media (max-width: 768px) {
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

// Funções para gestão de fornecedores
let relatorioModal = document.getElementById('relatorioModal');

function toggleAdvancedFilters() {
    const panel = document.getElementById('filtersPanel');
    panel.style.display = panel.style.display === 'none' ? 'block' : 'none';
}

function showRelatorioModal() {
    relatorioModal.style.display = 'block';
}

function fecharModal() {
    relatorioModal.style.display = 'none';
}

function exportarFornecedores() {
    const params = new URLSearchParams(window.location.search);
    const exportUrl = `api/exportar_fornecedores.php?${params.toString()}`;
    window.open(exportUrl, '_blank');
}

function gerarRelatorio() {
    const formato = document.querySelector('input[name="format"]:checked').value;
    const periodo = document.querySelector('select').value;
    const tipo = document.querySelectorAll('select')[1].value;
    
    const url = `api/relatorio_fornecedores.php?formato=${formato}&periodo=${periodo}&tipo=${tipo}`;
    window.open(url, '_blank');
    fecharModal();
}

function editarFornecedor(id) {
    window.location.href = `editar_fornecedor.php?id=${id}`;
}

function verProdutos(fornecedorId) {
    window.location.href = `produtos.php?fornecedor_id=${fornecedorId}`;
}

function enviarMensagem(fornecedorId) {
    // Implementar modal de envio de mensagem
    alert(`Enviar mensagem para fornecedor ID: ${fornecedorId}`);
}

function analiseFornecedor(fornecedorId) {
    window.location.href = `analise_fornecedor.php?id=${fornecedorId}`;
}

function filtrarInativos() {
    window.location.href = 'fornecedores.php?status=inativo';
}

function mostrarVencimentos() {
    // Implementar visualização de contratos a vencer
    alert('Mostrando contratos a vencer...');
}

function contatarFornecedoresOciosos() {
    // Implementar função de contato em massa
    alert('Contatando fornecedores ociosos...');
}

function mostrarFornecedoresEstrategicos() {
    window.location.href = 'fornecedores.php?status=ativo';
}

function editarFornecedorFromStrategic(nome) {
    // Buscar ID pelo nome e editar
    alert(`Editando fornecedor: ${nome}`);
}

function renovarContrato(nome, telefone) {
    // Implementar renovação de contrato
    alert(`Renovando contrato com ${nome} - ${telefone}`);
}

function importarFornecedores() {
    window.location.href = 'importar_fornecedores.php';
}

function exportarRelatorio() {
    showRelatorioModal();
}

function enviarLembretePagamento() {
    // Implementar envio de lembretes
    alert('Enviando lembretes de pagamento...');
}

function avaliarFornecedores() {
    window.location.href = 'avaliar_fornecedores.php';
}

// Inicializar gráficos
function inicializarGraficosFornecedores() {
    // Gráfico de distribuição por categoria
    const ctxCategorias = document.getElementById('categoriasChart').getContext('2d');
    new Chart(ctxCategorias, {
        type: 'doughnut',
        data: {
            labels: ['Alimentação', 'Bebidas', 'Limpeza', 'Carnes', 'Hortifruti', 'Lacticínios'],
            datasets: [{
                data: [30, 25, 15, 10, 12, 8],
                backgroundColor: [
                    '#34a853', '#4285f4', '#ea4335', '#f9ab00', '#9334e8', '#00bcd4'
                ],
                borderWidth: 2,
                borderColor: '#ffffff'
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    position: 'bottom'
                }
            },
            cutout: '60%'
        }
    });

    // Gráfico de status dos fornecedores
    const ctxStatus = document.getElementById('statusFornecedoresChart').getContext('2d');
    new Chart(ctxStatus, {
        type: 'pie',
        data: {
            labels: ['Ativos', 'Ociosos', 'Inativos', 'Novos'],
            datasets: [{
                data: [60, 20, 10, 10],
                backgroundColor: [
                    '#34a853', '#f9ab00', '#ea4335', '#1a73e8'
                ],
                borderWidth: 2,
                borderColor: '#ffffff'
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    position: 'bottom'
                }
            }
        }
    });

    // Gráfico de top fornecedores
    const ctxTop = document.getElementById('topFornecedoresChart').getContext('2d');
    new Chart(ctxTop, {
        type: 'bar',
        data: {
            labels: ['Distribuidora Alimentar', 'Bebidas Moçambique', 'Carnes SA', 'Hortifruti Natural', 'Limpeza Total'],
            datasets: [{
                label: 'Valor em Estoque (MZN)',
                data: [45000, 38000, 32000, 28000, 15000],
                backgroundColor: '#1a73e8',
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
            }
        }
    });
}

// Fechar modal ao clicar fora
window.onclick = function(event) {
    if (event.target === relatorioModal) {
        fecharModal();
    }
}

// Inicializar quando a página carregar
document.addEventListener('DOMContentLoaded', function() {
    // Adicionar event listeners para melhor UX
    const filterInputs = document.querySelectorAll('.form-control');
    filterInputs.forEach(input => {
        input.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                this.closest('form').submit();
            }
        });
    });
});