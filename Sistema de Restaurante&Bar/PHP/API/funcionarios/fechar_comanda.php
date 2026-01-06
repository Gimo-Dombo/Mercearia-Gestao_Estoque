<?php
include '../../Conexao-e-Acesso-Seguranca/conexao.php';

session_start();

header('Content-Type: application/json');

if (!isset($_SESSION['usuario_id']) || !in_array($_SESSION['cargo'], ['caixa', 'gerente', 'administrador'])) {
    echo json_encode(['success' => false, 'message' => 'Acesso negado']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);

if (empty($data['comanda_id']) || empty($data['forma_pagamento']) || empty($data['valor'])) {
    echo json_encode(['success' => false, 'message' => 'Dados incompletos']);
    exit;
}

$comanda_id = (int)$data['comanda_id'];
$forma_pagamento = $mysqli->real_escape_string($data['forma_pagamento']);
$valor = (float)$data['valor'];
$troco = isset($data['troco']) ? (float)$data['troco'] : 0;
$funcionario_id = (int)$_SESSION['usuario_id'];

// Iniciar transação
$mysqli->begin_transaction();

try {
    // Registrar pagamento
    $stmt = $mysqli->prepare("INSERT INTO pagamentos (comanda_id, forma_pagamento, valor, troco) VALUES (?, ?, ?, ?)");
    $stmt->bind_param('isdd', $comanda_id, $forma_pagamento, $valor, $troco);
    $stmt->execute();
    
    // Atualizar status da comanda
    $stmt = $mysqli->prepare("UPDATE comandas SET status = 'fechada', data_fechamento = NOW() WHERE id = ?");
    $stmt->bind_param('i', $comanda_id);
    $stmt->execute();
    
    // Liberar mesa
    $stmt = $mysqli->prepare("UPDATE mesas m JOIN comandas c ON m.id = c.mesa_id SET m.status = 'livre' WHERE c.id = ?");
    $stmt->bind_param('i', $comanda_id);
    $stmt->execute();
    
    // Registrar no fluxo de caixa
    $descricao = "Pagamento comanda #$comanda_id";
    $stmt = $mysqli->prepare("INSERT INTO fluxo_caixa (tipo, valor, descricao, responsavel_id) VALUES ('entrada', ?, ?, ?)");
    $stmt->bind_param('dsi', $valor, $descricao, $funcionario_id);
    $stmt->execute();
    
    $mysqli->commit();
    echo json_encode(['success' => true, 'message' => 'Comanda fechada com sucesso']);
} catch (Exception $e) {
    $mysqli->rollback();
    echo json_encode(['success' => false, 'message' => 'Erro ao fechar comanda: ' . $e->getMessage()]);
}
?>