<?php
session_start();
include '../../Conexao-e-Acesso-Seguranca/conexao.php';
require '../../Conexao-e-Acesso-Seguranca/acesso.php';
require '../../Conexao-e-Acesso-Seguranca/funcoes_logs.php';

// Verificar se o usuário tem permissão (gerente ou funcionário-plus)
verificar_acesso(['gerente', 'funcionario-plus']);

// Verificar se a requisição é POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ./../funcionarios/funcionarios.php?erro=Método não permitido");
    exit;
}

// Adicione esta parte no início do arquivo, após as verificações de acesso
if(isset($_POST['editar_funcionario'])) {
    $id = (int)$_POST['id'];
    $nome = $mysqli->real_escape_string($_POST['nome']);
    $apelido = $mysqli->real_escape_string($_POST['apelido'] ?? '');
    $email = $mysqli->real_escape_string($_POST['email']);
    $celular = $mysqli->real_escape_string($_POST['celular']);
    $cargo = $mysqli->real_escape_string($_POST['cargo']);
    $bairro = $mysqli->real_escape_string($_POST['bairro']);

    $query = $mysqli->prepare("UPDATE usuarios SET 
        nome = ?, 
        apelido = ?, 
        email = ?, 
        celular = ?, 
        cargo = ?, 
        bairro = ? 
        WHERE id = ?");
    
    $query->bind_param('ssssssi', $nome, $apelido, $email, $celular, $cargo, $bairro, $id);
    
    if($query->execute()) {
        registrarLog($mysqli, $_SESSION['usuario_id'], "Editou dados do funcionário ID $id");
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Erro ao atualizar no banco de dados']);
    }
    exit;
}

// Obter dados do usuário logado
$uid = (int)$_SESSION['usuario_id'];

// Validar e sanitizar os dados do formulário
$nome = filter_input(INPUT_POST, 'nome', FILTER_SANITIZE_STRING);
$apelido = filter_input(INPUT_POST, 'apelido', FILTER_SANITIZE_STRING);
$nome_utilizador = filter_input(INPUT_POST, 'nome_utilizador', FILTER_SANITIZE_STRING);
$email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
$data_nascimento = filter_input(INPUT_POST, 'data_nascimento', FILTER_SANITIZE_STRING);
$celular = filter_input(INPUT_POST, 'celular', FILTER_SANITIZE_STRING);
$cargo = filter_input(INPUT_POST, 'cargo', FILTER_SANITIZE_STRING);
$bairro = filter_input(INPUT_POST, 'bairro', FILTER_SANITIZE_STRING);
$contrato = filter_input(INPUT_POST, 'contrato', FILTER_SANITIZE_STRING);
$outros_contrato = filter_input(INPUT_POST, 'outros_contrato', FILTER_SANITIZE_STRING);
$senha = $_POST['senha']; // Não sanitizar a senha para não alterar caracteres

// Validar campos obrigatórios
if (empty($nome) || empty($nome_utilizador) || empty($email) || empty($data_nascimento) || 
    empty($celular) || empty($cargo) || empty($bairro) || empty($contrato) || empty($senha)) {
    header("Location: ./../funcionarios/funcionarios.php?erro=Preencha todos os campos obrigatórios");
    exit;
}

// Validar formato do email
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    header("Location: ./../funcionarios/funcionarios.php?erro=Email inválido");
    exit;
}

// Validar formato do celular (9 dígitos)
if (!preg_match('/^[0-9]{9}$/', $celular)) {
    header("Location: ../funcionarios.php?erro=Celular deve conter 9 dígitos");
    exit;
}

// Validar comprimento da senha
if (strlen($senha) < 6) {
    header("Location: ../funcionarios.php?erro=A senha deve ter pelo menos 6 caracteres");
    exit;
}

// Se o contrato for "outros", validar o campo outros_contrato
if ($contrato === 'outros' && empty($outros_contrato)) {
    header("Location: ./../funcionarios/funcionarios.php?erro=Especifique o tipo de contrato");
    exit;
}

// Verificar se o nome de usuário já existe
try {
    $query = $mysqli->prepare("SELECT id FROM usuarios WHERE nome_utilizador = ?");
    $query->bind_param('s', $nome_utilizador);
    $query->execute();
    $result = $query->get_result();
    
    if ($result->num_rows > 0) {
        header("Location: ./../funcionarios/funcionarios.php?erro=Nome de usuário já em uso");
        exit;
    }
    
    // Verificar se o email já existe
    $query = $mysqli->prepare("SELECT id FROM usuarios WHERE email = ?");
    $query->bind_param('s', $email);
    $query->execute();
    $result = $query->get_result();
    
    if ($result->num_rows > 0) {
        header("Location: ./../funcionarios/funcionarios.php?erro=Email já cadastrado");
        exit;
    }
    
    // Hash da senha
    $senha_hash = password_hash($senha, PASSWORD_DEFAULT);
    
    // Se contrato for "outros", usar o valor do campo outros_contrato
    $contrato_final = ($contrato === 'outros') ? $outros_contrato : $contrato;
    
    // Inserir novo funcionário no banco de dados
    $query = $mysqli->prepare("INSERT INTO usuarios 
        (nome, apelido, nome_utilizador, email, senha, data_nascimento, celular, bairro, cargo, contrato, outros_contrato, data_cadastro) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
    
    $query->bind_param('sssssssssss', 
        $nome, 
        $apelido, 
        $nome_utilizador, 
        $email, 
        $senha_hash, 
        $data_nascimento, 
        $celular, 
        $bairro, 
        $cargo, 
        $contrato, 
        $outros_contrato
    );
    
    if ($query->execute()) {
        $novo_funcionario_id = $mysqli->insert_id;
        
        // Registrar a ação no log
        registrarLog($mysqli, $uid, "Cadastrou novo funcionário: " . $nome . " (ID: " . $novo_funcionario_id . ")");
        
        header("Location: ./../funcionarios/funcionarios.php?sucesso=Funcionário cadastrado com sucesso");
    } else {
        header("Location: ./../funcionarios/funcionarios.php?erro=Erro ao cadastrar funcionário");
    }
} catch (Exception $e) {
    error_log("Erro ao cadastrar funcionário: " . $e->getMessage());
    header("Location: ./../funcionarios/funcionarios.php?erro=Erro interno ao cadastrar funcionário");
}