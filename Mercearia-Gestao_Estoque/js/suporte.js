// suporte.js - Sistema de Suporte Avançado

class SuporteManager {
    constructor() {
        this.init();
    }

    init() {
        this.setupEventListeners();
        this.setupRealTimeValidation();
        this.setupSearchAndFilter();
        this.setupAutoSave();
        this.loadTicketsFromStorage();
    }

    setupEventListeners() {
        // Contadores de caracteres
        this.setupCharacterCounters();
        
        // Informações de prioridade
        this.setupPriorityInfo();
        
        // Upload de arquivos
        this.setupFileUpload();
        
        // Filtros de tickets
        this.setupTicketFilters();
        
        // Modal
        this.setupModal();
    }

    setupCharacterCounters() {
        const assuntoInput = document.getElementById('assunto');
        const descricaoInput = document.getElementById('descricao');
        const assuntoCounter = document.getElementById('assuntoCounter');
        const descricaoCounter = document.getElementById('descricaoCounter');

        assuntoInput.addEventListener('input', () => {
            assuntoCounter.textContent = assuntoInput.value.length;
        });

        descricaoInput.addEventListener('input', () => {
            descricaoCounter.textContent = descricaoInput.value.length;
        });
    }

    setupPriorityInfo() {
        const prioridadeSelect = document.getElementById('prioridade');
        const priorityInfo = document.getElementById('priorityInfo');

        const prazos = {
            'baixa': 'Prazo estimado: 5-7 dias úteis',
            'media': 'Prazo estimado: 2-3 dias úteis',
            'alta': 'Prazo estimado: 24 horas',
            'urgente': 'Prazo estimado: 4-6 horas'
        };

        prioridadeSelect.addEventListener('change', (e) => {
            const prazo = prazos[e.target.value];
            priorityInfo.querySelector('span').textContent = prazo;
        });
    }

    setupFileUpload() {
        const fileInput = document.getElementById('anexo');
        const fileName = document.getElementById('fileName');

        fileInput.addEventListener('change', (e) => {
            const file = e.target.files[0];
            if (file) {
                if (file.size > 5 * 1024 * 1024) {
                    this.showNotification('Arquivo muito grande. Máximo 5MB permitido.', 'error');
                    fileInput.value = '';
                    fileName.textContent = 'Nenhum arquivo selecionado';
                    return;
                }

                const allowedTypes = ['image/jpeg', 'image/png', 'application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
                if (!allowedTypes.includes(file.type)) {
                    this.showNotification('Tipo de arquivo não permitido.', 'error');
                    fileInput.value = '';
                    fileName.textContent = 'Nenhum arquivo selecionado';
                    return;
                }

                fileName.textContent = file.name;
            } else {
                fileName.textContent = 'Nenhum arquivo selecionado';
            }
        });
    }

    setupTicketFilters() {
        // Filtro por status
        document.querySelectorAll('[data-filter]').forEach(btn => {
            btn.addEventListener('click', (e) => {
                const filter = e.target.getAttribute('data-filter');
                this.filterTickets(filter);
                
                // Atualizar botões ativos
                document.querySelectorAll('[data-filter]').forEach(b => {
                    b.classList.remove('active');
                });
                e.target.classList.add('active');
            });
        });

        // Busca em tempo real
        const searchInput = document.getElementById('ticketSearch');
        searchInput.addEventListener('input', (e) => {
            this.searchTickets(e.target.value);
        });
    }

    filterTickets(filter) {
        const tickets = document.querySelectorAll('.ticket-item');
        
        tickets.forEach(ticket => {
            if (filter === 'todos') {
                ticket.style.display = 'block';
            } else if (filter === 'urgente') {
                if (ticket.getAttribute('data-priority') === 'urgente') {
                    ticket.style.display = 'block';
                } else {
                    ticket.style.display = 'none';
                }
            } else {
                if (ticket.getAttribute('data-status') === filter) {
                    ticket.style.display = 'block';
                } else {
                    ticket.style.display = 'none';
                }
            }
        });
    }

    searchTickets(query) {
        const tickets = document.querySelectorAll('.ticket-item');
        const searchTerm = query.toLowerCase().trim();

        tickets.forEach(ticket => {
            const ticketText = ticket.textContent.toLowerCase();
            const assunto = ticket.querySelector('h4').textContent.toLowerCase();
            const descricao = ticket.querySelector('.ticket-body p').textContent.toLowerCase();

            if (assunto.includes(searchTerm) || descricao.includes(searchTerm) || ticketText.includes(searchTerm)) {
                ticket.style.display = 'block';
            } else {
                ticket.style.display = 'none';
            }
        });
    }

    setupRealTimeValidation() {
        const form = document.getElementById('ticketForm');
        const submitBtn = document.getElementById('submitBtn');

        form.addEventListener('input', () => {
            this.validateForm(form);
        });

        // Validação inicial
        this.validateForm(form);
    }

    validateForm(form) {
        const assunto = form.assunto.value.trim();
        const categoria = form.categoria.value;
        const prioridade = form.prioridade.value;
        const descricao = form.descricao.value.trim();
        const submitBtn = document.getElementById('submitBtn');

        const isValid = assunto.length >= 5 && categoria && prioridade && descricao.length >= 10;

        submitBtn.disabled = !isValid;
        
        if (!isValid) {
            submitBtn.title = 'Preencha todos os campos obrigatórios corretamente';
        } else {
            submitBtn.title = '';
        }

        return isValid;
    }

    setupAutoSave() {
        let saveTimeout;
        const form = document.getElementById('ticketForm');

        form.addEventListener('input', () => {
            clearTimeout(saveTimeout);
            saveTimeout = setTimeout(() => {
                this.saveDraft();
            }, 1000);
        });

        // Carregar rascunho ao iniciar
        this.loadDraft();
    }

    saveDraft() {
        const formData = {
            assunto: document.getElementById('assunto').value,
            categoria: document.getElementById('categoria').value,
            prioridade: document.getElementById('prioridade').value,
            descricao: document.getElementById('descricao').value,
            timestamp: new Date().toISOString()
        };

        localStorage.setItem('ticket_draft', JSON.stringify(formData));
        this.showAutoSaveIndicator();
    }

    loadDraft() {
        const draft = localStorage.getItem('ticket_draft');
        if (draft) {
            const data = JSON.parse(draft);
            
            // Verificar se o rascunho é recente (menos de 1 hora)
            const draftTime = new Date(data.timestamp);
            const now = new Date();
            const diffHours = (now - draftTime) / (1000 * 60 * 60);

            if (diffHours < 1) {
                if (confirm('Encontramos um rascunho não salvo. Deseja restaurar?')) {
                    document.getElementById('assunto').value = data.assunto || '';
                    document.getElementById('categoria').value = data.categoria || '';
                    document.getElementById('prioridade').value = data.prioridade || 'media';
                    document.getElementById('descricao').value = data.descricao || '';
                    this.showNotification('Rascunho restaurado com sucesso', 'success');
                } else {
                    localStorage.removeItem('ticket_draft');
                }
            } else {
                localStorage.removeItem('ticket_draft');
            }
        }
    }

    showAutoSaveIndicator() {
        let indicator = document.getElementById('autoSaveIndicator');
        if (!indicator) {
            indicator = document.createElement('div');
            indicator.id = 'autoSaveIndicator';
            indicator.style.cssText = `
                position: fixed;
                bottom: 20px;
                right: 20px;
                background: var(--support-success);
                color: white;
                padding: 0.5rem 1rem;
                border-radius: 20px;
                font-size: 0.8rem;
                z-index: 1000;
                animation: slideInUp 0.3s ease-out;
            `;
            document.body.appendChild(indicator);
        }

        indicator.innerHTML = '<i class="fas fa-save"></i> Rascunho salvo';
        indicator.style.display = 'block';

        setTimeout(() => {
            indicator.style.display = 'none';
        }, 2000);
    }

    setupModal() {
        const modal = document.getElementById('ticketModal');
        const closeBtn = modal.querySelector('.close-modal');

        closeBtn.addEventListener('click', () => {
            this.closeModal();
        });

        modal.addEventListener('click', (e) => {
            if (e.target === modal) {
                this.closeModal();
            }
        });

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                this.closeModal();
            }
        });
    }

    // Funções globais
    toggleForm() {
        const form = document.querySelector('.support-form');
        const toggleBtn = document.querySelector('.support-form-section .btn');

        form.style.display = form.style.display === 'none' ? 'block' : 'none';
        toggleBtn.querySelector('i').className = form.style.display === 'none' ? 
            'fas fa-chevron-down' : 'fas fa-chevron-up';
    }

    salvarRascunho() {
        this.saveDraft();
        this.showNotification('Rascunho salvo com sucesso!', 'success');
    }

    verDetalhesTicket(ticketId) {
        // Simular carregamento de dados do ticket
        const modalContent = document.getElementById('ticketModalContent');
        modalContent.innerHTML = `
            <div class="ticket-details">
                <div class="loading">Carregando...</div>
            </div>
        `;

        this.showModal();

        // Simular API call
        setTimeout(() => {
            modalContent.innerHTML = this.generateTicketDetails(ticketId);
        }, 1000);
    }

    generateTicketDetails(ticketId) {
        return `
            <div class="ticket-details">
                <div class="detail-header">
                    <h4>Ticket #${ticketId} - Problema no Sistema de Vendas</h4>
                    <div class="detail-meta">
                        <span class="status-badge status-aberto">Aberto</span>
                        <span class="priority-badge priority-alta">Alta</span>
                    </div>
                </div>
                
                <div class="detail-content">
                    <div class="detail-section">
                        <h5>Descrição do Problema</h5>
                        <p>O sistema de vendas está apresentando lentidão durante o processamento de pagamentos com cartão. 
                        O problema ocorre especificamente nas transações acima de 1000 MZN.</p>
                    </div>
                    
                    <div class="detail-section">
                        <h5>Informações Adicionais</h5>
                        <div class="info-grid">
                            <div class="info-item">
                                <strong>Categoria:</strong>
                                <span>Problema Técnico</span>
                            </div>
                            <div class="info-item">
                                <strong>Data de Criação:</strong>
                                <span>15/12/2024 14:30</span>
                            </div>
                            <div class="info-item">
                                <strong>Última Atualização:</strong>
                                <span>15/12/2024 16:45</span>
                            </div>
                            <div class="info-item">
                                <strong>Usuário:</strong>
                                <span>João Silva</span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="detail-section">
                        <h5>Histórico de Respostas</h5>
                        <div class="responses-list">
                            <div class="response-item">
                                <div class="response-header">
                                    <strong>Suporte Técnico</strong>
                                    <span>15/12/2024 15:20</span>
                                </div>
                                <p>Estamos analisando o problema. Já identificamos que a lentidão está relacionada ao gateway de pagamento.</p>
                            </div>
                            <div class="response-item">
                                <div class="response-header">
                                    <strong>João Silva</strong>
                                    <span>15/12/2024 14:30</span>
                                </div>
                                <p>O sistema está muito lento ao processar vendas com cartão. Isso está afetando nosso atendimento aos clientes.</p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="detail-actions">
                    <button class="btn btn-primary" onclick="responderTicket(${ticketId})">
                        <i class="fas fa-reply"></i> Responder
                    </button>
                    <button class="btn btn-success" onclick="alterarStatus(${ticketId}, 'resolvido')">
                        <i class="fas fa-check"></i> Marcar como Resolvido
                    </button>
                    <button class="btn btn-outline" onclick="this.closeModal()">
                        <i class="fas fa-times"></i> Fechar
                    </button>
                </div>
            </div>
        `;
    }

    responderTicket(ticketId) {
        const resposta = prompt(`Digite sua resposta para o ticket #${ticketId}:`);
        if (resposta && resposta.trim()) {
            // Simular envio da resposta
            this.showNotification(`Resposta enviada para o ticket #${ticketId}`, 'success');
            
            // Em produção, aqui viria uma chamada AJAX
            console.log('Resposta do ticket:', { ticketId, resposta });
        }
    }

    async alterarStatus(ticketId, novoStatus) {
        if (confirm(`Deseja alterar o status do ticket #${ticketId} para "${novoStatus}"?`)) {
            // Mostrar loading
            this.showLoading(true);
            
            try {
                // Simular API call
                await new Promise(resolve => setTimeout(resolve, 1000));
                
                // Em produção, seria uma chamada AJAX real
                const formData = new FormData();
                formData.append('action', 'update_status');
                formData.append('ticket_id', ticketId);
                formData.append('novo_status', novoStatus);
                
                const response = await fetch('', {
                    method: 'POST',
                    body: formData
                });
                
                if (response.ok) {
                    this.showNotification(`Status do ticket #${ticketId} atualizado para ${novoStatus}`, 'success');
                    setTimeout(() => location.reload(), 1000);
                } else {
                    throw new Error('Erro ao atualizar status');
                }
            } catch (error) {
                this.showNotification('Erro ao atualizar status do ticket', 'error');
                console.error('Erro:', error);
            } finally {
                this.showLoading(false);
            }
        }
    }

    atribuirTicket(ticketId) {
        const agentes = ['Ana Silva', 'Carlos Santos', 'Maria Fernandes', 'Pedro Costa'];
        const agente = prompt(`Atribuir ticket #${ticketId} para:\n${agentes.join(', ')}`);
        
        if (agente && agentes.includes(agente)) {
            this.showNotification(`Ticket #${ticketId} atribuído para ${agente}`, 'success');
        } else if (agente) {
            this.showNotification('Agente não encontrado', 'error');
        }
    }

    fecharTicket(ticketId) {
        if (confirm(`Deseja fechar o ticket #${ticketId}? Esta ação não pode ser desfeita.`)) {
            this.alterarStatus(ticketId, 'fechado');
        }
    }

    toggleDropdown(button) {
        const dropdown = button.nextElementSibling;
        const isShowing = dropdown.classList.contains('show');
        
        // Fechar todos os dropdowns
        document.querySelectorAll('.dropdown-menu').forEach(menu => {
            menu.classList.remove('show');
        });
        
        // Abrir/fechar o dropdown atual
        if (!isShowing) {
            dropdown.classList.add('show');
        }
        
        // Fechar ao clicar fora
        document.addEventListener('click', (e) => {
            if (!dropdown.contains(e.target) && e.target !== button) {
                dropdown.classList.remove('show');
            }
        }, { once: true });
    }

    showModal() {
        document.getElementById('ticketModal').classList.add('show');
    }

    closeModal() {
        document.getElementById('ticketModal').classList.remove('show');
    }

    showNotification(message, type = 'info') {
        // Usar sistema de notificações global se disponível
        if (window.showNotification) {
            window.showNotification(message, type);
            return;
        }

        // Fallback simples
        const notification = document.createElement('div');
        notification.className = `alert alert-${type}`;
        notification.innerHTML = `
            <i class="fas fa-${this.getNotificationIcon(type)}"></i>
            ${message}
        `;
        notification.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 1000;
            animation: slideInRight 0.3s ease-out;
        `;
        
        document.body.appendChild(notification);
        
        setTimeout(() => {
            notification.remove();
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

    showLoading(show) {
        if (show) {
            document.body.style.opacity = '0.7';
            document.body.style.pointerEvents = 'none';
        } else {
            document.body.style.opacity = '';
            document.body.style.pointerEvents = '';
        }
    }

    loadTicketsFromStorage() {
        // Carregar estado dos filtros
        const savedFilter = localStorage.getItem('ticket_filter');
        if (savedFilter) {
            this.filterTickets(savedFilter);
            document.querySelector(`[data-filter="${savedFilter}"]`)?.classList.add('active');
        }
    }
}

// Inicializar sistema
document.addEventListener('DOMContentLoaded', () => {
    window.suporteManager = new SuporteManager();
});

// Funções globais para uso no HTML
function toggleForm() {
    window.suporteManager.toggleForm();
}

function salvarRascunho() {
    window.suporteManager.salvarRascunho();
}

function verDetalhesTicket(ticketId) {
    window.suporteManager.verDetalhesTicket(ticketId);
}

function responderTicket(ticketId) {
    window.suporteManager.responderTicket(ticketId);
}

function alterarStatus(ticketId, novoStatus) {
    window.suporteManager.alterarStatus(ticketId, novoStatus);
}

function atribuirTicket(ticketId) {
    window.suporteManager.atribuirTicket(ticketId);
}

function fecharTicket(ticketId) {
    window.suporteManager.fecharTicket(ticketId);
}

function toggleDropdown(button) {
    window.suporteManager.toggleDropdown(button);
}

// Fechar dropdowns ao rolar a página
window.addEventListener('scroll', () => {
    document.querySelectorAll('.dropdown-menu').forEach(menu => {
        menu.classList.remove('show');
    });
});


// suporte.js - Continuação - Funcionalidades Avançadas

class AdvancedSuporteManager extends SuporteManager {
    constructor() {
        super();
        this.initAdvancedFeatures();
    }

    initAdvancedFeatures() {
        this.setupRealTimeNotifications();
        this.setupKeyboardShortcuts();
        this.setupAdvancedSearch();
        this.setupCollaborationTools();
        this.setupSLA tracking();
        this.setupAnalyticsDashboard();
        this.setupTemplateSystem();
        this.setupReportingSystem();
    }

    setupRealTimeNotifications() {
        // Simular notificações em tempo real
        this.setupNotificationCenter();
        this.startNotificationPolling();
    }

    setupNotificationCenter() {
        this.notificationContainer = document.createElement('div');
        this.notificationContainer.className = 'notification-center';
        document.body.appendChild(this.notificationContainer);
    }

    startNotificationPolling() {
        // Simular polling para novas notificações
        setInterval(() => {
            if (Math.random() > 0.7) { // 30% chance de nova notificação
                this.showRandomNotification();
            }
        }, 30000); // Verificar a cada 30 segundos
    }

    showRandomNotification() {
        const notifications = [
            {
                type: 'info',
                title: 'Novo Ticket Criado',
                message: 'Um novo ticket foi criado por um usuário'
            },
            {
                type: 'warning',
                title: 'Ticket Urgente',
                message: 'Um ticket com prioridade urgente precisa de atenção'
            },
            {
                type: 'success',
                title: 'Ticket Resolvido',
                message: 'Um ticket foi marcado como resolvido'
            }
        ];

        const notification = notifications[Math.floor(Math.random() * notifications.length)];
        this.showNotification(notification.message, notification.type);
    }

    setupKeyboardShortcuts() {
        document.addEventListener('keydown', (e) => {
            // Ctrl/Cmd + K - Busca
            if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
                e.preventDefault();
                document.getElementById('ticketSearch').focus();
            }

            // Ctrl/Cmd + N - Novo Ticket
            if ((e.ctrlKey || e.metaKey) && e.key === 'n') {
                e.preventDefault();
                this.toggleForm();
            }

            // Ctrl/Cmd + / - Mostrar atalhos
            if ((e.ctrlKey || e.metaKey) && e.key === '/') {
                e.preventDefault();
                this.toggleKeyboardShortcuts();
            }

            // Escape - Fechar modais/dropdowns
            if (e.key === 'Escape') {
                this.closeAllModals();
            }
        });
    }

    toggleKeyboardShortcuts() {
        let shortcutsPanel = document.getElementById('keyboardShortcuts');
        
        if (!shortcutsPanel) {
            shortcutsPanel = document.createElement('div');
            shortcutsPanel.id = 'keyboardShortcuts';
            shortcutsPanel.className = 'keyboard-shortcuts';
            shortcutsPanel.innerHTML = `
                <h4>Atalhos de Teclado</h4>
                <div class="shortcut-item">
                    <span>Buscar Tickets</span>
                    <div class="shortcut-keys">
                        <kbd class="key">Ctrl</kbd>
                        <kbd class="key">K</kbd>
                    </div>
                </div>
                <div class="shortcut-item">
                    <span>Novo Ticket</span>
                    <div class="shortcut-keys">
                        <kbd class="key">Ctrl</kbd>
                        <kbd class="key">N</kbd>
                    </div>
                </div>
                <div class="shortcut-item">
                    <span>Fechar Modal</span>
                    <div class="shortcut-keys">
                        <kbd class="key">Esc</kbd>
                    </div>
                </div>
                <div class="shortcut-item">
                    <span>Mostrar Atalhos</span>
                    <div class="shortcut-keys">
                        <kbd class="key">Ctrl</kbd>
                        <kbd class="key">/</kbd>
                    </div>
                </div>
            `;
            document.body.appendChild(shortcutsPanel);
        }

        shortcutsPanel.classList.toggle('show');
    }

    setupAdvancedSearch() {
        const searchInput = document.getElementById('ticketSearch');
        
        searchInput.addEventListener('focus', () => {
            this.showAdvancedSearch();
        });

        // Implementar busca por tags
        this.setupTagSystem();
    }

    showAdvancedSearch() {
        let advancedSearch = document.getElementById('advancedSearch');
        
        if (!advancedSearch) {
            advancedSearch = document.createElement('div');
            advancedSearch.id = 'advancedSearch';
            advancedSearch.className = 'advanced-search';
            advancedSearch.innerHTML = `
                <h4>Busca Avançada</h4>
                <div class="search-filters">
                    <div class="form-group">
                        <label>Data de Criação</label>
                        <div class="date-range">
                            <input type="date" class="form-control" id="dataInicio">
                            <input type="date" class="form-control" id="dataFim">
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Status</label>
                        <select class="form-control" id="filtroStatus">
                            <option value="">Todos</option>
                            <option value="aberto">Aberto</option>
                            <option value="em_andamento">Em Andamento</option>
                            <option value="resolvido">Resolvido</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Prioridade</label>
                        <select class="form-control" id="filtroPrioridade">
                            <option value="">Todas</option>
                            <option value="urgente">Urgente</option>
                            <option value="alta">Alta</option>
                            <option value="media">Média</option>
                            <option value="baixa">Baixa</option>
                        </select>
                    </div>
                </div>
                <div class="form-actions">
                    <button class="btn btn-primary" onclick="this.aplicarFiltrosAvancados()">Aplicar Filtros</button>
                    <button class="btn btn-secondary" onclick="this.limparFiltrosAvancados()">Limpar</button>
                </div>
            `;
            
            const searchContainer = searchInput.parentElement;
            searchContainer.appendChild(advancedSearch);
        }

        advancedSearch.classList.add('show');
    }

    aplicarFiltrosAvancados() {
        const dataInicio = document.getElementById('dataInicio').value;
        const dataFim = document.getElementById('dataFim').value;
        const status = document.getElementById('filtroStatus').value;
        const prioridade = document.getElementById('filtroPrioridade').value;

        // Aplicar filtros combinados
        this.aplicarFiltrosCombinados({ dataInicio, dataFim, status, prioridade });
        this.showNotification('Filtros avançados aplicados', 'success');
    }

    aplicarFiltrosCombinados(filtros) {
        const tickets = document.querySelectorAll('.ticket-item');
        
        tickets.forEach(ticket => {
            let shouldShow = true;

            // Filtro por data
            if (filtros.dataInicio) {
                const ticketDate = new Date(ticket.getAttribute('data-criacao'));
                const filterDate = new Date(filtros.dataInicio);
                if (ticketDate < filterDate) shouldShow = false;
            }

            if (filtros.dataFim) {
                const ticketDate = new Date(ticket.getAttribute('data-criacao'));
                const filterDate = new Date(filtros.dataFim);
                if (ticketDate > filterDate) shouldShow = false;
            }

            // Filtro por status
            if (filtros.status && ticket.getAttribute('data-status') !== filtros.status) {
                shouldShow = false;
            }

            // Filtro por prioridade
            if (filtros.prioridade && ticket.getAttribute('data-priority') !== filtros.prioridade) {
                shouldShow = false;
            }

            ticket.style.display = shouldShow ? 'block' : 'none';
        });
    }

    setupTagSystem() {
        // Implementar sistema de tags para tickets
        this.tags = new Set();
    }

    adicionarTag(tag) {
        this.tags.add(tag);
        this.atualizarInterfaceTags();
    }

    removerTag(tag) {
        this.tags.delete(tag);
        this.atualizarInterfaceTags();
    }

    atualizarInterfaceTags() {
        let tagsContainer = document.getElementById('tagsContainer');
        
        if (!tagsContainer) {
            tagsContainer = document.createElement('div');
            tagsContainer.id = 'tagsContainer';
            tagsContainer.className = 'tags-container';
            document.querySelector('.section-actions').appendChild(tagsContainer);
        }

        tagsContainer.innerHTML = '';
        
        this.tags.forEach(tag => {
            const tagElement = document.createElement('span');
            tagElement.className = 'tag';
            tagElement.innerHTML = `
                ${tag}
                <button class="tag-remove" onclick="suporteManager.removerTag('${tag}')">&times;</button>
            `;
            tagsContainer.appendChild(tagElement);
        });
    }

    setupCollaborationTools() {
        this.setupInternalComments();
        this.setupUserMentions();
        this.setupTicketAssignment();
    }

    setupInternalComments() {
        // Sistema de comentários internos para a equipe
        this.comments = new Map();
    }

    adicionarComentarioInterno(ticketId, comentario) {
        if (!this.comments.has(ticketId)) {
            this.comments.set(ticketId, []);
        }
        
        this.comments.get(ticketId).push({
            texto: comentario,
            autor: 'Você',
            data: new Date().toLocaleString()
        });
        
        this.mostrarComentariosInternos(ticketId);
    }

    mostrarComentariosInternos(ticketId) {
        const ticketElement = document.querySelector(`[data-id="${ticketId}"]`);
        let commentsPanel = ticketElement.querySelector('.internal-comments');
        
        if (!commentsPanel) {
            commentsPanel = document.createElement('div');
            commentsPanel.className = 'internal-comments';
            ticketElement.querySelector('.ticket-body').after(commentsPanel);
        }

        const comentarios = this.comments.get(ticketId) || [];
        commentsPanel.innerHTML = `
            <h5>Comentários Internos</h5>
            ${comentarios.map(comment => `
                <div class="comment">
                    <div class="comment-header">
                        <span class="comment-author">${comment.autor}</span>
                        <span class="comment-date">${comment.data}</span>
                    </div>
                    <div class="comment-text">${comment.texto}</div>
                </div>
            `).join('')}
            <div class="comment-form">
                <textarea placeholder="Adicionar comentário interno..." rows="2"></textarea>
                <button class="btn btn-sm btn-primary" onclick="this.adicionarComentario(${ticketId}, this)">Comentar</button>
            </div>
        `;
    }

    setupSLA tracking() {
        // Sistema de tracking de SLA (Service Level Agreement)
        this.slaConfig = {
            respostaInicial: 4, // horas
            resolucao: 24, // horas
            urgente: 2 // horas
        };

        this.iniciarTrackingSLA();
    }

    iniciarTrackingSLA() {
        setInterval(() => {
            this.atualizarSLAs();
        }, 60000); // Atualizar a cada minuto
    }

    atualizarSLAs() {
        const tickets = document.querySelectorAll('.ticket-item[data-status="aberto"]');
        
        tickets.forEach(ticket => {
            const ticketId = ticket.getAttribute('data-id');
            const prioridade = ticket.getAttribute('data-priority');
            const dataCriacao = new Date(ticket.getAttribute('data-criacao'));
            const agora = new Date();
            const horasDecorridas = (agora - dataCriacao) / (1000 * 60 * 60);

            const slaLimite = prioridade === 'urgente' ? this.slaConfig.urgente : this.slaConfig.respostaInicial;
            
            if (horasDecorridas > slaLimite) {
                this.marcarSLAExpirado(ticket);
            } else if (horasDecorridas > slaLimite * 0.8) {
                this.marcarSLACritico(ticket);
            }
        });
    }

    marcarSLAExpirado(ticket) {
        ticket.classList.add('urgent-flash');
        ticket.style.borderLeftColor = 'var(--priority-urgent)';
    }

    marcarSLACritico(ticket) {
        ticket.classList.add('highlight');
    }

    setupAnalyticsDashboard() {
        this.setupRealTimeStats();
        this.setupTrendAnalysis();
        this.setupPerformanceMetrics();
    }

    setupRealTimeStats() {
        // Atualizar estatísticas em tempo real
        setInterval(() => {
            this.atualizarEstatisticas();
        }, 30000);
    }

    async atualizarEstatisticas() {
        try {
            const response = await this.fetchTicketStats();
            this.atualizarInterfaceEstatisticas(response.stats);
        } catch (error) {
            console.error('Erro ao atualizar estatísticas:', error);
        }
    }

    async fetchTicketStats() {
        // Simular API call
        return new Promise((resolve) => {
            setTimeout(() => {
                resolve({
                    stats: [
                        { categoria: 'problema_tecnico', total: 15, tempo_medio_resolucao: 6.2 },
                        { categoria: 'duvida_funcionalidade', total: 8, tempo_medio_resolucao: 2.1 },
                        { categoria: 'sugestao_melhoria', total: 3, tempo_medio_resolucao: 12.5 }
                    ]
                });
            }, 1000);
        });
    }

    setupTemplateSystem() {
        this.templates = {
            'resposta_padrao': 'Obrigado pelo seu ticket. Nossa equipe está analisando e retornará em breve.',
            'solicitar_info': 'Precisamos de mais informações para ajudar. Poderia detalhar melhor o problema?',
            'problema_conhecido': 'Este é um problema conhecido. Nossa equipe já está trabalhando na solução.',
            'resolvido': 'Verificamos e o problema foi resolvido. Está funcionando corretamente agora?'
        };

        this.integrarTemplates();
    }

    integrarTemplates() {
        const templateHTML = document.getElementById('quickResponseTemplate');
        if (templateHTML) {
            document.querySelector('.support-form').insertAdjacentHTML('beforeend', templateHTML.innerHTML);
        }
    }

    usarTemplate(templateKey) {
        const textarea = document.getElementById('descricao');
        textarea.value = this.templates[templateKey] || '';
        this.showNotification('Template aplicado com sucesso', 'success');
    }

    setupReportingSystem() {
        this.setupReportGeneration();
        this.setupExportTools();
    }

    setupReportGeneration() {
        // Sistema de geração de relatórios
        this.reportTemplates = {
            'diario': this.gerarRelatorioDiario,
            'semanal': this.gerarRelatorioSemanal,
            'mensal': this.gerarRelatorioMensal
        };
    }

    async gerarRelatorioDiario() {
        this.showLoading(true);
        
        try {
            // Simular geração de relatório
            await new Promise(resolve => setTimeout(resolve, 2000));
            
            const relatorio = {
                data: new Date().toLocaleDateString(),
                ticketsNovos: 5,
                ticketsResolvidos: 3,
                tempoMedioResposta: '2.3h',
                satisfacao: '4.5/5.0'
            };

            this.mostrarRelatorio(relatorio);
        } finally {
            this.showLoading(false);
        }
    }

    mostrarRelatorio(relatorio) {
        const modalContent = `
            <div class="report-view">
                <h4>Relatório Diário - ${relatorio.data}</h4>
                <div class="report-stats">
                    <div class="stat-item">
                        <span class="stat-value">${relatorio.ticketsNovos}</span>
                        <span class="stat-label">Novos Tickets</span>
                    </div>
                    <div class="stat-item">
                        <span class="stat-value">${relatorio.ticketsResolvidos}</span>
                        <span class="stat-label">Resolvidos</span>
                    </div>
                    <div class="stat-item">
                        <span class="stat-value">${relatorio.tempoMedioResposta}</span>
                        <span class="stat-label">Tempo Médio</span>
                    </div>
                    <div class="stat-item">
                        <span class="stat-value">${relatorio.satisfacao}</span>
                        <span class="stat-label">Satisfação</span>
                    </div>
                </div>
                <div class="report-actions">
                    <button class="btn btn-primary" onclick="this.exportarRelatorio()">
                        <i class="fas fa-download"></i> Exportar PDF
                    </button>
                    <button class="btn btn-secondary" onclick="this.compartilharRelatorio()">
                        <i class="fas fa-share"></i> Compartilhar
                    </button>
                </div>
            </div>
        `;

        this.showCustomModal('Relatório Diário', modalContent);
    }

    // Métodos utilitários avançados
    closeAllModals() {
        document.querySelectorAll('.modal').forEach(modal => {
            modal.classList.remove('show');
        });
        
        document.querySelectorAll('.dropdown-menu').forEach(menu => {
            menu.classList.remove('show');
        });
    }

    showCustomModal(title, content) {
        const modal = document.createElement('div');
        modal.className = 'modal';
        modal.innerHTML = `
            <div class="modal-content">
                <div class="modal-header">
                    <h3>${title}</h3>
                    <button class="close-modal">&times;</button>
                </div>
                <div class="modal-body">
                    ${content}
                </div>
            </div>
        `;

        document.body.appendChild(modal);
        modal.classList.add('show');

        modal.querySelector('.close-modal').onclick = () => modal.remove();
        modal.onclick = (e) => {
            if (e.target === modal) modal.remove();
        };
    }

    // Novas funções globais
    mostrarEstatisticas() {
        document.getElementById('statsModal').classList.add('show');
    }

    mostrarConfiguracoes() {
        document.getElementById('settingsModal').classList.add('show');
    }

    usarRespostaRapida(resposta) {
        // Esta função seria chamada pelos botões de resposta rápida
        console.log('Usando resposta:', resposta);
        // Implementar lógica para inserir a resposta no campo apropriado
    }
}

// Substituir a inicialização anterior
document.addEventListener('DOMContentLoaded', () => {
    window.suporteManager = new AdvancedSuporteManager();
});

// Adicionar novas funções globais
window.mostrarEstatisticas = () => window.suporteManager.mostrarEstatisticas();
window.mostrarConfiguracoes = () => window.suporteManager.mostrarConfiguracoes();
window.usarRespostaRapida = (resposta) => window.suporteManager.usarRespostaRapida(resposta);
