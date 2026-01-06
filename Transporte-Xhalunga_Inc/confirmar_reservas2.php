<?php
// Inclui o arquivo de conexão com o banco de dados
include 'database.php';
session_start();

// Verifica se o usuário está logado
if (!isset($_SESSION['usuario_id'])) {
    header('Location: login.php');
    exit();
}

// Obtém as reservas com status "pendente" com mais informações
$sql_pendentes = "SELECT r.id, r.viatura_id, r.passageiro_nome, r.preco, 
                         r.data_reserva, v.modelo, v.matricula,
                         u.nome as motorista_nome, u.telefone as motorista_telefone
                  FROM reserva r
                  JOIN viaturas v ON r.viatura_id = v.id
                  JOIN usuarios u ON v.motorista_id = u.id
                  WHERE r.status = 'pendente'
                  ORDER BY r.data_reserva ASC";
$result_pendentes = mysqli_query($conn, $sql_pendentes);

// Inicializa a mensagem de feedback
$message = '';
$message_type = '';

// Verifica se os dados do formulário foram enviados
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['reserva_id'])) {
        // Obtém o ID da reserva a ser confirmada e o valor do pagamento
        $reserva_id = intval($_POST['reserva_id']);
        $pagamento_valor = floatval($_POST['pagamento_valor']);
        $metodo_pagamento = mysqli_real_escape_string($conn, $_POST['metodo_pagamento']);
        $observacoes = mysqli_real_escape_string($conn, $_POST['observacoes'] ?? '');

        // Verifica se o ID da reserva é válido
        if ($reserva_id > 0) {
            // Inicia transação
            mysqli_begin_transaction($conn);
            
            try {
                // Atualiza o status da reserva para "confirmada" e registra a data de confirmação
                $sql_confirmar = "
                    UPDATE reserva
                    SET status = 'confirmada', 
                        data_confirmacao = NOW(),
                        observacoes = CONCAT(IFNULL(observacoes, ''), ' $observacoes')
                    WHERE id = $reserva_id AND status = 'pendente'
                ";

                if (mysqli_query($conn, $sql_confirmar)) {
                    // Verifica se a reserva foi atualizada
                    if (mysqli_affected_rows($conn) > 0) {
                        // Registra o pagamento
                        $sql_pagamento = "
                            INSERT INTO pagamentos (usuario_id, valor, data_pagamento, metodo_pagamento, status_pagamento, reserva_id)
                            VALUES ({$_SESSION['usuario_id']}, $pagamento_valor, NOW(), '$metodo_pagamento', 'confirmado', $reserva_id)
                        ";
                        
                        if (mysqli_query($conn, $sql_pagamento)) {
                            // Cria notificação para o passageiro
                            $sql_notificacao = "
                                INSERT INTO notificacoes (usuario_id, mensagem, data_envio, lida)
                                SELECT u.id, 
                                       CONCAT('Sua reserva #$reserva_id foi confirmada. Valor pago: MZN ', FORMAT($pagamento_valor, 2)),
                                       NOW(), 
                                       0
                                FROM reserva r
                                JOIN usuarios u ON r.passageiro_nome = u.nome OR r.usuario_id = u.id
                                WHERE r.id = $reserva_id
                            ";
                            mysqli_query($conn, $sql_notificacao);
                            
                            // Confirma a transação
                            mysqli_commit($conn);
                            
                            $message = "Reserva #$reserva_id confirmada com sucesso! Pagamento de MZN " . number_format($pagamento_valor, 2, ',', '.') . " registrado.";
                            $message_type = 'success';
                        } else {
                            throw new Exception("Erro ao registrar pagamento: " . mysqli_error($conn));
                        }
                    } else {
                        $message = "A reserva #$reserva_id já está confirmada ou não existe.";
                        $message_type = 'warning';
                    }
                } else {
                    throw new Exception("Erro ao confirmar a reserva: " . mysqli_error($conn));
                }
            } catch (Exception $e) {
                mysqli_rollback($conn);
                $message = $e->getMessage();
                $message_type = 'error';
            }
        } else {
            $message = "ID da reserva inválido.";
            $message_type = 'error';
        }
    }
    
    // Redirecionamento para evitar reenvio do formulário
    header("Location: " . $_SERVER['PHP_SELF'] . "?message=" . urlencode($message) . "&type=" . urlencode($message_type));
    exit();
}

// Verifica se há mensagens via GET (após redirecionamento)
if (isset($_GET['message'])) {
    $message = urldecode($_GET['message']);
    $message_type = $_GET['type'] ?? 'info';
}

// Estatísticas para o dashboard
$sql_estatisticas = "
    SELECT 
        COUNT(*) as total_reservas,
        SUM(CASE WHEN status = 'pendente' THEN 1 ELSE 0 END) as pendentes,
        SUM(CASE WHEN status = 'confirmada' THEN 1 ELSE 0 END) as confirmadas,
        SUM(CASE WHEN status = 'cancelada' THEN 1 ELSE 0 END) as canceladas,
        SUM(preco) as valor_total
    FROM reserva
    WHERE DATE(data_reserva) = CURDATE()
";
$result_estatisticas = mysqli_query($conn, $sql_estatisticas);
$estatisticas = mysqli_fetch_assoc($result_estatisticas);
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Confirmar Pagamento e Reserva - Xhalunga Transportes</title>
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
            padding: 20px;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
        }

        /* Header */
        .header {
            background: linear-gradient(135deg, var(--primary-blue), var(--dark-blue));
            color: var(--white);
            padding: 20px;
            border-radius: var(--radius);
            margin-bottom: 25px;
            box-shadow: var(--shadow);
            display: flex;
            justify-content: space-between;
            align-items: center;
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

        /* Dashboard Stats */
        .dashboard-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-box {
            background: linear-gradient(135deg, var(--primary-blue), var(--secondary-blue));
            color: var(--white);
            padding: 20px;
            border-radius: var(--radius);
            text-align: center;
            box-shadow: var(--shadow);
            transition: var(--transition);
        }

        .stat-box:hover {
            transform: translateY(-5px);
        }

        .stat-box i {
            font-size: 2.5rem;
            margin-bottom: 15px;
        }

        .stat-box h3 {
            font-size: 1rem;
            margin-bottom: 10px;
            font-weight: 500;
        }

        .stat-box p {
            font-size: 1.8rem;
            font-weight: 700;
        }

        /* Main Content */
        .main-content {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
        }

        @media (max-width: 992px) {
            .main-content {
                grid-template-columns: 1fr;
            }
        }

        /* Card Styles */
        .card {
            background-color: var(--white);
            border-radius: var(--radius);
            padding: 25px;
            box-shadow: var(--shadow);
            margin-bottom: 25px;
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

        /* Form Styles */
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
        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid var(--medium-gray);
            border-radius: var(--radius);
            font-size: 1rem;
            transition: var(--transition);
        }

        .form-group select:focus,
        .form-group input:focus,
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

        .btn-block {
            width: 100%;
            justify-content: center;
        }

        /* Message Styles */
        .message {
            padding: 15px 20px;
            border-radius: var(--radius);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .message-success {
            background-color: rgba(40, 167, 69, 0.2);
            color: var(--success);
            border-left: 4px solid var(--success);
        }

        .message-error {
            background-color: rgba(220, 53, 69, 0.2);
            color: var(--danger);
            border-left: 4px solid var(--danger);
        }

        .message-warning {
            background-color: rgba(255, 193, 7, 0.2);
            color: var(--warning);
            border-left: 4px solid var(--warning);
        }

        .message-info {
            background-color: rgba(23, 162, 184, 0.2);
            color: var(--info);
            border-left: 4px solid var(--info);
        }

        /* Table Styles */
        .table-container {
            background-color: var(--white);
            border-radius: var(--radius);
            overflow: hidden;
            box-shadow: var(--shadow);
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

        .status-pendente {
            background-color: rgba(255, 193, 7, 0.2);
            color: var(--warning);
        }

        .status-confirmada {
            background-color: rgba(40, 167, 69, 0.2);
            color: var(--success);
        }

        .status-cancelada {
            background-color: rgba(220, 53, 69, 0.2);
            color: var(--danger);
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .header {
                flex-direction: column;
                text-align: center;
                gap: 15px;
            }
            
            .dashboard-stats {
                grid-template-columns: repeat(2, 1fr);
            }
            
            th, td {
                padding: 10px 15px;
            }
        }

        @media (max-width: 576px) {
            .dashboard-stats {
                grid-template-columns: 1fr;
            }
            
            body {
                padding: 10px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <header class="header">
            <h1><i class="fas fa-money-bill-wave"></i> Sistema de Confirmação de Pagamentos</h1>
            <div class="user-info">
                <img src="<?php echo $_SESSION['foto_perfil'] ?? 'imagens/default-profile.jpg'; ?>" alt="Foto do Usuário" class="profile-img-small">
                <span>Olá, <?php echo $_SESSION['nome'] ?? 'Usuário'; ?></span>
                <a href="dashboard.php"><i class="fas fa-arrow-left"></i> Voltar</a>
            </div>
        </header>

        <!-- Dashboard Stats -->
        <div class="dashboard-stats">
            <div class="stat-box">
                <i class="fas fa-clipboard-list"></i>
                <h3>Reservas Hoje</h3>
                <p><?php echo $estatisticas['total_reservas'] ?? 0; ?></p>
            </div>
            <div class="stat-box">
                <i class="fas fa-clock"></i>
                <h3>Pendentes</h3>
                <p><?php echo $estatisticas['pendentes'] ?? 0; ?></p>
            </div>
            <div class="stat-box">
                <i class="fas fa-check-circle"></i>
                <h3>Confirmadas</h3>
                <p><?php echo $estatisticas['confirmadas'] ?? 0; ?></p>
            </div>
            <div class="stat-box">
                <i class="fas fa-money-bill-wave"></i>
                <h3>Valor Total</h3>
                <p>MZN <?php echo number_format($estatisticas['valor_total'] ?? 0, 2, ',', '.'); ?></p>
            </div>
        </div>

        <!-- Message Display -->
        <?php if (!empty($message)): ?>
            <div class="message message-<?php echo $message_type; ?>">
                <i class="fas fa-<?php 
                    echo $message_type == 'success' ? 'check-circle' : 
                         ($message_type == 'error' ? 'exclamation-circle' : 
                         ($message_type == 'warning' ? 'exclamation-triangle' : 'info-circle')); 
                ?>"></i>
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <div class="main-content">
            <!-- Form Section -->
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title"><i class="fas fa-check-circle"></i> Confirmar Reserva</h2>
                </div>
                
                <form method="POST" action="">
                    <div class="form-group">
                        <label for="reserva_id">Selecione uma Reserva Pendente</label>
                        <select name="reserva_id" id="reserva_id" required>
                            <option value="" disabled selected>Selecione uma reserva</option>
                            <?php
                            // Popula o menu suspenso com as reservas pendentes
                            if (mysqli_num_rows($result_pendentes) > 0) {
                                mysqli_data_seek($result_pendentes, 0);
                                while ($row = mysqli_fetch_assoc($result_pendentes)) {
                                    $data_reserva = date('d/m/Y H:i', strtotime($row['data_reserva']));
                                    echo "<option value='" . $row['id'] . "' data-preco='" . $row['preco'] . "'>";
                                    echo "Reserva #" . $row['id'] . " - " . $row['passageiro_nome'];
                                    echo " - MZN " . number_format($row['preco'], 2, ',', '.');
                                    echo " - " . $data_reserva;
                                    echo "</option>";
                                }
                            } else {
                                echo "<option value='' disabled>Nenhuma reserva pendente encontrada</option>";
                            }
                            ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="pagamento_valor">Valor do Pagamento (MZN)</label>
                        <input type="number" step="0.01" name="pagamento_valor" id="pagamento_valor" 
                               placeholder="0.00" required>
                    </div>

                    <div class="form-group">
                        <label for="metodo_pagamento">Método de Pagamento</label>
                        <select name="metodo_pagamento" id="metodo_pagamento" required>
                            <option value="" disabled selected>Selecione o método</option>
                            <option value="dinheiro">Dinheiro</option>
                            <option value="mbway">MBWay</option>
                            <option value="mpesa">MPesa</option>
                            <option value="transferencia">Transferência Bancária</option>
                            <option value="cartao">Cartão de Crédito/Débito</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="observacoes">Observações (opcional)</label>
                        <textarea name="observacoes" id="observacoes" rows="3" 
                                  placeholder="Adicione observações sobre o pagamento..."></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary btn-block">
                        <i class="fas fa-check-circle"></i> Confirmar Reserva e Pagamento
                    </button>
                </form>
            </div>

            <!-- Reservas Pendentes Section -->
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title"><i class="fas fa-clock"></i> Reservas Pendentes</h2>
                    <span class="badge"><?php echo mysqli_num_rows($result_pendentes); ?></span>
                </div>
                
                <?php if (mysqli_num_rows($result_pendentes) > 0): ?>
                    <div class="table-container">
                        <table>
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Passageiro</th>
                                    <th>Valor</th>
                                    <th>Data</th>
                                    <th>Viatura</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                mysqli_data_seek($result_pendentes, 0);
                                while ($row = mysqli_fetch_assoc($result_pendentes)):
                                    $data_reserva = date('d/m/Y H:i', strtotime($row['data_reserva']));
                                ?>
                                    <tr>
                                        <td>#<?php echo $row['id']; ?></td>
                                        <td><?php echo htmlspecialchars($row['passageiro_nome']); ?></td>
                                        <td>MZN <?php echo number_format($row['preco'], 2, ',', '.'); ?></td>
                                        <td><?php echo $data_reserva; ?></td>
                                        <td><?php echo htmlspecialchars($row['modelo']); ?> (<?php echo htmlspecialchars($row['matricula']); ?>)</td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p style="text-align: center; padding: 20px; color: var(--dark-gray);">
                        <i class="fas fa-inbox" style="font-size: 3rem; margin-bottom: 15px; display: block; color: var(--medium-gray);"></i>
                        Nenhuma reserva pendente no momento.
                    </p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Preencher automaticamente o valor do pagamento com o valor da reserva
            const reservaSelect = document.getElementById('reserva_id');
            const pagamentoInput = document.getElementById('pagamento_valor');
            
            reservaSelect.addEventListener('change', function() {
                const selectedOption = this.options[this.selectedIndex];
                if (selectedOption && selectedOption.value) {
                    const preco = selectedOption.getAttribute('data-preco');
                    pagamentoInput.value = parseFloat(preco).toFixed(2);
                }
            });
            
            // Focar no campo de valor quando uma reserva for selecionada
            reservaSelect.addEventListener('change', function() {
                if (this.value) {
                    pagamentoInput.focus();
                }
            });
            
            // Validar formulário antes de enviar
            const form = document.querySelector('form');
            form.addEventListener('submit', function(e) {
                const reservaId = document.getElementById('reserva_id').value;
                const pagamentoValor = parseFloat(document.getElementById('pagamento_valor').value);
                const metodoPagamento = document.getElementById('metodo_pagamento').value;
                
                if (!reservaId) {
                    e.preventDefault();
                    alert('Por favor, selecione uma reserva.');
                    return;
                }
                
                if (pagamentoValor <= 0) {
                    e.preventDefault();
                    alert('O valor do pagamento deve ser maior que zero.');
                    return;
                }
                
                if (!metodoPagamento) {
                    e.preventDefault();
                    alert('Por favor, selecione um método de pagamento.');
                    return;
                }
                
                // Mostrar confirmação
                if (!confirm('Tem certeza que deseja confirmar esta reserva e registrar o pagamento?')) {
                    e.preventDefault();
                }
            });
        });
    </script>
</body>
</html>
<?php mysqli_close($conn); ?>