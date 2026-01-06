<?php
require 'db.php';
require 'functions.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $type = $_POST['type'] ?? '';
    $value = $_POST['value'] ?? '';
    
    if (empty($type) || empty($value)) {
        echo json_encode(['available' => false, 'error' => 'Dados inválidos']);
        exit();
    }
    
    $available = false;
    
    switch ($type) {
        case 'email':
            $available = !checkEmailExists($value);
            break;
            
        case 'username':
            $available = !checkUsernameExists($value);
            break;
            
        default:
            echo json_encode(['available' => false, 'error' => 'Tipo inválido']);
            exit();
    }
    
    echo json_encode(['available' => $available]);
} else {
    echo json_encode(['available' => false, 'error' => 'Método não permitido']);
}