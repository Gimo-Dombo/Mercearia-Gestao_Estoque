<?php
session_start();
include 'db.php';

if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit();
}

$sucesso = false;
$erro = '';

// Verificar se já existe caixa aberto
$query = "SELECT id FROM caixas WHERE usuario_id = ? AND status = 'aberto'";
$stmt = $mysqli->prepare($query);
$stmt->bind_param("i", $_SESSION['usuario_id']);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $erro = "Já existe um caixa aberto para este usuário.";
} else {
    // Processar abertura do caixa
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $valor_inicial = floatval(str_replace(['.', ','], ['', '.'], $_POST['valor_inicial']));
        $observacoes = $_POST['observacoes'] ?? '';
        
        if ($valor_inicial >= 0) {
            $query = "INSERT INTO caixas (usuario_id, valor_inicial, saldo_atual, observacoes, status) 
                     VALUES (?, ?, ?, ?, 'aberto')";
            $stmt = $mysqli->prepare($query);
            $stmt->bind_param("idds", $_SESSION['usuario_id'], $valor_inicial, $valor_inicial, $observacoes);
            
            if ($stmt->execute()) {
                $caixa_id = $stmt->insert_id;
                $_SESSION['caixa_id'] = $caixa_id;
                $sucesso = true;
                
                // Registrar na tabela de movimentações
                $query_mov = "INSERT INTO movimentacoes_caixa (caixa_id, tipo, valor, descricao) 
                             VALUES (?, 'entrada', ?, 'Abertura de caixa')";
                $stmt_mov = $mysqli->prepare($query_mov);
                $stmt_mov->bind_param("id", $caixa_id, $valor_inicial);
                $stmt_mov->execute();
                $stmt_mov->close();
            } else {
                $erro = "Erro ao abrir o caixa. Tente novamente.";
            }
        } else {
            $erro = "Valor inicial deve ser maior ou igual a zero.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Abrir Caixa - Sistema de Caixa</title>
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
            max-width: 500px;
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

        .header p {
            opacity: 0.9;
            font-size: 14px;
        }

        .content {
            padding: 30px;
        }

        .info-box {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 25px;
            border-left: 4px solid #1a73e8;
        }

        .info-box h3 {
            color: #1a73e8;
            margin-bottom: 10px;
            font-size: 16px;
        }

        .info-box p {
            color: #666;
            font-size: 14px;
            line-height: 1.5;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: #333;
        }

        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e1e5e9;
            border-radius: 8px;
            font-size: 16px;
            transition: border-color 0.3s ease;
        }

        .form-control:focus {
            outline: none;
            border-color: #1a73e8;
        }

        .btn {
            width: 100%;
            padding: 15px;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .btn-primary {
            background: #1a73e8;
            color: white;
        }

        .btn-primary:hover {
            background: #0d62d9;
            transform: translateY(-2px);
        }

        .btn-secondary {
            background: #6c757d;
            color: white;
            margin-top: 10px;
        }

        .btn-secondary:hover {
            background: #5a6268;
        }

        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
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

        .user-info {
            text-align: center;
            margin-bottom: 20px;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 8px;
        }

        .user-info strong {
            color: #1a73e8;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1><i class="fas fa-lock-open"></i> Abrir Caixa</h1>
            <p>Inicie suas operações do dia</p>
        </div>

        <div class="content">
            <div class="user-info">
                <strong>Operador:</strong> <?php echo htmlspecialchars($_SESSION['nome']); ?><br>
                <strong>Data:</strong> <?php echo date('d/m/Y H:i'); ?>
            </div>

            <?php if ($sucesso): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> 
                    <strong>Caixa aberto com sucesso!</strong><br>
                    Valor inicial: MZN <?php echo number_format($valor_inicial, 2, ',', '.'); ?>
                </div>
                <a href="dashboard.php" class="btn btn-primary">
                    <i class="fas fa-home"></i> Ir para Dashboard
                </a>
            <?php elseif ($erro): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-triangle"></i> 
                    <?php echo $erro; ?>
                </div>
                <a href="dashboard.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Voltar
                </a>
            <?php else: ?>
                <div class="info-box">
                    <h3><i class="fas fa-info-circle"></i> Informações Importantes</h3>
                    <p>• Verifique o valor inicial antes de confirmar<br>
                       • O caixa ficará disponível para vendas imediatamente<br>
                       • Todas as transações serão registradas</p>
                </div>

                <form method="POST" action="">
                    <div class="form-group">
                        <label for="valor_inicial">
                            <i class="fas fa-money-bill-wave"></i> Valor Inicial (MZN)
                        </label>
                        <input type="text" id="valor_inicial" name="valor_inicial" 
                               class="form-control" placeholder="0,00" required
                               onkeyup="formatCurrency(this)">
                    </div>

                    <div class="form-group">
                        <label for="observacoes">
                            <i class="fas fa-sticky-note"></i> Observações (Opcional)
                        </label>
                        <textarea id="observacoes" name="observacoes" class="form-control" 
                                  rows="3" placeholder="Observações sobre a abertura do caixa..."></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-lock-open"></i> Abrir Caixa
                    </button>
                </form>

                <a href="dashboard.php" class="btn btn-secondary">
                    <i class="fas fa-times"></i> Cancelar
                </a>
            <?php endif; ?>
        </div>
    </div>

    <script>
        function formatCurrency(input) {
            // Remove tudo que não é número
            let value = input.value.replace(/\D/g, '');
            
            // Formata como moeda
            value = (value / 100).toLocaleString('pt-BR', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
            
            input.value = value;
        }

        // Focar no campo de valor inicial
        document.getElementById('valor_inicial')?.focus();
    </script>
</body>
</html>