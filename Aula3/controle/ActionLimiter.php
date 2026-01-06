<?php
class ActionLimiter {
    private $mysqli;
    
    public function __construct($mysqliConnection) {
        $this->mysqli = $mysqliConnection;
    }
    
    /**
     * Verifica se usuário excedeu limite de ações
     */
    public function checkLimit($userId, $actionType, $maxAttempts = 10, $timeFrame = 'HOUR') {
        $query = "SELECT COUNT(*) as count 
                  FROM atividades 
                  WHERE usuario_id = ? 
                  AND tipo = ? 
                  AND data_hora >= NOW() - INTERVAL 1 $timeFrame";
        
        $stmt = $this->mysqli->prepare($query);
        $stmt->bind_param("is", $userId, $actionType);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        
        return $row['count'] >= $maxAttempts;
    }
    
    /**
     * Bloqueia usuário temporariamente
     */
    public function temporaryBlock($userId, $minutes = 30) {
        $expiry = date('Y-m-d H:i:s', strtotime("+$minutes minutes"));
        
        $query = "INSERT INTO bloqueios_temporarios 
                  (usuario_id, expira_em) 
                  VALUES (?, ?)
                  ON DUPLICATE KEY UPDATE expira_em = ?";
        
        $stmt = $this->mysqli->prepare($query);
        $stmt->bind_param("iss", $userId, $expiry, $expiry);
        return $stmt->execute();
    }
    
    /**
     * Verifica se usuário está bloqueado
     */
    public function isBlocked($userId) {
        $query = "SELECT COUNT(*) as count 
                  FROM bloqueios_temporarios 
                  WHERE usuario_id = ? 
                  AND expira_em > NOW()";
        
        $stmt = $this->mysqli->prepare($query);
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        
        return $row['count'] > 0;
    }
}
?>