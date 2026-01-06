<?php
session_start();
include '../../Conexao-e-Acesso-Seguranca/conexao.php';
require '../../Conexao-e-Acesso-Seguranca/acesso.php';

verificar_acesso(['gerente','funcionario-plus']);

header('Content-Type: application/json');

// Parâmetros de filtro
$periodo = isset($_GET['periodo']) ? $_GET['periodo'] : '30';
$categoria = isset($_GET['categoria']) ? $_GET['categoria'] : 'todas';

// Construir a consulta SQL
$sql_where = "WHERE 1=1";

if ($periodo !== 'todos') {
    $sql_where .= " AND DATE(pedidos.data_pedido) >= DATE_SUB(CURDATE(), INTERVAL $periodo DAY)";
}

if ($categoria !== 'todas') {
    $sql_where .= " AND cardapio_dia.categoria = '" . $mysqli->real_escape_string($categoria) . "'";
}

// Consulta para exportação (sem limite)
$produtos = $mysqli->query("
    SELECT 
        cardapio_dia.id,
        cardapio_dia.nome,
        cardapio_dia.categoria,
        cardapio_dia.preco,
        COUNT(pedidos.id) as total_vendido,
        SUM(pedidos.valor_total) as total_faturado,
        GROUP_CONCAT(DISTINCT DATE_FORMAT(pedidos.data_pedido, '%d/%m/%Y') ORDER BY pedidos.data_pedido DESC SEPARATOR '; ') as datas_vendas
    FROM pedidos
    JOIN cardapio_dia ON pedidos.produto_id = cardapio_dia.id
    $sql_where
    GROUP BY pedidos.produto_id
    ORDER BY total_vendido DESC
");

$resultados = [];
if ($produtos && $produtos->num_rows > 0) {
    while ($produto = $produtos->fetch_assoc()) {
        $produto['preco'] = (float)$produto['preco'];
        $produto['total_faturado'] = (float)$produto['total_faturado'];
        $resultados[] = $produto;
    }
}

echo json_encode($resultados);
?>