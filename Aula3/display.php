<?php
require_once 'db.php';

// Consulta direta para exibição simples (sem AJAX)
$query = "SELECT 
            id, nome, descricao, tipo_quantidade, quantidade_estoque, 
            preco_venda, unidade_medida, imagem, data_validade
          FROM produtos 
          WHERE ativo = 1 
          ORDER BY nome ASC
          LIMIT 20";

$result = $mysqli->query($query);
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Display de Produtos</title>
    <link rel="stylesheet" href="css/index02a.css">
</head>
<body>
    <div class="container">
        <header>
            <h1>Produtos em Destaque</h1>
        </header>
        
        <main>
            <div class="grid-container">
                <?php while ($row = $result->fetch_assoc()): ?>
                    <div class="grid-item">
                        <?php if (!empty($row['imagem'])): ?>
                            <img src="uploads/<?= htmlspecialchars($row['imagem']) ?>" alt="<?= htmlspecialchars($row['nome']) ?>">
                        <?php else: ?>
                            <div class="no-image">Sem imagem</div>
                        <?php endif; ?>
                        <h3><?= htmlspecialchars($row['nome']) ?></h3>
                        <div class="price"><?= number_format($row['preco_venda'], 2, ',', '.') ?> MT</div>
                        <div class="stock">Estoque: <?= $row['quantidade_estoque'] ?> <?= $row['unidade_medida'] ?></div>
                    </div>
                <?php endwhile; ?>
            </div>
        </main>
        
        <footer>
            <div class="clock" id="clock"></div>
            <div class="date" id="date"></div>
        </footer>
    </div>
    
    <script src="js/index02a.js"></script>
</body>
</html>
<?php
$result->free();
$mysqli->close();
?>