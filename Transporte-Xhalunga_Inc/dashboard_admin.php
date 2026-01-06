<?php
session_start();
include 'database.php'; // Inclua o arquivo de conexão com o banco de dados

// Verificar se o usuário está autenticado como admin
if (!isset($_SESSION['tipo_usuario']) || $_SESSION['tipo_usuario'] !== 'admin') {
    header('Location: login.php');
    exit();
}

// Buscar dados reais do usuário do banco de dados
$usuario_id = $_SESSION['usuario_id'];
$queryUsuario = "SELECT nome, foto_perfil FROM usuarios WHERE id = $usuario_id";
$resultUsuario = mysqli_query($conn, $queryUsuario);

if ($resultUsuario && mysqli_num_rows($resultUsuario) > 0) {
    $usuario = mysqli_fetch_assoc($resultUsuario);
    $_SESSION['nome'] = $usuario['nome'];
    $_SESSION['foto_perfil'] = $usuario['foto_perfil'] ?? 'imagens/al-elmes-Ri7fRm0PRCc-unsplash.jpg';
} else {
    // Redirecionar se não encontrar dados do usuário
    header('Location: login22.php');
    exit();
}

// Código para upload da foto de perfil
$mensagem = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['foto_perfil'])) {
    $target_dir = "uploads/";
    if (!file_exists($target_dir)) {
        mkdir($target_dir, 0777, true);
    }
    
    $fileExtension = strtolower(pathinfo($_FILES["foto_perfil"]["name"], PATHINFO_EXTENSION));
    $newFileName = uniqid() . '.' . $fileExtension;
    $target_file = $target_dir . $newFileName;
    
    // Verificar se é uma imagem válida
    $check = getimagesize($_FILES["foto_perfil"]["tmp_name"]);
    if ($check !== false) {
        if (move_uploaded_file($_FILES["foto_perfil"]["tmp_name"], $target_file)) {
            $_SESSION['foto_perfil'] = $target_file;
            
            // Atualizar no banco de dados
            $updateQuery = "UPDATE usuarios SET foto_perfil = '$target_file' WHERE id = $usuario_id";
            if (mysqli_query($conn, $updateQuery)) {
                $mensagem = "Foto de perfil atualizada com sucesso!";
            } else {
                $mensagem = "Erro ao atualizar foto no banco de dados.";
            }
        } else {
            $mensagem = "Erro ao fazer upload da foto.";
        }
    } else {
        $mensagem = "O arquivo não é uma imagem válida.";
    }
}

// Código de logout
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: index.php');
    exit();
}

// Função para obter estatísticas
function getCount($conn, $query) {
    $result = $conn->query($query);
    return $result->fetch_assoc()['total'] ?? 0;
}

// Estatísticas do sistema
$num_usuarios = getCount($conn, "SELECT COUNT(*) AS total FROM usuarios");
$num_veiculos = getCount($conn, "SELECT COUNT(*) AS total FROM viaturas");
$num_veiculos_rotas = getCount($conn, "SELECT COUNT(DISTINCT viatura_id) AS total FROM tarefas WHERE rota_id IS NOT NULL");
$num_motoristas_cobradores = getCount($conn, "SELECT COUNT(*) AS total FROM usuarios WHERE tipo_usuario IN ('motorista', 'cobrador')");
$num_rotas = getCount($conn, "SELECT COUNT(*) AS total FROM rota");
$num_tarefas = getCount($conn, "SELECT COUNT(*) AS total FROM tarefas");
$num_tarefas_hoje = getCount($conn, "SELECT COUNT(*) AS total FROM tarefas WHERE data_viagem = CURDATE()");
$num_tarefas_concluidas = getCount($conn, "SELECT COUNT(*) AS total FROM tarefas WHERE status = 'Concluída'");

// Dados para o gráfico de usuários
$data_query = mysqli_query($conn, "SELECT tipo_usuario, COUNT(*) AS total FROM usuarios GROUP BY tipo_usuario");
$data = [];
while ($row = mysqli_fetch_assoc($data_query)) {
    $data[] = $row;
}

// Dados para o gráfico de status das tarefas
$tarefas_query = mysqli_query($conn, "SELECT status, COUNT(*) AS total FROM tarefas GROUP BY status");
$tarefas_data = [];
while ($row = mysqli_fetch_assoc($tarefas_query)) {
    $tarefas_data[] = $row;
}

// Últimas atividades
$atividades_query = mysqli_query($conn, "
    SELECT 'usuario' as tipo, nome, 'Cadastrou-se no sistema' as acao, data_criacao as data 
    FROM usuarios 
    ORDER BY data_criacao DESC 
    LIMIT 5
");
$atividades = [];
while ($row = mysqli_fetch_assoc($atividades_query)) {
    $atividades[] = $row;
}

// Fechar a conexão
mysqli_close($conn);
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard do Administrador - Xhalunga Transportes</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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

        .quote {
            display: block;
            font-style: italic;
            text-align: center;
            margin: 15px 0;
            padding: 10px;
            background-color: rgba(255, 255, 255, 0.2);
            border-radius: var(--radius);
            color: rgba(255, 255, 255, 0.9);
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

        /* Profile Section */
        .profile-container {
            background-color: var(--white);
            border-radius: var(--radius);
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: var(--shadow);
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .profile-img-large {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid var(--primary-blue);
        }

        .profile-info {
            flex: 1;
        }

        .profile-info h3 {
            color: var(--primary-blue);
            margin-bottom: 10px;
        }

        .file-upload {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .file-upload-label {
            display: inline-block;
            padding: 10px 20px;
            background-color: var(--primary-blue);
            color: white;
            border-radius: var(--radius);
            cursor: pointer;
            transition: var(--transition);
            text-align: center;
        }

        .file-upload-label:hover {
            background-color: var(--secondary-blue);
        }

        /* Charts Container */
        .charts-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(500px, 1fr));
            gap: 20px;
            margin-bottom: 25px;
        }

        .chart-box {
            background-color: var(--white);
            border-radius: var(--radius);
            padding: 25px;
            box-shadow: var(--shadow);
        }

        .chart-box h3 {
            color: var(--primary-blue);
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--light-blue);
        }

        /* Activities Container */
        .activities-container {
            background-color: var(--white);
            border-radius: var(--radius);
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: var(--shadow);
        }

        .activities-container h3 {
            color: var(--primary-blue);
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--light-blue);
        }

        .activity-item {
            display: flex;
            align-items: center;
            padding: 15px;
            border-bottom: 1px solid var(--light-gray);
        }

        .activity-item:last-child {
            border-bottom: none;
        }

        .activity-icon {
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

        .activity-content {
            flex: 1;
        }

        .activity-content p {
            margin: 0;
        }

        .activity-time {
            color: var(--dark-gray);
            font-size: 0.85rem;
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

        .btn-sm {
            padding: 6px 12px;
            font-size: 0.8rem;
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
            
            .charts-container {
                grid-template-columns: 1fr;
            }
            
            .profile-container {
                flex-direction: column;
                text-align: center;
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
        }
    </style>
</head>
<body>
    <header class="top-bar">
        <h1><i class="fas fa-building"></i> Xhalunga Transportes</h1>
        <div class="user-info">
            <img src="<?php echo htmlspecialchars($_SESSION['foto_perfil']); ?>" alt="Foto do Usuário" class="profile-img-small">
            <span>Bem-vindo, <?php echo htmlspecialchars($_SESSION['nome']); ?></span>
            <a href="?logout=true"><i class="fas fa-sign-out-alt"></i> Sair</a>
        </div>
    </header>
    
    <div class="main-container">
        <aside class="sidebar">
            <ul>
                <li><a href="proprietario_dashboardExp.php" class="active"><i class="fas fa-tachometer-alt"></i> Visão Geral</a></li>
                <li><a href="painel_administrativo2.php"><i class="fas fa-cogs"></i> Painel Administrativo</a></li>
                <li><a href="admin_usuarios.php"><i class="fas fa-users"></i> Administrar Utilizadores</a></li>
                <li><a href="manage_vehicles.php"><i class="fas fa-bus"></i> Administrar Veículos</a></li>
                <li><a href="api_rota2.php"><i class="fas fa-route"></i> API de Rotas</a></li>
                <li><a href="relatorio_fatura4.php"><i class="fas fa-file-invoice-dollar"></i> Relatório de Faturamento</a></li>
                <li><a href="admin_visualizar.php"><i class="fas fa-eye"></i> Visualizar</a></li>
                <li><a href="proprietario_dashboardExp.php"><i class="fas fa-tasks"></i> Minhas Tarefas e Viaturas</a></li>
                <li><a href="listar_notificacoes.php"><i class="fas fa-bell"></i> Notificações</a></li>
                <li><a href="adminFinalizar.php"><i class="fas fa-check-circle"></i> Finalizar o Cadastro</a></li>
                <li><a href="admin_perfil.php"><i class="fas fa-user"></i> Meu Perfil</a></li>
                <li><a href="admin_rotas.php"><i class="fas fa-map-marked-alt"></i> Visualizar Rotas</a></li>
            </ul>
        </aside>
        
        <main class="content">
            <section class="welcome-section">
                <h2>Dashboard do Administrador</h2>
                <h6>Gerencie todo o sistema de transporte da Xhalunga</h6>
                <span class="quote">"O sucesso é a soma de pequenos esforços repetidos dia após dia"</span>
            </section>
            
            <!-- Alertas -->
            <?php if (!empty($mensagem)): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> <?php echo $mensagem; ?>
                </div>
            <?php endif; ?>
            
            <!-- Profile Section -->
            <div class="profile-container">
                <img src="<?php echo htmlspecialchars($_SESSION['foto_perfil']); ?>" alt="Foto do Usuário" class="profile-img-large">
                
                <div class="profile-info">
                    <h3><?php echo htmlspecialchars($_SESSION['nome']); ?></h3>
                    <p>Administrador do Sistema</p>
                    <p>Bem-vindo ao painel de controle da Xhalunga Transportes</p>
                </div>
                
                <div class="file-upload">
                    <form action="" method="post" enctype="multipart/form-data">
                        <label for="foto_perfil" class="file-upload-label">
                            <i class="fas fa-camera"></i> Alterar Foto
                        </label>
                        <input type="file" name="foto_perfil" id="foto_perfil" accept="image/*" style="display: none;" onchange="this.form.submit()">
                    </form>
                </div>
            </div>
            
            <!-- Cards de Estatísticas -->
            <div class="cards-container">
                <div class="card">
                    <h3><i class="fas fa-users"></i> Usuários Cadastrados</h3>
                    <div class="stats-number"><?php echo $num_usuarios; ?></div>
                    <div class="stats-label">Total no sistema</div>
                </div>
                
                <div class="card">
                    <h3><i class="fas fa-bus"></i> Veículos Cadastrados</h3>
                    <div class="stats-number"><?php echo $num_veiculos; ?></div>
                    <div class="stats-label">Frota disponível</div>
                </div>
                
                <div class="card">
                    <h3><i class="fas fa-route"></i> Veículos com Rotas</h3>
                    <div class="stats-number"><?php echo $num_veiculos_rotas; ?></div>
                    <div class="stats-label">Em operação</div>
                </div>
                
                <div class="card">
                    <h3><i class="fas fa-user-tie"></i> Motoristas/Cobradores</h3>
                    <div class="stats-number"><?php echo $num_motoristas_cobradores; ?></div>
                    <div class="stats-label">Equipe ativa</div>
                </div>
                
                <div class="card">
                    <h3><i class="fas fa-map-marked"></i> Rotas Cadastradas</h3>
                    <div class="stats-number"><?php echo $num_rotas; ?></div>
                    <div class="stats-label">Total de rotas</div>
                </div>
                
                <div class="card">
                    <h3><i class="fas fa-tasks"></i> Tarefas Agendadas</h3>
                    <div class="stats-number"><?php echo $num_tarefas; ?></div>
                    <div class="stats-label">Total de viagens</div>
                </div>
                
                <div class="card">
                    <h3><i class="fas fa-calendar-day"></i> Tarefas para Hoje</h3>
                    <div class="stats-number"><?php echo $num_tarefas_hoje; ?></div>
                    <div class="stats-label">Viagens de hoje</div>
                </div>
                
                <div class="card">
                    <h3><i class="fas fa-check-circle"></i> Tarefas Concluídas</h3>
                    <div class="stats-number"><?php echo $num_tarefas_concluidas; ?></div>
                    <div class="stats-label">Viagens finalizadas</div>
                </div>
            </div>
            
            <!-- Charts Section -->
            <div class="charts-container">
                <div class="chart-box">
                    <h3><i class="fas fa-chart-bar"></i> Distribuição de Utilizadores</h3>
                    <canvas id="relatorioUsuarios"></canvas>
                </div>
                
                <div class="chart-box">
                    <h3><i class="fas fa-chart-pie"></i> Status das Tarefas</h3>
                    <canvas id="relatorioTarefas"></canvas>
                </div>
            </div>
            
            <!-- Últimas Atividades -->
            <div class="activities-container">
                <h3><i class="fas fa-history"></i> Últimas Atividades</h3>
                
                <?php if (!empty($atividades)): ?>
                    <?php foreach ($atividades as $atividade): ?>
                        <div class="activity-item">
                            <div class="activity-icon">
                                <i class="fas fa-user-plus"></i>
                            </div>
                            <div class="activity-content">
                                <p><strong><?php echo $atividade['nome']; ?></strong> <?php echo $atividade['acao']; ?></p>
                                <span class="activity-time"><?php echo date('d/m/Y H:i', strtotime($atividade['data'])); ?></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p>Nenhuma atividade recente.</p>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <script>
        // Gráfico de distribuição de usuários
        const data = <?php echo json_encode($data); ?>;
        const categorias = data.map(item => item.tipo_usuario);
        const totais = data.map(item => item.total);

        new Chart(document.getElementById('relatorioUsuarios'), {
            type: 'bar',
            data: {
                labels: categorias,
                datasets: [{
                    label: 'Número de Utilizadores',
                    data: totais,
                    backgroundColor: ['#ff6384', '#36a2eb', '#ffcd56', '#4bc0c0', '#9966ff', '#ff9f40'],
                    borderColor: '#fff',
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true
                    }
                },
                plugins: {
                    legend: {
                        display: true,
                        position: 'top'
                    }
                }
            }
        });

        // Gráfico de status das tarefas
        const tarefasData = <?php echo json_encode($tarefas_data); ?>;
        const statusLabels = tarefasData.map(item => item.status);
        const statusTotais = tarefasData.map(item => item.total);

        new Chart(document.getElementById('relatorioTarefas'), {
            type: 'doughnut',
            data: {
                labels: statusLabels,
                datasets: [{
                    data: statusTotais,
                    backgroundColor: ['#36a2eb', '#ffcd56', '#4bc0c0', '#ff6384', '#9966ff'],
                    borderColor: '#fff',
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });

        // Preview da imagem antes do upload
        document.getElementById('foto_perfil').addEventListener('change', function(event) {
            const file = event.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    document.querySelector('.profile-img-large').src = e.target.result;
                    document.querySelector('.profile-img-small').src = e.target.result;
                };
                reader.readAsDataURL(file);
            }
        });
    </script>
</body>
</html>