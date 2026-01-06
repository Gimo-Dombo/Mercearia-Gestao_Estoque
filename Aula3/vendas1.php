<?php
session_start();
require 'db.php'; // Alterado de 'include' para 'require' para garantir que o arquivo seja carregado
/*
if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit();
}*/



$mensagem_sucesso = '';
$mensagem_erro = '';

// Processar venda
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['finalizar_venda'])) {
    $itens = json_decode($_POST['itens_venda'], true);
    $forma_pagamento = $_POST['forma_pagamento'];
    $observacoes = $_POST['observacoes'];
    $total = floatval($_POST['total']);
    
    // Iniciar transação
    $db->getConnection()->begin_transaction();
    
    try {
        // Inserir venda
        $sql_venda = "INSERT INTO vendas (usuario_id, total, forma_pagamento, observacoes) VALUES (?, ?, ?, ?)";
        $venda_id = $db->insert($sql_venda, [
            $_SESSION['usuario_id'],
            $total,
            $forma_pagamento,
            $observacoes
        ], "idss");
        
        if (!$venda_id) {
            throw new Exception("Erro ao registrar venda");
        }
        
        // Inserir itens da venda e atualizar estoque
        foreach ($itens as $item) {
            $produto_id = intval($item['id']);
            $quantidade = floatval($item['quantidade']);
            $preco_unitario = floatval($item['preco']);
            $subtotal = floatval($item['subtotal']);
            
            // Inserir item da venda
            $sql_item = "INSERT INTO itens_venda (venda_id, produto_id, quantidade, preco_unitario, subtotal) VALUES (?, ?, ?, ?, ?)";
            $result = $db->executeQuery($sql_item, [
                $venda_id,
                $produto_id,
                $quantidade,
                $preco_unitario,
                $subtotal
            ], "iiddd");
            
            if (!$result) {
                throw new Exception("Erro ao registrar item da venda");
            }
            
            // Atualizar estoque
            $sql_estoque = "UPDATE produtos SET quantidade_estoque = quantidade_estoque - ? WHERE id = ?";
            $result = $db->executeQuery($sql_estoque, [$quantidade, $produto_id], "di");
            
            if (!$result || $db->getConnection()->affected_rows === 0) {
                throw new Exception("Erro ao atualizar estoque do produto ID $produto_id");
            }
        }
        
        // Commit da transação
        $db->getConnection()->commit();
        
        $mensagem_sucesso = "Venda realizada com sucesso! Nº $venda_id";
        registrarLog($_SESSION['usuario_id'], 'Venda Realizada', "Venda nº $venda_id no valor de $total MZN");
        
        // Redirecionar para evitar reenvio do formulário
        header("Location: vendas.php?sucesso=1&venda_id=$venda_id");
        exit();
    } catch (Exception $e) {
        $db->getConnection()->rollback();
        $mensagem_erro = "Erro ao processar venda: " . $e->getMessage();
    }
}

// Obter lista de produtos para o autocomplete
//$produtos = $db->fetchAll("SELECT id, nome, preco_venda, quantidade_estoque, tipo_quantidade FROM produtos WHERE ativo = TRUE ORDER BY nome");

// Verificar se há mensagem de sucesso na URL
if (isset($_GET['sucesso']) && isset($_GET['venda_id'])) {
    $venda_id = intval($_GET['venda_id']);
    $mensagem_sucesso = "Venda realizada com sucesso! Nº $venda_id";
}
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vendas - Sistema de Estoque</title>
    <link rel="stylesheet" href="css/style.css">
     <link rel="stylesheet" href="css/style1.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container">
        <h1>Registro de Vendas</h1>
        
        <?php if (!empty($mensagem_sucesso)): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($mensagem_sucesso); ?></div>
        <?php endif; ?>
        
        <?php if (!empty($mensagem_erro)): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($mensagem_erro); ?></div>
        <?php endif; ?>
        
        <div class="venda-container">
            <div class="produtos-lista">
                <h2>Produtos Disponíveis</h2>
                <div class="search-box">
                    <input type="text" id="search-produto" placeholder="Buscar produto...">
                    <button onclick="buscarProduto()"><i class="fas fa-search"></i></button>
                </div>
                
                <div class="produtos-grid" id="produtos-grid">
                    <?php foreach ($produtos as $produto): ?>
                        <div class="produto-card" onclick="adicionarAoCarrinho(<?php echo $produto['id']; ?>, '<?php echo htmlspecialchars($produto['nome'], ENT_QUOTES); ?>', <?php echo $produto['preco_venda']; ?>, <?php echo $produto['quantidade_estoque']; ?>)">
                            <h3><?php echo htmlspecialchars($produto['nome']); ?></h3>
                            <p>Preço: <?php echo number_format($produto['preco_venda'], 2, ',', '.'); ?> MZN</p>
                            <p>Estoque: <?php echo $produto['quantidade_estoque']; ?> <?php echo htmlspecialchars($produto['tipo_quantidade']); ?></p>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            
            <div class="carrinho-container">
                <h2>Carrinho de Vendas</h2>
                <form method="POST" action="vendas.php" id="form-venda">
                    <div class="carrinho-itens" id="carrinho-itens">
                        <div class="carrinho-vazio">Nenhum produto adicionado</div>
                    </div>
                    
                    <div class="carrinho-total">
                        <h3>Total: <span id="total-venda">0.00</span> MZN</h3>
                        <input type="hidden" name="total" id="total-hidden" value="0">
                        <input type="hidden" name="itens_venda" id="itens-venda" value="[]">
                    </div>
                    
                    <div class="form-group">
                        <label for="forma_pagamento">Forma de Pagamento:</label>
                        <select id="forma_pagamento" name="forma_pagamento" required>
                            <option value="dinheiro">Dinheiro</option>
                            <option value="cartao">Cartão</option>
                            <option value="transferencia">Transferência</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="observacoes">Observações:</label>
                        <textarea id="observacoes" name="observacoes" rows="2"></textarea>
                    </div>
                    
                    <button type="submit" name="finalizar_venda" class="btn btn-primary btn-block">Finalizar Venda</button>
                </form>
            </div>
        </div>
    </div>
    
    <?php include 'includes/footer.php'; ?>
    <script>
        let carrinho = [];
        
        function buscarProduto() {
            const termo = document.getElementById('search-produto').value.toLowerCase();
            const produtos = document.querySelectorAll('.produto-card');
            
            produtos.forEach(produto => {
                const nome = produto.querySelector('h3').textContent.toLowerCase();
                produto.style.display = nome.includes(termo) ? 'block' : 'none';
            });
        }
        
        function adicionarAoCarrinho(id, nome, preco, estoque) {
            const index = carrinho.findIndex(item => item.id === id);
            
            if (index >= 0) {
                if (carrinho[index].quantidade < estoque) {
                    carrinho[index].quantidade += 1;
                    carrinho[index].subtotal = carrinho[index].quantidade * preco;
                } else {
                    alert('Quantidade em estoque insuficiente!');
                    return;
                }
            } else {
                if (estoque > 0) {
                    carrinho.push({
                        id: id,
                        nome: nome,
                        preco: preco,
                        quantidade: 1,
                        subtotal: preco
                    });
                } else {
                    alert('Produto sem estoque disponível!');
                    return;
                }
            }
            
            atualizarCarrinho();
        }
        
        function removerDoCarrinho(id) {
            carrinho = carrinho.filter(item => item.id !== id);
            atualizarCarrinho();
        }
        
        function atualizarQuantidade(id, novaQuantidade) {
            const index = carrinho.findIndex(item => item.id === id);
            
            if (index >= 0) {
                novaQuantidade = parseInt(novaQuantidade);
                if (novaQuantidade > 0) {
                    carrinho[index].quantidade = novaQuantidade;
                    carrinho[index].subtotal = carrinho[index].quantidade * carrinho[index].preco;
                    atualizarCarrinho();
                } else {
                    removerItem(id);
                }
            }
        }
        
        function atualizarCarrinho() {
            const carrinhoItens = document.getElementById('carrinho-itens');
            const totalSpan = document.getElementById('total-venda');
            const totalHidden = document.getElementById('total-hidden');
            const itensVenda = document.getElementById('itens-venda');
            
            if (carrinho.length === 0) {
                carrinhoItens.innerHTML = '<div class="carrinho-vazio">Nenhum produto adicionado</div>';
                totalSpan.textContent = '0.00';
                totalHidden.value = '0';
                itensVenda.value = '[]';
                return;
            }
            
            let html = '';
            let total = 0;
            
            carrinho.forEach(item => {
                total += item.subtotal;
                html += `
                    <div class="carrinho-item">
                        <div class="item-info">
                            <h4>${item.nome}</h4>
                            <p>${item.preco.toFixed(2)} MZN/un</p>
                        </div>
                        <div class="item-controles">
                            <input type="number" value="${item.quantidade}" min="1" 
                                   onchange="atualizarQuantidade(${item.id}, this.value)">
                            <span class="subtotal">${item.subtotal.toFixed(2)} MZN</span>
                            <button type="button" onclick="removerDoCarrinho(${item.id})">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    </div>
                `;
            });
            
            carrinhoItens.innerHTML = html;
            totalSpan.textContent = total.toFixed(2);
            totalHidden.value = total;
            itensVenda.value = JSON.stringify(carrinho);
        }
        
        document.getElementById('search-produto').addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                buscarProduto();
            }
        });
    </script>
</body>
</html>