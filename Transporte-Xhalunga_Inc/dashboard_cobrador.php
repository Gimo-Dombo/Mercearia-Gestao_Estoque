<?php
session_start();
require_once 'database.php';

// Verificar se o usuário está logado como cobrador
if (!isset($_SESSION['usuario_id']) || $_SESSION['tipo_usuario'] !== 'cobrador') {
    header('Location: login.php');
    exit();
}

$usuario_id = $_SESSION['usuario_id'];

// Buscar dados do cobrador
$sqlCobrador = "SELECT u.id, u.nome, u.nome_utilizador, u.data_nascimento, u.email, u.telefone,
                c.foto_perfil, c.bairro, c.terminal_trabalho, c.data_inicio_servico,
                v.modelo AS modelo_viatura, v.matricula AS matricula_viatura, v.tipo_veiculo, v.capacidade,
                COUNT(DISTINCT t.id) as total_viagens,
                COUNT(DISTINCT p.id) as total_pagamentos,
                SUM(p.valor) as total_arrecadado
                FROM usuarios u 
                LEFT JOIN cobradores c ON u.id = c.usuario_id
                LEFT JOIN viaturas v ON c.viatura_id = v.id
                LEFT JOIN tarefas t ON v.id = t.viatura_id AND t.usuario_id = u.id
                LEFT JOIN pagamentos p ON u.id = p.usuario_id AND p.status_pagamento = 'Concluído'
                WHERE u.id = $usuario_id
                GROUP BY u.id";
$resultCobrador = $conn->query($sqlCobrador);

if (!$resultCobrador || $resultCobrador->num_rows === 0) {
    die("Dados do cobrador não encontrados.");
}

$cobrador = $resultCobrador->fetch_assoc();

// Buscar pagamentos recentes
$sqlPagamentos = "SELECT p.*, u.nome as passageiro_nome 
                  FROM pagamentos p
                  JOIN usuarios u ON p.usuario_id = u.id
                  WHERE p.cobrador_id = $usuario_id
                  ORDER BY p.data_pagamento DESC
                  LIMIT 5";
$pagamentosResult = $conn->query($sqlPagamentos);

// Buscar próximas viagens
$sqlProximasViagens = "SELECT t.data_viagem, t.hora_inicio, t.hora_fim, 
                              r.nome_rota, r.ponto_partida, r.ponto_destino
                       FROM tarefas t
                       JOIN rota r ON t.rota_id = r.id
                       JOIN viaturas v ON t.viatura_id = v.id
                       JOIN cobradores c ON v.id = c.viatura_id
                       WHERE c.usuario_id = $usuario_id 
                       AND t.data_viagem >= CURDATE()
                       ORDER BY t.data_inicio ASC
                       LIMIT 3";
$proximasViagens = $conn->query($sqlProximasViagens);

// Processar atualização de dados
$mensagem = '';
$erro = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $bairro = mysqli_real_escape_string($conn, $_POST['bairro']);
    $terminal_trabalho = mysqli_real_escape_string($conn, $_POST['terminal_trabalho']);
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
                $cobrador['telefone'] = $telefone;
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
                            $cobrador['foto_perfil'] = $caminho_foto;
                            $updateFoto = "UPDATE cobradores SET foto_perfil = '$caminho_foto' WHERE usuario_id = $usuario_id";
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
                // Atualizar outros dados do cobrador
                $updateCobrador = "UPDATE cobradores 
                                  SET bairro = '$bairro', 
                                      terminal_trabalho = '$terminal_trabalho'
                                  WHERE usuario_id = $usuario_id";
                if ($conn->query($updateCobrador)) {
                    $cobrador['bairro'] = $bairro;
                    $cobrador['terminal_trabalho'] = $terminal_trabalho;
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

// Função para obter notícias via API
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

// Função para obter informações do clima via API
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

$noticias = getNoticias();
$clima_info = getClima();
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard do Cobrador - Xhalunga Transportes</title>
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

        /* Stats */
        .stats-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 25px;
        }

        .stat-item {
            background-color: var(--white);
            border-radius: var(--radius);
            padding: 20px;
            text-align: center;
            box-shadow: var(--shadow);
        }

        .stat-number {
            font-size: 2rem;
            font-weight: bold;
            color: var(--primary-blue);
            display: block;
        }

        .stat-label {
            font-size: 0.9rem;
            color: var(--dark-gray);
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

        /* Lists */
        .news-list, .pagamentos-list {
            list-style: none;
        }

        .news-item, .pagamento-item {
            padding: 10px 0;
            border-bottom: 1px solid var(--light-gray);
        }

        .news-item:last-child, .pagamento-item:last-child {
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

        .pagamento-valor {
            font-weight: bold;
            color: var(--success);
        }

        .pagamento-data {
            font-size: 0.8rem;
            color: var(--dark-gray);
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

        /* Map */
        #map {
            height: 300px;
            border-radius: var(--radius);
            overflow: hidden;
            margin-top: 15px;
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
            
            .dashboard-info {
                grid-template-columns: 1fr;
            }
            
            .stats-container {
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
        <h1><i class="fas fa-money-bill-wave"></i> Xhalunga Transportes</h1>
        <div class="user-info">
            <img src="<?php echo htmlspecialchars($cobrador['foto_perfil'] ?? 'imagens/al-elmes-Ri7fRm0PRCc-unsplash.jpg'); ?>" alt="Foto do Usuário" class="profile-img-small">
            <span>Bem-vindo, <?php echo htmlspecialchars($cobrador['nome']); ?></span>
            <a href="?logout=true"><i class="fas fa-sign-out-alt"></i> Sair</a>
        </div>
    </header>
    <div class="main-container">
        <aside class="sidebar">
            <ul>
                <li><a href="confirmar_reservas2.php"><i class="fas fa-check-circle"></i> Confirmar Reservas</a></li>
                <li><a href="view_schedule.php"><i class="fas fa-calendar-alt"></i> Minha Agenda</a></li>
                <li><a href="cadastro_associar_cobrador.php"><i class="fas fa-link"></i> Associar Viatura</a></li>
                <li><a href="registo_pagamento.php"><i class="fas fa-money-bill-wave"></i> Registar Pagamentos</a></li>
                <li><a href="api_rota2.php"><i class="fas fa-route"></i> Rotas Disponíveis</a></li>
                <li><a href="compra_bilhete.php"><i class="fas fa-ticket-alt"></i> Compra de Bilhetes</a></li>
                <li><a href="listar_notificacoes.php"><i class="fas fa-bell"></i> Notificações</a></li>
                <li><a href="finalizar_cadastro_cobrador.php"><i class="fas fa-user-cog"></i> Finalizar Cadastro</a></li>
                <li><a href="perfil_cobrador.php" class="active"><i class="fas fa-user"></i> Meu Perfil</a></li>
            </ul>
        </aside>
        <main class="content">
            <section class="welcome-section">
                <h2>Dashboard do Cobrador</h2>
                <h6><?php echo htmlspecialchars($cobrador['nome']); ?></h6>
                <quote>O sucesso é a soma de pequenos esforços repetidos dia após dia</quote>
            </section>

            <!-- Alertas -->
            <?php if (!empty($mensagem)): ?>
                <div class="alert <?php echo $erro ? 'alert-error' : 'alert-success'; ?>">
                    <i class="fas <?php echo $erro ? 'fa-exclamation-circle' : 'fa-check-circle'; ?>"></i> 
                    <?php echo htmlspecialchars($mensagem); ?>
                </div>
            <?php endif; ?>

            <!-- Perfil -->
            <div class="profile-container">
                <img src="<?php echo htmlspecialchars($cobrador['foto_perfil'] ?? 'imagens/al-elmes-Ri7fRm0PRCc-unsplash.jpg'); ?>" alt="Foto de Perfil" class="profile-img-large">
                <div class="profile-info">
                    <h3><?php echo htmlspecialchars($cobrador['nome']); ?></h3>
                    <p><i class="fas fa-envelope"></i> <?php echo htmlspecialchars($cobrador['email'] ?? 'Não informado'); ?></p>
                    <p><i class="fas fa-phone"></i> <?php echo htmlspecialchars($cobrador['telefone'] ?? 'Não informado'); ?></p>
                    <p><i class="fas fa-car"></i> 
                        <?php 
                        if (!empty($cobrador['modelo_viatura'])) {
                            echo htmlspecialchars($cobrador['modelo_viatura'] . ' (' . $cobrador['matricula_viatura'] . ')');
                        } else {
                            echo 'Nenhuma viatura associada';
                        }
                        ?>
                    </p>
                </div>
            </div>

            <!-- Estatísticas -->
            <div class="stats-container">
                <div class="stat-item">
                    <span class="stat-number"><?php echo $cobrador['total_viagens'] ?? 0; ?></span>
                    <span class="stat-label">Viagens Realizadas</span>
                </div>
                <div class="stat-item">
                    <span class="stat-number"><?php echo $cobrador['total_pagamentos'] ?? 0; ?></span>
                    <span class="stat-label">Pagamentos Processados</span>
                </div>
                <div class="stat-item">
                    <span class="stat-number">MZN <?php echo number_format($cobrador['total_arrecadado'] ?? 0, 2, ',', '.'); ?></span>
                    <span class="stat-label">Total Arrecadado</span>
                </div>
            </div>

            <!-- Informações em Grid -->
            <div class="dashboard-info">
                <!-- Notícias -->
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

                <!-- Clima -->
                <div class="info-box">
                    <h3><i class="fas fa-cloud-sun"></i> Clima</h3>
                    <p>Temperatura: <?php echo htmlspecialchars($clima_info['temperatura']); ?>°C</p>
                    <div class="weather-icon" style="font-size: 3rem; text-align: center; margin: 15px 0;">
                        <i class="fas fa-sun" style="color: #ffc107;"></i>
                    </div>
                    <p style="text-align: center;">Previsão: Ensolarado<br>Úmidade: 45%<br>Vento: 15 km/h</p>
                </div>

                <!-- Próximas Viagens -->
                <?php if ($proximasViagens && $proximasViagens->num_rows > 0): ?>
                <div class="info-box">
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

                <!-- Pagamentos Recentes -->
                <?php if ($pagamentosResult && $pagamentosResult->num_rows > 0): ?>
                <div class="info-box">
                    <h3><i class="fas fa-history"></i> Pagamentos Recentes</h3>
                    <ul class="pagamentos-list">
                        <?php while ($pagamento = $pagamentosResult->fetch_assoc()): ?>
                        <li class="pagamento-item">
                            <div><strong><?php echo htmlspecialchars($pagamento['passageiro_nome']); ?></strong></div>
                            <div class="pagamento-valor">MZN <?php echo number_format($pagamento['valor'], 2, ',', '.'); ?></div>
                            <div class="pagamento-data">
                                <?php echo date('d/m/Y H:i', strtotime($pagamento['data_pagamento'])); ?>
                            </div>
                        </li>
                        <?php endwhile; ?>
                    </ul>
                </div>
                <?php endif; ?>
            </div>

            <!-- Formulário de Atualização -->
            <div class="form-container">
                <h3><i class="fas fa-edit"></i> Atualizar Informações</h3>
                <form method="POST" enctype="multipart/form-data">
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="bairro">Bairro</label>
                            <input type="text" id="bairro" name="bairro" value="<?php echo htmlspecialchars($cobrador['bairro'] ?? ''); ?>">
                        </div>

                        <div class="form-group">
                            <label for="terminal_trabalho">Terminal de Trabalho</label>
                            <input type="text" id="terminal_trabalho" name="terminal_trabalho" value="<?php echo htmlspecialchars($cobrador['terminal_trabalho'] ?? ''); ?>">
                        </div>

                        <div class="form-group">
                            <label for="telefone">Telefone</label>
                            <input type="tel" id="telefone" name="telefone" value="<?php echo htmlspecialchars($cobrador['telefone'] ?? ''); ?>" placeholder="+258 8X XXX XXXX">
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
$conn->close();
?>