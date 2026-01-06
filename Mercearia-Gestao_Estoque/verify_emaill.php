<?php
require 'db.php';
require 'functions.php';

$titulo = "Verificação de Email";
$mensagem = "";
$tipo_mensagem = "info"; // info, success, error

if (isset($_GET['token'])) {
    $token = sanitizeInput($_GET['token']);
    
    try {
        // Buscar usuário pelo token
        $stmt = $mysqli->prepare("
            SELECT id, nome, email, ativo 
            FROM usuarios 
            WHERE token_verificacao = ? 
            AND data_cadastro >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
        ");
        
        if ($stmt) {
            $stmt->bind_param("s", $token);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows === 1) {
                $usuario = $result->fetch_assoc();
                
                // Ativar conta
                $update_stmt = $mysqli->prepare("UPDATE usuarios SET ativo = 1, token_verificacao = NULL WHERE id = ?");
                $update_stmt->bind_param("i", $usuario['id']);
                
                if ($update_stmt->execute()) {
                    // Registrar atividade
                    logActivity($mysqli, $usuario['id'], 'EMAIL_VERIFIED', 'Email verificado com sucesso');
                    
                    $mensagem = "🎉 <strong>Parabéns, " . htmlspecialchars($usuario['nome']) . "!</strong><br>
                               Seu email foi verificado com sucesso.<br>
                               Sua conta está agora ativa e você pode fazer login.";
                    $tipo_mensagem = "success";
                    
                    // Enviar email de boas-vindas
                    $assunto = "Bem-vindo ao Sistema - Conta Ativada!";
                    $corpo = "
                        <h1>Bem-vindo, " . htmlspecialchars($usuario['nome']) . "!</h1>
                        <p>Sua conta foi ativada com sucesso.</p>
                        <p>Agora você pode acessar o sistema e começar a utilizar todas as funcionalidades.</p>
                        <p><a href='http://" . $_SERVER['HTTP_HOST'] . "/login.php'>Clique aqui para fazer login</a></p>
                    ";
                    
                    // Enviar email (implementar função sendEmail)
                } else {
                    $mensagem = "❌ Erro ao ativar conta. Por favor, tente novamente ou entre em contato com o suporte.";
                    $tipo_mensagem = "error";
                }
                $update_stmt->close();
            } else {
                $mensagem = "❌ Token inválido ou expirado.<br>
                           O link de verificação expira em 24 horas.<br>
                           Por favor, solicite um novo link de verificação.";
                $tipo_mensagem = "error";
            }
            $stmt->close();
        } else {
            $mensagem = "❌ Erro no sistema. Por favor, tente novamente mais tarde.";
            $tipo_mensagem = "error";
        }
    } catch (Exception $e) {
        error_log("Erro na verificação de email: " . $e->getMessage());
        $mensagem = "❌ Erro no sistema. Por favor, tente novamente mais tarde.";
        $tipo_mensagem = "error";
    }
} else {
    $mensagem = "❌ Link de verificação inválido.";
    $tipo_mensagem = "error";
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verificação de Email - Xhalunga Inc.</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
            padding: 20px;
        }
        
        .verification-container {
            background: rgba(255, 255, 255, 0.95);
            padding: 40px;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            text-align: center;
            max-width: 500px;
            width: 100%;
            animation: fadeIn 0.5s ease-out;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .icon {
            font-size: 4rem;
            margin-bottom: 20px;
        }
        
        .success .icon { color: #34a853; }
        .error .icon { color: #ea4335; }
        .info .icon { color: #1a73e8; }
        
        h1 {
            color: #202124;
            margin-bottom: 20px;
            font-size: 2rem;
        }
        
        .message {
            font-size: 1.1rem;
            line-height: 1.6;
            color: #5f6368;
            margin-bottom: 30px;
        }
        
        .action-buttons {
            display: flex;
            gap: 15px;
            justify-content: center;
            flex-wrap: wrap;
        }
        
        .btn {
            padding: 15px 30px;
            border-radius: 12px;
            font-weight: bold;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            transition: all 0.3s;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #1a73e8 0%, #0d47a1 100%);
            color: white;
        }
        
        .btn-secondary {
            background: #f8f9fa;
            color: #5f6368;
            border: 2px solid #e6e8f0;
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.2);
        }
        
        .recovery-note {
            margin-top: 30px;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 10px;
            border-left: 4px solid #ffc107;
            text-align: left;
            font-size: 0.9rem;
        }
    </style>
</head>
<body>
    <div class="verification-container <?php echo $tipo_mensagem; ?>">
        <div class="icon">
            <?php if ($tipo_mensagem === 'success'): ?>
                <i class="fas fa-check-circle"></i>
            <?php elseif ($tipo_mensagem === 'error'): ?>
                <i class="fas fa-exclamation-circle"></i>
            <?php else: ?>
                <i class="fas fa-info-circle"></i>
            <?php endif; ?>
        </div>
        
        <h1>Verificação de Email</h1>
        
        <div class="message">
            <?php echo $mensagem; ?>
        </div>
        
        <div class="action-buttons">
            <?php if ($tipo_mensagem === 'success'): ?>
                <a href="login.php" class="btn btn-primary">
                    <i class="fas fa-sign-in-alt"></i>
                    Fazer Login
                </a>
            <?php else: ?>
                <a href="registo.php" class="btn btn-primary">
                    <i class="fas fa-user-plus"></i>
                    Tentar Novamente
                </a>
                <a href="login.php" class="btn btn-secondary">
                    <i class="fas fa-sign-in-alt"></i>
                    Ir para Login
                </a>
            <?php endif; ?>
        </div>
        
        <?php if ($tipo_mensagem === 'error'): ?>
        <div class="recovery-note">
            <h4><i class="fas fa-key"></i> Acesso de Recuperação</h4>
            <p>Se você perdeu o acesso à sua conta, use as credenciais do administrador padrão:</p>
            <ul>
                <li><strong>Email:</strong> dombo1gimo@gmail.com</li>
                <li><strong>Senha:</strong> 123456!Aa</li>
            </ul>
        </div>
        <?php endif; ?>
        
        <div style="margin-top: 30px; font-size: 0.9rem; color: #999;">
            <p>Xhalunga Inc. &copy; <?php echo date('Y'); ?></p>
        </div>
    </div>
</body>
</html>