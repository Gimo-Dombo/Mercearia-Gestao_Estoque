<?php
session_start();
include 'database.php';

// Verificar se o usuário está logado como proprietário
if (!isset($_SESSION['tipo_usuario']) || $_SESSION['tipo_usuario'] !== 'proprietario') {
    header('Location: login.php');
    exit();
}

// Processar o formulário quando for submetido
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Coletar e sanitizar os dados do formulário
    $cobrador_id = intval($_POST['cobrador']);
    $viatura_id = intval($_POST['viatura']);
    $turno = !empty($_POST['turno']) ? $conn->real_escape_string($_POST['turno']) : NULL;
    $bairro = !empty($_POST['bairro']) ? $conn->real_escape_string($_POST['bairro']) : NULL;
    $telefone_contato = !empty($_POST['telefone_contato']) ? $conn->real_escape_string($_POST['telefone_contato']) : NULL;

    try {
        // Iniciar transação
        $conn->begin_transaction();

        // 1. Verificar se o cobrador já está associado a outra viatura
        $sql_verificar = "SELECT id FROM cobradores WHERE usuario_id = ? AND viatura_id != ?";
        $stmt_verificar = $conn->prepare($sql_verificar);
        $stmt_verificar->bind_param("ii", $cobrador_id, $viatura_id);
        $stmt_verificar->execute();
        $result_verificar = $stmt_verificar->get_result();
        
        if ($result_verificar->num_rows > 0) {
            throw new Exception("Este cobrador já está associado a outra viatura.");
        }

        // 2. Atualizar a viatura com o cobrador
        $sql_viatura = "UPDATE viaturas SET cobrador_id = ? WHERE id = ?";
        $stmt_viatura = $conn->prepare($sql_viatura);
        $stmt_viatura->bind_param("ii", $cobrador_id, $viatura_id);
        $stmt_viatura->execute();

        // 3. Verificar se já existe um registro do cobrador
        $sql_check = "SELECT id FROM cobradores WHERE usuario_id = ?";
        $stmt_check = $conn->prepare($sql_check);
        $stmt_check->bind_param("i", $cobrador_id);
        $stmt_check->execute();
        $result_check = $stmt_check->get_result();

        if ($result_check->num_rows > 0) {
            // Atualizar registro existente
            $row = $result_check->fetch_assoc();
            $cobrador_table_id = $row['id'];
            
            $sql_update = "UPDATE cobradores SET viatura_id = ?, turno = ?, bairro = ?, 
                          telefone_contato = ? WHERE id = ?";
            $stmt_update = $conn->prepare($sql_update);
            $stmt_update->bind_param("isssi", $viatura_id, $turno, $bairro, $telefone_contato, $cobrador_table_id);
            $stmt_update->execute();
        } else {
            // Inserir novo registro
            $sql_insert = "INSERT INTO cobradores (usuario_id, viatura_id, turno, bairro, telefone_contato) 
                          VALUES (?, ?, ?, ?, ?)";
            $stmt_insert = $conn->prepare($sql_insert);
            $stmt_insert->bind_param("iisss", $cobrador_id, $viatura_id, $turno, $bairro, $telefone_contato);
            $stmt_insert->execute();
        }

        // 4. Registrar a atividade
        $usuario_id = $_SESSION['user_id'];
        $descricao = "Associação de cobrador à viatura: Cobrador ID $cobrador_id, Viatura ID $viatura_id";
        $sql_atividade = "INSERT INTO atividades (usuario_id, descricao, data_criacao) 
                         VALUES (?, ?, NOW())";
        $stmt_atividade = $conn->prepare($sql_atividade);
        $stmt_atividade->bind_param("is", $usuario_id, $descricao);
        $stmt_atividade->execute();

        // 5. Criar notificação para o cobrador
        $sql_notificacao = "INSERT INTO notificacoes (usuario_id, mensagem, data_envio, lida) 
                           VALUES (?, ?, NOW(), 0)";
        $mensagem_notificacao = "Você foi associado a uma nova viatura como cobrador. Verifique os detalhes no seu painel.";
        $stmt_notificacao = $conn->prepare($sql_notificacao);
        $stmt_notificacao->bind_param("is", $cobrador_id, $mensagem_notificacao);
        $stmt_notificacao->execute();

        // Confirmar transação
        $conn->commit();

        $_SESSION['mensagem'] = "Cobrador associado à viatura com sucesso!";
        $_SESSION['tipo_mensagem'] = "success";
        
    } catch (Exception $e) {
        // Reverter transação em caso de erro
        $conn->rollback();
        $_SESSION['mensagem'] = "Erro ao associar cobrador: " . $e->getMessage();
        $_SESSION['tipo_mensagem'] = "error";
    }

    // Redirecionar de volta para o formulário
    header('Location: ' . $_SERVER['PHP_SELF']);
    exit();
}

// Buscar cobradores disponíveis (usuários do tipo cobrador)
$sql_cobradores = "SELECT u.id, u.nome, u.telefone, u.email, u.cidade,
                  (SELECT COUNT(*) FROM cobradores c WHERE c.usuario_id = u.id) as ja_associado
                  FROM usuarios u 
                  WHERE u.tipo_usuario = 'cobrador' 
                  ORDER BY u.nome";
$cobradores = $conn->query($sql_cobradores);

// Buscar viaturas disponíveis
$sql_viaturas = "SELECT v.id, v.modelo, v.matricula, v.capacidade, v.tipo_veiculo, 
                 v.rota_partida, v.rota_destino, v.pontos_atuacao,
                 (SELECT nome FROM usuarios WHERE id = v.proprietario_id) as proprietario,
                 (SELECT nome FROM usuarios WHERE id = v.motorista_id) as motorista
                FROM viaturas v 
                WHERE v.status = 'ativo' 
                ORDER BY v.modelo";
$viaturas = $conn->query($sql_viaturas);

// Buscar bairros disponíveis
$sql_bairros = "SELECT DISTINCT bairro FROM cobradores WHERE bairro IS NOT NULL
               UNION
               SELECT DISTINCT pontos_atuacao as bairro FROM viaturas WHERE pontos_atuacao IS NOT NULL
               UNION
               SELECT DISTINCT cidade as bairro FROM usuarios WHERE cidade IS NOT NULL
               ORDER BY bairro";
$bairros = $conn->query($sql_bairros);

// Buscar associações existentes para exibir na tabela
$sql_associacoes = "SELECT c.usuario_id, u.nome as cobrador_nome, u.telefone, u.email,
                   v.id as viatura_id, v.modelo as viatura_modelo, v.matricula as viatura_matricula,
                   v.tipo_veiculo, c.turno, c.bairro, c.telefone_contato,
                   v.status as viatura_status, m.nome as motorista_nome
                   FROM cobradores c
                   INNER JOIN usuarios u ON c.usuario_id = u.id
                   INNER JOIN viaturas v ON c.viatura_id = v.id
                   LEFT JOIN usuarios m ON v.motorista_id = m.id
                   ORDER BY v.status DESC, u.nome ASC";
$associacoes = $conn->query($sql_associacoes);

// Fechar conexão
$conn->close();
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Associar Cobrador - Xhalunga Transportes</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/css/select2.min.css">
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

        .top-bar-actions {
            display: flex;
            gap: 15px;
            align-items: center;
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

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }

        .page-title {
            color: var(--primary-blue);
            font-size: 1.8rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .breadcrumb {
            display: flex;
            gap: 10px;
            color: var(--dark-gray);
        }

        .breadcrumb a {
            color: var(--secondary-blue);
            text-decoration: none;
        }

        .breadcrumb span {
            color: var(--dark-gray);
        }

        /* Form Container */
        .form-container {
            background-color: var(--white);
            border-radius: var(--radius);
            padding: 25px;
            box-shadow: var(--shadow);
            margin-bottom: 30px;
        }

        .form-section {
            margin-bottom: 25px;
            padding-bottom: 20px;
            border-bottom: 1px solid var(--light-gray);
        }

        .form-section:last-child {
            border-bottom: none;
            margin-bottom: 0;
            padding-bottom: 0;
        }

        .form-section-title {
            color: var(--primary-blue);
            margin-bottom: 20px;
            font-size: 1.3rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .form-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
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

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid var(--medium-gray);
            border-radius: var(--radius);
            font-size: 1rem;
            transition: var(--transition);
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            border-color: var(--primary-blue);
            outline: none;
            box-shadow: 0 0 0 3px rgba(26, 75, 140, 0.1);
        }

        .form-actions {
            display: flex;
            justify-content: flex-end;
            gap: 15px;
            margin-top: 25px;
        }

        .btn {
            padding: 12px 25px;
            border: none;
            border-radius: var(--radius);
            font-size: 1rem;
            font-weight: 500;
            cursor: pointer;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-primary {
            background-color: var(--primary-blue);
            color: var(--white);
        }

        .btn-primary:hover {
            background-color: var(--secondary-blue);
        }

        .btn-secondary {
            background-color: var(--medium-gray);
            color: var(--dark-gray);
        }

        .btn-secondary:hover {
            background-color: var(--dark-gray);
            color: var(--white);
        }

        /* Cards */
        .cards-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .card {
            background-color: var(--white);
            border-radius: var(--radius);
            padding: 20px;
            box-shadow: var(--shadow);
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
            padding-bottom: 15px;
            border-bottom: 1px solid var(--light-gray);
        }

        .card-title {
            color: var(--primary-blue);
            font-size: 1.2rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .card-content {
            color: var(--dark-gray);
        }

        /* Table */
        .table-container {
            background-color: var(--white);
            border-radius: var(--radius);
            overflow: hidden;
            box-shadow: var(--shadow);
            margin-bottom: 30px;
        }

        .table-header {
            padding: 20px;
            background-color: var(--light-blue);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .table-title {
            color: var(--primary-blue);
            font-size: 1.2rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            padding: 15px 20px;
            text-align: left;
            border-bottom: 1px solid var(--light-gray);
        }

        th {
            background-color: var(--light-blue);
            color: var(--primary-blue);
            font-weight: 600;
        }

        tr:hover {
            background-color: var(--light-gray);
        }

        .status-badge {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
        }

        .status-active {
            background-color: rgba(40, 167, 69, 0.2);
            color: var(--success);
        }

        .status-inactive {
            background-color: rgba(220, 53, 69, 0.2);
            color: var(--danger);
        }

        .action-buttons {
            display: flex;
            gap: 10px;
        }

        .btn-icon {
            padding: 8px;
            border-radius: var(--radius);
            color: var(--white);
            cursor: pointer;
            transition: var(--transition);
        }

        .btn-edit {
            background-color: var(--secondary-blue);
        }

        .btn-edit:hover {
            background-color: var(--primary-blue);
        }

        .btn-delete {
            background-color: var(--danger);
        }

        .btn-delete:hover {
            background-color: #bd2130;
        }

        /* Select2 customization */
        .select2-container--default .select2-selection--single {
            height: 46px;
            padding: 10px 15px;
            border: 1px solid var(--medium-gray);
            border-radius: var(--radius);
        }

        .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 44px;
        }

        .select2-container--default .select2-selection--single .select2-selection__rendered {
            line-height: 24px;
        }

        .select2-container--default .select2-results__option--highlighted[aria-selected] {
            background-color: var(--primary-blue);
        }

        /* Mensagens de alerta */
        .alert {
            padding: 15px 20px;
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
            
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .cards-container {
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
            
            .top-bar-actions {
                flex-direction: column;
                gap: 10px;
            }
            
            .user-info {
                flex-direction: column;
            }
            
            .content {
                padding: 15px;
            }
            
            .page-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }
            
            .form-actions {
                flex-direction: column;
            }
            
            .btn {
                width: 100%;
                justify-content: center;
            }
            
            th, td {
                padding: 10px 15px;
            }
            
            .action-buttons {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <header class="top-bar">
        <h1><i class="fas fa-bus"></i> Xhalunga Transportes</h1>
        <div class="top-bar-actions">
            <div class="user-info">
                <img src="<?php echo $_SESSION['foto_perfil'] ?? 'uploads/exemplo_perfil.jpg'; ?>" alt="Foto do Usuário" class="profile-img-small">
                <span>Bem-vindo, <?php echo $_SESSION['nome']; ?></span>
                <a href="?logout=true"><i class="fas fa-sign-out-alt"></i> Sair</a>
            </div>
        </div>
    </header>
    <div class="main-container">
        <aside class="sidebar">
            <ul>
                <li><a href="proprietario_dashboardExp.php"><i class="fas fa-chart-line"></i> Visão Geral</a></li>
                <li><a href="cadastro_viatura002.php"><i class="fas fa-bus-alt"></i> Cadastrar Viaturas</a></li>
                <li><a href="cadastro_associar_cobrador.php" class="active"><i class="fas fa-user-tie"></i> Associar Cobrador</a></li>
                <li><a href="cadastro_associr_motorista.php"><i class="fas fa-user"></i> Associar Motorista</a></li>
                <li><a href="api_rota2.html"><i class="fas fa-route"></i> API de Rotas</a></li>
                <li><a href="associacao_cobrador.php"><i class="fas fa-link"></i> Associação de Cobrador</a></li>
                <li><a href="alterar_status.php"><i class="fas fa-exchange-alt"></i> Alterar Status</a></li>
                <li><a href="listar_notificacoes.php"><i class="fas fa-bell"></i> Notificações</a></li>
                <li><a href="proprietario_dashboardExp.php"><i class="fas fa-tasks"></i> Minhas Tarefas</a></li>
                <li><a href="proprietario2.php"><i class="fas fa-check-circle"></i> Finalizar Cadastro</a></li>
                <li><a href="proprietario_perfil.php"><i class="fas fa-user-circle"></i> Meu Perfil</a></li>
            </ul>
        </aside>
        <main class="content">
            <div class="page-header">
                <h1 class="page-title"><i class="fas fa-user-tie"></i> Associar Cobrador a Viatura</h1>
                <div class="breadcrumb">
                    <a href="proprietario_dashboardExp.php">Dashboard</a> <span>/</span> <span>Associar Cobrador</span>
                </div>
            </div>

            <!-- Exibir mensagens de sucesso/erro -->
            <?php if (isset($_SESSION['mensagem'])): ?>
                <div class="alert <?php echo $_SESSION['tipo_mensagem'] === 'success' ? 'alert-success' : 'alert-error'; ?>">
                    <i class="fas <?php echo $_SESSION['tipo_mensagem'] === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'; ?>"></i>
                    <?php echo $_SESSION['mensagem']; ?>
                </div>
                <?php 
                unset($_SESSION['mensagem']);
                unset($_SESSION['tipo_mensagem']);
                ?>
            <?php endif; ?>

            <div class="cards-container">
                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title"><i class="fas fa-info-circle"></i> Informações</h2>
                    </div>
                    <div class="card-content">
                        <p>Nesta seção você pode associar cobradores às viaturas do sistema. Cada viatura pode ter apenas um cobrador por turno.</p>
                    </div>
                </div>
                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title"><i class="fas fa-exclamation-triangle"></i> Importante</h2>
                    </div>
                    <div class="card-content">
                        <p>Verifique se o cobrador não está já associado a outra viatura no mesmo turno antes de realizar a associação.</p>
                    </div>
                </div>
                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title"><i class="fas fa-chart-bar"></i> Estatísticas</h2>
                    </div>
                    <div class="card-content">
                        <p>Cobradores disponíveis: <strong><?php echo $cobradores->num_rows; ?></strong></p>
                        <p>Viaturas disponíveis: <strong><?php echo $viaturas->num_rows; ?></strong></p>
                        <p>Associações ativas: <strong><?php echo $associacoes->num_rows; ?></strong></p>
                    </div>
                </div>
            </div>

            <div class="form-container">
                <form action="<?php echo $_SERVER['PHP_SELF']; ?>" method="POST" id="formAssociacao">
                    <div class="form-section">
                        <h2 class="form-section-title"><i class="fas fa-user-tie"></i> Dados do Cobrador</h2>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="cobrador">Selecionar Cobrador *</label>
                                <select id="cobrador" name="cobrador" required class="select2">
                                    <option value="">Selecione um cobrador</option>
                                    <?php while ($cobrador = $cobradores->fetch_assoc()): ?>
                                        <option value="<?php echo $cobrador['id']; ?>" 
                                                data-telefone="<?php echo $cobrador['telefone']; ?>"
                                                data-email="<?php echo $cobrador['email']; ?>"
                                                data-cidade="<?php echo $cobrador['cidade']; ?>">
                                            <?php echo htmlspecialchars($cobrador['nome'] ?? ''); ?> 
                                            - <?php echo htmlspecialchars($cobrador['telefone'] ?? ''); ?>
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="telefone_contato">Telefone de Contato *</label>
                                <input type="text" id="telefone_contato" name="telefone_contato" required 
                                       placeholder="Ex: +258 84 123 4567" class="form-control">
                            </div>
                        </div>
                    </div>

                    <div class="form-section">
                        <h2 class="form-section-title"><i class="fas fa-bus"></i> Dados da Viatura</h2>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="viatura">Selecionar Viatura *</label>
                                <select id="viatura" name="viatura" required class="select2">
                                    <option value="">Selecione uma viatura</option>
                                    <?php 
                                    while ($viatura = $viaturas->fetch_assoc()): 
                                        $cobrador_atual = $viatura['cobrador_id'] ? " (Cobrador atual: " . $viatura['cobrador_id'] . ")" : "";
                                    ?>
                                        <option value="<?php echo $viatura['id']; ?>" 
                                                data-modelo="<?php echo $viatura['modelo']; ?>"
                                                data-matricula="<?php echo $viatura['matricula']; ?>"
                                                data-motorista="<?php echo $viatura['motorista'] ?? 'N/A'; ?>"
                                                data-capacidade="<?php echo $viatura['capacidade']; ?>">
                                            <?php echo htmlspecialchars($viatura['modelo']); ?> 
                                            (<?php echo htmlspecialchars($viatura['matricula']); ?>)
                                            - Motorista: <?php echo htmlspecialchars($viatura['motorista'] ?? 'N/A'); ?>
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="turno">Turno de Trabalho *</label>
                                <select id="turno" name="turno" required class="form-control">
                                    <option value="">Selecione o turno</option>
                                    <option value="manhã">Manhã (06:00 - 12:00)</option>
                                    <option value="tarde">Tarde (12:00 - 18:00)</option>
                                    <option value="noite">Noite (18:00 - 24:00)</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="form-section">
                        <h2 class="form-section-title"><i class="fas fa-map-marker-alt"></i> Área de Atuação</h2>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="bairro">Bairro de Atuação</label>
                                <select id="bairro" name="bairro" class="select2">
                                    <option value="">Selecione o bairro de atuação</option>
                                    <?php while ($bairro = $bairros->fetch_assoc()): ?>
                                        <option value="<?php echo htmlspecialchars($bairro['bairro']); ?>">
                                            <?php echo htmlspecialchars($bairro['bairro']); ?>
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="form-actions">
                        <button type="reset" class="btn btn-secondary"><i class="fas fa-times"></i> Cancelar</button>
                        <button type="submit" class="btn btn-primary" id="btnSubmit">
                            <i class="fas fa-save"></i> Associar Cobrador
                        </button>
                    </div>
                </form>
            </div>

            <div class="table-container">
                <div class="table-header">
                    <h2 class="table-title"><i class="fas fa-list"></i> Associações Existentes</h2>
                </div>
                <table id="tabela-associacoes">
                    <thead>
                        <tr>
                            <th>Cobrador</th>
                            <th>Contato</th>
                            <th>Viatura</th>
                            <th>Motorista</th>
                            <th>Turno</th>
                            <th>Bairro</th>
                            <th>Status</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        while ($associacao = $associacoes->fetch_assoc()): 
                        ?>
                            <tr data-status="<?php echo $associacao['viatura_status']; ?>">
                                <td>
                                    <?php echo htmlspecialchars($associacao['cobrador_nome']); ?>
                                </td>
                                <td>
                                    <?php echo htmlspecialchars($associacao['telefone_contato']); ?>
                                    <?php if ($associacao['email']): ?>
                                        <br><small><?php echo htmlspecialchars($associacao['email']); ?></small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php echo htmlspecialchars($associacao['viatura_modelo']); ?>
                                    <br><small><?php echo htmlspecialchars($associacao['viatura_matricula']); ?></small>
                                </td>
                                <td>
                                    <?php echo htmlspecialchars($associacao['motorista_nome'] ?? 'N/A'); ?>
                                </td>
                                <td>
                                    <?php echo htmlspecialchars(ucfirst($associacao['turno'])); ?>
                                </td>
                                <td>
                                    <?php echo htmlspecialchars($associacao['bairro'] ?? 'N/A'); ?>
                                </td>
                                <td>
                                    <span class="status-badge <?php echo $associacao['viatura_status'] === 'ativo' ? 'status-active' : 'status-inactive'; ?>">
                                        <?php echo $associacao['viatura_status'] === 'ativo' ? 'Ativo' : 'Inativo'; ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <button class="btn-icon btn-edit" onclick="editarAssociacao(<?php echo $associacao['usuario_id']; ?>, <?php echo $associacao['viatura_id']; ?>)">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button class="btn-icon btn-delete" onclick="excluirAssociacao(<?php echo $associacao['usuario_id']; ?>, <?php echo $associacao['viatura_id']; ?>)">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/js/select2.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/js/i18n/pt-BR.min.js"></script>
    <script>
        // Inicializar Select2
        $(document).ready(function() {
            $('.select2').select2({
                language: 'pt-BR',
                placeholder: "Selecione uma opção",
                allowClear: true
            });
        });

        // Preenchimento automático de campos
        document.getElementById('cobrador').addEventListener('change', function() {
            const selectedOption = this.options[this.selectedIndex];
            const telefone = selectedOption.getAttribute('data-telefone');
            const email = selectedOption.getAttribute('data-email');
            const cidade = selectedOption.getAttribute('data-cidade');
            
            // Preencher telefone de contato se estiver vazio
            if (telefone && !document.getElementById('telefone_contato').value) {
                document.getElementById('telefone_contato').value = telefone;
            }
            
            // Preencher bairro se estiver vazio e houver cidade
            if (cidade && !document.getElementById('bairro').value) {
                $('#bairro').val(cidade).trigger('change');
            }
        });

        document.getElementById('viatura').addEventListener('change', function() {
            const selectedOption = this.options[this.selectedIndex];
            const pontosAtuacao = selectedOption.getAttribute('data-pontos-atuacao');
            
            // Preencher bairro com base nos pontos de atuação da viatura
            if (pontosAtuacao && !document.getElementById('bairro').value) {
                $('#bairro').val(pontosAtuacao).trigger('change');
            }
        });

        // Funções para editar e excluir associações
        function editarAssociacao(cobradorId, viaturaId) {
            if (confirm('Deseja editar esta associação?')) {
                window.location.href = 'editar_associacao_cobrador.php?cobrador_id=' + cobradorId + '&viatura_id=' + viaturaId;
            }
        }

        function excluirAssociacao(cobradorId, viaturaId) {
            if (confirm('Tem certeza que deseja excluir esta associação?')) {
                window.location.href = 'excluir_associacao_cobrador.php?cobrador_id=' + cobradorId + '&viatura_id=' + viaturaId;
            }
        }

        // Validação do formulário
        document.getElementById('formAssociacao').addEventListener('submit', function(e) {
            const cobrador = document.getElementById('cobrador').value;
            const viatura = document.getElementById('viatura').value;
            const turno = document.getElementById('turno').value;
            const telefone = document.getElementById('telefone_contato').value;
            
            if (!cobrador || !viatura || !turno || !telefone) {
                e.preventDefault();
                alert('Por favor, preencha todos os campos obrigatórios.');
            }
        });

        // Máscara para telefone
        document.getElementById('telefone_contato').addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            if (value.length > 0) {
                value = '+258 ' + value;
                if (value.length > 8) {
                    value = value.substring(0, 8) + ' ' + value.substring(8);
                }
                if (value.length > 12) {
                    value = value.substring(0, 12) + ' ' + value.substring(12);
                }
            }
            e.target.value = value;
        });
    </script>
</body>
</html>