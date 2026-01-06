<?php
// api/config/database.php
class Database {
    private $host = "localhost";
    private $db_name = "fashionhub_db";
    private $username = "root";
    private $password = "230213jd";
    private $conn;

    public function getConnection() {
        $this->conn = null;

        try {
            $this->conn = new mysqli($this->host, $this->username, $this->password, $this->db_name);
            
            if ($this->conn->connect_error) {
                throw new Exception("Connection failed: " . $this->conn->connect_error);
            }
            
            $this->conn->set_charset("utf8mb4");
            
        } catch (Exception $e) {
            error_log("Database connection error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Database connection error']);
            exit();
        }

        return $this->conn;
    }
}

class Auth {
    private $conn;
    
    public function __construct($db) {
        $this->conn = $db;
    }
    
    public function validateToken($token) {
        try {
            $payload = json_decode(base64_decode($token), true);
            
            if (!$payload || !isset($payload['user_id']) || !isset($payload['exp'])) {
                return false;
            }
            
            // Verificar expiração
            if ($payload['exp'] < time()) {
                return false;
            }
            
            // Verificar se usuário existe e está ativo
            $stmt = $this->conn->prepare("SELECT id, is_active FROM users WHERE id = ?");
            $stmt->bind_param("i", $payload['user_id']);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows === 0) {
                return false;
            }
            
            $user = $result->fetch_assoc();
            $stmt->close();
            
            return $user['is_active'] ? $payload : false;
            
        } catch (Exception $e) {
            error_log("Token validation error: " . $e->getMessage());
            return false;
        }
    }
    
    public function requireAuth($user_type = null) {
        $headers = getallheaders();
        
        if (!isset($headers['Authorization'])) {
            http_response_code(401);
            echo json_encode(['success' => false, 'message' => 'Token de autenticação não fornecido']);
            exit();
        }
        
        $auth_header = $headers['Authorization'];
        $token = str_replace('Bearer ', '', $auth_header);
        
        $payload = $this->validateToken($token);
        
        if (!$payload) {
            http_response_code(401);
            echo json_encode(['success' => false, 'message' => 'Token inválido ou expirado']);
            exit();
        }
        
        // Verificar tipo de usuário se especificado
        if ($user_type && $payload['user_type'] !== $user_type) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Acesso não autorizado']);
            exit();
        }
        
        return $payload;
    }
}
?>