<?php
session_start();
require 'db.php';

// Verificar se o usuário está logado
if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit();
}

// Verificar se o arquivo foi especificado
if (!isset($_GET['file'])) {
    $_SESSION['mensagem'] = "Nenhum arquivo especificado para download";
    $_SESSION['tipo_mensagem'] = "danger";
    header("Location: backup.php");
    exit();
}

// Segurança: Validar o nome do arquivo
$backup_dir = 'backups/';
$file = basename($_GET['file']);
$file_path = $backup_dir . $file;

// Verificar se o arquivo existe e é um .sql
if (!file_exists($file_path) || pathinfo($file_path, PATHINFO_EXTENSION) !== 'sql') {
    $_SESSION['mensagem'] = "Arquivo de backup inválido ou não encontrado";
    $_SESSION['tipo_mensagem'] = "danger";
    header("Location: backup.php");
    exit();
}

// Preparar valores para auditoria
$usuario_id = $_SESSION['usuario_id'];
$tipo = 'backup';
$descricao = 'Backup baixado: ' . $file;
$ip = $_SERVER['REMOTE_ADDR'];

// Registrar na auditoria
$query = $mysqli->prepare("INSERT INTO auditoria (usuario_id, tipo, descricao, ip) VALUES (?, ?, ?, ?)");
$query->bind_param("isss", $usuario_id, $tipo, $descricao, $ip);
$query->execute();

// Configurar headers para download
header('Content-Description: File Transfer');
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . basename($file_path) . '"');
header('Content-Length: ' . filesize($file_path));
header('Expires: 0');
header('Cache-Control: must-revalidate');
header('Pragma: public');

// Limpar buffer de saída e enviar o arquivo
ob_clean();
flush();
readfile($file_path);
exit;
?>