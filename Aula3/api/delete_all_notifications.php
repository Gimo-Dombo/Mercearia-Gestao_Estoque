<?php
session_start();
include '../db.php';

if (!isset($_SESSION['usuario_id'])) {
    header('HTTP/1.1 401 Unauthorized');
    echo json_encode(['success' => false, 'error' => 'Não autorizado']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
    header('HTTP/1.1 405 Method Not Allowed');
    echo json_encode(['success' => false, 'error' => 'Método não permitido']);
    exit();
}

// Contar notificações antes de excluir
$query = "SELECT COUNT(*) as count FROM notificacoes WHERE usuario_id = ?";
$stmt = $mysqli->prepare($query);
$stmt->bind_param("i", $_SESSION['usuario_id']);
$stmt->execute();
$result = $stmt->get_result()->fetch_assoc();
$count = $result['count'];
$stmt->close();

// Excluir todas as notificações
$query = "DELETE FROM notificacoes WHERE usuario_id = ?";
$stmt = $mysqli->prepare($query);
$stmt->bind_param("i", $_SESSION['usuario_id']);
$success = $stmt->execute();

echo json_encode([
    'success' => $success,
    'count' => $count,
    'error' => $success ? null : 'Erro ao excluir notificações'
]);

$stmt->close();
?>