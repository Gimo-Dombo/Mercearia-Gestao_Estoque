<?php
session_start();
include 'db.php';

// Inicializar sessão se não existir
if (!isset($_SESSION['usuario_id'])) {
    // Para desenvolvimento - remover em produção
    $_SESSION['usuario_id'] = 2; // ID do usuário caixa
    $_SESSION['nome'] = 'Caixa Principal';
    $_SESSION['is_caixa'] = true;
    $_SESSION['caixa_id'] = 1; // ID do caixa principal
}

// Verificar permissões do usuário
$is_admin = $_SESSION['is_admin'] ?? false;
$is_caixa = $_SESSION['is_caixa'] ?? true;
$user_name = $_SESSION['nome'] ?? 'Operador de Caixa';
$caixa_id = $_SESSION['caixa_id'] ?? null;
$usuario_id = $_SESSION['usuario_id'] ?? 0;

// Verificar se o caixa está aberto
$caixa_aberto = false;
$saldo_caixa = 0;
$caixa_info = null;

if ($caixa_id) {
    $query = "SELECT c.*, u.nome as operador 
              FROM caixas c 
              JOIN usuarios u ON c.usuario_id = u.id 
              WHERE c.id = ? AND c.status = 'aberto'";
    
    $stmt = $mysqli->prepare($query);
    $stmt->bind_param("i", $caixa_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $caixa_aberto = true;
        $caixa_info = $result->fetch_assoc();
        $saldo_caixa = $caixa_info['saldo_atual'];
    }
    $stmt->close();
}

// Obter estatísticas para os cards
$total_produtos = 0;
$total_vendas_hoje = 0;
$total_valor_hoje = 0;
$produtos_baixo_estoque = 0;
$vendas_pendentes = 0;
$clientes_cadastrados = 0;
$valor_em_aberto = 0;

// Total de produtos ativos
$query = "SELECT COUNT(*) as total FROM produtos WHERE ativo = TRUE";
$result = $mysqli->query($query);
if ($result) {
    $row = $result->fetch_assoc();
    $total_produtos = $row['total'];
}

// Vendas do dia atual
$hoje = date('Y-m-d');
$query = "SELECT COUNT(*) as total_vendas, SUM(total) as total_valor 
          FROM vendas 
          WHERE DATE(data_venda) = ? 
          AND usuario_id = ?";
$stmt = $mysqli->prepare($query);
$stmt->bind_param("si", $hoje, $usuario_id);
$stmt->execute();
$result = $stmt->get_result();
if ($result) {
    $row = $result->fetch_assoc();
    $total_vendas_hoje = $row['total_vendas'] ?? 0;
    $total_valor_hoje = $row['total_valor'] ?? 0;
}
$stmt->close();

// Produtos com baixo estoque
$query = "SELECT COUNT(*) as total FROM produtos 
          WHERE quantidade_estoque <= estoque_minimo 
          AND estoque_minimo > 0 
          AND ativo = TRUE";
$result = $mysqli->query($query);
if ($result) {
    $row = $result->fetch_assoc();
    $produtos_baixo_estoque = $row['total'];
}

// Vendas pendentes (não finalizadas)
$query = "SELECT COUNT(DISTINCT sessao_id) as total 
          FROM vendas_temp 
          WHERE usuario_id = ?";
$stmt = $mysqli->prepare($query);
$stmt->bind_param("i", $usuario_id);
$stmt->execute();
$result = $stmt->get_result();
if ($result) {
    $row = $result->fetch_assoc();
    $vendas_pendentes = $row['total'] ?? 0;
}
$stmt->close();

// Total de clientes
$query = "SELECT COUNT(*) as total FROM clientes WHERE ativo = TRUE";
$result = $mysqli->query($query);
if ($result) {
    $row = $result->fetch_assoc();
    $clientes_cadastrados = $row['total'];
}

// Valor em aberto (fiado)
$query = "SELECT SUM(total) as total FROM vendas 
          WHERE status_pagamento = 'pendente' 
          AND status != 'cancelada'";
$result = $mysqli->query($query);
if ($result) {
    $row = $result->fetch_assoc();
    $valor_em_aberto = $row['total'] ? $row['total'] : 0;
}

// Métodos de pagamento disponíveis
$metodos_pagamento = [];
$query = "SELECT id, nome, taxa, tipo FROM metodos_pagamento WHERE ativo = TRUE ORDER BY nome";
$result = $mysqli->query($query);
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $metodos_pagamento[] = $row;
    }
}

// Últimas vendas do usuário
$ultimas_vendas = [];
$query = "SELECT v.id, v.codigo, v.data_venda, v.total, v.status_pagamento, 
                 c.nome as cliente, u.nome as vendedor
          FROM vendas v 
          LEFT JOIN clientes c ON v.cliente_id = c.id
          JOIN usuarios u ON v.usuario_id = u.id
          WHERE v.usuario_id = ?
          ORDER BY v.data_venda DESC 
          LIMIT 6";
$stmt = $mysqli->prepare($query);
$stmt->bind_param("i", $usuario_id);
$stmt->execute();
$result = $stmt->get_result();
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $ultimas_vendas[] = $row;
    }
}
$stmt->close();

// Produtos mais vendidos
$produtos_vendidos = [];
$query = "SELECT p.nome, p.preco_venda, p.quantidade_estoque, p.tipo_quantidade,
                 SUM(iv.quantidade) as total_vendido,
                 SUM(iv.subtotal) as total_arrecadado
          FROM itens_venda iv
          JOIN produtos p ON iv.produto_id = p.id
          JOIN vendas v ON iv.venda_id = v.id
          WHERE v.data_venda >= DATE_SUB(NOW(), INTERVAL 7 DAY)
          AND v.status = 'concluida'
          GROUP BY p.id, p.nome, p.preco_venda, p.quantidade_estoque, p.tipo_quantidade
          ORDER BY total_vendido DESC
          LIMIT 8";
$result = $mysqli->query($query);
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $produtos_vendidos[] = $row;
    }
}

// Alertas do sistema
$alertas = [];

// Verificar caixa fechado
if (!$caixa_aberto) {
    $alertas[] = [
        'tipo' => 'danger',
        'mensagem' => 'Caixa não está aberto',
        'icone' => 'cash-register',
        'link' => 'abrir_caixa.php',
        'acao' => 'Abrir Caixa'
    ];
}

// Verificar produtos com estoque crítico
if ($produtos_baixo_estoque > 0) {
    $alertas[] = [
        'tipo' => 'warning',
        'mensagem' => "$produtos_baixo_estoque produto(s) com estoque crítico",
        'icone' => 'exclamation-triangle',
        'link' => 'estoque_baixo.php',
        'acao' => 'Ver Estoque'
    ];
}

// Verificar vendas pendentes
if ($vendas_pendentes > 0) {
    $alertas[] = [
        'tipo' => 'info',
        'mensagem' => "$vendas_pendentes venda(s) em andamento",
        'icone' => 'shopping-cart',
        'link' => 'vendas_pendentes.php',
        'acao' => 'Continuar Vendas'
    ];
}

// Verificar valor em aberto
if ($valor_em_aberto > 0) {
    $alertas[] = [
        'tipo' => 'secondary',
        'mensagem' => "MZN " . number_format($valor_em_aberto, 2, ',', '.') . " em vendas pendentes",
        'icone' => 'clock',
        'link' => 'vendas_pendentes.php',
        'acao' => 'Ver Pendentes'
    ];
}

// Obter produtos para busca rápida
$produtos_rapidos = [];
$query = "SELECT id, nome, preco_venda, quantidade_estoque, tipo_quantidade, codigo_barras
          FROM produtos 
          WHERE ativo = TRUE 
          ORDER BY nome 
          LIMIT 20";
$result = $mysqli->query($query);
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $produtos_rapidos[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Caixa - Dashboard</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&display=swap">
    <style>
        :root {
            --primary-color: #1a73e8;
            --primary-light: #e8f0fe;
            --secondary-color: #34a853;
            --warning-color: #f9ab00;
            --danger-color: #ea4335;
            --info-color: #17a2b8;
            --dark-color: #202124;
            --light-color: #f8f9fa;
            --gray-color: #5f6368;
            --border-radius: 12px;
            --card-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
            --hover-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Roboto', sans-serif;
        }

        body {
            background-color: #f5f7fa;
            color: var(--dark-color);
            line-height: 1.6;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px;
        }

        .header-info {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            flex-wrap: wrap;
            gap: 15px;
        }

        .welcome-section {
            flex: 1;
            padding: 16px;
            background: white;
            border-radius: var(--border-radius);
            box-shadow: var(--card-shadow);
            min-width: 300px;
        }

        .welcome-section h1 {
            font-size: 24px;
            font-weight: 500;
            margin-bottom: 4px;
            color: var(--dark-color);
        }

        .welcome-section p {
            color: var(--gray-color);
            font-size: 14px;
        }

        .caixa-status {
            background: white;
            padding: 16px;
            border-radius: var(--border-radius);
            box-shadow: var(--card-shadow);
            min-width: 250px;
            border-left: 4px solid var(--primary-color);
        }

        .caixa-status.aberto {
            border-left-color: var(--secondary-color);
        }

        .caixa-status.fechado {
            border-left-color: var(--danger-color);
        }

        .caixa-status h3 {
            font-size: 16px;
            font-weight: 500;
            margin-bottom: 8px;
        }

        .caixa-status .saldo {
            font-size: 24px;
            font-weight: 600;
            color: var(--secondary-color);
        }

        .caixa-status .status {
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 500;
        }

        .status.aberto {
            background: #e6f4ea;
            color: var(--secondary-color);
        }

        .status.fechado {
            background: #fde8e8;
            color: var(--danger-color);
        }

        /* Alertas */
        .alertas-section {
            margin-bottom: 24px;
        }

        .alertas-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 16px;
        }

        .alerta {
            display: flex;
            align-items: center;
            padding: 16px;
            border-radius: var(--border-radius);
            box-shadow: var(--card-shadow);
            text-decoration: none;
            transition: all 0.3s ease;
            border-left: 4px solid;
        }

        .alerta:hover {
            transform: translateY(-2px);
            box-shadow: var(--hover-shadow);
        }

        .alerta.warning {
            background-color: #fff8e6;
            border-left-color: var(--warning-color);
            color: #856404;
        }

        .alerta.danger {
            background-color: #fde8e8;
            border-left-color: var(--danger-color);
            color: #721c24;
        }

        .alerta.info {
            background-color: #e6f3f7;
            border-left-color: var(--info-color);
            color: #0c5460;
        }

        .alerta.secondary {
            background-color: #f8f9fa;
            border-left-color: var(--gray-color);
            color: var(--dark-color);
        }

        .alerta-icon {
            font-size: 24px;
            margin-right: 16px;
            width: 40px;
            text-align: center;
        }

        .alerta-content {
            flex: 1;
        }

        .alerta-content h3 {
            font-size: 14px;
            font-weight: 500;
            margin-bottom: 4px;
        }

        .alerta-content p {
            font-size: 12px;
            opacity: 0.8;
        }

        .alerta-acao {
            margin-left: 12px;
            padding: 6px 12px;
            background: white;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 500;
            text-decoration: none;
        }

        /* Action Buttons */
        .action-buttons {
            margin-bottom: 24px;
        }

        .action-buttons h2 {
            font-size: 18px;
            font-weight: 500;
            margin-bottom: 16px;
            color: var(--dark-color);
        }

        .buttons-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 16px;
        }

        .btn {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 16px;
            border-radius: var(--border-radius);
            text-decoration: none;
            font-weight: 500;
            font-size: 14px;
            transition: all 0.3s ease;
            box-shadow: var(--card-shadow);
            border: none;
            cursor: pointer;
            text-align: center;
        }

        .btn-primary {
            background-color: var(--primary-color);
            color: white;
        }

        .btn-secondary {
            background-color: white;
            color: var(--primary-color);
            border: 1px solid #dadce0;
        }

        .btn-warning {
            background-color: var(--warning-color);
            color: white;
        }

        .btn-danger {
            background-color: var(--danger-color);
            color: white;
        }

        .btn-success {
            background-color: var(--secondary-color);
            color: white;
        }

        .btn-info {
            background-color: var(--info-color);
            color: white;
        }

        .btn-lg {
            padding: 20px;
            font-size: 16px;
            font-weight: 600;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: var(--hover-shadow);
        }

        .btn-icon {
            gap: 12px;
            flex-direction: column;
        }

        .btn-icon i {
            font-size: 24px;
        }

        .pulse {
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0% {
                box-shadow: 0 0 0 0 rgba(26, 115, 232, 0.4);
            }
            70% {
                box-shadow: 0 0 0 10px rgba(26, 115, 232, 0);
            }
            100% {
                box-shadow: 0 0 0 0 rgba(26, 115, 232, 0);
            }
        }

        /* Cards Container */
        .card-container {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 20px;
            margin-bottom: 24px;
        }

        .card {
            background: white;
            border-radius: var(--border-radius);
            padding: 20px;
            box-shadow: var(--card-shadow);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            display: flex;
            align-items: center;
            gap: 16px;
            position: relative;
        }

        .card:hover {
            transform: translateY(-5px);
            box-shadow: var(--hover-shadow);
        }

        .card-icon {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: white;
        }

        .card-icon.blue {
            background-color: var(--primary-color);
        }

        .card-icon.green {
            background-color: var(--secondary-color);
        }

        .card-icon.orange {
            background-color: var(--warning-color);
        }

        .card-icon.red {
            background-color: var(--danger-color);
        }

        .card-icon.purple {
            background-color: #9334e8;
        }

        .card-icon.teal {
            background-color: var(--info-color);
        }

        .card-content h3 {
            font-size: 14px;
            font-weight: 500;
            color: var(--gray-color);
            margin-bottom: 4px;
        }

        .card-content p {
            font-size: 24px;
            font-weight: 500;
            margin-bottom: 4px;
        }

        .card-content small {
            font-size: 12px;
            color: var(--gray-color);
        }

        /* Grid Container */
        .grid-container {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 24px;
            margin-bottom: 24px;
        }

        .grid-section {
            background: white;
            border-radius: var(--border-radius);
            padding: 20px;
            box-shadow: var(--card-shadow);
        }

        .grid-section h2 {
            font-size: 18px;
            font-weight: 500;
            margin-bottom: 16px;
            color: var(--dark-color);
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .grid-section h2 i {
            color: var(--primary-color);
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        table th, table td {
            padding: 12px 8px;
            text-align: left;
            border-bottom: 1px solid #e8eaed;
        }

        table th {
            font-weight: 500;
            color: var(--gray-color);
            font-size: 14px;
        }

        table td {
            font-size: 14px;
        }

        .status-badge {
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 500;
        }

        .status-pago {
            background-color: #e6f4ea;
            color: var(--secondary-color);
        }

        .status-pendente {
            background-color: #fef7e0;
            color: var(--warning-color);
        }

        .status-cancelado {
            background-color: #fde8e8;
            color: var(--danger-color);
        }

        .products-list {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .product-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px;
            border-radius: 8px;
            background: var(--primary-light);
            transition: all 0.3s ease;
        }

        .product-item:hover {
            background: #e1ebfb;
        }

        .product-info {
            flex: 1;
        }

        .product-name {
            font-weight: 500;
            font-size: 14px;
            margin-bottom: 4px;
        }

        .product-details {
            display: flex;
            gap: 12px;
            font-size: 12px;
            color: var(--gray-color);
        }

        .product-sales {
            text-align: right;
        }

        .sales-count {
            font-weight: 600;
            font-size: 16px;
            color: var(--primary-color);
        }

        .sales-value {
            font-size: 12px;
            color: var(--gray-color);
        }

        /* Métodos de Pagamento */
        .payment-methods {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
            gap: 12px;
            margin-top: 16px;
        }

        .payment-method {
            background: var(--primary-light);
            padding: 12px;
            border-radius: 8px;
            text-align: center;
            border: 2px solid transparent;
            transition: all 0.3s ease;
        }

        .payment-method:hover {
            border-color: var(--primary-color);
            transform: translateY(-2px);
        }

        .payment-method i {
            font-size: 20px;
            color: var(--primary-color);
            margin-bottom: 8px;
        }

        .payment-method .name {
            font-weight: 500;
            font-size: 12px;
            margin-bottom: 4px;
        }

        .payment-method .taxa {
            font-size: 11px;
            color: var(--gray-color);
        }

        /* Bottom Navigation for Mobile */
        .bottom-nav {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            background: white;
            display: flex;
            justify-content: space-around;
            padding: 12px 0;
            box-shadow: 0 -2px 10px rgba(0, 0, 0, 0.1);
            z-index: 1000;
            display: none;
        }

        .nav-item {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 4px;
            text-decoration: none;
            color: var(--gray-color);
            font-size: 12px;
        }

        .nav-item.active {
            color: var(--primary-color);
        }

        .nav-item i {
            font-size: 20px;
        }

        /* Quick Actions Bar */
        .quick-actions {
            position: fixed;
            right: 20px;
            top: 50%;
            transform: translateY(-50%);
            display: flex;
            flex-direction: column;
            gap: 10px;
            z-index: 1000;
        }

        .quick-action {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: var(--primary-color);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            box-shadow: var(--card-shadow);
            transition: all 0.3s ease;
            position: relative;
        }

        .quick-action:hover {
            transform: scale(1.1);
            box-shadow: var(--hover-shadow);
        }

        .quick-action .tooltip {
            position: absolute;
            right: 60px;
            background: var(--dark-color);
            color: white;
            padding: 8px 12px;
            border-radius: 6px;
            font-size: 12px;
            white-space: nowrap;
            opacity: 0;
            transition: opacity 0.3s ease;
            pointer-events: none;
        }

        .quick-action:hover .tooltip {
            opacity: 1;
        }

        /* Busca Rápida */
        .quick-search {
            position: fixed;
            top: 100px;
            left: 20px;
            background: white;
            border-radius: var(--border-radius);
            box-shadow: var(--hover-shadow);
            padding: 15px;
            width: 300px;
            z-index: 1000;
            display: none;
        }

        .quick-search.active {
            display: block;
            animation: slideIn 0.3s ease;
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .quick-search h3 {
            margin-bottom: 10px;
            font-size: 16px;
            color: var(--dark-color);
        }

        .quick-search input {
            width: 100%;
            padding: 10px;
            border: 1px solid #dadce0;
            border-radius: 8px;
            margin-bottom: 10px;
        }

        .quick-search-results {
            max-height: 300px;
            overflow-y: auto;
        }

        .quick-search-item {
            padding: 8px;
            border-bottom: 1px solid #eee;
            cursor: pointer;
            transition: background 0.2s;
        }

        .quick-search-item:hover {
            background: var(--primary-light);
        }

        /* Responsive Design */
        @media (max-width: 1024px) {
            .grid-container {
                grid-template-columns: 1fr;
            }
            
            .quick-actions {
                display: none;
            }
            
            .quick-search {
                position: static;
                width: 100%;
                margin-bottom: 20px;
            }
        }

        @media (max-width: 768px) {
            .container {
                padding: 16px;
            }
            
            .header-info {
                flex-direction: column;
            }
            
            .welcome-section, .caixa-status {
                width: 100%;
            }
            
            .card-container {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .buttons-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .alertas-grid {
                grid-template-columns: 1fr;
            }
            
            .bottom-nav {
                display: flex;
            }
            
            .quick-search {
                position: static;
                width: 100%;
            }
        }

        @media (max-width: 480px) {
            .card-container {
                grid-template-columns: 1fr;
            }
            
            .buttons-grid {
                grid-template-columns: 1fr;
            }
            
            .welcome-section h1 {
                font-size: 20px;
            }
            
            .card {
                padding: 16px;
            }
            
            .card-icon {
                width: 50px;
                height: 50px;
                font-size: 20px;
            }
            
            .card-content p {
                font-size: 20px;
            }
        }

        /* Animações */
        .fade-in {
            animation: fadeIn 0.5s ease;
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
    </style>
</head>
<body>
    <!-- Quick Actions Floating Bar -->
    <div class="quick-actions">
        <a href="processar_venda.php" class="quick-action pulse" title="Nova Venda" onclick="return iniciarNovaVenda()">
            <i class="fas fa-cash-register"></i>
            <div class="tooltip">Nova Venda</div>
        </a>
        <a href="#" class="quick-action" title="Buscar Produto" onclick="toggleQuickSearch(event)">
            <i class="fas fa-search"></i>
            <div class="tooltip">Buscar Produto</div>
        </a>
        <a href="vendas_rapidas.php" class="quick-action" title="Vendas Rápidas">
            <i class="fas fa-bolt"></i>
            <div class="tooltip">Vendas Rápidas</div>
        </a>
        <a href="fechar_caixa.php" class="quick-action" title="Fechar Caixa">
            <i class="fas fa-lock"></i>
            <div class="tooltip">Fechar Caixa</div>
        </a>
    </div>
    
    <!-- Busca Rápida -->
    <div class="quick-search" id="quickSearch">
        <h3><i class="fas fa-search"></i> Buscar Produto</h3>
        <input type="text" id="searchInput" placeholder="Digite nome ou código..." autocomplete="off">
        <div class="quick-search-results" id="searchResults">
            <?php foreach ($produtos_rapidos as $produto): ?>
                <div class="quick-search-item" 
                     onclick="adicionarAoCarrinho(<?= $produto['id'] ?>, '<?= htmlspecialchars($produto['nome']) ?>', <?= $produto['preco_venda'] ?>, 1)">
                    <strong><?= htmlspecialchars($produto['nome']) ?></strong><br>
                    <small>Estoque: <?= $produto['quantidade_estoque'] ?> <?= $produto['tipo_quantidade'] ?></small> • 
                    <small class="text-success">MZN <?= number_format($produto['preco_venda'], 2, ',', '.') ?></small>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    
    <div class="container">
        <!-- Header Information -->
        <div class="header-info">
            <div class="welcome-section">
                <h1>Sistema de Caixa</h1>
                <p>Bem-vindo, <?= htmlspecialchars($user_name) ?> • <?= date('d/m/Y H:i'); ?></p>
                <?php if ($caixa_info): ?>
                    <p><small>Caixa aberto por: <?= $caixa_info['operador'] ?> às <?= date('H:i', strtotime($caixa_info['data_abertura'])) ?></small></p>
                <?php endif; ?>
            </div>
            
            <div class="caixa-status <?= $caixa_aberto ? 'aberto' : 'fechado' ?>">
                <h3>Status do Caixa</h3>
                <div class="saldo">MZN <?= number_format($saldo_caixa, 2, ',', '.'); ?></div>
                <div class="status <?= $caixa_aberto ? 'aberto' : 'fechado' ?>">
                    <?= $caixa_aberto ? '● ABERTO' : '● FECHADO' ?>
                </div>
            </div>
        </div>
        
        <!-- Alertas do Sistema -->
        <?php if (!empty($alertas)): ?>
        <div class="alertas-section">
            <h2>Alertas do Sistema</h2>
            <div class="alertas-grid">
                <?php foreach ($alertas as $alerta): ?>
                <a href="<?= $alerta['link']; ?>" class="alerta <?= $alerta['tipo']; ?>">
                    <div class="alerta-icon">
                        <i class="fas fa-<?= $alerta['icone']; ?>"></i>
                    </div>
                    <div class="alerta-content">
                        <h3><?= $alerta['mensagem']; ?></h3>
                        <p><?= $alerta['acao']; ?></p>
                    </div>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Ações Principais do Caixa -->
        <div class="action-buttons">
            <h2>Ações do Caixa</h2>
            <div class="buttons-grid">
                <a href="processar_venda.php" class="btn btn-primary btn-icon btn-lg pulse" onclick="return iniciarNovaVenda()">
                    <i class="fas fa-cash-register"></i>
                    <span>Nova Venda</span>
                </a>
                
                <a href="vendas_rapidas.php" class="btn btn-success btn-icon btn-lg">
                    <i class="fas fa-bolt"></i>
                    <span>Venda Rápida</span>
                </a>
                
                <a href="#" class="btn btn-info btn-icon" onclick="toggleQuickSearch(event)">
                    <i class="fas fa-search"></i>
                    <span>Buscar Produto</span>
                </a>
                
                <a href="vendas_pendentes.php" class="btn btn-warning btn-icon">
                    <i class="fas fa-shopping-cart"></i>
                    <span>Vendas Pendentes</span>
                </a>
                
                <?php if ($caixa_aberto): ?>
                <a href="fechar_caixa.php" class="btn btn-danger btn-icon">
                    <i class="fas fa-lock"></i>
                    <span>Fechar Caixa</span>
                </a>
                <?php else: ?>
                <a href="abrir_caixa.php" class="btn btn-success btn-icon">
                    <i class="fas fa-lock-open"></i>
                    <span>Abrir Caixa</span>
                </a>
                <?php endif; ?>
                
                <a href="relatorio_vendas.php" class="btn btn-secondary btn-icon">
                    <i class="fas fa-chart-bar"></i>
                    <span>Relatórios</span>
                </a>
                
                <a href="clientes.php" class="btn btn-secondary btn-icon">
                    <i class="fas fa-users"></i>
                    <span>Clientes</span>
                </a>
                
                <a href="configuracoes.php" class="btn btn-secondary btn-icon">
                    <i class="fas fa-cog"></i>
                    <span>Configurações</span>
                </a>
            </div>
        </div>
        
        <!-- Cards de Estatísticas -->
        <div class="card-container">
            <div class="card">
                <div class="card-icon blue">
                    <i class="fas fa-boxes"></i>
                </div>
                <div class="card-content">
                    <h3>Produtos Ativos</h3>
                    <p><?= $total_produtos; ?></p>
                    <small>Disponíveis para venda</small>
                </div>
            </div>
            
            <div class="card">
                <div class="card-icon green">
                    <i class="fas fa-shopping-cart"></i>
                </div>
                <div class="card-content">
                    <h3>Vendas Hoje</h3>
                    <p><?= $total_vendas_hoje; ?></p>
                    <small>Realizadas por você</small>
                </div>
            </div>
            
            <div class="card">
                <div class="card-icon orange">
                    <i class="fas fa-money-bill-wave"></i>
                </div>
                <div class="card-content">
                    <h3>Valor Hoje</h3>
                    <p>MZN <?= number_format($total_valor_hoje, 2, ',', '.'); ?></p>
                    <small>Total vendido hoje</small>
                </div>
            </div>
            
            <div class="card">
                <div class="card-icon red">
                    <i class="fas fa-exclamation-triangle"></i>
                </div>
                <div class="card-content">
                    <h3>Estoque Crítico</h3>
                    <p><?= $produtos_baixo_estoque; ?></p>
                    <small>Produtos com estoque baixo</small>
                </div>
            </div>
        </div>
        
        <!-- Grid de Informações -->
        <div class="grid-container">
            <!-- Últimas Vendas -->
            <div class="grid-section">
                <h2><i class="fas fa-history"></i> Últimas Vendas</h2>
                <table>
                    <thead>
                        <tr>
                            <th>Código</th>
                            <th>Cliente</th>
                            <th>Valor</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($ultimas_vendas as $venda): ?>
                        <tr>
                            <td>#<?= $venda['codigo']; ?></td>
                            <td><?= $venda['cliente'] ?: 'Consumidor Final'; ?></td>
                            <td>MZN <?= number_format($venda['total'], 2, ',', '.'); ?></td>
                            <td>
                                <span class="status-badge status-<?= strtolower($venda['status_pagamento']); ?>">
                                    <?= $venda['status_pagamento']; ?>
                                </span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Produtos Mais Vendidos -->
            <div class="grid-section">
                <h2><i class="fas fa-fire"></i> Produtos Mais Vendidos</h2>
                <div class="products-list">
                    <?php foreach ($produtos_vendidos as $produto): ?>
                    <div class="product-item">
                        <div class="product-info">
                            <div class="product-name"><?= $produto['nome']; ?></div>
                            <div class="product-details">
                                <span>Estoque: <?= $produto['quantidade_estoque']; ?> <?= $produto['tipo_quantidade']; ?></span>
                                <span>MZN <?= number_format($produto['preco_venda'], 2, ',', '.'); ?></span>
                            </div>
                        </div>
                        <div class="product-sales">
                            <div class="sales-count"><?= $produto['total_vendido']; ?> un</div>
                            <div class="sales-value">MZN <?= number_format($produto['total_arrecadado'], 2, ',', '.'); ?></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        
        <!-- Métodos de Pagamento -->
        <div class="grid-section">
            <h2><i class="fas fa-credit-card"></i> Métodos de Pagamento Disponíveis</h2>
            <div class="payment-methods">
                <?php foreach ($metodos_pagamento as $metodo): ?>
                <div class="payment-method">
                    <i class="fas fa-<?php 
                        switch($metodo['tipo']) {
                            case 'dinheiro': echo 'money-bill'; break;
                            case 'cartao': echo 'credit-card'; break;
                            case 'pix': echo 'qrcode'; break;
                            case 'transferencia': echo 'exchange-alt'; break;
                            case 'cheque': echo 'file-invoice-dollar'; break;
                            case 'fiado': echo 'hand-holding-usd'; break;
                            default: echo 'wallet';
                        }
                    ?>"></i>
                    <div class="name"><?= $metodo['nome']; ?></div>
                    <?php if ($metodo['taxa'] > 0): ?>
                        <div class="taxa">Taxa: <?= number_format($metodo['taxa'], 2, ',', '.'); ?>%</div>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    
    <!-- Bottom Navigation for Mobile -->
    <div class="bottom-nav">
        <a href="dashboard.php" class="nav-item active">
            <i class="fas fa-home"></i>
            <span>Início</span>
        </a>
        <a href="#" class="nav-item" onclick="return iniciarNovaVenda()">
            <i class="fas fa-cash-register"></i>
            <span>Vender</span>
        </a>
        <a href="vendas.php" class="nav-item">
            <i class="fas fa-receipt"></i>
            <span>Vendas</span>
        </a>
        <a href="produtos.php" class="nav-item">
            <i class="fas fa-boxes"></i>
            <span>Produtos</span>
        </a>
        <a href="perfil.php" class="nav-item">
            <i class="fas fa-user"></i>
            <span>Perfil</span>
        </a>
    </div>
    
    <script>
        // Verificar caixa aberto para iniciar venda
        function iniciarNovaVenda() {
            <?php if (!$caixa_aberto): ?>
                alert('É necessário abrir o caixa antes de iniciar uma venda!');
                window.location.href = 'abrir_caixa.php';
                return false;
            <?php else: ?>
                // Gerar sessão para nova venda
                const sessaoId = 'sessao_' + Date.now() + '_' + Math.random().toString(36).substr(2, 9);
                localStorage.setItem('sessao_venda', sessaoId);
                localStorage.setItem('data_venda', new Date().toISOString());
                
                // Limpar carrinho anterior se existir
                localStorage.removeItem('carrinho_venda');
                
                // Redirecionar para página de venda
                window.location.href = 'processar_venda.php?nova_sessao=1&sessao=' + sessaoId;
                return false;
            <?php endif; ?>
        }
        
        // Busca rápida de produtos
        function toggleQuickSearch(e) {
            e.preventDefault();
            const searchDiv = document.getElementById('quickSearch');
            searchDiv.classList.toggle('active');
            
            if (searchDiv.classList.contains('active')) {
                document.getElementById('searchInput').focus();
            }
        }
        
        // Buscar produtos dinamicamente
        document.getElementById('searchInput').addEventListener('input', function(e) {
            const searchTerm = e.target.value.toLowerCase();
            const resultados = document.getElementById('searchResults');
            
            if (searchTerm.length < 2) {
                // Mostrar produtos padrão
                resultados.innerHTML = `<?php foreach ($produtos_rapidos as $produto): ?>
                    <div class="quick-search-item" 
                         onclick="adicionarAoCarrinho(<?= $produto['id'] ?>, '<?= htmlspecialchars(addslashes($produto['nome'])) ?>', <?= $produto['preco_venda'] ?>, 1)">
                        <strong><?= htmlspecialchars($produto['nome']) ?></strong><br>
                        <small>Estoque: <?= $produto['quantidade_estoque'] ?> <?= $produto['tipo_quantidade'] ?></small> • 
                        <small class="text-success">MZN <?= number_format($produto['preco_venda'], 2, ',', '.') ?></small>
                    </div>
                <?php endforeach; ?>`;
                return;
            }
            
            // Buscar produtos via AJAX
            fetch(`ajax/buscar_produtos.php?termo=${encodeURIComponent(searchTerm)}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        resultados.innerHTML = '';
                        data.produtos.forEach(produto => {
                            const item = document.createElement('div');
                            item.className = 'quick-search-item';
                            item.innerHTML = `
                                <strong>${produto.nome}</strong><br>
                                <small>Estoque: ${produto.quantidade_estoque} ${produto.tipo_quantidade}</small> • 
                                <small class="text-success">MZN ${parseFloat(produto.preco_venda).toLocaleString('pt-BR', {minimumFractionDigits: 2})}</small>
                            `;
                            item.onclick = function() {
                                adicionarAoCarrinho(produto.id, produto.nome, produto.preco_venda, 1);
                            };
                            resultados.appendChild(item);
                        });
                    }
                })
                .catch(error => {
                    console.error('Erro na busca:', error);
                });
        });
        
        // Adicionar produto ao carrinho via AJAX
        function adicionarAoCarrinho(produtoId, produtoNome, preco, quantidade) {
            // Verificar se há sessão ativa
            let sessaoId = localStorage.getItem('sessao_venda');
            if (!sessaoId) {
                // Criar nova sessão se não existir
                sessaoId = 'sessao_' + Date.now() + '_' + Math.random().toString(36).substr(2, 9);
                localStorage.setItem('sessao_venda', sessaoId);
            }
            
            // Adicionar ao carrinho via AJAX
            fetch('ajax/adicionar_carrinho.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `produto_id=${produtoId}&quantidade=${quantidade}&sessao_id=${sessaoId}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Fechar busca rápida
                    document.getElementById('quickSearch').classList.remove('active');
                    document.getElementById('searchInput').value = '';
                    
                    // Mostrar notificação
                    showNotification(`${produtoNome} adicionado ao carrinho!`, 'success');
                    
                    // Atualizar contador de itens no carrinho
                    atualizarContadorCarrinho();
                } else {
                    showNotification(data.message || 'Erro ao adicionar produto', 'error');
                }
            })
            .catch(error => {
                console.error('Erro:', error);
                showNotification('Erro de conexão', 'error');
            });
        }
        
        // Atualizar contador de itens no carrinho
        function atualizarContadorCarrinho() {
            const sessaoId = localStorage.getItem('sessao_venda');
            if (!sessaoId) return;
            
            fetch(`ajax/contar_itens_carrinho.php?sessao_id=${sessaoId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Atualizar badge no botão de venda
                        const botaoVenda = document.querySelector('.btn-primary span');
                        if (data.total_itens > 0) {
                            botaoVenda.innerHTML = `Nova Venda (${data.total_itens})`;
                        } else {
                            botaoVenda.innerHTML = 'Nova Venda';
                        }
                    }
                });
        }
        
        // Mostrar notificação
        function showNotification(message, type = 'info') {
            const notification = document.createElement('div');
            notification.style.cssText = `
                position: fixed;
                top: 20px;
                right: 20px;
                background: ${type === 'success' ? '#34a853' : type === 'error' ? '#ea4335' : '#1a73e8'};
                color: white;
                padding: 12px 20px;
                border-radius: 8px;
                box-shadow: 0 4px 12px rgba(0,0,0,0.15);
                z-index: 9999;
                animation: slideInRight 0.3s ease;
            `;
            notification.innerHTML = `
                <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'exclamation-circle' : 'info-circle'}"></i>
                ${message}
            `;
            document.body.appendChild(notification);
            
            setTimeout(() => {
                notification.style.animation = 'slideOutRight 0.3s ease';
                setTimeout(() => notification.remove(), 300);
            }, 3000);
        }
        
        // Animação de entrada
        document.addEventListener('DOMContentLoaded', function() {
            const cards = document.querySelectorAll('.card');
            cards.forEach((card, index) => {
                card.style.animationDelay = `${index * 0.1}s`;
                card.classList.add('fade-in');
            });
            
            // Verificar se há sessão ativa e atualizar contador
            const sessaoId = localStorage.getItem('sessao_venda');
            if (sessaoId) {
                atualizarContadorCarrinho();
            }
            
            // Atualizar status do caixa periodicamente
            setInterval(() => {
                fetch('ajax/verificar_caixa.php')
                    .then(response => response.json())
                    .then(data => {
                        if (data.aberto !== undefined) {
                            const statusElement = document.querySelector('.caixa-status');
                            const saldoElement = document.querySelector('.caixa-status .saldo');
                            const statusBadge = document.querySelector('.caixa-status .status');
                            
                            if (data.aberto) {
                                statusElement.classList.remove('fechado');
                                statusElement.classList.add('aberto');
                                statusBadge.textContent = '● ABERTO';
                                statusBadge.className = 'status aberto';
                            } else {
                                statusElement.classList.remove('aberto');
                                statusElement.classList.add('fechado');
                                statusBadge.textContent = '● FECHADO';
                                statusBadge.className = 'status fechado';
                            }
                            
                            if (data.saldo) {
                                saldoElement.textContent = 'MZN ' + parseFloat(data.saldo).toLocaleString('pt-BR', {minimumFractionDigits: 2});
                            }
                        }
                    });
            }, 30000);
        });
        
        // Atalhos de teclado
        document.addEventListener('keydown', function(e) {
            // Ctrl + N - Nova venda
            if (e.ctrlKey && e.key === 'n') {
                e.preventDefault();
                iniciarNovaVenda();
            }
            
            // Ctrl + F - Buscar produto
            if (e.ctrlKey && e.key === 'f') {
                e.preventDefault();
                toggleQuickSearch(e);
                document.getElementById('searchInput').focus();
            }
            
            // F1 - Ajuda
            if (e.key === 'F1') {
                e.preventDefault();
                abrirAjuda();
            }
            
            // Esc - Fechar busca rápida
            if (e.key === 'Escape') {
                document.getElementById('quickSearch').classList.remove('active');
            }
        });
        
        function abrirAjuda() {
            alert('Atalhos do Sistema:\n\n' +
                  'Ctrl + N - Nova Venda\n' +
                  'Ctrl + F - Buscar Produto\n' +
                  'F1 - Ajuda\n' +
                  'ESC - Fechar Busca\n\n' +
                  'Funcionalidades:\n' +
                  '• Sistema de caixa integrado\n' +
                  '• Controle de estoque em tempo real\n' +
                  '• Múltiplos métodos de pagamento\n' +
                  '• Gestão de clientes\n' +
                  '• Relatórios detalhados\n' +
                  '• Vendas com múltiplos itens\n' +
                  '• Carrinho de compras');
        }
        
        // Inicializar contador de itens no carrinho
        atualizarContadorCarrinho();
    </script>
</body>
</html>