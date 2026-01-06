<?php
require_once 'database.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Capturando os dados do formulário
    $proprietario_id = mysqli_real_escape_string($conn, $_POST['proprietario_id']);
    $matricula = mysqli_real_escape_string($conn, $_POST['matricula']);
    $modelo = mysqli_real_escape_string($conn, $_POST['modelo']);
    $ano_fabrico = mysqli_real_escape_string($conn, $_POST['ano_fabrico']);
    $cor_veiculo = mysqli_real_escape_string($conn, $_POST['cor_veiculo']);
    $cor_faixa = mysqli_real_escape_string($conn, $_POST['cor_faixa']);
    $rota_partida = mysqli_real_escape_string($conn, $_POST['rota_partida']);
    $rota_destino = mysqli_real_escape_string($conn, $_POST['rota_destino']);
    $capacidade = mysqli_real_escape_string($conn, $_POST['capacidade']);

    // Consulta SQL para inserir os dados
    $sql = "INSERT INTO viaturas 
              (proprietario_id, matricula, modelo, ano_fabrico, cor_veiculo, cor_faixa, rota_partida, rota_destino, capacidade) 
              VALUES ('$proprietario_id', '$matricula', '$modelo', '$ano_fabrico', '$cor_veiculo', '$cor_faixa', '$rota_partida', '$rota_destino', '$capacidade')";

    if (mysqli_query($conn, $sql)) {
        echo "Viatura cadastrada com sucesso!";
    } else {
        echo "Erro: " . mysqli_error($conn);
    }

    $conn->close();
    exit;
}

// Buscar Proprietarios disponíveis
$sqlProprietarios = "SELECT id, nome FROM usuarios WHERE tipo_usuario = 'proprietario'";
$proprietariosResult = mysqli_query($conn, $sqlProprietarios);

// Buscar motoristas e cobradores disponíveis
$sqlUsuarios = "SELECT id, nome FROM usuarios WHERE tipo_usuario = 'motorista' OR tipo_usuario = 'cobrador'";
$usuariosResult = mysqli_query($conn, $sqlUsuarios);

// Verificação de erro na consulta
if (!$usuariosResult) {
    die("Erro ao buscar proprietários: " . mysqli_error($conn));
}

// Buscar rotas disponíveis
$sqlRotas = "SELECT id, ponto_partida, ponto_destino FROM rota";
$rotaResult = mysqli_query($conn, $sqlRotas);

// Verificação de erro na consulta
if (!$rotaResult) {
    die("Erro ao buscar rotas: " . mysqli_error($conn));
}
?>

<!DOCTYPE html>
<html lang="pt">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Cadastro de Viaturas</title>
<link rel="stylesheet" href="estilo12991.css">
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>
<body>
<main>
<section>
<h1>Cadastro de Viaturas</h1>
<form id="form-cadastro-viatura" method="POST" action="cadastro_viaturas.php">

    <div class="form-group">
        <label for="proprietario_id">Motorista ou Cobrador:</label>
        <select name="proprietario_id" class="form-control" required>
            <option value="">Selecione...</option>
            <?php while ($row = mysqli_fetch_assoc($usuariosResult)): ?>
                <option value="<?= $row['id']; ?>"><?= $row['nome']; ?></option>
            <?php endwhile; ?>
        </select>
    </div>
    <div class="form-group">
        <label for="proprietario_id"> Proprietário:</label>
        <select name="proprietario_id" class="form-control" required>
            <option value="">Selecione...</option>
            <?php while ($row = mysqli_fetch_assoc($proprietariosResult)): ?>
                <option value="<?= $row['id']; ?>"><?= $row['nome']; ?></option>
            <?php endwhile; ?>
        </select>
    </div>

    <label for="matricula">Matrícula:</label>
    <input type="text" id="matricula" name="matricula" required>

    <label for="modelo">Modelo:</label>
    <input type="text" id="modelo" name="modelo" required>

    <label for="ano_fabrico">Ano de Fabrico:</label>
    <input type="number" id="ano_fabrico" name="ano_fabrico" required>

    <label for="cor_veiculo">Cor do Veículo:</label>
    <input type="text" id="cor_veiculo" name="cor_veiculo" required>

    <label for="cor_faixa">Cor da Faixa:</label>
    <input type="text" id="cor_faixa" name="cor_faixa">

    <div class="form-group">
        <label for="rota_partida">Rota de Partida:</label>
        <select id="rota_partida" name="rota_partida" class="form-control" required>
            <option value="">Selecione...</option>
            <?php while ($row = mysqli_fetch_assoc($rotaResult)): ?>
                <option value="<?= $row['id']; ?>"><?= $row['ponto_partida']; ?></option>
            <?php endwhile; ?>
        </select>
    </div>

    <div class="form-group">
        <label for="rota_destino">Rota de Destino:</label>
        <select id="rota_destino" name="rota_destino" class="form-control" >
            <option value="">Selecione...</option>
            <?php while ($row = mysqli_fetch_assoc($rotaResult)): ?>
                <option value="<?= $row['id']; ?>"><?= $row['ponto_destino']; ?></option>
            <?php endwhile; ?>
        </select>
    </div>

    <label for="capacidade">Capacidade Máxima:</label>
    <select id="capacidade" name="capacidade" required>
        <option value="22">Mini-bus (22)</option>
        <option value="38">Coaster (38)</option>
        <option value="72">Machibombo (72)</option>
        <option value="12">Carro Particular (6-12)</option>
        <option value="100">Outros (+72)</option>
    </select>

    <button type="submit">Cadastrar</button>
</form>
</section>
</main>

<script>
$(document).ready(function() {
    // Carregar rotas de destino dependendo da rota de partida selecionada
    $('#rota_partida').on('change', function() {
        var rotaPartidaId = $(this).val();

        // Verificar se uma rota de partida foi selecionada
        if (rotaPartidaId) {
            $.ajax({
                type: 'GET',
                url: 'get_rotas_destino.php', // Arquivo que retorna as rotas de destino baseadas na rota de partida
                data: { rota_partida_id: rotaPartidaId },
                success: function(data) {
                    var rotas = JSON.parse(data);
                    var options = '<option value="">Selecione...</option>';
                    rotas.forEach(function(rota) {
                        options += `<option value="${rota.id}">${rota.ponto_destino}</option>`;
                    });
                    $('#rota_destino').html(options);  // Atualizar as opções de "Rota de Destino"
                },
                error: function() {
                    alert('Erro ao carregar rotas de destino.');
                }
            });
        } else {
            $('#rota_destino').html('<option value="">Selecione...</option>');  // Limpar as opções se não houver rota de partida
        }
    });
});
</script>
</body>
</html>
