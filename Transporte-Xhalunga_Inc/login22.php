<?php
include 'database.php';
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Captura e valida o email e senha
    $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
    $senha = filter_input(INPUT_POST, 'senha', FILTER_SANITIZE_STRING);
    $nome_utilizador = filter_input(INPUT_POST, 'nome_utilizador', FILTER_SANITIZE_STRING);

    // Verifica se o email ou nome do utilizador foi fornecido
    if (($email && filter_var($email, FILTER_VALIDATE_EMAIL)) || $nome_utilizador) {
        // Verifica se o email foi fornecido ou o nome_utilizador
        if ($email) {
            $email = mysqli_real_escape_string($conn, $email);
            $sql = "SELECT id, nome, senha, nome_utilizador, tipo_usuario FROM usuarios WHERE email = '$email'";
        } else {
            $nome_utilizador = mysqli_real_escape_string($conn, $nome_utilizador);
            $sql = "SELECT id, nome, senha, nome_utilizador, tipo_usuario FROM usuarios WHERE nome_utilizador = '$nome_utilizador'";
        }

        // Executa a consulta no banco de dados
        $result = mysqli_query($conn, $sql);

        if ($result && mysqli_num_rows($result) > 0) {
            $user = mysqli_fetch_assoc($result);

            // Verifica a senha
            if (password_verify($senha, $user['senha'])) {
                $_SESSION['usuario_id'] = $user['id'];
                $_SESSION['nome'] = $user['nome'];
                $_SESSION['tipo_usuario'] = $user['tipo_usuario'];

                // Redireciona para o dashboard do tipo de usuário
                switch ($user['tipo_usuario']) {
                    case 'admin':
                        header('Location: dashboard_admin.php');
                        break;
                    case 'passageiro':
                        header('Location: dashboard_passageiro4.php');
                        break;
                    case 'motorista':
                        header('Location: dashboard_motorista22.php');
                        break;
                    case 'proprietario':
                        header('Location: dashboard_proprietario.php');
                        break;
                    default:
                        header('Location: dashboard_cobrador.php');
                        break;
                }
                exit();
            } else {
                $error = "Senha incorreta.";
            }
        } else {
            $error = "Usuário não encontrado.";
        }
    } else {
        $error = "Por favor, forneça um e-mail válido ou nome do utilizador.";
    }
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="estilo002.css">
</head>
<body>
    <div class="container mt-5">
        <h1 class="mb-4 text-center">Login</h1>

        <?php if (isset($error)): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form action="" method="POST">
            <div class="mb-3">
                <label for="email" class="form-label">E-mail ou Nome do Utilizador</label>
                <input type="text" name="email" id="email" class="form-control" placeholder="E-mail ou Nome do Utilizador" required>
            </div>
            <div class="mb-3">
                <label for="senha" class="form-label">Senha</label>
                <input type="password" name="senha" id="senha" class="form-control" required>
            </div>
            <button type="submit" class="btn btn-primary w-100">Entrar</button>
        </form>

        <div class="text-center mt-3">
            <a href="cadastro_usuarios3.html">Não tem uma conta? Cadastre-se</a>
        </div>
        <div class="text-center mt-3">
            <a href="recuperar_senha.php">Esqueceu sua senha?</a>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
