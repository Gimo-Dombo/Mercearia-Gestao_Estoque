<?php
session_start();
include '../../Conexao-e-Acesso-Seguranca/conexao.php';
//require __DIR__ . '/../../../../acesso.php';

// Verificar permissões
//verificar_acesso(['funcionario-balcao', 'caixa', 'gerente']);

// Obter informações do usuário atual
$usuario_id = $_SESSION['usuario_id'];
$data_hoje = date('Y-m-d');

// Iniciar turno de caixa se não estiver aberto
if (!isset($_SESSION['turno_caixa_aberto'])) {
    $stmt = $mysqli->prepare("INSERT INTO turnos_caixa (usuario_id, data_abertura, valor_abertura) VALUES (?, NOW(), 0)");
    $stmt->bind_param('i', $usuario_id);
    $stmt->execute();
    $turno_id = $stmt->insert_id;
    $_SESSION['turno_caixa_aberto'] = $turno_id;
    registrar_log($usuario_id, "Turno de caixa aberto - ID: $turno_id");
} else {
    $turno_id = $_SESSION['turno_caixa_aberto'];
}

// Processar fechamento do caixa
if (isset($_POST['fechar_caixa'])) {
    $stmt = $mysqli->prepare("UPDATE turnos_caixa SET data_fechamento = NOW(), valor_fechamento = ? WHERE id = ?");
    $valor_fechamento = calcular_saldo_caixa($turno_id);
    $stmt->bind_param('di', $valor_fechamento, $turno_id);
    $stmt->execute();
    registrar_log($usuario_id, "Turno de caixa fechado - ID: $turno_id - Valor: MZN $valor_fechamento");
    unset($_SESSION['turno_caixa_aberto']);
    header("Location: caixa_balcao.php?sucesso=Caixa fechado com sucesso");
    exit();
}

// Processar nova venda
if (isset($_POST['registrar_venda'])) {
    $comanda_id = (int)$_POST['comanda_id'];
    $forma_pagamento = $mysqli->real_escape_string($_POST['forma_pagamento']);
    $valor = (float)$_POST['valor'];
    $desconto = isset($_POST['desconto']) ? (float)$_POST['desconto'] : 0;
    $valor_final = $valor - $desconto;
    
    // Registrar pagamento
    $stmt = $mysqli->prepare("INSERT INTO pagamentos (comanda_id, forma_pagamento, valor, desconto, turno_id) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param('isddi', $comanda_id, $forma_pagamento, $valor_final, $desconto, $turno_id);
    
    if ($stmt->execute()) {
        // Obter informações da comanda para criar o pedido
        $comanda_info = $mysqli->query("SELECT c.*, m.numero as mesa_numero, m.nome as mesa_nome, cli.nome as cliente_nome 
                                       FROM comandas c 
                                       JOIN mesas m ON c.mesa_id = m.id 
                                       LEFT JOIN clientes cli ON c.cliente_id = cli.id 
                                       WHERE c.id = $comanda_id")->fetch_assoc();
        
        // Criar pedido principal
        $codigo_pedido = gerar_codigo_pedido();
        $stmt_pedido = $mysqli->prepare("INSERT INTO pedidos (
            nome_cliente, valor_total, status, mesa_nome, mesa_numero, preco, 
            data_pedido, cliente_id, usuario_id, forma_pagamento, codigo_pedido, 
            mesa_id, desconto, valor_final, metodo_pagamento, tipo_pedido
        ) VALUES (?, ?, 'confirmado', ?, ?, ?, NOW(), ?, ?, ?, ?, ?, ?, ?, ?, 'mesa')");
        
        $stmt_pedido->bind_param(
            'sdssiisiisddss', 
            $comanda_info['cliente_nome'],
            $valor_final,
            $comanda_info['mesa_nome'],
            $comanda_info['mesa_numero'],
            $valor_final,
            $comanda_info['cliente_id'],
            $usuario_id,
            $forma_pagamento,
            $codigo_pedido,
            $comanda_info['mesa_id'],
            $desconto,
            $valor_final,
            $forma_pagamento
        );
        $stmt_pedido->execute();
        $pedido_id = $stmt_pedido->insert_id;
        
        // Registrar itens do pedido
        $itens_comanda = $mysqli->query("SELECT ic.*, i.nome as item_nome, i.preco 
                                        FROM itens_comanda ic 
                                        JOIN itens_cardapio i ON ic.item_cardapio_id = i.id 
                                        WHERE ic.comanda_id = $comanda_id");
        
        while ($item = $itens_comanda->fetch_assoc()) {
            $stmt_item = $mysqli->prepare("INSERT INTO pedido_itens (
                pedido_id, item_id, item_nome, quantidade, preco_unitario, 
                produto_id, subtotal
            ) VALUES (?, ?, ?, ?, ?, ?, ?)");
            
            $subtotal = $item['quantidade'] * $item['preco'];
            $stmt_item->bind_param(
                'iisidid', 
                $pedido_id,
                $item['item_cardapio_id'],
                $item['item_nome'],
                $item['quantidade'],
                $item['preco'],
                $item['item_cardapio_id'],
                $subtotal
            );
            $stmt_item->execute();
        }
        
        // Atualizar status da comanda e mesa
        $mysqli->query("UPDATE comandas SET status = 'fechada' WHERE id = $comanda_id");
        $mysqli->query("UPDATE mesas SET status = 'livre', cliente_id = NULL, hora_ocupacao = NULL WHERE id = {$comanda_info['mesa_id']}");
        
        // Registrar no fluxo de caixa
        registrar_fluxo_caixa($turno_id, 'entrada', $valor_final, "Venda comanda #$comanda_id (Pedido #$pedido_id)");
        
        registrar_log($usuario_id, "Venda registrada - Comanda #$comanda_id - Pedido #$pedido_id - Valor: MZN $valor_final");
        header("Location: caixa_balcao.php?sucesso=Venda registrada com sucesso");
        exit();
    } else {
        $erro = "Erro ao registrar venda: " . $mysqli->error;
    }
}

// Processar novo pedido
if (isset($_POST['registrar_pedido'])) {
    $tipo_pedido = $mysqli->real_escape_string($_POST['tipo_pedido']);
    $cliente_id = isset($_POST['cliente_id']) ? (int)$_POST['cliente_id'] : null;
    $mesa_id = isset($_POST['mesa_id']) ? (int)$_POST['mesa_id'] : null;
    $itens = $_POST['itens'];
    $observacoes = $mysqli->real_escape_string($_POST['observacoes']);

    // Garantir que $itens seja um array
    if (is_string($itens)) {
        $itens = json_decode($itens, true);
    }
    if (!is_array($itens)) {
        $itens = [];
    }
    
    // Buscar telefone do cliente se existir
    $cliente_telefone = '';
    if ($cliente_id) {
        $result_tel = $mysqli->query("SELECT telefone FROM clientes WHERE id = $cliente_id");
        $row_tel = $result_tel ? $result_tel->fetch_assoc() : null;
        $cliente_telefone = $row_tel['telefone'] ?? '';
    }

    // Calcular o total do pedido
    $total = 0;
    foreach ($itens as $item) {
        $total += $item['preco'] * $item['quantidade'];
    }
    $valor_final = $total;
    $codigo_pedido = gerar_codigo_pedido();
    $nome_cliente = $cliente_id ? obter_nome_cliente($cliente_id) : 'Cliente não identificado';

    $stmt_pedido = $mysqli->prepare("INSERT INTO pedidos (
        nome_cliente, valor_total, status, preco, data_pedido, 
        cliente_id, usuario_id, codigo_pedido, mesa_id, 
        valor_final, tipo_pedido, observacoes, cliente_telefone
    ) VALUES (?, ?, 'pendente', ?, NOW(), ?, ?, ?, ?, ?, ?, ?, ?)");

    $stmt_pedido->bind_param(
        'sdsiiisidsss', 
        $nome_cliente,    // s
        $total,           // d
        $total,           // d
        $cliente_id,      // i
        $usuario_id,      // i
        $codigo_pedido,   // s
        $mesa_id,         // i
        $valor_final,     // d
        $tipo_pedido,     // s
        $observacoes,     // s
        $cliente_telefone // s
    );
    $stmt_pedido->execute();
    $pedido_id = $stmt_pedido->insert_id;
    
    // Registrar itens do pedido
    foreach ($itens as $item) {
        $stmt_item = $mysqli->prepare("INSERT INTO pedido_itens (
            pedido_id, item_id, item_nome, quantidade, preco_unitario, 
            produto_id, subtotal, observacoes
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        
        $subtotal = $item['preco'] * $item['quantidade'];
        $stmt_item->bind_param(
            'iisidids', 
            $pedido_id,
            $item['id'],
            $item['nome'],
            $item['quantidade'],
            $item['preco'],
            $item['id'],
            $subtotal,
            $item['observacoes'] ?? ''
        );
        $stmt_item->execute();
    }
    
    // Se for pedido de mesa, atualizar status da mesa
    if ($tipo_pedido === 'mesa' && $mesa_id) {
        $mysqli->query("UPDATE mesas SET status = 'ocupada' WHERE id = $mesa_id");
    }
    
    registrar_log($usuario_id, "Novo pedido registrado - #$pedido_id - Tipo: $tipo_pedido - Valor: MZN $total");
    header("Location: caixa_balcao.php?sucesso=Pedido registrado com sucesso");
    exit();
}

// Obter dados para exibição
$comandas_abertas = $mysqli->query("
    SELECT 
        c.id, 
        c.data_abertura, 
        m.numero as mesa, 
        m.nome as nome_mesa,
        IFNULL(SUM(ic.quantidade * i.preco), 0.00) as total,
        c.cliente_id,
        c.funcionario_id,
        m.localizacao,
        cli.nome as cliente_nome
    FROM comandas c
    JOIN mesas m ON c.mesa_id = m.id
    LEFT JOIN itens_comanda ic ON c.id = ic.comanda_id
    LEFT JOIN itens_cardapio i ON ic.item_cardapio_id = i.id
    LEFT JOIN clientes cli ON c.cliente_id = cli.id
    WHERE c.status = 'aberta'
    GROUP BY c.id
    ORDER BY c.data_abertura
");

$movimentacoes = $mysqli->query("
    SELECT * FROM fluxo_caixa
    WHERE turno_id = $turno_id
    ORDER BY data_registro DESC
    LIMIT 20
");

$pedidos_ativos = $mysqli->query("
    SELECT p.*, m.nome as mesa_nome, m.numero as mesa_numero
    FROM pedidos p
    LEFT JOIN mesas m ON p.mesa_id = m.id
    WHERE p.status IN ('pendente', 'confirmado', 'preparando', 'pronto')
    ORDER BY p.data_pedido DESC
    LIMIT 10
");

$cardapio_bar = $mysqli->query("SELECT * FROM cardapio_bar WHERE ativo = 1 ORDER BY categoria, nome");
$cardapio_dia = $mysqli->query("SELECT * FROM cardapio_dia WHERE ativo = 1 ORDER BY categoria, nome");
$mesas_disponiveis = $mysqli->query("SELECT * FROM mesas WHERE status = 'livre' AND ativa = 1 ORDER BY numero");
$clientes = $mysqli->query("SELECT id, nome, telefone FROM clientes WHERE ativo = 1 ORDER BY nome");

$saldo_caixa = calcular_saldo_caixa($turno_id);

// Funções auxiliares
function calcular_saldo_caixa($turno_id) {
    global $mysqli;
    $result = $mysqli->query("
        SELECT 
            SUM(CASE WHEN tipo = 'entrada' THEN valor ELSE 0 END) as entradas,
            SUM(CASE WHEN tipo = 'saida' THEN valor ELSE 0 END) as saidas
        FROM fluxo_caixa
        WHERE turno_id = $turno_id
    ");
    $saldo = $result->fetch_assoc();
    return ($saldo['entradas'] ?? 0) - ($saldo['saidas'] ?? 0);
}

function registrar_fluxo_caixa($turno_id, $tipo, $valor, $descricao) {
    global $mysqli, $usuario_id;
    $stmt = $mysqli->prepare("INSERT INTO fluxo_caixa (turno_id, tipo, valor, descricao, responsavel_id) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param('isdsi', $turno_id, $tipo, $valor, $descricao, $usuario_id);
    return $stmt->execute();
}

function registrar_log($usuario_id, $mensagem) {
    global $mysqli;
    $stmt = $mysqli->prepare("INSERT INTO logs_caixa (id_funcionario, mensagem, data_log) VALUES (?, ?, NOW())");
    $stmt->bind_param('is', $usuario_id, $mensagem);
    $stmt->execute();
}

function gerar_codigo_pedido() {
    return 'PED' . date('Ymd') . strtoupper(substr(uniqid(), -5));
}

function obter_nome_cliente($cliente_id) {
    global $mysqli;
    $result = $mysqli->query("SELECT nome FROM clientes WHERE id = $cliente_id");
    return $result->fetch_assoc()['nome'] ?? 'Cliente não identificado';
}
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Caixa - Balcão</title>
    <link rel="stylesheet" href="../../../CSS/plus2a.css">
    <link rel="stylesheet" href="../../../CSS/plus2.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://unpkg.com/lucide@latest"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>

<div class="caixa-container">
    <h2>Caixa - Balcão</h2>
    
    <?php if (isset($_GET['sucesso'])): ?>
    <div class="mensagem sucesso">
        <i class="lucide lucide-check-circle"></i>
        <?= htmlspecialchars($_GET['sucesso']) ?>
    </div>
    <?php endif; ?>
    
    <?php if (isset($erro)): ?>
    <div class="mensagem erro">
        <i class="lucide lucide-alert-circle"></i>
        <?= htmlspecialchars($erro) ?>
    </div>
    <?php endif; ?>
    
    <div class="caixa-header">
        <div class="caixa-info">
            <div class="info-card">
                <span class="info-label">Turno:</span>
                <span class="info-value">#<?= $turno_id ?></span>
            </div>
            <div class="info-card">
                <span class="info-label">Data:</span>
                <span class="info-value"><?= date('d/m/Y H:i') ?></span>
            </div>
            <div class="info-card saldo">
                <span class="info-label">Saldo:</span>
                <span class="info-value">MZN <?= number_format((float)($saldo_caixa ?? 0), 2, ',', '.') ?></span>
            </div>
        </div>
        
        <form method="POST" class="fechar-caixa-form">
            <button type="submit" name="fechar_caixa" class="btn-fechar-caixa" onclick="return confirm('Tem certeza que deseja fechar o caixa?')">
                <i class="lucide lucide-lock"></i> Fechar Caixa
            </button>
        </form>
    </div>
    
    <div class="caixa-tabs">
        <button class="tab-btn active" data-tab="vendas">Vendas</button>
        <button class="tab-btn" data-tab="pedidos">Pedidos</button>
        <button class="tab-btn" data-tab="movimentacoes">Movimentações</button>
    </div>
    
    <div class="tab-content active" id="vendas-tab">
        <div class="caixa-grid">
            <!-- Seção de Vendas -->
            <section class="card">
                <h3>Registar Venda</h3>
                <form method="POST" class="venda-form">
                    <div class="form-group">
                        <label for="comanda_id">Comanda:</label>
                        <select id="comanda_id" name="comanda_id" required>
                            <option value="">Selecione uma comanda...</option>
                            <?php while ($comanda = $comandas_abertas->fetch_assoc()): ?>
                            <option value="<?= $comanda['id'] ?>" data-total="<?= $comanda['total'] ?>">
                                Mesa <?= $comanda['mesa'] ?> - <?= $comanda['cliente_nome'] ?? 'Sem cliente' ?> - Total: MZN <?= number_format($comanda['total'], 2, ',', '.') ?>
                            </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="valor">Valor Total:</label>
                        <input type="number" id="valor" name="valor" step="0.01" min="0" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="desconto">Desconto (opcional):</label>
                        <input type="number" id="desconto" name="desconto" step="0.01" min="0" value="0">
                    </div>
                    
                    <div class="form-group">
                        <label for="valor_final">Valor Final:</label>
                        <input type="number" id="valor_final" name="valor_final" step="0.01" min="0" readonly>
                    </div>
                    
                    <div class="form-group">
                        <label for="forma_pagamento">Forma de Pagamento:</label>
                        <select id="forma_pagamento" name="forma_pagamento" required>
                            <option value="dinheiro">Dinheiro</option>
                            <option value="cartao_debito">Cartão de Débito</option>
                            <option value="cartao_credito">Cartão de Crédito</option>
                            <option value="pix">PIX</option>
                            <option value="vale_refeicao">Vale Refeição</option>
                        </select>
                    </div>
                    
                    <button type="submit" name="registrar_venda" class="btn-registrar">
                        <i class="lucide lucide-credit-card"></i> Registrar Venda
                    </button>
                </form>
            </section>
            
            <!-- Seção de Serviços de Caixa -->
            <section class="card">
                <h3>Outros Serviços de Caixa</h3>
                <form method="POST" class="servico-form">
                    <div class="form-group">
                        <label for="tipo_servico">Tipo:</label>
                        <select id="tipo_servico" name="tipo_servico" required>
                            <option value="entrada">Entrada</option>
                            <option value="saida">Saída</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="valor_servico">Valor:</label>
                        <input type="number" id="valor_servico" name="valor_servico" step="0.01" min="0" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="descricao_servico">Descrição:</label>
                        <input type="text" id="descricao_servico" name="descricao_servico" required>
                    </div>
                    
                    <button type="submit" name="registrar_servico" class="btn-registrar">
                        <i class="lucide lucide-plus-circle"></i> Registar Serviço
                    </button>
                </form>
            </section>
        </div>
    </div>
    
    <div class="tab-content" id="pedidos-tab">
        <div class="caixa-grid">
            <!-- Seção de Novo Pedido -->
            <section class="card">
                <h3>Novo Pedido</h3>
                <form method="POST" id="form-novo-pedido">
                    <div class="form-group">
                        <label for="tipo_pedido">Tipo de Pedido:</label>
                        <select id="tipo_pedido" name="tipo_pedido" required>
                            <option value="mesa">Mesa</option>
                            <option value="balcao">Balcão</option>
                            <option value="delivery">Delivery</option>
                            <option value="retirada">Retirada</option>
                        </select>
                    </div>
                    
                    <div class="form-group" id="mesa-group">
                        <label for="mesa_id">Mesa:</label>
                        <select id="mesa_id" name="mesa_id">
                            <option value="">Selecione uma mesa...</option>
                            <?php while ($mesa = $mesas_disponiveis->fetch_assoc()): ?>
                            <option value="<?= $mesa['id'] ?>">Mesa <?= $mesa['numero'] ?> - <?= $mesa['nome'] ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    
                    <div class="form-group" id="cliente-group">
                        <label for="cliente_id">Cliente (opcional):</label>
                        <select id="cliente_id" name="cliente_id">
                            <option value="">Selecione um cliente...</option>
                            <?php while ($cliente = $clientes->fetch_assoc()): ?>
                            <option value="<?= $cliente['id'] ?>"><?= $cliente['nome'] ?> - <?= $cliente['telefone'] ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Itens do Pedido:</label>
                        <div class="cardapio-tabs">
                            <button type="button" class="cardapio-tab-btn active" data-tab="bar">Bar</button>
                            <button type="button" class="cardapio-tab-btn" data-tab="dia">Cardápio do Dia</button>
                        </div>
                        
                        <div class="cardapio-content active" id="bar-tab">
                            <div class="itens-container">
                                <?php while ($item = $cardapio_bar->fetch_assoc()): ?>
                                <div class="item-card" data-id="<?= $item['id'] ?>" data-nome="<?= htmlspecialchars($item['nome']) ?>" data-preco="<?= $item['preco'] ?>">
                                    <div class="item-info">
                                        <h4><?= htmlspecialchars($item['nome']) ?></h4>
                                        <p><?= htmlspecialchars($item['descricao']) ?></p>
                                       <span class="item-preco">MZN <?= number_format($item['preco'] ?? 0, 2, ',', '.') ?></span>
                                                                               
                                    </div>
                                    <button type="button" class="btn-add-item"><i class="lucide lucide-plus"></i></button>
                                </div>
                                <?php endwhile; ?>
                            </div>
                        </div>
                        
                        <div class="cardapio-content" id="dia-tab">
                            <div class="itens-container">
                                <?php while ($item = $cardapio_dia->fetch_assoc()): ?>
                                <div class="item-card" data-id="<?= $item['id'] ?>" data-nome="<?= htmlspecialchars($item['nome']) ?>" data-preco="<?= $item['preco'] ?>">
                                    <div class="item-info">
                                        <h4><?= htmlspecialchars($item['nome']) ?></h4>
                                        <p><?= htmlspecialchars($item['descricao']) ?></p>
                                        <span class="item-preco">MZN <?= number_format($item['preco'] ?? 0, 2, ',', '.') ?></span>
                                    </div>
                                    <button type="button" class="btn-add-item"><i class="lucide lucide-plus"></i></button>
                                </div>
                                <?php endwhile; ?>
                            </div>
                        </div>
                    </div>
                    
                    <div class="itens-selecionados">
                        <h4>Itens Selecionados</h4>
                        <div class="itens-lista" id="itens-lista">
                            <!-- Itens serão adicionados aqui via JavaScript -->
                        </div>
                        <div class="total-pedido">
                            <span>Total:</span>
                            <span id="total-pedido">MZN 0,00</span>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="observacoes">Observações:</label>
                        <textarea id="observacoes" name="observacoes" rows="3"></textarea>
                    </div>
                    
                    <input type="hidden" name="itens" id="itens-pedido">
                    <button type="submit" name="registrar_pedido" class="btn-registrar">
                        <i class="lucide lucide-shopping-cart"></i> Registrar Pedido
                    </button>
                </form>
            </section>
            
            <!-- Seção de Pedidos Ativos -->
            <section class="card">
                <h3>Pedidos Ativos</h3>
                <div class="table-responsive">
                    <table class="tabela-pedidos">
                        <thead>
                            <tr>
                                <th>Código</th>
                                <th>Tipo</th>
                                <th>Cliente</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($pedido = $pedidos_ativos->fetch_assoc()): ?>
                            <tr data-status="<?= $pedido['status'] ?>">
                                <td><?= $pedido['codigo_pedido'] ?></td>
                                <td><?= ucfirst($pedido['tipo_pedido']) ?></td>
                                <td><?= htmlspecialchars($pedido['nome_cliente']) ?></td>
                                <td>MZN <?= number_format($pedido['valor_final'], 2, ',', '.') ?></td>
                                <td>
                                    <span class="status-badge <?= $pedido['status'] ?>">
                                        <?= ucfirst($pedido['status']) ?>
                                    </span>
                                </td>
                                <td>
                                    <button class="btn-acao" onclick="verDetalhesPedido(<?= $pedido['id'] ?>)">
                                        <i class="lucide lucide-eye"></i>
                                    </button>
                                    <?php if ($pedido['status'] === 'pronto'): ?>
                                    <button class="btn-acao" onclick="marcarEntregue(<?= $pedido['id'] ?>)">
                                        <i class="lucide lucide-check"></i>
                                    </button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </div>
    
    <div class="tab-content" id="movimentacoes-tab">
        <div class="caixa-grid">
            <!-- Movimentações Recentes -->
            <section class="card movimentacoes">
                <h3>Movimentações Recentes</h3>
                <div class="table-responsive">
                    <table class="tabela-movimentacoes">
                        <thead>
                            <tr>
                                <th>Data/Hora</th>
                                <th>Tipo</th>
                                <th>Descrição</th>
                                <th>Valor</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($mov = $movimentacoes->fetch_assoc()): ?>
                            <tr class="<?= $mov['tipo'] === 'entrada' ? 'entrada' : 'saida' ?>">
                                <td><?= date('H:i', strtotime($mov['data_registro'])) ?></td>
                                <td><?= ucfirst($mov['tipo']) ?></td>
                                <td><?= htmlspecialchars($mov['descricao']) ?></td>
                                <td>MZN <?= number_format($mov['valor'], 2, ',', '.') ?></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </div>
</div>

<!-- Modal Detalhes do Pedido -->
<div id="modal-pedido" class="modal">
    <div class="modal-content">
        <span class="close-modal">&times;</span>
        <h3>Detalhes do Pedido <span id="pedido-codigo"></span></h3>
        <div class="pedido-info">
            <div><strong>Cliente:</strong> <span id="pedido-cliente"></span></div>
            <div><strong>Tipo:</strong> <span id="pedido-tipo"></span></div>
            <div><strong>Mesa:</strong> <span id="pedido-mesa"></span></div>
            <div><strong>Data:</strong> <span id="pedido-data"></span></div>
            <div><strong>Status:</strong> <span id="pedido-status" class="status-badge"></span></div>
            <div><strong>Total:</strong> <span id="pedido-total"></span></div>
            <div><strong>Observações:</strong> <span id="pedido-obs"></span></div>
        </div>
        
        <h4>Itens do Pedido</h4>
        <table class="tabela-itens-pedido">
            <thead>
                <tr>
                    <th>Item</th>
                    <th>Quantidade</th>
                    <th>Preço Unitário</th>
                    <th>Subtotal</th>
                </tr>
            </thead>
            <tbody id="itens-pedido-detalhes">
                <!-- Itens serão preenchidos via JavaScript -->
            </tbody>
        </table>
        
        <div class="modal-actions">
            <button id="btn-preparando" class="btn-status" data-status="preparando">Marcar como Preparando</button>
            <button id="btn-pronto" class="btn-status" data-status="pronto">Marcar como Pronto</button>
            <button id="btn-cancelar" class="btn-status cancelar" data-status="cancelado">Cancelar Pedido</button>
        </div>
    </div>
</div>

<script>
// Variáveis globais
let pedidoAtual = null;
let itensSelecionados = [];

// Cálculo automático do valor final (vendas)
document.addEventListener('DOMContentLoaded', function() {
    // Configurações de abas
    const tabs = document.querySelectorAll('.tab-btn');
    tabs.forEach(tab => {
        tab.addEventListener('click', () => {
            document.querySelectorAll('.tab-btn').forEach(t => t.classList.remove('active'));
            document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
            
            tab.classList.add('active');
            document.getElementById(`${tab.dataset.tab}-tab`).classList.add('active');
        });
    });
    
    // Configurações de abas do cardápio
    const cardapioTabs = document.querySelectorAll('.cardapio-tab-btn');
    cardapioTabs.forEach(tab => {
        tab.addEventListener('click', () => {
            document.querySelectorAll('.cardapio-tab-btn').forEach(t => t.classList.remove('active'));
            document.querySelectorAll('.cardapio-content').forEach(c => c.classList.remove('active'));
            
            tab.classList.add('active');
            document.getElementById(`${tab.dataset.tab}-tab`).classList.add('active');
        });
    });
    
    // Mostrar/ocultar campo de mesa conforme tipo de pedido
    const tipoPedido = document.getElementById('tipo_pedido');
    const mesaGroup = document.getElementById('mesa-group');
    
    tipoPedido.addEventListener('change', function() {
        mesaGroup.style.display = this.value === 'mesa' ? 'block' : 'none';
    });
    
    // Adicionar itens ao pedido
    document.querySelectorAll('.btn-add-item').forEach(btn => {
        btn.addEventListener('click', function() {
            const itemCard = this.closest('.item-card');
            const itemId = itemCard.dataset.id;
            const itemNome = itemCard.dataset.nome;
            const itemPreco = parseFloat(itemCard.dataset.preco);
            
            // Verificar se item já está selecionado
            const itemExistente = itensSelecionados.find(item => item.id == itemId);
            
            if (itemExistente) {
                itemExistente.quantidade++;
                itemExistente.subtotal = itemExistente.quantidade * itemPreco;
            } else {
                itensSelecionados.push({
                    id: itemId,
                    nome: itemNome,
                    preco: itemPreco,
                    quantidade: 1,
                    subtotal: itemPreco
                });
            }
            
            atualizarListaItens();
        });
    });
    
    // Formulário de novo pedido
    document.getElementById('form-novo-pedido').addEventListener('submit', function(e) {
        e.preventDefault();
        
        if (itensSelecionados.length === 0) {
            Swal.fire('Atenção', 'Selecione pelo menos um item para o pedido', 'warning');
            return;
        }
        
        document.getElementById('itens-pedido').value = JSON.stringify(itensSelecionados);
        this.submit();
    });
    
    // Configurações para vendas
    const comandaSelect = document.getElementById('comanda_id');
    const valorInput = document.getElementById('valor');
    const descontoInput = document.getElementById('desconto');
    const valorFinalInput = document.getElementById('valor_final');
    
    // Preencher valor total quando selecionar comanda
    comandaSelect.addEventListener('change', function() {
        if (this.value) {
            const total = this.options[this.selectedIndex].dataset.total;
            valorInput.value = total;
            calcularValorFinal();
        }
    });
    
    // Calcular valor final quando desconto mudar
    descontoInput.addEventListener('input', calcularValorFinal);
    
    function calcularValorFinal() {
        const valor = parseFloat(valorInput.value) || 0;
        const desconto = parseFloat(descontoInput.value) || 0;
        valorFinalInput.value = (valor - desconto).toFixed(2);
    }
});

// Atualizar lista de itens selecionados
function atualizarListaItens() {
    const listaItens = document.getElementById('itens-lista');
    const totalPedido = document.getElementById('total-pedido');
    
    listaItens.innerHTML = '';
    let total = 0;
    
    itensSelecionados.forEach((item, index) => {
        total += item.subtotal;
        
        const itemElement = document.createElement('div');
        itemElement.className = 'item-selecionado';
        itemElement.innerHTML = `
            <div class="item-info">
                <span class="item-nome">${item.nome}</span>
                <span class="item-preco">MZN ${item.preco.toFixed(2).replace('.', ',')}</span>
            </div>
            <div class="item-controles">
                <button type="button" class="btn-quantidade" onclick="alterarQuantidade(${index}, -1)">-</button>
                <span class="item-quantidade">${item.quantidade}</span>
                <button type="button" class="btn-quantidade" onclick="alterarQuantidade(${index}, 1)">+</button>
                <button type="button" class="btn-remover" onclick="removerItem(${index})">
                    <i class="lucide lucide-trash-2"></i>
                </button>
            </div>
            <div class="item-subtotal">MZN ${item.subtotal.toFixed(2).replace('.', ',')}</div>
        `;
        
        listaItens.appendChild(itemElement);
    });
    
    totalPedido.textContent = `MZN ${total.toFixed(2).replace('.', ',')`;
}

// Funções para manipular itens do pedido
function alterarQuantidade(index, delta) {
    const item = itensSelecionados[index];
    const novaQuantidade = item.quantidade + delta;
    
    if (novaQuantidade < 1) {
        removerItem(index);
        return;
    }
    
    item.quantidade = novaQuantidade;
    item.subtotal = item.quantidade * item.preco;
    atualizarListaItens();
}

function removerItem(index) {
    itensSelecionados.splice(index, 1);
    atualizarListaItens();
}

// Modal de detalhes do pedido
function verDetalhesPedido(pedidoId) {
    fetch(`obter_pedido.php?id=${pedidoId}`)
        .then(response => response.json())
        .then(data => {
            pedidoAtual = data;
            
            // Preencher modal
            document.getElementById('pedido-codigo').textContent = data.codigo_pedido;
            document.getElementById('pedido-cliente').textContent = data.nome_cliente;
            document.getElementById('pedido-tipo').textContent = data.tipo_pedido;
            document.getElementById('pedido-mesa').textContent = data.mesa_nome ? `Mesa ${data.mesa_numero} - ${data.mesa_nome}` : 'N/A';
            document.getElementById('pedido-data').textContent = new Date(data.data_pedido).toLocaleString();
            document.getElementById('pedido-status').textContent = data.status;
            document.getElementById('pedido-status').className = `status-badge ${data.status}`;
            document.getElementById('pedido-total').textContent = `MZN ${parseFloat(data.valor_final).toFixed(2).replace('.', ',')}`;
            document.getElementById('pedido-obs').textContent = data.observacoes || 'Nenhuma';
            
            // Preencher itens
            const tbody = document.getElementById('itens-pedido-detalhes');
            tbody.innerHTML = '';
            
            data.itens.forEach(item => {
                const tr = document.createElement('tr');
                tr.innerHTML = `
                    <td>${item.item_nome}</td>
                    <td>${item.quantidade}</td>
                    <td>MZN ${parseFloat(item.preco_unitario).toFixed(2).replace('.', ',')}</td>
                    <td>MZN ${parseFloat(item.subtotal).toFixed(2).replace('.', ',')}</td>
                `;
                tbody.appendChild(tr);
            });
            
            // Configurar botões de status
            document.querySelectorAll('.btn-status').forEach(btn => {
                btn.style.display = 'none';
                
                if (data.status === 'pendente' || data.status === 'confirmado') {
                    if (btn.dataset.status === 'preparando') btn.style.display = 'inline-block';
                    if (btn.dataset.status === 'cancelado') btn.style.display = 'inline-block';
                } else if (data.status === 'preparando') {
                    if (btn.dataset.status === 'pronto') btn.style.display = 'inline-block';
                    if (btn.dataset.status === 'cancelado') btn.style.display = 'inline-block';
                } else if (data.status === 'pronto') {
                    // Botão de entregue é mostrado na tabela principal
                }
            });
            
            // Mostrar modal
            document.getElementById('modal-pedido').style.display = 'block';
        });
}

// Fechar modal
document.querySelector('.close-modal').addEventListener('click', function() {
    document.getElementById('modal-pedido').style.display = 'none';
});

// Alterar status do pedido
document.querySelectorAll('.btn-status').forEach(btn => {
    btn.addEventListener('click', function() {
        const novoStatus = this.dataset.status;
        const pedidoId = pedidoAtual.id;
        
        fetch('atualizar_pedido.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                id: pedidoId,
                status: novoStatus
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                Swal.fire('Sucesso', `Pedido marcado como ${novoStatus}`, 'success').then(() => {
                    location.reload();
                });
            } else {
                Swal.fire('Erro', data.message || 'Erro ao atualizar pedido', 'error');
            }
        });
    });
});

// Marcar pedido como entregue
function marcarEntregue(pedidoId) {
    fetch('atualizar_pedido.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            id: pedidoId,
            status: 'entregue'
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            Swal.fire('Sucesso', 'Pedido marcado como entregue', 'success').then(() => {
                location.reload();
            });
        } else {
            Swal.fire('Erro', data.message || 'Erro ao atualizar pedido', 'error');
        }
    });
}
</script>

</body>
</html>