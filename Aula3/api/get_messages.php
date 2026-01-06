<?php
session_start();
require '../db.php';
require '../auth.php';

header('Content-Type: application/json');

if (!isset($_SESSION['usuario_id'])) {
    echo json_encode(['error' => 'Não autorizado']);
    exit();
}

$userId = filter_input(INPUT_GET, 'user_id', FILTER_VALIDATE_INT);

if (!$userId) {
    echo json_encode(['error' => 'ID de usuário inválido']);
    exit();
}

$messages = $mysqli->query("
    SELECT m.*, u.nome as remetente_nome, u.foto_perfil as remetente_foto
    FROM mensagens m
    JOIN usuarios u ON m.remetente_id = u.id
    WHERE (m.remetente_id = {$_SESSION['usuario_id']} AND m.destinatario_id = $userId)
    OR (m.remetente_id = $userId AND m.destinatario_id = {$_SESSION['usuario_id']})
    ORDER BY m.data_envio ASC
")->fetch_all(MYSQLI_ASSOC);

echo json_encode($messages);