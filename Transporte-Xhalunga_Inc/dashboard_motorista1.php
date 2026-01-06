<?php
session_start();
require_once 'database.php';

if (!isset($_SESSION['usuario_id']) || $_SESSION['tipo_usuario'] !== 'motorista') {
    header('Location: login.php');
    exit();
}

$usuario_id = $_SESSION['usuario_id'];

// Buscar dados do motorista
$sqlMotorista = "SELECT u.id, u.nome, u.nome_utilizador, u.data_nascimento, u.tipo_carta, u.email, u.telefone,
                 m.data_aquisicao_carta, m.local_aquisicao_carta, m.ano_inicio_transporte, 
                 m.bairro, m.terminal_partida, m.terminal_destino, m.foto_perfil, 
                 v.modelo AS modelo_viatura, v.matricula AS matricula_viatura, v.tipo_veiculo, v.capacidade,
                 COUNT(t.id) as total_viagens,
                 SUM(CASE WHEN t.status = 'concluída' THEN 1 ELSE 0 END) as viagens_concluidas
                 FROM usuarios u 
                 LEFT JOIN motoristas1 m ON u.id = m.usuario_id
                 LEFT JOIN viaturas v ON m.viatura_id = v.id
                 LEFT JOIN tarefas t ON v.id = t.viatura_id AND t.usuario_id = u.id
                 WHERE u.id = $usuario_id
                 GROUP BY u.id";
$resultMotorista = $conn->query($sqlMotorista);

if (!$resultMotorista || $resultMotorista->num_rows === 0) {
    die("Dados do motorista não encontrados.");
}

$motorista = $resultMotorista->fetch_assoc();

// Buscar próximas viagens
$sqlProximasViagens = "SELECT t.data_viagem, t.hora_inicio, t.hora_fim, 
                              r.nome_rota, r.ponto_partida, r.ponto_destino
                       FROM tarefas t
                       JOIN rota r ON t.rota_id = r.id
                       WHERE t.usuario_id = $usuario_id 
                       AND t.data_viagem >= CURDATE()
                       ORDER BY t.data_viagem ASC, t.hora_inicio ASC
                       LIMIT 3";
$proximasViagens = $conn->query($sqlProximasViagens);

// Processar atualização de dados
$mensagem = '';
$erro = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $bairro = mysqli_real_escape_string($conn, $_POST['bairro']);
    $terminal_partida = mysqli_real_escape_string($conn, $_POST['terminal_partida']);
    $terminal_destino = mysqli_real_escape_string($conn, $_POST['terminal_destino']);
    $telefone = mysqli_real_escape_string($conn, $_POST['telefone']);

    // Validar telefone
    if (!empty($telefone) && !preg_match('/^[0-9+]{9,15}$/', $telefone)) {
        $mensagem = "Número de telefone inválido.";
        $erro = true;
    } else {
        // Atualizar telefone na tabela usuarios
        if (!empty($telefone)) {
            $updateTelefone = "UPDATE usuarios SET telefone = '$telefone' WHERE id = $usuario_id";
            if (!$conn->query($updateTelefone)) {
                $mensagem = "Erro ao atualizar telefone: " . $conn->error;
                $erro = true;
            } else {
                $motorista['telefone'] = $telefone;
            }
        }

        if (!$erro) {
            // Processar upload da foto de perfil
            if (isset($_FILES['foto_perfil']) && $_FILES['foto_perfil']['error'] === UPLOAD_ERR_OK) {
                // Validar tipo de arquivo
                $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
                $file_type = $_FILES['foto_perfil']['type'];
                
                if (in_array($file_type, $allowed_types)) {
                    // Validar tamanho do arquivo (máximo 2MB)
                    if ($_FILES['foto_perfil']['size'] <= 2097152) {
                        $foto_tmp = $_FILES['foto_perfil']['tmp_name'];
                        $foto_nome = uniqid() . '-' . basename($_FILES['foto_perfil']['name']);
                        $caminho_foto = 'uploads/' . $foto_nome;
                        
                        // Criar diretório se não existir
                        if (!file_exists('uploads')) {
                            mkdir('uploads', 0777, true);
                        }
                        
                        if (move_uploaded_file($foto_tmp, $caminho_foto)) {
                            $motorista['foto_perfil'] = $caminho_foto;
                            $updateFoto = "UPDATE motoristas SET foto_perfil = '$caminho_foto' WHERE usuario_id = $usuario_id";
                            $conn->query($updateFoto);
                        } else {
                            $mensagem = "Erro ao fazer upload da imagem.";
                            $erro = true;
                        }
                    } else {
                        $mensagem = "A imagem deve ter no máximo 2MB.";
                        $erro = true;
                    }
                } else {
                    $mensagem = "Apenas arquivos JPG, PNG e GIF são permitidos.";
                    $erro = true;
                }
            }
            
            if (!$erro) {
                // Atualizar outros dados do motorista
                $updateMotorista = "UPDATE motoristas1 
                                    SET bairro = '$bairro', 
                                        terminal_partida = '$terminal_partida', 
                                        terminal_destino = '$terminal_destino' 
                                    WHERE usuario_id = $usuario_id";
                if ($conn->query($updateMotorista)) {
                    $motorista['bairro'] = $bairro;
                    $motorista['terminal_partida'] = $terminal_partida;
                    $motorista['terminal_destino'] = $terminal_destino;
                    $mensagem = "Dados atualizados com sucesso!";
                } else {
                    $mensagem = "Erro ao atualizar os dados: " . $conn->error;
                    $erro = true;
                }
            }
        }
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
    <title>Perfil do Motorista - Xhalunga Transportes</title>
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

        .profile-card {
            background-color: var(--white);
            border-radius: var(--radius);
            padding: 25px;
            box-shadow: var(--shadow);
        }

        .profile-header {
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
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

        .profile-info h3 {
            color: var(--primary-blue);
            margin-bottom: 5px;
        }

        .profile-stats {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
            margin-top: 20px;
        }

        .stat-item {
            text-align: center;
            padding: 15px;
            background-color: var(--light-blue);
            border-radius: var(--radius);
        }

        .stat-number {
            font-size: 1.8rem;
            font-weight: bold;
            color: var(--primary-blue);
            display: block;
        }

        .stat-label {
            font-size: 0.9rem;
            color: var(--dark-gray);
        }

        /* Details Table */
        .details-table {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }

        .detail-item {
            padding: 15px;
            background-color: var(--light-blue);
            border-radius: var(--radius);
        }

        .detail-label {
            font-weight: 600;
            color: var(--dark-gray);
            font-size: 0.9rem;
            margin-bottom: 5px;
        }

        .detail-value {
            color: var(--primary-blue);
            font-weight: 500;
        }

        /* Form */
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

        /* Viagens */
        .viagens-container {
            background-color: var(--white);
            border-radius: var(--radius);
            padding: 25px;
            box-shadow: var(--shadow);
            margin-bottom: 25px;
        }

        .viagens-container h3 {
            color: var(--primary-blue);
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--light-blue);
        }

        .viagens-list {
            list-style: none;
        }

        .viagem-item {
            padding: 15px;
            margin-bottom: 10px;
            background-color: var(--light-blue);
            border-radius: var(--radius);
            border-left: 4px solid var(--primary-blue);
        }

        .viagem-data {
            font-weight: bold;
            color: var(--primary-blue);
        }

        .viagem-rota {
            margin: 5px 0;
        }

        .viagem-horario {
            color: var(--dark-gray);
            font-size: 0.9rem;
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
            
            .profile-stats {
                grid-template-columns: 1fr;
            }
            
            .details-table {
                grid-template-columns: 1fr;
            }
            
            .form-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <header class="top-bar">
        <h1><i class="fas fa-user"></i> Xhalunga Transportes</h1>
        <div class="user-info">
            <img src="<?php echo htmlspecialchars($motorista['foto_perfil'] ?? 'imagens/al-elmes-Ri7fRm0PRCc-unsplash.jpg'); ?>" alt="Foto do Usuário" class="profile-img-small">
            <span>Bem-vindo, <?php echo htmlspecialchars($motorista['nome']); ?></span>
            <a href="?logout=true"><i class="fas fa-sign-out-alt"></i> Sair</a>
        </div>
    </header>
    <div class="main-container">
        <aside class="sidebar">
            <ul>
                <li><a href="confirmar_reservas2.php"><i class="fas fa-check-circle"></i> Confirmar Reservas</a></li>
                <li><a href="view_schedule.php"><i class="fas fa-calendar-alt"></i> Minha Agenda</a></li>
                <li><a href="registo_pagamento.php"><i class="fas fa-money-bill-wave"></i> Registar Pagamentos</a></li>
                <li><a href="api_rota2.php"><i class="fas fa-route"></i> API de Rotas</a></li>
                <li><a href="visualizar_viagens.php"><i class="fas fa-eye"></i> Visualizar Viagens</a></li>
                <li><a href="listar_notificacoes.php"><i class="fas fa-bell"></i> Notificações</a></li>
                <li><a href="motorista5.php"><i class="fas fa-user-cog"></i> Finalizar Cadastro</a></li>
                <li><a href="dashboard_motorista1.php" class="active"><i class="fas fa-user"></i> Meu Perfil</a></li>
            </ul>
        </aside>
        <main class="content">
            <section class="welcome-section">
                <h2>Meu Perfil</h2>
                <h6><?php echo htmlspecialchars($motorista['nome']); ?> - Motorista</h6>
            </section>

            <!-- Alertas -->
            <?php if (!empty($mensagem)): ?>
                <div class="alert <?php echo $erro ? 'alert-error' : 'alert-success'; ?>">
                    <i class="fas <?php echo $erro ? 'fa-exclamation-circle' : 'fa-check-circle'; ?>"></i> 
                    <?php echo htmlspecialchars($mensagem); ?>
                </div>
            <?php endif; ?>

            <div class="profile-container">
                <!-- Informações do Perfil -->
                <div class="profile-card">
                    <div class="profile-header">
                        <img src="<?php echo htmlspecialchars($motorista['foto_perfil'] ?? 'imagens/al-elmes-Ri7fRm0PRCc-unsplash.jpg'); ?>" alt="Foto de Perfil" class="profile-img-large">
                        <div class="profile-info">
                            <h3><?php echo htmlspecialchars($motorista['nome']); ?></h3>
                            <p>Motorista Profissional</p>
                        </div>
                    </div>

                    <div class="profile-stats">
                        <div class="stat-item">
                            <span class="stat-number"><?php echo $motorista['total_viagens'] ?? 0; ?></span>
                            <span class="stat-label">Total de Viagens</span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-number"><?php echo $motorista['viagens_concluidas'] ?? 0; ?></span>
                            <span class="stat-label">Viagens Concluídas</span>
                        </div>
                    </div>

                    <div class="details-table">
                        <div class="detail-item">
                            <div class="detail-label">Email</div>
                            <div class="detail-value"><?php echo htmlspecialchars($motorista['email'] ?? 'Não informado'); ?></div>
                        </div>
                        <div class="detail-item">
                            <div class="detail-label">Telefone</div>
                            <div class="detail-value"><?php echo htmlspecialchars($motorista['telefone'] ?? 'Não informado'); ?></div>
                        </div>
                        <div class="detail-item">
                            <div class="detail-label">Nome de Utilizador</div>
                            <div class="detail-value"><?php echo htmlspecialchars($motorista['nome_utilizador']); ?></div>
                        </div>
                        <div class="detail-item">
                            <div class="detail-label">Data de Nascimento</div>
                            <div class="detail-value">
                                <?php 
                                echo htmlspecialchars($motorista['data_nascimento']); 
                                echo ' (' . calcularIdade($motorista['data_nascimento']) . ' anos)';
                                ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Informações Profissionais -->
                <div class="profile-card">
                    <h3 style="color: var(--primary-blue); margin-bottom: 20px;">
                        <i class="fas fa-id-card"></i> Informações Profissionais
                    </h3>

                    <div class="details-table">
                        <div class="detail-item">
                            <div class="detail-label">Tipo de Carta de Condução</div>
                            <div class="detail-value"><?php echo htmlspecialchars($motorista['tipo_carta']); ?></div>
                        </div>
                        <div class="detail-item">
                            <div class="detail-label">Data de Aquisição da Carta</div>
                            <div class="detail-value"><?php echo htmlspecialchars($motorista['data_aquisicao_carta'] ?? 'Não informado'); ?></div>
                        </div>
                        <div class="detail-item">
                            <div class="detail-label">Local de Aquisição</div>
                            <div class="detail-value"><?php echo htmlspecialchars($motorista['local_aquisicao_carta'] ?? 'Não informado'); ?></div>
                        </div>
                        <div class="detail-item">
                            <div class="detail-label">Ano de Início no Transporte</div>
                            <div class="detail-value"><?php echo htmlspecialchars($motorista['ano_inicio_transporte'] ?? 'Não informado'); ?></div>
                        </div>
                        <div class="detail-item">
                            <div class="detail-label">Viatura Atribuída</div>
                            <div class="detail-value">
                                <?php 
                                if (!empty($motorista['modelo_viatura'])) {
                                    echo htmlspecialchars($motorista['modelo_viatura'] . ' (' . $motorista['matricula_viatura'] . ')');
                                    echo '<br><small>Tipo: ' . htmlspecialchars($motorista['tipo_veiculo'] ?? 'N/A') . '</small>';
                                    echo '<br><small>Capacidade: ' . htmlspecialchars($motorista['capacidade'] ?? 'N/A') . ' passageiros</small>';
                                } else {
                                    echo 'Nenhuma viatura atribuída';
                                }
                                ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Próximas Viagens -->
            <?php if ($proximasViagens && $proximasViagens->num_rows > 0): ?>
            <div class="viagens-container">
                <h3><i class="fas fa-calendar-check"></i> Próximas Viagens</h3>
                <ul class="viagens-list">
                    <?php while ($viagem = $proximasViagens->fetch_assoc()): ?>
                    <li class="viagem-item">
                        <div class="viagem-data">
                            <?php echo date('d/m/Y', strtotime($viagem['data_viagem'])); ?>
                        </div>
                        <div class="viagem-rota">
                            <strong><?php echo htmlspecialchars($viagem['nome_rota']); ?></strong>
                        </div>
                        <div class="viagem-horario">
                            <?php echo substr($viagem['hora_inicio'], 0, 5); ?> - <?php echo substr($viagem['hora_fim'], 0, 5); ?>
                        </div>
                        <div class="viagem-rota">
                            <?php echo htmlspecialchars($viagem['ponto_partida']); ?> → <?php echo htmlspecialchars($viagem['ponto_destino']); ?>
                        </div>
                    </li>
                    <?php endwhile; ?>
                </ul>
            </div>
            <?php endif; ?>

            <!-- Formulário de Atualização -->
            <div class="form-container">
                <h3><i class="fas fa-edit"></i> Atualizar Informações</h3>
                <form method="POST" enctype="multipart/form-data">
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="bairro">Bairro</label>
                            <input type="text" id="bairro" name="bairro" value="<?php echo htmlspecialchars($motorista['bairro'] ?? ''); ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="terminal_partida">Terminal de Partida</label>
                            <input type="text" id="terminal_partida" name="terminal_partida" value="<?php echo htmlspecialchars($motorista['terminal_partida'] ?? ''); ?>">
                        </div>

                        <div class="form-group">
                            <label for="terminal_destino">Terminal de Destino</label>
                            <input type="text" id="terminal_destino" name="terminal_destino" value="<?php echo htmlspecialchars($motorista['terminal_destino'] ?? ''); ?>">
                        </div>

                        <div class="form-group">
                            <label for="telefone">Telefone</label>
                            <input type="tel" id="telefone" name="telefone" value="<?php echo htmlspecialchars($motorista['telefone'] ?? ''); ?>" placeholder="+258 8X XXX XXXX">
                        </div>

                        <div class="form-group">
                            <label for="foto_perfil">Foto de Perfil</label>
                            <div class="file-input">
                                <input type="file" id="foto_perfil" name="foto_perfil" accept="image/jpeg,image/png,image/gif">
                                <label for="foto_perfil"><i class="fas fa-upload"></i> Selecionar Imagem</label>
                            </div>
                            <div class="file-name" id="file-name">Nenhum arquivo selecionado</div>
                            <small>Formatos: JPG, PNG, GIF (Máx. 2MB)</small>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-success">
                        <i class="fas fa-save"></i> Salvar Alterações
                    </button>
                </form>
            </div>

            <div style="text-align: center; margin-top: 20px;">
                <a href="dashboard_motorista22.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Voltar ao Dashboard
                </a>
            </div>
        </main>
    </div>

    <script>
        // Mostrar nome do arquivo selecionado
        document.getElementById('foto_perfil').addEventListener('change', function(e) {
            const fileName = e.target.files[0] ? e.target.files[0].name : 'Nenhum arquivo selecionado';
            document.getElementById('file-name').textContent = fileName;
        });

        // Validação do formulário
        document.querySelector('form').addEventListener('submit', function(e) {
            const telefone = document.getElementById('telefone').value;
            const fileInput = document.getElementById('foto_perfil');
            
            // Validar telefone se preenchido
            if (telefone && !/^[0-9+]{9,15}$/.test(telefone)) {
                e.preventDefault();
                alert('Por favor, insira um número de telefone válido.');
                document.getElementById('telefone').focus();
                return;
            }
            
            // Validar tamanho do arquivo
            if (fileInput.files[0] && fileInput.files[0].size > 2097152) {
                e.preventDefault();
                alert('A imagem deve ter no máximo 2MB.');
                return;
            }
        });
    </script>
</body>
</html>

<?php
// Função para calcular idade
function calcularIdade($dataNascimento) {
    if (empty($dataNascimento)) return 'N/A';
    
    $nascimento = new DateTime($dataNascimento);
    $hoje = new DateTime();
    $idade = $hoje->diff($nascimento);
    return $idade->y;
}

$conn->close();
?>