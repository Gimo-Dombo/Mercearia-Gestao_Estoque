<?php
session_start();
include '../../Conexao-e-Acesso-Seguranca/conexao.php';

// Verificar autenticação
if (!isset($_SESSION['usuario_id'])) {
    header("Location: ../../login.php");
    exit();
}

// Verificar se o ID do pedido foi fornecido
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: caixa_balcao.php?erro=Pedido não especificado");
    exit();
}

$pedido_id = (int)$_GET['id'];
$usuario_id = $_SESSION['usuario_id'];
$usuario_nome = $_SESSION['usuario_nome'] ?? 'Operador';

// Obter detalhes do pedido
$query_pedido = "
    SELECT p.*, 
           u.nome as responsavel_nome,
           m.numero as mesa_numero,
           m.nome as mesa_nome,
           m.capacidade as mesa_capacidade
    FROM pedidos p
    LEFT JOIN usuarios u ON p.responsavel_id = u.id
    LEFT JOIN mesas m ON p.mesa_id = m.id
    WHERE p.id = ?
";

$stmt_pedido = $mysqli->prepare($query_pedido);
$stmt_pedido->bind_param("i", $pedido_id);
$stmt_pedido->execute();
$pedido = $stmt_pedido->get_result()->fetch_assoc();

if (!$pedido) {
    header("Location: caixa_balcao.php?erro=Pedido não encontrado");
    exit();
}

// Obter itens do pedido
$query_itens = "
    SELECT 
        pi.*,
        CASE 
            WHEN pi.origem = 'cardapio_dia' THEN cd.nome
            WHEN pi.origem = 'cardapio_bar' THEN cb.nome
        END as item_nome,
        CASE 
            WHEN pi.origem = 'cardapio_dia' THEN cd.categoria
            WHEN pi.origem = 'cardapio_bar' THEN cb.categoria
        END as item_categoria
    FROM pedido_itens pi
    LEFT JOIN cardapio_dia cd ON pi.origem = 'cardapio_dia' AND pi.produto_id = cd.id
    LEFT JOIN cardapio_bar cb ON pi.origem = 'cardapio_bar' AND pi.produto_id = cb.id
    WHERE pi.pedido_id = ?
    ORDER BY pi.id
";

$stmt_itens = $mysqli->prepare($query_itens);
$stmt_itens->bind_param("i", $pedido_id);
$stmt_itens->execute();
$itens = $stmt_itens->get_result()->fetch_all(MYSQLI_ASSOC);

// Obter histórico de alterações
$query_historico = "
    SELECT l.*, u.nome as usuario_nome
    FROM logs_pedidos l
    LEFT JOIN usuarios u ON l.usuario_id = u.id
    WHERE l.pedido_id = ?
    ORDER BY l.data_log DESC
";

$stmt_historico = $mysqli->prepare($query_historico);
$stmt_historico->bind_param("i", $pedido_id);
$stmt_historico->execute();
$historico = $stmt_historico->get_result()->fetch_all(MYSQLI_ASSOC);

// Processar ações
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['atualizar_status'])) {
        $novo_status = $mysqli->real_escape_string($_POST['novo_status']);
        $observacao = $mysqli->real_escape_string($_POST['observacao_status'] ?? '');
        
        // Atualizar status do pedido
        $query_update = "UPDATE pedidos SET status = ?, data_atualizacao = NOW() WHERE id = ?";
        $stmt_update = $mysqli->prepare($query_update);
        $stmt_update->bind_param("si", $novo_status, $pedido_id);
        
        if ($stmt_update->execute()) {
            // Registrar no histórico
            $acao = "Status alterado para: " . ucfirst($novo_status);
            if (!empty($observacao)) {
                $acao .= " - Observação: " . $observacao;
            }
            
            $query_log = "INSERT INTO logs_pedidos (pedido_id, usuario_id, acao, data_log) VALUES (?, ?, ?, NOW())";
            $stmt_log = $mysqli->prepare($query_log);
            $stmt_log->bind_param("iis", $pedido_id, $usuario_id, $acao);
            $stmt_log->execute();
            
            header("Location: detalhes_pedido.php?id=$pedido_id&sucesso=Status atualizado com sucesso");
            exit();
        } else {
            $erro = "Erro ao atualizar status: " . $mysqli->error;
        }
    }
    
    if (isset($_POST['adicionar_observacao'])) {
        $observacao = $mysqli->real_escape_string($_POST['nova_observacao']);
        
        if (!empty($observacao)) {
            // Atualizar observações do pedido
            $query_obs = "UPDATE pedidos SET observacoes = CONCAT(IFNULL(observacoes, ''), ?), data_atualizacao = NOW() WHERE id = ?";
            $observacao_formatada = "\n[" . date('d/m/Y H:i') . "] " . $usuario_nome . ": " . $observacao;
            
            $stmt_obs = $mysqli->prepare($query_obs);
            $stmt_obs->bind_param("si", $observacao_formatada, $pedido_id);
            
            if ($stmt_obs->execute()) {
                // Registrar no histórico
                $acao = "Observação adicionada: " . substr($observacao, 0, 50) . (strlen($observacao) > 50 ? "..." : "");
                
                $query_log = "INSERT INTO logs_pedidos (pedido_id, usuario_id, acao, data_log) VALUES (?, ?, ?, NOW())";
                $stmt_log = $mysqli->prepare($query_log);
                $stmt_log->bind_param("iis", $pedido_id, $usuario_id, $acao);
                $stmt_log->execute();
                
                header("Location: detalhes_pedido.php?id=$pedido_id&sucesso=Observação adicionada com sucesso");
                exit();
            } else {
                $erro = "Erro ao adicionar observação: " . $mysqli->error;
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detalhes do Pedido #<?= $pedido['codigo_pedido'] ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background-color: #f8f9fa;
        }
        .card {
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            margin-bottom: 20px;
        }
        .card-header {
            background-color: #f1f1f1;
            border-bottom: 1px solid #ddd;
            padding: 15px 20px;
            border-radius: 10px 10px 0 0 !important;
        }
        .badge-status {
            font-size: 0.9rem;
            padding: 6px 10px;
        }
        .item-list {
            border-left: 4px solid #0d6efd;
        }
        .timeline {
            position: relative;
            padding-left: 30px;
        }
        .timeline::before {
            content: '';
            position: absolute;
            left: 10px;
            top: 0;
            bottom: 0;
            width: 2px;
            background-color: #ddd;
        }
        .timeline-item {
            position: relative;
            padding-bottom: 20px;
        }
        .timeline-item::before {
            content: '';
            position: absolute;
            left: -30px;
            top: 5px;
            width: 12px;
            height: 12px;
            border-radius: 50%;
            background-color: #0d6efd;
            border: 2px solid #fff;
        }
    </style>
</head>
<body>
    <div class="container py-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="h3">
                <i class="fas fa-receipt"></i> Detalhes do Pedido #<?= $pedido['codigo_pedido'] ?>
            </h1>
            <a href="caixa_balcao.php" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left"></i> Voltar
            </a>
        </div>

        <?php if (isset($_GET['sucesso'])): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> <?= htmlspecialchars($_GET['sucesso']) ?>
            </div>
        <?php endif; ?>

        <?php if (isset($erro)): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($erro) ?>
            </div>
        <?php endif; ?>

        <div class="row">
            <!-- Coluna esquerda -->
            <div class="col-md-8">
                <!-- Informações do pedido -->
                <div class="card mb-4">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h2 class="h5 mb-0">Informações do Pedido</h2>
                        <span class="badge badge-status bg-<?= 
                            $pedido['status'] == 'pendente' ? 'warning' : 
                            ($pedido['status'] == 'confirmado' ? 'success' : 
                            ($pedido['status'] == 'cancelado' ? 'danger' : 'info')) 
                        ?>">
                            <?= ucfirst($pedido['status']) ?>
                        </span>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <p><strong>Cliente:</strong> <?= htmlspecialchars($pedido['nome_cliente']) ?></p>
                                <p><strong>Telefone:</strong> <?= htmlspecialchars($pedido['cliente_telefone']) ?></p>
                                <p><strong>Tipo de Pedido:</strong> <?= ucfirst($pedido['tipo_pedido']) ?></p>
                                
                                <?php if ($pedido['tipo_pedido'] == 'mesa' && $pedido['mesa_numero']): ?>
                                    <p>
                                        <strong>Mesa:</strong> 
                                        <?= $pedido['mesa_numero'] ?> - <?= $pedido['mesa_nome'] ?> 
                                        (Capacidade: <?= $pedido['mesa_capacidade'] ?>)
                                    </p>
                                <?php endif; ?>
                            </div>
                            <div class="col-md-6">
                                <p><strong>Data/Hora:</strong> <?= date('d/m/Y H:i', strtotime($pedido['data_pedido'])) ?></p>
                                <p><strong>Responsável:</strong> <?= htmlspecialchars($pedido['responsavel_nome'] ?? 'Sistema') ?></p>
                                <p><strong>Método de Pagamento:</strong> 
                                    <?= $pedido['metodo_pagamento'] ? ucfirst(str_replace('_', ' ', $pedido['metodo_pagamento'])) : 'Não definido' ?>
                                </p>
                                <?php if ($pedido['status'] == 'confirmado'): ?>
                                    <p><strong>Confirmado em:</strong> <?= date('d/m/Y H:i', strtotime($pedido['data_confirmacao'])) ?></p>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <hr>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <p><strong>Valor Total:</strong> MZN <?= number_format($pedido['valor_total'], 2, ',', '.') ?></p>
                                <?php if ($pedido['desconto'] > 0): ?>
                                    <p><strong>Desconto:</strong> -MZN <?= number_format($pedido['desconto'], 2, ',', '.') ?></p>
                                <?php endif; ?>
                                <?php if ($pedido['acrescimo'] > 0): ?>
                                    <p><strong>Acréscimo:</strong> +MZN <?= number_format($pedido['acrescimo'], 2, ',', '.') ?></p>
                                <?php endif; ?>
                            </div>
                            <div class="col-md-6">
                                <p><strong>Valor Final:</strong> MZN <?= number_format($pedido['valor_final'] ?? $pedido['valor_total'], 2, ',', '.') ?></p>
                                <?php if ($pedido['taxa_entrega'] > 0): ?>
                                    <p><strong>Taxa de Entrega:</strong> MZN <?= number_format($pedido['taxa_entrega'], 2, ',', '.') ?></p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Itens do pedido -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h2 class="h5 mb-0">Itens do Pedido</h2>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Item</th>
                                        <th>Quantidade</th>
                                        <th>Preço Unitário</th>
                                        <th>Subtotal</th>
                                        <th>Origem</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($itens as $item): ?>
                                    <tr>
                                        <td>
                                            <?= htmlspecialchars($item['item_nome']) ?>
                                            <?php if (!empty($item['observacoes'])): ?>
                                                <br><small class="text-muted">Obs: <?= htmlspecialchars($item['observacoes']) ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= $item['quantidade'] ?></td>
                                        <td>MZN <?= number_format($item['preco_unitario'], 2, ',', '.') ?></td>
                                        <td>MZN <?= number_format($item['preco_total'], 2, ',', '.') ?></td>
                                        <td>
                                            <span class="badge bg-<?= $item['origem'] == 'cardapio_dia' ? 'primary' : 'secondary' ?>">
                                                <?= ucfirst(str_replace('_', ' ', $item['origem'])) ?>
                                            </span>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                                <tfoot class="table-light">
                                    <tr>
                                        <th colspan="3">Total</th>
                                        <th colspan="2">MZN <?= number_format($pedido['valor_total'], 2, ',', '.') ?></th>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Observações -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h2 class="h5 mb-0">Observações</h2>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($pedido['observacoes'])): ?>
                            <div class="bg-light p-3 rounded">
                                <?= nl2br(htmlspecialchars($pedido['observacoes'])) ?>
                            </div>
                        <?php else: ?>
                            <p class="text-muted">Nenhuma observação registrada.</p>
                        <?php endif; ?>
                        
                        <hr>
                        
                        <form method="POST">
                            <div class="mb-3">
                                <label for="nova_observacao" class="form-label">Adicionar Observação</label>
                                <textarea class="form-control" id="nova_observacao" name="nova_observacao" rows="3"></textarea>
                            </div>
                            <button type="submit" name="adicionar_observacao" class="btn btn-primary">
                                <i class="fas fa-plus"></i> Adicionar
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Coluna direita -->
            <div class="col-md-4">
                <!-- Ações do pedido -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h2 class="h5 mb-0">Ações</h2>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <div class="mb-3">
                                <label for="novo_status" class="form-label">Alterar Status</label>
                                <select class="form-select" id="novo_status" name="novo_status" required>
                                    <option value="pendente" <?= $pedido['status'] == 'pendente' ? 'selected' : '' ?>>Pendente</option>
                                    <option value="confirmado" <?= $pedido['status'] == 'confirmado' ? 'selected' : '' ?>>Confirmado</option>
                                    <option value="preparando" <?= $pedido['status'] == 'preparando' ? 'selected' : '' ?>>Preparando</option>
                                    <option value="pronto" <?= $pedido['status'] == 'pronto' ? 'selected' : '' ?>>Pronto</option>
                                    <option value="entregue" <?= $pedido['status'] == 'entregue' ? 'selected' : '' ?>>Entregue</option>
                                    <option value="cancelado" <?= $pedido['status'] == 'cancelado' ? 'selected' : '' ?>>Cancelado</option>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label for="observacao_status" class="form-label">Observação (opcional)</label>
                                <textarea class="form-control" id="observacao_status" name="observacao_status" rows="2"></textarea>
                            </div>
                            <button type="submit" name="atualizar_status" class="btn btn-primary w-100">
                                <i class="fas fa-sync-alt"></i> Atualizar Status
                            </button>
                        </form>
                        
                        <hr>
                        
                        <?php if ($pedido['status'] != 'confirmado'): ?>
                            <a href="registrar_pagamento.php?id=<?= $pedido['id'] ?>" class="btn btn-success w-100 mb-2">
                                <i class="fas fa-money-bill-wave"></i> Registrar Pagamento
                            </a>
                        <?php endif; ?>
                        
                        <?php if ($pedido['status'] != 'cancelado'): ?>
                            <button class="btn btn-danger w-100" data-bs-toggle="modal" data-bs-target="#modalCancelar">
                                <i class="fas fa-times"></i> Cancelar Pedido
                            </button>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Histórico do pedido -->
                <div class="card">
                    <div class="card-header">
                        <h2 class="h5 mb-0">Histórico de Alterações</h2>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($historico)): ?>
                            <div class="timeline">
                                <?php foreach ($historico as $registro): ?>
                                    <div class="timeline-item mb-3">
                                        <div class="d-flex justify-content-between">
                                            <strong><?= htmlspecialchars($registro['usuario_nome'] ?? 'Sistema') ?></strong>
                                            <small class="text-muted"><?= date('d/m H:i', strtotime($registro['data_log'])) ?></small>
                                        </div>
                                        <p class="mb-0"><?= htmlspecialchars($registro['acao']) ?></p>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <p class="text-muted">Nenhuma alteração registrada.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Cancelar Pedido -->
    <div class="modal fade" id="modalCancelar" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Cancelar Pedido</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" action="cancelar_pedido.php">
                    <div class="modal-body">
                        <input type="hidden" name="pedido_id" value="<?= $pedido['id'] ?>">
                        
                        <div class="mb-3">
                            <label for="motivo_cancelamento" class="form-label">Motivo do Cancelamento</label>
                            <select class="form-select" id="motivo_cancelamento" name="motivo_cancelamento" required>
                                <option value="">Selecione um motivo...</option>
                                <option value="Cliente desistiu">Cliente desistiu</option>
                                <option value="Falta de ingredientes">Falta de ingredientes</option>
                                <option value="Problema no pagamento">Problema no pagamento</option>
                                <option value="Erro no pedido">Erro no pedido</option>
                                <option value="Outro">Outro</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label for="detalhes_cancelamento" class="form-label">Detalhes (opcional)</label>
                            <textarea class="form-control" id="detalhes_cancelamento" name="detalhes_cancelamento" rows="3"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fechar</button>
                        <button type="submit" name="cancelar_pedido" class="btn btn-danger">
                            <i class="fas fa-times"></i> Confirmar Cancelamento
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        $(document).ready(function() {
            // Ativar tooltips
            $('[data-bs-toggle="tooltip"]').tooltip();
            
            // Confirmar ações importantes
            $('form').on('submit', function() {
                const action = $(this).find('button[type="submit"]').attr('name');
                
                if (action === 'cancelar_pedido') {
                    return confirm('Tem certeza que deseja cancelar este pedido? Esta ação não pode ser desfeita.');
                }
                
                return true;
            });
        });
    </script>
</body>
</html>