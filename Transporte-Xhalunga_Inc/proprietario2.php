<?php

include ('database.php');
// Iniciar sessão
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

// Buscar quantidade de viaturas cadastradas pelo proprietário
$sql_viaturas = "SELECT COUNT(*) AS total FROM viaturas WHERE proprietario_id = '$usuario_id'";
$result_viaturas = $conn->query($sql_viaturas);

if ($result_viaturas->num_rows > 0) {
    $total_viaturas = $result_viaturas->fetch_assoc()['total'];
} else {
    $total_viaturas = 0;
}

// Processar formulário de cadastro de viatura
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $modelo = $conn->real_escape_string($_POST['modelo']);
    $matricula = $conn->real_escape_string($_POST['matricula']);
    $cor = $conn->real_escape_string($_POST['cor']);
    $ano_fabrico = (int)$_POST['ano_fabrico'];
    $tipo_veiculo = $conn->real_escape_string($_POST['tipo_veiculo']);
    $cor_faixa = $conn->real_escape_string($_POST['cor_faixa']);
    $rota_partida = $conn->real_escape_string($_POST['rota_partida']);
    $rota_destino = $conn->real_escape_string($_POST['rota_destino']);
    $pontos_atuacao = $conn->real_escape_string($_POST['pontos_atuacao']);

    // Inserir nova viatura no banco de dados
    $sql_inserir_viatura = "
        INSERT INTO viaturas (proprietario_id, modelo, matricula, cor, ano_fabrico, tipo_veiculo, cor_faixa, rota_partida, rota_destino, pontos_atuacao) 
        VALUES ('$usuario_id', '$modelo', '$matricula', '$cor', '$ano_fabrico', '$tipo_veiculo', '$cor_faixa', '$rota_partida', '$rota_destino', '$pontos_atuacao')
    ";

    if ($conn->query($sql_inserir_viatura)) {
        echo "Viatura cadastrada com sucesso!";
        header('Location: cadastro_proprietario2.php'); // Redirecionar para a mesma página ou uma de confirmação
        exit();
    } else {
        echo "Erro ao cadastrar viatura: " . $conn->error;
    }
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Finalizar Cadastro do Proprietário</title>
    <link rel="stylesheet" href="estilo19911a.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>
<body>
<header>
    <h1>Finalizar Cadastro do Proprietário</h1>
</header>
<main>
    <section id="cadastro-proprietario">
        <h2>Informações do Proprietário</h2>
        <form id="form-cadastro-proprietario" method="POST" action="">
            <!-- Exibir dados do usuário -->
            <label for="nome">Nome Completo:</label>
            <input type="text" id="nome" name="nome" value="<?php echo htmlspecialchars($dados_usuario['nome']); ?>" readonly>

            <label for="genero">Gênero:</label>
            <input type="text" id="genero" name="genero" value="<?php echo htmlspecialchars($dados_usuario['genero']); ?>" readonly>

            <label for="provincia">Província:</label>
            <input type="text" id="provincia" name="provincia" value="<?php echo htmlspecialchars($dados_usuario['provincia']); ?>" readonly>

            <label for="cidade">Cidade:</label>
            <input type="text" id="cidade" name="cidade" value="<?php echo htmlspecialchars($dados_usuario['cidade']); ?>" readonly>

            <label for="nome_utilizador">Nome de Usuário:</label>
            <input type="text" id="nome_utilizador" name="nome_utilizador" value="<?php echo htmlspecialchars($dados_usuario['nome_utilizador']); ?>" readonly>

            <label for="email">Email:</label>
            <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($dados_usuario['email']); ?>" readonly>

            <h3>Cadastro de Viatura</h3>
            <p>Viaturas já cadastradas: <?php echo $total_viaturas; ?></p>

            <!-- Campos para cadastrar nova viatura -->
            <label for="modelo">Modelo:</label>
            <input type="text" id="modelo" name="modelo" required>

            <label for="matricula">Matrícula:</label>
            <input type="text" id="matricula" name="matricula" required>

            <label for="cor">Cor:</label>
            <input type="text" id="cor" name="cor" required>

            <label for="ano_fabrico">Ano de Fabrico:</label>
            <input type="number" id="ano_fabrico" name="ano_fabrico" required>

            <label for="tipo_veiculo">Tipo de Veículo:</label>
            <select id="tipo_veiculo" name="tipo_veiculo" required>
                <option value="Coaster">Coaster</option>
                <option value="Mini-bus">Mini-bus</option>
                <option value="Machibombo">Machibombo</option>
                <option value="Txopela">Txopela</option>
                <option value="Ligeiro-6">Ligeiro-6</option>
                <option value="Ligeiro-12">Ligeiro-12</option>
                <option value="Outros">Outros</option>
            </select>

            <label for="cor_faixa">Cor da Faixa:</label>
            <input type="text" id="cor_faixa" name="cor_faixa" required>

            <label for="rota_partida">Rota de Partida:</label>
            <select id="rota_partida" name="rota_partida" required>
                <option value="Zimpeto">Zimpeto</option>
                <option value="Museu">Museu</option>
                <option value="Baixa">Baixa</option>
            </select>

            <label for="rota_destino">Rota de Destino:</label>
            <select id="rota_destino" name="rota_destino" required>
                <option value="P. Combatentes">P. Combatentes</option>
                <option value="Albasine">Albasine</option>
                <option value="Marracuene">Marracuene</option>
            </select>

            <label for="pontos_atuacao">Pontos de Atuação:</label>
            <select id="pontos_atuacao" name="pontos_atuacao" required>
                <option value="Maputo Cidade">Maputo Cidade</option>
                <option value="Maputo Província">Maputo Província</option>
                <option value="Inhambane">Inhambane</option>
                <option value="Outra Cidade">Outra Cidade</option>
            </select>

            <button type="submit">Cadastrar Viatura</button>
        </form>
    </section>
</main>
</body>
</html>
