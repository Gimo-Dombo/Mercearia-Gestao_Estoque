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
    if (isset($_POST['adicionar_categoria'])) {
        $nome = $mysqli->real_escape_string($_POST['nome']);
        $descricao = $mysqli->real_escape_string($_POST['descricao'] ?? '');
        
        // Verificar se a categoria já existe
        $categoria_existente = $mysqli->query("SELECT id FROM categorias WHERE nome = '$nome'")->fetch_assoc();
        
        if ($categoria_existente) {
            $erro = "Já existe uma categoria com este nome.";
        } else {
            $mysqli->query("
                INSERT INTO categorias (nome, descricao)
                VALUES ('$nome', '$descricao')
            ");
            $sucesso = "Categoria adicionada com sucesso!";
        }
        
    } elseif (isset($_POST['editar_categoria'])) {
        $categoria_id = intval($_POST['categoria_id']);
        $nome = $mysqli->real_escape_string($_POST['nome']);
        $descricao = $mysqli->real_escape_string($_POST['descricao'] ?? '');
        $ativo = isset($_POST['ativo']) ? 1 : 0;
        
        $mysqli->query("
            UPDATE categorias 
            SET nome = '$nome', descricao = '$descricao', ativo = $ativo
            WHERE id = $categoria_id
        ");
        $sucesso = "Categoria atualizada com sucesso!";
        
    } elseif (isset($_POST['excluir_categoria'])) {
        $categoria_id = intval($_POST['categoria_id']);
        
        // Verificar se a categoria tem produtos
        $produtos_existem = $mysqli->query("SELECT id FROM produtos WHERE categoria_id = $categoria_id LIMIT 1")->fetch_assoc();
        
        if ($produtos_existem) {
            $erro = "Não é possível excluir uma categoria que possui produtos associados.";
        } else {
            $mysqli->query("DELETE FROM categorias WHERE id = $categoria_id");
            $sucesso = "Categoria excluída com sucesso!";
        }
    }
}

// Obter categorias
$categorias = $mysqli->query("
    SELECT c.*, 
           (SELECT COUNT(*) FROM produtos p WHERE p.categoria_id = c.id) as total_produtos,
           (SELECT COUNT(*) FROM produtos p WHERE p.categoria_id = c.id AND p.ativo = 1) as produtos_ativos
    FROM categorias c 
    ORDER BY c.nome
")->fetch_all(MYSQLI_ASSOC);

// Estatísticas
$estatisticas = $mysqli->query("
    SELECT 
        COUNT(*) as total_categorias,
        SUM(CASE WHEN ativo = 1 THEN 1 ELSE 0 END) as categorias_ativas,
        SUM(CASE WHEN ativo = 0 THEN 1 ELSE 0 END) as categorias_inativas
    FROM categorias
")->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestão de Categorias - Sistema Mercearia</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/categorias.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <?php include 'includes/header_admin.php'; ?>

    <div class="container">
        <div class="page-header">
            <h1><i class="fas fa-tags"></i> Gestão de Categorias</h1>
            <p>Organize os produtos em categorias</p>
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
                    <i class="fas fa-tags"></i>
                </div>
                <div class="stat-content">
                    <h3><?= $estatisticas['total_categorias'] ?></h3>
                    <p>Total de Categorias</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon active">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="stat-content">
                    <h3><?= $estatisticas['categorias_ativas'] ?></h3>
                    <p>Categorias Ativas</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon inactive">
                    <i class="fas fa-times-circle"></i>
                </div>
                <div class="stat-content">
                    <h3><?= $estatisticas['categorias_inativas'] ?></h3>
                    <p>Categorias Inativas</p>
                </div>
            </div>
        </div>

        <div class="content-header">
            <div class="header-actions">
                <button class="btn btn-primary" onclick="abrirModalAdicionar()">
                    <i class="fas fa-plus"></i> Nova Categoria
                </button>
            </div>
        </div>

        <!-- Lista de Categorias -->
        <div class="categories-container">
            <?php if (empty($categorias)): ?>
            <div class="empty-state">
                <i class="fas fa-tags"></i>
                <h3>Nenhuma categoria encontrada</h3>
                <p>Comece adicionando sua primeira categoria.</p>
            </div>
            <?php else: ?>
            <div class="categories-grid">
                <?php foreach ($categorias as $categoria): ?>
                <div class="category-card <?= $categoria['ativo'] ? 'active' : 'inactive' ?>">
                    <div class="category-header">
                        <h3><?= htmlspecialchars($categoria['nome']) ?></h3>
                        <span class="status-badge status-<?= $categoria['ativo'] ? 'active' : 'inactive' ?>">
                            <?= $categoria['ativo'] ? 'Ativa' : 'Inativa' ?>
                        </span>
                    </div>
                    
                    <?php if ($categoria['descricao']): ?>
                    <p class="category-description"><?= htmlspecialchars($categoria['descricao']) ?></p>
                    <?php endif; ?>
                    
                    <div class="category-stats">
                        <div class="stat">
                            <i class="fas fa-box"></i>
                            <span><?= $categoria['total_produtos'] ?> produtos</span>
                        </div>
                        <div class="stat">
                            <i class="fas fa-check"></i>
                            <span><?= $categoria['produtos_ativos'] ?> ativos</span>
                        </div>
                    </div>
                    
                    <div class="category-actions">
                        <button class="btn btn-sm btn-outline" onclick="editarCategoria(<?= $categoria['id'] ?>)">
                            <i class="fas fa-edit"></i> Editar
                        </button>
                        <?php if ($categoria['total_produtos'] == 0): ?>
                        <button class="btn btn-sm btn-danger" onclick="excluirCategoria(<?= $categoria['id'] ?>)">
                            <i class="fas fa-trash"></i> Excluir
                        </button>
                        <?php else: ?>
                        <button class="btn btn-sm btn-disabled" disabled title="Categoria possui produtos">
                            <i class="fas fa-trash"></i> Excluir
                        </button>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Modal Adicionar/Editar Categoria -->
    <div id="modalCategoria" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 id="modalTitle">Adicionar Nova Categoria</h3>
                <span class="close">&times;</span>
            </div>
            <form method="POST" id="formCategoria">
                <input type="hidden" id="categoria_id" name="categoria_id">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="nome">Nome da Categoria *</label>
                        <input type="text" id="nome" name="nome" required 
                               placeholder="Ex: Bebidas, Sanduíches, Sobremesas">
                    </div>
                    
                    <div class="form-group">
                        <label for="descricao">Descrição (Opcional)</label>
                        <textarea id="descricao" name="descricao" 
                                  placeholder="Descrição da categoria..." 
                                  rows="3"></textarea>
                    </div>
                    
                    <div class="form-group" id="ativoField" style="display: none;">
                        <label class="checkbox-label">
                            <input type="checkbox" id="ativo" name="ativo" value="1" checked>
                            <span class="checkmark"></span>
                            Categoria ativa
                        </label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="fecharModal()">Cancelar</button>
                    <button type="submit" class="btn btn-primary" name="adicionar_categoria" id="submitBtn">
                        Adicionar Categoria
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
                <p>Tem certeza que deseja excluir esta categoria?</p>
                <p class="warning-text">Esta ação não pode ser desfeita.</p>
            </div>
            <div class="modal-footer">
                <form method="POST" id="formExcluir">
                    <input type="hidden" id="excluir_categoria_id" name="categoria_id">
                    <button type="button" class="btn btn-secondary" onclick="fecharModalConfirmar()">Cancelar</button>
                    <button type="submit" class="btn btn-danger" name="excluir_categoria">Excluir</button>
                </form>
            </div>
        </div>
    </div>

    <script>
        function abrirModalAdicionar() {
            document.getElementById('modalTitle').textContent = 'Adicionar Nova Categoria';
            document.getElementById('submitBtn').textContent = 'Adicionar Categoria';
            document.getElementById('submitBtn').name = 'adicionar_categoria';
            document.getElementById('formCategoria').reset();
            document.getElementById('categoria_id').value = '';
            document.getElementById('ativoField').style.display = 'none';
            document.getElementById('modalCategoria').style.display = 'block';
        }

        function editarCategoria(categoriaId) {
            fetch(`ajax_detalhes_categoria.php?id=${categoriaId}`)
                .then(response => response.json())
                .then(categoria => {
                    document.getElementById('modalTitle').textContent = 'Editar Categoria';
                    document.getElementById('submitBtn').textContent = 'Atualizar Categoria';
                    document.getElementById('submitBtn').name = 'editar_categoria';
                    document.getElementById('categoria_id').value = categoria.id;
                    document.getElementById('nome').value = categoria.nome;
                    document.getElementById('descricao').value = categoria.descricao || '';
                    document.getElementById('ativo').checked = categoria.ativo == 1;
                    document.getElementById('ativoField').style.display = 'block';
                    document.getElementById('modalCategoria').style.display = 'block';
                })
                .catch(error => {
                    console.error('Erro:', error);
                    alert('Erro ao carregar dados da categoria');
                });
        }

        function excluirCategoria(categoriaId) {
            document.getElementById('excluir_categoria_id').value = categoriaId;
            document.getElementById('modalConfirmar').style.display = 'block';
        }

        function fecharModal() {
            document.getElementById('modalCategoria').style.display = 'none';
        }

        function fecharModalConfirmar() {
            document.getElementById('modalConfirmar').style.display = 'none';
        }

        // Fechar modais ao clicar fora
        window.addEventListener('click', function(event) {
            const modalCategoria = document.getElementById('modalCategoria');
            const modalConfirmar = document.getElementById('modalConfirmar');
            
            if (event.target === modalCategoria) {
                modalCategoria.style.display = 'none';
            }
            if (event.target === modalConfirmar) {
                modalConfirmar.style.display = 'none';
            }
        });
    </script>
</body>
</html>