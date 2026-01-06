<?php
require 'db.php';
require_once 'functions_auth.php';
//require_once 'functions_auth1.php';
session_start();

// Verificar se as colunas necessárias existem
$result = $mysqli->query("SHOW COLUMNS FROM usuarios LIKE 'lembrar_token'");
if ($result->num_rows == 0) {
    die("Erro de configuração: As colunas para 'Lembrar-me' não estão configuradas no banco de dados.");
}

// Redirecionar se já estiver logado
if (isset($_SESSION['usuario_id'])) {
    redirectBasedOnAccessLevel();
    exit();
}

// Processar login
$erroLogin = '';
if (isset($_POST['login'])) {
    $emailOuNome = sanitizeInput($_POST['emailOuNome']);
    $senha = $_POST['senha'];
    $lembrar = isset($_POST['lembrar']) ? 1 : 0;
    
    // Buscar usuário no banco de dados
    $stmt = $mysqli->prepare("SELECT id, nome, email, senha, nivel_acesso, cargo, foto_perfil, ativo, usa_2fa FROM usuarios WHERE (email = ? OR username = ?)");
    $stmt->bind_param("ss", $emailOuNome, $emailOuNome);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows == 1) {
        $usuario = $result->fetch_assoc();
        
        if (!$usuario['ativo']) {
            $erroLogin = "Sua conta está desativada. Entre em contato com o administrador.";
        } elseif (password_verify($senha, $usuario['senha'])) {
            // Se 2FA estiver ativado, solicitar código
            if ($usuario['usa_2fa']) {
                $codigo2FA = generate2FACode();
                $expiraEm = date('Y-m-d H:i:s', time() + 300); // 5 minutos
                
                $stmt = $mysqli->prepare("INSERT INTO codigos_2fa (usuario_id, codigo, expira_em) VALUES (?, ?, ?)");
                $stmt->bind_param("iss", $usuario['id'], $codigo2FA, $expiraEm);
                $stmt->execute();
                
                // Aqui você implementaria o envio do código por email/SMS
                // Por simplicidade, vamos apenas mostrar no navegador para testes
                $_SESSION['2fa_usuario_id'] = $usuario['id'];
                $_SESSION['2fa_codigo'] = $codigo2FA; // Remover em produção!
                $_SESSION['2fa_lembrar'] = $lembrar;
                
                logActivity($mysqli, $usuario['id'], 'LOGIN_2FA_REQUIRED');
                header("Location: verificar_2fa.php");
                exit();
            } else {
                // Login sem 2FA
                completeLogin($mysqli, $usuario, $lembrar);
            }
        } else {
            $erroLogin = "Senha incorreta!";
            logActivity($mysqli, $usuario['id'], 'LOGIN_FAILED', 'Senha incorreta');
        }
    } else {
        $erroLogin = "Usuário não encontrado!";
    }
}

function completeLogin($mysqli, $usuario, $lembrar) {
    $_SESSION['usuario_id'] = $usuario['id'];
    $_SESSION['nome'] = $usuario['nome'];
    $_SESSION['email'] = $usuario['email'];
    $_SESSION['nivel_acesso'] = $usuario['nivel_acesso'];
    $_SESSION['cargo'] = $usuario['cargo'];
    $_SESSION['foto_perfil'] = $usuario['foto_perfil'];
    
    // Atualizar último login
    $mysqli->query("UPDATE usuarios SET ultimo_login = NOW() WHERE id = {$usuario['id']}");
    
    // Lembrar usuário
    if ($lembrar) {
        setRememberToken($mysqli, $usuario['id']);
    }
    
    logActivity($mysqli, $usuario['id'], 'LOGIN_SUCCESS');
    redirectBasedOnAccessLevel();
    exit();
}

// Verificar token "Lembrar-me"
if (!isset($_SESSION['usuario_id']) && isset($_COOKIE['lembrar_token'])) {
    handleRememberMeToken($mysqli);
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Sistema</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="css/auth1.css">
</head>
<body>
    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-image">
                <img src="assets/login-image.svg" alt="Login">
            </div>
            
            <div class="auth-form-container">
                <h1 class="auth-title">Bem-vindo de volta</h1>
                
                <?php if ($erroLogin): ?>
                    <div class="alert alert-error animate__animated animate__shakeX">
                        <?php echo htmlspecialchars($erroLogin); ?>
                    </div>
                <?php endif; ?>
                
                <form method="POST" class="auth-form">
                    <div class="form-group">
                        <label for="emailOuNome">Email ou Nome de Usuário</label>
                        <input type="text" id="emailOuNome" name="emailOuNome" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="senha">Senha</label>
                        <div class="password-container">
                            <input type="password" id="senha" name="senha" required>
                            <button type="button" class="toggle-password">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                        <a href="forgot-password.php" class="forgot-password">Esqueceu a senha?</a>
                    </div>
                    
                    <div class="form-group remember-me">
                        <input type="checkbox" id="lembrar" name="lembrar">
                        <label for="lembrar">Lembrar-me</label>
                    </div>
                    
                    <button type="submit" name="login" class="btn btn-primary">Entrar</button>
                    
                    <div class="auth-footer">
                        Não tem uma conta? <a href="registo.php">Cadastre-se</a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="js/auth1.js"></script>
</body>
</html>