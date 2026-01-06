<?php
session_start();
require 'db.php';
/*
if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit();
}
*/

// Processar formulário de cadastro
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['cadastrar_produto'])) {
    // Validação e sanitização melhoradas
    $nome = trim($mysqli->real_escape_string($_POST['nome']));
    $categoria_id = intval($_POST['categoria_id']);
    $descricao = trim($mysqli->real_escape_string($_POST['descricao']));
    $tipo_quantidade = $mysqli->real_escape_string($_POST['tipo_quantidade']);
    $quantidade_por_embalagem = $tipo_quantidade == 'unidade' ? 1 : intval($_POST['quantidade_por_embalagem']);
    
    // Validação de números com tratamento de locale
    $quantidade_estoque = floatval(str_replace(['.', ','], ['', '.'], $_POST['quantidade_estoque']));
    $preco_compra = floatval(str_replace(['.', ','], ['', '.'], $_POST['preco_compra']));
    $preco_venda = floatval(str_replace(['.', ','], ['', '.'], $_POST['preco_venda']));
    
    $serie_produto = trim($mysqli->real_escape_string($_POST['serie_produto']));
    $serie_embalagem = $tipo_quantidade == 'unidade' ? '' : trim($mysqli->real_escape_string($_POST['serie_embalagem']));
    
    // Validações adicionais
    if (empty($nome) || $categoria_id <= 0) {
        $mensagem_erro = "Nome e categoria são obrigatórios.";
    } elseif ($preco_venda <= $preco_compra) {
        $mensagem_erro = "O preço de venda deve ser maior que o preço de compra.";
    } elseif ($quantidade_estoque < 0) {
        $mensagem_erro = "A quantidade em estoque não pode ser negativa.";
    } else {
        $stmt = $mysqli->prepare("INSERT INTO produtos (nome, categoria_id, descricao, tipo_quantidade, quantidade_por_embalagem, quantidade_estoque, preco_compra, preco_venda, serie_produto, serie_embalagem) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sissddddss", $nome, $categoria_id, $descricao, $tipo_quantidade, $quantidade_por_embalagem, $quantidade_estoque, $preco_compra, $preco_venda, $serie_produto, $serie_embalagem);
        
        if ($stmt->execute()) {
            $mensagem_sucesso = "Produto cadastrado com sucesso!";
            $ultimo_id = $stmt->insert_id;
            // registrarLog($_SESSION['usuario_id'], 'Cadastro de Produto', "Cadastrou o produto $nome (ID: $ultimo_id)");
        } else {
            $mensagem_erro = "Erro ao cadastrar produto: " . $stmt->error;
        }
        $stmt->close();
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
        // Obter quantidade atual com transação para evitar race conditions
        $mysqli->begin_transaction();
        
        try {
            $stmt = $mysqli->prepare("SELECT quantidade_estoque, nome FROM produtos WHERE id = ? FOR UPDATE");
            $stmt->bind_param("i", $produto_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $produto = $result->fetch_assoc();
            $stmt->close();
            
            if (!$produto) {
                throw new Exception("Produto não encontrado.");
            }
            
            $nova_quantidade = $operacao == 'entrada' ? 
                $produto['quantidade_estoque'] + $quantidade : 
                $produto['quantidade_estoque'] - $quantidade;
            
            if ($nova_quantidade < 0) {
                throw new Exception("Quantidade em estoque não pode ser negativa.");
            }
            
            $stmt = $mysqli->prepare("UPDATE produtos SET quantidade_estoque = ? WHERE id = ?");
            $stmt->bind_param("di", $nova_quantidade, $produto_id);
            
            if ($stmt->execute()) {
                // Registrar no histórico de movimentações
                $stmt_historico = $mysqli->prepare("INSERT INTO historico_estoque (produto_id, tipo_movimento, quantidade, estoque_anterior, estoque_atual, motivo, usuario_id) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $usuario_id = $_SESSION['usuario_id'] ?? 1; // Temporário
                $stmt_historico->bind_param("isdidss", $produto_id, $operacao, $quantidade, $produto['quantidade_estoque'], $nova_quantidade, $motivo, $usuario_id);
                $stmt_historico->execute();
                $stmt_historico->close();
                
                $mysqli->commit();
                $mensagem_sucesso = "Estoque atualizado com sucesso!";
                $acao = $operacao == 'entrada' ? 'Entrada no Estoque' : 'Saída do Estoque';
                // registrarLog($_SESSION['usuario_id'], $acao, "Atualizou estoque do produto {$produto['nome']}. Nova quantidade: $nova_quantidade");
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

// Obter lista de categorias
$categorias = [];
$result = $mysqli->query("SELECT id, nome FROM categorias WHERE ativo = 1 ORDER BY nome");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $categorias[] = $row;
    }
}

// Obter lista de produtos com mais informações
$produtos = [];
$query = "SELECT p.id, p.nome, c.nome as categoria, p.quantidade_estoque, p.tipo_quantidade, 
          p.quantidade_por_embalagem, p.preco_compra, p.preco_venda, p.serie_produto,
          p.estoque_minimo, p.estoque_maximo, p.data_cadastro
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

// Estatísticas melhoradas
$estatisticas = $mysqli->query("
    SELECT 
        COUNT(*) as total_produtos,
        SUM(quantidade_estoque) as total_estoque,
        SUM(quantidade_estoque * preco_compra) as valor_total_estoque,
        COUNT(CASE WHEN quantidade_estoque = 0 THEN 1 END) as produtos_sem_estoque,
        COUNT(CASE WHEN quantidade_estoque < estoque_minimo THEN 1 END) as produtos_estoque_baixo,
        COUNT(CASE WHEN quantidade_estoque > estoque_maximo THEN 1 END) as produtos_estoque_excesso,
        AVG(preco_venda) as preco_medio_venda,
        SUM(quantidade_estoque * preco_venda) as valor_total_venda
    FROM produtos 
    WHERE ativo = TRUE
")->fetch_assoc();

// Produtos com estoque baixo (para alerta)
$produtos_estoque_baixo = $mysqli->query("
    SELECT nome, quantidade_estoque, estoque_minimo 
    FROM produtos 
    WHERE quantidade_estoque < estoque_minimo AND ativo = TRUE 
    ORDER BY (quantidade_estoque - estoque_minimo) ASC 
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
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
        }

        .stat-number {
            font-size: 2rem;
            font-weight: 800;
            margin-bottom: 0.5rem;
        }

        .stat-card.total .stat-number { color: var(--primary-color); }
        .stat-card.estoque .stat-number { color: var(--success-color); }
        .stat-card.valor .stat-number { color: var(--warning-color); }
        .stat-card.sem-estoque .stat-number { color: var(--danger-color); }
        .stat-card.estoque-baixo .stat-number { color: var(--warning-color); }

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
        }

        .tab-button {
            flex: 1;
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
        }

        .tab-button:hover {
            background: rgba(99, 102, 241, 0.05);
            color: var(--primary-color);
        }

        .tab-button.active {
            background: var(--primary-color);
            color: white;
            box-shadow: 0 2px 0 0 var(--primary-color);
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
        }

        .form-container h3 {
            color: var(--primary-color);
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .form-label {
            font-weight: 600;
            color: var(--dark-color);
            margin-bottom: 0.5rem;
        }

        .form-control, .form-select {
            padding: 0.75rem 1rem;
            border: 2px solid #e2e8f0;
            border-radius: var(--border-radius);
            font-size: 0.9rem;
            transition: var(--transition);
            background: rgba(255, 255, 255, 0.9);
        }

        .form-control:focus, .form-select:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
            background: white;
        }

        .btn {
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: var(--border-radius);
            font-size: 0.9rem;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .btn-primary {
            background: var(--primary-color);
            color: white;
        }

        .btn-primary:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }

        .btn-success {
            background: var(--success-color);
            color: white;
        }

        .btn-warning {
            background: var(--warning-color);
            color: white;
        }

        .table-responsive {
            border-radius: var(--border-radius);
            overflow: hidden;
            box-shadow: var(--shadow-sm);
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            background: white;
        }

        .data-table th {
            background: var(--light-color);
            font-weight: 600;
            color: var(--secondary-color);
            border: none;
            padding: 1rem;
            text-align: left;
        }

        .data-table td {
            padding: 1rem;
            border-bottom: 1px solid #f1f5f9;
            vertical-align: middle;
        }

        .data-table tbody tr {
            transition: var(--transition);
        }

        .data-table tbody tr:hover {
            background: #f8fafc;
        }

        .badge {
            padding: 0.5rem 0.75rem;
            border-radius: var(--border-radius);
            font-size: 0.75rem;
            font-weight: 600;
        }

        .badge-success { background: var(--success-color); color: white; }
        .badge-warning { background: var(--warning-color); color: white; }
        .badge-danger { background: var(--danger-color); color: white; }
        .badge-info { background: var(--info-color); color: white; }

        .calculadora-preco {
            background: rgba(99, 102, 241, 0.05);
            border-radius: var(--border-radius);
            padding: 1rem;
            margin-top: 1rem;
            border: 1px solid rgba(99, 102, 241, 0.2);
        }

        .calculadora-preco h6 {
            color: var(--primary-color);
            margin-bottom: 0.5rem;
        }

        .alert-container {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 9999;
            max-width: 400px;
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

        .alert {
            border-radius: var(--border-radius);
            border: none;
            border-left: 4px solid;
        }

        .alert-success {
            background: #dcfce7;
            border-color: var(--success-color);
            color: #166534;
        }

        .alert-danger {
            background: #fee2e2;
            border-color: var(--danger-color);
            color: #991b1b;
        }

        .alert-warning {
            background: #fef3c7;
            border-color: var(--warning-color);
            color: #92400e;
        }

        .estoque-status {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .estoque-normal { background: #dcfce7; color: #166534; }
        .estoque-baixo { background: #fef3c7; color: #92400e; }
        .estoque-critico { background: #fee2e2; color: #991b1b; }
        .estoque-excesso { background: #dbeafe; color: #1e40af; }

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

            .tab-content {
                padding: 1rem;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <!-- Alertas Fixos -->
        <div class="alert-container">
            <?php if (isset($mensagem_sucesso)): ?>
                <div class="alert alert-success fade-in-up mb-2">
                    <i class="bi bi-check-circle"></i> <?= $mensagem_sucesso ?>
                </div>
            <?php endif; ?>
            
            <?php if (isset($mensagem_erro)): ?>
                <div class="alert alert-danger fade-in-up mb-2">
                    <i class="bi bi-exclamation-circle"></i> <?= $mensagem_erro ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($produtos_estoque_baixo)): ?>
                <div class="alert alert-warning fade-in-up">
                    <i class="bi bi-exclamation-triangle"></i> 
                    <strong>Alerta de Estoque Baixo</strong><br>
                    <?= count($produtos_estoque_baixo) ?> produto(s) com estoque abaixo do mínimo
                </div>
            <?php endif; ?>
        </div>

        <!-- Header -->
        <div class="dashboard-header fade-in-up">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <div class="welcome-section">
                        <h1>Gerenciar Produtos 📦</h1>
                        <p class="text-muted">Cadastro, estoque e controle de produtos</p>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="user-menu justify-content-end">
                        <a href="dashboard.php" class="btn btn-outline me-2">
                            <i class="bi bi-arrow-left"></i> Voltar
                        </a>
                        <a href="relatorios_estoque.php" class="btn btn-primary me-2">
                            <i class="bi bi-graph-up"></i> Relatórios
                        </a>
                        <button type="button" class="btn btn-success" onclick="produtoManager.exportarDados()">
                            <i class="bi bi-download"></i> Exportar
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Estatísticas -->
        <div class="stats-grid fade-in-up">
            <div class="stat-card total">
                <div class="stat-number"><?= number_format($estatisticas['total_produtos']) ?></div>
                <div>Total de Produtos</div>
            </div>
            <div class="stat-card estoque">
                <div class="stat-number"><?= number_format($estatisticas['total_estoque'], 0, ',', '.') ?></div>
                <div>Itens em Estoque</div>
            </div>
            <div class="stat-card valor">
                <div class="stat-number"><?= number_format($estatisticas['valor_total_estoque'], 2, ',', '.') ?></div>
                <div>Valor em Estoque</div>
                <small>MZN</small>
            </div>
            <div class="stat-card sem-estoque">
                <div class="stat-number"><?= number_format($estatisticas['produtos_sem_estoque']) ?></div>
                <div>Sem Estoque</div>
            </div>
            <div class="stat-card estoque-baixo">
                <div class="stat-number"><?= number_format($estatisticas['produtos_estoque_baixo']) ?></div>
                <div>Estoque Baixo</div>
            </div>
        </div>

        <!-- Sistema de Abas -->
        <div class="tab-container fade-in-up">
            <div class="tab-nav">
                <button class="tab-button active" onclick="produtoManager.abrirAba('cadastro')">
                    <i class="bi bi-plus-circle"></i> Cadastrar Produto
                </button>
                <button class="tab-button" onclick="produtoManager.abrirAba('estoque')">
                    <i class="bi bi-arrow-left-right"></i> Atualizar Estoque
                </button>
                <button class="tab-button" onclick="produtoManager.abrirAba('lista')">
                    <i class="bi bi-list-ul"></i> Lista de Produtos
                </button>
            </div>

            <!-- Aba: Cadastrar Produto -->
            <div id="cadastro" class="tab-content active">
                <form method="POST" id="formCadastroProduto" onsubmit="return produtoManager.validarCadastro()">
                    <div class="form-container">
                        <h3><i class="bi bi-box-seam"></i> Informações do Produto</h3>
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
                                <textarea class="form-control" name="descricao" rows="3" 
                                          placeholder="Descrição detalhada do produto" maxlength="500"></textarea>
                            </div>
                        </div>
                    </div>

                    <div class="form-container">
                        <h3><i class="bi bi-calculator"></i> Estoque e Preços</h3>
                        <div class="row g-3">
                            <div class="col-md-3">
                                <label class="form-label">Tipo de Quantidade *</label>
                                <select class="form-select" name="tipo_quantidade" required 
                                        onchange="produtoManager.toggleCamposEmbalagem()">
                                    <option value="unidade">Unidade</option>
                                    <option value="caixa">Caixa</option>
                                    <option value="embalagem">Embalagem</option>
                                    <option value="kg">Quilograma</option>
                                    <option value="litro">Litro</option>
                                </select>
                            </div>
                            <div class="col-md-3" id="campo-quantidade-embalagem" style="display: none;">
                                <label class="form-label">Qtd. por Embalagem</label>
                                <input type="number" class="form-control" name="quantidade_por_embalagem" 
                                       min="1" value="1" step="0.01">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Estoque Inicial *</label>
                                <input type="text" class="form-control" name="quantidade_estoque" required 
                                       oninput="produtoManager.formatarNumero(this)" placeholder="0,00">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Preço de Compra (MZN) *</label>
                                <input type="text" class="form-control" name="preco_compra" required 
                                       oninput="produtoManager.formatarNumero(this); produtoManager.calcularMargem()" placeholder="0,00">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Preço de Venda (MZN) *</label>
                                <input type="text" class="form-control" name="preco_venda" required 
                                       oninput="produtoManager.formatarNumero(this); produtoManager.calcularMargem()" placeholder="0,00">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Estoque Mínimo</label>
                                <input type="text" class="form-control" name="estoque_minimo" 
                                       oninput="produtoManager.formatarNumero(this)" placeholder="0,00" value="0">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Estoque Máximo</label>
                                <input type="text" class="form-control" name="estoque_maximo" 
                                       oninput="produtoManager.formatarNumero(this)" placeholder="0,00" value="0">
                            </div>
                        </div>

                        <!-- Calculadora de Margem -->
                        <div class="calculadora-preco">
                            <h6><i class="bi bi-graph-up"></i> Calculadora de Margem</h6>
                            <div class="row g-2">
                                <div class="col-md-3">
                                    <small>Margem de Lucro:</small>
                                    <div id="margemLucro" class="fw-bold text-success">0%</div>
                                </div>
                                <div class="col-md-3">
                                    <small>Lucro por Unidade:</small>
                                    <div id="lucroUnitario" class="fw-bold text-success">MZN 0,00</div>
                                </div>
                                <div class="col-md-3">
                                    <small>Markup:</small>
                                    <div id="markup" class="fw-bold text-info">0%</div>
                                </div>
                                <div class="col-md-3">
                                    <small>Rentabilidade:</small>
                                    <div id="rentabilidade" class="fw-bold text-primary">-</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="form-container">
                        <h3><i class="bi bi-qr-code"></i> Informações Adicionais</h3>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Código/Série do Produto</label>
                                <input type="text" class="form-control" name="serie_produto" 
                                       placeholder="Código ou série do produto" maxlength="100">
                            </div>
                            <div class="col-md-6" id="campo-serie-embalagem" style="display: none;">
                                <label class="form-label">Código da Embalagem</label>
                                <input type="text" class="form-control" name="serie_embalagem" 
                                       placeholder="Código da embalagem" maxlength="100">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Código de Barras</label>
                                <input type="text" class="form-control" name="codigo_barras" 
                                       placeholder="Código de barras (EAN-13)" maxlength="13">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Fornecedor</label>
                                <input type="text" class="form-control" name="fornecedor" 
                                       placeholder="Nome do fornecedor" maxlength="100">
                            </div>
                        </div>
                    </div>

                    <div class="text-end mt-4">
                        <button type="button" class="btn btn-secondary me-2" onclick="produtoManager.limparFormulario()">
                            <i class="bi bi-arrow-clockwise"></i> Limpar
                        </button>
                        <button type="submit" name="cadastrar_produto" class="btn btn-primary">
                            <i class="bi bi-save"></i> Cadastrar Produto
                        </button>
                    </div>
                </form>
            </div>

            <!-- Aba: Atualizar Estoque -->
            <div id="estoque" class="tab-content">
                <form method="POST" id="formMovimentacaoEstoque" onsubmit="return produtoManager.validarMovimentacao()">
                    <div class="form-container">
                        <h3><i class="bi bi-arrow-left-right"></i> Movimentação de Estoque</h3>
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label">Produto *</label>
                                <select class="form-select" name="produto_id" required 
                                        onchange="produtoManager.carregarInfoProduto()">
                                    <option value="">Selecione um produto</option>
                                    <?php foreach ($produtos as $produto): 
                                        $status = produtoManager.getStatusEstoque($produto['quantidade_estoque'], $produto['estoque_minimo'], $produto['estoque_maximo']);
                                    ?>
                                        <option value="<?= $produto['id'] ?>" 
                                                data-estoque="<?= $produto['quantidade_estoque'] ?>"
                                                data-tipo="<?= $produto['tipo_quantidade'] ?>"
                                                data-minimo="<?= $produto['estoque_minimo'] ?>"
                                                data-maximo="<?= $produto['estoque_maximo'] ?>">
                                            <?= htmlspecialchars($produto['nome']) ?> 
                                            <span class="estoque-status <?= $status['classe'] ?>">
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
                                    <option value="entrada">Entrada no Estoque</option>
                                    <option value="saida">Saída do Estoque</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Quantidade *</label>
                                <input type="text" class="form-control" name="quantidade" required 
                                       oninput="produtoManager.formatarNumero(this); produtoManager.atualizarInterfaceEstoque()" placeholder="0,00">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label">&nbsp;</label>
                                <div id="info-estoque-atual" class="text-muted small"></div>
                            </div>
                        </div>

                        <div class="row g-3 mt-2">
                            <div class="col-12">
                                <label class="form-label">Motivo da Movimentação</label>
                                <input type="text" class="form-control" name="motivo" 
                                       placeholder="Ex: Compra, Venda, Ajuste, etc." maxlength="255">
                            </div>
                        </div>

                        <div id="previsao-estoque" class="mt-3 p-3 bg-light rounded" style="display: none;">
                            <h6><i class="bi bi-graph-up"></i> Previsão do Estoque</h6>
                            <div class="row">
                                <div class="col-md-3">
                                    <small>Estoque Atual:</small>
                                    <div id="estoque-atual" class="fw-bold"></div>
                                </div>
                                <div class="col-md-3">
                                    <small>Movimentação:</small>
                                    <div id="movimentacao" class="fw-bold"></div>
                                </div>
                                <div class="col-md-3">
                                    <small>Novo Estoque:</small>
                                    <div id="novo-estoque" class="fw-bold"></div>
                                </div>
                                <div class="col-md-3">
                                    <small>Status:</small>
                                    <div id="status-estoque" class="fw-bold"></div>
                                </div>
                            </div>
                            <div class="row mt-2">
                                <div class="col-12">
                                    <small>Limites: Mín: <span id="estoque-minimo">0</span> | Máx: <span id="estoque-maximo">0</span></small>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="text-end mt-4">
                        <button type="submit" name="atualizar_estoque" class="btn btn-primary">
                            <i class="bi bi-check-circle"></i> Confirmar Movimentação
                        </button>
                    </div>
                </form>
            </div>

            <!-- Aba: Lista de Produtos -->
            <div id="lista" class="tab-content">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h3><i class="bi bi-grid"></i> Todos os Produtos (<?= count($produtos) ?>)</h3>
                    <div class="d-flex gap-2">
                        <input type="text" class="form-control" placeholder="Buscar produto..." 
                               style="width: 300px;" oninput="produtoManager.filtrarProdutos(this.value)">
                        <select class="form-select" style="width: 200px;" onchange="produtoManager.filtrarPorStatus(this.value)">
                            <option value="">Todos os status</option>
                            <option value="normal">Estoque Normal</option>
                            <option value="baixo">Estoque Baixo</option>
                            <option value="critico">Estoque Crítico</option>
                            <option value="excesso">Estoque em Excesso</option>
                            <option value="sem-estoque">Sem Estoque</option>
                        </select>
                        <button class="btn btn-outline-primary" onclick="produtoManager.exportarLista()">
                            <i class="bi bi-download"></i> Exportar
                        </button>
                    </div>
                </div>

                <?php if (!empty($produtos_estoque_baixo)): ?>
                <div class="alert alert-warning mb-3">
                    <h6><i class="bi bi-exclamation-triangle"></i> Produtos com Estoque Baixo</h6>
                    <div class="row">
                        <?php foreach ($produtos_estoque_baixo as $produto): ?>
                            <div class="col-md-4">
                                <small><?= htmlspecialchars($produto['nome']) ?>: 
                                    <span class="fw-bold"><?= $produto['quantidade_estoque'] ?></span> 
                                    (mín: <?= $produto['estoque_minimo'] ?>)
                                </small>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nome</th>
                                <th>Categoria</th>
                                <th>Estoque</th>
                                <th>Preço Compra</th>
                                <th>Preço Venda</th>
                                <th>Margem</th>
                                <th>Status</th>
                                <th>Cadastro</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody id="tabela-produtos">
                            <?php foreach ($produtos as $produto): 
                                $margem = (($produto['preco_venda'] - $produto['preco_compra']) / $produto['preco_compra']) * 100;
                                $status = produtoManager::getStatusEstoque($produto['quantidade_estoque'], $produto['estoque_minimo'], $produto['estoque_maximo']);
                                $data_cadastro = date('d/m/Y', strtotime($produto['data_cadastro']));
                            ?>
                            <tr data-status="<?= $status['tipo'] ?>">
                                <td><?= $produto['id'] ?></td>
                                <td>
                                    <strong><?= htmlspecialchars($produto['nome']) ?></strong>
                                    <?php if ($produto['serie_produto']): ?>
                                        <br><small class="text-muted"><?= $produto['serie_produto'] ?></small>
                                    <?php endif; ?>
                                </td>
                                <td><?= htmlspecialchars($produto['categoria']) ?></td>
                                <td>
                                    <span class="estoque-status <?= $status['classe'] ?>">
                                        <i class="bi <?= $status['icone'] ?>"></i>
                                        <?= number_format($produto['quantidade_estoque'], 2, ',', '.') ?> 
                                        <?= $produto['tipo_quantidade'] ?>
                                    </span>
                                </td>
                                <td>MZN <?= number_format($produto['preco_compra'], 2, ',', '.') ?></td>
                                <td>MZN <?= number_format($produto['preco_venda'], 2, ',', '.') ?></td>
                                <td>
                                    <span class="fw-bold <?= $margem >= 20 ? 'text-success' : ($margem >= 10 ? 'text-warning' : 'text-danger') ?>">
                                        <?= number_format($margem, 1) ?>%
                                    </span>
                                </td>
                                <td>
                                    <span class="badge <?= $status['badge'] ?>"><?= $status['texto'] ?></span>
                                </td>
                                <td>
                                    <small class="text-muted"><?= $data_cadastro ?></small>
                                </td>
                                <td>
                                    <div class="d-flex gap-1">
                                        <button class="btn btn-sm btn-outline-primary" 
                                                onclick="produtoManager.editarProduto(<?= $produto['id'] ?>)">
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                        <button class="btn btn-sm btn-outline-info"
                                                onclick="produtoManager.verDetalhes(<?= $produto['id'] ?>)">
                                            <i class="bi bi-eye"></i>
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
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Sistema Avançado de Gerenciamento de Produtos
        class ProdutoManager {
            constructor() {
                this.init();
            }

            init() {
                this.calcularMargem();
                this.bindEvents();
                this.inicializarMascaras();
            }

            bindEvents() {
                // Atalhos de teclado
                document.addEventListener('keydown', (e) => {
                    if (e.ctrlKey || e.metaKey) {
                        switch(e.key) {
                            case '1': e.preventDefault(); this.abrirAba('cadastro'); break;
                            case '2': e.preventDefault(); this.abrirAba('estoque'); break;
                            case '3': e.preventDefault(); this.abrirAba('lista'); break;
                            case 'n': e.preventDefault(); this.abrirAba('cadastro'); break;
                        }
                    }
                });

                // Auto-save para formulários longos
                setInterval(() => {
                    this.salvarRascunho();
                }, 30000);
            }

            abrirAba(abaNome) {
                // Esconder todas as abas
                document.querySelectorAll('.tab-content').forEach(aba => {
                    aba.classList.remove('active');
                });
                
                // Remover classe active de todos os botões
                document.querySelectorAll('.tab-button').forEach(botao => {
                    botao.classList.remove('active');
                });
                
                // Mostrar aba selecionada
                document.getElementById(abaNome).classList.add('active');
                
                // Ativar botão correspondente
                event.currentTarget.classList.add('active');
            }

            toggleCamposEmbalagem() {
                const tipo = document.querySelector('[name="tipo_quantidade"]').value;
                const campoQuantidade = document.getElementById('campo-quantidade-embalagem');
                const campoSerie = document.getElementById('campo-serie-embalagem');
                
                if (tipo === 'unidade') {
                    campoQuantidade.style.display = 'none';
                    campoSerie.style.display = 'none';
                } else {
                    campoQuantidade.style.display = 'block';
                    campoSerie.style.display = 'block';
                }
            }

            formatarNumero(input) {
                // Remove caracteres não numéricos, exceto vírgula
                let value = input.value.replace(/[^\d,]/g, '');
                
                // Garante que há apenas uma vírgula
                const parts = value.split(',');
                if (parts.length > 2) {
                    value = parts[0] + ',' + parts.slice(1).join('');
                }
                
                // Formatação automática para valores monetários
                if (input.name.includes('preco')) {
                    if (value.length > 6) {
                        value = value.replace(/(\d)(?=(\d{3})+(?!\d))/g, "$1.");
                    }
                }
                
                input.value = value;
            }

            inicializarMascaras() {
                // Adiciona máscaras para campos numéricos
                const camposNumericos = document.querySelectorAll('input[oninput*="formatarNumero"]');
                camposNumericos.forEach(campo => {
                    campo.addEventListener('blur', function() {
                        if (this.value) {
                            const valor = this.value.replace(/\./g, '').replace(',', '.');
                            this.value = parseFloat(valor).toLocaleString('pt-BR', {
                                minimumFractionDigits: 2,
                                maximumFractionDigits: 2
                            });
                        }
                    });
                });
            }

            calcularMargem() {
                const precoCompra = this.parseFloatBr(document.querySelector('[name="preco_compra"]').value);
                const precoVenda = this.parseFloatBr(document.querySelector('[name="preco_venda"]').value);

                if (precoCompra > 0 && precoVenda > 0) {
                    const margem = ((precoVenda - precoCompra) / precoCompra) * 100;
                    const lucroUnitario = precoVenda - precoCompra;
                    const markup = ((precoVenda - precoCompra) / precoVenda) * 100;

                    document.getElementById('margemLucro').textContent = margem.toFixed(1) + '%';
                    document.getElementById('lucroUnitario').textContent = 'MZN ' + lucroUnitario.toFixed(2).replace('.', ',');
                    document.getElementById('markup').textContent = markup.toFixed(1) + '%';
                    
                    const rentabilidade = document.getElementById('rentabilidade');
                    if (margem < 10) {
                        rentabilidade.textContent = 'Baixa';
                        rentabilidade.className = 'fw-bold text-danger';
                    } else if (margem < 25) {
                        rentabilidade.textContent = 'Média';
                        rentabilidade.className = 'fw-bold text-warning';
                    } else {
                        rentabilidade.textContent = 'Alta';
                        rentabilidade.className = 'fw-bold text-success';
                    }
                }
            }

            carregarInfoProduto() {
                const select = document.querySelector('[name="produto_id"]');
                const option = select.options[select.selectedIndex];
                
                if (option.value) {
                    const estoqueAtual = option.getAttribute('data-estoque');
                    const tipo = option.getAttribute('data-tipo');
                    const minimo = option.getAttribute('data-minimo');
                    const maximo = option.getAttribute('data-maximo');
                    
                    document.getElementById('info-estoque-atual').textContent = 
                        `Estoque: ${estoqueAtual} ${tipo}`;
                    document.getElementById('estoque-minimo').textContent = minimo;
                    document.getElementById('estoque-maximo').textContent = maximo;
                    
                    this.atualizarInterfaceEstoque();
                }
            }

            atualizarInterfaceEstoque() {
                const select = document.querySelector('[name="produto_id"]');
                const operacao = document.querySelector('[name="operacao"]').value;
                const quantidade = this.parseFloatBr(document.querySelector('[name="quantidade"]').value);
                
                if (select.value && quantidade > 0) {
                    const option = select.options[select.selectedIndex];
                    const estoqueAtual = parseFloat(option.getAttribute('data-estoque'));
                    const tipo = option.getAttribute('data-tipo');
                    const minimo = parseFloat(option.getAttribute('data-minimo'));
                    const maximo = parseFloat(option.getAttribute('data-maximo'));
                    
                    const novoEstoque = operacao === 'entrada' ? 
                        estoqueAtual + quantidade : estoqueAtual - quantidade;
                    
                    document.getElementById('previsao-estoque').style.display = 'block';
                    document.getElementById('estoque-atual').textContent = `${this.formatarNumeroPT(estoqueAtual)} ${tipo}`;
                    document.getElementById('movimentacao').textContent = 
                        `${operacao === 'entrada' ? '+' : '-'}${this.formatarNumeroPT(quantidade)} ${tipo}`;
                    document.getElementById('novo-estoque').textContent = `${this.formatarNumeroPT(novoEstoque)} ${tipo}`;
                    
                    // Status do novo estoque
                    const status = this.getStatusEstoque(novoEstoque, minimo, maximo);
                    const elementoStatus = document.getElementById('status-estoque');
                    elementoStatus.textContent = status.texto;
                    elementoStatus.className = `fw-bold ${status.cor}`;
                    
                    // Cor do novo estoque
                    const elementoNovoEstoque = document.getElementById('novo-estoque');
                    elementoNovoEstoque.className = `fw-bold ${status.cor}`;
                } else {
                    document.getElementById('previsao-estoque').style.display = 'none';
                }
            }

            parseFloatBr(value) {
                if (!value) return 0;
                return parseFloat(value.replace(/\./g, '').replace(',', '.'));
            }

            formatarNumeroPT(numero) {
                return numero.toLocaleString('pt-BR', {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                });
            }

            static getStatusEstoque(estoque, minimo, maximo) {
                estoque = parseFloat(estoque);
                minimo = parseFloat(minimo);
                maximo = parseFloat(maximo);
                
                if (estoque === 0) {
                    return {
                        tipo: 'sem-estoque',
                        texto: 'Sem Estoque',
                        classe: 'estoque-critico',
                        badge: 'badge-danger',
                        icone: 'bi-exclamation-triangle',
                        cor: 'text-danger'
                    };
                } else if (minimo > 0 && estoque < minimo) {
                    return {
                        tipo: 'critico',
                        texto: 'Estoque Baixo',
                        classe: 'estoque-baixo',
                        badge: 'badge-warning',
                        icone: 'bi-exclamation-circle',
                        cor: 'text-warning'
                    };
                } else if (maximo > 0 && estoque > maximo) {
                    return {
                        tipo: 'excesso',
                        texto: 'Estoque Alto',
                        classe: 'estoque-excesso',
                        badge: 'badge-info',
                        icone: 'bi-info-circle',
                        cor: 'text-info'
                    };
                } else {
                    return {
                        tipo: 'normal',
                        texto: 'Normal',
                        classe: 'estoque-normal',
                        badge: 'badge-success',
                        icone: 'bi-check-circle',
                        cor: 'text-success'
                    };
                }
            }

            validarCadastro() {
                const precoCompra = this.parseFloatBr(document.querySelector('[name="preco_compra"]').value);
                const precoVenda = this.parseFloatBr(document.querySelector('[name="preco_venda"]').value);
                const quantidade = this.parseFloatBr(document.querySelector('[name="quantidade_estoque"]').value);
                
                if (precoVenda <= precoCompra) {
                    this.mostrarToast('O preço de venda deve ser maior que o preço de compra', 'warning');
                    return false;
                }
                
                if (quantidade < 0) {
                    this.mostrarToast('A quantidade em estoque não pode ser negativa', 'warning');
                    return false;
                }
                
                return true;
            }

            validarMovimentacao() {
                const quantidade = this.parseFloatBr(document.querySelector('[name="quantidade"]').value);
                const novoEstoque = document.getElementById('novo-estoque').textContent;
                
                if (quantidade <= 0) {
                    this.mostrarToast('A quantidade deve ser maior que zero', 'warning');
                    return false;
                }
                
                if (novoEstoque.includes('-')) {
                    this.mostrarToast('Não é possível ter estoque negativo', 'danger');
                    return false;
                }
                
                return true;
            }

            submeterCadastro() {
                if (this.validarCadastro()) {
                    document.getElementById('formCadastroProduto').submit();
                }
            }

            submeterMovimentacao() {
                if (this.validarMovimentacao()) {
                    document.getElementById('formMovimentacaoEstoque').submit();
                }
            }

            filtrarProdutos(termo) {
                const linhas = document.querySelectorAll('#tabela-produtos tr');
                termo = termo.toLowerCase();
                
                linhas.forEach(linha => {
                    const texto = linha.textContent.toLowerCase();
                    linha.style.display = texto.includes(termo) ? '' : 'none';
                });
            }

            filtrarPorStatus(status) {
                const linhas = document.querySelectorAll('#tabela-produtos tr');
                
                linhas.forEach(linha => {
                    if (!status) {
                        linha.style.display = '';
                    } else {
                        const statusLinha = linha.getAttribute('data-status');
                        linha.style.display = statusLinha === status ? '' : 'none';
                    }
                });
            }

            limparFormulario() {
                if (confirm('Deseja limpar todos os campos?')) {
                    document.querySelectorAll('input, textarea, select').forEach(element => {
                        if (element.type !== 'button' && element.type !== 'submit') {
                            element.value = '';
                        }
                    });
                    this.calcularMargem();
                    this.mostrarToast('Formulário limpo', 'info');
                }
            }

            salvarRascunho() {
                // Implementar salvamento automático em localStorage
                const formData = new FormData(document.getElementById('formCadastroProduto'));
                const dados = {};
                for (let [key, value] of formData.entries()) {
                    dados[key] = value;
                }
                localStorage.setItem('rascunho_produto', JSON.stringify(dados));
            }

            carregarRascunho() {
                const rascunho = localStorage.getItem('rascunho_produto');
                if (rascunho) {
                    const dados = JSON.parse(rascunho);
                    for (let key in dados) {
                        const elemento = document.querySelector(`[name="${key}"]`);
                        if (elemento) {
                            elemento.value = dados[key];
                        }
                    }
                    this.calcularMargem();
                    this.mostrarToast('Rascunho carregado', 'info');
                }
            }

            editarProduto(id) {
                this.mostrarToast(`Editando produto ID: ${id}`, 'info');
                window.location.href = `editar_produto.php?id=${id}`;
            }

            verDetalhes(id) {
                this.mostrarToast(`Visualizando detalhes do produto ID: ${id}`, 'info');
                window.location.href = `detalhes_produto.php?id=${id}`;
            }

            excluirProduto(id) {
                if (confirm('Deseja realmente excluir este produto?\n\nEsta ação não pode ser desfeita.')) {
                    this.mostrarToast(`Excluindo produto ID: ${id}`, 'warning');
                    // Em produção, faria requisição AJAX para excluir
                    fetch(`excluir_produto.php?id=${id}`, { method: 'DELETE' })
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                this.mostrarToast('Produto excluído com sucesso', 'success');
                                setTimeout(() => location.reload(), 1000);
                            } else {
                                this.mostrarToast('Erro ao excluir produto', 'danger');
                            }
                        });
                }
            }

            exportarLista() {
                this.mostrarToast('Exportando lista de produtos...', 'info');
                // Em produção, geraria arquivo Excel/PDF
                window.open('exportar_produtos.php', '_blank');
            }

            exportarDados() {
                this.mostrarToast('Preparando exportação de dados...', 'info');
                // Exportação completa
                window.open('exportar_dados_completos.php', '_blank');
            }

            mostrarToast(mensagem, tipo = 'info', duracao = 5000) {
                // Remove toasts existentes
                document.querySelectorAll('.toast').forEach(toast => toast.remove());
                
                const toast = document.createElement('div');
                toast.className = `toast align-items-center text-bg-${tipo} border-0`;
                toast.style.cssText = 'position: fixed; top: 20px; right: 20px; z-index: 9999;';
                toast.innerHTML = `
                    <div class="d-flex">
                        <div class="toast-body">${mensagem}</div>
                        <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
                    </div>
                `;
                
                document.body.appendChild(toast);
                const bsToast = new bootstrap.Toast(toast);
                bsToast.show();
                
                toast.addEventListener('hidden.bs.toast', () => {
                    toast.remove();
                });

                if (duracao > 0) {
                    setTimeout(() => bsToast.hide(), duracao);
                }
            }
        }

        // Inicializar gerenciador de produtos
        const produtoManager = new ProdutoManager();

        // Mostrar atalhos disponíveis
        document.addEventListener('keydown', (e) => {
            if (e.key === 'F1') {
                e.preventDefault();
                produtoManager.mostrarToast(`
                    <strong>Atalhos do Teclado:</strong><br>
                    Ctrl+1 - Cadastrar Produto<br>
                    Ctrl+2 - Atualizar Estoque<br>
                    Ctrl+3 - Lista de Produtos<br>
                    Ctrl+N - Novo Produto<br>
                    F1 - Ajuda
                `, 'info', 8000);
            }
        });

        // Carregar rascunho se existir
        document.addEventListener('DOMContentLoaded', function() {
            produtoManager.carregarRascunho();
        });
    </script>
</body>
</html>