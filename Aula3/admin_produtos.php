<?php
// admin_produtos.php
session_start();
require_once 'db.php';

// Verificar se o usuário está logado e é admin/gerente
if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit();
}

$usuario_id = $_SESSION['usuario_id'];
$nivel_acesso = $_SESSION['nivel_acesso'] ?? '';

if (!in_array($nivel_acesso, ['admin', 'gerente'])) {
    header("Location: acesso_negado.php");
    exit();
}

// Obter configurações
$config_result = $mysqli->query("SELECT nome_mercearia, moeda FROM configuracoes LIMIT 1");
$config = $config_result->fetch_assoc();
$nome_mercearia = $config['nome_mercearia'] ?? 'Mercearia Excelência';
$moeda = $config['moeda'] ?? 'MZN';

// Processar ações
$acao = $_GET['acao'] ?? 'listar';
$produto_id = $_GET['id'] ?? 0;

// Obter categorias
$sql_categorias = "SELECT id, nome FROM categorias WHERE ativo = 1 ORDER BY nome";
$categorias = $mysqli->query($sql_categorias)->fetch_all(MYSQLI_ASSOC);

// Obter fornecedores
$sql_fornecedores = "SELECT id, nome FROM fornecedores WHERE ativo = 1 ORDER BY nome";
$fornecedores = $mysqli->query($sql_fornecedores)->fetch_all(MYSQLI_ASSOC);

// Processar formulários
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['adicionar_produto'])) {
        // Processar adição de produto (código similar ao produtos.php)
        // ... implementação completa do formulário
    }
    
    if (isset($_POST['editar_produto'])) {
        // Processar edição de produto
        // ... implementação completa do formulário
    }
    
    if (isset($_POST['excluir_produto'])) {
        // Processar exclusão de produto
        // ... implementação completa
    }
}

// Obter lista de produtos para administração
$sql_produtos = "SELECT p.*, c.nome as categoria_nome, f.nome as fornecedor_nome
                FROM produtos p
                LEFT JOIN categorias c ON p.categoria_id = c.id
                LEFT JOIN fornecedores f ON p.fornecedor_id = f.id
                ORDER BY p.nome";
$produtos = $mysqli->query($sql_produtos)->fetch_all(MYSQLI_ASSOC);

// Obter detalhes do produto para edição
if (($acao === 'editar' || $acao === 'ver') && $produto_id > 0) {
    $sql_produto = "SELECT * FROM produtos WHERE id = ?";
    $stmt_produto = $mysqli->prepare($sql_produto);
    $stmt_produto->bind_param("i", $produto_id);
    $stmt_produto->execute();
    $produto = $stmt_produto->get_result()->fetch_assoc();
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administração de Produtos - <?php echo $nome_mercearia; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Estilos semelhantes aos do index.php, mas adaptados para administração */
        :root {
            --azul-principal: #1e88e5;
            --azul-escuro: #0d47a1;
            --branco: #ffffff;
            --cinza-claro: #f5f5f5;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f8f9fa;
            margin: 0;
            padding: 0;
        }
        
        .admin-container {
            display: flex;
            min-height: 100vh;
        }
        
        .sidebar {
            width: 250px;
            background: var(--azul-escuro);
            color: var(--branco);
            padding: 20px 0;
        }
        
        .sidebar-header {
            padding: 0 20px 20px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        
        .sidebar-menu {
            list-style: none;
            padding: 0;
            margin: 20px 0;
        }
        
        .sidebar-menu li {
            padding: 10px 20px;
        }
        
        .sidebar-menu a {
            color: var(--branco);
            text-decoration: none;
            display: block;
            padding: 10px;
            border-radius: 5px;
            transition: background 0.3s;
        }
        
        .sidebar-menu a:hover {
            background: rgba(255,255,255,0.1);
        }
        
        .main-content {
            flex: 1;
            padding: 20px;
        }
        
        .admin-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 15px;
            border-bottom: 2px solid var(--cinza-claro);
        }
        
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        .btn-primary {
            background: var(--azul-principal);
            color: var(--branco);
        }
        
        .table {
            width: 100%;
            background: var(--branco);
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .table th,
        .table td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid var(--cinza-claro);
        }
        
        .table th {
            background: var(--azul-claro);
            font-weight: 600;
        }
        
        .form-container {
            background: var(--branco);
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
        }
        
        .form-control {
            width: 100%;
            padding: 12px;
            border: 2px solid #e9ecef;
            border-radius: 5px;
            font-size: 16px;
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <h2><?php echo $nome_mercearia; ?></h2>
                <p>Painel Administrativo</p>
            </div>
            
            <ul class="sidebar-menu">
                <li><a href="admin.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                <li><a href="admin_produtos.php" style="background: rgba(255,255,255,0.2);"><i class="fas fa-box"></i> Produtos</a></li>
                <li><a href="admin_categorias.php"><i class="fas fa-tags"></i> Categorias</a></li>
                <li><a href="admin_fornecedores.php"><i class="fas fa-truck"></i> Fornecedores</a></li>
                <li><a href="admin_vendas.php"><i class="fas fa-shopping-cart"></i> Vendas</a></li>
                <li><a href="admin_usuarios.php"><i class="fas fa-users"></i> Usuários</a></li>
                <li><a href="index.php"><i class="fas fa-store"></i> Loja Virtual</a></li>
                <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Sair</a></li>
            </ul>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <div class="admin-header">
                <h1>Gestão de Produtos</h1>
                <a href="admin_produtos.php?acao=novo" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Novo Produto
                </a>
            </div>

            <?php if ($acao === 'listar'): ?>
                <!-- Lista de Produtos -->
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Nome</th>
                                <th>Categoria</th>
                                <th>Preço</th>
                                <th>Estoque</th>
                                <th>Status</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($produtos as $produto): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($produto['nome']); ?></td>
                                    <td><?php echo htmlspecialchars($produto['categoria_nome']); ?></td>
                                    <td><?php echo number_format($produto['preco_venda'], 2, ',', '.'); ?> <?php echo $moeda; ?></td>
                                    <td><?php echo $produto['quantidade_estoque']; ?></td>
                                    <td>
                                        <span style="color: <?php echo $produto['ativo'] ? 'green' : 'red'; ?>">
                                            <?php echo $produto['ativo'] ? 'Ativo' : 'Inativo'; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="admin_produtos.php?acao=editar&id=<?php echo $produto['id']; ?>" class="btn btn-sm">
                                            <i class="fas fa-edit"></i> Editar
                                        </a>
                                        <form method="POST" style="display:inline;">
                                            <input type="hidden" name="produto_id" value="<?php echo $produto['id']; ?>">
                                            <button type="submit" name="excluir_produto" class="btn btn-sm" 
                                                    onclick="return confirm('Tem certeza que deseja excluir este produto?')">
                                                <i class="fas fa-trash"></i> Excluir
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

            <?php elseif ($acao === 'novo' || $acao === 'editar'): ?>
                <!-- Formulário de Produto -->
                <div class="form-container">
                    <h2><?php echo $acao === 'novo' ? 'Adicionar Novo Produto' : 'Editar Produto'; ?></h2>
                    
                    <form method="POST" enctype="multipart/form-data">
                        <?php if ($acao === 'editar'): ?>
                            <input type="hidden" name="produto_id" value="<?php echo $produto_id; ?>">
                        <?php endif; ?>
                        
                        <div class="form-group">
                            <label for="nome">Nome do Produto</label>
                            <input type="text" id="nome" name="nome" class="form-control" 
                                   value="<?php echo $produto['nome'] ?? ''; ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="categoria_id">Categoria</label>
                            <select id="categoria_id" name="categoria_id" class="form-control" required>
                                <option value="">Selecione uma categoria</option>
                                <?php foreach ($categorias as $categoria): ?>
                                    <option value="<?php echo $categoria['id']; ?>" 
                                        <?php echo ($produto['categoria_id'] ?? '') == $categoria['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($categoria['nome']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="preco_venda">Preço de Venda (<?php echo $moeda; ?>)</label>
                            <input type="number" id="preco_venda" name="preco_venda" class="form-control" 
                                   step="0.01" min="0" value="<?php echo $produto['preco_venda'] ?? ''; ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="quantidade_estoque">Quantidade em Estoque</label>
                            <input type="number" id="quantidade_estoque" name="quantidade_estoque" class="form-control" 
                                   min="0" value="<?php echo $produto['quantidade_estoque'] ?? ''; ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="imagem">Imagem do Produto</label>
                            <input type="file" id="imagem" name="imagem" class="form-control" accept="image/*">
                        </div>
                        
                        <div class="form-group">
                            <label>
                                <input type="checkbox" name="ativo" <?php echo ($produto['ativo'] ?? 1) ? 'checked' : ''; ?>>
                                Produto Ativo
                            </label>
                        </div>
                        
                        <button type="submit" name="<?php echo $acao === 'novo' ? 'adicionar_produto' : 'editar_produto'; ?>" 
                                class="btn btn-primary">
                            <i class="fas fa-save"></i> 
                            <?php echo $acao === 'novo' ? 'Adicionar Produto' : 'Atualizar Produto'; ?>
                        </button>
                        
                        <a href="admin_produtos.php" class="btn">
                            <i class="fas fa-times"></i> Cancelar
                        </a>
                    </form>
                </div>
            <?php endif; ?>
        </main>
    </div>

    <script>
    // Scripts para a administração
    function confirmarExclusao() {
        return confirm('Tem certeza que deseja excluir este produto? Esta ação não pode ser desfeita.');
    }
    </script>
</body>
</html>