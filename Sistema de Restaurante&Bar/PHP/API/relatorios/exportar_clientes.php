<?php
session_start();
include '../../Conexao-e-Acesso-Seguranca/conexao.php';
require '../../Conexao-e-Acesso-Seguranca/acesso.php';

verificar_acesso(['gerente','funcionario-plus']);

header('Content-Type: application/json');

// Parâmetros de filtro
$periodo = isset($_GET['periodo']) ? $_GET['periodo'] : '30';
$ordenar = isset($_GET['ordenar']) ? $_GET['ordenar'] : 'pedidos';

// Construir a consulta SQL
$sql_where = $periodo !== 'todos' ? 
    "WHERE data_pedido >= DATE_SUB(CURDATE(), INTERVAL $periodo DAY)" : 
    "";

$sql_order = "";
switch ($ordenar) {
    case 'valor':
        $sql_order = "ORDER BY total_gasto DESC";
        break;
    case 'recencia':
        $sql_order = "ORDER BY ultima_visita DESC";
        break;
    default:
        $sql_order = "ORDER BY total_pedidos DESC";
}

// Consulta para exportação (sem limite)
$clientes = $mysqli->query("
    SELECT 
        nome_cliente,
        COUNT(id) as total_pedidos,
        SUM(valor_total) as total_gasto,
        MAX(data_pedido) as ultima_visita,
        GROUP_CONCAT(DISTINCT IFNULL(mesa_nome, '--') ORDER BY mesa_nome SEPARATOR ', ') as mesas_utilizadas,
        GROUP_CONCAT(DISTINCT DATE_FORMAT(data_pedido, '%d/%m/%Y') ORDER BY data_pedido DESC SEPARATOR '; ') as datas_pedidos
    FROM pedidos
    $sql_where
    GROUP BY nome_cliente
    $sql_order
");

$resultados = [];
if ($clientes && $clientes->num_rows > 0) {
    while ($cliente = $clientes->fetch_assoc()) {
        $cliente['ultima_visita'] = date('d/m/Y H:i', strtotime($cliente['ultima_visita']));
        $resultados[] = $cliente;
    }
}

echo json_encode($resultados);
?>