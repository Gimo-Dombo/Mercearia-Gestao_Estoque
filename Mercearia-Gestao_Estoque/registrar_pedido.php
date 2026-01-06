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

if (!$caixa_aberto) {
    $_SESSION['error'] = "Não há caixa aberto. Abra um caixa antes de registrar pedidos.";
    header("Location: abrir_caixa.php");
    exit();
}

// Obter dados para o formulário
$mesas_result = mysqli_query($mysqli, "SELECT id, numero, status FROM mesas WHERE status IN ('disponivel', 'livre')");
$clientes_result = mysqli_query($mysqli, "SELECT id, nome, telefone FROM clientes WHERE status = 'ativo'");
$produtos_result = mysqli_query($mysqli, "SELECT id, nome, preco_venda, quantidade_estoque, unidade_medida FROM produtos WHERE ativo = 1 AND quantidade_estoque > 0");
$metodos_pagamento_result = mysqli_query($mysqli, "SELECT id, nome FROM metodos_pagamento WHERE ativo = 1");

// Verificar se as queries foram bem sucedidas
if (!$mesas_result || !$clientes_result || !$produtos_result || !$metodos_pagamento_result) {
    die("Erro ao carregar dados: " . mysqli_error($mysqli));
}

// Processar o formulário de pedido
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Iniciar transação
    mysqli_begin_transaction($mysqli);

    try {
        // Dados do pedido
        $tipo_pedido = mysqli_real_escape_string($mysqli, $_POST['tipo_pedido']);
        $mesa_id = ($tipo_pedido === 'mesa' && !empty($_POST['mesa_id'])) ? mysqli_real_escape_string($mysqli, $_POST['mesa_id']) : 'NULL';
        $cliente_id = !empty($_POST['cliente_id']) ? mysqli_real_escape_string($mysqli, $_POST['cliente_id']) : 'NULL';
        $cliente_nome = mysqli_real_escape_string($mysqli, $_POST['cliente_nome'] ?? 'Cliente Não Identificado');
        $observacoes = mysqli_real_escape_string($mysqli, $_POST['observacoes'] ?? '');
        $metodo_pagamento_id = mysqli_real_escape_string($mysqli, $_POST['metodo_pagamento_id']);

        // Gerar número do pedido
        $numero_pedido = 'PED' . date('YmdHis') . rand(100, 999);

        // Calcular total e validar estoque
        $total = 0;
        $itens = [];
        $produtos_para_atualizar = [];

        // Validar estoque antes de processar
        if (isset($_POST['produto_id']) && is_array($_POST['produto_id'])) {
            foreach ($_POST['produto_id'] as $index => $produto_id) {
                if (!empty($produto_id) && isset($_POST['quantidade'][$index]) && isset($_POST['preco_unitario'][$index])) {
                    $quantidade = floatval($_POST['quantidade'][$index]);
                    $preco_unitario = floatval($_POST['preco_unitario'][$index]);
                    
                    if ($quantidade > 0 && $preco_unitario > 0) {
                        // Verificar estoque disponível
                        $estoque_query = "SELECT quantidade_estoque, nome FROM produtos WHERE id = '" . mysqli_real_escape_string($mysqli, $produto_id) . "' FOR UPDATE";
                        $estoque_result = mysqli_query($mysqli, $estoque_query);
                        
                        if ($estoque_result && mysqli_num_rows($estoque_result) > 0) {
                            $produto_data = mysqli_fetch_assoc($estoque_result);
                            
                            if ($produto_data['quantidade_estoque'] < $quantidade) {
                                throw new Exception("Estoque insuficiente para " . $produto_data['nome'] . ". Disponível: " . $produto_data['quantidade_estoque']);
                            }
                            
                            $subtotal = $quantidade * $preco_unitario;
                            $total += $subtotal;

                            $itens[] = [
                                'produto_id' => mysqli_real_escape_string($mysqli, $produto_id),
                                'quantidade' => $quantidade,
                                'preco_unitario' => $preco_unitario,
                                'subtotal' => $subtotal,
                                'saldo_anterior' => $produto_data['quantidade_estoque']
                            ];

                            // Armazenar produtos para atualização posterior
                            $produtos_para_atualizar[] = [
                                'id' => $produto_id,
                                'quantidade' => $quantidade,
                                'saldo_anterior' => $produto_data['quantidade_estoque']
                            ];
                        } else {
                            throw new Exception("Produto não encontrado ou inválido.");
                        }
                    }
                }
            }
        }

        if (empty($itens)) {
            throw new Exception("Nenhum item válido no pedido.");
        }

        // Inserir pedido
        $pedido_query = "
            INSERT INTO pedidos (
                mesa_id, usuario_id, cliente_id, cliente, tipo_pedido, 
                metodo_pagamento_id, total, observacoes, numero_pedido, status
            ) VALUES (
                $mesa_id, 
                '" . $_SESSION['usuario_id'] . "', 
                $cliente_id, 
                '$cliente_nome', 
                '$tipo_pedido', 
                '$metodo_pagamento_id', 
                '$total', 
                '$observacoes', 
                '$numero_pedido', 
                'pendente'
            )";

        if (!mysqli_query($mysqli, $pedido_query)) {
            throw new Exception("Erro ao inserir pedido: " . mysqli_error($mysqli));
        }

        $pedido_id = mysqli_insert_id($mysqli);

        // Inserir itens do pedido
        foreach ($itens as $item) {
            $item_query = "
                INSERT INTO itens_pedido (
                    pedido_id, produto_id, quantidade, preco_unitario, subtotal, status
                ) VALUES (
                    '$pedido_id', 
                    '" . $item['produto_id'] . "', 
                    '" . $item['quantidade'] . "', 
                    '" . $item['preco_unitario'] . "', 
                    '" . $item['subtotal'] . "', 
                    'pendente'
                )";

            if (!mysqli_query($mysqli, $item_query)) {
                throw new Exception("Erro ao inserir item: " . mysqli_error($mysqli));
            }
        }

        // ATUALIZAR ESTOQUE APÓS inserir todos os itens (evita trigger recursivo)
        foreach ($produtos_para_atualizar as $produto) {
            $novo_saldo = $produto['saldo_anterior'] - $produto['quantidade'];
            
            // Atualizar estoque
            $update_estoque = "
                UPDATE produtos 
                SET quantidade_estoque = '$novo_saldo' 
                WHERE id = '" . $produto['id'] . "'
            ";
            
            if (!mysqli_query($mysqli, $update_estoque)) {
                throw new Exception("Erro ao atualizar estoque do produto ID " . $produto['id'] . ": " . mysqli_error($mysqli));
            }

            // Registrar movimentação de estoque
            $movimentacao_query = "
                INSERT INTO movimentacoes_estoque (
                    produto_id, tipo_movimentacao, quantidade, motivo, usuario_id,
                    saldo_anterior, saldo_atual, pedido_id
                ) VALUES (
                    '" . $produto['id'] . "', 
                    'saida', 
                    '" . $produto['quantidade'] . "', 
                    'Pedido #$numero_pedido', 
                    '" . $_SESSION['usuario_id'] . "', 
                    '" . $produto['saldo_anterior'] . "', 
                    '$novo_saldo',
                    '$pedido_id'
                )";

            if (!mysqli_query($mysqli, $movimentacao_query)) {
                // Não interromper o processo se a movimentação falhar
                error_log("Erro ao registrar movimentação de estoque: " . mysqli_error($mysqli));
            }
        }

        // Atualizar status da mesa se for pedido de mesa
        if ($tipo_pedido === 'mesa' && $mesa_id !== 'NULL') {
            $update_mesa = "UPDATE mesas SET status = 'ocupada' WHERE id = '$mesa_id'";
            if (!mysqli_query($mysqli, $update_mesa)) {
                throw new Exception("Erro ao atualizar mesa: " . mysqli_error($mysqli));
            }
        }

        // Criar notificação para a cozinha/bar
        $mensagem_notificacao = "Novo pedido #$numero_pedido - $cliente_nome - Total: " . number_format($total, 2, ',', '.') . " MT";
        $notificacao_query = "
            INSERT INTO notificacoes (usuario_id, titulo, mensagem, tipo, url, pedido_id)
            VALUES (
                '" . $_SESSION['usuario_id'] . "', 
                'Novo Pedido', 
                '$mensagem_notificacao', 
                'venda', 
                'ver_pedido.php?id=$pedido_id',
                '$pedido_id'
            )";

        if (!mysqli_query($mysqli, $notificacao_query)) {
            // Não interromper o processo se a notificação falhar
            error_log("Erro ao criar notificação: " . mysqli_error($mysqli));
        }

        // Tentar registrar movimentação no caixa (se a tabela existir)
        try {
            $movimentacao_caixa_query = "
                INSERT INTO movimentacoes_caixa (
                    caixa_id, tipo_movimentacao, valor, descricao, usuario_id, pedido_id
                ) VALUES (
                    '$caixa_id',
                    'entrada',
                    '$total',
                    'Venda - Pedido #$numero_pedido',
                    '" . $_SESSION['usuario_id'] . "',
                    '$pedido_id'
                )";

            if (mysqli_query($mysqli, $movimentacao_caixa_query)) {
                // Atualizar saldo do caixa se a movimentação foi bem sucedida
                $update_caixa_query = "
                    UPDATE caixas 
                    SET saldo_atual = saldo_atual + '$total',
                        total_vendas = COALESCE(total_vendas, 0) + '$total'
                    WHERE id = '$caixa_id'";

                if (!mysqli_query($mysqli, $update_caixa_query)) {
                    error_log("Erro ao atualizar caixa: " . mysqli_error($mysqli));
                }
            }
        } catch (Exception $e) {
            error_log("Erro na movimentação do caixa: " . $e->getMessage());
        }

        mysqli_commit($mysqli);

        $_SESSION['success'] = "Pedido #$numero_pedido registrado com sucesso!";
        header("Location: ver_pedido.php?id=$pedido_id");
        exit();

    } catch (Exception $e) {
        mysqli_rollback($mysqli);
        $_SESSION['error'] = "Erro ao registrar pedido: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrar Pedido - Sistema Mercearia</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        .product-item {
            border: 1px solid #dee2e6;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 10px;
            background: #f8f9fa;
            transition: all 0.3s ease;
        }
        .product-item:hover {
            background: #e9ecef;
            border-color: #007bff;
        }
        .total-section {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            border-radius: 12px;
            margin-top: 20px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        .tipo-pedido-section {
            display: none;
        }
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 5px 25px rgba(0,0,0,0.1);
        }
        .card-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px 15px 0 0 !important;
            padding: 1.5rem;
        }
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            border-radius: 8px;
        }
        .btn-success {
            background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
            border: none;
            border-radius: 8px;
        }
        .form-control, .form-select {
            border-radius: 8px;
            border: 1px solid #e2e8f0;
            padding: 0.75rem;
        }
        .form-control:focus, .form-select:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }
        .estoque-info {
            font-size: 0.8rem;
            color: #6c757d;
            margin-top: 0.25rem;
        }
        .alert {
            border-radius: 10px;
            border: none;
        }
        .breadcrumb {
            background: rgba(255, 255, 255, 0.9);
            border-radius: 10px;
            padding: 1rem;
        }
        .low-stock {
            color: #dc3545;
            font-weight: bold;
        }
        .enough-stock {
            color: #28a745;
        }
    </style>
</head>
<body>
    <div class="container-fluid py-4">
        <div class="row">
            <div class="col-12">
                <nav aria-label="breadcrumb" class="mb-4">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="dashboard.php" class="text-decoration-none"><i class="bi bi-house"></i> Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="pedidos.php" class="text-decoration-none"><i class="bi bi-list"></i> Pedidos</a></li>
                        <li class="breadcrumb-item active" aria-current="page"><i class="bi bi-cart-plus"></i> Novo Pedido</li>
                    </ol>
                </nav>
            </div>
        </div>

        <div class="row">
            <div class="col-md-10 mx-auto">
                <div class="card">
                    <div class="card-header">
                        <div class="d-flex justify-content-between align-items-center">
                            <h4 class="mb-0"><i class="bi bi-cart-plus"></i> Registrar Novo Pedido</h4>
                            <span class="badge bg-light text-dark">
                                <i class="bi bi-cash-coin"></i> Caixa: <?= number_format($caixa_data['saldo_atual'], 2, ',', '.') ?> MT
                            </span>
                        </div>
                    </div>
                    <div class="card-body">
                        <?php if (isset($_SESSION['error'])): ?>
                            <div class="alert alert-danger alert-dismissible fade show">
                                <i class="bi bi-exclamation-triangle"></i> <?= $_SESSION['error'] ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                            <?php unset($_SESSION['error']); ?>
                        <?php endif; ?>

                        <form method="POST" id="pedidoForm">
                            <!-- Tipo de Pedido -->
                            <div class="row mb-4">
                                <div class="col-md-6">
                                    <label class="form-label fw-bold">Tipo de Pedido *</label>
                                    <select class="form-select" name="tipo_pedido" id="tipo_pedido" required>
                                        <option value="">Selecione...</option>
                                        <option value="mesa">🍽️ Mesa</option>
                                        <option value="balcao">🥪 Balcão</option>
                                        <option value="delivery">🚚 Delivery</option>
                                        <option value="takeaway">📦 Takeaway</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-bold">Método de Pagamento *</label>
                                    <select class="form-select" name="metodo_pagamento_id" required>
                                        <?php 
                                        mysqli_data_seek($metodos_pagamento_result, 0);
                                        while ($metodo = mysqli_fetch_assoc($metodos_pagamento_result)): ?>
                                            <option value="<?= $metodo['id'] ?>">💳 <?= $metodo['nome'] ?></option>
                                        <?php endwhile; ?>
                                    </select>
                                </div>
                            </div>

                            <!-- Seção Mesa (aparece apenas para pedidos de mesa) -->
                            <div class="row mb-4 tipo-pedido-section" id="mesa_section">
                                <div class="col-md-6">
                                    <label class="form-label fw-bold">Mesa *</label>
                                    <select class="form-select" name="mesa_id" id="mesa_id">
                                        <option value="">Selecione a mesa...</option>
                                        <?php 
                                        mysqli_data_seek($mesas_result, 0);
                                        while ($mesa = mysqli_fetch_assoc($mesas_result)): ?>
                                            <option value="<?= $mesa['id'] ?>" data-status="<?= $mesa['status'] ?>">
                                                🪑 Mesa <?= $mesa['numero'] ?> (<?= $mesa['status'] ?>)
                                            </option>
                                        <?php endwhile; ?>
                                    </select>
                                </div>
                            </div>

                            <!-- Cliente -->
                            <div class="row mb-4">
                                <div class="col-md-6">
                                    <label class="form-label fw-bold">Cliente</label>
                                    <select class="form-select" name="cliente_id" id="cliente_id">
                                        <option value="">Selecione o cliente...</option>
                                        <?php 
                                        mysqli_data_seek($clientes_result, 0);
                                        while ($cliente = mysqli_fetch_assoc($clientes_result)): ?>
                                            <option value="<?= $cliente['id'] ?>" data-telefone="<?= $cliente['telefone'] ?>">
                                                👤 <?= $cliente['nome'] ?> - 📞 <?= $cliente['telefone'] ?>
                                            </option>
                                        <?php endwhile; ?>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-bold">Nome do Cliente *</label>
                                    <input type="text" class="form-control" name="cliente_nome" id="cliente_nome" value="Cliente Não Identificado" required>
                                </div>
                            </div>

                            <!-- Itens do Pedido -->
                            <div class="row mb-4">
                                <div class="col-12">
                                    <div class="d-flex justify-content-between align-items-center mb-3">
                                        <h5>🛒 Itens do Pedido</h5>
                                        <span class="badge bg-primary" id="total_itens">1 item</span>
                                    </div>
                                    <div id="itens_container">
                                        <div class="product-item">
                                            <div class="row align-items-end">
                                                <div class="col-md-5">
                                                    <label class="form-label">Produto *</label>
                                                    <select class="form-select produto-select" name="produto_id[]" required>
                                                        <option value="">Selecione o produto...</option>
                                                        <?php 
                                                        mysqli_data_seek($produtos_result, 0);
                                                        while ($produto = mysqli_fetch_assoc($produtos_result)): ?>
                                                            <option value="<?= $produto['id'] ?>" 
                                                                    data-preco="<?= $produto['preco_venda'] ?>"
                                                                    data-estoque="<?= $produto['quantidade_estoque'] ?>"
                                                                    data-unidade="<?= $produto['unidade_medida'] ?>">
                                                                📦 <?= $produto['nome'] ?> - 
                                                                <strong><?= number_format($produto['preco_venda'], 2, ',', '.') ?> MT</strong>
                                                            </option>
                                                        <?php endwhile; ?>
                                                    </select>
                                                    <div class="estoque-info" id="estoque_info_0">
                                                        Estoque disponível: <span class="fw-bold">0</span> <span id="unidade_0"></span>
                                                    </div>
                                                </div>
                                                <div class="col-md-2">
                                                    <label class="form-label">Quantidade *</label>
                                                    <input type="number" class="form-control quantidade" name="quantidade[]" min="0.001" step="0.001" required>
                                                </div>
                                                <div class="col-md-2">
                                                    <label class="form-label">Preço Unit. *</label>
                                                    <input type="number" class="form-control preco-unitario" name="preco_unitario[]" step="0.01" required>
                                                </div>
                                                <div class="col-md-2">
                                                    <label class="form-label">Subtotal</label>
                                                    <input type="text" class="form-control subtotal" readonly style="background: #e9ecef; font-weight: bold;">
                                                </div>
                                                <div class="col-md-1">
                                                    <label class="form-label">&nbsp;</label>
                                                    <button type="button" class="btn btn-danger btn-sm w-100 remover-item" style="display: none;">
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <button type="button" class="btn btn-success btn-sm mt-2" id="adicionar_item">
                                        <i class="bi bi-plus-circle"></i> Adicionar Item
                                    </button>
                                </div>
                            </div>

                            <!-- Observações e Total -->
                            <div class="row mb-4">
                                <div class="col-md-6">
                                    <label class="form-label fw-bold">Observações</label>
                                    <textarea class="form-control" name="observacoes" rows="3" placeholder="Observações sobre o pedido (alergias, preferências, etc.)..."></textarea>
                                </div>
                                <div class="col-md-6">
                                    <div class="total-section text-center">
                                        <h3 class="mb-3">💰 Total do Pedido</h3>
                                        <h1 class="display-4 fw-bold mb-0" id="total_pedido">0,00 MT</h1>
                                        <p class="mb-0 mt-2 opacity-75" id="total_itens_text">0 itens</p>
                                        <input type="hidden" name="total" id="total_input">
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-12 text-center">
                                    <button type="submit" class="btn btn-primary btn-lg px-5 py-3">
                                        <i class="bi bi-check-circle"></i> Registrar Pedido
                                    </button>
                                    <a href="dashboard.php" class="btn btn-secondary btn-lg px-5 py-3 ms-2">
                                        <i class="bi bi-x-circle"></i> Cancelar
                                    </a>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            let itemCount = 1;

            // Controle do tipo de pedido
            const tipoPedido = document.getElementById('tipo_pedido');
            const mesaSection = document.getElementById('mesa_section');

            tipoPedido.addEventListener('change', function() {
                if (this.value === 'mesa') {
                    mesaSection.style.display = 'block';
                    document.getElementById('mesa_id').required = true;
                } else {
                    mesaSection.style.display = 'none';
                    document.getElementById('mesa_id').required = false;
                }
            });

            // Auto-completar nome do cliente
            const clienteSelect = document.getElementById('cliente_id');
            const clienteNome = document.getElementById('cliente_nome');

            clienteSelect.addEventListener('change', function() {
                if (this.value) {
                    const selectedOption = this.options[this.selectedIndex];
                    clienteNome.value = selectedOption.text.split(' - ')[0].replace('👤 ', '');
                } else {
                    clienteNome.value = 'Cliente Não Identificado';
                }
            });

            // Adicionar novo item
            document.getElementById('adicionar_item').addEventListener('click', function() {
                const container = document.getElementById('itens_container');
                const newItem = container.firstElementChild.cloneNode(true);
                itemCount++;
                
                // Atualizar IDs
                const newIndex = itemCount - 1;
                const produtoSelect = newItem.querySelector('.produto-select');
                const estoqueInfo = newItem.querySelector('.estoque-info');
                
                estoqueInfo.id = 'estoque_info_' + newIndex;
                const estoqueSpan = estoqueInfo.querySelector('span');
                const unidadeSpan = estoqueInfo.querySelector('#unidade_' + (Array.from(container.children).indexOf(newItem)));
                
                // Limpar valores
                produtoSelect.value = '';
                newItem.querySelector('.quantidade').value = '';
                newItem.querySelector('.preco-unitario').value = '';
                newItem.querySelector('.subtotal').value = '';
                newItem.querySelector('.remover-item').style.display = 'block';
                
                container.appendChild(newItem);
                attachItemEvents(newItem);
                updateItemCount();
            });

            // Anexar eventos aos itens
            function attachItemEvents(item) {
                const produtoSelect = item.querySelector('.produto-select');
                const quantidade = item.querySelector('.quantidade');
                const precoUnitario = item.querySelector('.preco-unitario');
                const subtotal = item.querySelector('.subtotal');
                const removerBtn = item.querySelector('.remover-item');
                const estoqueInfo = item.querySelector('.estoque-info');

                produtoSelect.addEventListener('change', function() {
                    if (this.value) {
                        const selectedOption = this.options[this.selectedIndex];
                        const preco = parseFloat(selectedOption.dataset.preco);
                        const estoque = parseFloat(selectedOption.dataset.estoque);
                        const unidade = selectedOption.dataset.unidade;
                        
                        precoUnitario.value = preco.toFixed(2);
                        quantidade.max = estoque;
                        quantidade.value = '1';
                        
                        // Atualizar info de estoque
                        const estoqueSpan = estoqueInfo.querySelector('span');
                        const unidadeSpan = estoqueInfo.querySelector('#unidade_' + (Array.from(item.parentNode.children).indexOf(item)));
                        
                        estoqueSpan.textContent = estoque;
                        if (unidadeSpan) {
                            unidadeSpan.textContent = unidade;
                        }
                        
                        // Destacar se estoque é baixo
                        if (estoque < 10) {
                            estoqueSpan.className = 'fw-bold low-stock';
                        } else {
                            estoqueSpan.className = 'fw-bold enough-stock';
                        }
                        
                        calcularSubtotal.call(this);
                    }
                });

                quantidade.addEventListener('input', function() {
                    const selectedOption = produtoSelect.options[produtoSelect.selectedIndex];
                    if (selectedOption) {
                        const estoque = parseFloat(selectedOption.dataset.estoque);
                        if (parseFloat(this.value) > estoque) {
                            this.setCustomValidity('Quantidade maior que estoque disponível');
                            this.reportValidity();
                        } else {
                            this.setCustomValidity('');
                        }
                    }
                    calcularSubtotal.call(this);
                });

                quantidade.addEventListener('blur', function() {
                    if (!this.value || parseFloat(this.value) <= 0) {
                        this.value = '1';
                        calcularSubtotal.call(this);
                    }
                });

                precoUnitario.addEventListener('input', calcularSubtotal);

                removerBtn.addEventListener('click', function() {
                    if (document.querySelectorAll('.product-item').length > 1) {
                        item.remove();
                        calcularTotal();
                        updateItemCount();
                    }
                });
            }

            // Calcular subtotal do item
            function calcularSubtotal() {
                const item = this.closest('.product-item');
                const quantidade = parseFloat(item.querySelector('.quantidade').value) || 0;
                const preco = parseFloat(item.querySelector('.preco-unitario').value) || 0;
                const subtotal = quantidade * preco;
                
                item.querySelector('.subtotal').value = subtotal.toLocaleString('pt-BR', {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                });
                calcularTotal();
            }

            // Calcular total do pedido
            function calcularTotal() {
                let total = 0;
                let totalItens = 0;
                
                document.querySelectorAll('.product-item').forEach(item => {
                    const quantidade = parseFloat(item.querySelector('.quantidade').value) || 0;
                    const subtotal = parseFloat(item.querySelector('.preco-unitario').value) * quantidade || 0;
                    total += subtotal;
                    if (quantidade > 0) totalItens++;
                });
                
                document.getElementById('total_pedido').textContent = 
                    total.toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' MT';
                document.getElementById('total_input').value = total;
                document.getElementById('total_itens_text').textContent = totalItens + ' item(ns) no pedido';
            }

            // Atualizar contador de itens
            function updateItemCount() {
                const count = document.querySelectorAll('.product-item').length;
                document.getElementById('total_itens').textContent = count + ' itens';
            }

            // Anexar eventos ao primeiro item
            attachItemEvents(document.querySelector('.product-item'));
            updateItemCount();
            calcularTotal();

            // Validar formulário antes de enviar
            document.getElementById('pedidoForm').addEventListener('submit', function(e) {
                const total = parseFloat(document.getElementById('total_input').value) || 0;
                if (total <= 0) {
                    e.preventDefault();
                    alert('❌ O pedido deve ter pelo menos um item com valor maior que zero.');
                    return false;
                }

                // Validar estoque
                let estoqueValido = true;
                let mensagemErro = '';
                
                document.querySelectorAll('.product-item').forEach(item => {
                    const produtoSelect = item.querySelector('.produto-select');
                    const quantidade = parseFloat(item.querySelector('.quantidade').value) || 0;
                    
                    if (produtoSelect.value) {
                        const selectedOption = produtoSelect.options[produtoSelect.selectedIndex];
                        const estoque = parseFloat(selectedOption.dataset.estoque);
                        const produtoNome = selectedOption.text.split(' - ')[0].replace('📦 ', '');
                        
                        if (quantidade > estoque) {
                            estoqueValido = false;
                            mensagemErro += `• ${produtoNome}: Quantidade (${quantidade}) > Estoque (${estoque})\n`;
                        }
                    }
                });

                if (!estoqueValido) {
                    e.preventDefault();
                    alert('❌ Erro de estoque:\n\n' + mensagemErro + '\nAjuste as quantidades antes de continuar.');
                    return false;
                }

                // Mostrar loading
                const submitBtn = this.querySelector('button[type="submit"]');
                submitBtn.innerHTML = '<i class="bi bi-hourglass-split"></i> Processando...';
                submitBtn.disabled = true;
            });

            // Prevenir enter no formulário
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Enter' && e.target.type !== 'textarea') {
                    e.preventDefault();
                }
            });
        });
    </script>
</body>
</html>