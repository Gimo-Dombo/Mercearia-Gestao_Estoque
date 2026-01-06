<?php
include 'database.php';
session_start();

// Verificar se o usuário é proprietário e está logado
if (!isset($_SESSION['usuario_id']) || $_SESSION['tipo_usuario'] !== 'proprietario') {
    header('Location: login.php');
    exit();
}

// Verificar se o ID do veículo foi passado
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header('Location: proprietario_dashboardExp.php');
    exit();
}

$veiculo_id = intval($_GET['id']);
$proprietario_id = $_SESSION['usuario_id'];

// Verificar se o veículo existe e pertence ao proprietário
$sqlVerificar = "SELECT * FROM viaturas WHERE id = $veiculo_id AND proprietario_id = $proprietario_id";
$resultVerificar = mysqli_query($conn, $sqlVerificar);

if (mysqli_num_rows($resultVerificar) === 0) {
    $_SESSION['mensagem'] = "Veículo não encontrado ou você não tem permissão para removê-lo.";
    $_SESSION['tipo_mensagem'] = "error";
    header('Location: proprietario_dashboardExp.php');
    exit();
}

$veiculo = mysqli_fetch_assoc($resultVerificar);

// Verificar se existem tarefas associadas ao veículo
$sqlTarefas = "SELECT COUNT(*) as total FROM tarefas WHERE viatura_id = $veiculo_id AND status IN ('pendente', 'em_andamento')";
$resultTarefas = mysqli_query($conn, $sqlTarefas);
$tarefas = mysqli_fetch_assoc($resultTarefas);

// Processar remoção se confirmado
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirmar'])) {
    try {
        // Iniciar transação
        mysqli_begin_transaction($conn);
        
        // 1. Remover associações com motoristas (definir como NULL)
        $sqlUpdateMotorista = "UPDATE viaturas SET motorista_id = NULL WHERE id = $veiculo_id";
        mysqli_query($conn, $sqlUpdateMotorista);
        
        // 2. Remover associações com cobradores (definir como NULL)
        $sqlUpdateCobrador = "UPDATE viaturas SET cobrador_id = NULL WHERE id = $veiculo_id";
        mysqli_query($conn, $sqlUpdateCobrador);
        
        // 3. Cancelar tarefas futuras associadas ao veículo
        $sqlCancelarTarefas = "UPDATE tarefas SET status = 'cancelada' 
                              WHERE viatura_id = $veiculo_id 
                              AND status IN ('pendente', 'em_andamento')
                              AND data_viagem >= CURDATE()";
        mysqli_query($conn, $sqlCancelarTarefas);
        
        // 4. Registrar motivo do cancelamento no histórico
        $motivo = mysqli_real_escape_string($conn, $_POST['motivo'] ?? 'Veículo removido do sistema');
        $sqlHistorico = "INSERT INTO historico_veiculos (viatura_id, acao, motivo, usuario_id)
                         VALUES ($veiculo_id, 'remoção', '$motivo', $proprietario_id)";
        mysqli_query($conn, $sqlHistorico);
        
        // 5. Finalmente remover o veículo
        $sqlRemover = "DELETE FROM viaturas WHERE id = $veiculo_id";
        mysqli_query($conn, $sqlRemover);
        
        // Confirmar transação
        mysqli_commit($conn);
        
        $_SESSION['mensagem'] = "Veículo removido com sucesso!";
        $_SESSION['tipo_mensagem'] = "success";
        
    } catch (Exception $e) {
        // Reverter transação em caso de erro
        mysqli_rollback($conn);
        $_SESSION['mensagem'] = "Erro ao remover veículo: " . $e->getMessage();
        $_SESSION['tipo_mensagem'] = "error";
    }
    
    header('Location: proprietario_dashboardExp.php');
    exit();
}

mysqli_close($conn);
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Remover Veículo - Xhalunga Transportes</title>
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
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            background-color: var(--white);
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            padding: 30px;
            max-width: 600px;
            width: 100%;
        }

        .header {
            text-align: center;
            margin-bottom: 30px;
        }

        .header h1 {
            color: var(--primary-blue);
            font-size: 1.8rem;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            margin-bottom: 10px;
        }

        .alert-warning {
            background-color: rgba(255, 193, 7, 0.2);
            color: var(--warning);
            padding: 15px 20px;
            border-radius: var(--radius);
            border-left: 4px solid var(--warning);
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .veiculo-info {
            background-color: var(--light-blue);
            padding: 20px;
            border-radius: var(--radius);
            margin-bottom: 25px;
        }

        .info-item {
            margin-bottom: 10px;
            display: flex;
            justify-content: space-between;
        }

        .info-label {
            font-weight: 600;
            color: var(--dark-gray);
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

        .form-group textarea {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid var(--medium-gray);
            border-radius: var(--radius);
            font-size: 1rem;
            resize: vertical;
            min-height: 100px;
        }

        .form-actions {
            display: flex;
            gap: 15px;
            justify-content: flex-end;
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

        .btn-danger {
            background-color: var(--danger);
            color: var(--white);
        }

        .btn-danger:hover {
            background-color: #bd2130;
        }

        .btn-secondary {
            background-color: var(--medium-gray);
            color: var(--dark-gray);
        }

        .btn-secondary:hover {
            background-color: var(--dark-gray);
            color: var(--white);
        }

        @media (max-width: 480px) {
            .form-actions {
                flex-direction: column;
            }
            
            .btn {
                width: 100%;
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1><i class="fas fa-trash-alt"></i> Remover Veículo</h1>
            <p>Confirmação de remoção de veículo do sistema</p>
        </div>

        <div class="alert-warning">
            <i class="fas fa-exclamation-triangle"></i>
            <strong>Atenção:</strong> Esta ação não pode ser desfeita. Todas as tarefas futuras serão canceladas.
        </div>

        <div class="veiculo-info">
            <h3 style="color: var(--primary-blue); margin-bottom: 15px;">Informações do Veículo</h3>
            <div class="info-item">
                <span class="info-label">Matrícula:</span>
                <span><?php echo htmlspecialchars($veiculo['matricula']); ?></span>
            </div>
            <div class="info-item">
                <span class="info-label">Modelo:</span>
                <span><?php echo htmlspecialchars($veiculo['modelo']); ?></span>
            </div>
            <div class="info-item">
                <span class="info-label">Tipo:</span>
                <span><?php echo htmlspecialchars($veiculo['tipo_veiculo']); ?></span>
            </div>
            <div class="info-item">
                <span class="info-label">Capacidade:</span>
                <span><?php echo htmlspecialchars($veiculo['capacidade']); ?> passageiros</span>
            </div>
            <?php if ($tarefas['total'] > 0): ?>
                <div class="info-item">
                    <span class="info-label">Tarefas Ativas:</span>
                    <span style="color: var(--danger);"><?php echo $tarefas['total']; ?> tarefa(s) serão canceladas</span>
                </div>
            <?php endif; ?>
        </div>

        <form action="" method="POST">
            <div class="form-group">
                <label for="motivo">
                    <i class="fas fa-comment-alt"></i> Motivo da Remoção (opcional)
                </label>
                <textarea id="motivo" name="motivo" placeholder="Informe o motivo da remoção deste veículo..."></textarea>
            </div>

            <div class="form-actions">
                <a href="proprietario_dashboardExp.php" class="btn btn-secondary">
                    <i class="fas fa-times"></i> Cancelar
                </a>
                <button type="submit" name="confirmar" value="1" class="btn btn-danger">
                    <i class="fas fa-trash-alt"></i> Confirmar Remoção
                </button>
            </div>
        </form>
    </div>
</body>
</html>