<?php
include '../../Conexao-e-Acesso-Seguranca/conexao.php';
require '../../../../acesso.php';
require '../../../../funcoes_logs.php';

verificar_acesso(['gerente', 'funcionario-plus']);

header('Content-Type: application/json');

if(isset($_POST['excluir_funcionario']) && isset($_POST['id'])) {
    $id = (int)$_POST['id'];
    $uid = (int)$_SESSION['usuario_id'];
    
    // Verificar se não está tentando se auto-excluir
    if($id === $uid) {
        echo json_encode(['success' => false, 'message' => 'Você não pode se auto-excluir!']);
        exit;
    }
    
    // Verificar se o funcionário existe
    $check = $mysqli->query("SELECT id FROM usuarios WHERE id = $id");
    if($check->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'Funcionário não encontrado!']);
        exit;
    }
    
    // Excluir o funcionário
    if($mysqli->query("DELETE FROM usuarios WHERE id = $id")) {
        registrarLog($mysqli, $uid, "Excluiu o funcionário ID $id");
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Erro ao excluir no banco de dados']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Requisição inválida!']);
}
?>