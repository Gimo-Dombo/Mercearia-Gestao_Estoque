<?php
// Configuração da conexão com o banco de dados
include '../PHP/Conexao-e-Acesso-Seguranca/conexao.php';

if (!isset($_SESSION['usuario_id'])) {
    header("Location: ../PHP/Login-RegistoUtilizadores/login.html ?erro=nao_autorizado");
    exit();
}


// Obter informações do usuário com verificação de segurança
$usuario_id = $_SESSION['usuario_id'];
$query = $mysqli->prepare("
    SELECT id, nome, apelido, cargo, nivel_acesso 
    FROM usuarios 
    WHERE id = ? AND status = 'ativo'
");
$query->bind_param("i", $usuario_id);
$query->execute();
$result = $query->get_result();

if ($result->num_rows === 0) {
    session_destroy();
    header("Location: ../PHP/Login-RegistoUtilizadores/login.html?erro=usuario_invalido");
    exit();
}

$usuario = $result->fetch_assoc();
$funcionario_id = $usuario['id'];
$funcionario_nome = $usuario['nome'] . ' ' . $usuario['apelido'];
$cargo = $usuario['cargo'];
$nivel_acesso = $usuario['nivel_acesso'];

// Definir permissões baseadas no cargo/nível de acesso
$permissoes = [
    'confirmar_pedidos' => in_array($cargo, ['gerente', 'patrao', 'administrador', 'admin']) || 
                         in_array($nivel_acesso, ['gerente', 'patrao', 'admin', 'administrador']),
    'cancelar_pedidos' => in_array($cargo, ['gerente', 'patrao', 'administrador']) || 
                         in_array($nivel_acesso, ['gerente', 'patrao', 'admin', 'administrador']),
    'ver_todos_pedidos' => !in_array($cargo, ['funcionario-balcao', 'funcionario-interacao']),
    'gerenciar_estoque' => in_array($cargo, ['gerente', 'patrao', 'administrador', 'funcionario-plus']),
    'acesso_completo' => in_array($cargo, ['patrao', 'administrador', 'admin'])
];

// Processar ações nos pedidos
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        $pedido_id = $_POST['pedido_id'];
        
        // Registrar tentativa de ação
        $mysqli->query("
            INSERT INTO logs_atividade 
            (funcionario_id, nome_funcionario, acao, setor, data_hora) 
            VALUES (
                $funcionario_id, 
                '$funcionario_nome', 
                'Tentativa de " . $_POST['action'] . " no pedido #$pedido_id', 
                'Cozinha/Bar', 
                NOW()
            )
        ");
        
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
                
                $motivo = $_POST['motivo_cancelamento'];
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
        $mysqli->query("
            INSERT INTO logs_atividade 
            (funcionario_id, nome_funcionario, acao, setor, data_hora) 
            VALUES (
                $funcionario_id, 
                '$funcionario_nome', 
                '" . $_POST['action'] . " no pedido #$pedido_id', 
                'Cozinha/Bar', 
                NOW()
            )
        ");
        
        header("Location: processar_pedidos.php");
        exit();
    }
}

// Construir consulta baseada nas permissões
$consulta_base = "
    SELECT p.*, u.nome as funcionario_nome 
    FROM pedidos p
    LEFT JOIN usuarios u ON p.funcionario_balcao_id = u.id
";

if (!$permissoes['ver_todos_pedidos']) {
    $consulta_base .= " WHERE p.responsavel_id = $funcionario_id OR p.funcionario_balcao_id = $funcionario_id";
}

// Obter pedidos por status
$pedidosPendentes = $mysqli->query($consulta_base . " AND p.status = 'pendente' ORDER BY p.data_pedido ASC");
$pedidosConfirmados = $mysqli->query($consulta_base . " AND p.status = 'confirmado' ORDER BY p.data_confirmacao ASC");
$pedidosPreparando = $mysqli->query($consulta_base . " AND p.status = 'preparando' ORDER BY p.data_preparacao ASC");
$pedidosProntos = $mysqli->query($consulta_base . " AND p.status = 'pronto' ORDER BY p.data_pronto ASC");

// Processar formulário de pedido
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'registrar_pedido') {
        try {
            $mysqli->begin_transaction();
            
            // Dados do cliente
            $cliente_id = $_POST['cliente_id'] ?? null;
            $cliente_nome = $_POST['cliente_nome'] ?? 'Consumidor Final';
            $cliente_telefone = $_POST['cliente_telefone'] ?? '';
            $cliente_endereco = $_POST['cliente_endereco'] ?? '';
            
            // Dados do pedido
            $mesa_id = $_POST['mesa_id'] ?? null;
            $mesa_numero = $_POST['mesa_numero'] ?? 0;
            $mesa_nome = $_POST['mesa_nome'] ?? '';
            $ocupantes = $_POST['ocupantes'] ?? 1;
            $observacoes = $_POST['observacoes'] ?? '';
            $tipo_pedido = $_POST['tipo_pedido'] ?? 'balcao';
            $turno_id = $_POST['turno_id'] ?? 1;
            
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
            
            foreach ($itens as $item) {
                $item_id = $item['id'];
                $quantidade = $item['quantidade'];
                $tipo_cardapio = $item['tipo'];
                $preco_unitario = $item['preco'];
                $observacao_item = $item['observacao'] ?? '';
                
                $valor_item = $quantidade * $preco_unitario;
                $valor_total += $valor_item;
                
                // Inserir item do pedido
                if ($tipo_cardapio === 'dia') {
                    $stmt_item = $mysqli->prepare("
                        INSERT INTO pedidos (
                            pedido_id, item_id, tipo_cardapio, quantidade, 
                            preco_unitario, valor_total, prato, preco
                        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                    ");
                    
                    // Obter nome do prato
                    $prato = $mysqli->query("SELECT nome FROM cardapio_dia WHERE id = $item_id")->fetch_assoc()['nome'];
                    
                    $stmt_item->bind_param(
                        "iisiddsd", 
                        $pedido_id, $item_id, $tipo_cardapio, $quantidade,
                        $preco_unitario, $valor_item, $prato, $preco_unitario
                    );
                } else {
                    $stmt_item = $mysqli->prepare("
                        INSERT INTO pedidos (
                            pedido_id, item_id, tipo_cardapio, quantidade, 
                            preco_unitario, valor_total, bebida, preco
                        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                    ");
                    
                    // Obter nome da bebida
                    $bebida = $mysqli->query("SELECT nome FROM cardapio_bar WHERE id = $item_id")->fetch_assoc()['nome'];
                    
                    $stmt_item->bind_param(
                        "iisiddsd", 
                        $pedido_id, $item_id, $tipo_cardapio, $quantidade,
                        $preco_unitario, $valor_item, $bebida, $preco_unitario
                    );
                }
                $stmt_item->execute();
                
                // Atualizar estoque se necessário
                if ($tipo_cardapio === 'dia') {
                    $mysqli->query("UPDATE cardapio_dia SET disponivel = 1 WHERE id = $item_id");
                } else {
                    $mysqli->query("UPDATE cardapio_bar SET disponivel = 1 WHERE id = $item_id");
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
            $_SESSION['erro'] = "Erro ao registrar pedido: " . $e->getMessage();
            header("Location: registro_pedido.php?erro=1");
            exit();
        }
    }
}

// Obter dados para os formulários
$mesas = $mysqli->query("SELECT * FROM mesas WHERE status = 'livre' ORDER BY numero");
$clientes = $mysqli->query("SELECT * FROM clientes ORDER BY nome LIMIT 100");
$cardapioDia = $mysqli->query("SELECT * FROM cardapio_dia WHERE disponivel = 1 ORDER BY categoria, nome");
$cardapioBar = $mysqli->query("SELECT * FROM cardapio_bar WHERE disponivel = 1 ORDER BY categoria, nome");

// Obter turno atual
$turno = $mysqli->query("SELECT * FROM turnos_caixa WHERE usuario_id = $funcionario_id AND data_fechamento IS NULL ORDER BY id DESC LIMIT 1")->fetch_assoc();
$turno_id = $turno['id'] ?? 1;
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

        <?php if (isset($_GET['sucesso'])): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <div><?= $_SESSION['sucesso'] ?></div>
            </div>
            <?php unset($_SESSION['sucesso']); ?>
        <?php endif; ?>

        <?php if (isset($_GET['erro'])): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i>
                <div><?= $_SESSION['erro'] ?></div>
            </div>
            <?php unset($_SESSION['erro']); ?>
        <?php endif; ?>

        <div class="main-content">
            <div class="menu-section">
                <div class="card">
                    <h2 class="card-title">Informações do Pedido</h2>
                    
                    <form id="pedidoForm">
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
                                        <option value="<?= $mesa['id'] ?>" data-numero="<?= $mesa['numero'] ?>" data-nome="<?= $mesa['nome'] ?>">
                                            <?= $mesa['nome'] ?: 'Mesa ' . $mesa['numero'] ?>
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
                                                data-nome="<?= $cliente['nome'] ?>"
                                                data-telefone="<?= $cliente['telefone'] ?>"
                                                data-endereco="<?= $cliente['endereco'] ?>">
                                            <?= $cliente['nome'] ?> (<?= $cliente['telefone'] ?>)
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
                                <?= ucfirst($categoria) ?>
                            </div>
                            
                            <?php while ($item = $cardapioDia->fetch_assoc()): ?>
                                <?php if ($item['categoria'] === $categoria): ?>
                                    <div class="menu-item" 
                                         data-id="<?= $item['id'] ?>" 
                                         data-tipo="dia"
                                         data-preco="<?= $item['preco'] ?>"
                                         data-nome="<?= htmlspecialchars($item['nome']) ?>">
                                        <div class="info">
                                            <strong><?= $item['nome'] ?></strong>
                                            <small><?= $item['descricao'] ?></small>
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
                                <?= ucfirst($categoria) ?>
                            </div>
                            
                            <?php while ($item = $cardapioBar->fetch_assoc()): ?>
                                <?php if ($item['categoria'] === $categoria): ?>
                                    <div class="menu-item" 
                                         data-id="<?= $item['id'] ?>" 
                                         data-tipo="bar"
                                         data-preco="<?= $item['preco'] ?>"
                                         data-nome="<?= htmlspecialchars($item['nome']) ?>">
                                        <div class="info">
                                            <strong><?= $item['nome'] ?></strong>
                                            <small><?= $item['descricao'] ?></small>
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
                        <input type="hidden" name="itens" id="itensPedido">
                        <button type="submit" class="btn btn-success" style="width: 100%;">
                            <i class="fas fa-check"></i> Confirmar Pedido
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Tabs functionality
        const tabBtns = document.querySelectorAll('.tab-btn');
        const tabContents = document.querySelectorAll('.tab-content');
        
        tabBtns.forEach(btn => {
            btn.addEventListener('click', () => {
                const tabId = btn.getAttribute('data-tab');
                
                // Remove active class from all buttons and contents
                tabBtns.forEach(b => b.classList.remove('active'));
                tabContents.forEach(c => c.classList.remove('active'));
                
                // Add active class to clicked button and corresponding content
                btn.classList.add('active');
                document.getElementById(tabId).classList.add('active');
            });
        });
        
        // Gerenciamento do carrinho
        const cart = [];
        const cartItemsEl = document.getElementById('cartItems');
        const cartTotalEl = document.getElementById('cartTotal');
        const totalValueEl = document.getElementById('totalValue');
        const finalizarPedidoForm = document.getElementById('finalizarPedidoForm');
        const itensPedidoEl = document.getElementById('itensPedido');
        
        // Adicionar item ao carrinho
        document.querySelectorAll('.menu-item').forEach(item => {
            item.addEventListener('click', function() {
                const id = this.getAttribute('data-id');
                const tipo = this.getAttribute('data-tipo');
                const preco = parseFloat(this.getAttribute('data-preco'));
                const nome = this.getAttribute('data-nome');
                
                // Verificar se o item já está no carrinho
                const existingItem = cart.find(i => i.id === id && i.tipo === tipo);
                
                if (existingItem) {
                    existingItem.quantidade += 1;
                } else {
                    cart.push({
                        id,
                        tipo,
                        nome,
                        preco,
                        quantidade: 1,
                        observacao: ''
                    });
                }
                
                updateCart();
            });
        });
        
        // Atualizar visualização do carrinho
        function updateCart() {
            if (cart.length === 0) {
                cartItemsEl.innerHTML = '<p class="empty-cart">Nenhum item adicionado</p>';
                cartTotalEl.style.display = 'none';
                finalizarPedidoForm.style.display = 'none';
                return;
            }
            
            let html = '';
            let total = 0;
            
            cart.forEach((item, index) => {
                const itemTotal = item.preco * item.quantidade;
                total += itemTotal;
                
                html += `
                    <div class="cart-item">
                        <div>
                            <strong>${item.nome}</strong>
                            <small>MZN ${item.preco.toFixed(2).replace('.', ',')} x ${item.quantidade}</small>
                        </div>
                        <div class="cart-item-controls">
                            <span>MZN ${itemTotal.toFixed(2).replace('.', ',')}</span>
                            <button type="button" class="btn btn-danger btn-sm" onclick="removeItem(${index})">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    </div>
                `;
            });
            
            cartItemsEl.innerHTML = html;
            totalValueEl.textContent = total.toFixed(2).replace('.', ',');
            cartTotalEl.style.display = 'block';
            finalizarPedidoForm.style.display = 'block';
            
            // Atualizar campo hidden com os itens do pedido
            itensPedidoEl.value = JSON.stringify(cart);
        }
        
        // Remover item do carrinho
        function removeItem(index) {
            cart.splice(index, 1);
            updateCart();
        }
        
        // Mostrar/ocultar campos com base no tipo de pedido
        const tipoPedidoEl = document.getElementById('tipo_pedido');
        const mesaGroupEl = document.getElementById('mesaGroup');
        const ocupantesGroupEl = document.getElementById('ocupantesGroup');
        
        tipoPedidoEl.addEventListener('change', function() {
            if (this.value === 'mesa') {
                mesaGroupEl.style.display = 'block';
                ocupantesGroupEl.style.display = 'block';
            } else {
                mesaGroupEl.style.display = 'none';
                ocupantesGroupEl.style.display = 'none';
            }
        });
        
        // Preencher informações do cliente
        const clienteIdEl = document.getElementById('cliente_id');
        const clienteNomeEl = document.getElementById('cliente_nome');
        const clienteTelefoneEl = document.getElementById('cliente_telefone');
        const clienteEnderecoEl = document.getElementById('cliente_endereco');
        
        clienteIdEl.addEventListener('change', function() {
            const selectedOption = this.options[this.selectedIndex];
            
            if (selectedOption.value === '') {
                clienteNomeEl.value = 'Consumidor Final';
                clienteTelefoneEl.value = '';
                clienteEnderecoEl.value = '';
            } else {
                clienteNomeEl.value = selectedOption.getAttribute('data-nome');
                clienteTelefoneEl.value = selectedOption.getAttribute('data-telefone');
                clienteEnderecoEl.value = selectedOption.getAttribute('data-endereco');
            }
        });
        
        // Preencher informações da mesa
        const mesaIdEl = document.getElementById('mesa_id');
        const mesaNumeroEl = document.getElementById('mesa_numero');
        const mesaNomeEl = document.getElementById('mesa_nome');
        
        mesaIdEl.addEventListener('change', function() {
            const selectedOption = this.options[this.selectedIndex];
            
            if (selectedOption.value === '') {
                mesaNumeroEl.value = '';
                mesaNomeEl.value = '';
            } else {
                mesaNumeroEl.value = selectedOption.getAttribute('data-numero');
                mesaNomeEl.value = selectedOption.getAttribute('data-nome');
            }
        });
    </script>
</body>
</html>