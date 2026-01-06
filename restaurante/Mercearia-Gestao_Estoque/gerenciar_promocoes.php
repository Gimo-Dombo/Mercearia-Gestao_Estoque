<?php
/* ==============================================
   INICIALIZAÇÃO E CONFIGURAÇÕES
   ============================================== */
session_start();
require 'db.php';
require 'auth.php';

// Verificação de permissão
if ($_SESSION['nivel_acesso'] !== 'admin') {
    header("Location: acesso_negado.php");
    exit();
}

/* ==============================================
   CONSTANTES E CONFIGURAÇÕES
   ============================================== */
const DEFAULT_PROMO_DAYS = 7; // Dias padrão para promoção

/* ==============================================
   FUNÇÕES AUXILIARES
   ============================================== */
/**
 * Valida os dados do formulário de promoção
 */
function validarDadosPromocao($dados) {
    $erros = [];
    
    if (empty($dados['produto_id'])) {
        $erros[] = "Selecione um produto";
    }
    
    if (!is_numeric($dados['desconto'])) {
        $erros[] = "Desconto inválido";
    }
    
    if (strtotime($dados['data_fim']) < strtotime($dados['data_inicio'])) {
        $erros[] = "Data final não pode ser anterior à data de início";
    }
    
    return $erros;
}

/* ==============================================
   LÓGICA PRINCIPAL - PROCESSAMENTO DE FORMULÁRIOS
   ============================================== */
// Processar formulário de adição/edição
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $dados = [
            'id' => $_POST['id'] ?? null,
            'produto_id' => $_POST['produto_id'],
            'desconto' => $_POST['desconto'],
            'data_inicio' => $_POST['data_inicio'],
            'data_fim' => $_POST['data_fim'],
            'descricao' => $_POST['descricao'] ?? ''
        ];
        
        // Validação
        $erros = validarDadosPromocao($dados);
        
        if (count($erros)) {
            throw new Exception(implode("<br>", $erros));
        }
        
        // Preparar query
        if (empty($dados['id'])) {
            $stmt = $mysqli->prepare("INSERT INTO promocoes (produto_id, desconto, data_inicio, data_fim, descricao) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("idsss", $dados['produto_id'], $dados['desconto'], $dados['data_inicio'], $dados['data_fim'], $dados['descricao']);
        } else {
            $stmt = $mysqli->prepare("UPDATE promocoes SET produto_id = ?, desconto = ?, data_inicio = ?, data_fim = ?, descricao = ? WHERE id = ?");
            $stmt->bind_param("idsssi", $dados['produto_id'], $dados['desconto'], $dados['data_inicio'], $dados['data_fim'], $dados['descricao'], $dados['id']);
        }
        
        // Executar
        if (!$stmt->execute()) {
            throw new Exception("Erro ao salvar promoção: " . $mysqli->error);
        }
        
        $_SESSION['mensagem_sucesso'] = "Promoção salva com sucesso!";
        header("Location: gerenciar_promocoes.php");
        exit();
        
    } catch (Exception $e) {
        $_SESSION['mensagem_erro'] = $e->getMessage();
    }
}

// Processar exclusão
if (isset($_GET['excluir'])) {
    try {
        $id = (int)$_GET['excluir'];
        
        $stmt = $mysqli->prepare("DELETE FROM promocoes WHERE id = ?");
        $stmt->bind_param("i", $id);
        
        if (!$stmt->execute()) {
            throw new Exception("Erro ao excluir promoção: " . $mysqli->error);
        }
        
        $_SESSION['mensagem_sucesso'] = "Promoção excluída com sucesso!";
        header("Location: gerenciar_promocoes.php");
        exit();
        
    } catch (Exception $e) {
        $_SESSION['mensagem_erro'] = $e->getMessage();
    }
}

/* ==============================================
   PREPARAÇÃO DE DADOS PARA A VIEW
   ============================================== */
// Obter promoção para edição
$promocao_edicao = null;
if (isset($_GET['editar'])) {
    try {
        $id = (int)$_GET['editar'];
        $stmt = $mysqli->prepare("SELECT * FROM promocoes WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $promocao_edicao = $result->fetch_assoc();
        
        if (!$promocao_edicao) {
            throw new Exception("Promoção não encontrada");
        }
        
    } catch (Exception $e) {
        $_SESSION['mensagem_erro'] = $e->getMessage();
    }
}

// Obter lista de promoções
try {
    $promocoes = $mysqli->query("
        SELECT p.*, pr.nome as produto_nome 
        FROM promocoes p
        JOIN produtos pr ON p.produto_id = pr.id
        ORDER BY p.data_inicio DESC
    ")->fetch_all(MYSQLI_ASSOC);
} catch (Exception $e) {
    $promocoes = [];
    $_SESSION['mensagem_erro'] = "Erro ao carregar promoções: " . $e->getMessage();
}

// Obter lista de produtos
try {
    $produtos = $mysqli->query("SELECT id, nome FROM produtos WHERE ativo = 1 ORDER BY nome")->fetch_all(MYSQLI_ASSOC);
} catch (Exception $e) {
    $produtos = [];
    $_SESSION['mensagem_erro'] = "Erro ao carregar produtos: " . $e->getMessage();
}

// Valores padrão para formulário
$valores_padrao = [
    'data_inicio' => date('Y-m-d'),
    'data_fim' => date('Y-m-d', strtotime('+' . DEFAULT_PROMO_DAYS . ' days')),
    'desconto' => '',
    'descricao' => ''
];

/* ==============================================
   VIEW - APRESENTAÇÃO DOS DADOS
   ============================================== */
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gerenciar Promoções - Sistema Mercearia</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/promocoes1.css">
    <link rel="stylesheet" href="css/index.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <?php include 'includes/header_admin1.php'; ?>

    <div class="container">
        <header class="page-header">
            <i class="fas fa-percentage"></i>
            <h1>Gerenciar Promoções</h1>
        </header>
        
        <?php if (isset($_SESSION['mensagem_erro'])): ?>
            <div class="alert alert-danger">
                <?= htmlspecialchars($_SESSION['mensagem_erro']); ?>
                <?php unset($_SESSION['mensagem_erro']); ?>
            </div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['mensagem_sucesso'])): ?>
            <div class="alert alert-success">
                <?= htmlspecialchars($_SESSION['mensagem_sucesso']); ?>
                <?php unset($_SESSION['mensagem_sucesso']); ?>
            </div>
        <?php endif; ?>

        <div class="grid-container">
            <!-- Formulário de Adição/Edição -->
            <section class="card">
                <h2><?= $promocao_edicao ? 'Editar' : 'Adicionar' ?> Promoção</h2>
                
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
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="desconto">Desconto (%):</label>
                            <input type="number" name="desconto" id="desconto" min="1" max="100" step="0.01" 
                                   value="<?= $promocao_edicao['desconto'] ?? $valores_padrao['desconto'] ?>" required>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="data_inicio">Data Início:</label>
                            <input type="date" name="data_inicio" id="data_inicio" 
                                   value="<?= $promocao_edicao['data_inicio'] ?? $valores_padrao['data_inicio'] ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="data_fim">Data Fim:</label>
                            <input type="date" name="data_fim" id="data_fim" 
                                   value="<?= $promocao_edicao['data_fim'] ?? $valores_padrao['data_fim'] ?>" required>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="descricao">Descrição (Opcional):</label>
                        <textarea name="descricao" id="descricao"><?= $promocao_edicao['descricao'] ?? $valores_padrao['descricao'] ?></textarea>
                    </div>
                    
                    <div class="action-group">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Salvar
                        </button>
                        
                        <?php if ($promocao_edicao): ?>
                            <a href="gerenciar_promocoes.php" class="btn btn-secondary">
                                <i class="fas fa-times"></i> Cancelar
                            </a>
                        <?php endif; ?>
                    </div>
                </form>
            </section>
            
            <!-- Lista de Promoções -->
            <section class="card">
                <h2>Promoções Ativas</h2>
                
                <?php if (empty($promocoes)): ?>
                    <p class="text-muted">Nenhuma promoção cadastrada</p>
                <?php else: ?>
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
                                    <tr class="<?= strtotime($promocao['data_fim']) >= time() ? 'active-promo' : '' ?>">
                                        <td><?= htmlspecialchars($promocao['produto_nome']) ?></td>
                                        <td><?= $promocao['desconto'] ?>%</td>
                                        <td>
                                            <?= date('d/m/Y', strtotime($promocao['data_inicio'])) ?> - 
                                            <?= date('d/m/Y', strtotime($promocao['data_fim'])) ?>
                                        </td>
                                        <td class="actions">
                                            <a href="gerenciar_promocoes.php?editar=<?= $promocao['id'] ?>" 
                                               class="btn btn-xs btn-secondary action-icon" 
                                               title="Editar">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="gerenciar_promocoes.php?excluir=<?= $promocao['id'] ?>" 
                                               class="btn btn-xs btn-danger action-icon" 
                                               title="Excluir" 
                                               onclick="return confirm('Tem certeza que deseja excluir esta promoção?')">
                                                <i class="fas fa-trash-alt"></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </section>
        </div>
    </div>
    
    <?php include 'includes/footer.php'; ?>
    
    <script>
        // Validação do formulário no cliente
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