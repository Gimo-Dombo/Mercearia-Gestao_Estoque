<?php
session_start();
include 'db.php';

if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit();
}

$vendas_pendentes = [];

// Buscar vendas pendentes do usuário
$query = "SELECT v.*, c.nome as cliente_nome, 
                 COUNT(iv.id) as total_itens,
                 SUM(iv.quantidade * iv.preco_unitario) as valor_total
          FROM vendas_temp v
          LEFT JOIN clientes c ON v.cliente_id = c.id
          LEFT JOIN itens_venda_temp iv ON v.id = iv.venda_temp_id
          WHERE v.usuario_id = ?
          GROUP BY v.id
          ORDER BY v.data_criacao DESC";
$stmt = $mysqli->prepare($query);
$stmt->bind_param("i", $_SESSION['usuario_id']);
$stmt->execute();
$result = $stmt->get_result();

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $vendas_pendentes[] = $row;
    }
}

// Continuar venda
if (isset($_GET['continuar'])) {
    $venda_id = $_GET['continuar'];
    $_SESSION['venda_atual'] = $venda_id;
    header("Location: nova_venda.php?continuar=" . $venda_id);
    exit();
}

// Excluir venda pendente
if (isset($_GET['excluir'])) {
    $venda_id = $_GET['excluir'];
    
    $mysqli->begin_transaction();
    try {
        // Excluir itens da venda
        $query = "DELETE FROM itens_venda_temp WHERE venda_temp_id = ?";
        $stmt = $mysqli->prepare($query);
        $stmt->bind_param("i", $venda_id);
        $stmt->execute();
        
        // Excluir venda
        $query = "DELETE FROM vendas_temp WHERE id = ? AND usuario_id = ?";
        $stmt = $mysqli->prepare($query);
        $stmt->bind_param("ii", $venda_id, $_SESSION['usuario_id']);
        $stmt->execute();
        
        $mysqli->commit();
        header("Location: vendas_pendentes.php?sucesso=1");
        exit();
    } catch (Exception $e) {
        $mysqli->rollback();
        header("Location: vendas_pendentes.php?erro=1");
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vendas Pendentes - Sistema de Caixa</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Roboto', sans-serif;
        }

        body {
            background: #f5f7fa;
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            max-width: 1000px;
            margin: 0 auto;
        }

        .header {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            margin-bottom: 30px;
            text-align: center;
        }

        .header h1 {
            color: #1a73e8;
            margin-bottom: 10px;
        }

        .vendas-list {
            display: grid;
            gap: 20px;
        }

        .venda-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            padding: 25px;
            transition: all 0.3s ease;
            border-left: 5px solid #1a73e8;
        }

        .venda-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }

        .venda-header {
            display: flex;
            justify-content: between;
            align-items: center;
            margin-bottom: 15px;
        }

        .venda-id {
            font-size: 18px;
            font-weight: 600;
            color: #1a73e8;
        }

        .venda-data {
            color: #666;
            font-size: 14px;
        }

        .venda-info {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 15px;
            margin-bottom: 20px;
        }

        .info-item {
            text-align: center;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 10px;
        }

        .info-label {
            font-size: 12px;
            color: #666;
            margin-bottom: 5px;
        }

        .info-value {
            font-size: 16px;
            font-weight: 500;
        }

        .venda-actions {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
        }

        .btn {
            padding: 12px;
            border: none;
            border-radius: 8px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            text-align: center;
            display: block;
        }

        .btn-primary {
            background: #1a73e8;
            color: white;
        }

        .btn-primary:hover {
            background: #0d62d9;
        }

        .btn-danger {
            background: #ea4335;
            color: white;
        }

        .btn-danger:hover {
            background: #d33426;
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #666;
        }

        .empty-state i {
            font-size: 64px;
            margin-bottom: 20px;
            opacity: 0.5;
        }

        .alert {
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
            text-align: center;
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

        .back-link {
            display: inline-block;
            margin-top: 20px;
            color: #666;
            text-decoration: none;
        }

        .back-link:hover {
            color: #1a73e8;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1><i class="fas fa-clock"></i> Vendas Pendentes</h1>
            <p>Continue vendas que foram salvas temporariamente</p>
        </div>

        <?php if (isset($_GET['sucesso'])): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> Venda excluída com sucesso!
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['erro'])): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-triangle"></i> Erro ao excluir venda. Tente novamente.
            </div>
        <?php endif; ?>

        <?php if (empty($vendas_pendentes)): ?>
            <div class="empty-state">
                <i class="fas fa-shopping-cart"></i>
                <h3>Nenhuma venda pendente</h3>
                <p>Não há vendas salvas temporariamente.</p>
                <a href="nova_venda.php" class="btn btn-primary" style="display: inline-block; width: auto; margin-top: 20px;">
                    <i class="fas fa-plus"></i> Iniciar Nova Venda
                </a>
            </div>
        <?php else: ?>
            <div class="vendas-list">
                <?php foreach ($vendas_pendentes as $venda): ?>
                    <div class="venda-card">
                        <div class="venda-header">
                            <div class="venda-id">Venda #<?php echo $venda['id']; ?></div>
                            <div class="venda-data">
                                <?php echo date('d/m/Y H:i', strtotime($venda['data_criacao'])); ?>
                            </div>
                        </div>

                        <div class="venda-info">
                            <div class="info-item">
                                <div class="info-label">Cliente</div>
                                <div class="info-value">
                                    <?php echo $venda['cliente_nome'] ?: 'Consumidor Final'; ?>
                                </div>
                            </div>

                            <div class="info-item">
                                <div class="info-label">Itens</div>
                                <div class="info-value"><?php echo $venda['total_itens']; ?> produtos</div>
                            </div>

                            <div class="info-item">
                                <div class="info-label">Valor Total</div>
                                <div class="info-value" style="color: #34a853; font-weight: 600;">
                                    MZN <?php echo number_format($venda['valor_total'] ?? 0, 2, ',', '.'); ?>
                                </div>
                            </div>
                        </div>

                        <div class="venda-actions">
                            <a href="?continuar=<?php echo $venda['id']; ?>" class="btn btn-primary">
                                <i class="fas fa-play-circle"></i> Continuar Venda
                            </a>
                            <a href="?excluir=<?php echo $venda['id']; ?>" class="btn btn-danger" 
                               onclick="return confirm('Tem certeza que deseja excluir esta venda pendente?')">
                                <i class="fas fa-trash"></i> Excluir
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <a href="dashboard.php" class="back-link">
            <i class="fas fa-arrow-left"></i> Voltar ao Dashboard
        </a>
    </div>

    <script>
        // Auto-redirect se não houver vendas pendentes
        <?php if (empty($vendas_pendentes)): ?>
            setTimeout(function() {
                window.location.href = 'nova_venda.php';
            }, 5000);
        <?php endif; ?>
    </script>
</body>
</html>