<?php
require 'database.php';
session_start();

// Verificar se o usuário é administrador
if (!isset($_SESSION['tipo_usuario']) || $_SESSION['tipo_usuario'] !== 'admin') {
    header('Location: login.php');
    exit();
}

$usuario_id = $_SESSION['usuario_id'];
$nome_usuario = $_SESSION['nome'];
$foto_perfil = $_SESSION['foto_perfil'] ?? 'imagens/al-elmes-Ri7fRm0PRCc-unsplash.jpg';

// Registrar nova rota
$mensagem = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['registrar_rota'])) {
    $nome_rota = $conn->real_escape_string($_POST['nome_rota']);
    $ponto_partida = $conn->real_escape_string($_POST['ponto_partida']);
    $ponto_destino = $conn->real_escape_string($_POST['ponto_destino']);
    $descricao = $conn->real_escape_string($_POST['descricao']);
    $distancia = floatval($_POST['distancia']);
    $tempo_estimado = $conn->real_escape_string($_POST['tempo_estimado']);
    $custo_passagem = floatval($_POST['custo_passagem']);

    // Verificar se a rota já existe
    $sql_check = "SELECT id FROM rota WHERE nome_rota = '$nome_rota'";
    $result_check = $conn->query($sql_check);
    
    if ($result_check->num_rows > 0) {
        $mensagem = "Erro: Já existe uma rota com este nome.";
    } else {
        $sql = "INSERT INTO rota (nome_rota, ponto_partida, ponto_destino, descricao, distancia, tempo_estimado, custo_passagem) 
                VALUES ('$nome_rota', '$ponto_partida', '$ponto_destino', '$descricao', '$distancia', '$tempo_estimado', '$custo_passagem')";
        
        if ($conn->query($sql)) {
            $mensagem = "Rota registrada com sucesso!";
        } else {
            $mensagem = "Erro ao registrar rota: " . $conn->error;
        }
    }
}

// Registrar nova paragem
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['registrar_paragem'])) {
    $rota_id = $conn->real_escape_string($_POST['rota_id']);
    $nome_paragem = $conn->real_escape_string($_POST['nome_paragem']);
    $horario = $conn->real_escape_string($_POST['horario']);
    $ordem = intval($_POST['ordem']);
    $tempo_ate_proxima = $conn->real_escape_string($_POST['tempo_ate_proxima']);

    // Verificar se o rota_id existe na tabela rotas
    $sql_check_rota = "SELECT id FROM rota WHERE id = '$rota_id'";
    $result_check_rota = $conn->query($sql_check_rota);

    if ($result_check_rota->num_rows > 0) {
        // Verificar se já existe uma paragem com esta ordem nesta rota
        $sql_check_paragem = "SELECT id FROM paragem WHERE rota_id = '$rota_id' AND ordem = '$ordem'";
        $result_check_paragem = $conn->query($sql_check_paragem);
        
        if ($result_check_paragem->num_rows > 0) {
            $mensagem = "Erro: Já existe uma paragem com esta ordem nesta rota.";
        } else {
            $sql = "INSERT INTO paragem (rota_id, nome_paragem, horario, ordem, tempo_ate_proxima) 
                    VALUES ('$rota_id', '$nome_paragem', '$horario', '$ordem', '$tempo_ate_proxima')";
            
            if ($conn->query($sql)) {
                $mensagem = "Paragem registrada com sucesso!";
            } else {
                $mensagem = "Erro ao registrar paragem: " . $conn->error;
            }
        }
    } else {
        $mensagem = "Erro: Rota não encontrada. Verifique o ID da rota.";
    }
}

// Excluir rota
if (isset($_GET['excluir_rota'])) {
    $rota_id = intval($_GET['excluir_rota']);
    
    // Verificar se existem paragens associadas a esta rota
    $sql_check_paragens = "SELECT id FROM paragem WHERE rota_id = '$rota_id'";
    $result_check_paragens = $conn->query($sql_check_paragens);
    
    if ($result_check_paragens->num_rows > 0) {
        $mensagem = "Não é possível excluir esta rota pois existem paragens associadas a ela.";
    } else {
        $sql = "DELETE FROM rota WHERE id = '$rota_id'";
        
        if ($conn->query($sql)) {
            $mensagem = "Rota excluída com sucesso!";
        } else {
            $mensagem = "Erro ao excluir rota: " . $conn->error;
        }
    }
}

// Excluir paragem
if (isset($_GET['excluir_paragem'])) {
    $paragem_id = intval($_GET['excluir_paragem']);
    
    $sql = "DELETE FROM paragem WHERE id = '$paragem_id'";
    
    if ($conn->query($sql)) {
        $mensagem = "Paragem excluída com sucesso!";
    } else {
        $mensagem = "Erro ao excluir paragem: " . $conn->error;
    }
}

// Buscar todas as rotas
$sql = "SELECT * FROM rota ORDER BY nome_rota";
$result_rotas = $conn->query($sql);
if (!$result_rotas) {
    die("Erro ao buscar rotas: " . $conn->error);
}
$rotas = $result_rotas->fetch_all(MYSQLI_ASSOC);

// Buscar todas as paragens com informações da rota
$sql = "SELECT p.*, r.nome_rota, r.ponto_partida, r.ponto_destino 
        FROM paragem p 
        LEFT JOIN rota r ON p.rota_id = r.id 
        ORDER BY r.nome_rota, p.ordem";
$result_paragens = $conn->query($sql);
if (!$result_paragens) {
    die("Erro ao buscar paragens: " . $conn->error);
}
$paragens = $result_paragens->fetch_all(MYSQLI_ASSOC);

// Buscar estatísticas
$total_rotas = $conn->query("SELECT COUNT(*) as total FROM rota")->fetch_assoc()['total'];
$total_paragens = $conn->query("SELECT COUNT(*) as total FROM paragem")->fetch_assoc()['total'];
$rota_mais_paragens = $conn->query("SELECT r.nome_rota, COUNT(p.id) as total_paragens 
                                   FROM rota r 
                                   LEFT JOIN paragem p ON r.id = p.rota_id 
                                   GROUP BY r.id 
                                   ORDER BY total_paragens DESC 
                                   LIMIT 1")->fetch_assoc();

// Código de logout
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: index.php');
    exit();
}
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administração de Rotas - Xhalunga Transportes</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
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

        /* Cards de Estatísticas */
        .cards-container {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 25px;
        }

        .card {
            background-color: var(--white);
            border-radius: var(--radius);
            padding: 20px;
            box-shadow: var(--shadow);
            transition: var(--transition);
            text-align: center;
        }

        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 6px 12px rgba(0, 0, 0, 0.15);
        }

        .card h3 {
            color: var(--primary-blue);
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--light-blue);
            font-size: 1rem;
        }

        .stats-number {
            font-size: 2.5rem;
            font-weight: bold;
            color: var(--primary-blue);
            margin-bottom: 5px;
        }

        .stats-label {
            color: var(--dark-gray);
            font-size: 0.9rem;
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

        /* Formulários */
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

        /* Lista de Rotas */
        .rotas-container {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 20px;
            margin-bottom: 25px;
        }

        .rota-card {
            background-color: var(--white);
            border-radius: var(--radius);
            padding: 20px;
            box-shadow: var(--shadow);
            transition: var(--transition);
            border-left: 4px solid var(--primary-blue);
        }

        .rota-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 6px 12px rgba(0, 0, 0, 0.15);
        }

        .rota-card h3 {
            color: var(--primary-blue);
            margin-bottom: 10px;
            font-size: 1.2rem;
        }

        .rota-card h5 {
            color: var(--secondary-blue);
            margin-bottom: 10px;
            font-size: 1rem;
        }

        .rota-card p {
            color: var(--dark-gray);
            margin-bottom: 15px;
        }

        .rota-info {
            display: flex;
            justify-content: space-between;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 1px solid var(--light-gray);
        }

        .info-item {
            text-align: center;
        }

        .info-label {
            font-size: 0.8rem;
            color: var(--dark-gray);
        }

        .info-value {
            font-weight: bold;
            color: var(--primary-blue);
        }

        .paragem-list {
            margin-top: 15px;
        }

        .paragem-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px;
            background-color: var(--light-gray);
            border-radius: var(--radius);
            margin-bottom: 8px;
        }

        .paragem-nome {
            font-weight: 500;
        }

        .paragem-horario {
            color: var(--dark-gray);
            font-size: 0.9rem;
        }

        /* Botões */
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

        .btn-warning {
            background-color: var(--warning);
            color: #212529;
        }

        .btn-warning:hover {
            background-color: #e0a800;
        }

        .btn-danger {
            background-color: var(--danger);
        }

        .btn-danger:hover {
            background-color: #c82333;
        }

        .btn-sm {
            padding: 8px 15px;
            font-size: 0.9rem;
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
            
            .rotas-container {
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
            
            table {
                font-size: 0.85rem;
            }
            
            th, td {
                padding: 10px;
            }
            
            .cards-container {
                grid-template-columns: 1fr;
            }
            
            .rota-info {
                flex-direction: column;
                gap: 10px;
            }
        }
    </style>
</head>
<body>
    <header class="top-bar">
        <h1><i class="fas fa-route"></i> Xhalunga Transportes</h1>
        <div class="user-info">
            <img src="<?php echo htmlspecialchars($foto_perfil); ?>" alt="Foto do Usuário" class="profile-img-small">
            <span>Bem-vindo, <?php echo htmlspecialchars($nome_usuario); ?></span>
            <a href="?logout=true"><i class="fas fa-sign-out-alt"></i> Sair</a>
        </div>
    </header>
    
    <div class="main-container">
        <aside class="sidebar">
            <ul>
                <li><a href="proprietario_dashboardExp.php"><i class="fas fa-tachometer-alt"></i> Visão Geral</a></li>
                <li><a href="painel_administrativo.php"><i class="fas fa-cogs"></i> Painel Administrativo</a></li>
                <li><a href="admin_usuarios.php"><i class="fas fa-users"></i> Administrar Utilizadores</a></li>
                <li><a href="manage_vehicles.php"><i class="fas fa-bus"></i> Gerir Viaturas</a></li>
                <li><a href="api_rota2.php" class="active"><i class="fas fa-route"></i> Administrar Rotas</a></li>
                <li><a href="relatorio_fatura4.php"><i class="fas fa-file-invoice-dollar"></i> Relatório de Faturamento</a></li>
                <li><a href="admin_visualizar.php"><i class="fas fa-eye"></i> Visualizar</a></li>
                <li><a href="listar_notificacoes.php"><i class="fas fa-bell"></i> Notificações</a></li>
                <li><a href="admin_perfil.php"><i class="fas fa-user"></i> Meu Perfil</a></li>
            </ul>
        </aside>
        
        <main class="content">
            <section class="welcome-section">
                <h2>Administração de Rotas</h2>
                <h6>Gerencie as rotas e paragens do sistema de transporte</h6>
            </section>
            
            <!-- Alertas -->
            <?php if (!empty($mensagem)): ?>
                <div class="alert <?php echo strpos($mensagem, 'sucesso') !== false ? 'alert-success' : 'alert-error'; ?>">
                    <i class="fas <?php echo strpos($mensagem, 'sucesso') !== false ? 'fa-check-circle' : 'fa-exclamation-circle'; ?>"></i> 
                    <?php echo $mensagem; ?>
                </div>
            <?php endif; ?>
            
            <!-- Cards de Estatísticas -->
            <div class="cards-container">
                <div class="card">
                    <h3><i class="fas fa-route"></i> Total de Rotas</h3>
                    <div class="stats-number"><?php echo $total_rotas; ?></div>
                    <div class="stats-label">Rotas cadastradas</div>
                </div>
                
                <div class="card">
                    <h3><i class="fas fa-map-marker-alt"></i> Total de Paragens</h3>
                    <div class="stats-number"><?php echo $total_paragens; ?></div>
                    <div class="stats-label">Paragens cadastradas</div>
                </div>
                
                <div class="card">
                    <h3><i class="fas fa-star"></i> Rota com Mais Paragens</h3>
                    <div class="stats-number"><?php echo $rota_mais_paragens['total_paragens'] ?? 0; ?></div>
                    <div class="stats-label"><?php echo $rota_mais_paragens['nome_rota'] ?? 'N/A'; ?></div>
                </div>
            </div>
            
            <!-- Tabs -->
            <div class="tabs">
                <button class="tab active" onclick="openTab(event, 'rotas')">Rotas</button>
                <button class="tab" onclick="openTab(event, 'paragens')">Paragens</button>
                <button class="tab" onclick="openTab(event, 'cadastro-rota')">Cadastrar Rota</button>
                <button class="tab" onclick="openTab(event, 'cadastro-paragem')">Cadastrar Paragem</button>
            </div>
            
            <!-- Tab: Rotas -->
            <div id="rotas" class="tab-content active">
                <div class="rotas-container">
                    <?php if (!empty($rotas)): ?>
                        <?php foreach ($rotas as $rota): ?>
                            <div class="rota-card">
                                <h3><?php echo htmlspecialchars($rota['nome_rota'] ?? ''); ?></h3>
                                <h5><?php echo htmlspecialchars($rota['ponto_partida']); ?> → <?php echo htmlspecialchars($rota['ponto_destino']); ?></h5>
                                
                                <?php if (!empty($rota['descricao'])): ?>
                                    <p><?php echo htmlspecialchars($rota['descricao']); ?></p>
                                <?php endif; ?>
                                
                                <div class="rota-info">
                                    <div class="info-item">
                                        <div class="info-label">Distância</div>
                                        <div class="info-value"><?php echo htmlspecialchars($rota['distancia'] ?? ''); ?> km</div>
                                    </div>
                                    <div class="info-item">
                                        <div class="info-label">Tempo</div>
                                        <div class="info-value"><?php echo htmlspecialchars($rota['tempo_estimado']); ?></div>
                                    </div>
                                    <div class="info-item">
                                        <div class="info-label">Passagem</div>
                                        <div class="info-value"><?php echo number_format($rota['custo_passagem'] ?? 0, 2, ',', '.'); ?> MZN</div>
                                    </div>
                                </div>
                                
                                <div class="paragem-list">
                                    <h4>Paragens:</h4>
                                    <?php 
                                    $paragens_rota = array_filter($paragens, function($paragem) use ($rota) {
                                        return $paragem['rota_id'] == $rota['id'];
                                    });
                                    
                                    if (!empty($paragens_rota)): 
                                        usort($paragens_rota, function($a, $b) {
                                            return $a['ordem'] <=> $b['ordem'];
                                        });
                                    ?>
                                        <?php foreach ($paragens_rota as $paragem): ?>
                                            <div class="paragem-item">
                                                <div class="paragem-nome"><?php echo htmlspecialchars($paragem['nome_paragem']); ?></div>
                                                <div class="paragem-horario"><?php echo htmlspecialchars($paragem['horario']); ?></div>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <p>Nenhuma paragem cadastrada para esta rota.</p>
                                    <?php endif; ?>
                                </div>
                                
                                <div style="margin-top: 15px; display: flex; gap: 10px;">
                                    <a href="?excluir_rota=<?php echo $rota['id']; ?>" class="btn btn-danger btn-sm" 
                                       onclick="return confirm('Tem certeza que deseja excluir esta rota?')">
                                        <i class="fas fa-trash"></i> Excluir Rota
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p>Nenhuma rota cadastrada.</p>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Tab: Paragens -->
            <div id="paragens" class="tab-content">
                <div class="tabela-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Rota</th>
                                <th>Paragem</th>
                                <th>Ordem</th>
                                <th>Horário</th>
                                <th>Tempo até Próxima</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($paragens)): ?>
                                <?php foreach ($paragens as $paragem): ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo htmlspecialchars($paragem['nome_rota']); ?></strong>
                                            <div><?php echo htmlspecialchars($paragem['ponto_partida']); ?> → <?php echo htmlspecialchars($paragem['ponto_destino']); ?></div>
                                        </td>
                                        <td><?php echo htmlspecialchars($paragem['nome_paragem']); ?></td>
                                        <td><?php echo htmlspecialchars($paragem['ordem']); ?></td>
                                        <td><?php echo htmlspecialchars($paragem['horario']); ?></td>
                                        <td><?php echo htmlspecialchars($paragem['tempo_ate_proxima']); ?></td>
                                        <td>
                                            <a href="?excluir_paragem=<?php echo $paragem['id']; ?>" class="btn btn-danger btn-sm" 
                                               onclick="return confirm('Tem certeza que deseja excluir esta paragem?')">
                                                <i class="fas fa-trash"></i> Excluir
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" style="text-align: center;">Nenhuma paragem cadastrada.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
            <!-- Tab: Cadastrar Rota -->
            <div id="cadastro-rota" class="tab-content">
                <div class="form-container">
                    <h3><i class="fas fa-plus-circle"></i> Cadastrar Nova Rota</h3>
                    <form method="POST">
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="nome_rota">Nome da Rota *</label>
                                <input type="text" id="nome_rota" name="nome_rota" required placeholder="Ex: Zimpeto - Albasine">
                            </div>
                            
                            <div class="form-group">
                                <label for="ponto_partida">Ponto de Partida *</label>
                                <input type="text" id="ponto_partida" name="ponto_partida" required placeholder="Ex: Zimpeto">
                            </div>
                            
                            <div class="form-group">
                                <label for="ponto_destino">Ponto de Destino *</label>
                                <input type="text" id="ponto_destino" name="ponto_destino" required placeholder="Ex: Albasine">
                            </div>
                            
                            <div class="form-group">
                                <label for="distancia">Distância (km) *</label>
                                <input type="number" id="distancia" name="distancia" step="0.1" min="0" required placeholder="Ex: 12.5">
                            </div>
                            
                            <div class="form-group">
                                <label for="tempo_estimado">Tempo Estimado *</label>
                                <input type="text" id="tempo_estimado" name="tempo_estimado" required placeholder="Ex: 45 min">
                            </div>
                            
                            <div class="form-group">
                                <label for="custo_passagem">Custo da Passagem (MZN) *</label>
                                <input type="number" id="custo_passagem" name="custo_passagem" step="0.01" min="0" required placeholder="Ex: 15.00">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="descricao">Descrição</label>
                            <textarea id="descricao" name="descricao" rows="3" placeholder="Descrição detalhada da rota..."></textarea>
                        </div>
                        
                        <button type="submit" name="registrar_rota" class="btn btn-success">
                            <i class="fas fa-check"></i> Cadastrar Rota
                        </button>
                    </form>
                </div>
            </div>
            
            <!-- Tab: Cadastrar Paragem -->
            <div id="cadastro-paragem" class="tab-content">
                <div class="form-container">
                    <h3><i class="fas fa-map-marker-alt"></i> Cadastrar Nova Paragem</h3>
                    <form method="POST">
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="rota_id">Rota *</label>
                                <select id="rota_id" name="rota_id" required>
                                    <option value="">Selecione uma rota</option>
                                    <?php foreach ($rotas as $rota): ?>
                                        <option value="<?php echo $rota['id']; ?>">
                                            <?php echo htmlspecialchars($rota['nome_rota']); ?> 
                                            (<?php echo htmlspecialchars($rota['ponto_partida']); ?> → <?php echo htmlspecialchars($rota['ponto_destino']); ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="nome_paragem">Nome da Paragem *</label>
                                <input type="text" id="nome_paragem" name="nome_paragem" required placeholder="Ex: Mercado do Zimpeto">
                            </div>
                            
                            <div class="form-group">
                                <label for="ordem">Ordem na Rota *</label>
                                <input type="number" id="ordem" name="ordem" min="1" required placeholder="Ex: 1">
                            </div>
                                                        <div class="form-group">
                                <label for="horario">Horário *</label>
                                <input type="time" id="horario" name="horario" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="tempo_ate_proxima">Tempo até Próxima Paragem *</label>
                                <input type="text" id="tempo_ate_proxima" name="tempo_ate_proxima" required placeholder="Ex: 10 min">
                            </div>
                        </div>
                        
                        <button type="submit" name="registrar_paragem" class="btn btn-success">
                            <i class="fas fa-check"></i> Cadastrar Paragem
                        </button>
                    </form>
                </div>
            </div>
        </main>
    </div>

    <script>
        function openTab(evt, tabName) {
            // Esconde todos os conteúdos das tabs
            var tabcontent = document.getElementsByClassName("tab-content");
            for (var i = 0; i < tabcontent.length; i++) {
                tabcontent[i].classList.remove("active");
            }
            
            // Remove a classe active de todas as tabs
            var tablinks = document.getElementsByClassName("tab");
            for (var i = 0; i < tablinks.length; i++) {
                tablinks[i].classList.remove("active");
            }
            
            // Mostra a tab atual e adiciona a classe active ao botão
            document.getElementById(tabName).classList.add("active");
            evt.currentTarget.classList.add("active");
        }

        // Validação básica dos formulários
        document.addEventListener('DOMContentLoaded', function() {
            const forms = document.querySelectorAll('form');
            forms.forEach(form => {
                form.addEventListener('submit', function(e) {
                    let valid = true;
                    const requiredFields = form.querySelectorAll('[required]');
                    
                    requiredFields.forEach(field => {
                        if (!field.value.trim()) {
                            valid = false;
                            field.style.borderColor = 'var(--danger)';
                        } else {
                            field.style.borderColor = '';
                        }
                    });
                    
                    if (!valid) {
                        e.preventDefault();
                        alert('Por favor, preencha todos os campos obrigatórios.');
                    }
                });
            });
        });
    </script>
</body>
</html>