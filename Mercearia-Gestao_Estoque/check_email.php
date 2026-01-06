<?php
require 'db.php';
header('Content-Type: application/json');

if (isset($_GET['email'])) {
    $email = $_GET['email'];
    
    $stmt = $mysqli->prepare("SELECT id FROM usuarios WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->store_result();
    
    echo json_encode(['available' => $stmt->num_rows === 0]);
} else {
    echo json_encode(['available' => false]);
}
?>