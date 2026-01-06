<?php
header('Content-Type: application/json');
require_once '../db.php';
//require_once '../includes/autenticacao.php';

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        // Obter mensagens entre dois usuários
        if (!isset($_GET['destinatario_id'])) {
            http_response_code(400);
            echo json_encode(['error' => 'destinatario_id é obrigatório']);
            exit;
        }
        
        $usuario_id = $_SESSION['usuario_id'];
        $destinatario_id = $mysqli->real_escape_string($_GET['destinatario_id']);
        
        $query = "
            SELECT m.*, 
                   u1.nome as remetente_nome, 
                   u1.foto_perfil as remetente_foto,
                   u2.nome as destinatario_nome,
                   u2.foto_perfil as destinatario_foto
            FROM mensagens m
            JOIN usuarios u1 ON m.remetente_id = u1.id
            JOIN usuarios u2 ON m.destinatario_id = u2.id
            WHERE (m.remetente_id = ? AND m.destinatario_id = ?) 
            OR (m.remetente_id = ? AND m.destinatario_id = ?)
            ORDER BY m.data_envio ASC
        ";
        
        $stmt = $mysqli->prepare($query);
        $stmt->bind_param("iiii", $usuario_id, $destinatario_id, $destinatario_id, $usuario_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $mensagens = [];
        while ($row = $result->fetch_assoc()) {
            $mensagens[] = $row;
        }
        
        echo json_encode($mensagens);
        break;
        
    case 'POST':
        // Enviar nova mensagem
        $data = json_decode(file_get_contents('php://input'), true);
        
        if (empty($data['remetente_id']) || empty($data['destinatario_id']) || 
           (empty($data['mensagem']) && empty($data['arquivo']))) {
            http_response_code(400);
            echo json_encode(['error' => 'Dados incompletos']);
            exit;
        }
        
        $tipo = isset($data['tipo']) ? $mysqli->real_escape_string($data['tipo']) : 'texto';
        $arquivo = isset($data['arquivo']) ? $mysqli->real_escape_string($data['arquivo']) : null;
        $tamanho = isset($data['tamanho']) ? intval($data['tamanho']) : 0;
        
        $query = "
            INSERT INTO mensagens 
            (remetente_id, destinatario_id, mensagem, tipo, arquivo, tamanho, data_envio, lida)
            VALUES (?, ?, ?, ?, ?, ?, NOW(), 0)
        ";
        
        $stmt = $mysqli->prepare($query);
        $stmt->bind_param(
            "iisssi",
            $data['remetente_id'],
            $data['destinatario_id'],
            $data['mensagem'] ?? '',
            $tipo,
            $arquivo,
            $tamanho
        );
        
        if ($stmt->execute()) {
            $mensagemId = $mysqli->insert_id;
            
            // Obter a mensagem completa para retornar
            $query = "
                SELECT m.*, 
                       u1.nome as remetente_nome, 
                       u1.foto_perfil as remetente_foto,
                       u2.nome as destinatario_nome,
                       u2.foto_perfil as destinatario_foto
                FROM mensagens m
                JOIN usuarios u1 ON m.remetente_id = u1.id
                JOIN usuarios u2 ON m.destinatario_id = u2.id
                WHERE m.id = ?
            ";
            
            $stmt = $mysqli->prepare($query);
            $stmt->bind_param("i", $mensagemId);
            $stmt->execute();
            $result = $stmt->get_result();
            $mensagem = $result->fetch_assoc();
            
            echo json_encode($mensagem);
        } else {
            http_response_code(500);
            echo json_encode(['error' => 'Erro ao enviar mensagem']);
        }
        break;
        
    case 'PUT':
        // Marcar mensagens como lidas
        $data = json_decode(file_get_contents('php://input'), true);
        
        if (empty($data['remetente_id']) || empty($data['destinatario_id'])) {
            http_response_code(400);
            echo json_encode(['error' => 'Dados incompletos']);
            exit;
        }
        
        $query = "
            UPDATE mensagens 
            SET lida = 1 
            WHERE remetente_id = ? AND destinatario_id = ? AND lida = 0
        ";
        
        $stmt = $mysqli->prepare($query);
        $stmt->bind_param("ii", $data['remetente_id'], $data['destinatario_id']);
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'affected_rows' => $mysqli->affected_rows]);
        } else {
            http_response_code(500);
            echo json_encode(['error' => 'Erro ao atualizar mensagens']);
        }
        break;
        
    default:
        http_response_code(405);
        echo json_encode(['error' => 'Método não permitido']);
        break;
}
?>