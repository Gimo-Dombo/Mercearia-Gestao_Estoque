<?php

include '../PHP/Conexao-e-Acesso-Seguranca/conexao.php';

$id = $_GET['id'];
$stmt = $mysqli->prepare("SELECT * FROM cardapio_dia WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$item = $result->fetch_assoc();

header('Content-Type: application/json');
echo json_encode($item);

?>