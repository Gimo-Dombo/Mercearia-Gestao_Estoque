<?php
session_start();

// Verifica se o arquivo db.php existe
$dbPath = __DIR__ . '/../db.php';
if (!file_exists($dbPath)) {
    die("Erro crítico: Arquivo de configuração do banco de dados não encontrado. Contate o administrador.");
}

require_once $dbPath;

// Verifica se o ID do produto foi passado
if (!isset($_GET['id'])) {
    die("ID do produto não especificado. Por favor, acesse esta página através da listagem de produtos.");
}

// Valida o ID do produto
$produto_id = filter_var($_GET['id'], FILTER_VALIDATE_INT);
if ($produto_id === false || $produto_id <= 0) {
    die("ID do produto inválido. O ID deve ser um número inteiro positivo.");
}

// Consulta o produto no banco de dados
try {
    $query = "SELECT p.*, c.nome as categoria_nome, f.nome as fornecedor_nome
              FROM produtos p
              JOIN categorias c ON p.categoria_id = c.id
              LEFT JOIN fornecedores f ON p.fornecedor_id = f.id
              WHERE p.id = ?";
    
    $stmt = $mysqli->prepare($query);
    if (!$stmt) {
        throw new Exception("Erro ao preparar a consulta: " . $mysqli->error);
    }

    $stmt->bind_param("i", $produto_id);
    if (!$stmt->execute()) {
        throw new Exception("Erro ao executar a consulta: " . $stmt->error);
    }

    $result = $stmt->get_result();
    $produto = $result ? $result->fetch_assoc() : null;

    // Verifica se o produto foi encontrado
    if (!$produto) {
        die("Produto não encontrado. Verifique se o ID está correto.");
    }

    // Inicializa campos com valores padrão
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
        'fornecedor_nome' => 'Nenhum',
        'data_validade' => null,
        'observacoes' => ''
    ], $produto);

} catch (Exception $e) {
    die("Erro ao carregar informações do produto: " . $e->getMessage());
}

// Buscar produtos recomendados (opcional)
$recomendados = false;
try {
    $query_recomendados = "SELECT id, nome, preco_venda FROM produtos 
                          WHERE categoria_id = ? AND id != ? AND ativo = 1
                          ORDER BY RAND() LIMIT 4";
    $stmt_rec = $mysqli->prepare($query_recomendados);
    if ($stmt_rec) {
        $stmt_rec->bind_param("ii", $produto['categoria_id'], $produto_id);
        $stmt_rec->execute();
        $recomendados = $stmt_rec->get_result();
    }
} catch (Exception $e) {
    // Não interrompe o fluxo se falhar a busca de recomendados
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
    <link rel="stylesheet" href="css/produtos.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <?php 
    $headerPath = __DIR__ . '/../includes/header.php';
    if (file_exists($headerPath)) {
        include $headerPath;
    } else {
        echo '<header><h1>Sistema de Produtos</h1></header>';
    }
    ?>

    <div class="container">
        <div class="product-detail-container">
            <!-- Conteúdo da página permanece o mesmo -->
            <!-- ... -->
        </div>
    </div>

    <?php 
    $footerPath = __DIR__ . '/../includes/footer.php';
    if (file_exists($footerPath)) {
        include $footerPath;
    }
    ?>
</body>
</html>