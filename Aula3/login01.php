<?php
require 'db.php';
require 'functions.php';
session_start();

// Redirecionar se já estiver logado
if (isset($_SESSION['usuario_id'])) {
    header("Location: index1.php");
    exit();
}

// Processar login
$erroLogin = '';
if (isset($_POST['login'])) {
    $emailOuNome = sanitizeInput($_POST['emailOuNome']);
    $senha = $_POST['senha'];
    $lembrar = isset($_POST['lembrar']) ? 1 : 0;
    
    // Buscar usuário no banco de dados
    $stmt = $mysqli->prepare("SELECT id, nome, email, senha, nivel_acesso, cargo, foto_perfil FROM usuarios WHERE (email = ? OR username = ?) AND ativo = 1");
    $stmt->bind_param("ss", $emailOuNome, $emailOuNome);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows == 1) {
        $usuario = $result->fetch_assoc();
        
        if (password_verify($senha, $usuario['senha'])) {
            // Login bem-sucedido
            $_SESSION['usuario_id'] = $usuario['id'];
            $_SESSION['nome'] = $usuario['nome'];
            $_SESSION['email'] = $usuario['email'];
            $_SESSION['nivel_acesso'] = $usuario['nivel_acesso'];
            $_SESSION['cargo'] = $usuario['cargo'];
            $_SESSION['foto_perfil'] = $usuario['foto_perfil'];
            
            // Lembrar usuário
            if ($lembrar) {
                $token = generateToken();
                $expira = date('Y-m-d H:i:s', strtotime('+30 days'));
                
                $stmt = $mysqli->prepare("INSERT INTO tokens_lembrar (usuario_id, token, expira) VALUES (?, ?, ?)");
                $stmt->bind_param("iss", $usuario['id'], $token, $expira);
                $stmt->execute();
                
                setcookie('lembrar_token', $token, time() + (86400 * 30), "/");
            }
            
            header("Location: dashboard.php");
            exit();
        } else {
            $erroLogin = "Senha incorreta!";
        }
    } else {
        $erroLogin = "Usuário não encontrado ou inativo!";
    }
}

// Verificar token "Lembrar-me"
if (!isset($_SESSION['usuario_id']) && isset($_COOKIE['lembrar_token'])) {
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
        
        header("Location: dashboard.php");
        exit();
    }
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
    <link rel="stylesheet" href="css/mobile1.css">
    <link rel="stylesheet" href="css/index1.css">
    <script src="js/auth1.js"></script>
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
                        <?php echo $erroLogin; ?>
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
                        Não tem uma conta? <a href="register.php">Cadastre-se</a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="js/auth1.js"></script>
</body>
</html>