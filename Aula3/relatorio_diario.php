<?php
session_start();
include 'db.php';

if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit();
}
    
$data = isset($_GET['data']) ? $_GET['data'] : date('Y-m-d');

// Consulta vendas do dia com produtos
$query = "SELECT v.*, u.nome as vendedor, c.nome as cliente,
                 GROUP_CONCAT(p.nome SEPARATOR ', ') as produtos
          FROM vendas v 
          JOIN usuarios u ON v.usuario_id = u.id 
          LEFT JOIN clientes c ON v.cliente_id = c.id
          JOIN itens_venda vi ON v.id = vi.venda_id
          JOIN produtos p ON vi.produto_id = p.id
          WHERE DATE(v.data_venda) = '$data' 
          GROUP BY v.id
          ORDER BY v.data_venda DESC";
$result = $mysqli->query($query);
$vendas = [];
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $vendas[] = $row;
    }
}

// Total do dia
$query = "SELECT SUM(total) as total_dia FROM vendas WHERE DATE(data_venda) = '$data'";
$total_dia = $mysqli->query($query)->fetch_assoc()['total_dia'] ?? 0;
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Relatório Diário - Mercearia Excelência</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/relatorio_diario.css">
    <link rel="stylesheet" href="css/index.css">
    <link rel="stylesheet" href="css/mobile.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container">
        <h1>Relatório Diário</h1>
        
        <div class="report-header">
            <form method="GET" class="date-selector">
                <label for="data">Selecione a data:</label>
                <input type="date" id="data" name="data" value="<?= $data ?>" max="<?= date('Y-m-d') ?>">
                <button type="submit" class="btn btn-primary">Filtrar</button>
            </form>
            
            <div class="summary-card">
                <h3>Total do Dia: <?= number_format($total_dia, 2, ',', '.') ?> MZN</h3>
                <p><?= count($vendas) ?> vendas realizadas</p>
            </div>
        </div>
        
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Produtos</th>
                        <th>Data/Hora</th>
                        <th>Cliente</th>
                        <th>Vendedor</th>
                        <th>Valor</th>
                        <th>Pagamento</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($vendas)): ?>
                    <tr>
                        <td colspan="8" class="text-center">Nenhuma venda registrada neste dia</td>
                    </tr>
                    <?php else: ?>
                        <?php foreach ($vendas as $venda): ?>
                        <tr>
                            <td><?= $venda['id'] ?></td>
                            <td><?= $venda['produtos'] ?? 'Nenhum produto' ?></td>
                            <td><?= date('d/m/Y H:i', strtotime($venda['data_venda'])) ?></td>
                            <td><?= $venda['cliente'] ?? 'Cliente não identificado' ?></td>
                            <td><?= $venda['vendedor'] ?></td>
                            <td><?= number_format($venda['total'], 2, ',', '.') ?> MZN</td>
                            <td><?= ucfirst(str_replace('_', ' ', $venda['forma_pagamento'])) ?></td>
                            <td>
                                <a href="detalhes_venda.php?id=<?= $venda['id'] ?>" class="btn btn-sm btn-secondary">
                                    <i class="fas fa-eye"></i> Detalhes
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        
        <div class="print-actions">
            <button onclick="window.print()" class="btn btn-primary btn-icon">
                <i class="fas fa-print"></i> Imprimir Relatório
            </button>
            <a href="exportar_relatorio.php?data=<?= $data ?>" class="btn btn-secondary btn-icon">
                <i class="fas fa-file-export"></i> Exportar para Excel
            </a>
        </div>
    </div>
    
    <?php include 'includes/footer.php'; ?>
</body>
</html>