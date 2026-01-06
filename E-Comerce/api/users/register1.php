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

if (empty($data['first_name'])) {
    $errors['first_name'] = 'Primeiro nome é obrigatório';
}

if (empty($data['last_name'])) {
    $errors['last_name'] = 'Sobrenome é obrigatório';
}

if (empty($data['email'])) {
    $errors['email'] = 'Email é obrigatório';
} elseif (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
    $errors['email'] = 'Email inválido';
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

if (empty($data['phone'])) {
    $errors['phone'] = 'Telefone é obrigatório';
}

if (empty($data['password'])) {
    $errors['password'] = 'Senha é obrigatória';
} elseif (strlen($data['password']) < 8) {
    $errors['password'] = 'Senha deve ter pelo menos 8 caracteres';
}

if ($data['password'] !== $data['confirm_password']) {
    $errors['confirm_password'] = 'As senhas não coincidem';
}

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

if ($stmt->execute()) {
    $user_id = $stmt->insert_id;
    
    // Criar perfil do usuário
    $profile_stmt = $db->prepare("INSERT INTO user_profiles (user_id, created_at) VALUES (?, NOW())");
    $profile_stmt->bind_param("i", $user_id);
    $profile_stmt->execute();
    $profile_stmt->close();
    
    // Registrar atividade
    $activity_stmt = $db->prepare("INSERT INTO activity_logs (user_id, action, entity_type, entity_id, created_at) VALUES (?, 'user_registered', 'user', ?, NOW())");
    $activity_stmt->bind_param("ii", $user_id, $user_id);
    $activity_stmt->execute();
    $activity_stmt->close();
    
    // Enviar email de verificação
    $verification_link = "https://seusite.com/verify-email.php?token=" . $verification_token;
    $subject = "Verifique seu email - FashionHub";
    $message = "
        <h1>Bem-vindo ao FashionHub!</h1>
        <p>Olá " . $data['first_name'] . ",</p>
        <p>Obrigado por se registrar no FashionHub. Para ativar sua conta, clique no link abaixo:</p>
        <p><a href='" . $verification_link . "'>Verificar Email</a></p>
        <p>Este link expira em 24 horas.</p>
        <p>Se você não se registrou, ignore este email.</p>
        <br>
        <p>Atenciosamente,<br>Equipe FashionHub</p>
    ";
    
    // Aqui você implementaria o envio real de email
    // mail($data['email'], $subject, $message, $headers);
    
    // Log da tentativa de envio (em produção, use um serviço de email real)
    error_log("Email de verificação para: " . $data['email'] . " - Link: " . $verification_link);
    
    // Se opt-in para marketing, adicionar à lista
    if (!empty($data['marketing_opt_in'])) {
        $marketing_stmt = $db->prepare("INSERT INTO marketing_subscriptions (user_id, email, subscribed, subscribed_at) VALUES (?, ?, 1, NOW())");
        $marketing_stmt->bind_param("is", $user_id, $data['email']);
        $marketing_stmt->execute();
        $marketing_stmt->close();
    }
    
    $stmt->close();
    
    // Gerar token JWT para login automático após verificação
    $token_payload = [
        'user_id' => $user_id,
        'email' => $data['email'],
        'user_type' => 'customer'
    ];
    
    // Em produção, use uma biblioteca JWT como firebase/php-jwt
    $jwt_token = base64_encode(json_encode($token_payload));
    
    echo json_encode([
        'success' => true,
        'message' => 'Conta criada com sucesso. Verifique seu email.',
        'token' => $jwt_token,
        'user' => [
            'id' => $user_id,
            'name' => $data['first_name'] . ' ' . $data['last_name'],
            'email' => $data['email'],
            'phone' => $data['phone'],
            'user_type' => 'customer'
        ]
    ]);
    
} else {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erro ao criar conta: ' . $db->error]);
}
?>