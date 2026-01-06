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

$notificationId = $_GET['id'] ?? null;
if (!$notificationId) {
    echo json_encode(['success' => false, 'error' => 'ID da notificação não fornecido']);
    exit();
}

// Verificar se a notificação pertence ao usuário
$query = "DELETE FROM notificacoes WHERE id = ? AND usuario_id = ?";
$stmt = $mysqli->prepare($query);
$stmt->bind_param("ii", $notificationId, $_SESSION['usuario_id']);
$success = $stmt->execute();

echo json_encode([
    'success' => $success,
    'error' => $success ? null : 'Erro ao excluir notificação'
]);

$stmt->close();
?>