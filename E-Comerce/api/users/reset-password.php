<?php
// api/users/reset-password.php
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
if (empty($data['token']) || empty($data['password']) || empty($data['confirm_password'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Token, senha e confirmação são obrigatórios']);
    exit();
}

if ($data['password'] !== $data['confirm_password']) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'As senhas não coincidem']);
    exit();
}

if (strlen($data['password']) < 8) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Senha deve ter pelo menos 8 caracteres']);
    exit();
}

// Validar força da senha
if (!preg_match('/[A-Z]/', $data['password'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Senha deve conter pelo menos uma letra maiúscula']);
    exit();
}

if (!preg_match('/[a-z]/', $data['password'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Senha deve conter pelo menos uma letra minúscula']);
    exit();
}

if (!preg_match('/[0-9]/', $data['password'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Senha deve conter pelo menos um número']);
    exit();
}

// Buscar token válido
$stmt = $db->prepare("
    SELECT prt.*, u.id as user_id, u.email, u.first_name 
    FROM password_reset_tokens prt
    JOIN users u ON prt.user_id = u.id
    WHERE prt.expires_at > NOW() 
    AND prt.used = 0
    ORDER BY prt.created_at DESC
");

$stmt->execute();
$result = $stmt->get_result();
$valid_token = null;
$user = null;

while ($row = $result->fetch_assoc()) {
    if (password_verify($data['token'], $row['token_hash'])) {
        $valid_token = $row;
        $user = [
            'id' => $row['user_id'],
            'email' => $row['email'],
            'first_name' => $row['first_name']
        ];
        break;
    }
}

$stmt->close();

if (!$valid_token) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Token inválido ou expirado']);
    exit();
}

// Verificar se não é senha recente
if ($this->isRecentPassword($db, $user['id'], $data['password'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Você já usou esta senha recentemente. Escolha uma nova senha.']);
    exit();
}

// Hash da nova senha
$password_hash = password_hash($data['password'], PASSWORD_DEFAULT);

// Iniciar transação
$db->begin_transaction();

try {
    // Atualizar senha do usuário
    $update_stmt = $db->prepare("UPDATE users SET password_hash = ?, password_changed_at = NOW(), login_attempts = 0 WHERE id = ?");
    $update_stmt->bind_param("si", $password_hash, $user['id']);
    
    if (!$update_stmt->execute()) {
        throw new Exception('Erro ao atualizar senha');
    }
    $update_stmt->close();
    
    // Marcar token como usado
    $token_stmt = $db->prepare("UPDATE password_reset_tokens SET used = 1, used_at = NOW() WHERE id = ?");
    $token_stmt->bind_param("i", $valid_token['id']);
    $token_stmt->execute();
    $token_stmt->close();
    
    // Invalidar todas as sessões do usuário (logout de todos os dispositivos)
    $session_stmt = $db->prepare("DELETE FROM user_sessions WHERE user_id = ?");
    $session_stmt->bind_param("i", $user['id']);
    $session_stmt->execute();
    $session_stmt->close();
    
    // Limpar tokens 2FA
    $twofa_stmt = $db->prepare("DELETE FROM two_factor_tokens WHERE user_id = ?");
    $twofa_stmt->bind_param("i", $user['id']);
    $twofa_stmt->execute();
    $twofa_stmt->close();
    
    // Registrar alteração de senha
    $history_stmt = $db->prepare("INSERT INTO password_history (user_id, password_hash, changed_at) VALUES (?, ?, NOW())");
    $history_stmt->bind_param("is", $user['id'], $password_hash);
    $history_stmt->execute();
    $history_stmt->close();
    
    // Manter apenas as últimas 5 senhas
    $cleanup_stmt = $db->prepare("
        DELETE FROM password_history 
        WHERE user_id = ? 
        AND id NOT IN (
            SELECT id FROM (
                SELECT id FROM password_history 
                WHERE user_id = ? 
                ORDER BY changed_at DESC 
                LIMIT 5
            ) as latest
        )
    ");
    $cleanup_stmt->bind_param("ii", $user['id'], $user['id']);
    $cleanup_stmt->execute();
    $cleanup_stmt->close();
    
    // Registrar atividade
    $activity_stmt = $db->prepare("INSERT INTO activity_logs (user_id, action, ip_address, user_agent, created_at) VALUES (?, 'password_reset', ?, ?, NOW())");
    $ip_address = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
    $activity_stmt->bind_param("iss", $user['id'], $ip_address, $user_agent);
    $activity_stmt->execute();
    $activity_stmt->close();
    
    // Enviar email de confirmação
    $this->sendPasswordChangedEmail($user['email'], $user['first_name']);
    
    // Commit
    $db->commit();
    
    echo json_encode([
        'success' => true,
        'message' => 'Senha redefinida com sucesso! Você já pode fazer login com sua nova senha.'
    ]);
    
} catch (Exception $e) {
    $db->rollback();
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erro ao redefinir senha: ' . $e->getMessage()]);
}

// Funções auxiliares
function isRecentPassword($db, $user_id, $new_password) {
    // Buscar últimas 5 senhas
    $stmt = $db->prepare("
        SELECT password_hash 
        FROM password_history 
        WHERE user_id = ? 
        ORDER BY changed_at DESC 
        LIMIT 5
    ");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        if (password_verify($new_password, $row['password_hash'])) {
            $stmt->close();
            return true;
        }
    }
    
    $stmt->close();
    return false;
}

function sendPasswordChangedEmail($email, $name) {
    $login_link = "https://fashionhub.com/login";
    $security_link = "https://fashionhub.com/security";
    
    $subject = "Senha Alterada com Sucesso - FashionHub";
    
    $message = '
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background-color: #06d6a0; color: white; padding: 20px; text-align: center; border-radius: 8px 8px 0 0; }
            .content { background-color: #f9f9f9; padding: 30px; border-radius: 0 0 8px 8px; }
            .button { display: inline-block; background-color: #06d6a0; color: white; padding: 12px 24px; text-decoration: none; border-radius: 4px; font-weight: bold; }
            .warning { background-color: #fff3cd; border: 1px solid #ffeaa7; padding: 15px; border-radius: 4px; margin: 20px 0; }
            .footer { margin-top: 30px; padding-top: 20px; border-top: 1px solid #ddd; color: #666; font-size: 12px; }
        </style>
    </head>
    <body>
        <div class="container">
            <div class="header">
                <h1>Senha Alterada com Sucesso!</h1>
            </div>
            <div class="content">
                <h2>Olá, ' . htmlspecialchars($name) . '!</h2>
                <p>Sua senha foi alterada com sucesso em ' . date('d/m/Y \à\s H:i') . '.</p>
                
                <div class="warning">
                    <h3>⚠️ Aviso de Segurança</h3>
                    <p>Se você não realizou esta alteração, entre em contato imediatamente com nosso suporte.</p>
                </div>
                
                <p>Para fazer login com sua nova senha, clique no botão abaixo:</p>
                <p style="text-align: center; margin: 30px 0;">
                    <a href="' . $login_link . '" class="button">Fazer Login</a>
                </p>
                
                <p><strong>O que aconteceu:</strong></p>
                <ul>
                    <li>Sua senha foi alterada com sucesso</li>
                    <li>Todas as suas sessões foram encerradas (logout em todos os dispositivos)</li>
                    <li>Você precisará fazer login novamente em todos os dispositivos</li>
                </ul>
                
                <p><strong>Dicas de segurança:</strong></p>
                <ul>
                    <li>Nunca compartilhe sua senha com ninguém</li>
                    <li>Use senhas diferentes para cada serviço</li>
                    <li>Ative a autenticação de dois fatores para maior segurança</li>
                    <li>Verifique regularmente suas atividades de conta</li>
                </ul>
                
                <p style="text-align: center;">
                    <a href="' . $security_link . '" style="color: #06d6a0; text-decoration: none;">
                        <strong>↗️ Verificar Configurações de Segurança</strong>
                    </a>
                </p>
                
                <p>Atenciosamente,<br><strong>Equipe FashionHub - Segurança</strong></p>
            </div>
            <div class="footer">
                <p>© ' . date('Y') . ' FashionHub. Todos os direitos reservados.</p>
                <p>Este email foi enviado para ' . htmlspecialchars($email) . '</p>
                <p><a href="https://fashionhub.com/security">Central de Segurança</a> | <a href="https://fashionhub.com/support">Suporte</a></p>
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

    // Em produção, usar PHPMailer
    // mail($email, $subject, $message, $headers);
    
    error_log("Email de confirmação de alteração de senha para {$email}");
    
    // Simular envio em desenvolvimento
    if ($_SERVER['HTTP_HOST'] === 'localhost' || $_SERVER['HTTP_HOST'] === '127.0.0.1') {
        file_put_contents("../../logs/emails/{$email}_password_changed.html", $message);
    }
}
?>