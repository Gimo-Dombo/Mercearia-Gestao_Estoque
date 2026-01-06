<?php
session_start();
include 'db.php';

if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit();
}

// Configuração de timezone
date_default_timezone_set('Africa/Maputo');

// Filtros
$data_inicio = $_GET['data_inicio'] ?? date('Y-m-01');
$data_fim = $_GET['data_fim'] ?? date('Y-m-d');
$usuario_id = $_GET['usuario_id'] ?? '';
$categoria_id = $_GET['categoria_id'] ?? '';
$forma_pagamento = $_GET['forma_pagamento'] ?? '';
$cliente_id = $_GET['cliente_id'] ?? '';
$produto_id = $_GET['produto_id'] ?? '';
$tipo_relatorio = $_GET['tipo_relatorio'] ?? 'diario'; // diario, semanal, mensal, anual
$agrupar_por = $_GET['agrupar_por'] ?? 'dia'; // dia, semana, mes, vendedor, categoria

// Validação de datas
if ($data_inicio > $data_fim) {
    $data_inicio = $data_fim;
}

// Construir query base com filtros
$where_conditions = ["DATE(v.data_venda) BETWEEN ? AND ?", "v.status = 'concluida'"];
$params = [$data_inicio, $data_fim];
$param_types = "ss";

if ($usuario_id) {
    $where_conditions[] = "v.usuario_id = ?";
    $params[] = $usuario_id;
    $param_types .= "i";
}

if ($categoria_id) {
    $where_conditions[] = "v.id IN (SELECT venda_id FROM itens_venda iv 
                                  JOIN produtos p ON iv.produto_id = p.id 
                                  WHERE p.categoria_id = ?)";
    $params[] = $categoria_id;
    $param_types .= "i";
}

if ($forma_pagamento) {
    $where_conditions[] = "v.metodo_pagamento_id = ?";
    $params[] = $forma_pagamento;
    $param_types .= "i";
}

if ($cliente_id) {
    $where_conditions[] = "v.cliente_id = ?";
    $params[] = $cliente_id;
    $param_types .= "i";
}

if ($produto_id) {
    $where_conditions[] = "v.id IN (SELECT venda_id FROM itens_venda WHERE produto_id = ?)";
    $params[] = $produto_id;
    $param_types .= "i";
}

$where_clause = implode(" AND ", $where_conditions);

// Estatísticas gerais
$query = "SELECT 
            COUNT(*) as total_vendas,
            SUM(v.total) as total_valor,
            AVG(v.total) as media_venda,
            MAX(v.total) as maior_venda,
            MIN(v.total) as menor_venda,
            COUNT(DISTINCT v.cliente_id) as clientes_atendidos,
            COUNT(DISTINCT v.usuario_id) as vendedores_ativos,
            SUM(v.total) / COUNT(DISTINCT DATE(v.data_venda)) as media_diaria,
            SUM(CASE WHEN v.metodo_pagamento_id = (SELECT id FROM metodos_pagamento WHERE nome = 'Dinheiro') THEN v.total ELSE 0 END) as total_dinheiro,
            SUM(CASE WHEN v.metodo_pagamento_id = (SELECT id FROM metodos_pagamento WHERE nome = 'Cartão') THEN v.total ELSE 0 END) as total_cartao,
            SUM(CASE WHEN v.status_pagamento = 'pendente' THEN v.total ELSE 0 END) as total_pendente
          FROM vendas v
          WHERE $where_clause";

$stmt = $mysqli->prepare($query);
$stmt->bind_param($param_types, ...$params);
$stmt->execute();
$estatisticas = $stmt->get_result()->fetch_assoc();

// Vendas por período (baseado no agrupamento selecionado)
// CORREÇÃO AQUI: Separar corretamente as colunas do SELECT e GROUP BY
switch($agrupar_por) {
    case 'semana':
        $select_date = "DATE_FORMAT(MIN(v.data_venda), '%d/%m') as periodo";
        $group_by = "YEARWEEK(v.data_venda, 1)";
        break;
    case 'mes':
        $select_date = "DATE_FORMAT(v.data_venda, '%M %Y') as periodo";
        $group_by = "DATE_FORMAT(v.data_venda, '%Y-%m')";
        break;
    case 'vendedor':
        $select_date = "u.nome as periodo";
        $group_by = "v.usuario_id, u.nome";
        break;
    case 'categoria':
        $select_date = "c.nome as periodo";
        $group_by = "p.categoria_id, c.nome";
        break;
    default: // dia
        $select_date = "DATE_FORMAT(v.data_venda, '%d/%m') as periodo";
        $group_by = "DATE(v.data_venda)";
}

if ($agrupar_por == 'vendedor') {
    $query = "SELECT u.nome as periodo,
                     COUNT(*) as quantidade, 
                     SUM(v.total) as valor_total,
                     AVG(v.total) as ticket_medio,
                     COUNT(DISTINCT v.cliente_id) as clientes_unicos
              FROM vendas v
              JOIN usuarios u ON v.usuario_id = u.id
              WHERE $where_clause
              GROUP BY v.usuario_id, u.nome
              ORDER BY valor_total DESC";
} elseif ($agrupar_por == 'categoria') {
    $query = "SELECT c.nome as periodo,
                     COUNT(*) as quantidade, 
                     SUM(v.total) as valor_total,
                     AVG(v.total) as ticket_medio,
                     COUNT(DISTINCT v.id) as total_vendas
              FROM vendas v
              JOIN itens_venda iv ON v.id = iv.venda_id
              JOIN produtos p ON iv.produto_id = p.id
              JOIN categorias c ON p.categoria_id = c.id
              WHERE $where_clause
              GROUP BY p.categoria_id, c.nome
              ORDER BY valor_total DESC";
} else {
    // Para agrupamento por data (dia, semana, mês)
    $query = "SELECT $select_date,
                     COUNT(*) as quantidade, 
                     SUM(v.total) as valor_total,
                     AVG(v.total) as ticket_medio,
                     COUNT(DISTINCT v.cliente_id) as clientes_unicos
              FROM vendas v
              WHERE $where_clause
              GROUP BY $group_by
              ORDER BY MIN(v.data_venda) DESC
              LIMIT 30";
}

$stmt = $mysqli->prepare($query);
$stmt->bind_param($param_types, ...$params);
$stmt->execute();
$vendas_agrupadas = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Resto do código permanece igual...
// Produtos mais vendidos com margem de lucro
$query = "SELECT p.id, p.nome, p.codigo_barras, p.preco_compra, p.preco_venda,
                 SUM(iv.quantidade) as total_vendido,
                 SUM(iv.quantidade * iv.preco_unitario) as valor_total,
                 AVG(iv.preco_unitario) as preco_medio,
                 c.nome as categoria_nome,
                 (SUM(iv.quantidade * iv.preco_unitario) - SUM(iv.quantidade * p.preco_compra)) as lucro_total,
                 ((SUM(iv.quantidade * iv.preco_unitario) - SUM(iv.quantidade * p.preco_compra)) / NULLIF(SUM(iv.quantidade * p.preco_compra), 0) * 100) as margem_percentual
          FROM itens_venda iv
          JOIN produtos p ON iv.produto_id = p.id
          JOIN categorias c ON p.categoria_id = c.id
          JOIN vendas v ON iv.venda_id = v.id
          WHERE DATE(v.data_venda) BETWEEN ? AND ?
          GROUP BY p.id, p.nome, p.codigo_barras, p.preco_compra, p.preco_venda, c.nome
          ORDER BY valor_total DESC
          LIMIT 15";
$stmt = $mysqli->prepare($query);
$stmt->bind_param("ss", $data_inicio, $data_fim);
$stmt->execute();
$produtos_mais_vendidos = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Métodos de pagamento com detalhes
$query = "SELECT mp.nome as forma_pagamento, 
                 COUNT(*) as quantidade,
                 SUM(v.total) as valor_total,
                 AVG(v.total) as ticket_medio,
                 (SUM(v.total) / (SELECT SUM(total) FROM vendas WHERE DATE(data_venda) BETWEEN ? AND ? AND status = 'concluida')) * 100 as percentual
          FROM vendas v
          JOIN metodos_pagamento mp ON v.metodo_pagamento_id = mp.id
          WHERE DATE(v.data_venda) BETWEEN ? AND ? AND v.status = 'concluida'
          GROUP BY mp.id, mp.nome
          ORDER BY valor_total DESC";
$stmt = $mysqli->prepare($query);
$stmt->bind_param("ssss", $data_inicio, $data_fim, $data_inicio, $data_fim);
$stmt->execute();
$formas_pagamento = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Vendas por vendedor com detalhes
$query = "SELECT u.id, u.nome, u.email,
                 COUNT(*) as total_vendas,
                 SUM(v.total) as valor_total,
                 AVG(v.total) as ticket_medio,
                 COUNT(DISTINCT v.cliente_id) as clientes_unicos,
                 MIN(v.data_venda) as primeira_venda,
                 MAX(v.data_venda) as ultima_venda,
                 (SELECT COUNT(*) FROM vendas WHERE usuario_id = u.id AND DATE(data_venda) = CURDATE()) as vendas_hoje
          FROM vendas v
          JOIN usuarios u ON v.usuario_id = u.id
          WHERE DATE(v.data_venda) BETWEEN ? AND ? AND v.status = 'concluida'
          GROUP BY u.id, u.nome, u.email
          ORDER BY valor_total DESC";
$stmt = $mysqli->prepare($query);
$stmt->bind_param("ss", $data_inicio, $data_fim);
$stmt->execute();
$vendas_por_vendedor = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Vendas por hora do dia com análise de desempenho
$query = "SELECT HOUR(v.data_venda) as hora,
                 COUNT(*) as total_vendas,
                 SUM(v.total) as valor_total,
                 AVG(v.total) as ticket_medio,
                 COUNT(DISTINCT v.cliente_id) as clientes_unicos,
                 (COUNT(*) * 100.0 / (SELECT COUNT(*) FROM vendas WHERE DATE(data_venda) BETWEEN ? AND ? AND status = 'concluida')) as percentual_vendas
          FROM vendas v
          WHERE DATE(v.data_venda) BETWEEN ? AND ? AND v.status = 'concluida'
          GROUP BY HOUR(v.data_venda)
          ORDER BY hora";
$stmt = $mysqli->prepare($query);
$stmt->bind_param("ssss", $data_inicio, $data_fim, $data_inicio, $data_fim);
$stmt->execute();
$vendas_por_hora = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Categorias mais vendidas com análise de lucratividade
$query = "SELECT c.id, c.nome as categoria,
                 COUNT(DISTINCT v.id) as total_vendas,
                 SUM(iv.quantidade) as total_itens,
                 SUM(iv.quantidade * iv.preco_unitario) as valor_total,
                 (SUM(iv.quantidade * iv.preco_unitario) - SUM(iv.quantidade * p.preco_compra)) as lucro_total,
                 AVG(iv.preco_unitario) as preco_medio,
                 COUNT(DISTINCT p.id) as produtos_vendidos
          FROM categorias c
          JOIN produtos p ON c.id = p.categoria_id
          JOIN itens_venda iv ON p.id = iv.produto_id
          JOIN vendas v ON iv.venda_id = v.id
          WHERE DATE(v.data_venda) BETWEEN ? AND ? AND v.status = 'concluida'
          GROUP BY c.id, c.nome
          ORDER BY valor_total DESC
          LIMIT 10";
$stmt = $mysqli->prepare($query);
$stmt->bind_param("ss", $data_inicio, $data_fim);
$stmt->execute();
$categorias_mais_vendidas = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Clientes mais frequentes
$query = "SELECT c.id, c.nome, c.telefone, c.email,
                 COUNT(*) as total_compras,
                 SUM(v.total) as valor_total,
                 AVG(v.total) as ticket_medio,
                 MAX(v.data_venda) as ultima_compra,
                 DATEDIFF(CURDATE(), MAX(v.data_venda)) as dias_sem_comprar,
                 (SELECT COUNT(DISTINCT DATE(data_venda)) FROM vendas WHERE cliente_id = c.id) as dias_compra
          FROM clientes c
          JOIN vendas v ON c.id = v.cliente_id
          WHERE DATE(v.data_venda) BETWEEN ? AND ? AND v.status = 'concluida'
          GROUP BY c.id, c.nome, c.telefone, c.email
          ORDER BY valor_total DESC
          LIMIT 10";
$stmt = $mysqli->prepare($query);
$stmt->bind_param("ss", $data_inicio, $data_fim);
$stmt->execute();
$clientes_frequentes = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Análise de tendências (comparação com período anterior)
$periodo_anterior_inicio = date('Y-m-d', strtotime($data_inicio . ' -1 month'));
$periodo_anterior_fim = date('Y-m-d', strtotime($data_fim . ' -1 month'));

$query = "SELECT 
            COUNT(*) as total_vendas_anterior,
            SUM(total) as total_valor_anterior,
            AVG(total) as media_venda_anterior,
            COUNT(DISTINCT cliente_id) as clientes_anterior
          FROM vendas 
          WHERE DATE(data_venda) BETWEEN ? AND ? AND status = 'concluida'";
$stmt = $mysqli->prepare($query);
$stmt->bind_param("ss", $periodo_anterior_inicio, $periodo_anterior_fim);
$stmt->execute();
$periodo_anterior = $stmt->get_result()->fetch_assoc();

// Calcular variações
$variacoes = [];
if ($periodo_anterior['total_valor_anterior'] > 0) {
    $variacoes['faturamento'] = (($estatisticas['total_valor'] - $periodo_anterior['total_valor_anterior']) / $periodo_anterior['total_valor_anterior']) * 100;
    $variacoes['vendas'] = (($estatisticas['total_vendas'] - $periodo_anterior['total_vendas_anterior']) / $periodo_anterior['total_vendas_anterior']) * 100;
    $variacoes['clientes'] = (($estatisticas['clientes_atendidos'] - $periodo_anterior['clientes_anterior']) / $periodo_anterior['clientes_anterior']) * 100;
    $variacoes['ticket'] = (($estatisticas['media_venda'] - $periodo_anterior['media_venda_anterior']) / $periodo_anterior['media_venda_anterior']) * 100;
}

// Buscar dados para filtros
$usuarios = $mysqli->query("SELECT id, nome FROM usuarios WHERE ativo = TRUE ORDER BY nome")->fetch_all(MYSQLI_ASSOC);
$categorias = $mysqli->query("SELECT id, nome FROM categorias WHERE ativo = TRUE ORDER BY nome")->fetch_all(MYSQLI_ASSOC);
$formas_pagamento_list = $mysqli->query("SELECT id, nome FROM metodos_pagamento WHERE ativo = TRUE ORDER BY nome")->fetch_all(MYSQLI_ASSOC);
$clientes = $mysqli->query("SELECT id, nome FROM clientes WHERE ativo = TRUE ORDER BY nome")->fetch_all(MYSQLI_ASSOC);
$produtos = $mysqli->query("SELECT id, nome FROM produtos WHERE ativo = TRUE ORDER BY nome LIMIT 50")->fetch_all(MYSQLI_ASSOC);

// Preparar dados para gráficos
$chart_labels = [];
$chart_values = [];
$chart_tickets = [];
$chart_clientes = [];

foreach ($vendas_agrupadas as $venda) {
    $chart_labels[] = $venda['periodo'];
    $chart_values[] = $venda['valor_total'];
    $chart_tickets[] = $venda['ticket_medio'];
    $chart_clientes[] = $venda['clientes_unicos'] ?? 0;
}

$payment_labels = [];
$payment_values = [];
$payment_colors = [
    '#4CAF50', '#2196F3', '#FF9800', '#9C27B0', 
    '#F44336', '#00BCD4', '#8BC34A', '#FF5722'
];

foreach ($formas_pagamento as $index => $pagamento) {
    $payment_labels[] = $pagamento['forma_pagamento'];
    $payment_values[] = $pagamento['valor_total'];
}

$hour_labels = [];
$hour_values = [];
for ($i = 8; $i <= 20; $i++) {
    $hour_labels[] = sprintf('%02d:00', $i);
    $hour_values[$i] = 0;
}

foreach ($vendas_por_hora as $hora) {
    if ($hora['hora'] >= 8 && $hora['hora'] <= 20) {
        $hour_values[$hora['hora']] = $hora['valor_total'];
    }
}

$hour_values = array_values(array_slice($hour_values, 8, 13, true));
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard de Vendas - Sistema de Caixa</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chartjs-adapter-date-fns"></script>
    <script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2.0.0"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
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
            --purple-color: #9334e8;
            --teal-color: #14b8a6;
            --border-radius: 12px;
            --card-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
            --hover-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            --shadow-lg: 0 10px 25px rgba(0, 0, 0, 0.1);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', 'Roboto', system-ui, -apple-system, sans-serif;
        }

        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            color: var(--dark-color);
            line-height: 1.6;
            min-height: 100vh;
        }

        .container {
            max-width: 1600px;
            margin: 0 auto;
            padding: 20px;
        }

        /* Header */
        .report-header {
            background: linear-gradient(135deg, var(--primary-color) 0%, #0d47a1 100%);
            color: white;
            border-radius: var(--border-radius);
            padding: 25px 30px;
            margin-bottom: 25px;
            box-shadow: var(--shadow-lg);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 20px;
        }

        .header-content h1 {
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .periodo-info {
            font-size: 16px;
            opacity: 0.9;
            display: flex;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
        }

        .crescimento {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .crescimento.positivo {
            background: rgba(52, 168, 83, 0.2);
            color: var(--secondary-color);
            border: 1px solid rgba(52, 168, 83, 0.3);
        }

        .crescimento.negativo {
            background: rgba(234, 67, 53, 0.2);
            color: var(--danger-color);
            border: 1px solid rgba(234, 67, 53, 0.3);
        }

        .header-actions {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
        }

        .btn {
            padding: 12px 24px;
            border-radius: 8px;
            border: none;
            font-weight: 600;
            font-size: 14px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s ease;
            text-decoration: none;
        }

        .btn-primary {
            background: white;
            color: var(--primary-color);
        }

        .btn-primary:hover {
            background: #f8f9fa;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        }

        .btn-secondary {
            background: rgba(255, 255, 255, 0.1);
            color: white;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .btn-secondary:hover {
            background: rgba(255, 255, 255, 0.2);
            transform: translateY(-2px);
        }

        .btn-outline {
            background: transparent;
            color: white;
            border: 1px solid rgba(255, 255, 255, 0.3);
        }

        .btn-outline:hover {
            background: rgba(255, 255, 255, 0.1);
            border-color: white;
        }

        /* Filtros */
        .filters-panel {
            background: white;
            border-radius: var(--border-radius);
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: var(--card-shadow);
            display: none;
        }

        .filters-panel.active {
            display: block;
            animation: slideDown 0.3s ease;
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .advanced-filters h3 {
            margin-bottom: 20px;
            color: var(--dark-color);
            font-size: 18px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .filter-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }

        .filter-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .filter-group label {
            font-size: 14px;
            font-weight: 500;
            color: var(--gray-color);
        }

        .form-control {
            padding: 12px 15px;
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            font-size: 14px;
            transition: all 0.3s;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(26, 115, 232, 0.1);
        }

        .filter-actions {
            grid-column: 1 / -1;
            display: flex;
            gap: 12px;
            justify-content: flex-end;
            padding-top: 10px;
            border-top: 1px solid #e5e7eb;
        }

        /* Métricas */
        .metrics-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 20px;
            margin-bottom: 25px;
        }

        .metric-card {
            background: white;
            border-radius: var(--border-radius);
            padding: 25px;
            box-shadow: var(--card-shadow);
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 20px;
            position: relative;
            overflow: hidden;
        }

        .metric-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--hover-shadow);
        }

        .metric-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
        }

        .metric-card.primary::before {
            background: linear-gradient(135deg, var(--primary-color) 0%, #0d47a1 100%);
        }

        .metric-card.success::before {
            background: linear-gradient(135deg, var(--secondary-color) 0%, #1b5e20 100%);
        }

        .metric-card.warning::before {
            background: linear-gradient(135deg, var(--warning-color) 0%, #ff6f00 100%);
        }

        .metric-card.info::before {
            background: linear-gradient(135deg, var(--info-color) 0%, #006064 100%);
        }

        .metric-card.danger::before {
            background: linear-gradient(135deg, var(--danger-color) 0%, #b71c1c 100%);
        }

        .metric-icon {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: white;
            flex-shrink: 0;
        }

        .metric-card.primary .metric-icon {
            background: linear-gradient(135deg, var(--primary-color) 0%, #0d47a1 100%);
        }

        .metric-card.success .metric-icon {
            background: linear-gradient(135deg, var(--secondary-color) 0%, #1b5e20 100%);
        }

        .metric-card.warning .metric-icon {
            background: linear-gradient(135deg, var(--warning-color) 0%, #ff6f00 100%);
        }

        .metric-card.info .metric-icon {
            background: linear-gradient(135deg, var(--info-color) 0%, #006064 100%);
        }

        .metric-card.danger .metric-icon {
            background: linear-gradient(135deg, var(--danger-color) 0%, #b71c1c 100%);
        }

        .metric-content {
            flex: 1;
        }

        .metric-value {
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 4px;
        }

        .metric-label {
            font-size: 14px;
            color: var(--gray-color);
            margin-bottom: 8px;
        }

        .metric-trend {
            font-size: 12px;
            color: var(--gray-color);
            display: flex;
            align-items: center;
            gap: 6px;
        }

        /* Gráficos */
        .charts-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(500px, 1fr));
            gap: 25px;
            margin-bottom: 25px;
        }

        @media (max-width: 1200px) {
            .charts-grid {
                grid-template-columns: 1fr;
            }
        }

        .chart-card {
            background: white;
            border-radius: var(--border-radius);
            padding: 25px;
            box-shadow: var(--card-shadow);
        }

        .chart-card.large {
            grid-column: 1 / -1;
        }

        .chart-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            flex-wrap: wrap;
            gap: 15px;
        }

        .chart-header h3 {
            font-size: 18px;
            font-weight: 600;
            color: var(--dark-color);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .chart-actions {
            display: flex;
            gap: 8px;
        }

        .btn-chart {
            padding: 8px 16px;
            border: 1px solid #e5e7eb;
            background: white;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 500;
            color: var(--gray-color);
            cursor: pointer;
            transition: all 0.3s;
        }

        .btn-chart:hover {
            border-color: var(--primary-color);
            color: var(--primary-color);
        }

        .btn-chart.active {
            background: var(--primary-color);
            color: white;
            border-color: var(--primary-color);
        }

        .chart-container {
            position: relative;
            height: 300px;
            width: 100%;
        }

        /* Tabelas */
        .tables-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(600px, 1fr));
            gap: 25px;
            margin-bottom: 25px;
        }

        @media (max-width: 1300px) {
            .tables-grid {
                grid-template-columns: 1fr;
            }
        }

        .table-card {
            background: white;
            border-radius: var(--border-radius);
            box-shadow: var(--card-shadow);
            overflow: hidden;
        }

        .table-header {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            padding: 20px;
            border-bottom: 1px solid #e5e7eb;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .table-header h3 {
            font-size: 16px;
            font-weight: 600;
            color: var(--dark-color);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .badge {
            padding: 4px 12px;
            background: var(--primary-color);
            color: white;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600;
        }

        .table-responsive {
            overflow-x: auto;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 600px;
        }

        .data-table th {
            background: #f8f9fa;
            padding: 15px;
            text-align: left;
            font-weight: 600;
            color: var(--gray-color);
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border-bottom: 2px solid #e5e7eb;
        }

        .data-table td {
            padding: 15px;
            border-bottom: 1px solid #e5e7eb;
            font-size: 14px;
        }

        .data-table tr:hover {
            background: #f8f9fa;
        }

        .data-table .text-center {
            text-align: center;
        }

        .data-table .text-right {
            text-align: right;
        }

        .data-table .text-success {
            color: var(--secondary-color);
            font-weight: 600;
        }

        .data-table .text-danger {
            color: var(--danger-color);
            font-weight: 600;
        }

        .product-info {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }

        .product-info small {
            font-size: 12px;
            color: var(--gray-color);
        }

        /* Insights */
        .insights-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
            gap: 25px;
            margin-bottom: 25px;
        }

        .insight-card {
            background: white;
            border-radius: var(--border-radius);
            padding: 25px;
            box-shadow: var(--card-shadow);
        }

        .insight-card h4 {
            font-size: 16px;
            font-weight: 600;
            color: var(--dark-color);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .insights-list {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        .insight-item {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            padding: 15px;
            border-radius: 8px;
        }

        .insight-item.positive {
            background: rgba(52, 168, 83, 0.1);
            border-left: 4px solid var(--secondary-color);
        }

        .insight-item.info {
            background: rgba(26, 115, 232, 0.1);
            border-left: 4px solid var(--primary-color);
        }

        .insight-item.warning {
            background: rgba(249, 171, 0, 0.1);
            border-left: 4px solid var(--warning-color);
        }

        .insight-item i {
            font-size: 18px;
            margin-top: 2px;
        }

        .insight-item.positive i {
            color: var(--secondary-color);
        }

        .insight-item.info i {
            color: var(--primary-color);
        }

        .insight-item.warning i {
            color: var(--warning-color);
        }

        .goals-list {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .goal-item {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .goal-info {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .goal-label {
            font-size: 14px;
            color: var(--gray-color);
        }

        .goal-value {
            font-size: 16px;
            font-weight: 600;
            color: var(--dark-color);
        }

        .goal-progress {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .progress-bar {
            height: 8px;
            background: #e5e7eb;
            border-radius: 4px;
            overflow: hidden;
        }

        .progress-fill {
            height: 100%;
            background: linear-gradient(135deg, var(--primary-color) 0%, #0d47a1 100%);
            border-radius: 4px;
            transition: width 1s ease;
        }

        .goal-target {
            font-size: 12px;
            color: var(--gray-color);
            text-align: right;
        }

        /* Exportação */
        .export-panel {
            background: white;
            border-radius: var(--border-radius);
            padding: 25px;
            box-shadow: var(--card-shadow);
            margin-top: 25px;
        }

        .export-panel h3 {
            font-size: 18px;
            font-weight: 600;
            margin-bottom: 20px;
            color: var(--dark-color);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .export-options {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
        }

        .btn-export {
            padding: 15px 25px;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            font-size: 14px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 10px;
            transition: all 0.3s ease;
            min-width: 120px;
            justify-content: center;
        }

        .btn-export:hover {
            transform: translateY(-2px);
            box-shadow: var(--hover-shadow);
        }

        .btn-export.pdf {
            background: linear-gradient(135deg, #f44336 0%, #d32f2f 100%);
            color: white;
        }

        .btn-export.excel {
            background: linear-gradient(135deg, #4CAF50 0%, #2e7d32 100%);
            color: white;
        }

        .btn-export.csv {
            background: linear-gradient(135deg, #2196F3 0%, #0d47a1 100%);
            color: white;
        }

        .btn-export.print {
            background: linear-gradient(135deg, #FF9800 0%, #ef6c00 100%);
            color: white;
        }

        /* Modal */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }

        .modal.active {
            display: flex;
            animation: fadeIn 0.3s ease;
        }

        .modal-content {
            background: white;
            border-radius: var(--border-radius);
            width: 90%;
            max-width: 600px;
            max-height: 80vh;
            overflow-y: auto;
            box-shadow: var(--shadow-lg);
        }

        .modal-header {
            padding: 20px;
            border-bottom: 1px solid #e5e7eb;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .modal-header h3 {
            font-size: 20px;
            font-weight: 600;
            color: var(--dark-color);
        }

        .close-modal {
            background: none;
            border: none;
            font-size: 24px;
            cursor: pointer;
            color: var(--gray-color);
            transition: color 0.3s;
        }

        .close-modal:hover {
            color: var(--danger-color);
        }

        .modal-body {
            padding: 20px;
        }

        /* Animações */
        @keyframes fadeIn {
            from {
                opacity: 0;
            }
            to {
                opacity: 1;
            }
        }

        /* Responsividade */
        @media (max-width: 768px) {
            .container {
                padding: 15px;
            }
            
            .report-header {
                flex-direction: column;
                align-items: stretch;
                text-align: center;
            }
            
            .header-actions {
                justify-content: center;
            }
            
            .charts-grid {
                grid-template-columns: 1fr;
            }
            
            .tables-grid {
                grid-template-columns: 1fr;
            }
            
            .insights-grid {
                grid-template-columns: 1fr;
            }
            
            .filter-grid {
                grid-template-columns: 1fr;
            }
            
            .export-options {
                flex-direction: column;
            }
            
            .btn-export {
                width: 100%;
            }
        }

        /* Utilitários */
        .text-success {
            color: var(--secondary-color) !important;
        }

        .text-warning {
            color: var(--warning-color) !important;
        }

        .text-danger {
            color: var(--danger-color) !important;
        }

        .text-info {
            color: var(--info-color) !important;
        }

        .text-muted {
            color: var(--gray-color) !important;
        }

        .mb-3 {
            margin-bottom: 15px !important;
        }

        .mt-3 {
            margin-top: 15px !important;
        }

        .d-flex {
            display: flex !important;
        }

        .align-items-center {
            align-items: center !important;
        }

        .justify-content-between {
            justify-content: space-between !important;
        }

        .gap-2 {
            gap: 8px !important;
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="report-header">
            <div class="header-content">
                <h1><i class="fas fa-chart-network"></i> Dashboard Avançado de Vendas</h1>
                <p class="periodo-info">
                    <span>Período: <?= date('d/m/Y', strtotime($data_inicio)) ?> - <?= date('d/m/Y', strtotime($data_fim)) ?></span>
                    <?php if (isset($variacoes['faturamento'])): ?>
                        <span class="crescimento <?= $variacoes['faturamento'] >= 0 ? 'positivo' : 'negativo' ?>">
                            <i class="fas fa-arrow-<?= $variacoes['faturamento'] >= 0 ? 'up' : 'down' ?>"></i>
                            <?= number_format(abs($variacoes['faturamento']), 1) ?>%
                        </span>
                    <?php endif; ?>
                </p>
            </div>
            <div class="header-actions">
                <button class="btn btn-outline" onclick="toggleFilters()">
                    <i class="fas fa-filter"></i> Filtros Avançados
                </button>
                <button class="btn btn-primary" onclick="toggleModal()">
                    <i class="fas fa-cog"></i> Configurações
                </button>
                <button class="btn btn-secondary" onclick="printReport()">
                    <i class="fas fa-print"></i> Imprimir
                </button>
            </div>
        </div>

        <!-- Filtros Avançados -->
        <div class="filters-panel" id="filtersPanel">
            <form method="GET" class="advanced-filters">
                <h3><i class="fas fa-sliders-h"></i> Filtros de Análise</h3>
                <div class="filter-grid">
                    <div class="filter-group">
                        <label>Data Início</label>
                        <input type="date" name="data_inicio" class="form-control" value="<?= $data_inicio ?>">
                    </div>

                    <div class="filter-group">
                        <label>Data Fim</label>
                        <input type="date" name="data_fim" class="form-control" value="<?= $data_fim ?>">
                    </div>

                    <div class="filter-group">
                        <label>Vendedor</label>
                        <select name="usuario_id" class="form-control">
                            <option value="">Todos os vendedores</option>
                            <?php foreach ($usuarios as $usuario): ?>
                                <option value="<?= $usuario['id'] ?>" <?= $usuario_id == $usuario['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($usuario['nome']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="filter-group">
                        <label>Categoria</label>
                        <select name="categoria_id" class="form-control">
                            <option value="">Todas as categorias</option>
                            <?php foreach ($categorias as $categoria): ?>
                                <option value="<?= $categoria['id'] ?>" <?= $categoria_id == $categoria['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($categoria['nome']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="filter-group">
                        <label>Forma de Pagamento</label>
                        <select name="forma_pagamento" class="form-control">
                            <option value="">Todas as formas</option>
                            <?php foreach ($formas_pagamento_list as $forma): ?>
                                <option value="<?= $forma['id'] ?>" <?= $forma_pagamento == $forma['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($forma['nome']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="filter-group">
                        <label>Cliente</label>
                        <select name="cliente_id" class="form-control">
                            <option value="">Todos os clientes</option>
                            <?php foreach ($clientes as $cliente): ?>
                                <option value="<?= $cliente['id'] ?>" <?= $cliente_id == $cliente['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($cliente['nome']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="filter-group">
                        <label>Agrupar por</label>
                        <select name="agrupar_por" class="form-control">
                            <option value="dia" <?= $agrupar_por == 'dia' ? 'selected' : '' ?>>Dia</option>
                            <option value="semana" <?= $agrupar_por == 'semana' ? 'selected' : '' ?>>Semana</option>
                            <option value="mes" <?= $agrupar_por == 'mes' ? 'selected' : '' ?>>Mês</option>
                            <option value="vendedor" <?= $agrupar_por == 'vendedor' ? 'selected' : '' ?>>Vendedor</option>
                            <option value="categoria" <?= $agrupar_por == 'categoria' ? 'selected' : '' ?>>Categoria</option>
                        </select>
                    </div>

                    <div class="filter-group">
                        <label>Tipo de Relatório</label>
                        <select name="tipo_relatorio" class="form-control">
                            <option value="diario" <?= $tipo_relatorio == 'diario' ? 'selected' : '' ?>>Diário</option>
                            <option value="semanal" <?= $tipo_relatorio == 'semanal' ? 'selected' : '' ?>>Semanal</option>
                            <option value="mensal" <?= $tipo_relatorio == 'mensal' ? 'selected' : '' ?>>Mensal</option>
                            <option value="anual" <?= $tipo_relatorio == 'anual' ? 'selected' : '' ?>>Anual</option>
                        </select>
                    </div>
                </div>
                <div class="filter-actions">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-search"></i> Aplicar Filtros
                    </button>
                    <a href="?" class="btn btn-secondary">
                        <i class="fas fa-undo"></i> Limpar Todos
                    </a>
                </div>
            </form>
        </div>

        <!-- Métricas Principais -->
        <div class="metrics-grid">
            <div class="metric-card primary">
                <div class="metric-icon">
                    <i class="fas fa-shopping-cart"></i>
                </div>
                <div class="metric-content">
                    <div class="metric-value"><?= $estatisticas['total_vendas'] ?? 0 ?></div>
                    <div class="metric-label">Total de Vendas</div>
                    <div class="metric-trend">
                        <i class="fas fa-chart-line"></i>
                        <?php if (isset($variacoes['vendas'])): ?>
                            <?= $variacoes['vendas'] >= 0 ? '+' : '' ?><?= number_format($variacoes['vendas'], 1) ?>% vs período anterior
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="metric-card success">
                <div class="metric-icon">
                    <i class="fas fa-money-bill-wave"></i>
                </div>
                <div class="metric-content">
                    <div class="metric-value">MZN <?= number_format($estatisticas['total_valor'] ?? 0, 0, ',', '.') ?></div>
                    <div class="metric-label">Faturamento Total</div>
                    <div class="metric-trend">
                        <i class="fas fa-chart-line"></i>
                        <?php if (isset($variacoes['faturamento'])): ?>
                            <?= $variacoes['faturamento'] >= 0 ? '+' : '' ?><?= number_format($variacoes['faturamento'], 1) ?>% vs período anterior
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="metric-card warning">
                <div class="metric-icon">
                    <i class="fas fa-receipt"></i>
                </div>
                <div class="metric-content">
                    <div class="metric-value">MZN <?= number_format($estatisticas['media_venda'] ?? 0, 2, ',', '.') ?></div>
                    <div class="metric-label">Ticket Médio</div>
                    <div class="metric-trend">
                        <i class="fas fa-balance-scale"></i>
                        Maior: MZN <?= number_format($estatisticas['maior_venda'] ?? 0, 2, ',', '.') ?>
                    </div>
                </div>
            </div>

            <div class="metric-card info">
                <div class="metric-icon">
                    <i class="fas fa-users"></i>
                </div>
                <div class="metric-content">
                    <div class="metric-value"><?= $estatisticas['clientes_atendidos'] ?? 0 ?></div>
                    <div class="metric-label">Clientes Atendidos</div>
                    <div class="metric-trend">
                        <i class="fas fa-user-tie"></i>
                        <?= $estatisticas['vendedores_ativos'] ?? 0 ?> vendedores ativos
                    </div>
                </div>
            </div>

            <div class="metric-card danger">
                <div class="metric-icon">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="metric-content">
                    <div class="metric-value">MZN <?= number_format($estatisticas['total_pendente'] ?? 0, 0, ',', '.') ?></div>
                    <div class="metric-label">Pagamentos Pendentes</div>
                    <div class="metric-trend">
                        <i class="fas fa-exclamation-triangle"></i>
                        A receber
                    </div>
                </div>
            </div>

            <div class="metric-card primary">
                <div class="metric-icon">
                    <i class="fas fa-chart-bar"></i>
                </div>
                <div class="metric-content">
                    <div class="metric-value">MZN <?= number_format($estatisticas['media_diaria'] ?? 0, 0, ',', '.') ?></div>
                    <div class="metric-label">Média Diária</div>
                    <div class="metric-trend">
                        <i class="fas fa-calendar-day"></i>
                        Por dia útil
                    </div>
                </div>
            </div>
        </div>

        <!-- Gráficos Principais -->
        <div class="charts-grid">
            <div class="chart-card large">
                <div class="chart-header">
                    <h3><i class="fas fa-chart-line"></i> Evolução de Vendas (<?= $agrupar_por == 'dia' ? 'Diária' : ucfirst($agrupar_por) ?>)</h3>
                    <div class="chart-actions">
                        <button class="btn-chart active" data-metric="valor" onclick="updateChartData('valor')">Valor</button>
                        <button class="btn-chart" data-metric="quantidade" onclick="updateChartData('quantidade')">Quantidade</button>
                        <button class="btn-chart" data-metric="ticket" onclick="updateChartData('ticket')">Ticket Médio</button>
                    </div>
                </div>
                <div class="chart-container">
                    <canvas id="salesTrendChart"></canvas>
                </div>
            </div>

            <div class="chart-card">
                <div class="chart-header">
                    <h3><i class="fas fa-credit-card"></i> Distribuição por Forma de Pagamento</h3>
                </div>
                <div class="chart-container">
                    <canvas id="paymentMethodsChart"></canvas>
                </div>
            </div>

            <div class="chart-card">
                <div class="chart-header">
                    <h3><i class="fas fa-clock"></i> Vendas por Hora do Dia</h3>
                </div>
                <div class="chart-container">
                    <canvas id="hourlySalesChart"></canvas>
                </div>
            </div>

            <div class="chart-card">
                <div class="chart-header">
                    <h3><i class="fas fa-tags"></i> Categorias Mais Vendidas</h3>
                </div>
                <div class="chart-container">
                    <canvas id="categoriesChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Tabelas Detalhadas -->
        <div class="tables-grid">
            <div class="table-card">
                <div class="table-header">
                    <h3><i class="fas fa-star"></i> Produtos Mais Vendidos (Margem de Lucro)</h3>
                    <span class="badge"><?= count($produtos_mais_vendidos) ?> produtos</span>
                </div>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Produto</th>
                                <th>Categoria</th>
                                <th class="text-center">Quantidade</th>
                                <th class="text-right">Valor Total</th>
                                <th class="text-right">Preço Médio</th>
                                <th class="text-right">Lucro Total</th>
                                <th class="text-right">Margem</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($produtos_mais_vendidos as $produto): ?>
                                <tr>
                                    <td>
                                        <div class="product-info">
                                            <strong><?= htmlspecialchars($produto['nome']) ?></strong>
                                            <?php if ($produto['codigo_barras']): ?>
                                                <small><?= $produto['codigo_barras'] ?></small>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td><?= htmlspecialchars($produto['categoria_nome']) ?></td>
                                    <td class="text-center"><?= number_format($produto['total_vendido'], 0, ',', '.') ?></td>
                                    <td class="text-right text-success">MZN <?= number_format($produto['valor_total'], 2, ',', '.') ?></td>
                                    <td class="text-right">MZN <?= number_format($produto['preco_medio'], 2, ',', '.') ?></td>
                                    <td class="text-right text-success">MZN <?= number_format($produto['lucro_total'], 2, ',', '.') ?></td>
                                    <td class="text-right <?= $produto['margem_percentual'] >= 30 ? 'text-success' : ($produto['margem_percentual'] >= 15 ? 'text-warning' : 'text-danger') ?>">
                                        <?= number_format($produto['margem_percentual'], 1) ?>%
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="table-card">
                <div class="table-header">
                    <h3><i class="fas fa-user-tie"></i> Performance por Vendedor</h3>
                    <span class="badge"><?= count($vendas_por_vendedor) ?> vendedores</span>
                </div>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Vendedor</th>
                                <th class="text-center">Vendas</th>
                                <th class="text-center">Hoje</th>
                                <th class="text-right">Faturamento</th>
                                <th class="text-right">Ticket Médio</th>
                                <th class="text-center">Clientes</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($vendas_por_vendedor as $vendedor): ?>
                                <tr>
                                    <td>
                                        <div class="product-info">
                                            <strong><?= htmlspecialchars($vendedor['nome']) ?></strong>
                                            <small><?= $vendedor['email'] ?></small>
                                        </div>
                                    </td>
                                    <td class="text-center"><?= $vendedor['total_vendas'] ?></td>
                                    <td class="text-center <?= $vendedor['vendas_hoje'] > 0 ? 'text-success' : 'text-muted' ?>">
                                        <?= $vendedor['vendas_hoje'] ?>
                                    </td>
                                    <td class="text-right text-success">MZN <?= number_format($vendedor['valor_total'], 2, ',', '.') ?></td>
                                    <td class="text-right">MZN <?= number_format($vendedor['ticket_medio'], 2, ',', '.') ?></td>
                                    <td class="text-center"><?= $vendedor['clientes_unicos'] ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="table-card">
                <div class="table-header">
                    <h3><i class="fas fa-users"></i> Clientes Mais Frequentes</h3>
                    <span class="badge"><?= count($clientes_frequentes) ?> clientes</span>
                </div>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Cliente</th>
                                <th class="text-center">Compras</th>
                                <th class="text-right">Valor Total</th>
                                <th class="text-right">Ticket Médio</th>
                                <th class="text-center">Última Compra</th>
                                <th class="text-center">Dias</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($clientes_frequentes as $cliente): ?>
                                <tr>
                                    <td>
                                        <div class="product-info">
                                            <strong><?= htmlspecialchars($cliente['nome']) ?></strong>
                                            <?php if ($cliente['telefone']): ?>
                                                <small><?= $cliente['telefone'] ?></small>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td class="text-center"><?= $cliente['total_compras'] ?></td>
                                    <td class="text-right text-success">MZN <?= number_format($cliente['valor_total'], 2, ',', '.') ?></td>
                                    <td class="text-right">MZN <?= number_format($cliente['ticket_medio'], 2, ',', '.') ?></td>
                                    <td class="text-center"><?= date('d/m/Y', strtotime($cliente['ultima_compra'])) ?></td>
                                    <td class="text-center <?= $cliente['dias_sem_comprar'] > 30 ? 'text-danger' : ($cliente['dias_sem_comprar'] > 15 ? 'text-warning' : 'text-success') ?>">
                                        <?= $cliente['dias_sem_comprar'] ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="table-card">
                <div class="table-header">
                    <h3><i class="fas fa-tags"></i> Categorias Mais Lucrativas</h3>
                    <span class="badge"><?= count($categorias_mais_vendidas) ?> categorias</span>
                </div>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Categoria</th>
                                <th class="text-center">Vendas</th>
                                <th class="text-center">Itens</th>
                                <th class="text-center">Produtos</th>
                                <th class="text-right">Valor Total</th>
                                <th class="text-right">Lucro Total</th>
                                <th class="text-right">Preço Médio</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($categorias_mais_vendidas as $categoria): ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($categoria['categoria']) ?></strong></td>
                                    <td class="text-center"><?= $categoria['total_vendas'] ?></td>
                                    <td class="text-center"><?= number_format($categoria['total_itens'], 0, ',', '.') ?></td>
                                    <td class="text-center"><?= $categoria['produtos_vendidos'] ?></td>
                                    <td class="text-right text-success">MZN <?= number_format($categoria['valor_total'], 2, ',', '.') ?></td>
                                    <td class="text-right text-success">MZN <?= number_format($categoria['lucro_total'], 2, ',', '.') ?></td>
                                    <td class="text-right">MZN <?= number_format($categoria['preco_medio'], 2, ',', '.') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Insights e Análises -->
        <div class="insights-grid">
            <div class="insight-card">
                <h4><i class="fas fa-lightbulb"></i> Insights do Período</h4>
                <div class="insights-list">
                    <?php if (isset($variacoes['faturamento'])): ?>
                    <div class="insight-item <?= $variacoes['faturamento'] >= 0 ? 'positive' : 'warning' ?>">
                        <i class="fas fa-<?= $variacoes['faturamento'] >= 0 ? 'chart-line' : 'exclamation-triangle' ?>"></i>
                        <div>
                            <strong>Variação do Faturamento:</strong> 
                            <?= $variacoes['faturamento'] >= 0 ? '+' : '' ?><?= number_format($variacoes['faturamento'], 1) ?>% 
                            vs período anterior
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <?php 
                    $melhor_hora = array_reduce($vendas_por_hora, function($carry, $item) {
                        return $item['valor_total'] > ($carry['valor_total'] ?? 0) ? $item : $carry;
                    }, []);
                    ?>
                    <div class="insight-item info">
                        <i class="fas fa-clock"></i>
                        <div>
                            <strong>Melhor horário:</strong> 
                            <?= $melhor_hora ? $melhor_hora['hora'] . 'h' : 'N/A' ?> - 
                            MZN <?= number_format($melhor_hora['valor_total'] ?? 0, 0, ',', '.') ?> 
                            (<?= number_format($melhor_hora['percentual_vendas'] ?? 0, 1) ?>% das vendas)
                        </div>
                    </div>
                    
                    <div class="insight-item <?= ($categorias_mais_vendidas[0]['lucro_total'] ?? 0) > 1000 ? 'positive' : 'info' ?>">
                        <i class="fas fa-trophy"></i>
                        <div>
                            <strong>Categoria líder:</strong> 
                            <?= $categorias_mais_vendidas[0]['categoria'] ?? 'N/A' ?> 
                            - MZN <?= number_format($categorias_mais_vendidas[0]['valor_total'] ?? 0, 0, ',', '.') ?>
                            (Lucro: MZN <?= number_format($categorias_mais_vendidas[0]['lucro_total'] ?? 0, 0, ',', '.') ?>)
                        </div>
                    </div>
                    
                    <div class="insight-item warning">
                        <i class="fas fa-chart-bar"></i>
                        <div>
                            <strong>Média diária:</strong> 
                            MZN <?= number_format($estatisticas['media_diaria'] ?? 0, 0, ',', '.') ?> 
                            por dia útil
                        </div>
                    </div>
                </div>
            </div>

            <div class="insight-card">
                <h4><i class="fas fa-bullseye"></i> Metas e Objetivos</h4>
                <div class="goals-list">
                    <div class="goal-item">
                        <div class="goal-info">
                            <span class="goal-label">Faturamento Mensal</span>
                            <span class="goal-value">MZN <?= number_format($estatisticas['total_valor'] ?? 0, 0, ',', '.') ?></span>
                        </div>
                        <div class="goal-progress">
                            <div class="progress-bar">
                                <div class="progress-fill" style="width: <?= min(100, ($estatisticas['total_valor'] / 50000) * 100) ?>%"></div>
                            </div>
                            <span class="goal-target">Meta: MZN 50.000 (<?= number_format(($estatisticas['total_valor'] / 50000) * 100, 1) ?>%)</span>
                        </div>
                    </div>
                    <div class="goal-item">
                        <div class="goal-info">
                            <span class="goal-label">Ticket Médio</span>
                            <span class="goal-value">MZN <?= number_format($estatisticas['media_venda'] ?? 0, 2, ',', '.') ?></span>
                        </div>
                        <div class="goal-progress">
                            <div class="progress-bar">
                                <div class="progress-fill" style="width: <?= min(100, ($estatisticas['media_venda'] / 150) * 100) ?>%"></div>
                            </div>
                            <span class="goal-target">Meta: MZN 150,00 (<?= number_format(($estatisticas['media_venda'] / 150) * 100, 1) ?>%)</span>
                        </div>
                    </div>
                    <div class="goal-item">
                        <div class="goal-info">
                            <span class="goal-label">Clientes Atendidos</span>
                            <span class="goal-value"><?= $estatisticas['clientes_atendidos'] ?? 0 ?></span>
                        </div>
                        <div class="goal-progress">
                            <div class="progress-bar">
                                <div class="progress-fill" style="width: <?= min(100, ($estatisticas['clientes_atendidos'] / 100) * 100) ?>%"></div>
                            </div>
                            <span class="goal-target">Meta: 100 clientes (<?= number_format(($estatisticas['clientes_atendidos'] / 100) * 100, 1) ?>%)</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Exportação -->
        <div class="export-panel">
            <h3><i class="fas fa-download"></i> Exportar Relatório</h3>
            <div class="export-options">
                <button class="btn-export pdf" onclick="exportToPDF()">
                    <i class="fas fa-file-pdf"></i>
                    <span>PDF Completo</span>
                </button>
                <button class="btn-export excel" onclick="exportToExcel()">
                    <i class="fas fa-file-excel"></i>
                    <span>Excel (Dados)</span>
                </button>
                <button class="btn-export csv" onclick="exportToCSV()">
                    <i class="fas fa-file-csv"></i>
                    <span>CSV Resumo</span>
                </button>
                <button class="btn-export print" onclick="printReport()">
                    <i class="fas fa-print"></i>
                    <span>Imprimir Dashboard</span>
                </button>
            </div>
        </div>
    </div>

    <!-- Modal de Configurações -->
    <div id="configModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Configurações do Relatório</h3>
                <button class="close-modal" onclick="toggleModal()">&times;</button>
            </div>
            <div class="modal-body">
                <div class="filter-group mb-3">
                    <label>Tema do Dashboard</label>
                    <select id="themeSelect" class="form-control">
                        <option value="light">Claro</option>
                        <option value="dark">Escuro</option>
                        <option value="auto">Automático</option>
                    </select>
                </div>
                <div class="filter-group mb-3">
                    <label>Exibir Gráficos</label>
                    <div class="d-flex gap-2">
                        <label>
                            <input type="checkbox" id="showCharts" checked> Gráficos
                        </label>
                        <label>
                            <input type="checkbox" id="showTables" checked> Tabelas
                        </label>
                        <label>
                            <input type="checkbox" id="showMetrics" checked> Métricas
                        </label>
                    </div>
                </div>
                <div class="filter-group mb-3">
                    <label>Atualização Automática</label>
                    <select id="autoRefresh" class="form-control">
                        <option value="0">Desativado</option>
                        <option value="30000">30 segundos</option>
                        <option value="60000">1 minuto</option>
                        <option value="300000">5 minutos</option>
                    </select>
                </div>
                <div class="d-flex justify-content-between mt-3">
                    <button class="btn btn-secondary" onclick="toggleModal()">Cancelar</button>
                    <button class="btn btn-primary" onclick="saveSettings()">Salvar</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Dados dos gráficos
        const chartData = {
            labels: <?= json_encode($chart_labels) ?>,
            valores: <?= json_encode($chart_values) ?>,
            tickets: <?= json_encode($chart_tickets) ?>,
            clientes: <?= json_encode($chart_clientes) ?>
        };

        const paymentData = {
            labels: <?= json_encode($payment_labels) ?>,
            valores: <?= json_encode($payment_values) ?>,
            cores: <?= json_encode($payment_colors) ?>
        };

        const hourData = {
            labels: <?= json_encode($hour_labels) ?>,
            valores: <?= json_encode($hour_values) ?>
        };

        const categoryData = {
            labels: <?= json_encode(array_column($categorias_mais_vendidas, 'categoria')) ?>,
            valores: <?= json_encode(array_column($categorias_mais_vendidas, 'valor_total')) ?>,
            lucros: <?= json_encode(array_column($categorias_mais_vendidas, 'lucro_total')) ?>
        };

        // Variáveis globais para os gráficos
        let salesChart, paymentChart, hourChart, categoryChart;
        let currentMetric = 'valor';

        // Inicializar gráficos
        document.addEventListener('DOMContentLoaded', function() {
            initCharts();
            initSettings();
            setupEventListeners();
        });

        function initCharts() {
            // Gráfico de tendência de vendas
            const trendCtx = document.getElementById('salesTrendChart').getContext('2d');
            salesChart = new Chart(trendCtx, {
                type: 'line',
                data: {
                    labels: chartData.labels,
                    datasets: [{
                        label: 'Valor (MZN)',
                        data: chartData.valores,
                        borderColor: '#1a73e8',
                        backgroundColor: 'rgba(26, 115, 232, 0.1)',
                        borderWidth: 3,
                        fill: true,
                        tension: 0.4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: true,
                            position: 'top'
                        },
                        tooltip: {
                            mode: 'index',
                            intersect: false,
                            callbacks: {
                                label: function(context) {
                                    let label = context.dataset.label || '';
                                    if (label) {
                                        label += ': ';
                                    }
                                    label += 'MZN ' + context.parsed.y.toLocaleString('pt-BR', {minimumFractionDigits: 2});
                                    return label;
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                callback: function(value) {
                                    return 'MZN ' + value.toLocaleString('pt-BR', {minimumFractionDigits: 0});
                                }
                            }
                        }
                    }
                }
            });

            // Gráfico de métodos de pagamento
            const paymentCtx = document.getElementById('paymentMethodsChart').getContext('2d');
            paymentChart = new Chart(paymentCtx, {
                type: 'doughnut',
                data: {
                    labels: paymentData.labels,
                    datasets: [{
                        data: paymentData.valores,
                        backgroundColor: paymentData.cores,
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'right',
                            labels: {
                                padding: 20
                            }
                        },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    const total = paymentData.valores.reduce((a, b) => a + b, 0);
                                    const percentage = ((context.parsed / total) * 100).toFixed(1);
                                    return `${context.label}: MZN ${context.parsed.toLocaleString('pt-BR', {minimumFractionDigits: 2})} (${percentage}%)`;
                                }
                            }
                        }
                    }
                }
            });

            // Gráfico de vendas por hora
            const hourCtx = document.getElementById('hourlySalesChart').getContext('2d');
            hourChart = new Chart(hourCtx, {
                type: 'bar',
                data: {
                    labels: hourData.labels,
                    datasets: [{
                        label: 'Valor (MZN)',
                        data: hourData.valores,
                        backgroundColor: 'rgba(52, 168, 83, 0.7)',
                        borderColor: 'rgba(52, 168, 83, 1)',
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: false
                        },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    return 'MZN ' + context.parsed.y.toLocaleString('pt-BR', {minimumFractionDigits: 2});
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                callback: function(value) {
                                    return 'MZN ' + value.toLocaleString('pt-BR', {minimumFractionDigits: 0});
                                }
                            }
                        }
                    }
                }
            });

            // Gráfico de categorias
            const categoryCtx = document.getElementById('categoriesChart').getContext('2d');
            categoryChart = new Chart(categoryCtx, {
                type: 'bar',
                data: {
                    labels: categoryData.labels.slice(0, 8),
                    datasets: [
                        {
                            label: 'Valor Total',
                            data: categoryData.valores.slice(0, 8),
                            backgroundColor: 'rgba(26, 115, 232, 0.7)',
                            borderColor: 'rgba(26, 115, 232, 1)',
                            borderWidth: 1,
                            yAxisID: 'y'
                        },
                        {
                            label: 'Lucro Total',
                            data: categoryData.lucros.slice(0, 8),
                            backgroundColor: 'rgba(52, 168, 83, 0.7)',
                            borderColor: 'rgba(52, 168, 83, 1)',
                            borderWidth: 1,
                            yAxisID: 'y1'
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'top'
                        },
                        tooltip: {
                            mode: 'index',
                            intersect: false,
                            callbacks: {
                                label: function(context) {
                                    const label = context.dataset.label || '';
                                    const value = context.parsed.y;
                                    return `${label}: MZN ${value.toLocaleString('pt-BR', {minimumFractionDigits: 2)}`;
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            type: 'linear',
                            display: true,
                            position: 'left',
                            title: {
                                display: true,
                                text: 'Valor Total'
                            },
                            ticks: {
                                callback: function(value) {
                                    return 'MZN ' + value.toLocaleString('pt-BR', {minimumFractionDigits: 0});
                                }
                            }
                        },
                        y1: {
                            type: 'linear',
                            display: true,
                            position: 'right',
                            title: {
                                display: true,
                                text: 'Lucro Total'
                            },
                            ticks: {
                                callback: function(value) {
                                    return 'MZN ' + value.toLocaleString('pt-BR', {minimumFractionDigits: 0});
                                }
                            },
                            grid: {
                                drawOnChartArea: false
                            }
                        }
                    }
                }
            });
        }

        function updateChartData(metric) {
            currentMetric = metric;
            
            // Atualizar botões ativos
            document.querySelectorAll('.btn-chart').forEach(btn => {
                btn.classList.remove('active');
                if (btn.dataset.metric === metric) {
                    btn.classList.add('active');
                }
            });
            
            // Atualizar dados do gráfico
            let data, label, color;
            
            switch(metric) {
                case 'quantidade':
                    data = chartData.labels.map((_, index) => {
                        return chartData.clientes[index] || 0;
                    });
                    label = 'Quantidade de Vendas';
                    color = '#9334e8';
                    break;
                case 'ticket':
                    data = chartData.tickets;
                    label = 'Ticket Médio (MZN)';
                    color = '#f9ab00';
                    break;
                default: // valor
                    data = chartData.valores;
                    label = 'Valor (MZN)';
                    color = '#1a73e8';
            }
            
            salesChart.data.datasets[0].data = data;
            salesChart.data.datasets[0].label = label;
            salesChart.data.datasets[0].borderColor = color;
            salesChart.data.datasets[0].backgroundColor = color.replace(')', ', 0.1)').replace('rgb', 'rgba');
            
            salesChart.update();
        }

        function toggleFilters() {
            const panel = document.getElementById('filtersPanel');
            panel.classList.toggle('active');
        }

        function toggleModal() {
            const modal = document.getElementById('configModal');
            modal.classList.toggle('active');
        }

        function initSettings() {
            const theme = localStorage.getItem('dashboardTheme') || 'light';
            const autoRefresh = localStorage.getItem('autoRefresh') || '0';
            
            document.getElementById('themeSelect').value = theme;
            document.getElementById('autoRefresh').value = autoRefresh;
            
            applyTheme(theme);
            
            if (autoRefresh !== '0') {
                startAutoRefresh(parseInt(autoRefresh));
            }
        }

        function saveSettings() {
            const theme = document.getElementById('themeSelect').value;
            const autoRefresh = document.getElementById('autoRefresh').value;
            
            localStorage.setItem('dashboardTheme', theme);
            localStorage.setItem('autoRefresh', autoRefresh);
            
            applyTheme(theme);
            
            if (autoRefresh !== '0') {
                startAutoRefresh(parseInt(autoRefresh));
            } else {
                clearInterval(window.refreshInterval);
            }
            
            toggleModal();
            showNotification('Configurações salvas com sucesso!', 'success');
        }

        function applyTheme(theme) {
            if (theme === 'dark' || (theme === 'auto' && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
                document.documentElement.style.setProperty('--primary-color', '#90caf9');
                document.documentElement.style.setProperty('--light-color', '#121212');
                document.documentElement.style.setProperty('--dark-color', '#ffffff');
                document.documentElement.style.setProperty('--gray-color', '#b0b0b0');
                document.body.style.background = '#121212';
                document.body.style.color = '#ffffff';
            } else {
                // Reset para tema claro
                document.documentElement.style.setProperty('--primary-color', '#1a73e8');
                document.documentElement.style.setProperty('--light-color', '#f8f9fa');
                document.documentElement.style.setProperty('--dark-color', '#202124');
                document.documentElement.style.setProperty('--gray-color', '#5f6368');
                document.body.style.background = 'linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%)';
                document.body.style.color = '#202124';
            }
        }

        function startAutoRefresh(interval) {
            if (window.refreshInterval) {
                clearInterval(window.refreshInterval);
            }
            
            window.refreshInterval = setInterval(() => {
                window.location.reload();
            }, interval);
        }

        function setupEventListeners() {
            // Teclas de atalho
            document.addEventListener('keydown', function(e) {
                // Ctrl + F - Filtros
                if (e.ctrlKey && e.key === 'f') {
                    e.preventDefault();
                    toggleFilters();
                }
                // Ctrl + P - Imprimir
                if (e.ctrlKey && e.key === 'p') {
                    e.preventDefault();
                    printReport();
                }
                // Ctrl + S - Configurações
                if (e.ctrlKey && e.key === 's') {
                    e.preventDefault();
                    toggleModal();
                }
                // Esc - Fechar modais
                if (e.key === 'Escape') {
                    document.getElementById('filtersPanel').classList.remove('active');
                    document.getElementById('configModal').classList.remove('active');
                }
            });
            
            // Detectar mudança de tema do sistema
            window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', function(e) {
                const theme = localStorage.getItem('dashboardTheme');
                if (theme === 'auto') {
                    applyTheme('auto');
                }
            });
        }

        function exportToPDF() {
            showNotification('Gerando PDF...', 'info');
            
            const { jsPDF } = window.jspdf;
            const doc = new jsPDF({
                orientation: 'landscape',
                unit: 'mm',
                format: 'a4'
            });
            
            // Título
            doc.setFontSize(20);
            doc.setTextColor(26, 115, 232);
            doc.text('Relatório de Vendas - Dashboard', 20, 20);
            
            // Período
            doc.setFontSize(12);
            doc.setTextColor(0, 0, 0);
            doc.text(`Período: ${document.querySelector('.periodo-info').textContent}`, 20, 30);
            
            // Métricas
            doc.setFontSize(14);
            doc.text('Métricas Principais:', 20, 40);
            
            const metrics = document.querySelectorAll('.metric-value');
            let y = 50;
            metrics.forEach((metric, index) => {
                const label = metric.parentElement.querySelector('.metric-label').textContent;
                const value = metric.textContent;
                doc.setFontSize(10);
                doc.text(`${label}: ${value}`, 20 + ((index % 3) * 60), y + Math.floor(index / 3) * 10);
            });
            
            // Salvar PDF
            doc.save(`relatorio_vendas_${new Date().toISOString().split('T')[0]}.pdf`);
            
            showNotification('PDF gerado com sucesso!', 'success');
        }

        function exportToExcel() {
            showNotification('Exportando para Excel...', 'info');
            
            // Criar dados para exportação
            const data = [
                ['Relatório de Vendas', '', '', '', '', '', ''],
                ['Período', document.querySelector('.periodo-info').textContent, '', '', '', '', ''],
                ['', '', '', '', '', '', ''],
                ['Métricas', 'Valor', '', '', '', '', ''],
                ['Total de Vendas', <?= $estatisticas['total_vendas'] ?? 0 ?>, '', '', '', '', ''],
                ['Faturamento Total', <?= $estatisticas['total_valor'] ?? 0 ?>, '', '', '', '', ''],
                ['Ticket Médio', <?= $estatisticas['media_venda'] ?? 0 ?>, '', '', '', '', ''],
                ['Clientes Atendidos', <?= $estatisticas['clientes_atendidos'] ?? 0 ?>, '', '', '', '', ''],
                ['', '', '', '', '', '', ''],
                ['Produtos Mais Vendidos', 'Categoria', 'Quantidade', 'Valor Total', 'Preço Médio', 'Lucro Total', 'Margem']
            ];
            
            <?php foreach ($produtos_mais_vendidos as $produto): ?>
                data.push([
                    '<?= addslashes($produto['nome']) ?>',
                    '<?= addslashes($produto['categoria_nome']) ?>',
                    <?= $produto['total_vendido'] ?>,
                    <?= $produto['valor_total'] ?>,
                    <?= $produto['preco_medio'] ?>,
                    <?= $produto['lucro_total'] ?>,
                    <?= $produto['margem_percentual'] ?>
                ]);
            <?php endforeach; ?>
            
            // Converter para CSV
            let csv = '';
            data.forEach(row => {
                csv += row.map(cell => {
                    if (typeof cell === 'string') {
                        return `"${cell}"`;
                    }
                    return cell;
                }).join(',') + '\n';
            });
            
            // Criar arquivo
            const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
            const link = document.createElement('a');
            link.href = URL.createObjectURL(blob);
            link.download = `relatorio_vendas_${new Date().toISOString().split('T')[0]}.csv`;
            link.click();
            
            showNotification('Exportação para Excel concluída!', 'success');
        }

        function exportToCSV() {
            exportToExcel(); // Reutiliza a mesma função
        }

        function printReport() {
            window.print();
        }

        function showNotification(message, type = 'info') {
            // Criar elemento de notificação
            const notification = document.createElement('div');
            notification.style.cssText = `
                position: fixed;
                top: 20px;
                right: 20px;
                padding: 15px 25px;
                border-radius: 8px;
                background: ${type === 'success' ? '#34a853' : type === 'error' ? '#ea4335' : '#1a73e8'};
                color: white;
                font-weight: 500;
                box-shadow: 0 4px 12px rgba(0,0,0,0.15);
                z-index: 9999;
                display: flex;
                align-items: center;
                gap: 10px;
                animation: slideIn 0.3s ease;
            `;
            
            notification.innerHTML = `
                <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'exclamation-circle' : 'info-circle'}"></i>
                ${message}
            `;
            
            document.body.appendChild(notification);
            
            setTimeout(() => {
                notification.style.animation = 'slideOut 0.3s ease';
                setTimeout(() => notification.remove(), 300);
            }, 3000);
        }

        // Inicializar animações
        const observerOptions = {
            threshold: 0.1
        };

        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('animate');
                }
            });
        }, observerOptions);

        // Observar elementos para animação
        document.querySelectorAll('.metric-card, .chart-card, .table-card').forEach(el => {
            observer.observe(el);
        });
    </script>
</body>
</html>