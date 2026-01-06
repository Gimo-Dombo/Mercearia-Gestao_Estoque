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

// Registrar nova venda
if (isset($_POST['registrar_venda'])) {
    $cliente_id = !empty($_POST['cliente_id']) ? intval($_POST['cliente_id']) : NULL;
    $total = floatval($_POST['total']);
    
    $mysqli->begin_transaction();
    
    try {
        // Inserir venda
        $stmt = $mysqli->prepare("INSERT INTO vendas (cliente_id, total) VALUES (?, ?)");
        $stmt->bind_param("id", $cliente_id, $total);
        $stmt->execute();
        $venda_id = $mysqli->insert_id;
        
        // Inserir itens da venda
        if (isset($_POST['itens']) && is_array($_POST['itens'])) {
            foreach ($_POST['itens'] as $item) {
                $produto_id = intval($item['produto_id']);
                $quantidade = intval($item['quantidade']);
                $preco_unitario = floatval($item['preco_unitario']);
                $subtotal = $quantidade * $preco_unitario;
                
                $stmt = $mysqli->prepare("INSERT INTO itens_venda (venda_id, produto_id, quantidade, preco_unitario, subtotal) VALUES (?, ?, ?, ?, ?)");
                $stmt->bind_param("iiidd", $venda_id, $produto_id, $quantidade, $preco_unitario, $subtotal);
                $stmt->execute();
                
                // Atualizar estoque
                $stmt = $mysqli->prepare("UPDATE produtos SET quantidade_estoque = quantidade_estoque - ? WHERE id = ?");
                $stmt->bind_param("ii", $quantidade, $produto_id);
                $stmt->execute();
            }
        }
        
        $mysqli->commit();
        $mensagem = "Venda registrada com sucesso! Nº #" . str_pad($venda_id, 4, '0', STR_PAD_LEFT);
        $tipo_mensagem = "success";
        
    } catch (Exception $e) {
        $mysqli->rollback();
        $mensagem = "Erro ao registrar venda: " . $e->getMessage();
        $tipo_mensagem = "danger";
    }
}

// Buscar vendas
$vendas = [];
$result = $mysqli->query("
    SELECT v.*, c.nome as cliente, 
           COUNT(iv.id) as total_itens,
           DATE(v.data_venda) as data
    FROM vendas v 
    LEFT JOIN clientes c ON v.cliente_id = c.id 
    LEFT JOIN itens_venda iv ON v.id = iv.venda_id
    GROUP BY v.id
    ORDER BY v.data_venda DESC
    LIMIT 50
");
while ($row = $result->fetch_assoc()) {
    $vendas[] = $row;
}

// Buscar clientes para o select
$clientes = [];
$result = $mysqli->query("SELECT id, nome FROM clientes ORDER BY nome");
while ($row = $result->fetch_assoc()) {
    $clientes[] = $row;
}

// Buscar produtos para a venda
$produtos = [];
$result = $mysqli->query("SELECT id, nome, preco_venda, quantidade_estoque FROM produtos WHERE quantidade_estoque > 0 ORDER BY nome");
while ($row = $result->fetch_assoc()) {
    $produtos[] = $row;
}

// Estatísticas
$total_vendas_hoje = 0;
$total_valor_hoje = 0;
$vendas_mes = 0;
$valor_mes = 0;
$media_venda = 0;

$result = $mysqli->query("SELECT COUNT(*) as total, COALESCE(SUM(total), 0) as valor FROM vendas WHERE DATE(data_venda) = CURDATE()");
if ($row = $result->fetch_assoc()) {
    $total_vendas_hoje = $row['total'];
    $total_valor_hoje = $row['valor'];
}

$result = $mysqli->query("SELECT COUNT(*) as total, COALESCE(SUM(total), 0) as valor FROM vendas WHERE MONTH(data_venda) = MONTH(CURDATE()) AND YEAR(data_venda) = YEAR(CURDATE())");
if ($row = $result->fetch_assoc()) {
    $vendas_mes = $row['total'];
    $valor_mes = $row['valor'];
}

// Calcular média por venda
if ($vendas_mes > 0) {
    $media_venda = $valor_mes / $vendas_mes;
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vendas - Sistema Mercearia</title>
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
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: var(--border-radius-lg);
            box-shadow: var(--shadow-md);
            padding: 1.5rem;
            display: flex;
            align-items: center;
            gap: 1rem;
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
            background: var(--gradient-primary);
        }

        .stat-card.success::before { background: var(--gradient-success); }
        .stat-card.warning::before { background: var(--gradient-warning); }
        .stat-card.danger::before { background: var(--gradient-danger); }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: white;
            flex-shrink: 0;
            background: var(--gradient-primary);
        }

        .stat-card.success .stat-icon { background: var(--gradient-success); }
        .stat-card.warning .stat-icon { background: var(--gradient-warning); }
        .stat-card.danger .stat-icon { background: var(--gradient-danger); }

        .stat-content h3 {
            font-size: 1.8rem;
            font-weight: 800;
            margin-bottom: 0.25rem;
            color: var(--dark-color);
        }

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

        .table-responsive {
            border-radius: var(--border-radius);
            overflow: hidden;
            box-shadow: var(--shadow-sm);
        }

        .table th {
            background: var(--light-color);
            font-weight: 600;
            color: var(--secondary-color);
            border: none;
            padding: 1rem;
        }

        .table td {
            padding: 1rem;
            border-color: #f1f5f9;
            vertical-align: middle;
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

        .sale-item {
            background: #f8fafc;
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 1rem;
            border: 1px solid #e2e8f0;
            transition: var(--transition);
        }

        .sale-item:hover {
            background: #f1f5f9;
        }

        .product-select {
            cursor: pointer;
            transition: var(--transition);
            border-radius: 8px;
            padding: 0.75rem;
            margin-bottom: 0.5rem;
        }

        .product-select:hover {
            background: #f1f5f9;
            transform: translateX(5px);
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
                grid-template-columns: 1fr;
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
                        <h1>Vendas 🛒</h1>
                        <p class="text-muted">Gestão de vendas e transações</p>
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
            <div class="stat-card fade-in-up">
                <div class="stat-icon">
                    <i class="bi bi-cart-check"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo $total_vendas_hoje; ?></h3>
                    <p class="text-muted mb-0">Vendas Hoje</p>
                </div>
            </div>

            <div class="stat-card success fade-in-up">
                <div class="stat-icon">
                    <i class="bi bi-currency-dollar"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo number_format($total_valor_hoje, 2, ',', '.'); ?> MT</h3>
                    <p class="text-muted mb-0">Valor Hoje</p>
                </div>
            </div>

            <div class="stat-card warning fade-in-up">
                <div class="stat-icon">
                    <i class="bi bi-graph-up"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo $vendas_mes; ?></h3>
                    <p class="text-muted mb-0">Vendas no Mês</p>
                </div>
            </div>

            <div class="stat-card danger fade-in-up">
                <div class="stat-icon">
                    <i class="bi bi-calculator"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo number_format($media_venda, 2, ',', '.'); ?> MT</h3>
                    <p class="text-muted mb-0">Média por Venda</p>
                </div>
            </div>
        </div>

        <!-- Ações Rápidas -->
        <div class="info-card fade-in-up">
            <div class="card-header">
                <h4><i class="bi bi-lightning"></i> Ações Rápidas</h4>
            </div>
            <div class="row">
                <div class="col-md-4">
                    <button class="btn btn-primary w-100 mb-2" data-bs-toggle="modal" data-bs-target="#modalVenda">
                        <i class="bi bi-cart-plus"></i> Nova Venda
                    </button>
                </div>
                <div class="col-md-4">
                    <a href="relatorios.php" class="btn btn-outline-primary w-100 mb-2">
                        <i class="bi bi-graph-up"></i> Relatórios
                    </a>
                </div>
                <div class="col-md-4">
                    <a href="produtos.php" class="btn btn-outline-primary w-100 mb-2">
                        <i class="bi bi-box-seam"></i> Produtos
                    </a>
                </div>
            </div>
        </div>

        <!-- Lista de Vendas -->
        <div class="info-card fade-in-up">
            <div class="card-header">
                <h4><i class="bi bi-receipt"></i> Vendas Recentes</h4>
                <div class="btn-group">
                    <button class="btn btn-sm btn-outline-primary active" data-filter="all">Todas</button>
                    <button class="btn btn-sm btn-outline-primary" data-filter="today">Hoje</button>
                    <button class="btn btn-sm btn-outline-primary" data-filter="week">Esta Semana</button>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-hover" id="tabelaVendas">
                    <thead>
                        <tr>
                            <th>Nº Venda</th>
                            <th>Data/Hora</th>
                            <th>Cliente</th>
                            <th>Itens</th>
                            <th>Total</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($vendas as $venda): ?>
                        <tr data-date="<?php echo $venda['data']; ?>">
                            <td>
                                <strong>#<?php echo str_pad($venda['id'], 4, '0', STR_PAD_LEFT); ?></strong>
                            </td>
                            <td><?php echo date('d/m/Y H:i', strtotime($venda['data_venda'])); ?></td>
                            <td><?php echo htmlspecialchars($venda['cliente'] ?? 'Cliente não identificado'); ?></td>
                            <td>
                                <span class="badge bg-primary"><?php echo $venda['total_itens']; ?> itens</span>
                            </td>
                            <td>
                                <strong class="text-success"><?php echo number_format($venda['total'], 2, ',', '.'); ?> MT</strong>
                            </td>
                            <td>
                                <button class="btn btn-sm btn-outline-primary" onclick="verVenda(<?php echo $venda['id']; ?>)">
                                    <i class="bi bi-eye"></i>
                                </button>
                                <button class="btn btn-sm btn-outline-success" onclick="imprimirRecibo(<?php echo $venda['id']; ?>)">
                                    <i class="bi bi-receipt"></i>
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        
                        <?php if (empty($vendas)): ?>
                        <tr>
                            <td colspan="6" class="text-center py-4">
                                <i class="bi bi-cart-x display-1 text-muted"></i>
                                <h5 class="text-muted mt-3">Nenhuma venda registrada</h5>
                                <p class="text-muted">Comece registrando sua primeira venda</p>
                                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalVenda">
                                    <i class="bi bi-cart-plus"></i> Primeira Venda
                                </button>
                            </td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Modal Nova Venda -->
    <div class="modal fade" id="modalVenda" tabindex="-1">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Nova Venda</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" id="formVenda">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-8">
                                <!-- Lista de Produtos -->
                                <div class="info-card">
                                    <div class="card-header">
                                        <h6><i class="bi bi-box-seam"></i> Produtos Disponíveis</h6>
                                        <div class="input-group" style="max-width: 300px;">
                                            <input type="text" class="form-control" placeholder="Buscar produto..." id="buscarProduto">
                                            <button class="btn btn-outline-secondary" type="button">
                                                <i class="bi bi-search"></i>
                                            </button>
                                        </div>
                                    </div>
                                    <div style="max-height: 400px; overflow-y: auto;" id="listaProdutos">
                                        <?php foreach ($produtos as $produto): ?>
                                        <div class="product-select" 
                                             data-product-id="<?php echo $produto['id']; ?>"
                                             data-product-name="<?php echo htmlspecialchars($produto['nome']); ?>"
                                             data-product-price="<?php echo $produto['preco_venda']; ?>"
                                             data-product-stock="<?php echo $produto['quantidade_estoque']; ?>">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <div>
                                                    <strong><?php echo htmlspecialchars($produto['nome']); ?></strong>
                                                    <small class="text-muted d-block">
                                                        Estoque: <?php echo $produto['quantidade_estoque']; ?> | 
                                                        Preço: <?php echo number_format($produto['preco_venda'], 2, ',', '.'); ?> MT
                                                    </small>
                                                </div>
                                                <button type="button" class="btn btn-sm btn-primary btn-add-product">
                                                    <i class="bi bi-plus"></i> Adicionar
                                                </button>
                                            </div>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <!-- Resumo da Venda -->
                                <div class="info-card sticky-top" style="top: 20px;">
                                    <div class="card-header">
                                        <h6><i class="bi bi-cart"></i> Resumo da Venda</h6>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="cliente_id" class="form-label">Cliente (Opcional)</label>
                                        <select class="form-select" id="cliente_id" name="cliente_id">
                                            <option value="">Venda sem cliente</option>
                                            <?php foreach ($clientes as $cliente): ?>
                                            <option value="<?php echo $cliente['id']; ?>"><?php echo htmlspecialchars($cliente['nome']); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    
                                    <hr>
                                    
                                    <div id="itensVenda">
                                        <h6>Itens da Venda</h6>
                                        <div id="listaItens" class="mb-3">
                                            <div class="text-muted text-center py-3">
                                                Nenhum produto adicionado
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="border-top pt-3">
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <strong>Subtotal:</strong>
                                            <span id="subtotal">0,00 MT</span>
                                        </div>
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <strong>Desconto:</strong>
                                            <span id="desconto">0,00 MT</span>
                                        </div>
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <strong>Total:</strong>
                                            <h5 class="text-success mb-0" id="totalVenda">0,00 MT</h5>
                                            <input type="hidden" name="total" id="inputTotal" value="0">
                                        </div>
                                    </div>
                                    
                                    <button type="submit" name="registrar_venda" class="btn btn-primary w-100 mt-3" disabled id="btnFinalizar">
                                        <i class="bi bi-check-lg"></i> Finalizar Venda
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Sistema de Vendas
        class SistemaVendas {
            constructor() {
                this.itensVenda = [];
                this.contadorItens = 0;
                this.init();
            }

            init() {
                this.bindEvents();
                this.atualizarInterface();
            }

            bindEvents() {
                // Adicionar produto
                document.querySelectorAll('.btn-add-product').forEach(btn => {
                    btn.addEventListener('click', (e) => {
                        const productElement = e.target.closest('.product-select');
                        this.adicionarProduto(productElement);
                    });
                });

                // Buscar produtos
                document.getElementById('buscarProduto').addEventListener('input', (e) => {
                    this.filtrarProdutos(e.target.value);
                });

                // Filtrar vendas
                document.querySelectorAll('[data-filter]').forEach(btn => {
                    btn.addEventListener('click', (e) => {
                        this.filtrarVendas(e.target.dataset.filter);
                    });
                });

                // Limpar ao fechar modal
                document.getElementById('modalVenda').addEventListener('hidden.bs.modal', () => {
                    this.limparVenda();
                });
            }

            adicionarProduto(productElement) {
                const productId = productElement.dataset.productId;
                const productName = productElement.dataset.productName;
                const productPrice = parseFloat(productElement.dataset.productPrice);
                const productStock = parseInt(productElement.dataset.productStock);

                // Verificar se o produto já foi adicionado
                const itemExistente = this.itensVenda.find(item => item.produto_id == productId);
                
                if (itemExistente) {
                    if (itemExistente.quantidade < productStock) {
                        itemExistente.quantidade++;
                        itemExistente.subtotal = itemExistente.quantidade * itemExistente.preco_unitario;
                        this.mostrarToast('success', `Quantidade de ${productName} aumentada para ${itemExistente.quantidade}`);
                    } else {
                        this.mostrarToast('warning', 'Estoque insuficiente para este produto!');
                        return;
                    }
                } else {
                    // Adicionar novo item
                    if (productStock > 0) {
                        this.itensVenda.push({
                            id: this.contadorItens++,
                            produto_id: productId,
                            nome: productName,
                            quantidade: 1,
                            preco_unitario: productPrice,
                            subtotal: productPrice
                        });
                        this.mostrarToast('success', `${productName} adicionado à venda`);
                    } else {
                        this.mostrarToast('warning', 'Produto sem estoque disponível!');
                        return;
                    }
                }

                this.atualizarInterface();
            }

            removerItem(itemId) {
                this.itensVenda = this.itensVenda.filter(item => item.id !== itemId);
                this.atualizarInterface();
                this.mostrarToast('info', 'Item removido da venda');
            }

            atualizarQuantidade(itemId, novaQuantidade) {
                const item = this.itensVenda.find(i => i.id == itemId);
                if (item && novaQuantidade > 0) {
                    item.quantidade = parseInt(novaQuantidade);
                    item.subtotal = item.quantidade * item.preco_unitario;
                    this.atualizarInterface();
                }
            }

            atualizarInterface() {
                this.atualizarListaItens();
                this.atualizarTotais();
                this.atualizarBotaoFinalizar();
            }

            atualizarListaItens() {
                const listaItens = document.getElementById('listaItens');
                
                if (this.itensVenda.length === 0) {
                    listaItens.innerHTML = '<div class="text-muted text-center py-3">Nenhum produto adicionado</div>';
                    return;
                }

                listaItens.innerHTML = this.itensVenda.map(item => `
                    <div class="sale-item">
                        <div class="row align-items-center">
                            <div class="col-5">
                                <strong class="d-block">${item.nome}</strong>
                                <small class="text-muted">${item.preco_unitario.toLocaleString('pt-BR', {minimumFractionDigits: 2})} MT/un</small>
                            </div>
                            <div class="col-3">
                                <input type="number" class="form-control form-control-sm" 
                                       value="${item.quantidade}" min="1" max="100"
                                       onchange="sistemaVendas.atualizarQuantidade(${item.id}, this.value)">
                            </div>
                            <div class="col-3">
                                <strong>${item.subtotal.toLocaleString('pt-BR', {minimumFractionDigits: 2})} MT</strong>
                            </div>
                            <div class="col-1">
                                <button type="button" class="btn btn-sm btn-outline-danger" onclick="sistemaVendas.removerItem(${item.id})">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </div>
                        </div>
                        <input type="hidden" name="itens[${item.id}][produto_id]" value="${item.produto_id}">
                        <input type="hidden" name="itens[${item.id}][quantidade]" value="${item.quantidade}">
                        <input type="hidden" name="itens[${item.id}][preco_unitario]" value="${item.preco_unitario}">
                    </div>
                `).join('');
            }

            atualizarTotais() {
                const subtotal = this.itensVenda.reduce((sum, item) => sum + item.subtotal, 0);
                const total = subtotal;

                document.getElementById('subtotal').textContent = subtotal.toLocaleString('pt-BR', {minimumFractionDigits: 2}) + ' MT';
                document.getElementById('totalVenda').textContent = total.toLocaleString('pt-BR', {minimumFractionDigits: 2}) + ' MT';
                document.getElementById('inputTotal').value = total;
            }

            atualizarBotaoFinalizar() {
                const btnFinalizar = document.getElementById('btnFinalizar');
                btnFinalizar.disabled = this.itensVenda.length === 0;
            }

            filtrarProdutos(termo) {
                const produtos = document.querySelectorAll('.product-select');
                const termoLower = termo.toLowerCase();

                produtos.forEach(produto => {
                    const nome = produto.dataset.productName.toLowerCase();
                    if (nome.includes(termoLower)) {
                        produto.style.display = 'block';
                    } else {
                        produto.style.display = 'none';
                    }
                });
            }

            filtrarVendas(filtro) {
                const linhas = document.querySelectorAll('#tabelaVendas tbody tr');
                const hoje = new Date().toISOString().split('T')[0];
                const umaSemanaAtras = new Date(Date.now() - 7 * 24 * 60 * 60 * 1000).toISOString().split('T')[0];

                // Atualizar botões ativos
                document.querySelectorAll('[data-filter]').forEach(btn => {
                    btn.classList.remove('active');
                });
                event.target.classList.add('active');

                linhas.forEach(linha => {
                    const dataVenda = linha.dataset.date;
                    let mostrar = true;

                    switch (filtro) {
                        case 'today':
                            mostrar = dataVenda === hoje;
                            break;
                        case 'week':
                            mostrar = dataVenda >= umaSemanaAtras;
                            break;
                        case 'all':
                        default:
                            mostrar = true;
                    }

                    linha.style.display = mostrar ? '' : 'none';
                });
            }

            limparVenda() {
                this.itensVenda = [];
                this.contadorItens = 0;
                this.atualizarInterface();
                document.getElementById('cliente_id').value = '';
                document.getElementById('buscarProduto').value = '';
                this.filtrarProdutos('');
            }

            mostrarToast(tipo, mensagem) {
                // Implementação simples de toast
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

        // Funções globais
        function verVenda(vendaId) {
            console.log('Visualizando venda:', vendaId);
            alert(`Visualizando venda #${vendaId}`);
        }

        function imprimirRecibo(vendaId) {
            console.log('Imprimindo recibo da venda:', vendaId);
            alert(`Imprimindo recibo da venda #${vendaId}`);
        }

        // Inicializar sistema
        const sistemaVendas = new SistemaVendas();

        // Animações de entrada
        document.addEventListener('DOMContentLoaded', function() {
            const elements = document.querySelectorAll('.fade-in-up');
            elements.forEach((el, index) => {
                el.style.animationDelay = `${index * 0.1}s`;
            });
        });
    </script>
</body>
</html>