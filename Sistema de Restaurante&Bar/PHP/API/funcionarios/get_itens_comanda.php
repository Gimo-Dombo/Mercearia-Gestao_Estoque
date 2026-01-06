<?php
include '../../Conexao-e-Acesso-Seguranca/conexao.php';
session_start();

header('Content-Type: application/json');

if (!isset($_SESSION['usuario_id'])) {
    echo json_encode(['success' => false, 'message' => 'Acesso negado']);
    exit;
}

if (empty($_GET['comanda_id'])) {
    echo json_encode(['success' => false, 'message' => 'Comanda não especificada']);
    exit;
}

$comanda_id = (int)$_GET['comanda_id'];

// Verificar se o usuário tem acesso a esta comanda
if (!in_array($_SESSION['cargo'], ['gerente', 'administrador', 'caixa'])) {
    $stmt = $mysqli->prepare("SELECT funcionario_id FROM comandas WHERE id = ?");
    $stmt->bind_param('i', $comanda_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $comanda = $result->fetch_assoc();
    
    if ($comanda['funcionario_id'] != $_SESSION['usuario_id']) {
        echo json_encode(['success' => false, 'message' => 'Acesso não autorizado a esta comanda']);
        exit;
    }
}

// Obter itens da comanda
$itens = $mysqli->query("
    SELECT ic.*, i.nome as item_nome, i.preco as item_preco,
           (i.preco * ic.quantidade) as subtotal
    FROM itens_comanda ic
    JOIN itens_cardapio i ON ic.item_cardapio_id = i.id
    WHERE ic.comanda_id = $comanda_id
    ORDER BY ic.status, ic.hora_pedido
");

// Obter informações da comanda
$comanda_info = $mysqli->query("
    SELECT c.*, m.numero as mesa_numero, u.nome as funcionario_nome
    FROM comandas c
    JOIN mesas m ON c.mesa_id = m.id
    JOIN usuarios u ON c.funcionario_id = u.id
    WHERE c.id = $comanda_id
")->fetch_assoc();

$resultados = [
    'comanda' => [
        'id' => $comanda_info['id'],
        'mesa_numero' => $comanda_info['mesa_numero'],
        'funcionario' => $comanda_info['funcionario_nome'],
        'data_abertura' => $comanda_info['data_abertura'],
        'status' => $comanda_info['status'],
        'total' => $comanda_info['total']
    ],
    'itens' => []
];

while ($item = $itens->fetch_assoc()) {
    $resultados['itens'][] = [
        'id' => $item['id'],
        'item_nome' => $item['item_nome'],
        'quantidade' => $item['quantidade'],
        'preco' => $item['item_preco'],
        'subtotal' => $item['subtotal'],
        'status' => $item['status'],
        'observacoes' => $item['observacoes'],
        'hora_pedido' => $item['hora_pedido'],
        'hora_pronto' => $item['hora_pronto'],
        'hora_entrega' => $item['hora_entrega']
    ];
}

echo json_encode(['success' => true, 'data' => $resultados]);
?>