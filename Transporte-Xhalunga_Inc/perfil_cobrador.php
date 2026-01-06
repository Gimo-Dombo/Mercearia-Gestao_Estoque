<?php
session_start();
include 'database.php';

// Verificar autenticação e permissões
if (!isset($_SESSION['tipo_usuario']) || $_SESSION['tipo_usuario'] !== 'cobrador') {
    header('Location: login.php');
    exit();
}

// Buscar dados do usuário logado
$user_id = intval($_SESSION['usuario_id']);
$query = "SELECT nome, foto_perfil, email, telefone FROM usuarios WHERE id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result && $user_data = $result->fetch_assoc()) {
    $_SESSION['nome'] = $user_data['nome'];
    $_SESSION['foto_perfil'] = $user_data['foto_perfil'] ?? 'imagens/al-elmes-Ri7fRm0PRCc-unsplash.jpg';
} else {
    echo "Erro ao buscar dados do usuário.";
    exit();
}

// Verificar se o cobrador já finalizou o cadastro
$query_check = "SELECT * FROM cobradores WHERE usuario_id = ?";
$stmt_check = $conn->prepare($query_check);
$stmt_check->bind_param("i", $user_id);
$stmt_check->execute();
$result_check = $stmt_check->get_result();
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
        r.nome_rota,
        v.foto_viatura
    FROM 
        usuarios u
    JOIN 
        motoristas1 m ON u.id = m.usuario_id
    JOIN 
        viaturas v ON m.viatura_id = v.id
    LEFT JOIN
        tarefas t ON v.id = t.viatura_id AND t.status = 'em progresso'
    LEFT JOIN
        rota r ON t.rota_id = r.id
    WHERE 
        u.tipo_usuario = 'motorista' AND v.status = 'ativo'
    GROUP BY
        u.id, v.id, r.id
    ORDER BY
        u.nome ASC
";
$result_motoristas = $conn->query($query_motoristas);
$motoristas = $result_motoristas ? $result_motoristas->fetch_all(MYSQLI_ASSOC) : [];

// Processar formulário de cadastro
$mensagem = '';
$erro = false;
$dados_form = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['finalizar_cadastro'])) {
        // Validação e sanitização dos dados
        $motorista_id = intval($_POST['motorista_id']);
        $viatura_id = intval($_POST['viatura_id']);
        $bairro = mysqli_real_escape_string($conn, trim($_POST['bairro']));
        $terminal_trabalho = mysqli_real_escape_string($conn, trim($_POST['terminal_trabalho']));
        $telefone = mysqli_real_escape_string($conn, trim($_POST['telefone']));
        $data_inicio = date('Y-m-d');
        
        // Salvar dados para preenchimento em caso de erro
        $dados_form = [
            'telefone' => $telefone,
            'bairro' => $bairro,
            'terminal_trabalho' => $terminal_trabalho
        ];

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
                $updateTelefone = "UPDATE usuarios SET telefone = ? WHERE id = ?";
                $stmt_telefone = $conn->prepare($updateTelefone);
                $stmt_telefone->bind_param("si", $telefone, $user_id);
                
                if (!$stmt_telefone->execute()) {
                    $mensagem = "Erro ao atualizar telefone: " . $conn->error;
                    $erro = true;
                }
            }

            if (!$erro) {
                // Verificar se já existe um registro
                $check_existing = "SELECT id FROM cobradores WHERE usuario_id = ?";
                $stmt_existing = $conn->prepare($check_existing);
                $stmt_existing->bind_param("i", $user_id);
                $stmt_existing->execute();
                $existing_result = $stmt_existing->get_result();
                
                if ($existing_result->num_rows > 0) {
                    // Atualizar registro existente
                    $query_update = "UPDATE cobradores SET motorista_id = ?, viatura_id = ?, bairro = ?, terminal_trabalho = ?, data_inicio_servico = ? WHERE usuario_id = ?";
                    $stmt_update = $conn->prepare($query_update);
                    $stmt_update->bind_param("iisssi", $motorista_id, $viatura_id, $bairro, $terminal_trabalho, $data_inicio, $user_id);
                    
                    if ($stmt_update->execute()) {
                        $mensagem = "Cadastro atualizado com sucesso!";
                        $cadastro_completo = true;
                        $_SESSION['cadastro_completo'] = true;
                    } else {
                        $mensagem = "Erro ao atualizar cadastro: " . $conn->error;
                        $erro = true;
                    }
                } else {
                    // Inserir novo registro
                    $query_insert = "INSERT INTO cobradores (usuario_id, motorista_id, viatura_id, bairro, terminal_trabalho, data_inicio_servico) VALUES (?, ?, ?, ?, ?, ?)";
                    $stmt_insert = $conn->prepare($query_insert);
                    $stmt_insert->bind_param("iiisss", $user_id, $motorista_id, $viatura_id, $bairro, $terminal_trabalho, $data_inicio);
                    
                    if ($stmt_insert->execute()) {
                        $mensagem = "Cadastro finalizado com sucesso!";
                        $cadastro_completo = true;
                        $_SESSION['cadastro_completo'] = true;
                    } else {
                        $mensagem = "Erro ao finalizar cadastro: " . $conn->error;
                        $erro = true;
                    }
                }
            }
        }
    }

    // Processar upload de foto de perfil
    if (isset($_FILES['foto_perfil']) && $_FILES['foto_perfil']['error'] !== UPLOAD_ERR_NO_FILE) {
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
                    
                    $query = "UPDATE usuarios SET foto_perfil = ? WHERE id = ?";
                    $stmt_foto = $conn->prepare($query);
                    $stmt_foto->bind_param("si", $target_file_escaped, $user_id);
                    
                    if (!$stmt_foto->execute()) {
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
}

// Buscar dados do cobrador se já estiver cadastrado
$cobrador_data = null;
if ($cadastro_completo) {
    $query_cobrador = "SELECT c.*, u.nome, u.email, u.telefone, v.modelo as viatura_modelo, v.matricula as viatura_matricula, 
                              m.nome as motorista_nome, r.nome_rota, r.ponto_partida, r.ponto_destino
                       FROM cobradores c
                       JOIN usuarios u ON c.usuario_id = u.id
                       LEFT JOIN viaturas v ON c.viatura_id = v.id
                       LEFT JOIN motoristas1 m ON c.motorista_id = m.usuario_id
                       LEFT JOIN rota r ON v.id = r.veiculo_id
                       WHERE c.usuario_id = ?";
    $stmt_cobrador = $conn->prepare($query_cobrador);
    $stmt_cobrador->bind_param("i", $user_id);
    $stmt_cobrador->execute();
    $result_cobrador = $stmt_cobrador->get_result();
    $cobrador_data = $result_cobrador->fetch_assoc();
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
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">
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
            --shadow-hover: 0 8px 15px rgba(0, 0, 0, 0.2);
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
            animation: fadeIn 0.5s ease;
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
            animation: fadeIn 0.7s ease;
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
            transition: var(--transition);
        }

        .profile-img-large:hover {
            transform: scale(1.05);
            box-shadow: var(--shadow-hover);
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
            animation: fadeIn 0.9s ease;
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
            position: relative;
            overflow: hidden;
        }

        .motorista-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-hover);
        }

        .motorista-card.selected {
            border-left-color: var(--success);
            background-color: var(--light-blue);
        }

        .motorista-card h4 {
            color: var(--primary-blue);
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 10px;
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

        .viatura-img {
            width: 100%;
            height: 120px;
            object-fit: cover;
            border-radius: var(--radius);
            margin-top: 10px;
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
            transform: translateY(-2px);
            box-shadow: var(--shadow-hover);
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
            animation: fadeIn 1s ease;
        }

        .completion-icon {
            font-size: 4rem;
            color: var(--success);
            margin-bottom: 20px;
            animation: bounce 1s infinite alternate;
        }

        /* Dashboard Cards */
        .dashboard-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 25px;
        }

        .dashboard-card {
            background: linear-gradient(135deg, var(--primary-blue), var(--secondary-blue));
            color: white;
            padding: 20px;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            transition: var(--transition);
        }

        .dashboard-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-hover);
        }

        .dashboard-card i {
            font-size: 2.5rem;
            margin-bottom: 15px;
        }

        .dashboard-card h3 {
            font-size: 1.5rem;
            margin-bottom: 10px;
        }

        /* Animations */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @keyframes bounce {
            from { transform: translateY(0); }
            to { transform: translateY(-10px); }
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
            
            .dashboard-cards {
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

        /* Badge de status */
        .status-badge {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
        }
        
        .status-active {
            background-color: rgba(40, 167, 69, 0.2);
            color: var(--success);
        }
        
        .status-inactive {
            background-color: rgba(108, 117, 125, 0.2);
            color: var(--dark-gray);
        }

        /* Tabs */
        .tabs {
            display: flex;
            margin-bottom: 20px;
            border-bottom: 1px solid var(--medium-gray);
        }
        
        .tab {
            padding: 10px 20px;
            cursor: pointer;
            transition: var(--transition);
            border-bottom: 3px solid transparent;
        }
        
        .tab.active {
            border-bottom-color: var(--primary-blue);
            color: var(--primary-blue);
            font-weight: 500;
        }
        
        .tab-content {
            display: none;
        }
        
        .tab-content.active {
            display: block;
            animation: fadeIn 0.5s ease;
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
                <li><a href="relatorios_cobrador.php"><i class="fas fa-chart-bar"></i> Relatórios</a></li>
            </ul>
        </aside>
        <main class="content">
            <section class="welcome-section">
                <h2>Finalizar Cadastro - Cobrador</h2>
                <h6><?php echo htmlspecialchars($_SESSION['nome']); ?></h6>
                <span class="status-badge <?php echo $cadastro_completo ? 'status-active' : 'status-inactive'; ?>">
                    <?php echo $cadastro_completo ? 'Cadastro Completo' : 'Cadastro Pendente'; ?>
                </span>
            </section>

            <!-- Alertas -->
            <?php if (!empty($mensagem)): ?>
                <div class="alert <?php echo $erro ? 'alert-error' : 'alert-success'; ?>">
                    <i class="fas <?php echo $erro ? 'fa-exclamation-circle' : 'fa-check-circle'; ?>"></i> 
                    <?php echo htmlspecialchars($mensagem); ?>
                </div>
            <?php endif; ?>

            <?php if ($cadastro_completo): ?>
            <!-- Dashboard após cadastro completo -->
            <div class="dashboard-cards">
                <div class="dashboard-card">
                    <i class="fas fa-route"></i>
                    <h3>Minha Rota</h3>
                    <p><?php echo htmlspecialchars($cobrador_data['nome_rota'] ?? 'N/A'); ?></p>
                    <p><?php echo htmlspecialchars($cobrador_data['ponto_partida'] ?? 'N/A'); ?> → <?php echo htmlspecialchars($cobrador_data['ponto_destino'] ?? 'N/A'); ?></p>
                </div>
                
                <div class="dashboard-card">
                    <i class="fas fa-bus"></i>
                    <h3>Minha Viatura</h3>
                    <p><?php echo htmlspecialchars($cobrador_data['viatura_modelo'] ?? 'N/A'); ?></p>
                    <p>Matrícula: <?php echo htmlspecialchars($cobrador_data['viatura_matricula'] ?? 'N/A'); ?></p>
                </div>
                
                <div class="dashboard-card">
                    <i class="fas fa-user-tie"></i>
                    <h3>Meu Motorista</h3>
                    <p><?php echo htmlspecialchars($cobrador_data['motorista_nome'] ?? 'N/A'); ?></p>
                </div>
            </div>

            <div class="tabs">
                <div class="tab active" onclick="openTab(event, 'tab-info')">Informações do Cadastro</div>
                <div class="tab" onclick="openTab(event, 'tab-edit')">Editar Cadastro</div>
            </div>

            <div id="tab-info" class="tab-content active">
                <div class="completion-message">
                    <div class="completion-icon">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <h3>Cadastro Completo!</h3>
                    <p>Seu cadastro como cobrador já foi finalizado com sucesso.</p>
                    <p>Você pode acessar todas as funcionalidades do sistema.</p>
                    
                    <div class="profile-container" style="margin-top: 30px; text-align: left;">
                        <div>
                            <h4><i class="fas fa-user"></i> Informações Pessoais</h4>
                            <p><strong>Nome:</strong> <?php echo htmlspecialchars($cobrador_data['nome'] ?? 'N/A'); ?></p>
                            <p><strong>Email:</strong> <?php echo htmlspecialchars($cobrador_data['email'] ?? 'N/A'); ?></p>
                            <p><strong>Telefone:</strong> <?php echo htmlspecialchars($cobrador_data['telefone'] ?? 'N/A'); ?></p>
                            <p><strong>Bairro:</strong> <?php echo htmlspecialchars($cobrador_data['bairro'] ?? 'N/A'); ?></p>
                            <p><strong>Terminal de Trabalho:</strong> <?php echo htmlspecialchars($cobrador_data['terminal_trabalho'] ?? 'N/A'); ?></p>
                            <p><strong>Data de Início:</strong> <?php echo date('d/m/Y', strtotime($cobrador_data['data_inicio_servico'] ?? date('Y-m-d'))); ?></p>
                        </div>
                        
                        <div>
                            <h4><i class="fas fa-route"></i> Informações de Trabalho</h4>
                            <p><strong>Motorista:</strong> <?php echo htmlspecialchars($cobrador_data['motorista_nome'] ?? 'N/A'); ?></p>
                            <p><strong>Viatura:</strong> <?php echo htmlspecialchars($cobrador_data['viatura_modelo'] ?? 'N/A'); ?></p>
                            <p><strong>Matrícula:</strong> <?php echo htmlspecialchars($cobrador_data['viatura_matricula'] ?? 'N/A'); ?></p>
                            <p><strong>Rota:</strong> <?php echo htmlspecialchars($cobrador_data['nome_rota'] ?? 'N/A'); ?></p>
                            <p><strong>Trajeto:</strong> <?php echo htmlspecialchars($cobrador_data['ponto_partida'] ?? 'N/A'); ?> → <?php echo htmlspecialchars($cobrador_data['ponto_destino'] ?? 'N/A'); ?></p>
                        </div>
                    </div>
                    
                    <div style="margin-top: 30px;">
                        <a href="dashboard_cobrador.php" class="btn btn-success">
                            <i class="fas fa-home"></i> Ir para Dashboard
                        </a>
                        <a href="perfil_cobrador.php" class="btn">
                            <i class="fas fa-user"></i> Ver Meu Perfil
                        </a>
                        <button class="btn" onclick="openTab(event, 'tab-edit')">
                            <i class="fas fa-edit"></i> Editar Cadastro
                        </button>
                    </div>
                </div>
            </div>

            <div id="tab-edit" class="tab-content">
                <!-- Formulário de edição -->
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
                        <h3><i class="fas fa-edit"></i> Editar Informações do Cobrador</h3>
                        <form method="POST" action="">
                            <div class="form-grid">
                                <div class="form-group">
                                    <label for="telefone">Telefone de Contacto</label>
                                    <input type="tel" id="telefone" name="telefone" 
                                           value="<?php echo htmlspecialchars($cobrador_data['telefone'] ?? $user_data['telefone'] ?? ''); ?>" 
                                           placeholder="+258 8X XXX XXXX">
                                </div>

                                <div class="form-group">
                                    <label for="bairro">Bairro de Residência <span style="color: var(--danger);">*</span></label>
                                    <input type="text" id="bairro" name="bairro" required
                                           value="<?php echo htmlspecialchars($cobrador_data['bairro'] ?? ($dados_form['bairro'] ?? '')); ?>">
                                </div>

                                <div class="form-group">
                                    <label for="terminal_trabalho">Terminal de Trabalho <span style="color: var(--danger);">*</span></label>
                                    <input type="text" id="terminal_trabalho" name="terminal_trabalho" required
                                           value="<?php echo htmlspecialchars($cobrador_data['terminal_trabalho'] ?? ($dados_form['terminal_trabalho'] ?? '')); ?>">
                                </div>
                            </div>

                            <h4 style="margin: 25px 0 15px 0; color: var(--primary-blue);">
                                <i class="fas fa-bus"></i> Selecionar Motorista e Viatura <span style="color: var(--danger);">*</span>
                            </h4>

                            <?php if (!empty($motoristas)): ?>
                            <div class="motoristas-container">
                                <?php foreach ($motoristas as $motorista): 
                                    $is_selected = ($cobrador_data['motorista_id'] ?? 0) == $motorista['motorista_id'];
                                ?>
                                <div class="motorista-card <?php echo $is_selected ? 'selected' : ''; ?>" onclick="selecionarMotorista(
                                    <?php echo $motorista['motorista_id']; ?>,
                                    <?php echo $motorista['viatura_id']; ?>,
                                    '<?php echo htmlspecialchars($motorista['nome_motorista']); ?>',
                                    '<?php echo htmlspecialchars($motorista['tipo_veiculo']); ?>',
                                    '<?php echo htmlspecialchars($motorista['matricula']); ?>',
                                    '<?php echo htmlspecialchars($motorista['modelo']); ?>',
                                    '<?php echo htmlspecialchars($motorista['rota'] ?? 'N/A'); ?>',
                                    '<?php echo htmlspecialchars($motorista['nome_rota'] ?? 'N/A'); ?>'
                                )">
                                    <h4>
                                        <i class="fas fa-user-tie"></i>
                                        <?php echo htmlspecialchars($motorista['nome_motorista']); ?>
                                        <?php if ($is_selected): ?>
                                        <span class="status-badge status-active">Atual</span>
                                        <?php endif; ?>
                                    </h4>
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
                                    <?php if (!empty($motorista['foto_viatura'])): ?>
                                    <img src="<?php echo htmlspecialchars($motorista['foto_viatura']); ?>" alt="Viatura" class="viatura-img">
                                    <?php else: ?>
                                    <div class="viatura-img" style="background-color: var(--light-gray); display: flex; align-items: center; justify-content: center;">
                                        <i class="fas fa-bus" style="font-size: 2rem; color: var(--dark-gray);"></i>
                                    </div>
                                    <?php endif; ?>
                                </div>
                                <?php endforeach; ?>
                            </div>

                            <input type="hidden" id="motorista_id" name="motorista_id" value="<?php echo $cobrador_data['motorista_id'] ?? ''; ?>" required>
                            <input type="hidden" id="viatura_id" name="viatura_id" value="<?php echo $cobrador_data['viatura_id'] ?? ''; ?>" required>

                            <div id="motorista-selecionado" style="<?php echo isset($cobrador_data['motorista_id']) ? 'display: block;' : 'display: none;'; ?> margin-top: 20px; padding: 15px; background-color: var(--light-blue); border-radius: var(--radius);">
                                <h4>Motorista Selecionado:</h4>
                                <p id="motorista-info">
                                    <?php if (isset($cobrador_data['motorista_id'])): ?>
                                    <strong><?php echo htmlspecialchars($cobrador_data['motorista_nome'] ?? 'N/A'); ?></strong><br>
                                    Viatura: <?php echo htmlspecialchars($cobrador_data['viatura_modelo'] ?? 'N/A'); ?> (<?php echo htmlspecialchars($cobrador_data['tipo_veiculo'] ?? 'N/A'); ?>)<br>
                                    Matrícula: <?php echo htmlspecialchars($cobrador_data['viatura_matricula'] ?? 'N/A'); ?><br>
                                    <?php if (!empty($cobrador_data['nome_rota'])): ?>
                                    Rota: <?php echo htmlspecialchars($cobrador_data['nome_rota']); ?><br>
                                    <?php endif; ?>
                                    <?php if (!empty($cobrador_data['ponto_partida']) && !empty($cobrador_data['ponto_destino'])): ?>
                                    Trajeto: <?php echo htmlspecialchars($cobrador_data['ponto_partida']); ?> → <?php echo htmlspecialchars($cobrador_data['ponto_destino']); ?>
                                    <?php endif; ?>
                                    <?php endif; ?>
                                </p>
                            </div>

                            <button type="submit" name="finalizar_cadastro" class="btn btn-success" style="margin-top: 25px;">
                                <i class="fas fa-save"></i> Atualizar Cadastro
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
            </div>
            <?php else: ?>
            <!-- Formulário de cadastro inicial -->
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
                                       value="<?php echo htmlspecialchars($dados_form['telefone'] ?? $user_data['telefone'] ?? ''); ?>" 
                                       placeholder="+258 8X XXX XXXX">
                            </div>

                            <div class="form-group">
                                <label for="bairro">Bairro de Residência <span style="color: var(--danger);">*</span></label>
                                <input type="text" id="bairro" name="bairro" required
                                       value="<?php echo htmlspecialchars($dados_form['bairro'] ?? ''); ?>">
                            </div>

                            <div class="form-group">
                                <label for="terminal_trabalho">Terminal de Trabalho <span style="color: var(--danger);">*</span></label>
                                <input type="text" id="terminal_trabalho" name="terminal_trabalho" required
                                       value="<?php echo htmlspecialchars($dados_form['terminal_trabalho'] ?? ''); ?>">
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
                                <h4><i class="fas fa-user-tie"></i> <?php echo htmlspecialchars($motorista['nome_motorista']); ?></h4>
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
                                <?php if (!empty($motorista['foto_viatura'])): ?>
                                <img src="<?php echo htmlspecialchars($motorista['foto_viatura']); ?>" alt="Viatura" class="viatura-img">
                                <?php else: ?>
                                <div class="viatura-img" style="background-color: var(--light-gray); display: flex; align-items: center; justify-content: center;">
                                    <i class="fas fa-bus" style="font-size: 2rem; color: var(--dark-gray);"></i>
                                </div>
                                <?php endif; ?>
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
        document.getElementById('foto_perfil')?.addEventListener('change', function(e) {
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
        document.querySelector('form')?.addEventListener('submit', function(e) {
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

        // Sistema de abas
        function openTab(evt, tabName) {
            // Esconder todos os conteúdos de abas
            const tabcontent = document.getElementsByClassName("tab-content");
            for (let i = 0; i < tabcontent.length; i++) {
                tabcontent[i].classList.remove("active");
            }
            
            // Desativar todas as abas
            const tablinks = document.getElementsByClassName("tab");
            for (let i = 0; i < tablinks.length; i++) {
                tablinks[i].classList.remove("active");
            }
            
            // Mostrar a aba atual e ativar o botão
            document.getElementById(tabName).classList.add("active");
            evt.currentTarget.classList.add("active");
        }

        // Inicializar tooltips
        function initTooltips() {
            const tooltipElements = document.querySelectorAll('[data-tooltip]');
            tooltipElements.forEach(el => {
                el.addEventListener('mouseenter', showTooltip);
                el.addEventListener('mouseleave', hideTooltip);
            });
        }

        function showTooltip(e) {
            const tooltipText = this.getAttribute('data-tooltip');
            const tooltip = document.createElement('div');
            tooltip.className = 'tooltip';
            tooltip.textContent = tooltipText;
            document.body.appendChild(tooltip);
            
            const rect = this.getBoundingClientRect();
            tooltip.style.left = rect.left + 'px';
            tooltip.style.top = (rect.top - tooltip.offsetHeight - 5) + 'px';
        }

        function hideTooltip() {
            const tooltip = document.querySelector('.tooltip');
            if (tooltip) {
                tooltip.remove();
            }
        }

        // Inicializar quando o DOM estiver carregado
        document.addEventListener('DOMContentLoaded', function() {
            initTooltips();
            
            // Verificar se há motorista selecionado
            const motoristaId = document.getElementById('motorista_id').value;
            if (motoristaId) {
                const selectedCard = document.querySelector(`.motorista-card[onclick*="motorista_id=${motoristaId}"]`);
                if (selectedCard) {
                    selectedCard.classList.add('selected');
                }
            }
        });
    </script>
</body>
</html>

<?php
$conn->close();
?>