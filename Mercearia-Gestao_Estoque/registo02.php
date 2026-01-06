<?php
require 'db.php';
require 'functions.php';
session_start();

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
    <title>Cadastro - StockPro</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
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

        /* Partículas de fundo */
        .particles {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            z-index: -1;
        }

        .particle {
            position: absolute;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            animation: float 6s ease-in-out infinite;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            50% { transform: translateY(-20px) rotate(180deg); }
        }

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

        .auth-card::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: linear-gradient(45deg, transparent, rgba(255, 255, 255, 0.1), transparent);
            transform: rotate(45deg);
            animation: shine 3s infinite;
        }

        @keyframes shine {
            0% { transform: rotate(45deg) translateX(-100%); }
            100% { transform: rotate(45deg) translateX(100%); }
        }

        .auth-illustration {
            flex: 1;
            background: var(--primary-gradient);
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 40px;
            position: relative;
            overflow: hidden;
        }

        .illustration-content {
            position: relative;
            z-index: 2;
            text-align: center;
            width: 100%;
        }

        .character-scene {
            position: relative;
            width: 300px;
            height: 250px;
            margin: 0 auto 40px;
            perspective: 1000px;
        }

        .floating-island {
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 200px;
            height: 80px;
            background: linear-gradient(135deg, #8BC34A, #4CAF50);
            border-radius: 50% 50% 10% 10%;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
            animation: island-float 4s ease-in-out infinite;
        }

        @keyframes island-float {
            0%, 100% { transform: translateX(-50%) translateY(0px); }
            50% { transform: translateX(-50%) translateY(-10px); }
        }

        .animated-character {
            position: absolute;
            bottom: 60px;
            left: 50%;
            transform: translateX(-50%);
            width: 80px;
            height: 120px;
        }

        .character-body {
            width: 60px;
            height: 80px;
            background: linear-gradient(135deg, #FF6B6B, #EE5A24);
            border-radius: 40% 40% 30% 30%;
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            animation: body-bounce 2s ease-in-out infinite;
        }

        @keyframes body-bounce {
            0%, 100% { transform: translateX(-50%) scaleY(1); }
            50% { transform: translateX(-50%) scaleY(0.95); }
        }

        .character-head {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, #FF9FF3, #F368E0);
            border-radius: 50%;
            position: absolute;
            bottom: 70px;
            left: 50%;
            transform: translateX(-50%);
            animation: head-tilt 3s ease-in-out infinite;
        }

        @keyframes head-tilt {
            0%, 100% { transform: translateX(-50%) rotate(0deg); }
            25% { transform: translateX(-50%) rotate(5deg); }
            75% { transform: translateX(-50%) rotate(-5deg); }
        }

        .character-face {
            position: absolute;
            top: 15px;
            left: 50%;
            transform: translateX(-50%);
        }

        .eye {
            width: 8px;
            height: 8px;
            background: #2C3A47;
            border-radius: 50%;
            position: absolute;
            top: 0;
            animation: blink 4s infinite;
        }

        @keyframes blink {
            0%, 45%, 55%, 100% { transform: scaleY(1); }
            50% { transform: scaleY(0.1); }
        }

        .eye.left { left: -10px; }
        .eye.right { right: -10px; }

        .mouth {
            width: 20px;
            height: 8px;
            background: #2C3A47;
            border-radius: 0 0 10px 10px;
            position: absolute;
            top: 15px;
            left: 50%;
            transform: translateX(-50%);
            animation: talk 2s infinite;
        }

        @keyframes talk {
            0%, 50%, 100% { height: 8px; }
            25%, 75% { height: 4px; }
        }

        .character-arm {
            width: 8px;
            height: 40px;
            background: #FF9FF3;
            border-radius: 4px;
            position: absolute;
            top: 30px;
            animation: arm-wave 2s ease-in-out infinite;
        }

        .arm-left {
            left: -5px;
            transform-origin: top center;
        }

        .arm-right {
            right: -5px;
            transform-origin: top center;
            animation-delay: -1s;
        }

        @keyframes arm-wave {
            0%, 100% { transform: rotate(-20deg); }
            50% { transform: rotate(40deg); }
        }

        .character-leg {
            width: 10px;
            height: 50px;
            background: #FF9FF3;
            border-radius: 5px;
            position: absolute;
            bottom: -30px;
            animation: leg-walk 1s ease-in-out infinite;
        }

        .leg-left {
            left: 15px;
            transform-origin: top center;
        }

        .leg-right {
            right: 15px;
            transform-origin: top center;
            animation-delay: -0.5s;
        }

        @keyframes leg-walk {
            0%, 100% { transform: rotate(-15deg); }
            50% { transform: rotate(15deg); }
        }

        .floating-objects {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
        }

        .floating-object {
            position: absolute;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 50%;
            animation: float-object 8s ease-in-out infinite;
        }

        @keyframes float-object {
            0%, 100% { transform: translate(0, 0) rotate(0deg); }
            25% { transform: translate(20px, -20px) rotate(90deg); }
            50% { transform: translate(0, -40px) rotate(180deg); }
            75% { transform: translate(-20px, -20px) rotate(270deg); }
        }

        .illustration-text {
            text-align: center;
            color: white;
            z-index: 2;
            position: relative;
        }

        .illustration-text h2 {
            font-size: 2rem;
            margin-bottom: 15px;
            font-weight: 700;
            text-shadow: 0 2px 10px rgba(0, 0, 0, 0.3);
        }

        .illustration-text p {
            opacity: 0.9;
            font-size: 1.1rem;
            line-height: 1.6;
        }

        .auth-content {
            flex: 1.2;
            display: flex;
            flex-direction: column;
            background: white;
        }

        .auth-header {
            background: white;
            color: var(--text-dark);
            padding: 30px;
            text-align: center;
            border-bottom: 1px solid rgba(0, 0, 0, 0.1);
        }

        .system-brand {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 15px;
            margin-bottom: 20px;
        }

        .system-brand i {
            font-size: 2.5rem;
            color: var(--primary-color);
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.1); }
        }

        .system-brand h1 {
            font-size: 2rem;
            color: var(--primary-dark);
            font-weight: 800;
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .auth-title {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 10px;
            color: var(--text-dark);
        }

        .auth-subtitle {
            font-size: 1.1rem;
            color: var(--text-medium);
            font-weight: 400;
        }

        .step-indicator {
            display: flex;
            justify-content: center;
            margin: 30px;
            padding: 0 30px;
            position: relative;
        }

        .step {
            display: flex;
            flex-direction: column;
            align-items: center;
            position: relative;
            flex: 1;
            z-index: 2;
        }

        .step:not(:last-child)::after {
            content: '';
            position: absolute;
            top: 20px;
            left: 60%;
            width: 80%;
            height: 3px;
            background: #e6e8f0;
            z-index: 1;
            transition: var(--transition);
        }

        .step.active:not(:last-child)::after {
            background: var(--primary-color);
        }

        .step.completed:not(:last-child)::after {
            background: var(--accent-color);
        }

        .step-circle {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: #e6e8f0;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            color: var(--text-medium);
            margin-bottom: 12px;
            z-index: 2;
            transition: all 0.4s cubic-bezier(0.68, -0.55, 0.265, 1.55);
            border: 3px solid transparent;
            position: relative;
            overflow: hidden;
        }

        .step.active .step-circle {
            background: var(--primary-color);
            color: white;
            border-color: var(--primary-light);
            transform: scale(1.1);
            box-shadow: 0 5px 15px rgba(26, 115, 232, 0.4);
        }

        .step.completed .step-circle {
            background: var(--accent-color);
            color: white;
            border-color: #4CAF50;
            transform: scale(1.1);
            box-shadow: 0 5px 15px rgba(52, 168, 83, 0.4);
        }

        .step.completed .step-circle::before {
            content: '✓';
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            font-size: 1.2rem;
        }

        .step-label {
            font-size: 0.9rem;
            color: var(--text-medium);
            text-align: center;
            font-weight: 500;
            transition: var(--transition);
        }

        .step.active .step-label {
            color: var(--primary-color);
            font-weight: 600;
        }

        .step.completed .step-label {
            color: var(--accent-color);
            font-weight: 600;
        }

        .auth-form-container {
            padding: 0 40px 40px;
            flex: 1;
            overflow-y: auto;
            max-height: 500px;
        }

        .form-step {
            display: none;
            animation: slideIn 0.5s cubic-bezier(0.25, 0.46, 0.45, 0.94) forwards;
        }

        @keyframes slideIn {
            from { 
                opacity: 0;
                transform: translateX(30px);
            }
            to { 
                opacity: 1;
                transform: translateX(0);
            }
        }

        .form-step.active {
            display: block;
        }

        .alert {
            padding: 16px 20px;
            border-radius: 12px;
            margin-bottom: 25px;
            font-size: 0.95rem;
            display: flex;
            align-items: center;
            gap: 15px;
            animation: slideInDown 0.5s ease-out;
            border-left: 5px solid;
            box-shadow: var(--shadow-sm);
        }

        @keyframes slideInDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .alert-error {
            background: linear-gradient(135deg, rgba(234, 67, 53, 0.1), rgba(234, 67, 53, 0.05));
            color: var(--danger-color);
            border-left-color: var(--danger-color);
        }

        .alert-success {
            background: linear-gradient(135deg, rgba(52, 168, 83, 0.1), rgba(52, 168, 83, 0.05));
            color: var(--accent-color);
            border-left-color: var(--accent-color);
        }

        .alert i {
            font-size: 1.3rem;
        }

        .auth-form {
            display: flex;
            flex-direction: column;
            gap: 25px;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 10px;
            position: relative;
        }

        .form-group label {
            font-weight: 600;
            color: var(--text-dark);
            font-size: 0.95rem;
            transition: var(--transition);
        }

        .form-group input,
        .form-group select {
            padding: 18px 20px;
            border: 2px solid #e6e8f0;
            border-radius: 12px;
            font-size: 1rem;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            background: #fafbfc;
            font-family: inherit;
        }

        .form-group input:focus,
        .form-group select:focus {
            border-color: var(--primary-color);
            background: white;
            outline: none;
            box-shadow: 0 0 0 4px rgba(26, 115, 232, 0.1);
            transform: translateY(-2px);
        }

        .form-group input:valid {
            border-color: #34a853;
        }

        .password-container {
            position: relative;
        }

        .toggle-password {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: var(--text-medium);
            cursor: pointer;
            transition: var(--transition);
            padding: 8px;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .toggle-password:hover {
            background: rgba(0, 0, 0, 0.05);
            color: var(--primary-color);
        }

        .password-strength {
            margin-top: 8px;
            height: 6px;
            background: #eee;
            border-radius: 3px;
            overflow: hidden;
            position: relative;
        }

        .strength-bar {
            height: 100%;
            width: 0;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            border-radius: 3px;
        }

        .strength-0 .strength-bar { width: 20%; background: #ff4757; }
        .strength-1 .strength-bar { width: 40%; background: #ff6348; }
        .strength-2 .strength-bar { width: 60%; background: #ffa502; }
        .strength-3 .strength-bar { width: 80%; background: #2ed573; }
        .strength-4 .strength-bar { width: 100%; background: #20bf6b; }

        .strength-text {
            font-size: 0.8rem;
            margin-top: 5px;
            font-weight: 500;
        }

        .remember-me {
            display: flex;
            align-items: center;
            gap: 12px;
            margin: 10px 0;
        }

        .remember-me input[type="checkbox"] {
            appearance: none;
            -webkit-appearance: none;
            width: 22px;
            height: 22px;
            border: 2px solid #dadce0;
            border-radius: 6px;
            cursor: pointer;
            position: relative;
            transition: var(--transition);
        }

        .remember-me input[type="checkbox"]:checked {
            background: var(--primary-color);
            border-color: var(--primary-color);
        }

        .remember-me input[type="checkbox"]:checked::after {
            content: '✓';
            position: absolute;
            color: white;
            font-size: 14px;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
        }

        .remember-me label {
            cursor: pointer;
            user-select: none;
            color: var(--text-dark);
            font-weight: 500;
        }

        .remember-me a {
            color: var(--primary-color);
            text-decoration: none;
            transition: var(--transition);
        }

        .remember-me a:hover {
            text-decoration: underline;
        }

        .form-navigation {
            display: flex;
            justify-content: space-between;
            margin-top: 35px;
            gap: 20px;
        }

        .btn {
            padding: 18px 30px;
            border-radius: 12px;
            font-weight: 700;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            border: none;
            font-size: 1rem;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            flex: 1;
            position: relative;
            overflow: hidden;
        }

        .btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: left 0.5s;
        }

        .btn:hover::before {
            left: 100%;
        }

        .btn-primary {
            background: var(--primary-gradient);
            color: white;
            box-shadow: 0 8px 25px rgba(26, 115, 232, 0.3);
        }

        .btn-primary:hover {
            box-shadow: 0 12px 35px rgba(26, 115, 232, 0.4);
            transform: translateY(-3px);
        }

        .btn-primary:active {
            transform: translateY(-1px);
        }

        .btn-secondary {
            background: #f8f9fa;
            color: var(--text-medium);
            border: 2px solid #e6e8f0;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
        }

        .btn-secondary:hover {
            background: #e9ecef;
            border-color: #d1d5db;
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.1);
        }

        .btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none !important;
        }

        .auth-footer {
            text-align: center;
            margin-top: 30px;
            color: var(--text-medium);
            font-size: 1rem;
            padding-top: 25px;
            border-top: 1px solid #eee;
        }

        .auth-footer a {
            color: var(--primary-color);
            text-decoration: none;
            font-weight: 700;
            transition: var(--transition);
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

        .auth-footer a:hover::after {
            width: 100%;
        }

        /* Estilos para selects dinâmicos */
        .dynamic-select {
            display: none;
            margin-top: 20px;
            animation: fadeInUp 0.5s ease-out;
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .dynamic-select.active {
            display: block;
        }

        .province-group {
            margin-bottom: 20px;
        }

        .province-group h4 {
            margin-bottom: 12px;
            color: var(--text-dark);
            font-weight: 600;
            font-size: 1rem;
        }

        .radio-group {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
        }

        .radio-option {
            display: none;
        }

        .radio-label {
            padding: 14px 20px;
            background: #f8f9fa;
            border: 2px solid #e6e8f0;
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            font-size: 0.9rem;
            font-weight: 500;
            flex: 1;
            min-width: 120px;
            text-align: center;
        }

        .radio-option:checked + .radio-label {
            background: var(--primary-color);
            color: white;
            border-color: var(--primary-color);
            transform: scale(1.05);
            box-shadow: 0 5px 15px rgba(26, 115, 232, 0.3);
        }

        .radio-label:hover {
            border-color: var(--primary-light);
            transform: translateY(-2px);
        }

        #endereco-detalhes {
            margin-top: 20px;
            padding: 25px;
            background: #f8f9fa;
            border-radius: 12px;
            border: 1px solid #e6e8f0;
            animation: slideInUp 0.5s ease-out;
        }

        /* Loading spinner */
        .loading-spinner {
            display: none;
            width: 20px;
            height: 20px;
            border: 2px solid transparent;
            border-top: 2px solid white;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        /* Progress bar */
        .progress-container {
            width: 100%;
            height: 4px;
            background: #e6e8f0;
            border-radius: 2px;
            margin: 20px 0;
            overflow: hidden;
        }

        .progress-bar {
            height: 100%;
            background: var(--primary-gradient);
            border-radius: 2px;
            transition: width 0.4s ease;
            width: 0%;
        }

        /* Responsividade */
        @media (max-width: 1024px) {
            .auth-card {
                flex-direction: column;
                min-height: auto;
            }
            
            .auth-illustration {
                padding: 30px 20px;
            }
            
            .character-scene {
                width: 250px;
                height: 200px;
            }
        }

        @media (max-width: 768px) {
            .auth-container {
                padding: 10px;
            }
            
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .auth-form-container {
                padding: 0 20px 20px;
            }
            
            .auth-header {
                padding: 20px;
            }
            
            .step-indicator {
                margin: 20px;
                padding: 0 20px;
            }
            
            .step-label {
                font-size: 0.8rem;
            }
            
            .radio-group {
                flex-direction: column;
            }
            
            .radio-label {
                min-width: auto;
            }
            
            .system-brand h1 {
                font-size: 1.5rem;
            }
            
            .auth-title {
                font-size: 1.5rem;
            }
        }

        @media (max-width: 480px) {
            .step-label {
                display: none;
            }
            
            .step-circle {
                width: 40px;
                height: 40px;
            }
            
            .form-group input,
            .form-group select {
                padding: 16px 18px;
            }
            
            .btn {
                padding: 16px 20px;
            }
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
                        <h2>Junte-se ao StockPro</h2>
                        <p>Gerencie seu estoque de forma inteligente e eficiente com nossa plataforma completa</p>
                    </div>
                </div>
            </div>

            <!-- Lado direito com formulário -->
            <div class="auth-content">
                <div class="auth-header">
                    <div class="system-brand">
                        <i class="fas fa-warehouse"></i>
                        <h1>StockPro</h1>
                    </div>
                    <h1 class="auth-title">Criar nova conta</h1>
                    <p class="auth-subtitle">Complete o cadastro em 3 etapas simples</p>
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
                            <span><?php echo $erroCadastro; ?></span>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($sucessoCadastro): ?>
                        <div class="alert alert-success animate__animated animate__fadeIn">
                            <i class="fas fa-check-circle"></i>
                            <span><?php echo $sucessoCadastro; ?></span>
                        </div>
                    <?php else: ?>
                    
                    <form method="POST" class="auth-form" id="cadastroForm" enctype="multipart/form-data" novalidate>
                        <!-- Etapa 1: Informações Pessoais -->
                        <div class="form-step active" id="step1" data-step="1">
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="nome">Nome Completo *</label>
                                    <input type="text" id="nome" name="nome" required data-validation="name">
                                    <div class="validation-message"></div>
                                </div>
                                
                                <div class="form-group">
                                    <label for="username">Nome de Usuário *</label>
                                    <input type="text" id="username" name="username" required data-validation="username">
                                    <div class="validation-message"></div>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label for="email">E-mail *</label>
                                <input type="email" id="email" name="email" required data-validation="email">
                                <div class="validation-message"></div>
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
                                <input type="file" id="foto_perfil" name="foto_perfil" accept="image/*" data-validation="file">
                                <div class="validation-message"></div>
                            </div>
                            
                            <div class="form-navigation">
                                <div></div>
                                <button type="button" class="btn btn-primary next-step" data-next="2">
                                    Próximo <i class="fas fa-arrow-right"></i>
                                </button>
                            </div>
                        </div>

                        <!-- Etapa 2: Localização -->
                        <div class="form-step" id="step2" data-step="2">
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
                            
                            <div class="form-navigation">
                                <button type="button" class="btn btn-secondary prev-step" data-prev="1">
                                    <i class="fas fa-arrow-left"></i> Anterior
                                </button>
                                <button type="button" class="btn btn-primary next-step" data-next="3">
                                    Próximo <i class="fas fa-arrow-right"></i>
                                </button>
                            </div>
                        </div>

                        <!-- Etapa 3: Segurança -->
                        <div class="form-step" id="step3" data-step="3">
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="senha">Senha *</label>
                                    <div class="password-container">
                                        <input type="password" id="senha" name="senha" required data-validation="password">
                                        <button type="button" class="toggle-password">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                    </div>
                                    <div class="password-strength strength-0">
                                        <div class="strength-bar"></div>
                                    </div>
                                    <div class="strength-text" id="password-strength-text">Força da senha</div>
                                    <div class="validation-message"></div>
                                </div>
                                
                                <div class="form-group">
                                    <label for="confirmar_senha">Confirmar Senha *</label>
                                    <div class="password-container">
                                        <input type="password" id="confirmar_senha" name="confirmar_senha" required data-validation="confirm-password">
                                        <button type="button" class="toggle-password">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                    </div>
                                    <div class="validation-message" id="password-match"></div>
                                </div>
                            </div>
                            
                            <div class="remember-me">
                                <input type="checkbox" id="termos" name="termos" required>
                                <label for="termos">Eu concordo com os <a href="#" target="_blank">Termos de Serviço</a> e <a href="#" target="_blank">Política de Privacidade</a></label>
                            </div>
                            
                            <div class="form-navigation">
                                <button type="button" class="btn btn-secondary prev-step" data-prev="2">
                                    <i class="fas fa-arrow-left"></i> Anterior
                                </button>
                                <button type="submit" name="cadastrar" class="btn btn-primary" id="submitButton">
                                    <span class="btn-text">Finalizar Cadastro</span>
                                    <div class="loading-spinner"></div>
                                    <i class="fas fa-user-plus"></i>
                                </button>
                            </div>
                        </div>
                    </form>
                    
                    <div class="auth-footer">
                        Já tem uma conta? <a href="login.php">Faça login</a>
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
                this.formData = new FormData();
                this.init();
            }

            init() {
                this.createParticles();
                this.createFloatingObjects();
                this.setupEventListeners();
                this.setupValidation();
                this.updateProgressBar();
            }

            createParticles() {
                const particlesContainer = document.getElementById('particles');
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
                        this.validateField(e.target);
                    });
                });

                // Sistema de localização
                this.setupLocationSystem();

                // Força da senha
                document.getElementById('senha').addEventListener('input', (e) => {
                    this.updatePasswordStrength(e.target.value);
                });

                // Confirmação de senha
                document.getElementById('confirmar_senha').addEventListener('input', (e) => {
                    this.checkPasswordMatch();
                });

                // Submissão do formulário
                document.getElementById('cadastroForm').addEventListener('submit', (e) => {
                    this.handleFormSubmit(e);
                });
            }

            setupValidation() {
                // Definir regras de validação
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
                        validate: (value) => value === document.getElementById('senha').value,
                        message: 'As senhas não coincidem'
                    },
                    file: {
                        validate: (file) => !file || (file.size <= 2 * 1024 * 1024 && ['image/jpeg', 'image/png', 'image/gif'].includes(file.type)),
                        message: 'Arquivo deve ser JPG, PNG ou GIF (máx. 2MB)'
                    }
                };
            }

            validateField(field) {
                const validationType = field.dataset.validation;
                if (!validationType) return true;

                const rules = this.validationRules[validationType];
                let isValid = false;
                let message = '';

                if (validationType === 'file') {
                    isValid = rules.validate(field.files[0]);
                    message = isValid ? '' : rules.message;
                } else if (validationType === 'confirm-password') {
                    isValid = rules.validate(field.value);
                    message = isValid ? '' : rules.message;
                } else {
                    isValid = rules.pattern.test(field.value);
                    message = isValid ? '' : rules.message;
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
                
                if (message) {
                    field.style.borderColor = isValid ? '#34a853' : '#ea4335';
                } else {
                    field.style.borderColor = '#e6e8f0';
                }
            }

            setupLocationSystem() {
                const bairrosPorDistrito = <?php echo json_encode($bairrosPorDistrito); ?>;
                const distritosPorProvincia = <?php echo json_encode($distritosPorProvincia); ?>;

                // País selection
                document.getElementById('pais').addEventListener('change', (e) => {
                    const provinciaContainer = document.getElementById('provincia-container');
                    if (e.target.value === 'Moçambique') {
                        provinciaContainer.classList.add('active');
                    } else {
                        provinciaContainer.classList.remove('active');
                        this.hideLocationFields();
                    }
                });

                // Província selection
                document.querySelectorAll('input[name="provincia"]').forEach(radio => {
                    radio.addEventListener('change', (e) => {
                        if (e.target.checked) {
                            this.showDistritos(e.target.value, distritosPorProvincia);
                        }
                    });
                });

                // Distrito selection
                document.getElementById('distrito').addEventListener('change', (e) => {
                    this.showBairros(e.target.value, bairrosPorDistrito);
                });
            }

            showDistritos(provincia, distritosPorProvincia) {
                const distritoSelect = document.getElementById('distrito');
                const distritoContainer = document.getElementById('distrito-container');
                
                distritoSelect.innerHTML = '<option value="">Selecione o Distrito</option>';
                distritoSelect.disabled = false;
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

            showBairros(distrito, bairrosPorDistrito) {
                const bairroSelect = document.getElementById('bairro');
                const bairroContainer = document.getElementById('bairro-container');
                const enderecoDetalhes = document.getElementById('endereco-detalhes');
                
                bairroSelect.innerHTML = '<option value="">Selecione o Bairro</option>';
                bairroSelect.disabled = false;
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

            hideLocationFields() {
                document.getElementById('distrito-container').classList.remove('active');
                document.getElementById('bairro-container').classList.remove('active');
                document.getElementById('endereco-detalhes').style.display = 'none';
                
                document.getElementById('distrito').disabled = true;
                document.getElementById('bairro').disabled = true;
            }

            updatePasswordStrength(password) {
                let strength = 0;
                const strengthBar = document.querySelector('.strength-bar');
                const strengthText = document.getElementById('password-strength-text');
                const container = document.querySelector('.password-strength');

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
                const password = document.getElementById('senha').value;
                const confirmPassword = document.getElementById('confirmar_senha').value;
                const matchElement = document.getElementById('password-match');

                if (!confirmPassword) {
                    matchElement.textContent = '';
                    return;
                }

                if (password === confirmPassword) {
                    matchElement.textContent = '✓ Senhas coincidem';
                    matchElement.style.color = '#34a853';
                } else {
                    matchElement.textContent = '✗ Senhas não coincidem';
                    matchElement.style.color = '#ea4335';
                }
            }

            togglePasswordVisibility(button) {
                const input = button.parentElement.querySelector('input');
                const icon = button.querySelector('i');
                
                if (input.type === 'password') {
                    input.type = 'text';
                    icon.classList.remove('fa-eye');
                    icon.classList.add('fa-eye-slash');
                } else {
                    input.type = 'password';
                    icon.classList.remove('fa-eye-slash');
                    icon.classList.add('fa-eye');
                }
            }

            goToStep(stepNumber) {
                // Validar etapa atual antes de avançar
                if (stepNumber > this.currentStep && !this.validateStep(this.currentStep)) {
                    this.showStepError(this.currentStep);
                    return;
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
            }

            validateStep(stepNumber) {
                const stepElement = document.getElementById(`step${stepNumber}`);
                const requiredFields = stepElement.querySelectorAll('[required]');
                let isValid = true;

                requiredFields.forEach(field => {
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
                stepElement.classList.add('animate__animated', 'animate__shakeX');
                
                setTimeout(() => {
                    stepElement.classList.remove('animate__animated', 'animate__shakeX');
                }, 1000);

                // Scroll para o primeiro campo inválido
                const firstInvalid = stepElement.querySelector('[required]:invalid') || 
                                   stepElement.querySelector('.validation-message');
                if (firstInvalid) {
                    firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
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
                currentStepElement.classList.add('active');
            }

            updateProgressBar() {
                const progress = ((this.currentStep - 1) / (this.totalSteps - 1)) * 100;
                document.getElementById('progressBar').style.width = `${progress}%`;
            }

            animateStepTransition() {
                const currentStep = document.getElementById(`step${this.currentStep}`);
                currentStep.style.animation = 'none';
                
                setTimeout(() => {
                    currentStep.style.animation = 'slideIn 0.5s cubic-bezier(0.25, 0.46, 0.45, 0.94) forwards';
                }, 10);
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
                if (!document.getElementById('termos').checked) {
                    alert('Por favor, aceite os termos de serviço e política de privacidade.');
                    return;
                }

                // Mostrar loading
                this.showLoading(true);

                try {
                    // Simular processamento (remover em produção)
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
                const btnText = submitBtn.querySelector('.btn-text');
                const spinner = submitBtn.querySelector('.loading-spinner');
                const icon = submitBtn.querySelector('.fa-user-plus');

                if (show) {
                    btnText.textContent = 'Processando...';
                    spinner.style.display = 'block';
                    icon.style.display = 'none';
                    submitBtn.disabled = true;
                } else {
                    btnText.textContent = 'Finalizar Cadastro';
                    spinner.style.display = 'none';
                    icon.style.display = 'block';
                    submitBtn.disabled = false;
                }
            }

            simulateSubmission() {
                return new Promise((resolve) => {
                    setTimeout(resolve, 2000);
                });
            }
        }

        // Inicializar quando o DOM estiver carregado
        document.addEventListener('DOMContentLoaded', () => {
            new AdvancedFormManager();
        });

        // Prevenir submissão com Enter fora dos campos
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' && e.target.tagName !== 'TEXTAREA' && e.target.type !== 'submit') {
                e.preventDefault();
            }
        });
    </script>
</body>
</html>