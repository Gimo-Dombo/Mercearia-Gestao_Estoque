<?php
session_start();
require 'db.php';
require 'auth.php';

// Verificar se o usuário é administrador
if ($_SESSION['nivel_acesso'] !== 'admin') {
    header("Location: acesso_negado.php");
    exit();
}

// Processar formulário de adição/edição
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'] ?? null;
    $produto_id = $_POST['produto_id'];
    $desconto = $_POST['desconto'];
    $data_inicio = $_POST['data_inicio'];
    $data_fim = $_POST['data_fim'];
    $descricao = $_POST['descricao'];
    
    if (empty($id)) {
        // Nova promoção
        $stmt = $mysqli->prepare("INSERT INTO promocoes (produto_id, desconto, data_inicio, data_fim, descricao) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("idsss", $produto_id, $desconto, $data_inicio, $data_fim, $descricao);
    } else {
        // Editar promoção existente
        $stmt = $mysqli->prepare("UPDATE promocoes SET produto_id = ?, desconto = ?, data_inicio = ?, data_fim = ?, descricao = ? WHERE id = ?");
        $stmt->bind_param("idsssi", $produto_id, $desconto, $data_inicio, $data_fim, $descricao, $id);
    }
    
    if ($stmt->execute()) {
        $_SESSION['mensagem_sucesso'] = "Promoção salva com sucesso!";
    } else {
        $_SESSION['mensagem_erro'] = "Erro ao salvar promoção: " . $mysqli->error;
    }
    
    header("Location: gerenciar_promocoes.php");
    exit();
}

// Processar exclusão
if (isset($_GET['excluir'])) {
    $id = $_GET['excluir'];
    $stmt = $mysqli->prepare("DELETE FROM promocoes WHERE id = ?");
    $stmt->bind_param("i", $id);
    
    if ($stmt->execute()) {
        $_SESSION['mensagem_sucesso'] = "Promoção excluída com sucesso!";
    } else {
        $_SESSION['mensagem_erro'] = "Erro ao excluir promoção: " . $mysqli->error;
    }
    
    header("Location: gerenciar_promocoes.php");
    exit();
}

// Obter lista de promoções
$promocoes = $mysqli->query("
    SELECT p.*, pr.nome as produto_nome 
    FROM promocoes p
    JOIN produtos pr ON p.produto_id = pr.id
    ORDER BY p.data_inicio DESC
")->fetch_all(MYSQLI_ASSOC);

// Obter lista de produtos para o dropdown
$produtos = $mysqli->query("SELECT id, nome FROM produtos WHERE ativo = 1 ORDER BY nome")->fetch_all(MYSQLI_ASSOC);

// Obter promoção para edição (se houver ID na URL)
$promocao_edicao = null;
if (isset($_GET['editar'])) {
    $id = $_GET['editar'];
    $stmt = $mysqli->prepare("SELECT * FROM promocoes WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $promocao_edicao = $result->fetch_assoc();
}
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gerenciar Promoções - Sistema Mercearia</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/promocoes.css">
    <link rel="stylesheet" href="css/index.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <?php include 'includes/header_admin.php'; ?>

    <div class="container">
        <h1><i class="fas fa-percentage"></i> Gerenciar Promoções</h1>
        
        <?php if (isset($_SESSION['mensagem_erro'])): ?>
            <div class="alert alert-danger">
                <?php 
                echo htmlspecialchars($_SESSION['mensagem_erro']); 
                unset($_SESSION['mensagem_erro']);
                ?>
            </div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['mensagem_sucesso'])): ?>
            <div class="alert alert-success">
                <?php 
                echo htmlspecialchars($_SESSION['mensagem_sucesso']); 
                unset($_SESSION['mensagem_sucesso']);
                ?>
            </div>
        <?php endif; ?>

        <div class="grid-container">
            <!-- Formulário de Adição/Edição -->
            <div class="card">
             
                <form method="POST" class="form-promocao">
                    <input type="hidden" name="id" value="<?= $promocao_edicao['id'] ?? '' ?>">
                    
                    <div class="form-group">
                        <label for="produto_id">Produto:</label>
                        <select name="produto_id" id="produto_id" required>
                            <option value="">Selecione um produto</option>
                            <?php foreach ($produtos as $produto): ?>
                                <option value="<?= $produto['id'] ?>" 
                                    <?= ($promocao_edicao && $promocao_edicao['produto_id'] == $produto['id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($produto['nome']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="desconto">Desconto (%):</label>
                        <input type="number" name="desconto" id="desconto" min="1" max="100" step="0.01" 
                               value="<?= $promocao_edicao['desconto'] ?? '' ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="data_inicio">Data Início:</label>
                        <input type="date" name="data_inicio" id="data_inicio" 
                               value="<?= $promocao_edicao['data_inicio'] ?? date('Y-m-d') ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="data_fim">Data Fim:</label>
                        <input type="date" name="data_fim" id="data_fim" 
                               value="<?= $promocao_edicao['data_fim'] ?? date('Y-m-d', strtotime('+7 days')) ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="descricao">Descrição (Opcional):</label>
                        <textarea name="descricao" id="descricao"><?= $promocao_edicao['descricao'] ?? '' ?></textarea>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Salvar
                    </button>
                    
                    <?php if ($promocao_edicao): ?>
                        <a href="gerenciar_promocoes.php" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Cancelar
                        </a>
                    <?php endif; ?>
                </form>
            </div>
            
            <!-- Lista de Promoções Ativas -->
            <div class="card">
                <h2>Promoções Ativas</h2>
                
                <div class="table-responsive">
                    <table class="table-promocoes">
                        <thead>
                            <tr>
                                <th>Produto</th>
                                <th>Desconto</th>
                                <th>Período</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($promocoes as $promocao): ?>
                                <tr>
                                    <td><?= htmlspecialchars($promocao['produto_nome']) ?></td>
                                    <td><?= $promocao['desconto'] ?>%</td>
                                    <td>
                                        <?= date('d/m/Y', strtotime($promocao['data_inicio'])) ?> - 
                                        <?= date('d/m/Y', strtotime($promocao['data_fim'])) ?>
                                    </td>
                                    <td class="actions">
                                        <a href="gerenciar_promocoes.php?editar=<?= $promocao['id'] ?>" class="btn btn-xs btn-secondary" title="Editar">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="gerenciar_promocoes.php?excluir=<?= $promocao['id'] ?>" class="btn btn-xs btn-danger" title="Excluir" onclick="return confirm('Tem certeza que deseja excluir esta promoção?')">
                                            <i class="fas fa-trash-alt"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            
                            <?php if (empty($promocoes)): ?>
                                <tr>
                                    <td colspan="4" class="text-center">Nenhuma promoção cadastrada</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <?php include 'includes/footer.php'; ?>
    
    <script>
        // Validação básica do formulário
        document.querySelector('.form-promocao').addEventListener('submit', function(e) {
            const dataInicio = new Date(document.getElementById('data_inicio').value);
            const dataFim = new Date(document.getElementById('data_fim').value);
            
            if (dataFim < dataInicio) {
                alert('A data final não pode ser anterior à data de início!');
                e.preventDefault();
            }
        });
    </script>
</body>
</html>