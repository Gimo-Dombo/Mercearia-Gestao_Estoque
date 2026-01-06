<?php
// Configuração da conexão com o banco de dados
include '../PHP/Conexao-e-Acesso-Seguranca/conexao.php';

// Iniciar sessão se não estiver iniciada
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Verificar se usuário está logado
if (!isset($_SESSION['usuario_id'])) {
    header("Location: ../PHP/Login-RegistoUtilizadores/login.html?erro=nao_autorizado");
    exit();
}

// Obter informações do usuário com verificação de segurança
$usuario_id = filter_var($_SESSION['usuario_id'], FILTER_VALIDATE_INT);
if ($usuario_id === false || $usuario_id <= 0) {
    session_destroy();
    header("Location: ../PHP/Login-RegistoUtilizadores/login.html?erro=usuario_invalido");
    exit();
}

// Consulta preparada para obter dados do usuário
$query = $mysqli->prepare("
    SELECT id, nome, apelido, cargo, nivel_acesso 
    FROM usuarios 
    WHERE id = ? AND status = 'ativo'
");
if (!$query) {
    error_log("Erro ao preparar consulta: " . $mysqli->error);
    header("Location: ../PHP/Login-RegistoUtilizadores/login.html?erro=erro_sistema");
    exit();
}

$query->bind_param("i", $usuario_id);
if (!$query->execute()) {
    error_log("Erro ao executar consulta: " . $query->error);
    header("Location: ../PHP/Login-RegistoUtilizadores/login.html?erro=erro_sistema");
    exit();
}

$result = $query->get_result();
if ($result->num_rows === 0) {
    session_destroy();
    header("Location: ../PHP/Login-RegistoUtilizadores/login.html?erro=usuario_invalido");
    exit();
}

$usuario = $result->fetch_assoc();
$funcionario_id = $usuario['id'];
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

// Processar ações nos pedidos
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    // Validar CSRF token (adicionar campo no formulário)
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $_SESSION['erro'] = "Token de segurança inválido!";
        header("Location: processar_pedidos.php");
        exit();
    }

    $pedido_id = filter_var($_POST['pedido_id'], FILTER_VALIDATE_INT);
    if ($pedido_id === false || $pedido_id <= 0) {
        $_SESSION['erro'] = "ID de pedido inválido!";
        header("Location: processar_pedidos.php");
        exit();
    }

    // Registrar tentativa de ação
    $acao = $mysqli->real_escape_string($_POST['action']);
    $log_query = $mysqli->prepare("
        INSERT INTO logs_atividade 
        (funcionario_id, nome_funcionario, acao, setor, data_hora) 
        VALUES (?, ?, ?, 'Cozinha/Bar', NOW())
    ");
    $log_query->bind_param("iss", $funcionario_id, $funcionario_nome, "Tentativa de $acao no pedido #$pedido_id");
    $log_query->execute();
    
    switch ($_POST['action']) {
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
            
            $motivo = $mysqli->real_escape_string($_POST['motivo_cancelamento']);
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
    $log_query = $mysqli->prepare("
        INSERT INTO logs_atividade 
        (funcionario_id, nome_funcionario, acao, setor, data_hora) 
        VALUES (?, ?, ?, 'Cozinha/Bar', NOW())
    ");
    $log_query->bind_param("iss", $funcionario_id, $funcionario_nome, "$acao no pedido #$pedido_id");
    $log_query->execute();
    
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

// Obter pedidos por status
$status_pedidos = ['pendente', 'confirmado', 'preparando', 'pronto'];
$pedidos = [];

foreach ($status_pedidos as $status) {
    $query = $consulta_base . " AND p.status = '$status' ORDER BY p.data_pedido ASC";
    $result = $mysqli->query($query);
    
    if ($result) {
        $pedidos[$status] = $result;
    } else {
        error_log("Erro ao consultar pedidos $status: " . $mysqli->error);
        $pedidos[$status] = [];
    }
}

// Processar formulário de pedido
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'registrar_pedido') {
    // Validar CSRF token
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $_SESSION['erro'] = "Token de segurança inválido!";
        header("Location: registro_pedido.php?erro=1");
        exit();
    }

    try {
        $mysqli->begin_transaction();
        
        // Dados do cliente
        $cliente_id = isset($_POST['cliente_id']) ? filter_var($_POST['cliente_id'], FILTER_VALIDATE_INT) : null;
        $cliente_nome = $mysqli->real_escape_string($_POST['cliente_nome'] ?? 'Consumidor Final');
        $cliente_telefone = $mysqli->real_escape_string($_POST['cliente_telefone'] ?? '');
        $cliente_endereco = $mysqli->real_escape_string($_POST['cliente_endereco'] ?? '');
        
        // Dados do pedido
        $mesa_id = isset($_POST['mesa_id']) ? filter_var($_POST['mesa_id'], FILTER_VALIDATE_INT) : null;
        $mesa_numero = filter_var($_POST['mesa_numero'] ?? 0, FILTER_VALIDATE_INT);
        $mesa_nome = $mysqli->real_escape_string($_POST['mesa_nome'] ?? '');
        $ocupantes = filter_var($_POST['ocupantes'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $observacoes = $mysqli->real_escape_string($_POST['observacoes'] ?? '');
        $tipo_pedido = in_array($_POST['tipo_pedido'], ['balcao', 'mesa', 'entrega', 'retirada']) ? $_POST['tipo_pedido'] : 'balcao';
        $turno_id = filter_var($_POST['turno_id'] ?? 1, FILTER_VALIDATE_INT);
        
        // Gerar código único para o pedido
        $codigo_pedido = 'PED-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -6));
        
        // Inserir o pedido principal
        $stmt_pedido = $mysqli->prepare("
            INSERT INTO pedidos (
                nome_cliente, cliente_id, cliente_telefone, cliente_endereco,
                mesa_id, mesa_numero, mesa_nome, ocupantes,
                observacoes, tipo_pedido, funcionario_balcao_id,
                status, data_pedido, codigo_pedido, turno_id
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pendente', NOW(), ?, ?)
        ");
        $stmt_pedido->bind_param(
            "sisssiisssisi", 
            $cliente_nome, $cliente_id, $cliente_telefone, $cliente_endereco,
            $mesa_id, $mesa_numero, $mesa_nome, $ocupantes,
            $observacoes, $tipo_pedido, $funcionario_id,
            $codigo_pedido, $turno_id
        );
        $stmt_pedido->execute();
        $pedido_id = $stmt_pedido->insert_id;
        
        // Processar itens do pedido
        $valor_total = 0;
        $itens = json_decode($_POST['itens'], true);
        
        if (!is_array($itens) || empty($itens)) {
            throw new Exception("Nenhum item no pedido");
        }
        
        foreach ($itens as $item) {
            if (!isset($item['id'], $item['quantidade'], $item['tipo'], $item['preco'])) {
                continue;
            }
            
            $item_id = filter_var($item['id'], FILTER_VALIDATE_INT);
            $quantidade = filter_var($item['quantidade'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $tipo_cardapio = in_array($item['tipo'], ['dia', 'bar']) ? $item['tipo'] : 'dia';
            $preco_unitario = filter_var($item['preco'], FILTER_VALIDATE_FLOAT);
            $observacao_item = isset($item['observacao']) ? $mysqli->real_escape_string($item['observacao']) : '';
            
            if ($item_id === false || $quantidade === false || $preco_unitario === false) {
                continue;
            }
            
            $valor_item = $quantidade * $preco_unitario;
            $valor_total += $valor_item;
            
            // Inserir item do pedido
            if ($tipo_cardapio === 'dia') {
                $stmt_item = $mysqli->prepare("
                    INSERT INTO pedidos_itens (
                        pedido_id, item_id, tipo_cardapio, quantidade, 
                        preco_unitario, valor_total, prato, preco, observacao
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                
                // Obter nome do prato
                $prato_result = $mysqli->query("SELECT nome FROM cardapio_dia WHERE id = $item_id");
                if ($prato_result && $prato_result->num_rows > 0) {
                    $prato = $prato_result->fetch_assoc()['nome'];
                } else {
                    $prato = "Item desconhecido";
                }
                
                $stmt_item->bind_param(
                    "iisiddsss", 
                    $pedido_id, $item_id, $tipo_cardapio, $quantidade,
                    $preco_unitario, $valor_item, $prato, $preco_unitario, $observacao_item
                );
            } else {
                $stmt_item = $mysqli->prepare("
                    INSERT INTO pedidos_itens (
                        pedido_id, item_id, tipo_cardapio, quantidade, 
                        preco_unitario, valor_total, bebida, preco, observacao
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                
                // Obter nome da bebida
                $bebida_result = $mysqli->query("SELECT nome FROM cardapio_bar WHERE id = $item_id");
                if ($bebida_result && $bebida_result->num_rows > 0) {
                    $bebida = $bebida_result->fetch_assoc()['nome'];
                } else {
                    $bebida = "Item desconhecido";
                }
                
                $stmt_item->bind_param(
                    "iisiddsss", 
                    $pedido_id, $item_id, $tipo_cardapio, $quantidade,
                    $preco_unitario, $valor_item, $bebida, $preco_unitario, $observacao_item
                );
            }
            $stmt_item->execute();
            
            // Atualizar estoque se necessário
            if ($tipo_cardapio === 'dia') {
                $mysqli->query("UPDATE cardapio_dia SET disponivel = disponivel - $quantidade WHERE id = $item_id");
            } else {
                $mysqli->query("UPDATE cardapio_bar SET disponivel = disponivel - $quantidade WHERE id = $item_id");
            }
        }
        
        // Atualizar valor total do pedido
        $mysqli->query("UPDATE pedidos SET valor_total = $valor_total WHERE id = $pedido_id");
        
        // Atualizar mesa se for pedido em mesa
        if ($mesa_id) {
            $mysqli->query("UPDATE mesas SET status = 'ocupada', ocupantes = $ocupantes WHERE id = $mesa_id");
        }
        
        $mysqli->commit();
        
        $_SESSION['sucesso'] = "Pedido #$codigo_pedido registrado com sucesso!";
        header("Location: registro_pedido.php?sucesso=1");
        exit();
        
    } catch (Exception $e) {
        $mysqli->rollback();
        error_log("Erro ao registrar pedido: " . $e->getMessage());
        $_SESSION['erro'] = "Erro ao registrar pedido: " . $e->getMessage();
        header("Location: registro_pedido.php?erro=1");
        exit();
    }
}

// Obter dados para os formulários
function getDados($mysqli, $query) {
    $result = $mysqli->query($query);
    return $result ? $result : [];
}

$mesas = getDados($mysqli, "SELECT * FROM mesas WHERE status = 'livre' ORDER BY numero");
$clientes = getDados($mysqli, "SELECT * FROM clientes ORDER BY nome LIMIT 100");
$cardapioDia = getDados($mysqli, "SELECT * FROM cardapio_dia WHERE disponivel > 0 ORDER BY categoria, nome");
$cardapioBar = getDados($mysqli, "SELECT * FROM cardapio_bar WHERE disponivel > 0 ORDER BY categoria, nome");

// Obter turno atual
$turno_result = $mysqli->query("SELECT * FROM turnos_caixa WHERE usuario_id = $funcionario_id AND data_fechamento IS NULL ORDER BY id DESC LIMIT 1");
$turno = $turno_result ? $turno_result->fetch_assoc() : null;
$turno_id = $turno['id'] ?? 0;

// Gerar token CSRF
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Função auxiliar para ícones de categoria
function getCategoryIcon($categoria) {
    $icons = [
        'entrada' => 'utensils',
        'principal' => 'drumstick-bite',
        'sobremesa' => 'ice-cream',
        'bebida' => 'glass-whiskey',
        'vinho' => 'wine-glass-alt',
        'cerveja' => 'beer',
        'refrigerante' => 'glass',
        'default' => 'utensils'
    ];
    
    $categoria = strtolower($categoria);
    return $icons[$categoria] ?? $icons['default'];
}
?>

<!DOCTYPE html>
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
    </style>
</head>
<body>
    <div class="container">
        <header>
            <h1>Registro de Pedidos</h1>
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