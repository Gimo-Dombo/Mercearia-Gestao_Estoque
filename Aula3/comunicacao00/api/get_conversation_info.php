<?php
require_once '../../db.php';
session_start();

header('Content-Type: application/json');

if (!isset($_SESSION['usuario_id']) || !isset($_GET['id'])) {
    echo json_encode(['error' => 'Dados inválidos']);
    exit;
}

$conversationId = $_GET['id'];
$userId = $_SESSION['usuario_id'];

// Obter informações básicas da conversa (similar ao get_conversation.php)
$stmt = $mysqli->prepare("
    SELECT c.*, 
           CASE 
               WHEN c.usuario1_id = ? THEN u2.id
               ELSE u1.id
           END as participant_id,
           CASE 
               WHEN c.usuario1_id = ? THEN u2.nome
               ELSE u1.nome
           END as participant_nome,
           CASE 
               WHEN c.usuario1_id = ? THEN u2.email
               ELSE u1.email
           END as participant_email,
           CASE 
               WHEN c.usuario1_id = ? THEN u2.foto_perfil
               ELSE u1.foto_perfil
           END as participant_foto_perfil,
           CASE 
               WHEN c.usuario1_id = ? THEN u2.created_at
               ELSE u1.created_at
           END as participant_created_at
    FROM conversas c
    LEFT JOIN usuarios u1 ON c.usuario1_id = u1.id
    LEFT JOIN usuarios u2 ON c.usuario2_id = u2.id
    WHERE c.id = ? AND (c.usuario1_id = ? OR c.usuario2_id = ?)
");
$stmt->bind_param("iiiiiiii", $userId, $userId, $userId, $userId, $userId, $conversationId, $userId, $userId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode(['error' => 'Conversa não encontrada']);
    exit;
}

$conversation = $result->fetch_assoc();

// Contar mensagens na conversa
$stmt = $mysqli->prepare("SELECT COUNT(*) as message_count FROM mensagens WHERE conversa_id = ?");
$stmt->bind_param("i", $conversationId);
$stmt->execute();
$countResult = $stmt->get_result();
$messageCount = $countResult->fetch_assoc()['message_count'];

// Formatar a resposta
$response = [
    'created_at' => $conversation['created_at'],
    'message_count' => $messageCount,
    'participant' => [
        'id' => $conversation['participant_id'],
        'nome' => $conversation['participant_nome'],
        'email' => $conversation['participant_email'],
        'foto_perfil' => $conversation['participant_foto_perfil'],
        'created_at' => $conversation['participant_created_at']
    ]
];

echo json_encode($response);
?>