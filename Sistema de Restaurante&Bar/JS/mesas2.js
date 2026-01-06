/**
 * Sistema de Gestão de Mesas - JavaScript Controller
 * 
 * @file mesas.js
 * @version 2.1.0
 */

class Mesas {
    // Configurações padrão
    static config = {
        apiUrl: '/api/mesas',
        csrfToken: '',
        userLevel: 1,
        maxOccupationTime: 120,
        openingHours: '08:00 às 23:00',
        frequentClients: [],
        modalContainer: '#modals-container',
        notificationContainer: '#notifications-container',
        tablesContainer: '#tablesGrid',
        searchInput: '#tableSearch',
        refreshButton: '#refreshTablesBtn'
    };

    // Inicialização do sistema
    static init(config) {
        // Mesclar configurações
        Object.assign(this.config, config);
        
        // Verificar elementos necessários
        this.checkRequiredElements();
        
        // Configurar eventos
        this.setupEventListeners();
        
        // Carregar dados iniciais
        this.loadTables();
        
        // Iniciar atualização automática
        this.startAutoRefresh();
    }

    // Verificar elementos do DOM
    static checkRequiredElements() {
        const requiredElements = [
            this.config.modalContainer,
            this.config.tablesContainer,
            this.config.searchInput,
            this.config.refreshButton
        ];
        
        requiredElements.forEach(selector => {
            if (!document.querySelector(selector)) {
                console.error(`Elemento não encontrado: ${selector}`);
                throw new Error(`Elemento essencial não encontrado: ${selector}`);
            }
        });
        
        // Criar containers dinâmicos se não existirem
        if (!document.querySelector(this.config.notificationContainer)) {
            const notificationsDiv = document.createElement('div');
            notificationsDiv.id = this.config.notificationContainer.replace('#', '');
            notificationsDiv.className = 'notifications';
            document.body.appendChild(notificationsDiv);
        }
    }

    // Configurar eventos
    static setupEventListeners() {
        // Eventos de botões principais
        document.querySelector(this.config.refreshButton).addEventListener('click', () => this.loadTables());
        document.querySelector(this.config.searchInput).addEventListener('input', (e) => 
            this.filterTables(e.target.value));
        
        // Eventos delegados para elementos dinâmicos
        document.querySelector(this.config.tablesContainer).addEventListener('click', (e) => {
            const tableItem = e.target.closest('.table-item');
            if (!tableItem) return;
            
            const tableId = tableItem.dataset.id;
            const button = e.target.closest('button');
            
            if (!button) return;
            
            // Determinar ação com base nas classes do botão
            if (button.classList.contains('btn-free-table')) {
                this.freeTable(tableId);
            } else if (button.classList.contains('btn-occupy-table')) {
                this.showOccupyModal(tableId);
            } else if (button.classList.contains('btn-reserve-table')) {
                this.showReserveModal(tableId);
            } else if (button.classList.contains('btn-confirm-reservation')) {
                this.confirmReservation(tableId);
            } else if (button.classList.contains('btn-cancel-reservation')) {
                this.cancelReservation(tableId);
            } else if (button.classList.contains('btn-edit-table')) {
                this.showEditModal(tableId);
            } else if (button.classList.contains('btn-table-details')) {
                this.showTableDetails(tableId);
            }
        });
        
        // Eventos adicionais
        document.getElementById('addTableBtn')?.addEventListener('click', () => this.showAddTableModal());
        document.getElementById('addFirstTableBtn')?.addEventListener('click', () => this.showAddTableModal());
        document.getElementById('exportTablesBtn')?.addEventListener('click', () => this.exportTables());
        document.getElementById('filterBtn')?.addEventListener('click', () => this.toggleAdvancedFilters());
        document.getElementById('resetFilters')?.addEventListener('click', () => this.resetFilters());
        
        // Eventos de filtro
        document.getElementById('statusFilter')?.addEventListener('change', () => this.applyFilters());
        document.getElementById('locationFilter')?.addEventListener('change', () => this.applyFilters());
        document.getElementById('capacityFilter')?.addEventListener('change', () => this.applyFilters());
    }

    // =============================================
    // FUNÇÕES PRINCIPAIS
    // =============================================

    // Carregar mesas do servidor
    static async loadTables() {
        try {
            this.showLoading();
            
            const response = await this.fetchData('GET', '');
            
            if (response.success) {
                this.renderTables(response.data.mesas);
                this.updateStatistics(response.data.estatisticas);
                this.showSuccess('Dados atualizados com sucesso!');
            } else {
                this.showError(response.message || 'Erro ao carregar mesas');
            }
        } catch (error) {
            console.error('Erro ao carregar mesas:', error);
            this.showError('Erro ao conectar ao servidor. Tente novamente.');
        } finally {
            this.hideLoading();
        }
    }

    // Renderizar mesas no grid
    static renderTables(mesas) {
        const container = document.querySelector(this.config.tablesContainer);
        
        if (!mesas || mesas.length === 0) {
            container.innerHTML = `
                <div class="empty-state">
                    <i class="fas fa-table"></i>
                    <p>Nenhuma mesa cadastrada</p>
                    ${this.config.userLevel >= 2 ? `
                        <button class="btn btn-primary" id="addFirstTableBtn">
                            <i class="fas fa-plus"></i> Adicionar Primeira Mesa
                        </button>
                    ` : ''}
                </div>
            `;
            
            // Reconfigurar evento do botão
            document.getElementById('addFirstTableBtn')?.addEventListener('click', () => 
                this.showAddTableModal());
                
            return;
        }
        
        // Ordenar mesas por número
        mesas.sort((a, b) => a.numero - b.numero);
        
        // Gerar HTML para cada mesa
        container.innerHTML = mesas.map(mesa => this.createTableCard(mesa)).join('');
    }

    // Criar card de mesa
    static createTableCard(mesa) {
        const statusClass = `status-${mesa.status}`;
        const statusText = this.capitalizeFirstLetter(mesa.status);
        const timeField = mesa.status === 'ocupada' ? mesa.hora_ocupacao : mesa.hora_reserva;
        
        return `
            <div class="table-item ${statusClass}" 
                 data-id="${mesa.id}"
                 data-number="${mesa.numero}"
                 data-status="${mesa.status}"
                 data-location="${mesa.localizacao || ''}"
                 data-capacity="${mesa.capacidade}">
                <div class="table-header">
                    <div class="table-number">${mesa.numero}</div>
                    <div class="table-status-badge">${statusText}</div>
                </div>
                
                <div class="table-info">
                    ${mesa.status !== 'livre' ? `
                        <div class="table-client-info">
                            <i class="fas fa-user"></i>
                            <span>${mesa.cliente_nome || 'Sem nome'}</span>
                        </div>
                        <div class="table-time-info">
                            <i class="far fa-clock"></i>
                            <span>${this.formatTime(timeField)}</span>
                        </div>
                    ` : ''}
                    
                    <div class="table-meta">
                        <span>
                            <i class="fas fa-users"></i>
                            ${mesa.capacidade} pessoa${mesa.capacidade > 1 ? 's' : ''}
                        </span>
                        <span>
                            <i class="fas fa-map-marker-alt"></i>
                            ${mesa.localizacao || 'Não especificada'}
                        </span>
                    </div>
                </div>
                
                <div class="table-actions">
                    ${this.createActionButtons(mesa)}
                </div>
            </div>
        `;
    }

    // Criar botões de ação com base no status
    static createActionButtons(mesa) {
        const baseBtn = (icon, color, action, text = '', title = '') => `
            <button class="btn btn-sm btn-${color} btn-${action}" 
                    data-table="${mesa.id}" 
                    title="${title || action}"
                    ${this.config.userLevel < 1 && ['edit', 'free', 'reserve', 'occupy'].includes(action) ? 'disabled' : ''}>
                <i class="fas fa-${icon}"></i>
                ${text ? ' ' + text : ''}
            </button>
        `;
        
        if (mesa.status === 'ocupada') {
            return baseBtn('door-open', 'success', 'free', '', 'Liberar mesa') + 
                   (this.config.userLevel >= 2 ? baseBtn('edit', 'info', 'edit', '', 'Editar mesa') : '') + 
                   baseBtn('info-circle', 'secondary', 'details', '', 'Detalhes');
        }
        
        if (mesa.status === 'reservada') {
            return baseBtn('user-check', 'success', 'confirm', '', 'Confirmar reserva') + 
                   baseBtn('calendar-times', 'danger', 'cancel', '', 'Cancelar reserva') + 
                   (this.config.userLevel >= 2 ? baseBtn('edit', 'info', 'edit', '', 'Editar mesa') : '') + 
                   baseBtn('info-circle', 'secondary', 'details', '', 'Detalhes');
        }
        
        return baseBtn('user-plus', 'primary', 'occupy', '', 'Ocupar mesa') + 
               baseBtn('calendar-plus', 'warning', 'reserve', '', 'Reservar mesa') + 
               (this.config.userLevel >= 2 ? baseBtn('edit', 'info', 'edit', '', 'Editar mesa') : '') + 
               baseBtn('info-circle', 'secondary', 'details', '', 'Detalhes');
    }

    // Atualizar estatísticas
    static updateStatistics(stats) {
        const badgesContainer = document.querySelector('.header-badges');
        if (!badgesContainer) return;
        
        badgesContainer.innerHTML = `
            <span class="badge bg-danger" title="Mesas ocupadas">
                <i class="fas fa-user-clock"></i> 
                ${stats.ocupadas || 0}
                <small>(${stats.taxa_ocupacao || 0}%)</small>
            </span>
            <span class="badge bg-warning" title="Mesas reservadas">
                <i class="fas fa-calendar-check"></i> 
                ${stats.reservadas || 0}
            </span>
            <span class="badge bg-success" title="Mesas livres">
                <i class="fas fa-check-circle"></i> 
                ${stats.livres || 0}
            </span>
        `;
    }

    // =============================================
    // FILTROS E BUSCA
    // =============================================

    // Filtrar mesas por texto
    static filterTables(searchTerm) {
        const term = searchTerm.toLowerCase().trim();
        const tables = document.querySelectorAll('.table-item');
        
        tables.forEach(table => {
            const textContent = table.textContent.toLowerCase();
            table.style.display = textContent.includes(term) ? '' : 'none';
        });
    }

    // Alternar filtros avançados
    static toggleAdvancedFilters() {
        const filters = document.getElementById('advancedFilters');
        if (filters) {
            filters.style.display = filters.style.display === 'none' ? 'block' : 'none';
        }
    }

    // Aplicar filtros avançados
    static applyFilters() {
        const statusFilter = document.getElementById('statusFilter').value;
        const locationFilter = document.getElementById('locationFilter').value;
        const capacityFilter = document.getElementById('capacityFilter').value;
        
        document.querySelectorAll('.table-item').forEach(table => {
            const matchesStatus = !statusFilter || table.dataset.status === statusFilter;
            const matchesLocation = !locationFilter || table.dataset.location === locationFilter;
            let matchesCapacity = true;
            
            if (capacityFilter) {
                const capacity = parseInt(table.dataset.capacity);
                if (capacityFilter === '6') {
                    matchesCapacity = capacity >= 6;
                } else {
                    matchesCapacity = capacity === parseInt(capacityFilter);
                }
            }
            
            table.style.display = matchesStatus && matchesLocation && matchesCapacity ? '' : 'none';
        });
    }

    // Resetar filtros
    static resetFilters() {
        document.getElementById('statusFilter').value = '';
        document.getElementById('locationFilter').value = '';
        document.getElementById('capacityFilter').value = '';
        this.applyFilters();
    }

    // =============================================
    // AÇÕES DE MESA
    // =============================================

    // Liberar mesa
    static async freeTable(tableId) {
        if (!await this.confirmAction('Liberar esta mesa? O cliente será desvinculado.')) return;
        
        try {
            const response = await this.fetchData('POST', `/${tableId}/free`);
            
            if (response.success) {
                this.showSuccess('Mesa liberada com sucesso!');
                this.loadTables();
            } else {
                this.showError(response.message || 'Erro ao liberar mesa');
            }
        } catch (error) {
            console.error('Erro ao liberar mesa:', error);
            this.showError('Erro ao liberar mesa. Tente novamente.');
        }
    }

    // Confirmar reserva
    static async confirmReservation(tableId) {
        if (!await this.confirmAction('Confirmar reserva e ocupar esta mesa?')) return;
        
        try {
            const response = await this.fetchData('POST', `/${tableId}/confirm`);
            
            if (response.success) {
                this.showSuccess('Reserva confirmada e mesa ocupada!');
                this.loadTables();
            } else {
                this.showError(response.message || 'Erro ao confirmar reserva');
            }
        } catch (error) {
            console.error('Erro ao confirmar reserva:', error);
            this.showError('Erro ao confirmar reserva. Tente novamente.');
        }
    }

    // Cancelar reserva
    static async cancelReservation(tableId) {
        if (!await this.confirmAction('Cancelar esta reserva?')) return;
        
        try {
            const response = await this.fetchData('POST', `/${tableId}/cancel`);
            
            if (response.success) {
                this.showSuccess('Reserva cancelada com sucesso!');
                this.loadTables();
            } else {
                this.showError(response.message || 'Erro ao cancelar reserva');
            }
        } catch (error) {
            console.error('Erro ao cancelar reserva:', error);
            this.showError('Erro ao cancelar reserva. Tente novamente.');
        }
    }

    // Exportar dados
    static async exportTables() {
        try {
            const response = await this.fetchData('GET', '/export');
            
            if (response.success) {
                // Criar planilha
                const ws = XLSX.utils.json_to_sheet(response.data);
                const wb = XLSX.utils.book_new();
                XLSX.utils.book_append_sheet(wb, ws, "Mesas");
                
                // Gerar arquivo
                XLSX.writeFile(wb, `mesas_${new Date().toISOString().slice(0, 10)}.xlsx`);
                this.showSuccess('Dados exportados com sucesso!');
            } else {
                this.showError(response.message || 'Erro ao exportar dados');
            }
        } catch (error) {
            console.error('Erro ao exportar mesas:', error);
            this.showError('Erro ao exportar dados. Tente novamente.');
        }
    }

    // =============================================
    // MODAIS E FORMULÁRIOS
    // =============================================

    // Mostrar modal para adicionar mesa
    static showAddTableModal() {
        this.showModal({
            title: 'Adicionar Nova Mesa',
            body: this.getAddTableForm(),
            submitText: 'Adicionar',
            onSubmit: (formData) => this.addTable(formData)
        });
    }

    // Mostrar modal para ocupar mesa
    static showOccupyModal(tableId) {
        this.showModal({
            title: 'Ocupar Mesa',
            body: this.getOccupyForm(),
            submitText: 'Ocupar',
            onSubmit: (formData) => this.occupyTable(tableId, formData)
        });
    }

    // Mostrar modal para reservar mesa
    static showReserveModal(tableId) {
        this.showModal({
            title: 'Reservar Mesa',
            body: this.getReserveForm(),
            submitText: 'Reservar',
            onSubmit: (formData) => this.reserveTable(tableId, formData)
        });
    }

    // Mostrar modal para editar mesa
    static showEditModal(tableId) {
        this.fetchData('GET', `/${tableId}`)
            .then(response => {
                if (response.success) {
                    this.showModal({
                        title: `Editar Mesa #${response.data.numero}`,
                        body: this.getEditForm(response.data),
                        submitText: 'Salvar',
                        onSubmit: (formData) => this.updateTable(tableId, formData)
                    });
                } else {
                    this.showError(response.message || 'Erro ao carregar dados da mesa');
                }
            })
            .catch(error => {
                console.error('Erro ao carregar dados da mesa:', error);
                this.showError('Erro ao carregar dados da mesa.');
            });
    }

    // Mostrar detalhes da mesa
    static showTableDetails(tableId) {
        this.fetchData('GET', `/${tableId}`)
            .then(response => {
                if (response.success) {
                    this.showModal({
                        title: `Detalhes da Mesa #${response.data.numero}`,
                        body: this.getDetailsContent(response.data),
                        size: 'lg'
                    });
                } else {
                    this.showError(response.message || 'Erro ao carregar detalhes');
                }
            })
            .catch(error => {
                console.error('Erro ao carregar detalhes:', error);
                this.showError('Erro ao carregar detalhes da mesa.');
            });
    }

    // Estrutura genérica para mostrar modal
    static showModal(options) {
        const modalId = 'modal-' + Math.random().toString(36).substr(2, 9);
        const sizeClass = options.size ? `modal-${options.size}` : '';
        
        const modalHTML = `
            <div class="modal fade" id="${modalId}" tabindex="-1" role="dialog" aria-hidden="true">
                <div class="modal-dialog ${sizeClass}" role="document">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">${options.title}</h5>
                            <button type="button" class="close" data-dismiss="modal" aria-label="Fechar">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                        <div class="modal-body">
                            ${options.body}
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-dismiss="modal">Fechar</button>
                            ${options.submitText ? `
                                <button type="button" class="btn btn-primary" id="${modalId}-submit">
                                    ${options.submitText}
                                </button>
                            ` : ''}
                        </div>
                    </div>
                </div>
            </div>
        `;
        
        // Adicionar ao container de modais
        document.querySelector(this.config.modalContainer).innerHTML = modalHTML;
        
        // Mostrar modal
        $(`#${modalId}`).modal('show');
        
        // Configurar submit se houver
        if (options.submitText && options.onSubmit) {
            document.getElementById(`${modalId}-submit`).addEventListener('click', () => {
                const formData = this.getFormData(`#${modalId} form`);
                options.onSubmit(formData);
                $(`#${modalId}`).modal('hide');
            });
        }
        
        // Remover modal quando fechado
        $(`#${modalId}`).on('hidden.bs.modal', () => {
            document.getElementById(modalId)?.remove();
        });
    }

    // =============================================
    // FUNÇÕES UTILITÁRIAS
    // =============================================

    // Requisição HTTP genérica
    static async fetchData(method, endpoint, data = {}) {
        const url = this.config.apiUrl + endpoint;
        const headers = {
            'Content-Type': 'application/json',
            'X-CSRF-Token': this.config.csrfToken
        };
        
        try {
            const response = await fetch(url, {
                method,
                headers,
                body: method !== 'GET' ? JSON.stringify(data) : null,
                credentials: 'same-origin'
            });
            
            return await response.json();
        } catch (error) {
            console.error(`Erro na requisição ${method} ${url}:`, error);
            throw error;
        }
    }

    // Obter dados do formulário
    static getFormData(formSelector) {
        const form = document.querySelector(formSelector);
        if (!form) return {};
        
        const formData = {};
        new FormData(form).forEach((value, key) => {
            formData[key] = value;
        });
        
        return formData;
    }

    // Confirmar ação
    static confirmAction(message) {
        return new Promise(resolve => {
            // Implementação simplificada - pode usar SweetAlert ou similar
            resolve(window.confirm(message));
        });
    }

    // Mostrar loading
    static showLoading() {
        document.querySelector(this.config.tablesContainer).classList.add('loading');
    }

    // Esconder loading
    static hideLoading() {
        document.querySelector(this.config.tablesContainer).classList.remove('loading');
    }

    // Mostrar notificação de sucesso
    static showSuccess(message) {
        this.showNotification(message, 'success');
    }

    // Mostrar notificação de erro
    static showError(message) {
        this.showNotification(message, 'error');
    }

    // Mostrar notificação
    static showNotification(message, type) {
        const notificationId = 'notif-' + Math.random().toString(36).substr(2, 9);
        const icon = type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle';
        
        const notification = document.createElement('div');
        notification.id = notificationId;
        notification.className = `notification ${type}`;
        notification.innerHTML = `
            <i class="fas ${icon}"></i>
            <span>${message}</span>
            <button class="close-notification">&times;</button>
        `;
        
        const container = document.querySelector(this.config.notificationContainer);
        container.appendChild(notification);
        
        // Fechar automaticamente após 5 segundos
        setTimeout(() => {
            notification.classList.add('fade-out');
            setTimeout(() => notification.remove(), 300);
        }, 5000);
        
        // Fechar manualmente
        notification.querySelector('.close-notification').addEventListener('click', () => {
            notification.remove();
        });
    }

    // Atualização automática
    static startAutoRefresh() {
        // Atualizar a cada 5 minutos
        setInterval(() => {
            if (!document.hidden) {
                this.loadTables();
            }
        }, 5 * 60 * 1000);
    }

    // Formatar hora
    static formatTime(timeString) {
        if (!timeString) return 'N/A';
        const date = new Date(timeString);
        return date.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
    }

    // Capitalizar primeira letra
    static capitalizeFirstLetter(string) {
        return string ? string.charAt(0).toUpperCase() + string.slice(1) : '';
    }
}

// Exportar para escopo global
window.Mesas = Mesas;