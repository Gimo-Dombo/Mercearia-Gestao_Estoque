document.addEventListener('DOMContentLoaded', function() {
    // Gráfico de Vendas por Período
    const ctxVendas = document.getElementById('graficoVendas').getContext('2d');
    const graficoVendas = new Chart(ctxVendas, {
        type: 'bar',
        data: {
            labels: vendasLabels,
            datasets: [{
                label: 'Vendas por Dia',
                data: vendasData,
                backgroundColor: 'rgba(67, 97, 238, 0.7)',
                borderColor: 'rgba(67, 97, 238, 1)',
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
    
    // Gráfico de Formas de Pagamento
    // Assegure-se de que as variáveis pagamentosLabels e pagamentosData são definidas em PHP antes deste script, por exemplo:
    // <script>
    // var pagamentosLabels = <?= json_encode($pagamentosLabels) ?>;
    // var pagamentosData = <?= json_encode($pagamentosData) ?>;
    // </script>
    const ctxPagamentos = document.getElementById('graficoPagamentos').getContext('2d');
    new Chart(ctxPagamentos, {
        type: 'pie',
        data: {
            labels: pagamentosLabels,
            datasets: [{
                data: pagamentosData,
                backgroundColor: [
                    'rgba(67, 97, 238, 0.7)',
                    'rgba(255, 99, 132, 0.7)',
                    'rgba(54, 162, 235, 0.7)',
                    'rgba(255, 206, 86, 0.7)',
                    'rgba(75, 192, 192, 0.7)'
                ],
                borderColor: [
                    'rgba(67, 97, 238, 1)',
                    'rgba(255, 99, 132, 1)',
                    'rgba(54, 162, 235, 1)',
                    'rgba(255, 206, 86, 1)',
                    'rgba(75, 192, 192, 1)'
                ],
                borderWidth: 1
            }]
        },
        options: {
            responsive: true
        }
    });
    
    // Botão Exportar PDF
    document.getElementById('btn-exportar-pdf').addEventListener('click', function() {
        window.location.href = 'php/exportar_relatorio.php?tipo=pdf&inicio=<?= $data_inicio ?>&fim=<?= $data_fim ?>';
    });
    
    // Botão Exportar Excel
    document.getElementById('btn-exportar-excel').addEventListener('click', function() {
        window.location.href = 'php/exportar_relatorio.php?tipo=excel&inicio=<?= $data_inicio ?>&fim=<?= $data_fim ?>';
    });
});
