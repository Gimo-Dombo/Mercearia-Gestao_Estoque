<?php
require_once '../db.php';

class UserActivityMonitor {
    private $mysqli;
    
    public function __construct($mysqliConnection) {
        $this->mysqli = $mysqliConnection;
    }
    
    /* ==================== MÉTODOS DE MONITORAMENTO ==================== */
    
    /**
     * Obtém todos os usuários ativos no sistema (com sessões ativas)
     * @return array Lista de usuários ativos
     */
    public function getActiveUsers() {
        $currentTime = date('Y-m-d H:i:s');
        $query = "SELECT u.*, s.ip, s.criado_em, s.expira_em 
                  FROM usuarios u
                  JOIN sessoes s ON u.id = s.usuario_id
                  WHERE s.ativo = 1 AND s.expira_em > ?";
        
        $stmt = $this->mysqli->prepare($query);
        $stmt->bind_param("s", $currentTime);
        $stmt->execute();
        $result = $stmt->get_result();
        
        return $result->fetch_all(MYSQLI_ASSOC);
    }
    
    /**
     * Verifica se um usuário está ativo no sistema
     * @param int $userId ID do usuário
     * @return bool True se estiver ativo, False caso contrário
     */
    public function isUserActive($userId) {
        $currentTime = date('Y-m-d H:i:s');
        $query = "SELECT COUNT(*) as count 
                  FROM sessoes 
                  WHERE usuario_id = ? AND ativo = 1 AND expira_em > ?";
        
        $stmt = $this->mysqli->prepare($query);
        $stmt->bind_param("is", $userId, $currentTime);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        
        return $row['count'] > 0;
    }
    
    /* ==================== MÉTODOS DE REGISTRO DE ATIVIDADES ==================== */
    
    /**
     * Registra uma nova atividade do usuário
     * @param int $userId ID do usuário
     * @param string $action Ação realizada
     * @param string $type Tipo de ação (login, logout, etc)
     * @param string $ip Endereço IP
     * @param string $userAgent User Agent do navegador
     * @param string|null $details Detalhes adicionais
     * @return bool True se registrado com sucesso
     */
    public function logActivity($userId, $action, $type, $ip, $userAgent, $details = null) {
        $query = "INSERT INTO atividades 
                  (usuario_id, acao, tipo, ip, user_agent, data_hora, detalhes)
                  VALUES (?, ?, ?, ?, ?, NOW(), ?)";
        
        $stmt = $this->mysqli->prepare($query);
        $stmt->bind_param("isssss", $userId, $action, $type, $ip, $userAgent, $details);
        return $stmt->execute();
    }
    
    /**
     * Encerra todas as sessões de um usuário
     * @param int $userId ID do usuário
     * @return bool True se logout realizado com sucesso
     */
    public function logoutUser($userId) {
        // Registrar logout nas atividades
        $this->logActivity($userId, 'Logout forçado pelo sistema', 'logout', 'system', 'system');
        
        // Encerrar sessões
        $query = "UPDATE sessoes SET ativo = 0 WHERE usuario_id = ? AND ativo = 1";
        $stmt = $this->mysqli->prepare($query);
        $stmt->bind_param("i", $userId);
        return $stmt->execute();
    }
    
    /* ==================== MÉTODOS DE CONSULTA ==================== */
    
    /**
     * Obtém o histórico de atividades de um usuário
     * @param int $userId ID do usuário
     * @param int $limit Limite de registros
     * @return array Lista de atividades
     */
    public function getUserActivities($userId, $limit = 50) {
        $query = "SELECT * FROM atividades 
                  WHERE usuario_id = ?
                  ORDER BY data_hora DESC
                  LIMIT ?";
        
        $stmt = $this->mysqli->prepare($query);
        $stmt->bind_param("ii", $userId, $limit);
        $stmt->execute();
        $result = $stmt->get_result();
        
        return $result->fetch_all(MYSQLI_ASSOC);
    }
    
    /**
     * Obtém todas as atividades recentes do sistema
     * @param int $limit Limite de registros
     * @return array Lista de atividades
     */
    public function getRecentActivities($limit = 100) {
        $query = "SELECT a.*, u.nome as usuario_nome 
                  FROM atividades a
                  JOIN usuarios u ON a.usuario_id = u.id
                  ORDER BY a.data_hora DESC
                  LIMIT ?";
        
        $stmt = $this->mysqli->prepare($query);
        $stmt->bind_param("i", $limit);
        $stmt->execute();
        $result = $stmt->get_result();
        
        return $result->fetch_all(MYSQLI_ASSOC);
    }
    
    /**
     * Obtém informações de um usuário específico
     * @param int $userId ID do usuário
     * @return array Dados do usuário
     */
    public function getUserInfo($userId) {
        $query = "SELECT * FROM usuarios WHERE id = ? LIMIT 1";
        $stmt = $this->mysqli->prepare($query);
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc();
    }
    
    /* ==================== MÉTODOS DE ESTATÍSTICAS ==================== */
    
    /**
     * Obtém estatísticas de atividades dos usuários
     * @param string $period Período (hour, day, week, month)
     * @return array Estatísticas de atividades
     */
    public function getActivityStats($period = 'day') {
        $interval = '';
        switch ($period) {
            case 'hour': $interval = 'INTERVAL 1 HOUR'; break;
            case 'day': $interval = 'INTERVAL 1 DAY'; break;
            case 'week': $interval = 'INTERVAL 1 WEEK'; break;
            case 'month': $interval = 'INTERVAL 1 MONTH'; break;
            default: $interval = 'INTERVAL 1 DAY';
        }
        
        $query = "SELECT 
                    COUNT(*) as total_activities,
                    COUNT(DISTINCT usuario_id) as active_users,
                    SUM(CASE WHEN tipo = 'login' THEN 1 ELSE 0 END) as logins,
                    SUM(CASE WHEN tipo = 'logout' THEN 1 ELSE 0 END) as logouts,
                    SUM(CASE WHEN tipo = 'sistema' THEN 1 ELSE 0 END) as system_actions
                  FROM atividades
                  WHERE data_hora >= NOW() - $interval";
        
        $result = $this->mysqli->query($query);
        return $result->fetch_assoc();
    }
    
    /**
     * Obtém contagem de atividades por hora para gráficos
     * @return array Dados para gráfico
     */
    public function getActivitiesByHour() {
        $query = "SELECT 
                    DATE_FORMAT(data_hora, '%Y-%m-%d %H:00:00') as hour,
                    COUNT(*) as count
                  FROM atividades
                  WHERE data_hora >= NOW() - INTERVAL 7 DAY
                  GROUP BY hour
                  ORDER BY hour";
        
        $result = $this->mysqli->query($query);
        $data = [];
        
        while ($row = $result->fetch_assoc()) {
            $data[] = [
                'x' => $row['hour'],
                'y' => $row['count']
            ];
        }
        
        return $data;
    }
    
    /**
     * Obtém contagem de atividades por usuário
     * @return array Dados de atividades por usuário
     */
    public function getUserActivityCounts() {
        $query = "SELECT 
                    u.nome, 
                    COUNT(a.id) as count
                  FROM usuarios u
                  LEFT JOIN atividades a ON u.id = a.usuario_id
                  GROUP BY u.id
                  ORDER BY count DESC
                  LIMIT 10";
        
        $result = $this->mysqli->query($query);
        return $result->fetch_all(MYSQLI_ASSOC);
    }
    
    /* ==================== MÉTODOS DE SEGURANÇA ==================== */
    
    /**
     * Monitora atividades suspeitas
     * @return array Lista de atividades suspeitas
     */
    public function checkSuspiciousActivities() {
        $query = "SELECT a.*, u.nome as usuario_nome 
                  FROM atividades a
                  JOIN usuarios u ON a.usuario_id = u.id
                  WHERE a.tipo IN ('login', 'exclusao', 'atualizacao')
                  ORDER BY a.data_hora DESC
                  LIMIT 50";
        
        $result = $this->mysqli->query($query);
        $activities = $result->fetch_all(MYSQLI_ASSOC);
        
        $suspicious = [];
        foreach ($activities as $activity) {
            if ($activity['tipo'] == 'login') {
                $loginCount = $this->countRecentLogins($activity['usuario_id']);
                if ($loginCount > 3) {
                    $activity['suspicion'] = 'Múltiplos logins em curto período';
                    $suspicious[] = $activity;
                }
            }
        }
        
        return $suspicious;
    }
    
    /**
     * Conta logins recentes de um usuário
     * @param int $userId ID do usuário
     * @return int Número de logins recentes
     */
    private function countRecentLogins($userId) {
        $query = "SELECT COUNT(*) as count 
                  FROM atividades 
                  WHERE usuario_id = ? AND tipo = 'login' AND data_hora >= NOW() - INTERVAL 10 MINUTE";
        
        $stmt = $this->mysqli->prepare($query);
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        
        return $row['count'];
    }
    
    /* ==================== MÉTODOS DE NEGÓCIO ==================== */
    
    /**
     * Obtém o status atual do caixa do usuário
     * @param int $userId ID do usuário
     * @return array Status do caixa
     */
    public function getUserCashierStatus($userId) {
        $query = "SELECT * FROM caixa 
                  WHERE usuario_id = ? AND status = 'aberto'
                  ORDER BY data_abertura DESC
                  LIMIT 1";
        
        $stmt = $this->mysqli->prepare($query);
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc();
    }
    
    /**
     * Obtém as vendas recentes do usuário
     * @param int $userId ID do usuário
     * @param int $limit Limite de registros
     * @return array Lista de vendas
     */
    public function getUserRecentSales($userId, $limit = 10) {
        $query = "SELECT v.*, COUNT(i.id) as itens_count 
                  FROM vendas v
                  LEFT JOIN itens_venda i ON v.id = i.venda_id
                  WHERE v.usuario_id = ?
                  GROUP BY v.id
                  ORDER BY v.data_venda DESC
                  LIMIT ?";
        
        $stmt = $this->mysqli->prepare($query);
        $stmt->bind_param("ii", $userId, $limit);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_all(MYSQLI_ASSOC);
    }
    
    /**
     * Obtém notificações não lidas do usuário
     * @param int $userId ID do usuário
     * @return array Lista de notificações
     */
    public function getUserUnreadNotifications($userId) {
        $query = "SELECT * FROM notificacoes 
                  WHERE usuario_id = ? AND lida = 0
                  ORDER BY data_criacao DESC";
        
        $stmt = $this->mysqli->prepare($query);
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_all(MYSQLI_ASSOC);
    }
    
    /**
     * Obtém as configurações do sistema
     * @return array Configurações do sistema
     */
    public function getSystemSettings() {
        $query = "SELECT * FROM configuracoes LIMIT 1";
        $result = $this->mysqli->query($query);
        return $result->fetch_assoc();
    }
    
    /**
     * Verifica atividades incomuns de estoque
     * @return array Atividades de estoque incomuns
     */
    public function checkStockActivities() {
        $query = "SELECT l.*, u.nome as usuario_nome, p.nome as produto_nome
                  FROM logs l
                  JOIN usuarios u ON l.usuario_id = u.id
                  LEFT JOIN produtos p ON l.registro_id = p.id
                  WHERE l.tabela_afetada = 'produtos' 
                  AND l.tipo = 'erro'
                  ORDER BY l.data_log DESC
                  LIMIT 20";
        
        $result = $this->mysqli->query($query);
        return $result->fetch_all(MYSQLI_ASSOC);
    }
    
    /**
     * Gera relatório de atividades por período
     * @param string $startDate Data de início
     * @param string $endDate Data de fim
     * @return array Dados do relatório
     */
    public function generateActivityReport($startDate, $endDate) {
        $query = "SELECT 
                    u.nome as usuario,
                    COUNT(a.id) as total_acoes,
                    SUM(a.tipo = 'login') as logins,
                    SUM(a.tipo = 'logout') as logouts,
                    SUM(a.tipo = 'atualizacao') as atualizacoes,
                    SUM(a.tipo = 'exclusao') as exclusoes
                  FROM atividades a
                  JOIN usuarios u ON a.usuario_id = u.id
                  WHERE a.data_hora BETWEEN ? AND ?
                  GROUP BY u.id
                  ORDER BY total_acoes DESC";
        
        $stmt = $this->mysqli->prepare($query);
        $stmt->bind_param("ss", $startDate, $endDate);
        $stmt->execute();
        $result = $stmt->get_result();
        
        return $result->fetch_all(MYSQLI_ASSOC);
    }
}
?>