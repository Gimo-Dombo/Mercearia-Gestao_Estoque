<?php
require 'db.php';
require 'functions.php';
// session_start();

// Redirecionar se já estiver logado
if (isset($_SESSION['usuario_id'])) {
    redirectBasedOnAccessLevel();
    exit();
}

// Dados para os selects (mantendo a estrutura)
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
    // ... (mantendo os dados originais)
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

// Processar cadastro (mantendo estrutura)
$erroCadastro = '';
$sucessoCadastro = '';

if (isset($_POST['cadastrar'])) {
    // ... (mantendo o código de processamento)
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
        /* DESIGN MODERNO E MELHORADO */
        :root {
            --primary: #4361ee;
            --primary-dark: #3a56d4;
            --secondary: #7209b7;
            --success: #4cc9f0;
            --danger: #f72585;
            --warning: #f8961e;
            --light: #f8f9fa;
            --dark: #212529;
            --gray: #6c757d;
            --border-radius: 16px;
            --shadow: 0 20px 60px rgba(0, 0, 0, 0.08);
            --transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.1);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
            line-height: 1.6;
        }

        .glass-container {
            width: 100%;
            max-width: 1000px;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            overflow: hidden;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .auth-header {
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            color: white;
            padding: 40px;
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
            animation: float 20s linear infinite;
        }

        .logo-container {
            position: relative;
            z-index: 1;
            margin-bottom: 20px;
        }

        .logo {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 15px;
            font-size: 2rem;
            font-weight: 700;
        }

        .logo i {
            font-size: 2.5rem;
            background: white;
            color: var(--primary);
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .header-title {
            font-size: 2.2rem;
            font-weight: 700;
            margin-bottom: 10px;
            position: relative;
            z-index: 1;
        }

        .header-subtitle {
            opacity: 0.9;
            font-size: 1rem;
            position: relative;
            z-index: 1;
        }

        .progress-bar {
            height: 4px;
            background: rgba(255, 255, 255, 0.2);
            margin: 20px 0;
            border-radius: 2px;
            overflow: hidden;
            position: relative;
            z-index: 1;
        }

        .progress {
            height: 100%;
            background: white;
            width: 25%;
            border-radius: 2px;
            transition: var(--transition);
        }

        .auth-body {
            padding: 40px;
            max-height: 70vh;
            overflow-y: auto;
        }

        .form-section {
            display: none;
            animation: slideIn 0.5s ease;
        }

        .form-section.active {
            display: block;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .form-group.full-width {
            grid-column: 1 / -1;
        }

        .form-label {
            font-weight: 600;
            color: var(--dark);
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .form-label i {
            color: var(--primary);
        }

        .form-input, .form-select {
            padding: 16px;
            border: 2px solid #e9ecef;
            border-radius: 12px;
            font-size: 1rem;
            transition: var(--transition);
            background: white;
        }

        .form-input:focus, .form-select:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(67, 97, 238, 0.1);
        }

        .input-with-icon {
            position: relative;
        }

        .input-icon {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--gray);
        }

        /* NOVAS FUNCIONALIDADES */
        .password-strength-meter {
            margin-top: 5px;
            height: 6px;
            background: #e9ecef;
            border-radius: 3px;
            overflow: hidden;
        }

        .strength-fill {
            height: 100%;
            width: 0%;
            transition: var(--transition);
            border-radius: 3px;
        }

        .strength-text {
            font-size: 0.8rem;
            margin-top: 5px;
            text-align: right;
        }

        .hint-text {
            font-size: 0.8rem;
            color: var(--gray);
            margin-top: 5px;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .avatar-upload {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .avatar-preview {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            background: #f8f9fa;
            border: 3px solid #e9ecef;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: var(--transition);
        }

        .avatar-preview:hover {
            border-color: var(--primary);
            transform: scale(1.05);
        }

        .avatar-preview img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .avatar-preview i {
            font-size: 2rem;
            color: var(--gray);
        }

        .file-input {
            flex: 1;
        }

        .checkbox-group {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
        }

        .checkbox-item {
            display: flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
        }

        .checkbox-item input[type="checkbox"] {
            appearance: none;
            width: 20px;
            height: 20px;
            border: 2px solid #dee2e6;
            border-radius: 6px;
            cursor: pointer;
            position: relative;
            transition: var(--transition);
        }

        .checkbox-item input[type="checkbox"]:checked {
            background: var(--primary);
            border-color: var(--primary);
        }

        .checkbox-item input[type="checkbox"]:checked::after {
            content: '✓';
            position: absolute;
            color: white;
            font-size: 12px;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
        }

        .alert {
            padding: 16px;
            border-radius: 12px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 12px;
            animation: fadeIn 0.5s ease;
        }

        .alert-success {
            background: rgba(76, 201, 240, 0.1);
            border: 1px solid rgba(76, 201, 240, 0.3);
            color: #0c5460;
        }

        .alert-error {
            background: rgba(247, 37, 133, 0.1);
            border: 1px solid rgba(247, 37, 133, 0.3);
            color: #721c24;
        }

        .alert i {
            font-size: 1.2rem;
        }

        .form-navigation {
            display: flex;
            justify-content: space-between;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #e9ecef;
        }

        .btn {
            padding: 16px 32px;
            border-radius: 12px;
            font-weight: 600;
            border: none;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(67, 97, 238, 0.3);
        }

        .btn-secondary {
            background: white;
            color: var(--primary);
            border: 2px solid var(--primary);
        }

        .btn-secondary:hover {
            background: var(--primary);
            color: white;
        }

        .btn-link {
            background: none;
            color: var(--primary);
            padding: 0;
        }

        .step-indicator {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin-bottom: 30px;
        }

        .step {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            background: #e9ecef;
            transition: var(--transition);
            cursor: pointer;
            position: relative;
        }

        .step.active {
            background: var(--primary);
            transform: scale(1.2);
        }

        .step:hover::after {
            content: attr(data-title);
            position: absolute;
            top: -30px;
            left: 50%;
            transform: translateX(-50%);
            background: var(--dark);
            color: white;
            padding: 5px 10px;
            border-radius: 6px;
            font-size: 0.8rem;
            white-space: nowrap;
        }

        .form-footer {
            text-align: center;
            margin-top: 30px;
            color: var(--gray);
        }

        .form-footer a {
            color: var(--primary);
            text-decoration: none;
            font-weight: 600;
        }

        .form-footer a:hover {
            text-decoration: underline;
        }

        /* ANIMAÇÕES */
        @keyframes float {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @keyframes slideIn {
            from { opacity: 0; transform: translateX(20px); }
            to { opacity: 1; transform: translateX(0); }
        }

        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }

        /* RESPONSIVIDADE */
        @media (max-width: 768px) {
            .glass-container {
                max-width: 100%;
            }
            
            .auth-header {
                padding: 30px 20px;
            }
            
            .auth-body {
                padding: 20px;
                max-height: none;
            }
            
            .form-grid {
                grid-template-columns: 1fr;
                gap: 15px;
            }
            
            .form-section {
                overflow: visible;
            }
            
            .btn {
                padding: 12px 24px;
            }
        }

        /* DARK MODE SUPPORT */
        @media (prefers-color-scheme: dark) {
            :root {
                --light: #1a1d28;
                --dark: #f8f9fa;
            }
            
            body {
                background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
            }
            
            .glass-container {
                background: rgba(30, 41, 59, 0.95);
                border-color: rgba(255, 255, 255, 0.1);
            }
            
            .form-input, .form-select {
                background: #2d3748;
                border-color: #4a5568;
                color: white;
            }
            
            .form-label {
                color: var(--dark);
            }
            
            .hint-text {
                color: #a0aec0;
            }
        }
    </style>
</head>
<body>
    <div class="glass-container animate__animated animate__fadeIn">
        <div class="auth-header">
            <div class="logo-container">
                <div class="logo">
                    <i class="fas fa-warehouse"></i>
                    <span>StockPro</span>
                </div>
            </div>
            <h1 class="header-title">Cadastro de Conta</h1>
            <p class="header-subtitle">Preencha os dados para criar sua conta</p>
            
            <div class="progress-bar">
                <div class="progress" id="progressBar"></div>
            </div>
            
            <div class="step-indicator">
                <div class="step active" data-title="Informações Pessoais"></div>
                <div class="step" data-title="Endereço"></div>
                <div class="step" data-title="Credenciais"></div>
                <div class="step" data-title="Confirmação"></div>
            </div>
        </div>
        
        <div class="auth-body">
            <?php if ($erroCadastro): ?>
                <div class="alert alert-error animate__animated animate__shakeX">
                    <i class="fas fa-exclamation-triangle"></i>
                    <span><?php echo $erroCadastro; ?></span>
                </div>
            <?php endif; ?>
            
            <?php if ($sucessoCadastro): ?>
                <div class="alert alert-success animate__animated animate__fadeIn">
                    <i class="fas fa-check-circle"></i>
                    <span><?php echo $sucessoCadastro; ?></span>
                </div>
            <?php else: ?>
            
            <form method="POST" class="auth-form" enctype="multipart/form-data" id="cadastroForm">
                <!-- Seção 1: Informações Pessoais -->
                <div class="form-section active" id="section1">
                    <h3 style="margin-bottom: 20px; color: var(--primary);">
                        <i class="fas fa-user-circle"></i> Informações Pessoais
                    </h3>
                    
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="nome" class="form-label">
                                <i class="fas fa-user"></i> Nome Completo *
                            </label>
                            <input type="text" id="nome" name="nome" class="form-input" required 
                                   placeholder="Digite seu nome completo">
                        </div>
                        
                        <div class="form-group">
                            <label for="username" class="form-label">
                                <i class="fas fa-at"></i> Nome de Usuário *
                            </label>
                            <div class="input-with-icon">
                                <input type="text" id="username" name="username" class="form-input" required 
                                       placeholder="Escolha um username">
                                <i class="fas fa-check input-icon" id="usernameCheck"></i>
                            </div>
                            <small id="usernameHint" class="hint-text">
                                <i class="fas fa-info-circle"></i> Mínimo 4 caracteres
                            </small>
                        </div>
                        
                        <div class="form-group">
                            <label for="apelido" class="form-label">
                                <i class="fas fa-user-tag"></i> Apelido
                            </label>
                            <input type="text" id="apelido" name="apelido" class="form-input" 
                                   placeholder="Opcional">
                        </div>
                        
                        <div class="form-group">
                            <label for="data_nascimento" class="form-label">
                                <i class="fas fa-birthday-cake"></i> Data de Nascimento
                            </label>
                            <input type="date" id="data_nascimento" name="data_nascimento" class="form-input">
                        </div>
                        
                        <div class="form-group">
                            <label for="sexo" class="form-label">
                                <i class="fas fa-venus-mars"></i> Sexo
                            </label>
                            <select id="sexo" name="sexo" class="form-select">
                                <option value="">Selecione...</option>
                                <option value="masculino">Masculino</option>
                                <option value="feminino">Feminino</option>
                                <option value="outro">Outro</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="cargo" class="form-label">
                                <i class="fas fa-briefcase"></i> Cargo *
                            </label>
                            <select id="cargo" name="cargo" class="form-select" required>
                                <option value="">Selecione...</option>
                                <?php foreach($cargos as $valor => $texto): ?>
                                    <option value="<?php echo $valor; ?>"><?php echo $texto; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">
                            <i class="fas fa-camera"></i> Foto de Perfil
                        </label>
                        <div class="avatar-upload">
                            <div class="avatar-preview" id="avatarPreview">
                                <i class="fas fa-user"></i>
                            </div>
                            <div class="file-input">
                                <input type="file" id="foto_perfil" name="foto_perfil" 
                                       accept="image/*" class="form-input" style="padding: 12px;">
                                <small class="hint-text">
                                    <i class="fas fa-info-circle"></i> Formatos: JPG, PNG, GIF (Max. 2MB)
                                </small>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Seção 2: Endereço -->
                <div class="form-section" id="section2">
                    <h3 style="margin-bottom: 20px; color: var(--primary);">
                        <i class="fas fa-map-marker-alt"></i> Endereço
                    </h3>
                    
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="pais" class="form-label">
                                <i class="fas fa-globe-africa"></i> País *
                            </label>
                            <select id="pais" name="pais" class="form-select" required>
                                <option value="">Selecione o País</option>
                                <?php foreach($paisesAfricaAustral as $pais): ?>
                                    <option value="<?php echo $pais; ?>"><?php echo $pais; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div id="enderecoMoçambique" style="display: none;">
                        <div class="form-grid">
                            <div class="form-group">
                                <label class="form-label">Província *</label>
                                <div class="checkbox-group">
                                    <?php foreach($provinciasMocambique as $zona => $provincias): ?>
                                        <div style="margin-bottom: 15px;">
                                            <label style="font-weight: 600; color: var(--primary); margin-bottom: 8px; display: block;">
                                                Zona <?php echo $zona; ?>
                                            </label>
                                            <div class="checkbox-group">
                                                <?php foreach($provincias as $provincia): ?>
                                                    <div class="checkbox-item">
                                                        <input type="radio" name="provincia" 
                                                               id="prov_<?php echo str_replace(' ', '_', $provincia); ?>" 
                                                               value="<?php echo $provincia; ?>" class="provincia-radio">
                                                        <label for="prov_<?php echo str_replace(' ', '_', $provincia); ?>">
                                                            <?php echo $provincia; ?>
                                                        </label>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="distrito" class="form-label">
                                    <i class="fas fa-map"></i> Distrito *
                                </label>
                                <select id="distrito" name="distrito" class="form-select" disabled>
                                    <option value="">Selecione o Distrito</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="bairro" class="form-label">
                                    <i class="fas fa-home"></i> Bairro *
                                </label>
                                <select id="bairro" name="bairro" class="form-select" disabled>
                                    <option value="">Selecione o Bairro</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="rua" class="form-label">Rua/Avenida</label>
                                <input type="text" id="rua" name="rua" class="form-input" 
                                       placeholder="Nome da rua ou avenida">
                            </div>
                            
                            <div class="form-group">
                                <label for="numero_casa" class="form-label">Número da Casa</label>
                                <input type="text" id="numero_casa" name="numero_casa" class="form-input" 
                                       placeholder="Número da residência">
                            </div>
                        </div>
                        
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="quarterao" class="form-label">Quarterão</label>
                                <input type="text" id="quarterao" name="quarterao" class="form-input" 
                                       placeholder="Número do quarterão">
                            </div>
                            
                            <div class="form-group">
                                <label for="andar" class="form-label">Andar/Piso</label>
                                <input type="text" id="andar" name="andar" class="form-input" 
                                       placeholder="Andar ou piso">
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Seção 3: Credenciais -->
                <div class="form-section" id="section3">
                    <h3 style="margin-bottom: 20px; color: var(--primary);">
                        <i class="fas fa-key"></i> Credenciais de Acesso
                    </h3>
                    
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="email" class="form-label">
                                <i class="fas fa-envelope"></i> E-mail *
                            </label>
                            <div class="input-with-icon">
                                <input type="email" id="email" name="email" class="form-input" required 
                                       placeholder="seu@email.com">
                                <i class="fas fa-check input-icon" id="emailCheck"></i>
                            </div>
                            <small id="emailHint" class="hint-text"></small>
                        </div>
                    </div>
                    
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="senha" class="form-label">
                                <i class="fas fa-lock"></i> Senha *
                            </label>
                            <div class="input-with-icon">
                                <input type="password" id="senha" name="senha" class="form-input" required 
                                       placeholder="Crie uma senha forte">
                                <button type="button" class="toggle-password" style="background: none; border: none; position: absolute; right: 15px; top: 50%; transform: translateY(-50%); color: var(--gray); cursor: pointer;">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                            <div class="password-strength-meter">
                                <div class="strength-fill" id="strengthFill"></div>
                            </div>
                            <div class="strength-text" id="strengthText">Força da senha</div>
                        </div>
                        
                        <div class="form-group">
                            <label for="confirmar_senha" class="form-label">
                                <i class="fas fa-lock"></i> Confirmar Senha *
                            </label>
                            <div class="input-with-icon">
                                <input type="password" id="confirmar_senha" name="confirmar_senha" class="form-input" required 
                                       placeholder="Digite a senha novamente">
                                <button type="button" class="toggle-password" style="background: none; border: none; position: absolute; right: 15px; top: 50%; transform: translateY(-50%); color: var(--gray); cursor: pointer;">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                            <small id="passwordMatch" class="hint-text"></small>
                        </div>
                    </div>
                    
                    <div class="form-group" style="margin-top: 20px;">
                        <div class="checkbox-item">
                            <input type="checkbox" id="receber_notificacoes" name="receber_notificacoes" checked>
                            <label for="receber_notificacoes">Receber notificações por e-mail</label>
                        </div>
                    </div>
                </div>
                
                <!-- Seção 4: Confirmação -->
                <div class="form-section" id="section4">
                    <h3 style="margin-bottom: 20px; color: var(--primary);">
                        <i class="fas fa-clipboard-check"></i> Confirmação
                    </h3>
                    
                    <div style="background: #f8f9fa; padding: 20px; border-radius: 12px; margin-bottom: 20px;">
                        <h4 style="margin-bottom: 15px; color: var(--primary);">
                            <i class="fas fa-file-contract"></i> Termos e Condições
                        </h4>
                        
                        <div style="max-height: 200px; overflow-y: auto; padding: 15px; background: white; border-radius: 8px; margin-bottom: 15px;">
                            <p style="margin-bottom: 10px;">
                                <strong>1. Aceitação dos Termos</strong><br>
                                Ao criar uma conta no StockPro, você concorda com estes termos de serviço.
                            </p>
                            <p style="margin-bottom: 10px;">
                                <strong>2. Uso da Plataforma</strong><br>
                                O sistema deve ser usado apenas para fins legítimos de gestão de estoque.
                            </p>
                            <p style="margin-bottom: 10px;">
                                <strong>3. Privacidade</strong><br>
                                Suas informações serão protegidas de acordo com nossa política de privacidade.
                            </p>
                            <p>
                                <strong>4. Responsabilidades</strong><br>
                                Você é responsável por manter suas credenciais de acesso seguras.
                            </p>
                        </div>
                        
                        <div class="checkbox-item">
                            <input type="checkbox" id="termos" name="termos" required>
                            <label for="termos">Eu li e concordo com os Termos de Serviço e Política de Privacidade</label>
                        </div>
                    </div>
                    
                    <div style="text-align: center; padding: 20px; border: 2px dashed #e9ecef; border-radius: 12px; margin-bottom: 20px;">
                        <i class="fas fa-shield-alt" style="font-size: 3rem; color: var(--primary); margin-bottom: 10px;"></i>
                        <h4 style="margin-bottom: 10px;">Conta Segura</h4>
                        <p style="color: var(--gray); font-size: 0.9rem;">
                            <i class="fas fa-check-circle" style="color: var(--success);"></i>
                            Seus dados estão protegidos com criptografia SSL
                        </p>
                    </div>
                </div>
                
                <!-- Navegação do Formulário -->
                <div class="form-navigation">
                    <button type="button" class="btn btn-secondary" id="prevBtn" style="display: none;">
                        <i class="fas fa-arrow-left"></i> Voltar
                    </button>
                    
                    <div style="flex: 1;"></div>
                    
                    <button type="button" class="btn btn-primary" id="nextBtn">
                        Continuar <i class="fas fa-arrow-right"></i>
                    </button>
                    
                    <button type="submit" name="cadastrar" class="btn btn-primary" id="submitBtn" style="display: none;">
                        <i class="fas fa-user-plus"></i> Criar Conta
                    </button>
                </div>
                
                <div class="form-footer">
                    Já tem uma conta? <a href="login.php" id="loginLink">
                        <i class="fas fa-sign-in-alt"></i> Faça login
                    </a>
                </div>
            </form>
            <?php endif; ?>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Sistema de Multi-step Form
            let currentStep = 1;
            const totalSteps = 4;
            const progressBar = document.getElementById('progressBar');
            const steps = document.querySelectorAll('.step');
            
            // Elementos do formulário
            const sections = document.querySelectorAll('.form-section');
            const prevBtn = document.getElementById('prevBtn');
            const nextBtn = document.getElementById('nextBtn');
            const submitBtn = document.getElementById('submitBtn');
            
            // Configurar progresso inicial
            updateProgress();
            
            // Função para atualizar progresso
            function updateProgress() {
                const progress = (currentStep / totalSteps) * 100;
                progressBar.style.width = `${progress}%`;
                
                // Atualizar indicadores de passo
                steps.forEach((step, index) => {
                    if (index + 1 <= currentStep) {
                        step.classList.add('active');
                    } else {
                        step.classList.remove('active');
                    }
                });
                
                // Mostrar/ocultar seções
                sections.forEach((section, index) => {
                    if (index + 1 === currentStep) {
                        section.classList.add('active');
                    } else {
                        section.classList.remove('active');
                    }
                });
                
                // Atualizar botões
                prevBtn.style.display = currentStep > 1 ? 'flex' : 'none';
                
                if (currentStep === totalSteps) {
                    nextBtn.style.display = 'none';
                    submitBtn.style.display = 'flex';
                } else {
                    nextBtn.style.display = 'flex';
                    submitBtn.style.display = 'none';
                }
            }
            
            // Event listeners para navegação
            nextBtn.addEventListener('click', function() {
                if (validateStep(currentStep)) {
                    if (currentStep < totalSteps) {
                        currentStep++;
                        updateProgress();
                        window.scrollTo({ top: 0, behavior: 'smooth' });
                    }
                }
            });
            
            prevBtn.addEventListener('click', function() {
                if (currentStep > 1) {
                    currentStep--;
                    updateProgress();
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                }
            });
            
            // Validar cada passo
            function validateStep(step) {
                switch(step) {
                    case 1:
                        return validatePersonalInfo();
                    case 2:
                        return validateAddress();
                    case 3:
                        return validateCredentials();
                    default:
                        return true;
                }
            }
            
            // Validações específicas
            function validatePersonalInfo() {
                const nome = document.getElementById('nome');
                const username = document.getElementById('username');
                const cargo = document.getElementById('cargo');
                
                if (!nome.value.trim()) {
                    showError(nome, 'Por favor, informe seu nome completo');
                    return false;
                }
                
                if (!username.value.trim() || username.value.length < 4) {
                    showError(username, 'Username deve ter pelo menos 4 caracteres');
                    return false;
                }
                
                if (!cargo.value) {
                    showError(cargo, 'Por favor, selecione um cargo');
                    return false;
                }
                
                return true;
            }
            
            function showError(element, message) {
                element.style.borderColor = 'var(--danger)';
                element.focus();
                
                // Mostrar toast de erro
                showToast(message, 'error');
                
                return false;
            }
            
            // Sistema de Endereço Dinâmico (mantido do original)
            const bairrosPorDistrito = <?php echo json_encode($bairrosPorDistrito); ?>;
            const distritosPorProvincia = <?php echo json_encode($distritosPorProvincia); ?>;
            
            const paisSelect = document.getElementById('pais');
            const enderecoMoçambique = document.getElementById('enderecoMoçambique');
            const distritoSelect = document.getElementById('distrito');
            const bairroSelect = document.getElementById('bairro');
            
            paisSelect.addEventListener('change', function() {
                if (this.value === 'Moçambique') {
                    enderecoMoçambique.style.display = 'block';
                    enderecoMoçambique.classList.add('animate__animated', 'animate__fadeIn');
                } else {
                    enderecoMoçambique.style.display = 'none';
                }
            });
            
            // Event listeners para províncias
            document.querySelectorAll('.provincia-radio').forEach(radio => {
                radio.addEventListener('change', function() {
                    if (this.checked) {
                        updateDistritos(this.value);
                    }
                });
            });
            
            function updateDistritos(provincia) {
                distritoSelect.innerHTML = '<option value="">Selecione o Distrito</option>';
                distritoSelect.disabled = false;
                
                if (distritosPorProvincia[provincia]) {
                    distritosPorProvincia[provincia].forEach(distrito => {
                        const option = document.createElement('option');
                        option.value = distrito;
                        option.textContent = distrito;
                        distritoSelect.appendChild(option);
                    });
                }
            }
            
            distritoSelect.addEventListener('change', function() {
                updateBairros(this.value);
            });
            
            function updateBairros(distrito) {
                bairroSelect.innerHTML = '<option value="">Selecione o Bairro</option>';
                bairroSelect.disabled = false;
                
                if (bairrosPorDistrito[distrito]) {
                    bairrosPorDistrito[distrito].forEach(bairro => {
                        const option = document.createElement('option');
                        option.value = bairro;
                        option.textContent = bairro;
                        bairroSelect.appendChild(option);
                    });
                }
            }
            
            // Upload de Foto de Perfil
            const fotoPerfil = document.getElementById('foto_perfil');
            const avatarPreview = document.getElementById('avatarPreview');
            
            fotoPerfil.addEventListener('change', function() {
                if (this.files && this.files[0]) {
                    const reader = new FileReader();
                    
                    reader.onload = function(e) {
                        avatarPreview.innerHTML = `<img src="${e.target.result}" alt="Preview">`;
                        avatarPreview.classList.add('animate__animated', 'animate__pulse');
                        
                        setTimeout(() => {
                            avatarPreview.classList.remove('animate__pulse');
                        }, 1000);
                    }
                    
                    reader.readAsDataURL(this.files[0]);
                }
            });
            
            // Sistema de Força de Senha
            const senhaInput = document.getElementById('senha');
            const confirmSenhaInput = document.getElementById('confirmar_senha');
            const strengthFill = document.getElementById('strengthFill');
            const strengthText = document.getElementById('strengthText');
            
            senhaInput.addEventListener('input', function() {
                const password = this.value;
                const strength = calculatePasswordStrength(password);
                
                strengthFill.style.width = `${strength.score * 20}%`;
                
                switch(strength.score) {
                    case 1:
                        strengthFill.style.backgroundColor = '#ff4757';
                        strengthText.textContent = 'Muito Fraca';
                        break;
                    case 2:
                        strengthFill.style.backgroundColor = '#ff6348';
                        strengthText.textContent = 'Fraca';
                        break;
                    case 3:
                        strengthFill.style.backgroundColor = '#ffa502';
                        strengthText.textContent = 'Moderada';
                        break;
                    case 4:
                        strengthFill.style.backgroundColor = '#2ed573';
                        strengthText.textContent = 'Forte';
                        break;
                    case 5:
                        strengthFill.style.backgroundColor = '#20bf6b';
                        strengthText.textContent = 'Muito Forte';
                        break;
                    default:
                        strengthFill.style.backgroundColor = '#e9ecef';
                        strengthText.textContent = 'Força da senha';
                }
                
                // Verificar correspondência
                checkPasswordMatch();
            });
            
            confirmSenhaInput.addEventListener('input', checkPasswordMatch);
            
            function checkPasswordMatch() {
                const passwordMatch = document.getElementById('passwordMatch');
                
                if (!confirmSenhaInput.value) {
                    passwordMatch.textContent = '';
                    return;
                }
                
                if (senhaInput.value === confirmSenhaInput.value) {
                    passwordMatch.innerHTML = '<i class="fas fa-check-circle" style="color: var(--success);"></i> Senhas coincidem';
                    confirmSenhaInput.style.borderColor = 'var(--success)';
                } else {
                    passwordMatch.innerHTML = '<i class="fas fa-times-circle" style="color: var(--danger);"></i> Senhas não coincidem';
                    confirmSenhaInput.style.borderColor = 'var(--danger)';
                }
            }
            
            function calculatePasswordStrength(password) {
                let score = 0;
                const feedback = [];
                
                if (password.length >= 8) score++;
                if (/[a-z]/.test(password) && /[A-Z]/.test(password)) score++;
                if (/\d/.test(password)) score++;
                if (/[^a-zA-Z0-9]/.test(password)) score++;
                if (password.length >= 12) score++;
                
                return { score, feedback };
            }
            
            // Mostrar/Ocultar Senha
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
            
            // Sistema de Toast (Notificações)
            function showToast(message, type = 'info') {
                const toast = document.createElement('div');
                toast.className = `toast toast-${type} animate__animated animate__fadeInUp`;
                toast.innerHTML = `
                    <i class="fas fa-${type === 'error' ? 'exclamation-circle' : 'check-circle'}"></i>
                    <span>${message}</span>
                `;
                
                Object.assign(toast.style, {
                    position: 'fixed',
                    top: '20px',
                    right: '20px',
                    background: type === 'error' ? 'var(--danger)' : 'var(--success)',
                    color: 'white',
                    padding: '15px 20px',
                    borderRadius: '8px',
                    display: 'flex',
                    alignItems: 'center',
                    gap: '10px',
                    zIndex: '9999',
                    boxShadow: '0 5px 15px rgba(0,0,0,0.1)'
                });
                
                document.body.appendChild(toast);
                
                setTimeout(() => {
                    toast.classList.add('animate__fadeOut');
                    setTimeout(() => toast.remove(), 500);
                }, 3000);
            }
            
            // Validação em tempo real do email
            const emailInput = document.getElementById('email');
            const emailCheck = document.getElementById('emailCheck');
            
            emailInput.addEventListener('blur', function() {
                const email = this.value;
                if (email && isValidEmail(email)) {
                    emailCheck.style.color = 'var(--success)';
                    emailInput.style.borderColor = 'var(--success)';
                } else if (email) {
                    emailCheck.style.color = 'var(--danger)';
                    emailInput.style.borderColor = 'var(--danger)';
                }
            });
            
            function isValidEmail(email) {
                return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
            }
            
            // Validação em tempo real do username
            const usernameInput = document.getElementById('username');
            const usernameCheck = document.getElementById('usernameCheck');
            
            usernameInput.addEventListener('blur', function() {
                const username = this.value;
                if (username && username.length >= 4) {
                    usernameCheck.style.color = 'var(--success)';
                    usernameInput.style.borderColor = 'var(--success)';
                } else if (username) {
                    usernameCheck.style.color = 'var(--danger)';
                    usernameInput.style.borderColor = 'var(--danger)';
                }
            });
            
            // Efeito de transição para login
            document.getElementById('loginLink').addEventListener('click', function(e) {
                e.preventDefault();
                document.querySelector('.glass-container').classList.add('animate__fadeOut');
                
                setTimeout(() => {
                    window.location.href = 'login.php';
                }, 500);
            });
        });
    </script>
</body>
</html>