<?php
require 'db.php';
require 'security.php';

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

// Mapeamento de redirecionamento por nível de acesso
$access_redirects = [
    'admin' => 'dashboard_admin.php',
    'gerente' => 'dashboard_gerente.php',
    'supervisor' => 'dashboard_supervisor.php',
    'vendedor' => 'dashboard_vendedor.php',
    'auxiliar' => 'dashboard_auxiliar.php',
    'funcionario' => 'dashboard.php'
];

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
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - <?php echo htmlspecialchars($nome_mercearia); ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/3.9.1/chart.min.css">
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
            --bg-light: #f8f9fa;
            --bg-white: #ffffff;
            --shadow-sm: 0 2px 10px rgba(0, 0, 0, 0.08);
            --shadow-md: 0 5px 20px rgba(0, 0, 0, 0.12);
            --shadow-lg: 0 15px 35px rgba(0, 0, 0, 0.15);
            --shadow-xl: 0 25px 50px rgba(0, 0, 0, 0.25);
            --transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1);
            --transition-slow: all 0.5s cubic-bezier(0.25, 0.8, 0.25, 1);
            --border-radius: 20px;
            --border-radius-sm: 12px;
            --border-radius-lg: 28px;
            --primary-gradient: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            --secondary-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            --success-gradient: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
            --warning-gradient: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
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
            font-family: 'Segoe UI', 'Inter', system-ui, -apple-system, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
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

        .background-animation {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: -2;
            background: 
                radial-gradient(circle at 20% 80%, rgba(120, 119, 198, 0.3) 0%, transparent 50%),
                radial-gradient(circle at 80% 20%, rgba(255, 119, 198, 0.3) 0%, transparent 50%),
                radial-gradient(circle at 40% 40%, rgba(120, 219, 255, 0.3) 0%, transparent 50%);
            animation: gradientShift 15s ease-in-out infinite;
        }

        @keyframes gradientShift {
            0%, 100% { 
                transform: scale(1) rotate(0deg);
                opacity: 1;
            }
            50% { 
                transform: scale(1.1) rotate(180deg);
                opacity: 0.8;
            }
        }

        .floating-shapes {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            z-index: -1;
        }

        .shape {
            position: absolute;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            animation: float 8s ease-in-out infinite;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        @keyframes float {
            0%, 100% { 
                transform: translate(0, 0) rotate(0deg) scale(1);
                opacity: 0.7;
            }
            33% { 
                transform: translate(30px, -50px) rotate(120deg) scale(1.1);
                opacity: 1;
            }
            66% { 
                transform: translate(-20px, 20px) rotate(240deg) scale(0.9);
                opacity: 0.8;
            }
        }

        .auth-container {
            width: 100%;
            max-width: 1400px;
            margin: 0 auto;
            position: relative;
        }

        .auth-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: var(--border-radius-lg);
            box-shadow: var(--shadow-xl);
            overflow: hidden;
            transition: var(--transition-slow);
            position: relative;
            display: flex;
            min-height: 800px;
            border: 1px solid rgba(255, 255, 255, 0.3);
        }

        .auth-card:hover {
            transform: translateY(-10px);
            box-shadow: 
                0 35px 60px rgba(0, 0, 0, 0.3),
                inset 0 1px 0 rgba(255, 255, 255, 0.6);
        }

        .auth-illustration {
            flex: 1.3;
            background: var(--primary-gradient);
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 60px 40px;
            position: relative;
            overflow: hidden;
        }

        .illustration-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: 
                radial-gradient(circle at 20% 80%, rgba(255,255,255,0.1) 0%, transparent 50%),
                radial-gradient(circle at 80% 20%, rgba(255,255,255,0.05) 0%, transparent 50%);
            z-index: 1;
        }

        .illustration-content {
            position: relative;
            z-index: 2;
            text-align: center;
            width: 100%;
        }

        .store-logo {
            margin-bottom: 40px;
            animation: fadeInDown 1s ease;
        }

        .store-logo img {
            max-width: 180px;
            max-height: 100px;
            object-fit: contain;
            filter: drop-shadow(0 10px 20px rgba(0,0,0,0.3));
        }

        .animated-scene {
            position: relative;
            width: 400px;
            height: 300px;
            margin: 0 auto 50px;
            perspective: 1000px;
        }

        .scene-container {
            position: absolute;
            width: 100%;
            height: 100%;
            transform-style: preserve-3d;
            animation: sceneRotate 20s infinite linear;
        }

        @keyframes sceneRotate {
            0%, 100% { transform: rotateY(0deg) scale(1); }
            50% { transform: rotateY(10deg) scale(1.05); }
        }

        .store-building {
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 280px;
            height: 200px;
            background: linear-gradient(135deg, #FF9A9E, #FECFEF);
            border-radius: 20px 20px 0 0;
            box-shadow: 
                0 20px 40px rgba(0, 0, 0, 0.4),
                inset 0 -5px 10px rgba(0,0,0,0.1);
        }

        .store-window {
            position: absolute;
            top: 40px;
            left: 50%;
            transform: translateX(-50%);
            width: 140px;
            height: 90px;
            background: linear-gradient(135deg, #4facfe, #00f2fe);
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            font-size: 1rem;
            box-shadow: 
                inset 0 0 20px rgba(255,255,255,0.5),
                0 5px 15px rgba(0,0,0,0.3);
            animation: windowGlow 3s ease-in-out infinite;
        }

        @keyframes windowGlow {
            0%, 100% { box-shadow: inset 0 0 20px rgba(255,255,255,0.5), 0 5px 15px rgba(0,0,0,0.3); }
            50% { box-shadow: inset 0 0 30px rgba(255,255,255,0.8), 0 8px 25px rgba(0,0,0,0.4); }
        }

        .store-door {
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 70px;
            height: 100px;
            background: linear-gradient(135deg, #8B4513, #A0522D);
            border-radius: 10px 10px 0 0;
            box-shadow: inset 0 -5px 10px rgba(0,0,0,0.3);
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
            background: rgba(255, 255, 255, 0.95);
            border-radius: 12px;
            box-shadow: 
                0 8px 25px rgba(0, 0, 0, 0.2),
                inset 0 1px 0 rgba(255,255,255,0.8);
            animation: floatProduct 10s ease-in-out infinite;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.4rem;
            color: var(--primary-color);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255,255,255,0.3);
        }

        @keyframes floatProduct {
            0%, 100% { 
                transform: translate(0, 0) rotate(0deg) scale(1);
                opacity: 0.8;
            }
            25% { 
                transform: translate(40px, -60px) rotate(90deg) scale(1.1);
                opacity: 1;
            }
            50% { 
                transform: translate(-20px, -100px) rotate(180deg) scale(1);
                opacity: 0.9;
            }
            75% { 
                transform: translate(-60px, -40px) rotate(270deg) scale(1.05);
                opacity: 1;
            }
        }

        .illustration-text {
            text-align: center;
            color: white;
            z-index: 2;
            position: relative;
        }

        .illustration-text h2 {
            font-size: 2.5rem;
            margin-bottom: 20px;
            font-weight: 800;
            text-shadow: 0 4px 15px rgba(0, 0, 0, 0.3);
            animation: fadeInUp 1s ease 0.2s both;
        }

        .illustration-text p {
            font-size: 1.2rem;
            margin-bottom: 30px;
            opacity: 0.9;
            animation: fadeInUp 1s ease 0.4s both;
        }

        .store-info {
            margin-top: 40px;
            padding: 25px;
            background: rgba(255, 255, 255, 0.15);
            border-radius: 20px;
            backdrop-filter: blur(15px);
            border: 1px solid rgba(255, 255, 255, 0.3);
            animation: fadeInUp 1s ease 0.6s both;
        }

        .store-info-item {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 15px;
            color: white;
            font-size: 1rem;
        }

        .system-stats {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            margin-top: 30px;
        }

        .stat-card {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 20px;
            background: rgba(255, 255, 255, 0.15);
            border-radius: 16px;
            backdrop-filter: blur(15px);
            border: 1px solid rgba(255, 255, 255, 0.3);
            transition: var(--transition);
        }

        .stat-card:hover {
            transform: translateY(-5px);
            background: rgba(255, 255, 255, 0.25);
        }

        .stat-card i {
            font-size: 1.8rem;
            color: white;
        }

        .stat-info {
            display: flex;
            flex-direction: column;
        }

        .stat-value {
            font-weight: 800;
            font-size: 1.4rem;
            color: white;
        }

        .stat-label {
            font-size: 0.85rem;
            color: rgba(255, 255, 255, 0.9);
        }

        .auth-content {
            flex: 1;
            display: flex;
            flex-direction: column;
            background: var(--bg-white);
            position: relative;
        }

        .auth-header {
            background: linear-gradient(135deg, rgba(255,255,255,0.95) 0%, rgba(255,255,255,0.8) 100%);
            color: var(--text-dark);
            padding: 50px 40px 30px;
            text-align: center;
            border-bottom: 1px solid rgba(0, 0, 0, 0.08);
            position: relative;
            backdrop-filter: blur(10px);
        }

        .system-brand {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 20px;
            margin-bottom: 25px;
        }

        .brand-logo img {
            max-width: 60px;
            max-height: 60px;
            object-fit: contain;
        }

        .system-brand i {
            font-size: 3.2rem;
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            filter: drop-shadow(0 5px 15px rgba(0,0,0,0.1));
        }

        .system-brand h1 {
            font-size: 2.4rem;
            color: var(--primary-dark);
            font-weight: 800;
            text-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .auth-title {
            font-size: 2.4rem;
            font-weight: 800;
            margin-bottom: 15px;
            color: var(--text-dark);
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .auth-subtitle {
            font-size: 1.2rem;
            color: var(--text-medium);
            font-weight: 400;
            max-width: 500px;
            margin: 0 auto;
        }

        .login-stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin: 30px 40px;
        }

        .stat-item {
            text-align: center;
            padding: 25px 20px;
            background: linear-gradient(135deg, rgba(255,255,255,0.9) 0%, rgba(255,255,255,0.7) 100%);
            border-radius: 18px;
            transition: var(--transition);
            border: 1px solid rgba(255, 255, 255, 0.5);
            box-shadow: var(--shadow-sm);
            position: relative;
            overflow: hidden;
        }

        .stat-item::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.4), transparent);
            transition: var(--transition-slow);
        }

        .stat-item:hover::before {
            left: 100%;
        }

        .stat-item:hover {
            transform: translateY(-8px);
            box-shadow: var(--shadow-md);
        }

        .stat-number {
            font-size: 1.8rem;
            font-weight: 800;
            color: var(--primary-color);
            display: block;
            margin-bottom: 8px;
        }

        .stat-label {
            font-size: 0.9rem;
            color: var(--text-medium);
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .auth-form-container {
            padding: 0 40px 40px;
            flex: 1;
            overflow-y: auto;
            position: relative;
        }

        .alert {
            padding: 20px 25px;
            border-radius: 16px;
            margin-bottom: 30px;
            font-size: 1rem;
            display: flex;
            align-items: center;
            gap: 15px;
            animation: slideInDown 0.6s;
            border: 1px solid;
            backdrop-filter: blur(10px);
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

        .alert-success {
            background: linear-gradient(135deg, rgba(52, 168, 83, 0.1) 0%, rgba(52, 168, 83, 0.05) 100%);
            color: var(--accent-color);
            border-color: rgba(52, 168, 83, 0.2);
        }

        .login-methods {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15px;
            margin: 30px 0;
        }

        .login-method {
            padding: 25px 15px;
            border: 2px solid rgba(230, 232, 240, 0.8);
            border-radius: 16px;
            text-align: center;
            cursor: pointer;
            transition: var(--transition);
            background: rgba(255, 255, 255, 0.8);
            position: relative;
            overflow: hidden;
        }

        .login-method::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: var(--primary-gradient);
            opacity: 0;
            transition: var(--transition);
        }

        .login-method:hover {
            border-color: var(--primary-color);
            transform: translateY(-5px);
            box-shadow: var(--shadow-md);
        }

        .login-method.active {
            border-color: var(--primary-color);
            background: rgba(26, 115, 232, 0.1);
            transform: translateY(-2px);
        }

        .login-method.active::before {
            opacity: 0.1;
        }

        .method-icon {
            font-size: 2rem;
            margin-bottom: 15px;
            color: var(--primary-color);
            position: relative;
            z-index: 1;
        }

        .method-name {
            font-weight: 700;
            color: var(--text-dark);
            font-size: 1rem;
            position: relative;
            z-index: 1;
        }

        .auth-form {
            display: flex;
            flex-direction: column;
            gap: 30px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        .form-group label {
            font-weight: 700;
            color: var(--text-dark);
            font-size: 1rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .form-group input {
            padding: 22px 20px;
            border: 2px solid rgba(230, 232, 240, 0.8);
            border-radius: 16px;
            font-size: 1.05rem;
            transition: var(--transition);
            background: rgba(248, 250, 252, 0.8);
            font-family: inherit;
        }

        .form-group input:focus {
            border-color: var(--primary-color);
            background: rgba(255, 255, 255, 0.95);
            outline: none;
            box-shadow: 0 0 0 4px rgba(26, 115, 232, 0.15);
            transform: translateY(-2px);
        }

        .form-group input:valid {
            border-color: rgba(52, 168, 83, 0.3);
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
            padding: 12px;
            border-radius: 50%;
            transition: var(--transition);
        }

        .toggle-password:hover {
            background: rgba(0, 0, 0, 0.05);
            color: var(--primary-color);
        }

        .password-strength {
            margin-top: 12px;
        }

        .strength-bar {
            height: 8px;
            background: #e0e0e0;
            border-radius: 4px;
            overflow: hidden;
            margin-bottom: 8px;
            position: relative;
        }

        .strength-fill {
            height: 100%;
            transition: all 0.5s ease;
            border-radius: 4px;
        }

        .strength-text {
            font-size: 0.85rem;
            font-weight: 600;
        }

        .form-options {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin: 20px 0;
        }

        .remember-me {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .remember-me input[type="checkbox"] {
            width: 24px;
            height: 24px;
            border: 2px solid #dadce0;
            border-radius: 8px;
            cursor: pointer;
            transition: var(--transition);
            position: relative;
        }

        .remember-me input[type="checkbox"]:checked {
            background: var(--primary-color);
            border-color: var(--primary-color);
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
            font-size: 0.95rem;
            font-weight: 600;
            transition: var(--transition);
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .forgot-password:hover {
            color: var(--primary-dark);
            transform: translateX(5px);
        }

        .security-features {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15px;
            margin: 30px 0;
        }

        .security-feature {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 20px;
            background: linear-gradient(135deg, rgba(255,255,255,0.9) 0%, rgba(255,255,255,0.7) 100%);
            border-radius: 14px;
            font-size: 0.95rem;
            transition: var(--transition);
            border: 1px solid rgba(255, 255, 255, 0.5);
        }

        .security-feature:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow-sm);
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
            width: 60px;
            height: 70px;
            border: 2px solid rgba(230, 232, 240, 0.8);
            border-radius: 14px;
            text-align: center;
            font-size: 1.8rem;
            font-weight: 800;
            transition: var(--transition);
            background: rgba(248, 250, 252, 0.8);
        }

        .code-input:focus {
            border-color: var(--primary-color);
            background: rgba(255, 255, 255, 0.95);
            outline: none;
            box-shadow: 0 0 0 3px rgba(26, 115, 232, 0.15);
            transform: scale(1.05);
        }

        .code-input.filled {
            border-color: var(--accent-color);
            background: rgba(52, 168, 83, 0.1);
            animation: pulse 0.5s ease;
        }

        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.1); }
            100% { transform: scale(1.05); }
        }

        .btn {
            padding: 22px 30px;
            border-radius: 16px;
            font-weight: 800;
            text-align: center;
            cursor: pointer;
            transition: var(--transition);
            border: none;
            font-size: 1.1rem;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 15px;
            font-family: inherit;
            position: relative;
            overflow: hidden;
        }

        .btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.4), transparent);
            transition: var(--transition-slow);
        }

        .btn:hover::before {
            left: 100%;
        }

        .btn-primary {
            background: var(--primary-gradient);
            color: white;
            box-shadow: 0 10px 30px rgba(26, 115, 232, 0.4);
        }

        .btn-primary:hover {
            box-shadow: 0 15px 40px rgba(26, 115, 232, 0.6);
            transform: translateY(-5px);
        }

        .btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none !important;
        }

        .loading-spinner {
            display: none;
            width: 24px;
            height: 24px;
            border: 3px solid transparent;
            border-top: 3px solid white;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .quick-login-section {
            margin-top: 40px;
            padding-top: 30px;
            border-top: 1px solid rgba(0, 0, 0, 0.1);
        }

        .divider {
            text-align: center;
            margin-bottom: 25px;
            color: var(--text-medium);
            font-size: 0.95rem;
            position: relative;
        }

        .divider::before,
        .divider::after {
            content: '';
            position: absolute;
            top: 50%;
            width: 30%;
            height: 1px;
            background: rgba(0, 0, 0, 0.1);
        }

        .divider::before {
            left: 0;
        }

        .divider::after {
            right: 0;
        }

        .qr-login {
            text-align: center;
        }

        .qr-code {
            width: 140px;
            height: 140px;
            margin: 0 auto 20px;
            background: var(--bg-light);
            border-radius: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3.5rem;
            color: var(--primary-color);
            border: 2px dashed #dee2e6;
            transition: var(--transition);
            position: relative;
            overflow: hidden;
        }

        .qr-code::before {
            content: '';
            position: absolute;
            width: 100%;
            height: 100%;
            background: var(--primary-gradient);
            opacity: 0;
            transition: var(--transition);
        }

        .qr-code:hover::before {
            opacity: 0.1;
        }

        .qr-code:hover {
            transform: scale(1.05);
            border-color: var(--primary-color);
        }

        .auth-footer {
            text-align: center;
            margin-top: 40px;
            color: var(--text-medium);
            font-size: 1rem;
            padding-top: 30px;
            border-top: 1px solid rgba(0, 0, 0, 0.1);
        }

        .auth-footer a {
            color: var(--primary-color);
            text-decoration: none;
            font-weight: 800;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .auth-footer a:hover {
            color: var(--primary-dark);
            transform: translateX(5px);
        }

        .maintenance-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.9);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 10000;
            backdrop-filter: blur(10px);
        }

        .maintenance-modal {
            background: white;
            padding: 50px;
            border-radius: 24px;
            text-align: center;
            max-width: 450px;
            box-shadow: var(--shadow-xl);
            animation: bounceIn 1s ease;
        }

        .maintenance-modal i {
            font-size: 4.5rem;
            color: var(--warning-color);
            margin-bottom: 25px;
        }

        .maintenance-modal h3 {
            font-size: 1.8rem;
            margin-bottom: 20px;
            color: var(--text-dark);
        }

        .maintenance-timer {
            margin-top: 25px;
            padding: 20px;
            background: #fff3cd;
            border-radius: 14px;
            border: 1px solid #ffeaa7;
            font-weight: 700;
            font-size: 1.2rem;
        }

        /* Animações personalizadas */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes fadeInDown {
            from {
                opacity: 0;
                transform: translateY(-30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes bounceIn {
            0% {
                opacity: 0;
                transform: scale(0.3);
            }
            50% {
                opacity: 1;
                transform: scale(1.05);
            }
            70% {
                transform: scale(0.9);
            }
            100% {
                opacity: 1;
                transform: scale(1);
            }
        }

        /* Responsividade */
        @media (max-width: 1200px) {
            .auth-card {
                flex-direction: column;
                min-height: auto;
            }
            
            .auth-illustration {
                padding: 40px 30px;
            }
            
            .animated-scene {
                width: 300px;
                height: 250px;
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
                grid-template-columns: 1fr;
            }
            
            .login-methods {
                grid-template-columns: 1fr;
            }
            
            .security-features {
                grid-template-columns: 1fr;
            }
            
            .system-stats {
                grid-template-columns: 1fr;
            }
            
            .code-inputs {
                gap: 8px;
            }
            
            .code-input {
                width: 50px;
                height: 60px;
                font-size: 1.5rem;
            }
        }

        /* Dark mode support */
        @media (prefers-color-scheme: dark) {
            .auth-content {
                background: #1a1a1a;
                color: #ffffff;
            }
            
            .auth-header {
                background: linear-gradient(135deg, rgba(26,26,26,0.95) 0%, rgba(26,26,26,0.8) 100%);
                color: #ffffff;
            }
            
            .form-group input {
                background: rgba(255, 255, 255, 0.05);
                border-color: rgba(255, 255, 255, 0.1);
                color: #ffffff;
            }
            
            .form-group input:focus {
                background: rgba(255, 255, 255, 0.1);
            }
        }

        /* Scrollbar personalizado */
        .auth-form-container::-webkit-scrollbar {
            width: 8px;
        }

        .auth-form-container::-webkit-scrollbar-track {
            background: rgba(0, 0, 0, 0.1);
            border-radius: 4px;
        }

        .auth-form-container::-webkit-scrollbar-thumb {
            background: var(--primary-color);
            border-radius: 4px;
        }

        .auth-form-container::-webkit-scrollbar-thumb:hover {
            background: var(--primary-dark);
        }
    </style>
</head>
<body>
    <div class="background-animation"></div>
    <div class="floating-shapes" id="floatingShapes"></div>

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
                <div class="illustration-overlay"></div>
                <div class="illustration-content">
                    <?php if (!empty($logo_url)): ?>
                    <div class="store-logo">
                        <img src="<?php echo htmlspecialchars($logo_url); ?>" alt="<?php echo htmlspecialchars($nome_mercearia); ?>">
                    </div>
                    <?php endif; ?>
                    
                    <div class="animated-scene">
                        <div class="scene-container">
                            <div class="store-building">
                                <div class="store-window">
                                    <?php echo substr($nome_mercearia, 0, 15) . (strlen($nome_mercearia) > 15 ? '...' : ''); ?>
                                </div>
                                <div class="store-door"></div>
                            </div>
                            <div class="floating-products" id="floatingProducts"></div>
                        </div>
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
                        <h1>XhalungaInc.</h1>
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
                        <p style="margin-top: 15px; font-size: 0.85rem; opacity: 0.7;">
                            &copy; 2024 <?php echo htmlspecialchars($nome_mercearia); ?>. 
                            <span id="version">v3.0.0</span> | 
                            <span id="serverTime"></span>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/3.9.1/chart.min.js"></script>
    <script>
        class AdvancedLoginSystem {
            constructor() {
                this.currentMethod = 'email';
                this.is2FARequired = <?php echo $require2FA ? 'true' : 'false'; ?>;
                this.resendTimer = 60;
                this.timerInterval = null;
                this.isMaintenance = <?php echo $maintenance_mode ? 'true' : 'false'; ?>;
                this.loginAttempts = 0;
                this.eyeOpen = true;
                this.init();
            }

            init() {
                this.createFloatingShapes();
                this.createFloatingProducts();
                this.setupEventListeners();
                this.setupValidation();
                this.setup2FA();
                this.startLiveStats();
                this.startServerTime();
                this.setupChart();
                
                if (this.is2FARequired) {
                    this.startResendTimer();
                    this.focus2FAInput();
                }

                if (this.isMaintenance) {
                    this.startMaintenanceTimer();
                }

                this.checkBiometricSupport();
                this.generateQRCode();
                this.setupAutoSave();
                this.setupAccessibility();
            }

            createFloatingShapes() {
                const container = document.getElementById('floatingShapes');
                const shapeCount = 15;

                for (let i = 0; i < shapeCount; i++) {
                    const shape = document.createElement('div');
                    shape.className = 'shape';
                    
                    const size = Math.random() * 120 + 30;
                    const posX = Math.random() * 100;
                    const posY = Math.random() * 100;
                    const delay = Math.random() * 5;
                    const duration = Math.random() * 8 + 8;
                    const colors = [
                        'rgba(102, 126, 234, 0.1)',
                        'rgba(118, 75, 162, 0.1)',
                        'rgba(255, 255, 255, 0.1)',
                        'rgba(120, 219, 255, 0.1)'
                    ];
                    const color = colors[Math.floor(Math.random() * colors.length)];
                    
                    shape.style.width = `${size}px`;
                    shape.style.height = `${size}px`;
                    shape.style.left = `${posX}%`;
                    shape.style.top = `${posY}%`;
                    shape.style.animationDelay = `${delay}s`;
                    shape.style.animationDuration = `${duration}s`;
                    shape.style.background = color;
                    
                    container.appendChild(shape);
                }
            }

            createFloatingProducts() {
                const container = document.getElementById('floatingProducts');
                const products = ['🥫', '🍶', '🧴', '🍞', '🥤', '🧃', '🍪', '🧼', '🍫', '☕'];
                const productCount = 10;

                for (let i = 0; i < productCount; i++) {
                    const product = document.createElement('div');
                    product.className = 'product';
                    
                    const size = Math.random() * 50 + 35;
                    const posX = Math.random() * 80 + 10;
                    const posY = Math.random() * 70 + 10;
                    const delay = Math.random() * 5;
                    const duration = Math.random() * 8 + 8;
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
                        this.saveToLocalStorage(e.target);
                    });
                    
                    // Auto-avanço para campos de código
                    if (field.classList.contains('code-input')) {
                        field.addEventListener('input', (e) => {
                            if (e.target.value.length === 1) {
                                const nextIndex = parseInt(e.target.dataset.index) + 1;
                                const nextInput = document.querySelector(`.code-input[data-index="${nextIndex}"]`);
                                if (nextInput) nextInput.focus();
                            }
                        });
                    }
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

                // Teclas de atalho
                document.addEventListener('keydown', (e) => {
                    this.handleKeyboardShortcuts(e);
                });

                // Load saved data
                this.loadFromLocalStorage();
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
                            
                            // Auto-avanço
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
                        } else if (e.key === 'ArrowLeft' && index > 0) {
                            codeInputs[index - 1].focus();
                        } else if (e.key === 'ArrowRight' && index < codeInputs.length - 1) {
                            codeInputs[index + 1].focus();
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

            setupChart() {
                const ctx = document.createElement('canvas');
                ctx.style.display = 'none';
                document.body.appendChild(ctx);
                
                // Simulação de gráfico de atividades (poderia ser integrado com dados reais)
                new Chart(ctx, {
                    type: 'line',
                    data: {
                        labels: ['08:00', '10:00', '12:00', '14:00', '16:00', '18:00'],
                        datasets: [{
                            label: 'Atividades Hoje',
                            data: [12, 19, 3, 5, 2, 3],
                            borderColor: '#1a73e8',
                            tension: 0.4,
                            fill: true
                        }]
                    },
                    options: {
                        responsive: true,
                        plugins: {
                            legend: {
                                display: false
                            }
                        }
                    }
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
                messageElement.style.fontSize = '14px';
                messageElement.style.marginTop = '8px';
                messageElement.style.fontWeight = '600';
                messageElement.style.transition = 'all 0.3s ease';
                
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
                
                if (this.eyeOpen) {
                    input.type = 'text';
                    icon.classList.remove('fa-eye');
                    icon.classList.add('fa-eye-slash');
                    this.eyeOpen = false;
                } else {
                    input.type = 'password';
                    icon.classList.remove('fa-eye-slash');
                    icon.classList.add('fa-eye');
                    this.eyeOpen = true;
                }
            }

            updatePasswordStrength(password) {
                const strengthIndicator = document.getElementById('passwordStrength');
                const strength = this.calculatePasswordStrength(password);
                this.updatePasswordStrengthIndicator(strengthIndicator, strength);
            }

            calculatePasswordStrength(password) {
                let score = 0;
                
                if (password.length >= 6) score++;
                if (password.length >= 8) score++;
                if (password.length >= 12) score++;
                if (/[A-Z]/.test(password)) score++;
                if (/[a-z]/.test(password)) score++;
                if (/[0-9]/.test(password)) score++;
                if (/[^A-Za-z0-9]/.test(password)) score++;
                
                return Math.min(score, 6);
            }

            updatePasswordStrengthIndicator(indicator, strength) {
                const levels = [
                    { text: 'Muito Fraca', color: '#ea4335', width: '16%' },
                    { text: 'Fraca', color: '#fbbc05', width: '32%' },
                    { text: 'Razoável', color: '#fbbc05', width: '48%' },
                    { text: 'Boa', color: '#34a853', width: '64%' },
                    { text: 'Forte', color: '#34a853', width: '80%' },
                    { text: 'Muito Forte', color: '#34a853', width: '100%' }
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
                this.loginAttempts++;

                try {
                    await this.simulateLoginRequest();
                    this.showNotification('Login realizado com sucesso!', 'success');
                    
                    // Redirecionamento simulado - na prática seria feito pelo PHP
                    setTimeout(() => {
                        window.location.href = 'dashboard.php';
                    }, 1500);
                    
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
                    const todayLogins = document.getElementById('todayLogins');
                    
                    const currentActivities = parseInt(todayActivities.textContent);
                    const currentLogins = parseInt(todayLogins.textContent);
                    
                    const activityVariation = Math.random() * 2;
                    const loginVariation = Math.random();
                    
                    todayActivities.textContent = Math.max(0, currentActivities + Math.round(activityVariation));
                    todayLogins.textContent = Math.max(0, currentLogins + Math.round(loginVariation));
                    
                    this.animateCounter(todayActivities, currentActivities, parseInt(todayActivities.textContent));
                    this.animateCounter(todayLogins, currentLogins, parseInt(todayLogins.textContent));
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
                        // Preencher automaticamente (simulação)
                        document.getElementById('emailOuNome').value = 'usuario.biometrico@example.com';
                        document.getElementById('senha').value = 'senhaBiometrica123';
                        this.updatePasswordStrength('senhaBiometrica123');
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
                    qrCodeElement.title = 'QR Code gerado - Use o app móvel para escanear';
                }, 2000);
            }

            setupAutoSave() {
                // Salva dados do formulário periodicamente
                setInterval(() => {
                    this.saveToLocalStorage();
                }, 30000);
            }

            saveToLocalStorage(field = null) {
                const formData = {
                    emailOuNome: document.getElementById('emailOuNome').value,
                    lembrar: document.getElementById('lembrar').checked,
                    method: this.currentMethod
                };
                
                localStorage.setItem('loginFormData', JSON.stringify(formData));
                
                if (field) {
                    this.showAutoSaveIndicator(field);
                }
            }

            loadFromLocalStorage() {
                const savedData = localStorage.getItem('loginFormData');
                if (savedData) {
                    const formData = JSON.parse(savedData);
                    document.getElementById('emailOuNome').value = formData.emailOuNome || '';
                    document.getElementById('lembrar').checked = formData.lembrar || false;
                    
                    if (formData.method) {
                        this.switchLoginMethod(formData.method);
                    }
                }
            }

            showAutoSaveIndicator(field) {
                const indicator = document.createElement('div');
                indicator.textContent = '✓ Salvo';
                indicator.style.cssText = `
                    position: absolute;
                    right: 10px;
                    top: 50%;
                    transform: translateY(-50%);
                    background: #34a853;
                    color: white;
                    padding: 4px 8px;
                    border-radius: 12px;
                    font-size: 0.7rem;
                    font-weight: bold;
                    opacity: 0;
                    transition: opacity 0.3s ease;
                `;
                
                field.parentElement.style.position = 'relative';
                field.parentElement.appendChild(indicator);
                
                indicator.style.opacity = '1';
                
                setTimeout(() => {
                    indicator.style.opacity = '0';
                    setTimeout(() => indicator.remove(), 300);
                }, 1000);
            }

            setupAccessibility() {
                // Adiciona labels ARIA para melhor acessibilidade
                document.querySelectorAll('input').forEach(input => {
                    if (!input.id) return;
                    
                    const label = document.querySelector(`label[for="${input.id}"]`);
                    if (label) {
                        input.setAttribute('aria-labelledby', label.id || input.id + '-label');
                    }
                });

                // Foco visual melhorado
                document.addEventListener('keydown', (e) => {
                    if (e.key === 'Tab') {
                        document.body.classList.add('keyboard-navigation');
                    }
                });

                document.addEventListener('mousedown', () => {
                    document.body.classList.remove('keyboard-navigation');
                });
            }

            handleKeyboardShortcuts(e) {
                // Ctrl+Enter para submeter o formulário
                if (e.ctrlKey && e.key === 'Enter') {
                    e.preventDefault();
                    document.getElementById('loginForm').dispatchEvent(new Event('submit'));
                }
                
                // Alt+E para focar no email
                if (e.altKey && e.key === 'e') {
                    e.preventDefault();
                    document.getElementById('emailOuNome').focus();
                }
                
                // Alt+S para focar na senha
                if (e.altKey && e.key === 's') {
                    e.preventDefault();
                    document.getElementById('senha').focus();
                }
            }

            focus2FAInput() {
                const firstInput = document.querySelector('.code-input[data-index="1"]');
                if (firstInput) {
                    setTimeout(() => firstInput.focus(), 100);
                }
            }

            async simulateLoginRequest() {
                return new Promise((resolve) => {
                    setTimeout(resolve, 2000);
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
                        resolve(Math.random() > 0.2); // 80% de sucesso
                    }, 2000);
                });
            }

            showNotification(message, type = 'info') {
                const notification = document.createElement('div');
                notification.className = `alert alert-${type} animate__animated animate__fadeInRight`;
                notification.style.cssText = `
                    position: fixed;
                    top: 25px;
                    right: 25px;
                    z-index: 10000;
                    min-width: 320px;
                    max-width: 500px;
                    animation-duration: 0.5s;
                `;
                
                const icon = type === 'success' ? 'fa-check-circle' : 
                           type === 'error' ? 'fa-exclamation-circle' : 
                           type === 'warning' ? 'fa-exclamation-triangle' : 'fa-info-circle';
                
                notification.innerHTML = `
                    <i class="fas ${icon}"></i>
                    <span>${message}</span>
                `;
                
                document.body.appendChild(notification);
                
                // Remover após 5 segundos
                setTimeout(() => {
                    notification.style.animation = 'animate__fadeOutRight 0.5s';
                    setTimeout(() => {
                        if (notification.parentNode) {
                            notification.remove();
                        }
                    }, 500);
                }, 5000);
            }
        }

        // Inicializar o sistema quando o DOM estiver carregado
        document.addEventListener('DOMContentLoaded', () => {
            const loginSystem = new AdvancedLoginSystem();
            
            // Expor globalmente para debugging (remover em produção)
            window.loginSystem = loginSystem;
        });

        // Service Worker para funcionalidades offline
        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.register('/sw.js')
                .then(registration => {
                    console.log('Service Worker registrado com sucesso:', registration);
                })
                .catch(error => {
                    console.log('Falha no registro do Service Worker:', error);
                });
        }

        // Preload de recursos críticos
        const criticalResources = [
            'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css',
            'https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css'
        ];

        criticalResources.forEach(resource => {
            const link = document.createElement('link');
            link.rel = 'preload';
            link.href = resource;
            link.as = 'style';
            document.head.appendChild(link);
        });

        // ADICIONADO: Monitoramento de atividades suspeitas
class SecurityMonitor {
    constructor() {
        this.lastActivity = Date.now();
        this.inactivityTimeout = 300000; // 5 minutos
        this.setupActivityMonitoring();
        this.setupCopyProtection();
        this.setupInspectElementProtection();
        this.setupTabChangeDetection();
        this.setupMouseTracking();
    }

    setupActivityMonitoring() {
        // Resetar timer em qualquer atividade do usuário
        const events = ['mousemove', 'keypress', 'click', 'scroll', 'touchstart'];
        events.forEach(event => {
            document.addEventListener(event, () => {
                this.lastActivity = Date.now();
            });
        });

        // Verificar inatividade periodicamente
        setInterval(() => {
            const inactiveTime = Date.now() - this.lastActivity;
            if (inactiveTime > this.inactivityTimeout) {
                this.handleInactivity();
            }
        }, 60000); // Verificar a cada minuto
    }

    setupCopyProtection() {
        // Prevenir cópia de dados sensíveis
        document.addEventListener('copy', (e) => {
            const selection = window.getSelection().toString();
            if (selection.includes('@') || /\d{3,}/.test(selection)) {
                e.preventDefault();
                this.showSecurityWarning('Cópia de informações sensíveis bloqueada por segurança.');
            }
        });
    }

    setupInspectElementProtection() {
        // Detectar abertura do DevTools
        const devtools = /./;
        devtools.toString = function() {
            this.opened = true;
            return '';
        };

        setInterval(() => {
            console.log(devtools);
            console.clear();
        }, 1000);
    }

    setupTabChangeDetection() {
        document.addEventListener('visibilitychange', () => {
            if (document.hidden) {
                // Usuário mudou para outra aba/guia
                this.logSuspiciousActivity('tab_change', {
                    action: 'user_changed_tab',
                    time: new Date().toISOString()
                });
            }
        });
    }

    setupMouseTracking() {
        let mouseMovement = 0;
        let lastX = 0;
        let lastY = 0;

        document.addEventListener('mousemove', (e) => {
            const deltaX = Math.abs(e.clientX - lastX);
            const deltaY = Math.abs(e.clientY - lastY);
            mouseMovement += Math.sqrt(deltaX * deltaX + deltaY * deltaY);

            lastX = e.clientX;
            lastY = e.clientY;

            // Detectando movimentos suspeitos (muito rápidos ou padronizados)
            if (deltaX > 100 || deltaY > 100) {
                this.logSuspiciousActivity('suspicious_mouse_movement', {
                    deltaX,
                    deltaY,
                    mouseMovement
                });
            }
        });
    }

    handleInactivity() {
        // Mostrar aviso de inatividade
        this.showNotification('Sua sessão será encerrada por inatividade em 1 minuto.', 'warning');
        
        // Desconectar após mais 1 minuto
        setTimeout(() => {
            this.forceLogout();
        }, 60000);
    }

    showSecurityWarning(message) {
        const warning = document.createElement('div');
        warning.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            background: #ff4444;
            color: white;
            padding: 15px 20px;
            border-radius: 8px;
            z-index: 10000;
            box-shadow: 0 5px 15px rgba(0,0,0,0.3);
            animation: slideInRight 0.5s ease;
            max-width: 300px;
        `;
        warning.innerHTML = `
            <i class="fas fa-shield-alt" style="margin-right: 10px;"></i>
            <strong>Segurança:</strong> ${message}
        `;
        
        document.body.appendChild(warning);
        
        setTimeout(() => {
            warning.style.animation = 'slideOutRight 0.5s ease';
            setTimeout(() => warning.remove(), 500);
        }, 5000);
    }

    logSuspiciousActivity(type, data) {
        // Enviar para o servidor via AJAX
        fetch('log_security.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                type: type,
                data: data,
                timestamp: new Date().toISOString(),
                page: window.location.pathname
            })
        }).catch(console.error);
    }

    forceLogout() {
        fetch('force_logout.php', {
            method: 'POST',
            credentials: 'same-origin'
        }).then(() => {
            window.location.href = 'login.php?session=expired';
        }).catch(() => {
            window.location.href = 'login.php?session=expired';
        });
    }
}

// ADICIONADO: Validação em tempo real do formulário
function setupRealTimeValidation() {
    const emailInput = document.getElementById('emailOuNome');
    const passwordInput = document.getElementById('senha');
    
    if (emailInput) {
        emailInput.addEventListener('blur', async () => {
            const email = emailInput.value.trim();
            if (email && validateEmail(email)) {
                // Verificar se email existe
                const exists = await checkUserExists(email);
                if (!exists) {
                    showFieldError(emailInput, 'Usuário não encontrado');
                } else {
                    clearFieldError(emailInput);
                }
            }
        });
    }
    
    if (passwordInput) {
        passwordInput.addEventListener('input', () => {
            const password = passwordInput.value;
            const strength = calculatePasswordStrength(password);
            updatePasswordStrengthUI(strength);
        });
    }
}

// ADICIONADO: Verificar existência do usuário via AJAX
async function checkUserExists(identifier) {
    try {
        const response = await fetch('check_user.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ identifier: identifier })
        });
        
        const data = await response.json();
        return data.exists;
    } catch (error) {
        console.error('Erro ao verificar usuário:', error);
        return false;
    }
}

// ADICIONADO: Cálculo de força da senha
function calculatePasswordStrength(password) {
    let score = 0;
    
    // Comprimento
    if (password.length >= 12) score += 2;
    else if (password.length >= 8) score += 1;
    
    // Diversidade
    if (/[a-z]/.test(password)) score += 1;
    if (/[A-Z]/.test(password)) score += 1;
    if (/[0-9]/.test(password)) score += 1;
    if (/[^a-zA-Z0-9]/.test(password)) score += 1;
    
    // Penalizar sequências
    const sequences = ['123', 'abc', 'qwe', 'asd', 'zxc'];
    sequences.forEach(seq => {
        if (password.toLowerCase().includes(seq)) {
            score = Math.max(0, score - 1);
        }
    });
    
    // Penalizar senhas comuns
    const commonPasswords = ['password', '123456', '12345678', 'qwerty'];
    if (commonPasswords.includes(password.toLowerCase())) {
        score = 0;
    }
    
    return Math.min(score, 5);
}

// ADICIONADO: Atualizar UI da força da senha
function updatePasswordStrengthUI(strength) {
    const strengthBar = document.querySelector('.strength-bar');
    const strengthText = document.querySelector('.strength-text');
    
    if (!strengthBar || !strengthText) return;
    
    const levels = [
        { text: 'Muito Fraca', color: '#ff4444', width: '20%' },
        { text: 'Fraca', color: '#ff8800', width: '40%' },
        { text: 'Moderada', color: '#ffbb33', width: '60%' },
        { text: 'Forte', color: '#00C851', width: '80%' },
        { text: 'Muito Forte', color: '#007E33', width: '100%' }
    ];
    
    const level = levels[strength] || levels[0];
    
    strengthBar.innerHTML = `
        <div class="strength-fill" style="width: ${level.width}; background: ${level.color};"></div>
    `;
    strengthText.textContent = level.text;
    strengthText.style.color = level.color;
}

// ADICIONADO: Validação de email
function validateEmail(email) {
    const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return re.test(email);
}

// ADICIONADO: Mostrar erro no campo
function showFieldError(field, message) {
    let errorElement = field.parentElement.querySelector('.field-error');
    if (!errorElement) {
        errorElement = document.createElement('div');
        errorElement.className = 'field-error';
        errorElement.style.cssText = `
            color: #ff4444;
            font-size: 12px;
            margin-top: 5px;
            font-weight: 600;
        `;
        field.parentElement.appendChild(errorElement);
    }
    errorElement.textContent = message;
    field.style.borderColor = '#ff4444';
}

// ADICIONADO: Limpar erro do campo
function clearFieldError(field) {
    const errorElement = field.parentElement.querySelector('.field-error');
    if (errorElement) {
        errorElement.remove();
    }
    field.style.borderColor = '';
}

// ADICIONADO: Sistema de recuperação de conta
function showAccountRecovery() {
    const recoveryModal = document.createElement('div');
    recoveryModal.style.cssText = `
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0,0,0,0.8);
        display: flex;
        align-items: center;
        justify-content: center;
        z-index: 10000;
    `;
    
    recoveryModal.innerHTML = `
        <div style="
            background: white;
            padding: 40px;
            border-radius: 20px;
            max-width: 500px;
            width: 90%;
            animation: fadeIn 0.3s ease;
        ">
            <h2 style="color: #1a73e8; margin-bottom: 20px;">
                <i class="fas fa-key"></i> Recuperar Acesso
            </h2>
            
            <div class="form-group">
                <label for="recoveryEmail">
                    <i class="fas fa-envelope"></i> Digite seu email
                </label>
                <input type="email" id="recoveryEmail" placeholder="seu@email.com" 
                       style="width: 100%; padding: 15px; border: 2px solid #e6e8f0; border-radius: 10px;">
            </div>
            
            <div style="margin-top: 30px; display: flex; gap: 15px; justify-content: flex-end;">
                <button onclick="this.closest('div[style]').remove()" 
                        style="padding: 12px 25px; background: #f8f9fa; border: 2px solid #e6e8f0; 
                               border-radius: 10px; cursor: pointer;">
                    Cancelar
                </button>
                <button onclick="sendRecoveryEmail()" 
                        style="padding: 12px 25px; background: #1a73e8; color: white; 
                               border: none; border-radius: 10px; cursor: pointer;">
                    Enviar Link
                </button>
            </div>
        </div>
    `;
    
    document.body.appendChild(recoveryModal);
}

// ADICIONADO: Enviar email de recuperação
async function sendRecoveryEmail() {
    const email = document.getElementById('recoveryEmail').value;
    
    if (!validateEmail(email)) {
        alert('Por favor, insira um email válido.');
        return;
    }
    
    try {
        const response = await fetch('send_recovery.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ email: email })
        });
        
        const data = await response.json();
        
        if (data.success) {
            alert('Email de recuperação enviado! Verifique sua caixa de entrada.');
            document.querySelector('div[style*="position: fixed"]').remove();
        } else {
            alert('Erro ao enviar email. Tente novamente.');
        }
    } catch (error) {
        alert('Erro de conexão. Tente novamente.');
    }
}

// ADICIONADO: Inicializar todas as funcionalidades
function initializeEnhancedFeatures() {
    // Inicializar monitor de segurança
    const securityMonitor = new SecurityMonitor();
    
    // Configurar validação em tempo real
    setupRealTimeValidation();
    
    // Adicionar link de recuperação
    const forgotLink = document.querySelector('.forgot-password');
    if (forgotLink) {
        forgotLink.addEventListener('click', (e) => {
            e.preventDefault();
            showAccountRecovery();
        });
    }
    
    // Adicionar atalhos de teclado
    document.addEventListener('keydown', (e) => {
        // Ctrl + Shift + R para recuperação
        if (e.ctrlKey && e.shiftKey && e.key === 'R') {
            e.preventDefault();
            showAccountRecovery();
        }
        
        // Esc para fejar modais
        if (e.key === 'Escape') {
            const modals = document.querySelectorAll('div[style*="position: fixed"]');
            modals.forEach(modal => modal.remove());
        }
    });
    
    // Detectar teclas de atalho do navegador
    document.addEventListener('keydown', (e) => {
        // Prevenir F12, Ctrl+Shift+I, Ctrl+Shift+J, Ctrl+U
        if (e.key === 'F12' || 
            (e.ctrlKey && e.shiftKey && (e.key === 'I' || e.key === 'J')) ||
            (e.ctrlKey && e.key === 'u')) {
            e.preventDefault();
            securityMonitor.showSecurityWarning('Ação bloqueada por segurança.');
        }
    });
    
    // Monitorar tentativas de login muito rápidas (bots)
    let loginAttempts = 0;
    const loginForm = document.getElementById('loginForm');
    if (loginForm) {
        loginForm.addEventListener('submit', () => {
            loginAttempts++;
            if (loginAttempts > 3) {
                securityMonitor.logSuspiciousActivity('rapid_login_attempts', {
                    attempts: loginAttempts,
                    timeBetween: 'very_short'
                });
            }
        });
    }
}

// Inicializar quando o DOM estiver carregado
document.addEventListener('DOMContentLoaded', () => {
    initializeEnhancedFeatures();
});
    </script>
</body>
</html>