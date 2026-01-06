<?php
// Configurações do banco de dados via Ngrok
$host = '0.tcp.ngrok.io'; // Ou o domínio do seu ngrok
$port = '8080'; // Porta fornecida pelo Ngrok
$usuario = 'root';
$senha = '230213jd';
$banco = 'mercearia_estoque';

// Tentativa de conexão
$mysqli = new mysqli($host, $usuario, $senha, $banco, $port);

// Verifica se houve erro na conexão
if ($mysqli->connect_error) {
    die("Erro na conexão: " . $mysqli->connect_error);
}

// Define o charset para utf8
$mysqli->set_charset("utf8");

echo "Conexão via Ngrok bem-sucedida!";

// Suas consultas aqui...

// $mysqli->close();
?>