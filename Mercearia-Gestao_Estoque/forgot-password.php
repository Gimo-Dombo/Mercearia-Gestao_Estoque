<?php
require 'db.php';
require 'security.php';

// Iniciar sessão segura
startSecureSession();

// Gerar token CSRF
$csrf_token = generateCSRFToken();

// Buscar configurações da mercearia
$config_query = $mysqli->query("SELECT nome_mercearia, telefone, endereco, logo_url, cor_primaria, cor_secundaria FROM configuracoes LIMIT 1");
$config = $config_query->fetch_assoc();
$nome_mercearia = $config['nome_mercearia'] ?? 'XhalungaInc.';
$telefone_mercearia = $config['telefone'] ?? '+258 84 886 0487';
$endereco_mercearia = $config['endereco'] ?? 'Maputo, Mozambique';
$logo_url = $config['logo_url'] ?? 'xhalungaInc.png';
$cor_primaria = $config['cor_primaria'] ?? '#1a73e8';
$cor_secundaria = $config['cor_secundaria'] ?? '#4285f4';

// Estados do processo
$step = isset($_GET['step']) ? intval($_GET['step']) : 1;
$email = isset($_SESSION['reset_email']) ? $_SESSION['reset_email'] : '';
$success_message = '';
$error_message = '';

// Processar solicitação de redefinição
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $error_message = "Token de segurança inválido.";
    } else {
        switch ($step) {
            case 1:
                // Verificar email
                $email = sanitizeInput($_POST['email']);
                if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $user = findUserByEmail($mysqli, $email);
                    if ($user && $user['ativo']) {
                        // Gerar token de redefinição
                        $token = bin2hex(random_bytes(32));
                        $expires = date('Y-m-d H:i:s', time() + 3600); // 1 hora
                        
                        // Salvar token no banco
                        $stmt = $mysqli->prepare("
                            INSERT INTO password_resets (email, token, expires_at) 
                            VALUES (?, ?, ?)
                            ON DUPLICATE KEY UPDATE token = ?, expires_at = ?
                        ");
                        $stmt->bind_param("sssss", $email, $token, $expires, $token, $expires);
                        
                        if ($stmt->execute()) {
                            $_SESSION['reset_email'] = $email;
                            $_SESSION['reset_token'] = $token;
                            
                            // Enviar email (simulação)
                            if (sendResetEmail($email, $token)) {
                                $step = 2;
                                $success_message = "Enviamos um link de redefinição para seu email.";
                            } else {
                                $error_message = "Erro ao enviar email. Tente novamente.";
                            }
                        } else {
                            $error_message = "Erro interno. Tente novamente.";
                        }
                        $stmt->close();
                    } else {
                        $error_message = "Email não encontrado ou conta desativada.";
                    }
                } else {
                    $error_message = "Por favor, insira um email válido.";
                }
                break;
                
            case 2:
                // Verificar código
                $code = sanitizeInput($_POST['code'] ?? '');
                $token = $_SESSION['reset_token'] ?? '';
                
                if (verifyResetCode($mysqli, $email, $token)) {
                    $step = 3;
                    $success_message = "Código verificado com sucesso!";
                } else {
                    $error_message = "Código inválido ou expirado.";
                }
                break;
                
            case 3:
                // Redefinir senha
                $new_password = $_POST['new_password'] ?? '';
                $confirm_password = $_POST['confirm_password'] ?? '';
                $token = $_SESSION['reset_token'] ?? '';
                
                if (strlen($new_password) < 6) {
                    $error_message = "A senha deve ter pelo menos 6 caracteres.";
                } elseif ($new_password !== $confirm_password) {
                    $error_message = "As senhas não coincidem.";
                } elseif (verifyResetCode($mysqli, $email, $token)) {
                    // Buscar usuário novamente para obter o ID
                    $user = findUserByEmail($mysqli, $email);
                    
                    if ($user) {
                        // Atualizar senha
                        $password_hash = password_hash($new_password, PASSWORD_DEFAULT);
                        $stmt = $mysqli->prepare("UPDATE usuarios SET senha = ? WHERE email = ?");
                        $stmt->bind_param("ss", $password_hash, $email);
                        
                        if ($stmt->execute()) {
                            // Limpar tokens
                            $mysqli->query("DELETE FROM password_resets WHERE email = '$email'");
                            
                            // Registrar atividade
                            logActivity($mysqli, $user['id'], 'PASSWORD_RESET', 'Senha redefinida com sucesso');
                            
                            // Limpar sessão
                            unset($_SESSION['reset_email']);
                            unset($_SESSION['reset_token']);
                            
                            $step = 4;
                            $success_message = "Senha redefinida com sucesso!";
                        } else {
                            $error_message = "Erro ao redefinir senha.";
                        }
                        $stmt->close();
                    } else {
                        $error_message = "Usuário não encontrado.";
                    }
                } else {
                    $error_message = "Token inválido ou expirado.";
                }
                break;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recuperar Senha - <?php echo htmlspecialchars($nome_mercearia); ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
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
            --glass-bg: rgba(255, 255, 255, 0.1);
            --glass-border: rgba(255, 255, 255, 0.2);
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
            max-width: 500px;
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
            border: 1px solid rgba(255, 255, 255, 0.3);
        }

        .auth-card:hover {
            transform: translateY(-5px);
            box-shadow: 
                0 25px 50px rgba(0, 0, 0, 0.3),
                inset 0 1px 0 rgba(255, 255, 255, 0.6);
        }

        .auth-header {
            background: var(--primary-gradient);
            color: white;
            padding: 40px 30px 30px;
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .auth-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: 
                radial-gradient(circle at 20% 80%, rgba(255,255,255,0.1) 0%, transparent 50%),
                radial-gradient(circle at 80% 20%, rgba(255,255,255,0.05) 0%, transparent 50%);
        }

        .back-button {
            position: absolute;
            top: 20px;
            left: 20px;
            background: rgba(255, 255, 255, 0.2);
            border: none;
            color: white;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: var(--transition);
            backdrop-filter: blur(10px);
        }

        .back-button:hover {
            background: rgba(255, 255, 255, 0.3);
            transform: translateX(-3px);
        }

        .brand-logo {
            margin-bottom: 20px;
        }

        .brand-logo img {
            max-width: 80px;
            max-height: 80px;
            object-fit: contain;
            filter: drop-shadow(0 5px 15px rgba(0,0,0,0.3));
        }

        .auth-title {
            font-size: 2rem;
            font-weight: 800;
            margin-bottom: 10px;
            text-shadow: 0 2px 10px rgba(0,0,0,0.3);
        }

        .auth-subtitle {
            font-size: 1.1rem;
            opacity: 0.9;
        }

        .progress-steps {
            display: flex;
            justify-content: center;
            align-items: center;
            margin: 30px 0;
            padding: 0 30px;
        }

        .step {
            display: flex;
            flex-direction: column;
            align-items: center;
            position: relative;
            flex: 1;
        }

        .step:not(:last-child)::after {
            content: '';
            position: absolute;
            top: 20px;
            left: 60%;
            width: 80%;
            height: 2px;
            background: rgba(0, 0, 0, 0.1);
            z-index: 1;
        }

        .step.active:not(:last-child)::after {
            background: var(--primary-color);
        }

        .step-circle {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #e0e0e0;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            color: var(--text-medium);
            position: relative;
            z-index: 2;
            transition: var(--transition);
        }

        .step.active .step-circle {
            background: var(--primary-color);
            color: white;
            transform: scale(1.1);
        }

        .step.completed .step-circle {
            background: var(--accent-color);
            color: white;
        }

        .step.completed .step-circle::after {
            content: '✓';
            font-size: 1.2rem;
        }

        .step-label {
            margin-top: 10px;
            font-size: 0.85rem;
            font-weight: 600;
            color: var(--text-medium);
            text-align: center;
        }

        .step.active .step-label {
            color: var(--primary-color);
        }

        .auth-form-container {
            padding: 40px;
        }

        .alert {
            padding: 18px 20px;
            border-radius: 14px;
            margin-bottom: 25px;
            font-size: 0.95rem;
            display: flex;
            align-items: center;
            gap: 12px;
            animation: slideInDown 0.6s;
            border: 1px solid;
        }

        .alert-error {
            background: linear-gradient(135deg, rgba(234, 67, 53, 0.1) 0%, rgba(234, 67, 53, 0.05) 100%);
            color: var(--danger-color);
            border-color: rgba(234, 67, 53, 0.2);
        }

        .alert-success {
            background: linear-gradient(135deg, rgba(52, 168, 83, 0.1) 0%, rgba(52, 168, 83, 0.05) 100%);
            color: var(--accent-color);
            border-color: rgba(52, 168, 83, 0.2);
        }

        .step-content {
            animation: fadeInUp 0.6s ease;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 15px;
            margin-bottom: 25px;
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
            padding: 18px 20px;
            border: 2px solid rgba(230, 232, 240, 0.8);
            border-radius: 14px;
            font-size: 1rem;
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
            height: 6px;
            background: #e0e0e0;
            border-radius: 3px;
            overflow: hidden;
            margin-bottom: 8px;
        }

        .strength-fill {
            height: 100%;
            transition: all 0.5s ease;
            border-radius: 3px;
        }

        .strength-text {
            font-size: 0.8rem;
            font-weight: 600;
        }

        .code-inputs {
            display: flex;
            gap: 10px;
            justify-content: center;
            margin: 20px 0;
        }

        .code-input {
            width: 50px;
            height: 60px;
            border: 2px solid rgba(230, 232, 240, 0.8);
            border-radius: 12px;
            text-align: center;
            font-size: 1.5rem;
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
        }

        .btn {
            padding: 18px 25px;
            border-radius: 14px;
            font-weight: 800;
            text-align: center;
            cursor: pointer;
            transition: var(--transition);
            border: none;
            font-size: 1rem;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            font-family: inherit;
            position: relative;
            overflow: hidden;
            width: 100%;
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
            box-shadow: 0 8px 25px rgba(26, 115, 232, 0.3);
        }

        .btn-primary:hover {
            box-shadow: 0 12px 35px rgba(26, 115, 232, 0.4);
            transform: translateY(-3px);
        }

        .btn-success {
            background: var(--success-gradient);
            color: white;
            box-shadow: 0 8px 25px rgba(52, 168, 83, 0.3);
        }

        .btn-success:hover {
            box-shadow: 0 12px 35px rgba(52, 168, 83, 0.4);
            transform: translateY(-3px);
        }

        .btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none !important;
        }

        .loading-spinner {
            display: none;
            width: 20px;
            height: 20px;
            border: 2px solid transparent;
            border-top: 2px solid white;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .success-state {
            text-align: center;
            padding: 30px 0;
        }

        .success-icon {
            font-size: 4rem;
            color: var(--accent-color);
            margin-bottom: 20px;
            animation: bounceIn 1s ease;
        }

        .success-message {
            font-size: 1.2rem;
            font-weight: 600;
            color: var(--text-dark);
            margin-bottom: 30px;
        }

        .help-links {
            text-align: center;
            margin-top: 25px;
            padding-top: 25px;
            border-top: 1px solid rgba(0, 0, 0, 0.1);
        }

        .help-link {
            color: var(--primary-color);
            text-decoration: none;
            font-weight: 600;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin: 0 15px;
        }

        .help-link:hover {
            color: var(--primary-dark);
            transform: translateX(5px);
        }

        .auth-footer {
            text-align: center;
            margin-top: 30px;
            color: var(--text-medium);
            font-size: 0.9rem;
            padding-top: 20px;
            border-top: 1px solid rgba(0, 0, 0, 0.1);
        }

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

        @media (max-width: 768px) {
            .auth-container {
                padding: 15px;
            }
            
            .auth-form-container {
                padding: 30px 25px;
            }
            
            .code-inputs {
                gap: 8px;
            }
            
            .code-input {
                width: 45px;
                height: 55px;
                font-size: 1.3rem;
            }
            
            .help-links {
                display: flex;
                flex-direction: column;
                gap: 15px;
            }
            
            .help-link {
                margin: 0;
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <div class="background-animation"></div>
    <div class="floating-shapes" id="floatingShapes"></div>

    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-header">
                <a href="login.php" class="back-button">
                    <i class="fas fa-arrow-left"></i>
                </a>
                
                <?php if (!empty($logo_url)): ?>
                <div class="brand-logo">
                    <img src="<?php echo htmlspecialchars($logo_url); ?>" alt="<?php echo htmlspecialchars($nome_mercearia); ?>">
                </div>
                <?php endif; ?>
                
                <h1 class="auth-title">Recuperar Senha</h1>
                <p class="auth-subtitle">Siga os passos para redefinir sua senha</p>
            </div>

            <div class="progress-steps">
                <div class="step <?php echo $step >= 1 ? 'active' : ''; ?> <?php echo $step > 1 ? 'completed' : ''; ?>">
                    <div class="step-circle">1</div>
                    <div class="step-label">Email</div>
                </div>
                <div class="step <?php echo $step >= 2 ? 'active' : ''; ?> <?php echo $step > 2 ? 'completed' : ''; ?>">
                    <div class="step-circle">2</div>
                    <div class="step-label">Verificação</div>
                </div>
                <div class="step <?php echo $step >= 3 ? 'active' : ''; ?> <?php echo $step > 3 ? 'completed' : ''; ?>">
                    <div class="step-circle">3</div>
                    <div class="step-label">Nova Senha</div>
                </div>
                <div class="step <?php echo $step >= 4 ? 'active' : ''; ?>">
                    <div class="step-circle">4</div>
                    <div class="step-label">Concluído</div>
                </div>
            </div>

            <div class="auth-form-container">
                <?php if ($error_message): ?>
                    <div class="alert alert-error animate__animated animate__shakeX">
                        <i class="fas fa-exclamation-triangle"></i>
                        <span><?php echo htmlspecialchars($error_message); ?></span>
                    </div>
                <?php endif; ?>

                <?php if ($success_message): ?>
                    <div class="alert alert-success animate__animated animate__fadeIn">
                        <i class="fas fa-check-circle"></i>
                        <span><?php echo htmlspecialchars($success_message); ?></span>
                    </div>
                <?php endif; ?>

                <form method="POST" class="step-content" id="resetForm" novalidate>
                    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                    
                    <?php if ($step === 1): ?>
                        <div class="form-group">
                            <label for="email">
                                <i class="fas fa-envelope"></i>
                                Email de recuperação
                            </label>
                            <input type="email" id="email" name="email" required 
                                   placeholder="seu@email.com" autocomplete="email"
                                   value="<?php echo htmlspecialchars($email); ?>">
                            <div class="validation-message"></div>
                        </div>
                        
                        <button type="submit" class="btn btn-primary" id="submitButton">
                            <span class="btn-text">Enviar Link de Recuperação</span>
                            <div class="loading-spinner"></div>
                            <i class="fas fa-paper-plane"></i>
                        </button>
                        
                    <?php elseif ($step === 2): ?>
                        <div class="form-group">
                            <label for="code">
                                <i class="fas fa-shield-alt"></i>
                                Código de Verificação
                            </label>
                            <p style="margin-bottom: 20px; color: var(--text-medium); font-size: 0.95rem;">
                                Enviamos um código de 6 dígitos para <strong><?php echo htmlspecialchars($email); ?></strong>
                            </p>
                            <div class="code-inputs" id="codeInputs">
                                <input type="text" class="code-input" maxlength="1" data-index="1" autocomplete="off" inputmode="numeric">
                                <input type="text" class="code-input" maxlength="1" data-index="2" autocomplete="off" inputmode="numeric">
                                <input type="text" class="code-input" maxlength="1" data-index="3" autocomplete="off" inputmode="numeric">
                                <input type="text" class="code-input" maxlength="1" data-index="4" autocomplete="off" inputmode="numeric">
                                <input type="text" class="code-input" maxlength="1" data-index="5" autocomplete="off" inputmode="numeric">
                                <input type="text" class="code-input" maxlength="1" data-index="6" autocomplete="off" inputmode="numeric">
                            </div>
                            <input type="hidden" id="code" name="code">
                            <div class="validation-message"></div>
                        </div>
                        
                        <button type="submit" class="btn btn-primary" id="submitButton">
                            <span class="btn-text">Verificar Código</span>
                            <div class="loading-spinner"></div>
                            <i class="fas fa-check"></i>
                        </button>
                        
                        <div class="help-links">
                            <a href="#" class="help-link" id="resendCode">
                                <i class="fas fa-redo"></i>
                                Reenviar código
                            </a>
                            <span class="timer" id="resendTimer">(60s)</span>
                        </div>
                        
                    <?php elseif ($step === 3): ?>
                        <div class="form-group">
                            <label for="new_password">
                                <i class="fas fa-lock"></i>
                                Nova Senha
                            </label>
                            <div class="password-container">
                                <input type="password" id="new_password" name="new_password" required 
                                       autocomplete="new-password" placeholder="Sua nova senha">
                                <button type="button" class="toggle-password">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                            <div class="password-strength" id="passwordStrength"></div>
                            <div class="validation-message"></div>
                        </div>
                        
                        <div class="form-group">
                            <label for="confirm_password">
                                <i class="fas fa-lock"></i>
                                Confirmar Nova Senha
                            </label>
                            <div class="password-container">
                                <input type="password" id="confirm_password" name="confirm_password" required 
                                       autocomplete="new-password" placeholder="Confirme sua nova senha">
                                <button type="button" class="toggle-password">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                            <div class="validation-message"></div>
                        </div>
                        
                        <button type="submit" class="btn btn-success" id="submitButton">
                            <span class="btn-text">Redefinir Senha</span>
                            <div class="loading-spinner"></div>
                            <i class="fas fa-key"></i>
                        </button>
                        
                    <?php elseif ($step === 4): ?>
                        <div class="success-state">
                            <div class="success-icon">
                                <i class="fas fa-check-circle"></i>
                            </div>
                            <div class="success-message">
                                Senha redefinida com sucesso!
                            </div>
                            <p style="color: var(--text-medium); margin-bottom: 30px;">
                                Sua senha foi alterada com sucesso. Agora você pode fazer login com sua nova senha.
                            </p>
                            <a href="login.php" class="btn btn-primary">
                                <i class="fas fa-sign-in-alt"></i>
                                Fazer Login
                            </a>
                        </div>
                    <?php endif; ?>
                </form>

                <div class="auth-footer">
                    <p>
                        Lembrou sua senha? 
                        <a href="login.php" class="help-link">
                            <i class="fas fa-sign-in-alt"></i>
                            Fazer login
                        </a>
                    </p>
                </div>
            </div>
        </div>
    </div>

    <script>
        class PasswordResetSystem {
            constructor() {
                this.currentStep = <?php echo $step; ?>;
                this.resendTimer = 60;
                this.timerInterval = null;
                this.eyeOpen = true;
                this.init();
            }

            init() {
                this.createFloatingShapes();
                this.setupEventListeners();
                this.setupValidation();
                this.setupCodeInputs();
                
                if (this.currentStep === 2) {
                    this.startResendTimer();
                    this.focusCodeInput();
                }
            }

            createFloatingShapes() {
                const container = document.getElementById('floatingShapes');
                const shapeCount = 8;

                for (let i = 0; i < shapeCount; i++) {
                    const shape = document.createElement('div');
                    shape.className = 'shape';
                    
                    const size = Math.random() * 80 + 20;
                    const posX = Math.random() * 100;
                    const posY = Math.random() * 100;
                    const delay = Math.random() * 5;
                    const duration = Math.random() * 8 + 8;
                    const colors = [
                        'rgba(102, 126, 234, 0.1)',
                        'rgba(118, 75, 162, 0.1)',
                        'rgba(255, 255, 255, 0.1)'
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

            setupEventListeners() {
                // Mostrar/ocultar senha
                document.querySelectorAll('.toggle-password').forEach(button => {
                    button.addEventListener('click', (e) => {
                        this.togglePasswordVisibility(e.target.closest('.toggle-password'));
                    });
                });

                // Validação em tempo real
                document.querySelectorAll('#resetForm input').forEach(field => {
                    field.addEventListener('blur', (e) => {
                        this.validateField(e.target);
                    });
                    
                    field.addEventListener('input', (e) => {
                        this.validateField(e.target);
                        this.updateButtonState();
                    });
                });

                // Força da senha
                const newPassword = document.getElementById('new_password');
                if (newPassword) {
                    newPassword.addEventListener('input', (e) => {
                        this.updatePasswordStrength(e.target.value);
                    });
                }

                // Reenviar código
                const resendLink = document.getElementById('resendCode');
                if (resendLink) {
                    resendLink.addEventListener('click', (e) => {
                        e.preventDefault();
                        this.resendCode();
                    });
                }

                // Confirmação de senha
                const confirmPassword = document.getElementById('confirm_password');
                if (confirmPassword) {
                    confirmPassword.addEventListener('input', (e) => {
                        this.validatePasswordMatch();
                    });
                }
            }

            setupValidation() {
                this.validationRules = {
                    email: {
                        pattern: /^[^\s@]+@[^\s@]+\.[^\s@]+$/,
                        message: 'Por favor, insira um email válido'
                    },
                    password: {
                        pattern: /^.{6,}$/,
                        message: 'Senha deve ter pelo menos 6 caracteres'
                    },
                    code: {
                        pattern: /^\d{6}$/,
                        message: 'Código deve conter 6 dígitos'
                    }
                };
            }

            setupCodeInputs() {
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
                        
                        this.updateCodeValue();
                        this.validateCode();
                    });
                    
                    input.addEventListener('keydown', (e) => {
                        if (e.key === 'Backspace' && e.target.value === '' && index > 0) {
                            codeInputs[index - 1].focus();
                        }
                    });
                });
            }

            validateField(field) {
                let validationType = '';
                let value = field.value.trim();
                
                if (field.id === 'email') {
                    validationType = 'email';
                } else if (field.id === 'new_password') {
                    validationType = 'password';
                }
                
                if (!validationType) return true;
                
                const rules = this.validationRules[validationType];
                const isValid = rules.pattern.test(value);
                const message = isValid ? '' : rules.message;
                
                this.showValidationMessage(field, isValid, message);
                return isValid;
            }

            validateCode() {
                const code = document.getElementById('code').value;
                const isValid = /^\d{6}$/.test(code);
                const message = isValid ? '' : 'Código deve conter 6 dígitos';
                
                this.showValidationMessage(document.getElementById('code'), isValid, message);
                return isValid;
            }

            validatePasswordMatch() {
                const newPassword = document.getElementById('new_password');
                const confirmPassword = document.getElementById('confirm_password');
                
                if (!newPassword || !confirmPassword) return true;
                
                const isValid = newPassword.value === confirmPassword.value;
                const message = isValid ? '' : 'As senhas não coincidem';
                
                this.showValidationMessage(confirmPassword, isValid, message);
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
                
                if (field.type !== 'hidden') {
                    field.style.borderColor = isValid ? '#34a853' : '#ea4335';
                }
            }

            updateCodeValue() {
                const codeInputs = document.querySelectorAll('.code-input');
                let code = '';
                codeInputs.forEach(input => {
                    code += input.value;
                });
                document.getElementById('code').value = code;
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
                if (!strengthIndicator) return;
                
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
                
                if (!timerElement || !resendButton) return;
                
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

            async resendCode() {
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
                const button = document.getElementById('submitButton');
                if (!button) return;
                
                let isValid = false;
                
                switch (this.currentStep) {
                    case 1:
                        isValid = this.validateField(document.getElementById('email'));
                        break;
                    case 2:
                        isValid = this.validateCode();
                        break;
                    case 3:
                        isValid = this.validateField(document.getElementById('new_password')) &&
                                 this.validatePasswordMatch();
                        break;
                }
                
                button.disabled = !isValid;
            }

            focusCodeInput() {
                const firstInput = document.querySelector('.code-input[data-index="1"]');
                if (firstInput) {
                    setTimeout(() => firstInput.focus(), 100);
                }
            }

            showLoading(show, text = '') {
                const submitBtn = document.getElementById('submitButton');
                if (!submitBtn) return;
                
                const btnText = submitBtn.querySelector('.btn-text');
                const spinner = submitBtn.querySelector('.loading-spinner');
                const icon = submitBtn.querySelector('.fa-paper-plane, .fa-check, .fa-key');

                if (show) {
                    if (text) btnText.textContent = text;
                    spinner.style.display = 'block';
                    if (icon) icon.style.display = 'none';
                    submitBtn.disabled = true;
                } else {
                    // Restaurar texto original baseado no passo
                    let originalText = '';
                    switch (this.currentStep) {
                        case 1: originalText = 'Enviar Link de Recuperação'; break;
                        case 2: originalText = 'Verificar Código'; break;
                        case 3: originalText = 'Redefinir Senha'; break;
                    }
                    btnText.textContent = originalText;
                    spinner.style.display = 'none';
                    if (icon) icon.style.display = 'block';
                    this.updateButtonState();
                }
            }

            async simulateResendRequest() {
                return new Promise((resolve) => {
                    setTimeout(resolve, 1000);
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
                    min-width: 300px;
                    max-width: 400px;
                    animation-duration: 0.5s;
                `;
                
                const icon = type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle';
                
                notification.innerHTML = `
                    <i class="fas ${icon}"></i>
                    <span>${message}</span>
                `;
                
                document.body.appendChild(notification);
                
                setTimeout(() => {
                    notification.style.animation = 'animate__fadeOutRight 0.5s';
                    setTimeout(() => {
                        if (notification.parentNode) {
                            notification.remove();
                        }
                    }, 500);
                }, 4000);
            }
        }

        // Inicializar o sistema
        document.addEventListener('DOMContentLoaded', () => {
            new PasswordResetSystem();
        });
    </script>
</body>
</html>