<?php
session_start();
include '../../Conexao-e-Acesso-Seguranca/conexao.php';
//require __DIR__ . '/../../../../acesso.php';

// Verificar permissões
//verificar_acesso(['funcionario-balcao', 'caixa', 'gerente']);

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
    $comanda_id = (int)$_POST['comanda_id'];
    $forma_pagamento = $mysqli->real_escape_string($_POST['forma_pagamento']);
    $valor = (float)$_POST['valor'];
    $desconto = isset($_POST['desconto']) ? (float)$_POST['desconto'] : 0;
    $valor_final = $valor - $desconto;
    
    // Registrar pagamento
    $stmt = $mysqli->prepare("INSERT INTO pagamentos (comanda_id, forma_pagamento, valor, desconto, turno_id) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param('isddi', $comanda_id, $forma_pagamento, $valor_final, $desconto, $turno_id);
    
    if ($stmt->execute()) {
        // Atualizar status da comanda
        $mysqli->query("UPDATE comandas SET status = 'fechada' WHERE id = $comanda_id");
        
        // Registrar no fluxo de caixa
        registrar_fluxo_caixa($turno_id, 'entrada', $valor_final, "Venda comanda #$comanda_id");
        
        registrar_log($caixa_id, "Venda registrada - Comanda #$comanda_id - Valor: R$ $valor_final");
        header("Location: caixa_balcao.php?sucesso=Venda registrada com sucesso");
        exit();
    } else {
        $erro = "Erro ao registrar venda: " . $mysqli->error;
    }
}

// Processar outros serviços de caixa
if (isset($_POST['registrar_servico'])) {
    $tipo = $mysqli->real_escape_string($_POST['tipo_servico']);
    $valor = (float)$_POST['valor_servico'];
    $descricao = $mysqli->real_escape_string($_POST['descricao_servico']);
    
    registrar_fluxo_caixa($turno_id, $tipo, $valor, $descricao);
    registrar_log($caixa_id, "Serviço de caixa registrado - Tipo: $tipo - Valor: R$ $valor");
    header("Location: caixa_balcao.php?sucesso=Serviço registrado com sucesso");
    exit();
}

// Obter dados para exibição
 /* $comandas_abertas = $mysqli->query("
    SELECT c.id, c.data_abertura, m.numero as mesa, SUM(ic.quantidade * i.preco) as total
    FROM comandas c
    JOIN mesas m ON c.mesa_id = m.id
    JOIN itens_comanda ic ON c.id = ic.comanda_id
    JOIN itens_cardapio i ON ic.item_cardapio_id = i.id
    WHERE c.status = 'aberta'
    GROUP BY c.id
    ORDER BY c.data_abertura
"); */  

$comandas_abertas = $mysqli->query("
    SELECT 
        c.id, 
        c.data_abertura, 
        m.numero as mesa, 
        m.nome as nome_mesa,
        IFNULL(SUM(ic.quantidade * i.preco), 0.00) as total,
        c.cliente_id,
        c.funcionario_id,
        m.localizacao
    FROM comandas c
    JOIN mesas m ON c.mesa_id = m.id
    LEFT JOIN itens_comanda ic ON c.id = ic.comanda_id
    LEFT JOIN itens_cardapio i ON ic.item_cardapio_id = i.id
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

// Função para registrar logs de operações do caixa
function registrar_log($usuario_id, $mensagem) {
    global $mysqli;
    $stmt = $mysqli->prepare("INSERT INTO logs_caixa ( id_funcionario, mensagem, data_log) VALUES (?, ?, NOW())");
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
    <link rel="stylesheet" href="../../../CSS/plus2a.css">
     <link rel="stylesheet" href="../../../CSS/plus2.css">
    <script src="https://unpkg.com/lucide@latest"></script>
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
                            Mesa <?= $comanda['mesa'] ?> - Aberta em <?= date('H:i', strtotime($comanda['data_abertura'])) ?> - Total: R$ <?= number_format($comanda['total'], 2, ',', '.') ?>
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

<script>
// Cálculo automático do valor final
document.addEventListener('DOMContentLoaded', function() {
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
</script>

</body>
</html>