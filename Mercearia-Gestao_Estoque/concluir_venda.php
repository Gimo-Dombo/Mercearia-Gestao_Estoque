<?php
session_start();
include 'db.php';

if (!isset($_SESSION['usuario_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Não autorizado']);
    exit();
}

$data = json_decode(file_get_contents('php://input'), true);
$venda_id = $data['venda_id'] ?? null;

if (!$venda_id) {
    echo json_encode(['success' => false, 'message' => 'ID da venda não informado']);
    exit();
}

try {
    $mysqli->begin_transaction();

    // Atualizar status da venda
    $query = "UPDATE vendas SET status = 'concluida', updated_at = NOW() WHERE id = ?";
    $stmt = $mysqli->prepare($query);
    $stmt->bind_param("i", $venda_id);
    
    if (!$stmt->execute()) {
        throw new Exception("Erro ao concluir venda: " . $stmt->error);
    }

    $mysqli->commit();
    echo json_encode(['success' => true, 'message' => 'Venda concluída com sucesso']);

} catch (Exception $e) {
    $mysqli->rollback();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>