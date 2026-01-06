<?php
declare(strict_types=1);

/**
 * Dashboard de Gestão de Mesas
 * 
 * @package SistemaRestaurante
 * @author Dombo Dev
 * @version 3.0.0
 */

// =============================================
// CONFIGURAÇÃO INICIAL
// =============================================
session_start();

// Configurações de segurança reforçadas
header('Content-Type: text/html; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Strict-Transport-Security: max-age=31536000; includeSubDomains; preload');
header('Content-Security-Policy: default-src \'self\'; script-src \'self\' https://cdnjs.cloudflare.com \'unsafe-inline\'; style-src \'self\' https://cdnjs.cloudflare.com \'unsafe-inline\'; img-src \'self\' data:; font-src \'self\' https://cdnjs.cloudflare.com; connect-src \'self\'');

// Constantes do sistema
define('STATUS_MESAS', ['livre', 'ocupada', 'reservada', 'manutencao']);
define('TEMPLATES_DIR', __DIR__ . '/../templates');
define('ASSETS_DIR', '/assets');
define('BASE_URL', (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST']);
define('MAX_SESSION_TIME', 1800); // 30 minutos

// =============================================
// VERIFICAÇÃO DE SEGURANÇA E SESSÃO
// =============================================
// Proteção contra session fixation
if (empty($_SESSION['initiated'])) {
    session_regenerate_id(true);
    $_SESSION['initiated'] = true;
}

// Verifica tempo de sessão
if (isset($_SESSION['LAST_ACTIVITY'])) {
    if (time() - $_SESSION['LAST_ACTIVITY'] > MAX_SESSION_TIME) {
        session_unset();
        session_destroy();
        header('Location: /login.php?timeout=1');
        exit();
    }
}
$_SESSION['LAST_ACTIVITY'] = time();

// =============================================
// DEPENDÊNCIAS E AUTOLOAD
// =============================================
require_once __DIR__ . '/../../Conexao-e-Acesso-Seguranca/conexao.php';
require_once __DIR__ . '/../patrao/funcoes.php';

// Verificar conexão com o banco
if ($mysqli->connect_error) {
    error_log('[' . date('Y-m-d H:i:s') . '] Erro de conexão MySQL: ' . $mysqli->connect_error);
    header('HTTP/1.1 503 Service Unavailable');
    die("Sistema temporariamente indisponível. Por favor, tente novamente mais tarde.");
}

// =============================================
// AUTENTICAÇÃO E AUTORIZAÇÃO (DESCOMENTAR PARA PRODUÇÃO)
// =============================================
/*
if (!isset($_SESSION['usuario_id']) || !isset($_SESSION['usuario_nivel'])) {
    $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
    header("Location: /login.php");
    exit();
}

// Níveis de acesso: 1=Funcionário, 2=Gerente, 3=Administrador
if ($_SESSION['usuario_nivel'] < 1) {
    header("HTTP/1.1 403 Forbidden");
    die("Acesso negado. Você não tem permissão para acessar esta página.");
}
*/

// =============================================
// MANIPULAÇÃO DE ERROS
// =============================================
set_error_handler(function($severity, $message, $file, $line) {
    if (!(error_reporting() & $severity)) {
        return;
    }
    throw new ErrorException($message, 0, $severity, $file, $line);
});

register_shutdown_function(function() {
    $error = error_get_last();
    if ($error && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
        error_log("SHUTDOWN ERROR: " . print_r($error, true));
        if (!headers_sent()) {
            http_response_code(500);
            header('Content-Type: text/html; charset=UTF-8');
        }
        echo "<h1>Erro crítico no sistema</h1>";
        echo "<p>Desculpe, ocorreu um erro inesperado. Nossa equipe já foi notificada.</p>";
        
        if (isset($_SESSION['usuario_nivel']) && $_SESSION['usuario_nivel'] >= 3) {
            echo "<div style='background:#f8d7da;padding:1rem;margin:1rem 0;border-radius:5px;'>";
            echo "<h3>Detalhes técnicos (visível apenas para administradores):</h3>";
            echo "<pre>" . htmlspecialchars(print_r($error, true)) . "</pre>";
            echo "</div>";
        }
        exit();
    }
});

// =============================================
// LÓGICA PRINCIPAL
// =============================================
try {
    // Gerar token CSRF com maior segurança
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = base64_encode(random_bytes(32));
    }

    // Carregar dados com cache otimizado
    $dados = [
        'mesas' => buscarMesas($mysqli),
        'estatisticas' => calcularEstatisticasMesas($mysqli),
        'localizacoes' => obterLocalizacoesDisponiveis($mysqli),
        'clientes_frequentes' => obterClientesFrequentes($mysqli, 10),
        'csrf_token' => $_SESSION['csrf_token'],
        'usuario' => [
            'id' => $_SESSION['usuario_id'] ?? 0,
            'nome' => $_SESSION['usuario_nome'] ?? 'Visitante',
            'nivel' => $_SESSION['usuario_nivel'] ?? 0,
            'avatar' => $_SESSION['usuario_avatar'] ?? ASSETS_DIR . '/img/default-avatar.png'
        ],
        'config' => [
            'horario_funcionamento' => '08:00 às 23:00',
            'tempo_maximo_ocupacao' => 120, // minutos
            'versao_sistema' => '3.0.0'
        ]
    ];

} catch (Exception $e) {
    error_log(sprintf(
        "[%s] Erro em %s (linha %d): %s\nStack Trace:\n%s",
        date('Y-m-d H:i:s'),
        $e->getFile(),
        $e->getLine(),
        $e->getMessage(),
        $e->getTraceAsString()
    ));
    
    $mensagemErro = "<h1>Erro no sistema</h1>";
    $mensagemErro .= "<p>Ocorreu um erro ao carregar os dados. Por favor, tente novamente mais tarde.</p>";
    
    if (isset($_SESSION['usuario_nivel']) && $_SESSION['usuario_nivel'] >= 3) {
        $mensagemErro .= "<div class='alert alert-danger'>";
        $mensagemErro .= "<strong>Detalhes:</strong> " . htmlspecialchars($e->getMessage());
        $mensagemErro .= "<pre>" . htmlspecialchars($e->getTraceAsString()) . "</pre>";
        $mensagemErro .= "</div>";
    }
    
    die($mensagemErro);
}

// =============================================
// FUNÇÕES DO SISTEMA (MELHORADAS)
// =============================================

/**
 * Busca mesas ativas com informações de clientes (com cache)
 */
function buscarMesas(mysqli $mysqli): array {
    $query = "SELECT 
                m.id, m.numero, m.capacidade, m.localizacao, m.status, 
                m.hora_ocupacao, m.hora_reserva, m.observacoes,
                c.id AS cliente_id, c.nome AS cliente_nome, 
                c.telefone AS cliente_telefone, c.email AS cliente_email,
                c.observacoes AS cliente_observacoes,
                TIMESTAMPDIFF(MINUTE, m.hora_ocupacao, NOW()) AS minutos_ocupacao
              FROM mesas m 
              LEFT JOIN clientes c ON m.cliente_id = c.id 
              WHERE m.ativa = 1 
              ORDER BY 
                CASE m.status 
                  WHEN 'ocupada' THEN 1
                  WHEN 'reservada' THEN 2
                  WHEN 'manutencao' THEN 3
                  ELSE 4
                END,
                m.numero ASC";
    
    $stmt = $mysqli->prepare($query);
    if (!$stmt) {
        throw new RuntimeException("Erro ao preparar consulta: " . $mysqli->error);
    }
    
    try {
        $stmt->execute();
        $result = $stmt->get_result();
        
        $mesas = [];
        while ($row = $result->fetch_assoc()) {
            // Formatar e validar dados
            $row['capacidade'] = (int)$row['capacidade'];
            $row['status'] = in_array($row['status'], STATUS_MESAS) ? $row['status'] : 'livre';
            
            // Adicionar alerta se tempo de ocupação excedido
            if ($row['status'] === 'ocupada' && $row['minutos_ocupacao'] > 120) {
                $row['alerta_tempo'] = true;
            }
            
            $mesas[] = $row;
        }
        
        return $mesas;
    } finally {
        $stmt->close();
    }
}

/**
 * Calcula estatísticas gerais das mesas (otimizado)
 */
function calcularEstatisticasMesas(mysqli $mysqli): array {
    $query = "SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN status = 'ocupada' THEN 1 ELSE 0 END) as ocupadas,
                SUM(CASE WHEN status = 'reservada' THEN 1 ELSE 0 END) as reservadas,
                SUM(CASE WHEN status = 'manutencao' THEN 1 ELSE 0 END) as manutencao,
                SUM(CASE WHEN status = 'livre' THEN 1 ELSE 0 END) as livres,
                SUM(capacidade) as lugares_total,
                SUM(CASE WHEN status = 'ocupada' THEN capacidade ELSE 0 END) as lugares_ocupados,
                AVG(CASE WHEN status = 'ocupada' THEN TIMESTAMPDIFF(MINUTE, hora_ocupacao, NOW()) ELSE NULL END) as tempo_medio_ocupacao
              FROM mesas
              WHERE ativa = 1";
    
    $stmt = $mysqli->prepare($query);
    if (!$stmt) {
        throw new RuntimeException("Erro ao preparar consulta: " . $mysqli->error);
    }
    
    try {
        $stmt->execute();
        $result = $stmt->get_result();
        
        $stats = $result->fetch_assoc() ?: [
            'total' => 0,
            'ocupadas' => 0,
            'reservadas' => 0,
            'manutencao' => 0,
            'livres' => 0,
            'lugares_total' => 0,
            'lugares_ocupados' => 0,
            'tempo_medio_ocupacao' => 0
        ];
        
        // Calcular porcentagens e formatar
        $stats['taxa_ocupacao'] = $stats['total'] > 0 ? 
            round(($stats['ocupadas'] / $stats['total']) * 100, 2) : 0;
        
        $stats['taxa_lugares'] = $stats['lugares_total'] > 0 ? 
            round(($stats['lugares_ocupados'] / $stats['lugares_total']) * 100, 2) : 0;
        
        $stats['tempo_medio_ocupacao'] = round((float)$stats['tempo_medio_ocupacao']);
        
        return $stats;
    } finally {
        $stmt->close();
    }
}

/**
 * Obtém localizações disponíveis para filtro (com cache)
 */
function obterLocalizacoesDisponiveis(mysqli $mysqli): array {
    $query = "SELECT DISTINCT localizacao 
              FROM mesas 
              WHERE localizacao IS NOT NULL 
                AND localizacao != '' 
                AND ativa = 1
              ORDER BY localizacao";
    
    $stmt = $mysqli->prepare($query);
    if (!$stmt) {
        throw new RuntimeException("Erro ao preparar consulta: " . $mysqli->error);
    }
    
    try {
        $stmt->execute();
        $result = $stmt->get_result();
        
        $localizacoes = [];
        while ($row = $result->fetch_assoc()) {
            $localizacoes[] = $row['localizacao'];
        }
        
        return $localizacoes;
    } finally {
        $stmt->close();
    }
}

/**
 * Obtém clientes mais frequentes (com limite configurável)
 */
function obterClientesFrequentes(mysqli $mysqli, int $limit = 5): array {
    if ($limit < 1 || $limit > 20) {
        $limit = 5; // Valor padrão seguro
    }
    
    $query = "SELECT 
                c.id, c.nome, c.telefone, c.email,
                COUNT(*) as visitas,
                MAX(m.hora_ocupacao) as ultima_visita
              FROM clientes c
              JOIN mesas m ON c.id = m.cliente_id
              WHERE m.status IN ('ocupada', 'reservada')
                AND m.hora_ocupacao >= DATE_SUB(NOW(), INTERVAL 3 MONTH)
              GROUP BY c.id
              ORDER BY visitas DESC, ultima_visita DESC
              LIMIT ?";
    
    $stmt = $mysqli->prepare($query);
    if (!$stmt) {
        throw new RuntimeException("Erro ao preparar consulta: " . $mysqli->error);
    }
    
    try {
        $stmt->bind_param('i', $limit);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $clientes = [];
        while ($row = $result->fetch_assoc()) {
            $row['visitas'] = (int)$row['visitas'];
            $clientes[] = $row;
        }
        
        return $clientes;
    } finally {
        $stmt->close();
    }
}

/**
 * Escapa dados para saída HTML de forma segura
 */
function escape($data): string {
    if (is_array($data)) {
        return htmlspecialchars(json_encode($data, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP), ENT_QUOTES, 'UTF-8');
    }
    if (is_object($data)) {
        return htmlspecialchars(json_encode($data, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP), ENT_QUOTES, 'UTF-8');
    }
    return htmlspecialchars((string)$data, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

/**
 * Formata data/hora para exibição com fuso horário
 */
function formatarDataHora(?string $dataHora, bool $incluirData = true): string {
    if (empty($dataHora)) {
        return 'N/A';
    }
    
    try {
        $date = new DateTime($dataHora, new DateTimeZone('America/Sao_Paulo'));
        return $incluirData ? 
            $date->format('d/m/Y H:i') : 
            $date->format('H:i');
    } catch (Exception $e) {
        error_log("Erro ao formatar data: " . $e->getMessage());
        return 'Data inválida';
    }
}


/**
 * Calcula estatísticas gerais das mesas
 */
function calcularEstatisticas(): array {
    $db = getDB();
    
    $query = "SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN status = 'ocupada' THEN 1 ELSE 0 END) as ocupadas,
                SUM(CASE WHEN status = 'reservada' THEN 1 ELSE 0 END) as reservadas,
                SUM(CASE WHEN status = 'manutencao' THEN 1 ELSE 0 END) as manutencao,
                SUM(CASE WHEN status = 'livre' THEN 1 ELSE 0 END) as livres,
                SUM(capacidade) as lugares_total,
                SUM(CASE WHEN status = 'ocupada' THEN capacidade ELSE 0 END) as lugares_ocupados,
                AVG(CASE WHEN status = 'ocupada' THEN TIMESTAMPDIFF(MINUTE, hora_ocupacao, NOW()) ELSE NULL END) as tempo_medio_ocupacao
              FROM mesas
              WHERE ativa = 1";
    
    $stmt = $db->prepare($query);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $stats = $result->fetch_assoc() ?: [
        'total' => 0,
        'ocupadas' => 0,
        'reservadas' => 0,
        'manutencao' => 0,
        'livres' => 0,
        'lugares_total' => 0,
        'lugares_ocupados' => 0,
        'tempo_medio_ocupacao' => 0
    ];
    
    $stats['taxa_ocupacao'] = $stats['total'] > 0 ? 
        round(($stats['ocupadas'] / $stats['total']) * 100, 2) : 0;
    
    $stats['taxa_lugares'] = $stats['lugares_total'] > 0 ? 
        round(($stats['lugares_ocupados'] / $stats['lugares_total']) * 100, 2) : 0;
    
    $stats['tempo_medio_ocupacao'] = round((float)$stats['tempo_medio_ocupacao']);
    
    return $stats;
}

// Rotas da API

// Definir $method e $action a partir da requisição
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$action = '';
if (isset($_GET['action'])) {
    $action = $_GET['action'];
} elseif (isset($_POST['action'])) {
    $action = $_POST['action'];
} else {
    // Tentar extrair da URL (ex: /api/mesas/listar)
    $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    $parts = explode('/', trim($path, '/'));
    // Espera-se algo como .../api/mesas/{action}
    if (count($parts) >= 4) {
        $action = $parts[3];
    }
}

switch ("$method:$action") {
    case 'GET:listar':
        $response = ['success' => true, 'data' => buscarMesas($mysqli)];
        break;
        
    case 'GET:estatisticas':
        $response = ['success' => true, 'data' => calcularEstatisticasMesas($mysqli)];
        break;
        
    case 'POST:ocupar':
        $data = json_decode(file_get_contents('php://input'), true);
        // validarDadosOcupacao($data); // Função não definida neste trecho, comentar ou implementar
        // $response = ['success' => true, 'data' => ocuparMesa($data)]; // Função não definida neste trecho, comentar ou implementar
        $response = ['success' => false, 'message' => 'Função ocuparMesa não implementada'];
        break;
        
    // Outras rotas...
        
    default:
        http_response_code(404);
        $response = ['success' => false, 'message' => 'Endpoint não encontrado'];
}

echo json_encode($response);

    // Outras funções auxiliares...
    // =============================================
    // VIEW/TEMPLATE (MELHORADO)
    // =============================================
?>
<!DOCTYPE html>
<html lang="pt-BR" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Sistema de gestão de mesas para restaurantes - v<?= escape($dados['config']['versao_sistema']) ?>">
    <meta name="author" content="Dombo Dev">
    
    <title>Gestão de Mesas - Dashboard</title>
    
    <!-- Favicon e Web App -->
    <link rel="icon" href="<?= ASSETS_DIR ?>/favicon.ico" type="image/x-icon">
    <link rel="apple-touch-icon" href="<?= ASSETS_DIR ?>/img/icon-192.png">
    <meta name="theme-color" content="#ffffff">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    
    <!-- CSS Principal -->
    <link rel="stylesheet" href="<?= ASSETS_DIR ?>/css/mesas.min.css?v=<?= $dados['config']['versao_sistema'] ?>">
    <link rel="stylesheet" href="<?= ASSETS_DIR ?>/css/responsive.css?v=<?= $dados['config']['versao_sistema'] ?>">
    
    <!-- Font Awesome (local fallback) -->
    <link rel="stylesheet" href="<?= ASSETS_DIR ?>/css/fontawesome.min.css">
    <script>
    if(typeof FontAwesome === 'undefined') {
        document.write('<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">');
    }
    </script>
    
    <!-- Google Fonts (com fallback) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../../../CSS/mesa.css">
    <link rel="stylesheet" href="../../../CSS/mesa1.css">
    <link rel="stylesheet" href="../../../CSS/mesass1.css">
    <link rel="stylesheet" href="../../../CSS/inserir_mesa.css">
    <style>
    body {
        font-family: 'Roboto', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
    }
    </style>
    
    <!-- Preload de recursos críticos -->
    <link rel="preload" href="<?= ASSETS_DIR ?>/js/mesas.min.js" as="script">
    <link rel="preload" href="<?= ASSETS_DIR ?>/img/loading.gif" as="image">
</head>
<body class="dashboard">
    <!-- Barra de Navegação -->
    <header class="navbar">
        <div class="navbar-brand">
            <h1>
                <i class="fas fa-utensils"></i>
                Sistema Restaurante
            </h1>
        </div>
        <div class="navbar-user">
            <img src="<?= escape($dados['usuario']['avatar']) ?>" alt="Avatar" class="user-avatar">
            <span class="user-name"><?= escape($dados['usuario']['nome']) ?></span>
            <div class="user-menu">
                <a href="/perfil"><i class="fas fa-user"></i> Perfil</a>
                <a href="/logout"><i class="fas fa-sign-out-alt"></i> Sair</a>
            </div>
        </div>
    </header>
    
    <!-- Conteúdo Principal -->
    <main class="container">
        <section class="card tables-card">
            <div class="card-header">
                <h2>
                    <i class="fas fa-chair"></i> 
                    Status das Mesas
                    <span class="badge bg-primary"><?= escape($dados['estatisticas']['total']) ?></span>
                </h2>
                
                <div class="header-badges">
                    <span class="badge bg-danger" title="Mesas ocupadas">
                        <i class="fas fa-user-clock"></i>
                        <?= escape($dados['estatisticas']['ocupadas']) ?>
                        <small>(<?= escape($dados['estatisticas']['taxa_ocupacao']) ?>%)</small>
                    </span>
                    <span class="badge bg-warning" title="Mesas reservadas">
                        <i class="fas fa-calendar-check"></i>
                        <?= escape($dados['estatisticas']['reservadas']) ?>
                    </span>
                    <span class="badge bg-info" title="Em manutenção">
                        <i class="fas fa-tools"></i>
                        <?= escape($dados['estatisticas']['manutencao']) ?>
                    </span>
                    <span class="badge bg-success" title="Mesas livres">
                        <i class="fas fa-check-circle"></i>
                        <?= escape($dados['estatisticas']['livres']) ?>
                    </span>
                    <span class="badge bg-secondary" title="Tempo médio de ocupação">
                        <i class="fas fa-stopwatch"></i>
                        <?= escape($dados['estatisticas']['tempo_medio_ocupacao']) ?> min
                    </span>
                </div>
            </div>
            
            <div class="card-body">
                <div class="tables-controls">
                    <div class="search-box">
                        <input type="search" id="tableSearch" placeholder="Buscar mesa..." 
                               aria-label="Buscar mesa" autocomplete="off">
                        <button type="button" class="search-icon" aria-label="Buscar">
                            <i class="fas fa-search"></i>
                        </button>
                    </div>
                    
                    <div class="btn-group">
                        <?php if ($dados['usuario']['nivel'] >= 2): ?>
                            <button class="btn btn-primary" id="addTableBtn" aria-label="Adicionar mesa">
                                <i class="fas fa-plus"></i> Adicionar Mesa
                            </button>
                        <?php endif; ?>
                        <button class="btn btn-secondary" id="refreshTablesBtn" title="Atualizar" aria-label="Atualizar">
                            <i class="fas fa-sync-alt"></i>
                        </button>
                        <button class="btn btn-info" id="filterBtn" title="Filtrar" aria-label="Filtrar">
                            <i class="fas fa-filter"></i>
                        </button>
                        <button class="btn btn-dark" id="viewToggleBtn" title="Alternar visualização" aria-label="Alternar visualização">
                            <i class="fas fa-th"></i>
                        </button>
                    </div>
                </div>
                
                <!-- Filtros Avançados -->
                <div class="advanced-filters collapse" id="advancedFilters">
                    <div class="filter-row">
                        <div class="filter-group">
                            <label for="statusFilter">Status:</label>
                            <select id="statusFilter" class="form-control">
                                <option value="">Todos</option>
                                <?php foreach (STATUS_MESAS as $status): ?>
                                    <option value="<?= escape($status) ?>"><?= ucfirst(escape($status)) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="filter-group">
                            <label for="locationFilter">Localização:</label>
                            <select id="locationFilter" class="form-control">
                                <option value="">Todas</option>
                                <?php foreach ($dados['localizacoes'] as $local): ?>
                                    <option value="<?= escape($local) ?>"><?= escape($local) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="filter-group">
                            <label for="capacityFilter">Capacidade:</label>
                            <select id="capacityFilter" class="form-control">
                                <option value="">Qualquer</option>
                                <option value="1">1 pessoa</option>
                                <option value="2">2 pessoas</option>
                                <option value="4">4 pessoas</option>
                                <option value="6">6+ pessoas</option>
                            </select>
                        </div>
                        
                        <button class="btn btn-sm btn-outline-secondary" id="resetFilters">
                            <i class="fas fa-times"></i> Limpar Filtros
                        </button>
                    </div>
                </div>
                
                <!-- Lista de Mesas -->
                <div class="tables-grid" id="tablesGrid">
                    <?php if (empty($dados['mesas'])): ?>
                        <div class="empty-state">
                            <i class="fas fa-table"></i>
                            <p>Nenhuma mesa cadastrada</p>
                            <?php if ($dados['usuario']['nivel'] >= 2): ?>
                                <button class="btn btn-primary" id="addFirstTableBtn">
                                    <i class="fas fa-plus"></i> Adicionar Primeira Mesa
                                </button>
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <?php foreach ($dados['mesas'] as $mesa): ?>
                            <div class="table-item status-<?= escape($mesa['status']) ?><?= isset($mesa['alerta_tempo']) ? ' alerta-tempo' : '' ?>" 
                                 data-id="<?= escape($mesa['id']) ?>"
                                 data-number="<?= escape($mesa['numero']) ?>"
                                 data-status="<?= escape($mesa['status']) ?>"
                                 data-location="<?= escape($mesa['localizacao']) ?>"
                                 data-capacity="<?= escape($mesa['capacidade']) ?>"
                                 aria-labelledby="table-<?= escape($mesa['id']) ?>-label">
                                <div class="table-header">
                                    <div class="table-number" id="table-<?= escape($mesa['id']) ?>-label">
                                        <?= escape($mesa['numero']) ?>
                                        <?php if (isset($mesa['alerta_tempo'])): ?>
                                            <span class="alerta-icon" title="Tempo de ocupação excedido">
                                                <i class="fas fa-exclamation-triangle"></i>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="table-status-badge">
                                        <?= ucfirst(escape($mesa['status'])) ?>
                                    </div>
                                </div>
                                
                                <div class="table-info">
                                    <?php if (in_array($mesa['status'], ['ocupada', 'reservada'])): ?>
                                        <div class="table-client-info">
                                            <i class="fas fa-user"></i>
                                            <span><?= escape($mesa['cliente_nome'] ?? 'Sem nome') ?></span>
                                        </div>
                                        <div class="table-time-info">
                                            <i class="far fa-clock"></i>
                                            <span>
                                                <?= formatarDataHora(
                                                    $mesa['status'] === 'ocupada' ? 
                                                    $mesa['hora_ocupacao'] : 
                                                    $mesa['hora_reserva'], 
                                                    false
                                                ) ?>
                                            </span>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <div class="table-meta">
                                        <span>
                                            <i class="fas fa-users"></i>
                                            <?= escape($mesa['capacidade']) ?> pessoa<?= $mesa['capacidade'] > 1 ? 's' : '' ?>
                                        </span>
                                        <span>
                                            <i class="fas fa-map-marker-alt"></i>
                                            <?= escape($mesa['localizacao'] ?? 'Não especificada') ?>
                                        </span>
                                    </div>
                                </div>
                                
                                <div class="table-actions">
                                    <?php if ($mesa['status'] === 'ocupada'): ?>
                                        <button class="btn btn-sm btn-success btn-free-table" 
                                                data-table="<?= escape($mesa['id']) ?>"
                                                title="Liberar mesa"
                                                aria-label="Liberar mesa <?= escape($mesa['numero']) ?>">
                                            <i class="fas fa-door-open"></i>
                                        </button>
                                        <button class="btn btn-sm btn-warning btn-extend-time" 
                                                data-table="<?= escape($mesa['id']) ?>"
                                                title="Prorrogar tempo"
                                                aria-label="Prorrogar tempo mesa <?= escape($mesa['numero']) ?>">
                                            <i class="fas fa-clock"></i>
                                        </button>
                                    <?php elseif ($mesa['status'] === 'reservada'): ?>
                                        <button class="btn btn-sm btn-success btn-confirm-reservation" 
                                                data-table="<?= escape($mesa['id']) ?>"
                                                title="Confirmar reserva"
                                                aria-label="Confirmar reserva mesa <?= escape($mesa['numero']) ?>">
                                            <i class="fas fa-user-check"></i>
                                        </button>
                                        <button class="btn btn-sm btn-danger btn-cancel-reservation" 
                                                data-table="<?= escape($mesa['id']) ?>"
                                                title="Cancelar reserva"
                                                aria-label="Cancelar reserva mesa <?= escape($mesa['numero']) ?>">
                                            <i class="fas fa-calendar-times"></i>
                                        </button>
                                    <?php elseif ($mesa['status'] === 'manutencao'): ?>
                                        <button class="btn btn-sm btn-success btn-activate-table" 
                                                data-table="<?= escape($mesa['id']) ?>"
                                                title="Ativar mesa"
                                                aria-label="Ativar mesa <?= escape($mesa['numero']) ?>">
                                            <i class="fas fa-check"></i>
                                        </button>
                                    <?php else: ?>
                                        <button class="btn btn-sm btn-primary btn-occupy-table" 
                                                data-table="<?= escape($mesa['id']) ?>"
                                                title="Ocupar mesa"
                                                aria-label="Ocupar mesa <?= escape($mesa['numero']) ?>">
                                            <i class="fas fa-user-plus"></i>
                                        </button>
                                        <button class="btn btn-sm btn-warning btn-reserve-table" 
                                                data-table="<?= escape($mesa['id']) ?>"
                                                title="Reservar mesa"
                                                aria-label="Reservar mesa <?= escape($mesa['numero']) ?>">
                                            <i class="fas fa-calendar-plus"></i>
                                        </button>
                                    <?php endif; ?>
                                    
                                    <?php if ($dados['usuario']['nivel'] >= 2): ?>
                                        <button class="btn btn-sm btn-info btn-edit-table" 
                                                data-table="<?= escape($mesa['id']) ?>"
                                                title="Editar mesa"
                                                aria-label="Editar mesa <?= escape($mesa['numero']) ?>">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <?php if ($mesa['status'] !== 'manutencao'): ?>
                                            <button class="btn btn-sm btn-dark btn-maintenance-table" 
                                                    data-table="<?= escape($mesa['id']) ?>"
                                                    title="Colocar em manutenção"
                                                    aria-label="Colocar mesa <?= escape($mesa['numero']) ?> em manutenção">
                                                <i class="fas fa-tools"></i>
                                            </button>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                    
                                    <button class="btn btn-sm btn-secondary btn-table-details" 
                                            data-table="<?= escape($mesa['id']) ?>"
                                            title="Detalhes"
                                            aria-label="Ver detalhes mesa <?= escape($mesa['numero']) ?>">
                                        <i class="fas fa-info-circle"></i>
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="card-footer">
                <?php if ($dados['usuario']['nivel'] >= 3): ?>
                    <a href="/admin/mesas/gerenciamento" class="btn btn-link">
                        <i class="fas fa-cog"></i> Gerenciamento Completo
                    </a>
                    <button class="btn btn-link" id="reportsBtn">
                        <i class="fas fa-chart-bar"></i> Relatórios
                    </button>
                <?php endif; ?>
                <button class="btn btn-link" id="exportTablesBtn">
                    <i class="fas fa-file-export"></i> Exportar Dados
                </button>
                <span class="system-version">
                    v<?= escape($dados['config']['versao_sistema']) ?>
                </span>
            </div>
        </section>
    </main>

    <!-- Modais -->
    <div id="modals-container"></div>

    <!-- JavaScript -->
    <script src="<?= ASSETS_DIR ?>/js/jquery-3.6.0.min.js"></script>
    <script src="<?= ASSETS_DIR ?>/js/xlsx.full.min.js"></script>
    <script src="<?= ASSETS_DIR ?>/js/mesas.min.js?v=<?= $dados['config']['versao_sistema'] ?>"></script>
    <script src="../../../JS/mesas.min.js"></script>
    
    <!-- Inicialização do Sistema -->
    <script>
    document.addEventListener('DOMContentLoaded', () => {
        Mesas.init({
            apiUrl: '<?= BASE_URL ?>/api/mesas',
            csrfToken: '<?= escape($dados['csrf_token']) ?>',
            userLevel: <?= (int)$dados['usuario']['nivel'] ?>,
            maxOccupationTime: <?= (int)$dados['config']['tempo_maximo_ocupacao'] ?>,
            openingHours: '<?= escape($dados['config']['horario_funcionamento']) ?>',
            frequentClients: <?= json_encode($dados['clientes_frequentes']) ?>,
            statusColors: {
                livre: '#28a745',
                ocupada: '#dc3545',
                reservada: '#ffc107',
                manutencao: '#17a2b8'
            },
            features: {
                maintenance: true,
                timeExtension: true,
                reports: <?= $dados['usuario']['nivel'] >= 3 ? 'true' : 'false' ?>
            }
        });
    });
    </script>
    
    <!-- Fallback para CDNs -->
    <script>
    if(typeof jQuery === 'undefined') {
        document.write('<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"><\/script>');
    }
    if(typeof XLSX === 'undefined') {
        document.write('<script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"><\/script>');
    }
    </script>

<script>

class MesaManager {
    constructor(config) {
        this.config = config;
        this.state = {
            mesas: [],
            filtros: {
                status: '',
                localizacao: '',
                capacidade: ''
            }
        };
        this.init();
    }

    init() {
        this.setupTheme();
        this.setupEventListeners();
        this.loadInitialData();
        this.setupAutoRefresh();
    }

    setupTheme() {
        const themeToggle = document.getElementById('themeToggle');
        const currentTheme = localStorage.getItem('theme') || 'light';
        
        document.documentElement.setAttribute('data-theme', currentTheme);
        
        if(themeToggle) {
            themeToggle.checked = currentTheme === 'dark';
            themeToggle.addEventListener('change', (e) => {
                const theme = e.target.checked ? 'dark' : 'light';
                document.documentElement.setAttribute('data-theme', theme);
                localStorage.setItem('theme', theme);
            });
        }
    }

    async loadInitialData() {
        try {
            this.showLoading(true);
            const [mesas, estatisticas] = await Promise.all([
                this.fetchMesas(),
                this.fetchEstatisticas()
            ]);
            
            this.state.mesas = mesas;
            this.renderTables();
            this.updateStats(estatisticas);
        } catch (error) {
            this.showError('Falha ao carregar dados iniciais', error);
        } finally {
            this.showLoading(false);
        }
    }

    async fetchMesas() {
        const response = await this.apiRequest('GET', 'listar');
        return response.data;
    }

    async fetchEstatisticas() {
        const response = await this.apiRequest('GET', 'estatisticas');
        return response.data;
    }

    async apiRequest(method, action, data = {}) {
        const headers = {
            'Content-Type': 'application/json',
            'X-CSRF-Token': this.config.csrfToken
        };
        
        const response = await fetch(`${this.config.apiUrl}/${action}`, {
            method,
            headers,
            body: method !== 'GET' ? JSON.stringify(data) : null
        });
        
        if (!response.ok) {
            const errorData = await response.json().catch(() => ({}));
            throw new Error(errorData.message || 'Erro na requisição');
        }
        
        return await response.json();
    }

    renderTables() {
        const filteredTables = this.applyFilters();
        const grid = document.getElementById('tablesGrid');
        
        if (filteredTables.length === 0) {
            grid.innerHTML = this.createEmptyState();
            return;
        }
        
        grid.innerHTML = filteredTables.map(table => this.createTableCard(table)).join('');
    }

    applyFilters() {
        return this.state.mesas.filter(table => {
            const matchesStatus = !this.state.filtros.status || table.status === this.state.filtros.status;
            const matchesLocation = !this.state.filtros.localizacao || table.localizacao === this.state.filtros.localizacao;
            const matchesCapacity = !this.state.filtros.capacidade || (
                this.state.filtros.capacidade === '6' ? table.capacidade >= 6 : table.capacidade == this.state.filtros.capacidade
            );
            
            return matchesStatus && matchesLocation && matchesCapacity;
        });
    }

    createTableCard(table) {
        const statusClass = `status-${table.status}`;
        const alertClass = table.alerta_tempo ? 'alerta-tempo' : '';
        
        return `
            <div class="table-item ${statusClass} ${alertClass}" 
                 data-id="${table.id}"
                 data-number="${table.numero}"
                 data-status="${table.status}"
                 data-location="${table.localizacao || ''}"
                 data-capacity="${table.capacidade}">
                <!-- Conteúdo do card -->
            </div>
        `;
    }

    // Métodos restantes...
}

// Inicialização
document.addEventListener('DOMContentLoaded', () => {
    if (!window.mesaConfig) {
        console.error('Configuração do MesaManager não encontrada');
        return;
    }
    
    window.mesaApp = new MesaManager(window.mesaConfig);
});


</script>

</body>
</html>