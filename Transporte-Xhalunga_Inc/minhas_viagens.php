<?php
session_start();
require 'database.php';

// Verificar se o usuário está autenticado
if (!isset($_SESSION['usuario_id'])) {
    header('Location: login.php');
    exit();
}

$usuarioId = $_SESSION['usuario_id'];
$userType = $_SESSION['tipo_usuario'] ?? 'passageiro';

// Buscar informações do usuário
$sqlUser = "SELECT nome, foto_perfil FROM usuarios WHERE id = $usuarioId";
$resultUser = mysqli_query($conn, $sqlUser);

if ($resultUser && mysqli_num_rows($resultUser) > 0) {
    $userData = mysqli_fetch_assoc($resultUser);
    $_SESSION['nome'] = $userData['nome'];
    $_SESSION['foto_perfil'] = $userData['foto_perfil'] ?? 'imagens/default-profile.jpg';
} else {
    die("Erro: Usuário não encontrado no banco de dados.");
}

// Buscar viagens do usuário
$sqlViagens = "
    SELECT 
        sv.*,
        v.modelo as viatura_modelo,
        v.matricula as viatura_matricula,
        v.tipo_veiculo,
        m.nome as motorista_nome,
        m.telefone_contacto as motorista_telefone,
        m.foto_perfil as motorista_foto
    FROM solicitacoes_viagem sv
    LEFT JOIN viaturas v ON sv.viatura_id = v.id
    LEFT JOIN motoristas1 m ON v.motorista_id = m.usuario_id
    WHERE sv.usuario_id = $usuarioId
    ORDER BY sv.data_solicitacao DESC
";

$resultViagens = mysqli_query($conn, $sqlViagens);
$viagens = [];

if ($resultViagens) {
    while ($row = $resultViagens->fetch_assoc()) {
        $viagens[] = $row;
    }
}

// Estatísticas
$sqlEstatisticas = "
    SELECT 
        COUNT(*) as total_viagens,
        SUM(CASE WHEN status = 'concluida' THEN 1 ELSE 0 END) as viagens_concluidas,
        SUM(CASE WHEN status = 'cancelada' THEN 1 ELSE 0 END) as viagens_canceladas,
        SUM(CASE WHEN status = 'andamento' THEN 1 ELSE 0 END) as viagens_andamento,
        SUM(preco) as total_gasto
    FROM solicitacoes_viagem 
    WHERE usuario_id = $usuarioId
";

$estatisticas = mysqli_query($conn, $sqlEstatisticas)->fetch_assoc();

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
    <title>Minhas Viagens - Xhalunga Transportes</title>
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

        /* Estatísticas */
        .stats-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 25px;
        }

        .stat-item {
            background-color: var(--white);
            padding: 20px;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            text-align: center;
        }

        .stat-number {
            font-size: 2rem;
            font-weight: bold;
            color: var(--primary-blue);
            margin-bottom: 5px;
        }

        .stat-label {
            color: var(--dark-gray);
            font-size: 0.9rem;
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

        .filtro-item select {
            border: 1px solid var(--medium-gray);
            padding: 8px;
            border-radius: var(--radius);
        }

        /* Lista de Viagens */
        .viagens-container {
            background-color: var(--white);
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            overflow: hidden;
        }

        .viagem-item {
            padding: 20px;
            border-bottom: 1px solid var(--light-gray);
            transition: var(--transition);
        }

        .viagem-item:hover {
            background-color: var(--light-blue);
        }

        .viagem-item:last-child {
            border-bottom: none;
        }

        .viagem-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 15px;
        }

        .viagem-info {
            flex: 1;
        }

        .viagem-rota {
            font-size: 1.2rem;
            font-weight: bold;
            color: var(--primary-blue);
            margin-bottom: 5px;
        }

        .viagem-data {
            color: var(--dark-gray);
            font-size: 0.9rem;
        }

        .viagem-status {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
        }

        .status-concluida {
            background-color: rgba(40, 167, 69, 0.2);
            color: var(--success);
        }

        .status-andamento {
            background-color: rgba(23, 162, 184, 0.2);
            color: var(--info);
        }

        .status-pendente {
            background-color: rgba(255, 193, 7, 0.2);
            color: var(--warning);
        }

        .status-cancelada {
            background-color: rgba(220, 53, 69, 0.2);
            color: var(--danger);
        }

        .viagem-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 15px;
        }

        .viagem-detail {
            display: flex;
            flex-direction: column;
        }

        .detail-label {
            font-size: 0.8rem;
            color: var(--dark-gray);
            margin-bottom: 2px;
        }

        .detail-value {
            font-weight: 500;
            color: var(--primary-blue);
        }

        .viagem-motorista {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px solid var(--light-gray);
        }

        .motorista-img {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
        }

        .motorista-info {
            flex: 1;
        }

        .motorista-nome {
            font-weight: 500;
            color: var(--primary-blue);
        }

        .motorista-contato {
            font-size: 0.8rem;
            color: var(--dark-gray);
        }

        .viagem-actions {
            display: flex;
            gap: 10px;
            margin-top: 15px;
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

        .btn-danger {
            background-color: var(--danger);
        }

        .btn-danger:hover {
            background-color: #c82333;
        }

        /* Paginação */
        .paginacao {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin-top: 25px;
        }

        .pagina-item {
            padding: 8px 15px;
            border: 1px solid var(--medium-gray);
            border-radius: var(--radius);
            cursor: pointer;
            transition: var(--transition);
        }

        .pagina-item.active {
            background-color: var(--primary-blue);
            color: var(--white);
            border-color: var(--primary-blue);
        }

        .pagina-item:hover:not(.active) {
            background-color: var(--light-gray);
        }

        /* Mensagem vazia */
        .empty-state {
            text-align: center;
            padding: 40px;
            color: var(--dark-gray);
        }

        .empty-state i {
            font-size: 3rem;
            margin-bottom: 15px;
            color: var(--medium-gray);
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
            
            .stats-container {
                grid-template-columns: repeat(2, 1fr);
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
            
            .viagem-header {
                flex-direction: column;
                gap: 10px;
            }
            
            .viagem-details {
                grid-template-columns: 1fr;
            }
            
            .stats-container {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <header class="top-bar">
        <h1><i class="fas fa-history"></i> Xhalunga Transportes</h1>
        <div class="user-info">
            <img src="<?php echo htmlspecialchars($_SESSION['foto_perfil']); ?>" alt="Foto do Usuário" class="profile-img-small">
            <span>Bem-vindo, <?php echo htmlspecialchars($_SESSION['nome']); ?></span>
            <a href="?logout=true"><i class="fas fa-sign-out-alt"></i> Sair</a>
        </div>
    </header>
    <div class="main-container">
        <aside class="sidebar">
            <ul>
                <li><a href="dashboard_passageiro.php"><i class="fas fa-home"></i> Dashboard</a></li>
                <li><a href="solicitar_transporte.php"><i class="fas fa-taxi"></i> Solicitar Transporte</a></li>
                <li><a href="minhas_viagens.php" class="active"><i class="fas fa-history"></i> Minhas Viagens</a></li>
                <li><a href="rotas_disponiveis.php"><i class="fas fa-route"></i> Rotas Disponíveis</a></li>
                <li><a href="pagamentos.php"><i class="fas fa-credit-card"></i> Pagamentos</a></li>
                <li><a href="perfil_passageiro.php"><i class="fas fa-user"></i> Meu Perfil</a></li>
            </ul>
        </aside>
        <main class="content">
            <section class="welcome-section">
                <h2>Minhas Viagens</h2>
                <h6><?php echo htmlspecialchars($_SESSION['nome']); ?></h6>
            </section>

            <!-- Estatísticas -->
            <div class="stats-container">
                <div class="stat-item">
                    <div class="stat-number"><?php echo $estatisticas['total_viagens'] ?? 0; ?></div>
                    <div class="stat-label">Total de Viagens</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number"><?php echo $estatisticas['viagens_concluidas'] ?? 0; ?></div>
                    <div class="stat-label">Concluídas</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number"><?php echo $estatisticas['viagens_andamento'] ?? 0; ?></div>
                    <div class="stat-label">Em Andamento</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number">MZN <?php echo number_format($estatisticas['total_gasto'] ?? 0, 2, ',', '.'); ?></div>
                    <div class="stat-label">Total Gasto</div>
                </div>
            </div>

            <!-- Filtros -->
            <div class="filtros">
                <div class="filtro-item">
                    <i class="fas fa-filter"></i>
                    <select id="filtro-status">
                        <option value="">Todos os status</option>
                        <option value="concluida">Concluídas</option>
                        <option value="andamento">Em andamento</option>
                        <option value="pendente">Pendentes</option>
                        <option value="cancelada">Canceladas</option>
                    </select>
                </div>
                <div class="filtro-item">
                    <i class="fas fa-calendar"></i>
                    <input type="date" id="filtro-data">
                </div>
                <div class="filtro-item">
                    <i class="fas fa-search"></i>
                    <input type="text" id="filtro-pesquisa" placeholder="Pesquisar viagens...">
                </div>
            </div>

            <!-- Lista de Viagens -->
            <div class="viagens-container">
                <?php if (!empty($viagens)): ?>
                    <?php foreach ($viagens as $viagem): 
                        $statusClass = 'status-' . $viagem['status'];
                        $dataFormatada = date('d/m/Y H:i', strtotime($viagem['data_solicitacao']));
                    ?>
                    <div class="viagem-item" data-status="<?php echo $viagem['status']; ?>" data-data="<?php echo date('Y-m-d', strtotime($viagem['data_solicitacao'])); ?>">
                        <div class="viagem-header">
                            <div class="viagem-info">
                                <div class="viagem-rota">
                                    <?php echo htmlspecialchars($viagem['origem']); ?> → <?php echo htmlspecialchars($viagem['destino']); ?>
                                </div>
                                <div class="viagem-data">
                                    <?php echo $dataFormatada; ?>
                                </div>
                            </div>
                            <span class="viagem-status <?php echo $statusClass; ?>">
                                <?php echo ucfirst($viagem['status']); ?>
                            </span>
                        </div>

                        <div class="viagem-details">
                            <div class="viagem-detail">
                                <span class="detail-label">Viatura</span>
                                <span class="detail-value">
                                    <?php echo htmlspecialchars($viagem['viatura_modelo'] ?? 'N/A'); ?>
                                    (<?php echo htmlspecialchars($viagem['viatura_matricula'] ?? 'N/A'); ?>)
                                </span>
                            </div>
                            <div class="viagem-detail">
                                <span class="detail-label">Tipo</span>
                                <span class="detail-value"><?php echo htmlspecialchars($viagem['tipo_veiculo'] ?? 'N/A'); ?></span>
                            </div>
                            <div class="viagem-detail">
                                <span class="detail-label">Preço</span>
                                <span class="detail-value">MZN <?php echo number_format($viagem['preco'], 2, ',', '.'); ?></span>
                            </div>
                            <div class="viagem-detail">
                                <span class="detail-label">Distância</span>
                                <span class="detail-value"><?php echo htmlspecialchars($viagem['distancia_km'] ?? 'N/A'); ?> km</span>
                            </div>
                        </div>

                        <?php if (!empty($viagem['motorista_nome'])): ?>
                        <div class="viagem-motorista">
                            <img src="<?php echo htmlspecialchars($viagem['motorista_foto'] ?? 'imagens/default-driver.jpg'); ?>" 
                                 alt="Motorista" class="motorista-img">
                            <div class="motorista-info">
                                <div class="motorista-nome"><?php echo htmlspecialchars($viagem['motorista_nome']); ?></div>
                                <div class="motorista-contato"><?php echo htmlspecialchars($viagem['motorista_telefone'] ?? 'Contacto não disponível'); ?></div>
                            </div>
                        </div>
                        <?php endif; ?>

                        <div class="viagem-actions">
                            <?php if ($viagem['status'] === 'andamento'): ?>
                                <button class="btn btn-success">
                                    <i class="fas fa-phone"></i> Contactar Motorista
                                </button>
                                <button class="btn btn-danger">
                                    <i class="fas fa-times"></i> Cancelar
                                </button>
                            <?php elseif ($viagem['status'] === 'concluida'): ?>
                                <button class="btn">
                                    <i class="fas fa-star"></i> Avaliar
                                </button>
                                <button class="btn">
                                    <i class="fas fa-redo"></i> Solicitar Novamente
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-car"></i>
                        <h3>Nenhuma viagem encontrada</h3>
                        <p>Você ainda não realizou nenhuma viagem conosco.</p>
                        <a href="solicitar_transporte.php" class="btn" style="margin-top: 15px;">
                            <i class="fas fa-taxi"></i> Solicitar Primeira Viagem
                        </a>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Paginação -->
            <?php if (!empty($viagens) && count($viagens) > 5): ?>
            <div class="paginacao">
                <span class="pagina-item active">1</span>
                <span class="pagina-item">2</span>
                <span class="pagina-item">3</span>
                <span class="pagina-item">...</span>
            </div>
            <?php endif; ?>
        </main>
    </div>

    <script>
        // Filtros de viagens
        document.addEventListener('DOMContentLoaded', function() {
            const filtroStatus = document.getElementById('filtro-status');
            const filtroData = document.getElementById('filtro-data');
            const filtroPesquisa = document.getElementById('filtro-pesquisa');
            const viagens = document.querySelectorAll('.viagem-item');
            
            function aplicarFiltros() {
                const statusVal = filtroStatus.value;
                const dataVal = filtroData.value;
                const pesquisaVal = filtroPesquisa.value.toLowerCase();
                
                viagens.forEach(viagem => {
                    let exibir = true;
                    const status = viagem.getAttribute('data-status');
                    const data = viagem.getAttribute('data-data');
                    const texto = viagem.textContent.toLowerCase();
                    
                    if (statusVal && status !== statusVal) {
                        exibir = false;
                    }
                    
                    if (dataVal && data !== dataVal) {
                        exibir = false;
                    }
                    
                    if (pesquisaVal && !texto.includes(pesquisaVal)) {
                        exibir = false;
                    }
                    
                    viagem.style.display = exibir ? '' : 'none';
                });
            }
            
            filtroStatus.addEventListener('change', aplicarFiltros);
            filtroData.addEventListener('change', aplicarFiltros);
            filtroPesquisa.addEventListener('input', aplicarFiltros);
        });
    </script>
</body>
</html>

<?php
mysqli_close($conn);
?>