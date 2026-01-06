<?php
session_start();
include '../db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['usuario_id'])) {
    echo json_encode(['success' => false, 'message' => 'Usuário não autenticado']);
    exit();
}

$produto_id = intval($_POST['produto_id']);
$quantidade = floatval(str_replace(',', '.', $_POST['quantidade']));
$sessao_id = $_POST['sessao_id'];

// Verificar produto
$query = "SELECT * FROM produtos WHERE id = ? AND ativo = TRUE";
$stmt = $mysqli->prepare($query);
$stmt->bind_param("i", $produto_id);
$stmt->execute();
$result = $stmt->get_result();
$produto = $result->fetch_assoc();

if (!$produto) {
    echo json_encode(['success' => false, 'message' => 'Produto não encontrado']);
    exit();
}

if ($quantidade > $produto['quantidade_estoque']) {
    echo json_encode(['success' => false, 'message' => 'Quantidade indisponível']);
    exit();
}

// Verificar se já está no carrinho
$query = "SELECT * FROM vendas_temp WHERE usuario_id = ? AND produto_id = ? AND sessao_id = ?";
$stmt = $mysqli->prepare($query);
$stmt->bind_param("iis", $_SESSION['usuario_id'], $produto_id, $sessao_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    // Atualizar quantidade
    $query = "UPDATE vendas_temp SET quantidade = quantidade + ?, 
              subtotal = (quantidade + ?) * preco_unitario 
              WHERE usuario_id = ? AND produto_id = ? AND sessao_id = ?";
    $stmt = $mysqli->prepare($query);
    $stmt->bind_param("ddiis", $quantidade, $quantidade, $_SESSION['usuario_id'], $produto_id, $sessao_id);
} else {
    // Inserir novo
    $query = "INSERT INTO vendas_temp (usuario_id, sessao_id, produto_id, quantidade, preco_unitario, subtotal) 
              VALUES (?, ?, ?, ?, ?, ?)";
    $stmt = $mysqli->prepare($query);
    $subtotal = $quantidade * $produto['preco_venda'];
    $stmt->bind_param("isiddd", $_SESSION['usuario_id'], $sessao_id, $produto_id, $quantidade, $produto['preco_venda'], $subtotal);
}

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'Produto adicionado ao carrinho']);
} else {
    echo json_encode(['success' => false, 'message' => 'Erro ao adicionar produto']);
}