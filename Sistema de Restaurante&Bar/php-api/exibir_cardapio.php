<?php
// Configuração da conexão com o banco de dados
include '../PHP/Conexao-e-Acesso-Seguranca/conexao.php';

// Função para buscar itens do cardápio com imagens
function getCardapioDia($mysqli) {
    $stmt = $mysqli->prepare("SELECT *, 
                            CASE 
                                WHEN imagem IS NOT NULL THEN 1 
                                ELSE 0 
                            END AS tem_imagem 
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

function getCardapioBar($mysqli) {
    $stmt = $mysqli->prepare("SELECT *, 
                            CASE 
                                WHEN imagem IS NOT NULL THEN 1 
                                ELSE 0 
                            END AS tem_imagem 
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

function getProdutos($mysqli) {
    $stmt = $mysqli->prepare("SELECT *, 
                            CASE 
                                WHEN foto_principal IS NOT NULL THEN 1 
                                ELSE 0 
                            END AS tem_imagem 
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

        .item-image {
            height: 180px;
            overflow: hidden;
            position: relative;
        }

        .item-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s ease;
        }

        .item:hover .item-image img {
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
        }

        /* Modal para imagem ampliada */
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

        .modal-image {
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
    </style>
</head>
<body>
    <div class="container">
        <header>
            <h1>Cardápio Digital</h1>
            <p class="subtitle">Sabores que encantam, serviços que impressionam</p>
        </header>

        <div class="search-container">
            <i class="fas fa-search search-icon"></i>
            <input type="text" class="search-input" placeholder="Pesquisar no cardápio..." id="searchInput">
        </div>

        <div class="filter-buttons">
            <button class="filter-btn active" data-filter="all">Todos</button>
            <button class="filter-btn" data-filter="destaque">Destaques</button>
            <button class="filter-btn" data-filter="promocao">Promoções</button>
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
                                <?php foreach ($itens as $item): ?>
                                    <div class="item <?= $item['destaque'] ? 'destaque' : '' ?>" 
                                         data-category="<?= htmlspecialchars(strtolower($item['categoria'])) ?>"
                                         data-destaque="<?= $item['destaque'] ? 'true' : 'false' ?>"
                                         data-promocao="<?= (isset($item['preco_promocional']) && $item['preco_promocional'] > 0 ? 'true' : 'false') ?>">
                                        <div class="item-image">
                                            <?php if ($item['tem_imagem']): ?>
                                                <img src="data:image/jpeg;base64,<?= base64_encode($item['imagem']) ?>" 
                                                     alt="<?= htmlspecialchars($item['nome']) ?>"
                                                     onclick="openModal(this)">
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
                                            <div class="item-footer">
                                                <div class="item-prep-time">
                                                    <i class="fas fa-clock"></i>
                                                    <?= $item['tempo_preparo'] ? $item['tempo_preparo'] . ' min' : 'Pronto em breve' ?>
                                                </div>
                                                <div class="item-custo">
                                                    Custo: MZN <?= number_format($item['custo'] ?? 0, 2, ',', '.') ?>
                                                </div>
                                            </div>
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
                                <?php foreach ($itens as $item): ?>
                                    <div class="item <?= $item['destaque'] ? 'destaque' : '' ?>" 
                                         data-category="<?= htmlspecialchars(strtolower($item['categoria'])) ?>"
                                         data-destaque="<?= $item['destaque'] ? 'true' : 'false' ?>"
                                        data-promocao="<?= (isset($item['preco_promocional']) && $item['preco_promocional'] > 0 ? 'true' : 'false') ?>">
                                        <div class="item-image">
                                            <?php if ($item['tem_imagem']): ?>
                                                <img src="data:image/jpeg;base64,<?= base64_encode($item['imagem']) ?>" 
                                                     alt="<?= htmlspecialchars($item['nome']) ?>"
                                                     onclick="openModal(this)">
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
                                                        MZN <?= number_format($item['preco'], 2, ',', '.') ?>
                                                    <?php endif; ?>
                                                </span>
                                            </div>
                                            <p class="item-desc"><?= htmlspecialchars($item['descricao']) ?></p>
                                            <div class="item-footer">
                                                <div class="item-prep-time">
                                                    <i class="fas fa-clock"></i>
                                                    <?= $item['tempo_preparo'] ? $item['tempo_preparo'] . ' min' : 'Pronto em breve' ?>
                                                </div>
                                                <div class="item-custo">
                                                    Custo: MZN <?= number_format($item['custo'] ?? 0, 2, ',', '.') ?>
                                                </div>
                                            </div>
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
                                <?php foreach ($itens as $item): ?>
                                    <div class="item <?= $item['destaque'] ? 'destaque' : '' ?>" 
                                         data-category="<?= htmlspecialchars(strtolower($item['categoria'])) ?>"
                                         data-destaque="<?= $item['destaque'] ? 'true' : 'false' ?>"
                                         data-promocao="<?= (isset($item['preco_promocional']) && $item['preco_promocional'] > 0 ? 'true' : 'false') ?>">
                                        <div class="item-image">
                                            <?php if ($item['tem_imagem'] && !empty($item['foto_principal'])): ?>
                                                <img src="<?= htmlspecialchars($item['foto_principal']) ?>" 
                                                     alt="<?= htmlspecialchars($item['nome_produto']) ?>"
                                                     onclick="openModal(this)">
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
                                            <div class="item-footer">
                                                <div class="item-prep-time">
                                                    <i class="fas fa-box"></i>
                                                    Estoque: <?= $item['quantidade_estoque'] ?>
                                                </div>
                                                <div class="item-custo">
                                                    Custo: MZN <?= number_format($item['preco_compra'], 2, ',', '.') ?>
                                                </div>
                                            </div>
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

    <!-- Modal para imagem ampliada -->
    <div id="imageModal" class="modal">
        <span class="close-modal" onclick="closeModal()">&times;</span>
        <div class="modal-content">
            <img id="modalImage" class="modal-image" src="">
        </div>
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
                        default:
                            item.style.display = 'block';
                    }
                });
            });
        });

        // Modal functionality
        function openModal(img) {
            const modal = document.getElementById('imageModal');
            const modalImg = document.getElementById('modalImage');
            
            modal.style.display = 'flex';
            modalImg.src = img.src;
        }

        function closeModal() {
            document.getElementById('imageModal').style.display = 'none';
        }

        // Close modal when clicking outside the image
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