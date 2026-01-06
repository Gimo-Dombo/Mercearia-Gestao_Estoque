<?php
// admin/dashboard.php
session_start();
require_once '../api/config/database.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);

// Verificar se é administrador
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: ../index.html");
    exit();
}

$user_id = $_SESSION['user_id'];

// Obter estatísticas do sistema
$stats = [];

// Total de usuários
$users_sql = "SELECT 
                COUNT(*) as total_users,
                SUM(CASE WHEN user_type = 'customer' THEN 1 ELSE 0 END) as total_customers,
                SUM(CASE WHEN user_type = 'seller' THEN 1 ELSE 0 END) as total_sellers,
                SUM(CASE WHEN user_type = 'admin' THEN 1 ELSE 0 END) as total_admins
              FROM users WHERE is_active = 1";
$users_result = $db->query($users_sql);
$stats['users'] = $users_result->fetch_assoc();

// Total de produtos
$products_sql = "SELECT 
                  COUNT(*) as total_products,
                  SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_products,
                  SUM(CASE WHEN status = 'out_of_stock' THEN 1 ELSE 0 END) as out_of_stock_products,
                  SUM(quantity) as total_stock,
                  SUM(view_count) as total_views,
                  SUM(total_sales) as total_sold
                FROM products";
$products_result = $db->query($products_sql);
$stats['products'] = $products_result->fetch_assoc();

// Total de pedidos
$orders_sql = "SELECT 
                COUNT(*) as total_orders,
                SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_orders,
                SUM(CASE WHEN status = 'processing' THEN 1 ELSE 0 END) as processing_orders,
                SUM(CASE WHEN status = 'shipped' THEN 1 ELSE 0 END) as shipped_orders,
                SUM(CASE WHEN status = 'delivered' THEN 1 ELSE 0 END) as delivered_orders,
                SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled_orders,
                SUM(total_amount) as total_revenue,
                AVG(total_amount) as avg_order_value
              FROM orders";
$orders_result = $db->query($orders_sql);
$stats['orders'] = $orders_result->fetch_assoc();

// Receita por mês (últimos 6 meses)
$revenue_sql = "SELECT 
                  DATE_FORMAT(created_at, '%Y-%m') as month,
                  COUNT(*) as order_count,
                  SUM(total_amount) as revenue
                FROM orders 
                WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
                  AND status NOT IN ('cancelled', 'refunded')
                GROUP BY DATE_FORMAT(created_at, '%Y-%m')
                ORDER BY month DESC";
$revenue_result = $db->query($revenue_sql);
$stats['revenue_by_month'] = [];
while ($row = $revenue_result->fetch_assoc()) {
    $stats['revenue_by_month'][] = $row;
}

// Produtos mais vendidos
$top_products_sql = "SELECT 
                      p.id,
                      p.name,
                      p.slug,
                      p.price,
                      pi.image_url,
                      SUM(oi.quantity) as total_sold,
                      SUM(oi.quantity * oi.unit_price) as revenue
                    FROM products p
                    LEFT JOIN order_items oi ON p.id = oi.product_id
                    LEFT JOIN product_images pi ON p.id = pi.product_id AND pi.is_primary = 1
                    GROUP BY p.id
                    ORDER BY total_sold DESC
                    LIMIT 10";
$top_products_result = $db->query($top_products_sql);
$stats['top_products'] = [];
while ($row = $top_products_result->fetch_assoc()) {
    $stats['top_products'][] = $row;
}

// Vendedores com melhor desempenho
$top_sellers_sql = "SELECT 
                      u.id,
                      u.store_name,
                      u.store_slug,
                      u.avatar_url,
                      COUNT(DISTINCT oi.order_id) as total_orders,
                      SUM(oi.quantity) as total_items_sold,
                      SUM(oi.quantity * oi.unit_price) as total_revenue
                    FROM users u
                    LEFT JOIN products p ON u.id = p.seller_id
                    LEFT JOIN order_items oi ON p.id = oi.product_id
                    WHERE u.user_type = 'seller'
                    GROUP BY u.id
                    ORDER BY total_revenue DESC
                    LIMIT 10";
$top_sellers_result = $db->query($top_sellers_sql);
$stats['top_sellers'] = [];
while ($row = $top_sellers_result->fetch_assoc()) {
    $stats['top_sellers'][] = $row;
}

// Pedidos recentes
$recent_orders_sql = "SELECT 
                        o.*,
                        u.name as customer_name,
                        u.email as customer_email
                      FROM orders o
                      LEFT JOIN users u ON o.customer_id = u.id
                      ORDER BY o.created_at DESC
                      LIMIT 10";
$recent_orders_result = $db->query($recent_orders_sql);
$stats['recent_orders'] = [];
while ($row = $recent_orders_result->fetch_assoc()) {
    $stats['recent_orders'][] = $row;
}

// Atividades recentes
$recent_activities_sql = "SELECT 
                            al.*,
                            u.name as user_name,
                            u.avatar_url
                          FROM activity_logs al
                          LEFT JOIN users u ON al.user_id = u.id
                          ORDER BY al.created_at DESC
                          LIMIT 20";
$recent_activities_result = $db->query($recent_activities_sql);
$stats['recent_activities'] = [];
while ($row = $recent_activities_result->fetch_assoc()) {
    $stats['recent_activities'][] = $row;
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - FashionHub</title>
    <link rel="stylesheet" href="../styles/main.css">
    <link rel="stylesheet" href="../styles/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.css">
</head>
<body>
    <div class="admin-container">
        <!-- Sidebar -->
        <aside class="admin-sidebar">
            <div class="sidebar-header">
                <div class="admin-logo">
                    <i class="fas fa-crown"></i>
                    <h2>FashionHub Admin</h2>
                </div>
                <div class="admin-user">
                    <img src="<?php echo $_SESSION['avatar_url'] ?? 'https://ui-avatars.com/api/?name=Admin&background=ff6b6b&color=fff'; ?>" 
                         alt="Admin">
                    <div>
                        <h4><?php echo $_SESSION['user_name'] ?? 'Administrador'; ?></h4>
                        <p>Administrador</p>
                    </div>
                </div>
            </div>
            
            <nav class="sidebar-nav">
                <ul>
                    <li class="active">
                        <a href="dashboard.php">
                            <i class="fas fa-tachometer-alt"></i>
                            <span>Dashboard</span>
                        </a>
                    </li>
                    <li>
                        <a href="orders.php">
                            <i class="fas fa-shopping-cart"></i>
                            <span>Pedidos</span>
                            <span class="badge"><?php echo $stats['orders']['pending_orders'] ?? 0; ?></span>
                        </a>
                    </li>
                    <li>
                        <a href="products.php">
                            <i class="fas fa-box"></i>
                            <span>Produtos</span>
                        </a>
                    </li>
                    <li>
                        <a href="users.php">
                            <i class="fas fa-users"></i>
                            <span>Usuários</span>
                        </a>
                    </li>
                    <li>
                        <a href="sellers.php">
                            <i class="fas fa-store"></i>
                            <span>Vendedores</span>
                        </a>
                    </li>
                    <li>
                        <a href="categories.php">
                            <i class="fas fa-tags"></i>
                            <span>Categorias</span>
                        </a>
                    </li>
                    <li>
                        <a href="coupons.php">
                            <i class="fas fa-ticket-alt"></i>
                            <span>Cupons</span>
                        </a>
                    </li>
                    <li>
                        <a href="reviews.php">
                            <i class="fas fa-star"></i>
                            <span>Avaliações</span>
                        </a>
                    </li>
                    <li>
                        <a href="settings.php">
                            <i class="fas fa-cog"></i>
                            <span>Configurações</span>
                        </a>
                    </li>
                    <li>
                        <a href="reports.php">
                            <i class="fas fa-chart-bar"></i>
                            <span>Relatórios</span>
                        </a>
                    </li>
                </ul>
            </nav>
            
            <div class="sidebar-footer">
                <a href="../index.html" class="btn-outline">
                    <i class="fas fa-home"></i> Ver Site
                </a>
                <a href="../api/users/logout.php" class="btn-outline">
                    <i class="fas fa-sign-out-alt"></i> Sair
                </a>
            </div>
        </aside>
        
        <!-- Main Content -->
        <main class="admin-main">
            <header class="admin-header">
                <div class="header-left">
                    <h1>Dashboard</h1>
                    <p class="last-updated">Última atualização: <?php echo date('d/m/Y H:i:s'); ?></p>
                </div>
                <div class="header-right">
                    <div class="date-filter">
                        <select id="dateRange">
                            <option value="today">Hoje</option>
                            <option value="yesterday">Ontem</option>
                            <option value="week" selected>Esta Semana</option>
                            <option value="month">Este Mês</option>
                            <option value="year">Este Ano</option>
                        </select>
                    </div>
                    <button class="btn-primary" onclick="window.print()">
                        <i class="fas fa-print"></i> Imprimir
                    </button>
                </div>
            </header>
            
            <!-- Stats Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon revenue">
                        <i class="fas fa-money-bill-wave"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo number_format($stats['orders']['total_revenue'] ?? 0, 2, ',', '.'); ?> Kz</h3>
                        <p>Receita Total</p>
                        <span class="stat-change positive">
                            <i class="fas fa-arrow-up"></i> 12.5%
                        </span>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon orders">
                        <i class="fas fa-shopping-cart"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo number_format($stats['orders']['total_orders'] ?? 0); ?></h3>
                        <p>Total de Pedidos</p>
                        <span class="stat-change positive">
                            <i class="fas fa-arrow-up"></i> 8.2%
                        </span>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon users">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo number_format($stats['users']['total_users'] ?? 0); ?></h3>
                        <p>Total de Usuários</p>
                        <span class="stat-change positive">
                            <i class="fas fa-arrow-up"></i> 5.7%
                        </span>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon products">
                        <i class="fas fa-box"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo number_format($stats['products']['total_products'] ?? 0); ?></h3>
                        <p>Total de Produtos</p>
                        <span class="stat-change positive">
                            <i class="fas fa-arrow-up"></i> 3.4%
                        </span>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon avg-order">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo number_format($stats['orders']['avg_order_value'] ?? 0, 2, ',', '.'); ?> Kz</h3>
                        <p>Valor Médio do Pedido</p>
                        <span class="stat-change positive">
                            <i class="fas fa-arrow-up"></i> 2.1%
                        </span>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon conversion">
                        <i class="fas fa-percentage"></i>
                    </div>
                    <div class="stat-info">
                        <h3>3.8%</h3>
                        <p>Taxa de Conversão</p>
                        <span class="stat-change negative">
                            <i class="fas fa-arrow-down"></i> 0.5%
                        </span>
                    </div>
                </div>
            </div>
            
            <!-- Charts Section -->
            <div class="charts-section">
                <div class="chart-container">
                    <div class="chart-header">
                        <h3>Receita Mensal (Últimos 6 Meses)</h3>
                        <select id="revenueChartType">
                            <option value="bar">Barras</option>
                            <option value="line">Linha</option>
                        </select>
                    </div>
                    <div class="chart-wrapper">
                        <canvas id="revenueChart"></canvas>
                    </div>
                </div>
                
                <div class="chart-container">
                    <div class="chart-header">
                        <h3>Distribuição de Pedidos</h3>
                    </div>
                    <div class="chart-wrapper">
                        <canvas id="ordersChart"></canvas>
                    </div>
                </div>
            </div>
            
            <!-- Tables Section -->
            <div class="tables-section">
                <div class="table-container">
                    <div class="table-header">
                        <h3>Pedidos Recentes</h3>
                        <a href="orders.php" class="btn-small btn-outline">Ver Todos</a>
                    </div>
                    <div class="table-responsive">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>Nº Pedido</th>
                                    <th>Cliente</th>
                                    <th>Data</th>
                                    <th>Valor</th>
                                    <th>Status</th>
                                    <th>Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($stats['recent_orders'] as $order): ?>
                                <tr>
                                    <td>
                                        <a href="order-details.php?id=<?php echo $order['id']; ?>" class="order-number">
                                            <?php echo $order['order_number']; ?>
                                        </a>
                                    </td>
                                    <td>
                                        <div class="customer-info">
                                            <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($order['customer_name']); ?>&background=ff6b6b&color=fff" 
                                                 alt="<?php echo htmlspecialchars($order['customer_name']); ?>">
                                            <div>
                                                <strong><?php echo htmlspecialchars($order['customer_name']); ?></strong>
                                                <p><?php echo $order['customer_email']; ?></p>
                                            </div>
                                        </div>
                                    </td>
                                    <td><?php echo date('d/m/Y', strtotime($order['created_at'])); ?></td>
                                    <td><?php echo number_format($order['total_amount'], 2, ',', '.'); ?> Kz</td>
                                    <td>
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
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <a href="order-details.php?id=<?php echo $order['id']; ?>" 
                                               class="btn-small btn-outline" title="Ver">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <button class="btn-small btn-outline" title="Editar">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                
                <div class="table-container">
                    <div class="table-header">
                        <h3>Produtos Mais Vendidos</h3>
                        <a href="products.php" class="btn-small btn-outline">Ver Todos</a>
                    </div>
                    <div class="table-responsive">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>Produto</th>
                                    <th>Vendas</th>
                                    <th>Receita</th>
                                    <th>Estoque</th>
                                    <th>Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($stats['top_products'] as $product): ?>
                                <tr>
                                    <td>
                                        <div class="product-info">
                                            <img src="<?php echo htmlspecialchars($product['image_url'] ?? 'https://via.placeholder.com/40'); ?>" 
                                                 alt="<?php echo htmlspecialchars($product['name']); ?>"
                                                 onerror="this.src='https://via.placeholder.com/40'">
                                            <div>
                                                <strong><?php echo htmlspecialchars($product['name']); ?></strong>
                                                <p><?php echo number_format($product['price'], 2, ',', '.'); ?> Kz</p>
                                            </div>
                                        </div>
                                    </td>
                                    <td><?php echo $product['total_sold'] ?? 0; ?></td>
                                    <td><?php echo number_format($product['revenue'] ?? 0, 2, ',', '.'); ?> Kz</td>
                                    <td>
                                        <?php
                                        $stock_sql = "SELECT quantity FROM products WHERE id = ?";
                                        $stock_stmt = $db->prepare($stock_sql);
                                        $stock_stmt->bind_param("i", $product['id']);
                                        $stock_stmt->execute();
                                        $stock_result = $stock_stmt->get_result();
                                        $stock = $stock_result->fetch_assoc();
                                        
                                        $stock_class = ($stock['quantity'] ?? 0) > 10 ? 'in-stock' : 
                                                      (($stock['quantity'] ?? 0) > 0 ? 'low-stock' : 'out-of-stock');
                                        ?>
                                        <span class="stock-badge <?php echo $stock_class; ?>">
                                            <?php echo $stock['quantity'] ?? 0; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <a href="../product.php?id=<?php echo $product['id']; ?>" 
                                               target="_blank"
                                               class="btn-small btn-outline" title="Ver">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <a href="edit-product.php?id=<?php echo $product['id']; ?>" 
                                               class="btn-small btn-outline" title="Editar">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            
            <!-- Activities Section -->
            <div class="activities-section">
                <div class="activities-container">
                    <div class="activities-header">
                        <h3>Atividades Recentes</h3>
                    </div>
                    <div class="activities-list">
                        <?php foreach ($stats['recent_activities'] as $activity): ?>
                        <div class="activity-item">
                            <div class="activity-avatar">
                                <img src="<?php echo htmlspecialchars($activity['avatar_url'] ?? 'https://ui-avatars.com/api/?name=User&background=ff6b6b&color=fff'); ?>" 
                                     alt="<?php echo htmlspecialchars($activity['user_name'] ?? 'Usuário'); ?>">
                            </div>
                            <div class="activity-content">
                                <div class="activity-header">
                                    <strong><?php echo htmlspecialchars($activity['user_name'] ?? 'Usuário'); ?></strong>
                                    <span class="activity-time">
                                        <?php echo $this->timeAgo($activity['created_at']); ?>
                                    </span>
                                </div>
                                <p class="activity-message">
                                    <?php echo $this->getActivityMessage($activity); ?>
                                </p>
                                <?php if (!empty($activity['details'])): 
                                    $details = json_decode($activity['details'], true);
                                ?>
                                <div class="activity-details">
                                    <?php foreach ($details as $key => $value): ?>
                                    <span class="detail-item">
                                        <strong><?php echo $key; ?>:</strong> 
                                        <?php echo is_array($value) ? json_encode($value) : $value; ?>
                                    </span>
                                    <?php endforeach; ?>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </main>
    </div>
    
    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js"></script>
    <script>
    // Gráfico de Receita
    const revenueCtx = document.getElementById('revenueChart').getContext('2d');
    
    <?php
    $months = [];
    $revenues = [];
    
    foreach (array_reverse($stats['revenue_by_month']) as $data) {
        $months[] = date('M Y', strtotime($data['month'] . '-01'));
        $revenues[] = $data['revenue'];
    }
    ?>
    
    const revenueChart = new Chart(revenueCtx, {
        type: 'bar',
        data: {
            labels: <?php echo json_encode($months); ?>,
            datasets: [{
                label: 'Receita (Kz)',
                data: <?php echo json_encode($revenues); ?>,
                backgroundColor: 'rgba(255, 107, 107, 0.8)',
                borderColor: 'rgba(255, 107, 107, 1)',
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    display: false
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            return value.toLocaleString('pt-AO', {
                                style: 'currency',
                                currency: 'AOA',
                                minimumFractionDigits: 0
                            });
                        }
                    }
                }
            }
        }
    });
    
    // Gráfico de Distribuição de Pedidos
    const ordersCtx = document.getElementById('ordersChart').getContext('2d');
    
    const ordersChart = new Chart(ordersCtx, {
        type: 'doughnut',
        data: {
            labels: ['Pendentes', 'Confirmados', 'Processando', 'Enviados', 'Entregues', 'Cancelados'],
            datasets: [{
                data: [
                    <?php echo $stats['orders']['pending_orders'] ?? 0; ?>,
                    <?php echo $stats['orders']['confirmed_orders'] ?? 0; ?>,
                    <?php echo $stats['orders']['processing_orders'] ?? 0; ?>,
                    <?php echo $stats['orders']['shipped_orders'] ?? 0; ?>,
                    <?php echo $stats['orders']['delivered_orders'] ?? 0; ?>,
                    <?php echo $stats['orders']['cancelled_orders'] ?? 0; ?>
                ],
                backgroundColor: [
                    '#FF6B6B',
                    '#4ECDC4',
                    '#FFD166',
                    '#06D6A0',
                    '#118AB2',
                    '#EF476F'
                ]
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    position: 'right'
                }
            }
        }
    });
    
    // Alterar tipo de gráfico de receita
    document.getElementById('revenueChartType').addEventListener('change', function(e) {
        revenueChart.config.type = e.target.value;
        revenueChart.update();
    });
    
    // Filtrar por data
    document.getElementById('dateRange').addEventListener('change', function(e) {
        // Implementar filtro por data
        console.log('Filtrar por:', e.target.value);
    });
    
    // Funções auxiliares PHP
    <?php
    function timeAgo($datetime) {
        $time = strtotime($datetime);
        $now = time();
        $diff = $now - $time;
        
        if ($diff < 60) {
            return 'agora mesmo';
        } elseif ($diff < 3600) {
            $mins = floor($diff / 60);
            return "há {$mins} min";
        } elseif ($diff < 86400) {
            $hours = floor($diff / 3600);
            return "há {$hours} h";
        } elseif ($diff < 604800) {
            $days = floor($diff / 86400);
            return "há {$days} dia" . ($days > 1 ? 's' : '');
        } else {
            return date('d/m/Y', $time);
        }
    }
    
    function getActivityMessage($activity) {
        $actions = [
            'order_created' => 'criou um novo pedido',
            'order_status_update' => 'atualizou o status de um pedido',
            'product_created' => 'adicionou um novo produto',
            'product_updated' => 'atualizou um produto',
            'user_registered' => 'cadastrou um novo usuário',
            'login' => 'fez login no sistema',
            'logout' => 'saiu do sistema'
        ];
        
        $message = $actions[$activity['action']] ?? $activity['action'];
        
        if ($activity['entity_type'] && $activity['entity_id']) {
            $message .= " (#{$activity['entity_id']})";
        }
        
        return $message;
    }
    ?>
    </script>
</body>
</html>