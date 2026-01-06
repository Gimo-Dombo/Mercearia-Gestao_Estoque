<?php
session_start();
include 'db.php';
/*
if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit();
}
    */

$data = isset($_GET['data']) ? $_GET['data'] : date('Y-m-d');

// Consulta vendas do dia
$query = "SELECT v.id, v.data_venda, v.total, v.forma_pagamento, 
                 u.nome as vendedor, c.nome as cliente 
          FROM vendas v 
          JOIN usuarios u ON v.usuario_id = u.id 
          LEFT JOIN clientes c ON v.cliente_id = c.id 
          WHERE DATE(v.data_venda) = ? 
          ORDER BY v.data_venda DESC";
$stmt = $mysqli->prepare($query);
$stmt->bind_param("s", $data);
$stmt->execute();
$vendas = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Consulta total do dia
$query = "SELECT SUM(total) as total_dia FROM vendas WHERE DATE(data_venda) = ?";
$stmt = $mysqli->prepare($query);
$stmt->bind_param("s", $data);
$stmt->execute();
$total_dia = $stmt->get_result()->fetch_assoc()['total_dia'] ?? 0;
$stmt->close();

// Configurar cabeçalhos para download do Excel
header('Content-Type: application/vnd.ms-excel');
header('Content-Disposition: attachment; filename="relatorio_vendas_' . $data . '.xls"');
header('Pragma: no-cache');
header('Expires: 0');
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Relatório de Vendas - <?= $data ?></title>
   
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/index.css">
    <link rel="stylesheet" href="css/mobile.css">
   <style>
        table { border-collapse: collapse; width: 100%; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #f2f2f2; }
        .total-row { font-weight: bold; }
    </style>
</head>
<body>
    <h2>Relatório de Vendas - <?= date('d/m/Y', strtotime($data)) ?></h2>
    <p>Emitido em: <?= date('d/m/Y H:i:s') ?></p>
    
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Data/Hora</th>
                <th>Cliente</th>
                <th>Vendedor</th>
                <th>Valor (MZN)</th>
                <th>Forma de Pagamento</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($vendas)): ?>
            <tr>
                <td colspan="6">Nenhuma venda registrada neste dia</td>
            </tr>
            <?php else: ?>
                <?php foreach ($vendas as $venda): ?>
                <tr>
                    <td><?= $venda['id'] ?></td>
                    <td><?= date('d/m/Y H:i', strtotime($venda['data_venda'])) ?></td>
                    <td><?= $venda['cliente'] ?? 'Cliente não identificado' ?></td>
                    <td><?= $venda['vendedor'] ?></td>
                    <td><?= number_format($venda['total'], 2, ',', '.') ?></td>
                    <td><?= ucfirst(str_replace('_', ' ', $venda['forma_pagamento'])) ?></td>
                </tr>
                <?php endforeach; ?>
                <tr class="total-row">
                    <td colspan="4">Total do Dia</td>
                    <td><?= number_format($total_dia, 2, ',', '.') ?></td>
                    <td></td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
    
    <p>Total de Vendas: <?= count($vendas) ?></p>
</body>
</html>