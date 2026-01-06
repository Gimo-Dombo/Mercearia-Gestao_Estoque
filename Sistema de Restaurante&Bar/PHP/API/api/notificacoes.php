<?php
session_start();
require __DIR__ . '/../../../conexao.php';

header('Content-Type: application/json');

if (!isset($_SESSION['usuario_id'])) {
    echo json_encode(['error' => 'Não autorizado']);
    exit;
}

$uid = (int)$_SESSION['usuario_id'];
$action = $_GET['action'] ?? '';

switch ($action) {
    case 'count':
        // Retorna o total de notificações não lidas
        $result = $mysqli->query("
            SELECT COUNT(*) as total FROM notificacoes 
            WHERE lida = 0 AND (usuario_id = $uid OR usuario_id IS NULL)
        ");
        echo json_encode($result->fetch_assoc());
        break;
        
    case 'read':
        // Marca uma notificação como lida
        $id = (int)$_GET['id'];
        $mysqli->query("UPDATE notificacoes SET lida = 1 WHERE id = $id AND (usuario_id = $uid OR usuario_id IS NULL)");
        echo json_encode(['success' => true]);
        break;
        
    default:
        echo json_encode(['error' => 'Ação inválida']);
}

$mysqli->close();