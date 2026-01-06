<?php
// Inclui o arquivo de conexão com o banco de dados
include 'database.php';
session_start();

// Verificar se o usuário está autenticado
if (!isset($_SESSION['tipo_usuario']) || ($_SESSION['tipo_usuario'] !== 'admin' && $_SESSION['tipo_usuario'] !== 'proprietario')) {
    header('Location: login.php');
    exit();
}

$usuario_id = $_SESSION['usuario_id'];
$tipo_usuario = $_SESSION['tipo_usuario'];
$nome_usuario = $_SESSION['nome'];

// Filtros
$filtro_data_inicio = isset($_GET['data_inicio']) ? $_GET['data_inicio'] : date('Y-m-01');
$filtro_data_fim = isset($_GET['data_fim']) ? $_GET['data_fim'] : date('Y-m-t');
$filtro_viatura = isset($_GET['viatura_id']) ? intval($_GET['viatura_id']) : '';

// Consulta base
$sql = "SELECT 
            r.viatura_id, 
            v.matricula,
            v.tipo_veiculo,
            COUNT(*) AS total_passageiros, 
            SUM(r.preco) AS faturamento,
            MIN(r.passageiro_nome) AS passageiro_nome_exemplo,
            MIN(r.data_reserva) AS primeira_reserva,
            MAX(r.data_confirmacao) AS ultima_confirmacao,
            MIN(rt.ponto_partida) AS ponto_partida,
            MIN(rt.ponto_destino) AS ponto_destino,
            MIN(u.nome) as motorista_nome
        FROM reserva r
        LEFT JOIN viaturas v ON r.viatura_id = v.id
        LEFT JOIN rota rt ON r.rota_id = rt.id
        LEFT JOIN usuarios u ON r.motorista_id = u.id
        WHERE r.status = 'confirmada'";

// Aplicar filtros
if (!empty($filtro_data_inicio) && !empty($filtro_data_fim)) {
    $sql .= " AND r.data_confirmacao BETWEEN '$filtro_data_inicio' AND '$filtro_data_fim 23:59:59'";
}

if (!empty($filtro_viatura)) {
    $sql .= " AND r.viatura_id = $filtro_viatura";
}

// Agrupar apenas por viatura (mais lógico para relatório de faturamento)
$sql .= " GROUP BY r.viatura_id
          ORDER BY faturamento DESC";
$result = mysqli_query($conn, $sql);

// Consulta para totais gerais
$sql_totais = "SELECT 
                COUNT(*) AS total_reservas,
                SUM(preco) AS faturamento_total,
                COUNT(DISTINCT viatura_id) AS viaturas_ativas
               FROM reserva 
               WHERE status = 'confirmada'";

if (!empty($filtro_data_inicio) && !empty($filtro_data_fim)) {
    $sql_totais .= " AND data_confirmacao BETWEEN '$filtro_data_inicio' AND '$filtro_data_fim 23:59:59'";
}

if (!empty($filtro_viatura)) {
    $sql_totais .= " AND viatura_id = $filtro_viatura";
}

$result_totais = mysqli_query($conn, $sql_totais);
$totais = mysqli_fetch_assoc($result_totais);

// Consulta para lista de viaturas para o filtro
$sql_viaturas = "SELECT id, matricula, tipo_veiculo FROM viaturas ORDER BY matricula";
$result_viaturas = mysqli_query($conn, $sql_viaturas);

// Código de logout
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: index.php');
    exit();
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Relatório de Reservas - Xhalunga Transportes</title>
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

        .filtros-form {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            align-items: end;
        }

        .form-group {
            margin-bottom: 0;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: var(--dark-gray);
        }

        .form-group input, .form-group select {
            width: 100%;
            padding: 12px;
            border: 1px solid var(--medium-gray);
            border-radius: var(--radius);
            transition: var(--transition);
        }

        .form-group input:focus, .form-group select:focus {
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
            text-decoration: none;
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
            
            .filtros-form {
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

        /* Export buttons */
        .export-buttons {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
        }

        /* Print styles */
        @media print {
            .top-bar, .sidebar, .filtros-container, .btn, .export-buttons {
                display: none !important;
            }
            
            .main-container {
                display: block;
            }
            
            .content {
                padding: 0;
            }
            
            .welcome-section {
                background: none;
                color: black;
                padding: 0;
                margin-bottom: 20px;
            }
            
            .welcome-section h2 {
                color: black;
            }
            
            .cards-container {
                display: none;
            }
            
            .tabela-container {
                box-shadow: none;
                border: 1px solid #ddd;
            }
            
            body {
                background-color: white;
                font-size: 12px;
            }
        }
    </style>
</head>
<body>
    <header class="top-bar">
        <h1><i class="fas fa-chart-line"></i> Xhalunga Transportes</h1>
        <div class="user-info">
            <img src="<?php echo htmlspecialchars($_SESSION['foto_perfil'] ?? 'imagens/al-elmes-Ri7fRm0PRCc-unsplash.jpg'); ?>" alt="Foto do Usuário" class="profile-img-small">
            <span>Bem-vindo, <?php echo htmlspecialchars($nome_usuario); ?> (<?php echo ucfirst($tipo_usuario); ?>)</span>
            <a href="?logout=true"><i class="fas fa-sign-out-alt"></i> Sair</a>
        </div>
    </header>
    
    <div class="main-container">
        <aside class="sidebar">
            <ul>
                <li><a href="proprietario_dashboardExp.php"><i class="fas fa-tachometer-alt"></i> Visão Geral</a></li>
                <li><a href="painel_administrativo.php"><i class="fas fa-cogs"></i> Painel Administrativo</a></li>
                <li><a href="admin_usuarios.php"><i class="fas fa-users"></i> Administrar Utilizadores</a></li>
                <li><a href="manage_vehicles.php"><i class="fas fa-bus"></i> Gerir Veículos</a></li>
                <li><a href="api_rota2.html"><i class="fas fa-route"></i> API de Rotas</a></li>
                <li><a href="relatorio_fatura4.php" class="active"><i class="fas fa-file-invoice-dollar"></i> Relatório de Faturamento</a></li>
                <li><a href="admin_visualizar.php"><i class="fas fa-eye"></i> Visualizar</a></li>
                <li><a href="listar_notificacoes.php"><i class="fas fa-bell"></i> Notificações</a></li>
                <li><a href="admin_perfil.php"><i class="fas fa-user"></i> Meu Perfil</a></li>
                <li><a href="admin_rotas.php"><i class="fas fa-map-marked-alt"></i> Visualizar Rotas</a></li>
            </ul>
        </aside>
        
        <main class="content">
            <section class="welcome-section">
                <h2>Relatório de Reservas Confirmadas</h2>
                <h6>Analise o faturamento e o desempenho das viaturas</h6>
            </section>
            
            <!-- Cards de Estatísticas -->
            <div class="cards-container">
                <div class="card">
                    <h3><i class="fas fa-users"></i> Total de Reservas</h3>
                    <div class="stats-number"><?php echo $totais['total_reservas'] ?? 0; ?></div>
                    <div class="stats-label">Reservas confirmadas</div>
                </div>
                
                <div class="card">
                    <h3><i class="fas fa-money-bill-wave"></i> Faturamento Total</h3>
                    <div class="stats-number"><?php echo number_format($totais['faturamento_total'] ?? 0, 0, ',', '.'); ?> MZN</div>
                    <div class="stats-label">Valor total arrecadado</div>
                </div>
                
                <div class="card">
                    <h3><i class="fas fa-bus"></i> Viaturas Ativas</h3>
                    <div class="stats-number"><?php echo $totais['viaturas_ativas'] ?? 0; ?></div>
                    <div class="stats-label">Com reservas confirmadas</div>
                </div>
                
                <div class="card">
                    <h3><i class="fas fa-calendar"></i> Período</h3>
                    <div class="stats-number">
                        <?php 
                        $data_inicio = DateTime::createFromFormat('Y-m-d', $filtro_data_inicio);
                        $data_fim = DateTime::createFromFormat('Y-m-d', $filtro_data_fim);
                        echo $data_inicio ? $data_inicio->format('d/m') : ''; 
                        echo ' - ';
                        echo $data_fim ? $data_fim->format('d/m/Y') : '';
                        ?>
                    </div>
                    <div class="stats-label">Data inicial - Data final</div>
                </div>
            </div>
            
            <!-- Filtros -->
            <div class="filtros-container">
                <h3><i class="fas fa-filter"></i> Filtros</h3>
                <form method="GET" class="filtros-form">
                    <div class="form-group">
                        <label for="data_inicio">Data Início</label>
                        <input type="date" id="data_inicio" name="data_inicio" value="<?php echo $filtro_data_inicio; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="data_fim">Data Fim</label>
                        <input type="date" id="data_fim" name="data_fim" value="<?php echo $filtro_data_fim; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="viatura_id">Viatura</label>
                        <select id="viatura_id" name="viatura_id">
                            <option value="">Todas as Viaturas</option>
                            <?php while ($viatura = mysqli_fetch_assoc($result_viaturas)): ?>
                                <option value="<?php echo $viatura['id']; ?>" <?php echo ($filtro_viatura == $viatura['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($viatura['matricula'] . ' - ' . $viatura['tipo_veiculo']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <button type="submit" class="btn">
                            <i class="fas fa-search"></i> Aplicar Filtros
                        </button>
                    </div>
                </form>
            </div>
            
            <!-- Botões de Exportação -->
            <div class="export-buttons">
                <button onclick="window.print()" class="btn btn-warning">
                    <i class="fas fa-print"></i> Imprimir Relatório
                </button>
                <a href="exportar_relatorio.php?<?php echo http_build_query($_GET); ?>" class="btn btn-success">
                    <i class="fas fa-file-excel"></i> Exportar para Excel
                </a>
            </div>
            
            <!-- Tabela de Dados -->
            <div class="tabela-container">
                <table>
                    <thead>
                        <tr>
                            <th>Viatura</th>
                            <th>Tipo</th>
                            <th>Passageiro</th>
                            <th>Rota</th>
                            <th>Motorista</th>
                            <th>Data Reserva</th>
                            <th>Data Confirmação</th>
                            <th>Passageiros</th>
                            <th>Faturamento (MZN)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($result) > 0): ?>
                            <?php while ($row = mysqli_fetch_assoc($result)): ?>
                                <tr>
                                    <td>
                                        <strong><?php echo htmlspecialchars($row['matricula']); ?></strong>
                                        <div class="badge badge-success">ID: <?php echo $row['viatura_id']; ?></div>
                                    </td>
                                    <td><?php echo htmlspecialchars($row['tipo_veiculo']); ?></td>
                                    <td><?php echo htmlspecialchars($row['passageiro_nome']); ?></td>
                                    <td>
                                        <?php if (!empty($row['ponto_partida']) && !empty($row['ponto_destino'])): ?>
                                            <div><strong><?php echo htmlspecialchars($row['ponto_partida']); ?></strong></div>
                                            <div>→ <?php echo htmlspecialchars($row['ponto_destino']); ?></div>
                                        <?php else: ?>
                                            <span class="no-data">N/A</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo !empty($row['motorista_nome']) ? htmlspecialchars($row['motorista_nome']) : '<span class="no-data">N/A</span>'; ?></td>
                                    <td><?php echo date('d/m/Y H:i', strtotime($row['data_reserva'])); ?></td>
                                    <td><?php echo date('d/m/Y H:i', strtotime($row['data_confirmacao'])); ?></td>
                                    <td style="text-align: center;"><?php echo $row['total_passageiros']; ?></td>
                                    <td style="text-align: right; font-weight: bold;">
                                        <?php echo number_format($row['faturamento'], 2, ',', '.'); ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="9" class="no-data">
                                    Nenhuma reserva confirmada encontrada para os filtros aplicados.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>

    <script>
        // Configurar data fim padrão como hoje
        document.addEventListener('DOMContentLoaded', function() {
            const dataFim = document.getElementById('data_fim');
            if (dataFim && !dataFim.value) {
                const hoje = new Date();
                dataFim.value = hoje.toISOString().split('T')[0];
            }
            
            // Configurar data início padrão como primeiro dia do mês
            const dataInicio = document.getElementById('data_inicio');
            if (dataInicio && !dataInicio.value) {
                const hoje = new Date();
                const primeiroDia = new Date(hoje.getFullYear(), hoje.getMonth(), 1);
                dataInicio.value = primeiroDia.toISOString().split('T')[0];
            }
        });
    </script>
</body>
</html>