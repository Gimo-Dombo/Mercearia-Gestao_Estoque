<?php
session_start();
require_once 'config.php';

$erro = '';
$sucesso = '';
$clientes = [];
$produtos = [];

// Obter clientes ativos
$sqlClientes = "SELECT id, nome FROM clientes WHERE ativo = TRUE ORDER BY nome";
if ($result = $mysqli->query($sqlClientes)) {
    $clientes = $result->fetch_all(MYSQLI_ASSOC);
}

// Obter produtos ativos em estoque - USANDO A TABELA CORRETA 'produtos'
$sqlProdutos = "SELECT id, nome, quantidade_estoque, preco_venda FROM produtos 
                WHERE ativo = TRUE AND quantidade_estoque > 0 ORDER BY nome";
if ($result = $mysqli->query($sqlProdutos)) {
    $produtos = $result->fetch_all(MYSQLI_ASSOC);
}

// Processar venda
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['finalizar_venda'])) {
    try {
        $mysqli->begin_transaction();
        
        $clienteId = !empty($_POST['cliente_id']) ? (int)$_POST['cliente_id'] : null;
        $formaPagamento = $_POST['forma_pagamento'];
        $desconto = (float)str_replace(',', '.', $_POST['desconto']);
        $observacoes = trim($_POST['observacoes']);
        $itens = json_decode($_POST['itens_json'], true);
        
        // Validar itens antes de processar
        foreach ($itens as $item) {
            if (!produtoExiste($mysqli, $item['id'])) {
                throw new Exception("Produto ID {$item['id']} não encontrado");
            }
        }
        
        // Calcular total
        $total = array_reduce($itens, function($sum, $item) {
            return $sum + ($item['preco'] * $item['quantidade']);
        }, 0);
        
        $total -= $desconto;
        
        // Inserir venda
        $sqlVenda = "INSERT INTO vendas (cliente_id, total, desconto, forma_pagamento, observacoes) 
                     VALUES (?, ?, ?, ?, ?)";
        $stmt = $mysqli->prepare($sqlVenda);
        $stmt->bind_param("iddss", $clienteId, $total, $desconto, $formaPagamento, $observacoes);
        $stmt->execute();
        $vendaId = $stmt->insert_id;
        
        // Inserir itens e atualizar estoque
        foreach ($itens as $item) {
            // Inserir item
            $sqlItem = "INSERT INTO itens_venda (venda_id, produto_id, quantidade, preco_unitario, subtotal)
                        VALUES (?, ?, ?, ?, ?)";
            $subtotal = $item['preco'] * $item['quantidade'];
            $stmt = $mysqli->prepare($sqlItem);
            $stmt->bind_param("iiddd", $vendaId, $item['id'], $item['quantidade'], $item['preco'], $subtotal);
            $stmt->execute();
            
            // Atualizar estoque
            $sqlEstoque = "UPDATE produtos SET quantidade_estoque = quantidade_estoque - ? 
                           WHERE id = ?";
            $stmt = $mysqli->prepare($sqlEstoque);
            $stmt->bind_param("di", $item['quantidade'], $item['id']);
            $stmt->execute();
        }
        
        $mysqli->commit();
        $sucesso = "Venda realizada com sucesso! Nº $vendaId";
        
        // Registrar log
        registrarLog($mysqli, null, $_SESSION['usuario_id'], 'venda', "Venda realizada: $vendaId");
        
    } catch (Exception $e) {
        $mysqli->rollback();
        $erro = "Erro ao processar venda: " . $e->getMessage();
    }
}

// Função auxiliar para verificar existência do produto
function produtoExiste($mysqli, $produto_id) {
    $check = $mysqli->prepare("SELECT id FROM produtos WHERE id = ?");
    $check->bind_param("i", $produto_id);
    $check->execute();
    $check->store_result();
    return $check->num_rows > 0;
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Vendas</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        .card { margin-top: 20px; }
        .table-items { margin-bottom: 20px; }
        .cursor-pointer { cursor: pointer; }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header bg-success text-white">
                        <h3><i class="bi bi-cart-check"></i> Registrar Venda</h3>
                    </div>
                    <div class="card-body">
                        <?php if ($erro): ?>
                            <div class="alert alert-danger"><?= $erro ?></div>
                        <?php endif; ?>
                        
                        <?php if ($sucesso): ?>
                            <div class="alert alert-success"><?= $sucesso ?></div>
                        <?php endif; ?>
                        
                        <form id="formVenda" method="POST">
                            <div class="row mb-4">
                                <div class="col-md-6">
                                    <label for="cliente_id" class="form-label">Cliente</label>
                                    <select class="form-select" id="cliente_id" name="cliente_id">
                                        <option value="">Cliente não identificado</option>
                                        <?php foreach ($clientes as $cliente): ?>
                                            <option value="<?= $cliente['id'] ?>"><?= htmlspecialchars($cliente['nome']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label for="forma_pagamento" class="form-label">Forma de Pagamento</label>
                                    <select class="form-select" id="forma_pagamento" name="forma_pagamento" required>
                                        <option value="dinheiro">Dinheiro</option>
                                        <option value="cartao">Cartão</option>
                                        <option value="transferencia">Transferência</option>
                                        <option value="outro">Outro</option>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label for="desconto" class="form-label">Desconto (MT)</label>
                                    <input type="text" class="form-control" id="desconto" name="desconto" value="0,00">
                                </div>
                            </div>
                            
                            <div class="row mb-4">
                                <div class="col-md-9">
                                    <label for="produto_id" class="form-label">Adicionar Produto</label>
                                    <select class="form-select" id="produto_id">
                                        <option value="">Selecione um produto</option>
                                        <?php foreach ($produtos as $produto): ?>
                                            <option value="<?= $produto['id'] ?>" 
                                                    data-preco="<?= $produto['preco_venda'] ?>"
                                                    data-estoque="<?= $produto['quantidade_estoque'] ?>">
                                                <?= htmlspecialchars($produto['nome']) ?> - 
                                                MT <?= number_format($produto['preco_venda'], 2, ',', '.') ?> | 
                                                Estoque: <?= $produto['quantidade_estoque'] ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <label for="quantidade" class="form-label">Quantidade</label>
                                    <input type="number" step="0.01" class="form-control" id="quantidade" value="1" min="0.01">
                                </div>
                                <div class="col-md-1 d-flex align-items-end">
                                    <button type="button" id="btnAddItem" class="btn btn-primary w-100">
                                        <i class="bi bi-plus-lg"></i> Add
                                    </button>
                                </div>
                            </div>
                            
                            <div class="table-responsive">
                                <table class="table table-striped table-items">
                                    <thead>
                                        <tr>
                                            <th>Produto</th>
                                            <th>Preço Unit.</th>
                                            <th>Quantidade</th>
                                            <th>Subtotal</th>
                                            <th>Ações</th>
                                        </tr>
                                    </thead>
                                    <tbody id="itensVenda">
                                        <!-- Itens serão adicionados aqui via JavaScript -->
                                    </tbody>
                                    <tfoot>
                                        <tr>
                                            <td colspan="3" class="text-end"><strong>Subtotal:</strong></td>
                                            <td id="subtotal">MT 0,00</td>
                                            <td></td>
                                        </tr>
                                        <tr>
                                            <td colspan="3" class="text-end"><strong>Desconto:</strong></td>
                                            <td id="descontoExibicao">MT 0,00</td>
                                            <td></td>
                                        </tr>
                                        <tr class="table-active">
                                            <td colspan="3" class="text-end"><strong>Total:</strong></td>
                                            <td id="total">MT 0,00</td>
                                            <td></td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                            
                            <div class="mb-3">
                                <label for="observacoes" class="form-label">Observações</label>
                                <textarea class="form-control" id="observacoes" name="observacoes" rows="2"></textarea>
                            </div>
                            
                            <input type="hidden" id="itens_json" name="itens_json" value="[]">
                            
                            <div class="d-grid gap-2">
                                <button type="submit" name="finalizar_venda" class="btn btn-success btn-lg">
                                    <i class="bi bi-check-circle"></i> Finalizar Venda
                                </button>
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
            const itensVenda = [];
            
            // Adicionar item à venda
            document.getElementById('btnAddItem').addEventListener('click', function() {
                const produtoSelect = document.getElementById('produto_id');
                const produtoOption = produtoSelect.options[produtoSelect.selectedIndex];
                const quantidade = parseFloat(document.getElementById('quantidade').value);
                
                if (!produtoOption.value || !quantidade || quantidade <= 0) {
                    alert('Selecione um produto e informe uma quantidade válida!');
                    return;
                }
                
                const estoque = parseFloat(produtoOption.dataset.estoque);
                if (quantidade > estoque) {
                    alert('Quantidade indisponível em estoque!');
                    return;
                }
                
                const item = {
                    id: produtoOption.value,
                    nome: produtoOption.text.split(' - ')[0],
                    preco: parseFloat(produtoOption.dataset.preco),
                    quantidade: quantidade
                };
                
                // Verifica se item já existe
                const itemExistente = itensVenda.find(i => i.id === item.id);
                if (itemExistente) {
                    itemExistente.quantidade += item.quantidade;
                } else {
                    itensVenda.push(item);
                }
                
                atualizarTabelaItens();
                produtoSelect.value = '';
                document.getElementById('quantidade').value = 1;
            });
            
            // Atualizar tabela de itens e totais
            function atualizarTabelaItens() {
                const tbody = document.getElementById('itensVenda');
                tbody.innerHTML = '';
                
                let subtotal = 0;
                
                itensVenda.forEach((item, index) => {
                    const itemSubtotal = item.preco * item.quantidade;
                    subtotal += itemSubtotal;
                    
                    const tr = document.createElement('tr');
                    tr.innerHTML = `
                        <td>${item.nome}</td>
                        <td>MT ${item.preco.toFixed(2).replace('.', ',')}</td>
                        <td>${item.quantidade}</td>
                        <td>MT ${itemSubtotal.toFixed(2).replace('.', ',')}</td>
                        <td>
                            <button type="button" class="btn btn-sm btn-danger remover-item" data-index="${index}">
                                <i class="bi bi-trash"></i>
                            </button>
                        </td>
                    `;
                    tbody.appendChild(tr);
                });
                
                // Atualizar totais
                const desconto = parseFloat(document.getElementById('desconto').value.replace(',', '.')) || 0;
                const total = subtotal - desconto;
                
                document.getElementById('subtotal').textContent = `MT ${subtotal.toFixed(2).replace('.', ',')}`;
                document.getElementById('descontoExibicao').textContent = `MT ${desconto.toFixed(2).replace('.', ',')}`;
                document.getElementById('total').textContent = `MT ${total.toFixed(2).replace('.', ',')}`;
                
                // Atualizar campo hidden com os itens em JSON
                document.getElementById('itens_json').value = JSON.stringify(itensVenda);
            }
            
            // Remover item da venda
            document.addEventListener('click', function(e) {
                if (e.target.classList.contains('remover-item') || e.target.closest('.remover-item')) {
                    const index = e.target.closest('.remover-item').dataset.index;
                    itensVenda.splice(index, 1);
                    atualizarTabelaItens();
                }
            });
            
            // Atualizar totais quando desconto mudar
            document.getElementById('desconto').addEventListener('input', function() {
                this.value = this.value.replace(/[^0-9,]/g, '');
                atualizarTabelaItens();
            });
            
            // Formatar desconto ao sair do campo
            document.getElementById('desconto').addEventListener('blur', function() {
                const valor = parseFloat(this.value.replace(',', '.')) || 0;
                this.value = valor.toFixed(2).replace('.', ',');
                atualizarTabelaItens();
            });
        });
    </script>
</body>
</html>