<?php
session_start();
include 'database.php';

// Verificar se o usuário está logado como proprietário
if (!isset($_SESSION['tipo_usuario']) || $_SESSION['tipo_usuario'] !== 'proprietario') {
    header('Location: login.php');
    exit();
}

// Processar ações (editar/excluir)
if (isset($_GET['action'])) {
    $action = $_GET['action'];
    $cobrador_id = isset($_GET['cobrador_id']) ? intval($_GET['cobrador_id']) : 0;
    $viatura_id = isset($_GET['viatura_id']) ? intval($_GET['viatura_id']) : 0;

    try {
        $conn->begin_transaction();

        if ($action === 'delete' && $cobrador_id && $viatura_id) {
            // Remover associação
            $sql_delete = "DELETE FROM cobradores WHERE usuario_id = ? AND viatura_id = ?";
            $stmt_delete = $conn->prepare($sql_delete);
            $stmt_delete->bind_param("ii", $cobrador_id, $viatura_id);
            $stmt_delete->execute();

            // Remover cobrador da viatura
            $sql_viatura = "UPDATE viaturas SET cobrador_id = NULL WHERE id = ? AND cobrador_id = ?";
            $stmt_viatura = $conn->prepare($sql_viatura);
            $stmt_viatura->bind_param("ii", $viatura_id, $cobrador_id);
            $stmt_viatura->execute();

            // Registrar atividade
            $usuario_id = $_SESSION['user_id'];
            $descricao = "Remoção de associação de cobrador: Cobrador ID $cobrador_id, Viatura ID $viatura_id";
            $sql_atividade = "INSERT INTO atividades (usuario_id, descricao, data_criacao) 
                             VALUES (?, ?, NOW())";
            $stmt_atividade = $conn->prepare($sql_atividade);
            $stmt_atividade->bind_param("is", $usuario_id, $descricao);
            $stmt_atividade->execute();

            $_SESSION['mensagem'] = "Associação removida com sucesso!";
            $_SESSION['tipo_mensagem'] = "success";
        }

        $conn->commit();
    } catch (Exception $e) {
        $conn->rollback();
        $_SESSION['mensagem'] = "Erro ao processar ação: " . $e->getMessage();
        $_SESSION['tipo_mensagem'] = "error";
    }

    header('Location: ' . $_SERVER['PHP_SELF']);
    exit();
}

// Buscar todas as associações de cobradores
$sql_associacoes = "SELECT c.usuario_id, u.nome as cobrador_nome, u.telefone, u.email,
                   v.id as viatura_id, v.modelo as viatura_modelo, v.matricula as viatura_matricula,
                   v.tipo_veiculo, c.turno, c.bairro, c.telefone_contato,
                   v.status as viatura_status, m.nome as motorista_nome,
                   p.nome as proprietario_nome, v.capacidade,
                   (SELECT COUNT(*) FROM reserva r WHERE r.viatura_id = v.id AND r.status = 'confirmada') as reservas_ativas
                   FROM cobradores c
                   INNER JOIN usuarios u ON c.usuario_id = u.id
                   INNER JOIN viaturas v ON c.viatura_id = v.id
                   LEFT JOIN usuarios m ON v.motorista_id = m.id
                   LEFT JOIN usuarios p ON v.proprietario_id = p.id
                   ORDER BY v.status DESC, c.turno, u.nome ASC";
$associacoes = $conn->query($sql_associacoes);

// Buscar estatísticas
$sql_estatisticas = "SELECT 
                    COUNT(DISTINCT c.usuario_id) as total_cobradores,
                    COUNT(DISTINCT c.viatura_id) as total_viaturas_com_cobrador,
                    (SELECT COUNT(*) FROM viaturas WHERE status = 'ativo') as total_viaturas_ativas,
                    (SELECT COUNT(*) FROM usuarios WHERE tipo_usuario = 'cobrador') as total_cobradores_sistema
                    FROM cobradores c";
$estatisticas = $conn->query($sql_estatisticas);
$stats = $estatisticas->fetch_assoc();

// Fechar conexão
$conn->close();
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Associações de Cobrador - Xhalunga Transportes</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* [Manter todo o CSS anterior] */
        /* ... */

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
                <li><a href="cadastro_associar_cobrador.php"><i class="fas fa-user-tie"></i> Associar Cobrador</a></li>
                <li><a href="cadastro_associr_motorista.php"><i class="fas fa-user"></i> Associar Motorista</a></li>
                <li><a href="api_rota2.php"><i class="fas fa-route"></i> API de Rotas</a></li>
                <li><a href="associacao_cobrador.php" class="active"><i class="fas fa-link"></i> Associação de Cobrador</a></li>
                <li><a href="alterar_status.php"><i class="fas fa-exchange-alt"></i> Alterar Status</a></li>
                <li><a href="listar_notificacoes.php"><i class="fas fa-bell"></i> Notificações</a></li>
                <li><a href="proprietario_dashboardExp.php"><i class="fas fa-tasks"></i> Minhas Tarefas</a></li>
                <li><a href="proprietario2.php"><i class="fas fa-check-circle"></i> Finalizar Cadastro</a></li>
                <li><a href="proprietario_perfil.php"><i class="fas fa-user-circle"></i> Meu Perfil</a></li>
            </ul>
        </aside>
        <main class="content">
            <div class="page-header">
                <h1 class="page-title"><i class="fas fa-link"></i> Associações de Cobrador</h1>
                <div class="breadcrumb">
                    <a href="proprietario_dashboardExp.php">Dashboard</a> <span>/</span> <span>Associações de Cobrador</span>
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
                        <h2 class="card-title"><i class="fas fa-chart-bar"></i> Estatísticas</h2>
                    </div>
                    <div class="card-content">
                        <p>Total de Cobradores: <strong><?php echo $stats['total_cobradores_sistema']; ?></strong></p>
                        <p>Cobradores Ativos: <strong><?php echo $stats['total_cobradores']; ?></strong></p>
                        <p>Viaturas com Cobrador: <strong><?php echo $stats['total_viaturas_com_cobrador']; ?> / <?php echo $stats['total_viaturas_ativas']; ?></strong></p>
                    </div>
                </div>
                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title"><i class="fas fa-info-circle"></i> Informações</h2>
                    </div>
                    <div class="card-content">
                        <p>Esta página mostra todas as associações de cobradores às viaturas do sistema. Você pode visualizar, editar ou remover associações.</p>
                    </div>
                </div>
                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title"><i class="fas fa-clock"></i> Turnos</h2>
                    </div>
                    <div class="card-content">
                        <p><strong>Manhã:</strong> 06:00 - 12:00</p>
                        <p><strong>Tarde:</strong> 12:00 - 18:00</p>
                        <p><strong>Noite:</strong> 18:00 - 24:00</p>
                    </div>
                </div>
            </div>

            <div class="table-container">
                <div class="table-header">
                    <h2 class="table-title"><i class="fas fa-list"></i> Todas as Associações</h2>
                    <a href="cadastro_associar_cobrador.php" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Nova Associação
                    </a>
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
                            <th>Capacidade</th>
                            <th>Reservas</th>
                            <th>Status</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($associacoes->num_rows > 0): ?>
                            <?php while ($associacao = $associacoes->fetch_assoc()): ?>
                                <tr data-status="<?php echo $associacao['viatura_status']; ?>">
                                    <td>
                                        <strong><?php echo htmlspecialchars($associacao['cobrador_nome']); ?></strong>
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
                                        <span class="status-badge <?php echo $associacao['turno'] === 'manhã' ? 'status-active' : ($associacao['turno'] === 'tarde' ? 'status-pending' : 'status-inactive'); ?>">
                                            <?php echo htmlspecialchars(ucfirst($associacao['turno'])); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php echo htmlspecialchars($associacao['bairro'] ?? 'N/A'); ?>
                                    </td>
                                    <td>
                                        <?php echo htmlspecialchars($associacao['capacidade']); ?> lugares
                                    </td>
                                    <td>
                                        <span class="<?php echo $associacao['reservas_ativas'] > 0 ? 'status-active' : 'status-inactive'; ?>">
                                            <?php echo $associacao['reservas_ativas']; ?> ativa(s)
                                        </span>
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
                        <?php else: ?>
                            <tr>
                                <td colspan="10" style="text-align: center; padding: 20px;">
                                    <i class="fas fa-info-circle" style="color: var(--dark-gray); font-size: 2rem; margin-bottom: 10px;"></i>
                                    <p>Nenhuma associação de cobrador encontrada.</p>
                                    <a href="cadastro_associar_cobrador.php" class="btn btn-primary">
                                        <i class="fas fa-plus"></i> Criar Primeira Associação
                                    </a>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>

    <script>
        // Funções para editar e excluir associações
        function editarAssociacao(cobradorId, viaturaId) {
            window.location.href = 'cadastro_associar_cobrador.php?editar=true&cobrador_id=' + cobradorId + '&viatura_id=' + viaturaId;
        }

        function excluirAssociacao(cobradorId, viaturaId) {
            if (confirm('Tem certeza que deseja excluir esta associação?\n\nEsta ação não pode ser desfeita.')) {
                window.location.href = '<?php echo $_SERVER['PHP_SELF']; ?>?action=delete&cobrador_id=' + cobradorId + '&viatura_id=' + viaturaId;
            }
        }

        // Filtrar tabela por status
        function filtrarTabela(status) {
            const linhas = document.querySelectorAll('#tabela-associacoes tbody tr');
            linhas.forEach(linha => {
                if (status === 'todos' || linha.getAttribute('data-status') === status) {
                    linha.style.display = '';
                } else {
                    linha.style.display = 'none';
                }
            });
        }
    </script>
</body>
</html>