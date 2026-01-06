<?php
// recibo.php
session_start();
require_once 'db.php';

// Verificar se o usuário está logado
if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit();
}

// Obter ID da venda
$venda_id = $_GET['venda_id'] ?? 0;
if (!$venda_id) {
    die("Venda não especificada.");
}

// Buscar dados da venda
$sql_venda = "SELECT v.*, u.nome as vendedor, c.nome as cliente_nome, 
                     c.telefone as cliente_telefone, c.email as cliente_email,
                     c.cpf as cliente_cpf, c.endereco as cliente_endereco,
                     cx.id as caixa_id, cx.data_abertura, cx.data_fechamento
              FROM vendas v
              LEFT JOIN usuarios u ON v.usuario_id = u.id
              LEFT JOIN clientes c ON v.cliente_id = c.id
              LEFT JOIN caixa cx ON v.caixa_id = cx.id
              WHERE v.id = ?";
$stmt_venda = $mysqli->prepare($sql_venda);
$stmt_venda->bind_param("i", $venda_id);
$stmt_venda->execute();
$venda = $stmt_venda->get_result()->fetch_assoc();

if (!$venda) {
    die("Venda não encontrada.");
}

// Buscar itens da venda
$sql_itens = "SELECT i.*, p.nome as produto_nome, p.codigo_barras
             FROM itens_venda i
             LEFT JOIN produtos p ON i.produto_id = p.id
             WHERE i.venda_id = ?";
$stmt_itens = $mysqli->prepare($sql_itens);
$stmt_itens->bind_param("i", $venda_id);
$stmt_itens->execute();
$itens_venda = $stmt_itens->get_result()->fetch_all(MYSQLI_ASSOC);

// Buscar dados da empresa
$sql_config = "SELECT * FROM configuracoes LIMIT 1";
$config = $mysqli->query($sql_config)->fetch_assoc();

$nome_empresa = $config['nome_mercearia'] ?? 'Mercearia Sistema';
$telefone_empresa = $config['telefone'] ?? '';
$endereco_empresa = $config['endereco'] ?? '';
$moeda = $config['moeda'] ?? 'MZN';

// Formatar valores monetários
function formatarMoeda($valor, $moeda = 'MZN') {
    return number_format($valor, 2, ',', '.') . ' ' . $moeda;
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recibo - Venda #<?php echo $venda_id; ?></title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Courier New', monospace;
        }
        
        body {
            background-color: #f5f5f5;
            color: #000;
            padding: 20px;
        }
        
        .recibo-container {
            max-width: 80mm;
            margin: 0 auto;
            background: white;
            padding: 15px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        
        .header {
            text-align: center;
            margin-bottom: 15px;
            padding-bottom: 15px;
            border-bottom: 1px dashed #000;
        }
        
        .empresa-nome {
            font-size: 16px;
            font-weight: bold;
            margin-bottom: 5px;
            text-transform: uppercase;
        }
        
        .empresa-info {
            font-size: 10px;
            margin-bottom: 3px;
        }
        
        .recibo-titulo {
            font-size: 14px;
            font-weight: bold;
            text-align: center;
            margin: 10px 0;
            text-transform: uppercase;
        }
        
        .recibo-info {
            font-size: 10px;
            margin-bottom: 8px;
        }
        
        .recibo-info strong {
            display: inline-block;
            width: 80px;
        }
        
        .itens-table {
            width: 100%;
            border-collapse: collapse;
            margin: 10px 0;
            font-size: 10px;
        }
        
        .itens-table th {
            text-align: left;
            border-bottom: 1px dashed #000;
            padding: 3px 0;
        }
        
        .itens-table td {
            padding: 2px 0;
            border-bottom: 1px dotted #ccc;
        }
        
        .itens-table .descricao {
            width: 60%;
        }
        
        .itens-table .quantidade {
            width: 15%;
            text-align: right;
        }
        
        .itens-table .valor {
            width: 25%;
            text-align: right;
        }
        
        .totais {
            margin-top: 10px;
            font-size: 11px;
        }
        
        .total-line {
            display: flex;
            justify-content: space-between;
            margin-bottom: 3px;
        }
        
        .total-final {
            font-weight: bold;
            font-size: 12px;
            border-top: 1px dashed #000;
            padding-top: 5px;
            margin-top: 5px;
        }
        
        .pagamento-info {
            margin-top: 10px;
            font-size: 10px;
            padding-top: 10px;
            border-top: 1px dashed #000;
        }
        
        .footer {
            text-align: center;
            margin-top: 20px;
            padding-top: 10px;
            border-top: 1px dashed #000;
            font-size: 9px;
        }
        
        .assinatura {
            margin-top: 30px;
            text-align: center;
            font-size: 10px;
        }
        
        .linha-assinatura {
            border-top: 1px solid #000;
            width: 80%;
            margin: 0 auto;
            padding-top: 5px;
        }
        
        .barcode {
            text-align: center;
            margin: 10px 0;
            font-family: 'Libre Barcode 39', cursive;
            font-size: 24px;
        }
        
        @media print {
            body {
                background: white;
                padding: 0;
            }
            
            .recibo-container {
                box-shadow: none;
                width: 80mm;
            }
            
            .no-print {
                display: none;
            }
        }
        
        .print-buttons {
            text-align: center;
            margin: 20px auto;
            max-width: 80mm;
        }
        
        .btn-print {
            background: #007bff;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            margin: 5px;
        }
        
        .btn-back {
            background: #6c757d;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            text-decoration: none;
            display: inline-block;
        }
    </style>
</head>
<body>
    <div class="print-buttons no-print">
        <button onclick="window.print()" class="btn-print">
            🖨️ Imprimir Recibo
        </button>
        <a href="vendas.php?acao=detalhes&id=<?php echo $venda_id; ?>" class="btn-back">
            ↩️ Voltar
        </a>
    </div>
    
    <div class="recibo-container">
        <div class="header">
            <div class="empresa-nome"><?php echo htmlspecialchars($nome_empresa); ?></div>
            <?php if (!empty($endereco_empresa)): ?>
                <div class="empresa-info"><?php echo htmlspecialchars($endereco_empresa); ?></div>
            <?php endif; ?>
            <?php if (!empty($telefone_empresa)): ?>
                <div class="empresa-info">Tel: <?php echo htmlspecialchars($telefone_empresa); ?></div>
            <?php endif; ?>
        </div>
        
        <div class="recibo-titulo">RECIBO DE VENDA</div>
        
        <div class="recibo-info">
            <strong>Nº Venda:</strong> #<?php echo $venda_id; ?>
        </div>
        
        <div class="recibo-info">
            <strong>Data:</strong> <?php echo date('d/m/Y H:i', strtotime($venda['data_venda'])); ?>
        </div>
        
        <div class="recibo-info">
            <strong>Vendedor:</strong> <?php echo htmlspecialchars($venda['vendedor']); ?>
        </div>
        
        <?php if (!empty($venda['cliente_nome'])): ?>
            <div class="recibo-info">
                <strong>Cliente:</strong> <?php echo htmlspecialchars($venda['cliente_nome']); ?>
            </div>
            <?php if (!empty($venda['cliente_cpf'])): ?>
                <div class="recibo-info">
                    <strong>CPF:</strong> <?php echo htmlspecialchars($venda['cliente_cpf']); ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
        
        <table class="itens-table">
            <thead>
                <tr>
                    <th class="descricao">Descrição</th>
                    <th class="quantidade">Qtd</th>
                    <th class="valor">Valor</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($itens_venda as $item): ?>
                    <tr>
                        <td class="descricao"><?php echo htmlspecialchars($item['produto_nome']); ?></td>
                        <td class="quantidade"><?php echo $item['quantidade']; ?></td>
                        <td class="valor"><?php echo formatarMoeda($item['preco_unitario'], $moeda); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        
        <div class="totais">
            <div class="total-line">
                <span>Subtotal:</span>
                <span><?php echo formatarMoeda($venda['total'], $moeda); ?></span>
            </div>
            
            <?php if ($venda['desconto'] > 0): ?>
                <div class="total-line">
                    <span>Desconto:</span>
                    <span>-<?php echo formatarMoeda($venda['desconto'], $moeda); ?></span>
                </div>
            <?php endif; ?>
            
            <?php if ($venda['taxa_entrega'] > 0): ?>
                <div class="total-line">
                    <span>Taxa Entrega:</span>
                    <span>+<?php echo formatarMoeda($venda['taxa_entrega'], $moeda); ?></span>
                </div>
            <?php endif; ?>
            
            <div class="total-line total-final">
                <span>TOTAL:</span>
                <span><?php echo formatarMoeda($venda['valor_final'], $moeda); ?></span>
            </div>
        </div>
        
        <div class="pagamento-info">
            <div><strong>Método de Pagamento:</strong> <?php echo ucfirst(str_replace('_', ' ', $venda['metodo_pagamento'])); ?></div>
            <div><strong>Status:</strong> <?php echo ucfirst($venda['status']); ?></div>
        </div>
        
        <div class="barcode">
            *<?php echo str_pad($venda_id, 8, '0', STR_PAD_LEFT); ?>*
        </div>
        
        <div class="footer">
            <div>Obrigado pela preferência!</div>
            <div>Volte sempre!</div>
            <div><?php echo date('d/m/Y H:i:s'); ?></div>
        </div>
        
        <div class="assinatura">
            <div class="linha-assinatura"></div>
            <div>Assinatura do Responsável</div>
        </div>
    </div>

    <script>
    // Auto-print when opened in a new window
    if (window.opener) {
        window.print();
    }
    
    // Close window after print
    window.onafterprint = function() {
        if (window.opener) {
            window.close();
        }
    };
    </script>
</body>
</html>