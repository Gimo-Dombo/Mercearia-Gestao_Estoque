<?php
include '../../Conexao-e-Acesso-Seguranca/conexao.php';

header('Content-Type: application/json');

// Verificar se o parâmetro tipo foi enviado
if (!isset($_GET['tipo'])) {
    http_response_code(400);
    echo json_encode(['erro' => 'Parâmetro "tipo" não especificado']);
    exit;
}

$tipo = $_GET['tipo'];

// Validar o tipo de cardápio
if (!in_array($tipo, ['dia', 'bar'])) {
    http_response_code(400);
    echo json_encode(['erro' => 'Tipo de cardápio inválido']);
    exit;
}

try {
    // Consultar itens do cardápio conforme o tipo especificado
    if ($tipo === 'dia') {
        $query = "SELECT id, nome, preco, descricao FROM cardapio_dia WHERE ativo = 1 AND disponivel = 1 ORDER BY nome";
    } else {
        $query = "SELECT id, nome, preco, descricao FROM cardapio_bar WHERE ativo = 1 ORDER BY nome";
    }
    
    $resultado = $mysqli->query($query);
    
    if (!$resultado) {
        throw new Exception("Erro ao consultar itens do cardápio: " . $mysqli->error);
    }
    
    $itens = [];
    while ($item = $resultado->fetch_assoc()) {
        $itens[] = [
            'id' => (int)$item['id'],
            'nome' => $item['nome'],
            'preco' => (float)$item['preco'],
            'descricao' => $item['descricao'] ?: 'Sem descrição'
        ];
    }
    
    echo json_encode($itens);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['erro' => $e->getMessage()]);
}