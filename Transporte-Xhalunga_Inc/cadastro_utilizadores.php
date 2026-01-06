<?php
require_once 'database.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Escapar os dados para evitar SQL Injection
    $tipo_usuario = mysqli_real_escape_string($conn, $_POST['tipo_usuario']);
    $nome = mysqli_real_escape_string($conn, $_POST['nome']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $data_nascimento = mysqli_real_escape_string($conn, $_POST['data_nascimento']);
    $genero = mysqli_real_escape_string($conn, $_POST['genero']);
    $nome_utilizador = mysqli_real_escape_string($conn, $_POST['nome_utilizador']);
    $senha = mysqli_real_escape_string($conn, password_hash($_POST['senha'], PASSWORD_DEFAULT));
    $pais = mysqli_real_escape_string($conn, $_POST['pais']);
    $provincia = mysqli_real_escape_string($conn, $_POST['provincia']);
    $distrito = mysqli_real_escape_string($conn, $_POST['distrito_municipal']);
    $posto_administrativo = mysqli_real_escape_string($conn, $_POST['posto_administrativo']);
    $cidade = mysqli_real_escape_string($conn, $_POST['cidade']);
    $bairro = mysqli_real_escape_string($conn, $_POST['bairro']);
    $tipo_carta = isset($_POST['tipo_carta']) ? mysqli_real_escape_string($conn, $_POST['tipo_carta']) : null;

    $tipo_carta = isset($_POST["tipo_carta"]) ? $_POST["tipo_carta"] : NULL;
    if ($tipo_carta === "") {
    $tipo_carta = NULL;
     }

   /* if (strlen($tipo_carta) > 50) {
        die("Erro: O valor de 'tipo_carta' excede o tamanho máximo permitido.");
    }   */

    // Criar a query SQL
    $sql = "INSERT INTO usuarios (tipo_usuario, nome, email, senha, data_nascimento, genero, nome_utilizador, pais, provincia,distrito_municipal, posto_administrativo, cidade, bairro, tipo_carta) 
            VALUES ('$tipo_usuario', '$nome', '$email', '$senha', '$data_nascimento', '$genero', '$nome_utilizador', '$pais','$provincia', '$distrito', '$posto_administrativo', '$cidade', '$bairro', '$tipo_carta')";

    // Executar a query
    if (mysqli_query($conn, $sql)) {
        // Redirecionar com base no tipo de usuário
        if ($tipo_usuario === 'motorista') {
            header("Location: dashboard_motorista22.php");
        } elseif ($tipo_usuario === 'proprietario') {
            header("Location: dashboard_proprietario.php");
        } elseif ($tipo_usuario === 'cobrador') {
            header("Location: dashboard_cobrador.php");
        } elseif ($tipo_usuario === 'admin') {
            header("Location: dashboard_admin.php");
        }  else {
            header("Location: login.php");
        }
        exit();
    } else {
        echo "Erro ao cadastrar usuário: " . mysqli_error($conn);
    }
}

mysqli_close($conn);
?>
