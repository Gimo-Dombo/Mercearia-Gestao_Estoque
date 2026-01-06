<?php
session_start();
include '../db.php';

if (!isset($_SESSION['usuario_id'])) {
    header('HTTP/1.1 401 Unauthorized');
    echo json_encode(['success' => false, 'error' => 'Não autorizado']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('HTTP/1.1 405 Method Not Allowed');
    echo json_encode(['success' => false, 'error' => 'Método não permitido']);
    exit();
}

// Contar notificações não lidas antes de atualizar
$query = "SELECT COUNT(*) as count FROM notificacoes WHERE usuario_id = ? AND lida = FALSE";
$stmt = $mysqli->prepare($query);
$stmt->bind_param("i", $_SESSION['usuario_id']);
$stmt->execute();
$result = $stmt->get_result()->fetch_assoc();
$count = $result['count'];
$stmt->close();

// Marcar todas como lidas
$query = "UPDATE notificacoes SET lida = TRUE WHERE usuario_id = ?";
$stmt = $mysqli->prepare($query);
$stmt->bind_param("i", $_SESSION['usuario_id']);
$success = $stmt->execute();

echo json_encode([
    'success' => $success,
    'count' => $count,
    'error' => $success ? null : 'Erro ao marcar notificações como lidas'
]);

$stmt->close();
?>