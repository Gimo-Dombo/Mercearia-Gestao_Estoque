  <?php
session_start();
include 'db.php';
/*
if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit();
}
    */

// Processar novo produto
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $categoria_id = $_POST['categoria_id'] ?? null;
    $codigo_barras = $_POST['codigo_barras'] ?? null;
    $nome = $_POST['nome'];
    $descricao = $_POST['descricao'] ?? null;
    $preco_compra = str_replace(',', '.', $_POST['preco_compra']);
    $preco_venda = str_replace(',', '.', $_POST['preco_venda']);
    $quantidade_estoque = $_POST['quantidade_estoque'] ?? 0;
    $estoque_minimo = $_POST['estoque_minimo'] ?? 10;
    $unidade_medida = $_POST['unidade_medida'] ?? 'un';
    
    $query = "INSERT INTO produtos (
                categoria_id, codigo_barras, nome, descricao, 
                preco_compra, preco_venda, quantidade_estoque, 
                estoque_minimo, unidade_medida
              ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
    
    $stmt = $mysqli->prepare($query);
    $stmt->bind_param(
        "isssddiis", 
        $categoria_id, $codigo_barras, $nome, $descricao,
        $preco_compra, $preco_venda, $quantidade_estoque,
        $estoque_minimo, $unidade_medida
    );
    
    if ($stmt->execute()) {
        $_SESSION['success_message'] = "Produto cadastrado com sucesso!";
        header("Location: produtos.php");
        exit();
    } else {
        $error = "Erro ao cadastrar produto: " . $stmt->error;
    }
    
    $stmt->close();
}

// Buscar categorias
$categorias = $mysqli->query("SELECT id, nome FROM categorias WHERE ativo = TRUE ORDER BY nome");
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Novo Produto - Mercearia Excelência</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/index.css">
    <link rel="stylesheet" href="css/mobile.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <?php include 'includes/header_admin1.php'; ?>
    
    <div class="container">
        <h1>Cadastrar Novo Produto</h1>
        
        <?php if (isset($error)): ?>
        <div class="alert alert-danger">
            <?= $error ?>
        </div>
        <?php endif; ?>
        
        <form method="POST" class="product-form">
            <div class="form-grid">
                <div class="form-section">
                    <h2>Informações Básicas</h2>
                    
                    <div class="form-group">
                        <label for="nome">Nome do Produto *</label>
                        <input type="text" id="nome" name="nome" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="categoria_id">Categoria</label>
                        <select id="categoria_id" name="categoria_id">
                            <option value="">Selecione uma categoria</option>
                            <?php while ($categoria = $categorias->fetch_assoc()): ?>
                            <option value="<?= $categoria['id'] ?>"><?= $categoria['nome'] ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="codigo_barras">Código de Barras</label>
                        <input type="text" id="codigo_barras" name="codigo_barras">
                        <button type="button" id="scan-barcode" class="btn btn-sm btn-secondary">
                            <i class="fas fa-barcode"></i> Ler Código
                        </button>
                    </div>
                    
                    <div class="form-group">
                        <label for="descricao">Descrição</label>
                        <textarea id="descricao" name="descricao" rows="3"></textarea>
                    </div>
                </div>
                
                <div class="form-section">
                    <h2>Preços e Estoque</h2>
                    
                    <div class="form-group">
                        <label for="preco_compra">Preço de Compra (MZN) *</label>
                        <input type="text" id="preco_compra" name="preco_compra" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="preco_venda">Preço de Venda (MZN) *</label>
                        <input type="text" id="preco_venda" name="preco_venda" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="quantidade_estoque">Quantidade em Estoque *</label>
                        <input type="number" id="quantidade_estoque" name="quantidade_estoque" value="0" min="0" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="estoque_minimo">Estoque Mínimo</label>
                        <input type="number" id="estoque_minimo" name="estoque_minimo" value="10" min="1">
                    </div>
                    
                    <div class="form-group">
                        <label for="unidade_medida">Unidade de Medida</label>
                        <select id="unidade_medida" name="unidade_medida">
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
            </div>
            
            <div class="form-actions">
                <a href="produtos.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Voltar
                </a>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Salvar Produto
                </button>
            </div>
        </form>
    </div>
    
    <?php include 'includes/footer.php'; ?>
    
    <script src="js/script.js"></script>
    <script>
    // Formatação de valores monetários
    document.getElementById('preco_compra').addEventListener('blur', function(e) {
        let value = parseFloat(e.target.value.replace(',', '.')).toFixed(2);
        e.target.value = value.replace('.', ',');
    });
    
    document.getElementById('preco_venda').addEventListener('blur', function(e) {
        let value = parseFloat(e.target.value.replace(',', '.')).toFixed(2);
        e.target.value = value.replace('.', ',');
    });
    </script>
</body>
</html>