<?php
require_once '../db.php';
require_once 'UserActivityMonitor.php';

$monitor = new UserActivityMonitor($mysqli);
$settings = $monitor->getSystemSettings();
$stats = $monitor->getActivityStats('week');
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <title>Dashboard - <?= htmlspecialchars($settings['nome_mercearia']) ?></title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/moment"></script>
    <script src="https://cdn.jsdelivr.net/npm/chartjs-adapter-moment"></script>
    <style>
        .chart-container { width: 100%; max-width: 800px; margin: 20px auto; }
        .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px; }
    </style>
</head>
<body>
    <div class="grid">
        <div class="chart-container">
            <canvas id="activitiesChart"></canvas>
        </div>
        <div class="chart-container">
            <canvas id="usersChart"></canvas>
        </div>
    </div>

    <script>
        // Gráfico de atividades
        const activitiesCtx = document.getElementById('activitiesChart').getContext('2d');
        new Chart(activitiesCtx, {
            type: 'line',
            data: {
                datasets: [{
                    label: 'Atividades por Hora',
                    data: <?= json_encode($monitor->getActivitiesByHour()) ?>,
                    borderColor: 'rgb(75, 192, 192)',
                    tension: 0.1
                }]
            },
            options: {
                scales: {
                    x: {
                        type: 'time',
                        time: { unit: 'hour' }
                    }
                }
            }
        });

        // Gráfico de usuários
        const usersCtx = document.getElementById('usersChart').getContext('2d');
        new Chart(usersCtx, {
            type: 'bar',
            data: {
                labels: <?= json_encode(array_column($monitor->getUserActivityCounts(), 'nome')) ?>,
                datasets: [{
                    label: 'Atividades por Usuário',
                    data: <?= json_encode(array_column($monitor->getUserActivityCounts(), 'count')) ?>,
                    backgroundColor: 'rgba(54, 162, 235, 0.5)'
                }]
            }
        });
    </script>
</body>
</html>