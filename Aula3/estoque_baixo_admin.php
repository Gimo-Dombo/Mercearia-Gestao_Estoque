<?php
session_start();
include 'db.php';

if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit();
}
    

// Consulta produtos com estoque baixo
$query = "SELECT p.*, c.nome as categoria 
          FROM produtos p 
          LEFT JOIN categorias c ON p.categoria_id = c.id 
          WHERE p.quantidade_estoque < p.estoque_minimo 
          AND p.ativo = TRUE 
          ORDER BY p.quantidade_estoque ASC";
$result = $mysqli->query($query);
$produtos = [];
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
    <title>Estoque Baixo - Mercearia Excelência</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/index.css">
    <link rel="stylesheet" href="css/mobile.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <?php include 'includes/header_admin1.php'; ?>
    
    <div class="container">
        <h1>Produtos com Estoque Baixo</h1>
        
        <div class="action-buttons">
            <a href="novo_produto.php" class="btn btn-primary btn-icon">
                <i class="fas fa-plus"></i> Novo Produto
            </a>
            <button id="print-report" class="btn btn-secondary btn-icon">
                <i class="fas fa-print"></i> Imprimir Relatório
            </button>
        </div>
        
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>Código</th>
                        <th>Produto</th>
                        <th>Categoria</th>
                        <th>Estoque Atual</th>
                        <th>Mínimo</th>
                        <th>Diferença</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($produtos)): ?>
                    <tr>
                        <td colspan="7" class="text-center">Nenhum produto com estoque baixo</td>
                    </tr>
                    <?php else: ?>
                        <?php foreach ($produtos as $produto): 
                            $diferenca = $produto['estoque_minimo'] - $produto['quantidade_estoque'];
                        ?>
                        <tr class="<?= $diferenca > 5 ? 'danger-row' : 'warning-row' ?>">
                            <td><?= $produto['codigo_barras'] ?? 'N/A' ?></td>
                            <td><?= $produto['nome'] ?></td>
                            <td><?= $produto['categoria'] ?? 'Sem categoria' ?></td>
                            <td><?= $produto['quantidade_estoque'] ?></td>
                            <td><?= $produto['estoque_minimo'] ?></td>
                            <td><?= $diferenca ?></td>
                            <td>
                                <a href="editar_produto.php?id=<?= $produto['id'] ?>" class="btn btn-sm btn-secondary">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <a href="reabastecer.php?id=<?= $produto['id'] ?>" class="btn btn-sm btn-primary">
                                    <i class="fas fa-cart-plus"></i> Reabastecer
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <?php include 'includes/footer.php'; ?>
    
    <script src="js/script.js"></script>
    <script>
    document.getElementById('print-report').addEventListener('click', function() {
        window.print();
    });
    </script>
</body>
</html>