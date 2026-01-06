<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
require_once '../db.php';
require_once '../includes/cabecalho1.php';

// ==============================================
// PROCESSAMENTO DA BUSCA
// ==============================================

$termo_busca = isset($_GET['q']) ? trim($mysqli->real_escape_string($_GET['q'])) : '';
$categoria_id = isset($_GET['categoria']) ? intval($_GET['categoria']) : 0;

// Construção da query com prepared statements
$query = "SELECT p.*, c.nome as categoria FROM produtos p 
          LEFT JOIN categorias c ON p.categoria_id = c.id 
          WHERE p.ativo = 1";

$params = [];
$types = '';

// Adiciona filtros dinamicamente
if (!empty($termo_busca)) {
    $query .= " AND (p.nome LIKE ? OR p.descricao LIKE ? OR p.codigo_barras = ?)";
    $search_term = "%$termo_busca%";
    $params = [$search_term, $search_term, $termo_busca];
    $types = 'sss';
}

if ($categoria_id > 0) {
    $query .= " AND p.categoria_id = ?";
    $params[] = $categoria_id;
    $types .= 'i';
}

$query .= " ORDER BY p.nome ASC";

// Executa a consulta
$stmt = $mysqli->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

// ==============================================
// PROCESSAMENTO DE COMPRA (NOVA FUNCIONALIDADE)
// ==============================================

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['comprar'])) {
    if (!isset($_SESSION['usuario_id'])) {
        $_SESSION['erro'] = "Faça login para realizar compras";
        header("Location: login.php");
        exit;
    }

    $produto_id = intval($_POST['produto_id']);
    $quantidade = intval($_POST['quantidade'] ?? 1);

    // Verifica estoque
    $stmt_estoque = $mysqli->prepare("SELECT quantidade_estoque FROM produtos WHERE id = ?");
    $stmt_estoque->bind_param("i", $produto_id);
    $stmt_estoque->execute();
    $estoque = $stmt_estoque->get_result()->fetch_assoc();

    if ($quantidade > $estoque['quantidade_estoque']) {
        $_SESSION['erro'] = "Quantidade indisponível em estoque";
    } else {
        // Registra a compra
        $stmt_compra = $mysqli->prepare("INSERT INTO compras (usuario_id, produto_id, quantidade, data_compra) VALUES (?, ?, ?, NOW())");
        $stmt_compra->bind_param("iii", $_SESSION['usuario_id'], $produto_id, $quantidade);
        
        if ($stmt_compra->execute()) {
            // Atualiza estoque
            $stmt_update = $mysqli->prepare("UPDATE produtos SET quantidade_estoque = quantidade_estoque - ? WHERE id = ?");
            $stmt_update->bind_param("ii", $quantidade, $produto_id);
            $stmt_update->execute();
            
            $_SESSION['sucesso'] = "Compra realizada com sucesso!";
        } else {
            $_SESSION['erro'] = "Erro ao processar compra";
        }
    }
    header("Location: ".$_SERVER['PHP_SELF']);
    exit;
}

// ==============================================
// EXIBIÇÃO DO HTML
// ==============================================
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Busca de Produtos</title>
    <link rel="stylesheet" href="../css/cabecalho.css">
    <link rel="stylesheet" href="../css/index.css">
    <link rel="stylesheet" href="../css/index00.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="container busca-container">
        <h1>Resultados da Busca</h1>
        
        <?php if (isset($_SESSION['erro'])): ?>
            <div class="alert alert-danger"><?= $_SESSION['erro'] ?></div>
            <?php unset($_SESSION['erro']); ?>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['sucesso'])): ?>
            <div class="alert alert-success"><?= $_SESSION['sucesso'] ?></div>
            <?php unset($_SESSION['sucesso']); ?>
        <?php endif; ?>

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
                            <div class="produto-imagem">
                                <img src="<?= !empty($produto['imagem']) ? '../uploads/produtos/'.htmlspecialchars($produto['imagem']) : '../assets/produto-placeholder.png' ?>" 
                                     alt="<?= htmlspecialchars($produto['nome'] ?? 'Produto') ?>">
                            </div>
                            <div class="produto-info">
                                <h3><?= htmlspecialchars($produto['nome'] ?? 'Nome não disponível') ?></h3>
                                <p class="categoria"><?= htmlspecialchars($produto['categoria'] ?? 'Sem categoria') ?></p>
                                <p class="preco">MZN <?= number_format($produto['preco_venda'] ?? 0, 2, ',', '.') ?></p>
                                <p class="estoque">Disponível: <?= $produto['quantidade_estoque'] ?? 0 ?> <?= $produto['unidade_medida'] ?? 'un' ?></p>
                                
                                <?php if (isset($_SESSION['usuario_id'])): ?>
                                    <form method="POST" action="" class="form-compra">
                                        <input type="hidden" name="produto_id" value="<?= $produto['id'] ?>">
                                        <div class="quantidade-container">
                                            <label for="quantidade">Qtd:</label>
                                            <input type="number" name="quantidade" min="1" max="<?= $produto['quantidade_estoque'] ?>" value="1" class="quantidade-input">
                                        </div>
                                        <button type="submit" name="comprar" class="btn btn-comprar">
                                            <i class="fas fa-shopping-cart"></i> Comprar
                                        </button>
                                    </form>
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

    <script>
        // Adiciona confirmação antes de comprar
        document.querySelectorAll('.form-compra').forEach(form => {
            form.addEventListener('submit', function(e) {
                if (!confirm('Confirmar compra deste produto?')) {
                    e.preventDefault();
                }
            });
        });
    </script>
</body>
</html>