<?php
include '../Conexao-e-Acesso-Seguranca/conexao.php';

header("Content-Type: application/json");

// Sanitiza entradas obrigatórias
$nome            = isset($_POST['nome'])            ? $mysqli->real_escape_string(trim($_POST['nome']))             : '';
$usuario         = isset($_POST['usuario'])         ? $mysqli->real_escape_string(trim($_POST['usuario']))          : '';
$email           = isset($_POST['email'])           ? $mysqli->real_escape_string(trim($_POST['email']))            : '';
$senhaRaw        = $_POST['senha'] ?? '';
$cargo           = isset($_POST['cargo'])           ? $mysqli->real_escape_string($_POST['cargo'])                 : '';
$modoG           = (isset($_POST['modo_gerente']) && $_POST['modo_gerente']=='1') ? 1 : 0;

// Sanitiza entradas opcionais
$data_nascimento = isset($_POST['data_nascimento']) ? $mysqli->real_escape_string(trim($_POST['data_nascimento'])) : '';
$bairro          = isset($_POST['bairro'])          ? $mysqli->real_escape_string(trim($_POST['bairro']))          : '';
$celular         = isset($_POST['celular'])         ? $mysqli->real_escape_string(trim($_POST['celular']))         : '';
$nuit            = isset($_POST['nuit'])            ? $mysqli->real_escape_string(trim($_POST['nuit']))            : '';
$cartao_saude    = isset($_POST['cartao_saude'])    ? $mysqli->real_escape_string(trim($_POST['cartao_saude']))    : '';

// Definir salário base com base no cargo
$salario_base = match ($cargo) {
    'administrador' => 38800,
    'gerente' => 17800,
    'funcionario-plus' => 15500,
    'funcionario-interacao' => 12200,
    'funcionario-balcao' => 14100,
    default => 8500, // Outros cargos
};

// Validação básica de obrigatórios
if ($nome === '' || $usuario === '' || $email === '' || $senhaRaw === '' || $cargo === '') {
    echo json_encode(["sucesso" => false, "mensagem" => "⚠ Todos os campos obrigatórios devem ser preenchidos."]);
    exit;
}

// Hash da senha
$senha = password_hash($senhaRaw, PASSWORD_DEFAULT);

// Prepara e executa o INSERT
$sql = "
  INSERT INTO usuarios 
    (nome, usuario, email, data_nascimento, bairro, celular, nuit, cartao_saude, senha, cargo, modo_gerente, salario_base)
  VALUES
    ('$nome', '$usuario', '$email', '$data_nascimento', '$bairro', '$celular', '$nuit', '$cartao_saude', '$senha', '$cargo', $modoG, '$salario_base')
";

if ($mysqli->query($sql)) {
    echo json_encode(["sucesso" => true, "mensagem" => "✔ Usuário cadastrado com sucesso!"]);
} else {
    echo json_encode(["sucesso" => false, "mensagem" => "❌ Erro ao cadastrar usuário: " . $mysqli->error]);
}

$mysqli->close();
?>