<?php
session_start();
require_once 'db.php';

$message = '';
$error = '';

// Processar solicitação de recuperação de senha
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    
    // Verificar se o email existe
    $query = "SELECT id, nome, email FROM usuarios WHERE email = ? AND ativo = 1 LIMIT 1";
    $stmt = $mysqli->prepare($query);
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        
        // Gerar token de redefinição (simplificado para exemplo)
        $token = bin2hex(random_bytes(32));
        $expiry = date('Y-m-d H:i:s', strtotime('+1 hour'));
        
        // Salvar token no banco de dados
        $updateQuery = "UPDATE usuarios SET lembrar_token = ?, lembrar_token_expira = ? WHERE id = ?";
        $updateStmt = $mysqli->prepare($updateQuery);
        $updateStmt->bind_param("ssi", $token, $expiry, $user['id']);
        $updateStmt->execute();
        
        // Link de redefinição (em produção, enviaria por email)
        $resetLink = "http://" . $_SERVER['HTTP_HOST'] . "/reset-password.php?token=" . $token;
        
        $message = "Um link de redefinição foi enviado para seu email. <br><small>(Simulação: <a href='$resetLink'>$resetLink</a>)</small>";
        
        // Registrar log
        $acao = "Solicitou recuperação de senha";
        $ip = $_SERVER['REMOTE_ADDR'];
        $insertLog = "INSERT INTO logs (usuario_id, acao, data_log, ip, tipo) VALUES (?, ?, NOW(), ?, 'seguranca')";
        $stmtLog = $mysqli->prepare($insertLog);
        $stmtLog->bind_param("iss", $user['id'], $acao, $ip);
        $stmtLog->execute();
    } else {
        $error = "Nenhuma conta encontrada com este email";
    }
}

$mysqli->close();
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recuperar Senha - Mercearia Dombo</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #4361ee;
            --primary-dark: #3a0ca3;
            --secondary-color: #f72585;
            --light-color: #f8f9fa;
            --white: #ffffff;
            --dark-color: #212529;
            --border-radius: 12px;
            --box-shadow: 0 10px 20px rgba(0,0,0,0.1);
            --transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }

        body {
            background-color: var(--light-color);
            color: var(--dark-color);
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
        }

        .recovery-container {
            background-color: var(--white);
            padding: 40px;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            width: 100%;
            max-width: 450px;
            text-align: center;
        }

        .logo {
            margin-bottom: 30px;
        }

        .logo img {
            height: 80px;
            width: auto;
            border-radius: 50%;
            border: 3px solid var(--primary-color);
        }

        h1 {
            color: var(--primary-dark);
            margin-bottom: 20px;
        }

        .form-group {
            margin-bottom: 20px;
            text-align: left;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
        }

        input {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #ddd;
            border-radius: var(--border-radius);
            font-size: 1rem;
            transition: var(--transition);
        }

        input:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(67, 97, 238, 0.2);
        }

        .input-with-icon {
            position: relative;
        }

        .input-with-icon i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--primary-color);
        }

        .input-with-icon input {
            padding-left: 45px;
        }

        button {
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            color: white;
            border: none;
            padding: 12px;
            border-radius: var(--border-radius);
            font-size: 1rem;
            font-weight: 500;
            cursor: pointer;
            width: 100%;
            transition: var(--transition);
            margin-top: 10px;
        }

        button:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .message {
            color: var(--primary-dark);
            margin-bottom: 20px;
            font-size: 0.9rem;
            padding: 10px;
            background-color: rgba(67, 97, 238, 0.1);
            border-radius: var(--border-radius);
        }

        .error {
            color: #dc3545;
            margin-bottom: 20px;
            font-size: 0.9rem;
            padding: 10px;
            background-color: rgba(220, 53, 69, 0.1);
            border-radius: var(--border-radius);
        }

        .links {
            margin-top: 20px;
            font-size: 0.9rem;
        }

        .links a {
            color: var(--primary-color);
            text-decoration: none;
            transition: var(--transition);
        }

        .links a:hover {
            color: var(--primary-dark);
            text-decoration: underline;
        }

        @media (max-width: 576px) {
            .recovery-container {
                padding: 30px 20px;
                margin: 20px;
            }
        }
    </style>
</head>
<body>
    <div class="recovery-container">
        <div class="logo">
            <img src="assets/store-logo.png" alt="Logo Mercearia Dombo">
        </div>
        <h1>Recuperar Senha</h1>
        
        <?php if (!empty($message)): ?>
            <div class="message">
                <i class="fas fa-check-circle"></i> <?= $message ?>
            </div>
        <?php elseif (!empty($error)): ?>
            <div class="error">
                <i class="fas fa-exclamation-circle"></i> <?= $error ?>
            </div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="form-group">
                <label for="email">Email cadastrado</label>
                <div class="input-with-icon">
                    <i class="fas fa-envelope"></i>
                    <input type="email" id="email" name="email" required placeholder="Digite seu email">
                </div>
            </div>
            
            <button type="submit">
                <i class="fas fa-paper-plane"></i> Enviar Link de Recuperação
            </button>
        </form>
        
        <div class="links">
            <a href="entrar.php"><i class="fas fa-arrow-left"></i> Voltar para Login</a>
        </div>
    </div>
</body>
</html>