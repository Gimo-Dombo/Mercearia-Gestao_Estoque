<?php
// api/users/login.php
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
if (empty($data['email']) || empty($data['password'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Email e senha são obrigatórios']);
    exit();
}

// Buscar usuário
$stmt = $db->prepare("
    SELECT 
        u.id, u.first_name, u.last_name, u.email, u.password_hash, 
        u.user_type, u.is_active, u.email_verified_at, u.two_factor_enabled,
        up.avatar_url,
        s.store_name, s.status as store_status, s.store_slug
    FROM users u
    LEFT JOIN user_profiles up ON u.id = up.user_id
    LEFT JOIN seller_stores s ON u.id = s.user_id
    WHERE u.email = ?
");

$stmt->bind_param("s", $data['email']);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Email ou senha incorretos']);
    exit();
}

$user = $result->fetch_assoc();
$stmt->close();

// Verificar senha
if (!password_verify($data['password'], $user['password_hash'])) {
    // Registrar tentativa falha
    $this->logFailedAttempt($db, $user['id'], $_SERVER['REMOTE_ADDR']);
    
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Email ou senha incorretos']);
    exit();
}

// Verificar se conta está ativa
if (!$user['is_active']) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Conta desativada. Entre em contato com o suporte.']);
    exit();
}

// Verificar se email foi verificado
if (!$user['email_verified_at']) {
    http_response_code(403);
    echo json_encode([
        'success' => false, 
        'message' => 'Email não verificado. Verifique seu email.',
        'needs_verification' => true
    ]);
    exit();
}

// Para vendedores, verificar se loja está aprovada
if ($user['user_type'] === 'seller' && $user['store_status'] !== 'approved') {
    $status_message = $this->getStoreStatusMessage($user['store_status']);
    http_response_code(403);
    echo json_encode([
        'success' => false, 
        'message' => $status_message,
        'store_status' => $user['store_status']
    ]);
    exit();
}

// Atualizar último login
$update_stmt = $db->prepare("UPDATE users SET last_login = NOW(), login_attempts = 0 WHERE id = ?");
$update_stmt->bind_param("i", $user['id']);
$update_stmt->execute();
$update_stmt->close();

// Registrar atividade de login
$activity_stmt = $db->prepare("INSERT INTO activity_logs (user_id, action, ip_address, user_agent, created_at) VALUES (?, 'login', ?, ?, NOW())");
$ip_address = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
$user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
$activity_stmt->bind_param("iss", $user['id'], $ip_address, $user_agent);
$activity_stmt->execute();
$activity_stmt->close();

// Limpar tentativas falhas
$this->clearFailedAttempts($db, $user['id']);

// Gerar token JWT
$token = $this->generateToken($user);

// Se "lembrar-me" estiver marcado, criar cookie
if (!empty($data['remember_me'])) {
    $remember_token = bin2hex(random_bytes(32));
    $expires = date('Y-m-d H:i:s', strtotime('+30 days'));
    
    $token_stmt = $db->prepare("INSERT INTO user_sessions (user_id, session_token, expires_at, ip_address, user_agent) VALUES (?, ?, ?, ?, ?)");
    $token_stmt->bind_param("issss", $user['id'], $remember_token, $expires, $ip_address, $user_agent);
    $token_stmt->execute();
    $token_stmt->close();
    
    setcookie('remember_token', $remember_token, [
        'expires' => time() + (86400 * 30),
        'path' => '/',
        'domain' => '',
        'secure' => true,
        'httponly' => true,
        'samesite' => 'Strict'
    ]);
}

// Preparar dados do usuário para resposta
$user_data = [
    'id' => $user['id'],
    'name' => $user['first_name'] . ' ' . $user['last_name'],
    'first_name' => $user['first_name'],
    'last_name' => $user['last_name'],
    'email' => $user['email'],
    'user_type' => $user['user_type'],
    'avatar' => $user['avatar_url'],
    'two_factor_enabled' => (bool)$user['two_factor_enabled']
];

if ($user['user_type'] === 'seller') {
    $user_data['store_name'] = $user['store_name'];
    $user_data['store_slug'] = $user['store_slug'];
    $user_data['store_status'] = $user['store_status'];
}

// Verificar se precisa de 2FA
if ($user['two_factor_enabled'] && empty($data['two_factor_code'])) {
    echo json_encode([
        'success' => true,
        'message' => 'Requires 2FA',
        'requires_2fa' => true,
        'token' => $this->generateTempToken($user['id'])
    ]);
    exit();
}

// Verificar código 2FA
if ($user['two_factor_enabled'] && !empty($data['two_factor_code'])) {
    if (!$this->verifyTwoFactorCode($db, $user['id'], $data['two_factor_code'])) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Código 2FA inválido']);
        exit();
    }
}

echo json_encode([
    'success' => true,
    'message' => 'Login realizado com sucesso',
    'token' => $token,
    'user' => $user_data
]);

// Funções auxiliares
function logFailedAttempt($db, $user_id, $ip_address) {
    $stmt = $db->prepare("INSERT INTO failed_login_attempts (user_id, ip_address, attempted_at) VALUES (?, ?, NOW())");
    $stmt->bind_param("is", $user_id, $ip_address);
    $stmt->execute();
    
    // Incrementar contador de tentativas
    $update_stmt = $db->prepare("UPDATE users SET login_attempts = login_attempts + 1 WHERE id = ?");
    $update_stmt->bind_param("i", $user_id);
    $update_stmt->execute();
    
    // Verificar se deve bloquear conta (mais de 5 tentativas)
    $check_stmt = $db->prepare("SELECT login_attempts FROM users WHERE id = ?");
    $check_stmt->bind_param("i", $user_id);
    $check_stmt->execute();
    $result = $check_stmt->get_result();
    $attempts = $result->fetch_assoc()['login_attempts'];
    
    if ($attempts >= 5) {
        $block_stmt = $db->prepare("UPDATE users SET is_active = 0 WHERE id = ?");
        $block_stmt->bind_param("i", $user_id);
        $block_stmt->execute();
    }
}

function clearFailedAttempts($db, $user_id) {
    $stmt = $db->prepare("DELETE FROM failed_login_attempts WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
}

function generateToken($user) {
    $payload = [
        'user_id' => $user['id'],
        'email' => $user['email'],
        'user_type' => $user['user_type'],
        'iat' => time(),
        'exp' => time() + (86400 * 7) // 7 dias
    ];
    
    // Em produção, usar biblioteca JWT como firebase/php-jwt
    // $jwt = JWT::encode($payload, SECRET_KEY, 'HS256');
    
    // Simulação para desenvolvimento
    $jwt = base64_encode(json_encode($payload));
    
    return $jwt;
}

function generateTempToken($user_id) {
    $temp_token = bin2hex(random_bytes(32));
    $expires = time() + 300; // 5 minutos
    
    // Salvar no banco
    global $db;
    $stmt = $db->prepare("INSERT INTO two_factor_tokens (user_id, token, expires_at) VALUES (?, ?, ?)");
    $stmt->bind_param("isi", $user_id, $temp_token, $expires);
    $stmt->execute();
    
    return $temp_token;
}

function verifyTwoFactorCode($db, $user_id, $code) {
    $stmt = $db->prepare("SELECT code, expires_at FROM two_factor_codes WHERE user_id = ? ORDER BY created_at DESC LIMIT 1");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        return false;
    }
    
    $row = $result->fetch_assoc();
    
    // Verificar se o código expirou
    if (strtotime($row['expires_at']) < time()) {
        return false;
    }
    
    // Verificar código (em produção, usar biblioteca de 2FA)
    return password_verify($code, $row['code']);
}

function getStoreStatusMessage($status) {
    $messages = [
        'pending_approval' => 'Sua loja está aguardando aprovação.',
        'rejected' => 'Seu cadastro como vendedor foi rejeitado.',
        'suspended' => 'Sua loja está suspensa. Entre em contato com o suporte.',
        'under_review' => 'Sua loja está em análise.'
    ];
    
    return $messages[$status] ?? 'Status desconhecido. Entre em contato com o suporte.';
}
?>