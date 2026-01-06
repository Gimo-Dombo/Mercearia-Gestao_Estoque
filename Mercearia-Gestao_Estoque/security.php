<?php
// security.php

// Constantes de segurança
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOCKOUT_TIME', 900); // 15 minutos em segundos
define('SESSION_TIMEOUT', 3600); // 1 hora
define('CSRF_TOKEN_LIFETIME', 3600); // 1 hora
define('REMEMBER_ME_LIFETIME', 2592000); // 30 dias

/**
 * Inicia sessão segura
 */
function startSecureSession() {
    if (session_status() == PHP_SESSION_NONE) {
        // Configurações de cookie seguras
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'domain' => '',
            'secure' => isset($_SERVER['HTTPS']),
            'httponly' => true,
            'samesite' => 'Strict'
        ]);
        
        ini_set('session.use_strict_mode', 1);
        ini_set('session.use_only_cookies', 1);
        ini_set('session.cookie_httponly', 1);
        ini_set('session.cookie_secure', isset($_SERVER['HTTPS']));
        
        session_start();
        
        // Regenera ID da sessão periodicamente
        if (!isset($_SESSION['created'])) {
            $_SESSION['created'] = time();
            $_SESSION['csrf_created'] = time();
        } else if (time() - $_SESSION['created'] > 1800) {
            session_regenerate_id(true);
            $_SESSION['created'] = time();
        }
        
        // Verifica timeout da sessão
        if (isset($_SESSION['ultima_atividade']) && (time() - $_SESSION['ultima_atividade'] > SESSION_TIMEOUT)) {
            session_unset();
            session_destroy();
            startSecureSession(); // Reinicia sessão
        }
        
        // Atualiza última atividade
        $_SESSION['ultima_atividade'] = time();
    }
}

/**
 * Gera token CSRF com expiração
 */
function generateCSRFToken() {
    if (empty($_SESSION['csrf_token']) || 
        (time() - $_SESSION['csrf_created'] > CSRF_TOKEN_LIFETIME)) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        $_SESSION['csrf_created'] = time();
    }
    return $_SESSION['csrf_token'];
}

/**
 * Valida token CSRF
 */
function validateCSRFToken($token) {
    if (!isset($_SESSION['csrf_token']) || !isset($_SESSION['csrf_created'])) {
        return false;
    }
    
    // Verifica expiração
    if (time() - $_SESSION['csrf_created'] > CSRF_TOKEN_LIFETIME) {
        unset($_SESSION['csrf_token']);
        unset($_SESSION['csrf_created']);
        return false;
    }
    
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Sanitiza input
 */
function sanitizeInput($data) {
    if (is_array($data)) {
        return array_map('sanitizeInput', $data);
    }
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

/**
 * Sanitiza output
 */
function sanitizeOutput($data) {
    if (is_array($data)) {
        return array_map('sanitizeOutput', $data);
    }
    return htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
}

/**
 * Valida email
 */
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Obtém IP do cliente
 */
function getClientIP() {
    $headers = [
        'HTTP_CLIENT_IP',
        'HTTP_X_FORWARDED_FOR',
        'HTTP_X_FORWARDED',
        'HTTP_X_CLUSTER_CLIENT_IP',
        'HTTP_FORWARDED_FOR',
        'HTTP_FORWARDED',
        'REMOTE_ADDR'
    ];
    
    foreach ($headers as $header) {
        if (!empty($_SERVER[$header])) {
            $ips = explode(',', $_SERVER[$header]);
            $ip = trim($ips[0]);
            
            if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                return $ip;
            }
        }
    }
    
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

/**
 * Cria tabelas necessárias
 */
function createRequiredTables($mysqli) {
    $tables = [
        "login_attempts" => "
            CREATE TABLE IF NOT EXISTS login_attempts (
                id INT AUTO_INCREMENT PRIMARY KEY,
                ip_address VARCHAR(45) NOT NULL,
                usuario_id INT NULL,
                attempt_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                success TINYINT(1) DEFAULT 0,
                user_agent TEXT,
                INDEX idx_ip (ip_address),
                INDEX idx_time (attempt_time),
                INDEX idx_user (usuario_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ",
        
        "user_activities" => "
            CREATE TABLE IF NOT EXISTS user_activities (
                id INT AUTO_INCREMENT PRIMARY KEY,
                usuario_id INT NOT NULL,
                activity_type VARCHAR(50) NOT NULL,
                description TEXT,
                activity_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                ip_address VARCHAR(45),
                user_agent TEXT,
                INDEX idx_user_time (usuario_id, activity_time),
                INDEX idx_type_time (activity_type, activity_time)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ",
        
        "twofa_codes" => "
            CREATE TABLE IF NOT EXISTS twofa_codes (
                id INT AUTO_INCREMENT PRIMARY KEY,
                usuario_id INT NOT NULL,
                code VARCHAR(10) NOT NULL,
                expires_at TIMESTAMP NOT NULL,
                used TINYINT(1) DEFAULT 0,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_user_code (usuario_id, code),
                INDEX idx_expires (expires_at),
                INDEX idx_used (used)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ",
        
        "remember_me_tokens" => "
            CREATE TABLE IF NOT EXISTS remember_me_tokens (
                id INT AUTO_INCREMENT PRIMARY KEY,
                usuario_id INT NOT NULL,
                token VARCHAR(64) NOT NULL UNIQUE,
                expires_at TIMESTAMP NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                last_used TIMESTAMP NULL,
                user_agent TEXT,
                INDEX idx_token (token),
                INDEX idx_expires (expires_at),
                INDEX idx_user (usuario_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ",
        
        "password_resets" => "
            CREATE TABLE IF NOT EXISTS password_resets (
                id INT AUTO_INCREMENT PRIMARY KEY,
                email VARCHAR(100) NOT NULL,
                token VARCHAR(64) NOT NULL UNIQUE,
                expires_at TIMESTAMP NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                used TINYINT(1) DEFAULT 0,
                INDEX idx_email (email),
                INDEX idx_token (token),
                INDEX idx_expires (expires_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ",
        
        "system_logs" => "
            CREATE TABLE IF NOT EXISTS system_logs (
                id INT AUTO_INCREMENT PRIMARY KEY,
                level ENUM('INFO', 'WARNING', 'ERROR', 'CRITICAL') DEFAULT 'INFO',
                message TEXT NOT NULL,
                context JSON,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                ip_address VARCHAR(45),
                user_id INT NULL,
                INDEX idx_level (level),
                INDEX idx_created (created_at),
                INDEX idx_user (user_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        "
    ];
    
    foreach ($tables as $tableName => $createSQL) {
        try {
            if (!$mysqli->query($createSQL)) {
                error_log("Erro ao criar tabela $tableName: " . $mysqli->error);
            }
        } catch (Exception $e) {
            error_log("Exceção ao criar tabela $tableName: " . $e->getMessage());
        }
    }
}

/**
 * Verifica tentativas de login
 */
function checkLoginAttempts($mysqli, $ip_address, $identifier = null) {
    $time_limit = date('Y-m-d H:i:s', time() - LOCKOUT_TIME);
    
    $query = "SELECT COUNT(*) as tentativas, MAX(attempt_time) as ultima_tentativa 
              FROM login_attempts 
              WHERE ip_address = ? AND attempt_time > ?";
    
    $params = [$ip_address, $time_limit];
    
    if ($identifier) {
        $query .= " AND (usuario_id = ? OR user_agent LIKE ?)";
        $params[] = $identifier;
        $params[] = "%$identifier%";
    }
    
    $stmt = $mysqli->prepare($query);
    
    if ($identifier) {
        $stmt->bind_param("ssis", ...$params);
    } else {
        $stmt->bind_param("ss", ...$params);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    $data = $result->fetch_assoc();
    $stmt->close();
    
    return [
        'tentativas' => $data['tentativas'] ?? 0,
        'ultima_tentativa' => $data['ultima_tentativa'] ?? null,
        'bloqueado' => ($data['tentativas'] ?? 0) >= MAX_LOGIN_ATTEMPTS
    ];
}

/**
 * Registra tentativa de login
 */
function logLoginAttempt($mysqli, $ip_address, $usuario_id, $success, $user_agent = null) {
    $user_agent = $user_agent ?? ($_SERVER['HTTP_USER_AGENT'] ?? '');
    
    $stmt = $mysqli->prepare("
        INSERT INTO login_attempts (ip_address, usuario_id, success, user_agent) 
        VALUES (?, ?, ?, ?)
    ");
    $stmt->bind_param("siis", $ip_address, $usuario_id, $success, $user_agent);
    $result = $stmt->execute();
    $stmt->close();
    
    return $result;
}

/**
 * Busca usuário por email ou nome de usuário
 */
function findUserByIdentifier($mysqli, $identifier) {
    $stmt = $mysqli->prepare("
        SELECT id, email, nome, senha, nivel_acesso, ativo, usa_2fa, ultima_atividade
        FROM usuarios 
        WHERE (email = ? OR nome = ?) AND ativo = 1
        LIMIT 1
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
        SELECT id, email, nome, senha, nivel_acesso, ativo, usa_2fa, ultima_atividade
        FROM usuarios 
        WHERE email = ? AND ativo = 1
        LIMIT 1
    ");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();
    
    return $user;
}

/**
 * Busca usuário por ID
 */
function findUserById($mysqli, $id) {
    $stmt = $mysqli->prepare("
        SELECT id, email, nome, senha, nivel_acesso, ativo, usa_2fa, ultima_atividade
        FROM usuarios 
        WHERE id = ? AND ativo = 1
        LIMIT 1
    ");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();
    
    return $user;
}

/**
 * Registra atividade do usuário
 */
function logActivity($mysqli, $usuario_id, $activity_type, $description = '') {
    $ip_address = getClientIP();
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    
    $stmt = $mysqli->prepare("
        INSERT INTO user_activities (usuario_id, activity_type, description, ip_address, user_agent) 
        VALUES (?, ?, ?, ?, ?)
    ");
    $stmt->bind_param("issss", $usuario_id, $activity_type, $description, $ip_address, $user_agent);
    $result = $stmt->execute();
    $stmt->close();
    
    return $result;
}

/**
 * Registra log do sistema
 */
function logSystemEvent($mysqli, $level, $message, $context = null, $user_id = null) {
    $ip_address = getClientIP();
    $context_json = $context ? json_encode($context) : null;
    
    $stmt = $mysqli->prepare("
        INSERT INTO system_logs (level, message, context, ip_address, user_id) 
        VALUES (?, ?, ?, ?, ?)
    ");
    $stmt->bind_param("ssssi", $level, $message, $context_json, $ip_address, $user_id);
    $result = $stmt->execute();
    $stmt->close();
    
    return $result;
}

/**
 * Atualiza última atividade
 */
function updateLastActivity($mysqli, $usuario_id) {
    $stmt = $mysqli->prepare("
        UPDATE usuarios SET ultima_atividade = NOW() WHERE id = ?
    ");
    $stmt->bind_param("i", $usuario_id);
    $result = $stmt->execute();
    $stmt->close();
    
    return $result;
}

/**
 * Envia código 2FA
 */
function send2FACode($mysqli, $usuario_id, $email) {
    // Gera código de 6 dígitos
    $code = sprintf("%06d", random_int(0, 999999));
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
    
    if ($result) {
        // Aqui você implementaria o envio real por email
        // Por enquanto, apenas simula o envio
        error_log("2FA Code for $email: $code (Expires: $expires)");
        
        // Registrar atividade
        logActivity($mysqli, $usuario_id, '2FA_SENT', 'Código 2FA enviado');
        
        return $code;
    }
    
    return false;
}

/**
 * Verifica código 2FA
 */
function verify2FACode($mysqli, $usuario_id, $code) {
    $stmt = $mysqli->prepare("
        SELECT id FROM twofa_codes 
        WHERE usuario_id = ? AND code = ? AND expires_at > NOW() AND used = 0
        LIMIT 1
    ");
    $stmt->bind_param("is", $usuario_id, $code);
    $stmt->execute();
    $result = $stmt->get_result();
    $valid = $result->num_rows > 0;
    $stmt->close();
    
    if ($valid) {
        // Marca código como usado
        $mysqli->query("UPDATE twofa_codes SET used = 1 WHERE usuario_id = $usuario_id AND code = '$code'");
        logActivity($mysqli, $usuario_id, '2FA_VERIFIED', 'Código 2FA verificado com sucesso');
    } else {
        logActivity($mysqli, $usuario_id, '2FA_FAILED', 'Tentativa de código 2FA inválida');
    }
    
    return $valid;
}

/**
 * Configura cookie "Lembrar-me"
 */
function setRememberMeCookie($mysqli, $usuario_id) {
    $token = bin2hex(random_bytes(32));
    $expires = date('Y-m-d H:i:s', time() + REMEMBER_ME_LIFETIME);
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    
    $stmt = $mysqli->prepare("
        INSERT INTO remember_me_tokens (usuario_id, token, expires_at, user_agent) 
        VALUES (?, ?, ?, ?)
    ");
    $stmt->bind_param("isss", $usuario_id, $token, $expires, $user_agent);
    $result = $stmt->execute();
    $stmt->close();
    
    if ($result) {
        setcookie('remember_me', $token, time() + REMEMBER_ME_LIFETIME, '/', '', true, true);
        return true;
    }
    
    return false;
}

/**
 * Processa token "Lembrar-me"
 */
function handleRememberMeToken($mysqli) {
    if (!isset($_COOKIE['remember_me'])) {
        return false;
    }
    
    $token = $_COOKIE['remember_me'];
    $current_user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    
    $stmt = $mysqli->prepare("
        SELECT u.id, u.email, u.nome, u.nivel_acesso 
        FROM remember_me_tokens rmt
        JOIN usuarios u ON rmt.usuario_id = u.id
        WHERE rmt.token = ? AND rmt.expires_at > NOW() AND u.ativo = 1
        LIMIT 1
    ");
    $stmt->bind_param("s", $token);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        
        // Atualiza último uso do token
        $update_stmt = $mysqli->prepare("UPDATE remember_me_tokens SET last_used = NOW() WHERE token = ?");
        $update_stmt->bind_param("s", $token);
        $update_stmt->execute();
        $update_stmt->close();
        
        // Configura sessão
        $_SESSION['usuario_id'] = $user['id'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['nome'] = $user['nome'];
        $_SESSION['nivel_acesso'] = $user['nivel_acesso'];
        $_SESSION['ultima_atividade'] = time();
        $_SESSION['ip_address'] = getClientIP();
        $_SESSION['remember_me'] = true;
        
        // Atualiza última atividade
        updateLastActivity($mysqli, $user['id']);
        
        // Registrar atividade
        logActivity($mysqli, $user['id'], 'AUTO_LOGIN', 'Login automático via Remember Me');
        
        return true;
    } else {
        // Token inválido, remove cookie
        setcookie('remember_me', '', time() - 3600, '/');
    }
    
    return false;
}

/**
 * Remove token "Lembrar-me"
 */
function removeRememberMeToken($mysqli, $token = null) {
    if ($token === null && isset($_COOKIE['remember_me'])) {
        $token = $_COOKIE['remember_me'];
    }
    
    if ($token) {
        $stmt = $mysqli->prepare("DELETE FROM remember_me_tokens WHERE token = ?");
        $stmt->bind_param("s", $token);
        $stmt->execute();
        $stmt->close();
        
        setcookie('remember_me', '', time() - 3600, '/');
    }
}

/**
 * Obtém estatísticas do sistema
 */
function getSystemStats($mysqli) {
    $stats = [
        'total_produtos' => 0,
        'produtos_ativos' => 0,
        'vendas_hoje' => 0,
        'usuarios_ativos' => 0,
        'atividades_hoje' => 0,
        'logins_hoje' => 0,
        'tentativas_bloqueio' => 0
    ];
    
    try {
        // Total de produtos
        $result = $mysqli->query("SELECT COUNT(*) as total FROM produtos");
        if ($result) {
            $row = $result->fetch_assoc();
            $stats['total_produtos'] = $row['total'] ?? 0;
        }
        
        // Produtos ativos
        $result = $mysqli->query("SELECT COUNT(*) as total FROM produtos WHERE ativo = 1");
        if ($result) {
            $row = $result->fetch_assoc();
            $stats['produtos_ativos'] = $row['total'] ?? 0;
        }
        
        // Vendas hoje
        $today = date('Y-m-d');
        $result = $mysqli->query("
            SELECT COUNT(*) as total FROM vendas 
            WHERE DATE(data_venda) = '$today' AND status = 'concluida'
        ");
        if ($result) {
            $row = $result->fetch_assoc();
            $stats['vendas_hoje'] = $row['total'] ?? 0;
        }
        
        // Usuários ativos
        $result = $mysqli->query("SELECT COUNT(*) as total FROM usuarios WHERE ativo = 1");
        if ($result) {
            $row = $result->fetch_assoc();
            $stats['usuarios_ativos'] = $row['total'] ?? 0;
        }
        
        // Atividades hoje
        $result = $mysqli->query("
            SELECT COUNT(*) as total FROM user_activities 
            WHERE DATE(activity_time) = '$today'
        ");
        if ($result) {
            $row = $result->fetch_assoc();
            $stats['atividades_hoje'] = $row['total'] ?? 0;
        }
        
        // Logins hoje
        $result = $mysqli->query("
            SELECT COUNT(*) as total FROM login_attempts 
            WHERE DATE(attempt_time) = '$today' AND success = 1
        ");
        if ($result) {
            $row = $result->fetch_assoc();
            $stats['logins_hoje'] = $row['total'] ?? 0;
        }
        
        // Tentativas de bloqueio
        $time_limit = date('Y-m-d H:i:s', time() - LOCKOUT_TIME);
        $result = $mysqli->query("
            SELECT COUNT(*) as total FROM login_attempts 
            WHERE attempt_time > '$time_limit' AND success = 0
        ");
        if ($result) {
            $row = $result->fetch_assoc();
            $stats['tentativas_bloqueio'] = $row['total'] ?? 0;
        }
        
    } catch (Exception $e) {
        error_log("Erro ao obter estatísticas: " . $e->getMessage());
    }
    
    return $stats;
}

/**
 * Verifica modo de manutenção
 */
function checkMaintenanceMode($mysqli) {
    // Implementação básica - você pode criar uma tabela de configurações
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
           (time() - $_SESSION['ultima_atividade'] < SESSION_TIMEOUT) &&
           (isset($_SESSION['ip_address']) && $_SESSION['ip_address'] === getClientIP());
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
function isUserAdmin($mysqli, $identifier = null) {
    if ($identifier === null && isset($_SESSION['nivel_acesso'])) {
        return $_SESSION['nivel_acesso'] === 'admin';
    }
    
    $usuario = findUserByIdentifier($mysqli, $identifier);
    return $usuario && $usuario['nivel_acesso'] === 'admin';
}

/**
 * Verifica nível de acesso
 */
function hasAccessLevel($required_level) {
    if (!isset($_SESSION['nivel_acesso'])) {
        return false;
    }
    
    $hierarchy = [
        'admin' => 5,
        'gerente' => 4,
        'supervisor' => 3,
        'vendedor' => 2,
        'auxiliar' => 1,
        'funcionario' => 0
    ];
    
    $user_level = $hierarchy[$_SESSION['nivel_acesso']] ?? 0;
    $required_level_value = $hierarchy[$required_level] ?? 0;
    
    return $user_level >= $required_level_value;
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
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    logLoginAttempt($mysqli, $ip_address, $usuario['id'], 1, $user_agent);
    
    // Atualizar última atividade
    updateLastActivity($mysqli, $usuario['id']);
    
    // Configurar sessão
    $_SESSION['usuario_id'] = $usuario['id'];
    $_SESSION['email'] = $usuario['email'];
    $_SESSION['nome'] = $usuario['nome'];
    $_SESSION['nivel_acesso'] = $usuario['nivel_acesso'];
    $_SESSION['ultima_atividade'] = time();
    $_SESSION['ip_address'] = $ip_address;
    $_SESSION['user_agent'] = $user_agent;
    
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
        WHERE email = ? AND token = ? AND expires_at > NOW() AND used = 0
        LIMIT 1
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
function sendResetEmail($mysqli, $email, $token) {
    $reset_link = "https://" . $_SERVER['HTTP_HOST'] . "/reset_password.php?token=" . $token;
    
    // Em produção, você usaria PHPMailer ou função mail()
    error_log("Password reset link for $email: $reset_link");
    
    // Simular envio bem-sucedido
    logSystemEvent($mysqli, 'INFO', 'Email de redefinição enviado', ['email' => $email]);
    
    return true;
}

/**
 * Limpa tokens expirados
 */
function cleanupExpiredTokens($mysqli) {
    $tables = [
        'password_resets' => 'expires_at < NOW()',
        'twofa_codes' => 'expires_at < NOW()',
        'remember_me_tokens' => 'expires_at < NOW()',
        'login_attempts' => 'attempt_time < DATE_SUB(NOW(), INTERVAL 30 DAY)'
    ];
    
    foreach ($tables as $table => $condition) {
        $mysqli->query("DELETE FROM $table WHERE $condition");
    }
}

/**
 * Força logout seguro
 */
function forceLogout($mysqli) {
    if (isset($_SESSION['usuario_id'])) {
        $usuario_id = $_SESSION['usuario_id'];
        
        // Registrar logout
        logActivity($mysqli, $usuario_id, 'LOGOUT', 'Logout forçado do sistema');
        
        // Remove tokens remember me
        removeRememberMeToken($mysqli);
    }
    
    // Limpa sessão
    $_SESSION = [];
    
    // Destroi cookie de sessão
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    
    session_destroy();
}

/**
 * Gera senha segura
 */
function generateSecurePassword($length = 12) {
    $chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*()_-=+;:,.?';
    $password = '';
    
    for ($i = 0; $i < $length; $i++) {
        $password .= $chars[random_int(0, strlen($chars) - 1)];
    }
    
    return $password;
}

// ADICIONADO: Verificação de segurança por headers
function validateSecurityHeaders() {
    $headers = [
        'X-Frame-Options' => 'DENY',
        'X-Content-Type-Options' => 'nosniff',
        'X-XSS-Protection' => '1; mode=block',
        'Referrer-Policy' => 'strict-origin-when-cross-origin',
        'Permissions-Policy' => 'geolocation=(), microphone=(), camera=()'
    ];
    
    foreach ($headers as $header => $value) {
        if (!headers_sent()) {
            header("$header: $value");
        }
    }
}

// ADICIONADO: Prevenir ataques de timing
function secureStringCompare($string1, $string2) {
    if (function_exists('hash_equals')) {
        return hash_equals($string1, $string2);
    }
    
    $len1 = strlen($string1);
    $len2 = strlen($string2);
    
    if ($len1 !== $len2) {
        return false;
    }
    
    $result = 0;
    for ($i = 0; $i < $len1; $i++) {
        $result |= ord($string1[$i]) ^ ord($string2[$i]);
    }
    
    return $result === 0;
}

// ADICIONADO: Sanitização avançada para SQL
function sqlEscapeLike($string) {
    $search = ['%', '_', '\\'];
    $replace = ['\%', '\_', '\\\\'];
    return str_replace($search, $replace, $string);
}

// ADICIONADO: Validar formato de telefone
function validatePhoneNumber($phone) {
    // Remove todos os caracteres não numéricos
    $cleanPhone = preg_replace('/[^0-9]/', '', $phone);
    
    // Verifica se tem entre 9 e 15 dígitos (formato internacional)
    if (strlen($cleanPhone) < 9 || strlen($cleanPhone) > 15) {
        return false;
    }
    
    // Verifica se começa com código de país (opcional)
    return preg_match('/^(\+?[1-9]\d{0,2})?\d{9,15}$/', $cleanPhone);
}

// ADICIONADO: Criptografia de dados sensíveis
function encryptSensitiveData($data, $key = null) {
    if ($key === null) {
        $key = openssl_random_pseudo_bytes(32);
    }
    
    $iv = openssl_random_pseudo_bytes(openssl_cipher_iv_length('aes-256-cbc'));
    $encrypted = openssl_encrypt($data, 'aes-256-cbc', $key, 0, $iv);
    
    return base64_encode($encrypted . '::' . $iv);
}

// ADICIONADO: Descriptografar dados sensíveis
function decryptSensitiveData($data, $key) {
    list($encrypted_data, $iv) = explode('::', base64_decode($data), 2);
    return openssl_decrypt($encrypted_data, 'aes-256-cbc', $key, 0, $iv);
}

// ADICIONADO: Geração de códigos de segurança
function generateSecurityCode($length = 8, $includeSpecial = false) {
    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'; // Remove caracteres ambíguos
    if ($includeSpecial) {
        $chars .= '!@#$%^&*';
    }
    
    $code = '';
    $max = strlen($chars) - 1;
    
    for ($i = 0; $i < $length; $i++) {
        $code .= $chars[random_int(0, $max)];
    }
    
    return $code;
}

// ADICIONADO: Verificação de força da senha
function checkPasswordStrength($password) {
    $strength = 0;
    $feedback = [];
    
    // Comprimento mínimo
    if (strlen($password) >= 8) {
        $strength += 1;
    } else {
        $feedback[] = 'A senha deve ter pelo menos 8 caracteres';
    }
    
    // Contém letra minúscula
    if (preg_match('/[a-z]/', $password)) {
        $strength += 1;
    } else {
        $feedback[] = 'Adicione pelo menos uma letra minúscula';
    }
    
    // Contém letra maiúscula
    if (preg_match('/[A-Z]/', $password)) {
        $strength += 1;
    } else {
        $feedback[] = 'Adicione pelo menos uma letra maiúscula';
    }
    
    // Contém número
    if (preg_match('/[0-9]/', $password)) {
        $strength += 1;
    } else {
        $feedback[] = 'Adicione pelo menos um número';
    }
    
    // Contém caractere especial
    if (preg_match('/[!@#$%^&*()\-_=+{};:,<.>]/', $password)) {
        $strength += 1;
    } else {
        $feedback[] = 'Adicione pelo menos um caractere especial';
    }
    
    return [
        'strength' => $strength,
        'max_strength' => 5,
        'feedback' => $feedback,
        'is_strong' => $strength >= 4
    ];
}

// ADICIONADO: Validação de upload de arquivos
function validateFileUpload($file, $allowedTypes = [], $maxSize = 5242880) {
    $errors = [];
    
    // Verifica se houve erro no upload
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $uploadErrors = [
            UPLOAD_ERR_INI_SIZE => 'O arquivo excede o tamanho máximo permitido pelo servidor',
            UPLOAD_ERR_FORM_SIZE => 'O arquivo excede o tamanho máximo permitido pelo formulário',
            UPLOAD_ERR_PARTIAL => 'O arquivo foi enviado parcialmente',
            UPLOAD_ERR_NO_FILE => 'Nenhum arquivo foi enviado',
            UPLOAD_ERR_NO_TMP_DIR => 'Pasta temporária não encontrada',
            UPLOAD_ERR_CANT_WRITE => 'Falha ao gravar arquivo no disco',
            UPLOAD_ERR_EXTENSION => 'Uma extensão PHP interrompeu o upload'
        ];
        
        $errors[] = $uploadErrors[$file['error']] ?? 'Erro desconhecido no upload';
        return ['valid' => false, 'errors' => $errors];
    }
    
    // Verifica tamanho do arquivo
    if ($file['size'] > $maxSize) {
        $errors[] = 'O arquivo é muito grande. Tamanho máximo: ' . ($maxSize / 1024 / 1024) . 'MB';
    }
    
    // Verifica tipo do arquivo
    if (!empty($allowedTypes)) {
        $fileType = mime_content_type($file['tmp_name']);
        if (!in_array($fileType, $allowedTypes)) {
            $errors[] = 'Tipo de arquivo não permitido. Tipos aceitos: ' . implode(', ', $allowedTypes);
        }
    }
    
    // Verifica extensão do arquivo
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $dangerousExtensions = ['php', 'phtml', 'php3', 'php4', 'php5', 'php7', 'phps', 'cgi', 'pl', 'asp', 'aspx', 'jsp'];
    
    if (in_array($extension, $dangerousExtensions)) {
        $errors[] = 'Extensão de arquivo perigosa detectada';
    }
    
    // Verifica se é uma imagem real
    if (strpos($file['type'], 'image/') === 0) {
        $imageInfo = getimagesize($file['tmp_name']);
        if ($imageInfo === false) {
            $errors[] = 'O arquivo enviado não é uma imagem válida';
        }
    }
    
    return [
        'valid' => empty($errors),
        'errors' => $errors,
        'extension' => $extension,
        'mime_type' => $file['type'] ?? null
    ];
}

// ADICIONADO: Sanitização de nome de arquivo
function sanitizeFilename($filename) {
    // Remove caracteres perigosos
    $filename = preg_replace('/[^a-zA-Z0-9\.\-\_]/', '', $filename);
    
    // Remove múltiplos pontos
    $filename = preg_replace('/\.+/', '.', $filename);
    
    // Garante extensão segura
    $parts = explode('.', $filename);
    if (count($parts) > 1) {
        $extension = array_pop($parts);
        $name = implode('.', $parts);
        
        // Extensões perigosas
        $dangerousExtensions = ['php', 'phtml', 'php3', 'php4', 'php5', 'php7', 'phps', 'cgi', 'pl', 'asp', 'aspx', 'jsp'];
        
        if (in_array(strtolower($extension), $dangerousExtensions)) {
            $extension = 'txt'; // Altera para extensão segura
        }
        
        $filename = $name . '.' . $extension;
    }
    
    // Limita tamanho do nome
    if (strlen($filename) > 255) {
        $filename = substr($filename, 0, 255);
    }
    
    return $filename;
}

// ADICIONADO: Verificação de acesso a página
function requireLogin($requiredLevel = null, $mysqli = null) {
    if (!isUserLoggedIn()) {
        $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
        header('Location: login.php');
        exit();
    }
    
    if ($requiredLevel !== null) {
        if ($mysqli && !isUserAdmin($mysqli)) {
            if (!hasAccessLevel($requiredLevel)) {
                $_SESSION['error'] = 'Acesso negado. Você não tem permissão para acessar esta página.';
                header('Location: dashboard.php');
                exit();
            }
        } elseif (!hasAccessLevel($requiredLevel)) {
            $_SESSION['error'] = 'Acesso negado. Você não tem permissão para acessar esta página.';
            header('Location: dashboard.php');
            exit();
        }
    }
}

// ADICIONADO: Log de atividade de segurança
function logSecurityEvent($mysqli, $eventType, $details = '', $userId = null) {
    $securityEvents = [
        'LOGIN_ATTEMPT' => 'Tentativa de login',
        'LOGIN_SUCCESS' => 'Login bem-sucedido',
        'LOGIN_FAILED' => 'Login falhou',
        'LOGOUT' => 'Logout',
        'PASSWORD_CHANGE' => 'Senha alterada',
        'PROFILE_UPDATE' => 'Perfil atualizado',
        'ACCESS_DENIED' => 'Acesso negado',
        'FILE_UPLOAD' => 'Upload de arquivo',
        'DATA_EXPORT' => 'Exportação de dados',
        'SETTINGS_CHANGE' => 'Configurações alteradas'
    ];
    
    $eventDescription = $securityEvents[$eventType] ?? $eventType;
    
    return logSystemEvent(
        $mysqli,
        'WARNING',
        $eventDescription,
        ['details' => $details, 'event_type' => $eventType],
        $userId ?? ($_SESSION['usuario_id'] ?? null)
    );
}

// ADICIONADO: Detecção de atividade suspeita
function detectSuspiciousActivity($mysqli, $userId, $activity) {
    $suspiciousPatterns = [
        '/senha|password|credencial/i',
        '/admin|root|superuser/i',
        '/delete|drop|truncate/i',
        '/union|select.*from|insert.*into/i',
        '/script|alert|onload/i',
        '/http:|https:|ftp:|file:/i'
    ];
    
    foreach ($suspiciousPatterns as $pattern) {
        if (preg_match($pattern, $activity)) {
            logSecurityEvent($mysqli, 'SUSPICIOUS_ACTIVITY', "Atividade suspeita detectada: $activity", $userId);
            return true;
        }
    }
    
    return false;
}

// ADICIONADO: Verificação de integridade de sessão
function verifySessionIntegrity() {
    if (!isset($_SESSION['created'])) {
        return false;
    }
    
    // Verifica se o IP mudou
    if (isset($_SESSION['ip_address']) && $_SESSION['ip_address'] !== getClientIP()) {
        logSystemEvent(null, 'WARNING', 'Mudança de IP detectada na sessão', [
            'old_ip' => $_SESSION['ip_address'],
            'new_ip' => getClientIP()
        ]);
        return false;
    }
    
    // Verifica se o User-Agent mudou
    $currentUserAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    if (isset($_SESSION['user_agent']) && $_SESSION['user_agent'] !== $currentUserAgent) {
        logSystemEvent(null, 'WARNING', 'Mudança de User-Agent detectada na sessão', [
            'old_ua' => $_SESSION['user_agent'],
            'new_ua' => $currentUserAgent
        ]);
        return false;
    }
    
    return true;
}

// ADICIONADO: Função de inicialização do sistema de segurança
function initializeSecuritySystem($mysqli) {
    // Inicia sessão segura
    startSecureSession();
    
    // Cria tabelas necessárias (se não existirem)
    createRequiredTables($mysqli);
    
    // Configura headers de segurança
    validateSecurityHeaders();
    
    // Limpeza periódica de tokens expirados (1% chance)
    if (random_int(1, 100) === 1) {
        cleanupExpiredTokens($mysqli);
    }
    
    // Verifica remember me token se não estiver logado
    if (!isUserLoggedIn() && isset($_COOKIE['remember_me'])) {
        handleRememberMeToken($mysqli);
    }
    
    // Atualiza atividade da sessão se logado
    updateSessionActivity();
    
    // Verifica integridade da sessão
    if (isset($_SESSION['usuario_id']) && !verifySessionIntegrity()) {
        session_unset();
        session_destroy();
        startSecureSession();
    }
}

// ADICIONADO: Função para limpar dados sensíveis
function clearSensitiveData() {
    // Limpa variáveis de sessão sensíveis
    unset($_SESSION['csrf_token']);
    unset($_SESSION['csrf_created']);
    
    // Limpa dados temporários
    if (isset($_SESSION['temp_data'])) {
        unset($_SESSION['temp_data']);
    }
    
    // Limpa dados de formulário
    if (isset($_SESSION['form_data'])) {
        unset($_SESSION['form_data']);
    }
}

// ADICIONADO: Backup de segurança dos dados
function createSecurityBackup($mysqli, $backupType = 'partial') {
    $backupData = [];
    $timestamp = date('Y-m-d_H-i-s');
    
    try {
        if ($backupType === 'full') {
            // Backup de todas as tabelas importantes
            $tables = ['usuarios', 'produtos', 'vendas', 'user_activities', 'system_logs'];
            
            foreach ($tables as $table) {
                $result = $mysqli->query("SELECT * FROM $table");
                if ($result) {
                    $backupData[$table] = [];
                    while ($row = $result->fetch_assoc()) {
                        $backupData[$table][] = $row;
                    }
                    $result->free();
                }
            }
        } else {
            // Backup parcial (apenas logs e atividades recentes)
            $backupData['recent_activities'] = [];
            $result = $mysqli->query("
                SELECT * FROM user_activities 
                WHERE activity_time > DATE_SUB(NOW(), INTERVAL 7 DAY)
                ORDER BY activity_time DESC
            ");
            
            if ($result) {
                while ($row = $result->fetch_assoc()) {
                    $backupData['recent_activities'][] = $row;
                }
                $result->free();
            }
            
            $backupData['system_logs'] = [];
            $result = $mysqli->query("
                SELECT * FROM system_logs 
                WHERE created_at > DATE_SUB(NOW(), INTERVAL 7 DAY)
                ORDER BY created_at DESC
            ");
            
            if ($result) {
                while ($row = $result->fetch_assoc()) {
                    $backupData['system_logs'][] = $row;
                }
                $result->free();
            }
        }
        
        // Cria diretório de backup se não existir
        $backupDir = __DIR__ . '/backups/security/';
        if (!file_exists($backupDir)) {
            mkdir($backupDir, 0755, true);
        }
        
        // Salva backup em arquivo
        $backupFile = $backupDir . "security_backup_{$backupType}_{$timestamp}.json";
        file_put_contents($backupFile, json_encode($backupData, JSON_PRETTY_PRINT));
        
        // Limpa backups antigos (mantém apenas os últimos 10)
        $backupFiles = glob($backupDir . "security_backup_*.json");
        if (count($backupFiles) > 10) {
            usort($backupFiles, function($a, $b) {
                return filemtime($b) - filemtime($a);
            });
            
            for ($i = 10; $i < count($backupFiles); $i++) {
                unlink($backupFiles[$i]);
            }
        }
        
        logSystemEvent($mysqli, 'INFO', "Backup de segurança criado", [
            'type' => $backupType,
            'file' => $backupFile,
            'size' => filesize($backupFile)
        ]);
        
        return $backupFile;
        
    } catch (Exception $e) {
        logSystemEvent($mysqli, 'ERROR', "Falha ao criar backup de segurança", [
            'error' => $e->getMessage(),
            'type' => $backupType
        ]);
        return false;
    }
}

// ADICIONADO: Monitoramento de saúde do sistema
function checkSystemHealth($mysqli) {
    $health = [
        'status' => 'healthy',
        'issues' => [],
        'metrics' => []
    ];
    
    try {
        // Verifica uso de disco
        $diskUsage = disk_free_space(__DIR__) / disk_total_space(__DIR__) * 100;
        $health['metrics']['disk_usage'] = round(100 - $diskUsage, 2);
        
        if ($health['metrics']['disk_usage'] > 90) {
            $health['status'] = 'warning';
            $health['issues'][] = 'Uso de disco acima de 90%';
        }
        
        // Verifica tentativas de login bloqueadas recentes
        $timeLimit = date('Y-m-d H:i:s', time() - 3600); // Última hora
        $result = $mysqli->query("
            SELECT COUNT(*) as blocked_attempts 
            FROM login_attempts 
            WHERE attempt_time > '$timeLimit' AND success = 0
        ");
        
        if ($result) {
            $row = $result->fetch_assoc();
            $blockedAttempts = $row['blocked_attempts'] ?? 0;
            $health['metrics']['blocked_attempts_last_hour'] = $blockedAttempts;
            
            if ($blockedAttempts > 50) {
                $health['status'] = 'warning';
                $health['issues'][] = "Muitas tentativas de login bloqueadas: $blockedAttempts";
            }
        }
        
        // Verifica sessões ativas
        $result = $mysqli->query("
            SELECT COUNT(*) as active_sessions 
            FROM usuarios 
            WHERE ultima_atividade > DATE_SUB(NOW(), INTERVAL 1 HOUR)
        ");
        
        if ($result) {
            $row = $result->fetch_assoc();
            $health['metrics']['active_sessions'] = $row['active_sessions'] ?? 0;
        }
        
        // Verifica erros recentes no sistema
        $result = $mysqli->query("
            SELECT COUNT(*) as recent_errors 
            FROM system_logs 
            WHERE level IN ('ERROR', 'CRITICAL') 
            AND created_at > DATE_SUB(NOW(), INTERVAL 1 HOUR)
        ");
        
        if ($result) {
            $row = $result->fetch_assoc();
            $recentErrors = $row['recent_errors'] ?? 0;
            $health['metrics']['recent_errors'] = $recentErrors;
            
            if ($recentErrors > 10) {
                $health['status'] = 'critical';
                $health['issues'][] = "Muitos erros no sistema: $recentErrors";
            }
        }
        
    } catch (Exception $e) {
        $health['status'] = 'error';
        $health['issues'][] = "Erro ao verificar saúde do sistema: " . $e->getMessage();
    }
    
    return $health;
}

// ADICIONADO: Função para gerar relatório de segurança
function generateSecurityReport($mysqli, $period = 'daily') {
    $report = [
        'period' => $period,
        'generated_at' => date('Y-m-d H:i:s'),
        'summary' => [],
        'details' => []
    ];
    
    try {
        $startDate = '';
        $endDate = date('Y-m-d H:i:s');
        
        switch ($period) {
            case 'daily':
                $startDate = date('Y-m-d 00:00:00');
                break;
            case 'weekly':
                $startDate = date('Y-m-d 00:00:00', strtotime('-7 days'));
                break;
            case 'monthly':
                $startDate = date('Y-m-d 00:00:00', strtotime('-30 days'));
                break;
            default:
                $startDate = date('Y-m-d 00:00:00', strtotime('-1 day'));
        }
        
        // Estatísticas de login
        $result = $mysqli->query("
            SELECT 
                COUNT(*) as total_attempts,
                SUM(success = 1) as successful_logins,
                SUM(success = 0) as failed_logins,
                COUNT(DISTINCT ip_address) as unique_ips
            FROM login_attempts 
            WHERE attempt_time BETWEEN '$startDate' AND '$endDate'
        ");
        
        if ($result) {
            $row = $result->fetch_assoc();
            $report['summary']['login_attempts'] = $row;
        }
        
        // Atividades do usuário
        $result = $mysqli->query("
            SELECT activity_type, COUNT(*) as count 
            FROM user_activities 
            WHERE activity_time BETWEEN '$startDate' AND '$endDate'
            GROUP BY activity_type 
            ORDER BY count DESC
            LIMIT 10
        ");
        
        if ($result) {
            $report['details']['top_activities'] = [];
            while ($row = $result->fetch_assoc()) {
                $report['details']['top_activities'][] = $row;
            }
        }
        
        // Logs do sistema
        $result = $mysqli->query("
            SELECT level, COUNT(*) as count 
            FROM system_logs 
            WHERE created_at BETWEEN '$startDate' AND '$endDate'
            GROUP BY level 
            ORDER BY FIELD(level, 'CRITICAL', 'ERROR', 'WARNING', 'INFO')
        ");
        
        if ($result) {
            $report['details']['system_logs'] = [];
            while ($row = $result->fetch_assoc()) {
                $report['details']['system_logs'][] = $row;
            }
        }
        
        // IPs suspeitos
        $result = $mysqli->query("
            SELECT 
                ip_address,
                COUNT(*) as attempts,
                SUM(success = 0) as failed_attempts
            FROM login_attempts 
            WHERE attempt_time BETWEEN '$startDate' AND '$endDate'
            GROUP BY ip_address 
            HAVING failed_attempts > 5
            ORDER BY failed_attempts DESC
            LIMIT 10
        ");
        
        if ($result) {
            $report['details']['suspicious_ips'] = [];
            while ($row = $result->fetch_assoc()) {
                $report['details']['suspicious_ips'][] = $row;
            }
        }
        
        logSystemEvent($mysqli, 'INFO', "Relatório de segurança gerado", [
            'period' => $period,
            'report_size' => strlen(json_encode($report))
        ]);
        
    } catch (Exception $e) {
        logSystemEvent($mysqli, 'ERROR', "Falha ao gerar relatório de segurança", [
            'error' => $e->getMessage(),
            'period' => $period
        ]);
    }
    
    return $report;
}

// ADICIONADO: Função para exportar dados de segurança
function exportSecurityData($mysqli, $format = 'json') {
    $exportData = [];
    
    try {
        // Dados de login
        $result = $mysqli->query("
            SELECT * FROM login_attempts 
            WHERE attempt_time > DATE_SUB(NOW(), INTERVAL 30 DAY)
            ORDER BY attempt_time DESC
        ");
        
        if ($result) {
            $exportData['login_attempts'] = [];
            while ($row = $result->fetch_assoc()) {
                $exportData['login_attempts'][] = $row;
            }
            $result->free();
        }
        
        // Logs do sistema
        $result = $mysqli->query("
            SELECT * FROM system_logs 
            WHERE created_at > DATE_SUB(NOW(), INTERVAL 30 DAY)
            ORDER BY created_at DESC
        ");
        
        if ($result) {
            $exportData['system_logs'] = [];
            while ($row = $result->fetch_assoc()) {
                $exportData['system_logs'][] = $row;
            }
            $result->free();
        }
        
        if ($format === 'csv') {
            // Converte para CSV
            $csvData = '';
            foreach ($exportData as $table => $rows) {
                $csvData .= "=== $table ===\n";
                if (!empty($rows)) {
                    // Cabeçalho
                    $csvData .= implode(',', array_keys($rows[0])) . "\n";
                    
                    // Dados
                    foreach ($rows as $row) {
                        $csvData .= implode(',', array_map(function($value) {
                            return '"' . str_replace('"', '""', $value) . '"';
                        }, $row)) . "\n";
                    }
                }
                $csvData .= "\n";
            }
            
            return $csvData;
        } else {
            // JSON por padrão
            return json_encode($exportData, JSON_PRETTY_PRINT);
        }
        
    } catch (Exception $e) {
        logSystemEvent($mysqli, 'ERROR', "Falha ao exportar dados de segurança", [
            'error' => $e->getMessage(),
            'format' => $format
        ]);
        return false;
    }
}

// Inicialização automática quando o arquivo é incluído
if (isset($mysqli) && is_object($mysqli) && get_class($mysqli) === 'mysqli') {
    initializeSecuritySystem($mysqli);
}
?>