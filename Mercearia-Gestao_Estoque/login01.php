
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
    <style>
        /* Variáveis de cores e estilos */
        :root {
            --primary-gradient: linear-gradient(135deg, #1a73e8 0%, #6c5ce7 100%);
            --primary-color: #1a73e8;
            --primary-dark: #0d47a1;
            --primary-light: #4285f4;
            --secondary-color: #f8f9fa;
            --accent-color: #34a853;
            --warning-color: #fbbc05;
            --danger-color: #ea4335;
            --text-dark: #202124;
            --text-medium: #5f6368;
            --text-light: #ffffff;
            --shadow-sm: 0 2px 10px rgba(0, 0, 0, 0.08);
            --shadow-md: 0 5px 20px rgba(0, 0, 0, 0.12);
            --shadow-lg: 0 15px 35px rgba(0, 0, 0, 0.15);
            --transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1);
            --border-radius: 12px;
        }

        /* Reset e estilos base */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            background-color: #f5f7fa;
            background-image: 
                radial-gradient(at 80% 20%, rgba(26, 115, 232, 0.08) 0, transparent 60%),
                radial-gradient(at 20% 80%, rgba(52, 168, 83, 0.08) 0, transparent 60%);
            color: var(--text-dark);
            line-height: 1.6;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }

        /* Container principal */
        .auth-container {
            width: 100%;
            max-width: 420px;
            margin: 0 auto;
        }

        /* Card de autenticação */
        .auth-card {
            background: white;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow-lg);
            overflow: hidden;
            transition: var(--transition);
        }

        .auth-card:hover {
            box-shadow: var(--shadow-lg);
            transform: translateY(-5px);
        }

        /* Cabeçalho do card */
        .auth-header {
            background: var(--primary-gradient);
            color: white;
            padding: 25px 30px;
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .auth-header::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255, 255, 255, 0.1) 0%, transparent 70%);
            transform: rotate(30deg);
        }

        .auth-title {
            font-size: 1.75rem;
            font-weight: 600;
            margin-bottom: 8px;
            position: relative;
        }

        .auth-subtitle {
            font-size: 0.95rem;
            opacity: 0.9;
            font-weight: 400;
        }

        /* Container do formulário */
        .auth-form-container {
            padding: 30px;
        }

        /* Alertas */
        .alert {
            padding: 14px 16px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            gap: 12px;
            animation: fadeIn 0.5s ease-out;
        }

        .alert-error {
            background-color: rgba(234, 67, 53, 0.1);
            color: var(--danger-color);
            border-left: 4px solid var(--danger-color);
        }

        .alert i {
            font-size: 1.1rem;
        }

        /* Formulário */
        .auth-form {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .form-group label {
            font-weight: 500;
            color: var(--text-medium);
            font-size: 0.9rem;
            transition: var(--transition);
        }

        .form-group input {
            padding: 16px 18px;
            border: 2px solid #e6e8f0;
            border-radius: 8px;
            font-size: 1rem;
            transition: var(--transition);
            background-color: #fafbfc;
        }

        .form-group input:focus {
            border-color: var(--primary-color);
            background-color: white;
            outline: none;
            box-shadow: 0 0 0 3px rgba(26, 115, 232, 0.15);
        }

        /* Controle de senha */
        .password-container {
            position: relative;
        }

        .toggle-password {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: var(--text-medium);
            cursor: pointer;
            transition: var(--transition);
            padding: 5px;
            border-radius: 50%;
            width: 34px;
            height: 34px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .toggle-password:hover {
            background-color: rgba(0, 0, 0, 0.05);
            color: var(--primary-color);
        }

        /* Checkbox Lembrar-me */
        .remember-me {
            display: flex;
            align-items: center;
            gap: 10px;
            margin: 5px 0;
        }

        .remember-me input[type="checkbox"] {
            appearance: none;
            -webkit-appearance: none;
            width: 20px;
            height: 20px;
            border: 2px solid #dadce0;
            border-radius: 4px;
            cursor: pointer;
            position: relative;
            transition: var(--transition);
        }

        .remember-me input[type="checkbox"]:checked {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }

        .remember-me input[type="checkbox"]:checked::after {
            content: '✓';
            position: absolute;
            color: white;
            font-size: 14px;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
        }

        .remember-me label {
            cursor: pointer;
            user-select: none;
            color: var(--text-medium);
        }

        /* Link esqueci senha */
        .forgot-password {
            color: var(--primary-color);
            text-decoration: none;
            font-size: 0.9rem;
            margin-top: 5px;
            transition: var(--transition);
            align-self: flex-end;
        }

        .forgot-password:hover {
            text-decoration: underline;
            color: var(--primary-dark);
        }

        /* Botão de entrar */
        .btn {
            padding: 16px 20px;
            border-radius: 8px;
            font-weight: 600;
            text-align: center;
            cursor: pointer;
            transition: var(--transition);
            border: none;
            font-size: 1rem;
            margin-top: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .btn-primary {
            background: var(--primary-gradient);
            color: white;
            box-shadow: 0 4px 10px rgba(26, 115, 232, 0.25);
        }

        .btn-primary:hover {
            box-shadow: 0 6px 15px rgba(26, 115, 232, 0.35);
            transform: translateY(-2px);
        }

        .btn-primary:active {
            transform: translateY(0);
        }

        /* Rodapé do formulário */
        .auth-footer {
            text-align: center;
            margin-top: 25px;
            color: var(--text-medium);
            font-size: 0.95rem;
            padding-top: 20px;
            border-top: 1px solid #eee;
        }

        .auth-footer a {
            color: var(--primary-color);
            text-decoration: none;
            font-weight: 600;
            transition: var(--transition);
        }

        .auth-footer a:hover {
            text-decoration: underline;
            color: var(--primary-dark);
        }

        /* Animações */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.02); }
            100% { transform: scale(1); }
        }

        /* Responsividade */
        @media (max-width: 480px) {
            .auth-container {
                padding: 15px;
            }
            
            .auth-form-container {
                padding: 25px 20px;
            }
            
            .auth-header {
                padding: 20px;
            }
            
            .auth-title {
                font-size: 1.5rem;
            }
            
            .form-group input {
                padding: 14px 16px;
            }
            
            .btn {
                padding: 14px 16px;
            }
        }

        /* Dark mode opcional (pode ser ativado com JavaScript) */
        @media (prefers-color-scheme: dark) {
            :root {
                --text-dark: #e8eaed;
                --text-medium: #9aa0a6;
                --secondary-color: #202124;
            }
            
            body {
                background-color: #121212;
                background-image: 
                    radial-gradient(at 80% 20%, rgba(26, 115, 232, 0.15) 0, transparent 60%),
                    radial-gradient(at 20% 80%, rgba(52, 168, 83, 0.15) 0, transparent 60%);
            }
            
            .auth-card {
                background: #202124;
                box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
            }
            
            .form-group input {
                background-color: #2d2e33;
                border-color: #3c4043;
                color: #e8eaed;
            }
            
            .form-group input:focus {
                background-color: #2d2e33;
            }
            
            .auth-footer {
                border-color: #3c4043;
            }
        }
    </style>
</head>
<body>
    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-header">
                <h1 class="auth-title">Bem-vindo de volta</h1>
                <p class="auth-subtitle">Entre para acessar sua conta</p>
            </div>
            
            <div class="auth-form-container">
                <?php if ($erroLogin): ?>
                    <div class="alert alert-error animate__animated animate__shakeX">
                        <i class="fas fa-exclamation-circle"></i>
                        <?php echo htmlspecialchars($erroLogin); ?>
                    </div>
                <?php endif; ?>
                
                <form method="POST" class="auth-form">
                    <div class="form-group">
                        <label for="emailOuNome">Email ou Nome de Usuário</label>
                        <input type="text" id="emailOuNome" name="emailOuNome" required autocomplete="username" placeholder="seu@email.com">
                    </div>
                    
                    <div class="form-group">
                        <label for="senha">Senha</label>
                        <div class="password-container">
                            <input type="password" id="senha" name="senha" required autocomplete="current-password" placeholder="Sua senha">
                            <button type="button" class="toggle-password">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                        <a href="forgot-password.php" class="forgot-password">Esqueceu a senha?</a>
                    </div>
                    
                    <div class="remember-me">
                        <input type="checkbox" id="lembrar" name="lembrar">
                        <label for="lembrar">Lembrar-me</label>
                    </div>
                    
                    <button type="submit" name="login" class="btn btn-primary">
                        <i class="fas fa-sign-in-alt"></i>
                        Entrar
                    </button>
                    
                    <div class="auth-footer">
                        Não tem uma conta? <a href="registo.php">Cadastre-se</a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        // Funcionalidade para mostrar/ocultar senha
        document.querySelector('.toggle-password').addEventListener('click', function() {
            const passwordInput = document.getElementById('senha');
            const icon = this.querySelector('i');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                passwordInput.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        });

        // Efeito de foco suave nos campos
        const inputs = document.querySelectorAll('input');
        inputs.forEach(input => {
            input.addEventListener('focus', () => {
                input.parentElement.classList.add('focused');
            });
            
            input.addEventListener('blur', () => {
                input.parentElement.classList.remove('focused');
            });
        });
    </script>
</body>
</html>