<?php
// api/users/register.php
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

// Validação dos dados
$errors = [];

// Nome
if (empty($data['first_name'])) {
    $errors['first_name'] = 'Primeiro nome é obrigatório';
} elseif (strlen($data['first_name']) < 2) {
    $errors['first_name'] = 'Nome muito curto';
} elseif (strlen($data['first_name']) > 50) {
    $errors['first_name'] = 'Nome muito longo';
}

if (empty($data['last_name'])) {
    $errors['last_name'] = 'Sobrenome é obrigatório';
} elseif (strlen($data['last_name']) < 2) {
    $errors['last_name'] = 'Sobrenome muito curto';
} elseif (strlen($data['last_name']) > 50) {
    $errors['last_name'] = 'Sobrenome muito longo';
}

// Email
if (empty($data['email'])) {
    $errors['email'] = 'Email é obrigatório';
} elseif (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
    $errors['email'] = 'Email inválido';
} elseif (strlen($data['email']) > 100) {
    $errors['email'] = 'Email muito longo';
} else {
    // Verificar se email já existe
    $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->bind_param("s", $data['email']);
    $stmt->execute();
    $stmt->store_result();
    if ($stmt->num_rows > 0) {
        $errors['email'] = 'Email já cadastrado';
    }
    $stmt->close();
}

// Telefone
if (empty($data['phone'])) {
    $errors['phone'] = 'Telefone é obrigatório';
} elseif (!preg_match('/^\+?[\d\s-]{10,}$/', $data['phone'])) {
    $errors['phone'] = 'Telefone inválido';
}

// Senha
if (empty($data['password'])) {
    $errors['password'] = 'Senha é obrigatória';
} elseif (strlen($data['password']) < 8) {
    $errors['password'] = 'Senha deve ter pelo menos 8 caracteres';
} elseif (!preg_match('/[A-Z]/', $data['password'])) {
    $errors['password'] = 'Senha deve conter pelo menos uma letra maiúscula';
} elseif (!preg_match('/[a-z]/', $data['password'])) {
    $errors['password'] = 'Senha deve conter pelo menos uma letra minúscula';
} elseif (!preg_match('/[0-9]/', $data['password'])) {
    $errors['password'] = 'Senha deve conter pelo menos um número';
}

if ($data['password'] !== $data['confirm_password']) {
    $errors['confirm_password'] = 'As senhas não coincidem';
}

// Termos
if (empty($data['accept_terms'])) {
    $errors['accept_terms'] = 'Você deve aceitar os termos e condições';
}

// Se houver erros, retornar
if (!empty($errors)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Erro de validação', 'errors' => $errors]);
    exit();
}

// Gerar token de verificação
$verification_token = bin2hex(random_bytes(32));
$verification_expires = date('Y-m-d H:i:s', strtotime('+24 hours'));

// Hash da senha
$password_hash = password_hash($data['password'], PASSWORD_DEFAULT);

// Iniciar transação
$db->begin_transaction();

try {
    // Inserir usuário no banco de dados
    $stmt = $db->prepare("INSERT INTO users (first_name, last_name, email, phone, password_hash, verification_token, verification_expires, user_type, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, 'customer', NOW())");

    $stmt->bind_param("sssssss", 
        $data['first_name'],
        $data['last_name'],
        $data['email'],
        $data['phone'],
        $password_hash,
        $verification_token,
        $verification_expires
    );

    if (!$stmt->execute()) {
        throw new Exception('Erro ao criar usuário: ' . $db->error);
    }

    $user_id = $stmt->insert_id;
    $stmt->close();

    // Criar perfil do usuário
    $profile_stmt = $db->prepare("INSERT INTO user_profiles (user_id, preferences, created_at) VALUES (?, ?, NOW())");
    $preferences = json_encode([
        'email_notifications' => true,
        'push_notifications' => true,
        'marketing_emails' => !empty($data['marketing_opt_in'])
    ]);
    $profile_stmt->bind_param("is", $user_id, $preferences);
    $profile_stmt->execute();
    $profile_stmt->close();

    // Criar diretório para uploads do usuário
    $upload_dir = "../../assets/uploads/users/{$user_id}";
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0777, true);
        mkdir("{$upload_dir}/avatar", 0777, true);
        mkdir("{$upload_dir}/documents", 0777, true);
    }

    // Registrar atividade
    $activity_stmt = $db->prepare("INSERT INTO activity_logs (user_id, action, entity_type, entity_id, ip_address, user_agent, created_at) VALUES (?, 'user_registered', 'user', ?, ?, ?, NOW())");
    $ip_address = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
    $activity_stmt->bind_param("iiss", $user_id, $user_id, $ip_address, $user_agent);
    $activity_stmt->execute();
    $activity_stmt->close();

    // Se opt-in para marketing, adicionar à lista
    if (!empty($data['marketing_opt_in'])) {
        $marketing_stmt = $db->prepare("INSERT INTO marketing_subscriptions (user_id, email, subscribed, subscribed_at) VALUES (?, ?, 1, NOW())");
        $marketing_stmt->bind_param("is", $user_id, $data['email']);
        $marketing_stmt->execute();
        $marketing_stmt->close();
    }

    // Enviar email de boas-vindas
    $this->sendWelcomeEmail($data['email'], $data['first_name'], $verification_token);

    // Gerar token JWT para login automático após verificação
    $token_payload = [
        'user_id' => $user_id,
        'email' => $data['email'],
        'user_type' => 'customer'
    ];
    $jwt_token = base64_encode(json_encode($token_payload));

    // Commit da transação
    $db->commit();

    // Preparar resposta
    $response = [
        'success' => true,
        'message' => 'Conta criada com sucesso. Verifique seu email para ativar sua conta.',
        'token' => $jwt_token,
        'user' => [
            'id' => $user_id,
            'name' => $data['first_name'] . ' ' . $data['last_name'],
            'first_name' => $data['first_name'],
            'last_name' => $data['last_name'],
            'email' => $data['email'],
            'phone' => $data['phone'],
            'user_type' => 'customer',
            'email_verified' => false
        ]
    ];

    // Log do registro (em produção, usar sistema de logs)
    error_log("Novo usuário registrado: {$data['email']} (ID: {$user_id})");

    echo json_encode($response);

} catch (Exception $e) {
    // Rollback em caso de erro
    $db->rollback();
    
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erro ao processar registro: ' . $e->getMessage()]);
}

// Função para enviar email de boas-vindas
function sendWelcomeEmail($email, $name, $verification_token) {
    $verification_link = "https://fashionhub.com/verify-email?token=" . urlencode($verification_token);
    
    $subject = "Bem-vindo ao FashionHub - Verifique seu email";
    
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
            .footer { margin-top: 30px; padding-top: 20px; border-top: 1px solid #ddd; color: #666; font-size: 12px; }
        </style>
    </head>
    <body>
        <div class="container">
            <div class="header">
                <h1>Bem-vindo ao FashionHub!</h1>
            </div>
            <div class="content">
                <h2>Olá, ' . htmlspecialchars($name) . '!</h2>
                <p>Obrigado por se cadastrar no FashionHub. Estamos muito felizes em tê-lo conosco!</p>
                <p>Para começar a usar sua conta, precisamos verificar seu endereço de email. Clique no botão abaixo para confirmar:</p>
                <p style="text-align: center; margin: 30px 0;">
                    <a href="' . $verification_link . '" class="button">Verificar Email</a>
                </p>
                <p>Ou copie e cole este link no seu navegador:</p>
                <p style="background-color: #eee; padding: 10px; border-radius: 4px; word-break: break-all;">
                    ' . $verification_link . '
                </p>
                <p>Este link expira em 24 horas.</p>
                <p>Se você não se registrou no FashionHub, ignore este email.</p>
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
    $headers .= "From: FashionHub <no-reply@fashionhub.com>\r\n";
    $headers .= "Reply-To: suporte@fashionhub.com\r\n";
    $headers .= "X-Mailer: PHP/" . phpversion();

    // Em produção, usar PHPMailer ou serviço de email
    // mail($email, $subject, $message, $headers);
    
    // Para desenvolvimento, logar o link
    error_log("Email de verificação para {$email}: {$verification_link}");
    
    // Simular envio em desenvolvimento
    if ($_SERVER['HTTP_HOST'] === 'localhost' || $_SERVER['HTTP_HOST'] === '127.0.0.1') {
        file_put_contents("../../logs/emails/{$email}_verification.html", $message);
    }
}
?>