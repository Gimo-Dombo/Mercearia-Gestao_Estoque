<?php
require 'db.php';
//require 'auth.php';
//requireAnyNivelAcesso(['admin']);

// Configurações de timezone
date_default_timezone_set('Africa/Maputo');

// Função auxiliar para escapar valores
function escapeValue($value, $mysqli) {
    if ($value === null) {
        return 'NULL';
    }
    return "'" . $mysqli->real_escape_string($value) . "'";
}

// Funções de backup
function realizarBackupCompleto() {
    global $mysqli;
    
    // Criar diretório de backups se não existir
    $backup_dir = 'backups/';
    if (!is_dir($backup_dir)) {
        mkdir($backup_dir, 0755, true);
    }
    
    $timestamp = date('Y-m-d_H-i-s');
    $filename = "backup_completo_{$timestamp}.sql";
    $filepath = $backup_dir . $filename;
    
    // Obter todas as tabelas
    $tables = [];
    $result = $mysqli->query("SHOW TABLES");
    while ($row = $result->fetch_array()) {
        $tables[] = $row[0];
    }
    
    $sqlScript = "-- Backup Completo do Sistema Mercearia\n";
    $sqlScript .= "-- Gerado em: " . date('Y-m-d H:i:s') . "\n";
    $sqlScript .= "-- ------------------------------------\n\n";
    
    foreach ($tables as $table) {
        // Obter estrutura da tabela
        $result = $mysqli->query("SHOW CREATE TABLE `$table`");
        $row = $result->fetch_assoc();
        $sqlScript .= "-- Estrutura da tabela: $table\n";
        $sqlScript .= "DROP TABLE IF EXISTS `$table`;\n";
        $sqlScript .= $row['Create Table'] . ";\n\n";
        
        // Obter dados da tabela
        $result = $mysqli->query("SELECT * FROM `$table`");
        $rowCount = $result->num_rows;
        
        if ($rowCount > 0) {
            $sqlScript .= "-- Dados da tabela: $table ($rowCount registros)\n";
            
            while ($row = $result->fetch_assoc()) {
                $columns = array_map(function($value) use ($mysqli) {
                    return escapeValue($value, $mysqli);
                }, array_values($row));
                
                $values = implode(", ", $columns);
                $sqlScript .= "INSERT INTO `$table` VALUES ($values);\n";
            }
            $sqlScript .= "\n";
        }
    }
    
    // Salvar arquivo
    if (file_put_contents($filepath, $sqlScript)) {
        return $filename;
    } else {
        throw new Exception("Erro ao criar arquivo de backup");
    }
}

function realizarBackupEstoque() {
    global $mysqli;
    
    // Criar diretório de backups se não existir
    $backup_dir = 'backups/';
    if (!is_dir($backup_dir)) {
        mkdir($backup_dir, 0755, true);
    }
    
    $timestamp = date('Y-m-d_H-i-s');
    $filename = "backup_estoque_{$timestamp}.sql";
    $filepath = $backup_dir . $filename;
    
    $sqlScript = "-- Backup do Estoque - Sistema Mercearia\n";
    $sqlScript .= "-- Gerado em: " . date('Y-m-d H:i:s') . "\n";
    $sqlScript .= "-- ------------------------------------\n\n";
    
    // Tabelas relacionadas ao estoque
    $estoque_tables = ['categorias', 'produtos', 'historico_estoque'];
    
    foreach ($estoque_tables as $table) {
        // Verificar se a tabela existe
        $result = $mysqli->query("SHOW TABLES LIKE '$table'");
        if ($result->num_rows === 0) {
            continue;
        }
        
        // Obter estrutura da tabela
        $result = $mysqli->query("SHOW CREATE TABLE `$table`");
        if ($result && $row = $result->fetch_assoc()) {
            $sqlScript .= "-- Estrutura da tabela: $table\n";
            $sqlScript .= "DROP TABLE IF EXISTS `$table`;\n";
            $sqlScript .= $row['Create Table'] . ";\n\n";
            
            // Obter dados da tabela
            $result_data = $mysqli->query("SELECT * FROM `$table`");
            $rowCount = $result_data->num_rows;
            
            if ($rowCount > 0) {
                $sqlScript .= "-- Dados da tabela: $table ($rowCount registros)\n";
                
                while ($row_data = $result_data->fetch_assoc()) {
                    $columns = array_map(function($value) use ($mysqli) {
                        return escapeValue($value, $mysqli);
                    }, array_values($row_data));
                    
                    $values = implode(", ", $columns);
                    $sqlScript .= "INSERT INTO `$table` VALUES ($values);\n";
                }
                $sqlScript .= "\n";
            }
        }
    }
    
    // Salvar arquivo
    if (file_put_contents($filepath, $sqlScript)) {
        return $filename;
    } else {
        throw new Exception("Erro ao criar arquivo de backup do estoque");
    }
}

function restaurarBackup($arquivo) {
    global $mysqli;
    
    if ($arquivo['error'] !== UPLOAD_ERR_OK) {
        throw new Exception("Erro no upload do arquivo: " . $arquivo['error']);
    }
    
    if (pathinfo($arquivo['name'], PATHINFO_EXTENSION) !== 'sql') {
        throw new Exception("Arquivo deve ser do tipo .sql");
    }
    
    // Verificar tamanho do arquivo (máximo 10MB)
    if ($arquivo['size'] > 10 * 1024 * 1024) {
        throw new Exception("Arquivo muito grande. Tamanho máximo: 10MB");
    }
    
    $conteudo = file_get_contents($arquivo['tmp_name']);
    if (!$conteudo) {
        throw new Exception("Erro ao ler arquivo de backup");
    }
    
    // Executar queries do arquivo
    $queries = array_filter(array_map('trim', explode(';', $conteudo)));
    
    // Desativar chaves estrangeiras temporariamente
    $mysqli->query("SET FOREIGN_KEY_CHECKS = 0");
    $mysqli->query("SET AUTOCOMMIT = 0");
    $mysqli->query("START TRANSACTION");
    
    try {
        foreach ($queries as $query) {
            if (!empty($query) && substr($query, 0, 2) !== '--') {
                if (!$mysqli->query($query)) {
                    throw new Exception("Erro ao executar query: " . $mysqli->error . "\nQuery: " . substr($query, 0, 100));
                }
            }
        }
        
        // Commit da transação
        $mysqli->query("COMMIT");
        
    } catch (Exception $e) {
        // Rollback em caso de erro
        $mysqli->query("ROLLBACK");
        throw $e;
    } finally {
        // Reativar chaves estrangeiras
        $mysqli->query("SET FOREIGN_KEY_CHECKS = 1");
        $mysqli->query("SET AUTOCOMMIT = 1");
    }
    
    return true;
}

// Processar ações de backup
$mensagem = '';
$tipoMensagem = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $acao = $_POST['acao'];
        
        switch($acao) {
            case 'backup_completo':
                $filename = realizarBackupCompleto();
                $mensagem = "Backup completo realizado com sucesso! Arquivo: " . $filename;
                $tipoMensagem = 'success';
                break;
                
            case 'backup_estoque':
                $filename = realizarBackupEstoque();
                $mensagem = "Backup do estoque realizado com sucesso! Arquivo: " . $filename;
                $tipoMensagem = 'success';
                break;
                
            case 'restaurar':
                if (isset($_FILES['arquivo_backup']) && $_FILES['arquivo_backup']['error'] !== UPLOAD_ERR_NO_FILE) {
                    restaurarBackup($_FILES['arquivo_backup']);
                    $mensagem = "Backup restaurado com sucesso!";
                    $tipoMensagem = 'success';
                } else {
                    throw new Exception("Nenhum arquivo selecionado");
                }
                break;
                
            default:
                throw new Exception("Ação não reconhecida");
        }
        
    } catch (Exception $e) {
        $mensagem = $e->getMessage();
        $tipoMensagem = 'danger';
    }
}

// Obter informações do sistema
$info_sistema = [
    'total_produtos' => $mysqli->query("SELECT COUNT(*) as total FROM produtos")->fetch_assoc()['total'] ?? 0,
    'total_categorias' => $mysqli->query("SELECT COUNT(*) as total FROM categorias")->fetch_assoc()['total'] ?? 0,
    'total_movimentacoes' => $mysqli->query("SELECT COUNT(*) as total FROM historico_estoque")->fetch_assoc()['total'] ?? 0,
    'tamanho_banco' => $mysqli->query("SELECT ROUND(SUM(data_length + index_length) / 1024 / 1024, 2) as size FROM information_schema.tables WHERE table_schema = DATABASE()")->fetch_assoc()['size'] ?? 0
];

// Obter backups existentes
$backups = [];
$backup_dir = 'backups/';
if (is_dir($backup_dir)) {
    $arquivos = scandir($backup_dir);
    foreach ($arquivos as $arquivo) {
        if ($arquivo !== '.' && $arquivo !== '..' && pathinfo($arquivo, PATHINFO_EXTENSION) === 'sql') {
            $caminho = $backup_dir . $arquivo;
            if (file_exists($caminho)) {
                $backups[] = [
                    'nome' => $arquivo,
                    'tamanho' => filesize($caminho),
                    'data' => date('Y-m-d H:i:s', filemtime($caminho)),
                    'caminho' => $caminho
                ];
            }
        }
    }
    
    // Ordenar por data (mais recente primeiro)
    usort($backups, function($a, $b) {
        return strtotime($b['data']) - strtotime($a['data']);
    });
}
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Backup do Estoque - Sistema Mercearia</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        :root {
            --primary-color: #6366f1;
            --primary-dark: #4f46e5;
            --primary-light: #8b5cf6;
            --secondary-color: #64748b;
            --success-color: #10b981;
            --warning-color: #f59e0b;
            --danger-color: #ef4444;
            --info-color: #06b6d4;
            --dark-color: #1e293b;
            --light-color: #f8fafc;
            
            --gradient-primary: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            --gradient-success: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
            --gradient-warning: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            --gradient-danger: linear-gradient(135deg, #fd746c 0%, #ff9068 100%);
            
            --shadow-sm: 0 1px 3px rgba(0,0,0,0.12), 0 1px 2px rgba(0,0,0,0.24);
            --shadow-md: 0 4px 6px rgba(0,0,0,0.1), 0 1px 3px rgba(0,0,0,0.08);
            --shadow-lg: 0 10px 25px rgba(0,0,0,0.1), 0 5px 10px rgba(0,0,0,0.05);
            --shadow-xl: 0 20px 40px rgba(0,0,0,0.15);
            
            --border-radius: 12px;
            --border-radius-lg: 16px;
            --border-radius-xl: 20px;
            
            --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            background-attachment: fixed;
            color: var(--dark-color);
            font-family: 'Inter', 'Segoe UI', system-ui, -apple-system, sans-serif;
            min-height: 100vh;
        }

        .dashboard-container {
            min-height: 100vh;
            padding: 20px;
            position: relative;
        }

        .dashboard-container::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            height: 100vh;
            background: linear-gradient(135deg, rgba(102, 126, 234, 0.1) 0%, rgba(118, 75, 162, 0.1) 100%);
            z-index: -1;
        }

        .dashboard-header {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: var(--border-radius-lg);
            box-shadow: var(--shadow-lg);
            padding: 1.5rem 2rem;
            margin-bottom: 2rem;
            border: 1px solid rgba(255, 255, 255, 0.2);
            position: relative;
            overflow: hidden;
        }

        .dashboard-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--gradient-primary);
        }

        .welcome-section h1 {
            font-size: 2.2rem;
            font-weight: 800;
            background: var(--gradient-primary);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 0.5rem;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: var(--border-radius);
            box-shadow: var(--shadow-md);
            padding: 1.5rem;
            text-align: center;
            transition: var(--transition);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
        }

        .stat-number {
            font-size: 2rem;
            font-weight: 800;
            margin-bottom: 0.5rem;
        }

        .stat-card.produtos .stat-number { color: var(--primary-color); }
        .stat-card.categorias .stat-number { color: var(--success-color); }
        .stat-card.movimentacoes .stat-number { color: var(--warning-color); }
        .stat-card.tamanho .stat-number { color: var(--info-color); }

        .action-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .action-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: var(--border-radius-lg);
            box-shadow: var(--shadow-md);
            padding: 2rem;
            text-align: center;
            transition: var(--transition);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .action-card:hover {
            transform: translateY(-8px);
            box-shadow: var(--shadow-xl);
        }

        .action-card i {
            font-size: 3rem;
            margin-bottom: 1rem;
        }

        .action-card.backup i { color: var(--success-color); }
        .action-card.restore i { color: var(--warning-color); }
        .action-card.export i { color: var(--info-color); }

        .info-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: var(--border-radius-lg);
            box-shadow: var(--shadow-md);
            padding: 1.5rem;
            transition: var(--transition);
            border: 1px solid rgba(255, 255, 255, 0.2);
            margin-bottom: 1.5rem;
        }

        .info-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
            padding-bottom: 0.75rem;
            border-bottom: 2px solid var(--light-color);
        }

        .card-header h4 {
            color: var(--dark-color);
            font-size: 1.1rem;
            font-weight: 600;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .table-responsive {
            border-radius: var(--border-radius);
            overflow: hidden;
            box-shadow: var(--shadow-sm);
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            background: white;
        }

        .data-table th {
            background: var(--light-color);
            font-weight: 600;
            color: var(--secondary-color);
            border: none;
            padding: 1rem;
            text-align: left;
        }

        .data-table td {
            padding: 1rem;
            border-bottom: 1px solid #f1f5f9;
            vertical-align: middle;
        }

        .data-table tbody tr {
            transition: var(--transition);
        }

        .data-table tbody tr:hover {
            background: #f8fafc;
        }

        .btn {
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: var(--border-radius);
            font-size: 0.9rem;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .btn-primary {
            background: var(--primary-color);
            color: white;
        }

        .btn-primary:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }

        .btn-success {
            background: var(--success-color);
            color: white;
        }

        .btn-warning {
            background: var(--warning-color);
            color: white;
        }

        .btn-danger {
            background: var(--danger-color);
            color: white;
        }

        .btn-outline {
            background: transparent;
            border: 2px solid var(--secondary-color);
            color: var(--secondary-color);
        }

        .upload-area {
            border: 3px dashed #cbd5e1;
            border-radius: var(--border-radius);
            padding: 2rem;
            text-align: center;
            transition: var(--transition);
            background: rgba(255, 255, 255, 0.8);
            cursor: pointer;
            margin-bottom: 1rem;
        }

        .upload-area:hover, .upload-area.dragover {
            border-color: var(--primary-color);
            background: rgba(99, 102, 241, 0.05);
        }

        .backup-status {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1rem;
            border-radius: var(--border-radius);
            margin-bottom: 0.5rem;
        }

        .status-success {
            background: #dcfce7;
            color: #166534;
        }

        .status-warning {
            background: #fef3c7;
            color: #92400e;
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .fade-in-up {
            animation: fadeInUp 0.6s ease-out;
        }

        .alert {
            padding: 1rem;
            border-radius: var(--border-radius);
            margin-bottom: 1rem;
            border-left: 4px solid;
        }

        .alert-success {
            background: #dcfce7;
            border-color: var(--success-color);
            color: #166534;
        }

        .alert-danger {
            background: #fee2e2;
            border-color: var(--danger-color);
            color: #991b1b;
        }

        @media (max-width: 768px) {
            .dashboard-container {
                padding: 10px;
            }

            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .action-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <!-- Header -->
        <div class="dashboard-header fade-in-up">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <div class="welcome-section">
                        <h1>Backup do Sistema 💾</h1>
                        <p class="text-muted">Proteja seus dados com backups regulares</p>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="user-menu justify-content-end">
                        <a href="gerenciar_produtos.php" class="btn btn-outline">
                            <i class="bi bi-arrow-left"></i> Voltar
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Alertas -->
        <?php if ($mensagem): ?>
            <div class="alert alert-<?= $tipoMensagem ?> fade-in-up">
                <i class="bi bi-<?= $tipoMensagem === 'success' ? 'check-circle' : 'exclamation-circle' ?>"></i>
                <?= htmlspecialchars($mensagem) ?>
            </div>
        <?php endif; ?>

        <!-- Estatísticas do Sistema -->
        <div class="stats-grid fade-in-up">
            <div class="stat-card produtos">
                <div class="stat-number"><?= $info_sistema['total_produtos'] ?></div>
                <div>Produtos</div>
            </div>
            <div class="stat-card categorias">
                <div class="stat-number"><?= $info_sistema['total_categorias'] ?></div>
                <div>Categorias</div>
            </div>
            <div class="stat-card movimentacoes">
                <div class="stat-number"><?= $info_sistema['total_movimentacoes'] ?></div>
                <div>Movimentações</div>
            </div>
            <div class="stat-card tamanho">
                <div class="stat-number"><?= $info_sistema['tamanho_banco'] ?></div>
                <div>Tamanho do BD</div>
                <small>MB</small>
            </div>
        </div>

        <!-- Ações de Backup -->
        <div class="action-grid fade-in-up">
            <!-- Backup Completo -->
            <div class="action-card backup">
                <i class="bi bi-database-check"></i>
                <h4>Backup Completo</h4>
                <p class="text-muted">Backup de todo o banco de dados</p>
                
                <form method="POST" class="mt-3">
                    <input type="hidden" name="acao" value="backup_completo">
                    <button type="submit" class="btn btn-success">
                        <i class="bi bi-play-circle"></i> Executar Backup
                    </button>
                </form>
                
                <div class="mt-3">
                    <small class="text-muted">
                        <i class="bi bi-info-circle"></i>
                        Inclui todos os dados do sistema
                    </small>
                </div>
            </div>

            <!-- Backup do Estoque -->
            <div class="action-card backup">
                <i class="bi bi-box-seam"></i>
                <h4>Backup do Estoque</h4>
                <p class="text-muted">Backup apenas dos dados de estoque</p>
                
                <form method="POST" class="mt-3">
                    <input type="hidden" name="acao" value="backup_estoque">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-play-circle"></i> Executar Backup
                    </button>
                </form>
                
                <div class="mt-3">
                    <small class="text-muted">
                        <i class="bi bi-info-circle"></i>
                        Apenas produtos, categorias e movimentações
                    </small>
                </div>
            </div>

            <!-- Restaurar Backup -->
            <div class="action-card restore">
                <i class="bi bi-database-up"></i>
                <h4>Restaurar Backup</h4>
                <p class="text-muted">Restaurar dados a partir de um backup</p>
                
                <form method="POST" enctype="multipart/form-data" id="formRestore">
                    <input type="hidden" name="acao" value="restaurar">
                    
                    <div class="upload-area" onclick="document.getElementById('arquivo_backup').click()">
                        <i class="bi bi-cloud-arrow-up" style="font-size: 2rem;"></i>
                        <p class="mb-2">Clique para selecionar o arquivo de backup</p>
                        <small class="text-muted">Arquivos .sql (máx. 10MB)</small>
                    </div>
                    <input type="file" id="arquivo_backup" name="arquivo_backup" accept=".sql" style="display: none;" required>
                    
                    <div id="fileInfo" class="d-none">
                        <div class="backup-status status-success">
                            <i class="bi bi-check-circle"></i>
                            <span id="fileName"></span>
                            <span id="fileSize" class="ms-2"></span>
                        </div>
                    </div>
                    
                    <button type="submit" class="btn btn-warning mt-2 w-100" id="btnRestore" disabled>
                        <i class="bi bi-arrow-clockwise"></i> Restaurar Backup
                    </button>
                </form>
                
                <div class="mt-3">
                    <small class="text-muted">
                        <i class="bi bi-exclamation-triangle"></i>
                        Esta ação substituirá os dados atuais
                    </small>
                </div>
            </div>
        </div>

        <!-- Backups Existentes -->
        <div class="info-card fade-in-up">
            <div class="card-header">
                <h4><i class="bi bi-archive"></i> Backups Existentes</h4>
                <span class="text-muted"><?= count($backups) ?> backups encontrados</span>
            </div>

            <?php if (!empty($backups)): ?>
            <div class="table-responsive">
                <table class="data-table">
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
                            <td>
                                <i class="bi bi-file-earmark-text text-primary"></i>
                                <strong><?= htmlspecialchars($backup['nome']) ?></strong>
                            </td>
                            <td><?= date('d/m/Y H:i', strtotime($backup['data'])) ?></td>
                            <td><?= number_format($backup['tamanho'] / 1024, 2) ?> KB</td>
                            <td>
                                <div class="d-flex gap-1">
                                    <a href="<?= $backup['caminho'] ?>" class="btn btn-sm btn-success" download>
                                        <i class="bi bi-download"></i>
                                    </a>
                                    <button type="button" class="btn btn-sm btn-primary" onclick="backupManager.visualizarBackup('<?= $backup['nome'] ?>')">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                    <button type="button" class="btn btn-sm btn-warning" onclick="backupManager.restaurarBackup('<?= $backup['nome'] ?>')">
                                        <i class="bi bi-arrow-clockwise"></i>
                                    </button>
                                    <button type="button" class="btn btn-sm btn-danger" onclick="backupManager.excluirBackup('<?= $backup['nome'] ?>')">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div class="text-center py-4">
                <i class="bi bi-inbox" style="font-size: 3rem; color: #cbd5e1;"></i>
                <p class="text-muted mt-2">Nenhum backup encontrado</p>
            </div>
            <?php endif; ?>
        </div>

        <!-- Informações do Sistema -->
        <div class="info-card fade-in-up">
            <div class="card-header">
                <h4><i class="bi bi-gear"></i> Configurações do Backup</h4>
            </div>

            <div class="row">
                <div class="col-md-6">
                    <h6>Backup Automático</h6>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" id="backupAuto">
                        <label class="form-check-label" for="backupAuto">
                            Backup automático diário
                        </label>
                    </div>
                    <small class="text-muted">Executa backup às 02:00 todos os dias</small>
                </div>
                
                <div class="col-md-6">
                    <h6>Retenção de Backups</h6>
                    <select class="form-control">
                        <option>Manter últimos 7 dias</option>
                        <option>Manter últimos 30 dias</option>
                        <option>Manter últimos 90 dias</option>
                    </select>
                    <small class="text-muted">Backups mais antigos serão excluídos automaticamente</small>
                </div>
            </div>

            <div class="mt-3">
                <button type="button" class="btn btn-outline" onclick="backupManager.agendarBackup()">
                    <i class="bi bi-calendar-plus"></i> Agendar Backup
                </button>
                <button type="button" class="btn btn-outline" onclick="backupManager.limparBackupsAntigos()">
                    <i class="bi bi-trash"></i> Limpar Backups Antigos
                </button>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Sistema Avançado de Gerenciamento de Backup
        class BackupManager {
            constructor() {
                this.init();
            }

            init() {
                this.bindEvents();
                this.initializeDragAndDrop();
            }

            bindEvents() {
                // Seleção de arquivo para restauração
                document.getElementById('arquivo_backup').addEventListener('change', (e) => {
                    this.handleFileSelect(e.target.files[0]);
                });

                // Validação do formulário de restauração
                document.getElementById('formRestore').addEventListener('submit', (e) => {
                    if (!this.validarArquivoBackup()) {
                        e.preventDefault();
                        this.mostrarToast('Por favor, selecione um arquivo de backup válido', 'danger');
                    } else if (!confirm('ATENÇÃO: Esta ação substituirá todos os dados atuais. Deseja continuar?')) {
                        e.preventDefault();
                    }
                });
            }

            initializeDragAndDrop() {
                const uploadArea = document.querySelector('.upload-area');
                
                uploadArea.addEventListener('dragover', (e) => {
                    e.preventDefault();
                    uploadArea.classList.add('dragover');
                });

                uploadArea.addEventListener('dragleave', () => {
                    uploadArea.classList.remove('dragover');
                });

                uploadArea.addEventListener('drop', (e) => {
                    e.preventDefault();
                    uploadArea.classList.remove('dragover');
                    const files = e.dataTransfer.files;
                    if (files.length > 0) {
                        this.handleFileSelect(files[0]);
                    }
                });
            }

            handleFileSelect(file) {
                if (!file) return;

                // Validar tipo de arquivo
                if (file.name.split('.').pop().toLowerCase() !== 'sql') {
                    this.mostrarToast('Por favor, selecione um arquivo .sql', 'danger');
                    return;
                }

                // Validar tamanho do arquivo (máximo 10MB)
                if (file.size > 10 * 1024 * 1024) {
                    this.mostrarToast('Arquivo muito grande. Tamanho máximo: 10MB', 'danger');
                    return;
                }

                // Atualizar interface
                document.getElementById('fileName').textContent = file.name;
                document.getElementById('fileSize').textContent = this.formatarTamanho(file.size);
                document.getElementById('fileInfo').classList.remove('d-none');
                document.getElementById('btnRestore').disabled = false;

                this.mostrarToast(`Arquivo "${file.name}" selecionado para restauração`, 'success');
            }

            validarArquivoBackup() {
                return document.getElementById('arquivo_backup').files.length > 0;
            }

            visualizarBackup(nomeArquivo) {
                this.mostrarToast(`Visualizando backup: ${nomeArquivo}`, 'info');
                // Em produção, isso abriria uma modal com prévia do backup
            }

            restaurarBackup(nomeArquivo) {
                if (confirm(`Deseja restaurar o backup "${nomeArquivo}"? Esta ação é irreversível.`)) {
                    this.mostrarToast(`Iniciando restauração do backup: ${nomeArquivo}`, 'warning');
                    // Em produção, isso enviaria uma requisição para restaurar o backup
                }
            }

            excluirBackup(nomeArquivo) {
                if (confirm(`Deseja excluir permanentemente o backup "${nomeArquivo}"?`)) {
                    this.mostrarToast(`Excluindo backup: ${nomeArquivo}`, 'info');
                    // Em produção, isso enviaria uma requisição para excluir o backup
                }
            }

            agendarBackup() {
                this.mostrarToast('Abrindo agendador de backups...', 'info');
                // Em produção, isso abriria uma modal de agendamento
            }

            limparBackupsAntigos() {
                if (confirm('Deseja excluir todos os backups com mais de 30 dias?')) {
                    this.mostrarToast('Limpando backups antigos...', 'info');
                    // Em produção, isso executaria a limpeza
                }
            }

            formatarTamanho(bytes) {
                if (bytes === 0) return '0 Bytes';
                const k = 1024;
                const sizes = ['Bytes', 'KB', 'MB', 'GB'];
                const i = Math.floor(Math.log(bytes) / Math.log(k));
                return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
            }

            mostrarToast(mensagem, tipo = 'info', duracao = 5000) {
                const toast = document.createElement('div');
                toast.className = `toast align-items-center text-bg-${tipo} border-0 position-fixed`;
                toast.style.cssText = 'top: 20px; right: 20px; z-index: 9999;';
                toast.innerHTML = `
                    <div class="d-flex">
                        <div class="toast-body">${mensagem}</div>
                        <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
                    </div>
                `;
                
                document.body.appendChild(toast);
                const bsToast = new bootstrap.Toast(toast);
                bsToast.show();
                
                toast.addEventListener('hidden.bs.toast', () => {
                    toast.remove();
                });

                if (duracao > 0) {
                    setTimeout(() => bsToast.hide(), duracao);
                }
            }
        }

        // Inicializar gerenciador de backup
        const backupManager = new BackupManager();

        // Atalhos de teclado
        document.addEventListener('keydown', (e) => {
            if (e.ctrlKey || e.metaKey) {
                switch(e.key) {
                    case 'b':
                        e.preventDefault();
                        document.querySelector('[value="backup_completo"]').closest('form').submit();
                        break;
                    case 'r':
                        e.preventDefault();
                        document.getElementById('arquivo_backup').click();
                        break;
                }
            }
        });

        // Mostrar atalhos disponíveis
        document.addEventListener('keydown', (e) => {
            if (e.key === 'F1') {
                e.preventDefault();
                backupManager.mostrarToast(`
                    <strong>Atalhos do Teclado:</strong><br>
                    Ctrl+B - Backup Completo<br>
                    Ctrl+R - Selecionar Arquivo para Restauração<br>
                    F1 - Ajuda
                `, 'info', 8000);
            }
        });
    </script>
</body>
</html>