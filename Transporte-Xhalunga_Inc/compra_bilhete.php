<?php
include 'database.php';
session_start();

// Verifica se o usuário está autenticado
if (!isset($_SESSION['usuario_id'])) {
    header('Location: login.php');
    exit();
}

$usuarioId = $_SESSION['usuario_id'];
$userType = $_SESSION['tipo_usuario'] ?? 'passageiro';

// Buscar informações do usuário
$sqlUser = "SELECT nome, foto_perfil, email, telefone FROM usuarios WHERE id = $usuarioId";
$resultUser = mysqli_query($conn, $sqlUser);

if ($resultUser && mysqli_num_rows($resultUser) > 0) {
    $userData = mysqli_fetch_assoc($resultUser);
    $passageiroNome = $userData['nome'];
    $_SESSION['nome'] = $userData['nome'];
    $_SESSION['foto_perfil'] = $userData['foto_perfil'] ?? 'imagens/al-elmes-Ri7fRm0PRCc-unsplash.jpg';
} else {
    die("Erro: Usuário não encontrado no banco de dados.");
}

// Processar compra do bilhete
$mensagem = '';
$erro = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['comprar_bilhete'])) {
    if (!isset($_POST['rota_id']) || !isset($_POST['preco']) || !isset($_POST['data_viagem']) || !isset($_POST['quantidade'])) {
        $mensagem = "Erro: Dados incompletos para a compra.";
        $erro = true;
    } else {
        $rotaId = intval($_POST['rota_id']);
        $preco = floatval($_POST['preco']);
        $dataViagem = mysqli_real_escape_string($conn, $_POST['data_viagem']);
        $quantidade = intval($_POST['quantidade']);
        $metodoPagamento = mysqli_real_escape_string($conn, $_POST['metodo_pagamento']);
        $total = $preco * $quantidade;

        // Verificar disponibilidade de assentos
        $sqlDisponibilidade = "SELECT v.capacidade, COUNT(r.id) as reservas 
                              FROM viaturas v
                              JOIN tarefas t ON v.id = t.viatura_id
                              LEFT JOIN reserva r ON t.rota_id = r.rota_id AND r.data_viagem = '$dataViagem'
                              WHERE t.rota_id = $rotaId
                              GROUP BY v.id";
        $resultDisponibilidade = mysqli_query($conn, $sqlDisponibilidade);
        
        if ($resultDisponibilidade && mysqli_num_rows($resultDisponibilidade) > 0) {
            $disponibilidade = mysqli_fetch_assoc($resultDisponibilidade);
            $assentosDisponiveis = $disponibilidade['capacidade'] - $disponibilidade['reservas'];
            
            if ($quantidade > $assentosDisponiveis) {
                $mensagem = "Desculpe, apenas $assentosDisponiveis assentos disponíveis para esta data.";
                $erro = true;
            } else {
                // Inserir os dados na tabela reserva
                $sql = "INSERT INTO reserva (usuario_id, rota_id, passageiro_nome, preco, quantidade, total, data_viagem, metodo_pagamento, status) 
                        VALUES ($usuarioId, $rotaId, '$passageiroNome', $preco, $quantidade, $total, '$dataViagem', '$metodoPagamento', 'pendente')";

                if (mysqli_query($conn, $sql)) {
                    $reservaId = mysqli_insert_id($conn);
                    $mensagem = "Reserva realizada com sucesso! Nº da reserva: $reservaId";
                    
                    // Enviar email de confirmação (simulação)
                    enviarEmailConfirmacao($userData['email'], $reservaId, $passageiroNome, $total, $dataViagem);
                } else {
                    $mensagem = "Erro ao realizar reserva: " . mysqli_error($conn);
                    $erro = true;
                }
            }
        } else {
            $mensagem = "Erro ao verificar disponibilidade.";
            $erro = true;
        }
    }
}

// Buscar todas as rotas disponíveis com informações completas
$sql = "SELECT r.id, r.nome_rota, r.ponto_partida, r.ponto_destino, r.preco, r.distancia, r.tempo_estimado,
               v.modelo, v.matricula, v.capacidade
        FROM rota r
        LEFT JOIN tarefas t ON r.id = t.rota_id
        LEFT JOIN viaturas v ON t.viatura_id = v.id
        WHERE r.status = 'ativa'
        GROUP BY r.id, v.modelo, v.matricula, v.capacidade
        ORDER BY r.nome_rota";
$result = mysqli_query($conn, $sql);

// Buscar reservas do usuário
$sqlReservas = "SELECT r.*, rt.nome_rota, rt.ponto_partida, rt.ponto_destino 
                FROM reserva r
                JOIN rota rt ON r.rota_id = rt.id
                WHERE r.usuario_id = $usuarioId
                ORDER BY r.data_reserva DESC
                LIMIT 5";
$reservasResult = mysqli_query($conn, $sqlReservas);

// Código de logout
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: index.php');
    exit();
}

// Função para enviar email de confirmação (simulação)
function enviarEmailConfirmacao($email, $reservaId, $nome, $total, $dataViagem) {
    // Em uma implementação real, isso enviaria um email real
    error_log("Email enviado para $email: Confirmação da reserva #$reservaId para $nome no valor de MZN $total para a data $dataViagem");
}

// Função para calcular a data mínima (amanhã)
function getDataMinima() {
    return date('Y-m-d', strtotime('+1 day'));
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Comprar Bilhete - Xhalunga Transportes</title>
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

        /* Formulário */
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

        /* Cards de Rotas */
        .rotas-container {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 25px;
        }

        .rota-card {
            background-color: var(--white);
            border-radius: var(--radius);
            padding: 20px;
            box-shadow: var(--shadow);
            transition: var(--transition);
            border-left: 4px solid var(--primary-blue);
        }

        .rota-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 6px 12px rgba(0, 0, 0, 0.15);
        }

        .rota-card h4 {
            color: var(--primary-blue);
            margin-bottom: 10px;
        }

        .rota-info {
            margin-bottom: 15px;
        }

        .rota-detail {
            display: flex;
            justify-content: space-between;
            margin-bottom: 5px;
            font-size: 0.9rem;
        }

        .rota-detail span:first-child {
            font-weight: 500;
            color: var(--dark-gray);
        }

        .rota-preco {
            font-size: 1.5rem;
            font-weight: bold;
            color: var(--success);
            text-align: center;
            margin: 15px 0;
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

        .status-confirmado {
            background-color: rgba(40, 167, 69, 0.2);
            color: var(--success);
        }

        .status-cancelado {
            background-color: rgba(220, 53, 69, 0.2);
            color: var(--danger);
        }

        /* Buttons */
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
            
            .rotas-container {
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
            
            .form-grid {
                grid-template-columns: 1fr;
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
        <h1><i class="fas fa-ticket-alt"></i> Xhalunga Transportes</h1>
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
                <li><a href="compra_bilhete.php" class="active"><i class="fas fa-ticket-alt"></i> Comprar Bilhete</a></li>
                <li><a href="minhas_reservas.php"><i class="fas fa-list"></i> Minhas Reservas</a></li>
                <li><a href="perfil_passageiro.php"><i class="fas fa-user"></i> Meu Perfil</a></li>
                <li><a href="rotas_disponiveis.php"><i class="fas fa-route"></i> Rotas Disponíveis</a></li>
                <li><a href="historico_viagens.php"><i class="fas fa-history"></i> Histórico de Viagens</a></li>
            </ul>
        </aside>
        <main class="content">
            <section class="welcome-section">
                <h2>Comprar Bilhete</h2>
                <h6><?php echo htmlspecialchars($_SESSION['nome']); ?> - Passageiro</h6>
            </section>

            <!-- Alertas -->
            <?php if (!empty($mensagem)): ?>
                <div class="alert <?php echo $erro ? 'alert-error' : 'alert-success'; ?>">
                    <i class="fas <?php echo $erro ? 'fa-exclamation-circle' : 'fa-check-circle'; ?>"></i> 
                    <?php echo htmlspecialchars($mensagem); ?>
                </div>
            <?php endif; ?>

            <!-- Tabs -->
            <div class="tabs">
                <button class="tab active" onclick="openTab(event, 'comprar')">Comprar Bilhete</button>
                <button class="tab" onclick="openTab(event, 'reservas')">Minhas Reservas</button>
            </div>

            <!-- Tab: Comprar Bilhete -->
            <div id="comprar" class="tab-content active">
                <div class="rotas-container">
                    <?php if (mysqli_num_rows($result) > 0): ?>
                        <?php while ($rota = mysqli_fetch_assoc($result)): ?>
                        <div class="rota-card">
                            <h4><?php echo htmlspecialchars($rota['nome_rota']); ?></h4>
                            <div class="rota-info">
                                <div class="rota-detail">
                                    <span>Partida:</span>
                                    <span><?php echo htmlspecialchars($rota['ponto_partida']); ?></span>
                                </div>
                                <div class="rota-detail">
                                    <span>Destino:</span>
                                    <span><?php echo htmlspecialchars($rota['ponto_destino']); ?></span>
                                </div>
                                <div class="rota-detail">
                                    <span>Distância:</span>
                                    <span><?php echo number_format($rota['distancia'], 1); ?> km</span>
                                </div>
                                <div class="rota-detail">
                                    <span>Tempo Estimado:</span>
                                    <span><?php echo htmlspecialchars($rota['tempo_estimado']); ?></span>
                                </div>
                                <div class="rota-detail">
                                    <span>Viatura:</span>
                                    <span><?php echo htmlspecialchars($rota['modelo'] . ' (' . $rota['matricula'] . ')'); ?></span>
                                </div>
                                <div class="rota-detail">
                                    <span>Capacidade:</span>
                                    <span><?php echo htmlspecialchars($rota['capacidade']); ?> passageiros</span>
                                </div>
                            </div>
                            <div class="rota-preco">MZN <?php echo number_format($rota['preco'], 2, ',', '.'); ?></div>
                            <button type="button" class="btn btn-sm" onclick="selecionarRota(<?php echo $rota['id']; ?>, <?php echo $rota['preco']; ?>)">
                                <i class="fas fa-check"></i> Selecionar esta Rota
                            </button>
                        </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="form-container">
                            <p>Nenhuma rota disponível no momento.</p>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Formulário de Compra -->
                <div class="form-container" id="form-compra" style="display: none;">
                    <h3><i class="fas fa-shopping-cart"></i> Finalizar Compra</h3>
                    <form method="POST" action="">
                        <input type="hidden" id="rota_id" name="rota_id">
                        <input type="hidden" id="preco" name="preco">
                        
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="data_viagem">Data da Viagem</label>
                                <input type="date" id="data_viagem" name="data_viagem" min="<?php echo getDataMinima(); ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="quantidade">Quantidade de Bilhetes</label>
                                <input type="number" id="quantidade" name="quantidade" min="1" max="10" value="1" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="metodo_pagamento">Método de Pagamento</label>
                                <select id="metodo_pagamento" name="metodo_pagamento" required>
                                    <option value="Dinheiro">Dinheiro</option>
                                    <option value="Cartão">Cartão</option>
                                    <option value="Transferência">Transferência Bancária</option>
                                    <option value="MBWay">MBWay</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="total">Total a Pagar</label>
                                <input type="text" id="total" name="total" readonly>
                            </div>
                        </div>
                        
                        <button type="submit" name="comprar_bilhete" class="btn btn-success">
                            <i class="fas fa-check"></i> Confirmar Compra
                        </button>
                    </form>
                </div>
            </div>

            <!-- Tab: Minhas Reservas -->
            <div id="reservas" class="tab-content">
                <?php if ($reservasResult && mysqli_num_rows($reservasResult) > 0): ?>
                <div class="tabela-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Nº Reserva</th>
                                <th>Rota</th>
                                <th>Data Viagem</th>
                                <th>Quantidade</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th>Data Reserva</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($reserva = mysqli_fetch_assoc($reservasResult)): 
                                $statusClass = 'status-' . strtolower($reserva['status']);
                            ?>
                            <tr>
                                <td><?php echo $reserva['id']; ?></td>
                                <td><?php echo htmlspecialchars($reserva['nome_rota']); ?><br>
                                    <small><?php echo htmlspecialchars($reserva['ponto_partida']); ?> → <?php echo htmlspecialchars($reserva['ponto_destino']); ?></small>
                                </td>
                                <td><?php echo date('d/m/Y', strtotime($reserva['data_viagem'])); ?></td>
                                <td><?php echo $reserva['quantidade']; ?></td>
                                <td>MZN <?php echo number_format($reserva['total'], 2, ',', '.'); ?></td>
                                <td><span class="status <?php echo $statusClass; ?>"><?php echo ucfirst($reserva['status']); ?></span></td>
                                <td><?php echo date('d/m/Y H:i', strtotime($reserva['data_reserva'])); ?></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="form-container">
                    <p>Você ainda não possui reservas.</p>
                </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <script>
        // Funções para abrir e fechar abas
        function openTab(evt, tabName) {
            const tabcontent = document.getElementsByClassName("tab-content");
            for (let i = 0; i < tabcontent.length; i++) {
                tabcontent[i].style.display = "none";
            }
            
            const tabs = document.getElementsByClassName("tab");
            for (let i = 0; i < tabs.length; i++) {
                tabs[i].className = tabs[i].className.replace(" active", "");
            }
            
            document.getElementById(tabName).style.display = "block";
            evt.currentTarget.className += " active";
        }

        // Selecionar rota
        function selecionarRota(rotaId, preco) {
            document.getElementById('rota_id').value = rotaId;
            document.getElementById('preco').value = preco;
            document.getElementById('quantidade').value = 1;
            document.getElementById('total').value = 'MZN ' + preco.toFixed(2).replace('.', ',');
            document.getElementById('form-compra').style.display = 'block';
            
            // Scroll para o formulário
            document.getElementById('form-compra').scrollIntoView({ behavior: 'smooth' });
        }

        // Calcular total
        document.getElementById('quantidade').addEventListener('input', function() {
            const preco = parseFloat(document.getElementById('preco').value);
            const quantidade = parseInt(this.value);
            const total = preco * quantidade;
            
            if (!isNaN(total)) {
                document.getElementById('total').value = 'MZN ' + total.toFixed(2).replace('.', ',');
            }
        });

        // Validar data mínima
        document.getElementById('data_viagem').setAttribute('min', '<?php echo getDataMinima(); ?>');
    </script>
</body>
</html>

<?php
mysqli_close($conn);
?>