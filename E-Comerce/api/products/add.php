<?php
// api/live/stream.php
require_once '../config/database.php';

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST, PUT");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

$database = new Database();
$db = $database->getConnection();

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        // Listar streams ativas
        $query = "SELECT ls.*, u.name as streamer_name, u.store_name, u.avatar_url 
                  FROM live_streams ls 
                  LEFT JOIN users u ON ls.seller_id = u.id 
                  WHERE ls.is_live = 1 
                  ORDER BY ls.viewer_count DESC 
                  LIMIT 10";
        
        $result = $db->query($query);
        
        if ($result->num_rows > 0) {
            $streams_arr = array();
            $streams_arr["streams"] = array();
            
            while ($row = $result->fetch_assoc()) {
                // Buscar produtos da live
                $products_query = "SELECT p.* FROM products p 
                                   INNER JOIN live_products lp ON p.id = lp.product_id 
                                   WHERE lp.stream_id = {$row['id']} 
                                   LIMIT 5";
                $products_result = $db->query($products_query);
                $products = array();
                
                while ($product = $products_result->fetch_assoc()) {
                    $products[] = $product;
                }
                
                $row['featured_products'] = $products;
                $streams_arr["streams"][] = $row;
            }
            
            http_response_code(200);
            echo json_encode($streams_arr);
        } else {
            http_response_code(404);
            echo json_encode(array("message" => "Nenhuma stream ativa no momento."));
        }
        break;
        
    case 'POST':
        // Iniciar nova stream
        $data = json_decode(file_get_contents("php://input"));
        
        if (empty($data->seller_id) || empty($data->title)) {
            http_response_code(400);
            echo json_encode(array("message" => "Dados incompletos."));
            exit();
        }
        
        $seller_id = intval($data->seller_id);
        $title = $db->real_escape_string($data->title);
        $description = isset($data->description) ? $db->real_escape_string($data->description) : '';
        $stream_key = 'stream_' . time() . '_' . bin2hex(random_bytes(8));
        
        $query = "INSERT INTO live_streams (seller_id, title, description, stream_key, is_live, start_time) 
                  VALUES ('$seller_id', '$title', '$description', '$stream_key', 1, NOW())";
        
        if ($db->query($query)) {
            $stream_id = $db->insert_id;
            
            // Adicionar produtos à stream
            if (!empty($data->products) && is_array($data->products)) {
                foreach ($data->products as $product_id) {
                    $product_id = intval($product_id);
                    $insert_product = "INSERT INTO live_products (stream_id, product_id) VALUES ('$stream_id', '$product_id')";
                    $db->query($insert_product);
                }
            }
            
            $response = array(
                "message" => "Stream iniciada com sucesso.",
                "stream_id" => $stream_id,
                "stream_key" => $stream_key,
                "stream_url" => "rtmp://your-server.com/live/" . $stream_key
            );
            
            http_response_code(201);
            echo json_encode($response);
        } else {
            http_response_code(503);
            echo json_encode(array("message" => "Não foi possível iniciar a stream."));
        }
        break;
        
    case 'PUT':
        // Atualizar stream (viewers, status, etc.)
        $data = json_decode(file_get_contents("php://input"));
        
        if (empty($data->stream_id)) {
            http_response_code(400);
            echo json_encode(array("message" => "ID da stream não informado."));
            exit();
        }
        
        $stream_id = intval($data->stream_id);
        $updates = array();
        
        if (isset($data->viewer_count)) {
            $updates[] = "viewer_count = " . intval($data->viewer_count);
        }
        
        if (isset($data->is_live)) {
            $updates[] = "is_live = " . ($data->is_live ? 1 : 0);
            if (!$data->is_live) {
                $updates[] = "end_time = NOW()";
            }
        }
        
        if (!empty($updates)) {
            $update_query = "UPDATE live_streams SET " . implode(', ', $updates) . " WHERE id = $stream_id";
            
            if ($db->query($update_query)) {
                http_response_code(200);
                echo json_encode(array("message" => "Stream atualizada com sucesso."));
            } else {
                http_response_code(503);
                echo json_encode(array("message" => "Não foi possível atualizar a stream."));
            }
        } else {
            http_response_code(400);
            echo json_encode(array("message" => "Nenhum dado para atualizar."));
        }
        break;
        
    default:
        http_response_code(405);
        echo json_encode(array("message" => "Método não permitido."));
        break;
}
?>