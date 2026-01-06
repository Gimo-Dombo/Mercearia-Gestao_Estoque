<?php
// api/users/logout.php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

require_once '../config/database.php';

$database = new Database();
$db = $database->getConnection();

// Verificar token
$headers = getallheaders();
$auth_header = isset($headers['Authorization']) ? $headers['Authorization'] : '';

if (empty($auth_header) || !preg_match('/Bearer\s+(.+)/', $auth_header, $matches)) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Token não fornecido']);
    exit();
}

$token = $matches[1];

try {
    // Decodificar token (em produção usar JWT library)
    $payload = json_decode(base64_decode($token), true);
    
    if (!$payload || !isset($payload['user_id'])) {
        throw new Exception('Token inválido');
    }
    
    $user_id = $payload['user_id'];
    
    // Registrar logout
    $activity_stmt = $db->prepare("INSERT INTO activity_logs (user_id, action, ip_address, user_agent, created_at) VALUES (?, 'logout', ?, ?, NOW())");
    $ip_address = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
    $activity_stmt->bind_param("iss", $user_id, $ip_address, $user_agent);
    $activity_stmt->execute();
    $activity_stmt->close();
    
    // Invalidar sessões
    if (isset($_COOKIE['remember_token'])) {
        $remember_token = $_COOKIE['remember_token'];
        
        // Remover token do banco
        $token_stmt = $db->prepare("DELETE FROM user_sessions WHERE session_token = ? AND user_id = ?");
        $token_stmt->bind_param("si", $remember_token, $user_id);
        $token_stmt->execute();
        $token_stmt->close();
        
        // Limpar cookie
        setcookie('remember_token', '', [
            'expires' => time() - 3600,
            'path' => '/',
            'domain' => '',
            'secure' => true,
            'httponly' => true,
            'samesite' => 'Strict'
        ]);
    }
    
    // Invalidar tokens 2FA
    $twofa_stmt = $db->prepare("DELETE FROM two_factor_tokens WHERE user_id = ?");
    $twofa_stmt->bind_param("i", $user_id);
    $twofa_stmt->execute();
    $twofa_stmt->close();
    
    // Limpar cache do usuário (se existir)
    $this->clearUserCache($user_id);
    
    // Responder sucesso
    echo json_encode([
        'success' => true,
        'message' => 'Logout realizado com sucesso'
    ]);
    
} catch (Exception $e) {
    // Mesmo com erro, tentar limpar cookies
    if (isset($_COOKIE['remember_token'])) {
        setcookie('remember_token', '', [
            'expires' => time() - 3600,
            'path' => '/',
            'domain' => '',
            'secure' => true,
            'httponly' => true,
            'samesite' => 'Strict'
        ]);
    }
    
    // Responder sucesso mesmo com erro (para garantir logout do cliente)
    echo json_encode([
        'success' => true,
        'message' => 'Sessão encerrada'
    ]);
}

function clearUserCache($user_id) {
    // Limpar cache do usuário se estiver usando
    $cache_keys = [
        "user_{$user_id}_data",
        "user_{$user_id}_cart",
        "user_{$user_id}_wishlist"
    ];
    
    foreach ($cache_keys as $key) {
        // Em produção, usar Redis ou Memcached
        // $redis->del($key);
        
        // Para arquivos
        $cache_file = "../../cache/{$key}.json";
        if (file_exists($cache_file)) {
            unlink($cache_file);
        }
    }
}

// Se for requisição GET (logout via link)
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    session_start();
    
    // Limpar todas as variáveis de sessão
    $_SESSION = array();
    
    // Destruir sessão
    if (session_id() != "") {
        session_destroy();
    }
    
    // Limpar cookies de sessão
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    
    // Limpar cookie remember_token
    if (isset($_COOKIE['remember_token'])) {
        setcookie('remember_token', '', [
            'expires' => time() - 3600,
            'path' => '/',
            'domain' => '',
            'secure' => true,
            'httponly' => true,
            'samesite' => 'Strict'
        ]);
    }
    
    // Redirecionar ou responder JSON
    if (isset($_GET['redirect'])) {
        header('Location: ' . $_GET['redirect']);
        exit();
    } else {
        echo json_encode([
            'success' => true,
            'message' => 'Sessão encerrada com sucesso'
        ]);
    }
}
?>