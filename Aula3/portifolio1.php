<?php
session_start();
require 'db.php';
require 'auth.php';

// Verificar se o usuário está logado
if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit();
}

// Carregar dados do usuário
$usuario_id = $_SESSION['usuario_id'];
$query = "SELECT * FROM usuarios WHERE id = ?";
$stmt = $mysqli->prepare($query);
$stmt->bind_param("i", $usuario_id);
$stmt->execute();
$result = $stmt->get_result();
$usuario = $result->fetch_assoc();

if (!$usuario) {
    die("Usuário não encontrado!");
}

// Carregar atividades do usuário para a seção de histórico
$query_atividades = "SELECT * FROM logs WHERE usuario_id = ? ORDER BY data_registro DESC LIMIT 5";
$stmt_atividades = $mysqli->prepare($query_atividades);
$stmt_atividades->bind_param("i", $usuario_id);
$stmt_atividades->execute();
$atividades = $stmt_atividades->get_result();

// Carregar projetos do portfólio
$query_projetos = "SELECT * FROM projetos WHERE usuario_id = ? ORDER BY data_criacao DESC";
$stmt_projetos = $mysqli->prepare($query_projetos);
$stmt_projetos->bind_param("i", $usuario_id);
$stmt_projetos->execute();
$projetos = $stmt_projetos->get_result();

// Processar atualização do perfil
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Dados básicos
    $nome = $mysqli->real_escape_string($_POST['nome'] ?? $usuario['nome']);
    $email = $mysqli->real_escape_string($_POST['email'] ?? $usuario['email']);
    $apelido = $mysqli->real_escape_string($_POST['apelido'] ?? $usuario['apelido']);
    $data_nascimento = $mysqli->real_escape_string($_POST['data_nascimento'] ?? $usuario['data_nascimento']);
    $sexo = $mysqli->real_escape_string($_POST['sexo'] ?? $usuario['sexo']);
    $username = $mysqli->real_escape_string($_POST['username'] ?? $usuario['username']);
    $pais = $mysqli->real_escape_string($_POST['pais'] ?? $usuario['pais']);
    $provincia = $mysqli->real_escape_string($_POST['provincia'] ?? $usuario['provincia']);
    $distrito = $mysqli->real_escape_string($_POST['distrito'] ?? $usuario['distrito']);
    $bairro = $mysqli->real_escape_string($_POST['bairro'] ?? $usuario['bairro']);
    $telefone = $mysqli->real_escape_string($_POST['telefone'] ?? $usuario['telefone']);
    $sobre_mim = $mysqli->real_escape_string($_POST['sobre_mim'] ?? $usuario['sobre_mim']);
    
    // Processar senha
    $senha = $usuario['senha'];
    if (!empty($_POST['senha'])) {
        if ($_POST['senha'] === $_POST['confirmar_senha']) {
            $senha = password_hash($_POST['senha'], PASSWORD_DEFAULT);
        } else {
            $_SESSION['mensagem_erro'] = "As senhas não coincidem!";
            header("Location: portfolio.php");
            exit();
        }
    }
    
    // Processar foto de perfil
    $foto_perfil = $usuario['foto_perfil'];
    if (isset($_FILES['foto_perfil']) && $_FILES['foto_perfil']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = 'uploads/perfil/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        
        // Validar tipo de arquivo
        $extensao = strtolower(pathinfo($_FILES['foto_perfil']['name'], PATHINFO_EXTENSION));
        $extensoes_permitidas = ['jpg', 'jpeg', 'png', 'gif'];
        
        if (!in_array($extensao, $extensoes_permitidas)) {
            $_SESSION['mensagem_erro'] = "Formato de arquivo não permitido. Use JPG, PNG ou GIF.";
            header("Location: portfolio.php");
            exit();
        }
        
        // Validar tamanho do arquivo (máximo 2MB)
        if ($_FILES['foto_perfil']['size'] > 2097152) {
            $_SESSION['mensagem_erro'] = "O arquivo é muito grande. Tamanho máximo: 2MB.";
            header("Location: portfolio.php");
            exit();
        }
        
        $nome_arquivo = 'perfil_' . $usuario_id . '_' . time() . '.' . $extensao;
        $caminho_completo = $upload_dir . $nome_arquivo;
        
        if (move_uploaded_file($_FILES['foto_perfil']['tmp_name'], $caminho_completo)) {
            // Remover foto antiga se existir
            if ($foto_perfil && file_exists($foto_perfil)) {
                unlink($foto_perfil);
            }
            $foto_perfil = $caminho_completo;
        }
    }
    
    // Processar projetos do portfólio
    $projetos_atualizados = [];
    if (isset($_POST['projetos'])) {
        foreach ($_POST['projetos'] as $projeto_id => $dados_projeto) {
            $projeto_id = intval($projeto_id);
            $titulo = $mysqli->real_escape_string($dados_projeto['titulo']);
            $descricao = $mysqli->real_escape_string($dados_projeto['descricao']);
            $categoria = $mysqli->real_escape_string($dados_projeto['categoria']);
            
            // Verificar se é um projeto existente ou novo
            if ($projeto_id > 0) {
                $query_update_projeto = "UPDATE projetos SET 
                                        titulo = ?, 
                                        descricao = ?, 
                                        categoria = ?, 
                                        data_atualizacao = NOW() 
                                        WHERE id = ? AND usuario_id = ?";
                $stmt_update = $mysqli->prepare($query_update_projeto);
                $stmt_update->bind_param("sssii", $titulo, $descricao, $categoria, $projeto_id, $usuario_id);
                $stmt_update->execute();
                $projetos_atualizados[] = $projeto_id;
            } else {
                $query_insert_projeto = "INSERT INTO projetos 
                                        (usuario_id, titulo, descricao, categoria, data_criacao, data_atualizacao) 
                                        VALUES (?, ?, ?, ?, NOW(), NOW())";
                $stmt_insert = $mysqli->prepare($query_insert_projeto);
                $stmt_insert->bind_param("isss", $usuario_id, $titulo, $descricao, $categoria);
                $stmt_insert->execute();
                $projetos_atualizados[] = $mysqli->insert_id;
            }
            
            // Processar imagem do projeto se enviada
            if (isset($_FILES['projetos'][$projeto_id]['imagem']) && $_FILES['projetos'][$projeto_id]['imagem']['error'] === UPLOAD_ERR_OK) {
                $projeto_id = $projeto_id > 0 ? $projeto_id : $mysqli->insert_id;
                $this->processarImagemProjeto($projeto_id, $_FILES['projetos'][$projeto_id]['imagem'], $mysqli, $usuario_id);
            }
        }
    }
    
    // Remover projetos não incluídos no formulário
    $query_remover_projetos = "DELETE FROM projetos WHERE usuario_id = ?";
    if (!empty($projetos_atualizados)) {
        $query_remover_projetos .= " AND id NOT IN (" . implode(",", $projetos_atualizados) . ")";
    }
    $stmt_remover = $mysqli->prepare($query_remover_projetos);
    $stmt_remover->bind_param("i", $usuario_id);
    $stmt_remover->execute();
    
    // Atualizar dados no banco
    $query_update = "UPDATE usuarios SET 
                    nome = ?, 
                    email = ?, 
                    senha = ?, 
                    apelido = ?, 
                    data_nascimento = ?, 
                    sexo = ?, 
                    username = ?, 
                    pais = ?, 
                    provincia = ?, 
                    distrito = ?, 
                    bairro = ?, 
                    foto_perfil = ?, 
                    telefone = ?,
                    sobre_mim = ?,
                    data_atualizacao = NOW() 
                    WHERE id = ?";
    
    $stmt_update = $mysqli->prepare($query_update);
    $stmt_update->bind_param("ssssssssssssssi", 
        $nome, $email, $senha, $apelido, $data_nascimento, $sexo, 
        $username, $pais, $provincia, $distrito, $bairro, $foto_perfil, $telefone, $sobre_mim, $usuario_id);
    
    if ($stmt_update->execute()) {
        // Registrar atividade
        $acao = "Atualizou o perfil do portfólio";
        $query_log = "INSERT INTO logs (usuario_id, acao, data_registro) VALUES (?, ?, NOW())";
        $stmt_log = $mysqli->prepare($query_log);
        $stmt_log->bind_param("is", $usuario_id, $acao);
        $stmt_log->execute();
        
        $_SESSION['mensagem_sucesso'] = "Portfólio atualizado com sucesso!";
        $_SESSION['usuario_nome'] = $nome;
        
        // Atualizar dados na sessão
        $usuario['nome'] = $nome;
        $usuario['email'] = $email;
        $usuario['apelido'] = $apelido;
        $usuario['data_nascimento'] = $data_nascimento;
        $usuario['sexo'] = $sexo;
        $usuario['username'] = $username;
        $usuario['pais'] = $pais;
        $usuario['provincia'] = $provincia;
        $usuario['distrito'] = $distrito;
        $usuario['bairro'] = $bairro;
        $usuario['foto_perfil'] = $foto_perfil;
        $usuario['telefone'] = $telefone;
        $usuario['sobre_mim'] = $sobre_mim;
        
        header("Location: portfolio.php");
        exit();
    } else {
        $_SESSION['mensagem_erro'] = "Erro ao atualizar portfólio: " . $mysqli->error;
        header("Location: portfolio.php");
        exit();
    }
}

// Função para processar imagem do projeto
function processarImagemProjeto($projeto_id, $arquivo_imagem, $mysqli, $usuario_id) {
    $upload_dir = 'uploads/projetos/';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }
    
    // Validar tipo de arquivo
    $extensao = strtolower(pathinfo($arquivo_imagem['name'], PATHINFO_EXTENSION));
    $extensoes_permitidas = ['jpg', 'jpeg', 'png', 'gif'];
    
    if (!in_array($extensao, $extensoes_permitidas)) {
        $_SESSION['mensagem_erro'] = "Formato de arquivo não permitido para projeto. Use JPG, PNG ou GIF.";
        header("Location: portfolio.php");
        exit();
    }
    
    // Validar tamanho do arquivo (máximo 3MB)
    if ($arquivo_imagem['size'] > 3145728) {
        $_SESSION['mensagem_erro'] = "O arquivo do projeto é muito grande. Tamanho máximo: 3MB.";
        header("Location: portfolio.php");
        exit();
    }
    
    $nome_arquivo = 'projeto_' . $projeto_id . '_' . time() . '.' . $extensao;
    $caminho_completo = $upload_dir . $nome_arquivo;
    
    if (move_uploaded_file($arquivo_imagem['tmp_name'], $caminho_completo)) {
        // Obter imagem atual do projeto
        $query_imagem = "SELECT imagem FROM projetos WHERE id = ? AND usuario_id = ?";
        $stmt_imagem = $mysqli->prepare($query_imagem);
        $stmt_imagem->bind_param("ii", $projeto_id, $usuario_id);
        $stmt_imagem->execute();
        $result_imagem = $stmt_imagem->get_result();
        $projeto = $result_imagem->fetch_assoc();
        
        // Remover imagem antiga se existir
        if ($projeto && $projeto['imagem'] && file_exists($projeto['imagem'])) {
            unlink($projeto['imagem']);
        }
        
        // Atualizar caminho da imagem no banco
        $query_update_imagem = "UPDATE projetos SET imagem = ? WHERE id = ? AND usuario_id = ?";
        $stmt_update_imagem = $mysqli->prepare($query_update_imagem);
        $stmt_update_imagem->bind_param("sii", $caminho_completo, $projeto_id, $usuario_id);
        $stmt_update_imagem->execute();
    }
}

// Carregar habilidades do banco de dados
$query_habilidades = "SELECT * FROM habilidades WHERE usuario_id = ?";
$stmt_habilidades = $mysqli->prepare($query_habilidades);
$stmt_habilidades->bind_param("i", $usuario_id);
$stmt_habilidades->execute();
$habilidades_result = $stmt_habilidades->get_result();
$habilidades = [];

while ($habilidade = $habilidades_result->fetch_assoc()) {
    $habilidades[$habilidade['categoria']][] = $habilidade;
}

// Carregar experiências profissionais
$query_experiencias = "SELECT * FROM experiencias WHERE usuario_id = ? ORDER BY data_inicio DESC";
$stmt_experiencias = $mysqli->prepare($query_experiencias);
$stmt_experiencias->bind_param("i", $usuario_id);
$stmt_experiencias->execute();
$experiencias = $stmt_experiencias->get_result();

// Se o usuário não tiver informações de "sobre mim", usar um texto padrão
if (empty($usuario['sobre_mim'])) {
    $usuario['sobre_mim'] = "Profissional dedicado com experiência em " . htmlspecialchars($usuario['cargo']) . 
                            ", atuando na área com comprometimento e buscando constantemente aprimorar minhas habilidades.";
}
?>




<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portfólio Profissional - <?= htmlspecialchars($usuario['nome']) ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        :root {
            --primary-color: #1a73e8;
            --primary-dark: #0d47a1;
            --secondary-color: #f8f9fa;
            --text-color: #333;
            --light-text: #777;
            --white: #ffffff;
            --shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            --transition: all 0.3s ease;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background-color: var(--secondary-color);
            color: var(--text-color);
            line-height: 1.6;
        }

        /* Animations */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }

        .animated {
            animation: fadeIn 0.6s ease-out;
        }

        .pulse:hover {
            animation: pulse 1.5s infinite;
        }

        /* Header */
        .portfolio-header {
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            color: var(--white);
            padding: 2rem 0;
            text-align: center;
            box-shadow: var(--shadow);
            position: relative;
            overflow: hidden;
        }

        .portfolio-header::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, rgba(255,255,255,0) 70%);
            transform: rotate(30deg);
            z-index: 1;
        }

        .header-content {
            position: relative;
            z-index: 2;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }

        .profile-avatar {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            border: 5px solid var(--white);
            object-fit: cover;
            margin: 0 auto 1rem;
            display: block;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.2);
            transition: var(--transition);
        }

        .profile-avatar:hover {
            transform: scale(1.05);
        }

        .profile-name {
            font-size: 2.5rem;
            margin-bottom: 0.5rem;
            font-weight: 700;
        }

        .profile-title {
            font-size: 1.2rem;
            opacity: 0.9;
            margin-bottom: 1.5rem;
        }

        .social-links {
            display: flex;
            justify-content: center;
            gap: 1rem;
            margin-bottom: 1.5rem;
        }

        .social-link {
            color: var(--white);
            font-size: 1.5rem;
            transition: var(--transition);
        }

        .social-link:hover {
            transform: translateY(-3px);
            color: rgba(255, 255, 255, 0.8);
        }

        .contact-btn {
            display: inline-block;
            background-color: var(--white);
            color: var(--primary-color);
            padding: 0.8rem 2rem;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 600;
            transition: var(--transition);
            box-shadow: var(--shadow);
            margin-top: 1rem;
        }

        .contact-btn:hover {
            background-color: rgba(255, 255, 255, 0.9);
            transform: translateY(-3px);
        }

        /* Main Content */
        .container {
            max-width: 1200px;
            margin: 2rem auto;
            padding: 0 20px;
        }

        .section {
            background-color: var(--white);
            border-radius: 10px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: var(--shadow);
            transition: var(--transition);
        }

        .section:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
        }

        .section-title {
            font-size: 1.8rem;
            margin-bottom: 1.5rem;
            color: var(--primary-color);
            position: relative;
            padding-bottom: 0.5rem;
        }

        .section-title::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 60px;
            height: 3px;
            background-color: var(--primary-color);
        }

        /* About Section */
        .about-text {
            margin-bottom: 1.5rem;
            text-align: justify;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-top: 1.5rem;
        }

        .info-item {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .info-icon {
            color: var(--primary-color);
            font-size: 1.5rem;
            min-width: 30px;
        }

        /* Skills Section */
        .skills-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1.5rem;
        }

        .skill-category {
            margin-bottom: 1.5rem;
        }

        .skill-category h4 {
            margin-bottom: 0.8rem;
            color: var(--primary-dark);
        }

        .skill-item {
            margin-bottom: 0.8rem;
        }

        .skill-name {
            display: flex;
            justify-content: space-between;
            margin-bottom: 0.3rem;
        }

        .skill-bar {
            height: 8px;
            background-color: #e0e0e0;
            border-radius: 4px;
            overflow: hidden;
        }

        .skill-progress {
            height: 100%;
            background: linear-gradient(90deg, var(--primary-color), var(--primary-dark));
            border-radius: 4px;
            transition: width 1s ease-in-out;
        }

        /* Experience Section */
        .timeline {
            position: relative;
            padding-left: 50px;
        }

        .timeline::before {
            content: '';
            position: absolute;
            top: 0;
            left: 20px;
            height: 100%;
            width: 2px;
            background-color: var(--primary-color);
        }

        .timeline-item {
            position: relative;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid #eee;
        }

        .timeline-item:last-child {
            border-bottom: none;
        }

        .timeline-icon {
            position: absolute;
            left: -40px;
            top: 0;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background-color: var(--primary-color);
            color: var(--white);
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 0 0 5px var(--secondary-color);
        }

        .timeline-date {
            font-size: 0.9rem;
            color: var(--light-text);
            margin-bottom: 0.5rem;
        }

        .timeline-title {
            font-size: 1.2rem;
            margin-bottom: 0.5rem;
            color: var(--primary-dark);
        }

        .timeline-company {
            font-weight: 600;
            margin-bottom: 0.5rem;
        }

        .timeline-description {
            color: var(--light-text);
        }

        /* Portfolio Section */
        .portfolio-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 1.5rem;
        }

        .portfolio-item {
            position: relative;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: var(--shadow);
            transition: var(--transition);
            height: 250px;
        }

        .portfolio-item:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.15);
        }

        .portfolio-img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: var(--transition);
        }

        .portfolio-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(26, 115, 232, 0.9);
            color: var(--white);
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            opacity: 0;
            transition: var(--transition);
            padding: 20px;
            text-align: center;
        }

        .portfolio-item:hover .portfolio-overlay {
            opacity: 1;
        }

        .portfolio-title {
            font-size: 1.3rem;
            margin-bottom: 0.5rem;
            transform: translateY(20px);
            transition: var(--transition);
        }

        .portfolio-category {
            font-size: 0.9rem;
            margin-bottom: 1rem;
            transform: translateY(20px);
            transition: var(--transition);
            opacity: 0.9;
        }

        .portfolio-link {
            color: var(--white);
            font-size: 0.9rem;
            text-decoration: none;
            border: 1px solid var(--white);
            padding: 0.5rem 1rem;
            border-radius: 50px;
            transition: var(--transition);
            transform: translateY(20px);
        }

        .portfolio-link:hover {
            background-color: var(--white);
            color: var(--primary-color);
        }

        .portfolio-item:hover .portfolio-title,
        .portfolio-item:hover .portfolio-category,
        .portfolio-item:hover .portfolio-link {
            transform: translateY(0);
        }

        /* Contact Section */
        .contact-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 2rem;
        }

        .contact-info {
            margin-bottom: 1.5rem;
        }

        .contact-form .form-group {
            margin-bottom: 1.5rem;
        }

        .form-control {
            width: 100%;
            padding: 0.8rem 1rem;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 1rem;
            transition: var(--transition);
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(26, 115, 232, 0.2);
        }

        textarea.form-control {
            min-height: 150px;
            resize: vertical;
        }

        .submit-btn {
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            color: var(--white);
            border: none;
            padding: 0.8rem 2rem;
            border-radius: 50px;
            cursor: pointer;
            font-size: 1rem;
            font-weight: 600;
            transition: var(--transition);
            box-shadow: var(--shadow);
        }

        .submit-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 12px rgba(0, 0, 0, 0.15);
        }

        /* Footer */
        .portfolio-footer {
            background-color: var(--primary-dark);
            color: var(--white);
            text-align: center;
            padding: 2rem 0;
            margin-top: 3rem;
        }

        .footer-text {
            margin-bottom: 1rem;
        }

        .back-to-top {
            display: inline-block;
            background-color: var(--white);
            color: var(--primary-color);
            width: 40px;
            height: 40px;
            border-radius: 50%;
            line-height: 40px;
            text-align: center;
            margin-top: 1rem;
            transition: var(--transition);
        }

        .back-to-top:hover {
            transform: translateY(-3px);
        }

        /* Responsive */
        @media (max-width: 768px) {
            .profile-name {
                font-size: 2rem;
            }
            
            .section-title {
                font-size: 1.5rem;
            }
            
            .timeline {
                padding-left: 30px;
            }
            
            .timeline-icon {
                left: -30px;
                width: 30px;
                height: 30px;
                font-size: 0.8rem;
            }
        }

        @media (max-width: 480px) {
            .profile-avatar {
                width: 120px;
                height: 120px;
            }
            
            .profile-name {
                font-size: 1.8rem;
            }
            
            .section {
                padding: 1.5rem;
            }
        }
    </style>
</head>
<body>
    <!-- Header Section -->
    <header class="portfolio-header animated">
        <div class="header-content">
            <?php if (!empty($usuario['foto_perfil'])): ?>
                <img src="<?= htmlspecialchars($usuario['foto_perfil']) ?>" alt="Profile Photo" class="profile-avatar pulse">
            <?php else: ?>
                <div class="profile-avatar pulse" style="background-color: var(--white); display: flex; align-items: center; justify-content: center;">
                    <i class="fas fa-user" style="font-size: 3rem; color: var(--primary-color);"></i>
                </div>
            <?php endif; ?>
            
            <h1 class="profile-name"><?= htmlspecialchars($usuario['nome']) ?></h1>
            <h2 class="profile-title"><?= htmlspecialchars(ucfirst($usuario['cargo'])) ?></h2>
            
            <div class="social-links">
                <a href="#" class="social-link"><i class="fab fa-linkedin"></i></a>
                <a href="#" class="social-link"><i class="fab fa-github"></i></a>
                <a href="#" class="social-link"><i class="fab fa-twitter"></i></a>
                <a href="#" class="social-link"><i class="fab fa-instagram"></i></a>
            </div>
            
            <a href="#contact" class="contact-btn pulse">Contate-me</a>
        </div>
    </header>

    <!-- Main Content -->
    <div class="container">
        <!-- About Section -->
        <section id="about" class="section animated">
            <h3 class="section-title">Sobre Mim</h3>
            <div class="about-text">
                <p>Profissional dedicado com experiência em <?= htmlspecialchars($usuario['cargo']) ?>, atuando na área com comprometimento e buscando constantemente aprimorar minhas habilidades para contribuir com o crescimento da organização.</p>
            </div>
            
            <div class="info-grid">
                <div class="info-item">
                    <div class="info-icon">
                        <i class="fas fa-user"></i>
                    </div>
                    <div>
                        <h4>Nome</h4>
                        <p><?= htmlspecialchars($usuario['nome']) ?></p>
                    </div>
                </div>
                
                <div class="info-item">
                    <div class="info-icon">
                        <i class="fas fa-calendar-alt"></i>
                    </div>
                    <div>
                        <h4>Data de Nascimento</h4>
                        <p><?= !empty($usuario['data_nascimento']) ? date('d/m/Y', strtotime($usuario['data_nascimento'])) : 'Não informado' ?></p>
                    </div>
                </div>
                
                <div class="info-item">
                    <div class="info-icon">
                        <i class="fas fa-envelope"></i>
                    </div>
                    <div>
                        <h4>Email</h4>
                        <p><?= htmlspecialchars($usuario['email']) ?></p>
                    </div>
                </div>
                
                <div class="info-item">
                    <div class="info-icon">
                        <i class="fas fa-map-marker-alt"></i>
                    </div>
                    <div>
                        <h4>Localização</h4>
                        <p>
                            <?= !empty($usuario['bairro']) ? htmlspecialchars($usuario['bairro']) . ', ' : '' ?>
                            <?= !empty($usuario['distrito']) ? htmlspecialchars($usuario['distrito']) . ', ' : '' ?>
                            <?= !empty($usuario['provincia']) ? htmlspecialchars($usuario['provincia']) : '' ?>
                        </p>
                    </div>
                </div>
                
                <div class="info-item">
                    <div class="info-icon">
                        <i class="fas fa-briefcase"></i>
                    </div>
                    <div>
                        <h4>Cargo</h4>
                        <p><?= htmlspecialchars(ucfirst($usuario['cargo'])) ?></p>
                    </div>
                </div>
                
                <div class="info-item">
                    <div class="info-icon">
                        <i class="fas fa-sign-in-alt"></i>
                    </div>
                    <div>
                        <h4>Membro desde</h4>
                        <p><?= date('d/m/Y', strtotime($usuario['data_cadastro'])) ?></p>
                    </div>
                </div>
            </div>
        </section>

        <!-- Skills Section -->
        <section id="skills" class="section animated">
            <h3 class="section-title">Habilidades</h3>
            <div class="skills-container">
                <div class="skill-category">
                    <h4>Técnicas</h4>
                    
                    <div class="skill-item">
                        <div class="skill-name">
                            <span>Gestão de Sistemas</span>
                            <span>90%</span>
                        </div>
                        <div class="skill-bar">
                            <div class="skill-progress" style="width: 90%"></div>
                        </div>
                    </div>
                    
                    <div class="skill-item">
                        <div class="skill-name">
                            <span>Banco de Dados</span>
                            <span>85%</span>
                        </div>
                        <div class="skill-bar">
                            <div class="skill-progress" style="width: 85%"></div>
                        </div>
                    </div>
                    
                    <div class="skill-item">
                        <div class="skill-name">
                            <span>Desenvolvimento Web</span>
                            <span>75%</span>
                        </div>
                        <div class="skill-bar">
                            <div class="skill-progress" style="width: 75%"></div>
                        </div>
                    </div>
                </div>
                
                <div class="skill-category">
                    <h4>Profissionais</h4>
                    
                    <div class="skill-item">
                        <div class="skill-name">
                            <span>Liderança</span>
                            <span>88%</span>
                        </div>
                        <div class="skill-bar">
                            <div class="skill-progress" style="width: 88%"></div>
                        </div>
                    </div>
                    
                    <div class="skill-item">
                        <div class="skill-name">
                            <span>Comunicação</span>
                            <span>92%</span>
                        </div>
                        <div class="skill-bar">
                            <div class="skill-progress" style="width: 92%"></div>
                        </div>
                    </div>
                    
                    <div class="skill-item">
                        <div class="skill-name">
                            <span>Trabalho em Equipe</span>
                            <span>95%</span>
                        </div>
                        <div class="skill-bar">
                            <div class="skill-progress" style="width: 95%"></div>
                        </div>
                    </div>
                </div>
                
                <div class="skill-category">
                    <h4>Idiomas</h4>
                    
                    <div class="skill-item">
                        <div class="skill-name">
                            <span>Português</span>
                            <span>100%</span>
                        </div>
                        <div class="skill-bar">
                            <div class="skill-progress" style="width: 100%"></div>
                        </div>
                    </div>
                    
                    <div class="skill-item">
                        <div class="skill-name">
                            <span>Inglês</span>
                            <span>70%</span>
                        </div>
                        <div class="skill-bar">
                            <div class="skill-progress" style="width: 70%"></div>
                        </div>
                    </div>
                    
                    <div class="skill-item">
                        <div class="skill-name">
                            <span>Espanhol</span>
                            <span>50%</span>
                        </div>
                        <div class="skill-bar">
                            <div class="skill-progress" style="width: 50%"></div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Experience Section -->
        <section id="experience" class="section animated">
            <h3 class="section-title">Experiência Profissional</h3>
            
            <div class="timeline">
                <div class="timeline-item">
                    <div class="timeline-icon">
                        <i class="fas fa-briefcase"></i>
                    </div>
                    <div class="timeline-content">
                        <div class="timeline-date">2020 - Presente</div>
                        <h4 class="timeline-title"><?= htmlspecialchars(ucfirst($usuario['cargo'])) ?></h4>
                        <div class="timeline-company">Empresa Atual</div>
                        <p class="timeline-description">
                            Responsável por gerenciar sistemas e equipes, garantindo a eficiência operacional e a satisfação dos clientes.
                        </p>
                    </div>
                </div>
                
                <div class="timeline-item">
                    <div class="timeline-icon">
                        <i class="fas fa-briefcase"></i>
                    </div>
                    <div class="timeline-content">
                        <div class="timeline-date">2017 - 2020</div>
                        <h4 class="timeline-title">Cargo Anterior</h4>
                        <div class="timeline-company">Empresa Anterior</div>
                        <p class="timeline-description">
                            Desenvolvimento e manutenção de sistemas internos, com foco em melhorar processos e aumentar a produtividade.
                        </p>
                    </div>
                </div>
                
                <div class="timeline-item">
                    <div class="timeline-icon">
                        <i class="fas fa-briefcase"></i>
                    </div>
                    <div class="timeline-content">
                        <div class="timeline-date">2015 - 2017</div>
                        <h4 class="timeline-title">Primeiro Cargo</h4>
                        <div class="timeline-company">Primeira Empresa</div>
                        <p class="timeline-description">
                            Início da carreira profissional, adquirindo experiência prática e desenvolvendo habilidades técnicas.
                        </p>
                    </div>
                </div>
            </div>
        </section>

        <!-- Portfolio Section -->
        <section id="portfolio" class="section animated">
            <h3 class="section-title">Portfólio</h3>
            
            <div class="portfolio-grid">
                <div class="portfolio-item">
                    <img src="https://via.placeholder.com/600x400?text=Projeto+1" alt="Projeto 1" class="portfolio-img">
                    <div class="portfolio-overlay">
                        <h4 class="portfolio-title">Sistema de Gestão</h4>
                        <p class="portfolio-category">Desenvolvimento Web</p>
                        <a href="#" class="portfolio-link">Ver Detalhes</a>
                    </div>
                </div>
                
                <div class="portfolio-item">
                    <img src="https://via.placeholder.com/600x400?text=Projeto+2" alt="Projeto 2" class="portfolio-img">
                    <div class="portfolio-overlay">
                        <h4 class="portfolio-title">Aplicativo Mobile</h4>
                        <p class="portfolio-category">Desenvolvimento Mobile</p>
                        <a href="#" class="portfolio-link">Ver Detalhes</a>
                    </div>
                </div>
                
                <div class="portfolio-item">
                    <img src="https://via.placeholder.com/600x400?text=Projeto+3" alt="Projeto 3" class="portfolio-img">
                    <div class="portfolio-overlay">
                        <h4 class="portfolio-title">Dashboard Analytics</h4>
                        <p class="portfolio-category">Visualização de Dados</p>
                        <a href="#" class="portfolio-link">Ver Detalhes</a>
                    </div>
                </div>
            </div>
        </section>

        <!-- Contact Section -->
        <section id="contact" class="section animated">
            <h3 class="section-title">Contato</h3>
            
            <div class="contact-container">
                <div class="contact-info">
                    <div class="info-item">
                        <div class="info-icon">
                            <i class="fas fa-envelope"></i>
                        </div>
                        <div>
                            <h4>Email</h4>
                            <p><?= htmlspecialchars($usuario['email']) ?></p>
                        </div>
                    </div>
                    
                    <div class="info-item">
                        <div class="info-icon">
                            <i class="fas fa-phone"></i>
                        </div>
                        <div>
                            <h4>Telefone</h4>
                            <p>+258 84 123 4567</p>
                        </div>
                    </div>
                    
                    <div class="info-item">
                        <div class="info-icon">
                            <i class="fas fa-map-marker-alt"></i>
                        </div>
                        <div>
                            <h4>Localização</h4>
                            <p>
                                <?= !empty($usuario['bairro']) ? htmlspecialchars($usuario['bairro']) . ', ' : '' ?>
                                <?= !empty($usuario['distrito']) ? htmlspecialchars($usuario['distrito']) . ', ' : '' ?>
                                <?= !empty($usuario['provincia']) ? htmlspecialchars($usuario['provincia']) : '' ?>
                            </p>
                        </div>
                    </div>
                </div>
                
                <div class="contact-form">
                    <form action="#" method="POST">
                        <div class="form-group">
                            <input type="text" name="name" class="form-control" placeholder="Seu Nome" required>
                        </div>
                        
                        <div class="form-group">
                            <input type="email" name="email" class="form-control" placeholder="Seu Email" required>
                        </div>
                        
                        <div class="form-group">
                            <input type="text" name="subject" class="form-control" placeholder="Assunto" required>
                        </div>
                        
                        <div class="form-group">
                            <textarea name="message" class="form-control" placeholder="Sua Mensagem" required></textarea>
                        </div>
                        
                        <button type="submit" class="submit-btn pulse">Enviar Mensagem</button>
                    </form>
                </div>
            </div>
        </section>
    </div>

    <!-- Footer -->
    <footer class="portfolio-footer">
        <div class="footer-text">
            <p>&copy; <?= date('Y') ?> <?= htmlspecialchars($usuario['nome']) ?>. Todos os direitos reservados.</p>
        </div>
        
        <div class="social-links">
            <a href="#" class="social-link"><i class="fab fa-linkedin"></i></a>
            <a href="#" class="social-link"><i class="fab fa-github"></i></a>
            <a href="#" class="social-link"><i class="fab fa-twitter"></i></a>
            <a href="#" class="social-link"><i class="fab fa-instagram"></i></a>
        </div>
        
        <a href="#" class="back-to-top pulse"><i class="fas fa-arrow-up"></i></a>
    </footer>

    <script>
        // Animate skill bars on scroll
        document.addEventListener('DOMContentLoaded', function() {
            const skillBars = document.querySelectorAll('.skill-progress');
            
            const animateSkills = () => {
                skillBars.forEach(bar => {
                    const width = bar.parentElement.previousElementSibling.lastElementChild.textContent;
                    bar.style.width = '0';
                    setTimeout(() => {
                        bar.style.width = width;
                    }, 100);
                });
            };
            
            // Intersection Observer to trigger animation when section is in view
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        animateSkills();
                        observer.unobserve(entry.target);
                    }
                });
            }, { threshold: 0.5 });
            
            const skillsSection = document.getElementById('skills');
            if (skillsSection) {
                observer.observe(skillsSection);
            }
            
            // Smooth scrolling for anchor links
            document.querySelectorAll('a[href^="#"]').forEach(anchor => {
                anchor.addEventListener('click', function(e) {
                    e.preventDefault();
                    
                    const targetId = this.getAttribute('href');
                    const targetElement = document.querySelector(targetId);
                    
                    if (targetElement) {
                        window.scrollTo({
                            top: targetElement.offsetTop - 80,
                            behavior: 'smooth'
                        });
                    }
                });
            });
            
            // Back to top button
            const backToTop = document.querySelector('.back-to-top');
            if (backToTop) {
                window.addEventListener('scroll', function() {
                    if (window.pageYOffset > 300) {
                        backToTop.style.display = 'inline-block';
                    } else {
                        backToTop.style.display = 'none';
                    }
                });
            }
        });
    </script>
</body>
</html>