<?php
$mysqli = new mysqli("localhost", "root", "230213jd", "restaurante");

if ($mysqli->connect_error) {
    die("Erro de conexão: " . $mysqli->connect_error);
}
?>
