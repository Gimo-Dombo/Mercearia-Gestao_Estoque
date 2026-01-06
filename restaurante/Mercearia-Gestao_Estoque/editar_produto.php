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
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Produto</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="css/index1.css">
    <link rel="stylesheet" href="css/mobile.css">
    <style>
        .required:after {
            content: " *";
            color: red;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1 class="my-4"><i class="bi bi-pencil-square"></i> Editar Produto</h1>
        
        <?php if (isset($erro)): ?>
            <div class="alert alert-danger"><?= $erro ?></div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="row g-3">
                <div class="col-md-6">
                    <label for="nome" class="form-label required">Nome do Produto</label>
                    <input type="text" class="form-control" id="nome" name="nome" required 
                           value="<?= htmlspecialchars($produto['nome']) ?>">
                </div>
                
                <div class="col-md-6">
                    <label for="descricao" class="form-label">Descrição</label>
                    <input type="text" class="form-control" id="descricao" name="descricao" 
                           value="<?= htmlspecialchars($produto['descricao'] ?? '') ?>">
                </div>
                
                <div class="col-md-4">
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
                
                <div class="col-md-4">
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
                
                <div class="col-md-2">
                    <label for="quantidade_estoque" class="form-label required">Quantidade</label>
                    <input type="text" class="form-control" id="quantidade_estoque" name="quantidade_estoque" required 
                           value="<?= number_format($produto['quantidade_estoque'], 2, ',', '') ?>">
                </div>
                
                <div class="col-md-2">
                    <label for="tipo_quantidade" class="form-label required">Unidade</label>
                    <select class="form-select" id="tipo_quantidade" name="tipo_quantidade" required>
                        <option value="un" <?= $produto['tipo_quantidade'] == 'un' ? 'selected' : '' ?>>un</option>
                        <option value="kg" <?= $produto['tipo_quantidade'] == 'kg' ? 'selected' : '' ?>>kg</option>
                        <option value="g" <?= $produto['tipo_quantidade'] == 'g' ? 'selected' : '' ?>>g</option>
                        <option value="l" <?= $produto['tipo_quantidade'] == 'l' ? 'selected' : '' ?>>l</option>
                        <option value="ml" <?= $produto['tipo_quantidade'] == 'ml' ? 'selected' : '' ?>>ml</option>
                    </select>
                </div>
                
                <div class="col-md-4">
                    <label for="preco_compra" class="form-label required">Preço de Compra (MT)</label>
                    <input type="text" class="form-control" id="preco_compra" name="preco_compra" required 
                           value="<?= number_format($produto['preco_compra'], 2, ',', '') ?>">
                </div>
                
                <div class="col-md-4">
                    <label for="preco_venda" class="form-label required">Preço de Venda (MT)</label>
                    <input type="text" class="form-control" id="preco_venda" name="preco_venda" required 
                           value="<?= number_format($produto['preco_venda'], 2, ',', '') ?>">
                </div>
                
                <div class="col-md-2">
                    <label for="serie_produto" class="form-label">Série Produto</label>
                    <input type="text" class="form-control" id="serie_produto" name="serie_produto" 
                           value="<?= htmlspecialchars($produto['serie_produto'] ?? '') ?>">
                </div>
                
                <div class="col-md-2">
                    <label for="serie_embalagem" class="form-label">Série Embalagem</label>
                    <input type="text" class="form-control" id="serie_embalagem" name="serie_embalagem" 
                           value="<?= htmlspecialchars($produto['serie_embalagem'] ?? '') ?>">
                </div>
                
                <div class="col-12">
                    <label for="observacoes" class="form-label">Observações</label>
                    <textarea class="form-control" id="observacoes" name="observacoes" rows="3"><?= htmlspecialchars($produto['observacoes'] ?? '') ?></textarea>
                </div>
                
                <div class="col-12 mt-4">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save"></i> Salvar Alterações
                    </button>
                    <a href="listar_produtos.php" class="btn btn-secondary">
                        <i class="bi bi-arrow-left"></i> Voltar
                    </a>
                </div>
            </div>
        </form>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Formatar números para o padrão brasileiro
        document.getElementById('preco_compra').addEventListener('blur', function(e) {
            let value = parseFloat(e.target.value.replace(',', '.'));
            if (!isNaN(value)) {
                e.target.value = value.toFixed(2).replace('.', ',');
            }
        });
        
        document.getElementById('preco_venda').addEventListener('blur', function(e) {
            let value = parseFloat(e.target.value.replace(',', '.'));
            if (!isNaN(value)) {
                e.target.value = value.toFixed(2).replace('.', ',');
            }
        });
        
        document.getElementById('quantidade_estoque').addEventListener('blur', function(e) {
            let value = parseFloat(e.target.value.replace(',', '.'));
            if (!isNaN(value)) {
                e.target.value = value.toFixed(2).replace('.', ',');
            }
        });
    </script>
</body>
</html>