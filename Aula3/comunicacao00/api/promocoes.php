<?php
header('Content-Type: application/json');
require_once '../../db.php';
require_once '../../includes/functions.php';

$response = ['success' => false, 'message' => '', 'promotions' => []];

try {
    // Verificar se o método é GET
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        throw new Exception('Método não permitido', 405);
    }

    // Consultar promoções ativas
    $query = "SELECT 
                id, titulo, mensagem, imagem, data_inicio, data_fim, 
                prioridade, ativo, produto_id, tipo_promocao
              FROM promocoes
              WHERE ativo = 1 
              AND data_inicio <= NOW() 
              AND data_fim >= NOW()
              ORDER BY prioridade DESC, data_inicio ASC
              LIMIT 10";

    $result = $mysqli->query($query);

    if (!$result) {
        throw new Exception('Erro ao consultar promoções: ' . $mysqli->error, 500);
    }

    // Processar resultados
    $promotions = [];
    while ($row = $result->fetch_assoc()) {
        // Processar imagem
        if (!empty($row['imagem'])) {
            $row['imagem'] = 'uploads/promotions/' . $row['imagem'];
        }

        $promotions[] = $row;
    }

    $response['success'] = true;
    $response['promotions'] = $promotions;

} catch (Exception $e) {
    http_response_code($e->getCode() ?: 500);
    $response['message'] = $e->getMessage();
    
    // Log do erro
    if (isset($_SESSION['usuario_id'])) {
        logActivity($_SESSION['usuario_id'], 'ERRO_API_PROMOCOES', $e->getMessage());
    }
} finally {
    if (isset($result)) {
        $result->free();
    }
    $mysqli->close();
}

echo json_encode($response);
?>