<?php
session_start();
include '../db.php';

header('Content-Type: application/json');

$termo = $_GET['termo'] ?? '';
$limit = 20;

$query = "SELECT p.*, c.nome as categoria_nome 
          FROM produtos p 
          JOIN categorias c ON p.categoria_id = c.id 
          WHERE p.ativo = TRUE 
          AND (p.nome LIKE ? OR p.codigo_barras LIKE ? OR p.id LIKE ?)
          ORDER BY p.nome 
          LIMIT ?";

$stmt = $mysqli->prepare($query);
$searchTerm = "%$termo%";
$stmt->bind_param("sssi", $searchTerm, $searchTerm, $searchTerm, $limit);
$stmt->execute();
$result = $stmt->get_result();

$produtos = [];
while ($row = $result->fetch_assoc()) {
    $produtos[] = $row;
}

echo json_encode([
    'success' => true,
    'produtos' => $produtos
]);