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
    SELECT u.id, u.first_name, u.last_name, u.email, u.password_hash, 
           u.user_type, u.is_active, u.email_verified_at,
           s.store_name, s.status as store_status, s.store_slug
    FROM users u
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
    echo json_encode(['success' => false, 'message' => 'Email não verificado. Verifique seu email.']);
    exit();
}

// Para vendedores, verificar se loja está aprovada
if ($user['user_type'] === 'seller' && $user['store_status'] !== 'approved') {
    http_response_code(403);
    echo json_encode([
        'success' => false, 
        'message' => 'Sua loja está aguardando aprovação ou foi rejeitada.',
        'store_status' => $user['store_status']
    ]);
    exit();
}

// Atualizar último login
$update_stmt = $db->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
$update_stmt->bind_param("i", $user['id']);
$update_stmt->execute();
$update_stmt->close();

// Registrar atividade de login
$activity_stmt = $db->prepare("INSERT INTO activity_logs (user_id, action, entity_type, entity_id, created_at) VALUES (?, 'login', 'user', ?, NOW())");
$activity_stmt->bind_param("ii", $user['id'], $user['id']);
$activity_stmt->execute();
$activity_stmt->close();

// Gerar token JWT (simplificado - em produção use uma biblioteca)
$token_payload = [
    'user_id' => $user['id'],
    'email' => $user['email'],
    'user_type' => $user['user_type'],
    'exp' => time() + (86400 * 30) // 30 dias
];

$jwt_token = base64_encode(json_encode($token_payload));

// Se "lembrar-me" estiver marcado, criar cookie
if (!empty($data['remember_me'])) {
    $remember_token = bin2hex(random_bytes(32));
    $expires = date('Y-m-d H:i:s', strtotime('+30 days'));
    
    $token_stmt = $db->prepare("INSERT INTO remember_tokens (user_id, token, expires_at) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE token = ?, expires_at = ?");
    $token_stmt->bind_param("issss", $user['id'], $remember_token, $expires, $remember_token, $expires);
    $token_stmt->execute();
    $token_stmt->close();
    
    // Em produção, defina o cookie HTTP-only
    setcookie('remember_token', $remember_token, time() + (86400 * 30), "/", "", true, true);
}

// Preparar dados do usuário para resposta
$user_data = [
    'id' => $user['id'],
    'name' => $user['first_name'] . ' ' . $user['last_name'],
    'first_name' => $user['first_name'],
    'last_name' => $user['last_name'],
    'email' => $user['email'],
    'user_type' => $user['user_type']
];

if ($user['user_type'] === 'seller') {
    $user_data['store_name'] = $user['store_name'];
    $user_data['store_slug'] = $user['store_slug'];
    $user_data['store_status'] = $user['store_status'];
}

// Buscar avatar se existir
$avatar_stmt = $db->prepare("SELECT avatar_url FROM user_profiles WHERE user_id = ?");
$avatar_stmt->bind_param("i", $user['id']);
$avatar_stmt->execute();
$avatar_result = $avatar_stmt->get_result();
if ($avatar_row = $avatar_result->fetch_assoc()) {
    $user_data['avatar'] = $avatar_row['avatar_url'];
}
$avatar_stmt->close();

echo json_encode([
    'success' => true,
    'message' => 'Login realizado com sucesso',
    'token' => $jwt_token,
    'user' => $user_data
]);
?>