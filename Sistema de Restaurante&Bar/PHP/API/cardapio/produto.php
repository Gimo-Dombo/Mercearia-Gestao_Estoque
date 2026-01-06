<?php
session_start();
include '../../Conexao-e-Acesso-Seguranca/conexao.php';

if (!isset($_SESSION['usuario_id'])) {
    header("Location: ./../../../login.html");
    exit;
}

$uid = (int)$_SESSION['usuario_id'];
$sql = "SELECT id, nome, email, cargo, foto_perfil, ultimo_login FROM usuarios WHERE id = ?";
$stmt = $mysqli->prepare($sql);
$stmt->bind_param("i", $uid);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user) {
    session_destroy();
    header("Location: ./../../../login.html?error=invalid_user");
    exit;
}

// Proteção CSRF
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Atualiza último acesso
$mysqli->query("UPDATE usuarios SET ultimo_login = NOW() WHERE id = $uid");

// CRUD dos Produtos
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verifica CSRF
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $_SESSION['mensagem'] = ['tipo' => 'erro', 'texto' => 'Token de segurança inválido!'];
        header("Location: produto.php");
        exit;
    }

    // Adicionar Produto
    if (isset($_POST['adicionar'])) {
        $requiredFields = ['nome', 'descricao', 'preco', 'categoria_id'];
        foreach ($requiredFields as $field) {
            if (empty($_POST[$field])) {
                $_SESSION['mensagem'] = ['tipo' => 'erro', 'texto' => "O campo $field é obrigatório!"];
                header("Location: produto.php");
                exit;
            }
        }

        // Preparar dados
        $nome = $mysqli->real_escape_string($_POST['nome']);
        $descricao = $mysqli->real_escape_string($_POST['descricao']);
        $preco = (float)$_POST['preco'];
        $custo = (float)($_POST['custo'] ?? 0);
        $estoque = (int)($_POST['estoque'] ?? 0);
        $categoria_id = (int)$_POST['categoria_id'];
        $tipo_cardapio = $mysqli->real_escape_string($_POST['tipo_cardapio'] ?? 'dia');

        // Verifica se categoria existe
        $stmt = $mysqli->prepare("SELECT id FROM categorias_cardapio WHERE id = ?");
        $stmt->bind_param("i", $categoria_id);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($res->num_rows === 0) {
            $_SESSION['mensagem'] = ['tipo' => 'erro', 'texto' => 'Categoria selecionada não existe!'];
            header("Location: produto.php");
            exit;
        }

        // Determina em qual tabela inserir (cardapio_dia ou cardapio_bar)
        $tabela = $tipo_cardapio === 'bar' ? 'cardapio_bar' : 'cardapio_dia';
        
        // Inserir produto
        $sql = "INSERT INTO $tabela (
                    nome, descricao, preco, custo, categoria_id, 
                    data_registro, ativo, tempo_preparo
                ) VALUES (
                    ?, ?, ?, ?, ?, NOW(), 1, 0
                )";

        $stmt = $mysqli->prepare($sql);
        $stmt->bind_param("ssddi", $nome, $descricao, $preco, $custo, $categoria_id);

        if ($stmt->execute()) {
            $_SESSION['mensagem'] = ['tipo' => 'sucesso', 'texto' => 'Produto adicionado com sucesso!'];
        } else {
            $_SESSION['mensagem'] = ['tipo' => 'erro', 'texto' => 'Erro ao adicionar produto: ' . $stmt->error];
        }
        $stmt->close();
    }

    // Editar Produto
    if (isset($_POST['editar'])) {
        $id = (int)$_POST['id'];
        $tipo_cardapio = $mysqli->real_escape_string($_POST['tipo_cardapio']);
        $nome = $mysqli->real_escape_string($_POST['nome']);
        $descricao = $mysqli->real_escape_string($_POST['descricao']);
        $preco = (float)$_POST['preco'];
        $custo = (float)($_POST['custo'] ?? 0);
        $categoria_id = (int)$_POST['categoria_id'];

        $tabela = $tipo_cardapio === 'bar' ? 'cardapio_bar' : 'cardapio_dia';
        
        $sql = "UPDATE $tabela SET 
                nome=?, descricao=?, preco=?, custo=?, categoria_id=?
                WHERE id=?";

        $stmt = $mysqli->prepare($sql);
        $stmt->bind_param("ssddii", $nome, $descricao, $preco, $custo, $categoria_id, $id);

        if ($stmt->execute()) {
            $_SESSION['mensagem'] = ['tipo' => 'sucesso', 'texto' => 'Produto atualizado com sucesso!'];
        } else {
            $_SESSION['mensagem'] = ['tipo' => 'erro', 'texto' => 'Erro ao atualizar produto: ' . $stmt->error];
        }
        $stmt->close();
    }

    // Excluir Produto
    if (isset($_POST['excluir'])) {
        $id = (int)$_POST['id'];
        $tipo_cardapio = $mysqli->real_escape_string($_POST['tipo_cardapio']);
        $tabela = $tipo_cardapio === 'bar' ? 'cardapio_bar' : 'cardapio_dia';
        
        $stmt = $mysqli->prepare("DELETE FROM $tabela WHERE id = ?");
        $stmt->bind_param("i", $id);

        if ($stmt->execute()) {
            $_SESSION['mensagem'] = ['tipo' => 'sucesso', 'texto' => 'Produto excluído com sucesso!'];
        } else {
            $_SESSION['mensagem'] = ['tipo' => 'erro', 'texto' => 'Erro ao excluir produto: ' . $stmt->error];
        }
        $stmt->close();
    }

    header("Location: produto.php");
    exit;
}

// Listar produtos de ambos os cardápios
$produtos_dia = $mysqli->query("
    SELECT cd.id, cd.nome, cd.descricao, cd.preco, cd.custo, 
           cc.nome as categoria, 'dia' as tipo_cardapio
    FROM cardapio_dia cd
    JOIN categorias_cardapio cc ON cd.categoria_id = cc.id
    WHERE cd.ativo = 1
    ORDER BY cc.nome, cd.nome
");

$produtos_bar = $mysqli->query("
    SELECT cb.id, cb.nome, cb.descricao, cb.preco, cb.custo, 
           cc.nome as categoria, 'bar' as tipo_cardapio
    FROM cardapio_bar cb
    JOIN categorias_cardapio cc ON cb.categoria_id = cc.id
    WHERE cb.ativo = 1
    ORDER BY cc.nome, cb.nome
");

// Listar categorias para o formulário
$categorias = $mysqli->query("SELECT id, nome FROM categorias_cardapio ORDER BY nome");
?>

<!DOCTYPE html>
<html lang="pt-BR" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Gerenciamento de Produtos">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <meta name="csrf-token" content="<?= $_SESSION['csrf_token'] ?>">

    <title>Gerenciar Produtos | Sistema Restaurante</title>

    <!-- Fontes Google -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- CSS -->
    <link rel="stylesheet" href="../../css/admin1.css">

    <style>
        body, html {
            font-family: 'Poppins', Arial, sans-serif;
            background: #f6f7fb;
            margin: 0;
            padding: 0;
        }
        .admin-container {
            display: flex;
            min-height: 100vh;
        }
        .admin-sidebar {
            background: #232946;
            color: #fff;
            width: 260px;
            min-width: 220px;
        }
        .admin-main {
            flex: 1;
            background: #fff;
            padding: 2rem;
        }
        .admin-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1.2rem 0;
            border-bottom: 1px solid #e5e7eb;
        }
        .produtos-table {
            width: 100%;
            border-collapse: collapse;
            background: #fff;
            border-radius: 8px;
            overflow: hidden;
        }
        .produtos-table th, .produtos-table td {
            padding: 0.85rem 1rem;
            text-align: left;
            border-bottom: 1px solid #e5e7eb;
        }
        .produtos-table th {
            background: #f3f4f6;
            font-weight: 600;
        }
        .btn {
            border: none;
            border-radius: 4px;
            padding: 0.6em 1.2em;
            font-size: 1em;
            cursor: pointer;
            transition: background 0.2s;
        }
        .btn-primary {
            background: #232946;
            color: #fff;
        }
        .btn-primary:hover {
            background: #1a1f3c;
        }
        .btn-secondary {
            background: #e5e7eb;
            color: #232946;
        }
        .btn-secondary:hover {
            background: #d1d5db;
        }
        .btn-editar, .btn-excluir {
            background: none;
            border: none;
            cursor: pointer;
            color: #232946;
            font-size: 1.1em;
            margin-right: 0.5em;
        }
        .btn-excluir {
            color: #e63946;
        }
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0; top: 0; right: 0; bottom: 0;
            background: rgba(0,0,0,0.5);
            align-items: center;
            justify-content: center;
        }
        .modal-content {
            background: #fff;
            border-radius: 8px;
            padding: 2rem;
            width: 90%;
            max-width: 600px;
            position: relative;
        }
        .close-modal {
            position: absolute;
            right: 1.2rem;
            top: 1.2rem;
            font-size: 1.3em;
            color: #232946;
            cursor: pointer;
        }
        .form-group {
            margin-bottom: 1rem;
        }
        .form-group label {
            font-weight: 500;
            margin-bottom: 0.3em;
            display: block;
        }
        .form-group input, 
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 0.5em 0.8em;
            border: 1px solid #e5e7eb;
            border-radius: 4px;
            font-size: 1em;
        }
        .form-row {
            display: flex;
            gap: 1rem;
        }
        .form-row .form-group {
            flex: 1;
        }
        .form-actions {
            display: flex;
            justify-content: flex-end;
            gap: 1em;
            margin-top: 1.2em;
        }
        .alert {
            padding: 1em 1.5em;
            border-radius: 4px;
            margin-bottom: 1.5em;
        }
        .alert-sucesso {
            background: #d1fae5;
            color: #065f46;
        }
        .alert-erro {
            background: #fee2e2;
            color: #991b1b;
        }
        .badge {
            display: inline-block;
            padding: 0.25em 0.6em;
            border-radius: 10px;
            font-size: 0.75em;
            font-weight: 600;
        }
        .badge-dia {
            background: #dbeafe;
            color: #1e40af;
        }
        .badge-bar {
            background: #fce7f3;
            color: #9d174d;
        }
    </style>   
</head>
<body class="admin-dashboard">
    <div class="admin-container">
        <!-- Sidebar -->
        <aside class="admin-sidebar">
            <div class="sidebar-header">
                <div class="logo-container">
                    <span class="logo-text">Restaurante</span>
                </div>
            </div>
            
            <div class="profile-card">
                <div class="profile-image">
                    <img src="<?= htmlspecialchars($user['foto_perfil'] ? '/uploads/' . $user['foto_perfil'] : '/assets/img/default-avatar.jpg') ?>" 
                         alt="Foto de <?= htmlspecialchars($user['nome']) ?>">
                </div>
                <div class="profile-info">
                    <h3><?= htmlspecialchars($user['nome']) ?></h3>
                    <p class="role-badge">
                        <?= htmlspecialchars(ucfirst($user['cargo'])) ?>
                    </p>
                </div>
            </div>

            <nav class="admin-menu">
                <ul>
                    <li><a href="/php/dashboards/dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                    <li class="menu-section">Gerenciamento</li>
                    <li class="active"><a href="produto.php"><i class="fas fa-box"></i> Produtos</a></li>
                    <li><a href="/php/dashboards/cardapio/gerenciar.php"><i class="fas fa-utensils"></i> Cardápio</a></li>
                    <li><a href="/php/dashboards/pedidos/lista.php"><i class="fas fa-receipt"></i> Pedidos</a></li>
                    <li class="menu-section">Administração</li>
                    <li><a href="/php/logout.php"><i class="fas fa-sign-out-alt"></i> Sair</a></li>
                </ul>
            </nav>
        </aside>
        
        <main class="admin-main">
            <header class="admin-header">
                <div class="header-left">
                    <h1>Gerenciar Produtos</h1>
                    <p>Bem-vindo, <strong><?= htmlspecialchars($user['nome']) ?></strong></p>
                </div>
            </header>

            <?php if (isset($_SESSION['mensagem'])): ?>
                <div class="alert alert-<?= $_SESSION['mensagem']['tipo'] ?>">
                    <?= $_SESSION['mensagem']['texto'] ?>
                </div>
                <?php unset($_SESSION['mensagem']); ?>
            <?php endif; ?>

            <div class="section-header">
                <h2><i class="fas fa-boxes"></i> Todos os Produtos</h2>
                <button class="btn btn-primary" id="abrir-modal">
                    <i class="fas fa-plus"></i> Adicionar Produto
                </button>
            </div>
            
            <div class="table-responsive">
                <table class="produtos-table">
                    <thead>
                        <tr>
                            <th>Nome</th>
                            <th>Descrição</th>
                            <th>Categoria</th>
                            <th>Preço</th>
                            <th>Tipo</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($produto = $produtos_dia->fetch_assoc()): ?>
                        <tr>
                            <td><?= htmlspecialchars($produto['nome']) ?></td>
                            <td><?= htmlspecialchars($produto['descricao']) ?></td>
                            <td><?= htmlspecialchars($produto['categoria']) ?></td>
                            <td>MZN <?= number_format($produto['preco'], 2, ',', '.') ?></td>
                            <td><span class="badge badge-dia">Cardápio do Dia</span></td>
                            <td>
                                <button class="btn-editar" data-id="<?= $produto['id'] ?>" data-tipo="dia">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button class="btn-excluir" data-id="<?= $produto['id'] ?>" data-tipo="dia">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                        
                        <?php while ($produto = $produtos_bar->fetch_assoc()): ?>
                        <tr>
                            <td><?= htmlspecialchars($produto['nome']) ?></td>
                            <td><?= htmlspecialchars($produto['descricao']) ?></td>
                            <td><?= htmlspecialchars($produto['categoria']) ?></td>
                            <td>MZN <?= number_format($produto['preco'], 2, ',', '.') ?></td>
                            <td><span class="badge badge-bar">Cardápio do Bar</span></td>
                            <td>
                                <button class="btn-editar" data-id="<?= $produto['id'] ?>" data-tipo="bar">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button class="btn-excluir" data-id="<?= $produto['id'] ?>" data-tipo="bar">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>

    <!-- Modal Adicionar/Editar -->
    <div class="modal" id="modal-produto">
        <div class="modal-content">
            <span class="close-modal">&times;</span>
            <h2 id="modal-titulo">Adicionar Novo Produto</h2>
            
            <form method="POST" id="form-produto">
                <input type="hidden" name="id" id="produto-id">
                <input type="hidden" name="tipo_cardapio" id="produto-tipo">
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                
                <div class="form-group">
                    <label for="nome">Nome do Produto</label>
                    <input type="text" id="nome" name="nome" required>
                </div>
                
                <div class="form-group">
                    <label for="descricao">Descrição</label>
                    <textarea id="descricao" name="descricao" rows="3"></textarea>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="categoria_id">Categoria</label>
                        <select id="categoria_id" name="categoria_id" required>
                            <option value="">Selecione uma categoria</option>
                            <?php while ($cat = $categorias->fetch_assoc()): ?>
                                <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['nome']) ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="tipo">Tipo de Cardápio</label>
                        <select id="tipo" name="tipo" required>
                            <option value="dia">Cardápio do Dia</option>
                            <option value="bar">Cardápio do Bar</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="preco">Preço (MZN)</label>
                        <input type="number" id="preco" name="preco" step="0.01" min="0" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="custo">Custo (MZN)</label>
                        <input type="number" id="custo" name="custo" step="0.01" min="0">
                    </div>
                </div>
                
                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" id="cancelar">Cancelar</button>
                    <button type="submit" class="btn btn-primary" name="adicionar" id="btn-submit">Adicionar Produto</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Controle do modal
        const modal = document.getElementById('modal-produto');
        const btnAbrir = document.getElementById('abrir-modal');
        const btnFechar = document.querySelector('.close-modal');
        const btnCancelar = document.getElementById('cancelar');
        const form = document.getElementById('form-produto');
        const btnSubmit = document.getElementById('btn-submit');
        const modalTitulo = document.getElementById('modal-titulo');
        
        // Abrir modal para adicionar
        btnAbrir.addEventListener('click', () => {
            form.reset();
            document.getElementById('produto-id').value = '';
            btnSubmit.name = 'adicionar';
            btnSubmit.textContent = 'Adicionar Produto';
            modalTitulo.textContent = 'Adicionar Novo Produto';
            modal.style.display = 'flex';
        });
        
        // Fechar modal
        function fecharModal() {
            modal.style.display = 'none';
        }
        
        btnFechar.addEventListener('click', fecharModal);
        btnCancelar.addEventListener('click', fecharModal);
        
        // Fechar modal ao clicar fora
        window.addEventListener('click', (e) => {
            if (e.target === modal) {
                fecharModal();
            }
        });
        
        // Abrir modal para editar
        document.querySelectorAll('.btn-editar').forEach(btn => {
            btn.addEventListener('click', () => {
                const id = btn.getAttribute('data-id');
                const tipo = btn.getAttribute('data-tipo');
                
                // Simular busca dos dados do produto (na implementação real, faria uma requisição AJAX)
                // Aqui apenas preenchemos o formulário com valores de exemplo
                document.getElementById('produto-id').value = id;
                document.getElementById('produto-tipo').value = tipo;
                document.getElementById('tipo').value = tipo;
                document.getElementById('nome').value = 'Nome do Produto ' + id;
                document.getElementById('descricao').value = 'Descrição do produto ' + id;
                document.getElementById('preco').value = (10 + parseInt(id)).toFixed(2);
                document.getElementById('custo').value = (5 + parseInt(id)).toFixed(2);
                document.getElementById('categoria_id').value = 1; // Primeira categoria
                
                btnSubmit.name = 'editar';
                btnSubmit.textContent = 'Salvar Alterações';
                modalTitulo.textContent = 'Editar Produto';
                modal.style.display = 'flex';
            });
        });
        
        // Excluir produto
        document.querySelectorAll('.btn-excluir').forEach(btn => {
            btn.addEventListener('click', () => {
                if (confirm('Tem certeza que deseja excluir este produto?')) {
                    const id = btn.getAttribute('data-id');
                    const tipo = btn.getAttribute('data-tipo');
                    
                    // Criar formulário dinâmico para envio
                    const form = document.createElement('form');
                    form.method = 'POST';
                    form.action = 'produto.php';
                    
                    const inputId = document.createElement('input');
                    inputId.type = 'hidden';
                    inputId.name = 'id';
                    inputId.value = id;
                    
                    const inputTipo = document.createElement('input');
                    inputTipo.type = 'hidden';
                    inputTipo.name = 'tipo_cardapio';
                    inputTipo.value = tipo;
                    
                    const inputExcluir = document.createElement('input');
                    inputExcluir.type = 'hidden';
                    inputExcluir.name = 'excluir';
                    inputExcluir.value = '1';
                    
                    const inputToken = document.createElement('input');
                    inputToken.type = 'hidden';
                    inputToken.name = 'csrf_token';
                    inputToken.value = '<?= $_SESSION['csrf_token'] ?>';
                    
                    form.appendChild(inputId);
                    form.appendChild(inputTipo);
                    form.appendChild(inputExcluir);
                    form.appendChild(inputToken);
                    
                    document.body.appendChild(form);
                    form.submit();
                }
            });
        });
    </script>
</body>
</html>