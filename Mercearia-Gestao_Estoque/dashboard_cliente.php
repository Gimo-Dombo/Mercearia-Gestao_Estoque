<?php
session_start();
require 'db.php';
require 'auth.php';

// Verificar se o usuário é cliente
/*
if ($_SESSION['nivel_acesso'] !== 'cliente') {
    header("Location: acesso_negado.php");
    exit();
}
*/

// Configurações
date_default_timezone_set('Africa/Maputo');

// Obter dados do cliente
$cliente_id = $_SESSION['usuario_id'];
$cliente = $mysqli->query("SELECT * FROM usuarios WHERE id = $cliente_id")->fetch_assoc();

// Filtros e busca
$categoria_id = isset($_GET['categoria']) ? intval($_GET['categoria']) : '';
$busca = isset($_GET['busca']) ? $mysqli->real_escape_string($_GET['busca']) : '';
$ordenar = isset($_GET['ordenar']) ? $mysqli->real_escape_string($_GET['ordenar']) : 'nome';

// Obter categorias
$categorias = $mysqli->query("SELECT * FROM categorias WHERE ativo = 1")->fetch_all(MYSQLI_ASSOC);

// Construir query de produtos
$query_produtos = "
    SELECT p.*, c.nome as categoria_nome,
           pr.desconto_percentual, pr.data_inicio, pr.data_fim
    FROM produtos p
    LEFT JOIN categorias c ON p.categoria_id = c.id
    LEFT JOIN promocoes pr ON p.promocao_id = pr.id AND pr.ativo = 1 
           AND CURDATE() BETWEEN pr.data_inicio AND pr.data_fim
    WHERE p.ativo = 1 AND p.quantidade_estoque > 0
";

if ($categoria_id) {
    $query_produtos .= " AND p.categoria_id = $categoria_id";
}
if ($busca) {
    $query_produtos .= " AND (p.nome LIKE '%$busca%' OR p.descricao LIKE '%$busca%')";
}

// Ordenação
switch ($ordenar) {
    case 'preco_asc':
        $query_produtos .= " ORDER BY p.preco ASC";
        break;
    case 'preco_desc':
        $query_produtos .= " ORDER BY p.preco DESC";
        break;
    case 'novos':
        $query_produtos .= " ORDER BY p.data_cadastro DESC";
        break;
    case 'populares':
        $query_produtos .= " ORDER BY p.vendas_count DESC";
        break;
    default:
        $query_produtos .= " ORDER BY p.nome ASC";
}

$produtos_result = $mysqli->query($query_produtos);
if (!$produtos_result) {
    die("Erro na query: " . $mysqli->error);
}
$produtos = $produtos_result->fetch_all(MYSQLI_ASSOC);

// Produtos em promoção
$produtos_promocao_result = $mysqli->query("
    SELECT p.*, pr.desconto_percentual
    FROM produtos p
    JOIN promocoes pr ON p.promocao_id = pr.id
    WHERE p.ativo = 1 AND pr.ativo = 1 
    AND CURDATE() BETWEEN pr.data_inicio AND pr.data_fim
    LIMIT 6
");

if ($produtos_promocao_result) {
    $produtos_promocao = $produtos_promocao_result->fetch_all(MYSQLI_ASSOC);
} else {
    $produtos_promocao = [];
}

// INICIALIZAR CARRINHO CORRETAMENTE
if (!isset($_SESSION['carrinho']) || !is_array($_SESSION['carrinho'])) {
    $_SESSION['carrinho'] = [];
}

// LIMPAR CARRINHO COM ESTRUTURA INVÁLIDA
$carrinho_limpo = [];
foreach ($_SESSION['carrinho'] as $id => $item) {
    // Verificar se o item tem a estrutura correta
    if (is_array($item) && 
        isset($item['nome']) && 
        isset($item['preco']) && 
        isset($item['quantidade']) &&
        is_numeric($item['preco']) && 
        is_numeric($item['quantidade'])) {
        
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
$carrinho = $_SESSION['carrinho'];

// Processar adição ao carrinho
if (isset($_POST['adicionar_carrinho'])) {
    $produto_id = intval($_POST['produto_id']);
    $quantidade = intval($_POST['quantidade']);
    
    // Verificar se o produto existe e tem estoque
    $produto = $mysqli->query("SELECT * FROM produtos WHERE id = $produto_id AND ativo = 1")->fetch_assoc();
    
    if ($produto && $quantidade > 0 && $quantidade <= $produto['quantidade_estoque']) {
        // Calcular preço com desconto se houver promoção
        $preco_final = floatval($produto['preco'] ?? 0);
        $desconto_percentual = 0;
        
        if (isset($produto['desconto_percentual']) && $produto['desconto_percentual']) {
            $desconto_percentual = floatval($produto['desconto_percentual']);
            $preco_final = $preco_final * (1 - $desconto_percentual/100);
        }
        
        if (isset($carrinho[$produto_id])) {
            $carrinho[$produto_id]['quantidade'] += $quantidade;
        } else {
            $carrinho[$produto_id] = [
                'nome' => $produto['nome'] ?? 'Produto',
                'preco' => $preco_final,
                'preco_original' => floatval($produto['preco'] ?? 0),
                'imagem' => $produto['imagem'] ?? 'images/produto-sem-imagem.jpg',
                'quantidade' => $quantidade,
                'desconto' => $desconto_percentual
            ];
        }
        
        $_SESSION['carrinho'] = $carrinho;
        
        // Redirecionar para evitar reenvio do formulário
        header("Location: dashboard_cliente.php?sucesso=1&categoria=$categoria_id&busca=" . urlencode($busca) . "&ordenar=$ordenar");
        exit();
    } else {
        $erro = "Erro ao adicionar produto ao carrinho. Verifique se o produto está disponível.";
    }
}

// Processar remoção do carrinho
if (isset($_GET['remover_carrinho'])) {
    $produto_id = intval($_GET['remover_carrinho']);
    if (isset($carrinho[$produto_id])) {
        unset($carrinho[$produto_id]);
        $_SESSION['carrinho'] = $carrinho;
        header("Location: dashboard_cliente.php");
        exit();
    }
}

// Calcular total do carrinho CORRETAMENTE
$total_carrinho = 0;
$quantidade_total = 0;

foreach ($carrinho as $id => $item) {
    $preco = floatval($item['preco'] ?? 0);
    $quantidade = intval($item['quantidade'] ?? 0);
    $total_carrinho += $preco * $quantidade;
    $quantidade_total += $quantidade;
}

// Mostrar mensagem de sucesso após redirecionamento
if (isset($_GET['sucesso'])) {
    $sucesso = "Produto adicionado ao carrinho!";
}
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Produtos - Sistema Mercearia</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/dashboard_cliente.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <?php include 'includes/header_cliente.php'; ?>

    <div class="container">
        <!-- Banner Promocional -->
        <div class="promo-banner">
            <div class="banner-content">
                <h2>Ofertas Especiais</h2>
                <p>Descontos incríveis em produtos selecionados</p>
                <a href="#promocoes" class="btn btn-primary">Ver Promoções</a>
            </div>
        </div>

        <!-- Barra de Pesquisa e Filtros -->
        <div class="search-filters">
            <form method="GET" class="filter-form">
                <div class="search-box">
                    <input type="text" name="busca" value="<?= htmlspecialchars($busca) ?>" 
                           placeholder="Pesquisar produtos...">
                    <button type="submit"><i class="fas fa-search"></i></button>
                </div>
                
                <div class="filter-controls">
                    <select name="categoria" onchange="this.form.submit()">
                        <option value="">Todas as Categorias</option>
                        <?php foreach ($categorias as $categoria): ?>
                        <option value="<?= $categoria['id'] ?>" <?= $categoria_id == $categoria['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($categoria['nome']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                    
                    <select name="ordenar" onchange="this.form.submit()">
                        <option value="nome" <?= $ordenar == 'nome' ? 'selected' : '' ?>>Ordenar por Nome</option>
                        <option value="preco_asc" <?= $ordenar == 'preco_asc' ? 'selected' : '' ?>>Preço: Menor para Maior</option>
                        <option value="preco_desc" <?= $ordenar == 'preco_desc' ? 'selected' : '' ?>>Preço: Maior para Menor</option>
                        <option value="novos" <?= $ordenar == 'novos' ? 'selected' : '' ?>>Mais Recentes</option>
                        <option value="populares" <?= $ordenar == 'populares' ? 'selected' : '' ?>>Mais Populares</option>
                    </select>
                </div>
            </form>
        </div>

        <?php if (isset($sucesso)): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i> <?= $sucesso ?>
        </div>
        <?php endif; ?>

        <?php if (isset($erro)): ?>
        <div class="alert alert-danger">
            <i class="fas fa-exclamation-circle"></i> <?= $erro ?>
        </div>
        <?php endif; ?>

        <!-- Seção de Promoções -->
        <?php if (!empty($produtos_promocao)): ?>
        <section id="promocoes" class="products-section">
            <div class="section-header">
                <h2><i class="fas fa-fire"></i> Produtos em Promoção</h2>
                <div class="section-actions">
                    <button class="btn-nav prev-promo"><i class="fas fa-chevron-left"></i></button>
                    <button class="btn-nav next-promo"><i class="fas fa-chevron-right"></i></button>
                </div>
            </div>
            <div class="products-grid promo-slider">
                <?php foreach ($produtos_promocao as $produto): 
                    $preco_final = floatval($produto['preco'] ?? 0);
                    if (isset($produto['desconto_percentual']) && $produto['desconto_percentual']) {
                        $preco_final = $preco_final * (1 - floatval($produto['desconto_percentual'])/100);
                    }
                ?>
                <div class="product-card promo">
                    <div class="product-badge">-<?= $produto['desconto_percentual'] ?? 0 ?>%</div>
                    <div class="product-image">
                        <img src="<?= $produto['imagem'] ?? 'images/produto-sem-imagem.jpg' ?>" 
                             alt="<?= htmlspecialchars($produto['nome'] ?? 'Produto') ?>"
                             onerror="this.src='images/produto-sem-imagem.jpg'">
                        <div class="product-overlay">
                            <button class="btn-quick-view" onclick="verDetalhes(<?= $produto['id'] ?? 0 ?>)">
                                <i class="fas fa-eye"></i> Ver Detalhes
                            </button>
                        </div>
                    </div>
                    <div class="product-info">
                        <h3 class="product-name"><?= htmlspecialchars($produto['nome'] ?? 'Produto') ?></h3>
                        <p class="product-description"><?= htmlspecialchars(substr($produto['descricao'] ?? '', 0, 100)) ?>...</p>
                        <div class="product-pricing">
                            <span class="product-price-old"><?= number_format($produto['preco'] ?? 0, 2, ',', '.') ?> MZN</span>
                            <span class="product-price-new">
                                <?= number_format($preco_final, 2, ',', '.') ?> MZN
                            </span>
                        </div>
                        <form method="POST" class="add-to-cart-form">
                            <input type="hidden" name="produto_id" value="<?= $produto['id'] ?? 0 ?>">
                            <div class="quantity-controls">
                                <button type="button" class="btn-quantity minus">-</button>
                                <input type="number" name="quantidade" value="1" min="1" max="<?= $produto['quantidade_estoque'] ?? 0 ?>">
                                <button type="button" class="btn-quantity plus">+</button>
                            </div>
                            <button type="submit" name="adicionar_carrinho" class="btn btn-primary btn-add-cart">
                                <i class="fas fa-shopping-cart"></i> Adicionar
                            </button>
                        </form>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>

        <!-- Todos os Produtos -->
        <section class="products-section">
            <div class="section-header">
                <h2><i class="fas fa-boxes"></i> Todos os Produtos</h2>
                <span class="product-count"><?= count($produtos) ?> produtos encontrados</span>
            </div>
            
            <?php if (empty($produtos)): ?>
            <div class="empty-state">
                <i class="fas fa-search"></i>
                <h3>Nenhum produto encontrado</h3>
                <p>Tente ajustar os filtros de pesquisa</p>
            </div>
            <?php else: ?>
            <div class="products-grid">
                <?php foreach ($produtos as $produto): 
                    $preco_final = floatval($produto['preco'] ?? 0);
                    $tem_desconto = false;
                    if (isset($produto['desconto_percentual']) && $produto['desconto_percentual']) {
                        $preco_final = $preco_final * (1 - floatval($produto['desconto_percentual'])/100);
                        $tem_desconto = true;
                    }
                ?>
                <div class="product-card">
                    <?php if ($tem_desconto): ?>
                    <div class="product-badge">-<?= $produto['desconto_percentual'] ?? 0 ?>%</div>
                    <?php endif; ?>
                    
                    <div class="product-image">
                        <img src="<?= $produto['imagem'] ?? 'images/produto-sem-imagem.jpg' ?>" 
                             alt="<?= htmlspecialchars($produto['nome'] ?? 'Produto') ?>"
                             onerror="this.src='images/produto-sem-imagem.jpg'">
                        <div class="product-overlay">
                            <button class="btn-quick-view" onclick="verDetalhes(<?= $produto['id'] ?? 0 ?>)">
                                <i class="fas fa-eye"></i> Ver Detalhes
                            </button>
                        </div>
                    </div>
                    
                    <div class="product-info">
                        <span class="product-category"><?= $produto['categoria_nome'] ?? 'Categoria' ?></span>
                        <h3 class="product-name"><?= htmlspecialchars($produto['nome'] ?? 'Produto') ?></h3>
                        <p class="product-description"><?= htmlspecialchars(substr($produto['descricao'] ?? '', 0, 100)) ?>...</p>
                        
                        <div class="product-pricing">
                            <?php if ($tem_desconto): ?>
                            <span class="product-price-old"><?= number_format($produto['preco'] ?? 0, 2, ',', '.') ?> MZN</span>
                            <span class="product-price-new">
                                <?= number_format($preco_final, 2, ',', '.') ?> MZN
                            </span>
                            <?php else: ?>
                            <span class="product-price"><?= number_format($produto['preco'] ?? 0, 2, ',', '.') ?> MZN</span>
                            <?php endif; ?>
                        </div>
                        
                        <div class="product-stock">
                            <?php if (($produto['quantidade_estoque'] ?? 0) > 10): ?>
                            <span class="stock-available"><i class="fas fa-check"></i> Em stock</span>
                            <?php elseif (($produto['quantidade_estoque'] ?? 0) > 0): ?>
                            <span class="stock-low"><i class="fas fa-exclamation-triangle"></i> Últimas unidades</span>
                            <?php else: ?>
                            <span class="stock-out"><i class="fas fa-times"></i> Esgotado</span>
                            <?php endif; ?>
                        </div>
                        
                        <form method="POST" class="add-to-cart-form">
                            <input type="hidden" name="produto_id" value="<?= $produto['id'] ?? 0 ?>">
                            <div class="quantity-controls">
                                <button type="button" class="btn-quantity minus">-</button>
                                <input type="number" name="quantidade" value="1" min="1" 
                                       max="<?= $produto['quantidade_estoque'] ?? 0 ?>" 
                                       <?= ($produto['quantidade_estoque'] ?? 0) == 0 ? 'disabled' : '' ?>>
                                <button type="button" class="btn-quantity plus">+</button>
                            </div>
                            <button type="submit" name="adicionar_carrinho" 
                                    class="btn btn-primary btn-add-cart"
                                    <?= ($produto['quantidade_estoque'] ?? 0) == 0 ? 'disabled' : '' ?>>
                                <i class="fas fa-shopping-cart"></i> 
                                <?= ($produto['quantidade_estoque'] ?? 0) == 0 ? 'Esgotado' : 'Adicionar' ?>
                            </button>
                        </form>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </section>
    </div>

    <!-- Modal de Detalhes do Produto -->
    <div id="productModal" class="modal">
        <div class="modal-content">
            <span class="close">&times;</span>
            <div id="productModalContent">
                <!-- Conteúdo será carregado via AJAX -->
            </div>
        </div>
    </div>

    <!-- Carrinho Flutuante -->
    <div class="floating-cart" id="floatingCart">
        <div class="cart-icon">
            <i class="fas fa-shopping-cart"></i>
            <?php if ($quantidade_total > 0): ?>
            <span class="cart-count"><?= $quantidade_total ?></span>
            <?php endif; ?>
        </div>
        <div class="cart-preview">
            <div class="cart-header">
                <h4>Seu Carrinho</h4>
                <span class="cart-total"><?= number_format($total_carrinho, 2, ',', '.') ?> MZN</span>
            </div>
            <div class="cart-items">
                <?php if (empty($carrinho)): ?>
                <div class="cart-empty">
                    <i class="fas fa-shopping-cart"></i>
                    <p>Seu carrinho está vazio</p>
                </div>
                <?php else: ?>
                <?php foreach ($carrinho as $id => $item): 
                    $preco = floatval($item['preco'] ?? 0);
                    $quantidade = intval($item['quantidade'] ?? 0);
                    $subtotal_item = $preco * $quantidade;
                ?>
                <div class="cart-item">
                    <img src="<?= $item['imagem'] ?? 'images/produto-sem-imagem.jpg' ?>" 
                         alt="<?= htmlspecialchars($item['nome'] ?? 'Produto') ?>"
                         onerror="this.src='images/produto-sem-imagem.jpg'">
                    <div class="item-info">
                        <h5><?= htmlspecialchars($item['nome'] ?? 'Produto') ?></h5>
                        <p class="item-price">
                            <?= number_format($preco, 2, ',', '.') ?> MZN 
                            <span class="item-quantity">x <?= $quantidade ?></span>
                        </p>
                        <?php if (($item['desconto'] ?? 0) > 0): ?>
                        <small class="item-discount">-<?= $item['desconto'] ?>% de desconto</small>
                        <?php endif; ?>
                    </div>
                    <a href="?remover_carrinho=<?= $id ?>" class="btn-remove" onclick="return confirm('Deseja remover este item?')">
                        <i class="fas fa-times"></i>
                    </a>
                </div>
                <?php endforeach; ?>
                <?php endif; ?>
            </div>
            <?php if (!empty($carrinho)): ?>
            <div class="cart-actions">
                <a href="carrinho.php" class="btn btn-primary">Ver Carrinho</a>
                <a href="checkout.php" class="btn btn-success">Finalizar Compra</a>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <?php include 'includes/footer.php'; ?>

    <script>
        // Controles de quantidade
        document.querySelectorAll('.btn-quantity').forEach(btn => {
            btn.addEventListener('click', function() {
                const input = this.parentElement.querySelector('input');
                let value = parseInt(input.value);
                const max = parseInt(input.max);
                const min = parseInt(input.min);
                
                if (this.classList.contains('plus')) {
                    if (value < max) {
                        input.value = value + 1;
                    }
                } else {
                    if (value > min) {
                        input.value = value - 1;
                    }
                }
            });
        });

        // Modal de detalhes do produto
        function verDetalhes(produtoId) {
            fetch(`ajax_detalhes_produto.php?id=${produtoId}`)
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Erro na rede');
                    }
                    return response.text();
                })
                .then(html => {
                    document.getElementById('productModalContent').innerHTML = html;
                    document.getElementById('productModal').style.display = 'block';
                    
                    // Re-aplicar eventos aos botões de quantidade dentro do modal
                    document.querySelectorAll('#productModal .btn-quantity').forEach(btn => {
                        btn.addEventListener('click', function() {
                            const input = this.parentElement.querySelector('input');
                            let value = parseInt(input.value);
                            const max = parseInt(input.max);
                            const min = parseInt(input.min);
                            
                            if (this.classList.contains('plus')) {
                                if (value < max) {
                                    input.value = value + 1;
                                }
                            } else {
                                if (value > min) {
                                    input.value = value - 1;
                                }
                            }
                        });
                    });
                })
                .catch(error => {
                    console.error('Erro:', error);
                    alert('Erro ao carregar detalhes do produto');
                });
        }

        // Fechar modal
        document.querySelector('.close').addEventListener('click', function() {
            document.getElementById('productModal').style.display = 'none';
        });

        // Fechar modal ao clicar fora
        window.addEventListener('click', function(event) {
            const modal = document.getElementById('productModal');
            if (event.target === modal) {
                modal.style.display = 'none';
            }
        });

        // Carrinho flutuante
        const floatingCart = document.getElementById('floatingCart');
        if (floatingCart) {
            floatingCart.addEventListener('click', function(e) {
                e.stopPropagation();
                this.classList.toggle('active');
            });

            // Fechar carrinho ao clicar fora
            document.addEventListener('click', function(event) {
                if (!floatingCart.contains(event.target)) {
                    floatingCart.classList.remove('active');
                }
            });
        }

        // Slider de promoções
        let promoScroll = 0;
        const promoSlider = document.querySelector('.promo-slider');
        
        if (promoSlider) {
            document.querySelector('.prev-promo').addEventListener('click', function() {
                if (promoScroll > 0) {
                    promoScroll -= 300;
                    promoSlider.scrollTo({ left: promoScroll, behavior: 'smooth' });
                }
            });
            
            document.querySelector('.next-promo').addEventListener('click', function() {
                if (promoScroll < promoSlider.scrollWidth - promoSlider.clientWidth) {
                    promoScroll += 300;
                    promoSlider.scrollTo({ left: promoScroll, behavior: 'smooth' });
                }
            });
        }

        // Pesquisa em tempo real
        const searchInput = document.querySelector('input[name="busca"]');
        let searchTimeout;
        
        if (searchInput) {
            searchInput.addEventListener('input', function() {
                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(() => {
                    this.form.submit();
                }, 500);
            });
        }

        // Prevenir reenvio de formulário
        if (window.history.replaceState) {
            window.history.replaceState(null, null, window.location.href);
        }
    </script>
</body>
</html>