<?php
header('Content-Type: application/json');
require_once '../db.php';
require_once 'UserActivityMonitor.php';

// Inicializa o monitor
$monitor = new UserActivityMonitor($mysqli);

$action = $_GET['action'] ?? '';
$userId = intval($_GET['user_id'] ?? 0);

$response = ['success' => false, 'message' => 'Ação inválida'];

switch ($action) {
    case 'force_logout':
        if ($monitor->logoutUser($userId)) {
            $response = ['success' => true, 'message' => 'Logout forçado com sucesso'];
        } else {
            $response = ['success' => false, 'message' => 'Erro ao forçar logout'];
        }
        break;
        
    case 'get_user_activities':
        $activities = $monitor->getUserActivities($userId);
        $response = ['success' => true, 'data' => $activities];
        break;
        
    case 'get_active_users':
        $users = $monitor->getActiveUsers();
        $response = ['success' => true, 'data' => $users];
        break;
        
    case 'check_suspicious':
        $suspicious = $monitor->checkSuspiciousActivities();
        $response = ['success' => true, 'data' => $suspicious];
        break;
        
    case 'get_stats':
        $period = $_GET['period'] ?? 'day';
        $stats = $monitor->getActivityStats($period);
        $response = ['success' => true, 'data' => $stats];
        break;
        
    default:
        $response = ['success' => false, 'message' => 'Ação não reconhecida'];
}

echo json_encode($response);
?>