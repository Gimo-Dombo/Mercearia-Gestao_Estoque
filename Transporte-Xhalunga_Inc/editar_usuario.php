<?php
include('database.php');

// Verificando se o ID do usuário foi passado na URL
if (isset($_GET['id'])) {
    $usuarioId = $_GET['id'];

    // Recupera os dados do usuário
    $sqlUsuario = "SELECT * FROM usuarios WHERE id = '$usuarioId'";
    $usuarioResult = mysqli_query($conn, $sqlUsuario);

    if (mysqli_num_rows($usuarioResult) == 1) {
        $usuario = mysqli_fetch_assoc($usuarioResult);
    } else {
        die("Usuário não encontrado!");
    }

    // Atualizando dados do usuário
    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        $nome = mysqli_real_escape_string($conn, $_POST['nome']);
        $email = mysqli_real_escape_string($conn, $_POST['email']);
        $tipo_usuario = mysqli_real_escape_string($conn, $_POST['tipo_usuario']);

        // Atualiza o usuário na base de dados
        $updateQuery = "UPDATE usuarios SET nome = '$nome', email = '$email', tipo_usuario = '$tipo_usuario' WHERE id = '$usuarioId'";

        if (mysqli_query($conn, $updateQuery)) {
            echo "Usuário atualizado com sucesso!";
            header('Location: adminDashboard_usuarios.php'); // Redireciona para a página principal após atualização
            exit;
        } else {
            echo "Erro ao atualizar o usuário: " . mysqli_error($conn);
        }
    }
} else {
    die("ID do usuário não especificado!");
}
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Usuário</title>
    <link rel="stylesheet" href="estilo12991.css">
</head>
<body>
    <div class="container mt-5">
        <h1>Editar Usuário</h1>
        <form action="editar_usuario.php?id=<?= $usuario['id']; ?>" method="POST">
            <div>
                <label for="nome">Nome:</label>
                <input type="text" name="nome" id="nome" value="<?= $usuario['nome']; ?>" required>
            </div>
            <div>
                <label for="email">Email:</label>
                <input type="email" name="email" id="email" value="<?= $usuario['email']; ?>" required>
            </div>
            <div>
                <label for="tipo_usuario">Tipo de Usuário:</label>
                <select name="tipo_usuario" id="tipo_usuario" required>
                    <option value="admin" <?= $usuario['tipo_usuario'] == 'admin' ? 'selected' : ''; ?>>Administrador</option>
                    <option value="motorista" <?= $usuario['tipo_usuario'] == 'motorista' ? 'selected' : ''; ?>>Motorista</option>
                    <option value="cobrador" <?= $usuario['tipo_usuario'] == 'cobrador' ? 'selected' : ''; ?>>Cobrador</option>
                    <option value="proprietario" <?= $usuario['tipo_usuario'] == 'proprietario' ? 'selected' : ''; ?>> Proprietario </option>
                    <option value="passageiros" <?= $usuario['tipo_usuario'] == 'passageiros' ? 'selected' : ''; ?>>Outros</option>
                </select>
            </div>
            <button type="submit">Atualizar Usuário</button>
        </form>
    </div>
</body>
</html>
