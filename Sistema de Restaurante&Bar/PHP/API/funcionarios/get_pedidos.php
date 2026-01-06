<?php
include '../../Conexao-e-Acesso-Seguranca/conexao.php';
session_start();

header('Content-Type: application/json');

if (!isset($_SESSION['usuario_id']) || !in_array($_SESSION['cargo'], ['cozinha', 'chefe_cozinha'])) {
    echo json_encode(['success' => false, 'message' => 'Acesso negado']);
    exit;
}

$pedidos = $mysqli->query("
    SELECT ic.*, ic.id as item_id, i.nome as item_nome, i.tempo_preparo_estimado,
           c.id as comanda_id, m.numero as mesa_numero,
           TIME(ic.hora_pedido) as hora_pedido, ic.observacoes
    FROM itens_comanda ic
    JOIN itens_cardapio i ON ic.item_cardapio_id = i.id
    JOIN comandas c ON ic.comanda_id = c.id
    JOIN mesas m ON c.mesa_id = m.id
    WHERE ic.status IN ('pendente', 'preparando')
    ORDER BY 
        CASE WHEN ic.status = 'pendente' THEN 0 ELSE 1 END,
        ic.hora_pedido ASC
");

$resultados = [];
while ($pedido = $pedidos->fetch_assoc()) {
    $resultados[] = [
        'item_id' => $pedido['item_id'],
        'comanda_id' => $pedido['comanda_id'],
        'mesa_numero' => $pedido['mesa_numero'],
        'item_nome' => $pedido['item_nome'],
        'status' => $pedido['status'],
        'hora_pedido' => $pedido['hora_pedido'],
        'tempo_estimado' => $pedido['tempo_preparo_estimado'],
        'observacoes' => $pedido['observacoes']
    ];
}

echo json_encode(['success' => true, 'pedidos' => $resultados]);
?>