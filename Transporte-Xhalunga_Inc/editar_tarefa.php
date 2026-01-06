<?php
include 'database.php';
session_start();


// Descomente se quiser restringir o acesso apenas a administradores
if ($_SESSION['tipo_usuario'] !== 'admin') {
    header('Location: login.php');
    exit();
}


// Validar se o parâmetro 'id' foi passado na URL

if (!isset($_GET['id']) || empty($_GET['id'])) {
    die("ID da tarefa não especificado.");
}
$tarefaId = intval($_GET['id']); // Sanitizar o ID


// Buscar a tarefa com o ID fornecido
$sqlTarefa = "SELECT * FROM tarefas WHERE id = $tarefaId";
$tarefaResult = mysqli_query($conn, $sqlTarefa);
$tarefa = mysqli_fetch_assoc($tarefaResult);

if (!$tarefa) {
    die("Tarefa não encontrada.");
}

// Obter todas as rotas
$sqlRota = "SELECT id, nome_rota, ponto_partida, ponto_destino FROM rota";
$rotaResult = mysqli_query($conn, $sqlRota);

// Obter todos os motoristas
$sqlMotoristas = "SELECT id, nome FROM usuarios WHERE tipo_usuario = 'motorista'";
$motoristasResult = mysqli_query($conn, $sqlMotoristas);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validar os dados recebidos
    $rota_id = intval($_POST['rota_id']);
    $data_viagem = mysqli_real_escape_string($conn, $_POST['data_viagem']);
    $hora_inicio = mysqli_real_escape_string($conn, $_POST['hora_inicio']);
    $hora_fim = mysqli_real_escape_string($conn, $_POST['hora_fim']);
    $usuario_id = intval($_POST['usuario_id']);

    // Atualizar a tarefa
    $sqlUpdate = "UPDATE tarefas 
                  SET rota = '$rota_id', 
                      data_viagem = '$data_viagem', 
                      hora_inicio = '$hora_inicio', 
                      hora_fim = '$hora_fim', 
                      usuario_id = '$usuario_id' 
                  WHERE id = '$tarefaId'";
    if (mysqli_query($conn, $sqlUpdate)) {
        echo "Tarefa atualizada com sucesso!";
        header('Location: tarefas2.php');
        exit();
    } else {
        echo "Erro ao atualizar tarefa: " . mysqli_error($conn);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Tarefa</title>
    <link rel="stylesheet" href="estilo126.css">
</head>
<body>
    <div class="container mt-5">
        <h1>Editar Tarefa</h1>

        <form action="editar_tarefa.php?id=<?= $tarefa['id']; ?>" method="POST">
            <div class="form-group">
                <label for="rota_id">Rotas:</label>
                <select name="rota_id" class="form-control" required>
                    <?php while ($rota = mysqli_fetch_assoc($rotaResult)): ?>
                        <option value="<?= $rota['id']; ?>" 
                                <?= $rota['id'] == $tarefa['rota'] ? 'selected' : ''; ?>>
                            <?= $rota['nome_rota']; ?> (De: <?= $rota['ponto_partida']; ?> - Para: <?= $rota['ponto_destino']; ?>)
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="data_viagem">Data da Viagem</label>
                <input type="date" name="data_viagem" class="form-control" value="<?= $tarefa['data_viagem']; ?>" required>
            </div>

            <div class="form-group">
                <label for="hora_inicio">Hora de Início</label>
                <input type="time" name="hora_inicio" class="form-control" value="<?= $tarefa['hora_inicio']; ?>" required>
            </div>

            <div class="form-group">
                <label for="hora_fim">Hora de Término</label>
                <input type="time" name="hora_fim" class="form-control" value="<?= $tarefa['hora_fim']; ?>" required>
            </div>

            <div class="form-group">
                <label for="usuario_id">Motorista</label>
                <select name="usuario_id" class="form-control" required>
                    <?php while ($motorista = mysqli_fetch_assoc($motoristasResult)): ?>
                        <option value="<?= $motorista['id']; ?>" 
                                <?= $motorista['id'] == $tarefa['usuario_id'] ? 'selected' : ''; ?>>
                            <?= $motorista['nome']; ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <button type="submit" class="btn btn-primary mt-3">Salvar Alterações</button>
        </form>
    </div>
</body>
</html>
