<?php
session_start();
require 'db.php';
//require 'auth.php';

// Verificar se o usuário é administrador
/*
if ($_SESSION['nivel_acesso'] !== 'admin') {
    header("Location: acesso_negado.php");
    exit();
}
*/

// Processar solicitação de backup
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['criar_backup'])) {
    // Configurações
    $backup_dir = 'backups/';
    if (!file_exists($backup_dir)) {
        mkdir($backup_dir, 0755, true);
    }
    
    $backup_file = $backup_dir . 'backup_' . date('Y-m-d_H-i-s') . '.sql';
    
    // Comando para gerar backup
    $command = "mysqldump --user=" . DB_USER . " --password=" . DB_PASS . " --host=" . DB_HOST . " " . DB_NAME . " > " . $backup_file;
    
    system($command, $output);
    
    if ($output === 0) {
        $mensagem = "Backup criado com sucesso: " . basename($backup_file);
        $tipo_mensagem = "success";
        
        // Registrar na auditoria
        $mysqli->query("INSERT INTO auditoria (usuario_id, tipo, descricao, ip) VALUES (
            {$_SESSION['usuario_id']}, 
            'backup', 
            'Backup do sistema criado: " . basename($backup_file) . "',
            '{$_SERVER['REMOTE_ADDR']}'
        )");
    } else {
        $mensagem = "Erro ao criar backup";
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
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Backup do Sistema - Admin</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/backup.css">
    <link rel="stylesheet" href="css/index.css">
    <link rel="stylesheet" href="css/mobile.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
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
                <p class="text-muted">Crie um backup completo do banco de dados do sistema.</p>
                
                <form method="post" action="">
                    <button type="submit" name="criar_backup" class="btn btn-primary">
                        <i class="fas fa-database"></i> Criar Backup Agora
                    </button>
                </form>
                
                <div class="mt-4">
                    <h3><i class="fas fa-info-circle"></i> Informações Importantes</h3>
                    <ul>
                        <li>Os backups são armazenados no diretório <code>/backups/</code></li>
                        <li>Recomendamos fazer backups regularmente</li>
                        <li>Mantenha os backups em um local seguro fora do servidor</li>
                        <li>O sistema não faz backup automático - é responsabilidade do administrador</li>
                    </ul>
                </div>
            </div>
        </div>
        
        <div class="card mt-4">
            <div class="card-body">
                <h2><i class="fas fa-history"></i> Backups Existentes</h2>
                
                <?php if (empty($backups)): ?>
                    <div class="alert alert-info">
                        Nenhum backup encontrado.
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Nome do Arquivo</th>
                                    <th>Data</th>
                                    <th>Tamanho</th>
                                    <th>Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($backups as $backup): ?>
                                    <tr>
                                        <td><?= $backup['nome'] ?></td>
                                        <td><?= $backup['data'] ?></td>
                                        <td><?= formatSizeUnits($backup['tamanho']) ?></td>
                                        <td>
                                            <a href="download_backup.php?file=<?= urlencode($backup['nome']) ?>" class="btn btn-sm btn-success">
                                                <i class="fas fa-download"></i> Baixar
                                            </a>
                                            <button class="btn btn-sm btn-danger btn-excluir" data-file="<?= $backup['nome'] ?>">
                                                <i class="fas fa-trash"></i> Excluir
                                            </button>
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
    
    <!-- Modal Confirmação Exclusão -->
    <div class="modal fade" id="confirmModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Confirmar Exclusão</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    Tem certeza que deseja excluir este backup? Esta ação não pode ser desfeita.
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
                    <a href="#" id="btn-confirm-excluir" class="btn btn-danger">Excluir</a>
                </div>
            </div>
        </div>
    </div>
    
    <?php include 'includes/footer.php'; ?>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        $(document).ready(function() {
            // Configurar modal de exclusão
            $('.btn-excluir').click(function() {
                var file = $(this).data('file');
                $('#btn-confirm-excluir').attr('href', 'excluir_backup.php?file=' + encodeURIComponent(file));
                $('#confirmModal').modal('show');
            });
        });
        
        function formatSizeUnits(bytes) {
            if (bytes >= 1073741824) {
                bytes = (bytes / 1073741824).toFixed(2) + ' GB';
            } else if (bytes >= 1048576) {
                bytes = (bytes / 1048576).toFixed(2) + ' MB';
            } else if (bytes >= 1024) {
                bytes = (bytes / 1024).toFixed(2) + ' KB';
            } else if (bytes > 1) {
                bytes = bytes + ' bytes';
            } else if (bytes == 1) {
                bytes = bytes + ' byte';
            } else {
                bytes = '0 bytes';
            }
            return bytes;
        }
    </script>
</body>
</html>

<?php
// Função para formatar tamanho de arquivo
function formatSizeUnits($bytes) {
    if ($bytes >= 1073741824) {
        $bytes = number_format($bytes / 1073741824, 2) . ' GB';
    } elseif ($bytes >= 1048576) {
        $bytes = number_format($bytes / 1048576, 2) . ' MB';
    } elseif ($bytes >= 1024) {
        $bytes = number_format($bytes / 1024, 2) . ' KB';
    } elseif ($bytes > 1) {
        $bytes = $bytes . ' bytes';
    } elseif ($bytes == 1) {
        $bytes = $bytes . ' byte';
    } else {
        $bytes = '0 bytes';
    }
    return $bytes;
}
?>