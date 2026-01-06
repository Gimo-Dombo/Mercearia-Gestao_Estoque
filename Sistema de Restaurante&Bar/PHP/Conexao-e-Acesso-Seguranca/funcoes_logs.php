<?php
// conexao.php e acesso.php devem ser incluídos no arquivo principal que chama estas funções

/**
 * Verifica o acesso do usuário antes de executar qualquer operação
 */
verificar_acesso(['administrador', 'patrao', 'gerente']);

/**
 * Funções para manipulação de logs de atividade
 */

/**
 * Busca logs de atividade no banco de dados
 * @param mysqli $mysqli Conexão com o banco de dados
 * @param int $limite Quantidade máxima de logs a retornar
 * @return array Lista de logs
 */
function buscarLogs($mysqli, $limite = 50) {
    $logs = [];
    $sql = "SELECT nome_funcionario, acao, setor, data_hora 
            FROM logs_atividade 
            ORDER BY data_hora DESC 
            LIMIT ?";
    
    $stmt = $mysqli->prepare($sql);
    $stmt->bind_param("i", $limite);
    $stmt->execute();
    $resultado = $stmt->get_result();

    while($log = $resultado->fetch_assoc()) {
        $logs[] = $log;
    }

    return $logs;
}

/**
 * Exibe logs em formato de tabela HTML
 * @param array $logs Lista de logs a exibir
 * @param string|null $filtro Campo para filtrar os logs
 * @param string $tipoFiltro Tipo de filtro a aplicar (nome, acao, setor, data)
 */
function exibirLogs($logs, $filtro = null, $tipoFiltro = 'geral') {
    foreach ($logs as $log) {
        // Aplica filtro se especificado
        if ($filtro && !aplicarFiltro($log, $filtro, $tipoFiltro)) {
            continue;
        }
        
        echo "<tr>";
        echo "<td>" . htmlspecialchars($log['nome_funcionario']) . "</td>";
        echo "<td>" . htmlspecialchars($log['acao']) . "</td>";
        echo "<td>" . htmlspecialchars($log['setor']) . "</td>";
        echo "<td>" . htmlspecialchars($log['data_hora']) . "</td>";
        echo "</tr>";
    }
}

/**
 * Verifica se o log atende ao critério de filtro
 * @param array $log Dados do log individual
 * @param string $filtro Texto para filtrar
 * @param string $tipoFiltro Tipo de filtro
 * @return bool Retorna true se passar no filtro
 */
function aplicarFiltro($log, $filtro, $tipoFiltro) {
    switch ($tipoFiltro) {
        case 'nome':
            return strpos($log['nome_funcionario'], $filtro) !== false;
        case 'acao':
            return strpos($log['acao'], $filtro) !== false;
        case 'setor':
            return strpos($log['setor'], $filtro) !== false;
        case 'data':
            return strpos($log['data_hora'], $filtro) !== false;
        case 'geral':
        default:
            return (strpos($log['nome_funcionario'], $filtro) !== false) ||
                   (strpos($log['acao'], $filtro) !== false) ||
                   (strpos($log['setor'], $filtro) !== false) ||
                   (strpos($log['data_hora'], $filtro) !== false);
    }
}

/**
 * Registra uma nova entrada de log no sistema
 * @param mysqli $mysqli Conexão com o banco de dados
 * @param int $usuario_id ID do usuário que realizou a ação
 * @param string $descricao Descrição da ação
 * @param string $tipo Tipo de ação (padrão: 'acao')
 * @return bool True se o log foi registrado com sucesso
 */
function registrarLog($mysqli, $usuario_id, $descricao, $tipo = 'acao') {
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'DESCONHECIDO';
    $query = "INSERT INTO logs (usuario_id, tipo, descricao, ip_address) 
              VALUES (?, ?, ?, ?)";
    $stmt = $mysqli->prepare($query);
    $stmt->bind_param("isss", $usuario_id, $tipo, $descricao, $ip);
    return $stmt->execute();
}