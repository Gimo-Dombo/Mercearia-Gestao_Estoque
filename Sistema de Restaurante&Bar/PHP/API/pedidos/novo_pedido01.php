<?php
session_start();
include '../../Conexao-e-Acesso-Seguranca/conexao.php';

// Verificação de autenticação
if (!isset($_SESSION['usuario_id'])) {
    header("Location: ./../../../login.html");
    exit;
}

// Configurações iniciais
$erro = $sucesso = '';
$clientes = $produtos = $mesas = [];

// Função para validar e combinar produtos do banco de dados
function carregarProdutosValidos($mysqli) {
    $produtosValidos = [];
    
    // Verificar e carregar produtos do cardápio do dia
    $cardapioDia = $mysqli->query("SELECT id, nome, preco, categoria FROM cardapio_dia WHERE ativo = 1");
    if ($cardapioDia) {
        while ($produto = $cardapioDia->fetch_assoc()) {
            $produto['origem'] = 'cardapio_dia';
            $produto['badge'] = 'primary';
            $produtosValidos[] = $produto;
        }
    }
    
    // Verificar e carregar produtos do cardápio do bar
    $cardapioBar = $mysqli->query("SELECT id, nome, preco, categoria FROM cardapio_bar WHERE ativo = 1");
    if ($cardapioBar) {
        while ($produto = $cardapioBar->fetch_assoc()) {
            $produto['origem'] = 'cardapio_bar';
            $produto['badge'] = 'secondary';
            $produtosValidos[] = $produto;
        }
    }
    
    return $produtosValidos;
}

// Busca dados para o formulário
try {
    // Clientes ativos
    $clientes = $mysqli->query("
        SELECT id, nome, email, celular, telefone 
        FROM clientes 
        WHERE ativo = 1 
        ORDER BY nome
    ")->fetch_all(MYSQLI_ASSOC);

    // Produtos combinados de cardápio_dia e cardápio_bar
    $produtos = $mysqli->query("
        (SELECT id, nome, preco, categoria, 'cardapio_dia' as origem, 'primary' as badge FROM cardapio_dia)
        UNION
        (SELECT id, nome, preco, categoria, 'cardapio_bar' as origem, 'secondary' as badge FROM cardapio_bar)
        ORDER BY categoria, nome
    ")->fetch_all(MYSQLI_ASSOC);

    // Mesas disponíveis
    $mesas = $mysqli->query("
        SELECT id, numero, capacidade 
        FROM mesas 
        WHERE status = 'livre' 
        ORDER BY numero
    ")->fetch_all(MYSQLI_ASSOC);
} catch (Exception $e) {
    $erro = "Erro ao carregar dados: " . $e->getMessage();
}

// Processamento do formulário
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

        // Busca informações do cliente
        $stmt_cliente = $mysqli->prepare("SELECT nome, celular, telefone FROM clientes WHERE id = ?");
        $stmt_cliente->bind_param("i", $_POST['cliente_id']);
        $stmt_cliente->execute();
        $cliente = $stmt_cliente->get_result()->fetch_assoc();
        
        if (!$cliente) {
            throw new Exception("Cliente não encontrado");
        }

        // Preparação dos dados do pedido
        $dadosPedido = [
            'cliente_id' => (int)$_POST['cliente_id'],
            'mesa_id' => !empty($_POST['mesa_id']) ? (int)$_POST['mesa_id'] : null,
            'observacoes' => $mysqli->real_escape_string($_POST['observacoes'] ?? ''),
            'metodo_pagamento' => $mysqli->real_escape_string($_POST['metodo_pagamento'] ?? 'dinheiro'),
            'tipo_pedido' => $mysqli->real_escape_string($_POST['tipo_pedido'] ?? 'delivery'),
            'taxa_entrega' => ($_POST['tipo_pedido'] === 'delivery') ? 5.00 : 0.00,
            'codigo_pedido' => 'PED-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -6)),
            'nome_cliente' => $cliente['nome'],
            'cliente_telefone' => $cliente['celular'] ?: $cliente['telefone']
        ];

        // Processamento dos itens
        $itens_pedido = [];
        $valor_total = $dadosPedido['taxa_entrega'];
        $pratos = [];
        $bebidas = [];

        foreach ($_POST['itens'] as $index => $item) {
            // Verifica se os campos obrigatórios existem
            if (!isset($item['produto_id']) || !isset($item['quantidade']) || !isset($item['origem'])) {
                throw new Exception("Item {$index} está incompleto. Todos os campos são obrigatórios.");
            }

            $produto_id = (int)$item['produto_id'];
            $quantidade = (int)$item['quantidade'];
            $origem = $mysqli->real_escape_string($item['origem']);
            
            // Valida origem do produto
            if (!in_array($origem, ['cardapio_dia', 'cardapio_bar'])) {
                throw new Exception("Origem do produto inválida para o item {$index}.");
            }

            // Busca informações do produto com tratamento de erro
            $stmt = $mysqli->prepare("SELECT nome, preco, categoria FROM {$origem} WHERE id = ?");
            if (!$stmt) {
                throw new Exception("Erro ao preparar consulta para o item {$index}: " . $mysqli->error);
            }
            
            $stmt->bind_param("i", $produto_id);
            if (!$stmt->execute()) {
                throw new Exception("Erro ao buscar produto para o item {$index}: " . $stmt->error);
            }
            
            $produto = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            
            if (!$produto) {
                throw new Exception("Produto ID {$produto_id} não encontrado em {$origem} para o item {$index}.");
            }
            
            $subtotal = $produto['preco'] * $quantidade;
            
            $itens_pedido[] = [
                'produto_id' => $produto_id,
                'quantidade' => $quantidade,
                'preco_unitario' => $produto['preco'],
                'subtotal' => $subtotal,
                'observacoes' => $mysqli->real_escape_string($item['observacoes'] ?? ''),
                'origem' => $origem,
                'nome' => $produto['nome'],
                'categoria' => $produto['categoria']
            ];
            
            // Separa pratos e bebidas para registro no pedido principal
            if ($origem === 'cardapio_dia') {
                $pratos[] = $produto['nome'];
            } else {
                $bebidas[] = $produto['nome'];
            }
            
            $valor_total += $subtotal;
        }

        // Insere o pedido principal
        $stmt = $mysqli->prepare("
            INSERT INTO pedidos (
                codigo_pedido, cliente_id, usuario_id, mesa_id, 
                valor_total, taxa_entrega, valor_final, 
                metodo_pagamento, tipo_pedido, observacoes, status,
                nome_cliente, cliente_telefone, prato, bebida, preco,
                data_pedido, data_atualizacao
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pendente', ?, ?, ?, ?, ?, NOW(), NOW())
        ");
        
        $prato_principal = implode(', ', $pratos);
        $bebida_principal = implode(', ', $bebidas);
        
        $stmt->bind_param(
            "siiidddssssssd",
            $dadosPedido['codigo_pedido'],
            $dadosPedido['cliente_id'],
            $_SESSION['usuario_id'],
            $dadosPedido['mesa_id'],
            $valor_total,
            $dadosPedido['taxa_entrega'],
            $valor_total,
            $dadosPedido['metodo_pagamento'],
            $dadosPedido['tipo_pedido'],
            $dadosPedido['observacoes'],
            $dadosPedido['nome_cliente'],
            $dadosPedido['cliente_telefone'],
            $prato_principal,
            $bebida_principal,
            $valor_total
        );
        
        if (!$stmt->execute()) {
            throw new Exception("Erro ao criar pedido: " . $stmt->error);
        }
        
        $pedido_id = $mysqli->insert_id;

        // Insere os itens do pedido
        $stmt_item = $mysqli->prepare("
            INSERT INTO pedido_itens (
                pedido_id, produto_id, quantidade, 
                preco_unitario, preco_total, observacoes, origem
            ) VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        
        foreach ($itens_pedido as $item) {
            $stmt_item->bind_param(
                "iiiddss",
                $pedido_id,
                $item['produto_id'],
                $item['quantidade'],
                $item['preco_unitario'],
                $item['subtotal'],
                $item['observacoes'],
                $item['origem']
            );
            
            if (!$stmt_item->execute()) {
                throw new Exception("Erro ao adicionar item: " . $stmt_item->error);
            }
        }

        // Atualiza status da mesa se necessário
        if ($dadosPedido['mesa_id']) {
            $stmt_mesa = $mysqli->prepare("
                UPDATE mesas 
                SET status = 'ocupada' 
                WHERE id = ?
            ");
            $stmt_mesa->bind_param("i", $dadosPedido['mesa_id']);
            $stmt_mesa->execute();
        }

        $mysqli->commit();
        $sucesso = "Pedido criado com sucesso! Código: {$dadosPedido['codigo_pedido']}";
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
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="./../../css/admin.css">
    <style>
        :root {
            --primary-color: #4e73df;
            --secondary-color: #858796;
            --success-color: #1cc88a;
            --danger-color: #e74a3b;
        }
        
        .card {
            border-radius: 0.5rem;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.15);
            border: none;
        }
        
        .card-header {
            background-color: #f8f9fc;
            border-bottom: 1px solid #e3e6f0;
            padding: 1rem 1.35rem;
        }
        
        .badge-cardapio {
            font-size: 0.7rem;
            padding: 0.35em 0.65em;
        }
        
        .item-pedido {
            transition: all 0.2s;
            border-left: 4px solid var(--primary-color);
        }
        
        .item-pedido.invalid {
            border-left: 4px solid var(--danger-color);
            background-color: #f8d7da;
            animation: shake 0.5s;
        }
        
        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            20%, 60% { transform: translateX(-5px); }
            40%, 80% { transform: translateX(5px); }
        }
        
        .item-pedido:hover {
            transform: translateY(-2px);
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.1);
        }
        
        .btn-remove-item {
            transition: all 0.2s;
        }
        
        .btn-remove-item:hover {
            transform: scale(1.1);
            color: var(--danger-color) !important;
        }
        
        #total-pedido {
            font-size: 1.5rem;
            color: var(--primary-color);
        }
        
        .produto-select.is-invalid {
            border-color: var(--danger-color) !important;
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 12 12' width='12' height='12' fill='none' stroke='%23e74a3b'%3e%3ccircle cx='6' cy='6' r='4.5'/%3e%3cpath stroke-linejoin='round' d='M5.8 3.6h.4L6 6.5z'/%3e%3ccircle cx='6' cy='8.2' r='.6' fill='%23e74a3b' stroke='none'/%3e%3c/svg%3e");
            background-repeat: no-repeat;
            background-position: right calc(0.375em + 0.1875rem) center;
            background-size: calc(0.75em + 0.375rem) calc(0.75em + 0.375rem);
        }
        
        .invalid-feedback {
            display: none;
            color: var(--danger-color);
            font-size: 0.875em;
            margin-top: 0.25rem;
        }
        
        .is-invalid ~ .invalid-feedback {
            display: block;
        }
        
        @media (max-width: 768px) {
            .form-section {
                padding: 1rem;
            }
            
            .item-pedido .col-md-6 {
                margin-bottom: 1rem;
            }
        }
    </style>
</head>
<body class="admin-dashboard bg-light">
    
    
    <div class="container-fluid">
        <div class="row">
            
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">
                        <i class="fas fa-plus-circle text-primary me-2"></i>
                        Novo Pedido
                    </h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <a href="lista.php" class="btn btn-sm btn-outline-secondary">
                            <i class="fas fa-arrow-left me-1"></i>
                            Voltar
                        </a>
                    </div>
                </div>

                <?php if ($erro): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-circle me-2"></i>
                        <?= htmlspecialchars($erro) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>
                
                <?php if ($sucesso): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle me-2"></i>
                        <?= htmlspecialchars($sucesso) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php else: ?>
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="mb-0">
                                <i class="fas fa-shopping-cart me-2"></i>
                                Informações do Pedido
                            </h5>
                        </div>
                        <div class="card-body">
                            <form method="post" id="form-novo-pedido">
                                <div class="row g-3">
                                    <div class="col-md-4">
                                        <label for="tipo_pedido" class="form-label">Tipo de Pedido</label>
                                        <select class="form-select" id="tipo_pedido" name="tipo_pedido" required>
                                            <option value="delivery">Delivery</option>
                                            <option value="balcao">Balcão</option>
                                            <option value="mesa">Mesa</option>
                                            <option value="retirada">Retirada</option>
                                        </select>
                                    </div>
                                    
                                    <div class="col-md-4" id="mesa-group" style="display: none;">
                                        <label for="mesa_id" class="form-label">Mesa</label>
                                        <select class="form-select" id="mesa_id" name="mesa_id">
                                            <option value="">Selecione...</option>
                                            <?php foreach ($mesas as $mesa): ?>
                                                <option value="<?= $mesa['id'] ?>" 
                                                    data-capacidade="<?= $mesa['capacidade'] ?>">
                                                    Mesa <?= htmlspecialchars($mesa['numero']) ?> 
                                                    (Capacidade: <?= $mesa['capacidade'] ?>)
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    
                                    <div class="col-md-4">
                                        <label for="cliente_id" class="form-label">Cliente</label>
                                        <select class="form-select" id="cliente_id" name="cliente_id" required>
                                            <option value="">Selecione um cliente...</option>
                                            <?php foreach ($clientes as $cliente): ?>
                                                <option value="<?= $cliente['id'] ?>">
                                                    <?= htmlspecialchars($cliente['nome']) ?> 
                                                    (<?= htmlspecialchars($cliente['celular'] ?: $cliente['telefone']) ?>)
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <small class="text-muted">
                                            <a href="./../clientes/novo_cliente.php" class="text-decoration-none" target="_blank">
                                                <i class="fas fa-plus-circle me-1"></i>
                                                Cadastrar novo cliente
                                            </a>
                                        </small>
                                    </div>
                                    
                                    <div class="col-12">
                                        <label for="observacoes" class="form-label">Observações</label>
                                        <textarea class="form-control" id="observacoes" name="observacoes" rows="2" 
                                            placeholder="Alguma observação importante sobre o pedido..."></textarea>
                                    </div>
                                </div>
                                
                                <div class="mt-4 border-top pt-4">
                                    <h5 class="mb-3">
                                        <i class="fas fa-utensils me-2"></i>
                                        Itens do Pedido
                                    </h5>
                                    
                                    <div id="itens-container" class="mb-3">
                                        <!-- Itens serão adicionados aqui via JavaScript -->
                                    </div>
                                    
                                    <button type="button" id="btn-adicionar-item" class="btn btn-primary">
                                        <i class="fas fa-plus me-1"></i>
                                        Adicionar Item
                                    </button>
                                </div>
                                
                                <div class="mt-4 border-top pt-4">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <h5 class="mb-0">
                                            <i class="fas fa-money-bill-wave me-2"></i>
                                            Total do Pedido
                                        </h5>
                                        <div>
                                            <span class="fs-4 fw-bold">MZN </span>
                                            <span id="total-pedido" class="fs-4 fw-bold">0.00</span>
                                            <input type="hidden" name="valor_total" id="valor-total" value="0">
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="mt-4 border-top pt-4">
                                    <h5 class="mb-3">
                                        <i class="fas fa-credit-card me-2"></i>
                                        Método de Pagamento
                                    </h5>
                                    
                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <select class="form-select" id="metodo_pagamento" name="metodo_pagamento" required>
                                                <option value="dinheiro">Dinheiro</option>
                                                <option value="cartao_credito">Cartão de Crédito</option>
                                                <option value="cartao_debito">Cartão de Débito</option>
                                                <option value="pix">PIX</option>
                                                <option value="transferencia">Transferência</option>
                                                <option value="outro">Outro</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="mt-4 pt-3 text-end">
                                    <button type="submit" class="btn btn-primary btn-lg">
                                        <i class="fas fa-check-circle me-1"></i>
                                        Finalizar Pedido
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                <?php endif; ?>
            </main>
        </div>
    </div>

    <!-- Template para itens do pedido (hidden) -->
    <template id="item-template">
        <div class="item-pedido card mb-3">
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Produto *</label>
                        <select class="form-select produto-select" required>
                            <option value="">Selecione um produto...</option>
                            <?php foreach ($produtos as $produto): ?>
                                <option value="<?= $produto['id'] ?>" 
                                        data-preco="<?= number_format($produto['preco'], 2, '.', '') ?>"
                                        data-origem="<?= htmlspecialchars($produto['origem']) ?>"
                                        data-categoria="<?= htmlspecialchars($produto['categoria']) ?>">
                                    <?= htmlspecialchars($produto['nome']) ?> 
                                    <span class="badge bg-<?= $produto['badge'] ?> badge-cardapio float-end">
                                        <?= strtoupper(str_replace('_', ' ', $produto['origem'])) ?>
                                    </span>
                                    <br>
                                    <small class="text-muted">
                                        <?= htmlspecialchars($produto['categoria']) ?> - 
                                        MZN <?= number_format($produto['preco'], 2, ',', '.') ?>
                                    </small>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="invalid-feedback">
                            Selecione um produto válido
                        </div>
                        <input type="hidden" class="produto-origem" name="itens[INDEX][origem]">
                        <input type="hidden" class="produto-id" name="itens[INDEX][produto_id]">
                    </div>
                    
                    <div class="col-md-2">
                        <label class="form-label">Quantidade</label>
                        <input type="number" class="form-control quantidade" 
                               name="itens[INDEX][quantidade]" value="1" min="1" required>
                    </div>
                    
                    <div class="col-md-2">
                        <label class="form-label">Preço Unitário</label>
                        <input type="text" class="form-control preco-unitario" value="0.00" readonly>
                    </div>
                    
                    <div class="col-md-2">
                        <label class="form-label">Ações</label>
                        <button type="button" class="btn btn-outline-danger btn-remove-item w-100">
                            <i class="fas fa-trash-alt"></i> Remover
                        </button>
                    </div>
                    
                    <div class="col-12">
                        <label class="form-label">Observações</label>
                        <input type="text" class="form-control" 
                               name="itens[INDEX][observacoes]" placeholder="Ex: Sem cebola, bem passado...">
                    </div>
                    
                    <div class="col-12">
                        <div class="d-flex justify-content-end">
                            <strong class="fs-5">
                                Subtotal: MZN <span class="valor-subtotal">0.00</span>
                            </strong>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </template>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        $(document).ready(function() {
            // Mostra/oculta campo de mesa conforme tipo de pedido
            $('#tipo_pedido').change(function() {
                $('#mesa-group').toggle($(this).val() === 'mesa');
                updateTotal();
            }).trigger('change');
            
            // Adiciona um novo item
            $('#btn-adicionar-item').click(function() {
                const index = $('.item-pedido').length;
                const template = $('#item-template').html()
                    .replace(/INDEX/g, index);
                $('#itens-container').append(template);
                updateTotal();
            });
            
            // Remove um item
            $(document).on('click', '.btn-remove-item', function() {
                $(this).closest('.item-pedido').remove();
                reindexItems();
                updateTotal();
            });
            
            // Atualiza preço unitário quando seleciona produto
            $(document).on('change', '.produto-select', function() {
                const selected = $(this).find(':selected');
                const item = $(this).closest('.item-pedido');
                
                // Verifica se um produto válido foi selecionado
                if (selected.val() && selected.data('origem')) {
                    item.find('.preco-unitario').val(selected.data('preco').toFixed(2));
                    item.find('.produto-origem').val(selected.data('origem'));
                    item.find('.produto-id').val(selected.val());
                    
                    // Remove qualquer classe de erro
                    item.removeClass('invalid');
                    $(this).removeClass('is-invalid');
                } else {
                    // Se não for um produto válido, limpa os campos
                    item.find('.preco-unitario').val('0.00');
                    item.find('.produto-origem').val('');
                    item.find('.produto-id').val('');
                }
                
                updateSubtotal(item);
                updateTotal();
            });
            
            // Atualiza subtotal quando muda quantidade
            $(document).on('input', '.quantidade', function() {
                const item = $(this).closest('.item-pedido');
                updateSubtotal(item);
                updateTotal();
            });
            
            // Validação antes de enviar o formulário
            $('#form-novo-pedido').submit(function(e) {
                let valid = true;
                let invalidItems = [];
                
                // Verifica se há pelo menos um item
                if ($('.item-pedido').length === 0) {
                    alert('Adicione pelo menos um item ao pedido.');
                    return false;
                }
                
                // Verifica cada item individualmente
                $('.item-pedido').each(function(index) {
                    const itemNumber = index + 1;
                    const produtoSelect = $(this).find('.produto-select');
                    const produtoId = produtoSelect.val();
                    const origem = $(this).find('.produto-origem').val();
                    
                    // Reseta estados de erro
                    $(this).removeClass('invalid');
                    produtoSelect.removeClass('is-invalid');
                    
                    // Verifica se um produto foi selecionado e tem origem válida
                    if (!produtoId || !origem || !['cardapio_dia', 'cardapio_bar'].includes(origem)) {
                        valid = false;
                        invalidItems.push(itemNumber);
                        $(this).addClass('invalid');
                        produtoSelect.addClass('is-invalid');
                        
                        // Adiciona mensagem de erro específica
                        if (!produtoId) {
                            produtoSelect.next('.invalid-feedback').text('Selecione um produto');
                        } else if (!origem) {
                            produtoSelect.next('.invalid-feedback').text('Origem do produto inválida');
                        }
                    }
                });
                
                if (!valid) {
                    e.preventDefault();
                    
                    // Mensagem de erro mais informativa
                    let errorMessage = 'Corrija os seguintes itens antes de enviar:\n\n';
                    invalidItems.forEach(itemNumber => {
                        errorMessage += `• Item ${itemNumber}: Selecione um produto válido\n`;
                    });
                    
                    alert(errorMessage);
                    
                    // Rolagem para o primeiro item inválido
                    $('html, body').animate({
                        scrollTop: $('.item-pedido.invalid').first().offset().top - 100
                    }, 500);
                    
                    return false;
                }
                
                return true;
            });
            
            // Reindexa os itens após remoção
            function reindexItems() {
                $('.item-pedido').each(function(index) {
                    $(this).find('input, select').each(function() {
                        const name = $(this).attr('name') || '';
                        $(this).attr('name', name.replace(/\[\d+\]/, `[${index}]`));
                    });
                });
            }
            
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
        });
    </script>
</body>
</html>