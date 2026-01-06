<?php
session_start();
include 'database.php'; // Include database connection

if (!isset($_SESSION['tipo_usuario']) || $_SESSION['tipo_usuario'] !== 'motorista') {
    header('Location: login.php');
    exit();
}

// Fetch user data from the database
$user_id = $_SESSION['usuario_id'];
$sql = "SELECT nome, foto_perfil, email, telefone FROM usuarios WHERE id = $user_id";
$result = $conn->query($sql);
$user = $result->fetch_assoc();

$_SESSION['nome'] = $user['nome'];
$_SESSION['foto_perfil'] = $user['foto_perfil'] ?? 'imagens/al-elmes-Ri7fRm0PRCc-unsplash.jpg';

// Código para upload de fotografia
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['foto_perfil'])) {
    $target_dir = "uploads/";
    // Garantir que o diretório existe
    if (!file_exists($target_dir)) {
        mkdir($target_dir, 0777, true);
    }
    
    $file_extension = pathinfo($_FILES["foto_perfil"]["name"], PATHINFO_EXTENSION);
    $new_filename = "profile_" . $user_id . "_" . time() . "." . $file_extension;
    $target_file = $target_dir . $new_filename;
    
    // Verificar se é uma imagem real
    $check = getimagesize($_FILES["foto_perfil"]["tmp_name"]);
    if ($check !== false) {
        if (move_uploaded_file($_FILES["foto_perfil"]["tmp_name"], $target_file)) {
            // Update the photo path in the database
            $sql = "UPDATE usuarios SET foto_perfil = '$target_file' WHERE id = $user_id";
            if ($conn->query($sql)) {
                $_SESSION['foto_perfil'] = $target_file;
                $success_msg = "Foto de perfil atualizada com sucesso!";
            } else {
                $error_msg = "Erro ao atualizar a base de dados.";
            }
        } else {
            $error_msg = "Erro ao fazer upload da foto.";
        }
    } else {
        $error_msg = "O arquivo não é uma imagem válida.";
    }
}

// Obter informações do motorista
$sql_motorista = "SELECT v.matricula, v.modelo, v.tipo_veiculo, 
                         COUNT(t.id) as total_viagens,
                         SUM(CASE WHEN t.status = 'concluída' THEN 1 ELSE 0 END) as viagens_concluidas
                  FROM motoristas1 m
                  JOIN viaturas v ON m.viatura_id = v.id
                  LEFT JOIN tarefas t ON v.id = t.viatura_id AND t.usuario_id = $user_id
                  WHERE m.usuario_id = $user_id
                  GROUP BY v.id";
$result_motorista = $conn->query($sql_motorista);
$viatura_info = $result_motorista->fetch_assoc();

// Obter próximas viagens
$sql_proximas_viagens = "SELECT t.*, r.nome_rota, r.ponto_partida, r.ponto_destino
                         FROM tarefas t
                         JOIN rota r ON t.rota_id = r.id
                         WHERE t.usuario_id = $user_id 
                         AND t.data_viagem >= CURDATE()
                         ORDER BY t.data_viagem ASC, t.hora_inicio ASC
                         LIMIT 5";
$proximas_viagens = $conn->query($sql_proximas_viagens);

// Obter reservas pendentes para o motorista
$sql_pendentes = "SELECT r.id, r.viatura_id, r.passageiro_nome, r.preco, v.matricula
                  FROM reserva r
                  JOIN viaturas v ON r.viatura_id = v.id
                  JOIN motoristas m ON v.id = m.viatura_id
                  WHERE r.status = 'pendente' AND m.usuario_id = $user_id";
$result_pendentes = $conn->query($sql_pendentes);

// Processar confirmação de reserva
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reserva_id'])) {
    $reserva_id = intval($_POST['reserva_id']);
    $pagamento_valor = floatval($_POST['pagamento_valor']);

    if ($reserva_id > 0) {
        $sql_confirmar = "
            UPDATE reserva
            SET status = 'confirmada', 
                data_confirmacao = NOW()
            WHERE id = $reserva_id AND status = 'pendente'
        ";

        if ($conn->query($sql_confirmar)) {
            if ($conn->affected_rows > 0) {
                $success_msg = "Reserva ID $reserva_id confirmada com sucesso! Pagamento no valor de MZN " . number_format($pagamento_valor, 2, ',', '.');
                
                // Atualizar a lista de reservas pendentes
                $result_pendentes = $conn->query($sql_pendentes);
            } else {
                $error_msg = "A reserva ID $reserva_id já está confirmada ou não existe.";
            }
        } else {
            $error_msg = "Erro ao confirmar a reserva: " . $conn->error;
        }
    } else {
        $error_msg = "ID da reserva inválido.";
    }
}

// Função para obter o clima
function getClima() {
    $apiKey = "x9iEdcvpuM42YNkII";
    $latitude = "-25.9667";
    $longitude = "32.5833";
    $url = "https://api.meteoblue.com/weather/forecast?apikey={$apiKey}&lat={$latitude}&lon={$longitude}&units=C";

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    
    $response = curl_exec($ch);
    curl_close($ch);

    if ($response) {
        $dados = json_decode($response, true);
        if ($dados && isset($dados['data'])) {
            $temperatura = $dados['data']['instant']['data']['temperature_2m'] ?? 'N/A';
            $descricao = $dados['data']['instant']['data']['weather_code'] ?? 'N/A';
            return [
                "temperatura" => $temperatura,
                "descricao" => $descricao
            ];
        }
    }
    return [
        "temperatura" => "N/A",
        "descricao" => "Informações não disponíveis"
    ];
}

$clima_info = getClima();

// Função para obter notícias
function getNoticias() {
    $feeds = [
        "https://www.opais.co.mz/feed/",
        "https://www.jornalnoticias.co.mz/feed/",
        "https://cartamz.com/feed/"
    ];

    $noticias = [];
    $contador = 0;

    foreach ($feeds as $feed_url) {
        if ($contador >= 5) break; // Limitar a 5 notícias
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $feed_url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        
        $response = curl_exec($ch);
        curl_close($ch);

        if ($response) {
            $rss = simplexml_load_string($response);
            if ($rss) {
                foreach ($rss->channel->item as $item) {
                    if ($contador >= 5) break;
                    $noticias[] = [
                        "titulo" => (string)$item->title,
                        "link" => (string)$item->link,
                        "data" => (string)$item->pubDate
                    ];
                    $contador++;
                }
            }
        }
    }
    
    return !empty($noticias) ? $noticias : [["titulo" => "Sem notícias disponíveis.", "link" => "#", "data" => ""]];
}

$noticias = getNoticias();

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
    <title>Dashboard Motorista - Xhalunga Transportes</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet/dist/leaflet.css" />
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

        .welcome-section quote {
            display: block;
            font-style: italic;
            color: rgba(255, 255, 255, 0.9);
            margin-bottom: 0;
            padding-left: 15px;
            border-left: 3px solid var(--white);
        }

        /* Profile Container */
        .profile-container {
            background-color: var(--white);
            border-radius: var(--radius);
            padding: 20px;
            margin-bottom: 25px;
            box-shadow: var(--shadow);
        }

        .profile-header {
            display: flex;
            align-items: center;
            gap: 20px;
            margin-bottom: 20px;
        }

        .profile-img-large {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            border: 3px solid var(--primary-blue);
            object-fit: cover;
        }

        .profile-info {
            flex: 1;
        }

        .profile-info h3 {
            color: var(--primary-blue);
            margin-bottom: 10px;
        }

        .profile-info p {
            margin-bottom: 5px;
            color: var(--dark-gray);
        }

        .profile-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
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

        /* Dashboard Info */
        .dashboard-info {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 25px;
        }

        .info-box {
            background-color: var(--white);
            border-radius: var(--radius);
            padding: 20px;
            box-shadow: var(--shadow);
            transition: var(--transition);
        }

        .info-box:hover {
            transform: translateY(-5px);
            box-shadow: 0 6px 12px rgba(0, 0, 0, 0.15);
        }

        .info-box h3 {
            color: var(--primary-blue);
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--light-blue);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        /* Map */
        #map {
            height: 300px;
            border-radius: var(--radius);
            overflow: hidden;
            margin-top: 15px;
        }

        /* Form */
        .upload-form {
            margin-top: 15px;
            padding: 15px;
            background-color: var(--light-blue);
            border-radius: var(--radius);
        }

        .upload-form label {
            display: block;
            margin-bottom: 8px;
            color: var(--dark-gray);
            font-weight: 500;
        }

        .file-input-container {
            display: flex;
            gap: 10px;
            margin-bottom: 10px;
        }

        .file-input-container input[type="file"] {
            flex: 1;
            padding: 10px;
            border: 1px solid var(--medium-gray);
            border-radius: var(--radius);
        }

        .btn {
            background-color: var(--primary-blue);
            color: var(--white);
            border: none;
            padding: 10px 20px;
            border-radius: var(--radius);
            cursor: pointer;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 8px;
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

        /* News List */
        .news-list {
            list-style: none;
        }

        .news-item {
            padding: 10px 0;
            border-bottom: 1px solid var(--light-gray);
        }

        .news-item:last-child {
            border-bottom: none;
        }

        .news-item a {
            color: var(--secondary-blue);
            text-decoration: none;
            transition: var(--transition);
        }

        .news-item a:hover {
            color: var(--primary-blue);
            text-decoration: underline;
        }

        .news-date {
            font-size: 0.8rem;
            color: var(--dark-gray);
            margin-top: 5px;
        }

        /* Viagens */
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

        /* Reservas */
        .reservas-list {
            list-style: none;
        }

        .reserva-item {
            padding: 15px;
            margin-bottom: 15px;
            background-color: var(--light-blue);
            border-radius: var(--radius);
            border-left: 4px solid var(--warning);
        }

        .reserva-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }

        .reserva-id {
            font-weight: bold;
            color: var(--dark-blue);
        }

        .reserva-passageiro {
            font-weight: 500;
        }

        .reserva-preco {
            color: var(--success);
            font-weight: bold;
        }

        .reserva-viatura {
            font-size: 0.9rem;
            color: var(--dark-gray);
        }

        .form-reserva {
            margin-top: 10px;
            padding-top: 10px;
            border-top: 1px solid var(--medium-gray);
        }

        .form-group {
            margin-bottom: 10px;
        }

        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 500;
            color: var(--dark-gray);
        }

        .form-group input {
            width: 100%;
            padding: 8px;
            border: 1px solid var(--medium-gray);
            border-radius: var(--radius);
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
            
            .dashboard-info {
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
            
            .profile-header {
                flex-direction: column;
                text-align: center;
            }
            
            .profile-stats {
                grid-template-columns: 1fr;
            }
            
            .tabs {
                flex-direction: column;
            }
            
            .tab {
                width: 100%;
                text-align: center;
            }
        }
    </style>
</head>
<body>
    <header class="top-bar">
        <h1><i class="fas fa-bus"></i> Xhalunga Transportes</h1>
        <div class="user-info">
            <img src="<?php echo htmlspecialchars($_SESSION['foto_perfil']); ?>" alt="Foto do Usuário" class="profile-img-small">
            <span>Bem-vindo, <?php echo htmlspecialchars($_SESSION['nome']); ?></span>
            <a href="?logout=true"><i class="fas fa-sign-out-alt"></i> Sair</a>
        </div>
    </header>
    <div class="main-container">
        <aside class="sidebar">
            <ul>
                <li><a href="confirmar_reservas2.php" class="active"><i class="fas fa-check-circle"></i> Confirmar Reservas</a></li>
                <li><a href="view_schedule.php"><i class="fas fa-calendar-alt"></i> Minha Agenda</a></li>
                <li><a href="registo_pagamento.php"><i class="fas fa-money-bill-wave"></i> Registar Pagamentos</a></li>
                <li><a href="api_rota2.php"><i class="fas fa-route"></i> API de Rotas</a></li>
                <li><a href="visualizar_viagens.php"><i class="fas fa-eye"></i> Visualizar Viagens</a></li>
                <li><a href="listar_notificacoes.php"><i class="fas fa-bell"></i> Notificações</a></li>
                <li><a href="motorista5.php"><i class="fas fa-user-cog"></i> Finalizar Cadastro</a></li>
                <li><a href="dashboard_motorista1.php"><i class="fas fa-user"></i> Meu Perfil</a></li>
            </ul>
        </aside>
        <main class="content">
            <section class="welcome-section">
                <h2>Bem-vindo, Motorista</h2>
                <h6><?php echo htmlspecialchars($_SESSION['nome']); ?></h6>
                <quote>A estrada para o sucesso está sempre em construção. Continue dirigindo!</quote>
            </section>

            <!-- Alertas -->
            <?php if (isset($success_msg)): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> <?php echo $success_msg; ?>
                </div>
            <?php endif; ?>

            <?php if (isset($error_msg)): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i> <?php echo $error_msg; ?>
                </div>
            <?php endif; ?>

            <!-- Tabs -->
            <div class="tabs">
                <button class="tab active" onclick="openTab(event, 'perfil')">Meu Perfil</button>
                <button class="tab" onclick="openTab(event, 'reservas')">Reservas Pendentes</button>
                <button class="tab" onclick="openTab(event, 'viagens')">Próximas Viagens</button>
                <button class="tab" onclick="openTab(event, 'informacoes')">Informações</button>
            </div>

            <!-- Tab Perfil -->
            <div id="perfil" class="tab-content active">
                <!-- Perfil e Estatísticas -->
                <div class="profile-container">
                    <div class="profile-header">
                        <img src="<?php echo htmlspecialchars($_SESSION['foto_perfil']); ?>" alt="Foto do Usuário" class="profile-img-large">
                        <div class="profile-info">
                            <h3><?php echo htmlspecialchars($_SESSION['nome']); ?></h3>
                            <p><i class="fas fa-envelope"></i> <?php echo htmlspecialchars($user['email']); ?></p>
                            <p><i class="fas fa-phone"></i> <?php echo htmlspecialchars($user['telefone'] ?? 'Não informado'); ?></p>
                            <?php if ($viatura_info): ?>
                                <p><i class="fas fa-car"></i> <?php echo htmlspecialchars($viatura_info['modelo']); ?> (<?php echo htmlspecialchars($viatura_info['matricula']); ?>)</p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="profile-stats">
                        <div class="stat-item">
                            <span class="stat-number"><?php echo $viatura_info['total_viagens'] ?? 0; ?></span>
                            <span class="stat-label">Total de Viagens</span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-number"><?php echo $viatura_info['viagens_concluidas'] ?? 0; ?></span>
                            <span class="stat-label">Viagens Concluídas</span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-number"><?php echo ($viatura_info['total_viagens'] ?? 0) - ($viatura_info['viagens_concluidas'] ?? 0); ?></span>
                            <span class="stat-label">Viagens Pendentes</span>
                        </div>
                    </div>

                    <div class="upload-form">
                        <form action="" method="post" enctype="multipart/form-data">
                            <label for="foto_perfil"><i class="fas fa-camera"></i> Alterar Foto de Perfil:</label>
                            <div class="file-input-container">
                                <input type="file" name="foto_perfil" id="foto_perfil" accept="image/*" required>
                                <button type="submit" class="btn"><i class="fas fa-upload"></i> Upload</button>
                            </div>
                            <small>Apenas arquivos de imagem (JPG, PNG, GIF) até 2MB.</small>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Tab Reservas -->
            <div id="reservas" class="tab-content">
                <div class="info-box">
                    <h3><i class="fas fa-clock"></i> Reservas Pendentes</h3>
                    <?php if ($result_pendentes->num_rows > 0): ?>
                        <ul class="reservas-list">
                            <?php while ($reserva = $result_pendentes->fetch_assoc()): ?>
                            <li class="reserva-item">
                                <div class="reserva-header">
                                    <span class="reserva-id">Reserva #<?php echo $reserva['id']; ?></span>
                                    <span class="reserva-preco">MZN <?php echo number_format($reserva['preco'], 2, ',', '.'); ?></span>
                                </div>
                                <div class="reserva-passageiro">
                                    Passageiro: <?php echo htmlspecialchars($reserva['passageiro_nome']); ?>
                                </div>
                                <div class="reserva-viatura">
                                    Viatura: <?php echo htmlspecialchars($reserva['matricula']); ?>
                                </div>
                                <form method="POST" action="" class="form-reserva">
                                    <input type="hidden" name="reserva_id" value="<?php echo $reserva['id']; ?>">
                                    <div class="form-group">
                                        <label for="pagamento_valor_<?php echo $reserva['id']; ?>">Valor do Pagamento (MZN)</label>
                                        <input type="number" step="0.01" name="pagamento_valor" id="pagamento_valor_<?php echo $reserva['id']; ?>" value="<?php echo $reserva['preco']; ?>" required>
                                    </div>
                                    <button type="submit" class="btn btn-success"><i class="fas fa-check"></i> Confirmar Reserva</button>
                                </form>
                            </li>
                            <?php endwhile; ?>
                        </ul>
                    <?php else: ?>
                        <p>Nenhuma reserva pendente encontrada.</p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Tab Viagens -->
            <div id="viagens" class="tab-content">
                <?php if ($proximas_viagens->num_rows > 0): ?>
                <div class="info-box">
                    <h3><i class="fas fa-calendar-check"></i> Próximas Viagens</h3>
                    <ul class="viagens-list">
                        <?php while ($viagem = $proximas_viagens->fetch_assoc()): ?>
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
            </div>

            <!-- Tab Informações -->
            <div id="informacoes" class="tab-content">
                <!-- Informações em Grid -->
                <div class="dashboard-info">
                    <div class="info-box">
                        <h3><i class="fas fa-newspaper"></i> Notícias</h3>
                        <ul class="news-list">
                            <?php foreach ($noticias as $noticia): ?>
                                <li class="news-item">
                                    <a href="<?php echo htmlspecialchars($noticia['link']); ?>" target="_blank">
                                        <?php echo htmlspecialchars($noticia['titulo']); ?>
                                    </a>
                                    <?php if (!empty($noticia['data'])): ?>
                                        <div class="news-date">
                                            <?php echo date('d/m/Y', strtotime($noticia['data'])); ?>
                                        </div>
                                    <?php endif; ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>

                    <div class="info-box">
                        <h3><i class="fas fa-cloud-sun"></i> Clima</h3>
                        <p>Temperatura: <?php echo htmlspecialchars($clima_info['temperatura']); ?>°C</p>
                        <div class="weather-icon" style="font-size: 3rem; text-align: center; margin: 15px 0;">
                            <i class="fas fa-sun" style="color: #ffc107;"></i>
                        </div>
                        <p style="text-align: center;">Previsão: Ensolarado<br>Úmidade: 45%<br>Vento: 15 km/h</p>
                    </div>

                    <div class="info-box">
                        <h3><i class="fas fa-map-marked-alt"></i> Minha Localização</h3>
                        <div id="map"></div>
                        <p style="margin-top: 15px; text-align: center;">
                            <i class="fas fa-info-circle"></i> Sua localização atual e rotas próximas
                        </p>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>
    <script>
        function initMap() {
            var map = L.map('map').setView([-25.9667, 32.5833], 12);

            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
            }).addTo(map);

            // Adicionar marcador para a localização atual
            var marker = L.marker([-25.9667, 32.5833]).addTo(map)
                .bindPopup('Sua localização atual<br><strong>Maputo, Mozambique</strong>')
                .openPopup();

            // Adicionar algumas rotas de exemplo
            var routePoints = [
                [-25.9567, 32.5733],
                [-25.9667, 32.5833],
                [-25.9767, 32.5933]
            ];

            var polyline = L.polyline(routePoints, {color: 'blue'}).addTo(map);
        }

        function openTab(evt, tabName) {
            // Esconde todos os conteúdos das tabs
            var tabcontent = document.getElementsByClassName("tab-content");
            for (var i = 0; i < tabcontent.length; i++) {
                tabcontent[i].classList.remove("active");
            }

            // Remove a classe active de todas as tabs
            var tabs = document.getElementsByClassName("tab");
            for (var i = 0; i < tabs.length; i++) {
                tabs[i].classList.remove("active");
            }

            // Mostra a tab atual e adiciona a classe active ao botão
            document.getElementById(tabName).classList.add("active");
            evt.currentTarget.classList.add("active");
        }

        document.addEventListener('DOMContentLoaded', function() {
            initMap();
            
            // Verificar se há mensagens para exibir
            <?php if (isset($success_msg) || isset($error_msg)): ?>
                setTimeout(function() {
                    document.querySelectorAll('.alert').forEach(function(alert) {
                        alert.style.display = 'none';
                    });
                }, 5000);
            <?php endif; ?>
        });
    </script>
</body>
</html>
<?php $conn->close(); ?>