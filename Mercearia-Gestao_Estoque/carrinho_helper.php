<?php
function limparCarrinhoCorrompido() {
    if (!isset($_SESSION['carrinho']) || !is_array($_SESSION['carrinho'])) {
        $_SESSION['carrinho'] = [];
        return [];
    }
    
    $carrinho_limpo = [];
    foreach ($_SESSION['carrinho'] as $id => $item) {
        // Verificar estrutura mínima do item
        if (is_array($item) && 
            isset($item['nome']) && 
            isset($item['preco']) && 
            isset($item['quantidade']) &&
            is_numeric($item['preco']) && 
            is_numeric($item['quantidade']) &&
            $item['preco'] > 0 &&
            $item['quantidade'] > 0) {
            
            $carrinho_limpo[$id] = [
                'nome' => $item['nome'],
                'preco' => floatval($item['preco']),
                'preco_original' => isset($item['preco_original']) ? floatval($item['preco_original']) : floatval($item['preco']),
                'imagem' => $item['imagem'] ?? 'images/produto-sem-imagem.jpg',
                'quantidade' => intval($item['quantidade']),
                'desconto' => isset($item['desconto']) ? floatval($item['desconto']) : 0
            ];
        }
    }
    
    $_SESSION['carrinho'] = $carrinho_limpo;
    return $carrinho_limpo;
}

function calcularTotalCarrinho($carrinho) {
    $total = 0;
    foreach ($carrinho as $item) {
        $preco = floatval($item['preco'] ?? 0);
        $quantidade = intval($item['quantidade'] ?? 0);
        $total += $preco * $quantidade;
    }
    return $total;
}

function calcularQuantidadeTotalCarrinho($carrinho) {
    $quantidade = 0;
    foreach ($carrinho as $item) {
        $quantidade += intval($item['quantidade'] ?? 0);
    }
    return $quantidade;
}
?>