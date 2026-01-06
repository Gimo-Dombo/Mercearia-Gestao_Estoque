<?php
session_start();
include 'database.php';

if (!isset($_SESSION['tipo_usuario']) || $_SESSION['tipo_usuario'] !== 'cobrador') {
    header('Location: login.php');
    exit();
}

// Buscar dados do usuário logado
$user_id = intval($_SESSION['usuario_id']);
$query = "SELECT nome, foto_perfil, email, telefone FROM usuarios WHERE id = $user_id";
$result = $conn->query($query);

if ($result && $user_data = $result->fetch_assoc()) {
    $_SESSION['nome'] = $user_data['nome'];
    $_SESSION['foto_perfil'] = $user_data['foto_perfil'] ?? 'imagens/al-elmes-Ri7fRm0PRCc-unsplash.jpg';
} else {
    echo "Erro ao buscar dados do usuário.";
    exit();
}

// Verificar se o cobrador já finalizou o cadastro
$query_check = "SELECT * FROM cobradores WHERE usuario_id = $user_id";
$result_check = $conn->query($query_check);
$cadastro_completo = ($result_check && $result_check->num_rows > 0);

// Buscar motoristas cadastrados e suas viaturas - CONSULTA CORRIGIDA
$query_motoristas = "
    SELECT 
        u.id AS motorista_id,
        u.nome AS nome_motorista, 
        v.id AS viatura_id,
        v.tipo_veiculo, 
        v.matricula, 
        v.modelo,
        v.capacidade,
        CONCAT(r.ponto_partida, ' → ', r.ponto_destino) AS rota,
        r.nome_rota
    FROM 
        usuarios u
    JOIN 
        motoristas1 m ON u.id = m.usuario_id
    JOIN 
        viaturas v ON m.viatura_id = v.id
    LEFT JOIN
        tarefas t ON v.id = t.viatura_id
    LEFT JOIN
        rota r ON t.rota_id = r.id
    WHERE 
        u.tipo_usuario = 'motorista'
    GROUP BY
        u.id, v.id, r.id
";
$result_motoristas = $conn->query($query_motoristas);
$motoristas = $result_motoristas ? $result_motoristas->fetch_all(MYSQLI_ASSOC) : [];

// Processar formulário de cadastro
$mensagem = '';
$erro = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['finalizar_cadastro'])) {
    // Validação e sanitização dos dados
    $motorista_id = intval($_POST['motorista_id']);
    $viatura_id = intval($_POST['viatura_id']);
    $bairro = mysqli_real_escape_string($conn, trim($_POST['bairro']));
    $terminal_trabalho = mysqli_real_escape_string($conn, trim($_POST['terminal_trabalho']));
    $telefone = mysqli_real_escape_string($conn, trim($_POST['telefone']));
    $data_inicio = date('Y-m-d');

    // Validar campos obrigatórios
    if (empty($bairro) || empty($terminal_trabalho) || empty($motorista_id) || empty($viatura_id)) {
        $mensagem = "Todos os campos obrigatórios devem ser preenchidos.";
        $erro = true;
    }
    // Validar telefone
    elseif (!empty($telefone) && !preg_match('/^[0-9+]{9,15}$/', $telefone)) {
        $mensagem = "Número de telefone inválido.";
        $erro = true;
    } else {
        // Atualizar telefone na tabela usuarios
        if (!empty($telefone)) {
            $updateTelefone = "UPDATE usuarios SET telefone = '$telefone' WHERE id = $user_id";
            if (!$conn->query($updateTelefone)) {
                $mensagem = "Erro ao atualizar telefone: " . $conn->error;
                $erro = true;
            }
        }

        if (!$erro) {
            // Inserir dados do cobrador
            $query_insert = "INSERT INTO cobradores (usuario_id, motorista_id, viatura_id, bairro, terminal_trabalho, data_inicio_servico) 
                            VALUES ($user_id, $motorista_id, $viatura_id, '$bairro', '$terminal_trabalho', '$data_inicio') 
                            ON DUPLICATE KEY UPDATE 
                            motorista_id = $motorista_id, 
                            viatura_id = $viatura_id, 
                            bairro = '$bairro', 
                            terminal_trabalho = '$terminal_trabalho'";
            
            if ($conn->query($query_insert)) {
                $mensagem = "Cadastro finalizado com sucesso!";
                $cadastro_completo = true;
                
                // Atualizar session com dados do cobrador
                $_SESSION['cadastro_completo'] = true;
            } else {
                $mensagem = "Erro ao finalizar cadastro: " . $conn->error;
                $erro = true;
            }
        }
    }
}

// Processar upload de foto de perfil
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['foto_perfil']) && $_FILES['foto_perfil']['error'] !== UPLOAD_ERR_NO_FILE) {
    $target_dir = "uploads/";
    if (!is_dir($target_dir)) {
        mkdir($target_dir, 0755, true);
    }
    
    $file = $_FILES['foto_perfil'];
    $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];
    $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    
    if (in_array($file_extension, $allowed_extensions)) {
        if ($file['size'] <= 2097152) { // 2MB máximo
            // Gerar nome único para o arquivo
            $target_file = $target_dir . uniqid("profile_") . '.' . $file_extension;
            
            if (move_uploaded_file($file["tmp_name"], $target_file)) {
                $_SESSION['foto_perfil'] = $target_file;
                $target_file_escaped = $conn->real_escape_string($target_file);
                $query = "UPDATE usuarios SET foto_perfil = '$target_file_escaped' WHERE id = $user_id";
                
                if (!$conn->query($query)) {
                    $mensagem = "Erro ao atualizar foto no banco de dados.";
                    $erro = true;
                } else {
                    $mensagem = "Foto de perfil atualizada com sucesso!";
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
    <title>Finalizar Cadastro - Cobrador - Xhalunga Transportes</title>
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
            background-color: var(--white);
            border-radius: var(--radius);
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: var(--shadow);
            display: grid;
            grid-template-columns: 1fr 2fr;
            gap: 25px;
        }

        @media (max-width: 768px) {
            .profile-container {
                grid-template-columns: 1fr;
                text-align: center;
            }
        }

        .profile-header {
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        .profile-img-large {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            border: 3px solid var(--primary-blue);
            object-fit: cover;
            margin-bottom: 15px;
        }

        .profile-info h3 {
            color: var(--primary-blue);
            margin-bottom: 10px;
        }

        .profile-info p {
            margin-bottom: 5px;
            color: var(--dark-gray);
        }

        /* Formulário */
        .form-container {
            background-color: var(--white);
            border-radius: var(--radius);
            padding: 25px;
            box-shadow: var(--shadow);
            margin-bottom: 25px;
        }

        .form-container h3 {
            color: var(--primary-blue);
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--light-blue);
        }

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

        /* Cards de Motoristas */
        .motoristas-container {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 25px;
        }

        .motorista-card {
            background-color: var(--white);
            border-radius: var(--radius);
            padding: 20px;
            box-shadow: var(--shadow);
            transition: var(--transition);
            border-left: 4px solid var(--primary-blue);
            cursor: pointer;
        }

        .motorista-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 6px 12px rgba(0, 0, 0, 0.15);
        }

        .motorista-card.selected {
            border-left-color: var(--success);
            background-color: var(--light-blue);
        }

        .motorista-card h4 {
            color: var(--primary-blue);
            margin-bottom: 10px;
        }

        .motorista-info {
            margin-bottom: 15px;
        }

        .motorista-detail {
            display: flex;
            justify-content: space-between;
            margin-bottom: 5px;
            font-size: 0.9rem;
        }

        .motorista-detail span:first-child {
            font-weight: 500;
            color: var(--dark-gray);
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
            text-decoration: none;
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

        .btn-secondary {
            background-color: var(--dark-gray);
        }

        .btn-secondary:hover {
            background-color: #5a6268;
        }

        .btn-sm {
            padding: 8px 15px;
            font-size: 0.9rem;
        }

        /* Completion Message */
        .completion-message {
            text-align: center;
            padding: 40px;
            background-color: var(--white);
            border-radius: var(--radius);
            box-shadow: var(--shadow);
        }

        .completion-icon {
            font-size: 4rem;
            color: var(--success);
            margin-bottom: 20px;
        }

        /* Responsive Design */
        @media (max-width: 992px) {
            .main-container {
                flex-direction: column;
            }
            
            .sidebar {
                width: 100%;
                height: auto;
                position: relative;
                top: 0;
            }
            
            .sidebar ul {
                display: flex;
                flex-wrap: wrap;
                justify-content: center;
            }
            
            .sidebar li {
                flex: 1 0 auto;
            }
            
            .motoristas-container {
                grid-template-columns: 1fr;
            }
        }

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
            
            .form-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <header class="top-bar">
        <h1><i class="fas fa-user-cog"></i> Xhalunga Transportes</h1>
        <div class="user-info">
            <img src="<?php echo htmlspecialchars($_SESSION['foto_perfil']); ?>" alt="Foto do Usuário" class="profile-img-small">
            <span>Bem-vindo, <?php echo htmlspecialchars($_SESSION['nome']); ?></span>
            <a href="?logout=true"><i class="fas fa-sign-out-alt"></i> Sair</a>
        </div>
    </header>
    <div class="main-container">
        <aside class="sidebar">
            <ul>
                <li><a href="dashboard_cobrador.php"><i class="fas fa-home"></i> Dashboard</a></li>
                <li><a href="confirmar_reservas2.php"><i class="fas fa-check-circle"></i> Confirmar Reservas</a></li>
                <li><a href="registo_pagamento.php"><i class="fas fa-money-bill-wave"></i> Registar Pagamentos</a></li>
                <li><a href="finalizar_cadastro_cobrador.php" class="active"><i class="fas fa-user-cog"></i> Finalizar Cadastro</a></li>
                <li><a href="perfil_cobrador.php"><i class="fas fa-user"></i> Meu Perfil</a></li>
            </ul>
        </aside>
        <main class="content">
            <section class="welcome-section">
                <h2>Finalizar Cadastro - Cobrador</h2>
                <h6><?php echo htmlspecialchars($_SESSION['nome']); ?></h6>
            </section>

            <!-- Alertas -->
            <?php if (!empty($mensagem)): ?>
                <div class="alert <?php echo $erro ? 'alert-error' : 'alert-success'; ?>">
                    <i class="fas <?php echo $erro ? 'fa-exclamation-circle' : 'fa-check-circle'; ?>"></i> 
                    <?php echo htmlspecialchars($mensagem); ?>
                </div>
            <?php endif; ?>

            <?php if ($cadastro_completo): ?>
            <!-- Cadastro já completo -->
            <div class="completion-message">
                <div class="completion-icon">
                    <i class="fas fa-check-circle"></i>
                </div>
                <h3>Cadastro Completo!</h3>
                <p>Seu cadastro como cobrador já foi finalizado com sucesso.</p>
                <p>Você pode acessar todas as funcionalidades do sistema.</p>
                <div style="margin-top: 30px;">
                    <a href="dashboard_cobrador.php" class="btn btn-success">
                        <i class="fas fa-home"></i> Ir para Dashboard
                    </a>
                    <a href="perfil_cobrador.php" class="btn">
                        <i class="fas fa-user"></i> Ver Meu Perfil
                    </a>
                </div>
            </div>
            <?php else: ?>
            <!-- Formulário de cadastro -->
            <div class="profile-container">
                <div class="profile-header">
                    <img src="<?php echo htmlspecialchars($_SESSION['foto_perfil']); ?>" alt="Foto de Perfil" class="profile-img-large">
                    <div class="profile-info">
                        <h3><?php echo htmlspecialchars($_SESSION['nome']); ?></h3>
                        <p><i class="fas fa-envelope"></i> <?php echo htmlspecialchars($user_data['email'] ?? 'Não informado'); ?></p>
                        <p><i class="fas fa-phone"></i> <?php echo htmlspecialchars($user_data['telefone'] ?? 'Não informado'); ?></p>
                    </div>
                    
                    <div style="margin-top: 20px;">
                        <form action="" method="post" enctype="multipart/form-data">
                            <div class="file-input">
                                <input type="file" id="foto_perfil" name="foto_perfil" accept=".jpg, .jpeg, .png, .gif">
                                <label for="foto_perfil"><i class="fas fa-upload"></i> Alterar Foto</label>
                            </div>
                            <div class="file-name" id="file-name">Nenhum arquivo selecionado</div>
                            <button type="submit" class="btn btn-sm" style="margin-top: 10px;">
                                <i class="fas fa-save"></i> Salvar Foto
                            </button>
                        </form>
                    </div>
                </div>

                <div class="form-container">
                    <h3><i class="fas fa-info-circle"></i> Informações do Cobrador</h3>
                    <form method="POST" action="">
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="telefone">Telefone de Contacto</label>
                                <input type="tel" id="telefone" name="telefone" 
                                       value="<?php echo htmlspecialchars($user_data['telefone'] ?? ''); ?>" 
                                       placeholder="+258 8X XXX XXXX">
                            </div>

                            <div class="form-group">
                                <label for="bairro">Bairro de Residência <span style="color: var(--danger);">*</span></label>
                                <input type="text" id="bairro" name="bairro" required>
                            </div>

                            <div class="form-group">
                                <label for="terminal_trabalho">Terminal de Trabalho <span style="color: var(--danger);">*</span></label>
                                <input type="text" id="terminal_trabalho" name="terminal_trabalho" required>
                            </div>
                        </div>

                        <h4 style="margin: 25px 0 15px 0; color: var(--primary-blue);">
                            <i class="fas fa-bus"></i> Selecionar Motorista e Viatura <span style="color: var(--danger);">*</span>
                        </h4>

                        <?php if (!empty($motoristas)): ?>
                        <div class="motoristas-container">
                            <?php foreach ($motoristas as $motorista): ?>
                            <div class="motorista-card" onclick="selecionarMotorista(
                                <?php echo $motorista['motorista_id']; ?>,
                                <?php echo $motorista['viatura_id']; ?>,
                                '<?php echo htmlspecialchars($motorista['nome_motorista']); ?>',
                                '<?php echo htmlspecialchars($motorista['tipo_veiculo']); ?>',
                                '<?php echo htmlspecialchars($motorista['matricula']); ?>',
                                '<?php echo htmlspecialchars($motorista['modelo']); ?>',
                                '<?php echo htmlspecialchars($motorista['rota'] ?? 'N/A'); ?>',
                                '<?php echo htmlspecialchars($motorista['nome_rota'] ?? 'N/A'); ?>'
                            )">
                                <h4><?php echo htmlspecialchars($motorista['nome_motorista']); ?></h4>
                                <div class="motorista-info">
                                    <div class="motorista-detail">
                                        <span>Viatura:</span>
                                        <span><?php echo htmlspecialchars($motorista['modelo']); ?></span>
                                    </div>
                                    <div class="motorista-detail">
                                        <span>Tipo:</span>
                                        <span><?php echo htmlspecialchars($motorista['tipo_veiculo']); ?></span>
                                    </div>
                                    <div class="motorista-detail">
                                        <span>Matrícula:</span>
                                        <span><?php echo htmlspecialchars($motorista['matricula']); ?></span>
                                    </div>
                                    <div class="motorista-detail">
                                        <span>Capacidade:</span>
                                        <span><?php echo htmlspecialchars($motorista['capacidade']); ?> passageiros</span>
                                    </div>
                                    <?php if (!empty($motorista['nome_rota'])): ?>
                                    <div class="motorista-detail">
                                        <span>Rota:</span>
                                        <span><?php echo htmlspecialchars($motorista['nome_rota']); ?></span>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>

                        <input type="hidden" id="motorista_id" name="motorista_id" required>
                        <input type="hidden" id="viatura_id" name="viatura_id" required>

                        <div id="motorista-selecionado" style="display: none; margin-top: 20px; padding: 15px; background-color: var(--light-blue); border-radius: var(--radius);">
                            <h4>Motorista Selecionado:</h4>
                            <p id="motorista-info"></p>
                        </div>

                        <button type="submit" name="finalizar_cadastro" class="btn btn-success" style="margin-top: 25px;">
                            <i class="fas fa-check"></i> Finalizar Cadastro
                        </button>
                        <?php else: ?>
                        <div style="padding: 20px; background-color: var(--light-gray); border-radius: var(--radius); text-align: center;">
                            <i class="fas fa-info-circle" style="font-size: 2rem; color: var(--dark-gray); margin-bottom: 15px;"></i>
                            <p>Nenhum motorista disponível no momento.</p>
                            <p>Entre em contacto com a administração.</p>
                        </div>
                        <?php endif; ?>
                    </form>
                </div>
            </div>
            <?php endif; ?>
        </main>
    </div>

    <script>
        // Mostrar nome do arquivo selecionado
        document.getElementById('foto_perfil').addEventListener('change', function(e) {
            const fileName = e.target.files[0] ? e.target.files[0].name : 'Nenhum arquivo selecionado';
            document.getElementById('file-name').textContent = fileName;
        });

        // Selecionar motorista
        function selecionarMotorista(motoristaId, viaturaId, nomeMotorista, tipoVeiculo, matricula, modelo, rota, nomeRota) {
            document.getElementById('motorista_id').value = motoristaId;
            document.getElementById('viatura_id').value = viaturaId;
            
            const infoText = `
                <strong>${nomeMotorista}</strong><br>
                Viatura: ${modelo} (${tipoVeiculo})<br>
                Matrícula: ${matricula}<br>
                ${nomeRota && nomeRota !== 'N/A' ? `Rota: ${nomeRota}<br>` : ''}
                ${rota && rota !== 'N/A' ? `Trajeto: ${rota}` : ''}
            `;
            
            document.getElementById('motorista-info').innerHTML = infoText;
            document.getElementById('motorista-selecionado').style.display = 'block';
            
            // Remover seleção anterior
            document.querySelectorAll('.motorista-card.selected').forEach(card => {
                card.classList.remove('selected');
            });
            
            // Adicionar seleção atual
            event.currentTarget.classList.add('selected');
            
            // Scroll para o formulário
            document.getElementById('motorista-selecionado').scrollIntoView({ behavior: 'smooth' });
        }

        // Validar formulário
        document.querySelector('form').addEventListener('submit', function(e) {
            const telefone = document.getElementById('telefone').value;
            
            if (telefone && !/^[0-9+]{9,15}$/.test(telefone)) {
                e.preventDefault();
                alert('Por favor, insira um número de telefone válido.');
                document.getElementById('telefone').focus();
                return;
            }
            
            const motoristaId = document.getElementById('motorista_id').value;
            if (!motoristaId) {
                e.preventDefault();
                alert('Por favor, selecione um motorista.');
                return;
            }
            
            const bairro = document.getElementById('bairro').value;
            const terminal = document.getElementById('terminal_trabalho').value;
            
            if (!bairro.trim() || !terminal.trim()) {
                e.preventDefault();
                alert('Por favor, preencha todos os campos obrigatórios.');
            }
        });
    </script>
</body>
</html>

<?php
$conn->close();
?>