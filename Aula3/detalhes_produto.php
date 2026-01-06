<?php
// detalhes_produto.php - Página de detalhes do produto
session_start();
require_once 'db.php';

// Verificar se o ID do produto foi passado
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: index.php");
    exit();
}

$produto_id = intval($_GET['id']);

// Obter configurações da mercearia
$config_result = $mysqli->query("SELECT nome_mercearia, telefone, endereco, moeda, logo_path FROM configuracoes LIMIT 1");
$config = $config_result->fetch_assoc();
$nome_mercearia = $config['nome_mercearia'] ?? 'Mercearia Excelência';
$telefone_mercearia = $config['telefone'] ?? '';
$endereco_mercearia = $config['endereco'] ?? '';
$moeda = $config['moeda'] ?? 'MZN';
$logo_mercearia = $config['logo_path'] ?? '';

// Obter detalhes do produto
$sql = "SELECT p.*, c.nome as categoria_nome, f.nome as fornecedor_nome
        FROM produtos p
        LEFT JOIN categorias c ON p.categoria_id = c.id
        LEFT JOIN fornecedores f ON p.fornecedor_id = f.id
        WHERE p.id = ? AND p.ativo = 1";
$stmt = $mysqli->prepare($sql);
$stmt->bind_param("i", $produto_id);
$stmt->execute();
$produto = $stmt->get_result()->fetch_assoc();

// Verificar se o produto existe
if (!$produto) {
    header("Location: index.php");
    exit();
}

// Obter histórico de preços
$sql_historico = "SELECT * FROM historico_precos 
                  WHERE produto_id = ? 
                  ORDER BY data_registro DESC 
                  LIMIT 10";
$stmt_historico = $mysqli->prepare($sql_historico);
$stmt_historico->bind_param("i", $produto_id);
$stmt_historico->execute();
$historico_precos = $stmt_historico->get_result()->fetch_all(MYSQLI_ASSOC);

// Obter produtos relacionados (mesma categoria)
$sql_relacionados = "SELECT p.*, c.nome as categoria_nome
                    FROM produtos p
                    LEFT JOIN categorias c ON p.categoria_id = c.id
                    WHERE p.categoria_id = ? AND p.id != ? AND p.ativo = 1
                    ORDER BY RAND()
                    LIMIT 4";
$stmt_relacionados = $mysqli->prepare($sql_relacionados);
$stmt_relacionados->bind_param("ii", $produto['categoria_id'], $produto_id);
$stmt_relacionados->execute();
$produtos_relacionados = $stmt_relacionados->get_result()->fetch_all(MYSQLI_ASSOC);

// Obter promoções ativas para este produto
$sql_promocoes = "SELECT * FROM promocoes 
                 WHERE produto_id = ? AND ativo = 1 
                 AND data_inicio <= CURDATE() AND data_fim >= CURDATE()";
$stmt_promocoes = $mysqli->prepare($sql_promocoes);
$stmt_promocoes->bind_param("i", $produto_id);
$stmt_promocoes->execute();
$promocoes = $stmt_promocoes->get_result()->fetch_all(MYSQLI_ASSOC);

// Verificar se há promoção ativa
$preco_promocional = null;
if (count($promocoes) > 0) {
    $promocao = $promocoes[0];
    if ($promocao['tipo_promocao'] === 'desconto') {
        $preco_promocional = $produto['preco_venda'] - ($produto['preco_venda'] * $promocao['desconto'] / 100);
    }
}

// Registrar visualização do produto (para analytics)
if (!isset($_SESSION['produtos_vistos'])) {
    $_SESSION['produtos_vistos'] = [];
}

if (!in_array($produto_id, $_SESSION['produtos_vistos'])) {
    $_SESSION['produtos_vistos'][] = $produto_id;
    
    // Registrar no banco (opcional)
    $sql_view = "UPDATE produtos SET visualizacoes = visualizacoes + 1 WHERE id = ?";
    $stmt_view = $mysqli->prepare($sql_view);
    $stmt_view->bind_param("i", $produto_id);
    $stmt_view->execute();
}

// Processar adição ao carrinho
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['adicionar_carrinho'])) {
    if (!isset($_SESSION['usuario_id'])) {
        header("Location: login.php?redirect=detalhes_produto.php?id=" . $produto_id);
        exit();
    }
    
    $quantidade = intval($_POST['quantidade']);
    
    if ($quantidade > 0 && $quantidade <= $produto['quantidade_estoque']) {
        // Inicializar carrinho se não existir
        if (!isset($_SESSION['carrinho'])) {
            $_SESSION['carrinho'] = [];
        }
        
        // Verificar se o produto já está no carrinho
        $produto_encontrado = false;
        foreach ($_SESSION['carrinho'] as &$item) {
            if ($item['produto_id'] == $produto_id) {
                $item['quantidade'] += $quantidade;
                $produto_encontrado = true;
                break;
            }
        }
        
        // Se não encontrou, adicionar novo item
        if (!$produto_encontrado) {
            $_SESSION['carrinho'][] = [
                'produto_id' => $produto_id,
                'quantidade' => $quantidade,
                'preco_unitario' => $preco_promocional ?? $produto['preco_venda'],
                'nome' => $produto['nome'],
                'imagem' => $produto['imagem']
            ];
        }
        
        $_SESSION['success_message'] = "Produto adicionado ao carrinho com sucesso!";
    } else {
        $error = "Quantidade inválida ou estoque insuficiente.";
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($produto['nome']); ?> - <?php echo $nome_mercearia; ?></title>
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
            --roxo: #9c27b0;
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
        
        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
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
        
        .btn-success {
            background: var(--verde);
            color: var(--branco);
        }
        
        .btn-success:hover {
            background: #388e3c;
        }
        
        .btn-large {
            padding: 15px 30px;
            font-size: 16px;
        }
        
        /* Breadcrumb */
        .breadcrumb {
            padding: 15px 0;
            margin-bottom: 20px;
            font-size: 14px;
            color: #666;
        }
        
        .breadcrumb a {
            color: var(--azul-principal);
            text-decoration: none;
        }
        
        .breadcrumb a:hover {
            text-decoration: underline;
        }
        
        /* Product Detail */
        .product-detail {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 40px;
            margin: 30px 0;
        }
        
        .product-gallery {
            position: relative;
        }
        
        .product-image {
            width: 100%;
            height: 400px;
            object-fit: contain;
            border-radius: 12px;
            background: var(--cinza-claro);
            padding: 20px;
        }
        
        .product-placeholder {
            width: 100%;
            height: 400px;
            background: linear-gradient(45deg, var(--azul-claro), #e3f2fd);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--azul-principal);
            font-size: 4rem;
        }
        
        .product-badge {
            position: absolute;
            top: 15px;
            left: 15px;
            padding: 8px 15px;
            border-radius: 20px;
            font-weight: bold;
            font-size: 14px;
        }
        
        .badge-promocao {
            background: var(--vermelho);
            color: white;
        }
        
        .badge-novo {
            background: var(--verde);
            color: white;
        }
        
        .product-info {
            padding: 20px 0;
        }
        
        .product-category {
            color: var(--azul-principal);
            font-size: 14px;
            margin-bottom: 10px;
            display: block;
        }
        
        .product-title {
            font-size: 2rem;
            font-weight: bold;
            color: var(--azul-escuro);
            margin-bottom: 15px;
        }
        
        .product-description {
            color: var(--cinza-escuro);
            margin-bottom: 25px;
            line-height: 1.8;
        }
        
        .product-price-container {
            margin-bottom: 25px;
        }
        
        .product-price {
            font-size: 2.5rem;
            font-weight: bold;
            color: var(--verde);
            margin-bottom: 5px;
        }
        
        .product-price-old {
            font-size: 1.5rem;
            color: #999;
            text-decoration: line-through;
            margin-right: 15px;
        }
        
        .product-discount {
            background: var(--vermelho);
            color: white;
            padding: 5px 10px;
            border-radius: 15px;
            font-size: 14px;
            font-weight: bold;
        }
        
        .product-stock {
            margin-bottom: 25px;
        }
        
        .stock-good {
            color: var(--verde);
            font-weight: bold;
        }
        
        .stock-low {
            color: var(--laranja);
            font-weight: bold;
        }
        
        .stock-none {
            color: var(--vermelho);
            font-weight: bold;
        }
        
        .product-meta {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
            margin-bottom: 25px;
        }
        
        .meta-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px;
            background: var(--cinza-claro);
            border-radius: 8px;
        }
        
        .meta-icon {
            color: var(--azul-principal);
            font-size: 18px;
        }
        
        .product-actions {
            margin-bottom: 30px;
        }
        
        .quantity-selector {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 20px;
        }
        
        .quantity-btn {
            width: 40px;
            height: 40px;
            border: 2px solid var(--azul-principal);
            background: white;
            border-radius: 8px;
            font-size: 18px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .quantity-input {
            width: 60px;
            height: 40px;
            border: 2px solid #ddd;
            border-radius: 8px;
            text-align: center;
            font-size: 16px;
            font-weight: bold;
        }
        
        .action-buttons {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
        }
        
        /* Product Tabs */
        .product-tabs {
            margin: 50px 0;
        }
        
        .tabs-header {
            display: flex;
            border-bottom: 2px solid var(--cinza-claro);
            margin-bottom: 30px;
        }
        
        .tab-btn {
            padding: 15px 25px;
            background: none;
            border: none;
            cursor: pointer;
            font-weight: 600;
            color: var(--cinza-escuro);
            border-bottom: 3px solid transparent;
            transition: all 0.3s ease;
        }
        
        .tab-btn.active {
            color: var(--azul-principal);
            border-bottom-color: var(--azul-principal);
        }
        
        .tab-content {
            display: none;
        }
        
        .tab-content.active {
            display: block;
        }
        
        .specs-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .specs-table tr {
            border-bottom: 1px solid var(--cinza-claro);
        }
        
        .specs-table td {
            padding: 15px;
        }
        
        .specs-table td:first-child {
            font-weight: 600;
            color: var(--azul-escuro);
            width: 30%;
        }
        
        /* Related Products */
        .related-products {
            margin: 50px 0;
        }
        
        .section-title {
            font-size: 1.8rem;
            color: var(--azul-escuro);
            margin-bottom: 30px;
            text-align: center;
        }
        
        .products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 25px;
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
        
        .product-card-image {
            width: 100%;
            height: 200px;
            object-fit: cover;
            border-bottom: 2px solid #f1f3f4;
        }
        
        .product-card-placeholder {
            width: 100%;
            height: 200px;
            background: linear-gradient(45deg, var(--azul-claro), #e3f2fd);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--azul-principal);
            font-size: 2rem;
        }
        
        .product-card-info {
            padding: 20px;
        }
        
        .product-card-category {
            font-size: 0.8rem;
            color: var(--azul-principal);
            margin-bottom: 5px;
        }
        
        .product-card-name {
            font-size: 1.1rem;
            font-weight: 600;
            margin-bottom: 10px;
            color: var(--azul-escuro);
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        
        .product-card-price {
            font-size: 1.3rem;
            font-weight: bold;
            color: var(--verde);
            margin-bottom: 15px;
        }
        
        .product-card-actions {
            display: flex;
            gap: 10px;
        }
        
        .btn-sm {
            padding: 8px 15px;
            font-size: 14px;
        }
        
        /* Alertas */
        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        
        .alert-success {
            background: #e8f5e9;
            color: #2e7d32;
            border: 1px solid #a5d6a7;
        }
        
        .alert-danger {
            background: #ffebee;
            color: #c62828;
            border: 1px solid #ef9a9a;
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
        
        /* Responsivo */
        @media (max-width: 968px) {
            .product-detail {
                grid-template-columns: 1fr;
                gap: 30px;
            }
            
            .product-image, .product-placeholder {
                height: 300px;
            }
        }
        
        @media (max-width: 768px) {
            .header-content {
                flex-direction: column;
                gap: 15px;
            }
            
            .product-meta {
                grid-template-columns: 1fr;
            }
            
            .action-buttons {
                flex-direction: column;
            }
            
            .btn {
                width: 100%;
                justify-content: center;
            }
            
            .tabs-header {
                flex-wrap: wrap;
            }
            
            .tab-btn {
                flex: 1;
                min-width: 120px;
                text-align: center;
            }
        }
        
        @media (max-width: 480px) {
            .product-title {
                font-size: 1.5rem;
            }
            
            .product-price {
                font-size: 2rem;
            }
            
            .products-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header>
        <div class="container">
            <div class="header-content">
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
                        <a href="carrinho.php" class="btn btn-secondary">
                            <i class="fas fa-shopping-cart"></i> Carrinho
                            <?php if (isset($_SESSION['carrinho']) && count($_SESSION['carrinho']) > 0): ?>
                                <span style="background: var(--vermelho); color: white; border-radius: 50%; width: 20px; height: 20px; display: inline-flex; align-items: center; justify-content: center; font-size: 12px;">
                                    <?php echo count($_SESSION['carrinho']); ?>
                                </span>
                            <?php endif; ?>
                        </a>
                        <a href="logout.php" class="btn btn-secondary">
                            <i class="fas fa-sign-out-alt"></i> Sair
                        </a>
                    <?php else: ?>
                        <a href="login.php" class="btn btn-primary">
                            <i class="fas fa-sign-in-alt"></i> Entrar
                        </a>
                        <a href="registro.php" class="btn btn-secondary">
                            <i class="fas fa-user-plus"></i> Cadastrar
                        </a>
                        <a href="carrinho.php" class="btn btn-secondary">
                            <i class="fas fa-shopping-cart"></i> Carrinho
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="container">
        <!-- Breadcrumb -->
        <div class="breadcrumb">
            <a href="index.php">Home</a> > 
            <a href="index.php?categoria=<?php echo $produto['categoria_id']; ?>"><?php echo htmlspecialchars($produto['categoria_nome']); ?></a> > 
            <span><?php echo htmlspecialchars($produto['nome']); ?></span>
        </div>

        <!-- Mensagens de feedback -->
        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="alert alert-success">
                <?php echo $_SESSION['success_message']; unset($_SESSION['success_message']); ?>
            </div>
        <?php endif; ?>
        
        <?php if (isset($error)): ?>
            <div class="alert alert-danger">
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <!-- Product Detail -->
        <div class="product-detail">
            <div class="product-gallery">
                <?php if (!empty($produto['imagem'])): ?>
                    <img src="<?php echo $produto['imagem']; ?>" alt="<?php echo htmlspecialchars($produto['nome']); ?>" class="product-image">
                <?php else: ?>
                    <div class="product-placeholder">
                        <i class="fas fa-box"></i>
                    </div>
                <?php endif; ?>
                
                <?php if ($preco_promocional): ?>
                    <span class="product-badge badge-promocao">PROMOÇÃO</span>
                <?php elseif (strtotime($produto['data_cadastro']) > strtotime('-30 days')): ?>
                    <span class="product-badge badge-novo">NOVO</span>
                <?php endif; ?>
            </div>
            
            <div class="product-info">
                <a href="index.php?categoria=<?php echo $produto['categoria_id']; ?>" class="product-category">
                    <?php echo htmlspecialchars($produto['categoria_nome']); ?>
                </a>
                
                <h1 class="product-title"><?php echo htmlspecialchars($produto['nome']); ?></h1>
                
                <p class="product-description">
                    <?php echo nl2br(htmlspecialchars($produto['descricao'] ?? 'Sem descrição disponível.')); ?>
                </p>
                
                <div class="product-price-container">
                    <?php if ($preco_promocional): ?>
                        <div>
                            <span class="product-price-old">
                                <?php echo number_format($produto['preco_venda'], 2, ',', '.'); ?> <?php echo $moeda; ?>
                            </span>
                            <span class="product-discount">
                                -<?php echo $promocao['desconto']; ?>%
                            </span>
                        </div>
                        <div class="product-price">
                            <?php echo number_format($preco_promocional, 2, ',', '.'); ?> <?php echo $moeda; ?>
                        </div>
                        <?php if (!empty($promocao['data_fim'])): ?>
                            <p style="color: var(--vermelho); font-weight: 600; margin-top: 5px;">
                                <i class="fas fa-clock"></i> Promoção válida até <?php echo date('d/m/Y', strtotime($promocao['data_fim'])); ?>
                            </p>
                        <?php endif; ?>
                    <?php else: ?>
                        <div class="product-price">
                            <?php echo number_format($produto['preco_venda'], 2, ',', '.'); ?> <?php echo $moeda; ?>
                        </div>
                    <?php endif; ?>
                </div>
                
                <div class="product-stock">
                    <?php if ($produto['quantidade_estoque'] == 0): ?>
                        <p class="stock-none">
                            <i class="fas fa-times-circle"></i> Produto esgotado
                        </p>
                    <?php elseif ($produto['quantidade_estoque'] <= $produto['estoque_minimo']): ?>
                        <p class="stock-low">
                            <i class="fas fa-exclamation-triangle"></i> Últimas unidades disponíveis
                        </p>
                    <?php else: ?>
                        <p class="stock-good">
                            <i class="fas fa-check-circle"></i> Em estoque
                        </p>
                    <?php endif; ?>
                    <p>Quantidade disponível: <strong><?php echo $produto['quantidade_estoque']; ?> <?php echo $produto['unidade_medida']; ?></strong></p>
                </div>
                
                <div class="product-meta">
                    <div class="meta-item">
                        <i class="fas fa-truck meta-icon"></i>
                        <span>Entrega em 24h</span>
                    </div>
                    <div class="meta-item">
                        <i class="fas fa-shield-alt meta-icon"></i>
                        <span>Garantia de qualidade</span>
                    </div>
                    <div class="meta-item">
                        <i class="fas fa-undo meta-icon"></i>
                        <span>Devolução em 7 dias</span>
                    </div>
                    <div class="meta-item">
                        <i class="fas fa-credit-card meta-icon"></i>
                        <span>Parcele em até 3x</span>
                    </div>
                </div>
                
                <div class="product-actions">
                    <form method="POST">
                        <div class="quantity-selector">
                            <label for="quantidade">Quantidade:</label>
                            <div style="display: flex; align-items: center; gap: 10px;">
                                <button type="button" class="quantity-btn" onclick="decrementQuantity()">-</button>
                                <input type="number" id="quantidade" name="quantidade" class="quantity-input" value="1" min="1" max="<?php echo $produto['quantidade_estoque']; ?>">
                                <button type="button" class="quantity-btn" onclick="incrementQuantity()">+</button>
                            </div>
                        </div>
                        
                        <div class="action-buttons">
                            <?php if ($produto['quantidade_estoque'] > 0): ?>
                                <button type="submit" name="adicionar_carrinho" class="btn btn-success btn-large">
                                    <i class="fas fa-cart-plus"></i> Adicionar ao Carrinho
                                </button>
                            <?php else: ?>
                                <button type="button" class="btn btn-secondary btn-large" disabled>
                                    <i class="fas fa-bell"></i> Avise-me quando chegar
                                </button>
                            <?php endif; ?>
                            
                            <button type="button" class="btn btn-secondary">
                                <i class="fas fa-heart"></i> Favoritar
                            </button>
                            
                            <button type="button" class="btn btn-secondary" onclick="window.history.back()">
                                <i class="fas fa-arrow-left"></i> Voltar
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Product Tabs -->
        <div class="product-tabs">
            <div class="tabs-header">
                <button class="tab-btn active" onclick="openTab('tab-especificacoes')">Especificações</button>
                <button class="tab-btn" onclick="openTab('tab-detalhes')">Detalhes</button>
                <button class="tab-btn" onclick="openTab('tab-historico')">Histórico de Preços</button>
                <?php if (!empty($produto['fornecedor_nome'])): ?>
                    <button class="tab-btn" onclick="openTab('tab-fornecedor')">Fornecedor</button>
                <?php endif; ?>
            </div>
            
            <div id="tab-especificacoes" class="tab-content active">
                <table class="specs-table">
                    <tr>
                        <td>Categoria</td>
                        <td><?php echo htmlspecialchars($produto['categoria_nome']); ?></td>
                    </tr>
                    <tr>
                        <td>Código de Barras</td>
                        <td><?php echo htmlspecialchars($produto['codigo_barras'] ?? 'Não informado'); ?></td>
                    </tr>
                    <tr>
                        <td>Unidade de Medida</td>
                        <td><?php echo htmlspecialchars($produto['unidade_medida']); ?></td>
                    </tr>
                    <tr>
                        <td>Quantidade por Embalagem</td>
                        <td><?php echo $produto['quantidade_por_embalagem'] ?? 1; ?></td>
                    </tr>
                    <tr>
                        <td>Estoque Mínimo</td>
                        <td><?php echo $produto['estoque_minimo']; ?> <?php echo $produto['unidade_medida']; ?></td>
                    </tr>
                    <?php if (!empty($produto['data_validade'])): ?>
                    <tr>
                        <td>Data de Validade</td>
                        <td><?php echo date('d/m/Y', strtotime($produto['data_validade'])); ?></td>
                    </tr>
                    <?php endif; ?>
                    <?php if (!empty($produto['serie_produto'])): ?>
                    <tr>
                        <td>Série do Produto</td>
                        <td><?php echo htmlspecialchars($produto['serie_produto']); ?></td>
                    </tr>
                    <?php endif; ?>
                </table>
            </div>
            
            <div id="tab-detalhes" class="tab-content">
                <h3>Informações Adicionais</h3>
                <p><?php echo nl2br(htmlspecialchars($produto['observacoes'] ?? 'Nenhuma informação adicional disponível.')); ?></p>
                
                <?php if (!empty($produto['data_cadastro'])): ?>
                    <p style="margin-top: 20px; color: #666; font-size: 14px;">
                        <i class="fas fa-calendar-alt"></i> 
                        Produto cadastrado em: <?php echo date('d/m/Y', strtotime($produto['data_cadastro'])); ?>
                    </p>
                <?php endif; ?>
            </div>
            
            <div id="tab-historico" class="tab-content">
                <?php if (count($historico_precos) > 0): ?>
                    <table class="specs-table">
                        <tr>
                            <th>Data</th>
                            <th>Preço de Compra</th>
                            <th>Preço de Venda</th>
                            <th>Variação</th>
                        </tr>
                        <?php foreach ($historico_precos as $historico): ?>
                            <tr>
                                <td><?php echo date('d/m/Y H:i', strtotime($historico['data_registro'])); ?></td>
                                <td><?php echo number_format($historico['preco_compra'], 2, ',', '.'); ?> <?php echo $moeda; ?></td>
                                <td><?php echo number_format($historico['preco_venda'], 2, ',', '.'); ?> <?php echo $moeda; ?></td>
                                <td>
                                    <?php 
                                    $variacao = 0;
                                    if (isset($previous_price)) {
                                        $variacao = (($historico['preco_venda'] - $previous_price) / $previous_price) * 100;
                                        echo ($variacao > 0 ? '+' : '') . number_format($variacao, 2, ',', '.') . '%';
                                    } else {
                                        echo 'N/A';
                                    }
                                    $previous_price = $historico['preco_venda'];
                                    ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </table>
                <?php else: ?>
                    <p>Nenhum histórico de preços disponível.</p>
                <?php endif; ?>
            </div>
            
            <?php if (!empty($produto['fornecedor_nome'])): ?>
            <div id="tab-fornecedor" class="tab-content">
                <h3>Informações do Fornecedor</h3>
                <table class="specs-table">
                    <tr>
                        <td>Nome</td>
                        <td><?php echo htmlspecialchars($produto['fornecedor_nome']); ?></td>
                    </tr>
                    <tr>
                        <td>Fornecedor desde</td>
                        <td><?php echo date('d/m/Y', strtotime($produto['data_cadastro'])); ?></td>
                    </tr>
                </table>
                <p style="margin-top: 20px;">
                    <a href="admin_fornecedores.php?acao=editar&id=<?php echo $produto['fornecedor_id']; ?>" class="btn btn-primary">
                        <i class="fas fa-info-circle"></i> Ver detalhes do fornecedor
                    </a>
                </p>
            </div>
            <?php endif; ?>
        </div>

        <!-- Related Products -->
        <?php if (count($produtos_relacionados) > 0): ?>
        <div class="related-products">
            <h2 class="section-title">Produtos Relacionados</h2>
            <div class="products-grid">
                <?php foreach ($produtos_relacionados as $relacionado): ?>
                    <div class="product-card">
                        <?php if (!empty($relacionado['imagem'])): ?>
                            <img src="<?php echo $relacionado['imagem']; ?>" alt="<?php echo htmlspecialchars($relacionado['nome']); ?>" class="product-card-image">
                        <?php else: ?>
                            <div class="product-card-placeholder">
                                <i class="fas fa-box"></i>
                            </div>
                        <?php endif; ?>
                        
                        <div class="product-card-info">
                            <div class="product-card-category"><?php echo htmlspecialchars($relacionado['categoria_nome']); ?></div>
                            <h3 class="product-card-name"><?php echo htmlspecialchars($relacionado['nome']); ?></h3>
                            <div class="product-card-price">
                                <?php echo number_format($relacionado['preco_venda'], 2, ',', '.'); ?> <?php echo $moeda; ?>
                            </div>
                            <div class="product-card-actions">
                                <a href="detalhes_produto.php?id=<?php echo $relacionado['id']; ?>" class="btn btn-primary btn-sm">
                                    <i class="fas fa-eye"></i> Ver Detalhes
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
    </main>

    <!-- Footer -->
    <footer>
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

    <script>
    // Funções para as abas
    function openTab(tabId) {
        // Esconder todos os conteúdos de abas
        document.querySelectorAll('.tab-content').forEach(tab => {
            tab.classList.remove('active');
        });
        
        // Desativar todos os botões de abas
        document.querySelectorAll('.tab-btn').forEach(btn => {
            btn.classList.remove('active');
        });
        
        // Ativar a aba selecionada
        document.getElementById(tabId).classList.add('active');
        event.currentTarget.classList.add('active');
    }
    
    // Funções para o seletor de quantidade
    function incrementQuantity() {
        const input = document.getElementById('quantidade');
        const max = parseInt(input.getAttribute('max'));
        let value = parseInt(input.value);
        
        if (value < max) {
            input.value = value + 1;
        }
    }
    
    function decrementQuantity() {
        const input = document.getElementById('quantidade');
        let value = parseInt(input.value);
        
        if (value > 1) {
            input.value = value - 1;
        }
    }
    
    // Validar quantidade ao mudar o input
    document.getElementById('quantidade').addEventListener('change', function() {
        const max = parseInt(this.getAttribute('max'));
        let value = parseInt(this.value);
        
        if (isNaN(value) || value < 1) {
            this.value = 1;
        } else if (value > max) {
            this.value = max;
        }
    });
    
    // Inicializar tooltips (se necessário)
    document.addEventListener('DOMContentLoaded', function() {
        // Pode adicionar inicializações de tooltips aqui se usar alguma biblioteca
    });
    </script>
</body>
</html>