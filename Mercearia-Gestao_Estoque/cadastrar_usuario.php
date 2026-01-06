<?php
session_start();
require 'db.php';
require 'auth.php';

if ($_SESSION['nivel_acesso'] !== 'admin') {
    header("Location: acesso_negado.php");
    exit();
}

// Processar formulário
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = $mysqli->real_escape_string($_POST['nome']);
    $email = $mysqli->real_escape_string($_POST['email']);
    $nivel_acesso = $mysqli->real_escape_string($_POST['nivel_acesso']);
    $senha = password_hash($_POST['senha'], PASSWORD_DEFAULT);
    $apelido = $mysqli->real_escape_string($_POST['apelido']);
    $data_nascimento = $mysqli->real_escape_string($_POST['data_nascimento']);
    $sexo = $mysqli->real_escape_string($_POST['sexo']);
    $cargo = $mysqli->real_escape_string($_POST['cargo']);
    $username = $mysqli->real_escape_string($_POST['username']);
    $ativo = isset($_POST['ativo']) ? 1 : 0;
    $usa_2fa = isset($_POST['usa_2fa']) ? 1 : 0;
    
    // Verificar se email já existe
    $stmt = $mysqli->prepare("SELECT id FROM usuarios WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->store_result();
    
    if ($stmt->num_rows > 0) {
        $_SESSION['mensagem_erro'] = "Este email já está cadastrado!";
    } else {
        $stmt = $mysqli->prepare("INSERT INTO usuarios (nome, email, senha, nivel_acesso, data_cadastro, apelido, data_nascimento, sexo, cargo, username, ativo, usa_2fa) VALUES (?, ?, ?, ?, NOW(), ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssssssssii", $nome, $email, $senha, $nivel_acesso, $apelido, $data_nascimento, $sexo, $cargo, $username, $ativo, $usa_2fa);
        
        if ($stmt->execute()) {
            $_SESSION['mensagem_sucesso'] = "Usuário cadastrado com sucesso!";
            header("Location: gerenciar_usuarios.php");
            exit();
        } else {
            $_SESSION['mensagem_erro'] = "Erro ao cadastrar usuário: " . $mysqli->error;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cadastrar Usuário - Sistema Mercearia</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/usuario.css">
    <link rel="stylesheet" href="css/index.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <?php include 'includes/header_admin1.php'; ?>

    <div class="container">
        <h1><i class="fas fa-user-plus"></i> Cadastrar Novo Usuário</h1>
        
        <?php if (isset($_SESSION['mensagem_erro'])): ?>
            <div class="alert alert-danger">
                <?= htmlspecialchars($_SESSION['mensagem_erro']); unset($_SESSION['mensagem_erro']); ?>
            </div>
        <?php endif; ?>
        
        <form method="POST" class="form-usuario">
            <div class="form-group">
                <label for="nome">Nome Completo*</label>
                <input type="text" name="nome" id="nome" required>
            </div>
            
            <div class="form-group">
                <label for="apelido">Apelido</label>
                <input type="text" name="apelido" id="apelido">
            </div>
            
            <div class="form-group">
                <label for="email">Email*</label>
                <input type="email" name="email" id="email" required>
            </div>
            
            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" name="username" id="username">
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="senha">Senha*</label>
                    <input type="password" name="senha" id="senha" required minlength="6">
                </div>
                
                <div class="form-group">
                    <label for="confirmar_senha">Confirmar Senha*</label>
                    <input type="password" name="confirmar_senha" id="confirmar_senha" required minlength="6">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="data_nascimento">Data de Nascimento</label>
                    <input type="date" name="data_nascimento" id="data_nascimento">
                </div>
                
                <div class="form-group">
                    <label for="sexo">Sexo</label>
                    <select name="sexo" id="sexo">
                        <option value="">Selecione</option>
                        <option value="masculino">Masculino</option>
                        <option value="feminino">Feminino</option>
                        <option value="outro">Outro</option>
                    </select>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="nivel_acesso">Nível de Acesso*</label>
                    <select name="nivel_acesso" id="nivel_acesso" required>
                        <option value="admin">Administrador</option>
                        <option value="gerente">Gerente</option>
                        <option value="funcionario">Funcionário</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="cargo">Cargo</label>
                    <select name="cargo" id="cargo">
                        <option value="">Selecione</option>
                        <option value="admin">Administrador</option>
                        <option value="gerente">Gerente</option>
                        <option value="funcionario">Funcionário</option>
                        <option value="supervisor">Supervisor</option>
                        <option value="auxiliar">Auxiliar</option>
                    </select>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group checkbox-group">
                    <input type="checkbox" name="ativo" id="ativo" checked>
                    <label for="ativo">Usuário Ativo</label>
                </div>
                
                <div class="form-group checkbox-group">
                    <input type="checkbox" name="usa_2fa" id="usa_2fa">
                    <label for="usa_2fa">Usar Autenticação em Dois Fatores</label>
                </div>
            </div>
            
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-save"></i> Cadastrar Usuário
            </button>
            <a href="gerenciar_usuarios.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Voltar
            </a>
        </form>
    </div>
    
    <?php include 'includes/footer.php'; ?>
    
    <script>
        // Validação de senha
        document.querySelector('.form-usuario').addEventListener('submit', function(e) {
            const senha = document.getElementById('senha').value;
            const confirmarSenha = document.getElementById('confirmar_senha').value;
            
            if (senha !== confirmarSenha) {
                alert('As senhas não coincidem!');
                e.preventDefault();
            }
        });
    </script>
</body>
</html>