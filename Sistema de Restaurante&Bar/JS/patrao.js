document.addEventListener('DOMContentLoaded', function() {
    // ========== CONSTANTES E VARIÁVEIS ==========
    const DOM = {
        menuToggle: document.querySelector('.menu-toggle'),
        sidebar: document.querySelector('.sidebar'),
        tabBtns: document.querySelectorAll('.tab-btn'),
        tabContents: document.querySelectorAll('.tab-content'),
        freeTableBtns: document.querySelectorAll('.btn-free-table'),
        occupyTableBtns: document.querySelectorAll('.btn-occupy-table'),
        themeToggle: document.getElementById('themeToggle'),
        prevMonthBtn: document.getElementById('prevMonth'),
        nextMonthBtn: document.getElementById('nextMonth'),
        currentMonthEl: document.getElementById('currentMonth'),
        addEventBtn: document.getElementById('addEvent'),
        addTaskBtn: document.getElementById('addTask'),
        eventModal: document.getElementById('eventModal'),
        taskModal: document.getElementById('taskModal'),
        eventForm: document.getElementById('eventForm'),
        taskForm: document.getElementById('taskForm'),
        statsPeriod: document.getElementById('statsPeriod'),
        reportType: document.getElementById('reportType'),
        closeModals: document.querySelectorAll('.close-modal')
    };

    // ========== FUNÇÕES UTILITÁRIAS ==========
    const Utils = {
        toggleActiveClass: (elements, className = 'active') => {
            elements.forEach(el => el.classList.toggle(className));
        },
        
        removeActiveClass: (elements, className = 'active') => {
            elements.forEach(el => el.classList.remove(className));
        },
        
        addActiveClass: (element, className = 'active') => {
            element.classList.add(className);
        },
        
        fetchData: async (url, options = {}) => {
            try {
                const response = await fetch(url, options);
                return await response.json();
            } catch (error) {
                console.error('Erro na requisição:', error);
                return { success: false, error: error.message };
            }
        }
    };

    // ========== MANIPULAÇÃO DO SIDEBAR ==========
    if (DOM.menuToggle && DOM.sidebar) {
        DOM.menuToggle.addEventListener('click', () => {
            DOM.sidebar.classList.toggle('active');
        });
    }

    // ========== SISTEMA DE TABS ==========
    if (DOM.tabBtns.length) {
        DOM.tabBtns.forEach(btn => {
            btn.addEventListener('click', function() {
                const tabId = this.getAttribute('data-tab');
                
                // Remove active de todos
                Utils.removeActiveClass(DOM.tabBtns);
                Utils.removeActiveClass(DOM.tabContents);
                
                // Adiciona active no selecionado
                Utils.addActiveClass(this);
                Utils.addActiveClass(document.getElementById(tabId));
            });
        });
    }

    // ========== GRÁFICOS ==========
    const initCharts = () => {
        if (typeof Chart === 'undefined') return;

        // Gráfico de Faturamento
        const ctxFaturamento = document.getElementById('faturamentoChart')?.getContext('2d');
        if (ctxFaturamento) {
            new Chart(ctxFaturamento, {
                type: 'line',
                data: {
                    labels: <?= json_encode($relatorios['meses']) ?>,
                    datasets: [{
                        label: 'Faturamento (MZN)',
                        data: <?= json_encode($relatorios['valores_faturamento']) ?>,
                        backgroundColor: 'rgba(52, 152, 219, 0.2)',
                        borderColor: 'rgba(52, 152, 219, 1)',
                        borderWidth: 2,
                        tension: 0.4,
                        fill: true
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: { position: 'top' },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    return ' ' + context.parsed.y.toLocaleString('pt-BR', {
                                        style: 'currency',
                                        currency: 'MZN'
                                    });
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                callback: function(value) {
                                    return value.toLocaleString('pt-BR', {
                                        style: 'currency',
                                        currency: 'MZN'
                                    });
                                }
                            }
                        }
                    }
                }
            });
        }

        // Gráfico de Vendas
        const ctxVendas = document.getElementById('vendasChart')?.getContext('2d');
        if (ctxVendas) {
            new Chart(ctxVendas, {
                type: 'bar',
                data: {
                    labels: <?= json_encode($relatorios['categorias_vendas']) ?>,
                    datasets: [{
                        label: 'Quantidade Vendida',
                        data: <?= json_encode($relatorios['quantidades_vendas']) ?>,
                        backgroundColor: 'rgba(46, 204, 113, 0.7)',
                        borderColor: 'rgba(46, 204, 113, 1)',
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    scales: { y: { beginAtZero: true } }
                }
            });
        }

        // Gráfico de Clientes
        const ctxClientes = document.getElementById('clientesChart')?.getContext('2d');
        if (ctxClientes) {
            new Chart(ctxClientes, {
                type: 'doughnut',
                data: {
                    labels: ['Novos', 'Recorrentes', 'Inativos'],
                    datasets: [{
                        data: <?= json_encode($relatorios['dados_clientes']) ?>,
                        backgroundColor: [
                            'rgba(52, 152, 219, 0.7)',
                            'rgba(155, 89, 182, 0.7)',
                            'rgba(231, 76, 60, 0.7)'
                        ],
                        borderColor: [
                            'rgba(52, 152, 219, 1)',
                            'rgba(155, 89, 182, 1)',
                            'rgba(231, 76, 60, 1)'
                        ],
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    plugins: { legend: { position: 'bottom' } }
                }
            });
        }
    };

    // ========== CALENDÁRIO ==========
    const initCalendar = () => {
        const calendarEl = document.getElementById('mini-calendar');
        if (!calendarEl || typeof FullCalendar === 'undefined') return;

        const calendar = new FullCalendar.Calendar(calendarEl, {
            initialView: 'dayGridMonth',
            headerToolbar: false,
            height: 'auto',
            locale: 'pt',
            firstDay: 1,
            dayMaxEvents: true,
            events: <?= json_encode(array_map(function($evento) {
                return [
                    'title' => $evento['titulo'],
                    'start' => $evento['data'] . 'T' . $evento['hora_inicio'],
                    'end' => $evento['data'] . 'T' . $evento['hora_fim'],
                    'color' => $evento['cor'] ?? '#3498db'
                ];
            }, $eventos)) ?>
        });

        calendar.render();

        // Atualizar mês atual
        const updateMonthTitle = () => {
            if (DOM.currentMonthEl) {
                DOM.currentMonthEl.textContent = calendar.view.title;
            }
        };

        // Navegação do calendário
        if (DOM.prevMonthBtn) {
            DOM.prevMonthBtn.addEventListener('click', () => {
                calendar.prev();
                updateMonthTitle();
            });
        }

        if (DOM.nextMonthBtn) {
            DOM.nextMonthBtn.addEventListener('click', () => {
                calendar.next();
                updateMonthTitle();
            });
        }

        updateMonthTitle();
    };

    // ========== CONTROLE DE MESAS ==========
    const handleTables = () => {
        const tableActions = {
            liberar: async (tableId) => {
                const data = await Utils.fetchData(`./PHP/API/api/mesa.php?action=liberar&id=${tableId}`);
                if (data.success) location.reload();
            },
            
            ocupar: async (tableId) => {
                const data = await Utils.fetchData(`./PHP/API/api/mesa.php?action=ocupar&id=${tableId}`);
                if (data.success) location.reload();
            }
        };

        DOM.freeTableBtns.forEach(btn => {
            btn.addEventListener('click', function() {
                const tableId = this.getAttribute('data-table');
                tableActions.liberar(tableId);
            });
        });

        DOM.occupyTableBtns.forEach(btn => {
            btn.addEventListener('click', function() {
                const tableId = this.getAttribute('data-table');
                tableActions.ocupar(tableId);
            });
        });
    };

    // ========== TEMA ESCURO ==========
    const initThemeToggle = () => {
        if (!DOM.themeToggle) return;

        const updateThemeIcon = () => {
            const icon = DOM.themeToggle.querySelector('i');
            if (!icon) return;

            if (document.body.classList.contains('dark-mode')) {
                icon.classList.replace('fa-moon', 'fa-sun');
            } else {
                icon.classList.replace('fa-sun', 'fa-moon');
            }
        };

        DOM.themeToggle.addEventListener('click', function() {
            document.body.classList.toggle('dark-mode');
            localStorage.setItem('darkMode', document.body.classList.contains('dark-mode'));
            updateThemeIcon();
        });

        // Carregar preferência
        if (localStorage.getItem('darkMode') === 'true') {
            document.body.classList.add('dark-mode');
            updateThemeIcon();
        }
    };

    // ========== MODAIS ==========
    const initModals = () => {
        // Funções comuns
        const showModal = (modal) => modal.style.display = 'block';
        const hideModal = (modal) => modal.style.display = 'none';

        // Eventos de abertura
        if (DOM.addEventBtn && DOM.eventModal) {
            DOM.addEventBtn.addEventListener('click', () => showModal(DOM.eventModal));
        }

        if (DOM.addTaskBtn && DOM.taskModal) {
            DOM.addTaskBtn.addEventListener('click', () => showModal(DOM.taskModal));
        }

        // Eventos de fechamento
        DOM.closeModals.forEach(btn => {
            btn.addEventListener('click', () => {
                if (DOM.eventModal) hideModal(DOM.eventModal);
                if (DOM.taskModal) hideModal(DOM.taskModal);
            });
        });

        // Fechar ao clicar fora
        window.addEventListener('click', (event) => {
            if (DOM.eventModal && event.target === DOM.eventModal) hideModal(DOM.eventModal);
            if (DOM.taskModal && event.target === DOM.taskModal) hideModal(DOM.taskModal);
        });

        // Formulários
        if (DOM.eventForm) {
            DOM.eventForm.addEventListener('submit', function(e) {
                e.preventDefault();
                // Lógica para salvar evento
                alert('Evento salvo com sucesso!');
                hideModal(DOM.eventModal);
                this.reset();
            });
        }

        if (DOM.taskForm) {
            DOM.taskForm.addEventListener('submit', function(e) {
                e.preventDefault();
                // Lógica para salvar tarefa
                alert('Tarefa salva com sucesso!');
                hideModal(DOM.taskModal);
                this.reset();
            });
        }
    };

    // ========== FILTROS ==========
    const initFilters = () => {
        if (DOM.statsPeriod) {
            DOM.statsPeriod.addEventListener('change', function() {
                const period = this.value;
                console.log('Período selecionado:', period);
                // Lógica para buscar estatísticas
            });
        }

        if (DOM.reportType) {
            DOM.reportType.addEventListener('change', function() {
                const type = this.value;
                console.log('Tipo de relatório selecionado:', type);
                // Lógica para buscar relatórios
            });
        }
    };

    // ========== INICIALIZAÇÃO ==========
    const init = () => {
        initCharts();
        initCalendar();
        handleTables();
        initThemeToggle();
        initModals();
        initFilters();
    };

    init();
});