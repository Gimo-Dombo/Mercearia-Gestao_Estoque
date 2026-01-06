<?php
session_start();
require 'db.php';
require 'auth.php';

if ($_SESSION['nivel_acesso'] !== 'admin') {
    header("Location: acesso_negado.php");
    exit();
}

// Processar formulário
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = $mysqli->real_escape_string($_POST['nome']);
    $descricao = $mysqli->real_escape_string($_POST['descricao']);
    $preco = str_replace(',', '.', $_POST['preco']);
    $quantidade = $_POST['quantidade'];
    $estoque_minimo = $_POST['estoque_minimo'];
    $categoria_id = $_POST['categoria_id'];
    $data_validade = $_POST['data_validade'] ?: null;
    $codigo_barras = $_POST['codigo_barras'] ?: null;
    $unidade_medida = $_POST['unidade_medida'] ?: 'un';
    $peso = $_POST['peso'] ?: null;
    $dimensoes = $_POST['dimensoes'] ?: null;
    
    // Upload de imagem
    $imagem_path = null;
    if (isset($_FILES['imagem']) && $_FILES['imagem']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = 'uploads/produtos/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        $file_extension = pathinfo($_FILES['imagem']['name'], PATHINFO_EXTENSION);
        $filename = uniqid() . '.' . $file_extension;
        $target_path = $upload_dir . $filename;
        
        if (move_uploaded_file($_FILES['imagem']['tmp_name'], $target_path)) {
            $imagem_path = $target_path;
        }
    }
    
    $stmt = $mysqli->prepare("INSERT INTO produtos (nome, descricao, preco_venda, quantidade_estoque, estoque_minimo, categoria_id, data_validade, codigo_barras, unidade_medida, peso, dimensoes, imagem) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssddiissssss", $nome, $descricao, $preco, $quantidade, $estoque_minimo, $categoria_id, $data_validade, $codigo_barras, $unidade_medida, $peso, $dimensoes, $imagem_path);
    
    if ($stmt->execute()) {
        $produto_id = $stmt->insert_id;
        
        // Registrar no log
        $log_stmt = $mysqli->prepare("INSERT INTO logs_sistema (acao, usuario, detalhes) VALUES (?, ?, ?)");
        $acao = "Produto adicionado";
        $detalhes = "Produto ID: $produto_id - $nome";
        $log_stmt->bind_param("sss", $acao, $_SESSION['nome'], $detalhes);
        $log_stmt->execute();
        
        $_SESSION['mensagem_sucesso'] = "Produto adicionado com sucesso!";
        header("Location: produtos.php");
        exit();
    } else {
        $_SESSION['mensagem_erro'] = "Erro ao adicionar produto: " . $mysqli->error;
    }
}

// Obter categorias
$categorias = $mysqli->query("SELECT id, nome FROM categorias WHERE ativo = 1 ORDER BY nome")->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Adicionar Produto - Sistema Mercearia</title>
    <link rel="stylesheet" href="css/style1A.css">
   <!-- <link rel="stylesheet" href="css/index.css" -->
   <!-- <link rel="stylesheet" href="css/usuario.css" -->
    <link rel="stylesheet" href="css/produtos1.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <?php include 'includes/header_admin.php'; ?>

    <div class="container">
        <div class="page-header">
            <h1><i class="fas fa-box-open"></i> Adicionar Novo Produto</h1>
            <p class="page-subtitle">Preencha os dados do novo produto</p>
        </div>
        
        <?php if (isset($_SESSION['mensagem_erro'])): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i>
                <?= htmlspecialchars($_SESSION['mensagem_erro']); unset($_SESSION['mensagem_erro']); ?>
            </div>
        <?php endif; ?>
        
        <form method="POST" class="form-produto" enctype="multipart/form-data">
            <div class="form-grid">
                <!-- Informações Básicas -->
                <div class="form-section">
                    <h2><i class="fas fa-info-circle"></i> Informações Básicas</h2>
                    
                    <div class="form-group">
                        <label for="nome" class="required">Nome do Produto</label>
                        <input type="text" name="nome" id="nome" required maxlength="255" 
                               placeholder="Digite o nome do produto">
                        <div class="form-hint">Máximo 255 caracteres</div>
                    </div>
                    
                    <div class="form-group">
                        <label for="descricao">Descrição</label>
                        <textarea name="descricao" id="descricao" rows="3" 
                                  placeholder="Descreva o produto..."></textarea>
                        <div class="form-hint">Opcional - máximo 1000 caracteres</div>
                    </div>
                    
                    <div class="form-group">
                        <label for="categoria_id" class="required">Categoria</label>
                        <select name="categoria_id" id="categoria_id" required>
                            <option value="">Selecione uma categoria...</option>
                            <?php foreach ($categorias as $categoria): ?>
                                <option value="<?= $categoria['id'] ?>">
                                    <?= htmlspecialchars($categoria['nome']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <!-- Preço e Estoque -->
                <div class="form-section">
                    <h2><i class="fas fa-money-bill-wave"></i> Preço e Estoque</h2>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="preco" class="required">Preço (MZN)</label>
                            <div class="input-with-icon">
                                <i class="fas fa-money-bill"></i>
                                <input type="text" name="preco" id="preco" required 
                                       placeholder="0,00" class="price-input">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="unidade_medida">Unidade de Medida</label>
                            <select name="unidade_medida" id="unidade_medida">
                                <option value="un">Unidade (un)</option>
                                <option value="kg">Quilograma (kg)</option>
                                <option value="g">Grama (g)</option>
                                <option value="l">Litro (l)</option>
                                <option value="ml">Mililitro (ml)</option>
                                <option value="cx">Caixa (cx)</option>
                                <option value="pct">Pacote (pct)</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="quantidade" class="required">Quantidade em Estoque</label>
                            <input type="number" name="quantidade" id="quantidade" min="0" required 
                                   value="0">
                        </div>
                        
                        <div class="form-group">
                            <label for="estoque_minimo" class="required">Estoque Mínimo</label>
                            <input type="number" name="estoque_minimo" id="estoque_minimo" min="1" 
                                   required value="5">
                        </div>
                    </div>
                </div>

                <!-- Informações Adicionais -->
                <div class="form-section">
                    <h2><i class="fas fa-barcode"></i> Informações Adicionais</h2>
                    
                    <div class="form-group">
                        <label for="codigo_barras">Código de Barras</label>
                        <div class="input-with-actions">
                            <input type="text" name="codigo_barras" id="codigo_barras" 
                                   placeholder="Digite ou escaneie o código de barras">
                            <button type="button" class="btn-icon" onclick="gerarCodigoBarras()" 
                                    title="Gerar código aleatório">
                                <i class="fas fa-sync-alt"></i>
                            </button>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="data_validade">Data de Validade</label>
                        <input type="date" name="data_validade" id="data_validade" 
                               min="<?= date('Y-m-d') ?>">
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="peso">Peso (kg)</label>
                            <input type="number" name="peso" id="peso" step="0.001" min="0" 
                                   placeholder="0.000">
                        </div>
                        
                        <div class="form-group">
                            <label for="dimensoes">Dimensões (cm)</label>
                            <input type="text" name="dimensoes" id="dimensoes" 
                                   placeholder="L x A x C">
                        </div>
                    </div>
                </div>

                <!-- Imagem do Produto -->
                <div class="form-section">
                    <h2><i class="fas fa-image"></i> Imagem do Produto</h2>
                    
                    <div class="image-upload-container">
                        <div class="image-preview" id="imagePreview">
                            <i class="fas fa-camera"></i>
                            <span>Nenhuma imagem selecionada</span>
                        </div>
                        
                        <div class="upload-actions">
                            <input type="file" name="imagem" id="imagem" 
                                   accept="image/*" class="file-input">
                            <label for="imagem" class="btn btn-secondary">
                                <i class="fas fa-upload"></i> Escolher Imagem
                            </label>
                            <button type="button" class="btn btn-outline" onclick="limparImagem()">
                                <i class="fas fa-times"></i> Limpar
                            </button>
                        </div>
                        
                        <div class="upload-info">
                            <small>Formatos: JPG, PNG, GIF • Máx: 2MB • Recomendado: 400x400px</small>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Resumo Rápido -->
            <div class="form-summary">
                <h3><i class="fas fa-clipboard-check"></i> Resumo do Produto</h3>
                <div class="summary-content">
                    <div class="summary-item">
                        <span class="summary-label">Nome:</span>
                        <span id="summaryNome" class="summary-value">-</span>
                    </div>
                    <div class="summary-item">
                        <span class="summary-label">Preço:</span>
                        <span id="summaryPreco" class="summary-value">-</span>
                    </div>
                    <div class="summary-item">
                        <span class="summary-label">Estoque:</span>
                        <span id="summaryEstoque" class="summary-value">-</span>
                    </div>
                    <div class="summary-item">
                        <span class="summary-label">Categoria:</span>
                        <span id="summaryCategoria" class="summary-value">-</span>
                    </div>
                </div>
            </div>

            <!-- Ações do Formulário -->
            <div class="form-actions">
                <button type="submit" class="btn btn-primary btn-lg">
                    <i class="fas fa-save"></i> Salvar Produto
                </button>
                <button type="button" class="btn btn-outline" onclick="previewProduto()">
                    <i class="fas fa-eye"></i> Pré-visualizar
                </button>
                <a href="produtos.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Voltar
                </a>
                <button type="reset" class="btn btn-outline" onclick="limparFormulario()">
                    <i class="fas fa-eraser"></i> Limpar
                </button>
            </div>
        </form>
    </div>
    
    <?php include 'includes/footer.php'; ?>
    
    <!-- Modal de Preview -->
    <div id="previewModal" class="modal">
        <div class="modal-content modal-lg">
            <div class="modal-header">
                <h3><i class="fas fa-eye"></i> Pré-visualização do Produto</h3>
                <button class="close-modal">&times;</button>
            </div>
            <div class="modal-body">
                <div id="previewContent"></div>
            </div>
        </div>
    </div>

    <script src="js/produtos.js"></script>
</body>
</html>