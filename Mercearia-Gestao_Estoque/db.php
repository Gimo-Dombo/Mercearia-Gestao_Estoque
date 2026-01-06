<?php
// Definir modo de debug (ajuste para true em desenvolvimento, false em produção)
if (!defined('DEBUG_MODE')) {
    define('DEBUG_MODE', false);
}
// Definir modo de desenvolvimento (ajuste para true em desenvolvimento, false em produção)
if (!defined('DEVELOPMENT')) {
    define('DEVELOPMENT', false);
}
// Verifica se as constantes já foram definidas
if (!defined('DB_HOST')) {
    define('DB_HOST', 'localhost');
}

if (!defined('DB_USER')) {
    define('DB_USER', 'root');
}

if (!defined('DB_PASS')) {
    define('DB_PASS', '230213jd');
}

if (!defined('DB_NAME')) {
    define('DB_NAME', 'xhalunga_business');
}

// Conexão com o banco de dados
try {
    $mysqli = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    
    if ($mysqli->connect_error) {
        throw new Exception("Erro na conexão: " . $mysqli->connect_error);
    }
    
    // Configurações otimizadas
    $mysqli->set_charset("utf8mb4");
    $mysqli->options(MYSQLI_OPT_CONNECT_TIMEOUT, 10);
    $mysqli->options(MYSQLI_OPT_READ_TIMEOUT, 30);
    $mysqli->options(MYSQLI_INIT_COMMAND, "SET time_zone = '+02:00'");
    
} catch (Exception $e) {
    // Log de erro em produção (substituir por sistema de logs real)
    error_log("[" . date('Y-m-d H:i:s') . "] Erro de conexão DB: " . $e->getMessage());
    
    // Mensagem amigável para o usuário
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $_SESSION['db_error'] = "Sistema temporariamente indisponível. Por favor, tente novamente em alguns instantes.";
    
    // Página de manutenção amigável
    ?>
    <!DOCTYPE html>
    <html lang="pt">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Sistema em Manutenção - Mercearia Xhalunga Inc.</title>
        <style>
            body {
                font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                display: flex;
                justify-content: center;
                align-items: center;
                min-height: 100vh;
                margin: 0;
                padding: 20px;
            }
            .maintenance-container {
                background: rgba(255, 255, 255, 0.95);
                padding: 40px;
                border-radius: 20px;
                box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
                text-align: center;
                max-width: 500px;
                width: 100%;
                animation: fadeIn 0.5s ease-out;
            }
            @keyframes fadeIn {
                from { opacity: 0; transform: translateY(-20px); }
                to { opacity: 1; transform: translateY(0); }
            }
            .logo {
                font-size: 2.5rem;
                color: #1a73e8;
                margin-bottom: 20px;
                font-weight: bold;
            }
            h1 {
                color: #202124;
                margin-bottom: 15px;
            }
            p {
                color: #5f6368;
                line-height: 1.6;
                margin-bottom: 25px;
            }
            .status {
                background: #f8f9fa;
                padding: 15px;
                border-radius: 10px;
                margin: 20px 0;
                border-left: 4px solid #fbbc05;
            }
            .retry-button {
                background: #1a73e8;
                color: white;
                border: none;
                padding: 15px 30px;
                border-radius: 10px;
                font-size: 1rem;
                cursor: pointer;
                transition: all 0.3s;
                font-weight: bold;
                display: inline-flex;
                align-items: center;
                gap: 10px;
            }
            .retry-button:hover {
                background: #0d47a1;
                transform: translateY(-2px);
                box-shadow: 0 10px 20px rgba(26, 115, 232, 0.3);
            }
            .contact {
                margin-top: 25px;
                font-size: 0.9rem;
                color: #5f6368;
            }
            .contact a {
                color: #1a73e8;
                text-decoration: none;
                font-weight: bold;
            }
            .contact a:hover {
                text-decoration: underline;
            }
        </style>
    </head>
    <body>
        <div class="maintenance-container">
            <div class="logo">🛒 Xhalunga Inc.</div>
            <h1>⏳ Sistema em Manutenção</h1>
            <p>Estamos realizando melhorias no sistema para oferecer uma experiência ainda melhor.</p>
            
            <div class="status">
                <p><strong>Status:</strong> Manutenção técnica</p>
                <p><strong>Previsão:</strong> Alguns minutos</p>
            </div>
            
            <p>Por favor, aguarde um momento e tente novamente.</p>
            
            <button class="retry-button" onclick="window.location.reload()">
                🔄 Tentar Novamente
            </button>
            
            <div class="contact">
                <p>Para suporte urgente:</p>
                <p>📞 <a href="tel:+258848860487">+258 84 886 0487</a></p>
                <p>📍 Maputo, Mozambique</p>
            </div>
            
            <div style="margin-top: 20px; font-size: 0.8rem; color: #999;">
                <p>ID do Erro: DB_<?php echo date('YmdHis'); ?></p>
            </div>
        </div>
        
        <script>
            // Auto-refresh após 30 segundos
            setTimeout(() => {
                window.location.reload();
            }, 30000);
            
            // Monitorar status da conexão
            document.addEventListener('DOMContentLoaded', function() {
                console.log('Sistema em modo de manutenção - Xhalunga Inc.');
            });
        </script>
    </body>
    </html>
    <?php
    exit();
}

// Função para executar queries com tratamento de erros - VERSÃO CORRIGIDA

function executeQuery($mysqli, $sql, $params = [], $types = '') {
    try {
        // Verificar se mysqli é válido
        if (!$mysqli || !($mysqli instanceof mysqli)) {
            throw new Exception("Conexão com banco de dados inválida");
        }
        
        // Verificar se a query é uma string válida
        if (!is_string($sql) || empty(trim($sql))) {
            throw new Exception("Query SQL inválida ou vazia");
        }
        
        if (!empty($params)) {
            $stmt = $mysqli->prepare($sql);
            if (!$stmt) {
                throw new Exception("Erro ao preparar query: " . $mysqli->error);
            }
            
            if (!empty($types) && !empty($params)) {
                $stmt->bind_param($types, ...$params);
            }
            
            $result = $stmt->execute();
            if (!$result) {
                throw new Exception("Erro ao executar query: " . $stmt->error);
            }
            
            // Para SELECT, retornar resultado
            if (stripos($sql, 'SELECT') === 0) {
                $resultSet = $stmt->get_result();
                if (!$resultSet) {
                    // Se não houver resultados, retornar array vazio
                    $stmt->close();
                    return [];
                }
                $data = $resultSet->fetch_all(MYSQLI_ASSOC);
                $stmt->close();
                return is_array($data) ? $data : [];
            }
            
            $affectedRows = $stmt->affected_rows;
            $insertId = $stmt->insert_id;
            $stmt->close();
            
            return [
                'affected_rows' => $affectedRows,
                'insert_id' => $insertId,
                'success' => true
            ];
        } else {
            $result = $mysqli->query($sql);
            if (!$result) {
                throw new Exception("Erro na query: " . $mysqli->error);
            }
            
            // Para SELECT, retornar resultado
            if (stripos($sql, 'SELECT') === 0) {
                $data = [];
                while ($row = $result->fetch_assoc()) {
                    $data[] = $row;
                }
                $result->free();
                return is_array($data) ? $data : [];
            }
            
            return [
                'affected_rows' => $mysqli->affected_rows,
                'insert_id' => $mysqli->insert_id,
                'success' => true
            ];
        }
    } catch (Exception $e) {
        error_log("[" . date('Y-m-d H:i:s') . "] Erro de query: " . $e->getMessage() . " | SQL: " . $sql);
        
        // Em ambiente de desenvolvimento, mostrar erro
        if (defined('DEVELOPMENT') && DEVELOPMENT === true) {
            die("Erro de banco de dados: " . $e->getMessage() . "<br>SQL: " . htmlspecialchars($sql));
        }
        
        // Retornar array vazio para SELECT queries em caso de erro
        if (stripos($sql, 'SELECT') === 0) {
            return [];
        }
        
        return [
            'success' => false,
            'error' => 'Erro ao processar operação. Tente novamente.',
            'error_code' => 'QUERY_ERROR'
        ];
    }
}

// Verificar e otimizar tabelas periodicamente
function checkAndOptimizeTables($mysqli) {
    $lastCheckFile = __DIR__ . '/.last_table_check';
    $lastCheckTime = file_exists($lastCheckFile) ? (int)file_get_contents($lastCheckFile) : 0;
    $currentTime = time();
    
    // Verificar a cada 24 horas
    if ($currentTime - $lastCheckTime > 86400) {
        try {
            // Verificar integridade das tabelas principais
            $importantTables = ['configuracoes', 'usuarios', 'produtos', 'vendas', 'categorias'];
            
            foreach ($importantTables as $table) {
                $result = $mysqli->query("CHECK TABLE `$table` QUICK");
                if ($result) {
                    while ($row = $result->fetch_assoc()) {
                        if ($row['Msg_type'] === 'Error') {
                            error_log("[" . date('Y-m-d H:i:s') . "] Erro na tabela $table: " . $row['Msg_text']);
                            
                            // Tentar reparar se encontrar erro
                            $mysqli->query("REPAIR TABLE `$table`");
                        }
                    }
                    $result->free();
                }
            }
            
            // Otimizar tabelas que podem estar fragmentadas
            $mysqli->query("OPTIMIZE TABLE configuracoes");
            
            file_put_contents($lastCheckFile, (string)$currentTime);
            
        } catch (Exception $e) {
            error_log("[" . date('Y-m-d H:i:s') . "] Erro na verificação de tabelas: " . $e->getMessage());
        }
    }
}

// Criar tabela de configurações se não existir com estrutura melhorada
$createTableSQL = "
CREATE TABLE IF NOT EXISTS configuracoes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome_mercearia VARCHAR(100) NOT NULL DEFAULT 'Xhalunga Inc.',
    telefone VARCHAR(20) NOT NULL DEFAULT '+258 84 886 0487',
    endereco TEXT NOT NULL DEFAULT 'Maputo, Mozambique',
    moeda VARCHAR(3) DEFAULT 'MZN',
    logo_url VARCHAR(255),
    email_contato VARCHAR(100),
    horario_funcionamento VARCHAR(100),
    whatsapp VARCHAR(20),
    facebook_url VARCHAR(255),
    instagram_url VARCHAR(255),
    taxa_entrega DECIMAL(10,2) DEFAULT 0.00,
    tempo_entrega_min INT DEFAULT 30,
    tempo_entrega_max INT DEFAULT 60,
    ativo TINYINT(1) DEFAULT 1,
    versao_sistema VARCHAR(20) DEFAULT '1.0.0',
    data_atualizacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    data_criacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_ativo (ativo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

$result = executeQuery($mysqli, $createTableSQL);

if ($result && isset($result['success']) && !$result['success']) {
    error_log("[" . date('Y-m-d H:i:s') . "] Erro ao criar tabela configuracoes");
}

// Criar tabela de logs de configuração se não existir
$createLogsTableSQL = "
CREATE TABLE IF NOT EXISTS config_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    config_id INT,
    campo_alterado VARCHAR(50),
    valor_antigo TEXT,
    valor_novo TEXT,
    usuario_id INT,
    ip_address VARCHAR(45),
    user_agent TEXT,
    data_alteracao TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (config_id) REFERENCES configuracoes(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

executeQuery($mysqli, $createLogsTableSQL);

// Verificar se existe configuração padrão - VERSÃO CORRIGIDA
$checkConfigSQL = "SELECT COUNT(*) as total FROM configuracoes WHERE ativo = 1";
$configResult = executeQuery($mysqli, $checkConfigSQL);

// Verificar se $configResult é um array e tem elementos
if (is_array($configResult) && count($configResult) > 0) {
    $totalConfigs = isset($configResult[0]['total']) ? (int)$configResult[0]['total'] : 0;
    
    if ($totalConfigs == 0) {
        // Inserir configuração padrão otimizada
        $insertConfigSQL = "
        INSERT INTO configuracoes (
            nome_mercearia, 
            telefone, 
            endereco, 
            moeda,
            email_contato,
            horario_funcionamento,
            whatsapp,
            taxa_entrega,
            tempo_entrega_min,
            tempo_entrega_max,
            versao_sistema
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $params = [
            'Xhalunga Inc.',
            '+258 84 886 0487',
            'Maputo, Mozambique',
            'MZN',
            'xhalungainc.co.mz',
            'Seg-Sex: 7:00-19:00 | Sáb: 7:00-13:00',
            '+258848860487',
            50.00,
            30,
            60,
            '1.0.0'
        ];
        
        executeQuery($mysqli, $insertConfigSQL, $params, 'sssssssdiss');
    }
}

// Verificar se existem múltiplas configurações ativas (corrigir se necessário) - VERSÃO CORRIGIDA
$checkMultipleActiveSQL = "SELECT COUNT(*) as total FROM configuracoes WHERE ativo = 1";
$multipleActiveResult = executeQuery($mysqli, $checkMultipleActiveSQL);

if (is_array($multipleActiveResult) && count($multipleActiveResult) > 0) {
    $totalActive = isset($multipleActiveResult[0]['total']) ? (int)$multipleActiveResult[0]['total'] : 0;
    
    if ($totalActive > 1) {
        // Manter apenas a mais recente ativa
        $fixMultipleActiveSQL = "
        UPDATE configuracoes 
        SET ativo = 0 
        WHERE id NOT IN (
            SELECT id FROM (
                SELECT id 
                FROM configuracoes 
                WHERE ativo = 1 
                ORDER BY data_atualizacao DESC 
                LIMIT 1
            ) as temp
        )";
        
        executeQuery($mysqli, $fixMultipleActiveSQL);
    }
}

// Função para obter configurações com cache - VERSÃO TOTALMENTE CORRIGIDA
function getConfiguracoes($mysqli, $forceRefresh = false) {
    static $cache = null;
    static $lastFetch = 0;
    
    // Cache por 5 minutos em produção
    if (!$forceRefresh && $cache !== null && (time() - $lastFetch < 300)) {
        return $cache;
    }
    
    // Valores padrão completos
    $defaults = [
        'id' => 0,
        'nome_mercearia' => 'Xhalunga Inc.',
        'telefone' => '+258 84 886 0487',
        'endereco' => 'Maputo, Mozambique',
        'moeda' => 'MZN',
        'logo_url' => '',
        'email_contato' => 'xhalungainc@gmail.com',
        'horario_funcionamento' => 'Seg-Sex: 7:00-19:00 | Sáb: 7:00-13:00',
        'whatsapp' => '+258848860487',
        'facebook_url' => 'gimodombo@facebook.com',
        'instagram_url' => 'gimodombo@instagram.com',
        'taxa_entrega' => 50.00,
        'tempo_entrega_min' => 30,
        'tempo_entrega_max' => 60,
        'ativo' => true,
        'versao_sistema' => '1.0.0',
        'data_atualizacao' => date('Y-m-d H:i:s'),
        'data_criacao' => date('Y-m-d H:i:s')
    ];
    
    try {
        $sql = "SELECT * FROM configuracoes WHERE ativo = 1 ORDER BY data_atualizacao DESC LIMIT 1";
        $result = executeQuery($mysqli, $sql);
        
        // Verificar se $result é um array válido
        if (is_array($result) && count($result) > 0 && isset($result[0]) && is_array($result[0])) {
            // Mesclar valores padrão com valores do banco
            $dbConfig = $result[0];
            $cache = array_merge($defaults, $dbConfig);
            
            // Garantir tipos corretos
            $cache['ativo'] = isset($cache['ativo']) ? (bool)$cache['ativo'] : true;
            $cache['taxa_entrega'] = isset($cache['taxa_entrega']) ? floatval($cache['taxa_entrega']) : 50.00;
            $cache['tempo_entrega_min'] = isset($cache['tempo_entrega_min']) ? intval($cache['tempo_entrega_min']) : 30;
            $cache['tempo_entrega_max'] = isset($cache['tempo_entrega_max']) ? intval($cache['tempo_entrega_max']) : 60;
            $cache['id'] = isset($cache['id']) ? intval($cache['id']) : 0;
            
            $lastFetch = time();
            return $cache;
        }
        
        // Se não encontrou configuração, retornar padrão
        $cache = $defaults;
        $lastFetch = time();
        
        return $cache;
        
    } catch (Exception $e) {
        error_log("[" . date('Y-m-d H:i:s') . "] Erro ao buscar configurações: " . $e->getMessage());
        
        // Retornar valores padrão em caso de erro
        $cache = $defaults;
        $lastFetch = time();
        
        return $cache;
    }
}

// Função para atualizar configurações com logs - VERSÃO CORRIGIDA
function updateConfiguracao($mysqli, $dados, $usuarioId = null) {
    try {
        // Verificar se $mysqli é válido
        if (!$mysqli || !($mysqli instanceof mysqli)) {
            throw new Exception("Conexão com banco de dados inválida");
        }
        
        // Verificar se $dados é um array
        if (!is_array($dados) || empty($dados)) {
            throw new Exception("Dados para atualização inválidos ou vazios");
        }
        
        // Obter configuração atual primeiro (com cache forçado para ter dados frescos)
        $configAtual = getConfiguracoes($mysqli, true);
        
        // Verificar se $configAtual é válido
        if (!is_array($configAtual) || empty($configAtual)) {
            throw new Exception("Configuração atual não encontrada ou inválida");
        }
        
        $configId = isset($configAtual['id']) ? intval($configAtual['id']) : 0;
        
        // Se o ID for 0 (configuração padrão), precisamos criar um registro primeiro
        if ($configId == 0) {
            // Criar um novo registro de configuração
            $camposInsert = [];
            $valoresInsert = [];
            $tiposInsert = '';
            $placeholders = [];
            
            // Usar dados fornecidos ou valores padrão
            $dadosParaInsert = array_merge([
                'nome_mercearia' => 'Xhalunga Inc.',
                'telefone' => '+258 84 886 0487',
                'endereco' => 'Maputo, Mozambique',
                'moeda' => 'MZN',
                'ativo' => 1
            ], $dados);
            
            foreach ($dadosParaInsert as $campo => $valor) {
                if ($campo !== 'id') {
                    $camposInsert[] = "`$campo`";
                    $placeholders[] = "?";
                    $valoresInsert[] = $valor;
                    $tiposInsert .= 's';
                }
            }
            
            $sqlInsert = "INSERT INTO configuracoes (" . implode(', ', $camposInsert) . ") 
                         VALUES (" . implode(', ', $placeholders) . ")";
            
            $insertResult = executeQuery($mysqli, $sqlInsert, $valoresInsert, $tiposInsert);
            
            if (is_array($insertResult) && isset($insertResult['success']) && !$insertResult['success']) {
                throw new Exception("Falha ao criar configuração inicial: " . ($insertResult['error'] ?? 'Erro desconhecido'));
            }
            
            $newConfigId = is_array($insertResult) && isset($insertResult['insert_id']) ? $insertResult['insert_id'] : $mysqli->insert_id;
            
            // Registrar criação no log
            $logSQL = "INSERT INTO config_logs (config_id, campo_alterado, valor_antigo, valor_novo, usuario_id, ip_address, user_agent) 
                      VALUES (?, ?, ?, ?, ?, ?, ?)";
            
            $logStmt = $mysqli->prepare($logSQL);
            if ($logStmt) {
                $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
                $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
                
                $logStmt->bind_param(
                    'isssiss',
                    $newConfigId,
                    'config_criacao',
                    'N/A',
                    'Configuração criada',
                    $usuarioId,
                    $ip,
                    $userAgent
                );
                $logStmt->execute();
                $logStmt->close();
            }
            
            // Retornar sucesso
            return [
                'success' => true,
                'message' => 'Configuração criada com sucesso',
                'config_id' => $newConfigId,
                'action' => 'created'
            ];
        }
        
        // Para atualização de registro existente
        $mysqli->begin_transaction();
        
        // Preparar dados para atualização
        $campos = [];
        $valores = [];
        $tipos = '';
        
        // Lista de campos permitidos para atualização
        $camposPermitidos = [
            'nome_mercearia', 'telefone', 'endereco', 'moeda', 'logo_url',
            'email_contato', 'horario_funcionamento', 'whatsapp', 'facebook_url',
            'instagram_url', 'taxa_entrega', 'tempo_entrega_min', 'tempo_entrega_max',
            'ativo', 'versao_sistema'
        ];
        
        foreach ($dados as $campo => $valor) {
            if (in_array($campo, $camposPermitidos) && array_key_exists($campo, $configAtual)) {
                $campos[] = "`$campo` = ?";
                $valores[] = $valor;
                $tipos .= 's';
            }
        }
        
        if (empty($campos)) {
            throw new Exception("Nenhum campo válido para atualização");
        }
        
        // Adicionar ID como último parâmetro
        $valores[] = $configId;
        $tipos .= 'i';
        
        $sql = "UPDATE configuracoes SET " . implode(', ', $campos) . ", data_atualizacao = CURRENT_TIMESTAMP WHERE id = ?";
        
        $stmt = $mysqli->prepare($sql);
        if (!$stmt) {
            throw new Exception("Erro ao preparar atualização: " . $mysqli->error);
        }
        
        $stmt->bind_param($tipos, ...$valores);
        
        if (!$stmt->execute()) {
            throw new Exception("Erro ao executar atualização: " . $stmt->error);
        }
        
        // Registrar alterações no log
        foreach ($dados as $campo => $valor) {
            if (in_array($campo, $camposPermitidos) && 
                isset($configAtual[$campo]) && 
                (string)$configAtual[$campo] !== (string)$valor) {
                
                $logSQL = "
                INSERT INTO config_logs (
                    config_id, 
                    campo_alterado, 
                    valor_antigo, 
                    valor_novo, 
                    usuario_id, 
                    ip_address, 
                    user_agent
                ) VALUES (?, ?, ?, ?, ?, ?, ?)";
                
                $logStmt = $mysqli->prepare($logSQL);
                if ($logStmt) {
                    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
                    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
                    
                    $logStmt->bind_param(
                        'isssiss',
                        $configId,
                        $campo,
                        (string)$configAtual[$campo],
                        (string)$valor,
                        $usuarioId,
                        $ip,
                        $userAgent
                    );
                    $logStmt->execute();
                    $logStmt->close();
                }
            }
        }
        
        $stmt->close();
        $mysqli->commit();
        
        // Invalidar cache
        getConfiguracoes($mysqli, true);
        
        return [
            'success' => true,
            'message' => 'Configurações atualizadas com sucesso',
            'affected_rows' => $mysqli->affected_rows,
            'config_id' => $configId,
            'action' => 'updated'
        ];
        
    } catch (Exception $e) {
        if (isset($mysqli) && $mysqli instanceof mysqli) {
            $mysqli->rollback();
        }
        error_log("[" . date('Y-m-d H:i:s') . "] Erro ao atualizar configurações: " . $e->getMessage());
        
        return [
            'success' => false,
            'error' => 'Erro ao atualizar configurações: ' . $e->getMessage(),
            'config_atual' => $configAtual ?? null
        ];
    }
}

// Executar verificação e otimização periódica (apenas uma vez por execução)
checkAndOptimizeTables($mysqli);

// Definir timezone padrão para Moçambique
if (!date_default_timezone_get()) {
    date_default_timezone_set('Africa/Maputo');
}

// Configurar limites para sessões (se não estiverem definidos)
if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
    ini_set('session.gc_maxlifetime', 86400); // 24 horas
    ini_set('session.cookie_lifetime', 86400); // 24 horas
    //session_start();
}

// Função auxiliar para debug (apenas em desenvolvimento)
if (!function_exists('debugLog')) {
    function debugLog($message, $data = null) {
        if (defined('DEBUG_MODE') && DEBUG_MODE === true) {
            $logMessage = "[" . date('Y-m-d H:i:s') . "] " . $message;
            if ($data !== null) {
                $logMessage .= " | " . print_r($data, true);
            }
            error_log($logMessage);
        }
    }
}

// Teste inicial: verificar se podemos obter configurações
try {
    $configTest = getConfiguracoes($mysqli, true);
    
    if (is_array($configTest)) {
        debugLog("Configurações carregadas", [
            'id' => $configTest['id'] ?? 0,
            'nome' => $configTest['nome_mercearia'] ?? 'N/A',
            'status' => 'OK'
        ]);
        
        if (($configTest['id'] ?? 0) == 0) {
            debugLog("Aviso: Usando configuração padrão (ID=0)");
        }
    } else {
        debugLog("Erro: Configurações não retornaram um array válido");
    }
    
} catch (Exception $e) {
    debugLog("Erro ao testar configurações", $e->getMessage());
}

// Função auxiliar para garantir que temos uma conexão válida
function validateDatabaseConnection($mysqli) {
    if (!$mysqli || !($mysqli instanceof mysqli)) {
        return false;
    }
    
    try {
        $result = $mysqli->query("SELECT 1");
        return $result !== false;
    } catch (Exception $e) {
        return false;
    }
}

// Validar conexão no carregamento
if (!validateDatabaseConnection($mysqli)) {
    error_log("[" . date('Y-m-d H:i:s') . "] Conexão com banco de dados inválida");
    
    // Tentar reconectar uma vez
    try {
        $mysqli = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        $mysqli->set_charset("utf8mb4");
    } catch (Exception $e) {
        error_log("[" . date('Y-m-d H:i:s') . "] Falha na reconexão: " . $e->getMessage());
    }
}

// Obter configurações atuais para uso geral
$configuracoes = getConfiguracoes($mysqli);

// Função para acessar configurações de forma segura
function getConfig($key = null, $default = null) {
    global $configuracoes;
    
    if ($key === null) {
        return $configuracoes;
    }
    
    return isset($configuracoes[$key]) ? $configuracoes[$key] : $default;
}

// Registrar início da conexão para monitoramento
debugLog("Conexão DB estabelecida", [
    'host' => DB_HOST,
    'database' => DB_NAME,
    'charset' => $mysqli->character_set_name(),
    'server_version' => $mysqli->server_version,
    'config_id' => getConfig('id', 0),
    'config_nome' => getConfig('nome_mercearia', 'Xhalunga Inc.')
]);

// Teste de conexão rápida (opcional - apenas em desenvolvimento)
if (defined('DEVELOPMENT') && constant('DEVELOPMENT') === true) {
    $testResult = executeQuery($mysqli, "SELECT 1 as test");
    if (is_array($testResult) && isset($testResult[0]['test']) && $testResult[0]['test'] == 1) {
        debugLog("Teste de conexão bem-sucedido");
    } else {
        debugLog("Teste de conexão falhou", $testResult);
    }
}
?>