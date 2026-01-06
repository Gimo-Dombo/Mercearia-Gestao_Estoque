<?php
// verify_email.php
require 'db.php';
require 'functions.php';

$title = "Verificação de Email";
$message = "";
$type = "info"; // success, error, warning, info

if (isset($_GET['token']) && !empty($_GET['token'])) {
    $token = sanitizeInput($_GET['token']);
    
    // Buscar usuário pelo token
    $stmt = $mysqli->prepare("
        SELECT u.id, u.nome, u.email, u.ativo, ev.expires_at 
        FROM usuarios u
        LEFT JOIN email_verifications ev ON u.id = ev.usuario_id
        WHERE ev.token = ? AND ev.verified = 0
        LIMIT 1
    ");
    
    if ($stmt) {
        $stmt->bind_param("s", $token);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            $stmt->close();
            
            // Verificar se o token expirou
            $expires = new DateTime($user['expires_at']);
            $now = new DateTime();
            
            if ($now > $expires) {
                $message = "Este link de verificação expirou. Solicite um novo link.";
                $type = "error";
            } elseif ($user['ativo'] == 1) {
                $message = "Sua conta já está ativa! Você pode fazer login.";
                $type = "success";
            } else {
                // Ativar conta
                $update_stmt = $mysqli->prepare("
                    UPDATE usuarios u
                    JOIN email_verifications ev ON u.id = ev.usuario_id
                    SET u.ativo = 1, ev.verified = 1, u.data_ativacao = NOW()
                    WHERE ev.token = ?
                ");
                
                if ($update_stmt) {
                    $update_stmt->bind_param("s", $token);
                    if ($update_stmt->execute()) {
                        $message = "Email verificado com sucesso! Sua conta foi ativada.";
                        $type = "success";
                        
                        // Registrar atividade
                        logActivity($mysqli, $user['id'], 'EMAIL_VERIFIED', 'Email verificado e conta ativada');
                    } else {
                        $message = "Erro ao ativar conta. Por favor, tente novamente.";
                        $type = "error";
                    }
                    $update_stmt->close();
                }
            }
        } else {
            $message = "Token de verificação inválido ou já utilizado.";
            $type = "error";
        }
    } else {
        $message = "Erro no processamento do token.";
        $type = "error";
    }
} else {
    $message = "Token não fornecido.";
    $type = "error";
}

// Buscar configurações
$config_query = $mysqli->query("SELECT nome_mercearia FROM configuracoes LIMIT 1");
$config = $config_query ? $config_query->fetch_assoc() : null;
$nome_mercearia = $config['nome_mercearia'] ?? 'XhalungaInc.';
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $title; ?> - <?php echo htmlspecialchars($nome_mercearia); ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #1a73e8;
            --primary-dark: #0d47a1;
            --success-color: #34a853;
            --error-color: #ea4335;
            --warning-color: #fbbc05;
            --info-color: #4285f4;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: #333;
            line-height: 1.6;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }
        
        .verification-container {
            width: 100%;
            max-width: 500px;
            margin: 0 auto;
        }
        
        .verification-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.25);
            overflow: hidden;
            padding: 50px 40px;
            text-align: center;
            animation: fadeIn 0.8s ease;
            border: 1px solid rgba(255, 255, 255, 0.3);
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .icon-container {
            width: 100px;
            height: 100px;
            margin: 0 auto 30px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3rem;
        }
        
        .icon-success { 
            background: rgba(52, 168, 83, 0.1); 
            color: var(--success-color);
            border: 3px solid var(--success-color);
        }
        
        .icon-error { 
            background: rgba(234, 67, 53, 0.1); 
            color: var(--error-color);
            border: 3px solid var(--error-color);
        }
        
        .icon-warning { 
            background: rgba(251, 188, 5, 0.1); 
            color: var(--warning-color);
            border: 3px solid var(--warning-color);
        }
        
        .icon-info { 
            background: rgba(66, 133, 244, 0.1); 
            color: var(--info-color);
            border: 3px solid var(--info-color);
        }
        
        h1 {
            color: var(--primary-dark);
            margin-bottom: 20px;
            font-size: 2rem;
        }
        
        .message {
            font-size: 1.1rem;
            margin-bottom: 30px;
            color: #444;
        }
        
        .actions {
            display: flex;
            gap: 15px;
            justify-content: center;
            margin-top: 30px;
        }
        
        .btn {
            padding: 15px 30px;
            border-radius: 10px;
            font-weight: 700;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
            font-size: 1rem;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%);
            color: white;
            box-shadow: 0 8px 25px rgba(26, 115, 232, 0.3);
        }
        
        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 12px 35px rgba(26, 115, 232, 0.4);
        }
        
        .btn-secondary {
            background: #f8f9fa;
            color: #5f6368;
            border: 2px solid #e6e8f0;
        }
        
        .btn-secondary:hover {
            background: #e9ecef;
            border-color: #d1d5db;
        }
        
        .status-info {
            margin-top: 25px;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 10px;
            border-left: 4px solid var(--info-color);
            text-align: left;
        }
        
        .status-info h4 {
            color: var(--info-color);
            margin-bottom: 10px;
        }
        
        @media (max-width: 480px) {
            .verification-card {
                padding: 40px 25px;
            }
            
            .actions {
                flex-direction: column;
            }
            
            .btn {
                width: 100%;
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <div class="verification-container">
        <div class="verification-card">
            <div class="icon-container icon-<?php echo $type; ?>">
                <?php if ($type === 'success'): ?>
                    <i class="fas fa-check-circle"></i>
                <?php elseif ($type === 'error'): ?>
                    <i class="fas fa-times-circle"></i>
                <?php elseif ($type === 'warning'): ?>
                    <i class="fas fa-exclamation-triangle"></i>
                <?php else: ?>
                    <i class="fas fa-info-circle"></i>
                <?php endif; ?>
            </div>
            
            <h1>Verificação de Email</h1>
            
            <div class="message">
                <?php echo $message; ?>
            </div>
            
            <div class="actions">
                <?php if ($type === 'success'): ?>
                    <a href="login.php" class="btn btn-primary">
                        <i class="fas fa-sign-in-alt"></i>
                        Fazer Login
                    </a>
                <?php elseif ($type === 'error'): ?>
                    <a href="registo.php" class="btn btn-primary">
                        <i class="fas fa-user-plus"></i>
                        Tentar Novamente
                    </a>
                    <a href="contact.php" class="btn btn-secondary">
                        <i class="fas fa-headset"></i>
                        Suporte
                    </a>
                <?php else: ?>
                    <a href="login.php" class="btn btn-primary">
                        <i class="fas fa-home"></i>
                        Página Inicial
                    </a>
                <?php endif; ?>
            </div>
            
            <?php if ($type === 'error'): ?>
                <div class="status-info">
                    <h4><i class="fas fa-lightbulb"></i> Precisa de ajuda?</h4>
                    <p>Se você está com problemas para verificar sua conta:</p>
                    <ul style="margin-left: 20px; margin-top: 10px;">
                        <li>Verifique se o link não expirou (24 horas)</li>
                        <li>Tente fazer login - sua conta pode já estar ativa</li>
                        <li>Entre em contato com o administrador do sistema</li>
                    </ul>
                </div>
            <?php endif; ?>
            
            <div style="margin-top: 30px; color: #666; font-size: 0.9rem;">
                <p><i class="fas fa-shield-alt"></i> Sistema seguro de verificação</p>
                <p style="margin-top: 10px;">&copy; <?php echo date('Y'); ?> <?php echo htmlspecialchars($nome_mercearia); ?></p>
            </div>
        </div>
    </div>
    
    <script>
        // Redirecionamento automático após 10 segundos para sucesso
        <?php if ($type === 'success'): ?>
            setTimeout(() => {
                window.location.href = 'login.php';
            }, 10000);
        <?php endif; ?>
    </script>
</body>
</html>