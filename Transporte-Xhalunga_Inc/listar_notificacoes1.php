<?php
include 'database.php';
session_start();

// Usuário logado (substituir pelo ID correto do usuário na sessão)
$usuarioId = $_SESSION['usuario_id'] ?? 1; // Exemplo: usuário 1

// Listar notificações do usuário
$sql = "SELECT id, mensagem, status, data_envio FROM notificacoes WHERE usuario_id = $usuarioId ORDER BY data_envio DESC";
$result = mysqli_query($conn, $sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="estilo129911.css">
    <title>Minhas Notificações</title>
</head>
<body>
    <div class="container mt-5">
        <h1>Minhas Notificações</h1>
        <table border="1" cellpadding="10" cellspacing="0">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Mensagem</th>
                    <th>Status</th>
                    <th>Data de Envio</th>
                    <th>Ação</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = mysqli_fetch_assoc($result)): ?>
                <tr>
                    <td><?= $row['id']; ?></td>
                    <td><?= $row['mensagem']; ?></td>
                    <td><?= $row['status']; ?></td>
                    <td><?= $row['data_envio']; ?></td>
                    <td>
                        <?php if ($row['status'] === 'pendente'): ?>
                        <a href="marcar_lida.php?id=<?= $row['id']; ?>">Marcar como lida</a>
                        <?php else: ?>
                        Lida
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</body>
</html>
