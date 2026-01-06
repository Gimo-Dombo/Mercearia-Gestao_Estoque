<?php
// check_user.php
require 'db.php';
require 'security.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit();
}

$data = json_decode(file_get_contents('php://input'), true);
$identifier = sanitizeInput($data['identifier'] ?? '');

if (empty($identifier)) {
    echo json_encode(['exists' => false]);
    exit();
}

// Verificar se é email ou username
$stmt = $mysqli->prepare("SELECT id FROM usuarios WHERE (email = ? OR nome_usuario = ?) AND ativo = 1");
$stmt->bind_param("ss", $identifier, $identifier);
$stmt->execute();
$stmt->store_result();
$exists = $stmt->num_rows > 0;
$stmt->close();

echo json_encode(['exists' => $exists]);
?>