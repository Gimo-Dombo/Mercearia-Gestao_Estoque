<?php
// Inicie a sessão no início do arquivo
session_start();

include '../../Conexao-e-Acesso-Seguranca/conexao.php';
//require __DIR__ . '/../../../../acesso.php';
//require __DIR__ . '/../../../../funcoes_logs.php';

// Verificar permissões
// verificar_acesso(['administrador', 'gerente']);

// Verificar se o ID do item foi fornecido
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: admin_cardapio.php?erro=Item não especificado');
    exit();
}

$item_id = (int)$_GET['id'];

// Obter dados do item atual
$stmt = $mysqli->prepare("SELECT * FROM itens_cardapio WHERE id = ?");
$stmt->bind_param('i', $item_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header('Location: admin_cardapio.php?erro=Item não encontrado');
    exit();
}

$item = $result->fetch_assoc();

// Processar formulário de edição
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = $mysqli->real_escape_string($_POST['nome']);
    $descricao = $mysqli->real_escape_string($_POST['descricao']);
    $categoria = $mysqli->real_escape_string($_POST['categoria']);
    $preco = (float)$_POST['preco'];
    $ativo = isset($_POST['ativo']) ? 1 : 0;
    $tempo_preparo = (int)$_POST['tempo_preparo'];
    
    // Atualizar item no banco de dados
    $stmt = $mysqli->prepare("UPDATE itens_cardapio SET nome=?, descricao=?, categoria=?, preco=?, ativo=?, tempo_preparo_estimado=? WHERE id=?");
    $stmt->bind_param('sssdiii', $nome, $descricao, $categoria, $preco, $ativo, $tempo_preparo, $item_id);
    
    if ($stmt->execute()) {
        // Registrar a ação no log
        if (isset($_SESSION['usuario_id'])) {
            registrar_log($_SESSION['usuario_id'], "Item do cardápio atualizado: $nome (ID: $item_id)");
        }
        
        header('Location: admin_cardapio.php?sucesso=Item atualizado com sucesso');
        exit();
    } else {
        $erro = "Erro ao atualizar item: " . $mysqli->error;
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

?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Item do Cardápio</title>
    <link rel="stylesheet" href="../../../CSS/plus2.css">
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body>

<div class="admin-container">
    <h2>Editar Item do Cardápio</h2>
    
    <?php if (isset($erro)): ?>
    <div class="mensagem erro">
        <i class="lucide lucide-alert-circle"></i>
        <?= htmlspecialchars($erro) ?>
    </div>
    <?php endif; ?>
    
    <div class="grid-admin">
        <!-- Formulário de Edição -->
        <section class="card">
            <h3>Editar "<?= htmlspecialchars($item['nome']) ?>"</h3>
            <form method="POST" class="form-cardapio">
                <div class="form-group">
                    <label for="nome">Nome:</label>
                    <input type="text" id="nome" name="nome" value="<?= htmlspecialchars($item['nome']) ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="descricao">Descrição:</label>
                    <textarea id="descricao" name="descricao"><?= htmlspecialchars($item['descricao']) ?></textarea>
                </div>
                
                <div class="form-group">
                    <label for="categoria">Categoria:</label>
                    <select id="categoria" name="categoria" required>
                        <option value="">Selecione...</option>
                        <option value="entrada" <?= $item['categoria'] === 'entrada' ? 'selected' : '' ?>>Entrada</option>
                        <option value="principal" <?= $item['categoria'] === 'principal' ? 'selected' : '' ?>>Prato Principal</option>
                        <option value="sobremesa" <?= $item['categoria'] === 'sobremesa' ? 'selected' : '' ?>>Sobremesa</option>
                        <option value="bebida" <?= $item['categoria'] === 'bebida' ? 'selected' : '' ?>>Bebida</option>
                        <option value="lanche" <?= $item['categoria'] === 'lanche' ? 'selected' : '' ?>>Lanche</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="preco">Preço (MZN):</label>
                    <input type="number" id="preco" name="preco" step="0.01" min="0" value="<?= $item['preco'] ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="tempo_preparo">Tempo de Preparo (min):</label>
                    <input type="number" id="tempo_preparo" name="tempo_preparo" min="1" value="<?= $item['tempo_preparo_estimado'] ?>" required>
                </div>
                
                <div class="form-group-check">
                    <input type="checkbox" id="ativo" name="ativo" <?= $item['ativo'] ? 'checked' : '' ?>>
                    <label for="ativo">Item ativo no cardápio</label>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn-salvar">
                        <i class="lucide lucide-save"></i> Salvar Alterações
                    </button>
                    <a href="admin_cardapio.php" class="btn-cancelar">
                        <i class="lucide lucide-x"></i> Cancelar
                    </a>
                </div>
            </form>
        </section>
        
        <!-- Visualização do Item -->
        <section class="card">
            <h3>Pré-visualização</h3>
            <div class="item-preview">
                <h4 class="preview-nome"><?= htmlspecialchars($item['nome']) ?></h4>
                <p class="preview-categoria"><?= ucfirst($item['categoria']) ?></p>
                <p class="preview-descricao"><?= htmlspecialchars($item['descricao']) ?></p>
                <div class="preview-footer">
                    <span class="preview-preco">MZN <?= number_format($item['preco'], 2, ',', '.') ?></span>
                    <span class="preview-tempo">⏱️ <?= $item['tempo_preparo_estimado'] ?> min</span>
                    <span class="preview-status <?= $item['ativo'] ? 'ativo' : 'inativo' ?>">
                        <?= $item['ativo'] ? 'Ativo' : 'Inativo' ?>
                    </span>
                </div>
            </div>
            
            <div class="preview-actions">
                <a href="?id=<?= $item_id ?>&restaurar=1" class="btn-restaurar" onclick="return confirm('Restaurar valores originais?')">
                    <i class="lucide lucide-rotate-ccw"></i> Restaurar Original
                </a>
            </div>
        </section>
    </div>
</div>

<script>
// Atualização em tempo real da pré-visualização
document.addEventListener('DOMContentLoaded', function() {
    const form = document.querySelector('.form-cardapio');
    const preview = {
        nome: document.querySelector('.preview-nome'),
        descricao: document.querySelector('.preview-descricao'),
        categoria: document.querySelector('.preview-categoria'),
        preco: document.querySelector('.preview-preco'),
        tempo: document.querySelector('.preview-tempo'),
        status: document.querySelector('.preview-status')
    };
    
    // Atualizar pré-visualização quando os campos mudam
    form.addEventListener('input', function(e) {
        switch(e.target.name) {
            case 'nome':
                preview.nome.textContent = e.target.value;
                break;
            case 'descricao':
                preview.descricao.textContent = e.target.value;
                break;
            case 'categoria':
                preview.categoria.textContent = e.target.options[e.target.selectedIndex].text;
                break;
            case 'preco':
                preview.preco.textContent = 'R$ ' + parseFloat(e.target.value || 0).toFixed(2).replace('.', ',');
                break;
            case 'tempo_preparo':
                preview.tempo.textContent = '⏱️ ' + (e.target.value || 0) + ' min';
                break;
            case 'ativo':
                const isAtivo = e.target.checked;
                preview.status.textContent = isAtivo ? 'Ativo' : 'Inativo';
                preview.status.classList.toggle('ativo', isAtivo);
                preview.status.classList.toggle('inativo', !isAtivo);
                break;
        }
    });
});
</script>

</body>
</html>