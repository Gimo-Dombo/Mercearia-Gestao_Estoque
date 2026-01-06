<?php
require_once '../../db.php';
session_start();

header('Content-Type: application/json');

if (!isset($_SESSION['usuario_id'])) {
    echo json_encode(['success' => false]);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['theme'])) {
    echo json_encode(['success' => false]);
    exit;
}

$userId = $_SESSION['usuario_id'];
$theme = $data['theme'];

$stmt = $mysqli->prepare("UPDATE usuarios SET tema = ? WHERE id = ?");
$stmt->bind_param("si", $theme, $userId);
$stmt->execute();

echo json_encode(['success' => true]);
?>