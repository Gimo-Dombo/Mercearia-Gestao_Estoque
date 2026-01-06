<?php
include('database.php');
session_start();

// Verificar se o usuário é admin e está logado
if (!isset($_SESSION['usuario_id']) || $_SESSION['tipo_usuario'] !== 'admin') {
    header('Location: login.php');
    exit();
}

// Buscar informações do usuário logado
$usuario_id = $_SESSION['usuario_id'];
$sql_usuario = "SELECT * FROM usuarios WHERE id = '$usuario_id'";
$result_usuario = $conn->query($sql_usuario);

if ($result_usuario->num_rows > 0) {
    $dados_usuario = $result_usuario->fetch_assoc();
} else {
    echo "Erro: Usuário não encontrado.";
    exit();
}

// Buscar quantidade de viaturas cadastradas
$sql_viaturas = "SELECT COUNT(*) AS total FROM viaturas";
$result_viaturas = $conn->query($sql_viaturas);
$total_viaturas = $result_viaturas->num_rows > 0 ? $result_viaturas->fetch_assoc()['total'] : 0;

// Buscar estatísticas do sistema
$sql_estatisticas = "
    SELECT 
        (SELECT COUNT(*) FROM usuarios) as total_usuarios,
        (SELECT COUNT(*) FROM usuarios WHERE tipo_usuario = 'motorista') as total_motoristas,
        (SELECT COUNT(*) FROM usuarios WHERE tipo_usuario = 'cobrador') as total_cobradores,
        (SELECT COUNT(*) FROM rota) as total_rotas,
        (SELECT COUNT(*) FROM tarefas) as total_tarefas,
        (SELECT COUNT(*) FROM tarefas WHERE status = 'Concluída') as tarefas_concluidas
";
$result_estatisticas = $conn->query($sql_estatisticas);
$estatisticas = $result_estatisticas->num_rows > 0 ? $result_estatisticas->fetch_assoc() : [];

// Processar formulário de cadastro de viatura
$mensagem = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cadastrar_viatura'])) {
    $modelo = $conn->real_escape_string($_POST['modelo']);
    $matricula = $conn->real_escape_string($_POST['matricula']);
    $cor = $conn->real_escape_string($_POST['cor']);
    $ano_fabrico = (int)$_POST['ano_fabrico'];
    $tipo_veiculo = $conn->real_escape_string($_POST['tipo_veiculo']);
    $cor_faixa = $conn->real_escape_string($_POST['cor_faixa']);
    $rota_partida = $conn->real_escape_string($_POST['rota_partida']);
    $rota_destino = $conn->real_escape_string($_POST['rota_destino']);
    $pontos_atuacao = $conn->real_escape_string($_POST['pontos_atuacao']);
    $capacidade = (int)$_POST['capacidade'];
    $marca = $conn->real_escape_string($_POST['marca']);

    // Verificar se a matrícula já existe
    $sql_check_matricula = "SELECT id FROM viaturas WHERE matricula = '$matricula'";
    $result_check = $conn->query($sql_check_matricula);
    
    if ($result_check->num_rows > 0) {
        $mensagem = "Erro: Já existe uma viatura com esta matrícula.";
    } else {
        // Inserir nova viatura no banco de dados
        $sql_inserir_viatura = "
            INSERT INTO viaturas (proprietario_id, modelo, matricula, cor, ano_fabrico, tipo_veiculo, cor_faixa, rota_partida, rota_destino, pontos_atuacao, capacidade, marca) 
            VALUES ('$usuario_id', '$modelo', '$matricula', '$cor', '$ano_fabrico', '$tipo_veiculo', '$cor_faixa', '$rota_partida', '$rota_destino', '$pontos_atuacao', '$capacidade', '$marca')
        ";

        if ($conn->query($sql_inserir_viatura)) {
            $mensagem = "Viatura cadastrada com sucesso!";
            // Atualizar contador de viaturas
            $total_viaturas++;
        } else {
            $mensagem = "Erro ao cadastrar viatura: " . $conn->error;
        }
    }
}

// Buscar lista de viaturas cadastradas
$sql_lista_viaturas = "SELECT * FROM viaturas ORDER BY data_criacao DESC LIMIT 5";
$result_viaturas_lista = $conn->query($sql_lista_viaturas);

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
    <title>Finalizar Cadastro do Administrador - Xhalunga Transportes</title>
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

        .form-group input[readonly] {
            background-color: var(--light-gray);
            cursor: not-allowed;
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
        <h1><i class="fas fa-user-cog"></i> Xhalunga Transportes</h1>
        <div class="user-info">
            <img src="<?php echo htmlspecialchars($dados_usuario['foto_perfil'] ?? 'imagens/al-elmes-Ri7fRm0PRCc-unsplash.jpg'); ?>" alt="Foto do Usuário" class="profile-img-small">
            <span>Bem-vindo, <?php echo htmlspecialchars($dados_usuario['nome']); ?></span>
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
                <li><a href="api_rota2.html"><i class="fas fa-route"></i> API de Rotas</a></li>
                <li><a href="relatorio_fatura4.php"><i class="fas fa-file-invoice-dollar"></i> Relatório de Faturamento</a></li>
                <li><a href="admin_visualizar.php"><i class="fas fa-eye"></i> Visualizar</a></li>
                <li><a href="listar_notificacoes.php"><i class="fas fa-bell"></i> Notificações</a></li>
                <li><a href="adminFinalizar.php" class="active"><i class="fas fa-user-cog"></i> Finalizar Cadastro</a></li>
                <li><a href="admin_perfil.php"><i class="fas fa-user"></i> Meu Perfil</a></li>
                <li><a href="admin_rotas.php"><i class="fas fa-map-marked-alt"></i> Visualizar Rotas</a></li>
            </ul>
        </aside>
        
        <main class="content">
            <section class="welcome-section">
                <h2>Finalizar Cadastro do Administrador</h2>
                <h6>Complete seu cadastro e gerencie o sistema de transporte</h6>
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
                    <h3><i class="fas fa-users"></i> Total de Usuários</h3>
                    <div class="stats-number"><?php echo $estatisticas['total_usuarios'] ?? 0; ?></div>
                    <div class="stats-label">Usuários cadastrados</div>
                </div>
                
                <div class="card">
                    <h3><i class="fas fa-user-tie"></i> Motoristas</h3>
                    <div class="stats-number"><?php echo $estatisticas['total_motoristas'] ?? 0; ?></div>
                    <div class="stats-label">Motoristas ativos</div>
                </div>
                
                <div class="card">
                    <h3><i class="fas fa-user-check"></i> Cobradores</h3>
                    <div class="stats-number"><?php echo $estatisticas['total_cobradores'] ?? 0; ?></div>
                    <div class="stats-label">Cobradores ativos</div>
                </div>
                
                <div class="card">
                    <h3><i class="fas fa-bus"></i> Viaturas</h3>
                    <div class="stats-number"><?php echo $total_viaturas; ?></div>
                    <div class="stats-label">Viaturas cadastradas</div>
                </div>
                
                <div class="card">
                    <h3><i class="fas fa-route"></i> Rotas</h3>
                    <div class="stats-number"><?php echo $estatisticas['total_rotas'] ?? 0; ?></div>
                    <div class="stats-label">Rotas cadastradas</div>
                </div>
                
                <div class="card">
                    <h3><i class="fas fa-tasks"></i> Tarefas</h3>
                    <div class="stats-number"><?php echo $estatisticas['total_tarefas'] ?? 0; ?></div>
                    <div class="stats-label">Total de tarefas</div>
                </div>
            </div>
            
            <!-- Informações do Administrador -->
            <div class="form-container">
                <h3><i class="fas fa-user"></i> Informações do Administrador</h3>
                <div class="form-grid">
                    <div class="form-group">
                        <label for="nome">Nome Completo:</label>
                        <input type="text" id="nome" value="<?php echo htmlspecialchars($dados_usuario['nome']); ?>" readonly>
                    </div>
                    
                    <div class="form-group">
                        <label for="genero">Gênero:</label>
                        <input type="text" id="genero" value="<?php echo htmlspecialchars($dados_usuario['genero']); ?>" readonly>
                    </div>
                    
                    <div class="form-group">
                        <label for="provincia">Província:</label>
                        <input type="text" id="provincia" value="<?php echo htmlspecialchars($dados_usuario['provincia']); ?>" readonly>
                    </div>
                    
                    <div class="form-group">
                        <label for="cidade">Cidade:</label>
                        <input type="text" id="cidade" value="<?php echo htmlspecialchars($dados_usuario['cidade']); ?>" readonly>
                    </div>
                    
                    <div class="form-group">
                        <label for="nome_utilizador">Nome de Usuário:</label>
                        <input type="text" id="nome_utilizador" value="<?php echo htmlspecialchars($dados_usuario['nome_utilizador']); ?>" readonly>
                    </div>
                    
                    <div class="form-group">
                        <label for="email">Email:</label>
                        <input type="email" id="email" value="<?php echo htmlspecialchars($dados_usuario['email']); ?>" readonly>
                    </div>
                </div>
            </div>
            
            <!-- Cadastro de Viatura -->
            <div class="form-container">
                <h3><i class="fas fa-bus"></i> Cadastro de Viatura</h3>
                <p>Viaturas já cadastradas: <strong><?php echo $total_viaturas; ?></strong></p>
                
                <form method="POST" action="">
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="marca">Marca:</label>
                            <input type="text" id="marca" name="marca" required placeholder="Ex: Toyota, Mercedes">
                        </div>
                        
                        <div class="form-group">
                            <label for="modelo">Modelo:</label>
                            <input type="text" id="modelo" name="modelo" required placeholder="Ex: Hiace, Sprinter">
                        </div>
                        
                        <div class="form-group">
                            <label for="matricula">Matrícula:</label>
                            <input type="text" id="matricula" name="matricula" required placeholder="Ex: ABC-123">
                        </div>
                        
                        <div class="form-group">
                            <label for="cor">Cor:</label>
                            <input type="text" id="cor" name="cor" required placeholder="Ex: Branco, Azul">
                        </div>
                        
                        <div class="form-group">
                            <label for="ano_fabrico">Ano de Fabrico:</label>
                            <input type="number" id="ano_fabrico" name="ano_fabrico" required min="1990" max="<?php echo date('Y'); ?>" placeholder="Ex: 2020">
                        </div>
                        
                        <div class="form-group">
                            <label for="capacidade">Capacidade:</label>
                            <input type="number" id="capacidade" name="capacidade" required min="1" max="100" placeholder="Número de lugares">
                        </div>
                        
                        <div class="form-group">
                            <label for="tipo_veiculo">Tipo de Veículo:</label>
                            <select id="tipo_veiculo" name="tipo_veiculo" required>
                                <option value="">Selecione o tipo</option>
                                <option value="Coaster">Coaster</option>
                                <option value="Mini-bus">Mini-bus</option>
                                <option value="Machibombo">Machibombo</option>
                                <option value="Txopela">Txopela</option>
                                <option value="Ligeiro-6">Ligeiro-6</option>
                                <option value="Ligeiro-12">Ligeiro-12</option>
                                <option value="Autocarro">Autocarro</option>
                                <option value="Outros">Outros</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="cor_faixa">Cor da Faixa:</label>
                            <input type="text" id="cor_faixa" name="cor_faixa" required placeholder="Ex: Vermelha, Azul">
                        </div>
                        
                        <div class="form-group">
                            <label for="rota_partida">Rota de Partida:</label>
                            <select id="rota_partida" name="rota_partida" required>
                                <option value="">Selecione a partida</option>
                                <option value="Zimpeto">Zimpeto</option>
                                <option value="Museu">Museu</option>
                                <option value="Baixa">Baixa</option>
                                <option value="Matola">Matola</option>
                                <option value="Marracuene">Marracuene</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="rota_destino">Rota de Destino:</label>
                            <select id="rota_destino" name="rota_destino" required>
                                <option value="">Selecione o destino</option>
                                <option value="P. Combatentes">P. Combatentes</option>
                                <option value="Albasine">Albasine</option>
                                <option value="Marracuene">Marracuene</option>
                                <option value="Matola">Matola</option>
                                <option value="Zimpeto">Zimpeto</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="pontos_atuacao">Pontos de Atuação:</label>
                            <select id="pontos_atuacao" name="pontos_atuacao" required>
                                <option value="">Selecione os pontos</option>
                                <option value="Maputo Cidade">Maputo Cidade</option>
                                <option value="Maputo Província">Maputo Província</option>
                                <option value="Gaza">Gaza</option>
                                <option value="Inhambane">Inhambane</option>
                                <option value="Sofala">Sofala</option>
                                <option value="Outra Cidade">Outra Cidade</option>
                            </select>
                        </div>
                    </div>
                    
                    <button type="submit" name="cadastrar_viatura" class="btn btn-success">
                        <i class="fas fa-plus-circle"></i> Cadastrar Viatura
                    </button>
                </form>
            </div>
            
            <!-- Últimas Viaturas Cadastradas -->
            <?php if ($result_viaturas_lista->num_rows > 0): ?>
            <div class="tabela-container">
                <h3 style="padding: 15px; margin: 0; color: var(--primary-blue);">
                    <i class="fas fa-list"></i> Últimas Viaturas Cadastradas
                </h3>
                <table>
                    <thead>
                        <tr>
                            <th>Matrícula</th>
                            <th>Marca/Modelo</th>
                            <th>Tipo</th>
                            <th>Cor</th>
                            <th>Capacidade</th>
                            <th>Ano</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($viatura = $result_viaturas_lista->fetch_assoc()): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($viatura['matricula']); ?></strong></td>
                            <td>
                                <?php echo htmlspecialchars($viatura['marca'] ?? 'N/A'); ?>
                                <?php if (!empty($viatura['modelo'])): ?>
                                <br><small><?php echo htmlspecialchars($viatura['modelo']); ?></small>
                                <?php endif; ?>
                            </td>
                            <td><?php echo htmlspecialchars($viatura['tipo_veiculo']); ?></td>
                            <td><?php echo htmlspecialchars($viatura['cor']); ?></td>
                            <td><?php echo htmlspecialchars($viatura['capacidade']); ?> lugares</td>
                            <td><?php echo htmlspecialchars($viatura['ano_fabrico'] ?? ''); ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </main>
    </div>

    <script>
        // Validação do formulário
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.querySelector('form');
            
            form.addEventListener('submit', function(e) {
                const anoFabrico = document.getElementById('ano_fabrico').value;
                const capacidade = document.getElementById('capacidade').value;
                
                if (anoFabrico < 1990 || anoFabrico > new Date().getFullYear()) {
                    alert('Por favor, insira um ano de fabrico válido (entre 1990 e ' + new Date().getFullYear() + ')');
                    e.preventDefault();
                    return false;
                }
                
                if (capacidade < 1 || capacidade > 100) {
                    alert('Por favor, insira uma capacidade válida (entre 1 e 100 lugares)');
                    e.preventDefault();
                    return false;
                }
            });
        });
    </script>
</body>
</html>