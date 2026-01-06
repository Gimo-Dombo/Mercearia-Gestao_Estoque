<?php
include 'conexao.php'; 
//session_start(); // Inicia a sessão
// Verifica se a sessão já foi iniciada
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// Verifica se a função já existe antes de defini-la
// Se a função já existe, não a redefine
// Isso evita erros de redefinição de função se o arquivo for incluído várias vezes


//sem alterar use ou melhore o codigo acesso.php  :   
// Removed duplicate function declaration

 
/*
if (!function_exists('verificar_acesso')) {
    function verificar_acesso($cargosPermitidos = []) {
        if (!isset($_SESSION['cargo'])
         || !in_array($_SESSION['cargo'], $cargosPermitidos)) {
            die("Acesso negado.");
        }
    }
}
    */

    
function verificar_acesso($cargos_permitidos) {
    if (!isset($_SESSION['usuario_id'])) {
        header('Location: login.html?erro=nao_autenticado');
        exit();
    }
    
    // Verifica se o usuário tem um dos cargos permitidos
    $uid = (int)$_SESSION['usuario_id'];
    global $mysqli;
    $res = $mysqli->query("SELECT cargo FROM usuarios WHERE id = $uid");
    $user = $res->fetch_assoc();
    
    if (!in_array($user['cargo'], $cargos_permitidos)) {
        die("Acesso negado. Você não tem permissão para acessar esta página.");
    }
}


?>