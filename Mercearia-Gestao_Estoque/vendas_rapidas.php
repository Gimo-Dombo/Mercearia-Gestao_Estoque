<?php
session_start();
include 'db.php';

if (!isset($_SESSION['usuario_id']) || !isset($_SESSION['caixa_id'])) {
    header("Location: abrir_caixa.php");
    exit();
}

$produtos = [];
$carrinho = $_SESSION['carrinho_rapido'] ?? [];
$total_carrinho = 0;

// Buscar produtos ativos
$query = "SELECT id, codigo_barras, nome, preco_venda, quantidade_estoque 
          FROM produtos 
          WHERE ativo = TRUE 
          ORDER BY nome";
$result = $mysqli->query($query);
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $produtos[] = $row;
    }
}

// Adicionar produto ao carrinho
if (isset($_POST['adicionar_produto'])) {
    $produto_id = $_POST['produto_id'];
    $quantidade = floatval($_POST['quantidade']);
    
    // Buscar informações do produto
    $query = "SELECT id, nome, preco_venda FROM produtos WHERE id = ?";
    $stmt = $mysqli->prepare($query);
    $stmt->bind_param("i", $produto_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $produto = $result->fetch_assoc();
        
        if (isset($carrinho[$produto_id])) {
            $carrinho[$produto_id]['quantidade'] += $quantidade;
        } else {
            $carrinho[$produto_id] = [
                'nome' => $produto['nome'],
                'preco' => $produto['preco_venda'],
                'quantidade' => $quantidade
            ];
        }
        
        $_SESSION['carrinho_rapido'] = $carrinho;
    }
}

// Remover produto do carrinho
if (isset($_GET['remover'])) {
    $produto_id = $_GET['remover'];
    unset($carrinho[$produto_id]);
    $_SESSION['carrinho_rapido'] = $carrinho;
}

// Limpar carrinho
if (isset($_POST['limpar_carrinho'])) {
    $_SESSION['carrinho_rapido'] = [];
    $carrinho = [];
}

// Finalizar venda
if (isset($_POST['finalizar_venda'])) {
    if (!empty($carrinho)) {
        try {
            $mysqli->begin_transaction();
            
            // Calcular total
            $total_venda = 0;
            foreach ($carrinho as $item) {
                $total_venda += $item['preco'] * $item['quantidade'];
            }
            
            // Inserir venda
            $query = "INSERT INTO vendas (usuario_id, caixa_id, total, status_pagamento, forma_pagamento) 
                     VALUES (?, ?, ?, 'pago', ?)";
            $stmt = $mysqli->prepare($query);
            $stmt->bind_param("iids", $_SESSION['usuario_id'], $_SESSION['caixa_id'], $total_venda, $_POST['forma_pagamento']);
            $stmt->execute();
            $venda_id = $stmt->insert_id;
            
            // Inserir itens da venda e atualizar estoque
            foreach ($carrinho as $produto_id => $item) {
                // Inserir item
                $query_item = "INSERT INTO itens_venda (venda_id, produto_id, quantidade, preco_unitario) 
                              VALUES (?, ?, ?, ?)";
                $stmt_item = $mysqli->prepare($query_item);
                $stmt_item->bind_param("iidd", $venda_id, $produto_id, $item['quantidade'], $item['preco']);
                $stmt_item->execute();
                
                // Atualizar estoque
                $query_estoque = "UPDATE produtos SET quantidade_estoque = quantidade_estoque - ? 
                                 WHERE id = ?";
                $stmt_estoque = $mysqli->prepare($query_estoque);
                $stmt_estoque->bind_param("di", $item['quantidade'], $produto_id);
                $stmt_estoque->execute();
            }
            
            // Atualizar saldo do caixa
            $query_caixa = "UPDATE caixas SET saldo_atual = saldo_atual + ? 
                           WHERE id = ?";
            $stmt_caixa = $mysqli->prepare($query_caixa);
            $stmt_caixa->bind_param("di", $total_venda, $_SESSION['caixa_id']);
            $stmt_caixa->execute();
            
            $mysqli->commit();
            
            // Limpar carrinho e redirecionar
            $_SESSION['carrinho_rapido'] = [];
            $_SESSION['venda_sucesso'] = [
                'id' => $venda_id,
                'total' => $total_venda,
                'forma_pagamento' => $_POST['forma_pagamento']
            ];
            
            header("Location: comprovante_venda.php?id=" . $venda_id);
            exit();
            
        } catch (Exception $e) {
            $mysqli->rollback();
            $erro = "Erro ao processar venda: " . $e->getMessage();
        }
    }
}

// Calcular total do carrinho
foreach ($carrinho as $item) {
    $total_carrinho += $item['preco'] * $item['quantidade'];
}
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Venda Rápida - Sistema de Caixa</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Roboto', sans-serif;
        }

        body {
            background: #f5f7fa;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }

        .header {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }

        .header h1 {
            color: #1a73e8;
            margin-bottom: 5px;
        }

        .grid {
            display: grid;
            grid-template-columns: 1fr 400px;
            gap: 20px;
        }

        .produtos-section {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .carrinho-section {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            position: sticky;
            top: 20px;
            height: fit-content;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-control {
            width: 100%;
            padding: 10px;
            border: 2px solid #e1e5e9;
            border-radius: 5px;
            font-size: 14px;
        }

        .btn {
            padding: 10px 15px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .btn-primary {
            background: #1a73e8;
            color: white;
        }

        .btn-success {
            background: #34a853;
            color: white;
        }

        .btn-danger {
            background: #ea4335;
            color: white;
        }

        .btn-block {
            width: 100%;
            padding: 12px;
        }

        .produto-item {
            display: flex;
            justify-content: between;
            align-items: center;
            padding: 15px;
            border-bottom: 1px solid #eee;
            cursor: pointer;
            transition: background 0.3s ease;
        }

        .produto-item:hover {
            background: #f8f9fa;
        }

        .produto-info {
            flex: 1;
        }

        .produto-nome {
            font-weight: 500;
            margin-bottom: 5px;
        }

        .produto-detalhes {
            font-size: 12px;
            color: #666;
        }

        .carrinho-item {
            display: flex;
            justify-content: between;
            align-items: center;
            padding: 10px 0;
            border-bottom: 1px solid #eee;
        }

        .carrinho-info {
            flex: 1;
        }

        .carrinho-total {
            font-size: 18px;
            font-weight: 600;
            color: #1a73e8;
            text-align: center;
            margin: 20px 0;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 5px;
        }

        .search-box {
            position: relative;
            margin-bottom: 20px;
        }

        .search-box input {
            padding-left: 40px;
        }

        .search-box i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #666;
        }

        .estoque-baixo {
            color: #ea4335;
            font-weight: 500;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1><i class="fas fa-bolt"></i> Venda Rápida</h1>
            <p>Atendimento ágil e eficiente</p>
        </div>

        <?php if (isset($erro)): ?>
            <div style="background: #f8d7da; color: #721c24; padding: 15px; border-radius: 5px; margin-bottom: 20px;">
                <?php echo $erro; ?>
            </div>
        <?php endif; ?>

        <div class="grid">
            <!-- Seção de Produtos -->
            <div class="produtos-section">
                <div class="search-box">
                    <i class="fas fa-search"></i>
                    <input type="text" id="search" class="form-control" placeholder="Buscar produto...">
                </div>

                <form method="POST" action="">
                    <div class="form-group">
                        <label>Selecionar Produto</label>
                        <select name="produto_id" class="form-control" required>
                            <option value="">Selecione um produto</option>
                            <?php foreach ($produtos as $produto): ?>
                                <option value="<?php echo $produto['id']; ?>" 
                                        data-preco="<?php echo $produto['preco_venda']; ?>"
                                        data-estoque="<?php echo $produto['quantidade_estoque']; ?>">
                                    <?php echo $produto['nome']; ?> - 
                                    MZN <?php echo number_format($produto['preco_venda'], 2, ',', '.'); ?>
                                    <?php if ($produto['quantidade_estoque'] < 5): ?>
                                        (Estoque: <span class="estoque-baixo"><?php echo $produto['quantidade_estoque']; ?></span>)
                                    <?php else: ?>
                                        (Estoque: <?php echo $produto['quantidade_estoque']; ?>)
                                    <?php endif; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Quantidade</label>
                        <input type="number" name="quantidade" class="form-control" value="1" min="0.001" step="0.001" required>
                    </div>

                    <button type="submit" name="adicionar_produto" class="btn btn-primary btn-block">
                        <i class="fas fa-plus"></i> Adicionar ao Carrinho
                    </button>
                </form>

                <div style="margin-top: 20px;">
                    <h3>Produtos Disponíveis</h3>
                    <div id="produtos-list">
                        <?php foreach ($produtos as $produto): ?>
                            <div class="produto-item" onclick="selecionarProduto(<?php echo $produto['id']; ?>)">
                                <div class="produto-info">
                                    <div class="produto-nome"><?php echo $produto['nome']; ?></div>
                                    <div class="produto-detalhes">
                                        MZN <?php echo number_format($produto['preco_venda'], 2, ',', '.'); ?> 
                                        | Estoque: <?php echo $produto['quantidade_estoque']; ?>
                                        <?php if ($produto['codigo_barras']): ?>
                                            | Cód: <?php echo $produto['codigo_barras']; ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <i class="fas fa-chevron-right"></i>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Seção do Carrinho -->
            <div class="carrinho-section">
                <h3><i class="fas fa-shopping-cart"></i> Carrinho</h3>
                
                <?php if (empty($carrinho)): ?>
                    <p style="text-align: center; color: #666; margin: 40px 0;">
                        <i class="fas fa-shopping-cart" style="font-size: 48px; opacity: 0.3; margin-bottom: 10px;"></i><br>
                        Carrinho vazio
                    </p>
                <?php else: ?>
                    <div style="max-height: 400px; overflow-y: auto;">
                        <?php foreach ($carrinho as $produto_id => $item): ?>
                            <div class="carrinho-item">
                                <div class="carrinho-info">
                                    <strong><?php echo $item['nome']; ?></strong><br>
                                    <small>
                                        <?php echo $item['quantidade']; ?> x 
                                        MZN <?php echo number_format($item['preco'], 2, ',', '.'); ?>
                                    </small>
                                </div>
                                <div>
                                    <strong>MZN <?php echo number_format($item['preco'] * $item['quantidade'], 2, ',', '.'); ?></strong>
                                    <a href="?remover=<?php echo $produto_id; ?>" style="color: #ea4335; margin-left: 10px;">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="carrinho-total">
                        Total: MZN <?php echo number_format($total_carrinho, 2, ',', '.'); ?>
                    </div>

                    <form method="POST" action="">
                        <div class="form-group">
                            <label>Forma de Pagamento</label>
                            <select name="forma_pagamento" class="form-control" required>
                                <option value="dinheiro">Dinheiro</option>
                                <option value="pix">PIX</option>
                                <option value="cartao_debito">Cartão Débito</option>
                                <option value="cartao_credito">Cartão Crédito</option>
                                <option value="transferencia">Transferência</option>
                            </select>
                        </div>

                        <button type="submit" name="finalizar_venda" class="btn btn-success btn-block">
                            <i class="fas fa-check"></i> Finalizar Venda
                        </button>
                    </form>

                    <form method="POST" action="" style="margin-top: 10px;">
                        <button type="submit" name="limpar_carrinho" class="btn btn-danger btn-block">
                            <i class="fas fa-trash"></i> Limpar Carrinho
                        </button>
                    </form>
                <?php endif; ?>

                <a href="dashboard.php" style="display: block; text-align: center; margin-top: 20px; color: #666;">
                    <i class="fas fa-arrow-left"></i> Voltar ao Dashboard
                </a>
            </div>
        </div>
    </div>

    <script>
        function selecionarProduto(produtoId) {
            document.querySelector('select[name="produto_id"]').value = produtoId;
        }

        // Busca em tempo real
        document.getElementById('search').addEventListener('input', function(e) {
            const searchTerm = e.target.value.toLowerCase();
            const produtos = document.querySelectorAll('.produto-item');
            
            produtos.forEach(produto => {
                const nome = produto.querySelector('.produto-nome').textContent.toLowerCase();
                if (nome.includes(searchTerm)) {
                    produto.style.display = 'flex';
                } else {
                    produto.style.display = 'none';
                }
            });
        });

        // Atualizar quantidade máxima baseada no estoque
        document.querySelector('select[name="produto_id"]').addEventListener('change', function(e) {
            const selectedOption = this.options[this.selectedIndex];
            const estoque = selectedOption.getAttribute('data-estoque');
            const quantidadeInput = document.querySelector('input[name="quantidade"]');
            
            if (estoque) {
                quantidadeInput.max = estoque;
            }
        });

        // Teclas de atalho
        document.addEventListener('keydown', function(e) {
            if (e.ctrlKey && e.key === 'Enter') {
                document.querySelector('button[name="finalizar_venda"]').click();
            }
        });
    </script>
</body>
</html>