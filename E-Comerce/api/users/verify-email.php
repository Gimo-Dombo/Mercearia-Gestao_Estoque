<?php
// api/users/verify-email.php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../config/database.php';

$database = new Database();
$db = $database->getConnection();

// Suportar tanto GET (link de email) quanto POST (verificação via API)
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $token = isset($_GET['token']) ? $_GET['token'] : '';
    $type = isset($_GET['type']) ? $_GET['type'] : 'customer';
} else {
    $data = json_decode(file_get_contents("php://input"), true);
    $token = isset($data['token']) ? $data['token'] : '';
    $type = isset($data['type']) ? $data['type']