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

// Obter informações da conversa e do participante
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
           END as participant_foto_perfil
    FROM conversas c
    LEFT JOIN usuarios u1 ON c.usuario1_id = u1.id
    LEFT JOIN usuarios u2 ON c.usuario2_id = u2.id
    WHERE c.id = ? AND (c.usuario1_id = ? OR c.usuario2_id = ?)
");
$stmt->bind_param("iiiiiii", $userId, $userId, $userId, $userId, $conversationId, $userId, $userId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode(['error' => 'Conversa não encontrada']);
    exit;
}

$conversation = $result->fetch_assoc();

// Formatar os dados para o frontend
$response = [
    'id' => $conversation['id'],
    'created_at' => $conversation['created_at'],
    'participant' => [
        'id' => $conversation['participant_id'],
        'nome' => $conversation['participant_nome'],
        'email' => $conversation['participant_email'],
        'foto_perfil' => $conversation['participant_foto_perfil']
    ]
];

echo json_encode($response);
?>