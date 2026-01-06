<?php
require_once '../db.php';
require_once 'UserActivityMonitor.php';

// Inicializa o monitor
$monitor = new UserActivityMonitor($mysqli);

// Obtém dados para o painel
$activeUsers = $monitor->getActiveUsers();
$recentActivities = $monitor->getRecentActivities(20);
$stats = $monitor->getActivityStats('day');
$suspicious = $monitor->checkSuspiciousActivities();
$settings = $monitor->getSystemSettings();

// Função para escapar dados de saída
function e($data) {
    return htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <title>Painel de Controle - <?= e($settings['nome_mercearia']) ?></title>
    <style>
        body { font-family: Arial, sans-serif; margin: 0; padding: 20px; background-color: #f5f5f5; }
        .header { background-color: #2c3e50; color: white; padding: 20px; margin-bottom: 20px; border-radius: 5px; }
        .user-card { border: 1px solid #ddd; padding: 15px; margin: 10px; border-radius: 5px; background-color: white; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .active { border-left: 5px solid #2ecc71; }
        .inactive { border-left: 5px solid #e74c3c; }
        .suspicious { border-left: 5px solid #f39c12; }
        table { width: 100%; border-collapse: collapse; background-color: white; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        th, td { padding: 12px 15px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background-color: #3498db; color: white; }
        tr:hover { background-color: #f1f1f1; }
        .stats-card { background-color: white; padding: 15px; margin-bottom: 20px; border-radius: 5px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 15px; }
        .stat-item { background-color: #ecf0f1; padding: 10px; border-radius: 5px; text-align: center; }
        .stat-value { font-size: 24px; font-weight: bold; color: #2c3e50; }
        .btn { padding: 8px 15px; border: none; border-radius: 4px; cursor: pointer; font-weight: bold; }
        .btn-danger { background-color: #e74c3c; color: white; }
        .btn-info { background-color: #3498db; color: white; }
        .btn-success { background-color: #2ecc71; color: white; }
    </style>
</head>
<body>
    <div class="header">
        <h1><?= e($settings['nome_mercearia']) ?> - Painel de Controle</h1>
        <p>Monitoramento de usuários e atividades</p>
    </div>
    
    <div class="stats-grid">
        <div class="stat-item">
            <div class="stat-value"><?= count($activeUsers) ?></div>
            <div>Usuários Ativos</div>
        </div>
        <div class="stat-item">
            <div class="stat-value"><?= $stats['total_activities'] ?></div>
            <div>Atividades Hoje</div>
        </div>
        <div class="stat-item">
            <div class="stat-value"><?= $stats['logins'] ?></div>
            <div>Logins Hoje</div>
        </div>
        <div class="stat-item">
            <div class="stat-value"><?= count($suspicious) ?></div>
            <div>Atividades Suspeitas</div>
        </div>
    </div>
    
    <section id="active-users" class="stats-card">
        <h2>Usuários Ativos</h2>
        <div id="users-container">
            <?php foreach ($activeUsers as $user): ?>
            <div class="user-card active">
                <h3><?= e($user['nome']) ?> (<?= e($user['nivel_acesso']) ?>)</h3>
                <p><strong>Email:</strong> <?= e($user['email']) ?></p>
                <p><strong>IP:</strong> <?= e($user['ip']) ?></p>
                <p><strong>Sessão ativa desde:</strong> <?= e($user['criado_em']) ?></p>
                <p><strong>Expira em:</strong> <?= e($user['expira_em']) ?></p>
                <button class="btn btn-danger" onclick="forceLogout(<?= $user['id'] ?>)">Forçar Logout</button>
                <button class="btn btn-info" onclick="viewActivities(<?= $user['id'] ?>)">Ver Atividades</button>
            </div>
            <?php endforeach; ?>
        </div>
    </section>
    
    <section id="recent-activities" class="stats-card">
        <h2>Atividades Recentes</h2>
        <table>
            <thead>
                <tr>
                    <th>Data/Hora</th>
                    <th>Usuário</th>
                    <th>Ação</th>
                    <th>Tipo</th>
                    <th>IP</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($recentActivities as $activity): ?>
                <tr class="<?= !empty($activity['suspicion']) ? 'suspicious' : '' ?>">
                    <td><?= e($activity['data_hora']) ?></td>
                    <td><?= e($activity['usuario_nome']) ?></td>
                    <td><?= e($activity['acao']) ?></td>
                    <td><?= e($activity['tipo']) ?></td>
                    <td><?= e($activity['ip']) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </section>
    
    <?php if (!empty($suspicious)): ?>
    <section id="suspicious-activities" class="stats-card">
        <h2 style="color: #f39c12;">Atividades Suspeitas</h2>
        <table>
            <thead>
                <tr>
                    <th>Data/Hora</th>
                    <th>Usuário</th>
                    <th>Ação</th>
                    <th>Tipo</th>
                    <th>Detecção</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($suspicious as $activity): ?>
                <tr class="suspicious">
                    <td><?= e($activity['data_hora']) ?></td>
                    <td><?= e($activity['usuario_nome']) ?></td>
                    <td><?= e($activity['acao']) ?></td>
                    <td><?= e($activity['tipo']) ?></td>
                    <td><?= e($activity['suspicion']) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </section>
    <?php endif; ?>
    
    <script>
        function forceLogout(userId) {
            if (confirm('Tem certeza que deseja forçar o logout deste usuário?')) {
                fetch('api.php?action=force_logout&user_id=' + userId)
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            alert('Logout forçado com sucesso!');
                            location.reload();
                        } else {
                            alert('Erro: ' + data.message);
                        }
                    })
                    .catch(error => {
                        alert('Erro na comunicação com o servidor: ' + error);
                    });
            }
        }
        
        function viewActivities(userId) {
            window.open('user_activities.php?user_id=' + userId, '_blank');
        }
        
        // Atualizar o painel a cada 30 segundos
        setTimeout(() => {
            location.reload();
        }, 30000);
    </script>
</body>
</html>