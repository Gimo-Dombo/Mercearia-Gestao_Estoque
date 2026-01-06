<?php
// editar_produto.php
session_start();
require 'db.php';

/*
if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit();
}
*/

if (!isset($_GET['id'])) {
    header("Location: listar_produtos.php");
    exit();
}

$id = intval($_GET['id']);

// Buscar informações do produto
$sql = "SELECT p.*, c.nome as categoria_nome, f.nome as fornecedor_nome 
        FROM produtos_itens p
        LEFT JOIN categorias c ON p.categoria_id = c.id
        LEFT JOIN fornecedores f ON p.fornecedor_id = f.id
        WHERE p.id = ?";
$stmt = $mysqli->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$produto = $result->fetch_assoc();

if (!$produto) {
    $_SESSION['mensagem'] = [
        'tipo' => 'danger',
        'texto' => 'Produto não encontrado!'
    ];
    header("Location: listar_produtos.php");
    exit();
}

// Buscar categorias e fornecedores para os selects
$sqlCategorias = "SELECT id, nome FROM categorias WHERE ativo = TRUE ORDER BY nome";
$categorias = $mysqli->query($sqlCategorias)->fetch_all(MYSQLI_ASSOC);

$sqlFornecedores = "SELECT id, nome FROM fornecedores WHERE ativo = TRUE ORDER BY nome";
$fornecedores = $mysqli->query($sqlFornecedores)->fetch_all(MYSQLI_ASSOC);

// Processar o formulário de edição
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = trim($_POST['nome']);
    $descricao = trim($_POST['descricao']);
    $categoria_id = intval($_POST['categoria_id']);
    $fornecedor_id = !empty($_POST['fornecedor_id']) ? intval($_POST['fornecedor_id']) : NULL;
    $quantidade_estoque = floatval(str_replace(',', '.', $_POST['quantidade_estoque']));
    $tipo_quantidade = trim($_POST['tipo_quantidade']);
    $preco_compra = floatval(str_replace(',', '.', $_POST['preco_compra']));
    $preco_venda = floatval(str_replace(',', '.', $_POST['preco_venda']));
    $serie_produto = trim($_POST['serie_produto']);
    $serie_embalagem = trim($_POST['serie_embalagem']);
    $observacoes = trim($_POST['observacoes']);

    // Validar dados
    if (empty($nome) || $preco_compra <= 0 || $preco_venda <= 0) {
        $erro = "Preencha todos os campos obrigatórios corretamente!";
    } else {
        // Atualizar o produto no banco de dados
        $sql = "UPDATE produtos_itens SET 
                nome = ?,
                descricao = ?,
                categoria_id = ?,
                fornecedor_id = ?,
                quantidade_estoque = ?,
                tipo_quantidade = ?,
                preco_compra = ?,
                preco_venda = ?,
                serie_produto = ?,
                serie_embalagem = ?,
                observacoes = ?
                WHERE id = ?";
        
        $stmt = $mysqli->prepare($sql);
        $stmt->bind_param("ssiidssdsssi", 
            $nome, $descricao, $categoria_id, $fornecedor_id, 
            $quantidade_estoque, $tipo_quantidade, $preco_compra, 
            $preco_venda, $serie_produto, $serie_embalagem, $observacoes, $id);

        if ($stmt->execute()) {
            $_SESSION['mensagem'] = [
                'tipo' => 'success',
                'texto' => 'Produto atualizado com sucesso!'
            ];
            header("Location: listar_produtos.php");
            exit();
        } else {
            $erro = "Erro ao atualizar produto: " . $mysqli->error;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Produto - Sistema Mercearia</title>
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

        .form-container {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: var(--border-radius-lg);
            box-shadow: var(--shadow-lg);
            padding: 2rem;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .form-section {
            background: rgba(248, 250, 252, 0.8);
            border-radius: var(--border-radius);
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            border-left: 4px solid var(--primary-color);
        }

        .form-section h5 {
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

        .btn-secondary {
            background: var(--secondary-color);
            color: white;
        }

        .btn-secondary:hover {
            background: #475569;
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }

        .required:after {
            content: " *";
            color: var(--danger-color);
        }

        .alert {
            border-radius: var(--border-radius);
            border: none;
            border-left: 4px solid;
        }

        .alert-danger {
            background: #fee2e2;
            border-color: var(--danger-color);
            color: #991b1b;
        }

        .preview-card {
            background: rgba(255, 255, 255, 0.9);
            border-radius: var(--border-radius);
            padding: 1rem;
            border: 2px dashed #cbd5e1;
            margin-top: 1rem;
        }

        .preview-card h6 {
            color: var(--secondary-color);
            margin-bottom: 0.5rem;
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

        @media (max-width: 768px) {
            .dashboard-container {
                padding: 10px;
            }
            
            .form-container {
                padding: 1rem;
            }
            
            .form-section {
                padding: 1rem;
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
                        <h1><i class="bi bi-pencil-square"></i> Editar Produto</h1>
                        <p class="text-muted">Atualize as informações do produto</p>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="d-flex justify-content-end gap-2">
                        <a href="listar_produtos.php" class="btn btn-secondary">
                            <i class="bi bi-arrow-left"></i> Voltar
                        </a>
                        <button type="button" class="btn btn-outline-secondary" onclick="produtoManager.limparFormulario()">
                            <i class="bi bi-arrow-clockwise"></i> Limpar
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Formulário -->
        <div class="form-container fade-in-up">
            <?php if (isset($erro)): ?>
                <div class="alert alert-danger fade-in-up">
                    <i class="bi bi-exclamation-circle"></i> <?= $erro ?>
                </div>
            <?php endif; ?>

            <form method="POST" id="formEditarProduto">
                <!-- Informações Básicas -->
                <div class="form-section">
                    <h5><i class="bi bi-info-circle"></i> Informações Básicas</h5>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="nome" class="form-label required">Nome do Produto</label>
                            <input type="text" class="form-control" id="nome" name="nome" required 
                                   value="<?= htmlspecialchars($produto['nome']) ?>" 
                                   oninput="produtoManager.atualizarPreview()">
                        </div>
                        
                        <div class="col-md-6">
                            <label for="descricao" class="form-label">Descrição</label>
                            <input type="text" class="form-control" id="descricao" name="descricao" 
                                   value="<?= htmlspecialchars($produto['descricao'] ?? '') ?>"
                                   oninput="produtoManager.atualizarPreview()">
                        </div>
                    </div>
                </div>

                <!-- Categoria e Fornecedor -->
                <div class="form-section">
                    <h5><i class="bi bi-tags"></i> Categoria e Fornecedor</h5>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="categoria_id" class="form-label required">Categoria</label>
                            <select class="form-select" id="categoria_id" name="categoria_id" required>
                                <option value="">Selecione...</option>
                                <?php foreach ($categorias as $categoria): ?>
                                    <option value="<?= $categoria['id'] ?>" 
                                        <?= $produto['categoria_id'] == $categoria['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($categoria['nome']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="col-md-6">
                            <label for="fornecedor_id" class="form-label">Fornecedor</label>
                            <select class="form-select" id="fornecedor_id" name="fornecedor_id">
                                <option value="">Nenhum</option>
                                <?php foreach ($fornecedores as $fornecedor): ?>
                                    <option value="<?= $fornecedor['id'] ?>" 
                                        <?= $produto['fornecedor_id'] == $fornecedor['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($fornecedor['nome']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Estoque e Preços -->
                <div class="form-section">
                    <h5><i class="bi bi-calculator"></i> Estoque e Preços</h5>
                    <div class="row g-3">
                        <div class="col-md-3">
                            <label for="quantidade_estoque" class="form-label required">Quantidade</label>
                            <input type="text" class="form-control" id="quantidade_estoque" name="quantidade_estoque" required 
                                   value="<?= number_format($produto['quantidade_estoque'], 2, ',', '') ?>"
                                   oninput="produtoManager.formatarNumero(this); produtoManager.atualizarPreview()">
                        </div>
                        
                        <div class="col-md-3">
                            <label for="tipo_quantidade" class="form-label required">Unidade</label>
                            <select class="form-select" id="tipo_quantidade" name="tipo_quantidade" required
                                    onchange="produtoManager.atualizarPreview()">
                                <option value="un" <?= $produto['tipo_quantidade'] == 'un' ? 'selected' : '' ?>>un</option>
                                <option value="kg" <?= $produto['tipo_quantidade'] == 'kg' ? 'selected' : '' ?>>kg</option>
                                <option value="g" <?= $produto['tipo_quantidade'] == 'g' ? 'selected' : '' ?>>g</option>
                                <option value="l" <?= $produto['tipo_quantidade'] == 'l' ? 'selected' : '' ?>>l</option>
                                <option value="ml" <?= $produto['tipo_quantidade'] == 'ml' ? 'selected' : '' ?>>ml</option>
                            </select>
                        </div>
                        
                        <div class="col-md-3">
                            <label for="preco_compra" class="form-label required">Preço de Compra (MT)</label>
                            <input type="text" class="form-control" id="preco_compra" name="preco_compra" required 
                                   value="<?= number_format($produto['preco_compra'], 2, ',', '') ?>"
                                   oninput="produtoManager.formatarNumero(this); produtoManager.calcularMargem()">
                        </div>
                        
                        <div class="col-md-3">
                            <label for="preco_venda" class="form-label required">Preço de Venda (MT)</label>
                            <input type="text" class="form-control" id="preco_venda" name="preco_venda" required 
                                   value="<?= number_format($produto['preco_venda'], 2, ',', '') ?>"
                                   oninput="produtoManager.formatarNumero(this); produtoManager.calcularMargem()">
                        </div>
                    </div>

                    <!-- Calculadora de Preços -->
                    <div class="calculadora-preco">
                        <h6><i class="bi bi-graph-up"></i> Calculadora de Margem</h6>
                        <div class="row g-2">
                            <div class="col-md-4">
                                <small>Margem de Lucro:</small>
                                <div id="margemLucro" class="fw-bold text-success">0%</div>
                            </div>
                            <div class="col-md-4">
                                <small>Lucro por Unidade:</small>
                                <div id="lucroUnitario" class="fw-bold text-success">MT 0,00</div>
                            </div>
                            <div class="col-md-4">
                                <small>Valor Total em Estoque:</small>
                                <div id="valorTotalEstoque" class="fw-bold text-primary">MT 0,00</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Informações Adicionais -->
                <div class="form-section">
                    <h5><i class="bi bi-card-checklist"></i> Informações Adicionais</h5>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="serie_produto" class="form-label">Série Produto</label>
                            <input type="text" class="form-control" id="serie_produto" name="serie_produto" 
                                   value="<?= htmlspecialchars($produto['serie_produto'] ?? '') ?>">
                        </div>
                        
                        <div class="col-md-6">
                            <label for="serie_embalagem" class="form-label">Série Embalagem</label>
                            <input type="text" class="form-control" id="serie_embalagem" name="serie_embalagem" 
                                   value="<?= htmlspecialchars($produto['serie_embalagem'] ?? '') ?>">
                        </div>
                        
                        <div class="col-12">
                            <label for="observacoes" class="form-label">Observações</label>
                            <textarea class="form-control" id="observacoes" name="observacoes" rows="3"><?= htmlspecialchars($produto['observacoes'] ?? '') ?></textarea>
                        </div>
                    </div>
                </div>

                <!-- Preview do Produto -->
                <div class="preview-card">
                    <h6><i class="bi bi-eye"></i> Prévia do Produto</h6>
                    <div id="previewProduto" class="text-muted">
                        As informações aparecerão aqui conforme você preenche o formulário...
                    </div>
                </div>

                <!-- Botões de Ação -->
                <div class="row mt-4">
                    <div class="col-12">
                        <div class="d-flex gap-2 justify-content-end">
                            <button type="button" class="btn btn-secondary" onclick="history.back()">
                                <i class="bi bi-x-circle"></i> Cancelar
                            </button>
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-save"></i> Salvar Alterações
                            </button>
                        </div>
                    </div>
                </div>
            </form>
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
                this.atualizarPreview();
                this.bindEvents();
            }

            bindEvents() {
                // Validação do formulário
                document.getElementById('formEditarProduto').addEventListener('submit', (e) => {
                    if (!this.validarFormulario()) {
                        e.preventDefault();
                        this.mostrarToast('Por favor, corrija os erros no formulário', 'danger');
                    }
                });

                // Atalhos de teclado
                document.addEventListener('keydown', (e) => {
                    if (e.ctrlKey || e.metaKey) {
                        switch(e.key) {
                            case 's':
                                e.preventDefault();
                                document.getElementById('formEditarProduto').submit();
                                break;
                        }
                    }
                });
            }

            formatarNumero(input) {
                // Remove caracteres não numéricos, exceto vírgula
                let value = input.value.replace(/[^\d,]/g, '');
                
                // Garante que há apenas uma vírgula
                const parts = value.split(',');
                if (parts.length > 2) {
                    value = parts[0] + ',' + parts.slice(1).join('');
                }
                
                // Atualiza o valor
                input.value = value;
            }

            calcularMargem() {
                const precoCompra = this.parseFloatBr(document.getElementById('preco_compra').value);
                const precoVenda = this.parseFloatBr(document.getElementById('preco_venda').value);
                const quantidade = this.parseFloatBr(document.getElementById('quantidade_estoque').value);

                if (precoCompra > 0 && precoVenda > 0) {
                    const margem = ((precoVenda - precoCompra) / precoCompra) * 100;
                    const lucroUnitario = precoVenda - precoCompra;
                    const valorTotal = precoCompra * quantidade;

                    document.getElementById('margemLucro').textContent = margem.toFixed(2) + '%';
                    document.getElementById('lucroUnitario').textContent = 'MT ' + lucroUnitario.toFixed(2).replace('.', ',');
                    document.getElementById('valorTotalEstoque').textContent = 'MT ' + valorTotal.toFixed(2).replace('.', ',');

                    // Cor baseada na margem
                    const margemElement = document.getElementById('margemLucro');
                    if (margem < 10) {
                        margemElement.className = 'fw-bold text-danger';
                    } else if (margem < 25) {
                        margemElement.className = 'fw-bold text-warning';
                    } else {
                        margemElement.className = 'fw-bold text-success';
                    }
                }
            }

            atualizarPreview() {
                const nome = document.getElementById('nome').value || '[Nome do Produto]';
                const descricao = document.getElementById('descricao').value || '[Descrição]';
                const quantidade = document.getElementById('quantidade_estoque').value || '0';
                const unidade = document.getElementById('tipo_quantidade').value;
                const precoVenda = document.getElementById('preco_venda').value || '0,00';

                const preview = `
                    <strong>${nome}</strong><br>
                    <small class="text-muted">${descricao}</small><br>
                    <span class="badge bg-primary">${quantidade} ${unidade}</span>
                    <span class="badge bg-success ms-1">MT ${precoVenda}</span>
                `;

                document.getElementById('previewProduto').innerHTML = preview;
            }

            parseFloatBr(value) {
                if (!value) return 0;
                return parseFloat(value.replace(',', '.'));
            }

            validarFormulario() {
                const precoCompra = this.parseFloatBr(document.getElementById('preco_compra').value);
                const precoVenda = this.parseFloatBr(document.getElementById('preco_venda').value);

                if (precoVenda <= precoCompra) {
                    this.mostrarToast('O preço de venda deve ser maior que o preço de compra', 'warning');
                    return false;
                }

                return true;
            }

            limparFormulario() {
                if (confirm('Deseja limpar todas as alterações?')) {
                    document.getElementById('formEditarProduto').reset();
                    this.calcularMargem();
                    this.atualizarPreview();
                    this.mostrarToast('Formulário limpo', 'info');
                }
            }

            mostrarToast(mensagem, tipo = 'info', duracao = 5000) {
                const toast = document.createElement('div');
                toast.className = `toast align-items-center text-bg-${tipo} border-0 position-fixed`;
                toast.style.cssText = 'top: 20px; right: 20px; z-index: 9999;';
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
                    Ctrl+S - Salvar Produto<br>
                    F1 - Ajuda
                `, 'info', 8000);
            }
        });
    </script>
</body>
</html>