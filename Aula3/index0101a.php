<?php
// index.php
session_start();
require_once 'db.php';

// Obter configurações da mercearia
$config_result = $mysqli->query("SELECT nome_mercearia, telefone, endereco, moeda, logo_path FROM configuracoes LIMIT 1");
$config = $config_result->fetch_assoc();
$nome_mercearia = $config['nome_mercearia'] ?? 'Mercearia Excelência';
$telefone_mercearia = $config['telefone'] ?? '';
$endereco_mercearia = $config['endereco'] ?? '';
$moeda = $config['moeda'] ?? 'MZN';
$logo_mercearia = $config['logo_path'] ?? '';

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
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $nome_mercearia; ?> - Sua Mercearia de Confiança</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --azul-principal: #1e88e5;
            --azul-escuro: #0d47a1;
            --azul-claro: #bbdefb;
            --branco: #ffffff;
            --cinza-claro: #f5f5f5;
            --cinza-escuro: #424242;
            --verde: #4caf50;
            --vermelho: #f44336;
            --laranja: #ff9800;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background-color: var(--branco);
            color: var(--cinza-escuro);
            line-height: 1.6;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 15px;
        }
        
        /* Header */
        header {
            background: linear-gradient(135deg, var(--azul-principal), var(--azul-escuro));
            color: var(--branco);
            padding: 15px 0;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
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
            gap: 10px;
            font-size: 24px;
            font-weight: bold;
        }
        
        .logo-img {
            width: 50px;
            height: 50px;
            border-radius: 8px;
            object-fit: cover;
        }
        
        .user-actions {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
        }
        
        .btn-primary {
            background: var(--branco);
            color: var(--azul-principal);
        }
        
        .btn-primary:hover {
            background: #f8f9fa;
            transform: translateY(-2px);
        }
        
        .btn-secondary {
            background: transparent;
            color: var(--branco);
            border: 2px solid var(--branco);
        }
        
        .btn-secondary:hover {
            background: rgba(255,255,255,0.1);
        }
        
        /* Navigation */
        nav {
            background: rgba(255,255,255,0.1);
            border-radius: 8px;
            padding: 10px;
        }
        
        .nav-list {
            display: flex;
            list-style: none;
            gap: 20px;
            flex-wrap: wrap;
            justify-content: center;
        }
        
        .nav-item a {
            color: var(--branco);
            text-decoration: none;
            padding: 8px 16px;
            border-radius: 6px;
            transition: background 0.3s ease;
        }
        
        .nav-item a:hover {
            background: rgba(255,255,255,0.2);
        }
        
        /* Search */
        .search-container {
            background: var(--branco);
            border-radius: 50px;
            padding: 5px;
            display: flex;
            margin: 20px 0;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .search-input {
            flex: 1;
            border: none;
            padding: 12px 20px;
            border-radius: 50px;
            font-size: 16px;
            outline: none;
        }
        
        .search-btn {
            background: var(--azul-principal);
            color: var(--branco);
            border: none;
            border-radius: 50px;
            padding: 12px 25px;
            cursor: pointer;
            transition: background 0.3s ease;
        }
        
        .search-btn:hover {
            background: var(--azul-escuro);
        }
        
        /* Hero Section */
        .hero {
            background: linear-gradient(rgba(0,0,0,0.6), rgba(0,0,0,0.6)), url('https://images.unsplash.com/photo-1556909114-f6e7ad7d3136?ixlib=rb-4.0.3&auto=format&fit=crop&w=1200&q=80');
            background-size: cover;
            background-position: center;
            color: var(--branco);
            text-align: center;
            padding: 80px 20px;
            margin: 30px 0;
            border-radius: 15px;
        }
        
        .hero h1 {
            font-size: 2.5rem;
            margin-bottom: 20px;
        }
        
        .hero p {
            font-size: 1.2rem;
            margin-bottom: 30px;
            max-width: 600px;
            margin-left: auto;
            margin-right: auto;
        }
        
        /* Categories */
        .section-title {
            text-align: center;
            margin: 40px 0 30px;
            color: var(--azul-escuro);
            font-size: 2rem;
        }
        
        .categories-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }
        
        .category-card {
            background: var(--branco);
            border-radius: 12px;
            padding: 25px;
            text-align: center;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            transition: transform 0.3s ease;
            cursor: pointer;
            border: 2px solid transparent;
        }
        
        .category-card:hover {
            transform: translateY(-5px);
            border-color: var(--azul-principal);
        }
        
        .category-icon {
            font-size: 3rem;
            color: var(--azul-principal);
            margin-bottom: 15px;
        }
        
        .category-name {
            font-size: 1.3rem;
            font-weight: 600;
            margin-bottom: 10px;
            color: var(--azul-escuro);
        }
        
        .category-count {
            color: var(--cinza-escuro);
            font-size: 0.9rem;
        }
        
        /* Products */
        .products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 25px;
            margin-bottom: 50px;
        }
        
        .product-card {
            background: var(--branco);
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            transition: transform 0.3s ease;
        }
        
        .product-card:hover {
            transform: translateY(-5px);
        }
        
        .product-image {
            width: 100%;
            height: 200px;
            object-fit: cover;
            border-bottom: 2px solid #f1f3f4;
        }
        
        .product-placeholder {
            width: 100%;
            height: 200px;
            background: linear-gradient(45deg, var(--azul-claro), #e3f2fd);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--azul-principal);
            font-size: 3rem;
        }
        
        .product-info {
            padding: 20px;
        }
        
        .product-category {
            font-size: 0.8rem;
            color: var(--azul-principal);
            margin-bottom: 5px;
        }
        
        .product-name {
            font-size: 1.2rem;
            font-weight: 600;
            margin-bottom: 10px;
            color: var(--azul-escuro);
        }
        
        .product-description {
            color: var(--cinza-escuro);
            margin-bottom: 15px;
            font-size: 0.9rem;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        
        .product-price {
            font-size: 1.3rem;
            font-weight: bold;
            color: var(--verde);
            margin-bottom: 15px;
        }
        
        .product-stock {
            font-size: 0.9rem;
            margin-bottom: 15px;
        }
        
        .stock-good {
            color: var(--verde);
        }
        
        .stock-low {
            color: var(--laranja);
        }
        
        .stock-none {
            color: var(--vermelho);
        }
        
        .product-actions {
            display: flex;
            gap: 10px;
        }
        
        .btn-add-cart {
            flex: 1;
            background: var(--azul-principal);
            color: var(--branco);
            border: none;
            padding: 10px;
            border-radius: 6px;
            cursor: pointer;
            transition: background 0.3s ease;
        }
        
        .btn-add-cart:hover {
            background: var(--azul-escuro);
        }
        
        .btn-details {
            background: transparent;
            color: var(--azul-principal);
            border: 2px solid var(--azul-principal);
            padding: 10px;
            border-radius: 6px;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .btn-details:hover {
            background: var(--azul-principal);
            color: var(--branco);
        }
        
        /* Features */
        .features {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 30px;
            margin: 50px 0;
        }
        
        .feature {
            text-align: center;
            padding: 30px;
            background: var(--branco);
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
        }
        
        .feature-icon {
            font-size: 2.5rem;
            color: var(--azul-principal);
            margin-bottom: 20px;
        }
        
        .feature-title {
            font-size: 1.3rem;
            font-weight: 600;
            margin-bottom: 15px;
            color: var(--azul-escuro);
        }
        
        .feature-description {
            color: var(--cinza-escuro);
        }
        
        /* Footer */
        footer {
            background: var(--azul-escuro);
            color: var(--branco);
            padding: 50px 0 20px;
            margin-top: 50px;
        }
        
        .footer-content {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 30px;
            margin-bottom: 30px;
        }
        
        .footer-section h3 {
            font-size: 1.3rem;
            margin-bottom: 20px;
            color: var(--azul-claro);
        }
        
        .footer-section p {
            margin-bottom: 10px;
        }
        
        .footer-section a {
            color: var(--branco);
            text-decoration: none;
        }
        
        .footer-section a:hover {
            text-decoration: underline;
        }
        
        .social-links {
            display: flex;
            gap: 15px;
            margin-top: 15px;
        }
        
        .social-link {
            width: 40px;
            height: 40px;
            background: rgba(255,255,255,0.1);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: background 0.3s ease;
        }
        
        .social-link:hover {
            background: var(--azul-principal);
        }
        
        .footer-bottom {
            text-align: center;
            padding-top: 20px;
            border-top: 1px solid rgba(255,255,255,0.1);
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .header-top {
                flex-direction: column;
                gap: 15px;
            }
            
            .nav-list {
                flex-direction: column;
                gap: 10px;
            }
            
            .hero h1 {
                font-size: 2rem;
            }
            
            .hero p {
                font-size: 1rem;
            }
            
            .section-title {
                font-size: 1.5rem;
            }
            
            .products-grid {
                grid-template-columns: 1fr;
            }
        }
        
        /* Modal */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
        }
        
        .modal-content {
            background-color: var(--branco);
            margin: 5% auto;
            padding: 30px;
            border-radius: 12px;
            width: 90%;
            max-width: 500px;
            max-height: 80vh;
            overflow-y: auto;
        }
        
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f1f3f4;
        }
        
        .modal-title {
            font-size: 1.5rem;
            font-weight: 600;
            color: var(--azul-escuro);
        }
        
        .close {
            color: #6c757d;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
        }
        
        .close:hover {
            color: var(--vermelho);
        }
        
        .login-form .form-group {
            margin-bottom: 20px;
        }
        
        .login-form label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--azul-escuro);
        }
        
        .login-form input {
            width: 100%;
            padding: 12px;
            border: 2px solid #e9ecef;
            border-radius: 6px;
            font-size: 16px;
        }
        
        .login-form button {
            width: 100%;
            padding: 12px;
            background: var(--azul-principal);
            color: var(--branco);
            border: none;
            border-radius: 6px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.3s ease;
        }
        
        .login-form button:hover {
            background: var(--azul-escuro);
        }
        
        .form-links {
            text-align: center;
            margin-top: 20px;
        }
        
        .form-links a {
            color: var(--azul-principal);
            text-decoration: none;
        }
        
        .form-links a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header>
        <div class="container">
            <div class="header-top">
                <div class="logo">
                    <?php if (!empty($logo_mercearia)): ?>
                        <img src="<?php echo $logo_mercearia; ?>" alt="<?php echo $nome_mercearia; ?>" class="logo-img">
                    <?php else: ?>
                        <i class="fas fa-store"></i>
                    <?php endif; ?>
                    <span><?php echo $nome_mercearia; ?></span>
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
                        <a href="registro.php" class="btn btn-secondary">
                            <i class="fas fa-user-plus"></i> Cadastrar
                        </a>
                    <?php endif; ?>
                </div>
            </div>
            
            <nav>
                <ul class="nav-list">
                    <li class="nav-item"><a href="#destaques">Destaques</a></li>
                    <li class="nav-item"><a href="#categorias">Categorias</a></li>
                    <li class="nav-item"><a href="#produtos">Todos os Produtos</a></li>
                    <li class="nav-item"><a href="#sobre">Sobre Nós</a></li>
                    <li class="nav-item"><a href="#contato">Contato</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <!-- Main Content -->
    <main class="container">
        <!-- Hero Section -->
        <section class="hero">
            <h1>Bem-vindo à <?php echo $nome_mercearia; ?></h1>
            <p>Os melhores produtos com os melhores preços. Frescurinho direto para sua casa!</p>
            <div class="search-container">
                <input type="text" class="search-input" placeholder="O que você está procurando?" id="searchInput">
                <button class="search-btn" onclick="buscarProdutos()">
                    <i class="fas fa-search"></i> Buscar
                </button>
            </div>
        </section>

        <!-- Destaques -->
        <section id="destaques">
            <h2 class="section-title">Produtos em Destaque</h2>
            <div class="products-grid">
                <?php foreach ($produtos_destaque as $produto): ?>
                    <div class="product-card">
                        <?php if (!empty($produto['imagem'])): ?>
                            <img src="<?php echo $produto['imagem']; ?>" alt="<?php echo htmlspecialchars($produto['nome']); ?>" class="product-image">
                        <?php else: ?>
                            <div class="product-placeholder">
                                <i class="fas fa-box"></i>
                            </div>
                        <?php endif; ?>
                        
                        <div class="product-info">
                            <div class="product-category"><?php echo htmlspecialchars($produto['categoria_nome']); ?></div>
                            <h3 class="product-name"><?php echo htmlspecialchars($produto['nome']); ?></h3>
                            <p class="product-description"><?php echo htmlspecialchars($produto['descricao'] ?? 'Sem descrição'); ?></p>
                            
                            <div class="product-price">
                                <?php echo number_format($produto['preco_venda'], 2, ',', '.'); ?> <?php echo $moeda; ?>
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
                        <p class="category-count"><?php echo $categoria['total_produtos']; ?> produtos</p>
                        <p class="category-description"><?php echo htmlspecialchars($categoria['descricao'] ?? ''); ?></p>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <!-- Produtos (Resultados da Busca/Filtro) -->
        <?php if (!empty($busca) || !empty($categoria_id)): ?>
            <section id="produtos">
                <h2 class="section-title">
                    <?php if (!empty($busca)): ?>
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
                        echo htmlspecialchars($categoria_nome);
                        ?>
                    <?php endif; ?>
                </h2>
                
                <?php if (count($produtos) > 0): ?>
                    <div class="products-grid">
                        <?php foreach ($produtos as $produto): ?>
                            <div class="product-card">
                                <?php if (!empty($produto['imagem'])): ?>
                                    <img src="<?php echo $produto['imagem']; ?>" alt="<?php echo htmlspecialchars($produto['nome']); ?>" class="product-image">
                                <?php else: ?>
                                    <div class="product-placeholder">
                                        <i class="fas fa-box"></i>
                                    </div>
                                <?php endif; ?>
                                
                                <div class="product-info">
                                    <div class="product-category"><?php echo htmlspecialchars($produto['categoria_nome']); ?></div>
                                    <h3 class="product-name"><?php echo htmlspecialchars($produto['nome']); ?></h3>
                                    <p class="product-description"><?php echo htmlspecialchars($produto['descricao'] ?? 'Sem descrição'); ?></p>
                                    
                                    <div class="product-price">
                                        <?php echo number_format($produto['preco_venda'], 2, ',', '.'); ?> <?php echo $moeda; ?>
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
                    <div style="text-align: center; padding: 40px;">
                        <i class="fas fa-search" style="font-size: 3rem; color: #6c757d; margin-bottom: 20px;"></i>
                        <h3 style="color: var(--azul-escuro); margin-bottom: 10px;">Nenhum produto encontrado</h3>
                        <p style="color: var(--cinza-escuro);">Tente ajustar os termos da sua busca ou explore outras categorias.</p>
                        <button onclick="window.location.href='index.php'" class="btn" style="margin-top: 20px;">
                            <i class="fas fa-undo"></i> Voltar para a página inicial
                        </button>
                    </div>
                <?php endif; ?>
            </section>
        <?php endif; ?>

        <!-- Features -->
        <section id="sobre">
            <h2 class="section-title">Por que escolher a <?php echo $nome_mercearia; ?>?</h2>
            <div class="features">
                <div class="feature">
                    <div class="feature-icon">
                        <i class="fas fa-truck"></i>
                    </div>
                    <h3 class="feature-title">Entrega Rápida</h3>
                    <p class="feature-description">Entregamos em toda a cidade em até 24 horas</p>
                </div>
                
                <div class="feature">
                    <div class="feature-icon">
                        <i class="fas fa-medal"></i>
                    </div>
                    <h3 class="feature-title">Qualidade Garantida</h3>
                    <p class="feature-description">Produtos frescos e de alta qualidade</p>
                </div>
                
                <div class="feature">
                    <div class="feature-icon">
                        <i class="fas fa-percent"></i>
                    </div>
                    <h3 class="feature-title">Melhores Preços</h3>
                    <p class="feature-description">Preços competitivos e promoções especiais</p>
                </div>
                
                <div class="feature">
                    <div class="feature-icon">
                        <i class="fas fa-headset"></i>
                    </div>
                    <h3 class="feature-title">Atendimento</h3>
                    <p class="feature-description">Equipe pronta para ajudar você</p>
                </div>
            </div>
        </section>
    </main>

    <!-- Footer -->
    <footer id="contato">
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <h3><?php echo $nome_mercearia; ?></h3>
                    <p><?php echo $endereco_mercearia; ?></p>
                    <p>Telefone: <?php echo $telefone_mercearia; ?></p>
                    <p>Email: contato@<?php echo strtolower(str_replace(' ', '', $nome_mercearia)); ?>.com</p>
                </div>
                
                <div class="footer-section">
                    <h3>Horário de Funcionamento</h3>
                    <p>Segunda a Sexta: 7h às 20h</p>
                    <p>Sábado: 7h às 18h</p>
                    <p>Domingo: 8h às 12h</p>
                </div>
                
                <div class="footer-section">
                    <h3>Redes Sociais</h3>
                    <div class="social-links">
                        <a href="#" class="social-link"><i class="fab fa-facebook-f"></i></a>
                        <a href="#" class="social-link"><i class="fab fa-instagram"></i></a>
                        <a href="#" class="social-link"><i class="fab fa-whatsapp"></i></a>
                        <a href="#" class="social-link"><i class="fab fa-twitter"></i></a>
                    </div>
                </div>
            </div>
            
            <div class="footer-bottom">
                <p>&copy; 2024 <?php echo $nome_mercearia; ?>. Todos os direitos reservados.</p>
            </div>
        </div>
    </footer>

    <!-- Modal Login -->
    <div id="loginModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title">Entrar na Minha Conta</h2>
                <span class="close" onclick="fecharModal('loginModal')">&times;</span>
            </div>
            
            <form class="login-form" method="POST" action="login.php">
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" required>
                </div>
                
                <div class="form-group">
                    <label for="senha">Senha</label>
                    <input type="password" id="senha" name="senha" required>
                </div>
                
                <button type="submit">Entrar</button>
                
                <div class="form-links">
                    <p>Não tem uma conta? <a href="registro.php">Cadastre-se aqui</a></p>
                    <p><a href="#">Esqueci minha senha</a></p>
                </div>
            </form>
        </div>
    </div>

    <script>
    // Funções JavaScript
    function abrirModal(modalId) {
        document.getElementById(modalId).style.display = 'block';
    }
    
    function fecharModal(modalId) {
        document.getElementById(modalId).style.display = 'none';
    }
    
    function buscarProdutos() {
        const termo = document.getElementById('searchInput').value.trim();
        if (termo) {
            window.location.href = `index.php?busca=${encodeURIComponent(termo)}`;
        }
    }
    
    function filtrarPorCategoria(categoriaId) {
        window.location.href = `index.php?categoria=${categoriaId}`;
    }
    
    function adicionarCarrinho(produtoId) {
        <?php if (isset($_SESSION['usuario_id'])): ?>
            // Lógica para adicionar ao carrinho
            alert('Produto adicionado ao carrinho!');
        <?php else: ?>
            abrirModal('loginModal');
        <?php endif; ?>
    }
    
    function verDetalhes(produtoId) {
        window.location.href = `detalhes_produto.php?id=${produtoId}`;
    }
    
    // Fechar modal clicando fora dele
    window.onclick = function(event) {
        const modals = document.getElementsByClassName('modal');
        for (let modal of modals) {
            if (event.target === modal) {
                modal.style.display = 'none';
            }
        }
    }
    
    // Buscar ao pressionar Enter
    document.getElementById('searchInput').addEventListener('keypress', function(e) {
        if (e.key === 'Enter') {
            buscarProdutos();
        }
    });
    </script>
</body>
</html>


<?php
// Função auxiliar para obter ícones
function obterIconeCategoria($nome) {
    $nome = strtolower($nome);
    switch ($nome) {
        case 'frutas e verduras':
            return 'apple-alt';
        case 'laticínios':
            return 'cheese';
        case 'padaria':
            return 'bread-slice';
        case 'bebidas':
            return 'wine-bottle';
        case 'higiene':
            return 'soap';
        case 'limpeza':
            return 'broom';
        case 'congelados':
            return 'snowflake';
        case 'carnes':
            return 'drumstick-bite';
        default:
            return 'box';
    }
}       
?><!DOCTYPE html>
<html lang="pt-BR"> 
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $nome_mercearia; ?> - Sua Mercearia Online</title>
    <link rel="icon" href="<?php echo $logo_mercearia ?: 'https://via.placeholder.com/50'; ?>" type="image/png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Reset CSS */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f9f9f9;
            color: #333;
            line-height: 1.6;
        }
        
        a {
            text-decoration: none;
            color: inherit;
        }
        
        img {
            max-width: 100%;
            height: auto;
        }
        
        .container {
            width: 90%;
            max-width: 1200px;
            margin: auto;
        }
        
        /* Colors */
        :root {
            --azul-principal: #1976d2;
            --azul-escuro: #004ba0;
            --azul-claro: #63a4ff;
            --verde: #388e3c;
            --laranja: #f57c00;
            --vermelho: #d32f2f;
            --cinza-claro: #f1f3f4;
            --cinza-escuro: #5f6368;
            --branco: #ffffff;
        }
        
        /* Header */
        header {
            background: var(--azul-principal);
            color: var(--branco);
            padding: 20px 0;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .header-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
        }
        
        .logo {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 1.5rem;
            font-weight: bold;  
        }

        .logo-img {
            height: 50px;
            width: 50px;
            object-fit: contain;
            border-radius: 8px;
            background: var(--branco);
            padding: 5px;
        }       
        .user-actions {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
        }   
        .btn {
            background: var(--branco);
            color: var(--azul-principal);
            padding: 10px 15px;
            border-radius: 6px;
            font-weight: 600;
            transition: background 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
        }       
        .btn:hover {
            background: var(--azul-claro);
            color: var(--branco);
        }   
        .btn-primary {
            background: var(--verde);
            color: var(--branco);
        }   
        .btn-primary:hover {
            background: #2e7d32;
        }   
        .btn-secondary {
            background: var(--laranja);
            color: var(--branco);
        }   
        .btn-secondary:hover {
            background: #ef6c00;
        }   
        nav {
            margin-top: 15px;
        }   
        .nav-list {
            list-style: none;
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
        }
        .nav-item a {
            color: var(--branco);
            font-weight: 600;
            padding: 8px 12px;
            border-radius: 6px;
            transition: background 0.3s ease;
        }   
        .nav-item a:hover {
            background: var(--azul-claro);
        }   
        /* Hero Section */
        .hero { 
            background: var(--azul-claro);
            color: var(--branco);
            text-align: center;
            padding: 60px 20px;
            border-radius: 12px;
            margin-bottom: 40px;
        }       
        .hero h1 {
            font-size: 2.5rem;
            margin-bottom: 15px;
        }   
        .hero p {
            font-size: 1.2rem;
            margin-bottom: 30px;
        }   
        .search-container {
            display: flex;
            justify-content: center;
            gap: 10px;
            flex-wrap: wrap;
        }   
        .search-input {
            width: 300px;
            padding: 12px 15px;
            border: none;
            border-radius: 6px;
            font-size: 16px;
        }   
        .search-btn {
            background: var(--verde);
            color: var(--branco);
            border: none;
            padding: 12px 20px;
            border-radius: 6px;
            font-size: 16px;
            cursor: pointer;
            transition: background 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
        }   
        .search-btn:hover {
            background: #2e7d32;
        }   
        /* Section Titles */
        .section-title {
            text-align: center;
            font-size: 2rem;
            margin-bottom: 30px;
            color: var(--azul-escuro);
            position: relative;
        }   
        .section-title::after {
            content: '';
            width: 60px;
            height: 4px;
            background: var(--azul-principal);
            display: block;
            margin: 10px auto 0;
            border-radius: 2px;
        }   
        /* Products Grid */
        .products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 30px;
        }   
        .product-card {
            background: var(--branco);
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            overflow: hidden;
            display: flex;
            flex-direction: column;
            transition: transform 0.3s ease;
        }   
        .product-card:hover {
            transform: translateY(-5px);
        }   
        .product-image {
            width: 100%;
            height: 200px;
            object-fit: cover;
        }   
        .product-placeholder {
            width: 100%;
            height: 200px;
            background: var(--cinza-claro);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--cinza-escuro);
            font-size: 3rem;
        }   
        .product-info {
            padding: 20px;
            flex-grow: 1;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }   
        .product-category {
            font-size: 0.9rem;
            color: var(--cinza-escuro);
            margin-bottom: 5px;
            text-transform: uppercase;
            font-weight: 600;
        }   
        .product-name {
            font-size: 1.2rem;
            font-weight: 700;
            margin-bottom: 10px;
            color: var(--azul-escuro);
        }   
        .product-description {
            flex-grow: 1;
            font-size: 0.95rem;
            color: var(--cinza-escuro);
            margin-bottom: 15px;
        }   
        .product-price {
            font-size: 1.3rem;
            font-weight: 700;
            color: var(--verde);
            margin-bottom: 10px;
        }   
        .product-stock {
            font-size: 0.9rem;
            font-weight: 600;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 6px;
        }   
        .stock-good {
            color: var(--verde);
        }   
        .stock-low {
            color: var(--laranja);
        }   
        .stock-none {
            color: var(--vermelho);
        }   
        .product-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }   
        .btn-add-cart, .btn-details {
            flex: 1;
            padding: 10px;
            border: none;
            border-radius: 6px;
            font-size: 0.95rem;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: background 0.3s ease;
        }   
        .btn-add-cart {
            background: var(--azul-principal);
            color: var(--branco);
        }   
        .btn-add-cart:hover {
            background: var(--azul-escuro);
        }   
        .btn-details {
            background: var(--cinza-claro);
            color: var(--cinza-escuro);
        }   
        .btn-details:hover {
            background: var(--cinza-escuro);
            color: var(--branco);
        }   
        /* Categories Grid */
        .categories-grid {  
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 30px;
            margin-bottom: 40px;
        }       
        .category-card {
            background: var(--branco);
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            text-align: center;
            padding: 20px;
            cursor: pointer;
            transition: transform 0.3s ease;
        }   
        .category-card:hover {
            transform: translateY(-5px);
        }   
        .category-icon {
            font-size: 3rem;
            color: var(--azul-principal);
            margin-bottom: 15px;
        }   
        .category-name {
            font-size: 1.2rem;
            font-weight: 700;
            margin-bottom: 10px;
            color: var(--azul-escuro);
        }   
        .category-count {
            font-size: 0.95rem;
            color: var(--cinza-escuro);
            margin-bottom: 10px;
            font-weight: 600;
        }   
        .category-description {
            font-size: 0.9rem;
            color: var(--cinza-escuro);
        }   
        /* Features Section */
        .features {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 30px;
            margin-bottom: 40px;
        }   
        .feature {
            background: var(--branco);
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            text-align: center;
            padding: 30px 20px;
        }   
        .feature-icon {
            font-size: 3rem;
            color: var(--azul-principal);
            margin-bottom: 15px;
        }   
        .feature-title {
            font-size: 1.2rem;
            font-weight: 700;
            margin-bottom: 10px;
            color: var(--azul-escuro);
        }       
        .feature-description {
            font-size: 0.95rem;
            color: var(--cinza-escuro);
        }   
        /* Footer */
        footer {    
            background: var(--azul-escuro);
            color: var(--branco);
            padding: 40px 0 20px;
            margin-top: 40px;
        }   
        .footer-content {
            display: flex;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 30px;
            margin-bottom: 20px;
        }       
        .footer-section {
            flex: 1;
            min-width: 250px;
        }   
        .footer-section h3 {
            font-size: 1.2rem;
            margin-bottom: 15px;
            color: var(--branco);
        }   
        .footer-section p {
            font-size: 0.95rem;
            margin-bottom: 8px;
            color: var(--cinza-claro);
        }   
        .social-links {
            display: flex;
            gap: 15px;
        }   
        .social-link {
            font-size: 1.5rem;
            color: var(--cinza-claro);
            transition: color 0.3s ease;
        }   
        .social-link:hover {
            color: var(--branco);
        }   
        .footer-bottom {
            text-align: center;
            font-size: 0.9rem;
            color: var(--cinza-claro);
            border-top: 1px solid rgba(255, 255, 255, 0.2);
            padding-top: 15px;
        }       
        /* Modal Styles */
        .modal {    
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            overflow: auto;
            background-color: rgba(0,0,0,0.5);
            padding-top: 60px;
        }   
        .modal-content {
            background: var(--branco);
            margin: 5% auto;
            padding: 20px;
            border-radius: 12px;
            width: 90%;
            max-width: 400px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
            position: relative;
        }   
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }   
        .modal-title {
            font-size: 1.5rem;
            color: var(--azul-escuro);
        }   
        .close {
            color: var(--cinza-escuro);
            font-size: 1.5rem;
            font-weight: bold;
            cursor: pointer;
        }   
        .close:hover {
            color: var(--vermelho);
        }   
        .login-form .form-group {
            margin-bottom: 15px;
        }   
        .login-form label {
            display: block;
            margin-bottom: 5px;
            font-weight: 600;
            color: var(--azul-escuro);
        }   
        .login-form input {
            width: 100%;
            padding: 10px;
            border: 1px solid var(--cinza-claro);
            border-radius: 6px;
            font-size: 1rem;
        }       
        .login-form button {
            width: 100%;
            background: var(--verde);
            color: var(--branco);
            border: none;
            padding: 12px;
            border-radius: 6px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.3s ease;
        }   
        .login-form button:hover {
            background: #2e7d32;
        }   
        .form-links {
            text-align: center;
            margin-top: 15px;
        }   
        .form-links p {
            font-size: 0.9rem;
            color: var(--cinza-escuro);
            margin-bottom: 8px;
        }   
        .form-links a {
            color: var(--azul-principal);
            font-weight: 600;
        }   
        .form-links a:hover {
            text-decoration: underline;
        }   
        @media (max-width: 768px) {
            .header-top {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }
            .nav-list {
                justify-content: center;
            }
            .footer-content {
                flex-direction: column;
                align-items: center;
                text-align: center;
            }
        }   
    </style>
</head> 
<body>
    <header>
        <div class="container">
            <div class="header-top  
">
                <div class="logo">
                    <?php if (!empty($logo_mercearia)): ?>
                        <img src="<?php echo $logo_mercearia; ?>" alt="<?php echo $nome_mercearia; ?>" class="logo-img">
                    <?php else: ?>
                        <i class="fas fa-store fa-2x"></i>
                    <?php endif; ?>
                    <span><?php echo $nome_mercearia; ?></span>
                </div>
                
                <div class="user-actions">
                    <?php if (isset($_SESSION['usuario_id'])): ?>
                        <button class="btn btn-primary" onclick="window.location.href='carrinho.php'">
                            <i class="fas fa-shopping-cart"></i> Carrinho (<?php echo isset($_SESSION['carrinho']) ? count($_SESSION['carrinho']) : 0; ?>)
                        </button>
                        <button class="btn btn-secondary" onclick="window.location.href='logout.php'">
                            <i class="fas fa-sign-out-alt"></i> Sair
                        </button>
                    <?php else: ?>
                        <button class="btn btn-primary" onclick="abrirModal('loginModal')">
                            <i class="fas fa-sign-in-alt"></i> Entrar
                        </button>
                        <button class="btn btn-secondary" onclick="window.location.href='registro.php'">
                            <i class="fas fa-user-plus"></i> Registrar
                        </button>
                    <?php endif; ?>
                </div>      
            </div>
            <nav>
                <ul class="nav-list">
                    <li class="nav-item"><a href="#home">Início</a></li>
                    <li class="nav-item"><a href="#produtos">Produtos</a></li>
                    <li class="nav-item"><a href="#categorias">Categorias</a></li>
                    <li class="nav-item"><a href="#sobre">Sobre Nós</a></li>
                    <li class="nav-item"><a href="#contato">Contato</a></li>
                </ul>       
            </nav>
        </div>  

    </header>   

    <main class="container">
        <!-- Hero Section -->
        <section class="hero" id="home">
            <h1>Bem-vindo à <?php echo $nome_mercearia; ?>!</h1>
            <p>Sua mercearia online com entrega rápida e produtos frescos.</p>
            <div class="search-container">
                <input type="text" id="searchInput" class="search-input" placeholder="Buscar produtos...">
                <button class="search-btn" onclick="buscarProdutos()">
                    <i class="fas fa-search"></i> Buscar
                </button>
            </div>
        </section>

        <!-- Produtos em Destaque -->
        <section id="produtos">
            <h2 class="section-title">Produtos em Destaque</h2>
            <div class="products-grid">
                <?php foreach ($produtos as $produto): ?>
                    <div class="product-card">
                        <?php if (!empty($produto['imagem'])): ?>
                            <img src="<?php echo $produto['imagem']; ?>" alt="<?php echo htmlspecialchars($produto['nome']); ?>" class="product-image">
                        <?php else: ?>
                            <div class="product-placeholder">
                                <i class="fas fa-box"></i>
                            </div>
                        <?php endif; ?>
                        <div class="product-info">
                            <div class="product-category"><?php echo htmlspecialchars($produto['categoria_nome']); ?></div>
                            <h3 class="product-name"><?php echo htmlspecialchars($produto['nome']); ?></h3>
                            <p class="product-description"><?php echo htmlspecialchars($produto['descricao'] ?? 'Sem descrição'); ?></p>
                            
                            <div class="product-price">
                                <?php echo number_format($produto['preco_venda'], 2, ',', '.'); ?> <?php echo $moeda; ?>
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
        </section>
        <!-- Categories -->
        <section id="categorias">
            <h2 class="section-title">Categorias</h2>
            <div class="categories-grid">
                <?php foreach ($categorias as $categoria): ?>
                    <div class="category-card" onclick="filtrarPorCategoria(<?php echo $categoria['id']; ?>)">
                        <div class="category-icon">
                            <i class="fas fa-<?php echo obterIconeCategoria($categoria['nome']); ?>"></i>
                        </div>
                        <h3 class="category-name"><?php echo htmlspecialchars($categoria['nome']); ?></h3>
                        <div class="category-count"><?php echo $categoria['produto_count']; ?> produtos</div>
                        <p class="category-description"><?php echo htmlspecialchars($categoria['descricao'] ?? ''); ?></p>
                    </div>
                <?php endforeach; ?>    
            </div>
        </section>  
        <!-- Search Results -->
        <?php if (isset($_GET['busca']) || isset($_GET['categoria']))   : ?>
            <section id="resultados-busca">
                <h2 class="section-title">Resultados da Busca</h2>
                <?php if (!empty($produtos_busca)): ?>
                    <div class="products-grid">
                        <?php foreach ($produtos_busca as $produto): ?>
                            <div class="product-card">
                                <?php if (!empty($produto['imagem'])): ?>
                                    <img src="<?php echo $produto['imagem']; ?>" alt="<?php echo htmlspecialchars($produto['nome']); ?>" class="product-image">
                                <?php else: ?>
                                    <div class="product-placeholder">
                                        <i class="fas fa-box"></i>
                                    </div>      
                                <?php endif; ?>
                                <div class="product-info">  
                                    <div class="product-category"><?php echo htmlspecialchars($produto['categoria_nome']); ?></div>
                                    <h3 class="product-name"><?php echo htmlspecialchars($produto['nome']); ?></h3>
                                    <p class="product-description"><?php echo htmlspecialchars($produto['descricao'] ?? 'Sem descrição'); ?></p>
                                    
                                    <div class="product-price">
                                        <?php echo number_format($produto['preco_venda'], 2, ',', '.'); ?> <?php echo $moeda; ?>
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
                    <p>Nenhum produto encontrado para sua busca.</p>    
                <?php endif; ?>
            </section>  
        <?php endif; ?>
        <!-- Features Section -->   
        <section class="features">
            <div class="feature">
                <div class="feature-icon">
                    <i class="fas fa-shipping-fast"></i>
                </div>
                <h3 class="feature-title">Entrega Rápida</h3>
                <p class="feature-description">Produtos entregues em até 2 horas</p>
            </div>
            <div class="feature">
                <div class="feature-icon">
                    <i class="fas fa-leaf"></i>
                </div>
                <h3 class="feature-title">Produtos Frescos</h3>
                <p class="feature-description">Garantia de qualidade e frescor</p>
            </div>
            <div class="feature">   
                <div class="feature-icon">
                    <i class="fas fa-lock"></i>
                </div>
                <h3 class="feature-title">Pagamento Seguro</h3>
                <p class="feature-description">Transações protegidas e confiáveis</p>       
            </div>
            <div class="feature"></div>
                <div class="feature-icon">
                    <i class="fas fa-headset"></i>
                </div>
                <h3 class="feature-title">Suporte 24/7</h3>
                <p class="feature-description">Estamos aqui para ajudar você a qualquer hora</p>
            </div>
        </section>  
        <!-- About Section -->
        <section id="sobre"></section>
            <h2 class="section-title">Sobre Nós</h2>
            <p>Na <?php echo $nome_mercearia; ?>, nossa missão é oferecer a melhor experiência de compra online, com uma ampla variedade de produtos frescos e de qualidade. Fundada em 2020, temos crescido rapidamente graças à confiança dos nossos clientes e ao compromisso com a excelência.</p>
            <p>Nossa equipe é dedicada a garantir que cada pedido seja tratado com cuidado e entregue no prazo. Valorizamos a sustentabilidade e trabalhamos com fornecedores locais para apoiar a comunidade e reduzir nosso impacto ambiental.</p>
            <p>Agradecemos por escolher a <?php echo $nome_mercearia; ?> como sua mercearia online de confiança. Estamos ansiosos para servi-lo!</p>
        </section>  
        <!-- Contact Section -->
        <section id="contato">
            <h2 class="section-title">Contato</h2>
            <p>Tem alguma dúvida ou precisa de ajuda? Entre em contato conosco!</p>
            <p><strong>Email:</strong> suporte@<?php echo strtolower(str_replace(' ', '', $nome_mercearia)); ?>.com</p>
            <p><strong>Telefone:</strong> (11) 1234-5678</p>
            <p><strong>Endereço:</strong> Rua Exemplo, 123 - Cidade, Estado</p> 
            <p><strong>Horário de Atendimento:</strong> Segunda a Sexta, 8h - 18h</p>
        </section>
    </main>
    <footer>
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <h3>Sobre <?php echo $nome_mercearia; ?></h3>
                    <p>Oferecendo produtos frescos e entrega rápida desde 2020.</p>
                </div>
                <div class="footer-section">
                    <h3>Contato</h3>
                    <p>Email: suporte@<?php echo strtolower(str_replace(' ', '', $nome_mercearia)); ?>.com</p>
                    <p>Telefone: (11) 1234-5678</p>
                    <p>Endereço: Rua Exemplo, 123 - Cidade, Estado</p>
                </div>
                <div class="footer-section">
                    <h3>Siga-nos</h3>
                    <div class="social-links">
                        <a href="#" class="social-link"><i class="fab fa-facebook-f"></i></a>
                        <a href="#" class="social-link"><i class="fab fa-twitter"></i></a>
                        <a href="#" class="social-link"><i class="fab fa-instagram"></i></a>
                        <a href="#" class="social-link"><i class="fab fa-linkedin-in"></i></a>
                    </div>
                </div>
            </div>
            <div class="footer-bottom">
                &copy; <?php echo date('Y'); ?> <?php echo $nome_mercearia; ?>. Todos os direitos reservados.
            </div>
        </div>      
    </footer>   
    <!-- Login Modal -->
    <div id="loginModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title">Entrar</h2>
                <span class="close" onclick="fecharModal('loginModal')">&times;</span>
            </div>
            <form action="login.php" method="POST" class="login-form">
                <div class="form-group">
                    <label for="email">Email:</label>
                    <input type="email" id="email" name="email" required>   
                </div>
                <div class="form-group">
                    <label for="senha">Senha:</label>
                    <input type="password" id="senha" name="senha" required>    
                </div>
                <button type="submit">Entrar</button>   
                <div class="form-links">
                    <p>Não tem uma conta? <a href="registro.php">Registrar</a></p>
                    <p><a href="esqueci_senha.php">Esqueci minha senha</a></p>      
                </div>
            </form> 
        </div>  
    </div>      
                    
    <script>
        // Função para abrir o modal
        function abrirModal(id) {
            document.getElementById(id).style.display = 'block';
        }
        
        // Função para fechar o modal
        function fecharModal(id) {
            document.getElementById(id).style.display = 'none';
        }
        
        // Fechar o modal ao clicar fora do conteúdo
        window.onclick = function(event) {
            const modal = document.getElementById('loginModal');
            if (event.target == modal) {
                fecharModal('loginModal');
            }
        }
        
        // Função para buscar produtos
        function buscarProdutos() {
            const query = document.getElementById('searchInput').value;
            if (query.trim() !== '') {
                window.location.href = `index.php?busca=${encodeURIComponent(query)}`;
            }
        }
        
        // Função para adicionar produto ao carrinho
        function adicionarCarrinho(produtoId) {
            fetch(`adicionar_carrinho.php?id=${produtoId}`, { method: 'POST' })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Produto adicionado ao carrinho!');
                        location.reload();
                    } else {
                        alert('Erro ao adicionar produto ao carrinho.');
                    }
                })
                .catch(error => console.error('Erro:', error));
        }
        
        // Função para ver detalhes do produto
        function verDetalhes(produtoId) {
            window.location.href = `produto.php?id=${produtoId}`;
        }
        
        // Função para filtrar produtos por categoria
        function filtrarPorCategoria(categoriaId) {
            window.location.href = `index.php?categoria=${categoriaId}`;
        }   
    </script>
</body>
</html><?php
session_start();
require 'config.php';
require 'funcoes.php';  
// Verifica se o usuário está logado
$usuario_logado = isset($_SESSION['usuario_id']);   
// Obtém informações da mercearia
$nome_mercearia = "Mercearia Online";   
$logo_mercearia = "imagens/logo.png"; // Caminho para o logo da mercearia
$moeda = "R$"; // Moeda local
// Conexão com o banco de dados
try {
    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8", $db_user, $db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Erro na conexão com o banco de dados: " . $e->getMessage());
}   
// Obtém produtos em destaque
$stmt = $pdo->prepare("SELECT p.*, c.nome AS categoria_nome FROM produtos p LEFT JOIN categorias c ON p.categoria_id = c.id ORDER BY p.id DESC LIMIT 8");
$stmt->execute();   
$produtos = $stmt->fetchAll(PDO::FETCH_ASSOC);   
// Obtém categorias 
$stmt = $pdo->prepare("SELECT c.*, COUNT(p.id) AS produto_count FROM categorias c LEFT JOIN produtos p ON p.categoria_id = c.id GROUP BY c.id");
$stmt->execute();   
$categorias = $stmt->fetchAll(PDO::FETCH_ASSOC);   
// Processa busca por produtos
$produtos_busca = [];   
if (isset($_GET['busca']) && !empty(trim($_GET['busca']))) {
    $termo_busca = '%' . trim($_GET['busca']) . '%';
    $stmt = $pdo->prepare("SELECT p.*, c.nome AS categoria_nome FROM produtos p LEFT JOIN categorias c ON p.categoria_id = c.id WHERE p.nome LIKE :termo OR p.descricao LIKE :termo ORDER BY p.id DESC");
    $stmt->bindParam(':termo', $termo_busca);
    $stmt->execute();   
    $produtos_busca = $stmt->fetchAll(PDO::FETCH_ASSOC);   
} elseif (isset($_GET['categoria']) && is_numeric($_GET['categoria'])) {
    $categoria_id = (int)$_GET['categoria'];
    $stmt = $pdo->prepare("SELECT p.*, c.nome AS categoria_nome FROM produtos p LEFT JOIN categorias c ON p.categoria_id = c.id WHERE p.categoria_id = :categoria_id ORDER BY p.id DESC");
    $stmt->bindParam(':categoria_id', $categoria_id);
    $stmt->execute();   
    $produtos_busca = $stmt->fetchAll(PDO::FETCH_ASSOC);   
}   
// Função para obter ícone baseado na categoria
function obterIconeCategoria($categoria_nome) {
    $icones = [
        'Frutas' => 'apple-alt',
        'Verduras' => 'carrot',
        'Laticínios' => 'cheese',
        'Carnes' => 'drumstick-bite',
        'Bebidas' => 'wine-glass-alt',
        'Doces' => 'candy-cane',
        'Higiene' => 'soap',
        'Limpeza' => 'broom',
        // Adicione mais categorias e ícones conforme necessário
    ];   
    return $icones[$categoria_nome] ?? 'box'; // Ícone padrão
}       
?>