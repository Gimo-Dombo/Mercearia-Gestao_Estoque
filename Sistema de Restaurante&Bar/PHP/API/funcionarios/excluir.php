<?php
session_start();
include '../../Conexao-e-Acesso-Seguranca/conexao.php';

if (!isset($_SESSION['usuario_id'])) {
    header("Location:./../../../login.html");
    exit;
}

// Verifica se o ID do funcionário foi passado
if (!isset($_GET['id'])) {
    header("Location: index.php");
    exit;
}

$id = (int)$_GET['id'];
$uid = (int)$_SESSION['usuario_id'];

// Impede que o usuário se exclua
if ($id === $uid) {
    $_SESSION['mensagem'] = ['tipo' => 'erro', 'texto' => 'Você não pode excluir a si mesmo!'];
    header("Location: index.php");
    exit;
}

// Verifica se o funcionário existe
$sql = "SELECT id FROM usuarios WHERE id = $id";
$result = $mysqli->query($sql);

if ($result->num_rows === 0) {
    $_SESSION['mensagem'] = ['tipo' => 'erro', 'texto' => 'Funcionário não encontrado!'];
    header("Location: index.php");
    exit;
}

// Remove mensagens relacionadas ao usuário
$sql = "DELETE FROM mensagens WHERE remetente_id = $id OR destinatario_id = $id";
$mysqli->query($sql);

// Remove posts relacionados ao usuário
$sql = "DELETE FROM posts WHERE usuario_id = $id";
$mysqli->query($sql);

// Executa a exclusão
$sql = "DELETE FROM usuarios WHERE id = $id";
if ($mysqli->query($sql)) {
    $_SESSION['mensagem'] = ['tipo' => 'sucesso', 'texto' => 'Funcionário excluído com sucesso!'];
} else {
    $_SESSION['mensagem'] = ['tipo' => 'erro', 'texto' => 'Erro ao excluir funcionário: ' . $mysqli->error];
}
header("Location: index.php");
exit;
?>