<?php
session_start();
require_once 'db.php';

// Verificar autenticação
$isLoggedIn = isset($_SESSION['usuario_id']);
$userAccessLevel = $_SESSION['nivel_acesso'] ?? null;

// Função para registrar logs
function registrarLog($mysqli, $acao, $tipo = 'info', $detalhes = '') {
    $usuarioId = $_SESSION['usuario_id'] ?? null;
    $ip = $_SERVER['REMOTE_ADDR'];
    $userAgent = $_SERVER['HTTP_USER_AGENT'];
    
    $query = "INSERT INTO logs (usuario_id, acao, tipo, ip, user_agent, detalhes, data_log)
              VALUES (?, ?, ?, ?, ?, ?, NOW())";
    
    $stmt = $mysqli->prepare($query);
    $stmt->bind_param("isssss", $usuarioId, $acao, $tipo, $ip, $userAgent, $detalhes);
    $stmt->execute();
    $stmt->close();
}

// Função para obter produtos com mais informações
function getProducts($mysqli) {
    $query = "SELECT 
                p.id, p.nome, p.descricao, p.tipo_quantidade, p.quantidade_estoque, 
                p.preco_venda, p.unidade_medida, p.imagem, p.data_validade, p.codigo_barras,
                p.estoque_minimo, p.categoria_id, p.preco_compra, p.margem_lucro,
                p.quantidade_por_embalagem, p.serie_produto, p.data_cadastro,
                c.nome as categoria_nome,
                (p.quantidade_estoque <= p.estoque_minimo) as estoque_baixo,
                (p.preco_venda * 0.9) as preco_promocional,
                DATEDIFF(p.data_validade, CURDATE()) as dias_para_validade,
                f.nome as fornecedor_nome
              FROM produtos p
              LEFT JOIN categorias c ON p.categoria_id = c.id
              LEFT JOIN fornecedores f ON p.fornecedor_id = f.id
              WHERE p.ativo = 1 
              ORDER BY p.nome ASC";
    
    $result = $mysqli->query($query);
    $products = [];
    
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            // Processar imagem
            if (!empty($row['imagem'])) {
                $row['imagem_url'] = 'uploads/produtos/' . $row['imagem'];
            } else {
                $row['imagem_url'] = 'assets/images/no-image.svg';
            }
            
            // Determinar status do produto
            $row['status'] = 'normal';
            if ($row['estoque_baixo']) $row['status'] = 'estoque_baixo';
            if ($row['dias_para_validade'] < 7 && $row['dias_para_validade'] >= 0) $row['status'] = 'proximo_vencer';
            if ($row['dias_para_validade'] < 0) $row['status'] = 'vencido';
            
            // Aleatorizar promoção (para demonstração)
            $row['em_promocao'] = rand(0, 10) > 7; // 30% de chance
            
            $products[] = $row;
        }
        $result->free();
    }
    
    return $products;
}

$products = getProducts($mysqli);

// Função para formatar preço
function formatPrice($price) {
    return number_format($price, 2, ',', '.') . ' MT';
}

// Função para formatar data
function formatDate($date, $format = 'd/m/Y') {
    if (empty($date)) return 'N/A';
    $dateObj = new DateTime($date);
    return $dateObj->format($format);
}

// Determinar modo de exibição
$mode = isset($_GET['mode']) ? $_GET['mode'] : 'fullscreen';

// Fechar conexão
$mysqli->close();
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mercearia Dombo - Exibição de Produtos</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Libre+Barcode+128&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #4361ee;
            --primary-dark: #3a0ca3;
            --primary-light: #4895ef;
            --secondary-color: #f72585;
            --accent-color: #4cc9f0;
            --success-color: #38b000;
            --warning-color: #ffaa00;
            --danger-color: #ef233c;
            --light-color: #f8f9fa;
            --white: #ffffff;
            --dark-color: #212529;
            --gray-color: #6c757d;
            --light-gray: #e9ecef;
            --border-radius: 16px;
            --border-radius-sm: 8px;
            --box-shadow: 0 10px 20px rgba(0,0,0,0.1);
            --box-shadow-lg: 0 15px 30px rgba(0,0,0,0.15);
            --transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1);
            --transition-fast: all 0.15s ease-in-out;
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
            max-width: 1600px;
            margin: 0 auto;
            padding: 20px;
        }

        /* Header Styles */
        header {
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            color: var(--white);
            padding: 20px 30px;
            border-radius: var(--border-radius);
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            box-shadow: var(--box-shadow);
            position: relative;
            overflow: hidden;
            z-index: 1;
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
            z-index: -1;
        }

        @keyframes shine {
            0% { transform: rotate(30deg) translate(-10%, -10%); }
            100% { transform: rotate(30deg) translate(10%, 10%); }
        }

        .header-content {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .logo-icon {
            font-size: 2.5rem;
            color: var(--white);
            transition: var(--transition);
        }

        .logo-text {
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--white);
        }

        .header-controls {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .user-menu {
            position: relative;
        }

        .user-btn {
            background-color: rgba(255,255,255,0.2);
            color: var(--white);
            border: none;
            padding: 10px 20px;
            border-radius: 50px;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 500;
            backdrop-filter: blur(5px);
        }

        .user-btn:hover {
            background-color: rgba(255,255,255,0.3);
        }

        .user-avatar {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid rgba(255,255,255,0.3);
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
            z-index: 100;
            opacity: 0;
            visibility: hidden;
            transform: translateY(10px);
            transition: var(--transition);
        }

        .user-menu:hover .user-dropdown {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
        }

        .user-dropdown a {
            display: block;
            padding: 10px 20px;
            color: var(--dark-color);
            text-decoration: none;
            transition: var(--transition-fast);
        }

        .user-dropdown a:hover {
            background-color: var(--light-color);
            color: var(--primary-color);
        }

        .user-dropdown a i {
            margin-right: 10px;
            width: 20px;
            text-align: center;
        }

        .dropdown-divider {
            height: 1px;
            background-color: var(--light-gray);
            margin: 5px 0;
        }

        .modes {
            display: flex;
            gap: 10px;
            position: relative;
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

        .admin-btn {
            background-color: var(--secondary-color);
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
            text-decoration: none;
            margin-left: 15px;
        }

        .admin-btn:hover {
            background-color: #e5176f;
            transform: translateY(-2px);
        }

        /* Main Content Styles */
        main {
            background-color: var(--white);
            padding: 25px;
            min-height: 70vh;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            margin-bottom: 25px;
            position: relative;
            overflow: hidden;
        }

        /* Footer Styles */
        footer {
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            color: var(--white);
            padding: 20px;
            border-radius: var(--border-radius);
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: var(--box-shadow);
        }

        .footer-info {
            display: flex;
            gap: 30px;
        }

        .footer-info div {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .footer-info i {
            font-size: 1.2rem;
        }

        .social-links {
            display: flex;
            gap: 15px;
        }

        .social-links a {
            color: var(--white);
            font-size: 1.3rem;
            transition: var(--transition);
        }

        .social-links a:hover {
            color: var(--accent-color);
            transform: translateY(-3px);
        }

        /* Fullscreen Mode Styles */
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
            width: 380px;
            height: 380px;
            margin-bottom: 30px;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            transition: var(--transition);
            border-radius: var(--border-radius);
            overflow: hidden;
            box-shadow: var(--box-shadow);
            background-color: var(--light-color);
        }

        .fullscreen-item .product-image:hover {
            transform: scale(1.05) rotate(2deg);
        }

        .fullscreen-item .product-image img {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
            transition: var(--transition);
        }

        .fullscreen-item .product-badge {
            position: absolute;
            top: 20px;
            right: 20px;
            background-color: var(--secondary-color);
            color: white;
            padding: 8px 20px;
            border-radius: 50px;
            font-weight: bold;
            font-size: 0.9rem;
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
            z-index: 2;
            animation: pulse 2s infinite;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .fullscreen-item .product-badge.warning {
            background-color: var(--warning-color);
        }

        .fullscreen-item .product-badge.danger {
            background-color: var(--danger-color);
        }

        .fullscreen-item .product-badge.success {
            background-color: var(--success-color);
        }

        .fullscreen-item .product-badge.info {
            background-color: var(--accent-color);
        }

        .fullscreen-item .stock-badge {
            position: absolute;
            bottom: 20px;
            left: 20px;
            background-color: var(--success-color);
            color: white;
            padding: 8px 15px;
            border-radius: 50px;
            font-weight: bold;
            font-size: 0.9rem;
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
            z-index: 2;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .fullscreen-item .stock-badge.low {
            background-color: var(--danger-color);
        }

        .fullscreen-item h2 {
            color: var(--dark-color);
            margin-bottom: 10px;
            font-size: 2.5rem;
            font-weight: 700;
            transition: var(--transition);
        }

        .fullscreen-item .category {
            background-color: var(--light-color);
            color: var(--primary-color);
            padding: 5px 20px;
            border-radius: 50px;
            font-size: 0.9rem;
            margin-bottom: 15px;
            display: inline-block;
        }

        .fullscreen-item .description {
            max-width: 700px;
            margin: 0 auto 20px;
            color: var(--gray-color);
            line-height: 1.6;
        }

        .fullscreen-item .price-container {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 20px;
            margin: 20px 0;
            flex-wrap: wrap;
        }

        .fullscreen-item .price {
            font-size: 2.5rem;
            font-weight: bold;
            color: var(--primary-dark);
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        .fullscreen-item .price-label {
            font-size: 0.9rem;
            color: var(--gray-color);
            font-weight: normal;
        }

        .fullscreen-item .promo-price {
            font-size: 2.2rem;
            font-weight: bold;
            color: var(--secondary-color);
            position: relative;
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        .fullscreen-item .original-price {
            text-decoration: line-through;
            color: var(--gray-color);
            font-size: 1.5rem;
            margin-right: 10px;
        }

        .fullscreen-item .profit {
            font-size: 1.2rem;
            color: var(--success-color);
            font-weight: bold;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .fullscreen-item .profit i {
            font-size: 1rem;
        }

        .fullscreen-item .stock {
            font-size: 1.2rem;
            color: var(--gray-color);
            display: flex;
            align-items: center;
            gap: 8px;
            margin: 5px 0;
        }

        .fullscreen-item .stock i {
            font-size: 1.1rem;
        }

        .fullscreen-item .stock.low i {
            color: var(--danger-color);
        }

        .fullscreen-item .supplier {
            font-size: 1rem;
            color: var(--gray-color);
            margin-top: 10px;
        }

        .fullscreen-item .supplier span {
            color: var(--primary-color);
            font-weight: 500;
        }

        .fullscreen-item .expiry {
            font-size: 1rem;
            color: var(--gray-color);
            margin-top: 5px;
        }

        .fullscreen-item .expiry span {
            font-weight: 500;
        }

        .fullscreen-item .expiry .danger {
            color: var(--danger-color);
        }

        .fullscreen-item .expiry .warning {
            color: var(--warning-color);
        }

        .fullscreen-item .barcode {
            margin-top: 20px;
            font-family: 'Libre Barcode 128', cursive;
            font-size: 2.5rem;
            letter-spacing: 2px;
            color: var(--gray-color);
        }

        .fullscreen-item .serial {
            font-size: 0.9rem;
            color: var(--gray-color);
            margin-top: 5px;
        }

        /* Grid Mode Styles */
        .grid-container {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 25px;
        }

        .grid-item {
            background-color: var(--white);
            border-radius: var(--border-radius);
            padding: 20px;
            text-align: center;
            transition: var(--transition);
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            position: relative;
            overflow: hidden;
            border: 1px solid var(--light-gray);
        }

        .grid-item:hover {
            transform: translateY(-10px);
            box-shadow: var(--box-shadow-lg);
            border-color: var(--primary-light);
        }

        .grid-item .product-badge {
            position: absolute;
            top: 15px;
            right: 15px;
            background-color: var(--secondary-color);
            color: white;
            padding: 5px 12px;
            border-radius: 50px;
            font-size: 0.7rem;
            font-weight: bold;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            z-index: 2;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .grid-item .product-badge.warning {
            background-color: var(--warning-color);
        }

        .grid-item .product-badge.danger {
            background-color: var(--danger-color);
        }

        .grid-item .product-badge.success {
            background-color: var(--success-color);
        }

        .grid-item .product-badge.info {
            background-color: var(--accent-color);
        }

        .grid-item .stock-badge {
            position: absolute;
            top: 15px;
            left: 15px;
            background-color: var(--success-color);
            color: white;
            padding: 5px 10px;
            border-radius: 50px;
            font-size: 0.7rem;
            font-weight: bold;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            z-index: 2;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .grid-item .stock-badge.low {
            background-color: var(--danger-color);
        }

        .grid-item .product-image {
            width: 100%;
            height: 200px;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            background-color: var(--light-color);
            border-radius: var(--border-radius-sm);
            overflow: hidden;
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
            background-color: var(--light-color);
            color: var(--primary-color);
            padding: 3px 12px;
            border-radius: 50px;
            font-size: 0.7rem;
            margin-bottom: 10px;
            display: inline-block;
        }

        .grid-item h3 {
            color: var(--dark-color);
            margin-bottom: 8px;
            font-size: 1.2rem;
            font-weight: 600;
            transition: var(--transition);
        }

        .grid-item:hover h3 {
            color: var(--primary-color);
        }

        .grid-item .description {
            color: var(--gray-color);
            font-size: 0.9rem;
            margin-bottom: 10px;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            text-overflow: ellipsis;
            min-height: 2.8em;
        }

        .grid-item .price-container {
            margin: 12px 0;
        }

        .grid-item .price {
            font-weight: bold;
            color: var(--primary-dark);
            font-size: 1.4rem;
            display: flex;
            flex-direction: column;
        }

        .grid-item .price-label {
            font-size: 0.7rem;
            color: var(--gray-color);
            font-weight: normal;
        }

        .grid-item .promo-price {
            font-weight: bold;
            color: var(--secondary-color);
            font-size: 1.2rem;
            position: relative;
            display: flex;
            flex-direction: column;
        }

        .grid-item .original-price {
            text-decoration: line-through;
            color: var(--gray-color);
            font-size: 1rem;
            margin-right: 5px;
        }

        .grid-item .profit {
            font-size: 0.9rem;
            color: var(--success-color);
            font-weight: bold;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 3px;
        }

        .grid-item .profit i {
            font-size: 0.8rem;
        }

        .grid-item .stock {
            color: var(--gray-color);
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
            margin-top: 5px;
        }

        .grid-item .stock i {
            font-size: 0.8rem;
        }

        .grid-item .stock.low {
            color: var(--danger-color);
        }

        .grid-item .expiry {
            font-size: 0.8rem;
            color: var(--gray-color);
            margin-top: 5px;
        }

        .grid-item .expiry .danger {
            color: var(--danger-color);
        }

        .grid-item .expiry .warning {
            color: var(--warning-color);
        }

        .grid-item .supplier {
            font-size: 0.8rem;
            color: var(--gray-color);
            margin-top: 5px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .grid-item .supplier span {
            color: var(--primary-color);
        }

        /* Mixed Mode Styles */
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
            border: 1px solid rgba(67, 97, 238, 0.2);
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
            width: 320px;
            height: 320px;
            margin-right: 30px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            position: relative;
            border-radius: var(--border-radius);
            overflow: hidden;
            box-shadow: var(--box-shadow);
            background-color: var(--light-color);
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

        .featured-item .product-badge {
            position: absolute;
            top: 20px;
            right: 20px;
            background-color: var(--secondary-color);
            color: white;
            padding: 8px 20px;
            border-radius: 50px;
            font-weight: bold;
            font-size: 0.9rem;
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
            z-index: 2;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .featured-item .product-badge.warning {
            background-color: var(--warning-color);
        }

        .featured-item .product-badge.danger {
            background-color: var(--danger-color);
        }

        .featured-item .product-badge.success {
            background-color: var(--success-color);
        }

        .featured-item .product-badge.info {
            background-color: var(--accent-color);
        }

        .featured-item .stock-badge {
            position: absolute;
            bottom: 20px;
            left: 20px;
            background-color: var(--success-color);
            color: white;
            padding: 8px 15px;
            border-radius: 50px;
            font-weight: bold;
            font-size: 0.9rem;
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
            z-index: 2;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .featured-item .stock-badge.low {
            background-color: var(--danger-color);
        }

        .featured-item .details {
            flex: 1;
        }

        .featured-item .category {
            background-color: var(--light-color);
            color: var(--primary-color);
            padding: 5px 15px;
            border-radius: 50px;
            font-size: 0.9rem;
            margin-bottom: 15px;
            display: inline-block;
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

        .featured-item .description {
            color: var(--gray-color);
            line-height: 1.6;
            margin-bottom: 20px;
            max-width: 600px;
        }

        .featured-item .price-container {
            display: flex;
            align-items: center;
            gap: 20px;
            margin: 20px 0;
            flex-wrap: wrap;
        }

        .featured-item .price {
            font-size: 2rem;
            font-weight: bold;
            color: var(--primary-dark);
            display: flex;
            flex-direction: column;
        }

        .featured-item .price-label {
            font-size: 0.9rem;
            color: var(--gray-color);
            font-weight: normal;
        }

        .featured-item .promo-price {
            font-size: 1.8rem;
            font-weight: bold;
            color: var(--secondary-color);
            position: relative;
            display: flex;
            flex-direction: column;
        }

        .featured-item .original-price {
            text-decoration: line-through;
            color: var(--gray-color);
            font-size: 1.5rem;
            margin-right: 10px;
        }

        .featured-item .profit {
            font-size: 1.2rem;
            color: var(--success-color);
            font-weight: bold;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .featured-item .profit i {
            font-size: 1rem;
        }

        .featured-item .stock {
            font-size: 1.1rem;
            color: var(--gray-color);
            display: flex;
            align-items: center;
            gap: 8px;
            margin: 5px 0;
        }

        .featured-item .stock i {
            color: var(--success-color);
            font-size: 1rem;
        }

        .featured-item .stock.low i {
            color: var(--danger-color);
        }

        .featured-item .expiry {
            font-size: 1rem;
            color: var(--gray-color);
            margin-top: 5px;
        }

        .featured-item .expiry span {
            font-weight: 500;
        }

        .featured-item .expiry .danger {
            color: var(--danger-color);
        }

        .featured-item .expiry .warning {
            color: var(--warning-color);
        }

        .featured-item .supplier {
            font-size: 1rem;
            color: var(--gray-color);
            margin-top: 10px;
        }

        .featured-item .supplier span {
            color: var(--primary-color);
            font-weight: 500;
        }

        .featured-item .qr-section {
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

        .featured-item .qr-section img {
            width: 100px;
            height: 100px;
            margin-bottom: 5px;
        }

        .featured-item .qr-section span {
            font-size: 0.7rem;
            color: var(--gray-color);
        }

        .other-items {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
            gap: 20px;
            width: 100%;
        }

        .other-item {
            background-color: var(--white);
            border-radius: var(--border-radius);
            padding: 15px;
            text-align: center;
            transition: var(--transition);
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            position: relative;
            overflow: hidden;
            border: 1px solid var(--light-gray);
        }

        .other-item:hover {
            transform: translateY(-5px);
            box-shadow: var(--box-shadow);
            border-color: var(--primary-light);
        }

        .other-item .product-badge {
            position: absolute;
            top: 10px;
            right: 10px;
            background-color: var(--secondary-color);
            color: white;
            padding: 3px 8px;
            border-radius: 50px;
            font-size: 0.6rem;
            font-weight: bold;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            z-index: 2;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .other-item .product-badge.warning {
            background-color: var(--warning-color);
        }

        .other-item .product-badge.danger {
            background-color: var(--danger-color);
        }

        .other-item .product-badge.success {
            background-color: var(--success-color);
        }

        .other-item .product-badge.info {
            background-color: var(--accent-color);
        }

        .other-item .product-image {
            width: 100%;
            height: 140px;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            background-color: var(--light-color);
            border-radius: var(--border-radius-sm);
            overflow: hidden;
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
            transition: var(--transition);
        }

        .other-item:hover h3 {
            color: var(--primary-color);
        }

        .other-item .price {
            font-weight: bold;
            color: var(--primary-dark);
            font-size: 1.2rem;
            margin: 8px 0;
        }

        .other-item .promo-price {
            font-weight: bold;
            color: var(--secondary-color);
            font-size: 1.1rem;
            position: relative;
            display: inline-block;
        }

        .other-item .original-price {
            text-decoration: line-through;
            color: var(--gray-color);
            font-size: 0.9rem;
            margin-right: 5px;
        }

        .other-item .stock {
            color: var(--gray-color);
            font-size: 0.8rem;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
        }

        .other-item .stock i {
            font-size: 0.7rem;
        }

        .other-item .stock.low {
            color: var(--danger-color);
        }

        /* Progress bar for fullscreen mode */
        .progress-container {
            width: 100%;
            height: 6px;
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
            background: linear-gradient(to right, var(--primary-color), var(--accent-color));
            border-radius: 0 0 0 var(--border-radius);
            transform-origin: left;
            animation: progress 5s linear forwards;
        }

        @keyframes progress {
            0% { transform: scaleX(0); }
            100% { transform: scaleX(1); }
        }

        /* Login Modal */
        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: rgba(0,0,0,0.7);
            display: flex;
            justify-content: center;
            align-items: center;
            z-index: 1000;
            opacity: 0;
            visibility: hidden;
            transition: var(--transition);
        }

        .modal-overlay.active {
            opacity: 1;
            visibility: visible;
        }

        .modal {
            background-color: var(--white);
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow-lg);
            width: 100%;
            max-width: 450px;
            padding: 30px;
            transform: translateY(20px);
            transition: var(--transition);
        }

        .modal-overlay.active .modal {
            transform: translateY(0);
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .modal-title {
            font-size: 1.5rem;
            font-weight: 600;
            color: var(--dark-color);
        }

        .modal-close {
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: var(--gray-color);
            transition: var(--transition-fast);
        }

        .modal-close:hover {
            color: var(--danger-color);
            transform: rotate(90deg);
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: var(--dark-color);
        }

        .form-input {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid var(--light-gray);
            border-radius: var(--border-radius-sm);
            font-size: 1rem;
            transition: var(--transition-fast);
        }

        .form-input:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(67, 97, 238, 0.2);
            outline: none;
        }

        .form-actions {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 25px;
        }

        .btn {
            display: inline-block;
            padding: 12px 25px;
            border-radius: var(--border-radius-sm);
            font-weight: 500;
            text-align: center;
            cursor: pointer;
            transition: var(--transition);
            border: none;
        }

        .btn-primary {
            background-color: var(--primary-color);
            color: var(--white);
        }

        .btn-primary:hover {
            background-color: var(--primary-dark);
            transform: translateY(-2px);
        }

        .btn-secondary {
            background-color: var(--light-gray);
            color: var(--dark-color);
        }

        .btn-secondary:hover {
            background-color: #d1d7e0;
            transform: translateY(-2px);
        }

        .form-footer {
            text-align: center;
            margin-top: 20px;
            color: var(--gray-color);
            font-size: 0.9rem;
        }

        .form-footer a {
            color: var(--primary-color);
            text-decoration: none;
            font-weight: 500;
        }

        .form-footer a:hover {
            text-decoration: underline;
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
            color: var(--gray-color);
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 20px;
        }

        .no-products i {
            font-size: 3rem;
            color: var(--gray-color);
            opacity: 0.5;
        }

        /* Alert messages */
        .alert {
            padding: 15px;
            border-radius: var(--border-radius-sm);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .alert-success {
            background-color: rgba(56, 176, 0, 0.1);
            color: var(--success-color);
            border: 1px solid rgba(56, 176, 0, 0.2);
        }

        .alert-danger {
            background-color: rgba(239, 35, 60, 0.1);
            color: var(--danger-color);
            border: 1px solid rgba(239, 35, 60, 0.2);
        }

        .alert-warning {
            background-color: rgba(255, 170, 0, 0.1);
            color: var(--warning-color);
            border: 1px solid rgba(255, 170, 0, 0.2);
        }

        .alert-info {
            background-color: rgba(76, 201, 240, 0.1);
            color: var(--accent-color);
            border: 1px solid rgba(76, 201, 240, 0.2);
        }

        /* Responsive design */
        @media (max-width: 1200px) {
            .featured-item .product-image {
                width: 250px;
                height: 250px;
            }
            
            .fullscreen-item .product-image {
                width: 300px;
                height: 300px;
            }
        }

        @media (max-width: 992px) {
            header {
                flex-direction: column;
                gap: 20px;
                text-align: center;
            }
            
            .header-content {
                flex-direction: column;
            }
            
            .header-controls {
                flex-direction: column;
                gap: 15px;
            }
            
            .modes {
                flex-wrap: wrap;
                justify-content: center;
            }
            
            .featured-item {
                flex-direction: column;
                padding: 25px;
            }
            
            .featured-item .product-image {
                width: 100%;
                max-width: 300px;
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
                grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
                gap: 15px;
            }
            
            .other-items {
                grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
                gap: 15px;
            }
            
            .footer-info {
                flex-direction: column;
                gap: 10px;
            }
            
            .fullscreen-item {
                height: auto;
                padding: 40px 20px;
            }
            
            .clock, .date {
                font-size: 0.9rem;
            }
        }

        @media (max-width: 576px) {
            .grid-container {
                grid-template-columns: 1fr;
            }
            
            .other-items {
                grid-template-columns: 1fr;
            }
            
            .fullscreen-item h2 {
                font-size: 1.6rem;
            }
            
            .fullscreen-item .price {
                font-size: 2rem;
            }
            
            .fullscreen-item .promo-price {
                font-size: 1.8rem;
            }
            
            .featured-item h2 {
                font-size: 1.5rem;
            }
            
            .featured-item .price {
                font-size: 1.5rem;
            }
            
            .featured-item .promo-price {
                font-size: 1.4rem;
            }
            
            .modal {
                padding: 20px;
                margin: 0 15px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <div class="header-content">
                <div class="logo">
                    <i class="fas fa-store logo-icon"></i>
                    <h1 class="logo-text">Mercearia Dombo</h1>
                </div>
                <div class="header-controls">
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
                    <?php if ($isLoggedIn): ?>
                        <a href="admin.php" class="admin-btn">
                            <i class="fas fa-cog"></i> Painel Admin
                        </a>
                    <?php else: ?>
                        <button id="login-btn" class="admin-btn">
                            <i class="fas fa-sign-in-alt"></i> Login
                        </button>
                    <?php endif; ?>
                </div>
            </div>
            <?php if ($isLoggedIn): ?>
                <div class="user-menu">
                    <button class="user-btn">
                        <img src="<?= !empty($_SESSION['foto_perfil']) ? 'uploads/usuarios/' . htmlspecialchars($_SESSION['foto_perfil']) : 'assets/images/user-default.png' ?>" 
                             alt="Foto do usuário" class="user-avatar">
                        <span><?= htmlspecialchars($_SESSION['apelido'] ?? $_SESSION['nome']) ?></span>
                    </button>
                    <div class="user-dropdown">
                        <a href="perfil.php"><i class="fas fa-user"></i> Meu Perfil</a>
                        <a href="meus-pedidos.php"><i class="fas fa-shopping-bag"></i> Meus Pedidos</a>
                        <div class="dropdown-divider"></div>
                        <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Sair</a>
                    </div>
                </div>
            <?php endif; ?>
        </header>
        
        <main id="display-area">
            <?php if (empty($products)): ?>
                <div class="no-products">
                    <i class="fas fa-box-open"></i>
                    <div>Nenhum produto disponível no momento</div>
                    <?php if ($isLoggedIn): ?>
                        <a href="admin.php?section=produtos" class="btn btn-primary">
                            <i class="fas fa-plus"></i> Adicionar Produtos
                        </a>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <?php if ($mode === 'fullscreen'): ?>
                    <!-- Modo Tela Cheia -->
                    <div class="fullscreen-item">
                        <?php $product = $products[0]; ?>
                        <div class="progress-container">
                            <div class="progress-bar"></div>
                        </div>
                        
                        <!-- Badges de status -->
                        <?php if ($product['em_promocao']): ?>
                            <div class="product-badge">
                                <i class="fas fa-tag"></i> PROMOÇÃO
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($product['status'] === 'estoque_baixo'): ?>
                            <div class="product-badge danger">
                                <i class="fas fa-exclamation-triangle"></i> ESTOQUE BAIXO
                            </div>
                        <?php elseif ($product['status'] === 'proximo_vencer'): ?>
                            <div class="product-badge warning">
                                <i class="fas fa-clock"></i> PRÓXIMO VENCER
                            </div>
                        <?php elseif ($product['status'] === 'vencido'): ?>
                            <div class="product-badge danger">
                                <i class="fas fa-skull-crossbones"></i> VENCIDO
                            </div>
                        <?php endif; ?>
                        
                        <div class="product-image">
                            <img src="<?= htmlspecialchars($product['imagem_url']) ?>" 
                                 alt="<?= htmlspecialchars($product['nome']) ?>"
                                 onerror="this.src='assets/images/no-image.svg'">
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
                                <div class="original-price">
                                    <span class="price-label">Preço normal</span>
                                    <?= formatPrice($product['preco_venda']) ?>
                                </div>
                                <div class="promo-price">
                                    <span class="price-label">Preço promocional</span>
                                    <?= formatPrice($product['preco_promocional']) ?>
                                </div>
                            <?php else: ?>
                                <div class="price">
                                    <span class="price-label">Preço</span>
                                    <?= formatPrice($product['preco_venda']) ?>
                                </div>
                            <?php endif; ?>
                            
                            <div class="profit">
                                <i class="fas fa-chart-line"></i>
                                <?= number_format($product['margem_lucro'], 2, ',', '.') ?>% Lucro
                            </div>
                        </div>
                        
                        <div class="stock <?= $product['estoque_baixo'] ? 'low' : '' ?>">
                            <i class="fas fa-<?= $product['estoque_baixo'] ? 'exclamation-triangle' : 'boxes' ?>"></i>
                            Estoque: <?= $product['quantidade_estoque'] ?> <?= $product['unidade_medida'] ?>
                        </div>
                        
                        <?php if (!empty($product['fornecedor_nome'])): ?>
                            <div class="supplier">
                                Fornecedor: <span><?= htmlspecialchars($product['fornecedor_nome']) ?></span>
                            </div>
                        <?php endif; ?>
                        
                        <?php if (!empty($product['data_validade'])): ?>
                            <div class="expiry">
                                Validade: 
                                <span class="<?= $product['status'] === 'vencido' ? 'danger' : ($product['status'] === 'proximo_vencer' ? 'warning' : '') ?>">
                                    <?= formatDate($product['data_validade']) ?>
                                    <?php if ($product['status'] === 'proximo_vencer'): ?>
                                        (<?= $product['dias_para_validade'] ?> dias)
                                    <?php elseif ($product['status'] === 'vencido'): ?>
                                        (Vencido há <?= abs($product['dias_para_validade']) ?> dias)
                                    <?php endif; ?>
                                </span>
                            </div>
                        <?php endif; ?>
                        
                        <?php if (!empty($product['codigo_barras'])): ?>
                            <div class="barcode"><?= htmlspecialchars($product['codigo_barras']) ?></div>
                        <?php endif; ?>
                        
                        <?php if (!empty($product['serie_produto'])): ?>
                            <div class="serial">
                                Série: <?= htmlspecialchars($product['serie_produto']) ?>
                            </div>
                        <?php endif; ?>
                        
                        <div class="qr-section">
                            <img src="https://api.qrserver.com/v1/create-qr-code/?size=100x100&data=<?= urlencode('PRODUTO:' . $product['id'] . '|' . $product['nome']) ?>" 
                                 alt="QR Code">
                            <span>SCAN ME</span>
                        </div>
                    </div>
                <?php elseif ($mode === 'grid'): ?>
                    <!-- Modo Grade -->
                    <div class="grid-container">
                        <?php foreach ($products as $product): ?>
                            <div class="grid-item">
                                <!-- Badges de status -->
                                <?php if ($product['em_promocao']): ?>
                                    <div class="product-badge">
                                        <i class="fas fa-tag"></i> PROMO
                                    </div>
                                <?php endif; ?>
                                
                                <?php if ($product['status'] === 'estoque_baixo'): ?>
                                    <div class="product-badge danger">
                                        <i class="fas fa-exclamation-triangle"></i>
                                    </div>
                                <?php elseif ($product['status'] === 'proximo_vencer'): ?>
                                    <div class="product-badge warning">
                                        <i class="fas fa-clock"></i>
                                    </div>
                                <?php elseif ($product['status'] === 'vencido'): ?>
                                    <div class="product-badge danger">
                                        <i class="fas fa-skull-crossbones"></i>
                                    </div>
                                <?php endif; ?>
                                
                                <div class="product-image">
                                    <img src="<?= htmlspecialchars($product['imagem_url']) ?>" 
                                         alt="<?= htmlspecialchars($product['nome']) ?>"
                                         onerror="this.src='assets/images/no-image.svg'">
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
                                
                                <?php if ($product['margem_lucro'] > 0): ?>
                                    <div class="profit">
                                        <i class="fas fa-chart-line"></i>
                                        <?= number_format($product['margem_lucro'], 0) ?>% Lucro
                                    </div>
                                <?php endif; ?>
                                
                                <div class="stock <?= $product['estoque_baixo'] ? 'low' : '' ?>">
                                    <i class="fas fa-<?= $product['estoque_baixo'] ? 'exclamation-triangle' : 'boxes' ?>"></i>
                                    <?= $product['quantidade_estoque'] ?> <?= $product['unidade_medida'] ?>
                                </div>
                                
                                <?php if (!empty($product['data_validade'])): ?>
                                    <div class="expiry">
                                        Val: 
                                        <span class="<?= $product['status'] === 'vencido' ? 'danger' : ($product['status'] === 'proximo_vencer' ? 'warning' : '') ?>">
                                            <?= formatDate($product['data_validade'], 'd/m/y') ?>
                                        </span>
                                    </div>
                                <?php endif; ?>
                                
                                <?php if (!empty($product['fornecedor_nome'])): ?>
                                    <div class="supplier">
                                        <span><?= htmlspecialchars($product['fornecedor_nome']) ?></span>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <!-- Modo Misto -->
                    <div class="mixed-container">
                        <div class="featured-item">
                            <?php $featured = $products[0]; ?>
                            <!-- Badges de status -->
                            <?php if ($featured['em_promocao']): ?>
                                <div class="product-badge">
                                    <i class="fas fa-tag"></i> PROMOÇÃO
                                </div>
                            <?php endif; ?>
                            
                            <?php if ($featured['status'] === 'estoque_baixo'): ?>
                                <div class="product-badge danger">
                                    <i class="fas fa-exclamation-triangle"></i> ESTOQUE BAIXO
                                </div>
                            <?php elseif ($featured['status'] === 'proximo_vencer'): ?>
                                <div class="product-badge warning">
                                    <i class="fas fa-clock"></i> PRÓXIMO VENCER
                                </div>
                            <?php elseif ($featured['status'] === 'vencido'): ?>
                                <div class="product-badge danger">
                                    <i class="fas fa-skull-crossbones"></i> VENCIDO
                                </div>
                            <?php endif; ?>
                            
                            <div class="product-image">
                                <img src="<?= htmlspecialchars($featured['imagem_url']) ?>" 
                                     alt="<?= htmlspecialchars($featured['nome']) ?>"
                                     onerror="this.src='assets/images/no-image.svg'">
                            </div>
                            
                            <div class="details">
                                <?php if (!empty($featured['categoria_nome'])): ?>
                                    <div class="category">
                                        <i class="fas fa-tag"></i> <?= htmlspecialchars($featured['categoria_nome']) ?>
                                    </div>
                                <?php endif; ?>
                                
                                <h2><?= htmlspecialchars($featured['nome']) ?></h2>
                                
                                <div class="description"><?= htmlspecialchars($featured['descricao'] ?? 'Sem descrição') ?></div>
                                
                                <div class="price-container">
                                    <?php if ($featured['em_promocao']): ?>
                                        <div class="original-price">
                                            <span class="price-label">Preço normal</span>
                                            <?= formatPrice($featured['preco_venda']) ?>
                                        </div>
                                        <div class="promo-price">
                                            <span class="price-label">Preço promocional</span>
                                            <?= formatPrice($featured['preco_promocional']) ?>
                                        </div>
                                    <?php else: ?>
                                        <div class="price">
                                            <span class="price-label">Preço</span>
                                            <?= formatPrice($featured['preco_venda']) ?>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <div class="profit">
                                        <i class="fas fa-chart-line"></i>
                                        <?= number_format($featured['margem_lucro'], 2, ',', '.') ?>% Lucro
                                    </div>
                                </div>
                                
                                <div class="stock <?= $featured['estoque_baixo'] ? 'low' : '' ?>">
                                    <i class="fas fa-<?= $featured['estoque_baixo'] ? 'exclamation-triangle' : 'boxes' ?>"></i>
                                    Estoque: <?= $featured['quantidade_estoque'] ?> <?= $featured['unidade_medida'] ?>
                                </div>
                                
                                <?php if (!empty($featured['fornecedor_nome'])): ?>
                                    <div class="supplier">
                                        Fornecedor: <span><?= htmlspecialchars($featured['fornecedor_nome']) ?></span>
                                    </div>
                                <?php endif; ?>
                                
                                <?php if (!empty($featured['data_validade'])): ?>
                                    <div class="expiry">
                                        Validade: 
                                        <span class="<?= $featured['status'] === 'vencido' ? 'danger' : ($featured['status'] === 'proximo_vencer' ? 'warning' : '') ?>">
                                            <?= formatDate($featured['data_validade']) ?>
                                            <?php if ($featured['status'] === 'proximo_vencer'): ?>
                                                (<?= $featured['dias_para_validade'] ?> dias)
                                            <?php elseif ($featured['status'] === 'vencido'): ?>
                                                (Vencido há <?= abs($featured['dias_para_validade']) ?> dias)
                                            <?php endif; ?>
                                        </span>
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="qr-section">
                                <img src="https://api.qrserver.com/v1/create-qr-code/?size=100x100&data=PRODUTO:<?= $featured['id'] ?>|<?= urlencode($featured['nome']) ?>" 
                                     alt="QR Code">
                                <span>SCAN ME</span>
                            </div>
                        </div>
                        
                        <div class="other-items">
                            <?php for ($i = 1; $i < min(count($products), 13); $i++): ?>
                                <?php $product = $products[$i]; ?>
                                <div class="other-item">
                                    <!-- Badges de status -->
                                    <?php if ($product['em_promocao']): ?>
                                        <div class="product-badge">
                                            <i class="fas fa-tag"></i>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <?php if ($product['status'] === 'estoque_baixo'): ?>
                                        <div class="product-badge danger">
                                            <i class="fas fa-exclamation-triangle"></i>
                                        </div>
                                    <?php elseif ($product['status'] === 'proximo_vencer'): ?>
                                        <div class="product-badge warning">
                                            <i class="fas fa-clock"></i>
                                        </div>
                                    <?php elseif ($product['status'] === 'vencido'): ?>
                                        <div class="product-badge danger">
                                            <i class="fas fa-skull-crossbones"></i>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <div class="product-image">
                                        <img src="<?= htmlspecialchars($product['imagem_url']) ?>" 
                                             alt="<?= htmlspecialchars($product['nome']) ?>"
                                             onerror="this.src='assets/images/no-image.svg'">
                                    </div>
                                    
                                    <h3><?= htmlspecialchars($product['nome']) ?></h3>
                                    
                                    <div class="price-container">
                                        <?php if ($product['em_promocao']): ?>
                                            <div class="original-price"><?= formatPrice($product['preco_venda']) ?></div>
                                            <div class="promo-price"><?= formatPrice($product['preco_promocional']) ?></div>
                                        <?php else: ?>
                                            <div class="price"><?= formatPrice($product['preco_venda']) ?></div>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <div class="stock <?= $product['estoque_baixo'] ? 'low' : '' ?>">
                                        <i class="fas fa-<?= $product['estoque_baixo'] ? 'exclamation-triangle' : 'boxes' ?>"></i>
                                        <?= $product['quantidade_estoque'] ?> <?= $product['unidade_medida'] ?>
                                    </div>
                                </div>
                            <?php endfor; ?>
                        </div>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </main>
        
        <footer>
            <div class="footer-info">
                <div class="clock" id="clock"><i class="far fa-clock"></i> <span></span></div>
                <div class="date" id="date"><i class="far fa-calendar-alt"></i> <span></span></div>
            </div>
            <div class="social-links">
                <a href="#"><i class="fab fa-facebook-f"></i></a>
                <a href="#"><i class="fab fa-instagram"></i></a>
                <a href="#"><i class="fab fa-whatsapp"></i></a>
            </div>
        </footer>
    </div>
    
    <!-- Modal de Login -->
    <div class="modal-overlay" id="login-modal">
        <div class="modal">
            <div class="modal-header">
                <h3 class="modal-title">Acesso Restrito</h3>
                <button class="modal-close" id="close-modal">&times;</button>
            </div>
            <form action="login.php" method="POST" id="login-form">
                <div class="form-group">
                    <label for="username" class="form-label">Nome de Usuário</label>
                    <input type="text" id="username" name="username" class="form-input" required>
                </div>
                <div class="form-group">
                    <label for="password" class="form-label">Senha</label>
                    <input type="password" id="password" name="password" class="form-input" required>
                </div>
                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" id="cancel-login">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Entrar</button>
                </div>
                <div class="form-footer">
                    <a href="recuperar-senha.php">Esqueceu sua senha?</a>
                </div>
            </form>
        </div>
    </div>
    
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
        
        // Controle do modal de login
        const loginModal = document.getElementById('login-modal');
        const loginBtn = document.getElementById('login-btn');
        const closeModal = document.getElementById('close-modal');
        const cancelLogin = document.getElementById('cancel-login');
        
        if (loginBtn) {
            loginBtn.addEventListener('click', function() {
                loginModal.classList.add('active');
            });
        }
        
        if (closeModal) {
            closeModal.addEventListener('click', function() {
                loginModal.classList.remove('active');
            });
        }
        
        if (cancelLogin) {
            cancelLogin.addEventListener('click', function() {
                loginModal.classList.remove('active');
            });
        }
        
        // Fechar modal ao clicar fora
        loginModal.addEventListener('click', function(e) {
            if (e.target === loginModal) {
                loginModal.classList.remove('active');
            }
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
                    const promoPrice = (product.preco_venda * 0.9).toFixed(2).replace('.', ',');
                    const originalPrice = product.preco_venda.toFixed(2).replace('.', ',');
                    const profit = product.margem_lucro.toFixed(2).replace('.', ',');
                    
                    // Determinar badge de status
                    let statusBadge = '';
                    if (product.status === 'estoque_baixo') {
                        statusBadge = `
                            <div class="product-badge danger">
                                <i class="fas fa-exclamation-triangle"></i> ESTOQUE BAIXO
                            </div>
                        `;
                    } else if (product.status === 'proximo_vencer') {
                        statusBadge = `
                            <div class="product-badge warning">
                                <i class="fas fa-clock"></i> PRÓXIMO VENCER
                            </div>
                        `;
                    } else if (product.status === 'vencido') {
                        statusBadge = `
                            <div class="product-badge danger">
                                <i class="fas fa-skull-crossbones"></i> VENCIDO
                            </div>
                        `;
                    }
                    
                    // Determinar texto de validade
                    let expiryText = '';
                    if (product.data_validade) {
                        let expiryClass = '';
                        let expiryExtra = '';
                        
                        if (product.status === 'proximo_vencer') {
                            expiryClass = 'warning';
                            expiryExtra = `(${product.dias_para_validade} dias)`;
                        } else if (product.status === 'vencido') {
                            expiryClass = 'danger';
                            expiryExtra = `(Vencido há ${Math.abs(product.dias_para_validade)} dias)`;
                        }
                        
                        expiryText = `
                            <div class="expiry">
                                Validade: 
                                <span class="${expiryClass}">
                                    ${formatDate(product.data_validade, 'd/m/Y')} ${expiryExtra}
                                </span>
                            </div>
                        `;
                    }
                    
                    // Determinar promo badge
                    const promoBadge = product.em_promocao ? `
                        <div class="product-badge">
                            <i class="fas fa-tag"></i> PROMOÇÃO
                        </div>
                    ` : '';
                    
                    displayArea.innerHTML = `
                        <div class="fullscreen-item">
                            <div class="progress-container">
                                <div class="progress-bar"></div>
                            </div>
                            ${promoBadge}
                            ${statusBadge}
                            
                            <div class="product-image">
                                <img src="${product.imagem_url}" alt="${product.nome}" onerror="this.src='assets/images/no-image.svg'">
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
                                    <div class="original-price">
                                        <span class="price-label">Preço normal</span>
                                        ${originalPrice} MT
                                    </div>
                                    <div class="promo-price">
                                        <span class="price-label">Preço promocional</span>
                                        ${promoPrice} MT
                                    </div>
                                ` : `
                                    <div class="price">
                                        <span class="price-label">Preço</span>
                                        ${originalPrice} MT
                                    </div>
                                `}
                                
                                <div class="profit">
                                    <i class="fas fa-chart-line"></i>
                                    ${profit}% Lucro
                                </div>
                            </div>
                            
                            <div class="stock ${product.estoque_baixo ? 'low' : ''}">
                                <i class="fas fa-${product.estoque_baixo ? 'exclamation-triangle' : 'boxes'}"></i>
                                Estoque: ${product.quantidade_estoque} ${product.unidade_medida}
                            </div>
                            
                            ${product.fornecedor_nome ? `
                                <div class="supplier">
                                    Fornecedor: <span>${product.fornecedor_nome}</span>
                                </div>
                            ` : ''}
                            
                            ${expiryText}
                            
                            ${product.codigo_barras ? `
                                <div class="barcode">${product.codigo_barras}</div>
                            ` : ''}
                            
                            ${product.serie_produto ? `
                                <div class="serial">
                                    Série: ${product.serie_produto}
                                </div>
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
        <?php endif; ?>
        
        // Efeito de hover nos produtos
        document.querySelectorAll('.grid-item, .other-item').forEach(item => {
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
        
        // Verificar se há mensagens para exibir
        <?php if (isset($_GET['message'])): ?>
            const message = "<?= addslashes($_GET['message']) ?>";
            const messageType = "<?= isset($_GET['message_type']) ? addslashes($_GET['message_type']) : 'info' ?>";
            
            const alertDiv = document.createElement('div');
            alertDiv.className = `alert alert-${messageType}`;
            alertDiv.innerHTML = `
                <i class="fas fa-${messageType === 'success' ? 'check-circle' : 
                                  messageType === 'danger' ? 'times-circle' : 
                                  messageType === 'warning' ? 'exclamation-triangle' : 'info-circle'}"></i>
                ${message}
            `;
            
            const main = document.querySelector('main');
            if (main) {
                main.insertBefore(alertDiv, main.firstChild);
                
                // Remover a mensagem após 5 segundos
                setTimeout(() => {
                    alertDiv.style.transition = 'opacity 0.5s ease-out';
                    alertDiv.style.opacity = '0';
                    setTimeout(() => {
                        alertDiv.remove();
                    }, 500);
                }, 5000);
            }
        <?php endif; ?>
    </script>
</body>
</html>