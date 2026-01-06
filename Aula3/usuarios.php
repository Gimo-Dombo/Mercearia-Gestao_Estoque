<?php
// usuarios.php
session_start();
require_once 'db.php';

// Verificar se o usuário está logado e tem permissão
if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit();
}

// Verificar permissões (apenas admin pode gerenciar usuários)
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

// Processar filtros
$status = $_GET['status'] ?? 'ativos';
$nivel = $_GET['nivel'] ?? '';

// Obter lista de usuários
$sql = "SELECT u.*, 
               (SELECT nome FROM usuarios WHERE id = u.gerente_id) as gerente_nome
        FROM usuarios u WHERE 1=1";

if ($status === 'ativos') {
    $sql .= " AND u.ativo = 1";
} elseif ($status === 'inativos') {
    $sql .= " AND u.ativo = 0";
}

if (!empty($nivel)) {
    $sql .= " AND u.nivel_acesso = ?";
    $params[] = $nivel;
    $types = 's';
}

$sql .= " ORDER BY u.nome";

$stmt = $mysqli->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$usuarios = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Processar ações
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['ativar_usuario'])) {
        $usuario_id = $_POST['usuario_id'];
        $sql = "UPDATE usuarios SET ativo = 1 WHERE id = ?";
        $stmt = $mysqli->prepare($sql);
        $stmt->bind_param("i", $usuario_id);
        $stmt->execute();
        
        $_SESSION['mensagem'] = "Usuário ativado com sucesso!";
        $_SESSION['tipo_mensagem'] = "success";
        header("Location: usuarios.php");
        exit();
    }
    
    if (isset($_POST['desativar_usuario'])) {
        $usuario_id = $_POST['usuario_id'];
        $sql = "UPDATE usuarios SET ativo = 0 WHERE id = ?";
        $stmt = $mysqli->prepare($sql);
        $stmt->bind_param("i", $usuario_id);
        $stmt->execute();
        
        $_SESSION['mensagem'] = "Usuário desativado com sucesso!";
        $_SESSION['tipo_mensagem'] = "success";
        header("Location: usuarios.php");
        exit();
    }
    
    if (isset($_POST['excluir_usuario'])) {
        $usuario_id = $_POST['usuario_id'];
        // Não permitir excluir o próprio usuário
        if ($usuario_id != $_SESSION['usuario_id']) {
            $sql = "DELETE FROM usuarios WHERE id = ?";
            $stmt = $mysqli->prepare($sql);
            $stmt->bind_param("i", $usuario_id);
            $stmt->execute();
            
            $_SESSION['mensagem'] = "Usuário excluído com sucesso!";
            $_SESSION['tipo_mensagem'] = "success";
        } else {
            $_SESSION['mensagem'] = "Você não pode excluir seu próprio usuário!";
            $_SESSION['tipo_mensagem'] = "error";
        }
        header("Location: usuarios.php");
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
        /* Estilos similares ao pagamentos.php para manter consistência */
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
            max-width: 1400px;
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
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .estatisticas {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }
        
        .estatistica-item {
            background-color: var(--branco);
            border-radius: 8px;
            padding: 20px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            text-align: center;
        }
        
        .estatistica-numero {
            font-size: 24px;
            font-weight: bold;
            color: var(--azul-principal);
        }
        
        .estatistica-titulo {
            font-size: 14px;
            color: var(--cinza-escuro);
        }
        
        .filtros {
            background-color: var(--branco);
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        
        .filtros-form {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
        }
        
        .form-group {
            display: flex;
            flex-direction: column;
        }
        
        .form-group label {
            margin-bottom: 5px;
            font-weight: bold;
            font-size: 14px;
        }
        
        .form-control {
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
        }
        
        .btn {
            padding: 10px 15px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-weight: bold;
            transition: background-color 0.3s;
            display: flex;
            align-items: center;
            gap: 5px;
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
        
        .btn-danger {
            background-color: var(--vermelho);
            color: white;
        }
        
        .tabela-container {
            background-color: var(--branco);
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            overflow-x: auto;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        th, td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }
        
        th {
            background-color: var(--azul-claro);
            font-weight: bold;
            color: var(--azul-escuro);
        }
        
        tr:hover {
            background-color: #f9f9f9;
        }
        
        .status-badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
        }
        
        .status-ativo {
            background-color: #c8e6c9;
            color: #2e7d32;
        }
        
        .status-inativo {
            background-color: #ffcdd2;
            color: #d32f2f;
        }
        
        .nivel-badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            background-color: #e3f2fd;
            color: #1565c0;
        }
        
        .acoes {
            display: flex;
            gap: 5px;
        }
        
        .btn-sm {
            padding: 5px 10px;
            font-size: 12px;
        }
        
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
        }
        
        .modal-content {
            background-color: var(--branco);
            margin: 10% auto;
            padding: 20px;
            border-radius: 8px;
            width: 400px;
            max-width: 90%;
        }
        
        .modal-header {
            display: flex;
            justify-content: between;
            align-items: center;
            margin-bottom: 15px;
        }
        
        .close {
            color: #aaa;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
        }
        
        .close:hover {
            color: black;
        }
        
        .mensagem {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 4px;
            display: none;
        }
        
        .mensagem.success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
            display: block;
        }
        
        .mensagem.error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
            display: block;
        }
        
        @media (max-width: 768px) {
            .filtros-form {
                grid-template-columns: 1fr;
            }
            
            .estatisticas {
                grid-template-columns: 1fr;
            }
            
            .acoes {
                flex-direction: column;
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
                <a href="notificacoes.php" class="btn btn-secondary btn-sm">
                    <i class="fas fa-bell"></i> Notificações
                </a>
                <a href="dashboard.php" class="btn btn-secondary btn-sm">
                    <i class="fas fa-tachometer-alt"></i> Dashboard
                </a>
                <a href="logout.php" class="btn btn-secondary btn-sm">
                    <i class="fas fa-sign-out-alt"></i> Sair
                </a>
            </div>
        </div>
    </header>
    -->
    
    <div class="container">
        <div class="page-title">
            <h1><i class="fas fa-users"></i> Gestão de Usuários</h1>
            <a href="usuarios_cadastro.php" class="btn btn-primary">
                <i class="fas fa-plus"></i> Novo Usuário
            </a>
        </div>
        
        <!-- Mensagens -->
        <?php if (isset($_SESSION['mensagem'])): ?>
            <div class="mensagem <?php echo $_SESSION['tipo_mensagem']; ?>">
                <?php echo $_SESSION['mensagem']; unset($_SESSION['mensagem']); unset($_SESSION['tipo_mensagem']); ?>
            </div>
        <?php endif; ?>
        
        <!-- Estatísticas -->
        <div class="estatisticas">
            <?php
            $total_usuarios = count($usuarios);
            $ativos = array_filter($usuarios, function($u) { return $u['ativo'] == 1; });
            $inativos = array_filter($usuarios, function($u) { return $u['ativo'] == 0; });
            $admins = array_filter($usuarios, function($u) { return $u['nivel_acesso'] == 'admin'; });
            ?>
            
            <div class="estatistica-item">
                <div class="estatistica-numero"><?php echo $total_usuarios; ?></div>
                <div class="estatistica-titulo">Total de Usuários</div>
            </div>
            <div class="estatistica-item">
                <div class="estatistica-numero"><?php echo count($ativos); ?></div>
                <div class="estatistica-titulo">Ativos</div>
            </div>
            <div class="estatistica-item">
                <div class="estatistica-numero"><?php echo count($inativos); ?></div>
                <div class="estatistica-titulo">Inativos</div>
            </div>
            <div class="estatistica-item">
                <div class="estatistica-numero"><?php echo count($admins); ?></div>
                <div class="estatistica-titulo">Administradores</div>
            </div>
        </div>
        
        <!-- Filtros -->
        <div class="filtros">
            <form method="GET" class="filtros-form">
                <div class="form-group">
                    <label for="status">Status</label>
                    <select name="status" id="status" class="form-control">
                        <option value="todos" <?php echo $status === 'todos' ? 'selected' : ''; ?>>Todos</option>
                        <option value="ativos" <?php echo $status === 'ativos' ? 'selected' : ''; ?>>Ativos</option>
                        <option value="inativos" <?php echo $status === 'inativos' ? 'selected' : ''; ?>>Inativos</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="nivel">Nível de Acesso</label>
                    <select name="nivel" id="nivel" class="form-control">
                        <option value="">Todos</option>
                        <option value="admin" <?php echo $nivel === 'admin' ? 'selected' : ''; ?>>Administrador</option>
                        <option value="gerente" <?php echo $nivel === 'gerente' ? 'selected' : ''; ?>>Gerente</option>
                        <option value="funcionario" <?php echo $nivel === 'funcionario' ? 'selected' : ''; ?>>Funcionário</option>
                    </select>
                </div>
                
                <div class="form-group" style="grid-column: 1 / -1; text-align: center;">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-filter"></i> Filtrar
                    </button>
                    <a href="usuarios.php" class="btn btn-secondary">
                        <i class="fas fa-times"></i> Limpar
                    </a>
                </div>
            </form>
        </div>
        
        <!-- Tabela de Usuários -->
        <div class="tabela-container">
            <table>
                <thead>
                    <tr>
                        <th>Nome</th>
                        <th>Email</th>
                        <th>Usuário</th>
                        <th>Nível</th>
                        <th>Status</th>
                        <th>Data Cadastro</th>
                        <th>Último Login</th>
                        <th>Gerente</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($usuarios) > 0): ?>
                        <?php foreach ($usuarios as $usuario): ?>
                            <tr>
                                <td>
                                    <div style="display: flex; align-items: center; gap: 10px;">
                                        <?php if (!empty($usuario['foto_perfil'])): ?>
                                            <img src="<?php echo $usuario['foto_perfil']; ?>" 
                                                 alt="<?php echo $usuario['nome']; ?>" 
                                                 style="width: 40px; height: 40px; border-radius: 50%; object-fit: cover;">
                                        <?php else: ?>
                                            <div style="width: 40px; height: 40px; border-radius: 50%; 
                                                      background-color: #<?php echo substr(md5($usuario['id']), 0, 6); ?>;
                                                      display: flex; align-items: center; justify-content: center;
                                                      color: white; font-weight: bold;">
                                                <?php echo strtoupper(substr($usuario['nome'], 0, 1)); ?>
                                            </div>
                                        <?php endif; ?>
                                        <?php echo $usuario['nome']; ?>
                                    </div>
                                </td>
                                <td><?php echo $usuario['email']; ?></td>
                                <td><?php echo $usuario['username']; ?></td>
                                <td>
                                    <span class="nivel-badge">
                                        <?php echo ucfirst($usuario['nivel_acesso']); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="status-badge status-<?php echo $usuario['ativo'] ? 'ativo' : 'inativo'; ?>">
                                        <?php echo $usuario['ativo'] ? 'Ativo' : 'Inativo'; ?>
                                    </span>
                                </td>
                                <td><?php echo date('d/m/Y', strtotime($usuario['data_cadastro'])); ?></td>
                                <td>
                                    <?php if ($usuario['ultimo_login']): ?>
                                        <?php echo date('d/m/Y H:i', strtotime($usuario['ultimo_login'])); ?>
                                    <?php else: ?>
                                        Nunca logou
                                    <?php endif; ?>
                                </td>
                                <td><?php echo $usuario['gerente_nome'] ?? 'N/A'; ?></td>
                                <td class="acoes">
                                    <a href="usuarios_editar.php?id=<?php echo $usuario['id']; ?>" 
                                       class="btn btn-primary btn-sm">
                                        <i class="fas fa-edit"></i> Editar
                                    </a>
                                    
                                    <?php if ($usuario['ativo']): ?>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="usuario_id" value="<?php echo $usuario['id']; ?>">
                                            <button type="submit" name="desativar_usuario" 
                                                    class="btn btn-warning btn-sm"
                                                    onclick="return confirm('Tem certeza que deseja desativar este usuário?')">
                                                <i class="fas fa-ban"></i> Desativar
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="usuario_id" value="<?php echo $usuario['id']; ?>">
                                            <button type="submit" name="ativar_usuario" 
                                                    class="btn btn-success btn-sm">
                                                <i class="fas fa-check"></i> Ativar
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                    
                                    <?php if ($usuario['id'] != $_SESSION['usuario_id']): ?>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="usuario_id" value="<?php echo $usuario['id']; ?>">
                                            <button type="submit" name="excluir_usuario" 
                                                    class="btn btn-danger btn-sm"
                                                    onclick="return confirm('Tem certeza que deseja excluir este usuário? Esta ação não pode ser desfeita.')">
                                                <i class="fas fa-trash"></i> Excluir
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="9" style="text-align: center; padding: 20px;">
                                Nenhum usuário encontrado com os filtros aplicados.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Auto-hide messages
        const messages = document.querySelectorAll('.mensagem');
        messages.forEach(message => {
            setTimeout(() => {
                message.style.display = 'none';
            }, 5000);
        });
        
        // Confirmations for critical actions
        const deleteForms = document.querySelectorAll('form[action*="excluir_usuario"]');
        deleteForms.forEach(form => {
            form.addEventListener('submit', function(e) {
                if (!confirm('Tem certeza que deseja excluir este usuário? Esta ação não pode ser desfeita.')) {
                    e.preventDefault();
                }
            });
        });
    });
    </script>
</body>
</html>