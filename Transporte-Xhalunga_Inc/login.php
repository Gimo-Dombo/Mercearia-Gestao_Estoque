<?php
include 'database.php';
session_start();

// Verificar se o usuário já está logado
if (isset($_SESSION['usuario_id'])) {
    // Redirecionamento incorporado - não precisa de página externa
    header('Location: ' . determinar_redirecionamento($_SESSION['tipo_usuario']));
    exit();
}

// Configurações de segurança
$max_tentativas = 5;
$bloqueio_tempo = 15 * 60; // 15 minutos em segundos

// Inicializar tentativas de login
if (!isset($_SESSION['tentativas_login'])) {
    $_SESSION['tentativas_login'] = 0;
    $_SESSION['tempo_bloqueio'] = 0;
}

// Verificar se está bloqueado por excesso de tentativas
if ($_SESSION['tentativas_login'] >= $max_tentativas) {
    if (time() < $_SESSION['tempo_bloqueio']) {
        $tempo_restante = $_SESSION['tempo_bloqueio'] - time();
        $error = "Muitas tentativas de login. Tente novamente em " . ceil($tempo_restante / 60) . " minutos.";
        $bloqueio_ativo = true;
    } else {
        // Resetar tentativas após o tempo de bloqueio
        $_SESSION['tentativas_login'] = 0;
        unset($bloqueio_ativo);
    }
}

// Processar formulário de login
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (!isset($bloqueio_ativo) || !$bloqueio_ativo)) {
    // Captura e valida os dados
    $credencial = filter_input(INPUT_POST, 'credencial', FILTER_SANITIZE_STRING);
    $senha = filter_input(INPUT_POST, 'senha', FILTER_SANITIZE_STRING);
    $remember_me = isset($_POST['remember_me']);

    // Validar credenciais
    if (empty($credencial) || empty($senha)) {
        $error = "Por favor, preencha todos os campos.";
    } else {
        // Determinar se é email ou nome de usuário
        $is_email = filter_var($credencial, FILTER_VALIDATE_EMAIL);
        $campo = $is_email ? 'email' : 'nome_utilizador';
        
        // Consulta preparada para prevenir SQL injection
        $sql = "SELECT id, nome, senha, nome_utilizador, tipo_usuario, ativo, foto_perfil, dois_fatores 
                FROM usuarios WHERE $campo = ? AND ativo = 1";
        
        $stmt = mysqli_prepare($conn, $sql);
        
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "s", $credencial);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);

            if ($result && mysqli_num_rows($result) > 0) {
                $user = mysqli_fetch_assoc($result);

                // Verificar a senha
                if (password_verify($senha, $user['senha'])) {
                    // Resetar tentativas em caso de sucesso
                    $_SESSION['tentativas_login'] = 0;
                    
                    // Verificar se precisa de autenticação de dois fatores
                    if ($user['dois_fatores']) {
                        $_SESSION['auth_temp'] = $user;
                        header('Location: autenticacao_dois_fatores.php');
                        exit();
                    }
                    
                    // Configurar sessão
                    $_SESSION['usuario_id'] = $user['id'];
                    $_SESSION['nome'] = $user['nome'];
                    $_SESSION['tipo_usuario'] = $user['tipo_usuario'];
                    $_SESSION['foto_perfil'] = $user['foto_perfil'] ?? 'imagens/default-profile.jpg';
                    $_SESSION['login_time'] = time();
                    
                    // Lembrar usuário se solicitado
                    if ($remember_me) {
                        $token = bin2hex(random_bytes(32));
                        $expiry = time() + (30 * 24 * 60 * 60); // 30 dias
                        
                        $sql_token = "INSERT INTO tokens_autenticacao (usuario_id, token, expiracao) 
                                     VALUES (?, ?, ?) 
                                     ON DUPLICATE KEY UPDATE token = VALUES(token), expiracao = VALUES(expiracao)";
                        $stmt_token = mysqli_prepare($conn, $sql_token);
                        
                        if ($stmt_token) {
                            mysqli_stmt_bind_param($stmt_token, "isi", $user['id'], $token, $expiry);
                            mysqli_stmt_execute($stmt_token);
                            
                            setcookie('remember_token', $token, $expiry, '/', '', true, true);
                        }
                    }
                    
                    // Registrar login bem-sucedido
                    registrar_login($conn, $user['id'], true, $_SERVER['REMOTE_ADDR']);
                    
                    // Redirecionar para dashboard apropriado (incorporado)
                    header('Location: ' . determinar_redirecionamento($user['tipo_usuario']));
                    exit();
                    
                } else {
                    // Senha incorreta
                    $_SESSION['tentativas_login']++;
                    if ($_SESSION['tentativas_login'] >= $max_tentativas) {
                        $_SESSION['tempo_bloqueio'] = time() + $bloqueio_tempo;
                        $error = "Muitas tentativas de login. Tente novamente em " . ($bloqueio_tempo / 60) . " minutos.";
                    } else {
                        $error = "Senha incorreta. Tentativas restantes: " . ($max_tentativas - $_SESSION['tentativas_login']);
                    }
                    
                    // Registrar tentativa falha
                    registrar_login($conn, $user['id'], false, $_SERVER['REMOTE_ADDR']);
                }
            } else {
                // Usuário não encontrado
                $_SESSION['tentativas_login']++;
                if ($_SESSION['tentativas_login'] >= $max_tentativas) {
                    $_SESSION['tempo_bloqueio'] = time() + $bloqueio_tempo;
                    $error = "Muitas tentativas de login. Tente novamente em " . ($bloqueio_tempo / 60) . " minutos.";
                } else {
                    $error = "Credenciais inválidas ou conta desativada.";
                }
                
                // Registrar tentativa falha com usuário desconhecido
                registrar_login($conn, null, false, $_SERVER['REMOTE_ADDR']);
            }
        } else {
            $error = "Erro no sistema. Tente novamente mais tarde.";
        }
    }
}

// Função para determinar redirecionamento com base no tipo de usuário
function determinar_redirecionamento($tipo_usuario) {
    switch ($tipo_usuario) {
        case 'admin':
            return 'dashboard_admin.php';
        case 'proprietario':
            return 'dashboard_proprietario.php';
        case 'motorista':
            return 'dashboard_motorista22.php';
        case 'cobrador':
            return 'dashboard_cobrador.php';
        case 'passageiro':
            return 'dashboard_passageiro4.php';
        default:
            return 'index.php';
    }
}

// Função para registrar tentativas de login
function registrar_login($conn, $usuario_id, $sucesso, $ip) {
    $sql = "INSERT INTO registros_login (usuario_id, sucesso, endereco_ip, user_agent) 
            VALUES (?, ?, ?, ?)";
    $stmt = mysqli_prepare($conn, $sql);
    
    if ($stmt) {
        $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
        $sucesso_int = $sucesso ? 1 : 0;
        
        // Se usuário é nulo (não encontrado), usar NULL no SQL
        if ($usuario_id === null) {
            $stmt = mysqli_prepare($conn, "INSERT INTO registros_login (usuario_id, sucesso, endereco_ip, user_agent) 
                    VALUES (NULL, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt, "iss", $sucesso_int, $ip, $user_agent);
        } else {
            mysqli_stmt_bind_param($stmt, "iiss", $usuario_id, $sucesso_int, $ip, $user_agent);
        }
        
        mysqli_stmt_execute($stmt);
    }
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Sistema de Transportes</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #1a4b8c;
            --secondary-color: #2d68b2;
            --accent-color: #3a7bd5;
            --light-color: #e6f0ff;
            --dark-color: #0f2e56;
            --success-color: #28a745;
            --warning-color: #ffc107;
            --danger-color: #dc3545;
            --gradient-primary: linear-gradient(135deg, var(--primary-color), var(--dark-color));
            --gradient-secondary: linear-gradient(135deg, var(--secondary-color), var(--accent-color));
            --shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            --transition: all 0.3s ease;
        }

        body {
            background: var(--gradient-primary);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            padding: 20px;
        }

        .login-container {
            background: white;
            border-radius: 15px;
            box-shadow: var(--shadow);
            overflow: hidden;
            width: 100%;
            max-width: 420px;
            transition: var(--transition);
        }

        .login-header {
            background: var(--gradient-secondary);
            color: white;
            padding: 25px;
            text-align: center;
        }

        .login-header h1 {
            margin: 0;
            font-weight: 700;
            font-size: 1.8rem;
        }

        .login-header p {
            margin: 10px 0 0;
            opacity: 0.9;
        }

        .login-body {
            padding: 25px;
        }

        .form-floating {
            margin-bottom: 1.2rem;
        }

        .form-control {
            border-radius: 8px;
            padding: 16px 20px;
            border: 2px solid #e1e5eb;
            transition: var(--transition);
        }

        .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.25rem rgba(26, 75, 140, 0.25);
        }

        .form-check-input:checked {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }

        .btn-login {
            background: var(--gradient-primary);
            border: none;
            border-radius: 8px;
            padding: 12px;
            font-weight: 600;
            transition: var(--transition);
            width: 100%;
        }

        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 10px rgba(26, 75, 140, 0.3);
        }

        .login-links {
            display: flex;
            justify-content: space-between;
            margin-top: 1.5rem;
            flex-wrap: wrap;
        }

        .login-links a {
            color: var(--primary-color);
            text-decoration: none;
            transition: var(--transition);
            margin-bottom: 0.5rem;
        }

        .login-links a:hover {
            color: var(--dark-color);
            text-decoration: underline;
        }

        .social-login {
            margin: 1.5rem 0;
            text-align: center;
        }

        .social-login p {
            position: relative;
            margin-bottom: 1rem;
            color: #6c757d;
        }

        .social-login p::before,
        .social-login p::after {
            content: "";
            position: absolute;
            top: 50%;
            width: 40%;
            height: 1px;
            background-color: #dee2e6;
        }

        .social-login p::before {
            left: 0;
        }

        .social-login p::after {
            right: 0;
        }

        .social-buttons {
            display: flex;
            justify-content: center;
            gap: 10px;
        }

        .social-btn {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            transition: var(--transition);
        }

        .social-btn:hover {
            transform: translateY(-3px);
        }

        .btn-google {
            background: #DB4437;
        }

        .btn-facebook {
            background: #4267B2;
        }

        .language-selector {
            position: absolute;
            top: 20px;
            right: 20px;
        }

        .security-info {
            background-color: var(--light-color);
            border-radius: 8px;
            padding: 15px;
            margin-top: 20px;
            font-size: 0.85rem;
            color: var(--dark-color);
        }

        .security-info i {
            color: var(--primary-color);
            margin-right: 8px;
        }

        @media (max-width: 576px) {
            .login-container {
                margin: 0 10px;
            }
            
            .login-links {
                flex-direction: column;
                align-items: center;
                gap: 10px;
            }
        }

        /* Animações */
        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            10%, 30%, 50%, 70%, 90% { transform: translateX(-5px); }
            20%, 40%, 60%, 80% { transform: translateX(5px); }
        }

        .shake {
            animation: shake 0.5s;
        }

        .password-toggle {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: #6c757d;
            z-index: 5;
        }
        
        .btn-login:disabled {
            opacity: 0.7;
            cursor: not-allowed;
        }
    </style>
</head>
<body>
    <div class="language-selector">
        <select class="form-select form-select-sm" onchange="changeLanguage(this.value)">
            <option value="pt">🇵🇹 Português</option>
            <option value="en">🇺🇸 English</option>
            <option value="es">🇪🇸 Español</option>
        </select>
    </div>

    <div class="login-container">
        <div class="login-header">
            <h1><i class="fas fa-bus"></i> Xhalunga Transportes</h1>
            <p>Acesse sua conta para continuar</p>
        </div>

        <div class="login-body">
            <?php if (isset($error)): ?>
                <div class="alert alert-danger d-flex align-items-center" role="alert">
                    <i class="fas fa-exclamation-circle me-2"></i>
                    <div><?= htmlspecialchars($error); ?></div>
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['success'])): ?>
                <div class="alert alert-success d-flex align-items-center" role="alert">
                    <i class="fas fa-check-circle me-2"></i>
                    <div>
                        <?php
                        switch ($_GET['success']) {
                            case 'registered':
                                echo "Conta criada com sucesso! Faça login para continuar.";
                                break;
                            case 'password_reset':
                                echo "Senha redefinida com sucesso! Faça login com sua nova senha.";
                                break;
                            default:
                                echo "Operação realizada com sucesso!";
                        }
                        ?>
                    </div>
                </div>
            <?php endif; ?>

            <form action="" method="POST" id="loginForm">
                <div class="form-floating">
                    <input type="text" class="form-control" id="credencial" name="credencial" 
                           placeholder="E-mail ou nome de usuário" required 
                           value="<?= isset($_POST['credencial']) ? htmlspecialchars($_POST['credencial']) : '' ?>"
                           <?= isset($bloqueio_ativo) && $bloqueio_ativo ? 'disabled' : '' ?>>
                    <label for="credencial"><i class="fas fa-user me-2"></i>E-mail ou nome de usuário</label>
                </div>

                <div class="form-floating position-relative">
                    <input type="password" class="form-control" id="senha" name="senha" 
                           placeholder="Senha" required
                           <?= isset($bloqueio_ativo) && $bloqueio_ativo ? 'disabled' : '' ?>>
                    <label for="senha"><i class="fas fa-lock me-2"></i>Senha</label>
                    <span class="password-toggle" onclick="togglePassword()">
                        <i class="fas fa-eye"></i>
                    </span>
                </div>

                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" id="remember_me" name="remember_me"
                           <?= isset($bloqueio_ativo) && $bloqueio_ativo ? 'disabled' : '' ?>>
                    <label class="form-check-label" for="remember_me">
                        Lembrar-me
                    </label>
                </div>

                <button type="submit" class="btn btn-login mb-3" id="submitBtn"
                        <?= isset($bloqueio_ativo) && $bloqueio_ativo ? 'disabled' : '' ?>>
                    <i class="fas fa-sign-in-alt me-2"></i> 
                    <?= isset($bloqueio_ativo) && $bloqueio_ativo ? 'Login Bloqueado' : 'Entrar' ?>
                </button>
            </form>

            <div class="social-login">
                <p>Ou entre com</p>
                <div class="social-buttons">
                    <a href="#" class="social-btn btn-google">
                        <i class="fab fa-google"></i>
                    </a>
                    <a href="#" class="social-btn btn-facebook">
                        <i class="fab fa-facebook-f"></i>
                    </a>
                </div>
            </div>

            <div class="login-links">
                <a href="cadastro_usuarios3a.html">
                    <i class="fas fa-user-plus me-1"></i> Criar conta
                </a>
                <a href="recuperar_senha.php">
                    <i class="fas fa-key me-1"></i> Esqueci a senha
                </a>
            </div>

            <div class="security-info">
                <div><i class="fas fa-shield-alt"></i> Seu login é seguro e criptografado</div>
                <div><i class="fas fa-lock"></i> Protegemos seus dados pessoais</div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Alternar visibilidade da senha
        function togglePassword() {
            const passwordInput = document.getElementById('senha');
            const toggleIcon = document.querySelector('.password-toggle i');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                toggleIcon.classList.replace('fa-eye', 'fa-eye-slash');
            } else {
                passwordInput.type = 'password';
                toggleIcon.classList.replace('fa-eye-slash', 'fa-eye');
            }
        }

        // Mudar idioma (funcionalidade simulada)
        function changeLanguage(lang) {
            // Em uma implementação real, isso redirecionaria para a versão no idioma selecionado
            console.log('Idioma selecionado:', lang);
            alert('Funcionalidade de mudança de idioma será implementada em breve!');
        }

        // Adicionar efeito de shake em caso de erro
        <?php if (isset($error)): ?>
            document.addEventListener('DOMContentLoaded', function() {
                const form = document.getElementById('loginForm');
                form.classList.add('shake');
                
                setTimeout(() => {
                    form.classList.remove('shake');
                }, 500);
            });
        <?php endif; ?>

        // Focar no campo de credencial ao carregar a página
        document.addEventListener('DOMContentLoaded', function() {
            document.getElementById('credencial').focus();
        });

        // Prevenir múltiplos cliques no botão de submit
        document.getElementById('loginForm').addEventListener('submit', function() {
            const submitBtn = document.getElementById('submitBtn');
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i> Entrando...';
        });
    </script>
</body>
</html>