<?php
session_start();
include 'db.php';

// Verificar se o usuário está logado
if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit();
}

// Processar logout
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: login.php");
    exit();
}

// Verificar permissões do usuário
$is_admin = $_SESSION['is_admin'] ?? false;
$user_name = $_SESSION['nome'] ?? 'Usuário';

// Processar ações
$mensagem = '';
$tipo_mensagem = '';

// Atualizar status do pedido via AJAX
if (isset($_POST['atualizar_status'])) {
    $pedido_id = intval($_POST['pedido_id']);
    $novo_status = $_POST['status'];
    
    $stmt = $mysqli->prepare("UPDATE pedidos SET status = ? WHERE id = ?");
    $stmt->bind_param("si", $novo_status, $pedido_id);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Status atualizado!']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Erro ao atualizar status']);
    }
    exit;
}

// Adicionar novo pedido
if (isset($_POST['adicionar_pedido'])) {
    $cliente_id = intval($_POST['cliente_id']);
    $mesa_id = intval($_POST['mesa_id']);
    $total = floatval($_POST['total']);
    $observacoes = trim($_POST['observacoes']);
    
    $stmt = $mysqli->prepare("INSERT INTO pedidos (cliente_id, mesa_id, total, observacoes) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("iids", $cliente_id, $mesa_id, $total, $observacoes);
    
    if ($stmt->execute()) {
        $mensagem = "Pedido criado com sucesso!";
        $tipo_mensagem = "success";
        
        // Atualizar status da mesa
        $mysqli->query("UPDATE mesas SET status = 'ocupada' WHERE id = $mesa_id");
    } else {
        $mensagem = "Erro ao criar pedido: " . $stmt->error;
        $tipo_mensagem = "danger";
    }
}

// Buscar pedidos
$pedidos = [];
$result = $mysqli->query("
    SELECT p.*, c.nome as cliente, m.numero as mesa 
    FROM pedidos p 
    LEFT JOIN clientes c ON p.cliente_id = c.id 
    LEFT JOIN mesas m ON p.mesa_id = m.id 
    ORDER BY 
        CASE p.status 
            WHEN 'pendente' THEN 1
            WHEN 'preparando' THEN 2
            WHEN 'pronto' THEN 3
            WHEN 'entregue' THEN 4
            ELSE 5
        END,
        p.data_pedido DESC
");
while ($row = $result->fetch_assoc()) {
    $pedidos[] = $row;
}

// Buscar clientes para o select
$clientes = [];
$result = $mysqli->query("SELECT id, nome FROM clientes ORDER BY nome");
while ($row = $result->fetch_assoc()) {
    $clientes[] = $row;
}

// Buscar mesas para o select
$mesas = [];
$result = $mysqli->query("SELECT id, numero FROM mesas WHERE status = 'livre' ORDER BY numero");
while ($row = $result->fetch_assoc()) {
    $mesas[] = $row;
}

// Inserir mesas de exemplo se não existirem
if (empty($mesas)) {
    for ($i = 1; $i <= 10; $i++) {
        $mysqli->query("INSERT IGNORE INTO mesas (numero, capacidade) VALUES ('M$i', 4)");
    }
    // Recarregar mesas
    $result = $mysqli->query("SELECT id, numero FROM mesas WHERE status = 'livre' ORDER BY numero");
    while ($row = $result->fetch_assoc()) {
        $mesas[] = $row;
    }
}

// Estatísticas
$status_counts = [
    'pendente' => 0,
    'preparando' => 0,
    'pronto' => 0,
    'entregue' => 0,
    'cancelado' => 0
];

foreach ($pedidos as $pedido) {
    if (isset($status_counts[$pedido['status']])) {
        $status_counts[$pedido['status']]++;
    }
}

$total_pedidos = count($pedidos);
$pedidos_ativos = $status_counts['pendente'] + $status_counts['preparando'] + $status_counts['pronto'];
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pedidos - Sistema Mercearia</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        :root {
            --primary-color: #6366f1;
            --primary-dark: #4f46e5;
            --primary-light: #8b5cf6;
            --secondary-color: #64748b;
            --success-color: #10b981;
            --warning-color: #f59e0b;
            --danger-color: #ef4444;
            --info-color: #06b6d4;
            --dark-color: #1e293b;
            --light-color: #f8fafc;
            
            --gradient-primary: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            --gradient-success: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
            --gradient-warning: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            --gradient-danger: linear-gradient(135deg, #fd746c 0%, #ff9068 100%);
            
            --shadow-sm: 0 1px 3px rgba(0,0,0,0.12), 0 1px 2px rgba(0,0,0,0.24);
            --shadow-md: 0 4px 6px rgba(0,0,0,0.1), 0 1px 3px rgba(0,0,0,0.08);
            --shadow-lg: 0 10px 25px rgba(0,0,0,0.1), 0 5px 10px rgba(0,0,0,0.05);
            --shadow-xl: 0 20px 40px rgba(0,0,0,0.15);
            
            --border-radius: 12px;
            --border-radius-lg: 16px;
            --border-radius-xl: 20px;
            
            --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            background-attachment: fixed;
            color: var(--dark-color);
            font-family: 'Inter', 'Segoe UI', system-ui, -apple-system, sans-serif;
            min-height: 100vh;
        }

        .dashboard-container {
            min-height: 100vh;
            padding: 20px;
            position: relative;
        }

        .dashboard-container::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            height: 100vh;
            background: linear-gradient(135deg, rgba(102, 126, 234, 0.1) 0%, rgba(118, 75, 162, 0.1) 100%);
            z-index: -1;
        }

        .dashboard-header {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: var(--border-radius-lg);
            box-shadow: var(--shadow-lg);
            padding: 1.5rem 2rem;
            margin-bottom: 2rem;
            border: 1px solid rgba(255, 255, 255, 0.2);
            position: relative;
            overflow: hidden;
        }

        .dashboard-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--gradient-primary);
        }

        .welcome-section h1 {
            font-size: 2.2rem;
            font-weight: 800;
            background: var(--gradient-primary);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 0.5rem;
        }

        .user-menu {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .user-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: var(--gradient-primary);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            font-size: 1.2rem;
            box-shadow: var(--shadow-md);
        }

        .logout-btn {
            background: var(--danger-color);
            color: white;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: var(--border-radius);
            font-weight: 600;
            transition: var(--transition);
            display: flex;
            align-items: center;
            gap: 0.5rem;
            text-decoration: none;
        }

        .logout-btn:hover {
            background: #dc2626;
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
            color: white;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: var(--border-radius-lg);
            box-shadow: var(--shadow-md);
            padding: 1.5rem;
            text-align: center;
            transition: var(--transition);
            border: 1px solid rgba(255, 255, 255, 0.2);
            position: relative;
            overflow: hidden;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
        }

        .stat-card.pendente::before { background: var(--gradient-warning); }
        .stat-card.preparando::before { background: var(--gradient-primary); }
        .stat-card.pronto::before { background: var(--gradient-success); }
        .stat-card.entregue::before { background: #8b5cf6; }
        .stat-card.cancelado::before { background: var(--gradient-danger); }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
        }

        .stat-card h3 {
            font-size: 2rem;
            font-weight: 800;
            margin-bottom: 0.5rem;
        }

        .stat-card.pendente h3 { color: var(--warning-color); }
        .stat-card.preparando h3 { color: var(--primary-color); }
        .stat-card.pronto h3 { color: var(--success-color); }
        .stat-card.entregue h3 { color: #8b5cf6; }
        .stat-card.cancelado h3 { color: var(--danger-color); }

        .order-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: var(--border-radius-lg);
            box-shadow: var(--shadow-md);
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            transition: var(--transition);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-left: 4px solid;
        }

        .order-card:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow-lg);
        }

        .order-card.pendente { border-left-color: var(--warning-color); }
        .order-card.preparando { border-left-color: var(--primary-color); }
        .order-card.pronto { border-left-color: var(--success-color); }
        .order-card.entregue { border-left-color: #8b5cf6; }
        .order-card.cancelado { border-left-color: var(--danger-color); }

        .status-badge {
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.8rem;
        }

        .badge-pendente { background: #fef3c7; color: #92400e; }
        .badge-preparando { background: #dbeafe; color: #1e40af; }
        .badge-pronto { background: #d1fae5; color: #065f46; }
        .badge-entregue { background: #ede9fe; color: #5b21b6; }
        .badge-cancelado { background: #fee2e2; color: #991b1b; }

        .info-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: var(--border-radius-lg);
            box-shadow: var(--shadow-md);
            padding: 1.5rem;
            transition: var(--transition);
            border: 1px solid rgba(255, 255, 255, 0.2);
            margin-bottom: 1.5rem;
        }

        .info-card:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow-lg);
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
            padding-bottom: 0.75rem;
            border-bottom: 2px solid var(--light-color);
        }

        .card-header h4 {
            color: var(--dark-color);
            font-size: 1.1rem;
            font-weight: 600;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .btn-primary {
            background: var(--gradient-primary);
            border: none;
            border-radius: var(--border-radius);
            font-weight: 600;
            transition: var(--transition);
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .fade-in-up {
            animation: fadeInUp 0.6s ease-out;
        }

        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }

        .pulse {
            animation: pulse 2s infinite;
        }

        @media (max-width: 768px) {
            .dashboard-container {
                padding: 10px;
            }
            
            .dashboard-header {
                padding: 1rem;
            }
            
            .welcome-section h1 {
                font-size: 1.8rem;
            }
            
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <!-- Header -->
        <div class="dashboard-header fade-in-up">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <div class="welcome-section">
                        <h1>Pedidos 🍽️</h1>
                        <p class="text-muted">Controle de pedidos do restaurante</p>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="user-menu justify-content-end">
                        <div class="user-avatar">
                            <?php echo strtoupper(substr($user_name, 0, 1)); ?>
                        </div>
                        <a href="dashboard.php" class="btn btn-outline-primary me-2">
                            <i class="bi bi-speedometer2"></i> Dashboard
                        </a>
                        <a href="?logout=true" class="logout-btn" onclick="return confirm('Tem certeza que deseja sair?')">
                            <i class="bi bi-box-arrow-right"></i> Sair
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Mensagens -->
        <?php if ($mensagem): ?>
        <div class="alert alert-<?php echo $tipo_mensagem; ?> alert-dismissible fade show fade-in-up">
            <?php echo $mensagem; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>

        <!-- Stats Grid -->
        <div class="stats-grid">
            <div class="stat-card pendente fade-in-up">
                <h3><?php echo $status_counts['pendente']; ?></h3>
                <p class="text-muted mb-0">Pendentes</p>
                <small class="text-warning">Aguardando preparo</small>
            </div>

            <div class="stat-card preparando fade-in-up">
                <h3><?php echo $status_counts['preparando']; ?></h3>
                <p class="text-muted mb-0">Preparando</p>
                <small class="text-primary">Em andamento</small>
            </div>

            <div class="stat-card pronto fade-in-up">
                <h3><?php echo $status_counts['pronto']; ?></h3>
                <p class="text-muted mb-0">Prontos</p>
                <small class="text-success">Pronto para entrega</small>
            </div>

            <div class="stat-card entregue fade-in-up">
                <h3><?php echo $status_counts['entregue']; ?></h3>
                <p class="text-muted mb-0">Entregues</p>
                <small class="text-info">Finalizados</small>
            </div>

            <div class="stat-card cancelado fade-in-up">
                <h3><?php echo $status_counts['cancelado']; ?></h3>
                <p class="text-muted mb-0">Cancelados</p>
                <small class="text-danger">Não realizados</small>
            </div>
        </div>

        <!-- Ações Rápidas -->
        <div class="info-card fade-in-up">
            <div class="card-header">
                <h4><i class="bi bi-lightning"></i> Ações Rápidas</h4>
            </div>
            <div class="row">
                <div class="col-md-4">
                    <button class="btn btn-primary w-100 mb-2" data-bs-toggle="modal" data-bs-target="#modalPedido">
                        <i class="bi bi-plus-circle"></i> Novo Pedido
                    </button>
                </div>
                <div class="col-md-4">
                    <button class="btn btn-outline-primary w-100 mb-2" onclick="sistemaPedidos.filtrarPedidos('ativos')">
                        <i class="bi bi-clock"></i> Pedidos Ativos
                    </button>
                </div>
                <div class="col-md-4">
                    <button class="btn btn-outline-primary w-100 mb-2" onclick="sistemaPedidos.filtrarPedidos('todos')">
                        <i class="bi bi-list"></i> Todos os Pedidos
                    </button>
                </div>
            </div>
        </div>

        <!-- Lista de Pedidos -->
        <div class="info-card fade-in-up">
            <div class="card-header">
                <h4><i class="bi bi-cup-straw"></i> Pedidos em Andamento</h4>
                <div class="d-flex gap-2">
                    <span class="badge bg-primary"><?php echo $pedidos_ativos; ?> ativos</span>
                    <span class="badge bg-secondary"><?php echo $total_pedidos; ?> total</span>
                </div>
            </div>
            <div id="listaPedidos">
                <?php foreach ($pedidos as $pedido): ?>
                <div class="order-card <?php echo $pedido['status']; ?> fade-in-up" data-status="<?php echo $pedido['status']; ?>">
                    <div class="row align-items-center">
                        <div class="col-md-3">
                            <div class="d-flex align-items-center">
                                <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-3" 
                                     style="width: 50px; height: 50px; font-weight: bold;">
                                    #<?php echo str_pad($pedido['id'], 3, '0', STR_PAD_LEFT); ?>
                                </div>
                                <div>
                                    <h6 class="mb-1">Mesa <?php echo htmlspecialchars($pedido['mesa'] ?? 'N/A'); ?></h6>
                                    <small class="text-muted">
                                        <?php echo date('H:i', strtotime($pedido['data_pedido'])); ?> • 
                                        <?php echo htmlspecialchars($pedido['cliente'] ?? 'Cliente não identificado'); ?>
                                    </small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <span class="status-badge badge-<?php echo $pedido['status']; ?>">
                                <?php echo ucfirst($pedido['status']); ?>
                            </span>
                        </div>
                        <div class="col-md-2">
                            <strong class="text-success"><?php echo number_format($pedido['total'], 2, ',', '.'); ?> MT</strong>
                        </div>
                        <div class="col-md-3">
                            <?php if ($pedido['observacoes']): ?>
                            <small class="text-muted" title="<?php echo htmlspecialchars($pedido['observacoes']); ?>">
                                <i class="bi bi-chat-left"></i> <?php echo htmlspecialchars(substr($pedido['observacoes'], 0, 30)); ?>...
                            </small>
                            <?php else: ?>
                            <small class="text-muted">Sem observações</small>
                            <?php endif; ?>
                        </div>
                        <div class="col-md-2">
                            <div class="btn-group w-100">
                                <select class="form-select form-select-sm status-select" data-pedido-id="<?php echo $pedido['id']; ?>">
                                    <option value="pendente" <?php echo $pedido['status'] == 'pendente' ? 'selected' : ''; ?>>Pendente</option>
                                    <option value="preparando" <?php echo $pedido['status'] == 'preparando' ? 'selected' : ''; ?>>Preparando</option>
                                    <option value="pronto" <?php echo $pedido['status'] == 'pronto' ? 'selected' : ''; ?>>Pronto</option>
                                    <option value="entregue" <?php echo $pedido['status'] == 'entregue' ? 'selected' : ''; ?>>Entregue</option>
                                    <option value="cancelado" <?php echo $pedido['status'] == 'cancelado' ? 'selected' : ''; ?>>Cancelado</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
                
                <?php if (empty($pedidos)): ?>
                <div class="text-center py-5 fade-in-up">
                    <i class="bi bi-cup-straw display-1 text-muted"></i>
                    <h4 class="text-muted mt-3">Nenhum pedido encontrado</h4>
                    <p class="text-muted">Comece criando seu primeiro pedido</p>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalPedido">
                        <i class="bi bi-plus-circle"></i> Criar Primeiro Pedido
                    </button>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Modal Novo Pedido -->
    <div class="modal fade" id="modalPedido" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Criar Novo Pedido</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" id="formPedido">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="cliente_id" class="form-label">Cliente</label>
                            <select class="form-select" id="cliente_id" name="cliente_id" required>
                                <option value="">Selecione um cliente</option>
                                <?php foreach ($clientes as $cliente): ?>
                                <option value="<?php echo $cliente['id']; ?>"><?php echo htmlspecialchars($cliente['nome']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label for="mesa_id" class="form-label">Mesa</label>
                            <select class="form-select" id="mesa_id" name="mesa_id" required>
                                <option value="">Selecione uma mesa</option>
                                <?php foreach ($mesas as $mesa): ?>
                                <option value="<?php echo $mesa['id']; ?>"><?php echo htmlspecialchars($mesa['numero']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label for="total" class="form-label">Total (MT)</label>
                            <input type="number" step="0.01" class="form-control" id="total" name="total" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="observacoes" class="form-label">Observações</label>
                            <textarea class="form-control" id="observacoes" name="observacoes" rows="3" placeholder="Observações do pedido..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" name="adicionar_pedido" class="btn btn-primary">Criar Pedido</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Sistema de Pedidos
        class SistemaPedidos {
            constructor() {
                this.init();
            }

            init() {
                this.bindEvents();
                this.atualizarContadores();
            }

            bindEvents() {
                // Atualizar status dos pedidos
                document.querySelectorAll('.status-select').forEach(select => {
                    select.addEventListener('change', (e) => {
                        this.atualizarStatus(e.target);
                    });
                });

                // Auto-save do formulário
                document.getElementById('formPedido').addEventListener('input', (e) => {
                    this.salvarRascunho();
                });

                // Carregar rascunho ao abrir modal
                document.getElementById('modalPedido').addEventListener('show.bs.modal', () => {
                    this.carregarRascunho();
                });
            }

            async atualizarStatus(selectElement) {
                const pedidoId = selectElement.dataset.pedidoId;
                const novoStatus = selectElement.value;
                const orderCard = selectElement.closest('.order-card');

                try {
                    const response = await fetch('pedidos.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: `atualizar_status=true&pedido_id=${pedidoId}&status=${novoStatus}`
                    });

                    const result = await response.json();

                    if (result.success) {
                        // Atualizar visual do card
                        orderCard.className = orderCard.className.replace(/\b(pendente|preparando|pronto|entregue|cancelado)\b/g, '');
                        orderCard.classList.add(novoStatus);
                        orderCard.dataset.status = novoStatus;

                        // Atualizar badge
                        const badge = orderCard.querySelector('.status-badge');
                        badge.className = badge.className.replace(/\bbadge-(pendente|preparando|pronto|entregue|cancelado)\b/g, '');
                        badge.classList.add(`badge-${novoStatus}`);
                        badge.textContent = this.formatarStatus(novoStatus);

                        this.mostrarToast('success', 'Status atualizado com sucesso!');
                        this.atualizarContadores();

                        // Reordenar lista se necessário
                        if (novoStatus === 'entregue' || novoStatus === 'cancelado') {
                            setTimeout(() => {
                                orderCard.style.opacity = '0.6';
                            }, 1000);
                        }
                    } else {
                        throw new Error(result.message);
                    }
                } catch (error) {
                    console.error('Erro ao atualizar status:', error);
                    this.mostrarToast('danger', 'Erro ao atualizar status');
                    // Reverter seleção
                    selectElement.value = orderCard.dataset.status;
                }
            }

            formatarStatus(status) {
                const statusMap = {
                    'pendente': 'Pendente',
                    'preparando': 'Preparando',
                    'pronto': 'Pronto',
                    'entregue': 'Entregue',
                    'cancelado': 'Cancelado'
                };
                return statusMap[status] || status;
            }

            filtrarPedidos(filtro) {
                const pedidos = document.querySelectorAll('.order-card');
                
                pedidos.forEach(pedido => {
                    const status = pedido.dataset.status;
                    let mostrar = true;

                    switch (filtro) {
                        case 'ativos':
                            mostrar = status === 'pendente' || status === 'preparando' || status === 'pronto';
                            break;
                        case 'todos':
                        default:
                            mostrar = true;
                    }

                    pedido.style.display = mostrar ? 'block' : 'none';
                });

                this.mostrarToast('info', `Mostrando ${filtro === 'ativos' ? 'pedidos ativos' : 'todos os pedidos'}`);
            }

            atualizarContadores() {
                // Em uma implementação real, isso seria atualizado via AJAX
                // Por enquanto, apenas simula a atualização
                const pedidosAtivos = document.querySelectorAll('.order-card[data-status="pendente"], .order-card[data-status="preparando"], .order-card[data-status="pronto"]').length;
                const totalPedidos = document.querySelectorAll('.order-card').length;

                document.querySelector('[class*="badge bg-primary"]').textContent = `${pedidosAtivos} ativos`;
                document.querySelector('[class*="badge bg-secondary"]').textContent = `${totalPedidos} total`;
            }

            salvarRascunho() {
                const formData = {
                    cliente_id: document.getElementById('cliente_id').value,
                    mesa_id: document.getElementById('mesa_id').value,
                    total: document.getElementById('total').value,
                    observacoes: document.getElementById('observacoes').value
                };
                localStorage.setItem('pedido_rascunho', JSON.stringify(formData));
            }

            carregarRascunho() {
                const rascunho = localStorage.getItem('pedido_rascunho');
                if (rascunho) {
                    const formData = JSON.parse(rascunho);
                    document.getElementById('cliente_id').value = formData.cliente_id || '';
                    document.getElementById('mesa_id').value = formData.mesa_id || '';
                    document.getElementById('total').value = formData.total || '';
                    document.getElementById('observacoes').value = formData.observacoes || '';
                }
            }

            limparRascunho() {
                localStorage.removeItem('pedido_rascunho');
            }

            mostrarToast(tipo, mensagem) {
                const toast = document.createElement('div');
                toast.className = `alert alert-${tipo} alert-dismissible fade show position-fixed`;
                toast.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 300px;';
                toast.innerHTML = `
                    ${mensagem}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                `;
                document.body.appendChild(toast);

                setTimeout(() => {
                    toast.remove();
                }, 3000);
            }
        }

        // Inicializar sistema
        const sistemaPedidos = new SistemaPedidos();

        // Limpar rascunho ao enviar formulário com sucesso
        document.getElementById('formPedido').addEventListener('submit', function() {
            sistemaPedidos.limparRascunho();
        });

        // Animações de entrada
        document.addEventListener('DOMContentLoaded', function() {
            const elements = document.querySelectorAll('.fade-in-up');
            elements.forEach((el, index) => {
                el.style.animationDelay = `${index * 0.1}s`;
            });

            // Efeito de pulse para pedidos pendentes
            document.querySelectorAll('.order-card.pendente').forEach(card => {
                card.classList.add('pulse');
            });
        });
    </script>
</body>
</html>