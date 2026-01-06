<?php
require_once 'db.php';
require_once 'funcoes.php';

// Verifica se é edição (tem ID na URL)
$produto = null;
$edicao = false;

if (isset($_GET['id'])) {
    $edicao = true;
    $id = filter_var($_GET['id'], FILTER_SANITIZE_NUMBER_INT);
    $produto = buscarProdutoPorId($id);
    
    if (!$produto) {
        header('Location: produtos.php?error=Produto não encontrado');
        exit;
    }
}

// Busca categorias e fornecedores para os selects
$categorias = buscarCategorias();
$fornecedores = buscarFornecedores();

$tituloPagina = $edicao ? 'Editar Produto' : 'Adicionar Novo Produto';
?>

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
    
    <form action="salvar_produto.php" method="POST" enctype="multipart/form-data" id="form-produto">
        <input type="hidden" name="id" value="<?= $edicao ? $produto['id'] : '' ?>">
        
        <div class="form-grid">
            <!-- Coluna 1 -->
            <div class="form-col">
                <div class="form-group">
                    <label for="nome">Nome do Produto*</label>
                    <input type="text" id="nome" name="nome" required 
                           value="<?= $edicao ? htmlspecialchars($produto['nome']) : '' ?>">
                </div>
                
                <div class="form-group">
                    <label for="categoria_id">Categoria*</label>
                    <select id="categoria_id" name="categoria_id" required>
                        <option value="">Selecione uma categoria</option>
                        <?php foreach ($categorias as $categoria): ?>
                            <option value="<?= $categoria['id'] ?>" 
                                <?= $edicao && $produto['categoria_id'] == $categoria['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($categoria['nome']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="descricao">Descrição</label>
                    <textarea id="descricao" name="descricao" rows="3"><?= 
                        $edicao ? htmlspecialchars($produto['descricao']) : '' 
                    ?></textarea>
                </div>
                
                <div class="form-group">
                    <label for="codigo_barras">Código de Barras</label>
                    <input type="text" id="codigo_barras" name="codigo_barras" 
                           value="<?= $edicao ? htmlspecialchars($produto['codigo_barras']) : '' ?>">
                </div>
                
                <div class="form-group">
                    <label for="fornecedor_id">Fornecedor</label>
                    <select id="fornecedor_id" name="fornecedor_id">
                        <option value="">Selecione um fornecedor</option>
                        <?php foreach ($fornecedores as $fornecedor): ?>
                            <option value="<?= $fornecedor['id'] ?>" 
                                <?= $edicao && $produto['fornecedor_id'] == $fornecedor['id'] ? 'selected' : '' ?>>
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
                        <option value="unidade" <?= $edicao && $produto['tipo_quantidade'] == 'unidade' ? 'selected' : '' ?>>Unidade</option>
                        <option value="caixa" <?= $edicao && $produto['tipo_quantidade'] == 'caixa' ? 'selected' : '' ?>>Caixa</option>
                        <option value="embalagem" <?= $edicao && $produto['tipo_quantidade'] == 'embalagem' ? 'selected' : '' ?>>Embalagem</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="quantidade_por_embalagem">Quantidade por Embalagem</label>
                    <input type="number" id="quantidade_por_embalagem" name="quantidade_por_embalagem" min="1" step="1"
                           value="<?= $edicao ? $produto['quantidade_por_embalagem'] : '1' ?>">
                </div>
                
                <div class="form-group">
                    <label for="unidade_medida">Unidade de Medida*</label>
                    <select id="unidade_medida" name="unidade_medida" required>
                        <option value="">Selecione</option>
                        <option value="un" <?= $edicao && $produto['unidade_medida'] == 'un' ? 'selected' : '' ?>>Unidades</option>
                        <option value="kg" <?= $edicao && $produto['unidade_medida'] == 'kg' ? 'selected' : '' ?>>Quilogramas</option>
                        <option value="lt" <?= $edicao && $produto['unidade_medida'] == 'lt' ? 'selected' : '' ?>>Litros</option>
                        <option value="mt" <?= $edicao && $produto['unidade_medida'] == 'mt' ? 'selected' : '' ?>>Metros</option>
                        <option value="cx" <?= $edicao && $produto['unidade_medida'] == 'cx' ? 'selected' : '' ?>>Caixas</option>
                        <option value="pc" <?= $edicao && $produto['unidade_medida'] == 'pc' ? 'selected' : '' ?>>Pacotes</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="quantidade_estoque">Quantidade em Estoque*</label>
                    <input type="number" id="quantidade_estoque" name="quantidade_estoque" min="0" step="0.01" required
                           value="<?= $edicao ? $produto['quantidade_estoque'] : '0' ?>">
                </div>
                
                <div class="form-group">
                    <label for="estoque_minimo">Estoque Mínimo</label>
                    <input type="number" id="estoque_minimo" name="estoque_minimo" min="0" step="0.01"
                           value="<?= $edicao ? $produto['estoque_minimo'] : '0' ?>">
                </div>
            </div>
            
            <!-- Coluna 3 -->
            <div class="form-col">
                <div class="form-group">
                    <label for="preco_custo">Preço de Custo*</label>
                    <input type="number" id="preco_custo" name="preco_custo" min="0" step="0.01" required
                           value="<?= $edicao ? $produto['preco_custo'] : '0' ?>">
                </div>
                
                <div class="form-group">
                    <label for="margem_lucro">Margem de Lucro (%)</label>
                    <input type="number" id="margem_lucro" name="margem_lucro" min="0" max="1000" step="0.01"
                           value="<?= $edicao ? $produto['margem_lucro'] : '0' ?>">
                </div>
                
                <div class="form-group">
                    <label for="preco_venda">Preço de Venda*</label>
                    <input type="number" id="preco_venda" name="preco_venda" min="0" step="0.01" required
                           value="<?= $edicao ? $produto['preco_venda'] : '0' ?>">
                </div>
                
                <div class="form-group">
                    <label for="data_validade">Data de Validade</label>
                    <input type="date" id="data_validade" name="data_validade"
                           value="<?= $edicao && $produto['data_validade'] ? date('Y-m-d', strtotime($produto['data_validade'])) : '' ?>">
                </div>
                
                <div class="form-group">
                    <label for="ativo">Status</label>
                    <select id="ativo" name="ativo">
                        <option value="1" <?= $edicao && $produto['ativo'] == 1 ? 'selected' : '' ?>>Ativo</option>
                        <option value="0" <?= $edicao && $produto['ativo'] == 0 ? 'selected' : '' ?>>Inativo</option>
                    </select>
                </div>
            </div>
        </div>
        
        <!-- Imagem do Produto -->
        <div class="form-group">
            <label for="imagem">Imagem do Produto</label>
            <input type="file" id="imagem" name="imagem" accept="image/*">
            
            <?php if ($edicao && !empty($produto['imagem'])): ?>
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
                $edicao ? htmlspecialchars($produto['observacoes']) : '' 
            ?></textarea>
        </div>
        
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Salvar Produto</button>
            <a href="produtos.php" class="btn btn-cancel">Cancelar</a>
        </div>
    </form>
</main>

<script src="../js/produtos.js"></script>

<?php include 'includes/rodape.php'; ?>