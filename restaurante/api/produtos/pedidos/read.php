<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");

include_once '../../config/database.php';
include_once '../../models/Pedido.php';

$database = new Database();
$db = $database->getConnection();

$pedido = new Pedido($db);
$stmt = $pedido->readAll();
$num = $stmt->rowCount();

if($num > 0) {
    $pedidos_arr = array();
    $pedidos_arr["pedidos"] = array();

    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        extract($row);
        
        // Buscar itens do pedido
        $query_itens = "SELECT pi.*, p.nome as produto_nome 
                       FROM pedido_itens pi 
                       LEFT JOIN produtos p ON pi.produto_id = p.id 
                       WHERE pi.pedido_id = ?";
        $stmt_itens = $db->prepare($query_itens);
        $stmt_itens->bindParam(1, $id);
        $stmt_itens->execute();
        
        $itens = array();
        while($item_row = $stmt_itens->fetch(PDO::FETCH_ASSOC)) {
            $itens[] = $item_row;
        }

        $pedido_item = array(
            "id" => $id,
            "cliente_nome" => $cliente_nome,
            "mesa" => $mesa,
            "total" => $total,
            "status" => $status,
            "tipo" => $tipo,
            "data_hora" => $data_hora,
            "observacoes" => $observacoes,
            "itens" => $itens
        );
        
        array_push($pedidos_arr["pedidos"], $pedido_item);
    }

    http_response_code(200);
    echo json_encode($pedidos_arr);
} else {
    http_response_code(404);
    echo json_encode(array("message" => "Nenhum pedido encontrado."));
}
?>