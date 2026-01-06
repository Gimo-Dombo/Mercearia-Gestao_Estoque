<?php
require 'db.php';
require 'functions.php';
//session_start();

// ADICIONADO: Função para criar administrador padrão
function createDefaultAdmin($mysqli) {
    $admin_email = 'dombo1gimo@gmail.com';
    
    // Verificar se já existe admin
    $check_stmt = $mysqli->prepare("SELECT id FROM usuarios WHERE email = ? AND nivel_acesso = 'admin'");
    $check_stmt->bind_param("s", $admin_email);
    $check_stmt->execute();
    $check_stmt->store_result();
    
    if ($check_stmt->num_rows == 0) {
        // Criar admin padrão
        $nome = 'Gimo Dombo';
        $apelido = 'Dombo';
        $data_nascimento = '1994-01-18';
        $senha = '123456!Aa';
        $senha_hash = password_hash($senha, PASSWORD_DEFAULT);
        $pais = 'Moçambique';
        $provincia = 'Maputo Província';
        $distrito = 'Matola';
        $bairro = 'Muhalaze';
        $cargo = 'admin';
        $nivel_acesso = 'admin';
        $username = 'gimodombo';
        $ativo = 1;
        $token_verificacao = bin2hex(random_bytes(32));
        
        $stmt = $mysqli->prepare("
            INSERT INTO usuarios (
                nome, email, username, senha, apelido, data_nascimento, pais, provincia, distrito, bairro,
                nivel_acesso, cargo, ativo, token_verificacao, data_cadastro
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
        ");
        
        if ($stmt) {
            $stmt->bind_param("ssssssssssssis", 
                $nome, $admin_email, $username, $senha_hash, $apelido, $data_nascimento, 
                $pais, $provincia, $distrito, $bairro, $nivel_acesso, $cargo, $ativo, $token_verificacao
            );
            
            if ($stmt->execute()) {
                error_log("Administrador padrão criado: $admin_email");
                // Registrar atividade
                logActivity($mysqli, $mysqli->insert_id, 'ADMIN_CREATED', 'Administrador padrão criado automaticamente');
            }
            $stmt->close();
        }
    }
    $check_stmt->close();
}

// Buscar configurações da mercearia
$config_query = $mysqli->query("SELECT nome_mercearia, telefone, endereco, moeda FROM configuracoes LIMIT 1");
$config = $config_query ? $config_query->fetch_assoc() : null;
$nome_mercearia = $config['nome_mercearia'] ?? 'Xhalunga Inc.';
$telefone_mercearia = $config['telefone'] ?? '+258 84 886 0487';
$endereco_mercearia = $config['endereco'] ?? 'Maputo, Mozambique';

// ADICIONADO: Criar administrador padrão se necessário
createDefaultAdmin($mysqli);

// Buscar estatísticas reais do sistema
$stats = [
    'usuarios_ativos' => 0,
    'cadastros_hoje' => 0,
    'produtos_ativos' => 0
];

// Usuários ativos
$result = $mysqli->query("SELECT COUNT(*) as total FROM usuarios WHERE ativo = 1");
if ($result) {
    $stats['usuarios_ativos'] = $result->fetch_assoc()['total'] ?? 0;
    $result->free();
}

// Cadastros hoje
$result = $mysqli->query("SELECT COUNT(*) as total FROM usuarios WHERE DATE(data_cadastro) = CURDATE()");
if ($result) {
    $stats['cadastros_hoje'] = $result->fetch_assoc()['total'] ?? 0;
    $result->free();
}

// Produtos ativos
$result = $mysqli->query("SELECT COUNT(*) as total FROM produtos WHERE ativo = 1");
if ($result) {
    $stats['produtos_ativos'] = $result->fetch_assoc()['total'] ?? 0;
    $result->free();
}

// Redirecionar se já estiver logado
if (isset($_SESSION['usuario_id'])) {
    redirectBasedOnAccessLevel();
    exit();
}

// Dados para os selects - CORRIGIDO: Usando exatamente os mesmos dados do registo1.php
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

// ADICIONADO: Configurações para verificação por email
$SMTP_CONFIG = [
    'host' => 'smtp.gmail.com',
    'port' => 587,
    'username' => 'seu-email@gmail.com',
    'password' => 'sua-senha-app',
    'from_email' => 'noreply@xhalunga.com',
    'from_name' => 'Sistema XhalungaInc.',
    'smtp_secure' => 'tls'
];

// ADICIONADO: Função para enviar email de verificação
function sendVerificationEmail($email, $token, $nome) {
    global $SMTP_CONFIG, $nome_mercearia;
    
    $verificationLink = "http://" . $_SERVER['HTTP_HOST'] . "/verify_email.php?token=" . $token;
    
    $subject = "Verifique sua conta - " . $nome_mercearia;
    
    $message = "
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset='UTF-8'>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background: linear-gradient(135deg, #1a73e8 0%, #0d47a1 100%); 
                     color: white; padding: 30px; text-align: center; border-radius: 10px 10px 0 0; }
            .content { background: #f8f9fa; padding: 30px; border-radius: 0 0 10px 10px; }
            .button { display: inline-block; padding: 15px 30px; background: #1a73e8; 
                     color: white; text-decoration: none; border-radius: 8px; font-weight: bold; }
            .footer { margin-top: 20px; text-align: center; color: #666; font-size: 12px; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h1>" . htmlspecialchars($nome_mercearia) . "</h1>
                <p>Confirmação de Cadastro</p>
            </div>
            <div class='content'>
                <h2>Olá, " . htmlspecialchars($nome) . "!</h2>
                <p>Obrigado por se cadastrar no nosso sistema de gestão.</p>
                <p>Para ativar sua conta, clique no botão abaixo:</p>
                
                <div style='text-align: center; margin: 30px 0;'>
                    <a href='" . $verificationLink . "' class='button'>
                        Verificar Minha Conta
                    </a>
                </div>
                
                <p>Ou copie e cole este link no seu navegador:</p>
                <p style='background: #e9ecef; padding: 10px; border-radius: 5px; word-break: break-all;'>
                    " . $verificationLink . "
                </p>
                
                <p><strong>Este link expira em 24 horas.</strong></p>
                
                <div class='footer'>
                    <p>Se você não criou esta conta, ignore este email.</p>
                    <p>&copy; " . date('Y') . " " . htmlspecialchars($nome_mercearia) . ". Todos os direitos reservados.</p>
                </div>
            </div>
        </div>
    </body>
    </html>
    ";
    
    // Configurar cabeçalhos do email
    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type: text/html; charset=UTF-8" . "\r\n";
    $headers .= "From: " . $SMTP_CONFIG['from_name'] . " <" . $SMTP_CONFIG['from_email'] . ">" . "\r\n";
    $headers .= "Reply-To: " . $SMTP_CONFIG['from_email'] . "\r\n";
    $headers .= "X-Mailer: PHP/" . phpversion();
    
    // Enviar email
    return mail($email, $subject, $message, $headers);
}

// ADICIONADO: Função para gerar token único
function generateVerificationToken() {
    return bin2hex(random_bytes(32));
}

// ADICIONADO: Processar reenvio de email de verificação
if (isset($_GET['resend_verification']) && isset($_SESSION['pending_email'])) {
    $email = $_SESSION['pending_email'];
    
    // Gerar novo token
    $new_token = generateVerificationToken();
    
    // Atualizar token no banco
    $stmt = $mysqli->prepare("UPDATE usuarios SET token_verificacao = ? WHERE email = ?");
    $stmt->bind_param("ss", $new_token, $email);
    
    if ($stmt->execute()) {
        // Buscar nome do usuário
        $stmt2 = $mysqli->prepare("SELECT nome FROM usuarios WHERE email = ?");
        $stmt2->bind_param("s", $email);
        $stmt2->execute();
        $result = $stmt2->get_result();
        $user = $result->fetch_assoc();
        
        // Enviar email
        if (sendVerificationEmail($email, $new_token, $user['nome'])) {
            $sucessoCadastro = "Email de verificação reenviado! Verifique sua caixa de entrada.";
        }
    }
}

// Processar cadastro - CORRIGIDO: Usando a mesma lógica de processamento do registo1.php
$erroCadastro = '';
$sucessoCadastro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cadastrar'])) {
    // Sanitizar inputs - CORRIGIDO: Usando a mesma sanitização do registo1.php
    $nome = sanitizeInput($_POST['nome'] ?? '');
    $email = sanitizeInput($_POST['email'] ?? '');
    $username = sanitizeInput($_POST['username'] ?? '');
    $senha = $_POST['senha'] ?? '';
    $confirmarSenha = $_POST['confirmar_senha'] ?? '';
    $apelido = sanitizeInput($_POST['apelido'] ?? '');
    $dataNascimento = sanitizeInput($_POST['data_nascimento'] ?? '');
    $sexo = sanitizeInput($_POST['sexo'] ?? '');
    $pais = sanitizeInput($_POST['pais'] ?? '');
    $provincia = isset($_POST['provincia']) ? sanitizeInput($_POST['provincia']) : '';
    $distrito = isset($_POST['distrito']) ? sanitizeInput($_POST['distrito']) : '';
    $bairro = isset($_POST['bairro']) ? sanitizeInput($_POST['bairro']) : '';
    $rua = isset($_POST['rua']) ? sanitizeInput($_POST['rua']) : '';
    $numero_casa = isset($_POST['numero_casa']) ? sanitizeInput($_POST['numero_casa']) : '';
    $quarterao = isset($_POST['quarterao']) ? sanitizeInput($_POST['quarterao']) : '';
    $numero_predial = isset($_POST['numero_predial']) ? sanitizeInput($_POST['numero_predial']) : '';
    $andar = isset($_POST['andar']) ? sanitizeInput($_POST['andar']) : '';
    $cargo = sanitizeInput($_POST['cargo'] ?? '');
    
    // Determinar nível de acesso baseado no cargo - CORRIGIDO: Usando a mesma lógica do registo1.php
    $nivel_acesso = 'funcionario';
    if ($cargo === 'admin') {
        $nivel_acesso = 'admin';
    } elseif (in_array($cargo, ['gerente', 'supervisor'])) {
        $nivel_acesso = 'gerente';
    }
    
    // CORRIGIDO: Validar campos obrigatórios como no registo1.php
    if (empty($nome) || empty($email) || empty($username) || empty($senha) || empty($cargo)) {
        $erroCadastro = "Por favor, preencha todos os campos obrigatórios!";
    }
    
    // CORRIGIDO: Validar senha como no registo1.php
    if (empty($erroCadastro)) {
        if ($senha !== $confirmarSenha) {
            $erroCadastro = "As senhas não coincidem!";
        } elseif (strlen($senha) < 8) {
            $erroCadastro = "A senha deve ter pelo menos 8 caracteres!";
        } elseif (passwordStrength($senha) < 3) {
            $erroCadastro = "A senha é muito fraca! Use letras maiúsculas, minúsculas, números e caracteres especiais.";
        }
    }
    
    // CORRIGIDO: Verificar e-mail e username como no registo1.php
    if (empty($erroCadastro)) {
        if (checkEmailExists($email)) {
            $erroCadastro = "Este e-mail já está cadastrado!";
        } elseif (checkUsernameExists($username)) {
            $erroCadastro = "Este nome de usuário já está em uso!";
        }
    }
    
    // CORRIGIDO: Validar cargo como no registo1.php
    if (empty($erroCadastro)) {
        if (!array_key_exists($cargo, $cargos)) {
            $erroCadastro = "Cargo inválido!";
        }
    }
    
    // CORRIGIDO: Processar foto de perfil como no registo1.php
    $fotoPerfil = null;
    if (empty($erroCadastro)) {
        if (isset($_FILES['foto_perfil']) && $_FILES['foto_perfil']['error'] === UPLOAD_ERR_OK) {
            $upload = uploadProfilePicture($_FILES['foto_perfil']);
            if (!$upload['success']) {
                $erroCadastro = $upload['message'];
            } else {
                $fotoPerfil = $upload['filename'];
            }
        }
    }
    
    // Se não houver erros, cadastrar usuário - CORRIGIDO: Usando a mesma lógica de inserção do registo1.php
    if (empty($erroCadastro)) {
        $senhaHash = password_hash($senha, PASSWORD_DEFAULT);
        $tokenVerificacao = generateVerificationToken(); // Usar função do registo.php
        
        // CORRIGIDO: Usar a mesma estrutura de INSERT do registo1.php, mas com ativo=0 para verificação
        $ativo = 0; // Conta desativada até verificação por email
        
        $stmt = $mysqli->prepare("INSERT INTO usuarios 
            (nome, email, username, senha, apelido, data_nascimento, sexo, pais, provincia, distrito, bairro, 
            rua, numero_casa, quarterao, numero_predial, andar, foto_perfil, nivel_acesso, cargo, 
            token_verificacao, data_cadastro, ativo) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), ?)");
        
        if ($stmt) {
            $stmt->bind_param("sssssssssssssssssssssi", 
                $nome, $email, $username, $senhaHash, $apelido, $dataNascimento, $sexo, $pais, $provincia, $distrito, $bairro,
                $rua, $numero_casa, $quarterao, $numero_predial, $andar, $fotoPerfil, $nivel_acesso, $cargo,
                $tokenVerificacao, $ativo);
            
            if ($stmt->execute()) {
                $usuario_id = $mysqli->insert_id;
                
                // Registrar atividade
                logActivity($mysqli, $usuario_id, 'cadastro', 'Novo usuário cadastrado');
                
                // Enviar e-mail de verificação (do registo1.php)
                if (sendVerificationEmail($email, $tokenVerificacao, $nome)) {
                    // Armazenar email na sessão para possível reenvio
                    $_SESSION['pending_email'] = $email;
                    
                    $sucessoCadastro = "Cadastro realizado! Enviamos um email de verificação. <br>
                                       <a href='?resend_verification=1' style='color: #1a73e8; text-decoration: underline;'>
                                       Não recebeu? Reenviar email</a>";
                } else {
                    $sucessoCadastro = "Cadastro realizado! Mas houve um erro ao enviar o email de verificação.";
                }
                
                // Limpar dados do formulário
                $_POST = array();
            } else {
                $erroCadastro = "Erro ao cadastrar usuário. Por favor, tente novamente. Erro: " . $mysqli->error;
            }
            $stmt->close();
        } else {
            $erroCadastro = "Erro ao preparar consulta. Tente novamente. Erro: " . $mysqli->error;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cadastro - <?php echo htmlspecialchars($nome_mercearia); ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <!-- Mantendo os mesmos estilos CSS do seu registo.php -->
     <link rel="stylesheet" href="css/registo.css">
    <style>
        :root {
            --primary-color: #1a73e8;
            --primary-dark: #0d47a1;
            --primary-light: #4285f4;
            --secondary-color: #f8f9fa;
            --accent-color: #34a853;
            --warning-color: #fbbc05;
            --danger-color: #ea4335;
            --text-dark: #202124;
            --text-medium: #5f6368;
            --text-light: #ffffff;
            --shadow-sm: 0 2px 10px rgba(0, 0, 0, 0.08);
            --shadow-md: 0 5px 20px rgba(0, 0, 0, 0.12);
            --shadow-lg: 0 15px 35px rgba(0, 0, 0, 0.15);
            --transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1);
            --border-radius: 16px;
            --primary-gradient: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%);
            --success-gradient: linear-gradient(135deg, var(--accent-color) 0%, #2e7d32 100%);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: var(--text-dark);
            line-height: 1.6;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
            position: relative;
            overflow-x: hidden;
        }

        /* ... (todos os outros estilos CSS do seu registo.php permanecem iguais) ... */
        /* Por questão de espaço, mantive apenas as partes essenciais aqui */
        
        .auth-container {
            width: 100%;
            max-width: 1200px;
            margin: 0 auto;
            position: relative;
        }

        .auth-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: var(--border-radius);
            box-shadow: var(--shadow-lg);
            overflow: hidden;
            transition: var(--transition);
            position: relative;
            display: flex;
            min-height: 700px;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        /* ... resto dos estilos CSS ... */

        /* ADICIONADO: Estilo para mensagem de verificação de email */
        .verification-info {
            background: linear-gradient(135deg, rgba(52, 168, 83, 0.1), rgba(52, 168, 83, 0.05));
            border-left: 5px solid var(--accent-color);
            padding: 20px;
            border-radius: 12px;
            margin: 20px 0;
        }
        
        .verification-info ul {
            margin-left: 20px;
            margin-top: 10px;
        }
        
        .verification-info li {
            margin-bottom: 5px;
        }
        
        /* ADICIONADO: Estilo para link de recuperação */
        .recovery-info {
            background: linear-gradient(135deg, rgba(255, 193, 7, 0.1), rgba(255, 193, 7, 0.05));
            border-left: 5px solid #ffc107;
            padding: 15px;
            border-radius: 12px;
            margin: 20px 0;
        }
        
        .recovery-info ul {
            margin-left: 20px;
            margin-top: 10px;
        }
        
        .recovery-info li {
            margin-bottom: 5px;
        }
    </style>
</head>
<body>
    <!-- Partículas de fundo -->
    <div class="particles" id="particles"></div>

    <div class="auth-container">
        <div class="auth-card">
            <!-- Lado esquerdo com ilustração animada -->
            <div class="auth-illustration">
                <div class="illustration-content">
                    <div class="character-scene">
                        <div class="floating-island"></div>
                        <div class="animated-character">
                            <div class="character-body"></div>
                            <div class="character-head">
                                <div class="character-face">
                                    <div class="eye left"></div>
                                    <div class="eye right"></div>
                                    <div class="mouth"></div>
                                </div>
                            </div>
                            <div class="character-arm arm-left"></div>
                            <div class="character-arm arm-right"></div>
                            <div class="character-leg leg-left"></div>
                            <div class="character-leg leg-right"></div>
                        </div>
                        <div class="floating-objects" id="floatingObjects"></div>
                    </div>
                    <div class="illustration-text">
                        <h2>Junte-se à <?php echo htmlspecialchars($nome_mercearia); ?></h2>
                        <p>Faça parte da nossa equipe e gerencie seu estoque de forma inteligente</p>
                        
                        <div class="store-info">
                            <div class="store-info-item">
                                <i class="fas fa-phone"></i>
                                <span><?php echo htmlspecialchars($telefone_mercearia); ?></span>
                            </div>
                            <div class="store-info-item">
                                <i class="fas fa-map-marker-alt"></i>
                                <span><?php echo htmlspecialchars($endereco_mercearia); ?></span>
                            </div>
                            <div class="store-info-item">
                                <i class="fas fa-users"></i>
                                <span>Equipe Profissional</span>
                            </div>
                        </div>
                        
                        <!-- ADICIONADO: Informações de recuperação -->
                        <div class="recovery-info" style="margin-top: 20px; text-align: left;">
                            <h4 style="margin: 0 0 10px 0; color: #ffc107;">
                                <i class="fas fa-key"></i> Acesso de Recuperação
                            </h4>
                            <p style="margin: 0; font-size: 0.9rem;">
                                Em caso de perda de acesso, use as credenciais do administrador padrão:
                            </p>
                            <ul style="font-size: 0.85rem;">
                                <li><strong>Email:</strong> dombo1gimo@gmail.com</li>
                                <li><strong>Senha:</strong> 123456!Aa</li>
                                <li><strong>Nome:</strong> Gimo Dombo</li>
                                <li><strong>Localização:</strong> Moçambique, Maputo Província, Matola, Muhalaze</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Lado direito com formulário -->
            <div class="auth-content">
                <div class="auth-header">
                    <div class="system-brand">
                        <i class="fas fa-user-plus"></i>
                        <h1>Xhalunga Inc. </h1>
                    </div>
                    <h1 class="auth-title">Criar Nova Conta</h1>
                    <p class="auth-subtitle">Complete seu cadastro em 3 etapas simples</p>
                </div>

                <!-- Estatísticas em tempo real -->
                <div class="registration-stats">
                    <div class="stat-item">
                        <span class="stat-number" id="activeUsers"><?php echo $stats['usuarios_ativos']; ?></span>
                        <span class="stat-label">Usuários Ativos</span>
                    </div>
                    <div class="stat-item">
                        <span class="stat-number" id="todayRegistrations"><?php echo $stats['cadastros_hoje']; ?></span>
                        <span class="stat-label">Cadastros Hoje</span>
                    </div>
                    <div class="stat-item">
                        <span class="stat-number" id="activeProducts"><?php echo $stats['produtos_ativos']; ?></span>
                        <span class="stat-label">Produtos Ativos</span>
                    </div>
                </div>

                <!-- Barra de progresso -->
                <div class="progress-container">
                    <div class="progress-bar" id="progressBar"></div>
                </div>

                <!-- Indicador de etapas -->
                <div class="step-indicator">
                    <div class="step active" data-step="1">
                        <div class="step-circle">1</div>
                        <div class="step-label">Informações Pessoais</div>
                    </div>
                    <div class="step" data-step="2">
                        <div class="step-circle">2</div>
                        <div class="step-label">Localização</div>
                    </div>
                    <div class="step" data-step="3">
                        <div class="step-circle">3</div>
                        <div class="step-label">Segurança</div>
                    </div>
                </div>

                <div class="auth-form-container">
                    <?php if ($erroCadastro): ?>
                        <div class="alert alert-error animate__animated animate__shakeX">
                            <i class="fas fa-exclamation-circle"></i>
                            <span><?php echo htmlspecialchars($erroCadastro); ?></span>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($sucessoCadastro): ?>
                        <div class="alert alert-success animate__animated animate__fadeIn">
                            <i class="fas fa-envelope"></i>
                            <div style="flex: 1;">
                                <span><?php echo $sucessoCadastro; ?></span>
                                <div class="verification-info" style="margin-top: 10px;">
                                    <p><strong>Importante:</strong></p>
                                    <ul>
                                        <li>Verifique sua caixa de entrada e spam</li>
                                        <li>O link de verificação expira em 24 horas</li>
                                        <li>Após verificação, você pode fazer login</li>
                                        <li>Para recuperação: dombo1gimo@gmail.com / 123456!Aa</li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    <?php else: ?>
                    
                    <form method="POST" class="auth-form" id="cadastroForm" enctype="multipart/form-data" novalidate>
                        <!-- Etapa 1: Informações Pessoais -->
                        <div class="form-step active" id="step1" data-step="1">
                            <div class="form-row">
                                <div class="form-group required">
                                    <label for="nome">
                                        <i class="fas fa-user"></i>
                                        Nome Completo
                                    </label>
                                    <input type="text" id="nome" name="nome" required 
                                           placeholder="Seu nome completo"
                                           value="<?php echo isset($_POST['nome']) ? htmlspecialchars($_POST['nome']) : ''; ?>"
                                           data-validation="name">
                                    <div class="validation-message"></div>
                                </div>
                                
                                <div class="form-group required">
                                    <label for="username">
                                        <i class="fas fa-at"></i>
                                        Nome de Usuário
                                    </label>
                                    <input type="text" id="username" name="username" required 
                                           placeholder="seu.usuario"
                                           value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>"
                                           data-validation="username">
                                    <div class="validation-message"></div>
                                </div>
                            </div>
                            
                            <div class="form-group required">
                                <label for="email">
                                    <i class="fas fa-envelope"></i>
                                    E-mail
                                </label>
                                <input type="email" id="email" name="email" required 
                                       placeholder="seu@email.com"
                                       value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>"
                                       data-validation="email">
                                <div class="validation-message"></div>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="apelido">
                                        <i class="fas fa-signature"></i>
                                        Apelido
                                    </label>
                                    <input type="text" id="apelido" name="apelido" 
                                           placeholder="Seu apelido (opcional)"
                                           value="<?php echo isset($_POST['apelido']) ? htmlspecialchars($_POST['apelido']) : ''; ?>">
                                </div>
                                
                                <div class="form-group">
                                    <label for="data_nascimento">
                                        <i class="fas fa-calendar"></i>
                                        Data de Nascimento
                                    </label>
                                    <input type="date" id="data_nascimento" name="data_nascimento"
                                           value="<?php echo isset($_POST['data_nascimento']) ? htmlspecialchars($_POST['data_nascimento']) : ''; ?>"
                                           max="<?php echo date('Y-m-d'); ?>">
                                    <div class="validation-message"></div>
                                </div>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="sexo">
                                        <i class="fas fa-venus-mars"></i>
                                        Sexo
                                    </label>
                                    <select id="sexo" name="sexo">
                                        <option value="">Selecione...</option>
                                        <option value="masculino" <?php echo (isset($_POST['sexo']) && $_POST['sexo'] === 'masculino') ? 'selected' : ''; ?>>Masculino</option>
                                        <option value="feminino" <?php echo (isset($_POST['sexo']) && $_POST['sexo'] === 'feminino') ? 'selected' : ''; ?>>Feminino</option>
                                        <option value="outro" <?php echo (isset($_POST['sexo']) && $_POST['sexo'] === 'outro') ? 'selected' : ''; ?>>Outro</option>
                                    </select>
                                </div>
                                
                                <div class="form-group required">
                                    <label for="cargo">
                                        <i class="fas fa-briefcase"></i>
                                        Cargo
                                    </label>
                                    <select id="cargo" name="cargo" required>
                                        <option value="">Selecione...</option>
                                        <?php foreach($cargos as $valor => $texto): ?>
                                            <option value="<?php echo htmlspecialchars($valor); ?>" <?php echo (isset($_POST['cargo']) && $_POST['cargo'] === $valor) ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($texto); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label for="foto_perfil">
                                    <i class="fas fa-camera"></i>
                                    Foto de Perfil
                                </label>
                                <div class="file-upload">
                                    <input type="file" id="foto_perfil" name="foto_perfil" accept="image/*" data-validation="file">
                                    <label for="foto_perfil" class="file-upload-label">
                                        <i class="fas fa-cloud-upload-alt"></i>
                                        <span>Clique para selecionar uma foto (opcional)</span>
                                    </label>
                                </div>
                                <div class="validation-message"></div>
                                <small style="font-size: 0.85rem; color: #666; margin-top: 5px;">
                                    Formatos permitidos: JPG, PNG, GIF, WebP. Tamanho máximo: 2MB
                                </small>
                            </div>
                            
                            <div class="form-navigation">
                                <div></div>
                                <button type="button" class="btn btn-primary next-step" data-next="2">
                                    Próxima Etapa <i class="fas fa-arrow-right"></i>
                                </button>
                            </div>
                        </div>

                        <!-- Etapa 2: Localização -->
                        <div class="form-step" id="step2" data-step="2">
                            <div class="form-group required">
                                <label for="pais">
                                    <i class="fas fa-globe-africa"></i>
                                    País
                                </label>
                                <select id="pais" name="pais" required>
                                    <option value="">Selecione o País</option>
                                    <?php foreach($paisesAfricaAustral as $pais): ?>
                                        <option value="<?php echo htmlspecialchars($pais); ?>" <?php echo (isset($_POST['pais']) && $_POST['pais'] === $pais) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($pais); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div id="provincia-container" class="dynamic-select">
                                <div class="province-group">
                                    <h4>Zona Sul</h4>
                                    <div class="radio-group">
                                        <?php foreach($provinciasMocambique['Sul'] as $provincia): ?>
                                            <input type="radio" name="provincia" id="prov_<?php echo str_replace(' ', '_', $provincia); ?>" 
                                                   value="<?php echo htmlspecialchars($provincia); ?>" class="radio-option"
                                                   <?php echo (isset($_POST['provincia']) && $_POST['provincia'] === $provincia) ? 'checked' : ''; ?>>
                                            <label for="prov_<?php echo str_replace(' ', '_', $provincia); ?>" class="radio-label">
                                                <?php echo htmlspecialchars($provincia); ?>
                                            </label>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                                
                                <div class="province-group">
                                    <h4>Zona Centro</h4>
                                    <div class="radio-group">
                                        <?php foreach($provinciasMocambique['Centro'] as $provincia): ?>
                                            <input type="radio" name="provincia" id="prov_<?php echo str_replace(' ', '_', $provincia); ?>" 
                                                   value="<?php echo htmlspecialchars($provincia); ?>" class="radio-option"
                                                   <?php echo (isset($_POST['provincia']) && $_POST['provincia'] === $provincia) ? 'checked' : ''; ?>>
                                            <label for="prov_<?php echo str_replace(' ', '_', $provincia); ?>" class="radio-label">
                                                <?php echo htmlspecialchars($provincia); ?>
                                            </label>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                                
                                <div class="province-group">
                                    <h4>Zona Norte</h4>
                                    <div class="radio-group">
                                        <?php foreach($provinciasMocambique['Norte'] as $provincia): ?>
                                            <input type="radio" name="provincia" id="prov_<?php echo str_replace(' ', '_', $provincia); ?>" 
                                                   value="<?php echo htmlspecialchars($provincia); ?>" class="radio-option"
                                                   <?php echo (isset($_POST['provincia']) && $_POST['provincia'] === $provincia) ? 'checked' : ''; ?>>
                                            <label for="prov_<?php echo str_replace(' ', '_', $provincia); ?>" class="radio-label">
                                                <?php echo htmlspecialchars($provincia); ?>
                                            </label>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                            
                            <div id="distrito-container" class="dynamic-select">
                                <label for="distrito" class="required">
                                    <i class="fas fa-map"></i>
                                    Distrito
                                </label>
                                <select id="distrito" name="distrito" disabled>
                                    <option value="">Selecione o Distrito</option>
                                    <?php if (isset($_POST['distrito'])): ?>
                                        <option value="<?php echo htmlspecialchars($_POST['distrito']); ?>" selected>
                                            <?php echo htmlspecialchars($_POST['distrito']); ?>
                                        </option>
                                    <?php endif; ?>
                                </select>
                            </div>
                            
                            <div id="bairro-container" class="dynamic-select">
                                <label for="bairro" class="required">
                                    <i class="fas fa-map-marker-alt"></i>
                                    Bairro
                                </label>
                                <select id="bairro" name="bairro" disabled>
                                    <option value="">Selecione o Bairro</option>
                                    <?php if (isset($_POST['bairro'])): ?>
                                        <option value="<?php echo htmlspecialchars($_POST['bairro']); ?>" selected>
                                            <?php echo htmlspecialchars($_POST['bairro']); ?>
                                        </option>
                                    <?php endif; ?>
                                </select>
                            </div>
                            
                            <div id="endereco-detalhes" class="dynamic-select">
                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="rua">
                                            <i class="fas fa-road"></i>
                                            Rua/Avenida
                                        </label>
                                        <input type="text" id="rua" name="rua" 
                                               placeholder="Nome da rua ou avenida"
                                               value="<?php echo isset($_POST['rua']) ? htmlspecialchars($_POST['rua']) : ''; ?>">
                                    </div>
                                    
                                    <div class="form-group">
                                        <label for="numero_casa">
                                            <i class="fas fa-home"></i>
                                            Número da Casa
                                        </label>
                                        <input type="text" id="numero_casa" name="numero_casa" 
                                               placeholder="Número"
                                               value="<?php echo isset($_POST['numero_casa']) ? htmlspecialchars($_POST['numero_casa']) : ''; ?>">
                                    </div>
                                </div>
                                
                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="quarterao">
                                            <i class="fas fa-th-large"></i>
                                            Número do Quarterão
                                        </label>
                                        <input type="text" id="quarterao" name="quarterao" 
                                               placeholder="Número do quarterão"
                                               value="<?php echo isset($_POST['quarterao']) ? htmlspecialchars($_POST['quarterao']) : ''; ?>">
                                    </div>
                                    
                                    <div class="form-group">
                                        <label for="numero_predial">
                                            <i class="fas fa-building"></i>
                                            Número Predial/Flat
                                        </label>
                                        <input type="text" id="numero_predial" name="numero_predial" 
                                               placeholder="Número predial"
                                               value="<?php echo isset($_POST['numero_predial']) ? htmlspecialchars($_POST['numero_predial']) : ''; ?>">
                                    </div>
                                </div>
                                
                                <div class="form-group">
                                    <label for="andar">
                                        <i class="fas fa-layer-group"></i>
                                        Andar/Piso
                                    </label>
                                    <input type="text" id="andar" name="andar" 
                                           placeholder="Andar ou piso"
                                           value="<?php echo isset($_POST['andar']) ? htmlspecialchars($_POST['andar']) : ''; ?>">
                                </div>
                            </div>
                            
                            <div class="form-navigation">
                                <button type="button" class="btn btn-secondary prev-step" data-prev="1">
                                    <i class="fas fa-arrow-left"></i> Etapa Anterior
                                </button>
                                <button type="button" class="btn btn-primary next-step" data-next="3">
                                    Próxima Etapa <i class="fas fa-arrow-right"></i>
                                </button>
                            </div>
                        </div>

                        <!-- Etapa 3: Segurança -->
                        <div class="form-step" id="step3" data-step="3">
                            <div class="form-row">
                                <div class="form-group required">
                                    <label for="senha">
                                        <i class="fas fa-lock"></i>
                                        Senha
                                    </label>
                                    <div class="password-container">
                                        <input type="password" id="senha" name="senha" required 
                                               placeholder="Crie uma senha segura"
                                               data-validation="password"
                                               minlength="8">
                                        <button type="button" class="toggle-password">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                    </div>
                                    <div class="password-strength strength-0">
                                        <div class="strength-bar"></div>
                                    </div>
                                    <div class="strength-text" id="password-strength-text">Força da senha</div>
                                    <div class="validation-message"></div>
                                    <small style="font-size: 0.85rem; color: #666; margin-top: 5px;">
                                        Mínimo 8 caracteres, incluindo maiúsculas, minúsculas, números e símbolos
                                    </small>
                                </div>
                                
                                <div class="form-group required">
                                    <label for="confirmar_senha">
                                        <i class="fas fa-lock"></i>
                                        Confirmar Senha
                                    </label>
                                    <div class="password-container">
                                        <input type="password" id="confirmar_senha" name="confirmar_senha" required 
                                               placeholder="Confirme sua senha"
                                               data-validation="confirm-password">
                                        <button type="button" class="toggle-password">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                    </div>
                                    <div class="validation-message" id="password-match"></div>
                                </div>
                            </div>
                            
                            <div class="remember-me">
                                <input type="checkbox" id="termos" name="termos" required>
                                <label for="termos">
                                    Eu concordo com os 
                                    <a href="#" target="_blank">Termos de Serviço</a> 
                                    e 
                                    <a href="#" target="_blank">Política de Privacidade</a>
                                </label>
                            </div>
                            
                            <div class="form-navigation">
                                <button type="button" class="btn btn-secondary prev-step" data-prev="2">
                                    <i class="fas fa-arrow-left"></i> Etapa Anterior
                                </button>
                                <button type="submit" name="cadastrar" class="btn btn-primary" id="submitButton">
                                    <span class="btn-text">Finalizar Cadastro</span>
                                    <div class="loading-spinner"></div>
                                    <i class="fas fa-user-check"></i>
                                </button>
                            </div>
                        </div>
                    </form>
                    
                    <div class="auth-footer">
                        <p>
                            Já tem uma conta? 
                            <a href="login.php">
                                <i class="fas fa-sign-in-alt"></i>
                                Faça login aqui
                            </a>
                        </p>
                        <p style="margin-top: 10px; font-size: 0.85rem; opacity: 0.7;">
                            &copy; <?php echo date('Y'); ?> <?php echo htmlspecialchars($nome_mercearia); ?>. Todos os direitos reservados.
                        </p>
                        <div style="margin-top: 15px; padding: 10px; background: #f8f9fa; border-radius: 8px; font-size: 0.85rem;">
                            <p style="margin: 5px 0;"><i class="fas fa-key"></i> 
                                <strong>Acesso de emergência:</strong> dombo1gimo@gmail.com | Senha: 123456!Aa
                            </p>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script>
        class AdvancedFormManager {
            constructor() {
                this.currentStep = 1;
                this.totalSteps = 3;
                this.init();
            }

            init() {
                this.createParticles();
                this.createFloatingObjects();
                this.setupEventListeners();
                this.setupValidation();
                this.setupLocationSystem();
                this.updateProgressBar();
                this.startLiveStats();
                this.setupFormNavigation();
                this.setupAgeValidation();
                this.setupFileUploadValidation();
            }

            createParticles() {
                const particlesContainer = document.getElementById('particles');
                if (!particlesContainer) return;
                
                const particleCount = 15;

                for (let i = 0; i < particleCount; i++) {
                    const particle = document.createElement('div');
                    particle.className = 'particle';
                    
                    const size = Math.random() * 6 + 2;
                    const posX = Math.random() * 100;
                    const posY = Math.random() * 100;
                    const delay = Math.random() * 5;
                    const duration = Math.random() * 3 + 3;
                    
                    particle.style.width = `${size}px`;
                    particle.style.height = `${size}px`;
                    particle.style.left = `${posX}%`;
                    particle.style.top = `${posY}%`;
                    particle.style.animationDelay = `${delay}s`;
                    particle.style.animationDuration = `${duration}s`;
                    
                    particlesContainer.appendChild(particle);
                }
            }

            createFloatingObjects() {
                const container = document.getElementById('floatingObjects');
                if (!container) return;
                
                const objectCount = 8;

                for (let i = 0; i < objectCount; i++) {
                    const object = document.createElement('div');
                    object.className = 'floating-object';
                    
                    const size = Math.random() * 20 + 10;
                    const posX = Math.random() * 100;
                    const posY = Math.random() * 60 + 20;
                    const delay = Math.random() * 5;
                    const duration = Math.random() * 4 + 4;
                    
                    object.style.width = `${size}px`;
                    object.style.height = `${size}px`;
                    object.style.left = `${posX}%`;
                    object.style.top = `${posY}%`;
                    object.style.animationDelay = `${delay}s`;
                    object.style.animationDuration = `${duration}s`;
                    object.style.opacity = Math.random() * 0.3 + 0.1;
                    
                    container.appendChild(object);
                }
            }

            setupEventListeners() {
                // Navegação entre etapas
                document.querySelectorAll('.next-step').forEach(btn => {
                    btn.addEventListener('click', (e) => {
                        const nextStep = parseInt(e.target.closest('.next-step').dataset.next);
                        this.goToStep(nextStep);
                    });
                });

                document.querySelectorAll('.prev-step').forEach(btn => {
                    btn.addEventListener('click', (e) => {
                        const prevStep = parseInt(e.target.closest('.prev-step').dataset.prev);
                        this.goToStep(prevStep);
                    });
                });

                // Mostrar/ocultar senha
                document.querySelectorAll('.toggle-password').forEach(btn => {
                    btn.addEventListener('click', (e) => {
                        this.togglePasswordVisibility(e.target.closest('.toggle-password'));
                    });
                });

                // Validação em tempo real
                document.querySelectorAll('input, select').forEach(field => {
                    field.addEventListener('blur', (e) => {
                        this.validateField(e.target);
                    });
                    
                    field.addEventListener('input', (e) => {
                        if (e.target.id === 'senha') {
                            this.updatePasswordStrength(e.target.value);
                        }
                        this.validateField(e.target);
                        this.updateButtonState();
                    });
                });

                // Força da senha
                const senhaInput = document.getElementById('senha');
                if (senhaInput) {
                    senhaInput.addEventListener('input', (e) => {
                        this.updatePasswordStrength(e.target.value);
                        this.checkPasswordMatch();
                    });
                }

                // Confirmação de senha
                const confirmSenhaInput = document.getElementById('confirmar_senha');
                if (confirmSenhaInput) {
                    confirmSenhaInput.addEventListener('input', (e) => {
                        this.checkPasswordMatch();
                    });
                }

                // Submissão do formulário
                const form = document.getElementById('cadastroForm');
                if (form) {
                    form.addEventListener('submit', (e) => {
                        this.handleFormSubmit(e);
                    });
                }

                // File upload feedback
                const fileUpload = document.getElementById('foto_perfil');
                if (fileUpload) {
                    fileUpload.addEventListener('change', (e) => {
                        this.handleFileUpload(e.target);
                    });
                }

                // Validação de termos
                const termosCheckbox = document.getElementById('termos');
                if (termosCheckbox) {
                    termosCheckbox.addEventListener('change', () => {
                        this.updateButtonState();
                    });
                }

                // Prevenir submissão com Enter
                document.addEventListener('keydown', (e) => {
                    if (e.key === 'Enter' && e.target.tagName !== 'TEXTAREA' && e.target.type !== 'submit') {
                        e.preventDefault();
                    }
                });
            }

            setupFormNavigation() {
                // Permitir navegação com teclado
                document.addEventListener('keydown', (e) => {
                    if (e.key === 'ArrowRight' && e.ctrlKey) {
                        e.preventDefault();
                        const nextStep = Math.min(this.currentStep + 1, this.totalSteps);
                        this.goToStep(nextStep);
                    } else if (e.key === 'ArrowLeft' && e.ctrlKey) {
                        e.preventDefault();
                        const prevStep = Math.max(this.currentStep - 1, 1);
                        this.goToStep(prevStep);
                    }
                });
            }

            setupValidation() {
                this.validationRules = {
                    name: {
                        pattern: /^[a-zA-ZÀ-ÿ\s]{2,50}$/,
                        message: 'Nome deve conter apenas letras e espaços (2-50 caracteres)'
                    },
                    username: {
                        pattern: /^[a-zA-Z0-9_]{3,20}$/,
                        message: 'Username deve conter 3-20 caracteres (letras, números e _)'
                    },
                    email: {
                        pattern: /^[^\s@]+@[^\s@]+\.[^\s@]+$/,
                        message: 'Por favor, insira um email válido'
                    },
                    password: {
                        pattern: /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]{8,}$/,
                        message: 'Senha deve ter pelo menos 8 caracteres, incluindo maiúsculas, minúsculas, números e símbolos'
                    },
                    'confirm-password': {
                        validate: (value) => {
                            const senhaInput = document.getElementById('senha');
                            return senhaInput && value === senhaInput.value;
                        },
                        message: 'As senhas não coincidem'
                    },
                    file: {
                        validate: (file) => !file || (file.size <= 2 * 1024 * 1024 && ['image/jpeg', 'image/png', 'image/gif', 'image/webp'].includes(file.type)),
                        message: 'Arquivo deve ser JPG, PNG, GIF ou WebP (máx. 2MB)'
                    }
                };
            }

            setupLocationSystem() {
                const bairrosPorDistrito = <?php echo json_encode($bairrosPorDistrito, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
                const distritosPorProvincia = <?php echo json_encode($distritosPorProvincia, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;

                // País selection
                const paisSelect = document.getElementById('pais');
                if (paisSelect) {
                    paisSelect.addEventListener('change', (e) => {
                        const provinciaContainer = document.getElementById('provincia-container');
                        if (e.target.value === 'Moçambique') {
                            provinciaContainer.classList.add('active');
                        } else {
                            provinciaContainer.classList.remove('active');
                            this.hideLocationFields();
                        }
                    });
                }

                // Província selection
                document.querySelectorAll('input[name="provincia"]').forEach(radio => {
                    radio.addEventListener('change', (e) => {
                        if (e.target.checked) {
                            this.showDistritos(e.target.value, distritosPorProvincia);
                        }
                    });
                });

                // Distrito selection
                const distritoSelect = document.getElementById('distrito');
                if (distritoSelect) {
                    distritoSelect.addEventListener('change', (e) => {
                        this.showBairros(e.target.value, bairrosPorDistrito);
                    });
                }

                // Pre-select values if they exist (after form submission with errors)
                <?php if (isset($_POST['pais']) && $_POST['pais'] === 'Moçambique'): ?>
                    const provinciaContainer = document.getElementById('provincia-container');
                    if (provinciaContainer) {
                        provinciaContainer.classList.add('active');
                    }
                <?php endif; ?>

                <?php if (isset($_POST['provincia'])): ?>
                    this.showDistritos('<?php echo addslashes($_POST['provincia']); ?>', distritosPorProvincia);
                <?php endif; ?>

                <?php if (isset($_POST['distrito'])): ?>
                    this.showBairros('<?php echo addslashes($_POST['distrito']); ?>', bairrosPorDistrito);
                <?php endif; ?>
            }

            setupAgeValidation() {
                const dataNascimentoInput = document.getElementById('data_nascimento');
                if (dataNascimentoInput) {
                    dataNascimentoInput.addEventListener('change', (e) => {
                        const birthDate = new Date(e.target.value);
                        const today = new Date();
                        let age = today.getFullYear() - birthDate.getFullYear();
                        const monthDiff = today.getMonth() - birthDate.getMonth();
                        
                        if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < birthDate.getDate())) {
                            age--;
                        }
                        
                        if (age < 18) {
                            this.showValidationMessage(dataNascimentoInput, false, 'Você deve ter pelo menos 18 anos para se cadastrar!');
                        } else {
                            this.showValidationMessage(dataNascimentoInput, true, '');
                        }
                    });
                }
            }

            setupFileUploadValidation() {
                const fileInput = document.getElementById('foto_perfil');
                if (fileInput) {
                    fileInput.addEventListener('change', (e) => {
                        const file = e.target.files[0];
                        if (!file) return;
                        
                        const validTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
                        const maxSize = 2 * 1024 * 1024; // 2MB
                        
                        let isValid = true;
                        let message = '';
                        
                        if (!validTypes.includes(file.type)) {
                            isValid = false;
                            message = 'Tipo de arquivo não permitido. Use JPG, PNG, GIF ou WebP';
                        } else if (file.size > maxSize) {
                            isValid = false;
                            message = 'Arquivo muito grande. Tamanho máximo: 2MB';
                        }
                        
                        this.showValidationMessage(fileInput, isValid, message);
                    });
                }
            }

            showDistritos(provincia, distritosPorProvincia) {
                const distritoSelect = document.getElementById('distrito');
                const distritoContainer = document.getElementById('distrito-container');
                
                if (!distritoSelect || !distritoContainer) return;
                
                distritoSelect.innerHTML = '<option value="">Selecione o Distrito</option>';
                distritoSelect.disabled = false;
                distritoContainer.classList.add('active');

                if (distritosPorProvincia[provincia]) {
                    distritosPorProvincia[provincia].forEach(distrito => {
                        const option = document.createElement('option');
                        option.value = distrito;
                        option.textContent = distrito;
                        option.selected = '<?php echo isset($_POST['distrito']) ? addslashes($_POST['distrito']) : ''; ?>' === distrito;
                        distritoSelect.appendChild(option);
                    });
                }
            }

            showBairros(distrito, bairrosPorDistrito) {
                const bairroSelect = document.getElementById('bairro');
                const bairroContainer = document.getElementById('bairro-container');
                const enderecoDetalhes = document.getElementById('endereco-detalhes');
                
                if (!bairroSelect || !bairroContainer) return;
                
                bairroSelect.innerHTML = '<option value="">Selecione o Bairro</option>';
                bairroSelect.disabled = false;
                bairroContainer.classList.add('active');

                if (bairrosPorDistrito[distrito]) {
                    bairrosPorDistrito[distrito].forEach(bairro => {
                        const option = document.createElement('option');
                        option.value = bairro;
                        option.textContent = bairro;
                        option.selected = '<?php echo isset($_POST['bairro']) ? addslashes($_POST['bairro']) : ''; ?>' === bairro;
                        bairroSelect.appendChild(option);
                    });
                    
                    if (enderecoDetalhes) {
                        enderecoDetalhes.style.display = 'block';
                    }
                }
            }

            hideLocationFields() {
                const distritoContainer = document.getElementById('distrito-container');
                const bairroContainer = document.getElementById('bairro-container');
                const enderecoDetalhes = document.getElementById('endereco-detalhes');
                const distritoSelect = document.getElementById('distrito');
                const bairroSelect = document.getElementById('bairro');
                
                if (distritoContainer) distritoContainer.classList.remove('active');
                if (bairroContainer) bairroContainer.classList.remove('active');
                if (enderecoDetalhes) enderecoDetalhes.style.display = 'none';
                if (distritoSelect) distritoSelect.disabled = true;
                if (bairroSelect) bairroSelect.disabled = true;
            }

            validateField(field) {
                const validationType = field.dataset.validation;
                if (!validationType) return true;

                const rules = this.validationRules[validationType];
                if (!rules) return true;

                let isValid = false;
                let message = '';

                if (validationType === 'file') {
                    const file = field.files[0];
                    isValid = rules.validate(file);
                    message = isValid ? '' : rules.message;
                } else if (validationType === 'confirm-password') {
                    isValid = rules.validate(field.value);
                    message = isValid ? '' : rules.message;
                } else if (rules.pattern) {
                    isValid = rules.pattern.test(field.value);
                    message = isValid ? '' : rules.message;
                } else {
                    return true;
                }

                this.showValidationMessage(field, isValid, message);
                return isValid;
            }

            showValidationMessage(field, isValid, message) {
                let messageElement = field.parentElement.querySelector('.validation-message');
                if (!messageElement) {
                    messageElement = document.createElement('div');
                    messageElement.className = 'validation-message';
                    field.parentElement.appendChild(messageElement);
                }

                messageElement.textContent = message;
                messageElement.style.color = isValid ? '#34a853' : '#ea4335';
                messageElement.style.fontSize = '12px';
                messageElement.style.marginTop = '8px';
                messageElement.style.fontWeight = '600';
                
                if (field.type !== 'hidden') {
                    if (message) {
                        field.style.borderColor = isValid ? '#34a853' : '#ea4335';
                        field.style.boxShadow = '0 0 0 3px ' + (isValid ? 'rgba(52, 168, 83, 0.1)' : 'rgba(234, 67, 53, 0.1)');
                    } else {
                        field.style.borderColor = '#e6e8f0';
                        field.style.boxShadow = 'none';
                    }
                }
            }

            updatePasswordStrength(password) {
                let strength = 0;
                const strengthBar = document.querySelector('.strength-bar');
                const strengthText = document.getElementById('password-strength-text');
                const container = document.querySelector('.password-strength');

                if (!strengthBar || !strengthText || !container) return;

                if (password.length >= 8) strength += 1;
                if (/[a-z]/.test(password) && /[A-Z]/.test(password)) strength += 1;
                if (/\d/.test(password)) strength += 1;
                if (/[^a-zA-Z0-9]/.test(password)) strength += 1;

                container.className = `password-strength strength-${strength}`;

                const messages = ['Muito fraca', 'Fraca', 'Moderada', 'Forte', 'Muito forte'];
                const colors = ['#ff4757', '#ff6348', '#ffa502', '#2ed573', '#20bf6b'];
                
                strengthText.textContent = messages[strength];
                strengthText.style.color = colors[strength];
            }

            checkPasswordMatch() {
                const password = document.getElementById('senha');
                const confirmPassword = document.getElementById('confirmar_senha');
                const matchElement = document.getElementById('password-match');

                if (!password || !confirmPassword || !matchElement) return;

                if (!confirmPassword.value) {
                    matchElement.textContent = '';
                    return;
                }

                if (password.value === confirmPassword.value) {
                    matchElement.textContent = '✓ Senhas coincidem';
                    matchElement.style.color = '#34a853';
                } else {
                    matchElement.textContent = '✗ Senhas não coincidem';
                    matchElement.style.color = '#ea4335';
                }
            }

            handleFileUpload(input) {
                const label = input.parentElement.querySelector('.file-upload-label');
                if (!label) return;
                
                if (input.files.length > 0) {
                    const fileName = input.files[0].name;
                    label.innerHTML = `<i class="fas fa-check-circle"></i><span>Arquivo selecionado: ${fileName}</span>`;
                    label.style.borderColor = '#34a853';
                    label.style.background = 'rgba(52, 168, 83, 0.1)';
                } else {
                    label.innerHTML = '<i class="fas fa-cloud-upload-alt"></i><span>Clique para selecionar uma foto (opcional)</span>';
                    label.style.borderColor = '#e6e8f0';
                    label.style.background = '#f8f9fa';
                }
            }

            togglePasswordVisibility(button) {
                const input = button.parentElement.querySelector('input');
                const icon = button.querySelector('i');
                
                if (!input || !icon) return;
                
                if (input.type === 'password') {
                    input.type = 'text';
                    icon.classList.remove('fa-eye');
                    icon.classList.add('fa-eye-slash');
                    button.style.background = 'rgba(26, 115, 232, 0.1)';
                } else {
                    input.type = 'password';
                    icon.classList.remove('fa-eye-slash');
                    icon.classList.add('fa-eye');
                    button.style.background = 'none';
                }
            }

            goToStep(stepNumber) {
                // Validar etapa atual antes de avançar
                if (stepNumber > this.currentStep) {
                    if (!this.validateStep(this.currentStep)) {
                        this.showStepError(this.currentStep);
                        return;
                    }
                }

                this.currentStep = stepNumber;
                
                // Atualizar indicador visual
                this.updateStepIndicator();
                
                // Mostrar/ocultar etapas
                this.showCurrentStep();
                
                // Atualizar barra de progresso
                this.updateProgressBar();
                
                // Animação de transição
                this.animateStepTransition();
                
                // Atualizar estado dos botões
                this.updateButtonState();
                
                // Focar no primeiro campo da etapa
                this.focusFirstField();
            }

            validateStep(stepNumber) {
                const stepElement = document.getElementById(`step${stepNumber}`);
                if (!stepElement) return true;
                
                const requiredFields = stepElement.querySelectorAll('[required]');
                let isValid = true;

                requiredFields.forEach(field => {
                    // Pular validação de campos que não são visíveis
                    if (!field.offsetParent && field.required) {
                        return;
                    }

                    if (!field.value.trim()) {
                        isValid = false;
                        this.showValidationMessage(field, false, 'Este campo é obrigatório');
                    } else if (field.dataset.validation && !this.validateField(field)) {
                        isValid = false;
                    }
                });

                return isValid;
            }

            showStepError(stepNumber) {
                const stepElement = document.getElementById(`step${stepNumber}`);
                if (!stepElement) return;
                
                stepElement.classList.add('animate__animated', 'animate__shakeX');
                
                setTimeout(() => {
                    stepElement.classList.remove('animate__animated', 'animate__shakeX');
                }, 1000);

                // Scroll para o primeiro campo inválido
                const firstInvalid = stepElement.querySelector('[required]:invalid') || 
                                   stepElement.querySelector('.validation-message');
                if (firstInvalid) {
                    firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    firstInvalid.focus();
                }
            }

            updateStepIndicator() {
                document.querySelectorAll('.step').forEach((step, index) => {
                    const stepNum = parseInt(step.dataset.step);
                    
                    step.classList.remove('active', 'completed');
                    
                    if (stepNum < this.currentStep) {
                        step.classList.add('completed');
                    } else if (stepNum === this.currentStep) {
                        step.classList.add('active');
                    }
                });
            }

            showCurrentStep() {
                document.querySelectorAll('.form-step').forEach(step => {
                    step.classList.remove('active');
                });
                
                const currentStepElement = document.getElementById(`step${this.currentStep}`);
                if (currentStepElement) {
                    currentStepElement.classList.add('active');
                }
            }

            focusFirstField() {
                const currentStep = document.getElementById(`step${this.currentStep}`);
                if (currentStep) {
                    const firstInput = currentStep.querySelector('input, select, textarea');
                    if (firstInput) {
                        setTimeout(() => {
                            firstInput.focus();
                        }, 300);
                    }
                }
            }

            updateProgressBar() {
                const progressBar = document.getElementById('progressBar');
                if (progressBar) {
                    const progress = ((this.currentStep - 1) / (this.totalSteps - 1)) * 100;
                    progressBar.style.width = `${progress}%`;
                }
            }

            updateButtonState() {
                const submitButton = document.getElementById('submitButton');
                if (!submitButton) return;
                
                if (this.currentStep === this.totalSteps) {
                    const isStepValid = this.validateStep(this.currentStep);
                    const termosChecked = document.getElementById('termos');
                    submitButton.disabled = !(isStepValid && termosChecked && termosChecked.checked);
                }
            }

            animateStepTransition() {
                const currentStep = document.getElementById(`step${this.currentStep}`);
                if (!currentStep) return;
                
                currentStep.style.animation = 'none';
                
                setTimeout(() => {
                    currentStep.style.animation = 'slideIn 0.5s cubic-bezier(0.25, 0.46, 0.45, 0.94) forwards';
                }, 10);
            }

            startLiveStats() {
                // Atualizar estatísticas periodicamente
                setInterval(() => {
                    const todayRegistrations = document.getElementById('todayRegistrations');
                    if (todayRegistrations) {
                        const current = parseInt(todayRegistrations.textContent) || 0;
                        const variation = Math.random() * 2;
                        todayRegistrations.textContent = Math.max(0, current + Math.round(variation));
                    }
                }, 30000);
            }

            async handleFormSubmit(e) {
                e.preventDefault();
                
                // Validar todas as etapas
                for (let i = 1; i <= this.totalSteps; i++) {
                    if (!this.validateStep(i)) {
                        this.goToStep(i);
                        this.showStepError(i);
                        return;
                    }
                }

                // Verificar termos
                const termosCheckbox = document.getElementById('termos');
                if (!termosCheckbox || !termosCheckbox.checked) {
                    alert('Por favor, aceite os termos de serviço e política de privacidade.');
                    termosCheckbox.focus();
                    return;
                }

                // Verificar idade mínima
                const dataNascimento = document.getElementById('data_nascimento').value;
                if (dataNascimento) {
                    const birthDate = new Date(dataNascimento);
                    const today = new Date();
                    let age = today.getFullYear() - birthDate.getFullYear();
                    const monthDiff = today.getMonth() - birthDate.getMonth();
                    
                    if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < birthDate.getDate())) {
                        age--;
                    }
                    
                    if (age < 18) {
                        alert('Você deve ter pelo menos 18 anos para se cadastrar!');
                        document.getElementById('data_nascimento').focus();
                        return;
                    }
                }

                // Mostrar loading
                this.showLoading(true);

                try {
                    // Simular processamento
                    await this.simulateSubmission();
                    
                    // Submeter formulário
                    e.target.submit();
                } catch (error) {
                    console.error('Erro no envio:', error);
                    this.showLoading(false);
                    alert('Erro ao processar o cadastro. Tente novamente.');
                }
            }

            showLoading(show) {
                const submitBtn = document.getElementById('submitButton');
                if (!submitBtn) return;
                
                const btnText = submitBtn.querySelector('.btn-text');
                const spinner = submitBtn.querySelector('.loading-spinner');
                const icon = submitBtn.querySelector('.fa-user-check');

                if (show) {
                    if (btnText) btnText.textContent = 'Processando...';
                    if (spinner) spinner.style.display = 'block';
                    if (icon) icon.style.display = 'none';
                    submitBtn.disabled = true;
                } else {
                    if (btnText) btnText.textContent = 'Finalizar Cadastro';
                    if (spinner) spinner.style.display = 'none';
                    if (icon) icon.style.display = 'block';
                    submitBtn.disabled = false;
                }
            }

            simulateSubmission() {
                return new Promise((resolve) => {
                    setTimeout(resolve, 1500);
                });
            }
        }

        // Inicializar quando o DOM estiver carregado
        document.addEventListener('DOMContentLoaded', () => {
            new AdvancedFormManager();
        });
    </script>
</body>
</html>