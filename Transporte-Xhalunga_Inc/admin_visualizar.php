<?php
include 'database.php'; // Conexão com o banco de dados
session_start();

// Verificar se o usuário é administrador
if (!isset($_SESSION['tipo_usuario']) || $_SESSION['tipo_usuario'] !== 'admin') {
    header('Location: login.php');
    exit();
}

$usuario_id = $_SESSION['usuario_id'];
$nome_usuario = $_SESSION['nome'];
$foto_perfil = $_SESSION['foto_perfil'] ?? 'imagens/al-elmes-Ri7fRm0PRCc-unsplash.jpg';

// Definindo a variável $mensagem para evitar o erro de variável indefinida
$mensagem = '';

// Sincronizar cobradores da tabela usuarios para cobradores
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['sincronizar_cobradores'])) {
    // Atualizando a consulta SQL para pegar 'nome_rota' da tabela 'rota'
    $sql = "
        SELECT u.id AS usuario_id, u.nome, u.foto_perfil, r.nome_rota AS nome_rota, r.ponto_partida, r.ponto_destino
        FROM usuarios u
        LEFT JOIN rota r ON u.rota_id = r.id
        WHERE u.tipo_usuario = 'cobrador'
    ";

    $result = mysqli_query($conn, $sql);

    if ($result && mysqli_num_rows($result) > 0) {
        while ($row = mysqli_fetch_assoc($result)) {
            $usuario_id_cob = $row['usuario_id'];
            $nome = $row['nome'];
            $foto = $row['foto_perfil'];
            $nome_rota = $row['nome_rota'] ?? NULL;
            $ponto_partida = $row['ponto_partida'];
            $ponto_destino = $row['ponto_destino'];

            // Verifica se o cobrador já existe na tabela cobradores
            $check = "SELECT id FROM cobradores WHERE usuario_id = '$usuario_id_cob'";
            $checkResult = mysqli_query($conn, $check);

            if (mysqli_num_rows($checkResult) == 0) {
                $insert = "
                    INSERT INTO cobradores (nome_usuario, foto_perfil, nome_rota, usuario_id, ponto_partida, ponto_destino)
                    VALUES ('$nome', '$foto', '$nome_rota', '$usuario_id_cob', '$ponto_partida', '$ponto_destino')
                ";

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

// Verificar se os dados foram enviados para associação
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['associar_viatura'])) {
    $viaturaId = $_POST['viatura_id'] ?? null;
    $motoristaId = $_POST['motorista_id'] ?? null;
    $cobradorId = $_POST['cobrador_id'] ?? null;
    $rotaId = $_POST['rota_id'] ?? null;

    // Verificar se todos os campos foram preenchidos
    if ($viaturaId && $motoristaId && $cobradorId && $rotaId) {
        // Verificar se o cobrador existe na tabela correta
        $sqlCheckCobrador = "SELECT id FROM cobradores WHERE id = '$cobradorId'";
        $cobradorResult = mysqli_query($conn, $sqlCheckCobrador);

        if (mysqli_num_rows($cobradorResult) === 0) {
            $mensagem = 'Cobrador não encontrado ou não é um cobrador válido.';
        } else {
            // Inserir ou atualizar a associação
            $sqlAssociar = "INSERT INTO associacoes (viatura_id, motorista_id, cobrador_id, rota_id, status) 
                            VALUES ('$viaturaId', '$motoristaId', '$cobradorId', '$rotaId', 'pendente') 
                            ON DUPLICATE KEY UPDATE motorista_id='$motoristaId', cobrador_id='$cobradorId', rota_id='$rotaId', status='pendente'";

            if (mysqli_query($conn, $sqlAssociar)) {
                $mensagem = 'Viatura associada com sucesso!';
            } else {
                $mensagem = 'Erro ao associar viatura: ' . mysqli_error($conn);
            }
        }
    } else {
        $mensagem = 'Todos os campos são obrigatórios.';
    }
}

// Processar remoção de associação
if (isset($_GET['remover_associacao'])) {
    $viatura_id = intval($_GET['viatura_id']);
    $rota_id = intval($_GET['rota_id']);
    
    $sqlRemover = "DELETE FROM associacoes WHERE viatura_id = $viatura_id AND rota_id = $rota_id";
    
    if (mysqli_query($conn, $sqlRemover)) {
        $mensagem = "Associação removida com sucesso!";
    } else {
        $mensagem = "Erro ao remover associação: " . mysqli_error($conn);
    }
}

// Consultas para popular os selects
$sqlViaturas = "SELECT id, matricula, tipo_veiculo, capacidade FROM viaturas";
$sqlMotoristas = "SELECT id, nome FROM usuarios WHERE tipo_usuario = 'motorista'";
$sqlCobradores = "SELECT id, nome_usuario FROM cobradores";
$sqlRotas = "SELECT id, nome_rota, ponto_partida, ponto_destino FROM rota";

$viaturasResult = mysqli_query($conn, $sqlViaturas);
$motoristasResult = mysqli_query($conn, $sqlMotoristas);
$cobradoresResult = mysqli_query($conn, $sqlCobradores);
$rotasResult = mysqli_query($conn, $sqlRotas);

// Listar associações
$sqlAssociacoes = "
    SELECT a.id, v.id as viatura_id, v.matricula, v.tipo_veiculo, v.capacidade,
           m.id as motorista_id, m.nome AS motorista, 
           c.id as cobrador_id, c.nome_usuario AS cobrador, 
           r.id as rota_id, r.nome_rota, r.ponto_partida, r.ponto_destino,
           a.status, a.data_criacao
    FROM associacoes a
    JOIN viaturas v ON a.viatura_id = v.id
    JOIN usuarios m ON a.motorista_id = m.id
    JOIN cobradores c ON a.cobrador_id = c.id
    JOIN rota r ON a.rota_id = r.id
    ORDER BY a.data_criacao DESC";

$associacoesResult = mysqli_query($conn, $sqlAssociacoes);

// Buscar estatísticas
$total_viaturas = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM viaturas"))['total'];
$total_motoristas = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM usuarios WHERE tipo_usuario = 'motorista'"))['total'];
$total_cobradores = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM cobradores"))['total'];
$total_rotas = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM rota"))['total'];
$total_associacoes = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM associacoes"))['total'];
$associacoes_ativas = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM associacoes WHERE status = 'ativa'"))['total'];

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
    <title>Gerenciar Viaturas - Xhalunga Transportes</title>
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

        /* Badges de Status */
        .badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 500;
        }

        .badge-ativa {
            background-color: rgba(40, 167, 69, 0.2);
            color: var(--success);
        }

        .badge-pendente {
            background-color: rgba(255, 193, 7, 0.2);
            color: var(--warning);
        }

        .badge-inativa {
            background-color: rgba(108, 117, 125, 0.2);
            color: var(--dark-gray);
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
        <h1><i class="fas fa-bus"></i> Xhalunga Transportes</h1>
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
                <li><a href="manage_vehicles.php" class="active"><i class="fas fa-bus"></i> Gerir Viaturas</a></li>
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
                <h2>Gerenciar Viaturas</h2>
                <h6>Associe viaturas a motoristas, cobradores e rotas</h6>
            </section>
            
            <!-- Alertas -->
            <?php if (!empty($mensagem)): ?>
                <div class="alert alert-info">
                    <i class="fas fa-info-circle"></i> <?php echo $mensagem; ?>
                </div>
            <?php endif; ?>
            
            <!-- Cards de Estatísticas -->
            <div class="cards-container">
                <div class="card">
                    <h3><i class="fas fa-bus"></i> Total de Viaturas</h3>
                    <div class="stats-number"><?php echo $total_viaturas; ?></div>
                    <div class="stats-label">Viaturas cadastradas</div>
                </div>
                
                <div class="card">
                    <h3><i class="fas fa-user-tie"></i> Motoristas</h3>
                    <div class="stats-number"><?php echo $total_motoristas; ?></div>
                    <div class="stats-label">Motoristas disponíveis</div>
                </div>
                
                <div class="card">
                    <h3><i class="fas fa-user-check"></i> Cobradores</h3>
                    <div class="stats-number"><?php echo $total_cobradores; ?></div>
                    <div class="stats-label">Cobradores sincronizados</div>
                </div>
                
                <div class="card">
                    <h3><i class="fas fa-route"></i> Rotas</h3>
                    <div class="stats-number"><?php echo $total_rotas; ?></div>
                    <div class="stats-label">Rotas cadastradas</div>
                </div>
                
                <div class="card">
                    <h3><i class="fas fa-link"></i> Associações</h3>
                    <div class="stats-number"><?php echo $total_associacoes; ?></div>
                    <div class="stats-label">Total de associações</div>
                </div>
                
                <div class="card">
                    <h3><i class="fas fa-check-circle"></i> Ativas</h3>
                    <div class="stats-number"><?php echo $associacoes_ativas; ?></div>
                    <div class="stats-label">Associações ativas</div>
                </div>
            </div>
            
            <!-- Botão de Sincronização -->
            <div class="form-container">
                <h3><i class="fas fa-sync-alt"></i> Sincronizar Cobradores</h3>
                <p>Sincronize os usuários do tipo "cobrador" para a tabela de cobradores.</p>
                <form method="POST">
                    <button type="submit" name="sincronizar_cobradores" class="btn btn-warning">
                        <i class="fas fa-sync-alt"></i> Sincronizar Cobradores
                    </button>
                </form>
            </div>
            
            <!-- Formulário de Associação -->
            <div class="form-container">
                <h3><i class="fas fa-link"></i> Associar Viatura</h3>
                <form action="" method="POST">
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="viatura_id">Viatura *</label>
                            <select name="viatura_id" id="viatura_id" required>
                                <option value="">Selecione uma viatura</option>
                                <?php while ($row = mysqli_fetch_assoc($viaturasResult)): ?>
                                    <option value="<?= $row['id']; ?>">
                                        <?= htmlspecialchars($row['matricula']); ?> - 
                                        <?= htmlspecialchars($row['tipo_veiculo']); ?> 
                                        (<?= $row['capacidade']; ?> lugares)
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="motorista_id">Motorista *</label>
                            <select name="motorista_id" id="motorista_id" required>
                                <option value="">Selecione um motorista</option>
                                <?php while ($row = mysqli_fetch_assoc($motoristasResult)): ?>
                                    <option value="<?= $row['id']; ?>"><?= htmlspecialchars($row['nome']); ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="cobrador_id">Cobrador *</label>
                            <select name="cobrador_id" id="cobrador_id" required>
                                <option value="">Selecione um cobrador</option>
                                <?php while ($row = mysqli_fetch_assoc($cobradoresResult)): ?>
                                    <option value="<?= $row['id']; ?>"><?= htmlspecialchars($row['nome_usuario'] ?? ''); ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="rota_id">Rota *</label>
                            <select name="rota_id" id="rota_id" required>
                                <option value="">Selecione uma rota</option>
                                <?php while ($row = mysqli_fetch_assoc($rotasResult)): ?>
                                    <option value="<?= $row['id']; ?>">
                                        <?= htmlspecialchars($row['nome_rota'] ?? ''); ?>: 
                                        <?= htmlspecialchars($row['ponto_partida'] ?? ''); ?> → 
                                        <?= htmlspecialchars($row['ponto_destino'] ?? ''); ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                    </div>
                    
                    <button type="submit" name="associar_viatura" class="btn btn-success">
                        <i class="fas fa-link"></i> Associar Viatura
                    </button>
                </form>
            </div>
            
            <!-- Tabela de Associações -->
            <div class="tabela-container">
                <h3 style="padding: 15px; margin: 0; color: var(--primary-blue);">
                    <i class="fas fa-list"></i> Viaturas Associadas
                </h3>
                <table>
                    <thead>
                        <tr>
                            <th>Viatura</th>
                            <th>Motorista</th>
                            <th>Cobrador</th>
                            <th>Rota</th>
                            <th>Status</th>
                            <th>Data</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($associacoesResult && mysqli_num_rows($associacoesResult) > 0): ?>
                            <?php while ($row = mysqli_fetch_assoc($associacoesResult)): ?>
                                <tr>
                                    <td>
                                        <div><strong><?= htmlspecialchars($row['matricula']); ?></strong></div>
                                        <div><?= htmlspecialchars($row['tipo_veiculo']); ?> (<?= $row['capacidade']; ?> lugares)</div>
                                    </td>
                                    <td><?= htmlspecialchars($row['motorista']); ?></td>
                                    <td><?= htmlspecialchars($row['cobrador'] ?? ''); ?></td>
                                    <td>
                                        <div><strong><?= htmlspecialchars($row['nome_rota'] ?? ''); ?></strong></div>
                                        <div><?= htmlspecialchars($row['ponto_partida']); ?> → <?= htmlspecialchars($row['ponto_destino']); ?></div>
                                    </td>
                                    <td>
                                        <span class="badge badge-<?= strtolower($row['status']); ?>">
                                            <?= ucfirst($row['status']); ?>
                                        </span>
                                    </td>
                                    <td><?= date('d/m/Y H:i', strtotime($row['data_criacao'])); ?></td>
                                    <td>
                                        <a href="?remover_associacao&viatura_id=<?= $row['viatura_id']; ?>&rota_id=<?= $row['rota_id']; ?>" 
                                           class="btn btn-danger btn-sm" 
                                           onclick="return confirm('Tem certeza que deseja remover esta associação?')">
                                            <i class="fas fa-trash"></i> Remover
                                        </a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" style="text-align: center; padding: 20px;">
                                    Nenhuma associação encontrada.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>

    <script>
        // Função para confirmar ações
        function confirmarAcao(mensagem) {
            return confirm(mensagem);
        }
    </script>
</body>
</html>