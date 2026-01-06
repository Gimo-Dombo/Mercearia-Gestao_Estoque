<?php
// Verifica se as constantes já foram definidas
if (!defined('DB_HOST')) {
    define('DB_HOST', 'localhost');
}

if (!defined('DB_USER')) {
    define('DB_USER', 'root');
}

if (!defined('DB_PASS')) {
    define('DB_PASS', '230213jd');
}

if (!defined('DB_NAME')) {
    define('DB_NAME', 'mercearia_estoque');
}

// Conexão com o banco de dados
try {
    $mysqli = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    
    if ($mysqli->connect_error) {
        throw new Exception("Erro na conexão: " . $mysqli->connect_error);
    }
    
    $mysqli->set_charset("utf8");
    
} catch (Exception $e) {
    die("Erro de banco de dados: " . $e->getMessage());
}


// Criar tabela de configurações se não existir
$mysqli->query("
CREATE TABLE IF NOT EXISTS configuracoes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome_mercearia VARCHAR(100) NOT NULL DEFAULT 'Mercearia Excelência',
    telefone VARCHAR(20),
    endereco TEXT,
    moeda VARCHAR(3) DEFAULT 'MZN',
    data_atualizacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)");

// Inserir configuração padrão se a tabela estiver vazia
$result = $mysqli->query("SELECT COUNT(*) as total FROM configuracoes");
$row = $result->fetch_assoc();
if ($row['total'] == 0) {
    $mysqli->query("
    INSERT INTO configuracoes (nome_mercearia, telefone, endereco) 
    VALUES ('Mercearia Excelência', '+258 84 123 4567', 'Av. 25 de Setembro, nº 1234, Maputo')");
}

?>