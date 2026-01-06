<?php
session_start();
include '../db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['usuario_id'])) {
    echo json_encode(['success' => false, 'total_itens' => 0]);
    exit();
}

$sessao_id = $_GET['sessao_id'] ?? '';

$query = "SELECT SUM(quantidade) as total_itens FROM vendas_temp 
          WHERE usuario_id = ? AND sessao_id = ?";
$stmt = $mysqli->prepare($query);
$stmt->bind_param("is", $_SESSION['usuario_id'], $sessao_id);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();

echo json_encode([
    'success' => true,
    'total_itens' => $row['total_itens'] ?? 0
]);