<?php
// cadastrar_produto.php
session_start();
error_reporting(0);
ini_set('display_errors', 0);

require_once 'config.php';


/*
if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit();
}
*/

$erro = '';
$sucesso = '';

// Obter categorias e fornecedores
$categorias = $fornecedores = [];
$sqlCategorias = "SELECT id, nome FROM categorias WHERE ativo = TRUE ORDER BY nome";
$sqlFornecedores = "SELECT id, nome FROM fornecedores WHERE ativo = TRUE ORDER BY nome";

if ($result = $mysqli->query($sqlCategorias)) $categorias = $result->fetch_all(MYSQLI_ASSOC);
if ($result = $mysqli->query($sqlFornecedores)) $fornecedores = $result->fetch_all(MYSQLI_ASSOC);

// Processar formulário
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cadastrar'])) {
    // Coletar e sanitizar dados
    $dados = [
        'nome' => trim($_POST['nome']),
        'categoria_id' => (int)$_POST['categoria_id'],
        'fornecedor_id' => !empty($_POST['fornecedor_id']) ? (int)$_POST['fornecedor_id'] : null,
        'descricao' => trim($_POST['descricao']),
        'tipo_quantidade' => $_POST['tipo_quantidade'],
        'quantidade_por_embalagem' => ($_POST['tipo_quantidade'] === 'unidade') ? 1 : (int)$_POST['quantidade_por_embalagem'],
        'quantidade' => (float)str_replace(',', '.', $_POST['quantidade']),
        'preco_compra' => (float)str_replace(',', '.', $_POST['preco_compra']),
        'preco_venda' => (float)str_replace(',', '.', $_POST['preco_venda'])
    ];

    // Validação
    if ($erroValidacao = validarDadosProduto(
        $dados['nome'], 
        $dados['preco_compra'], 
        $dados['preco_venda'], 
        $dados['quantidade']
    )) {
        $erro = $erroValidacao;
    } else {
        // Verificar se produto já existe
        $sqlVerifica = "SELECT id, quantidade_estoque FROM produtos_itens WHERE nome = ? AND ativo = TRUE";
        $stmt = $mysqli->prepare($sqlVerifica);
        $stmt->bind_param("s", $dados['nome']);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            // Atualizar produto existente
            $produtoExistente = $result->fetch_assoc();
            $novoEstoque = $produtoExistente['quantidade_estoque'] + $dados['quantidade'];
            
            $sqlAtualiza = "UPDATE produtos_itens SET 
                           quantidade_estoque = ?,
                           data_atualizacao = NOW()
                           WHERE id = ?";
            $stmt = $mysqli->prepare($sqlAtualiza);
            $stmt->bind_param("di", $novoEstoque, $produtoExistente['id']);
            
            if ($stmt->execute()) {
                $sucesso = "Estoque do produto atualizado com sucesso!";
                registrarHistoricoPreco($mysqli, $produtoExistente['id'], $dados['preco_compra'], $dados['preco_venda']);
            } else {
                $erro = "Erro ao atualizar o produto existente!";
            }
        } else {
            // Cadastrar novo produto
            $dados['serie_produto'] = gerarSerieProduto($mysqli, $dados['tipo_quantidade'], $dados['quantidade_por_embalagem']);
            $dados['serie_embalagem'] = gerarSerieEmbalagem($dados['serie_produto'], $dados['tipo_quantidade'], $dados['quantidade_por_embalagem']);
            
            $sqlInserir = "INSERT INTO produtos_itens (
                          nome, categoria_id, fornecedor_id, descricao, 
                          tipo_quantidade, quantidade_por_embalagem, quantidade_estoque,
                          preco_compra, preco_venda, serie_produto, serie_embalagem
                          ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
            $stmt = $mysqli->prepare($sqlInserir);
            $stmt->bind_param(
                "siisdiiddss", 
                $dados['nome'], $dados['categoria_id'], $dados['fornecedor_id'], $dados['descricao'],
                $dados['tipo_quantidade'], $dados['quantidade_por_embalagem'], $dados['quantidade'],
                $dados['preco_compra'], $dados['preco_venda'], $dados['serie_produto'], $dados['serie_embalagem']
            );
            
            if ($stmt->execute()) {
                $produtoId = $stmt->insert_id;
                $sucesso = "Produto cadastrado com sucesso! Série: {$dados['serie_produto']}";
                
                registrarHistoricoPreco($mysqli, $produtoId, $dados['preco_compra'], $dados['preco_venda']);
                registrarLog($mysqli, $produtoId, $_SESSION['usuario_id'], 'cadastro', "Produto cadastrado: {$dados['nome']}");
            } else {
                $erro = "Erro ao cadastrar o produto!";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cadastrar Produto</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        .required:after { content: " *"; color: red; }
        .card { margin-top: 20px; }
        .form-section { margin-bottom: 20px; }
        .nav-tabs { margin-bottom: 20px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-10">
                <ul class="nav nav-tabs">
                    <li class="nav-item">
                        <a class="nav-link active" href="cadastrar_produto.php">
                            <i class="bi bi-box-seam"></i> Cadastrar Produto
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="cadastrar_fornecedor.php">
                            <i class="bi bi-truck"></i> Cadastrar Fornecedor
                        </a>
                    </li>

                     <li class="nav-item">
                        <a class="nav-link" href="clientes.php">
                            <i class="bi bi-truck"></i> Cadastrar Cliente
                        </a>
                    </li>

                </ul>
                
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h3><i class="bi bi-box-seam"></i> Cadastrar Produto</h3>
                    </div>
                    <div class="card-body">
                        <?php if ($erro): ?>
                            <div class="alert alert-danger"><?= $erro ?></div>
                        <?php endif; ?>
                        
                        <?php if ($sucesso): ?>
                            <div class="alert alert-success"><?= $sucesso ?></div>
                        <?php endif; ?>
                        
                        <form method="POST">
                            <!-- Formulário permanece o mesmo -->
                            <!-- ... -->

                             <div class="form-section">
                                <h5>Informações Básicas</h5>
                                <div class="mb-3">
                                    <label for="nome" class="form-label required">Nome do Produto</label>
                                    <input type="text" class="form-control" id="nome" name="nome" required>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="categoria_id" class="form-label required">Categoria</label>
                                            <select class="form-select" id="categoria_id" name="categoria_id" required>
                                                <option value="">Selecione...</option>
                                                <?php foreach ($categorias as $categoria): ?>
                                                    <option value="<?= $categoria['id'] ?>"><?= htmlspecialchars($categoria['nome']) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="fornecedor_id" class="form-label">Fornecedor (Opcional)</label>
                                            <select class="form-select" id="fornecedor_id" name="fornecedor_id">
                                                <option value="">Selecione...</option>
                                                <?php foreach ($fornecedores as $fornecedor): ?>
                                                    <option value="<?= $fornecedor['id'] ?>"><?= htmlspecialchars($fornecedor['nome']) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="descricao" class="form-label">Descrição (Opcional)</label>
                                    <textarea class="form-control" id="descricao" name="descricao" rows="2"></textarea>
                                </div>
                            </div>
                            
                            <div class="form-section">
                                <h5>Quantidade e Embalagem</h5>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="tipo_quantidade" class="form-label required">Tipo de Quantidade</label>
                                            <select class="form-select" id="tipo_quantidade" name="tipo_quantidade" required>
                                                <option value="unidade">Unidade</option>
                                                <option value="caixa">Caixa</option>
                                                <option value="embalagem">Embalagem</option>
                                                <option value="saco">Saco</option>
                                                <option value="outro">Outro</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="quantidade_por_embalagem" class="form-label">Quantidade por Embalagem</label>
                                            <input type="number" class="form-control" id="quantidade_por_embalagem" name="quantidade_por_embalagem" min="1" value="1">
                                            <small class="text-muted">Apenas para caixas, embalagens, etc.</small>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="quantidade" class="form-label required">Quantidade em Estoque</label>
                                    <input type="number" step="0.01" class="form-control" id="quantidade" name="quantidade" min="0" required>
                                </div>
                            </div>
                            
                            <div class="form-section">
                                <h5>Preços e Lucros</h5>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="preco_compra" class="form-label required">Preço de Compra (MT)</label>
                                            <input type="text" class="form-control" id="preco_compra" name="preco_compra" required>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="preco_venda" class="form-label required">Preço de Venda (MT)</label>
                                            <input type="text" class="form-control" id="preco_venda" name="preco_venda" required>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Lucro por Unidade (MT)</label>
                                            <input type="text" class="form-control" id="lucro_unidade" readonly>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Lucro Total (MT)</label>
                                            <input type="text" class="form-control" id="lucro_total" readonly>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Margem de Lucro (%)</label>
                                    <input type="text" class="form-control" id="margem_lucro" readonly>
                                </div>
                            </div>
                            
                            <div class="d-grid gap-2">
                                <button type="submit" name="cadastrar" class="btn btn-primary btn-lg">
                                    <i class="bi bi-save"></i> Cadastrar Produto
                                </button>
                            </div>

                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Código JavaScript permanece o mesmo
        // ... 

         // Calcular lucros automaticamente
        function calcularLucros() {
            const precoCompra = parseFloat(document.getElementById('preco_compra').value.replace(',', '.')) || 0;
            const precoVenda = parseFloat(document.getElementById('preco_venda').value.replace(',', '.')) || 0;
            const quantidade = parseFloat(document.getElementById('quantidade').value) || 0;
            
            if (precoCompra > 0 && precoVenda > 0) {
                const lucroUnidade = precoVenda - precoCompra;
                const lucroTotal = lucroUnidade * quantidade;
                const margemLucro = ((precoVenda - precoCompra) / precoCompra) * 100;
                
                document.getElementById('lucro_unidade').value = lucroUnidade.toFixed(2).replace('.', ',');
                document.getElementById('lucro_total').value = lucroTotal.toFixed(2).replace('.', ',');
                document.getElementById('margem_lucro').value = margemLucro.toFixed(2).replace('.', ',') + '%';
            }
        }
        
        // Habilitar/desabilitar quantidade por embalagem
        function atualizarQuantidadeEmbalagem() {
            const tipoQuantidade = document.getElementById('tipo_quantidade').value;
            const inputQuantidadeEmbalagem = document.getElementById('quantidade_por_embalagem');
            
            if (tipoQuantidade === 'unidade') {
                inputQuantidadeEmbalagem.value = 1;
                inputQuantidadeEmbalagem.disabled = true;
            } else {
                inputQuantidadeEmbalagem.disabled = false;
            }
        }
        
        // Event listeners
        document.getElementById('preco_compra').addEventListener('input', calcularLucros);
        document.getElementById('preco_venda').addEventListener('input', calcularLucros);
        document.getElementById('quantidade').addEventListener('input', calcularLucros);
        document.getElementById('tipo_quantidade').addEventListener('change', atualizarQuantidadeEmbalagem);
        
        // Formatar valores monetários
        document.getElementById('preco_compra').addEventListener('blur', function() {
            this.value = parseFloat(this.value.replace(',', '.')).toFixed(2).replace('.', ',');
        });
        
        document.getElementById('preco_venda').addEventListener('blur', function() {
            this.value = parseFloat(this.value.replace(',', '.')).toFixed(2).replace('.', ',');
        });
        
        // Inicializar
        atualizarQuantidadeEmbalagem();



        calcularLucros();




    </script>
</body>
</html>