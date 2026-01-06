<?php
session_start();
require 'db.php';
require 'auth.php';

if ($_SESSION['nivel_acesso'] !== 'admin') {
    header("Location: acesso_negado.php");
    exit();
}

// Obter logs de acesso
$logs = $mysqli->query("
    SELECT l.*, u.nome as usuario_nome 
    FROM logs_acesso l
    JOIN usuarios u ON l.usuario_id = u.id
    ORDER BY l.data_hora DESC
    LIMIT 100
")->fetch_all(MYSQLI_ASSOC);

// Obter usuários para filtro
$usuarios = $mysqli->query("SELECT id, nome FROM usuarios ORDER BY nome")->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Controle de Acessos - Sistema Mercearia</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/relatorio_diario.css">
    <link rel="stylesheet" href="css/index.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <?php include 'includes/header_admin1.php'; ?>

    <div class="container">
        <h1><i class="fas fa-shield-alt"></i> Controle de Acessos</h1>
        
        <div class="filtros">
            <form method="GET" class="form-filtro">
                <div class="form-row">
                    <div class="form-group">
                        <label for="usuario_id">Usuário</label>
                        <select name="usuario_id" id="usuario_id">
                            <option value="">Todos os usuários</option>
                            <?php foreach ($usuarios as $usuario): ?>
                                <option value="<?= $usuario['id'] ?>" <?= isset($_GET['usuario_id']) && $_GET['usuario_id'] == $usuario['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($usuario['nome']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="data_inicio">Data Início</label>
                        <input type="date" name="data_inicio" id="data_inicio" value="<?= $_GET['data_inicio'] ?? '' ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="data_fim">Data Fim</label>
                        <input type="date" name="data_fim" id="data_fim" value="<?= $_GET['data_fim'] ?? '' ?>">
                    </div>
                    
                    <div class="form-group">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-filter"></i> Filtrar
                        </button>
                        <a href="controle_acessos.php" class="btn btn-secondary">
                            <i class="fas fa-sync-alt"></i> Limpar
                        </a>
                    </div>
                </div>
            </form>
        </div>
        
        <div class="table-responsive">
            <table class="table-logs">
                <thead>
                    <tr>
                        <th>Data/Hora</th>
                        <th>Usuário</th>
                        <th>IP</th>
                        <th>Navegador</th>
                        <th>Ação</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($logs as $log): ?>
                        <tr>
                            <td><?= date('d/m/Y H:i:s', strtotime($log['data_hora'])) ?></td>
                            <td><?= htmlspecialchars($log['usuario_nome']) ?></td>
                            <td><?= htmlspecialchars($log['ip']) ?></td>
                            <td><?= htmlspecialchars($log['user_agent']) ?></td>
                            <td><?= htmlspecialchars($log['acao']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    
                    <?php if (empty($logs)): ?>
                        <tr>
                            <td colspan="5" class="text-center">Nenhum registro de acesso encontrado</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        
        <div class="exportar-dados">
            <a href="exportar_logs.php" class="btn btn-primary">
                <i class="fas fa-file-export"></i> Exportar para Excel
            </a>
        </div>
    </div>
    
    <?php include 'includes/footer.php'; ?>
</body>
</html>