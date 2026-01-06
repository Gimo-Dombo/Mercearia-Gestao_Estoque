<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

include_once '../../config/database.php';
include_once '../../models/Pedido.php';

$database = new Database();
$db = $database->getConnection();

$pedido = new Pedido($db);

$data = json_decode(file_get_contents("php://input"));

if(
    !empty($data->cliente_nome) &&
    !empty($data->mesa) &&
    !empty($data->total) &&
    !empty($data->itens)
) {
    $pedido->cliente_nome = $data->cliente_nome;
    $pedido->mesa = $data->mesa;
    $pedido->total = $data->total;
    $pedido->status = $data->status ?? 'pendente';
    $pedido->tipo = $data->tipo ?? 'mesa';
    $pedido->observacoes = $data->observacoes ?? '';

    if($pedido->create()) {
        $pedido->createItens($data->itens);
        
        http_response_code(201);
        echo json_encode(array(
            "message" => "Pedido criado com sucesso.",
            "pedido_id" => $pedido->id
        ));
    } else {
        http_response_code(503);
        echo json_encode(array("message" => "Não foi possível criar o pedido."));
    }
} else {
    http_response_code(400);
    echo json_encode(array("message" => "Dados incompletos."));
}
?>