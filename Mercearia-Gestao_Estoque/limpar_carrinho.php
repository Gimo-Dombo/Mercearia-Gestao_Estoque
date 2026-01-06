<?php
session_start();

// Limpar completamente o carrinho
$_SESSION['carrinho'] = [];

// Redirecionar de volta
header("Location: dashboard_cliente.php");
exit();
?>