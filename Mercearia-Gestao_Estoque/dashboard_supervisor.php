<?php
require 'db.php';
require_once 'functions.php';
session_start();

// Verificar se o usuário está logado
if (!isset($_SESSION['usuario_id'])) {
    header('Location: login.php');
    exit();
}

// Verificar se o usuário tem permissão (supervisor, gerente ou auxiliar)
$nivel_permitido = ['supervisor', 'gerente', 'auxiliar'];
if (!in_array($_SESSION['cargo'], $nivel_permitido)) {
    header('Location: unauthorized.php');
    exit();
}

// Buscar dados do usuário
$usuario_id = $_SESSION['usuario_id'];
$stmt = $mysqli->prepare("SELECT nome, email, cargo, foto_perfil, data_cadastro FROM usuarios WHERE id = ?");
$stmt->bind_param("i", $usuario_id);
$stmt->execute();
$result = $stmt->get_result();
$usuario = $result->fetch_assoc();

// Buscar estatísticas
$hoje = date('Y-m-d');
$ontem = date('Y-m-d', strtotime('-1 day'));
$mes_atual = date('Y-m');
$mes_anterior = date('Y-m', strtotime('-1 month'));

// Total de produtos
$stmt = $mysqli->prepare("SELECT COUNT(*) as total FROM produtos WHERE ativo = 1");
$stmt->execute();
$produtos_total = $stmt->get_result()->fetch_assoc()['total'];

// Produtos com estoque baixo
$stmt = $mysqli->prepare("SELECT COUNT(*) as total FROM produtos WHERE estoque_atual <= estoque_minimo AND ativo = 1");
$stmt->execute();
$produtos_baixo = $stmt->get_result()->fetch_assoc()['total'];

// Movimentações hoje
$stmt = $mysqli->prepare("SELECT COUNT(*) as total FROM movimentacoes WHERE DATE(data_movimentacao) = ?");
$stmt->bind_param("s", $hoje);
$stmt->execute();
$movimentacoes_hoje = $stmt->get_result()->fetch_assoc()['total'];

// Valor total do estoque
$stmt = $mysqli->prepare("SELECT SUM(estoque_atual * preco_custo) as total FROM produtos WHERE ativo = 1");
$stmt->execute();
$valor_estoque = $stmt->get_result()->fetch_assoc()['total'] ?? 0;

// Valor total de vendas do mês
$stmt = $mysqli->prepare("
    SELECT SUM(iv.quantidade * iv.preco_unitario) as total 
    FROM saida_itens iv 
    INNER JOIN saidas s ON iv.saida_id = s.id 
    WHERE s.tipo = 'venda' AND DATE_FORMAT(s.data_saida, '%Y-%m') = ?
");
$stmt->bind_param("s", $mes_atual);
$stmt->execute();
$vendas_mes = $stmt->get_result()->fetch_assoc()['total'] ?? 0;

// Meta de vendas mensal (valor fixo para exemplo)
$meta_vendas_mensal = 50000;
$progresso_meta = $meta_vendas_mensal > 0 ? min(100, ($vendas_mes / $meta_vendas_mensal) * 100) : 0;

// Total de funcionários ativos
$stmt = $mysqli->prepare("SELECT COUNT(*) as total FROM usuarios WHERE ativo = 1 AND cargo IN ('auxiliar', 'funcionario')");
$stmt->execute();
$total_funcionarios = $stmt->get_result()->fetch_assoc()['total'];

// Buscar produtos com estoque baixo
$stmt = $mysqli->prepare("
    SELECT p.nome, p.estoque_atual, p.estoque_minimo, c.nome as categoria 
    FROM produtos p 
    LEFT JOIN categorias c ON p.categoria_id = c.id 
    WHERE p.estoque_atual <= p.estoque_minimo AND p.ativo = 1 
    ORDER BY p.estoque_atual ASC 
    LIMIT 5
");
$stmt->execute();
$produtos_alerta = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Buscar últimas movimentações
$stmt = $mysqli->prepare("
    SELECT m.tipo, m.quantidade, m.data_movimentacao, p.nome as produto_nome, 
           u.nome as usuario_nome, m.motivo
    FROM movimentacoes m 
    LEFT JOIN produtos p ON m.produto_id = p.id 
    LEFT JOIN usuarios u ON m.usuario_id = u.id 
    ORDER BY m.data_movimentacao DESC 
    LIMIT 10
");
$stmt->execute();
$ultimas_movimentacoes = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Buscar categorias mais movimentadas
$stmt = $mysqli->prepare("
    SELECT c.nome, COUNT(m.id) as total_movimentacoes 
    FROM categorias c 
    LEFT JOIN produtos p ON c.id = p.categoria_id 
    LEFT JOIN movimentacoes m ON p.id = m.produto_id 
    WHERE m.data_movimentacao >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    GROUP BY c.id, c.nome
    ORDER BY total_movimentacoes DESC 
    LIMIT 5
");
$stmt->execute();
$categorias_ativas = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Buscar desempenho da equipe (apenas para supervisor/gerente)
if (in_array($_SESSION['cargo'], ['supervisor', 'gerente'])) {
    $stmt = $mysqli->prepare("
        SELECT u.nome, COUNT(m.id) as total_movimentacoes,
               SUM(CASE WHEN m.tipo = 'entrada' THEN m.quantidade ELSE 0 END) as entradas,
               SUM(CASE WHEN m.tipo = 'saida' THEN m.quantidade ELSE 0 END) as saidas
        FROM usuarios u 
        LEFT JOIN movimentacoes m ON u.id = m.usuario_id 
        WHERE u.ativo = 1 AND u.cargo IN ('auxiliar', 'funcionario')
          AND m.data_movimentacao >= DATE_SUB(NOW(), INTERVAL 7 DAY)
        GROUP BY u.id, u.nome
        ORDER BY total_movimentacoes DESC 
        LIMIT 5
    ");
    $stmt->execute();
    $desempenho_equipe = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

// Buscar alertas do sistema
$stmt = $mysqli->prepare("
    SELECT a.tipo, a.mensagem, a.data_alerta, p.nome as produto_nome
    FROM alertas a 
    LEFT JOIN produtos p ON a.produto_id = p.id 
    WHERE a.lido = FALSE 
    ORDER BY a.data_alerta DESC 
    LIMIT 5
");
$stmt->execute();
$alertas_sistema = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Dados para gráficos
$vendas_ultimos_7_dias = [];
for ($i = 6; $i >= 0; $i--) {
    $data = date('Y-m-d', strtotime("-$i days"));
    $stmt = $mysqli->prepare("
        SELECT COALESCE(SUM(iv.quantidade * iv.preco_unitario), 0) as total 
        FROM saida_itens iv 
        INNER JOIN saidas s ON iv.saida_id = s.id 
        WHERE s.tipo = 'venda' AND DATE(s.data_saida) = ?
    ");
    $stmt->bind_param("s", $data);
    $stmt->execute();
    $total_dia = $stmt->get_result()->fetch_assoc()['total'];
    $vendas_ultimos_7_dias[] = $total_dia;
}

// Registrar acesso ao dashboard
logActivity($mysqli, $usuario_id, 'DASHBOARD_SUPERVISOR_ACCESS', 'Acesso ao dashboard supervisor');
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Supervisor - StockPro</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root {
            --primary-color: #1a73e8;
            --primary-dark: #0d47a1;
            --primary-light: #4285f4;
            --secondary-color: #f8f9fa;
            --accent-color: #34a853;
            --warning-color: #fbbc05;
            --danger-color: #ea4335;
            --info-color: #17a2b8;
            --purple-color: #6f42c1;
            --text-dark: #202124;
            --text-medium: #5f6368;
            --text-light: #ffffff;
            --sidebar-width: 280px;
            --sidebar-collapsed: 80px;
            --header-height: 70px;
            --shadow-sm: 0 2px 10px rgba(0, 0, 0, 0.08);
            --shadow-md: 0 5px 20px rgba(0, 0, 0, 0.12);
            --shadow-lg: 0 15px 35px rgba(0, 0, 0, 0.15);
            --transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1);
            --border-radius: 12px;
            --primary-gradient: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%);
            --sidebar-gradient: linear-gradient(180deg, var(--primary-color) 0%, var(--primary-dark) 100%);
            --success-gradient: linear-gradient(135deg, var(--accent-color) 0%, #2e7d32 100%);
            --warning-gradient: linear-gradient(135deg, var(--warning-color) 0%, #f57c00 100%);
            --danger-gradient: linear-gradient(135deg, var(--danger-color) 0%, #c62828 100%);
            --info-gradient: linear-gradient(135deg, var(--info-color) 0%, #0d6efd 100%);
            --purple-gradient: linear-gradient(135deg, var(--purple-color) 0%, #4c3391 100%);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            background: #f5f7fa;
            color: var(--text-dark);
            line-height: 1.6;
            overflow-x: hidden;
        }

        /* Layout Principal */
        .dashboard-container {
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar */
        .sidebar {
            width: var(--sidebar-width);
            background: var(--sidebar-gradient);
            color: white;
            transition: var(--transition);
            position: fixed;
            height: 100vh;
            z-index: 1000;
            box-shadow: var(--shadow-lg);
        }

        .sidebar.collapsed {
            width: var(--sidebar-collapsed);
        }

        .sidebar-header {
            padding: 25px 20px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .sidebar-header .logo {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .sidebar-header .logo i {
            font-size: 2rem;
            color: white;
        }

        .sidebar-header .logo-text {
            font-size: 1.5rem;
            font-weight: 700;
            white-space: nowrap;
            overflow: hidden;
        }

        .sidebar.collapsed .logo-text {
            display: none;
        }

        .sidebar-menu {
            padding: 20px 0;
        }

        .menu-section {
            margin-bottom: 25px;
        }

        .menu-title {
            padding: 0 20px 10px;
            font-size: 0.8rem;
            text-transform: uppercase;
            opacity: 0.7;
            font-weight: 600;
            white-space: nowrap;
            overflow: hidden;
        }

        .sidebar.collapsed .menu-title {
            display: none;
        }

        .menu-item {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 15px 20px;
            color: rgba(255, 255, 255, 0.8);
            text-decoration: none;
            transition: var(--transition);
            border-left: 3px solid transparent;
            white-space: nowrap;
            overflow: hidden;
        }

        .menu-item:hover, .menu-item.active {
            background: rgba(255, 255, 255, 0.1);
            color: white;
            border-left-color: white;
        }

        .menu-item i {
            font-size: 1.2rem;
            width: 24px;
            text-align: center;
        }

        .menu-item span {
            font-weight: 500;
        }

        .sidebar.collapsed .menu-item span {
            display: none;
        }

        .menu-badge {
            background: var(--accent-color);
            color: white;
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 0.7rem;
            font-weight: 600;
            margin-left: auto;
        }

        .sidebar.collapsed .menu-badge {
            display: none;
        }

        /* Conteúdo Principal */
        .main-content {
            flex: 1;
            margin-left: var(--sidebar-width);
            transition: var(--transition);
        }

        .main-content.expanded {
            margin-left: var(--sidebar-collapsed);
        }

        /* Header */
        .header {
            background: white;
            height: var(--header-height);
            box-shadow: var(--shadow-sm);
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 30px;
            position: sticky;
            top: 0;
            z-index: 999;
        }

        .header-left {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .toggle-sidebar {
            background: none;
            border: none;
            color: var(--text-medium);
            font-size: 1.2rem;
            cursor: pointer;
            padding: 10px;
            border-radius: 8px;
            transition: var(--transition);
        }

        .toggle-sidebar:hover {
            background: var(--secondary-color);
            color: var(--primary-color);
        }

        .search-box {
            position: relative;
            width: 400px;
        }

        .search-box input {
            width: 100%;
            padding: 12px 45px 12px 20px;
            border: 2px solid #e6e8f0;
            border-radius: 25px;
            font-size: 0.9rem;
            transition: var(--transition);
            background: #fafbfc;
        }

        .search-box input:focus {
            border-color: var(--primary-color);
            background: white;
            outline: none;
            box-shadow: 0 0 0 3px rgba(26, 115, 232, 0.1);
        }

        .search-box i {
            position: absolute;
            right: 20px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-medium);
        }

        .header-right {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .header-action {
            background: none;
            border: none;
            color: var(--text-medium);
            font-size: 1.2rem;
            cursor: pointer;
            padding: 10px;
            border-radius: 8px;
            transition: var(--transition);
            position: relative;
        }

        .header-action:hover {
            background: var(--secondary-color);
            color: var(--primary-color);
        }

        .notification-badge {
            position: absolute;
            top: 5px;
            right: 5px;
            background: var(--danger-color);
            color: white;
            font-size: 0.7rem;
            padding: 2px 6px;
            border-radius: 10px;
            min-width: 18px;
            text-align: center;
        }

        .user-menu {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 8px 15px;
            border-radius: 25px;
            cursor: pointer;
            transition: var(--transition);
        }

        .user-menu:hover {
            background: var(--secondary-color);
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: var(--primary-gradient);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 1.1rem;
        }

        .user-avatar img {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            object-fit: cover;
        }

        .user-info {
            display: flex;
            flex-direction: column;
        }

        .user-name {
            font-weight: 600;
            font-size: 0.9rem;
        }

        .user-role {
            font-size: 0.8rem;
            color: var(--text-medium);
        }

        /* Conteúdo da Página */
        .page-content {
            padding: 30px;
        }

        .page-header {
            margin-bottom: 30px;
        }

        .page-title {
            font-size: 2rem;
            font-weight: 700;
            color: var(--text-dark);
            margin-bottom: 10px;
        }

        .page-subtitle {
            color: var(--text-medium);
            font-size: 1.1rem;
        }

        /* Cards de Estatísticas */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 25px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 25px;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow-sm);
            transition: var(--transition);
            border-left: 4px solid var(--primary-color);
            position: relative;
            overflow: hidden;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-md);
        }

        .stat-card.warning {
            border-left-color: var(--warning-color);
        }

        .stat-card.danger {
            border-left-color: var(--danger-color);
        }

        .stat-card.success {
            border-left-color: var(--accent-color);
        }

        .stat-card.info {
            border-left-color: var(--info-color);
        }

        .stat-card.purple {
            border-left-color: var(--purple-color);
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 100%;
            height: 100%;
            background: linear-gradient(45deg, transparent, rgba(255,255,255,0.1), transparent);
            transform: rotate(45deg);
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
            margin-bottom: 20px;
            background: var(--primary-gradient);
        }

        .stat-card.warning .stat-icon {
            background: var(--warning-gradient);
        }

        .stat-card.danger .stat-icon {
            background: var(--danger-gradient);
        }

        .stat-card.success .stat-icon {
            background: var(--success-gradient);
        }

        .stat-card.info .stat-icon {
            background: var(--info-gradient);
        }

        .stat-card.purple .stat-icon {
            background: var(--purple-gradient);
        }

        .stat-content {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
        }

        .stat-info h3 {
            font-size: 0.9rem;
            color: var(--text-medium);
            margin-bottom: 8px;
            text-transform: uppercase;
            font-weight: 600;
        }

        .stat-value {
            font-size: 2.2rem;
            font-weight: 700;
            color: var(--text-dark);
            line-height: 1;
        }

        .stat-change {
            display: flex;
            align-items: center;
            gap: 5px;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .stat-change.positive {
            color: var(--accent-color);
        }

        .stat-change.negative {
            color: var(--danger-color);
        }

        /* Grid de Conteúdo */
        .content-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 30px;
        }

        @media (max-width: 1200px) {
            .content-grid {
                grid-template-columns: 1fr;
            }
        }

        /* Cards de Conteúdo */
        .content-card {
            background: white;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow-sm);
            overflow: hidden;
            transition: var(--transition);
        }

        .content-card:hover {
            box-shadow: var(--shadow-md);
        }

        .card-header {
            padding: 20px 25px;
            border-bottom: 1px solid #e6e8f0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .card-title {
            font-size: 1.2rem;
            font-weight: 600;
            color: var(--text-dark);
        }

        .card-actions {
            display: flex;
            gap: 10px;
        }

        .card-action {
            background: none;
            border: none;
            color: var(--text-medium);
            cursor: pointer;
            padding: 5px;
            border-radius: 5px;
            transition: var(--transition);
        }

        .card-action:hover {
            color: var(--primary-color);
            background: var(--secondary-color);
        }

        .card-body {
            padding: 25px;
        }

        /* Tabelas */
        .data-table {
            width: 100%;
            border-collapse: collapse;
        }

        .data-table th {
            background: var(--secondary-color);
            padding: 15px;
            text-align: left;
            font-weight: 600;
            color: var(--text-dark);
            border-bottom: 1px solid #e6e8f0;
        }

        .data-table td {
            padding: 15px;
            border-bottom: 1px solid #e6e8f0;
            color: var(--text-medium);
        }

        .data-table tr:last-child td {
            border-bottom: none;
        }

        .data-table tr:hover td {
            background: #f8f9fa;
        }

        .status-badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
        }

        .status-badge.success {
            background: rgba(52, 168, 83, 0.1);
            color: var(--accent-color);
        }

        .status-badge.warning {
            background: rgba(251, 188, 5, 0.1);
            color: var(--warning-color);
        }

        .status-badge.danger {
            background: rgba(234, 67, 53, 0.1);
            color: var(--danger-color);
        }

        .status-badge.info {
            background: rgba(23, 162, 184, 0.1);
            color: var(--info-color);
        }

        /* Gráficos */
        .chart-container {
            position: relative;
            height: 300px;
            width: 100%;
        }

        /* Listas */
        .alert-list {
            list-style: none;
        }

        .alert-item {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 15px 0;
            border-bottom: 1px solid #e6e8f0;
        }

        .alert-item:last-child {
            border-bottom: none;
        }

        .alert-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1rem;
        }

        .alert-icon.warning {
            background: var(--warning-color);
        }

        .alert-icon.danger {
            background: var(--danger-color);
        }

        .alert-icon.info {
            background: var(--info-color);
        }

        .alert-content {
            flex: 1;
        }

        .alert-title {
            font-weight: 600;
            color: var(--text-dark);
            margin-bottom: 5px;
        }

        .alert-description {
            font-size: 0.9rem;
            color: var(--text-medium);
        }

        .alert-time {
            font-size: 0.8rem;
            color: var(--text-medium);
            white-space: nowrap;
        }

        /* Quick Actions */
        .quick-actions {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
            margin-top: 20px;
        }

        .quick-action {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 15px;
            background: var(--secondary-color);
            border: none;
            border-radius: 10px;
            cursor: pointer;
            transition: var(--transition);
            text-decoration: none;
            color: var(--text-dark);
        }

        .quick-action:hover {
            background: var(--primary-color);
            color: white;
            transform: translateY(-2px);
        }

        .quick-action i {
            font-size: 1.2rem;
        }

        /* Progress Bar */
        .progress-container {
            margin: 15px 0;
        }

        .progress-label {
            display: flex;
            justify-content: space-between;
            margin-bottom: 5px;
            font-size: 0.9rem;
            color: var(--text-medium);
        }

        .progress-bar {
            height: 8px;
            background: #e6e8f0;
            border-radius: 4px;
            overflow: hidden;
        }

        .progress-fill {
            height: 100%;
            background: var(--primary-gradient);
            border-radius: 4px;
            transition: width 0.3s ease;
        }

        /* Performance Cards */
        .performance-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-top: 15px;
        }

        .performance-card {
            background: white;
            padding: 15px;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow-sm);
            text-align: center;
            transition: var(--transition);
        }

        .performance-card:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }

        .performance-value {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--primary-color);
            margin-bottom: 5px;
        }

        .performance-label {
            font-size: 0.8rem;
            color: var(--text-medium);
            text-transform: uppercase;
        }

        /* Loading */
        .loading-spinner {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 2px solid transparent;
            border-top: 2px solid var(--primary-color);
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        /* Responsividade */
        @media (max-width: 1024px) {
            .sidebar {
                transform: translateX(-100%);
            }
            
            .sidebar.mobile-open {
                transform: translateX(0);
            }
            
            .main-content {
                margin-left: 0;
            }
            
            .search-box {
                width: 300px;
            }
        }

        @media (max-width: 768px) {
            .header {
                padding: 0 15px;
            }
            
            .search-box {
                width: 200px;
            }
            
            .user-info {
                display: none;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .page-content {
                padding: 20px;
            }
            
            .quick-actions {
                grid-template-columns: 1fr;
            }
            
            .performance-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 480px) {
            .search-box {
                display: none;
            }
            
            .header-right {
                gap: 10px;
            }
            
            .performance-grid {
                grid-template-columns: 1fr;
            }
        }

        /* Animações */
        .animate-fade-in {
            animation: fadeIn 0.6s ease-out;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Dark Mode */
        @media (prefers-color-scheme: dark) {
            body {
                background: #121212;
                color: #e8eaed;
            }
            
            .header,
            .content-card,
            .stat-card,
            .performance-card {
                background: #1e1e1e;
                color: #e8eaed;
            }
            
            .stat-value {
                color: #e8eaed;
            }
            
            .data-table th {
                background: #2d2e33;
                color: #e8eaed;
            }
            
            .data-table td {
                color: #9aa0a6;
                border-color: #3c4043;
            }
            
            .data-table tr:hover td {
                background: #2d2e33;
            }
            
            .search-box input {
                background: #2d2e33;
                border-color: #3c4043;
                color: #e8eaed;
            }
            
            .quick-action {
                background: #2d2e33;
                color: #e8eaed;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <!-- Sidebar -->
        <nav class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <div class="logo">
                    <i class="fas fa-warehouse"></i>
                    <span class="logo-text">StockPro</span>
                </div>
            </div>

            <div class="sidebar-menu">
                <div class="menu-section">
                    <div class="menu-title">Principal</div>
                    <a href="dashboard_supervisor.php" class="menu-item active">
                        <i class="fas fa-home"></i>
                        <span>Dashboard</span>
                    </a>
                    <a href="produtos.php" class="menu-item">
                        <i class="fas fa-boxes"></i>
                        <span>Produtos</span>
                        <span class="menu-badge"><?php echo $produtos_total; ?></span>
                    </a>
                    <a href="estoque.php" class="menu-item">
                        <i class="fas fa-warehouse"></i>
                        <span>Estoque</span>
                    </a>
                </div>

                <div class="menu-section">
                    <div class="menu-title">Operações</div>
                    <a href="entrada.php" class="menu-item">
                        <i class="fas fa-arrow-down"></i>
                        <span>Entrada</span>
                    </a>
                    <a href="saida.php" class="menu-item">
                        <i class="fas fa-arrow-up"></i>
                        <span>Saída</span>
                    </a>
                    <a href="movimentacoes.php" class="menu-item">
                        <i class="fas fa-exchange-alt"></i>
                        <span>Movimentações</span>
                        <span class="menu-badge"><?php echo $movimentacoes_hoje; ?></span>
                    </a>
                </div>

                <div class="menu-section">
                    <div class="menu-title">Relatórios</div>
                    <a href="relatorios.php" class="menu-item">
                        <i class="fas fa-chart-bar"></i>
                        <span>Relatórios</span>
                    </a>
                    <a href="alertas.php" class="menu-item">
                        <i class="fas fa-bell"></i>
                        <span>Alertas</span>
                        <?php if ($produtos_baixo > 0): ?>
                            <span class="menu-badge"><?php echo $produtos_baixo; ?></span>
                        <?php endif; ?>
                    </a>
                </div>

                <?php if (in_array($_SESSION['cargo'], ['supervisor', 'gerente'])): ?>
                <div class="menu-section">
                    <div class="menu-title">Supervisão</div>
                    <a href="equipe.php" class="menu-item">
                        <i class="fas fa-users"></i>
                        <span>Equipe</span>
                        <span class="menu-badge"><?php echo $total_funcionarios; ?></span>
                    </a>
                    <a href="auditoria.php" class="menu-item">
                        <i class="fas fa-clipboard-check"></i>
                        <span>Auditoria</span>
                    </a>
                    <a href="vendas.php" class="menu-item">
                        <i class="fas fa-shopping-cart"></i>
                        <span>Vendas</span>
                    </a>
                    <?php if ($_SESSION['cargo'] === 'gerente'): ?>
                    <a href="financeiro.php" class="menu-item">
                        <i class="fas fa-chart-line"></i>
                        <span>Financeiro</span>
                    </a>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </div>
        </nav>

        <!-- Conteúdo Principal -->
        <main class="main-content" id="mainContent">
            <!-- Header -->
            <header class="header">
                <div class="header-left">
                    <button class="toggle-sidebar" id="toggleSidebar">
                        <i class="fas fa-bars"></i>
                    </button>
                    <div class="search-box">
                        <input type="text" placeholder="Pesquisar produtos, relatórios...">
                        <i class="fas fa-search"></i>
                    </div>
                </div>

                <div class="header-right">
                    <button class="header-action" id="notificationsBtn">
                        <i class="fas fa-bell"></i>
                        <?php if (count($alertas_sistema) > 0): ?>
                            <span class="notification-badge"><?php echo count($alertas_sistema); ?></span>
                        <?php endif; ?>
                    </button>
                    <button class="header-action">
                        <i class="fas fa-cog"></i>
                    </button>
                    
                    <div class="user-menu" id="userMenu">
                        <div class="user-avatar">
                            <?php if ($usuario['foto_perfil']): ?>
                                <img src="uploads/profiles/<?php echo $usuario['foto_perfil']; ?>" alt="Avatar">
                            <?php else: ?>
                                <?php echo strtoupper(substr($usuario['nome'], 0, 1)); ?>
                            <?php endif; ?>
                        </div>
                        <div class="user-info">
                            <div class="user-name"><?php echo htmlspecialchars($usuario['nome']); ?></div>
                            <div class="user-role"><?php echo ucfirst($usuario['cargo']); ?></div>
                        </div>
                        <i class="fas fa-chevron-down"></i>
                    </div>
                </div>
            </header>

            <!-- Conteúdo da Página -->
            <div class="page-content">
                <div class="page-header">
                    <h1 class="page-title">Dashboard Supervisor</h1>
                    <p class="page-subtitle">Bem-vindo de volta, <?php echo htmlspecialchars($usuario['nome']); ?>! Aqui está o resumo completo do seu estoque e equipe.</p>
                </div>

                <!-- Cards de Estatísticas -->
                <div class="stats-grid">
                    <div class="stat-card animate-fade-in">
                        <div class="stat-icon">
                            <i class="fas fa-boxes"></i>
                        </div>
                        <div class="stat-content">
                            <div class="stat-info">
                                <h3>Total de Produtos</h3>
                                <div class="stat-value"><?php echo $produtos_total; ?></div>
                                <div class="stat-change positive">
                                    <i class="fas fa-arrow-up"></i>
                                    <span>+5% desde ontem</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="stat-card warning animate-fade-in" style="animation-delay: 0.1s;">
                        <div class="stat-icon">
                            <i class="fas fa-exclamation-triangle"></i>
                        </div>
                        <div class="stat-content">
                            <div class="stat-info">
                                <h3>Estoque Baixo</h3>
                                <div class="stat-value"><?php echo $produtos_baixo; ?></div>
                                <div class="stat-change negative">
                                    <i class="fas fa-arrow-up"></i>
                                    <span>+2 desde ontem</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="stat-card success animate-fade-in" style="animation-delay: 0.2s;">
                        <div class="stat-icon">
                            <i class="fas fa-exchange-alt"></i>
                        </div>
                        <div class="stat-content">
                            <div class="stat-info">
                                <h3>Movimentações Hoje</h3>
                                <div class="stat-value"><?php echo $movimentacoes_hoje; ?></div>
                                <div class="stat-change positive">
                                    <i class="fas fa-arrow-up"></i>
                                    <span>+12% desde ontem</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="stat-card info animate-fade-in" style="animation-delay: 0.3s;">
                        <div class="stat-icon">
                            <i class="fas fa-dollar-sign"></i>
                        </div>
                        <div class="stat-content">
                            <div class="stat-info">
                                <h3>Valor do Estoque</h3>
                                <div class="stat-value">R$ <?php echo number_format($valor_estoque, 2, ',', '.'); ?></div>
                                <div class="stat-change positive">
                                    <i class="fas fa-arrow-up"></i>
                                    <span>+3.5% desde ontem</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <?php if (in_array($_SESSION['cargo'], ['supervisor', 'gerente'])): ?>
                    <div class="stat-card purple animate-fade-in" style="animation-delay: 0.4s;">
                        <div class="stat-icon">
                            <i class="fas fa-shopping-cart"></i>
                        </div>
                        <div class="stat-content">
                            <div class="stat-info">
                                <h3>Vendas do Mês</h3>
                                <div class="stat-value">R$ <?php echo number_format($vendas_mes, 2, ',', '.'); ?></div>
                                <div class="stat-change positive">
                                    <i class="fas fa-arrow-up"></i>
                                    <span><?php echo number_format($progresso_meta, 1); ?>% da meta</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="stat-card animate-fade-in" style="animation-delay: 0.5s;">
                        <div class="stat-icon">
                            <i class="fas fa-users"></i>
                        </div>
                        <div class="stat-content">
                            <div class="stat-info">
                                <h3>Equipe Ativa</h3>
                                <div class="stat-value"><?php echo $total_funcionarios; ?></div>
                                <div class="stat-change positive">
                                    <i class="fas fa-arrow-up"></i>
                                    <span>Todos presentes</span>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Grid de Conteúdo -->
                <div class="content-grid">
                    <!-- Coluna Principal -->
                    <div class="content-column">
                        <!-- Gráfico de Movimentações -->
                        <div class="content-card animate-fade-in">
                            <div class="card-header">
                                <h3 class="card-title">Movimentações da Semana</h3>
                                <div class="card-actions">
                                    <button class="card-action">
                                        <i class="fas fa-sync-alt"></i>
                                    </button>
                                    <button class="card-action">
                                        <i class="fas fa-expand"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="card-body">
                                <div class="chart-container">
                                    <canvas id="movementChart"></canvas>
                                </div>
                            </div>
                        </div>

                        <!-- Últimas Movimentações -->
                        <div class="content-card animate-fade-in" style="animation-delay: 0.1s;">
                            <div class="card-header">
                                <h3 class="card-title">Últimas Movimentações</h3>
                                <a href="movimentacoes.php" class="card-action">
                                    Ver todas
                                </a>
                            </div>
                            <div class="card-body">
                                <table class="data-table">
                                    <thead>
                                        <tr>
                                            <th>Produto</th>
                                            <th>Tipo</th>
                                            <th>Quantidade</th>
                                            <th>Motivo</th>
                                            <th>Usuário</th>
                                            <th>Data</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($ultimas_movimentacoes as $movimentacao): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($movimentacao['produto_nome']); ?></td>
                                            <td>
                                                <span class="status-badge <?php echo $movimentacao['tipo'] === 'entrada' ? 'success' : 'danger'; ?>">
                                                    <?php echo ucfirst($movimentacao['tipo']); ?>
                                                </span>
                                            </td>
                                            <td><?php echo $movimentacao['quantidade']; ?></td>
                                            <td>
                                                <span class="status-badge info">
                                                    <?php echo ucfirst($movimentacao['motivo']); ?>
                                                </span>
                                            </td>
                                            <td><?php echo htmlspecialchars($movimentacao['usuario_nome']); ?></td>
                                            <td><?php echo date('d/m H:i', strtotime($movimentacao['data_movimentacao'])); ?></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <?php if (in_array($_SESSION['cargo'], ['supervisor', 'gerente']) && !empty($desempenho_equipe)): ?>
                        <!-- Desempenho da Equipe -->
                        <div class="content-card animate-fade-in" style="animation-delay: 0.2s;">
                            <div class="card-header">
                                <h3 class="card-title">Desempenho da Equipe (7 dias)</h3>
                                <a href="equipe.php" class="card-action">
                                    Ver detalhes
                                </a>
                            </div>
                            <div class="card-body">
                                <div class="performance-grid">
                                    <?php foreach ($desempenho_equipe as $membro): ?>
                                    <div class="performance-card">
                                        <div class="performance-value"><?php echo $membro['total_movimentacoes']; ?></div>
                                        <div class="performance-label"><?php echo htmlspecialchars($membro['nome']); ?></div>
                                        <div style="font-size: 0.7rem; color: var(--text-medium); margin-top: 5px;">
                                            E: <?php echo $membro['entradas']; ?> | S: <?php echo $membro['saidas']; ?>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>

                    <!-- Sidebar Direita -->
                    <div class="sidebar-column">
                        <!-- Alertas de Estoque -->
                        <div class="content-card animate-fade-in" style="animation-delay: 0.3s;">
                            <div class="card-header">
                                <h3 class="card-title">Alertas do Sistema</h3>
                                <span class="menu-badge"><?php echo count($alertas_sistema); ?></span>
                            </div>
                            <div class="card-body">
                                <ul class="alert-list">
                                    <?php if (empty($alertas_sistema) && empty($produtos_alerta)): ?>
                                        <li class="alert-item">
                                            <div class="alert-content">
                                                <div class="alert-title">Nenhum alerta</div>
                                                <div class="alert-description">Todos os sistemas estão funcionando normalmente</div>
                                            </div>
                                        </li>
                                    <?php else: ?>
                                        <?php foreach ($alertas_sistema as $alerta): ?>
                                        <li class="alert-item">
                                            <div class="alert-icon <?php echo $alerta['tipo'] === 'estoque_baixo' ? 'warning' : 'danger'; ?>">
                                                <i class="fas fa-exclamation"></i>
                                            </div>
                                            <div class="alert-content">
                                                <div class="alert-title"><?php echo htmlspecialchars($alerta['produto_nome'] ?? 'Sistema'); ?></div>
                                                <div class="alert-description">
                                                    <?php echo htmlspecialchars($alerta['mensagem']); ?>
                                                </div>
                                            </div>
                                            <div class="alert-time"><?php echo date('H:i', strtotime($alerta['data_alerta'])); ?></div>
                                        </li>
                                        <?php endforeach; ?>
                                        
                                        <?php foreach ($produtos_alerta as $produto): ?>
                                        <li class="alert-item">
                                            <div class="alert-icon danger">
                                                <i class="fas fa-box"></i>
                                            </div>
                                            <div class="alert-content">
                                                <div class="alert-title"><?php echo htmlspecialchars($produto['nome']); ?></div>
                                                <div class="alert-description">
                                                    Estoque: <?php echo $produto['estoque_atual']; ?> | 
                                                    Mínimo: <?php echo $produto['estoque_minimo']; ?>
                                                    <?php if (isset($produto['categoria'])): ?>
                                                    <br><small>Categoria: <?php echo htmlspecialchars($produto['categoria']); ?></small>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                            <div class="alert-time">Agora</div>
                                        </li>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </ul>
                            </div>
                        </div>

                        <?php if (in_array($_SESSION['cargo'], ['supervisor', 'gerente'])): ?>
                        <!-- Meta de Vendas -->
                        <div class="content-card animate-fade-in" style="animation-delay: 0.4s;">
                            <div class="card-header">
                                <h3 class="card-title">Meta de Vendas Mensal</h3>
                            </div>
                            <div class="card-body">
                                <div class="progress-container">
                                    <div class="progress-label">
                                        <span>Progresso</span>
                                        <span><?php echo number_format($progresso_meta, 1); ?>%</span>
                                    </div>
                                    <div class="progress-bar">
                                        <div class="progress-fill" style="width: <?php echo $progresso_meta; ?>%"></div>
                                    </div>
                                </div>
                                <div style="text-align: center; margin-top: 15px;">
                                    <div style="font-size: 1.5rem; font-weight: bold; color: var(--primary-color);">
                                        R$ <?php echo number_format($vendas_mes, 2, ',', '.'); ?>
                                    </div>
                                    <div style="font-size: 0.9rem; color: var(--text-medium);">
                                        de R$ <?php echo number_format($meta_vendas_mensal, 2, ',', '.'); ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>

                        <!-- Categorias Mais Movimentadas -->
                        <div class="content-card animate-fade-in" style="animation-delay: 0.5s;">
                            <div class="card-header">
                                <h3 class="card-title">Categorias em Alta</h3>
                            </div>
                            <div class="card-body">
                                <div class="chart-container">
                                    <canvas id="categoriesChart"></canvas>
                                </div>
                            </div>
                        </div>

                        <!-- Ações Rápidas -->
                        <div class="content-card animate-fade-in" style="animation-delay: 0.6s;">
                            <div class="card-header">
                                <h3 class="card-title">Ações Rápidas</h3>
                            </div>
                            <div class="card-body">
                                <div class="quick-actions">
                                    <a href="entrada.php" class="quick-action">
                                        <i class="fas fa-arrow-down"></i>
                                        <span>Nova Entrada</span>
                                    </a>
                                    <a href="saida.php" class="quick-action">
                                        <i class="fas fa-arrow-up"></i>
                                        <span>Nova Saída</span>
                                    </a>
                                    <a href="produtos.php" class="quick-action">
                                        <i class="fas fa-plus"></i>
                                        <span>Novo Produto</span>
                                    </a>
                                    <a href="relatorios.php" class="quick-action">
                                        <i class="fas fa-chart-bar"></i>
                                        <span>Gerar Relatório</span>
                                    </a>
                                    <?php if (in_array($_SESSION['cargo'], ['supervisor', 'gerente'])): ?>
                                    <a href="equipe.php" class="quick-action">
                                        <i class="fas fa-users"></i>
                                        <span>Gerenciar Equipe</span>
                                    </a>
                                    <a href="vendas.php" class="quick-action">
                                        <i class="fas fa-shopping-cart"></i>
                                        <span>Relatório Vendas</span>
                                    </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script>
        class DashboardManager {
            constructor() {
                this.sidebarCollapsed = false;
                this.init();
            }

            init() {
                this.setupEventListeners();
                this.setupCharts();
                this.loadRealTimeData();
            }

            setupEventListeners() {
                // Toggle sidebar
                document.getElementById('toggleSidebar').addEventListener('click', () => {
                    this.toggleSidebar();
                });

                // User menu
                document.getElementById('userMenu').addEventListener('click', () => {
                    this.toggleUserMenu();
                });

                // Notifications
                document.getElementById('notificationsBtn').addEventListener('click', () => {
                    this.showNotifications();
                });

                // Search functionality
                const searchInput = document.querySelector('.search-box input');
                searchInput.addEventListener('input', (e) => {
                    this.handleSearch(e.target.value);
                });

                // Keyboard shortcuts
                document.addEventListener('keydown', (e) => {
                    if (e.ctrlKey || e.metaKey) {
                        switch(e.key) {
                            case 'k':
                                e.preventDefault();
                                searchInput.focus();
                                break;
                            case 'b':
                                e.preventDefault();
                                this.toggleSidebar();
                                break;
                            case 'r':
                                e.preventDefault();
                                this.refreshData();
                                break;
                        }
                    }
                    
                    // Atalhos específicos para supervisor/gerente
                    if (e.key === 'F1') {
                        e.preventDefault();
                        this.showKeyboardShortcuts();
                    }
                });
            }

            toggleSidebar() {
                const sidebar = document.getElementById('sidebar');
                const mainContent = document.getElementById('mainContent');
                
                this.sidebarCollapsed = !this.sidebarCollapsed;
                
                sidebar.classList.toggle('collapsed', this.sidebarCollapsed);
                mainContent.classList.toggle('expanded', this.sidebarCollapsed);
                
                // Salvar preferência no localStorage
                localStorage.setItem('sidebarCollapsed', this.sidebarCollapsed);
            }

            toggleUserMenu() {
                // Implementar dropdown do usuário
                this.showNotification('Menu do usuário em desenvolvimento', 'info');
            }

            showNotifications() {
                // Implementar modal de notificações
                this.showNotification('Sistema de notificações em desenvolvimento', 'info');
            }

            handleSearch(query) {
                if (query.length > 2) {
                    // Implementar busca em tempo real
                    console.log('Buscando:', query);
                    this.showNotification(`Buscando por: ${query}`, 'info');
                }
            }

            showKeyboardShortcuts() {
                const shortcuts = `
                    <strong>Atalhos do Teclado:</strong><br>
                    Ctrl+K - Buscar<br>
                    Ctrl+B - Alternar sidebar<br>
                    Ctrl+R - Atualizar dados<br>
                    F1 - Mostrar esta ajuda
                `;
                this.showNotification(shortcuts, 'info', 5000);
            }

            showNotification(message, type = 'info', duration = 3000) {
                // Criar elemento de notificação
                const notification = document.createElement('div');
                notification.className = `notification ${type}`;
                notification.style.cssText = `
                    position: fixed;
                    top: 20px;
                    right: 20px;
                    background: ${this.getNotificationColor(type)};
                    color: white;
                    padding: 15px 20px;
                    border-radius: 8px;
                    box-shadow: 0 5px 15px rgba(0,0,0,0.2);
                    z-index: 10000;
                    max-width: 400px;
                    animation: slideInRight 0.3s ease-out;
                `;
                notification.innerHTML = message;

                document.body.appendChild(notification);

                // Remover após o tempo especificado
                setTimeout(() => {
                    notification.style.animation = 'slideOutRight 0.3s ease-in';
                    setTimeout(() => {
                        if (notification.parentNode) {
                            notification.remove();
                        }
                    }, 300);
                }, duration);
            }

            getNotificationColor(type) {
                const colors = {
                    'info': '#17a2b8',
                    'success': '#28a745',
                    'warning': '#ffc107',
                    'error': '#dc3545'
                };
                return colors[type] || colors.info;
            }

            setupCharts() {
                this.setupMovementChart();
                this.setupCategoriesChart();
                this.setupSalesChart();
            }

            setupMovementChart() {
                const ctx = document.getElementById('movementChart').getContext('2d');
                this.movementChart = new Chart(ctx, {
                    type: 'line',
                    data: {
                        labels: ['Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb', 'Dom'],
                        datasets: [
                            {
                                label: 'Entradas',
                                data: [12, 19, 8, 15, 22, 18, 25],
                                borderColor: '#34a853',
                                backgroundColor: 'rgba(52, 168, 83, 0.1)',
                                tension: 0.4,
                                fill: true
                            },
                            {
                                label: 'Saídas',
                                data: [8, 12, 6, 10, 15, 12, 18],
                                borderColor: '#ea4335',
                                backgroundColor: 'rgba(234, 67, 53, 0.1)',
                                tension: 0.4,
                                fill: true
                            }
                        ]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                position: 'top',
                            },
                            tooltip: {
                                mode: 'index',
                                intersect: false
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                grid: {
                                    drawBorder: false
                                }
                            },
                            x: {
                                grid: {
                                    display: false
                                }
                            }
                        }
                    }
                });
            }

            setupCategoriesChart() {
                const ctx = document.getElementById('categoriesChart').getContext('2d');
                const categoryData = <?php echo json_encode(array_column($categorias_ativas, 'total_movimentacoes')); ?>;
                const categoryLabels = <?php echo json_encode(array_column($categorias_ativas, 'nome')); ?>;

                this.categoriesChart = new Chart(ctx, {
                    type: 'doughnut',
                    data: {
                        labels: categoryLabels.length > 0 ? categoryLabels : ['Sem dados'],
                        datasets: [{
                            data: categoryData.length > 0 ? categoryData : [1],
                            backgroundColor: [
                                '#1a73e8',
                                '#34a853',
                                '#fbbc05',
                                '#ea4335',
                                '#4285f4',
                                '#6f42c1'
                            ],
                            borderWidth: 0
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                position: 'bottom'
                            }
                        },
                        cutout: '70%'
                    }
                });
            }

            setupSalesChart() {
                // Gráfico de vendas dos últimos 7 dias
                const salesData = <?php echo json_encode($vendas_ultimos_7_dias); ?>;
                console.log('Dados de vendas:', salesData); // Para debug
            }

            async loadRealTimeData() {
                // Simular atualização de dados em tempo real
                setInterval(() => {
                    this.updateStats();
                }, 30000); // Atualizar a cada 30 segundos
            }

            async refreshData() {
                try {
                    this.showNotification('Atualizando dados...', 'info');
                    
                    // Simular requisição AJAX
                    setTimeout(() => {
                        this.updateStats();
                        this.showNotification('Dados atualizados com sucesso!', 'success');
                    }, 1000);
                } catch (error) {
                    this.showNotification('Erro ao atualizar dados', 'error');
                    console.error('Erro ao atualizar dados:', error);
                }
            }

            updateStats() {
                // Simular atualização de estatísticas
                const movementData = this.movementChart.data.datasets[0].data;
                const newValue = Math.floor(Math.random() * 10) + 15;
                movementData.push(newValue);
                movementData.shift();
                this.movementChart.update('none');

                // Atualizar badges de notificação
                const notificationBadge = document.querySelector('.notification-badge');
                if (notificationBadge) {
                    const currentCount = parseInt(notificationBadge.textContent);
                    notificationBadge.textContent = currentCount + 1;
                }
            }
        }

        // Inicializar dashboard quando o DOM estiver carregado
        document.addEventListener('DOMContentLoaded', () => {
            new DashboardManager();
            
            // Restaurar estado da sidebar
            const savedState = localStorage.getItem('sidebarCollapsed');
            if (savedState === 'true') {
                document.getElementById('toggleSidebar').click();
            }

            // Adicionar estilos CSS para animações de notificação
            const style = document.createElement('style');
            style.textContent = `
                @keyframes slideInRight {
                    from {
                        transform: translateX(100%);
                        opacity: 0;
                    }
                    to {
                        transform: translateX(0);
                        opacity: 1;
                    }
                }
                
                @keyframes slideOutRight {
                    from {
                        transform: translateX(0);
                        opacity: 1;
                    }
                    to {
                        transform: translateX(100%);
                        opacity: 0;
                    }
                }
            `;
            document.head.appendChild(style);
        });

        // Adicionar animações de entrada
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };

        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.style.animationPlayState = 'running';
                }
            });
        }, observerOptions);

        // Observar elementos para animação
        document.addEventListener('DOMContentLoaded', () => {
            const animatedElements = document.querySelectorAll('.animate-fade-in');
            animatedElements.forEach(el => {
                observer.observe(el);
            });
        });

        // Sistema de atualização em tempo real para supervisor/gerente
        class RealTimeUpdater {
            constructor() {
                this.isSupervisor = <?php echo in_array($_SESSION['cargo'], ['supervisor', 'gerente']) ? 'true' : 'false'; ?>;
                if (this.isSupervisor) {
                    this.init();
                }
            }

            init() {
                this.startRealTimeUpdates();
                this.setupRealTimeListeners();
            }

            startRealTimeUpdates() {
                // Atualizar dados críticos a cada 60 segundos
                setInterval(() => {
                    this.fetchRealTimeData();
                }, 60000);
            }

            async fetchRealTimeData() {
                try {
                    // Simular requisição AJAX para dados em tempo real
                    const response = await fetch('ajax/real_time_data.php?type=supervisor');
                    const data = await response.json();
                    
                    if (data.success) {
                        this.updateRealTimeWidgets(data);
                    }
                } catch (error) {
                    console.error('Erro ao buscar dados em tempo real:', error);
                }
            }

            updateRealTimeWidgets(data) {
                // Atualizar contadores em tempo real
                if (data.movimentacoes_hoje) {
                    const element = document.querySelector('[data-realtime="movimentacoes"]');
                    if (element) {
                        element.textContent = data.movimentacoes_hoje;
                    }
                }

                if (data.alertas_novos) {
                    const badge = document.querySelector('.notification-badge');
                    if (badge) {
                        badge.textContent = data.alertas_novos;
                    }
                }
            }

            setupRealTimeListeners() {
                // WebSocket ou Server-Sent Events para atualizações em tempo real
                this.setupWebSocket();
            }

            setupWebSocket() {
                // Implementação básica de WebSocket (simulada)
                console.log('WebSocket conectado para atualizações em tempo real');
                
                // Simular notificações em tempo real
                setInterval(() => {
                    this.simulateRealTimeNotification();
                }, 120000); // A cada 2 minutos
            }

            simulateRealTimeNotification() {
                const notifications = [
                    'Nova movimentação registrada',
                    'Produto com estoque crítico',
                    'Relatório mensal gerado',
                    'Backup do sistema concluído'
                ];
                
                const randomNotification = notifications[Math.floor(Math.random() * notifications.length)];
                
                // Criar notificação toast
                this.showRealTimeNotification(randomNotification);
            }

            showRealTimeNotification(message) {
                const dashboard = new DashboardManager();
                dashboard.showNotification(`🔔 ${message}`, 'info', 5000);
            }
        }

        // Inicializar atualizador em tempo real
        document.addEventListener('DOMContentLoaded', () => {
            new RealTimeUpdater();
        });
    </script>
</body>
</html>