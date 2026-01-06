<?php
session_start();
require_once 'db.php';
require_once 'security_functions.php';

// Verificar autenticação e acesso
requireAuth();
verificarAcesso('funcionario');

if (!isset($_SESSION['caixa_id'])) {
    header("Location: abrir_caixa.php");
    exit();
}

$caixa_id = $_SESSION['caixa_id'];
$dados_caixa = [];
$resumo = [];
$sucesso = false;
$erro = '';

// Buscar dados do caixa
$query = "SELECT c.*, u.nome as usuario_nome 
          FROM caixas c 
          JOIN usuarios u ON c.usuario_id = u.id 
          WHERE c.id = ?";
$stmt = $mysqli->prepare($query);
$stmt->bind_param("i", $caixa_id);
$stmt->execute();
$dados_caixa = $stmt->get_result()->fetch_assoc();

if (!$dados_caixa) {
    $_SESSION['erro'] = "Caixa não encontrado.";
    header("Location: abrir_caixa.php");
    exit();
}

// Buscar resumo de vendas
$query = "SELECT 
            forma_pagamento,
            COUNT(*) as qtd_vendas,
            SUM(total) as valor_total
          FROM vendas 
          WHERE caixa_id = ? 
          AND status = 'concluida'
          GROUP BY forma_pagamento";
$stmt = $mysqli->prepare($query);
$stmt->bind_param("i", $caixa_id);
$stmt->execute();
$vendas_por_forma = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Buscar movimentações
$query = "SELECT tipo, descricao, valor, data_movimentacao 
          FROM movimentacoes_caixa 
          WHERE caixa_id = ? 
          ORDER BY data_movimentacao";
$stmt = $mysqli->prepare($query);
$stmt->bind_param("i", $caixa_id);
$stmt->execute();
$movimentacoes = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Calcular totais
$total_vendas = 0;
$total_entradas = 0;
$total_saidas = 0;

foreach ($vendas_por_forma as $venda) {
    $total_vendas += $venda['valor_total'];
}

foreach ($movimentacoes as $mov) {
    if ($mov['tipo'] === 'entrada') {
        $total_entradas += $mov['valor'];
    } else if ($mov['tipo'] === 'saida') {
        $total_saidas += $mov['valor'];
    }
}

$saldo_teorico = $dados_caixa['valor_inicial'] + $total_vendas + $total_entradas - $total_saidas;
$diferenca = $dados_caixa['saldo_atual'] - $saldo_teorico;

// Fechar caixa
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $saldo_final = floatval(str_replace(['.', ','], ['', '.'], $_POST['saldo_final']));
    $observacoes = trim($_POST['observacoes'] ?? '');
    
    // Validações
    if ($saldo_final < 0) {
        $erro = "O saldo final não pode ser negativo.";
    } else {
        try {
            $mysqli->begin_transaction();
            
            // Atualizar caixa
            $query = "UPDATE caixas SET 
                      saldo_final = ?,
                      valor_fechamento = ?,
                      observacoes_fechamento = ?,
                      data_fechamento = NOW(),
                      status = 'fechado',
                      diferenca = ?
                      WHERE id = ?";
            $stmt = $mysqli->prepare($query);
            $diferenca_final = $saldo_final - $saldo_teorico;
            $stmt->bind_param("ddssi", $saldo_final, $saldo_final, $observacoes, $diferenca_final, $caixa_id);
            $stmt->execute();
            
            // Registrar log de fechamento
            registrarLog([
                'acao' => 'Fechamento de caixa',
                'descricao' => "Caixa #$caixa_id fechado. Saldo final: MZN " . number_format($saldo_final, 2, ',', '.'),
                'tipo' => 'caixa',
                'tabela_afetada' => 'caixas',
                'registro_id' => $caixa_id,
                'dados_antes' => json_encode(['status' => 'aberto']),
                'dados_depois' => json_encode(['status' => 'fechado', 'saldo_final' => $saldo_final])
            ]);
            
            $mysqli->commit();
            
            // Limpar sessão e redirecionar
            unset($_SESSION['caixa_id']);
            $sucesso = true;
            
        } catch (Exception $e) {
            $mysqli->rollback();
            $erro = "Erro ao fechar o caixa: " . $e->getMessage();
            
            registrarLog([
                'acao' => 'Erro no fechamento de caixa',
                'descricao' => "Erro ao fechar caixa #$caixa_id: " . $e->getMessage(),
                'tipo' => 'erro',
                'tabela_afetada' => 'caixas',
                'registro_id' => $caixa_id
            ]);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fechar Caixa - Sistema de Caixa</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Roboto', sans-serif;
        }

        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .container {
            background: white;
            border-radius: 15px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
            width: 100%;
            max-width: 900px;
            overflow: hidden;
        }

        .header {
            background: #1a73e8;
            color: white;
            padding: 30px;
            text-align: center;
        }

        .header h1 {
            font-size: 24px;
            margin-bottom: 8px;
        }

        .content {
            padding: 30px;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .info-card {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            border-left: 4px solid #1a73e8;
            text-align: center;
        }

        .info-card.entrada {
            border-left-color: #34a853;
        }

        .info-card.saida {
            border-left-color: #ea4335;
        }

        .info-card.saldo {
            border-left-color: #fbbc05;
        }

        .info-card h3 {
            color: #666;
            margin-bottom: 10px;
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .info-value {
            font-size: 24px;
            font-weight: 600;
            color: #333;
        }

        .info-value.positivo {
            color: #34a853;
        }

        .info-value.negativo {
            color: #ea4335;
        }

        .vendas-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 30px;
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }

        .vendas-table th,
        .vendas-table td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }

        .vendas-table th {
            background: #f8f9fa;
            font-weight: 600;
            color: #333;
            font-size: 14px;
        }

        .vendas-table tr:last-child td {
            border-bottom: none;
        }

        .form-group {
            margin-bottom: 25px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #333;
        }

        .form-control {
            width: 100%;
            padding: 15px;
            border: 2px solid #e1e5e9;
            border-radius: 10px;
            font-size: 16px;
            transition: all 0.3s ease;
            background: white;
        }

        .form-control:focus {
            outline: none;
            border-color: #1a73e8;
            box-shadow: 0 0 0 3px rgba(26, 115, 232, 0.1);
        }

        .form-control.currency {
            font-size: 18px;
            font-weight: 600;
            text-align: center;
        }

        .btn {
            padding: 15px 25px;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .btn-block {
            width: 100%;
        }

        .btn-primary {
            background: #1a73e8;
            color: white;
        }

        .btn-primary:hover {
            background: #0d62d9;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(26, 115, 232, 0.3);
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
        }

        .alert {
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alert-danger {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .diferenca {
            text-align: center;
            padding: 20px;
            border-radius: 10px;
            margin: 25px 0;
            font-weight: 600;
            font-size: 18px;
        }

        .diferenca.positiva {
            background: #d4edda;
            color: #155724;
            border: 2px solid #c3e6cb;
        }

        .diferenca.negativa {
            background: #f8d7da;
            color: #721c24;
            border: 2px solid #f5c6cb;
        }

        .diferenca.zero {
            background: #d1ecf1;
            color: #0c5460;
            border: 2px solid #bee5eb;
        }

        .user-info {
            text-align: center;
            margin-bottom: 25px;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 10px;
            border: 2px solid #e9ecef;
        }

        .user-info strong {
            color: #1a73e8;
        }

        .action-buttons {
            display: flex;
            gap: 15px;
            margin-top: 20px;
        }

        .movimentacoes-section {
            margin-bottom: 30px;
        }

        .section-title {
            font-size: 18px;
            font-weight: 600;
            margin-bottom: 15px;
            color: #333;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        @media (max-width: 768px) {
            .container {
                margin: 10px;
            }
            
            .content {
                padding: 20px;
            }
            
            .info-grid {
                grid-template-columns: 1fr;
            }
            
            .action-buttons {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1><i class="fas fa-lock"></i> Fechar Caixa</h1>
            <p>Encerre as operações do dia</p>
        </div>

        <div class="content">
            <div class="user-info">
                <strong>Operador:</strong> <?php echo htmlspecialchars($dados_caixa['usuario_nome']); ?><br>
                <strong>Data Abertura:</strong> <?php echo date('d/m/Y H:i', strtotime($dados_caixa['data_abertura'])); ?><br>
                <strong>Valor Inicial:</strong> MZN <?php echo number_format($dados_caixa['valor_inicial'], 2, ',', '.'); ?>
            </div>

            <?php if ($sucesso): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle fa-2x"></i> 
                    <div>
                        <strong>Caixa fechado com sucesso!</strong><br>
                        Valor final: MZN <?php echo number_format($saldo_final, 2, ',', '.'); ?>
                    </div>
                </div>
                <div class="action-buttons">
                    <a href="dashboard.php" class="btn btn-success btn-block">
                        <i class="fas fa-home"></i> Ir para Dashboard
                    </a>
                    <a href="relatorio_caixa.php?id=<?php echo $caixa_id; ?>" class="btn btn-primary btn-block">
                        <i class="fas fa-chart-bar"></i> Ver Relatório Detalhado
                    </a>
                </div>
            <?php elseif ($erro): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-triangle fa-2x"></i> 
                    <div>
                        <strong>Erro!</strong><br>
                        <?php echo htmlspecialchars($erro); ?>
                    </div>
                </div>
                <div class="action-buttons">
                    <a href="dashboard.php" class="btn btn-secondary btn-block">
                        <i class="fas fa-arrow-left"></i> Voltar ao Dashboard
                    </a>
                </div>
            <?php else: ?>
                <!-- Resumo do Caixa -->
                <div class="info-grid">
                    <div class="info-card saldo">
                        <h3>Saldo Atual</h3>
                        <div class="info-value">
                            MZN <?php echo number_format($dados_caixa['saldo_atual'], 2, ',', '.'); ?>
                        </div>
                    </div>

                    <div class="info-card">
                        <h3>Total em Vendas</h3>
                        <div class="info-value positivo">
                            MZN <?php echo number_format($total_vendas, 2, ',', '.'); ?>
                        </div>
                    </div>

                    <div class="info-card entrada">
                        <h3>Outras Entradas</h3>
                        <div class="info-value positivo">
                            MZN <?php echo number_format($total_entradas, 2, ',', '.'); ?>
                        </div>
                    </div>

                    <div class="info-card saida">
                        <h3>Saídas</h3>
                        <div class="info-value negativo">
                            MZN <?php echo number_format($total_saidas, 2, ',', '.'); ?>
                        </div>
                    </div>
                </div>

                <!-- Vendas por Forma de Pagamento -->
                <div class="movimentacoes-section">
                    <h3 class="section-title">
                        <i class="fas fa-credit-card"></i> Vendas por Forma de Pagamento
                    </h3>
                    <table class="vendas-table">
                        <thead>
                            <tr>
                                <th>Forma de Pagamento</th>
                                <th>Quantidade</th>
                                <th>Valor Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($vendas_por_forma as $venda): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars(ucfirst(str_replace('_', ' ', $venda['forma_pagamento']))); ?></td>
                                    <td><?php echo $venda['qtd_vendas']; ?></td>
                                    <td><strong>MZN <?php echo number_format($venda['valor_total'], 2, ',', '.'); ?></strong></td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (empty($vendas_por_forma)): ?>
                                <tr>
                                    <td colspan="3" style="text-align: center; color: #666;">
                                        Nenhuma venda registrada
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Diferença -->
                <div class="diferenca <?php echo $diferenca == 0 ? 'zero' : ($diferenca > 0 ? 'positiva' : 'negativa'); ?>">
                    <?php if ($diferenca == 0): ?>
                        <i class="fas fa-check-circle"></i> Caixa em conformidade - Sem diferenças
                    <?php else: ?>
                        <i class="fas fa-exclamation-triangle"></i>
                        Diferença: MZN <?php echo number_format(abs($diferenca), 2, ',', '.'); ?>
                        (<?php echo $diferenca > 0 ? 'Sobra' : 'Falta'; ?>)
                    <?php endif; ?>
                </div>

                <!-- Formulário de Fechamento -->
                <form method="POST" action="">
                    <div class="form-group">
                        <label for="saldo_final">
                            <i class="fas fa-money-bill-wave"></i> Saldo Final Informado (MZN)
                        </label>
                        <input type="text" id="saldo_final" name="saldo_final" 
                               class="form-control currency" 
                               value="<?php echo number_format($dados_caixa['saldo_atual'], 2, ',', '.'); ?>" 
                               required 
                               onkeyup="formatCurrency(this)"
                               placeholder="0,00">
                        <small style="color: #666; margin-top: 5px; display: block;">
                            Informe o valor físico contado no caixa
                        </small>
                    </div>

                    <div class="form-group">
                        <label for="observacoes">
                            <i class="fas fa-sticky-note"></i> Observações (Opcional)
                        </label>
                        <textarea id="observacoes" name="observacoes" class="form-control" 
                                  rows="3" placeholder="Observações sobre o fechamento do caixa (diferencas, ocorrencias, etc.)..."><?php echo htmlspecialchars($_POST['observacoes'] ?? ''); ?></textarea>
                    </div>

                    <div class="action-buttons">
                        <button type="submit" class="btn btn-primary btn-block">
                            <i class="fas fa-lock"></i> Confirmar Fechamento do Caixa
                        </button>
                        <a href="dashboard.php" class="btn btn-secondary btn-block">
                            <i class="fas fa-times"></i> Cancelar
                        </a>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <script>
        function formatCurrency(input) {
            let value = input.value.replace(/\D/g, '');
            
            // Garantir que temos pelo menos 2 dígitos para os centavos
            if (value.length === 0) value = '000';
            if (value.length === 1) value = '0' + value;
            
            value = (parseInt(value) / 100).toLocaleString('pt-BR', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
            
            input.value = value;
        }

        // Focar e selecionar o campo de saldo final
        document.addEventListener('DOMContentLoaded', function() {
            const saldoFinalInput = document.getElementById('saldo_final');
            if (saldoFinalInput) {
                saldoFinalInput.focus();
                saldoFinalInput.select();
            }
        });

        // Confirmar antes de fechar
        document.querySelector('form')?.addEventListener('submit', function(e) {
            const saldoFinal = document.getElementById('saldo_final').value;
            const valorNumerico = parseFloat(saldoFinal.replace('.', '').replace(',', '.'));
            
            if (valorNumerico < 0) {
                alert('O saldo final não pode ser negativo.');
                e.preventDefault();
                return;
            }
            
            if (!confirm('Tem certeza que deseja fechar o caixa?\n\nEsta ação não pode ser desfeita e irá encerrar todas as operações do dia.')) {
                e.preventDefault();
            }
        });

        // Máscara para o campo de valor
        document.getElementById('saldo_final')?.addEventListener('blur', function(e) {
            formatCurrency(e.target);
        });
    </script>
</body>
</html>