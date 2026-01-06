<?php
// Iniciar sessão
session_start();

// Conexão com o banco de dados
require_once 'db.php';

$mysqli->set_charset("utf8mb4");

// Verificar login
function checkLogin() {
    if (!isset($_SESSION['usuario_id'])) {
        header("Location: login.php");
        exit();
    }
}

// Função para obter produtos com mais informações
function getProducts($mysqli) {
    $products = [];
    
    $query = "SELECT 
                p.id, p.nome, p.descricao, p.tipo_quantidade, p.quantidade_estoque, 
                p.preco_venda, p.unidade_medida, p.imagem, p.data_validade, p.codigo_barras,
                p.estoque_minimo, p.categoria_id, c.nome as categoria_nome,
                (p.quantidade_estoque <= p.estoque_minimo) as estoque_baixo,
                (p.preco_venda * 0.9) as preco_promocional,
                CASE 
                    WHEN p.data_validade IS NULL THEN 0
                    WHEN p.data_validade < CURDATE() THEN 2
                    WHEN p.data_validade <= DATE_ADD(CURDATE(), INTERVAL 7 DAY) THEN 1
                    ELSE 0
                END as status_validade
              FROM produtos p
              LEFT JOIN categorias c ON p.categoria_id = c.id
              WHERE p.ativo = 1 
              ORDER BY p.nome ASC";
    
    $result = $mysqli->query($query);
    
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            // Tratamento da imagem
            if (!empty($row['imagem'])) {
                // Verificar se a imagem existe no servidor
                $imagePath = 'uploads/produtos/' . $row['imagem'];
                if (file_exists($imagePath)) {
                    $row['imagem'] = $imagePath;
                } else {
                    $row['imagem'] = 'assets/no-image.svg';
                }
            } else {
                $row['imagem'] = 'assets/no-image.svg';
            }
            
            // Determinar promoção baseada em data de validade (produtos perto do vencimento)
            $row['em_promocao'] = $row['status_validade'] == 1 || rand(0, 10) > 7;
            
            // Ajustar desconto para produtos perto de vencer
            if ($row['status_validade'] == 1) {
                $row['preco_promocional'] = $row['preco_venda'] * 0.7; // 30% de desconto
            }
            
            $products[] = $row;
        }
        $result->free();
    }
    
    return $products;
}

// Obter produtos em destaque (promoções e estoque baixo)
function getFeaturedProducts($mysqli) {
    $query = "SELECT p.id, p.nome, p.imagem, p.preco_venda, 
                     (p.preco_venda * 0.8) as preco_promocional
              FROM produtos p
              WHERE p.ativo = 1 
              AND (p.quantidade_estoque <= p.estoque_minimo OR 
                   (p.data_validade IS NOT NULL AND p.data_validade <= DATE_ADD(CURDATE(), INTERVAL 7 DAY)))
              ORDER BY RAND()
              LIMIT 5";
    
    $result = $mysqli->query($query);
    $featured = [];
    
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            if (!empty($row['imagem'])) {
                $imagePath = 'uploads/produtos/' . $row['imagem'];
                $row['imagem'] = file_exists($imagePath) ? $imagePath : 'assets/no-image.svg';
            } else {
                $row['imagem'] = 'assets/no-image.svg';
            }
            $featured[] = $row;
        }
        $result->free();
    }
    
    return $featured;
}

$products = getProducts($mysqli);
$featuredProducts = getFeaturedProducts($mysqli);

// Fechar conexão
$mysqli->close();

// Função para formatar preço
function formatPrice($price) {
    return number_format($price, 2, ',', '.') . ' MT';
}

// Função para formatar data
function formatDate($date) {
    if (empty($date)) return 'N/A';
    return date('d/m/Y', strtotime($date));
}

// Determinar modo de exibição
$mode = isset($_GET['mode']) ? $_GET['mode'] : 'fullscreen';
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mercearia Dombo - Exibição de Produtos</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #4361ee;
            --primary-dark: #3a0ca3;
            --primary-light: #4895ef;
            --secondary-color: #f72585;
            --secondary-dark: #b5179e;
            --accent-color: #4cc9f0;
            --success-color: #4cc9f0;
            --warning-color: #f8961e;
            --danger-color: #ef233c;
            --light-color: #f8f9fa;
            --light-gray: #e9ecef;
            --medium-gray: #ced4da;
            --dark-gray: #6c757d;
            --dark-color: #212529;
            --white: #ffffff;
            --black: #000000;
            --border-radius: 12px;
            --border-radius-sm: 8px;
            --box-shadow: 0 10px 20px rgba(0,0,0,0.1);
            --box-shadow-md: 0 5px 15px rgba(0,0,0,0.1);
            --box-shadow-lg: 0 15px 30px rgba(0,0,0,0.15);
            --transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1);
            --transition-fast: all 0.15s ease;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }

        body {
            background-color: var(--light-color);
            color: var(--dark-color);
            overflow-x: hidden;
            line-height: 1.6;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px;
        }

        /* Header Styles */
        header {
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            color: var(--white);
            padding: 20px;
            border-radius: var(--border-radius);
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            box-shadow: var(--box-shadow);
            position: relative;
            overflow: hidden;
        }

        header::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, rgba(255,255,255,0) 70%);
            transform: rotate(30deg);
            animation: shine 8s infinite linear;
        }

        @keyframes shine {
            0% { transform: rotate(30deg) translate(-10%, -10%); }
            100% { transform: rotate(30deg) translate(10%, 10%); }
        }

        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            width: 100%;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .logo img {
            height: 50px;
            width: auto;
            border-radius: 50%;
            border: 2px solid var(--white);
        }

        header h1 {
            font-size: 2.2rem;
            font-weight: 700;
            position: relative;
            display: flex;
            align-items: center;
            margin: 0;
        }

        header h1 i {
            margin-right: 10px;
            font-size: 1.8rem;
        }

        .header-actions {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .modes {
            display: flex;
            gap: 10px;
            position: relative;
        }

        .user-menu {
            position: relative;
        }

        .user-btn {
            background-color: rgba(255,255,255,0.2);
            color: var(--white);
            border: none;
            padding: 10px 15px;
            border-radius: 50px;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            gap: 8px;
            font-weight: 500;
            backdrop-filter: blur(5px);
        }

        .user-btn:hover {
            background-color: rgba(255,255,255,0.3);
        }

        .user-btn i {
            font-size: 1.2rem;
        }

        .user-dropdown {
            position: absolute;
            top: 100%;
            right: 0;
            background-color: var(--white);
            border-radius: var(--border-radius-sm);
            box-shadow: var(--box-shadow-lg);
            padding: 10px 0;
            min-width: 200px;
            z-index: 1000;
            display: none;
            animation: fadeIn 0.3s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .user-menu:hover .user-dropdown {
            display: block;
        }

        .user-dropdown a {
            display: block;
            padding: 10px 20px;
            color: var(--dark-color);
            text-decoration: none;
            transition: var(--transition-fast);
        }

        .user-dropdown a:hover {
            background-color: var(--light-gray);
            color: var(--primary-color);
        }

        .user-dropdown a i {
            margin-right: 10px;
            width: 20px;
            text-align: center;
        }

        .modes button {
            background-color: rgba(255,255,255,0.2);
            color: var(--white);
            border: none;
            padding: 10px 20px;
            border-radius: 50px;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            gap: 8px;
            font-weight: 500;
            backdrop-filter: blur(5px);
        }

        .modes button:hover {
            background-color: rgba(255,255,255,0.3);
            transform: translateY(-2px);
        }

        .modes button.active {
            background-color: var(--white);
            color: var(--primary-color);
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
        }

        .modes button i {
            font-size: 1.1rem;
        }

        /* Main Content */
        main {
            background-color: var(--white);
            padding: 20px;
            min-height: 70vh;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            margin-bottom: 20px;
            position: relative;
            overflow: hidden;
        }

        /* Footer */
        footer {
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            color: var(--white);
            padding: 15px 20px;
            border-radius: var(--border-radius);
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: var(--box-shadow);
        }

        /* Fullscreen Mode */
        .fullscreen-item {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            height: 70vh;
            text-align: center;
            padding: 20px;
            position: relative;
            transition: var(--transition);
        }

        .fullscreen-item .product-image {
            width: 350px;
            height: 350px;
            margin-bottom: 30px;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            transition: var(--transition);
        }

        .fullscreen-item .product-image:hover {
            transform: scale(1.05) rotate(2deg);
        }

        .fullscreen-item .product-image img {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
        }

        .badge {
            position: absolute;
            padding: 8px 15px;
            border-radius: 50px;
            font-weight: bold;
            font-size: 0.9rem;
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
            z-index: 2;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .badge i {
            font-size: 0.9rem;
        }

        .product-badge {
            top: 20px;
            right: 20px;
            background-color: var(--secondary-color);
            color: white;
            animation: pulse 2s infinite;
        }

        .stock-badge {
            bottom: 20px;
            left: 20px;
            background-color: var(--success-color);
            color: white;
        }

        .stock-badge.low {
            background-color: var(--danger-color);
        }

        .expiry-badge {
            top: 20px;
            left: 20px;
            background-color: var(--warning-color);
            color: white;
        }

        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }

        .fullscreen-item h2 {
            color: var(--primary-color);
            margin-bottom: 10px;
            font-size: 2.5rem;
            font-weight: 700;
        }

        .category {
            background-color: var(--light-color);
            color: var(--primary-color);
            padding: 5px 15px;
            border-radius: 50px;
            font-size: 0.9rem;
            margin-bottom: 15px;
            display: inline-block;
        }

        .description {
            max-width: 700px;
            margin: 0 auto 20px;
            color: var(--dark-gray);
            line-height: 1.6;
        }

        .price-container {
            display: flex;
            align-items: center;
            gap: 20px;
            margin: 20px 0;
        }

        .price {
            font-size: 2.5rem;
            font-weight: bold;
            color: var(--primary-dark);
        }

        .promo-price {
            font-size: 1.8rem;
            font-weight: bold;
            color: var(--secondary-color);
            position: relative;
        }

        .promo-price::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 0;
            width: 100%;
            height: 3px;
            background-color: var(--secondary-color);
            transform: rotate(-5deg);
        }

        .stock {
            font-size: 1.2rem;
            color: var(--dark-gray);
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .stock i {
            color: var(--success-color);
        }

        .stock.low i {
            color: var(--danger-color);
        }

        .expiry-date {
            font-size: 1rem;
            color: var(--dark-gray);
            margin-top: 5px;
        }

        .expiry-date.expired {
            color: var(--danger-color);
            font-weight: bold;
        }

        .expiry-date.soon {
            color: var(--warning-color);
            font-weight: bold;
        }

        .barcode {
            margin-top: 20px;
            font-family: 'Libre Barcode 128', cursive;
            font-size: 2.5rem;
            letter-spacing: 2px;
            color: var(--dark-gray);
        }

        /* Grid Mode */
        .grid-container {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 25px;
        }

        .grid-item {
            background-color: var(--white);
            border-radius: var(--border-radius);
            padding: 20px;
            text-align: center;
            transition: var(--transition);
            box-shadow: var(--box-shadow-md);
            position: relative;
            overflow: hidden;
            border: 1px solid var(--light-gray);
        }

        .grid-item:hover {
            transform: translateY(-10px);
            box-shadow: var(--box-shadow-lg);
            border-color: var(--primary-light);
        }

        .grid-item .badge {
            font-size: 0.7rem;
            padding: 5px 10px;
        }

        .grid-item .product-badge {
            top: 15px;
            right: 15px;
        }

        .grid-item .stock-badge {
            top: 15px;
            left: 15px;
        }

        .grid-item .expiry-badge {
            top: 15px;
            left: 15px;
        }

        .grid-item .product-image {
            width: 100%;
            height: 180px;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
        }

        .grid-item .product-image img {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
            transition: var(--transition);
        }

        .grid-item:hover .product-image img {
            transform: scale(1.1);
        }

        .grid-item .category {
            font-size: 0.7rem;
            padding: 3px 10px;
            margin-bottom: 10px;
        }

        .grid-item h3 {
            color: var(--dark-color);
            margin-bottom: 5px;
            font-size: 1.2rem;
            font-weight: 600;
            transition: var(--transition);
        }

        .grid-item:hover h3 {
            color: var(--primary-color);
        }

        .grid-item .description {
            font-size: 0.9rem;
            margin-bottom: 10px;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .grid-item .price-container {
            margin: 10px 0;
        }

        .grid-item .price {
            font-size: 1.3rem;
        }

        .grid-item .promo-price {
            font-size: 1.1rem;
        }

        .grid-item .promo-price::before {
            height: 2px;
        }

        .original-price {
            text-decoration: line-through;
            color: var(--dark-gray);
            font-size: 0.9rem;
            margin-right: 5px;
        }

        /* Mixed Mode */
        .mixed-container {
            display: flex;
            flex-direction: column;
            gap: 30px;
        }

        .featured-item {
            display: flex;
            align-items: center;
            padding: 30px;
            background: linear-gradient(135deg, rgba(67, 97, 238, 0.1), rgba(58, 12, 163, 0.1));
            border-radius: var(--border-radius);
            margin-bottom: 20px;
            position: relative;
            overflow: hidden;
            box-shadow: var(--box-shadow);
            border: 1px solid var(--light-gray);
        }

        .featured-item::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 5px;
            height: 100%;
            background: linear-gradient(to bottom, var(--primary-color), var(--primary-dark));
        }

        .featured-item .product-image {
            width: 300px;
            height: 300px;
            margin-right: 30px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            position: relative;
            border-radius: var(--border-radius);
            overflow: hidden;
            box-shadow: var(--box-shadow);
        }

        .featured-item .product-image img {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
            transition: var(--transition);
        }

        .featured-item:hover .product-image img {
            transform: scale(1.05);
        }

        .featured-item .details {
            flex: 1;
        }

        .featured-item h2 {
            color: var(--dark-color);
            margin-bottom: 15px;
            font-size: 2rem;
            font-weight: 700;
            transition: var(--transition);
        }

        .featured-item:hover h2 {
            color: var(--primary-color);
        }

        .other-items {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
            gap: 20px;
            width: 100%;
        }

        .other-item {
            background-color: var(--white);
            border-radius: var(--border-radius);
            padding: 15px;
            text-align: center;
            transition: var(--transition);
            box-shadow: var(--box-shadow-md);
            position: relative;
            overflow: hidden;
            border: 1px solid var(--light-gray);
        }

        .other-item:hover {
            transform: translateY(-5px);
            box-shadow: var(--box-shadow-lg);
            border-color: var(--primary-light);
        }

        .other-item .product-badge {
            top: 10px;
            right: 10px;
            padding: 3px 8px;
            font-size: 0.6rem;
        }

        .other-item .product-image {
            width: 100%;
            height: 120px;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .other-item .product-image img {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
            transition: var(--transition);
        }

        .other-item:hover .product-image img {
            transform: scale(1.1);
        }

        .other-item h3 {
            color: var(--dark-color);
            margin-bottom: 5px;
            font-size: 1rem;
            font-weight: 600;
        }

        .other-item .price {
            font-weight: bold;
            color: var(--primary-dark);
            font-size: 1.1rem;
            margin: 5px 0;
        }

        .other-item .promo-price {
            font-size: 1rem;
        }

        /* Clock and Date */
        .clock, .date {
            font-size: 1.1rem;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .clock i, .date i {
            font-size: 1.2rem;
        }

        /* Loading */
        .loading {
            text-align: center;
            padding: 50px;
            font-size: 1.2rem;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 20px;
        }

        .spinner {
            width: 50px;
            height: 50px;
            border: 5px solid rgba(67, 97, 238, 0.2);
            border-radius: 50%;
            border-top-color: var(--primary-color);
            animation: spin 1s ease-in-out infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        /* No products */
        .no-products {
            text-align: center;
            padding: 50px;
            font-size: 1.2rem;
            color: var(--dark-gray);
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 20px;
        }

        .no-products i {
            font-size: 3rem;
            color: var(--dark-gray);
            opacity: 0.5;
        }

        /* Progress bar for fullscreen mode */
        .progress-container {
            width: 100%;
            height: 5px;
            background-color: rgba(67, 97, 238, 0.1);
            position: absolute;
            bottom: 0;
            left: 0;
            border-radius: 0 0 var(--border-radius) var(--border-radius);
            overflow: hidden;
        }

        .progress-bar {
            height: 100%;
            width: 100%;
            background: linear-gradient(to right, var(--primary-color), var(--secondary-color));
            border-radius: 0 0 0 var(--border-radius);
            transform-origin: left;
            animation: progress 5s linear forwards;
        }

        @keyframes progress {
            0% { transform: scaleX(0); }
            100% { transform: scaleX(1); }
        }

        /* QR Code section */
        .qr-section {
            position: absolute;
            bottom: 20px;
            right: 20px;
            background-color: white;
            padding: 10px;
            border-radius: var(--border-radius-sm);
            box-shadow: var(--box-shadow);
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        .qr-section img {
            width: 100px;
            height: 100px;
            margin-bottom: 5px;
        }

        .qr-section span {
            font-size: 0.7rem;
            color: var(--dark-gray);
        }

        /* Admin Panel Button */
        .admin-panel-btn {
            position: fixed;
            bottom: 30px;
            right: 30px;
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            color: white;
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: var(--box-shadow-lg);
            z-index: 999;
            transition: var(--transition);
            text-decoration: none;
        }

        .admin-panel-btn:hover {
            transform: scale(1.1) rotate(10deg);
            box-shadow: 0 10px 25px rgba(0,0,0,0.2);
        }

        .admin-panel-btn i {
            font-size: 1.5rem;
        }

        /* Tooltip */
        .tooltip {
            position: absolute;
            right: 70px;
            background-color: var(--dark-color);
            color: white;
            padding: 5px 10px;
            border-radius: var(--border-radius-sm);
            font-size: 0.8rem;
            white-space: nowrap;
            opacity: 0;
            transition: var(--transition);
            pointer-events: none;
        }

        .admin-panel-btn:hover .tooltip {
            opacity: 1;
            right: 80px;
        }

        /* Notification Bell */
        .notification-bell {
            position: relative;
            margin-right: 15px;
        }

        .notification-count {
            position: absolute;
            top: -5px;
            right: -5px;
            background-color: var(--danger-color);
            color: white;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.7rem;
            font-weight: bold;
        }

        /* Responsive design */
        @media (max-width: 1200px) {
            .header-content {
                flex-direction: column;
                gap: 15px;
            }
            
            .logo {
                margin-bottom: 10px;
            }
            
            .header-actions {
                width: 100%;
                justify-content: space-between;
            }
        }

        @media (max-width: 992px) {
            .featured-item {
                flex-direction: column;
                padding: 20px;
            }
            
            .featured-item .product-image {
                width: 100%;
                margin-right: 0;
                margin-bottom: 20px;
            }
            
            .fullscreen-item h2 {
                font-size: 2rem;
            }
            
            .fullscreen-item .product-image {
                width: 250px;
                height: 250px;
            }
        }

        @media (max-width: 768px) {
            .grid-container {
                grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
                gap: 15px;
            }
            
            .other-items {
                grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
                gap: 15px;
            }
            
            .modes {
                flex-wrap: wrap;
            }
            
            .modes button {
                padding: 8px 15px;
                font-size: 0.9rem;
            }
            
            .clock, .date {
                font-size: 0.9rem;
            }
        }

        @media (max-width: 576px) {
            .grid-container {
                grid-template-columns: 1fr;
            }
            
            .fullscreen-item {
                height: auto;
                padding: 40px 20px;
            }
            
            .fullscreen-item .product-image {
                width: 200px;
                height: 200px;
            }
            
            .fullscreen-item h2 {
                font-size: 1.5rem;
            }
            
            .price {
                font-size: 1.8rem;
            }
            
            .promo-price {
                font-size: 1.5rem;
            }
            
            .admin-panel-btn {
                width: 50px;
                height: 50px;
                bottom: 20px;
                right: 20px;
            }
        }
    </style>
    <link href="https://fonts.googleapis.com/css2?family=Libre+Barcode+128&display=swap" rel="stylesheet">
</head>
<body>
    <div class="container">
        <header>
            <div class="header-content">
                <div class="logo">
                    <img src="assets/store-logo.png" alt="Logo Mercearia Dombo">
                    <h1><i class="fas fa-store"></i> Mercearia Dombo</h1>
                </div>
                <div class="header-actions">
                    <div class="modes">
                        <button id="fullscreen-mode" class="<?= $mode === 'fullscreen' ? 'active' : '' ?>">
                            <i class="fas fa-expand"></i> Tela Cheia
                        </button>
                        <button id="grid-mode" class="<?= $mode === 'grid' ? 'active' : '' ?>">
                            <i class="fas fa-th-large"></i> Grade
                        </button>
                        <button id="mixed-mode" class="<?= $mode === 'mixed' ? 'active' : '' ?>">
                            <i class="fas fa-star"></i> Destaque
                        </button>
                    </div>
                    <div class="notification-bell">
                        <i class="fas fa-bell"></i>
                        <span class="notification-count">3</span>
                    </div>
                    <div class="user-menu">
                        <button class="user-btn">
                            <i class="fas fa-user-circle"></i>
                            <span>Visitante</span>
                        </button>
                        <div class="user-dropdown">
                            <a href="login.php"><i class="fas fa-sign-in-alt"></i> Login</a>
                            <a href="register.php"><i class="fas fa-user-plus"></i> Registrar</a>
                            <a href="about.php"><i class="fas fa-info-circle"></i> Sobre Nós</a>
                            <a href="contact.php"><i class="fas fa-envelope"></i> Contato</a>
                        </div>
                    </div>
                </div>
            </div>
        </header>
        
        <main id="display-area">
            <?php if (empty($products)): ?>
                <div class="no-products">
                    <i class="fas fa-box-open"></i>
                    <div>Nenhum produto disponível no momento</div>
                </div>
            <?php else: ?>
                <?php if ($mode === 'fullscreen'): ?>
                    <!-- Modo Tela Cheia -->
                    <div class="fullscreen-item">
                        <?php $product = $products[0]; ?>
                        <div class="progress-container">
                            <div class="progress-bar"></div>
                        </div>
                        <?php if ($product['em_promocao']): ?>
                            <div class="badge product-badge">
                                <i class="fas fa-tag"></i> PROMOÇÃO
                            </div>
                        <?php endif; ?>
                        <?php if ($product['status_validade'] == 1): ?>
                            <div class="badge expiry-badge">
                                <i class="fas fa-clock"></i> VENCE EM BREVE
                            </div>
                        <?php elseif ($product['status_validade'] == 2): ?>
                            <div class="badge expiry-badge" style="background-color: var(--danger-color);">
                                <i class="fas fa-exclamation-triangle"></i> VENCIDO
                            </div>
                        <?php endif; ?>
                        <div class="badge stock-badge <?= $product['estoque_baixo'] ? 'low' : '' ?>">
                            <i class="fas fa-<?= $product['estoque_baixo'] ? 'exclamation-triangle' : 'check-circle' ?>"></i>
                            <?= $product['estoque_baixo'] ? 'ESTOQUE BAIXO' : 'DISPONÍVEL' ?>
                        </div>
                        <div class="product-image">
                            <img src="<?= htmlspecialchars($product['imagem']) ?>" alt="<?= htmlspecialchars($product['nome']) ?>">
                        </div>
                        <?php if (!empty($product['categoria_nome'])): ?>
                            <div class="category">
                                <i class="fas fa-tag"></i> <?= htmlspecialchars($product['categoria_nome']) ?>
                            </div>
                        <?php endif; ?>
                        <h2><?= htmlspecialchars($product['nome']) ?></h2>
                        <div class="description"><?= htmlspecialchars($product['descricao'] ?? 'Sem descrição') ?></div>
                        <div class="price-container">
                            <?php if ($product['em_promocao']): ?>
                                <div class="price" style="text-decoration: line-through; color: var(--dark-gray); font-size: 1.8rem;">
                                    <?= formatPrice($product['preco_venda']) ?>
                                </div>
                                <div class="promo-price">
                                    <?= formatPrice($product['preco_promocional']) ?>
                                </div>
                            <?php else: ?>
                                <div class="price">
                                    <?= formatPrice($product['preco_venda']) ?>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="stock <?= $product['estoque_baixo'] ? 'low' : '' ?>">
                            <i class="fas fa-<?= $product['estoque_baixo'] ? 'exclamation-triangle' : 'boxes' ?>"></i>
                            Estoque: <?= $product['quantidade_estoque'] ?> <?= $product['unidade_medida'] ?>
                        </div>
                        <?php if (!empty($product['data_validade'])): ?>
                            <div class="expiry-date <?= $product['status_validade'] == 2 ? 'expired' : ($product['status_validade'] == 1 ? 'soon' : '') ?>">
                                <i class="fas fa-calendar-day"></i> Validade: <?= formatDate($product['data_validade']) ?>
                            </div>
                        <?php endif; ?>
                        <?php if (!empty($product['codigo_barras'])): ?>
                            <div class="barcode"><?= htmlspecialchars($product['codigo_barras']) ?></div>
                        <?php endif; ?>
                        <div class="qr-section">
                            <img src="https://api.qrserver.com/v1/create-qr-code/?size=100x100&data=<?= urlencode('PRODUTO:' . $product['id'] . '|' . $product['nome']) ?>" alt="QR Code">
                            <span>SCAN ME</span>
                        </div>
                    </div>
                <?php elseif ($mode === 'grid'): ?>
                    <!-- Modo Grade -->
                    <div class="grid-container">
                        <?php foreach ($products as $product): ?>
                            <div class="grid-item">
                                <?php if ($product['em_promocao']): ?>
                                    <div class="badge product-badge">
                                        <i class="fas fa-tag"></i> PROMO
                                    </div>
                                <?php endif; ?>
                                <?php if ($product['status_validade'] == 1): ?>
                                    <div class="badge expiry-badge">
                                        <i class="fas fa-clock"></i>
                                    </div>
                                <?php elseif ($product['status_validade'] == 2): ?>
                                    <div class="badge expiry-badge" style="background-color: var(--danger-color);">
                                        <i class="fas fa-exclamation-triangle"></i>
                                    </div>
                                <?php endif; ?>
                                <div class="badge stock-badge <?= $product['estoque_baixo'] ? 'low' : '' ?>">
                                    <i class="fas fa-<?= $product['estoque_baixo'] ? 'exclamation-triangle' : 'check-circle' ?>"></i>
                                </div>
                                <div class="product-image">
                                    <img src="<?= htmlspecialchars($product['imagem']) ?>" alt="<?= htmlspecialchars($product['nome']) ?>">
                                </div>
                                <?php if (!empty($product['categoria_nome'])): ?>
                                    <div class="category">
                                        <?= htmlspecialchars($product['categoria_nome']) ?>
                                    </div>
                                <?php endif; ?>
                                <h3><?= htmlspecialchars($product['nome']) ?></h3>
                                <div class="description"><?= htmlspecialchars($product['descricao'] ?? 'Sem descrição') ?></div>
                                <div class="price-container">
                                    <?php if ($product['em_promocao']): ?>
                                        <span class="original-price"><?= formatPrice($product['preco_venda']) ?></span>
                                        <span class="promo-price"><?= formatPrice($product['preco_promocional']) ?></span>
                                    <?php else: ?>
                                        <span class="price"><?= formatPrice($product['preco_venda']) ?></span>
                                    <?php endif; ?>
                                </div>
                                <div class="stock <?= $product['estoque_baixo'] ? 'low' : '' ?>">
                                    <i class="fas fa-<?= $product['estoque_baixo'] ? 'exclamation-triangle' : 'boxes' ?>"></i>
                                    <?= $product['quantidade_estoque'] ?> <?= $product['unidade_medida'] ?>
                                </div>
                                <?php if (!empty($product['data_validade'])): ?>
                                    <div class="expiry-date <?= $product['status_validade'] == 2 ? 'expired' : ($product['status_validade'] == 1 ? 'soon' : '') ?>" style="font-size: 0.8rem;">
                                        <i class="fas fa-calendar-day"></i> <?= formatDate($product['data_validade']) ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <!-- Modo Misto -->
                    <div class="mixed-container">
                        <div class="featured-slider">
                            <?php foreach ($featuredProducts as $featured): ?>
                                <div class="featured-item">
                                    <?php if (true): // Todos os produtos em destaque estão em promoção ?>
                                        <div class="badge product-badge">
                                            <i class="fas fa-tag"></i> PROMOÇÃO
                                        </div>
                                    <?php endif; ?>
                                    <div class="badge stock-badge">
                                        <i class="fas fa-bolt"></i> DESTAQUE
                                    </div>
                                    <div class="product-image">
                                        <img src="<?= htmlspecialchars($featured['imagem']) ?>" alt="<?= htmlspecialchars($featured['nome']) ?>">
                                    </div>
                                    <div class="details">
                                        <h2><?= htmlspecialchars($featured['nome']) ?></h2>
                                        <div class="price-container">
                                            <div class="price" style="text-decoration: line-through; color: var(--dark-gray); font-size: 1.5rem;">
                                                <?= formatPrice($featured['preco_venda']) ?>
                                            </div>
                                            <div class="promo-price">
                                                <?= formatPrice($featured['preco_promocional']) ?>
                                            </div>
                                        </div>
                                        <button class="buy-btn" style="background-color: var(--secondary-color); color: white; border: none; padding: 10px 20px; border-radius: 50px; cursor: pointer; margin-top: 15px;">
                                            <i class="fas fa-shopping-cart"></i> COMPRAR AGORA
                                        </button>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <h3 style="margin-bottom: 15px; color: var(--primary-dark); border-bottom: 2px solid var(--primary-light); padding-bottom: 5px;">
                            <i class="fas fa-boxes"></i> NOSSOS PRODUTOS
                        </h3>
                        <div class="other-items">
                            <?php foreach ($products as $product): ?>
                                <div class="other-item">
                                    <?php if ($product['em_promocao']): ?>
                                        <div class="badge product-badge">
                                            <i class="fas fa-tag"></i>
                                        </div>
                                    <?php endif; ?>
                                    <div class="product-image">
                                        <img src="<?= htmlspecialchars($product['imagem']) ?>" alt="<?= htmlspecialchars($product['nome']) ?>">
                                    </div>
                                    <h3><?= htmlspecialchars($product['nome']) ?></h3>
                                    <div class="price-container">
                                        <?php if ($product['em_promocao']): ?>
                                            <div class="price" style="text-decoration: line-through; color: var(--dark-gray); font-size: 0.9rem;">
                                                <?= formatPrice($product['preco_venda']) ?>
                                            </div>
                                            <div class="promo-price">
                                                <?= formatPrice($product['preco_promocional']) ?>
                                            </div>
                                        <?php else: ?>
                                            <div class="price">
                                                <?= formatPrice($product['preco_venda']) ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </main>
        
        <footer>
            <div class="clock" id="clock"><i class="far fa-clock"></i> <span></span></div>
            <div class="date" id="date"><i class="far fa-calendar-alt"></i> <span></span></div>
        </footer>
    </div>
    
    <?php if (isset($_SESSION['usuario_id'])): ?>
        <a href="admin.php" class="admin-panel-btn">
            <i class="fas fa-cog"></i>
            <span class="tooltip">Painel Administrativo</span>
        </a>
    <?php endif; ?>
    
    <script>
        // Atualizar relógio e data
        function updateClock() {
            const now = new Date();
            const timeStr = now.toLocaleTimeString('pt-PT', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
            const dateStr = now.toLocaleDateString('pt-PT', { 
                weekday: 'long', 
                year: 'numeric', 
                month: 'long', 
                day: 'numeric' 
            });
            
            document.querySelector('#clock span').textContent = timeStr;
            document.querySelector('#date span').textContent = dateStr.charAt(0).toUpperCase() + dateStr.slice(1);
        }
        
        // Atualizar a cada segundo
        setInterval(updateClock, 1000);
        updateClock();
        
        // Mudar modo de exibição
        document.getElementById('fullscreen-mode').addEventListener('click', function() {
            window.location.href = '?mode=fullscreen';
        });
        
        document.getElementById('grid-mode').addEventListener('click', function() {
            window.location.href = '?mode=grid';
        });
        
        document.getElementById('mixed-mode').addEventListener('click', function() {
            window.location.href = '?mode=mixed';
        });
        
        // Rotação automática no modo tela cheia
        <?php if ($mode === 'fullscreen' && !empty($products)): ?>
            let currentIndex = 0;
            const products = <?= json_encode($products) ?>;
            const displayArea = document.getElementById('display-area');
            
            function showNextProduct() {
                currentIndex = (currentIndex + 1) % products.length;
                const product = products[currentIndex];
                
                // Criar elemento de loading
                displayArea.innerHTML = `
                    <div class="loading">
                        <div class="spinner"></div>
                        <div>Carregando próximo produto...</div>
                    </div>
                `;
                
                // Após um breve delay, mostrar o próximo produto
                setTimeout(() => {
                    const promoPrice = (product.preco_venda * (product.status_validade == 1 ? 0.7 : 0.9)).toFixed(2).replace('.', ',');
                    const expiryClass = product.status_validade == 2 ? 'expired' : (product.status_validade == 1 ? 'soon' : '');
                    const expiryBadge = product.status_validade == 1 ? 
                        `<div class="badge expiry-badge">
                            <i class="fas fa-clock"></i> VENCE EM BREVE
                        </div>` : 
                        (product.status_validade == 2 ? 
                        `<div class="badge expiry-badge" style="background-color: var(--danger-color);">
                            <i class="fas fa-exclamation-triangle"></i> VENCIDO
                        </div>` : '');
                    
                    displayArea.innerHTML = `
                        <div class="fullscreen-item">
                            <div class="progress-container">
                                <div class="progress-bar"></div>
                            </div>
                            ${product.em_promocao ? `
                                <div class="badge product-badge">
                                    <i class="fas fa-tag"></i> PROMOÇÃO
                                </div>
                            ` : ''}
                            ${expiryBadge}
                            <div class="badge stock-badge ${product.estoque_baixo ? 'low' : ''}">
                                <i class="fas fa-${product.estoque_baixo ? 'exclamation-triangle' : 'check-circle'}"></i>
                                ${product.estoque_baixo ? 'ESTOQUE BAIXO' : 'DISPONÍVEL'}
                            </div>
                            <div class="product-image">
                                <img src="${product.imagem}" alt="${product.nome}">
                            </div>
                            ${product.categoria_nome ? `
                                <div class="category">
                                    <i class="fas fa-tag"></i> ${product.categoria_nome}
                                </div>
                            ` : ''}
                            <h2>${product.nome}</h2>
                            <div class="description">${product.descricao || 'Sem descrição'}</div>
                            <div class="price-container">
                                ${product.em_promocao ? `
                                    <div class="price" style="text-decoration: line-through; color: var(--dark-gray); font-size: 1.8rem;">
                                        ${product.preco_venda.toFixed(2).replace('.', ',')} MT
                                    </div>
                                    <div class="promo-price">
                                        ${promoPrice} MT
                                    </div>
                                ` : `
                                    <div class="price">
                                        ${product.preco_venda.toFixed(2).replace('.', ',')} MT
                                    </div>
                                `}
                            </div>
                            <div class="stock ${product.estoque_baixo ? 'low' : ''}">
                                <i class="fas fa-${product.estoque_baixo ? 'exclamation-triangle' : 'boxes'}"></i>
                                Estoque: ${product.quantidade_estoque} ${product.unidade_medida}
                            </div>
                            ${product.data_validade ? `
                                <div class="expiry-date ${expiryClass}">
                                    <i class="fas fa-calendar-day"></i> Validade: ${formatDate(product.data_validade)}
                                </div>
                            ` : ''}
                            ${product.codigo_barras ? `
                                <div class="barcode">${product.codigo_barras}</div>
                            ` : ''}
                            <div class="qr-section">
                                <img src="https://api.qrserver.com/v1/create-qr-code/?size=100x100&data=PRODUTO:${product.id}|${encodeURIComponent(product.nome)}" alt="QR Code">
                                <span>SCAN ME</span>
                            </div>
                        </div>
                    `;
                    
                    // Reiniciar animação da barra de progresso
                    const progressBar = document.querySelector('.progress-bar');
                    progressBar.style.animation = 'none';
                    void progressBar.offsetWidth; // Trigger reflow
                    progressBar.style.animation = 'progress 5s linear forwards';
                    
                    // Efeito de digitação para o nome do produto
                    const productName = document.querySelector('.fullscreen-item h2');
                    if (productName) {
                        const text = productName.textContent;
                        productName.textContent = '';
                        
                        let i = 0;
                        const typingEffect = setInterval(() => {
                            if (i < text.length) {
                                productName.textContent += text.charAt(i);
                                i++;
                            } else {
                                clearInterval(typingEffect);
                            }
                        }, 50);
                    }
                }, 800);
            }
            
            // Mudar produto a cada 5 segundos
            setInterval(showNextProduct, 5000);
            
            // Efeito de digitação para o nome do produto (apenas no primeiro carregamento)
            const initialProductName = document.querySelector('.fullscreen-item h2');
            if (initialProductName) {
                const text = initialProductName.textContent;
                initialProductName.textContent = '';
                
                let i = 0;
                const typingEffect = setInterval(() => {
                    if (i < text.length) {
                        initialProductName.textContent += text.charAt(i);
                        i++;
                    } else {
                        clearInterval(typingEffect);
                    }
                }, 50);
            }
        <?php endif; ?>
        
        // Slider para produtos em destaque no modo misto
        <?php if ($mode === 'mixed' && !empty($featuredProducts)): ?>
            let currentSlide = 0;
            const featuredItems = document.querySelectorAll('.featured-item');
            if (featuredItems.length > 1) {
                // Mostrar apenas o primeiro slide inicialmente
                for (let i = 1; i < featuredItems.length; i++) {
                    featuredItems[i].style.display = 'none';
                }
                
                // Mudar slide a cada 8 segundos
                setInterval(() => {
                    featuredItems[currentSlide].style.display = 'none';
                    currentSlide = (currentSlide + 1) % featuredItems.length;
                    featuredItems[currentSlide].style.display = 'flex';
                }, 8000);
            }
        <?php endif; ?>
        
        // Efeito de hover nos produtos do modo grade
        document.querySelectorAll('.grid-item').forEach(item => {
            item.addEventListener('mouseenter', () => {
                const img = item.querySelector('img');
                if (img) {
                    img.style.transform = 'scale(1.1)';
                }
            });
            
            item.addEventListener('mouseleave', () => {
                const img = item.querySelector('img');
                if (img) {
                    img.style.transform = 'scale(1)';
                }
            });
        });
        
        // Efeito de carregamento inicial
        document.body.style.opacity = '0';
        setTimeout(() => {
            document.body.style.transition = 'opacity 0.5s ease-in';
            document.body.style.opacity = '1';
        }, 100);
    </script>
</body>
</html>