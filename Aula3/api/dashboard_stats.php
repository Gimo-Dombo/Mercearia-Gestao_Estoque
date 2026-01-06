<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');

// Inicia a sessão e inclui a conexão com o banco de dados
session_start();
include '../db.php';

// Verifica se o usuário está logado
if (!isset($_SESSION['usuario_id'])) {
    echo json_encode(['error' => 'Não autorizado']);
    exit();
}

// Função para obter estatísticas
function getDashboardStats($mysqli) {
    $stats = [
        'total_produtos' => 0,
        'total_vendas_hoje' => 0,
        'total_valor_hoje' => 0.00,
        'produtos_baixo_estoque' => 0,
        'novas_notificacoes' => 0
    ];

    // Total de produtos ativos
    $query = "SELECT COUNT(*) as total FROM produtos WHERE ativo = TRUE";
    $result = $mysqli->query($query);
    if ($result) {
        $row = $result->fetch_assoc();
        $stats['total_produtos'] = (int)$row['total'];
    }

    // Vendas do dia atual
    $hoje = date('Y-m-d');
    $query = "SELECT COUNT(*) as total_vendas, SUM(total) as total_valor FROM vendas WHERE DATE(data_venda) = '$hoje'";
    $result = $mysqli->query($query);
    if ($result) {
        $row = $result->fetch_assoc();
        $stats['total_vendas_hoje'] = (int)$row['total_vendas'];
        $stats['total_valor_hoje'] = $row['total_valor'] ? (float)$row['total_valor'] : 0.00;
    }

    // Produtos com baixo estoque
    $query = "SELECT COUNT(*) as total FROM produtos WHERE quantidade_estoque < 10 AND ativo = TRUE";
    $result = $mysqli->query($query);
    if ($result) {
        $row = $result->fetch_assoc();
        $stats['produtos_baixo_estoque'] = (int)$row['total'];
    }

    // Verifica novas notificações (exemplo: vendas não visualizadas)
    $ultima_verificacao = isset($_SESSION['ultima_verificacao']) ? $_SESSION['ultima_verificacao'] : date('Y-m-d H:i:s', strtotime('-1 hour'));
    $query = "SELECT COUNT(*) as total FROM vendas WHERE data_venda > '$ultima_verificacao'";
    $result = $mysqli->query($query);
    if ($result) {
        $row = $result->fetch_assoc();
        $stats['novas_notificacoes'] = (int)$row['total'];
    }
    
    // Atualiza o tempo da última verificação
    $_SESSION['ultima_verificacao'] = date('Y-m-d H:i:s');

    return $stats;
}

// Obtém os dados e retorna como JSON
try {
    $data = getDashboardStats($mysqli);
    echo json_encode([
        'success' => true,
        'data' => $data,
        'timestamp' => time()
    ]);
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}

// Fecha a conexão
$mysqli->close();
?>