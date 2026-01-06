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
$motivo = $data['motivo'] ?? '';

if (!$venda_id) {
    echo json_encode(['success' => false, 'message' => 'ID da venda não informado']);
    exit();
}

if (empty($motivo)) {
    echo json_encode(['success' => false, 'message' => 'Motivo do cancelamento é obrigatório']);
    exit();
}

try {
    $mysqli->begin_transaction();

    // Buscar itens da venda para restauração de estoque
    $query = "SELECT produto_id, quantidade FROM venda_detalhes WHERE venda_id = ?";
    $stmt = $mysqli->prepare($query);
    $stmt->bind_param("i", $venda_id);
    $stmt->execute();
    $itens = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    // Restaurar estoque
    foreach ($itens as $item) {
        $query = "UPDATE produtos SET estoque_atual = estoque_atual + ? WHERE id = ?";
        $stmt = $mysqli->prepare($query);
        $stmt->bind_param("di", $item['quantidade'], $item['produto_id']);
        $stmt->execute();
    }

    // Atualizar status da venda
    $query = "UPDATE vendas SET status = 'cancelada', observacoes = CONCAT(IFNULL(observacoes, ''), '\n\nCANCELADA: ', ?), updated_at = NOW() WHERE id = ?";
    $stmt = $mysqli->prepare($query);
    $stmt->bind_param("si", $motivo, $venda_id);
    
    if (!$stmt->execute()) {
        throw new Exception("Erro ao cancelar venda: " . $stmt->error);
    }

    $mysqli->commit();
    echo json_encode(['success' => true, 'message' => 'Venda cancelada com sucesso']);

} catch (Exception $e) {
    $mysqli->rollback();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>