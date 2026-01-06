<?php
session_start();
include '../../Conexao-e-Acesso-Seguranca/conexao.php';

// Verificação de autenticação mais robusta
if (!isset($_SESSION['usuario_id']) || empty($_SESSION['usuario_id'])) {
    header("Location: ./../../../login.html?error=not_logged_in");
    exit;
}

$uid = (int)$_SESSION['usuario_id'];
$sql = "SELECT id, nome, email, cargo, foto_perfil, ultimo_login, nivel_acesso FROM usuarios WHERE id = ?";
$stmt = $mysqli->prepare($sql);

if (!$stmt) {
    error_log("Erro ao preparar consulta: " . $mysqli->error);
    header("Location: ./../../../login.html?error=db_error");
    exit;
}

$stmt->bind_param("i", $uid);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

if (!$user) {
    session_destroy();
    header("Location: ./../../../login.html?error=invalid_user");
    exit;
}

// Proteção CSRF melhorada
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Atualiza último acesso com prepared statement
$update_stmt = $mysqli->prepare("UPDATE usuarios SET ultimo_login = NOW() WHERE id = ?");
$update_stmt->bind_param("i", $uid);
$update_stmt->execute();
$update_stmt->close();

// Verifica permissões
$isAdmin = in_array($user['nivel_acesso'], ['gerente', 'patrao', 'admin', 'administrador']);

// CRUD do Cardápio
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verificação CSRF reforçada
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $_SESSION['mensagem'] = ['tipo' => 'erro', 'texto' => 'Token de segurança inválido ou expirado!'];
        header("Location: gerenciar.php");
        exit;
    }

    // Adicionar Produto
    if (isset($_POST['adicionar'])) {
        $requiredFields = ['nome', 'descricao', 'categoria_id', 'preco', 'tipo_cardapio'];
        $missingFields = [];
        
        foreach ($requiredFields as $field) {
            if (empty($_POST[$field])) {
                $missingFields[] = $field;
            }
        }
        
        if (!empty($missingFields)) {
            $_SESSION['mensagem'] = ['tipo' => 'erro', 'texto' => 'Campos obrigatórios faltando: ' . implode(', ', $missingFields)];
            header("Location: gerenciar.php");
            exit;
        }

        // Validação e sanitização de dados
        $nome = $mysqli->real_escape_string(trim($_POST['nome']));
        $descricao = $mysqli->real_escape_string(trim($_POST['descricao']));
        $categoria = $mysqli->real_escape_string($_POST['categoria'] ?? '');
        $preco = (float)$_POST['preco'];
        $custo = (float)($_POST['custo'] ?? 0);
        $estoque = (int)($_POST['quantidade_estoque'] ?? 0);
        $categoria_id = (int)$_POST['categoria_id'];
        $tempo_preparo = max(1, (int)($_POST['tempo_preparo'] ?? 15)); // Mínimo 1 minuto
        $tipo_cardapio = in_array($_POST['tipo_cardapio'], ['bar', 'dia']) ? $_POST['tipo_cardapio'] : 'dia';
        $destaque = isset($_POST['destaque']) ? 1 : 0;
        $disponivel = isset($_POST['disponivel']) ? 1 : 0;
        $preco_promocional = !empty($_POST['preco_promocional']) && is_numeric($_POST['preco_promocional']) ? 
                            (float)$_POST['preco_promocional'] : null;

        // Validação adicional
        if ($preco <= 0) {
            $_SESSION['mensagem'] = ['tipo' => 'erro', 'texto' => 'O preço deve ser maior que zero'];
            header("Location: gerenciar.php");
            exit;
        }

        if ($preco_promocional !== null && $preco_promocional >= $preco) {
            $_SESSION['mensagem'] = ['tipo' => 'erro', 'texto' => 'O preço promocional deve ser menor que o preço normal'];
            header("Location: gerenciar.php");
            exit;
        }

        $tabela = ($tipo_cardapio === 'bar') ? 'cardapio_bar' : 'cardapio_dia';

        // Processamento de upload de imagem
        $foto_nome = null;
        if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
            $extensao = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
            $extensoes_permitidas = ['jpg', 'jpeg', 'png', 'gif'];
            
            if (in_array($extensao, $extensoes_permitidas)) {
                $foto_nome = uniqid('item_') . '.' . $extensao;
                $destino = '../../uploads/' . $foto_nome;
                
                if (!move_uploaded_file($_FILES['foto']['tmp_name'], $destino)) {
                    $foto_nome = null; // Se falhar o upload, continua sem foto
                }
            }
        }

        // Inserir produto com prepared statement
        $sql = "INSERT INTO $tabela (
                    nome, descricao, categoria, preco, custo, categoria_id, 
                    data_registro, tempo_preparo, ativo, destaque, disponivel,
                    preco_promocional, foto
                ) VALUES (
                    ?, ?, ?, ?, ?, ?, NOW(), ?, 1, ?, ?, ?, ?
                )";

        $stmt = $mysqli->prepare($sql);
        if (!$stmt) {
            error_log("Erro ao preparar inserção: " . $mysqli->error);
            $_SESSION['mensagem'] = ['tipo' => 'erro', 'texto' => 'Erro ao preparar consulta'];
            header("Location: gerenciar.php");
            exit;
        }

        $stmt->bind_param("ssddiiiiids", $nome, $descricao, $categoria, $preco, $custo, 
                          $categoria_id, $tempo_preparo, $destaque, $disponivel, $preco_promocional, $foto_nome);

        if ($stmt->execute()) {
            $_SESSION['mensagem'] = ['tipo' => 'sucesso', 'texto' => 'Item adicionado com sucesso!'];
            
            // Registrar atividade
            $acao = "Adicionou item ao cardápio ($tipo_cardapio): $nome";
            $log_stmt = $mysqli->prepare("INSERT INTO logs_atividade (funcionario_id, nome_funcionario, acao, setor, data_hora) 
                                        VALUES (?, ?, ?, 'Cardápio', NOW())");
            $log_stmt->bind_param("iss", $uid, $user['nome'], $acao);
            $log_stmt->execute();
            $log_stmt->close();
        } else {
            $_SESSION['mensagem'] = ['tipo' => 'erro', 'texto' => 'Erro ao adicionar item: ' . $stmt->error];
        }
        $stmt->close();
    }

    // Editar Produto
    if (isset($_POST['editar'])) {
        $id = (int)$_POST['id'];
        $tipo_cardapio = in_array($_POST['tipo_cardapio'], ['bar', 'dia']) ? $_POST['tipo_cardapio'] : 'dia';
        
        // Validação de dados
        $nome = $mysqli->real_escape_string(trim($_POST['nome']));
        $descricao = $mysqli->real_escape_string(trim($_POST['descricao']));
        $categoria = $mysqli->real_escape_string($_POST['categoria'] ?? '');
        $preco = (float)$_POST['preco'];
        $custo = (float)($_POST['custo'] ?? 0);
        $tempo_preparo = max(1, (int)($_POST['tempo_preparo'] ?? 15));
        $destaque = isset($_POST['destaque']) ? 1 : 0;
        $disponivel = isset($_POST['disponivel']) ? 1 : 0;
        $preco_promocional = !empty($_POST['preco_promocional']) && is_numeric($_POST['preco_promocional']) ? 
                            (float)$_POST['preco_promocional'] : null;

        if ($preco <= 0) {
            $_SESSION['mensagem'] = ['tipo' => 'erro', 'texto' => 'O preço deve ser maior que zero'];
            header("Location: gerenciar.php");
            exit;
        }

        $tabela = ($tipo_cardapio === 'bar') ? 'cardapio_bar' : 'cardapio_dia';

        // Processamento de upload de nova imagem
        $foto_nome = null;
        if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
            $extensao = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
            $extensoes_permitidas = ['jpg', 'jpeg', 'png', 'gif'];
            
            if (in_array($extensao, $extensoes_permitidas)) {
                $foto_nome = uniqid('item_') . '.' . $extensao;
                $destino = '../../uploads/' . $foto_nome;
                
                if (move_uploaded_file($_FILES['foto']['tmp_name'], $destino)) {
                    // Remove a foto antiga se existir
                    $sql_foto = "SELECT foto FROM $tabela WHERE id = ?";
                    $stmt_foto = $mysqli->prepare($sql_foto);
                    $stmt_foto->bind_param("i", $id);
                    $stmt_foto->execute();
                    $result_foto = $stmt_foto->get_result();
                    
                    if ($foto_antiga = $result_foto->fetch_assoc()['foto']) {
                        @unlink('../../uploads/' . $foto_antiga);
                    }
                    $stmt_foto->close();
                } else {
                    $foto_nome = null;
                }
            }
        }

        // Atualiza com ou sem foto
        if ($foto_nome) {
            $sql = "UPDATE $tabela SET 
                    nome=?, descricao=?, categoria=?, preco=?, custo=?, tempo_preparo=?,
                    destaque=?, disponivel=?, preco_promocional=?, foto=?
                    WHERE id=?";
        } else {
            $sql = "UPDATE $tabela SET 
                    nome=?, descricao=?, categoria=?, preco=?, custo=?, tempo_preparo=?,
                    destaque=?, disponivel=?, preco_promocional=?
                    WHERE id=?";
        }

        $stmt = $mysqli->prepare($sql);
        if (!$stmt) {
            error_log("Erro ao preparar atualização: " . $mysqli->error);
            $_SESSION['mensagem'] = ['tipo' => 'erro', 'texto' => 'Erro ao preparar consulta'];
            header("Location: gerenciar.php");
            exit;
        }

        if ($foto_nome) {
            $stmt->bind_param("sssddiiidsi", $nome, $descricao, $categoria, $preco, $custo, 
                             $tempo_preparo, $destaque, $disponivel, $preco_promocional, $foto_nome, $id);
        } else {
            $stmt->bind_param("sssddiiidi", $nome, $descricao, $categoria, $preco, $custo, 
                             $tempo_preparo, $destaque, $disponivel, $preco_promocional, $id);
        }

        if ($stmt->execute()) {
            $_SESSION['mensagem'] = ['tipo' => 'sucesso', 'texto' => 'Item atualizado com sucesso!'];
            
            // Registrar atividade
            $acao = "Atualizou item do cardápio ($tipo_cardapio): $nome";
            $log_stmt = $mysqli->prepare("INSERT INTO logs_atividade (funcionario_id, nome_funcionario, acao, setor, data_hora) 
                                        VALUES (?, ?, ?, 'Cardápio', NOW())");
            $log_stmt->bind_param("iss", $uid, $user['nome'], $acao);
            $log_stmt->execute();
            $log_stmt->close();
        } else {
            $_SESSION['mensagem'] = ['tipo' => 'erro', 'texto' => 'Erro ao atualizar item: ' . $stmt->error];
        }
        $stmt->close();
    }

    // Excluir Produto
    if (isset($_POST['excluir'])) {
        $id = (int)$_POST['id'];
        $tipo_cardapio = in_array($_POST['tipo_cardapio'], ['bar', 'dia']) ? $_POST['tipo_cardapio'] : 'dia';
        $tabela = ($tipo_cardapio === 'bar') ? 'cardapio_bar' : 'cardapio_dia';
        
        // Primeiro obtemos os dados do item para registrar no log e remover a foto
        $sql_nome = "SELECT nome, foto FROM $tabela WHERE id = ?";
        $stmt_nome = $mysqli->prepare($sql_nome);
        $stmt_nome->bind_param("i", $id);
        $stmt_nome->execute();
        $result = $stmt_nome->get_result();
        $item = $result->fetch_assoc();
        $stmt_nome->close();
        
        if ($item) {
            // Remove a foto se existir
            if (!empty($item['foto'])) {
                @unlink('../../uploads/' . $item['foto']);
            }
            
            $stmt = $mysqli->prepare("DELETE FROM $tabela WHERE id = ?");
            $stmt->bind_param("i", $id);

            if ($stmt->execute()) {
                $_SESSION['mensagem'] = ['tipo' => 'sucesso', 'texto' => 'Item excluído com sucesso!'];
                
                // Registrar atividade
                $acao = "Removeu item do cardápio ($tipo_cardapio): {$item['nome']}";
                $log_stmt = $mysqli->prepare("INSERT INTO logs_atividade (funcionario_id, nome_funcionario, acao, setor, data_hora) 
                                            VALUES (?, ?, ?, 'Cardápio', NOW())");
                $log_stmt->bind_param("iss", $uid, $user['nome'], $acao);
                $log_stmt->execute();
                $log_stmt->close();
            } else {
                $_SESSION['mensagem'] = ['tipo' => 'erro', 'texto' => 'Erro ao excluir item: ' . $stmt->error];
            }
            $stmt->close();
        } else {
            $_SESSION['mensagem'] = ['tipo' => 'erro', 'texto' => 'Item não encontrado para exclusão'];
        }
    }
    
    // Regenera o token CSRF e redireciona
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    header("Location: gerenciar.php");
    exit;
}        

// Estatísticas do Cardápio 
$estatisticas = [
    'alertas' => 0,
    'pedidos_hoje' => 0,
    'novos_clientes' => 0
];  

// Obtém estatísticas do banco de dados com tratamento de erros
if ($result = $mysqli->query("SELECT COUNT(*) as total FROM pedidos WHERE DATE(data_pedido) = CURDATE()")) {
    $estatisticas['pedidos_hoje'] = $result->fetch_assoc()['total'];
    $result->free();
}   

if ($result = $mysqli->query("SELECT COUNT(*) as total FROM clientes WHERE DATE(data_cadastro) = CURDATE()")) {
    $estatisticas['novos_clientes'] = $result->fetch_assoc()['total'];
    $result->free();
}   

// Obtém o nome da empresa e a versão do sistema    
$configs = ['nome_restaurante' => 'Sistema', 'versao_sistema' => '1.0.0'];
if ($result = $mysqli->query("SELECT nome_restaurante, versao_sistema FROM configuracoes LIMIT 1")) {
    if ($data = $result->fetch_assoc()) {
        $configs = $data;
    }
    $result->free();
}   

// Listar produtos dos dois cardápios
$cardapio_dia = $mysqli->query("SELECT *, 'dia' as tipo_cardapio FROM cardapio_dia WHERE ativo = 1 ORDER BY categoria, nome");
$cardapio_bar = $mysqli->query("SELECT *, 'bar' as tipo_cardapio FROM cardapio_bar WHERE ativo = 1 ORDER BY categoria, nome");

// Listar categorias para o formulário
$categorias = $mysqli->query("SELECT id, nome FROM categorias ORDER BY nome");
?>

<!DOCTYPE html>
<html lang="pt-BR" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Gerenciamento de Cardápio">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <meta name="csrf-token" content="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

    <title>Gerenciar Cardápio | <?= htmlspecialchars($configs['nome_restaurante']) ?></title>

    <!-- Fontes Google -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- CSS Principal do Admin -->
    <link rel="stylesheet" href="../../css/admin5bb.css?v=<?= htmlspecialchars($configs['versao_sistema']) ?>">
    <link rel="stylesheet" href="../../../CSS/admin5bb.css">

    <!-- Estilo personalizado com tema azul e branco -->
    <style>
        /* ... (mantido o mesmo CSS do original) ... */

 :root {
            --primary-color: #1a73e8;
            --primary-light: #4285f4;
            --primary-dark: #0d47a1;
            --secondary-color: #f8f9fa;
            --text-color: #202124;
            --text-light: #5f6368;
            --border-color: #dadce0;
            --success-color: #34a853;
            --warning-color: #fbbc05;
            --danger-color: #ea4335;
            --info-color: #4285f4;
            --bg-color: #ffffff;
            --sidebar-bg: #1a73e8;
            --sidebar-text: #ffffff;
            --sidebar-hover: #0d47a1;
        }

        body, html {
            font-family: 'Poppins', Arial, sans-serif;
            background: var(--bg-color);
            color: var(--text-color);
            margin: 0;
            padding: 0;
        }

        .admin-container {
            display: flex;
            min-height: 100vh;
        }

        .admin-sidebar {
            background: var(--sidebar-bg);
            color: var(--sidebar-text);
            width: 260px;
            min-width: 220px;
            transition: width 0.2s;
        }

        .admin-main {
            flex: 1;
            background: var(--bg-color);
            padding: 2rem 2.5rem;
        }

        .admin-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: var(--bg-color);
            padding: 1.2rem 0;
            border-bottom: 1px solid var(--border-color);
        }

        .cardapio-table table {
            width: 100%;
            border-collapse: collapse;
            background: var(--bg-color);
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .cardapio-table th, .cardapio-table td {
            padding: 0.85rem 1rem;
            text-align: left;
            border-bottom: 1px solid var(--border-color);
        }

        .cardapio-table th {
            background: #f3f4f6;
            font-weight: 600;
            color: var(--text-color);
        }

        .btn-primary {
            background: var(--primary-color);
            color: white;
            border: none;
            border-radius: 4px;
            padding: 0.6em 1.2em;
            font-size: 1em;
            cursor: pointer;
            transition: background 0.2s;
        }

        .btn-primary:hover {
            background: var(--primary-dark);
        }

        .btn-secondary {
            background: #e5e7eb;
            color: var(--text-color);
            border: none;
            border-radius: 4px;
            padding: 0.6em 1.2em;
            font-size: 1em;
            cursor: pointer;
            transition: background 0.2s;
        }

        .btn-secondary:hover {
            background: #d1d5db;
        }

        .btn-editar, .btn-excluir {
            background: none;
            border: none;
            cursor: pointer;
            font-size: 1.1em;
            margin-right: 0.5em;
        }

        .btn-editar {
            color: var(--primary-color);
        }

        .btn-excluir {
            color: var(--danger-color);
        }

        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0; top: 0; right: 0; bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            align-items: center;
            justify-content: center;
        }

        .modal-content {
            background: var(--bg-color);
            border-radius: 8px;
            padding: 2rem;
            max-width: 600px;
            margin: auto;
            position: relative;
            box-shadow: 0 8px 32px rgba(0,0,0,0.1);
        }

        .close-modal {
            position: absolute;
            right: 1.2rem;
            top: 1.2rem;
            font-size: 1.3em;
            color: var(--text-color);
            cursor: pointer;
        }

        .form-group label {
            font-weight: 500;
            margin-bottom: 0.3em;
            display: block;
            color: var(--text-color);
        }

        .form-group input, .form-group textarea, .form-group select {
            width: 100%;
            padding: 0.5em 0.8em;
            border: 1px solid var(--border-color);
            border-radius: 4px;
            font-size: 1em;
            margin-bottom: 1em;
            background: var(--bg-color);
            color: var(--text-color);
        }

        .form-row {
            display: flex;
            gap: 1.2em;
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
            font-size: 1em;
        }

        .alert-sucesso, .alert-success {
            background: #e6f4ea;
            color: #34a853;
            border-left: 4px solid #34a853;
        }

        .alert-erro, .alert-error {
            background: #fce8e6;
            color: #d93025;
            border-left: 4px solid #d93025;
        }

        .alert-dismissible .close-alert {
            background: none;
            border: none;
            float: right;
            font-size: 1.1em;
            color: inherit;
            cursor: pointer;
        }

        .badge {
            display: inline-block;
            padding: 0.25em 0.4em;
            font-size: 75%;
            font-weight: 700;
            line-height: 1;
            text-align: center;
            white-space: nowrap;
            vertical-align: baseline;
            border-radius: 0.25rem;
        }

        .badge-primary {
            color: #fff;
            background-color: var(--primary-color);
        }

        .badge-success {
            color: #fff;
            background-color: var(--success-color);
        }

        .badge-warning {
            color: #212529;
            background-color: var(--warning-color);
        }

        .badge-danger {
            color: #fff;
            background-color: var(--danger-color);
        }

        .cardapio-tabs {
            display: flex;
            margin-bottom: 1.5rem;
            border-bottom: 1px solid var(--border-color);
        }

        .cardapio-tab {
            padding: 0.75rem 1.5rem;
            cursor: pointer;
            border-bottom: 3px solid transparent;
            font-weight: 500;
        }

        .cardapio-tab.active {
            border-bottom-color: var(--primary-color);
            color: var(--primary-color);
        }

        .cardapio-section {
            background: var(--bg-color);
            border-radius: 8px;
            box-shadow: 0 1px 2px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
            overflow: hidden;
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem 1.5rem;
            border-bottom: 1px solid var(--border-color);
        }

        .section-header h2 {
            margin: 0;
            font-size: 1.25rem;
            color: var(--text-color);
        }

        .status-badge {
            display: inline-block;
            padding: 0.25em 0.4em;
            font-size: 75%;
            font-weight: 700;
            line-height: 1;
            text-align: center;
            white-space: nowrap;
            vertical-align: baseline;
            border-radius: 0.25rem;
        }

        .status-ativo {
            color: #fff;
            background-color: var(--success-color);
        }

        .status-inativo {
            color: #fff;
            background-color: var(--danger-color);
        }

        .status-destaque {
            color: #212529;
            background-color: var(--warning-color);
        }

        .checkbox-container {
            display: flex;
            align-items: center;
            margin-bottom: 1em;
        }

        .checkbox-container input[type="checkbox"] {
            margin-right: 0.5em;
        }

        .preco-promocional {
            color: var(--danger-color);
            text-decoration: line-through;
            margin-right: 0.5em;
        }

        .preco-atual {
            font-weight: bold;
            color: var(--success-color);
        }

        @media (max-width: 900px) {
            .admin-main {
                padding: 1rem;
            }
            .modal-content {
                padding: 1.2rem;
                width: 90%;
            }
            .form-row {
                flex-direction: column;
                gap: 0;
            }
        }

    </style>   
</head>
<body class="admin-dashboard">
    <!-- Loading overlay -->
    <div id="loading-overlay">
        <div class="spinner"></div>
    </div>
    
    <div class="admin-container">
        <!-- Sidebar -->
        <aside class="admin-sidebar" id="admin-sidebar">
            <!-- ... (mantido o mesmo sidebar do original) ... -->
        </aside>
        
        <main class="admin-main">
            <header class="admin-header">
                <!-- ... (mantido o mesmo header do original) ... -->
            </header>

            <?php if (isset($_SESSION['mensagem'])): ?>
                <div class="alert alert-<?= htmlspecialchars($_SESSION['mensagem']['tipo']) ?> alert-dismissible">
                    <?= htmlspecialchars($_SESSION['mensagem']['texto']) ?>
                    <button type="button" class="close-alert" aria-label="Fechar">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <?php unset($_SESSION['mensagem']); ?>
            <?php endif; ?>

            <div class="cardapio-grid">
                <div class="cardapio-tabs">
                    <div class="cardapio-tab active" data-tab="dia">Cardápio do Dia</div>
                    <div class="cardapio-tab" data-tab="bar">Cardápio do Bar</div>
                </div>
                
                <section class="cardapio-section" id="cardapio-dia">
                    <!-- ... (mantida a mesma estrutura de tabela do original) ... -->

                     <div class="section-header">
                        <h2><i class="fas fa-utensils"></i> Cardápio do Dia</h2>
                        <button class="btn-primary" id="abrir-modal-dia">
                            <i class="fas fa-plus"></i> Adicionar Item
                        </button>
                    </div>
                    
                    <div class="cardapio-table">
                        <table>
                            <thead>
                                <tr>
                                    <th>Nome</th>
                                    <th>Descrição</th>
                                    <th>Categoria</th>
                                    <th>Preço</th>
                                    <th>Tempo Prep.</th>
                                    <th>Status</th>
                                    <th>Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($item = $cardapio_dia->fetch_assoc()): ?>
                                <tr>
                                    <td><?= htmlspecialchars($item['nome']) ?></td>
                                    <td><?= htmlspecialchars($item['descricao']) ?></td>
                                    <td><?= htmlspecialchars($item['categoria']) ?></td>
                                    <td>
                                        <?php if ($item['preco_promocional']): ?>
                                            <span class="preco-promocional">MZN <?= number_format($item['preco'], 2, ',', '.') ?></span>
                                            <span class="preco-atual">MZN <?= number_format($item['preco_promocional'], 2, ',', '.') ?></span>
                                        <?php else: ?>
                                            MZN <?= number_format($item['preco'], 2, ',', '.') ?>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= $item['tempo_preparo'] ?> min</td>
                                    <td>
                                        <?php if ($item['destaque']): ?>
                                            <span class="status-badge status-destaque">Destaque</span>
                                        <?php endif; ?>
                                        <?php if ($item['disponivel']): ?>
                                            <span class="status-badge status-ativo">Disponível</span>
                                        <?php else: ?>
                                            <span class="status-badge status-inativo">Indisponível</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <button class="btn-editar" data-id="<?= $item['id'] ?>" data-tipo="dia">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <?php if ($isAdmin): ?>
                                        <button class="btn-excluir" data-id="<?= $item['id'] ?>" data-tipo="dia">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </section>

                </section>
                
                <section class="cardapio-section" id="cardapio-bar" style="display: none;">
                    <!-- ... (mantida a mesma estrutura de tabela do original) ... -->

                     <div class="section-header">
                        <h2><i class="fas fa-glass-cheers"></i> Cardápio do Bar</h2>
                        <button class="btn-primary" id="abrir-modal-bar">
                            <i class="fas fa-plus"></i> Adicionar Item
                        </button>
                    </div>
                    
                    <div class="cardapio-table">
                        <table>
                            <thead>
                                <tr>
                                    <th>Nome</th>
                                    <th>Descrição</th>
                                    <th>Categoria</th>
                                    <th>Preço</th>
                                    <th>Tempo Prep.</th>
                                    <th>Status</th>
                                    <th>Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($item = $cardapio_bar->fetch_assoc()): ?>
                                <tr>
                                    <td><?= htmlspecialchars($item['nome']) ?></td>
                                    <td><?= htmlspecialchars($item['descricao']) ?></td>
                                    <td><?= htmlspecialchars($item['categoria']) ?></td>
                                    <td>
                                        <?php if ($item['preco_promocional']): ?>
                                            <span class="preco-promocional">MZN <?= number_format($item['preco'], 2, ',', '.') ?></span>
                                            <span class="preco-atual">MZN <?= number_format($item['preco_promocional'], 2, ',', '.') ?></span>
                                        <?php else: ?>
                                            MZN <?= number_format($item['preco'], 2, ',', '.') ?>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= $item['tempo_preparo'] ?> min</td>
                                    <td>
                                        <?php if ($item['destaque']): ?>
                                            <span class="status-badge status-destaque">Destaque</span>
                                        <?php endif; ?>
                                        <?php if ($item['disponivel']): ?>
                                            <span class="status-badge status-ativo">Disponível</span>
                                        <?php else: ?>
                                            <span class="status-badge status-inativo">Indisponível</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <button class="btn-editar" data-id="<?= $item['id'] ?>" data-tipo="bar">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <?php if ($isAdmin): ?>
                                        <button class="btn-excluir" data-id="<?= $item['id'] ?>" data-tipo="bar">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </section>

                </section>
            </div>
            
            <!-- Modal para Adicionar/Editar Item -->
            <div class="modal" id="modal-cardapio"> 
                <div class="modal-content">
                    <span class="close-modal" id="close-modal">&times;</span>
                    <h2 id="modal-title">Adicionar Item ao Cardápio</h2>
                    <form id="form-cardapio" method="post" enctype="multipart/form-data" class="ajax-form">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                        <input type="hidden" name="id" id="item-id">
                        <input type="hidden" name="tipo_cardapio" id="tipo-cardapio">

                        <div class="form-group">
                            <label for="nome">Nome do Item</label>
                            <input type="text" name="nome" id="nome" required>  
                        </div>
                        
                        <div class="form-group">
                            <label for="descricao">Descrição</label>
                            <textarea name="descricao" id="descricao" rows="3"></textarea>  
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="categoria">Categoria</label>
                                <select name="categoria_id" id="categoria" required>
                                    <option value="">Selecione uma categoria</option>
                                    <?php while ($categoria = $categorias->fetch_assoc()): ?>
                                        <option value="<?= (int)$categoria['id'] ?>"><?= htmlspecialchars($categoria['nome']) ?></option>
                                    <?php endwhile; ?>
                                </select>   
                            </div>
                            
                            <div class="form-group">
                                <label for="preco">Preço</label>
                                <input type="number" name="preco" id="preco" step="0.01" min="0" required>      
                            </div>
                            
                            <div class="form-group">
                                <label for="preco_promocional">Preço Promocional (opcional)</label>
                                <input type="number" name="preco_promocional" id="preco_promocional" step="0.01" min="0">       
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="tempo_preparo">Tempo de Preparo (minutos)</label>
                                <input type="number" name="tempo_preparo" id="tempo_preparo" min="1" required>  
                            </div>
                            
                            <div class="form-group">
                                <label for="foto">Foto do Item (opcional)</label>
                                <input type="file" name="foto" id="foto" accept="image/*">      
                            </div>
                        </div>  
                        
                        <div class="form-group checkbox-container">
                            <input type="checkbox" name="disponivel" id="disponivel" checked>
                            <label for="disponivel">Disponível</label>
                        </div>
                        
                        <div class="form-group checkbox-container">
                            <input type="checkbox" name="destaque" id="destaque">
                            <label for="destaque">Destaque</label>
                        </div>
                        
                        <div class="form-actions">  
                            <button type="submit" class="btn-primary" id="btn-salvar">Salvar</button>
                            <button type="button" class="btn-secondary" id="btn-cancelar">Cancelar</button>     
                        </div>
                    </form>     
                </div>
            </div>  
        </main>
    </div>  
    
    <script src="/assets/js/jquery.min.js"></script>
    <script src="/assets/js/popper.min.js"></script>    
    <script src="/assets/js/bootstrap.min.js"></script>
    <script src="/assets/js/fontawesome.min.js"></script>   
    <script src="/assets/js/admin.js"></script>
    <script src="/assets/js/cardapio.js"></script>  
    
    <script>
        // Função para carregar notificações    
        function loadNotifications() {
            $.ajax({
                url: '/php/API/notificacoes/listar.php',
                method: 'GET',
                dataType: 'json',
                success: function(data) {
                    $('#notification-count').text(data.count);
                    $('#notifications-list').empty();
                    
                    if (data.notifications.length > 0) {
                        data.notifications.forEach(function(notification) {
                            $('#notifications-list').append(`
                                <div class="notification-item ${notification.lida ? '' : 'unread'}">
                                    <p>${escapeHtml(notification.mensagem)}</p>
                                    <span class="timestamp">${new Date(notification.data).toLocaleString()}</span>
                                </div>
                            `);
                        });
                    } else {
                        $('#notifications-list').html('<p>Nenhuma notificação.</p>');
                    }
                },
                error: function(xhr, status, error) {
                    console.error('Erro ao carregar notificações:', error);
                    $('#notifications-list').html('<p>Erro ao carregar notificações.</p>');
                }
            });
        }
        
        // Função para escapar HTML (prevenção XSS)
        function escapeHtml(text) {
            return text.replace(/&/g, "&amp;")
                      .replace(/</g, "&lt;")
                      .replace(/>/g, "&gt;")
                      .replace(/"/g, "&quot;")
                      .replace(/'/g, "&#039;");
        }
        
        // Função para exibir o modal de cardápio   
        function showModal(tipo) {
            $('#modal-cardapio').show();
            $('#modal-title').text(tipo === 'dia' ? 'Adicionar Item ao Cardápio do Dia' : 'Adicionar Item ao Cardápio do Bar');
            $('#tipo-cardapio').val(tipo);
            $('#item-id').val('');
            $('#form-cardapio')[0].reset();
            $('#foto').val('');
            $('.item-foto').remove();
        }
        
        // Evento de clique para abrir o modal do cardápio do dia   
        $('#abrir-modal-dia').on('click', function() {
            showModal('dia');
        });
        
        // Evento de clique para abrir o modal do cardápio do bar   
        $('#abrir-modal-bar').on('click', function() {
            showModal('bar');
        });
        
        // Evento de clique para editar um item do cardápio 
        $(document).on('click', '.btn-editar', function() {
            const id = $(this).data('id');
            const tipo = $(this).data('tipo');
            
            $.ajax({
                url: '/php/API/cardapio/obter_item.php',
                method: 'POST',
                data: { 
                    id: id, 
                    tipo: tipo, 
                    csrf_token: '<?= $_SESSION['csrf_token'] ?>' 
                },
                dataType: 'json',
                success: function(item) {
                    if (!item) {
                        alert('Item não encontrado.');
                        return;
                    }
                    
                    $('#modal-title').text(`Editar Item do Cardápio ${tipo === 'dia' ? 'do Dia' : 'do Bar'}`);
                    $('#item-id').val(item.id);
                    $('#tipo-cardapio').val(tipo);
                    $('#nome').val(item.nome);
                    $('#descricao').val(item.descricao);
                    $('#categoria').val(item.categoria_id);
                    $('#preco').val(item.preco);
                    $('#preco_promocional').val(item.preco_promocional || '');
                    $('#tempo_preparo').val(item.tempo_preparo);
                    $('#disponivel').prop('checked', item.disponivel == 1);
                    $('#destaque').prop('checked', item.destaque == 1);
                    
                    if (item.foto) {
                        $('#foto').after(`
                            <div class="current-photo">
                                <img src="/uploads/${escapeHtml(item.foto)}" alt="Foto atual" class="item-foto" style="max-width: 100px; margin-top: 10px;">
                                <p class="photo-info">Foto atual</p>
                            </div>
                        `);
                    }
                    
                    showModal(tipo);
                },
                error: function(xhr, status, error) {
                    console.error('Erro ao carregar item:', error);
                    alert('Erro ao carregar os dados do item.');
                }
            });
        });
        
        // Evento de clique para excluir um item do cardápio    
        $(document).on('click', '.btn-excluir', function() {
            const id = $(this).data('id');
            const tipo = $(this).data('tipo');
            
            if (confirm('Tem certeza que deseja excluir este item? Esta ação não pode ser desfeita.')) {
                $.ajax({
                    url: '/php/API/cardapio/excluir_item.php',
                    method: 'POST',
                    data: { 
                        id: id, 
                        tipo: tipo, 
                        csrf_token: '<?= $_SESSION['csrf_token'] ?>' 
                    },
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            alert('Item excluído com sucesso.');
                            location.reload();
                        } else {
                            alert('Erro ao excluir o item: ' + (response.message || 'Erro desconhecido'));
                        }
                    },
                    error: function(xhr, status, error) {
                        console.error('Erro ao excluir item:', error);
                        alert('Erro ao excluir o item.');
                    }
                });
            }
        });
        
        // Evento de envio do formulário de cardápio    
        $('#form-cardapio').on('submit', function(e) {
            e.preventDefault();
            
            // Validação do lado do cliente
            if (!$('#nome').val().trim()) {
                alert('O nome do item é obrigatório.');
                return;
            }
            
            if (!$('#preco').val() || parseFloat($('#preco').val()) <= 0) {
                alert('O preço deve ser maior que zero.');
                return;
            }
            
            if ($('#preco_promocional').val() && parseFloat($('#preco_promocional').val()) >= parseFloat($('#preco').val())) {
                alert('O preço promocional deve ser menor que o preço normal.');
                return;
            }
            
            const formData = new FormData(this);
            formData.append('csrf_token', '<?= $_SESSION['csrf_token'] ?>');
            
            // Determina se é uma adição ou edição
            const action = $('#item-id').val() ? 'editar' : 'adicionar';
            formData.append(action, '1');
            
            $.ajax({
                url: '/php/API/cardapio/salvar_item.php',
                method: 'POST',
                data: formData,
                contentType: false,
                processData: false,
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        alert(response.message || 'Item salvo com sucesso.');
                        $('#modal-cardapio').hide();
                        location.reload();
                    } else {
                        alert(response.message || 'Erro ao salvar o item.');
                    }
                },
                error: function(xhr, status, error) {
                    console.error('Erro ao salvar item:', error);
                    alert('Erro ao salvar o item. Verifique o console para mais detalhes.');
                }
            });
        });
        
        // Evento de clique para fechar o modal 
        $('#close-modal').on('click', function() {
            $('#modal-cardapio').hide();
        });
        
        // Evento de clique para cancelar no modal
        $('#btn-cancelar').on('click', function() { 
            $('#modal-cardapio').hide();
        });
        
        // Alternar entre abas de cardápio
        $('.cardapio-tab').on('click', function() {
            const tab = $(this).data('tab');
            
            $('.cardapio-tab').removeClass('active');
            $(this).addClass('active');
            
            $('.cardapio-section').hide();
            $(`#cardapio-${tab}`).show();
        });
        
        // Inicialização
        $(document).ready(function() {
            // Carrega notificações ao iniciar
            loadNotifications();
            
            // Configura atualização periódica de notificações
            setInterval(loadNotifications, 30000); // Atualiza a cada 30 segundos
            
            // Configura o menu de notificações
            $('#notifications-bell').on('click', function(e) {
                e.stopPropagation();
                $('#notifications-dropdown').toggle();
            });
            
            $(document).on('click', function() {
                $('#notifications-dropdown').hide();
            });
            
            // Impede que cliques no dropdown fechem ele
            $('#notifications-dropdown').on('click', function(e) {
                e.stopPropagation();
            });
            
            // Configura o tema claro/escuro
            $('.theme-toggle').on('click', function() {
                $('body').toggleClass('dark-theme');
                $(this).find('i').toggleClass('fa-moon fa-sun');
                
                // Salva preferência no localStorage
                const isDark = $('body').hasClass('dark-theme');
                localStorage.setItem('darkTheme', isDark);
            });
            
            // Aplica tema salvo
            if (localStorage.getItem('darkTheme') === 'true') {
                $('body').addClass('dark-theme');
                $('.theme-toggle i').toggleClass('fa-moon fa-sun');
            }
            
            // Esconde o loading após carregar
            $('#loading-overlay').fadeOut(300);
        });
    </script>
</body>
</html>

<?php
// Finaliza a conexão com o banco de dados
$mysqli->close();
?>