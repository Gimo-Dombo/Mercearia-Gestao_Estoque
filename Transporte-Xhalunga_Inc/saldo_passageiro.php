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
$sqlUser = "SELECT nome, foto_perfil, email, telefone FROM usuarios WHERE id = $usuarioId";
$resultUser = mysqli_query($conn, $sqlUser);

if ($resultUser && mysqli_num_rows($resultUser) > 0) {
    $userData = mysqli_fetch_assoc($resultUser);
    $_SESSION['nome'] = $userData['nome'];
    $_SESSION['foto_perfil'] = $userData['foto_perfil'] ?? 'imagens/default-profile.jpg';
} else {
    die("Erro: Usuário não encontrado no banco de dados.");
}

// Buscar saldo do passageiro
$sqlSaldo = "SELECT saldo FROM passageiros WHERE usuario_id = $usuarioId";
$resultSaldo = mysqli_query($conn, $sqlSaldo);
$saldo = 0;

if ($resultSaldo && mysqli_num_rows($resultSaldo) > 0) {
    $saldoData = $resultSaldo->fetch_assoc();
    $saldo = $saldoData['saldo'] ?? 0;
}

// Buscar transações recentes
$sqlTransacoes = "
    SELECT * FROM transacoes 
    WHERE usuario_id = $usuarioId 
    ORDER BY data_transacao DESC 
    LIMIT 10
";
$transacoes = mysqli_query($conn, $sqlTransacoes);

// Buscar histórico de viagens detalhado
$sqlViagens = "
    SELECT 
        sv.*,
        v.modelo, v.matricula, v.marca, v.capacidade, v.cor, v.tipo_veiculo,
        m.nome as motorista_nome, m.telefone_contacto as motorista_telefone,
        c.nome as cobrador_nome, c.telefone_contato as cobrador_telefone,
        r.nome_rota, r.ponto_partida, r.ponto_destino,
        TIMESTAMPDIFF(MINUTE, sv.hora_embarque, sv.hora_desembarque) as duracao_minutos
    FROM solicitacoes_viagem sv
    LEFT JOIN viaturas v ON sv.viatura_id = v.id
    LEFT JOIN motoristas1 m ON v.motorista_id = m.usuario_id
    LEFT JOIN cobradores c ON v.id = c.viatura_id
    LEFT JOIN rota r ON sv.rota_id = r.id
    WHERE sv.usuario_id = $usuarioId 
    AND sv.status = 'concluida'
    ORDER BY sv.data_solicitacao DESC
    LIMIT 15
";
$viagens = mysqli_query($conn, $sqlViagens);

// Buscar estatísticas financeiras
$sqlEstatisticas = "
    SELECT 
        SUM(CASE WHEN tipo = 'pagamento_viagem' THEN valor ELSE 0 END) as total_gasto_viagens,
        SUM(CASE WHEN tipo = 'recarga' THEN valor ELSE 0 END) as total_recargas,
        COUNT(CASE WHEN tipo = 'pagamento_viagem' THEN 1 END) as total_viagens_pagas,
        COUNT(CASE WHEN tipo = 'recarga' THEN 1 END) as total_recargas_feitas
    FROM transacoes 
    WHERE usuario_id = $usuarioId
";
$estatisticas = mysqli_query($conn, $sqlEstatisticas)->fetch_assoc();

// Processar recarga
$mensagem = '';
$erro = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['realizar_recarga'])) {
    $valor = floatval($_POST['valor']);
    $metodo_pagamento = mysqli_real_escape_string($conn, $_POST['metodo_pagamento']);
    $referencia = mysqli_real_escape_string($conn, $_POST['referencia'] ?? '');
    
    if ($valor > 0) {
        // Iniciar transação
        $conn->begin_transaction();
        
        try {
            // Registrar transação
            $sqlTransacao = "INSERT INTO transacoes 
                            (usuario_id, tipo, valor, metodo_pagamento, referencia, descricao, status) 
                            VALUES ($usuarioId, 'recarga', $valor, '$metodo_pagamento', '$referencia', 
                            'Recarga via $metodo_pagamento', 'concluida')";
            
            if ($conn->query($sqlTransacao)) {
                // Atualizar saldo
                $sqlUpdateSaldo = "UPDATE passageiros SET saldo = saldo + $valor WHERE usuario_id = $usuarioId";
                
                if ($conn->query($sqlUpdateSaldo)) {
                    $conn->commit();
                    $mensagem = "Recarga de MZN " . number_format($valor, 2, ',', '.') . " realizada com sucesso!";
                    $saldo += $valor;
                    
                    // Atualizar lista de transações
                    $transacoes = mysqli_query($conn, $sqlTransacoes);
                } else {
                    throw new Exception("Erro ao atualizar saldo: " . $conn->error);
                }
            } else {
                throw new Exception("Erro ao registrar transação: " . $conn->error);
            }
        } catch (Exception $e) {
            $conn->rollback();
            $mensagem = $e->getMessage();
            $erro = true;
        }
    } else {
        $mensagem = "Valor de recarga inválido.";
        $erro = true;
    }
}

// Processar pagamento de viagem pendente
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['pagar_viagem'])) {
    $viagem_id = intval($_POST['viagem_id']);
    $valor = floatval($_POST['valor']);
    
    if ($saldo >= $valor) {
        $conn->begin_transaction();
        
        try {
            // Registrar transação de pagamento
            $sqlPagamento = "INSERT INTO transacoes 
                            (usuario_id, tipo, valor, descricao, status) 
                            VALUES ($usuarioId, 'pagamento_viagem', $valor, 
                            'Pagamento da viagem #$viagem_id', 'concluida')";
            
            if ($conn->query($sqlPagamento)) {
                // Atualizar saldo
                $sqlUpdateSaldo = "UPDATE passageiros SET saldo = saldo - $valor WHERE usuario_id = $usuarioId";
                
                if ($conn->query($sqlUpdateSaldo)) {
                    // Atualizar status da viagem
                    $sqlUpdateViagem = "UPDATE solicitacoes_viagem SET status = 'paga' WHERE id = $viagem_id";
                    
                    if ($conn->query($sqlUpdateViagem)) {
                        $conn->commit();
                        $mensagem = "Pagamento de MZN " . number_format($valor, 2, ',', '.') . " realizado com sucesso!";
                        $saldo -= $valor;
                        
                        // Atualizar listas
                        $transacoes = mysqli_query($conn, $sqlTransacoes);
                        $viagens = mysqli_query($conn, $sqlViagens);
                    } else {
                        throw new Exception("Erro ao atualizar viagem: " . $conn->error);
                    }
                } else {
                    throw new Exception("Erro ao atualizar saldo: " . $conn->error);
                }
            } else {
                throw new Exception("Erro ao registrar pagamento: " . $conn->error);
            }
        } catch (Exception $e) {
            $conn->rollback();
            $mensagem = $e->getMessage();
            $erro = true;
        }
    } else {
        $mensagem = "Saldo insuficiente para realizar o pagamento.";
        $erro = true;
    }
}

// Buscar viagens pendentes de pagamento
$sqlViagensPendentes = "
    SELECT * FROM solicitacoes_viagem 
    WHERE usuario_id = $usuarioId 
    AND status = 'concluida' 
    AND id NOT IN (
        SELECT SUBSTRING_INDEX(SUBSTRING_INDEX(descricao, '#', -1), ' ', 1) 
        FROM transacoes 
        WHERE usuario_id = $usuarioId 
        AND tipo = 'pagamento_viagem'
    )
";
$viagensPendentes = mysqli_query($conn, $sqlViagensPendentes);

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
    <title>Saldo e Pagamentos - Xhalunga Transportes</title>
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

        /* Saldo Card */
        .saldo-card {
            background: linear-gradient(135deg, var(--primary-blue), var(--dark-blue));
            color: var(--white);
            border-radius: var(--radius);
            padding: 30px;
            margin-bottom: 25px;
            box-shadow: var(--shadow);
            text-align: center;
        }

        .saldo-label {
            font-size: 1.1rem;
            margin-bottom: 10px;
            opacity: 0.9;
        }

        .saldo-valor {
            font-size: 2.5rem;
            font-weight: bold;
            margin-bottom: 20px;
        }

        .saldo-actions {
            display: flex;
            gap: 15px;
            justify-content: center;
            flex-wrap: wrap;
        }

        /* Stats Container */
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
            font-size: 1.8rem;
            font-weight: bold;
            color: var(--primary-blue);
            margin-bottom: 5px;
        }

        .stat-label {
            color: var(--dark-gray);
            font-size: 0.9rem;
        }

        /* Tabs */
        .tabs {
            display: flex;
            margin-bottom: 20px;
            border-bottom: 2px solid var(--light-blue);
            flex-wrap: wrap;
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

        /* Cards */
        .card {
            background-color: var(--white);
            border-radius: var(--radius);
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: var(--shadow);
        }

        .card h3 {
            color: var(--primary-blue);
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--light-blue);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        /* Formulário */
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

        /* Métodos de Pagamento */
        .metodos-pagamento {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }

        .metodo-item {
            border: 2px solid var(--light-gray);
            border-radius: var(--radius);
            padding: 15px;
            text-align: center;
            cursor: pointer;
            transition: var(--transition);
        }

        .metodo-item:hover, .metodo-item.selected {
            border-color: var(--primary-blue);
            background-color: var(--light-blue);
        }

        .metodo-icon {
            font-size: 2rem;
            margin-bottom: 10px;
            color: var(--primary-blue);
        }

        .metodo-nome {
            font-weight: 500;
            color: var(--dark-gray);
        }

        /* Listas */
        .lista-transacoes, .lista-viagens {
            max-height: 400px;
            overflow-y: auto;
        }

        .transacao-item, .viagem-item {
            padding: 15px;
            border-bottom: 1px solid var(--light-gray);
            transition: var(--transition);
        }

        .transacao-item:hover, .viagem-item:hover {
            background-color: var(--light-blue);
        }

        .transacao-item:last-child, .viagem-item:last-child {
            border-bottom: none;
        }

        .transacao-header, .viagem-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }

        .transacao-descricao, .viagem-rota {
            font-weight: 500;
            color: var(--primary-blue);
        }

        .transacao-data, .viagem-data {
            color: var(--dark-gray);
            font-size: 0.9rem;
        }

        .transacao-valor {
            font-weight: bold;
        }

        .valor-positivo {
            color: var(--success);
        }

        .valor-negativo {
            color: var(--danger);
        }

        .viagem-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 10px;
            margin-bottom: 10px;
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
            
            .stats-container {
                grid-template-columns: repeat(2, 1fr);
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
            
            .saldo-actions {
                flex-direction: column;
            }
            
            .stats-container {
                grid-template-columns: 1fr;
            }
            
            .metodos-pagamento {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .viagem-details {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <header class="top-bar">
        <h1><i class="fas fa-wallet"></i> Xhalunga Transportes</h1>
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
                <li><a href="minhas_viagens.php"><i class="fas fa-history"></i> Minhas Viagens</a></li>
                <li><a href="rotas_disponiveis.php"><i class="fas fa-route"></i> Rotas Disponíveis</a></li>
                <li><a href="saldo_passageiro.php" class="active"><i class="fas fa-wallet"></i> Saldo e Pagamentos</a></li>
                <li><a href="perfil_passageiro.php"><i class="fas fa-user"></i> Meu Perfil</a></li>
            </ul>
        </aside>
        <main class="content">
            <section class="welcome-section">
                <h2>Saldo e Pagamentos</h2>
                <h6><?php echo htmlspecialchars($_SESSION['nome']); ?></h6>
            </section>

            <!-- Alertas -->
            <?php if (!empty($mensagem)): ?>
                <div class="alert <?php echo $erro ? 'alert-error' : 'alert-success'; ?>">
                    <i class="fas <?php echo $erro ? 'fa-exclamation-circle' : 'fa-check-circle'; ?>"></i> 
                    <?php echo htmlspecialchars($mensagem); ?>
                </div>
            <?php endif; ?>

            <!-- Card de Saldo -->
            <div class="saldo-card">
                <div class="saldo-label">Saldo Disponível</div>
                <div class="saldo-valor">MZN <?php echo number_format($saldo, 2, ',', '.'); ?></div>
                <div class="saldo-actions">
                    <button class="btn btn-success" onclick="openTab(event, 'recarregar')">
                        <i class="fas fa-plus-circle"></i> Recarregar Saldo
                    </button>
                    <a href="#viagens-pendentes" class="btn btn-warning">
                        <i class="fas fa-money-bill-wave"></i> Pagar Viagens
                    </a>
                    <button class="btn" onclick="openTab(event, 'historico')">
                        <i class="fas fa-history"></i> Ver Histórico
                    </button>
                </div>
            </div>

            <!-- Estatísticas -->
            <div class="stats-container">
                <div class="stat-item">
                    <div class="stat-number">MZN <?php echo number_format($estatisticas['total_gasto_viagens'] ?? 0, 2, ',', '.'); ?></div>
                    <div class="stat-label">Total Gasto em Viagens</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number">MZN <?php echo number_format($estatisticas['total_recargas'] ?? 0, 2, ',', '.'); ?></div>
                    <div class="stat-label">Total Recarregado</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number"><?php echo $estatisticas['total_viagens_pagas'] ?? 0; ?></div>
                    <div class="stat-label">Viagens Pagas</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number"><?php echo $estatisticas['total_recargas_feitas'] ?? 0; ?></div>
                    <div class="stat-label">Recargas Realizadas</div>
                </div>
            </div>

            <!-- Tabs -->
            <div class="tabs">
                <button class="tab active" onclick="openTab(event, 'recarregar')">Recarregar Saldo</button>
                <button class="tab" onclick="openTab(event, 'historico')">Histórico Financeiro</button>
                <button class="tab" onclick="openTab(event, 'viagens')">Histórico de Viagens</button>
                <button class="tab" onclick="openTab(event, 'pendentes')" id="tab-pendentes">
                    <i class="fas fa-exclamation-circle"></i> Pagamentos Pendentes
                    <?php if ($viagensPendentes && $viagensPendentes->num_rows > 0): ?>
                    <span style="background: var(--danger); color: white; padding: 2px 8px; border-radius: 10px; margin-left: 5px;">
                        <?php echo $viagensPendentes->num_rows; ?>
                    </span>
                    <?php endif; ?>
                </button>
            </div>

            <!-- Tab: Recarregar Saldo -->
            <div id="recarregar" class="tab-content active">
                <div class="card">
                    <h3><i class="fas fa-credit-card"></i> Recarregar Saldo</h3>
                    
                    <form method="POST" action="">
                        <div class="form-group">
                            <label for="valor">Valor da Recarga (MZN)</label>
                            <input type="number" id="valor" name="valor" min="10" step="5" required 
                                   placeholder="Digite o valor">
                        </div>

                        <div class="form-group">
                            <label>Método de Pagamento</label>
                            <div class="metodos-pagamento">
                                <div class="metodo-item" onclick="selecionarMetodo('mpesa')">
                                    <div class="metodo-icon"><i class="fas fa-mobile-alt"></i></div>
                                    <div class="metodo-nome">M-Pesa</div>
                                </div>
                                <div class="metodo-item" onclick="selecionarMetodo('mcash')">
                                    <div class="metodo-icon"><i class="fas fa-money-bill-wave"></i></div>
                                    <div class="metodo-nome">MCash</div>
                                </div>
                                <div class="metodo-item" onclick="selecionarMetodo('emola')">
                                    <div class="metodo-icon"><i class="fas fa-building"></i></div>
                                    <div class="metodo-nome">e-Mola</div>
                                </div>
                                <div class="metodo-item" onclick="selecionarMetodo('ebanking')">
                                    <div class="metodo-icon"><i class="fas fa-laptop"></i></div>
                                    <div class="metodo-nome">e-Banking</div>
                                </div>
                                <div class="metodo-item" onclick="selecionarMetodo('ponto24')">
                                    <div class="metodo-icon"><i class="fas fa-store"></i></div>
                                    <div class="metodo-nome">Ponto 24</div>
                                </div>
                            </div>
                            <input type="hidden" id="metodo_pagamento" name="metodo_pagamento" required>
                        </div>

                        <div class="form-group" id="campo-referencia" style="display: none;">
                            <label for="referencia">Número de Referência</label>
                            <input type="text" id="referencia" name="referencia" 
                                   placeholder="Digite o número da transação">
                        </div>

                        <button type="submit" name="realizar_recarga" class="btn btn-success">
                            <i class="fas fa-check"></i> Confirmar Recarga
                        </button>
                    </form>
                </div>
            </div>

            <!-- Tab: Histórico Financeiro -->
            <div id="historico" class="tab-content">
                <div class="card">
                    <h3><i class="fas fa-chart-line"></i> Histórico Financeiro</h3>
                    
                    <?php if ($transacoes && $transacoes->num_rows > 0): ?>
                    <div class="lista-transacoes">
                        <?php while ($transacao = $transacoes->fetch_assoc()): 
                            $dataFormatada = date('d/m/Y H:i', strtotime($transacao['data_transacao']));
                            $valorClass = $transacao['tipo'] === 'recarga' ? 'valor-positivo' : 'valor-negativo';
                            $sinal = $transacao['tipo'] === 'recarga' ? '+' : '-';
                        ?>
                        <div class="transacao-item">
                            <div class="transacao-header">
                                <div class="transacao-descricao"><?php echo htmlspecialchars($transacao['descricao']); ?></div>
                                <div class="transacao-valor <?php echo $valorClass; ?>">
                                    <?php echo $sinal; ?> MZN <?php echo number_format($transacao['valor'], 2, ',', '.'); ?>
                                </div>
                            </div>
                            <div class="transacao-data">
                                <?php echo $dataFormatada; ?> 
                                <?php if (!empty($transacao['metodo_pagamento'])): ?>
                                • Via <?php echo ucfirst($transacao['metodo_pagamento']); ?>
                                <?php endif; ?>
                                <?php if (!empty($transacao['referencia'])): ?>
                                • Ref: <?php echo htmlspecialchars($transacao['referencia']); ?>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endwhile; ?>
                    </div>
                    <?php else: ?>
                    <p>Nenhuma transação encontrada.</p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Tab: Histórico de Viagens -->
            <div id="viagens" class="tab-content">
                <div class="card">
                    <h3><i class="fas fa-car"></i> Histórico de Viagens</h3>
                    
                    <?php if ($viagens && $viagens->num_rows > 0): ?>
                    <div class="lista-viagens">
                        <?php while ($viagem = $viagens->fetch_assoc()): 
                            $dataFormatada = date('d/m/Y', strtotime($viagem['data_solicitacao']));
                            $horaEmbarque = date('H:i', strtotime($viagem['hora_embarque']));
                            $horaDesembarque = date('H:i', strtotime($viagem['hora_desembarque']));
                        ?>
                        <div class="viagem-item">
                            <div class="viagem-header">
                                <div class="viagem-rota">
                                    <?php echo htmlspecialchars($viagem['origem']); ?> → <?php echo htmlspecialchars($viagem['destino']); ?>
                                </div>
                                <div class="viagem-data"><?php echo $dataFormatada; ?></div>
                            </div>
                            
                            <div class="viagem-details">
                                <div class="viagem-detail">
                                    <span class="detail-label">Viatura</span>
                                    <span class="detail-value">
                                        <?php echo htmlspecialchars($viagem['marca']); ?> <?php echo htmlspecialchars($viagem['modelo']); ?>
                                        (<?php echo htmlspecialchars($viagem['matricula']); ?>)
                                    </span>
                                </div>
                                <div class="viagem-detail">
                                    <span class="detail-label">Motorista</span>
                                    <span class="detail-value"><?php echo htmlspecialchars($viagem['motorista_nome'] ?? 'N/A'); ?></span>
                                </div>
                                <div class="viagem-detail">
                                    <span class="detail-label">Cobrador</span>
                                    <span class="detail-value"><?php echo htmlspecialchars($viagem['cobrador_nome'] ?? 'N/A'); ?></span>
                                </div>
                                <div class="viagem-detail">
                                    <span class="detail-label">Horário</span>
                                    <span class="detail-value"><?php echo $horaEmbarque; ?> - <?php echo $horaDesembarque; ?></span>
                                </div>
                                <div class="viagem-detail">
                                    <span class="detail-label">Duração</span>
                                    <span class="detail-value"><?php echo $viagem['duracao_minutos'] ?? 'N/A'; ?> min</span>
                                </div>
                                <div class="viagem-detail">
                                                                        <span class="detail-label">Valor</span>
                                    <span class="detail-value">MZN <?php echo number_format($viagem['valor_cobrado'] ?? 0, 2, ',', '.'); ?></span>
                                </div>
                            </div>
                            
                            <div class="viagem-status">
                                <span class="status status-<?php echo strtolower($viagem['status']); ?>">
                                    <?php echo ucfirst($viagem['status']); ?>
                                </span>
                            </div>
                        </div>
                        <?php endwhile; ?>
                    </div>
                    <?php else: ?>
                    <p>Nenhuma viagem encontrada.</p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Tab: Pagamentos Pendentes -->
            <div id="pendentes" class="tab-content">
                <div class="card">
                    <h3><i class="fas fa-exclamation-triangle"></i> Pagamentos Pendentes</h3>
                    
                    <?php if ($viagensPendentes && $viagensPendentes->num_rows > 0): ?>
                    <div class="lista-viagens">
                        <?php while ($viagem = $viagensPendentes->fetch_assoc()): 
                            $dataFormatada = date('d/m/Y', strtotime($viagem['data_solicitacao']));
                        ?>
                        <div class="viagem-item">
                            <div class="viagem-header">
                                <div class="viagem-rota">
                                    <?php echo htmlspecialchars($viagem['origem']); ?> → <?php echo htmlspecialchars($viagem['destino']); ?>
                                </div>
                                <div class="viagem-data"><?php echo $dataFormatada; ?></div>
                            </div>
                            
                            <div class="viagem-details">
                                <div class="viagem-detail">
                                    <span class="detail-label">Distância</span>
                                    <span class="detail-value"><?php echo number_format($viagem['distancia_km'] ?? 0, 1, ',', '.'); ?> km</span>
                                </div>
                                <div class="viagem-detail">
                                    <span class="detail-label">Tempo</span>
                                    <span class="detail-value"><?php echo $viagem['tempo_estimado'] ?? 'N/A'; ?> min</span>
                                </div>
                                <div class="viagem-detail">
                                    <span class="detail-label">Valor a Pagar</span>
                                    <span class="detail-value" style="color: var(--danger); font-weight: bold;">
                                        MZN <?php echo number_format($viagem['valor_cobrado'] ?? 0, 2, ',', '.'); ?>
                                    </span>
                                </div>
                            </div>
                            
                            <form method="POST" action="" style="margin-top: 15px;">
                                <input type="hidden" name="viagem_id" value="<?php echo $viagem['id']; ?>">
                                <input type="hidden" name="valor" value="<?php echo $viagem['valor_cobrado'] ?? 0; ?>">
                                
                                <button type="submit" name="pagar_viagem" class="btn btn-success btn-sm"
                                        <?php echo ($saldo < ($viagem['valor_cobrado'] ?? 0)) ? 'disabled' : ''; ?>>
                                    <i class="fas fa-money-bill-wave"></i> 
                                    <?php echo ($saldo < ($viagem['valor_cobrado'] ?? 0)) ? 'Saldo Insuficiente' : 'Pagar Agora'; ?>
                                </button>
                                
                                <?php if ($saldo < ($viagem['valor_cobrado'] ?? 0)): ?>
                                <span style="color: var(--danger); margin-left: 10px; font-size: 0.9rem;">
                                    <i class="fas fa-exclamation-circle"></i> 
                                    Saldo insuficiente. Recarregue sua conta.
                                </span>
                                <?php endif; ?>
                            </form>
                        </div>
                        <?php endwhile; ?>
                    </div>
                    <?php else: ?>
                    <div style="text-align: center; padding: 40px 20px;">
                        <i class="fas fa-check-circle" style="font-size: 3rem; color: var(--success); margin-bottom: 15px;"></i>
                        <h3 style="color: var(--success); margin-bottom: 10px;">Tudo em dia!</h3>
                        <p style="color: var(--dark-gray);">Não há pagamentos pendentes no momento.</p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>

    <script>
        // Função para abrir abas
        function openTab(evt, tabName) {
            // Esconder todos os conteúdos de abas
            var tabcontents = document.getElementsByClassName("tab-content");
            for (var i = 0; i < tabcontents.length; i++) {
                tabcontents[i].classList.remove("active");
            }
            
            // Desativar todos os botões de aba
            var tablinks = document.getElementsByClassName("tab");
            for (var i = 0; i < tablinks.length; i++) {
                tablinks[i].classList.remove("active");
            }
            
            // Mostrar a aba atual e ativar o botão
            document.getElementById(tabName).classList.add("active");
            evt.currentTarget.classList.add("active");
            
            // Rolar para o topo da aba
            document.getElementById(tabName).scrollIntoView({behavior: 'smooth'});
        }

        // Função para selecionar método de pagamento
        function selecionarMetodo(metodo) {
            // Remover seleção de todos os métodos
            var metodos = document.querySelectorAll('.metodo-item');
            metodos.forEach(function(item) {
                item.classList.remove('selected');
            });
            
            // Selecionar o método clicado
            event.currentTarget.classList.add('selected');
            
            // Definir o valor do campo oculto
            document.getElementById('metodo_pagamento').value = metodo;
            
            // Mostrar campo de referência se necessário
            var campoReferencia = document.getElementById('campo-referencia');
            if (metodo === 'mpesa' || metodo === 'mcash' || metodo === 'emola') {
                campoReferencia.style.display = 'block';
            } else {
                campoReferencia.style.display = 'none';
            }
        }

        // Validação do formulário de recarga
        document.querySelector('form').addEventListener('submit', function(e) {
            var metodo = document.getElementById('metodo_pagamento').value;
            var valor = document.getElementById('valor').value;
            
            if (!metodo) {
                e.preventDefault();
                alert('Por favor, selecione um método de pagamento.');
                return false;
            }
            
            if (!valor || valor < 10) {
                e.preventDefault();
                alert('O valor mínimo de recarga é MZN 10,00.');
                return false;
            }
        });

        // Auto-selecionar primeiro método de pagamento
        document.addEventListener('DOMContentLoaded', function() {
            // Selecionar M-Pesa por padrão
            selecionarMetodo('mpesa');
            
            // Simular clique no primeiro método
            var primeiroMetodo = document.querySelector('.metodo-item');
            if (primeiroMetodo) {
                primeiroMetodo.classList.add('selected');
            }
            
            // Verificar se há parâmetro de URL para abrir aba específica
            var hash = window.location.hash;
            if (hash) {
                var tabName = hash.substring(1);
                var tabButton = document.querySelector('.tab[onclick*="' + tabName + '"]');
                if (tabButton) {
                    tabButton.click();
                }
            }
        });

        // Formatação automática do valor
        document.getElementById('valor').addEventListener('input', function(e) {
            var valor = e.target.value;
            if (valor > 10000) {
                e.target.value = 10000;
                alert('O valor máximo de recarga é MZN 10.000,00');
            }
        });

        // Notificação para recarregar quando saldo estiver baixo
        <?php if ($saldo < 50): ?>
        setTimeout(function() {
            alert('💡 Seu saldo está baixo! Recarregue agora para não ter interrupções em suas viagens.');
        }, 2000);
        <?php endif; ?>
    </script>
</body>
</html>