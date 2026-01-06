<?php
session_start();
include 'db.php';

if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit();
}

$venda_id = $_GET['id'] ?? ($_SESSION['venda_sucesso']['id'] ?? null);
$venda = null;
$itens_venda = [];
$cliente = null;

if ($venda_id) {
    // Buscar dados da venda - incluindo colunas opcionais com COALESCE para valores nulos
    $query = "SELECT 
                v.*, 
                u.nome as vendedor, 
                c.nome as cliente_nome, 
                c.email as cliente_email, 
                c.telefone as cliente_telefone, 
                cx.valor_inicial,
                COALESCE(v.acrescimo, 0) as acrescimo,
                COALESCE(v.desconto, 0) as desconto,
                COALESCE(v.observacoes, '') as observacoes
              FROM vendas_temp v 
              JOIN usuarios u ON v.usuario_id = u.id 
              LEFT JOIN clientes c ON v.cliente_id = c.id
              JOIN caixas cx ON v.caixa_id = cx.id
              WHERE v.id = ?";
    $stmt = $mysqli->prepare($query);
    $stmt->bind_param("i", $venda_id);
    $stmt->execute();
    $venda = $stmt->get_result()->fetch_assoc();

    if ($venda) {
        // Buscar itens da venda
        $query = "SELECT iv.*, p.nome as produto_nome, p.codigo_barras
                 FROM itens_venda iv 
                 JOIN produtos p ON iv.produto_id = p.id 
                 WHERE iv.venda_id = ?";
        $stmt = $mysqli->prepare($query);
        $stmt->bind_param("i", $venda_id);
        $stmt->execute();
        $itens_venda = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }
}

// Se não encontrar venda, redirecionar
if (!$venda) {
    header("Location: dashboard.php");
    exit();
}

// Configurações da empresa
$query = "SELECT * FROM configuracoes LIMIT 1";
$configuracoes_result = $mysqli->query($query);
$configuracoes = $configuracoes_result ? $configuracoes_result->fetch_assoc() : [];

// Inicializar valores padrão para evitar erros
$venda['acrescimo'] = $venda['acrescimo'] ?? 0;
$venda['desconto'] = $venda['desconto'] ?? 0;
$venda['observacoes'] = $venda['observacoes'] ?? '';

// Limpar sessão de venda sucesso após exibir
unset($_SESSION['venda_sucesso']);
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Comprovante de Venda - Sistema de Caixa</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Arial', sans-serif;
        }

        body {
            background: #f5f5f5;
            padding: 20px;
        }

        .container {
            max-width: 800px;
            margin: 0 auto;
        }

        .comprovante {
            background: white;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            overflow: hidden;
        }

        /* Header do Comprovante */
        .comprovante-header {
            background: linear-gradient(135deg, #1a73e8, #0d62d9);
            color: white;
            padding: 30px;
            text-align: center;
        }

        .empresa-info h1 {
            font-size: 24px;
            margin-bottom: 10px;
            font-weight: 600;
        }

        .empresa-info p {
            opacity: 0.9;
            font-size: 14px;
            margin-bottom: 5px;
        }

        .venda-info {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            padding: 25px;
            background: #f8f9fa;
            border-bottom: 2px dashed #dee2e6;
        }

        .info-item {
            text-align: center;
        }

        .info-label {
            font-size: 12px;
            color: #666;
            margin-bottom: 5px;
            text-transform: uppercase;
            font-weight: 500;
        }

        .info-value {
            font-size: 16px;
            font-weight: 600;
            color: #333;
        }

        /* Corpo do Comprovante */
        .comprovante-body {
            padding: 0;
        }

        .itens-table {
            width: 100%;
            border-collapse: collapse;
        }

        .itens-table th {
            background: #f8f9fa;
            padding: 15px 20px;
            text-align: left;
            font-weight: 600;
            color: #333;
            border-bottom: 2px solid #dee2e6;
            font-size: 13px;
            text-transform: uppercase;
        }

        .itens-table td {
            padding: 15px 20px;
            border-bottom: 1px solid #eee;
            font-size: 14px;
        }

        .item-quantidade {
            text-align: center;
            font-weight: 500;
        }

        .item-valor {
            text-align: right;
            font-weight: 500;
        }

        .item-total {
            text-align: right;
            font-weight: 600;
            color: #1a73e8;
        }

        /* Totais */
        .totais-section {
            padding: 25px;
            background: #f8f9fa;
            border-top: 2px dashed #dee2e6;
        }

        .total-line {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 8px 0;
            font-size: 14px;
        }

        .total-line.grand-total {
            border-top: 2px solid #dee2e6;
            margin-top: 10px;
            padding-top: 15px;
            font-size: 18px;
            font-weight: 700;
            color: #1a73e8;
        }

        .total-label {
            color: #666;
        }

        .total-value {
            font-weight: 600;
        }

        /* Footer do Comprovante */
        .comprovante-footer {
            padding: 25px;
            text-align: center;
            background: #f8f9fa;
            border-top: 2px dashed #dee2e6;
        }

        .agradecimento {
            font-size: 16px;
            font-weight: 600;
            color: #1a73e8;
            margin-bottom: 15px;
        }

        .contato-info {
            font-size: 12px;
            color: #666;
            line-height: 1.5;
            margin-bottom: 20px;
        }

        .qr-code {
            margin: 20px 0;
            padding: 15px;
            background: white;
            border-radius: 10px;
            display: inline-block;
        }

        .qr-code-placeholder {
            width: 120px;
            height: 120px;
            background: #f0f0f0;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #999;
            font-size: 12px;
            text-align: center;
        }

        /* Ações */
        .acoes-section {
            padding: 25px;
            text-align: center;
            background: white;
            border-top: 1px solid #eee;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 12px 25px;
            border: none;
            border-radius: 8px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            margin: 0 5px;
        }

        .btn-primary {
            background: #1a73e8;
            color: white;
        }

        .btn-primary:hover {
            background: #0d62d9;
            transform: translateY(-2px);
        }

        .btn-success {
            background: #34a853;
            color: white;
        }

        .btn-success:hover {
            background: #2d9248;
            transform: translateY(-2px);
        }

        .btn-secondary {
            background: #6c757d;
            color: white;
        }

        .btn-secondary:hover {
            background: #5a6268;
            transform: translateY(-2px);
        }

        /* Badges */
        .status-badge {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
        }

        .status-pago {
            background: #d4edda;
            color: #155724;
        }

        .status-pendente {
            background: #fff3cd;
            color: #856404;
        }

        /* Responsivo */
        @media (max-width: 768px) {
            .venda-info {
                grid-template-columns: 1fr;
                gap: 15px;
            }
            
            .itens-table {
                font-size: 12px;
            }
            
            .itens-table th,
            .itens-table td {
                padding: 10px 5px;
            }
            
            .acoes-section {
                display: flex;
                flex-direction: column;
                gap: 10px;
            }
            
            .btn {
                width: 100%;
                margin: 0;
            }
        }

        @media print {
            body {
                background: white;
                padding: 0;
            }
            
            .comprovante {
                box-shadow: none;
                border-radius: 0;
            }
            
            .acoes-section {
                display: none;
            }
            
            .btn {
                display: none;
            }
        }

        /* Efeitos visuais */
        .destaque {
            background: linear-gradient(135deg, #fff3cd, #ffeaa7);
            padding: 15px;
            border-radius: 8px;
            margin: 15px 0;
            text-align: center;
            border-left: 4px solid #f9ab00;
        }

        .codigo-barras {
            text-align: center;
            margin: 20px 0;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 8px;
        }

        .barcode {
            font-family: 'Courier New', monospace;
            font-size: 24px;
            letter-spacing: 2px;
            font-weight: bold;
        }

        .observacoes {
            background: #e8f0fe;
            padding: 15px;
            margin: 15px 0;
            border-radius: 8px;
            border-left: 4px solid #1a73e8;
        }

        .observacoes h4 {
            color: #1a73e8;
            margin-bottom: 8px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="comprovante">
            <!-- Header -->
            <div class="comprovante-header">
                <div class="empresa-info">
                    <h1><?php echo htmlspecialchars($configuracoes['nome_empresa'] ?? 'MINHA EMPRESA'); ?></h1>
                    <p><?php echo htmlspecialchars($configuracoes['endereco'] ?? 'Endereço não informado'); ?></p>
                    <p>
                        <?php if (!empty($configuracoes['telefone'])): ?>
                            Tel: <?php echo htmlspecialchars($configuracoes['telefone']); ?> | 
                        <?php endif; ?>
                        <?php if (!empty($configuracoes['email'])): ?>
                            Email: <?php echo htmlspecialchars($configuracoes['email']); ?>
                        <?php endif; ?>
                    </p>
                </div>
            </div>

            <!-- Informações da Venda -->
            <div class="venda-info">
                <div class="info-item">
                    <div class="info-label">Nº do Comprovante</div>
                    <div class="info-value">#<?php echo str_pad($venda['id'], 6, '0', STR_PAD_LEFT); ?></div>
                </div>
                <div class="info-item">
                    <div class="info-label">Data e Hora</div>
                    <div class="info-value"><?php echo date('d/m/Y H:i:s', strtotime($venda['data_venda'])); ?></div>
                </div>
                <div class="info-item">
                    <div class="info-label">Vendedor</div>
                    <div class="info-value"><?php echo htmlspecialchars($venda['vendedor']); ?></div>
                </div>
                <div class="info-item">
                    <div class="info-label">Status</div>
                    <div class="info-value">
                        <span class="status-badge status-<?php echo $venda['status_pagamento']; ?>">
                            <?php echo ucfirst($venda['status_pagamento']); ?>
                        </span>
                    </div>
                </div>
            </div>

            <!-- Informações do Cliente -->
            <?php if (!empty($venda['cliente_nome'])): ?>
            <div class="venda-info" style="background: #e8f0fe;">
                <div class="info-item">
                    <div class="info-label">Cliente</div>
                    <div class="info-value"><?php echo htmlspecialchars($venda['cliente_nome']); ?></div>
                </div>
                <?php if (!empty($venda['cliente_telefone'])): ?>
                <div class="info-item">
                    <div class="info-label">Telefone</div>
                    <div class="info-value"><?php echo htmlspecialchars($venda['cliente_telefone']); ?></div>
                </div>
                <?php endif; ?>
                <?php if (!empty($venda['cliente_email'])): ?>
                <div class="info-item">
                    <div class="info-label">E-mail</div>
                    <div class="info-value"><?php echo htmlspecialchars($venda['cliente_email']); ?></div>
                </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <!-- Observações -->
            <?php if (!empty($venda['observacoes'])): ?>
            <div class="observacoes">
                <h4><i class="fas fa-sticky-note"></i> Observações</h4>
                <p><?php echo htmlspecialchars($venda['observacoes']); ?></p>
            </div>
            <?php endif; ?>

            <!-- Corpo - Itens da Venda -->
            <div class="comprovante-body">
                <table class="itens-table">
                    <thead>
                        <tr>
                            <th width="5%">Qtd</th>
                            <th width="50%">Descrição</th>
                            <th width="20%">Valor Unit.</th>
                            <th width="25%">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($itens_venda as $item): ?>
                        <tr>
                            <td class="item-quantidade"><?php echo number_format($item['quantidade'], 3, ',', '.'); ?></td>
                            <td>
                                <strong><?php echo htmlspecialchars($item['produto_nome']); ?></strong>
                                <?php if (!empty($item['codigo_barras'])): ?>
                                <br><small style="color: #666;">Cód: <?php echo $item['codigo_barras']; ?></small>
                                <?php endif; ?>
                            </td>
                            <td class="item-valor">MZN <?php echo number_format($item['preco_unitario'], 2, ',', '.'); ?></td>
                            <td class="item-total">MZN <?php echo number_format($item['quantidade'] * $item['preco_unitario'], 2, ',', '.'); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Totais -->
            <div class="totais-section">
                <div class="total-line">
                    <span class="total-label">Subtotal:</span>
                    <span class="total-value">MZN <?php echo number_format($venda['total'], 2, ',', '.'); ?></span>
                </div>
                
                <?php if ($venda['desconto'] > 0): ?>
                <div class="total-line" style="color: #34a853;">
                    <span class="total-label">Desconto:</span>
                    <span class="total-value">- MZN <?php echo number_format($venda['desconto'], 2, ',', '.'); ?></span>
                </div>
                <?php endif; ?>

                <?php if ($venda['acrescimo'] > 0): ?>
                <div class="total-line" style="color: #ea4335;">
                    <span class="total-label">Acréscimo:</span>
                    <span class="total-value">+ MZN <?php echo number_format($venda['acrescimo'], 2, ',', '.'); ?></span>
                </div>
                <?php endif; ?>

                <div class="total-line grand-total">
                    <span class="total-label">TOTAL:</span>
                    <span class="total-value">MZN <?php echo number_format($venda['total'], 2, ',', '.'); ?></span>
                </div>

                <div class="total-line">
                    <span class="total-label">Forma de Pagamento:</span>
                    <span class="total-value" style="text-transform: uppercase;">
                        <?php echo str_replace('_', ' ', $venda['forma_pagamento']); ?>
                    </span>
                </div>
            </div>

            <!-- Código de Barras -->
            <div class="codigo-barras">
                <div class="barcode">*<?php echo str_pad($venda['id'], 10, '0', STR_PAD_LEFT); ?>*</div>
                <small>Nº <?php echo str_pad($venda['id'], 6, '0', STR_PAD_LEFT); ?></small>
            </div>

            <!-- Footer -->
            <div class="comprovante-footer">
                <div class="agradecimento">
                    <i class="fas fa-heart" style="color: #ea4335;"></i>
                    Obrigado pela preferência!
                </div>
                
                <div class="contato-info">
                    <?php if (!empty($configuracoes['telefone'])): ?>
                    <div><i class="fas fa-phone"></i> <?php echo htmlspecialchars($configuracoes['telefone']); ?></div>
                    <?php endif; ?>
                    <?php if (!empty($configuracoes['email'])): ?>
                    <div><i class="fas fa-envelope"></i> <?php echo htmlspecialchars($configuracoes['email']); ?></div>
                    <?php endif; ?>
                    <?php if (!empty($configuracoes['endereco'])): ?>
                    <div><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($configuracoes['endereco']); ?></div>
                    <?php endif; ?>
                </div>

                <div class="qr-code">
                    <div class="qr-code-placeholder">
                        <div>
                            <i class="fas fa-qrcode" style="font-size: 24px; margin-bottom: 5px;"></i><br>
                            QR CODE<br>
                            Venda #<?php echo str_pad($venda['id'], 6, '0', STR_PAD_LEFT); ?>
                        </div>
                    </div>
                </div>

                <div style="font-size: 10px; color: #999; margin-top: 15px;">
                    Comprovante gerado em <?php echo date('d/m/Y H:i:s'); ?> | 
                    Sistema: <?php echo $configuracoes['nome_empresa'] ?? 'Sistema de Caixa'; ?>
                </div>
            </div>

            <!-- Mensagem de Destaque -->
            <div class="destaque">
                <i class="fas fa-shield-alt" style="color: #1a73e8;"></i>
                <strong>Garantia de 7 dias</strong> para produtos não perecíveis | 
                Troca em até 30 minutos para produtos com defeito
            </div>
        </div>

        <!-- Ações -->
        <div class="acoes-section">
            <button onclick="window.print()" class="btn btn-primary">
                <i class="fas fa-print"></i> Imprimir Comprovante
            </button>
            
            <button onclick="downloadPDF()" class="btn btn-success">
                <i class="fas fa-download"></i> Salvar PDF
            </button>
            
            <a href="nova_venda.php" class="btn btn-primary">
                <i class="fas fa-cash-register"></i> Nova Venda
            </a>
            
            <a href="dashboard.php" class="btn btn-secondary">
                <i class="fas fa-home"></i> Voltar ao Início
            </a>

            <button onclick="enviarEmail()" class="btn btn-success">
                <i class="fas fa-paper-plane"></i> Enviar por Email
            </button>
        </div>
    </div>

    <script>
        // Auto-print se solicitado
        <?php if (isset($_GET['print']) && $_GET['print'] == '1'): ?>
            window.onload = function() {
                setTimeout(function() {
                    window.print();
                }, 500);
            };
        <?php endif; ?>

        function downloadPDF() {
            // Simulação de download de PDF
            alert('Funcionalidade de PDF será implementada com uma biblioteca como jsPDF.');
            // Aqui você pode implementar a geração de PDF usando jsPDF
        }

        function enviarEmail() {
            const email = prompt('Digite o email para enviar o comprovante:');
            if (email) {
                // Simulação de envio de email
                alert(`Comprovante enviado para: ${email}\n\nEsta funcionalidade requer integração com servidor de email.`);
            }
        }

        // Adicionar classe de impressão ao body quando imprimir
        window.addEventListener('beforeprint', function() {
            document.body.classList.add('printing');
        });

        window.addEventListener('afterprint', function() {
            document.body.classList.remove('printing');
        });

        // Copiar número do comprovante
        function copiarNumero() {
            const numero = '<?php echo str_pad($venda['id'], 6, '0', STR_PAD_LEFT); ?>';
            navigator.clipboard.writeText(numero).then(function() {
                alert('Número do comprovante copiado: ' + numero);
            });
        }

        // Teclas de atalho
        document.addEventListener('keydown', function(e) {
            // Ctrl + P para imprimir
            if (e.ctrlKey && e.key === 'p') {
                e.preventDefault();
                window.print();
            }
            
            // Ctrl + N para nova venda
            if (e.ctrlKey && e.key === 'n') {
                e.preventDefault();
                window.location.href = 'nova_venda.php';
            }
            
            // Ctrl + H para voltar ao início
            if (e.ctrlKey && e.key === 'h') {
                e.preventDefault();
                window.location.href = 'dashboard.php';
            }
        });

        // Mostrar instruções de atalhos
        setTimeout(function() {
            console.log('Atalhos disponíveis:\nCtrl+P - Imprimir\nCtrl+N - Nova Venda\nCtrl+H - Voltar ao Início');
        }, 1000);
    </script>
</body>
</html>