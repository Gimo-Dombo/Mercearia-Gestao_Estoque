<?php
include 'database.php'; // Conexão com o banco de dados
session_start();

// Verifique se o usuário está autenticado
if (!isset($_SESSION['tipo_usuario']) || $_SESSION['tipo_usuario'] !== 'motorista') {
    header('Location: login.php');
    exit();
}

$tipoUsuario = $_SESSION['tipo_usuario'];
$usuarioId = $_SESSION['usuario_id'];
$nomeUsuario = $_SESSION['nome'] ?? 'Utilizador';

// Consultas para buscar viagens atribuídas e agendadas
$viagensAtribuidasResult = null;
$viagensAgendadasResult = null;

if ($tipoUsuario === 'motorista' || $tipoUsuario === 'cobrador') {
    // Viagens atribuídas ao motorista ou cobrador
    $sqlViagensAtribuidas = "
        SELECT t.id, r.ponto_partida, r.ponto_destino, v.matricula, t.data_viagem, 
               t.hora_inicio, t.hora_fim, t.status, r.distancia, r.tempo_estimado
        FROM tarefas t
        JOIN rota r ON t.rota_id = r.id
        JOIN viaturas v ON t.viatura_id = v.id
        WHERE t.usuario_id = '$usuarioId' AND t.status = 'Atribuída'
        ORDER BY t.data_viagem, t.hora_inicio
    ";

    $viagensAtribuidasResult = mysqli_query($conn, $sqlViagensAtribuidas);

    // Viagens agendadas por outros usuários
    $sqlViagensAgendadas = "
        SELECT t.id, r.ponto_partida, r.ponto_destino, v.matricula, t.data_viagem, 
               t.hora_inicio, t.hora_fim, t.status, u.nome as motorista, r.distancia
        FROM tarefas t
        JOIN rota r ON t.rota_id = r.id
        JOIN viaturas v ON t.viatura_id = v.id
        LEFT JOIN usuarios u ON t.usuario_id = u.id
        WHERE t.data_viagem >= CURDATE() AND t.status != 'Concluída'
        ORDER BY t.data_viagem, t.hora_inicio
    ";

    $viagensAgendadasResult = mysqli_query($conn, $sqlViagensAgendadas);
    
    // Estatísticas para o dashboard
    $sqlEstatisticas = "
        SELECT 
            COUNT(CASE WHEN status = 'Atribuída' THEN 1 END) as total_atribuidas,
            COUNT(CASE WHEN status = 'Concluída' THEN 1 END) as total_concluidas,
            COUNT(CASE WHEN data_viagem = CURDATE() THEN 1 END) as total_hoje
        FROM tarefas 
        WHERE usuario_id = '$usuarioId'
    ";
    
    $estatisticasResult = mysqli_query($conn, $sqlEstatisticas);
    $estatisticas = mysqli_fetch_assoc($estatisticasResult);
} else {
    // Se o tipo de usuário não for válido, redireciona para a página de login
    header('Location: login.php');
    exit();
}

// Processar ação de atualizar status
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['atualizar_status'])) {
    $tarefa_id = intval($_POST['tarefa_id']);
    $novo_status = mysqli_real_escape_string($conn, $_POST['novo_status']);
    
    $sqlUpdate = "UPDATE tarefas SET status = '$novo_status' WHERE id = $tarefa_id AND usuario_id = '$usuarioId'";
    
    if (mysqli_query($conn, $sqlUpdate)) {
        $mensagemSucesso = "Status da viagem atualizado com sucesso!";
        // Recarregar a página para ver as mudanças
        header("Location: ".$_SERVER['PHP_SELF']);
        exit();
    } else {
        $mensagemErro = "Erro ao atualizar status: " . mysqli_error($conn);
    }
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Visualizar Viagens - Xhalunga Transportes</title>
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

        .no-data {
            text-align: center;
            padding: 20px;
            color: var(--dark-gray);
            font-style: italic;
        }

        /* Badges de Status */
        .badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 500;
        }

        .badge-atribuida {
            background-color: rgba(40, 167, 69, 0.2);
            color: var(--success);
        }

        .badge-concluida {
            background-color: rgba(23, 162, 184, 0.2);
            color: var(--info);
        }

        .badge-pendente {
            background-color: rgba(255, 193, 7, 0.2);
            color: var(--warning);
        }

        .badge-cancelada {
            background-color: rgba(220, 53, 69, 0.2);
            color: var(--danger);
        }

        /* Botões */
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
            font-weight: 500;
            text-decoration: none;
            font-size: 0.9rem;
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
            padding: 6px 12px;
            font-size: 0.8rem;
        }

        /* Formulários */
        .form-container {
            background-color: var(--white);
            border-radius: var(--radius);
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: var(--shadow);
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

        .form-group select {
            width: 100%;
            padding: 10px;
            border: 1px solid var(--medium-gray);
            border-radius: var(--radius);
            transition: var(--transition);
        }

        .form-group select:focus {
            outline: none;
            border-color: var(--primary-blue);
            box-shadow: 0 0 0 3px rgba(26, 75, 140, 0.1);
        }

        /* Filtros */
        .filtros {
            display: flex;
            gap: 15px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }

        .filtro-item {
            display: flex;
            flex-direction: column;
        }

        .filtro-item label {
            font-weight: 500;
            margin-bottom: 5px;
            color: var(--dark-gray);
            font-size: 0.9rem;
        }

        .filtro-item select, .filtro-item input {
            padding: 8px 12px;
            border: 1px solid var(--medium-gray);
            border-radius: var(--radius);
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
            
            .filtros {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <header class="top-bar">
        <h1><i class="fas fa-bus"></i> Xhalunga Transportes</h1>
        <div class="user-info">
            <span>Bem-vindo, <?php echo htmlspecialchars($nomeUsuario); ?> (<?php echo ucfirst($tipoUsuario); ?>)</span>
            <a href="login22.php?logout=true"><i class="fas fa-sign-out-alt"></i> Sair</a>
        </div>
    </header>
    
    <div class="main-container">
        <aside class="sidebar">
            <ul>
                <li><a href="confirmar_reservas2.php"><i class="fas fa-check-circle"></i> Confirmar Reservas</a></li>
                <li><a href="view_schedule.php"><i class="fas fa-calendar-alt"></i> Minha Agenda</a></li>
                <li><a href="registo_pagamento.php"><i class="fas fa-money-bill-wave"></i> Registar Pagamentos</a></li>
                <li><a href="api_rota2.php"><i class="fas fa-route"></i> Gestão de Rotas</a></li>
                <li><a href="visualizar_viagens.php" class="active"><i class="fas fa-eye"></i> Visualizar Viagens</a></li>
                <li><a href="listar_notificacoes.php"><i class="fas fa-bell"></i> Notificações</a></li>
                <li><a href="dashboard_motorista1.php"><i class="fas fa-user"></i> Meu Perfil</a></li>
            </ul>
        </aside>
        
        <main class="content">
            <section class="welcome-section">
                <h2>Visualizar Viagens</h2>
                <h6>Gerencie e acompanhe suas viagens atribuídas</h6>
            </section>
            
            <!-- Alertas -->
            <?php if (isset($mensagemSucesso)): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> <?php echo $mensagemSucesso; ?>
                </div>
            <?php endif; ?>
            
            <?php if (isset($mensagemErro)): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i> <?php echo $mensagemErro; ?>
                </div>
            <?php endif; ?>
            
            <!-- Cards de Estatísticas -->
            <div class="cards-container">
                <div class="card">
                    <h3>Viagens Atribuídas</h3>
                    <div class="stats-number"><?php echo $estatisticas['total_atribuidas'] ?? 0; ?></div>
                    <div class="stats-label">Viagens em andamento</div>
                </div>
                
                <div class="card">
                    <h3>Viagens Concluídas</h3>
                    <div class="stats-number"><?php echo $estatisticas['total_concluidas'] ?? 0; ?></div>
                    <div class="stats-label">Total realizadas</div>
                </div>
                
                <div class="card">
                    <h3>Viagens Hoje</h3>
                    <div class="stats-number"><?php echo $estatisticas['total_hoje'] ?? 0; ?></div>
                    <div class="stats-label">Para hoje</div>
                </div>
            </div>
            
            <!-- Tabs -->
            <div class="tabs">
                <button class="tab active" onclick="openTab(event, 'atribuidas')">Minhas Viagens</button>
                <button class="tab" onclick="openTab(event, 'agendadas')">Todas as Viagens</button>
            </div>
            
            <!-- Tab: Viagens Atribuídas -->
            <div id="atribuidas" class="tab-content active">
                <h3>Minhas Viagens Atribuídas</h3>
                
                <?php if ($viagensAtribuidasResult && mysqli_num_rows($viagensAtribuidasResult) > 0): ?>
                    <div class="tabela-container">
                        <table>
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Partida → Destino</th>
                                    <th>Distância</th>
                                    <th>Veículo</th>
                                    <th>Data</th>
                                    <th>Horário</th>
                                    <th>Status</th>
                                    <th>Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($row = mysqli_fetch_assoc($viagensAtribuidasResult)): ?>
                                    <tr>
                                        <td><?= $row['id']; ?></td>
                                        <td>
                                            <div><strong><?= $row['ponto_partida']; ?></strong></div>
                                            <div>→ <?= $row['ponto_destino']; ?></div>
                                        </td>
                                        <td><?= $row['distancia']; ?> km</td>
                                        <td><?= $row['matricula']; ?></td>
                                        <td><?= date('d/m/Y', strtotime($row['data_viagem'])); ?></td>
                                        <td>
                                            <div><?= substr($row['hora_inicio'], 0, 5); ?></div>
                                            <div>às <?= substr($row['hora_fim'], 0, 5); ?></div>
                                        </td>
                                        <td>
                                            <span class="badge badge-<?= strtolower($row['status']); ?>">
                                                <?= $row['status']; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <form method="POST" action="" style="display: inline;">
                                                <input type="hidden" name="tarefa_id" value="<?= $row['id']; ?>">
                                                <select name="novo_status" onchange="this.form.submit()" class="btn-sm">
                                                    <option value="">Alterar status</option>
                                                    <option value="Em Andamento">Em Andamento</option>
                                                    <option value="Concluída">Concluir</option>
                                                    <option value="Cancelada">Cancelar</option>
                                                </select>
                                            </form>
                                            <a href="detalhes_viagem.php?id=<?= $row['id']; ?>" class="btn btn-sm">
                                                <i class="fas fa-info-circle"></i> Detalhes
                                            </a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="tabela-container">
                        <table>
                            <tr>
                                <td class="no-data">Você não tem viagens atribuídas no momento.</td>
                            </tr>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- Tab: Viagens Agendadas -->
            <div id="agendadas" class="tab-content">
                <h3>Todas as Viagens Agendadas</h3>
                
                <!-- Filtros -->
                <div class="filtros">
                    <div class="filtro-item">
                        <label for="filtro-data">Filtrar por data:</label>
                        <input type="date" id="filtro-data" onchange="filtrarTabela()">
                    </div>
                    <div class="filtro-item">
                        <label for="filtro-status">Filtrar por status:</label>
                        <select id="filtro-status" onchange="filtrarTabela()">
                            <option value="">Todos</option>
                            <option value="Atribuída">Atribuída</option>
                            <option value="Em Andamento">Em Andamento</option>
                            <option value="Concluída">Concluída</option>
                            <option value="Cancelada">Cancelada</option>
                        </select>
                    </div>
                </div>
                
                <?php if ($viagensAgendadasResult && mysqli_num_rows($viagensAgendadasResult) > 0): ?>
                    <div class="tabela-container">
                        <table id="tabela-viagens">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Partida → Destino</th>
                                    <th>Distância</th>
                                    <th>Veículo</th>
                                    <th>Data</th>
                                    <th>Horário</th>
                                    <th>Motorista</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($row = mysqli_fetch_assoc($viagensAgendadasResult)): ?>
                                    <tr>
                                        <td><?= $row['id']; ?></td>
                                        <td>
                                            <div><strong><?= $row['ponto_partida']; ?></strong></div>
                                            <div>→ <?= $row['ponto_destino']; ?></div>
                                        </td>
                                        <td><?= $row['distancia']; ?> km</td>
                                        <td><?= $row['matricula']; ?></td>
                                        <td><?= date('d/m/Y', strtotime($row['data_viagem'])); ?></td>
                                        <td>
                                            <div><?= substr($row['hora_inicio'], 0, 5); ?></div>
                                            <div>às <?= substr($row['hora_fim'], 0, 5); ?></div>
                                        </td>
                                        <td><?= $row['motorista'] ?? 'Não atribuído'; ?></td>
                                        <td>
                                            <span class="badge badge-<?= strtolower($row['status']); ?>">
                                                <?= $row['status']; ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="tabela-container">
                        <table>
                            <tr>
                                <td class="no-data">Não há viagens agendadas no momento.</td>
                            </tr>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <script>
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
        }
        
        // Função para filtrar a tabela de viagens
        function filtrarTabela() {
            const filtroData = document.getElementById('filtro-data').value;
            const filtroStatus = document.getElementById('filtro-status').value;
            const tabela = document.getElementById('tabela-viagens');
            const linhas = tabela.getElementsByTagName('tbody')[0].getElementsByTagName('tr');
            
            for (let i = 0; i < linhas.length; i++) {
                const celulas = linhas[i].getElementsByTagName('td');
                const dataViagem = celulas[4].textContent; // Formato dd/mm/yyyy
                const status = celulas[7].textContent.trim();
                
                let exibir = true;
                
                // Filtrar por data
                if (filtroData) {
                    const dataFiltro = formatarDataParaComparacao(filtroData);
                    const dataCell = formatarDataParaComparacao(dataViagem);
                    exibir = exibir && (dataCell === dataFiltro);
                }
                
                // Filtrar por status
                if (filtroStatus) {
                    exibir = exibir && (status === filtroStatus);
                }
                
                // Exibir ou ocultar a linha
                linhas[i].style.display = exibir ? '' : 'none';
            }
        }
        
        // Função para formatar data para comparação
        function formatarDataParaComparacao(data) {
            // Se a data estiver no formato dd/mm/yyyy (das células da tabela)
            if (data.includes('/')) {
                const partes = data.split('/');
                return `${partes[2]}-${partes[1].padStart(2, '0')}-${partes[0].padStart(2, '0')}`;
            }
            
            // Se a data estiver no formato yyyy-mm-dd (do input date)
            return data;
        }
        
        // Confirmar antes de atualizar status
        document.addEventListener('DOMContentLoaded', function() {
            const forms = document.querySelectorAll('form');
            forms.forEach(form => {
                form.addEventListener('submit', function(e) {
                    const select = this.querySelector('select[name="novo_status"]');
                    if (select && select.value) {
                        return confirm('Tem certeza que deseja alterar o status desta viagem?');
                    }
                    e.preventDefault();
                });
            });
        });
    </script>
</body>
</html>