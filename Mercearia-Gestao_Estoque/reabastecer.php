<?php
require 'db.php';
//require 'auth.php';
//requireAnyNivelAcesso(['admin', 'gerente', 'funcionario']);

// Configurações de timezone
date_default_timezone_set('Africa/Maputo');

// Verificar se o ID do produto foi fornecido
if (!isset($_GET['id'])) {
    $_SESSION['erro'] = "Produto não especificado";
    header("Location: gerenciar_produtos.php");
    exit();
}

$produto_id = (int)$_GET['id'];

// Obter informações do produto
$stmt = $mysqli->prepare("SELECT p.id, p.nome, p.codigo_barras, p.quantidade_estoque, p.estoque_minimo, 
                                 p.tipo_quantidade, p.preco_custo, p.preco_venda, p.data_validade,
                                 c.nome as categoria, c.id as categoria_id,
                                 (SELECT SUM(quantidade) FROM historico_estoque WHERE produto_id = p.id AND tipo_movimento = 'entrada' AND MONTH(data_movimento) = MONTH(CURRENT_DATE())) as entradas_mes
                          FROM produtos p
                          LEFT JOIN categorias c ON p.categoria_id = c.id
                          WHERE p.id = ?");
$stmt->bind_param("i", $produto_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $_SESSION['erro'] = "Produto não encontrado";
    header("Location: gerenciar_produtos.php");
    exit();
}

$produto = $result->fetch_assoc();

// Obter fornecedores para sugestão
$fornecedores = $mysqli->query("
    SELECT id, nome, contato 
    FROM fornecedores 
    WHERE ativo = 1 
    ORDER BY nome
")->fetch_all(MYSQLI_ASSOC);

// Processar o formulário de reabastecimento
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $mysqli->begin_transaction();
        
        $quantidade = (float)$_POST['quantidade'];
        $preco_custo = isset($_POST['preco_custo']) ? (float)str_replace(',', '.', $_POST['preco_custo']) : $produto['preco_custo'];
        $fornecedor_id = isset($_POST['fornecedor_id']) ? (int)$_POST['fornecedor_id'] : null;
        $lote = $mysqli->real_escape_string($_POST['lote'] ?? '');
        $data_validade = !empty($_POST['data_validade']) ? $_POST['data_validade'] : null;
        $observacoes = $mysqli->real_escape_string($_POST['observacoes'] ?? '');
        
        // Validar quantidade
        if ($quantidade <= 0) {
            throw new Exception("Quantidade deve ser maior que zero");
        }
        
        // Atualizar estoque do produto
        $stmt = $mysqli->prepare("UPDATE produtos SET 
                                 quantidade_estoque = quantidade_estoque + ?, 
                                 preco_custo = ?,
                                 data_validade = COALESCE(?, data_validade)
                                 WHERE id = ?");
        $stmt->bind_param("ddss", $quantidade, $preco_custo, $data_validade, $produto_id);
        
        if (!$stmt->execute()) {
            throw new Exception("Erro ao atualizar estoque: " . $stmt->error);
        }
        
        // Registrar o reabastecimento no histórico
        $stmt = $mysqli->prepare("INSERT INTO historico_estoque 
                                 (produto_id, usuario_id, quantidade, preco_custo, fornecedor_id, lote, data_validade, tipo_movimento, observacoes) 
                                 VALUES (?, ?, ?, ?, ?, ?, ?, 'entrada', ?)");
        $stmt->bind_param("iiddisss", $produto_id, $_SESSION['usuario_id'], $quantidade, $preco_custo, $fornecedor_id, $lote, $data_validade, $observacoes);
        
        if (!$stmt->execute()) {
            throw new Exception("Erro ao registrar histórico: " . $stmt->error);
        }
        
        $mysqli->commit();
        
        // Registrar log
        registrarLog([
            'acao' => 'Reabastecimento de estoque',
            'descricao' => "Reabastecido {$quantidade} {$produto['tipo_quantidade']} do produto {$produto['nome']}",
            'tipo' => 'info',
            'tabela_afetada' => 'produtos',
            'registro_id' => $produto_id
        ]);
        
        $_SESSION['sucesso'] = "Estoque reabastecido com sucesso!";
        header("Location: gerenciar_produtos.php");
        exit();
        
    } catch (Exception $e) {
        $mysqli->rollback();
        $_SESSION['erro'] = $e->getMessage();
        header("Location: reabastecer.php?id=$produto_id");
        exit();
    }
}

// Obter histórico de reabastecimentos
$historico = $mysqli->query("
    SELECT h.*, u.nome as usuario_nome, f.nome as fornecedor_nome
    FROM historico_estoque h
    JOIN usuarios u ON h.usuario_id = u.id
    LEFT JOIN fornecedores f ON h.fornecedor_id = f.id
    WHERE h.produto_id = $produto_id AND h.tipo_movimento = 'entrada'
    ORDER BY h.data_movimento DESC
    LIMIT 10
")->fetch_all(MYSQLI_ASSOC);

// Calcular estatísticas
$estatisticas = $mysqli->query("
    SELECT 
        SUM(quantidade) as total_entradas,
        AVG(preco_custo) as custo_medio,
        COUNT(*) as total_movimentacoes,
        MAX(data_movimento) as ultima_entrada
    FROM historico_estoque 
    WHERE produto_id = $produto_id AND tipo_movimento = 'entrada'
")->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reabastecer Produto - Sistema Mercearia</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
        .stat-card.entradas .stat-number { color: var(--success-color); }
        .stat-card.custo .stat-number { color: var(--warning-color); }
        .stat-card.movimentacoes .stat-number { color: var(--info-color); }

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
            transform: translateY(-5px);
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

        .produto-info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1rem;
            margin-bottom: 1.5rem;
        }

        .info-item {
            background: rgba(248, 250, 252, 0.8);
            padding: 1rem;
            border-radius: var(--border-radius);
            border-left: 4px solid var(--primary-color);
        }

        .info-label {
            font-size: 0.8rem;
            color: var(--secondary-color);
            text-transform: uppercase;
            font-weight: 600;
            margin-bottom: 0.25rem;
        }

        .info-value {
            font-size: 1.1rem;
            font-weight: 700;
            color: var(--dark-color);
        }

        .stock-low {
            color: var(--danger-color) !important;
        }

        .stock-ok {
            color: var(--success-color) !important;
        }

        .stock-warning {
            color: var(--warning-color) !important;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-label {
            font-weight: 600;
            color: var(--dark-color);
            margin-bottom: 0.5rem;
            display: block;
        }

        .form-control {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 2px solid #e2e8f0;
            border-radius: var(--border-radius);
            font-size: 0.9rem;
            transition: var(--transition);
            background: rgba(255, 255, 255, 0.8);
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
        }

        .form-control:disabled {
            background: #f1f5f9;
            color: #64748b;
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

        .btn-outline {
            background: transparent;
            border: 2px solid var(--secondary-color);
            color: var(--secondary-color);
        }

        .btn-outline:hover {
            background: var(--secondary-color);
            color: white;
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

        .calculadora-custo {
            background: rgba(248, 250, 252, 0.8);
            border-radius: var(--border-radius);
            padding: 1rem;
            margin-top: 1rem;
            border: 1px solid #e2e8f0;
        }

        .calculadora-resultado {
            background: var(--success-color);
            color: white;
            padding: 0.75rem;
            border-radius: var(--border-radius);
            text-align: center;
            font-weight: 700;
            margin-top: 0.5rem;
        }

        .sugestoes-reabastecimento {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 0.5rem;
            margin-top: 0.5rem;
        }

        .btn-sugestao {
            padding: 0.5rem;
            background: #f1f5f9;
            border: 1px solid #e2e8f0;
            border-radius: var(--border-radius);
            cursor: pointer;
            transition: var(--transition);
            text-align: center;
            font-size: 0.8rem;
        }

        .btn-sugestao:hover {
            background: var(--primary-color);
            color: white;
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
            padding: 1rem;
            border-radius: var(--border-radius);
            margin-bottom: 1rem;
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

        @media (max-width: 768px) {
            .dashboard-container {
                padding: 10px;
            }

            .produto-info-grid {
                grid-template-columns: 1fr;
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
                        <h1>Reabastecer Produto 📦</h1>
                        <p class="text-muted">Gestão de entrada de estoque</p>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="user-menu justify-content-end">
                        <a href="gerenciar_produtos.php" class="btn btn-outline me-2">
                            <i class="bi bi-arrow-left"></i> Voltar
                        </a>
                        <button type="button" class="btn btn-warning" onclick="reabastecimentoManager.gerarRelatorio()">
                            <i class="bi bi-file-pdf"></i> Relatório
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Alertas -->
        <?php if (isset($_SESSION['erro'])): ?>
            <div class="alert alert-danger fade-in-up">
                <i class="bi bi-exclamation-triangle"></i> <?= $_SESSION['erro'] ?>
            </div>
            <?php unset($_SESSION['erro']); ?>
        <?php endif; ?>

        <!-- Stats Grid -->
        <div class="stats-grid fade-in-up">
            <div class="stat-card total">
                <div class="stat-number"><?= $produto['quantidade_estoque'] ?></div>
                <div>Estoque Atual</div>
                <small><?= $produto['tipo_quantidade'] ?></small>
            </div>
            <div class="stat-card entradas">
                <div class="stat-number"><?= $produto['entradas_mes'] ?? 0 ?></div>
                <div>Entradas Este Mês</div>
                <small><?= $produto['tipo_quantidade'] ?></small>
            </div>
            <div class="stat-card custo">
                <div class="stat-number"><?= number_format($estatisticas['custo_medio'] ?? 0, 2, ',', '.') ?></div>
                <div>Custo Médio</div>
                <small>MZN</small>
            </div>
            <div class="stat-card movimentacoes">
                <div class="stat-number"><?= $estatisticas['total_movimentacoes'] ?? 0 ?></div>
                <div>Total Entradas</div>
                <small>Registros</small>
            </div>
        </div>

        <!-- Informações do Produto -->
        <div class="info-card fade-in-up">
            <div class="card-header">
                <h4><i class="bi bi-info-circle"></i> Informações do Produto</h4>
                <span class="status-badge <?= $produto['quantidade_estoque'] < $produto['estoque_minimo'] ? 'stock-low' : 'stock-ok' ?>">
                    <?= $produto['quantidade_estoque'] < $produto['estoque_minimo'] ? 'Estoque Baixo' : 'Estoque OK' ?>
                </span>
            </div>
            
            <div class="produto-info-grid">
                <div class="info-item">
                    <div class="info-label">Nome do Produto</div>
                    <div class="info-value"><?= htmlspecialchars($produto['nome']) ?></div>
                </div>
                <div class="info-item">
                    <div class="info-label">Código de Barras</div>
                    <div class="info-value"><?= $produto['codigo_barras'] ?: 'N/A' ?></div>
                </div>
                <div class="info-item">
                    <div class="info-label">Categoria</div>
                    <div class="info-value"><?= htmlspecialchars($produto['categoria'] ?? 'Sem categoria') ?></div>
                </div>
                <div class="info-item">
                    <div class="info-label">Estoque Mínimo</div>
                    <div class="info-value"><?= $produto['estoque_minimo'] ?> <?= $produto['tipo_quantidade'] ?></div>
                </div>
                <div class="info-item">
                    <div class="info-label">Preço de Custo Atual</div>
                    <div class="info-value"><?= number_format($produto['preco_custo'], 2, ',', '.') ?> MZN</div>
                </div>
                <div class="info-item">
                    <div class="info-label">Preço de Venda</div>
                    <div class="info-value"><?= number_format($produto['preco_venda'], 2, ',', '.') ?> MZN</div>
                </div>
                <?php if ($produto['data_validade']): ?>
                <div class="info-item">
                    <div class="info-label">Data de Validade</div>
                    <div class="info-value <?= strtotime($produto['data_validade']) < time() ? 'stock-low' : 'stock-ok' ?>">
                        <?= date('d/m/Y', strtotime($produto['data_validade'])) ?>
                        <?php if (strtotime($produto['data_validade']) < time()): ?>
                        <small class="d-block">VENCIDO</small>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Formulário de Reabastecimento -->
        <div class="info-card fade-in-up">
            <div class="card-header">
                <h4><i class="bi bi-cart-plus"></i> Registrar Reabastecimento</h4>
                <button type="button" class="btn btn-sm btn-outline" onclick="reabastecimentoManager.limparFormulario()">
                    <i class="bi bi-arrow-clockwise"></i> Limpar
                </button>
            </div>

            <form method="POST" id="formReabastecimento">
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="form-label" for="quantidade">Quantidade a Adicionar *</label>
                            <input type="number" id="quantidade" name="quantidade" step="0.01" min="0.01" required 
                                   class="form-control" placeholder="Quantidade em <?= $produto['tipo_quantidade'] ?>"
                                   oninput="reabastecimentoManager.calcularTotal()">
                            
                            <div class="sugestoes-reabastecimento">
                                <div class="btn-sugestao" onclick="reabastecimentoManager.setQuantidade(1)">+1</div>
                                <div class="btn-sugestao" onclick="reabastecimentoManager.setQuantidade(5)">+5</div>
                                <div class="btn-sugestao" onclick="reabastecimentoManager.setQuantidade(10)">+10</div>
                                <div class="btn-sugestao" onclick="reabastecimentoManager.setQuantidade(<?= $produto['estoque_minimo'] - $produto['quantidade_estoque'] ?>)">
                                    Até Mínimo
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="preco_custo">Preço de Custo Unitário *</label>
                            <input type="text" id="preco_custo" name="preco_custo" required 
                                   class="form-control" placeholder="0,00"
                                   value="<?= number_format($produto['preco_custo'], 2, ',', '.') ?>"
                                   oninput="reabastecimentoManager.calcularTotal()">
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="fornecedor_id">Fornecedor</label>
                            <select id="fornecedor_id" name="fornecedor_id" class="form-control">
                                <option value="">Selecione um fornecedor</option>
                                <?php foreach ($fornecedores as $fornecedor): ?>
                                <option value="<?= $fornecedor['id'] ?>">
                                    <?= htmlspecialchars($fornecedor['nome']) ?> - <?= $fornecedor['contato'] ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="form-label" for="lote">Número do Lote</label>
                            <input type="text" id="lote" name="lote" class="form-control" placeholder="Número do lote">
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="data_validade">Data de Validade</label>
                            <input type="date" id="data_validade" name="data_validade" class="form-control"
                                   min="<?= date('Y-m-d') ?>">
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="observacoes">Observações</label>
                            <textarea id="observacoes" name="observacoes" class="form-control" rows="3" 
                                      placeholder="Observações sobre este reabastecimento..."></textarea>
                        </div>
                    </div>
                </div>

                <!-- Calculadora de Custo -->
                <div class="calculadora-custo">
                    <div class="row align-items-center">
                        <div class="col-md-4">
                            <strong>Quantidade:</strong>
                            <span id="displayQuantidade">0</span> <?= $produto['tipo_quantidade'] ?>
                        </div>
                        <div class="col-md-4">
                            <strong>Preço Unitário:</strong>
                            <span id="displayPrecoUnitario">0,00</span> MZN
                        </div>
                        <div class="col-md-4">
                            <strong>Total do Lote:</strong>
                            <div class="calculadora-resultado" id="displayTotalLote">0,00 MZN</div>
                        </div>
                    </div>
                </div>

                <div class="form-group mt-3">
                    <button type="submit" class="btn btn-primary btn-lg">
                        <i class="bi bi-check-circle"></i> Confirmar Reabastecimento
                    </button>
                    <button type="button" class="btn btn-outline" onclick="reabastecimentoManager.simularReabastecimento()">
                        <i class="bi bi-calculator"></i> Simular
                    </button>
                </div>
            </form>
        </div>

        <!-- Histórico de Reabastecimentos -->
        <?php if (!empty($historico)): ?>
        <div class="info-card fade-in-up">
            <div class="card-header">
                <h4><i class="bi bi-clock-history"></i> Histórico de Reabastecimentos</h4>
                <span class="text-muted">Últimos 10 registros</span>
            </div>
            
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Data/Hora</th>
                            <th>Quantidade</th>
                            <th>Preço Custo</th>
                            <th>Fornecedor</th>
                            <th>Lote</th>
                            <th>Responsável</th>
                            <th>Observações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($historico as $movimento): ?>
                        <tr>
                            <td><?= date('d/m/Y H:i', strtotime($movimento['data_movimento'])) ?></td>
                            <td>
                                <span class="fw-bold text-success">+<?= $movimento['quantidade'] ?></span>
                                <small class="text-muted d-block"><?= $produto['tipo_quantidade'] ?></small>
                            </td>
                            <td><?= number_format($movimento['preco_custo'], 2, ',', '.') ?> MZN</td>
                            <td><?= htmlspecialchars($movimento['fornecedor_nome'] ?? 'N/A') ?></td>
                            <td><?= htmlspecialchars($movimento['lote'] ?? 'N/A') ?></td>
                            <td><?= htmlspecialchars($movimento['usuario_nome']) ?></td>
                            <td><?= htmlspecialchars($movimento['observacoes']) ?: '-' ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Sistema Avançado de Gerenciamento de Reabastecimento
        class ReabastecimentoManager {
            constructor() {
                this.produto = <?= json_encode($produto) ?>;
                this.init();
            }

            init() {
                this.bindEvents();
                this.calcularTotal();
                this.initializeAnimations();
                this.gerarNumeroLote();
            }

            bindEvents() {
                // Formatação automática de preços
                document.getElementById('preco_custo').addEventListener('blur', (e) => {
                    this.formatarPreco(e.target);
                });

                // Validação do formulário
                document.getElementById('formReabastecimento').addEventListener('submit', (e) => {
                    if (!this.validarFormulario()) {
                        e.preventDefault();
                    }
                });

                // Atalhos de teclado
                document.addEventListener('keydown', (e) => {
                    if (e.ctrlKey || e.metaKey) {
                        switch(e.key) {
                            case 'Enter':
                                e.preventDefault();
                                document.getElementById('formReabastecimento').submit();
                                break;
                            case 's':
                                e.preventDefault();
                                this.simularReabastecimento();
                                break;
                            case 'l':
                                e.preventDefault();
                                this.limparFormulario();
                                break;
                        }
                    }
                });
            }

            initializeAnimations() {
                // Animações de entrada
                const elements = document.querySelectorAll('.fade-in-up');
                elements.forEach((el, index) => {
                    el.style.animationDelay = `${index * 0.1}s`;
                });
            }

            setQuantidade(quantidade) {
                const inputQuantidade = document.getElementById('quantidade');
                inputQuantidade.value = quantidade;
                this.calcularTotal();
                inputQuantidade.focus();
            }

            calcularTotal() {
                const quantidade = parseFloat(document.getElementById('quantidade').value) || 0;
                const precoUnitario = this.parsePreco(document.getElementById('preco_custo').value);
                const total = quantidade * precoUnitario;

                document.getElementById('displayQuantidade').textContent = quantidade.toFixed(2);
                document.getElementById('displayPrecoUnitario').textContent = precoUnitario.toFixed(2).replace('.', ',');
                document.getElementById('displayTotalLote').textContent = total.toFixed(2).replace('.', ',') + ' MZN';

                // Atualizar estoque projetado
                const estoqueAtual = this.produto.quantidade_estoque;
                const estoqueProjetado = estoqueAtual + quantidade;
                this.atualizarEstoqueProjetado(estoqueProjetado);
            }

            atualizarEstoqueProjetado(estoqueProjetado) {
                const estoqueMinimo = this.produto.estoque_minimo;
                let status = 'stock-ok';
                let textoStatus = 'Estoque OK';

                if (estoqueProjetado < estoqueMinimo) {
                    status = 'stock-low';
                    textoStatus = 'Abaixo do Mínimo';
                } else if (estoqueProjetado === estoqueMinimo) {
                    status = 'stock-warning';
                    textoStatus = 'No Mínimo';
                }

                // Atualizar display do estoque projetado
                const display = document.getElementById('displayQuantidade');
                display.className = status;
                display.title = `Estoque projetado: ${estoqueProjetado} (${textoStatus})`;
            }

            formatarPreco(elemento) {
                let valor = elemento.value.replace(/[^\d,]/g, '');
                valor = valor.replace(',', '.');
                valor = parseFloat(valor).toFixed(2);
                elemento.value = valor.replace('.', ',');
                this.calcularTotal();
            }

            parsePreco(valor) {
                return parseFloat(valor.replace(/[^\d,]/g, '').replace(',', '.')) || 0;
            }

            validarFormulario() {
                const quantidade = parseFloat(document.getElementById('quantidade').value);
                const precoCusto = this.parsePreco(document.getElementById('preco_custo').value);

                if (!quantidade || quantidade <= 0) {
                    this.mostrarToast('Por favor, insira uma quantidade válida', 'error');
                    document.getElementById('quantidade').focus();
                    return false;
                }

                if (!precoCusto || precoCusto <= 0) {
                    this.mostrarToast('Por favor, insira um preço de custo válido', 'error');
                    document.getElementById('preco_custo').focus();
                    return false;
                }

                return true;
            }

            simularReabastecimento() {
                if (!this.validarFormulario()) return;

                const quantidade = parseFloat(document.getElementById('quantidade').value);
                const precoCusto = this.parsePreco(document.getElementById('preco_custo').value);
                const totalLote = quantidade * precoCusto;
                const novoEstoque = this.produto.quantidade_estoque + quantidade;

                const mensagem = `
                    <strong>Simulação de Reabastecimento:</strong><br>
                    • Quantidade: <strong>${quantidade} ${this.produto.tipo_quantidade}</strong><br>
                    • Preço Unitário: <strong>${precoCusto.toFixed(2).replace('.', ',')} MZN</strong><br>
                    • Total do Lote: <strong>${totalLote.toFixed(2).replace('.', ',')} MZN</strong><br>
                    • Estoque Atual: <strong>${this.produto.quantidade_estoque} ${this.produto.tipo_quantidade}</strong><br>
                    • Estoque Final: <strong>${novoEstoque} ${this.produto.tipo_quantidade}</strong><br>
                    • Status: <strong class="${novoEstoque < this.produto.estoque_minimo ? 'text-danger' : 'text-success'}">
                        ${novoEstoque < this.produto.estoque_minimo ? 'Abaixo do Mínimo' : 'Acima do Mínimo'}
                    </strong>
                `;

                this.mostrarToast(mensagem, 'info', 10000);
            }

            limparFormulario() {
                document.getElementById('quantidade').value = '';
                document.getElementById('preco_custo').value = '<?= number_format($produto['preco_custo'], 2, ',', '.') ?>';
                document.getElementById('fornecedor_id').value = '';
                document.getElementById('lote').value = '';
                document.getElementById('data_validade').value = '';
                document.getElementById('observacoes').value = '';
                this.gerarNumeroLote();
                this.calcularTotal();
                this.mostrarToast('Formulário limpo com sucesso', 'success');
            }

            gerarNumeroLote() {
                const data = new Date();
                const lote = `LOTE${data.getFullYear()}${(data.getMonth() + 1).toString().padStart(2, '0')}${data.getDate().toString().padStart(2, '0')}${Math.floor(Math.random() * 1000).toString().padStart(3, '0')}`;
                document.getElementById('lote').value = lote;
            }

            gerarRelatorio() {
                this.mostrarToast('Gerando relatório de reabastecimento...', 'info');
                // Em produção, isso faria uma requisição para gerar o PDF
                setTimeout(() => {
                    window.open(`relatorio_reabastecimento.php?id=<?= $produto_id ?>`, '_blank');
                }, 1000);
            }

            mostrarToast(mensagem, tipo = 'info', duracao = 5000) {
                const toast = document.createElement('div');
                toast.className = `toast align-items-center text-bg-${tipo} border-0 position-fixed`;
                toast.style.cssText = 'top: 20px; right: 20px; z-index: 9999; max-width: 400px;';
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

        // Inicializar o gerenciador de reabastecimento
        const reabastecimentoManager = new ReabastecimentoManager();

        // Mostrar atalhos disponíveis
        document.addEventListener('keydown', (e) => {
            if (e.key === 'F1') {
                e.preventDefault();
                reabastecimentoManager.mostrarToast(`
                    <strong>Atalhos do Teclado:</strong><br>
                    Ctrl+Enter - Confirmar Reabastecimento<br>
                    Ctrl+S - Simular Reabastecimento<br>
                    Ctrl+L - Limpar Formulário<br>
                    F1 - Ajuda
                `, 'info', 8000);
            }
        });
    </script>
</body>
</html>