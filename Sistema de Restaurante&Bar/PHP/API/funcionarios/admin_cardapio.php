<?php
session_start();
include '../../Conexao-e-Acesso-Seguranca/conexao.php';
//require __DIR__ . '/../../../../acesso.php';

// Verificar permissões
//verificar_acesso(['administrador', 'gerente']);

// Processar formulário de adição/edição
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = isset($_POST['id']) ? (int)$_POST['id'] : null;
    $nome = $mysqli->real_escape_string($_POST['nome']);
    $descricao = $mysqli->real_escape_string($_POST['descricao']);
    $categoria = $mysqli->real_escape_string($_POST['categoria']);
    $preco = (float)$_POST['preco'];
    $ativo = isset($_POST['ativo']) ? 1 : 0;
    $tempo_preparo = (int)$_POST['tempo_preparo'];
    
    if ($id) {
        // Editar item existente
        $stmt = $mysqli->prepare("UPDATE itens_cardapio SET nome=?, descricao=?, categoria=?, preco=?, ativo=?, tempo_preparo_estimado=? WHERE id=?");
        $stmt->bind_param('sssdiii', $nome, $descricao, $categoria, $preco, $ativo, $tempo_preparo, $id);
        $acao = 'editado';
    } else {
        // Adicionar novo item
        $stmt = $mysqli->prepare("INSERT INTO itens_cardapio (nome, descricao, categoria, preco, ativo, tempo_preparo_estimado) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param('sssdii', $nome, $descricao, $categoria, $preco, $ativo, $tempo_preparo);
        $acao = 'adicionado';
    }
    
    if ($stmt->execute()) {
        $mensagem = "Item $acao com sucesso!";
        $tipo = "sucesso";
        registrar_log($_SESSION['usuario_id'], "Item do cardápio $acao: $nome");
    } else {
        $mensagem = "Erro ao " . ($id ? 'editar' : 'adicionar') . " item: " . $mysqli->error;
        $tipo = "erro";
    }
}

// Processar exclusão
if (isset($_GET['excluir'])) {
    $id = (int)$_GET['excluir'];
    $stmt = $mysqli->prepare("DELETE FROM itens_cardapio WHERE id = ?");
    $stmt->bind_param('i', $id);
    
    if ($stmt->execute()) {
        $mensagem = "Item excluído com sucesso!";
        $tipo = "sucesso";
        registrar_log($_SESSION['usuario_id'], "Item do cardápio excluído (ID: $id)");
    } else {
        $mensagem = "Erro ao excluir item: " . $mysqli->error;
        $tipo = "erro";
    }
}


// funcoes_logs.php

function registrar_log($usuario_id, $descricao) {
    global $mysqli;
    
    $stmt = $mysqli->prepare("INSERT INTO logs (usuario_id, descricao) VALUES (?, ?)");
    $stmt->bind_param('is', $usuario_id, $descricao);
    $stmt->execute();
    $stmt->close();
    
    return true;
}

// Obter itens do cardápio
$itens = $mysqli->query("SELECT * FROM itens_cardapio ORDER BY categoria, nome");
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gerenciar Cardápio</title>
    <link rel="stylesheet" href="../../../CSS/plus1.css">
    <link rel="stylesheet" href="../../../CSS/plus2.css">
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body>

<div class="admin-container">
    <h2>Gerenciar Cardápio</h2>
    
    <?php if (isset($mensagem)): ?>
    <div class="mensagem <?= $tipo ?>"><?= $mensagem ?></div>
    <?php endif; ?>
    
    <div class="grid-admin">
        <!-- Lista de Itens -->
        <section class="card">
            <h3>Itens do Cardápio</h3>
            <div class="table-responsive">
                <table class="tabela-cardapio">
                    <thead>
                        <tr>
                            <th>Nome</th>
                            <th>Categoria</th>
                            <th>Preço</th>
                            <th>Status</th>
                            <th>Tempo</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($item = $itens->fetch_assoc()): ?>
                        <tr>
                            <td><?= htmlspecialchars($item['nome']) ?></td>
                            <td><?= ucfirst($item['categoria']) ?></td>
                            <td>MZN <?= number_format($item['preco'], 2, ',', '.') ?></td>
                            <td><?= $item['ativo'] ? 'Ativo' : 'Inativo' ?></td>
                            <td><?= $item['tempo_preparo_estimado'] ?> min</td>
                            <td class="acoes">
                                <a href="admin_editar_item.php?id=<?= $item['id'] ?>" class="btn-editar">
                                    <i class="lucide lucide-edit"></i>
                                </a>
                                <a href="?excluir=<?= $item['id'] ?>" class="btn-excluir" onclick="return confirm('Tem certeza que deseja excluir este item?')">
                                    <i class="lucide lucide-trash-2"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </section>
        
        <!-- Adicionar/Editar Item -->
        <section class="card">
            <h3><?= isset($_GET['editar']) ? 'Editar' : 'Adicionar' ?> Item</h3>
            <form method="POST" class="form-cardapio">
                <?php
                $item = null;
                if (isset($_GET['editar'])) {
                    $id = (int)$_GET['editar'];
                    $res = $mysqli->query("SELECT * FROM itens_cardapio WHERE id = $id");
                    $item = $res->fetch_assoc();
                }
                ?>
                <input type="hidden" name="id" value="<?= $item['id'] ?? '' ?>">
                
                <div class="form-group">
                    <label for="nome">Nome:</label>
                    <input type="text" id="nome" name="nome" value="<?= $item['nome'] ?? '' ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="descricao">Descrição:</label>
                    <textarea id="descricao" name="descricao"><?= $item['descricao'] ?? '' ?></textarea>
                </div>
                
                <div class="form-group">
                    <label for="categoria">Categoria:</label>
                    <select id="categoria" name="categoria" required>
                        <option value="">Selecione...</option>
                        <option value="entrada" <?= ($item['categoria'] ?? '') === 'entrada' ? 'selected' : '' ?>>Entrada</option>
                        <option value="principal" <?= ($item['categoria'] ?? '') === 'principal' ? 'selected' : '' ?>>Prato Principal</option>
                        <option value="sobremesa" <?= ($item['categoria'] ?? '') === 'sobremesa' ? 'selected' : '' ?>>Sobremesa</option>
                        <option value="bebida" <?= ($item['categoria'] ?? '') === 'bebida' ? 'selected' : '' ?>>Bebida</option>
                        <option value="lanche" <?= ($item['categoria'] ?? '') === 'lanche' ? 'selected' : '' ?>>Lanche</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="preco">Preço (MZN):</label>
                    <input type="number" id="preco" name="preco" step="0.01" min="0" value="<?= $item['preco'] ?? '0' ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="tempo_preparo">Tempo de Preparo (min):</label>
                    <input type="number" id="tempo_preparo" name="tempo_preparo" min="1" value="<?= $item['tempo_preparo_estimado'] ?? '10' ?>" required>
                </div>
                
                <div class="form-group-check">
                    <input type="checkbox" id="ativo" name="ativo" <?= ($item['ativo'] ?? 1) ? 'checked' : '' ?>>
                    <label for="ativo">Item ativo no cardápio</label>
                </div>
                
                <button type="submit" class="btn-salvar">
                    <i class="lucide lucide-save"></i> Salvar
                </button>
                
                <?php if (isset($_GET['editar'])): ?>
                <a href="admin_cardapio.php" class="btn-cancelar">
                    <i class="lucide lucide-x"></i> Cancelar
                </a>
                <?php endif; ?>
            </form>
        </section>
    </div>
</div>

</body>
</html>