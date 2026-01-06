<?php
// api/config/database.php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

class Database {
    private $host = "localhost";
    private $db_name = "fashionhub_db";
    private $username = "root";
    private $password = "";
    public $conn;
    public $error;

    public function getConnection() {
        $this->conn = null;
        try {
            $this->conn = new mysqli($this->host, $this->username, $this->password, $this->db_name);
            
            if ($this->conn->connect_error) {
                throw new Exception("Connection failed: " . $this->conn->connect_error);
            }
            
            $this->conn->set_charset("utf8mb4");
            $this->conn->query("SET time_zone = '+01:00'");
        } catch(Exception $e) {
            $this->error = $e->getMessage();
            error_log("Database Connection Error: " . $this->error);
        }
        return $this->conn;
    }

    public function executeQuery($sql, $params = [], $types = "") {
        $stmt = $this->conn->prepare($sql);
        
        if (!$stmt) {
            $this->error = $this->conn->error;
            return false;
        }
        
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        
        if (!$stmt->execute()) {
            $this->error = $stmt->error;
            $stmt->close();
            return false;
        }
        
        $result = $stmt->get_result();
        $stmt->close();
        
        return $result;
    }

    public function insert($table, $data) {
        $columns = implode(", ", array_keys($data));
        $placeholders = implode(", ", array_fill(0, count($data), "?"));
        $values = array_values($data);
        $types = $this->getBindTypes($values);
        
        $sql = "INSERT INTO $table ($columns) VALUES ($placeholders)";
        $stmt = $this->conn->prepare($sql);
        
        if (!$stmt) {
            $this->error = $this->conn->error;
            return false;
        }
        
        $stmt->bind_param($types, ...$values);
        
        if (!$stmt->execute()) {
            $this->error = $stmt->error;
            $stmt->close();
            return false;
        }
        
        $insert_id = $stmt->insert_id;
        $stmt->close();
        
        return $insert_id;
    }

    public function update($table, $data, $where) {
        $setClause = [];
        $whereClause = [];
        $values = [];
        $types = "";
        
        foreach ($data as $key => $value) {
            $setClause[] = "$key = ?";
            $values[] = $value;
            $types .= $this->getType($value);
        }
        
        foreach ($where as $key => $value) {
            $whereClause[] = "$key = ?";
            $values[] = $value;
            $types .= $this->getType($value);
        }
        
        $sql = "UPDATE $table SET " . implode(", ", $setClause) . 
               " WHERE " . implode(" AND ", $whereClause);
        
        $stmt = $this->conn->prepare($sql);
        
        if (!$stmt) {
            $this->error = $this->conn->error;
            return false;
        }
        
        $stmt->bind_param($types, ...$values);
        
        if (!$stmt->execute()) {
            $this->error = $stmt->error;
            $stmt->close();
            return false;
        }
        
        $affected_rows = $stmt->affected_rows;
        $stmt->close();
        
        return $affected_rows;
    }

    private function getBindTypes($values) {
        $types = "";
        foreach ($values as $value) {
            $types .= $this->getType($value);
        }
        return $types;
    }

    private function getType($value) {
        if (is_int($value)) return "i";
        if (is_float($value)) return "d";
        if (is_double($value)) return "d";
        return "s";
    }

    public function beginTransaction() {
        return $this->conn->begin_transaction();
    }

    public function commit() {
        return $this->conn->commit();
    }

    public function rollback() {
        return $this->conn->rollback();
    }

    public function escape($value) {
        return $this->conn->real_escape_string($value);
    }

    public function getLastError() {
        return $this->error;
    }
}

// Classe utilitária para respostas JSON
class ApiResponse {
    public static function send($data, $status_code = 200) {
        http_response_code($status_code);
        echo json_encode([
            'success' => $status_code < 400,
            'data' => $data,
            'timestamp' => date('Y-m-d H:i:s')
        ]);
        exit();
    }

    public static function error($message, $status_code = 400, $errors = []) {
        http_response_code($status_code);
        echo json_encode([
            'success' => false,
            'error' => $message,
            'errors' => $errors,
            'timestamp' => date('Y-m-d H:i:s')
        ]);
        exit();
    }

    public static function paginate($data, $total, $page, $limit) {
        return [
            'data' => $data,
            'pagination' => [
                'total' => $total,
                'page' => (int)$page,
                'limit' => (int)$limit,
                'pages' => ceil($total / $limit)
            ]
        ];
    }
}

// Classe de autenticação
class Auth {
    private $db;
    private $secret_key = "fashionhub_secret_key_2023";
    private $algorithm = "HS256";

    public function __construct($db) {
        $this->db = $db;
    }

    public function authenticate($email, $password) {
        $sql = "SELECT id, name, email, password, user_type, store_name, avatar_url FROM users WHERE email = ? AND is_active = 1";
        $result = $this->db->executeQuery($sql, [$email], "s");
        
        if ($result && $user = $result->fetch_assoc()) {
            if (password_verify($password, $user['password'])) {
                unset($user['password']);
                $token = $this->generateToken($user['id']);
                return [
                    'user' => $user,
                    'token' => $token
                ];
            }
        }
        return false;
    }

    public function generateToken($user_id) {
        $payload = [
            'user_id' => $user_id,
            'iat' => time(),
            'exp' => time() + (86400 * 7) // 7 dias
        ];
        
        $header = json_encode(['typ' => 'JWT', 'alg' => $this->algorithm]);
        $payload = json_encode($payload);
        
        $base64UrlHeader = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($header));
        $base64UrlPayload = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($payload));
        
        $signature = hash_hmac('sha256', $base64UrlHeader . "." . $base64UrlPayload, $this->secret_key, true);
        $base64UrlSignature = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($signature));
        
        return $base64UrlHeader . "." . $base64UrlPayload . "." . $base64UrlSignature;
    }

    public function validateToken($token) {
        $parts = explode('.', $token);
        if (count($parts) != 3) return false;
        
        list($header, $payload, $signature) = $parts;
        
        $valid_signature = hash_hmac('sha256', $header . "." . $payload, $this->secret_key, true);
        $valid_signature = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($valid_signature));
        
        if ($signature !== $valid_signature) return false;
        
        $payload = json_decode(base64_decode($payload), true);
        
        if ($payload['exp'] < time()) return false;
        
        return $payload['user_id'];
    }

    public function getCurrentUser($token) {
        $user_id = $this->validateToken($token);
        if (!$user_id) return false;
        
        $sql = "SELECT id, name, email, user_type, store_name, avatar_url, rating FROM users WHERE id = ?";
        $result = $this->db->executeQuery($sql, [$user_id], "i");
        
        return $result ? $result->fetch_assoc() : false;
    }
}
?>