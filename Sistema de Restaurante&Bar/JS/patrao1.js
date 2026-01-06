document.addEventListener('DOMContentLoaded', function() {
    // Toggle do menu mobile
    const menuToggle = document.querySelector('.menu-toggle');
    const sidebar = document.querySelector('.sidebar');
    
    if (menuToggle && sidebar) {
        menuToggle.addEventListener('click', function() {
            sidebar.classList.toggle('active');
        });
    }
    
    // Sistema de tabs
    const tabBtns = document.querySelectorAll('.tab-btn');
    tabBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            const tabId = this.getAttribute('data-tab');
            
            // Remove active de todos
            tabBtns.forEach(b => b.classList.remove('active'));
            document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
            
            // Adiciona active no selecionado
            this.classList.add('active');
            document.getElementById(tabId).classList.add('active');
        });
    });
    
    // Gráficos
    if (typeof Chart !== 'undefined') {
        // Faturamento Mensal
        const ctxFaturamento = document.getElementById('faturamentoChart');
        new Chart(ctxFaturamento, {
            type: 'bar',
            data: {
                labels: ['Jan', 'Fev', 'Mar', 'Abr', 'Mai', 'Jun'],
                datasets: [{
                    label: 'Faturamento (MZN)',
                    data: [120000, 150000, 140000, 160000, 180000, 200000],
                    backgroundColor: 'rgba(52, 152, 219, 0.7)',
                    borderColor: 'rgba(52, 152, 219, 1)',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });
        
        // Tipos de Pagamento
        const ctxPagamentos = document.getElementById('pagamentosChart');
        new Chart(ctxPagamentos, {
            type: 'doughnut',
            data: {
                labels: ['Dinheiro', 'Cartão', 'MB Way', 'Transferência'],
                datasets: [{
                    data: [30, 45, 15, 10],
                    backgroundColor: [
                        'rgba(46, 204, 113, 0.7)',
                        'rgba(52, 152, 219, 0.7)',
                        'rgba(155, 89, 182, 0.7)',
                        'rgba(241, 196, 15, 0.7)'
                    ],
                    borderWidth: 1
                }]
            }
        });
    }
    
    // Controle de Mesas
    document.querySelectorAll('.btn-free-table').forEach(btn => {
        btn.addEventListener('click', function() {
            const tableId = this.getAttribute('data-table');
            liberarMesa(tableId);
        });
    });
    
    document.querySelectorAll('.btn-occupy-table').forEach(btn => {
        btn.addEventListener('click', function() {
            const tableId = this.getAttribute('data-table');
            ocuparMesa(tableId);
        });
    });
    
    function liberarMesa(tableId) {
        fetch(`./PHP/API/api/mesa.php?action=liberar&id=${tableId}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                }
            });
    }
    
    function ocuparMesa(tableId) {
        fetch(`./PHP/API/api/mesa.php?action=ocupar&id=${tableId}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                }
            });
    }
    
    // Tema escuro
    const themeToggle = document.getElementById('themeToggle');
    if (themeToggle) {
        themeToggle.addEventListener('change', function() {
            document.body.classList.toggle('dark-mode', this.checked);
            localStorage.setItem('darkMode', this.checked);
        });
        
        // Carregar preferência
        if (localStorage.getItem('darkMode') === 'true') {
            document.body.classList.add('dark-mode');
            themeToggle.checked = true;
        }
    }
});

