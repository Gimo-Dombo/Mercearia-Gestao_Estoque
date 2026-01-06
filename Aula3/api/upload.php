<?php
header('Content-Type: application/json');
require_once '../db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Método não permitido']);
    exit;
}

if (!isset($_FILES['arquivo']) || $_FILES['arquivo']['error'] !== UPLOAD_ERR_OK) {
    http_response_code(400);
    echo json_encode(['error' => 'Nenhum arquivo enviado ou erro no upload']);
    exit;
}

$uploadDir = '../uploads/';
if (!file_exists($uploadDir)) {
    mkdir($uploadDir, 0777, true);
}

$extensao = pathinfo($_FILES['arquivo']['name'], PATHINFO_EXTENSION);
$nomeUnico = uniqid() . '.' . $extensao;
$caminhoCompleto = $uploadDir . $nomeUnico;

if (!move_uploaded_file($_FILES['arquivo']['tmp_name'], $caminhoCompleto)) {
    http_response_code(500);
    echo json_encode(['error' => 'Erro ao mover o arquivo']);
    exit;
}

// Se for uma imagem, criar thumbnail
if (strpos($_FILES['arquivo']['type'], 'image/') === 0) {
    criarThumbnail($caminhoCompleto, $uploadDir . 'thumb_' . $nomeUnico, 200, 200);
}

echo json_encode([
    'success' => true,
    'filename' => $nomeUnico,
    'original_name' => $_FILES['arquivo']['name'],
    'size' => $_FILES['arquivo']['size'],
    'type' => $_FILES['arquivo']['type']
]);

function criarThumbnail($src, $dest, $largura, $altura) {
    $info = getimagesize($src);
    $tipo = $info[2];
    
    switch ($tipo) {
        case IMAGETYPE_JPEG:
            $img = imagecreatefromjpeg($src);
            break;
        case IMAGETYPE_PNG:
            $img = imagecreatefrompng($src);
            break;
        case IMAGETYPE_GIF:
            $img = imagecreatefromgif($src);
            break;
        default:
            return false;
    }
    
    $imgOrigWidth = imagesx($img);
    $imgOrigHeight = imagesy($img);
    
    // Calcular proporções
    $ratioOrig = $imgOrigWidth / $imgOrigHeight;
    
    if ($largura / $altura > $ratioOrig) {
        $largura = $altura * $ratioOrig;
    } else {
        $altura = $largura / $ratioOrig;
    }
    
    $thumbnail = imagecreatetruecolor($largura, $altura);
    
    // Preservar transparência para PNG e GIF
    if ($tipo == IMAGETYPE_PNG || $tipo == IMAGETYPE_GIF) {
        imagecolortransparent($thumbnail, imagecolorallocatealpha($thumbnail, 0, 0, 0, 127));
        imagealphablending($thumbnail, false);
        imagesavealpha($thumbnail, true);
    }
    
    imagecopyresampled($thumbnail, $img, 0, 0, 0, 0, $largura, $altura, $imgOrigWidth, $imgOrigHeight);
    
    switch ($tipo) {
        case IMAGETYPE_JPEG:
            imagejpeg($thumbnail, $dest, 90);
            break;
        case IMAGETYPE_PNG:
            imagepng($thumbnail, $dest);
            break;
        case IMAGETYPE_GIF:
            imagegif($thumbnail, $dest);
            break;
    }
    
    imagedestroy($img);
    imagedestroy($thumbnail);
    
    return true;
}
?>