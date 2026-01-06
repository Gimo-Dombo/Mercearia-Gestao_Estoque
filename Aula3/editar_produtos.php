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


$erro = '';
$sucesso = '';

// Obter ID do produto
$produtoId = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($produtoId <= 0) {
    header("Location: listar_prod.php");
    exit();
}

// Obter dados do produto
$sqlProduto = "SELECT p.*, c.nome as categoria_nome, f.nome as fornecedor_nome 
               FROM produtos p
               LEFT JOIN categorias c ON p.categoria_id = c.id
               LEFT JOIN fornecedores f ON p.fornecedor_id = f.id
               WHERE p.id = ?";
$stmt = $mysqli->prepare($sqlProduto);
$stmt->bind_param("i", $produtoId);
$stmt->execute();
$result = $stmt->get_result();
$produto = $result->fetch_assoc();

if (!$produto) {
    header("Location: listar_prod.php");
    exit();
}

// Obter categorias e fornecedores para os selects
$categorias = [];
$fornecedores = [];

$sqlCategorias = "SELECT id, nome FROM categorias WHERE ativo = TRUE ORDER BY nome";
$resultCategorias = $mysqli->query($sqlCategorias);
if ($resultCategorias) {
    $categorias = $resultCategorias->fetch_all(MYSQLI_ASSOC);
}

$sqlFornecedores = "SELECT id, nome FROM fornecedores WHERE ativo = TRUE ORDER BY nome";
$resultFornecedores = $mysqli->query($sqlFornecedores);
if ($resultFornecedores) {
    $fornecedores = $resultFornecedores->fetch_all(MYSQLI_ASSOC);
}

// Processar formulário de edição
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['atualizar'])) {
    $nome = trim($_POST['nome']);
    $categoriaId = $_POST['categoria_id'];
    $fornecedorId = !empty($_POST['fornecedor_id']) ? $_POST['fornecedor_id'] : null;
    $descricao = trim($_POST['descricao']);
    $tipoQuantidade = $_POST['tipo_quantidade'];
    $quantidadePorEmbalagem = ($tipoQuantidade === 'unidade') ? 1 : intval($_POST['quantidade_por_embalagem']);
    $quantidade = floatval($_POST['quantidade']);
    $precoCompra = floatval(str_replace(',', '.', $_POST['preco_compra']));
    $precoVenda = floatval(str_replace(',', '.', $_POST['preco_venda']));
    $ativo = isset($_POST['ativo']) ? 1 : 0;
    
    // Validar dados
    if (empty($nome) || $precoCompra <= 0 || $precoVenda <= 0 || $quantidade < 0) {
        $erro = "Preencha todos os campos obrigatórios corretamente!";
    } elseif ($precoVenda <= $precoCompra) {
        $erro = "O preço de venda deve ser maior que o preço de compra!";
    } else {
        // Verificar se nome do produto já existe (exceto para o próprio produto)
        $sqlVerifica = "SELECT id FROM produtos WHERE nome = ? AND id != ?";
        $stmt = $mysqli->prepare($sqlVerifica);
        $stmt->bind_param("si", $nome, $produtoId);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $erro = "Já existe um produto com este nome!";
        } else {
            // Atualizar produto
            $sqlAtualiza = "UPDATE produtos_itens SET 
                           nome = ?,
                           categoria_id = ?,
                           fornecedor_id = ?,
                           descricao = ?,
                           tipo_quantidade = ?,
                           quantidade_por_embalagem = ?,
                           quantidade_estoque = ?,
                           preco_compra = ?,
                           preco_venda = ?,
                           ativo = ?,
                           data_atualizacao = NOW()
                           WHERE id = ?";
            
            $stmt = $mysqli->prepare($sqlAtualiza);
            $stmt->bind_param(
                "siisdiiddii", 
                $nome, $categoriaId, $fornecedorId, $descricao,
                $tipoQuantidade, $quantidadePorEmbalagem, $quantidade,
                $precoCompra, $precoVenda, $ativo, $produtoId
            );
            
            if ($stmt->execute()) {
                $sucesso = "Produto atualizado com sucesso!";
                
                // Registrar no histórico de preços se os preços mudaram
                if ($precoCompra != $produto['preco_compra'] || $precoVenda != $produto['preco_venda']) {
                    registrarHistoricoPreco($mysqli, $produtoId, $precoCompra, $precoVenda);
                }
                
                // Registrar log

                                registrarLog($mysqli, $produtoId, $_SESSION['usuario_id'], 'edicao', 'Produto atualizado');
                
                // Atualizar os dados do produto para exibição
                $produto = [
                    'nome' => $nome,
                    'categoria_id' => $categoriaId,
                    'fornecedor_id' => $fornecedorId,
                    'descricao' => $descricao,
                    'tipo_quantidade' => $tipoQuantidade,
                    'quantidade_por_embalagem' => $quantidadePorEmbalagem,
                    'quantidade_estoque' => $quantidade,
                    'preco_compra' => $precoCompra,
                    'preco_venda' => $precoVenda,
                    'ativo' => $ativo,
                    'categoria_nome' => $produto['categoria_nome'], // Mantém o nome da categoria
                    'fornecedor_nome' => $produto['fornecedor_nome'] // Mantém o nome do fornecedor
                ];
            } else {
                $erro = "Erro ao atualizar produto: " . $stmt->error;
            }
        }
    }
}

// Função para registrar histórico de preços
function registrarHistoricoPreco($conn, $produtoId, $precoCompra, $precoVenda) {
    $sql = "INSERT INTO historico_precos (produto_id, preco_compra, preco_venda, data_alteracao) 
            VALUES (?, ?, ?, NOW())";
    $stmt = $mysqli->prepare($sql);
    $stmt->bind_param("idd", $produtoId, $precoCompra, $precoVenda);
    $stmt->execute();
}

// Função para registrar log de atividades
function registrarLog($conn, $produtoId, $usuarioId, $acao, $detalhes) {
    $sql = "INSERT INTO logs (produto_id, usuario_id, acao, detalhes, data) 
            VALUES (?, ?, ?, ?, NOW())";
    $stmt = $mysqli->prepare($sql);
    $stmt->bind_param("iiss", $produtoId, $usuarioId, $acao, $detalhes);
    $stmt->execute();
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Produto</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        .required:after {
            content: " *";
            color: red;
        }
    </style>
</head>
<body>
    <div class="container mt-4">
        <h2>Editar Produto</h2>
        <a href="listar_produtos.php" class="btn btn-secondary mb-3">
            <i class="bi bi-arrow-left"></i> Voltar
        </a>
        
        <?php if ($erro): ?>
            <div class="alert alert-danger"><?= $erro ?></div>
        <?php endif; ?>
        
        <?php if ($sucesso): ?>
            <div class="alert alert-success"><?= $sucesso ?></div>
        <?php endif; ?>
        
        <form method="post">
            <div class="row">
                <div class="col-md-6">
                    <div class="mb-3">
                        <label for="nome" class="form-label required">Nome do Produto</label>
                        <input type="text" class="form-control" id="nome" name="nome" 
                               value="<?= htmlspecialchars($produto['nome'] ?? '') ?>" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="categoria_id" class="form-label required">Categoria</label>
                        <select class="form-select" id="categoria_id" name="categoria_id" required>
                            <option value="">Selecione uma categoria</option>
                            <?php foreach ($categorias as $categoria): ?>
                                <option value="<?= $categoria['id'] ?>" 
                                    <?= ($categoria['id'] == $produto['categoria_id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($categoria['nome']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="fornecedor_id" class="form-label">Fornecedor</label>
                        <select class="form-select" id="fornecedor_id" name="fornecedor_id">
                            <option value="">Nenhum fornecedor</option>
                            <?php foreach ($fornecedores as $fornecedor): ?>
                                <option value="<?= $fornecedor['id'] ?>" 
                                    <?= ($fornecedor['id'] == $produto['fornecedor_id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($fornecedor['nome']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="descricao" class="form-label">Descrição</label>
                        <textarea class="form-control" id="descricao" name="descricao" rows="3"><?= htmlspecialchars($produto['descricao'] ?? '') ?></textarea>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label required">Tipo de Quantidade</label>
                        <div>
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="radio" name="tipo_quantidade" id="tipo_unidade" 
                                       value="unidade" <?= ($produto['tipo_quantidade'] == 'unidade') ? 'checked' : '' ?>>
                                <label class="form-check-label" for="tipo_unidade">Unidade</label>
                            </div>
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="radio" name="tipo_quantidade" id="tipo_embalagem" 
                                       value="embalagem" <?= ($produto['tipo_quantidade'] == 'embalagem') ? 'checked' : '' ?>>
                                <label class="form-check-label" for="tipo_embalagem">Embalagem</label>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3" id="quantidade_embalagem_group" 
                         style="<?= ($produto['tipo_quantidade'] == 'unidade') ? 'display: none;' : '' ?>">
                        <label for="quantidade_por_embalagem" class="form-label">Quantidade por Embalagem</label>
                        <input type="number" class="form-control" id="quantidade_por_embalagem" 
                               name="quantidade_por_embalagem" min="1" 
                               value="<?= $produto['quantidade_por_embalagem'] ?? 1 ?>">
                    </div>
                    
                    <div class="mb-3">
                        <label for="quantidade" class="form-label required">Quantidade em Estoque</label>
                        <input type="number" step="0.01" class="form-control" id="quantidade" 
                               name="quantidade" min="0" required 
                               value="<?= $produto['quantidade_estoque'] ?? 0 ?>">
                    </div>
                    
                    <div class="mb-3">
                        <label for="preco_compra" class="form-label required">Preço de Compra (R$)</label>
                        <input type="text" class="form-control" id="preco_compra" name="preco_compra" 
                               required value="<?= number_format($produto['preco_compra'] ?? 0, 2, ',', '.') ?>">
                    </div>
                    
                    <div class="mb-3">
                        <label for="preco_venda" class="form-label required">Preço de Venda (R$)</label>
                        <input type="text" class="form-control" id="preco_venda" name="preco_venda" 
                               required value="<?= number_format($produto['preco_venda'] ?? 0, 2, ',', '.') ?>">
                    </div>
                    
                    <div class="mb-3 form-check">
                        <input type="checkbox" class="form-check-input" id="ativo" 
                               name="ativo" <?= ($produto['ativo'] ?? 1) ? 'checked' : '' ?>>
                        <label class="form-check-label" for="ativo">Ativo</label>
                    </div>
                </div>
            </div>
            
            <button type="submit" name="atualizar" class="btn btn-primary">
                <i class="bi bi-save"></i> Atualizar Produto
            </button>
        </form>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Mostrar/ocultar campo de quantidade por embalagem conforme o tipo selecionado
        document.querySelectorAll('input[name="tipo_quantidade"]').forEach(radio => {
            radio.addEventListener('change', function() {
                const embalagemGroup = document.getElementById('quantidade_embalagem_group');
                if (this.value === 'embalagem') {
                    embalagemGroup.style.display = 'block';
                    document.getElementById('quantidade_por_embalagem').required = true;
                } else {
                    embalagemGroup.style.display = 'none';
                    document.getElementById('quantidade_por_embalagem').required = false;
                }
            });
        });

        // Formatar valores monetários ao sair do campo
        document.getElementById('preco_compra').addEventListener('blur', formatarMoeda);
        document.getElementById('preco_venda').addEventListener('blur', formatarMoeda);

        function formatarMoeda(e) {
            let valor = e.target.value.replace(/\./g, '').replace(',', '.');
            valor = parseFloat(valor).toFixed(2);
            e.target.value = valor.replace('.', ',');
        }
    </script>
</body>
</html>