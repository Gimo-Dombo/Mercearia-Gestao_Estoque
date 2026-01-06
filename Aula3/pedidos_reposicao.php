<?php
session_start();
require 'db.php';
require 'auth.php';

// Verificar se é gerente
if ($_SESSION['nivel_acesso'] !== 'gerente') {
    header("Location: acesso_negado.php");
    exit();
}

// Obter produtos com estoque baixo
$produtos = $mysqli->query("
    SELECT p.*, c.nome as categoria
    FROM produtos p
    LEFT JOIN categorias c ON p.categoria_id = c.id
    WHERE p.quantidade_estoque < p.estoque_minimo AND p.ativo = 1
    ORDER BY p.quantidade_estoque ASC
")->fetch_all(MYSQLI_ASSOC);

// Processar pedido de reposição
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['enviar_pedido'])) {
    $observacoes = $mysqli->real_escape_string($_POST['observacoes']);
    $produtos_pedido = $_POST['produtos'] ?? [];
    
    // Criar pedido
    $mysqli->query("
        INSERT INTO pedidos_reposicao (gerente_id, observacoes, status)
        VALUES ({$_SESSION['usuario_id']}, '$observacoes', 'pendente')
    ");
    
    $pedido_id = $mysqli->insert_id;
    
    // Adicionar itens ao pedido
    foreach ($produtos_pedido as $produto_id => $quantidade) {
        $produto_id = (int)$produto_id;
        $quantidade = (int)$quantidade;
        
        if ($quantidade > 0) {
            $mysqli->query("
                INSERT INTO itens_pedido_reposicao (pedido_id, produto_id, quantidade)
                VALUES ($pedido_id, $produto_id, $quantidade)
            ");
        }
    }
    
    header("Location: pedidos_reposicao.php?success=1");
    exit();
}
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pedidos de Reposição</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/dashboard.css">
    <link rel="stylesheet" href="css/index.css">
    <link rel="stylesheet" href="css/mobile.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container">
        <h1><i class="fas fa-truck"></i> Pedidos de Reposição</h1>
        
        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success">Pedido enviado com sucesso!</div>
        <?php endif; ?>
        
        <div class="card">
            <div class="card-body">
                <h2>Novo Pedido de Reposição</h2>
                <form method="POST" id="form-pedido">
                    <div class="table-responsive">
                        <table class="table" id="tabela-produtos">
                            <thead>
                                <tr>
                                    <th>Produto</th>
                                    <th>Categoria</th>
                                    <th>Estoque Atual</th>
                                    <th>Estoque Mínimo</th>
                                    <th>Quantidade para Pedir</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($produtos as $produto): ?>
                                <tr>
                                    <td><?= htmlspecialchars($produto['nome']) ?></td>
                                    <td><?= htmlspecialchars($produto['categoria']) ?></td>
                                    <td class="<?= $produto['quantidade_estoque'] < $produto['estoque_minimo'] ? 'text-danger' : '' ?>">
                                        <?= $produto['quantidade_estoque'] ?>
                                    </td>
                                    <td><?= $produto['estoque_minimo'] ?></td>
                                    <td>
                                        <input type="number" 
                                               name="produtos[<?= $produto['id'] ?>]" 
                                               class="form-control quantidade" 
                                               min="0" 
                                               max="1000"
                                               value="<?= max(0, $produto['estoque_minimo'] - $produto['quantidade_estoque']) ?>">
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <div class="form-group mt-3">
                        <label for="observacoes">Observações</label>
                        <textarea id="observacoes" name="observacoes" class="form-control" rows="3"></textarea>
                    </div>
                    
                    <button type="submit" name="enviar_pedido" class="btn btn-primary mt-3">
                        <i class="fas fa-paper-plane"></i> Enviar Pedido
                    </button>
                </form>
            </div>
        </div>
        
        <div class="card mt-4">
            <div class="card-body">
                <h2>Histórico de Pedidos</h2>
                <div class="table-responsive">
                    <table class="table" id="tabela-pedidos">
                        <thead>
                            <tr>
                                <th>Data</th>
                                <th>Itens</th>
                                <th>Status</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $pedidos = $mysqli->query("
                                SELECT p.*, COUNT(i.id) as itens
                                FROM pedidos_reposicao p
                                LEFT JOIN itens_pedido_reposicao i ON i.pedido_id = p.id
                                WHERE p.gerente_id = {$_SESSION['usuario_id']}
                                GROUP BY p.id
                                ORDER BY p.data_pedido DESC
                                LIMIT 10
                            ")->fetch_all(MYSQLI_ASSOC);
                            
                            foreach ($pedidos as $pedido): ?>
                            <tr>
                                <td><?= date('d/m/Y H:i', strtotime($pedido['data_pedido'])) ?></td>
                                <td><?= $pedido['itens'] ?></td>
                                <td>
                                    <span class="badge badge-<?= 
                                        $pedido['status'] == 'pendente' ? 'warning' : 
                                        ($pedido['status'] == 'aprovado' ? 'success' : 
                                        ($pedido['status'] == 'entregue' ? 'info' : 'danger')) 
                                    ?>">
                                        <?= ucfirst($pedido['status']) ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="#" class="btn btn-sm btn-info btn-detalhes-pedido" data-id="<?= $pedido['id'] ?>">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Modal Detalhes Pedido -->
    <div class="modal fade" id="modalPedido" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Detalhes do Pedido</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body" id="detalhes-pedido">
                    Carregando...
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Fechar</button>
                </div>
            </div>
        </div>
    </div>
    
    <script src="js/script.js"></script>
</body>
</html>