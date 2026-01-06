<?php
include 'database.php';
session_start();

 if ($_SESSION['tipo_usuario'] !== 'admin') {
    header('Location: login.php');
    exit();
}
     

// Obter todos os pagamentos
$sqlPagamentos = "SELECT p.*, u.nome FROM pagamentos p 
                  JOIN usuarios u ON p.usuario_id = u.id 
                  ORDER BY p.data_pagamento DESC";
$pagamentosResult = mysqli_query($conn, $sqlPagamentos);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pagamentos Registrados</title>
</head>
<body>
    <div class="container mt-5">
        <h1>Pagamentos Registrados</h1>

        <table class="table table-bordered">
            <thead>
                <tr>
                    <th>Motorista/Cobrador</th>
                    <th>Valor</th>
                    <th>Data do Pagamento</th>
                    <th>Método de Pagamento</th>
                    <th>Status</th>
                    <th>Ação</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($pagamento = mysqli_fetch_assoc($pagamentosResult)): ?>
                    <tr>
                        <td><?= $pagamento['nome']; ?></td>
                        <td>MZN <?= number_format($pagamento['valor'], 2, ',', '.'); ?></td>
                        <td><?= $pagamento['data_pagamento']; ?></td>
                        <td><?= $pagamento['metodo_pagamento']; ?></td>
                        <td><?= $pagamento['status_pagamento']; ?></td>
                        <td>
                            <a href="confirmar_pagamento.php?id=<?= $pagamento['id']; ?>" class="btn btn-success btn-sm">Confirmar Pagamento</a>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</body>
</html>