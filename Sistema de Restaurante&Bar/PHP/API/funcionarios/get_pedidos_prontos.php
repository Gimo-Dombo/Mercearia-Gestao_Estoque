<?php
include '../../Conexao-e-Acesso-Seguranca/conexao.php';
session_start();

header('Content-Type: application/json');

if (!isset($_SESSION['usuario_id']) || !in_array($_SESSION['cargo'], ['garcom', 'atendimento'])) {
    echo json_encode(['success' => false, 'message' => 'Acesso negado']);
    exit;
}

$pedidos = $mysqli->query("
    SELECT ic.*, ic.id as item_id, i.nome as item_nome,
           c.id as comanda_id, m.numero as mesa_numero,
           TIME(ic.hora_pronto) as hora_pronto, ic.observacoes
    FROM itens_comanda ic
    JOIN itens_cardapio i ON ic.item_cardapio_id = i.id
    JOIN comandas c ON ic.comanda_id = c.id
    JOIN mesas m ON c.mesa_id = m.id
    WHERE ic.status = 'pronto'
    ORDER BY ic.hora_pronto ASC
");

$resultados = [];
while ($pedido = $pedidos->fetch_assoc()) {
    $resultados[] = [
        'item_id' => $pedido['item_id'],
        'comanda_id' => $pedido['comanda_id'],
        'mesa_numero' => $pedido['mesa_numero'],
        'item_nome' => $pedido['item_nome'],
        'hora_pronto' => $pedido['hora_pronto'],
        'observacoes' => $pedido['observacoes']
    ];
}

echo json_encode(['success' => true, 'pedidos' => $resultados]);
?>