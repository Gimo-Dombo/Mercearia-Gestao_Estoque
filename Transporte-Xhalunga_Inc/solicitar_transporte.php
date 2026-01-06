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

// Função para obter viaturas disponíveis próximas
function getViaturasProximas($latitude, $longitude, $raio_km = 10) {
    global $conn;
    $latitude = $conn->real_escape_string($latitude);
    $longitude = $conn->real_escape_string($longitude);
    $raio_metros = $raio_km * 1000;

    $sql = "
        SELECT 
            v.id, v.modelo, v.matricula, v.tipo_veiculo, v.capacidade, v.tarifa_base,
            v.motorista_id, u.nome as motorista_nome, u.telefone as motorista_telefone,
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
            ) as tempo_estimado_minutos,
            v.avaliacao_media, v.total_viagens
        FROM viaturas v
        JOIN localizacoes_viaturas lv ON v.id = lv.viatura_id
        JOIN usuarios u ON v.motorista_id = u.id
        WHERE v.status = 'disponivel'
        AND v.em_servico = 1
        AND ST_Distance_Sphere(
            point(lv.longitude, lv.latitude), 
            point($longitude, $latitude)
        ) <= $raio_metros
        ORDER BY distancia_km ASC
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

// Função para calcular preço da corrida
function calcularPrecoCorrida($distancia_km, $tarifa_base, $tipo_veiculo) {
    $multiplicadores = [
        'taxi' => 1.0,
        'yango' => 0.9,
        'uber' => 1.1,
        'executivo' => 1.5,
        'motociclo' => 0.7
    ];
    
    $multiplicador = $multiplicadores[strtolower($tipo_veiculo)] ?? 1.0;
    $preco = $tarifa_base + ($distancia_km * 15 * $multiplicador);
    
    return round(max($preco, $tarifa_base), 2);
}

// Função para solicitar transporte
function solicitarTransporte($usuarioId, $viaturaId, $origem, $destino, $preco) {
    global $conn;
    
    $usuarioId = $conn->real_escape_string($usuarioId);
    $viaturaId = $conn->real_escape_string($viaturaId);
    $origem = $conn->real_escape_string($origem);
    $destino = $conn->real_escape_string($destino);
    $preco = $conn->real_escape_string($preco);
    
    // Verificar se a viatura ainda está disponível
    $sql_check = "SELECT status FROM viaturas WHERE id = $viaturaId AND status = 'disponivel'";
    $result_check = $conn->query($sql_check);
    
    if ($result_check && $result_check->num_rows > 0) {
        $sql = "INSERT INTO solicitacoes_transporte 
                (usuario_id, viatura_id, origem, destino, preco, status, data_solicitacao) 
                VALUES ($usuarioId, $viaturaId, '$origem', '$destino', $preco, 'pendente', NOW())";
        
        if ($conn->query($sql)) {
            $solicitacao_id = $conn->insert_id;
            
            // Atualizar status da viatura para ocupada
            $sql_update = "UPDATE viaturas SET status = 'ocupada' WHERE id = $viaturaId";
            $conn->query($sql_update);
            
            return [
                "success" => true, 
                "message" => "Solicitação de transporte enviada com sucesso!",
                "solicitacao_id" => $solicitacao_id
            ];
        }
    }
    
    return ["success" => false, "message" => "Viatura não disponível. Por favor, selecione outra."];
}

// Obter localização do usuário (pode ser via GPS ou entrada manual)
$userLocation = ['latitude' => '-25.9667', 'longitude' => '32.5833']; // Maputo como padrão

// Se o usuário enviou uma localização manual
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['localizacao_manual'])) {
    $userLocation['latitude'] = $_POST['latitude'];
    $userLocation['longitude'] = $_POST['longitude'];
}

// Obter viaturas próximas
$viaturasProximas = getViaturasProximas($userLocation['latitude'], $userLocation['longitude']);

// Processar solicitação de transporte
$mensagem = '';
$erro = false;
$solicitacao_id = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['solicitar_transporte'])) {
    $viaturaId = intval($_POST['viatura_id']);
    $origem = mysqli_real_escape_string($conn, $_POST['origem']);
    $destino = mysqli_real_escape_string($conn, $_POST['destino']);
    
    // Encontrar a viatura selecionada para calcular o preço
    $viaturaSelecionada = null;
    foreach ($viaturasProximas as $viatura) {
        if ($viatura['id'] == $viaturaId) {
            $viaturaSelecionada = $viatura;
            break;
        }
    }
    
    if ($viaturaSelecionada) {
        $distancia_km = floatval($_POST['distancia_km']);
        $preco = calcularPrecoCorrida(
            $distancia_km, 
            $viaturaSelecionada['tarifa_base'], 
            $viaturaSelecionada['tipo_veiculo']
        );
        
        $resultado = solicitarTransporte($usuarioId, $viaturaId, $origem, $destino, $preco);
        $mensagem = $resultado['message'];
        $erro = !$resultado['success'];
        $solicitacao_id = $resultado['solicitacao_id'] ?? null;
    } else {
        $mensagem = "Viatura selecionada não encontrada.";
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
    <title>Solicitar Transporte - Xhalunga Transportes</title>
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

        /* Formulário */
        .form-container {
            background-color: var(--white);
            border-radius: var(--radius);
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: var(--shadow);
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
            cursor: pointer;
        }

        .viatura-item:hover {
            transform: translateX(5px);
        }

        .viatura-item.selected {
            border-left-color: var(--primary-blue);
            background-color: var(--light-blue);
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

        /* Preço Display */
        .preco-display {
            background-color: var(--light-blue);
            padding: 15px;
            border-radius: var(--radius);
            margin-bottom: 20px;
            text-align: center;
        }

        .preco-label {
            font-size: 0.9rem;
            color: var(--dark-gray);
            margin-bottom: 5px;
        }

        .preco-valor {
            font-size: 2rem;
            font-weight: bold;
            color: var(--success);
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
            
            .form-grid {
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
            
            .tabs {
                flex-direction: column;
            }
            
            .tab {
                width: 100%;
                text-align: center;
            }
            
            .viatura-details {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <header class="top-bar">
        <h1><i class="fas fa-taxi"></i> Xhalunga Transportes</h1>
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
                <li><a href="solicitar_transporte.php" class="active"><i class="fas fa-taxi"></i> Solicitar Transporte</a></li>
                <li><a href="minhas_viagens.php"><i class="fas fa-history"></i> Minhas Viagens</a></li>
                <li><a href="rotas_disponiveis.php"><i class="fas fa-route"></i> Rotas Disponíveis</a></li>
                <li><a href="pagamentos.php"><i class="fas fa-credit-card"></i> Pagamentos</a></li>
                <li><a href="perfil_passageiro.php"><i class="fas fa-user"></i> Meu Perfil</a></li>
            </ul>
        </aside>
        <main class="content">
            <section class="welcome-section">
                <h2>Solicitar Transporte</h2>
                <h6><?php echo htmlspecialchars($_SESSION['nome']); ?></h6>
            </section>

            <!-- Alertas -->
            <?php if (!empty($mensagem)): ?>
                <div class="alert <?php echo $erro ? 'alert-error' : 'alert-success'; ?>">
                    <i class="fas <?php echo $erro ? 'fa-exclamation-circle' : 'fa-check-circle'; ?>"></i> 
                    <?php echo htmlspecialchars($mensagem); ?>
                </div>
                
                <?php if (!$erro && $solicitacao_id): ?>
                <div class="alert alert-success">
                    <i class="fas fa-info-circle"></i> 
                    Nº da solicitação: <strong><?php echo $solicitacao_id; ?></strong>
                    <br>O motorista será contactado e chegará em breve.
                </div>
                <?php endif; ?>
            <?php endif; ?>

            <!-- Tabs -->
            <div class="tabs">
                <button class="tab active" onclick="openTab(event, 'localizacao')">Localização</button>
                <button class="tab" onclick="openTab(event, 'viaturas')">Viaturas Disponíveis</button>
                <button class="tab" onclick="openTab(event, 'confirmacao')">Confirmação</button>
            </div>

            <!-- Tab: Localização -->
            <div id="localizacao" class="tab-content active">
                <div class="form-container">
                    <h3><i class="fas fa-map-marker-alt"></i> Sua Localização</h3>
                    
                    <div class="map-container">
                        <div id="map"></div>
                    </div>
                    
                    <form method="POST" action="">
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="origem">Local de Partida</label>
                                <input type="text" id="origem" name="origem" required 
                                       placeholder="Digite seu local de partida">
                            </div>
                            
                            <div class="form-group">
                                <label for="destino">Destino</label>
                                <input type="text" id="destino" name="destino" required 
                                       placeholder="Digite seu destino">
                            </div>
                            
                            <div class="form-group">
                                <label for="latitude">Latitude</label>
                                <input type="text" id="latitude" name="latitude" 
                                       value="<?php echo $userLocation['latitude']; ?>" readonly>
                            </div>
                            
                            <div class="form-group">
                                <label for="longitude">Longitude</label>
                                <input type="text" id="longitude" name="longitude" 
                                       value="<?php echo $userLocation['longitude']; ?>" readonly>
                            </div>
                        </div>
                        
                        <button type="submit" name="localizacao_manual" class="btn">
                            <i class="fas fa-sync-alt"></i> Atualizar Localização
                        </button>
                    </form>
                </div>
            </div>

            <!-- Tab: Viaturas Disponíveis -->
            <div id="viaturas" class="tab-content">
                <div class="form-container">
                    <h3><i class="fas fa-car"></i> Viaturas Disponíveis</h3>
                    
                    <?php if (!empty($viaturasProximas)): ?>
                        <div class="viaturas-container">
                            <?php foreach ($viaturasProximas as $viatura): 
                                $preco_estimado = calcularPrecoCorrida(
                                    $viatura['distancia_km'], 
                                    $viatura['tarifa_base'], 
                                    $viatura['tipo_veiculo']
                                );
                            ?>
                            <div class="viatura-item" onclick="selecionarViatura(<?php echo $viatura['id']; ?>, <?php echo $preco_estimado; ?>, <?php echo $viatura['distancia_km']; ?>)">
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
                                        <span class="detail-label">Motorista</span>
                                        <span class="detail-value"><?php echo htmlspecialchars($viatura['motorista_nome']); ?></span>
                                    </div>
                                    
                                    <div class="viatura-detail">
                                        <span class="detail-label">Avaliação</span>
                                        <span class="detail-value">
                                            <?php echo htmlspecialchars($viatura['avaliacao_media']); ?> ★
                                            (<?php echo htmlspecialchars($viatura['total_viagens']); ?> viagens)
                                        </span>
                                    </div>
                                    
                                    <div class="viatura-detail">
                                        <span class="detail-label">Preço Estimado</span>
                                        <span class="detail-value">MZN <?php echo number_format($preco_estimado, 2, ',', '.'); ?></span>
                                    </div>
                                </div>
                                
                                <div class="viatura-action">
                                    <button class="btn btn-sm" onclick="event.stopPropagation(); selecionarViatura(<?php echo $viatura['id']; ?>, <?php echo $preco_estimado; ?>, <?php echo $viatura['distancia_km']; ?>)">
                                        <i class="fas fa-check"></i> Selecionar
                                    </button>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-error">
                            <i class="fas fa-exclamation-triangle"></i>
                            Nenhuma viatura disponível próxima da sua localização.
                            Tente atualizar sua localização ou aumentar o raio de busca.
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Tab: Confirmação -->
            <div id="confirmacao" class="tab-content">
                <div class="form-container">
                    <h3><i class="fas fa-check-circle"></i> Confirmar Solicitação</h3>
                    
                    <div id="viatura-selecionada-info" style="display: none;">
                        <div class="preco-display">
                            <div class="preco-label">Preço Estimado</div>
                            <div class="preco-valor" id="preco-estimado">MZN 0,00</div>
                        </div>
                        
                        <form method="POST" action="">
                            <input type="hidden" id="viatura_id" name="viatura_id">
                            <input type="hidden" id="distancia_km" name="distancia_km">
                            
                            <div class="form-group">
                                <label for="origem_confirmacao">Local de Partida</label>
                                <input type="text" id="origem_confirmacao" name="origem" required 
                                       value="<?php echo $_POST['origem'] ?? ''; ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="destino_confirmacao">Destino</label>
                                <input type="text" id="destino_confirmacao" name="destino" required 
                                       value="<?php echo $_POST['destino'] ?? ''; ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="observacoes">Observações (opcional)</label>
                                <textarea id="observacoes" name="observacoes" rows="3" 
                                          placeholder="Ex: Preciso de espaço para bagagem, etc."></textarea>
                            </div>
                            
                            <button type="submit" name="solicitar_transporte" class="btn btn-success">
                                <i class="fas fa-taxi"></i> Confirmar Solicitação
                            </button>
                        </form>
                    </div>
                    
                    <div id="nenhuma-viatura-selecionada" style="text-align: center; padding: 40px;">
                        <i class="fas fa-car" style="font-size: 3rem; color: var(--dark-gray); margin-bottom: 20px;"></i>
                        <p>Nenhuma viatura selecionada.</p>
                        <p>Por favor, selecione uma viatura na aba anterior.</p>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>
    <script>
        // Variáveis globais
        let map = null;
        let userMarker = null;
        let viaturaMarkers = [];
        let viaturaSelecionada = null;

        // Inicializar mapa
        function initMap() {
            map = L.map('map').setView([<?php echo $userLocation['latitude']; ?>, <?php echo $userLocation['longitude']; ?>], 13);
            
            // Camada do OpenStreetMap
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
            }).addTo(map);
            
            // Marcador do usuário
            userMarker = L.marker([<?php echo $userLocation['latitude']; ?>, <?php echo $userLocation['longitude']; ?>])
                .addTo(map)
                .bindPopup('Sua localização atual')
                .openPopup();
            
            // Adicionar viaturas ao mapa
            <?php foreach ($viaturasProximas as $viatura): ?>
            var viaturaMarker = L.marker([<?php echo $viatura['latitude']; ?>, <?php echo $viatura['longitude']; ?>])
                .addTo(map)
                .bindPopup('<?php echo addslashes($viatura['modelo'] . ' - ' . $viatura['matricula']); ?>');
            viaturaMarkers.push(viaturaMarker);
            <?php endforeach; ?>
            
            // Tentar obter localização real do usuário
            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(
                    function(position) {
                        var lat = position.coords.latitude;
                        var lng = position.coords.longitude;
                        
                        // Atualizar mapa e campos
                        map.setView([lat, lng], 13);
                        userMarker.setLatLng([lat, lng]);
                        document.getElementById('latitude').value = lat;
                        document.getElementById('longitude').value = lng;
                    },
                    function(error) {
                        console.log('Erro ao obter localização:', error);
                    }
                );
            }
        }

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
            
            // Se for a aba de confirmação, verificar se há viatura selecionada
            if (tabName === 'confirmacao') {
                if (viaturaSelecionada) {
                    document.getElementById('viatura-selecionada-info').style.display = 'block';
                    document.getElementById('nenhuma-viatura-selecionada').style.display = 'none';
                } else {
                    document.getElementById('viatura-selecionada-info').style.display = 'none';
                    document.getElementById('nenhuma-viatura-selecionada').style.display = 'block';
                }
            }
        }

        // Selecionar viatura
        function selecionarViatura(viaturaId, preco, distancia) {
            viaturaSelecionada = viaturaId;
            
            // Atualizar formulário
            document.getElementById('viatura_id').value = viaturaId;
            document.getElementById('distancia_km').value = distancia;
            document.getElementById('preco-estimado').textContent = 'MZN ' + preco.toFixed(2).replace('.', ',');
            
            // Mostrar informações de confirmação
            document.getElementById('viatura-selecionada-info').style.display = 'block';
            document.getElementById('nenhuma-viatura-selecionada').style.display = 'none';
            
            // Ir para aba de confirmação
            openTab(event, 'confirmacao');
            
            // Destacar viatura selecionada no mapa
            viaturaMarkers.forEach(marker => {
                marker.setOpacity(0.5);
            });
            
            // Encontrar e destacar o marcador da viatura selecionada
            <?php foreach ($viaturasProximas as $index => $viatura): ?>
            if (viaturaId == <?php echo $viatura['id']; ?>) {
                viaturaMarkers[<?php echo $index; ?>].setOpacity(1);
                viaturaMarkers[<?php echo $index; ?>].openPopup();
                map.setView([<?php echo $viatura['latitude']; ?>, <?php echo $viatura['longitude']; ?>], 13);
            }
            <?php endforeach; ?>
        }

        // Inicializar quando a página carregar
        window.onload = function() {
            initMap();
            
            // Copiar valores entre formulários
            document.getElementById('origem').addEventListener('change', function() {
                document.getElementById('origem_confirmacao').value = this.value;
            });
            
            document.getElementById('destino').addEventListener('change', function() {
                document.getElementById('destino_confirmacao').value = this.value;
            });
        };
    </script>
</body>
</html>

<?php
mysqli_close($conn);
?>