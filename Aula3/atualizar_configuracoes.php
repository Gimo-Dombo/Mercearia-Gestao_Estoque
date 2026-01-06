<?php
session_start();
include 'db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['usuario_id']) || $_SESSION['nivel_acesso'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Acesso não autorizado']);
    exit();
}

$nome = $mysqli->real_escape_string($_POST['nome_mercearia']);
$telefone = $mysqli->real_escape_string($_POST['telefone']);
$endereco = $mysqli->real_escape_string($_POST['endereco']);
$moeda = $mysqli->real_escape_string($_POST['moeda']);

$query = "UPDATE configuracoes SET 
          nome_mercearia = '$nome',
          telefone = '$telefone',
          endereco = '$endereco',
          moeda = '$moeda' 
          WHERE id = 1";

if ($mysqli->query($query)) {
    // Atualizar sessão
    $result = $mysqli->query("SELECT * FROM configuracoes WHERE id = 1");
    $_SESSION['configuracoes'] = $result->fetch_assoc();
    
    echo json_encode([
        'success' => true,
        'nome_mercearia' => htmlspecialchars($nome)
    ]);
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Erro ao atualizar: ' . $mysqli->error
    ]);
}
?>