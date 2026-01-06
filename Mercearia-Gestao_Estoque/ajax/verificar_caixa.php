<?php
session_start();
include '../db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['caixa_id'])) {
    echo json_encode(['aberto' => false]);
    exit();
}

$query = "SELECT saldo_atual, status FROM caixas WHERE id = ?";
$stmt = $mysqli->prepare($query);
$stmt->bind_param("i", $_SESSION['caixa_id']);
$stmt->execute();
$result = $stmt->get_result();
$caixa = $result->fetch_assoc();

echo json_encode([
    'aberto' => ($caixa['status'] ?? '') == 'aberto',
    'saldo' => $caixa['saldo_atual'] ?? 0
]);