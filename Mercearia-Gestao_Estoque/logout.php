<?php
require 'db.php';
require 'functions_auth.php';
session_start();

// Registrar log de logout
if (isset($_SESSION['usuario_id'])) {
    logActivity($mysqli, $_SESSION['usuario_id'], 'LOGOUT');
}

// Destrói todas as variáveis de sessão
$_SESSION = array();

// Se deseja destruir a sessão completamente, apague também o cookie de sessão
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Finalmente, destrói a sessão
session_destroy();

// Redireciona para a página de login
header("Location: index.php");
exit();
?>