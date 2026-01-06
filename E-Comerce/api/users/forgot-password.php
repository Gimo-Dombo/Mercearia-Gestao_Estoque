<?php
// api/users/forgot-password.php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../config/database.php';

$database = new Database();
$db = $database->getConnection();

$data = json_decode(file_get_contents("php://input"), true);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método não permitido']);
    exit();
}

// Validação
if (empty($data['email'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Email é obrigatório']);
    exit();
}

if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Email inválido']);
    exit();
}

// Buscar usuário pelo email
$stmt = $db->prepare("SELECT id, first_name, email, is_active FROM users WHERE email = ?");
$stmt->bind_param("s", $data['email']);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    // Por segurança, não revelar se o email existe ou não
    echo json_encode([
        'success' => true,
        'message' => 'Se o email existir em nosso sistema, você receberá um link de recuperação.'
    ]);
    exit();
}

$user = $result->fetch_assoc();
$stmt->close();

// Verificar se conta está ativa
if (!$user['is_active']) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Conta desativada. Entre em contato com o suporte.']);
    exit();
}

// Verificar limite de tentativas
$attempts = $this->checkResetAttempts($db, $user['id']);
if ($attempts >= 5) {
    http_response_code(429);
    echo json_encode(['success' => false, 'message' => 'Muitas tentativas. Tente novamente em 1 hora.']);
    exit();
}

// Gerar token de recuperação
$reset_token = bin2hex(random_bytes(32));
$token_hash = password_hash($reset_token, PASSWORD_DEFAULT);
$expires_at = date('Y-m-d H:i:s', strtotime('+1 hour'));

// Salvar token no banco
$token_stmt = $db->prepare("INSERT INTO password_reset_tokens (user_id, token_hash, expires_at, created_at) VALUES (?, ?, ?, NOW())");
$token_stmt->bind_param("iss", $user['id'], $token_hash, $expires_at);
$token_stmt->execute();
$token_stmt->close();

// Registrar tentativa
$this->logResetAttempt($db, $user['id'], $_SERVER['REMOTE_ADDR']);

// Enviar email de recuperação
$this->sendResetEmail($user['email'], $user['first_name'], $reset_token);

echo json_encode([
    'success' => true,
    'message' => 'Se o email existir em nosso sistema, você receberá um link de recuperação.'
]);

// Funções auxiliares
function checkResetAttempts($db, $user_id) {
    $stmt = $db->prepare("
        SELECT COUNT(*) as attempts 
        FROM password_reset_attempts 
        WHERE user_id = ? 
        AND attempted_at > DATE_SUB(NOW(), INTERVAL 1 HOUR)
    ");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    return $row['attempts'];
}

function logResetAttempt($db, $user_id, $ip_address) {
    $stmt = $db->prepare("INSERT INTO password_reset_attempts (user_id, ip_address, attempted_at) VALUES (?, ?, NOW())");
    $stmt->bind_param("is", $user_id, $ip_address);
    $stmt->execute();
    $stmt->close();
}

function sendResetEmail($email, $name, $reset_token) {
    $reset_link = "https://fashionhub.com/reset-password?token=" . urlencode($reset_token);
    
    $subject = "Recuperação de Senha - FashionHub";
    
    $message = '
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background-color: #ff6b6b; color: white; padding: 20px; text-align: center; border-radius: 8px 8px 0 0; }
            .content { background-color: #f9f9f9; padding: 30px; border-radius: 0 0 8px 8px; }
            .button { display: inline-block; background-color: #ff6b6b; color: white; padding: 12px 24px; text-decoration: none; border-radius: 4px; font-weight: bold; }
            .warning { background-color: #fff3cd; border: 1px solid #ffeaa7; padding: 15px; border-radius: 4px; margin: 20px 0; }
            .footer { margin-top: 30px; padding-top: 20px; border-top: 1px solid #ddd; color: #666; font-size: 12px; }
        </style>
    </head>
    <body>
        <div class="container">
            <div class="header">
                <h1>Recuperação de Senha</h1>
            </div>
            <div class="content">
                <h2>Olá, ' . htmlspecialchars($name) . '!</h2>
                <p>Recebemos uma solicitação para redefinir a senha da sua conta FashionHub.</p>
                
                <div class="warning">
                    <p><strong>Importante:</strong> Se você não solicitou esta recuperação, ignore este email.</p>
                </div>
                
                <p>Para redefinir sua senha, clique no botão abaixo:</p>
                <p style="text-align: center; margin: 30px 0;">
                    <a href="' . $reset_link . '" class="button">Redefinir Senha</a>
                </p>
                
                <p>Ou copie e cole este link no seu navegador:</p>
                <p style="background-color: #eee; padding: 10px; border-radius: 4px; word-break: break-all;">
                    ' . $reset_link . '
                </p>
                
                <p><strong>Este link expira em 1 hora.</strong></p>
                
                <p><strong>Dicas de segurança:</strong></p>
                <ul>
                    <li>Nunca compartilhe sua senha</li>
                    <li>Use uma senha forte com letras, números e símbolos</li>
                    <li>Ative a autenticação de dois fatores</li>
                </ul>
                
                <p>Atenciosamente,<br><strong>Equipe FashionHub</strong></p>
            </div>
            <div class="footer">
                <p>© ' . date('Y') . ' FashionHub. Todos os direitos reservados.</p>
                <p>Este email foi enviado para ' . htmlspecialchars($email) . '</p>
                <p><a href="https://fashionhub.com/privacy">Política de Privacidade</a> | <a href="https://fashionhub.com/terms">Termos de Uso</a></p>
            </div>
        </div>
    </body>
    </html>';

    // Headers do email
    $headers = "MIME-Version: 1.0\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
    $headers .= "From: FashionHub Segurança <seguranca@fashionhub.com>\r\n";
    $headers .= "Reply-To: suporte@fashionhub.com\r\n";
    $headers .= "X-Mailer: PHP/" . phpversion();

    // Em produção, usar PHPMailer ou serviço de email
    // mail($email, $subject, $message, $headers);
    
    // Log para desenvolvimento
    error_log("Email de recuperação para {$email}: {$reset_link}");
    
    // Simular envio em desenvolvimento
    if ($_SERVER['HTTP_HOST'] === 'localhost' || $_SERVER['HTTP_HOST'] === '127.0.0.1') {
        file_put_contents("../../logs/emails/{$email}_reset_password.html", $message);
    }
}
?>