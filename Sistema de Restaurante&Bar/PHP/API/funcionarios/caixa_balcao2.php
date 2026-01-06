<?php
session_start();
include '../../Conexao-e-Acesso-Seguranca/conexao.php';

// Obter informações do caixa atual
$caixa_id = $_SESSION['usuario_id'];
$data_hoje = date('Y-m-d');

// Iniciar turno de caixa se não estiver aberto
if (!isset($_SESSION['turno_caixa_aberto'])) {
    $stmt = $mysqli->prepare("INSERT INTO turnos_caixa (usuario_id, data_abertura, valor_abertura) VALUES (?, NOW(), 0)");
    $stmt->bind_param('i', $caixa_id);
    $stmt->execute();
    $turno_id = $stmt->insert_id;
    $_SESSION['turno_caixa_aberto'] = $turno_id;
    registrar_log($caixa_id, "Turno de caixa aberto - ID: $turno_id");
} else {
    $turno_id = $_SESSION['turno_caixa_aberto'];
}

// Processar fechamento do caixa
if (isset($_POST['fechar_caixa'])) {
    $stmt = $mysqli->prepare("UPDATE turnos_caixa SET data_fechamento = NOW(), valor_fechamento = ? WHERE id = ?");
    $valor_fechamento = calcular_saldo_caixa($turno_id);
    $stmt->bind_param('di', $valor_fechamento, $turno_id);
    $stmt->execute();
    registrar_log($caixa_id, "Turno de caixa fechado - ID: $turno_id - Valor: R$ $valor_fechamento");
    unset($_SESSION['turno_caixa_aberto']);
    header("Location: caixa_balcao.php?sucesso=Caixa fechado com sucesso");
    exit();
}

// Processar nova venda
if (isset($_POST['registrar_venda'])) {
    $pedido_id = (int)$_POST['pedido_id'];
    $forma_pagamento = $mysqli->real_escape_string($_POST['forma_pagamento']);
    $valor = (float)$_POST['valor'];
    $desconto = isset($_POST['desconto']) ? (float)$_POST['desconto'] : 0;
    $valor_final = $valor - $desconto;
    
    // Registrar pagamento
    $stmt = $mysqli->prepare("UPDATE pedidos SET 
        status = 'confirmado', 
        metodo_pagamento = ?, 
        valor_final = ?,
        desconto = ?,
        data_confirmacao = NOW(),
        responsavel_id = ?
        WHERE id = ?");
    $stmt->bind_param('sddii', $forma_pagamento, $valor_final, $desconto, $caixa_id, $pedido_id);
    
    if ($stmt->execute()) {
        // Registrar no fluxo de caixa
        registrar_fluxo_caixa($turno_id, 'entrada', $valor_final, "Pagamento pedido #$pedido_id");
        
        // Atualizar status da mesa se for pedido de mesa
        $result = $mysqli->query("SELECT mesa_id, tipo_pedido FROM pedidos WHERE id = $pedido_id");
        if ($result && $pedido = $result->fetch_assoc()) {
            if ($pedido['tipo_pedido'] == 'mesa' && $pedido['mesa_id']) {
                $mysqli->query("UPDATE mesas SET status = 'livre' WHERE id = {$pedido['mesa_id']}");
            }
        }
        
        registrar_log($caixa_id, "Pagamento registrado - Pedido #$pedido_id - Valor: R$ $valor_final");
        header("Location: caixa_balcao.php?sucesso=Pagamento registrado com sucesso");
        exit();
    } else {
        $erro = "Erro ao registrar pagamento: " . $mysqli->error;
    }
}

// Processar cancelamento de pedido
if (isset($_POST['cancelar_pedido'])) {
    $pedido_id = (int)$_POST['pedido_id'];
    $motivo = $mysqli->real_escape_string($_POST['motivo_cancelamento']);
    
    $stmt = $mysqli->prepare("UPDATE pedidos SET 
        status = 'cancelado', 
        motivo_cancelamento = ?,
        data_cancelamento = NOW(),
        responsavel_id = ?
        WHERE id = ?");
    $stmt->bind_param('sii', $motivo, $caixa_id, $pedido_id);
    
    if ($stmt->execute()) {
        // Liberar mesa se for pedido de mesa
        $result = $mysqli->query("SELECT mesa_id, tipo_pedido FROM pedidos WHERE id = $pedido_id");
        if ($result && $pedido = $result->fetch_assoc()) {
            if ($pedido['tipo_pedido'] == 'mesa' && $pedido['mesa_id']) {
                $mysqli->query("UPDATE mesas SET status = 'livre' WHERE id = {$pedido['mesa_id']}");
            }
        }
        
        registrar_log($caixa_id, "Pedido cancelado - ID: $pedido_id - Motivo: $motivo");
        header("Location: caixa_balcao.php?sucesso=Pedido cancelado com sucesso");
        exit();
    } else {
        $erro = "Erro ao cancelar pedido: " . $mysqli->error;
    }
}

// Obter dados para exibição
$pedidos_pendentes = $mysqli->query("
    SELECT p.id, p.codigo_pedido, p.nome_cliente, p.valor_total, 
           p.tipo_pedido, p.data_pedido, p.mesa_numero, p.mesa_nome,
           GROUP_CONCAT(pi.item_nome SEPARATOR ', ') as itens
    FROM pedidos p
    LEFT JOIN pedido_itens pi ON p.id = pi.pedido_id
    WHERE p.status IN ('pendente', 'pronto')
    GROUP BY p.id
    ORDER BY p.data_pedido ASC
");

$pedidos_confirmados = $mysqli->query("
    SELECT p.id, p.codigo_pedido, p.nome_cliente, p.valor_final, 
           p.metodo_pagamento, p.data_confirmacao, p.tipo_pedido,
           GROUP_CONCAT(pi.item_nome SEPARATOR ', ') as itens
    FROM pedidos p
    LEFT JOIN pedido_itens pi ON p.id = pi.pedido_id
    WHERE p.status = 'confirmado' AND DATE(p.data_confirmacao) = CURDATE()
    GROUP BY p.id
    ORDER BY p.data_confirmacao DESC
    LIMIT 10
");

$mesas_ocupadas = $mysqli->query("
    SELECT m.id, m.numero, m.nome, m.capacidade, 
           p.id as pedido_id, p.nome_cliente, p.valor_total
    FROM mesas m
    LEFT JOIN pedidos p ON m.id = p.mesa_id AND p.status NOT IN ('cancelado', 'entregue')
    WHERE m.status = 'ocupada'
    ORDER BY m.numero
");

$movimentacoes = $mysqli->query("
    SELECT * FROM fluxo_caixa
    WHERE turno_id = $turno_id
    ORDER BY data_registro DESC
    LIMIT 20
");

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
    global $mysqli, $caixa_id;
    $stmt = $mysqli->prepare("INSERT INTO fluxo_caixa (turno_id, tipo, valor, descricao, responsavel_id) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param('isdsi', $turno_id, $tipo, $valor, $descricao, $caixa_id);
    return $stmt->execute();
}

function registrar_log($usuario_id, $mensagem) {
    global $mysqli;
    $stmt = $mysqli->prepare("INSERT INTO logs_caixa (id_funcionario, mensagem, data_log) VALUES (?, ?, NOW())");
    $stmt->bind_param('is', $usuario_id, $mensagem);
    $stmt->execute();
}
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Caixa - Balcão</title>
       <link rel="stylesheet" href="../../../CSS/balcao1.css">

    <link rel="stylesheet" href="../../../CSS/plus2a.css">
    <link rel="stylesheet" href="../../../CSS/plus2.css">
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        .pedido-card {
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 15px;
            background: white;
        }
        .pedido-card.pendente { border-left: 4px solid #ff9800; }
        .pedido-card.pronto { border-left: 4px solid #4caf50; }
        .pedido-header {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
        }
        .pedido-itens {
            margin: 10px 0;
            font-size: 0.9em;
            color: #555;
        }
        .pedido-acoes {
            display: flex;
            gap: 10px;
        }
        .mesa-card {
            background: white;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 15px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
    </style>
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
                <span class="info-value">MZN <?= number_format($saldo_caixa, 2, ',', '.') ?></span>
            </div>
        </div>
        
        <form method="POST" class="fechar-caixa-form">
            <button type="submit" name="fechar_caixa" class="btn-fechar-caixa" onclick="return confirm('Tem certeza que deseja fechar o caixa?')">
                <i class="lucide lucide-lock"></i> Fechar Caixa
            </button>
        </form>
    </div>
    
    <div class="caixa-grid">
        <!-- Seção de Pedidos Pendentes -->
    <section class="card">
        <h3>Pedidos Pendentes</h3>
        <?php while ($pedido = $pedidos_pendentes->fetch_assoc()): ?>
        <div class="pedido-card <?php 
            $statusClass = 'pendente';
            if(isset($pedido['status'])) {
                $statusClass = $pedido['status'] == 'pronto' ? 'pronto' : 'pendente';
            }
            echo $statusClass;
        ?>"
        data-status="<?php echo isset($pedido['status']) ? $pedido['status'] : 'pendente'; ?>">
            <div class="pedido-header">
                <div>
                    <strong>#<?= $pedido['codigo_pedido'] ?></strong>
                    <span><?= $pedido['tipo_pedido'] == 'mesa' ? 'Mesa ' . $pedido['mesa_numero'] : ucfirst($pedido['tipo_pedido'] ?? '') ?></span>
                </div>
                <div>MZN <?= number_format($pedido['valor_total'], 2, ',', '.') ?></div>
            </div>
            <div class="pedido-cliente"><?= htmlspecialchars($pedido['nome_cliente'] ?? '') ?></div>
            <div class="pedido-itens">
                <?php
                    $itens = isset($pedido['itens']) ? explode(',', $pedido['itens']) : [];
                    foreach ($itens as $item) {
                        echo '<span class="item">' . htmlspecialchars(trim($item)) . '</span> ';
                    }
                ?>
            </div>
            <div class="pedido-data"><?= date('H:i', strtotime($pedido['data_pedido'])) ?></div>
            
            <form method="POST" class="pedido-form">
                <input type="hidden" name="pedido_id" value="<?= $pedido['id'] ?>">
                
                <div class="form-group">
                    <label for="valor_<?= $pedido['id'] ?>">Valor Total:</label>
                    <input type="number" id="valor_<?= $pedido['id'] ?>" name="valor" step="0.01" min="0" value="<?= $pedido['valor_total'] ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="desconto_<?= $pedido['id'] ?>">Desconto:</label>
                    <input type="number" id="desconto_<?= $pedido['id'] ?>" name="desconto" step="0.01" min="0" value="0">
                </div>
                
                <div class="form-group">
                    <label for="forma_pagamento_<?= $pedido['id'] ?>">Forma de Pagamento:</label>
                    <select id="forma_pagamento_<?= $pedido['id'] ?>" name="forma_pagamento" required>
                        <option value="dinheiro">Dinheiro</option>
                        <option value="cartao_debito">Cartão de Débito</option>
                        <option value="cartao_credito">Cartão de Crédito</option>
                        <option value="pix">PIX</option>
                        <option value="transferencia">Transferência</option>
                    </select>
                </div>
                
                <div class="pedido-acoes">
                    <button type="submit" name="registrar_venda" class="btn-confirmar">
                        <i class="lucide lucide-check"></i> Confirmar Pagamento
                    </button>
                    
                    <button type="button" class="btn-cancelar" onclick="mostrarModalCancelamento(<?= $pedido['id'] ?>)">
                        <i class="lucide lucide-x"></i> Cancelar
                    </button>
                </div>
            </form>
        </div>
        <?php endwhile; ?>
    </section>
        
        <!-- Seção de Mesas Ocupadas -->
        <section class="card">
            <h3>Mesas Ocupadas</h3>
            <?php while ($mesa = $mesas_ocupadas->fetch_assoc()): ?>
            <div class="mesa-card">
                <div class="mesa-header">
                    <h4>Mesa <?= $mesa['numero'] ?> - <?= $mesa['nome'] ?></h4>
                    <span>Capacidade: <?= $mesa['capacidade'] ?> pessoas</span>
                </div>
                
                <?php if ($mesa['pedido_id']): ?>
                <div class="mesa-pedido">
                    <p>Cliente: <?= htmlspecialchars($mesa['nome_cliente']) ?></p>
                    <p>Valor: MZN <?= number_format($mesa['valor_total'], 2, ',', '.') ?></p>
                    <a href="detalhes_pedido.php?id=<?= $mesa['pedido_id'] ?>" class="btn-detalhes">
                        <i class="lucide lucide-arrow-right"></i> Ver Pedido
                    </a>
                </div>
                <?php else: ?>
                <p>Nenhum pedido ativo</p>
                <?php endif; ?>
            </div>
            <?php endwhile; ?>
        </section>
        
        <!-- Seção de Pedidos Confirmados -->
        <section class="card">
            <h3>Pedidos Confirmados Hoje</h3>
            <div class="table-responsive">
                <table class="tabela-pedidos">
                    <thead>
                        <tr>
                            <th>Código</th>
                            <th>Cliente</th>
                            <th>Valor</th>
                            <th>Pagamento</th>
                            <th>Hora</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($pedido = $pedidos_confirmados->fetch_assoc()): ?>
                        <tr>
                            <td>#<?= $pedido['codigo_pedido'] ?></td>
                            <td><?= htmlspecialchars($pedido['nome_cliente'] ?? '') ?></td>
                            <td>MZN <?= number_format($pedido['valor_final'], 2, ',', '.') ?></td>
                            <td><?= ucfirst(str_replace('_', ' ', $pedido['metodo_pagamento'])) ?></td>
                            <td><?= date('H:i', strtotime($pedido['data_confirmacao'])) ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </section>
        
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

<!-- Modal de Cancelamento -->
<div id="modalCancelamento" class="modal">
    <div class="modal-content">
        <span class="close" onclick="fecharModalCancelamento()">&times;</span>
        <h3>Cancelar Pedido</h3>
        <form method="POST" id="formCancelamento">
            <input type="hidden" name="pedido_id" id="pedido_cancelamento_id">
            <div class="form-group">
                <label for="motivo_cancelamento">Motivo do Cancelamento:</label>
                <textarea id="motivo_cancelamento" name="motivo_cancelamento" required></textarea>
            </div>
            <button type="submit" name="cancelar_pedido" class="btn-cancelar">
                <i class="lucide lucide-x"></i> Confirmar Cancelamento
            </button>
        </form>
    </div>
</div>

<script>
// Modal de cancelamento
function mostrarModalCancelamento(pedidoId) {
    document.getElementById('pedido_cancelamento_id').value = pedidoId;
    document.getElementById('modalCancelamento').style.display = 'block';
}

function fecharModalCancelamento() {
    document.getElementById('modalCancelamento').style.display = 'none';
}

// Fechar modal ao clicar fora
window.onclick = function(event) {
    const modal = document.getElementById('modalCancelamento');
    if (event.target == modal) {
        modal.style.display = 'none';
    }
}

// Cálculo automático do valor final para cada pedido
document.querySelectorAll('.pedido-form').forEach(form => {
    const pedidoId = form.querySelector('input[name="pedido_id"]').value;
    const valorInput = form.querySelector('input[name="valor"]');
    const descontoInput = form.querySelector('input[name="desconto"]');
    
    descontoInput.addEventListener('input', function() {
        const valor = parseFloat(valorInput.value) || 0;
        const desconto = parseFloat(this.value) || 0;
        // Atualiza o valor final (poderia ser exibido em um campo se necessário)
    });
});
</script>

</body>
</html>