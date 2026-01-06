<?php
require 'db.php';
session_start();

// Configurações de segurança
header("X-Frame-Options: DENY");
header("X-Content-Type-Options: nosniff");
header("X-XSS-Protection: 1; mode=block");

// Redireciona usuários já logados
if (isset($_SESSION['usuario_id'])) {
    header("Location: index1.php");
    exit();
}

$erro = '';

// Processamento do formulário de login
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['login'])) {
    // Sanitização dos inputs
    $login = filter_input(INPUT_POST, 'login', FILTER_SANITIZE_STRING);
    $senha = $_POST['senha'];
    
    // Validação básica
    if (empty($login) || empty($senha)) {
        $erro = "Por favor, preencha todos os campos";
    } else {
        // Consulta segura usando prepared statements
        $sql = "SELECT id, nome, email, username, senha, nivel_acesso, foto_perfil, cargo, 
                       ativo, apelido, data_nascimento, sexo, pais_id, provincia_id, 
                       distrito_id, bairro_id
                FROM usuarios 
                WHERE (email = ? OR username = ?)";
        
        $db = Database::getInstance();
        $usuario = $db->fetchOne($sql, [$login, $login], "ss");
        
        // Verificação de credenciais
        if ($usuario) {
            if (!$usuario['ativo']) {
                $erro = "Sua conta está desativada. Entre em contato com o administrador.";
            } elseif (password_verify($senha, $usuario['senha'])) {
                // Configuração da sessão com todos os dados relevantes
                $_SESSION = [
                    'usuario_id' => $usuario['id'],
                    'usuario_nome' => $usuario['nome'],
                    'usuario_email' => $usuario['email'],
                    'usuario_username' => $usuario['username'],
                    'usuario_foto' => $usuario['foto_perfil'],
                    'nivel_acesso' => $usuario['nivel_acesso'],
                    'cargo' => $usuario['cargo'],
                    'apelido' => $usuario['apelido'],
                    'data_nascimento' => $usuario['data_nascimento'],
                    'sexo' => $usuario['sexo'],
                    'pais_id' => $usuario['pais_id'],
                    'provincia_id' => $usuario['provincia_id'],
                    'distrito_id' => $usuario['distrito_id'],
                    'bairro_id' => $usuario['bairro_id'],
                    'ultimo_login' => date('Y-m-d H:i:s')
                ];
                
                // Atualizar último login
                $db->execute("UPDATE usuarios SET ultimo_login = NOW() WHERE id = ?", [$usuario['id']], "i");
                
                registrarLog($usuario['id'], 'Login', 'Usuário fez login no sistema');
                
                // Redirecionar com base no nível de acesso
                switch ($usuario['nivel_acesso']) {
                    case 'admin':
                        header("Location: dashboard_admin.php");
                        break;
                    case 'gerente':
                        header("Location: dashboard_gerente.php");
                        break;
                    default:
                        header("Location: index1.php");
                }
                exit();
            } else {
                $erro = "Credenciais inválidas";
            }
        } else {
            $erro = "Credenciais inválidas";
        }
        
        // Atraso para dificultar ataques de força bruta
        sleep(1);
    }
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Sistema de gerenciamento de estoque">
    <meta name="author" content="Sua Empresa">
    <title>Login - Sistema de Estoque</title>
    
    <!-- Favicon -->
    <link rel="icon" href="favicon.ico" type="image/x-icon">
    
    <!-- CSS -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="css/normalize.css">
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/login.css">
    
    <!-- Preload para melhor performance -->
    <link rel="preload" href="assets/images/logo.png" as="image">
</head>
<body class="login-page">
    <div class="login-container">
        <div class="login-box">
            <div class="login-header">
                <img src="assets/images/logo.png" alt="Logo da Empresa" class="logo" width="150" height="auto">
                <h1>Acessar Sistema</h1>
            </div>
            
            <?php if ($erro): ?>
                <div class="alert alert-danger" role="alert">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo htmlspecialchars($erro, ENT_QUOTES, 'UTF-8'); ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="login1.php" autocomplete="on" novalidate>
                <div class="form-group">
                    <label for="login">Email ou Nome de Usuário</label>
                    <div class="input-with-icon">
                        <i class="fas fa-user"></i>
                        <input type="text" id="login" name="login" required autofocus
                               placeholder="Digite seu email ou username">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="senha">Senha</label>
                    <div class="input-with-icon password-container">
                        <i class="fas fa-lock"></i>
                        <input type="password" id="senha" name="senha" required 
                               minlength="6" placeholder="Digite sua senha">
                        <button type="button" class="toggle-password" aria-label="Mostrar senha" 
                                onclick="togglePasswordVisibility('senha', this)">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                    <small class="form-text">
                        <a href="recuperar_senha.php">Esqueceu a senha?</a>
                    </small>
                </div>
                
                <div class="form-group remember-me">
                    <input type="checkbox" id="remember" name="remember">
                    <label for="remember">Lembrar-me</label>
                </div>
                
                <div class="form-group">
                    <button type="submit" name="login" class="btn btn-primary btn-block btn-login">
                        <i class="fas fa-sign-in-alt"></i> Entrar
                    </button>
                </div>
                
                <div class="login-footer">
                    <p>Não tem uma conta? <a href="registro.php">Crie uma agora</a></p>
                    <p class="text-muted small">© <?php echo date('Y'); ?> Sistema de Estoque. Todos os direitos reservados.</p>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        // Função para alternar visibilidade da senha
        function togglePasswordVisibility(inputId, button) {
            const input = document.getElementById(inputId);
            const icon = button.querySelector('i');
            
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.replace('fa-eye', 'fa-eye-slash');
                input.setAttribute('aria-describedby', 'password-visible');
            } else {
                input.type = 'password';
                icon.classList.replace('fa-eye-slash', 'fa-eye');
                input.removeAttribute('aria-describedby');
            }
        }
        
        // Foco no campo de login ao carregar a página
        document.addEventListener('DOMContentLoaded', function() {
            // Verificar se há erros para manter o foco
            if (document.querySelector('.alert-danger')) {
                document.getElementById('login').focus();
            }
            
            // Verificar credenciais salvas (se lembrar-me estiver ativado)
            if (localStorage.getItem('rememberLogin')) {
                document.getElementById('login').value = localStorage.getItem('rememberLogin');
                document.getElementById('remember').checked = true;
            }
        });
        
        // Salvar credencial se lembrar-me estiver marcado
        document.querySelector('form').addEventListener('submit', function() {
            if (document.getElementById('remember').checked) {
                localStorage.setItem('rememberLogin', document.getElementById('login').value);
            } else {
                localStorage.removeItem('rememberLogin');
            }
        });
    </script>
</body>
</html>