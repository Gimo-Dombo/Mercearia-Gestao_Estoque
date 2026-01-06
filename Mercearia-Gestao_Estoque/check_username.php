<?php
require 'db.php';
header('Content-Type: application/json');

if (isset($_GET['username'])) {
    $username = $_GET['username'];
    
    $stmt = $mysqli->prepare("SELECT id FROM usuarios WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $stmt->store_result();
    
    echo json_encode(['available' => $stmt->num_rows === 0]);
} else {
    echo json_encode(['available' => false]);
}
?>