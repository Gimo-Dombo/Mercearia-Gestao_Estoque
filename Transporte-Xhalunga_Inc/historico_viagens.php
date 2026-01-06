<?php
include 'database.php';
session_start();

// Verificar se o usuário está autenticado
if (!isset($_SESSION['tipo_usuario']) || !in_array($_SESSION['tipo_usuario'], ['motorista', 'cobrador', 'proprietario'])) {
    header('Location: login.php');
    exit();
}

$tipoUsuario = $_SESSION['tipo_usuario'];
$usuarioId = $_SESSION['usuario_id'];
$nomeUsuario = $_SESSION['nome'] ?? 'Utilizador';

// Processar filtros
$filtro_data_inicio = $_GET['data_inicio'] ?? '';
$filtro_data_fim = $_GET['data_fim'] ?? '';
$filtro_status = $_GET['status'] ?? '';
$filtro_rota = $_GET['rota'] ?? '';

// Construir a consulta base
$sql = "
    SELECT 
        t.id, 
        r.nome_rota, 
        r.ponto_partida, 
        r.ponto_destino, 
        r.distancia,
        v.matricula,
        v.marca,
        v.modelo,
        t.data_viagem, 
        t.hora_inicio, 
        t.hora_fim, 
        t.status,
        t.passageiros,
        t.receita,
        u.nome as motorista,
        TIMEDIFF(t.hora_fim, t.hora_inicio) as duracao
    FROM tarefas t
    JOIN rota r ON t.rota_id = r.id
    JOIN viaturas v ON t.viatura_id = v.id
    LEFT JOIN usuarios u ON t.usuario_id = u.id
    WHERE t.status = 'Concluída'
";

// Aplicar filtros adicionais com base no tipo de usuário
if ($tipoUsuario === 'motorista' || $tipoUsuario === 'cobrador') {
    $sql .= " AND t.usuario_id = '$usuarioId'";
}

// Aplicar filtros do formulário
if (!empty($filtro_data_inicio)) {
    $sql .= " AND t.data_viagem >= '$filtro_data_inicio'";
}

if (!empty($filtro_data_fim)) {
    $sql .= " AND t.data_viagem <= '$filtro_data_fim'";
}

if (!empty($filtro_status) && $filtro_status !== 'todos') {
    $sql .= " AND t.status = '$filtro_status'";
}

if (!empty($filtro_rota) && $filtro_rota !== 'todas') {
    $sql .= " AND r.id = '$filtro_rota'";
}

$sql .= " ORDER BY t.data_viagem DESC, t.hora_inicio DESC";

$result = mysqli_query($conn, $sql);

// Buscar rotas para o filtro
$sqlRotas = "SELECT id, nome_rota FROM rota ORDER BY nome_rota";
$resultRotas = mysqli_query($conn, $sqlRotas);

// Calcular estatísticas
$sqlEstatisticas = "
    SELECT 
        COUNT(*) as total_viagens,
        SUM(t.receita) as total_receita,
        SUM(r.distancia) as total_distancia,
        AVG(r.distancia) as media_distancia,
        AVG(t.receita) as media_receita
    FROM tarefas t
    JOIN rota r ON t.rota_id = r.id
    WHERE t.status = 'Concluída'
";

if ($tipoUsuario === 'motorista' || $tipoUsuario === 'cobrador') {
    $sqlEstatisticas .= " AND t.usuario_id = '$usuarioId'";
}

if (!empty($filtro_data_inicio)) {
    $sqlEstatisticas .= " AND t.data_viagem >= '$filtro_data_inicio'";
}

if (!empty($filtro_data_fim)) {
    $sqlEstatisticas .= " AND t.data_viagem <= '$filtro_data_fim'";
}

$resultEstatisticas = mysqli_query($conn, $sqlEstatisticas);
$estatisticas = mysqli_fetch_assoc($resultEstatisticas);

// Buscar dados para gráficos
$sqlGraficoMensal = "
    SELECT 
        DATE_FORMAT(t.data_viagem, '%Y-%m') as mes,
        COUNT(*) as quantidade,
        SUM(t.receita) as receita
    FROM tarefas t
    WHERE t.status = 'Concluída'
";

if ($tipoUsuario === 'motorista' || $tipoUsuario === 'cobrador') {
    $sqlGraficoMensal .= " AND t.usuario_id = '$usuarioId'";
}

$sqlGraficoMensal .= " GROUP BY mes ORDER BY mes DESC LIMIT 6";
$resultGraficoMensal = mysqli_query($conn, $sqlGraficoMensal);
$dadosGraficoMensal = mysqli_fetch_all($resultGraficoMensal, MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Histórico de Viagens - Xhalunga Transportes</title>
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

        /* Filtros */
        .filtros-container {
            background-color: var(--white);
            border-radius: var(--radius);
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: var(--shadow);
        }

        .filtros-container h3 {
            color: var(--primary-blue);
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--light-blue);
        }

        .filtros {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 20px;
        }

        .filtro-item {
            display: flex;
            flex-direction: column;
        }

        .filtro-item label {
            font-weight: 500;
            margin-bottom: 8px;
            color: var(--dark-gray);
        }

        .filtro-item input, .filtro-item select {
            padding: 10px;
            border: 1px solid var(--medium-gray);
            border-radius: var(--radius);
            transition: var(--transition);
        }

        .filtro-item input:focus, .filtro-item select:focus {
            outline: none;
            border-color: var(--primary-blue);
            box-shadow: 0 0 0 3px rgba(26, 75, 140, 0.1);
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

        .badge-concluida {
            background-color: rgba(40, 167, 69, 0.2);
            color: var(--success);
        }

        /* Gráficos */
        .graficos-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
            gap: 20px;
            margin-bottom: 25px;
        }

        .grafico-card {
            background-color: var(--white);
            border-radius: var(--radius);
            padding: 20px;
            box-shadow: var(--shadow);
        }

        .grafico-card h3 {
            color: var(--primary-blue);
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--light-blue);
        }

        /* Paginação */
        .paginacao {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin-top: 20px;
        }

        .paginacao a, .paginacao span {
            padding: 8px 15px;
            border-radius: var(--radius);
            background-color: var(--white);
            color: var(--primary-blue);
            text-decoration: none;
            border: 1px solid var(--medium-gray);
            transition: var(--transition);
        }

        .paginacao a:hover {
            background-color: var(--primary-blue);
            color: var(--white);
        }

        .paginacao .ativa {
            background-color: var(--primary-blue);
            color: var(--white);
            border-color: var(--primary-blue);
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
            
            .filtros {
                grid-template-columns: 1fr;
            }
            
            .graficos-container {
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
        <h1><i class="fas fa-history"></i> Xhalunga Transportes</h1>
        <div class="user-info">
            <span>Bem-vindo, <?php echo htmlspecialchars($nomeUsuario); ?> (<?php echo ucfirst($tipoUsuario); ?>)</span>
            <a href="index.php?logout=true"><i class="fas fa-sign-out-alt"></i> Sair</a>
        </div>
    </header>
    
    <div class="main-container">
        <aside class="sidebar">
            <ul>
                <li><a href="confirmar_reservas2.php"><i class="fas fa-check-circle"></i> Confirmar Reservas</a></li>
                <li><a href="view_schedule.php"><i class="fas fa-calendar-alt"></i> Minha Agenda</a></li>
                <li><a href="registo_pagamento.php"><i class="fas fa-money-bill-wave"></i> Registar Pagamentos</a></li>
                <li><a href="api_rota2.php"><i class="fas fa-route"></i> Gestão de Rotas</a></li>
                <li><a href="visualizar_viagens.php"><i class="fas fa-eye"></i> Visualizar Viagens</a></li>
                <li><a href="historico_viagens.php" class="active"><i class="fas fa-history"></i> Histórico de Viagens</a></li>
                <li><a href="listar_notificacoes.php"><i class="fas fa-bell"></i> Notificações</a></li>
                <li><a href="dashboard_motorista1.php"><i class="fas fa-user"></i> Meu Perfil</a></li>
            </ul>
        </aside>
        
        <main class="content">
            <section class="welcome-section">
                <h2>Histórico de Viagens</h2>
                <h6>Consulte e analise todas as viagens concluídas</h6>
            </section>
            
            <!-- Cards de Estatísticas -->
            <div class="cards-container">
                <div class="card">
                    <h3>Total de Viagens</h3>
                    <div class="stats-number"><?php echo $estatisticas['total_viagens'] ?? 0; ?></div>
                    <div class="stats-label">Viagens realizadas</div>
                </div>
                
                <div class="card">
                    <h3>Receita Total</h3>
                    <div class="stats-number"><?php echo number_format($estatisticas['total_receita'] ?? 0, 2, ',', ' '); ?> MT</div>
                    <div class="stats-label">Valor acumulado</div>
                </div>
                
                <div class="card">
                    <h3>Distância Total</h3>
                    <div class="stats-number"><?php echo number_format($estatisticas['total_distancia'] ?? 0, 0, ',', ' '); ?> km</div>
                    <div class="stats-label">Quilómetros percorridos</div>
                </div>
                
                <div class="card">
                    <h3>Média por Viagem</h3>
                    <div class="stats-number"><?php echo number_format($estatisticas['media_receita'] ?? 0, 2, ',', ' '); ?> MT</div>
                    <div class="stats-label">Receita média</div>
                </div>
            </div>
            
            <!-- Filtros -->
            <div class="filtros-container">
                <h3><i class="fas fa-filter"></i> Filtrar Histórico</h3>
                <form method="GET" action="">
                    <div class="filtros">
                        <div class="filtro-item">
                            <label for="data_inicio">Data de Início</label>
                            <input type="date" id="data_inicio" name="data_inicio" value="<?php echo htmlspecialchars($filtro_data_inicio); ?>">
                        </div>
                        
                        <div class="filtro-item">
                            <label for="data_fim">Data de Fim</label>
                            <input type="date" id="data_fim" name="data_fim" value="<?php echo htmlspecialchars($filtro_data_fim); ?>">
                        </div>
                        
                        <div class="filtro-item">
                            <label for="rota">Rota</label>
                            <select id="rota" name="rota">
                                <option value="todas">Todas as Rotas</option>
                                <?php while ($rota = mysqli_fetch_assoc($resultRotas)): ?>
                                    <option value="<?php echo $rota['id']; ?>" <?php echo ($filtro_rota == $rota['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($rota['nome_rota']); ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        
                        <div class="filtro-item">
                            <label for="status">Status</label>
                            <select id="status" name="status">
                                <option value="todos" <?php echo ($filtro_status === 'todos') ? 'selected' : ''; ?>>Todos os Status</option>
                                <option value="Concluída" <?php echo ($filtro_status === 'Concluída') ? 'selected' : ''; ?>>Concluída</option>
                                <option value="Cancelada" <?php echo ($filtro_status === 'Cancelada') ? 'selected' : ''; ?>>Cancelada</option>
                            </select>
                        </div>
                    </div>
                    
                    <div style="margin-top: 20px; display: flex; gap: 10px;">
                        <button type="submit" class="btn">
                            <i class="fas fa-search"></i> Aplicar Filtros
                        </button>
                        <a href="historico_viagens.php" class="btn btn-warning">
                            <i class="fas fa-times"></i> Limpar Filtros
                        </a>
                        <button type="button" class="btn btn-success" onclick="exportarParaExcel()">
                            <i class="fas fa-file-excel"></i> Exportar para Excel
                        </button>
                    </div>
                </form>
            </div>
            
            <!-- Gráficos -->
            <div class="graficos-container">
                <div class="grafico-card">
                    <h3>Viagens por Mês (Últimos 6 meses)</h3>
                    <canvas id="graficoViagensMensal" height="250"></canvas>
                </div>
                
                <div class="grafico-card">
                    <h3>Receita por Mês (Últimos 6 meses)</h3>
                    <canvas id="graficoReceitaMensal" height="250"></canvas>
                </div>
            </div>
            
            <!-- Tabela de Histórico -->
            <div class="tabela-container">
                <h3 style="padding: 15px; margin: 0; color: var(--primary-blue);">
                    <i class="fas fa-list"></i> Histórico de Viagens
                </h3>
                
                <?php if ($result && mysqli_num_rows($result) > 0): ?>
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Rota</th>
                                <th>Partida → Destino</th>
                                <th>Distância</th>
                                <th>Data</th>
                                <th>Horário</th>
                                <th>Duração</th>
                                <th>Veículo</th>
                                <th>Passageiros</th>
                                <th>Receita</th>
                                <th>Motorista</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($viagem = mysqli_fetch_assoc($result)): ?>
                                <tr>
                                    <td><?php echo $viagem['id']; ?></td>
                                    <td><?php echo htmlspecialchars($viagem['nome_rota']); ?></td>
                                    <td>
                                        <div><strong><?php echo htmlspecialchars($viagem['ponto_partida']); ?></strong></div>
                                        <div>→ <?php echo htmlspecialchars($viagem['ponto_destino']); ?></div>
                                    </td>
                                    <td><?php echo number_format($viagem['distancia'], 1); ?> km</td>
                                    <td><?php echo date('d/m/Y', strtotime($viagem['data_viagem'])); ?></td>
                                    <td>
                                        <div><?php echo substr($viagem['hora_inicio'], 0, 5); ?></div>
                                        <div>às <?php echo substr($viagem['hora_fim'], 0, 5); ?></div>
                                    </td>
                                    <td><?php echo substr($viagem['duracao'], 0, 5); ?></td>
                                    <td>
                                        <div><?php echo htmlspecialchars($viagem['matricula']); ?></div>
                                        <small><?php echo htmlspecialchars($viagem['marca']); ?> <?php echo htmlspecialchars($viagem['modelo']); ?></small>
                                    </td>
                                    <td><?php echo $viagem['passageiros'] ?? 'N/A'; ?></td>
                                    <td><strong><?php echo number_format($viagem['receita'] ?? 0, 2, ',', ' '); ?> MT</strong></td>
                                    <td><?php echo htmlspecialchars($viagem['motorista'] ?? 'N/A'); ?></td>
                                    <td>
                                        <span class="badge badge-<?php echo strtolower($viagem['status']); ?>">
                                            <?php echo $viagem['status']; ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <table>
                        <tr>
                            <td class="no-data">Nenhuma viagem encontrada com os filtros aplicados.</td>
                        </tr>
                    </table>
                <?php endif; ?>
            </div>
            
            <!-- Paginação -->
            <div class="paginacao">
                <a href="#"><i class="fas fa-chevron-left"></i> Anterior</a>
                <a href="#" class="ativa">1</a>
                <a href="#">2</a>
                <a href="#">3</a>
                <span>...</span>
                <a href="#">10</a>
                <a href="#">Próxima <i class="fas fa-chevron-right"></i></a>
            </div>
        </main>
    </div>

    <script>
        // Dados para os gráficos
        const dadosViagensMensal = [
            <?php 
            foreach ($dadosGraficoMensal as $dado): 
                $mes = DateTime::createFromFormat('Y-m', $dado['mes'])->format('m/Y');
            ?>
            { mes: '<?php echo $mes; ?>', quantidade: <?php echo $dado['quantidade']; ?> },
            <?php endforeach; ?>
        ];
        
        const dadosReceitaMensal = [
            <?php 
            foreach ($dadosGraficoMensal as $dado): 
                $mes = DateTime::createFromFormat('Y-m', $dado['mes'])->format('m/Y');
            ?>
            { mes: '<?php echo $mes; ?>', receita: <?php echo $dado['receita']; ?> },
            <?php endforeach; ?>
        ];
        
        // Inicializar gráficos quando a página carregar
        document.addEventListener('DOMContentLoaded', function() {
            // Gráfico de viagens por mês
            const ctxViagens = document.getElementById('graficoViagensMensal').getContext('2d');
            new Chart(ctxViagens, {
                type: 'bar',
                data: {
                    labels: dadosViagensMensal.map(item => item.mes),
                    datasets: [{
                        label: 'Número de Viagens',
                        data: dadosViagensMensal.map(item => item.quantidade),
                        backgroundColor: 'rgba(26, 75, 140, 0.7)',
                        borderColor: 'rgba(26, 75, 140, 1)',
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    scales: {
                        y: {
                            beginAtZero: true,
                            title: {
                                display: true,
                                text: 'Número de Viagens'
                            }
                        },
                        x: {
                            title: {
                                display: true,
                                text: 'Mês/Ano'
                            }
                        }
                    }
                }
            });
            
            // Gráfico de receita por mês
            const ctxReceita = document.getElementById('graficoReceitaMensal').getContext('2d');
            new Chart(ctxReceita, {
                type: 'line',
                data: {
                    labels: dadosReceitaMensal.map(item => item.mes),
                    datasets: [{
                        label: 'Receita (MT)',
                        data: dadosReceitaMensal.map(item => item.receita),
                        backgroundColor: 'rgba(40, 167, 69, 0.2)',
                        borderColor: 'rgba(40, 167, 69, 1)',
                        borderWidth: 2,
                        fill: true,
                        tension: 0.3
                    }]
                },
                options: {
                    responsive: true,
                    scales: {
                        y: {
                            beginAtZero: true,
                            title: {
                                display: true,
                                text: 'Receita (MT)'
                            }
                        },
                        x: {
                            title: {
                                display: true,
                                text: 'Mês/Ano'
                            }
                        }
                    }
                }
            });
        });
        
        // Função para exportar dados para Excel
        function exportarParaExcel() {
            // Criar uma tabela temporária com os dados
            let table = document.createElement('table');
            let thead = document.createElement('thead');
            let tbody = document.createElement('tbody');
            
            // Adicionar cabeçalho
            let headerRow = document.createElement('tr');
            document.querySelectorAll('.tabela-container table thead th').forEach(th => {
                let cell = document.createElement('th');
                cell.textContent = th.textContent;
                headerRow.appendChild(cell);
            });
            thead.appendChild(headerRow);
            table.appendChild(thead);
            
            // Adicionar dados
            document.querySelectorAll('.tabela-container table tbody tr').forEach(tr => {
                let row = document.createElement('tr');
                tr.querySelectorAll('td').forEach(td => {
                    let cell = document.createElement('td');
                    cell.textContent = td.textContent;
                    row.appendChild(cell);
                });
                tbody.appendChild(row);
            });
            table.appendChild(tbody);
            
            // Converter para CSV
            let csv = [];
            for (let i = 0; i < table.rows.length; i++) {
                let row = [];
                for (let j = 0; j < table.rows[i].cells.length; j++) {
                    row.push('"' + table.rows[i].cells[j].textContent + '"');
                }
                csv.push(row.join(','));
            }
            csv = csv.join('\n');
            
            // Criar e baixar o arquivo
            let blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
            let link = document.createElement('a');
            let url = URL.createObjectURL(blob);
            link.setAttribute('href', url);
            link.setAttribute('download', 'historico_viagens_' + new Date().toISOString().slice(0, 10) + '.csv');
            link.style.visibility = 'hidden';
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        }
        
        // Aplicar validação de datas nos filtros
        document.getElementById('data_inicio').addEventListener('change', function() {
            const dataFim = document.getElementById('data_fim');
            if (this.value && dataFim.value && this.value > dataFim.value) {
                alert('A data de início não pode ser posterior à data de fim.');
                this.value = '';
            }
        });
        
        document.getElementById('data_fim').addEventListener('change', function() {
            const dataInicio = document.getElementById('data_inicio');
            if (this.value && dataInicio.value && this.value < dataInicio.value) {
                alert('A data de fim não pode ser anterior à data de início.');
                this.value = '';
            }
        });
    </script>
</body>
</html>