<?php
session_start();
//require __DIR__ . '../../Conexao-e-Acesso-Seguranca/conexao.php';
include '../../Conexao-e-Acesso-Seguranca/conexao.php';

// Check user permissions and get current user info
$usuario_id = $_SESSION['usuario_id'] ?? null;
$data_hoje = date('Y-m-d');

// Initialize cash register shift if not open
if (!isset($_SESSION['turno_caixa_aberto'])) {
    $stmt = $mysqli->prepare("INSERT INTO turnos_caixa (usuario_id, data_abertura, valor_abertura) VALUES (?, NOW(), 0)");
    $stmt->bind_param('i', $usuario_id);
    $stmt->execute();
    $turno_id = $stmt->insert_id;
    $_SESSION['turno_caixa_aberto'] = $turno_id;
} else {
    $turno_id = $_SESSION['turno_caixa_aberto'];
}

// Process product sale
if (isset($_POST['registrar_venda_produto'])) {
    $produto_id = (int)$_POST['produto_id'];
    $quantidade = (int)$_POST['quantidade'];
    $valor_pago = (float)$_POST['valor_pago'];
    $cliente_id = isset($_POST['cliente_id']) && $_POST['cliente_id'] !== '' ? (int)$_POST['cliente_id'] : null;
    if ($cliente_id === 0) {
        $cliente_id = null; // Set to NULL for anonymous sales
    }
    $cliente_novo = isset($_POST['cliente_novo']) ? $mysqli->real_escape_string($_POST['cliente_novo']) : null;
    $forma_pagamento = $mysqli->real_escape_string($_POST['forma_pagamento']);

    // Register new customer if provided
    if (!empty($cliente_novo)) {
        $stmt_cliente = $mysqli->prepare("INSERT INTO clientes (nome, data_cadastro) VALUES (?, NOW())");
        $stmt_cliente->bind_param('s', $cliente_novo);
        $stmt_cliente->execute();
        $cliente_id = $stmt_cliente->insert_id;
    }

    // Get product info
    $produto = $mysqli->query("SELECT * FROM produtos WHERE id_produto = $produto_id")->fetch_assoc();
    if (!$produto) {
        die("Produto não encontrado");
    }

    $preco_venda = $produto['preco_venda'];
    $total = $preco_venda * $quantidade;
    $troco = $valor_pago - $total;

    if ($troco < 0) {
        die("Valor pago insuficiente");
    }

    // Check stock
    if ($produto['estoque'] < $quantidade) {
        die("Estoque insuficiente");
    }

    $preco_unitario = $preco_venda; // Ensure preco_unitario is set

    $stmt_venda = $mysqli->prepare("INSERT INTO vendas (
        produto_id, quantidade, preco_unitario, valor_total, 
        valor_pago, troco, forma_pagamento, cliente_id, 
        usuario_id, turno_id, data_venda
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");

    // If cliente_id is null, use null for binding, else use int
    if (is_null($cliente_id)) {
        $null = null;
        $stmt_venda->bind_param(
            'iiddddsiii', 
            $produto_id,
            $quantidade,
            $preco_unitario,
            $total,
            $valor_pago,
            $troco,
            $forma_pagamento,
            $null, // Will be null
            $usuario_id,
            $turno_id
        );
    } else {
        $stmt_venda->bind_param(
            'iiddddsiii', 
            $produto_id,
            $quantidade,
            $preco_unitario,
            $total,
            $valor_pago,
            $troco,
            $forma_pagamento,
            $cliente_id,
            $usuario_id,
            $turno_id
        );
    }

    if ($stmt_venda->execute()) {
        // Update product stock
        $mysqli->query("UPDATE produtos SET estoque = estoque - $quantidade WHERE id_produto = $produto_id");
        
        // Register cash flow
        registrar_fluxo_caixa($turno_id, 'entrada', $total, "Venda produto #$produto_id");
        
        header("Location: caixa_balcao.php?sucesso=Venda registrada com sucesso&troco=" . number_format($troco, 2));
        exit();
    } else {
        $erro = "Erro ao registrar venda: " . $mysqli->error;
    }
}

// Get data for display
$produtos = $mysqli->query("SELECT id_produto, nome_produto, preco_venda as preco, estoque FROM produtos WHERE ativo = 1 AND estoque > 0 ORDER BY nome_produto");
$clientes = $mysqli->query("SELECT cliente_id, nome, telefone FROM clientes WHERE ativo = 1 ORDER BY nome");
$movimentacoes = $mysqli->query("SELECT * FROM fluxo_caixa WHERE turno_id = $turno_id ORDER BY data_registro DESC LIMIT 20");
$saldo_caixa = calcular_saldo_caixa($turno_id);

// Helper functions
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

// Adicionando nova funcionalidade: Processar pedidos
if (isset($_POST['fazer_pedido'])) {
    $tipo_cardapio = $_POST['tipo_cardapio'];
    $item_id = (int)$_POST['item_id'];
    $quantidade = (int)$_POST['quantidade_pedido'];
    
    if ($tipo_cardapio == 'dia') {
        $item = $mysqli->query("SELECT * FROM cardapio_dia WHERE id = $item_id")->fetch_assoc();
    } else {
        $item = $mysqli->query("SELECT * FROM cardapio_bar WHERE id = $item_id")->fetch_assoc();
    }
    
    if (!$item) {
        die("Item não encontrado");
    }
    
    $total = $item['preco'] * $quantidade;
    
    // Registar o pedido
    $stmt = $mysqli->prepare("INSERT INTO pedidos (
        item_id, tipo_cardapio, quantidade, preco_unitario, valor_total,
        usuario_id, turno_id, data_pedido, status
    ) VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), 'pendente')");
    
    $stmt->bind_param(
        'isiddii', 
        $item_id,
        $tipo_cardapio,
        $quantidade,
        $item['preco'],
        $total,
        $usuario_id,
        $turno_id
    );
    
    if ($stmt->execute()) {
        $pedido_id = $stmt->insert_id;
        $_SESSION['ultimo_pedido'] = $pedido_id;
        header("Location: caixa_balcao.php?sucesso=Pedido registrado com sucesso&pedido_id=$pedido_id");
        exit();
    } else {
        $erro_pedido = "Erro ao registrar pedido: " . $mysqli->error;
    }
}

// Adicionando nova funcionalidade: Confirmar pagamento de pedido
if (isset($_POST['confirmar_pagamento_pedido'])) {
    $pedido_id = (int)$_POST['pedido_id'];
    $valor_pago = (float)$_POST['valor_pago_pedido'];
    $forma_pagamento = $mysqli->real_escape_string($_POST['forma_pagamento_pedido']);
    
    // Obter informações do pedido
    $pedido = $mysqli->query("SELECT * FROM pedidos WHERE id = $pedido_id")->fetch_assoc();
    if (!$pedido) {
        die("Pedido não encontrado");
    }
    
    $troco = $valor_pago - $pedido['valor_total'];
    
    if ($troco < 0) {
        die("Valor pago insuficiente");
    }
    
    // Atualizar o pedido com informações de pagamento
    $stmt = $mysqli->prepare("UPDATE pedidos SET 
        valor_pago = ?, 
        troco = ?, 
        forma_pagamento = ?, 
        status = 'pago', 
        data_pagamento = NOW()
        WHERE id = ?");
    
    $stmt->bind_param('ddsi', $valor_pago, $troco, $forma_pagamento, $pedido_id);
    
    if ($stmt->execute()) {
        // Registrar fluxo de caixa
        registrar_fluxo_caixa($turno_id, 'entrada', $pedido['valor_total'], "Pagamento pedido #$pedido_id");
        
        header("Location: caixa_balcao.php?sucesso=Pagamento confirmado&pedido_id=$pedido_id&troco=" . number_format($troco, 2));
        exit();
    } else {
        $erro_confirmacao = "Erro ao confirmar pagamento: " . $mysqli->error;
    }
}

// Obter dados para as novas funcionalidades
$cardapio_dia = $mysqli->query("SELECT id, nome, preco, descricao FROM cardapio_dia WHERE ativo = 1 AND disponivel = 1 ORDER BY nome");
$cardapio_bar = $mysqli->query("SELECT id, nome, preco, descricao FROM cardapio_bar WHERE ativo = 1 ORDER BY nome");
$usuario_atual = $mysqli->query("SELECT id, nome, cargo, turno FROM usuarios WHERE id = $usuario_id")->fetch_assoc();
$pedidos_pendentes = $mysqli->query("SELECT p.*, 
    CASE WHEN p.tipo_cardapio = 'dia' THEN d.nome ELSE b.nome END as nome_item,
    CASE WHEN p.tipo_cardapio = 'dia' THEN d.preco ELSE b.preco END as preco_item
    FROM pedidos p
    LEFT JOIN cardapio_dia d ON p.tipo_cardapio = 'dia' AND p.item_id = d.id
    LEFT JOIN cardapio_bar b ON p.tipo_cardapio = 'bar' AND p.item_id = b.id
    WHERE p.status = 'pendente' AND p.turno_id = $turno_id
    ORDER BY p.data_pedido DESC");

// [O restante do código PHP existente permanece exatamente igual]

?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Caixa - Venda Rápida</title>
    <link rel="stylesheet" href="../../../CSS/balcao2.css">
     <link rel="stylesheet" href="../../../CSS/balcao1.css">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://unpkg.com/lucide@latest"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>

<div class="caixa-container">
    <h2>Caixa - Venda Rápida</h2>
    
    <?php if (isset($_GET['sucesso'])): ?>
    <div class="mensagem sucesso">
        <i class="lucide lucide-check-circle"></i>
        <?= htmlspecialchars($_GET['sucesso']) ?>
        <?php if (isset($_GET['troco'])): ?>
        <br>Troco: MZN <?= htmlspecialchars($_GET['troco']) ?>
        <?php endif; ?>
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
    </div>
    
    <div class="caixa-grid">
        <!-- Product Sale Form -->
        <section class="card">
            <h3>Registar Venda</h3>
            <form method="POST" id="form-venda-produto">
                <div class="form-group">
                    <label for="produto_id">Produto:</label>
                    <select id="produto_id" name="produto_id" required onchange="atualizarPreco()">
                        <option value="">Selecione um produto...</option>
                        <?php while ($produto = $produtos->fetch_assoc()): ?>
                        <option value="<?= $produto['id_produto'] ?>" data-preco="<?= $produto['preco'] ?>" data-estoque="<?= $produto['estoque'] ?>">
                            <?= htmlspecialchars($produto['nome_produto']) ?> - MZN <?= number_format($produto['preco'], 2, ',', '.') ?> (Estoque: <?= $produto['estoque'] ?>)
                        </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="preco_unitario">Preço Unitário:</label>
                    <input type="number" id="preco_unitario" name="preco_unitario" step="0.01" min="0" readonly>
                </div>
                
                <div class="form-group">
                    <label for="quantidade">Quantidade:</label>
                    <input type="number" id="quantidade" name="quantidade" min="1" value="1" required onchange="calcularTotal()">
                    <span id="estoque-disponivel" class="estoque-info"></span>
                </div>
                
                <div class="form-group">
                    <label for="total">Total:</label>
                    <input type="number" id="total" name="total" step="0.01" min="0" readonly>
                </div>
                
                <div class="form-group">
                    <label for="valor_pago">Valor Pago:</label>
                    <input type="number" id="valor_pago" name="valor_pago" step="0.01" min="0" required onchange="calcularTroco()">
                </div>
                
                <div class="form-group">
                    <label for="troco">Troco:</label>
                    <input type="number" id="troco" name="troco" step="0.01" min="0" readonly>
                </div>
                
                <div class="form-group">
                    <label for="forma_pagamento">Forma de Pagamento:</label>
                    <select id="forma_pagamento" name="forma_pagamento" required>
                        <option value="dinheiro">Dinheiro</option>
                        <option value="cartao_debito">Cartão de Débito</option>
                        <option value="cartao_credito">Cartão de Crédito</option>
                        <option value="pix">PIX</option>
                        <option value="transferencia">Transferência</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Cliente:</label>
                    <div class="cliente-options">
                        <div>
                            <input type="radio" id="cliente_existente" name="tipo_cliente" value="existente" checked>
                            <label for="cliente_existente">Cliente Registrado</label>
                            <select id="cliente_id" name="cliente_id">
                                <option value="">Selecione um cliente...</option>
                                <option value="0">Anônimo</option>
                                <?php while ($cliente = $clientes->fetch_assoc()): ?>
                                <option value="<?= $cliente['cliente_id'] ?>"><?= htmlspecialchars($cliente['nome']) ?> - <?= htmlspecialchars($cliente['telefone']) ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div>
                            <input type="radio" id="cliente_novo" name="tipo_cliente" value="novo">
                            <label for="cliente_novo">Cadastrar Novo Cliente</label>
                            <input type="text" id="cliente_novo_nome" name="cliente_novo" placeholder="Nome do cliente" disabled>
                        </div>
                    </div>
                </div>
                
                <button type="submit" name="registrar_venda_produto" class="btn-registrar">
                    <i class="lucide lucide-credit-card"></i> Registrar Venda
                </button>
            </form>
        </section>

         <!-- Nova Seção: Fazer Pedidos -->
        <section class="card">
            <h3>Fazer Pedidos</h3>
            <form method="POST" id="form-pedido">
                <div class="form-group">
                    <label for="tipo_cardapio">Cardápio:</label>
                    <select id="tipo_cardapio" name="tipo_cardapio" required onchange="carregarItensCardapio()">
                        <option value="">Selecione o cardápio...</option>
                        <option value="dia">Cardápio do Dia</option>
                        <option value="bar">Cardápio do Bar</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="item_id">Item:</label>
                    <select id="item_id" name="item_id" required onchange="mostrarDetalhesItem()" disabled>
                        <option value="">Selecione um item...</option>
                    </select>
                </div>
                
                <div id="detalhes-item" style="display: none; margin-bottom: 15px; padding: 10px; background: #f5f5f5; border-radius: 5px;">
                    <h4>Detalhes do Item</h4>
                    <p><strong>Preço:</strong> <span id="preco-item"></span></p>
                    <p><strong>Descrição:</strong> <span id="descricao-item"></span></p>
                </div>
                
                <div class="form-group">
                    <label for="quantidade_pedido">Quantidade:</label>
                    <input type="number" id="quantidade_pedido" name="quantidade_pedido" min="1" value="1" required onchange="calcularTotalPedido()">
                </div>
                
                <div class="form-group">
                    <label for="total_pedido">Total:</label>
                    <input type="number" id="total_pedido" name="total_pedido" step="0.01" min="0" readonly>
                </div>
                
                <div class="info-funcionario" style="margin: 15px 0; padding: 10px; background: #e9f7ef; border-radius: 5px;">
                    <p><strong>Funcionário:</strong> <?= htmlspecialchars($usuario_atual['nome']) ?> (ID: <?= $usuario_atual['id'] ?>)</p>
                    <p><strong>Turno:</strong> <?= htmlspecialchars($usuario_atual['turno']) ?></p>
                    <p><strong>Hora:</strong> <?= date('H:i') ?></p>
                </div>
                
                <button type="submit" name="fazer_pedido" class="btn-registrar">
                    <i class="lucide lucide-utensils"></i> Registrar Pedido
                </button>
            </form>
        </section>
        
        <!-- Nova Seção: Confirmar Pedidos -->
        <section class="card">
            <h3>Confirmar Pedidos</h3>
            <div class="table-responsive">
                <table class="tabela-pedidos">
                    <thead>
                        <tr>
                            <th>Pedido #</th>
                            <th>Item</th>
                            <th>Qtd</th>
                            <th>Total</th>
                            <th>Ação</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($pedido = $pedidos_pendentes->fetch_assoc()): ?>
                        <tr>
                            <td><?= $pedido['id'] ?></td>
                            <td><?= htmlspecialchars($pedido['nome_item']) ?></td>
                            <td><?= $pedido['quantidade'] ?></td>
                            <td>MZN <?= number_format($pedido['valor_total'], 2, ',', '.') ?></td>
                            <td>
                                <button class="btn-confirmar" onclick="abrirModalConfirmacao(<?= $pedido['id'] ?>, <?= $pedido['valor_total'] ?>)">
                                    Confirmar
                                </button>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</div>

<!-- Modal de Confirmação de Pagamento -->
<div id="modal-confirmacao" class="modal" style="display: none;">
    <div class="modal-content">
        <span class="close" onclick="fecharModalConfirmacao()">&times;</span>
        <h3>Confirmar Pagamento</h3>
        <form method="POST" id="form-confirmar-pedido">
            <input type="hidden" id="pedido_id" name="pedido_id">
            
            <div class="info-pedido" style="margin-bottom: 15px;">
                <p><strong>Pedido #</strong>: <span id="modal-pedido-id"></span></p>
                <p><strong>Total a Pagar</strong>: MZN <span id="modal-total-pedido"></span></p>
            </div>
            
            <div class="form-group">
                <label for="valor_pago_pedido">Valor Pago:</label>
                <input type="number" id="valor_pago_pedido" name="valor_pago_pedido" step="0.01" min="0" required onchange="calcularTrocoPedido()">
            </div>
            
            <div class="form-group">
                <label for="troco_pedido">Troco:</label>
                <input type="number" id="troco_pedido" name="troco_pedido" step="0.01" min="0" readonly>
            </div>
            
            <div class="form-group">
                <label for="forma_pagamento_pedido">Forma de Pagamento:</label>
                <select id="forma_pagamento_pedido" name="forma_pagamento_pedido" required>
                    <option value="dinheiro">Dinheiro</option>
                    <option value="cartao_debito">Cartão de Débito</option>
                    <option value="cartao_credito">Cartão de Crédito</option>
                    <option value="pix">PIX</option>
                    <option value="transferencia">Transferência</option>
                </select>
            </div>
            
            <button type="submit" name="confirmar_pagamento_pedido" class="btn-registrar">
                <i class="lucide lucide-check"></i> Confirmar Pagamento
            </button>
        </form>
    </div>
        
        <!-- Recent Transactions -->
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
// Update price when product is selected
function atualizarPreco() {
    const produtoSelect = document.getElementById('produto_id');
    const precoInput = document.getElementById('preco_unitario');
    const estoqueSpan = document.getElementById('estoque-disponivel');
    
    if (produtoSelect.value) {
        const selectedOption = produtoSelect.options[produtoSelect.selectedIndex];
        const preco = selectedOption.dataset.preco;
        const estoque = selectedOption.dataset.estoque;
        
        precoInput.value = preco;
        estoqueSpan.textContent = `Disponível: ${estoque} unidades`;
        estoqueSpan.style.display = 'inline';
        
        // Set max quantity
        document.getElementById('quantidade').max = estoque;
        
        calcularTotal();
    } else {
        precoInput.value = '';
        estoqueSpan.textContent = '';
        document.getElementById('quantidade').max = '';
    }
}

// Calculate total amount
function calcularTotal() {
    const quantidade = parseFloat(document.getElementById('quantidade').value) || 0;
    const preco = parseFloat(document.getElementById('preco_unitario').value) || 0;
    const total = quantidade * preco;
    
    document.getElementById('total').value = total.toFixed(2);
    calcularTroco();
}

// Calculate change
function calcularTroco() {
    const total = parseFloat(document.getElementById('total').value) || 0;
    const valorPago = parseFloat(document.getElementById('valor_pago').value) || 0;
    const troco = valorPago - total;
    
    document.getElementById('troco').value = troco.toFixed(2);
    
    // Highlight if insufficient payment
    if (troco < 0) {
        document.getElementById('troco').style.color = 'red';
    } else {
        document.getElementById('troco').style.color = '';
    }
}

// Toggle between existing and new customer
document.addEventListener('DOMContentLoaded', function() {
    const clienteExistente = document.getElementById('cliente_existente');
    const clienteNovo = document.getElementById('cliente_novo');
    const clienteIdSelect = document.getElementById('cliente_id');
    const clienteNovoInput = document.getElementById('cliente_novo_nome');
    
    clienteExistente.addEventListener('change', function() {
        clienteIdSelect.disabled = !this.checked;
        clienteNovoInput.disabled = true;
        clienteNovoInput.required = false;
        clienteIdSelect.required = this.checked;
    });
    
    clienteNovo.addEventListener('change', function() {
        clienteNovoInput.disabled = !this.checked;
        clienteIdSelect.disabled = true;
        clienteNovoInput.required = this.checked;
        clienteIdSelect.required = false;
    });
    
    // Form validation
    document.getElementById('form-venda-produto').addEventListener('submit', function(e) {
        const produto = document.getElementById('produto_id');
        const quantidade = document.getElementById('quantidade');
        const valorPago = document.getElementById('valor_pago');
        const troco = parseFloat(document.getElementById('troco').value);
        
        if (!produto.value) {
            e.preventDefault();
            Swal.fire('Erro', 'Selecione um produto', 'error');
            return;
        }
        
        if (parseInt(quantidade.value) <= 0) {
            e.preventDefault();
            Swal.fire('Erro', 'Quantidade inválida', 'error');
            return;
        }
        
        if (parseInt(quantidade.value) > parseInt(quantidade.max)) {
            e.preventDefault();
            Swal.fire('Erro', 'Quantidade maior que o estoque disponível', 'error');
            return;
        }
        
        if (troco < 0) {
            e.preventDefault();
            Swal.fire('Erro', 'Valor pago insuficiente', 'error');
            return;
        }
    });
});

// Initialize price and calculations
document.addEventListener('DOMContentLoaded', function() {
    atualizarPreco();
});

// Novas funções para as funcionalidades de pedidos
function carregarItensCardapio() {
    const tipoCardapio = document.getElementById('tipo_cardapio').value;
    const itemSelect = document.getElementById('item_id');
    
    if (!tipoCardapio) {
        itemSelect.disabled = true;
        itemSelect.innerHTML = '<option value="">Selecione um item...</option>';
        document.getElementById('detalhes-item').style.display = 'none';
        return;
    }
    
    // Simulando carregamento dos itens (na implementação real, seria uma chamada AJAX)
    itemSelect.disabled = false;
    itemSelect.innerHTML = '<option value="">Carregando itens...</option>';
    
    // Fazer uma requisição AJAX para obter os itens do cardápio selecionado
    fetch(`obter_itens_cardapio.php?tipo=${tipoCardapio}`)
        .then(response => response.json())
        .then(data => {
            itemSelect.innerHTML = '<option value="">Selecione um item...</option>';
            data.forEach(item => {
                const option = document.createElement('option');
                option.value = item.id;
                option.textContent = `${item.nome} - MZN ${item.preco.toFixed(2)}`;
                option.dataset.preco = item.preco;
                option.dataset.descricao = item.descricao;
                itemSelect.appendChild(option);
            });
        })
        .catch(error => {
            console.error('Erro ao carregar itens:', error);
            itemSelect.innerHTML = '<option value="">Erro ao carregar itens</option>';
        });
}

function mostrarDetalhesItem() {
    const itemSelect = document.getElementById('item_id');
    const detalhesDiv = document.getElementById('detalhes-item');
    
    if (itemSelect.value) {
        const selectedOption = itemSelect.options[itemSelect.selectedIndex];
        document.getElementById('preco-item').textContent = `MZN ${parseFloat(selectedOption.dataset.preco).toFixed(2)}`;
        document.getElementById('descricao-item').textContent = selectedOption.dataset.descricao || 'Sem descrição';
        detalhesDiv.style.display = 'block';
        calcularTotalPedido();
    } else {
        detalhesDiv.style.display = 'none';
    }
}

function calcularTotalPedido() {
    const quantidade = parseFloat(document.getElementById('quantidade_pedido').value) || 0;
    const itemSelect = document.getElementById('item_id');
    
    if (itemSelect.value) {
        const selectedOption = itemSelect.options[itemSelect.selectedIndex];
        const preco = parseFloat(selectedOption.dataset.preco) || 0;
        const total = quantidade * preco;
        document.getElementById('total_pedido').value = total.toFixed(2);
    } else {
        document.getElementById('total_pedido').value = '0.00';
    }
}

function abrirModalConfirmacao(pedidoId, totalPedido) {
    const modal = document.getElementById('modal-confirmacao');
    document.getElementById('pedido_id').value = pedidoId;
    document.getElementById('modal-pedido-id').textContent = pedidoId;
    document.getElementById('modal-total-pedido').textContent = totalPedido.toFixed(2);
    document.getElementById('valor_pago_pedido').value = totalPedido.toFixed(2);
    document.getElementById('troco_pedido').value = '0.00';
    modal.style.display = 'block';
}

function fecharModalConfirmacao() {
    document.getElementById('modal-confirmacao').style.display = 'none';
}

function calcularTrocoPedido() {
    const total = parseFloat(document.getElementById('modal-total-pedido').textContent) || 0;
    const valorPago = parseFloat(document.getElementById('valor_pago_pedido').value) || 0;
    const troco = valorPago - total;
    
    document.getElementById('troco_pedido').value = troco.toFixed(2);
    
    if (troco < 0) {
        document.getElementById('troco_pedido').style.color = 'red';
    } else {
        document.getElementById('troco_pedido').style.color = '';
    }
}

// Fechar modal ao clicar fora dele
window.onclick = function(event) {
    const modal = document.getElementById('modal-confirmacao');
    if (event.target == modal) {
        modal.style.display = 'none';
    }
}

// Inicializar eventos
document.addEventListener('DOMContentLoaded', function() {
    // Evento para alternar entre tipos de cliente (existente ou novo)
    document.getElementById('tipo_cardapio').addEventListener('change', carregarItensCardapio);
    document.getElementById('item_id').addEventListener('change', mostrarDetalhesItem);
    document.getElementById('quantidade_pedido').addEventListener('change', calcularTotalPedido);
    document.getElementById('valor_pago_pedido').addEventListener('change', calcularTrocoPedido);
    
    // Validação do formulário de pedido
    document.getElementById('form-pedido').addEventListener('submit', function(e) {
        const itemSelect = document.getElementById('item_id');
        
        if (!itemSelect.value) {
            e.preventDefault();
            Swal.fire('Erro', 'Selecione um item do cardápio', 'error');
            return;
        }
        
        if (parseInt(document.getElementById('quantidade_pedido').value) <= 0) {
            e.preventDefault();
            Swal.fire('Erro', 'Quantidade inválida', 'error');
            return;
        }
    });
    
    // Validação do formulário de confirmação
    document.getElementById('form-confirmar-pedido').addEventListener('submit', function(e) {
        const troco = parseFloat(document.getElementById('troco_pedido').value);
        
        if (troco < 0) {
            e.preventDefault();
            Swal.fire('Erro', 'Valor pago insuficiente', 'error');
            return;
        }
    });
});

</script>

</body>
</html>