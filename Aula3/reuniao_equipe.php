<?php
session_start();
require 'db.php';
require 'auth.php';

// Verificar se é gerente
if ($_SESSION['nivel_acesso'] !== 'gerente') {
    header("Location: acesso_negado.php");
    exit();
}

// Obter reuniões agendadas
$reunioes = $mysqli->query("
    SELECT r.*, COUNT(pr.usuario_id) as participantes
    FROM reunioes r
    LEFT JOIN participantes_reuniao pr ON pr.reuniao_id = r.id
    WHERE r.gerente_id = {$_SESSION['usuario_id']}
    GROUP BY r.id
    ORDER BY r.data_hora DESC
")->fetch_all(MYSQLI_ASSOC);

// Processar formulário de nova reunião
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['agendar_reuniao'])) {
    $titulo = $mysqli->real_escape_string($_POST['titulo']);
    $data_hora = $mysqli->real_escape_string($_POST['data_hora']);
    $descricao = $mysqli->real_escape_string($_POST['descricao']);
    
    $mysqli->query("
        INSERT INTO reunioes (titulo, data_hora, descricao, gerente_id)
        VALUES ('$titulo', '$data_hora', '$descricao', {$_SESSION['usuario_id']})
    ");
    
    $reuniao_id = $mysqli->insert_id;
    
    // Adicionar participantes
    if (isset($_POST['participantes'])) {
        foreach ($_POST['participantes'] as $participante_id) {
            $participante_id = (int)$participante_id;
            $mysqli->query("
                INSERT INTO participantes_reuniao (reuniao_id, usuario_id)
                VALUES ($reuniao_id, $participante_id)
            ");
        }
    }
    
    header("Location: reuniao_equipe.php?success=1");
    exit();
}
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reuniões com a Equipe</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/dashboard.css">
    <link rel="stylesheet" href="css/index.css">
    <link rel="stylesheet" href="css/mobile.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container">
        <h1><i class="fas fa-users"></i> Reuniões com a Equipe</h1>
        
        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success">Reunião agendada com sucesso!</div>
        <?php endif; ?>
        
        <div class="card">
            <div class="card-body">
                <h2>Agendar Nova Reunião</h2>
                <form method="POST" id="form-reuniao">
                    <div class="form-group">
                        <label for="titulo">Título</label>
                        <input type="text" id="titulo" name="titulo" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="data_hora">Data e Hora</label>
                        <input type="datetime-local" id="data_hora" name="data_hora" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="descricao">Descrição</label>
                        <textarea id="descricao" name="descricao" class="form-control" rows="3"></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label>Participantes</label>
                        <div class="participantes-list">
                            <?php 
                            $equipe = $mysqli->query("
                                SELECT id, nome FROM usuarios 
                                WHERE gerente_id = {$_SESSION['usuario_id']}
                                ORDER BY nome
                            ")->fetch_all(MYSQLI_ASSOC);
                            
                            foreach ($equipe as $membro): ?>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" 
                                           name="participantes[]" 
                                           value="<?= $membro['id'] ?>" 
                                           id="participante-<?= $membro['id'] ?>">
                                    <label class="form-check-label" for="participante-<?= $membro['id'] ?>">
                                        <?= htmlspecialchars($membro['nome']) ?>
                                    </label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    
                    <button type="submit" name="agendar_reuniao" class="btn btn-primary">
                        <i class="fas fa-calendar-plus"></i> Agendar Reunião
                    </button>
                </form>
            </div>
        </div>
        
        <div class="card mt-4">
            <div class="card-body">
                <h2>Reuniões Agendadas</h2>
                <div class="table-responsive">
                    <table class="table" id="tabela-reunioes">
                        <thead>
                            <tr>
                                <th>Título</th>
                                <th>Data/Hora</th>
                                <th>Participantes</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($reunioes as $reuniao): ?>
                            <tr>
                                <td><?= htmlspecialchars($reuniao['titulo']) ?></td>
                                <td><?= date('d/m/Y H:i', strtotime($reuniao['data_hora'])) ?></td>
                                <td><?= $reuniao['participantes'] ?></td>
                                <td>
                                    <a href="#" class="btn btn-sm btn-info btn-detalhes" data-id="<?= $reuniao['id'] ?>">
                                        <i class="fas fa-info-circle"></i>
                                    </a>
                                    <a href="#" class="btn btn-sm btn-danger btn-cancelar" data-id="<?= $reuniao['id'] ?>">
                                        <i class="fas fa-times"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Modal Detalhes Reunião -->
    <div class="modal fade" id="modalReuniao" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Detalhes da Reunião</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body" id="detalhes-reuniao">
                    Carregando...
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Fechar</button>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script src="js/script.js"></script>
    <script>
        // Inicializar datepicker
        flatpickr("#data_hora", {
            enableTime: true,
            dateFormat: "Y-m-d H:i",
            minDate: "today",
            time_24hr: true
        });
    </script>
</body>
</html>