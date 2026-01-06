<?php
session_start();
include 'database.php';

// Verificar se o usuário está autenticado
if (!isset($_SESSION['tipo_usuario']) || ($_SESSION['tipo_usuario'] !== 'proprietario' && $_SESSION['tipo_usuario'] !== 'admin')) {
    header('HTTP/1.1 403 Forbidden');
    exit();
}

if (!isset($_GET['id'])) {
    header('HTTP/1.1 400 Bad Request');
    exit();
}

$veiculo_id = intval($_GET['id']);
$usuario_id = $_SESSION['usuario_id'];
$tipo_usuario = $_SESSION['tipo_usuario'];

// Verificar permissões
if ($tipo_usuario === 'proprietario') {
    $query = "SELECT * FROM viaturas WHERE id = $veiculo_id AND proprietario_id = $usuario_id";
} else {
    $query = "SELECT * FROM viaturas WHERE id = $veiculo_id";
}

$result = mysqli_query($conn, $query);

if ($result && mysqli_num_rows($result) > 0) {
    $veiculo = mysqli_fetch_assoc($result);
    header('Content-Type: application/json');
    echo json_encode($veiculo);
} else {
    header('HTTP/1.1 404 Not Found');
}
?>