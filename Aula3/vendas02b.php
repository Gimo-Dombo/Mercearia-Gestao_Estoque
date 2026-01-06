<?php
session_start();
require_once 'config.php';

// Verificar se usuário está logado
/*
if (!isset($_SESSION['usuario_id'])) {
    header('Location: login.php');
    exit();
}
    */

$erro = '';
$sucesso = '';
$clientes = [];
$produtos = [];
$caixa_aberto = false;

// Verificar se o caixa está aberto
$sqlCaixa = "SELECT id FROM caixa WHERE usuario_id = ? AND data_fechamento IS NULL";
$stmt = $mysqli->prepare($sqlCaixa);
$stmt->bind_param("i", $_SESSION['usuario_id']);
$stmt->execute();
$stmt->store_result();
$caixa_aberto = $stmt->num_rows > 0;

// Obter clientes ativos
$sqlClientes = "SELECT id, nome FROM clientes WHERE ativo = TRUE ORDER BY nome";
if ($result = $mysqli->query($sqlClientes)) {
    $clientes = $result->fetch_all(MYSQLI_ASSOC);
}

// Obter produtos ativos em estoque
$sqlProdutos = "SELECT id, nome, quantidade_estoque, preco_venda FROM produtos 
                WHERE ativo = TRUE AND quantidade_estoque > 0 ORDER BY nome";
if ($result = $mysqli->query($sqlProdutos)) {
    $produtos = $result->fetch_all(MYSQLI_ASSOC);
}

// Processar abertura/fechamento de caixa
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao_caixa'])) {
    try {
        if ($_POST['acao_caixa'] === 'abrir') {
            $valor_inicial = (float)str_replace(',', '.', $_POST['valor_inicial']);
            
            $sql = "INSERT INTO caixa (usuario_id, valor_inicial, data_abertura) 
                    VALUES (?, ?, NOW())";
            $stmt = $mysqli->prepare($sql);
            $stmt->bind_param("id", $_SESSION['usuario_id'], $valor_inicial);
            $stmt->execute();
            
            $sucesso = "Caixa aberto com sucesso!";
            $caixa_aberto = true;
            
            registrarLog($mysqli, null, $_SESSION['usuario_id'], 'caixa', "Abertura de caixa");
        } elseif ($_POST['acao_caixa'] === 'fechar') {
            $sql = "UPDATE caixa SET data_fechamento = NOW() 
                    WHERE usuario_id = ? AND data_fechamento IS NULL";
            $stmt = $mysqli->prepare($sql);
            $stmt->bind_param("i", $_SESSION['usuario_id']);
            $stmt->execute();
            
            $sucesso = "Caixa fechado com sucesso!";
            $caixa_aberto = false;
            
            registrarLog($mysqli, null, $_SESSION['usuario_id'], 'caixa', "Fechamento de caixa");
        }
    } catch (Exception $e) {
        $erro = "Erro ao processar caixa: " . $e->getMessage();
    }
}

// Processar venda
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['finalizar_venda'])) {
    try {
        if (!$caixa_aberto) {
            throw new Exception("O caixa precisa estar aberto para registrar vendas");
        }
        
        $mysqli->begin_transaction();
        
        $clienteId = !empty($_POST['cliente_id']) ? (int)$_POST['cliente_id'] : null;
        $formaPagamento = $_POST['forma_pagamento'];
        $desconto = (float)str_replace(',', '.', $_POST['desconto']);
        $observacoes = trim($_POST['observacoes']);
        $itens = json_decode($_POST['itens_json'], true);
        
        if (empty($itens)) {
            throw new Exception("Nenhum item adicionado à venda");
        }
        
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
        $sqlVenda = "INSERT INTO vendas (usuario_id, cliente_id, total, desconto, forma_pagamento, observacoes, data_venda) 
                     VALUES (?, ?, ?, ?, ?, ?, NOW())";
        $stmt = $mysqli->prepare($sqlVenda);
        $stmt->bind_param("iiddss", $_SESSION['usuario_id'], $clienteId, $total, $desconto, $formaPagamento, $observacoes);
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
        
        // Registrar movimento no caixa
        $sqlMovimento = "INSERT INTO movimentos_caixa (caixa_id, venda_id, tipo, valor, descricao, data_movimento)
                         VALUES ((SELECT id FROM caixa WHERE usuario_id = ? AND data_fechamento IS NULL), ?, 'entrada', ?, 'Venda #$vendaId', NOW())";
        $stmt = $mysqli->prepare($sqlMovimento);
        $stmt->bind_param("iid", $_SESSION['usuario_id'], $vendaId, $total);
        $stmt->execute();
        
        $mysqli->commit();
        
        // Gerar PDF do recibo
        $reciboCliente = gerarRecibo($mysqli, $vendaId, 'cliente');
        $reciboCaixa = gerarRecibo($mysqli, $vendaId, 'caixa');
        
        $sucesso = "Venda realizada com sucesso! Nº $vendaId - 
                   <a href='$reciboCliente' target='_blank' class='btn btn-sm btn-info'>Recibo Cliente</a>
                   <a href='$reciboCaixa' target='_blank' class='btn btn-sm btn-secondary'>Via Caixa</a>";
        
        // Registrar log
        registrarLog($mysqli, null, $_SESSION['usuario_id'], 'venda', "Venda realizada: $vendaId");
        
    } catch (Exception $e) {
        $mysqli->rollback();
        $erro = "Erro ao processar venda: " . $e->getMessage();
    }
}

// Funções auxiliares
function produtoExiste($mysqli, $produto_id) {
    $check = $mysqli->prepare("SELECT id FROM produtos WHERE id = ?");
    $check->bind_param("i", $produto_id);
    $check->execute();
    $check->store_result();
    return $check->num_rows > 0;
}

function gerarRecibo($mysqli, $vendaId, $tipo) {
    // Buscar dados da venda
    $sqlVenda = "SELECT v.*, c.nome as cliente_nome, u.nome as usuario_nome 
                 FROM vendas v
                 LEFT JOIN clientes c ON v.cliente_id = c.id
                 JOIN usuarios u ON v.usuario_id = u.id
                 WHERE v.id = ?";
    $stmt = $mysqli->prepare($sqlVenda);
    $stmt->bind_param("i", $vendaId);
    $stmt->execute();
    $venda = $stmt->get_result()->fetch_assoc();
    
    // Buscar itens da venda
    $sqlItens = "SELECT iv.*, p.nome as produto_nome 
                 FROM itens_venda iv
                 JOIN produtos p ON iv.produto_id = p.id
                 WHERE iv.venda_id = ?";
    $stmt = $mysqli->prepare($sqlItens);
    $stmt->bind_param("i", $vendaId);
    $stmt->execute();
    $itens = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    
    // Gerar HTML do recibo
    ob_start();
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <title>Recibo #<?= $vendaId ?></title>
        <style>
            body { font-family: Arial, sans-serif; font-size: 12px; }
            .recibo { width: 80mm; margin: 0 auto; }
            .header { text-align: center; margin-bottom: 10px; }
            .title { font-weight: bold; font-size: 14px; }
            .info { margin-bottom: 5px; }
            .table { width: 100%; border-collapse: collapse; }
            .table th, .table td { padding: 3px; border-bottom: 1px solid #ddd; }
            .text-right { text-align: right; }
            .text-center { text-align: center; }
            .footer { margin-top: 10px; font-size: 10px; }
            <?php if ($tipo === 'caixa') echo ".detalhes-caixa { display: block; }"; ?>
        </style>
    </head>
    <body>
        <div class="recibo">
            <div class="header">
                <div class="title">MERCEARIA ESTOQUE</div>
                <div>Rua Exemplo, 123 - Centro</div>
                <div>CNPJ: 12.345.678/0001-99</div>
                <div>Telefone: (11) 9999-9999</div>
            </div>
            
            <div class="info">
                <div><strong>RECIBO #<?= str_pad($vendaId, 6, '0', STR_PAD_LEFT) ?></strong></div>
                <div>Data: <?= date('d/m/Y H:i', strtotime($venda['data_venda'])) ?></div>
                <div>Atendente: <?= $venda['usuario_nome'] ?></div>
                <?php if ($venda['cliente_nome']): ?>
                    <div>Cliente: <?= $venda['cliente_nome'] ?></div>
                <?php endif; ?>
            </div>
            
            <table class="table">
                <thead>
                    <tr>
                        <th>Item</th>
                        <th>Qtd</th>
                        <th class="text-right">Valor</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($itens as $item): ?>
                        <tr>
                            <td><?= $item['produto_nome'] ?></td>
                            <td><?= $item['quantidade'] ?></td>
                            <td class="text-right">R$ <?= number_format($item['preco_unitario'], 2, ',', '.') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="2"><strong>Subtotal:</strong></td>
                        <td class="text-right">R$ <?= number_format($venda['total'] + $venda['desconto'], 2, ',', '.') ?></td>
                    </tr>
                    <tr>
                        <td colspan="2"><strong>Desconto:</strong></td>
                        <td class="text-right">R$ <?= number_format($venda['desconto'], 2, ',', '.') ?></td>
                    </tr>
                    <tr>
                        <td colspan="2"><strong>Total:</strong></td>
                        <td class="text-right">R$ <?= number_format($venda['total'], 2, ',', '.') ?></td>
                    </tr>
                    <tr>
                        <td colspan="2"><strong>Pagamento:</strong></td>
                        <td class="text-right"><?= ucfirst($venda['forma_pagamento']) ?></td>
                    </tr>
                </tfoot>
            </table>
            
            <?php if ($tipo === 'caixa'): ?>
                <div class="detalhes-caixa">
                    <hr>
                    <div><strong>Detalhes Internos:</strong></div>
                    <div>Venda ID: <?= $vendaId ?></div>
                    <div>Usuário ID: <?= $venda['usuario_id'] ?></div>
                    <?php if ($venda['cliente_id']): ?>
                        <div>Cliente ID: <?= $venda['cliente_id'] ?></div>
                    <?php endif; ?>
                    <div>Observações: <?= $venda['observacoes'] ?: 'Nenhuma' ?></div>
                </div>
            <?php endif; ?>
            
            <div class="footer text-center">
                <hr>
                <div>Obrigado pela preferência!</div>
                <div>Volte sempre</div>
                <?php if ($tipo === 'cliente'): ?>
                    <div>----------------------------------</div>
                    <div>Via do Cliente</div>
                <?php else: ?>
                    <div>----------------------------------</div>
                    <div>Via do Caixa</div>
                <?php endif; ?>
            </div>
        </div>
    </body>
    </html>
    <?php
    $html = ob_get_clean();
    
    // Gerar PDF (usando biblioteca como TCPDF ou Dompdf)
    // Neste exemplo, vamos salvar como HTML temporário
    $filename = "recibos/recibo_{$vendaId}_{$tipo}.html";
    file_put_contents($filename, $html);
    
    return $filename;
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
        .caixa-status { padding: 10px; border-radius: 5px; font-weight: bold; }
        .caixa-aberto { background-color: #d4edda; color: #155724; }
        .caixa-fechado { background-color: #f8d7da; color: #721c24; }
        .produto-busca { position: relative; }
        .produto-sugestoes { position: absolute; z-index: 1000; width: 100%; display: none; }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-12">
                <!-- Status do Caixa -->
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span>Status do Caixa</span>
                        <span class="caixa-status <?= $caixa_aberto ? 'caixa-aberto' : 'caixa-fechado' ?>">
                            <?= $caixa_aberto ? 'CAIXA ABERTO' : 'CAIXA FECHADO' ?>
                        </span>
                    </div>
                    <div class="card-body">
                        <?php if ($erro): ?>
                            <div class="alert alert-danger"><?= $erro ?></div>
                        <?php endif; ?>
                        
                        <?php if ($sucesso): ?>
                            <div class="alert alert-success"><?= $sucesso ?></div>
                        <?php endif; ?>
                        
                        <?php if (!$caixa_aberto): ?>
                            <form method="POST">
                                <div class="row">
                                    <div class="col-md-4">
                                        <label for="valor_inicial" class="form-label">Valor Inicial (R$)</label>
                                        <input type="text" class="form-control" id="valor_inicial" name="valor_inicial" value="0,00" required>
                                    </div>
                                    <div class="col-md-4 d-flex align-items-end">
                                        <button type="submit" name="acao_caixa" value="abrir" class="btn btn-success">
                                            <i class="bi bi-lock-open"></i> Abrir Caixa
                                        </button>
                                    </div>
                                </div>
                            </form>
                        <?php else: ?>
                            <form method="POST">
                                <button type="submit" name="acao_caixa" value="fechar" class="btn btn-danger">
                                    <i class="bi bi-lock"></i> Fechar Caixa
                                </button>
                                <a href="relatorio_caixa.php" class="btn btn-info">
                                    <i class="bi bi-receipt"></i> Relatório do Caixa
                                </a>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Registrar Venda -->
                <?php if ($caixa_aberto): ?>
                <div class="card">
                    <div class="card-header bg-success text-white d-flex justify-content-between">
                        <h3><i class="bi bi-cart-check"></i> Registrar Venda</h3>
                        <div>
                            <button type="button" class="btn btn-light btn-sm" data-bs-toggle="modal" data-bs-target="#modalClientes">
                                <i class="bi bi-plus"></i> Novo Cliente
                            </button>
                        </div>
                    </div>
                    <div class="card-body">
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
                                    <label for="desconto" class="form-label">Desconto (R$)</label>
                                    <input type="text" class="form-control" id="desconto" name="desconto" value="0,00">
                                </div>
                            </div>
                            
                            <div class="row mb-4">
                                <div class="col-md-9 produto-busca">
                                    <label for="busca_produto" class="form-label">Buscar Produto</label>
                                    <input type="text" class="form-control" id="busca_produto" placeholder="Digite o nome ou código do produto">
                                    <div class="produto-sugestoes card" id="sugestoes_produto"></div>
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
                                            <td id="subtotal">R$ 0,00</td>
                                            <td></td>
                                        </tr>
                                        <tr>
                                            <td colspan="3" class="text-end"><strong>Desconto:</strong></td>
                                            <td id="descontoExibicao">R$ 0,00</td>
                                            <td></td>
                                        </tr>
                                        <tr class="table-active">
                                            <td colspan="3" class="text-end"><strong>Total:</strong></td>
                                            <td id="total">R$ 0,00</td>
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
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Modal Novo Cliente -->
    <div class="modal fade" id="modalClientes" tabindex="-1" aria-labelledby="modalClientesLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalClientesLabel">Cadastrar Novo Cliente</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="formCliente" method="POST" action="cadastrar_cliente.php">
                        <div class="mb-3">
                            <label for="nome_cliente" class="form-label">Nome</label>
                            <input type="text" class="form-control" id="nome_cliente" name="nome" required>
                        </div>
                        <div class="mb-3">
                            <label for="cpf_cliente" class="form-label">CPF</label>
                            <input type="text" class="form-control" id="cpf_cliente" name="cpf">
                        </div>
                        <div class="mb-3">
                            <label for="telefone_cliente" class="form-label">Telefone</label>
                            <input type="text" class="form-control" id="telefone_cliente" name="telefone">
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" form="formCliente" class="btn btn-primary">Salvar</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const itensVenda = [];
            
            // Máscaras para os campos
            $('#desconto').on('input', function() {
                this.value = this.value.replace(/[^0-9,]/g, '');
            });
            
            $('#valor_inicial').on('input', function() {
                this.value = this.value.replace(/[^0-9,]/g, '');
            });
            
            // Busca de produtos
            $('#busca_produto').on('input', function() {
                const termo = $(this).val().toLowerCase();
                if (termo.length < 2) {
                    $('#sugestoes_produto').hide().empty();
                    return;
                }
                
                // Filtra os produtos localmente
                const produtos = <?= json_encode($produtos) ?>;
                const resultados = produtos.filter(p => 
                    p.nome.toLowerCase().includes(termo) || 
                    p.id.toString().includes(termo)
                ).slice(0, 5);
                
                if (resultados.length > 0) {
                    const sugestoes = $('#sugestoes_produto');
                    sugestoes.empty();
                    
                    resultados.forEach(produto => {
                        const item = $('<div class="list-group-item list-group-item-action"></div>');
                        item.html(`
                            <div><strong>${produto.nome}</strong></div>
                            <small class="text-muted">
                                Cód: ${produto.id} | 
                                Estoque: ${produto.quantidade_estoque} | 
                                Preço: R$ ${produto.preco_venda.toFixed(2).replace('.', ',')}
                            </small>
                        `);
                        item.click(() => {
                            $('#produto_id').val(produto.id);
                            $('#busca_produto').val(produto.nome);
                            sugestoes.hide();
                        });
                        sugestoes.append(item);
                    });
                    
                    sugestoes.show();
                } else {
                    $('#sugestoes_produto').hide().empty();
                }
            });
            
            // Adicionar item à venda
            $('#btnAddItem').click(function() {
                const produtoSelect = $('#produto_id');
                const produtoId = produtoSelect.val();
                const produtoNome = $('#busca_produto').val();
                const preco = parseFloat($('#produto_id option:selected').data('preco') || 0);
                const quantidade = parseFloat($('#quantidade').val());
                
                if (!produtoId || !quantidade || quantidade <= 0) {
                    alert('Selecione um produto e informe uma quantidade válida!');
                    return;
                }
                
                const estoque = parseFloat($('#produto_id option:selected').data('estoque') || 0);
                if (quantidade > estoque) {
                    alert('Quantidade indisponível em estoque!');
                    return;
                }
                
                const item = {
                    id: produtoId,
                    nome: produtoNome,
                    preco: preco,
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
                $('#produto_id').val('');
                $('#busca_produto').val('');
                $('#quantidade').val(1);
                $('#sugestoes_produto').hide().empty();
            });
            
            // Atualizar tabela de itens e totais
            function atualizarTabelaItens() {
                const tbody = $('#itensVenda');
                tbody.empty();
                
                let subtotal = 0;
                
                itensVenda.forEach((item, index) => {
                    const itemSubtotal = item.preco * item.quantidade;
                    subtotal += itemSubtotal;
                    
                    const tr = $(`
                        <tr>
                            <td>${item.nome}</td>
                            <td>R$ ${item.preco.toFixed(2).replace('.', ',')}</td>
                            <td>${item.quantidade}</td>
                            <td>R$ ${itemSubtotal.toFixed(2).replace('.', ',')}</td>
                            <td>
                                <button type="button" class="btn btn-sm btn-danger remover-item" data-index="${index}">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </td>
                        </tr>
                    `);
                    tbody.append(tr);
                });
                
                // Atualizar totais
                const desconto = parseFloat($('#desconto').val().replace(',', '.')) || 0;
                const total = subtotal - desconto;
                
                $('#subtotal').text(`R$ ${subtotal.toFixed(2).replace('.', ',')}`);
                $('#descontoExibicao').text(`R$ ${desconto.toFixed(2).replace('.', ',')}`);
                $('#total').text(`R$ ${total.toFixed(2).replace('.', ',')}`);
                
                // Atualizar campo hidden com os itens em JSON
                $('#itens_json').val(JSON.stringify(itensVenda));
            }
            
            // Remover item da venda
            $(document).on('click', '.remover-item', function() {
                const index = $(this).data('index');
                itensVenda.splice(index, 1);
                atualizarTabelaItens();
            });
            
            // Formatar desconto ao sair do campo
            $('#desconto').on('blur', function() {
                const valor = parseFloat($(this).val().replace(',', '.')) || 0;
                $(this).val(valor.toFixed(2).replace('.', ','));
                atualizarTabelaItens();
            });
            
            // Formatar valor inicial ao sair do campo
            $('#valor_inicial').on('blur', function() {
                const valor = parseFloat($(this).val().replace(',', '.')) || 0;
                $(this).val(valor.toFixed(2).replace('.', ','));
            });
        });
    </script>
</body>
</html>