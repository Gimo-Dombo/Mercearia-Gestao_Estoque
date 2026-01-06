<?php
session_start();
include 'db.php';

if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit();
}

$usuario_id = $_SESSION['usuario_id'];
$nivel_acesso = $_SESSION['nivel_acesso'] ?? '';

// Verificar se há caixa aberto
$caixa_aberto = $mysqli->query("
    SELECT c.*, u.nome as usuario_nome 
    FROM caixa c
    JOIN usuarios u ON c.usuario_id = u.id
    WHERE c.usuario_id = $usuario_id AND c.status = 'aberto'
    LIMIT 1
")->fetch_assoc();

// Processar fechamento do caixa
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['fechar_caixa'])) {
    try {
        if (!$caixa_aberto) {
            throw new Exception("Nenhum caixa aberto encontrado");
        }

        $valor_final = (float)str_replace(',', '.', $_POST['valor_final']);
        $observacoes_fechamento = $mysqli->real_escape_string($_POST['observacoes_fechamento'] ?? '');

        // Calcular total de vendas
        $total_vendas = $mysqli->query("
            SELECT COALESCE(SUM(total), 0) as total 
            FROM vendas 
            WHERE caixa_id = {$caixa_aberto['id']}
        ")->fetch_assoc()['total'];

        // Atualizar caixa
        $query = "UPDATE caixa SET 
                  valor_final = ?,
                  data_fechamento = NOW(),
                  observacoes = CONCAT(observacoes, '\nFechamento: ', ?),
                  status = 'fechado'
                  WHERE id = ?";
        $stmt = $mysqli->prepare($query);
        $stmt->bind_param("dsi", $valor_final, $observacoes_fechamento, $caixa_aberto['id']);

        if (!$stmt->execute()) {
            throw new Exception("Erro ao fechar o caixa: " . $stmt->error);
        }

        $_SESSION['sucesso'] = "Caixa fechado com sucesso";
        header("Location: caixa.php");
        exit();

    } catch (Exception $e) {
        $_SESSION['erro'] = $e->getMessage();
        header("Location: caixa.php");
        exit();
    }
}

// Obter histórico de caixas
$historico_caixas = $mysqli->query("
    SELECT c.*, u.nome as usuario_nome 
    FROM caixa c
    JOIN usuarios u ON c.usuario_id = u.id
    WHERE c.usuario_id = $usuario_id
    ORDER BY c.data_abertura DESC
    LIMIT 30
");

// Obter vendas do caixa atual (se aberto)
$vendas_caixa = [];
if ($caixa_aberto) {
    $vendas_caixa = $mysqli->query("
        SELECT v.id, v.data_venda, v.total, v.forma_pagamento, 
               COUNT(iv.id) as itens, c.nome as cliente_nome
        FROM vendas v
        LEFT JOIN itens_venda iv ON v.id = iv.venda_id
        LEFT JOIN clientes c ON v.cliente_id = c.id
        WHERE v.caixa_id = {$caixa_aberto['id']}
        GROUP BY v.id
        ORDER BY v.data_venda DESC
    ");
}

// Calcular totais por forma de pagamento
$totais_pagamento = [];
if ($caixa_aberto) {
    $result = $mysqli->query("
        SELECT forma_pagamento, SUM(total) as total
        FROM vendas
        WHERE caixa_id = {$caixa_aberto['id']}
        GROUP BY forma_pagamento
    ");
    while ($row = $result->fetch_assoc()) {
        $totais_pagamento[$row['forma_pagamento']] = $row['total'];
    }
}
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gerenciamento de Caixa - Sistema de Vendas</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/caixa.css">
    <link rel="stylesheet" href="css/index.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        .caixa-container {
            max-width: 1200px;
            margin: 2rem auto;
            padding: 2rem;
            background: #fff;
            border-radius: 8px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        .caixa-status {
            padding: 1.5rem;
            margin-bottom: 2rem;
            border-radius: 8px;
            background: #f8f9fa;
            border-left: 5px solid #007bff;
        }
        .caixa-aberto {
            border-left-color: #28a745;
        }
        .caixa-fechado {
            border-left-color: #dc3545;
        }
        .card {
            border: 1px solid #ddd;
            border-radius: 8px;
            margin-bottom: 2rem;
            overflow: hidden;
        }
        .card-header {
            padding: 1rem 1.5rem;
            background: #f8f9fa;
            border-bottom: 1px solid #ddd;
            font-weight: bold;
        }
        .card-body {
            padding: 1.5rem;
        }
        .table {
            width: 100%;
            border-collapse: collapse;
        }
        .table th, .table td {
            padding: 0.75rem;
            border: 1px solid #dee2e6;
            text-align: left;
        }
        .table th {
            background-color: #f8f9fa;
        }
        .badge {
            display: inline-block;
            padding: 0.25em 0.4em;
            border-radius: 0.25rem;
            font-size: 75%;
            font-weight: bold;
        }
        .badge-success {
            background: #28a745;
            color: white;
        }
        .badge-danger {
            background: #dc3545;
            color: white;
        }
        .badge-primary {
            background: #007bff;
            color: white;
        }
        .totais-pagamento {
            display: flex;
            gap: 1rem;
            margin-bottom: 1.5rem;
            flex-wrap: wrap;
        }
        .total-pagamento {
            padding: 1rem;
            background: #f8f9fa;
            border-radius: 8px;
            min-width: 200px;
        }
        .btn {
            padding: 0.5rem 1rem;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            transition: background 0.3s;
        }
        .btn-primary {
            background: #007bff;
            color: white;
        }
        .btn-danger {
            background: #dc3545;
            color: white;
        }
        .btn-success {
            background: #28a745;
            color: white;
        }
        .btn-sm {
            padding: 0.25rem 0.5rem;
            font-size: 0.875rem;
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container">
        <div class="caixa-container">
            <h1><i class="fas fa-cash-register"></i> Gerenciamento de Caixa</h1>
            
            <?php if (isset($_SESSION['erro'])): ?>
                <div class="alert alert-danger"><?= $_SESSION['erro'] ?></div>
                <?php unset($_SESSION['erro']); ?>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['sucesso'])): ?>
                <div class="alert alert-success"><?= $_SESSION['sucesso'] ?></div>
                <?php unset($_SESSION['sucesso']); ?>
            <?php endif; ?>
            
            <div class="caixa-status <?= $caixa_aberto ? 'caixa-aberto' : 'caixa-fechado' ?>">
                <?php if ($caixa_aberto): ?>
                    <h2><i class="fas fa-lock-open"></i> Caixa Aberto</h2>
                    <p><strong>Responsável:</strong> <?= htmlspecialchars($caixa_aberto['usuario_nome']) ?></p>
                    <p><strong>Aberto em:</strong> <?= date('d/m/Y H:i', strtotime($caixa_aberto['data_abertura'])) ?></p>
                    <p><strong>Valor Inicial:</strong> <?= number_format($caixa_aberto['valor_inicial'], 2, ',', '.') ?> MZN</p>
                    
                    <?php if (!empty($totais_pagamento)): ?>
                        <div class="totais-pagamento">
                            <?php foreach ($totais_pagamento as $forma => $total): ?>
                                <div class="total-pagamento">
                                    <strong><?= ucfirst($forma) ?>:</strong> 
                                    <?= number_format($total, 2, ',', '.') ?> MZN
                                </div>
                            <?php endforeach; ?>
                            <div class="total-pagamento">
                                <strong>Total Vendas:</strong> 
                                <?= number_format(array_sum($totais_pagamento), 2, ',', '.') ?> MZN
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Formulário de fechamento -->
                    <form method="POST" class="mt-3">
                        <div class="form-group">
                            <label for="valor_final">Valor Final em Caixa (MZN)</label>
                            <input type="text" id="valor_final" name="valor_final" class="form-control" 
                                   placeholder="0,00" required pattern="^\d+([\,\.]\d{1,2})?$">
                        </div>
                        
                        <div class="form-group">
                            <label for="observacoes_fechamento">Observações</label>
                            <textarea id="observacoes_fechamento" name="observacoes_fechamento" class="form-control" rows="2"></textarea>
                        </div>
                        
                        <button type="submit" name="fechar_caixa" class="btn btn-danger">
                            <i class="fas fa-lock"></i> Fechar Caixa
                        </button>
                    </form>
                    
                <?php else: ?>
                    <h2><i class="fas fa-lock"></i> Caixa Fechado</h2>
                    <p>Não há caixa aberto no momento.</p>
                    <a href="abrir_caixa.php" class="btn btn-primary">
                        <i class="fas fa-lock-open"></i> Abrir Novo Caixa
                    </a>
                <?php endif; ?>
            </div>
            
            <?php if ($caixa_aberto && $vendas_caixa->num_rows > 0): ?>
                <div class="card">
                    <div class="card-header">
                        <i class="fas fa-shopping-cart"></i> Vendas deste Caixa
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Data/Hora</th>
                                        <th>Cliente</th>
                                        <th>Itens</th>
                                        <th>Total</th>
                                        <th>Pagamento</th>
                                        <th>Ações</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($venda = $vendas_caixa->fetch_assoc()): ?>
                                        <tr>
                                            <td><?= $venda['id'] ?></td>
                                            <td><?= date('d/m/Y H:i', strtotime($venda['data_venda'])) ?></td>
                                            <td><?= $venda['cliente_nome'] ?? 'Não identificado' ?></td>
                                            <td><?= $venda['itens'] ?></td>
                                            <td><?= number_format($venda['total'], 2, ',', '.') ?> MZN</td>
                                            <td>
                                                <span class="badge badge-primary">
                                                    <?= ucfirst($venda['forma_pagamento']) ?>
                                                </span>
                                            </td>
                                            <td>
                                                <a href="detalhes_venda.php?id=<?= $venda['id'] ?>" class="btn btn-sm btn-primary">
                                                    <i class="fas fa-eye"></i> Ver
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
            
            <div class="card">
                <div class="card-header">
                    <i class="fas fa-history"></i> Histórico de Caixas
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Data Abertura</th>
                                    <th>Data Fechamento</th>
                                    <th>Valor Inicial</th>
                                    <th>Valor Final</th>
                                    <th>Status</th>
                                    <th>Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($caixa = $historico_caixas->fetch_assoc()): ?>
                                    <tr>
                                        <td><?= $caixa['id'] ?></td>
                                        <td><?= date('d/m/Y H:i', strtotime($caixa['data_abertura'])) ?></td>
                                        <td><?= $caixa['data_fechamento'] ? date('d/m/Y H:i', strtotime($caixa['data_fechamento'])) : '-' ?></td>
                                        <td><?= number_format($caixa['valor_inicial'], 2, ',', '.') ?> MZN</td>
                                        <td><?= $caixa['valor_final'] ? number_format($caixa['valor_final'], 2, ',', '.') : '-' ?> MZN</td>
                                        <td>
                                            <span class="badge <?= $caixa['status'] === 'aberto' ? 'badge-success' : 'badge-danger' ?>">
                                                <?= ucfirst($caixa['status']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <a href="detalhes_caixa.php?id=<?= $caixa['id'] ?>" class="btn btn-sm btn-primary">
                                                <i class="fas fa-eye"></i> Detalhes
                                            </a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <?php include 'includes/footer.php'; ?>
    
    <script>
        // Formatação do valor monetário
        document.getElementById('valor_final')?.addEventListener('blur', function(e) {
            let value = e.target.value.replace('.', '').replace(',', '.');
            value = parseFloat(value).toFixed(2);
            e.target.value = value.replace('.', ',');
        });
        
        // Confirmação antes de fechar o caixa
        document.querySelector('button[name="fechar_caixa"]')?.addEventListener('click', function(e) {
            if (!confirm('Tem certeza que deseja fechar o caixa? Esta ação não pode ser desfeita.')) {
                e.preventDefault();
            }
        });
    </script>
</body>
</html>