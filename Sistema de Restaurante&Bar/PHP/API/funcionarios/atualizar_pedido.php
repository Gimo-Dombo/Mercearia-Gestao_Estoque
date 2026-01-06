<?php
include '../../Conexao-e-Acesso-Seguranca/conexao.php';
session_start();

header('Content-Type: application/json');

if (!isset($_SESSION['usuario_id'])) {
    echo json_encode(['success' => false, 'message' => 'Acesso negado']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);

if (empty($data['item_id']) || empty($data['novo_status'])) {
    echo json_encode(['success' => false, 'message' => 'Dados incompletos']);
    exit;
}

$item_id = (int)$data['item_id'];
$novo_status = $mysqli->real_escape_string($data['novo_status']);
$usuario_id = (int)$_SESSION['usuario_id'];

// Verificar permissões com base no status
if ($novo_status === 'preparando' && !in_array($_SESSION['cargo'], ['cozinha', 'chefe_cozinha'])) {
    echo json_encode(['success' => false, 'message' => 'Sem permissão para esta ação']);
    exit;
}

if ($novo_status === 'pronto' && !in_array($_SESSION['cargo'], ['cozinha', 'chefe_cozinha'])) {
    echo json_encode(['success' => false, 'message' => 'Sem permissão para esta ação']);
    exit;
}

if ($novo_status === 'entregue' && !in_array($_SESSION['cargo'], ['garcom', 'atendimento'])) {
    echo json_encode(['success' => false, 'message' => 'Sem permissão para esta ação']);
    exit;
}

// Atualizar status do pedido
try {
    $query = "UPDATE itens_comanda SET status = ?";
    
    if ($novo_status === 'pronto') {
        $query .= ", hora_pronto = NOW()";
    } elseif ($novo_status === 'entregue') {
        $query .= ", hora_entrega = NOW()";
    }
    
    $query .= " WHERE id = ?";
    
    $stmt = $mysqli->prepare($query);
    $stmt->bind_param('si', $novo_status, $item_id);
    $stmt->execute();
    
    // Registrar ação no log
    $descricao = "Pedido #$item_id atualizado para status: $novo_status";
    $stmt = $mysqli->prepare("INSERT INTO logs (usuario_id, descricao) VALUES (?, ?)");
    $stmt->bind_param('is', $usuario_id, $descricao);
    $stmt->execute();
    
    echo json_encode(['success' => true, 'message' => 'Status atualizado com sucesso']);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Erro ao atualizar pedido: ' . $e->getMessage()]);
}
?>