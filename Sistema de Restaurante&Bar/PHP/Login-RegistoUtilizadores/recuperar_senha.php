<?php
include "../Conexao-e-Acesso-Seguranca/conexao.php";

header("Content-Type: application/json");

if (!isset($_POST['email']) || empty(trim($_POST['email']))) {
    echo json_encode(["mensagem" => "⚠ Informe seu email ou nome de usuário!"]);
    exit;
}

$email = $mysqli->real_escape_string(trim($_POST['email']));

// Verifica se o usuário existe
$sql = "SELECT id, email FROM usuarios WHERE email = '$email' OR nome_usuario = '$email'";
$resultado = $mysqli->query($sql);

if ($resultado->num_rows == 0) {
    echo json_encode(["mensagem" => "❌ Usuário não encontrado!"]);
    exit;
}

// Geração de Token Seguro
$usuario = $resultado->fetch_assoc();
$token = bin2hex(random_bytes(32));

// Atualiza o banco com o token
$sql = "UPDATE usuarios SET token_recuperacao = '$token', token_expira = DATE_ADD(NOW(), INTERVAL 1 HOUR) WHERE id = " . $usuario['id'];
$mysqli->query($sql);

// Envio do email real via SMTP (exemplo)
$assunto = "Recuperação de Senha";
$mensagem = "Clique no link abaixo para redefinir sua senha: \n\n";
$mensagem .= "https://seusite.com/redefinir_senha.php?token=$token\n\n";
$mensagem .= "Esse link expirará em **1 hora**.";

mail($usuario['email'], $assunto, $mensagem, "From: suporte@seusite.com");

echo json_encode(["mensagem" => "✔ Link de recuperação enviado para: " . $usuario['email']]);

$mysqli->close();
?>