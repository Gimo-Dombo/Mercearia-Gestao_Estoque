<?php
session_start();
include '../../Conexao-e-Acesso-Seguranca/conexao.php';

// Verificar autenticação
if (!isset($_SESSION['usuario_id'])) {
    header("Location: ../../login.php");
    exit();
}

// Configurações
$caixa_id = $_SESSION['usuario_id'];
$usuario_nome = isset($_SESSION['usuario_nome']) ? $_SESSION['usuario_nome'] : 'Usuário';
//$nivel_acesso = $_SESSION['nivel_acesso'];

// Gerenciar turno de caixa
$turno_info = gerenciarTurnoCaixa($caixa_id);
$turno_id = $turno_info['id'];
$saldo_caixa = $turno_info['saldo'];

// Processar ações
processarAcoesCaixa($turno_id, $caixa_id);

// Obter dados para exibição
$dados = obterDadosCaixa($turno_id);

// Funções principais
function gerenciarTurnoCaixa($caixa_id) {
    global $mysqli;
    
    $result = $mysqli->query("SELECT id FROM turnos_caixa 
                            WHERE usuario_id = $caixa_id 
                            AND DATE(data_abertura) = CURDATE() 
                            AND data_fechamento IS NULL");
    
    if ($result->num_rows > 0) {
        $turno = $result->fetch_assoc();
        $_SESSION['turno_caixa_aberto'] = $turno['id'];
        return [
            'id' => $turno['id'],
            'saldo' => calcularSaldoCaixa($turno['id'])
        ];
    }
    
    $stmt = $mysqli->prepare("INSERT INTO turnos_caixa 
                            (usuario_id, data_abertura, valor_abertura) 
                            VALUES (?, NOW(), 0)");
    $stmt->bind_param('i', $caixa_id);
    $stmt->execute();
    
    $turno_id = $stmt->insert_id;
    $_SESSION['turno_caixa_aberto'] = $turno_id;
    
    registrar_log($caixa_id, "Turno de caixa aberto - ID: $turno_id");
    
    return [
        'id' => $turno_id,
        'saldo' => 0.00
    ];
}

function processarAcoesCaixa($turno_id, $caixa_id) {
    global $mysqli, $erro;
    
    // Fechar caixa
    if (isset($_POST['fechar_caixa'])) {
        $valor_fechamento = (float)$_POST['valor_fechamento'];
        $observacoes = $mysqli->real_escape_string($_POST['observacoes_fechamento']);
        
        $stmt = $mysqli->prepare("UPDATE turnos_caixa 
                                SET data_fechamento = NOW(), 
                                    valor_fechamento = ?,
                                    observacoes = ?
                                WHERE id = ?");
        $stmt->bind_param('dsi', $valor_fechamento, $observacoes, $turno_id);
        
        if ($stmt->execute()) {
            registrar_log($caixa_id, "Turno de caixa fechado - ID: $turno_id - Valor: MZN $valor_fechamento");
            unset($_SESSION['turno_caixa_aberto']);
            header("Location: caixa_balcao.php?sucesso=Caixa fechado com sucesso");
            exit();
        } else {
            $erro = "Erro ao fechar caixa: " . $mysqli->error;
        }
    }
    
    // Registrar pagamento
    if (isset($_POST['registrar_pagamento'])) {
        processarPagamento($turno_id, $caixa_id);
    }
    
    // Cancelar pedido
    if (isset($_POST['cancelar_pedido'])) {
        processarCancelamento($turno_id, $caixa_id);
    }
    
    // Registrar sangria
    if (isset($_POST['registrar_sangria'])) {
        processarSangria($turno_id, $caixa_id);
    }
    
    // Reabrir pedido
    if (isset($_POST['reabrir_pedido'])) {
        processarReabertura($turno_id, $caixa_id);
    }
    
    // Adicionar observação
    if (isset($_POST['adicionar_observacao'])) {
        processarObservacao($caixa_id);
    }
}

function processarPagamento($turno_id, $caixa_id) {
    global $mysqli, $erro;
    
    $pedido_id = (int)$_POST['pedido_id'];
    $forma_pagamento = $mysqli->real_escape_string($_POST['forma_pagamento']);
    $valor = (float)$_POST['valor'];
    $desconto = (float)$_POST['desconto'] ?? 0;
    $acrescimo = (float)$_POST['acrescimo'] ?? 0;
    $observacoes = $mysqli->real_escape_string($_POST['observacoes_pagamento'] ?? '');
    $valor_final = $valor - $desconto + $acrescimo;
    
    $mysqli->begin_transaction();
    
    try {
        // Atualizar pedido
        $stmt = $mysqli->prepare("UPDATE pedidos SET 
            status = 'confirmado', 
            metodo_pagamento = ?, 
            valor_final = ?,
            desconto = ?,
            acrescimo = ?,
            data_confirmacao = NOW(),
            responsavel_id = ?,
            observacoes_pagamento = ?
            WHERE id = ?");
        $stmt->bind_param('sddddsi', $forma_pagamento, $valor_final, $desconto, $acrescimo, $caixa_id, $observacoes, $pedido_id);
        $stmt->execute();
        
        // Registrar no fluxo de caixa
        registrar_fluxo_caixa($turno_id, 'entrada', $valor_final, "Pagamento pedido #$pedido_id");
        
        // Liberar mesa se aplicável
        $result = $mysqli->query("SELECT mesa_id, tipo_pedido FROM pedidos WHERE id = $pedido_id");
        if ($result && $pedido = $result->fetch_assoc()) {
            if ($pedido['tipo_pedido'] == 'mesa' && $pedido['mesa_id']) {
                $mysqli->query("UPDATE mesas SET status = 'livre' WHERE id = {$pedido['mesa_id']}");
            }
        }
        
        registrar_log($caixa_id, "Pagamento registrado - Pedido #$pedido_id - Valor: MZN $valor_final");
        
        $mysqli->commit();
        
        header("Location: caixa_balcao.php?sucesso=Pagamento registrado com sucesso");
        exit();
    } catch (Exception $e) {
        $mysqli->rollback();
        $erro = "Erro ao registrar pagamento: " . $e->getMessage();
    }
}

function processarCancelamento($turno_id, $caixa_id) {
    global $mysqli, $erro;
    
    $pedido_id = (int)$_POST['pedido_id'];
    $motivo = $mysqli->real_escape_string($_POST['motivo_cancelamento']);
    $detalhes = $mysqli->real_escape_string($_POST['detalhes_cancelamento'] ?? '');
    
    $mysqli->begin_transaction();
    
    try {
        $stmt = $mysqli->prepare("UPDATE pedidos SET 
            status = 'cancelado', 
            motivo_cancelamento = ?,
            detalhes_cancelamento = ?,
            data_cancelamento = NOW(),
            responsavel_id = ?
            WHERE id = ?");
        $stmt->bind_param('ssii', $motivo, $detalhes, $caixa_id, $pedido_id);
        $stmt->execute();
        
        // Liberar mesa se aplicável
        $result = $mysqli->query("SELECT mesa_id, tipo_pedido FROM pedidos WHERE id = $pedido_id");
        if ($result && $pedido = $result->fetch_assoc()) {
            if ($pedido['tipo_pedido'] == 'mesa' && $pedido['mesa_id']) {
                $mysqli->query("UPDATE mesas SET status = 'livre' WHERE id = {$pedido['mesa_id']}");
            }
        }
        
        registrar_log($caixa_id, "Pedido cancelado - ID: $pedido_id - Motivo: $motivo");
        
        $mysqli->commit();
        
        header("Location: caixa_balcao.php?sucesso=Pedido cancelado com sucesso");
        exit();
    } catch (Exception $e) {
        $mysqli->rollback();
        $erro = "Erro ao cancelar pedido: " . $e->getMessage();
    }
}

function processarSangria($turno_id, $caixa_id) {
    global $mysqli, $erro;
    
    $valor = (float)$_POST['valor_sangria'];
    $motivo = $mysqli->real_escape_string($_POST['motivo_sangria']);
    $detalhes = $mysqli->real_escape_string($_POST['detalhes_sangria'] ?? '');
    
    $stmt = $mysqli->prepare("INSERT INTO sangrias 
                            (turno_id, valor, motivo, detalhes, responsavel_id) 
                            VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param('idssi', $turno_id, $valor, $motivo, $detalhes, $caixa_id);
    
    if ($stmt->execute()) {
        registrar_fluxo_caixa($turno_id, 'saida', $valor, "Sangria: $motivo");
        registrar_log($caixa_id, "Sangria registrada - Valor: MZN $valor - Motivo: $motivo");
        header("Location: caixa_balcao.php?sucesso=Sangria registrada com sucesso");
        exit();
    } else {
        $erro = "Erro ao registrar sangria: " . $mysqli->error;
    }
}

function processarReabertura($turno_id, $caixa_id) {
    global $mysqli, $erro;
    
    $pedido_id = (int)$_POST['pedido_id'];
    $motivo = $mysqli->real_escape_string($_POST['motivo_reabertura']);
    $detalhes = $mysqli->real_escape_string($_POST['detalhes_reabertura'] ?? '');
    
    $stmt = $mysqli->prepare("UPDATE pedidos SET 
                            status = 'pendente',
                            data_confirmacao = NULL,
                            motivo_reabertura = ?,
                            detalhes_reabertura = ?,
                            responsavel_reabertura = ?
                            WHERE id = ?");
    $stmt->bind_param('ssii', $motivo, $detalhes, $caixa_id, $pedido_id);
    
    if ($stmt->execute()) {
        registrar_log($caixa_id, "Pedido reaberto - ID: $pedido_id - Motivo: $motivo");
        header("Location: caixa_balcao.php?sucesso=Pedido reaberto com sucesso");
        exit();
    } else {
        $erro = "Erro ao reabrir pedido: " . $mysqli->error;
    }
}

function processarObservacao($caixa_id) {
    global $mysqli, $erro;
    
    $pedido_id = (int)$_POST['pedido_id'];
    $observacao = $mysqli->real_escape_string($_POST['observacao']);
    
    $stmt = $mysqli->prepare("UPDATE pedidos SET 
                            observacoes = CONCAT(IFNULL(observacoes, ''), ?),
                            data_atualizacao = NOW()
                            WHERE id = ?");
    $observacao = "\n[" . date('d/m/Y H:i') . "] " . $observacao;
    $stmt->bind_param('si', $observacao, $pedido_id);
    
    if ($stmt->execute()) {
        registrar_log($caixa_id, "Observação adicionada ao pedido #$pedido_id");
        header("Location: caixa_balcao.php?sucesso=Observação adicionada com sucesso");
        exit();
    } else {
        $erro = "Erro ao adicionar observação: " . $mysqli->error;
    }
}

function obterDadosCaixa($turno_id) {
    global $mysqli, $caixa_id;
    
    $dados = [];
    
    // Informações do turno
    $result = $mysqli->query("SELECT * FROM turnos_caixa WHERE id = $turno_id");
    $dados['turno'] = $result->fetch_assoc();
    
    // Pedidos pendentes
    $dados['pedidos_pendentes'] = $mysqli->query("
        SELECT p.*, 
               (SELECT GROUP_CONCAT(CONCAT(pi.quantidade, 'x ', pi.item_nome, ' (MZN ', pi.subtotal, ')') SEPARATOR '<br>') 
                FROM pedido_itens pi 
                WHERE pi.pedido_id = p.id) as itens,
               TIMESTAMPDIFF(MINUTE, p.data_pedido, NOW()) as minutos_espera,
               u.nome as responsavel_nome
        FROM pedidos p
        LEFT JOIN usuarios u ON p.responsavel_id = u.id
        WHERE p.status IN ('pendente', 'pronto')
        ORDER BY 
            CASE WHEN p.status = 'pronto' THEN 0 ELSE 1 END,
            p.data_pedido ASC
    ");
    
    // Pedidos confirmados hoje
    $dados['pedidos_confirmados'] = $mysqli->query("
        SELECT p.*, u.nome as responsavel_nome
        FROM pedidos p
        LEFT JOIN usuarios u ON p.responsavel_id = u.id
        WHERE p.status = 'confirmado' AND DATE(p.data_confirmacao) = CURDATE()
        ORDER BY p.data_confirmacao DESC
        LIMIT 15
    ");
    
    // Mesas ocupadas
    $dados['mesas_ocupadas'] = $mysqli->query("
        SELECT m.*, p.id as pedido_id, p.nome_cliente, p.valor_total, p.status as pedido_status
        FROM mesas m
        LEFT JOIN pedidos p ON m.id = p.mesa_id AND p.status NOT IN ('cancelado', 'entregue')
        WHERE m.status = 'ocupada'
        ORDER BY m.numero
    ");
    
    // Movimentações do caixa
    $dados['movimentacoes'] = $mysqli->query("
        SELECT * FROM fluxo_caixa
        WHERE turno_id = $turno_id
        ORDER BY data_registro DESC
        LIMIT 20
    ");
    
    // Sangrias do turno
    $dados['sangrias'] = $mysqli->query("
        SELECT * FROM sangrias
        WHERE turno_id = $turno_id
        ORDER BY data_registro DESC
    ");
    
    // Estatísticas de pagamento
    $dados['estatisticas'] = $mysqli->query("
        SELECT 
            metodo_pagamento,
            COUNT(*) as quantidade,
            SUM(valor_final) as total_vendido
        FROM pedidos
        WHERE status = 'confirmado' AND DATE(data_confirmacao) = CURDATE()
        GROUP BY metodo_pagamento
    ")->fetch_all(MYSQLI_ASSOC);
    
    // Saldo atual
    $dados['saldo_caixa'] = calcularSaldoCaixa($turno_id);
    
    return $dados;
}

function calcularSaldoCaixa($turno_id) {
    global $mysqli;
    
    $result = $mysqli->query("
        SELECT 
            COALESCE(SUM(CASE WHEN tipo = 'entrada' THEN valor ELSE 0 END), 0) as entradas,
            COALESCE(SUM(CASE WHEN tipo = 'saida' THEN valor ELSE 0 END), 0) as saidas,
            (SELECT COALESCE(SUM(valor), 0) FROM sangrias WHERE turno_id = $turno_id) as sangrias,
            (SELECT valor_abertura FROM turnos_caixa WHERE id = $turno_id) as abertura
        FROM fluxo_caixa
        WHERE turno_id = $turno_id
    ");
    
    $saldo = $result->fetch_assoc();
    return ($saldo['abertura'] + $saldo['entradas'] - $saldo['saidas'] - $saldo['sangrias']);
}

function registrar_fluxo_caixa($turno_id, $tipo, $valor, $descricao) {
    global $mysqli, $caixa_id;
    
    $stmt = $mysqli->prepare("INSERT INTO fluxo_caixa 
                             (turno_id, tipo, valor, descricao, responsavel_id) 
                             VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param('isdsi', $turno_id, $tipo, $valor, $descricao, $caixa_id);
    return $stmt->execute();
}

function registrar_log($usuario_id, $mensagem) {
    global $mysqli;
    
    $stmt = $mysqli->prepare("INSERT INTO logs_caixa 
                             (id_funcionario, mensagem, data_log) 
                             VALUES (?, ?, NOW())");
    $stmt->bind_param('is', $usuario_id, $mensagem);
    $stmt->execute();
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Caixa - Restaurante</title>
     <link rel="stylesheet" href="../../../CSS/plus2a.css">
    <link rel="stylesheet" href="../../../CSS/plus.css">
        <link rel="stylesheet" href="../../../CSS/plus2b.css">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
    </style>
</head>
<body>
    <div class="caixa-container">
        <!-- Cabeçalho do Dashboard -->
        <div class="dashboard-header">
            <div>
                <h1>Caixa - Balcão</h1>
                <p class="text-muted">Bem-vindo, <?= htmlspecialchars($usuario_nome ?? '') ?></p>
            </div>
            <div class="info-turno">
                <span class="badge badge-primary">Turno #<?= $turno_id ?></span>
                <span><?= date('d/m/Y H:i') ?></span>
            </div>
        </div>
        
        <!-- Mensagens de feedback -->
        <?php if (isset($_GET['sucesso'])): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i>
            <?= htmlspecialchars($_GET['sucesso']) ?>
        </div>
        <?php endif; ?>
        
        <?php if (isset($erro)): ?>
        <div class="alert alert-danger">
            <i class="fas fa-exclamation-circle"></i>
            <?= htmlspecialchars($erro) ?>
        </div>
        <?php endif; ?>
        
        <!-- Estatísticas Rápidas -->
        <div class="caixa-grid">
            <div class="card grid-col-3">
                <div class="stats-card">
                    <div class="stats-label">Saldo do Caixa</div>
                    <div class="stats-value text-primary">MZN <?= number_format($dados['saldo_caixa'], 2, ',', '.') ?></div>
                </div>
            </div>
            
            <div class="card grid-col-3">
                <div class="stats-card">
                    <div class="stats-label">Pedidos Hoje</div>
                    <div class="stats-value text-success"><?= $dados['pedidos_confirmados']->num_rows ?></div>
                </div>
            </div>
            
            <div class="card grid-col-3">
                <div class="stats-card">
                    <div class="stats-label">Vendas Hoje</div>
                    <div class="stats-value text-info">MZN <?= number_format(array_sum(array_column($dados['estatisticas'], 'total_vendido')), 2, ',', '.') ?></div>
                </div>
            </div>
            
            <div class="card grid-col-3">
                <div class="stats-card">
                    <div class="stats-label">Mesas Ocupadas</div>
                    <div class="stats-value text-warning"><?= $dados['mesas_ocupadas']->num_rows ?></div>
                </div>
            </div>
        </div>
        
        <!-- Layout Principal -->
        <div class="caixa-grid">
            <!-- Coluna Esquerda -->
            <div class="grid-col-8">
                <!-- Pedidos Pendentes -->
                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title">Pedidos Pendentes</h2>
                        <div>
                            <span class="badge badge-warning">Pendentes: <?= $dados['pedidos_pendentes']->num_rows ?></span>
                        </div>
                    </div>
                    
                    <div class="pedidos-list">
                        <?php while ($pedido = $dados['pedidos_pendentes']->fetch_assoc()): ?>
                        <div class="pedido-card <?= $pedido['status'] == 'pronto' ? 'pronto' : 'pendente' ?>">
                            <div class="card">
                                <div class="pedido-header">
                                    <div>
                                        <strong>#<?= $pedido['codigo_pedido'] ?></strong>
                                        <span class="badge <?= $pedido['status'] == 'pronto' ? 'badge-success' : 'badge-warning' ?>">
                                            <?= ucfirst($pedido['status']) ?>
                                        </span>
                                        <?php if ($pedido['tipo_pedido'] == 'mesa' && $pedido['mesa_numero']): ?>
                                        <span class="badge badge-info">Mesa <?= $pedido['mesa_numero'] ?></span>
                                        <?php else: ?>
                                        <span class="badge badge-secondary"><?= ucfirst($pedido['tipo_pedido'] ?? '') ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="pedido-valor">MZN <?= number_format($pedido['valor_total'], 2, ',', '.') ?></div>
                                </div>
                                
                                <div class="pedido-cliente">
                                    <?= htmlspecialchars($pedido['nome_cliente'] ?? '') ?>
                                    <?php if ($pedido['cliente_telefone']): ?>
                                    <small>(<?= htmlspecialchars($pedido['cliente_telefone']) ?>)</small>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="pedido-itens">
                                    <?= $pedido['itens'] ?>
                                </div>
                                
                                <div class="pedido-footer">
                                    <div class="pedido-tempo">
                                        <i class="fas fa-clock"></i> <?= $pedido['minutos_espera'] ?> minutos
                                    </div>
                                    
                                    <form method="POST" class="pedido-form">
                                        <input type="hidden" name="pedido_id" value="<?= $pedido['id'] ?>">
                                        
                                        <div class="form-group">
                                            <label>Valor Total:</label>
                                            <input type="number" class="form-control" name="valor" step="0.01" min="0" 
                                                   value="<?= $pedido['valor_total'] ?>" required>
                                        </div>
                                        
                                        <div class="form-row" style="display: flex; gap: 10px;">
                                            <div class="form-group" style="flex: 1;">
                                                <label>Desconto:</label>
                                                <input type="number" class="form-control" name="desconto" step="0.01" min="0" value="0">
                                            </div>
                                            
                                            <div class="form-group" style="flex: 1;">
                                                <label>Acréscimo:</label>
                                                <input type="number" class="form-control" name="acrescimo" step="0.01" min="0" value="0">
                                            </div>
                                        </div>
                                        
                                        <div class="form-group">
                                            <label>Forma de Pagamento:</label>
                                            <select class="form-control" name="forma_pagamento" required>
                                                <option value="dinheiro">Dinheiro</option>
                                                <option value="cartao_debito">Cartão de Débito</option>
                                                <option value="cartao_credito">Cartão de Crédito</option>
                                                <option value="pix">PIX</option>
                                                <option value="transferencia">Transferência</option>
                                                <option value="outro">Outro</option>
                                            </select>
                                        </div>
                                        
                                        <div class="form-group">
                                            <label>Observações:</label>
                                            <textarea class="form-control" name="observacoes_pagamento" rows="2"></textarea>
                                        </div>
                                        
                                        <div class="pedido-acoes">
                                            <button type="submit" name="registrar_pagamento" class="btn btn-success">
                                                <i class="fas fa-check"></i> Confirmar Pagamento
                                            </button>
                                            
                                            <button type="button" class="btn btn-danger" onclick="mostrarModalCancelamento(<?= $pedido['id'] ?>)">
                                                <i class="fas fa-times"></i> Cancelar
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                        <?php endwhile; ?>
                        
                        <?php if ($dados['pedidos_pendentes']->num_rows == 0): ?>
                        <div class="alert alert-info">
                            Nenhum pedido pendente no momento.
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Pedidos Recentes -->
                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title">Pedidos Confirmados Hoje</h2>
                    </div>
                    
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Código</th>
                                    <th>Cliente</th>
                                    <th>Valor</th>
                                    <th>Pagamento</th>
                                    <th>Responsável</th>
                                    <th>Hora</th>
                                    <th>Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($pedido = $dados['pedidos_confirmados']->fetch_assoc()): ?>
                                <tr>
                                    <td>#<?= $pedido['codigo_pedido'] ?></td>
                                    <td><?= htmlspecialchars($pedido['nome_cliente'] ?? '') ?></td>
                                    <td>MZN <?= number_format($pedido['valor_final'], 2, ',', '.') ?></td>
                                    <td>
                                        <span class="badge badge-info">
                                            <?= ucfirst(str_replace('_', ' ', $pedido['metodo_pagamento'])) ?>
                                        </span>
                                    </td>
                                    <td><?= htmlspecialchars($pedido['responsavel_nome'] ?? 'Sistema') ?></td>
                                    <td><?= date('H:i', strtotime($pedido['data_confirmacao'])) ?></td>
                                    <td>
                                        <button class="btn btn-sm btn-warning" 
                                                onclick="mostrarModalReabertura(<?= $pedido['id'] ?>)">
                                            <i class="fas fa-undo"></i> Reabrir
                                        </button>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            
            <!-- Coluna Direita -->
            <div class="grid-col-4">
                <!-- Mesas Ocupadas -->
                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title">Mesas Ocupadas</h2>
                        <span class="badge badge-danger"><?= $dados['mesas_ocupadas']->num_rows ?> ocupadas</span>
                    </div>
                    
                    <div class="mesas-list">
                        <?php while ($mesa = $dados['mesas_ocupadas']->fetch_assoc()): ?>
                        <div class="mesa-card">
                            <div class="mesa-header">
                                <h3>Mesa <?= $mesa['numero'] ?> - <?= $mesa['nome'] ?></h3>
                                <div class="mesa-status">
                                    <div class="mesa-status-indicator ocupada"></div>
                                    <small>Ocupada</small>
                                </div>
                            </div>
                            
                            <?php if ($mesa['pedido_id']): ?>
                            <div class="mesa-info">
                                <p><strong>Cliente:</strong> <?= htmlspecialchars($mesa['nome_cliente']) ?></p>
                                <p><strong>Valor:</strong> MZN <?= number_format($mesa['valor_total'], 2, ',', '.') ?></p>
                                <p><strong>Status:</strong> 
                                    <span class="badge <?= $mesa['pedido_status'] == 'pendente' ? 'badge-warning' : 'badge-success' ?>">
                                        <?= ucfirst($mesa['pedido_status']) ?>
                                    </span>
                                </p>
                                
                                <div class="mesa-acoes">
                                    <a href="detalhes_pedido.php?id=<?= $mesa['pedido_id'] ?>" class="btn btn-primary btn-sm">
                                        <i class="fas fa-eye"></i> Ver Pedido
                                    </a>
                                </div>
                            </div>
                            <?php else: ?>
                            <div class="alert alert-warning">
                                Mesa sem pedido registrado.
                            </div>
                            <?php endif; ?>
                        </div>
                        <?php endwhile; ?>
                        
                        <?php if ($dados['mesas_ocupadas']->num_rows == 0): ?>
                        <div class="alert alert-success">
                            Todas as mesas estão livres.
                        </div>
                        <?php endif; ?>
                    </div>
                   <button> <a href="mesas.php"> Gerir Mesas </a>  </button>
                   <button>  <a href="detalhes_pedido.php"> Detalhes dos Pedidos </a></button>
                </div>
                
                <!-- Movimentações do Caixa -->
                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title">Movimentações do Caixa</h2>
                    </div>
                    
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Hora</th>
                                    <th>Descrição</th>
                                    <th>Valor</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($mov = $dados['movimentacoes']->fetch_assoc()): ?>
                                <tr class="<?= $mov['tipo'] === 'entrada' ? 'text-success' : 'text-danger' ?>">
                                    <td><?= date('H:i', strtotime($mov['data_registro'])) ?></td>
                                    <td><?= htmlspecialchars($mov['descricao']) ?></td>
                                    <td>MZN <?= number_format($mov['valor'], 2, ',', '.') ?></td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <div class="card-footer">
                        <button class="btn btn-sm btn-outline-primary" onclick="mostrarModalSangria()">
                            <i class="fas fa-minus-circle"></i> Registrar Sangria
                        </button>
                    </div>
                </div>
                
                <!-- Estatísticas de Pagamento -->
                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title">Métodos de Pagamento</h2>
                    </div>
                    
                    <div class="card-body">
                        <canvas id="paymentMethodsChart" height="200"></canvas>
                    </div>
                    
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Método</th>
                                    <th>Quantidade</th>
                                    <th>Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($dados['estatisticas'] as $estatistica): ?>
                                <tr>
                                    <td><?= ucfirst(str_replace('_', ' ', $estatistica['metodo_pagamento'])) ?></td>
                                    <td><?= $estatistica['quantidade'] ?></td>
                                    <td>MZN <?= number_format($estatistica['total_vendido'], 2, ',', '.') ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Modal de Cancelamento -->
    <div id="modalCancelamento" class="modal">
        <div class="modal-content">
            <span class="close" onclick="fecharModal('modalCancelamento')">&times;</span>
            <h3>Cancelar Pedido</h3>
            <form method="POST" id="formCancelamento">
                <input type="hidden" name="pedido_id" id="pedido_cancelamento_id">
                <div class="form-group">
                    <label for="motivo_cancelamento">Motivo do Cancelamento:</label>
                    <select class="form-control" name="motivo_cancelamento" required>
                        <option value="">Selecione um motivo...</option>
                        <option value="Cliente desistiu">Cliente desistiu</option>
                        <option value="Falta de ingredientes">Falta de ingredientes</option>
                        <option value="Problema no pagamento">Problema no pagamento</option>
                        <option value="Erro no pedido">Erro no pedido</option>
                        <option value="Outro">Outro</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="detalhes_cancelamento">Detalhes (opcional):</label>
                    <textarea class="form-control" name="detalhes_cancelamento" rows="3"></textarea>
                </div>
                <button type="submit" name="cancelar_pedido" class="btn btn-danger">
                    <i class="fas fa-times"></i> Confirmar Cancelamento
                </button>
            </form>
        </div>
    </div>
    
    <!-- Modal de Reabertura -->
    <div id="modalReabertura" class="modal">
        <div class="modal-content">
            <span class="close" onclick="fecharModal('modalReabertura')">&times;</span>
            <h3>Reabrir Pedido</h3>
            <form method="POST" id="formReabertura">
                <input type="hidden" name="pedido_id" id="pedido_reabertura_id">
                <div class="form-group">
                    <label for="motivo_reabertura">Motivo da Reabertura:</label>
                    <select class="form-control" name="motivo_reabertura" required>
                        <option value="">Selecione um motivo...</option>
                        <option value="Pagamento não confirmado">Pagamento não confirmado</option>
                        <option value="Reabertura solicitada pelo cliente">Reabertura solicitada pelo cliente</option>
                        <option value="Erro no sistema">Erro no sistema</option>
                        <option value="Outro">Outro</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="detalhes_reabertura">Detalhes (opcional):</label>
                    <textarea class="form-control" name="detalhes_reabertura" rows="3"></textarea>
                </div>
                <button type="submit" name="reabrir_pedido" class="btn btn-warning">
                    <i class="fas fa-undo"></i> Confirmar Reabertura
                </button>
            </form>
        </div>
    </div>
    
    <!-- Modal de Sangria -->
    <div id="modalSangria" class="modal">
        <div class="modal-content">
            <span class="close" onclick="fecharModal('modalSangria')">&times;</span>
            <h3>Registrar Sangria</h3>
            <form method="POST" id="formSangria">
                <div class="form-group">
                    <label for="valor_sangria">Valor:</label>
                    <input type="number" class="form-control" name="valor_sangria" step="0.01" min="0" required>
                </div>
                <div class="form-group">
                    <label for="motivo_sangria">Motivo:</label>
                    <select class="form-control" name="motivo_sangria" required>
                        <option value="">Selecione um motivo...</option>
                        <option value="Troco">Troco</option>
                        <option value="Depósito bancário">Depósito bancário</option>
                        <option value="Compra de suprimentos">Compra de suprimentos</option>
                        <option value="Outro">Outro</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="detalhes_sangria">Detalhes (opcional):</label>
                    <textarea class="form-control" name="detalhes_sangria" rows="3"></textarea>
                </div>
                <button type="submit" name="registrar_sangria" class="btn btn-danger">
                    <i class="fas fa-minus-circle"></i> Registrar Sangria
                </button>
            </form>
        </div>
    </div>
    
    <!-- Modal de Fechamento de Caixa -->
    <div id="modalFechamentoCaixa" class="modal">
        <div class="modal-content">
            <span class="close" onclick="fecharModal('modalFechamentoCaixa')">&times;</span>
            <h3>Fechamento de Caixa</h3>
            <div class="alert alert-info">
                <p>Saldo atual: <strong>MZN <?= number_format($dados['saldo_caixa'], 2, ',', '.') ?></strong></p>
                <p>Total de sangrias: <strong>MZN <?= number_format(array_sum(array_column($dados['sangrias']->fetch_all(MYSQLI_ASSOC), 'valor')), 2, ',', '.') ?></strong></p>
            </div>
            <form method="POST" id="formFechamentoCaixa">
                <div class="form-group">
                    <label for="valor_fechamento">Valor de Fechamento:</label>
                    <input type="number" class="form-control" name="valor_fechamento" 
                           value="<?= $dados['saldo_caixa'] ?>" step="0.01" min="0" required>
                </div>
                <div class="form-group">
                    <label for="observacoes_fechamento">Observações:</label>
                    <textarea class="form-control" name="observacoes_fechamento" rows="3"></textarea>
                </div>
                <button type="submit" name="fechar_caixa" class="btn btn-primary">
                    <i class="fas fa-lock"></i> Confirmar Fechamento
                </button>
            </form>
        </div>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
    // Funções para controle dos modais
    function mostrarModalCancelamento(pedidoId) {
        document.getElementById('pedido_cancelamento_id').value = pedidoId;
        document.getElementById('modalCancelamento').style.display = 'block';
    }
    
    function mostrarModalReabertura(pedidoId) {
        document.getElementById('pedido_reabertura_id').value = pedidoId;
        document.getElementById('modalReabertura').style.display = 'block';
    }
    
    function mostrarModalSangria() {
        document.getElementById('modalSangria').style.display = 'block';
    }
    
    function mostrarModalFechamentoCaixa() {
        document.getElementById('modalFechamentoCaixa').style.display = 'block';
    }
    
    function fecharModal(modalId) {
        document.getElementById(modalId).style.display = 'none';
    }
    
    // Fechar modal ao clicar fora
    window.onclick = function(event) {
        if (event.target.className === 'modal') {
            event.target.style.display = 'none';
        }
    }
    
    // Gráfico de métodos de pagamento
    document.addEventListener('DOMContentLoaded', function() {
        const ctx = document.getElementById('paymentMethodsChart').getContext('2d');
        const methods = <?= json_encode(array_column($dados['estatisticas'], 'metodo_pagamento')) ?>;
        const totals = <?= json_encode(array_column($dados['estatisticas'], 'total_vendido')) ?>;
        
        new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: methods.map(method => method.charAt(0).toUpperCase() + method.slice(1).replace('_', ' ')),
                datasets: [{
                    data: totals,
                    backgroundColor: [
                        '#4cc9f0',
                        '#4361ee',
                        '#3f37c9',
                        '#4895ef',
                        '#f72585',
                        '#7209b7'
                    ],
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });
        
        // Atualizar valor final quando desconto/acréscimo mudar
        $('input[name="desconto"], input[name="acrescimo"]').on('input', function() {
            const form = $(this).closest('form');
            const valor = parseFloat(form.find('input[name="valor"]').val()) || 0;
            const desconto = parseFloat(form.find('input[name="desconto"]').val()) || 0;
            const acrescimo = parseFloat(form.find('input[name="acrescimo"]').val()) || 0;
            const valorFinal = valor - desconto + acrescimo;
            form.find('input[name="valor_final"]').val(valorFinal.toFixed(2));
        });
    });
    
    // Confirmar fechamento de caixa
    function confirmarFechamentoCaixa() {
        if (confirm('Tem certeza que deseja fechar o caixa? Esta ação não pode ser desfeita.')) {
            mostrarModalFechamentoCaixa();
        }
        return false;
    }
    </script>
</body>
