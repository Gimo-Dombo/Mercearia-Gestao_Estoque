<?php

// config.php
error_reporting(0);
ini_set('display_errors', 0);

require_once 'db.php';

// Restante do código permanece igual...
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