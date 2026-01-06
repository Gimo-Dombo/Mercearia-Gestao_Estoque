<?php
require_once '../db.php';
require_once 'UserActivityMonitor.php';

$userId = intval($_GET['user_id'] ?? 0);
if ($userId <= 0) {
    die("ID de usuário inválido");
}

$monitor = new UserActivityMonitor($mysqli);
$userActivities = $monitor->getUserActivities($userId, 100);
$userInfo = $monitor->getUserInfo($userId);

function e($data) {
    return htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <title>Atividades do Usuário</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 0; padding: 20px; }
        .user-info { background-color: #f8f9fa; padding: 20px; border-radius: 5px; margin-bottom: 20px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 12px 15px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background-color: #343a40; color: white; }
        tr:hover { background-color: #f1f1f1; }
        .back-btn { padding: 10px 15px; background-color: #6c757d; color: white; border: none; border-radius: 4px; cursor: pointer; }
    </style>
</head>
<body>
    <button class="back-btn" onclick="window.history.back()">Voltar</button>
    
    <?php if ($userInfo): ?>
    <div class="user-info">
        <h2>Informações do Usuário</h2>
        <p><strong>Nome:</strong> <?= e($userInfo['nome']) ?></p>
        <p><strong>Email:</strong> <?= e($userInfo['email']) ?></p>
        <p><strong>Nível de Acesso:</strong> <?= e($userInfo['nivel_acesso']) ?></p>
        <p><strong>Último Login:</strong> <?= e($userInfo['ultimo_login']) ?></p>
    </div>
    <?php endif; ?>
    
    <h2>Últimas 100 Atividades</h2>
    <table>
        <thead>
            <tr>
                <th>Data/Hora</th>
                <th>Ação</th>
                <th>Tipo</th>
                <th>IP</th>
                <th>Detalhes</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($userActivities as $activity): ?>
            <tr>
                <td><?= e($activity['data_hora']) ?></td>
                <td><?= e($activity['acao']) ?></td>
                <td><?= e($activity['tipo']) ?></td>
                <td><?= e($activity['ip']) ?></td>
                <td><?= e($activity['detalhes']) ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</body>
</html>