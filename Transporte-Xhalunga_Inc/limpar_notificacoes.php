<?php
session_start();
if (!isset($_SESSION['usuario_id']) || $_SESSION['tipo_usuario'] !== 'proprietario') {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Não autorizado']);
    exit();
}

// Conexão com o banco de dados
include 'database.php';

$proprietario_id = $_SESSION['usuario_id'];

// Excluir todas as notificações do usuário
$query = "DELETE FROM notificacoes WHERE usuario_id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $proprietario_id);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'Notificações limpas com sucesso']);
} else {
    echo json_encode(['success' => false, 'message' => 'Erro ao limpar notificações']);
}

$conn->close();
?>