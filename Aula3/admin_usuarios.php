<?php
// admin_usuarios.php - Gestão de Usuários
session_start();
require_once 'db.php';

// Verificar autenticação e permissões
if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit();
}

$usuario_id = $_SESSION['usuario_id'];
$nivel_acesso = $_SESSION['nivel_acesso'] ?? '';

// Apenas administradores podem gerenciar usuários
if ($nivel_acesso !== 'admin') {
    header("Location: acesso_negado.php");
    exit();
}

// Obter configurações
$config_result = $mysqli->query("SELECT nome_mercearia FROM configuracoes LIMIT 1");
$config = $config_result->fetch_assoc();
$nome_mercearia = $config['nome_mercearia'] ?? 'Mercearia Excelência';

// Processar ações
$acao = $_GET['acao'] ?? '';
$usuario_id_acao = $_GET['id'] ?? '';

if ($acao === 'excluir' && !empty($usuario_id_acao) && $usuario_id_acao != $usuario_id) {
    // Não permitir excluir a si mesmo
    $sql = "DELETE FROM usuarios WHERE id = ?";
    $stmt = $mysqli->prepare($sql);
    $stmt->bind_param("i", $usuario_id_acao);
    
    if ($stmt->execute()) {
        $_SESSION['success_message'] = "Usuário excluído com sucesso!";
    } else {
        $_SESSION['error_message'] = "Erro ao excluir usuário: " . $stmt->error;
    }
    header("Location: admin_usuarios.php");
    exit();
}

if ($acao === 'toggle_status' && !empty($usuario_id_acao) && $usuario_id_acao != $usuario_id) {
    // Não permitir desativar a si mesmo
    $sql = "UPDATE usuarios SET ativo = NOT ativo WHERE id = ?";
    $stmt = $mysqli->prepare($sql);
    $stmt->bind_param("i", $usuario_id_acao);
    
    if ($stmt->execute()) {
        $_SESSION['success_message'] = "Status do usuário alterado com sucesso!";
    } else {
        $_SESSION['error_message'] = "Erro ao alterar status: " . $stmt->error;
    }
    header("Location: admin_usuarios.php");
    exit();
}

// Processar formulário de cadastro/edição
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'] ?? '';
    $nome = $_POST['nome'];
    $email = $_POST['email'];
    $username = $_POST['username'] ?? '';
    $nivel_acesso_post = $_POST['nivel_acesso'];
    $cargo = $_POST['cargo'] ?? '';
    $telefone = $_POST['telefone'] ?? '';
    $ativo = isset($_POST['ativo']) ? 1 : 0;
    
    // Verificar se email já existe
    $sql_check = "SELECT id FROM usuarios WHERE email = ? AND id != ?";
    $stmt = $mysqli->prepare($sql_check);
    $stmt->bind_param("si", $email, $id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $error = "Já existe um usuário cadastrado com este email.";
    } else {
        if (empty($id)) {
            // Novo usuário - gerar senha padrão
            $senha = password_hash('123456', PASSWORD_DEFAULT); // Senha padrão
            $sql = "INSERT INTO usuarios (nome, email, username, senha, nivel_acesso, cargo, telefone, ativo, data_cadastro) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())";
            $stmt = $mysqli->prepare($sql);
            $stmt->bind_param("sssssssi", $nome, $email, $username, $senha, $nivel_acesso_post, $cargo, $telefone, $ativo);
        } else {
            // Editar usuário
            $sql = "UPDATE usuarios SET nome = ?, email = ?, username = ?, nivel_acesso = ?, cargo = ?, telefone = ?, ativo = ? 
                    WHERE id = ?";
            $stmt = $mysqli->prepare($sql);
            $stmt->bind_param("sssssssi", $nome, $email, $username, $nivel_acesso_post, $cargo, $telefone, $ativo, $id);
        }
        
        if ($stmt->execute()) {
            $_SESSION['success_message'] = empty($id) ? "Usuário cadastrado com sucesso!" : "Usuário atualizado com sucesso!";
            header("Location: admin_usuarios.php");
            exit();
        } else {
            $error = "Erro ao salvar usuário: " . $stmt->error;
        }
    }
}

// Obter usuários
$sql = "SELECT * FROM usuarios ORDER BY nome";
$usuarios = $mysqli->query($sql)->fetch_all(MYSQLI_ASSOC);

// Obter usuário para edição
$usuario_edicao = null;
if ($acao === 'editar' && !empty($usuario_id_acao)) {
    $sql = "SELECT * FROM usuarios WHERE id = ?";
    $stmt = $mysqli->prepare($sql);
    $stmt->bind_param("i", $usuario_id_acao);
    $stmt->execute();
    $usuario_edicao = $stmt->get_result()->fetch_assoc();
    
    // Não permitir editar usuário admin se não for o próprio
    if ($usuario_edicao['nivel_acesso'] === 'admin' && $usuario_edicao['id'] != $usuario_id) {
        $_SESSION['error_message'] = "Você não tem permissão para editar outros administradores.";
        header("Location: admin_usuarios.php");
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestão de Usuários - <?php echo $nome_mercearia; ?></title>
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
        
        .nivel-badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .nivel-admin {
            background: #e3f2fd;
            color: #1565c0;
        }
        
        .nivel-gerente {
            background: #f3e5f5;
            color: #7b1fa2;
        }
        
        .nivel-funcionario {
            background: #e8f5e9;
            color: #2e7d32;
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
                <h1><i class="fas fa-users"></i> Gestão de Usuários</h1>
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

            <!-- Formulário de Usuário -->
            <div class="form-container">
                <h2><?php echo empty($usuario_edicao) ? 'Cadastrar Novo Usuário' : 'Editar Usuário'; ?></h2>
                
                <form method="POST">
                    <?php if (!empty($usuario_edicao)): ?>
                        <input type="hidden" name="id" value="<?php echo $usuario_edicao['id']; ?>">
                    <?php endif; ?>
                    
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="nome">Nome Completo *</label>
                            <input type="text" id="nome" name="nome" class="form-control" 
                                   value="<?php echo $usuario_edicao['nome'] ?? ''; ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="email">Email *</label>
                            <input type="email" id="email" name="email" class="form-control" 
                                   value="<?php echo $usuario_edicao['email'] ?? ''; ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="username">Nome de Usuário</label>
                            <input type="text" id="username" name="username" class="form-control" 
                                   value="<?php echo $usuario_edicao['username'] ?? ''; ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="telefone">Telefone</label>
                            <input type="tel" id="telefone" name="telefone" class="form-control" 
                                   value="<?php echo $usuario_edicao['telefone'] ?? ''; ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="nivel_acesso">Nível de Acesso *</label>
                            <select id="nivel_acesso" name="nivel_acesso" class="form-control" required>
                                <option value="funcionario" <?php echo ($usuario_edicao['nivel_acesso'] ?? '') === 'funcionario' ? 'selected' : ''; ?>>Funcionário</option>
                                <option value="gerente" <?php echo ($usuario_edicao['nivel_acesso'] ?? '') === 'gerente' ? 'selected' : ''; ?>>Gerente</option>
                                <?php if (empty($usuario_edicao) || $usuario_edicao['id'] == $usuario_id): ?>
                                    <option value="admin" <?php echo ($usuario_edicao['nivel_acesso'] ?? '') === 'admin' ? 'selected' : ''; ?>>Administrador</option>
                                <?php endif; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="cargo">Cargo</label>
                            <select id="cargo" name="cargo" class="form-control">
                                <option value="">Selecione um cargo</option>
                                <option value="auxiliar" <?php echo ($usuario_edicao['cargo'] ?? '') === 'auxiliar' ? 'selected' : ''; ?>>Auxiliar</option>
                                <option value="funcionario" <?php echo ($usuario_edicao['cargo'] ?? '') === 'funcionario' ? 'selected' : ''; ?>>Funcionário</option>
                                <option value="supervisor" <?php echo ($usuario_edicao['cargo'] ?? '') === 'supervisor' ? 'selected' : ''; ?>>Supervisor</option>
                                <option value="gerente" <?php echo ($usuario_edicao['cargo'] ?? '') === 'gerente' ? 'selected' : ''; ?>>Gerente</option>
                                <option value="admin" <?php echo ($usuario_edicao['cargo'] ?? '') === 'admin' ? 'selected' : ''; ?>>Administrador</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <div class="checkbox-group">
                            <input type="checkbox" id="ativo" name="ativo" value="1" 
                                   <?php echo (empty($usuario_edicao) || $usuario_edicao['ativo']) ? 'checked' : ''; ?>>
                            <label for="ativo">Usuário Ativo</label>
                        </div>
                    </div>
                    
                    <?php if (empty($usuario_edicao)): ?>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle"></i> A senha padrão para novos usuários será "123456". 
                            O usuário deverá alterá-la no primeiro login.
                        </div>
                    <?php endif; ?>
                    
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> <?php echo empty($usuario_edicao) ? 'Cadastrar' : 'Atualizar'; ?> Usuário
                    </button>
                    
                    <?php if (!empty($usuario_edicao)): ?>
                        <a href="admin_usuarios.php" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Cancelar Edição
                        </a>
                    <?php endif; ?>
                </form>
            </div>

            <!-- Lista de Usuários -->
            <div class="table-container">
                <h2>Usuários do Sistema</h2>
                
                <?php if (count($usuarios) > 0): ?>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Nome</th>
                                <th>Email</th>
                                <th>Username</th>
                                <th>Nível</th>
                                <th>Cargo</th>
                                <th>Status</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($usuarios as $user): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($user['nome']); ?></td>
                                    <td><?php echo htmlspecialchars($user['email']); ?></td>
                                    <td><?php echo htmlspecialchars($user['username'] ?? '-'); ?></td>
                                    <td>
                                        <span class="nivel-badge nivel-<?php echo $user['nivel_acesso']; ?>">
                                            <?php echo ucfirst($user['nivel_acesso']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo htmlspecialchars($user['cargo'] ?? '-'); ?></td>
                                    <td>
                                        <span class="status-badge status-<?php echo $user['ativo'] ? 'active' : 'inactive'; ?>">
                                            <?php echo $user['ativo'] ? 'Ativo' : 'Inativo'; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div style="display: flex; gap: 5px;">
                                            <a href="admin_usuarios.php?acao=editar&id=<?php echo $user['id']; ?>" class="btn btn-primary" style="padding: 5px 10px; font-size: 12px;">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <?php if ($user['id'] != $usuario_id): ?>
                                                <a href="admin_usuarios.php?acao=toggle_status&id=<?php echo $user['id']; ?>" class="btn btn-secondary" style="padding: 5px 10px; font-size: 12px;">
                                                    <i class="fas fa-power-off"></i>
                                                </a>
                                                <a href="admin_usuarios.php?acao=excluir&id=<?php echo $user['id']; ?>" 
                                                   class="btn btn-danger" style="padding: 5px 10px; font-size: 12px;"
                                                   onclick="return confirm('Tem certeza que deseja excluir este usuário?')">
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
                        <i class="fas fa-users" style="font-size: 3rem; color: #6c757d; margin-bottom: 20px;"></i>
                        <h3 style="color: var(--azul-escuro); margin-bottom: 10px;">Nenhum usuário cadastrado</h3>
                        <p style="color: var(--cinza-escuro);">Cadastre o primeiro usuário usando o formulário acima.</p>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
</body>
</html>