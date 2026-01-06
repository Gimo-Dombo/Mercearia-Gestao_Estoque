<?php
session_start();
include '../../Conexao-e-Acesso-Seguranca/conexao.php';

// Verifica se o usuário está logado e tem permissão
/* if (!isset($_SESSION['usuario_id']) || !in_array($_SESSION['nivel_acesso'], ['funcionario-balcao', 'gerente', 'administrador', 'patrao'])) {
    header("Location:  ./../../../login.html");
    exit;
}   */ 
if (!isset($_SESSION['usuario_id'])) {
    header("Location: ./../../../login.html");
    exit;
}

// Inicializa variáveis
$erro = '';
$sucesso = '';
$clientes = [];
$produtos = [];
$mesas = [];

// Busca clientes, produtos e mesas disponíveis
try {
    // Busca clientes ativos
    $sql_clientes = "SELECT id, nome, email, celular FROM clientes WHERE ativo = 1 ORDER BY nome";
    $clientes = $mysqli->query($sql_clientes)->fetch_all(MYSQLI_ASSOC);

    // Busca produtos disponíveis
    $sql_produtos = "SELECT p.id, p.nome, p.preco, c.nome as categoria 
                     FROM produtos p
                     JOIN categorias c ON p.categoria_id = c.id
                     WHERE p.disponivel = 1
                     ORDER BY c.ordem, p.nome";
    $produtos = $mysqli->query($sql_produtos)->fetch_all(MYSQLI_ASSOC);

    // Busca mesas disponíveis
    $sql_mesas = "SELECT id, numero, capacidade FROM mesas WHERE status = 'livre' ORDER BY numero";
    $mesas = $mysqli->query($sql_mesas)->fetch_all(MYSQLI_ASSOC);
} catch (Exception $e) {
    $erro = "Erro ao carregar dados: " . $e->getMessage();
}

// Processa o formulário quando enviado
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $mysqli->begin_transaction();

        // Validação básica
        if (empty($_POST['cliente_id'])) {
            throw new Exception("Selecione um cliente");
        }

        if (empty($_POST['itens']) || !is_array($_POST['itens'])) {
            throw new Exception("Adicione pelo menos um item ao pedido");
        }

        // Dados do pedido
        $cliente_id = (int)$_POST['cliente_id'];
        $mesa_id = !empty($_POST['mesa_id']) ? (int)$_POST['mesa_id'] : null;
        $observacoes = $mysqli->real_escape_string($_POST['observacoes'] ?? '');
        $metodo_pagamento = $mysqli->real_escape_string($_POST['metodo_pagamento'] ?? 'dinheiro');
        $tipo_pedido = $mysqli->real_escape_string($_POST['tipo_pedido'] ?? 'delivery');
        $taxa_entrega = $tipo_pedido === 'delivery' ? 5.00 : 0.00;

        // Gera código do pedido
        $codigo_pedido = 'PED-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -6));

        // Calcula o valor total
        $valor_total = $taxa_entrega;
        $itens_pedido = [];

        foreach ($_POST['itens'] as $item) {
            $produto_id = (int)$item['produto_id'];
            $quantidade = (int)$item['quantidade'];
            
            // Busca informações do produto
            $sql_produto = "SELECT preco, nome FROM produtos WHERE id = ?";
            $stmt = $mysqli->prepare($sql_produto);
            $stmt->bind_param("i", $produto_id);
            $stmt->execute();
            $produto = $stmt->get_result()->fetch_assoc();
            
            if (!$produto) {
                throw new Exception("Produto inválido selecionado");
            }
            
            $preco_unitario = $produto['preco'];
            $subtotal = $preco_unitario * $quantidade;
            
            $itens_pedido[] = [
                'produto_id' => $produto_id,
                'quantidade' => $quantidade,
                'preco_unitario' => $preco_unitario,
                'subtotal' => $subtotal,
                'observacoes' => $mysqli->real_escape_string($item['observacoes'] ?? '')
            ];
            
            $valor_total += $subtotal;
        }

        // Insere o pedido principal
        $sql_pedido = "INSERT INTO pedidos (
            codigo_pedido, cliente_id, usuario_id, mesa_id, 
            valor_total, taxa_entrega, valor_final, 
            metodo_pagamento, tipo_pedido, observacoes, status
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pendente')";
        
        $stmt = $mysqli->prepare($sql_pedido);
        $stmt->bind_param(
            "siiidddsss",
            $codigo_pedido,
            $cliente_id,
            $_SESSION['usuario_id'],
            $mesa_id,
            $valor_total,
            $taxa_entrega,
            $valor_total, // valor_final (pode ter desconto no futuro)
            $metodo_pagamento,
            $tipo_pedido,
            $observacoes
        );
        
        if (!$stmt->execute()) {
            throw new Exception("Erro ao criar pedido: " . $stmt->error);
        }
        
        $pedido_id = $mysqli->insert_id;

        // Insere os itens do pedido
        $sql_item = "INSERT INTO pedido_itens (
            pedido_id, produto_id, quantidade, 
            preco_unitario, preco_total, observacoes
        ) VALUES (?, ?, ?, ?, ?, ?)";
        
        $stmt_item = $mysqli->prepare($sql_item);
        
        foreach ($itens_pedido as $item) {
            $stmt_item->bind_param(
                "iiidds",
                $pedido_id,
                $item['produto_id'],
                $item['quantidade'],
                $item['preco_unitario'],
                $item['subtotal'],
                $item['observacoes']
            );
            
            if (!$stmt_item->execute()) {
                throw new Exception("Erro ao adicionar item: " . $stmt_item->error);
            }
        }

        // Atualiza status da mesa se for pedido local
        if ($mesa_id) {
            $sql_mesa = "UPDATE mesas SET status = 'ocupada' WHERE id = ?";
            $stmt_mesa = $mysqli->prepare($sql_mesa);
            $stmt_mesa->bind_param("i", $mesa_id);
            $stmt_mesa->execute();
        }

        $mysqli->commit();
        $sucesso = "Pedido criado com sucesso! Código: $codigo_pedido";
        
        // Redireciona para a lista após 3 segundos
        header("Refresh: 3; url=lista.php");
    } catch (Exception $e) {
        $mysqli->rollback();
        $erro = "Erro ao processar pedido: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Novo Pedido - Sistema Restaurante</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="./../../../CSS/admin.css">
    <style>
        .novo-pedido-container {
            background: #fff;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            padding: 20px;
            margin-top: 20px;
        }
        .form-group {
            margin-bottom: 15px;
        }
        .itens-pedido {
            margin-top: 20px;
            border-top: 1px solid #eee;
            padding-top: 20px;
        }
        .item-pedido {
            background: #f9f9f9;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 15px;
            border: 1px solid #eee;
        }
        .btn-remover-item {
            color: #dc3545;
            background: none;
            border: none;
            cursor: pointer;
        }
        .total-pedido {
            font-size: 1.2em;
            font-weight: bold;
            margin-top: 20px;
            padding-top: 10px;
            border-top: 2px solid #007bff;
        }
        .metodo-pagamento {
            margin-top: 20px;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 5px;
        }
    </style>
</head>
<body class="admin-dashboard">
    <?php include __DIR__ . '/../includes/header.php'; ?>
    
    <div class="admin-container">
        <?php include __DIR__ . '/../includes/sidebar.php'; ?>
        
        <main class="admin-main">
            <header class="admin-header">
                <div class="header-left">
                    <h1>Novo Pedido</h1>
                </div>
                <div class="header-right">
                    <a href="lista.php" class="btn-secondary">
                        <i class="fas fa-arrow-left"></i> Voltar
                    </a>
                </div>
            </header>

            <div class="novo-pedido-container">
                <?php if ($erro): ?>
                    <div class="alert alert-danger"><?= htmlspecialchars($erro) ?></div>
                <?php endif; ?>
                
                <?php if ($sucesso): ?>
                    <div class="alert alert-success"><?= htmlspecialchars($sucesso) ?></div>
                <?php else: ?>
                    <form method="post" id="form-novo-pedido">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="tipo_pedido">Tipo de Pedido</label>
                                <select name="tipo_pedido" id="tipo_pedido" class="form-control" required>
                                    <option value="delivery">Delivery</option>
                                    <option value="balcao">Balcão</option>
                                    <option value="mesa">Mesa</option>
                                    <option value="retirada">Retirada</option>
                                </select>
                            </div>
                            
                            <div class="form-group" id="mesa-group" style="display: none;">
                                <label for="mesa_id">Mesa</label>
                                <select name="mesa_id" id="mesa_id" class="form-control">
                                    <option value="">Selecione...</option>
                                    <?php foreach ($mesas as $mesa): ?>
                                        <option value="<?= $mesa['id'] ?>" data-capacidade="<?= $mesa['capacidade'] ?>">
                                            Mesa <?= htmlspecialchars($mesa['numero']) ?> (Capacidade: <?= $mesa['capacidade'] ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="cliente_id">Cliente</label>
                                <select name="cliente_id" id="cliente_id" class="form-control" required>
                                    <option value="">Selecione um cliente...</option>
                                    <?php foreach ($clientes as $cliente): ?>
                                        <option value="<?= $cliente['id'] ?>">
                                            <?= htmlspecialchars($cliente['nome']) ?> - 
                                            <?= htmlspecialchars($cliente['email']) ?> - 
                                            <?= htmlspecialchars($cliente['celular']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <small class="text-muted">
                                    <a href="./../clientes/novo_cliente.php" target="_blank">Cadastrar novo cliente</a>
                                </small>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="observacoes">Observações</label>
                            <textarea name="observacoes" id="observacoes" class="form-control" rows="2"></textarea>
                        </div>
                        
                        <div class="itens-pedido">
                            <h3>Itens do Pedido</h3>
                            <div id="itens-container">
                                <!-- Itens serão adicionados aqui via JavaScript -->
                            </div>
                            
                            <button type="button" id="btn-adicionar-item" class="btn-primary">
                                <i class="fas fa-plus"></i> Adicionar Item
                            </button>
                        </div>
                        
                        <div class="total-pedido">
                            <span>Total: MZN </span>
                            <span id="total-pedido">0.00</span>
                            <input type="hidden" name="valor_total" id="valor-total" value="0">
                        </div>
                        
                        <div class="metodo-pagamento">
                            <h4>Método de Pagamento</h4>
                            <div class="form-group">
                                <select name="metodo_pagamento" id="metodo_pagamento" class="form-control" required>
                                    <option value="dinheiro">Dinheiro</option>
                                    <option value="cartao_credito">Cartão de Crédito</option>
                                    <option value="cartao_debito">Cartão de Débito</option>
                                    <option value="pix">PIX</option>
                                    <option value="transferencia">Transferência</option>
                                    <option value="outro">Outro</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" class="btn-primary btn-lg">
                                <i class="fas fa-check"></i> Finalizar Pedido
                            </button>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        $(document).ready(function() {
            // Mostra/oculta campo de mesa conforme tipo de pedido
            $('#tipo_pedido').change(function() {
                if ($(this).val() === 'mesa') {
                    $('#mesa-group').show();
                } else {
                    $('#mesa-group').hide();
                }
            });
            
            // Template para um item do pedido
            function getItemTemplate(index) {
                return `
                <div class="item-pedido" data-index="${index}">
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label>Produto</label>
                            <select name="itens[${index}][produto_id]" class="form-control produto-select" required>
                                <option value="">Selecione um produto...</option>
                                <?php foreach ($produtos as $produto): ?>
                                    <option value="<?= $produto['id'] ?>" 
                                            data-preco="<?= number_format($produto['preco'], 2, '.', '') ?>">
                                        <?= htmlspecialchars($produto['nome']) ?> - 
                                        <?= htmlspecialchars($produto['categoria']) ?> - 
                                        MZN <?= number_format($produto['preco'], 2, ',', '.') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group col-md-2">
                            <label>Quantidade</label>
                            <input type="number" name="itens[${index}][quantidade]" 
                                   class="form-control quantidade" value="1" min="1" required>
                        </div>
                        <div class="form-group col-md-3">
                            <label>Preço Unitário</label>
                            <input type="text" class="form-control preco-unitario" 
                                   value="0.00" readonly>
                        </div>
                        <div class="form-group col-md-1">
                            <label>&nbsp;</label>
                            <button type="button" class="btn-remover-item form-control">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Observações</label>
                        <input type="text" name="itens[${index}][observacoes]" 
                               class="form-control" placeholder="Ex: Sem cebola, bem passado...">
                    </div>
                    <div class="subtotal">
                        <strong>Subtotal: MZN <span class="valor-subtotal">0.00</span></strong>
                    </div>
                </div>`;
            }
            
            // Adiciona um novo item
            $('#btn-adicionar-item').click(function() {
                const index = $('.item-pedido').length;
                $('#itens-container').append(getItemTemplate(index));
                updateTotal();
            });
            
            // Remove um item
            $(document).on('click', '.btn-remover-item', function() {
                $(this).closest('.item-pedido').remove();
                updateTotal();
            });
            
            // Atualiza preço unitário quando seleciona produto
            $(document).on('change', '.produto-select', function() {
                const preco = $(this).find(':selected').data('preco');
                const item = $(this).closest('.item-pedido');
                item.find('.preco-unitario').val(preco.toFixed(2));
                updateSubtotal(item);
                updateTotal();
            });
            
            // Atualiza subtotal quando muda quantidade
            $(document).on('input', '.quantidade', function() {
                const item = $(this).closest('.item-pedido');
                updateSubtotal(item);
                updateTotal();
            });
            
            // Calcula subtotal de um item
            function updateSubtotal(item) {
                const quantidade = parseFloat(item.find('.quantidade').val()) || 0;
                const precoUnitario = parseFloat(item.find('.preco-unitario').val()) || 0;
                const subtotal = quantidade * precoUnitario;
                item.find('.valor-subtotal').text(subtotal.toFixed(2));
            }
            
            // Calcula total do pedido
            function updateTotal() {
                let total = 0;
                $('.item-pedido').each(function() {
                    const subtotalText = $(this).find('.valor-subtotal').text();
                    total += parseFloat(subtotalText) || 0;
                });
                
                // Adiciona taxa de entrega se for delivery
                if ($('#tipo_pedido').val() === 'delivery') {
                    total += 5.00;
                }
                
                $('#total-pedido').text(total.toFixed(2));
                $('#valor-total').val(total);
            }
            
            // Inicializa com um item
            $('#btn-adicionar-item').click();
            
            // Atualiza total quando muda tipo de pedido
            $('#tipo_pedido').change(updateTotal);
        });
    </script>
</body>
</html>