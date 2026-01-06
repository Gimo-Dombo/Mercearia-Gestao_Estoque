<?php
require 'db.php';
require 'functions_auth.php';
session_start();

if (!isset($_SESSION['2fa_usuario_id'])) {
    header("Location: login.php");
    exit();
}

$erro = '';
if (isset($_POST['verificar'])) {
    $codigo = sanitizeInput($_POST['codigo']);
    
    if (verify2FACode($mysqli, $_SESSION['2fa_usuario_id'], $codigo)) {
        // Buscar informações do usuário
        $stmt = $mysqli->prepare("SELECT id, nome, email, nivel_acesso, cargo, foto_perfil FROM usuarios WHERE id = ?");
        $stmt->bind_param("i", $_SESSION['2fa_usuario_id']);
        $stmt->execute();
        $result = $stmt->get_result();
        $usuario = $result->fetch_assoc();
        
        // Limpar código 2FA usado
        $mysqli->query("DELETE FROM codigos_2fa WHERE usuario_id = {$_SESSION['2fa_usuario_id']} AND codigo = '$codigo'");
        
        // Limpar sessão 2FA
        unset($_SESSION['2fa_usuario_id']);
        unset($_SESSION['2fa_codigo']);
        
        // Completar login
        completeLogin($mysqli, $usuario, $_SESSION['2fa_lembrar']);
        unset($_SESSION['2fa_lembrar']);
    } else {
        $erro = "Código inválido ou expirado!";
        logActivity($mysqli, $_SESSION['2fa_usuario_id'], '2FA_FAILED', 'Código inválido');
    }
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verificação em Dois Fatores</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="css/auth1.css">
</head>
<body>
    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-form-container">
                <h1 class="auth-title">Verificação em Dois Fatores</h1>
                
                <?php if ($erro): ?>
                    <div class="alert alert-error animate__animated animate__shakeX">
                        <?php echo htmlspecialchars($erro); ?>
                    </div>
                <?php endif; ?>
                
                <p class="text-center">Insira o código de 6 dígitos enviado para o seu email/celular.</p>
                
                <?php if (isset($_SESSION['2fa_codigo'])): ?>
                    <div class="alert alert-info">
                        <strong>Para testes:</strong> <?php echo $_SESSION['2fa_codigo']; ?>
                    </div>
                <?php endif; ?>
                
                <form method="POST" class="auth-form">
                    <div class="form-group">
                        <label for="codigo">Código de Verificação</label>
                        <input type="text" id="codigo" name="codigo" required maxlength="6" pattern="\d{6}" title="Insira um código de 6 dígitos">
                    </div>
                    
                    <button type="submit" name="verificar" class="btn btn-primary">Verificar</button>
                    
                    <div class="auth-footer">
                        <a href="login.php">Voltar para o login</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</body>
</html>