<?php
// Iniciar sessão e verificar autenticação
session_start();
if (!isset($_SESSION['usuario_id']) || $_SESSION['tipo_usuario'] !== 'proprietario') {
    header("Location: login.php");
    exit();
}

// Conexão com o banco de dados
include 'database.php';

// Consultar dados do proprietário
$proprietario_id = $_SESSION['usuario_id'];
$queryProprietario = "SELECT * FROM proprietario WHERE usuario_id = $proprietario_id";
$proprietarioResult = $conn->query($queryProprietario);
$proprietario = $proprietarioResult->fetch_assoc();

// Consultar veículos do proprietário
$queryVeiculos = "SELECT * FROM viaturas WHERE proprietario_id = $proprietario_id";
$veiculosResult = $conn->query($queryVeiculos);

// Consultar viagens dos veículos do proprietário
$queryViagens = "SELECT vg.*, v.matricula, v.tipo_veiculo, m.nome as motorista_nome, 
                r.nome_rota, r.ponto_partida, r.ponto_destino
                FROM viagem vg
                JOIN viaturas v ON vg.viatura_id = v.id
                LEFT JOIN motoristas1 m ON vg.motorista_id = m.id
                LEFT JOIN rota r ON vg.rota_id = r.id
                WHERE v.proprietario_id = $proprietario_id
                ORDER BY vg.horario_partida DESC";
$viagensResult = $conn->query($queryViagens);

// Consultar estatísticas
$queryStats = "SELECT 
                COUNT(*) as total_veiculos,
                SUM(CASE WHEN status = 'ativo' THEN 1 ELSE 0 END) as veiculos_ativos,
                SUM(CASE WHEN status = 'inativo' THEN 1 ELSE 0 END) as veiculos_inativos
                FROM viaturas 
                WHERE proprietario_id = $proprietario_id";
$statsResult = $conn->query($queryStats);
$stats = $statsResult->fetch_assoc();

// Consultar total de viagens
$queryTotalViagens = "SELECT COUNT(*) as total_viagens 
                     FROM viagem vg
                     JOIN viaturas v ON vg.viatura_id = v.id
                     WHERE v.proprietario_id = $proprietario_id";
$totalViagensResult = $conn->query($queryTotalViagens);
$totalViagens = $totalViagensResult->fetch_assoc();
$stats['total_viagens'] = $totalViagens['total_viagens'];

// Consultar viagens por status
$queryViagensStatus = "SELECT vg.status, COUNT(*) as quantidade
                      FROM viagem vg
                      JOIN viaturas v ON vg.viatura_id = v.id
                      WHERE v.proprietario_id = $proprietario_id
                      GROUP BY vg.status";
$viagensStatusResult = $conn->query($queryViagensStatus);
$viagensStatus = [];
while ($row = $viagensStatusResult->fetch_assoc()) {
    $viagensStatus[$row['status']] = $row['quantidade'];
}

// Consultar motoristas
$queryMotoristas = "SELECT COUNT(DISTINCT motorista_id) as total_motoristas 
                   FROM viaturas 
                   WHERE proprietario_id = $proprietario_id AND motorista_id IS NOT NULL";
$motoristasResult = $conn->query($queryMotoristas);
$motoristas = $motoristasResult->fetch_assoc();

// Consultar notificações não lidas
$queryNotificacoes = "SELECT COUNT(*) as total_notificacoes FROM notificacoes 
                     WHERE usuario_id = $proprietario_id AND lida = 0";
$notificacoesResult = $conn->query($queryNotificacoes);
$notificacoes = $notificacoesResult->fetch_assoc();
$total_notificacoes = $notificacoes['total_notificacoes'] ?? 0;

// Consultar receitas dos últimos 30 dias
$queryReceitas = "SELECT SUM(r.preco) as total_receitas
                 FROM reserva r
                 JOIN viagem vg ON r.tarefa_id = vg.id
                 JOIN viaturas v ON vg.viatura_id = v.id
                 WHERE v.proprietario_id = $proprietario_id
                 AND r.status = 'confirmada'
                 AND r.data_reserva >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
$receitasResult = $conn->query($queryReceitas);
$receitas = $receitasResult->fetch_assoc();

// Consultar reservas pendentes
$queryReservasPendentes = "SELECT COUNT(*) as reservas_pendentes
                          FROM reserva r
                          JOIN viagem vg ON r.tarefa_id = vg.id
                          JOIN viaturas v ON vg.viatura_id = v.id
                          WHERE v.proprietario_id = $proprietario_id
                          AND r.status = 'pendente'";
$reservasPendentesResult = $conn->query($queryReservasPendentes);
$reservasPendentes = $reservasPendentesResult->fetch_assoc();

// Consultar avaliações
$queryAvaliacoes = "SELECT AVG(a.nota) as media_avaliacoes, COUNT(*) as total_avaliacoes
                   FROM avaliacoes a
                   JOIN viagem vg ON a.viagem_id = vg.id
                   JOIN viaturas v ON vg.viatura_id = v.id
                   WHERE v.proprietario_id = $proprietario_id";
$avaliacoesResult = $conn->query($queryAvaliacoes);
$avaliacoes = $avaliacoesResult->fetch_assoc();

// Fechar conexão
$conn->close();
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard do Proprietário - Xhalunga Transportes</title>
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
            padding: 0;
            margin: 0;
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
            font-size: 1.2rem;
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

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }

        .page-title {
            color: var(--primary-blue);
            font-size: 1.8rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .breadcrumb {
            display: flex;
            gap: 10px;
            color: var(--dark-gray);
        }

        .breadcrumb a {
            color: var(--secondary-blue);
            text-decoration: none;
        }

        .breadcrumb span {
            color: var(--dark-gray);
        }

        /* Dashboard Stats */
        .dashboard-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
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

        /* Cards */
        .cards-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .card {
            background-color: var(--white);
            border-radius: var(--radius);
            padding: 20px;
            box-shadow: var(--shadow);
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
            padding-bottom: 15px;
            border-bottom: 1px solid var(--light-gray);
        }

        .card-title {
            color: var(--primary-blue);
            font-size: 1.2rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .card-content {
            color: var(--dark-gray);
        }

        /* Table */
        .table-container {
            background-color: var(--white);
            border-radius: var(--radius);
            overflow: hidden;
            box-shadow: var(--shadow);
            margin-bottom: 30px;
        }

        .table-header {
            padding: 20px;
            background-color: var(--light-blue);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .table-title {
            color: var(--primary-blue);
            font-size: 1.2rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            padding: 15px 20px;
            text-align: left;
            border-bottom: 1px solid var(--light-gray);
        }

        th {
            background-color: var(--light-blue);
            color: var(--primary-blue);
            font-weight: 600;
            position: sticky;
            top: 0;
        }

        tr:hover {
            background-color: var(--light-gray);
        }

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

        .status-pending {
            background-color: rgba(255, 193, 7, 0.2);
            color: var(--warning);
        }

        .status-inactive {
            background-color: rgba(220, 53, 69, 0.2);
            color: var(--danger);
        }

        .status-completed {
            background-color: rgba(23, 162, 184, 0.2);
            color: var(--info);
        }

        .action-buttons {
            display: flex;
            gap: 10px;
        }

        .btn {
            padding: 8px 15px;
            border: none;
            border-radius: var(--radius);
            font-size: 0.9rem;
            font-weight: 500;
            cursor: pointer;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .btn-sm {
            padding: 5px 10px;
            font-size: 0.8rem;
        }

        .btn-editar {
            background-color: var(--secondary-blue);
            color: var(--white);
        }

        .btn-editar:hover {
            background-color: var(--primary-blue);
        }

        .btn-remover {
            background-color: var(--danger);
            color: var(--white);
        }

        .btn-remover:hover {
            background-color: #bd2130;
        }

        .btn-alterar {
            background-color: var(--warning);
            color: #333;
        }

        .btn-alterar:hover {
            background-color: #e0a800;
        }

        .btn-detalhes {
            background-color: var(--info);
            color: var(--white);
        }

        .btn-detalhes:hover {
            background-color: #138496;
        }

        /* Filtros */
        .filtros {
            display: flex;
            gap: 15px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }

        .filtro {
            flex: 1;
            min-width: 200px;
        }

        .filtro select, .filtro input {
            width: 100%;
            padding: 10px 15px;
            border: 1px solid var(--medium-gray);
            border-radius: var(--radius);
            font-size: 1rem;
        }

        /* Paginação */
        .paginacao {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin-top: 20px;
        }

        .paginacao a {
            padding: 8px 15px;
            border: 1px solid var(--medium-gray);
            border-radius: var(--radius);
            color: var(--dark-gray);
            text-decoration: none;
            transition: var(--transition);
        }

        .paginacao a:hover, .paginacao a.ativa {
            background-color: var(--primary-blue);
            color: var(--white);
            border-color: var(--primary-blue);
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
            max-width: 600px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.3);
            max-height: 80vh;
            overflow-y: auto;
            position: relative;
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
            position: absolute;
            top: 15px;
            right: 15px;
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
            
            .dashboard-stats, .cards-container {
                grid-template-columns: 1fr;
            }
            
            .filtros {
                flex-direction: column;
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
            
            .page-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }
            
            th, td {
                padding: 10px 15px;
            }
            
            .action-buttons {
                flex-direction: column;
            }
            
            table, thead, tbody, th, td, tr {
                display: block;
            }
            
            thead tr {
                position: absolute;
                top: -9999px;
                left: -9999px;
            }
            
            tr {
                border: 1px solid var(--medium-gray);
                border-radius: var(--radius);
                margin-bottom: 15px;
                padding: 10px;
            }
            
            td {
                border: none;
                border-bottom: 1px solid var(--light-gray);
                position: relative;
                padding-left: 50%;
            }
            
            td:before {
                position: absolute;
                top: 10px;
                left: 10px;
                width: 45%;
                padding-right: 10px;
                white-space: nowrap;
                font-weight: bold;
                color: var(--primary-blue);
            }
            
            td:nth-of-type(1):before { content: "Matricula"; }
            td:nth-of-type(2):before { content: "Tipo"; }
            td:nth-of-type(3):before { content: "Capacidade"; }
            td:nth-of-type(4):before { content: "Ações"; }
        }

        /* Animações */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .stat-box, .card, .table-container {
            animation: fadeIn 0.5s ease-out;
        }

        /* Loading */
        .loading {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid rgba(255,255,255,.3);
            border-radius: 50%;
            border-top-color: #fff;
            animation: spin 1s ease-in-out infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        /* Gráficos */
        .chart-container {
            background-color: var(--white);
            border-radius: var(--radius);
            padding: 20px;
            margin-bottom: 30px;
            box-shadow: var(--shadow);
        }

        .chart-title {
            color: var(--primary-blue);
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .chart {
            height: 300px;
            width: 100%;
        }

        /* Status de viagem */
        .status-viagem {
            display: flex;
            gap: 15px;
            margin-bottom: 20px;
        }

        .status-item {
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 15px;
            background-color: var(--light-blue);
            border-radius: var(--radius);
            flex: 1;
        }

        .status-numero {
            font-size: 2rem;
            font-weight: bold;
            color: var(--primary-blue);
        }

        .status-label {
            font-size: 0.9rem;
            color: var(--dark-gray);
        }
    </style>
</head>
<body>
    <header class="top-bar">
        <h1><i class="fas fa-bus"></i> Xhalunga Transportes</h1>
        <div class="top-bar-actions">
            <div class="notification-bell" onclick="abrirModal('modal-notificacoes')">
                <i class="fas fa-bell"></i>
                <?php if ($total_notificacoes > 0): ?>
                <span class="notification-badge"><?php echo $total_notificacoes; ?></span>
                <?php endif; ?>
            </div>
            <div class="user-info">
                <img src="<?php echo $_SESSION['foto_perfil'] ?? 'uploads/perfil.jpg'; ?>" alt="Foto do Usuário" class="profile-img-small">
                <span>Bem-vindo, <?php echo $proprietario['nome'] ?? $_SESSION['nome']; ?></span>
                <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Sair</a>
            </div>
        </div>
    </header>
    <div class="main-container">
        <aside class="sidebar">
            <ul>
                <li><a href="proprietario_dashboard.php" class="active"><i class="fas fa-chart-line"></i> Dashboard</a></li>
                <li><a href="cadastro_viatura.php"><i class="fas fa-bus-alt"></i> Cadastrar Viaturas</a></li>
                <li><a href="cadastro_associar_cobrador.php"><i class="fas fa-user-tie"></i> Associar Cobrador</a></li>
                <li><a href="cadastro_associar_motorista.php"><i class="fas fa-user"></i> Associar Motorista</a></li>
                <li><a href="api_rotas.php"><i class="fas fa-route"></i> API de Rotas</a></li>
                <li><a href="associacao_cobrador.php"><i class="fas fa-link"></i> Associação de Cobrador</a></li>
                <li><a href="alterar_status.php"><i class="fas fa-exchange-alt"></i> Alterar Status</a></li>
                <li><a href="listar_notificacoes.php"><i class="fas fa-bell"></i> Notificações</a></li>
                <li><a href="minhas_tarefas.php"><i class="fas fa-tasks"></i> Minhas Tarefas</a></li>
                <li><a href="proprietario_perfil.php"><i class="fas fa-user-circle"></i> Meu Perfil</a></li>
            </ul>
        </aside>
        <main class="content">
            <div class="page-header">
                <h1 class="page-title"><i class="fas fa-chart-line"></i> Dashboard do Proprietário</h1>
                <div class="breadcrumb">
                    <a href="proprietario_dashboard.php">Dashboard</a> <span>/</span> <span>Visão Geral</span>
                </div>
            </div>

            <!-- Estatísticas -->
            <div class="dashboard-stats">
                <div class="stat-box">
                    <i class="fas fa-bus"></i>
                    <h3>Total de Veículos</h3>
                    <p><?php echo $stats['total_veiculos']; ?></p>
                </div>
                <div class="stat-box">
                    <i class="fas fa-check-circle"></i>
                    <h3>Veículos Ativos</h3>
                    <p><?php echo $stats['veiculos_ativos']; ?></p>
                </div>
                <div class="stat-box">
                    <i class="fas fa-route"></i>
                    <h3>Total de Viagens</h3>
                    <p><?php echo $stats['total_viagens']; ?></p>
                </div>
                <div class="stat-box">
                    <i class="fas fa-users"></i>
                    <h3>Motoristas</h3>
                    <p><?php echo $motoristas['total_motoristas']; ?></p>
                </div>
            </div>

            <!-- Status de Viagens -->
            <div class="chart-container">
                <h2 class="chart-title"><i class="fas fa-chart-pie"></i> Status das Viagens</h2>
                <div class="status-viagem">
                    <div class="status-item">
                        <div class="status-numero"><?php echo $viagensStatus['pendente'] ?? 0; ?></div>
                        <div class="status-label">Pendentes</div>
                    </div>
                    <div class="status-item">
                        <div class="status-numero"><?php echo $viagensStatus['em andamento'] ?? 0; ?></div>
                        <div class="status-label">Em Andamento</div>
                    </div>
                    <div class="status-item">
                        <div class="status-numero"><?php echo $viagensStatus['concluída'] ?? 0; ?></div>
                        <div class="status-label">Concluídas</div>
                    </div>
                    <div class="status-item">
                        <div class="status-numero"><?php echo $viagensStatus['cancelada'] ?? 0; ?></div>
                        <div class="status-label">Canceladas</div>
                    </div>
                </div>
            </div>

            <!-- Cards de Informação -->
            <div class="cards-container">
                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title"><i class="fas fa-info-circle"></i> Informações</h2>
                    </div>
                    <div class="card-content">
                        <p>Bem-vindo, <?php echo $proprietario['nome'] ?? ''; ?>. Aqui você pode gerenciar seus veículos e acompanhar as viagens agendadas.</p>
                        <p><strong>Telefone:</strong> <?php echo $proprietario['telefone'] ?? ''; ?></p>
                        <p><strong>Email:</strong> <?php echo $proprietario['email'] ?? ''; ?></p>
                        <p><strong>Data de Cadastro:</strong> <?php echo date('d/m/Y', strtotime($proprietario['data_cadastro'] ?? '')); ?></p>
                    </div>
                </div>
                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title"><i class="fas fa-exclamation-triangle"></i> Alertas</h2>
                    </div>
                    <div class="card-content">
                        <p><?php echo $stats['veiculos_inativos']; ?> veículos inativos</p>
                        <p><?php echo $reservasPendentes['reservas_pendentes'] ?? 0; ?> reservas pendentes</p>
                        <p><?php echo $viagensStatus['pendente'] ?? 0; ?> viagens com status pendente</p>
                    </div>
                </div>
                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title"><i class="fas fa-chart-bar"></i> Desempenho</h2>
                    </div>
                    <div class="card-content">
                        <p><strong>Receitas (30 dias):</strong> <?php echo number_format($receitas['total_receitas'] ?? 0, 2, ',', '.'); ?> MT</p>
                        <p><strong>Avaliações:</strong> <?php echo number_format($avaliacoes['media_avaliacoes'] ?? 0, 1); ?> ⭐ (<?php echo $avaliacoes['total_avaliacoes'] ?? 0; ?> avaliações)</p>
                        <p><strong>Veículos ativos:</strong> <?php echo $stats['veiculos_ativos']; ?> de <?php echo $stats['total_veiculos']; ?></p>
                    </div>
                </div>
            </div>

            <!-- Seção de Veículos -->
            <div class="table-container">
                <div class="table-header">
                    <h2 class="table-title"><i class="fas fa-bus"></i> Meus Veículos (<?php echo $stats['total_veiculos']; ?>)</h2>
                    <div class="action-buttons">
                        <a href="cadastro_viatura.php" class="btn btn-editar"><i class="fas fa-plus"></i> Novo Veículo</a>
                        <button class="btn btn-detalhes" onclick="abrirModal('modal-filtros')"><i class="fas fa-filter"></i> Filtrar</button>
                    </div>
                </div>
                
                <!-- Filtros -->
                <div class="filtros">
                    <div class="filtro">
                        <select id="filtro-tipo">
                            <option value="">Todos os tipos</option>
                            <option value="mini_bus">Mini Bus</option>
                            <option value="coaster">Coaster</option>
                            <option value="machibombo">Machibombo</option>
                            <option value="txopela">Txopela</option>
                            <option value="yango">Yango</option>
                            <option value="taxi">Taxi</option>
                            <option value="carro_particular">Carro Particular</option>
                        </select>
                    </div>
                    <div class="filtro">
                        <select id="filtro-status">
                            <option value="">Todos os status</option>
                            <option value="ativo">Ativo</option>
                            <option value="inativo">Inativo</option>
                        </select>
                    </div>
                    <div class="filtro">
                        <input type="text" id="pesquisa-veiculo" placeholder="Pesquisar veículo...">
                    </div>
                </div>
                
                <table id="tabela-veiculos">
                    <thead>
                        <tr>
                            <th>Matricula</th>
                            <th>Tipo</th>
                            <th>Capacidade</th>
                            <th>Status</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        if ($veiculosResult->num_rows > 0) {
                            while ($row = $veiculosResult->fetch_assoc()): 
                                $status = $row['status'] ?? 'ativo';
                        ?>
                            <tr data-tipo="<?php echo $row['tipo_veiculo']; ?>" data-status="<?php echo $status; ?>">
                                <td><?= htmlspecialchars($row['matricula'] ?? ''); ?></td>
                                <td><?= htmlspecialchars(ucfirst(str_replace('_', ' ', $row['tipo_veiculo']))); ?></td>
                                <td><?= htmlspecialchars($row['capacidade']); ?> lugares</td>
                                <td>
                                    <span class="status-badge <?php echo $status === 'ativo' ? 'status-active' : 'status-inactive'; ?>">
                                        <?php echo $status === 'ativo' ? 'Ativo' : 'Inativo'; ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="editar_veiculo.php?id=<?= $row['id']; ?>" class="btn btn-editar btn-sm"><i class="fas fa-edit"></i> Editar</a>
                                        <a href="remover_veiculo.php?id=<?= $row['id']; ?>" class="btn btn-remover btn-sm" onclick="return confirm('Tem certeza que deseja remover este veículo?');"><i class="fas fa-trash"></i> Remover</a>
                                        <button class="btn btn-detalhes btn-sm" onclick="detalhesVeiculo(<?= $row['id']; ?>)"><i class="fas fa-info-circle"></i> Detalhes</button>
                                    </div>
                                </td>
                            </tr>
                        <?php 
                            endwhile;
                        } else {
                            echo '<tr><td colspan="5" style="text-align: center;">Nenhum veículo cadastrado</td></tr>';
                        }
                        ?>
                    </tbody>
                </table>
            </div>

            <!-- Seção de Viagens -->
            <div class="table-container">
                <div class="table-header">
                    <h2 class="table-title"><i class="fas fa-tasks"></i> Viagens Agendadas (<?php echo $stats['total_viagens']; ?>)</h2>
                    <div class="action-buttons">
                        <a href="agendar_viagem.php" class="btn btn-editar"><i class="fas fa-plus"></i> Nova Viagem</a>
                        <button class="btn btn-detalhes" onclick="abrirModal('modal-filtros-tarefas')"><i class="fas fa-filter"></i> Filtrar</button>
                    </div>
                </div>
                
                <!-- Filtros -->
                <div class="filtros">
                    <div class="filtro">
                        <select id="filtro-status-tarefa">
                            <option value="">Todos os status</option>
                            <option value="pendente">Pendente</option>
                            <option value="em andamento">Em Andamento</option>
                            <option value="concluída">Concluída</option>
                            <option value="cancelada">Cancelada</option>
                        </select>
                    </div>
                    <div class="filtro">
                        <input type="date" id="filtro-data">
                    </div>
                    <div class="filtro">
                        <input type="text" id="pesquisa-tarefa" placeholder="Pesquisar viagem...">
                    </div>
                </div>
                
                <table id="tabela-tarefas">
                    <thead>
                        <tr>
                            <th>Rota</th>
                            <th>Data</th>
                            <th>Início</th>
                            <th>Fim</th>
                            <th>Status</th>
                            <th>Veículo</th>
                            <th>Motorista</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        if ($viagensResult->num_rows > 0) {
                            while ($row = $viagensResult->fetch_assoc()): 
                                $status = $row['status'] ?? 'pendente';
                                $data_viagem = !empty($row['horario_partida']) ? date('d/m/Y', strtotime($row['horario_partida'])) : '';
                                $hora_inicio = !empty($row['horario_partida']) ? date('H:i', strtotime($row['horario_partida'])) : '';
                                $hora_fim = !empty($row['horario_chegada']) ? date('H:i', strtotime($row['horario_chegada'])) : '';
                        ?>
                            <tr data-status="<?php echo $status; ?>">
                                <td><?= htmlspecialchars($row['nome_rota'] ?? ($row['ponto_partida'] . ' - ' . $row['ponto_destino'])); ?></td>
                                <td><?= htmlspecialchars($data_viagem); ?></td>
                                <td><?= htmlspecialchars($hora_inicio); ?></td>
                                <td><?= htmlspecialchars($hora_fim); ?></td>
                                <td>
                                    <?php
                                    $badge_class = '';
                                    if ($status === 'concluída') $badge_class = 'status-completed';
                                    else if ($status === 'em andamento') $badge_class = 'status-active';
                                    else if ($status === 'pendente') $badge_class = 'status-pending';
                                    else if ($status === 'cancelada') $badge_class = 'status-inactive';
                                    ?>
                                    <span class="status-badge <?php echo $badge_class; ?>">
                                        <?php echo htmlspecialchars(ucfirst($status)); ?>
                                    </span>
                                </td>
                                <td><?= htmlspecialchars($row['matricula'] ?? ''); ?></td>
                                <td><?= htmlspecialchars($row['motorista_nome'] ?? 'Não atribuído'); ?></td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="alterar_status.php?id=<?= $row['id']; ?>" class="btn btn-alterar btn-sm"><i class="fas fa-exchange-alt"></i> Status</a>
                                        <button class="btn btn-detalhes btn-sm" onclick="detalhesViagem(<?= $row['id']; ?>)"><i class="fas fa-info-circle"></i> Detalhes</button>
                                    </div>
                                </td>
                            </tr>
                        <?php 
                            endwhile;
                        } else {
                            echo '<tr><td colspan="8" style="text-align: center;">Nenhuma viagem agendada</td></tr>';
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>

    <!-- Modal de Detalhes do Veículo -->
    <div class="modal" id="modal-veiculo">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Detalhes do Veículo</h2>
                <span class="close-modal" onclick="fecharModal('modal-veiculo')">&times;</span>
            </div>
            <div class="modal-body">
                <div id="detalhes-veiculo"></div>
            </div>
        </div>
    </div>

    <!-- Modal de Detalhes da Viagem -->
    <div class="modal" id="modal-viagem">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Detalhes da Viagem</h2>
                <span class="close-modal" onclick="fecharModal('modal-viagem')">&times;</span>
            </div>
            <div class="modal-body">
                <div id="detalhes-viagem"></div>
            </div>
        </div>
    </div>

    <!-- Modal de Notificações -->
    <div class="modal" id="modal-notificacoes">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Notificações</h2>
                <span class="close-modal" onclick="fecharModal('modal-notificacoes')">&times;</span>
            </div>
            <div class="modal-body">
                <div id="lista-notificacoes">
                    <p>Carregando notificações...</p>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Funções para modais
        function abrirModal(id) {
            document.getElementById(id).style.display = 'flex';
            
            // Carregar notificações se for o modal de notificações
            if (id === 'modal-notificacoes') {
                carregarNotificacoes();
            }
        }

        function fecharModal(id) {
            document.getElementById(id).style.display = 'none';
        }

        // Fechar modal clicando fora
        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                event.target.style.display = 'none';
            }
        }

        // Detalhes do veículo
        function detalhesVeiculo(id) {
            // Carregar dados reais do veículo via AJAX
            fetch('detalhes_veiculo.php?id=' + id)
                .then(response => response.text())
                .then(data => {
                    document.getElementById('detalhes-veiculo').innerHTML = data;
                    abrirModal('modal-veiculo');
                })
                .catch(error => {
                    document.getElementById('detalhes-veiculo').innerHTML = '<p>Erro ao carregar detalhes do veículo.</p>';
                    abrirModal('modal-veiculo');
                });
        }

        // Detalhes da viagem
        function detalhesViagem(id) {
            // Carregar dados reais da viagem via AJAX
            fetch('detalhes_viagem.php?id=' + id)
                .then(response => response.text())
                .then(data => {
                    document.getElementById('detalhes-viagem').innerHTML = data;
                    abrirModal('modal-viagem');
                })
                .catch(error => {
                    document.getElementById('detalhes-viagem').innerHTML = '<p>Erro ao carregar detalhes da viagem.</p>';
                    abrirModal('modal-viagem');
                });
        }

        // Carregar notificações
        function carregarNotificacoes() {
            // Carregar notificações reais via AJAX
            fetch('carregar_notificacoes.php')
                .then(response => response.text())
                .then(data => {
                    document.getElementById('lista-notificacoes').innerHTML = data;
                })
                .catch(error => {
                    document.getElementById('lista-notificacoes').innerHTML = '<p>Erro ao carregar notificações.</p>';
                });
        }

        // Filtros de tabela
        document.getElementById('filtro-tipo').addEventListener('change', filtrarVeiculos);
        document.getElementById('filtro-status').addEventListener('change', filtrarVeiculos);
        document.getElementById('pesquisa-veiculo').addEventListener('input', filtrarVeiculos);
        
        document.getElementById('filtro-status-tarefa').addEventListener('change', filtrarViagens);
        document.getElementById('filtro-data').addEventListener('change', filtrarViagens);
        document.getElementById('pesquisa-tarefa').addEventListener('input', filtrarViagens);

        function filtrarVeiculos() {
            const tipo = document.getElementById('filtro-tipo').value;
            const status = document.getElementById('filtro-status').value;
            const pesquisa = document.getElementById('pesquisa-veiculo').value.toLowerCase();
            
            const linhas = document.querySelectorAll('#tabela-veiculos tbody tr');
            
            linhas.forEach(linha => {
                const tipoVeiculo = linha.getAttribute('data-tipo');
                const statusVeiculo = linha.getAttribute('data-status');
                const texto = linha.textContent.toLowerCase();
                
                const correspondeTipo = !tipo || tipoVeiculo === tipo;
                const correspondeStatus = !status || statusVeiculo === status;
                const correspondePesquisa = !pesquisa || texto.includes(pesquisa);
                
                if (correspondeTipo && correspondeStatus && correspondePesquisa) {
                    linha.style.display = '';
                } else {
                    linha.style.display = 'none';
                }
            });
        }

        function filtrarViagens() {
            const status = document.getElementById('filtro-status-tarefa').value;
            const data = document.getElementById('filtro-data').value;
            const pesquisa = document.getElementById('pesquisa-tarefa').value.toLowerCase();
            
            const linhas = document.querySelectorAll('#tabela-tarefas tbody tr');
            
            linhas.forEach(linha => {
                const statusViagem = linha.getAttribute('data-status');
                const dataViagem = linha.cells[1].textContent;
                const texto = linha.textContent.toLowerCase();
                
                const correspondeStatus = !status || statusViagem === status;
                const correspondeData = !data || dataViagem.includes(data);
                const correspondePesquisa = !pesquisa || texto.includes(pesquisa);
                
                if (correspondeStatus && correspondeData && correspondePesquisa) {
                    linha.style.display = '';
                } else {
                    linha.style.display = 'none';
                }
            });
        }

        // Atualizar dados a cada 5 minutos
        setInterval(() => {
            window.location.reload();
        }, 300000);
    </script>
</body>
</html>