<?php
function getProductCategories() {
    global $mysqli;
    $output = '';
    
    $query = "SELECT id, nome FROM categorias WHERE ativo = 1 ORDER BY nome";
    $result = $mysqli->query($query);
    
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $output .= '<option value="' . $row['id'] . '">' . htmlspecialchars($row['nome']) . '</option>';
        }
    }
    
    return $output;
}

function getPromotionalMessages() {
    global $mysqli;
    $output = '';
    
    try {
        // Verificar se a tabela existe
        $tableCheck = $mysqli->query("SHOW TABLES LIKE 'promocoes'");
        if ($tableCheck->num_rows === 0) {
            return 'Visite nossa mercearia para as melhores promoções! ••• Frete grátis para compras acima de 2000 MT ••• Horário de funcionamento: 7h às 20h';
        }
        
        $query = "SELECT mensagem FROM promocoes 
                 WHERE ativo = 1 
                 AND data_inicio <= NOW() 
                 AND data_fim >= NOW()
                 ORDER BY prioridade DESC
                 LIMIT 5";
        
        $result = $mysqli->query($query);
        
        if ($result && $result->num_rows > 0) {
            $messages = array();
            while ($row = $result->fetch_assoc()) {
                $messages[] = $row['mensagem'];
            }
            
            $output = implode(' ••• ', $messages);
        } else {
            $output = 'Visite nossa mercearia para as melhores promoções! ••• Frete grátis para compras acima de 2000 MT ••• Horário de funcionamento: 7h às 20h';
        }
    } catch (Exception $e) {
        error_log("Erro ao carregar mensagens promocionais: " . $e->getMessage());
        $output = 'Promoções especiais esta semana!';
    }
    
    return $output;
}

function checkUserAccess($userId, $requiredLevel) {
    global $mysqli;
    
    $query = "SELECT nivel_acesso FROM usuarios WHERE id = ?";
    $stmt = $mysqli->prepare($query);
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result && $result->num_rows === 1) {
        $user = $result->fetch_assoc();
        $levels = ['funcionario' => 1, 'gerente' => 2, 'admin' => 3];
        
        $userLevel = $levels[strtolower($user['nivel_acesso'])] ?? 0;
        $required = $levels[strtolower($requiredLevel)] ?? 0;
        
        return $userLevel >= $required;
    }
    
    return false;
}

function formatPrice($price, $currency = 'MT') {
    return number_format(floatval($price), 2, ',', '.') . ' ' . $currency;
}

function getSystemSettings() {
    global $mysqli;
    $settings = [];
    
    try {
        // Verificar se a tabela existe
        $result = $mysqli->query("SHOW TABLES LIKE 'system_settings'");
        if ($result->num_rows === 0) {
            return $settings;
        }
        
        $query = "SELECT setting_key, setting_value FROM system_settings";
        $result = $mysqli->query($query);
        
        if ($result && $result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $settings[$row['setting_key']] = $row['setting_value'];
            }
        }
    } catch (Exception $e) {
        // Log do erro se necessário
        error_log("Erro ao carregar configurações: " . $e->getMessage());
    }
    
    return $settings;
}

function logActivity($userId, $action, $description = '') {
    global $mysqli;
    
    $ip = $_SERVER['REMOTE_ADDR'];
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    
    $query = "INSERT INTO logs (usuario_id, acao, descricao, ip, user_agent, tipo) 
              VALUES (?, ?, ?, ?, ?, 'info')";
    $stmt = $mysqli->prepare($query);
    $stmt->bind_param("issss", $userId, $action, $description, $ip, $userAgent);
    $stmt->execute();
}
?>