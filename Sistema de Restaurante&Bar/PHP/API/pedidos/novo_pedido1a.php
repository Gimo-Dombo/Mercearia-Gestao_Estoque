<?php
// Incluir arquivos de configuração e funções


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

// Busca dados para o formulário com validação no banco
try {
    // Clientes ativos
    $clientes = $mysqli->query("
        SELECT id, nome, email, celular, telefone 
        FROM clientes 
        WHERE ativo = 1 
        ORDER BY nome
    ")->fetch_all(MYSQLI_ASSOC);

    // Carrega produtos válidos diretamente do banco
    $produtos = carregarProdutosValidos($mysqli);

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

// Processamento do formulário com validação reforçada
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

        // Busca informações do cliente com validação no banco
        $stmt_cliente = $mysqli->prepare("SELECT nome, celular, telefone FROM clientes WHERE id = ? AND ativo = 1");
        if (!$stmt_cliente) {
            throw new Exception("Erro ao validar cliente: " . $mysqli->error);
        }
        
        $stmt_cliente->bind_param("i", $_POST['cliente_id']);
        $stmt_cliente->execute();
        $cliente = $stmt_cliente->get_result()->fetch_assoc();
        
        if (!$cliente) {
            throw new Exception("Cliente não encontrado ou inativo");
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

        // Processamento dos itens com validação no banco
        $itens_pedido = [];
        $valor_total = $dadosPedido['taxa_entrega'];
        $pratos = [];
        $bebidas = [];

        foreach ($_POST['itens'] as $index => $item) {
            // Verifica campos obrigatórios
            if (!isset($item['produto_id']) || !isset($item['quantidade']) || !isset($item['origem'])) {
                throw new Exception("Item {$index} está incompleto");
            }

            $produto_id = (int)$item['produto_id'];
            $quantidade = (int)$item['quantidade'];
            $origem = $mysqli->real_escape_string($item['origem']);
            
            // Valida origem do produto
            if (!in_array($origem, ['cardapio_dia', 'cardapio_bar'])) {
                throw new Exception("Origem do produto inválida para o item {$index}");
            }

            // Verifica no banco se o produto existe e está ativo
            $stmt_produto = $mysqli->prepare("SELECT nome, preco, categoria FROM {$origem} WHERE id = ? AND ativo = 1");
            if (!$stmt_produto) {
                throw new Exception("Erro ao validar produto: " . $mysqli->error);
            }
            
            $stmt_produto->bind_param("i", $produto_id);
            if (!$stmt_produto->execute()) {
                throw new Exception("Erro ao verificar produto: " . $stmt_produto->error);
            }
            
            $produto = $stmt_produto->get_result()->fetch_assoc();
            $stmt_produto->close();
            
            if (!$produto) {
                throw new Exception("Produto ID {$produto_id} não encontrado em {$origem} ou está inativo");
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
            
            // Separa pratos e bebidas
            if ($origem === 'cardapio_dia') {
                $pratos[] = $produto['nome'];
            } else {
                $bebidas[] = $produto['nome'];
            }
            
            $valor_total += $subtotal;
        }

        // Insere o pedido principal
        $stmt_pedido = $mysqli->prepare("
            INSERT INTO pedidos (
                codigo_pedido, cliente_id, usuario_id, mesa_id, 
                valor_total, taxa_entrega, valor_final, 
                metodo_pagamento, tipo_pedido, observacoes, status,
                nome_cliente, cliente_telefone, prato, bebida, preco,
                data_pedido, data_atualizacao
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pendente', ?, ?, ?, ?, ?, NOW(), NOW())
        ");
        
        if (!$stmt_pedido) {
            throw new Exception("Erro ao preparar pedido: " . $mysqli->error);
        }
        
        $prato_principal = implode(', ', $pratos);
        $bebida_principal = implode(', ', $bebidas);
        
        $stmt_pedido->bind_param(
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
        
        if (!$stmt_pedido->execute()) {
            throw new Exception("Erro ao criar pedido: " . $stmt_pedido->error);
        }
        
        $pedido_id = $mysqli->insert_id;

        // Insere os itens do pedido
        $stmt_item = $mysqli->prepare("
            INSERT INTO pedido_itens (
                pedido_id, produto_id, quantidade, 
                preco_unitario, preco_total, observacoes, origem
            ) VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        
        if (!$stmt_item) {
            throw new Exception("Erro ao preparar itens: " . $mysqli->error);
        }
        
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
            $stmt_mesa = $mysqli->prepare("UPDATE mesas SET status = 'ocupada' WHERE id = ?");
            if (!$stmt_mesa) {
                throw new Exception("Erro ao preparar atualização de mesa: " . $mysqli->error);
            }
            
            $stmt_mesa->bind_param("i", $dadosPedido['mesa_id']);
            if (!$stmt_mesa->execute()) {
                throw new Exception("Erro ao atualizar mesa: " . $stmt_mesa->error);
            }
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