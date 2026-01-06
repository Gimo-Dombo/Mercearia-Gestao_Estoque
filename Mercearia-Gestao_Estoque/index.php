<?php
// index.php
session_start();
require_once 'db.php';
require_once 'security.php'; // Adicionar segurança

// Gerar token CSRF
$csrf_token = generateCSRFToken();

// Obter configurações da mercearia
$config_result = $mysqli->query("SELECT nome_mercearia, telefone, endereco, moeda, logo_path, cor_primaria, cor_secundaria FROM configuracoes LIMIT 1");
$config = $config_result->fetch_assoc();
$nome_mercearia = $config['nome_mercearia'] ?? 'Mercearia Excelência';
$telefone_mercearia = $config['telefone'] ?? '';
$endereco_mercearia = $config['endereco'] ?? '';
$moeda = $config['moeda'] ?? 'MZN';
$logo_mercearia = $config['logo_path'] ?? '';
$cor_primaria = $config['cor_primaria'] ?? '#1e88e5';
$cor_secundaria = $config['cor_secundaria'] ?? '#0d47a1';

// Buscar estatísticas do sistema - REMOVIDA DECLARAÇÃO DA FUNÇÃO AQUI
// A função agora será usada do security.php
$stats = getSystemStats($mysqli);

// Obter categorias ativas com produtos
$sql_categorias = "SELECT c.id, c.nome, c.descricao, 
                  COUNT(p.id) as total_produtos
                  FROM categorias c
                  LEFT JOIN produtos p ON c.id = p.categoria_id AND p.ativo = 1
                  WHERE c.ativo = 1
                  GROUP BY c.id
                  HAVING total_produtos > 0
                  ORDER BY c.nome";
$categorias = $mysqli->query($sql_categorias)->fetch_all(MYSQLI_ASSOC);

// Obter produtos em destaque (com imagem)
$sql_destaques = "SELECT p.*, c.nome as categoria_nome
                 FROM produtos p
                 LEFT JOIN categorias c ON p.categoria_id = c.id
                 WHERE p.ativo = 1 AND p.imagem IS NOT NULL
                 ORDER BY p.data_cadastro DESC
                 LIMIT 8";
$produtos_destaque = $mysqli->query($sql_destaques)->fetch_all(MYSQLI_ASSOC);

// Processar busca
$busca = $_GET['busca'] ?? '';
$categoria_id = $_GET['categoria'] ?? '';

if (!empty($busca) || !empty($categoria_id)) {
    $sql_produtos = "SELECT p.*, c.nome as categoria_nome
                    FROM produtos p
                    LEFT JOIN categorias c ON p.categoria_id = c.id
                    WHERE p.ativo = 1";
    
    $params = [];
    $types = '';
    
    if (!empty($busca)) {
        $sql_produtos .= " AND (p.nome LIKE ? OR p.descricao LIKE ?)";
        $termo_busca = "%$busca%";
        $params[] = $termo_busca;
        $params[] = $termo_busca;
        $types .= 'ss';
    }
    
    if (!empty($categoria_id)) {
        $sql_produtos .= " AND p.categoria_id = ?";
        $params[] = $categoria_id;
        $types .= 'i';
    }
    
    $sql_produtos .= " ORDER BY p.nome";
    
    $stmt = $mysqli->prepare($sql_produtos);
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $produtos = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
} else {
    $produtos = [];
}

// Verificar modo manutenção
$maintenance_mode = false;
$maintenance_query = $mysqli->query("SELECT valor FROM configuracoes_sistema WHERE chave = 'modo_manutencao'");
if ($maintenance_query->num_rows > 0) {
    $maintenance_mode = (bool)$maintenance_query->fetch_assoc()['valor'];
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($nome_mercearia); ?> - Sua Mercearia de Confiança</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">
    <style>
        :root {
            --azul-principal: <?php echo $cor_primaria; ?>;
            --azul-escuro: <?php echo $cor_secundaria; ?>;
            --azul-claro: <?php echo adjustBrightness($cor_primaria, 20) ?? '#bbdefb'; ?>;
            --branco: #ffffff;
            --cinza-claro: #f5f5f5;
            --cinza-escuro: #424242;
            --verde: #4caf50;
            --vermelho: #f44336;
            --laranja: #ff9800;
            --text-dark: #202124;
            --text-medium: #5f6368;
            --shadow-sm: 0 2px 10px rgba(0, 0, 0, 0.08);
            --shadow-md: 0 5px 20px rgba(0, 0, 0, 0.12);
            --shadow-lg: 0 15px 35px rgba(0, 0, 0, 0.15);
            --shadow-xl: 0 25px 50px rgba(0, 0, 0, 0.25);
            --transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1);
            --transition-slow: all 0.5s cubic-bezier(0.25, 0.8, 0.25, 1);
            --border-radius: 20px;
            --border-radius-sm: 12px;
            --border-radius-lg: 28px;
            --primary-gradient: linear-gradient(135deg, var(--azul-principal) 0%, var(--azul-escuro) 100%);
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', 'Inter', system-ui, -apple-system, sans-serif;
        }
        
        body {
            background-color: var(--branco);
            color: var(--text-dark);
            line-height: 1.6;
            overflow-x: hidden;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 15px;
        }
        
        /* Animações de fundo */
        .background-animation {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: -2;
            background: 
                radial-gradient(circle at 20% 80%, rgba(120, 119, 198, 0.1) 0%, transparent 50%),
                radial-gradient(circle at 80% 20%, rgba(255, 119, 198, 0.1) 0%, transparent 50%),
                radial-gradient(circle at 40% 40%, rgba(120, 219, 255, 0.1) 0%, transparent 50%);
            animation: gradientShift 15s ease-in-out infinite;
        }
        
        @keyframes gradientShift {
            0%, 100% { 
                transform: scale(1) rotate(0deg);
                opacity: 1;
            }
            50% { 
                transform: scale(1.1) rotate(180deg);
                opacity: 0.8;
            }
        }
        
        /* Header Moderno */
        header {
            background: var(--primary-gradient);
            color: var(--branco);
            padding: 15px 0;
            box-shadow: var(--shadow-lg);
            position: relative;
            z-index: 1000;
        }
        
        .header-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }
        
        .logo {
            display: flex;
            align-items: center;
            gap: 15px;
            font-size: 24px;
            font-weight: bold;
            transition: var(--transition);
        }
        
        .logo:hover {
            transform: translateY(-2px);
        }
        
        .logo-img {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            object-fit: cover;
            box-shadow: var(--shadow-md);
            transition: var(--transition);
        }
        
        .logo-img:hover {
            transform: rotate(5deg) scale(1.05);
        }
        
        .user-actions {
            display: flex;
            align-items: center;
            gap: 20px;
        }
        
        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: var(--border-radius-sm);
            cursor: pointer;
            font-weight: 600;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
            font-size: 14px;
            letter-spacing: 0.3px;
            position: relative;
            overflow: hidden;
        }
        
        .btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.4), transparent);
            transition: var(--transition-slow);
        }
        
        .btn:hover::before {
            left: 100%;
        }
        
        .btn-primary {
            background: var(--branco);
            color: var(--azul-principal);
            box-shadow: var(--shadow-sm);
        }
        
        .btn-primary:hover {
            background: #f8f9fa;
            transform: translateY(-3px);
            box-shadow: var(--shadow-md);
        }
        
        .btn-secondary {
            background: transparent;
            color: var(--branco);
            border: 2px solid var(--branco);
        }
        
        .btn-secondary:hover {
            background: rgba(255,255,255,0.15);
            transform: translateY(-3px);
        }
        
        .btn-warning {
            background: var(--laranja);
            color: var(--branco);
            box-shadow: var(--shadow-sm);
        }
        
        .btn-warning:hover {
            background: #ff8a00;
            transform: translateY(-3px);
        }
        
        .nav-list {
            display: flex;
            list-style: none;
            gap: 25px;
            flex-wrap: wrap;
            justify-content: center;
        }
        
        .nav-item a {
            color: var(--branco);
            text-decoration: none;
            padding: 10px 20px;
            border-radius: var(--border-radius-sm);
            transition: var(--transition);
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 8px;
            position: relative;
        }
        
        .nav-item a::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            width: 0;
            height: 2px;
            background: var(--branco);
            transition: var(--transition);
            transform: translateX(-50%);
        }
        
        .nav-item a:hover::after {
            width: 80%;
        }
        
        .nav-item a:hover {
            background: rgba(255,255,255,0.15);
        }
        
        /* Search Modern */
        .search-container {
            background: var(--branco);
            border-radius: var(--border-radius-lg);
            padding: 8px;
            display: flex;
            margin: 30px 0;
            box-shadow: var(--shadow-xl);
            transition: var(--transition);
            border: 2px solid transparent;
        }
        
        .search-container:focus-within {
            border-color: var(--azul-principal);
            transform: translateY(-2px);
        }
        
        .search-input {
            flex: 1;
            border: none;
            padding: 16px 24px;
            border-radius: var(--border-radius-lg);
            font-size: 16px;
            outline: none;
            background: transparent;
            color: var(--text-dark);
        }
        
        .search-btn {
            background: var(--primary-gradient);
            color: var(--branco);
            border: none;
            border-radius: var(--border-radius-sm);
            padding: 16px 32px;
            cursor: pointer;
            transition: var(--transition);
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .search-btn:hover {
            transform: scale(1.05);
            box-shadow: 0 5px 20px rgba(0,0,0,0.2);
        }
        
        /* Hero Section Modern */
        .hero {
            background: linear-gradient(rgba(0,0,0,0.8), rgba(0,0,0,0.6)), 
                        url('https://images.unsplash.com/photo-1556909114-f6e7ad7d3136?ixlib=rb-4.0.3&auto=format&fit=crop&w=1200&q=80');
            background-size: cover;
            background-position: center;
            color: var(--branco);
            text-align: center;
            padding: 100px 20px;
            margin: 40px 0;
            border-radius: var(--border-radius);
            position: relative;
            overflow: hidden;
            animation: fadeIn 1s ease;
        }
        
        .hero::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: var(--primary-gradient);
            opacity: 0.4;
            z-index: 1;
        }
        
        .hero-content {
            position: relative;
            z-index: 2;
        }
        
        .hero h1 {
            font-size: 3.5rem;
            margin-bottom: 25px;
            font-weight: 800;
            text-shadow: 0 4px 15px rgba(0,0,0,0.3);
            animation: fadeInDown 1s ease;
        }
        
        .hero p {
            font-size: 1.3rem;
            margin-bottom: 40px;
            max-width: 700px;
            margin-left: auto;
            margin-right: auto;
            opacity: 0.9;
            animation: fadeInUp 1s ease 0.3s both;
        }
        
        .hero-stats {
            display: flex;
            justify-content: center;
            gap: 40px;
            margin-top: 50px;
            flex-wrap: wrap;
            animation: fadeInUp 1s ease 0.6s both;
        }
        
        .hero-stat {
            text-align: center;
            padding: 25px;
            background: rgba(255,255,255,0.15);
            border-radius: var(--border-radius-sm);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255,255,255,0.2);
            min-width: 150px;
            transition: var(--transition);
        }
        
        .hero-stat:hover {
            transform: translateY(-10px);
            background: rgba(255,255,255,0.25);
        }
        
        .hero-stat-value {
            font-size: 2.5rem;
            font-weight: 800;
            margin-bottom: 10px;
            color: var(--branco);
        }
        
        .hero-stat-label {
            font-size: 1rem;
            opacity: 0.9;
        }
        
        /* Categories Modern */
        .section-title {
            text-align: center;
            margin: 60px 0 40px;
            color: var(--azul-escuro);
            font-size: 2.5rem;
            font-weight: 800;
            position: relative;
            padding-bottom: 20px;
        }
        
        .section-title::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 100px;
            height: 4px;
            background: var(--primary-gradient);
            border-radius: 2px;
        }
        
        .categories-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 30px;
            margin-bottom: 60px;
        }
        
        .category-card {
            background: var(--branco);
            border-radius: var(--border-radius);
            padding: 35px 25px;
            text-align: center;
            box-shadow: var(--shadow-lg);
            transition: var(--transition);
            cursor: pointer;
            border: 2px solid transparent;
            position: relative;
            overflow: hidden;
        }
        
        .category-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 5px;
            background: var(--primary-gradient);
            transform: scaleX(0);
            transition: var(--transition);
            transform-origin: left;
        }
        
        .category-card:hover::before {
            transform: scaleX(1);
        }
        
        .category-card:hover {
            transform: translateY(-10px) scale(1.02);
            box-shadow: var(--shadow-xl);
            border-color: var(--azul-principal);
        }
        
        .category-icon {
            font-size: 3.5rem;
            color: var(--azul-principal);
            margin-bottom: 20px;
            transition: var(--transition);
        }
        
        .category-card:hover .category-icon {
            transform: scale(1.2) rotate(10deg);
        }
        
        .category-name {
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 15px;
            color: var(--azul-escuro);
        }
        
        .category-count {
            display: inline-block;
            padding: 8px 16px;
            background: var(--primary-gradient);
            color: var(--branco);
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: 600;
        }
        
        /* Products Modern */
        .products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
            gap: 30px;
            margin-bottom: 60px;
        }
        
        .product-card {
            background: var(--branco);
            border-radius: var(--border-radius);
            overflow: hidden;
            box-shadow: var(--shadow-lg);
            transition: var(--transition);
            position: relative;
        }
        
        .product-card:hover {
            transform: translateY(-10px) scale(1.02);
            box-shadow: var(--shadow-xl);
        }
        
        .product-badge {
            position: absolute;
            top: 15px;
            right: 15px;
            background: var(--verde);
            color: var(--branco);
            padding: 8px 15px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            z-index: 2;
        }
        
        .product-image-container {
            position: relative;
            overflow: hidden;
            height: 250px;
        }
        
        .product-image {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: var(--transition-slow);
        }
        
        .product-card:hover .product-image {
            transform: scale(1.1);
        }
        
        .product-placeholder {
            width: 100%;
            height: 250px;
            background: linear-gradient(45deg, var(--azul-claro), #e3f2fd);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--azul-principal);
            font-size: 3.5rem;
        }
        
        .product-info {
            padding: 25px;
        }
        
        .product-category {
            font-size: 0.9rem;
            color: var(--azul-principal);
            margin-bottom: 10px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .product-name {
            font-size: 1.4rem;
            font-weight: 700;
            margin-bottom: 15px;
            color: var(--azul-escuro);
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        
        .product-description {
            color: var(--text-medium);
            margin-bottom: 20px;
            font-size: 0.95rem;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
            line-height: 1.6;
        }
        
        .product-price-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 20px;
            border-bottom: 2px solid #f1f3f4;
        }
        
        .product-price {
            font-size: 1.6rem;
            font-weight: 800;
            color: var(--verde);
        }
        
        .product-old-price {
            font-size: 1rem;
            color: var(--text-medium);
            text-decoration: line-through;
        }
        
        .product-stock {
            font-size: 0.95rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 10px 15px;
            border-radius: var(--border-radius-sm);
            margin-bottom: 20px;
        }
        
        .stock-good {
            background: rgba(76, 175, 80, 0.1);
            color: var(--verde);
        }
        
        .stock-low {
            background: rgba(255, 152, 0, 0.1);
            color: var(--laranja);
        }
        
        .stock-none {
            background: rgba(244, 67, 54, 0.1);
            color: var(--vermelho);
        }
        
        .product-actions {
            display: flex;
            gap: 15px;
        }
        
        .btn-add-cart {
            flex: 2;
            background: var(--primary-gradient);
            color: var(--branco);
            border: none;
            padding: 14px;
            border-radius: var(--border-radius-sm);
            cursor: pointer;
            transition: var(--transition);
            font-weight: 600;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        
        .btn-add-cart:hover {
            transform: scale(1.05);
            box-shadow: 0 5px 20px rgba(26, 115, 232, 0.4);
        }
        
        .btn-details {
            flex: 1;
            background: transparent;
            color: var(--azul-principal);
            border: 2px solid var(--azul-principal);
            padding: 14px;
            border-radius: var(--border-radius-sm);
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            font-weight: 600;
        }
        
        .btn-details:hover {
            background: var(--azul-principal);
            color: var(--branco);
            transform: scale(1.05);
        }
        
        /* Features Modern */
        .features {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 35px;
            margin: 70px 0;
        }
        
        .feature {
            text-align: center;
            padding: 40px 30px;
            background: var(--branco);
            border-radius: var(--border-radius);
            box-shadow: var(--shadow-lg);
            transition: var(--transition);
            position: relative;
            overflow: hidden;
        }
        
        .feature:hover {
            transform: translateY(-10px);
            box-shadow: var(--shadow-xl);
        }
        
        .feature::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: var(--primary-gradient);
            opacity: 0;
            transition: var(--transition);
        }
        
        .feature:hover::before {
            opacity: 0.05;
        }
        
        .feature-icon {
            font-size: 3rem;
            color: var(--azul-principal);
            margin-bottom: 25px;
            transition: var(--transition);
            position: relative;
        }
        
        .feature:hover .feature-icon {
            transform: scale(1.2) rotate(10deg);
        }
        
        .feature-title {
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 20px;
            color: var(--azul-escuro);
            position: relative;
        }
        
        .feature-description {
            color: var(--text-medium);
            line-height: 1.7;
            position: relative;
        }
        
        /* Footer Modern */
        footer {
            background: var(--azul-escuro);
            color: var(--branco);
            padding: 70px 0 30px;
            margin-top: 80px;
            position: relative;
        }
        
        footer::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 5px;
            background: var(--primary-gradient);
        }
        
        .footer-content {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 40px;
            margin-bottom: 50px;
        }
        
        .footer-section h3 {
            font-size: 1.4rem;
            margin-bottom: 25px;
            color: var(--azul-claro);
            position: relative;
            padding-bottom: 15px;
        }
        
        .footer-section h3::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 50px;
            height: 3px;
            background: var(--branco);
            border-radius: 2px;
        }
        
        .footer-section p {
            margin-bottom: 15px;
            opacity: 0.9;
            line-height: 1.8;
        }
        
        .footer-section a {
            color: var(--branco);
            text-decoration: none;
            transition: var(--transition);
            opacity: 0.9;
        }
        
        .footer-section a:hover {
            opacity: 1;
            color: var(--azul-claro);
            padding-left: 5px;
        }
        
        .social-links {
            display: flex;
            gap: 15px;
            margin-top: 25px;
        }
        
        .social-link {
            width: 45px;
            height: 45px;
            background: rgba(255,255,255,0.1);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: var(--transition);
            border: 2px solid transparent;
        }
        
        .social-link:hover {
            background: var(--azul-principal);
            transform: translateY(-5px);
            border-color: var(--branco);
        }
        
        .footer-bottom {
            text-align: center;
            padding-top: 30px;
            border-top: 1px solid rgba(255,255,255,0.1);
            font-size: 0.9rem;
            opacity: 0.8;
        }
        
        /* Modal Modern */
        .modal {
            display: none;
            position: fixed;
            z-index: 2000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.7);
            backdrop-filter: blur(10px);
            animation: fadeIn 0.3s ease;
        }
        
        .modal-content {
            background-color: var(--branco);
            margin: 5% auto;
            padding: 40px;
            border-radius: var(--border-radius);
            width: 90%;
            max-width: 450px;
            max-height: 80vh;
            overflow-y: auto;
            box-shadow: var(--shadow-xl);
            animation: slideInUp 0.4s ease;
            border: 1px solid rgba(0,0,0,0.1);
        }
        
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 2px solid #f1f3f4;
        }
        
        .modal-title {
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--azul-escuro);
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .close {
            color: #6c757d;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
            transition: var(--transition);
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
        }
        
        .close:hover {
            color: var(--vermelho);
            background: rgba(0,0,0,0.05);
        }
        
        .login-form .form-group {
            margin-bottom: 25px;
        }
        
        .login-form label {
            display: block;
            margin-bottom: 10px;
            font-weight: 600;
            color: var(--azul-escuro);
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .login-form input {
            width: 100%;
            padding: 16px;
            border: 2px solid #e9ecef;
            border-radius: var(--border-radius-sm);
            font-size: 16px;
            transition: var(--transition);
            background: rgba(248, 250, 252, 0.8);
        }
        
        .login-form input:focus {
            border-color: var(--azul-principal);
            background: rgba(255, 255, 255, 0.95);
            outline: none;
            box-shadow: 0 0 0 4px rgba(26, 115, 232, 0.15);
            transform: translateY(-2px);
        }
        
        .login-form button {
            width: 100%;
            padding: 18px;
            background: var(--primary-gradient);
            color: var(--branco);
            border: none;
            border-radius: var(--border-radius-sm);
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        
        .login-form button:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 30px rgba(26, 115, 232, 0.4);
        }
        
        .form-links {
            text-align: center;
            margin-top: 25px;
        }
        
        .form-links a {
            color: var(--azul-principal);
            text-decoration: none;
            font-weight: 600;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        
        .form-links a:hover {
            color: var(--azul-escuro);
            transform: translateX(5px);
        }
        
        /* Responsive Design */
        @media (max-width: 768px) {
            .header-top {
                flex-direction: column;
                gap: 20px;
            }
            
            .user-actions {
                width: 100%;
                justify-content: center;
            }
            
            .nav-list {
                flex-direction: column;
                gap: 10px;
                text-align: center;
            }
            
            .hero h1 {
                font-size: 2.2rem;
            }
            
            .hero p {
                font-size: 1.1rem;
            }
            
            .hero-stats {
                gap: 20px;
            }
            
            .hero-stat {
                min-width: 120px;
                padding: 20px;
            }
            
            .section-title {
                font-size: 1.8rem;
            }
            
            .products-grid {
                grid-template-columns: 1fr;
            }
            
            .categories-grid {
                grid-template-columns: 1fr;
            }
            
            .features {
                grid-template-columns: 1fr;
            }
            
            .product-actions {
                flex-direction: column;
            }
            
            .modal-content {
                padding: 25px;
                width: 95%;
                margin: 10% auto;
            }
        }
        
        @media (max-width: 480px) {
            .btn {
                padding: 10px 16px;
                font-size: 13px;
            }
            
            .search-btn {
                padding: 12px 20px;
            }
            
            .hero {
                padding: 60px 15px;
            }
            
            .hero h1 {
                font-size: 1.8rem;
            }
            
            .section-title {
                font-size: 1.5rem;
            }
        }
        
        /* Animações */
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        @keyframes fadeInDown {
            from {
                opacity: 0;
                transform: translateY(-30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        @keyframes slideInUp {
            from {
                opacity: 0;
                transform: translateY(50px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        /* Loading Animation */
        .loading {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid rgba(255,255,255,.3);
            border-radius: 50%;
            border-top-color: var(--branco);
            animation: spin 1s ease-in-out infinite;
        }
        
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
        
        /* Notification */
        .notification {
            position: fixed;
            top: 25px;
            right: 25px;
            padding: 20px 25px;
            border-radius: var(--border-radius-sm);
            background: var(--branco);
            box-shadow: var(--shadow-xl);
            z-index: 3000;
            display: flex;
            align-items: center;
            gap: 15px;
            transform: translateX(120%);
            transition: transform 0.3s ease;
            max-width: 350px;
        }
        
        .notification.show {
            transform: translateX(0);
        }
        
        .notification-success {
            border-left: 5px solid var(--verde);
        }
        
        .notification-error {
            border-left: 5px solid var(--vermelho);
        }
        
        .notification-warning {
            border-left: 5px solid var(--laranja);
        }
        
        /* Scrollbar Personalizado */
        ::-webkit-scrollbar {
            width: 10px;
        }
        
        ::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 5px;
        }
        
        ::-webkit-scrollbar-thumb {
            background: var(--azul-principal);
            border-radius: 5px;
        }
        
        ::-webkit-scrollbar-thumb:hover {
            background: var(--azul-escuro);
        }
    </style>
</head>
<body>
    <div class="background-animation"></div>
    
    <?php if ($maintenance_mode): ?>
    <div class="maintenance-overlay" style="display: block;">
        <div class="maintenance-modal">
            <i class="fas fa-tools"></i>
            <h3>Sistema em Manutenção</h3>
            <p>Estamos realizando melhorias no sistema. Volte em breve.</p>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- Header -->
    <header>
        <div class="container">
            <div class="header-top">
                <div class="logo">
                    <?php if (!empty($logo_mercearia)): ?>
                        <img src="<?php echo htmlspecialchars($logo_mercearia); ?>" 
                             alt="<?php echo htmlspecialchars($nome_mercearia); ?>" 
                             class="logo-img">
                    <?php else: ?>
                        <i class="fas fa-store"></i>
                    <?php endif; ?>
                    <span><?php echo htmlspecialchars($nome_mercearia); ?></span>
                </div>
                
                <div class="user-actions">
                    <?php if (isset($_SESSION['usuario_id'])): ?>
                        <a href="dashboard.php" class="btn btn-primary">
                            <i class="fas fa-tachometer-alt"></i> Painel
                        </a>
                        <a href="logout.php" class="btn btn-secondary">
                            <i class="fas fa-sign-out-alt"></i> Sair
                        </a>
                    <?php else: ?>
                        <button onclick="abrirModal('loginModal')" class="btn btn-primary">
                            <i class="fas fa-sign-in-alt"></i> Entrar
                        </button>
                        <a href="registo.php" class="btn btn-secondary">
                            <i class="fas fa-user-plus"></i> Cadastrar
                        </a>
                    <?php endif; ?>
                    
                    <a href="carrinho.php" class="btn btn-warning">
                        <i class="fas fa-shopping-cart"></i> Carrinho
                        <span id="cart-count" class="badge">0</span>
                    </a>
                </div>
            </div>
            
            <nav>
                <ul class="nav-list">
                    <li class="nav-item"><a href="#destaques"><i class="fas fa-star"></i> Destaques</a></li>
                    <li class="nav-item"><a href="#categorias"><i class="fas fa-list"></i> Categorias</a></li>
                    <li class="nav-item"><a href="#produtos"><i class="fas fa-boxes"></i> Todos os Produtos</a></li>
                    <li class="nav-item"><a href="#sobre"><i class="fas fa-info-circle"></i> Sobre Nós</a></li>
                    <li class="nav-item"><a href="#contato"><i class="fas fa-phone"></i> Contato</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <!-- Main Content -->
    <main class="container">
        <!-- Hero Section -->
        <section class="hero">
            <div class="hero-content">
                <h1>Bem-vindo à <?php echo htmlspecialchars($nome_mercearia); ?></h1>
                <p>Os melhores produtos com os melhores preços. Frescurinho direto para sua casa!</p>
                <div class="search-container">
                    <input type="text" class="search-input" placeholder="O que você está procurando?" 
                           id="searchInput" value="<?php echo htmlspecialchars($busca); ?>">
                    <button class="search-btn" onclick="buscarProdutos()">
                        <i class="fas fa-search"></i> Buscar
                    </button>
                </div>
                
                <div class="hero-stats">
                    <div class="hero-stat">
                        <div class="hero-stat-value"><?php echo $stats['total_produtos']; ?></div>
                        <div class="hero-stat-label">Produtos</div>
                    </div>
                    <div class="hero-stat">
                        <div class="hero-stat-value"><?php echo $stats['vendas_hoje']; ?></div>
                        <div class="hero-stat-label">Vendas Hoje</div>
                    </div>
                    <div class="hero-stat">
                        <div class="hero-stat-value"><?php echo $stats['usuarios_ativos']; ?></div>
                        <div class="hero-stat-label">Clientes Ativos</div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Destaques -->
        <section id="destaques">
            <h2 class="section-title">Produtos em Destaque</h2>
            <div class="products-grid">
                <?php foreach ($produtos_destaque as $produto): ?>
                    <div class="product-card">
                        <?php if ($produto['quantidade_estoque'] <= $produto['estoque_minimo']): ?>
                            <div class="product-badge">Últimas Unidades</div>
                        <?php endif; ?>
                        
                        <?php if (!empty($produto['imagem'])): ?>
                            <div class="product-image-container">
                                <img src="<?php echo htmlspecialchars($produto['imagem']); ?>" 
                                     alt="<?php echo htmlspecialchars($produto['nome']); ?>" 
                                     class="product-image">
                            </div>
                        <?php else: ?>
                            <div class="product-placeholder">
                                <i class="fas fa-box"></i>
                            </div>
                        <?php endif; ?>
                        
                        <div class="product-info">
                            <div class="product-category">
                                <i class="fas fa-tag"></i>
                                <?php echo htmlspecialchars($produto['categoria_nome']); ?>
                            </div>
                            <h3 class="product-name"><?php echo htmlspecialchars($produto['nome']); ?></h3>
                            <p class="product-description"><?php echo htmlspecialchars($produto['descricao'] ?? 'Sem descrição'); ?></p>
                            
                            <div class="product-price-container">
                                <div class="product-price">
                                    <?php echo number_format($produto['preco_venda'], 2, ',', '.'); ?> <?php echo $moeda; ?>
                                </div>
                                <?php if (isset($produto['preco_original']) && $produto['preco_original'] > $produto['preco_venda']): ?>
                                    <div class="product-old-price">
                                        <?php echo number_format($produto['preco_original'], 2, ',', '.'); ?> <?php echo $moeda; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="product-stock <?php echo $produto['quantidade_estoque'] == 0 ? 'stock-none' : ($produto['quantidade_estoque'] <= $produto['estoque_minimo'] ? 'stock-low' : 'stock-good'); ?>">
                                <?php if ($produto['quantidade_estoque'] == 0): ?>
                                    <i class="fas fa-times-circle"></i> Esgotado
                                <?php elseif ($produto['quantidade_estoque'] <= $produto['estoque_minimo']): ?>
                                    <i class="fas fa-exclamation-triangle"></i> Apenas <?php echo $produto['quantidade_estoque']; ?> unidades
                                <?php else: ?>
                                    <i class="fas fa-check-circle"></i> Em estoque
                                <?php endif; ?>
                            </div>
                            
                            <div class="product-actions">
                                <button class="btn-add-cart" onclick="adicionarCarrinho(<?php echo $produto['id']; ?>)">
                                    <i class="fas fa-cart-plus"></i> Adicionar
                                </button>
                                <button class="btn-details" onclick="verDetalhes(<?php echo $produto['id']; ?>)">
                                    <i class="fas fa-eye"></i> Detalhes
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <!-- Categorias -->
        <section id="categorias">
            <h2 class="section-title">Nossas Categorias</h2>
            <div class="categories-grid">
                <?php foreach ($categorias as $categoria): ?>
                    <div class="category-card" onclick="filtrarPorCategoria(<?php echo $categoria['id']; ?>)">
                        <div class="category-icon">
                            <i class="fas fa-<?php echo obterIconeCategoria($categoria['nome']); ?>"></i>
                        </div>
                        <h3 class="category-name"><?php echo htmlspecialchars($categoria['nome']); ?></h3>
                        <p><?php echo htmlspecialchars($categoria['descricao'] ?? ''); ?></p>
                        <div class="category-count">
                            <?php echo $categoria['total_produtos']; ?> produtos
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <!-- Produtos (Resultados da Busca/Filtro) -->
        <?php if (!empty($busca) || !empty($categoria_id)): ?>
            <section id="produtos">
                <h2 class="section-title">
                    <?php if (!empty($busca)): ?>
                        <i class="fas fa-search"></i>
                        Resultados para "<?php echo htmlspecialchars($busca); ?>"
                    <?php else: ?>
                        <?php 
                        $categoria_nome = '';
                        foreach ($categorias as $cat) {
                            if ($cat['id'] == $categoria_id) {
                                $categoria_nome = $cat['nome'];
                                break;
                            }
                        }
                        echo '<i class="fas fa-filter"></i> ' . htmlspecialchars($categoria_nome);
                        ?>
                    <?php endif; ?>
                </h2>
                
                <?php if (count($produtos) > 0): ?>
                    <div class="products-grid">
                        <?php foreach ($produtos as $produto): ?>
                            <div class="product-card">
                                <?php if (!empty($produto['imagem'])): ?>
                                    <div class="product-image-container">
                                        <img src="<?php echo htmlspecialchars($produto['imagem']); ?>" 
                                             alt="<?php echo htmlspecialchars($produto['nome']); ?>" 
                                             class="product-image">
                                    </div>
                                <?php else: ?>
                                    <div class="product-placeholder">
                                        <i class="fas fa-box"></i>
                                    </div>
                                <?php endif; ?>
                                
                                <div class="product-info">
                                    <div class="product-category">
                                        <i class="fas fa-tag"></i>
                                        <?php echo htmlspecialchars($produto['categoria_nome']); ?>
                                    </div>
                                    <h3 class="product-name"><?php echo htmlspecialchars($produto['nome']); ?></h3>
                                    <p class="product-description"><?php echo htmlspecialchars($produto['descricao'] ?? 'Sem descrição'); ?></p>
                                    
                                    <div class="product-price-container">
                                        <div class="product-price">
                                            <?php echo number_format($produto['preco_venda'], 2, ',', '.'); ?> <?php echo $moeda; ?>
                                        </div>
                                        <?php if (isset($produto['preco_original']) && $produto['preco_original'] > $produto['preco_venda']): ?>
                                            <div class="product-old-price">
                                                <?php echo number_format($produto['preco_original'], 2, ',', '.'); ?> <?php echo $moeda; ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <div class="product-stock <?php echo $produto['quantidade_estoque'] == 0 ? 'stock-none' : ($produto['quantidade_estoque'] <= $produto['estoque_minimo'] ? 'stock-low' : 'stock-good'); ?>">
                                        <?php if ($produto['quantidade_estoque'] == 0): ?>
                                            <i class="fas fa-times-circle"></i> Esgotado
                                        <?php elseif ($produto['quantidade_estoque'] <= $produto['estoque_minimo']): ?>
                                            <i class="fas fa-exclamation-triangle"></i> Últimas unidades
                                        <?php else: ?>
                                            <i class="fas fa-check-circle"></i> Em estoque
                                        <?php endif; ?>
                                    </div>
                                    
                                    <div class="product-actions">
                                        <button class="btn-add-cart" onclick="adicionarCarrinho(<?php echo $produto['id']; ?>)">
                                            <i class="fas fa-cart-plus"></i> Adicionar
                                        </button>
                                        <button class="btn-details" onclick="verDetalhes(<?php echo $produto['id']; ?>)">
                                            <i class="fas fa-eye"></i> Detalhes
                                        </button>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div style="text-align: center; padding: 60px;">
                        <i class="fas fa-search" style="font-size: 4rem; color: var(--azul-principal); margin-bottom: 25px; opacity: 0.5;"></i>
                        <h3 style="color: var(--azul-escuro); margin-bottom: 15px; font-size: 1.8rem;">Nenhum produto encontrado</h3>
                        <p style="color: var(--text-medium); max-width: 500px; margin: 0 auto 30px; line-height: 1.8;">
                            Tente ajustar os termos da sua busca ou explore outras categorias.
                        </p>
                        <button onclick="window.location.href='index.php'" class="btn btn-primary" style="margin-top: 20px;">
                            <i class="fas fa-undo"></i> Voltar para a página inicial
                        </button>
                    </div>
                <?php endif; ?>
            </section>
        <?php endif; ?>

        <!-- Features -->
        <section id="sobre">
            <h2 class="section-title">Por que escolher a <?php echo htmlspecialchars($nome_mercearia); ?>?</h2>
            <div class="features">
                <div class="feature">
                    <div class="feature-icon">
                        <i class="fas fa-truck-fast"></i>
                    </div>
                    <h3 class="feature-title">Entrega Rápida</h3>
                    <p class="feature-description">Entregamos em toda a cidade em até 24 horas com rastreamento em tempo real</p>
                </div>
                
                <div class="feature">
                    <div class="feature-icon">
                        <i class="fas fa-medal"></i>
                    </div>
                    <h3 class="feature-title">Qualidade Garantida</h3>
                    <p class="feature-description">Produtos frescos e de alta qualidade com certificação de origem</p>
                </div>
                
                <div class="feature">
                    <div class="feature-icon">
                        <i class="fas fa-percent"></i>
                    </div>
                    <h3 class="feature-title">Melhores Preços</h3>
                    <p class="feature-description">Preços competitivos, promoções especiais e programa de fidelidade</p>
                </div>
                
                <div class="feature">
                    <div class="feature-icon">
                        <i class="fas fa-headset"></i>
                    </div>
                    <h3 class="feature-title">Suporte 24/7</h3>
                    <p class="feature-description">Equipe especializada pronta para ajudar você a qualquer momento</p>
                </div>
            </div>
        </section>
    </main>

    <!-- Footer -->
    <footer id="contato">
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <h3><?php echo htmlspecialchars($nome_mercearia); ?></h3>
                    <p><?php echo htmlspecialchars($endereco_mercearia); ?></p>
                    <p>Telefone: <?php echo htmlspecialchars($telefone_mercearia); ?></p>
                    <p>Email: contato<?php echo strtolower(str_replace(' ', '', $nome_mercearia)); ?>@gmail.com</p>
                </div>
                
                <div class="footer-section">
                    <h3>Horário de Funcionamento</h3>
                    <p>Segunda a Sexta: 7h às 20h</p>
                    <p>Sábado: 7h às 18h</p>
                    <p>Domingo: 8h às 12h</p>
                    <p>Delivery: 8h às 22h</p>
                </div>
                
                <div class="footer-section">
                    <h3>Links Rápidos</h3>
                    <p><a href="#destaques">Produtos em Destaque</a></p>
                    <p><a href="#categorias">Nossas Categorias</a></p>
                    <p><a href="registo.php">Cadastre-se</a></p>
                    <p><a href="termos.php">Termos de Uso</a></p>
                    <p><a href="politica.php">Política de Privacidade</a></p>
                </div>
                
                <div class="footer-section">
                    <h3>Redes Sociais</h3>
                    <div class="social-links">
                        <a href="https://www.facebook.com/gimo.dombo" class="social-link" target="_blank">
                            <i class="fab fa-facebook-f"></i>
                        </a>
                        <a href="https://www.instagram.com/gimodombo" class="social-link" target="_blank">
                            <i class="fab fa-instagram"></i>
                        </a>
                        <a href="https://wa.me/258848860487?text=Olá%20Gimo,%20quero%20saber%20mais%20sobre%20teus%20serviços!" 
                           class="social-link" target="_blank">
                            <i class="fab fa-whatsapp"></i>
                        </a>
                        <a href="#" class="social-link">
                            <i class="fab fa-twitter"></i>
                        </a>
                    </div>
                </div>
            </div>
            
            <div class="footer-bottom">
                <p>&copy; 2024 <?php echo htmlspecialchars($nome_mercearia); ?>. Todos os direitos reservados.</p>
                <p style="margin-top: 10px; font-size: 0.8rem;">
                    <i class="fas fa-shield-alt"></i> Site seguro | 
                    <i class="fas fa-lock"></i> Pagamentos criptografados
                </p>
            </div>
        </div>
    </footer>

    <!-- Modal Login -->
    <div id="loginModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title">
                    <i class="fas fa-sign-in-alt"></i>
                    Acessar Sistema
                </h2>
                <span class="close" onclick="fecharModal('loginModal')">&times;</span>
            </div>
            
            <form class="login-form" method="POST" action="login.php" id="loginFormModal">
                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                
                <div class="form-group">
                    <label for="emailOuNome">
                        <i class="fas fa-user"></i>
                        Email ou Usuário
                    </label>
                    <input type="text" id="modalEmail" name="emailOuNome" required 
                           placeholder="seu@email.com" autocomplete="username">
                </div>
                
                <div class="form-group">
                    <label for="modalSenha">
                        <i class="fas fa-lock"></i>
                        Senha
                    </label>
                    <input type="password" id="modalSenha" name="senha" required 
                           autocomplete="current-password" placeholder="Sua senha">
                </div>
                
                <div class="form-group" style="display: flex; justify-content: space-between; align-items: center;">
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <input type="checkbox" id="modalLembrar" name="lembrar">
                        <label for="modalLembrar" style="margin-bottom: 0;">Lembrar-me</label>
                    </div>
                    <a href="forgot-password.php" style="font-size: 0.9rem;">Esqueceu a senha?</a>
                </div>
                
                <button type="submit" name="login">
                    <i class="fas fa-arrow-right-to-bracket"></i>
                    Entrar na Conta
                </button>
                
                <div class="form-links">
                    <p>Não tem uma conta? <a href="registo.php">Cadastre-se agora</a></p>
                </div>
            </form>
        </div>
    </div>

    <div id="notification" class="notification" style="display: none;"></div>

    <script>
    // Sistema avançado de interação
    class StoreSystem {
        constructor() {
            this.cartCount = 0;
            this.notificationQueue = [];
            this.init();
        }

        init() {
            this.loadCart();
            this.setupEventListeners();
            this.setupAnimations();
            this.updateCartDisplay();
        }

        loadCart() {
            const cart = localStorage.getItem('store_cart');
            if (cart) {
                try {
                    const cartData = JSON.parse(cart);
                    this.cartCount = cartData.items ? cartData.items.length : 0;
                } catch (e) {
                    console.error('Erro ao carregar carrinho:', e);
                }
            }
        }

        setupEventListeners() {
            // Busca com Enter
            document.getElementById('searchInput').addEventListener('keypress', (e) => {
                if (e.key === 'Enter') this.buscarProdutos();
            });

            // Login form
            document.getElementById('loginFormModal').addEventListener('submit', (e) => {
                this.handleLoginSubmit(e);
            });

            // Fechar modal com ESC
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') this.fecharTodosModais();
            });

            // Scroll suave para âncoras
            document.querySelectorAll('a[href^="#"]').forEach(anchor => {
                anchor.addEventListener('click', (e) => {
                    e.preventDefault();
                    const target = document.querySelector(anchor.getAttribute('href'));
                    if (target) {
                        target.scrollIntoView({
                            behavior: 'smooth',
                            block: 'start'
                        });
                    }
                });
            });

            // Intersection Observer para animações
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('animate__animated', 'animate__fadeInUp');
                    }
                });
            }, { threshold: 0.1 });

            document.querySelectorAll('.product-card, .category-card, .feature').forEach(el => {
                observer.observe(el);
            });
        }

        setupAnimations() {
            // Adicionar animação aos elementos ao carregar
            document.querySelectorAll('.product-card, .category-card').forEach((card, index) => {
                card.style.animationDelay = `${index * 0.1}s`;
            });
        }

        updateCartDisplay() {
            const cartCountElement = document.getElementById('cart-count');
            if (cartCountElement) {
                cartCountElement.textContent = this.cartCount;
                if (this.cartCount > 0) {
                    cartCountElement.style.display = 'inline-block';
                } else {
                    cartCountElement.style.display = 'none';
                }
            }
        }

        showNotification(message, type = 'success') {
            const notification = document.getElementById('notification');
            notification.className = `notification notification-${type}`;
            notification.innerHTML = `
                <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'exclamation-circle' : 'info-circle'}"></i>
                <span>${message}</span>
            `;
            
            notification.style.display = 'flex';
            setTimeout(() => notification.classList.add('show'), 10);
            
            setTimeout(() => {
                notification.classList.remove('show');
                setTimeout(() => notification.style.display = 'none', 300);
            }, 3000);
        }

        async adicionarCarrinho(produtoId) {
            <?php if (isset($_SESSION['usuario_id'])): ?>
                try {
                    const response = await this.apiRequest('carrinho/adicionar', {
                        produto_id: produtoId,
                        quantidade: 1
                    });
                    
                    if (response.success) {
                        this.cartCount++;
                        this.updateCartDisplay();
                        this.showNotification('Produto adicionado ao carrinho!', 'success');
                    } else {
                        this.showNotification(response.message || 'Erro ao adicionar produto', 'error');
                    }
                } catch (error) {
                    this.showNotification('Erro de conexão', 'error');
                }
            <?php else: ?>
                this.abrirModal('loginModal');
                this.showNotification('Faça login para adicionar produtos ao carrinho', 'warning');
            <?php endif; ?>
        }

        async apiRequest(endpoint, data) {
            // Simulação de API request
            return new Promise((resolve) => {
                setTimeout(() => {
                    resolve({ success: true, message: 'Produto adicionado' });
                }, 500);
            });
        }

        abrirModal(modalId) {
            const modal = document.getElementById(modalId);
            if (modal) {
                modal.style.display = 'block';
                document.body.style.overflow = 'hidden';
            }
        }

        fecharModal(modalId) {
            const modal = document.getElementById(modalId);
            if (modal) {
                modal.style.display = 'none';
                document.body.style.overflow = 'auto';
            }
        }

        fecharTodosModais() {
            document.querySelectorAll('.modal').forEach(modal => {
                modal.style.display = 'none';
            });
            document.body.style.overflow = 'auto';
        }

        buscarProdutos() {
            const termo = document.getElementById('searchInput').value.trim();
            if (termo) {
                window.location.href = `index.php?busca=${encodeURIComponent(termo)}`;
            }
        }

        filtrarPorCategoria(categoriaId) {
            window.location.href = `index.php?categoria=${categoriaId}`;
        }

        verDetalhes(produtoId) {
            window.location.href = `detalhes_produto.php?id=${produtoId}`;
        }

        async handleLoginSubmit(e) {
            e.preventDefault();
            const form = e.target;
            const submitBtn = form.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            
            // Simular loading
            submitBtn.innerHTML = '<div class="loading"></div> Entrando...';
            submitBtn.disabled = true;
            
            try {
                // Simular requisição
                await new Promise(resolve => setTimeout(resolve, 1500));
                
                // Aqui seria a requisição real
                // const formData = new FormData(form);
                // const response = await fetch(form.action, {
                //     method: 'POST',
                //     body: formData
                // });
                
                // Simular sucesso
                this.showNotification('Login realizado com sucesso!', 'success');
                this.fecharModal('loginModal');
                
                // Redirecionar após login (simulação)
                setTimeout(() => {
                    window.location.reload();
                }, 1000);
                
            } catch (error) {
                this.showNotification('Erro no login. Tente novamente.', 'error');
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            }
        }
    }

    // Inicializar sistema quando o DOM estiver pronto
    document.addEventListener('DOMContentLoaded', () => {
        window.storeSystem = new StoreSystem();
    });

    // Funções globais para compatibilidade
    window.abrirModal = (modalId) => window.storeSystem?.abrirModal(modalId);
    window.fecharModal = (modalId) => window.storeSystem?.fecharModal(modalId);
    window.buscarProdutos = () => window.storeSystem?.buscarProdutos();
    window.filtrarPorCategoria = (categoriaId) => window.storeSystem?.filtrarPorCategoria(categoriaId);
    window.adicionarCarrinho = (produtoId) => window.storeSystem?.adicionarCarrinho(produtoId);
    window.verDetalhes = (produtoId) => window.storeSystem?.verDetalhes(produtoId);

    // Fechar modal clicando fora
    window.onclick = function(event) {
        if (event.target.classList.contains('modal')) {
            window.storeSystem?.fecharTodosModais();
        }
    }

    // Atualizar contador do carrinho periodicamente
    setInterval(() => {
        window.storeSystem?.loadCart();
        window.storeSystem?.updateCartDisplay();
    }, 30000);
    </script>
</body>
</html>

<?php
// Função auxiliar para obter ícones baseados no nome da categoria
function obterIconeCategoria($nomeCategoria) {
    $icones = [
        'hortifruti' => 'leaf',
        'padaria' => 'bread-slice',
        'laticínios' => 'cheese',
        'carnes' => 'drumstick-bite',
        'bebidas' => 'wine-bottle',
        'limpeza' => 'broom',
        'mercearia' => 'shopping-basket',
        'congelados' => 'snowflake',
        'higiene' => 'soap',
        'pet' => 'paw',
        'restaurante' => 'utensils',
        'bar' => 'beer',
        'comida' => 'burger',
        'vegetais' => 'carrot',
        'frutas' => 'apple-alt',
        'peixe' => 'fish'
    ];
    
    $nomeLower = strtolower($nomeCategoria);
    foreach ($icones as $palavra => $icone) {
        if (strpos($nomeLower, $palavra) !== false) {
            return $icone;
        }
    }
    
    return 'shopping-basket';
}

// Função auxiliar para ajustar brilho da cor
/*
function adjustBrightness($hex, $percent) {
    $hex = str_replace('#', '', $hex);
    
    if(strlen($hex) == 3) {
        $hex = str_repeat(substr($hex,0,1), 2).str_repeat(substr($hex,1,1), 2).str_repeat(substr($hex,2,1), 2);
    }
    
    $r = hexdec(substr($hex,0,2));
    $g = hexdec(substr($hex,2,2));
    $b = hexdec(substr($hex,4,2));
    
    $r = max(0,min(255,$r + $r * $percent / 100));
    $g = max(0,min(255,$g + $g * $percent / 100));
    $b = max(0,min(255,$b + $b * $percent / 100));
    
    return '#'.str_pad(dechex($r), 2, '0', STR_PAD_LEFT)
               .str_pad(dechex($g), 2, '0', STR_PAD_LEFT)
               .str_pad(dechex($b), 2, '0', STR_PAD_LEFT);
}
*/