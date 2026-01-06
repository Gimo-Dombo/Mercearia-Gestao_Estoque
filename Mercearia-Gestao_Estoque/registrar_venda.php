<?php
session_start();
require 'db.php';
require 'auth.php';

// Verificar se usuário tem permissão para registrar vendas
if (!in_array($_SESSION['nivel_acesso'], ['admin', 'funcionario'])) {
    header("Location: acesso_negado.php");
    exit();
}

// Processar venda
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $cliente_id = $_POST['cliente_id'] ?: null;
    $itens = json_decode($_POST['itens_json'], true);
    $total = $_POST['total'];
    $metodo_pagamento = $_POST['metodo_pagamento'];
    $observacoes = $mysqli->real_escape_string($_POST['observacoes'] ?? '');
    
    try {
        $mysqli->begin_transaction();
        
        // Registrar venda
        $stmt = $mysqli->prepare("INSERT INTO vendas (usuario_id, cliente_id, total, forma_pagamento, observacoes) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("iidss", $_SESSION['usuario_id'], $cliente_id, $total, $metodo_pagamento, $observacoes);
        $stmt->execute();
        $venda_id = $mysqli->insert_id;
        
        // Registrar itens da venda e atualizar estoque
        foreach ($itens as $item) {
            $stmt = $mysqli->prepare("INSERT INTO itens_venda (venda_id, produto_id, quantidade, preco_unitario) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("iidd", $venda_id, $item['id'], $item['quantidade'], $item['preco']);
            $stmt->execute();
            
            // Atualizar estoque
            $stmt = $mysqli->prepare("UPDATE produtos SET quantidade_estoque = quantidade_estoque - ? WHERE id = ?");
            $stmt->bind_param("ii", $item['quantidade'], $item['id']);
            $stmt->execute();
        }
        
        $mysqli->commit();
        $_SESSION['mensagem_sucesso'] = "Venda registrada com sucesso! ID: $venda_id";
        header("Location: detalhes_venda.php?id=$venda_id");
        exit();
    } catch (Exception $e) {
        $mysqli->rollback();
        $_SESSION['mensagem_erro'] = "Erro ao registrar venda: " . $e->getMessage();
    }
}

// Obter produtos e clientes
$produtos = $mysqli->query("SELECT id, nome, preco_venda, quantidade_estoque FROM produtos WHERE ativo = 1 ORDER BY nome")->fetch_all(MYSQLI_ASSOC);
$clientes = $mysqli->query("SELECT id, nome FROM clientes WHERE ativo = 1 ORDER BY nome")->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrar Venda - Sistema Mercearia</title>
    <link rel="stylesheet" href="css/style.css">
     <link rel="stylesheet" href="css/index.css">
    <link rel="stylesheet" href="css/vendas.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <?php include 'includes/header_admin1.php'; ?>

    <div class="container">
        <h1><i class="fas fa-cash-register"></i> Registar Nova Venda</h1>
        
        <?php if (isset($_SESSION['mensagem_erro'])): ?>
            <div class="alert alert-danger">
                <?= htmlspecialchars($_SESSION['mensagem_erro']); unset($_SESSION['mensagem_erro']); ?>
            </div>
        <?php endif; ?>
        
        <form id="form-venda" method="POST">
            <div class="form-row">
                <div class="form-group">
                    <label for="cliente_id">Cliente (opcional)</label>
                    <select name="cliente_id" id="cliente_id">
                        <option value="">Selecione um cliente...</option>
                        <?php foreach ($clientes as $cliente): ?>
                            <option value="<?= $cliente['id'] ?>"><?= htmlspecialchars($cliente['nome']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="metodo_pagamento">Método de Pagamento*</label>
                    <select name="metodo_pagamento" id="metodo_pagamento" required>
                        <option value="Dinheiro">Dinheiro</option>
                        <option value="Cartão Débito">Cartão Débito</option>
                        <option value="Cartão Crédito">Cartão Crédito</option>
                        <option value="Transferência">Transferência</option>
                        <option value="MB Way">MB Way</option>
                    </select>
                </div>
            </div>
            
            <div class="form-group">
                <label for="observacoes">Observações</label>
                <textarea name="observacoes" id="observacoes" rows="2"></textarea>
            </div>
            
            <h3>Itens da Venda</h3>
            <div class="produto-selecao">
                <select id="produto-select">
                    <option value="">Selecione um produto...</option>
                    <?php foreach ($produtos as $produto): ?>
                        <option value="<?= $produto['id'] ?>" 
                            data-preco="<?= number_format($produto['preco_venda'], 2, '.', '') ?>"
                            data-estoque="<?= $produto['quantidade_estoque'] ?>">
                            <?= htmlspecialchars($produto['nome']) ?> - 
                            <?= number_format($produto['preco_venda'], 2, ',', '') ?> MZN
                        </option>
                    <?php endforeach; ?>
                </select>
                <input type="number" id="produto-quantidade" min="1" value="1" placeholder="Qtd">
                <button type="button" id="adicionar-item" class="btn btn-sm btn-primary">
                    <i class="fas fa-plus"></i> Adicionar
                </button>
            </div>
            
            <div class="table-responsive">
                <table id="itens-venda">
                    <thead>
                        <tr>
                            <th>Produto</th>
                            <th>Preço Unit.</th>
                            <th>Quantidade</th>
                            <th>Subtotal</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <!-- Itens serão adicionados dinamicamente -->
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="3" class="text-right"><strong>Total:</strong></td>
                            <td id="total-venda">0,00 MZN</td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            
            <input type="hidden" name="itens_json" id="itens_json">
            <input type="hidden" name="total" id="total">
            
            <div class="form-actions">
                <button type="submit" id="finalizar-venda" class="btn btn-success" disabled>
                    <i class="fas fa-check-circle"></i> Finalizar Venda
                </button>
                <button type="button" id="cancelar-venda" class="btn btn-danger">
                    <i class="fas fa-times-circle"></i> Cancelar
                </button>
            </div>
        </form>
    </div>
    
    <?php include 'includes/footer.php'; ?>
    
    <script>
        // Lógica para adicionar itens à venda
        document.getElementById('adicionar-item').addEventListener('click', function() {
            const produtoSelect = document.getElementById('produto-select');
            const produtoId = produtoSelect.value;
            const produtoOption = produtoSelect.options[produtoSelect.selectedIndex];
            const produtoNome = produtoOption.text.split(' - ')[0];
            const produtoPreco = parseFloat(produtoOption.getAttribute('data-preco'));
            const produtoEstoque = parseInt(produtoOption.getAttribute('data-estoque'));
            const quantidade = parseInt(document.getElementById('produto-quantidade').value);
            
            if (!produtoId || quantidade < 1) {
                alert('Selecione um produto e uma quantidade válida!');
                return;
            }
            
            if (quantidade > produtoEstoque) {
                alert('Quantidade indisponível em estoque!');
                return;
            }
            
            // Adicionar item à tabela
            const tbody = document.querySelector('#itens-venda tbody');
            const novoItem = document.createElement('tr');
            novoItem.dataset.id = produtoId;
            novoItem.innerHTML = `
                <td>${produtoNome}</td>
                <td>${produtoPreco.toFixed(2).replace('.', ',')} MZN</td>
                <td>${quantidade}</td>
                <td>${(produtoPreco * quantidade).toFixed(2).replace('.', ',')} MZN</td>
                <td>
                    <button type="button" class="btn btn-xs btn-danger remover-item">
                        <i class="fas fa-trash-alt"></i>
                    </button>
                </td>
            `;
            tbody.appendChild(novoItem);
            
            // Atualizar total
            atualizarTotal();
            
            // Limpar seleção
            produtoSelect.value = '';
            document.getElementById('produto-quantidade').value = '1';
        });
        
        // Remover item da venda
        document.addEventListener('click', function(e) {
            if (e.target.classList.contains('remover-item') || e.target.closest('.remover-item')) {
                e.target.closest('tr').remove();
                atualizarTotal();
            }
        });
        
        // Atualizar total da venda
        function atualizarTotal() {
            let total = 0;
            const itens = [];
            
            document.querySelectorAll('#itens-venda tbody tr').forEach(row => {
                const preco = parseFloat(row.cells[1].textContent.split(' ')[0].replace(',', '.'));
                const quantidade = parseInt(row.cells[2].textContent);
                const subtotal = preco * quantidade;
                
                total += subtotal;
                
                itens.push({
                    id: row.dataset.id,
                    nome: row.cells[0].textContent,
                    preco: preco,
                    quantidade: quantidade
                });
            });
            
            document.getElementById('total-venda').textContent = total.toFixed(2).replace('.', ',') + ' MZN';
            document.getElementById('itens_json').value = JSON.stringify(itens);
            document.getElementById('total').value = total;
            document.getElementById('finalizar-venda').disabled = itens.length === 0;
        }
        
        // Cancelar venda
        document.getElementById('cancelar-venda').addEventListener('click', function() {
            if (confirm('Tem certeza que deseja cancelar esta venda?')) {
                window.location.href = 'vendas.php';
            }
        });
    </script>
</body>
</html>