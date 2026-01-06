<?php
session_start();
require 'auth.php';
require 'db.php';

// Verificar se o usuário é administrador
requireNivelAcesso('admin');

// Obter ID do log da URL
$log_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$log_id) {
    registrarLog([
        'acao' => 'Tentativa de acesso inválido',
        'descricao' => 'Tentativa de acessar detalhes de log sem ID válido',
        'tipo' => 'seguranca',
        'tabela_afetada' => 'logs'
    ]);
    header("Location: logs.php");
    exit();
}

// Buscar os detalhes do log no banco de dados
$stmt = $mysqli->prepare("
    SELECT l.*, u.nome as usuario_nome 
    FROM logs l 
    LEFT JOIN usuarios u ON l.usuario_id = u.id 
    WHERE l.id = ?
");
$stmt->bind_param("i", $log_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    registrarLog([
        'acao' => 'Tentativa de acesso a log inexistente',
        'descricao' => 'Tentativa de acessar detalhes de log que não existe: ID ' . $log_id,
        'tipo' => 'seguranca',
        'tabela_afetada' => 'logs',
        'registro_id' => $log_id
    ]);
    header("Location: logs.php");
    exit();
}

$log = $result->fetch_assoc();

// Registrar visualização do log
registrarLog([
    'acao' => 'Visualização de log',
    'descricao' => 'Visualizou os detalhes do log ID ' . $log_id,
    'tipo' => 'info',
    'tabela_afetada' => 'logs',
    'registro_id' => $log_id
]);

// Função para formatar dados JSON
function formatarJson($json) {
    if (empty($json)) return '';
    
    $json = htmlspecialchars($json);
    $json = preg_replace('/&quot;/', '"', $json);
    
    if (json_decode($json)) {
        return '<pre>' . json_encode(json_decode($json), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . '</pre>';
    }
    
    return $json;
}
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detalhes do Log - Sistema Mercearia</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/dashboard_admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        .log-details {
            background-color: #fff;
            border-radius: 8px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            margin-bottom: 20px;
        }
        .detail-row {
            display: flex;
            margin-bottom: 15px;
            border-bottom: 1px solid #eee;
            padding-bottom: 15px;
        }
        .detail-label {
            font-weight: 600;
            color: #1a73e8;
            min-width: 150px;
        }
        .detail-value {
            flex: 1;
            word-break: break-word;
        }
        pre {
            background-color: #f5f5f5;
            padding: 10px;
            border-radius: 4px;
            overflow-x: auto;
        }
        .badge {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 12px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
        }
        .badge-info {
            background-color: #e8f0fe;
            color: #1a73e8;
        }
        .badge-warning {
            background-color: #fff3cd;
            color: #856404;
        }
        .badge-error {
            background-color: #f8d7da;
            color: #721c24;
        }
        .badge-security {
            background-color: #d1ecf1;
            color: #0c5460;
        }
        .back-button {
            display: inline-block;
            margin-bottom: 20px;
            color: #1a73e8;
            text-decoration: none;
            font-weight: 500;
        }
        .back-button i {
            margin-right: 5px;
        }
    </style>
</head>
<body>
    <?php include 'includes/header_admin.php'; ?>

    <div class="container">
        <a href="logs.php" class="back-button">
            <i class="fas fa-arrow-left"></i> Voltar para Logs
        </a>
        
        <h1><i class="fas fa-info-circle"></i> Detalhes do Log #<?= $log['id'] ?></h1>
        
        <div class="log-details">
            <div class="detail-row">
                <div class="detail-label">Data/Hora:</div>
                <div class="detail-value"><?= date('d/m/Y H:i:s', strtotime($log['data_log'])) ?></div>
            </div>
            
            <div class="detail-row">
                <div class="detail-label">Tipo:</div>
                <div class="detail-value">
                    <span class="badge badge-<?= $log['tipo'] ?>">
                        <?= ucfirst($log['tipo']) ?>
                    </span>
                </div>
            </div>
            
            <div class="detail-row">
                <div class="detail-label">Ação:</div>
                <div class="detail-value"><?= htmlspecialchars($log['acao']) ?></div>
            </div>
            
            <div class="detail-row">
                <div class="detail-label">Usuário:</div>
                <div class="detail-value">
                    <?= $log['usuario_nome'] ? htmlspecialchars($log['usuario_nome']) . ' (ID: ' . $log['usuario_id'] . ')' : 'Sistema' ?>
                </div>
            </div>
            
            <div class="detail-row">
                <div class="detail-label">IP:</div>
                <div class="detail-value"><?= htmlspecialchars($log['ip']) ?></div>
            </div>
            
            <div class="detail-row">
                <div class="detail-label">User Agent:</div>
                <div class="detail-value"><?= htmlspecialchars($log['user_agent']) ?></div>
            </div>
            
            <div class="detail-row">
                <div class="detail-label">Tabela Afetada:</div>
                <div class="detail-value"><?= $log['tabela_afetada'] ? htmlspecialchars($log['tabela_afetada']) : 'Nenhuma' ?></div>
            </div>
            
            <div class="detail-row">
                <div class="detail-label">ID do Registo:</div>
                <div class="detail-value"><?= $log['registro_id'] ?? 'N/A' ?></div>
            </div>
            
            <div class="detail-row">
                <div class="detail-label">Cliente ID:</div>
                <div class="detail-value"><?= $log['cliente_id'] ?? 'N/A' ?></div>
            </div>
            
            <div class="detail-row">
                <div class="detail-label">Descrição:</div>
                <div class="detail-value"><?= !empty($log['descricao']) ? htmlspecialchars($log['descricao']) : 'Nenhuma descrição fornecida' ?></div>
            </div>
            
            <div class="detail-row">
                <div class="detail-label">Mensagem:</div>
                <div class="detail-value"><?= !empty($log['mensagem']) ? htmlspecialchars($log['mensagem']) : 'Nenhuma mensagem' ?></div>
            </div>
            
            <div class="detail-row">
                <div class="detail-label">Detalhes:</div>
                <div class="detail-value"><?= !empty($log['detalhes']) ? formatarJson($log['detalhes']) : 'Nenhum detalhe adicional' ?></div>
            </div>
            
            <div class="detail-row">
                <div class="detail-label">Data de Registo:</div>
                <div class="detail-value"><?= date('d/m/Y H:i:s', strtotime($log['data_registro'])) ?></div>
            </div>
        </div>
    </div>


    <script src="js/detalhes_log.js"></script>
    
    <?php include 'includes/footer.php'; ?>
</body>
</html>