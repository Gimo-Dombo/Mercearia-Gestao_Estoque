<?php
function sanitizeInput($data) {
    global $mysqli;
    return $mysqli->real_escape_string(trim($data));
}

function checkEmailExists($email) {
    global $mysqli;
    $stmt = $mysqli->prepare("SELECT id FROM usuarios WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->store_result();
    return $stmt->num_rows > 0;
}

function checkUsernameExists($username) {
    global $mysqli;
    $stmt = $mysqli->prepare("SELECT id FROM usuarios WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $stmt->store_result();
    return $stmt->num_rows > 0;
}

function passwordStrength($password) {
    $strength = 0;
    
    // Comprimento mínimo
    if (strlen($password) >= 8) $strength++;
    
    // Contém números
    if (preg_match('/[0-9]/', $password)) $strength++;
    
    // Contém letras minúsculas
    if (preg_match('/[a-z]/', $password)) $strength++;
    
    // Contém letras maiúsculas
    if (preg_match('/[A-Z]/', $password)) $strength++;
    
    // Contém caracteres especiais
    if (preg_match('/[^a-zA-Z0-9]/', $password)) $strength++;
    
    return $strength;
}

function generateToken($length = 32) {
    return bin2hex(random_bytes($length));
}

function uploadProfilePicture($file) {
    $targetDir = "uploads/profiles/";
    $imageFileType = strtolower(pathinfo($file["name"], PATHINFO_EXTENSION));
    $newFileName = uniqid() . '.' . $imageFileType;
    $targetFile = $targetDir . $newFileName;
    
    // Verificar se é uma imagem real
    $check = getimagesize($file["tmp_name"]);
    if ($check === false) {
        return ['success' => false, 'message' => 'O arquivo não é uma imagem.'];
    }
    
    // Verificar tamanho do arquivo (max 2MB)
    if ($file["size"] > 2000000) {
        return ['success' => false, 'message' => 'A imagem é muito grande. Máximo 2MB.'];
    }
    
    // Permitir apenas certos formatos
    if (!in_array($imageFileType, ['jpg', 'jpeg', 'png', 'gif'])) {
        return ['success' => false, 'message' => 'Apenas JPG, JPEG, PNG e GIF são permitidos.'];
    }
    
    // Tentar mover o arquivo
    if (move_uploaded_file($file["tmp_name"], $targetFile)) {
        return ['success' => true, 'filename' => $newFileName];
    } else {
        return ['success' => false, 'message' => 'Erro ao fazer upload da imagem.'];
    }
}
?>