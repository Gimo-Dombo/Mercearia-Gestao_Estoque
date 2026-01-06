<?php
include '../../Conexao-e-Acesso-Seguranca/conexao.php';
session_start();

header('Content-Type: application/json');

if (!isset($_SESSION['usuario_id'])) {
    echo json_encode(['success' => false, 'message' => 'Não autenticado']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);

// Validar dados
if (empty($data['mesa_id'])) {
    echo json_encode(['success' => false, 'message' => 'Dados inválidos']);
    exit;
}

// Iniciar transação
$mysqli->begin_transaction();

try {
    // Verificar se mesa está disponível
    $stmt = $mysqli->prepare("SELECT status FROM mesas WHERE id = ? FOR UPDATE");
    $stmt->bind_param('i', $data['mesa_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    $mesa = $result->fetch_assoc();
    
    if ($mesa['status'] !== 'livre') {
        throw new Exception("Mesa não está disponível");
    }
    
    // Atualizar status da mesa
    $stmt = $mysqli->prepare("UPDATE mesas SET status = 'ocupada' WHERE id = ?");
    $stmt->bind_param('i', $data['mesa_id']);
    $stmt->execute();
    
    // Criar nova comanda
    $stmt = $mysqli->prepare("INSERT INTO comandas (mesa_id, funcionario_id) VALUES (?, ?)");
    $stmt->bind_param('ii', $data['mesa_id'], $_SESSION['usuario_id']);
    $stmt->execute();
    
    $mysqli->commit();
    echo json_encode(['success' => true, 'comanda_id' => $stmt->insert_id]);
} catch (Exception $e) {
    $mysqli->rollback();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>