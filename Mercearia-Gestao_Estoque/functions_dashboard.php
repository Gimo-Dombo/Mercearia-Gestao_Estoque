<?php
// Funções específicas para o dashboard

function getDashboardStats($mysqli, $usuario_id) {
    $stats = [];
    
    // Total de produtos
    $stmt = $mysqli->prepare("SELECT COUNT(*) as total FROM produtos WHERE ativo = 1");
    $stmt->execute();
    $stats['total_produtos'] = $stmt->get_result()->fetch_assoc()['total'];
    
    // Produtos com estoque baixo
    $stmt = $mysqli->prepare("SELECT COUNT(*) as total FROM produtos WHERE estoque_atual <= estoque_minimo AND ativo = 1");
    $stmt->execute();
    $stats['produtos_baixo'] = $stmt->get_result()->fetch_assoc()['total'];
    
    // Movimentações hoje
    $hoje = date('Y-m-d');
    $stmt = $mysqli->prepare("SELECT COUNT(*) as total FROM movimentacoes WHERE DATE(data_movimentacao) = ?");
    $stmt->bind_param("s", $hoje);
    $stmt->execute();
    $stats['movimentacoes_hoje'] = $stmt->get_result()->fetch_assoc()['total'];
    
    // Valor total do estoque
    $stmt = $mysqli->prepare("SELECT SUM(estoque_atual * preco_custo) as total FROM produtos WHERE ativo = 1");
    $stmt->execute();
    $stats['valor_estoque'] = $stmt->get_result()->fetch_assoc()['total'] ?? 0;
    
    return $stats;
}

function getRecentActivities($mysqli, $limit = 10) {
    $stmt = $mysqli->prepare("
        SELECT a.acao, a.detalhes, a.data_hora, u.nome as usuario_nome 
        FROM atividades a 
        LEFT JOIN usuarios u ON a.usuario_id = u.id 
        ORDER BY a.data_hora DESC 
        LIMIT ?
    ");
    $stmt->bind_param("i", $limit);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

function getLowStockProducts($mysqli, $limit = 5) {
    $stmt = $mysqli->prepare("
        SELECT nome, estoque_atual, estoque_minimo 
        FROM produtos 
        WHERE estoque_atual <= estoque_minimo AND ativo = 1 
        ORDER BY estoque_atual ASC 
        LIMIT ?
    ");
    $stmt->bind_param("i", $limit);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

function getWeeklyMovements($mysqli) {
    $data = [];
    for ($i = 6; $i >= 0; $i--) {
        $date = date('Y-m-d', strtotime("-$i days"));
        
        // Entradas
        $stmt = $mysqli->prepare("SELECT COUNT(*) as total FROM movimentacoes WHERE DATE(data_movimentacao) = ? AND tipo = 'entrada'");
        $stmt->bind_param("s", $date);
        $stmt->execute();
        $entradas = $stmt->get_result()->fetch_assoc()['total'];
        
        // Saídas
        $stmt = $mysqli->prepare("SELECT COUNT(*) as total FROM movimentacoes WHERE DATE(data_movimentacao) = ? AND tipo = 'saida'");
        $stmt->bind_param("s", $date);
        $stmt->execute();
        $saidas = $stmt->get_result()->fetch_assoc()['total'];
        
        $data[] = [
            'date' => $date,
            'entradas' => $entradas,
            'saidas' => $saidas
        ];
    }
    
    return $data;
}
?>