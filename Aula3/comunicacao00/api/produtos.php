<?php
header('Content-Type: application/json');
require_once '../../db.php';
require_once '../../includes/functions.php';

$response = ['success' => false, 'message' => '', 'products' => []];

try {
    // Verificar se o método é GET
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        throw new Exception('Método não permitido', 405);
    }

    // Obter parâmetros da query string
    $categoryId = isset($_GET['category']) ? intval($_GET['category']) : null;
    $limit = isset($_GET['limit']) ? intval($_GET['limit']) : 50;
    $showInactive = isset($_GET['show_inactive']) && $_GET['show_inactive'] === 'true';

    // Construir a query SQL
    $query = "SELECT 
                p.id, p.nome, p.descricao, p.tipo_quantidade, 
                p.quantidade_estoque, p.preco_venda, p.preco_compra as preco_original,
                p.unidade_medida, p.imagem, p.data_validade, p.codigo_barras,
                p.estoque_minimo, p.ativo, p.data_cadastro,
                c.nome as categoria, f.nome as fornecedor
              FROM produtos p
              LEFT JOIN categorias c ON p.categoria_id = c.id
              LEFT JOIN fornecedores f ON p.fornecedor_id = f.id";

    // Adicionar condições WHERE
    $conditions = [];
    $params = [];
    $types = '';

    if (!$showInactive) {
        $conditions[] = "p.ativo = 1";
    }

    if ($categoryId && $categoryId > 0) {
        $conditions[] = "p.categoria_id = ?";
        $params[] = $categoryId;
        $types .= 'i';
    }

    if (!empty($conditions)) {
        $query .= " WHERE " . implode(" AND ", $conditions);
    }

    // Ordenação e limite
    $query .= " ORDER BY p.data_cadastro DESC, p.nome ASC LIMIT ?";
    $params[] = $limit;
    $types .= 'i';

    // Preparar e executar a query
    $stmt = $mysqli->prepare($query);

    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }

    $stmt->execute();
    $result = $stmt->get_result();

    // Processar resultados
    $products = [];
    while ($row = $result->fetch_assoc()) {
        // Processar imagem
        if (!empty($row['imagem'])) {
            $row['imagem'] = 'uploads/' . $row['imagem'];
        } else {
            $row['imagem'] = null;
        }

        // Verificar validade
        $row['valido'] = true;
        if (!empty($row['data_validade'])) {
            $today = new DateTime();
            $expiryDate = new DateTime($row['data_validade']);
            $row['valido'] = ($expiryDate >= $today);
        }

        // Formatar preços
        $row['preco_venda'] = number_format($row['preco_venda'], 2, '.', '');
        if (!empty($row['preco_original'])) {
            $row['preco_original'] = number_format($row['preco_original'], 2, '.', '');
        }

        $products[] = $row;
    }

    $response['success'] = true;
    $response['products'] = $products;
    $response['count'] = count($products);

} catch (Exception $e) {
    http_response_code($e->getCode() ?: 500);
    $response['message'] = $e->getMessage();
    $response['error_code'] = $e->getCode();
    
    // Log do erro
    if (isset($_SESSION['usuario_id'])) {
        logActivity($_SESSION['usuario_id'], 'ERRO_API_PRODUTOS', $e->getMessage());
    }
} finally {
    if (isset($stmt)) {
        $stmt->close();
    }
    $mysqli->close();
}

echo json_encode($response);
?>