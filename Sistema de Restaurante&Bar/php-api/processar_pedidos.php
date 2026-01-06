<?php
// Configuração da conexão com o banco de dados
include '../PHP/Conexao-e-Acesso-Seguranca/conexao.php';

// Verificar se o usuário está logado e tem permissão
session_start();
if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit();
}

// Obter informações do funcionário
$funcionario_id = $_SESSION['usuario_id'];
$funcionario_nome = $_SESSION['usuario_nome'];

// Processar ações nos pedidos
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        $pedido_id = $_POST['pedido_id'];
        
        switch ($_POST['action']) {
            case 'confirmar_pedido':
                $stmt = $mysqli->prepare("UPDATE pedidos SET status = 'confirmado', data_confirmacao = NOW(), responsavel_id = ? WHERE id = ?");
                $stmt->bind_param("ii", $funcionario_id, $pedido_id);
                $stmt->execute();
                
                // Registrar log
                $mysqli->query("INSERT INTO logs_atividade (funcionario_id, nome_funcionario, acao, setor, data_hora) VALUES ($funcionario_id, '$funcionario_nome', 'Confirmou pedido #$pedido_id', 'Cozinha/Bar', NOW())");
                
                $_SESSION['sucesso'] = "Pedido confirmado com sucesso!";
                break;
                
            case 'iniciar_preparo':
                $stmt = $mysqli->prepare("UPDATE pedidos SET status = 'preparando', data_preparacao = NOW(), responsavel_id = ? WHERE id = ?");
                $stmt->bind_param("ii", $funcionario_id, $pedido_id);
                $stmt->execute();
                
                // Registrar log
                $mysqli->query("INSERT INTO logs_atividade (funcionario_id, nome_funcionario, acao, setor, data_hora) VALUES ($funcionario_id, '$funcionario_nome', 'Iniciou preparo do pedido #$pedido_id', 'Cozinha/Bar', NOW())");
                
                $_SESSION['sucesso'] = "Preparo do pedido iniciado!";
                break;
                
            case 'finalizar_preparo':
                $stmt = $mysqli->prepare("UPDATE pedidos SET status = 'pronto', data_pronto = NOW(), responsavel_id = ? WHERE id = ?");
                $stmt->bind_param("ii", $funcionario_id, $pedido_id);
                $stmt->execute();
                
                // Registrar log
                $mysqli->query("INSERT INTO logs_atividade (funcionario_id, nome_funcionario, acao, setor, data_hora) VALUES ($funcionario_id, '$funcionario_nome', 'Finalizou preparo do pedido #$pedido_id', 'Cozinha/Bar', NOW())");
                
                $_SESSION['sucesso'] = "Pedido pronto para entrega!";
                break;
                
            case 'cancelar_pedido':
                $motivo = $_POST['motivo_cancelamento'];
                $stmt = $mysqli->prepare("UPDATE pedidos SET status = 'cancelado', data_cancelamento = NOW(), motivo_cancelamento = ?, responsavel_id = ? WHERE id = ?");
                $stmt->bind_param("sii", $motivo, $funcionario_id, $pedido_id);
                $stmt->execute();
                
                // Registrar log
                $mysqli->query("INSERT INTO logs_atividade (funcionario_id, nome_funcionario, acao, setor, data_hora) VALUES ($funcionario_id, '$funcionario_nome', 'Cancelou pedido #$pedido_id', 'Cozinha/Bar', NOW())");
                
                $_SESSION['sucesso'] = "Pedido cancelado com sucesso!";
                break;
        }
        
        header("Location: processar_pedidos.php");
        exit();
    }
}

// Obter pedidos por status
$pedidosPendentes = $mysqli->query("
    SELECT p.*, u.nome as funcionario_nome 
    FROM pedidos p
    LEFT JOIN usuarios u ON p.funcionario_balcao_id = u.id
    WHERE p.status = 'pendente'
    ORDER BY p.data_pedido ASC
");

$pedidosConfirmados = $mysqli->query("
    SELECT p.*, u.nome as funcionario_nome 
    FROM pedidos p
    LEFT JOIN usuarios u ON p.funcionario_balcao_id = u.id
    WHERE p.status = 'confirmado'
    ORDER BY p.data_confirmacao ASC
");

$pedidosPreparando = $mysqli->query("
    SELECT p.*, u.nome as funcionario_nome 
    FROM pedidos p
    LEFT JOIN usuarios u ON p.funcionario_balcao_id = u.id
    WHERE p.status = 'preparando'
    ORDER BY p.data_preparacao ASC
");

$pedidosProntos = $mysqli->query("
    SELECT p.*, u.nome as funcionario_nome 
    FROM pedidos p
    LEFT JOIN usuarios u ON p.funcionario_balcao_id = u.id
    WHERE p.status = 'pronto'
    ORDER BY p.data_pronto ASC
");
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Processar Pedidos</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #1e88e5;
            --primary-dark: #1565c0;
            --primary-light: #42a5f5;
            --secondary-color: #f5f5f5;
            --accent-color: #ff9800;
            --text-color: #333;
            --text-light: #777;
            --white: #ffffff;
            --shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            --transition: all 0.3s ease;
            --success-color: #4caf50;
            --warning-color: #ff9800;
            --danger-color: #f44336;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background-color: var(--secondary-color);
            color: var(--text-color);
            line-height: 1.6;
            padding: 20px;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
        }

        header {
            background-color: var(--white);
            box-shadow: var(--shadow);
            padding: 20px;
            margin-bottom: 30px;
            border-radius: 8px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        h1 {
            color: var(--primary-dark);
            font-size: 2rem;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .alert {
            padding: 15px;
            border-radius: 4px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .alert-success {
            background-color: #e8f5e9;
            color: #2e7d32;
            border-left: 4px solid var(--success-color);
        }

        .alert-danger {
            background-color: #ffebee;
            color: #c62828;
            border-left: 4px solid var(--danger-color);
        }

        .section {
            background-color: var(--white);
            border-radius: 8px;
            box-shadow: var(--shadow);
            padding: 20px;
            margin-bottom: 20px;
        }

        .section-title {
            font-size: 1.2rem;
            margin-bottom: 15px;
            color: var(--primary-dark);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .pedido-card {
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 15px;
            position: relative;
        }

        .pedido-header {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            padding-bottom: 10px;
            border-bottom: 1px solid #eee;
        }

        .pedido-id {
            font-weight: bold;
            color: var(--primary-dark);
        }

        .pedido-status {
            padding: 3px 8px;
            border-radius: 4px;
            font-size: 0.8rem;
            font-weight: bold;
            color: white;
        }

        .status-pendente {
            background-color: var(--warning-color);
        }

        .status-confirmado {
            background-color: var(--primary-color);
        }

        .status-preparando {
            background-color: #9c27b0;
        }

        .status-pronto {
            background-color: var(--success-color);
        }

        .pedido-info {
            margin-bottom: 10px;
        }

        .pedido-info-item {
            display: flex;
            margin-bottom: 5px;
        }

        .pedido-info-label {
            font-weight: bold;
            min-width: 120px;
        }

        .pedido-itens {
            margin-top: 10px;
        }

        .pedido-item {
            display: flex;
            justify-content: space-between;
            padding: 5px 0;
            border-bottom: 1px dashed #eee;
        }

        .pedido-actions {
            display: flex;
            gap: 10px;
            margin-top: 15px;
            justify-content: flex-end;
        }

        button, .btn {
            background-color: var(--primary-color);
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 0.9rem;
            font-family: 'Poppins', sans-serif;
            transition: var(--transition);
        }

        button:hover, .btn:hover {
            background-color: var(--primary-dark);
        }

        .btn-success {
            background-color: var(--success-color);
        }

        .btn-success:hover {
            background-color: #3d8b40;
        }

        .btn-warning {
            background-color: var(--warning-color);
        }

        .btn-warning:hover {
            background-color: #f57c00;
        }

        .btn-danger {
            background-color: var(--danger-color);
        }

        .btn-danger:hover {
            background-color: #d32f2f;
        }

        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
            overflow: auto;
        }

        .modal-content {
            background-color: var(--white);
            margin: 10% auto;
            padding: 20px;
            border-radius: 8px;
            box-shadow: var(--shadow);
            max-width: 500px;
        }

        .close-modal {
            color: var(--text-light);
            float: right;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
        }

        .close-modal:hover {
            color: var(--text-color);
        }

        .form-group {
            margin-bottom: 15px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
        }

        textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-family: 'Poppins', sans-serif;
        }

        @media (max-width: 768px) {
            .pedido-header {
                flex-direction: column;
                gap: 5px;
            }
            
            .pedido-actions {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <h1>Processar Pedidos</h1>
            <div class="user-info">
                <span>Olá, <?= $funcionario_nome ?></span>
                <a href="logout.php" class="btn btn-danger">Sair</a>
            </div>
        </header>

        <?php if (isset($_SESSION['sucesso'])): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <div><?= $_SESSION['sucesso'] ?></div>
            </div>
            <?php unset($_SESSION['sucesso']); ?>
        <?php endif; ?>

        <div class="section">
            <h2 class="section-title"><i class="fas fa-clock"></i> Pedidos Pendentes</h2>
            
            <?php if ($pedidosPendentes->num_rows === 0): ?>
                <p>Nenhum pedido pendente no momento.</p>
            <?php else: ?>
                <?php while ($pedido = $pedidosPendentes->fetch_assoc()): ?>
                    <div class="pedido-card">
                        <div class="pedido-header">
                            <span class="pedido-id">Pedido #<?= $pedido['codigo_pedido'] ?></span>
                            <span class="pedido-status status-pendente">Pendente</span>
                        </div>
                        
                        <div class="pedido-info">
                            <div class="pedido-info-item">
                                <span class="pedido-info-label">Cliente:</span>
                                <span><?= $pedido['nome_cliente'] ?></span>
                            </div>
                            <div class="pedido-info-item">
                                <span class="pedido-info-label">Data/Hora:</span>
                                <span><?= date('d/m/Y H:i', strtotime($pedido['data_pedido'])) ?></span>
                            </div>
                            <div class="pedido-info-item">
                                <span class="pedido-info-label">Registrado por:</span>
                                <span><?= $pedido['funcionario_nome'] ?></span>
                            </div>
                            <div class="pedido-info-item">
                                <span class="pedido-info-label">Total:</span>
                                <span>MZN <?= number_format($pedido['valor_total'], 2, ',', '.') ?></span>
                            </div>
                        </div>
                        
                        <div class="pedido-itens">
                            <h4>Itens:</h4>
                            <?php 
                            $itens = $mysqli->query("
                                SELECT * FROM pedidos 
                                WHERE pedido_id = {$pedido['id']} 
                                ORDER BY tipo_cardapio, item_id
                            ");
                            
                            while ($item = $itens->fetch_assoc()): ?>
                                <div class="pedido-item">
                                    <span>
                                        <?= $item['quantidade'] ?>x 
                                        <?= $item['prato'] ?? $item['bebida'] ?>
                                    </span>
                                    <span>MZN <?= number_format($item['preco_unitario'] * $item['quantidade'], 2, ',', '.') ?></span>
                                </div>
                            <?php endwhile; ?>
                        </div>
                        
                        <div class="pedido-actions">
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="action" value="confirmar_pedido">
                                <input type="hidden" name="pedido_id" value="<?= $pedido['id'] ?>">
                                <button type="submit" class="btn btn-success">
                                    <i class="fas fa-check"></i> Confirmar Pedido
                                </button>
                            </form>
                            
                            <button type="button" class="btn btn-danger" onclick="openCancelModal(<?= $pedido['id'] ?>)">
                                <i class="fas fa-times"></i> Cancelar Pedido
                            </button>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php endif; ?>
        </div>
        
        <div class="section">
            <h2 class="section-title"><i class="fas fa-check-circle"></i> Pedidos Confirmados</h2>
            
            <?php if ($pedidosConfirmados->num_rows === 0): ?>
                <p>Nenhum pedido confirmado no momento.</p>
            <?php else: ?>
                <?php while ($pedido = $pedidosConfirmados->fetch_assoc()): ?>
                    <div class="pedido-card">
                        <div class="pedido-header">
                            <span class="pedido-id">Pedido #<?= $pedido['codigo_pedido'] ?></span>
                            <span class="pedido-status status-confirmado">Confirmado</span>
                        </div>
                        
                        <div class="pedido-info">
                            <div class="pedido-info-item">
                                <span class="pedido-info-label">Cliente:</span>
                                <span><?= $pedido['nome_cliente'] ?></span>
                            </div>
                            <div class="pedido-info-item">
                                <span class="pedido-info-label">Confirmado em:</span>
                                <span><?= date('d/m/Y H:i', strtotime($pedido['data_confirmacao'])) ?></span>
                            </div>
                            <div class="pedido-info-item">
                                <span class="pedido-info-label">Total:</span>
                                <span>MZN <?= number_format($pedido['valor_total'], 2, ',', '.') ?></span>
                            </div>
                        </div>
                        
                        <div class="pedido-itens">
                            <h4>Itens:</h4>
                            <?php 
                            $itens = $mysqli->query("
                                SELECT * FROM pedidos 
                                WHERE id = {$pedido['id']} 
                                ORDER BY tipo_cardapio, item_id
                            ");
                            
                            while ($item = $itens->fetch_assoc()): ?>
                                <div class="pedido-item">
                                    <span>
                                        <?= $item['quantidade'] ?>x 
                                        <?= $item['prato'] ?? $item['bebida'] ?>
                                    </span>
                                    <span>MZN <?= number_format($item['preco_unitario'] * $item['quantidade'], 2, ',', '.') ?></span>
                                </div>
                            <?php endwhile; ?>
                        </div>
                        
                        <div class="pedido-actions">
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="action" value="iniciar_preparo">
                                <input type="hidden" name="pedido_id" value="<?= $pedido['id'] ?>">
                                <button type="submit" class="btn btn-warning">
                                    <i class="fas fa-utensils"></i> Iniciar Preparo
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php endif; ?>
        </div>
        
        <div class="section">
            <h2 class="section-title"><i class="fas fa-utensils"></i> Pedidos em Preparo</h2>
            
            <?php if ($pedidosPreparando->num_rows === 0): ?>
                <p>Nenhum pedido em preparo no momento.</p>
            <?php else: ?>
                <?php while ($pedido = $pedidosPreparando->fetch_assoc()): ?>
                    <div class="pedido-card">
                        <div class="pedido-header">
                            <span class="pedido-id">Pedido #<?= $pedido['codigo_pedido'] ?></span>
                            <span class="pedido-status status-preparando">Em Preparo</span>
                        </div>
                        
                        <div class="pedido-info">
                            <div class="pedido-info-item">
                                <span class="pedido-info-label">Cliente:</span>
                                <span><?= $pedido['nome_cliente'] ?></span>
                            </div>
                            <div class="pedido-info-item">
                                <span class="pedido-info-label">Iniciado em:</span>
                                <span><?= date('d/m/Y H:i', strtotime($pedido['data_preparacao'])) ?></span>
                            </div>
                            <div class="pedido-info-item">
                                <span class="pedido-info-label">Total:</span>
                                <span>MZN <?= number_format($pedido['valor_total'], 2, ',', '.') ?></span>
                            </div>
                        </div>
                        
                        <div class="pedido-itens">
                            <h4>Itens:</h4>
                            <?php 
                            $itens = $mysqli->query("
                                SELECT * FROM pedidos 
                                WHERE id = {$pedido['id']} 
                                ORDER BY tipo_cardapio, item_id
                            ");
                            
                            while ($item = $itens->fetch_assoc()): ?>
                                <div class="pedido-item">
                                    <span>
                                        <?= $item['quantidade'] ?>x 
                                        <?= $item['prato'] ?? $item['bebida'] ?>
                                    </span>
                                    <span>MZN <?= number_format($item['preco_unitario'] * $item['quantidade'], 2, ',', '.') ?></span>
                                </div>
                            <?php endwhile; ?>
                        </div>
                        
                        <div class="pedido-actions">
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="action" value="finalizar_preparo">
                                <input type="hidden" name="pedido_id" value="<?= $pedido['id'] ?>">
                                <button type="submit" class="btn btn-success">
                                    <i class="fas fa-check"></i> Pedido Pronto
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php endif; ?>
        </div>
        
        <div class="section">
            <h2 class="section-title"><i class="fas fa-check-double"></i> Pedidos Prontos</h2>
            
            <?php if ($pedidosProntos->num_rows === 0): ?>
                <p>Nenhum pedido pronto no momento.</p>
            <?php else: ?>
                <?php while ($pedido = $pedidosProntos->fetch_assoc()): ?>
                    <div class="pedido-card">
                        <div class="pedido-header">
                            <span class="pedido-id">Pedido #<?= $pedido['codigo_pedido'] ?></span>
                            <span class="pedido-status status-pronto">Pronto</span>
                        </div>
                        
                        <div class="pedido-info">
                            <div class="pedido-info-item">
                                <span class="pedido-info-label">Cliente:</span>
                                <span><?= $pedido['nome_cliente'] ?></span>
                            </div>
                            <div class="pedido-info-item">
                                <span class="pedido-info-label">Pronto em:</span>
                                <span><?= date('d/m/Y H:i', strtotime($pedido['data_pronto'])) ?></span>
                            </div>
                            <div class="pedido-info-item">
                                <span class="pedido-info-label">Total:</span>
                                <span>MZN <?= number_format($pedido['valor_total'], 2, ',', '.') ?></span>
                            </div>
                        </div>
                        
                        <div class="pedido-itens">
                            <h4>Itens:</h4>
                            <?php 
                            $itens = $mysqli->query("
                                SELECT * FROM pedidos 
                                WHERE id = {$pedido['id']} 
                                ORDER BY tipo_cardapio, item_id
                            ");
                            
                            while ($item = $itens->fetch_assoc()): ?>
                                <div class="pedido-item">
                                    <span>
                                        <?= $item['quantidade'] ?>x 
                                        <?= $item['prato'] ?? $item['bebida'] ?>
                                    </span>
                                    <span>MZN <?= number_format($item['preco_unitario'] * $item['quantidade'], 2, ',', '.') ?></span>
                                </div>
                            <?php endwhile; ?>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Modal de Cancelamento -->
    <div id="cancelModal" class="modal">
        <div class="modal-content">
            <span class="close-modal" onclick="closeModal('cancelModal')">&times;</span>
            <h2>Cancelar Pedido</h2>
            <form id="cancelForm" method="POST">
                <input type="hidden" name="action" value="cancelar_pedido">
                <input type="hidden" name="pedido_id" id="cancelPedidoId">
                
                <div class="form-group">
                    <label for="motivo_cancelamento">Motivo do Cancelamento</label>
                    <textarea id="motivo_cancelamento" name="motivo_cancelamento" rows="4" required></textarea>
                </div>
                
                <div style="display: flex; justify-content: space-between; margin-top: 20px;">
                    <button type="button" class="btn btn-danger" onclick="closeModal('cancelModal')">Cancelar</button>
                    <button type="submit" class="btn btn-success">Confirmar Cancelamento</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Abrir modal de cancelamento
        function openCancelModal(pedidoId) {
            document.getElementById('cancelPedidoId').value = pedidoId;
            document.getElementById('cancelModal').style.display = 'block';
        }
        
        // Fechar modal
        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }
        
        // Atualizar a página a cada 30 segundos
        setTimeout(function() {
            location.reload();
        }, 30000);
    </script>
</body>
</html>