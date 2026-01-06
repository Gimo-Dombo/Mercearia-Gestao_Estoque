<?php
session_start();
require 'db.php';
require 'auth.php';

// Verificar se o usuário é admin
if ($_SESSION['nivel_acesso'] !== 'admin') {
    header("Location: acesso_negado.php");
    exit();
}

// Processar ações
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['adicionar_produto'])) {
        $nome = $mysqli->real_escape_string($_POST['nome']);
        $descricao = $mysqli->real_escape_string($_POST['descricao'] ?? '');
        $preco = floatval($_POST['preco']);
        $categoria_id = intval($_POST['categoria_id']);
        $quantidade_estoque = intval($_POST['quantidade_estoque']);
        $estoque_minimo = intval($_POST['estoque_minimo']);
        
        // Upload de imagem
        $imagem = '';
        if (isset($_FILES['imagem']) && $_FILES['imagem']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = 'uploads/produtos/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $extensao = strtolower(pathinfo($_FILES['imagem']['name'], PATHINFO_EXTENSION));
            $nome_arquivo = uniqid() . '.' . $extensao;
            $caminho_arquivo = $upload_dir . $nome_arquivo;
            
            if (move_uploaded_file($_FILES['imagem']['tmp_name'], $caminho_arquivo)) {
                $imagem = $caminho_arquivo;
            }
        }
        
        $mysqli->query("
            INSERT INTO produtos (nome, descricao, preco, categoria_id, quantidade_estoque, estoque_minimo, imagem)
            VALUES ('$nome', '$descricao', $preco, $categoria_id, $quantidade_estoque, $estoque_minimo, '$imagem')
        ");
        
        $sucesso = "Produto adicionado com sucesso!";
        
    } elseif (isset($_POST['editar_produto'])) {
        $produto_id = intval($_POST['produto_id']);
        $nome = $mysqli->real_escape_string($_POST['nome']);
        $descricao = $mysqli->real_escape_string($_POST['descricao'] ?? '');
        $preco = floatval($_POST['preco']);
        $categoria_id = intval($_POST['categoria_id']);
        $quantidade_estoque = intval($_POST['quantidade_estoque']);
        $estoque_minimo = intval($_POST['estoque_minimo']);
        $ativo = isset($_POST['ativo']) ? 1 : 0;
        
        // Upload de imagem
        $imagem_update = '';
        if (isset($_FILES['imagem']) && $_FILES['imagem']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = 'uploads/produtos/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $extensao = strtolower(pathinfo($_FILES['imagem']['name'], PATHINFO_EXTENSION));
            $nome_arquivo = uniqid() . '.' . $extensao;
            $caminho_arquivo = $upload_dir . $nome_arquivo;
            
            if (move_uploaded_file($_FILES['imagem']['tmp_name'], $caminho_arquivo)) {
                $imagem_update = ", imagem = '$caminho_arquivo'";
            }
        }
        
        $mysqli->query("
            UPDATE produtos 
            SET nome = '$nome', descricao = '$descricao', preco = $preco, 
                categoria_id = $categoria_id, quantidade_estoque = $quantidade_estoque,
                estoque_minimo = $estoque_minimo, ativo = $ativo
                $imagem_update
            WHERE id = $produto_id
        ");
        
        $sucesso = "Produto atualizado com sucesso!";
        
    } elseif (isset($_POST['excluir_produto'])) {
        $produto_id = intval($_POST['produto_id']);
        
        // Verificar se o produto tem pedidos
        $pedidos_existem = $mysqli->query("SELECT id FROM pedido_itens WHERE produto_id = $produto_id LIMIT 1")->fetch_assoc();
        
        if ($pedidos_existem) {
            $erro = "Não é possível excluir um produto que possui pedidos associados.";
        } else {
            $mysqli->query("DELETE FROM produtos WHERE id = $produto_id");
            $sucesso = "Produto excluído com sucesso!";
        }
    }
}

// Obter produtos com informações de categoria
$produtos = $mysqli->query("
    SELECT p.*, c.nome as categoria_nome,
           (SELECT COUNT(*) FROM pedido_itens pi WHERE pi.produto_id = p.id) as total_vendas
    FROM produtos p
    LEFT JOIN categorias c ON p.categoria_id = c.id
    ORDER BY p.nome
")->fetch_all(MYSQLI_ASSOC);

// Obter categorias para o formulário
$categorias = $mysqli->query("SELECT * FROM categorias WHERE ativo = 1 ORDER BY nome")->fetch_all(MYSQLI_ASSOC);

// Estatísticas
$estatisticas = $mysqli->query("
    SELECT 
        COUNT(*) as total_produtos,
        SUM(CASE WHEN ativo = 1 THEN 1 ELSE 0 END) as produtos_ativos,
        SUM(CASE WHEN quantidade_estoque <= estoque_minimo THEN 1 ELSE 0 END) as produtos_estoque_baixo,
        SUM(CASE WHEN quantidade_estoque = 0 THEN 1 ELSE 0 END) as produtos_sem_estoque
    FROM produtos
")->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestão de Produtos - Sistema Mercearia</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/gestao_produtos.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <?php include 'includes/header_admin.php'; ?>

    <div class="container">
        <div class="page-header">
            <h1><i class="fas fa-boxes"></i> Gestão de Produtos</h1>
            <p>Gerencie o catálogo de produtos do estabelecimento</p>
        </div>

        <?php if (isset($sucesso)): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i> <?= $sucesso ?>
        </div>
        <?php endif; ?>

        <?php if (isset($erro)): ?>
        <div class="alert alert-danger">
            <i class="fas fa-exclamation-circle"></i> <?= $erro ?>
        </div>
        <?php endif; ?>

        <!-- Estatísticas -->
        <div class="stats-cards">
            <div class="stat-card">
                <div class="stat-icon total">
                    <i class="fas fa-box"></i>
                </div>
                <div class="stat-content">
                    <h3><?= $estatisticas['total_produtos'] ?></h3>
                    <p>Total de Produtos</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon active">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="stat-content">
                    <h3><?= $estatisticas['produtos_ativos'] ?></h3>
                    <p>Ativos</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon warning">
                    <i class="fas fa-exclamation-triangle"></i>
                </div>
                <div class="stat-content">
                    <h3><?= $estatisticas['produtos_estoque_baixo'] ?></h3>
                    <p>Estoque Baixo</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon danger">
                    <i class="fas fa-times-circle"></i>
                </div>
                <div class="stat-content">
                    <h3><?= $estatisticas['produtos_sem_estoque'] ?></h3>
                    <p>Sem Estoque</p>
                </div>
            </div>
        </div>

        <div class="content-header">
            <div class="header-actions">
                <button class="btn btn-primary" onclick="abrirModalAdicionar()">
                    <i class="fas fa-plus"></i> Novo Produto
                </button>
            </div>
        </div>

        <!-- Tabela de Produtos -->
        <div class="products-table-container">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Produto</th>
                        <th>Categoria</th>
                        <th>Preço</th>
                        <th>Estoque</th>
                        <th>Status</th>
                        <th>Vendas</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($produtos as $produto): ?>
                    <tr class="<?= $produto['quantidade_estoque'] == 0 ? 'out-of-stock' : ($produto['quantidade_estoque'] <= $produto['estoque_minimo'] ? 'low-stock' : '') ?>">
                        <td>
                            <div class="product-info">
                                <?php if ($produto['imagem']): ?>
                                <img src="<?= $produto['imagem'] ?>" alt="<?= htmlspecialchars($produto['nome']) ?>" class="product-thumb">
                                <?php else: ?>
                                <div class="product-thumb no-image">
                                    <i class="fas fa-image"></i>
                                </div>
                                <?php endif; ?>
                                <div class="product-details">
                                    <strong><?= htmlspecialchars($produto['nome']) ?></strong>
                                    <?php if ($produto['descricao']): ?>
                                    <p class="product-description"><?= htmlspecialchars(substr($produto['descricao'], 0, 100)) ?>...</p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </td>
                        <td><?= $produto['categoria_nome'] ?></td>
                        <td class="price"><?= number_format($produto['preco'], 2, ',', '.') ?> MZN</td>
                        <td>
                            <div class="stock-info">
                                <span class="stock-quantity"><?= $produto['quantidade_estoque'] ?></span>
                                <small>Mín: <?= $produto['estoque_minimo'] ?></small>
                                <?php if ($produto['quantidade_estoque'] == 0): ?>
                                <span class="stock-badge out">Esgotado</span>
                                <?php elseif ($produto['quantidade_estoque'] <= $produto['estoque_minimo']): ?>
                                <span class="stock-badge low">Baixo</span>
                                <?php else: ?>
                                <span class="stock-badge ok">Normal</span>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td>
                            <span class="status-badge status-<?= $produto['ativo'] ? 'active' : 'inactive' ?>">
                                <?= $produto['ativo'] ? 'Ativo' : 'Inativo' ?>
                            </span>
                        </td>
                        <td class="sales"><?= $produto['total_vendas'] ?></td>
                        <td>
                            <div class="action-buttons">
                                <button class="btn-icon" onclick="editarProduto(<?= $produto['id'] ?>)">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button class="btn-icon danger" onclick="excluirProduto(<?= $produto['id'] ?>)">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal Adicionar/Editar Produto -->
    <div id="modalProduto" class="modal">
        <div class="modal-content large">
            <div class="modal-header">
                <h3 id="modalTitle">Adicionar Novo Produto</h3>
                <span class="close">&times;</span>
            </div>
            <form method="POST" id="formProduto" enctype="multipart/form-data">
                <input type="hidden" id="produto_id" name="produto_id">
                <div class="modal-body">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="nome">Nome do Produto *</label>
                            <input type="text" id="nome" name="nome" required 
                                   placeholder="Ex: Bifana Completa">
                        </div>
                        <div class="form-group">
                            <label for="categoria_id">Categoria *</label>
                            <select id="categoria_id" name="categoria_id" required>
                                <option value="">Selecionar categoria</option>
                                <?php foreach ($categorias as $categoria): ?>
                                <option value="<?= $categoria['id'] ?>"><?= htmlspecialchars($categoria['nome']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="descricao">Descrição</label>
                        <textarea id="descricao" name="descricao" 
                                  placeholder="Descrição detalhada do produto..." 
                                  rows="3"></textarea>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="preco">Preço (MZN) *</label>
                            <input type="number" id="preco" name="preco" 
                                   step="0.01" min="0" required 
                                   placeholder="0.00">
                        </div>
                        <div class="form-group">
                            <label for="quantidade_estoque">Quantidade em Estoque *</label>
                            <input type="number" id="quantidade_estoque" name="quantidade_estoque" 
                                   min="0" required value="0">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="estoque_minimo">Estoque Mínimo *</label>
                            <input type="number" id="estoque_minimo" name="estoque_minimo" 
                                   min="0" required value="5">
                        </div>
                        <div class="form-group">
                            <label for="imagem">Imagem do Produto</label>
                            <input type="file" id="imagem" name="imagem" 
                                   accept="image/*">
                            <small>Formatos: JPG, PNG, GIF (Máx: 2MB)</small>
                        </div>
                    </div>
                    
                    <div class="form-group" id="ativoField" style="display: none;">
                        <label class="checkbox-label">
                            <input type="checkbox" id="ativo" name="ativo" value="1" checked>
                            <span class="checkmark"></span>
                            Produto ativo
                        </label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="fecharModal()">Cancelar</button>
                    <button type="submit" class="btn btn-primary" name="adicionar_produto" id="submitBtn">
                        Adicionar Produto
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal de Confirmação de Exclusão -->
    <div id="modalConfirmar" class="modal">
        <div class="modal-content confirm-modal">
            <div class="modal-header">
                <h3>Confirmar Exclusão</h3>
            </div>
            <div class="modal-body">
                <p>Tem certeza que deseja excluir este produto?</p>
                <p class="warning-text">Esta ação não pode ser desfeita.</p>
            </div>
            <div class="modal-footer">
                <form method="POST" id="formExcluir">
                    <input type="hidden" id="excluir_produto_id" name="produto_id">
                    <button type="button" class="btn btn-secondary" onclick="fecharModalConfirmar()">Cancelar</button>
                    <button type="submit" class="btn btn-danger" name="excluir_produto">Excluir</button>
                </form>
            </div>
        </div>
    </div>

    <script>
        function abrirModalAdicionar() {
            document.getElementById('modalTitle').textContent = 'Adicionar Novo Produto';
            document.getElementById('submitBtn').textContent = 'Adicionar Produto';
            document.getElementById('submitBtn').name = 'adicionar_produto';
            document.getElementById('formProduto').reset();
            document.getElementById('produto_id').value = '';
            document.getElementById('ativoField').style.display = 'none';
            document.getElementById('modalProduto').style.display = 'block';
        }

        function editarProduto(produtoId) {
            fetch(`ajax_detalhes_produto_admin.php?id=${produtoId}`)
                .then(response => response.json())
                .then(produto => {
                    document.getElementById('modalTitle').textContent = 'Editar Produto';
                    document.getElementById('submitBtn').textContent = 'Atualizar Produto';
                    document.getElementById('submitBtn').name = 'editar_produto';
                    document.getElementById('produto_id').value = produto.id;
                    document.getElementById('nome').value = produto.nome;
                    document.getElementById('descricao').value = produto.descricao || '';
                    document.getElementById('preco').value = produto.preco;
                    document.getElementById('categoria_id').value = produto.categoria_id;
                    document.getElementById('quantidade_estoque').value = produto.quantidade_estoque;
                    document.getElementById('estoque_minimo').value = produto.estoque_minimo;
                    document.getElementById('ativo').checked = produto.ativo == 1;
                    document.getElementById('ativoField').style.display = 'block';
                    document.getElementById('modalProduto').style.display = 'block';
                })
                .catch(error => {
                    console.error('Erro:', error);
                    alert('Erro ao carregar dados do produto');
                });
        }

        function excluirProduto(produtoId) {
            document.getElementById('excluir_produto_id').value = produtoId;
            document.getElementById('modalConfirmar').style.display = 'block';
        }

        function fecharModal() {
            document.getElementById('modalProduto').style.display = 'none';
        }

        function fecharModalConfirmar() {
            document.getElementById('modalConfirmar').style.display = 'none';
        }

        // Fechar modais ao clicar fora
        window.addEventListener('click', function(event) {
            const modalProduto = document.getElementById('modalProduto');
            const modalConfirmar = document.getElementById('modalConfirmar');
            
            if (event.target === modalProduto) {
                modalProduto.style.display = 'none';
            }
            if (event.target === modalConfirmar) {
                modalConfirmar.style.display = 'none';
            }
        });

        // Preview de imagem
        document.getElementById('imagem').addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    // Criar preview se não existir
                    let preview = document.getElementById('imagePreview');
                    if (!preview) {
                        preview = document.createElement('div');
                        preview.id = 'imagePreview';
                        preview.className = 'image-preview';
                        document.querySelector('.form-group:has(#imagem)').appendChild(preview);
                    }
                    preview.innerHTML = `<img src="${e.target.result}" alt="Preview">`;
                }
                reader.readAsDataURL(file);
            }
        });
    </script>
</body>
</html>