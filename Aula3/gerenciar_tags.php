<?php
session_start();
require 'db.php';
require 'auth.php';

if ($_SESSION['nivel_acesso'] !== 'admin') {
    header("Location: acesso_negado.php");
    exit();
}

// Processar formulário
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = $mysqli->real_escape_string($_POST['nome']);
    $cor = $_POST['cor'] ?? '#007bff';
    
    if (empty($_POST['id'])) {
        // Nova tag
        $stmt = $mysqli->prepare("INSERT INTO tags (nome, cor) VALUES (?, ?)");
        $stmt->bind_param("ss", $nome, $cor);
    } else {
        // Editar tag
        $id = $_POST['id'];
        $stmt = $mysqli->prepare("UPDATE tags SET nome = ?, cor = ? WHERE id = ?");
        $stmt->bind_param("ssi", $nome, $cor, $id);
    }
    
    if ($stmt->execute()) {
        $_SESSION['mensagem_sucesso'] = "Tag salva com sucesso!";
    } else {
        $_SESSION['mensagem_erro'] = "Erro ao salvar tag: " . $mysqli->error;
    }
    
    header("Location: gerenciar_tags.php");
    exit();
}

// Processar exclusão
if (isset($_GET['excluir'])) {
    $id = $_GET['excluir'];
    $stmt = $mysqli->prepare("DELETE FROM tags WHERE id = ?");
    $stmt->bind_param("i", $id);
    
    if ($stmt->execute()) {
        $_SESSION['mensagem_sucesso'] = "Tag excluída com sucesso!";
    } else {
        $_SESSION['mensagem_erro'] = "Erro ao excluir tag: " . $mysqli->error;
    }
    
    header("Location: gerenciar_tags.php");
    exit();
}

// Obter tag para edição
$tag_edicao = null;
if (isset($_GET['editar'])) {
    $id = $_GET['editar'];
    $stmt = $mysqli->prepare("SELECT * FROM tags WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $tag_edicao = $result->fetch_assoc();
}

// Obter todas as tags
$tags = $mysqli->query("SELECT * FROM tags ORDER BY nome")->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gerenciar Tags - Sistema Mercearia</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/relatorio_diario.css">
    <link rel="stylesheet" href="css/index.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <?php include 'includes/header_admin1.php'; ?>

    <div class="container">
        <h1><i class="fas fa-tags"></i> Gerenciar Tags</h1>
        
        <?php if (isset($_SESSION['mensagem_erro'])): ?>
            <div class="alert alert-danger">
                <?= htmlspecialchars($_SESSION['mensagem_erro']); unset($_SESSION['mensagem_erro']); ?>
            </div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['mensagem_sucesso'])): ?>
            <div class="alert alert-success">
                <?= htmlspecialchars($_SESSION['mensagem_sucesso']); unset($_SESSION['mensagem_sucesso']); ?>
            </div>
        <?php endif; ?>

        <div class="grid-container">
            <!-- Formulário de Adição/Edição -->
            <div class="card">
                <h2><?= $tag_edicao ? 'Editar' : 'Adicionar' ?> Tag</h2>
                <form method="POST">
                    <input type="hidden" name="id" value="<?= $tag_edicao['id'] ?? '' ?>">
                    
                    <div class="form-group">
                        <label for="nome">Nome da Tag*</label>
                        <input type="text" name="nome" id="nome" value="<?= $tag_edicao['nome'] ?? '' ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="cor">Cor</label>
                        <input type="color" name="cor" id="cor" value="<?= $tag_edicao['cor'] ?? '#007bff' ?>">
                    </div>
                    
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Salvar
                    </button>
                    
                    <?php if ($tag_edicao): ?>
                        <a href="gerenciar_tags.php" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Cancelar
                        </a>
                    <?php endif; ?>
                </form>
            </div>
            
            <!-- Lista de Tags -->
            <div class="card">
                <h2>Tags Cadastradas</h2>
                
                <div class="table-responsive">
                    <table class="table-tags">
                        <thead>
                            <tr>
                                <th>Nome</th>
                                <th>Cor</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($tags as $tag): ?>
                                <tr>
                                    <td><?= htmlspecialchars($tag['nome']) ?></td>
                                    <td>
                                        <span class="tag-color" style="background-color: <?= $tag['cor'] ?>"></span>
                                        <?= $tag['cor'] ?>
                                    </td>
                                    <td class="actions">
                                        <a href="gerenciar_tags.php?editar=<?= $tag['id'] ?>" class="btn btn-xs btn-secondary" title="Editar">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="gerenciar_tags.php?excluir=<?= $tag['id'] ?>" class="btn btn-xs btn-danger" title="Excluir" onclick="return confirm('Tem certeza que deseja excluir esta tag?')">
                                            <i class="fas fa-trash-alt"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            
                            <?php if (empty($tags)): ?>
                                <tr>
                                    <td colspan="3" class="text-center">Nenhuma tag cadastrada</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <?php include 'includes/footer.php'; ?>
    
    <style>
        .tag-color {
            display: inline-block;
            width: 20px;
            height: 20px;
            border-radius: 50%;
            margin-right: 8px;
            vertical-align: middle;
            border: 1px solid #ddd;
        }
    </style>
</body>
</html>