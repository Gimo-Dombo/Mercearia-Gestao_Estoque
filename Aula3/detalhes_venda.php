<?php
session_start();
include 'db.php';
/*
if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit();
}
    */

if (!isset($_GET['id'])) {
    header("Location: vendas.php");
    exit();
}

$venda_id = $_GET['id'];

// Buscar informações da venda
$query = "SELECT v.*, u.nome as vendedor, c.nome as cliente, c.telefone, c.email 
          FROM vendas v 
          JOIN usuarios u ON v.usuario_id = u.id 
          LEFT JOIN clientes c ON v.cliente_id = c.id 
          WHERE v.id = ?";
$stmt = $mysqli->prepare($query);
$stmt->bind_param("i", $venda_id);
$stmt->execute();
$result = $stmt->get_result();
$venda = $result->fetch_assoc();
$stmt->close();

if (!$venda) {
    header("Location: vendas.php");
    exit();
}

// Buscar itens da venda
$query = "SELECT iv.*, p.nome as produto_nome, p.codigo_barras 
          FROM itens_venda iv 
          JOIN produtos p ON iv.produto_id = p.id 
          WHERE iv.venda_id = ?";
$stmt = $mysqli->prepare($query);
$stmt->bind_param("i", $venda_id);
$stmt->execute();
$itens = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detalhes da Venda #<?= $venda_id ?> - Mercearia Excelência</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/detalhes_venda.css">
    <link rel="stylesheet" href="css/index.css">
    <link rel="stylesheet" href="css/mobile.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container">
        <div class="venda-header">
            <h1>Venda #<?= $venda_id ?></h1>
            <div class="venda-meta">
                <span class="venda-date"><?= date('d/m/Y H:i', strtotime($venda['data_venda'])) ?></span>
                <span class="venda-status">Concluída</span>
            </div>
        </div>
        
        <div class="venda-details-grid">
            <div class="venda-info-card">
                <h2><i class="fas fa-info-circle"></i> Informações da Venda</h2>
                <div class="info-grid">
                    <div class="info-item">
                        <span class="info-label">Vendedor:</span>
                        <span class="info-value"><?= $venda['vendedor'] ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Cliente:</span>
                        <span class="info-value"><?= $venda['cliente'] ?? 'Cliente não identificado' ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Forma de Pagamento:</span>
                        <span class="info-value"><?= ucfirst(str_replace('_', ' ', $venda['forma_pagamento'])) ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Total:</span>
                        <span class="info-value total-price"><?= number_format($venda['total'], 2, ',', '.') ?> MZN</span>
                    </div>
                </div>
                
                <?php if ($venda['observacoes']): ?>
                <div class="venda-observacoes">
                    <h3>Observações:</h3>
                    <p><?= $venda['observacoes'] ?></p>
                </div>
                <?php endif; ?>
            </div>
            
            <?php if ($venda['cliente']): ?>
            <div class="cliente-info-card">
                <h2><i class="fas fa-user"></i> Informações do Cliente</h2>
                <div class="info-grid">
                    <div class="info-item">
                        <span class="info-label">Nome:</span>
                        <span class="info-value"><?= $venda['cliente'] ?></span>
                    </div>
                    <?php if ($venda['telefone']): ?>
                    <div class="info-item">
                        <span class="info-label">Telefone:</span>
                        <span class="info-value"><?= $venda['telefone'] ?></span>
                    </div>
                    <?php endif; ?>
                    <?php if ($venda['email']): ?>
                    <div class="info-item">
                        <span class="info-label">Email:</span>
                        <span class="info-value"><?= $venda['email'] ?></span>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
        
        <div class="itens-venda-card">
            <h2><i class="fas fa-boxes"></i> Itens da Venda</h2>
            <table class="itens-table">
                <thead>
                    <tr>
                        <th>Produto</th>
                        <th>Código</th>
                        <th>Quantidade</th>
                        <th>Preço Unitário</th>
                        <th>Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($itens as $item): ?>
                    <tr>
                        <td><?= $item['produto_nome'] ?></td>
                        <td><?= $item['codigo_barras'] ?? 'N/A' ?></td>
                        <td><?= $item['quantidade'] ?></td>
                        <td><?= number_format($item['preco_unitario'], 2, ',', '.') ?> MZN</td>
                        <td><?= number_format($item['subtotal'], 2, ',', '.') ?> MZN</td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="4" class="text-right">Total:</td>
                        <td class="total-price"><?= number_format($venda['total'], 2, ',', '.') ?> MZN</td>
                    </tr>
                    <?php if ($venda['desconto'] > 0): ?>
                    <tr>
                        <td colspan="4" class="text-right">Desconto:</td>
                        <td class="discount">-<?= number_format($venda['desconto'], 2, ',', '.') ?> MZN</td>
                    </tr>
                    <tr>
                        <td colspan="4" class="text-right">Total Final:</td>
                        <td class="total-price"><?= number_format($venda['total'] - $venda['desconto'], 2, ',', '.') ?> MZN</td>
                    </tr>
                    <?php endif; ?>
                </tfoot>
            </table>
        </div>
        
        <div class="venda-actions">
            <button onclick="window.print()" class="btn btn-primary btn-icon">
                <i class="fas fa-print"></i> Imprimir
            </button>
            <a href="vendas.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Voltar para Vendas
            </a>
        </div>
    </div>
    
    <?php include 'includes/footer.php'; ?>
    
    <style>
    @media print {
        body * {
            visibility: hidden;
        }
        .container, .container * {
            visibility: visible;
        }
        .container {
            position: absolute;
            left: 0;
            top: 0;
            width: 100%;
        }
        .venda-actions {
            display: none;
        }
    }
    </style>
</body>
</html>