<?php
session_start();
include 'db.php';
/*
if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit();
}
*/

// Processar venda
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['finalizar_venda'])) {
    $itens = json_decode($_POST['itens_venda'], true);
    $forma_pagamento = $mysqli->real_escape_string($_POST['forma_pagamento']);
    $observacoes = $mysqli->real_escape_string($_POST['observacoes']);
    $total = floatval($_POST['total']);
    
    // Iniciar transação
    $mysqli->begin_transaction();
    
    try {
        // Inserir venda
        $stmt = $mysqli->prepare("INSERT INTO vendas (usuario_id, total, forma_pagamento, observacoes) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("idss", $_SESSION['usuario_id'], $total, $forma_pagamento, $observacoes);
        $stmt->execute();
        $venda_id = $mysqli->insert_id;
        $stmt->close();
        
        // Inserir itens da venda e atualizar estoque
        foreach ($itens as $item) {
            $produto_id = intval($item['id']);
            $quantidade = floatval($item['quantidade']);
            $preco_unitario = floatval($item['preco']);
            $subtotal = floatval($item['subtotal']);
            
            // Inserir item da venda
            $stmt = $mysqli->prepare("INSERT INTO itens_venda (venda_id, produto_id, quantidade, preco_unitario, subtotal) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("iiddd", $venda_id, $produto_id, $quantidade, $preco_unitario, $subtotal);
            $stmt->execute();
            $stmt->close();
            
            // Atualizar estoque
            $stmt = $mysqli->prepare("UPDATE produtos SET quantidade_estoque = quantidade_estoque - ? WHERE id = ?");
            $stmt->bind_param("di", $quantidade, $produto_id);
            $stmt->execute();
            $stmt->close();
        }
        
        // Commit da transação
        $mysqli->commit();
        
        $mensagem_sucesso = "Venda realizada com sucesso! Nº $venda_id";
        registrarLog($_SESSION['usuario_id'], 'Venda Realizada', "Venda nº $venda_id no valor de $total MZN");
        
        // Redirecionar para evitar reenvio do formulário
        header("Location: vendas.php?sucesso=1&venda_id=$venda_id");
        exit();
    } catch (Exception $e) {
        // Rollback em caso de erro
        $mysqli->rollback();
        $mensagem_erro = "Erro ao processar venda: " . $e->getMessage();
    }
}

// Obter lista de produtos para o autocomplete
$produtos = [];
$query = "SELECT id, nome, preco_venda, quantidade_estoque, tipo_quantidade FROM produtos WHERE ativo = TRUE ORDER BY nome";
$result = $mysqli->query($query);
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $produtos[] = $row;
    }
}

// Verificar se há mensagem de sucesso na URL
if (isset($_GET['sucesso'])) {
    $venda_id = intval($_GET['venda_id']);
    $mensagem_sucesso = "Venda realizada com sucesso! Nº $venda_id";
}

function registrarLog($mensagem, $tipo = 'info', $usuario_id = null) {
    global $mysqli;
    
    $tiposPermitidos = ['info', 'aviso', 'erro', 'seguranca'];
    $tipo = in_array($tipo, $tiposPermitidos) ? $tipo : 'info';
    
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'DESCONHECIDO';
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'DESCONHECIDO';
    
    $query = "INSERT INTO logs (usuario_id, acao, descricao, ip, tipo) 
              VALUES (?, ?, ?, ?, ?)";
    $stmt = $mysqli->prepare($query);
    $stmt->bind_param("issss", 
        $usuario_id, 
        $tipo, 
        $mensagem, 
        $ip, 
        $user_agent
    );
    $stmt->execute();
    $stmt->close();
    
    // Também registra no arquivo de log do servidor
    error_log("[$tipo] $mensagem - IP: $ip - User Agent: $user_agent");
}


?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vendas - Sistema de Estoque</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/index.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container">
        <h1>Registro de Vendas</h1>
        
        <?php if (isset($mensagem_sucesso)): ?>
            <div class="alert alert-success"><?php echo $mensagem_sucesso; ?></div>
        <?php endif; ?>
        
        <?php if (isset($mensagem_erro)): ?>
            <div class="alert alert-danger"><?php echo $mensagem_erro; ?></div>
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
                        <div class="produto-card" onclick="adicionarAoCarrinho(<?php echo $produto['id']; ?>, '<?php echo addslashes($produto['nome']); ?>', <?php echo $produto['preco_venda']; ?>, <?php echo $produto['quantidade_estoque']; ?>)">
                            <h3><?php echo $produto['nome']; ?></h3>
                            <p>Preço: <?php echo number_format($produto['preco_venda'], 2, ',', '.'); ?> MZN</p>
                            <p>Estoque: <?php echo $produto['quantidade_estoque']; ?> <?php echo $produto['tipo_quantidade']; ?></p>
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
    <script src="js/script.js"></script>
    <script src="js/index.js"></script>
    <script>
        let carrinho = [];
        
        function buscarProduto() {
            const termo = document.getElementById('search-produto').value.toLowerCase();
            const produtos = document.querySelectorAll('.produto-card');
            
            produtos.forEach(produto => {
                const nome = produto.querySelector('h3').textContent.toLowerCase();
                if (nome.includes(termo)) {
                    produto.style.display = 'block';
                } else {
                    produto.style.display = 'none';
                }
            });
        }
        
        function adicionarAoCarrinho(id, nome, preco, estoque) {
            // Verificar se o produto já está no carrinho
            const index = carrinho.findIndex(item => item.id === id);
            
            if (index >= 0) {
                // Aumentar quantidade se ainda houver estoque
                if (carrinho[index].quantidade < estoque) {
                    carrinho[index].quantidade += 1;
                    carrinho[index].subtotal = carrinho[index].quantidade * preco;
                } else {
                    alert('Quantidade em estoque insuficiente!');
                    return;
                }
            } else {
                // Adicionar novo item ao carrinho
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
                // Verificar estoque máximo (simplificado - na prática, deveria verificar no banco)
                const estoqueMaximo = 100; // Isso deveria ser obtido do banco
                
                if (novaQuantidade > 0 && novaQuantidade <= estoqueMaximo) {
                    carrinho[index].quantidade = novaQuantidade;
                    carrinho[index].subtotal = carrinho[index].quantidade * carrinho[index].preco;
                    atualizarCarrinho();
                } else {
                    alert('Quantidade inválida!');
                    // Restaurar valor anterior
                    document.querySelector(`.quantidade[data-id="${id}"]`).value = carrinho[index].quantidade;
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
                            <input type="number" class="quantidade" data-id="${item.id}" 
                                   value="${item.quantidade}" min="1" 
                                   onchange="atualizarQuantidade(${item.id}, this.value)">
                            <span class="subtotal">${item.subtotal.toFixed(2)} MZN</span>
                            <button class="btn-remover" onclick="removerDoCarrinho(${item.id})">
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
        
        // Permitir busca ao pressionar Enter
        document.getElementById('search-produto').addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                buscarProduto();
            }
        });
    </script>
</body>
</html>