<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');

session_start();
include '../db.php';

if (!isset($_SESSION['usuario_id'])) {
    echo json_encode(['error' => 'Não autorizado']);
    exit();
}

function checkNotifications($mysqli) {
    $response = [
        'count' => 0,
        'new' => false
    ];

    // 1. Verifica vendas recentes (últimas 24 horas não visualizadas)
    $ultima_verificacao = isset($_SESSION['notificacao_ultima_verificacao']) ? 
        $_SESSION['notificacao_ultima_verificacao'] : 
        date('Y-m-d H:i:s', strtotime('-24 hours'));
    
    $query = "SELECT COUNT(*) as total FROM vendas WHERE data_venda > '$ultima_verificacao'";
    $result = $mysqli->query($query);
    if ($result) {
        $row = $result->fetch_assoc();
        $response['count'] += (int)$row['total'];
        if ($row['total'] > 0) {
            $response['new'] = true;
        }
    }

    // 2. Verifica produtos com estoque baixo
    $query = "SELECT COUNT(*) as total FROM produtos WHERE quantidade_estoque < 5 AND ativo = TRUE";
    $result = $mysqli->query($query);
    if ($result) {
        $row = $result->fetch_assoc();
        $response['count'] += (int)$row['total'];
    }

    // 3. Verifica tarefas pendentes (exemplo)
    $query = "SELECT COUNT(*) as total FROM tarefas WHERE concluida = FALSE AND usuario_id = {$_SESSION['usuario_id']}";
    $result = $mysqli->query($query);
    if ($result) {
        $row = $result->fetch_assoc();
        $response['count'] += (int)$row['total'];
    }

    // Atualiza o tempo da última verificação
    $_SESSION['notificacao_ultima_verificacao'] = date('Y-m-d H:i:s');

    return $response;
}

try {
    $data = checkNotifications($mysqli);
    echo json_encode([
        'success' => true,
        'count' => $data['count'],
        'new' => $data['new']
    ]);
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}

$mysqli->close();
?>