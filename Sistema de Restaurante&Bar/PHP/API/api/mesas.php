<?php
// Configurações iniciais
//require __DIR__ . '../../Conexao-e-Acesso-Seguranca/conexao.php';
include './../../Conexao-e-Acesso-Seguranca/conexao.php';
header('Content-Type: application/json');


// Verificar método da requisição
$method = $_SERVER['REQUEST_METHOD'];

// Conexão com o banco de dados


// Rotas da API
switch ($method) {
    case 'GET':
        // Listar mesas
        if (!isset($_GET['action'])) {
            echo listarMesas($mysqli);
            break;
        }
        
        // Ações específicas
        $action = $_GET['action'];
        switch ($action) {
            case 'listar':
                echo listarMesas($mysqli);
                break;
            case 'info':
                if (isset($_GET['id'])) {
                    echo infoMesa($mysqli, (int)$_GET['id']);
                } else {
                    echo json_encode(['success' => false, 'message' => 'ID da mesa não fornecido']);
                }
                break;
            default:
                echo json_encode(['success' => false, 'message' => 'Ação inválida']);
        }
        break;
        
    case 'POST':
        // Verificar ação
        $data = json_decode(file_get_contents('php://input'), true);
        
        if (!isset($data['action'])) {
            echo json_encode(['success' => false, 'message' => 'Ação não especificada']);
            break;
        }
        
        switch ($data['action']) {
            case 'ocupar':
                if (isset($data['mesa_id']) && isset($data['cliente_id'])) {
                    echo ocuparMesa($mysqli, (int)$data['mesa_id'], (int)$data['cliente_id']);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Dados incompletos para ocupar mesa']);
                }
                break;
                
            case 'liberar':
                if (isset($data['mesa_id'])) {
                    echo liberarMesa($mysqli, (int)$data['mesa_id']);
                } else {
                    echo json_encode(['success' => false, 'message' => 'ID da mesa não fornecido']);
                }
                break;
                
            case 'reservar':
                if (isset($data['mesa_id']) && isset($data['cliente_id']) && isset($data['hora_reserva'])) {
                    echo reservarMesa($mysqli, (int)$data['mesa_id'], (int)$data['cliente_id'], $data['hora_reserva']);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Dados incompletos para reservar mesa']);
                }
                break;
                
            default:
                echo json_encode(['success' => false, 'message' => 'Ação inválida']);
        }
        break;
        
    default:
        echo json_encode(['success' => false, 'message' => 'Método não permitido']);
}

// Funções de manipulação de mesas

/**
 * Lista todas as mesas
 */
function listarMesas($mysqli) {
    $query = "SELECT m.*, 
              CASE 
                WHEN m.status = 'ocupada' THEN c.nome 
                WHEN m.status = 'reservada' THEN cl.nome 
                ELSE NULL 
              END AS cliente_nome,
              CASE 
                WHEN m.status = 'ocupada' THEN m.hora_ocupacao 
                WHEN m.status = 'reservada' THEN m.hora_reserva 
                ELSE NULL 
              END AS hora_status
              FROM mesas m
              LEFT JOIN clientes c ON m.cliente_id = c.id AND m.status = 'ocupada'
              LEFT JOIN clientes cl ON m.cliente_reserva_id = cl.id AND m.status = 'reservada'
              ORDER BY m.numero";
    
    $result = $mysqli->query($query);
    
    if (!$result) {
        return json_encode(['success' => false, 'message' => 'Erro ao buscar mesas: ' . $mysqli->error]);
    }
    
    $mesas = [];
    while ($row = $result->fetch_assoc()) {
        $mesas[] = [
            'id' => $row['id'],
            'numero' => $row['numero'],
            'capacidade' => $row['capacidade'],
            'status' => $row['status'],
            'cliente_nome' => $row['cliente_nome'],
            'hora_status' => $row['hora_status'],
            'localizacao' => $row['localizacao']
        ];
    }
    
    return json_encode(['success' => true, 'mesas' => $mesas]);
}

/**
 * Obtém informações detalhadas de uma mesa
 */
function infoMesa($mysqli, $mesa_id) {
    $stmt = $mysqli->prepare("SELECT m.*, 
                             c.nome AS cliente_nome, c.telefone AS cliente_telefone,
                             cl.nome AS cliente_reserva_nome, cl.telefone AS cliente_reserva_telefone
                             FROM mesas m
                             LEFT JOIN clientes c ON m.cliente_id = c.id AND m.status = 'ocupada'
                             LEFT JOIN clientes cl ON m.cliente_reserva_id = cl.id AND m.status = 'reservada'
                             WHERE m.id = ?");
    $stmt->bind_param('i', $mesa_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        return json_encode(['success' => false, 'message' => 'Mesa não encontrada']);
    }
    
    $mesa = $result->fetch_assoc();
    
    // Adicionar pedidos ativos se a mesa estiver ocupada
    if ($mesa['status'] === 'ocupada') {
        $pedidos = [];
        $pedidosQuery = $mysqli->prepare("SELECT p.* FROM pedidos p WHERE p.mesa_id = ? AND p.status != 'finalizado'");
        $pedidosQuery->bind_param('i', $mesa_id);
        $pedidosQuery->execute();
        $pedidosResult = $pedidosQuery->get_result();
        
        while ($pedido = $pedidosResult->fetch_assoc()) {
            $pedidos[] = $pedido;
        }
        
        $mesa['pedidos'] = $pedidos;
    }
    
    return json_encode(['success' => true, 'mesa' => $mesa]);
}

/**
 * Ocupa uma mesa
 */
function ocuparMesa($mysqli, $mesa_id, $cliente_id) {
    // Verificar se a mesa existe e está disponível
    $stmt = $mysqli->prepare("SELECT status FROM mesas WHERE id = ?");
    $stmt->bind_param('i', $mesa_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        return json_encode(['success' => false, 'message' => 'Mesa não encontrada']);
    }
    
    $mesa = $result->fetch_assoc();
    
    if ($mesa['status'] === 'ocupada') {
        return json_encode(['success' => false, 'message' => 'Mesa já está ocupada']);
    }
    
    if ($mesa['status'] === 'reservada') {
        // Verificar se a reserva é do mesmo cliente
        $reservaStmt = $mysqli->prepare("SELECT cliente_reserva_id FROM mesas WHERE id = ?");
        $reservaStmt->bind_param('i', $mesa_id);
        $reservaStmt->execute();
        $reservaResult = $reservaStmt->get_result();
        $reserva = $reservaResult->fetch_assoc();
        
        if ($reserva['cliente_reserva_id'] != $cliente_id) {
            return json_encode(['success' => false, 'message' => 'Esta mesa está reservada para outro cliente']);
        }
    }
    
    // Atualizar status da mesa
    $updateStmt = $mysqli->prepare("UPDATE mesas SET 
                                  status = 'ocupada',
                                  cliente_id = ?,
                                  hora_ocupacao = NOW(),
                                  cliente_reserva_id = NULL,
                                  hora_reserva = NULL
                                  WHERE id = ?");
    $updateStmt->bind_param('ii', $cliente_id, $mesa_id);
    
    if ($updateStmt->execute()) {
        // Registrar histórico
        registrarHistorico($mysqli, $mesa_id, 'ocupada', $cliente_id);
        
        return json_encode(['success' => true, 'message' => 'Mesa ocupada com sucesso']);
    } else {
        return json_encode(['success' => false, 'message' => 'Erro ao ocupar mesa: ' . $mysqli->error]);
    }
}

/**
 * Libera uma mesa
 */
function liberarMesa($mysqli, $mesa_id) {
    // Verificar se a mesa existe e está ocupada
    $stmt = $mysqli->prepare("SELECT status, cliente_id FROM mesas WHERE id = ?");
    $stmt->bind_param('i', $mesa_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        return json_encode(['success' => false, 'message' => 'Mesa não encontrada']);
    }
    
    $mesa = $result->fetch_assoc();
    
    if ($mesa['status'] !== 'ocupada') {
        return json_encode(['success' => false, 'message' => 'Mesa não está ocupada']);
    }
    
    // Registrar histórico antes de liberar
    registrarHistorico($mysqli, $mesa_id, 'liberada', $mesa['cliente_id']);
    
    // Atualizar status da mesa
    $updateStmt = $mysqli->prepare("UPDATE mesas SET 
                                  status = 'livre',
                                  cliente_id = NULL,
                                  hora_ocupacao = NULL
                                  WHERE id = ?");
    $updateStmt->bind_param('i', $mesa_id);
    
    if ($updateStmt->execute()) {
        return json_encode(['success' => true, 'message' => 'Mesa liberada com sucesso']);
    } else {
        return json_encode(['success' => false, 'message' => 'Erro ao liberar mesa: ' . $mysqli->error]);
    }
}

/**
 * Reserva uma mesa
 */
function reservarMesa($mysqli, $mesa_id, $cliente_id, $hora_reserva) {
    // Verificar se a mesa existe e está disponível
    $stmt = $mysqli->prepare("SELECT status FROM mesas WHERE id = ?");
    $stmt->bind_param('i', $mesa_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        return json_encode(['success' => false, 'message' => 'Mesa não encontrada']);
    }
    
    $mesa = $result->fetch_assoc();
    
    if ($mesa['status'] !== 'livre') {
        return json_encode(['success' => false, 'message' => 'Mesa não está disponível para reserva']);
    }
    
    // Validar hora da reserva (deve ser no futuro)
    $horaReservaTimestamp = strtotime($hora_reserva);
    if ($horaReservaTimestamp < time()) {
        return json_encode(['success' => false, 'message' => 'A hora da reserva deve ser no futuro']);
    }
    
    // Atualizar status da mesa
    $updateStmt = $mysqli->prepare("UPDATE mesas SET 
                                  status = 'reservada',
                                  cliente_reserva_id = ?,
                                  hora_reserva = ?
                                  WHERE id = ?");
    $updateStmt->bind_param('isi', $cliente_id, $hora_reserva, $mesa_id);
    
    if ($updateStmt->execute()) {
        // Registrar histórico
        registrarHistorico($mysqli, $mesa_id, 'reservada', $cliente_id);
        
        return json_encode(['success' => true, 'message' => 'Mesa reservada com sucesso']);
    } else {
        return json_encode(['success' => false, 'message' => 'Erro ao reservar mesa: ' . $mysqli->error]);
    }
}

/**
 * Registra uma ação no histórico de mesas
 */
function registrarHistorico($mysqli, $mesa_id, $acao, $cliente_id = null) {
    $stmt = $mysqli->prepare("INSERT INTO historico_mesas 
                             (mesa_id, acao, cliente_id, data_hora) 
                             VALUES (?, ?, ?, NOW())");
    $stmt->bind_param('isi', $mesa_id, $acao, $cliente_id);
    $stmt->execute();
}

// Fechar conexão
$mysqli->close();
?>