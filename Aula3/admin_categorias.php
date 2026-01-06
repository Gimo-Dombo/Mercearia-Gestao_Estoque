<?php
// admin_categorias.php - Gestão de Categorias
session_start();
require_once 'db.php';

// Verificar autenticação e permissões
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
$config_result = $mysqli->query("SELECT nome_mercearia FROM configuracoes LIMIT 1");
$config = $config_result->fetch_assoc();
$nome_mercearia = $config['nome_mercearia'] ?? 'Mercearia Excelência';

// Processar ações
$acao = $_GET['acao'] ?? '';
$categoria_id = $_GET['id'] ?? '';

if ($acao === 'excluir' && !empty($categoria_id) && $nivel_acesso === 'admin') {
    // Verificar se a categoria tem produtos associados
    $sql_check = "SELECT COUNT(*) as total FROM produtos WHERE categoria_id = ?";
    $stmt = $mysqli->prepare($sql_check);
    $stmt->bind_param("i", $categoria_id);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    
    if ($result['total'] > 0) {
        $_SESSION['error_message'] = "Não é possível excluir a categoria pois existem produtos associados a ela.";
    } else {
        $sql = "DELETE FROM categorias WHERE id = ?";
        $stmt = $mysqli->prepare($sql);
        $stmt->bind_param("i", $categoria_id);
        
        if ($stmt->execute()) {
            $_SESSION['success_message'] = "Categoria excluída com sucesso!";
        } else {
            $_SESSION['error_message'] = "Erro ao excluir categoria: " . $stmt->error;
        }
    }
    header("Location: admin_categorias.php");
    exit();
}

if ($acao === 'toggle_status' && !empty($categoria_id)) {
    $sql = "UPDATE categorias SET ativo = NOT ativo WHERE id = ?";
    $stmt = $mysqli->prepare($sql);
    $stmt->bind_param("i", $categoria_id);
    
    if ($stmt->execute()) {
        $_SESSION['success_message'] = "Status da categoria alterado com sucesso!";
    } else {
        $_SESSION['error_message'] = "Erro ao alterar status: " . $stmt->error;
    }
    header("Location: admin_categorias.php");
    exit();
}

// Processar formulário de cadastro/edição
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'] ?? '';
    $nome = $_POST['nome'];
    $descricao = $_POST['descricao'] ?? '';
    $ativo = isset($_POST['ativo']) ? 1 : 0;
    
    if (empty($id)) {
        // Nova categoria
        $sql = "INSERT INTO categorias (nome, descricao, ativo, data_cadastro) 
                VALUES (?, ?, ?, NOW())";
        $stmt = $mysqli->prepare($sql);
        $stmt->bind_param("ssi", $nome, $descricao, $ativo);
    } else {
        // Editar categoria
        $sql = "UPDATE categorias SET nome = ?, descricao = ?, ativo = ? 
                WHERE id = ?";
        $stmt = $mysqli->prepare($sql);
        $stmt->bind_param("ssii", $nome, $descricao, $ativo, $id);
    }
    
    if ($stmt->execute()) {
        $_SESSION['success_message'] = empty($id) ? "Categoria cadastrada com sucesso!" : "Categoria atualizada com sucesso!";
        header("Location: admin_categorias.php");
        exit();
    } else {
        $error = "Erro ao salvar categoria: " . $stmt->error;
    }
}

// Obter categorias com contagem de produtos
$sql = "SELECT c.*, COUNT(p.id) as total_produtos 
        FROM categorias c 
        LEFT JOIN produtos p ON c.id = p.categoria_id AND p.ativo = 1
        GROUP BY c.id 
        ORDER BY c.nome";
$categorias = $mysqli->query($sql)->fetch_all(MYSQLI_ASSOC);

// Obter categoria para edição
$categoria_edicao = null;
if ($acao === 'editar' && !empty($categoria_id)) {
    $sql = "SELECT * FROM categorias WHERE id = ?";
    $stmt = $mysqli->prepare($sql);
    $stmt->bind_param("i", $categoria_id);
    $stmt->execute();
    $categoria_edicao = $stmt->get_result()->fetch_assoc();
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestão de Categorias - <?php echo $nome_mercearia; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Estilos consistentes com admin.php */
        :root {
            --azul-principal: #1e88e5;
            --azul-escuro: #0d47a1;
            --branco: #ffffff;
            --cinza-claro: #f5f5f5;
            --cinza-escuro: #424242;
            --verde: #4caf50;
            --vermelho: #f44336;
        }
        
        .admin-container {
            display: flex;
            min-height: 100vh;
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
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
        }
        
        .btn-primary {
            background: var(--azul-principal);
            color: var(--branco);
        }
        
        .btn-secondary {
            background: var(--cinza-claro);
            color: var(--cinza-escuro);
        }
        
        .form-container {
            background: var(--branco);
            border-radius: 10px;
            padding: 25px;
            margin-bottom: 30px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--azul-escuro);
        }
        
        .form-control {
            width: 100%;
            padding: 12px;
            border: 2px solid #e9ecef;
            border-radius: 6px;
            font-size: 14px;
        }
        
        textarea.form-control {
            min-height: 100px;
            resize: vertical;
        }
        
        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .table-container {
            background: var(--branco);
            border-radius: 10px;
            padding: 25px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            overflow-x: auto;
        }
        
        .table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .table th, .table td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid var(--cinza-claro);
        }
        
        .table th {
            background: var(--azul-claro);
            font-weight: 600;
            color: var(--azul-escuro);
        }
        
        .status-badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .status-active {
            background: #e8f5e9;
            color: #2e7d32;
        }
        
        .status-inactive {
            background: #ffebee;
            color: #c62828;
        }
        
        .alert {
            padding: 15px;
            border-radius: 6px;
            margin-bottom: 20px;
        }
        
        .alert-success {
            background: #e8f5e9;
            color: #2e7d32;
            border: 1px solid #a5d6a7;
        }
        
        .alert-danger {
            background: #ffebee;
            color: #c62828;
            border: 1px solid #ef9a9a;
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <!-- Sidebar (igual ao admin.php) -->
        <aside class="sidebar">
            <!-- Conteúdo igual ao do admin.php -->
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <div class="admin-header">
                <h1><i class="fas fa-tags"></i> Gestão de Categorias</h1>
            </div>

            <!-- Mensagens de feedback -->
            <?php if (isset($_SESSION['success_message'])): ?>
                <div class="alert alert-success">
                    <?php echo $_SESSION['success_message']; unset($_SESSION['success_message']); ?>
                </div>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['error_message'])): ?>
                <div class="alert alert-danger">
                    <?php echo $_SESSION['error_message']; unset($_SESSION['error_message']); ?>
                </div>
            <?php endif; ?>
            
            <?php if (isset($error)): ?>
                <div class="alert alert-danger">
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <!-- Formulário de Categoria -->
            <div class="form-container">
                <h2><?php echo empty($categoria_edicao) ? 'Cadastrar Nova Categoria' : 'Editar Categoria'; ?></h2>
                
                <form method="POST">
                    <?php if (!empty($categoria_edicao)): ?>
                        <input type="hidden" name="id" value="<?php echo $categoria_edicao['id']; ?>">
                    <?php endif; ?>
                    
                    <div class="form-group">
                        <label for="nome">Nome da Categoria *</label>
                        <input type="text" id="nome" name="nome" class="form-control" 
                               value="<?php echo $categoria_edicao['nome'] ?? ''; ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="descricao">Descrição</label>
                        <textarea id="descricao" name="descricao" class="form-control"><?php echo $categoria_edicao['descricao'] ?? ''; ?></textarea>
                    </div>
                    
                    <div class="form-group">
                        <div class="checkbox-group">
                            <input type="checkbox" id="ativo" name="ativo" value="1" 
                                   <?php echo (empty($categoria_edicao) || $categoria_edicao['ativo']) ? 'checked' : ''; ?>>
                            <label for="ativo">Categoria Ativa</label>
                        </div>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> <?php echo empty($categoria_edicao) ? 'Cadastrar' : 'Atualizar'; ?> Categoria
                    </button>
                    
                    <?php if (!empty($categoria_edicao)): ?>
                        <a href="admin_categorias.php" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Cancelar Edição
                        </a>
                    <?php endif; ?>
                </form>
            </div>

            <!-- Lista de Categorias -->
            <div class="table-container">
                <h2>Categorias Cadastradas</h2>
                
                <?php if (count($categorias) > 0): ?>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Nome</th>
                                <th>Descrição</th>
                                <th>Produtos</th>
                                <th>Status</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($categorias as $categoria): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($categoria['nome']); ?></td>
                                    <td><?php echo htmlspecialchars($categoria['descricao'] ?? '-'); ?></td>
                                    <td><?php echo $categoria['total_produtos']; ?></td>
                                    <td>
                                        <span class="status-badge status-<?php echo $categoria['ativo'] ? 'active' : 'inactive'; ?>">
                                            <?php echo $categoria['ativo'] ? 'Ativa' : 'Inativa'; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div style="display: flex; gap: 5px;">
                                            <a href="admin_categorias.php?acao=editar&id=<?php echo $categoria['id']; ?>" class="btn btn-primary" style="padding: 5px 10px; font-size: 12px;">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="admin_categorias.php?acao=toggle_status&id=<?php echo $categoria['id']; ?>" class="btn btn-secondary" style="padding: 5px 10px; font-size: 12px;">
                                                <i class="fas fa-power-off"></i>
                                            </a>
                                            <?php if ($nivel_acesso === 'admin' && $categoria['total_produtos'] == 0): ?>
                                                <a href="admin_categorias.php?acao=excluir&id=<?php echo $categoria['id']; ?>" 
                                                   class="btn btn-danger" style="padding: 5px 10px; font-size: 12px;"
                                                   onclick="return confirm('Tem certeza que deseja excluir esta categoria?')">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div style="text-align: center; padding: 40px;">
                        <i class="fas fa-tags" style="font-size: 3rem; color: #6c757d; margin-bottom: 20px;"></i>
                        <h3 style="color: var(--azul-escuro); margin-bottom: 10px;">Nenhuma categoria cadastrada</h3>
                        <p style="color: var(--cinza-escuro);">Cadastre a primeira categoria usando o formulário acima.</p>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
</body>
</html>