<?php
session_start();
require '../db.php';
require '../auth.php';

header('Content-Type: application/json');

if (!isset($_SESSION['usuario_id'])) {
    echo json_encode(['error' => 'Não autorizado']);
    exit();
}

if (!isset($_FILES['file']) || !isset($_POST['receiver_id']) || !isset($_POST['type'])) {
    echo json_encode(['error' => 'Dados inválidos']);
    exit();
}

$receiverId = filter_var($_POST['receiver_id'], FILTER_VALIDATE_INT);
$type = $_POST['type'];
$file = $_FILES['file'];

if (!$receiverId || !in_array($type, ['imagem', 'arquivo'])) {
    echo json_encode(['error' => 'Dados inválidos']);
    exit();
}

// Validar tamanho do arquivo (máximo 5MB)
if ($file['size'] > 5 * 1024 * 1024) {
    echo json_encode(['error' => 'O arquivo é muito grande (máximo 5MB)']);
    exit();
}

// Criar diretório de uploads se não existir
if (!file_exists('../uploads')) {
    mkdir('../uploads', 0777, true);
}

// Gerar nome único para o arquivo
$ext = pathinfo($file['name'], PATHINFO_EXTENSION);
$filename = uniqid() . '.' . $ext;
$targetPath = '../uploads/' . $filename;

if (move_uploaded_file($file['tmp_name'], $targetPath)) {
    echo json_encode([
        'success' => true,
        'filename' => $filename,
        'message' => $type === 'imagem' ? 'Imagem enviada' : 'Arquivo enviado'
    ]);
} else {
    echo json_encode(['error' => 'Erro ao fazer upload do arquivo']);
}