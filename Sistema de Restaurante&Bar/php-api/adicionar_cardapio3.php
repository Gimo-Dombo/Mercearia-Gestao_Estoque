<?php
// Configuração da conexão com o banco de dados
include '../PHP/Conexao-e-Acesso-Seguranca/conexao.php';

// Funções auxiliares
function getCategoryIcon($category) {
    $icons = [
        'bebidas' => 'glass-martini-alt',
        'cervejas' => 'beer',
        'vinhos' => 'wine-glass-alt',
        'drinks' => 'cocktail',
        'pratos principais' => 'utensils',
        'entradas' => 'bread-slice',
        'sobremesas' => 'ice-cream',
        'lanches' => 'hamburger',
        'saladas' => 'leaf',
        'peixes' => 'fish',
        'carnes' => 'drumstick-bite',
        'massas' => 'pizza-slice',
        'vegetariano' => 'carrot',
        'vegano' => 'seedling',
        'promoções' => 'tag',
        'especiais' => 'star'
    ];

    $lowerCategory = strtolower($category);
    foreach ($icons as $key => $icon) {
        if (strpos($lowerCategory, $key) !== false) {
            return $icon;
        }
    }
    return 'utensils';
}

// Processar formulários
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add_product':
                // Adicionar novo produto
                $nome = $_POST['nome_produto'];
                $descricao = $_POST['descricao'];
                $categoria = $_POST['categoria'];
                $preco_compra = $_POST['preco_compra'];
                $preco_venda = $_POST['preco_venda'];
                $quantidade = $_POST['quantidade_estoque'];
                $destaque = isset($_POST['destaque']) ? 1 : 0;
                $preco = $preco_venda; // Definindo preco igual ao preco_venda

                $stmt = $mysqli->prepare("INSERT INTO produtos (nome_produto, descricao, categoria, preco_compra, preco_venda, preco, quantidade_estoque, destaque) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("sssdddii", $nome, $descricao, $categoria, $preco_compra, $preco_venda, $preco, $quantidade, $destaque);
                $stmt->execute();
                
                $success = "Produto adicionado com sucesso!";
                break;
                
            case 'update_product':
                // Atualizar quantidade de produto
                $id = $_POST['produto_id'];
                $quantidade = $_POST['quantidade'];
                
                // Verificar estoque atual
                $stmt = $mysqli->prepare("SELECT quantidade_estoque FROM produtos WHERE id_produto = ?");
                $stmt->bind_param("i", $id);
                $stmt->execute();
                $result = $stmt->get_result();
                $produto = $result->fetch_assoc();
                
                $nova_quantidade = $produto['quantidade_estoque'] + $quantidade;
                
                if ($nova_quantidade < 0) {
                    $error = "Quantidade não pode ser menor que zero!";
                } else {
                    $stmt = $mysqli->prepare("UPDATE produtos SET quantidade_estoque = ? WHERE id_produto = ?");
                    $stmt->bind_param("ii", $nova_quantidade, $id);
                    $stmt->execute();
                    
                    // Verificar se estoque está baixo (menos que 5 itens)
                    if ($nova_quantidade < 5) {
                        $warning = "Atenção: Estoque do produto está baixo!";
                    }
                    
                    $success = "Estoque atualizado com sucesso!";
                }
                break;
                
            case 'add_cardapio_dia':
                // Adicionar item ao cardápio do dia
                $nome = $_POST['nome'];
                $descricao = $_POST['descricao'];
                $categoria = $_POST['categoria'];
                $preco = $_POST['preco'];
                $preco_promocional = $_POST['preco_promocional'] ?: null;
                $tempo_preparo = $_POST['tempo_preparo'];
                $custo = $_POST['custo'];
                $destaque = isset($_POST['destaque']) ? 1 : 0;
                $disponivel = isset($_POST['disponivel']) ? 1 : 0;
                
                // Processar imagem se enviada
                $imagem = null;
                if (isset($_FILES['imagem']) && $_FILES['imagem']['error'] === UPLOAD_ERR_OK) {
                    $imagem = file_get_contents($_FILES['imagem']['tmp_name']);
                }
                
                $stmt = $mysqli->prepare("INSERT INTO cardapio_dia (nome, descricao, categoria, preco, preco_promocional, tempo_preparo, custo, destaque, disponivel, imagem) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("sssddisiib", $nome, $descricao, $categoria, $preco, $preco_promocional, $tempo_preparo, $custo, $destaque, $disponivel, $imagem);
                $stmt->send_long_data(9, $imagem);
                $stmt->execute();
                
                $success = "Item adicionado ao cardápio do dia com sucesso!";
                break;
                
            case 'update_cardapio_dia':
                // Atualizar disponibilidade do cardápio do dia
                $id = $_POST['item_id'];
                $disponivel = isset($_POST['disponivel']) ? 1 : 0;
                $tempo_preparo = $_POST['tempo_preparo'];
                
                $stmt = $mysqli->prepare("UPDATE cardapio_dia SET disponivel = ?, tempo_preparo = ? WHERE id = ?");
                $stmt->bind_param("isi", $disponivel, $tempo_preparo, $id);
                $stmt->execute();
                
                $success = "Cardápio do dia atualizado com sucesso!";
                break;
                
            case 'add_cardapio_bar':
                // Adicionar item ao cardápio do bar
                $nome = $_POST['nome'];
                $descricao = $_POST['descricao'];
                $categoria = $_POST['categoria'];
                $preco = $_POST['preco'];
                $preco_promocional = $_POST['preco_promocional'] ?: null;
                $tempo_preparo = $_POST['tempo_preparo'];
                $custo = $_POST['custo'];
                $destaque = isset($_POST['destaque']) ? 1 : 0;
                $disponivel = isset($_POST['disponivel']) ? 1 : 0;
                
                // Processar imagem se enviada
                $imagem = null;
                if (isset($_FILES['imagem']) && $_FILES['imagem']['error'] === UPLOAD_ERR_OK) {
                    $imagem = file_get_contents($_FILES['imagem']['tmp_name']);
                }
                
                $stmt = $mysqli->prepare("INSERT INTO cardapio_bar (nome, descricao, categoria, preco, preco_promocional, tempo_preparo, custo, destaque, disponivel, imagem) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("sssddisiib", $nome, $descricao, $categoria, $preco, $preco_promocional, $tempo_preparo, $custo, $destaque, $disponivel, $imagem);
                $stmt->send_long_data(9, $imagem);
                $stmt->execute();
                
                $success = "Item adicionado ao cardápio do bar com sucesso!";
                break;
                
            case 'update_cardapio_bar':
                // Atualizar disponibilidade do cardápio do bar
                $id = $_POST['item_id'];
                $disponivel = isset($_POST['disponivel']) ? 1 : 0;
                
                $stmt = $mysqli->prepare("UPDATE cardapio_bar SET disponivel = ? WHERE id = ?");
                $stmt->bind_param("ii", $disponivel, $id);
                $stmt->execute();
                
                $success = "Cardápio do bar atualizado com sucesso!";
                break;
        }
    }
}

// Obter dados para os formulários
$produtos = $mysqli->query("SELECT * FROM produtos ORDER BY nome_produto");
$cardapioDia = $mysqli->query("SELECT * FROM cardapio_dia ORDER BY nome");
$cardapioBar = $mysqli->query("SELECT * FROM cardapio_bar ORDER BY nome");

// Obter itens mais vendidos
$produtoMaisVendido = $mysqli->query("SELECT p.nome_produto, SUM(oi.quantidade) as total_vendido 
                                     FROM ordem_itens oi 
                                     JOIN produtos p ON oi.produto_id = p.id_produto 
                                     GROUP BY oi.produto_id 
                                     ORDER BY total_vendido DESC 
                                     LIMIT 1")->fetch_assoc();

$pratoMaisVendido = $mysqli->query("SELECT cd.nome, SUM(oi.quantidade) as total_vendido 
                                   FROM ordem_itens oi 
                                   JOIN cardapio_dia cd ON oi.cardapio_dia_id = cd.id 
                                   GROUP BY oi.cardapio_dia_id 
                                   ORDER BY total_vendido DESC 
                                   LIMIT 1")->fetch_assoc();

$bebidaMaisVendida = $mysqli->query("SELECT cb.nome, SUM(oi.quantidade) as total_vendido 
                                    FROM ordem_itens oi 
                                    JOIN cardapio_bar cb ON oi.cardapio_bar_id = cb.id 
                                    GROUP BY oi.cardapio_bar_id 
                                    ORDER BY total_vendido DESC 
                                    LIMIT 1")->fetch_assoc();

// Verificar produtos com estoque baixo
$estoqueBaixo = $mysqli->query("SELECT nome_produto, quantidade_estoque FROM produtos WHERE quantidade_estoque < 5 ORDER BY quantidade_estoque");

// Processar formulários
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            // ... seus cases existentes ...

            case 'edit_product':
                // Editar produto existente
                $id = $_POST['id_produto'];
                $nome = $_POST['nome_produto'];
                $descricao = $_POST['descricao'] ?? '';
                $categoria = $_POST['categoria'];
                $preco_compra = $_POST['preco_compra'];
                $preco_venda = $_POST['preco_venda'];
                $quantidade = $_POST['quantidade_estoque'];
                $destaque = isset($_POST['destaque']) ? 1 : 0;
                
                $stmt = $mysqli->prepare("UPDATE produtos SET 
                    nome_produto = ?, 
                    descricao = ?, 
                    categoria = ?, 
                    preco_compra = ?, 
                    preco_venda = ?, 
                    quantidade_estoque = ?, 
                    destaque = ? 
                    WHERE id_produto = ?");
                $stmt->bind_param("sssddiii", $nome, $descricao, $categoria, $preco_compra, $preco_venda, $quantidade, $destaque, $id);
                $stmt->execute();
                
                $success = "Produto atualizado com sucesso!";
                break;
                
            case 'edit_cardapio_dia':
                // Editar item do cardápio do dia
                $id = $_POST['id'];
                $nome = $_POST['nome'];
                $descricao = $_POST['descricao'];
                $categoria = $_POST['categoria'];
                $preco = $_POST['preco'];
                $preco_promocional = $_POST['preco_promocional'] ?: null;
                $tempo_preparo = $_POST['tempo_preparo'];
                $custo = $_POST['custo'];
                $destaque = isset($_POST['destaque']) ? 1 : 0;
                $disponivel = isset($_POST['disponivel']) ? 1 : 0;
                
                // Processar imagem se enviada
                if (isset($_FILES['imagem']) && $_FILES['imagem']['error'] === UPLOAD_ERR_OK) {
                    $imagem = file_get_contents($_FILES['imagem']['tmp_name']);
                    $stmt = $mysqli->prepare("UPDATE cardapio_dia SET 
                        nome = ?, 
                        descricao = ?, 
                        categoria = ?, 
                        preco = ?, 
                        preco_promocional = ?, 
                        tempo_preparo = ?, 
                        custo = ?, 
                        destaque = ?, 
                        disponivel = ?, 
                        imagem = ? 
                        WHERE id = ?");
                    $stmt->bind_param("sssddisiibi", $nome, $descricao, $categoria, $preco, $preco_promocional, $tempo_preparo, $custo, $destaque, $disponivel, $imagem, $id);
                    $stmt->send_long_data(9, $imagem);
                } else {
                    $stmt = $mysqli->prepare("UPDATE cardapio_dia SET 
                        nome = ?, 
                        descricao = ?, 
                        categoria = ?, 
                        preco = ?, 
                        preco_promocional = ?, 
                        tempo_preparo = ?, 
                        custo = ?, 
                        destaque = ?, 
                        disponivel = ? 
                        WHERE id = ?");
                    $stmt->bind_param("sssddisiii", $nome, $descricao, $categoria, $preco, $preco_promocional, $tempo_preparo, $custo, $destaque, $disponivel, $id);
                }
                $stmt->execute();
                
                $success = "Item do cardápio do dia atualizado com sucesso!";
                break;
                
            case 'edit_cardapio_bar':
                // Editar item do cardápio do bar
                $id = $_POST['id'];
                $nome = $_POST['nome'];
                $descricao = $_POST['descricao'];
                $categoria = $_POST['categoria'];
                $preco = $_POST['preco'];
                $preco_promocional = $_POST['preco_promocional'] ?: null;
                $tempo_preparo = $_POST['tempo_preparo'];
                $custo = $_POST['custo'];
                $destaque = isset($_POST['destaque']) ? 1 : 0;
                $disponivel = isset($_POST['disponivel']) ? 1 : 0;
                
                // Processar imagem se enviada
                if (isset($_FILES['imagem']) && $_FILES['imagem']['error'] === UPLOAD_ERR_OK) {
                    $imagem = file_get_contents($_FILES['imagem']['tmp_name']);
                    $stmt = $mysqli->prepare("UPDATE cardapio_bar SET 
                        nome = ?, 
                        descricao = ?, 
                        categoria = ?, 
                        preco = ?, 
                        preco_promocional = ?, 
                        tempo_preparo = ?, 
                        custo = ?, 
                        destaque = ?, 
                        disponivel = ?, 
                        imagem = ? 
                        WHERE id = ?");
                    $stmt->bind_param("sssddisiibi", $nome, $descricao, $categoria, $preco, $preco_promocional, $tempo_preparo, $custo, $destaque, $disponivel, $imagem, $id);
                    $stmt->send_long_data(9, $imagem);
                } else {
                    $stmt = $mysqli->prepare("UPDATE cardapio_bar SET 
                        nome = ?, 
                        descricao = ?, 
                        categoria = ?, 
                        preco = ?, 
                        preco_promocional = ?, 
                        tempo_preparo = ?, 
                        custo = ?, 
                        destaque = ?, 
                        disponivel = ? 
                        WHERE id = ?");
                    $stmt->bind_param("sssddisiii", $nome, $descricao, $categoria, $preco, $preco_promocional, $tempo_preparo, $custo, $destaque, $disponivel, $id);
                }
                $stmt->execute();
                
                $success = "Item do cardápio do bar atualizado com sucesso!";
                break;
                
            case 'delete_item':
                // Excluir item (genérico para qualquer tabela)
                $id = $_POST['id'];
                $table = $_POST['table'];
                
                if (in_array($table, ['produtos', 'cardapio_dia', 'cardapio_bar'])) {
                    $stmt = $mysqli->prepare("DELETE FROM $table WHERE " . ($table === 'produtos' ? 'id_produto' : 'id') . " = ?");
                    $stmt->bind_param("i", $id);
                    $stmt->execute();
                    $success = "Item excluído com sucesso!";
                } else {
                    $error = "Tabela inválida para exclusão";
                }
                break;
        }
    }
}

?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Painel de Administração - Restaurante</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #1e88e5;
            --primary-dark: #1565c0;
            --primary-light: #42a5f5;
            --secondary-color: #f5f5f5;
            --accent-color: #ff9800;
            --text-color: #333;
            --text-light: #777;
            --white: #ffffff;
            --shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            --transition: all 0.3s ease;
            --success-color: #4caf50;
            --warning-color: #ff9800;
            --danger-color: #f44336;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background-color: var(--secondary-color);
            color: var(--text-color);
            line-height: 1.6;
            padding: 20px;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
        }

        header {
            background-color: var(--white);
            box-shadow: var(--shadow);
            padding: 20px;
            margin-bottom: 30px;
            border-radius: 8px;
            text-align: center;
        }

        h1 {
            color: var(--primary-dark);
            font-size: 2.5rem;
            margin-bottom: 10px;
        }

        .subtitle {
            color: var(--text-light);
            font-size: 1.1rem;
            margin-bottom: 20px;
        }

        .dashboard {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .card {
            background-color: var(--white);
            border-radius: 8px;
            box-shadow: var(--shadow);
            padding: 20px;
        }

        .card-title {
            font-size: 1.2rem;
            margin-bottom: 15px;
            color: var(--primary-dark);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .card-title i {
            color: var(--primary-color);
        }

        .card-content {
            font-size: 1.1rem;
        }

        .section {
            background-color: var(--white);
            border-radius: 8px;
            box-shadow: var(--shadow);
            padding: 25px;
            margin-bottom: 30px;
        }

        .section-title {
            color: var(--primary-dark);
            font-size: 1.5rem;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--primary-light);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .section-title i {
            color: var(--primary-color);
        }

        .alert {
            padding: 15px;
            border-radius: 4px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .alert-success {
            background-color: #e8f5e9;
            color: #2e7d32;
            border-left: 4px solid var(--success-color);
        }

        .alert-warning {
            background-color: #fff8e1;
            color: #ff8f00;
            border-left: 4px solid var(--warning-color);
        }

        .alert-danger {
            background-color: #ffebee;
            color: #c62828;
            border-left: 4px solid var(--danger-color);
        }

        .alert i {
            font-size: 1.5rem;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }

        th, td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }

        th {
            background-color: var(--primary-light);
            color: white;
        }

        tr:hover {
            background-color: #f5f5f5;
        }

        .badge {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: bold;
        }

        .badge-success {
            background-color: var(--success-color);
            color: white;
        }

        .badge-warning {
            background-color: var(--warning-color);
            color: white;
        }

        .badge-danger {
            background-color: var(--danger-color);
            color: white;
        }

        .form-group {
            margin-bottom: 20px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
        }

        input, select, textarea {
            width: 100%;
            padding: 10px 15px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-family: 'Poppins', sans-serif;
            font-size: 1rem;
        }

        input:focus, select:focus, textarea:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 2px rgba(30, 136, 229, 0.2);
        }

        .form-row {
            display: flex;
            gap: 20px;
        }

        .form-row .form-group {
            flex: 1;
        }

        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .checkbox-group input {
            width: auto;
        }

        button, .btn {
            background-color: var(--primary-color);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 1rem;
            font-family: 'Poppins', sans-serif;
            transition: var(--transition);
        }

        button:hover, .btn:hover {
            background-color: var(--primary-dark);
        }

        .btn-success {
            background-color: var(--success-color);
        }

        .btn-success:hover {
            background-color: #3d8b40;
        }

        .btn-warning {
            background-color: var(--warning-color);
        }

        .btn-warning:hover {
            background-color: #f57c00;
        }

        .btn-danger {
            background-color: var(--danger-color);
        }

        .btn-danger:hover {
            background-color: #d32f2f;
        }

        .tabs {
            display: flex;
            border-bottom: 1px solid #ddd;
            margin-bottom: 20px;
        }

        .tab-btn {
            padding: 10px 20px;
            background: none;
            border: none;
            cursor: pointer;
            font-size: 1rem;
            color: var(--text-light);
            position: relative;
        }

        .tab-btn.active {
            color: var(--primary-dark);
            font-weight: 500;
        }

        .tab-btn.active::after {
            content: '';
            position: absolute;
            bottom: -1px;
            left: 0;
            width: 100%;
            height: 2px;
            background-color: var(--primary-color);
        }

        .tab-content {
            display: none;
        }

        .tab-content.active {
            display: block;
        }

        @media (max-width: 768px) {
            .form-row {
                flex-direction: column;
                gap: 0;
            }
            
            .dashboard {
                grid-template-columns: 1fr;
            }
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
    overflow: auto;
}

.modal-content {
    background-color: var(--white);
    margin: 5% auto;
    padding: 20px;
    border-radius: 8px;
    box-shadow: var(--shadow);
}

.close-modal {
    color: var(--text-light);
    float: right;
    font-size: 28px;
    font-weight: bold;
    cursor: pointer;
}

.close-modal:hover {
    color: var(--text-color);
}

    </style>
</head>
<body>
    <div class="container">
        <header>
            <h1>Painel de Administração</h1>
            <p class="subtitle">Gerenciamento do Restaurante</p>
        </header>

        <!-- Dashboard Resumo -->
        <div class="dashboard">
            <div class="card">
                <h3 class="card-title"><i class="fas fa-box-open"></i> Produtos Cadastrados</h3>
                <div class="card-content">
                    <?= $produtos->num_rows ?> produtos
                </div>
            </div>
            
            <div class="card">
                <h3 class="card-title"><i class="fas fa-utensils"></i> Itens no Cardápio do Dia</h3>
                <div class="card-content">
                    <?= $cardapioDia->num_rows ?> itens
                </div>
            </div>
            
            <div class="card">
                <h3 class="card-title"><i class="fas fa-glass-martini-alt"></i> Itens no Cardápio do Bar</h3>
                <div class="card-content">
                    <?= $cardapioBar->num_rows ?> itens
                </div>
            </div>
            
            <div class="card">
                <h3 class="card-title"><i class="fas fa-star"></i> Mais Vendidos</h3>
                <div class="card-content">
                    <div><strong>Produto:</strong> <?= $produtoMaisVendido['nome_produto'] ?? 'Nenhum registro' ?></div>
                    <div><strong>Prato:</strong> <?= $pratoMaisVendido['nome'] ?? 'Nenhum registro' ?></div>
                    <div><strong>Bebida:</strong> <?= $bebidaMaisVendida['nome'] ?? 'Nenhum registro' ?></div>
                </div>
            </div>
        </div>

        <!-- Alertas -->
        <?php if ($estoqueBaixo->num_rows > 0): ?>
            <div class="alert alert-warning">
                <i class="fas fa-exclamation-triangle"></i>
                <div>
                    <strong>Atenção!</strong> Os seguintes produtos estão com estoque baixo:
                    <ul>
                        <?php while ($produto = $estoqueBaixo->fetch_assoc()): ?>
                            <li><?= $produto['nome_produto'] ?> (<?= $produto['quantidade_estoque'] ?> unidades)</li>
                        <?php endwhile; ?>
                    </ul>
                </div>
            </div>
        <?php endif; ?>

        <?php if (isset($success)): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <div><?= $success ?></div>
            </div>
        <?php endif; ?>

        <?php if (isset($error)): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i>
                <div><?= $error ?></div>
            </div>
        <?php endif; ?>

        <?php if (isset($warning)): ?>
            <div class="alert alert-warning">
                <i class="fas fa-exclamation-triangle"></i>
                <div><?= $warning ?></div>
            </div>
        <?php endif; ?>

        <!-- Abas de Gerenciamento -->
        <div class="tabs">
            <button class="tab-btn active" data-tab="produtos">Produtos</button>
            <button class="tab-btn" data-tab="cardapio-dia">Cardápio do Dia</button>
            <button class="tab-btn" data-tab="cardapio-bar">Cardápio do Bar</button>
        </div>

        <!-- Gerenciamento de Produtos -->
        <div class="tab-content active" id="produtos">
            <div class="section">
                <h2 class="section-title"><i class="fas fa-box-open"></i> Cadastrar Novo Produto</h2>
                
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="add_product">
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="nome_produto">Nome do Produto</label>
                            <input type="text" id="nome_produto" name="nome_produto" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="categoria">Categoria</label>
                            <select id="categoria" name="categoria" required>
                                <option value="">Selecione...</option>
                                <option value="bebidas">Bebidas</option>
                                <option value="cervejas">Cervejas</option>
                                <option value="vinhos">Vinhos</option>
                                <option value="drinks">Drinks</option>
                                <option value="ingredientes">Ingredientes</option>
                                <option value="outros">Outros</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="descricao">Descrição</label>
                        <textarea id="descricao" name="descricao" rows="3"></textarea>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="preco_compra">Preço de Compra (MZN)</label>
                            <input type="number" id="preco_compra" name="preco_compra" step="0.01" min="0" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="preco_venda">Preço de Venda (MZN)</label>
                            <input type="number" id="preco_venda" name="preco_venda" step="0.01" min="0" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="quantidade_estoque">Quantidade em Estoque</label>
                            <input type="number" id="quantidade_estoque" name="quantidade_estoque" min="0" required>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <div class="checkbox-group">
                            <input type="checkbox" id="destaque" name="destaque">
                            <label for="destaque">Destacar este produto</label>
                        </div>
                    </div>
                    
                    <button type="submit" class="btn btn-success">
                        <i class="fas fa-save"></i> Salvar Produto
                    </button>
                </form>
            </div>
            
            <div class="section">
                <h2 class="section-title"><i class="fas fa-edit"></i> Atualizar Estoque</h2>
                
                <form method="POST">
                    <input type="hidden" name="action" value="update_product">
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="produto_id">Produto</label>
                            <select id="produto_id" name="produto_id" required>
                                <option value="">Selecione um produto...</option>
                                <?php while ($produto = $produtos->fetch_assoc()): ?>
                                    <option value="<?= $produto['id_produto'] ?>">
                                        <?= $produto['nome_produto'] ?> (Estoque: <?= $produto['quantidade_estoque'] ?>)
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="quantidade">Quantidade a Adicionar/Remover</label>
                            <input type="number" id="quantidade" name="quantidade" required>
                            <small>Use valores negativos para remover do estoque</small>
                        </div>
                    </div>
                    
                    <button type="submit" class="btn btn-warning">
                        <i class="fas fa-sync-alt"></i> Atualizar Estoque
                    </button>
                </form>
            </div>
            
            <div class="section">
                <h2 class="section-title"><i class="fas fa-list"></i> Lista de Produtos</h2>
                
                <table>
                    <thead>
                        <tr>
                            <th>Nome</th>
                            <th>Categoria</th>
                            <th>Preço Venda</th>
                            <th>Estoque</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $produtos->data_seek(0); // Reset pointer
                        while ($produto = $produtos->fetch_assoc()): 
                            $estoque = $produto['quantidade_estoque'];
                        ?>
                            <tr>
                                <td><?= $produto['nome_produto'] ?></td>
                                <td><?= ucfirst($produto['categoria']) ?></td>
                                <td>MZN <?= number_format($produto['preco_venda'], 2, ',', '.') ?></td>
                                <td><?= $estoque ?></td>
                                <td>
                                    <?php if ($estoque >= 10): ?>
                                        <span class="badge badge-success">Disponível</span>
                                    <?php elseif ($estoque > 0): ?>
                                        <span class="badge badge-warning">Estoque Baixo</span>
                                    <?php else: ?>
                                        <span class="badge badge-danger">Esgotado</span>
                                    <?php endif; ?>
                                </td>
                                <td>
    <button class="btn btn-sm btn-warning btn-edit-product" data-id="<?= $produto['id_produto'] ?>">
        <i class="fas fa-edit"></i> Editar
    </button>
    <button class="btn btn-sm btn-danger btn-delete" 
            data-id="<?= $produto['id_produto'] ?>" 
            data-table="produtos">
        <i class="fas fa-trash"></i> Excluir
    </button>
</td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Gerenciamento do Cardápio do Dia -->
        <div class="tab-content" id="cardapio-dia">
            <div class="section">
                <h2 class="section-title"><i class="fas fa-plus-circle"></i> Adicionar ao Cardápio do Dia</h2>
                
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="add_cardapio_dia">
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="nome">Nome do Prato</label>
                            <input type="text" id="nome" name="nome" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="categoria">Categoria</label>
                            <select id="categoria" name="categoria" required>
                                <option value="">Selecione...</option>
                                <option value="pratos principais">Prato Principal</option>
                                <option value="entradas">Entrada</option>
                                <option value="sobremesas">Sobremesa</option>
                                <option value="lanches">Lanche</option>
                                <option value="saladas">Salada</option>
                                <option value="promoções">Promoção</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="descricao">Descrição</label>
                        <textarea id="descricao" name="descricao" rows="3"></textarea>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="preco">Preço (MZN)</label>
                            <input type="number" id="preco" name="preco" step="0.01" min="0" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="preco_promocional">Preço Promocional (MZN)</label>
                            <input type="number" id="preco_promocional" name="preco_promocional" step="0.01" min="0">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="tempo_preparo">Tempo de Preparo (minutos)</label>
                            <input type="number" id="tempo_preparo" name="tempo_preparo" min="0" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="custo">Custo Estimado (MZN)</label>
                            <input type="number" id="custo" name="custo" step="0.01" min="0" required>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="imagem">Imagem do Prato</label>
                        <input type="file" id="imagem" name="imagem" accept="image/*">
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <div class="checkbox-group">
                                <input type="checkbox" id="destaque" name="destaque">
                                <label for="destaque">Destacar este prato</label>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <div class="checkbox-group">
                                <input type="checkbox" id="disponivel" name="disponivel" checked>
                                <label for="disponivel">Disponível imediatamente</label>
                            </div>
                        </div>
                    </div>
                    
                    <button type="submit" class="btn btn-success">
                        <i class="fas fa-save"></i> Salvar Prato
                    </button>
                </form>
            </div>
            
            <div class="section">
                <h2 class="section-title"><i class="fas fa-edit"></i> Gerenciar Cardápio do Dia</h2>
                
                <table>
                    <thead>
                        <tr>
                            <th>Prato</th>
                            <th>Categoria</th>
                            <th>Preço</th>
                            <th>Tempo Preparo</th>
                            <th>Status</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $cardapioDia->data_seek(0); // Reset pointer
                        while ($item = $cardapioDia->fetch_assoc()): 
                        ?>
                            <tr>
                                <td><?= $item['nome'] ?></td>
                                <td><?= ucfirst($item['categoria']) ?></td>
                                <td>
                                    <?php if (isset($item['preco_promocional']) && $item['preco_promocional']): ?>
                                        <span style="text-decoration: line-through; color: var(--text-light);">
                                            MZN <?= number_format($item['preco'], 2, ',', '.') ?>
                                        </span>
                                        <span style="color: var(--accent-color);">
                                            MZN <?= number_format($item['preco_promocional'], 2, ',', '.') ?>
                                        </span>
                                    <?php else: ?>
                                        MZN <?= number_format(isset($item['preco']) ? $item['preco'] : 0, 2, ',', '.') ?>
                                    <?php endif; ?>
                                </td>
                                <td><?= $item['tempo_preparo'] ?> min</td>
                                <td>
                                    <?php if ($item['disponivel']): ?>
                                        <span class="badge badge-success">Disponível</span>
                                    <?php else: ?>
                                        <span class="badge badge-danger">Indisponível</span>
                                    <?php endif; ?>
                                    <?php if ($item['destaque']): ?>
                                        <span class="badge badge-warning">Destaque</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="action" value="update_cardapio_dia">
                                        <input type="hidden" name="item_id" value="<?= $item['id'] ?>">
                                        <input type="hidden" name="disponivel" value="<?= $item['disponivel'] ? '0' : '1' ?>">
                                        <input type="hidden" name="tempo_preparo" value="<?= $item['tempo_preparo'] ?>">
                                        <button type="submit" class="btn btn-sm <?= $item['disponivel'] ? 'btn-danger' : 'btn-success' ?>">
                                            <?= $item['disponivel'] ? 'Indisponibilizar' : 'Disponibilizar' ?>
                                        </button>
                                        <button class="btn btn-sm btn-warning btn-edit-dia" data-id="<?= $item['id'] ?>">
        <i class="fas fa-edit"></i> Editar
    </button>
    <button class="btn btn-sm btn-danger btn-delete" 
            data-id="<?= $item['id'] ?>" 
            data-table="cardapio_dia">
        <i class="fas fa-trash"></i> Excluir
    </button>

                                        
                                        
                                    </form>
                                </td>
                                
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Gerenciamento do Cardápio do Bar -->
        <div class="tab-content" id="cardapio-bar">
            <div class="section">
                <h2 class="section-title"><i class="fas fa-plus-circle"></i> Adicionar ao Cardápio do Bar</h2>
                
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="add_cardapio_bar">
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="nome">Nome da Bebida</label>
                            <input type="text" id="nome" name="nome" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="categoria">Categoria</label>
                            <select id="categoria" name="categoria" required>
                                <option value="">Selecione...</option>
                                <option value="bebidas">Bebidas</option>
                                <option value="cervejas">Cervejas</option>
                                <option value="vinhos">Vinhos</option>
                                <option value="drinks">Drinks</option>
                                <option value="promoções">Promoção</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="descricao">Descrição</label>
                        <textarea id="descricao" name="descricao" rows="3"></textarea>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="preco">Preço (MZN)</label>
                            <input type="number" id="preco" name="preco" step="0.01" min="0" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="preco_promocional">Preço Promocional (MZN)</label>
                            <input type="number" id="preco_promocional" name="preco_promocional" step="0.01" min="0">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="tempo_preparo">Tempo de Preparo (minutos)</label>
                            <input type="number" id="tempo_preparo" name="tempo_preparo" min="0" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="custo">Custo Estimado (MZN)</label>
                            <input type="number" id="custo" name="custo" step="0.01" min="0" required>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="imagem">Imagem da Bebida</label>
                        <input type="file" id="imagem" name="imagem" accept="image/*">
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <div class="checkbox-group">
                                <input type="checkbox" id="destaque" name="destaque">
                                <label for="destaque">Destacar esta bebida</label>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <div class="checkbox-group">
                                <input type="checkbox" id="disponivel" name="disponivel" checked>
                                <label for="disponivel">Disponível imediatamente</label>
                            </div>
                        </div>
                    </div>
                    
                    <button type="submit" class="btn btn-success">
                        <i class="fas fa-save"></i> Salvar Bebida
                    </button>
                </form>
            </div>
            
            <div class="section">
                <h2 class="section-title"><i class="fas fa-edit"></i> Gerenciar Cardápio do Bar</h2>
                
                <table>
                    <thead>
                        <tr>
                            <th>Bebida</th>
                            <th>Categoria</th>
                            <th>Preço</th>
                            <th>Tempo Preparo</th>
                            <th>Status</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $cardapioBar->data_seek(0); // Reset pointer
                        while ($item = $cardapioBar->fetch_assoc()): 
                        ?>
                            <tr>
                                <td><?= $item['nome'] ?></td>
                                <td><?= ucfirst($item['categoria']) ?></td>
                                <td>
                                    <?php if (isset($item['preco_promocional']) && $item['preco_promocional']): ?>
                                        <span style="text-decoration: line-through; color: var(--text-light);">
                                            MZN <?= number_format($item['preco'], 2, ',', '.') ?>
                                        </span>
                                        <span style="color: var(--accent-color);">
                                            MZN <?= number_format($item['preco_promocional'], 2, ',', '.') ?>
                                        </span>
                                    <?php else: ?>
                                        MZN <?= number_format(isset($item['preco']) ? $item['preco'] : 0, 2, ',', '.') ?>
                                    <?php endif; ?>
                                </td>
                                <td><?= $item['tempo_preparo'] ?> min</td>
                                <td>
                                    <?php if ($item['disponivel']): ?>
                                        <span class="badge badge-success">Disponível</span>
                                    <?php else: ?>
                                        <span class="badge badge-danger">Indisponível</span>
                                    <?php endif; ?>
                                    <?php if ($item['destaque']): ?>
                                        <span class="badge badge-warning">Destaque</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="action" value="update_cardapio_bar">
                                        <input type="hidden" name="item_id" value="<?= $item['id'] ?>">
                                        <input type="hidden" name="disponivel" value="<?= $item['disponivel'] ? '0' : '1' ?>">
                                        <button type="submit" class="btn btn-sm <?= $item['disponivel'] ? 'btn-danger' : 'btn-success' ?>">
                                            <?= $item['disponivel'] ? 'Indisponibilizar' : 'Disponibilizar' ?>
                                        </button>
                                    </form>
                                </td>
                                <td>
    <button class="btn btn-sm btn-warning btn-edit-bar" data-id="<?= $item['id'] ?>">
        <i class="fas fa-edit"></i> Editar
    </button>
    <button class="btn btn-sm btn-danger btn-delete" 
            data-id="<?= $item['id'] ?>" 
            data-table="cardapio_bar">
        <i class="fas fa-trash"></i> Excluir
    </button>
</td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Modal de Edição de Produto -->
<div id="editProductModal" class="modal" style="display: none;">
    <div class="modal-content" style="max-width: 600px;">
        <span class="close-modal" onclick="closeModal('editProductModal')">&times;</span>
        <h2>Editar Produto</h2>
        <form id="editProductForm" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="action" value="edit_product">
            <input type="hidden" name="id_produto" id="edit_product_id">
            
            <div class="form-group">
                <label for="edit_product_name">Nome do Produto</label>
                <input type="text" id="edit_product_name" name="nome_produto" required>
            </div>
            
            <div class="form-group">
                <label for="edit_product_category">Categoria</label>
                <select id="edit_product_category" name="categoria" required>
                    <option value="bebidas">Bebidas</option>
                    <option value="cervejas">Cervejas</option>
                    <option value="vinhos">Vinhos</option>
                    <option value="drinks">Drinks</option>
                    <option value="ingredientes">Ingredientes</option>
                    <option value="outros">Outros</option>
                </select>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="edit_product_price_buy">Preço de Compra</label>
                    <input type="number" id="edit_product_price_buy" name="preco_compra" step="0.01" min="0" required>
                </div>
                <div class="form-group">
                    <label for="edit_product_price_sell">Preço de Venda</label>
                    <input type="number" id="edit_product_price_sell" name="preco_venda" step="0.01" min="0" required>
                </div>
            </div>
            
            <div class="form-group">
                <label for="edit_product_stock">Estoque</label>
                <input type="number" id="edit_product_stock" name="quantidade_estoque" min="0" required>
            </div>
            
            <div class="form-group">
                <div class="checkbox-group">
                    <input type="checkbox" id="edit_product_featured" name="destaque">
                    <label for="edit_product_featured">Destacar este produto</label>
                </div>
            </div>
            
            <button type="submit" class="btn btn-success">Salvar Alterações</button>
        </form>
    </div>
</div>

<!-- Modal de Edição de Cardápio do Dia -->
<div id="editDiaModal" class="modal" style="display: none;">
    <div class="modal-content" style="max-width: 600px;">
        <span class="close-modal" onclick="closeModal('editDiaModal')">&times;</span>
        <h2>Editar Prato</h2>
        <form id="editDiaForm" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="action" value="edit_cardapio_dia">
            <input type="hidden" name="id" id="edit_dia_id">
            
            <div class="form-group">
                <label for="edit_dia_name">Nome do Prato</label>
                <input type="text" id="edit_dia_name" name="nome" required>
            </div>
            
            <div class="form-group">
                <label for="edit_dia_category">Categoria</label>
                <select id="edit_dia_category" name="categoria" required>
                    <option value="pratos principais">Prato Principal</option>
                    <option value="entradas">Entrada</option>
                    <option value="sobremesas">Sobremesa</option>
                    <option value="lanches">Lanche</option>
                    <option value="saladas">Salada</option>
                    <option value="mais-solicitado"> Mais Solicitado</option>
                    <option value="referencia-casa"> Referencia de Casa</option>
                    <option value="promoções">Promoção</option>
                </select>
            </div>
            
            <div class="form-group">
                <label for="edit_dia_description">Descrição</label>
                <textarea id="edit_dia_description" name="descricao" rows="3"></textarea>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="edit_dia_price">Preço (MZN)</label>
                    <input type="number" id="edit_dia_price" name="preco" step="0.01" min="0" required>
                </div>
                <div class="form-group">
                    <label for="edit_dia_promo_price">Preço Promocional (MZN)</label>
                    <input type="number" id="edit_dia_promo_price" name="preco_promocional" step="0.01" min="0">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="edit_dia_prep_time">Tempo de Preparo (min)</label>
                    <input type="number" id="edit_dia_prep_time" name="tempo_preparo" min="0" required>
                </div>
                <div class="form-group">
                    <label for="edit_dia_cost">Custo (MZN)</label>
                    <input type="number" id="edit_dia_cost" name="custo" step="0.01" min="0" required>
                </div>
            </div>
            
            <div class="form-group">
                <label for="edit_dia_image">Alterar Imagem</label>
                <input type="file" id="edit_dia_image" name="imagem" accept="image/*">
                <small>Deixe em branco para manter a imagem atual</small>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <div class="checkbox-group">
                        <input type="checkbox" id="edit_dia_featured" name="destaque">
                        <label for="edit_dia_featured">Destacar este prato</label>
                    </div>
                </div>
                <div class="form-group">
                    <div class="checkbox-group">
                        <input type="checkbox" id="edit_dia_available" name="disponivel">
                        <label for="edit_dia_available">Disponível</label>
                    </div>
                </div>
            </div>
            
            <button type="submit" class="btn btn-success">Salvar Alterações</button>
        </form>
    </div>
</div>

<!-- Modal de Edição de Cardápio do Bar -->
<div id="editBarModal" class="modal" style="display: none;">
    <div class="modal-content" style="max-width: 600px;">
        <span class="close-modal" onclick="closeModal('editBarModal')">&times;</span>
        <h2>Editar Bebida</h2>
        <form id="editBarForm" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="action" value="edit_cardapio_bar">
            <input type="hidden" name="id" id="edit_bar_id">
            
            <div class="form-group">
                <label for="edit_bar_name">Nome da Bebida</label>
                <input type="text" id="edit_bar_name" name="nome" required>
            </div>
            
            <div class="form-group">
                <label for="edit_bar_category">Categoria</label>
                <select id="edit_bar_category" name="categoria" required>
                    <option value="bebidas">Bebidas</option>
                    <option value="cervejas">Cervejas</option>
                    <option value="vinhos">Vinhos</option>
                    <option value="drinks">Drinks</option>
                    <opttion value="Shot/Especial">Shot/Especial</option>
                    <option value="promoções">Promoção</option>
                </select>
            </div>
            
            <div class="form-group">
                <label for="edit_bar_description">Descrição</label>
                <textarea id="edit_bar_description" name="descricao" rows="3"></textarea>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="edit_bar_price">Preço (MZN)</label>
                    <input type="number" id="edit_bar_price" name="preco" step="0.01" min="0" required>
                </div>
                <div class="form-group">
                    <label for="edit_bar_promo_price">Preço Promocional (MZN)</label>
                    <input type="number" id="edit_bar_promo_price" name="preco_promocional" step="0.01" min="0">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="edit_bar_prep_time">Tempo de Preparo (min)</label>
                    <input type="number" id="edit_bar_prep_time" name="tempo_preparo" min="0" required>
                </div>
                <div class="form-group">
                    <label for="edit_bar_cost">Custo (MZN)</label>
                    <input type="number" id="edit_bar_cost" name="custo" step="0.01" min="0" required>
                </div>
            </div>
            
            <div class="form-group">
                <label for="edit_bar_image">Alterar Imagem</label>
                <input type="file" id="edit_bar_image" name="imagem" accept="image/*">
                <small>Deixe em branco para manter a imagem atual</small>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <div class="checkbox-group">
                        <input type="checkbox" id="edit_bar_featured" name="destaque">
                        <label for="edit_bar_featured">Destacar esta bebida</label>
                    </div>
                </div>
                <div class="form-group">
                    <div class="checkbox-group">
                        <input type="checkbox" id="edit_bar_available" name="disponivel">
                        <label for="edit_bar_available">Disponível</label>
                    </div>
                </div>
            </div>
            
            <button type="submit" class="btn btn-success">Salvar Alterações</button>
        </form>
    </div>
</div>

<!-- Modal de Confirmação de Exclusão -->
<div id="deleteModal" class="modal" style="display: none;">
    <div class="modal-content" style="max-width: 400px;">
        <span class="close-modal" onclick="closeModal('deleteModal')">&times;</span>
        <h2>Confirmar Exclusão</h2>
        <p>Tem certeza que deseja excluir este item?</p>
        <form id="deleteForm" method="POST">
            <input type="hidden" name="action" value="delete_item">
            <input type="hidden" name="id" id="delete_item_id">
            <input type="hidden" name="table" id="delete_item_table">
            
            <div class="form-row" style="justify-content: space-between;">
                <button type="button" class="btn btn-danger" onclick="closeModal('deleteModal')">Cancelar</button>
                <button type="submit" class="btn btn-success">Confirmar</button>
            </div>
        </form>
    </div>
</div>

    <script>
        // Tabs functionality
        const tabBtns = document.querySelectorAll('.tab-btn');
        const tabContents = document.querySelectorAll('.tab-content');
        
        tabBtns.forEach(btn => {
            btn.addEventListener('click', () => {
                const tabId = btn.getAttribute('data-tab');
                
                // Remove active class from all buttons and contents
                tabBtns.forEach(b => b.classList.remove('active'));
                tabContents.forEach(c => c.classList.remove('active'));
                
                // Add active class to clicked button and corresponding content
                btn.classList.add('active');
                document.getElementById(tabId).classList.add('active');
            });
        });
        
        // Formatação de números para o campo de preço
        document.querySelectorAll('input[type="number"][step="0.01"]').forEach(input => {
            input.addEventListener('blur', function() {
                this.value = parseFloat(this.value).toFixed(2);
            });
        });
        
        // Validação para garantir que preço de venda seja maior que preço de compra
        document.getElementById('preco_venda').addEventListener('change', function() {
            const precoCompra = parseFloat(document.getElementById('preco_compra').value);
            const precoVenda = parseFloat(this.value);
            
            if (precoVenda <= precoCompra) {
                alert('O preço de venda deve ser maior que o preço de compra!');
                this.value = (precoCompra * 1.1).toFixed(2); // Sugere 10% acima do custo
            }
        });

        // Adicione estas funções ao seu script
function openEditProductModal(id) {
    // Buscar dados do produto via AJAX
    fetch(`get_product.php?id=${id}`)
        .then(response => response.json())
        .then(data => {
            document.getElementById('edit_product_id').value = data.id_produto;
            document.getElementById('edit_product_name').value = data.nome_produto;
            document.getElementById('edit_product_category').value = data.categoria;
            document.getElementById('edit_product_price_buy').value = data.preco_compra;
            document.getElementById('edit_product_price_sell').value = data.preco_venda;
            document.getElementById('edit_product_stock').value = data.quantidade_estoque;
            document.getElementById('edit_product_featured').checked = data.destaque == 1;
            
            document.getElementById('editProductModal').style.display = 'block';
        });
}

function openEditDiaModal(id) {
    // Buscar dados do cardápio do dia via AJAX
    fetch(`get_cardapio_dia.php?id=${id}`)
        .then(response => response.json())
        .then(data => {
            document.getElementById('edit_dia_id').value = data.id;
            document.getElementById('edit_dia_name').value = data.nome;
            document.getElementById('edit_dia_category').value = data.categoria;
            document.getElementById('edit_dia_description').value = data.descricao;
            document.getElementById('edit_dia_price').value = data.preco;
            document.getElementById('edit_dia_promo_price').value = data.preco_promocional || '';
            document.getElementById('edit_dia_prep_time').value = data.tempo_preparo;
            document.getElementById('edit_dia_cost').value = data.custo;
            document.getElementById('edit_dia_featured').checked = data.destaque == 1;
            document.getElementById('edit_dia_available').checked = data.disponivel == 1;
            
            document.getElementById('editDiaModal').style.display = 'block';
        });
}

function openEditBarModal(id) {
    // Buscar dados do cardápio do bar via AJAX
    fetch(`get_cardapio_bar.php?id=${id}`)
        .then(response => response.json())
        .then(data => {
            document.getElementById('edit_bar_id').value = data.id;
            document.getElementById('edit_bar_name').value = data.nome;
            document.getElementById('edit_bar_category').value = data.categoria;
            document.getElementById('edit_bar_description').value = data.descricao;
            document.getElementById('edit_bar_price').value = data.preco;
            document.getElementById('edit_bar_promo_price').value = data.preco_promocional || '';
            document.getElementById('edit_bar_prep_time').value = data.tempo_preparo;
            document.getElementById('edit_bar_cost').value = data.custo;
            document.getElementById('edit_bar_featured').checked = data.destaque == 1;
            document.getElementById('edit_bar_available').checked = data.disponivel == 1;
            
            document.getElementById('editBarModal').style.display = 'block';
        });
}

function openDeleteModal(id, table) {
    document.getElementById('delete_item_id').value = id;
    document.getElementById('delete_item_table').value = table;
    document.getElementById('deleteModal').style.display = 'block';
}

function closeModal(modalId) {
    document.getElementById(modalId).style.display = 'none';
}

// Adicione botões de edição nas tabelas
document.addEventListener('DOMContentLoaded', function() {
    // Adicionar eventos aos botões de edição (você precisará adicionar os botões nas tabelas)
    document.querySelectorAll('.btn-edit-product').forEach(btn => {
        btn.addEventListener('click', function() {
            openEditProductModal(this.dataset.id);
        });
    });
    
    document.querySelectorAll('.btn-edit-dia').forEach(btn => {
        btn.addEventListener('click', function() {
            openEditDiaModal(this.dataset.id);
        });
    });
    
    document.querySelectorAll('.btn-edit-bar').forEach(btn => {
        btn.addEventListener('click', function() {
            openEditBarModal(this.dataset.id);
        });
    });
    
    document.querySelectorAll('.btn-delete').forEach(btn => {
        btn.addEventListener('click', function() {
            openDeleteModal(this.dataset.id, this.dataset.table);
        });
    });
});

    </script>
</body>
</html>