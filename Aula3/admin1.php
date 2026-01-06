<?php
session_start();
require_once 'db.php';

// Verificar autenticação e nível de acesso
if (!isset($_SESSION['usuario_id']) || $_SESSION['nivel_acesso'] !== 'admin') {
    header('Location: index.php?message=Acesso negado&message_type=danger');
    exit();
}

// Função para registrar log de acesso
function registrarLog($mysqli, $acao, $tipo = 'geral') {
    $usuario_id = isset($_SESSION['usuario_id']) ? intval($_SESSION['usuario_id']) : null;
    $ip = $_SERVER['REMOTE_ADDR'];
    $stmt = $mysqli->prepare("INSERT INTO logs (usuario_id, acao, tipo, ip, data_log) VALUES (?, ?, ?, ?, NOW())");
    if ($stmt) {
        $stmt->bind_param('isss', $usuario_id, $acao, $tipo, $ip);
        $stmt->execute();
        $stmt->close();
    }
}

// Registrar log de acesso
registrarLog($mysqli, 'Acessou o painel administrativo', 'seguranca');

// Função para contar registros
function countRecords($mysqli, $table) {
    $query = "SELECT COUNT(*) as total FROM $table";
    $result = $mysqli->query($query);
    return $result ? $result->fetch_assoc()['total'] : 0;
}

// Obter estatísticas
$totalProdutos = countRecords($mysqli, 'produtos');
$totalUsuarios = countRecords($mysqli, 'usuarios');
$totalVendas = countRecords($mysqli, 'vendas');
$totalFornecedores = countRecords($mysqli, 'fornecedores');

// Função para obter os últimos registros de uma tabela
function getLastRecords($mysqli, $table, $limit = 5) {
    $records = [];
    $orderBy = 'id';
    if ($table === 'produtos') $orderBy = 'data_cadastro';
    if ($table === 'usuarios') $orderBy = 'data_cadastro';
    if ($table === 'vendas') $orderBy = 'data_venda';
    if ($table === 'logs') $orderBy = 'data_log';

    $query = "SELECT * FROM $table ORDER BY $orderBy DESC LIMIT ?";
    $stmt = $mysqli->prepare($query);
    if ($stmt) {
        $stmt->bind_param('i', $limit);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $records[] = $row;
        }
        $stmt->close();
    }
    return $records;
}

// Função para formatar datas
function formatDate($data, $formato = 'd/m/Y H:i') {
    if (!$data) return '';
    $date = new DateTime($data);
    return $date->format($formato);
}

// Função para formatar preços
function formatPrice($valor, $moeda = 'MZN') {
    return number_format((float)$valor, 2, ',', '.') . ' ' . $moeda;
}

$ultimosProdutos = getLastRecords($mysqli, 'produtos');
$ultimosUsuarios = getLastRecords($mysqli, 'usuarios');
$ultimasVendas = getLastRecords($mysqli, 'vendas');
$ultimosLogs = getLastRecords($mysqli, 'logs');

// Fechar conexão
$mysqli->close();
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mercearia Dombo - Painel Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #4361ee;
            --primary-dark: #3a0ca3;
            --primary-light: #4895ef;
            --secondary-color: #f72585;
            --accent-color: #4cc9f0;
            --success-color: #38b000;
            --warning-color: #ffaa00;
            --danger-color: #ef233c;
            --light-color: #f8f9fa;
            --white: #ffffff;
            --dark-color: #212529;
            --gray-color: #6c757d;
            --light-gray: #e9ecef;
            --border-radius: 12px;
            --border-radius-sm: 8px;
            --box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            --box-shadow-lg: 0 10px 25px rgba(0,0,0,0.15);
            --transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1);
            --transition-fast: all 0.15s ease-in-out;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }

        body {
            background-color: var(--light-color);
            color: var(--dark-color);
            overflow-x: hidden;
        }

        .admin-container {
            display: grid;
            grid-template-columns: 250px 1fr;
            min-height: 100vh;
        }

        /* Sidebar Styles */
        .sidebar {
            background-color: var(--dark-color);
            color: var(--white);
            padding: 20px 0;
            position: sticky;
            top: 0;
            height: 100vh;
            box-shadow: var(--box-shadow);
        }

        .sidebar-header {
            padding: 0 20px 20px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            margin-bottom: 20px;
        }

        .sidebar-logo {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 15px;
        }

        .sidebar-logo i {
            font-size: 1.8rem;
            color: var(--primary-color);
        }

        .sidebar-logo h2 {
            font-size: 1.2rem;
            font-weight: 600;
        }

        .user-profile {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-top: 15px;
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid var(--primary-color);
        }

        .user-info {
            flex: 1;
        }

        .user-name {
            font-weight: 500;
            font-size: 0.9rem;
            margin-bottom: 2px;
        }

        .user-role {
            font-size: 0.7rem;
            color: var(--gray-color);
            background-color: rgba(67, 97, 238, 0.2);
            padding: 2px 8px;
            border-radius: 50px;
            display: inline-block;
        }

        .sidebar-menu {
            padding: 0 10px;
        }

        .menu-title {
            font-size: 0.8rem;
            color: var(--gray-color);
            text-transform: uppercase;
            letter-spacing: 1px;
            margin: 20px 10px 10px;
        }

        .menu-item {
            display: flex;
            align-items: center;
            padding: 12px 15px;
            border-radius: var(--border-radius-sm);
            margin-bottom: 5px;
            cursor: pointer;
            transition: var(--transition);
            text-decoration: none;
            color: var(--white);
            font-size: 0.9rem;
        }

        .menu-item i {
            width: 24px;
            font-size: 0.9rem;
            margin-right: 10px;
        }

        .menu-item:hover {
            background-color: rgba(255,255,255,0.1);
            color: var(--primary-light);
        }

        .menu-item.active {
            background-color: var(--primary-color);
            color: var(--white);
            font-weight: 500;
        }

        .menu-item .badge {
            margin-left: auto;
            background-color: var(--secondary-color);
            color: white;
            padding: 2px 8px;
            border-radius: 50px;
            font-size: 0.7rem;
            font-weight: bold;
        }

        /* Main Content Styles */
        .main-content {
            padding: 20px;
            background-color: var(--light-color);
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 1px solid var(--light-gray);
        }

        .page-title {
            font-size: 1.5rem;
            font-weight: 600;
            color: var(--dark-color);
        }

        .header-actions {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .search-box {
            position: relative;
        }

        .search-input {
            padding: 10px 15px 10px 40px;
            border: 1px solid var(--light-gray);
            border-radius: var(--border-radius-sm);
            width: 250px;
            transition: var(--transition);
        }

        .search-input:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(67, 97, 238, 0.2);
            outline: none;
        }

        .search-icon {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--gray-color);
        }

        .notifications {
            position: relative;
        }

        .notifications-btn {
            background: none;
            border: none;
            font-size: 1.2rem;
            color: var(--gray-color);
            cursor: pointer;
            position: relative;
        }

        .notifications-badge {
            position: absolute;
            top: -5px;
            right: -5px;
            background-color: var(--danger-color);
            color: white;
            width: 18px;
            height: 18px;
            border-radius: 50%;
            font-size: 0.7rem;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background-color: var(--white);
            border-radius: var(--border-radius);
            padding: 20px;
            box-shadow: var(--box-shadow);
            transition: var(--transition);
            border-left: 4px solid var(--primary-color);
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--box-shadow-lg);
        }

        .stat-card.products {
            border-left-color: var(--success-color);
        }

        .stat-card.users {
            border-left-color: var(--secondary-color);
        }

        .stat-card.sales {
            border-left-color: var(--accent-color);
        }

        .stat-card.suppliers {
            border-left-color: var(--warning-color);
        }

        .stat-title {
            font-size: 0.9rem;
            color: var(--gray-color);
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .stat-title i {
            font-size: 1rem;
        }

        .stat-value {
            font-size: 1.8rem;
            font-weight: 700;
            margin-bottom: 5px;
        }

        .stat-change {
            font-size: 0.8rem;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .stat-change.up {
            color: var(--success-color);
        }

        .stat-change.down {
            color: var(--danger-color);
        }

        /* Recent Activity */
        .recent-activity {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .activity-card {
            background-color: var(--white);
            border-radius: var(--border-radius);
            padding: 20px;
            box-shadow: var(--box-shadow);
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 1px solid var(--light-gray);
        }

        .card-title {
            font-size: 1.1rem;
            font-weight: 600;
        }

        .card-link {
            font-size: 0.8rem;
            color: var(--primary-color);
            text-decoration: none;
            font-weight: 500;
        }

        .card-link:hover {
            text-decoration: underline;
        }

        .activity-list {
            list-style: none;
        }

        .activity-item {
            padding: 12px 0;
            border-bottom: 1px solid var(--light-gray);
            display: flex;
            align-items: flex-start;
            gap: 12px;
        }

        .activity-item:last-child {
            border-bottom: none;
        }

        .activity-icon {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background-color: var(--light-color);
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .activity-icon.products {
            color: var(--success-color);
            background-color: rgba(56, 176, 0, 0.1);
        }

        .activity-icon.users {
            color: var(--secondary-color);
            background-color: rgba(247, 37, 133, 0.1);
        }

        .activity-icon.sales {
            color: var(--accent-color);
            background-color: rgba(76, 201, 240, 0.1);
        }

        .activity-icon.logs {
            color: var(--warning-color);
            background-color: rgba(255, 170, 0, 0.1);
        }

        .activity-content {
            flex: 1;
        }

        .activity-title {
            font-weight: 500;
            font-size: 0.9rem;
            margin-bottom: 3px;
        }

        .activity-desc {
            font-size: 0.8rem;
            color: var(--gray-color);
            margin-bottom: 5px;
        }

        .activity-time {
            font-size: 0.7rem;
            color: var(--gray-color);
            display: flex;
            align-items: center;
            gap: 5px;
        }

        /* Responsive Design */
        @media (max-width: 992px) {
            .admin-container {
                grid-template-columns: 1fr;
            }
            
            .sidebar {
                position: fixed;
                top: 0;
                left: -100%;
                width: 280px;
                height: 100vh;
                z-index: 1000;
                transition: var(--transition);
            }
            
            .sidebar.active {
                left: 0;
            }
            
            .main-content {
                margin-left: 0;
                padding-top: 70px;
            }
            
            .header {
                position: fixed;
                top: 0;
                left: 0;
                right: 0;
                background-color: var(--white);
                padding: 15px 20px;
                z-index: 900;
                box-shadow: var(--box-shadow);
                margin-bottom: 0;
            }
            
            .mobile-menu-btn {
                display: block;
                background: none;
                border: none;
                font-size: 1.5rem;
                color: var(--dark-color);
                cursor: pointer;
            }
        }

        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: 1fr 1fr;
            }
            
            .recent-activity {
                grid-template-columns: 1fr;
            }
            
            .search-input {
                width: 180px;
            }
        }

        @media (max-width: 576px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .header {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }
            
            .header-actions {
                width: 100%;
                justify-content: space-between;
            }
            
            .search-input {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <!-- Sidebar -->
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <div class="sidebar-logo">
                    <i class="fas fa-store"></i>
                    <h2>Mercearia Dombo</h2>
                </div>
                <div class="user-profile">
                    <img src="<?= !empty($_SESSION['foto_perfil']) ? 'uploads/usuarios/' . htmlspecialchars($_SESSION['foto_perfil']) : 'assets/images/user-default.png' ?>" 
                         alt="Foto do usuário" class="user-avatar">
                    <div class="user-info">
                        <div class="user-name"><?= htmlspecialchars($_SESSION['nome']) ?></div>
                        <div class="user-role"><?= htmlspecialchars($_SESSION['nivel_acesso']) ?></div>
                    </div>
                </div>
            </div>
            
            <nav class="sidebar-menu">
                <div class="menu-title">Principal</div>
                <a href="admin.php" class="menu-item active">
                    <i class="fas fa-tachometer-alt"></i>
                    Dashboard
                </a>
                
                <div class="menu-title">Gestão</div>
                <a href="admin.php?section=produtos" class="menu-item">
                    <i class="fas fa-box-open"></i>
                    Produtos
                    <span class="badge"><?= $totalProdutos ?></span>
                </a>
                <a href="admin.php?section=usuarios" class="menu-item">
                    <i class="fas fa-users"></i>
                    Usuários
                    <span class="badge"><?= $totalUsuarios ?></span>
                </a>
                <a href="admin.php?section=vendas" class="menu-item">
                    <i class="fas fa-shopping-cart"></i>
                    Vendas
                    <span class="badge"><?= $totalVendas ?></span>
                </a>
                <a href="admin.php?section=fornecedores" class="menu-item">
                    <i class="fas fa-truck"></i>
                    Fornecedores
                    <span class="badge"><?= $totalFornecedores ?></span>
                </a>
                
                <div class="menu-title">Configurações</div>
                <a href="admin.php?section=categorias" class="menu-item">
                    <i class="fas fa-tags"></i>
                    Categorias
                </a>
                <a href="admin.php?section=configuracoes" class="menu-item">
                    <i class="fas fa-cog"></i>
                    Configurações
                </a>
                <a href="admin.php?section=relatorios" class="menu-item">
                    <i class="fas fa-chart-bar"></i>
                    Relatórios
                </a>
                
                <div class="menu-title">Sistema</div>
                <a href="admin.php?section=logs" class="menu-item">
                    <i class="fas fa-clipboard-list"></i>
                    Logs do Sistema
                </a>
                <a href="admin.php?section=backup" class="menu-item">
                    <i class="fas fa-database"></i>
                    Backup
                </a>
                <a href="logout.php" class="menu-item">
                    <i class="fas fa-sign-out-alt"></i>
                    Sair
                </a>
            </nav>
        </aside>
        
        <!-- Main Content -->
        <main class="main-content">
            <header class="header">
                <button class="mobile-menu-btn" id="mobile-menu-btn">
                    <i class="fas fa-bars"></i>
                </button>
                <h1 class="page-title">Dashboard</h1>
                <div class="header-actions">
                    <div class="search-box">
                        <i class="fas fa-search search-icon"></i>
                        <input type="text" class="search-input" placeholder="Pesquisar...">
                    </div>
                    <div class="notifications">
                        <button class="notifications-btn">
                            <i class="fas fa-bell"></i>
                            <span class="notifications-badge">3</span>
                        </button>
                    </div>
                </div>
            </header>
            
            <!-- Stats Cards -->
            <div class="stats-grid">
                <div class="stat-card products">
                    <div class="stat-title">
                        <i class="fas fa-box-open"></i>
                        Total de Produtos
                    </div>
                    <div class="stat-value"><?= $totalProdutos ?></div>
                    <div class="stat-change up">
                        <i class="fas fa-arrow-up"></i>
                        12% desde o último mês
                    </div>
                </div>
                
                <div class="stat-card users">
                    <div class="stat-title">
                        <i class="fas fa-users"></i>
                        Total de Usuários
                    </div>
                    <div class="stat-value"><?= $totalUsuarios ?></div>
                    <div class="stat-change up">
                        <i class="fas fa-arrow-up"></i>
                        5% desde o último mês
                    </div>
                </div>
                
                <div class="stat-card sales">
                    <div class="stat-title">
                        <i class="fas fa-shopping-cart"></i>
                        Total de Vendas
                    </div>
                    <div class="stat-value"><?= $totalVendas ?></div>
                    <div class="stat-change down">
                        <i class="fas fa-arrow-down"></i>
                        3% desde o último mês
                    </div>
                </div>
                
                <div class="stat-card suppliers">
                    <div class="stat-title">
                        <i class="fas fa-truck"></i>
                        Total de Fornecedores
                    </div>
                    <div class="stat-value"><?= $totalFornecedores ?></div>
                    <div class="stat-change up">
                        <i class="fas fa-arrow-up"></i>
                        8% desde o último mês
                    </div>
                </div>
            </div>
            
            <!-- Recent Activity -->
            <div class="recent-activity">
                <div class="activity-card">
                    <div class="card-header">
                        <h3 class="card-title">Últimos Produtos</h3>
                        <a href="admin.php?section=produtos" class="card-link">Ver todos</a>
                    </div>
                    <ul class="activity-list">
                        <?php foreach ($ultimosProdutos as $produto): ?>
                            <li class="activity-item">
                                <div class="activity-icon products">
                                    <i class="fas fa-box-open"></i>
                                </div>
                                <div class="activity-content">
                                    <div class="activity-title"><?= htmlspecialchars($produto['nome']) ?></div>
                                    <div class="activity-desc">
                                        <?= formatPrice($produto['preco_venda']) ?> • 
                                        Estoque: <?= $produto['quantidade_estoque'] ?> <?= $produto['unidade_medida'] ?>
                                    </div>
                                    <div class="activity-time">
                                        <i class="far fa-clock"></i>
                                        <?= formatDate($produto['data_cadastro'], 'd/m/Y H:i') ?>
                                    </div>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                
                <div class="activity-card">
                    <div class="card-header">
                        <h3 class="card-title">Últimos Usuários</h3>
                        <a href="admin.php?section=usuarios" class="card-link">Ver todos</a>
                    </div>
                    <ul class="activity-list">
                        <?php foreach ($ultimosUsuarios as $usuario): ?>
                            <li class="activity-item">
                                <div class="activity-icon users">
                                    <i class="fas fa-user"></i>
                                </div>
                                <div class="activity-content">
                                    <div class="activity-title"><?= htmlspecialchars($usuario['nome']) ?></div>
                                    <div class="activity-desc">
                                        <?= ucfirst($usuario['nivel_acesso']) ?> • 
                                        <?= $usuario['email'] ?>
                                    </div>
                                    <div class="activity-time">
                                        <i class="far fa-clock"></i>
                                        <?= formatDate($usuario['data_cadastro'], 'd/m/Y H:i') ?>
                                    </div>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                
                <div class="activity-card">
                    <div class="card-header">
                        <h3 class="card-title">Últimas Vendas</h3>
                        <a href="admin.php?section=vendas" class="card-link">Ver todas</a>
                    </div>
                    <ul class="activity-list">
                        <?php foreach ($ultimasVendas as $venda): ?>
                            <li class="activity-item">
                                <div class="activity-icon sales">
                                    <i class="fas fa-shopping-bag"></i>
                                </div>
                                <div class="activity-content">
                                    <div class="activity-title">Venda #<?= $venda['id'] ?></div>
                                    <div class="activity-desc">
                                        Total: <?= formatPrice($venda['total']) ?> • 
                                        Itens: <?= $venda['quantidade_itens'] ?>
                                    </div>
                                    <div class="activity-time">
                                        <i class="far fa-clock"></i>
                                        <?= formatDate($venda['data_venda'], 'd/m/Y H:i') ?>
                                    </div>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                
                <div class="activity-card">
                    <div class="card-header">
                        <h3 class="card-title">Últimos Logs</h3>
                        <a href="admin.php?section=logs" class="card-link">Ver todos</a>
                    </div>
                    <ul class="activity-list">
                        <?php foreach ($ultimosLogs as $log): ?>
                            <li class="activity-item">
                                <div class="activity-icon logs">
                                    <i class="fas fa-clipboard-list"></i>
                                </div>
                                <div class="activity-content">
                                    <div class="activity-title"><?= htmlspecialchars($log['acao']) ?></div>
                                    <div class="activity-desc">
                                        <?= $log['tipo'] ?> • 
                                        <?= $log['ip'] ?>
                                    </div>
                                    <div class="activity-time">
                                        <i class="far fa-clock"></i>
                                        <?= formatDate($log['data_log'], 'd/m/Y H:i') ?>
                                    </div>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        </main>
    </div>

    <script>
        // Toggle sidebar on mobile
        document.getElementById('mobile-menu-btn').addEventListener('click', function() {
            document.getElementById('sidebar').classList.toggle('active');
        });
        
        // Close sidebar when clicking outside
        document.addEventListener('click', function(event) {
            const sidebar = document.getElementById('sidebar');
            const mobileBtn = document.getElementById('mobile-menu-btn');
            
            if (sidebar.classList.contains('active') && 
                !sidebar.contains(event.target) && 
                event.target !== mobileBtn && 
                !mobileBtn.contains(event.target)) {
                sidebar.classList.remove('active');
            }
        });
        
        // Simulate loading
        document.addEventListener('DOMContentLoaded', function() {
            // Simulate loading data
            setTimeout(() => {
                document.body.style.opacity = '1';
            }, 300);
        });
        
        // Initial state
        document.body.style.opacity = '0';
        document.body.style.transition = 'opacity 0.3s ease-in';
    </script>
</body>
</html>