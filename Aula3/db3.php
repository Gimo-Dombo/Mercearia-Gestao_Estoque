<?php
// Configurações do banco de dados
$host = 'localhost';
$usuario = 'root';
$senha = '230213jd';
$banco = 'mercearia_estoque';

// Tentativa de conexão
$mysqli = new mysqli($host, $usuario, $senha, $banco);

// Verifica se houve erro na conexão
if ($mysqli->connect_error) {
    die("Erro na conexão: " . $mysqli->connect_error);
}

// Define o charset para utf8 (recomendado)
$mysqli->set_charset("utf8");



// Definindo constantes para uso no backup
define('DB_HOST', $host);
define('DB_USER', $usuario);
define('DB_PASS', $senha);
define('DB_NAME', $banco);

// Mensagem de sucesso (opcional - remova em produção)
echo "Conexão bem-sucedida!";

// Agora você pode executar suas consultas aqui...

// Fechar conexão quando não for mais necessária
// $mysqli->close();
?>