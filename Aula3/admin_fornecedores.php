<?php
// admin_fornecedores.php - Gestão de Fornecedores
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
$fornecedor_id = $_GET['id'] ?? '';

if ($acao === 'excluir' && !empty($fornecedor_id) && $nivel_acesso === 'admin') {
    // Verificar se o fornecedor tem produtos associados
    $sql_check = "SELECT COUNT(*) as total FROM produtos WHERE fornecedor_id = ?";
    $stmt = $mysqli->prepare($sql_check);
    $stmt->bind_param("i", $fornecedor_id);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    
    if ($result['total'] > 0) {
        $_SESSION['error_message'] = "Não é possível excluir o fornecedor pois existem produtos associados a ele.";
    } else {
        $sql = "DELETE FROM fornecedores WHERE id = ?";
        $stmt = $mysqli->prepare($sql);
        $stmt->bind_param("i", $fornecedor_id);
        
        if ($stmt->execute()) {
            $_SESSION['success_message'] = "Fornecedor excluído com sucesso!";
        } else {
            $_SESSION['error_message'] = "Erro ao excluir fornecedor: " . $stmt->error;
        }
    }
    header("Location: admin_fornecedores.php");
    exit();
}

// Processar formulário de cadastro/edição
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'] ?? '';
    $nome = $_POST['nome'];
    $contato = $_POST['contato'] ?? '';
    $telefone = $_POST['telefone'] ?? '';
    $email = $_POST['email'] ?? '';
    $endereco = $_POST['endereco'] ?? '';
    $cnpj = $_POST['cnpj'] ?? '';
    $observacoes = $_POST['observacoes'] ?? '';
    
    if (empty($id)) {
        // Novo fornecedor
        $sql = "INSERT INTO fornecedores (nome, contato, telefone, email, endereco, cnpj, observacoes, data_cadastro, ativo) 
                VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), 1)";
        $stmt = $mysqli->prepare($sql);
        $stmt->bind_param("sssssss", $nome, $contato, $telefone, $email, $endereco, $cnpj, $observacoes);
    } else {
        // Editar fornecedor
        $sql = "UPDATE fornecedores SET nome = ?, contato = ?, telefone = ?, email = ?, endereco = ?, cnpj = ?, observacoes = ? 
                WHERE id = ?";
        $stmt = $mysqli->prepare($sql);
        $stmt->bind_param("sssssssi", $nome, $contato, $telefone, $email, $endereco, $cnpj, $observacoes, $id);
    }
    
    if ($stmt->execute()) {
        $_SESSION['success_message'] = empty($id) ? "Fornecedor cadastrado com sucesso!" : "Fornecedor atualizado com sucesso!";
        header("Location: admin_fornecedores.php");
        exit();
    } else {
        $error = "Erro ao salvar fornecedor: " . $stmt->error;
    }
}

// Obter fornecedores
$sql = "SELECT * FROM fornecedores WHERE ativo = 1 ORDER BY nome";
$fornecedores = $mysqli->query($sql)->fetch_all(MYSQLI_ASSOC);

// Obter fornecedor para edição
$fornecedor_edicao = null;
if ($acao === 'editar' && !empty($fornecedor_id)) {
    $sql = "SELECT * FROM fornecedores WHERE id = ?";
    $stmt = $mysqli->prepare($sql);
    $stmt->bind_param("i", $fornecedor_id);
    $stmt->execute();
    $fornecedor_edicao = $stmt->get_result()->fetch_assoc();
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestão de Fornecedores - <?php echo $nome_mercearia; ?></title>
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
        
        .form-container {
            background: var(--branco);
            border-radius: 10px;
            padding: 25px;
            margin-bottom: 30px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
        }
        
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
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
                <h1><i class="fas fa-truck"></i> Gestão de Fornecedores</h1>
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

            <!-- Formulário de Fornecedor -->
            <div class="form-container">
                <h2><?php echo empty($fornecedor_edicao) ? 'Cadastrar Novo Fornecedor' : 'Editar Fornecedor'; ?></h2>
                
                <form method="POST">
                    <?php if (!empty($fornecedor_edicao)): ?>
                        <input type="hidden" name="id" value="<?php echo $fornecedor_edicao['id']; ?>">
                    <?php endif; ?>
                    
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="nome">Nome do Fornecedor *</label>
                            <input type="text" id="nome" name="nome" class="form-control" 
                                   value="<?php echo $fornecedor_edicao['nome'] ?? ''; ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="contato">Pessoa de Contato</label>
                            <input type="text" id="contato" name="contato" class="form-control" 
                                   value="<?php echo $fornecedor_edicao['contato'] ?? ''; ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="telefone">Telefone</label>
                            <input type="tel" id="telefone" name="telefone" class="form-control" 
                                   value="<?php echo $fornecedor_edicao['telefone'] ?? ''; ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="email">Email</label>
                            <input type="email" id="email" name="email" class="form-control" 
                                   value="<?php echo $fornecedor_edicao['email'] ?? ''; ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="cnpj">CNPJ</label>
                            <input type="text" id="cnpj" name="cnpj" class="form-control" 
                                   value="<?php echo $fornecedor_edicao['cnpj'] ?? ''; ?>">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="endereco">Endereço</label>
                        <textarea id="endereco" name="endereco" class="form-control"><?php echo $fornecedor_edicao['endereco'] ?? ''; ?></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="observacoes">Observações</label>
                        <textarea id="observacoes" name="observacoes" class="form-control"><?php echo $fornecedor_edicao['observacoes'] ?? ''; ?></textarea>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> <?php echo empty($fornecedor_edicao) ? 'Cadastrar' : 'Atualizar'; ?> Fornecedor
                    </button>
                    
                    <?php if (!empty($fornecedor_edicao)): ?>
                        <a href="admin_fornecedores.php" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Cancelar Edição
                        </a>
                    <?php endif; ?>
                </form>
            </div>

            <!-- Lista de Fornecedores -->
            <div class="table-container">
                <h2>Fornecedores Cadastrados</h2>
                
                <?php if (count($fornecedores) > 0): ?>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Nome</th>
                                <th>Contato</th>
                                <th>Telefone</th>
                                <th>Email</th>
                                <th>CNPJ</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($fornecedores as $fornecedor): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($fornecedor['nome']); ?></td>
                                    <td><?php echo htmlspecialchars($fornecedor['contato'] ?? '-'); ?></td>
                                    <td><?php echo htmlspecialchars($fornecedor['telefone'] ?? '-'); ?></td>
                                    <td><?php echo htmlspecialchars($fornecedor['email'] ?? '-'); ?></td>
                                    <td><?php echo htmlspecialchars($fornecedor['cnpj'] ?? '-'); ?></td>
                                    <td>
                                        <div style="display: flex; gap: 5px;">
                                            <a href="admin_fornecedores.php?acao=editar&id=<?php echo $fornecedor['id']; ?>" class="btn btn-primary" style="padding: 5px 10px; font-size: 12px;">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <?php if ($nivel_acesso === 'admin'): ?>
                                                <a href="admin_fornecedores.php?acao=excluir&id=<?php echo $fornecedor['id']; ?>" 
                                                   class="btn btn-danger" style="padding: 5px 10px; font-size: 12px;"
                                                   onclick="return confirm('Tem certeza que deseja excluir este fornecedor?')">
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
                        <i class="fas fa-truck" style="font-size: 3rem; color: #6c757d; margin-bottom: 20px;"></i>
                        <h3 style="color: var(--azul-escuro); margin-bottom: 10px;">Nenhum fornecedor cadastrado</h3>
                        <p style="color: var(--cinza-escuro);">Cadastre o primeiro fornecedor usando o formulário acima.</p>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
</body>
</html>
