<?php
// Funções de autenticação e segurança

function sanitizeInput($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

function redirectBasedOnAccessLevel() {
    if (isset($_SESSION['nivel_acesso'])) {
        switch ($_SESSION['nivel_acesso']) {
            case 'admin':
                header("Location: dashboard_admin.php");
                break;
            case 'gerente':
                header("Location: dashboard_gerente.php");
                break;
            default:
                header("Location: dashboard.php");
        }
        exit();
    }
}

function setRememberToken($mysqli, $userId) {
    $token = bin2hex(random_bytes(32));
    $expiry = time() + 60 * 60 * 24 * 30; // 30 dias
    
    setcookie('lembrar_token', $token, $expiry, '/', '', true, true);
    
    try {
        $stmt = $mysqli->prepare("UPDATE usuarios SET lembrar_token = ?, lembrar_token_expira = FROM_UNIXTIME(?) WHERE id = ?");
        if ($stmt === false) {
            throw new Exception("Erro ao preparar a atualização: " . $mysqli->error);
        }
        
        $stmt->bind_param("ssi", $token, $expiry, $userId);
        $stmt->execute();
    } catch (Exception $e) {
        error_log("Erro ao definir token de lembrar: " . $e->getMessage());
    }
}

function handleRememberMeToken($mysqli) {
    if (!isset($_COOKIE['lembrar_token'])) {
        return;
    }
    
    $token = $_COOKIE['lembrar_token'];
    
    try {
        $stmt = $mysqli->prepare("SELECT id, nome, email, nivel_acesso, cargo, foto_perfil FROM usuarios WHERE lembrar_token = ? AND lembrar_token_expira > NOW()");
        if ($stmt === false) {
            throw new Exception("Erro ao preparar a consulta: " . $mysqli->error);
        }
        
        $stmt->bind_param("s", $token);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows == 1) {
            $usuario = $result->fetch_assoc();
            
            $_SESSION['usuario_id'] = $usuario['id'];
            $_SESSION['nome'] = $usuario['nome'];
            $_SESSION['email'] = $usuario['email'];
            $_SESSION['nivel_acesso'] = $usuario['nivel_acesso'];
            $_SESSION['cargo'] = $usuario['cargo'];
            $_SESSION['foto_perfil'] = $usuario['foto_perfil'];
            
            redirectBasedOnAccessLevel();
            exit();
        } else {
            // Token inválido - limpe o cookie
            setcookie('lembrar_token', '', time() - 3600, '/');
        }
    } catch (Exception $e) {
        error_log("Erro no remember me: " . $e->getMessage());
    }
}

// Função para gerar código 2FA
function generate2FACode() {
    return rand(100000, 999999); // Código de 6 dígitos
}

// Função para registrar logs de atividade
function logActivity($mysqli, $userId, $action, $details = '') {
    $stmt = $mysqli->prepare("INSERT INTO logs_ativ (usuario_id, acao, detalhes, ip, user_agent) VALUES (?, ?, ?, ?, ?)");
    $ip = $_SERVER['REMOTE_ADDR'];
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    $stmt->bind_param("issss", $userId, $action, $details, $ip, $userAgent);
    $stmt->execute();
}

// Função para verificar 2FA
function verify2FACode($mysqli, $userId, $code) {
    $stmt = $mysqli->prepare("SELECT id FROM codigos_2fa WHERE usuario_id = ? AND codigo = ? AND expira_em > NOW()");
    $stmt->bind_param("is", $userId, $code);
    $stmt->execute();
    $result = $stmt->get_result();
    
    return $result->num_rows > 0;
}
?>