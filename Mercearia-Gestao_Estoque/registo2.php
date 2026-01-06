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
    <title>Cadastro - StockPro</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        /* Variáveis de cores e estilos */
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
            --border-radius: 12px;
            --primary-gradient: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%);
        }

        /* Reset e estilos base */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            background-color: #f5f7fa;
            background-image: 
                radial-gradient(at 80% 20%, rgba(26, 115, 232, 0.08) 0, transparent 60%),
                radial-gradient(at 20% 80%, rgba(52, 168, 83, 0.08) 0, transparent 60%);
            color: var(--text-dark);
            line-height: 1.6;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }

        /* Container principal */
        .auth-container {
            width: 100%;
            max-width: 900px;
            margin: 0 auto;
            position: relative;
            overflow: hidden;
        }

        /* Card de autenticação */
        .auth-card {
            background: white;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow-lg);
            overflow: hidden;
            transition: var(--transition);
            position: relative;
        }

        .auth-card:hover {
            box-shadow: var(--shadow-lg);
            transform: translateY(-5px);
        }

        /* Cabeçalho do card */
        .auth-header {
            background: var(--primary-gradient);
            color: white;
            padding: 25px 30px;
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .auth-header::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255, 255, 255, 0.1) 0%, transparent 70%);
            transform: rotate(30deg);
        }

        .auth-title {
            font-size: 1.75rem;
            font-weight: 600;
            margin-bottom: 8px;
            position: relative;
        }

        .auth-subtitle {
            font-size: 0.95rem;
            opacity: 0.9;
            font-weight: 400;
        }

        /* Logo da empresa */
        .company-logo {
            margin-bottom: 15px;
            display: flex;
            justify-content: center;
        }

        .company-logo img {
            height: 50px;
        }

        /* Container do formulário */
        .auth-form-container {
            padding: 30px;
            max-height: 70vh;
            overflow-y: auto;
        }

        /* Alertas */
        .alert {
            padding: 14px 16px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            gap: 12px;
            animation: fadeIn 0.5s ease-out;
        }

        .alert-error {
            background-color: rgba(234, 67, 53, 0.1);
            color: var(--danger-color);
            border-left: 4px solid var(--danger-color);
        }

        .alert-success {
            background-color: rgba(52, 168, 83, 0.1);
            color: var(--accent-color);
            border-left: 4px solid var(--accent-color);
        }

        .alert i {
            font-size: 1.1rem;
        }

        /* Formulário */
        .auth-form {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .form-group label {
            font-weight: 500;
            color: var(--text-medium);
            font-size: 0.9rem;
            transition: var(--transition);
        }

        .form-group input,
        .form-group select {
            padding: 16px 18px;
            border: 2px solid #e6e8f0;
            border-radius: 8px;
            font-size: 1rem;
            transition: var(--transition);
            background-color: #fafbfc;
        }

        .form-group input:focus,
        .form-group select:focus {
            border-color: var(--primary-color);
            background-color: white;
            outline: none;
            box-shadow: 0 0 0 3px rgba(26, 115, 232, 0.15);
        }

        /* Controle de senha */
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
            padding: 5px;
            border-radius: 50%;
            width: 34px;
            height: 34px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .toggle-password:hover {
            background-color: rgba(0, 0, 0, 0.05);
            color: var(--primary-color);
        }

        /* Força da senha */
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

        /* Checkbox Lembrar-me */
        .remember-me {
            display: flex;
            align-items: center;
            gap: 10px;
            margin: 5px 0;
        }

        .remember-me input[type="checkbox"] {
            appearance: none;
            -webkit-appearance: none;
            width: 20px;
            height: 20px;
            border: 2px solid #dadce0;
            border-radius: 4px;
            cursor: pointer;
            position: relative;
            transition: var(--transition);
        }

        .remember-me input[type="checkbox"]:checked {
            background-color: var(--primary-color);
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
            color: var(--text-medium);
        }

        /* Link esqueci senha */
        .forgot-password {
            color: var(--primary-color);
            text-decoration: none;
            font-size: 0.9rem;
            margin-top: 5px;
            transition: var(--transition);
            align-self: flex-end;
        }

        .forgot-password:hover {
            text-decoration: underline;
            color: var(--primary-dark);
        }

        /* Botão de entrar */
        .btn {
            padding: 16px 20px;
            border-radius: 8px;
            font-weight: 600;
            text-align: center;
            cursor: pointer;
            transition: var(--transition);
            border: none;
            font-size: 1rem;
            margin-top: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .btn-primary {
            background: var(--primary-gradient);
            color: white;
            box-shadow: 0 4px 10px rgba(26, 115, 232, 0.25);
        }

        .btn-primary:hover {
            box-shadow: 0 6px 15px rgba(26, 115, 232, 0.35);
            transform: translateY(-2px);
        }

        .btn-primary:active {
            transform: translateY(0);
        }

        /* Rodapé do formulário */
        .auth-footer {
            text-align: center;
            margin-top: 25px;
            color: var(--text-medium);
            font-size: 0.95rem;
            padding-top: 20px;
            border-top: 1px solid #eee;
        }

        .auth-footer a {
            color: var(--primary-color);
            text-decoration: none;
            font-weight: 600;
            transition: var(--transition);
        }

        .auth-footer a:hover {
            text-decoration: underline;
            color: var(--primary-dark);
        }

        /* Animações */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.02); }
            100% { transform: scale(1); }
        }

        @keyframes explode {
            0% { 
                transform: scale(1);
                opacity: 1;
            }
            50% {
                transform: scale(1.2);
                opacity: 0.7;
            }
            100% {
                transform: scale(2);
                opacity: 0;
            }
        }

        @keyframes slideInRight {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }

        @keyframes slideInLeft {
            from { transform: translateX(-100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }

        /* Transições entre páginas */
        .page-transition {
            animation: fadeIn 0.5s ease-out;
        }

        .slide-right {
            animation: slideInRight 0.5s ease-out;
        }

        .slide-left {
            animation: slideInLeft 0.5s ease-out;
        }

        /* Efeito de explosão */
        .explosion-effect {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: var(--primary-gradient);
            display: flex;
            justify-content: center;
            align-items: center;
            z-index: 9999;
            pointer-events: none;
            animation: explode 1s forwards;
        }

        .explosion-content {
            color: white;
            text-align: center;
            font-size: 2rem;
            font-weight: bold;
        }

        /* Elementos específicos para o sistema de gestão */
        .system-brand {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            margin-bottom: 20px;
        }

        .system-brand i {
            font-size: 2rem;
            color: var(--primary-color);
        }

        .system-brand h1 {
            font-size: 1.5rem;
            color: var(--primary-dark);
            font-weight: 700;
        }

        /* Estilos para selects dinâmicos */
        .dynamic-select {
            display: none;
            margin-top: 15px;
            animation: fadeIn 0.3s ease-in-out;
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
            font-weight: 600;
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
            padding: 10px 15px;
            background: #f0f0f0;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 0.9rem;
        }

        .radio-option:checked + .radio-label {
            background: var(--primary-color);
            color: white;
        }

        #endereco-detalhes {
            margin-top: 15px;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 8px;
            border: 1px solid #eee;
        }

        /* Responsividade */
        @media (max-width: 768px) {
            .auth-container {
                max-width: 100%;
                padding: 15px;
            }
            
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .auth-form-container {
                padding: 25px 20px;
                max-height: none;
            }
            
            .auth-header {
                padding: 20px;
            }
            
            .auth-title {
                font-size: 1.5rem;
            }
            
            .form-group input,
            .form-group select {
                padding: 14px 16px;
            }
            
            .btn {
                padding: 14px 16px;
            }
            
            .radio-group {
                flex-direction: column;
            }
        }

        /* Dark mode opcional */
        @media (prefers-color-scheme: dark) {
            :root {
                --text-dark: #e8eaed;
                --text-medium: #9aa0a6;
                --secondary-color: #202124;
            }
            
            body {
                background-color: #121212;
                background-image: 
                    radial-gradient(at 80% 20%, rgba(26, 115, 232, 0.15) 0, transparent 60%),
                    radial-gradient(at 20% 80%, rgba(52, 168, 83, 0.15) 0, transparent 60%);
            }
            
            .auth-card {
                background: #202124;
                box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
            }
            
            .form-group input,
            .form-group select {
                background-color: #2d2e33;
                border-color: #3c4043;
                color: #e8eaed;
            }
            
            .form-group input:focus,
            .form-group select:focus {
                background-color: #2d2e33;
            }
            
            .auth-footer {
                border-color: #3c4043;
            }
            
            #endereco-detalhes {
                background: #2d2e33;
                border-color: #3c4043;
            }
            
            .province-group h4 {
                color: #e8eaed;
            }
            
            .radio-label {
                background: #3c4043;
                color: #e8eaed;
            }
        }
    </style>
</head>
<body>
    <div class="auth-container page-transition slide-right" id="authContainer">
        <div class="auth-card">
            <div class="auth-header">
                <div class="company-logo">
                    <div class="system-brand">
                        <i class="fas fa-warehouse"></i>
                        <h1>StockPro</h1>
                    </div>
                </div>
                <h1 class="auth-title">Criar nova conta</h1>
                <p class="auth-subtitle">Cadastre-se para começar</p>
            </div>
            
            <div class="auth-form-container">
                <?php if ($erroCadastro): ?>
                    <div class="alert alert-error animate__animated animate__shakeX">
                        <i class="fas fa-exclamation-circle"></i>
                        <?php echo $erroCadastro; ?>
                    </div>
                <?php endif; ?>
                
                <?php if ($sucessoCadastro): ?>
                    <div class="alert alert-success animate__animated animate__fadeIn">
                        <i class="fas fa-check-circle"></i>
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
                            <div class="password-strength strength-0">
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
                    
                    <div class="remember-me">
                        <input type="checkbox" id="termos" name="termos" required>
                        <label for="termos">Eu concordo com os <a href="#">Termos de Serviço</a> e <a href="#">Política de Privacidade</a></label>
                    </div>
                    
                    <button type="submit" name="cadastrar" class="btn btn-primary">
                        <i class="fas fa-user-plus"></i>
                        Cadastrar
                    </button>
                    
                    <div class="auth-footer">
                        Já tem uma conta? <a href="login.php" id="switchToLogin">Faça login</a>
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
                    
                    document.querySelector('.password-strength').className = `password-strength strength-${strength}`;
                    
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
            
            // Efeito de transição entre páginas
            document.getElementById('switchToLogin').addEventListener('click', function(e) {
                e.preventDefault();
                
                // Adiciona animação de saída
                document.getElementById('authContainer').classList.add('slide-left');
                
                // Aguarda a animação terminar e redireciona
                setTimeout(() => {
                    window.location.href = 'login.php';
                }, 500);
            });

            // Efeito de foco suave nos campos
            const inputs = document.querySelectorAll('input');
            inputs.forEach(input => {
                input.addEventListener('focus', () => {
                    input.parentElement.classList.add('focused');
                });
                
                input.addEventListener('blur', () => {
                    input.parentElement.classList.remove('focused');
                });
            });
        });
    </script>
</body>
</html>