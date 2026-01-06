<?php
// vendor/store.php
session_start();
require_once '../api/config/database.php';

// Verificar se usuário está autenticado e é vendedor
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'seller') {
    header("Location: ../index.html");
    exit();
}

$database = new Database();
$db = $database->getConnection();

$user_id = $_SESSION['user_id'];

// Obter informações do vendedor
$query = "SELECT * FROM users WHERE id = $user_id";
$result = $db->query($query);
$seller = $result->fetch_assoc();

// Obter estatísticas
$stats_query = "SELECT 
    (SELECT COUNT(*) FROM products WHERE seller_id = $user_id) as total_products,
    (SELECT COUNT(*) FROM orders o JOIN order_items oi ON o.id = oi.order_id WHERE oi.seller_id = $user_id) as total_orders,
    (SELECT SUM(oi.price * oi.quantity) FROM orders o JOIN order_items oi ON o.id = oi.order_id WHERE oi.seller_id = $user_id AND o.payment_status = 'paid') as total_revenue,
    (SELECT COUNT(*) FROM live_streams WHERE seller_id = $user_id) as total_streams";

$stats_result = $db->query($stats_query);
$stats = $stats_result->fetch_assoc();

// Obter produtos recentes
$products_query = "SELECT * FROM products WHERE seller_id = $user_id ORDER BY created_at DESC LIMIT 5";
$products_result = $db->query($products_query);

// Obter pedidos recentes
$orders_query = "SELECT o.*, u.name as customer_name 
                 FROM orders o 
                 JOIN order_items oi ON o.id = oi.order_id 
                 JOIN users u ON o.customer_id = u.id 
                 WHERE oi.seller_id = $user_id 
                 ORDER BY o.created_at DESC 
                 LIMIT 5";
$orders_result = $db->query($orders_query);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - <?php echo htmlspecialchars($seller['store_name']); ?></title>
    <link rel="stylesheet" href="../styles/main.css">
    <link rel="stylesheet" href="../styles/dashboard.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="dashboard-container">
        <!-- Sidebar -->
        <div class="dashboard-sidebar">
            <div class="sidebar-header">
                <h2><i class="fas fa-store"></i> <?php echo htmlspecialchars($seller['store_name']); ?></h2>
                <p><?php echo htmlspecialchars($seller['email']); ?></p>
            </div>
            
            <nav class="sidebar-nav">
                <ul>
                    <li class="active"><a href="#"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                    <li><a href="#"><i class="fas fa-box"></i> Produtos</a></li>
                    <li><a href="#"><i class="fas fa-shopping-cart"></i> Pedidos</a></li>
                    <li><a href="#"><i class="fas fa-video"></i> Lives</a></li>
                    <li><a href="#"><i class="fas fa-chart-line"></i> Estatísticas</a></li>
                    <li><a href="#"><i class="fas fa-cog"></i> Configurações</a></li>
                    <li><a href="#"><i class="fas fa-wallet"></i> Pagamentos</a></li>
                    <li><a href="../index.html"><i class="fas fa-home"></i> Voltar ao Site</a></li>
                </ul>
            </nav>
            
            <div class="sidebar-footer">
                <a href="../api/users/logout.php" class="btn-outline"><i class="fas fa-sign-out-alt"></i> Sair</a>
            </div>
        </div>
        
        <!-- Main Content -->
        <div class="dashboard-main">
            <div class="dashboard-header">
                <h1>Dashboard do Vendedor</h1>
                <button class="btn-primary" id="startStreamBtn"><i class="fas fa-video"></i> Iniciar Live</button>
            </div>
            
            <!-- Stats Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon" style="background-color: #ff6b6b20;">
                        <i class="fas fa-box" style="color: #ff6b6b;"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $stats['total_products']; ?></h3>
                        <p>Produtos</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon" style="background-color: #4ecdc420;">
                        <i class="fas fa-shopping-cart" style="color: #4ecdc4;"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $stats['total_orders']; ?></h3>
                        <p>Pedidos</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon" style="background-color: #ffd16620;">
                        <i class="fas fa-money-bill-wave" style="color: #ffd166;"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo number_format($stats['total_revenue'], 2, ',', '.'); ?> Kz</h3>
                        <p>Receita Total</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon" style="background-color: #292f3620;">
                        <i class="fas fa-video" style="color: #292f36;"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $stats['total_streams']; ?></h3>
                        <p>Lives Realizadas</p>
                    </div>
                </div>
            </div>
            
            <!-- Recent Products -->
            <div class="dashboard-section">
                <div class="section-header">
                    <h2>Produtos Recentes</h2>
                    <a href="#" class="btn-outline">Ver Todos</a>
                </div>
                
                <div class="products-table">
                    <table>
                        <thead>
                            <tr>
                                <th>Produto</th>
                                <th>Preço</th>
                                <th>Estoque</th>
                                <th>Status</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($product = $products_result->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <div class="product-cell">
                                        <img src="<?php echo htmlspecialchars($product['image_url']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>">
                                        <div>
                                            <strong><?php echo htmlspecialchars($product['name']); ?></strong>
                                            <p class="product-category"><?php echo htmlspecialchars($product['category']); ?></p>
                                        </div>
                                    </div>
                                </td>
                                <td><?php echo number_format($product['price'], 2, ',', '.'); ?> Kz</td>
                                <td><?php echo $product['quantity']; ?></td>
                                <td>
                                    <span class="status-badge status-<?php echo $product['status']; ?>">
                                        <?php echo $product['status']; ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <button class="btn-small btn-outline"><i class="fas fa-edit"></i></button>
                                        <button class="btn-small btn-outline"><i class="fas fa-trash"></i></button>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
            <!-- Recent Orders -->
            <div class="dashboard-section">
                <div class="section-header">
                    <h2>Pedidos Recentes</h2>
                    <a href="#" class="btn-outline">Ver Todos</a>
                </div>
                
                <div class="orders-table">
                    <table>
                        <thead>
                            <tr>
                                <th>Pedido #</th>
                                <th>Cliente</th>
                                <th>Valor</th>
                                <th>Status</th>
                                <th>Data</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($order = $orders_result->fetch_assoc()): ?>
                            <tr>
                                <td>#<?php echo htmlspecialchars($order['order_number']); ?></td>
                                <td><?php echo htmlspecialchars($order['customer_name']); ?></td>
                                <td><?php echo number_format($order['total_amount'], 2, ',', '.'); ?> Kz</td>
                                <td>
                                    <span class="status-badge status-<?php echo $order['status']; ?>">
                                        <?php echo $order['status']; ?>
                                    </span>
                                </td>
                                <td><?php echo date('d/m/Y', strtotime($order['created_at'])); ?></td>
                                <td>
                                    <div class="action-buttons">
                                        <button class="btn-small btn-outline"><i class="fas fa-eye"></i></button>
                                        <button class="btn-small btn-primary"><i class="fas fa-check"></i></button>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <script src="../scripts/dashboard.js"></script>
</body>
</html>