<?php
// send_recovery.php
require 'db.php';
require 'security.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit();
}

$data = json_decode(file_get_contents('php://input'), true);
$email = sanitizeInput($data['email'] ?? '');

if (empty($email) || !isValidEmail($email)) {
    echo json_encode(['success' => false, 'error' => 'Email inválido']);
    exit();
}

// Verificar se o email existe
$user = findUserByEmail($mysqli, $email);
if (!$user) {
    // Por segurança, retornar sucesso mesmo se email não existir
    echo json_encode(['success' => true]);
    exit();
}

// Gerar token de recuperação
$token = bin2hex(random_bytes(32));
$expires = date('Y-m-d H:i:s', time() + 3600); // 1 hora

// Salvar token no banco
$stmt = $mysqli->prepare("
    INSERT INTO password_resets (email, token, expires_at) 
    VALUES (?, ?, ?)
");
$stmt->bind_param("sss", $email, $token, $expires);
$stmt->execute();
$stmt->close();

// Configurar link de recuperação
$resetLink = "http://" . $_SERVER['HTTP_HOST'] . "/reset_password.php?token=" . $token;

// Enviar email (simulado)
$subject = "Recuperação de Senha - " . ($config['nome_mercearia'] ?? 'Sistema');
$message = "Clique no link para redefinir sua senha: " . $resetLink;
$headers = "From: noreply@" . $_SERVER['HTTP_HOST'];

// Em produção, usar PHPMailer ou similar
// mail($email, $subject, $message, $headers);

// Registrar atividade
logActivity($mysqli, $user['id'], 'PASSWORD_RESET_REQUESTED', 'Solicitação de redefinição de senha');

echo json_encode(['success' => true]);
?>