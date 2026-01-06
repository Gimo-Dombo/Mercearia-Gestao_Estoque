<?php
// config.php
require_once 'db.php';

function gerarSerieProduto($mysqli, $tipoQuantidade, $quantidadePorEmbalagem = 1) {
    $prefixo = '';
    switch ($tipoQuantidade) {
        case 'unidade':
            $prefixo = 'UNI';
            break;
        case 'caixa':
            $prefixo = 'CX';
            break;
        case 'embalagem':
            $prefixo = 'EMB';
            break;
        case 'saco':
            $prefixo = 'SAC';
            break;
        default:
            $prefixo = 'OUT';
    }
    
    $ano = date('Y');
    $mes = date('m');
    $sequencia = 1;
    
    // Obter última sequência
    $sql = "SELECT MAX(serie_produto) as ultima_serie FROM produtos_itens 
            WHERE serie_produto LIKE '$prefixo$ano$mes%'";
    $result = $mysqli->query($sql);
    if ($result && $row = $result->fetch_assoc()) {
        if ($row['ultima_serie']) {
            $ultimaSequencia = substr($row['ultima_serie'], -4);
            $sequencia = intval($ultimaSequencia) + 1;
        }
    }
    
    return $prefixo . $ano . $mes . str_pad($sequencia, 4, '0', STR_PAD_LEFT);
}

function gerarSerieEmbalagem($serieProduto, $tipoQuantidade, $quantidadePorEmbalagem) {
    if ($tipoQuantidade === 'unidade' || $quantidadePorEmbalagem <= 1) {
        return null;
    }
    
    return $serieProduto . '-' . str_pad(1, 3, '0', STR_PAD_LEFT) . 
           'a' . str_pad($quantidadePorEmbalagem, 3, '0', STR_PAD_LEFT);
}
?>

<?php
// cadastrar_produto.php
session_start();
require_once 'db.php';
/*
if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit();
}
*/ 

$erro = '';
$sucesso = '';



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

// Processar formulário de cadastro
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cadastrar'])) {
    $nome = trim($_POST['nome']);
    $categoriaId = $_POST['categoria_id'];
    $fornecedorId = !empty($_POST['fornecedor_id']) ? $_POST['fornecedor_id'] : null;
    $descricao = trim($_POST['descricao']);
    $tipoQuantidade = $_POST['tipo_quantidade'];
    $quantidadePorEmbalagem = ($tipoQuantidade === 'unidade') ? 1 : intval($_POST['quantidade_por_embalagem']);
    $quantidade = floatval($_POST['quantidade']);
    $precoCompra = floatval(str_replace(',', '.', $_POST['preco_compra']));
    $precoVenda = floatval(str_replace(',', '.', $_POST['preco_venda']));
    
    // Validar dados
    if (empty($nome) || $precoCompra <= 0 || $precoVenda <= 0 || $quantidade < 0) {
        $erro = "Preencha todos os campos obrigatórios corretamente!";
    } elseif ($precoVenda <= $precoCompra) {
        $erro = "O preço de venda deve ser maior que o preço de compra!";
    } else {
        // Verificar se produto já existe
        $sqlVerifica = "SELECT id, quantidade_estoque FROM produtos_itens WHERE nome = ? AND ativo = TRUE";
        $stmt = $mysqli->prepare($sqlVerifica);
        $stmt->bind_param("s", $nome);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            // Produto existe - atualizar estoque
            $produtoExistente = $result->fetch_assoc();
            $novoEstoque = $produtoExistente['quantidade_estoque'] + $quantidade;
            
            $sqlAtualiza = "UPDATE produtos_itens SET 
                           quantidade_estoque = ?,
                           data_atualizacao = NOW()
                           WHERE id = ?";
            $stmt = $mysqli->prepare($sqlAtualiza);
            $stmt->bind_param("di", $novoEstoque, $produtoExistente['id']);
            
            if ($stmt->execute()) {
                $sucesso = "Estoque do produto atualizado com sucesso!";
                
                // Registrar no histórico de preços
                registrarHistoricoPreco($mysqli, $produtoExistente['id'], $precoCompra, $precoVenda);
            } else {
                $erro = "Erro ao atualizar o produto existente!";
            }
        } else {
            // Produto novo - cadastrar
            $serieProduto = gerarSerieProduto($mysqli, $tipoQuantidade, $quantidadePorEmbalagem);
            $serieEmbalagem = gerarSerieEmbalagem($serieProduto, $tipoQuantidade, $quantidadePorEmbalagem);
            
            $sqlInserir = "INSERT INTO produtos_itens (
                          nome, categoria_id, fornecedor_id, descricao, 
                          tipo_quantidade, quantidade_por_embalagem, quantidade_estoque,
                          preco_compra, preco_venda, serie_produto, serie_embalagem
                          ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
            $stmt = $mysqli->prepare($sqlInserir);
            $stmt->bind_param(
                "siisdiiddss", 
                $nome, $categoriaId, $fornecedorId, $descricao,
                $tipoQuantidade, $quantidadePorEmbalagem, $quantidade,
                $precoCompra, $precoVenda, $serieProduto, $serieEmbalagem
            );
            
            if ($stmt->execute()) {
                $produtoId = $stmt->insert_id;
                $sucesso = "Produto cadastrado com sucesso! Série: $serieProduto";
                
                // Registrar no histórico de preços
                registrarHistoricoPreco($mysqli, $produtoId, $precoCompra, $precoVenda);
                
                // Registrar log
                registrarLog($mysqli, $produtoId, $_SESSION['usuario_id'], 'cadastro', "Produto cadastrado: $nome");
            } else {
                $erro = "Erro ao cadastrar o produto!";
            }
        }
    }
}

function registrarHistoricoPreco($mysqli, $produtoId, $precoCompra, $precoVenda) {
    $sql = "INSERT INTO historico_precos (produto_id, preco_compra, preco_venda) 
            VALUES (?, ?, ?)";
    $stmt = $mysqli->prepare($sql);
    $stmt->bind_param("idd", $produtoId, $precoCompra, $precoVenda);
    $stmt->execute();
}

function registrarLogs($mysqli, $produtoId, $usuarioId, $acao, $descricao) {
    $sql = "INSERT INTO logs_produtos (produto_id, usuario_id, acao, descricao) 
            VALUES (?, ?, ?, ?)";
    $stmt = $mysqli->prepare($sql);
    $stmt->bind_param("iiss", $produtoId, $usuarioId, $acao, $descricao);
    $stmt->execute();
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
        .required:after {
            content: " *";
            color: red;
        }
        .card {
            margin-top: 20px;
        }
        .form-section {
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-8">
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
    </script>
</body>
</html>