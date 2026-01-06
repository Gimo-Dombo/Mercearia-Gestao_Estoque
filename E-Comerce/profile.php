<?php
// profile.php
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

// Buscar informações do usuário
$sql = "SELECT 
            u.*,
            up.avatar_url,
            up.bio,
            up.date_of_birth,
            up.gender,
            up.address,
            up.city,
            up.country,
            up.postal_code,
            up.preferences
        FROM users u
        LEFT JOIN user_profiles up ON u.id = up.user_id
        WHERE u.id = ?";
        
$stmt = $db->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

// Buscar endereços
$address_sql = "SELECT * FROM user_addresses WHERE user_id = ? ORDER BY is_default DESC";
$address_stmt = $db->prepare($address_sql);
$address_stmt->bind_param("i", $user_id);
$address_stmt->execute();
$address_result = $address_stmt->get_result();
$addresses = $address_result->fetch_all(MYSQLI_ASSOC);

// Buscar pedidos recentes
$orders_sql = "SELECT 
                    o.*,
                    COUNT(oi.id) as items_count,
                    SUM(oi.quantity * oi.unit_price) as total
                FROM orders o
                JOIN order_items oi ON o.id = oi.order_id
                WHERE o.customer_id = ?
                GROUP BY o.id
                ORDER BY o.created_at DESC
                LIMIT 5";
$orders_stmt = $db->prepare($orders_sql);
$orders_stmt->bind_param("i", $user_id);
$orders_stmt->execute();
$orders_result = $orders_stmt->get_result();
$recent_orders = $orders_result->fetch_all(MYSQLI_ASSOC);

// Buscar reviews
$reviews_sql = "SELECT 
                    r.*,
                    p.name as product_name,
                    p.slug as product_slug
                FROM reviews r
                JOIN products p ON r.product_id = p.id
                WHERE r.user_id = ?
                ORDER BY r.created_at DESC
                LIMIT 5";
$reviews_stmt = $db->prepare($reviews_sql);
$reviews_stmt->bind_param("i", $user_id);
$reviews_stmt->execute();
$reviews_result = $reviews_stmt->get_result();
$recent_reviews = $reviews_result->fetch_all(MYSQLI_ASSOC);

// Estatísticas
$stats_sql = "SELECT 
                (SELECT COUNT(*) FROM orders WHERE customer_id = ?) as total_orders,
                (SELECT COUNT(*) FROM wishlist WHERE user_id = ?) as total_wishlist,
                (SELECT COUNT(*) FROM reviews WHERE user_id = ?) as total_reviews,
                (SELECT COUNT(*) FROM order_items oi 
                 JOIN orders o ON oi.order_id = o.id 
                 WHERE o.customer_id = ?) as total_items";
                 
$stats_stmt = $db->prepare($stats_sql);
$stats_stmt->bind_param("iiii", $user_id, $user_id, $user_id, $user_id);
$stats_stmt->execute();
$stats_result = $stats_stmt->get_result();
$stats = $stats_result->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Meu Perfil - FashionHub</title>
    <?php include 'includes/head.php'; ?>
    <link rel="stylesheet" href="styles/profile.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="profile-page">
        <div class="container">
            <div class="page-header">
                <div class="breadcrumb">
                    <a href="index.html">Início</a>
                    <span>/</span>
                    <span>Meu Perfil</span>
                </div>
                <h1>Meu Perfil</h1>
            </div>
            
            <div class="profile-container">
                <!-- Sidebar -->
                <aside class="profile-sidebar">
                    <div class="profile-card">
                        <div class="profile-avatar">
                            <img src="<?php echo htmlspecialchars($user['avatar_url'] ?? 'https://ui-avatars.com/api/?name=' . urlencode($user['first_name'] . ' ' . $user['last_name']) . '&background=ff6b6b&color=fff'); ?>" 
                                 alt="<?php echo htmlspecialchars($user['first_name']); ?>"
                                 id="profileAvatar">
                            <button class="change-avatar-btn" id="changeAvatarBtn">
                                <i class="fas fa-camera"></i>
                            </button>
                        </div>
                        <div class="profile-info">
                            <h2 id="profileName"><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></h2>
                            <p id="profileEmail"><?php echo htmlspecialchars($user['email']); ?></p>
                            <p class="member-since">
                                <i class="fas fa-calendar"></i>
                                Membro desde <?php echo date('d/m/Y', strtotime($user['created_at'])); ?>
                            </p>
                        </div>
                    </div>
                    
                    <nav class="profile-nav">
                        <a href="#personal" class="profile-nav-item active">
                            <i class="fas fa-user"></i>
                            <span>Dados Pessoais</span>
                        </a>
                        <a href="#orders" class="profile-nav-item">
                            <i class="fas fa-shopping-bag"></i>
                            <span>Meus Pedidos</span>
                            <span class="nav-badge"><?php echo $stats['total_orders']; ?></span>
                        </a>
                        <a href="#addresses" class="profile-nav-item">
                            <i class="fas fa-map-marker-alt"></i>
                            <span>Endereços</span>
                        </a>
                        <a href="#wishlist" class="profile-nav-item">
                            <i class="fas fa-heart"></i>
                            <span>Lista de Desejos</span>
                            <span class="nav-badge"><?php echo $stats['total_wishlist']; ?></span>
                        </a>
                        <a href="#reviews" class="profile-nav-item">
                            <i class="fas fa-star"></i>
                            <span>Minhas Avaliações</span>
                            <span class="nav-badge"><?php echo $stats['total_reviews']; ?></span>
                        </a>
                        <a href="#security" class="profile-nav-item">
                            <i class="fas fa-shield-alt"></i>
                            <span>Segurança</span>
                        </a>
                        <a href="#notifications" class="profile-nav-item">
                            <i class="fas fa-bell"></i>
                            <span>Notificações</span>
                        </a>
                        <a href="vendor/dashboard.php" class="profile-nav-item" 
                           style="<?php echo $user['user_type'] === 'seller' ? '' : 'display: none;' ?>">
                            <i class="fas fa-store"></i>
                            <span>Área do Vendedor</span>
                        </a>
                    </nav>
                    
                    <div class="profile-stats">
                        <div class="stat-item">
                            <div class="stat-icon orders">
                                <i class="fas fa-shopping-bag"></i>
                            </div>
                            <div class="stat-info">
                                <h3><?php echo $stats['total_orders']; ?></h3>
                                <p>Pedidos</p>
                            </div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-icon items">
                                <i class="fas fa-box"></i>
                            </div>
                            <div class="stat-info">
                                <h3><?php echo $stats['total_items']; ?></h3>
                                <p>Itens Comprados</p>
                            </div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-icon reviews">
                                <i class="fas fa-star"></i>
                            </div>
                            <div class="stat-info">
                                <h3><?php echo $stats['total_reviews']; ?></h3>
                                <p>Avaliações</p>
                            </div>
                        </div>
                    </div>
                </aside>
                
                <!-- Main Content -->
                <main class="profile-content">
                    <!-- Personal Information -->
                    <section id="personal" class="profile-section active">
                        <div class="section-header">
                            <h2>Dados Pessoais</h2>
                            <button class="btn-outline edit-btn" id="editPersonalBtn">Editar</button>
                        </div>
                        
                        <form id="personalForm" class="profile-form">
                            <div class="form-row">
                                <div class="form-group">
                                    <label>Primeiro Nome</label>
                                    <input type="text" name="first_name" 
                                           value="<?php echo htmlspecialchars($user['first_name']); ?>"
                                           readonly>
                                </div>
                                <div class="form-group">
                                    <label>Sobrenome</label>
                                    <input type="text" name="last_name" 
                                           value="<?php echo htmlspecialchars($user['last_name']); ?>"
                                           readonly>
                                </div>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label>Email</label>
                                    <input type="email" name="email" 
                                           value="<?php echo htmlspecialchars($user['email']); ?>"
                                           readonly>
                                </div>
                                <div class="form-group">
                                    <label>Telefone</label>
                                    <input type="tel" name="phone" 
                                           value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>"
                                           readonly>
                                </div>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label>Data de Nascimento</label>
                                    <input type="date" name="date_of_birth" 
                                           value="<?php echo htmlspecialchars($user['date_of_birth'] ?? ''); ?>"
                                           readonly>
                                </div>
                                <div class="form-group">
                                    <label>Gênero</label>
                                    <select name="gender" disabled>
                                        <option value="">Selecione</option>
                                        <option value="male" <?php echo ($user['gender'] ?? '') === 'male' ? 'selected' : ''; ?>>Masculino</option>
                                        <option value="female" <?php echo ($user['gender'] ?? '') === 'female' ? 'selected' : ''; ?>>Feminino</option>
                                        <option value="other" <?php echo ($user['gender'] ?? '') === 'other' ? 'selected' : ''; ?>>Outro</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label>Biografia</label>
                                <textarea name="bio" rows="3" 
                                          readonly><?php echo htmlspecialchars($user['bio'] ?? ''); ?></textarea>
                            </div>
                            
                            <div class="form-actions" style="display: none;">
                                <button type="button" class="btn-outline cancel-btn">Cancelar</button>
                                <button type="submit" class="btn-primary save-btn">Salvar Alterações</button>
                            </div>
                        </form>
                    </section>
                    
                    <!-- Orders -->
                    <section id="orders" class="profile-section">
                        <div class="section-header">
                            <h2>Meus Pedidos</h2>
                            <a href="orders.php" class="btn-outline">Ver Todos</a>
                        </div>
                        
                        <?php if (empty($recent_orders)): ?>
                        <div class="empty-state">
                            <i class="fas fa-shopping-bag"></i>
                            <h3>Nenhum pedido encontrado</h3>
                            <p>Você ainda não fez nenhuma compra</p>
                            <a href="products.php" class="btn-primary">Começar a Comprar</a>
                        </div>
                        <?php else: ?>
                        <div class="orders-table">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Nº Pedido</th>
                                        <th>Data</th>
                                        <th>Itens</th>
                                        <th>Total</th>
                                        <th>Status</th>
                                        <th>Ações</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recent_orders as $order): ?>
                                    <tr>
                                        <td>
                                            <a href="order-details.php?id=<?php echo $order['id']; ?>" 
                                               class="order-number">
                                                #<?php echo $order['order_number']; ?>
                                            </a>
                                        </td>
                                        <td><?php echo date('d/m/Y', strtotime($order['created_at'])); ?></td>
                                        <td><?php echo $order['items_count']; ?> itens</td>
                                        <td><?php echo number_format($order['total'], 2, ',', '.'); ?> Kz</td>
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
                                            <div class="order-actions">
                                                <a href="order-details.php?id=<?php echo $order['id']; ?>" 
                                                   class="btn-small btn-outline" title="Ver">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                <?php if ($order['status'] === 'pending'): ?>
                                                <button class="btn-small btn-outline cancel-order-btn" 
                                                        data-id="<?php echo $order['id']; ?>" title="Cancelar">
                                                    <i class="fas fa-times"></i>
                                                </button>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php endif; ?>
                    </section>
                    
                    <!-- Addresses -->
                    <section id="addresses" class="profile-section">
                        <div class="section-header">
                            <h2>Meus Endereços</h2>
                            <button class="btn-primary" id="addNewAddressBtn">
                                <i class="fas fa-plus"></i> Novo Endereço
                            </button>
                        </div>
                        
                        <?php if (empty($addresses)): ?>
                        <div class="empty-state">
                            <i class="fas fa-map-marker-alt"></i>
                            <h3>Nenhum endereço cadastrado</h3>
                            <p>Adicione um endereço para facilitar suas compras</p>
                        </div>
                        <?php else: ?>
                        <div class="addresses-grid">
                            <?php foreach ($addresses as $address): ?>
                            <div class="address-card <?php echo $address['is_default'] ? 'default' : ''; ?>">
                                <div class="address-header">
                                    <h4><?php echo htmlspecialchars($address['title']); ?></h4>
                                    <?php if ($address['is_default']): ?>
                                    <span class="default-badge">Principal</span>
                                    <?php endif; ?>
                                </div>
                                <div class="address-content">
                                    <p><strong><?php echo htmlspecialchars($address['first_name'] . ' ' . $address['last_name']); ?></strong></p>
                                    <p><?php echo htmlspecialchars($address['street']); ?></p>
                                    <p><?php echo htmlspecialchars($address['city'] . ', ' . $address['province']); ?></p>
                                    <p>Código Postal: <?php echo htmlspecialchars($address['postal_code']); ?></p>
                                    <p>Tel: <?php echo htmlspecialchars($address['phone']); ?></p>
                                    <?php if ($address['additional_info']): ?>
                                    <p class="additional-info"><?php echo htmlspecialchars($address['additional_info']); ?></p>
                                    <?php endif; ?>
                                </div>
                                <div class="address-actions">
                                    <button class="btn-small btn-outline edit-address-btn" 
                                            data-id="<?php echo $address['id']; ?>">
                                        <i class="fas fa-edit"></i> Editar
                                    </button>
                                    <button class="btn-small btn-outline delete-address-btn" 
                                            data-id="<?php echo $address['id']; ?>">
                                        <i class="fas fa-trash"></i> Excluir
                                    </button>
                                    <?php if (!$address['is_default']): ?>
                                    <button class="btn-small btn-outline set-default-btn" 
                                            data-id="<?php echo $address['id']; ?>">
                                        <i class="fas fa-check"></i> Tornar Principal
                                    </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>
                    </section>
                    
                    <!-- Wishlist -->
                    <section id="wishlist" class="profile-section">
                        <div class="section-header">
                            <h2>Lista de Desejos</h2>
                            <button class="btn-outline" id="clearWishlistBtn">Limpar Lista</button>
                        </div>
                        
                        <div class="wishlist-grid" id="wishlistGrid">
                            <!-- Wishlist será carregada via JS -->
                        </div>
                    </section>
                    
                    <!-- Reviews -->
                    <section id="reviews" class="profile-section">
                        <div class="section-header">
                            <h2>Minhas Avaliações</h2>
                        </div>
                        
                        <?php if (empty($recent_reviews)): ?>
                        <div class="empty-state">
                            <i class="fas fa-star"></i>
                            <h3>Nenhuma avaliação</h3>
                            <p>Você ainda não avaliou nenhum produto</p>
                        </div>
                        <?php else: ?>
                        <div class="reviews-list">
                            <?php foreach ($recent_reviews as $review): ?>
                            <div class="review-card">
                                <div class="review-header">
                                    <div class="review-product">
                                        <h4>
                                            <a href="product-details.php?slug=<?php echo $review['product_slug']; ?>">
                                                <?php echo htmlspecialchars($review['product_name']); ?>
                                            </a>
                                        </h4>
                                        <div class="review-rating">
                                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                            <i class="fas fa-star <?php echo $i <= $review['rating'] ? 'filled' : ''; ?>"></i>
                                            <?php endfor; ?>
                                        </div>
                                    </div>
                                    <span class="review-date">
                                        <?php echo date('d/m/Y', strtotime($review['created_at'])); ?>
                                    </span>
                                </div>
                                <div class="review-content">
                                    <p><?php echo htmlspecialchars($review['comment']); ?></p>
                                </div>
                                <div class="review-actions">
                                    <button class="btn-small btn-outline edit-review-btn" 
                                            data-id="<?php echo $review['id']; ?>">
                                        Editar
                                    </button>
                                    <button class="btn-small btn-outline delete-review-btn" 
                                            data-id="<?php echo $review['id']; ?>">
                                        Excluir
                                    </button>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>
                    </section>
                    
                    <!-- Security -->
                    <section id="security" class="profile-section">
                        <div class="section-header">
                            <h2>Segurança da Conta</h2>
                        </div>
                        
                        <div class="security-cards">
                            <div class="security-card">
                                <div class="security-icon">
                                    <i class="fas fa-lock"></i>
                                </div>
                                <div class="security-content">
                                    <h4>Alterar Senha</h4>
                                    <p>Atualize sua senha regularmente para manter sua conta segura</p>
                                    <button class="btn-outline" id="changePasswordBtn">Alterar Senha</button>
                                </div>
                            </div>
                            
                            <div class="security-card">
                                <div class="security-icon">
                                    <i class="fas fa-shield-alt"></i>
                                </div>
                                <div class="security-content">
                                    <h4>Autenticação de Dois Fatores</h4>
                                    <p>Adicione uma camada extra de segurança à sua conta</p>
                                    <button class="btn-outline" id="setup2faBtn">Configurar 2FA</button>
                                </div>
                            </div>
                            
                            <div class="security-card">
                                <div class="security-icon">
                                    <i class="fas fa-sign-out-alt"></i>
                                </div>
                                <div class="security-content">
                                    <h4>Sessões Ativas</h4>
                                    <p>Gerencie suas sessões de login em diferentes dispositivos</p>
                                    <button class="btn-outline" id="viewSessionsBtn">Ver Sessões</button>
                                </div>
                            </div>
                        </div>
                    </section>
                    
                    <!-- Notifications -->
                    <section id="notifications" class="profile-section">
                        <div class="section-header">
                            <h2>Preferências de Notificação</h2>
                        </div>
                        
                        <form id="notificationsForm">
                            <div class="notification-group">
                                <h4>Notificações por Email</h4>
                                <div class="notification-options">
                                    <label class="checkbox">
                                        <input type="checkbox" name="email_orders" checked>
                                        <span>Atualizações de pedidos</span>
                                    </label>
                                    <label class="checkbox">
                                        <input type="checkbox" name="email_promotions" checked>
                                        <span>Promoções e ofertas</span>
                                    </label>
                                    <label class="checkbox">
                                        <input type="checkbox" name="email_newsletter" checked>
                                        <span>Newsletter</span>
                                    </label>
                                    <label class="checkbox">
                                        <input type="checkbox" name="email_security" checked>
                                        <span>Alertas de segurança</span>
                                    </label>
                                </div>
                            </div>
                            
                            <div class="notification-group">
                                <h4>Notificações Push</h4>
                                <div class="notification-options">
                                    <label class="checkbox">
                                        <input type="checkbox" name="push_orders" checked>
                                        <span>Atualizações de pedidos</span>
                                    </label>
                                    <label class="checkbox">
                                        <input type="checkbox" name="push_promotions" checked>
                                        <span>Promoções e ofertas</span>
                                    </label>
                                    <label class="checkbox">
                                        <input type="checkbox" name="push_messages" checked>
                                        <span>Mensagens de vendedores</span>
                                    </label>
                                </div>
                            </div>
                            
                            <div class="notification-group">
                                <h4>Notificações SMS</h4>
                                <div class="notification-options">
                                    <label class="checkbox">
                                        <input type="checkbox" name="sms_orders" checked>
                                        <span>Atualizações de pedidos</span>
                                    </label>
                                    <label class="checkbox">
                                        <input type="checkbox" name="sms_promotions">
                                        <span>Promoções e ofertas</span>
                                    </label>
                                </div>
                            </div>
                            
                            <button type="submit" class="btn-primary">Salvar Preferências</button>
                        </form>
                    </section>
                </main>
            </div>
        </div>
    </div>
    
    <!-- Modais -->
    <div id="avatarModal" class="modal">
        <div class="modal-content">
            <span class="close-modal">&times;</span>
            <h3>Alterar Foto do Perfil</h3>
            <form id="avatarForm" enctype="multipart/form-data">
                <div class="avatar-preview">
                    <img id="avatarPreview" src="<?php echo htmlspecialchars($user['avatar_url'] ?? ''); ?>" 
                         alt="Preview">
                </div>
                <div class="form-group">
                    <input type="file" id="avatarFile" accept="image/*" required>
                    <div class="file-info" id="fileInfo"></div>
                </div>
                <div class="form-actions">
                    <button type="button" class="btn-outline cancel-btn">Cancelar</button>
                    <button type="submit" class="btn-primary">Salvar Foto</button>
                </div>
            </form>
        </div>
    </div>
    
    <div id="changePasswordModal" class="modal">
        <div class="modal-content">
            <span class="close-modal">&times;</span>
            <h3>Alterar Senha</h3>
            <form id="changePasswordForm">
                <div class="form-group">
                    <label>Senha Atual</label>
                    <div class="password-input">
                        <input type="password" id="currentPassword" required>
                        <button type="button" class="toggle-password" data-target="currentPassword">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>
                <div class="form-group">
                    <label>Nova Senha</label>
                    <div class="password-input">
                        <input type="password" id="newPassword" required>
                        <button type="button" class="toggle-password" data-target="newPassword">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                    <div class="password-strength">
                        <div class="strength-bar"></div>
                        <span class="strength-text">Força da senha</span>
                    </div>
                </div>
                <div class="form-group">
                    <label>Confirmar Nova Senha</label>
                    <div class="password-input">
                        <input type="password" id="confirmNewPassword" required>
                        <button type="button" class="toggle-password" data-target="confirmNewPassword">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>
                <div class="form-actions">
                    <button type="button" class="btn-outline cancel-btn">Cancelar</button>
                    <button type="submit" class="btn-primary">Alterar Senha</button>
                </div>
            </form>
        </div>
    </div>
    
    <div id="addressModal" class="modal">
        <!-- Modal de endereço (mesmo do carrinho) -->
    </div>
    
    <?php include 'includes/footer.php'; ?>
    
    <script src="scripts/profile.js"></script>
    <script>
        $(document).ready(function() {
            // Inicializar perfil
            initProfile();
            loadWishlist();
        });
    </script>
</body>
</html>