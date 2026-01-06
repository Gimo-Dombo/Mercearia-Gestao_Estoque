<?php
include 'database.php';
session_start();

// Verificar se o usuário está autenticado como proprietário ou admin
if (!isset($_SESSION['tipo_usuario']) || ($_SESSION['tipo_usuario'] !== 'proprietario' && $_SESSION['tipo_usuario'] !== 'admin')) {
    header('Location: login.php');
    exit();
}

$usuarioId = $_SESSION['usuario_id'];
$tipoUsuario = $_SESSION['tipo_usuario'];
$nomeUsuario = $_SESSION['nome'];

// Processar adição de veículo
$mensagem = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['adicionar_veiculo'])) {
    $placa = mysqli_real_escape_string($conn, $_POST['matricula']);
    $tipo = mysqli_real_escape_string($conn, $_POST['tipo_veiculo']);
    $capacidade = (int)$_POST['capacidade'];
    $marca = mysqli_real_escape_string($conn, $_POST['marca']);
    $modelo = mysqli_real_escape_string($conn, $_POST['modelo']);
    $ano = (int)$_POST['ano'];
    $cor = mysqli_real_escape_string($conn, $_POST['cor']);
    
    // Verificar se a placa já existe
    $checkSql = "SELECT id FROM viaturas WHERE matricula = '$placa'";
    $checkResult = mysqli_query($conn, $checkSql);
    
    if (mysqli_num_rows($checkResult) > 0) {
        $mensagem = "Erro: Já existe um veículo com esta matrícula.";
    } else {
        $sql = "INSERT INTO viaturas (matricula, tipo_veiculo, capacidade, proprietario_id, marca, modelo, ano, cor) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssiissis", $placa, $tipo, $capacidade, $usuarioId, $marca, $modelo, $ano, $cor);
        
        if ($stmt->execute()) {
            $mensagem = "Veículo adicionado com sucesso!";
        } else {
            $mensagem = "Erro ao adicionar veículo: " . $conn->error;
        }
    }
}

// Processar edição de veículo
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['editar_veiculo'])) {
    $veiculoId = (int)$_POST['veiculo_id'];
    $placa = mysqli_real_escape_string($conn, $_POST['matricula']);
    $tipo = mysqli_real_escape_string($conn, $_POST['tipo_veiculo']);
    $capacidade = (int)$_POST['capacidade'];
    $marca = mysqli_real_escape_string($conn, $_POST['marca']);
    $modelo = mysqli_real_escape_string($conn, $_POST['modelo']);
    $ano = (int)$_POST['ano'];
    $cor = mysqli_real_escape_string($conn, $_POST['cor']);
    
    // Verificar se o usuário tem permissão para editar este veículo
    $permSql = "SELECT proprietario_id FROM viaturas WHERE id = $veiculoId";
    $permResult = mysqli_query($conn, $permSql);
    $permData = mysqli_fetch_assoc($permResult);
    
    if ($tipoUsuario === 'admin' || $permData['proprietario_id'] == $usuarioId) {
        $sql = "UPDATE viaturas SET matricula = ?, tipo_veiculo = ?, capacidade = ?, marca = ?, modelo = ?, ano = ?, cor = ? 
                WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssissisi", $placa, $tipo, $capacidade, $marca, $modelo, $ano, $cor, $veiculoId);
        
        if ($stmt->execute()) {
            $mensagem = "Veículo atualizado com sucesso!";
        } else {
            $mensagem = "Erro ao atualizar veículo: " . $conn->error;
        }
    } else {
        $mensagem = "Você não tem permissão para editar este veículo.";
    }
}

// Consulta para buscar os veículos
if ($tipoUsuario === 'admin') {
    // Admin pode ver todos os veículos
    $sql = "SELECT v.*, u.nome as proprietario_nome 
            FROM viaturas v 
            LEFT JOIN usuarios u ON v.proprietario_id = u.id 
            ORDER BY v.matricula";
} else {
    // Proprietário vê apenas seus veículos
    $sql = "SELECT v.*, u.nome as proprietario_nome 
            FROM viaturas v 
            LEFT JOIN usuarios u ON v.proprietario_id = u.id 
            WHERE v.proprietario_id = $usuarioId 
            ORDER BY v.matricula";
}

$result = mysqli_query($conn, $sql);

// Buscar estatísticas
if ($tipoUsuario === 'admin') {
    $totalVeiculos = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM viaturas"))['total'];
    $veiculosAtivos = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(DISTINCT viatura_id) as total FROM tarefas WHERE status != 'Concluída'"))['total'];
} else {
    $totalVeiculos = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM viaturas WHERE proprietario_id = $usuarioId"))['total'];
    $veiculosAtivos = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(DISTINCT t.viatura_id) as total 
                                                              FROM tarefas t 
                                                              JOIN viaturas v ON t.viatura_id = v.id 
                                                              WHERE v.proprietario_id = $usuarioId AND t.status != 'Concluída'"))['total'];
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
    <title>Gerenciar Veículos - Xhalunga Transportes</title>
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
            <img src="<?php echo htmlspecialchars($_SESSION['foto_perfil'] ?? 'imagens/al-elmes-Ri7fRm0PRCc-unsplash.jpg'); ?>" alt="Foto do Usuário" class="profile-img-small">
            <span>Bem-vindo, <?php echo htmlspecialchars($nomeUsuario); ?> (<?php echo ucfirst($tipoUsuario); ?>)</span>
            <a href="?logout=true"><i class="fas fa-sign-out-alt"></i> Sair</a>
        </div>
    </header>
    
    <div class="main-container">
        <aside class="sidebar">
            <ul>
                <li><a href="proprietario_dashboardExp.php"><i class="fas fa-tachometer-alt"></i> Visão Geral</a></li>
                <li><a href="painel_administrativo.php"><i class="fas fa-cogs"></i> Painel Administrativo</a></li>
                <li><a href="admin_usuarios.php"><i class="fas fa-users"></i> Administrar Utilizadores</a></li>
                <li><a href="manage_vehicles.php" class="active"><i class="fas fa-bus"></i> Gerir Veículos</a></li>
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
                <h2>Gerir Veículos</h2>
                <h6>Gerencie a frota de veículos da Xhalunga Transportes</h6>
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
                    <h3><i class="fas fa-bus"></i> Total de Veículos</h3>
                    <div class="stats-number"><?php echo $totalVeiculos; ?></div>
                    <div class="stats-label">Veículos cadastrados</div>
                </div>
                
                <div class="card">
                    <h3><i class="fas fa-road"></i> Veículos Ativos</h3>
                    <div class="stats-number"><?php echo $veiculosAtivos; ?></div>
                    <div class="stats-label">Em operação</div>
                </div>
            </div>
            
            <!-- Tabs -->
            <div class="tabs">
                <button class="tab active" onclick="openTab(event, 'veiculos')">Lista de Veículos</button>
                <button class="tab" onclick="openTab(event, 'adicionar')">Adicionar Veículo</button>
            </div>
            
            <!-- Tab: Veículos -->
            <div id="veiculos" class="tab-content active">
                <div class="tabela-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Matrícula</th>
                                <th>Tipo</th>
                                <th>Marca/Modelo</th>
                                <th>Ano</th>
                                <th>Cor</th>
                                <th>Capacidade</th>
                                <?php if ($tipoUsuario === 'admin'): ?>
                                <th>Proprietário</th>
                                <?php endif; ?>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($result && mysqli_num_rows($result) > 0): ?>
                                <?php while ($row = mysqli_fetch_assoc($result)): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($row['matricula']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($row['tipo_veiculo']); ?></td>
                                    <td>
                                        <?php echo htmlspecialchars($row['marca']); ?>
                                        <?php if (!empty($row['modelo'])): ?>
                                        <br><small><?php echo htmlspecialchars($row['modelo']); ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($row['ano'] ?? ''); ?></td>
                                    <td><?php echo htmlspecialchars($row['cor']); ?></td>
                                    <td><?php echo htmlspecialchars($row['capacidade'] ?? ''); ?> lugares</td>
                                    <?php if ($tipoUsuario === 'admin'): ?>
                                    <td><?php echo htmlspecialchars($row['proprietario_nome'] ?? ''); ?></td>
                                    <?php endif; ?>
                                    <td>
                                        <button class="btn btn-warning btn-sm" onclick="editarVeiculo(<?php echo $row['id']; ?>)">
                                            <i class="fas fa-edit"></i> Editar
                                        </button>
                                        <a href="delete_vehicle.php?id=<?php echo $row['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Tem certeza que deseja excluir este veículo?')">
                                            <i class="fas fa-trash"></i> Excluir
                                        </a>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="<?php echo $tipoUsuario === 'admin' ? 8 : 7; ?>" style="text-align: center;">
                                        Nenhum veículo cadastrado.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
            <!-- Tab: Adicionar Veículo -->
            <div id="adicionar" class="tab-content">
                <div class="form-container">
                    <h3><i class="fas fa-plus-circle"></i> Adicionar Novo Veículo</h3>
                    <form method="POST" action="">
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="matricula">Matrícula *</label>
                                <input type="text" name="matricula" id="matricula" required placeholder="Ex: ABC-123">
                            </div>
                            
                            <div class="form-group">
                                <label for="tipo_veiculo">Tipo de Veículo *</label>
                                <select name="tipo_veiculo" id="tipo_veiculo" required>
                                    <option value="">Selecione o tipo</option>
                                    <option value="Mini Bus">Mini Bus</option>
                                    <option value="Coaster">Coaster</option>
                                    <option value="Machibombo">Machibombo</option>
                                    <option value="Carro Particular">Carro Particular</option>
                                    <option value="Autocarro">Autocarro</option>
                                    <option value="Hiace">Hiace</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="marca">Marca</label>
                                <input type="text" name="marca" id="marca" placeholder="Ex: Toyota, Mercedes">
                            </div>
                            
                            <div class="form-group">
                                <label for="modelo">Modelo</label>
                                <input type="text" name="modelo" id="modelo" placeholder="Ex: Hiace, Sprinter">
                            </div>
                            
                            <div class="form-group">
                                <label for="ano">Ano</label>
                                <input type="number" name="ano" id="ano" min="1990" max="<?php echo date('Y'); ?>" placeholder="Ex: 2020">
                            </div>
                            
                            <div class="form-group">
                                <label for="cor">Cor</label>
                                <input type="text" name="cor" id="cor" placeholder="Ex: Branco, Azul">
                            </div>
                            
                            <div class="form-group">
                                <label for="capacidade">Capacidade *</label>
                                <input type="number" name="capacidade" id="capacidade" required min="1" max="100" placeholder="Número de lugares">
                            </div>
                        </div>
                        
                        <button type="submit" name="adicionar_veiculo" class="btn btn-success">
                            <i class="fas fa-check"></i> Adicionar Veículo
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
                <h3><i class="fas fa-edit"></i> Editar Veículo</h3>
                <button class="modal-close" onclick="fecharModal()">&times;</button>
            </div>
            <form id="form-editar" method="POST" action="">
                <input type="hidden" name="veiculo_id" id="editar_veiculo_id">
                <input type="hidden" name="editar_veiculo" value="1">
                
                <div class="form-grid">
                    <div class="form-group">
                        <label for="editar_matricula">Matrícula *</label>
                        <input type="text" name="matricula" id="editar_matricula" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="editar_tipo_veiculo">Tipo de Veículo *</label>
                        <select name="tipo_veiculo" id="editar_tipo_veiculo" required>
                            <option value="mini_bus">Mini Bus</option>
                            <option value="coaster">Coaster</option>
                            <option value="machibombo">Machibombo</option>
                            <option value="carro_particular">Carro Particular</option>
                            <option value="autocarro">Autocarro</option>
                            <option value="hiace">Hiace</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="editar_marca">Marca</label>
                        <input type="text" name="marca" id="editar_marca">
                    </div>
                    
                    <div class="form-group">
                        <label for="editar_modelo">Modelo</label>
                        <input type="text" name="modelo" id="editar_modelo">
                    </div>
                    
                    <div class="form-group">
                        <label for="editar_ano">Ano</label>
                        <input type="number" name="ano" id="editar_ano" min="1990" max="<?php echo date('Y'); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="editar_cor">Cor</label>
                        <input type="text" name="cor" id="editar_cor">
                    </div>
                    
                    <div class="form-group">
                        <label for="editar_capacidade">Capacidade *</label>
                        <input type="number" name="capacidade" id="editar_capacidade" required min="1" max="100">
                    </div>
                </div>
                
                <button type="submit" class="btn btn-success">
                    <i class="fas fa-save"></i> Salvar Alterações
                </button>
            </form>
        </div>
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

        // Função para editar veículo
        function editarVeiculo(veiculoId) {
            // Buscar dados do veículo via AJAX
            fetch(`obter_veiculo.php?id=${veiculoId}`)
                .then(response => response.json())
                .then(veiculo => {
                    document.getElementById('editar_veiculo_id').value = veiculo.id;
                    document.getElementById('editar_matricula').value = veiculo.matricula;
                    document.getElementById('editar_tipo_veiculo').value = veiculo.tipo_veiculo;
                    document.getElementById('editar_marca').value = veiculo.marca || '';
                    document.getElementById('editar_modelo').value = veiculo.modelo || '';
                    document.getElementById('editar_ano').value = veiculo.ano || '';
                    document.getElementById('editar_cor').value = veiculo.cor || '';
                    document.getElementById('editar_capacidade').value = veiculo.capacidade;
                    
                    document.getElementById('modal-editar').style.display = 'flex';
                })
                .catch(error => {
                    console.error('Erro ao carregar dados do veículo:', error);
                    alert('Erro ao carregar dados do veículo. Tente novamente.');
                });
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