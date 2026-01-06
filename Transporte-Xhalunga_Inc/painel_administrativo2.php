<?php
session_start();
include 'database.php';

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

// Código de logout
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: index.php');
    exit();
}

// Processar remoção de usuário
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['remover_usuario'])) {
    $user_id = intval($_POST['user_id']);
    
    // Verificar se o usuário não está tentando se remover
    if ($user_id != $usuario_id) {
        $deleteQuery = "DELETE FROM usuarios WHERE id = $user_id";
        if (mysqli_query($conn, $deleteQuery)) {
            $mensagem = "Usuário removido com sucesso!";
            
            // Registrar atividade
            $atividade = "Removeu o usuário ID: $user_id";
            $registrarAtividade = "INSERT INTO atividades (usuario_id, atividade) VALUES ($usuario_id, '$atividade')";
            mysqli_query($conn, $registrarAtividade);
        } else {
            $mensagem = "Erro ao remover usuário: " . mysqli_error($conn);
        }
    } else {
        $mensagem = "Você não pode remover a si mesmo!";
    }
}

// Processar edição de usuário
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['editar_usuario'])) {
    $user_id = intval($_POST['user_id']);
    $nome = mysqli_real_escape_string($conn, $_POST['nome']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $tipo_usuario = mysqli_real_escape_string($conn, $_POST['tipo_usuario']);
    
    $updateQuery = "UPDATE usuarios SET nome = '$nome', email = '$email', tipo_usuario = '$tipo_usuario' WHERE id = $user_id";
    
    if (mysqli_query($conn, $updateQuery)) {
        $mensagem = "Usuário atualizado com sucesso!";
        
        // Registrar atividade
        $atividade = "Editou o usuário: $nome";
        $registrarAtividade = "INSERT INTO atividades (usuario_id, atividade) VALUES ($usuario_id, '$atividade')";
        mysqli_query($conn, $registrarAtividade);
    } else {
        $mensagem = "Erro ao atualizar usuário: " . mysqli_error($conn);
    }
}

// Buscar estatísticas do sistema
$num_usuarios = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM usuarios"))['total'];
$num_motoristas = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM usuarios WHERE tipo_usuario = 'motorista'"))['total'];
$num_cobradores = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM usuarios WHERE tipo_usuario = 'cobrador'"))['total'];
$num_passageiros = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM usuarios WHERE tipo_usuario = 'passageiro'"))['total'];
$num_viaturas = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM viaturas"))['total'];
$num_rotas = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM rota"))['total'];
$num_tarefas = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM tarefas"))['total'];
$num_tarefas_hoje = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM tarefas WHERE data_viagem = CURDATE()"))['total'];

// Buscar últimas atividades
$queryAtividades = "
    SELECT a.*, u.nome as usuario_nome 
    FROM atividades a 
    JOIN usuarios u ON a.usuario_id = u.id 
    ORDER BY a.data_atividade DESC 
    LIMIT 10
";
$resultAtividades = mysqli_query($conn, $queryAtividades);
$atividades = $resultAtividades ? mysqli_fetch_all($resultAtividades, MYSQLI_ASSOC) : [];
?>

<!DOCTYPE html>
<html lang="pt-BR">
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

        .foto-perfil {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid var(--medium-gray);
        }

        /* Badges de Status */
        .badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 500;
        }

        .badge-admin {
            background-color: rgba(220, 53, 69, 0.2);
            color: var(--danger);
        }

        .badge-motorista {
            background-color: rgba(40, 167, 69, 0.2);
            color: var(--success);
        }

        .badge-cobrador {
            background-color: rgba(23, 162, 184, 0.2);
            color: var(--info);
        }

        .badge-passageiro {
            background-color: rgba(255, 193, 7, 0.2);
            color: var(--warning);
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

        /* Formulários */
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
            
            .cards-container {
                grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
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
        }
    </style>
</head>
<body>
    <header class="top-bar">
        <h1><i class="fas fa-cogs"></i> Xhalunga Transportes</h1>
        <div class="user-info">
            <img src="<?php echo htmlspecialchars($_SESSION['foto_perfil']); ?>" alt="Foto do Usuário" class="profile-img-small">
            <span>Bem-vindo, <?php echo htmlspecialchars($_SESSION['nome']); ?></span>
            <a href="?logout=true"><i class="fas fa-sign-out-alt"></i> Sair</a>
        </div>
    </header>
    
    <div class="main-container">
        <aside class="sidebar">
            <ul>
                <li><a href="proprietario_dashboardExp.php"><i class="fas fa-tachometer-alt"></i> Visão Geral</a></li>
                <li><a href="painel_administrativo.php" class="active"><i class="fas fa-cogs"></i> Painel Administrativo</a></li>
                <li><a href="admin_usuarios.php"><i class="fas fa-users"></i> Administrar Utilizadores</a></li>
                <li><a href="manage_vehicles.php"><i class="fas fa-bus"></i> Administrar Veículos</a></li>
                <li><a href="api_rota2.php"><i class="fas fa-route"></i> API de Rotas</a></li>
                <li><a href="relatorio_fatura4.php"><i class="fas fa-file-invoice-dollar"></i> Relatório de Faturamento</a></li>
                <li><a href="admin_visualizar.php"><i class="fas fa-eye"></i> Visualizar</a></li>
                <li><a href="listar_notificacoes.php"><i class="fas fa-bell"></i> Notificações</a></li>
                <li><a href="admin_perfil.php"><i class="fas fa-user"></i> Meu Perfil</a></li>
                <li><a href="admin_rotas.php"><i class="fas fa-map-marked-alt"></i> Visualizar Rotas</a></li>
            </ul>
        </aside>
        
        <main class="content">
            <section class="welcome-section">
                <h2>Painel Administrativo</h2>
                <h6>Gerencie todos os aspectos do sistema de transporte</h6>
            </section>
            
            <!-- Alertas -->
            <?php if (!empty($mensagem)): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> <?php echo $mensagem; ?>
                </div>
            <?php endif; ?>
            
            <!-- Cards de Estatísticas -->
            <div class="cards-container">
                <div class="card">
                    <h3><i class="fas fa-users"></i> Total de Usuários</h3>
                    <div class="stats-number"><?php echo $num_usuarios; ?></div>
                    <div class="stats-label">Usuários cadastrados</div>
                </div>
                
                <div class="card">
                    <h3><i class="fas fa-user-tie"></i> Motoristas</h3>
                    <div class="stats-number"><?php echo $num_motoristas; ?></div>
                    <div class="stats-label">Motoristas ativos</div>
                </div>
                
                <div class="card">
                    <h3><i class="fas fa-user-check"></i> Cobradores</h3>
                    <div class="stats-number"><?php echo $num_cobradores; ?></div>
                    <div class="stats-label">Cobradores ativos</div>
                </div>
                
                <div class="card">
                    <h3><i class="fas fa-user-friends"></i> Passageiros</h3>
                    <div class="stats-number"><?php echo $num_passageiros; ?></div>
                    <div class="stats-label">Passageiros cadastrados</div>
                </div>
                
                <div class="card">
                    <h3><i class="fas fa-bus"></i> Veículos</h3>
                    <div class="stats-number"><?php echo $num_viaturas; ?></div>
                    <div class="stats-label">Frota disponível</div>
                </div>
                
                <div class="card">
                    <h3><i class="fas fa-route"></i> Rotas</h3>
                    <div class="stats-number"><?php echo $num_rotas; ?></div>
                    <div class="stats-label">Rotas cadastradas</div>
                </div>
                
                <div class="card">
                    <h3><i class="fas fa-tasks"></i> Tarefas</h3>
                    <div class="stats-number"><?php echo $num_tarefas; ?></div>
                    <div class="stats-label">Total de tarefas</div>
                </div>
                
                <div class="card">
                    <h3><i class="fas fa-calendar-day"></i> Tarefas Hoje</h3>
                    <div class="stats-number"><?php echo $num_tarefas_hoje; ?></div>
                    <div class="stats-label">Para hoje</div>
                </div>
            </div>
            
            <!-- Tabs -->
            <div class="tabs">
                <button class="tab active" onclick="openTab(event, 'usuarios')">Usuários</button>
                <button class="tab" onclick="openTab(event, 'atividades')">Atividades</button>
                <button class="tab" onclick="openTab(event, 'adicionar')">Adicionar Usuário</button>
            </div>
            
            <!-- Tab: Usuários -->
            <div id="usuarios" class="tab-content active">
                <div class="tabela-container">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Foto</th>
                                <th>Nome</th>
                                <th>Email</th>
                                <th>Tipo</th>
                                <th>Data Registro</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $queryUsuarios = "SELECT * FROM usuarios ORDER BY tipo_usuario, nome";
                            $resultUsuarios = mysqli_query($conn, $queryUsuarios);
                            
                            if ($resultUsuarios && mysqli_num_rows($resultUsuarios) > 0):
                                while ($usuario = mysqli_fetch_assoc($resultUsuarios)):
                            ?>
                                <tr>
                                    <td><?php echo $usuario['id']; ?></td>
                                    <td>
                                        <img src="<?php echo htmlspecialchars($usuario['foto_perfil']); ?>" alt="Foto de Perfil" class="foto-perfil">
                                    </td>
                                    <td><?php echo htmlspecialchars($usuario['nome']); ?></td>
                                    <td><?php echo htmlspecialchars($usuario['email']); ?></td>
                                    <td>
                                        <span class="badge badge-<?php echo $usuario['tipo_usuario']; ?>">
                                            <?php echo ucfirst($usuario['tipo_usuario']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('d/m/Y', strtotime($usuario['data_criacao'])); ?></td>
                                    <td>
                                        <button class="btn btn-warning btn-sm" onclick="editarUsuario(<?php echo $usuario['id']; ?>)">
                                            <i class="fas fa-edit"></i> Editar
                                        </button>
                                        <?php if ($usuario['id'] != $usuario_id): ?>
                                            <button class="btn btn-danger btn-sm" onclick="confirmarRemocao(<?php echo $usuario['id']; ?>, '<?php echo htmlspecialchars($usuario['nome']); ?>')">
                                                <i class="fas fa-trash"></i> Remover
                                            </button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php
                                endwhile;
                            else:
                            ?>
                                <tr>
                                    <td colspan="7" style="text-align: center;">Nenhum usuário cadastrado.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
            <!-- Tab: Atividades -->
            <div id="atividades" class="tab-content">
                <div class="tabela-container">
                    <table>
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Usuário</th>
                                <th>Atividade</th>
                                <th>Data</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($atividades)): ?>
                                <?php foreach ($atividades as $index => $atividade): ?>
                                    <tr>
                                        <td><?php echo $index + 1; ?></td>
                                        <td><?php echo htmlspecialchars($atividade['usuario_nome']); ?></td>
                                        <td><?php echo htmlspecialchars($atividade['atividade'] ?? ''); ?></td>
                                        <td><?php echo date('d/m/Y H:i', strtotime($atividade['data_atividade'] ?? '')); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="4" style="text-align: center;">Nenhuma atividade registrada.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
            <!-- Tab: Adicionar Usuário -->
            <div id="adicionar" class="tab-content">
                <div class="form-container">
                    <h3><i class="fas fa-user-plus"></i> Adicionar Novo Usuário</h3>
                    <form action="admin_adicionar_usuario.php" method="POST">
                        <div class="form-group">
                            <label for="nome">Nome Completo</label>
                            <input type="text" name="nome" id="nome" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="email">Email</label>
                            <input type="email" name="email" id="email" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="senha">Senha</label>
                            <input type="password" name="senha" id="senha" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="tipo_usuario">Tipo de Usuário</label>
                            <select name="tipo_usuario" id="tipo_usuario" required>
                                <option value="">Selecione o tipo</option>
                                <option value="admin">Administrador</option>
                                <option value="motorista">Motorista</option>
                                <option value="cobrador">Cobrador</option>
                                <option value="passageiro">Passageiro</option>
                            </select>
                        </div>
                        
                        <button type="submit" class="btn btn-success">
                            <i class="fas fa-save"></i> Adicionar Usuário
                        </button>
                    </form>
                </div>
            </div>
        </main>
    </div>

    <!-- Modal de Edição -->
    <div id="modal-editar" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-edit"></i> Editar Usuário</h3>
                <button class="modal-close" onclick="fecharModal()">&times;</button>
            </div>
            <form id="form-editar" method="POST" action="">
                <input type="hidden" name="user_id" id="editar_user_id">
                <input type="hidden" name="editar_usuario" value="1">
                
                <div class="form-group">
                    <label for="editar_nome">Nome Completo</label>
                    <input type="text" name="nome" id="editar_nome" required>
                </div>
                
                <div class="form-group">
                    <label for="editar_email">Email</label>
                    <input type="email" name="email" id="editar_email" required>
                </div>
                
                <div class="form-group">
                    <label for="editar_tipo_usuario">Tipo de Usuário</label>
                    <select name="tipo_usuario" id="editar_tipo_usuario" required>
                        <option value="admin">Administrador</option>
                        <option value="motorista">Motorista</option>
                        <option value="cobrador">Cobrador</option>
                        <option value="passageiro">Passageiro</option>
                    </select>
                </div>
                
                <button type="submit" class="btn btn-success">
                    <i class="fas fa-save"></i> Salvar Alterações
                </button>
            </form>
        </div>
    </div>

    <!-- Formulário de Remoção (oculto) -->
    <form id="form-remover" method="POST" action="" style="display: none;">
        <input type="hidden" name="user_id" id="remover_user_id">
        <input type="hidden" name="remover_usuario" value="1">
    </form>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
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

        // Função para editar usuário
        function editarUsuario(userId) {
            // Buscar dados do usuário via AJAX
            fetch(`obter_usuario.php?id=${userId}`)
                .then(response => response.json())
                .then(usuario => {
                    document.getElementById('editar_user_id').value = usuario.id;
                    document.getElementById('editar_nome').value = usuario.nome;
                    document.getElementById('editar_email').value = usuario.email;
                    document.getElementById('editar_tipo_usuario').value = usuario.tipo_usuario;
                    
                    document.getElementById('modal-editar').style.display = 'flex';
                })
                .catch(error => {
                    console.error('Erro ao carregar dados do usuário:', error);
                    alert('Erro ao carregar dados do usuário. Tente novamente.');
                });
        }

        // Função para confirmar remoção
        function confirmarRemocao(userId, userName) {
            if (confirm(`Tem certeza que deseja remover o usuário "${userName}"?`)) {
                document.getElementById('remover_user_id').value = userId;
                document.getElementById('form-remover').submit();
            }
        }

        // Funções para o modal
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
    </script>
</body>
</html>