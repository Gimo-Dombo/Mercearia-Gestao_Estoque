<?php
// functions.php

// Configuração para não exibir erros na tela
error_reporting(0);
ini_set('display_errors', 0);

require_once 'db.php';

/**
 * Sanitiza dados de entrada
 */
function sanitizeInput($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

/**
 * Verifica se um e-mail já está cadastrado
 */
function checkEmailExists($email) {
    global $mysqli;
    $stmt = $mysqli->prepare("SELECT id FROM usuarios WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->store_result();
    return $stmt->num_rows > 0;
}

/**
 * Verifica se um nome de usuário já está em uso
 */
function checkUsernameExists($username) {
    global $mysqli;
    $stmt = $mysqli->prepare("SELECT id FROM usuarios WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $stmt->store_result();
    return $stmt->num_rows > 0;
}

/**
 * Avalia a força da senha
 */
function passwordStrength($password) {
    $strength = 0;
    
    // Comprimento mínimo
    if (strlen($password) >= 8) $strength++;
    
    // Contém números
    if (preg_match('/[0-9]/', $password)) $strength++;
    
    // Contém letras maiúsculas e minúsculas
    if (preg_match('/[a-z]/', $password) && preg_match('/[A-Z]/', $password)) $strength++;
    
    // Contém caracteres especiais
    if (preg_match('/[^a-zA-Z0-9]/', $password)) $strength++;
    
    return $strength;
}

/**
 * Faz upload da foto de perfil
 */
function uploadProfilePicture($file) {
    $allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];
    $maxSize = 2 * 1024 * 1024; // 2MB
    
    if (!in_array($file['type'], $allowedTypes)) {
        return ['success' => false, 'message' => 'Tipo de arquivo não suportado.'];
    }
    
    if ($file['size'] > $maxSize) {
        return ['success' => false, 'message' => 'O arquivo é muito grande. Tamanho máximo: 2MB.'];
    }
    
    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = uniqid('profile_') . '.' . $ext;
    $destination = 'uploads/profiles/' . $filename;
    
    if (move_uploaded_file($file['tmp_name'], $destination)) {
        return ['success' => true, 'filename' => $filename];
    }
    
    return ['success' => false, 'message' => 'Erro ao fazer upload do arquivo.'];
}

/**
 * Gera um token de verificação
 */
function generateToken($length = 32) {
    return bin2hex(random_bytes($length));
}

/**
 * Gera um número de série único para o produto
 */
function gerarSerieProduto($mysqli, $tipoQuantidade, $quantidadePorEmbalagem = 1) {
    $prefixo = '';
    switch ($tipoQuantidade) {
        case 'unidade': $prefixo = 'UNI'; break;
        case 'caixa': $prefixo = 'CX'; break;
        case 'embalagem': $prefixo = 'EMB'; break;
        case 'saco': $prefixo = 'SAC'; break;
        default: $prefixo = 'OUT';
    }
    
    $ano = date('Y');
    $mes = date('m');
    $sequencia = 1;
    
    // Obter última sequência
    $sql = "SELECT MAX(serie_produto) as ultima_serie FROM produtos_itens 
            WHERE serie_produto LIKE '$prefixo$ano$mes%'";
    $result = $mysqli->query($sql);
    
    if ($result && $row = $result->fetch_assoc() && $row['ultima_serie']) {
        $ultimaSequencia = substr($row['ultima_serie'], -4);
        $sequencia = intval($ultimaSequencia) + 1;
    }
    
    return $prefixo . $ano . $mes . str_pad($sequencia, 4, '0', STR_PAD_LEFT);
}

/**
 * Gera série para embalagem quando aplicável
 */
function gerarSerieEmbalagem($serieProduto, $tipoQuantidade, $quantidadePorEmbalagem) {
    if ($tipoQuantidade === 'unidade' || $quantidadePorEmbalagem <= 1) {
        return null;
    }
    
    return $serieProduto . '-' . str_pad(1, 3, '0', STR_PAD_LEFT) . 
           'a' . str_pad($quantidadePorEmbalagem, 3, '0', STR_PAD_LEFT);
}

/**
 * Registra histórico de preços do produto
 */
function registrarHistoricoPreco($mysqli, $produtoId, $precoCompra, $precoVenda) {
    $sql = "INSERT INTO historico_precos (produto_id, preco_compra, preco_venda) 
            VALUES (?, ?, ?)";
    $stmt = $mysqli->prepare($sql);
    $stmt->bind_param("idd", $produtoId, $precoCompra, $precoVenda);
    return $stmt->execute();
}

/**
 * Registra logs de ações no sistema
 */
function registrarLog($mysqli, $produtoId, $usuarioId, $acao, $descricao) {
    $sql = "INSERT INTO logs_produtos (produto_id, usuario_id, acao, descricao) 
            VALUES (?, ?, ?, ?)";
    $stmt = $mysqli->prepare($sql);
    $stmt->bind_param("iiss", $produtoId, $usuarioId, $acao, $descricao);
    return $stmt->execute();
}

/**
 * Valida dados básicos do produto
 */
function validarDadosProduto($nome, $precoCompra, $precoVenda, $quantidade) {
    if (empty($nome)) return "Nome do produto é obrigatório!";
    if ($precoCompra <= 0) return "Preço de compra deve ser maior que zero!";
    if ($precoVenda <= 0) return "Preço de venda deve ser maior que zero!";
    if ($quantidade < 0) return "Quantidade não pode ser negativa!";
    if ($precoVenda <= $precoCompra) return "Preço de venda deve ser maior que o de compra!";
    return null;
}
?>