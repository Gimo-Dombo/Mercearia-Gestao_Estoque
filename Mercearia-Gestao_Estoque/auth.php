<?php
// security_functions.php

/**
 * Sistema de controle de acesso e segurança
 * Versão: 2.0
 * Data: 2024
 */

// Constantes de segurança
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOCKOUT_TIME', 900); // 15 minutos
define('SESSION_TIMEOUT', 3600); // 1 hora
define('REMEMBER_ME_LIFETIME', 2592000); // 30 dias

/**
 * Inicia sessão segura
 */
function startSecureSession() {
    if (session_status() == PHP_SESSION_NONE) {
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
        session_start();
        
        // Regenera ID da sessão periodicamente
        if (!isset($_SESSION['created'])) {
            $_SESSION['created'] = time();
        } else if (time() - $_SESSION['created'] > 1800) {
            session_regenerate_id(true);
            $_SESSION['created'] = time();
        }
        
        // Verifica timeout da sessão
        if (isset($_SESSION['ultima_atividade']) && (time() - $_SESSION['ultima_atividade'] > SESSION_TIMEOUT)) {
            forceLogout();
            return;
        }
        
        // Atualiza última atividade
        $_SESSION['ultima_atividade'] = time();
        
        // Verifica IP consistency
        if (isset($_SESSION['ip_address']) && $_SESSION['ip_address'] !== getClientIP()) {
            registrarLog([
                'acao' => 'Mudança de IP detectada',
                'descricao' => 'IP da sessão mudou durante a mesma sessão',
                'tipo' => 'seguranca',
                'tabela_afetada' => 'usuarios',
                'registro_id' => $_SESSION['usuario_id'] ?? null
            ]);
            forceLogout();
            return;
        }
    }
}

/**
 * Verifica acesso baseado em nível hierárquico
 * @param string $nivel_requerido Nível mínimo requerido
 */
function verificarAcesso($nivel_requerido) {
    if (!isset($_SESSION['usuario_id'])) {
        $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
        header("Location: login.php");
        exit();
    }
    
    $niveis = [
        'cliente' => 1, 
        'vendedor' => 2, 
        'funcionario' => 3, 
        'auxiliar' => 4, 
        'supervisor' => 5, 
        'gerente' => 6, 
        'admin' => 7
    ];
    
    $nivel_usuario = $_SESSION['nivel_acesso'] ?? 'cliente';
    $nivel_requerido_num = $niveis[$nivel_requerido] ?? 0;
    $nivel_usuario_num = $niveis[$nivel_usuario] ?? 0;
    
    if ($nivel_usuario_num < $nivel_requerido_num) {
        registrarLog([
            'acao' => 'Tentativa de acesso não autorizado',
            'descricao' => "Tentativa de acesso à recurso que requer $nivel_requerido (usuário: $nivel_usuario)",
            'tipo' => 'seguranca',
            'tabela_afetada' => 'usuarios',
            'registro_id' => $_SESSION['usuario_id']
        ]);
        header("Location: acesso_negado.php");
        exit();
    }
}

/**
 * Verifica se usuário é admin
 * @return bool
 */
function isAdmin() {
    return ($_SESSION['nivel_acesso'] ?? '') === 'admin';
}

/**
 * Verifica se usuário é gerente ou superior
 * @return bool
 */
function isGerente() {
    $nivel = $_SESSION['nivel_acesso'] ?? '';
    $niveis_superiores = ['gerente', 'admin'];
    return in_array($nivel, $niveis_superiores);
}

/**
 * Verifica se usuário é supervisor ou superior
 * @return bool
 */
function isSupervisor() {
    $nivel = $_SESSION['nivel_acesso'] ?? '';
    $niveis_superiores = ['supervisor', 'gerente', 'admin'];
    return in_array($nivel, $niveis_superiores);
}

/**
 * Verifica se usuário está logado
 * Redireciona para login se não autenticado
 */
function requireAuth() {
    if (!isset($_SESSION['usuario_id'])) {
        $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
        
        // Se for requisição AJAX, retorna JSON
        if (isAjaxRequest()) {
            jsonResponse([
                'success' => false,
                'message' => 'Sessão expirada',
                'redirect' => 'login.php'
            ], 401);
        }
        
        header("Location: login.php");
        exit();
    }
    
    // Atualiza atividade da sessão
    updateSessionActivity();
}

/**
 * Verifica nível de acesso específico
 * @param string $nivel_requerido Nível exato requerido
 */
function requireNivelAcesso($nivel_requerido) {
    requireAuth();
    
    if ($_SESSION['nivel_acesso'] !== $nivel_requerido) {
        registrarLog([
            'acao' => 'Tentativa de acesso não autorizado',
            'descricao' => "Tentativa de acesso exclusivo para $nivel_requerido",
            'tipo' => 'seguranca',
            'tabela_afetada' => 'usuarios',
            'registro_id' => $_SESSION['usuario_id']
        ]);
        
        if (isAjaxRequest()) {
            jsonResponse([
                'success' => false,
                'message' => 'Acesso não autorizado'
            ], 403);
        }
        
        header("Location: acesso_negado.php");
        exit();
    }
}

/**
 * Verifica múltiplos níveis de acesso
 * @param array $niveis_aceitos Array com níveis permitidos
 */
function requireAnyNivelAcesso($niveis_aceitos) {
    requireAuth();
    
    if (!in_array($_SESSION['nivel_acesso'], $niveis_aceitos)) {
        registrarLog([
            'acao' => 'Tentativa de acesso não autorizado',
            'descricao' => 'Tentativa de acesso à página restrita',
            'tipo' => 'seguranca',
            'tabela_afetada' => 'usuarios',
            'registro_id' => $_SESSION['usuario_id']
        ]);
        
        if (isAjaxRequest()) {
            jsonResponse([
                'success' => false,
                'message' => 'Acesso não autorizado'
            ], 403);
        }
        
        header("Location: acesso_negado.php");
        exit();
    }
}

/**
 * Verifica credenciais de login com proteção contra força bruta
 * @param string $username Nome de usuário ou email
 * @param string $senha Senha não criptografada
 * @return array|false Dados do usuário ou false
 */
function verificarCredenciais($username, $senha) {
    global $mysqli;
    
    $ip_address = getClientIP();
    $attempts = checkLoginAttempts($mysqli, $ip_address, $username);
    
    // Verifica se está bloqueado
    if ($attempts['bloqueado']) {
        registrarLog([
            'acao' => 'Tentativa de login bloqueada',
            'descricao' => 'IP bloqueado por excesso de tentativas',
            'tipo' => 'seguranca',
            'tabela_afetada' => 'usuarios'
        ]);
        return false;
    }
    
    $stmt = $mysqli->prepare("SELECT id, nome, username, email, senha, nivel_acesso, ativo FROM usuarios WHERE (username = ? OR email = ?) AND ativo = 1 LIMIT 1");
    $stmt->bind_param("ss", $username, $username);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 1) {
        $usuario = $result->fetch_assoc();
        
        if (password_verify($senha, $usuario['senha'])) {
            // Login bem-sucedido
            logLoginAttempt($mysqli, $ip_address, $usuario['id'], 1);
            unset($usuario['senha']);
            return $usuario;
        }
    }
    
    // Login falhou
    logLoginAttempt($mysqli, $ip_address, null, 0);
    return false;
}

/**
 * Cria sessão de usuário com dados completos
 * @param array $usuario Dados do usuário
 */
function criarSessaoUsuario($usuario) {
    $_SESSION['usuario_id'] = $usuario['id'];
    $_SESSION['nome_usuario'] = $usuario['nome'];
    $_SESSION['username'] = $usuario['username'];
    $_SESSION['email'] = $usuario['email'];
    $_SESSION['nivel_acesso'] = $usuario['nivel_acesso'];
    $_SESSION['ultimo_acesso'] = time();
    $_SESSION['ultima_atividade'] = time();
    $_SESSION['ip_address'] = getClientIP();
    $_SESSION['user_agent'] = $_SERVER['HTTP_USER_AGENT'] ?? '';
    
    // Atualizar último login no banco
    global $mysqli;
    $stmt = $mysqli->prepare("UPDATE usuarios SET ultimo_login = NOW(), ultima_atividade = NOW() WHERE id = ?");
    $stmt->bind_param("i", $usuario['id']);
    $stmt->execute();
    
    registrarLog([
        'acao' => 'Login realizado',
        'descricao' => 'Usuário autenticado com sucesso',
        'tipo' => 'info',
        'tabela_afetada' => 'usuarios',
        'registro_id' => $usuario['id']
    ]);
}

/**
 * Gera token seguro para "Lembrar-me"
 * @param int $usuario_id ID do usuário
 * @return string Token gerado
 */
function gerarTokenLembrarMe($usuario_id) {
    global $mysqli;
    
    $token = bin2hex(random_bytes(32));
    $expira = date('Y-m-d H:i:s', time() + REMEMBER_ME_LIFETIME);
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    
    $stmt = $mysqli->prepare("INSERT INTO tokens_lembrar (usuario_id, token, expira, user_agent) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("isss", $usuario_id, $token, $expira, $user_agent);
    
    if ($stmt->execute()) {
        registrarLog([
            'acao' => 'Token "Lembrar-me" gerado',
            'descricao' => 'Novo token de autenticação persistente criado',
            'tipo' => 'info',
            'tabela_afetada' => 'tokens_lembrar',
            'registro_id' => $usuario_id
        ]);
        return $token;
    }
    
    return false;
}

/**
 * Verifica token "Lembrar-me" com segurança
 * @param string $token Token a verificar
 * @return array|false Dados do usuário ou false
 */
function verificarTokenLembrarMe($token) {
    global $mysqli;
    
    $current_user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    
    $stmt = $mysqli->prepare("SELECT t.usuario_id, u.nome, u.username, u.email, u.nivel_acesso, u.ativo 
                             FROM tokens_lembrar t
                             JOIN usuarios u ON t.usuario_id = u.id
                             WHERE t.token = ? AND t.expira > NOW() AND u.ativo = 1");
    $stmt->bind_param("s", $token);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 1) {
        $usuario = $result->fetch_assoc();
        
        // Verificar user agent (opcional, mas recomendado)
        if ($current_user_agent !== $usuario['user_agent']) {
            registrarLog([
                'acao' => 'Token "Lembrar-me" com user agent diferente',
                'descricao' => 'Tentativa de uso de token com user agent diferente',
                'tipo' => 'seguranca',
                'tabela_afetada' => 'tokens_lembrar',
                'registro_id' => $usuario['usuario_id']
            ]);
        }
        
        // Renovar token
        $novo_token = gerarTokenLembrarMe($usuario['usuario_id']);
        if ($novo_token) {
            setcookie('lembrar_token', $novo_token, time() + REMEMBER_ME_LIFETIME, '/', '', true, true);
            
            // Remover token antigo
            $mysqli->query("DELETE FROM tokens_lembrar WHERE token = '$token'");
            
            registrarLog([
                'acao' => 'Token "Lembrar-me" renovado',
                'descricao' => 'Token de autenticação persistente renovado',
                'tipo' => 'info',
                'tabela_afetada' => 'tokens_lembrar',
                'registro_id' => $usuario['usuario_id']
            ]);
            
            return $usuario;
        }
    }
    
    // Token inválido - limpar cookie
    setcookie('lembrar_token', '', time() - 3600, '/');
    $mysqli->query("DELETE FROM tokens_lembrar WHERE token = '$token'");
    
    registrarLog([
        'acao' => 'Token "Lembrar-me" inválido',
        'descricao' => 'Token de autenticação persistente inválido ou expirado',
        'tipo' => 'seguranca',
        'tabela_afetada' => 'tokens_lembrar'
    ]);
    
    return false;
}

/**
 * Encerra sessão com segurança
 */
function logout() {
    global $mysqli;
    
    // Registrar log
    if (isset($_SESSION['usuario_id'])) {
        registrarLog([
            'acao' => 'Logout realizado',
            'descricao' => 'Usuário encerrou sessão',
            'tipo' => 'info',
            'tabela_afetada' => 'usuarios',
            'registro_id' => $_SESSION['usuario_id']
        ]);
    }
    
    // Remover token "Lembrar-me"
    if (isset($_COOKIE['lembrar_token'])) {
        $token = $_COOKIE['lembrar_token'];
        $mysqli->query("DELETE FROM tokens_lembrar WHERE token = '$token'");
        setcookie('lembrar_token', '', time() - 3600, '/');
    }
    
    // Limpar sessão
    session_unset();
    session_destroy();
    
    // Redirecionar para login
    header("Location: login.php");
    exit();
}

/**
 * Força logout com segurança
 */
function forceLogout() {
    global $mysqli;
    
    $usuario_id = $_SESSION['usuario_id'] ?? null;
    
    if ($usuario_id) {
        registrarLog([
            'acao' => 'Logout forçado',
            'descricao' => 'Sessão encerrada por motivos de segurança',
            'tipo' => 'seguranca',
            'tabela_afetada' => 'usuarios',
            'registro_id' => $usuario_id
        ]);
    }
    
    // Remover token "Lembrar-me"
    if (isset($_COOKIE['lembrar_token'])) {
        $token = $_COOKIE['lembrar_token'];
        $mysqli->query("DELETE FROM tokens_lembrar WHERE token = '$token'");
        setcookie('lembrar_token', '', time() - 3600, '/');
    }
    
    // Destruir sessão completamente
    $_SESSION = [];
    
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
 * Verifica se email já existe
 * @param string $email Email a verificar
 * @param int $exclude_id ID do usuário a excluir (para edição)
 * @return bool
 */
function checkEmailExists($email, $exclude_id = null) {
    global $mysqli;
    
    $query = "SELECT id FROM usuarios WHERE email = ?";
    $params = [$email];
    $types = "s";
    
    if ($exclude_id) {
        $query .= " AND id != ?";
        $params[] = $exclude_id;
        $types .= "i";
    }
    
    $stmt = $mysqli->prepare($query);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $stmt->store_result();
    
    return $stmt->num_rows > 0;
}

/**
 * Verifica se username já existe
 * @param string $username Username a verificar
 * @param int $exclude_id ID do usuário a excluir
 * @return bool
 */
function checkUsernameExists($username, $exclude_id = null) {
    global $mysqli;
    
    $query = "SELECT id FROM usuarios WHERE username = ?";
    $params = [$username];
    $types = "s";
    
    if ($exclude_id) {
        $query .= " AND id != ?";
        $params[] = $exclude_id;
        $types .= "i";
    }
    
    $stmt = $mysqli->prepare($query);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $stmt->store_result();
    
    return $stmt->num_rows > 0;
}

/**
 * Gera token seguro
 * @return string
 */
function generateToken() {
    return bin2hex(random_bytes(32));
}

/**
 * Verifica força da senha
 * @param string $senha Senha a avaliar
 * @return array Resultado com score e feedback
 */
function passwordStrength($senha) {
    $score = 0;
    $feedback = [];
    
    // Comprimento
    if (strlen($senha) >= 12) {
        $score += 2;
    } elseif (strlen($senha) >= 8) {
        $score += 1;
        $feedback[] = "Senha muito curta. Recomendado: 12+ caracteres.";
    } else {
        $feedback[] = "Senha muito curta. Mínimo: 8 caracteres.";
    }
    
    // Letras maiúsculas e minúsculas
    if (preg_match('/[a-z]/', $senha) && preg_match('/[A-Z]/', $senha)) {
        $score += 1;
    } else {
        $feedback[] = "Use letras maiúsculas e minúsculas.";
    }
    
    // Números
    if (preg_match('/\d/', $senha)) {
        $score += 1;
    } else {
        $feedback[] = "Adicione números.";
    }
    
    // Caracteres especiais
    if (preg_match('/[^a-zA-Z0-9]/', $senha)) {
        $score += 1;
    } else {
        $feedback[] = "Adicione caracteres especiais.";
    }
    
    // Força baseada no score
    $strength_levels = [
        0 => 'Muito fraca',
        1 => 'Fraca',
        2 => 'Moderada',
        3 => 'Forte',
        4 => 'Muito forte',
        5 => 'Excelente'
    ];
    
    return [
        'score' => $score,
        'level' => $strength_levels[min($score, 5)],
        'feedback' => $feedback,
        'is_acceptable' => $score >= 3
    ];
}

/**
 * Redireciona usuário logado para dashboard apropriado
 */
function redirectLoggedInUser() {
    if (isset($_SESSION['usuario_id'])) {
        $redirects = [
            'admin' => 'dashboard_admin.php',
            'gerente' => 'dashboard_gerente.php',
            'supervisor' => 'dashboard_supervisor.php',
            'auxiliar' => 'dashboard_auxiliar.php',
            'vendedor' => 'dashboard_vendedor.php',
            'funcionario' => 'dashboard.php',
            'cliente' => 'area_cliente.php'
        ];
        
        $nivel = $_SESSION['nivel_acesso'];
        $redirect = $redirects[$nivel] ?? 'dashboard.php';
        
        header("Location: $redirect");
        exit();
    }
}

/**
 * Registra log do sistema
 * @param mixed $dados Dados do log
 * @return bool
 */
function registrarLog($dados) {
    global $mysqli;
    
    // Se $dados for string, converter para array
    if (is_string($dados)) {
        $dados = ['acao' => $dados];
    }
    
    // Valores padrão
    $defaults = [
        'usuario_id' => $_SESSION['usuario_id'] ?? null,
        'acao' => 'Ação não especificada',
        'descricao' => '',
        'ip' => getClientIP(),
        'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'Desconhecido',
        'tipo' => 'info',
        'tabela_afetada' => null,
        'registro_id' => null,
        'dados_antes' => null,
        'dados_depois' => null
    ];
    
    $dados = array_merge($defaults, $dados);
    
    try {
        $stmt = $mysqli->prepare("INSERT INTO logs (usuario_id, acao, descricao, ip, user_agent, tipo, tabela_afetada, registro_id, dados_antes, dados_depois) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        
        if ($stmt) {
            $stmt->bind_param("issssssiss", 
                $dados['usuario_id'],
                $dados['acao'],
                $dados['descricao'],
                $dados['ip'],
                $dados['user_agent'],
                $dados['tipo'],
                $dados['tabela_afetada'],
                $dados['registro_id'],
                $dados['dados_antes'],
                $dados['dados_depois']
            );
            $result = $stmt->execute();
            $stmt->close();
            return $result;
        }
    } catch (Exception $e) {
        error_log("Erro ao registrar log: " . $e->getMessage());
    }
    
    return false;
}

/**
 * Verifica se é requisição AJAX
 * @return bool
 */
function isAjaxRequest() {
    return isset($_SERVER['HTTP_X_REQUESTED_WITH']) && 
           strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
}

/**
 * Retorna resposta JSON padronizada
 * @param array $data Dados da resposta
 * @param int $statusCode Código HTTP
 */
function jsonResponse($data, $statusCode = 200) {
    http_response_code($statusCode);
    header('Content-Type: application/json');
    
    // Garantir estrutura padrão
    if (!isset($data['success'])) {
        $data['success'] = $statusCode < 400;
    }
    
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit();
}

/**
 * Obtém IP do cliente
 * @return string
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
 * Verifica tentativas de login
 * @param mysqli $mysqli Conexão MySQLi
 * @param string $ip_address Endereço IP
 * @param string|null $identifier Identificador do usuário
 * @return array
 */
function checkLoginAttempts($mysqli, $ip_address, $identifier = null) {
    $time_limit = date('Y-m-d H:i:s', time() - LOCKOUT_TIME);
    
    $query = "SELECT COUNT(*) as tentativas, MAX(attempt_time) as ultima_tentativa 
              FROM login_attempts 
              WHERE ip_address = ? AND attempt_time > ?";
    
    $params = [$ip_address, $time_limit];
    $types = "ss";
    
    if ($identifier) {
        $query .= " AND (usuario_id = ? OR username = ?)";
        $params[] = $identifier;
        $params[] = $identifier;
        $types .= "ss";
    }
    
    $stmt = $mysqli->prepare($query);
    $stmt->bind_param($types, ...$params);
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
 * @param mysqli $mysqli Conexão MySQLi
 * @param string $ip_address Endereço IP
 * @param int|null $usuario_id ID do usuário
 * @param bool $success Sucesso da tentativa
 */
function logLoginAttempt($mysqli, $ip_address, $usuario_id, $success) {
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    $username = $_POST['username'] ?? '';
    
    $stmt = $mysqli->prepare("INSERT INTO login_attempts (ip_address, usuario_id, username, success, user_agent) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("sisis", $ip_address, $usuario_id, $username, $success, $user_agent);
    $stmt->execute();
    $stmt->close();
}

/**
 * Atualiza atividade da sessão
 */
function updateSessionActivity() {
    if (isset($_SESSION['usuario_id'])) {
        $_SESSION['ultima_atividade'] = time();
        
        // Atualizar no banco a cada 5 minutos para evitar sobrecarga
        if (!isset($_SESSION['last_db_activity']) || (time() - $_SESSION['last_db_activity'] > 300)) {
            global $mysqli;
            $stmt = $mysqli->prepare("UPDATE usuarios SET ultima_atividade = NOW() WHERE id = ?");
            $stmt->bind_param("i", $_SESSION['usuario_id']);
            $stmt->execute();
            $_SESSION['last_db_activity'] = time();
        }
    }
}

/**
 * Gera senha segura
 * @param int $length Comprimento da senha
 * @return string
 */
function generateSecurePassword($length = 12) {
    $chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*()_-=+;:,.?';
    $password = '';
    
    for ($i = 0; $i < $length; $i++) {
        $password .= $chars[random_int(0, strlen($chars) - 1)];
    }
    
    return $password;
}

/**
 * Limpa tokens expirados
 * @param mysqli $mysqli Conexão MySQLi
 */
function cleanupExpiredTokens($mysqli) {
    $tables = [
        'tokens_lembrar' => 'expira < NOW()',
        'login_attempts' => 'attempt_time < DATE_SUB(NOW(), INTERVAL 30 DAY)'
    ];
    
    foreach ($tables as $table => $condition) {
        $mysqli->query("DELETE FROM $table WHERE $condition");
    }
}

// Inicialização automática do sistema de segurança
function initializeSecuritySystem() {
    global $mysqli;
    
    startSecureSession();
    
    // Limpeza periódica (1% chance por requisição)
    if (random_int(1, 100) === 1) {
        cleanupExpiredTokens($mysqli);
    }
    
    // Processar token "Lembrar-me" se necessário
    if (!isset($_SESSION['usuario_id']) && isset($_COOKIE['lembrar_token'])) {
        $usuario = verificarTokenLembrarMe($_COOKIE['lembrar_token']);
        if ($usuario) {
            criarSessaoUsuario($usuario);
        }
    }
    
    // Atualizar atividade
    updateSessionActivity();
}

// Inicializar sistema de segurança
initializeSecuritySystem();
?>