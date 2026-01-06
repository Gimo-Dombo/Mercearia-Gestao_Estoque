<?php
session_start();
include 'database.php';

// Redireciona para o login se o usuário não for proprietário
if (!isset($_SESSION['tipo_usuario']) || $_SESSION['tipo_usuario'] !== 'proprietario') {
    header('Location: login.php');
    exit();
}

// Mock de dados do usuário
$_SESSION['nome'] = $_SESSION['nome'] ?? 'Proprietário Exemplo';

// Código de logout
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: index.php');
    exit();
}

// Código para upload da foto de perfil
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['foto_perfil'])) {
    $target_dir = "uploads/";
    $target_file = $target_dir . basename($_FILES["foto_perfil"]["name"]);

    if (move_uploaded_file($_FILES["foto_perfil"]["tmp_name"], $target_file)) {
        $conn = new mysqli("localhost", "root", "", "transporte");

        if ($conn->connect_error) {
            die("Conexão falhou: " . $conn->connect_error);
        }

        $sql = "UPDATE usuarios SET foto_perfil = '$target_file' WHERE id = " . intval($_SESSION['user_id']);
        if ($conn->query($sql) === TRUE) {
            $_SESSION['foto_perfil'] = $target_file;
        } else {
            echo "Erro ao atualizar a imagem: " . $conn->error;
        }
        $conn->close();
    } else {
        echo "Erro ao fazer upload da imagem.";
    }
}



// Função para obter informações de tráfego via API
function getTrafego() {
    $api_key = 'SUA_API_KEY_DO_HERE_MAPS';
    $latitude = '-25.9667'; // Latitude de exemplo
    $longitude = '32.5833'; // Longitude de exemplo
    $url = "https://traffic.ls.hereapi.com/traffic/6.3/incidents.json?apiKey=$api_key&prox=$latitude,$longitude,5000";

    $response = @file_get_contents($url);
    if ($response === false) {
        return "Erro ao obter informações de tráfego.";
    }

    $data = json_decode($response, true);

    if (isset($data['TRAFFIC_ITEMS']['TRAFFIC_ITEM'])) {
        return implode('<br>', array_map(fn($item) => $item['TRAFFIC_ITEM_DESCRIPTION'][0]['value'], $data['TRAFFIC_ITEMS']['TRAFFIC_ITEM']));
    }

    return "Erro ao obter informações de tráfego.";
}


// Função para obter rotas e viaturas
function getRotasViaturas($conn) {
    $sql = "SELECT rotas.nome_rota AS rota_nome, viatura.matricula AS viatura_matricula 
            FROM rota rotas 
            JOIN viaturas viatura ON rotas.veiculo_id = viatura.id";

    $result = $conn->query($sql);

    if (!$result) {
        die("Erro na consulta SQL: " . $conn->error);
    }

    $rotas_viaturas = [];
    while ($row = $result->fetch_assoc()) {
        $rotas_viaturas[] = "Rota: " . $row['rota_nome'] . " - Viatura: " . $row['viatura_matricula'];
    }

    return $rotas_viaturas;
}

// Função para obter o clima usando Meteoblue Free Weather API
function getClima() {
    $apiKey = "x9iEdcvpuM42YNkII"; // Substitua pela sua chave de API Meteoblue
    $latitude = "-25.9667"; // Latitude de Maputo
    $longitude = "32.5833"; // Longitude de Maputo
    $url = "https://api.meteoblue.com/weather/forecast?apikey={$apiKey}&lat={$latitude}&lon={$longitude}&units=C";

    $response = @file_get_contents($url);
    if ($response) {
        $dados = json_decode($response, true);
        if ($dados && isset($dados['temperature'])) {
            return "Temperatura atual: " . $dados['temperature']['2m'] . "°C, " . $dados['description'];
        }
    }
    return "Informações do clima não disponíveis.";
}

$clima = getClima();


// Função para obter notícias de Moçambique
function getNoticias() {
    $feeds = [
        "https://www.opais.co.mz/feed/",
        "https://www.jornalnoticias.co.mz/feed/",
        "https://cartamz.com/feed/",
        "https://www.dw.com/pt-002/rss-xml/s-12128"
    ];

    $noticias = [];

    foreach ($feeds as $feed_url) {
        $rss = @simplexml_load_file($feed_url);
        if ($rss) {
            foreach ($rss->channel->item as $item) {
                $noticias[] = [
                    "titulo" => (string)$item->title,
                    "link" => (string)$item->link
                ];
            }
        }
    }
    return !empty($noticias) ? $noticias : [["titulo" => "Sem notícias disponíveis."]];
}


$num_usuarios = $conn->query("SELECT COUNT(*) AS total FROM usuarios")->fetch_assoc()['total'];
$num_veiculos = $conn->query("SELECT COUNT(*) AS total FROM viaturas")->fetch_assoc()['total'];
$num_motoristas_cobradores = $conn->query("SELECT COUNT(*) AS total FROM usuarios WHERE tipo_usuario IN ('motorista', 'cobrador')")->fetch_assoc()['total'];
$_SESSION['foto_perfil'] = $conn->query("SELECT foto_perfil FROM usuarios WHERE id = " . intval($_SESSION['usuario_id']))->fetch_assoc()['foto_perfil'];

$num_veiculos_rotas = $conn->query("
    SELECT 
        COUNT(DISTINCT viatura_id) AS total,
        terminal_partida,
        terminal_destino,
        viagem_id
    FROM motoristas1
    JOIN rotas ON motoristas.rota_id = rotas.id
    WHERE motoristas.rota_id IS NOT NULL
    GROUP BY terminal_partida, terminal_destino, viagem_id
")->fetch_all(MYSQLI_ASSOC);


$noticias = getNoticias();
$trafego = getTrafego();
$clima = getClima();
$rotas_viaturas = getRotasViaturas($conn);

$conn->close();
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Painel de Controle - Xhalunga Transportes</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet/dist/leaflet.css">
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

        .top-bar-actions {
            display: flex;
            gap: 15px;
            align-items: center;
        }

        .notification-bell {
            position: relative;
            cursor: pointer;
        }

        .notification-badge {
            position: absolute;
            top: -5px;
            right: -5px;
            background-color: var(--danger);
            color: white;
            border-radius: 50%;
            width: 18px;
            height: 18px;
            font-size: 0.7rem;
            display: flex;
            align-items: center;
            justify-content: center;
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
            transition: var(--transition);
        }

        .sidebar.collapsed {
            width: 80px;
        }

        .sidebar-toggle {
            position: absolute;
            top: 10px;
            right: -15px;
            background: var(--primary-blue);
            color: white;
            width: 30px;
            height: 30px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            box-shadow: var(--shadow);
            z-index: 10;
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
            transition: var(--transition);
        }

        .sidebar.collapsed a i {
            margin-right: 0;
        }

        .sidebar a span {
            transition: var(--transition);
        }

        .sidebar.collapsed a span {
            display: none;
        }

        .sidebar a:hover, .sidebar a.active {
            background-color: rgba(255, 255, 255, 0.1);
            border-left-color: var(--white);
        }

        /* Main Content */
        .content {
            flex: 1;
            padding: 30px;
            transition: var(--transition);
        }

        .content.expanded {
            margin-left: -200px;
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
            display: grid;
            grid-template-columns: auto 1fr auto;
            gap: 20px;
            align-items: center;
        }

        .profile-img-large {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            border: 3px solid var(--primary-blue);
            object-fit: cover;
            margin-bottom: 0;
        }

        .profile-info {
            padding: 0 20px;
        }

        .profile-info p {
            margin-bottom: 8px;
            font-size: 1.1rem;
        }

        .profile-info strong {
            color: var(--primary-blue);
        }

        /* Dashboard Stats */
        .dashboard-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 25px;
        }

        .stat-box {
            background: linear-gradient(135deg, var(--primary-blue), var(--secondary-blue));
            color: var(--white);
            padding: 20px;
            border-radius: var(--radius);
            text-align: center;
            box-shadow: var(--shadow);
            transition: var(--transition);
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
        }

        .stat-box:hover {
            transform: translateY(-5px);
        }

        .stat-box i {
            font-size: 2.5rem;
            margin-bottom: 15px;
        }

        .stat-box h3 {
            font-size: 1rem;
            margin-bottom: 10px;
            font-weight: 500;
        }

        .stat-box p {
            font-size: 2.2rem;
            font-weight: 700;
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
            height: 100%;
        }

        .info-box:hover {
            box-shadow: 0 6px 12px rgba(0, 0, 0, 0.15);
        }

        .info-box h3 {
            color: var(--primary-blue);
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--light-blue);
            display: flex;
            align-items: center;
        }

        .info-box h3 i {
            margin-right: 10px;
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
        }

        .upload-form label {
            display: block;
            margin-bottom: 8px;
            color: var(--dark-gray);
            font-weight: 500;
        }

        .file-input-container {
            position: relative;
            margin-bottom: 15px;
        }

        .file-input-container input[type="file"] {
            width: 100%;
            padding: 10px;
            border: 1px solid var(--medium-gray);
            border-radius: var(--radius);
            background-color: var(--light-gray);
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

        .btn-warning {
            background-color: var(--warning);
            color: #333;
        }

        .btn-danger {
            background-color: var(--danger);
        }

        /* List Styles */
        .info-list {
            list-style: none;
            padding-left: 0;
        }

        .info-list li {
            padding: 10px 0;
            border-bottom: 1px solid var(--light-gray);
            display: flex;
            align-items: center;
        }

        .info-list li:last-child {
            border-bottom: none;
        }

        .info-list i {
            margin-right: 10px;
            color: var(--primary-blue);
        }

        /* News Links */
        .news-list a {
            color: var(--secondary-blue);
            text-decoration: none;
            transition: var(--transition);
            display: block;
            padding: 8px 0;
        }

        .news-list a:hover {
            color: var(--primary-blue);
            text-decoration: underline;
        }

        /* Traffic and Weather */
        .traffic-info, .weather-info {
            padding: 15px;
            background-color: var(--light-blue);
            border-radius: var(--radius);
            margin-top: 10px;
        }

        /* Quick Actions */
        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin: 25px 0;
        }

        .action-card {
            background: white;
            border-radius: var(--radius);
            padding: 20px;
            text-align: center;
            box-shadow: var(--shadow);
            transition: var(--transition);
            cursor: pointer;
        }

        .action-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 15px rgba(0, 0, 0, 0.1);
        }

        .action-card i {
            font-size: 2rem;
            color: var(--primary-blue);
            margin-bottom: 15px;
        }

        .action-card h4 {
            color: var(--primary-blue);
            margin-bottom: 10px;
        }

        /* Responsive Design */
        @media (max-width: 1200px) {
            .profile-container {
                grid-template-columns: 1fr;
                text-align: center;
            }
            
            .profile-info {
                padding: 0;
            }
        }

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
            
            .dashboard-info, .dashboard-stats {
                grid-template-columns: 1fr;
            }
            
            .quick-actions {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 768px) {
            .top-bar {
                flex-direction: column;
                text-align: center;
                gap: 10px;
                padding: 15px;
            }
            
            .top-bar-actions {
                flex-direction: column;
                gap: 10px;
            }
            
            .user-info {
                flex-direction: column;
            }
            
            .content {
                padding: 15px;
            }
            
            .quick-actions {
                grid-template-columns: 1fr;
            }
            
            .welcome-section {
                text-align: center;
            }
        }

        /* Animation */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .info-box, .stat-box, .action-card {
            animation: fadeIn 0.5s ease-out;
        }

        /* Chart container */
        .chart-container {
            width: 100%;
            height: 300px;
            margin: 20px 0;
        }

        /* Modal */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            z-index: 2000;
            align-items: center;
            justify-content: center;
        }

        .modal-content {
            background-color: white;
            padding: 25px;
            border-radius: var(--radius);
            width: 90%;
            max-width: 500px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.3);
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 1px solid var(--medium-gray);
        }

        .close-modal {
            font-size: 1.5rem;
            cursor: pointer;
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
        }

        .tab.active {
            border-bottom: 3px solid var(--primary-blue);
            color: var(--primary-blue);
            font-weight: 600;
        }

        .tab-content {
            display: none;
        }

        .tab-content.active {
            display: block;
        }
    </style>
</head>
<body>
    <header class="top-bar">
        <h1><i class="fas fa-bus"></i> Xhalunga Transportes</h1>
        <div class="top-bar-actions">
            <div class="notification-bell">
                <i class="fas fa-bell"></i>
                <span class="notification-badge">3</span>
            </div>
            <div class="user-info">
                <img src="<?php echo $_SESSION['foto_perfil'] ?? 'uploads/exemplo_perfil.jpg'; ?>" alt="Foto do Usuário" class="profile-img-small">
                <span>Bem-vindo, <?php echo $_SESSION['nome']; ?></span>
                <a href="?logout=true"><i class="fas fa-sign-out-alt"></i> Sair</a>
            </div>
        </div>
    </header>
    <div class="main-container">
        <aside class="sidebar">
            <div class="sidebar-toggle" id="sidebarToggle">
                <i class="fas fa-chevron-left"></i>
            </div>
            <ul>
                <li><a href="proprietario_dashboardExp.php" class="active"><i class="fas fa-chart-line"></i> <span>Visão Geral</span></a></li>
                <li><a href="cadastro_viatura002.php"><i class="fas fa-bus-alt"></i> <span>Cadastrar Viaturas</span></a></li>
                <li><a href="cadastro_associar_cobrador.php"><i class="fas fa-user-tie"></i> <span>Associar Viatura ao Cobrador</span></a></li>
                <li><a href="cadastro_associr_motorista.php"><i class="fas fa-user"></i> <span>Associar Viatura ao Motorista</span></a></li>
                <li><a href="api_rota2.php"><i class="fas fa-route"></i> <span>API de Rotas</span></a></li>
                <li><a href="associacao_cobrador.php"><i class="fas fa-link"></i> <span>Associação de Cobrador</span></a></li>
                <li><a href="alterar_status.php"><i class="fas fa-exchange-alt"></i> <span>Alterar Status</span></a></li>
                <li><a href="listar_notificacoes.php"><i class="fas fa-bell"></i> <span>Notificações</span></a></li>
                <li><a href="proprietario_dashboardExp.php"><i class="fas fa-tasks"></i> <span>Minhas Tarefas e Viaturas</span></a></li>
                <li><a href="proprietario2.php"><i class="fas fa-check-circle"></i> <span>Finalizar o Cadastro</span></a></li>
                <li><a href="proprietario_perfil.php"><i class="fas fa-user-circle"></i> <span>Meu Perfil</span></a></li>
            </ul>
        </aside>
        <main class="content" id="mainContent">
            <section class="welcome-section">
                <h2>Bem-vindo, Proprietário</h2>
                <h6><?php echo htmlspecialchars($_SESSION['nome']); ?></h6>
                <quote>O sucesso é a soma de pequenos esforços repetidos dia após dia</quote>
            </section>
            
            <div class="quick-actions">
                <div class="action-card" onclick="location.href='cadastro_viatura002.php'">
                    <i class="fas fa-bus"></i>
                    <h4>Nova Viatura</h4>
                    <p>Adicionar veículo à frota</p>
                </div>
                <div class="action-card" onclick="location.href='cadastro_associr_motorista.php'">
                    <i class="fas fa-user-plus"></i>
                    <h4>Associar Motorista</h4>
                    <p>Designar motorista à viatura</p>
                </div>
                <div class="action-card" onclick="location.href='api_rota2.html'">
                    <i class="fas fa-route"></i>
                    <h4>Planejar Rota</h4>
                    <p>Criar nova rota de transporte</p>
                </div>
                <div class="action-card" onclick="location.href='listar_notificacoes.php'">
                    <i class="fas fa-bell"></i>
                    <h4>Notificações</h4>
                    <p>Ver alertas do sistema</p>
                </div>
            </div>
            
            <div class="profile-container">
                <div>
                    <img src="<?php echo $_SESSION['foto_perfil'] ?? 'uploads/exemplo_perfil.jpg'; ?>" alt="Foto do Usuário" class="profile-img-large">
                </div>
                <div class="profile-info">
                    <p>Nome: <strong><?php echo htmlspecialchars($_SESSION['nome']); ?></strong></p>
                    <p>Tipo: <strong>Proprietário</strong></p>
                    <p>Último acesso: <strong>Hoje, 08:45</strong></p>
                    <p>Status: <strong style="color: var(--success);">Online</strong></p>
                </div>
                <div class="upload-form">
                    <h3><i class="fas fa-camera"></i> Alterar Foto</h3>
                    <div class="file-input-container">
                        <input type="file" name="foto_perfil" id="foto_perfil">
                    </div>
                    <button type="submit" class="btn"><i class="fas fa-upload"></i> Upload</button>
                </div>
            </div>
            
            <div class="dashboard-stats">
                <div class="stat-box">
                    <i class="fas fa-users"></i>
                    <h3>Total de Usuários</h3>
                    <p><?php echo $num_usuarios; ?></p>
                </div>
                <div class="stat-box">
                    <i class="fas fa-bus"></i>
                    <h3>Total de Veículos</h3>
                    <p><?php echo $num_veiculos; ?></p>
                </div>
                <div class="stat-box">
                    <i class="fas fa-route"></i>
                    <h3>Veículos em Rotas</h3>
                    <p><?php echo count($num_veiculos_rotas); ?></p>
                </div>
                <div class="stat-box">
                    <i class="fas fa-user-friends"></i>
                    <h3>Motoristas e Cobradores</h3>
                    <p><?php echo $num_motoristas_cobradores; ?></p>
                </div>
            </div>
            
            <div class="tabs">
                <div class="tab active" data-tab="overview">Visão Geral</div>
                <div class="tab" data-tab="fleet">Frota</div>
                <div class="tab" data-tab="routes">Rotas</div>
                <div class="tab" data-tab="reports">Relatórios</div>
            </div>
            
            <div class="tab-content active" id="overview">
                <div class="dashboard-info">
                    <div class="info-box">
                        <h3><i class="fas fa-route"></i> Rotas e Viaturas</h3>
                        <ul class="info-list">
                            <?php foreach ($rotas_viaturas as $rota_viatura): ?>
                                <li><i class="fas fa-arrow-right"></i> <?php echo $rota_viatura; ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                    
                    <div class="info-box">
                        <h3><i class="fas fa-map-marked-alt"></i> Mapa das Viaturas</h3>
                        <div id="map"></div>
                        <div class="map-legend">
                            <p><i class="fas fa-bus" style="color: green;"></i> Disponível</p>
                            <p><i class="fas fa-bus" style="color: red;"></i> Em Circulação</p>
                        </div>
                    </div>
                </div>
                
                <div class="dashboard-info">
                    <div class="info-box">
                        <h3><i class="fas fa-newspaper"></i> Notícias</h3>
                        <ul class="news-list">
                            <?php
                            $noticias = getNoticias();
                            foreach ($noticias as $noticia) {
                                $titulo = $noticia['titulo'] ?? 'Título não disponível';
                                $link = $noticia['link'] ?? '#';
                                echo "<li><i class='fas fa-newspaper'></i> <a href='" . htmlspecialchars($link) . "' target='_blank'>" . htmlspecialchars($titulo) . "</a></li>";
                            }
                            ?>
                        </ul>
                    </div>
                    
                    <div class="info-box">
                        <h3><i class="fas fa-traffic-light"></i> Tráfego</h3>
                        <div class="traffic-info">
                            <p><?php echo $trafego; ?></p>
                        </div>
                    </div>
                    
                    <div class="info-box">
                        <h3><i class="fas fa-cloud-sun"></i> Clima</h3>
                        <div class="weather-info">
                            <p><?php echo htmlspecialchars($clima); ?></p>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="tab-content" id="fleet">
                <div class="info-box">
                    <h3><i class="fas fa-bus"></i> Gestão de Frota</h3>
                    <p>Informações detalhadas sobre a frota de veículos.</p>
                    <!-- Conteúdo da gestão de frota será adicionado aqui -->
                </div>
            </div>
            
            <div class="tab-content" id="routes">
                <div class="info-box">
                    <h3><i class="fas fa-route"></i> Gestão de Rotas</h3>
                    <p>Informações detalhadas sobre as rotas de transporte.</p>
                    <!-- Conteúdo da gestão de rotas será adicionado aqui -->
                </div>
            </div>
            
            <div class="tab-content" id="reports">
                <div class="info-box">
                    <h3><i class="fas fa-chart-bar"></i> Relatórios</h3>
                    <p>Relatórios e análises do sistema de transporte.</p>
                    <!-- Conteúdo de relatórios será adicionado aqui -->
                </div>
            </div>
        </main>
    </div>

    <div class="modal" id="notificationModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Notificações</h3>
                <span class="close-modal">&times;</span>
            </div>
            <div class="modal-body">
                <ul class="info-list">
                    <li><i class="fas fa-info-circle" style="color: var(--primary-blue);"></i> Nova viatura necessita de aprovação</li>
                    <li><i class="fas fa-exclamation-triangle" style="color: var(--warning);"></i> Manutenção preventiva necessária para 3 viaturas</li>
                    <li><i class="fas fa-check-circle" style="color: var(--success);"></i> Relatório mensal gerado com sucesso</li>
                </ul>
            </div>
        </div>
    </div>

    <script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>
    <script>
        // Toggle sidebar
        document.getElementById('sidebarToggle').addEventListener('click', function() {
            const sidebar = document.querySelector('.sidebar');
            const content = document.getElementById('mainContent');
            const icon = this.querySelector('i');
            
            sidebar.classList.toggle('collapsed');
            content.classList.toggle('expanded');
            
            if (sidebar.classList.contains('collapsed')) {
                icon.classList.remove('fa-chevron-left');
                icon.classList.add('fa-chevron-right');
            } else {
                icon.classList.remove('fa-chevron-right');
                icon.classList.add('fa-chevron-left');
            }
        });

        // Tab functionality
        const tabs = document.querySelectorAll('.tab');
        tabs.forEach(tab => {
            tab.addEventListener('click', () => {
                // Remove active class from all tabs and contents
                document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
                document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
                
                // Add active class to clicked tab and corresponding content
                tab.classList.add('active');
                document.getElementById(tab.dataset.tab).classList.add('active');
            });
        });

        // Notification modal
        const notificationBell = document.querySelector('.notification-bell');
        const notificationModal = document.getElementById('notificationModal');
        const closeModal = document.querySelector('.close-modal');
        
        notificationBell.addEventListener('click', () => {
            notificationModal.style.display = 'flex';
        });
        
        closeModal.addEventListener('click', () => {
            notificationModal.style.display = 'none';
        });
        
        window.addEventListener('click', (e) => {
            if (e.target === notificationModal) {
                notificationModal.style.display = 'none';
            }
        });

        // Initialize map
        function initMap() {
            var map = L.map('map').setView([-25.9667, 32.5833], 12);

            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
            }).addTo(map);

            // Mock data for vehicles (in a real application, this would come from the server)
            const availableVehicles = [
                {lat: -25.9567, lng: 32.5733, modelo: 'Mercedes Sprinter'},
                {lat: -25.9767, lng: 32.5933, modelo: 'Toyota Hiace'},
                {lat: -25.9467, lng: 32.5633, modelo: 'Volkswagen Kombi'}
            ];

            const circulatingVehicles = [
                {lat: -25.9667, lng: 32.5833, modelo: 'Hyundai County'},
                {lat: -25.9367, lng: 32.6033, modelo: 'Nissan Civilian'}
            ];

            // Add markers for available vehicles
            availableVehicles.forEach(viatura => {
                var marker = L.marker([viatura.lat, viatura.lng]).addTo(map)
                    .bindPopup(`<strong>${viatura.modelo}</strong><br>Disponível<br><button class="btn">Ver detalhes</button>`);
                
                // Custom icon for available vehicles
                marker.setIcon(
                    L.divIcon({
                        html: '<i class="fas fa-bus" style="color: green; font-size: 24px;"></i>',
                        className: 'custom-div-icon',
                        iconSize: [30, 30],
                        iconAnchor: [15, 15]
                    })
                );
            });

            // Add markers for circulating vehicles
            circulatingVehicles.forEach(viatura => {
                var marker = L.marker([viatura.lat, viatura.lng]).addTo(map)
                    .bindPopup(`<strong>${viatura.modelo}</strong><br>Em Circulação<br><button class="btn">Ver detalhes</button>`);
                
                // Custom icon for circulating vehicles
                marker.setIcon(
                    L.divIcon({
                        html: '<i class="fas fa-bus" style="color: red; font-size: 24px;"></i>',
                        className: 'custom-div-icon',
                        iconSize: [30, 30],
                        iconAnchor: [15, 15]
                    })
                );
            });
        }

        window.onload = initMap;
    </script>
</body>
</html>