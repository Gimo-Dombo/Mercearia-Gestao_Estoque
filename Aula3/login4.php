<?php
session_start();
require 'db.php';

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

// Dados para os selects (mesmo código anterior)
// ... (mantenha o mesmo código PHP da versão anterior)

$paisesAfricaAustral = [
    'Moçambique', 'África do Sul', 'Angola', 'Botswana', 'Comores', 
    'Eswatini', 'Lesoto', 'Madagáscar', 'Malawi', 'Maurícia', 
    'Namíbia', 'Seicheles', 'Zâmbia', 'Zimbabwe'
];

$provinciasMocambique = [
    'Sul' => ['Maputo Cidade', 'Maputo Província', 'Gaza', 'Inhambane'],
    'Centro' => ['Sofala', 'Manica', 'Tete', 'Zambézia'],
    'Norte' => ['Nampula', 'Cabo Delgado', 'Niassa']
];

$distritosPorProvincia = [
    'Maputo Cidade' => ['KaMpfumo', 'Nlhamankulu', 'KaMaxakeni', 'KaMavota', 'KaMubukwana', 'KaTembe', 'KaNyaka'],
    'Maputo Província' => ['Boane', 'Magude', 'Manhiça', 'Marracuene', 'Matutuine', 'Moamba', 'Namaacha'],
    'Gaza' => ['Bilene', 'Chibuto', 'Chicualacuala', 'Chigubo', 'Chókwè', 'Guijá', 'Mabalane', 'Manjacaze', 'Massangena', 'Massingir', 'Xai-Xai'],
    // Adicione os outros distritos para cada província
];

$bairrosPorDistrito = [
    'KaMpfumo' => ['Central', 'Alto Maé', 'Malhangalene', 'Polana', 'Coop'],
    'Nlhamankulu' => ['Minkadjuine', 'Urbanização', 'Museu', 'Malanga', 'Chamanculo'],
    // Adicione os bairros para cada distrito
];

// Processar login (mesmo código anterior)
if (isset($_POST['login'])) {
    // ... (código de login anterior)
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
    $pais_id = isset($_POST['pais']) ? (int)$_POST['pais'] : 0;
    $provincia_id = isset($_POST['provincia']) ? (int)$_POST['provincia'] : 0;
    $distrito_id = isset($_POST['distrito']) ? (int)$_POST['distrito'] : 0;
    $bairro_id = isset($_POST['bairro']) ? (int)$_POST['bairro'] : 0;
    
    // Verificar se email ou username já existem (mesmo código anterior)
    // ... (código de verificação anterior)

     if ($result->num_rows > 0) {
        $erroCadastro = "Email ou nome de usuário já cadastrado!";
    } else {
    
    // Inserir no banco de dados com os novos campos
    $query = "INSERT INTO usuarios (nome, email, senha, nivel_acesso, data_cadastro, ativo, apelido, data_nascimento, sexo, username, cargo, pais_id, provincia_id, distrito_id, bairro_id) 
             VALUES ('$nome', '$email', '$senha', 'funcionario', NOW(), 1, '$apelido', '$dataNascimento', '$sexo', '$username', 'funcionario', $pais_id, $provincia_id, $distrito_id, $bairro_id)";
    
    // ... (restante do código de cadastro)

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
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #1e90ff;
            --primary-dark: #0066cc;
            --secondary-color: #00bfff;
            --error-color: #ff4757;
            --success-color: #2ed573;
            --warning-color: #ffa502;
            --dark-color: #2f3542;
            --light-color: #f5f5f5;
            --gray-color: #dfe4ea;
            --text-color: #333;
            --text-light: #f1f2f6;
            --shadow-sm: 0 1px 3px rgba(0,0,0,0.12), 0 1px 2px rgba(0,0,0,0.24);
            --shadow-md: 0 4px 6px rgba(0,0,0,0.1), 0 1px 3px rgba(0,0,0,0.08);
            --shadow-lg: 0 10px 20px rgba(0,0,0,0.1), 0 6px 6px rgba(0,0,0,0.1);
            --shadow-xl: 0 15px 30px rgba(0,0,0,0.15), 0 10px 10px rgba(0,0,0,0.1);
            --transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1);
            --transition-fast: all 0.15s ease-in-out;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, 'Open Sans', 'Helvetica Neue', sans-serif;
            background: linear-gradient(135deg, var(--light-color) 0%, var(--gray-color) 100%);
            color: var(--text-color);
            line-height: 1.6;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 20px;
            overflow-x: hidden;
        }

        /* Efeito de partículas */
        .particles {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: -1;
            pointer-events: none;
        }

        .particle {
            position: absolute;
            background: rgba(30, 144, 255, 0.2);
            border-radius: 50%;
            pointer-events: none;
        }

        /* Container principal */
        .auth-container {
            position: relative;
            width: 100%;
            max-width: 1000px;
            min-height: 600px;
            background: white;
            border-radius: 20px;
            box-shadow: var(--shadow-xl);
            overflow: hidden;
            display: flex;
            flex-direction: column;
            animation: float 6s ease-in-out infinite;
            transform-style: preserve-3d;
            perspective: 1000px;
            transition: var(--transition);
        }

        @keyframes float {
            0%, 100% { transform: translateY(0) rotate(0.5deg); }
            50% { transform: translateY(-20px) rotate(-0.5deg); }
        }

        /* Toggle entre login/cadastro */
        .auth-toggle {
            position: absolute;
            top: 20px;
            right: 20px;
            width: 50px;
            height: 50px;
            background: var(--primary-color);
            color: white;
            border: none;
            border-radius: 50%;
            display: flex;
            justify-content: center;
            align-items: center;
            cursor: pointer;
            z-index: 100;
            box-shadow: var(--shadow-md);
            transition: var(--transition);
            font-size: 1.2rem;
        }

        .auth-toggle:hover {
            transform: scale(1.1) rotate(90deg);
            background: var(--primary-dark);
            box-shadow: var(--shadow-lg);
        }

        .auth-toggle.active {
            background: var(--error-color);
            transform: rotate(180deg);
        }

        .auth-toggle.active:hover {
            transform: rotate(180deg) scale(1.1);
        }

        /* Layout dos formulários */
        .auth-forms {
            display: flex;
            width: 200%;
            height: 100%;
            transition: var(--transition);
        }

        .auth-container.active .auth-forms {
            transform: translateX(-50%);
        }

        .auth-form-container {
            width: 50%;
            padding: 40px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            position: relative;
        }

        /* Imagem decorativa */
        .auth-image {
            position: absolute;
            top: 0;
            left: 0;
            width: 50%;
            height: 100%;
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            display: flex;
            justify-content: center;
            align-items: center;
            overflow: hidden;
            transition: var(--transition);
            z-index: 2;
        }

        .auth-container.active .auth-image {
            left: 50%;
        }

        .auth-image img {
            width: 80%;
            max-width: 350px;
            filter: drop-shadow(0 10px 20px rgba(0,0,0,0.2));
            animation: float 4s ease-in-out infinite;
            transition: var(--transition);
            z-index: 1;
        }

        .auth-image img:hover {
            transform: scale(1.05) rotate(5deg);
        }

        /* Efeitos de onda */
        .wave {
            position: absolute;
            bottom: 0;
            left: 0;
            width: 100%;
            height: 100px;
            background: url('data:image/svg+xml;utf8,<svg viewBox="0 0 1440 320" xmlns="http://www.w3.org/2000/svg"><path fill="rgba(255,255,255,0.2)" d="M0,192L48,197.3C96,203,192,213,288,229.3C384,245,480,267,576,250.7C672,235,768,181,864,181.3C960,181,1056,235,1152,234.7C1248,235,1344,181,1392,154.7L1440,128L1440,320L1392,320C1344,320,1248,320,1152,320C1056,320,960,320,864,320C768,320,672,320,576,320C480,320,384,320,288,320C192,320,96,320,48,320L0,320Z"></path></svg>') repeat-x;
            background-size: 1440px 100px;
            animation: wave 15s linear infinite;
            z-index: 0;
        }

        /* Estilos dos formulários */
        .auth-form {
            width: 100%;
            max-width: 400px;
            margin: 0 auto;
            animation: fadeInUp 0.5s ease-out;
        }

        .auth-form h2 {
            font-size: 2rem;
            margin-bottom: 1.5rem;
            color: var(--dark-color);
            text-align: center;
            position: relative;
            padding-bottom: 10px;
        }

        .auth-form h2::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 60px;
            height: 3px;
            background: var(--primary-color);
            border-radius: 3px;
        }

        .form-group {
            margin-bottom: 1.5rem;
            position: relative;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: var(--dark-color);
        }

        .form-control {
            width: 100%;
            padding: 12px 20px;
            border: 2px solid var(--gray-color);
            border-radius: 10px;
            font-size: 1rem;
            transition: var(--transition-fast);
            background: rgba(245, 245, 245, 0.5);
        }

        .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(30, 144, 255, 0.2);
            outline: none;
        }

        .form-control:hover {
            border-color: var(--primary-color);
        }

        .btn {
            display: inline-block;
            width: 100%;
            padding: 12px;
            background: var(--primary-color);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            text-transform: uppercase;
            letter-spacing: 1px;
            position: relative;
            overflow: hidden;
            box-shadow: var(--shadow-sm);
        }

        .btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: 0.5s;
        }

        .btn:hover {
            background: var(--primary-dark);
            transform: translateY(-3px);
            box-shadow: var(--shadow-md);
        }

        .btn:hover::before {
            left: 100%;
        }

        .btn:active {
            transform: translateY(0);
            box-shadow: var(--shadow-sm);
        }

        .auth-footer {
            text-align: center;
            margin-top: 1.5rem;
            color: var(--text-color);
        }

        .auth-footer a {
            color: var(--primary-color);
            text-decoration: none;
            font-weight: 500;
            transition: var(--transition-fast);
            position: relative;
        }

        .auth-footer a::after {
            content: '';
            position: absolute;
            bottom: -2px;
            left: 0;
            width: 0;
            height: 2px;
            background: var(--primary-color);
            transition: width 0.3s ease;
        }

        .auth-footer a:hover {
            color: var(--primary-dark);
        }

        .auth-footer a:hover::after {
            width: 100%;
        }

        /* Mensagens de feedback */
        .alert {
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            font-size: 0.9rem;
            text-align: center;
        }

        .alert-error {
            background: rgba(255, 71, 87, 0.1);
            color: var(--error-color);
            border: 1px solid rgba(255, 71, 87, 0.2);
            animation: shake 0.5s;
        }

        .alert-success {
            background: rgba(46, 213, 115, 0.1);
            color: var(--success-color);
            border: 1px solid rgba(46, 213, 115, 0.2);
            animation: fadeIn 0.5s;
        }

        /* Animações */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            20%, 60% { transform: translateX(-5px); }
            40%, 80% { transform: translateX(5px); }
        }

        @keyframes wave {
            0% { background-position-x: 0; }
            100% { background-position-x: 1440px; }
        }

        /* Estilos para os selects dinâmicos */
        .dynamic-select {
            transition: all 0.5s ease;
            max-height: 0;
            overflow: hidden;
            opacity: 0;
            margin-bottom: 0;
        }

        .dynamic-select.show {
            max-height: 500px;
            opacity: 1;
            margin-bottom: 1.5rem;
        }

        .province-group {
            margin-bottom: 1rem;
        }

        .province-group h4 {
            color: var(--primary-color);
            margin-bottom: 0.5rem;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .radio-group {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }

        .radio-option {
            display: none;
        }

        .radio-label {
            display: inline-block;
            padding: 8px 16px;
            background: var(--gray-color);
            color: var(--text-color);
            border-radius: 20px;
            cursor: pointer;
            transition: var(--transition-fast);
            font-size: 0.9rem;
        }

        .radio-label:hover {
            background: #d4e6ff;
            transform: translateY(-2px);
            box-shadow: var(--shadow-sm);
        }

        .radio-option:checked + .radio-label {
            background: var(--primary-color);
            color: white;
            box-shadow: var(--shadow-sm);
        }

        /* Responsividade */
        @media (max-width: 992px) {
            .auth-container {
                min-height: auto;
                max-width: 600px;
            }

            .auth-image {
                display: none;
            }

            .auth-form-container {
                width: 100%;
                padding: 30px;
            }

            .auth-container.active .auth-forms {
                transform: translateX(-100%);
            }
        }

        @media (max-width: 576px) {
            body {
                padding: 10px;
            }

            .auth-container {
                border-radius: 10px;
            }

            .auth-form-container {
                padding: 20px;
            }

            .auth-form h2 {
                font-size: 1.5rem;
            }

            .form-control, .btn {
                padding: 10px 15px;
            }

            .auth-toggle {
                width: 40px;
                height: 40px;
                font-size: 1rem;
                top: 10px;
                right: 10px;
            }
        }

        /* Efeito de brilho para inputs com foco */
        @keyframes pulse {
            0% { box-shadow: 0 0 0 0 rgba(30, 144, 255, 0.4); }
            70% { box-shadow: 0 0 0 10px rgba(30, 144, 255, 0); }
            100% { box-shadow: 0 0 0 0 rgba(30, 144, 255, 0); }
        }

        .form-control:focus {
            animation: pulse 1.5s infinite;
        }

        /* Efeito de partículas */
        @keyframes particle-float {
            0% { transform: translateY(0) rotate(0deg); opacity: 0; }
            10% { opacity: 1; }
            90% { opacity: 1; }
            100% { transform: translateY(-100vh) rotate(360deg); opacity: 0; }
        }
    </style>
</head>
<body>
    <!-- Efeito de partículas -->
    <div class="particles" id="particles"></div>

    <div class="auth-container" id="auth-container">
        <button class="auth-toggle" id="auth-toggle">
            <i class="fas fa-arrow-right"></i>
        </button>

        <div class="auth-image">
            <img src="https://cdn-icons-png.flaticon.com/512/3209/3209198.png" alt="Login Image" class="animate__animated animate__pulse animate__infinite animate__slower">
            <div class="wave"></div>
        </div>

        <div class="auth-forms">
            <!-- Formulário de Login -->
            <div class="auth-form-container">
                <form class="auth-form" method="POST" action="">
                    <h2 class="animate__animated animate__fadeInDown">Bem-vindo de volta</h2>
                    
                    <?php if(isset($erroLogin)): ?>
                        <div class="alert alert-error animate__animated animate__shakeX"><?php echo $erroLogin; ?></div>
                    <?php endif; ?>
                    
                    <?php if(isset($sucessoCadastro)): ?>
                        <div class="alert alert-success animate__animated animate__fadeIn"><?php echo $sucessoCadastro; ?></div>
                    <?php endif; ?>

                    <div class="form-group animate__animated animate__fadeIn animate__delay-1s">
                        <input type="text" class="form-control" name="emailOuNome" placeholder="Email, Nome ou Username" required>
                    </div>

                    <div class="form-group animate__animated animate__fadeIn animate__delay-2s">
                        <input type="password" class="form-control" name="senha" placeholder="Senha" required>
                    </div>

                    <div class="form-group animate__animated animate__fadeIn animate__delay-3s">
                        <button type="submit" name="login" class="btn">Entrar</button>
                    </div>

                    <div class="auth-footer animate__animated animate__fadeIn animate__delay-4s">
                        Não tem uma conta? <a href="#" id="signup-link">Cadastre-se</a>
                    </div>
                </form>
            </div>

            <!-- Formulário de Cadastro -->
            <div class="auth-form-container">
                <form class="auth-form" method="POST" action="" id="cadastroForm">
                    <h2 class="animate__animated animate__fadeInDown">Criar nova conta</h2>
                    
                    <?php if(isset($erroCadastro)): ?>
                        <div class="alert alert-error animate__animated animate__shakeX"><?php echo $erroCadastro; ?></div>
                    <?php endif; ?>

                    <div class="form-group animate__animated animate__fadeIn">
                        <input type="text" class="form-control" name="nome" placeholder="Nome Completo" required>
                    </div>

                    <div class="form-group animate__animated animate__fadeIn">
                        <input type="text" class="form-control" name="username" placeholder="Nome de Usuário" required>
                    </div>

                    <div class="form-group animate__animated animate__fadeIn">
                        <input type="email" class="form-control" name="email" placeholder="Email" required>
                    </div>

                    <div class="form-group animate__animated animate__fadeIn">
                        <input type="password" class="form-control" name="senha" placeholder="Senha" required>
                    </div>

                    <div class="form-group animate__animated animate__fadeIn">
                        <input type="text" class="form-control" name="apelido" placeholder="Apelido (Opcional)">
                    </div>

                    <div class="form-group animate__animated animate__fadeIn">
                        <input type="date" class="form-control" name="data_nascimento" placeholder="Data de Nascimento">
                    </div>

                    <div class="form-group animate__animated animate__fadeIn">
                        <select class="form-control" name="sexo">
                            <option value="">Selecione o sexo</option>
                            <option value="masculino">Masculino</option>
                            <option value="feminino">Feminino</option>
                            <option value="outro">Outro</option>
                        </select>
                    </div>

                    <!-- Select de País -->
                    <div class="form-group animate__animated animate__fadeIn">
                        <select class="form-control" name="pais" id="pais" required>
                            <option value="">Selecione o País</option>
                            <?php foreach($paisesAfricaAustral as $pais): ?>
                                <option value="<?php echo $pais; ?>"><?php echo $pais; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Container para Províncias -->
                    <div id="provinciaContainer" class="form-group dynamic-select">
                        <div class="province-group">
                            <h4>Zona Sul</h4>
                            <div class="radio-group">
                                <?php foreach($provinciasMocambique['Sul'] as $provincia): ?>
                                    <input type="radio" name="provincia" id="prov_<?php echo str_replace(' ', '_', $provincia); ?>" value="<?php echo $provincia; ?>" class="radio-option">
                                    <label for="prov_<?php echo str_replace(' ', '_', $provincia); ?>" class="radio-label"><?php echo $provincia; ?></label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        
                        <div class="province-group">
                            <h4>Zona Centro</h4>
                            <div class="radio-group">
                                <?php foreach($provinciasMocambique['Centro'] as $provincia): ?>
                                    <input type="radio" name="provincia" id="prov_<?php echo str_replace(' ', '_', $provincia); ?>" value="<?php echo $provincia; ?>" class="radio-option">
                                    <label for="prov_<?php echo str_replace(' ', '_', $provincia); ?>" class="radio-label"><?php echo $provincia; ?></label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        
                        <div class="province-group">
                            <h4>Zona Norte</h4>
                            <div class="radio-group">
                                <?php foreach($provinciasMocambique['Norte'] as $provincia): ?>
                                    <input type="radio" name="provincia" id="prov_<?php echo str_replace(' ', '_', $provincia); ?>" value="<?php echo $provincia; ?>" class="radio-option">
                                    <label for="prov_<?php echo str_replace(' ', '_', $provincia); ?>" class="radio-label"><?php echo $provincia; ?></label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Container para Distritos -->
                    <div id="distritoContainer" class="form-group dynamic-select">
                        <select class="form-control" name="distrito" id="distrito" disabled>
                            <option value="">Selecione o Distrito</option>
                        </select>
                    </div>

                    <!-- Container para Bairros -->
                    <div id="bairroContainer" class="form-group dynamic-select">
                        <select class="form-control" name="bairro" id="bairro" disabled>
                            <option value="">Selecione o Bairro</option>
                        </select>
                    </div>

                    <div class="form-group animate__animated animate__fadeIn animate__delay-1s">
                        <button type="submit" name="cadastrar" class="btn">Cadastrar</button>
                    </div>

                    <div class="auth-footer animate__animated animate__fadeIn animate__delay-2s">
                        Já tem uma conta? <a href="#" id="signin-link">Faça login</a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/js/all.min.js"></script>
    <script>
        // Efeito de partículas
        function createParticles() {
            const particlesContainer = document.getElementById('particles');
            const particleCount = window.innerWidth < 768 ? 20 : 50;
            
            for (let i = 0; i < particleCount; i++) {
                const particle = document.createElement('div');
                particle.classList.add('particle');
                
                // Tamanho aleatório entre 2px e 6px
                const size = Math.random() * 4 + 2;
                particle.style.width = `${size}px`;
                particle.style.height = `${size}px`;
                
                // Posição inicial aleatória
                particle.style.left = `${Math.random() * 100}%`;
                particle.style.top = `${Math.random() * 100}%`;
                
                // Opacidade aleatória
                particle.style.opacity = Math.random() * 0.5 + 0.1;
                
                // Duração da animação aleatória
                const duration = Math.random() * 20 + 10;
                particle.style.animation = `particle-float ${duration}s linear infinite`;
                
                // Atraso aleatório
                particle.style.animationDelay = `${Math.random() * 20}s`;
                
                particlesContainer.appendChild(particle);
            }
        }
        
        // Alternar entre login e cadastro
        const authContainer = document.getElementById('auth-container');
        const authToggle = document.getElementById('auth-toggle');
        const signupLink = document.getElementById('signup-link');
        const signinLink = document.getElementById('signin-link');
        
        signupLink.addEventListener('click', (e) => {
            e.preventDefault();
            authContainer.classList.add('active');
            animateFormElements('.auth-form-container:last-child .auth-form > *');
        });
        
        signinLink.addEventListener('click', (e) => {
            e.preventDefault();
            authContainer.classList.remove('active');
            animateFormElements('.auth-form-container:first-child .auth-form > *');
        });
        
        authToggle.addEventListener('click', () => {
            const isActive = authContainer.classList.toggle('active');
            const formSelector = isActive 
                ? '.auth-form-container:last-child .auth-form > *' 
                : '.auth-form-container:first-child .auth-form > *';
            animateFormElements(formSelector);
        });
        
        // Animar elementos do formulário
        function animateFormElements(selector) {
            const elements = document.querySelectorAll(selector);
            
            elements.forEach((el, index) => {
                setTimeout(() => {
                    el.classList.add('animate__animated', 'animate__fadeIn');
                    el.style.animationDelay = `${index * 0.1}s`;
                    
                    setTimeout(() => {
                        el.classList.remove('animate__animated', 'animate__fadeIn');
                        el.style.animationDelay = '';
                    }, 1000);
                }, 50);
            });
        }
        
        // Verificar se há mensagem de sucesso no cadastro
        <?php if(isset($sucessoCadastro)): ?>
            setTimeout(() => {
                authContainer.classList.add('active');
                animateFormElements('.auth-form-container:first-child .auth-form > *');
            }, 1000);
        <?php endif; ?>
        
        // Lógica para selects dinâmicos
        const paisSelect = document.getElementById('pais');
        const provinciaContainer = document.getElementById('provinciaContainer');
        const distritoContainer = document.getElementById('distritoContainer');
        const bairroContainer = document.getElementById('bairroContainer');
        const distritoSelect = document.getElementById('distrito');
        const bairroSelect = document.getElementById('bairro');
        
        // Dados fictícios - substitua pelos dados reais do seu banco de dados
        const distritosPorProvincia = <?php echo json_encode($distritosPorProvincia); ?>;
        const bairrosPorDistrito = <?php echo json_encode($bairrosPorDistrito); ?>;
        
        paisSelect.addEventListener('change', function() {
            if (this.value === 'Moçambique') {
                provinciaContainer.classList.add('show');
                
                // Adiciona evento para os radios de província
                document.querySelectorAll('input[name="provincia"]').forEach(radio => {
                    radio.addEventListener('change', function() {
                        if (this.checked) {
                            updateDistritos(this.value);
                        }
                    });
                });
            } else {
                provinciaContainer.classList.remove('show');
                distritoContainer.classList.remove('show');
                bairroContainer.classList.remove('show');
                distritoSelect.disabled = true;
                bairroSelect.disabled = true;
            }
        });
        
        function updateDistritos(provincia) {
            distritoContainer.classList.add('show');
            distritoSelect.disabled = false;
            distritoSelect.innerHTML = '<option value="">Selecione o Distrito</option>';
            
            if (distritosPorProvincia[provincia]) {
                distritosPorProvincia[provincia].forEach(distrito => {
                    const option = document.createElement('option');
                    option.value = distrito;
                    option.textContent = distrito;
                    distritoSelect.appendChild(option);
                });
            }
            
            // Limpa os bairros quando muda o distrito
            bairroContainer.classList.remove('show');
            bairroSelect.disabled = true;
            bairroSelect.innerHTML = '<option value="">Selecione o Bairro</option>';
            
            // Adiciona evento para o select de distrito
            distritoSelect.addEventListener('change', function() {
                if (this.value) {
                    updateBairros(this.value);
                }
            });
        }
        
        function updateBairros(distrito) {
            bairroContainer.classList.add('show');
            bairroSelect.disabled = false;
            bairroSelect.innerHTML = '<option value="">Selecione o Bairro</option>';
            
            if (bairrosPorDistrito[distrito]) {
                bairrosPorDistrito[distrito].forEach(bairro => {
                    const option = document.createElement('option');
                    option.value = bairro;
                    option.textContent = bairro;
                    bairroSelect.appendChild(option);
                });
            }
        }
        
        // Inicializar
        document.addEventListener('DOMContentLoaded', function() {
            createParticles();
            animateFormElements('.auth-form-container:first-child .auth-form > *');
            
            // Redimensionar partículas quando a janela for redimensionada
            window.addEventListener('resize', function() {
                document.getElementById('particles').innerHTML = '';
                createParticles();
            });
        });
    </script>
</body>
</html>