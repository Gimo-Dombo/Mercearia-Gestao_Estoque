<?php
session_start();
require 'db.php';
/*
if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit();
}
*/

// Configurações
date_default_timezone_set('Africa/Maputo');

// Processar formulário de cadastro
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['cadastrar_produto'])) {
    // Validação e sanitização
    $nome = trim($mysqli->real_escape_string($_POST['nome']));
    $categoria_id = intval($_POST['categoria_id']);
    $descricao = trim($mysqli->real_escape_string($_POST['descricao']));
    $tipo_quantidade = $mysqli->real_escape_string($_POST['tipo_quantidade']);
    $quantidade_por_embalagem = $tipo_quantidade == 'unidade' ? 1 : intval($_POST['quantidade_por_embalagem']);
    
    // Validação de números
    $quantidade_estoque = floatval(str_replace(['.', ','], ['', '.'], $_POST['quantidade_estoque']));
    $preco_compra = floatval(str_replace(['.', ','], ['', '.'], $_POST['preco_compra']));
    $preco_venda = floatval(str_replace(['.', ','], ['', '.'], $_POST['preco_venda']));
    $estoque_minimo = floatval(str_replace(['.', ','], ['', '.'], $_POST['estoque_minimo'] ?? 0));
    $estoque_maximo = floatval(str_replace(['.', ','], ['', '.'], $_POST['estoque_maximo'] ?? 0));
    
    $serie_produto = trim($mysqli->real_escape_string($_POST['serie_produto']));
    $serie_embalagem = $tipo_quantidade == 'unidade' ? '' : trim($mysqli->real_escape_string($_POST['serie_embalagem']));
    $codigo_barras = trim($mysqli->real_escape_string($_POST['codigo_barras']));
    $fornecedor = trim($mysqli->real_escape_string($_POST['fornecedor']));
    $localizacao = trim($mysqli->real_escape_string($_POST['localizacao']));
    
    // Validações
    $erros = [];
    if (empty($nome)) $erros[] = "Nome do produto é obrigatório.";
    if ($categoria_id <= 0) $erros[] = "Categoria é obrigatória.";
    if ($preco_venda <= $preco_compra) $erros[] = "Preço de venda deve ser maior que o preço de compra.";
    if ($quantidade_estoque < 0) $erros[] = "Quantidade em estoque não pode ser negativa.";
    if ($estoque_maximo > 0 && $estoque_minimo > $estoque_maximo) $erros[] = "Estoque mínimo não pode ser maior que estoque máximo.";
    
    // Verificar código de barras único
    if (!empty($codigo_barras)) {
        $stmt = $mysqli->prepare("SELECT id FROM produtos WHERE codigo_barras = ? AND ativo = TRUE");
        $stmt->bind_param("s", $codigo_barras);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $erros[] = "Código de barras já está em uso.";
        }
        $stmt->close();
    }
    
    if (empty($erros)) {
        $stmt = $mysqli->prepare("INSERT INTO produtos (nome, categoria_id, descricao, tipo_quantidade, quantidade_por_embalagem, quantidade_estoque, preco_compra, preco_venda, estoque_minimo, estoque_maximo, serie_produto, serie_embalagem, codigo_barras, fornecedor, localizacao) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sissddddddsssss", $nome, $categoria_id, $descricao, $tipo_quantidade, $quantidade_por_embalagem, $quantidade_estoque, $preco_compra, $preco_venda, $estoque_minimo, $estoque_maximo, $serie_produto, $serie_embalagem, $codigo_barras, $fornecedor, $localizacao);
        
        if ($stmt->execute()) {
            $produto_id = $stmt->insert_id;
            $mensagem_sucesso = "Produto cadastrado com sucesso! ID: " . $produto_id;
            
            // Registrar movimentação inicial
            $stmt_historico = $mysqli->prepare("INSERT INTO historico_estoque (produto_id, tipo_movimento, quantidade, estoque_anterior, estoque_atual, motivo, usuario_id) VALUES (?, 'entrada', ?, 0, ?, 'Estoque inicial', ?)");
            $usuario_id = $_SESSION['usuario_id'] ?? 1;
            $stmt_historico->bind_param("idii", $produto_id, $quantidade_estoque, $quantidade_estoque, $usuario_id);
            $stmt_historico->execute();
            $stmt_historico->close();
            
        } else {
            $mensagem_erro = "Erro ao cadastrar produto: " . $stmt->error;
        }
        $stmt->close();
    } else {
        $mensagem_erro = implode("<br>", $erros);
    }
}

// Processar atualização de estoque
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['atualizar_estoque'])) {
    $produto_id = intval($_POST['produto_id']);
    $quantidade = floatval(str_replace(['.', ','], ['', '.'], $_POST['quantidade']));
    $operacao = $_POST['operacao'];
    $motivo = trim($mysqli->real_escape_string($_POST['motivo'] ?? ''));
    
    if ($quantidade <= 0) {
        $mensagem_erro = "A quantidade deve ser maior que zero.";
    } else {
        $mysqli->begin_transaction();
        
        try {
            $stmt = $mysqli->prepare("SELECT quantidade_estoque, nome, estoque_minimo, estoque_maximo FROM produtos WHERE id = ? FOR UPDATE");
            $stmt->bind_param("i", $produto_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $produto = $result->fetch_assoc();
            $stmt->close();
            
            if (!$produto) {
                throw new Exception("Produto não encontrado.");
            }
            
            $estoque_anterior = $produto['quantidade_estoque'];
            $nova_quantidade = $operacao == 'entrada' ? 
                $estoque_anterior + $quantidade : 
                $estoque_anterior - $quantidade;
            
            if ($nova_quantidade < 0) {
                throw new Exception("Quantidade em estoque não pode ser negativa.");
            }
            
            // Verificar limites de estoque
            if ($produto['estoque_maximo'] > 0 && $nova_quantidade > $produto['estoque_maximo'] && $operacao == 'entrada') {
                throw new Exception("Quantidade excede o estoque máximo permitido (" . $produto['estoque_maximo'] . ").");
            }
            
            $stmt = $mysqli->prepare("UPDATE produtos SET quantidade_estoque = ?, data_ultima_movimentacao = NOW() WHERE id = ?");
            $stmt->bind_param("di", $nova_quantidade, $produto_id);
            
            if ($stmt->execute()) {
                // Registrar no histórico
                $stmt_historico = $mysqli->prepare("INSERT INTO historico_estoque (produto_id, tipo_movimento, quantidade, estoque_anterior, estoque_atual, motivo, usuario_id) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $usuario_id = $_SESSION['usuario_id'] ?? 1;
                $stmt_historico->bind_param("isdidss", $produto_id, $operacao, $quantidade, $estoque_anterior, $nova_quantidade, $motivo, $usuario_id);
                $stmt_historico->execute();
                $stmt_historico->close();
                
                $mysqli->commit();
                $mensagem_sucesso = "Estoque atualizado com sucesso!";
                
                // Verificar alertas de estoque
                if ($nova_quantidade <= $produto['estoque_minimo']) {
                    $mensagem_alerta = "ALERTA: Estoque do produto está abaixo do mínimo!";
                }
                
            } else {
                throw new Exception("Erro ao atualizar estoque: " . $stmt->error);
            }
            $stmt->close();
        } catch (Exception $e) {
            $mysqli->rollback();
            $mensagem_erro = $e->getMessage();
        }
    }
}

// Processar edição rápida
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['edicao_rapida'])) {
    $produto_id = intval($_POST['produto_id']);
    $campo = $_POST['campo'];
    $valor = $_POST['valor'];
    
    $campos_permitidos = ['preco_venda', 'estoque_minimo', 'estoque_maximo', 'localizacao'];
    
    if (in_array($campo, $campos_permitidos)) {
        if ($campo == 'preco_venda') {
            $valor = floatval(str_replace(['.', ','], ['', '.'], $valor));
        }
        
        $stmt = $mysqli->prepare("UPDATE produtos SET $campo = ? WHERE id = ?");
        $stmt->bind_param("si", $valor, $produto_id);
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Campo atualizado com sucesso!']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Erro ao atualizar: ' . $stmt->error]);
        }
        $stmt->close();
    }
    exit;
}

// Obter lista de categorias
$categorias = [];
$result = $mysqli->query("SELECT id, nome, descricao FROM categorias WHERE ativo = 1 ORDER BY nome");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $categorias[] = $row;
    }
}

// Obter lista de produtos com mais informações
$produtos = [];
$query = "SELECT p.*, c.nome as categoria_nome,
          (p.quantidade_estoque * p.preco_compra) as valor_estoque,
          (p.quantidade_estoque * p.preco_venda) as valor_venda,
          (SELECT SUM(quantidade) FROM historico_estoque WHERE produto_id = p.id AND tipo_movimento = 'saida' AND DATE(data_movimento) = CURDATE()) as vendas_hoje
          FROM produtos p 
          JOIN categorias c ON p.categoria_id = c.id 
          WHERE p.ativo = TRUE 
          ORDER BY p.nome";
$result = $mysqli->query($query);
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $produtos[] = $row;
    }
}

// Estatísticas
$estatisticas = $mysqli->query("
    SELECT 
        COUNT(*) as total_produtos,
        SUM(quantidade_estoque) as total_estoque,
        SUM(quantidade_estoque * preco_compra) as valor_total_estoque,
        SUM(quantidade_estoque * preco_venda) as valor_total_venda,
        COUNT(CASE WHEN quantidade_estoque = 0 THEN 1 END) as produtos_sem_estoque,
        COUNT(CASE WHEN quantidade_estoque < estoque_minimo THEN 1 END) as produtos_estoque_baixo,
        COUNT(CASE WHEN quantidade_estoque > estoque_maximo THEN 1 END) as produtos_estoque_excesso,
        AVG(preco_venda) as preco_medio_venda,
        SUM(CASE WHEN data_ultima_movimentacao >= DATE_SUB(NOW(), INTERVAL 7 DAY) THEN 1 ELSE 0 END) as produtos_movimentados_semana
    FROM produtos 
    WHERE ativo = TRUE
")->fetch_assoc();

// Produtos com estoque baixo
$produtos_estoque_baixo = $mysqli->query("
    SELECT id, nome, quantidade_estoque, estoque_minimo, tipo_quantidade
    FROM produtos 
    WHERE quantidade_estoque <= estoque_minimo AND ativo = TRUE 
    ORDER BY (quantidade_estoque - estoque_minimo) ASC 
    LIMIT 10
")->fetch_all(MYSQLI_ASSOC);

// Movimentações recentes
$movimentacoes_recentes = $mysqli->query("
    SELECT h.*, p.nome as produto_nome, u.nome as usuario_nome
    FROM historico_estoque h
    JOIN produtos p ON h.produto_id = p.id
    LEFT JOIN usuarios u ON h.usuario_id = u.id
    ORDER BY h.data_movimento DESC
    LIMIT 10
")->fetch_all(MYSQLI_ASSOC);

// Produtos mais vendidos (últimos 30 dias)
$produtos_mais_vendidos = $mysqli->query("
    SELECT p.nome, SUM(h.quantidade) as total_vendido, p.quantidade_estoque
    FROM historico_estoque h
    JOIN produtos p ON h.produto_id = p.id
    WHERE h.tipo_movimento = 'saida' 
    AND h.data_movimento >= DATE_SUB(NOW(), INTERVAL 30 DAY)
    GROUP BY p.id, p.nome, p.quantidade_estoque
    ORDER BY total_vendido DESC
    LIMIT 5
")->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gerenciar Produtos - Sistema Mercearia</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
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

        .quick-actions {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
        }

        .quick-action-btn {
            padding: 0.5rem 1rem;
            border: none;
            border-radius: var(--border-radius);
            background: rgba(255, 255, 255, 0.9);
            color: var(--dark-color);
            font-size: 0.8rem;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            gap: 0.3rem;
        }

        .quick-action-btn:hover {
            background: var(--primary-color);
            color: white;
            transform: translateY(-2px);
        }

        .search-container {
            position: relative;
            max-width: 400px;
        }

        .search-results {
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            background: white;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow-lg);
            max-height: 300px;
            overflow-y: auto;
            z-index: 1000;
            display: none;
        }

        .search-item {
            padding: 0.75rem 1rem;
            border-bottom: 1px solid #e2e8f0;
            cursor: pointer;
            transition: var(--transition);
        }

        .search-item:hover {
            background: #f8fafc;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: var(--border-radius);
            box-shadow: var(--shadow-md);
            padding: 1.5rem;
            text-align: center;
            transition: var(--transition);
            border: 1px solid rgba(255, 255, 255, 0.2);
            position: relative;
            overflow: hidden;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--gradient-primary);
            opacity: 0.7;
        }

        .stat-number {
            font-size: 2rem;
            font-weight: 800;
            margin-bottom: 0.5rem;
        }

        .stat-trend {
            font-size: 0.8rem;
            margin-left: 0.5rem;
        }

        .trend-up { color: var(--success-color); }
        .trend-down { color: var(--danger-color); }

        .tab-container {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: var(--border-radius-lg);
            box-shadow: var(--shadow-md);
            overflow: hidden;
            margin-bottom: 2rem;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .tab-nav {
            display: flex;
            background: var(--light-color);
            border-bottom: 1px solid #e2e8f0;
            flex-wrap: wrap;
        }

        .tab-button {
            flex: 1;
            min-width: 200px;
            padding: 1rem 1.5rem;
            border: none;
            background: transparent;
            color: var(--secondary-color);
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            position: relative;
        }

        .tab-button:hover {
            background: rgba(99, 102, 241, 0.05);
            color: var(--primary-color);
        }

        .tab-button.active {
            background: var(--primary-color);
            color: white;
        }

        .tab-button.active::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: white;
        }

        .tab-badge {
            background: var(--danger-color);
            color: white;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            font-size: 0.7rem;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-left: 0.5rem;
        }

        .tab-content {
            display: none;
            padding: 2rem;
        }

        .tab-content.active {
            display: block;
            animation: fadeInUp 0.5s ease-out;
        }

        .form-container {
            background: rgba(248, 250, 252, 0.8);
            border-radius: var(--border-radius);
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            border-left: 4px solid var(--primary-color);
            position: relative;
        }

        .form-section-icon {
            position: absolute;
            top: 1.5rem;
            right: 1.5rem;
            color: var(--primary-color);
            opacity: 0.3;
            font-size: 2rem;
        }

        .calculadora-preco {
            background: rgba(99, 102, 241, 0.05);
            border-radius: var(--border-radius);
            padding: 1rem;
            margin-top: 1rem;
            border: 1px solid rgba(99, 102, 241, 0.2);
        }

        .edicao-rapida {
            cursor: pointer;
            transition: var(--transition);
        }

        .edicao-rapida:hover {
            background: #f8fafc;
        }

        .campo-editavel {
            border: 1px dashed #cbd5e1;
            border-radius: 4px;
            padding: 0.25rem 0.5rem;
            cursor: text;
        }

        .campo-editavel:focus {
            outline: none;
            border-color: var(--primary-color);
            background: white;
        }

        .product-image {
            width: 50px;
            height: 50px;
            border-radius: 8px;
            object-fit: cover;
            background: #f1f5f9;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #94a3b8;
        }

        .action-buttons {
            display: flex;
            gap: 0.25rem;
        }

        .btn-sm {
            padding: 0.25rem 0.5rem;
            font-size: 0.75rem;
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

        .pulse {
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }

        @media (max-width: 768px) {
            .dashboard-container {
                padding: 10px;
            }

            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .tab-nav {
                flex-direction: column;
            }

            .tab-button {
                min-width: auto;
            }

            .tab-content {
                padding: 1rem;
            }

            .quick-actions {
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <!-- Alertas -->
        <div class="alert-container position-fixed top-0 end-0 p-3" style="z-index: 9999; max-width: 400px;">
            <?php if (isset($mensagem_sucesso)): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <i class="bi bi-check-circle"></i> <?= $mensagem_sucesso ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <?php if (isset($mensagem_erro)): ?>
                <div class="alert alert-danger alert-dismissible fade show">
                    <i class="bi bi-exclamation-circle"></i> <?= $mensagem_erro ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if (isset($mensagem_alerta)): ?>
                <div class="alert alert-warning alert-dismissible fade show">
                    <i class="bi bi-exclamation-triangle"></i> <?= $mensagem_alerta ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if (!empty($produtos_estoque_baixo)): ?>
                <div class="alert alert-warning alert-dismissible fade show">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <i class="bi bi-exclamation-triangle"></i>
                            <strong>Alerta de Estoque Baixo</strong>
                            <span class="badge bg-danger ms-2"><?= count($produtos_estoque_baixo) ?></span>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <div class="mt-2">
                        <?php foreach (array_slice($produtos_estoque_baixo, 0, 3) as $produto): ?>
                            <div class="mb-1">
                                <small><?= htmlspecialchars($produto['nome']) ?>: 
                                    <span class="fw-bold text-danger"><?= $produto['quantidade_estoque'] ?></span> 
                                    <?= $produto['tipo_quantidade'] ?> (mín: <?= $produto['estoque_minimo'] ?>)
                                </small>
                            </div>
                        <?php endforeach; ?>
                        <?php if (count($produtos_estoque_baixo) > 3): ?>
                            <small class="text-muted">+<?= count($produtos_estoque_baixo) - 3 ?> mais...</small>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- Header -->
        <div class="dashboard-header fade-in-up">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <div class="welcome-section">
                        <h1>Gerenciar Produtos 📦</h1>
                        <p class="text-muted mb-2">Cadastro, estoque e controle de produtos</p>
                        <div class="quick-actions">
                            <button class="quick-action-btn" onclick="produtoManager.scanCodigoBarras()">
                                <i class="bi bi-upc-scan"></i> Scanner
                            </button>
                            <button class="quick-action-btn" onclick="produtoManager.importarProdutos()">
                                <i class="bi bi-upload"></i> Importar
                            </button>
                            <button class="quick-action-btn" onclick="produtoManager.gerarEtiquetas()">
                                <i class="bi bi-tag"></i> Etiquetas
                            </button>
                            <button class="quick-action-btn" onclick="produtoManager.backupDados()">
                                <i class="bi bi-cloud-arrow-down"></i> Backup
                            </button>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="d-flex justify-content-end align-items-center gap-2 flex-wrap">
                        <div class="search-container">
                            <input type="text" class="form-control" placeholder="Buscar produtos..." 
                                   id="searchInput" oninput="produtoManager.buscarProdutos(this.value)">
                            <div class="search-results" id="searchResults"></div>
                        </div>
                        <a href="dashboard.php" class="btn btn-outline-secondary">
                            <i class="bi bi-arrow-left"></i> Voltar
                        </a>
                        <a href="relatorios_estoque.php" class="btn btn-primary">
                            <i class="bi bi-graph-up"></i> Relatórios
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Estatísticas Rápidas -->
        <div class="stats-grid fade-in-up">
            <div class="stat-card total">
                <div class="stat-number"><?= number_format($estatisticas['total_produtos']) ?></div>
                <div>Total de Produtos</div>
                <small class="text-muted"><?= $estatisticas['produtos_movimentados_semana'] ?> movimentados esta semana</small>
            </div>
            <div class="stat-card estoque">
                <div class="stat-number"><?= number_format($estatisticas['total_estoque'] ?? 0, 0, ',', '.') ?></div>
                <div>Itens em Estoque</div>
                <small class="text-muted">Valor: MZN <?= number_format($estatisticas['valor_total_estoque'] ?? 0, 2, ',', '.') ?></small>
            </div>
            <div class="stat-card valor">
                <div class="stat-number"><?= number_format($estatisticas['valor_total_venda'] ?? 0, 2, ',', '.') ?></div>
                <div>Valor Potencial</div>
                <small class="text-muted">Preço médio: MZN <?= number_format($estatisticas['preco_medio_venda'] ?? 0, 2, ',', '.') ?></small>
            </div>
            <div class="stat-card alertas">
                <div class="stat-number text-danger"><?= number_format($estatisticas['produtos_sem_estoque'] + $estatisticas['produtos_estoque_baixo']) ?></div>
                <div>Alertas</div>
                <small class="text-muted">
                    <?= $estatisticas['produtos_sem_estoque'] ?> sem estoque + 
                    <?= $estatisticas['produtos_estoque_baixo'] ?> baixo
                </small>
            </div>
        </div>

        <!-- Sistema de Abas -->
        <div class="tab-container fade-in-up">
            <div class="tab-nav">
                <button class="tab-button active" onclick="produtoManager.abrirAba('cadastro')">
                    <i class="bi bi-plus-circle"></i> Cadastrar Produto
                </button>
                <button class="tab-button" onclick="produtoManager.abrirAba('estoque')">
                    <i class="bi bi-arrow-left-right"></i> Movimentar Estoque
                </button>
                <button class="tab-button" onclick="produtoManager.abrirAba('lista')">
                    <i class="bi bi-grid"></i> Todos os Produtos
                    <?php if ($estatisticas['produtos_estoque_baixo'] > 0): ?>
                        <span class="tab-badge"><?= $estatisticas['produtos_estoque_baixo'] ?></span>
                    <?php endif; ?>
                </button>
                <button class="tab-button" onclick="produtoManager.abrirAba('alertas')">
                    <i class="bi bi-exclamation-triangle"></i> Alertas
                    <?php if (count($produtos_estoque_baixo) > 0): ?>
                        <span class="tab-badge"><?= count($produtos_estoque_baixo) ?></span>
                    <?php endif; ?>
                </button>
                <button class="tab-button" onclick="produtoManager.abrirAba('historico')">
                    <i class="bi bi-clock-history"></i> Histórico
                </button>
            </div>

            <!-- Aba: Cadastrar Produto -->
            <div id="cadastro" class="tab-content active">
                <!-- Formulário de cadastro (mantido similar ao anterior, mas mais compacto) -->
                <form method="POST" id="formCadastroProduto" onsubmit="return produtoManager.validarCadastro()">
                    <div class="row">
                        <div class="col-md-8">
                            <div class="form-container">
                                <i class="bi bi-box-seam form-section-icon"></i>
                                <h4><i class="bi bi-box-seam"></i> Informações Básicas</h4>
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Nome do Produto *</label>
                                        <input type="text" class="form-control" name="nome" required 
                                               placeholder="Digite o nome do produto" maxlength="255">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Categoria *</label>
                                        <select class="form-select" name="categoria_id" required>
                                            <option value="">Selecione uma categoria</option>
                                            <?php foreach ($categorias as $categoria): ?>
                                                <option value="<?= $categoria['id'] ?>"><?= htmlspecialchars($categoria['nome']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label">Descrição</label>
                                        <textarea class="form-control" name="descricao" rows="2" 
                                                  placeholder="Descrição do produto" maxlength="500"></textarea>
                                    </div>
                                </div>
                            </div>

                            <div class="form-container">
                                <i class="bi bi-calculator form-section-icon"></i>
                                <h4><i class="bi bi-calculator"></i> Preços e Estoque</h4>
                                <div class="row g-3">
                                    <div class="col-md-4">
                                        <label class="form-label">Preço de Compra (MZN) *</label>
                                        <input type="text" class="form-control" name="preco_compra" required 
                                               oninput="produtoManager.formatarNumero(this); produtoManager.calcularMargem()" placeholder="0,00">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Preço de Venda (MZN) *</label>
                                        <input type="text" class="form-control" name="preco_venda" required 
                                               oninput="produtoManager.formatarNumero(this); produtoManager.calcularMargem()" placeholder="0,00">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Estoque Inicial *</label>
                                        <input type="text" class="form-control" name="quantidade_estoque" required 
                                               oninput="produtoManager.formatarNumero(this)" placeholder="0,00">
                                    </div>
                                </div>

                                <!-- Calculadora de Margem -->
                                <div class="calculadora-preco mt-3">
                                    <h6><i class="bi bi-graph-up"></i> Análise de Rentabilidade</h6>
                                    <div class="row g-2 text-center">
                                        <div class="col-md-3">
                                            <small>Margem</small>
                                            <div id="margemLucro" class="fw-bold text-success">0%</div>
                                        </div>
                                        <div class="col-md-3">
                                            <small>Lucro/Unid.</small>
                                            <div id="lucroUnitario" class="fw-bold text-success">MZN 0,00</div>
                                        </div>
                                        <div class="col-md-3">
                                            <small>Markup</small>
                                            <div id="markup" class="fw-bold text-info">0%</div>
                                        </div>
                                        <div class="col-md-3">
                                            <small>Rentabilidade</small>
                                            <div id="rentabilidade" class="fw-bold text-primary">-</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="form-container">
                                <i class="bi bi-gear form-section-icon"></i>
                                <h4><i class="bi bi-gear"></i> Configurações</h4>
                                
                                <div class="mb-3">
                                    <label class="form-label">Tipo de Quantidade</label>
                                    <select class="form-select" name="tipo_quantidade" required 
                                            onchange="produtoManager.toggleCamposEmbalagem()">
                                        <option value="unidade">Unidade</option>
                                        <option value="caixa">Caixa</option>
                                        <option value="embalagem">Embalagem</option>
                                        <option value="kg">Quilograma</option>
                                        <option value="litro">Litro</option>
                                        <option value="metro">Metro</option>
                                    </select>
                                </div>

                                <div id="campo-quantidade-embalagem" style="display: none;">
                                    <label class="form-label">Qtd. por Embalagem</label>
                                    <input type="number" class="form-control" name="quantidade_por_embalagem" 
                                           min="1" value="1" step="0.01">
                                </div>

                                <div class="row g-2 mb-3">
                                    <div class="col-6">
                                        <label class="form-label">Estoque Mínimo</label>
                                        <input type="text" class="form-control" name="estoque_minimo" 
                                               oninput="produtoManager.formatarNumero(this)" placeholder="0" value="0">
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label">Estoque Máximo</label>
                                        <input type="text" class="form-control" name="estoque_maximo" 
                                               oninput="produtoManager.formatarNumero(this)" placeholder="0" value="0">
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Localização</label>
                                    <input type="text" class="form-control" name="localizacao" 
                                           placeholder="Prateleira, corredor, etc.">
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Fornecedor</label>
                                    <input type="text" class="form-control" name="fornecedor" 
                                           placeholder="Nome do fornecedor">
                                </div>
                            </div>

                            <div class="form-container">
                                <i class="bi bi-qr-code form-section-icon"></i>
                                <h4><i class="bi bi-qr-code"></i> Identificação</h4>
                                
                                <div class="mb-3">
                                    <label class="form-label">Código de Barras</label>
                                    <div class="input-group">
                                        <input type="text" class="form-control" name="codigo_barras" 
                                               placeholder="Código de barras" maxlength="13">
                                        <button type="button" class="btn btn-outline-secondary" onclick="produtoManager.gerarCodigoBarras()">
                                            <i class="bi bi-shuffle"></i>
                                        </button>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Série do Produto</label>
                                    <input type="text" class="form-control" name="serie_produto" 
                                           placeholder="Código ou série">
                                </div>

                                <div id="campo-serie-embalagem" style="display: none;">
                                    <label class="form-label">Série da Embalagem</label>
                                    <input type="text" class="form-control" name="serie_embalagem" 
                                           placeholder="Código da embalagem">
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="text-center mt-4">
                        <button type="button" class="btn btn-secondary me-2" onclick="produtoManager.limparFormulario()">
                            <i class="bi bi-arrow-clockwise"></i> Limpar
                        </button>
                        <button type="submit" name="cadastrar_produto" class="btn btn-primary btn-lg">
                            <i class="bi bi-save"></i> Cadastrar Produto
                        </button>
                    </div>
                </form>
            </div>

            <!-- Aba: Movimentar Estoque -->
            <div id="estoque" class="tab-content">
                <div class="row">
                    <div class="col-md-8">
                        <div class="form-container">
                            <h4><i class="bi bi-arrow-left-right"></i> Movimentação de Estoque</h4>
                            <form method="POST" id="formMovimentacaoEstoque" onsubmit="return produtoManager.validarMovimentacao()">
                                <div class="row g-3">
                                    <div class="col-md-5">
                                        <label class="form-label">Produto *</label>
                                        <select class="form-select" name="produto_id" required 
                                                onchange="produtoManager.carregarInfoProduto()">
                                            <option value="">Selecione um produto</option>
                                            <?php foreach ($produtos as $produto): 
                                                $status = ProdutoManager::getStatusEstoque($produto['quantidade_estoque'], $produto['estoque_minimo'], $produto['estoque_maximo']);
                                            ?>
                                                <option value="<?= $produto['id'] ?>" 
                                                        data-estoque="<?= $produto['quantidade_estoque'] ?>"
                                                        data-tipo="<?= $produto['tipo_quantidade'] ?>"
                                                        data-minimo="<?= $produto['estoque_minimo'] ?>"
                                                        data-maximo="<?= $produto['estoque_maximo'] ?>">
                                                    <?= htmlspecialchars($produto['nome']) ?> 
                                                    <span class="badge <?= $status['badge'] ?>">
                                                        <?= $produto['quantidade_estoque'] ?> <?= $produto['tipo_quantidade'] ?>
                                                    </span>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label">Operação *</label>
                                        <select class="form-select" name="operacao" required 
                                                onchange="produtoManager.atualizarInterfaceEstoque()">
                                            <option value="entrada">Entrada</option>
                                            <option value="saida">Saída</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Quantidade *</label>
                                        <input type="text" class="form-control" name="quantidade" required 
                                               oninput="produtoManager.formatarNumero(this); produtoManager.atualizarInterfaceEstoque()" placeholder="0,00">
                                    </div>
                                </div>

                                <div class="row g-3 mt-2">
                                    <div class="col-12">
                                        <label class="form-label">Motivo da Movimentação</label>
                                        <select class="form-select" name="motivo" onchange="produtoManager.customMotivo(this)">
                                            <option value="">Selecione o motivo...</option>
                                            <option value="Compra">Compra</option>
                                            <option value="Venda">Venda</option>
                                            <option value="Ajuste de Estoque">Ajuste de Estoque</option>
                                            <option value="Devolução">Devolução</option>
                                            <option value="Perda">Perda</option>
                                            <option value="Transferência">Transferência</option>
                                            <option value="custom">Outro (especificar)...</option>
                                        </select>
                                        <input type="text" class="form-control mt-2" id="customMotivo" 
                                               placeholder="Digite o motivo" style="display: none;">
                                    </div>
                                </div>

                                <div id="previsao-estoque" class="mt-3 p-3 bg-light rounded" style="display: none;">
                                    <h6><i class="bi bi-graph-up"></i> Previsão do Estoque</h6>
                                    <div class="row text-center">
                                        <div class="col-md-3">
                                            <small>Estoque Atual</small>
                                            <div id="estoque-atual" class="fw-bold fs-5"></div>
                                        </div>
                                        <div class="col-md-3">
                                            <small>Movimentação</small>
                                            <div id="movimentacao" class="fw-bold fs-5"></div>
                                        </div>
                                        <div class="col-md-3">
                                            <small>Novo Estoque</small>
                                            <div id="novo-estoque" class="fw-bold fs-5"></div>
                                        </div>
                                        <div class="col-md-3">
                                            <small>Status</small>
                                            <div id="status-estoque" class="fw-bold fs-5"></div>
                                        </div>
                                    </div>
                                </div>

                                <div class="text-end mt-4">
                                    <button type="submit" name="atualizar_estoque" class="btn btn-primary btn-lg">
                                        <i class="bi bi-check-circle"></i> Confirmar Movimentação
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <!-- Movimentações Rápidas -->
                        <div class="form-container">
                            <h4><i class="bi bi-lightning"></i> Movimentações Rápidas</h4>
                            <div class="d-grid gap-2">
                                <button type="button" class="btn btn-outline-primary" onclick="produtoManager.movimentacaoRapida('entrada', 1)">
                                    <i class="bi bi-plus-circle"></i> Entrada +1
                                </button>
                                <button type="button" class="btn btn-outline-primary" onclick="produtoManager.movimentacaoRapida('entrada', 10)">
                                    <i class="bi bi-plus-circle"></i> Entrada +10
                                </button>
                                <button type="button" class="btn btn-outline-danger" onclick="produtoManager.movimentacaoRapida('saida', 1)">
                                    <i class="bi bi-dash-circle"></i> Saída -1
                                </button>
                                <button type="button" class="btn btn-outline-danger" onclick="produtoManager.movimentacaoRapida('saida', 10)">
                                    <i class="bi bi-dash-circle"></i> Saída -10
                                </button>
                            </div>
                        </div>

                        <!-- Últimas Movimentações -->
                        <div class="form-container">
                            <h4><i class="bi bi-clock-history"></i> Últimas Movimentações</h4>
                            <div style="max-height: 300px; overflow-y: auto;">
                                <?php foreach ($movimentacoes_recentes as $mov): ?>
                                    <div class="border-bottom pb-2 mb-2">
                                        <div class="d-flex justify-content-between">
                                            <small class="fw-bold"><?= htmlspecialchars($mov['produto_nome']) ?></small>
                                            <small class="<?= $mov['tipo_movimento'] == 'entrada' ? 'text-success' : 'text-danger' ?>">
                                                <?= $mov['tipo_movimento'] == 'entrada' ? '+' : '-' ?><?= $mov['quantidade'] ?>
                                            </small>
                                        </div>
                                        <small class="text-muted"><?= date('H:i', strtotime($mov['data_movimento'])) ?> • <?= $mov['motivo'] ?></small>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Aba: Lista de Produtos -->
            <div id="lista" class="tab-content">
                <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                    <h4><i class="bi bi-grid"></i> Todos os Produtos (<?= count($produtos) ?>)</h4>
                    <div class="d-flex gap-2 flex-wrap">
                        <input type="text" class="form-control" placeholder="Buscar produto..." 
                               style="width: 250px;" oninput="produtoManager.filtrarProdutos(this.value)">
                        <select class="form-select" style="width: 180px;" onchange="produtoManager.filtrarPorStatus(this.value)">
                            <option value="">Todos os status</option>
                            <option value="normal">Estoque Normal</option>
                            <option value="baixo">Estoque Baixo</option>
                            <option value="critico">Estoque Crítico</option>
                            <option value="excesso">Estoque em Excesso</option>
                            <option value="sem-estoque">Sem Estoque</option>
                        </select>
                        <select class="form-select" style="width: 180px;" onchange="produtoManager.filtrarPorCategoria(this.value)">
                            <option value="">Todas categorias</option>
                            <?php foreach ($categorias as $categoria): ?>
                                <option value="<?= $categoria['id'] ?>"><?= htmlspecialchars($categoria['nome']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button class="btn btn-outline-primary" onclick="produtoManager.exportarLista()">
                            <i class="bi bi-download"></i> Exportar
                        </button>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="table-light">
                            <tr>
                                <th width="50">ID</th>
                                <th>Produto</th>
                                <th width="120">Categoria</th>
                                <th width="120">Estoque</th>
                                <th width="100">Compra</th>
                                <th width="100">Venda</th>
                                <th width="80">Margem</th>
                                <th width="100">Status</th>
                                <th width="100">Localização</th>
                                <th width="120">Ações</th>
                            </tr>
                        </thead>
                        <tbody id="tabela-produtos">
                            <?php foreach ($produtos as $produto): 
                                $margem = (($produto['preco_venda'] - $produto['preco_compra']) / $produto['preco_compra']) * 100;
                                $status = ProdutoManager::getStatusEstoque($produto['quantidade_estoque'], $produto['estoque_minimo'], $produto['estoque_maximo']);
                                $corMargem = $margem >= 30 ? 'text-success' : ($margem >= 15 ? 'text-warning' : 'text-danger');
                            ?>
                            <tr data-status="<?= $status['tipo'] ?>" data-categoria="<?= $produto['categoria_id'] ?>">
                                <td class="fw-bold">#<?= $produto['id'] ?></td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="product-image me-2">
                                            <i class="bi bi-box"></i>
                                        </div>
                                        <div>
                                            <div class="fw-bold"><?= htmlspecialchars($produto['nome']) ?></div>
                                            <?php if ($produto['codigo_barras']): ?>
                                                <small class="text-muted"><?= $produto['codigo_barras'] ?></small>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>
                                <td><?= htmlspecialchars($produto['categoria_nome']) ?></td>
                                <td>
                                    <div class="d-flex align-items-center gap-1">
                                        <span class="badge <?= $status['badge'] ?>">
                                            <?= number_format($produto['quantidade_estoque'], 2, ',', '.') ?>
                                        </span>
                                        <small class="text-muted"><?= $produto['tipo_quantidade'] ?></small>
                                    </div>
                                    <?php if ($produto['vendas_hoje']): ?>
                                        <small class="text-success">+<?= $produto['vendas_hoje'] ?> hoje</small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="edicao-rapida" data-id="<?= $produto['id'] ?>" data-campo="preco_compra">
                                        MZN <?= number_format($produto['preco_compra'], 2, ',', '.') ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="edicao-rapida campo-editavel" data-id="<?= $produto['id'] ?>" data-campo="preco_venda" contenteditable="true">
                                        <?= number_format($produto['preco_venda'], 2, ',', '.') ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="fw-bold <?= $corMargem ?>">
                                        <?= number_format($margem, 1) ?>%
                                    </span>
                                </td>
                                <td>
                                    <span class="badge <?= $status['badge'] ?>">
                                        <i class="bi <?= $status['icone'] ?>"></i> <?= $status['texto'] ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="edicao-rapida campo-editavel" data-id="<?= $produto['id'] ?>" data-campo="localizacao" contenteditable="true">
                                        <?= $produto['localizacao'] ?: 'N/D' ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <button class="btn btn-sm btn-outline-primary" 
                                                onclick="produtoManager.editarProduto(<?= $produto['id'] ?>)">
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                        <button class="btn btn-sm btn-outline-info"
                                                onclick="produtoManager.verDetalhes(<?= $produto['id'] ?>)">
                                            <i class="bi bi-eye"></i>
                                        </button>
                                        <button class="btn btn-sm btn-outline-warning"
                                                onclick="produtoManager.movimentarProduto(<?= $produto['id'] ?>)">
                                            <i class="bi bi-arrow-left-right"></i>
                                        </button>
                                        <button class="btn btn-sm btn-outline-danger"
                                                onclick="produtoManager.excluirProduto(<?= $produto['id'] ?>)">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Paginação -->
                <nav>
                    <ul class="pagination justify-content-center">
                        <li class="page-item disabled"><a class="page-link" href="#">Anterior</a></li>
                        <li class="page-item active"><a class="page-link" href="#">1</a></li>
                        <li class="page-item"><a class="page-link" href="#">2</a></li>
                        <li class="page-item"><a class="page-link" href="#">3</a></li>
                        <li class="page-item"><a class="page-link" href="#">Próxima</a></li>
                    </ul>
                </nav>
            </div>

            <!-- Aba: Alertas -->
            <div id="alertas" class="tab-content">
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-container">
                            <h4 class="text-danger"><i class="bi bi-exclamation-triangle"></i> Produtos com Estoque Baixo</h4>
                            <?php if (!empty($produtos_estoque_baixo)): ?>
                                <div class="list-group">
                                    <?php foreach ($produtos_estoque_baixo as $produto): ?>
                                        <div class="list-group-item list-group-item-danger">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <div>
                                                    <h6 class="mb-1"><?= htmlspecialchars($produto['nome']) ?></h6>
                                                    <small>Estoque: <?= $produto['quantidade_estoque'] ?> <?= $produto['tipo_quantidade'] ?> | Mínimo: <?= $produto['estoque_minimo'] ?></small>
                                                </div>
                                                <button class="btn btn-sm btn-primary" onclick="produtoManager.movimentarProduto(<?= $produto['id'] ?>)">
                                                    Repor
                                                </button>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <div class="text-center text-muted py-4">
                                    <i class="bi bi-check-circle display-4 text-success"></i>
                                    <p class="mt-3">Nenhum alerta de estoque baixo no momento.</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="form-container">
                            <h4><i class="bi bi-graph-up"></i> Produtos Mais Vendidos</h4>
                            <?php if (!empty($produtos_mais_vendidos)): ?>
                                <div class="list-group">
                                    <?php foreach ($produtos_mais_vendidos as $produto): ?>
                                        <div class="list-group-item">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <div>
                                                    <h6 class="mb-1"><?= htmlspecialchars($produto['nome']) ?></h6>
                                                    <small>Vendas: <?= $produto['total_vendido'] ?> unidades</small>
                                                </div>
                                                <span class="badge bg-success"><?= $produto['total_vendido'] ?></span>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <div class="text-center text-muted py-4">
                                    <i class="bi bi-info-circle display-4"></i>
                                    <p class="mt-3">Sem dados de vendas disponíveis.</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Aba: Histórico -->
            <div id="historico" class="tab-content">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h4><i class="bi bi-clock-history"></i> Histórico de Movimentações</h4>
                    <div class="d-flex gap-2">
                        <input type="date" class="form-control" id="dataInicio">
                        <input type="date" class="form-control" id="dataFim">
                        <button class="btn btn-primary" onclick="produtoManager.filtrarHistorico()">
                            <i class="bi bi-filter"></i> Filtrar
                        </button>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="table-light">
                            <tr>
                                <th>Data/Hora</th>
                                <th>Produto</th>
                                <th>Tipo</th>
                                <th>Quantidade</th>
                                <th>Estoque Anterior</th>
                                <th>Estoque Atual</th>
                                <th>Motivo</th>
                                <th>Usuário</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($movimentacoes_recentes as $mov): ?>
                                <tr>
                                    <td><?= date('d/m/Y H:i', strtotime($mov['data_movimento'])) ?></td>
                                    <td><?= htmlspecialchars($mov['produto_nome']) ?></td>
                                    <td>
                                        <span class="badge <?= $mov['tipo_movimento'] == 'entrada' ? 'bg-success' : 'bg-danger' ?>">
                                            <?= $mov['tipo_movimento'] == 'entrada' ? 'Entrada' : 'Saída' ?>
                                        </span>
                                    </td>
                                    <td class="fw-bold <?= $mov['tipo_movimento'] == 'entrada' ? 'text-success' : 'text-danger' ?>">
                                        <?= $mov['tipo_movimento'] == 'entrada' ? '+' : '' ?><?= $mov['quantidade'] ?>
                                    </td>
                                    <td><?= $mov['estoque_anterior'] ?></td>
                                    <td><?= $mov['estoque_atual'] ?></td>
                                    <td><?= $mov['motivo'] ?></td>
                                    <td><?= $mov['usuario_nome'] ?? 'Sistema' ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal de Scanner -->
    <div class="modal fade" id="scannerModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-upc-scan"></i> Scanner de Código de Barras</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body text-center">
                    <div id="scanner-container" style="width: 100%; height: 300px; background: #f8f9fa; border-radius: 8px; display: flex; align-items: center; justify-content: center;">
                        <div class="text-muted">
                            <i class="bi bi-camera display-4"></i>
                            <p>Área do Scanner</p>
                        </div>
                    </div>
                    <div class="mt-3">
                        <input type="text" class="form-control" id="codigoManual" placeholder="Ou digite o código manualmente">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-primary" onclick="produtoManager.processarCodigoBarras()">Processar</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html5-qrcode/2.3.4/html5-qrcode.min.js"></script>
    <script>
        // Sistema Avançado de Gerenciamento de Produtos
        class ProdutoManager {
            constructor() {
                this.scanner = null;
                this.init();
            }

            init() {
                this.calcularMargem();
                this.bindEvents();
                this.inicializarMascaras();
                this.inicializarEdicaoRapida();
            }

            bindEvents() {
                // Atalhos de teclado
                document.addEventListener('keydown', (e) => {
                    if (e.ctrlKey || e.metaKey) {
                        switch(e.key) {
                            case '1': e.preventDefault(); this.abrirAba('cadastro'); break;
                            case '2': e.preventDefault(); this.abrirAba('estoque'); break;
                            case '3': e.preventDefault(); this.abrirAba('lista'); break;
                            case '4': e.preventDefault(); this.abrirAba('alertas'); break;
                            case '5': e.preventDefault(); this.abrirAba('historico'); break;
                            case 'n': e.preventDefault(); this.abrirAba('cadastro'); break;
                            case 's': e.preventDefault(); this.scanCodigoBarras(); break;
                        }
                    }
                });

                // Auto-save
                setInterval(() => {
                    this.salvarRascunho();
                }, 30000);
            }

            abrirAba(abaNome) {
                document.querySelectorAll('.tab-content').forEach(aba => aba.classList.remove('active'));
                document.querySelectorAll('.tab-button').forEach(botao => botao.classList.remove('active'));
                
                document.getElementById(abaNome).classList.add('active');
                document.querySelector(`.tab-button:nth-child(${this.getTabIndex(abaNome)})`).classList.add('active');
            }

            getTabIndex(abaNome) {
                const tabs = ['cadastro', 'estoque', 'lista', 'alertas', 'historico'];
                return tabs.indexOf(abaNome) + 1;
            }

            // ... (outros métodos mantidos do código anterior)

            // Novas funcionalidades
            scanCodigoBarras() {
                const modal = new bootstrap.Modal(document.getElementById('scannerModal'));
                modal.show();
                
                // Inicializar scanner (simulação)
                setTimeout(() => {
                    this.mostrarToast('Scanner inicializado. Aponte para o código de barras.', 'info');
                }, 1000);
            }

            processarCodigoBarras() {
                const codigo = document.getElementById('codigoManual').value || '7891234567890';
                if (codigo) {
                    // Verificar se o produto já existe
                    fetch(`verificar_codigo_barras.php?codigo=${codigo}`)
                        .then(response => response.json())
                        .then(data => {
                            if (data.existe) {
                                this.mostrarToast('Produto encontrado: ' + data.produto.nome, 'success');
                                this.preencherFormularioCodigo(data.produto);
                            } else {
                                document.querySelector('[name="codigo_barras"]').value = codigo;
                                this.mostrarToast('Código de barras definido. Continue o cadastro.', 'info');
                            }
                        });
                    
                    bootstrap.Modal.getInstance(document.getElementById('scannerModal')).hide();
                }
            }

            preencherFormularioCodigo(produto) {
                // Preencher formulário com dados do produto
                document.querySelector('[name="nome"]').value = produto.nome;
                document.querySelector('[name="categoria_id"]').value = produto.categoria_id;
                // ... preencher outros campos
            }

            gerarCodigoBarras() {
                // Gerar código EAN-13 aleatório
                const codigo = '789' + Math.random().toString().slice(2, 11).padEnd(9, '0');
                document.querySelector('[name="codigo_barras"]').value = codigo;
                this.mostrarToast('Código de barras gerado: ' + codigo, 'success');
            }

            buscarProdutos(termo) {
                if (termo.length < 2) {
                    document.getElementById('searchResults').style.display = 'none';
                    return;
                }

                fetch(`buscar_produtos.php?q=${encodeURIComponent(termo)}`)
                    .then(response => response.json())
                    .then(produtos => {
                        const results = document.getElementById('searchResults');
                        results.innerHTML = '';
                        
                        if (produtos.length > 0) {
                            produtos.forEach(produto => {
                                const div = document.createElement('div');
                                div.className = 'search-item';
                                div.innerHTML = `
                                    <div class="fw-bold">${produto.nome}</div>
                                    <small class="text-muted">Estoque: ${produto.quantidade_estoque} | MZN ${produto.preco_venda}</small>
                                `;
                                div.onclick = () => this.selecionarProdutoBusca(produto);
                                results.appendChild(div);
                            });
                            results.style.display = 'block';
                        } else {
                            results.style.display = 'none';
                        }
                    });
            }

            selecionarProdutoBusca(produto) {
                document.getElementById('searchInput').value = produto.nome;
                document.getElementById('searchResults').style.display = 'none';
                
                // Preencher formulário de movimentação
                document.querySelector('[name="produto_id"]').value = produto.id;
                this.carregarInfoProduto();
                this.abrirAba('estoque');
            }

            movimentacaoRapida(operacao, quantidade) {
                const produtoSelect = document.querySelector('[name="produto_id"]');
                if (!produtoSelect.value) {
                    this.mostrarToast('Selecione um produto primeiro', 'warning');
                    return;
                }

                document.querySelector('[name="operacao"]').value = operacao;
                document.querySelector('[name="quantidade"]').value = quantidade;
                document.querySelector('[name="motivo"]').value = 'Movimentação Rápida';
                
                this.atualizarInterfaceEstoque();
                setTimeout(() => {
                    document.getElementById('formMovimentacaoEstoque').submit();
                }, 500);
            }

            customMotivo(select) {
                const customInput = document.getElementById('customMotivo');
                if (select.value === 'custom') {
                    customInput.style.display = 'block';
                    customInput.required = true;
                } else {
                    customInput.style.display = 'none';
                    customInput.required = false;
                    document.querySelector('[name="motivo"]').value = select.value;
                }
            }

            inicializarEdicaoRapida() {
                document.addEventListener('click', (e) => {
                    if (e.target.classList.contains('edicao-rapida')) {
                        this.ativarEdicaoRapida(e.target);
                    }
                });

                document.addEventListener('blur', (e) => {
                    if (e.target.classList.contains('campo-editavel')) {
                        this.salvarEdicaoRapida(e.target);
                    }
                }, true);
            }

            ativarEdicaoRapida(elemento) {
                elemento.setAttribute('contenteditable', 'true');
                elemento.focus();
            }

            salvarEdicaoRapida(elemento) {
                const id = elemento.getAttribute('data-id');
                const campo = elemento.getAttribute('data-campo');
                const valor = elemento.textContent.trim();

                fetch('produtos.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `edicao_rapida=true&produto_id=${id}&campo=${campo}&valor=${encodeURIComponent(valor)}`
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        this.mostrarToast('Campo atualizado com sucesso!', 'success');
                    } else {
                        this.mostrarToast('Erro ao atualizar: ' + data.message, 'danger');
                        // Reverter valor
                        elemento.textContent = elemento.getAttribute('data-valor-original');
                    }
                });
            }

            movimentarProduto(id) {
                document.querySelector('[name="produto_id"]').value = id;
                this.carregarInfoProduto();
                this.abrirAba('estoque');
                document.querySelector('[name="quantidade"]').focus();
            }

            filtrarPorCategoria(categoriaId) {
                const linhas = document.querySelectorAll('#tabela-produtos tr');
                linhas.forEach(linha => {
                    if (!categoriaId || linha.getAttribute('data-categoria') == categoriaId) {
                        linha.style.display = '';
                    } else {
                        linha.style.display = 'none';
                    }
                });
            }

            filtrarHistorico() {
                const inicio = document.getElementById('dataInicio').value;
                const fim = document.getElementById('dataFim').value;
                this.mostrarToast(`Filtrando histórico de ${inicio} até ${fim}`, 'info');
                // Implementar filtro AJAX
            }

            importarProdutos() {
                this.mostrarToast('Iniciando importação de produtos...', 'info');
                // Abrir modal de importação
            }

            gerarEtiquetas() {
                this.mostrarToast('Gerando etiquetas...', 'info');
                window.open('gerar_etiquetas.php', '_blank');
            }

            backupDados() {
                this.mostrarToast('Criando backup dos dados...', 'info');
                window.open('backup_produtos.php', '_blank');
            }

            // ... (manter outros métodos existentes)
        }

        // Inicializar
        const produtoManager = new ProdutoManager();

        // Atalhos de teclado
        document.addEventListener('keydown', (e) => {
            if (e.key === 'F1') {
                e.preventDefault();
                produtoManager.mostrarToast(`
                    <strong>Atalhos do Teclado:</strong><br>
                    Ctrl+1 - Cadastrar Produto<br>
                    Ctrl+2 - Movimentar Estoque<br>
                    Ctrl+3 - Lista de Produtos<br>
                    Ctrl+4 - Alertas<br>
                    Ctrl+5 - Histórico<br>
                    Ctrl+N - Novo Produto<br>
                    Ctrl+S - Scanner<br>
                    F1 - Ajuda
                `, 'info', 8000);
            }
        });
    </script>
</body>
</html>