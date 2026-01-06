<?php
require_once '../../db.php';
session_start();

header('Content-Type: application/json');

if (!isset($_SESSION['usuario_id']) || !isset($_POST['participant_id'])) {
    echo json_encode(['error' => 'Dados inválidos']);
    exit;
}

$userId = $_SESSION['usuario_id'];
$participantId = $_POST['participant_id'];

// Verificar se já existe uma conversa entre esses usuários
$stmt = $mysqli->prepare("SELECT id FROM conversas WHERE (usuario1_id = ? AND usuario2_id = ?) OR (usuario1_id = ? AND usuario2_id = ?)");
$stmt->bind_param("iiii", $userId, $participantId, $participantId, $userId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $conversation = $result->fetch_assoc();
    echo json_encode($conversation);
    exit;
}

// Criar nova conversa
$stmt = $mysqli->prepare("INSERT INTO conversas (usuario1_id, usuario2_id) VALUES (?, ?)");
$stmt->bind_param("ii", $userId, $participantId);
$stmt->execute();

$conversationId = $mysqli->insert_id;

echo json_encode(['id' => $conversationId]);
?>