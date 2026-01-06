<?php
include '../../Conexao-e-Acesso-Seguranca/conexao.php';
//require __DIR__ . '/../../../../acesso.php';

// Verificar permissões
//verificar_acesso(['administrador', 'patrao']);

// Configurações
$backupDir = __DIR__ . '/../../../../backups/';
$date = date('Y-m-d_H-i-s');
$backupFile = $backupDir . 'backup_' . $date . '.sql';

// Criar diretório se não existir
if (!file_exists($backupDir)) {
    mkdir($backupDir, 0755, true);
}

// Comando para gerar backup
//$command = "mysqldump --user=" . DB_USER . " --password=" . DB_PASS . " --host=" . DB_HOST . " " . DB_NAME . " > " . $backupFile;

// Executar backup
//system($command, $output);

if ($output === 0) {
    $mensagem = "Backup criado com sucesso: " . basename($backupFile);
    $tipo = "sucesso";
    
    // Registrar no log
    registrar_log($_SESSION['usuario_id'], "Backup do sistema realizado: " . basename($backupFile));
} else {
    $mensagem = "Erro ao criar backup";
    $tipo = "erro";
}

// Listar backups existentes
$backups = [];
if (file_exists($backupDir)) {
    $files = scandir($backupDir, SCANDIR_SORT_DESCENDING);
    foreach ($files as $file) {
        if (preg_match('/^backup_.*\.sql$/', $file)) {
            $backups[] = [
                'nome' => $file,
                'tamanho' => filesize($backupDir . $file),
                'data' => date('d/m/Y H:i:s', filemtime($backupDir . $file))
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
    <title>Backup do Sistema</title>
    <link rel="stylesheet" href="../../../CSS/plus.css">
    <link rel="stylesheet" href="../../../CSS/plus2.css">
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body>

<div class="admin-container">
    <h2>Backup do Sistema</h2>
    
    <?php if (isset($mensagem)): ?>
    <div class="mensagem <?= $tipo ?>"><?= $mensagem ?></div>
    <?php endif; ?>
    
    <div class="grid-admin">
        <!-- Criar Backup -->
        <section class="card">
            <h3>Criar Novo Backup</h3>
            <p>Crie um backup completo do banco de dados do sistema.</p>
            <form method="POST" action="">
                <button type="submit" class="btn-backup">
                    <i class="lucide lucide-hard-drive"></i> Gerar Backup
                </button>
            </form>
        </section>
        
        <!-- Backups Existentes -->
        <section class="card">
            <h3>Backups Disponíveis</h3>
            <div class="backup-list">
                <?php if (empty($backups)): ?>
                    <p>Nenhum backup disponível.</p>
                <?php else: ?>
                    <table class="tabela-backup">
                        <thead>
                            <tr>
                                <th>Arquivo</th>
                                <th>Tamanho</th>
                                <th>Data</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($backups as $backup): ?>
                            <tr>
                                <td><?= $backup['nome'] ?></td>
                                <td><?= formatar_tamanho($backup['tamanho']) ?></td>
                                <td><?= $backup['data'] ?></td>
                                <td class="acoes">
                                    <a href="download_backup.php?file=<?= urlencode($backup['nome']) ?>" class="btn-download">
                                        <i class="lucide lucide-download"></i>
                                    </a>
                                    <a href="excluir_backup.php?file=<?= urlencode($backup['nome']) ?>" class="btn-excluir" onclick="return confirm('Tem certeza que deseja excluir este backup?')">
                                        <i class="lucide lucide-trash-2"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </section>
    </div>
</div>

</body>
</html>

<?php
// Função para formatar tamanho do arquivo
function formatar_tamanho($bytes) {
    if ($bytes >= 1073741824) {
        return number_format($bytes / 1073741824, 2) . ' GB';
    } elseif ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 2) . ' MB';
    } elseif ($bytes >= 1024) {
        return number_format($bytes / 1024, 2) . ' KB';
    } else {
        return $bytes . ' bytes';
    }
}
?>