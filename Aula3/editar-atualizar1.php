<?php
require_once 'db.php';
require_once 'funcoes.php';





// Verifica se o usuário está logado e tem permissão
session_start();
if (!isset($_SESSION['usuario_id'])) {
    header('Location: login.php');
    exit;
}

// Processa a seleção do produto para edição
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['selecionar_produto'])) {
    $produto_id = filter_input(INPUT_POST, 'produto_id', FILTER_SANITIZE_NUMBER_INT);
    
    if ($produto_id) {
        header("Location: editar-atualizar1.php?id=$produto_id");
        exit;
    } else {
        $_SESSION['erro'] = 'Selecione um produto para editar';
    }
}

// Processa a atualização do produto
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['atualizar_produto'])) {
    // Dados básicos do produto com valores padrão
    $dados = [
        'id' => filter_input(INPUT_POST, 'id', FILTER_SANITIZE_NUMBER_INT),
        'nome' => trim(filter_input(INPUT_POST, 'nome', FILTER_SANITIZE_STRING)),
        'categoria_id' => filter_input(INPUT_POST, 'categoria_id', FILTER_SANITIZE_NUMBER_INT),
        'descricao' => trim(filter_input(INPUT_POST, 'descricao', FILTER_SANITIZE_STRING)),
        'tipo_quantidade' => filter_input(INPUT_POST, 'tipo_quantidade', FILTER_SANITIZE_STRING),
        'quantidade_por_embalagem' => !empty($_POST['quantidade_por_embalagem']) ? 
            filter_input(INPUT_POST, 'quantidade_por_embalagem', FILTER_SANITIZE_NUMBER_INT) : 1,
        'quantidade_estoque' => !empty($_POST['quantidade_estoque']) ? 
            filter_input(INPUT_POST, 'quantidade_estoque', FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION) : 0,
        'preco_custo' => !empty($_POST['preco_custo']) ? 
            filter_input(INPUT_POST, 'preco_custo', FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION) : 0,
        'preco_venda' => !empty($_POST['preco_venda']) ? 
            filter_input(INPUT_POST, 'preco_venda', FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION) : 0,
        'codigo_barras' => trim(filter_input(INPUT_POST, 'codigo_barras', FILTER_SANITIZE_STRING)),
        'unidade_medida' => filter_input(INPUT_POST, 'unidade_medida', FILTER_SANITIZE_STRING),
        'estoque_minimo' => !empty($_POST['estoque_minimo']) ? 
            filter_input(INPUT_POST, 'estoque_minimo', FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION) : 0,
        'margem_lucro' => !empty($_POST['margem_lucro']) ? 
            filter_input(INPUT_POST, 'margem_lucro', FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION) : 0,
        'fornecedor_id' => !empty($_POST['fornecedor_id']) ? 
            filter_input(INPUT_POST, 'fornecedor_id', FILTER_SANITIZE_NUMBER_INT) : NULL, // Permitir NULL para fornecedor_id
        'data_validade' => !empty($_POST['data_validade']) ? 
            filter_input(INPUT_POST, 'data_validade', FILTER_SANITIZE_STRING) : NULL,
        'observacoes' => trim(filter_input(INPUT_POST, 'observacoes', FILTER_SANITIZE_STRING)),
        'ativo' => isset($_POST['ativo']) ? 1 : 0
    ];

    // Validações básicas
    if (empty($dados['nome'])) {
        $_SESSION['erro'] = 'O nome do produto é obrigatório';
        header("Location: editar-atualizar1.php?id=" . $dados['id']);
        exit;
    }

    if ($dados['preco_custo'] < 0 || $dados['preco_venda'] < 0) {
        $_SESSION['erro'] = 'Os preços não podem ser negativos';
        header("Location: editar-atualizar1.php?id=" . $dados['id']);
        exit;
    }

    // Processamento da imagem
    $imagemNome = null;
    $removerImagem = isset($_POST['remover_imagem']);
    $diretorio = '../uploads/produtos/';

    if (!$removerImagem && isset($_FILES['imagem']) && $_FILES['imagem']['error'] === UPLOAD_ERR_OK) {
        try {
            // Verifica e cria diretório se necessário
            if (!file_exists($diretorio)) {
                if (!mkdir($diretorio, 0755, true)) {
                    throw new Exception('Não foi possível criar o diretório de upload.');
                }
            }

            // Verifica permissões
            if (!is_writable($diretorio)) {
                throw new Exception('Diretório de upload não tem permissão de escrita.');
            }

            // Configurações do upload
            $extensao = strtolower(pathinfo($_FILES['imagem']['name'], PATHINFO_EXTENSION));
            $extensoesPermitidas = ['jpg', 'jpeg', 'png', 'gif'];
            
            if (!in_array($extensao, $extensoesPermitidas)) {
                throw new Exception('Tipo de arquivo não permitido. Use apenas JPG, PNG ou GIF.');
            }
            
            if ($_FILES['imagem']['size'] > 2097152) {
                throw new Exception('O arquivo é muito grande. Tamanho máximo permitido: 2MB.');
            }
            
            $imagemNome = uniqid('prod_') . '.' . $extensao;
            
            if (!move_uploaded_file($_FILES['imagem']['tmp_name'], $diretorio . $imagemNome)) {
                throw new Exception('Erro ao mover o arquivo enviado.');
            }
            
            // Remove a imagem antiga se existir
            $produto = buscarProdutoPorId($dados['id']);
            if ($produto && !empty($produto['imagem'])) {
                $caminhoImagemAntiga = $diretorio . $produto['imagem'];
                if (file_exists($caminhoImagemAntiga)) {
                    unlink($caminhoImagemAntiga);
                }
            }
        } catch (Exception $e) {
            $_SESSION['erro'] = 'Erro no upload da imagem: ' . $e->getMessage();
            header("Location: editar-atualizar1.php?id=" . $dados['id']);
            exit;
        }
    } elseif ($removerImagem) {
        // Remove a imagem existente se marcado para remover
        $produto = buscarProdutoPorId($dados['id']);
        if ($produto && !empty($produto['imagem'])) {
            $caminhoImagem = $diretorio . $produto['imagem'];
            if (file_exists($caminhoImagem)) {
                unlink($caminhoImagem);
            }
        }
        $imagemNome = null;
    }

    // Adiciona a imagem aos dados se houver
    if ($imagemNome !== null) {
        $dados['imagem'] = $imagemNome;
    } elseif ($removerImagem) {
        $dados['imagem'] = null;
    }

    // Atualiza no banco de dados
    try {
        $resultado = atualizarProduto($dados);
        
        if ($resultado) {
            $_SESSION['sucesso'] = 'Produto atualizado com sucesso!';
            header("Location: editar-atualizar1.php?id=" . $dados['id']);
            exit;
        } else {
            // Se ocorrer erro, remove a imagem que foi enviada (se houver)
            if ($imagemNome && file_exists($diretorio . $imagemNome)) {
                unlink($diretorio . $imagemNome);
            }
            throw new Exception('Nenhuma alteração foi realizada no banco de dados.');
        }
    } catch (Exception $e) {
        $_SESSION['erro'] = 'Erro ao atualizar o produto: ' . $e->getMessage();
        header("Location: editar-atualizar1.php?id=" . $dados['id']);
        exit;
    }
}

// Busca todos os produtos ativos para seleção
$produtos = [];
if (!isset($_GET['id'])) {
    $result = $mysqli->query("SELECT id, nome, codigo_barras FROM produtos WHERE ativo = 1 ORDER BY nome");
    while ($row = $result->fetch_assoc()) {
        $produtos[] = $row;
    }
}

// Se tem ID na URL, busca o produto para edição
$produto = null;
if (isset($_GET['id'])) {
    $id = filter_var($_GET['id'], FILTER_SANITIZE_NUMBER_INT);
    $produto = buscarProdutoPorId($id);
    
    if (!$produto) {
        $_SESSION['erro'] = 'Produto não encontrado';
        header('Location: editar-atualizar1.php');
        exit;
    }
}

// Busca categorias ativas e fornecedores ativos para os selects
$categorias = buscarCategorias();
$fornecedores = buscarFornecedores();

$tituloPagina = $produto ? 'Editar Produto: ' . htmlspecialchars($produto['nome']) : 'Selecionar Produto para Edição';
?>

<!-- Restante do código HTML permanece o mesmo -->

<?php include 'includes/cabecalho.php'; ?>

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $tituloPagina ?> - Sistema de Gerenciamento de Produtos</title>
    <link rel="stylesheet" href="css/global.css">
    <link rel="stylesheet" href="css/cabecalho1.css">
    <link rel="stylesheet" href="css/formulario_produtos.css">
    <link rel="stylesheet" href="css/rodape.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="js/validacao.js"></script>
    <script src="js/mask.js"></script>
</head>

<main class="container">
    <h1><?= $tituloPagina ?></h1>
    
    <?php mostrarMensagens(); ?>
    
    <?php if (!$produto): ?>
        <!-- Formulário de seleção de produto -->
        <form action="editar-atualizar1.php" method="POST">
            <div class="form-group">
                <label for="produto_id">Selecione o Produto para Editar:</label>
                <select id="produto_id" name="produto_id" class="form-control" required>
                    <option value="">Selecione um produto...</option>
                    <?php foreach ($produtos as $p): ?>
                        <option value="<?= $p['id'] ?>">
                            <?= htmlspecialchars($p['nome']) ?> 
                            <?= $p['codigo_barras'] ? ' - ' . htmlspecialchars($p['codigo_barras']) : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="form-actions">
                <button type="submit" name="selecionar_produto" class="btn btn-primary">
                    <i class="fas fa-edit"></i> Editar Produto
                </button>
                <a href="produtos.php" class="btn btn-cancel">
                    <i class="fas fa-times"></i> Cancelar
                </a>
            </div>
        </form>
    <?php else: ?>
        <!-- Formulário de edição do produto -->
        <form action="editar-atualizar1.php" method="POST" enctype="multipart/form-data" id="form-produto">
            <input type="hidden" name="id" value="<?= $produto['id'] ?>">
            
            <div class="form-grid">
                <!-- Coluna 1 -->
                <div class="form-col">
                    <div class="form-group">
                        <label for="nome">Nome do Produto*</label>
                        <input type="text" id="nome" name="nome" required 
                               value="<?= htmlspecialchars($produto['nome']) ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="categoria_id">Categoria*</label>
                        <select id="categoria_id" name="categoria_id" required>
                            <option value="">Selecione uma categoria</option>
                            <?php foreach ($categorias as $categoria): ?>
                                <option value="<?= $categoria['id'] ?>" 
                                    <?= $produto['categoria_id'] == $categoria['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($categoria['nome']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="descricao">Descrição</label>
                        <textarea id="descricao" name="descricao" rows="3"><?= 
                            htmlspecialchars($produto['descricao']) 
                        ?></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="codigo_barras">Código de Barras</label>
                        <input type="text" id="codigo_barras" name="codigo_barras" 
                               value="<?= htmlspecialchars($produto['codigo_barras'] ?? '') ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="fornecedor_id">Fornecedor</label>
                        <select id="fornecedor_id" name="fornecedor_id">
                            <option value="">Selecione um fornecedor</option>
                            <?php foreach ($fornecedores as $fornecedor): ?>
                                <option value="<?= $fornecedor['id'] ?>" 
                                    <?= $produto['fornecedor_id'] == $fornecedor['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($fornecedor['nome']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                
                <!-- Coluna 2 -->
                <div class="form-col">
                    <div class="form-group">
                        <label for="tipo_quantidade">Tipo de Quantidade*</label>
                        <select id="tipo_quantidade" name="tipo_quantidade" required>
                            <option value="">Selecione</option>
                            <option value="unidade" <?= $produto['tipo_quantidade'] == 'unidade' ? 'selected' : '' ?>>Unidade</option>
                            <option value="caixa" <?= $produto['tipo_quantidade'] == 'caixa' ? 'selected' : '' ?>>Caixa</option>
                            <option value="embalagem" <?= $produto['tipo_quantidade'] == 'embalagem' ? 'selected' : '' ?>>Embalagem</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="quantidade_por_embalagem">Quantidade por Embalagem</label>
                        <input type="number" id="quantidade_por_embalagem" name="quantidade_por_embalagem" min="1" step="1"
                               value="<?= $produto['quantidade_por_embalagem'] ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="unidade_medida">Unidade de Medida*</label>
                        <select id="unidade_medida" name="unidade_medida" required>
                            <option value="">Selecione</option>
                            <option value="un" <?= $produto['unidade_medida'] == 'un' ? 'selected' : '' ?>>Unidades</option>
                            <option value="kg" <?= $produto['unidade_medida'] == 'kg' ? 'selected' : '' ?>>Quilogramas</option>
                            <option value="lt" <?= $produto['unidade_medida'] == 'lt' ? 'selected' : '' ?>>Litros</option>
                            <option value="mt" <?= $produto['unidade_medida'] == 'mt' ? 'selected' : '' ?>>Metros</option>
                            <option value="cx" <?= $produto['unidade_medida'] == 'cx' ? 'selected' : '' ?>>Caixas</option>
                            <option value="pc" <?= $produto['unidade_medida'] == 'pc' ? 'selected' : '' ?>>Pacotes</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="quantidade_estoque">Quantidade em Estoque*</label>
                        <input type="number" id="quantidade_estoque" name="quantidade_estoque" min="0" step="0.01" required
                               value="<?= $produto['quantidade_estoque'] ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="estoque_minimo">Estoque Mínimo</label>
                        <input type="number" id="estoque_minimo" name="estoque_minimo" min="0" step="0.01"
                               value="<?= $produto['estoque_minimo'] ?>">
                    </div>
                </div>
                
                <!-- Coluna 3 -->
                <div class="form-col">
                    <div class="form-group">
                        <label for="preco_custo">Preço de Custo*</label>
                        <input type="number" id="preco_custo" name="preco_custo" min="0" step="0.01" required
                               value="<?= $produto['preco_custo'] ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="margem_lucro">Margem de Lucro (%)</label>
                        <input type="number" id="margem_lucro" name="margem_lucro" min="0" max="1000" step="0.01"
                               value="<?= $produto['margem_lucro'] ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="preco_venda">Preço de Venda*</label>
                        <input type="number" id="preco_venda" name="preco_venda" min="0" step="0.01" required
                               value="<?= $produto['preco_venda'] ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="data_validade">Data de Validade</label>
                        <input type="date" id="data_validade" name="data_validade"
                               value="<?= $produto['data_validade'] ? date('Y-m-d', strtotime($produto['data_validade'])) : '' ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="ativo">Status</label>
                        <select id="ativo" name="ativo">
                            <option value="1" <?= $produto['ativo'] == 1 ? 'selected' : '' ?>>Ativo</option>
                            <option value="0" <?= $produto['ativo'] == 0 ? 'selected' : '' ?>>Inativo</option>
                        </select>
                    </div>
                </div>
            </div>
            
            <!-- Imagem do Produto -->
            <div class="form-group">
                <label for="imagem">Imagem do Produto</label>
                <input type="file" id="imagem" name="imagem" accept="image/*">
                
                <?php if (!empty($produto['imagem'])): ?>
                    <div class="imagem-atual">
                        <p>Imagem atual:</p>
                        <img src="../uploads/produtos/<?= htmlspecialchars($produto['imagem']) ?>" 
                             alt="Imagem do produto <?= htmlspecialchars($produto['nome']) ?>" width="150">
                        <label>
                            <input type="checkbox" name="remover_imagem" value="1"> Remover imagem
                        </label>
                    </div>
                <?php endif; ?>
            </div>
            
            <div class="form-group">
                <label for="observacoes">Observações</label>
                <textarea id="observacoes" name="observacoes" rows="3"><?= 
                    htmlspecialchars($produto['observacoes'] ?? '') 
                ?></textarea>
            </div>
            
            <div class="form-actions">
                <button type="submit" name="atualizar_produto" class="btn btn-primary">
                    <i class="fas fa-save"></i> Atualizar Produto
                </button>
                <a href="editar-atualizar.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Voltar para Seleção
                </a>
                <a href="produtos.php" class="btn btn-cancel">
                    <i class="fas fa-times"></i> Cancelar
                </a>
            </div>
        </form>
    <?php endif; ?>
</main>

<script>
// Validação do formulário
document.getElementById('form-produto').addEventListener('submit', function(e) {
    let valid = true;
    
    // Validação básica dos campos obrigatórios
    const requiredFields = ['nome', 'categoria_id', 'tipo_quantidade', 'unidade_medida', 
                           'quantidade_estoque', 'preco_custo', 'preco_venda'];
    
    requiredFields.forEach(field => {
        const element = document.getElementById(field);
        if (!element.value.trim()) {
            alert(`O campo ${element.labels[0].textContent} é obrigatório!`);
            element.focus();
            valid = false;
            return false;
        }
    });
    
    // Validação de preços
    const precoCusto = parseFloat(document.getElementById('preco_custo').value);
    const precoVenda = parseFloat(document.getElementById('preco_venda').value);
    
    if (precoCusto < 0 || precoVenda < 0) {
        alert('Os preços não podem ser negativos!');
        valid = false;
    }
    
    if (precoVenda < precoCusto) {
        if (!confirm('O preço de venda é menor que o preço de custo. Deseja continuar?')) {
            valid = false;
        }
    }
    
    if (!valid) {
        e.preventDefault();
    }
});

// Cálculo automático do preço de venda baseado na margem de lucro
document.getElementById('margem_lucro').addEventListener('change', function() {
    const margem = parseFloat(this.value) / 100;
    const precoCusto = parseFloat(document.getElementById('preco_custo').value);
    
    if (!isNaN(margem) && !isNaN(precoCusto)) {
        const precoVenda = precoCusto * (1 + margem);
        document.getElementById('preco_venda').value = precoVenda.toFixed(2);
    }
});

// Cálculo automático da margem de lucro quando o preço de venda é alterado
document.getElementById('preco_venda').addEventListener('change', function() {
    const precoCusto = parseFloat(document.getElementById('preco_custo').value);
    const precoVenda = parseFloat(this.value);
    
    if (!isNaN(precoCusto) && precoCusto > 0 && !isNaN(precoVenda)) {
        const margem = ((precoVenda - precoCusto) / precoCusto) * 100;
        document.getElementById('margem_lucro').value = margem.toFixed(2);
    }
});
</script>

<?php include 'includes/rodape.php'; ?>