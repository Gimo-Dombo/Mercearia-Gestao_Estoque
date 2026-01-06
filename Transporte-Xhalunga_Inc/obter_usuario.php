<?php
session_start();
include 'database.php';

// Verificar se o usuário está autenticado como admin
if (!isset($_SESSION['tipo_usuario']) || $_SESSION['tipo_usuario'] !== 'admin') {
    header('HTTP/1.1 403 Forbidden');
    exit();
}

if (!isset($_GET['id'])) {
    header('HTTP/1.1 400 Bad Request');
    exit();
}

$user_id = intval($_GET['id']);
$query = "SELECT id, nome, email, tipo_usuario FROM usuarios WHERE id = $user_id";
$result = mysqli_query($conn, $query);

if ($result && mysqli_num_rows($result) > 0) {
    $usuario = mysqli_fetch_assoc($result);
    header('Content-Type: application/json');
    echo json_encode($usuario);
} else {
    header('HTTP/1.1 404 Not Found');
}
?>