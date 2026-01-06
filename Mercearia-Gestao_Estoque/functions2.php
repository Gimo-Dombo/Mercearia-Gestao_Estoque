<?php
// functions.php

// Função para sanitizar inputs
function sanitizeInput($data) {
    if (is_array($data)) {
        return array_map('sanitizeInput', $data);
    }
    
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    
    return $data;
}

// Função para verificar força da senha
function passwordStrength($password) {
    $strength = 0;
    
    // Comprimento mínimo
    if (strlen($password) >= 8) $strength++;
    
    // Contém letras minúsculas e maiúsculas
    if (preg_match('/[a-z]/', $password) && preg_match('/[A-Z]/', $password)) $strength++;
    
    // Contém números
    if (preg_match('/\d/', $password)) $strength++;
    
    // Contém caracteres especiais
    if (preg_match('/[^a-zA-Z0-9]/', $password)) $strength++;
    
    return $strength;
}

// Função para verificar se email já existe
function checkEmailExists($email) {
    global $mysqli;
    
    $stmt = $mysqli->prepare("SELECT id FROM usuarios WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->store_result();
    
    return $stmt->num_rows > 0;
}

// Função para verificar se username já existe
function checkUsernameExists($username) {
    global $mysqli;
    
    $stmt = $mysqli->prepare("SELECT id FROM usuarios WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $stmt->store_result();
    
    return $stmt->num_rows > 0;
}

// Função para fazer upload de foto de perfil
function uploadProfilePicture($file) {
    $allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];
    $maxSize = 2 * 1024 * 1024; // 2MB
    
    if (!in_array($file['type'], $allowedTypes)) {
        return ['success' => false, 'message' => 'Tipo de arquivo não permitido. Use JPG, PNG ou GIF.'];
    }
    
    if ($file['size'] > $maxSize) {
        return ['success' => false, 'message' => 'Arquivo muito grande. Máximo 2MB permitido.'];
    }
    
    // Gerar nome único para o arquivo
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = uniqid() . '_' . time() . '.' . $extension;
    $uploadPath = 'uploads/profile_pictures/' . $filename;
    
    // Criar diretório se não existir
    if (!file_exists('uploads/profile_pictures')) {
        mkdir('uploads/profile_pictures', 0777, true);
    }
    
    if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
        return ['success' => true, 'filename' => $filename];
    } else {
        return ['success' => false, 'message' => 'Erro ao fazer upload do arquivo.'];
    }
}

// Função para gerar token de verificação
function generateToken($length = 32) {
    return bin2hex(random_bytes($length));
}

// Função para redirecionar baseado no nível de acesso
function redirectBasedOnAccessLevel() {
    if (isset($_SESSION['nivel_acesso'])) {
        switch ($_SESSION['nivel_acesso']) {
            case 'admin':
                header('Location: dashboard_admin.php');
                break;
            case 'gerente':
                header('Location: dashboard_gerente.php');
                break;
                case 'supervisor':
                header('Location: dashboard_supervisor.php');
                case 'auxiliar':
                header('Location: dashboard_auxiliar.php');
                break;
            default:
                header('Location: dashboard.php');
                break;
        }
        exit();
    }
}

// Função para registrar atividades
function logActivity($mysqli, $usuario_id, $tipo, $descricao) {
    $stmt = $mysqli->prepare("INSERT INTO atividades (usuario_id, tipo, descricao, data) VALUES (?, ?, ?, NOW())");
    $stmt->bind_param("iss", $usuario_id, $tipo, $descricao);
    $stmt->execute();
}

// Função para enviar email de verificação (implementação básica)
function sendVerificationEmail($email, $token) {
    $subject = "Verifique sua conta";
    $verificationLink = "http://" . $_SERVER['HTTP_HOST'] . "/verify.php?token=" . $token;
    
    $message = "
    <html>
    <head>
        <title>Verificação de Email</title>
    </head>
    <body>
        <h2>Obrigado por se registar!</h2>
        <p>Por favor, clique no link abaixo para verificar sua conta:</p>
        <a href='$verificationLink'>$verificationLink</a>
        <p>Se você não se registou, ignore este email.</p>
    </body>
    </html>
    ";
    
    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $headers .= "From: no-reply@seusite.com" . "\r\n";
    
    // Em ambiente de produção, use uma biblioteca como PHPMailer
    @mail($email, $subject, $message, $headers);
}
?>