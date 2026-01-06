<?php
// security.php

// Constantes de segurança
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOCKOUT_TIME', 900); // 15 minutos em segundos
define('SESSION_TIMEOUT', 3600); // 1 hora

/**
 * Inicia sessão segura
 */
function startSecureSession() {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.cookie_secure', isset($_SERVER['HTTPS']));
    ini_set('session.use_strict_mode', 1);
    
    session_start();
    
    // Regenera ID da sessão periodicamente
    if (!isset($_SESSION['created'])) {
        $_SESSION['created'] = time();
    } else if (time() - $_SESSION['created'] > 1800) {
        session_regenerate_id(true);
        $_SESSION['created'] = time();
    }
}

/**
 * Gera token CSRF
 */
function generateCSRFToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Valida token CSRF
 */
function validateCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Sanitiza input
 */
function sanitizeInput($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

/**
 * Obtém IP do cliente
 */
function getClientIP() {
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
        return $_SERVER['HTTP_CLIENT_IP'];
    } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        return $_SERVER['HTTP_X_FORWARDED_FOR'];
    } else {
        return $_SERVER['REMOTE_ADDR'];
    }
}

/**
 * Cria tabelas necessárias
 */
function createRequiredTables($mysqli) {
    // Tabela de tentativas de login
    $mysqli->query("
    CREATE TABLE IF NOT EXISTS login_attempts (
        id INT AUTO_INCREMENT PRIMARY KEY,
        ip_address VARCHAR(45) NOT NULL,
        usuario_id INT NULL,
        attempt_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        success TINYINT(1) DEFAULT 0,
        INDEX idx_ip (ip_address),
        INDEX idx_time (attempt_time)
    )");
    
    // Tabela de atividades
    $mysqli->query("
    CREATE TABLE IF NOT EXISTS user_activities (
        id INT AUTO_INCREMENT PRIMARY KEY,
        usuario_id INT NOT NULL,
        activity_type VARCHAR(50) NOT NULL,
        description TEXT,
        activity_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        ip_address VARCHAR(45),
        INDEX idx_user_time (usuario_id, activity_time)
    )");
    
    // Tabela de tokens 2FA
    $mysqli->query("
    CREATE TABLE IF NOT EXISTS twofa_codes (
        id INT AUTO_INCREMENT PRIMARY KEY,
        usuario_id INT NOT NULL,
        code VARCHAR(10) NOT NULL,
        expires_at TIMESTAMP NOT NULL,
        used TINYINT(1) DEFAULT 0,
        INDEX idx_user_code (usuario_id, code),
        INDEX idx_expires (expires_at)
    )");
    
    // Tabela de tokens "Lembrar-me"
    $mysqli->query("
    CREATE TABLE IF NOT EXISTS remember_me_tokens (
        id INT AUTO_INCREMENT PRIMARY KEY,
        usuario_id INT NOT NULL,
        token VARCHAR(64) NOT NULL,
        expires_at TIMESTAMP NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_token (token),
        INDEX idx_expires (expires_at)
    )");
    
    // Tabela de redefinição de senha
    $mysqli->query("
    CREATE TABLE IF NOT EXISTS password_resets (
        id INT AUTO_INCREMENT PRIMARY KEY,
        email VARCHAR(100) NOT NULL,
        token VARCHAR(64) NOT NULL,
        expires_at TIMESTAMP NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_email (email),
        INDEX idx_token (token),
        INDEX idx_expires (expires_at)
    )");
}

/**
 * Verifica tentativas de login
 */
function checkLoginAttempts($mysqli, $ip_address) {
    $time_limit = date('Y-m-d H:i:s', time() - LOCKOUT_TIME);
    
    $stmt = $mysqli->prepare("
        SELECT COUNT(*) as tentativas, MAX(attempt_time) as ultima_tentativa 
        FROM login_attempts 
        WHERE ip_address = ? AND attempt_time > ?
    ");
    $stmt->bind_param("ss", $ip_address, $time_limit);
    $stmt->execute();
    $result = $stmt->get_result();
    $data = $result->fetch_assoc();
    $stmt->close();
    
    return [
        'tentativas' => $data['tentativas'] ?? 0,
        'ultima_tentativa' => $data['ultima_tentativa'] ?? null
    ];
}

/**
 * Registra tentativa de login
 */
function logLoginAttempt($mysqli, $ip_address, $usuario_id, $success) {
    $stmt = $mysqli->prepare("
        INSERT INTO login_attempts (ip_address, usuario_id, success) 
        VALUES (?, ?, ?)
    ");
    $stmt->bind_param("sii", $ip_address, $usuario_id, $success);
    $stmt->execute();
    $stmt->close();
}

/**
 * Busca usuário por email ou nome de usuário
 */
function findUserByIdentifier($mysqli, $identifier) {
    $stmt = $mysqli->prepare("
        SELECT id, email, nome, senha, nivel_acesso, ativo, usa_2fa 
        FROM usuarios 
        WHERE (email = ? OR nome = ?) AND ativo = 1
    ");
    $stmt->bind_param("ss", $identifier, $identifier);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();
    
    return $user;
}

/**
 * Busca usuário por email
 */
function findUserByEmail($mysqli, $email) {
    $stmt = $mysqli->prepare("
        SELECT id, email, nome, senha, nivel_acesso, ativo, usa_2fa 
        FROM usuarios 
        WHERE email = ? AND ativo = 1
    ");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();
    
    return $user;
}

/**
 * Registra atividade do usuário
 */
function logActivity($mysqli, $usuario_id, $activity_type, $description) {
    $ip_address = getClientIP();
    $stmt = $mysqli->prepare("
        INSERT INTO user_activities (usuario_id, activity_type, description, ip_address) 
        VALUES (?, ?, ?, ?)
    ");
    $stmt->bind_param("isss", $usuario_id, $activity_type, $description, $ip_address);
    $stmt->execute();
    $stmt->close();
}

/**
 * Atualiza última atividade
 */
function updateLastActivity($mysqli, $usuario_id) {
    $stmt = $mysqli->prepare("
        UPDATE usuarios SET ultima_atividade = NOW() WHERE id = ?
    ");
    $stmt->bind_param("i", $usuario_id);
    $stmt->execute();
    $stmt->close();
}

/**
 * Envia código 2FA
 */
function send2FACode($mysqli, $usuario_id, $email) {
    // Gera código de 6 dígitos
    $code = sprintf("%06d", mt_rand(1, 999999));
    $expires = date('Y-m-d H:i:s', time() + 600); // 10 minutos
    
    // Remove códigos antigos
    $mysqli->query("DELETE FROM twofa_codes WHERE usuario_id = $usuario_id OR expires_at < NOW()");
    
    // Insere novo código
    $stmt = $mysqli->prepare("
        INSERT INTO twofa_codes (usuario_id, code, expires_at) 
        VALUES (?, ?, ?)
    ");
    $stmt->bind_param("iss", $usuario_id, $code, $expires);
    $result = $stmt->execute();
    $stmt->close();
    
    // Aqui você implementaria o envio real por email
    // Por enquanto, apenas simula o envio
    error_log("2FA Code for $email: $code (Expires: $expires)");
    
    return $result;
}

/**
 * Verifica código 2FA
 */
function verify2FACode($mysqli, $usuario_id, $code) {
    $stmt = $mysqli->prepare("
        SELECT id FROM twofa_codes 
        WHERE usuario_id = ? AND code = ? AND expires_at > NOW() AND used = 0
    ");
    $stmt->bind_param("is", $usuario_id, $code);
    $stmt->execute();
    $result = $stmt->get_result();
    $valid = $result->num_rows > 0;
    $stmt->close();
    
    if ($valid) {
        // Marca código como usado
        $mysqli->query("UPDATE twofa_codes SET used = 1 WHERE usuario_id = $usuario_id AND code = '$code'");
    }
    
    return $valid;
}

/**
 * Configura cookie "Lembrar-me"
 */
function setRememberMeCookie($mysqli, $usuario_id) {
    $token = bin2hex(random_bytes(32));
    $expires = date('Y-m-d H:i:s', time() + 2592000); // 30 dias
    
    $stmt = $mysqli->prepare("
        INSERT INTO remember_me_tokens (usuario_id, token, expires_at) 
        VALUES (?, ?, ?)
    ");
    $stmt->bind_param("iss", $usuario_id, $token, $expires);
    $stmt->execute();
    $stmt->close();
    
    setcookie('remember_me', $token, time() + 2592000, '/', '', true, true);
}

/**
 * Processa token "Lembrar-me"
 */
function handleRememberMeToken($mysqli) {
    if (!isset($_COOKIE['remember_me'])) {
        return false;
    }
    
    $token = $_COOKIE['remember_me'];
    $stmt = $mysqli->prepare("
        SELECT u.id, u.email, u.nome, u.nivel_acesso 
        FROM remember_me_tokens rmt
        JOIN usuarios u ON rmt.usuario_id = u.id
        WHERE rmt.token = ? AND rmt.expires_at > NOW() AND u.ativo = 1
    ");
    $stmt->bind_param("s", $token);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        
        // Configura sessão
        $_SESSION['usuario_id'] = $user['id'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['nome'] = $user['nome'];
        $_SESSION['nivel_acesso'] = $user['nivel_acesso'];
        $_SESSION['ultima_atividade'] = time();
        $_SESSION['ip_address'] = getClientIP();
        
        // Atualiza última atividade
        updateLastActivity($mysqli, $user['id']);
        
        return true;
    }
    
    return false;
}

/**
 * Obtém estatísticas do sistema
 */
function getSystemStats($mysqli) {
    $stats = [
        'total_produtos' => 0,
        'vendas_hoje' => 0,
        'usuarios_ativos' => 0,
        'atividades_hoje' => 0,
        'logins_hoje' => 0
    ];
    
    // Total de produtos
    $result = $mysqli->query("SELECT COUNT(*) as total FROM produtos WHERE ativo = 1");
    if ($result) {
        $row = $result->fetch_assoc();
        $stats['total_produtos'] = $row['total'] ?? 0;
    }
    
    // Vendas hoje (simulado)
    $stats['vendas_hoje'] = rand(5, 50);
    
    // Usuários ativos
    $result = $mysqli->query("SELECT COUNT(*) as total FROM usuarios WHERE ativo = 1");
    if ($result) {
        $row = $result->fetch_assoc();
        $stats['usuarios_ativos'] = $row['total'] ?? 0;
    }
    
    // Atividades hoje
    $today = date('Y-m-d');
    $result = $mysqli->query("SELECT COUNT(*) as total FROM user_activities WHERE DATE(activity_time) = '$today'");
    if ($result) {
        $row = $result->fetch_assoc();
        $stats['atividades_hoje'] = $row['total'] ?? 0;
    }
    
    // Logins hoje
    $result = $mysqli->query("SELECT COUNT(*) as total FROM login_attempts WHERE DATE(attempt_time) = '$today' AND success = 1");
    if ($result) {
        $row = $result->fetch_assoc();
        $stats['logins_hoje'] = $row['total'] ?? 0;
    }
    
    return $stats;
}

/**
 * Verifica modo de manutenção
 */
function checkMaintenanceMode($mysqli) {
    // Por padrão, não está em manutenção
    // Você pode implementar uma tabela de configurações para isso
    return false;
}

/**
 * Ajusta brilho da cor (para o CSS)
 */
function adjustBrightness($hex, $steps) {
    $steps = max(-255, min(255, $steps));
    $hex = str_replace('#', '', $hex);
    
    if (strlen($hex) == 3) {
        $hex = str_repeat(substr($hex,0,1), 2).str_repeat(substr($hex,1,1), 2).str_repeat(substr($hex,2,1), 2);
    }
    
    $r = hexdec(substr($hex,0,2));
    $g = hexdec(substr($hex,2,2));
    $b = hexdec(substr($hex,4,2));
    
    $r = max(0, min(255, $r + $steps));
    $g = max(0, min(255, $g + $steps));
    $b = max(0, min(255, $b + $steps));
    
    $r_hex = str_pad(dechex($r), 2, '0', STR_PAD_LEFT);
    $g_hex = str_pad(dechex($g), 2, '0', STR_PAD_LEFT);
    $b_hex = str_pad(dechex($b), 2, '0', STR_PAD_LEFT);
    
    return '#'.$r_hex.$g_hex.$b_hex;
}

/**
 * Verifica se o usuário está logado
 */
function isUserLoggedIn() {
    return isset($_SESSION['usuario_id']) && 
           isset($_SESSION['ultima_atividade']) && 
           (time() - $_SESSION['ultima_atividade'] < SESSION_TIMEOUT);
}

/**
 * Atualiza atividade da sessão
 */
function updateSessionActivity() {
    if (isset($_SESSION['usuario_id'])) {
        $_SESSION['ultima_atividade'] = time();
    }
}

/**
 * Verifica se usuário é admin
 */
function isUserAdmin($mysqli, $identifier) {
    $usuario = findUserByIdentifier($mysqli, $identifier);
    return $usuario && $usuario['nivel_acesso'] === 'admin';
}

/**
 * Redireciona baseado no nível de acesso
 */
function redirectBasedOnAccessLevel() {
    $access_redirects = [
        'admin' => 'dashboard_admin.php',
        'gerente' => 'dashboard_gerente.php',
        'supervisor' => 'dashboard_supervisor.php',
        'vendedor' => 'dashboard_vendedor.php',
        'auxiliar' => 'dashboard_auxiliar.php',
        'funcionario' => 'dashboard.php'
    ];
    
    if (isset($_SESSION['nivel_acesso'])) {
        $nivel_acesso = $_SESSION['nivel_acesso'];
        
        if (isset($access_redirects[$nivel_acesso])) {
            $redirect_page = $access_redirects[$nivel_acesso];
            header("Location: " . $redirect_page);
            exit();
        }
    }
    
    // Redirecionamento padrão
    header("Location: dashboard.php");
    exit();
}

/**
 * Completa o processo de login
 */
function completeLogin($mysqli, $usuario, $lembrar = false) {
    // Registrar sucesso do login
    $ip_address = getClientIP();
    logLoginAttempt($mysqli, $ip_address, $usuario['id'], 1);
    
    // Atualizar última atividade
    updateLastActivity($mysqli, $usuario['id']);
    
    // Configurar sessão
    $_SESSION['usuario_id'] = $usuario['id'];
    $_SESSION['email'] = $usuario['email'];
    $_SESSION['nome'] = $usuario['nome'];
    $_SESSION['nivel_acesso'] = $usuario['nivel_acesso'];
    $_SESSION['ultima_atividade'] = time();
    $_SESSION['ip_address'] = $ip_address;
    
    // Registrar atividade de login
    logActivity($mysqli, $usuario['id'], 'LOGIN_SUCCESS', 'Login realizado com sucesso');
    
    // Configurar cookie "Lembrar-me" se solicitado
    if ($lembrar) {
        setRememberMeCookie($mysqli, $usuario['id']);
    }
    
    // Limpar dados 2FA da sessão
    unset($_SESSION['2fa_usuario_id']);
    unset($_SESSION['2fa_lembrar']);
    unset($_SESSION['2fa_pre_autenticado']);
    
    // Redirecionar baseado no nível de acesso
    redirectBasedOnAccessLevel();
}

/**
 * Verifica código de redefinição de senha
 */
function verifyResetCode($mysqli, $email, $token) {
    $stmt = $mysqli->prepare("
        SELECT id FROM password_resets 
        WHERE email = ? AND token = ? AND expires_at > NOW()
    ");
    $stmt->bind_param("ss", $email, $token);
    $stmt->execute();
    $result = $stmt->get_result();
    $valid = $result->num_rows > 0;
    $stmt->close();
    return $valid;
}

/**
 * Envia email de redefinição (simulação)
 */
function sendResetEmail($email, $token) {
    $reset_link = "http://" . $_SERVER['HTTP_HOST'] . "/forgot-password.php?step=2&token=$token";
    
    // Em produção, você usaria PHPMailer ou função mail()
    error_log("Reset link for $email: $reset_link");
    
    // Simular envio bem-sucedido
    return true;
}
?>