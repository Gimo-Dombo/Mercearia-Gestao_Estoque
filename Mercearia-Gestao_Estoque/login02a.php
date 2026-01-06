<?php
require 'db.php';


// Iniciar sessão segura
startSecureSession();

// Gerar token CSRF
$csrf_token = generateCSRFToken();

// Criar tabelas necessárias se não existirem
createRequiredTables($mysqli);

// Buscar configurações da mercearia
$config_query = $mysqli->query("SELECT nome_mercearia, telefone, endereco, moeda, logo_url, cor_primaria, cor_secundaria FROM configuracoes LIMIT 1");
$config = $config_query->fetch_assoc();
$nome_mercearia = $config['nome_mercearia'] ?? 'XhalungaInc.';
$telefone_mercearia = $config['telefone'] ?? '+258 84 886 0487';
$endereco_mercearia = $config['endereco'] ?? 'Maputo, Mozambique';
$logo_url = $config['logo_url'] ?? 'xhalungaInc.png';
$cor_primaria = $config['cor_primaria'] ?? '#1a73e8';
$cor_secundaria = $config['cor_secundaria'] ?? '#4285f4';

// Buscar estatísticas reais do sistema
$stats = getSystemStats($mysqli);

// Verificar manutenção do sistema
$maintenance_mode = checkMaintenanceMode($mysqli);

// Redirecionar se já estiver logado
if (isset($_SESSION['usuario_id']) && isUserLoggedIn()) {
    updateSessionActivity();
    redirectBasedOnAccessLevel();
    exit();
}

// Processar token "Lembrar-me" se não estiver logado
if (!isset($_SESSION['usuario_id']) && isset($_COOKIE['remember_me'])) {
    if (handleRememberMeToken($mysqli)) {
        redirectBasedOnAccessLevel();
        exit();
    }
}

// Processar login
$erroLogin = '';
$tentativasRestantes = 5;
$bloqueadoAte = null;
$require2FA = false;
$loginSuccess = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    // Validar CSRF token
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $erroLogin = "Token de segurança inválido. Recarregue a página e tente novamente.";
    } else {
        $emailOuNome = sanitizeInput($_POST['emailOuNome']);
        $senha = $_POST['senha'];
        $lembrar = isset($_POST['lembrar']) ? 1 : 0;
        $codigo2fa = isset($_POST['codigo_2fa']) ? sanitizeInput($_POST['codigo_2fa']) : '';
        
        // Verificar modo de manutenção
        if ($maintenance_mode && !isUserAdmin($mysqli, $emailOuNome)) {
            $erroLogin = "Sistema em manutenção. Tente novamente mais tarde.";
        } else {
            // Verificar se o IP está bloqueado
            $ip_address = getClientIP();
            $tentativas_data = checkLoginAttempts($mysqli, $ip_address);
            
            $tentativas = $tentativas_data['tentativas'];
            $tentativasRestantes = max(0, MAX_LOGIN_ATTEMPTS - $tentativas);
            
            if ($tentativas >= MAX_LOGIN_ATTEMPTS) {
                $ultima_tentativa = strtotime($tentativas_data['ultima_tentativa']);
                $bloqueadoAte = $ultima_tentativa + LOCKOUT_TIME;
                $erroLogin = "Muitas tentativas de login. Tente novamente em " . ceil(($bloqueadoAte - time()) / 60) . " minutos.";
            } else {
                // Buscar usuário no banco de dados
                $usuario = findUserByIdentifier($mysqli, $emailOuNome);
                
                if ($usuario) {
                    // Registrar tentativa de login (inicialmente como falha)
                    logLoginAttempt($mysqli, $ip_address, $usuario['id'], 0);
                    
                    if (!$usuario['ativo']) {
                        $erroLogin = "Sua conta está desativada. Entre em contato com o administrador.";
                        logActivity($mysqli, $usuario['id'], 'LOGIN_FAILED', 'Conta desativada');
                    } elseif (password_verify($senha, $usuario['senha'])) {
                        // Verificar se precisa redefinir senha
                        if (password_needs_rehash($usuario['senha'], PASSWORD_DEFAULT)) {
                            $nova_senha_hash = password_hash($senha, PASSWORD_DEFAULT);
                            $mysqli->query("UPDATE usuarios SET senha = '$nova_senha_hash' WHERE id = {$usuario['id']}");
                        }
                        
                        // Verificar 2FA se necessário
                        if ($usuario['usa_2fa']) {
                            if (empty($codigo2fa)) {
                                // Solicitar código 2FA
                                $_SESSION['2fa_usuario_id'] = $usuario['id'];
                                $_SESSION['2fa_lembrar'] = $lembrar;
                                $_SESSION['2fa_pre_autenticado'] = true;
                                
                                // Gerar e enviar código 2FA
                                if (send2FACode($mysqli, $usuario['id'], $usuario['email'])) {
                                    $require2FA = true;
                                    logActivity($mysqli, $usuario['id'], 'LOGIN_2FA_SENT', 'Código 2FA enviado');
                                } else {
                                    $erroLogin = "Erro ao enviar código de verificação. Tente novamente.";
                                }
                            } else {
                                // Verificar código 2FA
                                if (verify2FACode($mysqli, $usuario['id'], $codigo2fa)) {
                                    completeLogin($mysqli, $usuario, $lembrar);
                                    $loginSuccess = true;
                                } else {
                                    $erroLogin = "Código 2FA inválido ou expirado!";
                                    logActivity($mysqli, $usuario['id'], 'LOGIN_2FA_FAILED', 'Código 2FA inválido');
                                }
                            }
                        } else {
                            // Login sem 2FA
                            completeLogin($mysqli, $usuario, $lembrar);
                            $loginSuccess = true;
                        }
                    } else {
                        $erroLogin = "Senha incorreta! Tentativas restantes: " . $tentativasRestantes;
                        logActivity($mysqli, $usuario['id'], 'LOGIN_FAILED', 'Senha incorreta');
                    }
                } else {
                    $erroLogin = "Usuário não encontrado!";
                    logLoginAttempt($mysqli, $ip_address, null, 0);
                }
            }
        }
    }
}

// Verificar se 2FA é necessário da sessão
if (isset($_SESSION['2fa_pre_autenticado']) && $_SESSION['2fa_pre_autenticado']) {
    $require2FA = true;
}

// Se login foi bem sucedido, redirecionar
if ($loginSuccess) {
    echo "<script>window.location.href = 'dashboard.php';</script>";
    exit();
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - <?php echo htmlspecialchars($nome_mercearia); ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        :root {
            --primary-color: <?php echo $cor_primaria; ?>;
            --primary-dark: <?php echo adjustBrightness($cor_primaria, -20); ?>;
            --primary-light: <?php echo adjustBrightness($cor_primaria, 20); ?>;
            --secondary-color: <?php echo $cor_secundaria; ?>;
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
            --border-radius: 20px;
            --primary-gradient: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            --secondary-gradient: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            --success-gradient: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
            --glass-bg: rgba(255, 255, 255, 0.1);
            --glass-border: rgba(255, 255, 255, 0.2);
            --glass-shadow: 0 8px 32px 0 rgba(31, 38, 135, 0.37);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            background: var(--primary-gradient);
            color: var(--text-dark);
            line-height: 1.6;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
            position: relative;
            overflow-x: hidden;
        }

        .gradient-bg {
            position: fixed;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: 
                radial-gradient(circle at 20% 80%, rgba(120, 119, 198, 0.3) 0%, transparent 50%),
                radial-gradient(circle at 80% 20%, rgba(255, 119, 198, 0.3) 0%, transparent 50%),
                radial-gradient(circle at 40% 40%, rgba(120, 219, 255, 0.3) 0%, transparent 50%);
            animation: gradientShift 10s ease-in-out infinite;
            z-index: -2;
        }

        @keyframes gradientShift {
            0%, 100% { transform: rotate(0deg); }
            50% { transform: rotate(180deg); }
        }

        .particles {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            z-index: -1;
        }

        .particle {
            position: absolute;
            background: rgba(255, 255, 255, 0.3);
            border-radius: 50%;
            animation: float 6s ease-in-out infinite;
            box-shadow: 0 0 20px rgba(255, 255, 255, 0.5);
        }

        @keyframes float {
            0%, 100% { 
                transform: translateY(0px) rotate(0deg) scale(1);
                opacity: 0.7;
            }
            50% { 
                transform: translateY(-20px) rotate(180deg) scale(1.1);
                opacity: 1;
            }
        }

        .auth-container {
            width: 100%;
            max-width: 1300px;
            margin: 0 auto;
            position: relative;
        }

        .auth-card {
            background: rgba(255, 255, 255, 0.25);
            backdrop-filter: blur(20px);
            border-radius: var(--border-radius);
            box-shadow: var(--glass-shadow);
            overflow: hidden;
            transition: var(--transition);
            position: relative;
            display: flex;
            min-height: 750px;
            border: 1px solid var(--glass-border);
        }

        .auth-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.25);
        }

        .auth-illustration {
            flex: 1.2;
            background: var(--secondary-gradient);
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 50px;
            position: relative;
            overflow: hidden;
        }

        .illustration-content {
            position: relative;
            z-index: 2;
            text-align: center;
            width: 100%;
        }

        .store-logo {
            margin-bottom: 30px;
        }

        .store-logo img {
            max-width: 150px;
            max-height: 80px;
            object-fit: contain;
        }

        .store-scene {
            position: relative;
            width: 350px;
            height: 280px;
            margin: 0 auto 40px;
            perspective: 1000px;
        }

        .store-building {
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 250px;
            height: 180px;
            background: linear-gradient(135deg, #FF9A9E, #FECFEF);
            border-radius: 15px 15px 0 0;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
        }

        .store-window {
            position: absolute;
            top: 30px;
            left: 50%;
            transform: translateX(-50%);
            width: 120px;
            height: 80px;
            background: linear-gradient(135deg, #4facfe, #00f2fe);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            font-size: 0.9rem;
        }

        .store-door {
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 60px;
            height: 90px;
            background: linear-gradient(135deg, #8B4513, #A0522D);
            border-radius: 8px 8px 0 0;
        }

        .floating-products {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
        }

        .product {
            position: absolute;
            background: rgba(255, 255, 255, 0.9);
            border-radius: 8px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
            animation: floatProduct 8s ease-in-out infinite;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            color: var(--primary-color);
        }

        @keyframes floatProduct {
            0%, 100% { transform: translate(0, 0) rotate(0deg) scale(1); }
            25% { transform: translate(20px, -20px) rotate(90deg) scale(1.1); }
            50% { transform: translate(0, -40px) rotate(180deg) scale(1); }
            75% { transform: translate(-20px, -20px) rotate(270deg) scale(1.1); }
        }

        .illustration-text {
            text-align: center;
            color: white;
            z-index: 2;
            position: relative;
        }

        .illustration-text h2 {
            font-size: 2.2rem;
            margin-bottom: 15px;
            font-weight: 800;
            text-shadow: 0 4px 15px rgba(0, 0, 0, 0.3);
        }

        .store-info {
            margin-top: 30px;
            padding: 20px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 15px;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.3);
        }

        .store-info-item {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 10px;
            color: white;
            font-size: 0.9rem;
        }

        .system-stats {
            display: flex;
            gap: 15px;
            margin-top: 20px;
            justify-content: center;
        }

        .stat-card {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 15px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 12px;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.3);
        }

        .stat-card i {
            font-size: 1.5rem;
            color: white;
        }

        .stat-info {
            display: flex;
            flex-direction: column;
        }

        .stat-value {
            font-weight: 800;
            font-size: 1.2rem;
            color: white;
        }

        .stat-label {
            font-size: 0.8rem;
            color: rgba(255, 255, 255, 0.9);
        }

        .auth-content {
            flex: 1;
            display: flex;
            flex-direction: column;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
        }

        .auth-header {
            background: linear-gradient(135deg, rgba(255,255,255,0.9) 0%, rgba(255,255,255,0.7) 100%);
            color: var(--text-dark);
            padding: 40px 30px 20px;
            text-align: center;
            border-bottom: 1px solid rgba(0, 0, 0, 0.1);
            position: relative;
        }

        .system-brand {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 15px;
            margin-bottom: 20px;
        }

        .brand-logo img {
            max-width: 50px;
            max-height: 50px;
            object-fit: contain;
        }

        .system-brand i {
            font-size: 2.8rem;
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .system-brand h1 {
            font-size: 2.2rem;
            color: var(--primary-dark);
            font-weight: 800;
        }

        .auth-title {
            font-size: 2.2rem;
            font-weight: 800;
            margin-bottom: 10px;
            color: var(--text-dark);
        }

        .auth-subtitle {
            font-size: 1.1rem;
            color: var(--text-medium);
            font-weight: 400;
        }

        .login-stats {
            display: flex;
            justify-content: center;
            gap: 20px;
            margin: 25px 0;
            padding: 0 30px;
        }

        .stat-item {
            text-align: center;
            padding: 20px 15px;
            background: linear-gradient(135deg, rgba(255,255,255,0.8) 0%, rgba(255,255,255,0.6) 100%);
            border-radius: 15px;
            flex: 1;
            transition: var(--transition);
            border: 1px solid rgba(255, 255, 255, 0.5);
            box-shadow: var(--shadow-sm);
        }

        .stat-item:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-md);
        }

        .stat-number {
            font-size: 1.6rem;
            font-weight: 800;
            color: var(--primary-color);
            display: block;
        }

        .stat-label {
            font-size: 0.8rem;
            color: var(--text-medium);
            margin-top: 8px;
            font-weight: 600;
            text-transform: uppercase;
        }

        .auth-form-container {
            padding: 0 40px 40px;
            flex: 1;
            overflow-y: auto;
        }

        .alert {
            padding: 18px 22px;
            border-radius: 15px;
            margin-bottom: 25px;
            font-size: 0.95rem;
            display: flex;
            align-items: center;
            gap: 15px;
            animation: slideInDown 0.6s;
            border: 1px solid;
        }

        .alert-error {
            background: linear-gradient(135deg, rgba(234, 67, 53, 0.1) 0%, rgba(234, 67, 53, 0.05) 100%);
            color: var(--danger-color);
            border-color: rgba(234, 67, 53, 0.2);
        }

        .alert-warning {
            background: linear-gradient(135deg, rgba(251, 188, 5, 0.1) 0%, rgba(251, 188, 5, 0.05) 100%);
            color: var(--warning-color);
            border-color: rgba(251, 188, 5, 0.2);
        }

        .alert-info {
            background: linear-gradient(135deg, rgba(26, 115, 232, 0.1) 0%, rgba(26, 115, 232, 0.05) 100%);
            color: var(--primary-color);
            border-color: rgba(26, 115, 232, 0.2);
        }

        .login-methods {
            display: flex;
            gap: 15px;
            margin: 25px 0;
        }

        .login-method {
            flex: 1;
            padding: 20px 15px;
            border: 2px solid rgba(230, 232, 240, 0.8);
            border-radius: 15px;
            text-align: center;
            cursor: pointer;
            transition: var(--transition);
            background: rgba(255, 255, 255, 0.8);
        }

        .login-method:hover {
            border-color: var(--primary-color);
            transform: translateY(-3px);
        }

        .login-method.active {
            border-color: var(--primary-color);
            background: rgba(26, 115, 232, 0.1);
        }

        .method-icon {
            font-size: 1.8rem;
            margin-bottom: 12px;
            color: var(--primary-color);
        }

        .method-name {
            font-weight: 700;
            color: var(--text-dark);
            font-size: 0.95rem;
        }

        .auth-form {
            display: flex;
            flex-direction: column;
            gap: 25px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .form-group label {
            font-weight: 700;
            color: var(--text-dark);
            font-size: 0.95rem;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .form-group input {
            padding: 20px;
            border: 2px solid rgba(230, 232, 240, 0.8);
            border-radius: 15px;
            font-size: 1rem;
            transition: var(--transition);
            background: rgba(248, 250, 252, 0.8);
        }

        .form-group input:focus {
            border-color: var(--primary-color);
            background: rgba(255, 255, 255, 0.95);
            outline: none;
            box-shadow: 0 0 0 4px rgba(26, 115, 232, 0.15);
        }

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
            padding: 10px;
            border-radius: 50%;
        }

        .password-strength {
            margin-top: 8px;
        }

        .strength-bar {
            height: 6px;
            background: #e0e0e0;
            border-radius: 3px;
            overflow: hidden;
            margin-bottom: 5px;
        }

        .strength-fill {
            height: 100%;
            transition: all 0.3s ease;
        }

        .strength-text {
            font-size: 0.8rem;
            font-weight: 600;
        }

        .form-options {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin: 15px 0;
        }

        .remember-me {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .remember-me input[type="checkbox"] {
            width: 24px;
            height: 24px;
            border: 2px solid #dadce0;
            border-radius: 8px;
            cursor: pointer;
        }

        .remember-me label {
            cursor: pointer;
            user-select: none;
            color: var(--text-dark);
            font-weight: 600;
        }

        .forgot-password {
            color: var(--primary-color);
            text-decoration: none;
            font-size: 0.9rem;
            font-weight: 600;
            transition: var(--transition);
        }

        .forgot-password:hover {
            color: var(--primary-dark);
        }

        .security-features {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            margin: 25px 0;
        }

        .security-feature {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 15px 18px;
            background: linear-gradient(135deg, rgba(255,255,255,0.8) 0%, rgba(255,255,255,0.6) 100%);
            border-radius: 12px;
            font-size: 0.9rem;
            flex: 1;
            min-width: 160px;
        }

        .two-factor-section {
            display: none;
            animation: slideInUp 0.6s;
        }

        .two-factor-section.active {
            display: block;
        }

        .code-inputs {
            display: flex;
            gap: 12px;
            justify-content: center;
            margin: 25px 0;
        }

        .code-input {
            width: 55px;
            height: 65px;
            border: 2px solid rgba(230, 232, 240, 0.8);
            border-radius: 12px;
            text-align: center;
            font-size: 1.6rem;
            font-weight: 800;
            transition: var(--transition);
            background: rgba(248, 250, 252, 0.8);
        }

        .code-input:focus {
            border-color: var(--primary-color);
            background: rgba(255, 255, 255, 0.95);
            outline: none;
            box-shadow: 0 0 0 3px rgba(26, 115, 232, 0.15);
        }

        .code-input.filled {
            border-color: var(--accent-color);
            background: rgba(52, 168, 83, 0.1);
        }

        .btn {
            padding: 20px 30px;
            border-radius: 15px;
            font-weight: 800;
            text-align: center;
            cursor: pointer;
            transition: var(--transition);
            border: none;
            font-size: 1.05rem;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
        }

        .btn-primary {
            background: var(--primary-gradient);
            color: white;
            box-shadow: 0 8px 25px rgba(26, 115, 232, 0.3);
        }

        .btn-primary:hover {
            box-shadow: 0 15px 35px rgba(26, 115, 232, 0.4);
            transform: translateY(-3px);
        }

        .btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }

        .loading-spinner {
            display: none;
            width: 22px;
            height: 22px;
            border: 2px solid transparent;
            border-top: 2px solid white;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .quick-login-section {
            margin-top: 30px;
            padding-top: 30px;
            border-top: 1px solid rgba(0, 0, 0, 0.1);
        }

        .divider {
            text-align: center;
            margin-bottom: 20px;
            color: var(--text-medium);
            font-size: 0.9rem;
        }

        .qr-login {
            text-align: center;
        }

        .qr-code {
            width: 120px;
            height: 120px;
            margin: 0 auto 15px;
            background: #f8f9fa;
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3rem;
            color: var(--primary-color);
            border: 2px dashed #dee2e6;
        }

        .auth-footer {
            text-align: center;
            margin-top: 35px;
            color: var(--text-medium);
            font-size: 1rem;
            padding-top: 25px;
            border-top: 1px solid rgba(0, 0, 0, 0.1);
        }

        .auth-footer a {
            color: var(--primary-color);
            text-decoration: none;
            font-weight: 800;
        }

        .maintenance-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.8);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 10000;
        }

        .maintenance-modal {
            background: white;
            padding: 40px;
            border-radius: 20px;
            text-align: center;
            max-width: 400px;
            box-shadow: var(--shadow-lg);
        }

        .maintenance-modal i {
            font-size: 4rem;
            color: var(--warning-color);
            margin-bottom: 20px;
        }

        .maintenance-modal h3 {
            font-size: 1.5rem;
            margin-bottom: 15px;
            color: var(--text-dark);
        }

        .maintenance-timer {
            margin-top: 20px;
            padding: 15px;
            background: #fff3cd;
            border-radius: 10px;
            border: 1px solid #ffeaa7;
        }

        @media (max-width: 1200px) {
            .auth-card {
                flex-direction: column;
                min-height: auto;
            }
        }

        @media (max-width: 768px) {
            .auth-container {
                padding: 15px;
            }
            
            .auth-form-container {
                padding: 0 25px 25px;
            }
            
            .login-stats {
                flex-direction: column;
            }
            
            .login-methods {
                flex-direction: column;
            }
            
            .security-features {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <div class="gradient-bg"></div>
    <div class="particles" id="particles"></div>

    <?php if ($maintenance_mode): ?>
    <div class="maintenance-overlay">
        <div class="maintenance-modal">
            <i class="fas fa-tools"></i>
            <h3>Sistema em Manutenção</h3>
            <p>Estamos realizando melhorias no sistema. Volte em breve.</p>
            <div class="maintenance-timer">
                <i class="fas fa-clock"></i>
                <span id="maintenanceTime">--:--:--</span>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-illustration">
                <div class="illustration-content">
                    <?php if (!empty($logo_url)): ?>
                    <div class="store-logo">
                        <img src="<?php echo htmlspecialchars($logo_url); ?>" alt="<?php echo htmlspecialchars($nome_mercearia); ?>">
                    </div>
                    <?php endif; ?>
                    
                    <div class="store-scene">
                        <div class="store-building">
                            <div class="store-window">
                                <?php echo substr($nome_mercearia, 0, 12) . (strlen($nome_mercearia) > 12 ? '...' : ''); ?>
                            </div>
                            <div class="store-door"></div>
                        </div>
                        <div class="floating-products" id="floatingProducts"></div>
                    </div>
                    
                    <div class="illustration-text">
                        <h2><?php echo htmlspecialchars($nome_mercearia); ?></h2>
                        <p>Sistema inteligente de gestão de estoque e vendas</p>
                        
                        <div class="store-info">
                            <div class="store-info-item">
                                <i class="fas fa-phone"></i>
                                <span><?php echo htmlspecialchars($telefone_mercearia); ?></span>
                            </div>
                            <div class="store-info-item">
                                <i class="fas fa-map-marker-alt"></i>
                                <span><?php echo htmlspecialchars($endereco_mercearia); ?></span>
                            </div>
                        </div>

                        <div class="system-stats">
                            <div class="stat-card">
                                <i class="fas fa-database"></i>
                                <div class="stat-info">
                                    <span class="stat-value"><?php echo $stats['total_produtos']; ?></span>
                                    <span class="stat-label">Produtos</span>
                                </div>
                            </div>
                            <div class="stat-card">
                                <i class="fas fa-shopping-cart"></i>
                                <div class="stat-info">
                                    <span class="stat-value"><?php echo $stats['vendas_hoje']; ?></span>
                                    <span class="stat-label">Vendas Hoje</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="auth-content">
                <div class="auth-header">
                    <div class="system-brand">
                        <?php if (!empty($logo_url)): ?>
                        <div class="brand-logo">
                            <img src="<?php echo htmlspecialchars($logo_url); ?>" alt="Logo">
                        </div>
                        <?php else: ?>
                        <i class="fas fa-chart-line"></i>
                        <?php endif; ?>
                        <h1> XhalungaInc. </h1>
                    </div>
                    <h1 class="auth-title">Acesse o Sistema</h1>
                    <p class="auth-subtitle">Gerencie seu estoque de forma eficiente e segura</p>
                </div>

                <div class="login-stats">
                    <div class="stat-item">
                        <span class="stat-number" id="activeUsers"><?php echo $stats['usuarios_ativos']; ?></span>
                        <span class="stat-label">Usuários Ativos</span>
                    </div>
                    <div class="stat-item">
                        <span class="stat-number" id="todayActivities"><?php echo $stats['atividades_hoje']; ?></span>
                        <span class="stat-label">Atividades Hoje</span>
                    </div>
                    <div class="stat-item">
                        <span class="stat-number" id="todayLogins"><?php echo $stats['logins_hoje']; ?></span>
                        <span class="stat-label">Logins Hoje</span>
                    </div>
                </div>

                <div class="auth-form-container">
                    <?php if ($erroLogin): ?>
                        <div class="alert alert-error animate__animated animate__shakeX">
                            <i class="fas fa-exclamation-triangle"></i>
                            <span><?php echo htmlspecialchars($erroLogin); ?></span>
                        </div>
                    <?php endif; ?>

                    <?php if ($bloqueadoAte && time() < $bloqueadoAte): ?>
                        <div class="alert alert-warning">
                            <i class="fas fa-lock"></i>
                            <span>Conta temporariamente bloqueada. Tente novamente em <?php echo ceil(($bloqueadoAte - time()) / 60); ?> minutos.</span>
                        </div>
                    <?php endif; ?>

                    <div class="login-methods">
                        <div class="login-method active" data-method="email">
                            <div class="method-icon">
                                <i class="fas fa-envelope"></i>
                            </div>
                            <div class="method-name">Email</div>
                        </div>
                        <div class="login-method" data-method="username">
                            <div class="method-icon">
                                <i class="fas fa-user-tag"></i>
                            </div>
                            <div class="method-name">Usuário</div>
                        </div>
                        <div class="login-method" data-method="biometric" style="display: none;">
                            <div class="method-icon">
                                <i class="fas fa-fingerprint"></i>
                            </div>
                            <div class="method-name">Biometria</div>
                        </div>
                    </div>

                    <form method="POST" class="auth-form" id="loginForm" novalidate>
                        <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                        
                        <div id="login-basic" <?php echo $require2FA ? 'style="display: none;"' : ''; ?>>
                            <div class="form-group">
                                <label for="emailOuNome" id="loginLabel">
                                    <i class="fas fa-at"></i>
                                    Email
                                </label>
                                <input type="text" id="emailOuNome" name="emailOuNome" required 
                                       placeholder="seu@email.com" autocomplete="username"
                                       value="<?php echo isset($_POST['emailOuNome']) ? htmlspecialchars($_POST['emailOuNome']) : ''; ?>">
                                <div class="validation-message"></div>
                            </div>
                            
                            <div class="form-group">
                                <label for="senha">
                                    <i class="fas fa-key"></i>
                                    Senha
                                </label>
                                <div class="password-container">
                                    <input type="password" id="senha" name="senha" required 
                                           autocomplete="current-password" placeholder="Sua senha secreta">
                                    <button type="button" class="toggle-password">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                                <div class="password-strength" id="passwordStrength"></div>
                                <div class="validation-message"></div>
                            </div>
                            
                            <div class="form-options">
                                <div class="remember-me">
                                    <input type="checkbox" id="lembrar" name="lembrar" <?php echo isset($_POST['lembrar']) ? 'checked' : ''; ?>>
                                    <label for="lembrar">Lembrar deste dispositivo</label>
                                </div>
                                <a href="forgot-password.php" class="forgot-password">
                                    <i class="fas fa-question-circle"></i>
                                    Esqueceu a senha?
                                </a>
                            </div>

                            <div class="security-features">
                                <div class="security-feature">
                                    <i class="fas fa-shield-check"></i>
                                    <span>Criptografia SSL</span>
                                </div>
                                <div class="security-feature">
                                    <i class="fas fa-fingerprint"></i>
                                    <span>Verificação 2FA</span>
                                </div>
                                <div class="security-feature">
                                    <i class="fas fa-history"></i>
                                    <span>Backup Automático</span>
                                </div>
                            </div>
                        </div>

                        <div class="two-factor-section <?php echo $require2FA ? 'active' : ''; ?>" id="twoFactorSection">
                            <div class="alert alert-info">
                                <i class="fas fa-mobile-alt"></i>
                                <span>Enviamos um código de verificação de 6 dígitos para seu email registrado</span>
                            </div>
                            
                            <div class="form-group">
                                <label for="codigo_2fa">
                                    <i class="fas fa-sms"></i>
                                    Código de Verificação
                                </label>
                                <div class="code-inputs" id="codeInputs">
                                    <input type="text" class="code-input" maxlength="1" data-index="1" autocomplete="off" inputmode="numeric">
                                    <input type="text" class="code-input" maxlength="1" data-index="2" autocomplete="off" inputmode="numeric">
                                    <input type="text" class="code-input" maxlength="1" data-index="3" autocomplete="off" inputmode="numeric">
                                    <input type="text" class="code-input" maxlength="1" data-index="4" autocomplete="off" inputmode="numeric">
                                    <input type="text" class="code-input" maxlength="1" data-index="5" autocomplete="off" inputmode="numeric">
                                    <input type="text" class="code-input" maxlength="1" data-index="6" autocomplete="off" inputmode="numeric">
                                </div>
                                <input type="hidden" id="codigo_2fa" name="codigo_2fa">
                                <div class="validation-message"></div>
                            </div>
                            
                            <div class="form-options">
                                <a href="#" class="forgot-password" id="resendCode">
                                    <i class="fas fa-paper-plane"></i>
                                    Reenviar código
                                </a>
                                <span class="timer" id="resendTimer"><?php echo $require2FA ? '(60s)' : ''; ?></span>
                            </div>
                        </div>

                        <button type="submit" name="login" class="btn btn-primary" id="loginButton">
                            <span class="btn-text" id="loginButtonText">
                                <?php echo $require2FA ? 'Verificar Código' : 'Acessar Sistema'; ?>
                            </span>
                            <div class="loading-spinner"></div>
                            <i class="fas fa-arrow-right-to-bracket"></i>
                        </button>

                        <div class="quick-login-section">
                            <div class="divider">
                                <span>Ou acesse rapidamente</span>
                            </div>
                            <div class="qr-login">
                                <div class="qr-code" id="qrCode">
                                    <i class="fas fa-qrcode"></i>
                                </div>
                                <p>Escaneie com o app StockPro</p>
                            </div>
                        </div>
                    </form>
                    
                    <div class="auth-footer">
                        <p>
                            Não tem uma conta? 
                            <a href="registo.php">
                                <i class="fas fa-user-plus"></i>
                                Cadastre-se agora
                            </a>
                        </p>
                        <p style="margin-top: 10px; font-size: 0.85rem; opacity: 0.7;">
                            &copy; 2024 <?php echo htmlspecialchars($nome_mercearia); ?>. 
                            <span id="version">v2.1.0</span> | 
                            <span id="serverTime"></span>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        class AdvancedLoginManager {
            constructor() {
                this.currentMethod = 'email';
                this.is2FARequired = <?php echo $require2FA ? 'true' : 'false'; ?>;
                this.resendTimer = 60;
                this.timerInterval = null;
                this.isMaintenance = <?php echo $maintenance_mode ? 'true' : 'false'; ?>;
                this.init();
            }

            init() {
                this.createParticles();
                this.createFloatingProducts();
                this.setupEventListeners();
                this.setupValidation();
                this.setup2FA();
                this.startLiveStats();
                this.startServerTime();
                
                if (this.is2FARequired) {
                    this.startResendTimer();
                    this.focus2FAInput();
                }

                if (this.isMaintenance) {
                    this.startMaintenanceTimer();
                }

                this.checkBiometricSupport();
                this.generateQRCode();
            }

            createParticles() {
                const particlesContainer = document.getElementById('particles');
                const particleCount = 25;

                for (let i = 0; i < particleCount; i++) {
                    const particle = document.createElement('div');
                    particle.className = 'particle';
                    
                    const size = Math.random() * 10 + 3;
                    const posX = Math.random() * 100;
                    const posY = Math.random() * 100;
                    const delay = Math.random() * 5;
                    const duration = Math.random() * 4 + 4;
                    const colors = ['#FF6B6B', '#4ECDC4', '#45B7D1', '#96CEB4', '#FFEAA7'];
                    const color = colors[Math.floor(Math.random() * colors.length)];
                    
                    particle.style.width = `${size}px`;
                    particle.style.height = `${size}px`;
                    particle.style.left = `${posX}%`;
                    particle.style.top = `${posY}%`;
                    particle.style.animationDelay = `${delay}s`;
                    particle.style.animationDuration = `${duration}s`;
                    particle.style.background = color;
                    particle.style.boxShadow = `0 0 20px ${color}`;
                    
                    particlesContainer.appendChild(particle);
                }
            }

            createFloatingProducts() {
                const container = document.getElementById('floatingProducts');
                const products = ['🥫', '🍶', '🧴', '🍞', '🥤', '🧃', '🍪', '🧼'];
                const productCount = 8;

                for (let i = 0; i < productCount; i++) {
                    const product = document.createElement('div');
                    product.className = 'product';
                    
                    const size = Math.random() * 40 + 30;
                    const posX = Math.random() * 80 + 10;
                    const posY = Math.random() * 60 + 10;
                    const delay = Math.random() * 5;
                    const duration = Math.random() * 6 + 6;
                    const productEmoji = products[Math.floor(Math.random() * products.length)];
                    
                    product.style.width = `${size}px`;
                    product.style.height = `${size}px`;
                    product.style.left = `${posX}%`;
                    product.style.top = `${posY}%`;
                    product.style.animationDelay = `${delay}s`;
                    product.style.animationDuration = `${duration}s`;
                    product.textContent = productEmoji;
                    product.style.fontSize = `${size / 2}px`;
                    
                    container.appendChild(product);
                }
            }

            setupEventListeners() {
                // Métodos de login
                document.querySelectorAll('.login-method').forEach(method => {
                    method.addEventListener('click', (e) => {
                        this.switchLoginMethod(e.currentTarget.dataset.method);
                    });
                });

                // Mostrar/ocultar senha
                document.querySelector('.toggle-password').addEventListener('click', (e) => {
                    this.togglePasswordVisibility(e.target.closest('.toggle-password'));
                });

                // Validação em tempo real
                document.querySelectorAll('#loginForm input').forEach(field => {
                    field.addEventListener('blur', (e) => {
                        this.validateField(e.target);
                    });
                    
                    field.addEventListener('input', (e) => {
                        this.validateField(e.target);
                        this.updateButtonState();
                    });
                });

                // Força da senha
                document.getElementById('senha').addEventListener('input', (e) => {
                    this.updatePasswordStrength(e.target.value);
                });

                // Reenviar código 2FA
                document.getElementById('resendCode').addEventListener('click', (e) => {
                    e.preventDefault();
                    this.resend2FACode();
                });

                // Submissão do formulário
                document.getElementById('loginForm').addEventListener('submit', (e) => {
                    this.handleLoginSubmit(e);
                });
            }

            setupValidation() {
                this.validationRules = {
                    email: {
                        pattern: /^[^\s@]+@[^\s@]+\.[^\s@]+$/,
                        message: 'Por favor, insira um email válido'
                    },
                    username: {
                        pattern: /^[a-zA-Z0-9_]{3,20}$/,
                        message: 'Username deve conter 3-20 caracteres (letras, números e _)'
                    },
                    password: {
                        pattern: /^.{6,}$/,
                        message: 'Senha deve ter pelo menos 6 caracteres'
                    },
                    '2fa-code': {
                        pattern: /^\d{6}$/,
                        message: 'Código deve conter 6 dígitos'
                    }
                };
            }

            setup2FA() {
                const codeInputs = document.querySelectorAll('.code-input');
                
                codeInputs.forEach((input, index) => {
                    input.addEventListener('input', (e) => {
                        const value = e.target.value;
                        
                        if (!/^\d?$/.test(value)) {
                            e.target.value = '';
                            return;
                        }
                        
                        if (value !== '') {
                            e.target.classList.add('filled');
                            
                            if (index < codeInputs.length - 1) {
                                codeInputs[index + 1].focus();
                            }
                        } else {
                            e.target.classList.remove('filled');
                        }
                        
                        this.update2FACode();
                        this.validate2FACode();
                    });
                    
                    input.addEventListener('keydown', (e) => {
                        if (e.key === 'Backspace' && e.target.value === '' && index > 0) {
                            codeInputs[index - 1].focus();
                        }
                    });
                    
                    input.addEventListener('paste', (e) => {
                        e.preventDefault();
                        const pasteData = e.clipboardData.getData('text');
                        if (/^\d{6}$/.test(pasteData)) {
                            pasteData.split('').forEach((digit, digitIndex) => {
                                if (codeInputs[digitIndex]) {
                                    codeInputs[digitIndex].value = digit;
                                    codeInputs[digitIndex].classList.add('filled');
                                }
                            });
                            this.update2FACode();
                            this.validate2FACode();
                            codeInputs[5].focus();
                        }
                    });
                });
            }

            switchLoginMethod(method) {
                this.currentMethod = method;
                
                document.querySelectorAll('.login-method').forEach(m => {
                    m.classList.toggle('active', m.dataset.method === method);
                });
                
                const label = document.getElementById('loginLabel');
                const input = document.getElementById('emailOuNome');
                
                if (method === 'email') {
                    label.innerHTML = '<i class="fas fa-at"></i> Email';
                    input.placeholder = 'seu@email.com';
                    input.type = 'email';
                } else {
                    label.innerHTML = '<i class="fas fa-user-tag"></i> Nome de Usuário';
                    input.placeholder = 'seu.usuario';
                    input.type = 'text';
                }
                
                input.focus();
            }

            validateField(field) {
                let validationType = '';
                let value = field.value.trim();
                
                if (field.id === 'emailOuNome') {
                    validationType = this.currentMethod;
                } else if (field.id === 'senha') {
                    validationType = 'password';
                }
                
                if (!validationType) return true;
                
                const rules = this.validationRules[validationType];
                const isValid = rules.pattern.test(value);
                const message = isValid ? '' : rules.message;
                
                this.showValidationMessage(field, isValid, message);
                return isValid;
            }

            validate2FACode() {
                const code = document.getElementById('codigo_2fa').value;
                const isValid = /^\d{6}$/.test(code);
                const message = isValid ? '' : 'Código deve conter 6 dígitos';
                
                this.showValidationMessage(document.getElementById('codigo_2fa'), isValid, message);
                return isValid;
            }

            showValidationMessage(field, isValid, message) {
                let messageElement = field.parentElement.querySelector('.validation-message');
                if (!messageElement) {
                    messageElement = document.createElement('div');
                    messageElement.className = 'validation-message';
                    field.parentElement.appendChild(messageElement);
                }

                messageElement.textContent = message;
                messageElement.style.color = isValid ? '#34a853' : '#ea4335';
                messageElement.style.fontSize = '12px';
                messageElement.style.marginTop = '8px';
                messageElement.style.fontWeight = '600';
                
                if (field.type !== 'hidden') {
                    field.style.borderColor = isValid ? '#34a853' : '#ea4335';
                }
            }

            update2FACode() {
                const codeInputs = document.querySelectorAll('.code-input');
                let code = '';
                codeInputs.forEach(input => {
                    code += input.value;
                });
                document.getElementById('codigo_2fa').value = code;
            }

            togglePasswordVisibility(button) {
                const input = button.parentElement.querySelector('input');
                const icon = button.querySelector('i');
                
                if (input.type === 'password') {
                    input.type = 'text';
                    icon.classList.remove('fa-eye');
                    icon.classList.add('fa-eye-slash');
                } else {
                    input.type = 'password';
                    icon.classList.remove('fa-eye-slash');
                    icon.classList.add('fa-eye');
                }
            }

            updatePasswordStrength(password) {
                const strengthIndicator = document.getElementById('passwordStrength');
                const strength = this.calculatePasswordStrength(password);
                this.updatePasswordStrengthIndicator(strengthIndicator, strength);
            }

            calculatePasswordStrength(password) {
                let score = 0;
                
                if (password.length >= 8) score++;
                if (password.length >= 12) score++;
                if (/[A-Z]/.test(password)) score++;
                if (/[a-z]/.test(password)) score++;
                if (/[0-9]/.test(password)) score++;
                if (/[^A-Za-z0-9]/.test(password)) score++;
                
                return Math.min(score, 5);
            }

            updatePasswordStrengthIndicator(indicator, strength) {
                const levels = [
                    { text: 'Muito Fraca', color: '#ea4335', width: '20%' },
                    { text: 'Fraca', color: '#fbbc05', width: '40%' },
                    { text: 'Razoável', color: '#fbbc05', width: '60%' },
                    { text: 'Boa', color: '#34a853', width: '80%' },
                    { text: 'Forte', color: '#34a853', width: '100%' }
                ];
                
                const level = levels[strength] || levels[0];
                
                indicator.innerHTML = `
                    <div class="strength-bar">
                        <div class="strength-fill" style="width: ${level.width}; background: ${level.color};"></div>
                    </div>
                    <span class="strength-text" style="color: ${level.color};">${level.text}</span>
                `;
            }

            startResendTimer() {
                this.resendTimer = 60;
                const timerElement = document.getElementById('resendTimer');
                const resendButton = document.getElementById('resendCode');
                
                resendButton.style.pointerEvents = 'none';
                resendButton.style.opacity = '0.6';
                
                this.timerInterval = setInterval(() => {
                    this.resendTimer--;
                    timerElement.textContent = `(${this.resendTimer}s)`;
                    
                    if (this.resendTimer <= 0) {
                        clearInterval(this.timerInterval);
                        resendButton.style.pointerEvents = 'auto';
                        resendButton.style.opacity = '1';
                        timerElement.textContent = '';
                    }
                }, 1000);
            }

            async resend2FACode() {
                this.showLoading(true, 'Reenviando código...');
                
                try {
                    await this.simulateResendRequest();
                    this.showNotification('Código reenviado com sucesso!', 'success');
                    this.startResendTimer();
                } catch (error) {
                    this.showNotification('Erro ao reenviar código. Tente novamente.', 'error');
                } finally {
                    this.showLoading(false);
                }
            }

            updateButtonState() {
                const button = document.getElementById('loginButton');
                const isBasicValid = this.validateBasicForm();
                const is2FAValid = this.is2FARequired ? this.validate2FACode() : true;
                
                button.disabled = !(isBasicValid && is2FAValid);
            }

            validateBasicForm() {
                const emailValid = this.validateField(document.getElementById('emailOuNome'));
                const passwordValid = this.validateField(document.getElementById('senha'));
                
                return emailValid && passwordValid;
            }

            async handleLoginSubmit(e) {
                e.preventDefault();
                
                const isBasicValid = this.validateBasicForm();
                const is2FAValid = this.is2FARequired ? this.validate2FACode() : true;
                
                if (!isBasicValid || !is2FAValid) {
                    this.showNotification('Por favor, corrija os erros no formulário.', 'error');
                    return;
                }

                this.showLoading(true, this.is2FARequired ? 'Verificando código...' : 'Acessando sistema...');

                try {
                    await this.simulateLoginRequest();
                } catch (error) {
                    this.showLoading(false);
                    this.showNotification('Erro no login. Verifique suas credenciais.', 'error');
                }
            }

            showLoading(show, text = '') {
                const loginBtn = document.getElementById('loginButton');
                const btnText = loginBtn.querySelector('.btn-text');
                const spinner = loginBtn.querySelector('.loading-spinner');
                const icon = loginBtn.querySelector('.fa-arrow-right-to-bracket');

                if (show) {
                    if (text) btnText.textContent = text;
                    spinner.style.display = 'block';
                    icon.style.display = 'none';
                    loginBtn.disabled = true;
                } else {
                    btnText.textContent = this.is2FARequired ? 'Verificar Código' : 'Acessar Sistema';
                    spinner.style.display = 'none';
                    icon.style.display = 'block';
                    loginBtn.disabled = false;
                }
            }

            startLiveStats() {
                setInterval(() => {
                    const todayActivities = document.getElementById('todayActivities');
                    const current = parseInt(todayActivities.textContent);
                    const variation = Math.random() * 3;
                    todayActivities.textContent = Math.max(0, current + Math.round(variation));
                    
                    this.animateCounter(todayActivities, current, parseInt(todayActivities.textContent));
                }, 30000);
            }

            animateCounter(element, start, end) {
                const duration = 1000;
                const steps = 60;
                const stepValue = (end - start) / steps;
                let current = start;
                const timer = setInterval(() => {
                    current += stepValue;
                    if ((stepValue > 0 && current >= end) || (stepValue < 0 && current <= end)) {
                        current = end;
                        clearInterval(timer);
                    }
                    element.textContent = Math.round(current);
                }, duration / steps);
            }

            startServerTime() {
                const updateTime = () => {
                    const now = new Date();
                    document.getElementById('serverTime').textContent = 
                        now.toLocaleTimeString('pt-BR') + ' | ' + 
                        now.toLocaleDateString('pt-BR');
                };
                
                updateTime();
                setInterval(updateTime, 1000);
            }

            startMaintenanceTimer() {
                const maintenanceTime = document.getElementById('maintenanceTime');
                let seconds = 0;
                
                setInterval(() => {
                    seconds++;
                    const hours = Math.floor(seconds / 3600);
                    const minutes = Math.floor((seconds % 3600) / 60);
                    const secs = seconds % 60;
                    
                    maintenanceTime.textContent = 
                        `${hours.toString().padStart(2, '0')}:${minutes.toString().padStart(2, '0')}:${secs.toString().padStart(2, '0')}`;
                }, 1000);
            }

            checkBiometricSupport() {
                if (window.PublicKeyCredential) {
                    const biometricMethod = document.querySelector('[data-method="biometric"]');
                    biometricMethod.style.display = 'flex';
                    
                    biometricMethod.addEventListener('click', () => {
                        this.authenticateWithBiometric();
                    });
                }
            }

            async authenticateWithBiometric() {
                try {
                    this.showLoading(true, 'Aguardando autenticação biométrica...');
                    
                    const isAuthenticated = await this.simulateBiometricAuth();
                    
                    if (isAuthenticated) {
                        this.showNotification('Autenticação biométrica bem-sucedida!', 'success');
                    } else {
                        this.showNotification('Autenticação biométrica falhou.', 'error');
                    }
                } catch (error) {
                    this.showNotification('Erro na autenticação biométrica.', 'error');
                } finally {
                    this.showLoading(false);
                }
            }

            generateQRCode() {
                const qrCodeElement = document.getElementById('qrCode');
                setTimeout(() => {
                    qrCodeElement.style.background = 'linear-gradient(135deg, #667eea 0%, #764ba2 100%)';
                    qrCodeElement.innerHTML = '<i class="fas fa-check" style="color: white;"></i>';
                }, 2000);
            }

            focus2FAInput() {
                const firstInput = document.querySelector('.code-input[data-index="1"]');
                if (firstInput) {
                    setTimeout(() => firstInput.focus(), 100);
                }
            }

            async simulateLoginRequest() {
                return new Promise((resolve) => {
                    setTimeout(resolve, 1500);
                });
            }

            async simulateResendRequest() {
                return new Promise((resolve) => {
                    setTimeout(resolve, 1000);
                });
            }

            async simulateBiometricAuth() {
                return new Promise((resolve) => {
                    setTimeout(() => {
                        resolve(Math.random() > 0.3);
                    }, 2000);
                });
            }

            showNotification(message, type = 'info') {
                const notification = document.createElement('div');
                notification.className = `alert alert-${type}`;
                notification.style.cssText = `
                    position: fixed;
                    top: 25px;
                    right: 25px;
                    z-index: 10000;
                    min-width: 320px;
                    max-width: 500px;
                `;
                
                const icon = type === 'success' ? 'fa-check-circle' : 
                           type === 'error' ? 'fa-exclamation-circle' : 'fa-info-circle';
                
                notification.innerHTML = `
                    <i class="fas ${icon}"></i>
                    <span>${message}</span>
                `;
                
                document.body.appendChild(notification);
                
                setTimeout(() => {
                    if (notification.parentNode) {
                        notification.remove();
                    }
                }, 5000);
            }
        }

        document.addEventListener('DOMContentLoaded', () => {
            new AdvancedLoginManager();
        });

        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.register('/sw.js')
                .then(registration => console.log('SW registered'))
                .catch(error => console.log('SW registration failed'));
        }
    </script>
</body>
</html>