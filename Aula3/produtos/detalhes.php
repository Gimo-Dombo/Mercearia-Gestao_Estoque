<?php
session_start();

// 1. Configuração inicial
define('BASE_URL', 'http://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']));

// 2. Verificação do arquivo db.php
$dbPath = __DIR__ . '/../db.php';
if (!file_exists($dbPath)) {
    // Mostra uma página de erro amigável em vez de redirecionar
    include __DIR__ . '/../includes/error_page.php';
    exit();
}
require_once $dbPath;

// 3. Tratamento do ID do produto
if (!isset($_GET['id'])) {
    // Mostra uma mensagem mais amigável com opção de voltar
    echo '<!DOCTYPE html>
    <html lang="pt">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Produto não especificado</title>
        <link rel="stylesheet" href="../css/style.css">
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    </head>
    <body>
        <div class="container error-container">
            <h1><i class="fas fa-exclamation-triangle"></i> Produto não especificado</h1>
            <p>Por favor, selecione um produto na listagem para visualizar seus detalhes.</p>
            <a href="../produtos.php" class="btn btn-primary">
                <i class="fas fa-arrow-left"></i> Voltar para a listagem de produtos
            </a>
        </div>
    </body>
    </html>';
    exit();
}

// 4. Validação do ID
$produto_id = filter_var($_GET['id'], FILTER_VALIDATE_INT);
if ($produto_id === false || $produto_id <= 0) {
    echo '<!DOCTYPE html>
    <html lang="pt">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>ID inválido</title>
        <link rel="stylesheet" href="../css/style.css">
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    </head>
    <body>
        <div class="container error-container">
            <h1><i class="fas fa-exclamation-circle"></i> ID inválido</h1>
            <p>O ID do produto deve ser um número positivo.</p>
            <a href="../produtos.php" class="btn btn-primary">
                <i class="fas fa-arrow-left"></i> Voltar para a listagem
            </a>
        </div>
    </body>
    </html>';
    exit();
}

// 5. Consulta ao banco de dados
try {
    $query = "SELECT p.*, c.nome as categoria_nome, f.nome as fornecedor_nome
              FROM produtos p
              JOIN categorias c ON p.categoria_id = c.id
              LEFT JOIN fornecedores f ON p.fornecedor_id = f.id
              WHERE p.id = ?";
    
    $stmt = $mysqli->prepare($query);
    if (!$stmt) {
        throw new Exception("Erro no sistema ao preparar a consulta.");
    }

    $stmt->bind_param("i", $produto_id);
    if (!$stmt->execute()) {
        throw new Exception("Erro ao buscar informações do produto.");
    }

    $result = $stmt->get_result();
    $produto = $result ? $result->fetch_assoc() : null;

    // 6. Verificação se produto existe
    if (!$produto) {
        echo '<!DOCTYPE html>
        <html lang="pt">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Produto não encontrado</title>
            <link rel="stylesheet" href="../css/style.css">
            <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
        </head>
        <body>
            <div class="container error-container">
                <h1><i class="fas fa-question-circle"></i> Produto não encontrado</h1>
                <p>O produto com ID '.htmlspecialchars($produto_id).' não foi encontrado em nosso sistema.</p>
                <div class="action-buttons">
                    <a href="../produtos.php" class="btn btn-primary">
                        <i class="fas fa-arrow-left"></i> Voltar para a listagem
                    </a>
                    <a href="mailto:suporte@empresa.com" class="btn btn-secondary">
                        <i class="fas fa-envelope"></i> Reportar problema
                    </a>
                </div>
            </div>
        </body>
        </html>';
        exit();
    }

    // 7. Inicialização de valores padrão
    $produto = array_merge([
        'nome' => 'Produto sem nome',
        'categoria_nome' => 'Sem categoria',
        'descricao' => 'Nenhuma descrição disponível',
        'quantidade_estoque' => 0,
        'estoque_minimo' => 0,
        'preco_venda' => 0,
        'preco_compra' => 0,
        'margem_lucro' => 0,
        'unidade_medida' => 'un',
        'codigo_barras' => 'N/A',
        'ativo' => 1,
        'fornecedor_nome' => 'Nenhum fornecedor especificado',
        'data_validade' => null,
        'observacoes' => '',
        'tipo_quantidade' => 'unitário',
        'quantidade_por_embalagem' => 1,
        'serie_produto' => '',
        'serie_embalagem' => ''
    ], $produto);

} catch (Exception $e) {
    // 8. Tratamento de erros genéricos
    error_log("Erro na página de detalhes: " . $e->getMessage());
    include __DIR__ . '/../includes/error_page.php';
    exit();
}

// 9. Buscar produtos recomendados da mesma categoria
$recomendados = false;
try {
    if (isset($produto['categoria_id'])) {
        $queryRecomendados = "SELECT p.id, p.nome, p.preco_venda, p.unidade_medida 
                            FROM produtos p
                            WHERE p.categoria_id = ? AND p.id != ? AND p.ativo = 1
                            ORDER BY RAND() LIMIT 4";
        
        $stmtRecomendados = $mysqli->prepare($queryRecomendados);
        if ($stmtRecomendados) {
            $stmtRecomendados->bind_param("ii", $produto['categoria_id'], $produto_id);
            $stmtRecomendados->execute();
            $recomendados = $stmtRecomendados->get_result();
        }
    }
} catch (Exception $e) {
    error_log("Erro ao buscar produtos recomendados: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($produto['nome']) ?> - Detalhes</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/produtos.css">
    <link rel="stylesheet" href="../css/index.css">
    <link rel="stylesheet" href="../css/detalhes_venda1.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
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

        <?php if(isset($recomendados) && $recomendados && $recomendados->num_rows > 0): ?>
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
                                <span class="rec-unit">/<?= htmlspecialchars($recomendado['unidade_medida']) ?></span>
                            </div>
                        </a>
                    <?php endwhile; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <?php include '../includes/footer.php'; ?>

    <script>
        // Script para ativar/desativar produtos
        document.querySelectorAll('.btn-activate, .btn-deactivate').forEach(btn => {
            btn.addEventListener('click', function() {
                const productId = this.getAttribute('data-id');
                const action = this.classList.contains('btn-activate') ? 'ativar' : 'desativar';
                
                if(confirm(`Tem certeza que deseja ${action} este produto?`)) {
                    fetch(`../api/produtos/${action}.php?id=${productId}`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json'
                        }
                    })
                    .then(response => response.json())
                    .then(data => {
                        if(data.success) {
                            location.reload();
                        } else {
                            alert('Erro: ' + data.message);
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        alert('Ocorreu um erro ao processar sua solicitação');
                    });
                }
            });
        });

        // Script para imprimir código de barras
        document.querySelector('.btn-print-barcode')?.addEventListener('click', function() {
            const productId = this.getAttribute('data-id');
            window.open(`../gerar_barcode.php?id=${productId}`, '_blank');
        });
    </script>
</body>
</html>