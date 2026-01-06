<?php
session_start();
require_once 'db.php';

// Verificar se o usuário está logado
if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit();
}

// Processar solicitação de backup
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['criar_backup'])) {
    // Configurações
    $backup_dir = 'backups/';
    if (!file_exists($backup_dir)) {
        mkdir($backup_dir, 0755, true);
    }
    
    $backup_file = $backup_dir . 'backup_' . date('Y-m-d_H-i-s') . '.sql';
    
    // Comando para gerar backup (Windows)
    $command = "mysqldump --user=" . DB_USER . " --password=" . DB_PASS . " --host=" . DB_HOST . " " . DB_NAME . " > " . $backup_file;
    
    system($command, $output);
    
    if ($output === 0) {
        $mensagem = "Backup criado com sucesso: " . basename($backup_file);
        $tipo_mensagem = "success";
        
        // Registrar na auditoria
        $query = $mysqli->prepare("INSERT INTO auditoria (usuario_id, tipo, descricao, ip) VALUES (?, ?, ?, ?)");
        $query->bind_param("isss", $_SESSION['usuario_id'], 'backup', 'Backup criado: ' . basename($backup_file), $_SERVER['REMOTE_ADDR']);
        $query->execute();
    } else {
        $mensagem = "Erro ao criar backup. Verifique:";
        $mensagem .= "<br>- Se o mysqldump está instalado";
        $mensagem .= "<br>- Permissões do diretório backups/";
        $mensagem .= "<br>- Credenciais do banco de dados";
        $tipo_mensagem = "danger";
    }
}

// Listar backups existentes
$backup_dir = 'backups/';
$backups = [];
if (file_exists($backup_dir)) {
    $files = scandir($backup_dir, SCANDIR_SORT_DESCENDING);
    foreach ($files as $file) {
        if ($file !== '.' && $file !== '..' && pathinfo($file, PATHINFO_EXTENSION) === 'sql') {
            $backups[] = [
                'nome' => $file,
                'caminho' => $backup_dir . $file,
                'tamanho' => filesize($backup_dir . $file),
                'data' => date('d/m/Y H:i', filemtime($backup_dir . $file))
            ];
        }
    }
}

function formatSizeUnits($bytes) {
    if ($bytes >= 1073741824) {
        return number_format($bytes / 1073741824, 2) . ' GB';
    } elseif ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 2) . ' MB';
    } elseif ($bytes >= 1024) {
        return number_format($bytes / 1024, 2) . ' KB';
    } elseif ($bytes > 1) {
        return $bytes . ' bytes';
    } elseif ($bytes == 1) {
        return $bytes . ' byte';
    } else {
        return '0 bytes';
    }
}
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Backup do Sistema</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/backup.css">
    <link rel="stylesheet" href="css/index.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        .alert { padding: 15px; margin-bottom: 20px; border-radius: 4px; }
        .alert-success { background-color: #dff0d8; color: #3c763d; }
        .alert-danger { background-color: #f2dede; color: #a94442; }
        .alert-info { background-color: #d9edf7; color: #31708f; }
    </style>
</head>
<body>
    <?php include 'includes/header_admin1.php'; ?>
    
    <div class="container">
        <h1><i class="fas fa-database"></i> Backup do Sistema</h1>
        
        <?php if (isset($mensagem)): ?>
            <div class="alert alert-<?= $tipo_mensagem ?>">
                <?= $mensagem ?>
            </div>
        <?php endif; ?>
        
        <div class="card">
            <div class="card-body">
                <h2><i class="fas fa-plus-circle"></i> Criar Novo Backup</h2>
                <form method="post" action="">
                    <button type="submit" name="criar_backup" class="btn btn-primary">
                        <i class="fas fa-database"></i> Criar Backup Agora
                    </button>
                </form>
                
                <div class="mt-4">
                    <h3><i class="fas fa-info-circle"></i> Informações Importantes</h3>
                    <ul>
                        <li>Backups são armazenados em: <code><?= realpath($backup_dir) ?></code></li>
                        <li>Recomendamos fazer backups regularmente</li>
                        <li>Verifique se o comando mysqldump está disponível no sistema</li>
                    </ul>
                </div>
            </div>
        </div>
        
        <div class="card mt-4">
            <div class="card-body">
                <h2><i class="fas fa-history"></i> Backups Existentes</h2>
                
                <?php if (empty($backups)): ?>
                    <div class="alert alert-info">
                        Nenhum backup encontrado no diretório.
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Arquivo</th>
                                    <th>Data</th>
                                    <th>Tamanho</th>
                                    <th>Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($backups as $backup): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($backup['nome']) ?></td>
                                        <td><?= $backup['data'] ?></td>
                                        <td><?= formatSizeUnits($backup['tamanho']) ?></td>
                                        <td>
                                            <a href="download_backup.php?file=<?= urlencode($backup['nome']) ?>" class="btn btn-sm btn-success">
                                                <i class="fas fa-download"></i> Baixar
                                            </a>
                                            <form method="post" action="excluir_backup.php" style="display:inline;">
                                                <input type="hidden" name="file" value="<?= htmlspecialchars($backup['nome']) ?>">
                                                <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Tem certeza que deseja excluir este backup?')">
                                                    <i class="fas fa-trash"></i> Excluir
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <?php include 'includes/footer.php'; ?>
</body>
</html>