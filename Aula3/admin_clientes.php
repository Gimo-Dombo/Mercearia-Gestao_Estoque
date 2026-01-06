<?php
// admin_clientes.php - Gestão de Clientes
session_start();
require_once 'db.php';

// Verificar autenticação e permissões
if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit();
}

$usuario_id = $_SESSION['usuario_id'];
$nivel_acesso = $_SESSION['nivel_acesso'] ?? '';

if (!in_array($nivel_acesso, ['admin', 'gerente', 'funcionario'])) {
    header("Location: acesso_negado.php");
    exit();
}

// Obter configurações
$config_result = $mysqli->query("SELECT nome_mercearia, moeda FROM configuracoes LIMIT 1");
$config = $config_result->fetch_assoc();
$nome_mercearia = $config['nome_mercearia'] ?? 'Mercearia Excelência';
$moeda = $config['moeda'] ?? 'MZN';

// Processar ações
$acao = $_GET['acao'] ?? '';
$cliente_id = $_GET['id'] ?? '';

if ($acao === 'excluir' && !empty($cliente_id) && in_array($nivel_acesso, ['admin', 'gerente'])) {
    // Verificar se o cliente tem vendas associadas
    $sql_check = "SELECT COUNT(*) as total FROM vendas WHERE cliente_id = ?";
    $stmt = $mysqli->prepare($sql_check);
    $stmt->bind_param("i", $cliente_id);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    
    if ($result['total'] > 0) {
        $_SESSION['error_message'] = "Não é possível excluir o cliente pois existem vendas associadas a ele.";
    } else {
        $sql = "UPDATE clientes SET ativo = 0 WHERE id = ?";
        $stmt = $mysqli->prepare($sql);
        $stmt->bind_param("i", $cliente_id);
        
        if ($stmt->execute()) {
            $_SESSION['success_message'] = "Cliente excluído com sucesso!";
        } else {
            $_SESSION['error_message'] = "Erro ao excluir cliente: " . $stmt->error;
        }
    }
    header("Location: admin_clientes.php");
    exit();
}

if ($acao === 'toggle_status' && !empty($cliente_id) && in_array($nivel_acesso, ['admin', 'gerente'])) {
    $sql = "UPDATE clientes SET ativo = NOT ativo WHERE id = ?";
    $stmt = $mysqli->prepare($sql);
    $stmt->bind_param("i", $cliente_id);
    
    if ($stmt->execute()) {
        $_SESSION['success_message'] = "Status do cliente alterado com sucesso!";
    } else {
        $_SESSION['error_message'] = "Erro ao alterar status: " . $stmt->error;
    }
    header("Location: admin_clientes.php");
    exit();
}

// Processar formulário de cadastro/edição
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'] ?? '';
    $nome = $_POST['nome'];
    $telefone = $_POST['telefone'] ?? '';
    $email = $_POST['email'] ?? '';
    $cpf = $_POST['cpf'] ?? '';
    $data_nascimento = $_POST['data_nascimento'] ?? '';
    $endereco = $_POST['endereco'] ?? '';
    $codido_postal = $_POST['codido_postal'] ?? '';
    $observacoes = $_POST['observacoes'] ?? '';
    $ativo = isset($_POST['ativo']) ? 1 : 0;
    
    // Verificar se CPF já existe (se for fornecido)
    if (!empty($cpf)) {
        $sql_check = "SELECT id FROM clientes WHERE cpf = ? AND id != ?";
        $stmt = $mysqli->prepare($sql_check);
        $stmt->bind_param("si", $cpf, $id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $error = "Já existe um cliente cadastrado com este CPF.";
        }
    }
    
    // Verificar se email já existe (se for fornecido)
    if (empty($error) && !empty($email)) {
        $sql_check = "SELECT id FROM clientes WHERE email = ? AND id != ?";
        $stmt = $mysqli->prepare($sql_check);
        $stmt->bind_param("si", $email, $id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $error = "Já existe um cliente cadastrado com este email.";
        }
    }
    
    if (empty($error)) {
        if (empty($id)) {
            // Novo cliente
            $sql = "INSERT INTO clientes (nome, telefone, email, cpf, data_nascimento, endereco, codido_postal, observacoes, ativo, data_cadastro) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
            $stmt = $mysqli->prepare($sql);
            $stmt->bind_param("ssssssssi", $nome, $telefone, $email, $cpf, $data_nascimento, $endereco, $codido_postal, $observacoes, $ativo);
        } else {
            // Editar cliente
            $sql = "UPDATE clientes SET nome = ?, telefone = ?, email = ?, cpf = ?, data_nascimento = ?, 
                    endereco = ?, codido_postal = ?, observacoes = ?, ativo = ? 
                    WHERE id = ?";
            $stmt = $mysqli->prepare($sql);
            $stmt->bind_param("ssssssssii", $nome, $telefone, $email, $cpf, $data_nascimento, $endereco, $codido_postal, $observacoes, $ativo, $id);
        }
        
        if ($stmt->execute()) {
            $_SESSION['success_message'] = empty($id) ? "Cliente cadastrado com sucesso!" : "Cliente atualizado com sucesso!";
            header("Location: admin_clientes.php");
            exit();
        } else {
            $error = "Erro ao salvar cliente: " . $stmt->error;
        }
    }
}

// Processar filtros
$filtro_nome = $_GET['filtro_nome'] ?? '';
$filtro_status = $_GET['filtro_status'] ?? 'todos';
$filtro_data_inicio = $_GET['filtro_data_inicio'] ?? '';
$filtro_data_fim = $_GET['filtro_data_fim'] ?? '';

// Obter clientes com filtros
$sql = "SELECT c.*, 
               (SELECT COUNT(*) FROM vendas WHERE cliente_id = c.id) as total_vendas,
               (SELECT SUM(valor_final) FROM vendas WHERE cliente_id = c.id AND status = 'concluida') as total_gasto
        FROM clientes c 
        WHERE 1=1";

$params = [];
$types = '';

if (!empty($filtro_nome)) {
    $sql .= " AND c.nome LIKE ?";
    $params[] = "%$filtro_nome%";
    $types .= 's';
}

if ($filtro_status !== 'todos') {
    $sql .= " AND c.ativo = ?";
    $params[] = ($filtro_status === 'ativos') ? 1 : 0;
    $types .= 'i';
}

if (!empty($filtro_data_inicio)) {
    $sql .= " AND DATE(c.data_cadastro) >= ?";
    $params[] = $filtro_data_inicio;
    $types .= 's';
}

if (!empty($filtro_data_fim)) {
    $sql .= " AND DATE(c.data_cadastro) <= ?";
    $params[] = $filtro_data_fim;
    $types .= 's';
}

$sql .= " ORDER BY c.nome";

$stmt = $mysqli->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$clientes = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Estatísticas
$sql_stats = "SELECT 
              COUNT(*) as total_clientes,
              SUM(ativo) as clientes_ativos,
              COUNT(*) - SUM(ativo) as clientes_inativos,
              (SELECT COUNT(DISTINCT cliente_id) FROM vendas WHERE cliente_id IS NOT NULL) as clientes_compraram
              FROM clientes";
$estatisticas = $mysqli->query($sql_stats)->fetch_assoc();

// Obter cliente para edição
$cliente_edicao = null;
if ($acao === 'editar' && !empty($cliente_id)) {
    $sql = "SELECT * FROM clientes WHERE id = ?";
    $stmt = $mysqli->prepare($sql);
    $stmt->bind_param("i", $cliente_id);
    $stmt->execute();
    $cliente_edicao = $stmt->get_result()->fetch_assoc();
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestão de Clientes - <?php echo $nome_mercearia; ?></title>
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
            --laranja: #ff9800;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background-color: #f8f9fa;
            color: var(--cinza-escuro);
        }
        
        .admin-container {
            display: flex;
            min-height: 100vh;
        }
        
        /* Sidebar */
        .sidebar {
            width: 250px;
            background: var(--azul-escuro);
            color: var(--branco);
            padding: 20px 0;
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
        }
        
        .sidebar-header {
            padding: 0 20px 20px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            text-align: center;
        }
        
        .sidebar-logo {
            font-size: 24px;
            font-weight: bold;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        
        .sidebar-user {
            text-align: center;
            margin-top: 10px;
        }
        
        .user-avatar {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: linear-gradient(45deg, var(--azul-principal), var(--laranja));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            font-size: 20px;
            margin: 0 auto 10px;
        }
        
        .sidebar-menu {
            list-style: none;
            padding: 20px 0;
            margin: 0;
        }
        
        .sidebar-menu li {
            margin: 5px 0;
        }
        
        .sidebar-menu a {
            color: var(--branco);
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 20px;
            transition: all 0.3s ease;
            border-left: 4px solid transparent;
        }
        
        .sidebar-menu a:hover, .sidebar-menu a.active {
            background: rgba(255,255,255,0.1);
            border-left-color: var(--azul-principal);
        }
        
        .sidebar-menu i {
            width: 20px;
            text-align: center;
        }
        
        /* Main Content */
        .main-content {
            flex: 1;
            padding: 20px;
            overflow-y: auto;
        }
        
        .admin-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 15px;
            border-bottom: 2px solid var(--cinza-claro);
        }
        
        .page-title {
            display: flex;
            align-items: center;
            gap: 10px;
            color: var(--azul-escuro);
        }
        
        .header-actions {
            display: flex;
            gap: 10px;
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
        
        .btn-primary:hover {
            background: var(--azul-escuro);
        }
        
        .btn-secondary {
            background: var(--cinza-claro);
            color: var(--cinza-escuro);
        }
        
        .btn-secondary:hover {
            background: #e9ecef;
        }
        
        .btn-success {
            background: var(--verde);
            color: white;
        }
        
        .btn-danger {
            background: var(--vermelho);
            color: white;
        }
        
        /* Filtros */
        .filtros {
            background: var(--branco);
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 30px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
        }
        
        .filtros-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
        }
        
        .form-group {
            margin-bottom: 15px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--azul-escuro);
        }
        
        .form-control {
            width: 100%;
            padding: 10px;
            border: 2px solid #e9ecef;
            border-radius: 6px;
            font-size: 14px;
        }
        
        /* Estatísticas */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: var(--branco);
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            text-align: center;
        }
        
        .stat-value {
            font-size: 24px;
            font-weight: bold;
            margin-bottom: 5px;
        }
        
        .stat-label {
            color: var(--cinza-escuro);
            font-size: 14px;
        }
        
        /* Formulário */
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
        
        textarea.form-control {
            min-height: 100px;
            resize: vertical;
        }
        
        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        /* Tabela */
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
        
        .table tr:hover {
            background: #fafbfc;
        }
        
        /* Badges */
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
        
        .valor-badge {
            font-weight: 600;
            color: var(--verde);
        }
        
        /* Alertas */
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
        
        .alert-info {
            background: #e3f2fd;
            color: #1565c0;
            border: 1px solid #90caf9;
        }
        
        /* Responsivo */
        @media (max-width: 768px) {
            .admin-container {
                flex-direction: column;
            }
            
            .sidebar {
                width: 100%;
                height: auto;
            }
            
            .filtros-grid, .stats-grid, .form-grid {
                grid-template-columns: 1fr;
            }
            
            .sidebar-menu {
                display: flex;
                overflow-x: auto;
                padding: 10px 0;
            }
            
            .sidebar-menu li {
                margin: 0 5px;
            }
            
            .sidebar-menu a {
                border-left: none;
                border-bottom: 3px solid transparent;
                padding: 10px 15px;
                white-space: nowrap;
            }
            
            .sidebar-menu a:hover, .sidebar-menu a.active {
                border-left-color: transparent;
                border-bottom-color: var(--azul-principal);
            }
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <div class="sidebar-logo">
                    <i class="fas fa-store"></i>
                    <span><?php echo $nome_mercearia; ?></span>
                </div>
                <div class="sidebar-user">
                    <div class="user-avatar">
                        <?php echo strtoupper(substr($_SESSION['usuario_nome'], 0, 1)); ?>
                    </div>
                    <div><?php echo $_SESSION['usuario_nome']; ?></div>
                    <small><?php echo ucfirst($nivel_acesso); ?></small>
                </div>
            </div>
            
            <ul class="sidebar-menu">
                <li><a href="admin.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                <li><a href="admin_vendas.php"><i class="fas fa-shopping-cart"></i> Vendas</a></li>
                <li><a href="admin_produtos.php"><i class="fas fa-box"></i> Produtos</a></li>
                <li><a href="admin_categorias.php"><i class="fas fa-tags"></i> Categorias</a></li>
                <li><a href="admin_fornecedores.php"><i class="fas fa-truck"></i> Fornecedores</a></li>
                <li><a href="admin_usuarios.php"><i class="fas fa-users"></i> Usuários</a></li>
                <li><a href="admin_clientes.php" class="active"><i class="fas fa-address-book"></i> Clientes</a></li>
                <li><a href="index.php" target="_blank"><i class="fas fa-store"></i> Loja Virtual</a></li>
                <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Sair</a></li>
            </ul>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <div class="admin-header">
                <h1 class="page-title"><i class="fas fa-address-book"></i> Gestão de Clientes</h1>
                <div class="header-actions">
                    <button onclick="window.location.href='admin_clientes.php?acao=novo'" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Novo Cliente
                    </button>
                </div>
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

            <!-- Filtros -->
            <div class="filtros">
                <form method="GET" class="filtros-grid">
                    <div class="form-group">
                        <label for="filtro_nome">Nome do Cliente</label>
                        <input type="text" id="filtro_nome" name="filtro_nome" class="form-control" 
                               value="<?php echo htmlspecialchars($filtro_nome); ?>" placeholder="Buscar por nome...">
                    </div>
                    
                    <div class="form-group">
                        <label for="filtro_status">Status</label>
                        <select id="filtro_status" name="filtro_status" class="form-control">
                            <option value="todos" <?php echo $filtro_status === 'todos' ? 'selected' : ''; ?>>Todos os Clientes</option>
                            <option value="ativos" <?php echo $filtro_status === 'ativos' ? 'selected' : ''; ?>>Ativos</option>
                            <option value="inativos" <?php echo $filtro_status === 'inativos' ? 'selected' : ''; ?>>Inativos</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="filtro_data_inicio">Data Cadastro (Início)</label>
                        <input type="date" id="filtro_data_inicio" name="filtro_data_inicio" class="form-control" 
                               value="<?php echo $filtro_data_inicio; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="filtro_data_fim">Data Cadastro (Fim)</label>
                        <input type="date" id="filtro_data_fim" name="filtro_data_fim" class="form-control" 
                               value="<?php echo $filtro_data_fim; ?>">
                    </div>
                    
                    <div class="form-group" style="grid-column: 1 / -1; display: flex; gap: 10px; align-items: flex-end;">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-filter"></i> Aplicar Filtros
                        </button>
                        <a href="admin_clientes.php" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Limpar Filtros
                        </a>
                    </div>
                </form>
            </div>

            <!-- Estatísticas -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-value"><?php echo $estatisticas['total_clientes']; ?></div>
                    <div class="stat-label">Total de Clientes</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-value"><?php echo $estatisticas['clientes_ativos']; ?></div>
                    <div class="stat-label">Clientes Ativos</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-value"><?php echo $estatisticas['clientes_inativos']; ?></div>
                    <div class="stat-label">Clientes Inativos</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-value"><?php echo $estatisticas['clientes_compraram']; ?></div>
                    <div class="stat-label">Já Realizaram Compras</div>
                </div>
            </div>

            <!-- Formulário de Cliente (aparece apenas quando editar/novo) -->
            <?php if ($acao === 'editar' || $acao === 'novo'): ?>
                <div class="form-container">
                    <h2><?php echo empty($cliente_edicao) ? 'Cadastrar Novo Cliente' : 'Editar Cliente'; ?></h2>
                    
                    <form method="POST">
                        <?php if (!empty($cliente_edicao)): ?>
                            <input type="hidden" name="id" value="<?php echo $cliente_edicao['id']; ?>">
                        <?php endif; ?>
                        
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="nome">Nome Completo *</label>
                                <input type="text" id="nome" name="nome" class="form-control" 
                                       value="<?php echo $cliente_edicao['nome'] ?? ''; ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="telefone">Telefone</label>
                                <input type="tel" id="telefone" name="telefone" class="form-control" 
                                       value="<?php echo $cliente_edicao['telefone'] ?? ''; ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="email">Email</label>
                                <input type="email" id="email" name="email" class="form-control" 
                                       value="<?php echo $cliente_edicao['email'] ?? ''; ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="cpf">CPF</label>
                                <input type="text" id="cpf" name="cpf" class="form-control" 
                                       value="<?php echo $cliente_edicao['cpf'] ?? ''; ?>" 
                                       placeholder="000.000.000-00">
                            </div>
                            
                            <div class="form-group">
                                <label for="data_nascimento">Data de Nascimento</label>
                                <input type="date" id="data_nascimento" name="data_nascimento" class="form-control" 
                                       value="<?php echo $cliente_edicao['data_nascimento'] ?? ''; ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="codido_postal">Código Postal</label>
                                <input type="text" id="codido_postal" name="codido_postal" class="form-control" 
                                       value="<?php echo $cliente_edicao['codido_postal'] ?? ''; ?>">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="endereco">Endereço Completo</label>
                            <textarea id="endereco" name="endereco" class="form-control" 
                                      placeholder="Rua, número, bairro, cidade..."><?php echo $cliente_edicao['endereco'] ?? ''; ?></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label for="observacoes">Observações</label>
                            <textarea id="observacoes" name="observacoes" class="form-control"><?php echo $cliente_edicao['observacoes'] ?? ''; ?></textarea>
                        </div>
                        
                        <?php if (in_array($nivel_acesso, ['admin', 'gerente'])): ?>
                            <div class="form-group">
                                <div class="checkbox-group">
                                    <input type="checkbox" id="ativo" name="ativo" value="1" 
                                           <?php echo (empty($cliente_edicao) || $cliente_edicao['ativo']) ? 'checked' : ''; ?>>
                                    <label for="ativo">Cliente Ativo</label>
                                </div>
                            </div>
                        <?php endif; ?>
                        
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> <?php echo empty($cliente_edicao) ? 'Cadastrar' : 'Atualizar'; ?> Cliente
                        </button>
                        
                        <a href="admin_clientes.php" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Cancelar
                        </a>
                    </form>
                </div>
            <?php endif; ?>

            <!-- Lista de Clientes -->
            <div class="table-container">
                <div class="table-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                    <h2>Clientes Cadastrados</h2>
                    <span><?php echo count($clientes); ?> cliente(s) encontrado(s)</span>
                </div>
                
                <?php if (count($clientes) > 0): ?>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Nome</th>
                                <th>Contato</th>
                                <th>CPF</th>
                                <th>Vendas</th>
                                <th>Total Gasto</th>
                                <th>Status</th>
                                <th>Cadastro</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($clientes as $cliente): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($cliente['nome']); ?></td>
                                    <td>
                                        <div><?php echo htmlspecialchars($cliente['telefone'] ?? '-'); ?></div>
                                        <div style="font-size: 12px; color: #666;"><?php echo htmlspecialchars($cliente['email'] ?? ''); ?></div>
                                    </td>
                                    <td><?php echo htmlspecialchars($cliente['cpf'] ?? '-'); ?></td>
                                    <td><?php echo $cliente['total_vendas']; ?></td>
                                    <td class="valor-badge">
                                        <?php echo number_format($cliente['total_gasto'] ?? 0, 2, ',', '.'); ?> <?php echo $moeda; ?>
                                    </td>
                                    <td>
                                        <span class="status-badge status-<?php echo $cliente['ativo'] ? 'active' : 'inactive'; ?>">
                                            <?php echo $cliente['ativo'] ? 'Ativo' : 'Inativo'; ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('d/m/Y', strtotime($cliente['data_cadastro'])); ?></td>
                                    <td>
                                        <div style="display: flex; gap: 5px;">
                                            <a href="admin_clientes.php?acao=editar&id=<?php echo $cliente['id']; ?>" class="btn btn-primary" style="padding: 5px 10px; font-size: 12px;">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <?php if (in_array($nivel_acesso, ['admin', 'gerente'])): ?>
                                                <a href="admin_clientes.php?acao=toggle_status&id=<?php echo $cliente['id']; ?>" class="btn btn-secondary" style="padding: 5px 10px; font-size: 12px;">
                                                    <i class="fas fa-power-off"></i>
                                                </a>
                                                <a href="admin_clientes.php?acao=excluir&id=<?php echo $cliente['id']; ?>" 
                                                   class="btn btn-danger" style="padding: 5px 10px; font-size: 12px;"
                                                   onclick="return confirm('Tem certeza que deseja excluir este cliente?')">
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
                        <i class="fas fa-address-book" style="font-size: 3rem; color: #6c757d; margin-bottom: 20px;"></i>
                        <h3 style="color: var(--azul-escuro); margin-bottom: 10px;">Nenhum cliente encontrado</h3>
                        <p style="color: var(--cinza-escuro);">
                            <?php echo (empty($filtro_nome) && $filtro_status === 'todos') ? 
                                'Cadastre o primeiro cliente usando o botão "Novo Cliente".' : 
                                'Tente ajustar os filtros de busca.'; ?>
                        </p>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <script>
    // Script para melhorar a experiência do usuário
    document.addEventListener('DOMContentLoaded', function() {
        // Máscara para CPF
        const cpfInput = document.getElementById('cpf');
        if (cpfInput) {
            cpfInput.addEventListener('input', function(e) {
                let value = e.target.value.replace(/\D/g, '');
                if (value.length > 11) value = value.slice(0, 11);
                
                if (value.length > 9) {
                    value = value.replace(/(\d{3})(\d{3})(\d{3})(\d{2})/, '$1.$2.$3-$4');
                } else if (value.length > 6) {
                    value = value.replace(/(\d{3})(\d{3})(\d+)/, '$1.$2.$3');
                } else if (value.length > 3) {
                    value = value.replace(/(\d{3})(\d+)/, '$1.$2');
                }
                
                e.target.value = value;
            });
        }
        
        // Máscara para telefone
        const telefoneInput = document.getElementById('telefone');
        if (telefoneInput) {
            telefoneInput.addEventListener('input', function(e) {
                let value = e.target.value.replace(/\D/g, '');
                if (value.length > 11) value = value.slice(0, 11);
                
                if (value.length > 10) {
                    value = value.replace(/(\d{2})(\d{5})(\d{4})/, '($1) $2-$3');
                } else if (value.length > 6) {
                    value = value.replace(/(\d{2})(\d{4})(\d+)/, '($1) $2-$3');
                } else if (value.length > 2) {
                    value = value.replace(/(\d{2})(\d+)/, '($1) $2');
                } else if (value.length > 0) {
                    value = value.replace(/(\d+)/, '($1');
                }
                
                e.target.value = value;
            });
        }
        
        // Validação de datas nos filtros
        const dataInicio = document.getElementById('filtro_data_inicio');
        const dataFim = document.getElementById('filtro_data_fim');
        
        if (dataInicio) {
            dataInicio.addEventListener('change', function() {
                if (dataFim && this.value && dataFim.value && this.value > dataFim.value) {
                    alert('Data de início não pode ser maior que data de fim!');
                    this.value = '';
                }
            });
        }
        
        if (dataFim) {
            dataFim.addEventListener('change', function() {
                if (dataInicio && this.value && dataInicio.value && this.value < dataInicio.value) {
                    alert('Data de fim não pode ser menor que data de início!');
                    this.value = '';
                }
            });
        }
    });
    </script>
</body>
</html>
