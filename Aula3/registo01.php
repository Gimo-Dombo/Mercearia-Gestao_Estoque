<?php
require 'db.php';
require 'functions.php';
session_start();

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
    <title>Cadastro - Sistema</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="css/auth1.css">
    <link rel="stylesheet" href="css/index1.css">
    <link rel="stylesheet" href="css/mobile1.css">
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
                
                <form method="POST" class="auth-form" enctype="multipart/form-data">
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
                        <!-- Províncias serão carregadas via JavaScript quando Moçambique for selecionado -->
                    </div>
                    
                    <div id="distrito-container" class="dynamic-select">
                        <!-- Distritos serão carregados via JavaScript quando uma província for selecionada -->
                    </div>
                    
                    <div id="bairro-container" class="dynamic-select">
                        <!-- Bairros serão carregados via JavaScript quando um distrito for selecionado -->
                    </div>
                    
                    <div id="endereco-detalhes" class="dynamic-select" style="display: none;">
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
                        Já tem uma conta? <a href="login01.php">Faça login</a>
                    </div>
                </form>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="js/auth2a.js"></script>
</body>
</html>