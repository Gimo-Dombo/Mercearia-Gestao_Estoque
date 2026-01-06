<?php
include 'database.php';
session_start();

// Verificar se o tipo de usuário é 'motorista' ou 'cobrador'
if (!in_array($_SESSION['tipo_usuario'], ['motorista', 'cobrador', 'proprietario'])) {
    header('Location: login.php');
    exit();
}

// Obter informações do usuário
$userId = $_SESSION['usuario_id'];
$userType = $_SESSION['tipo_usuario'];

$userSql = "SELECT nome, foto_perfil FROM usuarios WHERE id = $userId";
$userResult = mysqli_query($conn, $userSql);
$userData = mysqli_fetch_assoc($userResult);
$_SESSION['nome'] = $userData['nome'];
$_SESSION['foto_perfil'] = $userData['foto_perfil'] ?? 'imagens/al-elmes-Ri7fRm0PRCc-unsplash.jpg';

// Verificar se o usuário tem uma viatura associada (apenas para motoristas e cobradores)
$viatura_id = null;
if (in_array($userType, ['motorista', 'cobrador'])) {
    $sqlViatura = "SELECT viatura_id FROM motoristas WHERE usuario_id = $userId";
    $viaturaResult = mysqli_query($conn, $sqlViatura);
    
    if ($viaturaResult && mysqli_num_rows($viaturaResult) > 0) {
        $viatura = mysqli_fetch_assoc($viaturaResult);
        $viatura_id = $viatura['viatura_id'];
    }
}

// Obter todos os motoristas e cobradores (proprietário vê todos, outros apenas da mesma viatura)
if ($userType === 'proprietario') {
    $sqlUsuarios = "SELECT u.id, u.nome, u.tipo_usuario, v.modelo, v.matricula 
                   FROM usuarios u 
                   LEFT JOIN motoristas m ON u.id = m.usuario_id 
                   LEFT JOIN viaturas v ON m.viatura_id = v.id 
                   WHERE u.tipo_usuario IN ('motorista', 'cobrador')";
} else if ($viatura_id) {
    $sqlUsuarios = "SELECT u.id, u.nome, u.tipo_usuario, v.modelo, v.matricula 
                   FROM usuarios u 
                   JOIN motoristas1 m ON u.id = m.usuario_id 
                   JOIN viaturas v ON m.viatura_id = v.id 
                   WHERE u.tipo_usuario IN ('motorista', 'cobrador') AND m.viatura_id = $viatura_id";
} else {
    $sqlUsuarios = "SELECT u.id, u.nome, u.tipo_usuario, v.modelo, v.matricula 
                   FROM usuarios u 
                   LEFT JOIN motoristas1 m ON u.id = m.usuario_id 
                   LEFT JOIN viaturas v ON m.viatura_id = v.id 
                   WHERE u.id = $userId";
}

$usuariosResult = mysqli_query($conn, $sqlUsuarios);

// Registrar o pagamento
$success_msg = '';
$error_msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['registrar_pagamento'])) {
    $usuario_id = mysqli_real_escape_string($conn, $_POST['usuario_id']);
    $valor = floatval($_POST['valor']);
    $data_pagamento = mysqli_real_escape_string($conn, $_POST['data_pagamento']);
    $metodo_pagamento = mysqli_real_escape_string($conn, $_POST['metodo_pagamento']);
    $descricao = mysqli_real_escape_string($conn, $_POST['descricao']);

    // Verificar permissões
    $permitido = false;
    if ($userType === 'proprietario') {
        $permitido = true;
    } else {
        // Verificar se o usuário está tentando registrar um pagamento para si mesmo
        // ou para alguém da mesma viatura
        if ($usuario_id == $userId) {
            $permitido = true;
        } else if ($viatura_id) {
            $checkSql = "SELECT m.viatura_id FROM motoristas m WHERE m.usuario_id = $usuario_id";
            $checkResult = mysqli_query($conn, $checkSql);
            if ($checkResult && mysqli_num_rows($checkResult) > 0) {
                $checkData = mysqli_fetch_assoc($checkResult);
                if ($checkData['viatura_id'] == $viatura_id) {
                    $permitido = true;
                }
            }
        }
    }

    if ($permitido) {
        // Inserir o pagamento no banco de dados
        $sqlInsert = "INSERT INTO pagamentos (usuario_id, valor, data_pagamento, metodo_pagamento, descricao, status_pagamento) 
                      VALUES ('$usuario_id', '$valor', '$data_pagamento', '$metodo_pagamento', '$descricao', 'Pendente')";

        if (mysqli_query($conn, $sqlInsert)) {
            $success_msg = "Pagamento registrado com sucesso!";
        } else {
            $error_msg = "Erro ao registrar pagamento: " . mysqli_error($conn);
        }
    } else {
        $error_msg = "Você não tem permissão para registrar pagamentos para este usuário.";
    }
}

// Obter histórico de pagamentos
if ($userType === 'proprietario') {
    $sqlPagamentos = "SELECT p.*, u.nome as usuario_nome 
                     FROM pagamentos p 
                     JOIN usuarios u ON p.usuario_id = u.id 
                     ORDER BY p.data_pagamento DESC 
                     LIMIT 10";
} else if ($viatura_id) {
    $sqlPagamentos = "SELECT p.*, u.nome as usuario_nome 
                     FROM pagamentos p 
                     JOIN usuarios u ON p.usuario_id = u.id 
                     JOIN motoristas1 m ON u.id = m.usuario_id 
                     WHERE m.viatura_id = $viatura_id 
                     ORDER BY p.data_pagamento DESC 
                     LIMIT 10";
} else {
    $sqlPagamentos = "SELECT p.*, u.nome as usuario_nome 
                     FROM pagamentos p 
                     JOIN usuarios u ON p.usuario_id = u.id 
                     WHERE p.usuario_id = $userId 
                     ORDER BY p.data_pagamento DESC 
                     LIMIT 10";
}

$pagamentosResult = mysqli_query($conn, $sqlPagamentos);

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
    <title>Registrar Pagamento - Xhalunga Transportes</title>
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

        .status-concluido {
            background-color: rgba(40, 167, 69, 0.2);
            color: var(--success);
        }

        .status-cancelado {
            background-color: rgba(220, 53, 69, 0.2);
            color: var(--danger);
        }

        /* Cards de estatísticas */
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
        <h1><i class="fas fa-money-bill-wave"></i> Xhalunga Transportes</h1>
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
                <li><a href="view_schedule.php"><i class="fas fa-calendar-alt"></i> Minha Agenda</a></li>
                <li><a href="registo_pagamento.php" class="active"><i class="fas fa-money-bill-wave"></i> Registar Pagamentos</a></li>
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
                <h2>Registro de Pagamentos</h2>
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

            <!-- Formulário de registro de pagamento -->
            <div class="form-container">
                <h3><i class="fas fa-plus-circle"></i> Registrar Novo Pagamento</h3>
                <form method="POST" action="">
                    <div class="form-group">
                        <label for="usuario_id">Funcionário</label>
                        <select name="usuario_id" class="form-control" required>
                            <?php 
                            // Reposicionar o ponteiro do resultado para poder usar novamente
                            mysqli_data_seek($usuariosResult, 0);
                            while ($usuario = mysqli_fetch_assoc($usuariosResult)): 
                            ?>
                                <option value="<?= $usuario['id']; ?>">
                                    <?= $usuario['nome']; ?> (<?= ucfirst($usuario['tipo_usuario']); ?>)
                                    <?php if (!empty($usuario['modelo'])): ?>
                                        - <?= $usuario['modelo']; ?> (<?= $usuario['matricula']; ?>)
                                    <?php endif; ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="valor">Valor do Pagamento (MZN)</label>
                        <input type="number" name="valor" step="0.01" min="0" required>
                    </div>

                    <div class="form-group">
                        <label for="data_pagamento">Data do Pagamento</label>
                        <input type="date" name="data_pagamento" value="<?php echo date('Y-m-d'); ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="metodo_pagamento">Método de Pagamento</label>
                        <select name="metodo_pagamento" required>
                            <option value="Dinheiro">Dinheiro</option>
                            <option value="Cartão">Cartão</option>
                            <option value="Transferência">Transferência Bancária</option>
                            <option value="MBWay">MBWay</option>
                            <option value="Cheque">Cheque</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="descricao">Descrição (opcional)</label>
                        <textarea name="descricao" rows="3" placeholder="Ex: Pagamento de salário, reembolso de despesas, etc."></textarea>
                    </div>

                    <button type="submit" name="registrar_pagamento" class="btn btn-success">
                        <i class="fas fa-check"></i> Registrar Pagamento
                    </button>
                </form>
            </div>

            <!-- Histórico de pagamentos -->
            <div class="tabela-container">
                <h3 style="padding: 15px; margin: 0; color: var(--primary-blue);">
                    <i class="fas fa-history"></i> Histórico de Pagamentos Recentes
                </h3>
                <table>
                    <thead>
                        <tr>
                            <th>Data</th>
                            <th>Funcionário</th>
                            <th>Valor</th>
                            <th>Método</th>
                            <th>Descrição</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($pagamentosResult && mysqli_num_rows($pagamentosResult) > 0): ?>
                            <?php while ($pagamento = mysqli_fetch_assoc($pagamentosResult)): 
                                $dataFormatada = date('d/m/Y', strtotime($pagamento['data_pagamento']));
                                $statusClass = 'status-' . strtolower($pagamento['status_pagamento']);
                            ?>
                            <tr>
                                <td><?php echo $dataFormatada; ?></td>
                                <td><?php echo htmlspecialchars($pagamento['usuario_nome']); ?></td>
                                <td>MZN <?php echo number_format($pagamento['valor'], 2, ',', '.'); ?></td>
                                <td><?php echo htmlspecialchars($pagamento['metodo_pagamento']); ?></td>
                                <td><?php echo htmlspecialchars($pagamento['descricao'] ?? '-'); ?></td>
                                <td><span class="status <?php echo $statusClass; ?>"><?php echo $pagamento['status_pagamento']; ?></span></td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" style="text-align: center;">Nenhum pagamento registrado.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>

    <script>
        // Validação do formulário
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.querySelector('form');
            
            form.addEventListener('submit', function(e) {
                const valor = document.querySelector('input[name="valor"]');
                
                if (parseFloat(valor.value) <= 0) {
                    e.preventDefault();
                    alert('O valor do pagamento deve ser maior que zero.');
                    valor.focus();
                }
            });
        });
    </script>
</body>
</html>
<?php mysqli_close($conn); ?>