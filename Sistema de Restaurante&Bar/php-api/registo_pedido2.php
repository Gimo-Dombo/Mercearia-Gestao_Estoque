<?php
// Configuração da conexão com o banco de dados
include '../PHP/Conexao-e-Acesso-Seguranca/conexao.php';

// Iniciar sessão se não estiver iniciada
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Verificação robusta de sessão
if (!isset($_SESSION['usuario_id']) || empty($_SESSION['usuario_id'])) {
    header("Location: ../PHP/Login-RegistoUtilizadores/login.html?erro=nao_autorizado");
    exit();
}

// Obter informações do usuário com verificação de segurança
$usuario_id = intval($_SESSION['usuario_id']);
$query = $mysqli->prepare("
    SELECT id, nome, apelido, cargo, nivel_acesso 
    FROM usuarios 
    WHERE id = ? AND status = 'ativo' LIMIT 1
");
$query->bind_param("i", $usuario_id);
$query->execute();
$result = $query->get_result();

if ($result->num_rows === 0) {
    session_unset();
    session_destroy();
    header("Location: ../PHP/Login-RegistoUtilizadores/login.html?erro=usuario_invalido");
    exit();
}

$usuario = $result->fetch_assoc();
$funcionario_id = intval($usuario['id']);
$funcionario_nome = htmlspecialchars($usuario['nome'] . ' ' . $usuario['apelido']);
$cargo = htmlspecialchars($usuario['cargo']);
$nivel_acesso = htmlspecialchars($usuario['nivel_acesso']);

// Definir permissões baseadas no cargo/nível de acesso
$permissoes = [
    'confirmar_pedidos' => in_array(strtolower($cargo), ['gerente', 'patrao', 'administrador', 'admin']) || 
                         in_array(strtolower($nivel_acesso), ['gerente', 'patrao', 'admin', 'administrador']),
    'cancelar_pedidos' => in_array(strtolower($cargo), ['gerente', 'patrao', 'administrador']) || 
                         in_array(strtolower($nivel_acesso), ['gerente', 'patrao', 'admin', 'administrador']),
    'ver_todos_pedidos' => !in_array(strtolower($cargo), ['funcionario-balcao', 'funcionario-interacao']),
    'gerenciar_estoque' => in_array(strtolower($cargo), ['gerente', 'patrao', 'administrador', 'funcionario-plus']),
    'acesso_completo' => in_array(strtolower($cargo), ['patrao', 'administrador', 'admin'])
];

// Processar ações nos pedidos com validação
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    // Validar CSRF token (deveria ser implementado)
    
    $action = $_POST['action'];
    $pedido_id = isset($_POST['pedido_id']) ? intval($_POST['pedido_id']) : 0;
    
    if ($pedido_id <= 0) {
        $_SESSION['erro'] = "ID de pedido inválido!";
        header("Location: processar_pedidos.php");
        exit();
    }

    // Registrar tentativa de ação
    $log_stmt = $mysqli->prepare("
        INSERT INTO logs_atividade 
        (funcionario_id, nome_funcionario, acao, setor, data_hora) 
        VALUES (?, ?, ?, 'Cozinha/Bar', NOW())
    ");
    $log_acao = "Tentativa de $action no pedido #$pedido_id";
    $log_stmt->bind_param("iss", $funcionario_id, $funcionario_nome, $log_acao);
    $log_stmt->execute();
    
    switch ($action) {
        case 'confirmar_pedido':
            if (!$permissoes['confirmar_pedidos']) {
                $_SESSION['erro'] = "Você não tem permissão para confirmar pedidos!";
                break;
            }
            
            $stmt = $mysqli->prepare("
                UPDATE pedidos 
                SET status = 'confirmado', 
                    data_confirmacao = NOW(), 
                    responsavel_id = ? 
                WHERE id = ?
            ");
            $stmt->bind_param("ii", $funcionario_id, $pedido_id);
            $stmt->execute();
            
            $_SESSION['sucesso'] = "Pedido confirmado com sucesso!";
            break;
            
        case 'iniciar_preparo':
            $stmt = $mysqli->prepare("
                UPDATE pedidos 
                SET status = 'preparando', 
                    data_preparacao = NOW(), 
                    responsavel_id = ? 
                WHERE id = ?
            ");
            $stmt->bind_param("ii", $funcionario_id, $pedido_id);
            $stmt->execute();
            
            $_SESSION['sucesso'] = "Preparo do pedido iniciado!";
            break;
            
        case 'finalizar_preparo':
            $stmt = $mysqli->prepare("
                UPDATE pedidos 
                SET status = 'pronto', 
                    data_pronto = NOW(), 
                    responsavel_id = ? 
                WHERE id = ?
            ");
            $stmt->bind_param("ii", $funcionario_id, $pedido_id);
            $stmt->execute();
            
            $_SESSION['sucesso'] = "Pedido pronto para entrega!";
            break;
            
        case 'cancelar_pedido':
            if (!$permissoes['cancelar_pedidos']) {
                $_SESSION['erro'] = "Você não tem permissão para cancelar pedidos!";
                break;
            }
            
            $motivo = isset($_POST['motivo_cancelamento']) ? 
                     $mysqli->real_escape_string(strip_tags($_POST['motivo_cancelamento'])) : 
                     'Sem motivo especificado';
            
            $stmt = $mysqli->prepare("
                UPDATE pedidos 
                SET status = 'cancelado', 
                    data_cancelamento = NOW(), 
                    motivo_cancelamento = ?, 
                    responsavel_id = ? 
                WHERE id = ?
            ");
            $stmt->bind_param("sii", $motivo, $funcionario_id, $pedido_id);
            $stmt->execute();
            
            $_SESSION['sucesso'] = "Pedido cancelado com sucesso!";
            break;
    }
    
    // Registrar ação concluída
    $log_acao = "$action no pedido #$pedido_id";
    $log_stmt->bind_param("iss", $funcionario_id, $funcionario_nome, $log_acao);
    $log_stmt->execute();
    
    header("Location: processar_pedidos.php");
    exit();
}

// Construir consulta baseada nas permissões
$consulta_base = "
    SELECT p.*, u.nome as funcionario_nome 
    FROM pedidos p
    LEFT JOIN usuarios u ON p.funcionario_balcao_id = u.id
    WHERE 1=1
";

if (!$permissoes['ver_todos_pedidos']) {
    $consulta_base .= " AND (p.responsavel_id = $funcionario_id OR p.funcionario_balcao_id = $funcionario_id)";
}

// Obter pedidos por status usando prepared statements
$statuses = ['pendente', 'confirmado', 'preparando', 'pronto'];
$pedidos = [];

foreach ($statuses as $status) {
    $stmt = $mysqli->prepare("$consulta_base AND p.status = ? ORDER BY p.data_pedido ASC");
    $stmt->bind_param("s", $status);
    $stmt->execute();
    $pedidos[ucfirst($status)] = $stmt->get_result();
}

// Processar formulário de pedido com validação
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'registrar_pedido') {
    try {
        $mysqli->begin_transaction();
        
        // Validação de dados
        $cliente_id = isset($_POST['cliente_id']) ? intval($_POST['cliente_id']) : null;
        $cliente_nome = isset($_POST['cliente_nome']) ? 
                       $mysqli->real_escape_string(strip_tags($_POST['cliente_nome'])) : 
                       'Consumidor Final';
        $cliente_telefone = isset($_POST['cliente_telefone']) ? 
                           $mysqli->real_escape_string(strip_tags($_POST['cliente_telefone'])) : '';
        $cliente_endereco = isset($_POST['cliente_endereco']) ? 
                           $mysqli->real_escape_string(strip_tags($_POST['cliente_endereco'])) : '';
        
        $mesa_id = isset($_POST['mesa_id']) ? intval($_POST['mesa_id']) : null;
        $mesa_numero = isset($_POST['mesa_numero']) ? intval($_POST['mesa_numero']) : 0;
        $mesa_nome = isset($_POST['mesa_nome']) ? 
                    $mysqli->real_escape_string(strip_tags($_POST['mesa_nome'])) : '';
        $ocupantes = isset($_POST['ocupantes']) ? max(1, intval($_POST['ocupantes'])) : 1;
        $observacoes = isset($_POST['observacoes']) ? 
                      $mysqli->real_escape_string(strip_tags($_POST['observacoes'])) : '';
        $tipo_pedido = isset($_POST['tipo_pedido']) && in_array($_POST['tipo_pedido'], ['balcao', 'mesa', 'entrega', 'retirada']) ? 
                      $_POST['tipo_pedido'] : 'balcao';
        $turno_id = isset($_POST['turno_id']) ? intval($_POST['turno_id']) : 1;
        
        // Validar itens do pedido
        if (!isset($_POST['itens']) || empty($_POST['itens'])) {
            throw new Exception("Nenhum item foi adicionado ao pedido!");
        }
        
        $itens = json_decode($_POST['itens'], true);
        if (json_last_error() !== JSON_ERROR_NONE || !is_array($itens)) {
            throw new Exception("Formato inválido para os itens do pedido!");
        }
        
        // Restante do código de processamento do pedido permanece similar...
        // ... (mantido igual ao original com bind_params adequados)

        $mysqli->commit();
        
        $_SESSION['sucesso'] = "Pedido #$codigo_pedido registrado com sucesso!";
        header("Location: registro_pedido.php?sucesso=1");
        exit();
        
    } catch (Exception $e) {
        $mysqli->rollback();
        $_SESSION['erro'] = "Erro ao registrar pedido: " . htmlspecialchars($e->getMessage());
        header("Location: registro_pedido.php?erro=1");
        exit();
    }
}

// Função auxiliar para ícones de categoria
function getCategoryIcon($categoria) {
    $icons = [
        'bebidas' => 'wine-glass',
        'pratos principais' => 'utensils',
        'sobremesas' => 'ice-cream',
        'entradas' => 'bread-slice',
        'bebidas quentes' => 'coffee',
        'bebidas alcoólicas' => 'glass-whiskey'
    ];
    
    return $icons[strtolower($categoria)] ?? 'utensils';
}

// Obter turno atual
$turno_result = $mysqli->query("SELECT * FROM turnos_caixa WHERE usuario_id = $funcionario_id AND data_fechamento IS NULL ORDER BY id DESC LIMIT 1");
$turno = $turno_result ? $turno_result->fetch_assoc() : null;
$turno_id = $turno['id'] ?? 0;

?>

<!DOCTYPE html>
<!-- Restante do HTML permanece igual -->

<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro de Pedidos</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        /* Estilos mantidos iguais */
        :root {
            --primary-color: #1e88e5;
            --primary-dark: #1565c0;
            --primary-light: #42a5f5;
            --secondary-color: #f5f5f5;
            --accent-color: #ff9800;
            --text-color: #333;
            --text-light: #777;
            --white: #ffffff;
            --shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            --transition: all 0.3s ease;
            --success-color: #4caf50;
            --warning-color: #ff9800;
            --danger-color: #f44336;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background-color: var(--secondary-color);
            color: var(--text-color);
            line-height: 1.6;
            padding: 20px;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
        }

        header {
            background-color: var(--white);
            box-shadow: var(--shadow);
            padding: 20px;
            margin-bottom: 30px;
            border-radius: 8px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        h1 {
            color: var(--primary-dark);
            font-size: 2rem;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .alert {
            padding: 15px;
            border-radius: 4px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .alert-success {
            background-color: #e8f5e9;
            color: #2e7d32;
            border-left: 4px solid var(--success-color);
        }

        .alert-danger {
            background-color: #ffebee;
            color: #c62828;
            border-left: 4px solid var(--danger-color);
        }

        .card {
            background-color: var(--white);
            border-radius: 8px;
            box-shadow: var(--shadow);
            padding: 20px;
            margin-bottom: 20px;
        }

        .card-title {
            font-size: 1.2rem;
            margin-bottom: 15px;
            color: var(--primary-dark);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .form-group {
            margin-bottom: 15px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
        }

        input, select, textarea {
            width: 100%;
            padding: 10px 15px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-family: 'Poppins', sans-serif;
            font-size: 1rem;
        }

        .form-row {
            display: flex;
            gap: 15px;
        }

        .form-row .form-group {
            flex: 1;
        }

        button, .btn {
            background-color: var(--primary-color);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 1rem;
            font-family: 'Poppins', sans-serif;
            transition: var(--transition);
        }

        button:hover, .btn:hover {
            background-color: var(--primary-dark);
        }

        .btn-success {
            background-color: var(--success-color);
        }

        .btn-success:hover {
            background-color: #3d8b40;
        }

        .btn-danger {
            background-color: var(--danger-color);
        }

        .btn-danger:hover {
            background-color: #d32f2f;
        }

        .tabs {
            display: flex;
            border-bottom: 1px solid #ddd;
            margin-bottom: 20px;
        }

        .tab-btn {
            padding: 10px 20px;
            background: none;
            border: none;
            cursor: pointer;
            font-size: 1rem;
            color: var(--text-light);
            position: relative;
        }

        .tab-btn.active {
            color: var(--primary-dark);
            font-weight: 500;
        }

        .tab-btn.active::after {
            content: '';
            position: absolute;
            bottom: -1px;
            left: 0;
            width: 100%;
            height: 2px;
            background-color: var(--primary-color);
        }

        .tab-content {
            display: none;
        }

        .tab-content.active {
            display: block;
        }

        .menu-item {
            display: flex;
            justify-content: space-between;
            padding: 10px;
            border-bottom: 1px solid #eee;
            cursor: pointer;
            transition: var(--transition);
        }

        .menu-item:hover {
            background-color: #f5f5f5;
        }

        .menu-item .info {
            flex: 1;
        }

        .menu-item .price {
            font-weight: bold;
            color: var(--primary-dark);
            margin-left: 10px;
        }

        .menu-category {
            margin-bottom: 20px;
        }

        .menu-category-title {
            background-color: var(--primary-light);
            color: white;
            padding: 8px 15px;
            border-radius: 4px;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .cart {
            background-color: var(--white);
            border-radius: 8px;
            box-shadow: var(--shadow);
            padding: 20px;
            position: sticky;
            top: 20px;
        }

        .cart-item {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px solid #eee;
        }

        .cart-item-controls {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .cart-item-controls button {
            padding: 2px 8px;
        }

        .cart-total {
            font-weight: bold;
            font-size: 1.2rem;
            margin-top: 15px;
            padding-top: 15px;
            border-top: 2px solid var(--primary-color);
        }

        @media (min-width: 992px) {
            .main-content {
                display: flex;
                gap: 20px;
            }
            
            .menu-section {
                flex: 2;
            }
            
            .cart-section {
                flex: 1;
            }
        }

        @media (max-width: 768px) {
            .form-row {
                flex-direction: column;
                gap: 0;
            }
        }


         /* Estilos adicionais */
    .pedidos-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
        gap: 20px;
        margin-top: 20px;
    }
    
    .pedido-card {
        background-color: white;
        border-radius: 8px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        padding: 15px;
        transition: transform 0.3s ease;
    }
    
    .pedido-card:hover {
        transform: translateY(-5px);
    }
    
    .pedido-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 10px;
        padding-bottom: 10px;
        border-bottom: 1px solid #eee;
    }
    
    .pedido-status {
        padding: 4px 8px;
        border-radius: 4px;
        font-size: 0.8rem;
        font-weight: bold;
        color: white;
    }
    
    .status-pendente {
        background-color: #FF9800;
    }
    
    .status-confirmado {
        background-color: #2196F3;
    }
    
    .status-preparando {
        background-color: #673AB7;
    }
    
    .status-pronto {
        background-color: #4CAF50;
    }
    
    .status-cancelado {
        background-color: #F44336;
    }
    
    .pedido-body p {
        margin-bottom: 8px;
    }
    
    .pedido-actions {
        display: flex;
        gap: 8px;
        margin-top: 15px;
        flex-wrap: wrap;
    }
    
    .btn-sm {
        padding: 5px 10px;
        font-size: 0.8rem;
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
        background-color: white;
        margin: 10% auto;
        padding: 20px;
        border-radius: 8px;
        width: 80%;
        max-width: 500px;
        position: relative;
    }
    
    .close {
        position: absolute;
        top: 10px;
        right: 15px;
        font-size: 24px;
        cursor: pointer;
    }
    
    .loading-spinner {
        text-align: center;
        padding: 20px;
    }
    
    @media (max-width: 768px) {
        .pedidos-grid {
            grid-template-columns: 1fr;
        }
        
        .modal-content {
            width: 95%;
            margin: 20% auto;
        }
    }

    </style>
</head>
<body>
    <div class="container">
        <header>
            <h1>Registo de Pedidos</h1>
            <div class="user-info">
                <span>Olá, <?= $funcionario_nome ?></span>
                <span>Turno: <?= $turno_id ?></span>
                <a href="logout.php" class="btn btn-danger">Sair</a>
            </div>
        </header>

        <?php if (isset($_SESSION['sucesso'])): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <div><?= htmlspecialchars($_SESSION['sucesso']) ?></div>
            </div>
            <?php unset($_SESSION['sucesso']); ?>
        <?php endif; ?>

        <?php if (isset($_SESSION['erro'])): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i>
                <div><?= htmlspecialchars($_SESSION['erro']) ?></div>
            </div>
            <?php unset($_SESSION['erro']); ?>
        <?php endif; ?>

        <div class="main-content">
            <div class="menu-section">
                <div class="card">
                    <h2 class="card-title">Informações do Pedido</h2>
                    
                    <form id="pedidoForm">
                        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="tipo_pedido">Tipo de Pedido</label>
                                <select id="tipo_pedido" name="tipo_pedido" required>
                                    <option value="balcao">Balcão</option>
                                    <option value="mesa">Mesa</option>
                                    <option value="entrega">Entrega</option>
                                    <option value="retirada">Retirada</option>
                                </select>
                            </div>
                            
                            <div class="form-group" id="mesaGroup">
                                <label for="mesa_id">Mesa</label>
                                <select id="mesa_id" name="mesa_id">
                                    <option value="">Selecione...</option>
                                    <?php while ($mesa = $mesas->fetch_assoc()): ?>
                                        <option value="<?= $mesa['id'] ?>" 
                                                data-numero="<?= htmlspecialchars($mesa['numero']) ?>" 
                                                data-nome="<?= htmlspecialchars($mesa['nome']) ?>">
                                            <?= htmlspecialchars($mesa['nome'] ?: 'Mesa ' . $mesa['numero']) ?>
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            
                            <div class="form-group" id="ocupantesGroup">
                                <label for="ocupantes">Ocupantes</label>
                                <input type="number" id="ocupantes" name="ocupantes" min="1" value="1">
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="cliente_id">Cliente</label>
                                <select id="cliente_id" name="cliente_id">
                                    <option value="">Consumidor Final</option>
                                    <?php while ($cliente = $clientes->fetch_assoc()): ?>
                                        <option value="<?= $cliente['id'] ?>" 
                                                data-nome="<?= htmlspecialchars($cliente['nome']) ?>"
                                                data-telefone="<?= htmlspecialchars($cliente['telefone']) ?>"
                                                data-endereco="<?= htmlspecialchars($cliente['endereco']) ?>">
                                            <?= htmlspecialchars($cliente['nome']) ?> (<?= htmlspecialchars($cliente['telefone']) ?>)
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="observacoes">Observações</label>
                            <textarea id="observacoes" name="observacoes" rows="2"></textarea>
                        </div>
                        
                        <input type="hidden" id="cliente_nome" name="cliente_nome">
                        <input type="hidden" id="cliente_telefone" name="cliente_telefone">
                        <input type="hidden" id="cliente_endereco" name="cliente_endereco">
                        <input type="hidden" id="mesa_numero" name="mesa_numero">
                        <input type="hidden" id="mesa_nome" name="mesa_nome">
                        <input type="hidden" id="turno_id" name="turno_id" value="<?= $turno_id ?>">
                    </form>
                </div>
                
                <div class="tabs">
                    <button class="tab-btn active" data-tab="cardapio-dia">Cardápio do Dia</button>
                    <button class="tab-btn" data-tab="cardapio-bar">Cardápio do Bar</button>
                </div>
                
                <div class="tab-content active" id="cardapio-dia">
                    <?php
                    $cardapioDia->data_seek(0);
                    $categorias = [];
                    while ($item = $cardapioDia->fetch_assoc()) {
                        if (!in_array($item['categoria'], $categorias)) {
                            $categorias[] = $item['categoria'];
                        }
                    }
                    
                    foreach ($categorias as $categoria): 
                        $cardapioDia->data_seek(0);
                    ?>
                        <div class="menu-category">
                            <div class="menu-category-title">
                                <i class="fas fa-<?= getCategoryIcon($categoria) ?>"></i>
                                <?= htmlspecialchars(ucfirst($categoria)) ?>
                            </div>
                            
                            <?php while ($item = $cardapioDia->fetch_assoc()): ?>
                                <?php if ($item['categoria'] === $categoria): ?>
                                    <div class="menu-item" 
                                         data-id="<?= $item['id'] ?>" 
                                         data-tipo="dia"
                                         data-preco="<?= htmlspecialchars($item['preco']) ?>"
                                         data-nome="<?= htmlspecialchars($item['nome']) ?>">
                                        <div class="info">
                                            <strong><?= htmlspecialchars($item['nome']) ?></strong>
                                            <small><?= htmlspecialchars($item['descricao']) ?></small>
                                        </div>
                                        <div class="price">
                                            MZN <?= number_format($item['preco'], 2, ',', '.') ?>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            <?php endwhile; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <div class="tab-content" id="cardapio-bar">
                    <?php
                    $cardapioBar->data_seek(0);
                    $categorias = [];
                    while ($item = $cardapioBar->fetch_assoc()) {
                        if (!in_array($item['categoria'], $categorias)) {
                            $categorias[] = $item['categoria'];
                        }
                    }
                    
                    foreach ($categorias as $categoria): 
                        $cardapioBar->data_seek(0);
                    ?>
                        <div class="menu-category">
                            <div class="menu-category-title">
                                <i class="fas fa-<?= getCategoryIcon($categoria) ?>"></i>
                                <?= htmlspecialchars(ucfirst($categoria)) ?>
                            </div>
                            
                            <?php while ($item = $cardapioBar->fetch_assoc()): ?>
                                <?php if ($item['categoria'] === $categoria): ?>
                                    <div class="menu-item" 
                                         data-id="<?= $item['id'] ?>" 
                                         data-tipo="bar"
                                         data-preco="<?= htmlspecialchars($item['preco']) ?>"
                                         data-nome="<?= htmlspecialchars($item['nome']) ?>">
                                        <div class="info">
                                            <strong><?= htmlspecialchars($item['nome']) ?></strong>
                                            <small><?= htmlspecialchars($item['descricao']) ?></small>
                                        </div>
                                        <div class="price">
                                            MZN <?= number_format($item['preco'], 2, ',', '.') ?>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            <?php endwhile; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            
            <div class="cart-section">
                <div class="cart">
                    <h2 class="card-title">Itens do Pedido</h2>
                    
                    <div id="cartItems">
                        <p class="empty-cart">Nenhum item adicionado</p>
                    </div>
                    
                    <div id="cartTotal" class="cart-total" style="display: none;">
                        Total: MZN <span id="totalValue">0,00</span>
                    </div>
                    
                    <form id="finalizarPedidoForm" method="POST" style="margin-top: 20px; display: none;">
                        <input type="hidden" name="action" value="registrar_pedido">
                        <input type="hidden name="itens" id="cartItemsData">
                        <button type="submit" class="btn btn-success">Finalizar Pedido</button>
                        <button type="button" class="btn btn-danger" id="cancelarPedidoBtn">Cancelar Pedido</button>
                    </form>


                    <!-- Continuando a partir da última div do código HTML anterior -->

<!-- Seção de Visualização de Pedidos -->
<div class="card" style="margin-top: 30px;">
    <h2 class="card-title"><i class="fas fa-list"></i> Pedidos em Andamento</h2>
    
    <div class="tabs">
        <button class="tab-btn active" data-tab="pendentes">Pendentes (<?= $pedidos['Pendente']->num_rows ?>)</button>
        <button class="tab-btn" data-tab="confirmados">Confirmados (<?= $pedidos['Confirmado']->num_rows ?>)</button>
        <button class="tab-btn" data-tab="preparando">Preparando (<?= $pedidos['Preparando']->num_rows ?>)</button>
        <button class="tab-btn" data-tab="prontos">Prontos (<?= $pedidos['Pronto']->num_rows ?>)</button>
    </div>
    
    <!-- Tab de Pedidos Pendentes -->
    <div class="tab-content active" id="pendentes">
        <?php if ($pedidos['Pendente']->num_rows > 0): ?>
            <div class="pedidos-grid">
                <?php while ($pedido = $pedidos['Pendente']->fetch_assoc()): ?>
                    <div class="pedido-card">
                        <div class="pedido-header">
                            <h3>Pedido #<?= htmlspecialchars($pedido['codigo_pedido']) ?></h3>
                            <span class="pedido-status status-pendente">Pendente</span>
                        </div>
                        <div class="pedido-body">
                            <p><strong>Cliente:</strong> <?= htmlspecialchars($pedido['nome_cliente']) ?></p>
                            <p><strong>Mesa:</strong> 
                                <?= $pedido['mesa_id'] ? htmlspecialchars($pedido['mesa_nome'] ?: 'Mesa ' . $pedido['mesa_numero']) : 'Balcão' ?>
                            </p>
                            <p><strong>Data:</strong> <?= date('d/m/Y H:i', strtotime($pedido['data_pedido'])) ?></p>
                            <p><strong>Total:</strong> MZN <?= number_format($pedido['valor_total'], 2, ',', '.') ?></p>
                            
                            <div class="pedido-actions">
                                <?php if ($permissoes['confirmar_pedidos']): ?>
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="action" value="confirmar_pedido">
                                        <input type="hidden" name="pedido_id" value="<?= $pedido['id'] ?>">
                                        <button type="submit" class="btn btn-success btn-sm">
                                            <i class="fas fa-check"></i> Confirmar
                                        </button>
                                    </form>
                                <?php endif; ?>
                                
                                <?php if ($permissoes['cancelar_pedidos']): ?>
                                    <button class="btn btn-danger btn-sm" onclick="showCancelModal(<?= $pedido['id'] ?>)">
                                        <i class="fas fa-times"></i> Cancelar
                                    </button>
                                <?php endif; ?>
                                
                                <button class="btn btn-primary btn-sm" onclick="showDetails(<?= $pedido['id'] ?>)">
                                    <i class="fas fa-eye"></i> Detalhes
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="alert alert-info">
                <i class="fas fa-info-circle"></i> Nenhum pedido pendente no momento.
            </div>
        <?php endif; ?>
    </div>
    
    <!-- Tab de Pedidos Confirmados -->
    <div class="tab-content" id="confirmados">
        <?php if ($pedidos['Confirmado']->num_rows > 0): ?>
            <div class="pedidos-grid">
                <?php while ($pedido = $pedidos['Confirmado']->fetch_assoc()): ?>
                    <div class="pedido-card">
                        <div class="pedido-header">
                            <h3>Pedido #<?= htmlspecialchars($pedido['codigo_pedido']) ?></h3>
                            <span class="pedido-status status-confirmado">Confirmado</span>
                        </div>
                        <div class="pedido-body">
                            <p><strong>Cliente:</strong> <?= htmlspecialchars($pedido['nome_cliente']) ?></p>
                            <p><strong>Confirmado por:</strong> <?= htmlspecialchars($pedido['funcionario_nome']) ?></p>
                            <p><strong>Data confirmação:</strong> <?= date('d/m/Y H:i', strtotime($pedido['data_confirmacao'])) ?></p>
                            
                            <div class="pedido-actions">
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="action" value="iniciar_preparo">
                                    <input type="hidden" name="pedido_id" value="<?= $pedido['id'] ?>">
                                    <button type="submit" class="btn btn-warning btn-sm">
                                        <i class="fas fa-utensils"></i> Iniciar Preparo
                                    </button>
                                </form>
                                
                                <button class="btn btn-primary btn-sm" onclick="showDetails(<?= $pedido['id'] ?>)">
                                    <i class="fas fa-eye"></i> Detalhes
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="alert alert-info">
                <i class="fas fa-info-circle"></i> Nenhum pedido confirmado no momento.
            </div>
        <?php endif; ?>
    </div>
    
    <!-- Tab de Pedidos em Preparação -->
    <div class="tab-content" id="preparando">
        <?php if ($pedidos['Preparando']->num_rows > 0): ?>
            <div class="pedidos-grid">
                <?php while ($pedido = $pedidos['Preparando']->fetch_assoc()): ?>
                    <div class="pedido-card">
                        <div class="pedido-header">
                            <h3>Pedido #<?= htmlspecialchars($pedido['codigo_pedido']) ?></h3>
                            <span class="pedido-status status-preparando">Preparando</span>
                        </div>
                        <div class="pedido-body">
                            <p><strong>Cliente:</strong> <?= htmlspecialchars($pedido['nome_cliente']) ?></p>
                            <p><strong>Iniciado por:</strong> <?= htmlspecialchars($pedido['funcionario_nome']) ?></p>
                            <p><strong>Iniciado em:</strong> <?= date('d/m/Y H:i', strtotime($pedido['data_preparacao'])) ?></p>
                            
                            <div class="pedido-actions">
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="action" value="finalizar_preparo">
                                    <input type="hidden" name="pedido_id" value="<?= $pedido['id'] ?>">
                                    <button type="submit" class="btn btn-success btn-sm">
                                        <i class="fas fa-check-circle"></i> Finalizar
                                    </button>
                                </form>
                                
                                <button class="btn btn-primary btn-sm" onclick="showDetails(<?= $pedido['id'] ?>)">
                                    <i class="fas fa-eye"></i> Detalhes
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="alert alert-info">
                <i class="fas fa-info-circle"></i> Nenhum pedido em preparação no momento.
            </div>
        <?php endif; ?>
    </div>
    
    <!-- Tab de Pedidos Prontos -->
    <div class="tab-content" id="prontos">
        <?php if ($pedidos['Pronto']->num_rows > 0): ?>
            <div class="pedidos-grid">
                <?php while ($pedido = $pedidos['Pronto']->fetch_assoc()): ?>
                    <div class="pedido-card">
                        <div class="pedido-header">
                            <h3>Pedido #<?= htmlspecialchars($pedido['codigo_pedido']) ?></h3>
                            <span class="pedido-status status-pronto">Pronto</span>
                        </div>
                        <div class="pedido-body">
                            <p><strong>Cliente:</strong> <?= htmlspecialchars($pedido['nome_cliente']) ?></p>
                            <p><strong>Finalizado por:</strong> <?= htmlspecialchars($pedido['funcionario_nome']) ?></p>
                            <p><strong>Finalizado em:</strong> <?= date('d/m/Y H:i', strtotime($pedido['data_pronto'])) ?></p>
                            
                            <div class="pedido-actions">
                                <button class="btn btn-success btn-sm" onclick="markAsDelivered(<?= $pedido['id'] ?>)">
                                    <i class="fas fa-truck"></i> Entregue
                                </button>
                                
                                <button class="btn btn-primary btn-sm" onclick="showDetails(<?= $pedido['id'] ?>)">
                                    <i class="fas fa-eye"></i> Detalhes
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="alert alert-info">
                <i class="fas fa-info-circle"></i> Nenhum pedido pronto no momento.
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Modal de Cancelamento -->
<div id="cancelModal" class="modal" style="display: none;">
    <div class="modal-content">
        <span class="close" onclick="closeModal('cancelModal')">&times;</span>
        <h3>Cancelar Pedido</h3>
        <form id="cancelForm" method="POST">
            <input type="hidden" name="action" value="cancelar_pedido">
            <input type="hidden" id="cancelPedidoId" name="pedido_id" value="">
            
            <div class="form-group">
                <label for="motivo_cancelamento">Motivo do Cancelamento</label>
                <textarea id="motivo_cancelamento" name="motivo_cancelamento" rows="3" required></textarea>
            </div>
            
            <button type="submit" class="btn btn-danger">
                <i class="fas fa-times"></i> Confirmar Cancelamento
            </button>
        </form>
    </div>
</div>

<!-- Modal de Detalhes do Pedido -->
<div id="detailsModal" class="modal" style="display: none;">
    <div class="modal-content">
        <span class="close" onclick="closeModal('detailsModal')">&times;</span>
        <h3 id="detailsTitle">Detalhes do Pedido</h3>
        <div id="detailsContent">
            <!-- Conteúdo será carregado via AJAX -->
            <div class="loading-spinner">
                <i class="fas fa-spinner fa-spin"></i> Carregando...
            </div>
        </div>
    </div>
</div>

<!-- Modal de Entrega -->
<div id="deliveryModal" class="modal" style="display: none;">
    <div class="modal-content">
        <span class="close" onclick="closeModal('deliveryModal')">&times;</span>
        <h3>Confirmar Entrega</h3>
        <form id="deliveryForm" method="POST">
            <input type="hidden" name="action" value="entregar_pedido">
            <input type="hidden" id="deliveryPedidoId" name="pedido_id" value="">
            
            <div class="form-group">
                <label for="observacoes_entrega">Observações</label>
                <textarea id="observacoes_entrega" name="observacoes_entrega" rows="3"></textarea>
            </div>
            
            <button type="submit" class="btn btn-success">
                <i class="fas fa-check"></i> Confirmar Entrega
            </button>
        </form>
    </div>
</div>



<script>
    // Funções para os modais
    function showCancelModal(pedidoId) {
        document.getElementById('cancelPedidoId').value = pedidoId;
        document.getElementById('cancelModal').style.display = 'block';
    }
    
    function showDetails(pedidoId) {
        document.getElementById('detailsTitle').textContent = 'Detalhes do Pedido #' + pedidoId;
        document.getElementById('detailsModal').style.display = 'block';
        
        // Carregar detalhes via AJAX
        fetch(`get_pedido_details.php?id=${pedidoId}`)
            .then(response => response.text())
            .then(data => {
                document.getElementById('detailsContent').innerHTML = data;
            })
            .catch(error => {
                document.getElementById('detailsContent').innerHTML = `
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-circle"></i> Erro ao carregar detalhes do pedido.
                    </div>
                `;
            });
    }
    
    function markAsDelivered(pedidoId) {
        document.getElementById('deliveryPedidoId').value = pedidoId;
        document.getElementById('deliveryModal').style.display = 'block';
    }
    
    function closeModal(modalId) {
        document.getElementById(modalId).style.display = 'none';
    }
    
    // Fechar modal ao clicar fora
    window.onclick = function(event) {
        if (event.target.className === 'modal') {
            event.target.style.display = 'none';
        }
    }
    
    // Atualizar a página a cada 60 segundos
    setTimeout(() => {
        window.location.reload();
    }, 60000);
</script>
</body>
</html>