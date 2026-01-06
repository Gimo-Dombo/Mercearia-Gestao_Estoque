<?php
session_start();
require_once 'db.php';

// Verificar se o usuário está logado
if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit();
}

// Obter informações do usuário
$userId = $_SESSION['usuario_id'];
$query = "SELECT nome, email, nivel_acesso, foto_perfil FROM usuarios WHERE id = ?";
$stmt = $mysqli->prepare($query);
$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

// Verificar nível de acesso
$isAdmin = $user['nivel_acesso'] === 'admin';
$isManager = $user['nivel_acesso'] === 'gerente' || $isAdmin;

// Obter estatísticas para o dashboard
$stats = [];
$queries = [
    'total_produtos' => "SELECT COUNT(*) as total FROM produtos WHERE ativo = 1",
    'produtos_estoque_baixo' => "SELECT COUNT(*) as total FROM produtos WHERE ativo = 1 AND quantidade_estoque <= estoque_minimo",
    'produtos_proximo_validade' => "SELECT COUNT(*) as total FROM produtos WHERE ativo = 1 AND data_validade BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)",
    'total_vendas_hoje' => "SELECT COUNT(*) as total FROM vendas WHERE DATE(data_venda) = CURDATE()",
];

foreach ($queries as $key => $sql) {
    $result = $mysqli->query($sql);
    $stats[$key] = $result->fetch_assoc()['total'];
    $result->free();
}

// Obter últimos produtos com estoque baixo
$queryLowStock = "SELECT p.id, p.nome, p.quantidade_estoque, p.estoque_minimo, p.unidade_medida 
                  FROM produtos p 
                  WHERE p.ativo = 1 AND p.quantidade_estoque <= p.estoque_minimo 
                  ORDER BY p.quantidade_estoque / p.estoque_minimo ASC 
                  LIMIT 5";
$lowStockProducts = [];
$result = $mysqli->query($queryLowStock);
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $lowStockProducts[] = $row;
    }
    $result->free();
}

// Obter produtos próximos do vencimento
$queryExpiring = "SELECT p.id, p.nome, p.data_validade, DATEDIFF(p.data_validade, CURDATE()) as dias_para_vencer 
                  FROM produtos p 
                  WHERE p.ativo = 1 AND p.data_validade IS NOT NULL AND p.data_validade >= CURDATE() 
                  ORDER BY p.data_validade ASC 
                  LIMIT 5";
$expiringProducts = [];
$result = $mysqli->query($queryExpiring);
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $expiringProducts[] = $row;
    }
    $result->free();
}

// Obter últimos logs
$queryLogs = "SELECT l.id, l.acao, l.data_log, u.nome as usuario_nome 
              FROM logs l 
              LEFT JOIN usuarios u ON l.usuario_id = u.id 
              ORDER BY l.data_log DESC 
              LIMIT 10";
$recentLogs = [];
$result = $mysqli->query($queryLogs);
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $recentLogs[] = $row;
    }
    $result->free();
}

$mysqli->close();
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Painel Administrativo - Mercearia Dombo</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #4361ee;
            --primary-dark: #3a0ca3;
            --primary-light: #4895ef;
            --secondary-color: #f72585;
            --success-color: #4cc9f0;
            --warning-color: #f8961e;
            --danger-color: #ef233c;
            --light-color: #f8f9fa;
            --light-gray: #e9ecef;
            --medium-gray: #ced4da;
            --dark-gray: #6c757d;
            --dark-color: #212529;
            --white: #ffffff;
            --black: #000000;
            --sidebar-width: 250px;
            --header-height: 60px;
            --border-radius: 8px;
            --box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            --transition: all 0.3s ease;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }

        body {
            background-color: #f5f7fa;
            color: var(--dark-color);
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar */
        .sidebar {
            width: var(--sidebar-width);
            background: linear-gradient(180deg, var(--primary-dark), var(--primary-color));
            color: var(--white);
            position: fixed;
            height: 100vh;
            transition: var(--transition);
            z-index: 100;
        }

        .sidebar-header {
            padding: 20px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .sidebar-header img {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            border: 2px solid var(--white);
        }

        .sidebar-menu {
            padding: 20px 0;
        }

        .menu-title {
            padding: 10px 20px;
            font-size: 0.8rem;
            text-transform: uppercase;
            color: rgba(255,255,255,0.5);
            letter-spacing: 1px;
        }

        .menu-item {
            display: flex;
            align-items: center;
            padding: 12px 20px;
            color: var(--white);
            text-decoration: none;
            transition: var(--transition);
            border-left: 3px solid transparent;
        }

        .menu-item:hover, .menu-item.active {
            background-color: rgba(255,255,255,0.1);
            border-left-color: var(--white);
        }

        .menu-item i {
            margin-right: 10px;
            width: 20px;
            text-align: center;
        }

        .menu-item .badge {
            margin-left: auto;
            background-color: var(--secondary-color);
            color: white;
            padding: 2px 8px;
            border-radius: 50px;
            font-size: 0.7rem;
        }

        .submenu {
            padding-left: 20px;
            display: none;
        }

        .submenu .menu-item {
            padding: 10px 20px 10px 30px;
            font-size: 0.9rem;
        }

        .has-submenu.active .submenu {
            display: block;
        }

        /* Main Content */
        .main-content {
            flex: 1;
            margin-left: var(--sidebar-width);
            transition: var(--transition);
        }

        /* Header */
        .header {
            height: var(--header-height);
            background-color: var(--white);
            box-shadow: var(--box-shadow);
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 20px;
            position: sticky;
            top: 0;
            z-index: 90;
        }

        .header-left {
            display: flex;
            align-items: center;
        }

        .toggle-sidebar {
            background: none;
            border: none;
            color: var(--dark-gray);
            font-size: 1.2rem;
            cursor: pointer;
            margin-right: 15px;
        }

        .header-right {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .notification-bell {
            position: relative;
            color: var(--dark-gray);
            cursor: pointer;
        }

        .notification-count {
            position: absolute;
            top: -5px;
            right: -5px;
            background-color: var(--danger-color);
            color: white;
            border-radius: 50%;
            width: 18px;
            height: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.7rem;
        }

        .user-profile {
            display: flex;
            align-items: center;
            gap: 10px;
            cursor: pointer;
        }

        .user-avatar {
            width: 35px;
            height: 35px;
            border-radius: 50%;
            object-fit: cover;
        }

        .user-name {
            font-weight: 500;
        }

        .user-dropdown {
            position: absolute;
            top: var(--header-height);
            right: 20px;
            background-color: var(--white);
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            padding: 10px 0;
            min-width: 200px;
            z-index: 100;
            display: none;
        }

        .user-dropdown a {
            display: block;
            padding: 10px 20px;
            color: var(--dark-color);
            text-decoration: none;
            transition: var(--transition);
        }

        .user-dropdown a:hover {
            background-color: var(--light-color);
            color: var(--primary-color);
        }

        .user-dropdown a i {
            margin-right: 10px;
            width: 20px;
            text-align: center;
        }

        .user-profile:hover .user-dropdown {
            display: block;
        }

        /* Content */
        .content {
            padding: 20px;
        }

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .page-title {
            font-size: 1.5rem;
            font-weight: 600;
            color: var(--primary-dark);
        }

        .breadcrumb {
            display: flex;
            align-items: center;
            gap: 5px;
            font-size: 0.9rem;
            color: var(--dark-gray);
        }

        .breadcrumb a {
            color: var(--primary-color);
            text-decoration: none;
        }

        /* Cards */
        .card {
            background-color: var(--white);
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            margin-bottom: 20px;
            transition: var(--transition);
        }

        .card:hover {
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .card-header {
            padding: 15px 20px;
            border-bottom: 1px solid var(--light-gray);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .card-title {
            font-weight: 600;
            color: var(--primary-dark);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .card-title i {
            color: var(--primary-color);
        }

        .card-body {
            padding: 20px;
        }

        /* Stats */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }

        .stat-card {
            text-align: center;
            padding: 20px;
            border-radius: var(--border-radius);
            color: var(--white);
        }

        .stat-card.total-products {
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
        }

        .stat-card.low-stock {
            background: linear-gradient(135deg, var(--warning-color), #f3722c);
        }

        .stat-card.expiring {
            background: linear-gradient(135deg, var(--danger-color), #d00000);
        }

        .stat-card.sales {
            background: linear-gradient(135deg, var(--success-color), #00b4d8);
        }

        .stat-icon {
            font-size: 2rem;
            margin-bottom: 10px;
        }

        .stat-value {
            font-size: 1.8rem;
            font-weight: 700;
            margin-bottom: 5px;
        }

        .stat-label {
            font-size: 0.9rem;
            opacity: 0.9;
        }

        /* Tables */
        .table-responsive {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid var(--light-gray);
        }

        th {
            background-color: var(--light-color);
            color: var(--primary-dark);
            font-weight: 600;
        }

        tr:hover {
            background-color: var(--light-color);
        }

        .badge {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 50px;
            font-size: 0.75rem;
            font-weight: 500;
        }

        .badge-success {
            background-color: rgba(76, 201, 240, 0.2);
            color: var(--success-color);
        }

        .badge-warning {
            background-color: rgba(248, 150, 30, 0.2);
            color: var(--warning-color);
        }

        .badge-danger {
            background-color: rgba(239, 35, 60, 0.2);
            color: var(--danger-color);
        }

        .action-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 30px;
            height: 30px;
            border-radius: 50%;
            color: var(--white);
            border: none;
            cursor: pointer;
            transition: var(--transition);
        }

        .action-btn.view {
            background-color: var(--primary-color);
        }

        .action-btn.edit {
            background-color: var(--warning-color);
        }

        .action-btn.delete {
            background-color: var(--danger-color);
        }

        .action-btn:hover {
            transform: translateY(-2px);
        }

        /* Responsive */
        @media (max-width: 992px) {
            .sidebar {
                left: calc(-1 * var(--sidebar-width));
            }

            .sidebar.active {
                left: 0;
            }

            .main-content {
                margin-left: 0;
            }

            .main-content.active {
                margin-left: var(--sidebar-width);
            }
        }

        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: 1fr 1fr;
            }
        }

        @media (max-width: 576px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }

            .header {
                padding: 0 10px;
            }

            .user-name {
                display: none;
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <img src="<?= !empty($user['foto_perfil']) ? 'uploads/usuarios/' . htmlspecialchars($user['foto_perfil']) : 'assets/default-user.png' ?>" alt="User Photo">
            <div>
                <div style="font-weight: 600;"><?= htmlspecialchars($user['nome']) ?></div>
                <small style="opacity: 0.8;"><?= htmlspecialchars(ucfirst($user['nivel_acesso'])) ?></small>
            </div>
        </div>
        
        <div class="sidebar-menu">
            <div class="menu-title">Menu Principal</div>
            <a href="admin.php" class="menu-item active">
                <i class="fas fa-tachometer-alt"></i>
                <span>Dashboard</span>
            </a>
            
            <div class="menu-title">Gestão</div>
            <a href="admin-products.php" class="menu-item">
                <i class="fas fa-boxes"></i>
                <span>Produtos</span>
                <span class="badge"><?= $stats['produtos_estoque_baixo'] ?></span>
            </a>
            
            <a href="admin-categories.php" class="menu-item">
                <i class="fas fa-tags"></i>
                <span>Categorias</span>
            </a>
            
            <a href="admin-suppliers.php" class="menu-item">
                <i class="fas fa-truck"></i>
                <span>Fornecedores</span>
            </a>
            
            <?php if ($isManager): ?>
                <a href="admin-sales.php" class="menu-item">
                    <i class="fas fa-shopping-cart"></i>
                    <span>Vendas</span>
                    <span class="badge"><?= $stats['total_vendas_hoje'] ?></span>
                </a>
            <?php endif; ?>
            
            <?php if ($isAdmin): ?>
                <div class="menu-title">Administração</div>
                <a href="admin-users.php" class="menu-item">
                    <i class="fas fa-users"></i>
                    <span>Usuários</span>
                </a>
                
                <a href="admin-reports.php" class="menu-item">
                    <i class="fas fa-chart-bar"></i>
                    <span>Relatórios</span>
                </a>
                
                <a href="admin-settings.php" class="menu-item">
                    <i class="fas fa-cog"></i>
                    <span>Configurações</span>
                </a>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Main Content -->
    <div class="main-content" id="main-content">
        <!-- Header -->
        <header class="header">
            <div class="header-left">
                <button class="toggle-sidebar" id="toggle-sidebar">
                    <i class="fas fa-bars"></i>
                </button>
                <div class="breadcrumb">
                    <a href="index.php"><i class="fas fa-home"></i></a>
                    <span>/</span>
                    <span>Painel Administrativo</span>
                </div>
            </div>
            
            <div class="header-right">
                <div class="notification-bell">
                    <i class="fas fa-bell"></i>
                    <span class="notification-count">3</span>
                </div>
                
                <div class="user-profile">
                    <img src="<?= !empty($user['foto_perfil']) ? 'uploads/usuarios/' . htmlspecialchars($user['foto_perfil']) : 'assets/default-user.png' ?>" alt="User Photo" class="user-avatar">
                    <span class="user-name"><?= htmlspecialchars(explode(' ', $user['nome'])[0]) ?></span>
                    
                    <div class="user-dropdown">
                        <a href="admin-profile.php"><i class="fas fa-user"></i> Meu Perfil</a>
                        <a href="admin-settings.php"><i class="fas fa-cog"></i> Configurações</a>
                        <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Sair</a>
                    </div>
                </div>
            </div>
        </header>
        
        <!-- Content -->
        <div class="content">
            <div class="page-header">
                <h1 class="page-title"><i class="fas fa-tachometer-alt"></i> Dashboard</h1>
                <small>Bem-vindo, <?= htmlspecialchars($user['nome']) ?></small>
            </div>
            
            <!-- Stats Cards -->
            <div class="stats-grid">
                <div class="stat-card total-products">
                    <div class="stat-icon"><i class="fas fa-boxes"></i></div>
                    <div class="stat-value"><?= $stats['total_produtos'] ?></div>
                    <div class="stat-label">Produtos Cadastrados</div>
                </div>
                
                <div class="stat-card low-stock">
                    <div class="stat-icon"><i class="fas fa-exclamation-triangle"></i></div>
                    <div class="stat-value"><?= $stats['produtos_estoque_baixo'] ?></div>
                    <div class="stat-label">Produtos com Estoque Baixo</div>
                </div>
                
                <div class="stat-card expiring">
                    <div class="stat-icon"><i class="fas fa-clock"></i></div>
                    <div class="stat-value"><?= $stats['produtos_proximo_validade'] ?></div>
                    <div class="stat-label">Próximos do Vencimento</div>
                </div>
                
                <?php if ($isManager): ?>
                <div class="stat-card sales">
                    <div class="stat-icon"><i class="fas fa-shopping-cart"></i></div>
                    <div class="stat-value"><?= $stats['total_vendas_hoje'] ?></div>
                    <div class="stat-label">Vendas Hoje</div>
                </div>
                <?php endif; ?>
            </div>
            
            <div class="row">
                <div class="col-md-6">
                    <!-- Produtos com Estoque Baixo -->
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title"><i class="fas fa-exclamation-triangle"></i> Produtos com Estoque Baixo</h3>
                            <a href="admin-products.php" class="btn btn-sm">Ver Todos</a>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table>
                                    <thead>
                                        <tr>
                                            <th>Produto</th>
                                            <th>Estoque</th>
                                            <th>Mínimo</th>
                                            <th>Ações</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($lowStockProducts as $product): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($product['nome']) ?></td>
                                            <td><?= htmlspecialchars($product['quantidade_estoque']) ?> <?= htmlspecialchars($product['unidade_medida']) ?></td>
                                            <td><?= htmlspecialchars($product['estoque_minimo']) ?></td>
                                            <td>
                                                <button class="action-btn view" title="Visualizar">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                                <button class="action-btn edit" title="Editar">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                        <?php if (empty($lowStockProducts)): ?>
                                        <tr>
                                            <td colspan="4" style="text-align: center;">Nenhum produto com estoque baixo</td>
                                        </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <!-- Produtos Próximos do Vencimento -->
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title"><i class="fas fa-clock"></i> Próximos do Vencimento</h3>
                            <a href="admin-products.php" class="btn btn-sm">Ver Todos</a>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table>
                                    <thead>
                                        <tr>
                                            <th>Produto</th>
                                            <th>Validade</th>
                                            <th>Dias Restantes</th>
                                            <th>Ações</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($expiringProducts as $product): 
                                            $daysLeft = $product['dias_para_vencer'];
                                            $badgeClass = $daysLeft <= 3 ? 'badge-danger' : ($daysLeft <= 7 ? 'badge-warning' : 'badge-success');
                                        ?>
                                        <tr>
                                            <td><?= htmlspecialchars($product['nome']) ?></td>
                                            <td><?= date('d/m/Y', strtotime($product['data_validade'])) ?></td>
                                            <td><span class="badge <?= $badgeClass ?>"><?= $daysLeft ?> dias</span></td>
                                            <td>
                                                <button class="action-btn view" title="Visualizar">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                                <button class="action-btn edit" title="Editar">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                        <?php if (empty($expiringProducts)): ?>
                                        <tr>
                                            <td colspan="4" style="text-align: center;">Nenhum produto próximo do vencimento</td>
                                        </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <?php if ($isAdmin): ?>
            <!-- Últimos Logs -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title"><i class="fas fa-history"></i> Últimas Atividades</h3>
                    <a href="admin-logs.php" class="btn btn-sm">Ver Todos</a>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>Data/Hora</th>
                                    <th>Usuário</th>
                                    <th>Ação</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentLogs as $log): ?>
                                <tr>
                                    <td><?= date('d/m/Y H:i', strtotime($log['data_log'])) ?></td>
                                    <td><?= htmlspecialchars($log['usuario_nome'] ?? 'Sistema') ?></td>
                                    <td><?= htmlspecialchars($log['acao']) ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Toggle Sidebar
        document.getElementById('toggle-sidebar').addEventListener('click', function() {
            document.getElementById('sidebar').classList.toggle('active');
            document.getElementById('main-content').classList.toggle('active');
        });

        // Atualizar notificações (simulado)
        setInterval(function() {
            fetch('api/check-notifications.php')
                .then(response => response.json())
                .then(data => {
                    if (data.count > 0) {
                        document.querySelector('.notification-count').textContent = data.count;
                    }
                });
        }, 30000);

        // Efeito de carregamento inicial
        document.body.style.opacity = '0';
        setTimeout(() => {
            document.body.style.transition = 'opacity 0.5s ease-in';
            document.body.style.opacity = '1';
        }, 100);
    </script>
</body>
</html>