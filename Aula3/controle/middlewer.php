<?php
require_once '../db.php';
require_once 'UserActivityMonitor.php';
require_once 'ActionLimiter.php';

class SecurityMiddleware {
    private $monitor;
    private $limiter;
    
    public function __construct() {
        global $mysqli;
        $this->monitor = new UserActivityMonitor($mysqli);
        $this->limiter = new ActionLimiter($mysqli);
    }
    
    public function checkRequest($userId, $action) {
        // Verifica se usuário está bloqueado
        if ($this->limiter->isBlocked($userId)) {
            $this->monitor->logActivity(
                $userId, 
                "Tentativa de ação enquanto bloqueado: $action", 
                'seguranca', 
                $_SERVER['REMOTE_ADDR'], 
                $_SERVER['HTTP_USER_AGENT'],
                "Usuário bloqueado temporariamente"
            );
            return ['allowed' => false, 'reason' => 'blocked'];
        }
        
        // Verifica limites para ações sensíveis
        $sensitiveActions = ['exclusao', 'atualizacao'];
        if (in_array($action, $sensitiveActions)) {
            if ($this->limiter->checkLimit($userId, $action)) {
                $this->limiter->temporaryBlock($userId);
                return ['allowed' => false, 'reason' => 'limit_exceeded'];
            }
        }
        
        return ['allowed' => true];
    }
    
    public function logRequest($userId, $action, $details = null) {
        return $this->monitor->logActivity(
            $userId,
            $action,
            $this->determineActionType($action),
            $_SERVER['REMOTE_ADDR'],
            $_SERVER['HTTP_USER_AGENT'],
            $details
        );
    }
    
    private function determineActionType($action) {
        // Mapeia ações para tipos (simplificado)
        $map = [
            'login' => 'login',
            'logout' => 'logout',
            'delete' => 'exclusao',
            'update' => 'atualizacao',
            'create' => 'cadastro'
        ];
        
        return $map[strtolower($action)] ?? 'sistema';
    }
}
?>