document.addEventListener('DOMContentLoaded', function() {
    // Atualizar dados do dashboard periodicamente
    function atualizarDashboard() {
        fetch('api/atualizar_dashboard.php')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Atualizar cards de estatísticas
                    document.querySelector('.card-content:nth-child(1) p').textContent = data.total_usuarios;
                    document.querySelector('.card-content:nth-child(2) p').textContent = data.total_produtos;
                    document.querySelector('.card-content:nth-child(3) p').textContent = 
                        new Intl.NumberFormat('pt-BR', {style: 'currency', currency: 'MZN'}).format(data.total_vendas_mes);
                    document.querySelector('.card-content:nth-child(4) p').textContent = data.produtos_baixo_estoque;
                    document.querySelector('.card-content:nth-child(5) p').textContent = data.promocoes_ativas;
                    
                    // Atualizar gráfico de desempenho
                    const maxVendas = Math.max(data.total_vendas_mes, 10000);
                    const chartBar = document.querySelector('.chart-bar');
                    chartBar.style.height = `${(data.total_vendas_mes / maxVendas) * 100}%`;
                    chartBar.querySelector('span').textContent = 
                        new Intl.NumberFormat('pt-BR', {style: 'currency', currency: 'MZN'}).format(data.total_vendas_mes);
                }
            })
            .catch(error => console.error('Erro ao atualizar dashboard:', error));
    }
    
    // Atualizar a cada 2 minutos
    setInterval(atualizarDashboard, 120000);
    
    // Filtro de data para as vendas
    const dateFilter = document.getElementById('date-filter');
    if (dateFilter) {
        dateFilter.addEventListener('change', function() {
            window.location.href = `dashboard_admin.php?data=${this.value}`;
        });
    }
    
    // Tooltips para os cards
    tippy('.admin-card', {
        content: 'Clique para ver detalhes',
        placement: 'bottom',
        animation: 'fade',
        arrow: true
    });
    
    // Carregar gráficos
    if (typeof Chart !== 'undefined') {
        const ctx = document.getElementById('performance-chart');
        if (ctx) {
            new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: ['Vendas Mensais'],
                    datasets: [{
                        label: 'Valor em MZN',
                        data: [<?= $stats['total_vendas_mes'] ?? 0 ?>],
                        backgroundColor: 'rgba(26, 115, 232, 0.7)',
                        borderColor: 'rgba(26, 115, 232, 1)',
                        borderWidth: 1
                    }]
                },
                options: {
                    scales: {
                        y: {
                            beginAtZero: true
                        }
                    }
                }
            });
        }
    }
    
    // Notificação de novos logs
    function verificarNovosLogs() {
        fetch('api/verificar_novos_logs.php')
            .then(response => response.json())
            .then(data => {
                if (data.novos_logs > 0) {
                    showNotification(`Você tem ${data.novos_logs} novo(s) log(s) no sistema`, 'logs.php');
                }
            });
    }
    
    // Verificar a cada 5 minutos
    setInterval(verificarNovosLogs, 300000);
    
    // Função para mostrar notificação
    function showNotification(message, url) {
        if (!("Notification" in window)) {
            return;
        }
        
        if (Notification.permission === "granted") {
            const notification = new Notification('Sistema Mercearia', {
                body: message,
                icon: 'img/notification-icon.png'
            });
            
            notification.onclick = function() {
                window.open(url);
            };
        } else if (Notification.permission !== "denied") {
            Notification.requestPermission().then(permission => {
                if (permission === "granted") {
                    showNotification(message, url);
                }
            });
        }
    }
    
    // Event listeners para cards
    document.querySelectorAll('.admin-card').forEach(card => {
        card.addEventListener('click', function(e) {
            if (!e.target.closest('a')) {
                const link = this.querySelector('a');
                if (link) {
                    window.location.href = link.href;
                }
            }
        });
    });
});