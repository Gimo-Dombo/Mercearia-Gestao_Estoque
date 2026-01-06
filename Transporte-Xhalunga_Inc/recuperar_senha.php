<?php
include 'database.php';
session_start();

// Verificar se o usuário já está logado
if (isset($_SESSION['usuario_id'])) {
    header('Location: redirecionar_usuario.php');
    exit();
}

$mensagem = '';
$erro = '';

// Processar solicitação de recuperação de senha
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
    
    if (empty($email)) {
        $erro = "Por favor, informe seu e-mail.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erro = "Por favor, informe um e-mail válido.";
    } else {
        // Verificar se o e-mail existe no sistema
        $sql = "SELECT id, nome FROM usuarios WHERE email = ? AND ativo = 1";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        if ($result && mysqli_num_rows($result) > 0) {
            $usuario = mysqli_fetch_assoc($result);
            
            // Gerar token de recuperação (em uma implementação real)
            $token = bin2hex(random_bytes(32));
            $expiracao = time() + (60 * 60); // 1 hora
            
            // Em uma implementação real, salvaria o token no banco de dados
            // $sql_token = "UPDATE usuarios SET token_recuperacao = ?, expiracao_token = ? WHERE id = ?";
            // ... execução da query
            
            // Em uma implementação real, enviaria e-mail com link de recuperação
            // $link_recuperacao = "https://seusite.com/redefinir_senha.php?token=" . $token;
            // mail($email, "Recuperação de Senha", "Clique no link para redefinir sua senha: " . $link_recuperacao);
            
            $mensagem = "Se o e-mail existir em nosso sistema, enviaremos instruções para redefinir sua senha.";
        } else {
            // Não revelar se o e-mail existe ou não por questões de segurança
            $mensagem = "Se o e-mail existir em nosso sistema, enviaremos instruções para redefinir sua senha.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recuperar Senha - Sistema de Transportes</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #1a4b8c;
            --secondary-color: #2d68b2;
            --accent-color: #3a7bd5;
            --light-color: #e6f0ff;
            --dark-color: #0f2e56;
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

        .recovery-container {
            background: white;
            border-radius: 15px;
            box-shadow: var(--shadow);
            overflow: hidden;
            width: 100%;
            max-width: 450px;
            transition: var(--transition);
        }

        .recovery-header {
            background: var(--gradient-secondary);
            color: white;
            padding: 25px;
            text-align: center;
        }

        .recovery-header h1 {
            margin: 0;
            font-weight: 700;
            font-size: 1.8rem;
        }

        .recovery-header p {
            margin: 10px 0 0;
            opacity: 0.9;
        }

        .recovery-body {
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

        .btn-recovery {
            background: var(--gradient-primary);
            border: none;
            border-radius: 8px;
            padding: 12px;
            font-weight: 600;
            transition: var(--transition);
            width: 100%;
            color: white;
        }

        .btn-recovery:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 10px rgba(26, 75, 140, 0.3);
        }

        .recovery-links {
            text-align: center;
            margin-top: 1.5rem;
        }

        .recovery-links a {
            color: var(--primary-color);
            text-decoration: none;
            transition: var(--transition);
        }

        .recovery-links a:hover {
            color: var(--dark-color);
            text-decoration: underline;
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
            .recovery-container {
                margin: 0 10px;
            }
        }
    </style>
</head>
<body>
    <div class="recovery-container">
        <div class="recovery-header">
            <h1><i class="fas fa-key"></i> Recuperar Senha</h1>
            <p>Informe seu e-mail para redefinir sua senha</p>
        </div>

        <div class="recovery-body">
            <?php if (!empty($erro)): ?>
                <div class="alert alert-danger d-flex align-items-center" role="alert">
                    <i class="fas fa-exclamation-circle me-2"></i>
                    <div><?= htmlspecialchars($erro) ?></div>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($mensagem)): ?>
                <div class="alert alert-success d-flex align-items-center" role="alert">
                    <i class="fas fa-check-circle me-2"></i>
                    <div><?= htmlspecialchars($mensagem) ?></div>
                </div>
            <?php endif; ?>

            <form action="" method="POST" id="recoveryForm">
                <div class="form-floating">
                    <input type="email" class="form-control" id="email" name="email" 
                           placeholder="Seu e-mail cadastrado" required 
                           value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>">
                    <label for="email"><i class="fas fa-envelope me-2"></i>Seu e-mail cadastrado</label>
                </div>

                <button type="submit" class="btn btn-recovery mb-3">
                    <i class="fas fa-paper-plane me-2"></i> Enviar Instruções
                </button>
            </form>

            <div class="recovery-links">
                <a href="index.php">
                    <i class="fas fa-arrow-left me-1"></i> Voltar para o login
                </a>
            </div>

            <div class="security-info">
                <div><i class="fas fa-shield-alt"></i> Sua segurança é nossa prioridade</div>
                <div><i class="fas fa-lock"></i> As instruções serão enviadas apenas para e-mails cadastrados</div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Focar no campo de e-mail ao carregar a página
        document.addEventListener('DOMContentLoaded', function() {
            document.getElementById('email').focus();
        });

        // Prevenir múltiplos cliques no botão de submit
        document.getElementById('recoveryForm').addEventListener('submit', function() {
            const submitBtn = this.querySelector('button[type="submit"]');
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i> Enviando...';
        });
    </script>
</body>
</html>