<?php
/**
 * Sistema de Autenticação - Funções Atualizadas
 * Compatível com login.php avançado e todas as novas funcionalidades
 */

// Configurações de segurança
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOCKOUT_TIME', 900); // 15 minutos
define('SESSION_TIMEOUT', 3600); // 1 hora
define('TOKEN_EXPIRY_DAYS', 30);
define('TWO_FA_CODE_EXPIRY', 600); // 10 minutos - CORREÇÃO AQUI

/**
 * Inicializar sessão segura
 */
function startSecureSession() {
    if (session_status() == PHP_SESSION_NONE) {
        // Configurações de segurança para sessões
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'domain' => '',
            'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on',
            'httponly' => true,
            'samesite' => 'Strict'
        ]);
        
        ini_set('session.cookie_httponly', 1);
        ini_set('session.cookie_secure', isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 1 : 0);
        ini_set('session.use_strict_mode', 1);
        ini_set('session.use_only_cookies', 1);
        
        @session_start();
        
        // Verificar se a sessão foi iniciada com sucesso
        if (session_status() !== PHP_SESSION_ACTIVE) {
            error_log("Falha ao iniciar sessão segura");
            return false;
        }
        
        // Regenerar ID de sessão periodicamente
        if (!isset($_SESSION['last_regeneration'])) {
            @session_regenerate_id(true);
            $_SESSION['last_regeneration'] = time();
        } elseif (time() - $_SESSION['last_regeneration'] > 300) {
            @session_regenerate_id(true);
            $_SESSION['last_regeneration'] = time();
        }
        
        // Proteção contra fixation
        if (!isset($_SESSION['created'])) {
            $_SESSION['created'] = time();
        } elseif (time() - $_SESSION['created'] > 1800) {
            @session_regenerate_id(true);
            $_SESSION['created'] = time();
        }
    }
    
    return true;
}

/**
 * Sanitiza dados de entrada de forma segura
 */
function sanitizeInput($data) {
    if ($data === null) {
        return '';
    }
    
    if (is_array($data)) {
        return array_map('sanitizeInput', $data);
    }
    
    if (!is_scalar($data)) {
        return '';
    }
    
    $data = trim((string)$data);
    
    // Remover barras se magic_quotes estiver ativo (para compatibilidade)
    if (function_exists('get_magic_quotes_gpc') && get_magic_quotes_gpc()) {
        $data = stripslashes($data);
    }
    
    // Sanitizar para HTML
    $data = htmlspecialchars($data, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    
    return $data;
}

/**
 * Redireciona usuário baseado no nível de acesso/cargo
 */
function redirectBasedOnAccessLevel() {
    if (!isset($_SESSION['usuario_id'])) {
        header('Location: login.php');
        exit();
    }
    
    // Prioridade para cargo, depois nível de acesso
    $accessLevel = $_SESSION['cargo'] ?? $_SESSION['nivel_acesso'] ?? 'funcionario';
    
    $redirectMap = [
        'admin' => 'dashboard_admin.php',
        'gerente' => 'dashboard_gerente.php',
        'supervisor' => 'dashboard_supervisor.php',
        'vendedor' => 'dashboard_vendedor.php',
        'auxiliar' => 'dashboard_auxiliar.php',
        'funcionario' => 'dashboard.php'
    ];
    
    $redirectPage = $redirectMap[$accessLevel] ?? 'dashboard.php';
    
    if (!headers_sent()) {
        header("Location: $redirectPage");
        exit();
    } else {
        echo "<script>window.location.href = '$redirectPage';</script>";
        exit();
    }
}

/**
 * Verifica se usuário está logado
 */
function isUserLoggedIn() {
    return isset($_SESSION['usuario_id']) && 
           isset($_SESSION['last_activity']) && 
           (time() - $_SESSION['last_activity']) < SESSION_TIMEOUT;
}

/**
 * Atualiza atividade da sessão
 */
function updateSessionActivity() {
    $_SESSION['last_activity'] = time();
}

/**
 * Verifica se email já existe no sistema
 */
function checkEmailExists($email, $excludeUserId = null) {
    global $mysqli;
    
    if (!$mysqli || !($mysqli instanceof mysqli)) {
        return false;
    }
    
    $sql = "SELECT id FROM usuarios WHERE email = ?";
    $types = "s";
    $params = [$email];
    
    if ($excludeUserId !== null) {
        $sql .= " AND id != ?";
        $types .= "i";
        $params[] = $excludeUserId;
    }
    
    try {
        $stmt = $mysqli->prepare($sql);
        if (!$stmt) {
            return false;
        }
        
        if (count($params) > 0) {
            $stmt->bind_param($types, ...$params);
        }
        
        $stmt->execute();
        $stmt->store_result();
        $exists = $stmt->num_rows > 0;
        $stmt->close();
        
        return $exists;
    } catch (Exception $e) {
        error_log("Erro ao verificar email: " . $e->getMessage());
        return false;
    }
}

/**
 * Verifica se username já existe
 */
function checkUsernameExists($username, $excludeUserId = null) {
    global $mysqli;
    
    if (!$mysqli || !($mysqli instanceof mysqli)) {
        return false;
    }
    
    $sql = "SELECT id FROM usuarios WHERE username = ?";
    $types = "s";
    $params = [$username];
    
    if ($excludeUserId !== null) {
        $sql .= " AND id != ?";
        $types .= "i";
        $params[] = $excludeUserId;
    }
    
    try {
        $stmt = $mysqli->prepare($sql);
        if (!$stmt) {
            return false;
        }
        
        if (count($params) > 0) {
            $stmt->bind_param($types, ...$params);
        }
        
        $stmt->execute();
        $stmt->store_result();
        $exists = $stmt->num_rows > 0;
        $stmt->close();
        
        return $exists;
    } catch (Exception $e) {
        error_log("Erro ao verificar username: " . $e->getMessage());
        return false;
    }
}

/**
 * Avalia força da senha
 */
function validatePasswordStrength($password) {
    if (!is_string($password)) {
        return [
            'score' => 0,
            'strength' => 'fraca',
            'feedback' => ['Senha inválida']
        ];
    }
    
    $score = 0;
    $feedback = [];
    
    // Comprimento
    $length = strlen($password);
    if ($length >= 12) {
        $score += 2;
    } elseif ($length >= 8) {
        $score += 1;
    } else {
        $feedback[] = "Senha muito curta (mínimo 8 caracteres)";
    }
    
    // Letras maiúsculas e minúsculas
    if (preg_match('/[a-z]/', $password) && preg_match('/[A-Z]/', $password)) {
        $score += 1;
    } else {
        $feedback[] = "Use letras maiúsculas e minúsculas";
    }
    
    // Números
    if (preg_match('/\d/', $password)) {
        $score += 1;
    } else {
        $feedback[] = "Adicione números";
    }
    
    // Caracteres especiais
    if (preg_match('/[^a-zA-Z0-9]/', $password)) {
        $score += 1;
    } else {
        $feedback[] = "Adicione caracteres especiais";
    }
    
    // Verifica senhas comuns
    $commonPasswords = ['123456', 'password', '12345678', 'qwerty', '123456789', '1234567', '12345', '1234', '123', 'senha'];
    if (in_array(strtolower($password), $commonPasswords)) {
        $score = 0;
        $feedback[] = "Senha muito comum";
    }
    
    // Determinar força baseada no score
    $strength = 'fraca';
    if ($score >= 4) {
        $strength = 'forte';
    } elseif ($score >= 3) {
        $strength = 'media';
    }
    
    return [
        'score' => $score,
        'strength' => $strength,
        'feedback' => $feedback
    ];
}

/**
 * Gera token seguro
 */
function generateSecureHash($length = 32) {
    try {
        if (function_exists('random_bytes')) {
            return bin2hex(random_bytes($length));
        } elseif (function_exists('openssl_random_pseudo_bytes')) {
            return bin2hex(openssl_random_pseudo_bytes($length));
        } else {
            // Fallback menos seguro (não usar em produção)
            $bytes = '';
            for ($i = 0; $i < $length; $i++) {
                $bytes .= chr(mt_rand(0, 255));
            }
            return bin2hex($bytes);
        }
    } catch (Exception $e) {
        error_log("Erro ao gerar hash seguro: " . $e->getMessage());
        return md5(uniqid(mt_rand(), true) . microtime(true));
    }
}

/**
 * Registra atividades do sistema
 */
function logActivity($mysqli, $usuario_id, $acao, $detalhes = '') {
    if (!$mysqli || !($mysqli instanceof mysqli)) {
        return false;
    }
    
    $ip_address = getClientIP();
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
    
    try {
        $stmt = $mysqli->prepare(
            "INSERT INTO logs_ativ (usuario_id, acao, detalhes, ip, user_agent, data_hora) 
             VALUES (?, ?, ?, ?, ?, NOW())"
        );
        if (!$stmt) {
            error_log("Erro ao preparar statement para log: " . $mysqli->error);
            return false;
        }
        
        $stmt->bind_param("issss", $usuario_id, $acao, $detalhes, $ip_address, $user_agent);
        $result = $stmt->execute();
        $stmt->close();
        
        return $result;
    } catch (Exception $e) {
        error_log("Erro ao registrar atividade: " . $e->getMessage());
        return false;
    }
}

/**
 * Configura token de "Lembrar-me" (sistema melhorado)
 */
function setRememberToken($mysqli, $usuario_id) {
    if (!$mysqli || !($mysqli instanceof mysqli)) {
        return false;
    }
    
    $token = generateSecureHash();
    $selector = generateSecureHash(16);
    $hashedToken = hash('sha256', $token);
    $expiry = time() + (TOKEN_EXPIRY_DAYS * 24 * 60 * 60);
    
    try {
        // Verificar se tabela existe
        $checkTable = $mysqli->query("SHOW TABLES LIKE 'auth_tokens'");
        if (!$checkTable || $checkTable->num_rows == 0) {
            // Criar tabela se não existir
            $createTable = $mysqli->query("
                CREATE TABLE IF NOT EXISTS auth_tokens (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    selector VARCHAR(32) UNIQUE NOT NULL,
                    hashed_token VARCHAR(64) NOT NULL,
                    usuario_id INT NOT NULL,
                    expira_em DATETIME NOT NULL,
                    data_criacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                )
            ");
        }
        
        // Usar tabela dedicada para tokens de autenticação
        $stmt = $mysqli->prepare(
            "INSERT INTO auth_tokens (selector, hashed_token, usuario_id, expira_em) 
             VALUES (?, ?, ?, FROM_UNIXTIME(?))"
        );
        if (!$stmt) {
            error_log("Erro ao preparar statement para remember token: " . $mysqli->error);
            return false;
        }
        
        $stmt->bind_param("ssii", $selector, $hashedToken, $usuario_id, $expiry);
        
        if ($stmt->execute()) {
            $stmt->close();
            
            // Configurar cookie
            $cookieValue = $selector . ':' . $token;
            $secure = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on';
            
            setcookie(
                'remember_me', 
                $cookieValue, 
                [
                    'expires' => $expiry,
                    'path' => '/',
                    'domain' => '',
                    'secure' => $secure,
                    'httponly' => true,
                    'samesite' => 'Strict'
                ]
            );
            return true;
        }
        
        $stmt->close();
    } catch (Exception $e) {
        error_log("Erro ao definir token: " . $e->getMessage());
    }
    
    return false;
}

/**
 * Processa token de "Lembrar-me" (sistema melhorado)
 */
function handleRememberMeToken($mysqli) {
    if (!$mysqli || !($mysqli instanceof mysqli) || !isset($_COOKIE['remember_me'])) {
        return false;
    }
    
    if (isset($_SESSION['usuario_id'])) {
        return true; // Já está logado
    }
    
    $cookieValue = $_COOKIE['remember_me'];
    if (strpos($cookieValue, ':') === false) {
        // Token malformado, remove cookie
        setcookie('remember_me', '', time() - 3600, '/');
        return false;
    }
    
    list($selector, $token) = explode(':', $cookieValue, 2);
    $hashedToken = hash('sha256', $token);
    
    try {
        $stmt = $mysqli->prepare(
            "SELECT at.usuario_id, u.nome, u.email, u.nivel_acesso, u.cargo, u.foto_perfil 
             FROM auth_tokens at 
             JOIN usuarios u ON at.usuario_id = u.id 
             WHERE at.selector = ? AND at.hashed_token = ? 
             AND at.expira_em > NOW() AND u.ativo = 1"
        );
        if (!$stmt) {
            // Tabela pode não existir, remover cookie
            setcookie('remember_me', '', time() - 3600, '/');
            return false;
        }
        
        $stmt->bind_param("ss", $selector, $hashedToken);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 1) {
            $usuario = $result->fetch_assoc();
            
            // Verificar se o array de usuário é válido
            if (!is_array($usuario) || !isset($usuario['usuario_id'])) {
                $stmt->close();
                return false;
            }
            
            // Configura sessão
            $_SESSION['usuario_id'] = $usuario['usuario_id'];
            $_SESSION['nome'] = $usuario['nome'] ?? '';
            $_SESSION['email'] = $usuario['email'] ?? '';
            $_SESSION['nivel_acesso'] = $usuario['nivel_acesso'] ?? 'funcionario';
            $_SESSION['cargo'] = $usuario['cargo'] ?? '';
            $_SESSION['foto_perfil'] = $usuario['foto_perfil'] ?? '';
            $_SESSION['login_time'] = time();
            $_SESSION['last_activity'] = time();
            
            // Renovar token
            setRememberToken($mysqli, $usuario['usuario_id']);
            
            logActivity($mysqli, $usuario['usuario_id'], 'AUTO_LOGIN', 'Login automático via token');
            
            $stmt->close();
            return true;
        } else {
            // Token inválido, remove cookie
            setcookie('remember_me', '', time() - 3600, '/');
            $stmt->close();
        }
    } catch (Exception $e) {
        error_log("Erro ao processar remember token: " . $e->getMessage());
        setcookie('remember_me', '', time() - 3600, '/');
    }
    
    return false;
}

/**
 * Gera código 2FA
 */
function generate2FACode() {
    try {
        return sprintf("%06d", random_int(0, 999999));
    } catch (Exception $e) {
        // Fallback se random_int não estiver disponível
        return sprintf("%06d", mt_rand(0, 999999));
    }
}

/**
 * Envia código 2FA - CORREÇÃO APLICADA AQUI
 */
function send2FACode($mysqli, $usuario_id, $email) {
    if (!$mysqli || !($mysqli instanceof mysqli)) {
        return false;
    }
    
    $codigo = generate2FACode();
    $expira_em = time() + TWO_FA_CODE_EXPIRY;
    
    try {
        // Verificar se tabela existe
        $checkTable = $mysqli->query("SHOW TABLES LIKE 'codigos_2fa'");
        if (!$checkTable || $checkTable->num_rows == 0) {
            return false;
        }
        
        // Limpar códigos expirados
        $mysqli->query("DELETE FROM codigos_2fa WHERE expira_em < NOW()");
        
        $stmt = $mysqli->prepare(
            "INSERT INTO codigos_2fa (usuario_id, codigo, expira_em) VALUES (?, ?, FROM_UNIXTIME(?))"
        );
        if (!$stmt) {
            error_log("Erro ao preparar statement para 2FA: " . $mysqli->error);
            return false;
        }
        
        $stmt->bind_param("isi", $usuario_id, $codigo, $expira_em);
        
        if ($stmt->execute()) {
            $stmt->close();
            
            // Em produção, integrar com serviço de email/SMS
            // Por enquanto, apenas logamos o código (não fazer isso em produção!)
            if (defined('DEBUG_MODE') && DEBUG_MODE === true) {
                error_log("2FA Code for $email: $codigo (Expires: " . date('Y-m-d H:i:s', $expira_em) . ")");
            }
            
            // Em produção, descomentar e configurar:
            // return sendEmail($email, 'Seu código de verificação', "Seu código é: $codigo");
            
            return true;
        }
        
        $stmt->close();
    } catch (Exception $e) {
        error_log("Erro ao enviar código 2FA: " . $e->getMessage());
    }
    
    return false;
}

/**
 * Verifica código 2FA
 */
function verify2FACode($mysqli, $usuario_id, $codigo) {
    if (!$mysqli || !($mysqli instanceof mysqli)) {
        return false;
    }
    
    try {
        $stmt = $mysqli->prepare(
            "SELECT id FROM codigos_2fa 
             WHERE usuario_id = ? AND codigo = ? AND expira_em > NOW() AND usado = 0"
        );
        if (!$stmt) {
            return false;
        }
        
        $stmt->bind_param("is", $usuario_id, $codigo);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 1) {
            $codigo_data = $result->fetch_assoc();
            
            // Marcar código como usado
            $updateStmt = $mysqli->prepare("UPDATE codigos_2fa SET usado = 1 WHERE id = ?");
            if ($updateStmt) {
                $updateStmt->bind_param("i", $codigo_data['id']);
                $updateStmt->execute();
                $updateStmt->close();
            }
            
            $stmt->close();
            return true;
        }
        
        $stmt->close();
    } catch (Exception $e) {
        error_log("Erro ao verificar código 2FA: " . $e->getMessage());
    }
    
    return false;
}

/**
 * Verifica tentativas de login
 */
function checkLoginAttempts($mysqli, $ip_address) {
    if (!$mysqli || !($mysqli instanceof mysqli)) {
        return ['tentativas' => 0, 'ultima_tentativa' => null];
    }
    
    $timeThreshold = time() - 3600; // Última hora
    
    try {
        // Verificar se tabela existe
        $checkTable = $mysqli->query("SHOW TABLES LIKE 'tentativas_login'");
        if (!$checkTable || $checkTable->num_rows == 0) {
            return ['tentativas' => 0, 'ultima_tentativa' => null];
        }
        
        $stmt = $mysqli->prepare(
            "SELECT COUNT(*) as tentativas, MAX(data_hora) as ultima_tentativa 
             FROM tentativas_login 
             WHERE ip_address = ? AND data_hora > FROM_UNIXTIME(?)"
        );
        if (!$stmt) {
            return ['tentativas' => 0, 'ultima_tentativa' => null];
        }
        
        $stmt->bind_param("si", $ip_address, $timeThreshold);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result) {
            $data = $result->fetch_assoc();
            $stmt->close();
            return [
                'tentativas' => $data['tentativas'] ?? 0,
                'ultima_tentativa' => $data['ultima_tentativa'] ?? null
            ];
        }
        
        $stmt->close();
    } catch (Exception $e) {
        error_log("Erro ao verificar tentativas de login: " . $e->getMessage());
    }
    
    return ['tentativas' => 0, 'ultima_tentativa' => null];
}

/**
 * Registra tentativa de login
 */
function logLoginAttempt($mysqli, $ip_address, $usuario_id = null, $sucesso = 0) {
    if (!$mysqli || !($mysqli instanceof mysqli)) {
        return false;
    }
    
    try {
        // Verificar se tabela existe
        $checkTable = $mysqli->query("SHOW TABLES LIKE 'tentativas_login'");
        if (!$checkTable || $checkTable->num_rows == 0) {
            // Criar tabela se não existir
            $createTable = $mysqli->query("
                CREATE TABLE IF NOT EXISTS tentativas_login (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    ip_address VARCHAR(45) NOT NULL,
                    usuario_id INT,
                    sucesso BOOLEAN DEFAULT 0,
                    data_hora TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                )
            ");
        }
        
        $stmt = $mysqli->prepare(
            "INSERT INTO tentativas_login (ip_address, usuario_id, sucesso) VALUES (?, ?, ?)"
        );
        if (!$stmt) {
            return false;
        }
        
        // Converter null para NULL no MySQL
        if ($usuario_id === null) {
            $stmt->bind_param("sii", $ip_address, $usuario_id, $sucesso);
        } else {
            $stmt->bind_param("sii", $ip_address, $usuario_id, $sucesso);
        }
        
        $result = $stmt->execute();
        $stmt->close();
        
        return $result;
    } catch (Exception $e) {
        error_log("Erro ao registrar tentativa de login: " . $e->getMessage());
        return false;
    }
}

/**
 * Busca usuário por email ou username
 */
function findUserByIdentifier($mysqli, $identifier) {
    if (!$mysqli || !($mysqli instanceof mysqli) || empty($identifier)) {
        return null;
    }
    
    try {
        $stmt = $mysqli->prepare(
            "SELECT id, nome, email, senha, nivel_acesso, cargo, foto_perfil, ativo, usa_2fa 
             FROM usuarios 
             WHERE (email = ? OR username = ?) AND ativo = 1 LIMIT 1"
        );
        if (!$stmt) {
            return null;
        }
        
        $stmt->bind_param("ss", $identifier, $identifier);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 1) {
            $usuario = $result->fetch_assoc();
            $stmt->close();
            return $usuario;
        }
        
        $stmt->close();
    } catch (Exception $e) {
        error_log("Erro ao buscar usuário: " . $e->getMessage());
    }
    
    return null;
}

/**
 * Completa processo de login
 */
function completeLogin($mysqli, $usuario, $lembrar = false) {
    if (!$mysqli || !($mysqli instanceof mysqli) || !is_array($usuario) || !isset($usuario['id'])) {
        return false;
    }
    
    // Atualizar tentativa de login para sucesso
    $ip_address = getClientIP();
    logLoginAttempt($mysqli, $ip_address, $usuario['id'], 1);
    
    // Atualiza estatísticas de login
    $login_count = (isset($usuario['login_count']) ? (int)$usuario['login_count'] : 0) + 1;
    
    try {
        $stmt = $mysqli->prepare(
            "UPDATE usuarios SET ultimo_login = NOW(), login_count = ? WHERE id = ?"
        );
        if ($stmt) {
            $stmt->bind_param("ii", $login_count, $usuario['id']);
            $stmt->execute();
            $stmt->close();
        }
    } catch (Exception $e) {
        error_log("Erro ao atualizar estatísticas de login: " . $e->getMessage());
    }
    
    // Configura sessão
    $_SESSION['usuario_id'] = $usuario['id'];
    $_SESSION['nome'] = $usuario['nome'] ?? '';
    $_SESSION['email'] = $usuario['email'] ?? '';
    $_SESSION['nivel_acesso'] = $usuario['nivel_acesso'] ?? 'funcionario';
    $_SESSION['cargo'] = $usuario['cargo'] ?? '';
    $_SESSION['foto_perfil'] = $usuario['foto_perfil'] ?? '';
    $_SESSION['login_time'] = time();
    $_SESSION['last_activity'] = time();
    
    // Token "Lembrar-me"
    if ($lembrar) {
        setRememberToken($mysqli, $usuario['id']);
    }
    
    // Log da atividade
    logActivity($mysqli, $usuario['id'], 'LOGIN_SUCCESS', 'Login realizado com sucesso');
    
    // Limpar dados 2FA da sessão se existirem
    unset($_SESSION['2fa_usuario_id']);
    unset($_SESSION['2fa_lembrar']);
    unset($_SESSION['2fa_pre_autenticado']);
    
    // Redirecionar
    redirectBasedOnAccessLevel();
    
    return true;
}

/**
 * Obtém IP do cliente
 */
function getClientIP() {
    $ip_keys = [
        'HTTP_CLIENT_IP',
        'HTTP_X_FORWARDED_FOR',
        'HTTP_X_FORWARDED',
        'HTTP_X_CLUSTER_CLIENT_IP',
        'HTTP_FORWARDED_FOR',
        'HTTP_FORWARDED',
        'REMOTE_ADDR'
    ];
    
    foreach ($ip_keys as $key) {
        if (isset($_SERVER[$key])) {
            $ip_list = explode(',', $_SERVER[$key]);
            foreach ($ip_list as $ip) {
                $ip = trim($ip);
                // Validar endereço IP
                if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                    return $ip;
                }
            }
        }
    }
    
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

/**
 * Cria tabelas necessárias se não existirem
 */
function createRequiredTables($mysqli) {
    if (!$mysqli || !($mysqli instanceof mysqli)) {
        return false;
    }
    
    $tables = [
        "usuarios" => "
            CREATE TABLE IF NOT EXISTS usuarios (
                id INT AUTO_INCREMENT PRIMARY KEY,
                nome VARCHAR(100) NOT NULL,
                email VARCHAR(100) UNIQUE NOT NULL,
                username VARCHAR(50) UNIQUE,
                senha VARCHAR(255) NOT NULL,
                nivel_acesso ENUM('admin', 'gerente', 'vendedor', 'auxiliar', 'funcionario', 'supervisor') DEFAULT 'funcionario',
                cargo VARCHAR(50),
                foto_perfil VARCHAR(255),
                ativo BOOLEAN DEFAULT 1,
                usa_2fa BOOLEAN DEFAULT 0,
                lembrar_token VARCHAR(64),
                lembrar_token_expira DATETIME,
                login_count INT DEFAULT 0,
                ultimo_login DATETIME,
                data_criacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                data_atualizacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            )
        ",
        "codigos_2fa" => "
            CREATE TABLE IF NOT EXISTS codigos_2fa (
                id INT AUTO_INCREMENT PRIMARY KEY,
                usuario_id INT NOT NULL,
                codigo VARCHAR(6) NOT NULL,
                expira_em DATETIME NOT NULL,
                usado TINYINT DEFAULT 0,
                data_criacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_usuario_codigo (usuario_id, codigo, usado),
                INDEX idx_expira (expira_em)
            )
        ",
        "tentativas_login" => "
            CREATE TABLE IF NOT EXISTS tentativas_login (
                id INT AUTO_INCREMENT PRIMARY KEY,
                ip_address VARCHAR(45) NOT NULL,
                usuario_id INT,
                sucesso BOOLEAN DEFAULT 0,
                data_hora TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_ip_data (ip_address, data_hora),
                INDEX idx_usuario (usuario_id)
            )
        ",
        "logs_ativ" => "
            CREATE TABLE IF NOT EXISTS logs_ativ (
                id INT AUTO_INCREMENT PRIMARY KEY,
                usuario_id INT NOT NULL,
                acao VARCHAR(50) NOT NULL,
                detalhes TEXT,
                ip VARCHAR(45) NOT NULL,
                user_agent TEXT,
                data_hora TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_usuario (usuario_id),
                INDEX idx_data (data_hora)
            )
        ",
        "auth_tokens" => "
            CREATE TABLE IF NOT EXISTS auth_tokens (
                id INT AUTO_INCREMENT PRIMARY KEY,
                selector VARCHAR(32) UNIQUE NOT NULL,
                hashed_token VARCHAR(64) NOT NULL,
                usuario_id INT NOT NULL,
                expira_em DATETIME NOT NULL,
                data_criacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_selector (selector),
                INDEX idx_expira (expira_em)
            )
        ",
        "configuracoes" => "
            CREATE TABLE IF NOT EXISTS configuracoes (
                id INT AUTO_INCREMENT PRIMARY KEY,
                nome_mercearia VARCHAR(100) NOT NULL DEFAULT 'StockPro',
                telefone VARCHAR(20),
                endereco TEXT,
                moeda VARCHAR(3) DEFAULT 'MZN',
                logo_url VARCHAR(255),
                cor_primaria VARCHAR(7) DEFAULT '#1a73e8',
                cor_secundaria VARCHAR(7) DEFAULT '#4285f4',
                data_atualizacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            )
        ",
        "sistema_config" => "
            CREATE TABLE IF NOT EXISTS sistema_config (
                id INT AUTO_INCREMENT PRIMARY KEY,
                chave VARCHAR(50) UNIQUE NOT NULL,
                valor TEXT,
                data_atualizacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            )
        "
    ];
    
    foreach ($tables as $tableName => $createSQL) {
        try {
            // Verificar se tabela existe
            $check = $mysqli->query("SHOW TABLES LIKE '$tableName'");
            if (!$check || $check->num_rows == 0) {
                if (!$mysqli->query($createSQL)) {
                    error_log("Erro ao criar tabela $tableName: " . $mysqli->error);
                } else {
                    // Inserir dados iniciais para algumas tabelas
                    if ($tableName === 'configuracoes') {
                        $mysqli->query("
                            INSERT INTO configuracoes (nome_mercearia, telefone, endereco) 
                            VALUES ('Mercearia Excelência', '+258 84 123 4567', 'Av. 25 de Setembro, Maputo')
                        ");
                    }
                    
                    if ($tableName === 'sistema_config') {
                        $mysqli->query("
                            INSERT INTO sistema_config (chave, valor) 
                            VALUES 
                            ('manutencao', '0'),
                            ('versao_sistema', '1.0.0'),
                            ('manutencao_mensagem', 'Sistema em manutenção. Volte em breve.')
                        ");
                    }
                }
            }
        } catch (Exception $e) {
            error_log("Erro ao criar tabela $tableName: " . $e->getMessage());
        }
    }
    
    // Inserir usuário admin padrão se não existir
    try {
        $result = $mysqli->query("SELECT COUNT(*) as total FROM usuarios");
        if ($result) {
            $row = $result->fetch_assoc();
            if ($row['total'] == 0) {
                $senha_hash = password_hash('admin123', PASSWORD_DEFAULT);
                $mysqli->query("
                    INSERT INTO usuarios (nome, email, username, senha, nivel_acesso, cargo) 
                    VALUES ('Administrador', 'admin@mercearia.com', 'admin', '$senha_hash', 'admin', 'Administrador do Sistema')
                ");
            }
        }
    } catch (Exception $e) {
        error_log("Erro ao verificar/inserir admin padrão: " . $e->getMessage());
    }
    
    return true;
}

/**
 * Obtém estatísticas do sistema
 */
function getSystemStats($mysqli) {
    if (!$mysqli || !($mysqli instanceof mysqli)) {
        return [
            'usuarios_ativos' => 0,
            'atividades_hoje' => 0,
            'logins_hoje' => 0,
            'total_produtos' => 0,
            'vendas_hoje' => 0
        ];
    }
    
    $stats = [];
    
    try {
        // Usuários ativos
        $result = $mysqli->query("SELECT COUNT(*) as total FROM usuarios WHERE ativo = 1");
        if ($result) {
            $row = $result->fetch_assoc();
            $stats['usuarios_ativos'] = $row['total'] ?? 0;
        } else {
            $stats['usuarios_ativos'] = 0;
        }
        
        // Atividades hoje
        $result = $mysqli->query("SELECT COUNT(*) as total FROM logs_ativ WHERE DATE(data_hora) = CURDATE()");
        if ($result) {
            $row = $result->fetch_assoc();
            $stats['atividades_hoje'] = $row['total'] ?? 0;
        } else {
            $stats['atividades_hoje'] = 0;
        }
        
        // Logins hoje
        $result = $mysqli->query("SELECT COUNT(DISTINCT ip_address) as total FROM tentativas_login WHERE DATE(data_hora) = CURDATE() AND sucesso = 1");
        if ($result) {
            $row = $result->fetch_assoc();
            $stats['logins_hoje'] = $row['total'] ?? 0;
        } else {
            $stats['logins_hoje'] = 0;
        }
        
        // Total de produtos (verifica se tabela existe)
        $checkTable = $mysqli->query("SHOW TABLES LIKE 'produtos'");
        if ($checkTable && $checkTable->num_rows > 0) {
            $result = $mysqli->query("SELECT COUNT(*) as total FROM produtos WHERE ativo = 1");
            if ($result) {
                $row = $result->fetch_assoc();
                $stats['total_produtos'] = $row['total'] ?? 0;
            } else {
                $stats['total_produtos'] = 0;
            }
        } else {
            $stats['total_produtos'] = 0;
        }
        
        // Vendas hoje (verifica se tabela existe)
        $checkTable = $mysqli->query("SHOW TABLES LIKE 'vendas'");
        if ($checkTable && $checkTable->num_rows > 0) {
            $result = $mysqli->query("SELECT COUNT(*) as total FROM vendas WHERE DATE(data_venda) = CURDATE()");
            if ($result) {
                $row = $result->fetch_assoc();
                $stats['vendas_hoje'] = $row['total'] ?? 0;
            } else {
                $stats['vendas_hoje'] = 0;
            }
        } else {
            $stats['vendas_hoje'] = 0;
        }
        
    } catch (Exception $e) {
        error_log("Erro ao obter estatísticas do sistema: " . $e->getMessage());
        
        // Retornar valores padrão em caso de erro
        return [
            'usuarios_ativos' => 0,
            'atividades_hoje' => 0,
            'logins_hoje' => 0,
            'total_produtos' => 0,
            'vendas_hoje' => 0
        ];
    }
    
    return $stats;
}

/**
 * Verifica modo de manutenção
 */
function checkMaintenanceMode($mysqli) {
    if (!$mysqli || !($mysqli instanceof mysqli)) {
        return false;
    }
    
    try {
        // Verificar se tabela existe
        $checkTable = $mysqli->query("SHOW TABLES LIKE 'sistema_config'");
        if (!$checkTable || $checkTable->num_rows == 0) {
            return false;
        }
        
        $result = $mysqli->query("SELECT valor FROM sistema_config WHERE chave = 'manutencao'");
        if ($result && $row = $result->fetch_assoc()) {
            return $row['valor'] == '1';
        }
    } catch (Exception $e) {
        error_log("Erro ao verificar modo de manutenção: " . $e->getMessage());
    }
    
    return false;
}

/**
 * Verifica se usuário é admin
 */
function isUserAdmin($mysqli, $identifier) {
    if (!$mysqli || !($mysqli instanceof mysqli) || empty($identifier)) {
        return false;
    }
    
    try {
        $stmt = $mysqli->prepare("SELECT nivel_acesso FROM usuarios WHERE (email = ? OR username = ?) AND ativo = 1");
        if (!$stmt) {
            return false;
        }
        
        $stmt->bind_param("ss", $identifier, $identifier);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($user = $result->fetch_assoc()) {
            $stmt->close();
            return ($user['nivel_acesso'] ?? '') === 'admin';
        }
        
        $stmt->close();
    } catch (Exception $e) {
        error_log("Erro ao verificar se usuário é admin: " . $e->getMessage());
    }
    
    return false;
}

/**
 * Ajusta brilho da cor (para gradientes)
 */
function adjustBrightness($hex, $steps) {
    if (empty($hex) || !is_string($hex)) {
        return '#000000';
    }
    
    $steps = max(-255, min(255, (int)$steps));
    $hex = str_replace('#', '', $hex);
    
    if (strlen($hex) == 3) {
        $hex = str_repeat(substr($hex, 0, 1), 2) . 
               str_repeat(substr($hex, 1, 1), 2) . 
               str_repeat(substr($hex, 2, 1), 2);
    }
    
    if (strlen($hex) != 6) {
        return '#000000';
    }
    
    // Converter para RGB
    $r = hexdec(substr($hex, 0, 2));
    $g = hexdec(substr($hex, 1, 2));
    $b = hexdec(substr($hex, 2, 2));
    
    // Ajustar brilho
    $r = max(0, min(255, $r + $steps));
    $g = max(0, min(255, $g + $steps));
    $b = max(0, min(255, $b + $steps));
    
    // Converter de volta para hex
    $r_hex = str_pad(dechex($r), 2, '0', STR_PAD_LEFT);
    $g_hex = str_pad(dechex($g), 2, '0', STR_PAD_LEFT);
    $b_hex = str_pad(dechex($b), 2, '0', STR_PAD_LEFT);
    
    return '#' . $r_hex . $g_hex . $b_hex;
}

/**
 * Valida CSRF token
 */
function validateCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && 
           is_string($_SESSION['csrf_token']) && 
           is_string($token) && 
           hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Gera CSRF token
 */
function generateCSRFToken() {
    if (empty($_SESSION['csrf_token'])) {
        try {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        } catch (Exception $e) {
            // Fallback se random_bytes não estiver disponível
            $_SESSION['csrf_token'] = md5(uniqid(mt_rand(), true) . microtime(true) . session_id());
        }
    }
    return $_SESSION['csrf_token'];
}

/**
 * Limpa dados sensíveis da sessão
 */
function clearAuthSession() {
    $keys = [
        'usuario_id', 'nome', 'email', 'nivel_acesso', 'cargo', 'foto_perfil',
        '2fa_usuario_id', '2fa_lembrar', '2fa_pre_autenticado',
        'login_time', 'last_activity', 'csrf_token'
    ];
    
    foreach ($keys as $key) {
        unset($_SESSION[$key]);
    }
}

/**
 * Força logout
 */
function forceLogout() {
    clearAuthSession();
    
    // Destruir cookie de sessão
    if (isset($_COOKIE[session_name()])) {
        setcookie(session_name(), '', time() - 3600, '/');
    }
    
    // Destruir cookie remember me
    setcookie('remember_me', '', time() - 3600, '/');
    
    // Destruir sessão
    @session_destroy();
    
    // Redirecionar para login
    if (!headers_sent()) {
        header("Location: login.php");
        exit();
    } else {
        echo "<script>window.location.href = 'login.php';</script>";
        exit();
    }
}

/**
 * Valida formato de email
 */
function validateEmail($email) {
    if (!is_string($email) || empty($email)) {
        return false;
    }
    
    // Sanitizar e validar
    $email = filter_var(trim($email), FILTER_SANITIZE_EMAIL);
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Verifica se a senha atende aos requisitos de segurança
 */
function isPasswordSecure($password) {
    if (!is_string($password)) {
        return false;
    }
    
    if (strlen($password) < 8) {
        return false;
    }
    
    // Pelo menos uma letra maiúscula
    if (!preg_match('/[A-Z]/', $password)) {
        return false;
    }
    
    // Pelo menos uma letra minúscula
    if (!preg_match('/[a-z]/', $password)) {
        return false;
    }
    
    // Pelo menos um número
    if (!preg_match('/[0-9]/', $password)) {
        return false;
    }
    
    // Pelo menos um caractere especial
    if (!preg_match('/[^A-Za-z0-9]/', $password)) {
        return false;
    }
    
    return true;
}

/**
 * Gera hash seguro para senha
 */
function generatePasswordHash($password) {
    if (!is_string($password) || empty($password)) {
        return false;
    }
    
    try {
        $options = ['cost' => 12];
        return password_hash($password, PASSWORD_DEFAULT, $options);
    } catch (Exception $e) {
        error_log("Erro ao gerar hash de senha: " . $e->getMessage());
        return false;
    }
}

/**
 * Verifica se o sistema precisa de configuração inicial
 */
function needsInitialSetup($mysqli) {
    if (!$mysqli || !($mysqli instanceof mysqli)) {
        return false;
    }
    
    try {
        // Verificar se existe pelo menos um usuário admin
        $result = $mysqli->query("SELECT COUNT(*) as count FROM usuarios WHERE nivel_acesso = 'admin' AND ativo = 1");
        if ($result) {
            $data = $result->fetch_assoc();
            return ($data['count'] ?? 0) == 0;
        }
    } catch (Exception $e) {
        error_log("Erro ao verificar configuração inicial: " . $e->getMessage());
    }
    
    return false;
}

/**
 * Função auxiliar para verificar conexão MySQLi
 */
function isMysqliValid($mysqli) {
    return $mysqli && ($mysqli instanceof mysqli) && $mysqli->ping();
}

/**
 * Função auxiliar para limpar cache de sessão antigo
 */
function cleanupOldSessions() {
    $session_lifetime = 86400; // 24 horas
    $path = session_save_path();
    
    if (empty($path)) {
        $path = sys_get_temp_dir();
    }
    
    $files = glob("$path/sess_*");
    $now = time();
    
    foreach ($files as $file) {
        if (is_file($file) && ($now - filemtime($file) > $session_lifetime)) {
            @unlink($file);
        }
    }
}

// ADICIONADO: Enviar email de verificação com template HTML
function sendVerificationEmaill($email, $token, $nome, $nome_mercearia) {
    $verificationLink = "http://" . $_SERVER['HTTP_HOST'] . "/verify_email.php?token=" . urlencode($token);
    
    $subject = "Verifique sua conta - " . $nome_mercearia;
    
    $html = "
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset='UTF-8'>
        <meta name='viewport' content='width=device-width, initial-scale=1.0'>
        <title>Verificação de Email</title>
        <style>
            /* Estilos otimizados para email */
            body { 
                font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
                line-height: 1.6; 
                color: #333; 
                margin: 0; 
                padding: 0; 
                background-color: #f4f4f4;
            }
            .container { 
                max-width: 600px; 
                margin: 0 auto; 
                padding: 20px; 
                background-color: #ffffff;
            }
            .header { 
                background: linear-gradient(135deg, #1a73e8 0%, #0d47a1 100%); 
                color: white; 
                padding: 40px 30px; 
                text-align: center; 
                border-radius: 10px 10px 0 0; 
            }
            .header h1 { 
                margin: 0; 
                font-size: 28px; 
                font-weight: 700;
            }
            .content { 
                padding: 40px 30px; 
                background: #f8f9fa; 
                border-radius: 0 0 10px 10px; 
            }
            .button { 
                display: inline-block; 
                padding: 16px 32px; 
                background: linear-gradient(135deg, #1a73e8 0%, #0d47a1 100%); 
                color: white; 
                text-decoration: none; 
                border-radius: 8px; 
                font-weight: bold; 
                font-size: 16px; 
                margin: 20px 0; 
                text-align: center;
            }
            .footer { 
                margin-top: 30px; 
                text-align: center; 
                color: #666; 
                font-size: 12px; 
                border-top: 1px solid #eee; 
                padding-top: 20px;
            }
            .security-note { 
                background: #fff3cd; 
                border-left: 4px solid #ffc107; 
                padding: 15px; 
                margin: 20px 0; 
                border-radius: 4px;
            }
            .link-box { 
                background: #e9ecef; 
                padding: 15px; 
                border-radius: 5px; 
                word-break: break-all; 
                font-family: monospace; 
                font-size: 12px; 
                margin: 20px 0;
            }
            @media only screen and (max-width: 600px) {
                .container { padding: 10px; }
                .header { padding: 30px 20px; }
                .content { padding: 30px 20px; }
                .button { padding: 14px 28px; }
            }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h1>" . htmlspecialchars($nome_mercearia) . "</h1>
                <p style='opacity: 0.9; margin-top: 10px;'>Sistema de Gestão de Estoque</p>
            </div>
            <div class='content'>
                <h2 style='color: #1a73e8; margin-top: 0;'>Olá, " . htmlspecialchars($nome) . "! 👋</h2>
                
                <p>Estamos muito felizes por você se juntar à nossa equipe no <strong>" . htmlspecialchars($nome_mercearia) . "</strong>!</p>
                
                <p>Para ativar sua conta e começar a usar o sistema, precisamos confirmar que este email realmente pertence a você.</p>
                
                <div style='text-align: center; margin: 30px 0;'>
                    <a href='" . $verificationLink . "' class='button'>
                        ✅ Verificar Minha Conta
                    </a>
                </div>
                
                <p>Se o botão acima não funcionar, copie e cole este link no seu navegador:</p>
                <div class='link-box'>
                    " . $verificationLink . "
                </div>
                
                <div class='security-note'>
                    <strong>⚠️ Importante:</strong>
                    <ul style='margin: 10px 0 0 20px; padding: 0;'>
                        <li>Este link expira em <strong>24 horas</strong></li>
                        <li>Não compartilhe este link com ninguém</li>
                        <li>Após a verificação, você poderá fazer login normalmente</li>
                    </ul>
                </div>
                
                <p>Se você tiver alguma dúvida ou precisar de ajuda, entre em contato com nosso suporte.</p>
                
                <p>Atenciosamente,<br>
                <strong>Equipe " . htmlspecialchars($nome_mercearia) . "</strong></p>
                
                <div class='footer'>
                    <p>Este email foi enviado automaticamente. Por favor, não responda.</p>
                    <p>Se você não criou esta conta, ignore este email com segurança.</p>
                    <p>&copy; " . date('Y') . " " . htmlspecialchars($nome_mercearia) . ". Todos os direitos reservados.</p>
                </div>
            </div>
        </div>
    </body>
    </html>
    ";
    
    // Cabeçalhos otimizados para email HTML
    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type: text/html; charset=UTF-8" . "\r\n";
    $headers .= "From: " . htmlspecialchars($nome_mercearia) . " <noreply@" . $_SERVER['HTTP_HOST'] . ">" . "\r\n";
    $headers .= "Reply-To: suporte@" . $_SERVER['HTTP_HOST'] . "\r\n";
    $headers .= "X-Mailer: PHP/" . phpversion() . "\r\n";
    $headers .= "X-Priority: 1 (Highest)\r\n";
    $headers .= "X-MSMail-Priority: High\r\n";
    $headers .= "Importance: High\r\n";
    
    return mail($email, $subject, $html, $headers);
}

// ADICIONADO: Verificar força do username
function validateUsername($username) {
    $result = ['valid' => true, 'message' => ''];
    
    if (strlen($username) < 3) {
        $result['valid'] = false;
        $result['message'] = "Username deve ter pelo menos 3 caracteres!";
    } elseif (strlen($username) > 20) {
        $result['valid'] = false;
        $result['message'] = "Username não pode ter mais de 20 caracteres!";
    } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
        $result['valid'] = false;
        $result['message'] = "Username só pode conter letras, números e underscores!";
    } elseif (preg_match('/^[0-9]/', $username)) {
        $result['valid'] = false;
        $result['message'] = "Username não pode começar com número!";
    }
    
    return $result;
}

// ADICIONADO: Validar idade mínima (18 anos)
function validateAge($data_nascimento) {
    if (empty($data_nascimento)) {
        return ['valid' => true, 'message' => ''];
    }
    
    $birthDate = new DateTime($data_nascimento);
    $today = new DateTime();
    $age = $today->diff($birthDate)->y;
    
    if ($age < 18) {
        return [
            'valid' => false, 
            'message' => "Você deve ter pelo menos 18 anos para se cadastrar!"
        ];
    }
    
    return ['valid' => true, 'message' => ''];
}

// ADICIONADO: Gerar nome de arquivo único para upload
function generateUniqueFilename($originalName, $prefix = 'profile_') {
    $extension = pathinfo($originalName, PATHINFO_EXTENSION);
    $safeExtension = strtolower($extension);
    $timestamp = time();
    $randomString = bin2hex(random_bytes(4));
    
    return $prefix . $timestamp . '_' . $randomString . '.' . $safeExtension;
}

// ADICIONADO: Validar tipo e tamanho de arquivo de imagem
function validateImageFile($file, $maxSize = 2097152) { // 2MB
    $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    
    if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'Erro no upload do arquivo'];
    }
    
    if (!in_array($file['type'], $allowedTypes)) {
        return ['success' => false, 'message' => 'Tipo de arquivo não permitido. Use JPG, PNG, GIF ou WebP'];
    }
    
    if ($file['size'] > $maxSize) {
        return ['success' => false, 'message' => 'Arquivo muito grande. Tamanho máximo: 2MB'];
    }
    
    // Verificar se é realmente uma imagem
    $imageInfo = @getimagesize($file['tmp_name']);
    if (!$imageInfo) {
        return ['success' => false, 'message' => 'O arquivo não é uma imagem válida'];
    }
    
    return ['success' => true, 'message' => 'Arquivo válido'];
}

// ADICIONADO: Processar e otimizar imagem
function processProfileImage($file) {
    $validation = validateImageFile($file);
    if (!$validation['success']) {
        return $validation;
    }
    
    $filename = generateUniqueFilename($file['name']);
    $uploadDir = 'uploads/profile_pictures/';
    
    // Criar diretório se não existir
    if (!file_exists($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    
    $uploadPath = $uploadDir . $filename;
    
    // Mover arquivo
    if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
        // Redimensionar imagem se for muito grande
        $maxWidth = 500;
        $maxHeight = 500;
        
        list($width, $height, $type) = getimagesize($uploadPath);
        
        if ($width > $maxWidth || $height > $maxHeight) {
            $image = null;
            
            switch ($type) {
                case IMAGETYPE_JPEG:
                    $image = imagecreatefromjpeg($uploadPath);
                    break;
                case IMAGETYPE_PNG:
                    $image = imagecreatefrompng($uploadPath);
                    break;
                case IMAGETYPE_GIF:
                    $image = imagecreatefromgif($uploadPath);
                    break;
                case IMAGETYPE_WEBP:
                    $image = imagecreatefromwebp($uploadPath);
                    break;
            }
            
            if ($image) {
                // Calcular novas dimensões
                $ratio = min($maxWidth / $width, $maxHeight / $height);
                $newWidth = (int)($width * $ratio);
                $newHeight = (int)($height * $ratio);
                
                // Criar nova imagem
                $newImage = imagecreatetruecolor($newWidth, $newHeight);
                
                // Preservar transparência para PNG e GIF
                if ($type == IMAGETYPE_PNG || $type == IMAGETYPE_GIF) {
                    imagecolortransparent($newImage, imagecolorallocatealpha($newImage, 0, 0, 0, 127));
                    imagealphablending($newImage, false);
                    imagesavealpha($newImage, true);
                }
                
                // Redimensionar
                imagecopyresampled($newImage, $image, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
                
                // Salvar imagem redimensionada
                switch ($type) {
                    case IMAGETYPE_JPEG:
                        imagejpeg($newImage, $uploadPath, 85);
                        break;
                    case IMAGETYPE_PNG:
                        imagepng($newImage, $uploadPath, 8);
                        break;
                    case IMAGETYPE_GIF:
                        imagegif($newImage, $uploadPath);
                        break;
                    case IMAGETYPE_WEBP:
                        imagewebp($newImage, $uploadPath, 85);
                        break;
                }
                
                imagedestroy($image);
                imagedestroy($newImage);
            }
        }
        
        return ['success' => true, 'filename' => $filename, 'path' => $uploadPath];
    }
    
    return ['success' => false, 'message' => 'Erro ao salvar a imagem'];
}

// ADICIONADO: Verificar disponibilidade de email em tempo real (para AJAX)
function checkEmailAvailability($mysqli, $email) {
    $stmt = $mysqli->prepare("SELECT id FROM usuarios WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->store_result();
    $exists = $stmt->num_rows > 0;
    $stmt->close();
    
    return !$exists; // Retorna true se email estiver disponível
}

// ADICIONADO: Verificar disponibilidade de username em tempo real (para AJAX)
function checkUsernameAvailability($mysqli, $username) {
    $stmt = $mysqli->prepare("SELECT id FROM usuarios WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $stmt->store_result();
    $exists = $stmt->num_rows > 0;
    $stmt->close();
    
    return !$exists; // Retorna true se username estiver disponível
}

// ADICIONADO: Gerar senha temporária
function generateTemporaryPassword($length = 12) {
    $chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*()_-=+;:,.?';
    $password = '';
    
    for ($i = 0; $i < $length; $i++) {
        $password .= $chars[random_int(0, strlen($chars) - 1)];
    }
    
    return $password;
}

// ADICIONADO: Log de tentativas de registro
function logRegistrationAttempt($mysqli, $email, $ip, $success, $reason = '') {
    $stmt = $mysqli->prepare("
        INSERT INTO registration_attempts (email, ip_address, success, reason, attempt_time) 
        VALUES (?, ?, ?, ?, NOW())
    ");
    
    if ($stmt) {
        $stmt->bind_param("ssis", $email, $ip, $success, $reason);
        $stmt->execute();
        $stmt->close();
    }
}

// ADICIONADO: Verificar limite de cadastros por IP
function checkRegistrationLimit($mysqli, $ip, $limit = 5, $hours = 24) {
    $timeLimit = date('Y-m-d H:i:s', strtotime("-$hours hours"));
    
    $stmt = $mysqli->prepare("
        SELECT COUNT(*) as attempts 
        FROM registration_attempts 
        WHERE ip_address = ? AND attempt_time > ?
    ");
    
    $stmt->bind_param("ss", $ip, $timeLimit);
    $stmt->execute();
    $result = $stmt->get_result();
    $data = $result->fetch_assoc();
    $stmt->close();
    
    return ($data['attempts'] ?? 0) < $limit;
}

// ADICIONADO: Criar tabelas adicionais se não existirem
function createAdditionalTables($mysqli) {
    $tables = [
        "registration_attempts" => "
            CREATE TABLE IF NOT EXISTS registration_attempts (
                id INT AUTO_INCREMENT PRIMARY KEY,
                email VARCHAR(100) NOT NULL,
                ip_address VARCHAR(45) NOT NULL,
                success TINYINT(1) DEFAULT 0,
                reason TEXT,
                attempt_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_ip_time (ip_address, attempt_time),
                INDEX idx_email (email)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ",
        
        "email_verifications" => "
            CREATE TABLE IF NOT EXISTS email_verifications (
                id INT AUTO_INCREMENT PRIMARY KEY,
                usuario_id INT NOT NULL,
                token VARCHAR(64) NOT NULL UNIQUE,
                expires_at DATETIME NOT NULL,
                verified TINYINT(1) DEFAULT 0,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_token (token),
                INDEX idx_user (usuario_id),
                INDEX idx_expires (expires_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        "
    ];
    
    foreach ($tables as $tableName => $createSQL) {
        try {
            $check = $mysqli->query("SHOW TABLES LIKE '$tableName'");
            if (!$check || $check->num_rows == 0) {
                $mysqli->query($createSQL);
            }
        } catch (Exception $e) {
            error_log("Erro ao criar tabela $tableName: " . $e->getMessage());
        }
    }
}

// ADICIONADO: Verificar token de redefinição de senha
function verifyPasswordResetToken($mysqli, $token) {
    $stmt = $mysqli->prepare("
        SELECT usuario_id, expires_at 
        FROM password_resets 
        WHERE token = ? AND used = 0 AND expires_at > NOW()
        LIMIT 1
    ");
    
    $stmt->bind_param("s", $token);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 1) {
        $data = $result->fetch_assoc();
        $stmt->close();
        return $data;
    }
    
    $stmt->close();
    return false;
}

// ADICIONADO: Limpar tokens expirados
function cleanupExpiredTokens($mysqli) {
    $queries = [
        "DELETE FROM email_verifications WHERE expires_at < NOW() AND verified = 0",
        "DELETE FROM password_resets WHERE expires_at < NOW()",
        "DELETE FROM registration_attempts WHERE attempt_time < DATE_SUB(NOW(), INTERVAL 30 DAY)"
    ];
    
    foreach ($queries as $query) {
        try {
            $mysqli->query($query);
        } catch (Exception $e) {
            error_log("Erro ao limpar tokens: " . $e->getMessage());
        }
    }
}

// ADICIONADO: Contar usuários por cargo
function getUsersByRole($mysqli) {
    $result = $mysqli->query("
        SELECT cargo, COUNT(*) as count 
        FROM usuarios 
        WHERE ativo = 1 
        GROUP BY cargo 
        ORDER BY count DESC
    ");
    
    $stats = [];
    while ($row = $result->fetch_assoc()) {
        $stats[$row['cargo']] = $row['count'];
    }
    
    return $stats;
}

// ADICIONADO: Obter estatísticas de atividade dos usuários
function getUserActivityStats($mysqli, $days = 7) {
    $query = "
        SELECT 
            DATE(data_cadastro) as date,
            COUNT(*) as registrations,
            SUM(CASE WHEN ativo = 1 THEN 1 ELSE 0 END) as activated
        FROM usuarios 
        WHERE data_cadastro >= DATE_SUB(NOW(), INTERVAL ? DAY)
        GROUP BY DATE(data_cadastro)
        ORDER BY date DESC
    ";
    
    $stmt = $mysqli->prepare($query);
    $stmt->bind_param("i", $days);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $stats = [];
    while ($row = $result->fetch_assoc()) {
        $stats[] = $row;
    }
    
    $stmt->close();
    return $stats;
}

// Limpar sessões antigas ocasionalmente
if (mt_rand(1, 100) === 1) {
    cleanupOldSessions();
}

// Inicializar sessão segura ao incluir o arquivo
if (!defined('SESSION_STARTED')) {
    define('SESSION_STARTED', true);
    startSecureSession();
}

// Inicializar tabelas necessárias quando o arquivo for incluído
if (isset($mysqli) && isMysqliValid($mysqli)) {
    createRequiredTables($mysqli);
    createAdditionalTables($mysqli);
}

// ADICIONADO: Criar tabela de tentativas de registro
function createRegistrationAttemptsTable($mysqli) {
    $createSQL = "
        CREATE TABLE IF NOT EXISTS registration_attempts (
            id INT AUTO_INCREMENT PRIMARY KEY,
            email VARCHAR(100) NOT NULL,
            ip_address VARCHAR(45) NOT NULL,
            success TINYINT(1) DEFAULT 0,
            reason TEXT,
            attempt_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_ip_time (ip_address, attempt_time),
            INDEX idx_email (email)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ";
    
    try {
        $check = $mysqli->query("SHOW TABLES LIKE 'registration_attempts'");
        if (!$check || $check->num_rows == 0) {
            $mysqli->query($createSQL);
        }
    } catch (Exception $e) {
        error_log("Erro ao criar tabela registration_attempts: " . $e->getMessage());
    }
}

// ADICIONADO: Criar tabela de recuperação de senha
function createPasswordResetsTable($mysqli) {
    $createSQL = "
        CREATE TABLE IF NOT EXISTS password_resets (
            id INT AUTO_INCREMENT PRIMARY KEY,
            usuario_id INT NOT NULL,
            token VARCHAR(64) NOT NULL UNIQUE,
            expires_at DATETIME NOT NULL,
            used TINYINT(1) DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_token (token),
            INDEX idx_user (usuario_id),
            INDEX idx_expires (expires_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ";
    
    try {
        $check = $mysqli->query("SHOW TABLES LIKE 'password_resets'");
        if (!$check || $check->num_rows == 0) {
            $mysqli->query($createSQL);
        }
    } catch (Exception $e) {
        error_log("Erro ao criar tabela password_resets: " . $e->getMessage());
    }
}

// ADICIONADO: Criar todas as tabelas necessárias
function createAllRequiredTables($mysqli) {
    createRequiredTables($mysqli);
    createRegistrationAttemptsTable($mysqli);
    createPasswordResetsTable($mysqli);
}

// Chamar a função para criar todas as tabelas quando o arquivo for incluído
if (isset($mysqli) && isMysqliValid($mysqli)) {
    createAllRequiredTables($mysqli);
}

/**
 * Gera um token único para verificação de e-mail
 */
function generateToken($length = 32) {
    return bin2hex(random_bytes($length));
}


/**
 * Faz upload da foto de perfil
 */
function uploadProfilePicture($file) {
    $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif'];
    $maxSize = 2 * 1024 * 1024; // 2MB
    
    $fileName = $file['name'];
    $fileTmp = $file['tmp_name'];
    $fileSize = $file['size'];
    $fileError = $file['error'];
    
    // Verificar erros no upload
    if ($fileError !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'Erro no upload da imagem'];
    }
    
    // Verificar tamanho do arquivo
    if ($fileSize > $maxSize) {
        return ['success' => false, 'message' => 'A imagem deve ter no máximo 2MB'];
    }
    
    // Verificar extensão
    $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
    if (!in_array($fileExtension, $allowedExtensions)) {
        return ['success' => false, 'message' => 'Formato de imagem não suportado'];
    }
    
    // Gerar nome único para o arquivo
    $newFileName = uniqid('profile_') . '.' . $fileExtension;
    $uploadPath = 'uploads/profiles/' . $newFileName;
    
    // Criar diretório se não existir
    if (!file_exists('uploads/profiles')) {
        mkdir('uploads/profiles', 0777, true);
    }
    
    // Mover arquivo
    if (move_uploaded_file($fileTmp, $uploadPath)) {
        return ['success' => true, 'filename' => $newFileName];
    } else {
        return ['success' => false, 'message' => 'Falha ao salvar a imagem'];
    }
}




/**
 * Função básica para enviar e-mail de verificação
 * Nota: Em produção, use uma biblioteca como PHPMailer
 */
/*
function sendVerificationEmail($email, $token) {
    $subject = "Verifique sua conta";
    $verificationLink = "http://localhost/Projectos-Funcionais2025/Mercearia-Gestao_Estoque/verify.php?token=" . $token;
    
    $message = "Olá,\n\n";
    $message .= "Por favor, clique no link abaixo para verificar sua conta:\n";
    $message .= $verificationLink . "\n\n";
    $message .= "Se você não criou uma conta, ignore este e-mail.\n\n";
    $message .= "Atenciosamente,\nSistema de Gestão";
    
    $headers = "From: no-reply@seusistema.com\r\n";
    $headers .= "Reply-To: no-reply@seusistema.com\r\n";
    $headers .= "X-Mailer: PHP/" . phpversion();
    
    // Em ambiente local, apenas logue em vez de enviar
    if ($_SERVER['SERVER_NAME'] === 'localhost' || $_SERVER['SERVER_ADDR'] === '127.0.0.1') {
        error_log("E-mail de verificação para $email: $verificationLink");
        return true;
    }
    
    return mail($email, $subject, $message, $headers);
}
    */

function passwordStrength($password) {
    $strength = 0;
    
    // Comprimento mínimo (8 caracteres)
    if (strlen($password) >= 8) {
        $strength += 1;
    }
    
    // Letras maiúsculas e minúsculas
    if (preg_match('/[a-z]/', $password) && preg_match('/[A-Z]/', $password)) {
        $strength += 1;
    }
    
    // Números
    if (preg_match('/\d/', $password)) {
        $strength += 1;
    }
    
    // Caracteres especiais
    if (preg_match('/[^a-zA-Z0-9]/', $password)) {
        $strength += 1;
    }
    
    return $strength;
}


?>