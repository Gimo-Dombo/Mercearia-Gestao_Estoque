<?php
session_start();
require 'db.php'; // Arquivo com a conexão MySQLi

// Processar login
if (isset($_POST['login'])) {
    $emailOuNome = $mysqli->real_escape_string($_POST['emailOuNome']);
    $senha = $_POST['senha'];
    
    $query = "SELECT * FROM usuarios WHERE (email = '$emailOuNome' OR nome = '$emailOuNome' OR username = '$emailOuNome') AND ativo = 1";
    $result = $mysqli->query($query);
    
    if ($result->num_rows == 1) {
        $usuario = $result->fetch_assoc();
        if (password_verify($senha, $usuario['senha'])) {
            $_SESSION['usuario_id'] = $usuario['id'];
            $_SESSION['nome'] = $usuario['nome'];
            $_SESSION['nivel_acesso'] = $usuario['nivel_acesso'];
            $_SESSION['cargo'] = $usuario['cargo'];
            
            header("Location: index1.php");
            exit();
        } else {
            $erroLogin = "Senha incorreta!";
        }
    } else {
        $erroLogin = "Usuário não encontrado ou inativo!";
    }
}

// Processar cadastro
if (isset($_POST['cadastrar'])) {
    $nome = $mysqli->real_escape_string($_POST['nome']);
    $email = $mysqli->real_escape_string($_POST['email']);
    $senha = password_hash($_POST['senha'], PASSWORD_DEFAULT);
    $apelido = $mysqli->real_escape_string($_POST['apelido']);
    $dataNascimento = $mysqli->real_escape_string($_POST['data_nascimento']);
    $sexo = $mysqli->real_escape_string($_POST['sexo']);
    $username = $mysqli->real_escape_string($_POST['username']);
    
    // Verificar se email ou username já existem
    $query = "SELECT id FROM usuarios WHERE email = '$email' OR username = '$username'";
    $result = $mysqli->query($query);
    
    if ($result->num_rows > 0) {
        $erroCadastro = "Email ou nome de usuário já cadastrado!";
    } else {
        $query = "INSERT INTO usuarios (nome, email, senha, nivel_acesso, data_cadastro, ativo, apelido, data_nascimento, sexo, username, cargo) 
                 VALUES ('$nome', '$email', '$senha', 'funcionario', NOW(), 1, '$apelido', '$dataNascimento', '$sexo', '$username', 'funcionario')";
        
        if ($mysqli->query($query)) {
            $sucessoCadastro = "Cadastro realizado com sucesso! Por favor, faça login.";
            echo "<script>setTimeout(function(){ document.getElementById('login-form').classList.add('active'); }, 1000);</script>";
        } else {
            $erroCadastro = "Erro ao cadastrar usuário!";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Login</title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap');
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }
        
        body {
            background: #f5f5f5;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            overflow: hidden;
        }
        
        .container {
            position: relative;
            width: 900px;
            height: 600px;
            background: #fff;
            box-shadow: 0 15px 50px rgba(0, 0, 0, 0.1);
            border-radius: 20px;
            overflow: hidden;
        }
        
        .user {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            display: flex;
        }
        
        .img-box {
            position: relative;
            width: 50%;
            height: 100%;
            background: linear-gradient(135deg, #1e90ff, #00bfff);
            transition: 0.5s;
            display: flex;
            justify-content: center;
            align-items: center;
            overflow: hidden;
        }
        
        .img-box img {
            width: 80%;
            max-width: 300px;
            filter: drop-shadow(0 0 20px rgba(0, 0, 0, 0.2));
            animation: float 3s ease-in-out infinite;
        }
        
        @keyframes float {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-20px); }
        }
        
        .form-box {
            position: relative;
            width: 50%;
            height: 100%;
            background: #fff;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 40px;
            transition: 0.5s;
        }
        
        .form-box h2 {
            font-size: 24px;
            font-weight: 600;
            color: #333;
            margin-bottom: 20px;
            text-align: center;
        }
        
        .form-box input {
            width: 100%;
            padding: 12px 15px;
            margin: 10px 0;
            border: 1px solid #ddd;
            border-radius: 30px;
            outline: none;
            font-size: 14px;
            transition: 0.3s;
        }
        
        .form-box input:focus {
            border-color: #1e90ff;
            box-shadow: 0 0 10px rgba(30, 144, 255, 0.2);
        }
        
        .form-box .btn {
            width: 100%;
            padding: 12px;
            background: #1e90ff;
            color: #fff;
            border: none;
            border-radius: 30px;
            font-size: 16px;
            font-weight: 500;
            cursor: pointer;
            transition: 0.3s;
            margin-top: 20px;
        }
        
        .form-box .btn:hover {
            background: #0077cc;
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
        }
        
        .form-box .btn:active {
            transform: translateY(0);
        }
        
        .form-box .link {
            text-align: center;
            margin-top: 20px;
            color: #666;
            font-size: 14px;
        }
        
        .form-box .link a {
            color: #1e90ff;
            text-decoration: none;
            font-weight: 500;
            transition: 0.3s;
        }
        
        .form-box .link a:hover {
            color: #0077cc;
            text-decoration: underline;
        }
        
        .signin-form {
            left: 0;
            opacity: 1;
            z-index: 2;
        }
        
        .signup-form {
            left: 100%;
            opacity: 0;
            z-index: 1;
        }
        
        .active .signin-form {
            left: -100%;
            opacity: 0;
        }
        
        .active .signup-form {
            left: 0;
            opacity: 1;
            z-index: 3;
        }
        
        .active .img-box {
            left: 50%;
        }
        
        .toggle-btn {
            position: absolute;
            top: 20px;
            right: 20px;
            width: 50px;
            height: 50px;
            background: #1e90ff;
            border-radius: 50%;
            display: flex;
            justify-content: center;
            align-items: center;
            color: #fff;
            font-size: 20px;
            cursor: pointer;
            z-index: 10;
            transition: 0.5s;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }
        
        .active .toggle-btn {
            background: #ff4757;
            transform: rotate(180deg);
        }
        
        .toggle-btn i {
            transition: 0.5s;
        }
        
        .active .toggle-btn i {
            transform: rotate(180deg);
        }
        
        .error {
            color: #ff4757;
            font-size: 14px;
            margin-top: 5px;
            text-align: center;
            animation: shake 0.5s;
        }
        
        .success {
            color: #2ed573;
            font-size: 14px;
            margin-top: 5px;
            text-align: center;
            animation: fadeIn 0.5s;
        }
        
        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            20%, 60% { transform: translateX(-5px); }
            40%, 80% { transform: translateX(5px); }
        }
        
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        .waves {
            position: absolute;
            bottom: 0;
            left: 0;
            width: 100%;
            height: 100px;
            background: url('data:image/svg+xml;utf8,<svg viewBox="0 0 1440 320" xmlns="http://www.w3.org/2000/svg"><path fill="rgba(255,255,255,0.2)" d="M0,192L48,197.3C96,203,192,213,288,229.3C384,245,480,267,576,250.7C672,235,768,181,864,181.3C960,181,1056,235,1152,234.7C1248,235,1344,181,1392,154.7L1440,128L1440,320L1392,320C1344,320,1248,320,1152,320C1056,320,960,320,864,320C768,320,672,320,576,320C480,320,384,320,288,320C192,320,96,320,48,320L0,320Z"></path></svg>') repeat-x;
            background-size: 1440px 100px;
            animation: wave 10s linear infinite;
        }
        
        @keyframes wave {
            0% { background-position-x: 0; }
            100% { background-position-x: 1440px; }
        }
        
        .bubbles {
            position: absolute;
            width: 100%;
            height: 100%;
            z-index: 0;
            overflow: hidden;
            top: 0;
            left: 0;
        }
        
        .bubble {
            position: absolute;
            bottom: -100px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 50%;
            animation: rise 10s infinite ease-in;
        }
        
        .bubble:nth-child(1) {
            width: 40px;
            height: 40px;
            left: 10%;
            animation-duration: 8s;
        }
        
        .bubble:nth-child(2) {
            width: 20px;
            height: 20px;
            left: 20%;
            animation-duration: 5s;
            animation-delay: 1s;
        }
        
        .bubble:nth-child(3) {
            width: 50px;
            height: 50px;
            left: 35%;
            animation-duration: 7s;
            animation-delay: 2s;
        }
        
        .bubble:nth-child(4) {
            width: 80px;
            height: 80px;
            left: 50%;
            animation-duration: 11s;
            animation-delay: 0s;
        }
        
        .bubble:nth-child(5) {
            width: 35px;
            height: 35px;
            left: 55%;
            animation-duration: 6s;
            animation-delay: 1s;
        }
        
        .bubble:nth-child(6) {
            width: 45px;
            height: 45px;
            left: 65%;
            animation-duration: 8s;
            animation-delay: 3s;
        }
        
        .bubble:nth-child(7) {
            width: 25px;
            height: 25px;
            left: 75%;
            animation-duration: 7s;
            animation-delay: 2s;
        }
        
        .bubble:nth-child(8) {
            width: 80px;
            height: 80px;
            left: 80%;
            animation-duration: 6s;
            animation-delay: 1s;
        }
        
        @keyframes rise {
            0% {
                bottom: -100px;
                transform: translateX(0);
            }
            50% {
                transform: translateX(100px);
            }
            100% {
                bottom: 1080px;
                transform: translateX(-200px);
            }
        }
        
        /* Responsivo */
        @media (max-width: 992px) {
            .container {
                max-width: 400px;
                height: auto;
            }
            
            .img-box {
                display: none;
            }
            
            .form-box {
                width: 100%;
            }
            
            .active .img-box {
                display: none;
            }
        }
    </style>
</head>
<body>
    <div class="container" id="login-form">
        <div class="user">
            <div class="img-box">
                <img src="https://cdn-icons-png.flaticon.com/512/3209/3209198.png" alt="Login Image">
                <div class="waves"></div>
                <div class="bubbles">
                    <div class="bubble"></div>
                    <div class="bubble"></div>
                    <div class="bubble"></div>
                    <div class="bubble"></div>
                    <div class="bubble"></div>
                    <div class="bubble"></div>
                    <div class="bubble"></div>
                    <div class="bubble"></div>
                </div>
            </div>
            
            <div class="form-box signin-form">
                <form action="" method="POST">
                    <h2>Login</h2>
                    <?php if(isset($erroLogin)): ?>
                        <div class="error"><?php echo $erroLogin; ?></div>
                    <?php endif; ?>
                    <?php if(isset($sucessoCadastro)): ?>
                        <div class="success"><?php echo $sucessoCadastro; ?></div>
                    <?php endif; ?>
                    <input type="text" name="emailOuNome" placeholder="Email, Nome ou Username" required>
                    <input type="password" name="senha" placeholder="Senha" required>
                    <button type="submit" name="login" class="btn">Entrar</button>
                    <div class="link">
                        Não tem uma conta? <a href="#" id="signup-link">Cadastre-se</a>
                    </div>
                </form>
            </div>
            
            <div class="form-box signup-form">
                <form action="" method="POST">
                    <h2>Cadastro</h2>
                    <?php if(isset($erroCadastro)): ?>
                        <div class="error"><?php echo $erroCadastro; ?></div>
                    <?php endif; ?>
                    <input type="text" name="nome" placeholder="Nome Completo" required>
                    <input type="text" name="username" placeholder="Nome de Usuário" required>
                    <input type="email" name="email" placeholder="Email" required>
                    <input type="password" name="senha" placeholder="Senha" required>
                    <input type="text" name="apelido" placeholder="Apelido (Opcional)">
                    <input type="date" name="data_nascimento" placeholder="Data de Nascimento">
                    <select name="sexo" style="width: 100%; padding: 12px 15px; margin: 10px 0; border: 1px solid #ddd; border-radius: 30px; outline: none; font-size: 14px;">
                        <option value="">Selecione o sexo</option>
                        <option value="masculino">Masculino</option>
                        <option value="feminino">Feminino</option>
                        <option value="outro">Outro</option>
                    </select>
                    <button type="submit" name="cadastrar" class="btn">Cadastrar</button>
                    <div class="link">
                        Já tem uma conta? <a href="#" id="signin-link">Faça login</a>
                    </div>
                </form>
            </div>
        </div>
        
        <div class="toggle-btn" id="toggle-btn">
            <i class="fas fa-arrow-right"></i>
        </div>
    </div>

    <script src="https://kit.fontawesome.com/a076d05399.js" crossorigin="anonymous"></script>
    <script>
        const container = document.getElementById('login-form');
        const signupLink = document.getElementById('signup-link');
        const signinLink = document.getElementById('signin-link');
        const toggleBtn = document.getElementById('toggle-btn');
        
        signupLink.addEventListener('click', () => {
            container.classList.add('active');
        });
        
        signinLink.addEventListener('click', () => {
            container.classList.remove('active');
        });
        
        toggleBtn.addEventListener('click', () => {
            container.classList.toggle('active');
        });
        
        // Verificar se há mensagem de sucesso no cadastro e mostrar o formulário de login
        <?php if(isset($sucessoCadastro)): ?>
            setTimeout(() => {
                container.classList.add('active');
            }, 1000);
        <?php endif; ?>
    </script>
</body>
</html>