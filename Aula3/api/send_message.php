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

if (!$data || !isset($data['receiver_id']) || !isset($data['message'])) {
    echo json_encode(['error' => 'Dados inválidos']);
    exit();
}

$receiverId = filter_var($data['receiver_id'], FILTER_VALIDATE_INT);
$message = trim($data['message']);
$type = isset($data['type']) ? $data['type'] : 'texto';
$file = isset($data['file']) ? $data['file'] : null;
$size = isset($data['size']) ? $data['size'] : 0;

if (!$receiverId || empty($message) && empty($file)) {
    echo json_encode(['error' => 'Dados inválidos']);
    exit();
}

$stmt = $mysqli->prepare("
    INSERT INTO mensagens (remetente_id, destinatario_id, mensagem, tipo, arquivo, tamanho)
    VALUES (?, ?, ?, ?, ?, ?)
");
$stmt->bind_param(
    "iisssi",
    $_SESSION['usuario_id'],
    $receiverId,
    $message,
    $type,
    $file,
    $size
);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message_id' => $stmt->insert_id]);
} else {
    echo json_encode(['error' => 'Erro ao enviar mensagem']);
}