<?php
// Configuração da conexão com o banco de dados
include '../PHP/Conexao-e-Acesso-Seguranca/conexao.php';

// Função para buscar itens do cardápio com suporte a múltiplos formatos de mídia
function getCardapioDia($mysqli) {
    $stmt = $mysqli->prepare("SELECT *, 
                            CASE 
                                WHEN imagem IS NOT NULL THEN 1 
                                ELSE 0 
                            END AS tem_imagem,
                            CASE
                                WHEN imagem LIKE '%.mp4%' OR imagem LIKE '%.webm%' OR imagem LIKE '%.ogg%' THEN 'video'
                                WHEN imagem LIKE '%.gif%' THEN 'gif'
                                WHEN imagem LIKE '%.jpg%' OR imagem LIKE '%.jpeg%' OR imagem LIKE '%.png%' OR imagem LIKE '%.webp%' THEN 'image'
                                ELSE 'other'
                            END AS tipo_midia
                            FROM cardapio_dia 
                            WHERE ativo = 1 AND disponivel = 1 
                            ORDER BY categoria, destaque DESC, nome");
    $stmt->execute();
    $result = $stmt->get_result();
    $itens = [];
    while ($row = $result->fetch_assoc()) {
        $itens[] = $row;
    }
    return $itens;
}

// Função para buscar itens do cardápio do bar com suporte a múltiplos formatos de mídia
function getCardapioBar($mysqli) {
    $stmt = $mysqli->prepare("SELECT *, 
                            CASE 
                                WHEN imagem IS NOT NULL THEN 1 
                                ELSE 0 
                            END AS tem_imagem,
                            CASE
                                WHEN imagem LIKE '%.mp4%' OR imagem LIKE '%.webm%' OR imagem LIKE '%.ogg%' THEN 'video'
                                WHEN imagem LIKE '%.gif%' THEN 'gif'
                                WHEN imagem LIKE '%.jpg%' OR imagem LIKE '%.jpeg%' OR imagem LIKE '%.png%' OR imagem LIKE '%.webp%' THEN 'image'
                                ELSE 'other'
                            END AS tipo_midia
                            FROM cardapio_bar 
                            WHERE ativo = 1 AND disponivel = 1 
                            ORDER BY categoria, destaque DESC, nome");
    $stmt->execute();
    $result = $stmt->get_result();
    $itens = [];
    while ($row = $result->fetch_assoc()) {
        $itens[] = $row;
    }
    return $itens;
}



// Função para buscar produtos com suporte a múltiplos formatos de mídia
function getProdutos($mysqli) {
    $stmt = $mysqli->prepare("SELECT *, 
                            CASE 
                                WHEN foto_principal IS NOT NULL THEN 1 
                                ELSE 0 
                            END AS tem_imagem,
                            CASE
                                WHEN foto_principal LIKE '%.mp4%' OR foto_principal LIKE '%.webm%' OR foto_principal LIKE '%.ogg%' THEN 'video'
                                WHEN foto_principal LIKE '%.gif%' THEN 'gif'
                                WHEN foto_principal LIKE '%.jpg%' OR foto_principal LIKE '%.jpeg%' OR foto_principal LIKE '%.png%' OR foto_principal LIKE '%.webp%' THEN 'image'
                                ELSE 'other'
                            END AS tipo_midia
                            FROM produtos 
                            WHERE ativo = 1 AND disponivel = 1 
                            ORDER BY categoria, destaque DESC, nome_produto");
    $stmt->execute();
    $result = $stmt->get_result();
    $itens = [];
    while ($row = $result->fetch_assoc()) {
        $itens[] = $row;
    }
    return $itens;
}

// Função para buscar avaliações dos itens
function getAvaliacoes($mysqli, $tipo, $id) {
    $stmt = $mysqli->prepare("SELECT * FROM avaliacoes WHERE tipo_item = ? AND item_id = ? ORDER BY data_avaliacao DESC");
    $stmt->bind_param("si", $tipo, $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $avaliacoes = [];
    while ($row = $result->fetch_assoc()) {
        $avaliacoes[] = $row;
    }
    return $avaliacoes;
}

// Função para calcular a média de avaliações
function getMediaAvaliacoes($mysqli, $tipo, $id) {
    $stmt = $mysqli->prepare("SELECT AVG(nota) as media FROM avaliacoes WHERE tipo_item = ? AND item_id = ?");
    $stmt->bind_param("si", $tipo, $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    if ($row['media'] === null) {
        return 0;
    }
    return round($row['media'], 1);
}

// Obter os dados
$cardapioDia = getCardapioDia($mysqli);
$cardapioBar = getCardapioBar($mysqli);
$produtos = getProdutos($mysqli);

// Agrupar por categoria
function agruparPorCategoria($itens) {
    $agrupados = [];
    foreach ($itens as $item) {
        $categoria = $item['categoria'];
        if (!isset($agrupados[$categoria])) {
            $agrupados[$categoria] = [];
        }
        $agrupados[$categoria][] = $item;
    }
    return $agrupados;
}

$cardapioDiaAgrupado = agruparPorCategoria($cardapioDia);
$cardapioBarAgrupado = agruparPorCategoria($cardapioBar);
$produtosAgrupados = agruparPorCategoria($produtos);
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cardápio Digital - Restaurante</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #1e88e5;
            --primary-dark: #1565c0;
            --primary-light: #42a5f5;
            --secondary-color: #f5f5f5;
            --accent-color: #ff9800;
            --text-color: #333;
            --text-light: #777;
            --white: #ffffff;
            --shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            --transition: all 0.3s ease;
            --success-color: #4caf50;
            --warning-color: #ff9800;
            --danger-color: #f44336;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background-color: var(--secondary-color);
            color: var(--text-color);
            line-height: 1.6;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }

        header {
            background-color: var(--white);
            box-shadow: var(--shadow);
            padding: 20px 0;
            margin-bottom: 30px;
            border-radius: 8px;
            text-align: center;
            animation: fadeInDown 0.8s ease;
            position: relative;
        }

        .header-content {
            position: relative;
        }

        .theme-toggle {
            position: absolute;
            top: 10px;
            right: 20px;
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: var(--text-color);
        }

        h1 {
            color: var(--primary-dark);
            font-size: 2.5rem;
            margin-bottom: 10px;
        }

        .subtitle {
            color: var(--text-light);
            font-size: 1.1rem;
        }

        .tabs {
            display: flex;
            justify-content: center;
            margin-bottom: 30px;
            flex-wrap: wrap;
        }

        .tab-btn {
            padding: 12px 24px;
            margin: 0 10px;
            background: none;
            border: none;
            font-size: 1rem;
            font-weight: 500;
            color: var(--text-light);
            cursor: pointer;
            transition: var(--transition);
            position: relative;
            border-radius: 4px;
        }

        .tab-btn.active {
            color: var(--primary-dark);
            font-weight: 600;
        }

        .tab-btn.active::after {
            content: '';
            position: absolute;
            bottom: -5px;
            left: 50%;
            transform: translateX(-50%);
            width: 50%;
            height: 3px;
            background-color: var(--primary-color);
            border-radius: 3px;
        }

        .tab-btn:hover {
            color: var(--primary-color);
        }

        .tab-content {
            display: none;
            animation: fadeIn 0.5s ease;
        }

        .tab-content.active {
            display: block;
        }

        .section {
            background-color: var(--white);
            border-radius: 8px;
            box-shadow: var(--shadow);
            padding: 25px;
            margin-bottom: 30px;
            overflow: hidden;
        }

        .section-title {
            color: var(--primary-dark);
            font-size: 1.5rem;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--primary-light);
            display: flex;
            align-items: center;
        }

        .section-title i {
            margin-right: 10px;
            color: var(--primary-color);
        }

        .category {
            margin-bottom: 30px;
        }

        .category-title {
            background-color: var(--primary-light);
            color: var(--white);
            padding: 12px 20px;
            border-radius: 6px;
            font-size: 1.2rem;
            margin-bottom: 15px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            cursor: pointer;
            transition: var(--transition);
        }

        .category-title:hover {
            background-color: var(--primary-color);
        }

        .category-title i {
            transition: transform 0.3s ease;
        }

        .category-title.collapsed i {
            transform: rotate(-90deg);
        }

        .category-content {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
            padding: 5px;
        }

        .item {
            background-color: var(--white);
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            transition: var(--transition);
            border: 1px solid #eee;
            position: relative;
        }

        .item:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 16px rgba(0, 0, 0, 0.1);
        }

        .item.destaque::before {
            content: '★ Destaque';
            position: absolute;
            top: 10px;
            right: 10px;
            background-color: var(--accent-color);
            color: white;
            padding: 3px 8px;
            border-radius: 4px;
            font-size: 0.7rem;
            font-weight: bold;
            z-index: 1;
        }

        .item-promocao::before {
            content: 'Promoção';
            position: absolute;
            top: 10px;
            left: 10px;
            background-color: #e91e63;
            color: white;
            padding: 3px 8px;
            border-radius: 4px;
            font-size: 0.7rem;
            font-weight: bold;
            z-index: 1;
        }

        .item-media-container {
            height: 180px;
            overflow: hidden;
            position: relative;
        }

        .item-media-container img,
        .item-media-container video {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s ease;
        }

        .item:hover .item-media-container img,
        .item:hover .item-media-container video {
            transform: scale(1.05);
        }

        .item-default-image {
            width: 100%;
            height: 100%;
            background-color: var(--primary-light);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--white);
            font-size: 3rem;
        }

        .play-icon {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            color: white;
            background-color: rgba(0, 0, 0, 0.5);
            border-radius: 50%;
            width: 50px;
            height: 50px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            z-index: 2;
        }

        .item-details {
            padding: 15px;
        }

        .item-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 8px;
        }

        .item-name {
            font-weight: 600;
            font-size: 1.1rem;
            color: var(--primary-dark);
        }

        .item-price {
            font-weight: 700;
            color: var(--primary-color);
            font-size: 1.1rem;
        }

        .item-desc {
            color: var(--text-light);
            font-size: 0.9rem;
            margin-bottom: 10px;
            min-height: 40px;
        }

        .item-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 0.8rem;
            color: var(--text-light);
        }

        .item-prep-time {
            display: flex;
            align-items: center;
        }

        .item-prep-time i {
            margin-right: 5px;
            color: var(--primary-color);
        }

        .search-container {
            margin-bottom: 25px;
            position: relative;
        }

        .search-input {
            width: 100%;
            padding: 12px 20px;
            border: 2px solid #ddd;
            border-radius: 30px;
            font-size: 1rem;
            transition: var(--transition);
            padding-left: 45px;
        }

        .search-input:focus {
            border-color: var(--primary-color);
            outline: none;
            box-shadow: 0 0 0 3px rgba(30, 136, 229, 0.2);
        }

        .search-icon {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-light);
        }

        .no-results {
            text-align: center;
            padding: 30px;
            color: var(--text-light);
            font-size: 1.1rem;
        }

        .filter-buttons {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }

        .filter-btn {
            padding: 8px 16px;
            background-color: var(--white);
            border: 1px solid #ddd;
            border-radius: 20px;
            cursor: pointer;
            transition: var(--transition);
            font-size: 0.9rem;
        }

        .filter-btn.active {
            background-color: var(--primary-color);
            color: var(--white);
            border-color: var(--primary-color);
        }

        .filter-btn:hover {
            border-color: var(--primary-color);
        }

        .favorite-btn {
            position: absolute;
            top: 10px;
            right: 10px;
            background: none;
            border: none;
            color: #ccc;
            font-size: 1.2rem;
            cursor: pointer;
            z-index: 2;
            transition: var(--transition);
        }

        .favorite-btn.active {
            color: #ff4081;
        }

        .favorite-btn:hover {
            transform: scale(1.2);
        }

        .rating-stars {
            display: flex;
            align-items: center;
            margin-top: 5px;
        }

        .rating-stars .stars {
            color: var(--accent-color);
            margin-right: 5px;
        }

        .rating-stars .rating-value {
            font-size: 0.8rem;
            color: var(--text-light);
        }

        .add-to-cart {
            background-color: var(--primary-color);
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 4px;
            cursor: pointer;
            transition: var(--transition);
            font-size: 0.9rem;
            margin-top: 10px;
            width: 100%;
        }

        .add-to-cart:hover {
            background-color: var(--primary-dark);
        }

        .add-to-cart:disabled {
            background-color: #ccc;
            cursor: not-allowed;
        }

        .item-actions {
            display: flex;
            gap: 10px;
            margin-top: 10px;
        }

        .action-btn {
            flex: 1;
            padding: 8px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            transition: var(--transition);
            font-size: 0.8rem;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
        }

        .action-btn.view-details {
            background-color: var(--primary-light);
            color: white;
        }

        .action-btn.view-details:hover {
            background-color: var(--primary-color);
        }

        .action-btn.rate-item {
            background-color: var(--accent-color);
            color: white;
        }

        .action-btn.rate-item:hover {
            background-color: #f57c00;
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        @keyframes fadeInDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.1); }
            100% { transform: scale(1); }
        }

        /* Modal para mídia ampliada */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.8);
            overflow: auto;
            animation: fadeIn 0.3s;
        }

        .modal-content {
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100%;
            padding: 20px;
        }

        .modal-media {
            max-width: 90%;
            max-height: 90%;
            object-fit: contain;
            border-radius: 8px;
            box-shadow: 0 0 20px rgba(0, 0, 0, 0.5);
        }

        .close-modal {
            position: absolute;
            top: 20px;
            right: 30px;
            color: white;
            font-size: 35px;
            font-weight: bold;
            cursor: pointer;
            transition: var(--transition);
        }

        .close-modal:hover {
            color: var(--accent-color);
        }

        /* Toast notification */
        .toast {
            position: fixed;
            bottom: 20px;
            right: 20px;
            background-color: #4caf50;
            color: white;
            padding: 15px 25px;
            border-radius: 4px;
            box-shadow: var(--shadow);
            z-index: 1001;
            display: none;
            animation: fadeIn 0.3s;
        }

        /* Loading spinner */
        .loading-spinner {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            z-index: 1002;
            justify-content: center;
            align-items: center;
        }

        .spinner {
            width: 50px;
            height: 50px;
            border: 5px solid #f3f3f3;
            border-top: 5px solid var(--primary-color);
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        /* Modal de detalhes */
        .details-modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.8);
            overflow: auto;
            animation: fadeIn 0.3s;
        }

        .details-modal-content {
            background-color: var(--white);
            margin: 5% auto;
            padding: 25px;
            border-radius: 8px;
            box-shadow: var(--shadow);
            width: 80%;
            max-width: 800px;
            position: relative;
        }

        .details-modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 1px solid #eee;
        }

        .details-modal-title {
            font-size: 1.5rem;
            color: var(--primary-dark);
        }

        .details-modal-body {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .details-modal-media {
            width: 100%;
            max-height: 300px;
            object-fit: cover;
            border-radius: 8px;
        }

        .details-modal-info {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .details-modal-description {
            grid-column: span 2;
        }

        .details-modal-price {
            font-size: 1.3rem;
            font-weight: bold;
            color: var(--primary-color);
        }

        .details-modal-promo-price {
            color: var(--accent-color);
            font-weight: bold;
        }

        .details-modal-original-price {
            text-decoration: line-through;
            color: var(--text-light);
            font-size: 0.9rem;
        }

        .details-modal-rating {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .details-modal-reviews {
            margin-top: 20px;
        }

        .review-item {
            padding: 15px 0;
            border-bottom: 1px solid #eee;
        }

        .review-item:last-child {
            border-bottom: none;
        }

        .review-header {
            display: flex;
            justify-content: space-between;
            margin-bottom: 5px;
        }

        .review-author {
            font-weight: bold;
        }

        .review-date {
            color: var(--text-light);
            font-size: 0.8rem;
        }

        .review-stars {
            color: var(--accent-color);
        }

        .review-text {
            margin-top: 5px;
        }

        .rating-form {
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid #eee;
        }

        .rating-form-title {
            margin-bottom: 10px;
            font-weight: bold;
        }

        .star-rating {
            display: flex;
            gap: 5px;
            margin-bottom: 15px;
        }

        .star-rating .star {
            font-size: 1.5rem;
            color: #ddd;
            cursor: pointer;
            transition: var(--transition);
        }

        .star-rating .star.active,
        .star-rating .star:hover {
            color: var(--accent-color);
        }

        .rating-form textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            resize: vertical;
            min-height: 100px;
            margin-bottom: 10px;
        }

        .rating-form button {
            background-color: var(--primary-color);
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 4px;
            cursor: pointer;
            transition: var(--transition);
        }

        .rating-form button:hover {
            background-color: var(--primary-dark);
        }

        /* Carrinho de compras */
        .cart-icon {
            position: fixed;
            bottom: 30px;
            right: 30px;
            background-color: var(--primary-color);
            color: white;
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            cursor: pointer;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
            z-index: 999;
            transition: var(--transition);
        }

        .cart-icon:hover {
            background-color: var(--primary-dark);
            transform: scale(1.1);
        }

        .cart-badge {
            position: absolute;
            top: -5px;
            right: -5px;
            background-color: var(--danger-color);
            color: white;
            border-radius: 50%;
            width: 25px;
            height: 25px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.8rem;
        }

        .cart-modal {
            display: none;
            position: fixed;
            top: 0;
            right: 0;
            width: 100%;
            max-width: 400px;
            height: 100%;
            background-color: var(--white);
            box-shadow: -5px 0 15px rgba(0, 0, 0, 0.1);
            z-index: 1001;
            overflow-y: auto;
            animation: slideInRight 0.3s ease;
        }

        .cart-modal-header {
            padding: 20px;
            border-bottom: 1px solid #eee;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .cart-modal-title {
            font-size: 1.3rem;
            color: var(--primary-dark);
        }

        .close-cart {
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: var(--text-light);
        }

        .cart-modal-body {
            padding: 20px;
        }

        .cart-item {
            display: flex;
            gap: 15px;
            padding: 15px 0;
            border-bottom: 1px solid #eee;
        }

        .cart-item-image {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: 4px;
        }

        .cart-item-details {
            flex: 1;
        }

        .cart-item-name {
            font-weight: bold;
            margin-bottom: 5px;
        }

        .cart-item-price {
            color: var(--primary-color);
            font-weight: bold;
            margin-bottom: 5px;
        }

        .cart-item-actions {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .cart-item-quantity {
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .quantity-btn {
            width: 25px;
            height: 25px;
            border: 1px solid #ddd;
            background-color: #f5f5f5;
            border-radius: 4px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .quantity-value {
            min-width: 30px;
            text-align: center;
        }

        .remove-item {
            color: var(--danger-color);
            cursor: pointer;
            font-size: 0.9rem;
        }

        .cart-total {
            padding: 20px;
            border-top: 1px solid #eee;
            display: flex;
            justify-content: space-between;
            font-size: 1.1rem;
            font-weight: bold;
        }

        .cart-actions {
            padding: 0 20px 20px;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .cart-btn {
            padding: 12px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-weight: bold;
            transition: var(--transition);
        }

        .cart-btn.checkout {
            background-color: var(--success-color);
            color: white;
        }

        .cart-btn.checkout:hover {
            background-color: #3d8b40;
        }

        .cart-btn.clear {
            background-color: var(--danger-color);
            color: white;
        }

        .cart-btn.clear:hover {
            background-color: #d32f2f;
        }

        .empty-cart {
            text-align: center;
            padding: 40px 20px;
            color: var(--text-light);
        }

        .empty-cart i {
            font-size: 3rem;
            margin-bottom: 15px;
            color: #ddd;
        }

        @keyframes slideInRight {
            from {
                transform: translateX(100%);
            }
            to {
                transform: translateX(0);
            }
        }

        /* Dark mode */
        body.dark-mode {
            --primary-color: #42a5f5;
            --primary-dark: #1e88e5;
            --primary-light: #90caf9;
            --secondary-color: #121212;
            --accent-color: #ffa726;
            --text-color: #e0e0e0;
            --text-light: #9e9e9e;
            --white: #1e1e1e;
            --shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
        }

        body.dark-mode .section,
        body.dark-mode header,
        body.dark-mode .item,
        body.dark-mode .filter-btn,
        body.dark-mode .details-modal-content {
            background-color: #2d2d2d;
            border-color: #444;
        }

        body.dark-mode .category-title {
            background-color: var(--primary-dark);
        }

        body.dark-mode .search-input {
            background-color: #333;
            border-color: #444;
            color: var(--text-color);
        }

        body.dark-mode .search-icon {
            color: var(--text-light);
        }

        /* Responsividade */
        @media (max-width: 768px) {
            .category-content {
                grid-template-columns: 1fr;
            }
            
            .tab-btn {
                padding: 10px 15px;
                margin: 0 5px;
                font-size: 0.9rem;
            }
            
            h1 {
                font-size: 2rem;
            }

            .details-modal-content {
                width: 95%;
                margin: 2% auto;
            }

            .details-modal-info {
                grid-template-columns: 1fr;
            }

            .details-modal-description {
                grid-column: span 1;
            }

            .cart-modal {
                max-width: 100%;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <button class="theme-toggle" id="themeToggle">
                <i class="fas fa-moon"></i>
            </button>
            <div class="header-content">
                <h1>Cardápio Digital</h1>
                <p class="subtitle">Sabores que encantam, serviços que impressionam</p>
            </div>
        </header>

        <div class="search-container">
            <i class="fas fa-search search-icon"></i>
            <input type="text" class="search-input" placeholder="Pesquisar no cardápio..." id="searchInput">
        </div>

        <div class="filter-buttons">
            <button class="filter-btn active" data-filter="all">Todos</button>
            <button class="filter-btn" data-filter="destaque">Destaques</button>
            <button class="filter-btn" data-filter="promocao">Promoções</button>
            <button class="filter-btn" data-filter="favoritos">Favoritos</button>
        </div>

        <div class="tabs">
            <button class="tab-btn active" data-tab="cardapio-dia">
                <i class="fas fa-utensils"></i> Cardápio do Dia
            </button>
            <button class="tab-btn" data-tab="cardapio-bar">
                <i class="fas fa-glass-martini-alt"></i> Cardápio do Bar
            </button>
            <button class="tab-btn" data-tab="produtos">
                <i class="fas fa-shopping-basket"></i> Produtos
            </button>
        </div>

        <!-- Cardápio do Dia -->
        <div class="tab-content active" id="cardapio-dia">
            <?php if (empty($cardapioDiaAgrupado)): ?>
                <div class="no-results">
                    <i class="fas fa-info-circle" style="font-size: 2rem; margin-bottom: 15px; color: var(--primary-light);"></i>
                    <p>Nenhum item disponível no cardápio do dia no momento.</p>
                </div>
            <?php else: ?>
                <?php foreach ($cardapioDiaAgrupado as $categoria => $itens): ?>
                    <div class="section">
                        <h2 class="section-title">
                            <i class="fas fa-<?= getCategoryIcon($categoria) ?>"></i>
                            <?= htmlspecialchars($categoria) ?>
                        </h2>
                        <div class="category">
                            <div class="category-title">
                                <span><?= htmlspecialchars($categoria) ?></span>
                                <i class="fas fa-chevron-down"></i>
                            </div>
                            <div class="category-content">
                                <?php foreach ($itens as $item): 
                                    $mediaAvaliacoes = getMediaAvaliacoes($mysqli, 'dia', $item['id']);
                                    $avaliacoes = getAvaliacoes($mysqli, 'dia', $item['id']);
                                ?>
                                    <div class="item <?= $item['destaque'] ? 'destaque' : '' ?> <?= (isset($item['preco_promocional']) && $item['preco_promocional'] > 0) ? 'item-promocao' : '' ?>" 
                                         data-category="<?= htmlspecialchars(strtolower($item['categoria'])) ?>"
                                         data-destaque="<?= $item['destaque'] ? 'true' : 'false' ?>"
                                         data-promocao="<?= (isset($item['preco_promocional']) && $item['preco_promocional'] > 0 ? 'true' : 'false') ?>"
                                         data-id="<?= $item['id'] ?>"
                                         data-type="dia">
                                        <button class="favorite-btn" onclick="toggleFavorite(this, <?= $item['id'] ?>, 'dia')">
                                            <i class="far fa-heart"></i>
                                        </button>
                                        <div class="item-media-container">
                                            <?php if ($item['tem_imagem']): ?>
                                                <?php if ($item['tipo_midia'] === 'video'): ?>
                                                    <video muted loop>
                                                        <source src="data:video/mp4;base64,<?= base64_encode($item['imagem']) ?>" type="video/mp4">
                                                    </video>
                                                    <div class="play-icon">
                                                        <i class="fas fa-play"></i>
                                                    </div>
                                                <?php elseif ($item['tipo_midia'] === 'gif'): ?>
                                                    <img src="data:image/gif;base64,<?= base64_encode($item['imagem']) ?>" 
                                                         alt="<?= htmlspecialchars($item['nome']) ?>"
                                                         onclick="openModal(this)">
                                                <?php else: ?>
                                                    <img src="data:image/jpeg;base64,<?= base64_encode($item['imagem']) ?>" 
                                                         alt="<?= htmlspecialchars($item['nome']) ?>"
                                                         onclick="openModal(this)">
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <div class="item-default-image">
                                                    <i class="fas fa-<?= getCategoryIcon($item['categoria']) ?>"></i>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                        <div class="item-details">
                                            <div class="item-header">
                                                <h3 class="item-name"><?= htmlspecialchars($item['nome']) ?></h3>
                                                <span class="item-price">
                                                    <?php if (isset($item['preco_promocional']) && $item['preco_promocional'] > 0): ?>
                                                        <span style="text-decoration: line-through; color: var(--text-light); font-size: 0.8rem;">
                                                            MZN <?= number_format($item['preco'], 2, ',', '.') ?>
                                                        </span>
                                                        <span style="color: var(--accent-color);">
                                                            MZN <?= number_format($item['preco_promocional'], 2, ',', '.') ?>
                                                        </span>
                                                    <?php else: ?>
                                                        MZN <?= number_format($item['preco'] ?? 0, 2, ',', '.') ?>
                                                    <?php endif; ?>
                                                </span>
                                            </div>
                                            <p class="item-desc"><?= htmlspecialchars($item['descricao']) ?></p>
                                            
                                            <div class="rating-stars">
                                                <div class="stars">
                                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                                        <i class="fas fa-star<?= $i > $mediaAvaliacoes ? '-half-alt' : '' ?>"></i>
                                                    <?php endfor; ?>
                                                </div>
                                                <span class="rating-value"><?= $mediaAvaliacoes > 0 ? $mediaAvaliacoes : 'Sem avaliações' ?></span>
                                            </div>
                                            
                                            <div class="item-footer">
                                                <div class="item-prep-time">
                                                    <i class="fas fa-clock"></i>
                                                    <?= $item['tempo_preparo'] ? $item['tempo_preparo'] . ' min' : 'Pronto em breve' ?>
                                                </div>
                                                <div class="item-custo">
                                                    Custo: MZN <?= number_format($item['custo'] ?? 0, 2, ',', '.') ?>
                                                </div>
                                            </div>
                                            
                                            <div class="item-actions">
                                                <button class="action-btn view-details" onclick="openDetailsModal(<?= $item['id'] ?>, 'dia')">
                                                    <i class="fas fa-info-circle"></i> Detalhes
                                                </button>
                                                <button class="action-btn rate-item" onclick="openRatingModal(<?= $item['id'] ?>, 'dia', '<?= htmlspecialchars($item['nome']) ?>')">
                                                    <i class="fas fa-star"></i> Avaliar
                                                </button>
                                            </div>
                                            
                                            <button class="add-to-cart" onclick="addToCart(<?= $item['id'] ?>, 'dia', '<?= htmlspecialchars($item['nome']) ?>', <?= isset($item['preco_promocional']) && $item['preco_promocional'] > 0 ? $item['preco_promocional'] : $item['preco'] ?>, '<?= $item['tem_imagem'] ? 'data:image/jpeg;base64,' . base64_encode($item['imagem']) : '' ?>')">
                                                <i class="fas fa-shopping-cart"></i> Adicionar
                                            </button>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- Cardápio do Bar -->
        <div class="tab-content" id="cardapio-bar">
            <?php if (empty($cardapioBarAgrupado)): ?>
                <div class="no-results">
                    <i class="fas fa-info-circle" style="font-size: 2rem; margin-bottom: 15px; color: var(--primary-light);"></i>
                    <p>Nenhum item disponível no cardápio do bar no momento.</p>
                </div>
            <?php else: ?>
                <?php foreach ($cardapioBarAgrupado as $categoria => $itens): ?>
                    <div class="section">
                        <h2 class="section-title">
                            <i class="fas fa-<?= getCategoryIcon($categoria) ?>"></i>
                            <?= htmlspecialchars($categoria) ?>
                        </h2>
                        <div class="category">
                            <div class="category-title">
                                <span><?= htmlspecialchars($categoria) ?></span>
                                <i class="fas fa-chevron-down"></i>
                            </div>
                            <div class="category-content">
                                <?php foreach ($itens as $item): 
                                    $mediaAvaliacoes = getMediaAvaliacoes($mysqli, 'bar', $item['id']);
                                    $avaliacoes = getAvaliacoes($mysqli, 'bar', $item['id']);
                                ?>
                                    <div class="item <?= $item['destaque'] ? 'destaque' : '' ?> <?= (isset($item['preco_promocional']) && $item['preco_promocional'] > 0) ? 'item-promocao' : '' ?>" 
                                         data-category="<?= htmlspecialchars(strtolower($item['categoria'])) ?>"
                                         data-destaque="<?= $item['destaque'] ? 'true' : 'false' ?>"
                                         data-promocao="<?= (isset($item['preco_promocional']) && $item['preco_promocional'] > 0 ? 'true' : 'false') ?>"
                                         data-id="<?= $item['id'] ?>"
                                         data-type="bar">
                                        <button class="favorite-btn" onclick="toggleFavorite(this, <?= $item['id'] ?>, 'bar')">
                                            <i class="far fa-heart"></i>
                                        </button>
                                        <div class="item-media-container">
                                            <?php if ($item['tem_imagem']): ?>
                                                <?php if ($item['tipo_midia'] === 'video'): ?>
                                                    <video muted loop>
                                                        <source src="data:video/mp4;base64,<?= base64_encode($item['imagem']) ?>" type="video/mp4">
                                                    </video>
                                                    <div class="play-icon">
                                                        <i class="fas fa-play"></i>
                                                    </div>
                                                <?php elseif ($item['tipo_midia'] === 'gif'): ?>
                                                    <img src="data:image/gif;base64,<?= base64_encode($item['imagem']) ?>" 
                                                         alt="<?= htmlspecialchars($item['nome']) ?>"
                                                         onclick="openModal(this)">
                                                <?php else: ?>
                                                    <img src="data:image/jpeg;base64,<?= base64_encode($item['imagem']) ?>" 
                                                         alt="<?= htmlspecialchars($item['nome']) ?>"
                                                         onclick="openModal(this)">
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <div class="item-default-image">
                                                    <i class="fas fa-<?= getCategoryIcon($item['categoria']) ?>"></i>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                        <div class="item-details">
                                            <div class="item-header">
                                                <h3 class="item-name"><?= htmlspecialchars($item['nome']) ?></h3>
                                                <span class="item-price">
                                                    <?php if (isset($item['preco_promocional']) && $item['preco_promocional'] > 0): ?>
                                                        <span style="text-decoration: line-through; color: var(--text-light); font-size: 0.8rem;">
                                                            MZN <?= number_format($item['preco'], 2, ',', '.') ?>
                                                        </span>
                                                        <span style="color: var(--accent-color);">
                                                            MZN <?= number_format($item['preco_promocional'], 2, ',', '.') ?>
                                                        </span>
                                                    <?php else: ?>
                                                        MZN <?= number_format($item['preco'] ?? 0, 2, ',', '.') ?>
                                                    <?php endif; ?>
                                                </span>
                                            </div>
                                            <p class="item-desc"><?= htmlspecialchars($item['descricao']) ?></p>
                                            
                                            <div class="rating-stars">
                                                <div class="stars">
                                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                                        <i class="fas fa-star<?= $i > $mediaAvaliacoes ? '-half-alt' : '' ?>"></i>
                                                    <?php endfor; ?>
                                                </div>
                                                <span class="rating-value"><?= $mediaAvaliacoes > 0 ? $mediaAvaliacoes : 'Sem avaliações' ?></span>
                                            </div>
                                            
                                            <div class="item-footer">
                                                <div class="item-prep-time">
                                                    <i class="fas fa-clock"></i>
                                                    <?= $item['tempo_preparo'] ? $item['tempo_preparo'] . ' min' : 'Pronto em breve' ?>
                                                </div>
                                                <div class="item-custo">
                                                    Custo: MZN <?= number_format($item['custo'] ?? 0, 2, ',', '.') ?>
                                                </div>
                                            </div>
                                            
                                            <div class="item-actions">
                                                <button class="action-btn view-details" onclick="openDetailsModal(<?= $item['id'] ?>, 'bar')">
                                                    <i class="fas fa-info-circle"></i> Detalhes
                                                </button>
                                                <button class="action-btn rate-item" onclick="openRatingModal(<?= $item['id'] ?>, 'bar', '<?= htmlspecialchars($item['nome']) ?>')">
                                                    <i class="fas fa-star"></i> Avaliar
                                                </button>
                                            </div>
                                            
                                            <button class="add-to-cart" onclick="addToCart(<?= $item['id'] ?>, 'bar', '<?= htmlspecialchars($item['nome']) ?>', <?= isset($item['preco_promocional']) && $item['preco_promocional'] > 0 ? $item['preco_promocional'] : $item['preco'] ?>, '<?= $item['tem_imagem'] ? 'data:image/jpeg;base64,' . base64_encode($item['imagem']) : '' ?>')">
                                                <i class="fas fa-shopping-cart"></i> Adicionar
                                            </button>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- Produtos -->
        <div class="tab-content" id="produtos">
            <?php if (empty($produtosAgrupados)): ?>
                <div class="no-results">
                    <i class="fas fa-info-circle" style="font-size: 2rem; margin-bottom: 15px; color: var(--primary-light);"></i>
                    <p>Nenhum produto disponível no momento.</p>
                </div>
            <?php else: ?>
                <?php foreach ($produtosAgrupados as $categoria => $itens): ?>
                    <div class="section">
                        <h2 class="section-title">
                            <i class="fas fa-<?= getCategoryIcon($categoria) ?>"></i>
                            <?= htmlspecialchars($categoria) ?>
                        </h2>
                        <div class="category">
                            <div class="category-title">
                                <span><?= htmlspecialchars($categoria) ?></span>
                                <i class="fas fa-chevron-down"></i>
                            </div>
                            <div class="category-content">
                                <?php foreach ($itens as $item): 
                                    $mediaAvaliacoes = getMediaAvaliacoes($mysqli, 'produto', $item['id_produto']);
                                    $avaliacoes = getAvaliacoes($mysqli, 'produto', $item['id_produto']);
                                ?>
                                    <div class="item <?= $item['destaque'] ? 'destaque' : '' ?> <?= (isset($item['preco_promocional']) && $item['preco_promocional'] > 0) ? 'item-promocao' : '' ?>" 
                                         data-category="<?= htmlspecialchars(strtolower($item['categoria'])) ?>"
                                         data-destaque="<?= $item['destaque'] ? 'true' : 'false' ?>"
                                         data-promocao="<?= (isset($item['preco_promocional']) && $item['preco_promocional'] > 0 ? 'true' : 'false') ?>"
                                         data-id="<?= $item['id_produto'] ?>"
                                         data-type="produto">
                                        <button class="favorite-btn" onclick="toggleFavorite(this, <?= $item['id_produto'] ?>, 'produto')">
                                            <i class="far fa-heart"></i>
                                        </button>
                                        <div class="item-media-container">
                                            <?php if ($item['tem_imagem'] && !empty($item['foto_principal'])): ?>
                                                <?php if ($item['tipo_midia'] === 'video'): ?>
                                                    <video muted loop>
                                                        <source src="<?= htmlspecialchars($item['foto_principal']) ?>" type="video/mp4">
                                                    </video>
                                                    <div class="play-icon">
                                                        <i class="fas fa-play"></i>
                                                    </div>
                                                <?php elseif ($item['tipo_midia'] === 'gif'): ?>
                                                    <img src="<?= htmlspecialchars($item['foto_principal']) ?>" 
                                                         alt="<?= htmlspecialchars($item['nome_produto']) ?>"
                                                         onclick="openModal(this)">
                                                <?php else: ?>
                                                    <img src="<?= htmlspecialchars($item['foto_principal']) ?>" 
                                                         alt="<?= htmlspecialchars($item['nome_produto']) ?>"
                                                         onclick="openModal(this)">
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <div class="item-default-image">
                                                    <i class="fas fa-<?= getCategoryIcon($item['categoria']) ?>"></i>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                        <div class="item-details">
                                            <div class="item-header">
                                                <h3 class="item-name"><?= htmlspecialchars($item['nome_produto']) ?></h3>
                                                <span class="item-price">
                                                    <?php if (isset($item['preco_promocional']) && $item['preco_promocional'] > 0): ?>
                                                        <span style="text-decoration: line-through; color: var(--text-light); font-size: 0.8rem;">
                                                            MZN <?= number_format($item['preco_venda'], 2, ',', '.') ?>
                                                        </span>
                                                        <span style="color: var(--accent-color);">
                                                            MZN <?= number_format($item['preco_promocional'], 2, ',', '.') ?>
                                                        </span>
                                                    <?php else: ?>
                                                        MZN <?= number_format($item['preco_venda'], 2, ',', '.') ?>
                                                    <?php endif; ?>
                                                </span>
                                            </div>
                                            <p class="item-desc"><?= htmlspecialchars($item['descricao']) ?></p>
                                            
                                            <div class="rating-stars">
                                                <div class="stars">
                                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                                        <i class="fas fa-star<?= $i > $mediaAvaliacoes ? '-half-alt' : '' ?>"></i>
                                                    <?php endfor; ?>
                                                </div>
                                                <span class="rating-value"><?= $mediaAvaliacoes > 0 ? $mediaAvaliacoes : 'Sem avaliações' ?></span>
                                            </div>
                                            
                                            <div class="item-footer">
                                                <div class="item-prep-time">
                                                    <i class="fas fa-box"></i>
                                                    Estoque: <?= $item['quantidade_estoque'] ?>
                                                </div>
                                                <div class="item-custo">
                                                    Custo: MZN <?= number_format($item['preco_compra'], 2, ',', '.') ?>
                                                </div>
                                            </div>
                                            
                                            <div class="item-actions">
                                                <button class="action-btn view-details" onclick="openDetailsModal(<?= $item['id_produto'] ?>, 'produto')">
                                                    <i class="fas fa-info-circle"></i> Detalhes
                                                </button>
                                                <button class="action-btn rate-item" onclick="openRatingModal(<?= $item['id_produto'] ?>, 'produto', '<?= htmlspecialchars($item['nome_produto']) ?>')">
                                                    <i class="fas fa-star"></i> Avaliar
                                                </button>
                                            </div>
                                            
                                            <button class="add-to-cart" onclick="addToCart(<?= $item['id_produto'] ?>, 'produto', '<?= htmlspecialchars($item['nome_produto']) ?>', <?= isset($item['preco_promocional']) && $item['preco_promocional'] > 0 ? $item['preco_promocional'] : $item['preco_venda'] ?>, '<?= $item['tem_imagem'] && !empty($item['foto_principal']) ? htmlspecialchars($item['foto_principal']) : '' ?>')" <?= $item['quantidade_estoque'] <= 0 ? 'disabled' : '' ?>>
                                                <i class="fas fa-shopping-cart"></i> <?= $item['quantidade_estoque'] <= 0 ? 'Esgotado' : 'Adicionar' ?>
                                            </button>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Modal para mídia ampliada -->
    <div id="imageModal" class="modal">
        <span class="close-modal" onclick="closeModal()">&times;</span>
        <div class="modal-content">
            <img id="modalImage" class="modal-media" src="">
            <video id="modalVideo" class="modal-media" controls style="display: none;"></video>
        </div>
    </div>

    <!-- Modal de detalhes -->
    <div id="detailsModal" class="details-modal">
        <div class="details-modal-content">
            <div class="details-modal-header">
                <h2 class="details-modal-title" id="detailsModalTitle"></h2>
                <span class="close-modal" onclick="closeDetailsModal()">&times;</span>
            </div>
            <div class="details-modal-body" id="detailsModalBody">
                <!-- Conteúdo será preenchido via JavaScript -->
            </div>
        </div>
    </div>

    <!-- Modal de avaliação -->
    <div id="ratingModal" class="details-modal">
        <div class="details-modal-content">
            <div class="details-modal-header">
                <h2 class="details-modal-title">Avaliar <span id="ratingItemName"></span></h2>
                <span class="close-modal" onclick="closeRatingModal()">&times;</span>
            </div>
            <div class="details-modal-body">
                <form id="ratingForm" class="rating-form">
                    <input type="hidden" id="ratingItemId">
                    <input type="hidden" id="ratingItemType">
                    
                    <div class="rating-form-title">Sua avaliação</div>
                    <div class="star-rating" id="starRating">
                        <i class="far fa-star star" data-rating="1"></i>
                        <i class="far fa-star star" data-rating="2"></i>
                        <i class="far fa-star star" data-rating="3"></i>
                        <i class="far fa-star star" data-rating="4"></i>
                        <i class="far fa-star star" data-rating="5"></i>
                    </div>
                    <input type="hidden" id="selectedRating" name="rating" value="0">
                    
                    <textarea id="reviewText" name="review" placeholder="Deixe seu comentário (opcional)"></textarea>
                    
                    <button type="button" onclick="submitRating()">Enviar Avaliação</button>
                </form>
            </div>
        </div>
    </div>

    <!-- Carrinho de compras -->
    <div class="cart-icon" onclick="toggleCart()">
        <i class="fas fa-shopping-cart"></i>
        <span class="cart-badge" id="cartBadge">0</span>
    </div>

    <div class="cart-modal" id="cartModal">
        <div class="cart-modal-header">
            <h3 class="cart-modal-title">Seu Carrinho</h3>
            <button class="close-cart" onclick="toggleCart()">&times;</button>
        </div>
        <div class="cart-modal-body" id="cartItems">
            <div class="empty-cart">
                <i class="fas fa-shopping-cart"></i>
                <p>Seu carrinho está vazio</p>
            </div>
        </div>
        <div class="cart-total" id="cartTotal" style="display: none;">
            <span>Total:</span>
            <span id="totalAmount">MZN 0,00</span>
        </div>
        <div class="cart-actions" id="cartActions" style="display: none;">
            <button class="cart-btn checkout" onclick="checkout()">Finalizar Compra</button>
            <button class="cart-btn clear" onclick="clearCart()">Limpar Carrinho</button>
        </div>
    </div>

    <!-- Toast notification -->
    <div id="toast" class="toast"></div>

    <!-- Loading spinner -->
    <div class="loading-spinner" id="loadingSpinner">
        <div class="spinner"></div>
    </div>

    <script>
        // Função para obter ícone baseado na categoria
        function getCategoryIcon(category) {
            const icons = {
                'bebidas': 'glass-martini-alt',
                'cervejas': 'beer',
                'vinhos': 'wine-glass-alt',
                'drinks': 'cocktail',
                'pratos principais': 'utensils',
                'entradas': 'bread-slice',
                'sobremesas': 'ice-cream',
                'lanches': 'hamburger',
                'saladas': 'leaf',
                'peixes': 'fish',
                'carnes': 'drumstick-bite',
                'massas': 'pizza-slice',
                'vegetariano': 'carrot',
                'vegano': 'seedling',
                'promoções': 'tag',
                'especiais': 'star',
                'default': 'utensils'
            };

            const lowerCategory = category.toLowerCase();
            for (const [key, value] of Object.entries(icons)) {
                if (lowerCategory.includes(key)) {
                    return value;
                }
            }
            return icons['default'];
        }

        // Tabs functionality
        const tabBtns = document.querySelectorAll('.tab-btn');
        const tabContents = document.querySelectorAll('.tab-content');

        tabBtns.forEach(btn => {
            btn.addEventListener('click', () => {
                const tabId = btn.getAttribute('data-tab');
                
                // Remove active class from all buttons and contents
                tabBtns.forEach(b => b.classList.remove('active'));
                tabContents.forEach(c => c.classList.remove('active'));
                
                // Add active class to clicked button and corresponding content
                btn.classList.add('active');
                document.getElementById(tabId).classList.add('active');
                
                // Atualizar o carrinho para refletir possíveis mudanças
                updateCartUI();
            });
        });

        // Category accordion functionality
        const categoryTitles = document.querySelectorAll('.category-title');
        
        categoryTitles.forEach(title => {
            title.addEventListener('click', () => {
                const content = title.nextElementSibling;
                title.classList.toggle('collapsed');
                
                if (title.classList.contains('collapsed')) {
                    content.style.display = 'none';
                } else {
                    content.style.display = 'grid';
                }
            });
        });

        // Search functionality
        const searchInput = document.getElementById('searchInput');
        
        searchInput.addEventListener('input', () => {
            const searchTerm = searchInput.value.toLowerCase();
            const activeTab = document.querySelector('.tab-content.active');
            
            if (!activeTab) return;
            
            const items = activeTab.querySelectorAll('.item');
            let hasResults = false;
            
            items.forEach(item => {
                const name = item.querySelector('.item-name').textContent.toLowerCase();
                const desc = item.querySelector('.item-desc').textContent.toLowerCase();
                
                if (name.includes(searchTerm) || desc.includes(searchTerm)) {
                    item.style.display = 'block';
                    hasResults = true;
                } else {
                    item.style.display = 'none';
                }
            });
            
            // Show no results message if no items match
            const noResults = activeTab.querySelector('.no-results');
            if (!hasResults && !noResults) {
                const noResultsDiv = document.createElement('div');
                noResultsDiv.className = 'no-results';
                noResultsDiv.innerHTML = `
                    <i class="fas fa-search" style="font-size: 2rem; margin-bottom: 15px; color: var(--primary-light);"></i>
                    <p>Nenhum resultado encontrado para "${searchTerm}"</p>
                `;
                activeTab.appendChild(noResultsDiv);
            } else if (hasResults && noResults) {
                noResults.remove();
            }
        });

        // Filter functionality
        const filterBtns = document.querySelectorAll('.filter-btn');
        
        filterBtns.forEach(btn => {
            btn.addEventListener('click', () => {
                const filter = btn.getAttribute('data-filter');
                
                // Update active button
                filterBtns.forEach(b => b.classList.remove('active'));
                btn.classList.add('active');
                
                // Filter items
                const activeTab = document.querySelector('.tab-content.active');
                if (!activeTab) return;
                
                const items = activeTab.querySelectorAll('.item');
                
                items.forEach(item => {
                    const isDestaque = item.getAttribute('data-destaque') === 'true';
                    const isPromocao = item.getAttribute('data-promocao') === 'true';
                    const isFavorite = item.querySelector('.favorite-btn').classList.contains('active');
                    
                    switch (filter) {
                        case 'all':
                            item.style.display = 'block';
                            break;
                        case 'destaque':
                            item.style.display = isDestaque ? 'block' : 'none';
                            break;
                        case 'promocao':
                            item.style.display = isPromocao ? 'block' : 'none';
                            break;
                        case 'favoritos':
                            item.style.display = isFavorite ? 'block' : 'none';
                            break;
                        default:
                            item.style.display = 'block';
                    }
                });
            });
        });

        // Modal functionality for images and videos
        function openMedia(element) {
            const modal = document.getElementById('imageModal');
            const modalImg = document.getElementById('modalImage');
            const modalVideo = document.getElementById('modalVideo');
            
            modal.style.display = 'flex';
            
            if (element.tagName === 'IMG') {
                modalImg.src = element.src;
                modalImg.style.display = 'block';
                modalVideo.style.display = 'none';
            } else if (element.tagName === 'VIDEO') {
                modalVideo.src = element.querySelector('source').src;
                modalVideo.style.display = 'block';
                modalImg.style.display = 'none';
                modalVideo.play();
            }
        }

        function closeModal() {
            const modal = document.getElementById('imageModal');
            const modalVideo = document.getElementById('modalVideo');
            
            modal.style.display = 'none';
            modalVideo.pause();
        }

        // Close modal when clicking outside the media
        window.addEventListener('click', (event) => {
            const modal = document.getElementById('imageModal');
            if (event.target === modal) {
                closeModal();
            }
        });

        // Initialize all categories as expanded
        document.querySelectorAll('.category-content').forEach(content => {
            content.style.display = 'grid';
        });

        // Favorite functionality
        function toggleFavorite(btn, id, type) {
            btn.classList.toggle('active');
            btn.querySelector('i').classList.toggle('far');
            btn.querySelector('i').classList.toggle('fas');
            
            // Animation effect
            btn.style.animation = 'pulse 0.5s';
            setTimeout(() => {
                btn.style.animation = '';
            }, 500);
            
            // Save to localStorage
            const favorites = JSON.parse(localStorage.getItem('favorites')) || {};
            const key = `${type}_${id}`;
            
            if (btn.classList.contains('active')) {
                favorites[key] = true;
                showToast('Item adicionado aos favoritos');
            } else {
                delete favorites[key];
                showToast('Item removido dos favoritos');
            }
            
            localStorage.setItem('favorites', JSON.stringify(favorites));
            
            // Update filter if favorites tab is active
            const activeFilter = document.querySelector('.filter-btn.active');
            if (activeFilter && activeFilter.getAttribute('data-filter') === 'favoritos') {
                activeFilter.click(); // Trigger filter again
            }
        }

        // Show toast notification
        function showToast(message, type = 'success') {
            const toast = document.getElementById('toast');
            toast.textContent = message;
            
            // Set color based on type
            if (type === 'success') {
                toast.style.backgroundColor = '#4caf50';
            } else if (type === 'error') {
                toast.style.backgroundColor = '#f44336';
            } else if (type === 'warning') {
                toast.style.backgroundColor = '#ff9800';
            }
            
            toast.style.display = 'block';
            
            setTimeout(() => {
                toast.style.display = 'none';
            }, 3000);
        }

        // Load favorites from localStorage and mark them
        function loadFavorites() {
            const favorites = JSON.parse(localStorage.getItem('favorites')) || {};
            
            Object.keys(favorites).forEach(key => {
                const [type, id] = key.split('_');
                const btn = document.querySelector(`.item[data-id="${id}"][data-type="${type}"] .favorite-btn`);
                if (btn) {
                    btn.classList.add('active');
                    btn.querySelector('i').classList.remove('far');
                    btn.querySelector('i').classList.add('fas');
                }
            });
        }

        // Play videos on hover
        document.querySelectorAll('.item-media-container video').forEach(video => {
            video.parentElement.addEventListener('mouseenter', () => {
                video.play();
            });
            
            video.parentElement.addEventListener('mouseleave', () => {
                video.pause();
                video.currentTime = 0;
            });
        });

        // Modal de detalhes
        function openDetailsModal(id, type) {
            const modal = document.getElementById('detailsModal');
            const titleElement = document.getElementById('detailsModalTitle');
            const bodyElement = document.getElementById('detailsModalBody');
            
            // Mostrar spinner de carregamento
            bodyElement.innerHTML = '<div style="text-align: center; padding: 20px;"><div class="spinner"></div></div>';
            modal.style.display = 'block';
            
            // Simular requisição AJAX para buscar detalhes (na implementação real, substituir por chamada real ao servidor)
            setTimeout(() => {
                // Encontrar o item no DOM
                const itemElement = document.querySelector(`.item[data-id="${id}"][data-type="${type}"]`);
                
                if (itemElement) {
                    const name = itemElement.querySelector('.item-name').textContent;
                    const price = itemElement.querySelector('.item-price').innerHTML;
                    const description = itemElement.querySelector('.item-desc').textContent;
                    const prepTime = itemElement.querySelector('.item-prep-time').innerHTML;
                    const custo = itemElement.querySelector('.item-custo').textContent;
                    
                    // Verificar se tem imagem
                    let mediaHtml = '';
                    const mediaContainer = itemElement.querySelector('.item-media-container');
                    if (mediaContainer.querySelector('img')) {
                        const imgSrc = mediaContainer.querySelector('img').src;
                        mediaHtml = `<img src="${imgSrc}" class="details-modal-media">`;
                    } else if (mediaContainer.querySelector('video')) {
                        const videoSrc = mediaContainer.querySelector('video source').src;
                        mediaHtml = `<video controls class="details-modal-media"><source src="${videoSrc}" type="video/mp4"></video>`;
                    } else {
                        const icon = mediaContainer.querySelector('.item-default-image i').className;
                        mediaHtml = `<div class="item-default-image" style="height: 300px;"><i class="${icon}"></i></div>`;
                    }
                    
                    // Montar HTML do modal
                    titleElement.textContent = name;
                    
                    bodyElement.innerHTML = `
                        ${mediaHtml}
                        <div class="details-modal-info">
                            <div>
                                <h3>Preço</h3>
                                <div class="details-modal-price">${price}</div>
                            </div>
                            <div>
                                <h3>Tempo de Preparo</h3>
                                <div>${prepTime}</div>
                            </div>
                            <div class="details-modal-description">
                                <h3>Descrição</h3>
                                <p>${description}</p>
                            </div>
                            <div>
                                <h3>Custo</h3>
                                <div>${custo}</div>
                            </div>
                        </div>
                        <div class="details-modal-rating">
                            <h3>Avaliações</h3>
                            <div class="details-modal-reviews" id="itemReviews">
                                <!-- Avaliações serão carregadas aqui -->
                                <p>Carregando avaliações...</p>
                            </div>
                        </div>
                    `;
                    
                    // Carregar avaliações (simulado)
                    loadReviews(id, type);
                } else {
                    bodyElement.innerHTML = '<p>Não foi possível carregar os detalhes deste item.</p>';
                }
            }, 500);
        }

        function closeDetailsModal() {
            document.getElementById('detailsModal').style.display = 'none';
        }

        // Carregar avaliações (simulado - na implementação real, buscar do servidor)
        function loadReviews(id, type) {
            const reviewsContainer = document.getElementById('itemReviews');
            
            // Simular atraso de rede
            setTimeout(() => {
                // Avaliações de exemplo - na prática, você buscaria isso do servidor
                const reviews = [
                    {
                        author: 'Cliente Satisfeito',
                        date: '10/05/2023',
                        rating: 5,
                        comment: 'Excelente produto, superou minhas expectativas!'
                    },
                    {
                        author: 'Cliente Regular',
                        date: '05/05/2023',
                        rating: 4,
                        comment: 'Muito bom, mas poderia ter um pouco mais de tempero.'
                    }
                ];
                
                if (reviews.length > 0) {
                    let reviewsHtml = '';
                    reviews.forEach(review => {
                        let starsHtml = '';
                        for (let i = 1; i <= 5; i++) {
                            starsHtml += `<i class="fas fa-star${i > review.rating ? '-half-alt' : ''}"></i>`;
                        }
                        
                        reviewsHtml += `
                            <div class="review-item">
                                <div class="review-header">
                                    <span class="review-author">${review.author}</span>
                                    <span class="review-date">${review.date}</span>
                                </div>
                                <div class="review-stars">${starsHtml}</div>
                                <div class="review-text">${review.comment}</div>
                            </div>
                        `;
                    });
                    
                    reviewsContainer.innerHTML = reviewsHtml;
                } else {
                    reviewsContainer.innerHTML = '<p>Este item ainda não possui avaliações. Seja o primeiro a avaliar!</p>';
                }
            }, 800);
        }

        // Modal de avaliação
        function openRatingModal(id, type, name) {
            const modal = document.getElementById('ratingModal');
            document.getElementById('ratingItemName').textContent = name;
            document.getElementById('ratingItemId').value = id;
            document.getElementById('ratingItemType').value = type;
            document.getElementById('selectedRating').value = 0;
            document.getElementById('reviewText').value = '';
            
            // Reset stars
            const stars = document.querySelectorAll('#starRating .star');
            stars.forEach(star => {
                star.classList.remove('fas', 'active');
                star.classList.add('far');
            });
            
            modal.style.display = 'block';
        }

        function closeRatingModal() {
            document.getElementById('ratingModal').style.display = 'none';
        }

        // Star rating interaction
        document.querySelectorAll('#starRating .star').forEach(star => {
            star.addEventListener('click', function() {
                const rating = parseInt(this.getAttribute('data-rating'));
                document.getElementById('selectedRating').value = rating;
                
                const stars = document.querySelectorAll('#starRating .star');
                stars.forEach((s, index) => {
                    if (index < rating) {
                        s.classList.remove('far');
                        s.classList.add('fas', 'active');
                    } else {
                        s.classList.remove('fas', 'active');
                        s.classList.add('far');
                    }
                });
            });
            
            star.addEventListener('mouseover', function() {
                const rating = parseInt(this.getAttribute('data-rating'));
                const stars = document.querySelectorAll('#starRating .star');
                
                stars.forEach((s, index) => {
                    if (index < rating) {
                        s.classList.remove('far');
                        s.classList.add('fas');
                    }
                });
            });
            
            star.addEventListener('mouseout', function() {
                const selectedRating = parseInt(document.getElementById('selectedRating').value);
                const stars = document.querySelectorAll('#starRating .star');
                
                stars.forEach((s, index) => {
                    if (index >= selectedRating) {
                        s.classList.remove('fas');
                        s.classList.add('far');
                    }
                });
            });
        });

        // Submeter avaliação
        function submitRating() {
            const rating = document.getElementById('selectedRating').value;
            const review = document.getElementById('reviewText').value;
            const itemId = document.getElementById('ratingItemId').value;
            const itemType = document.getElementById('ratingItemType').value;
            
            if (rating == 0) {
                showToast('Por favor, selecione uma avaliação', 'error');
                return;
            }
            
            // Mostrar spinner
            const spinner = document.getElementById('loadingSpinner');
            spinner.style.display = 'flex';
            
            // Simular envio para o servidor
            setTimeout(() => {
                spinner.style.display = 'none';
                closeRatingModal();
                showToast('Avaliação enviada com sucesso! Obrigado por seu feedback.');
                
                // Na implementação real, você enviaria os dados para o servidor:
                // const formData = new FormData();
                // formData.append('item_id', itemId);
                // formData.append('item_type', itemType);
                // formData.append('rating', rating);
                // formData.append('review', review);
                
                // fetch('submit_rating.php', {
                //     method: 'POST',
                //     body: formData
                // })
                // .then(response => response.json())
                // .then(data => {
                //     spinner.style.display = 'none';
                //     if (data.success) {
                //         showToast('Avaliação enviada com sucesso!');
                //         closeRatingModal();
                //     } else {
                //         showToast(data.message || 'Erro ao enviar avaliação', 'error');
                //     }
                // })
                // .catch(error => {
                //     spinner.style.display = 'none';
                //     showToast('Erro ao conectar com o servidor', 'error');
                // });
            }, 1500);
        }

        // Carrinho de compras
        function getCart() {
            return JSON.parse(localStorage.getItem('cart')) || [];
        }

        function saveCart(cart) {
            localStorage.setItem('cart', JSON.stringify(cart));
        }

        function addToCart(id, type, name, price, image) {
            const cart = getCart();
            const existingItem = cart.find(item => item.id === id && item.type === type);
            
            if (existingItem) {
                existingItem.quantity += 1;
            } else {
                cart.push({
                    id,
                    type,
                    name,
                    price,
                    image,
                    quantity: 1
                });
            }
            
            saveCart(cart);
            updateCartUI();
            showToast(`${name} adicionado ao carrinho`);
        }

        function removeFromCart(id, type) {
            let cart = getCart();
            cart = cart.filter(item => !(item.id === id && item.type === type));
            saveCart(cart);
            updateCartUI();
            showToast('Item removido do carrinho');
        }

        function updateCartItemQuantity(id, type, quantity) {
            if (quantity < 1) return;
            
            const cart = getCart();
            const item = cart.find(item => item.id === id && item.type === type);
            
            if (item) {
                item.quantity = quantity;
                saveCart(cart);
                updateCartUI();
            }
        }

        function updateCartUI() {
            const cart = getCart();
            const cartBadge = document.getElementById('cartBadge');
            const cartItemsContainer = document.getElementById('cartItems');
            const cartTotal = document.getElementById('cartTotal');
            const cartActions = document.getElementById('cartActions');
            
            // Atualizar badge
            const totalItems = cart.reduce((sum, item) => sum + item.quantity, 0);
            cartBadge.textContent = totalItems;
            
            if (cart.length === 0) {
                cartItemsContainer.innerHTML = `
                    <div class="empty-cart">
                        <i class="fas fa-shopping-cart"></i>
                        <p>Seu carrinho está vazio</p>
                    </div>
                `;
                cartTotal.style.display = 'none';
                cartActions.style.display = 'none';
                return;
            }
            
            // Mostrar itens do carrinho
            let itemsHtml = '';
            let totalAmount = 0;
            
            cart.forEach(item => {
                totalAmount += item.price * item.quantity;
                
                itemsHtml += `
                    <div class="cart-item">
                        ${item.image ? `<img src="${item.image}" class="cart-item-image" alt="${item.name}">` : '<div class="item-default-image" style="width: 80px; height: 80px;"><i class="fas fa-utensils"></i></div>'}
                        <div class="cart-item-details">
                            <div class="cart-item-name">${item.name}</div>
                            <div class="cart-item-price">MZN ${item.price.toFixed(2).replace('.', ',')}</div>
                            <div class="cart-item-actions">
                                <div class="cart-item-quantity">
                                    <button class="quantity-btn" onclick="updateCartItemQuantity(${item.id}, '${item.type}', ${item.quantity - 1})">-</button>
                                    <span class="quantity-value">${item.quantity}</span>
                                    <button class="quantity-btn" onclick="updateCartItemQuantity(${item.id}, '${item.type}', ${item.quantity + 1})">+</button>
                                </div>
                                <div class="remove-item" onclick="removeFromCart(${item.id}, '${item.type}')">
                                    <i class="fas fa-trash"></i> Remover
                                </div>
                            </div>
                        </div>
                    </div>
                `;
            });
            
            cartItemsContainer.innerHTML = itemsHtml;
            document.getElementById('totalAmount').textContent = `MZN ${totalAmount.toFixed(2).replace('.', ',')}`;
            cartTotal.style.display = 'flex';
            cartActions.style.display = 'flex';
        }

        function toggleCart() {
            const cartModal = document.getElementById('cartModal');
            if (cartModal.style.display === 'block') {
                cartModal.style.display = 'none';
            } else {
                cartModal.style.display = 'block';
                updateCartUI();
            }
        }

        function clearCart() {
            if (confirm('Tem certeza que deseja limpar seu carrinho?')) {
                localStorage.removeItem('cart');
                updateCartUI();
                showToast('Carrinho limpo com sucesso');
            }
        }

        function checkout() {
            const spinner = document.getElementById('loadingSpinner');
            spinner.style.display = 'flex';
            
            // Simular processamento do pedido
            setTimeout(() => {
                spinner.style.display = 'none';
                localStorage.removeItem('cart');
                updateCartUI();
                toggleCart();
                showToast('Pedido realizado com sucesso! Obrigado por sua compra.', 'success');
                
                // Na implementação real, você enviaria os dados para o servidor:
                // const cart = getCart();
                // fetch('checkout.php', {
                //     method: 'POST',
                //     headers: {
                //         'Content-Type': 'application/json'
                //     },
                //     body: JSON.stringify({ items: cart })
                // })
                // .then(response => response.json())
                // .then(data => {
                //     spinner.style.display = 'none';
                //     if (data.success) {
                //         localStorage.removeItem('cart');
                //         updateCartUI();
                //         toggleCart();
                //         showToast('Pedido realizado com sucesso!', 'success');
                //     } else {
                //         showToast(data.message || 'Erro ao finalizar pedido', 'error');
                //     }
                // })
                // .catch(error => {
                //     spinner.style.display = 'none';
                //     showToast('Erro ao conectar com o servidor', 'error');
                // });
            }, 2000);
        }

        // Tema escuro/claro
        function toggleTheme() {
            const body = document.body;
            const themeToggle = document.getElementById('themeToggle');
            
            body.classList.toggle('dark-mode');
            
            if (body.classList.contains('dark-mode')) {
                themeToggle.innerHTML = '<i class="fas fa-sun"></i>';
                localStorage.setItem('theme', 'dark');
            } else {
                themeToggle.innerHTML = '<i class="fas fa-moon"></i>';
                localStorage.setItem('theme', 'light');
            }
        }

        // Verificar tema salvo
        function checkSavedTheme() {
            const savedTheme = localStorage.getItem('theme');
            const themeToggle = document.getElementById('themeToggle');
            
            if (savedTheme === 'dark') {
                document.body.classList.add('dark-mode');
                themeToggle.innerHTML = '<i class="fas fa-sun"></i>';
            } else {
                document.body.classList.remove('dark-mode');
                themeToggle.innerHTML = '<i class="fas fa-moon"></i>';
            }
        }

        // Initialize on page load
        document.addEventListener('DOMContentLoaded', () => {
            loadFavorites();
            updateCartUI();
            checkSavedTheme();
            
            // Configurar botão de tema
            document.getElementById('themeToggle').addEventListener('click', toggleTheme);
            
            // Make media containers clickable
            document.querySelectorAll('.item-media-container img, .item-media-container video').forEach(media => {
                media.addEventListener('click', (e) => {
                    e.stopPropagation();
                    openMedia(media);
                });
            });
            
            // Make play icons clickable
            document.querySelectorAll('.play-icon').forEach(icon => {
                icon.addEventListener('click', (e) => {
                    e.stopPropagation();
                    const video = icon.previousElementSibling;
                    openMedia(video);
                });
            });
            
            // Fechar modais ao clicar fora
            window.addEventListener('click', (event) => {
                const detailsModal = document.getElementById('detailsModal');
                if (event.target === detailsModal) {
                    closeDetailsModal();
                }
                
                const ratingModal = document.getElementById('ratingModal');
                if (event.target === ratingModal) {
                    closeRatingModal();
                }
                
                const cartModal = document.getElementById('cartModal');
                if (event.target === cartModal) {
                    toggleCart();
                }
            });
        });
    </script>
</body>
</html>

<?php
// Função auxiliar para obter ícone baseado na categoria (versão PHP)
function getCategoryIcon($category) {
    $icons = [
        'bebidas' => 'glass-martini-alt',
        'cervejas' => 'beer',
        'vinhos' => 'wine-glass-alt',
        'drinks' => 'cocktail',
        'pratos principais' => 'utensils',
        'entradas' => 'bread-slice',
        'sobremesas' => 'ice-cream',
        'lanches' => 'hamburger',
        'saladas' => 'leaf',
        'peixes' => 'fish',
        'carnes' => 'drumstick-bite',
        'massas' => 'pizza-slice',
        'vegetariano' => 'carrot',
        'vegano' => 'seedling',
        'promoções' => 'tag',
        'especiais' => 'star'
    ];

    $lowerCategory = strtolower($category);
    foreach ($icons as $key => $icon) {
        if (strpos($lowerCategory, $key) !== false) {
            return $icon;
        }
    }
    return 'utensils'; // Ícone padrão
}
?>