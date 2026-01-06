<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'db.php';
require_once 'includes/cabecalho.php';

// Consulta produtos ativos com estoque
$query = "
    SELECT p.*, c.nome as categoria 
    FROM produtos p
    LEFT JOIN categorias c ON p.categoria_id = c.id
    WHERE p.ativo = 1 AND p.quantidade_estoque > 0
    ORDER BY p.data_cadastro DESC 
    LIMIT 8
";

$result = $mysqli->query($query);
$produtos = [];
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $produtos[] = $row;
    }
}

// Consulta categorias para filtro
$categorias = [];
$result = $mysqli->query("SELECT id, nome FROM categorias WHERE ativo = 1");
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $categorias[] = $row;
    }
}
?>

<link rel="stylesheet" href="css/index.css">
<link rel="stylesheet" href="css/index00.css">
<link rel="stylesheet" href="css/cabecalho.css">
<div class="container">
    <header class="hero">
        <h1>Bem-vindo ao Sistema de Gestão de Estoque</h1>
        <p>Encontre os melhores produtos com os melhores preços</p>
        
        <div class="search-bar">
            <form method="GET" action="./comunicacao00/busca1.php">
                <input type="text" name="q" placeholder="Pesquisar produtos...">
                <select name="categoria">
                    <option value="">Todas categorias</option>
                    <?php foreach ($categorias as $cat): ?>
                        <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['nome']) ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="btn"><i class="fas fa-search"></i></button>
            </form>
        </div>
    </header>

    <section class="produtos-destaque">
        <h2>Produtos em Destaque</h2>
        <div class="produtos-grid">
            <?php foreach ($produtos as $produto): ?>
                <div class="produto-card">
                    <div class="produto-imagem">
                        <?php
                        // Verifica se existe um caminho de imagem no banco de dados
                        if (!empty($produto['imagem'])) {
                            $caminhoImagem = htmlspecialchars($produto['imagem']);
                            
                            // Verifica se é uma URL completa
                            if (strpos($caminhoImagem, 'http://') === 0 || strpos($caminhoImagem, 'https://') === 0) {
                                // Se for URL completa, usa diretamente
                                $imagemSrc = $caminhoImagem;
                            } else {
                                // Se for caminho relativo, adiciona o diretório base
                                $imagemSrc = 'uploads/' . ltrim($caminhoImagem, '/');
                            }
                            
                            echo '<img src="'.$imagemSrc.'" 
                                 alt="'.htmlspecialchars($produto['nome'] ?? 'Produto sem nome').'"
                                 onerror="this.src=\'assets/produto-placeholder.png\'">';
                        } else {
                            // Se não houver imagem no banco, usa placeholder
                            echo '<img src="assets/produto-placeholder.png" 
                                 alt="'.htmlspecialchars($produto['nome'] ?? 'Produto sem nome').'">';
                        }
                        ?>
                    </div>
                    <h3><?= htmlspecialchars($produto['nome'] ?? 'Nome não disponível') ?></h3>
                    <p class="categoria"><?= htmlspecialchars($produto['categoria'] ?? 'Sem categoria') ?></p>
                    <p class="preco"> MZN <?= number_format($produto['preco_venda'] ?? 0, 2, ',', '.') ?></p>
                    <p class="estoque">Estoque: <?= $produto['quantidade_estoque'] ?? 0 ?> <?= $produto['unidade_medida'] ?? 'un' ?></p>
                    
                    <?php if (isset($_SESSION['usuario_id'])): ?>
                        <button class="btn btn-comprar" data-produto-id="<?= $produto['id'] ?>">Comprar</button>
                    <?php else: ?>
                        <button class="btn btn-comprar" onclick="alert('Faça login para comprar')">Comprar</button>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="sobre-sistema">
        <h2>Por que escolher nosso sistema?</h2>
        <p>Oferecemos as melhores soluções para gestão de estoque e vendas</p>
        
        <div class="features">
            <div class="feature">
                <i class="fas fa-tachometer-alt"></i>
                <h3>Controle Total</h3>
                <p>Gerencie seu estoque com precisão e eficiência</p>
            </div>
            <div class="feature">
                <i class="fas fa-chart-line"></i>
                <h3>Relatórios Avançados</h3>
                <p>Obtenha insights valiosos sobre suas vendas</p>
            </div>
            <div class="feature">
                <i class="fas fa-users"></i>
                <h3>Atendimento ao Cliente</h3>
                <p>Chat integrado para melhor comunicação</p>
            </div>
        </div>
    </section>
</div>

<?php require_once 'includes/rodape2.php'; ?>