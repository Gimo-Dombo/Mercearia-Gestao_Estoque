<?php
include '../../Conexao-e-Acesso-Seguranca/conexao.php';
//require '../../../../acesso.php';

//verificar_acesso(['gerente', 'funcionario-plus']);

if(isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $query = $mysqli->prepare("SELECT id, nome, apelido, email, celular, cargo, bairro FROM usuarios WHERE id = ?");
    $query->bind_param('i', $id);
    $query->execute();
    $result = $query->get_result();
    
    if($result->num_rows > 0) {
        $funcionario = $result->fetch_assoc();
        header('Content-Type: application/json');
        echo json_encode($funcionario);
    } else {
        http_response_code(404);
        echo json_encode(['error' => 'Funcionário não encontrado']);
    }
} else {
    http_response_code(400);
    echo json_encode(['error' => 'ID não fornecido']);
}
?>