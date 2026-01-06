<?php
include 'database.php';
session_start();

// Verificar se o usuário é proprietário e está logado
if (!isset($_SESSION['usuario_id']) || $_SESSION['tipo_usuario'] !== 'proprietario') {
    header('Location: login.php');
    exit();
}

// Verificar se o ID da tarefa foi passado
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header('Location: proprietario_dashboardExp.php');
    exit();
}

$tarefa_id = intval($_GET['id']);
$proprietario_id = $_SESSION['usuario_id'];

// Buscar detalhes da tarefa
$sqlTarefa = "SELECT tarefas.*, 
                     usuarios.nome as motorista_nome, 
                     usuarios.telefone as motorista_telefone,
                     viaturas.matricula, 
                     viaturas.modelo, 
                     viaturas.capacidade,
                     viaturas.tipo_veiculo,
                     cobradores.nome as cobrador_nome
              FROM tarefas 
              JOIN usuarios ON tarefas.usuario_id = usuarios.id 
              JOIN viaturas ON tarefas.viatura_id = viaturas.id
              LEFT JOIN cobradores ON viaturas.cobrador_id = cobradores.id
              WHERE tarefas.id = $tarefa_id 
              AND viaturas.proprietario_id = $proprietario_id";

$resultTarefa = mysqli_query($conn, $sqlTarefa);

// Verificar se a tarefa existe e pertence ao proprietário
if (mysqli_num_rows($resultTarefa) === 0) {
    header('Location: proprietario_dashboardExp.php');
    exit();
}

$tarefa = mysqli_fetch_assoc($resultTarefa);

// Buscar histórico de status da tarefa
$sqlHistorico = "SELECT * FROM historico_tarefas 
                 WHERE tarefa_id = $tarefa_id 
                 ORDER BY data_alteracao DESC";
$resultHistorico = mysqli_query($conn, $sqlHistorico);

// Processar alteração de status
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['novo_status'])) {
    $novo_status = mysqli_real_escape_string($conn, $_POST['novo_status']);
    $observacoes = mysqli_real_escape_string($conn, $_POST['observacoes'] ?? '');
    
    // Atualizar status da tarefa
    $sqlUpdate = "UPDATE tarefas SET status = '$novo_status' WHERE id = $tarefa_id";
    
    if (mysqli_query($conn, $sqlUpdate)) {
        // Registrar no histórico
        $sqlHistorico = "INSERT INTO historico_tarefas (tarefa_id, status_anterior, status_novo, observacoes, usuario_id)
                         VALUES ($tarefa_id, '{$tarefa['status']}', '$novo_status', '$observacoes', $proprietario_id)";
        mysqli_query($conn, $sqlHistorico);
        
        // Atualizar dados da tarefa
        $tarefa['status'] = $novo_status;
        
        $_SESSION['mensagem'] = "Status da tarefa atualizado com sucesso!";
        $_SESSION['tipo_mensagem'] = "success";
    } else {
        $_SESSION['mensagem'] = "Erro ao atualizar status: " . mysqli_error($conn);
        $_SESSION['tipo_mensagem'] = "error";
    }
    
    header('Location: ' . $_SERVER['REQUEST_URI']);
    exit();
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detalhes da Tarefa - Xhalunga Transportes</title>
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
            padding: 0;
            margin: 0;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }

        /* Header */
        .header {
            background: linear-gradient(135deg, var(--primary-blue), var(--dark-blue));
            color: var(--white);
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: var(--shadow);
        }

        .header h1 {
            font-size: 1.8rem;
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

        /* Breadcrumb */
        .breadcrumb {
            display: flex;
            gap: 10px;
            margin: 20px 0;
            color: var(--dark-gray);
        }

        .breadcrumb a {
            color: var(--secondary-blue);
            text-decoration: none;
        }

        /* Card */
        .card {
            background-color: var(--white);
            border-radius: var(--radius);
            padding: 25px;
            box-shadow: var(--shadow);
            margin-bottom: 30px;
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 1px solid var(--light-gray);
        }

        .card-title {
            color: var(--primary-blue);
            font-size: 1.5rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        /* Status badge */
        .status-badge {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
        }

        .status-pendente {
            background-color: rgba(255, 193, 7, 0.2);
            color: var(--warning);
        }

        .status-andamento {
            background-color: rgba(40, 167, 69, 0.2);
            color: var(--success);
        }

        .status-concluida {
            background-color: rgba(23, 162, 184, 0.2);
            color: var(--info);
        }

        .status-cancelada {
            background-color: rgba(220, 53, 69, 0.2);
            color: var(--danger);
        }

        /* Info grid */
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 25px;
        }

        .info-item {
            margin-bottom: 15px;
        }

        .info-label {
            font-weight: 600;
            color: var(--dark-gray);
            margin-bottom: 5px;
        }

        .info-value {
            font-size: 1.1rem;
        }

        /* Form */
        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: var(--dark-gray);
        }

        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid var(--medium-gray);
            border-radius: var(--radius);
            font-size: 1rem;
            transition: var(--transition);
        }

        .form-group select:focus,
        .form-group textarea:focus {
            border-color: var(--primary-blue);
            outline: none;
            box-shadow: 0 0 0 3px rgba(26, 75, 140, 0.1);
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

        /* Table */
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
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

        /* Alert */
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

        /* Responsive */
        @media (max-width: 768px) {
            .header {
                flex-direction: column;
                text-align: center;
                gap: 10px;
                padding: 15px;
            }
            
            .user-info {
                flex-direction: column;
            }
            
            .info-grid {
                grid-template-columns: 1fr;
            }
            
            th, td {
                padding: 10px 15px;
            }
        }
    </style>
</head>
<body>
    <header class="header">
        <h1><i class="fas fa-bus"></i> Xhalunga Transportes</h1>
        <div class="user-info">
            <img src="<?php echo $_SESSION['foto_perfil'] ?? 'uploads/exemplo_perfil.jpg'; ?>" alt="Foto do Usuário" class="profile-img-small">
            <span>Bem-vindo, <?php echo $_SESSION['nome']; ?></span>
            <a href="proprietario_dashboardExp.php"><i class="fas fa-arrow-left"></i> Voltar</a>
        </div>
    </header>

    <div class="container">
        <div class="breadcrumb">
            <a href="proprietario_dashboardExp.php">Dashboard</a> <span>/</span> 
            <a href="proprietario_dashboardExp.php">Tarefas</a> <span>/</span> 
            <span>Detalhes da Tarefa</span>
        </div>

        <!-- Exibir mensagens -->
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

        <div class="card">
            <div class="card-header">
                <h2 class="card-title"><i class="fas fa-tasks"></i> Detalhes da Tarefa #<?php echo $tarefa_id; ?></h2>
                <span class="status-badge status-<?php echo strtolower(str_replace('ç', 'c', str_replace('ã', 'a', $tarefa['status']))); ?>">
                    <?php echo ucfirst($tarefa['status']); ?>
                </span>
            </div>

            <div class="info-grid">
                <div>
                    <div class="info-item">
                        <div class="info-label">Rota</div>
                        <div class="info-value"><?php echo htmlspecialchars($tarefa['rota'] ?? ''); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Data da Viagem</div>
                        <div class="info-value"><?php echo date('d/m/Y', strtotime($tarefa['data_viagem'])); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Horário</div>
                        <div class="info-value"><?php echo substr($tarefa['hora_inicio'], 0, 5); ?> - <?php echo substr($tarefa['hora_fim'], 0, 5); ?></div>
                    </div>
                </div>

                <div>
                    <div class="info-item">
                        <div class="info-label">Veículo</div>
                        <div class="info-value"><?php echo htmlspecialchars($tarefa['modelo']); ?> (<?php echo htmlspecialchars($tarefa['matricula']); ?>)</div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Tipo de Veículo</div>
                        <div class="info-value"><?php echo htmlspecialchars($tarefa['tipo_veiculo']); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Capacidade</div>
                        <div class="info-value"><?php echo htmlspecialchars($tarefa['capacidade']); ?> passageiros</div>
                    </div>
                </div>

                <div>
                    <div class="info-item">
                        <div class="info-label">Motorista</div>
                        <div class="info-value"><?php echo htmlspecialchars($tarefa['motorista_nome']); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Contato do Motorista</div>
                        <div class="info-value"><?php echo htmlspecialchars($tarefa['motorista_telefone'] ?? 'N/A'); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Cobrador</div>
                        <div class="info-value"><?php echo htmlspecialchars($tarefa['cobrador_nome'] ?? 'N/A'); ?></div>
                    </div>
                </div>
            </div>

            <!-- Formulário para alterar status -->
            <form action="" method="POST">
                <div class="info-grid">
                    <div class="form-group">
                        <label for="novo_status">Alterar Status</label>
                        <select id="novo_status" name="novo_status" required>
                            <option value="">Selecione o novo status</option>
                            <option value="pendente" <?php echo $tarefa['status'] === 'pendente' ? 'selected' : ''; ?>>Pendente</option>
                            <option value="em_andamento" <?php echo $tarefa['status'] === 'em_andamento' ? 'selected' : ''; ?>>Em Andamento</option>
                            <option value="concluída" <?php echo $tarefa['status'] === 'concluída' ? 'selected' : ''; ?>>Concluída</option>
                            <option value="cancelada" <?php echo $tarefa['status'] === 'cancelada' ? 'selected' : ''; ?>>Cancelada</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="observacoes">Observações (opcional)</label>
                        <textarea id="observacoes" name="observacoes" rows="3" placeholder="Adicione observações sobre a alteração de status"></textarea>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Atualizar Status
                </button>
            </form>
        </div>

        <!-- Histórico de alterações -->
        <div class="card">
            <div class="card-header">
                <h2 class="card-title"><i class="fas fa-history"></i> Histórico de Alterações</h2>
            </div>

            <?php if (mysqli_num_rows($resultHistorico) > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Data</th>
                            <th>Status Anterior</th>
                            <th>Status Novo</th>
                            <th>Observações</th>
                            <th>Alterado por</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($historico = mysqli_fetch_assoc($resultHistorico)): ?>
                            <tr>
                                <td><?php echo date('d/m/Y H:i', strtotime($historico['data_alteracao'])); ?></td>
                                <td>
                                    <span class="status-badge status-<?php echo strtolower(str_replace('ç', 'c', str_replace('ã', 'a', $historico['status_anterior']))); ?>">
                                        <?php echo ucfirst($historico['status_anterior']); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="status-badge status-<?php echo strtolower(str_replace('ç', 'c', str_replace('ã', 'a', $historico['status_novo']))); ?>">
                                        <?php echo ucfirst($historico['status_novo']); ?>
                                    </span>
                                </td>
                                <td><?php echo htmlspecialchars($historico['observacoes'] ?? 'Nenhuma'); ?></td>
                                <td>Proprietário</td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>Nenhum histórico de alterações encontrado.</p>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
<?php mysqli_close($conn); ?>