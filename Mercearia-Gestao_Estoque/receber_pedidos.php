<?php
session_start();
// Incluir arquivo de conexão
require_once 'db.php';

if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit();
}

// Verificar se há caixa aberto
$caixa_aberto = false;
$caixa_id = null;
$caixa_query = "SELECT id, saldo_atual FROM caixas WHERE usuario_id = '" . $_SESSION['usuario_id'] . "' AND status = 'aberto' ORDER BY data_abertura DESC LIMIT 1";
$caixa_result = mysqli_query($mysqli, $caixa_query);
if ($caixa_result && mysqli_num_rows($caixa_result) > 0) {
    $caixa_aberto = true;
    $caixa_data = mysqli_fetch_assoc($caixa_result);
    $caixa_id = $caixa_data['id'];
}

// Processar ações
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $pedido_id = mysqli_real_escape_string($mysql, $_POST['pedido_id'] ?? '');

    if (empty($pedido_id)) {
        $_SESSION['error'] = "ID do pedido não especificado.";
        header("Location: receber_pedidos.php");
        exit();
    }

    mysqli_begin_transaction($mysql);

    try {
        switch ($action) {
            case 'marcar_pronto':
                // Atualizar status do pedido
                $update_pedido = "UPDATE pedidos SET status = 'pronto' WHERE id = '$pedido_id'";
                if (!mysqli_query($mysqli, $update_pedido)) {
                    throw new Exception("Erro ao atualizar pedido: " . mysqli_error($mysqli));
                }

                // Atualizar status dos itens
                $update_itens = "UPDATE itens_pedido SET status = 'pronto' WHERE pedido_id = '$pedido_id'";
                if (!mysqli_query($mysqli, $update_itens)) {
                    throw new Exception("Erro ao atualizar itens: " . mysqli_error($mysqli));
                }

                $_SESSION['success'] = "Pedido marcado como pronto!";
                break;

            case 'confirmar_pagamento':
                $valor_pago = floatval($_POST['valor_pago'] ?? 0);
                $troco = floatval($_POST['troco'] ?? 0);
                $metodo_pagamento = mysqli_real_escape_string($mysql, $_POST['metodo_pagamento'] ?? 'dinheiro');

                // Obter dados do pedido
                $pedido_query = "SELECT * FROM pedidos WHERE id = '$pedido_id'";
                $pedido_result = mysqli_query($mysqli, $pedido_query);
                if (mysqli_num_rows($pedido_result) === 0) {
                    throw new Exception("Pedido não encontrado");
                }
                $pedido = mysqli_fetch_assoc($pedido_result);

                // Verificar se o valor pago é suficiente
                if ($valor_pago < $pedido['total']) {
                    throw new Exception("O valor pago é menor que o total do pedido.");
                }

                // Atualizar status do pedido
                $update_pedido = "UPDATE pedidos SET status = 'finalizado', status_pagamento = 'pago' WHERE id = '$pedido_id'";
                if (!mysqli_query($mysqli, $update_pedido)) {
                    throw new Exception("Erro ao finalizar pedido: " . mysqli_error($mysqli));
                }

                // Criar venda
                $venda_query = "
                    INSERT INTO vendas (
                        usuario_id, pedido_id, total, valor_final, metodo_pagamento,
                        status, status_pagamento, caixa_id, troco, troco_para
                    ) VALUES (
                        '" . $_SESSION['usuario_id'] . "',
                        '$pedido_id',
                        '" . $pedido['total'] . "',
                        '" . $pedido['total'] . "',
                        '$metodo_pagamento',
                        'concluida',
                        'pago',
                        " . ($caixa_id ? "'$caixa_id'" : "NULL") . ",
                        '$troco',
                        '$valor_pago'
                    )";
                
                if (!mysqli_query($mysql, $venda_query)) {
                    throw new Exception("Erro ao criar venda: " . mysqli_error($mysql));
                }
                $venda_id = mysqli_insert_id($mysql);

                // Inserir itens da venda
                $itens_pedido = "SELECT * FROM itens_pedido WHERE pedido_id = '$pedido_id'";
                $itens_result = mysqli_query($mysqli, $itens_pedido);
                
                while ($item = mysqli_fetch_assoc($itens_result)) {
                    $item_venda_query = "
                        INSERT INTO itens_venda (
                            venda_id, produto_id, quantidade, preco_unitario, subtotal
                        ) VALUES (
                            '$venda_id',
                            '" . $item['produto_id'] . "',
                            '" . $item['quantidade'] . "',
                            '" . $item['preco_unitario'] . "',
                            '" . $item['subtotal'] . "'
                        )";
                    
                    if (!mysqli_query($mysqli, $item_venda_query)) {
                        throw new Exception("Erro ao inserir item da venda: " . mysqli_error($mysqli));
                    }
                }

                // Registrar pagamento
                $pagamento_query = "
                    INSERT INTO pagamentos (
                        venda_id, pedido_id, valor, metodo_pagamento, status, troco
                    ) VALUES (
                        '$venda_id',
                        '$pedido_id',
                        '" . $pedido['total'] . "',
                        '$metodo_pagamento',
                        'concluido',
                        '$troco'
                    )";
                
                if (!mysqli_query($mysqli, $pagamento_query)) {
                    throw new Exception("Erro ao registrar pagamento: " . mysqli_error($mysqli));
                }

                // Atualizar caixa se estiver aberto
                if ($caixa_aberto) {
                    // Atualizar saldo do caixa
                    $update_caixa = "
                        UPDATE caixas 
                        SET saldo_atual = saldo_atual + '" . $pedido['total'] . "', 
                            total_vendas = total_vendas + '" . $pedido['total'] . "' 
                        WHERE id = '$caixa_id'
                    ";
                    if (!mysqli_query($mysqli, $update_caixa)) {
                        throw new Exception("Erro ao atualizar caixa: " . mysqli_error($mysqli));
                    }

                    // Registrar movimentação no caixa
                    $movimento_query = "
                        INSERT INTO movimentacoes_caixa (
                            caixa_id, tipo, categoria, descricao, valor, 
                            metodo_pagamento_id, usuario_id
                        ) VALUES (
                            '$caixa_id',
                            'entrada',
                            'venda',
                            'Venda do Pedido #" . $pedido['numero_pedido'] . "',
                            '" . $pedido['total'] . "',
                            '" . $pedido['metodo_pagamento_id'] . "',
                            '" . $_SESSION['usuario_id'] . "'
                        )";
                    
                    if (!mysqli_query($mysqli, $movimento_query)) {
                        throw new Exception("Erro ao registrar movimentação: " . mysqli_error($mysqli));
                    }
                }

                // Liberar mesa se for pedido de mesa
                if ($pedido['tipo_pedido'] === 'mesa' && $pedido['mesa_id']) {
                    $update_mesa = "UPDATE mesas SET status = 'disponivel' WHERE id = '" . $pedido['mesa_id'] . "'";
                    if (!mysqli_query($mysqli, $update_mesa)) {
                        throw new Exception("Erro ao liberar mesa: " . mysqli_error($mysqli));
                    }
                }

                $_SESSION['success'] = "Pagamento confirmado e pedido finalizado!";
                break;

            case 'cancelar_pedido':
                // Obter dados do pedido
                $pedido_query = "SELECT * FROM pedidos WHERE id = '$pedido_id'";
                $pedido_result = mysqli_query($mysqli, $pedido_query);
                if (mysqli_num_rows($pedido_result) === 0) {
                    throw new Exception("Pedido não encontrado");
                }
                $pedido = mysqli_fetch_assoc($pedido_result);

                // Atualizar status do pedido
                $update_pedido = "UPDATE pedidos SET status = 'cancelado' WHERE id = '$pedido_id'";
                if (!mysqli_query($mysqli, $update_pedido)) {
                    throw new Exception("Erro ao cancelar pedido: " . mysqli_error($mysqli));
                }

                // Devolver produtos ao estoque
                $itens_pedido = "SELECT * FROM itens_pedido WHERE pedido_id = '$pedido_id'";
                $itens_result = mysqli_query($mysqli, $itens_pedido);
                
                while ($item = mysqli_fetch_assoc($itens_result)) {
                    $update_estoque = "
                        UPDATE produtos 
                        SET quantidade_estoque = quantidade_estoque + '" . $item['quantidade'] . "' 
                        WHERE id = '" . $item['produto_id'] . "'
                    ";
                    if (!mysqli_query($mysqli, $update_estoque)) {
                        throw new Exception("Erro ao devolver estoque: " . mysqli_error($mysqli));
                    }

                    // Registrar movimentação de estoque (devolução)
                    $movimentacao_query = "
                        INSERT INTO movimentacoes_estoque (
                            produto_id, tipo_movimentacao, quantidade, motivo, usuario_id
                        ) VALUES (
                            '" . $item['produto_id'] . "',
                            'devolucao',
                            '" . $item['quantidade'] . "',
                            'Cancelamento do Pedido #" . $pedido['numero_pedido'] . "',
                            '" . $_SESSION['usuario_id'] . "'
                        )";
                    
                    if (!mysqli_query($mysqli, $movimentacao_query)) {
                        throw new Exception("Erro ao registrar devolução: " . mysqli_error($mysqli));
                    }
                }

                // Liberar mesa se for pedido de mesa
                if ($pedido['tipo_pedido'] === 'mesa' && $pedido['mesa_id']) {
                    $update_mesa = "UPDATE mesas SET status = 'disponivel' WHERE id = '" . $pedido['mesa_id'] . "'";
                    if (!mysqli_query($mysqli, $update_mesa)) {
                        throw new Exception("Erro ao liberar mesa: " . mysqli_error($mysqli));
                    }
                }

                $_SESSION['success'] = "Pedido cancelado com sucesso!";
                break;

            default:
                throw new Exception("Ação não reconhecida.");
        }

        mysqli_commit($mysqli);
        header("Location: receber_pedidos.php");
        exit();

    } catch (Exception $e) {
        mysqli_rollback($mysqli);
        $_SESSION['error'] = "Erro ao processar ação: " . $e->getMessage();
        header("Location: receber_pedidos.php");
        exit();
    }
}

// Obter pedidos
$status_filter = $_GET['status'] ?? 'pendente';
$query_conditions = "WHERE p.status != 'finalizado' AND p.status != 'cancelado'";

if ($status_filter !== 'todos') {
    $query_conditions .= " AND p.status = '$status_filter'";
}

$pedidos_query = "
    SELECT p.*, m.numero as mesa_numero, c.nome as cliente_nome, mp.nome as metodo_pagamento_nome
    FROM pedidos p
    LEFT JOIN mesas m ON p.mesa_id = m.id
    LEFT JOIN clientes c ON p.cliente_id = c.id
    LEFT JOIN metodos_pagamento mp ON p.metodo_pagamento_id = mp.id
    $query_conditions
    ORDER BY p.created_at DESC
";

$pedidos_result = mysqli_query($mysqli, $pedidos_query);
$pedidos = [];

if ($pedidos_result) {
    while ($pedido = mysqli_fetch_assoc($pedidos_result)) {
        // Obter itens do pedido
        $itens_query = "
            SELECT ip.*, pr.nome as produto_nome, pr.unidade_medida
            FROM itens_pedido ip
            JOIN produtos pr ON ip.produto_id = pr.id
            WHERE ip.pedido_id = '" . $pedido['id'] . "'
        ";
        $itens_result = mysqli_query($mysqli, $itens_query);
        $pedido['itens'] = [];
        
        if ($itens_result) {
            while ($item = mysqli_fetch_assoc($itens_result)) {
                $pedido['itens'][] = $item;
            }
        }
        
        $pedidos[] = $pedido;
    }
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receber Pedidos - Sistema Mercearia</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        .pedido-card {
            border-left: 4px solid #007bff;
            margin-bottom: 20px;
            transition: all 0.3s ease;
        }
        .pedido-card.pronto {
            border-left-color: #28a745;
            background-color: #f8fff9;
        }
        .pedido-card.preparando {
            border-left-color: #ffc107;
            background-color: #fffef0;
        }
        .pedido-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
        .status-badge {
            font-size: 0.8em;
            padding: 4px 8px;
        }
        .item-list {
            max-height: 200px;
            overflow-y: auto;
        }
        .action-buttons {
            display: flex;
            gap: 5px;
            flex-wrap: wrap;
        }
    </style>
</head>
<body>
    <div class="container-fluid py-4">
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                        <h4 class="mb-0"><i class="bi bi-list-check"></i> Receber e Confirmar Pedidos</h4>
                        <div class="btn-group">
                            <a href="?status=todos" class="btn btn-sm <?= $status_filter === 'todos' ? 'btn-warning' : 'btn-light' ?>">Todos</a>
                            <a href="?status=pendente" class="btn btn-sm <?= $status_filter === 'pendente' ? 'btn-warning' : 'btn-light' ?>">Pendentes</a>
                            <a href="?status=preparando" class="btn btn-sm <?= $status_filter === 'preparando' ? 'btn-warning' : 'btn-light' ?>">Preparando</a>
                            <a href="?status=pronto" class="btn btn-sm <?= $status_filter === 'pronto' ? 'btn-warning' : 'btn-light' ?>">Prontos</a>
                        </div>
                    </div>
                    <div class="card-body">
                        <?php if (isset($_SESSION['error'])): ?>
                            <div class="alert alert-danger"><?= $_SESSION['error'] ?></div>
                            <?php unset($_SESSION['error']); ?>
                        <?php endif; ?>

                        <?php if (isset($_SESSION['success'])): ?>
                            <div class="alert alert-success"><?= $_SESSION['success'] ?></div>
                            <?php unset($_SESSION['success']); ?>
                        <?php endif; ?>

                        <?php if (!$caixa_aberto): ?>
                            <div class="alert alert-warning">
                                <i class="bi bi-exclamation-triangle"></i>
                                <strong>Atenção:</strong> Não há caixa aberto. Algumas funcionalidades podem estar limitadas.
                                <a href="abrir_caixa.php" class="alert-link">Abrir caixa</a>
                            </div>
                        <?php endif; ?>

                        <div class="row">
                            <?php if (empty($pedidos)): ?>
                                <div class="col-12">
                                    <div class="alert alert-info text-center">
                                        <i class="bi bi-info-circle"></i>
                                        Nenhum pedido encontrado para o status selecionado.
                                    </div>
                                </div>
                            <?php else: ?>
                                <?php foreach ($pedidos as $pedido): ?>
                                    <div class="col-md-6 col-lg-4">
                                        <div class="card pedido-card <?= $pedido['status'] ?>">
                                            <div class="card-header">
                                                <div class="d-flex justify-content-between align-items-center">
                                                    <h6 class="mb-0">Pedido #<?= $pedido['numero_pedido'] ?></h6>
                                                    <span class="badge status-badge bg-<?= 
                                                        $pedido['status'] === 'pronto' ? 'success' : 
                                                        ($pedido['status'] === 'preparando' ? 'warning' : 'primary')
                                                    ?>">
                                                        <?= ucfirst($pedido['status']) ?>
                                                    </span>
                                                </div>
                                            </div>
                                            <div class="card-body">
                                                <div class="mb-2">
                                                    <strong>Cliente:</strong> <?= htmlspecialchars($pedido['cliente']) ?><br>
                                                    <?php if ($pedido['mesa_numero']): ?>
                                                        <strong>Mesa:</strong> <?= $pedido['mesa_numero'] ?><br>
                                                    <?php endif; ?>
                                                    <strong>Tipo:</strong> <?= ucfirst($pedido['tipo_pedido']) ?><br>
                                                    <strong>Pagamento:</strong> <?= $pedido['metodo_pagamento_nome'] ?><br>
                                                    <strong>Data:</strong> <?= date('d/m/Y H:i', strtotime($pedido['created_at'])) ?>
                                                </div>

                                                <div class="item-list mb-3">
                                                    <strong>Itens:</strong>
                                                    <?php foreach ($pedido['itens'] as $item): ?>
                                                        <div class="d-flex justify-content-between border-bottom py-1">
                                                            <span><?= $item['quantidade'] ?>x <?= htmlspecialchars($item['produto_nome']) ?></span>
                                                            <span><?= number_format($item['subtotal'], 2, ',', '.') ?> MT</span>
                                                        </div>
                                                    <?php endforeach; ?>
                                                </div>

                                                <div class="d-flex justify-content-between align-items-center mb-3">
                                                    <strong>Total:</strong>
                                                    <h5 class="mb-0 text-primary"><?= number_format($pedido['total'], 2, ',', '.') ?> MT</h5>
                                                </div>

                                                <?php if ($pedido['observacoes']): ?>
                                                    <div class="alert alert-light border">
                                                        <strong>Observações:</strong><br>
                                                        <?= nl2br(htmlspecialchars($pedido['observacoes'])) ?>
                                                    </div>
                                                <?php endif; ?>

                                                <div class="action-buttons">
                                                    <?php if ($pedido['status'] === 'pendente' || $pedido['status'] === 'preparando'): ?>
                                                        <form method="POST" class="d-inline">
                                                            <input type="hidden" name="pedido_id" value="<?= $pedido['id'] ?>">
                                                            <input type="hidden" name="action" value="marcar_pronto">
                                                            <button type="submit" class="btn btn-success btn-sm">
                                                                <i class="bi bi-check-lg"></i> Marcar Pronto
                                                            </button>
                                                        </form>
                                                    <?php endif; ?>

                                                    <?php if ($pedido['status'] === 'pronto'): ?>
                                                        <button type="button" class="btn btn-primary btn-sm" 
                                                                data-bs-toggle="modal" 
                                                                data-bs-target="#pagamentoModal"
                                                                data-pedido-id="<?= $pedido['id'] ?>"
                                                                data-pedido-total="<?= $pedido['total'] ?>"
                                                                data-pedido-numero="<?= $pedido['numero_pedido'] ?>">
                                                            <i class="bi bi-credit-card"></i> Confirmar Pagamento
                                                        </button>
                                                    <?php endif; ?>

                                                    <form method="POST" class="d-inline" onsubmit="return confirm('Tem certeza que deseja cancelar este pedido?');">
                                                        <input type="hidden" name="pedido_id" value="<?= $pedido['id'] ?>">
                                                        <input type="hidden" name="action" value="cancelar_pedido">
                                                        <button type="submit" class="btn btn-danger btn-sm">
                                                            <i class="bi bi-x-circle"></i> Cancelar
                                                        </button>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal de Pagamento -->
    <div class="modal fade" id="pagamentoModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Confirmar Pagamento</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" id="pagamentoForm">
                    <div class="modal-body">
                        <input type="hidden" name="pedido_id" id="modal_pedido_id">
                        <input type="hidden" name="action" value="confirmar_pagamento">
                        
                        <div class="mb-3">
                            <label class="form-label">Número do Pedido</label>
                            <input type="text" class="form-control" id="modal_pedido_numero" readonly>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Total do Pedido</label>
                            <input type="text" class="form-control" id="modal_pedido_total" readonly>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Valor Pago *</label>
                            <input type="number" class="form-control" name="valor_pago" id="valor_pago" step="0.01" min="0" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Troco</label>
                            <input type="text" class="form-control" id="troco" readonly>
                            <input type="hidden" name="troco" id="troco_hidden">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Método de Pagamento *</label>
                            <select class="form-select" name="metodo_pagamento" required>
                                <option value="dinheiro">Dinheiro</option>
                                <option value="cartao_credito">Cartão de Crédito</option>
                                <option value="cartao_debito">Cartão de Débito</option>
                                <option value="pix">PIX</option>
                                <option value="transferencia">Transferência</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Confirmar Pagamento</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Modal de pagamento
            const pagamentoModal = document.getElementById('pagamentoModal');
            pagamentoModal.addEventListener('show.bs.modal', function(event) {
                const button = event.relatedTarget;
                const pedidoId = button.getAttribute('data-pedido-id');
                const pedidoTotal = parseFloat(button.getAttribute('data-pedido-total'));
                const pedidoNumero = button.getAttribute('data-pedido-numero');
                
                document.getElementById('modal_pedido_id').value = pedidoId;
                document.getElementById('modal_pedido_numero').value = pedidoNumero;
                document.getElementById('modal_pedido_total').value = pedidoTotal.toFixed(2).replace('.', ',') + ' MT';
                
                // Resetar campos
                document.getElementById('valor_pago').value = '';
                document.getElementById('troco').value = '0,00 MT';
                document.getElementById('troco_hidden').value = 0;
            });

            // Calcular troco
            document.getElementById('valor_pago').addEventListener('input', function() {
                const valorPago = parseFloat(this.value) || 0;
                const totalPedido = parseFloat(document.getElementById('modal_pedido_total').value.replace(' MT', '').replace(',', '.')) || 0;
                const troco = Math.max(0, valorPago - totalPedido);
                
                document.getElementById('troco').value = troco.toFixed(2).replace('.', ',') + ' MT';
                document.getElementById('troco_hidden').value = troco;
            });

            // Validar formulário de pagamento
            document.getElementById('pagamentoForm').addEventListener('submit', function(e) {
                const valorPago = parseFloat(document.getElementById('valor_pago').value) || 0;
                const totalPedido = parseFloat(document.getElementById('modal_pedido_total').value.replace(' MT', '').replace(',', '.')) || 0;
                
                if (valorPago < totalPedido) {
                    e.preventDefault();
                    alert('O valor pago não pode ser menor que o total do pedido!');
                    return false;
                }
            });
        });
    </script>
</body>
</html>