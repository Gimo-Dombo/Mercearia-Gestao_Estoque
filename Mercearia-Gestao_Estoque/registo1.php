<?php
require 'db.php';
require 'functions.php';
//session_start();

// Redirecionar se já estiver logado
if (isset($_SESSION['usuario_id'])) {
    redirectBasedOnAccessLevel();
    exit();
}

// Dados para os selects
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

$cargos = [
    'admin' => 'Administrador',
    'gerente' => 'Gerente',
    'supervisor' => 'Supervisor',
    'funcionario' => 'Funcionário',
    'auxiliar' => 'Auxiliar'
];

// Processar cadastro
$erroCadastro = '';
$sucessoCadastro = '';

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
    
    // Validar cargo
    if (!array_key_exists($cargo, $cargos)) {
        $erroCadastro = "Cargo inválido!";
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
        
        $stmt->bind_param("ssssssssssssssssssss", 
            $nome, $email, $username, $senhaHash, $apelido, $dataNascimento, $sexo, $pais, $provincia, $distrito, $bairro,
            $rua, $numero_casa, $quarterao, $numero_predial, $andar, $fotoPerfil, $nivel_acesso, $cargo,
            $tokenVerificacao);
        
        if ($stmt->execute()) {
            // Registrar atividade
            logActivity($mysqli, $mysqli->insert_id, 'cadastro', 'Novo usuário cadastrado');
            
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
    <title>Cadastro - Sistema</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="css/auth1.css">
    <link rel="stylesheet" href="css/index1.css">
    <link rel="stylesheet" href="css/mobile1.css">
    <style>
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

        #endereco-detalhes {
            margin-top: 15px;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 8px;
            border: 1px solid #eee;
        }

        .dynamic-select {
            display: none;
            margin-top: 15px;
        }

        .dynamic-select.active {
            display: block;
        }

        .province-group {
            margin-bottom: 15px;
        }

        .province-group h4 {
            margin-bottom: 8px;
            color: #333;
        }

        .radio-group {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }

        .radio-option {
            display: none;
        }

        .radio-label {
            padding: 8px 15px;
            background: #f0f0f0;
            border-radius: 5px;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .radio-option:checked + .radio-label {
            background: #007bff;
            color: white;
        }
    </style>
</head>
<body>
    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-image">
                <img src="assets/register-image.svg" alt="Cadastro">
            </div>
            
            <div class="auth-form-container">
                <h1 class="auth-title">Criar nova conta</h1>
                
                <?php if ($erroCadastro): ?>
                    <div class="alert alert-error animate__animated animate__shakeX">
                        <?php echo $erroCadastro; ?>
                    </div>
                <?php endif; ?>
                
                <?php if ($sucessoCadastro): ?>
                    <div class="alert alert-success animate__animated animate__fadeIn">
                        <?php echo $sucessoCadastro; ?>
                    </div>
                <?php else: ?>
                
                <form method="POST" class="auth-form" enctype="multipart/form-data" id="cadastroForm">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="nome">Nome Completo *</label>
                            <input type="text" id="nome" name="nome" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="username">Nome de Usuário *</label>
                            <input type="text" id="username" name="username" required>
                            <small id="username-availability"></small>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="email">E-mail *</label>
                        <input type="email" id="email" name="email" required>
                        <small id="email-availability"></small>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="senha">Senha *</label>
                            <div class="password-container">
                                <input type="password" id="senha" name="senha" required>
                                <button type="button" class="toggle-password">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                            <div class="password-strength">
                                <div class="strength-bar"></div>
                                <small id="password-strength-text">Força da senha</small>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="confirmar_senha">Confirmar Senha *</label>
                            <div class="password-container">
                                <input type="password" id="confirmar_senha" name="confirmar_senha" required>
                                <button type="button" class="toggle-password">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                            <small id="password-match"></small>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="apelido">Apelido (Opcional)</label>
                            <input type="text" id="apelido" name="apelido">
                        </div>
                        
                        <div class="form-group">
                            <label for="data_nascimento">Data de Nascimento</label>
                            <input type="date" id="data_nascimento" name="data_nascimento">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="sexo">Sexo</label>
                            <select id="sexo" name="sexo">
                                <option value="">Selecione...</option>
                                <option value="masculino">Masculino</option>
                                <option value="feminino">Feminino</option>
                                <option value="outro">Outro</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="cargo">Cargo *</label>
                            <select id="cargo" name="cargo" required>
                                <option value="">Selecione...</option>
                                <?php foreach($cargos as $valor => $texto): ?>
                                    <option value="<?php echo $valor; ?>"><?php echo $texto; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="foto_perfil">Foto de Perfil (Opcional)</label>
                        <input type="file" id="foto_perfil" name="foto_perfil" accept="image/*">
                        <small>Formatos aceitos: JPG, PNG, GIF (Max. 2MB)</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="pais">País *</label>
                        <select id="pais" name="pais" required>
                            <option value="">Selecione o País</option>
                            <?php foreach($paisesAfricaAustral as $pais): ?>
                                <option value="<?php echo $pais; ?>"><?php echo $pais; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div id="provincia-container" class="dynamic-select">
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
                    
                    <div id="distrito-container" class="dynamic-select">
                        <label for="distrito">Distrito *</label>
                        <select id="distrito" name="distrito" disabled>
                            <option value="">Selecione o Distrito</option>
                        </select>
                    </div>
                    
                    <div id="bairro-container" class="dynamic-select">
                        <label for="bairro">Bairro *</label>
                        <select id="bairro" name="bairro" disabled>
                            <option value="">Selecione o Bairro</option>
                        </select>
                    </div>
                    
                    <div id="endereco-detalhes" class="dynamic-select">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="rua">Rua/Avenida (Opcional)</label>
                                <input type="text" id="rua" name="rua">
                            </div>
                            
                            <div class="form-group">
                                <label for="numero_casa">Número da Casa (Opcional)</label>
                                <input type="text" id="numero_casa" name="numero_casa">
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="quarterao">Número do Quarterão (Opcional)</label>
                                <input type="text" id="quarterao" name="quarterao">
                            </div>
                            
                            <div class="form-group">
                                <label for="numero_predial">Número Predial/Flat (Opcional)</label>
                                <input type="text" id="numero_predial" name="numero_predial">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="andar">Andar/Piso (Opcional)</label>
                            <input type="text" id="andar" name="andar">
                        </div>
                    </div>
                    
                    <div class="form-group terms">
                        <input type="checkbox" id="termos" name="termos" required>
                        <label for="termos">Eu concordo com os <a href="#">Termos de Serviço</a> e <a href="#">Política de Privacidade</a></label>
                    </div>
                    
                    <button type="submit" name="cadastrar" class="btn btn-primary">Cadastrar</button>
                    
                    <div class="auth-footer">
                        Já tem uma conta? <a href="login.php">Faça login</a>
                    </div>
                </form>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Objeto com todos os bairros por distrito
            const bairrosPorDistrito = <?php echo json_encode($bairrosPorDistrito); ?>;
            const distritosPorProvincia = <?php echo json_encode($distritosPorProvincia); ?>;

            // Elementos DOM
            const paisSelect = document.getElementById('pais');
            const provinciaContainer = document.getElementById('provincia-container');
            const distritoContainer = document.getElementById('distrito-container');
            const distritoSelect = document.getElementById('distrito');
            const bairroContainer = document.getElementById('bairro-container');
            const bairroSelect = document.getElementById('bairro');
            const enderecoDetalhes = document.getElementById('endereco-detalhes');

            // Função para mostrar distritos
            function mostrarDistritos(provincia) {
                distritoSelect.innerHTML = '<option value="">Selecione o Distrito</option>';
                distritoSelect.disabled = false;
                
                if (!provincia) {
                    distritoContainer.classList.remove('active');
                    bairroContainer.innerHTML = '';
                    bairroContainer.classList.remove('active');
                    enderecoDetalhes.style.display = 'none';
                    return;
                }
                
                distritoContainer.classList.add('active');
                
                if (distritosPorProvincia[provincia]) {
                    distritosPorProvincia[provincia].forEach(distrito => {
                        const option = document.createElement('option');
                        option.value = distrito;
                        option.textContent = distrito;
                        distritoSelect.appendChild(option);
                    });
                }
            }

            // Função para mostrar bairros
            function mostrarBairros(distrito) {
                bairroSelect.innerHTML = '<option value="">Selecione o Bairro</option>';
                bairroSelect.disabled = false;
                
                if (!distrito) {
                    bairroContainer.classList.remove('active');
                    enderecoDetalhes.style.display = 'none';
                    return;
                }
                
                bairroContainer.classList.add('active');
                
                if (bairrosPorDistrito[distrito]) {
                    bairrosPorDistrito[distrito].forEach(bairro => {
                        const option = document.createElement('option');
                        option.value = bairro;
                        option.textContent = bairro;
                        bairroSelect.appendChild(option);
                    });
                    
                    enderecoDetalhes.style.display = 'block';
                }
            }

            // Event listener para país
            paisSelect.addEventListener('change', function() {
                if (this.value === 'Moçambique') {
                    provinciaContainer.classList.add('active');
                } else {
                    provinciaContainer.classList.remove('active');
                    distritoContainer.classList.remove('active');
                    bairroContainer.classList.remove('active');
                    distritoSelect.disabled = true;
                    bairroSelect.disabled = true;
                    enderecoDetalhes.style.display = 'none';
                }
            });

            // Event listeners para províncias (radio buttons)
            document.querySelectorAll('input[name="provincia"]').forEach(radio => {
                radio.addEventListener('change', function() {
                    if (this.checked) {
                        mostrarDistritos(this.value);
                    }
                });
            });

            // Event listener para distrito
            distritoSelect.addEventListener('change', function() {
                mostrarBairros(this.value);
            });

            // Verificar disponibilidade de username
            const usernameInput = document.getElementById('username');
            if (usernameInput) {
                usernameInput.addEventListener('blur', function() {
                    const username = this.value.trim();
                    if (username.length < 3) {
                        document.getElementById('username-availability').textContent = 'Mínimo 3 caracteres';
                        return;
                    }
                    
                    // AJAX para verificar disponibilidade
                    fetch('check_username.php?username=' + encodeURIComponent(username))
                        .then(response => response.json())
                        .then(data => {
                            const availabilityEl = document.getElementById('username-availability');
                            availabilityEl.textContent = data.available ? 'Disponível' : 'Indisponível';
                            availabilityEl.style.color = data.available ? 'green' : 'red';
                        })
                        .catch(error => {
                            console.error('Erro:', error);
                        });
                });
            }
            
            // Verificar disponibilidade de email
            const emailInput = document.getElementById('email');
            if (emailInput) {
                emailInput.addEventListener('blur', function() {
                    const email = this.value.trim();
                    if (!email.includes('@')) {
                        document.getElementById('email-availability').textContent = 'E-mail inválido';
                        return;
                    }
                    
                    // AJAX para verificar disponibilidade
                    fetch('check_email.php?email=' + encodeURIComponent(email))
                        .then(response => response.json())
                        .then(data => {
                            const availabilityEl = document.getElementById('email-availability');
                            availabilityEl.textContent = data.available ? 'Disponível' : 'Indisponível';
                            availabilityEl.style.color = data.available ? 'green' : 'red';
                        })
                        .catch(error => {
                            console.error('Erro:', error);
                        });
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
            
            // Validar força da senha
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
            
                      // Validação do formulário
            document.getElementById('cadastroForm').addEventListener('submit', function(e) {
                const password = document.getElementById('senha').value;
                const confirmPassword = document.getElementById('confirmar_senha').value;
                const pais = document.getElementById('pais').value;
                const provincia = document.querySelector('input[name="provincia"]:checked');
                const distrito = document.getElementById('distrito');
                const bairro = document.getElementById('bairro');
                const termos = document.getElementById('termos').checked;
                
                let isValid = true;
                let errorMessage = '';
                
                // Verificar se as senhas coincidem
                if (password !== confirmPassword) {
                    isValid = false;
                    errorMessage = 'As senhas não coincidem!';
                }
                
                // Verificar força da senha
                if (password.length < 8) {
                    isValid = false;
                    errorMessage = 'A senha deve ter pelo menos 8 caracteres!';
                }
                
                // Verificar se o país é Moçambique e se os campos de endereço estão preenchidos
                if (pais === 'Moçambique') {
                    if (!provincia) {
                        isValid = false;
                        errorMessage = 'Por favor, selecione uma província!';
                    } else if (!distrito.value) {
                        isValid = false;
                        errorMessage = 'Por favor, selecione um distrito!';
                    } else if (!bairro.value) {
                        isValid = false;
                        errorMessage = 'Por favor, selecione um bairro!';
                    }
                }
                
                // Verificar termos
                if (!termos) {
                    isValid = false;
                    errorMessage = 'Você deve aceitar os termos de serviço!';
                }
                
                // Se não for válido, prevenir envio e mostrar mensagem
                if (!isValid) {
                    e.preventDefault();
                    alert(errorMessage);
                }
            });
        });
    </script>
</body>
</html>