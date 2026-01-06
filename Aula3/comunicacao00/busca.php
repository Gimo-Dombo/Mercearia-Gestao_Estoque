<?php
require_once '../db.php';
require_once '../includes/cabecalho.php';

// Verificar se o parâmetro de busca foi enviado
$termo_busca = isset($_GET['q']) ? trim($mysqli->real_escape_string($_GET['q'])) : '';
$categoria_id = isset($_GET['categoria']) ? intval($_GET['categoria']) : 0;

// Consulta base
$query = "SELECT p.*, c.nome as categoria FROM produtos p 
          LEFT JOIN categorias c ON p.categoria_id = c.id 
          WHERE p.ativo = 1";

// Adicionar filtros se existirem
$params = [];
$types = '';

if (!empty($termo_busca)) {
    $query .= " AND (p.nome LIKE ? OR p.descricao LIKE ? OR p.codigo_barras = ?)";
    $search_term = "%$termo_busca%";
    $params = array_merge($params, [$search_term, $search_term, $termo_busca]);
    $types .= 'sss';
}

if ($categoria_id > 0) {
    $query .= " AND p.categoria_id = ?";
    $params[] = $categoria_id;
    $types .= 'i';
}

$query .= " ORDER BY p.nome ASC";

// Preparar e executar a consulta
$stmt = $mysqli->prepare($query);

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$result = $stmt->get_result();
?>

<link rel="stylesheet" href="../css/cabecalho.css">
<link rel="stylesheet" href="../css/index.css">
<link rel="stylesheet" href="../css/index00.css">
<div class="container busca-container">
    <h1>Resultados da Busca</h1>
    
    <div class="filtros-busca">
        <form method="GET" action="busca.php" class="form-busca">
            <input type="text" name="q" placeholder="Digite o termo de busca..." 
                   value="<?= htmlspecialchars($termo_busca) ?>">
            
            <select name="categoria">
                <option value="">Todas categorias</option>
                <?php
                $categorias = $mysqli->query("SELECT id, nome FROM categorias WHERE ativo = 1 ORDER BY nome");
                while ($cat = $categorias->fetch_assoc()):
                ?>
                    <option value="<?= $cat['id'] ?>" <?= $cat['id'] == $categoria_id ? 'selected' : '' ?>>
                        <?= htmlspecialchars($cat['nome']) ?>
                    </option>
                <?php endwhile; ?>
            </select>
            
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-search"></i> Buscar
            </button>
        </form>
    </div>

    <?php if ($result->num_rows > 0): ?>
        <div class="resultados-busca">
            <div class="grid-produtos">
                <?php while ($produto = $result->fetch_assoc()): ?>
                    <div class="produto-card">
                     <div class="produto-card">
    <div class="produto-imagem">
        <img src="<?= !empty($produto['imagem']) ? '../uploads/produtos/' . htmlspecialchars($produto['imagem']) : '../assets/produto-placeholder.png' ?>" 
             alt="<?= htmlspecialchars($produto['nome'] ?? 'Produto sem nome') ?>">
    </div>
    <div class="produto-info">
        <h3><?= htmlspecialchars($produto['nome'] ?? 'Nome não disponível') ?></h3>
        <p class="categoria"><?= htmlspecialchars($produto['categoria'] ?? 'Sem categoria') ?></p>
        <p class="preco">MZN <?= number_format($produto['preco_venda'] ?? 0, 2, ',', '.') ?></p>
        <p class="estoque">Disponível: <?= $produto['quantidade_estoque'] ?? 0 ?> <?= $produto['unidade_medida'] ?? 'un' ?></p>
        
        <?php if (isset($_SESSION['usuario_id'])): ?>
            <button class="btn btn-comprar" data-produto-id="<?= $produto['id'] ?>">
                <i class="fas fa-shopping-cart"></i> Comprar
            </button>
        <?php else: ?>
            <button class="btn btn-comprar" onclick="alert('Faça login para comprar')">
                <i class="fas fa-shopping-cart"></i> Comprar
            </button>
        <?php endif; ?>
    </div>
</div>

                <?php endwhile; ?>
            </div>
        </div>
    <?php else: ?>
        <div class="sem-resultados">
            <i class="fas fa-search"></i>
            <p>Nenhum produto encontrado com os critérios de busca informados.</p>
            <a href="index.php" class="btn btn-primary">Voltar à página inicial</a>
        </div>
    <?php endif; ?>
</div>

<?php require_once '../includes/rodape.php'; ?>