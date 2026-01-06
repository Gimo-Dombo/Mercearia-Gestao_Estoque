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
    
    $stmt = $mysqli->prepare("INSERT INTO produtos (nome, descricao, preco, quantidade_estoque, estoque_minimo, categoria_id, data_validade) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssddiis", $nome, $descricao, $preco, $quantidade, $estoque_minimo, $categoria_id, $data_validade);
    
    if ($stmt->execute()) {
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
    <link rel="stylesheet" href="css/style.css">
      <link rel="stylesheet" href="css/index.css">
      <link rel="stylesheet" href="css/usuario.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <?php include 'includes/header_admin1.php'; ?>

    <div class="container">
        <h1><i class="fas fa-box-open"></i> Adicionar Novo Produto</h1>
        
        <?php if (isset($_SESSION['mensagem_erro'])): ?>
            <div class="alert alert-danger">
                <?= htmlspecialchars($_SESSION['mensagem_erro']); unset($_SESSION['mensagem_erro']); ?>
            </div>
        <?php endif; ?>
        
        <form method="POST" class="form-produto">
            <div class="form-group">
                <label for="nome">Nome do Produto*</label>
                <input type="text" name="nome" id="nome" required>
            </div>
            
            <div class="form-group">
                <label for="descricao">Descrição</label>
                <textarea name="descricao" id="descricao" rows="3"></textarea>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="preco">Preço (MZN)*</label>
                    <input type="text" name="preco" id="preco" required>
                </div>
                
                <div class="form-group">
                    <label for="quantidade">Quantidade em Estoque*</label>
                    <input type="number" name="quantidade" id="quantidade" min="0" required>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="estoque_minimo">Estoque Mínimo*</label>
                    <input type="number" name="estoque_minimo" id="estoque_minimo" min="1" required>
                </div>
                
                <div class="form-group">
                    <label for="categoria_id">Categoria*</label>
                    <select name="categoria_id" id="categoria_id" required>
                        <option value="">Selecione...</option>
                        <?php foreach ($categorias as $categoria): ?>
                            <option value="<?= $categoria['id'] ?>"><?= htmlspecialchars($categoria['nome']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            
            <div class="form-group">
                <label for="data_validade">Data de Validade (opcional)</label>
                <input type="date" name="data_validade" id="data_validade">
            </div>
            
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-save"></i> Salvar Produto
            </button>
            <a href="produtos.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Voltar
            </a>
        </form>
    </div>
    
    <?php include 'includes/footer.php'; ?>
    
    <script>
        // Máscara para o preço
        document.getElementById('preco').addEventListener('input', function(e) {
            this.value = this.value.replace(/[^0-9,]/g, '').replace(/(\..*)\./g, '$1');
        });
    </script>
</body>
</html>