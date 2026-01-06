<?php
session_start();
require 'db.php';
require 'auth.php';

// Verificar se o usuário é funcionário/admin
if (!in_array($_SESSION['nivel_acesso'], ['admin', 'funcionario'])) {
    header("Location: acesso_negado.php");
    exit();
}

// Filtros
$status = $_GET['status'] ?? 'todos';
$data_inicio = $_GET['data_inicio'] ?? '';
$data_fim = $_GET['data_fim'] ?? '';

// Construir query base
$query_pedidos = "
    SELECT p.*, m.numero as mesa_numero, u.nome as funcionario_nome,
           COUNT(pd.id) as total_itens,
           SUM(pd.quantidade * pd.preco_unitario) as valor_total
    FROM pedidos p
    LEFT JOIN mesas m ON p.mesa_id = m.id
    LEFT JOIN usuarios u ON p.funcionario_id = u.id
    LEFT JOIN pedido_itens pd ON p.id = pd.pedido_id
    WHERE 1=1
";

// Aplicar filtros
if ($status !== 'todos') {
    $query_pedidos .= " AND p.status = '" . $mysqli->real_escape_string($status) . "'";
}

if ($data_inicio) {
    $query_pedidos .= " AND DATE(p.data_pedido) >= '" . $mysqli->real_escape_string($data_inicio) . "'";
}

if ($data_fim) {
    $query_pedidos .= " AND DATE(p.data_pedido) <= '" . $mysqli->real_escape_string($data_fim) . "'";
}

$query_pedidos .= " GROUP BY p.id ORDER BY p.data_pedido DESC";

$pedidos = $mysqli->query($query_pedidos)->fetch_all(MYSQLI_ASSOC);

// Estatísticas
$estatisticas = $mysqli->query("
    SELECT 
        COUNT(*) as total_pedidos,
        SUM(CASE WHEN status = 'pendente' THEN 1 ELSE 0 END) as pedidos_pendentes,
        SUM(CASE WHEN status = 'preparando' THEN 1 ELSE 0 END) as pedidos_preparando,
        SUM(CASE WHEN status = 'pronto' THEN 1 ELSE 0 END) as pedidos_prontos,
        SUM(CASE WHEN status = 'entregue' THEN 1 ELSE 0 END) as pedidos_entregues,
        SUM(CASE WHEN status = 'cancelado' THEN 1 ELSE 0 END) as pedidos_cancelados
    FROM pedidos
")->fetch_assoc();

// Processar mudança de status
if (isset($_POST['atualizar_status'])) {
    $pedido_id = intval($_POST['pedido_id']);
    $novo_status = $mysqli->real_escape_string($_POST['novo_status']);
    
    $mysqli->query("UPDATE pedidos SET status = '$novo_status' WHERE id = $pedido_id");
    
    // Registrar na timeline do pedido
    $mysqli->query("
        INSERT INTO pedido_timeline (pedido_id, status, observacoes, funcionario_id)
        VALUES ($pedido_id, '$novo_status', 'Status atualizado via sistema', {$_SESSION['usuario_id']})
    ");
    
    header("Location: gestao_pedidos.php?sucesso=1");
    exit();
}
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestão de Pedidos - Sistema Mercearia</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/gestao_pedidos.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <?php include 'includes/header_funcionario.php'; ?>

    <div class="container">
        <div class="page-header">
            <h1><i class="fas fa-concierge-bell"></i> Gestão de Pedidos</h1>
            <p>Acompanhe e gerencie todos os pedidos do sistema</p>
        </div>

        <?php if (isset($_GET['sucesso'])): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i> Status do pedido atualizado com sucesso!
        </div>
        <?php endif; ?>

        <!-- Estatísticas -->
        <div class="stats-cards">
            <div class="stat-card">
                <div class="stat-icon total">
                    <i class="fas fa-shopping-bag"></i>
                </div>
                <div class="stat-content">
                    <h3><?= $estatisticas['total_pedidos'] ?></h3>
                    <p>Total de Pedidos</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon pending">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="stat-content">
                    <h3><?= $estatisticas['pedidos_pendentes'] ?></h3>
                    <p>Pendentes</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon preparing">
                    <i class="fas fa-utensils"></i>
                </div>
                <div class="stat-content">
                    <h3><?= $estatisticas['pedidos_preparando'] ?></h3>
                    <p>Preparando</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon ready">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="stat-content">
                    <h3><?= $estatisticas['pedidos_prontos'] ?></h3>
                    <p>Prontos</p>
                </div>
            </div>
        </div>

        <!-- Filtros -->
        <div class="filters-section">
            <form method="GET" class="filter-form">
                <div class="filter-row">
                    <div class="filter-group">
                        <label for="status">Status:</label>
                        <select id="status" name="status" onchange="this.form.submit()">
                            <option value="todos" <?= $status == 'todos' ? 'selected' : '' ?>>Todos os Status</option>
                            <option value="pendente" <?= $status == 'pendente' ? 'selected' : '' ?>>Pendente</option>
                            <option value="preparando" <?= $status == 'preparando' ? 'selected' : '' ?>>Preparando</option>
                            <option value="pronto" <?= $status == 'pronto' ? 'selected' : '' ?>>Pronto</option>
                            <option value="entregue" <?= $status == 'entregue' ? 'selected' : '' ?>>Entregue</option>
                            <option value="cancelado" <?= $status == 'cancelado' ? 'selected' : '' ?>>Cancelado</option>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label for="data_inicio">Data Início:</label>
                        <input type="date" id="data_inicio" name="data_inicio" value="<?= $data_inicio ?>">
                    </div>
                    
                    <div class="filter-group">
                        <label for="data_fim">Data Fim:</label>
                        <input type="date" id="data_fim" name="data_fim" value="<?= $data_fim ?>">
                    </div>
                    
                    <div class="filter-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-filter"></i> Filtrar
                        </button>
                        <a href="gestao_pedidos.php" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Limpar
                        </a>
                    </div>
                </div>
            </form>
        </div>

        <!-- Lista de Pedidos -->
        <div class="pedidos-container">
            <?php if (empty($pedidos)): ?>
            <div class="empty-state">
                <i class="fas fa-concierge-bell"></i>
                <h3>Nenhum pedido encontrado</h3>
                <p>Não há pedidos correspondentes aos filtros selecionados.</p>
            </div>
            <?php else: ?>
            <div class="pedidos-grid">
                <?php foreach ($pedidos as $pedido): ?>
                <div class="pedido-card status-<?= $pedido['status'] ?>">
                    <div class="pedido-header">
                        <div class="pedido-info">
                            <h3>Pedido #<?= str_pad($pedido['id'], 6, '0', STR_PAD_LEFT) ?></h3>
                            <span class="pedido-data">
                                <?= date('d/m/Y H:i', strtotime($pedido['data_pedido'])) ?>
                            </span>
                        </div>
                        <div class="pedido-status">
                            <span class="status-badge status-<?= $pedido['status'] ?>">
                                <?= ucfirst($pedido['status']) ?>
                            </span>
                        </div>
                    </div>
                    
                    <div class="pedido-details">
                        <div class="detail-item">
                            <i class="fas fa-chair"></i>
                            <span>Mesa: <?= $pedido['mesa_numero'] ?? 'Takeaway' ?></span>
                        </div>
                        <div class="detail-item">
                            <i class="fas fa-user"></i>
                            <span>Atendente: <?= $pedido['funcionario_nome'] ?></span>
                        </div>
                        <div class="detail-item">
                            <i class="fas fa-box"></i>
                            <span><?= $pedido['total_itens'] ?> itens</span>
                        </div>
                        <div class="detail-item">
                            <i class="fas fa-money-bill-wave"></i>
                            <span>Total: <?= number_format($pedido['valor_total'] ?? 0, 2, ',', '.') ?> MZN</span>
                        </div>
                    </div>
                    
                    <div class="pedido-actions">
                        <button class="btn btn-sm btn-outline" onclick="verDetalhesPedido(<?= $pedido['id'] ?>)">
                            <i class="fas fa-eye"></i> Detalhes
                        </button>
                        
                        <?php if (in_array($pedido['status'], ['pendente', 'preparando', 'pronto'])): ?>
                        <div class="status-actions">
                            <form method="POST" class="status-form">
                                <input type="hidden" name="pedido_id" value="<?= $pedido['id'] ?>">
                                <select name="novo_status" onchange="this.form.submit()">
                                    <option value="">Mudar status</option>
                                    <?php
                                    $status_options = [
                                        'pendente' => 'Pendente',
                                        'preparando' => 'Preparando', 
                                        'pronto' => 'Pronto',
                                        'entregue' => 'Entregue',
                                        'cancelado' => 'Cancelado'
                                    ];
                                    
                                    foreach ($status_options as $value => $label):
                                        if ($value !== $pedido['status']):
                                    ?>
                                    <option value="<?= $value ?>"><?= $label ?></option>
                                    <?php endif; endforeach; ?>
                                </select>
                                <input type="hidden" name="atualizar_status" value="1">
                            </form>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Modal Detalhes do Pedido -->
    <div id="modalPedido" class="modal">
        <div class="modal-content large">
            <div class="modal-header">
                <h3>Detalhes do Pedido</h3>
                <span class="close">&times;</span>
            </div>
            <div class="modal-body" id="modalPedidoContent">
                <!-- Conteúdo carregado via AJAX -->
            </div>
        </div>
    </div>

    <script>
        function verDetalhesPedido(pedidoId) {
            fetch(`ajax_detalhes_pedido.php?id=${pedidoId}`)
                .then(response => response.text())
                .then(html => {
                    document.getElementById('modalPedidoContent').innerHTML = html;
                    document.getElementById('modalPedido').style.display = 'block';
                })
                .catch(error => {
                    console.error('Erro:', error);
                    alert('Erro ao carregar detalhes do pedido');
                });
        }

        // Fechar modal
        document.querySelector('.close').addEventListener('click', function() {
            document.getElementById('modalPedido').style.display = 'none';
        });

        // Fechar modal ao clicar fora
        window.addEventListener('click', function(event) {
            const modal = document.getElementById('modalPedido');
            if (event.target === modal) {
                modal.style.display = 'none';
            }
        });
    </script>
</body>
</html>