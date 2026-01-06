<?php
require __DIR__ . '/../Conexao-e-Acesso-Seguranca/conexao.php';;
header('Content-Type: application/json');

// Verificar método da requisição
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método não permitido']);
    exit();
}

// Ler dados JSON da requisição
$input = file_get_contents('php://input');
$data = json_decode($input, true);

if (json_last_error() !== JSON_ERROR_NONE) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Dados JSON inválidos']);
    exit();
}

// Validar dados obrigatórios
if (empty($data['pedidos'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Nenhum pedido enviado']);
    exit();
}

if (empty($data['usuario_id'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'ID do usuário não informado']);
    exit();
}

$usuario_id = (int)$data['usuario_id'];
$pedidos = $data['pedidos'];
$codigo_pedido = 'PED-' . time() . '-' . rand(1000, 9999);

try {
    $mysqli->begin_transaction();
    
    // Inserir cada pedido
    foreach ($pedidos as $pedido) {
        $stmt = $mysqli->prepare("
            INSERT INTO pedidos (
                mesa_id, mesa_nome, mesa_numero, 
                prato, bebida, preco, 
                usuario_id, status, data_pedido, 
                codigo_pedido, ocupantes, observacoes,
                tipo_pedido, preco_unitario
            ) VALUES (?, ?, ?, ?, ?, ?, ?, 'pendente', NOW(), ?, ?, ?, 'presencial', ?)
        ");
        
        if (!$stmt) {
            throw new Exception('Erro ao preparar inserção: ' . $mysqli->error);
        }
        
        $prato = $pedido['prato'] ? $pedido['prato']['nome'] : null;
        $bebida = $pedido['bebida'] ? $pedido['bebida']['nome'] : null;
        $preco = $pedido['preco'];
        $preco_unitario = $pedido['prato'] ? $pedido['prato']['preco'] : ($pedido['bebida'] ? $pedido['bebida']['preco'] : 0);
        $observacoes = !empty($pedido['observacoes']) ? $pedido['observacoes'] : null;
        $ocupantes = !empty($pedido['ocupantes']) ? (int)$pedido['ocupantes'] : 1;
        
        $stmt->bind_param(
            'ississisisiid',
            $pedido['mesaId'],
            $pedido['mesaNome'],
            $pedido['mesaNumero'],
            $prato,
            $bebida,
            $preco,
            $usuario_id,
            $codigo_pedido,
            $ocupantes,
            $observacoes,
            $preco_unitario
        );
        
        if (!$stmt->execute()) {
            throw new Exception('Erro ao inserir pedido: ' . $stmt->error);
        }
        
        $stmt->close();
    }
    
    $mysqli->commit();
    
    echo json_encode([
        'success' => true,
        'message' => 'Pedido(s) registrado(s) com sucesso',
        'codigo_pedido' => $codigo_pedido
    ]);
    
} catch (Exception $e) {
    $mysqli->rollback();
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Erro ao registrar pedido: ' . $e->getMessage()
    ]);
}
?>