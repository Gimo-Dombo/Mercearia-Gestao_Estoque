<?php
session_start();
include '../../Conexao-e-Acesso-Seguranca/conexao.php';
//require '../../../../acesso.php';
//require '../../../../funcoes_logs.php';

// Verificar se o usuário tem permissão (gerente ou funcionário-plus)
//verificar_acesso(['gerente', 'funcionario-plus']);

// Verificar se a requisição é POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405); // Método não permitido
    echo json_encode(['status' => 'erro', 'mensagem' => 'Método não permitido']);
    exit;
}

// Verificar se os dados necessários foram enviados
if (!isset($_POST['id_funcionario']) || !isset($_POST['modo_plus'])) {
    http_response_code(400); // Requisição inválida
    echo json_encode(['status' => 'erro', 'mensagem' => 'Dados incompletos']);
    exit;
}

// Obter dados do usuário logado
$uid = (int)$_SESSION['usuario_id'];
$id_funcionario = (int)$_POST['id_funcionario'];
$modo_plus = (int)$_POST['modo_plus'];

// Validar o valor do modo_plus (deve ser 0 ou 1)
if ($modo_plus !== 0 && $modo_plus !== 1) {
    http_response_code(400); // Requisição inválida
    echo json_encode(['status' => 'erro', 'mensagem' => 'Valor inválido para modo_plus']);
    exit;
}

// Verificar se o usuário logado tem permissão para modificar este funcionário
try {
    // Verificar se o funcionário existe e não é gerente ou patrão
    $query = $mysqli->prepare("SELECT cargo FROM usuarios WHERE id = ?");
    $query->bind_param('i', $id_funcionario);
    $query->execute();
    $result = $query->get_result();
    
    if ($result->num_rows === 0) {
        http_response_code(404); // Não encontrado
        echo json_encode(['status' => 'erro', 'mensagem' => 'Funcionário não encontrado']);
        exit;
    }
    
    $funcionario = $result->fetch_assoc();
    
    // Verificar se o cargo do funcionário pode ser modificado
    if (in_array($funcionario['cargo'], ['gerente', 'patrao'])) {
        http_response_code(403); // Proibido
        echo json_encode(['status' => 'erro', 'mensagem' => 'Não é permitido modificar este usuário']);
        exit;
    }
    
    // Atualizar o modo_plus do funcionário
    $query = $mysqli->prepare("UPDATE usuarios SET modo_plus = ? WHERE id = ?");
    $query->bind_param('ii', $modo_plus, $id_funcionario);
    
    if ($query->execute()) {
        // Registrar a ação no log
        $acao = $modo_plus ? "Ativou modo plus para funcionário ID $id_funcionario" : "Desativou modo plus para funcionário ID $id_funcionario";
        registrarLog($mysqli, $uid, $acao);
        
        echo json_encode(['status' => 'sucesso']);
    } else {
        http_response_code(500); // Erro interno do servidor
        echo json_encode(['status' => 'erro', 'mensagem' => 'Erro ao atualizar status']);
    }
} catch (Exception $e) {
    http_response_code(500); // Erro interno do servidor
    error_log("Erro ao atualizar status do funcionário: " . $e->getMessage());
    echo json_encode(['status' => 'erro', 'mensagem' => 'Erro interno do servidor']);
}