<?php
session_start();
include '../../Conexao-e-Acesso-Seguranca/conexao.php';

// Verifica se o usuário está logado e tem permissão
/* if (!isset($_SESSION['usuario_id']) || !in_array($_SESSION['nivel_acesso'], ['gerente', 'administrador', 'patrao'])) {
    header("Location: ../../../../login.html");
    exit;
}  */  
  if (!isset($_SESSION['usuario_id'])) {
    header("Location: ../../../login.html");
    exit;
}

$uid = (int)$_SESSION['usuario_id'];

// Filtros e paginação
$pagina = isset($_GET['pagina']) ? (int)$_GET['pagina'] : 1;
$por_pagina = 15;
$offset = ($pagina - 1) * $por_pagina;

$filtros = [
    'status' => $_GET['status'] ?? '',
    'data_inicio' => $_GET['data_inicio'] ?? '',
    'data_fim' => $_GET['data_fim'] ?? '',
    'cliente' => $_GET['cliente'] ?? '',
    'valor_min' => $_GET['valor_min'] ?? '',
    'valor_max' => $_GET['valor_max'] ?? ''
];

// Construção da query com filtros
$where = "WHERE 1=1";
$params = [];
$types = '';

if (!empty($filtros['status'])) {
    $where .= " AND p.status = ?";
    $params[] = $filtros['status'];
    $types .= 's';
}

if (!empty($filtros['data_inicio'])) {
    $where .= " AND DATE(p.data_pedido) >= ?";
    $params[] = $filtros['data_inicio'];
    $types .= 's';
}

if (!empty($filtros['data_fim'])) {
    $where .= " AND DATE(p.data_pedido) <= ?";
    $params[] = $filtros['data_fim'];
    $types .= 's';
}

if (!empty($filtros['cliente'])) {
    $where .= " AND (c.nome LIKE ? OR c.email LIKE ?)";
    $params[] = '%' . $filtros['cliente'] . '%';
    $params[] = '%' . $filtros['cliente'] . '%';
    $types .= 'ss';
}

if (!empty($filtros['valor_min'])) {
    $where .= " AND p.valor_total >= ?";
    $params[] = $filtros['valor_min'];
    $types .= 'd';
}

if (!empty($filtros['valor_max'])) {
    $where .= " AND p.valor_total <= ?";
    $params[] = $filtros['valor_max'];
    $types .= 'd';
}

// Query para contar o total de pedidos (para paginação)
$sql_count = "SELECT COUNT(*) as total 
              FROM pedidos p
              JOIN clientes c ON p.cliente_id = c.id
              $where";

$stmt_count = $mysqli->prepare($sql_count);
if (!empty($params)) {
    $stmt_count->bind_param($types, ...$params);
}
$stmt_count->execute();
$total_pedidos = $stmt_count->get_result()->fetch_assoc()['total'];
$total_paginas = ceil($total_pedidos / $por_pagina);

// Query principal para obter os pedidos
$sql = "SELECT 
            p.id,
            p.codigo_pedido,
            p.data_pedido,
            p.valor_total,
            p.status,
            p.metodo_pagamento,
            c.nome as cliente_nome,
            c.email as cliente_email,
            c.celular as cliente_celular,
            u.nome as responsavel_nome
        FROM pedidos p
        JOIN clientes c ON p.cliente_id = c.id
        LEFT JOIN usuarios u ON p.responsavel_id = u.id
        $where
        ORDER BY p.data_pedido DESC
        LIMIT ?, ?";

$params[] = $offset;
$params[] = $por_pagina;
$types .= 'ii';

$stmt = $mysqli->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$pedidos = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Status disponíveis para filtro
$status_disponiveis = [
    'pendente' => 'Pendente',
    'processando' => 'Processando',
    'enviado' => 'Enviado',
    'entregue' => 'Entregue',
    'cancelado' => 'Cancelado'
];
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lista de Pedidos - Sistema Restaurante</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../../../CSS/admin2.css">
    <style>
        .pedidos-container {
            background: #fff;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            padding: 20px;
            margin-top: 20px;
        }
        .filtros {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        .filtros .form-group {
            margin-bottom: 10px;
        }
        .pedido-item {
            border-bottom: 1px solid #eee;
            padding: 15px 0;
            transition: background 0.2s;
        }
        .pedido-item:hover {
            background: #f9f9f9;
        }
        .status-badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
        }
        .status-pendente { background: #fff3cd; color: #856404; }
        .status-processando { background: #cce5ff; color: #004085; }
        .status-enviado { background: #d4edda; color: #155724; }
        .status-entregue { background: #d1ecf1; color: #0c5460; }
        .status-cancelado { background: #f8d7da; color: #721c24; }
        .paginacao {
            display: flex;
            justify-content: center;
            margin-top: 20px;
        }
        .paginacao a {
            margin: 0 5px;
            padding: 5px 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            text-decoration: none;
        }
        .paginacao a.active {
            background: #007bff;
            color: white;
            border-color: #007bff;
        }
    </style>
</head>
<body class="admin-dashboard">

    
    <div class="admin-container">
        
        
        <main class="admin-main">
            <header class="admin-header">
                <div class="header-left">
                    <h1>Lista de Pedidos</h1>
                    <p class="welcome-message">Total de pedidos: <?= $total_pedidos ?></p>
                </div>
                <div class="header-right">
                    <a href="./../pedidos/novo_pedido.php" class="btn-primary">
                        <i class="fas fa-plus"></i> Novo Pedido
                    </a>
                </div>
            </header>

            <div class="pedidos-container">
                <!-- Filtros -->
                <div class="filtros">
                    <form method="get" class="form-filtros">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="status">Status</label>
                                <select name="status" id="status" class="form-control">
                                    <option value="">Todos</option>
                                    <?php foreach ($status_disponiveis as $valor => $texto): ?>
                                        <option value="<?= $valor ?>" <?= $filtros['status'] == $valor ? 'selected' : '' ?>>
                                            <?= $texto ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="data_inicio">Data Início</label>
                                <input type="date" name="data_inicio" id="data_inicio" 
                                       value="<?= $filtros['data_inicio'] ?>" class="form-control">
                            </div>
                            
                            <div class="form-group">
                                <label for="data_fim">Data Fim</label>
                                <input type="date" name="data_fim" id="data_fim" 
                                       value="<?= $filtros['data_fim'] ?>" class="form-control">
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="cliente">Cliente</label>
                                <input type="text" name="cliente" id="cliente" 
                                       value="<?= htmlspecialchars($filtros['cliente']) ?>" 
                                       placeholder="Nome ou e-mail" class="form-control">
                            </div>
                            
                            <div class="form-group">
                                <label for="valor_min">Valor Mínimo</label>
                                <input type="number" step="0.01" name="valor_min" id="valor_min" 
                                       value="<?= $filtros['valor_min'] ?>" placeholder="MZN" class="form-control">
                            </div>
                            
                            <div class="form-group">
                                <label for="valor_max">Valor Máximo</label>
                                <input type="number" step="0.01" name="valor_max" id="valor_max" 
                                       value="<?= $filtros['valor_max'] ?>" placeholder="MZN" class="form-control">
                            </div>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" class="btn-primary">
                                <i class="fas fa-filter"></i> Filtrar
                            </button>
                            <a href="lista.php" class="btn-secondary">
                                <i class="fas fa-times"></i> Limpar
                            </a>
                        </div>
                    </form>
                </div>
                
                <!-- Lista de Pedidos -->
                <div class="lista-pedidos">
                    <?php if (count($pedidos) > 0): ?>
                        <?php foreach ($pedidos as $pedido): ?>
                            <div class="pedido-item">
                                <div class="pedido-header">
                                    <div class="pedido-info">
                                        <h3>
                                            <a href="detalhes.php?id=<?= $pedido['id'] ?>">
                                                Pedido #<?= $pedido['codigo_pedido'] ?>
                                            </a>
                                        </h3>
                                        <p>
                                            <i class="fas fa-user"></i> <?= htmlspecialchars($pedido['cliente_nome']) ?>
                                            | <i class="fas fa-envelope"></i> <?= htmlspecialchars($pedido['cliente_email']) ?>
                                            | <i class="fas fa-phone"></i> <?= htmlspecialchars($pedido['cliente_celular']) ?>
                                        </p>
                                    </div>
                                    <div class="pedido-meta">
                                        <span class="status-badge status-<?= $pedido['status'] ?>">
                                            <?= $status_disponiveis[$pedido['status'] ?? $pedido['status']] ?>
                                        </span>
                                        <span class="pedido-valor">
                                            MZN <?= number_format($pedido['valor_total'], 2, ',', '.') ?>
                                        </span>
                                    </div>
                                </div>
                                
                                <div class="pedido-details">
                                    <p>
                                        <i class="fas fa-calendar"></i> 
                                        <?= date('d/m/Y H:i', strtotime($pedido['data_pedido'])) ?>
                                        
                                        <?php if (!empty($pedido['responsavel_nome'])): ?>
                                            | <i class="fas fa-user-tie"></i> 
                                            Responsável: <?= htmlspecialchars($pedido['responsavel_nome']) ?>
                                        <?php endif; ?>
                                        
                                        | <i class="fas fa-money-bill-wave"></i> 
                                        Pagamento: <?= ucfirst($pedido['metodo_pagamento']) ?>
                                    </p>
                                    
                                    <div class="pedido-actions">
                                        <a href="detalhes.php?id=<?= $pedido['id'] ?>" class="btn-small">
                                            <i class="fas fa-eye"></i> Detalhes
                                        </a>
                                        <?php if ($pedido['status'] == 'pendente' && in_array($_SESSION['nivel_acesso'], ['gerente', 'administrador', 'patrao'])): ?>
                                            <a href="processar.php?id=<?= $pedido['id'] ?>" class="btn-small btn-success">
                                                <i class="fas fa-check"></i> Processar
                                            </a>
                                        <?php endif; ?>
                                        <?php if ($pedido['status'] != 'cancelado' && in_array($_SESSION['nivel_acesso'], ['gerente', 'administrador', 'patrao'])): ?>
                                            <a href="cancelar.php?id=<?= $pedido['id'] ?>" class="btn-small btn-danger">
                                                <i class="fas fa-times"></i> Cancelar
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="no-results">
                            <i class="fas fa-info-circle"></i>
                            <p>Nenhum pedido encontrado com os filtros selecionados.</p>
                        </div>
                    <?php endif; ?>
                </div>
                
                <!-- Paginação -->
                <?php if ($total_paginas > 1): ?>
                    <div class="paginacao">
                        <?php if ($pagina > 1): ?>
                            <a href="?<?= http_build_query(array_merge($_GET, ['pagina' => $pagina - 1])) ?>">
                                <i class="fas fa-chevron-left"></i> Anterior
                            </a>
                        <?php endif; ?>
                        
                        <?php for ($i = 1; $i <= $total_paginas; $i++): ?>
                            <a href="?<?= http_build_query(array_merge($_GET, ['pagina' => $i])) ?>" 
                               class="<?= $i == $pagina ? 'active' : '' ?>">
                                <?= $i ?>
                            </a>
                        <?php endfor; ?>
                        
                        <?php if ($pagina < $total_paginas): ?>
                            <a href="?<?= http_build_query(array_merge($_GET, ['pagina' => $pagina + 1])) ?>">
                                Próxima <i class="fas fa-chevron-right"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <script src="/js/admin.js"></script>
    <script>
        // Confirmação para ações importantes
        document.querySelectorAll('.btn-danger').forEach(btn => {
            btn.addEventListener('click', function(e) {
                if (!confirm('Tem certeza que deseja cancelar este pedido?')) {
                    e.preventDefault();
                }
            });
        });

        // Atualiza o filtro de data fim para não permitir datas anteriores à data início
        document.getElementById('data_inicio').addEventListener('change', function() {
            document.getElementById('data_fim').min = this.value;
        });
    </script>
</body>
</html>