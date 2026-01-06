<?php
session_start();
require '../db.php';
require '../auth.php';

header('Content-Type: application/json');

if (!isset($_SESSION['usuario_id'])) {
    echo json_encode(['error' => 'Não autorizado']);
    exit();
}

$data = json_decode(file_get_contents('php://input'), true);

if (!$data || !isset($data['sender_id'])) {
    echo json_encode(['error' => 'Dados inválidos']);
    exit();
}

$senderId = filter_var($data['sender_id'], FILTER_VALIDATE_INT);

if (!$senderId) {
    echo json_encode(['error' => 'ID de remetente inválido']);
    exit();
}

$mysqli->query("
    UPDATE mensagens 
    SET lida = 1 
    WHERE remetente_id = $senderId AND destinatario_id = {$_SESSION['usuario_id']} AND lida = 0
");

echo json_encode(['success' => true]);