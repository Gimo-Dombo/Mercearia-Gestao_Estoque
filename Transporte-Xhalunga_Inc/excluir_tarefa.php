<?php
include 'database.php';
session_start();

/* if ($_SESSION['tipo_usuario'] !== 'admin') {
    header('Location: login22.php');
    exit();
}
    */

$tarefaId = $_GET['id'];
$sqlDelete = "DELETE FROM tarefas WHERE id = '$tarefaId'";

if (mysqli_query($conn, $sqlDelete)) {
    echo "Tarefa excluída com sucesso!";
    header('Location: tarefas2.php');
} else {
    echo "Erro ao excluir tarefa.";
}
?>