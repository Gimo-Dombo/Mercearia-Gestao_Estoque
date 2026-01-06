<?php
// Configurações do banco de dados
define('DB_HOST', 'localhost');
define('DB_USER', 'mercearia_user');
define('DB_PASS', '230213jd');
define('DB_NAME', 'mercearia_db');
define('DB_CHARSET', 'utf8mb4');

// Tentar conexão
try {
    $mysqli = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    
    if ($mysqli->connect_error) {
        throw new Exception("Erro de conexão: " . $mysqli->connect_error);
    }
    
    // Definir charset
    if (!$mysqli->set_charset(DB_CHARSET)) {
        throw new Exception("Erro ao definir charset: " . $mysqli->error);
    }
    
    // Configurar timezone para o banco de dados
    $mysqli->query("SET time_zone = '+02:00'");
    
} catch (Exception $e) {
    // Registrar erro em arquivo de log
    error_log($e->getMessage());
    
    // Exibir mensagem amigável em produção
    if (defined('ENVIRONMENT') && ENVIRONMENT === 'production') {
        die("Estamos enfrentando problemas técnicos. Por favor, tente novamente mais tarde.");
    } else {
        die($e->getMessage());
    }
}

// Função para fechar conexão automaticamente no final do script
register_shutdown_function(function() use ($mysqli) {
    if (isset($mysqli) && $mysqli instanceof mysqli) {
        $mysqli->close();
    }
});
?>