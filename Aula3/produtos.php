<?php
session_start();
include 'db.php';
/*
if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit();
}
    */


// Processar formulário de cadastro
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['cadastrar_produto'])) {
    $nome = $mysqli->real_escape_string($_POST['nome']);
    $categoria_id = intval($_POST['categoria_id']);
    $descricao = $mysqli->real_escape_string($_POST['descricao']);
    $tipo_quantidade = $mysqli->real_escape_string($_POST['tipo_quantidade']);
    $quantidade_por_embalagem = $tipo_quantidade == 'unidade' ? 1 : intval($_POST['quantidade_por_embalagem']);
    $quantidade_estoque = floatval($_POST['quantidade_estoque']);
    $preco_compra = floatval($_POST['preco_compra']);
    $preco_venda = floatval($_POST['preco_venda']);
    $serie_produto = $mysqli->real_escape_string($_POST['serie_produto']);
    $serie_embalagem = $tipo_quantidade == 'unidade' ? '' : $mysqli->real_escape_string($_POST['serie_embalagem']);
    
    $stmt = $mysqli->prepare("INSERT INTO produtos (nome, categoria_id, descricao, tipo_quantidade, quantidade_por_embalagem, quantidade_estoque, preco_compra, preco_venda, serie_produto, serie_embalagem) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sissddddss", $nome, $categoria_id, $descricao, $tipo_quantidade, $quantidade_por_embalagem, $quantidade_estoque, $preco_compra, $preco_venda, $serie_produto, $serie_embalagem);
    
    if ($stmt->execute()) {
        $mensagem_sucesso = "Produto cadastrado com sucesso!";
        registrarLog($_SESSION['usuario_id'], 'Cadastro de Produto', "Cadastrou o produto $nome");
    } else {
        $mensagem_erro = "Erro ao cadastrar produto: " . $stmt->error;
    }
    $stmt->close();
}

// Processar atualização de estoque
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['atualizar_estoque'])) {
    $produto_id = intval($_POST['produto_id']);
    $quantidade = floatval($_POST['quantidade']);
    $operacao = $_POST['operacao'];
    
    // Obter quantidade atual
    $stmt = $mysqli->prepare("SELECT quantidade_estoque, nome FROM produtos WHERE id = ?");
    $stmt->bind_param("i", $produto_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $produto = $result->fetch_assoc();
    $stmt->close();
    
    $nova_quantidade = $operacao == 'entrada' ? 
        $produto['quantidade_estoque'] + $quantidade : 
        $produto['quantidade_estoque'] - $quantidade;
    
    if ($nova_quantidade < 0) {
        $mensagem_erro = "Quantidade em estoque não pode ser negativa.";
    } else {
        $stmt = $mysqli->prepare("UPDATE produtos SET quantidade_estoque = ? WHERE id = ?");
        $stmt->bind_param("di", $nova_quantidade, $produto_id);
        
        if ($stmt->execute()) {
            $mensagem_sucesso = "Estoque atualizado com sucesso!";
            $acao = $operacao == 'entrada' ? 'Entrada no Estoque' : 'Saída do Estoque';
            registrarLog($_SESSION['usuario_id'], $acao, "Atualizou estoque do produto {$produto['nome']}. Nova quantidade: $nova_quantidade");
        } else {
            $mensagem_erro = "Erro ao atualizar estoque: " . $stmt->error;
        }
        $stmt->close();
    }
}

// Obter lista de categorias
$categorias = [];
$result = $mysqli->query("SELECT id, nome FROM categorias ORDER BY nome");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $categorias[] = $row;
    }
}

// Obter lista de produtos
$produtos = [];
$query = "SELECT p.id, p.nome, c.nome as categoria, p.quantidade_estoque, p.tipo_quantidade, 
          p.quantidade_por_embalagem, p.preco_venda, p.serie_produto 
          FROM produtos p 
          JOIN categorias c ON p.categoria_id = c.id 
          WHERE p.ativo = TRUE 
          ORDER BY p.nome";
$result = $mysqli->query($query);
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $produtos[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Produtos - Sistema de Estoque</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/index.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container">
        <h1>Gerenciamento de Produtos</h1>
        
        <?php if (isset($mensagem_sucesso)): ?>
            <div class="alert alert-success"><?php echo $mensagem_sucesso; ?></div>
        <?php endif; ?>
        
        <?php if (isset($mensagem_erro)): ?>
            <div class="alert alert-danger"><?php echo $mensagem_erro; ?></div>
        <?php endif; ?>
        
        <div class="tabs">
            <button class="tab-button active" onclick="openTab('cadastro')">Cadastrar Produto</button>
            <button class="tab-button" onclick="openTab('estoque')">Atualizar Estoque</button>
            <button class="tab-button" onclick="openTab('lista')">Lista de Produtos</button>
        </div>
        
        <div id="cadastro" class="tab-content active">
            <h2>Cadastrar Novo Produto</h2>
            <form method="POST" action="produtos.php">
                <div class="form-row">
                    <div class="form-group">
                        <label for="nome">Nome do Produto:</label>
                        <input type="text" id="nome" name="nome" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="categoria_id">Categoria:</label>
                        <select id="categoria_id" name="categoria_id" required>
                            <option value="">Selecione...</option>
                            <?php foreach ($categorias as $categoria): ?>
                                <option value="<?php echo $categoria['id']; ?>"><?php echo $categoria['nome']; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="descricao">Descrição:</label>
                    <textarea id="descricao" name="descricao" rows="3"></textarea>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="tipo_quantidade">Tipo de Quantidade:</label>
                        <select id="tipo_quantidade" name="tipo_quantidade" required onchange="toggleEmbalagemFields()">
                            <option value="unidade">Unidade</option>
                            <option value="caixa">Caixa</option>
                            <option value="embalagem">Embalagem</option>
                        </select>
                    </div>
                    
                    <div class="form-group" id="quantidade-embalagem-group" style="display: none;">
                        <label for="quantidade_por_embalagem">Quantidade por Embalagem:</label>
                        <input type="number" id="quantidade_por_embalagem" name="quantidade_por_embalagem" min="1" value="1">
                    </div>
                    
                    <div class="form-group">
                        <label for="quantidade_estoque">Quantidade em Estoque:</label>
                        <input type="number" id="quantidade_estoque" name="quantidade_estoque" step="0.01" min="0" required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="preco_compra">Preço de Compra (MZN):</label>
                        <input type="number" id="preco_compra" name="preco_compra" step="0.01" min="0" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="preco_venda">Preço de Venda (MZN):</label>
                        <input type="number" id="preco_venda" name="preco_venda" step="0.01" min="0" required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="serie_produto">Série do Produto:</label>
                        <input type="text" id="serie_produto" name="serie_produto">
                    </div>
                    
                    <div class="form-group" id="serie-embalagem-group" style="display: none;">
                        <label for="serie_embalagem">Série da Embalagem:</label>
                        <input type="text" id="serie_embalagem" name="serie_embalagem">
                    </div>
                </div>
                
                <button type="submit" name="cadastrar_produto" class="btn btn-primary">Cadastrar Produto</button>
            </form>
        </div>
        
        <div id="estoque" class="tab-content">
            <h2>Atualizar Estoque</h2>
            <form method="POST" action="produtos.php">
                <div class="form-row">
                    <div class="form-group">
                        <label for="produto_id">Produto:</label>
                        <select id="produto_id" name="produto_id" required>
                            <option value="">Selecione...</option>
                            <?php foreach ($produtos as $produto): ?>
                                <option value="<?php echo $produto['id']; ?>">
                                    <?php echo $produto['nome']; ?> (<?php echo $produto['quantidade_estoque']; ?> <?php echo $produto['tipo_quantidade']; ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="operacao">Operação:</label>
                        <select id="operacao" name="operacao" required>
                            <option value="entrada">Entrada no Estoque</option>
                            <option value="saida">Saída do Estoque</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="quantidade">Quantidade:</label>
                        <input type="number" id="quantidade" name="quantidade" step="0.01" min="0.01" required>
                    </div>
                </div>
                
                <button type="submit" name="atualizar_estoque" class="btn btn-primary">Atualizar Estoque</button>
            </form>
        </div>
        
        <div id="lista" class="tab-content">
            <h2>Lista de Produtos</h2>
            
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nome</th>
                            <th>Categoria</th>
                            <th>Estoque</th>
                            <th>Tipo</th>
                            <th>Preço Venda</th>
                            <th>Série</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($produtos as $produto): ?>
                        <tr>
                            <td><?php echo $produto['id']; ?></td>
                            <td><?php echo $produto['nome']; ?></td>
                            <td><?php echo $produto['categoria']; ?></td>
                            <td><?php echo $produto['quantidade_estoque']; ?></td>
                            <td><?php echo $produto['tipo_quantidade']; ?></td>
                            <td><?php echo number_format($produto['preco_venda'], 2, ',', '.'); ?> MZN</td>
                            <td><?php echo $produto['serie_produto']; ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <?php include 'includes/footer.php'; ?>
    <script src="js/script.js"></script>
    <script src="js/index.js"></script>
    <script>
        function toggleEmbalagemFields() {
            const tipoQuantidade = document.getElementById('tipo_quantidade').value;
            const quantidadeEmbalagemGroup = document.getElementById('quantidade-embalagem-group');
            const serieEmbalagemGroup = document.getElementById('serie-embalagem-group');
            
            if (tipoQuantidade === 'unidade') {
                quantidadeEmbalagemGroup.style.display = 'none';
                serieEmbalagemGroup.style.display = 'none';
            } else {
                quantidadeEmbalagemGroup.style.display = 'block';
                serieEmbalagemGroup.style.display = 'block';
            }
        }
        
        function openTab(tabName) {
            const tabContents = document.getElementsByClassName('tab-content');
            for (let i = 0; i < tabContents.length; i++) {
                tabContents[i].classList.remove('active');
            }
            
            const tabButtons = document.getElementsByClassName('tab-button');
            for (let i = 0; i < tabButtons.length; i++) {
                tabButtons[i].classList.remove('active');
            }
            
            document.getElementById(tabName).classList.add('active');
            event.currentTarget.classList.add('active');
        }
    </script>
</body>
</html>