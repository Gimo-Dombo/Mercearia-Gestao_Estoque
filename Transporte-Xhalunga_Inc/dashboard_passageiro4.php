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

// Buscar informações do usuário
$sqlUser = "SELECT nome, foto_perfil, email, telefone FROM usuarios WHERE id = $usuarioId";
$resultUser = mysqli_query($conn, $sqlUser);

if ($resultUser && mysqli_num_rows($resultUser) > 0) {
    $userData = mysqli_fetch_assoc($resultUser);
    $_SESSION['nome'] = $userData['nome'];
    $_SESSION['foto_perfil'] = $userData['foto_perfil'] ?? 'imagens/default-profile.jpg';
} else {
    die("Erro: Usuário não encontrado no banco de dados.");
}

// Upload de foto de perfil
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
                $_SESSION['foto_perfil'] = $target_file;
                $target_file_escaped = $conn->real_escape_string($target_file);
                $query = "UPDATE usuarios SET foto_perfil = '$target_file_escaped' WHERE id = $usuarioId";
                $conn->query($query);
                $mensagem = "Foto de perfil atualizada com sucesso!";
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

// Função para obter notícias de Moçambique
function getNoticias() {
    $feeds = [
        "https://www.opais.co.mz/feed/",
        "https://www.jornalnoticias.co.mz/feed/",
        "https://cartamz.com/feed/"
    ];

    $noticias = [];
    $contador = 0;

    foreach ($feeds as $feed_url) {
        if ($contador >= 5) break;
        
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

// Função para obter viaturas disponíveis próximas
function getViaturasProximas($latitude, $longitude, $raio_km = 5) {
    global $conn;
    $latitude = $conn->real_escape_string($latitude);
    $longitude = $conn->real_escape_string($longitude);
    $raio_metros = $raio_km * 1000;

    $sql = "
        SELECT 
            v.id, v.modelo, v.matricula, v.tipo_veiculo, v.capacidade,
            lv.latitude, lv.longitude, lv.ultima_atualizacao,
            ROUND(ST_Distance_Sphere(
                point(lv.longitude, lv.latitude), 
                point($longitude, $latitude)
            ) / 1000, 2) as distancia_km,
            ROUND(
                (ST_Distance_Sphere(
                    point(lv.longitude, lv.latitude), 
                    point($longitude, $latitude)
                ) / 1000) / 40 * 60
            ) as tempo_estimado_minutos
        FROM viaturas v
        JOIN localizacoes_viaturas lv ON v.id = lv.viatura_id
        WHERE v.status = 'disponivel'
        AND v.em_servico = 1
        AND ST_Distance_Sphere(
            point(lv.longitude, lv.latitude), 
            point($longitude, $latitude)
        ) <= $raio_metros
        ORDER BY distancia_km ASC
        LIMIT 10
    ";

    $result = $conn->query($sql);
    $viaturas = [];
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $viaturas[] = $row;
        }
    }
    return $viaturas;
}

// Função para obter informações do clima
function getClima() {
    $apiKey = "sua_chave_api"; // Substitua pela sua chave de API
    $cidade = 'Maputo';
    $url = "https://api.openweathermap.org/data/2.5/weather?q=$cidade&units=metric&lang=pt&appid=$apiKey";

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    
    $response = curl_exec($ch);
    curl_close($ch);

    if ($response) {
        $dados = json_decode($response, true);
        if ($dados && isset($dados['main'])) {
            return [
                "temperatura" => $dados['main']['temp'],
                "descricao" => $dados['weather'][0]['description'],
                "humidade" => $dados['main']['humidity'],
                "vento" => $dados['wind']['speed']
            ];
        }
    }
    return [
        "temperatura" => "N/A",
        "descricao" => "Informações não disponíveis",
        "humidade" => "N/A",
        "vento" => "N/A"
    ];
}

// Função para solicitar transporte
function solicitarTransporte($usuarioId, $viaturaId, $origem, $destino) {
    global $conn;
    
    $usuarioId = $conn->real_escape_string($usuarioId);
    $viaturaId = $conn->real_escape_string($viaturaId);
    $origem = $conn->real_escape_string($origem);
    $destino = $conn->real_escape_string($destino);
    
    // Verificar se a viatura ainda está disponível
    $sql_check = "SELECT status FROM viaturas WHERE id = $viaturaId AND status = 'disponivel'";
    $result_check = $conn->query($sql_check);
    
    if ($result_check && $result_check->num_rows > 0) {
        $sql = "INSERT INTO solicitacoes_transporte 
                (usuario_id, viatura_id, origem, destino, status, data_solicitacao) 
                VALUES ($usuarioId, $viaturaId, '$origem', '$destino', 'pendente', NOW())";
        
        if ($conn->query($sql)) {
            // Atualizar status da viatura para ocupada
            $sql_update = "UPDATE viaturas SET status = 'ocupada' WHERE id = $viaturaId";
            $conn->query($sql_update);
            
            return ["success" => true, "message" => "Solicitação de transporte enviada com sucesso!"];
        }
    }
    
    return ["success" => false, "message" => "Viatura não disponível. Por favor, selecione outra."];
}

// Processar solicitação de transporte
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['solicitar_transporte'])) {
    $viaturaId = intval($_POST['viatura_id']);
    $origem = mysqli_real_escape_string($conn, $_POST['origem']);
    $destino = mysqli_real_escape_string($conn, $_POST['destino']);
    
    $resultado = solicitarTransporte($usuarioId, $viaturaId, $origem, $destino);
    $mensagem = $resultado['message'];
    $erro = !$resultado['success'];
}

// Obter localização do usuário (simulada para Maputo)
$userLocation = ['latitude' => '-25.9667', 'longitude' => '32.5833'];
$viaturasProximas = getViaturasProximas($userLocation['latitude'], $userLocation['longitude']);
$climaInfo = getClima();
$noticias = getNoticias();

// Buscar histórico de solicitações do usuário
$sqlSolicitacoes = "SELECT st.*, v.modelo, v.matricula, v.tipo_veiculo
                   FROM solicitacoes_transporte st
                   JOIN viaturas v ON st.viatura_id = v.id
                   WHERE st.usuario_id = $usuarioId
                   ORDER BY st.data_solicitacao DESC
                   LIMIT 5";
$solicitacoesResult = $conn->query($sqlSolicitacoes);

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
    <title>Dashboard do Passageiro - Xhalunga Transportes</title>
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

        /* Profile Container */
        .profile-container {
            background-color: var(--white);
            border-radius: var(--radius);
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: var(--shadow);
            display: grid;
            grid-template-columns: auto 1fr;
            gap: 20px;
            align-items: center;
        }

        @media (max-width: 768px) {
            .profile-container {
                grid-template-columns: 1fr;
                text-align: center;
            }
        }

        .profile-img-large {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            border: 3px solid var(--primary-blue);
            object-fit: cover;
        }

        .profile-info h3 {
            color: var(--primary-blue);
            margin-bottom: 10px;
        }

        .profile-info p {
            margin-bottom: 5px;
            color: var(--dark-gray);
        }

        /* Viaturas List */
        .viaturas-container {
            margin-bottom: 25px;
        }

        .viatura-item {
            background-color: var(--white);
            border-radius: var(--radius);
            padding: 20px;
            margin-bottom: 15px;
            box-shadow: var(--shadow);
            border-left: 4px solid var(--success);
            transition: var(--transition);
        }

        .viatura-item:hover {
            transform: translateX(5px);
        }

        .viatura-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }

        .viatura-modelo {
            font-weight: bold;
            color: var(--primary-blue);
            font-size: 1.2rem;
        }

        .viatura-tipo {
            background-color: var(--light-blue);
            color: var(--primary-blue);
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 0.8rem;
            font-weight: 500;
        }

        .viatura-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 10px;
            margin-bottom: 15px;
        }

        .viatura-detail {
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

        .viatura-action {
            margin-top: 15px;
        }

        /* Map */
        .map-container {
            background-color: var(--white);
            border-radius: var(--radius);
            padding: 20px;
            margin-bottom: 25px;
            box-shadow: var(--shadow);
        }

        #map {
            height: 400px;
            border-radius: var(--radius);
            overflow: hidden;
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

        /* Lists */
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

        .btn-sm {
            padding: 8px 15px;
            font-size: 0.9rem;
        }

        /* Tabela */
        .tabela-container {
            background-color: var(--white);
            border-radius: var(--radius);
            overflow: hidden;
            box-shadow: var(--shadow);
            margin-bottom: 25px;
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid var(--light-gray);
        }

        th {
            background-color: var(--primary-blue);
            color: var(--white);
            font-weight: 600;
            position: sticky;
            top: 0;
        }

        tr:nth-child(even) {
            background-color: var(--light-gray);
        }

        tr:hover {
            background-color: var(--light-blue);
        }

        .status {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 500;
        }

        .status-pendente {
            background-color: rgba(255, 193, 7, 0.2);
            color: var(--warning);
        }

        .status-aceito {
            background-color: rgba(40, 167, 69, 0.2);
            color: var(--success);
        }

        .status-cancelado {
            background-color: rgba(220, 53, 69, 0.2);
            color: var(--danger);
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
            
            .viatura-details {
                grid-template-columns: 1fr;
            }
            
            .form-grid {
                grid-template-columns: 1fr;
            }
            
            table {
                font-size: 0.85rem;
            }
            
            th, td {
                padding: 10px;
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
                <li><a href="dashboard_passageiro.php" class="active"><i class="fas fa-home"></i> Dashboard</a></li>
                <li><a href="solicitar_transporte.php"><i class="fas fa-car"></i> Solicitar Transporte</a></li>
                <li><a href="minhas_viagens.php"><i class="fas fa-history"></i> Minhas Viagens</a></li>
                <li><a href="rotas_disponiveis.php"><i class="fas fa-route"></i> Rotas Disponíveis</a></li>
                <li><a href="pagamentos.php"><i class="fas fa-credit-card"></i> Pagamentos</a></li>
                <li><a href="perfil_passageiro.php"><i class="fas fa-user"></i> Meu Perfil</a></li>
                <li><a href="ajuda.php"><i class="fas fa-question-circle"></i> Ajuda</a></li>
            </ul>
        </aside>
        <main class="content">
            <section class="welcome-section">
                <h2>Dashboard do Passageiro</h2>
                <h6><?php echo htmlspecialchars($_SESSION['nome']); ?></h6>
                <quote>O sucesso é a soma de pequenos esforços repetidos dia após dia</quote>
            </section>

            <!-- Alertas -->
            <?php if (!empty($mensagem)): ?>
                <div class="alert <?php echo $erro ? 'alert-error' : 'alert-success'; ?>">
                    <i class="fas <?php echo $erro ? 'fa-exclamation-circle' : 'fa-check-circle'; ?>"></i> 
                    <?php echo htmlspecialchars($mensagem); ?>
                </div>
            <?php endif; ?>

            <!-- Perfil Rápido -->
            <div class="profile-container">
                <img src="<?php echo htmlspecialchars($_SESSION['foto_perfil']); ?>" alt="Foto de Perfil" class="profile-img-large">
                <div class="profile-info">
                    <h3><?php echo htmlspecialchars($_SESSION['nome']); ?></h3>
                    <p><i class="fas fa-envelope"></i> <?php echo htmlspecialchars($userData['email'] ?? 'Não informado'); ?></p>
                    <p><i class="fas fa-phone"></i> <?php echo htmlspecialchars($userData['telefone'] ?? 'Não informado'); ?></p>
                    <form action="" method="post" enctype="multipart/form-data" style="margin-top: 15px;">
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

            <!-- Viaturas Próximas -->
            <div class="viaturas-container">
                <h3><i class="fas fa-car"></i> Viaturas Disponíveis Próximas</h3>
                <?php if (!empty($viaturasProximas)): ?>
                    <?php foreach ($viaturasProximas as $viatura): ?>
                    <div class="viatura-item">
                        <div class="viatura-header">
                            <span class="viatura-modelo"><?php echo htmlspecialchars($viatura['modelo']); ?></span>
                            <span class="viatura-tipo"><?php echo htmlspecialchars($viatura['tipo_veiculo']); ?></span>
                        </div>
                        <div class="viatura-details">
                            <div class="viatura-detail">
                                <span class="detail-label">Matrícula</span>
                                <span class="detail-value"><?php echo htmlspecialchars($viatura['matricula']); ?></span>
                            </div>
                            <div class="viatura-detail">
                                <span class="detail-label">Distância</span>
                                <span class="detail-value"><?php echo htmlspecialchars($viatura['distancia_km']); ?> km</span>
                            </div>
                            <div class="viatura-detail">
                                <span class="detail-label">Tempo Estimado</span>
                                <span class="detail-value">~<?php echo htmlspecialchars($viatura['tempo_estimado_minutos']); ?> min</span>
                            </div>
                            <div class="viatura-detail">
                                <span class="detail-label">Capacidade</span>
                                <span class="detail-value"><?php echo htmlspecialchars($viatura['capacidade']); ?> passageiros</span>
                            </div>
                        </div>
                        <div class="viatura-action">
                            <button class="btn btn-sm" onclick="solicitarTransporte(<?php echo $viatura['id']; ?>)">
                                <i class="fas fa-taxi"></i> Solicitar esta Viatura
                            </button>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="info-box">
                        <p>Nenhuma viatura disponível próxima da sua localização.</p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Mapa de Localização -->
            <div class="map-container">
                <h3><i class="fas fa-map-marked-alt"></i> Mapa de Viaturas Disponíveis</h3>
                <div id="map"></div>
            </div>

            <!-- Informações em Grid -->
            <div class="dashboard-info">
                <!-- Clima -->
                <div class="info-box">
                    <h3><i class="fas fa-cloud-sun"></i> Clima</h3>
                    <p>Temperatura: <?php echo htmlspecialchars($climaInfo['temperatura']); ?>°C</p>
                    <p>Condição: <?php echo ucfirst(htmlspecialchars($climaInfo['descricao'])); ?></p>
                    <p>Humidade: <?php echo htmlspecialchars($climaInfo['humidade']); ?>%</p>
                    <p>Vento: <?php echo htmlspecialchars($climaInfo['vento']); ?> m/s</p>
                </div>

                <!-- Notícias -->
                <div class="info-box">
                    <h3><i class="fas fa-newspaper"></i> Últimas Notícias</h3>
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

                <!-- Histórico de Solicitações -->
                <?php if ($solicitacoesResult && $solicitacoesResult->num_rows > 0): ?>
                <div class="info-box">
                    <h3><i class="fas fa-history"></i> Últimas Solicitações</h3>
                    <div style="max-height: 300px; overflow-y: auto;">
                        <?php while ($solicitacao = $solicitacoesResult->fetch_assoc()): 
                            $statusClass = 'status-' . strtolower($solicitacao['status']);
                        ?>
                        <div style="padding: 10px; border-bottom: 1px solid var(--light-gray);">
                            <div style="display: flex; justify-content: space-between;">
                                <strong><?php echo htmlspecialchars($solicitacao['modelo']); ?></strong>
                                                                <span class="status <?php echo $statusClass; ?>"><?php echo ucfirst($solicitacao['status']); ?></span>
                            </div>
                            <div style="font-size: 0.9rem; color: var(--dark-gray);">
                                <?php echo date('d/m/Y H:i', strtotime($solicitacao['data_solicitacao'])); ?>
                            </div>
                            <div style="font-size: 0.85rem;">
                                De: <?php echo htmlspecialchars($solicitacao['origem']); ?><br>
                                Para: <?php echo htmlspecialchars($solicitacao['destino']); ?>
                            </div>
                        </div>
                        <?php endwhile; ?>
                    </div>
                </div>
                <?php else: ?>
                <div class="info-box">
                    <h3><i class="fas fa-history"></i> Últimas Solicitações</h3>
                    <p>Nenhuma solicitação encontrada.</p>
                </div>
                <?php endif; ?>

                <!-- Estatísticas Rápidas -->
                <div class="info-box">
                    <h3><i class="fas fa-chart-pie"></i> Estatísticas</h3>
                    <?php
                    // Consulta para estatísticas
                    $sqlStats = "SELECT 
                                COUNT(*) as total_viagens,
                                SUM(CASE WHEN status = 'concluida' THEN 1 ELSE 0 END) as viagens_concluidas,
                                SUM(CASE WHEN status = 'pendente' THEN 1 ELSE 0 END) as viagens_pendentes
                                FROM solicitacoes_transporte 
                                WHERE usuario_id = $usuarioId";
                    $resultStats = $conn->query($sqlStats);
                    $stats = $resultStats->fetch_assoc();
                    ?>
                    <p>Total de Viagens: <strong><?php echo $stats['total_viagens']; ?></strong></p>
                    <p>Viagens Concluídas: <strong><?php echo $stats['viagens_concluidas']; ?></strong></p>
                    <p>Viagens Pendentes: <strong><?php echo $stats['viagens_pendentes']; ?></strong></p>
                    <p>Avaliação Média: <strong>4.8/5</strong> <i class="fas fa-star" style="color: gold;"></i></p>
                </div>
            </div>

            <!-- Formulário de Solicitação de Transporte (modal) -->
            <div id="modalSolicitacao" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.5); z-index: 1000;">
                <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); background-color: white; padding: 30px; border-radius: var(--radius); width: 90%; max-width: 500px;">
                    <h3 style="margin-bottom: 20px;"><i class="fas fa-taxi"></i> Solicitar Transporte</h3>
                    <form id="formSolicitacao" method="POST">
                        <input type="hidden" id="viatura_id" name="viatura_id">
                        <div class="form-group">
                            <label for="origem">Origem:</label>
                            <input type="text" id="origem" name="origem" required value="Sede Principal">
                        </div>
                        <div class="form-group">
                            <label for="destino">Destino:</label>
                            <input type="text" id="destino" name="destino" required placeholder="Digite o destino">
                        </div>
                        <div class="form-group">
                            <label for="passageiros">Número de Passageiros:</label>
                            <input type="number" id="passageiros" name="passageiros" min="1" max="12" value="1" required>
                        </div>
                        <div class="form-group">
                            <label for="observacoes">Observações:</label>
                            <textarea id="observacoes" name="observacoes" rows="3" placeholder="Informações adicionais..."></textarea>
                        </div>
                        <div style="display: flex; gap: 10px; justify-content: flex-end; margin-top: 20px;">
                            <button type="button" onclick="fecharModal()" style="padding: 10px 20px; background-color: var(--medium-gray); border: none; border-radius: var(--radius); cursor: pointer;">Cancelar</button>
                            <button type="submit" name="solicitar_transporte" class="btn">Solicitar Transporte</button>
                        </div>
                    </form>
                </div>
            </div>
        </main>
    </div>

    <script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>
    <script>
        // Mapa de localização
        function initMap() {
            const map = L.map('map').setView([-25.9667, 32.5833], 13);
            
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; OpenStreetMap contributors'
            }).addTo(map);

            // Adicionar marcador do usuário
            const userMarker = L.marker([-25.9667, 32.5833])
                .addTo(map)
                .bindPopup('Sua localização')
                .openPopup();

            // Adicionar marcadores das viaturas (dados simulados)
            const viaturas = [
                {lat: -25.9680, lng: 32.5850, modelo: "Toyota Corolla", matricula: "AB-123-CD"},
                {lat: -25.9650, lng: 32.5800, modelo: "Mercedes Vito", matricula: "EF-456-GH"},
                {lat: -25.9700, lng: 32.5900, modelo: "Volkswagen Transporter", matricula: "IJ-789-KL"}
            ];

            viaturas.forEach(viatura => {
                L.marker([viatura.lat, viatura.lng])
                    .addTo(map)
                    .bindPopup(`
                        <strong>${viatura.modelo}</strong><br>
                        Matrícula: ${viatura.matricula}<br>
                        <button onclick="solicitarTransporteSimulado()" class="btn btn-sm" style="margin-top: 5px;">
                            Solicitar
                        </button>
                    `);
            });
        }

        // Inicializar mapa quando a página carregar
        document.addEventListener('DOMContentLoaded', initMap);

        // Mostrar nome do arquivo selecionado
        document.getElementById('foto_perfil').addEventListener('change', function(e) {
            const fileName = e.target.files[0]?.name || 'Nenhum arquivo selecionado';
            document.getElementById('file-name').textContent = fileName;
        });

        // Funções para o modal de solicitação
        function solicitarTransporte(viaturaId) {
            document.getElementById('viatura_id').value = viaturaId;
            document.getElementById('modalSolicitacao').style.display = 'block';
        }

        function solicitarTransporteSimulado() {
            alert('Funcionalidade de solicitação será implementada em breve!');
        }

        function fecharModal() {
            document.getElementById('modalSolicitacao').style.display = 'none';
        }

        // Fechar modal clicando fora
        document.getElementById('modalSolicitacao').addEventListener('click', function(e) {
            if (e.target === this) {
                fecharModal();
            }
        });

        // Geocalização do usuário
        if (navigator.geolocation) {
            navigator.geolocation.getCurrentPosition(
                function(position) {
                    console.log('Localização do usuário:', position.coords.latitude, position.coords.longitude);
                    // Aqui você pode atualizar o mapa com a localização real do usuário
                },
                function(error) {
                    console.log('Erro ao obter localização:', error);
                }
            );
        }

        // Notificações em tempo real (simulação)
        function simularNotificacoes() {
            setTimeout(() => {
                const alerta = document.createElement('div');
                alerta.className = 'alert alert-info';
                alerta.innerHTML = '<i class="fas fa-info-circle"></i> Novo motorista disponível na sua área!';
                document.querySelector('.content').insertBefore(alerta, document.querySelector('.welcome-section').nextSibling);
                
                setTimeout(() => {
                    alerta.remove();
                }, 5000);
            }, 10000);
        }

        simularNotificacoes();
    </script>
</body>
</html>