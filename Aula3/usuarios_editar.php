<?php
// usuarios_editar.php
session_start();
require_once 'db.php';

// Verificar se o usuário está logado e tem permissão
if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit();
}

// Verificar permissões (apenas admin pode editar usuários)
$usuario_id = $_SESSION['usuario_id'];
$nivel_acesso = $_SESSION['nivel_acesso'] ?? '';
if ($nivel_acesso !== 'admin') {
    header("Location: acesso_negado.php");
    exit();
}

// Obter configurações da mercearia
$config_result = $mysqli->query("SELECT nome_mercearia FROM configuracoes LIMIT 1");
$config = $config_result->fetch_assoc();
$nome_mercearia = $config['nome_mercearia'] ?? 'Mercearia Sistema';

// Obter ID do usuário a ser editado
$id_editar = $_GET['id'] ?? 0;
if (!$id_editar) {
    header("Location: usuarios.php");
    exit();
}

// Buscar dados do usuário
$sql_usuario = "SELECT * FROM usuarios WHERE id = ?";
$stmt_usuario = $mysqli->prepare($sql_usuario);
$stmt_usuario->bind_param("i", $id_editar);
$stmt_usuario->execute();
$usuario = $stmt_usuario->get_result()->fetch_assoc();

if (!$usuario) {
    $_SESSION['mensagem'] = "Usuário não encontrado!";
    $_SESSION['tipo_mensagem'] = "error";
    header("Location: usuarios.php");
    exit();
}

// Buscar lista de gerentes para o select
$sql_gerentes = "SELECT id, nome FROM usuarios WHERE nivel_acesso IN ('admin', 'gerente') AND ativo = 1 ORDER BY nome";
$gerentes = $mysqli->query($sql_gerentes)->fetch_all(MYSQLI_ASSOC);

// Processar formulário de edição
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = $_POST['nome'] ?? '';
    $email = $_POST['email'] ?? '';
    $username = $_POST['username'] ?? '';
    $nivel_acesso = $_POST['nivel_acesso'] ?? '';
    $gerente_id = $_POST['gerente_id'] ?? null;
    $ativo = isset($_POST['ativo']) ? 1 : 0;
    $apelido = $_POST['apelido'] ?? '';
    $data_nascimento = $_POST['data_nascimento'] ?? '';
    $sexo = $_POST['sexo'] ?? '';
    $telefone = $_POST['telefone'] ?? '';
    $cargo = $_POST['cargo'] ?? '';
    
    // Verificar se email já existe em outro usuário
    $sql_check_email = "SELECT id FROM usuarios WHERE email = ? AND id != ?";
    $stmt_check_email = $mysqli->prepare($sql_check_email);
    $stmt_check_email->bind_param("si", $email, $id_editar);
    $stmt_check_email->execute();
    
    if ($stmt_check_email->get_result()->num_rows > 0) {
        $_SESSION['mensagem'] = "Este email já está em uso por outro usuário!";
        $_SESSION['tipo_mensagem'] = "error";
    } else {
        // Verificar se username já existe em outro usuário
        $sql_check_username = "SELECT id FROM usuarios WHERE username = ? AND id != ?";
        $stmt_check_username = $mysqli->prepare($sql_check_username);
        $stmt_check_username->bind_param("si", $username, $id_editar);
        $stmt_check_username->execute();
        
        if ($stmt_check_username->get_result()->num_rows > 0) {
            $_SESSION['mensagem'] = "Este nome de usuário já está em uso!";
            $_SESSION['tipo_mensagem'] = "error";
        } else {
            // Atualizar usuário
            $sql_update = "UPDATE usuarios SET 
                          nome = ?, email = ?, username = ?, nivel_acesso = ?, 
                          gerente_id = ?, ativo = ?, apelido = ?, data_nascimento = ?, 
                          sexo = ?, telefone = ?, cargo = ?, data_atualizacao = NOW()
                          WHERE id = ?";
            
            $stmt_update = $mysqli->prepare($sql_update);
            $stmt_update->bind_param("ssssissssssi", $nome, $email, $username, $nivel_acesso, 
                                   $gerente_id, $ativo, $apelido, $data_nascimento, 
                                   $sexo, $telefone, $cargo, $id_editar);
            
            if ($stmt_update->execute()) {
                $_SESSION['mensagem'] = "Usuário atualizado com sucesso!";
                $_SESSION['tipo_mensagem'] = "success";
                header("Location: usuarios.php");
                exit();
            } else {
                $_SESSION['mensagem'] = "Erro ao atualizar usuário: " . $mysqli->error;
                $_SESSION['tipo_mensagem'] = "error";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Usuário - <?php echo $nome_mercearia; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --azul-principal: #1e88e5;
            --azul-escuro: #0d47a1;
            --azul-claro: #bbdefb;
            --branco: #ffffff;
            --cinza-claro: #f5f5f5;
            --cinza-escuro: #424242;
            --verde: #4caf50;
            --vermelho: #f44336;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background-color: var(--cinza-claro);
            color: var(--cinza-escuro);
        }
        
        .container {
            max-width: 800px;
            margin: 0 auto;
            padding: 20px;
        }
        
        header {
            background-color: var(--azul-principal);
            color: var(--branco);
            padding: 15px 0;
            margin-bottom: 20px;
        }
        
        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .logo {
            font-size: 24px;
            font-weight: bold;
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .page-title {
            margin-bottom: 20px;
            color: var(--azul-escuro);
            border-bottom: 2px solid var(--azul-claro);
            padding-bottom: 10px;
        }
        
        .btn {
            padding: 10px 15px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-weight: bold;
            transition: background-color 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            text-decoration: none;
        }
        
        .btn-primary {
            background-color: var(--azul-principal);
            color: var(--branco);
        }
        
        .btn-primary:hover {
            background-color: var(--azul-escuro);
        }
        
        .btn-secondary {
            background-color: var(--cinza-claro);
            color: var(--cinza-escuro);
            border: 1px solid #ccc;
        }
        
        .btn-secondary:hover {
            background-color: #e0e0e0;
        }
        
        .btn-success {
            background-color: var(--verde);
            color: white;
        }
        
        .form-container {
            background-color: var(--branco);
            border-radius: 8px;
            padding: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
            color: var(--azul-escuro);
        }
        
        .form-control {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 16px;
            transition: border-color 0.3s;
        }
        
        .form-control:focus {
            outline: none;
            border-color: var(--azul-principal);
            box-shadow: 0 0 0 2px rgba(30, 136, 229, 0.2);
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        
        .form-check {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .form-check input {
            width: auto;
        }
        
        .mensagem {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 4px;
        }
        
        .mensagem.success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .mensagem.error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .form-actions {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #eee;
        }
        
        .user-avatar {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            background: linear-gradient(45deg, var(--azul-principal), var(--azul-escuro));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 36px;
            font-weight: bold;
            margin: 0 auto 20px;
        }
        
        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .form-actions {
                flex-direction: column;
                gap: 10px;
            }
            
            .btn {
                width: 100%;
                justify-content: center;
            }
        }
    </style>
</head>
<body>

<?php include 'includes/header_admin1.php'; ?>

<!--
    <header>
        <div class="container header-content">
            <div class="logo"><?php echo $nome_mercearia; ?></div>
            <div class="user-info">
                <span>Olá, <?php echo $_SESSION['usuario_nome'] ?? 'Usuário'; ?></span>
                <a href="dashboard.php" class="btn btn-secondary btn-sm">
                    <i class="fas fa-tachometer-alt"></i> Dashboard
                </a>
            </div>
        </div>
    </header>
    -->
    
    <div class="container">
        <div class="page-title">
            <h1><i class="fas fa-user-edit"></i> Editar Usuário</h1>
        </div>
        
        <!-- Mensagens -->
        <?php if (isset($_SESSION['mensagem'])): ?>
            <div class="mensagem <?php echo $_SESSION['tipo_mensagem']; ?>">
                <?php echo $_SESSION['mensagem']; unset($_SESSION['mensagem']); unset($_SESSION['tipo_mensagem']); ?>
            </div>
        <?php endif; ?>
        
        <div class="form-container">
            <div class="user-avatar">
                <?php echo strtoupper(substr($usuario['nome'], 0, 1)); ?>
            </div>
            
            <form method="POST" id="formEditarUsuario">
                <div class="form-row">
                    <div class="form-group">
                        <label for="nome">Nome Completo *</label>
                        <input type="text" id="nome" name="nome" class="form-control" 
                               value="<?php echo htmlspecialchars($usuario['nome']); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="apelido">Apelido</label>
                        <input type="text" id="apelido" name="apelido" class="form-control" 
                               value="<?php echo htmlspecialchars($usuario['apelido'] ?? ''); ?>">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="email">Email *</label>
                        <input type="email" id="email" name="email" class="form-control" 
                               value="<?php echo htmlspecialchars($usuario['email']); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="username">Nome de Usuário *</label>
                        <input type="text" id="username" name="username" class="form-control" 
                               value="<?php echo htmlspecialchars($usuario['username']); ?>" required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="nivel_acesso">Nível de Acesso *</label>
                        <select id="nivel_acesso" name="nivel_acesso" class="form-control" required>
                            <option value="admin" <?php echo $usuario['nivel_acesso'] === 'admin' ? 'selected' : ''; ?>>Administrador</option>
                            <option value="gerente" <?php echo $usuario['nivel_acesso'] === 'gerente' ? 'selected' : ''; ?>>Gerente</option>
                            <option value="funcionario" <?php echo $usuario['nivel_acesso'] === 'funcionario' ? 'selected' : ''; ?>>Funcionário</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="gerente_id">Gerente Responsável</label>
                        <select id="gerente_id" name="gerente_id" class="form-control">
                            <option value="">Nenhum</option>
                            <?php foreach ($gerentes as $gerente): ?>
                                <?php if ($gerente['id'] != $usuario['id']): ?>
                                    <option value="<?php echo $gerente['id']; ?>" 
                                        <?php echo $usuario['gerente_id'] == $gerente['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($gerente['nome']); ?>
                                    </option>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="cargo">Cargo</label>
                        <select id="cargo" name="cargo" class="form-control">
                            <option value="admin" <?php echo ($usuario['cargo'] ?? '') === 'admin' ? 'selected' : ''; ?>>Administrador</option>
                            <option value="gerente" <?php echo ($usuario['cargo'] ?? '') === 'gerente' ? 'selected' : ''; ?>>Gerente</option>
                            <option value="supervisor" <?php echo ($usuario['cargo'] ?? '') === 'supervisor' ? 'selected' : ''; ?>>Supervisor</option>
                            <option value="funcionario" <?php echo ($usuario['cargo'] ?? '') === 'funcionario' ? 'selected' : ''; ?>>Funcionário</option>
                            <option value="auxiliar" <?php echo ($usuario['cargo'] ?? '') === 'auxiliar' ? 'selected' : ''; ?>>Auxiliar</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="telefone">Telefone</label>
                        <input type="tel" id="telefone" name="telefone" class="form-control" 
                               value="<?php echo htmlspecialchars($usuario['telefone'] ?? ''); ?>">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="data_nascimento">Data de Nascimento</label>
                        <input type="date" id="data_nascimento" name="data_nascimento" class="form-control" 
                               value="<?php echo $usuario['data_nascimento'] ?? ''; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="sexo">Sexo</label>
                        <select id="sexo" name="sexo" class="form-control">
                            <option value="">Selecionar...</option>
                            <option value="masculino" <?php echo ($usuario['sexo'] ?? '') === 'masculino' ? 'selected' : ''; ?>>Masculino</option>
                            <option value="feminino" <?php echo ($usuario['sexo'] ?? '') === 'feminino' ? 'selected' : ''; ?>>Feminino</option>
                            <option value="outro" <?php echo ($usuario['sexo'] ?? '') === 'outro' ? 'selected' : ''; ?>>Outro</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-group">
                    <div class="form-check">
                        <input type="checkbox" id="ativo" name="ativo" class="form-control" 
                               <?php echo $usuario['ativo'] ? 'checked' : ''; ?>>
                        <label for="ativo">Usuário Ativo</label>
                    </div>
                </div>
                
                <div class="form-actions">
                    <a href="usuarios.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Voltar
                    </a>
                    <button type="submit" class="btn btn-success">
                        <i class="fas fa-save"></i> Salvar Alterações
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Form validation
        const form = document.getElementById('formEditarUsuario');
        const email = document.getElementById('email');
        const username = document.getElementById('username');
        
        // Email validation
        email.addEventListener('blur', function() {
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(this.value)) {
                this.style.borderColor = 'var(--vermelho)';
            } else {
                this.style.borderColor = '';
            }
        });
        
        // Username validation (no spaces)
        username.addEventListener('input', function() {
            this.value = this.value.replace(/\s/g, '');
        });
        
        // Form submission
        form.addEventListener('submit', function(e) {
            let valid = true;
            
            // Basic validation
            const requiredFields = form.querySelectorAll('[required]');
            requiredFields.forEach(field => {
                if (!field.value.trim()) {
                    field.style.borderColor = 'var(--vermelho)';
                    valid = false;
                } else {
                    field.style.borderColor = '';
                }
            });
            
            if (!valid) {
                e.preventDefault();
                alert('Por favor, preencha todos os campos obrigatórios.');
            }
        });
        
        // Phone mask
        const phoneInput = document.getElementById('telefone');
        if (phoneInput) {
            phoneInput.addEventListener('input', function(e) {
                let value = e.target.value.replace(/\D/g, '');
                if (value.length > 11) {
                    value = value.slice(0, 11);
                }
                
                if (value.length > 0) {
                    value = value.replace(/^(\d{2})(\d)/g, '($1) $2');
                    if (value.length > 10) {
                        value = value.replace(/(\d{5})(\d)/, '$1-$2');
                    } else {
                        value = value.replace(/(\d{4})(\d)/, '$1-$2');
                    }
                }
                
                e.target.value = value;
            });
        }
    });
    </script>
</body>
</html>