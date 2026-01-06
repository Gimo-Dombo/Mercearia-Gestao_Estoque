<?php
include 'database.php';
session_start();

// Verificar se o usuário está logado
if (!isset($_SESSION['usuario_id'])) {
    header('Location: login.php');
    exit();
}

// Verificar permissões (apenas motoristas, cobradores e proprietários podem acessar)
if (!in_array($_SESSION['tipo_usuario'], ['motorista', 'cobrador', 'proprietario'])) {
    header('Location: login.php');
    exit();
}

// Obter informações do usuário
$userId = $_SESSION['usuario_id'];
$userType = $_SESSION['tipo_usuario'];

$userSql = "SELECT nome, foto_perfil FROM usuarios WHERE id = $userId";
$userResult = mysqli_query($conn, $userSql);
$userData = mysqli_fetch_assoc($userResult);
$_SESSION['nome'] = $userData['nome'];
$_SESSION['foto_perfil'] = $userData['foto_perfil'] ?? 'imagens/al-elmes-Ri7fRm0PRCc-unsplash.jpg';

// Processar operações CRUD
$success_msg = '';
$error_msg = '';

// Adicionar nova rota
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['adicionar_rota'])) {
    if ($userType !== 'proprietario') {
        $error_msg = "Apenas proprietários podem adicionar rotas.";
    } else {
        $nome_rota = mysqli_real_escape_string($conn, $_POST['nome_rota']);
        $ponto_partida = mysqli_real_escape_string($conn, $_POST['ponto_partida']);
        $ponto_destino = mysqli_real_escape_string($conn, $_POST['ponto_destino']);
        $distancia = floatval($_POST['distancia']);
        $tempo_estimado = mysqli_real_escape_string($conn, $_POST['tempo_estimado']);
        $descricao = mysqli_real_escape_string($conn, $_POST['descricao']);

        $sqlInsert = "INSERT INTO rota (nome_rota, ponto_partida, ponto_destino, distancia, tempo_estimado, descricao) 
                      VALUES ('$nome_rota', '$ponto_partida', '$ponto_destino', '$distancia', '$tempo_estimado', '$descricao')";

        if (mysqli_query($conn, $sqlInsert)) {
            $success_msg = "Rota adicionada com sucesso!";
        } else {
            $error_msg = "Erro ao adicionar rota: " . mysqli_error($conn);
        }
    }
}

// Editar rota
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['editar_rota'])) {
    if ($userType !== 'proprietario') {
        $error_msg = "Apenas proprietários podem editar rotas.";
    } else {
        $rota_id = intval($_POST['rota_id']);
        $nome_rota = mysqli_real_escape_string($conn, $_POST['nome_rota']);
        $ponto_partida = mysqli_real_escape_string($conn, $_POST['ponto_partida']);
        $ponto_destino = mysqli_real_escape_string($conn, $_POST['ponto_destino']);
        $distancia = floatval($_POST['distancia']);
        $tempo_estimado = mysqli_real_escape_string($conn, $_POST['tempo_estimado']);
        $descricao = mysqli_real_escape_string($conn, $_POST['descricao']);

        $sqlUpdate = "UPDATE rota SET 
                      nome_rota = '$nome_rota', 
                      ponto_partida = '$ponto_partida', 
                      ponto_destino = '$ponto_destino', 
                      distancia = '$distancia', 
                      tempo_estimado = '$tempo_estimado', 
                      descricao = '$descricao'
                      WHERE id = $rota_id";

        if (mysqli_query($conn, $sqlUpdate)) {
            $success_msg = "Rota atualizada com sucesso!";
        } else {
            $error_msg = "Erro ao atualizar rota: " . mysqli_error($conn);
        }
    }
}

// Excluir rota
if (isset($_GET['excluir_rota'])) {
    if ($userType !== 'proprietario') {
        $error_msg = "Apenas proprietários podem excluir rotas.";
    } else {
        $rota_id = intval($_GET['excluir_rota']);
        
        // Verificar se a rota está sendo usada em alguma tarefa
        $checkSql = "SELECT COUNT(*) as count FROM tarefas WHERE rota_id = $rota_id";
        $checkResult = mysqli_query($conn, $checkSql);
        $checkData = mysqli_fetch_assoc($checkResult);
        
        if ($checkData['count'] > 0) {
            $error_msg = "Não é possível excluir esta rota pois está associada a tarefas existentes.";
        } else {
            $sqlDelete = "DELETE FROM rota WHERE id = $rota_id";
            
            if (mysqli_query($conn, $sqlDelete)) {
                $success_msg = "Rota excluída com sucesso!";
            } else {
                $error_msg = "Erro ao excluir rota: " . mysqli_error($conn);
            }
        }
    }
}

// Consultar as rotas com informações adicionais
$query = "SELECT id, nome_rota, ponto_partida, ponto_destino, distancia, tempo_estimado, descricao FROM rota ORDER BY nome_rota";
$result = mysqli_query($conn, $query);

// Consultar estatísticas de uso das rotas
$statsQuery = "SELECT r.id, r.nome_rota, COUNT(t.id) as total_viagens 
               FROM rota r 
               LEFT JOIN tarefas t ON r.id = t.rota_id 
               GROUP BY r.id 
               ORDER BY total_viagens DESC";
$statsResult = mysqli_query($conn, $statsQuery);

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
    <title>Gestão de Rotas - Xhalunga Transportes</title>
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

        /* Cards */
        .cards-container {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 25px;
        }

        .card {
            background-color: var(--white);
            border-radius: var(--radius);
            padding: 20px;
            box-shadow: var(--shadow);
            transition: var(--transition);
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
        }

        .rota-card {
            border-left: 4px solid var(--primary-blue);
        }

        .stats-card {
            text-align: center;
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

        /* Mapa */
        #map {
            height: 400px;
            border-radius: var(--radius);
            overflow: hidden;
            margin-top: 15px;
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
            z-index: 1000;
            justify-content: center;
            align-items: center;
        }

        .modal-content {
            background-color: var(--white);
            border-radius: var(--radius);
            padding: 25px;
            width: 90%;
            max-width: 600px;
            max-height: 80vh;
            overflow-y: auto;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid var(--light-blue);
        }

        .modal-close {
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: var(--dark-gray);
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
        <h1><i class="fas fa-route"></i> Xhalunga Transportes</h1>
        <div class="user-info">
            <img src="<?php echo htmlspecialchars($_SESSION['foto_perfil']); ?>" alt="Foto do Usuário" class="profile-img-small">
            <span>Bem-vindo, <?php echo htmlspecialchars($_SESSION['nome']); ?></span>
            <a href="?logout=true"><i class="fas fa-sign-out-alt"></i> Sair</a>
        </div>
    </header>
    <div class="main-container">
        <aside class="sidebar">
            <ul>
                <li><a href="confirmar_reservas2.php"><i class="fas fa-check-circle"></i> Confirmar Reservas</a></li>
                <li><a href="view_schedule.php"><i class="fas fa-calendar-alt"></i> Minha Agenda</a></li>
                <li><a href="registo_pagamento.php"><i class="fas fa-money-bill-wave"></i> Registar Pagamentos</a></li>
                <li><a href="api_rota2.php" class="active"><i class="fas fa-route"></i> Gestão de Rotas</a></li>
                <li><a href="visualizar_viagens.php"><i class="fas fa-eye"></i> Visualizar Viagens</a></li>
                <li><a href="listar_notificacoes.php"><i class="fas fa-bell"></i> Notificações</a></li>
                <?php if ($userType == 'motorista'): ?>
                <li><a href="motorista5.php"><i class="fas fa-user-cog"></i> Finalizar Cadastro</a></li>
                <?php endif; ?>
                <li><a href="dashboard_motorista1.php"><i class="fas fa-user"></i> Meu Perfil</a></li>
            </ul>
        </aside>
        <main class="content">
            <section class="welcome-section">
                <h2>Gestão de Rotas</h2>
                <h6><?php echo htmlspecialchars($_SESSION['nome']); ?> - <?php echo ucfirst($userType); ?></h6>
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
                <button class="tab active" onclick="openTab(event, 'visualizar')">Visualizar Rotas</button>
                <?php if ($userType === 'proprietario'): ?>
                <button class="tab" onclick="openTab(event, 'adicionar')">Adicionar Rota</button>
                <?php endif; ?>
                <button class="tab" onclick="openTab(event, 'estatisticas')">Estatísticas</button>
                <button class="tab" onclick="openTab(event, 'mapa')">Visualização no Mapa</button>
            </div>

            <!-- Tab: Visualizar Rotas -->
            <div id="visualizar" class="tab-content active">
                <div class="tabela-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Nome da Rota</th>
                                <th>Ponto de Partida</th>
                                <th>Ponto de Destino</th>
                                <th>Distância (km)</th>
                                <th>Tempo Estimado</th>
                                <th>Descrição</th>
                                <?php if ($userType === 'proprietario'): ?>
                                <th>Ações</th>
                                <?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($result) > 0): ?>
                                <?php while ($rota = mysqli_fetch_assoc($result)): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($rota['nome_rota'] ?? ''); ?></td>
                                    <td><?php echo htmlspecialchars($rota['ponto_partida']); ?></td>
                                    <td><?php echo htmlspecialchars($rota['ponto_destino'] ?? ''); ?></td>
                                    <td><?php echo number_format($rota['distancia'] ?? 0, 1); ?></td>
                                    <td><?php echo htmlspecialchars($rota['tempo_estimado']); ?></td>
                                    <td><?php echo htmlspecialchars($rota['descricao'] ?? ''); ?></td>
                                    <?php if ($userType === 'proprietario'): ?>
                                    <td>
                                        <button class="btn btn-warning btn-sm" onclick="editarRota(<?php echo $rota['id']; ?>)">
                                            <i class="fas fa-edit"></i> Editar
                                        </button>
                                        <a href="?excluir_rota=<?php echo $rota['id']; ?>" class="btn btn-danger btn-sm" 
                                           onclick="return confirm('Tem certeza que deseja excluir esta rota?')">
                                            <i class="fas fa-trash"></i> Excluir
                                        </a>
                                    </td>
                                    <?php endif; ?>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="<?php echo $userType === 'proprietario' ? 7 : 6; ?>" style="text-align: center;">
                                        Nenhuma rota cadastrada.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Tab: Adicionar Rota (apenas para proprietários) -->
            <?php if ($userType === 'proprietario'): ?>
            <div id="adicionar" class="tab-content">
                <div class="form-container">
                    <h3><i class="fas fa-plus-circle"></i> Adicionar Nova Rota</h3>
                    <form method="POST" action="">
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="nome_rota">Nome da Rota</label>
                                <input type="text" name="nome_rota" required>
                            </div>
                            <div class="form-group">
                                <label for="ponto_partida">Ponto de Partida</label>
                                <input type="text" name="ponto_partida" required>
                            </div>
                            <div class="form-group">
                                <label for="ponto_destino">Ponto de Destino</label>
                                <input type="text" name="ponto_destino" required>
                            </div>
                            <div class="form-group">
                                <label for="distancia">Distância (km)</label>
                                <input type="number" name="distancia" step="0.1" min="0" required>
                            </div>
                            <div class="form-group">
                                <label for="tempo_estimado">Tempo Estimado</label>
                                <input type="text" name="tempo_estimado" placeholder="Ex: 2h 30min" required>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="descricao">Descrição</label>
                            <textarea name="descricao" rows="3" placeholder="Detalhes adicionais sobre a rota..."></textarea>
                        </div>
                        <button type="submit" name="adicionar_rota" class="btn btn-success">
                            <i class="fas fa-check"></i> Adicionar Rota
                        </button>
                    </form>
                </div>
            </div>
            <?php endif; ?>

            <!-- Tab: Estatísticas -->
            <div id="estatisticas" class="tab-content">
                <div class="cards-container">
                    <div class="card stats-card">
                        <h3>Total de Rotas</h3>
                        <div class="stats-number"><?php echo mysqli_num_rows($result); ?></div>
                        <div class="stats-label">Rotas Cadastradas</div>
                    </div>
                    
                    <?php if (mysqli_num_rows($statsResult) > 0): 
                        $statsData = mysqli_fetch_all($statsResult, MYSQLI_ASSOC);
                        $rotaMaisUsada = $statsData[0];
                    ?>
                    <div class="card stats-card">
                        <h3>Rota Mais Utilizada</h3>
                        <div class="stats-number"><?php echo $rotaMaisUsada['total_viagens']; ?></div>
                        <div class="stats-label"><?php echo htmlspecialchars($rotaMaisUsada['nome_rota'] ?? ''); ?></div>
                    </div>
                    
                    <div class="card stats-card">
                        <h3>Média de Utilização</h3>
                        <div class="stats-number">
                            <?php 
                            $totalViagens = 0;
                            foreach ($statsData as $stat) {
                                $totalViagens += $stat['total_viagens'];
                            }
                            echo number_format($totalViagens / count($statsData), 1);
                            ?>
                        </div>
                        <div class="stats-label">Viagens por Rota</div>
                    </div>
                    <?php endif; ?>
                </div>
                
                <div class="tabela-container">
                    <h3 style="padding: 15px; margin: 0; color: var(--primary-blue);">
                        <i class="fas fa-chart-bar"></i> Estatísticas de Uso das Rotas
                    </h3>
                    <table>
                        <thead>
                            <tr>
                                <th>Rota</th>
                                <th>Viagens Realizadas</th>
                                <th>Percentual</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            mysqli_data_seek($statsResult, 0);
                            if (mysqli_num_rows($statsResult) > 0): 
                                $total = 0;
                                $statsData = mysqli_fetch_all($statsResult, MYSQLI_ASSOC);
                                
                                foreach ($statsData as $stat) {
                                    $total += $stat['total_viagens'];
                                }
                                
                                foreach ($statsData as $stat): 
                                    $percentual = $total > 0 ? ($stat['total_viagens'] / $total) * 100 : 0;
                            ?>
                            <tr>
                                <td><?php echo htmlspecialchars($stat['nome_rota'] ?? ''); ?></td>
                                <td><?php echo $stat['total_viagens']; ?></td>
                                <td>
                                    <div style="display: flex; align-items: center; gap: 10px;">
                                        <div style="width: 100px; height: 10px; background-color: #e9ecef; border-radius: 5px;">
                                            <div style="width: <?php echo $percentual; ?>%; height: 100%; background-color: var(--primary-blue); border-radius: 5px;"></div>
                                        </div>
                                        <?php echo number_format($percentual, 1); ?>%
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php else: ?>
                            <tr>
                                <td colspan="3" style="text-align: center;">Nenhum dado estatístico disponível.</td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Tab: Mapa -->
              <div id="mapa" class="tab-content">
                <div class="form-container">
                    <h3><i class="fas fa-map-marked-alt"></i> Visualização de Rotas no Mapa - Moçambique</h3>
                    <div class="form-group">
                        <label for="selecionar-rota">Selecionar Rota para Visualizar</label>
                        <select id="selecionar-rota" onchange="carregarRotaNoMapa(this.value)">
                            <option value="">Selecione uma rota</option>
                            <?php 
                            mysqli_data_seek($result, 0);
                            while ($rota = mysqli_fetch_assoc($result)): 
                            ?>
                            <option value="<?php echo $rota['id']; ?>">
                                <?php echo htmlspecialchars($rota['nome_rota'] ?? ''); ?> 
                                (<?php echo htmlspecialchars($rota['ponto_partida']); ?> → <?php echo htmlspecialchars($rota['ponto_destino']); ?>)
                            </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div id="map"></div>
                </div>
            </div>

            <!-- Modal para Edição de Rota -->
            <!-- ... (o modal de edição permanece igual) ... -->
        </main>
    </div>

    <script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>
    <script>
        // Variáveis globais
        let map = null;
        let markers = [];
        let polyline = null;

        // Funções para abrir e fechar abas
        function openTab(evt, tabName) {
            const tabcontent = document.getElementsByClassName("tab-content");
            for (let i = 0; i < tabcontent.length; i++) {
                tabcontent[i].classList.remove("active");
            }

            const tabs = document.getElementsByClassName("tab");
            for (let i = 0; i < tabs.length; i++) {
                tabs[i].classList.remove("active");
            }

            document.getElementById(tabName).classList.add("active");
            evt.currentTarget.classList.add("active");

            // Inicializar o mapa se a aba de mapa for aberta
            if (tabName === 'mapa' && !map) {
                initMap();
            }
        }

        // Funções para o modal de edição
        function editarRota(rotaId) {
            // Buscar dados da rota via AJAX
            fetch(`obter_rota.php?id=${rotaId}`)
                .then(response => response.json())
                .then(rota => {
                    document.getElementById('editar_rota_id').value = rota.id;
                    document.getElementById('editar_nome_rota').value = rota.nome_rota;
                    document.getElementById('editar_ponto_partida').value = rota.ponto_partida;
                    document.getElementById('editar_ponto_destino').value = rota.ponto_destino;
                    document.getElementById('editar_distancia').value = rota.distancia;
                    document.getElementById('editar_tempo_estimado').value = rota.tempo_estimado;
                    document.getElementById('editar_descricao').value = rota.descricao;
                    
                    document.getElementById('modal-editar').style.display = 'flex';
                })
                .catch(error => {
                    console.error('Erro ao carregar dados da rota:', error);
                    alert('Erro ao carregar dados da rota. Tente novamente.');
                });
        }

        function fecharModal() {
            document.getElementById('modal-editar').style.display = 'none';
        }

        // Fechar modal ao clicar fora dele
        window.onclick = function(event) {
            const modal = document.getElementById('modal-editar');
            if (event.target === modal) {
                fecharModal();
            }
        }

        // Inicializar o mapa com foco em Moçambique
        function initMap() {
            // Coordenadas de Moçambique (centro do país)
            map = L.map('map').setView([-18.6657, 35.5296], 6);
            
            // Adicionar camada do mapa
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
            }).addTo(map);
            
            // Adicionar marcador para as principais cidades de Moçambique
            const cidades = {
                "Maputo": [-25.9692, 32.5732],
                "Matola": [-25.9667, 32.4667],
                "Beira": [-19.8333, 34.8500],
                "Nampula": [-15.1167, 39.2667],
                "Chimoio": [-19.1167, 33.4833],
                "Nacala": [-14.5428, 40.6728],
                "Quelimane": [-17.8764, 36.8872],
                "Tete": [-16.1667, 33.6000],
                "Xai-Xai": [-25.0500, 33.6500],
                "Lichinga": [-13.3128, 35.2406],
                "Pemba": [-12.9667, 40.5167],
                "Inhambane": [-23.8650, 35.3833],
                "Maxixe": [-23.8667, 35.3500],
                "Angoche": [-16.2333, 39.9167],
                "Montepuez": [-13.1256, 38.9997]
            };
            
            // Adicionar marcadores para cada cidade
            for (const [cidade, coords] of Object.entries(cidades)) {
                L.marker(coords)
                    .addTo(map)
                    .bindPopup(`<b>${cidade}</b>`);
            }
        }

        // Carregar rota no mapa
        function carregarRotaNoMapa(rotaId) {
            if (!rotaId) return;
            
            // Limpar marcadores e polilinha anteriores
            markers.forEach(marker => map.removeLayer(marker));
            markers = [];
            
            if (polyline) {
                map.removeLayer(polyline);
                polyline = null;
            }
            
            // Buscar dados da rota via AJAX
            fetch(`obter_rota.php?id=${rotaId}`)
                .then(response => response.json())
                .then(rota => {
                    // Usar geocoding para obter coordenadas
                    const partidaCoords = obterCoordenadasMocambique(rota.ponto_partida);
                    const destinoCoords = obterCoordenadasMocambique(rota.ponto_destino);
                    
                    // Adicionar marcadores
                    const partidaMarker = L.marker(partidaCoords)
                        .addTo(map)
                        .bindPopup(`<b>Partida:</b> ${rota.ponto_partida}`);
                    
                    const destinoMarker = L.marker(destinoCoords)
                        .addTo(map)
                        .bindPopup(`<b>Destino:</b> ${rota.ponto_destino}`);
                    
                    markers.push(partidaMarker, destinoMarker);
                    
                    // Adicionar linha da rota
                    polyline = L.polyline([partidaCoords, destinoCoords], {color: 'blue'}).addTo(map);
                    
                    // Ajustar visualização para mostrar toda a rota
                    map.fitBounds([partidaCoords, destinoCoords]);
                })
                .catch(error => {
                    console.error('Erro ao carregar rota:', error);
                    alert('Erro ao carregar dados da rota para o mapa.');
                });
        }

        // Função para obter coordenadas de cidades de Moçambique
        function obterCoordenadasMocambique(localizacao) {
            // Mapeamento de cidades de Moçambique e suas coordenadas
            const coordenadas = {
                'maputo': [-25.9692, 32.5732],
                'matola': [-25.9667, 32.4667],
                'beira': [-19.8333, 34.8500],
                'nampula': [-15.1167, 39.2667],
                'chimoio': [-19.1167, 33.4833],
                'nacala': [-14.5428, 40.6728],
                'quelimane': [-17.8764, 36.8872],
                'tete': [-16.1667, 33.6000],
                'xai-xai': [-25.0500, 33.6500],
                'lichinga': [-13.3128, 35.2406],
                'pemba': [-12.9667, 40.5167],
                'inhambane': [-23.8650, 35.3833],
                'maxixe': [-23.8667, 35.3500],
                'angoche': [-16.2333, 39.9167],
                'montepuez': [-13.1256, 38.9997],
                'dondo': [-19.6167, 34.7333],
                'mocuba': [-16.8500, 38.2667],
                'gurué': [-15.4667, 36.9833],
                'cuamba': [-14.8167, 36.5333],
                'monapo': [-14.7167, 40.3667],
                'mocímboa da praia': [-11.3500, 40.3667],
                'vilanculos': [-22.0000, 35.3167],
                'bilene': [-25.2000, 33.2167],
                'chókwe': [-24.5333, 32.9833],
                'chibuto': [-24.6833, 33.5333],
                'manica': [-18.9333, 32.8833],
                'dondo': [-19.6167, 34.7333],
                'gondola': [-19.0667, 33.6167],
                'macia': [-25.0333, 33.1000],
                'mandimba': [-14.3500, 35.6500],
                'mutarara': [-17.4333, 35.0333],
                'moatize': [-16.1000, 33.9500],
                'zunguera': [-15.6333, 32.7667],
                'namialo': [-14.7833, 39.2667]
            };
            
            // Procurar por correspondência aproximada
            const localizacaoLower = localizacao.toLowerCase();
            for (const [cidade, coords] of Object.entries(coordenadas)) {
                if (localizacaoLower.includes(cidade)) {
                    return coords;
                }
            }
            
            // Se não encontrar, retornar coordenadas de Maputo como padrão
            return [-25.9692, 32.5732];
        }

        // Inicializar o mapa quando a página carregar
        document.addEventListener('DOMContentLoaded', function() {
            // Verificar se estamos na aba de mapa e inicializar se necessário
            if (document.getElementById('mapa').classList.contains('active')) {
                initMap();
            }
            
            // Adicionar evento de tecla Enter para os formulários
            const forms = document.querySelectorAll('form');
            forms.forEach(form => {
                form.addEventListener('keypress', function(e) {
                    if (e.key === 'Enter') {
                        e.preventDefault();
                    }
                });
            });
        });
    </script>
</body>
</html>