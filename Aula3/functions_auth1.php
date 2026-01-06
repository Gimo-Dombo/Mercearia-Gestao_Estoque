<?php
function sanitizeInput($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

function checkAccess($requiredLevel, $redirect = true) {
    if (!isset($_SESSION['nivel_acesso'])) {
        if ($redirect) {
            header("Location: login.php");
            exit();
        }
        return false;
    }
    
    $accessLevels = [
        'funcionario' => 1,
        'gerente' => 2,
        'admin' => 3
    ];
    
    $userLevel = $_SESSION['nivel_acesso'];
    $required = $requiredLevel;
    
    if (($accessLevels[$userLevel] ?? 0) < ($accessLevels[$required] ?? 0)) {
        if ($redirect) {
            header("Location: acesso_negado.php");
            exit();
        }
        return false;
    }
    
    return true;
}

function generateToken($length = 32) {
    return bin2hex(random_bytes($length));
}

function redirectBasedOnAccessLevel() {
    if (!isset($_SESSION['nivel_acesso'])) {
        header("Location: login.php");
        exit();
    }
    
    switch ($_SESSION['nivel_acesso']) {
        case 'admin':
            header("Location: dashboard_admin.php");
            break;
        case 'gerente':
            header("Location: dashboard_gerente.php");
            break;
        default:
            header("Location: dashboard_funcionario.php");
    }
    exit();
}

function setRememberToken($mysqli, $usuario_id) {
    $token = bin2hex(random_bytes(32));
    $expira = date('Y-m-d H:i:s', strtotime('+30 days'));
    
    $mysqli->query("DELETE FROM tokens_lembrar WHERE usuario_id = $usuario_id");
    
    $stmt = $mysqli->prepare("INSERT INTO tokens_lembrar (usuario_id, token, expira) VALUES (?, ?, ?)");
    $stmt->bind_param("iss", $usuario_id, $token, $expira);
    $stmt->execute();
    
    setcookie('lembrar_token', $token, time() + (86400 * 30), "/", "", true, true);
}

function handleRememberMeToken($mysqli) {
    $token = sanitizeInput($_COOKIE['lembrar_token']);
    
    $stmt = $mysqli->prepare("SELECT u.id, u.nome, u.email, u.nivel_acesso, u.cargo, u.foto_perfil 
                             FROM usuarios u 
                             JOIN tokens_lembrar t ON u.id = t.usuario_id 
                             WHERE t.token = ? AND t.expira > NOW() AND u.ativo = 1");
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
    }
}