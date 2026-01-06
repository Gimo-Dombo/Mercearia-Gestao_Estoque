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

// Buscar estatísticas do sistema
$estatisticas = [];
$estatisticas['total_usuarios'] = $conn->query("SELECT COUNT(*) as total FROM usuarios")->fetch_assoc()['total'];
$estatisticas['total_motoristas'] = $conn->query("SELECT COUNT(*) as total FROM usuarios WHERE tipo_usuario = 'motorista'")->fetch_assoc()['total'];
$estatisticas['total_cobradores'] = $conn->query("SELECT COUNT(*) as total FROM usuarios WHERE tipo_usuario = 'cobrador'")->fetch_assoc()['total'];
$estatisticas['total_passageiros'] = $conn->query("SELECT COUNT(*) as total FROM usuarios WHERE tipo_usuario = 'passageiro'")->fetch_assoc()['total'];
$estatisticas['total_viaturas'] = $conn->query("SELECT COUNT(*) as total FROM viaturas")->fetch_assoc()['total'];
$estatisticas['total_rotas'] = $conn->query("SELECT COUNT(*) as total FROM rota")->fetch_assoc()['total'];
$estatisticas['total_tarefas'] = $conn->query("SELECT COUNT(*) as total FROM tarefas")->fetch_assoc()['total'];
$estatisticas['tarefas_hoje'] = $conn->query("SELECT COUNT(*) as total FROM tarefas WHERE data_viagem = CURDATE()")->fetch_assoc()['total'];
$estatisticas['tarefas_concluidas'] = $conn->query("SELECT COUNT(*) as total FROM tarefas WHERE status = 'Concluída'")->fetch_assoc()['total'];

// Buscar últimas atividades
$ultimas_atividades = $conn->query("
    SELECT 'usuario' as tipo, nome, 'Cadastrou-se no sistema' as acao, data_criacao as data 
    FROM usuarios 
    ORDER BY data_criacao DESC 
    LIMIT 5
")->fetch_all(MYSQLI_ASSOC);

// Buscar viaturas recentes
$viaturas_recentes = $conn->query("
    SELECT v.*, u.nome as proprietario 
    FROM viaturas v 
    LEFT JOIN usuarios u ON v.proprietario_id = u.id 
    ORDER BY v.data_criacao DESC 
    LIMIT 5
")->fetch_all(MYSQLI_ASSOC);

// Buscar tarefas pendentes
$tarefas_pendentes = $conn->query("
    SELECT t.*, v.matricula, r.ponto_partida, r.ponto_destino, u.nome as motorista 
    FROM tarefas t 
    JOIN viaturas v ON t.viatura_id = v.id 
    JOIN rota r ON t.rota_id = r.id 
    JOIN usuarios u ON t.usuario_id = u.id 
    WHERE t.status = 'Pendente' 
    ORDER BY t.data_viagem, t.hora_inicio 
    LIMIT 5
")->fetch_all(MYSQLI_ASSOC);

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
    <title>Painel Administrativo - Xhalunga Transportes</title>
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

        /* Seções de Conteúdo */
        .content-section {
            background-color: var(--white);
            border-radius: var(--radius);
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: var(--shadow);
        }

        .content-section h3 {
            color: var(--primary-blue);
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--light-blue);
        }

        /* Tabelas */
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

        /* Lista de Atividades */
        .atividades-list {
            list-style: none;
        }

        .atividade-item {
            display: flex;
            align-items: center;
            padding: 15px;
            border-bottom: 1px solid var(--light-gray);
        }

        .atividade-item:last-child {
            border-bottom: none;
        }

        .atividade-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background-color: var(--light-blue);
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 15px;
            color: var(--primary-blue);
        }

        .atividade-content {
            flex: 1;
        }

        .atividade-content p {
            margin: 0;
        }

        .atividade-time {
            color: var(--dark-gray);
            font-size: 0.85rem;
        }

        /* Badges */
        .badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 500;
        }

        .badge-success {
            background-color: rgba(40, 167, 69, 0.2);
            color: var(--success);
        }

        .badge-warning {
            background-color: rgba(255, 193, 7, 0.2);
            color: var(--warning);
        }

        .badge-info {
            background-color: rgba(23, 162, 184, 0.2);
            color: var(--info);
        }

        /* Botões de Ação Rápida */
        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 25px;
        }

        .action-btn {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 20px;
            background-color: var(--white);
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            transition: var(--transition);
            text-decoration: none;
            color: var(--dark-gray);
            text-align: center;
        }

        .action-btn:hover {
            transform: translateY(-5px);
            box-shadow: 0 6px 12px rgba(0, 0, 0, 0.15);
            color: var(--primary-blue);
        }

        .action-icon {
            font-size: 2rem;
            margin-bottom: 10px;
            color: var(--primary-blue);
        }

        .action-text {
            font-weight: 500;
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
            
            .quick-actions {
                grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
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
            
            .cards-container {
                grid-template-columns: 1fr;
            }
            
            table {
                font-size: 0.85rem;
            }
            
            th, td {
                padding: 10px;
            }
            
            .quick-actions {
                grid-template-columns: 1fr 1fr;
            }
        }
    </style>
</head>
<body>
    <header class="top-bar">
        <h1><i class="fas fa-cogs"></i> Xhalunga Transportes</h1>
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
                <li><a href="painel_administrativo.php" class="active"><i class="fas fa-cogs"></i> Painel Administrativo</a></li>
                <li><a href="admin_usuarios.php"><i class="fas fa-users"></i> Administrar Utilizadores</a></li>
                <li><a href="manage_vehicles.php"><i class="fas fa-bus"></i> Gerir Viaturas</a></li>
                <li><a href="api_rota2.php"><i class="fas fa-route"></i> Administrar Rotas</a></li>
                <li><a href="relatorio_fatura4.php"><i class="fas fa-file-invoice-dollar"></i> Relatórios</a></li>
                <li><a href="admin_visualizar.php"><i class="fas fa-eye"></i> Visualizar</a></li>
                <li><a href="listar_notificacoes.php"><i class="fas fa-bell"></i> Notificações</a></li>
                <li><a href="admin_perfil.php"><i class="fas fa-user"></i> Meu Perfil</a></li>
            </ul>
        </aside>
        
        <main class="content">
            <section class="welcome-section">
                <h2>Painel Administrativo</h2>
                <h6>Gerencie todo o sistema de transporte da Xhalunga</h6>
            </section>
            
            <!-- Ações Rápidas -->
            <div class="quick-actions">
                <a href="admin_usuarios.php" class="action-btn">
                    <div class="action-icon"><i class="fas fa-user-plus"></i></div>
                    <div class="action-text">Adicionar Usuário</div>
                </a>
                
                <a href="manage_vehicles.php" class="action-btn">
                    <div class="action-icon"><i class="fas fa-bus"></i></div>
                    <div class="action-text">Cadastrar Viatura</div>
                </a>
                
                <a href="api_rota2.php" class="action-btn">
                    <div class="action-icon"><i class="fas fa-route"></i></div>
                    <div class="action-text">Criar Rota</div>
                </a>
                
                <a href="relatorio_fatura4.php" class="action-btn">
                    <div class="action-icon"><i class="fas fa-chart-bar"></i></div>
                    <div class="action-text">Ver Relatórios</div>
                </a>
            </div>
            
            <!-- Cards de Estatísticas -->
            <div class="cards-container">
                <div class="card">
                    <h3><i class="fas fa-users"></i> Total de Usuários</h3>
                    <div class="stats-number"><?php echo $estatisticas['total_usuarios']; ?></div>
                    <div class="stats-label">Usuários cadastrados</div>
                </div>
                
                <div class="card">
                    <h3><i class="fas fa-user-tie"></i> Motoristas</h3>
                    <div class="stats-number"><?php echo $estatisticas['total_motoristas']; ?></div>
                    <div class="stats-label">Motoristas ativos</div>
                </div>
                
                <div class="card">
                    <h3><i class="fas fa-user-check"></i> Cobradores</h3>
                    <div class="stats-number"><?php echo $estatisticas['total_cobradores']; ?></div>
                    <div class="stats-label">Cobradores ativos</div>
                </div>
                
                <div class="card">
                    <h3><i class="fas fa-user-friends"></i> Passageiros</h3>
                    <div class="stats-number"><?php echo $estatisticas['total_passageiros']; ?></div>
                    <div class="stats-label">Passageiros cadastrados</div>
                </div>
                
                <div class="card">
                    <h3><i class="fas fa-bus"></i> Viaturas</h3>
                    <div class="stats-number"><?php echo $estatisticas['total_viaturas']; ?></div>
                    <div class="stats-label">Frota disponível</div>
                </div>
                
                <div class="card">
                    <h3><i class="fas fa-route"></i> Rotas</h3>
                    <div class="stats-number"><?php echo $estatisticas['total_rotas']; ?></div>
                    <div class="stats-label">Rotas cadastradas</div>
                </div>
                
                <div class="card">
                    <h3><i class="fas fa-tasks"></i> Tarefas</h3>
                    <div class="stats-number"><?php echo $estatisticas['total_tarefas']; ?></div>
                    <div class="stats-label">Total de tarefas</div>
                </div>
                
                <div class="card">
                    <h3><i class="fas fa-calendar-day"></i> Tarefas Hoje</h3>
                    <div class="stats-number"><?php echo $estatisticas['tarefas_hoje']; ?></div>
                    <div class="stats-label">Para hoje</div>
                </div>
            </div>
            
            <!-- Últimas Atividades -->
            <div class="content-section">
                <h3><i class="fas fa-history"></i> Últimas Atividades</h3>
                <ul class="atividades-list">
                    <?php if (!empty($ultimas_atividades)): ?>
                        <?php foreach ($ultimas_atividades as $atividade): ?>
                            <li class="atividade-item">
                                <div class="atividade-icon">
                                    <i class="fas fa-user-plus"></i>
                                </div>
                                <div class="atividade-content">
                                    <p><strong><?php echo htmlspecialchars($atividade['nome']); ?></strong> <?php echo $atividade['acao']; ?></p>
                                    <span class="atividade-time"><?php echo date('d/m/Y H:i', strtotime($atividade['data'])); ?></span>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <li class="atividade-item">
                            <div class="atividade-content">
                                <p>Nenhuma atividade recente.</p>
                            </div>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
            
            <!-- Viaturas Recentes -->
            <div class="content-section">
                <h3><i class="fas fa-bus"></i> Viaturas Recentes</h3>
                <div class="tabela-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Matrícula</th>
                                <th>Modelo</th>
                                <th>Tipo</th>
                                <th>Proprietário</th>
                                <th>Capacidade</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($viaturas_recentes)): ?>
                                <?php foreach ($viaturas_recentes as $viatura): ?>
                                    <tr>
                                        <td><strong><?php echo htmlspecialchars($viatura['matricula']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($viatura['modelo']); ?></td>
                                        <td><?php echo htmlspecialchars($viatura['tipo_veiculo']); ?></td>
                                        <td><?php echo htmlspecialchars($viatura['proprietario']); ?></td>
                                        <td><?php echo htmlspecialchars($viatura['capacidade']); ?> lugares</td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" style="text-align: center;">Nenhuma viatura cadastrada.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
            <!-- Tarefas Pendentes -->
            <div class="content-section">
                <h3><i class="fas fa-clock"></i> Tarefas Pendentes</h3>
                <div class="tabela-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Rota</th>
                                <th>Viatura</th>
                                <th>Motorista</th>
                                <th>Data</th>
                                <th>Horário</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($tarefas_pendentes)): ?>
                                <?php foreach ($tarefas_pendentes as $tarefa): ?>
                                    <tr>
                                        <td>
                                            <div><strong><?php echo htmlspecialchars($tarefa['ponto_partida']); ?></strong></div>
                                            <div>→ <?php echo htmlspecialchars($tarefa['ponto_destino']); ?></div>
                                        </td>
                                        <td><?php echo htmlspecialchars($tarefa['matricula']); ?></td>
                                        <td><?php echo htmlspecialchars($tarefa['motorista']); ?></td>
                                        <td><?php echo date('d/m/Y', strtotime($tarefa['data_viagem'])); ?></td>
                                        <td>
                                            <div><?php echo substr($tarefa['hora_inicio'], 0, 5); ?></div>
                                            <div>às <?php echo substr($tarefa['hora_fim'], 0, 5); ?></div>
                                        </td>
                                        <td>
                                            <span class="badge badge-warning">Pendente</span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" style="text-align: center;">Nenhuma tarefa pendente.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    <script>
        // Função para atualizar as estatísticas a cada 5 minutos
        function atualizarEstatisticas() {
            setTimeout(function() {
                window.location.reload();
            }, 300000); // 5 minutos
        }
        
        // Iniciar a atualização automática
        document.addEventListener('DOMContentLoaded', function() {
            atualizarEstatisticas();
        });
    </script>
</body>
</html>