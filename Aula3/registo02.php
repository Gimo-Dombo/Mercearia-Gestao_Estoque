<?php
session_start();
require 'db.php';
require 'functions.php'; // Added missing functions file

// Redirecionar se já estiver logado
if (isset($_SESSION['usuario_id'])) {
    header("Location: dashboard.php");
    exit();
}

// Dados para os selects
$paisesAfricaAustral = [
    'Moçambique', 'África do Sul', 'Angola', 'Botswana', 'Comores', 
    'Eswatini', 'Lesoto', 'Madagáscar', 'Malawi', 'Maurícia', 
    'Namíbia', 'Seicheles', 'Zâmbia', 'Zimbabwe'
];

$cargos = [ // Added cargos array from first snippet
    'admin' => 'Administrador',
    'gerente' => 'Gerente',
    'supervisor' => 'Supervisor',
    'funcionario' => 'Funcionário',
    'auxiliar' => 'Auxiliar'
];

$provinciasMocambique = [
    'Sul' => ['Maputo Cidade', 'Maputo Província', 'Gaza', 'Inhambane'],
    'Centro' => ['Sofala', 'Manica', 'Tete', 'Zambézia'],
    'Norte' => ['Nampula', 'Cabo Delgado', 'Niassa']
];

$distritosPorProvincia = [
    'Maputo Cidade' => ['KaMphumo', 'Nlhamankulu', 'KaMaxakeni', 'KaMavota', 'KaMubukwana', 'KaTembe', 'KaNyaka'],
    'Maputo Província' => ['Boane', 'Magude', 'Manhiça', 'Marracuene', 'Matutuine', 'Moamba', 'Namaacha'],
    'Gaza' => ['Bilene', 'Chibuto', 'Chicualacuala', 'Chigubo', 'Chókwè', 'Guijá', 'Mabalane', 'Manjacaze', 'Massangena', 'Massingir', 'Xai-Xai'],
    'Inhambane' => ['Funhalouro', 'Govuro', 'Homoine', 'Inharrime', 'Inhassoro', 'Jangamo', 'Mabote', 'Massinga', 'Morrumbene', 'Panda', 'Vilankulo', 'Zavala'],
    'Sofala' => ['Beira', 'Búzi', 'Caia', 'Chemba', 'Cheringoma', 'Chibabava', 'Dondo', 'Gorongosa', 'Machanga', 'Maringué', 'Marromeu', 'Muanza', 'Nhamatanda'],
    'Manica' => ['Bárue', 'Gondola', 'Guro', 'Machaze', 'Macossa', 'Manica', 'Mossurize', 'Sussundenga', 'Tambara', 'Vanduzi'],
    'Tete' => ['Angónia', 'Cahora-Bassa', 'Changara', 'Chifunde', 'Chiuta', 'Macanga', 'Magoé', 'Marávia', 'Moatize', 'Mutarara', 'Tete', 'Zumbo'],
    'Zambézia' => ['Alto Molócue', 'Chinde', 'Gilé', 'Gurué', 'Ile', 'Inhassunge', 'Luabo', 'Lugela', 'Maganja da Costa', 'Milange', 'Mocuba', 'Mopeia', 'Morrumbala', 'Namacurra', 'Namarroi', 'Nicoadala', 'Pebane', 'Quelimane'],
    'Nampula' => ['Angoche', 'Eráti', 'Ilha de Moçambique', 'Lalaua', 'Larde', 'Liúpo', 'Malema', 'Meconta', 'Mecubúri', 'Memba', 'Mogincual', 'Mogovolas', 'Moma', 'Monapo', 'Mossuril', 'Muecate', 'Murrupula', 'Nacala-a-Velha', 'Nacala-Porto', 'Nampula', 'Rapale', 'Ribáuè'],
    'Cabo Delgado' => ['Ancuabe', 'Balama', 'Chiúre', 'Ibo', 'Macomia', 'Mecúfi', 'Meluco', 'Mocímboa da Praia', 'Montepuez', 'Mueda', 'Muidumbe', 'Namuno', 'Nangade', 'Palma', 'Pemba', 'Quissanga'],
    'Niassa' => ['Cuamba', 'Lago', 'Lichinga', 'Majune', 'Mandimba', 'Marrupa', 'Maúa', 'Mavago', 'Mecanhelas', 'Mecula', 'Metarica', 'Muembe', 'Ngauma', 'Nipepe', 'Sanga']
];

$bairrosPorDistrito = [
    'KaMphumo' => ['Central A', 'Central B', 'Central C', 'Sommerschield', 'Polana', 'Coop', 'Alto Maé'],
    'Nlhamankulu' => ['Alto Maé', 'Malhangalene', 'Coop', 'Xipamanine', 'Minkadjuine', 'Chamanculo', 'Museu'],
    'KaMaxakeni' => ['Costa do Sol', 'Triunfo', 'Jardim', 'Feriassoro e Brito', 'Milagre', 'Polana Caniço', 'Sommerschield'],
    'KaMavota' => ['Mavalane', 'FPLM', 'Laulane', '3 de Fevereiro', 'Mahotas', 'Zimpeto', 'Albazine', 'George Dimitrov'],
    'KaMubukwana' => ['Magoanine', 'Jardim', 'George Dimitrov', 'Inhagoia', 'Munhava', 'Chamanculo', 'Maxaquene'],
    'KaTembe' => ['Tembe', 'Incassane', 'Guachene', 'Necasse', 'Mazivila', 'Ncumbe'],
    'KaNyaka' => ['Inguide', 'Ribjene', 'Nhaquene', 'Tequesse', 'Chale'],
    'Boane' => ['Boane Sede', 'Matsinho', 'Messano', 'Tihovene', 'Matsavana'],
    'Magude' => ['Magude Sede', 'Mahel', 'Mapulanguene', 'Motaze', 'Panjane'],
    'Manhiça' => ['Manhiça Sede', 'Calanga', 'Ilha Josina Machel', 'Maluana', 'Xinavane'],
    'Marracuene' => ['Marracuene Sede', 'Machubo', 'Muntanhane', 'Nhongonhane', 'Chiluane'],
    'Matutuine' => ['Bela Vista', 'Catuane', 'Zitundo', 'Mazivila', 'Nalazi'],
    'Moamba' => ['Moamba Sede', 'Pessene', 'Sabie', 'Lebelene', 'Namaacha'],
    'Namaacha' => ['Namaacha Sede', 'Changalane', 'Lumbo', 'Mahanhane', 'Matsapha'],
    'Xai-Xai' => ['Xai-Xai Sede', 'Chongoene', 'Praia do Xai-Xai', 'Zongoene', 'Chidenguele'],
    'Chókwè' => ['Chókwè Sede', 'Lionde', 'Macarretane', 'Xilembene', 'Guijá'],
    'Vilankulo' => ['Vilankulo Sede', 'Bazaruto', 'Mucovo', 'Pambarra', 'Chicomo'],
    'Inharrime' => ['Inharrime Sede', 'Nhamacoa', 'Mocumbi', 'Zimane', 'Panda'],
    'Beira' => ['Macuti', 'Munhava', 'Matacuane', 'Pontagêa', 'Esturro', 'Maquinino', 'Inhamízua'],
    'Dondo' => ['Dondo Sede', 'Mafambisse', 'Nhampoca', 'Bandua', 'Guara-Guara'],
    'Manica' => ['Manica Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Chimoio' => ['Chimoio Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Tete' => ['Tete Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Moatize' => ['Moatize Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Quelimane' => ['Quelimane Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Mocuba' => ['Mocuba Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Nampula' => ['Nampula Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Nacala-Porto' => ['Nacala-Porto Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Pemba' => ['Pemba Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Montepuez' => ['Montepuez Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Lichinga' => ['Lichinga Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Cuamba' => ['Cuamba Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha']
];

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

// Processar cadastro (updated with fields from first snippet)
if (isset($_POST['cadastrar'])) {
    // Sanitizar inputs
    $nome = sanitizeInput($_POST['nome']);
    $email = sanitizeInput($_POST['email']);
    $username = sanitizeInput($_POST['username']);
    $senha = $_POST['senha'];
    $confirmarSenha = $_POST['confirmar_senha'];
    $apelido = sanitizeInput($_POST['apelido']);
    $dataNascimento = sanitizeInput($_POST['data_nascimento']);
    $sexo = sanitizeInput($_POST['sexo']);
    $pais = sanitizeInput($_POST['pais']);
    $provincia = isset($_POST['provincia']) ? sanitizeInput($_POST['provincia']) : '';
    $distrito = isset($_POST['distrito']) ? sanitizeInput($_POST['distrito']) : '';
    $bairro = isset($_POST['bairro']) ? sanitizeInput($_POST['bairro']) : '';
    $rua = isset($_POST['rua']) ? sanitizeInput($_POST['rua']) : '';
    $numero_casa = isset($_POST['numero_casa']) ? sanitizeInput($_POST['numero_casa']) : '';
    $quarterao = isset($_POST['quarterao']) ? sanitizeInput($_POST['quarterao']) : '';
    $numero_predial = isset($_POST['numero_predial']) ? sanitizeInput($_POST['numero_predial']) : '';
    $andar = isset($_POST['andar']) ? sanitizeInput($_POST['andar']) : '';
    $cargo = sanitizeInput($_POST['cargo']);
    
    // Determinar nível de acesso baseado no cargo
    $nivel_acesso = 'funcionario';
    if ($cargo === 'admin') {
        $nivel_acesso = 'admin';
    } elseif (in_array($cargo, ['gerente', 'supervisor'])) {
        $nivel_acesso = 'gerente';
    }
    
    // Validar senha
    if ($senha !== $confirmarSenha) {
        $erroCadastro = "As senhas não coincidem!";
    } elseif (strlen($senha) < 8) {
        $erroCadastro = "A senha deve ter pelo menos 8 caracteres!";
    } elseif (passwordStrength($senha) < 3) {
        $erroCadastro = "A senha é muito fraca! Use letras maiúsculas, minúsculas, números e caracteres especiais.";
    }
    
    // Verificar e-mail e username
    if (checkEmailExists($email)) {
        $erroCadastro = "Este e-mail já está cadastrado!";
    } elseif (checkUsernameExists($username)) {
        $erroCadastro = "Este nome de usuário já está em uso!";
    }
    
    // Processar foto de perfil
    $fotoPerfil = null;
    if (isset($_FILES['foto_perfil']) && $_FILES['foto_perfil']['error'] === UPLOAD_ERR_OK) {
        $upload = uploadProfilePicture($_FILES['foto_perfil']);
        if (!$upload['success']) {
            $erroCadastro = $upload['message'];
        } else {
            $fotoPerfil = $upload['filename'];
        }
    }
    
    // Se não houver erros, cadastrar usuário
    if (empty($erroCadastro)) {
        $senhaHash = password_hash($senha, PASSWORD_DEFAULT);
        $tokenVerificacao = generateToken();
        
        $stmt = $mysqli->prepare("INSERT INTO usuarios 
            (nome, email, username, senha, apelido, data_nascimento, sexo, pais, provincia, distrito, bairro, 
            rua, numero_casa, quarterao, numero_predial, andar, foto_perfil, nivel_acesso, cargo, 
            token_verificacao, data_cadastro, ativo) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), 1)");
        
        $stmt->bind_param("sssssssssssssssssss", 
            $nome, $email, $username, $senhaHash, $apelido, $dataNascimento, $sexo, $pais, $provincia, $distrito, $bairro,
            $rua, $numero_casa, $quarterao, $numero_predial, $andar, $fotoPerfil, $nivel_acesso, $cargo,
            $tokenVerificacao);
        
        if ($stmt->execute()) {
            // Enviar e-mail de verificação
            // sendVerificationEmail($email, $tokenVerificacao);
            
            $sucessoCadastro = "Cadastro realizado com sucesso! Por favor, verifique seu e-mail.";
        } else {
            $erroCadastro = "Erro ao cadastrar usuário. Por favor, tente novamente.";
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
    <link rel="stylesheet" href="css/auth1.css"> <!-- Added missing CSS files -->
    <link rel="stylesheet" href="css/index1.css">
    <link rel="stylesheet" href="css/mobile1.css">
    <style>
        /* ... (keep all existing styles) ... */

        /* Added password strength meter styles from first snippet */
        .password-strength {
            margin-top: 5px;
            height: 5px;
            background: #eee;
            border-radius: 3px;
            overflow: hidden;
        }

        .strength-bar {
            height: 100%;
            width: 0;
            transition: width 0.3s ease;
        }

        .strength-0 .strength-bar {
            width: 20%;
            background: #ff4757;
        }

        .strength-1 .strength-bar {
            width: 40%;
            background: #ff6348;
        }

        .strength-2 .strength-bar {
            width: 60%;
            background: #ffa502;
        }

        .strength-3 .strength-bar {
            width: 80%;
            background: #2ed573;
        }

        .strength-4 .strength-bar {
            width: 100%;
            background: #20bf6b;
        }

        /* Added toggle password visibility styles */
        .password-container {
            position: relative;
        }

        .toggle-password {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: #666;
            cursor: pointer;
        }

        /* Added styles for address fields */
        #endereco-detalhes {
            margin-top: 15px;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 8px;
            border: 1px solid #eee;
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
                        <div class="password-container">
                            <input type="password" class="form-control" name="senha" placeholder="Senha" required>
                            <button type="button" class="toggle-password">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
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
                <form class="auth-form" method="POST" action="" id="cadastroForm" enctype="multipart/form-data">
                    <h2 class="animate__animated animate__fadeInDown">Criar nova conta</h2>
                    
                    <?php if(isset($erroCadastro)): ?>
                        <div class="alert alert-error animate__animated animate__shakeX"><?php echo $erroCadastro; ?></div>
                    <?php endif; ?>

                    <div class="form-row">
                        <div class="form-group animate__animated animate__fadeIn">
                            <input type="text" class="form-control" name="nome" placeholder="Nome Completo *" required>
                        </div>
                        
                        <div class="form-group animate__animated animate__fadeIn">
                            <input type="text" class="form-control" name="username" placeholder="Nome de Usuário *" required>
                            <small id="username-availability"></small>
                        </div>
                    </div>

                    <div class="form-group animate__animated animate__fadeIn">
                        <input type="email" class="form-control" name="email" placeholder="Email *" required>
                        <small id="email-availability"></small>
                    </div>

                    <div class="form-row">
                        <div class="form-group animate__animated animate__fadeIn">
                            <div class="password-container">
                                <input type="password" class="form-control" id="senha" name="senha" placeholder="Senha *" required>
                                <button type="button" class="toggle-password">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                            <div class="password-strength">
                                <div class="strength-bar"></div>
                                <small id="password-strength-text">Força da senha</small>
                            </div>
                        </div>
                        
                        <div class="form-group animate__animated animate__fadeIn">
                            <div class="password-container">
                                <input type="password" class="form-control" id="confirmar_senha" name="confirmar_senha" placeholder="Confirmar Senha *" required>
                                <button type="button" class="toggle-password">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                            <small id="password-match"></small>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group animate__animated animate__fadeIn">
                            <input type="text" class="form-control" name="apelido" placeholder="Apelido (Opcional)">
                        </div>
                        
                        <div class="form-group animate__animated animate__fadeIn">
                            <input type="date" class="form-control" name="data_nascimento" placeholder="Data de Nascimento">
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group animate__animated animate__fadeIn">
                            <select class="form-control" name="sexo">
                                <option value="">Selecione o sexo</option>
                                <option value="masculino">Masculino</option>
                                <option value="feminino">Feminino</option>
                                <option value="outro">Outro</option>
                            </select>
                        </div>
                        
                        <div class="form-group animate__animated animate__fadeIn">
                            <select class="form-control" name="cargo" required>
                                <option value="">Selecione o Cargo *</option>
                                <?php foreach($cargos as $valor => $texto): ?>
                                    <option value="<?php echo $valor; ?>"><?php echo $texto; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="form-group animate__animated animate__fadeIn">
                        <label for="foto_perfil">Foto de Perfil (Opcional)</label>
                        <input type="file" class="form-control" id="foto_perfil" name="foto_perfil" accept="image/*">
                        <small>Formatos aceitos: JPG, PNG, GIF (Max. 2MB)</small>
                    </div>

                    <!-- Select de País -->
                    <div class="form-group animate__animated animate__fadeIn">
                        <select class="form-control" name="pais" id="pais" required>
                            <option value="">Selecione o País *</option>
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

                    <!-- Endereço detalhado -->
                    <div id="endereco-detalhes" class="dynamic-select" style="display: none;">
                        <div class="form-row">
                            <div class="form-group">
                                <input type="text" class="form-control" name="rua" placeholder="Rua/Avenida (Opcional)">
                            </div>
                            
                            <div class="form-group">
                                <input type="text" class="form-control" name="numero_casa" placeholder="Número da Casa (Opcional)">
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <input type="text" class="form-control" name="quarterao" placeholder="Número do Quarterão (Opcional)">
                            </div>
                            
                            <div class="form-group">
                                <input type="text" class="form-control" name="numero_predial" placeholder="Número Predial/Flat (Opcional)">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <input type="text" class="form-control" name="andar" placeholder="Andar/Piso (Opcional)">
                        </div>
                    </div>

                    <div class="form-group terms animate__animated animate__fadeIn animate__delay-1s">
                        <input type="checkbox" id="termos" name="termos" required>
                        <label for="termos">Eu concordo com os <a href="#">Termos de Serviço</a> e <a href="#">Política de Privacidade</a></label>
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
    <script src="js/auth3.js"></script> <!-- Added missing JS file -->
    <script>
        // ... (keep all existing JavaScript) ...

        // Added password strength and validation from first snippet
        const passwordInput = document.getElementById('senha');
        if (passwordInput) {
            passwordInput.addEventListener('input', function() {
                const password = this.value;
                const strengthText = document.getElementById('password-strength-text');
                const strengthBar = document.querySelector('.strength-bar');
                
                let strength = 0;
                
                if (password.length >= 8) strength += 1;
                if (/[a-z]/.test(password) && /[A-Z]/.test(password)) strength += 1;
                if (/\d/.test(password)) strength += 1;
                if (/[^a-zA-Z0-9]/.test(password)) strength += 1;
                
                strengthBar.parentElement.className = `password-strength strength-${strength}`;
                
                switch(strength) {
                    case 0: strengthText.textContent = 'Muito fraca'; strengthText.style.color = 'red'; break;
                    case 1: strengthText.textContent = 'Fraca'; strengthText.style.color = 'orangered'; break;
                    case 2: strengthText.textContent = 'Moderada'; strengthText.style.color = 'orange'; break;
                    case 3: strengthText.textContent = 'Forte'; strengthText.style.color = 'green'; break;
                    case 4: strengthText.textContent = 'Muito forte'; strengthText.style.color = 'darkgreen'; break;
                }
            });
        }
        
        // Verificar correspondência de senhas
        const confirmPasswordInput = document.getElementById('confirmar_senha');
        if (confirmPasswordInput) {
            confirmPasswordInput.addEventListener('input', function() {
                const password = passwordInput.value;
                const confirmPassword = this.value;
                const matchText = document.getElementById('password-match');
                
                if (confirmPassword.length === 0) {
                    matchText.textContent = '';
                    return;
                }
                
                if (password === confirmPassword) {
                    matchText.textContent = 'Senhas coincidem';
                    matchText.style.color = 'green';
                } else {
                    matchText.textContent = 'Senhas não coincidem';
                    matchText.style.color = 'red';
                }
            });
        }

        // Verificar disponibilidade de username
        const usernameInput = document.querySelector('input[name="username"]');
        if (usernameInput) {
            usernameInput.addEventListener('blur', function() {
                const username = this.value.trim();
                if (username.length < 3) {
                    document.getElementById('username-availability').textContent = 'Mínimo 3 caracteres';
                    return;
                }
                
                // Simulação de verificação - substituir por chamada AJAX real
                setTimeout(() => {
                    const available = Math.random() > 0.5;
                    const availabilityEl = document.getElementById('username-availability');
                    availabilityEl.textContent = available ? 'Disponível' : 'Indisponível';
                    availabilityEl.style.color = available ? 'green' : 'red';
                }, 500);
            });
        }
        
        // Verificar disponibilidade de email
        const emailInput = document.querySelector('input[name="email"]');
        if (emailInput) {
            emailInput.addEventListener('blur', function() {
                const email = this.value.trim();
                if (!email.includes('@')) {
                    document.getElementById('email-availability').textContent = 'E-mail inválido';
                    return;
                }
                
                // Simulação de verificação - substituir por chamada AJAX real
                setTimeout(() => {
                    const available = Math.random() > 0.5;
                    const availabilityEl = document.getElementById('email-availability');
                    availabilityEl.textContent = available ? 'Disponível' : 'Indisponível';
                    availabilityEl.style.color = available ? 'green' : 'red';
                }, 500);
            });
        }
        
        // Mostrar/ocultar senha
        document.querySelectorAll('.toggle-password').forEach(button => {
            button.addEventListener('click', function() {
                const input = this.parentElement.querySelector('input');
                const icon = this.querySelector('i');
                
                if (input.type === 'password') {
                    input.type = 'text';
                    icon.classList.remove('fa-eye');
                    icon.classList.add('fa-eye-slash');
                } else {
                    input.type = 'password';
                    icon.classList.remove('fa-eye-slash');
                    icon.classList.add('fa-eye');
                }
            });
        });

        // ... (rest of the existing JavaScript) ...
  
                // Enhanced dynamic selects functionality from first snippet
        const distritosPorProvincia = <?php echo json_encode($distritosPorProvincia); ?>;
        const bairrosPorDistrito = <?php echo json_encode($bairrosPorDistrito); ?>;

        // Function to show distritos when a provincia is selected
        function mostrarDistritos(provincia) {
            const distritoSelect = document.getElementById('distrito');
            
            distritoSelect.innerHTML = '<option value="">Selecione o Distrito</option>';
            distritoSelect.disabled = false;
            
            if (!provincia) {
                distritoContainer.classList.remove('show');
                bairroContainer.innerHTML = '';
                bairroContainer.classList.remove('show');
                document.getElementById('endereco-detalhes').style.display = 'none';
                return;
            }
            
            distritoContainer.classList.add('show');
            
            if (distritosPorProvincia[provincia]) {
                distritosPorProvincia[provincia].forEach(distrito => {
                    const option = document.createElement('option');
                    option.value = distrito;
                    option.textContent = distrito;
                    distritoSelect.appendChild(option);
                });
            }
        }

        // Function to show bairros when a distrito is selected
        function mostrarBairros(distrito) {
            const bairroSelect = document.getElementById('bairro');
            
            bairroSelect.innerHTML = '<option value="">Selecione o Bairro</option>';
            
            if (!distrito) {
                bairroContainer.classList.remove('show');
                document.getElementById('endereco-detalhes').style.display = 'none';
                return;
            }
            
            bairroContainer.classList.add('show');
            bairroSelect.disabled = false;
            
            if (bairrosPorDistrito[distrito]) {
                bairrosPorDistrito[distrito].forEach(bairro => {
                    const option = document.createElement('option');
                    option.value = bairro;
                    option.textContent = bairro;
                    bairroSelect.appendChild(option);
                });
                
                // Show detailed address fields when a bairro is selected
                document.getElementById('endereco-detalhes').style.display = 'block';
            }
        }

        // Enhanced country select change handler
        paisSelect.addEventListener('change', function() {
            if (this.value === 'Moçambique') {
                provinciaContainer.classList.add('show');
                
                // Add event listeners for provincia radio buttons
                document.querySelectorAll('input[name="provincia"]').forEach(radio => {
                    radio.addEventListener('change', function() {
                        if (this.checked) {
                            mostrarDistritos(this.value);
                            
                            // Add event listener for distrito select
                            distritoSelect.addEventListener('change', function() {
                                mostrarBairros(this.value);
                            });
                        }
                    });
                });
            } else {
                provinciaContainer.classList.remove('show');
                distritoContainer.classList.remove('show');
                bairroContainer.classList.remove('show');
                distritoSelect.disabled = true;
                bairroSelect.disabled = true;
                document.getElementById('endereco-detalhes').style.display = 'none';
            }
        });

        // Initialize particles and form animations
        document.addEventListener('DOMContentLoaded', function() {
            createParticles();
            animateFormElements('.auth-form-container:first-child .auth-form > *');
            
            // Redimensionar partículas quando a janela for redimensionada
            window.addEventListener('resize', function() {
                document.getElementById('particles').innerHTML = '';
                createParticles();
            });

            // If there's a success message from registration, show login form
            <?php if(isset($sucessoCadastro)): ?>
                setTimeout(() => {
                    authContainer.classList.remove('active');
                    animateFormElements('.auth-form-container:first-child .auth-form > *');
                }, 3000);
            <?php endif; ?>
        });

        // Form validation before submission
        document.getElementById('cadastroForm').addEventListener('submit', function(e) {
            const password = document.getElementById('senha').value;
            const confirmPassword = document.getElementById('confirmar_senha').value;
            const termos = document.getElementById('termos');
            
            if (password !== confirmPassword) {
                e.preventDefault();
                alert('As senhas não coincidem!');
                return false;
            }
            
            if (!termos.checked) {
                e.preventDefault();
                alert('Você deve aceitar os termos e condições!');
                return false;
            }
            
            return true;
        });

  </script>
</body>
</html>