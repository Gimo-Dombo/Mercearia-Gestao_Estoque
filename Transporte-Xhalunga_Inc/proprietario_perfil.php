<?php
include('database.php');
session_start();

// Verificar se o usuário é proprietário e está logado
if (!isset($_SESSION['usuario_id']) || $_SESSION['tipo_usuario'] !== 'proprietario') {
    header('Location: login.php');
    exit();
}

// Buscar informações do usuário logado
$usuario_id = $_SESSION['usuario_id'];
$sql_usuario = "SELECT * FROM usuarios WHERE id = '$usuario_id'";
$result_usuario = $conn->query($sql_usuario);

if ($result_usuario->num_rows > 0) {
    $dados_usuario = $result_usuario->fetch_assoc();
} else {
    echo "Erro: Usuário não encontrado.";
    exit();
}

// Processar alteração de dados
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['alterar_dados'])) {
    $nome = $conn->real_escape_string($_POST['nome']);
    $genero = $conn->real_escape_string($_POST['genero']);
    $provincia = $conn->real_escape_string($_POST['provincia']);
    $cidade = $conn->real_escape_string($_POST['cidade']);
    $email = $conn->real_escape_string($_POST['email']);

    $sql_update = "UPDATE usuarios SET nome = '$nome', genero = '$genero', provincia = '$provincia', cidade = '$cidade', email = '$email' WHERE id = '$usuario_id'";
    if ($conn->query($sql_update)) {
        echo "Dados alterados com sucesso!";
        header('Refresh: 2'); // Atualizar página
    } else {
        echo "Erro ao alterar dados: " . $conn->error;
    }
}

// Processar alteração de foto do perfil
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['alterar_foto'])) {
    if (isset($_FILES['foto_perfil']) && $_FILES['foto_perfil']['error'] === UPLOAD_ERR_OK) {
        $foto = $_FILES['foto_perfil'];
        $extensao = pathinfo($foto['name'], PATHINFO_EXTENSION);
        $nome_arquivo = "perfil_$usuario_id." . $extensao;
        $caminho_arquivo = "uploads/" . $nome_arquivo;

        if (move_uploaded_file($foto['tmp_name'], $caminho_arquivo)) {
            $sql_update_foto = "UPDATE usuarios SET foto_perfil = '$caminho_arquivo' WHERE id = '$usuario_id'";
            if ($conn->query($sql_update_foto)) {
                echo "Foto do perfil atualizada com sucesso!";
                header('Refresh: 2'); // Atualizar página
            } else {
                echo "Erro ao atualizar foto do perfil: " . $conn->error;
            }
        } else {
            echo "Erro ao fazer upload da foto.";
        }
    } else {
        echo "Nenhuma foto foi selecionada ou ocorreu um erro no upload.";
    }
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Perfil do Proprietário</title>
    <link rel="stylesheet" href="estilo126.css">
</head>
<body>
<header>
    <h1>Perfil do Proprietário</h1>
</header>
<main>
    <section id="perfil-proprietario">
        <h2>Informações do Proprietário</h2>
        <!-- Exibir foto do perfil -->
        <div class="foto-perfil">
            <img src="<?php echo $dados_usuario['foto_perfil'] ? htmlspecialchars($dados_usuario['foto_perfil']) : 'al-elmes-Ri7fRm0PRCc-unsplash.jpg'; ?>" border-radius="50px" width="80px" heigth="80px" alt="Foto do Perfil">
        </div>

        <!-- Formulário para alterar foto do perfil -->
        <form method="POST" enctype="multipart/form-data">
            <label for="foto_perfil">Alterar Foto do Perfil:</label>
            <input type="file" id="foto_perfil" name="foto_perfil" accept="image/*">
            <button type="submit" name="alterar_foto">Alterar Foto</button>
        </form>

        <!-- Exibir informações do usuário -->
        <form method="POST">
            <label for="nome">Nome Completo:</label>
            <input type="text" id="nome" name="nome" value="<?php echo htmlspecialchars($dados_usuario['nome']); ?>">

            <label for="genero">Gênero:</label>
            <input type="text" id="genero" name="genero" value="<?php echo htmlspecialchars($dados_usuario['genero']); ?>">

            <label for="provincia">Província:</label>
            <input type="text" id="provincia" name="provincia" value="<?php echo htmlspecialchars($dados_usuario['provincia']); ?>">

            <label for="cidade">Cidade:</label>
            <input type="text" id="cidade" name="cidade" value="<?php echo htmlspecialchars($dados_usuario['cidade']); ?>">

            <label for="email">Email:</label>
            <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($dados_usuario['email']); ?>">

            <button type="submit" name="alterar_dados">Alterar Dados</button>
        </form>
    </section>
</main>
</body>
</html>
