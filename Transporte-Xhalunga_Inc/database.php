<?php
$host = "localhost";
$db_name = "transporte";
$username = "root";
$password = "230213jd";

try {
    // Criando a conexão
    $conn = new mysqli($host, $username, $password, $db_name);

    // Verificando se a conexão foi bem-sucedida
    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }

    // Definindo o charset para UTF-8
    $conn->set_charset("utf8");

} catch (Exception $e) {
    // Em caso de erro, exibe uma mensagem amigável e encerra o script
    die("Erro na conexão: " . $e->getMessage());
}

?>
