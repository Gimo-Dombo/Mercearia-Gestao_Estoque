<?php
require 'db.php';
//require 'auth.php';
//requireAnyNivelAcesso(['admin', 'gerente']);

// Configurações de timezone
date_default_timezone_set('Africa/Maputo');

// Obter categorias e fornecedores
$categorias = $mysqli->query("SELECT id, nome FROM categorias WHERE ativo = 1 ORDER BY nome")->fetch_all(MYSQLI_ASSOC);
$fornecedores = $mysqli->query("SELECT id, nome FROM fornecedores WHERE ativo = 1 ORDER BY nome")->fetch_all(MYSQLI_ASSOC);

// Processar formulário
$mensagem = '';
$tipoMensagem = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $mysqli->begin_transaction();

        // Coletar e validar dados
        $nome = $mysqli->real_escape_string(trim($_POST['nome']));
        $codigo_barras = $mysqli->real_escape_string(trim($_POST['codigo_barras']));
        $categoria_id = (int)$_POST['categoria_id'];
        $preco_custo = (float)str_replace(',', '.', $_POST['preco_custo']);
        $preco_venda = (float)str_replace(',', '.', $_POST['preco_venda']);
        $quantidade_estoque = (float)$_POST['quantidade_estoque'];
        $estoque_minimo = (float)$_POST['estoque_minimo'];
        $tipo_quantidade = $mysqli->real_escape_string($_POST['tipo_quantidade']);
        $descricao = $mysqli->real_escape_string(trim($_POST['descricao']));
        $fornecedor_id = !empty($_POST['fornecedor_id']) ? (int)$_POST['fornecedor_id'] : null;
        $data_validade = !empty($_POST['data_validade']) ? $_POST['data_validade'] : null;

        // Validações
        if (empty($nome)) {
            throw new Exception("O nome do produto é obrigatório");
        }

        if ($preco_custo <= 0 || $preco_venda <= 0) {
            throw new Exception("Preços devem ser maiores que zero");
        }

        if ($preco_venda < $preco_custo) {
            throw new Exception("Preço de venda não pode ser menor que preço de custo");
        }

        // Verificar se código de barras já existe
        if (!empty($codigo_barras)) {
            $stmt = $mysqli->prepare("SELECT id FROM produtos WHERE codigo_barras = ?");
            $stmt->bind_param("s", $codigo_barras);
            $stmt->execute();
            if ($stmt->get_result()->num_rows > 0) {
                throw new Exception("Código de barras já está em uso");
            }
        }

        // Gerar código automático se não fornecido
        if (empty($codigo_barras)) {
            $codigo_barras = 'PROD' . date('YmdHis') . rand(100, 999);
        }

        // Inserir produto
        $stmt = $mysqli->prepare("INSERT INTO produtos 
            (nome, codigo_barras, categoria_id, preco_custo, preco_venda, 
             quantidade_estoque, estoque_minimo, tipo_quantidade, descricao, 
             fornecedor_id, data_validade, ativo) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)");
        
        $stmt->bind_param("ssiddddssiss", 
            $nome, $codigo_barras, $categoria_id, $preco_custo, $preco_venda,
            $quantidade_estoque, $estoque_minimo, $tipo_quantidade, $descricao,
            $fornecedor_id, $data_validade
        );

        if (!$stmt->execute()) {
            throw new Exception("Erro ao cadastrar produto: " . $stmt->error);
        }

        $produto_id = $stmt->insert_id;

        // Registrar no histórico se houver estoque inicial
        if ($quantidade_estoque > 0) {
            $stmt = $mysqli->prepare("INSERT INTO historico_estoque 
                (produto_id, usuario_id, quantidade, preco_custo, tipo_movimento, observacoes) 
                VALUES (?, ?, ?, ?, 'entrada', 'Estoque inicial')");
            $stmt->bind_param("iidd", $produto_id, $_SESSION['usuario_id'], $quantidade_estoque, $preco_custo);
            $stmt->execute();
        }

        $mysqli->commit();

        // Registrar log
        registrarLog([
            'acao' => 'Cadastro de produto',
            'descricao' => "Novo produto cadastrado: {$nome}",
            'tipo' => 'success',
            'tabela_afetada' => 'produtos',
            'registro_id' => $produto_id
        ]);

        $mensagem = "Produto cadastrado com sucesso!";
        $tipoMensagem = 'success';

        // Limpar formulário após sucesso
        $_POST = [];

    } catch (Exception $e) {
        $mysqli->rollback();
        $mensagem = $e->getMessage();
        $tipoMensagem = 'danger';
    }
}
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Novo Produto - Sistema Mercearia</title>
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

        .form-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: var(--border-radius-lg);
            box-shadow: var(--shadow-md);
            padding: 2rem;
            transition: var(--transition);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .form-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
        }

        .form-section {
            margin-bottom: 2rem;
            padding-bottom: 1.5rem;
            border-bottom: 2px solid #f1f5f9;
        }

        .form-section:last-child {
            border-bottom: none;
        }

        .section-header {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            margin-bottom: 1.5rem;
            color: var(--dark-color);
        }

        .section-header i {
            font-size: 1.5rem;
            color: var(--primary-color);
        }

        .section-header h3 {
            margin: 0;
            font-size: 1.3rem;
            font-weight: 600;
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

        .form-text {
            font-size: 0.8rem;
            color: var(--secondary-color);
            margin-top: 0.25rem;
        }

        .required::after {
            content: ' *';
            color: var(--danger-color);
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

        .calculadora-margem {
            background: rgba(248, 250, 252, 0.8);
            border-radius: var(--border-radius);
            padding: 1rem;
            margin-top: 1rem;
            border: 1px solid #e2e8f0;
        }

        .margem-resultado {
            background: var(--success-color);
            color: white;
            padding: 0.75rem;
            border-radius: var(--border-radius);
            text-align: center;
            font-weight: 700;
            margin-top: 0.5rem;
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

        .preview-card {
            background: rgba(248, 250, 252, 0.8);
            border-radius: var(--border-radius);
            padding: 1.5rem;
            margin-top: 1rem;
            border: 2px dashed #cbd5e1;
        }

        .preview-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 0.5rem;
            padding-bottom: 0.5rem;
            border-bottom: 1px solid #e2e8f0;
        }

        .preview-item:last-child {
            border-bottom: none;
            margin-bottom: 0;
        }

        @media (max-width: 768px) {
            .dashboard-container {
                padding: 10px;
            }

            .form-card {
                padding: 1.5rem;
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
                        <h1>Novo Produto 🆕</h1>
                        <p class="text-muted">Cadastre um novo produto no sistema</p>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="user-menu justify-content-end">
                        <a href="gerenciar_produtos.php" class="btn btn-outline me-2">
                            <i class="bi bi-arrow-left"></i> Voltar
                        </a>
                        <button type="button" class="btn btn-success" onclick="produtoManager.visualizarPrevia()">
                            <i class="bi bi-eye"></i> Visualizar
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Alertas -->
        <?php if ($mensagem): ?>
            <div class="alert alert-<?= $tipoMensagem ?> fade-in-up">
                <i class="bi bi-<?= $tipoMensagem === 'success' ? 'check-circle' : 'exclamation-circle' ?>"></i>
                <?= $mensagem ?>
            </div>
        <?php endif; ?>

        <!-- Formulário -->
        <div class="form-card fade-in-up">
            <form method="POST" id="formProduto">
                <div class="row">
                    <div class="col-md-8">
                        <!-- Informações Básicas -->
                        <div class="form-section">
                            <div class="section-header">
                                <i class="bi bi-info-circle"></i>
                                <h3>Informações Básicas</h3>
                            </div>

                            <div class="row">
                                <div class="col-md-8">
                                    <div class="form-group">
                                        <label class="form-label required" for="nome">Nome do Produto</label>
                                        <input type="text" id="nome" name="nome" class="form-control" 
                                               value="<?= htmlspecialchars($_POST['nome'] ?? '') ?>" 
                                               required placeholder="Ex: Arroz Integral">
                                        <div class="form-text">Nome completo do produto</div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label class="form-label" for="codigo_barras">Código de Barras</label>
                                        <input type="text" id="codigo_barras" name="codigo_barras" class="form-control"
                                               value="<?= htmlspecialchars($_POST['codigo_barras'] ?? '') ?>"
                                               placeholder="Opcional">
                                        <div class="form-text">
                                            <button type="button" class="btn btn-sm btn-outline mt-1" onclick="produtoManager.gerarCodigo()">
                                                <i class="bi bi-shuffle"></i> Gerar Código
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="form-label required" for="categoria_id">Categoria</label>
                                        <select id="categoria_id" name="categoria_id" class="form-control" required>
                                            <option value="">Selecione uma categoria</option>
                                            <?php foreach ($categorias as $categoria): ?>
                                            <option value="<?= $categoria['id'] ?>" 
                                                <?= ($_POST['categoria_id'] ?? '') == $categoria['id'] ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($categoria['nome']) ?>
                                            </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="form-label" for="fornecedor_id">Fornecedor</label>
                                        <select id="fornecedor_id" name="fornecedor_id" class="form-control">
                                            <option value="">Selecione um fornecedor</option>
                                            <?php foreach ($fornecedores as $fornecedor): ?>
                                            <option value="<?= $fornecedor['id'] ?>"
                                                <?= ($_POST['fornecedor_id'] ?? '') == $fornecedor['id'] ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($fornecedor['nome']) ?>
                                            </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="form-label" for="descricao">Descrição</label>
                                <textarea id="descricao" name="descricao" class="form-control" rows="3"
                                          placeholder="Descrição detalhada do produto..."><?= htmlspecialchars($_POST['descricao'] ?? '') ?></textarea>
                            </div>
                        </div>

                        <!-- Preços e Estoque -->
                        <div class="form-section">
                            <div class="section-header">
                                <i class="bi bi-currency-dollar"></i>
                                <h3>Preços e Estoque</h3>
                            </div>

                            <div class="row">
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label class="form-label required" for="preco_custo">Preço de Custo</label>
                                        <input type="text" id="preco_custo" name="preco_custo" class="form-control"
                                               value="<?= htmlspecialchars($_POST['preco_custo'] ?? '0,00') ?>" 
                                               required oninput="produtoManager.calcularMargem()">
                                        <div class="form-text">Preço de compra</div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label class="form-label required" for="preco_venda">Preço de Venda</label>
                                        <input type="text" id="preco_venda" name="preco_venda" class="form-control"
                                               value="<?= htmlspecialchars($_POST['preco_venda'] ?? '0,00') ?>" 
                                               required oninput="produtoManager.calcularMargem()">
                                        <div class="form-text">Preço para cliente</div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="calculadora-margem">
                                        <div class="text-center">
                                            <small class="text-muted">Margem de Lucro</small>
                                            <div class="margem-resultado" id="margemLucro">0%</div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label class="form-label" for="quantidade_estoque">Estoque Inicial</label>
                                        <input type="number" id="quantidade_estoque" name="quantidade_estoque" 
                                               class="form-control" step="0.01" min="0"
                                               value="<?= htmlspecialchars($_POST['quantidade_estoque'] ?? '0') ?>">
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label class="form-label" for="estoque_minimo">Estoque Mínimo</label>
                                        <input type="number" id="estoque_minimo" name="estoque_minimo" 
                                               class="form-control" step="0.01" min="0"
                                               value="<?= htmlspecialchars($_POST['estoque_minimo'] ?? '0') ?>">
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label class="form-label required" for="tipo_quantidade">Tipo de Quantidade</label>
                                        <select id="tipo_quantidade" name="tipo_quantidade" class="form-control" required>
                                            <option value="">Selecione...</option>
                                            <option value="un" <?= ($_POST['tipo_quantidade'] ?? '') == 'un' ? 'selected' : '' ?>>Unidade (un)</option>
                                            <option value="kg" <?= ($_POST['tipo_quantidade'] ?? '') == 'kg' ? 'selected' : '' ?>>Quilograma (kg)</option>
                                            <option value="g" <?= ($_POST['tipo_quantidade'] ?? '') == 'g' ? 'selected' : '' ?>>Grama (g)</option>
                                            <option value="l" <?= ($_POST['tipo_quantidade'] ?? '') == 'l' ? 'selected' : '' ?>>Litro (l)</option>
                                            <option value="ml" <?= ($_POST['tipo_quantidade'] ?? '') == 'ml' ? 'selected' : '' ?>>Mililitro (ml)</option>
                                            <option value="cx" <?= ($_POST['tipo_quantidade'] ?? '') == 'cx' ? 'selected' : '' ?>>Caixa (cx)</option>
                                            <option value="pct" <?= ($_POST['tipo_quantidade'] ?? '') == 'pct' ? 'selected' : '' ?>>Pacote (pct)</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <!-- Informações Adicionais -->
                        <div class="form-section">
                            <div class="section-header">
                                <i class="bi bi-calendar"></i>
                                <h3>Informações Adicionais</h3>
                            </div>

                            <div class="form-group">
                                <label class="form-label" for="data_validade">Data de Validade</label>
                                <input type="date" id="data_validade" name="data_validade" class="form-control"
                                       value="<?= htmlspecialchars($_POST['data_validade'] ?? '') ?>"
                                       min="<?= date('Y-m-d') ?>">
                                <div class="form-text">Opcional para produtos perecíveis</div>
                            </div>

                            <div class="form-group">
                                <label class="form-label">Status do Produto</label>
                                <div class="alert alert-info">
                                    <i class="bi bi-info-circle"></i>
                                    <strong>Produto será cadastrado como ATIVO</strong><br>
                                    <small>Você pode alterar o status posteriormente</small>
                                </div>
                            </div>
                        </div>

                        <!-- Prévia Rápida -->
                        <div class="form-section">
                            <div class="section-header">
                                <i class="bi bi-eye"></i>
                                <h3>Prévia</h3>
                            </div>

                            <div class="preview-card">
                                <div class="preview-item">
                                    <span>Nome:</span>
                                    <strong id="previewNome">-</strong>
                                </div>
                                <div class="preview-item">
                                    <span>Categoria:</span>
                                    <strong id="previewCategoria">-</strong>
                                </div>
                                <div class="preview-item">
                                    <span>Preço Venda:</span>
                                    <strong id="previewPreco">-</strong>
                                </div>
                                <div class="preview-item">
                                    <span>Estoque:</span>
                                    <strong id="previewEstoque">-</strong>
                                </div>
                                <div class="preview-item">
                                    <span>Status:</span>
                                    <strong class="text-success">ATIVO</strong>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Ações -->
                <div class="form-section text-center">
                    <button type="submit" class="btn btn-primary btn-lg">
                        <i class="bi bi-check-circle"></i> Cadastrar Produto
                    </button>
                    <button type="button" class="btn btn-outline" onclick="produtoManager.limparFormulario()">
                        <i class="bi bi-arrow-clockwise"></i> Limpar
                    </button>
                    <button type="button" class="btn btn-success" onclick="produtoManager.cadastrarEContinuar()">
                        <i class="bi bi-plus-circle"></i> Cadastrar e Continuar
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Sistema Avançado de Cadastro de Produtos
        class ProdutoManager {
            constructor() {
                this.init();
            }

            init() {
                this.bindEvents();
                this.atualizarPrevia();
            }

            bindEvents() {
                // Atualizar prévia em tempo real
                document.getElementById('nome').addEventListener('input', () => this.atualizarPrevia());
                document.getElementById('categoria_id').addEventListener('change', () => this.atualizarPrevia());
                document.getElementById('preco_venda').addEventListener('input', () => this.atualizarPrevia());
                document.getElementById('quantidade_estoque').addEventListener('input', () => this.atualizarPrevia());
                document.getElementById('tipo_quantidade').addEventListener('change', () => this.atualizarPrevia());

                // Formatação de preços
                document.getElementById('preco_custo').addEventListener('blur', (e) => this.formatarPreco(e.target));
                document.getElementById('preco_venda').addEventListener('blur', (e) => this.formatarPreco(e.target));

                // Validação do formulário
                document.getElementById('formProduto').addEventListener('submit', (e) => {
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
                                document.getElementById('formProduto').submit();
                                break;
                            case 's':
                                e.preventDefault();
                                this.cadastrarEContinuar();
                                break;
                        }
                    }
                });
            }

            formatarPreco(elemento) {
                let valor = elemento.value.replace(/[^\d,]/g, '');
                valor = valor.replace(',', '.');
                valor = parseFloat(valor).toFixed(2);
                elemento.value = valor.replace('.', ',');
                this.calcularMargem();
            }

            calcularMargem() {
                const precoCusto = this.parsePreco(document.getElementById('preco_custo').value);
                const precoVenda = this.parsePreco(document.getElementById('preco_venda').value);
                
                if (precoCusto > 0 && precoVenda > 0) {
                    const margem = ((precoVenda - precoCusto) / precoCusto) * 100;
                    document.getElementById('margemLucro').textContent = margem.toFixed(1) + '%';
                    
                    // Colorir baseado na margem
                    const elemento = document.getElementById('margemLucro');
                    if (margem < 10) {
                        elemento.style.background = 'var(--danger-color)';
                    } else if (margem < 20) {
                        elemento.style.background = 'var(--warning-color)';
                    } else {
                        elemento.style.background = 'var(--success-color)';
                    }
                }
            }

            parsePreco(valor) {
                return parseFloat(valor.replace(/[^\d,]/g, '').replace(',', '.')) || 0;
            }

            gerarCodigo() {
                const timestamp = new Date().getTime();
                const random = Math.floor(Math.random() * 1000);
                const codigo = `PROD${timestamp}${random}`.substring(0, 13);
                document.getElementById('codigo_barras').value = codigo;
                this.mostrarToast('Código gerado automaticamente', 'success');
            }

            atualizarPrevia() {
                const nome = document.getElementById('nome').value || '-';
                const categoriaSelect = document.getElementById('categoria_id');
                const categoria = categoriaSelect.options[categoriaSelect.selectedIndex]?.text || '-';
                const precoVenda = document.getElementById('preco_venda').value || '0,00';
                const quantidade = document.getElementById('quantidade_estoque').value || '0';
                const tipoQuantidade = document.getElementById('tipo_quantidade').value || 'un';

                document.getElementById('previewNome').textContent = nome.substring(0, 20) + (nome.length > 20 ? '...' : '');
                document.getElementById('previewCategoria').textContent = categoria;
                document.getElementById('previewPreco').textContent = precoVenda + ' MZN';
                document.getElementById('previewEstoque').textContent = quantidade + ' ' + tipoQuantidade;
            }

            visualizarPrevia() {
                this.atualizarPrevia();
                const previa = `
                    <strong>Prévia do Produto:</strong><br>
                    • Nome: ${document.getElementById('previewNome').textContent}<br>
                    • Categoria: ${document.getElementById('previewCategoria').textContent}<br>
                    • Preço: ${document.getElementById('previewPreco').textContent}<br>
                    • Estoque: ${document.getElementById('previewEstoque').textContent}<br>
                    • Margem: ${document.getElementById('margemLucro').textContent}
                `;
                this.mostrarToast(previa, 'info', 8000);
            }

            validarFormulario() {
                const nome = document.getElementById('nome').value.trim();
                const categoria = document.getElementById('categoria_id').value;
                const precoCusto = this.parsePreco(document.getElementById('preco_custo').value);
                const precoVenda = this.parsePreco(document.getElementById('preco_venda').value);
                const tipoQuantidade = document.getElementById('tipo_quantidade').value;

                if (!nome) {
                    this.mostrarToast('Por favor, informe o nome do produto', 'error');
                    document.getElementById('nome').focus();
                    return false;
                }

                if (!categoria) {
                    this.mostrarToast('Por favor, selecione uma categoria', 'error');
                    document.getElementById('categoria_id').focus();
                    return false;
                }

                if (precoCusto <= 0 || precoVenda <= 0) {
                    this.mostrarToast('Preços devem ser maiores que zero', 'error');
                    return false;
                }

                if (precoVenda < precoCusto) {
                    this.mostrarToast('Preço de venda não pode ser menor que preço de custo', 'error');
                    return false;
                }

                if (!tipoQuantidade) {
                    this.mostrarToast('Por favor, selecione o tipo de quantidade', 'error');
                    document.getElementById('tipo_quantidade').focus();
                    return false;
                }

                return true;
            }

            limparFormulario() {
                if (confirm('Deseja limpar todos os campos do formulário?')) {
                    document.getElementById('formProduto').reset();
                    this.calcularMargem();
                    this.atualizarPrevia();
                    this.mostrarToast('Formulário limpo com sucesso', 'success');
                }
            }

            cadastrarEContinuar() {
                if (this.validarFormulario()) {
                    // Adicionar flag para continuar cadastrando
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = 'continuar';
                    input.value = '1';
                    document.getElementById('formProduto').appendChild(input);
                    
                    document.getElementById('formProduto').submit();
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
                    Ctrl+Enter - Cadastrar Produto<br>
                    Ctrl+S - Cadastrar e Continuar<br>
                    F1 - Ajuda
                `, 'info', 8000);
            }
        });
    </script>
</body>
</html>