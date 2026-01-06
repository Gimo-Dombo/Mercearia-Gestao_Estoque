<?php
session_start();

// Verifica se o arquivo db.php existe
$dbPath = __DIR__ . '/../db.php';
if (!file_exists($dbPath)) {
    die("Erro: Arquivo db.php não encontrado no caminho: " . $dbPath);
}
require_once $dbPath;

// Verifica se o ID do produto foi passado e é válido
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: ../index01.php");
    exit();
}

$produto_id = (int)$_GET['id'];

// Consulta atualizada para refletir a estrutura do banco de dados
$query = "SELECT p.*, c.nome as categoria_nome, f.nome as fornecedor_nome
          FROM produtos p
          JOIN categorias c ON p.categoria_id = c.id
          LEFT JOIN fornecedores f ON p.fornecedor_id = f.id
          WHERE p.id = ?";
$stmt = $mysqli->prepare($query);

if (!$stmt) {
    die("Erro na preparação da consulta: " . $mysqli->error);
}

$stmt->bind_param("i", $produto_id);
$stmt->execute();
$result = $stmt->get_result();
$produto = $result ? $result->fetch_assoc() : null;

// Verifica se o produto foi encontrado
if (!$produto) {
    header("Location: ../index01.php");
    exit();
}

// Inicializa campos com valores padrão baseados na estrutura do banco
$produto = array_merge([
    'nome' => 'Produto não encontrado',
    'categoria_nome' => 'Sem categoria',
    'descricao' => '',
    'tipo_quantidade' => 'unidade',
    'quantidade_por_embalagem' => 1,
    'quantidade_estoque' => 0,
    'preco_compra' => 0,
    'preco_venda' => 0,
    'serie_produto' => '',
    'serie_embalagem' => '',
    'ativo' => 1,
    'codigo_barras' => '',
    'unidade_medida' => 'un',
    'estoque_minimo' => 0,
    'preco_custo' => 0,
    'margem_lucro' => 0,
    'fornecedor_id' => null,
    'observacoes' => '',
    'data_validade' => null,
    'fornecedor_nome' => ''
], $produto);

// Buscar produtos recomendados
$query_recomendados = "SELECT id, nome, preco_venda FROM produtos 
                      WHERE categoria_id = ? AND id != ? AND ativo = 1
                      ORDER BY RAND() LIMIT 4";
$stmt_rec = $mysqli->prepare($query_recomendados);

if ($stmt_rec) {
    $stmt_rec->bind_param("ii", $produto['categoria_id'], $produto_id);
    $stmt_rec->execute();
    $recomendados = $stmt_rec->get_result();
} else {
    $recomendados = false;
}
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($produto['nome']) ?> - Detalhes</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="css/produtos.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <?php 
    $headerPath = __DIR__ . '/../includes/header.php';
    if (file_exists($headerPath)) {
        include $headerPath;
    }
    ?>

    <div class="container">
        <div class="product-detail-container">
            <div class="product-gallery">
                <div class="main-image">
                    <img src="../uploads/produtos/<?= $produto['id'] ?>.jpg" alt="<?= htmlspecialchars($produto['nome']) ?>"
                         onerror="this.src='../images/default-product-large.jpg'">
                </div>
                <?php if ($produto['quantidade_estoque'] < $produto['estoque_minimo']): ?>
                    <div class="stock-alert">
                        <i class="fas fa-exclamation-triangle"></i>
                        <span>ESTOQUE BAIXO</span>
                    </div>
                <?php endif; ?>
            </div>

            <div class="product-info">
                <div class="product-header">
                    <h1><?= htmlspecialchars($produto['nome']) ?></h1>
                    <span class="category-badge"><?= htmlspecialchars($produto['categoria_nome']) ?></span>
                </div>

                <div class="price-section">
                    <div class="current-price">
                        <span class="label">Preço de Venda:</span>
                        <span class="value"><?= number_format((float)$produto['preco_venda'], 2, ',', '.') ?> MZN</span>
                    </div>
                    <?php if(isset($_SESSION['nivel_acesso']) && in_array($_SESSION['nivel_acesso'], ['admin', 'gerente'])): ?>
                        <div class="cost-price">
                            <span class="label">Preço de Custo:</span>
                            <span class="value"><?= number_format((float)$produto['preco_compra'], 2, ',', '.') ?> MZN</span>
                        </div>
                        <div class="profit-margin">
                            <span class="label">Margem de Lucro:</span>
                            <span class="value <?= $produto['margem_lucro'] < 20 ? 'low' : ($produto['margem_lucro'] < 40 ? 'medium' : 'high') ?>">
                                <?= number_format((float)$produto['margem_lucro'], 2) ?>%
                            </span>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="stock-section">
                    <div class="stock-info">
                        <span class="label">Disponível:</span>
                        <span class="value <?= $produto['quantidade_estoque'] < $produto['estoque_minimo'] ? 'low' : 'ok' ?>">
                            <?= number_format((float)$produto['quantidade_estoque'], 2) ?> <?= htmlspecialchars($produto['unidade_medida']) ?>
                        </span>
                    </div>
                    <div class="min-stock">
                        <span class="label">Estoque Mínimo:</span>
                        <span class="value"><?= number_format((float)$produto['estoque_minimo'], 2) ?> <?= htmlspecialchars($produto['unidade_medida']) ?></span>
                    </div>
                    <?php if($produto['quantidade_por_embalagem'] > 1): ?>
                        <div class="package-info">
                            <span class="label">Quantidade por Embalagem:</span>
                            <span class="value"><?= (int)$produto['quantidade_por_embalagem'] ?> <?= htmlspecialchars($produto['unidade_medida']) ?></span>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="product-description">
                    <h3><i class="fas fa-info-circle"></i> Descrição</h3>
                    <p><?= nl2br(htmlspecialchars($produto['descricao'])) ?></p>
                </div>

                <?php if(!empty($produto['observacoes'])): ?>
                    <div class="product-notes">
                        <h3><i class="fas fa-sticky-note"></i> Observações</h3>
                        <p><?= nl2br(htmlspecialchars($produto['observacoes'])) ?></p>
                    </div>
                <?php endif; ?>

                <div class="product-meta">
                    <?php if(!empty($produto['codigo_barras'])): ?>
                        <div class="meta-item">
                            <span class="label"><i class="fas fa-barcode"></i> Código:</span>
                            <span class="value"><?= htmlspecialchars($produto['codigo_barras']) ?></span>
                        </div>
                    <?php endif; ?>
                    <?php if(!empty($produto['serie_produto'])): ?>
                        <div class="meta-item">
                            <span class="label"><i class="fas fa-hashtag"></i> Série do Produto:</span>
                            <span class="value"><?= htmlspecialchars($produto['serie_produto']) ?></span>
                        </div>
                    <?php endif; ?>
                    <?php if(!empty($produto['serie_embalagem'])): ?>
                        <div class="meta-item">
                            <span class="label"><i class="fas fa-box"></i> Série da Embalagem:</span>
                            <span class="value"><?= htmlspecialchars($produto['serie_embalagem']) ?></span>
                        </div>
                    <?php endif; ?>
                    <?php if(!empty($produto['fornecedor_nome'])): ?>
                        <div class="meta-item">
                            <span class="label"><i class="fas fa-truck"></i> Fornecedor:</span>
                            <span class="value"><?= htmlspecialchars($produto['fornecedor_nome']) ?></span>
                        </div>
                    <?php endif; ?>
                    <?php if(!empty($produto['data_validade'])): ?>
                        <div class="meta-item">
                            <span class="label"><i class="fas fa-calendar-alt"></i> Validade:</span>
                            <span class="value <?= strtotime($produto['data_validade']) < strtotime('+1 month') ? 'expiring' : '' ?>">
                                <?= date('d/m/Y', strtotime($produto['data_validade'])) ?>
                            </span>
                        </div>
                    <?php endif; ?>
                    <div class="meta-item">
                        <span class="label"><i class="fas fa-cube"></i> Tipo de Quantidade:</span>
                        <span class="value"><?= ucfirst($produto['tipo_quantidade']) ?></span>
                    </div>
                </div>

                <?php if(isset($_SESSION['nivel_acesso']) && in_array($_SESSION['nivel_acesso'], ['admin', 'gerente'])): ?>
                    <div class="admin-actions">
                        <a href="../editar_produto.php?id=<?= $produto['id'] ?>" class="btn-edit">
                            <i class="fas fa-edit"></i> Editar Produto
                        </a>
                        <?php if($produto['ativo'] == 0): ?>
                            <button class="btn-activate" data-id="<?= $produto['id'] ?>">
                                <i class="fas fa-check-circle"></i> Ativar Produto
                            </button>
                        <?php else: ?>
                            <button class="btn-deactivate" data-id="<?= $produto['id'] ?>">
                                <i class="fas fa-times-circle"></i> Desativar Produto
                            </button>
                        <?php endif; ?>
                        <button class="btn-print-barcode" data-id="<?= $produto['id'] ?>">
                            <i class="fas fa-print"></i> Imprimir Código de Barras
                        </button>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <?php if($recomendados && $recomendados->num_rows > 0): ?>
            <div class="recommended-products">
                <h2><i class="fas fa-star"></i> Produtos Recomendados</h2>
                <div class="recommended-list">
                    <?php while($recomendado = $recomendados->fetch_assoc()): ?>
                        <a href="detalhes.php?id=<?= $recomendado['id'] ?>" class="recommended-item">
                            <div class="rec-image">
                                <img src="../uploads/produtos/<?= $recomendado['id'] ?>.jpg" alt="<?= htmlspecialchars($recomendado['nome']) ?>"
                                     onerror="this.src='../images/default-product.jpg'">
                            </div>
                            <div class="rec-info">
                                <h4><?= htmlspecialchars($recomendado['nome']) ?></h4>
                                <span class="rec-price"><?= number_format((float)$recomendado['preco_venda'], 2, ',', '.') ?> MZN</span>
                            </div>
                        </a>
                    <?php endwhile; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <?php 
    $footerPath = __DIR__ . '/../includes/footer.php';
    if (file_exists($footerPath)) {
        include $footerPath;
    }
    ?>

    <script src="js/produtos.js"></script>
    <?php if(isset($_SESSION['nivel_acesso']) && in_array($_SESSION['nivel_acesso'], ['admin', 'gerente'])): ?>
        <script src="../js/admin-products.js"></script>
    <?php endif; ?>
</body>
</html>