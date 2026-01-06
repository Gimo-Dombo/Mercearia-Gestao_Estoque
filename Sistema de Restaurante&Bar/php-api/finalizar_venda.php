<?php
session_start();
include '../PHP/Conexao-e-Acesso-Seguranca/conexao.php';

// Verificar autenticação e permissões
if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit();
}

// Obter informações do usuário
$usuario_id = $_SESSION['usuario_id'];
$query = $mysqli->prepare("SELECT nome, cargo FROM usuarios WHERE id = ?");
$query->bind_param("i", $usuario_id);
$query->execute();
$usuario = $query->get_result()->fetch_assoc();

// Verificar se é funcionário do balcão ou gerente
/*  if (!in_array($usuario['cargo'], ['funcionario-balcao', 'gerente', 'patrao', 'administrador'])) {
    header("Location: acesso_negado.php");
    exit();
}
    */

// Processar finalização de venda

// Obter informações do usuário
$usuario_id = $_SESSION['usuario_id'];
$query = $mysqli->prepare("SELECT nome, cargo FROM usuarios WHERE id = ?");
$query->bind_param("i", $usuario_id);
$query->execute();
$usuario = $query->get_result()->fetch_assoc();

// Processar finalização de venda
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['finalizar_venda'])) {
    $pedido_id = $_POST['id'];
    $forma_pagamento = $_POST['forma_pagamento'];
    $valor_pago = isset($_POST['valor_pago']) ? (float)str_replace(['.', ','], ['', '.'], $_POST['valor_pago']) : 0;
    $desconto = isset($_POST['desconto']) ? (float)str_replace(['.', ','], ['', '.'], $_POST['desconto']) : 0;
    $observacoes = $_POST['observacoes'] ?? '';

    try {
        $mysqli->begin_transaction();

        // Obter informações do pedido com consulta preparada
        $stmt_pedido = $mysqli->prepare("SELECT * FROM pedidos WHERE id = ?");
        $stmt_pedido->bind_param("i", $pedido_id);
        $stmt_pedido->execute();
        $pedido = $stmt_pedido->get_result()->fetch_assoc();

        if (!$pedido) {
            throw new Exception("Pedido não encontrado!");
        }

        $valor_total = (float)$pedido['valor_total'];
        $valor_final = $valor_total - $desconto;

        // Calcular troco se for pagamento em dinheiro
        $troco = 0;
        if ($forma_pagamento === 'dinheiro' && $valor_pago > $valor_final) {
            $troco = $valor_pago - $valor_final;
        }

        // Atualizar status do pedido com consulta preparada
        $stmt_update = $mysqli->prepare("
            UPDATE pedidos 
            SET status = 'pago',
                forma_pagamento = ?,
                valor_pago = ?,
                desconto = ?,
                valor_final = ?,
                troco = ?,
                data_pagamento = NOW(),
                responsavel_id = ?,
                observacoes_pagamento = ?
            WHERE id = ?
        ");
        $stmt_update->bind_param(
            "sddddisi",
            $forma_pagamento,
            $valor_pago,
            $desconto,
            $valor_final,
            $troco,
            $usuario_id,
            $observacoes,
            $pedido_id
        );
        $stmt_update->execute();

        // Registrar no histórico de vendas com consulta preparada
        $stmt_venda = $mysqli->prepare("
            INSERT INTO vendas (
                pedido_id,
                valor_total,
                desconto,
                valor_final,
                forma_pagamento,
                valor_pago,
                troco,
                usuario_id,
                data_venda,
                observacoes
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW(), ?)
        ");
        $stmt_venda->bind_param(
            "idddssdis",
            $pedido_id,
            $valor_total,
            $desconto,
            $valor_final,
            $forma_pagamento,
            $valor_pago,
            $troco,
            $usuario_id,
            $observacoes
        );
        $stmt_venda->execute();

        // Liberar mesa se for pedido em mesa
        if (!empty($pedido['mesa_id'])) {
            $stmt_mesa = $mysqli->prepare("UPDATE mesas SET status = 'livre', ocupantes = 0 WHERE id = ?");
            $stmt_mesa->bind_param("i", $pedido['mesa_id']);
            $stmt_mesa->execute();
        }

        $mysqli->commit();

        $_SESSION['sucesso'] = "Venda finalizada com sucesso!";
        header("Location: finalizar_venda.php?sucesso=1");
        exit();
    } catch (Exception $e) {
        $mysqli->rollback();
        $_SESSION['erro'] = "Erro ao finalizar venda: " . $e->getMessage();
        header("Location: finalizar_venda.php?erro=1");
        exit();
    }
}

// Obter pedidos prontos para finalização
$pedidos_prontos = $mysqli->query("
    SELECT p.*, m.nome as mesa_nome 
    FROM pedidos p
    LEFT JOIN mesas m ON p.mesa_id = m.id
    WHERE p.status = 'pronto'
    ORDER BY p.data_pronto ASC
");
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Finalizar Venda</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #1e88e5;
            --primary-dark: #1565c0;
            --primary-light: #42a5f5;
            --success-color: #4caf50;
            --warning-color: #ff9800;
            --danger-color: #f44336;
            --white: #ffffff;
            --shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f5f5f5;
            padding: 20px;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
        }

        .card {
            background-color: var(--white);
            border-radius: 8px;
            box-shadow: var(--shadow);
            padding: 20px;
            margin-bottom: 20px;
        }

        .pedido-card {
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 15px;
        }

        .form-group {
            margin-bottom: 15px;
        }

        label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }

        input, select, textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
        }

        .btn {
            padding: 10px 15px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            color: white;
        }

        .btn-primary {
            background-color: var(--primary-color);
        }

        .btn-success {
            background-color: var(--success-color);
        }

        .hidden {
            display: none;
        }

        #trocoContainer {
            background-color: #e8f5e9;
            padding: 10px;
            border-radius: 4px;
            margin-top: 10px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Finalizar Venda</h1>
        
        <?php if (isset($_GET['sucesso'])): ?>
            <div class="card" style="background-color: #e8f5e9; color: #2e7d32;">
                <p><?= $_SESSION['sucesso'] ?></p>
            </div>
            <?php unset($_SESSION['sucesso']); ?>
        <?php endif; ?>

      <?php if (isset($_GET['erro']) && isset($_SESSION['erro'])): ?>
    <div class="card" style="background-color: #ffebee; color: #c62828;">
        <p><?= htmlspecialchars($_SESSION['erro']) ?></p>
    </div>
    <?php unset($_SESSION['erro']); ?>
<?php endif; ?>

<?php if (isset($_GET['sucesso']) && isset($_SESSION['sucesso'])): ?>
    <div class="card" style="background-color: #e8f5e9; color: #2e7d32;">
        <p><?= htmlspecialchars($_SESSION['sucesso']) ?></p>
    </div>
    <?php unset($_SESSION['sucesso']); ?>
<?php endif; ?>

        <div class="card">
            <h2>Pedidos Prontos para Finalização</h2>
            
            <?php if ($pedidos_prontos->num_rows === 0): ?>
                <p>Nenhum pedido pronto para finalização no momento.</p>
            <?php else: ?>
                <?php while ($pedido = $pedidos_prontos->fetch_assoc()): ?>
                    <div class="pedido-card">
                        <h3>Pedido #<?= $pedido['codigo_pedido'] ?></h3>
                        <p>Cliente: <?= $pedido['nome_cliente'] ?></p>
                        <p>Mesa: <?= $pedido['mesa_nome'] ?? 'Não especificada' ?></p>
                        <p>Total: MZN <?= number_format($pedido['valor_total'], 2, ',', '.') ?></p>
                        
                        <button onclick="abrirFormularioVenda(<?= $pedido['id'] ?>, <?= $pedido['valor_total'] ?>)">
                            Finalizar Venda
                        </button>
                        
                        <div id="formVenda<?= $pedido['id'] ?>" class="hidden">
                            <form method="POST">
                                <input type="hidden" name="pedido_id" value="<?= $pedido['id'] ?>">
                                
                                <div class="form-group">
                                    <label for="forma_pagamento<?= $pedido['id'] ?>">Forma de Pagamento</label>
                                    <select name="forma_pagamento" id="forma_pagamento<?= $pedido['id'] ?>" required 
                                            onchange="toggleValorPago(<?= $pedido['id'] ?>)">
                                        <option value="">Selecione...</option>
                                        <option value="dinheiro">Dinheiro</option>
                                        <option value="cartao_credito">Cartão de Crédito</option>
                                        <option value="cartao_debito">Cartão de Débito</option>
                                        <option value="transferencia">Transferência</option>
                                        <option value="pix">PIX</option>
                                    </select>
                                </div>
                                
                                <div class="form-group">
                                    <label for="desconto<?= $pedido['id'] ?>">Desconto (MZN)</label>
                                    <input type="text" name="desconto" id="desconto<?= $pedido['id'] ?>" 
                                           value="0" oninput="calcularValorFinal(<?= $pedido['id'] ?>)">
                                </div>
                                
                                <div class="form-group">
                                    <label>Valor Total: MZN <span id="valorTotal<?= $pedido['id'] ?>">
                                        <?= number_format($pedido['valor_total'], 2, ',', '.') ?>
                                    </span></label>
                                </div>
                                
                                <div class="form-group">
                                    <label>Valor Final: MZN <span id="valorFinal<?= $pedido['id'] ?>">
                                        <?= number_format($pedido['valor_total'], 2, ',', '.') ?>
                                    </span></label>
                                </div>
                                
                                <div id="valorPagoGroup<?= $pedido['id'] ?>" class="form-group hidden">
                                    <label for="valor_pago<?= $pedido['id'] ?>">Valor Pago (MZN)</label>
                                    <input type="text" name="valor_pago" id="valor_pago<?= $pedido['id'] ?>" 
                                           oninput="calcularTroco(<?= $pedido['id'] ?>)">
                                </div>
                                
                                <div id="trocoContainer<?= $pedido['id'] ?>" class="hidden">
                                    <label>Troco: MZN <span id="troco<?= $pedido['id'] ?>">0,00</span></label>
                                </div>
                                
                                <div class="form-group">
                                    <label for="observacoes<?= $pedido['id'] ?>">Observações</label>
                                    <textarea name="observacoes" id="observacoes<?= $pedido['id'] ?>" rows="2"></textarea>
                                </div>
                                
                                <button type="submit" name="finalizar_venda" class="btn btn-success">
                                    Confirmar Finalização
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php endif; ?>
        </div>
    </div>

    <script>
        function abrirFormularioVenda(pedidoId, valorTotal) {
            // Fechar todos os formulários primeiro
            document.querySelectorAll('[id^="formVenda"]').forEach(form => {
                form.classList.add('hidden');
            });
            
            // Abrir o formulário específico
            document.getElementById('formVenda' + pedidoId).classList.remove('hidden');
            
            // Resetar valores
            document.getElementById('desconto' + pedidoId).value = '0';
            document.getElementById('valorFinal' + pedidoId).textContent = valorTotal.toFixed(2).replace('.', ',');
            document.getElementById('valor_pago' + pedidoId).value = '';
            document.getElementById('trocoContainer' + pedidoId).classList.add('hidden');
        }

        function toggleValorPago(pedidoId) {
            const formaPagamento = document.getElementById('forma_pagamento' + pedidoId).value;
            const valorPagoGroup = document.getElementById('valorPagoGroup' + pedidoId);
            const trocoContainer = document.getElementById('trocoContainer' + pedidoId);
            
            if (formaPagamento === 'dinheiro') {
                valorPagoGroup.classList.remove('hidden');
                trocoContainer.classList.remove('hidden');
            } else {
                valorPagoGroup.classList.add('hidden');
                trocoContainer.classList.add('hidden');
            }
        }

        function calcularValorFinal(pedidoId) {
            const valorTotal = parseFloat(document.getElementById('valorTotal' + pedidoId).textContent.replace(',', '.'));
            let desconto = parseFloat(document.getElementById('desconto' + pedidoId).value.replace(',', '.')) || 0;
            
            // Garantir que o desconto não seja maior que o valor total
            if (desconto > valorTotal) {
                desconto = valorTotal;
                document.getElementById('desconto' + pedidoId).value = valorTotal.toFixed(2);
            }
            
            const valorFinal = valorTotal - desconto;
            document.getElementById('valorFinal' + pedidoId).textContent = valorFinal.toFixed(2).replace('.', ',');
            
            // Atualizar cálculo de troco se necessário
            calcularTroco(pedidoId);
        }

        function calcularTroco(pedidoId) {
            const valorFinal = parseFloat(document.getElementById('valorFinal' + pedidoId).textContent.replace(',', '.'));
            const valorPago = parseFloat(document.getElementById('valor_pago' + pedidoId).value.replace(',', '.')) || 0;
            
            if (valorPago >= valorFinal) {
                const troco = valorPago - valorFinal;
                document.getElementById('troco' + pedidoId).textContent = troco.toFixed(2).replace('.', ',');
            } else {
                document.getElementById('troco' + pedidoId).textContent = '0,00';
            }
        }
    </script>
</body>
</html>