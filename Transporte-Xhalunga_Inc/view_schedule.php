<?php
include 'database.php';
session_start();

if (!in_array($_SESSION['tipo_usuario'], ['motorista', 'cobrador', 'proprietario'])) {
    header('Location: login.php');
    exit();
}

$userId = $_SESSION['usuario_id'];
$userType = $_SESSION['tipo_usuario'];

// Buscar informações do usuário
$userSql = "SELECT nome, foto_perfil FROM usuarios WHERE id = $userId";
$userResult = mysqli_query($conn, $userSql);
$userData = mysqli_fetch_assoc($userResult);
$_SESSION['nome'] = $userData['nome'];
$_SESSION['foto_perfil'] = $userData['foto_perfil'] ?? 'imagens/al-elmes-Ri7fRm0PRCc-unsplash.jpg';

// Modificando a consulta SQL para incluir o JOIN com a tabela 'rota'
$sql = "SELECT t.id as tarefa_id, t.rota_id, t.data_viagem, t.hora_inicio, t.hora_fim, 
               t.status, r.nome_rota, r.ponto_partida, r.ponto_destino, v.modelo, v.matricula
        FROM tarefas t
        JOIN rota r ON t.rota_id = r.id
        JOIN viaturas v ON t.viatura_id = v.id
        WHERE t.usuario_id = $userId
        ORDER BY t.data_viagem DESC, t.hora_inicio DESC";

$result = mysqli_query($conn, $sql);

// Processar mudança de status
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['alterar_status'])) {
    $tarefa_id = intval($_POST['tarefa_id']);
    $novo_status = mysqli_real_escape_string($conn, $_POST['novo_status']);
    
    if ($tarefa_id > 0) {
        $updateSql = "UPDATE tarefas SET status = '$novo_status' WHERE id = $tarefa_id AND usuario_id = $userId";
        if (mysqli_query($conn, $updateSql)) {
            $success_msg = "Status da tarefa atualizado com sucesso!";
            // Recarregar os dados
            $result = mysqli_query($conn, $sql);
        } else {
            $error_msg = "Erro ao atualizar o status: " . mysqli_error($conn);
        }
    }
}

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
    <title>Minha Agenda - Xhalunga Transportes</title>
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

        /* Filtros */
        .filtros {
            display: flex;
            gap: 15px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }

        .filtro-item {
            background-color: var(--white);
            padding: 10px 15px;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .filtro-item select, .filtro-item input {
            border: 1px solid var(--medium-gray);
            padding: 8px;
            border-radius: var(--radius);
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

        .status {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 500;
        }

        .status-pendente {
            background-color: rgba(255, 193, 7, 0.2);
            color: var(--warning);
        }

        .status-andamento {
            background-color: rgba(23, 162, 184, 0.2);
            color: var(--info);
        }

        .status-concluida {
            background-color: rgba(40, 167, 69, 0.2);
            color: var(--success);
        }

        .status-cancelada {
            background-color: rgba(220, 53, 69, 0.2);
            color: var(--danger);
        }

        .btn {
            background-color: var(--primary-blue);
            color: var(--white);
            border: none;
            padding: 8px 15px;
            border-radius: var(--radius);
            cursor: pointer;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 5px;
            font-size: 0.9rem;
        }

        .btn:hover {
            background-color: var(--secondary-blue);
        }

        .btn-sm {
            padding: 5px 10px;
            font-size: 0.8rem;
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

        /* Formulário de status */
        .form-status {
            display: flex;
            gap: 10px;
            align-items: center;
        }

        .form-status select {
            padding: 5px;
            border: 1px solid var(--medium-gray);
            border-radius: var(--radius);
        }

        /* Estatísticas */
        .estatisticas {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 25px;
        }

        .estatistica-item {
            background-color: var(--white);
            padding: 20px;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            text-align: center;
        }

        .estatistica-numero {
            font-size: 2rem;
            font-weight: bold;
            color: var(--primary-blue);
            margin-bottom: 5px;
        }

        .estatistica-label {
            color: var(--dark-gray);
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
            
            .filtros {
                flex-direction: column;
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
        <h1><i class="fas fa-calendar-alt"></i> Xhalunga Transportes</h1>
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
                <li><a href="view_schedule.php" class="active"><i class="fas fa-calendar-alt"></i> Minha Agenda</a></li>
                <li><a href="registo_pagamento.php"><i class="fas fa-money-bill-wave"></i> Registar Pagamentos</a></li>
                <li><a href="api_rota2.php"><i class="fas fa-route"></i> API de Rotas</a></li>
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
                <h2>Minha Agenda</h2>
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

            <!-- Estatísticas -->
            <div class="estatisticas">
                <?php
                // Calcular estatísticas
                $total_tarefas = 0;
                $pendentes = 0;
                $andamento = 0;
                $concluidas = 0;
                
                if ($result) {
                    $tarefas = mysqli_fetch_all($result, MYSQLI_ASSOC);
                    $total_tarefas = count($tarefas);
                    
                    foreach ($tarefas as $tarefa) {
                        switch ($tarefa['status']) {
                            case 'pendente':
                                $pendentes++;
                                break;
                            case 'andamento':
                                $andamento++;
                                break;
                            case 'concluída':
                                $concluidas++;
                                break;
                        }
                    }
                    
                    // Reposicionar o ponteiro do resultado
                    mysqli_data_seek($result, 0);
                }
                ?>
                <div class="estatistica-item">
                    <div class="estatistica-numero"><?php echo $total_tarefas; ?></div>
                    <div class="estatistica-label">Total de Tarefas</div>
                </div>
                <div class="estatistica-item">
                    <div class="estatistica-numero"><?php echo $pendentes; ?></div>
                    <div class="estatistica-label">Pendentes</div>
                </div>
                <div class="estatistica-item">
                    <div class="estatistica-numero"><?php echo $andamento; ?></div>
                    <div class="estatistica-label">Em Andamento</div>
                </div>
                <div class="estatistica-item">
                    <div class="estatistica-numero"><?php echo $concluidas; ?></div>
                    <div class="estatistica-label">Concluídas</div>
                </div>
            </div>

            <!-- Filtros -->
            <div class="filtros">
                <div class="filtro-item">
                    <i class="fas fa-filter"></i>
                    <select id="filtro-status">
                        <option value="">Todos os status</option>
                        <option value="pendente">Pendente</option>
                        <option value="andamento">Em andamento</option>
                        <option value="concluída">Concluída</option>
                        <option value="cancelada">Cancelada</option>
                    </select>
                </div>
                <div class="filtro-item">
                    <i class="fas fa-calendar"></i>
                    <input type="date" id="filtro-data">
                </div>
                <div class="filtro-item">
                    <i class="fas fa-search"></i>
                    <input type="text" id="filtro-pesquisa" placeholder="Pesquisar...">
                </div>
            </div>

            <!-- Tabela de Tarefas -->
            <div class="tabela-container">
                <table>
                    <thead>
                        <tr>
                            <th>Data</th>
                            <th>Rota</th>
                            <th>Partida → Destino</th>
                            <th>Horário</th>
                            <th>Viatura</th>
                            <th>Status</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($result) > 0): ?>
                            <?php while ($row = mysqli_fetch_assoc($result)): 
                                $dataFormatada = date('d/m/Y', strtotime($row['data_viagem'] ?? ''));
                                $horaInicio = date('H:i', strtotime($row['hora_inicio'] ?? ''));
                                $horaFim = date('H:i', strtotime($row['hora_fim'] ?? ''));
                                $statusClass = 'status-' . $row['status'];
                            ?>
                            <tr>
                                <td><?php echo $dataFormatada; ?></td>
                                <td><?php echo htmlspecialchars($row['nome_rota'] ?? ''); ?></td>
                                <td><?php echo htmlspecialchars($row['ponto_partida']); ?> → <?php echo htmlspecialchars($row['ponto_destino']); ?></td>
                                <td><?php echo $horaInicio; ?> - <?php echo $horaFim; ?></td>
                                <td><?php echo htmlspecialchars($row['modelo']); ?> (<?php echo htmlspecialchars($row['matricula']); ?>)</td>
                                <td><span class="status <?php echo $statusClass; ?>"><?php echo ucfirst($row['status']); ?></span></td>
                                <td>
                                    <form method="POST" class="form-status">
                                        <input type="hidden" name="tarefa_id" value="<?php echo $row['tarefa_id']; ?>">
                                        <select name="novo_status">
                                            <option value="pendente" <?php echo $row['status'] == 'pendente' ? 'selected' : ''; ?>>Pendente</option>
                                            <option value="andamento" <?php echo $row['status'] == 'andamento' ? 'selected' : ''; ?>>Em andamento</option>
                                            <option value="concluída" <?php echo $row['status'] == 'concluída' ? 'selected' : ''; ?>>Concluída</option>
                                            <option value="cancelada" <?php echo $row['status'] == 'cancelada' ? 'selected' : ''; ?>>Cancelada</option>
                                        </select>
                                        <button type="submit" name="alterar_status" class="btn btn-sm">Alterar</button>
                                    </form>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" style="text-align: center;">Nenhuma tarefa encontrada.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>

    <script>
        // Funcionalidade de filtros
        document.addEventListener('DOMContentLoaded', function() {
            const filtroStatus = document.getElementById('filtro-status');
            const filtroData = document.getElementById('filtro-data');
            const filtroPesquisa = document.getElementById('filtro-pesquisa');
            const linhasTabela = document.querySelectorAll('tbody tr');
            
            function aplicarFiltros() {
                const statusVal = filtroStatus.value.toLowerCase();
                const dataVal = filtroData.value;
                const pesquisaVal = filtroPesquisa.value.toLowerCase();
                
                linhasTabela.forEach(linha => {
                    let exibir = true;
                    const status = linha.querySelector('.status').textContent.toLowerCase();
                    const data = linha.cells[0].textContent;
                    const dataISO = converterDataParaISO(data);
                    const texto = linha.textContent.toLowerCase();
                    
                    if (statusVal && status !== statusVal) {
                        exibir = false;
                    }
                    
                    if (dataVal && dataISO !== dataVal) {
                        exibir = false;
                    }
                    
                    if (pesquisaVal && !texto.includes(pesquisaVal)) {
                        exibir = false;
                    }
                    
                    linha.style.display = exibir ? '' : 'none';
                });
            }
            
            function converterDataParaISO(data) {
                // Converte data no formato dd/mm/aaaa para aaaa-mm-dd
                const partes = data.split('/');
                if (partes.length === 3) {
                    return `${partes[2]}-${partes[1]}-${partes[0]}`;
                }
                return '';
            }
            
            filtroStatus.addEventListener('change', aplicarFiltros);
            filtroData.addEventListener('change', aplicarFiltros);
            filtroPesquisa.addEventListener('input', aplicarFiltros);
        });
    </script>
</body>
</html>
<?php mysqli_close($conn); ?>