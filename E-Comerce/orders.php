<?php
// orders.php
session_start();
require_once 'api/config/database.php';

$database = new Database();
$db = $database->getConnection();

// Verificar autenticação
if (!isset($_SESSION['user_id'])) {
    header("Location: index.html");
    exit();
}

$user_id = $_SESSION['user_id'];

// Parâmetros de filtro
$status = isset($_GET['status']) ? $_GET['status'] : 'all';
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';
$search = isset($_GET['search']) ? $_GET['search'] : '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Construir query
$where = "WHERE o.customer_id = ?";
$params = [$user_id];
$types = "i";

if ($status !== 'all') {
    $where .= " AND o.status = ?";
    $params[] = $status;
    $types .= "s";
}

if ($date_from) {
    $where .= " AND DATE(o.created_at) >= ?";
    $params[] = $date_from;
    $types .= "s";
}

if ($date_to) {
    $where .= " AND DATE(o.created_at) <= ?";
    $params[] = $date_to;
    $types .= "s";
}

if ($search) {
    $where .= " AND (o.order_number LIKE ? OR p.name LIKE ?)";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
    $types .= "ss";
}

// Obter pedidos
$sql = "SELECT 
            o.*,
            COUNT(DISTINCT oi.id) as items_count,
            SUM(oi.quantity * oi.unit_price) as subtotal,
            SUM(oi.quantity) as total_quantity
        FROM orders o
        LEFT JOIN order_items oi ON o.id = oi.order_id
        LEFT JOIN products p ON oi.product_id = p.id
        $where
        GROUP BY o.id
        ORDER BY o.created_at DESC
        LIMIT ? OFFSET ?";

$params[] = $limit;
$params[] = $offset;
$types .= "ii";

$stmt = $db->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();
$orders = $result->fetch_all(MYSQLI_ASSOC);

// Contagem total
$count_sql = "SELECT COUNT(DISTINCT o.id) as total 
              FROM orders o
              LEFT JOIN order_items oi ON o.id = oi.order_id
              LEFT JOIN products p ON oi.product_id = p.id
              $where";

$count_stmt = $db->prepare($count_sql);
$count_stmt->bind_param(substr($types, 0, -2), ...array_slice($params, 0, -2));
$count_stmt->execute();
$count_result = $count_stmt->get_result();
$total_count = $count_result->fetch_assoc()['total'];
$total_pages = ceil($total_count / $limit);

// Estatísticas
$stats_sql = "SELECT 
                status,
                COUNT(*) as count,
                SUM(total_amount) as total
              FROM orders 
              WHERE customer_id = ?
              GROUP BY status";
$stats_stmt = $db->prepare($stats_sql);
$stats_stmt->bind_param("i", $user_id);
$stats_stmt->execute();
$stats_result = $stats_stmt->get_result();

$order_stats = [
    'all' => 0,
    'pending' => 0,
    'confirmed' => 0,
    'processing' => 0,
    'shipped' => 0,
    'delivered' => 0,
    'cancelled' => 0,
    'total_amount' => 0
];

while ($row = $stats_result->fetch_assoc()) {
    $order_stats[$row['status']] = $row['count'];
    $order_stats['all'] += $row['count'];
    $order_stats['total_amount'] += $row['total'];
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Meus Pedidos - FashionHub</title>
    <?php include 'includes/head.php'; ?>
    <link rel="stylesheet" href="styles/orders.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="orders-page">
        <div class="container">
            <div class="page-header">
                <div class="breadcrumb">
                    <a href="index.html">Início</a>
                    <span>/</span>
                    <a href="profile.php">Meu Perfil</a>
                    <span>/</span>
                    <span>Meus Pedidos</span>
                </div>
                <h1>Meus Pedidos</h1>
            </div>
            
            <div class="orders-container">
                <!-- Sidebar de Filtros -->
                <aside class="orders-sidebar">
                    <div class="stats-card">
                        <h3>Estatísticas</h3>
                        <div class="stats-grid">
                            <div class="stat-item">
                                <div class="stat-value"><?php echo $order_stats['all']; ?></div>
                                <div class="stat-label">Total de Pedidos</div>
                            </div>
                            <div class="stat-item">
                                <div class="stat-value"><?php echo number_format($order_stats['total_amount'], 2, ',', '.'); ?> Kz</div>
                                <div class="stat-label">Total Gastos</div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="filters-card">
                        <h3>Filtrar por Status</h3>
                        <div class="status-filters">
                            <a href="orders.php?status=all" 
                               class="status-filter <?php echo $status === 'all' ? 'active' : ''; ?>">
                                <span>Todos</span>
                                <span class="filter-count"><?php echo $order_stats['all']; ?></span>
                            </a>
                            <a href="orders.php?status=pending" 
                               class="status-filter <?php echo $status === 'pending' ? 'active' : ''; ?>">
                                <span>Pendentes</span>
                                <span class="filter-count"><?php echo $order_stats['pending']; ?></span>
                            </a>
                            <a href="orders.php?status=confirmed" 
                               class="status-filter <?php echo $status === 'confirmed' ? 'active' : ''; ?>">
                                <span>Confirmados</span>
                                <span class="filter-count"><?php echo $order_stats['confirmed']; ?></span>
                            </a>
                            <a href="orders.php?status=processing" 
                               class="status-filter <?php echo $status === 'processing' ? 'active' : ''; ?>">
                                <span>Processando</span>
                                <span class="filter-count"><?php echo $order_stats['processing']; ?></span>
                            </a>
                            <a href="orders.php?status=shipped" 
                               class="status-filter <?php echo $status === 'shipped' ? 'active' : ''; ?>">
                                <span>Enviados</span>
                                <span class="filter-count"><?php echo $order_stats['shipped']; ?></span>
                            </a>
                            <a href="orders.php?status=delivered" 
                               class="status-filter <?php echo $status === 'delivered' ? 'active' : ''; ?>">
                                <span>Entregues</span>
                                <span class="filter-count"><?php echo $order_stats['delivered']; ?></span>
                            </a>
                            <a href="orders.php?status=cancelled" 
                               class="status-filter <?php echo $status === 'cancelled' ? 'active' : ''; ?>">
                                <span>Cancelados</span>
                                <span class="filter-count"><?php echo $order_stats['cancelled']; ?></span>
                            </a>
                        </div>
                    </div>
                    
                    <div class="date-filter-card">
                        <h3>Filtrar por Data</h3>
                        <form id="dateFilterForm" method="GET">
                            <div class="form-group">
                                <label>De:</label>
                                <input type="date" name="date_from" value="<?php echo $date_from; ?>">
                            </div>
                            <div class="form-group">
                                <label>Até:</label>
                                <input type="date" name="date_to" value="<?php echo $date_to; ?>">
                            </div>
                            <button type="submit" class="btn-primary btn-block">Aplicar</button>
                            <?php if ($date_from || $date_to): ?>
                            <a href="orders.php" class="btn-outline btn-block">Limpar Filtro</a>
                            <?php endif; ?>
                        </form>
                    </div>
                </aside>
                
                <!-- Lista de Pedidos -->
                <main class="orders-main">
                    <div class="orders-toolbar">
                        <div class="search-orders">
                            <form method="GET">
                                <input type="text" name="search" placeholder="Buscar pedido ou produto..." 
                                       value="<?php echo htmlspecialchars($search); ?>">
                                <button type="submit"><i class="fas fa-search"></i></button>
                            </form>
                        </div>
                        
                        <div class="export-options">
                            <button class="btn-outline" id="exportBtn">
                                <i class="fas fa-download"></i> Exportar
                            </button>
                        </div>
                    </div>
                    
                    <?php if (empty($orders)): ?>
                    <div class="no-orders">
                        <div class="no-orders-icon">
                            <i class="fas fa-shopping-bag"></i>
                        </div>
                        <h3>Nenhum pedido encontrado</h3>
                        <p>Você ainda não fez nenhuma compra</p>
                        <a href="products.php" class="btn-primary">Começar a Comprar</a>
                    </div>
                    <?php else: ?>
                    <div class="orders-list">
                        <?php foreach ($orders as $order): ?>
                        <div class="order-card">
                            <div class="order-header">
                                <div class="order-info">
                                    <div class="order-number">
                                        <strong>Pedido #<?php echo $order['order_number']; ?></strong>
                                        <span class="order-date">
                                            <?php echo date('d/m/Y H:i', strtotime($order['created_at'])); ?>
                                        </span>
                                    </div>
                                    <div class="order-status">
                                        <span class="status-badge status-<?php echo $order['status']; ?>">
                                            <?php 
                                            $status_labels = [
                                                'pending' => 'Pendente',
                                                'confirmed' => 'Confirmado',
                                                'processing' => 'Processando',
                                                'shipped' => 'Enviado',
                                                'delivered' => 'Entregue',
                                                'cancelled' => 'Cancelado'
                                            ];
                                            echo $status_labels[$order['status']] ?? $order['status'];
                                            ?>
                                        </span>
                                    </div>
                                </div>
                                <div class="order-total">
                                    <strong><?php echo number_format($order['total_amount'], 2, ',', '.'); ?> Kz</strong>
                                    <span><?php echo $order['items_count']; ?> itens</span>
                                </div>
                            </div>
                            
                            <div class="order-items">
                                <?php 
                                // Buscar itens do pedido
                                $items_sql = "SELECT 
                                                oi.*,
                                                p.name,
                                                p.slug,
                                                pi.image_url
                                              FROM order_items oi
                                              JOIN products p ON oi.product_id = p.id
                                              LEFT JOIN product_images pi ON p.id = pi.product_id AND pi.is_primary = 1
                                              WHERE oi.order_id = ?
                                              LIMIT 3";
                                $items_stmt = $db->prepare($items_sql);
                                $items_stmt->bind_param("i", $order['id']);
                                $items_stmt->execute();
                                $items_result = $items_stmt->get_result();
                                $items = $items_result->fetch_all(MYSQLI_ASSOC);
                                
                                foreach ($items as $item):
                                ?>
                                <div class="order-item">
                                    <div class="item-image">
                                        <img src="<?php echo htmlspecialchars($item['image_url'] ?? 'https://via.placeholder.com/60'); ?>" 
                                             alt="<?php echo htmlspecialchars($item['name']); ?>">
                                    </div>
                                    <div class="item-details">
                                        <h4>
                                            <a href="product-details.php?slug=<?php echo $item['slug']; ?>">
                                                <?php echo htmlspecialchars($item['name']); ?>
                                            </a>
                                        </h4>
                                        <div class="item-meta">
                                            <span>Quantidade: <?php echo $item['quantity']; ?></span>
                                            <span>Tamanho: <?php echo $item['size']; ?></span>
                                            <span>Cor: <?php echo $item['color']; ?></span>
                                        </div>
                                    </div>
                                    <div class="item-price">
                                        <?php echo number_format($item['unit_price'], 2, ',', '.'); ?> Kz
                                    </div>
                                </div>
                                <?php endforeach; ?>
                                
                                <?php if ($order['items_count'] > 3): ?>
                                <div class="more-items">
                                    +<?php echo $order['items_count'] - 3; ?> mais itens
                                </div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="order-actions">
                                <a href="order-details.php?id=<?php echo $order['id']; ?>" 
                                   class="btn-outline">
                                    <i class="fas fa-eye"></i> Ver Detalhes
                                </a>
                                
                                <?php if ($order['status'] === 'delivered'): ?>
                                <a href="track-order.php?id=<?php echo $order['id']; ?>" 
                                   class="btn-outline">
                                    <i class="fas fa-truck"></i> Rastrear Entrega
                                </a>
                                
                                <button class="btn-outline rate-order-btn" 
                                        data-id="<?php echo $order['id']; ?>">
                                    <i class="fas fa-star"></i> Avaliar
                                </button>
                                
                                <button class="btn-outline reorder-btn" 
                                        data-id="<?php echo $order['id']; ?>">
                                    <i class="fas fa-redo"></i> Comprar Novamente
                                </button>
                                <?php endif; ?>
                                
                                <?php if ($order['status'] === 'pending'): ?>
                                <button class="btn-outline cancel-order-btn" 
                                        data-id="<?php echo $order['id']; ?>">
                                    <i class="fas fa-times"></i> Cancelar Pedido
                                </button>
                                <?php endif; ?>
                                
                                <?php if (in_array($order['status'], ['delivered', 'shipped'])): ?>
                                <a href="returns.php?order=<?php echo $order['id']; ?>" 
                                   class="btn-outline">
                                    <i class="fas fa-undo"></i> Solicitar Devolução
                                </a>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <!-- Paginação -->
                    <?php if ($total_pages > 1): ?>
                    <div class="pagination">
                        <?php if ($page > 1): ?>
                        <a href="?status=<?php echo $status; ?>&date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>&search=<?php echo $search; ?>&page=<?php echo $page - 1; ?>" 
                           class="page-prev">
                            <i class="fas fa-chevron-left"></i> Anterior
                        </a>
                        <?php endif; ?>
                        
                        <div class="page-numbers">
                            <?php 
                            $start = max(1, $page - 2);
                            $end = min($total_pages, $page + 2);
                            
                            for ($i = $start; $i <= $end; $i++): 
                            ?>
                            <a href="?status=<?php echo $status; ?>&date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>&search=<?php echo $search; ?>&page=<?php echo $i; ?>" 
                               class="<?php echo $i === $page ? 'active' : ''; ?>">
                                <?php echo $i; ?>
                            </a>
                            <?php endfor; ?>
                        </div>
                        
                        <?php if ($page < $total_pages): ?>
                        <a href="?status=<?php echo $status; ?>&date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>&search=<?php echo $search; ?>&page=<?php echo $page + 1; ?>" 
                           class="page-next">
                            Próxima <i class="fas fa-chevron-right"></i>
                        </a>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                    <?php endif; ?>
                </main>
            </div>
        </div>
    </div>
    
    <!-- Modal de Cancelamento -->
    <div id="cancelOrderModal" class="modal">
        <div class="modal-content">
            <span class="close-modal">&times;</span>
            <h3>Cancelar Pedido</h3>
            <form id="cancelOrderForm">
                <input type="hidden" id="cancelOrderId">
                <div class="form-group">
                    <label>Motivo do Cancelamento</label>
                    <select id="cancelReason" required>
                        <option value="">Selecione um motivo</option>
                        <option value="changed_mind">Mudei de ideia</option>
                        <option value="found_cheaper">Encontrei mais barato</option>
                        <option value="shipping_time">Prazo de entrega muito longo</option>
                        <option value="wrong_item">Item errado selecionado</option>
                        <option value="other">Outro</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Comentários Adicionais (opcional)</label>
                    <textarea id="cancelComments" rows="3"></textarea>
                </div>
                <div class="modal-actions">
                    <button type="button" class="btn-outline cancel-btn">Voltar</button>
                    <button type="submit" class="btn-primary">Confirmar Cancelamento</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Modal de Avaliação -->
    <div id="rateOrderModal" class="modal">
        <div class="modal-content">
            <span class="close-modal">&times;</span>
            <h3>Avaliar Pedido</h3>
            <form id="rateOrderForm">
                <input type="hidden" id="rateOrderId">
                <div class="rating-section">
                    <h4>Avaliação Geral</h4>
                    <div class="star-rating" id="overallRating">
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                        <i class="fas fa-star" data-value="<?php echo $i; ?>"></i>
                        <?php endfor; ?>
                    </div>
                    <input type="hidden" id="overallRatingValue" required>
                </div>
                
                <div class="rating-section">
                    <h4>Qualidade do Produto</h4>
                    <div class="star-rating" id="qualityRating">
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                        <i class="fas fa-star" data-value="<?php echo $i; ?>"></i>
                        <?php endfor; ?>
                    </div>
                    <input type="hidden" id="qualityRatingValue" required>
                </div>
                
                <div class="rating-section">
                    <h4>Atendimento do Vendedor</h4>
                    <div class="star-rating" id="sellerRating">
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                        <i class="fas fa-star" data-value="<?php echo $i; ?>"></i>
                        <?php endfor; ?>
                    </div>
                    <input type="hidden" id="sellerRatingValue" required>
                </div>
                
                <div class="rating-section">
                    <h4>Velocidade da Entrega</h4>
                    <div class="star-rating" id="deliveryRating">
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                        <i class="fas fa-star" data-value="<?php echo $i; ?>"></i>
                        <?php endfor; ?>
                    </div>
                    <input type="hidden" id="deliveryRatingValue" required>
                </div>
                
                <div class="form-group">
                    <label>Comentários (opcional)</label>
                    <textarea id="ratingComments" rows="4" placeholder="Conte-nos sobre sua experiência..."></textarea>
                </div>
                
                <div class="form-group">
                    <label class="checkbox">
                        <input type="checkbox" id="anonymousRating">
                        <span>Avaliar anonimamente</span>
                    </label>
                </div>
                
                <div class="modal-actions">
                    <button type="button" class="btn-outline cancel-btn">Cancelar</button>
                    <button type="submit" class="btn-primary">Enviar Avaliação</button>
                </div>
            </form>
        </div>
    </div>
    
    <?php include 'includes/footer.php'; ?>
    
    <script src="scripts/orders.js"></script>
    <script>
        $(document).ready(function() {
            // Inicializar funcionalidades dos pedidos
            initOrderActions();
            initStarRatings();
        });
    </script>
</body>
</html>