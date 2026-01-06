<?php
// desativar_produto.php
session_start();
require 'db.php';

/*
if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit();
}
*/

if (!isset($_GET['id'])) {
    header("Location: listar_produtos.php");
    exit();
}

$id = intval($_GET['id']);

// Atualizar o status do produto para inativo
$sql = "UPDATE produtos_itens SET ativo = FALSE WHERE id = ?";
$stmt = $mysqli->prepare($sql);
$stmt->bind_param("i", $id);

if ($stmt->execute()) {
    $_SESSION['mensagem'] = [
        'tipo' => 'success',
        'texto' => 'Produto desativado com sucesso!'
    ];
} else {
    $_SESSION['mensagem'] = [
        'tipo' => 'danger',
        'texto' => 'Erro ao desativar produto: ' . $mysqli->error
    ];
}

header("Location: listar_produtos.php");
exit();
?>