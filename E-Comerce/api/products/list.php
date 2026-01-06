<?php
// api/products/list.php
require_once '../config/database.php';

$database = new Database();
$db = $database->getConnection();

$query = "SELECT p.*, u.name as seller_name, u.store_name 
          FROM products p 
          LEFT JOIN users u ON p.seller_id = u.id 
          WHERE p.status = 'active' 
          ORDER BY p.created_at DESC 
          LIMIT 20";

$result = $db->query($query);

if ($result->num_rows > 0) {
    $products_arr = array();
    $products_arr["products"] = array();
    
    while ($row = $result->fetch_assoc()) {
        extract($row);
        
        $product_item = array(
            "id" => $id,
            "name" => $name,
            "description" => $description,
            "price" => $price,
            "category" => $category,
            "image_url" => $image_url,
            "seller_name" => $seller_name,
            "store_name" => $store_name,
            "created_at" => $created_at
        );
        
        array_push($products_arr["products"], $product_item);
    }
    
    http_response_code(200);
    echo json_encode($products_arr);
} else {
    http_response_code(404);
    echo json_encode(array("message" => "Nenhum produto encontrado."));
}
?>