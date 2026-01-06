<?php
session_start();
include 'db.php';

if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit();
}

$venda_id = $_GET['id'] ?? null;

if (!$venda_id) {
    header("Location: vendas.php");
    exit();
}

// Buscar dados da venda
$query = "SELECT 
            v.*,
            c.nome as cliente_nome,
            c.email as cliente_email,
            c.telefone as cliente_telefone,
            c.celular as cliente_celular,
            u.nome as vendedor_nome,
            u.email as vendedor_email,
            -- Calcular total_final se não existir no banco
            (v.total - COALESCE(v.desconto, 0) + COALESCE(v.acrescimo, 0)) as total_final
          FROM vendas v
          LEFT JOIN clientes c ON v.cliente_id = c.id
          LEFT JOIN usuarios u ON v.usuario_id = u.id
          WHERE v.id = ?";

$stmt = $mysqli->prepare($query);
$stmt->bind_param("i", $venda_id);
$stmt->execute();
$result = $stmt->get_result();
$venda = $result->fetch_assoc();

if (!$venda) {
    $_SESSION['erro'] = "Venda não encontrada.";
    header("Location: vendas.php");
    exit();
}

// Buscar itens da venda - CORRIGIDO: usar itens_venda em vez de venda_detalhes
$query = "SELECT 
            iv.*,
            p.nome as produto_nome,
            p.codigo_barras,
            p.unidade_medida,
            cat.nome as categoria_nome
          FROM itens_venda iv
          JOIN produtos p ON iv.produto_id = p.id
          LEFT JOIN categorias cat ON p.categoria_id = cat.id
          WHERE iv.venda_id = ?
          ORDER BY iv.id";

$stmt = $mysqli->prepare($query);
$stmt->bind_param("i", $venda_id);
$stmt->execute();
$itens = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Calcular totais
$total_itens = 0;
$total_quantidade = 0;
foreach ($itens as $item) {
    $total_itens++;
    $total_quantidade += $item['quantidade'];
}

// Função para formatar status
function getStatusBadge($status) {
    $badges = [
        'pendente' => 'warning',
        'concluida' => 'success',
        'cancelada' => 'danger',
        'reembolsada' => 'info'
    ];
    
    $cores = [
        'pendente' => '#f9ab00',
        'concluida' => '#34a853',
        'cancelada' => '#ea4335',
        'reembolsada' => '#4285f4'
    ];
    
    return [
        'classe' => $badges[$status] ?? 'secondary',
        'cor' => $cores[$status] ?? '#5f6368',
        'texto' => ucfirst($status)
    ];
}

// Função para formatar forma de pagamento - CORRIGIDO
function getFormaPagamento($forma) {
    $formas = [
        'dinheiro' => 'Dinheiro',
        'cartao_credito' => 'Cartão de Crédito',
        'cartao_debito' => 'Cartão de Débito',
        'transferencia' => 'Transferência',
        'multicaixa' => 'Multicaixa',
        'multicaixo' => 'Multicaixa', // compatibilidade
        'cheque' => 'Cheque',
        'outro' => 'Outro'
    ];
    
    return $formas[$forma] ?? ucfirst(str_replace('_', ' ', $forma));
}

// Calcular total final se não veio do banco
if (!isset($venda['total_final']) || $venda['total_final'] == 0) {
    $venda['total_final'] = $venda['total'] - ($venda['desconto'] ?? 0) + ($venda['acrescimo'] ?? 0);
}
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detalhes da Venda - Sistema de Caixa</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="css/cadastrar_cliente.css">
    <style>
        .invoice-container {
            max-width: 1000px;
            margin: 0 auto;
            background: white;
            border-radius: var(--border-radius-lg);
            box-shadow: var(--shadow-lg);
            overflow: hidden;
        }

        .invoice-header {
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            color: white;
            padding: 2rem;
            text-align: center;
        }

        .invoice-header h1 {
            margin: 0 0 0.5rem 0;
            font-size: 2rem;
        }

        .invoice-header .invoice-number {
            font-size: 1.2rem;
            opacity: 0.9;
        }

        .invoice-body {
            padding: 2rem;
        }

        .invoice-section {
            margin-bottom: 2rem;
        }

        .invoice-section:last-child {
            margin-bottom: 0;
        }

        .section-title {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid var(--border-light);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
        }

        .info-card {
            background: var(--bg-secondary);
            padding: 1.5rem;
            border-radius: var(--border-radius);
            border-left: 4px solid var(--primary-color);
        }

        .info-label {
            font-size: 0.8rem;
            color: var(--text-secondary);
            font-weight: 600;
            margin-bottom: 0.5rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .info-value {
            font-size: 1rem;
            color: var(--text-primary);
            font-weight: 600;
        }

        .status-badge {
            display: inline-block;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .items-table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            border-radius: var(--border-radius);
            overflow: hidden;
            box-shadow: var(--shadow-sm);
        }

        .items-table th {
            background: var(--bg-secondary);
            padding: 1rem;
            text-align: left;
            font-weight: 600;
            color: var(--text-secondary);
            font-size: 0.9rem;
            border-bottom: 1px solid var(--border-light);
        }

        .items-table td {
            padding: 1rem;
            border-bottom: 1px solid var(--border-light);
            font-size: 0.9rem;
        }

        .items-table tr:last-child td {
            border-bottom: none;
        }

        .items-table tr:hover {
            background: var(--bg-tertiary);
        }

        .text-right {
            text-align: right;
        }

        .text-center {
            text-align: center;
        }

        .total-section {
            background: var(--bg-secondary);
            padding: 1.5rem;
            border-radius: var(--border-radius);
            margin-top: 1.5rem;
        }

        .total-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.5rem 0;
            border-bottom: 1px solid var(--border-light);
        }

        .total-row:last-child {
            border-bottom: none;
            font-weight: 700;
            font-size: 1.1rem;
            color: var(--primary-color);
        }

        .total-label {
            color: var(--text-secondary);
        }

        .total-value {
            font-weight: 600;
        }

        .action-buttons {
            display: flex;
            gap: 1rem;
            justify-content: center;
            margin-top: 2rem;
            padding-top: 2rem;
            border-top: 1px solid var(--border-light);
        }

        .empty-state {
            text-align: center;
            padding: 3rem;
            color: var(--text-light);
        }

        .empty-state i {
            font-size: 3rem;
            margin-bottom: 1rem;
            color: var(--border-light);
        }

        .customer-info {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 1rem;
        }

        .customer-avatar {
            width: 60px;
            height: 60px;
            background: var(--primary-color);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: white;
            flex-shrink: 0;
        }

        .customer-details {
            flex: 1;
        }

        .customer-name {
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 0.25rem;
        }

        .customer-contact {
            color: var(--text-secondary);
            font-size: 0.9rem;
        }

        @media print {
            .action-buttons {
                display: none;
            }
            
            .page-header {
                display: none;
            }
            
            body {
                background: white;
                padding: 0;
            }
            
            .container {
                max-width: none;
                margin: 0;
            }
            
            .invoice-container {
                box-shadow: none;
                border-radius: 0;
            }
        }

        @media (max-width: 768px) {
            .invoice-body {
                padding: 1rem;
            }
            
            .info-grid {
                grid-template-columns: 1fr;
            }
            
            .items-table {
                font-size: 0.8rem;
            }
            
            .items-table th,
            .items-table td {
                padding: 0.5rem;
            }
            
            .action-buttons {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="page-header">
            <div class="header-content">
                <h1><i class="fas fa-receipt"></i> Detalhes da Venda</h1>
                <p class="page-subtitle">Visualize os detalhes completos da venda #<?= str_pad($venda_id, 6, '0', STR_PAD_LEFT) ?></p>
            </div>
            <div class="header-actions">
                <a href="vendas.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Voltar às Vendas
                </a>
                <?php if ($venda['cliente_id']): ?>
                <a href="historico_cliente.php?id=<?= $venda['cliente_id'] ?>" class="btn btn-outline">
                    <i class="fas fa-user"></i> Ver Cliente
                </a>
                <?php endif; ?>
                <button onclick="window.print()" class="btn btn-outline">
                    <i class="fas fa-print"></i> Imprimir
                </button>
                <button onclick="exportToPDF()" class="btn btn-primary">
                    <i class="fas fa-download"></i> Exportar PDF
                </button>
            </div>
        </div>

        <!-- Container da Nota -->
        <div class="invoice-container">
            <!-- Cabeçalho -->
            <div class="invoice-header">
                <h1><i class="fas fa-store"></i> Mercearia & Estoque</h1>
                <div class="invoice-number">Venda #<?= str_pad($venda_id, 6, '0', STR_PAD_LEFT) ?></div>
                <div style="margin-top: 1rem; opacity: 0.9;">
                    <?= date('d/m/Y H:i', strtotime($venda['data_venda'])) ?>
                </div>
            </div>

            <!-- Corpo -->
            <div class="invoice-body">
                <!-- Informações da Venda -->
                <div class="invoice-section">
                    <div class="section-title">
                        <i class="fas fa-info-circle"></i> Informações da Venda
                    </div>
                    <div class="info-grid">
                        <div class="info-card">
                            <div class="info-label">Status</div>
                            <div class="info-value">
                                <?php $status = getStatusBadge($venda['status']); ?>
                                <span class="status-badge" style="background: <?= $status['cor'] ?>; color: white;">
                                    <?= $status['texto'] ?>
                                </span>
                            </div>
                        </div>
                        
                        <div class="info-card">
                            <div class="info-label">Forma de Pagamento</div>
                            <div class="info-value">
                                <i class="fas fa-credit-card"></i>
                                <?= getFormaPagamento($venda['forma_pagamento']) ?>
                            </div>
                        </div>
                        
                        <div class="info-card">
                            <div class="info-label">Vendedor</div>
                            <div class="info-value">
                                <i class="fas fa-user-tie"></i>
                                <?= htmlspecialchars($venda['vendedor_nome']) ?>
                            </div>
                        </div>
                        
                        <div class="info-card">
                            <div class="info-label">Data e Hora</div>
                            <div class="info-value">
                                <i class="fas fa-calendar-alt"></i>
                                <?= date('d/m/Y H:i', strtotime($venda['data_venda'])) ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Informações do Cliente -->
                <?php if ($venda['cliente_nome']): ?>
                <div class="invoice-section">
                    <div class="section-title">
                        <i class="fas fa-user"></i> Informações do Cliente
                    </div>
                    <div class="customer-info">
                        <div class="customer-avatar">
                            <i class="fas fa-user"></i>
                        </div>
                        <div class="customer-details">
                            <div class="customer-name"><?= htmlspecialchars($venda['cliente_nome']) ?></div>
                            <div class="customer-contact">
                                <?php if ($venda['cliente_email']): ?>
                                <i class="fas fa-envelope"></i> <?= htmlspecialchars($venda['cliente_email']) ?>
                                <?php endif; ?>
                                
                                <?php if ($venda['cliente_telefone'] || $venda['cliente_celular']): ?>
                                <br><i class="fas fa-phone"></i> 
                                <?= $venda['cliente_celular'] ?: $venda['cliente_telefone'] ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <?php else: ?>
                <div class="invoice-section">
                    <div class="section-title">
                        <i class="fas fa-user"></i> Cliente
                    </div>
                    <div class="info-card">
                        <div class="info-value">
                            <i class="fas fa-user-slash"></i> Venda sem cliente cadastrado
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Itens da Venda -->
                <div class="invoice-section">
                    <div class="section-title">
                        <i class="fas fa-shopping-cart"></i> Itens da Venda
                    </div>
                    
                    <?php if (empty($itens)): ?>
                        <div class="empty-state">
                            <i class="fas fa-shopping-cart"></i>
                            <h3>Nenhum item encontrado</h3>
                            <p>Esta venda não contém itens.</p>
                        </div>
                    <?php else: ?>
                        <table class="items-table">
                            <thead>
                                <tr>
                                    <th>Item</th>
                                    <th>Produto</th>
                                    <th class="text-center">Quantidade</th>
                                    <th class="text-right">Preço Unit.</th>
                                    <th class="text-right">Desconto</th>
                                    <th class="text-right">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($itens as $index => $item): ?>
                                <tr>
                                    <td><?= $index + 1 ?></td>
                                    <td>
                                        <strong><?= htmlspecialchars($item['produto_nome']) ?></strong>
                                        <?php if ($item['codigo_barras']): ?>
                                        <br><small class="text-muted">Cód: <?= $item['codigo_barras'] ?></small>
                                        <?php endif; ?>
                                        <?php if ($item['categoria_nome']): ?>
                                        <br><small class="text-muted">Categoria: <?= $item['categoria_nome'] ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <?= number_format($item['quantidade'], 2, ',', '.') ?>
                                        <small><?= $item['unidade_medida'] ?></small>
                                    </td>
                                    <td class="text-right">MZN <?= number_format($item['preco_unitario'], 2, ',', '.') ?></td>
                                    <td class="text-right">MZN <?= number_format($item['desconto'], 2, ',', '.') ?></td>
                                    <td class="text-right"><strong>MZN <?= number_format($item['subtotal'], 2, ',', '.') ?></strong></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>

                        <!-- Totais -->
                        <div class="total-section">
                            <div class="total-row">
                                <span class="total-label">Subtotal:</span>
                                <span class="total-value">MZN <?= number_format($venda['total'], 2, ',', '.') ?></span>
                            </div>
                            
                            <?php if (($venda['desconto'] ?? 0) > 0): ?>
                            <div class="total-row">
                                <span class="total-label">Desconto:</span>
                                <span class="total-value" style="color: var(--success-color);">
                                    - MZN <?= number_format($venda['desconto'], 2, ',', '.') ?>
                                </span>
                            </div>
                            <?php endif; ?>
                            
                            <?php if (($venda['acrescimo'] ?? 0) > 0): ?>
                            <div class="total-row">
                                <span class="total-label">Acréscimo:</span>
                                <span class="total-value" style="color: var(--warning-color);">
                                    + MZN <?= number_format($venda['acrescimo'], 2, ',', '.') ?>
                                </span>
                            </div>
                            <?php endif; ?>
                            
                            <div class="total-row">
                                <span class="total-label">Total Final:</span>
                                <span class="total-value">MZN <?= number_format($venda['total_final'], 2, ',', '.') ?></span>
                            </div>
                            
                            <div class="total-row" style="margin-top: 1rem; padding-top: 1rem; border-top: 2px solid var(--border-light);">
                                <span class="total-label">Resumo:</span>
                                <span class="total-value">
                                    <?= $total_itens ?> itens • 
                                    <?= number_format($total_quantidade, 2, ',', '.') ?> unidades
                                </span>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Observações -->
                <?php if ($venda['observacoes']): ?>
                <div class="invoice-section">
                    <div class="section-title">
                        <i class="fas fa-comment"></i> Observações
                    </div>
                    <div class="info-card">
                        <div class="info-value">
                            <?= nl2br(htmlspecialchars($venda['observacoes'])) ?>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Ações -->
                <div class="action-buttons">
                    <a href="vendas.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Voltar às Vendas
                    </a>
                    <button onclick="window.print()" class="btn btn-outline">
                        <i class="fas fa-print"></i> Imprimir
                    </button>
                    <button onclick="exportToPDF()" class="btn btn-primary">
                        <i class="fas fa-download"></i> Exportar PDF
                    </button>
                    
                    <?php if ($venda['status'] == 'pendente'): ?>
                    <button onclick="concluirVenda(<?= $venda_id ?>)" class="btn btn-success">
                        <i class="fas fa-check"></i> Concluir Venda
                    </button>
                    <?php endif; ?>
                    
                    <?php if ($venda['status'] == 'concluida'): ?>
                    <button onclick="cancelarVenda(<?= $venda_id ?>)" class="btn btn-danger">
                        <i class="fas fa-times"></i> Cancelar Venda
                    </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script>
        function exportToPDF() {
            // Em produção, implementaria geração de PDF via servidor
            alert('Funcionalidade de exportação PDF será implementada em breve!');
            // window.location.href = 'exportar_pdf_venda.php?id=<?= $venda_id ?>';
        }

        function concluirVenda(vendaId) {
            if (confirm('Tem certeza que deseja concluir esta venda?')) {
                fetch('concluir_venda.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({ venda_id: vendaId })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Venda concluída com sucesso!');
                        location.reload();
                    } else {
                        alert('Erro ao concluir venda: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Erro ao concluir venda.');
                });
            }
        }

        function cancelarVenda(vendaId) {
            const motivo = prompt('Digite o motivo do cancelamento:');
            if (motivo !== null && motivo.trim() !== '') {
                if (confirm('Tem certeza que deseja cancelar esta venda?\nEsta ação não pode ser desfeita.')) {
                    fetch('cancelar_venda.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify({ 
                            venda_id: vendaId,
                            motivo: motivo 
                        })
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            alert('Venda cancelada com sucesso!');
                            location.reload();
                        } else {
                            alert('Erro ao cancelar venda: ' + data.message);
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        alert('Erro ao cancelar venda.');
                    });
                }
            }
        }

        // Adicionar estilo de impressão
        const printStyles = `
            @media print {
                body * {
                    visibility: hidden;
                }
                .invoice-container, .invoice-container * {
                    visibility: visible;
                }
                .invoice-container {
                    position: absolute;
                    left: 0;
                    top: 0;
                    width: 100%;
                    box-shadow: none;
                    border-radius: 0;
                }
                .action-buttons {
                    display: none !important;
                }
            }
        `;

        const styleSheet = document.createElement('style');
        styleSheet.textContent = printStyles;
        document.head.appendChild(styleSheet);
    </script>
</body>
</html>