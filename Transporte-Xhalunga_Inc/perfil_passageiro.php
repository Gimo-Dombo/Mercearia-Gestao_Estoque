<?php
session_start();
require 'database.php';

// Verificar se o usuário está autenticado
if (!isset($_SESSION['usuario_id'])) {
    header('Location: login.php');
    exit();
}

$usuarioId = $_SESSION['usuario_id'];
$userType = $_SESSION['tipo_usuario'] ?? 'passageiro';

// Buscar informações completas do usuário
$sqlUser = "SELECT u.*, p.* 
            FROM usuarios u 
            LEFT JOIN passageiros p ON u.id = p.usuario_id 
            WHERE u.id = $usuarioId";
$resultUser = mysqli_query($conn, $sqlUser);

if ($resultUser && mysqli_num_rows($resultUser) > 0) {
    $userData = mysqli_fetch_assoc($resultUser);
    $_SESSION['nome'] = $userData['nome'];
    $_SESSION['foto_perfil'] = $userData['foto_perfil'] ?? 'imagens/default-profile.jpg';
} else {
    die("Erro: Usuário não encontrado no banco de dados.");
}

// Buscar estatísticas do passageiro
$sqlEstatisticas = "
    SELECT 
        COUNT(*) as total_viagens,
        SUM(CASE WHEN status = 'concluida' THEN 1 ELSE 0 END) as viagens_concluidas,
        SUM(CASE WHEN status = 'cancelada' THEN 1 ELSE 0 END) as viagens_canceladas,
        SUM(CASE WHEN status = 'andamento' THEN 1 ELSE 0 END) as viagens_andamento,
        SUM(preco) as total_gasto,
        AVG(avaliacao_motorista) as avaliacao_media
    FROM solicitacoes_viagem 
    WHERE usuario_id = $usuarioId
";

$estatisticas = mysqli_query($conn, $sqlEstatisticas)->fetch_assoc();

// Buscar últimas viagens
$sqlUltimasViagens = "
    SELECT sv.*, v.modelo, v.matricula, m.nome as motorista_nome
    FROM solicitacoes_viagem sv
    LEFT JOIN viaturas v ON sv.viatura_id = v.id
    LEFT JOIN motoristas1 m ON v.motorista_id = m.usuario_id
    WHERE sv.usuario_id = $usuarioId
    ORDER BY sv.data_solicitacao DESC
    LIMIT 3
";

$ultimasViagens = mysqli_query($conn, $sqlUltimasViagens);

// Processar atualização do perfil
$mensagem = '';
$erro = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['atualizar_perfil'])) {
    $nome = mysqli_real_escape_string($conn, $_POST['nome']);
    $telefone = mysqli_real_escape_string($conn, $_POST['telefone']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $data_nascimento = mysqli_real_escape_string($conn, $_POST['data_nascimento']);
    $genero = mysqli_real_escape_string($conn, $_POST['genero']);
    $morada = mysqli_real_escape_string($conn, $_POST['morada']);
    $bairro = mysqli_real_escape_string($conn, $_POST['bairro']);
    $cidade = mysqli_real_escape_string($conn, $_POST['cidade']);
    
    // Validar email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $mensagem = "Email inválido.";
        $erro = true;
    } else {
        // Atualizar dados na tabela usuarios
        $sqlUpdateUsuario = "UPDATE usuarios SET 
                            nome = '$nome', 
                            telefone = '$telefone', 
                            email = '$email',
                            data_nascimento = '$data_nascimento'
                            WHERE id = $usuarioId";
        
        if ($conn->query($sqlUpdateUsuario)) {
            // Verificar se já existe registro na tabela passageiros
            $sqlCheckPassageiro = "SELECT * FROM passageiros WHERE usuario_id = $usuarioId";
            $resultCheck = $conn->query($sqlCheckPassageiro);
            
            if ($resultCheck->num_rows > 0) {
                // Atualizar dados existentes
                $sqlUpdatePassageiro = "UPDATE passageiros SET 
                                      genero = '$genero', 
                                      morada = '$morada', 
                                      bairro = '$bairro', 
                                      cidade = '$cidade'
                                      WHERE usuario_id = $usuarioId";
            } else {
                // Inserir novos dados
                $sqlUpdatePassageiro = "INSERT INTO passageiros 
                                      (usuario_id, genero, morada, bairro, cidade) 
                                      VALUES ($usuarioId, '$genero', '$morada', '$bairro', '$cidade')";
            }
            
            if ($conn->query($sqlUpdatePassageiro)) {
                $mensagem = "Perfil atualizado com sucesso!";
                // Atualizar dados na sessão
                $_SESSION['nome'] = $nome;
                // Recarregar dados do usuário
                $resultUser = mysqli_query($conn, $sqlUser);
                $userData = mysqli_fetch_assoc($resultUser);
            } else {
                $mensagem = "Erro ao atualizar dados do passageiro: " . $conn->error;
                $erro = true;
            }
        } else {
            $mensagem = "Erro ao atualizar dados do usuário: " . $conn->error;
            $erro = true;
        }
    }
}

// Processar upload de foto de perfil
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['foto_perfil'])) {
    $target_dir = "uploads/";
    if (!is_dir($target_dir)) {
        mkdir($target_dir, 0755, true);
    }
    
    $file = $_FILES['foto_perfil'];
    $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];
    $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    
    if (in_array($file_extension, $allowed_extensions)) {
        if ($file['size'] <= 2097152) { // 2MB máximo
            $target_file = $target_dir . uniqid("profile_") . '.' . $file_extension;
            if (move_uploaded_file($file["tmp_name"], $target_file)) {
                // Atualizar no banco de dados
                $target_file_escaped = $conn->real_escape_string($target_file);
                $sqlUpdateFoto = "UPDATE usuarios SET foto_perfil = '$target_file_escaped' WHERE id = $usuarioId";
                
                if ($conn->query($sqlUpdateFoto)) {
                    $_SESSION['foto_perfil'] = $target_file;
                    $userData['foto_perfil'] = $target_file;
                    $mensagem = "Foto de perfil atualizada com sucesso!";
                } else {
                    $mensagem = "Erro ao atualizar foto no banco de dados.";
                    $erro = true;
                }
            } else {
                $mensagem = "Erro ao fazer upload da foto.";
                $erro = true;
            }
        } else {
            $mensagem = "A imagem deve ter no máximo 2MB.";
            $erro = true;
        }
    } else {
        $mensagem = "Formato de arquivo inválido. Permitidos: JPG, JPEG, PNG, GIF.";
        $erro = true;
    }
}

// Processar alteração de senha
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['alterar_senha'])) {
    $senha_atual = mysqli_real_escape_string($conn, $_POST['senha_atual']);
    $nova_senha = mysqli_real_escape_string($conn, $_POST['nova_senha']);
    $confirmar_senha = mysqli_real_escape_string($conn, $_POST['confirmar_senha']);
    
    // Verificar se a senha atual está correta
    $sqlSenha = "SELECT senha FROM usuarios WHERE id = $usuarioId";
    $resultSenha = $conn->query($sqlSenha);
    
    if ($resultSenha && $row = $resultSenha->fetch_assoc()) {
        if (password_verify($senha_atual, $row['senha'])) {
            if ($nova_senha === $confirmar_senha) {
                if (strlen($nova_senha) >= 6) {
                    $nova_senha_hash = password_hash($nova_senha, PASSWORD_DEFAULT);
                    $sqlUpdateSenha = "UPDATE usuarios SET senha = '$nova_senha_hash' WHERE id = $usuarioId";
                    
                    if ($conn->query($sqlUpdateSenha)) {
                        $mensagem = "Senha alterada com sucesso!";
                    } else {
                        $mensagem = "Erro ao alterar senha: " . $conn->error;
                        $erro = true;
                    }
                } else {
                    $mensagem = "A nova senha deve ter pelo menos 6 caracteres.";
                    $erro = true;
                }
            } else {
                $mensagem = "As senhas não coincidem.";
                $erro = true;
            }
        } else {
            $mensagem = "Senha atual incorreta.";
            $erro = true;
        }
    } else {
        $mensagem = "Erro ao verificar senha.";
        $erro = true;
    }
}

// Código de logout
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: index.php');
    exit();
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Meu Perfil - Xhalunga Transportes</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-blue: #1a4b8c;
            --secondary-blue: #2d68b2;
            --light-blue: #e6f0ff;
            --accent-blue: #3a7bd5;
            --dark-blue: #0f2e56;
            --white: #ffffff;
            --light-gray: #f5f7fa;
            --medium-gray: #d1d8e0;
            --dark-gray: #68758e;
            --success: #28a745;
            --warning: #ffc107;
            --danger: #dc3545;
            --info: #17a2b8;
            --shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            --radius: 8px;
            --transition: all 0.3s ease;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background-color: var(--light-gray);
            color: #333;
            line-height: 1.6;
        }

        /* Top Bar */
        .top-bar {
            background: linear-gradient(135deg, var(--primary-blue), var(--dark-blue));
            color: var(--white);
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: var(--shadow);
            position: sticky;
            top: 0;
            z-index: 1000;
        }

        .top-bar h1 {
            font-size: 1.8rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .profile-img-small {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            border: 2px solid var(--white);
            object-fit: cover;
        }

        .user-info span {
            font-weight: 500;
        }

        .user-info a {
            color: var(--white);
            text-decoration: none;
            padding: 8px 15px;
            background-color: rgba(255, 255, 255, 0.2);
            border-radius: 20px;
            transition: var(--transition);
        }

        .user-info a:hover {
            background-color: rgba(255, 255, 255, 0.3);
        }

        /* Main Container */
        .main-container {
            display: flex;
            min-height: calc(100vh - 70px);
        }

        /* Sidebar */
        .sidebar {
            width: 280px;
            background: linear-gradient(to bottom, var(--secondary-blue), var(--primary-blue));
            color: var(--white);
            padding: 20px 0;
            box-shadow: var(--shadow);
            position: sticky;
            top: 70px;
            height: calc(100vh - 70px);
            overflow-y: auto;
        }

        .sidebar ul {
            list-style: none;
        }

        .sidebar li {
            margin-bottom: 5px;
        }

        .sidebar a {
            display: flex;
            align-items: center;
            padding: 12px 20px;
            color: var(--white);
            text-decoration: none;
            transition: var(--transition);
            border-left: 4px solid transparent;
        }

        .sidebar a i {
            margin-right: 15px;
            width: 20px;
            text-align: center;
        }

        .sidebar a:hover, .sidebar a.active {
            background-color: rgba(255, 255, 255, 0.1);
            border-left-color: var(--white);
        }

        /* Main Content */
        .content {
            flex: 1;
            padding: 30px;
        }

        .welcome-section {
            background: linear-gradient(to right, var(--primary-blue), var(--accent-blue));
            color: white;
            padding: 25px;
            border-radius: var(--radius);
            margin-bottom: 25px;
            box-shadow: var(--shadow);
        }

        .welcome-section h2 {
            color: white;
            margin-bottom: 10px;
            font-size: 1.8rem;
        }

        .welcome-section h6 {
            color: rgba(255, 255, 255, 0.9);
            margin-bottom: 15px;
            font-weight: 500;
        }

        /* Alertas */
        .alert {
            padding: 15px;
            border-radius: var(--radius);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .alert-success {
            background-color: rgba(40, 167, 69, 0.2);
            color: var(--success);
            border-left: 4px solid var(--success);
        }

        .alert-error {
            background-color: rgba(220, 53, 69, 0.2);
            color: var(--danger);
            border-left: 4px solid var(--danger);
        }

        /* Profile Container */
        .profile-container {
            display: grid;
            grid-template-columns: 1fr 2fr;
            gap: 25px;
            margin-bottom: 25px;
        }

        @media (max-width: 992px) {
            .profile-container {
                grid-template-columns: 1fr;
            }
        }

        /* Profile Card */
        .profile-card {
            background-color: var(--white);
            border-radius: var(--radius);
            padding: 25px;
            box-shadow: var(--shadow);
            text-align: center;
        }

        .profile-header {
            margin-bottom: 20px;
        }

        .profile-img-large {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            border: 3px solid var(--primary-blue);
            object-fit: cover;
            margin-bottom: 15px;
        }

        .profile-name {
            font-size: 1.5rem;
            font-weight: bold;
            color: var(--primary-blue);
            margin-bottom: 5px;
        }

        .profile-role {
            color: var(--dark-gray);
            font-size: 0.9rem;
        }

        .profile-stats {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
            margin-bottom: 20px;
        }

        .stat-item {
            text-align: center;
        }

        .stat-number {
            font-size: 1.5rem;
            font-weight: bold;
            color: var(--primary-blue);
            display: block;
        }

        .stat-label {
            font-size: 0.8rem;
            color: var(--dark-gray);
        }

        /* Info Card */
        .info-card {
            background-color: var(--white);
            border-radius: var(--radius);
            padding: 25px;
            box-shadow: var(--shadow);
        }

        .info-card h3 {
            color: var(--primary-blue);
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--light-blue);
        }

        /* Formulário */
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: var(--dark-gray);
        }

        .form-group input, .form-group select, .form-group textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid var(--medium-gray);
            border-radius: var(--radius);
            transition: var(--transition);
        }

        .form-group input:focus, .form-group select:focus, .form-group textarea:focus {
            outline: none;
            border-color: var(--primary-blue);
            box-shadow: 0 0 0 3px rgba(26, 75, 140, 0.1);
        }

        .file-input {
            position: relative;
        }

        .file-input input[type="file"] {
            position: absolute;
            left: 0;
            top: 0;
            opacity: 0;
            width: 100%;
            height: 100%;
            cursor: pointer;
        }

        .file-input label {
            display: block;
            padding: 12px;
            background-color: var(--light-blue);
            border: 1px dashed var(--primary-blue);
            border-radius: var(--radius);
            text-align: center;
            cursor: pointer;
            transition: var(--transition);
        }

        .file-input label:hover {
            background-color: var(--secondary-blue);
            color: white;
        }

        .file-name {
            margin-top: 8px;
            font-size: 0.9rem;
            color: var(--dark-gray);
        }

        /* Tabs */
        .tabs {
            display: flex;
            margin-bottom: 20px;
            border-bottom: 2px solid var(--light-blue);
        }

        .tab {
            padding: 12px 20px;
            cursor: pointer;
            background: none;
            border: none;
            font-weight: 500;
            color: var(--dark-gray);
            transition: var(--transition);
            border-bottom: 3px solid transparent;
        }

        .tab.active {
            color: var(--primary-blue);
            border-bottom-color: var(--primary-blue);
        }

        .tab-content {
            display: none;
        }

        .tab-content.active {
            display: block;
        }

        /* Viagens Recentes */
        .viagens-container {
            margin-top: 25px;
        }

        .viagem-item {
            background-color: var(--light-blue);
            border-radius: var(--radius);
            padding: 15px;
            margin-bottom: 10px;
        }

        .viagem-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }

        .viagem-rota {
            font-weight: bold;
            color: var(--primary-blue);
        }

        .viagem-data {
            color: var(--dark-gray);
            font-size: 0.9rem;
        }

        .viagem-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 10px;
        }

        .viagem-detail {
            display: flex;
            flex-direction: column;
        }

        .detail-label {
            font-size: 0.8rem;
            color: var(--dark-gray);
            margin-bottom: 2px;
        }

        .detail-value {
            font-weight: 500;
            color: var(--primary-blue);
        }

        /* Buttons */
        .btn {
            background-color: var(--primary-blue);
            color: var(--white);
            border: none;
            padding: 12px 25px;
            border-radius: var(--radius);
            cursor: pointer;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-weight: 500;
        }

        .btn:hover {
            background-color: var(--secondary-blue);
        }

        .btn-success {
            background-color: var(--success);
        }

        .btn-success:hover {
            background-color: #218838;
        }

        .btn-danger {
            background-color: var(--danger);
        }

        .btn-danger:hover {
            background-color: #c82333;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .top-bar {
                flex-direction: column;
                text-align: center;
                gap: 10px;
                padding: 15px;
            }
            
            .user-info {
                flex-direction: column;
            }
            
            .content {
                padding: 15px;
            }
            
            .tabs {
                flex-direction: column;
            }
            
            .tab {
                width: 100%;
                text-align: center;
            }
            
            .form-grid {
                grid-template-columns: 1fr;
            }
            
            .profile-stats {
                grid-template-columns: repeat(2, 1fr);
            }
        }
    </style>
</head>
<body>
    <header class="top-bar">
        <h1><i class="fas fa-user"></i> Xhalunga Transportes</h1>
        <div class="user-info">
            <img src="<?php echo htmlspecialchars($_SESSION['foto_perfil']); ?>" alt="Foto do Usuário" class="profile-img-small">
            <span>Bem-vindo, <?php echo htmlspecialchars($_SESSION['nome']); ?></span>
            <a href="?logout=true"><i class="fas fa-sign-out-alt"></i> Sair</a>
        </div>
    </header>
    <div class="main-container">
        <aside class="sidebar">
            <ul>
                <li><a href="dashboard_passageiro.php"><i class="fas fa-home"></i> Dashboard</a></li>
                <li><a href="solicitar_transporte.php"><i class="fas fa-taxi"></i> Solicitar Transporte</a></li>
                <li><a href="minhas_viagens.php"><i class="fas fa-history"></i> Minhas Viagens</a></li>
                <li><a href="rotas_disponiveis.php"><i class="fas fa-route"></i> Rotas Disponíveis</a></li>
                <li><a href="saldo_passageiro.php"><i class="fas fa-credit-card"></i> Saldo </a></li>
                <li><a href="perfil_passageiro.php" class="active"><i class="fas fa-user"></i> Meu Perfil</a></li>
            </ul>
        </aside>
        <main class="content">
            <section class="welcome-section">
                <h2>Meu Perfil</h2>
                <h6><?php echo htmlspecialchars($_SESSION['nome']); ?></h6>
            </section>

            <!-- Alertas -->
            <?php if (!empty($mensagem)): ?>
                <div class="alert <?php echo $erro ? 'alert-error' : 'alert-success'; ?>">
                    <i class="fas <?php echo $erro ? 'fa-exclamation-circle' : 'fa-check-circle'; ?>"></i> 
                    <?php echo htmlspecialchars($mensagem); ?>
                </div>
            <?php endif; ?>

            <div class="profile-container">
                <!-- Card de Perfil -->
                <div class="profile-card">
                    <div class="profile-header">
                        <img src="<?php echo htmlspecialchars($userData['foto_perfil'] ?? 'imagens/default-profile.jpg'); ?>" 
                             alt="Foto de Perfil" class="profile-img-large">
                        <div class="profile-name"><?php echo htmlspecialchars($userData['nome']); ?></div>
                        <div class="profile-role">Passageiro</div>
                    </div>

                    <div class="profile-stats">
                        <div class="stat-item">
                            <span class="stat-number"><?php echo $estatisticas['total_viagens'] ?? 0; ?></span>
                            <span class="stat-label">Viagens</span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-number"><?php echo round($estatisticas['avaliacao_media'] ?? 0, 1); ?></span>
                            <span class="stat-label">Avaliação</span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-number"><?php echo $estatisticas['viagens_concluidas'] ?? 0; ?></span>
                            <span class="stat-label">Concluídas</span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-number">MZN <?php echo number_format($estatisticas['total_gasto'] ?? 0, 0, ',', '.'); ?></span>
                            <span class="stat-label">Gasto Total</span>
                        </div>
                    </div>

                    <form action="" method="post" enctype="multipart/form-data">
                        <div class="file-input">
                            <input type="file" id="foto_perfil" name="foto_perfil" accept=".jpg, .jpeg, .png, .gif">
                            <label for="foto_perfil"><i class="fas fa-camera"></i> Alterar Foto</label>
                        </div>
                        <div class="file-name" id="file-name">Nenhum arquivo selecionado</div>
                        <button type="submit" class="btn" style="margin-top: 15px; width: 100%;">
                            <i class="fas fa-upload"></i> Atualizar Foto
                        </button>
                    </form>
                </div>

                <!-- Informações do Perfil -->
                <div class="info-card">
                    <div class="tabs">
                        <button class="tab active" onclick="openTab(event, 'informacoes')">Informações Pessoais</button>
                        <button class="tab" onclick="openTab(event, 'seguranca')">Segurança</button>
                        <button class="tab" onclick="openTab(event, 'viagens')">Últimas Viagens</button>
                    </div>

                    <!-- Tab: Informações Pessoais -->
                    <div id="informacoes" class="tab-content active">
                        <h3><i class="fas fa-user-circle"></i> Informações Pessoais</h3>
                        <form method="POST" action="">
                            <div class="form-grid">
                                <div class="form-group">
                                    <label for="nome">Nome Completo</label>
                                    <input type="text" id="nome" name="nome" 
                                           value="<?php echo htmlspecialchars($userData['nome']); ?>" required>
                                </div>

                                <div class="form-group">
                                    <label for="email">Email</label>
                                    <input type="email" id="email" name="email" 
                                           value="<?php echo htmlspecialchars($userData['email']); ?>" required>
                                </div>

                                <div class="form-group">
                                    <label for="telefone">Telefone</label>
                                    <input type="tel" id="telefone" name="telefone" 
                                           value="<?php echo htmlspecialchars($userData['telefone'] ?? ''); ?>">
                                </div>

                                <div class="form-group">
                                    <label for="data_nascimento">Data de Nascimento</label>
                                    <input type="date" id="data_nascimento" name="data_nascimento" 
                                           value="<?php echo htmlspecialchars($userData['data_nascimento']); ?>">
                                </div>

                                <div class="form-group">
                                    <label for="genero">Gênero</label>
                                    <select id="genero" name="genero">
                                        <option value="">Selecione...</option>
                                        <option value="masculino" <?php echo ($userData['genero'] ?? '') === 'masculino' ? 'selected' : ''; ?>>Masculino</option>
                                        <option value="feminino" <?php echo ($userData['genero'] ?? '') === 'feminino' ? 'selected' : ''; ?>>Feminino</option>
                                        <option value="outro" <?php echo ($userData['genero'] ?? '') === 'outro' ? 'selected' : ''; ?>>Outro</option>
                                    </select>
                                </div>

                                <div class="form-group">
                                    <label for="morada">Morada</label>
                                    <input type="text" id="morada" name="morada" 
                                           value="<?php echo htmlspecialchars($userData['morada'] ?? ''); ?>">
                                </div>

                                <div class="form-group">
                                    <label for="bairro">Bairro</label>
                                    <input type="text" id="bairro" name="bairro" 
                                           value="<?php echo htmlspecialchars($userData['bairro'] ?? ''); ?>">
                                </div>

                                <div class="form-group">
                                    <label for="cidade">Cidade</label>
                                    <input type="text" id="cidade" name="cidade" 
                                           value="<?php echo htmlspecialchars($userData['cidade'] ?? ''); ?>">
                                </div>
                            </div>

                            <button type="submit" name="atualizar_perfil" class="btn btn-success">
                                <i class="fas fa-save"></i> Salvar Alterações
                            </button>
                        </form>
                    </div>

                    <!-- Tab: Segurança -->
                    <div id="seguranca" class="tab-content">
                        <h3><i class="fas fa-shield-alt"></i> Segurança</h3>
                        <form method="POST" action="">
                            <div class="form-grid">
                                <div class="form-group">
                                    <label for="senha_atual">Senha Atual</label>
                                    <input type="password" id="senha_atual" name="senha_atual" required>
                                </div>

                                <div class="form-group">
                                    <label for="nova_senha">Nova Senha</label>
                                    <input type="password" id="nova_senha" name="nova_senha" required 
                                           minlength="6" placeholder="Mínimo 6 caracteres">
                                </div>

                                <div class="form-group">
                                    <label for="confirmar_senha">Confirmar Nova Senha</label>
                                    <input type="password" id="confirmar_senha" name="confirmar_senha" required>
                                </div>
                            </div>

                            <button type="submit" name="alterar_senha" class="btn btn-success">
                                <i class="fas fa-key"></i> Alterar Senha
                            </button>
                        </form>
                    </div>

                    <!-- Tab: Últimas Viagens -->
                    <div id="viagens" class="tab-content">
                        <h3><i class="fas fa-history"></i> Últimas Viagens</h3>
                        
                        <?php if ($ultimasViagens && $ultimasViagens->num_rows > 0): ?>
                            <div class="viagens-container">
                                <?php while ($viagem = $ultimasViagens->fetch_assoc()): 
                                    $dataFormatada = date('d/m/Y H:i', strtotime($viagem['data_solicitacao']));
                                ?>
                                <div class="viagem-item">
                                    <div class="viagem-header">
                                        <div class="viagem-rota">
                                            <?php echo htmlspecialchars($viagem['origem']); ?> → <?php echo htmlspecialchars($viagem['destino']); ?>
                                        </div>
                                        <div class="viagem-data"><?php echo $dataFormatada; ?></div>
                                    </div>
                                    
                                    <div class="viagem-details">
                                        <div class="viagem-detail">
                                            <span class="detail-label">Preço</span>
                                            <span class="detail-value">MZN <?php echo number_format($viagem['preco'], 2, ',', '.'); ?></span>
                                        </div>
                                        <div class="viagem-detail">
                                            <span class="detail-label">Viatura</span>
                                            <span class="detail-value">
                                                <?php echo htmlspecialchars($viagem['modelo']); ?>
                                                (<?php echo htmlspecialchars($viagem['matricula']); ?>)
                                            </span>
                                        </div>
                                        <div class="viagem-detail">
                                            <span class="detail-label">Motorista</span>
                                            <span class="detail-value"><?php echo htmlspecialchars($viagem['motorista_nome'] ?? 'N/A'); ?></span>
                                        </div>
                                        <div class="viagem-detail">
                                            <span class="detail-label">Status</span>
                                            <span class="detail-value"><?php echo ucfirst($viagem['status']); ?></span>
                                        </div>
                                    </div>
                                </div>
                                <?php endwhile; ?>
                            </div>
                            
                            <a href="minhas_viagens.php" class="btn" style="margin-top: 20px;">
                                <i class="fas fa-list"></i> Ver Todas as Viagens
                            </a>
                        <?php else: ?>
                            <p>Nenhuma viagem realizada ainda.</p>
                            <a href="solicitar_transporte.php" class="btn">
                                <i class="fas fa-taxi"></i> Solicitar Primeira Viagem
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script>
        // Mostrar nome do arquivo selecionado
        document.getElementById('foto_perfil').addEventListener('change', function(e) {
            const fileName = e.target.files[0] ? e.target.files[0].name : 'Nenhum arquivo selecionado';
            document.getElementById('file-name').textContent = fileName;
        });

        // Funções para abrir e fechar abas
        function openTab(evt, tabName) {
            const tabcontent = document.getElementsByClassName("tab-content");
            for (let i = 0; i < tabcontent.length; i++) {
                tabcontent[i].style.display = "none";
            }
            
            const tabs = document.getElementsByClassName("tab");
            for (let i = 0; i < tabs.length; i++) {
                tabs[i].className = tabs[i].className.replace(" active", "");
            }
            
            document.getElementById(tabName).style.display = "block";
            evt.currentTarget.className += " active";
        }

        // Validação do formulário de senha
        document.querySelector('form[name="alterar_senha"]').addEventListener('submit', function(e) {
            const novaSenha = document.getElementById('nova_senha').value;
            const confirmarSenha = document.getElementById('confirmar_senha').value;
            
            if (novaSenha !== confirmarSenha) {
                e.preventDefault();
                alert('As senhas não coincidem. Por favor, verifique.');
                document.getElementById('confirmar_senha').focus();
            }
            
            if (novaSenha.length < 6) {
                e.preventDefault();
                alert('A senha deve ter pelo menos 6 caracteres.');
                document.getElementById('nova_senha').focus();
            }
        });
    </script>
</body>
</html>

<?php
mysqli_close($conn);
?>