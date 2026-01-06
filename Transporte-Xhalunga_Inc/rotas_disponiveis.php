<?php
session_start();
require 'database.php';

// Verificar se o usuário está autenticado
if (!isset($_SESSION['usuario_id'])) {
    header('Location: login.php');
    exit();
}

$usuarioId = $_SESSION['usuario_id'];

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

// Buscar rotas disponíveis
$sqlRotas = "
    SELECT 
        r.*,
        COUNT(DISTINCT v.id) as total_viaturas,
        COUNT(DISTINCT sv.id) as total_viagens,
        AVG(sv.avaliacao) as avaliacao_media
    FROM rotas r
    LEFT JOIN viaturas v ON r.id = v.rota_id AND v.status = 'disponivel'
    LEFT JOIN solicitacoes_viagem sv ON r.id = sv.rota_id
    WHERE r.status = 'ativa'
    GROUP BY r.id
    ORDER BY r.nome_rota
";

$resultRotas = mysqli_query($conn, $sqlRotas);
$rotas = [];

if ($resultRotas) {
    while ($row = $resultRotas->fetch_assoc()) {
        $rotas[] = $row;
    }
}

// Buscar rotas populares
$sqlPopulares = "
    SELECT 
        r.*,
        COUNT(sv.id) as total_viagens
    FROM rotas r
    LEFT JOIN solicitacoes_viagem sv ON r.id = sv.rota_id
    WHERE r.status = 'ativa'
    GROUP BY r.id
    ORDER BY total_viagens DESC
    LIMIT 5
";

$rotasPopulares = mysqli_query($conn, $sqlPopulares);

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
    <title>Rotas Disponíveis - Xhalunga Transportes</title>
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

        /* Rotas Populares */
        .populares-container {
            background-color: var(--white);
            border-radius: var(--radius);
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: var(--shadow);
        }

        .populares-container h3 {
            color: var(--primary-blue);
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--light-blue);
        }

        .populares-list {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 15px;
        }

        .populares-item {
            background-color: var(--light-blue);
            padding: 15px;
            border-radius: var(--radius);
            border-left: 4px solid var(--primary-blue);
        }

        .populares-rota {
            font-weight: bold;
            color: var(--primary-blue);
            margin-bottom: 5px;
        }

        .populares-stats {
            display: flex;
            justify-content: space-between;
            font-size: 0.8rem;
            color: var(--dark-gray);
        }

        /* Lista de Rotas */
        .rotas-container {
            background-color: var(--white);
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            overflow: hidden;
        }

        .rota-item {
            padding: 25px;
            border-bottom: 1px solid var(--light-gray);
            transition: var(--transition);
        }

        .rota-item:hover {
            background-color: var(--light-blue);
        }

        .rota-item:last-child {
            border-bottom: none;
        }

        .rota-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 15px;
        }

        .rota-info {
            flex: 1;
        }

        .rota-nome {
            font-size: 1.3rem;
            font-weight: bold;
            color: var(--primary-blue);
            margin-bottom: 5px;
        }

        .rota-trajeto {
            font-size: 1rem;
            color: var(--dark-gray);
            margin-bottom: 10px;
        }

        .rota-stats {
            display: flex;
            gap: 15px;
            margin-bottom: 15px;
        }

        .rota-stat {
            display: flex;
            align-items: center;
            gap: 5px;
            font-size: 0.9rem;
            color: var(--dark-gray);
        }

        .rota-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }

        .rota-detail {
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

        .avaliacao {
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .estrelas {
            color: #ffc107;
        }

        .rota-actions {
            display: flex;
            gap: 10px;
        }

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
            gap: 5px;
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
            
            .populares-list {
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
            
            .filtros {
                flex-direction: column;
            }
            
            .rota-header {
                flex-direction: column;
                gap: 10px;
            }
            
            .rota-details {
                grid-template-columns: 1fr;
            }
            
            .rota-stats {
                flex-wrap: wrap;
            }
            
            .stats-container {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <header class="top-bar">
        <h1><i class="fas fa-route"></i> Xhalunga Transportes</h1>
        <div class="user-info">
            <img src="<?php echo htmlspecialchars($_SESSION['foto_perfil']); ?>" alt="Foto do Usuário" class="profile-img-small">
            <span>Bem-vindo, <?php echo htmlspecialchars($_SESSION['nome']); ?></span>
            <a href="?logout=true"><i class="fas fa-sign-out-alt"></i> Sair</a>
        </div>
    </header>
    <div class="main-container">
        <aside class="sidebar">
            <ul>
                <li><a href="dashboard_passageiro4.php"><i class="fas fa-home"></i> Dashboard</a></li>
                <li><a href="solicitar_transporte.php"><i class="fas fa-taxi"></i> Solicitar Transporte</a></li>
                <li><a href="minhas_viagens.php"><i class="fas fa-history"></i> Minhas Viagens</a></li>
                <li><a href="rotas_disponiveis.php" class="active"><i class="fas fa-route"></i> Rotas Disponíveis</a></li>
                <li><a href="pagamentos.php"><i class="fas fa-credit-card"></i> Pagamentos</a></li>
                <li><a href="perfil_passageiro.php"><i class="fas fa-user"></i> Meu Perfil</a></li>
            </ul>
        </aside>
        <main class="content">
            <section class="welcome-section">
                <h2>Rotas Disponíveis</h2>
                <h6><?php echo htmlspecialchars($_SESSION['nome']); ?></h6>
            </section>

            <!-- Estatísticas -->
            <div class="stats-container">
                <div class="stat-item">
                    <div class="stat-number"><?php echo count($rotas); ?></div>
                    <div class="stat-label">Rotas Disponíveis</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number">
                        <?php
                        $totalViaturas = array_sum(array_column($rotas, 'total_viaturas'));
                        echo $totalViaturas;
                        ?>
                    </div>
                    <div class="stat-label">Viaturas Ativas</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number">
                        <?php
                        $totalViagens = array_sum(array_column($rotas, 'total_viagens'));
                        echo $totalViagens;
                        ?>
                    </div>
                    <div class="stat-label">Viagens Realizadas</div>
                </div>
            </div>

            <!-- Rotas Populares -->
            <?php if ($rotasPopulares && $rotasPopulares->num_rows > 0): ?>
            <div class="populares-container">
                <h3><i class="fas fa-fire"></i> Rotas Mais Populares</h3>
                <div class="populares-list">
                    <?php while ($rota = $rotasPopulares->fetch_assoc()): ?>
                    <div class="populares-item">
                        <div class="populares-rota">
                            <?php echo htmlspecialchars($rota['nome_rota']); ?>
                        </div>
                        <div class="populares-stats">
                            <span><?php echo htmlspecialchars($rota['ponto_partida']); ?> → <?php echo htmlspecialchars($rota['ponto_destino']); ?></span>
                            <span><?php echo $rota['total_viagens']; ?> viagens</span>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Filtros -->
            <div class="filtros">
                <div class="filtro-item">
                    <i class="fas fa-filter"></i>
                    <select id="filtro-origem">
                        <option value="">Todas as origens</option>
                        <?php
                        $origens = array_unique(array_column($rotas, 'ponto_partida'));
                        foreach ($origens as $origem):
                        ?>
                        <option value="<?php echo htmlspecialchars($origem); ?>"><?php echo htmlspecialchars($origem); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="filtro-item">
                    <i class="fas fa-filter"></i>
                    <select id="filtro-destino">
                        <option value="">Todos os destinos</option>
                        <?php
                        $destinos = array_unique(array_column($rotas, 'ponto_destino'));
                        foreach ($destinos as $destino):
                        ?>
                        <option value="<?php echo htmlspecialchars($destino); ?>"><?php echo htmlspecialchars($destino); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="filtro-item">
                    <i class="fas fa-search"></i>
                    <input type="text" id="filtro-pesquisa" placeholder="Pesquisar rotas...">
                </div>
            </div>

            <!-- Lista de Rotas -->
            <div class="rotas-container">
                <?php if (!empty($rotas)): ?>
                    <?php foreach ($rotas as $rota): 
                        $avaliacaoMedia = $rota['avaliacao_media'] ? round($rota['avaliacao_media'], 1) : 0;
                    ?>
                    <div class="rota-item" data-origem="<?php echo htmlspecialchars($rota['ponto_partida']); ?>" 
                         data-destino="<?php echo htmlspecialchars($rota['ponto_destino']); ?>">
                        <div class="rota-header">
                            <div class="rota-info">
                                <div class="rota-nome"><?php echo htmlspecialchars($rota['nome_rota']); ?></div>
                                <div class="rota-trajeto">
                                    <?php echo htmlspecialchars($rota['ponto_partida']); ?> → <?php echo htmlspecialchars($rota['ponto_destino']); ?>
                                </div>
                            </div>
                        </div>

                        <div class="rota-stats">
                            <div class="rota-stat">
                                <i class="fas fa-car"></i>
                                <span><?php echo $rota['total_viaturas']; ?> viaturas</span>
                            </div>
                            <div class="rota-stat">
                                <i class="fas fa-road"></i>
                                <span><?php echo htmlspecialchars($rota['distancia']); ?> km</span>
                            </div>
                            <div class="rota-stat">
                                <i class="fas fa-clock"></i>
                                <span><?php echo htmlspecialchars($rota['tempo_estimado']); ?></span>
                            </div>
                            <div class="rota-stat">
                                <i class="fas fa-users"></i>
                                <span><?php echo $rota['total_viagens']; ?> viagens</span>
                            </div>
                        </div>

                        <div class="rota-details">
                            <div class="rota-detail">
                                <span class="detail-label">Tarifa Base</span>
                                <span class="detail-value">MZN <?php echo number_format($rota['tarifa_base'], 2, ',', '.'); ?></span>
                            </div>
                            <div class="rota-detail">
                                <span class="detail-label">Avaliação Média</span>
                                <span class="detail-value">
                                    <span class="avaliacao">
                                        <span class="estrelas">
                                            <?php
                                            $estrelasCheias = floor($avaliacaoMedia);
                                            $estrelaMeia = ($avaliacaoMedia - $estrelasCheias) >= 0.5;
                                            
                                            for ($i = 1; $i <= 5; $i++):
                                                if ($i <= $estrelasCheias):
                                                    echo '★';
                                                elseif ($i == $estrelasCheias + 1 && $estrelaMeia):
                                                    echo '⯨';
                                                else:
                                                    echo '☆';
                                                endif;
                                            endfor;
                                            ?>
                                        </span>
                                        (<?php echo $avaliacaoMedia; ?>)
                                    </span>
                                </span>
                            </div>
                            <div class="rota-detail">
                                <span class="detail-label">Horário de Operação</span>
                                <span class="detail-value"><?php echo htmlspecialchars($rota['horario_funcionamento']); ?></span>
                            </div>
                            <div class="rota-detail">
                                <span class="detail-label">Frequência</span>
                                <span class="detail-value"><?php echo htmlspecialchars($rota['frequencia']); ?></span>
                            </div>
                        </div>

                        <div class="rota-actions">
                            <a href="solicitar_transporte.php?rota=<?php echo $rota['id']; ?>" class="btn btn-success">
                                <i class="fas fa-taxi"></i> Solicitar nesta Rota
                            </a>
                            <button class="btn">
                                <i class="fas fa-info-circle"></i> Ver Detalhes
                            </button>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-route"></i>
                        <h3>Nenhuma rota disponível</h3>
                        <p>No momento não há rotas disponíveis para visualização.</p>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <script>
        // Filtros de rotas
        document.addEventListener('DOMContentLoaded', function() {
            const filtroOrigem = document.getElementById('filtro-origem');
            const filtroDestino = document.getElementById('filtro-destino');
            const filtroPesquisa = document.getElementById('filtro-pesquisa');
            const rotas = document.querySelectorAll('.rota-item');
            
            function aplicarFiltros() {
                const origemVal = filtroOrigem.value;
                const destinoVal = filtroDestino.value;
                const pesquisaVal = filtroPesquisa.value.toLowerCase();
                
                rotas.forEach(rota => {
                    let exibir = true;
                    const origem = rota.getAttribute('data-origem');
                    const destino = rota.getAttribute('data-destino');
                    const texto = rota.textContent.toLowerCase();
                    
                    if (origemVal && origem !== origemVal) {
                        exibir = false;
                    }
                    
                    if (destinoVal && destino !== destinoVal) {
                        exibir = false;
                    }
                    
                    if (pesquisaVal && !texto.includes(pesquisaVal)) {
                        exibir = false;
                    }
                    
                    rota.style.display = exibir ? '' : 'none';
                });
            }
            
            filtroOrigem.addEventListener('change', aplicarFiltros);
            filtroDestino.addEventListener('change', aplicarFiltros);
            filtroPesquisa.addEventListener('input', aplicarFiltros);
        });
    </script>
</body>
</html>

<?php
mysqli_close($conn);
?>