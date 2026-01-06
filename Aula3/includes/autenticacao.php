<?php
require_once '../db.php';

function verificarAutenticacao() {
    global $mysqli;
    
    // Verificar sessão
    if (isset($_SESSION['usuario_id'])) {
        return true;
    }
    
    // Verificar cookie "lembrar-me"
    if (isset($_COOKIE['lembrar_token'])) {
        $token = $mysqli->real_escape_string($_COOKIE['lembrar_token']);
        $query = "SELECT * FROM usuarios WHERE lembrar_token = ? AND lembrar_token_expira > NOW()";
        $stmt = $mysqli->prepare($query);
        $stmt->bind_param("s", $token);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 1) {
            $usuario = $result->fetch_assoc();
            
            // Criar sessão
            $_SESSION['usuario_id'] = $usuario['id'];
            $_SESSION['usuario_nome'] = $usuario['nome'];
            $_SESSION['usuario_email'] = $usuario['email'];
            $_SESSION['nivel_acesso'] = $usuario['nivel_acesso'];
            
            return true;
        }
    }
    
    return false;
}

function verificarNivelAcesso($nivelRequerido) {
    if (!verificarAutenticacao()) {
        header('Location: ../login.php');
        exit;
    }
    
    $niveis = ['cliente' => 1, 'funcionario' => 2, 'gerente' => 3, 'admin' => 4];
    
    if (!isset($niveis[$_SESSION['nivel_acesso']]) || 
        $niveis[$_SESSION['nivel_acesso']] < $niveis[$nivelRequerido]) {
        header('Location: ../acesso-negado.php');
        exit;
    }
}

function verificarCSRF() {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die('Token CSRF inválido');
    }
}
?>