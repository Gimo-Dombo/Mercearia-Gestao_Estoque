<?php 
session_start();
include('database.php');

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
    header('Location: login.php');
    exit();
}

// Sincronizar cobradores da tabela usuarios para cobradores
$mensagem = '';
if (isset($_POST['sincronizar_cobradores'])) {
    $sql = "SELECT id AS usuario_id, nome, foto_perfil, rota_id FROM usuarios WHERE tipo_usuario = 'cobrador'";
    $result = mysqli_query($conn, $sql);

    if ($result && mysqli_num_rows($result) > 0) {
        while ($row = mysqli_fetch_assoc($result)) {
            $usuario_id = $row['usuario_id'];
            $nome = $row['nome'];
            $foto = $row['foto_perfil'];
            $rota_id = $row['rota_id'] ?? NULL;

            // Verifica se o cobrador já existe na tabela cobradores
            $check = "SELECT id FROM cobradores WHERE usuario_id = '$usuario_id'";
            $checkResult = mysqli_query($conn, $check);

            if (mysqli_num_rows($checkResult) == 0) {
                $insert = "INSERT INTO cobradores (nome, foto_perfil, rota_id, usuario_id)
                           VALUES ('$nome', '$foto', '$rota_id', '$usuario_id')";

                if (mysqli_query($conn, $insert)) {
                    $mensagem .= "Cobrador '$nome' sincronizado com sucesso.<br>";
                } else {
                    $mensagem .= "Erro ao inserir cobrador '$nome': " . mysqli_error($conn) . "<br>";
                }
            } else {
                $mensagem .= "Cobrador '$nome' já está sincronizado.<br>";
            }
        }
    } else {
        $mensagem = "Nenhum cobrador encontrado na tabela de usuários.";
    }
}

// Consulta para buscar os usuários
$sqlUsuarios = "SELECT * FROM usuarios ORDER BY tipo_usuario, nome";
$usuariosResult = mysqli_query($conn, $sqlUsuarios);

// Consulta para buscar as tarefas com nome do motorista e matrícula da viatura
$sqlTarefas = "SELECT tarefas.*, usuarios.nome AS nome_motorista, viaturas.matricula, 
                       rota.ponto_partida, rota.ponto_destino
               FROM tarefas 
               JOIN usuarios ON tarefas.usuario_id = usuarios.id 
               JOIN viaturas ON tarefas.viatura_id = viaturas.id
               JOIN rota ON tarefas.rota_id = rota.id
               ORDER BY tarefas.data_viagem DESC, tarefas.hora_inicio DESC";
$tarefasResult = mysqli_query($conn, $sqlTarefas);

// Buscar estatísticas do sistema
$num_usuarios = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM usuarios"))['total'];
$num_motoristas = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM usuarios WHERE tipo_usuario = 'motorista'"))['total'];
$num_cobradores = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM usuarios WHERE tipo_usuario = 'cobrador'"))['total'];
$num_passageiros = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM usuarios WHERE tipo_usuario = 'passageiro'"))['total'];
$num_tarefas = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM tarefas"))['total'];
$num_tarefas_hoje = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM tarefas WHERE data_viagem = CURDATE()"))['total'];
$num_tarefas_pendentes = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM tarefas WHERE status = 'Pendente'"))['total'];
$num_tarefas_concluidas = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM tarefas WHERE status = 'Concluída'"))['total'];

// Função para enviar a senha ao usuário (NÃO recomendado em produção)
function enviarSenhaUsuario($email, $conn) {
    // Verifica se o email existe
    $sql = "SELECT * FROM usuarios WHERE email = '$email'";
    $result = mysqli_query($conn, $sql);

    if ($row = mysqli_fetch_assoc($result)) {
        // Gera uma nova senha aleatória
        $novaSenha = substr(str_shuffle('abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789'), 0, 8);
        $senhaHash = password_hash($novaSenha, PASSWORD_DEFAULT);

        // Atualiza a senha no banco
        $updateSql = "UPDATE usuarios SET senha = '$senhaHash' WHERE email = '$email'";
        if (mysqli_query($conn, $updateSql)) {
            // Envia a nova senha para o email do usuário
            $subject = "Recuperação de Senha - Xhalunga Transportes";
            $message = "Olá,\n\nSua nova senha é: $novaSenha\n\nPor favor, altere sua senha após o login por motivos de segurança.\n\nAtenciosamente,\nEquipe Xhalunga Transportes";
            $headers = "From: sistema@xhalungatransportes.com";
            
            if (mail($email, $subject, $message, $headers)) {
                return "Nova senha enviada para o email informado.";
            } else {
                return "Senha alterada, mas erro ao enviar email.";
            }
        } else {
            return "Erro ao atualizar a senha.";
        }
    } else {
        return "Email não encontrado.";
    }
}

// Verifica se o formulário de recuperação de senha foi enviado
if (isset($_POST['recuperar_senha'])) {
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $mensagem_senha = enviarSenhaUsuario($email, $conn);
}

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
    <title>Dashboard do Administrador - Xhalunga Transportes</title>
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

        .alert-info {
            background-color: rgba(23, 162, 184, 0.2);
            color: var(--info);
            border-left: 4px solid var(--info);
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

        .badge-pendente {
            background-color: rgba(255, 193, 7, 0.2);
            color: var(--warning);
        }

        .badge-andamento {
            background-color: rgba(23, 162, 184, 0.2);
            color: var(--info);
        }

        .badge-concluida {
            background-color: rgba(40, 167, 69, 0.2);
            color: var(--success);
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

        .form-container h3 {
            color: var(--primary-blue);
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--light-blue);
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

        .form-group input[readonly] {
            background-color: var(--light-gray);
            cursor: not-allowed;
        }

        .password-container {
            display: flex;
            align-items: center;
        }

        .password-container input {
            flex: 1;
            border-top-right-radius: 0;
            border-bottom-right-radius: 0;
        }

        .password-container button {
            border-top-left-radius: 0;
            border-bottom-left-radius: 0;
            height: 46px;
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
                <div class="alert alert-info">
                    <i class="fas fa-info-circle"></i> <?php echo $mensagem; ?>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($mensagem_senha)): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> <?php echo $mensagem_senha; ?>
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
                    <h3><i class="fas fa-tasks"></i> Total de Tarefas</h3>
                    <div class="stats-number"><?php echo $num_tarefas; ?></div>
                    <div class="stats-label">Tarefas agendadas</div>
                </div>
                
                <div class="card">
                    <h3><i class="fas fa-calendar-day"></i> Tarefas Hoje</h3>
                    <div class="stats-number"><?php echo $num_tarefas_hoje; ?></div>
                    <div class="stats-label">Para hoje</div>
                </div>
                
                <div class="card">
                    <h3><i class="fas fa-clock"></i> Tarefas Pendentes</h3>
                    <div class="stats-number"><?php echo $num_tarefas_pendentes; ?></div>
                    <div class="stats-label">Aguardando</div>
                </div>
                
                <div class="card">
                    <h3><i class="fas fa-check-circle"></i> Tarefas Concluídas</h3>
                    <div class="stats-number"><?php echo $num_tarefas_concluidas; ?></div>
                    <div class="stats-label">Finalizadas</div>
                </div>
            </div>
            
            <!-- Tabs -->
            <div class="tabs">
                <button class="tab active" onclick="openTab(event, 'recuperar')">Recuperar Senha</button>
                <button class="tab" onclick="openTab(event, 'usuarios')">Usuários</button>
                <button class="tab" onclick="openTab(event, 'tarefas')">Tarefas</button>
                <button class="tab" onclick="openTab(event, 'sincronizar')">Sincronizar</button>
            </div>
            
            <!-- Tab: Recuperar Senha -->
            <div id="recuperar" class="tab-content active">
                <div class="form-container">
                    <h3><i class="fas fa-key"></i> Recuperação de Senha</h3>
                    <form method="post">
                        <div class="form-group">
                            <label for="email">Email do Usuário:</label>
                            <input type="email" id="email" name="email" required placeholder="Digite o email do usuário">
                        </div>
                        <button type="submit" name="recuperar_senha" class="btn btn-success">
                            <i class="fas fa-paper-plane"></i> Enviar Nova Senha
                        </button>
                    </form>
                </div>
            </div>
            
            <!-- Tab: Usuários -->
            <div id="usuarios" class="tab-content">
                <div class="tabela-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Nº</th>
                                <th>Foto</th>
                                <th>Nome</th>
                                <th>Email</th>
                                <th>Categoria</th>
                                <th>Senha (Hash)</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $contador = 1;
                            if ($usuariosResult && mysqli_num_rows($usuariosResult) > 0):
                                while ($row = mysqli_fetch_assoc($usuariosResult)): 
                            ?>
                                <tr>
                                    <td><?= $contador++; ?></td>
                                    <td>
                                        <img src="<?= htmlspecialchars($row['foto_perfil']); ?>" alt="Foto do Usuário" class="foto-perfil">
                                    </td>
                                    <td><?= htmlspecialchars($row['nome']); ?></td>
                                    <td><?= htmlspecialchars($row['email']); ?></td>
                                    <td>
                                        <span class="badge badge-<?= $row['tipo_usuario']; ?>">
                                            <?= ucfirst($row['tipo_usuario']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="password-container">
                                            <input type="password" id="senha<?= $row['id']; ?>" value="<?= htmlspecialchars($row['senha']); ?>" readonly>
                                            <button type="button" class="btn btn-sm" onclick="togglePasswordVisibility('senha<?= $row['id']; ?>')">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                        </div>
                                    </td>
                                    <td>
                                        <a href="editar_usuario.php?id=<?= $row['id']; ?>" class="btn btn-warning btn-sm">
                                            <i class="fas fa-edit"></i> Editar
                                        </a>
                                        <?php if ($row['id'] != $usuario_id): ?>
                                            <a href="remover_usuario.php?id=<?= $row['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Tem certeza que deseja remover este usuário?')">
                                                <i class="fas fa-trash"></i> Remover
                                            </a>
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
            
            <!-- Tab: Tarefas -->
            <div id="tarefas" class="tab-content">
                <div class="tabela-container">
                    <table>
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
                            <?php if ($tarefasResult && mysqli_num_rows($tarefasResult) > 0): ?>
                                <?php while ($row = mysqli_fetch_assoc($tarefasResult)): ?>
                                    <tr>
                                        <td>
                                            <div><strong><?= htmlspecialchars($row['ponto_partida'] ?? ''); ?></strong></div>
                                            <div>→ <?= htmlspecialchars($row['ponto_destino'] ?? ''); ?></div>
                                        </td>
                                        <td><?= date('d/m/Y', strtotime($row['data_viagem'] ?? '')); ?></td>
                                        <td><?= htmlspecialchars($row['hora_inicio'] ?? ''); ?></td>
                                        <td><?= htmlspecialchars($row['hora_fim'] ?? ''); ?></td>
                                        <td>
                                            <span class="badge badge-<?= strtolower($row['status'] ?? ''); ?>">
                                                <?= htmlspecialchars($row['status'] ?? ''); ?>
                                            </span>
                                        </td>
                                        <td><?= htmlspecialchars($row['matricula'] ?? ''); ?></td>
                                        <td><?= htmlspecialchars($row['nome_motorista'] ?? ''); ?></td>
                                        <td>
                                            <a href="alterar_status.php?id=<?= $row['id']; ?>" class="btn btn-primary btn-sm">
                                                <i class="fas fa-exchange-alt"></i> Alterar Status
                                            </a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="8" style="text-align: center;">Nenhuma tarefa agendada.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
            <!-- Tab: Sincronizar -->
            <div id="sincronizar" class="tab-content">
                <div class="form-container">
                    <h3><i class="fas fa-sync-alt"></i> Sincronizar Cobradores</h3>
                    <p>Esta função sincroniza os usuários do tipo "cobrador" da tabela de usuários para a tabela de cobradores.</p>
                    <form method="post">
                        <button type="submit" name="sincronizar_cobradores" class="btn btn-primary">
                            <i class="fas fa-sync-alt"></i> Sincronizar Cobradores
                        </button>
                    </form>
                </div>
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

        function togglePasswordVisibility(idCampo) {
            var campo = document.getElementById(idCampo);
            var icon = campo.nextElementSibling.querySelector('i');
            
            if (campo.type === "password") {
                campo.type = "text";
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                campo.type = "password";
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }
    </script>
</body>
</html>