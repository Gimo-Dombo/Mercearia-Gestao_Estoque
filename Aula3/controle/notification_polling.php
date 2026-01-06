<?php
require_once '../db.php';
require_once 'UserActivityMonitor.php';

header('Content-Type: application/json');

$monitor = new UserActivityMonitor($mysqli);
$lastId = $_GET['last_id'] ?? 0;

// Verifica novas atividades suspeitas
$suspicious = $monitor->checkSuspiciousActivities();

// Filtra apenas as novas notificações
$newNotifications = array_filter($suspicious, function($activity) use ($lastId) {
    return $activity['id'] > $lastId;
});

if (!empty($newNotifications)) {
    $lastId = max(array_column($newNotifications, 'id'));
}

echo json_encode([
    'notifications' => $newNotifications,
    'last_id' => $lastId
]);
?>