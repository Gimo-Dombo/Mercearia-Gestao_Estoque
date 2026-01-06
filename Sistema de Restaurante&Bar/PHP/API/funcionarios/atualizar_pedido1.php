<?php
session_start();
include '../../Conexao-e-Acesso-Seguranca/conexao.php';
//require __DIR__ . '/../../../acesso.php';

// Verificar se o usuário tem permissão para atualizar pedidos
//verificar_acesso(['funcionario-balcao', 'gerente']);

// Configurar cabeçalho para retornar JSON
header('Content-Type: application/json');

// Verificar se a requisição é POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Método não permitido']);
    exit;
}

// Validar e sanitizar os dados de entrada
$pedido_id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
$novo_estado = filter_input(INPUT_POST, 'estado', FILTER_SANITIZE_STRING);

// Lista de estados permitidos
$estados_permitidos = ['confirmado', 'preparando', 'pronto', 'entregue', 'cancelado'];

// Validar dados
if (!$pedido_id || !in_array($novo_estado, $estados_permitidos)) {
    echo json_encode(['success' => false, 'message' => 'Dados inválidos']);
    exit;
}

// Obter ID do funcionário que está realizando a ação
$funcionario_id = $_SESSION['usuario_id'];

try {
    // Iniciar transação
    $mysqli->begin_transaction();

    // 1. Verificar se o pedido existe e obter o estado atual
    $stmt = $mysqli->prepare("SELECT estado FROM pedidos WHERE id = ?");
    $stmt->bind_param('i', $pedido_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        throw new Exception('Pedido não encontrado');
    }
    
    $pedido = $result->fetch_assoc();
    $estado_atual = $pedido['estado'];
    $stmt->close();

    // 2. Validar transição de estado
    $transicoes_validas = [
        'confirmado' => ['preparando', 'cancelado'],
        'preparando' => ['pronto', 'cancelado'],
        'pronto' => ['entregue'],
        'entregue' => [],
        'cancelado' => []
    ];

    if (!in_array($novo_estado, $transicoes_validas[$estado_atual])) {
        throw new Exception('Transição de estado inválida');
    }

    // 3. Atualizar o estado do pedido
    $stmt = $mysqli->prepare("UPDATE pedidos SET estado = ?, funcionario_balcao_id = ? WHERE id = ?");
    $stmt->bind_param('sii', $novo_estado, $funcionario_id, $pedido_id);
    
    if (!$stmt->execute()) {
        throw new Exception('Erro ao atualizar pedido');
    }
    $stmt->close();

    // 4. Se for marcado como entregue, atualizar a mesa para livre
    if ($novo_estado === 'entregue') {
        $stmt = $mysqli->prepare("UPDATE mesas m 
                                JOIN pedidos p ON m.id = p.mesa_id 
                                SET m.status = 'livre' 
                                WHERE p.id = ?");
        $stmt->bind_param('i', $pedido_id);
        
        if (!$stmt->execute()) {
            throw new Exception('Erro ao liberar mesa');
        }
        $stmt->close();
    }

    // 5. Registrar a ação no log
    $acao = "Atualizou pedido #$pedido_id de $estado_atual para $novo_estado";
    $stmt = $mysqli->prepare("INSERT INTO logs (usuario_id, acao, tabela_afetada, registro_id) VALUES (?, ?, 'pedidos', ?)");
    $stmt->bind_param('isi', $funcionario_id, $acao, $pedido_id);
    
    if (!$stmt->execute()) {
        throw new Exception('Erro ao registrar log');
    }
    $stmt->close();

    // Commit da transação
    $mysqli->commit();

    // Retornar sucesso
    echo json_encode([
        'success' => true,
        'message' => 'Pedido atualizado com sucesso!',
        'novo_estado' => $novo_estado
    ]);

} catch (Exception $e) {
    // Rollback em caso de erro
    $mysqli->rollback();
    
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}