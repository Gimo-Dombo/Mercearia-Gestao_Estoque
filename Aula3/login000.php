<?php
require_once 'db.php';
require_once 'includes/header.php';

$erro = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = limparDados($_POST['email'], $mysqli);
    $senha = $_POST['senha'];
    $lembrar = isset($_POST['lembrar']);

    if (empty($email) || empty($senha)) {
        $erro = 'E-mail e senha são obrigatórios';
    } else {
        $query = "SELECT * FROM usuarios WHERE email = ?";
        $stmt = $mysqli->prepare($query);
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 1) {
            $usuario = $result->fetch_assoc();
            
            if (password_verify($senha, $usuario['senha'])) {
                if ($usuario['ativo'] == 1) {
                    if ($usuario['email_verificado'] == 1) {
                        // Login bem-sucedido
                        $_SESSION['usuario_id'] = $usuario['id'];
                        $_SESSION['usuario_nome'] = $usuario['nome'];
                        $_SESSION['usuario_email'] = $usuario['email'];
                        $_SESSION['nivel_acesso'] = $usuario['nivel_acesso'];
                        
                        // Atualizar último login
                        $query = "UPDATE usuarios SET ultimo_login = NOW() WHERE id = ?";
                        $stmt = $mysqli->prepare($query);
                        $stmt->bind_param("i", $usuario['id']);
                        $stmt->execute();
                        
                        // Lembrar usuário (cookie)
                        if ($lembrar) {
                            $token = bin2hex(random_bytes(32));
                            $expira = date('Y-m-d H:i:s', time() + 60 * 60 * 24 * 30); // 30 dias
                            
                            $query = "UPDATE usuarios SET lembrar_token = ?, lembrar_token_expira = ? WHERE id = ?";
                            $stmt = $mysqli->prepare($query);
                            $stmt->bind_param("ssi", $token, $expira, $usuario['id']);
                            $stmt->execute();
                            
                            setcookie('lembrar_token', $token, time() + 60 * 60 * 24 * 30, '/');
                        }
                        
                        // Redirecionar
                        if (in_array($usuario['nivel_acesso'], ['admin', 'gerente'])) {
                            header('Location: dashboard.php');
                        } else {
                            header('Location: index.php');
                        }
                        exit;
                    } else {
                        $erro = 'Verifique seu e-mail para ativar sua conta';
                    }
                } else {
                    $erro = 'Sua conta está desativada';
                }
            } else {
                $erro = 'E-mail ou senha incorretos';
            }
        } else {
            $erro = 'E-mail ou senha incorretos';
        }
    }
}
?>

<div class="container auth-container">
    <div class="auth-card">
        <h2>Login</h2>
        
        <?php if (isset($_SESSION['mensagem'])): ?>
            <div class="alert alert-success">
                <p><?= htmlspecialchars($_SESSION['mensagem']); unset($_SESSION['mensagem']); ?></p>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($erro)): ?>
            <div class="alert alert-danger">
                <p><?= htmlspecialchars($erro); ?></p>
            </div>
        <?php endif; ?>
        
        <form method="POST" action="">
            <input type="hidden" name="csrf_token" value="<?= gerarTokenCSRF() ?>">
            
            <div class="form-group">
                <label for="email">E-mail</label>
                <input type="email" id="email" name="email" required value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>">
            </div>
            
            <div class="form-group">
                <label for="senha">Senha</label>
                <input type="password" id="senha" name="senha" required>
            </div>
            
            <div class="form-options">
                <label>
                    <input type="checkbox" name="lembrar"> Lembrar de mim
                </label>
                <a href="recuperar-senha.php">Esqueceu a senha?</a>
            </div>
            
            <button type="submit" class="btn btn-primary">Entrar</button>
        </form>
        
        <div class="auth-footer">
            <p>Não tem uma conta? <a href="cadastro.php">Cadastre-se</a></p>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>