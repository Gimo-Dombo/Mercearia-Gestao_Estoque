<?php
// vendas.php
session_start();
require_once 'db.php';

// Verificar se o usuário está logado
if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit();
}

// Verificar permissões
$usuario_id = $_SESSION['usuario_id'];
$nivel_acesso = $_SESSION['nivel_acesso'] ?? '';
$usuario_nome = $_SESSION['usuario_nome'] ?? '';

// Obter configurações da mercearia
$config_result = $mysqli->query("SELECT nome_mercearia, moeda FROM configuracoes LIMIT 1");
$config = $config_result->fetch_assoc();
$nome_mercearia = $config['nome_mercearia'] ?? 'Mercearia Sistema';
$moeda = $config['moeda'] ?? 'MZN';

// Processar parâmetros
$acao = $_GET['acao'] ?? 'listar';
$venda_id = $_GET['id'] ?? 0;

// Processar filtros
$status = $_GET['status'] ?? 'todos';
$data_inicio = $_GET['data_inicio'] ?? date('Y-m-01');
$data_fim = $_GET['data_fim'] ?? date('Y-m-d');
$cliente_id = $_GET['cliente_id'] ?? '';
$vendedor_id = $_GET['vendedor_id'] ?? '';

// Verificar se há caixa aberto para o usuário
$caixa_aberto = false;
$caixa_id = 0;
$sql_caixa = "SELECT id FROM caixa WHERE usuario_id = ? AND status = 'aberto'";
$stmt_caixa = $mysqli->prepare($sql_caixa);
$stmt_caixa->bind_param("i", $usuario_id);
$stmt_caixa->execute();
$result_caixa = $stmt_caixa->get_result();
if ($result_caixa->num_rows > 0) {
    $caixa_aberto = true;
    $caixa_data = $result_caixa->fetch_assoc();
    $caixa_id = $caixa_data['id'];
}

// Processar ações
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['adicionar_item'])) {
        // Adicionar item ao carrinho de venda
        $produto_id = $_POST['produto_id'];
        $quantidade = $_POST['quantidade'];
        
        // Buscar informações do produto
        $sql_produto = "SELECT * FROM produtos WHERE id = ? AND ativo = 1";
        $stmt_produto = $mysqli->prepare($sql_produto);
        $stmt_produto->bind_param("i", $produto_id);
        $stmt_produto->execute();
        $produto = $stmt_produto->get_result()->fetch_assoc();
        
        if ($produto) {
            // Adicionar ao carrinho de sessão
            if (!isset($_SESSION['carrinho'])) {
                $_SESSION['carrinho'] = [];
            }
            
            $item_key = array_search($produto_id, array_column($_SESSION['carrinho'], 'produto_id'));
            
            if ($item_key !== false) {
                // Atualizar quantidade se o produto já estiver no carrinho
                $_SESSION['carrinho'][$item_key]['quantidade'] += $quantidade;
                $_SESSION['carrinho'][$item_key]['subtotal'] = $_SESSION['carrinho'][$item_key]['quantidade'] * $_SESSION['carrinho'][$item_key]['preco_venda'];
            } else {
                // Adicionar novo item ao carrinho
                $_SESSION['carrinho'][] = [
                    'produto_id' => $produto_id,
                    'nome' => $produto['nome'],
                    'quantidade' => $quantidade,
                    'preco_compra' => $produto['preco_compra'],
                    'preco_venda' => $produto['preco_venda'],
                    'subtotal' => $quantidade * $produto['preco_venda'],
                    'unidade_medida' => $produto['unidade_medida']
                ];
            }
            
            $_SESSION['mensagem'] = "Produto adicionado ao carrinho!";
            $_SESSION['tipo_mensagem'] = "success";
        }
    }
    
    if (isset($_POST['finalizar_venda'])) {
        // Finalizar a venda
        if (!empty($_SESSION['carrinho']) && $caixa_aberto) {
            $mysqli->begin_transaction();
            
            try {
                // Calcular totais
                $total = 0;
                $total_itens = 0;
                
                foreach ($_SESSION['carrinho'] as $item) {
                    $total += $item['subtotal'];
                    $total_itens += $item['quantidade'];
                }
                
                $desconto = $_POST['desconto'] ?? 0;
                $taxa_entrega = $_POST['taxa_entrega'] ?? 0;
                $valor_final = $total - $desconto + $taxa_entrega;
                $cliente_id = $_POST['cliente_id'] ?? null;
                $metodo_pagamento = $_POST['metodo_pagamento'] ?? 'dinheiro';
                $observacoes = $_POST['observacoes'] ?? '';
                
                // Inserir venda
                $sql_venda = "INSERT INTO vendas (usuario_id, cliente_id, total, desconto, taxa_entrega, 
                                valor_final, quantidade_itens, metodo_pagamento, observacoes, caixa_id, status)
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'concluida')";
                $stmt_venda = $mysqli->prepare($sql_venda);
                $stmt_venda->bind_param("iiddddissi", $usuario_id, $cliente_id, $total, $desconto, 
                                      $taxa_entrega, $valor_final, $total_itens, $metodo_pagamento, 
                                      $observacoes, $caixa_id);
                $stmt_venda->execute();
                $venda_id = $mysqli->insert_id;
                
                // Inserir itens da venda
                foreach ($_SESSION['carrinho'] as $item) {
                    $sql_item = "INSERT INTO itens_venda (venda_id, produto_id, quantidade, preco_unitario, 
                                    preco_compra, subtotal, preco_total, unidade_medida)
                                VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
                    $stmt_item = $mysqli->prepare($sql_item);
                    $stmt_item->bind_param("iiidddds", $venda_id, $item['produto_id'], $item['quantidade'],
                                         $item['preco_venda'], $item['preco_compra'], $item['subtotal'],
                                         $item['subtotal'], $item['unidade_medida']);
                    $stmt_item->execute();
                    
                    // Atualizar estoque
                    $sql_estoque = "UPDATE produtos SET quantidade_estoque = quantidade_estoque - ? 
                                    WHERE id = ?";
                    $stmt_estoque = $mysqli->prepare($sql_estoque);
                    $stmt_estoque->bind_param("di", $item['quantidade'], $item['produto_id']);
                    $stmt_estoque->execute();
                    
                    // Registrar movimento no histórico
                    $sql_historico = "INSERT INTO historico_estoque (produto_id, usuario_id, quantidade, 
                                        preco_custo, tipo_movimento, data_movimento, observacoes, origem_movimento)
                                    VALUES (?, ?, ?, ?, 'saida', NOW(), 'Venda #$venda_id', 'venda')";
                    $stmt_historico = $mysqli->prepare($sql_historico);
                    $stmt_historico->bind_param("iidd", $item['produto_id'], $usuario_id, 
                                              $item['quantidade'], $item['preco_compra']);
                    $stmt_historico->execute();
                }
                
                // Registrar pagamento
                $sql_pagamento = "INSERT INTO pagamentos (venda_id, valor, metodo, status, data_pagamento)
                                VALUES (?, ?, ?, 'concluido', NOW())";
                $stmt_pagamento = $mysqli->prepare($sql_pagamento);
                $stmt_pagamento->bind_param("ids", $venda_id, $valor_final, $metodo_pagamento);
                $stmt_pagamento->execute();
                
                // Registrar movimento no caixa
                $sql_movimento = "INSERT INTO movimentos_caixa (caixa_id, venda_id, tipo, valor, 
                                    forma_pagamento, descricao, usuario_id)
                                VALUES (?, ?, 'entrada', ?, ?, 'Venda #$venda_id', ?)";
                $stmt_movimento = $mysqli->prepare($sql_movimento);
                $descricao = "Venda #$venda_id - " . ucfirst(str_replace('_', ' ', $metodo_pagamento));
                $stmt_movimento->bind_param("iidsi", $caixa_id, $venda_id, $valor_final, 
                                          $metodo_pagamento, $usuario_id);
                $stmt_movimento->execute();
                
                $mysqli->commit();
                
                // Limpar carrinho e redirecionar
                unset($_SESSION['carrinho']);
                $_SESSION['mensagem'] = "Venda finalizada com sucesso! Nº $venda_id";
                $_SESSION['tipo_mensagem'] = "success";
                
                header("Location: vendas.php?acao=detalhes&id=$venda_id");
                exit();
                
            } catch (Exception $e) {
                $mysqli->rollback();
                $_SESSION['mensagem'] = "Erro ao finalizar venda: " . $e->getMessage();
                $_SESSION['tipo_mensagem'] = "error";
            }
        }
    }
    
    if (isset($_POST['remover_item'])) {
        $index = $_POST['item_index'];
        if (isset($_SESSION['carrinho'][$index])) {
            unset($_SESSION['carrinho'][$index]);
            $_SESSION['carrinho'] = array_values($_SESSION['carrinho']);
            $_SESSION['mensagem'] = "Item removido do carrinho!";
            $_SESSION['tipo_mensagem'] = "success";
        }
    }
    
    if (isset($_POST['limpar_carrinho'])) {
        unset($_SESSION['carrinho']);
        $_SESSION['mensagem'] = "Carrinho limpo!";
        $_SESSION['tipo_mensagem'] = "success";
    }
    
    if (isset($_POST['cancelar_venda'])) {
        $venda_id_cancelar = $_POST['venda_id'];
        $motivo = $_POST['motivo_cancelamento'] ?? '';
        
        $sql_cancelar = "UPDATE vendas SET status = 'cancelada', observacoes = CONCAT(observacoes, ?) 
                        WHERE id = ?";
        $stmt_cancelar = $mysqli->prepare($sql_cancelar);
        $motivo_text = "\n\nCancelamento: " . $motivo . " - " . date('d/m/Y H:i');
        $stmt_cancelar->bind_param("si", $motivo_text, $venda_id_cancelar);
        
        if ($stmt_cancelar->execute()) {
            // Restaurar estoque
            $sql_itens = "SELECT * FROM itens_venda WHERE venda_id = ?";
            $stmt_itens = $mysqli->prepare($sql_itens);
            $stmt_itens->bind_param("i", $venda_id_cancelar);
            $stmt_itens->execute();
            $itens = $stmt_itens->get_result()->fetch_all(MYSQLI_ASSOC);
            
            foreach ($itens as $item) {
                $sql_restaurar = "UPDATE produtos SET quantidade_estoque = quantidade_estoque + ? 
                                WHERE id = ?";
                $stmt_restaurar = $mysqli->prepare($sql_restaurar);
                $stmt_restaurar->bind_param("di", $item['quantidade'], $item['produto_id']);
                $stmt_restaurar->execute();
            }
            
            $_SESSION['mensagem'] = "Venda cancelada com sucesso!";
            $_SESSION['tipo_mensagem'] = "success";
        } else {
            $_SESSION['mensagem'] = "Erro ao cancelar venda!";
            $_SESSION['tipo_mensagem'] = "error";
        }
        
        header("Location: vendas.php");
        exit();
    }
}

// Obter lista de vendas para visualização
if ($acao === 'listar') {
    $sql = "SELECT v.*, u.nome as vendedor, c.nome as cliente_nome
            FROM vendas v
            LEFT JOIN usuarios u ON v.usuario_id = u.id
            LEFT JOIN clientes c ON v.cliente_id = c.id
            WHERE 1=1";
    
    $params = [];
    $types = '';
    
    if ($status !== 'todos') {
        $sql .= " AND v.status = ?";
        $params[] = $status;
        $types .= 's';
    }
    
    if (!empty($data_inicio)) {
        $sql .= " AND DATE(v.data_venda) >= ?";
        $params[] = $data_inicio;
        $types .= 's';
    }
    
    if (!empty($data_fim)) {
        $sql .= " AND DATE(v.data_venda) <= ?";
        $params[] = $data_fim;
        $types .= 's';
    }
    
    if (!empty($cliente_id)) {
        $sql .= " AND v.cliente_id = ?";
        $params[] = $cliente_id;
        $types .= 'i';
    }
    
    if (!empty($vendedor_id)) {
        $sql .= " AND v.usuario_id = ?";
        $params[] = $vendedor_id;
        $types .= 'i';
    }
    
    $sql .= " ORDER BY v.data_venda DESC";
    
    $stmt = $mysqli->prepare($sql);
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $vendas = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

// Obter detalhes de uma venda específica
if ($acao === 'detalhes' && $venda_id > 0) {
    $sql_venda = "SELECT v.*, u.nome as vendedor, c.nome as cliente_nome, c.telefone as cliente_telefone,
                 c.email as cliente_email, cx.id as caixa_id
              FROM vendas v
              LEFT JOIN usuarios u ON v.usuario_id = u.id
              LEFT JOIN clientes c ON v.cliente_id = c.id
              LEFT JOIN caixa cx ON v.caixa_id = cx.id
              WHERE v.id = ?";
    $stmt_venda = $mysqli->prepare($sql_venda);
    $stmt_venda->bind_param("i", $venda_id);
    $stmt_venda->execute();
    $venda = $stmt_venda->get_result()->fetch_assoc();
    
    $sql_itens = "SELECT i.*, p.nome as produto_nome, p.codigo_barras
                 FROM itens_venda i
                 LEFT JOIN produtos p ON i.produto_id = p.id
                 WHERE i.venda_id = ?";
    $stmt_itens = $mysqli->prepare($sql_itens);
    $stmt_itens->bind_param("i", $venda_id);
    $stmt_itens->execute();
    $itens_venda = $stmt_itens->get_result()->fetch_all(MYSQLI_ASSOC);
    
    $sql_pagamento = "SELECT * FROM pagamentos WHERE venda_id = ?";
    $stmt_pagamento = $mysqli->prepare($sql_pagamento);
    $stmt_pagamento->bind_param("i", $venda_id);
    $stmt_pagamento->execute();
    $pagamento = $stmt_pagamento->get_result()->fetch_assoc();
}

// Obter lista de produtos para venda
$sql_produtos = "SELECT id, nome, preco_venda, quantidade_estoque, unidade_medida, codigo_barras 
                FROM produtos WHERE ativo = 1 AND quantidade_estoque > 0 
                ORDER BY nome";
$produtos = $mysqli->query($sql_produtos)->fetch_all(MYSQLI_ASSOC);

// Obter lista de clientes
$sql_clientes = "SELECT id, nome, telefone FROM clientes WHERE ativo = 1 ORDER BY nome";
$clientes = $mysqli->query($sql_clientes)->fetch_all(MYSQLI_ASSOC);

// Obter lista de vendedores
$sql_vendedores = "SELECT id, nome FROM usuarios WHERE ativo = 1 AND nivel_acesso IN ('admin', 'gerente', 'funcionario') 
                  ORDER BY nome";
$vendedores = $mysqli->query($sql_vendedores)->fetch_all(MYSQLI_ASSOC);

// Calcular totais do carrinho
$carrinho = $_SESSION['carrinho'] ?? [];
$total_carrinho = 0;
$total_itens_carrinho = 0;

foreach ($carrinho as $item) {
    $total_carrinho += $item['subtotal'];
    $total_itens_carrinho += $item['quantidade'];
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestão de Vendas - <?php echo $nome_mercearia; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --azul-principal: #1e88e5;
            --azul-escuro: #0d47a1;
            --azul-claro: #bbdefb;
            --branco: #ffffff;
            --cinza-claro: #f5f5f5;
            --cinza-escuro: #424242;
            --verde: #4caf50;
            --vermelho: #f44336;
            --laranja: #ff9800;
            --roxo: #9c27b0;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background-color: var(--cinza-claro);
            color: var(--cinza-escuro);
        }
        
        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px;
        }
        
        header {
            background-color: var(--azul-principal);
            color: var(--branco);
            padding: 15px 0;
            margin-bottom: 20px;
        }
        
        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .logo {
            font-size: 24px;
            font-weight: bold;
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .page-title {
            margin-bottom: 20px;
            color: var(--azul-escuro);
            border-bottom: 2px solid var(--azul-claro);
            padding-bottom: 10px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .estatisticas {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }
        
        .estatistica-item {
            background-color: var(--branco);
            border-radius: 8px;
            padding: 20px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            text-align: center;
        }
        
        .estatistica-numero {
            font-size: 24px;
            font-weight: bold;
            color: var(--azul-principal);
        }
        
        .estatistica-titulo {
            font-size: 14px;
            color: var(--cinza-escuro);
        }
        
        .filtros {
            background-color: var(--branco);
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        
        .filtros-form {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
        }
        
        .form-group {
            display: flex;
            flex-direction: column;
        }
        
        .form-group label {
            margin-bottom: 5px;
            font-weight: bold;
            font-size: 14px;
        }
        
        .form-control {
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
        }
        
        .btn {
            padding: 10px 15px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-weight: bold;
            transition: background-color 0.3s;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .btn-primary {
            background-color: var(--azul-principal);
            color: var(--branco);
        }
        
        .btn-primary:hover {
            background-color: var(--azul-escuro);
        }
        
        .btn-secondary {
            background-color: var(--cinza-claro);
            color: var(--cinza-escuro);
            border: 1px solid #ccc;
        }
        
        .btn-secondary:hover {
            background-color: #e0e0e0;
        }
        
        .btn-success {
            background-color: var(--verde);
            color: white;
        }
        
        .btn-danger {
            background-color: var(--vermelho);
            color: white;
        }
        
        .btn-warning {
            background-color: var(--laranja);
            color: white;
        }
        
        .btn-info {
            background-color: var(--azul-claro);
            color: var(--azul-escuro);
        }
        
        .tabela-container {
            background-color: var(--branco);
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            overflow-x: auto;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        th, td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }
        
        th {
            background-color: var(--azul-claro);
            font-weight: bold;
            color: var(--azul-escuro);
        }
        
        tr:hover {
            background-color: #f9f9f9;
        }
        
        .status-badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
        }
        
        .status-concluida {
            background-color: #c8e6c9;
            color: #2e7d32;
        }
        
        .status-pendente {
            background-color: #ffecb3;
            color: #f57c00;
        }
        
        .status-cancelada {
            background-color: #ffcdd2;
            color: #d32f2f;
        }
        
        .metodo-badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            background-color: #e3f2fd;
            color: #1565c0;
        }
        
        .acoes {
            display: flex;
            gap: 5px;
        }
        
        .btn-sm {
            padding: 5px 10px;
            font-size: 12px;
        }
        
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
        }
        
        .modal-content {
            background-color: var(--branco);
            margin: 10% auto;
            padding: 20px;
            border-radius: 8px;
            width: 400px;
            max-width: 90%;
        }
        
        .modal-header {
            display: flex;
            justify-content: between;
            align-items: center;
            margin-bottom: 15px;
        }
        
        .close {
            color: #aaa;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
        }
        
        .close:hover {
            color: black;
        }
        
        .mensagem {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 4px;
            display: none;
        }
        
        .mensagem.success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
            display: block;
        }
        
        .mensagem.error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
            display: block;
        }
        
        .mensagem.warning {
            background-color: #fff3cd;
            color: #856404;
            border: 1px solid #ffeaa7;
            display: block;
        }
        
        /* Layout para Nova Venda */
        .venda-container {
            display: grid;
            grid-template-columns: 1fr 400px;
            gap: 20px;
        }
        
        .produtos-lista {
            background-color: var(--branco);
            border-radius: 8px;
            padding: 20px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        
        .carrinho {
            background-color: var(--branco);
            border-radius: 8px;
            padding: 20px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            position: sticky;
            top: 20px;
            max-height: 80vh;
            overflow-y: auto;
        }
        
        .carrinho-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px 0;
            border-bottom: 1px solid #eee;
        }
        
        .carrinho-total {
            margin-top: 20px;
            padding-top: 20px;
            border-top: 2px solid var(--azul-claro);
        }
        
        .produto-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 15px;
            margin-top: 15px;
        }
        
        .produto-card {
            background-color: var(--branco);
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 15px;
            text-align: center;
            transition: transform 0.2s;
            cursor: pointer;
        }
        
        .produto-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
        
        .produto-nome {
            font-weight: bold;
            margin-bottom: 5px;
        }
        
        .produto-preco {
            color: var(--verde);
            font-weight: bold;
            margin-bottom: 5px;
        }
        
        .produto-estoque {
            color: var(--cinza-escuro);
            font-size: 12px;
        }
        
        /* Detalhes da Venda */
        .venda-detalhes {
            background-color: var(--branco);
            border-radius: 8px;
            padding: 20px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        
        .venda-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 20px;
            padding-bottom: 20px;
            border-bottom: 1px solid #eee;
        }
        
        .venda-info {
            flex: 1;
        }
        
        .venda-total {
            text-align: right;
        }
        
        .venda-valor {
            font-size: 24px;
            font-weight: bold;
            color: var(--verde);
        }
        
        .venda-status {
            margin-top: 5px;
        }
        
        @media (max-width: 1024px) {
            .venda-container {
                grid-template-columns: 1fr;
            }
            
            .carrinho {
                position: static;
                max-height: none;
            }
        }
        
        @media (max-width: 768px) {
            .filtros-form {
                grid-template-columns: 1fr;
            }
            
            .estatisticas {
                grid-template-columns: 1fr;
            }
            
            .acoes {
                flex-direction: column;
            }
            
            .venda-header {
                flex-direction: column;
            }
            
            .venda-total {
                text-align: left;
                margin-top: 15px;
            }
            
            .produto-grid {
                grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
            }
        }
    </style>
</head>
<body>

<?php include 'includes/header_admin1.php'; ?>

<!--
    <header>
        <div class="container header-content">
            <div class="logo"><?php echo $nome_mercearia; ?></div>
            <div class="user-info">
                <span>Olá, <?php echo $usuario_nome; ?></span>
                <a href="notificacoes.php" class="btn btn-secondary btn-sm">
                    <i class="fas fa-bell"></i> Notificações
                </a>
                <a href="dashboard.php" class="btn btn-secondary btn-sm">
                    <i class="fas fa-tachometer-alt"></i> Dashboard
                </a>
                <a href="logout.php" class="btn btn-secondary btn-sm">
                    <i class="fas fa-sign-out-alt"></i> Sair
                </a>
            </div>
        </div>
    </header>
    -->
    
    <div class="container">
        <!-- Mensagens -->
        <?php if (isset($_SESSION['mensagem'])): ?>
            <div class="mensagem <?php echo $_SESSION['tipo_mensagem']; ?>">
                <?php echo $_SESSION['mensagem']; unset($_SESSION['mensagem']); unset($_SESSION['tipo_mensagem']); ?>
            </div>
        <?php endif; ?>
        
        <?php if ($acao === 'listar'): ?>
            <!-- LISTAGEM DE VENDAS -->
            <div class="page-title">
                <h1><i class="fas fa-shopping-cart"></i> Gestão de Vendas</h1>
                <a href="vendas.php?acao=nova" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Nova Venda
                </a>
            </div>
            
            <!-- Filtros -->
            <div class="filtros">
                <form method="GET" class="filtros-form">
                    <input type="hidden" name="acao" value="listar">
                    
                    <div class="form-group">
                        <label for="status">Status</label>
                        <select name="status" id="status" class="form-control">
                            <option value="todos" <?php echo $status === 'todos' ? 'selected' : ''; ?>>Todos</option>
                            <option value="concluida" <?php echo $status === 'concluida' ? 'selected' : ''; ?>>Concluídas</option>
                            <option value="pendente" <?php echo $status === 'pendente' ? 'selected' : ''; ?>>Pendentes</option>
                            <option value="cancelada" <?php echo $status === 'cancelada' ? 'selected' : ''; ?>>Canceladas</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="data_inicio">Data Início</label>
                        <input type="date" name="data_inicio" id="data_inicio" class="form-control" value="<?php echo $data_inicio; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="data_fim">Data Fim</label>
                        <input type="date" name="data_fim" id="data_fim" class="form-control" value="<?php echo $data_fim; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="cliente_id">Cliente</label>
                        <select name="cliente_id" id="cliente_id" class="form-control">
                            <option value="">Todos</option>
                            <?php foreach ($clientes as $cliente): ?>
                                <option value="<?php echo $cliente['id']; ?>" <?php echo $cliente_id == $cliente['id'] ? 'selected' : ''; ?>>
                                    <?php echo $cliente['nome']; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="vendedor_id">Vendedor</label>
                        <select name="vendedor_id" id="vendedor_id" class="form-control">
                            <option value="">Todos</option>
                            <?php foreach ($vendedores as $vendedor): ?>
                                <option value="<?php echo $vendedor['id']; ?>" <?php echo $vendedor_id == $vendedor['id'] ? 'selected' : ''; ?>>
                                    <?php echo $vendedor['nome']; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group" style="grid-column: 1 / -1; text-align: center;">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-filter"></i> Filtrar
                        </button>
                        <a href="vendas11.php" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Limpar
                        </a>
                    </div>
                </form>
            </div>
            
            <!-- Tabela de Vendas -->
            <div class="tabela-container">
                <table>
                    <thead>
                        <tr>
                            <th>Nº Venda</th>
                            <th>Data</th>
                            <th>Cliente</th>
                            <th>Vendedor</th>
                            <th>Itens</th>
                            <th>Valor</th>
                            <th>Método</th>
                            <th>Status</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($vendas) > 0): ?>
                            <?php foreach ($vendas as $venda): ?>
                                <tr>
                                    <td>#<?php echo $venda['id']; ?></td>
                                    <td><?php echo date('d/m/Y H:i', strtotime($venda['data_venda'])); ?></td>
                                    <td><?php echo $venda['cliente_nome'] ?? 'Não informado'; ?></td>
                                    <td><?php echo $venda['vendedor']; ?></td>
                                    <td><?php echo $venda['quantidade_itens']; ?> itens</td>
                                    <td><?php echo number_format($venda['valor_final'], 2, ',', '.'); ?> <?php echo $moeda; ?></td>
                                    <td>
                                        <span class="metodo-badge">
                                            <?php echo ucfirst(str_replace('_', ' ', $venda['metodo_pagamento'])); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="status-badge status-<?php echo $venda['status']; ?>">
                                            <?php echo ucfirst($venda['status']); ?>
                                        </span>
                                    </td>
                                    <td class="acoes">
                                        <a href="vendas.php?acao=detalhes&id=<?php echo $venda['id']; ?>" 
                                           class="btn btn-primary btn-sm">
                                            <i class="fas fa-eye"></i> Ver
                                        </a>
                                        <?php if ($venda['status'] === 'concluida'): ?>
                                            <a href="recibo.php?venda_id=<?php echo $venda['id']; ?>" 
                                               target="_blank" class="btn btn-secondary btn-sm">
                                                <i class="fas fa-receipt"></i> Recibo
                                            </a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="9" style="text-align: center; padding: 20px;">
                                    Nenhuma venda encontrada com os filtros aplicados.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
        <?php elseif ($acao === 'nova'): ?>
            <!-- NOVA VENDA -->
            <div class="page-title">
                <h1><i class="fas fa-cash-register"></i> Nova Venda</h1>
                <div>
                    <a href="vendas11.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Voltar
                    </a>
                </div>
            </div>
            
            <?php if (!$caixa_aberto): ?>
                <div class="mensagem warning">
                    <i class="fas fa-exclamation-triangle"></i> 
                    Você precisa abrir um caixa antes de realizar vendas. 
                    <a href="caixa.php?acao=abrir" style="color: #856404; text-decoration: underline;">
                        Abrir Caixa
                    </a>
                </div>
            <?php else: ?>
                <div class="venda-container">
                    <!-- Lista de Produtos -->
                    <div class="produtos-lista">
                        <h2><i class="fas fa-boxes"></i> Produtos Disponíveis</h2>
                        
                        <div class="form-group">
                            <label for="busca_produto">Buscar Produto</label>
                            <input type="text" id="busca_produto" class="form-control" placeholder="Digite o nome ou código de barras...">
                        </div>
                        
                        <div class="produto-grid" id="lista-produtos">
                            <?php foreach ($produtos as $produto): ?>
                                <div class="produto-card" data-produto-id="<?php echo $produto['id']; ?>"
                                     data-nome="<?php echo $produto['nome']; ?>"
                                     data-preco="<?php echo $produto['preco_venda']; ?>"
                                     data-estoque="<?php echo $produto['quantidade_estoque']; ?>">
                                    <div class="produto-nome"><?php echo $produto['nome']; ?></div>
                                    <div class="produto-preco"><?php echo number_format($produto['preco_venda'], 2, ',', '.'); ?> <?php echo $moeda; ?></div>
                                    <div class="produto-estoque">Estoque: <?php echo $produto['quantidade_estoque']; ?> <?php echo $produto['unidade_medida']; ?></div>
                                    <?php if (!empty($produto['codigo_barras'])): ?>
                                        <div class="produto-codigo" style="font-size: 10px; color: #666;">
                                            <?php echo $produto['codigo_barras']; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    
                    <!-- Carrinho -->
                    <div class="carrinho">
                        <h2><i class="fas fa-shopping-cart"></i> Carrinho de Venda</h2>
                        
                        <?php if (empty($carrinho)): ?>
                            <p style="text-align: center; padding: 20px; color: #666;">
                                <i class="fas fa-shopping-basket"></i><br>
                                Seu carrinho está vazio
                            </p>
                        <?php else: ?>
                            <div id="itens-carrinho">
                                <?php foreach ($carrinho as $index => $item): ?>
                                    <div class="carrinho-item">
                                        <div>
                                            <div style="font-weight: bold;"><?php echo $item['nome']; ?></div>
                                            <div style="font-size: 12px; color: #666;">
                                                <?php echo $item['quantidade']; ?> x <?php echo number_format($item['preco_venda'], 2, ',', '.'); ?> <?php echo $moeda; ?>
                                            </div>
                                        </div>
                                        <div style="text-align: right;">
                                            <div style="font-weight: bold;"><?php echo number_format($item['subtotal'], 2, ',', '.'); ?> <?php echo $moeda; ?></div>
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="item_index" value="<?php echo $index; ?>">
                                                <button type="submit" name="remover_item" class="btn btn-danger btn-sm" style="margin-top: 5px;">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            
                            <div class="carrinho-total">
                                <div style="display: flex; justify-content: space-between; margin-bottom: 10px;">
                                    <span>Subtotal:</span>
                                    <span><?php echo number_format($total_carrinho, 2, ',', '.'); ?> <?php echo $moeda; ?></span>
                                </div>
                                
                                <div style="display: flex; justify-content: space-between; font-weight: bold; font-size: 18px;">
                                    <span>Total:</span>
                                    <span><?php echo number_format($total_carrinho, 2, ',', '.'); ?> <?php echo $moeda; ?></span>
                                </div>
                                
                                <div style="margin-top: 20px;">
                                    <form method="POST">
                                        <button type="submit" name="limpar_carrinho" class="btn btn-secondary" style="width: 100%; margin-bottom: 10px;">
                                            <i class="fas fa-trash"></i> Limpar Carrinho
                                        </button>
                                    </form>
                                    
                                    <button type="button" id="btn-finalizar-venda" class="btn btn-success" style="width: 100%;">
                                        <i class="fas fa-check"></i> Finalizar Venda
                                    </button>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Modal Finalizar Venda -->
                <div id="modalFinalizarVenda" class="modal">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h2>Finalizar Venda</h2>
                            <span class="close">&times;</span>
                        </div>
                        <form method="POST" id="formFinalizarVenda">
                            <input type="hidden" name="finalizar_venda" value="1">
                            
                            <div class="form-group">
                                <label for="cliente_id">Cliente (Opcional)</label>
                                <select name="cliente_id" id="cliente_id" class="form-control">
                                    <option value="">Selecionar cliente...</option>
                                    <?php foreach ($clientes as $cliente): ?>
                                        <option value="<?php echo $cliente['id']; ?>">
                                            <?php echo $cliente['nome']; ?> - <?php echo $cliente['telefone']; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="metodo_pagamento">Método de Pagamento</label>
                                <select name="metodo_pagamento" id="metodo_pagamento" class="form-control" required>
                                    <option value="dinheiro">Dinheiro</option>
                                    <option value="cartao_debito">Cartão Débito</option>
                                    <option value="cartao_credito">Cartão Crédito</option>
                                    <option value="pix">PIX</option>
                                    <option value="transferencia">Transferência</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="desconto">Desconto (<?php echo $moeda; ?>)</label>
                                <input type="number" name="desconto" id="desconto" class="form-control" 
                                       value="0" min="0" step="0.01" max="<?php echo $total_carrinho; ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="taxa_entrega">Taxa de Entrega (<?php echo $moeda; ?>)</label>
                                <input type="number" name="taxa_entrega" id="taxa_entrega" class="form-control" 
                                       value="0" min="0" step="0.01">
                            </div>
                            
                            <div class="form-group">
                                <label for="observacoes">Observações</label>
                                <textarea name="observacoes" id="observacoes" class="form-control" rows="3"></textarea>
                            </div>
                            
                            <div style="background-color: #f9f9f9; padding: 15px; border-radius: 4px; margin: 15px 0;">
                                <div style="display: flex; justify-content: space-between;">
                                    <span>Subtotal:</span>
                                    <span id="modal-subtotal"><?php echo number_format($total_carrinho, 2, ',', '.'); ?> <?php echo $moeda; ?></span>
                                </div>
                                <div style="display: flex; justify-content: space-between;">
                                    <span>Desconto:</span>
                                    <span id="modal-desconto">0,00 <?php echo $moeda; ?></span>
                                </div>
                                <div style="display: flex; justify-content: space-between;">
                                    <span>Taxa Entrega:</span>
                                    <span id="modal-taxa-entrega">0,00 <?php echo $moeda; ?></span>
                                </div>
                                <div style="display: flex; justify-content: space-between; font-weight: bold; margin-top: 10px; border-top: 1px solid #ddd; padding-top: 10px;">
                                    <span>Total:</span>
                                    <span id="modal-total"><?php echo number_format($total_carrinho, 2, ',', '.'); ?> <?php echo $moeda; ?></span>
                                </div>
                            </div>
                            
                            <button type="submit" class="btn btn-success" style="width: 100%;">
                                <i class="fas fa-check"></i> Confirmar Venda
                            </button>
                        </form>
                    </div>
                </div>
                
                <!-- Modal Adicionar Produto -->
                <div id="modalAdicionarProduto" class="modal">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h2>Adicionar Produto</h2>
                            <span class="close">&times;</span>
                        </div>
                        <form method="POST" id="formAdicionarProduto">
                            <input type="hidden" name="adicionar_item" value="1">
                            <input type="hidden" name="produto_id" id="modal-produto-id">
                            
                            <div class="form-group">
                                <label for="modal-produto-nome">Produto</label>
                                <input type="text" id="modal-produto-nome" class="form-control" readonly>
                            </div>
                            
                            <div class="form-group">
                                <label for="modal-produto-preco">Preço Unitário</label>
                                <input type="text" id="modal-produto-preco" class="form-control" readonly>
                            </div>
                            
                            <div class="form-group">
                                <label for="modal-produto-estoque">Estoque Disponível</label>
                                <input type="text" id="modal-produto-estoque" class="form-control" readonly>
                            </div>
                            
                            <div class="form-group">
                                <label for="quantidade">Quantidade</label>
                                <input type="number" name="quantidade" id="quantidade" class="form-control" 
                                       value="1" min="1" step="1" required>
                            </div>
                            
                            <button type="submit" class="btn btn-primary" style="width: 100%;">
                                <i class="fas fa-cart-plus"></i> Adicionar ao Carrinho
                            </button>
                        </form>
                    </div>
                </div>
                
            <?php endif; ?>
            
        <?php elseif ($acao === 'detalhes' && !empty($venda)): ?>
            <!-- DETALHES DA VENDA -->
            <div class="page-title">
                <h1><i class="fas fa-receipt"></i> Detalhes da Venda #<?php echo $venda['id']; ?></h1>
                <div>
                    <a href="vendas.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Voltar
                    </a>
                    <a href="recibo.php?venda_id=<?php echo $venda['id']; ?>" target="_blank" class="btn btn-primary">
                        <i class="fas fa-print"></i> Imprimir Recibo
                    </a>
                </div>
            </div>
            
            <div class="venda-detalhes">
                <div class="venda-header">
                    <div class="venda-info">
                        <div><strong>Data:</strong> <?php echo date('d/m/Y H:i', strtotime($venda['data_venda'])); ?></div>
                        <div><strong>Vendedor:</strong> <?php echo $venda['vendedor']; ?></div>
                        <?php if (!empty($venda['cliente_nome'])): ?>
                            <div><strong>Cliente:</strong> <?php echo $venda['cliente_nome']; ?></div>
                            <?php if (!empty($venda['cliente_telefone'])): ?>
                                <div><strong>Telefone:</strong> <?php echo $venda['cliente_telefone']; ?></div>
                            <?php endif; ?>
                        <?php endif; ?>
                        <div><strong>Método de Pagamento:</strong> 
                            <span class="metodo-badge">
                                <?php echo ucfirst(str_replace('_', ' ', $venda['metodo_pagamento'])); ?>
                            </span>
                        </div>
                        <div><strong>Status:</strong> 
                            <span class="status-badge status-<?php echo $venda['status']; ?>">
                                <?php echo ucfirst($venda['status']); ?>
                            </span>
                        </div>
                        <?php if (!empty($venda['observacoes'])): ?>
                            <div><strong>Observações:</strong> <?php echo nl2br($venda['observacoes']); ?></div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="venda-total">
                        <div class="venda-valor">
                            <?php echo number_format($venda['valor_final'], 2, ',', '.'); ?> <?php echo $moeda; ?>
                        </div>
                        <div class="venda-status">
                            <?php echo $venda['quantidade_itens']; ?> itens
                        </div>
                    </div>
                </div>
                
                <h3>Itens da Venda</h3>
                <div class="tabela-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Produto</th>
                                <th>Quantidade</th>
                                <th>Preço Unit.</th>
                                <th>Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($itens_venda as $item): ?>
                                <tr>
                                    <td><?php echo $item['produto_nome']; ?></td>
                                    <td><?php echo $item['quantidade']; ?> <?php echo $item['unidade_medida']; ?></td>
                                    <td><?php echo number_format($item['preco_unitario'], 2, ',', '.'); ?> <?php echo $moeda; ?></td>
                                    <td><?php echo number_format($item['preco_total'], 2, ',', '.'); ?> <?php echo $moeda; ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="3" style="text-align: right; font-weight: bold;">Subtotal:</td>
                                <td style="font-weight: bold;"><?php echo number_format($venda['total'], 2, ',', '.'); ?> <?php echo $moeda; ?></td>
                            </tr>
                            <?php if ($venda['desconto'] > 0): ?>
                                <tr>
                                    <td colspan="3" style="text-align: right; font-weight: bold;">Desconto:</td>
                                    <td style="font-weight: bold; color: var(--vermelho);">-<?php echo number_format($venda['desconto'], 2, ',', '.'); ?> <?php echo $moeda; ?></td>
                                </tr>
                            <?php endif; ?>
                            <?php if ($venda['taxa_entrega'] > 0): ?>
                                <tr>
                                    <td colspan="3" style="text-align: right; font-weight: bold;">Taxa de Entrega:</td>
                                    <td style="font-weight: bold; color: var(--verde);">+<?php echo number_format($venda['taxa_entrega'], 2, ',', '.'); ?> <?php echo $moeda; ?></td>
                                </tr>
                            <?php endif; ?>
                            <tr>
                                <td colspan="3" style="text-align: right; font-weight: bold; font-size: 1.1em;">Total:</td>
                                <td style="font-weight: bold; font-size: 1.1em; color: var(--verde);"><?php echo number_format($venda['valor_final'], 2, ',', '.'); ?> <?php echo $moeda; ?></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                
                <?php if ($venda['status'] === 'concluida' && in_array($nivel_acesso, ['admin', 'gerente'])): ?>
                    <div style="margin-top: 20px; text-align: center;">
                        <button type="button" id="btn-cancelar-venda" class="btn btn-danger">
                            <i class="fas fa-times"></i> Cancelar Venda
                        </button>
                    </div>
                    
                    <!-- Modal Cancelar Venda -->
                    <div id="modalCancelarVenda" class="modal">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h2>Cancelar Venda #<?php echo $venda['id']; ?></h2>
                                <span class="close">&times;</span>
                            </div>
                            <form method="POST">
                                <input type="hidden" name="venda_id" value="<?php echo $venda['id']; ?>">
                                <input type="hidden" name="cancelar_venda" value="1">
                                
                                <div class="form-group">
                                    <label for="motivo_cancelamento">Motivo do Cancelamento</label>
                                    <textarea name="motivo_cancelamento" id="motivo_cancelamento" class="form-control" rows="4" required></textarea>
                                </div>
                                
                                <div class="mensagem warning">
                                    <i class="fas fa-exclamation-triangle"></i> 
                                    Atenção: Esta ação não pode ser desfeita. O estoque dos produtos será restaurado.
                                </div>
                                
                                <button type="submit" class="btn btn-danger" style="width: 100%; margin-top: 15px;">
                                    <i class="fas fa-times"></i> Confirmar Cancelamento
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
            
        <?php else: ?>
            <div class="mensagem error">
                Venda não encontrada ou ação inválida.
            </div>
            <a href="vendas.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Voltar para Vendas
            </a>
        <?php endif; ?>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Modal functionality
        const modals = document.querySelectorAll('.modal');
        const closeButtons = document.querySelectorAll('.close');
        
        function openModal(modalId) {
            document.getElementById(modalId).style.display = 'block';
        }
        
        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }
        
        closeButtons.forEach(button => {
            button.addEventListener('click', function() {
                const modal = this.closest('.modal');
                modal.style.display = 'none';
            });
        });
        
        window.addEventListener('click', function(event) {
            modals.forEach(modal => {
                if (event.target === modal) {
                    modal.style.display = 'none';
                }
            });
        });
        
        // Auto-hide messages
        const messages = document.querySelectorAll('.mensagem');
        messages.forEach(message => {
            setTimeout(() => {
                message.style.display = 'none';
            }, 5000);
        });
        
        // Nova Venda functionality
        <?php if ($acao === 'nova' && $caixa_aberto): ?>
            // Product search
            const buscaProduto = document.getElementById('busca_produto');
            const listaProdutos = document.getElementById('lista-produtos');
            
            buscaProduto.addEventListener('input', function() {
                const termo = this.value.toLowerCase();
                const produtos = listaProdutos.querySelectorAll('.produto-card');
                
                produtos.forEach(produto => {
                    const nome = produto.getAttribute('data-nome').toLowerCase();
                    const codigo = produto.querySelector('.produto-codigo')?.textContent.toLowerCase() || '';
                    
                    if (nome.includes(termo) || codigo.includes(termo)) {
                        produto.style.display = 'block';
                    } else {
                        produto.style.display = 'none';
                    }
                });
            });
            
            // Product click to add
            const produtoCards = document.querySelectorAll('.produto-card');
            const modalAdicionar = document.getElementById('modalAdicionarProduto');
            
            produtoCards.forEach(card => {
                card.addEventListener('click', function() {
                    const produtoId = this.getAttribute('data-produto-id');
                    const produtoNome = this.getAttribute('data-nome');
                    const produtoPreco = this.getAttribute('data-preco');
                    const produtoEstoque = this.getAttribute('data-estoque');
                    
                    document.getElementById('modal-produto-id').value = produtoId;
                    document.getElementById('modal-produto-nome').value = produtoNome;
                    document.getElementById('modal-produto-preco').value = parseFloat(produtoPreco).toFixed(2) + ' <?php echo $moeda; ?>';
                    document.getElementById('modal-produto-estoque').value = produtoEstoque;
                    document.getElementById('quantidade').setAttribute('max', produtoEstoque);
                    document.getElementById('quantidade').value = 1;
                    
                    openModal('modalAdicionarProduto');
                });
            });
            
            // Finalizar Venda button
            const btnFinalizar = document.getElementById('btn-finalizar-venda');
            if (btnFinalizar) {
                btnFinalizar.addEventListener('click', function() {
                    openModal('modalFinalizarVenda');
                });
            }
            
            // Calculate final values
            const descontoInput = document.getElementById('desconto');
            const taxaEntregaInput = document.getElementById('taxa_entrega');
            const subtotalSpan = document.getElementById('modal-subtotal');
            const descontoSpan = document.getElementById('modal-desconto');
            const taxaEntregaSpan = document.getElementById('modal-taxa-entrega');
            const totalSpan = document.getElementById('modal-total');
            
            const subtotal = <?php echo $total_carrinho; ?>;
            
            function calcularTotal() {
                const desconto = parseFloat(descontoInput.value) || 0;
                const taxaEntrega = parseFloat(taxaEntregaInput.value) || 0;
                const total = subtotal - desconto + taxaEntrega;
                
                subtotalSpan.textContent = subtotal.toFixed(2) + ' <?php echo $moeda; ?>';
                descontoSpan.textContent = desconto.toFixed(2) + ' <?php echo $moeda; ?>';
                taxaEntregaSpan.textContent = taxaEntrega.toFixed(2) + ' <?php echo $moeda; ?>';
                totalSpan.textContent = total.toFixed(2) + ' <?php echo $moeda; ?>';
            }
            
            if (descontoInput && taxaEntregaInput) {
                descontoInput.addEventListener('input', calcularTotal);
                taxaEntregaInput.addEventListener('input', calcularTotal);
            }
            
        <?php endif; ?>
        
        <?php if ($acao === 'detalhes'): ?>
            // Cancelar Venda button
            const btnCancelar = document.getElementById('btn-cancelar-venda');
            if (btnCancelar) {
                btnCancelar.addEventListener('click', function() {
                    openModal('modalCancelarVenda');
                });
            }
        <?php endif; ?>
        
        // Keyboard shortcuts
        document.addEventListener('keydown', function(e) {
            // Ctrl+F for search
            if (e.ctrlKey && e.key === 'f') {
                e.preventDefault();
                const busca = document.getElementById('busca_produto');
                if (busca) {
                    busca.focus();
                }
            }
            
            // Escape to close modals
            if (e.key === 'Escape') {
                modals.forEach(modal => {
                    modal.style.display = 'none';
                });
            }
        });
    });
    </script>
</body>
</html>