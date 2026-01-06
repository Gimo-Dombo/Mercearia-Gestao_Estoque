document.addEventListener('DOMContentLoaded', function() {
  // Atualização em tempo real dos cards (simulação)
  setInterval(() => {
    fetch('api/dashboard_stats.php')
      .then(response => response.json())
      .then(data => {
        document.querySelector('.card:nth-child(1) p').textContent = data.total_produtos;
        document.querySelector('.card:nth-child(2) p').textContent = data.total_vendas_hoje;
        document.querySelector('.card:nth-child(3) p').textContent = 
          data.total_valor_hoje.toLocaleString('pt-BR', {style: 'currency', currency: 'MZN'});
        document.querySelector('.card:nth-child(4) p').textContent = data.produtos_baixo_estoque;
      })
      .catch(error => console.error('Erro ao atualizar dados:', error));
  }, 30000); // Atualiza a cada 30 segundos

  // Gráfico de vendas (simulação)
  const salesChart = {
    init: function() {
      console.log('Gráfico de vendas inicializado');
      // Aqui você pode integrar com Chart.js ou outra biblioteca
    }
  };
  
  salesChart.init();
  
  // Notificações
  const checkNotifications = () => {
    // Simulação de notificações
    const notificationBadge = document.querySelector('.notification-badge');
    if (notificationBadge) {
      fetch('api/check_notifications.php')
        .then(response => response.json())
        .then(data => {
          if (data.count > 0) {
            notificationBadge.textContent = data.count;
            notificationBadge.style.display = 'flex';
            
            // Piscar se for nova notificação
            if (data.new) {
              notificationBadge.classList.add('pulse');
            }
          } else {
            notificationBadge.style.display = 'none';
          }
        });
    }
  };
  
  checkNotifications();
  setInterval(checkNotifications, 60000); // Verifica a cada minuto
});