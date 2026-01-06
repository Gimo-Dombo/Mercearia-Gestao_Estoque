<?php
// api/orders/orders.php
require_once '../config/database.php';

class OrderAPI {
    private $db;
    private $auth;

    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
        $this->auth = new Auth($this->db);
    }

    // Criar pedido a partir do carrinho
    public function createOrder($user_id, $order_data) {
        $this->db->beginTransaction();
        
        try {
            // Obter carrinho do usuário
            $cart = $this->getUserCart($user_id);
            
            if (!$cart || empty($cart['items'])) {
                throw new Exception("Carrinho vazio");
            }
            
            // Validar endereço de entrega
            if (empty($order_data['shipping_address'])) {
                throw new Exception("Endereço de entrega é obrigatório");
            }
            
            // Validar método de pagamento
            $valid_payment_methods = ['mpesa', 'emola', 'ebanking', 'credit_card', 'debit_card', 'cash_on_delivery'];
            if (!in_array($order_data['payment_method'], $valid_payment_methods)) {
                throw new Exception("Método de pagamento inválido");
            }
            
            // Gerar número do pedido
            $order_number = $this->generateOrderNumber();
            
            // Calcular totais
            $totals = $this->calculateOrderTotals($cart['items'], $order_data);
            
            // Criar pedido
            $order_id = $this->db->insert('orders', [
                'order_number' => $order_number,
                'customer_id' => $user_id,
                'customer_email' => $order_data['email'] ?? '',
                'customer_phone' => $order_data['phone'] ?? '',
                'customer_name' => $order_data['name'] ?? '',
                'total_amount' => $totals['total'],
                'subtotal_amount' => $totals['subtotal'],
                'tax_amount' => $totals['tax'],
                'shipping_amount' => $totals['shipping'],
                'discount_amount' => $totals['discount'],
                'payment_method' => $order_data['payment_method'],
                'payment_status' => 'pending',
                'shipping_address' => json_encode($order_data['shipping_address']),
                'billing_address' => json_encode($order_data['billing_address'] ?? $order_data['shipping_address']),
                'shipping_method' => $order_data['shipping_method'] ?? 'standard',
                'notes' => $order_data['notes'] ?? '',
                'status' => 'pending'
            ]);
            
            if (!$order_id) {
                throw new Exception("Falha ao criar pedido: " . $this->db->getLastError());
            }
            
            // Criar itens do pedido
            foreach ($cart['items'] as $item) {
                $product = $this->getProductDetails($item['product_id']);
                
                if (!$product || $product['quantity'] < $item['quantity']) {
                    throw new Exception("Produto {$product['name']} sem estoque suficiente");
                }
                
                $this->db->insert('order_items', [
                    'order_id' => $order_id,
                    'product_id' => $item['product_id'],
                    'seller_id' => $product['seller_id'],
                    'product_name' => $product['name'],
                    'product_sku' => $product['sku'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $product['price'],
                    'total_price' => $item['quantity'] * $product['price'],
                    'attributes' => json_encode($item['attributes'] ?? [])
                ]);
                
                // Atualizar estoque
                $this->db->executeQuery(
                    "UPDATE products SET quantity = quantity - ? WHERE id = ?",
                    [$item['quantity'], $item['product_id']], "ii"
                );
            }
            
            // Aplicar cupom se existir
            if (!empty($order_data['coupon_code'])) {
                $this->applyCoupon($order_id, $order_data['coupon_code'], $user_id);
            }
            
            // Limpar carrinho
            $this->clearUserCart($user_id);
            
            // Criar transação de pagamento
            if ($order_data['payment_method'] !== 'cash_on_delivery') {
                $this->createPaymentTransaction($order_id, $order_data);
            }
            
            // Criar notificação
            $this->createOrderNotification($user_id, $order_id, $order_number);
            
            $this->db->commit();
            
            // Retornar pedido criado
            $order = $this->getOrderDetails($order_id);
            
            return [
                'message' => 'Pedido criado com sucesso',
                'order' => $order,
                'payment_required' => $order_data['payment_method'] !== 'cash_on_delivery'
            ];
            
        } catch (Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    // Obter pedidos do usuário
    public function getUserOrders($user_id, $params = []) {
        $page = isset($params['page']) ? max(1, intval($params['page'])) : 1;
        $limit = isset($params['limit']) ? min(50, max(1, intval($params['limit']))) : 10;
        $offset = ($page - 1) * $limit;
        
        $where = ["customer_id = ?"];
        $bind_params = [$user_id];
        $bind_types = "i";
        
        if (!empty($params['status'])) {
            $where[] = "status = ?";
            $bind_params[] = $params['status'];
            $bind_types .= "s";
        }
        
        if (!empty($params['search'])) {
            $where[] = "(order_number LIKE ? OR customer_name LIKE ?)";
            $search_term = "%" . $params['search'] . "%";
            $bind_params[] = $search_term;
            $bind_params[] = $search_term;
            $bind_types .= "ss";
        }
        
        // Contar total
        $count_sql = "SELECT COUNT(*) as total FROM orders WHERE " . implode(" AND ", $where);
        $count_result = $this->db->executeQuery($count_sql, $bind_params, $bind_types);
        $total = $count_result->fetch_assoc()['total'];
        
        // Obter pedidos
        $sql = "SELECT * FROM orders WHERE " . implode(" AND ", $where) . 
               " ORDER BY created_at DESC LIMIT ? OFFSET ?";
        
        $bind_params[] = $limit;
        $bind_params[] = $offset;
        $bind_types .= "ii";
        
        $result = $this->db->executeQuery($sql, $bind_params, $bind_types);
        
        $orders = [];
        while ($row = $result->fetch_assoc()) {
            $orders[] = $this->formatOrder($row);
        }
        
        return ApiResponse::paginate($orders, $total, $page, $limit);
    }

    // Obter detalhes do pedido
    public function getOrderDetails($order_id, $user_id = null) {
        $where = ["id = ?"];
        $bind_params = [$order_id];
        $bind_types = "i";
        
        if ($user_id) {
            $where[] = "customer_id = ?";
            $bind_params[] = $user_id;
            $bind_types .= "i";
        }
        
        $sql = "SELECT * FROM orders WHERE " . implode(" AND ", $where);
        $result = $this->db->executeQuery($sql, $bind_params, $bind_types);
        
        if (!$result || $result->num_rows === 0) {
            return null;
        }
        
        $order = $result->fetch_assoc();
        
        // Obter itens do pedido
        $items_sql = "SELECT oi.*, p.slug as product_slug, pi.image_url as product_image
                     FROM order_items oi
                     LEFT JOIN products p ON oi.product_id = p.id
                     LEFT JOIN product_images pi ON p.id = pi.product_id AND pi.is_primary = 1
                     WHERE oi.order_id = ?";
        
        $items_result = $this->db->executeQuery($items_sql, [$order_id], "i");
        
        $order['items'] = [];
        while ($item = $items_result->fetch_assoc()) {
            $order['items'][] = $item;
        }
        
        // Obter transações de pagamento
        $tx_sql = "SELECT * FROM payment_transactions WHERE order_id = ? ORDER BY created_at DESC";
        $tx_result = $this->db->executeQuery($tx_sql, [$order_id], "i");
        
        $order['transactions'] = [];
        while ($tx = $tx_result->fetch_assoc()) {
            $order['transactions'][] = $tx;
        }
        
        return $this->formatOrder($order);
    }

    // Atualizar status do pedido
    public function updateOrderStatus($order_id, $status, $user_id = null, $is_admin = false) {
        // Verificar permissões
        if (!$is_admin) {
            $check_sql = "SELECT id FROM orders WHERE id = ? AND customer_id = ?";
            $check_result = $this->db->executeQuery($check_sql, [$order_id, $user_id], "ii");
            
            if (!$check_result || $check_result->num_rows === 0) {
                throw new Exception("Pedido não encontrado ou sem permissão");
            }
        }
        
        $valid_statuses = ['pending', 'confirmed', 'processing', 'shipped', 'delivered', 'cancelled', 'refunded'];
        if (!in_array($status, $valid_statuses)) {
            throw new Exception("Status inválido");
        }
        
        // Obter status atual
        $current_sql = "SELECT status FROM orders WHERE id = ?";
        $current_result = $this->db->executeQuery($current_sql, [$order_id], "i");
        $current_status = $current_result->fetch_assoc()['status'];
        
        // Validar transição de status
        if (!$this->validateStatusTransition($current_status, $status)) {
            throw new Exception("Transição de status inválida");
        }
        
        $update_data = ['status' => $status];
        
        // Definir timestamps baseados no status
        switch ($status) {
            case 'cancelled':
                $update_data['cancelled_at'] = date('Y-m-d H:i:s');
                break;
            case 'shipped':
                $update_data['shipped_at'] = date('Y-m-d H:i:s');
                break;
            case 'delivered':
                $update_data['delivered_at'] = date('Y-m-d H:i:s');
                break;
        }
        
        $this->db->update('orders', $update_data, ['id' => $order_id]);
        
        // Criar log de atividade
        $this->createActivityLog(
            $user_id,
            'order_status_update',
            'order',
            $order_id,
            ['from' => $current_status, 'to' => $status]
        );
        
        // Criar notificação
        $this->createStatusNotification($order_id, $status);
        
        return $this->getOrderDetails($order_id);
    }

    // Cancelar pedido
    public function cancelOrder($order_id, $user_id, $reason = '') {
        // Verificar se pedido pode ser cancelado
        $order = $this->getOrderDetails($order_id, $user_id);
        
        if (!$order) {
            throw new Exception("Pedido não encontrado");
        }
        
        if (!in_array($order['status'], ['pending', 'confirmed'])) {
            throw new Exception("Pedido não pode ser cancelado no status atual");
        }
        
        $update_data = [
            'status' => 'cancelled',
            'cancelled_at' => date('Y-m-d H:i:s'),
            'cancelled_reason' => $reason
        ];
        
        $this->db->update('orders', $update_data, ['id' => $order_id]);
        
        // Restaurar estoque
        foreach ($order['items'] as $item) {
            $this->db->executeQuery(
                "UPDATE products SET quantity = quantity + ? WHERE id = ?",
                [$item['quantity'], $item['product_id']], "ii"
            );
        }
        
        // Reembolsar pagamento se aplicável
        if ($order['payment_status'] === 'completed') {
            $this->refundPayment($order_id);
        }
        
        return $this->getOrderDetails($order_id);
    }

    // Métodos auxiliares
    private function generateOrderNumber() {
        $prefix = 'FH';
        $date = date('Ymd');
        $random = str_pad(rand(0, 9999), 4, '0', STR_PAD_LEFT);
        
        return $prefix . $date . $random;
    }

    private function getUserCart($user_id) {
        $sql = "SELECT * FROM shopping_carts WHERE user_id = ? ORDER BY updated_at DESC LIMIT 1";
        $result = $this->db->executeQuery($sql, [$user_id], "i");
        
        if ($result && $result->num_rows > 0) {
            $cart = $result->fetch_assoc();
            $cart['items'] = json_decode($cart['items'], true);
            return $cart;
        }
        
        return null;
    }

    private function calculateOrderTotals($cart_items, $order_data) {
        $subtotal = 0;
        
        foreach ($cart_items as $item) {
            $product = $this->getProductDetails($item['product_id']);
            if ($product) {
                $subtotal += $product['price'] * $item['quantity'];
            }
        }
        
        // Calcular frete
        $shipping = $this->calculateShipping($subtotal, $order_data);
        
        // Calcular taxas (15% IVA)
        $tax = $subtotal * 0.15;
        
        // Calcular desconto do cupom
        $discount = 0;
        if (!empty($order_data['coupon_code'])) {
            $discount = $this->calculateCouponDiscount($order_data['coupon_code'], $subtotal);
        }
        
        $total = $subtotal + $shipping + $tax - $discount;
        
        return [
            'subtotal' => round($subtotal, 2),
            'shipping' => round($shipping, 2),
            'tax' => round($tax, 2),
            'discount' => round($discount, 2),
            'total' => round($total, 2)
        ];
    }

    private function calculateShipping($subtotal, $order_data) {
        $shipping_method = $order_data['shipping_method'] ?? 'standard';
        
        if ($subtotal > 50000) { // Frete grátis para compras acima de 50,000 Kz
            return 0;
        }
        
        switch ($shipping_method) {
            case 'express':
                return 2500;
            case 'standard':
            default:
                return 1500;
        }
    }

    private function calculateCouponDiscount($coupon_code, $subtotal) {
        $sql = "SELECT * FROM coupons WHERE code = ? AND is_active = 1 
                AND (valid_from IS NULL OR valid_from <= NOW()) 
                AND (valid_until IS NULL OR valid_until >= NOW())";
        
        $result = $this->db->executeQuery($sql, [$coupon_code], "s");
        
        if (!$result || $result->num_rows === 0) {
            return 0;
        }
        
        $coupon = $result->fetch_assoc();
        
        // Verificar limite de uso
        $usage_sql = "SELECT COUNT(*) as used FROM coupon_usage WHERE coupon_id = ?";
        $usage_result = $this->db->executeQuery($usage_sql, [$coupon['id']], "i");
        $used = $usage_result->fetch_assoc()['used'];
        
        if ($coupon['usage_limit'] && $used >= $coupon['usage_limit']) {
            return 0;
        }
        
        // Verificar valor mínimo
        if ($subtotal < $coupon['min_purchase']) {
            return 0;
        }
        
        // Calcular desconto
        switch ($coupon['discount_type']) {
            case 'percentage':
                $discount = $subtotal * ($coupon['discount_value'] / 100);
                if ($coupon['max_discount']) {
                    $discount = min($discount, $coupon['max_discount']);
                }
                break;
                
            case 'fixed':
                $discount = $coupon['discount_value'];
                break;
                
            case 'free_shipping':
                $discount = $this->calculateShipping($subtotal, ['shipping_method' => 'standard']);
                break;
                
            default:
                $discount = 0;
        }
        
        return $discount;
    }

    private function applyCoupon($order_id, $coupon_code, $user_id) {
        $coupon_sql = "SELECT id FROM coupons WHERE code = ? AND is_active = 1";
        $coupon_result = $this->db->executeQuery($coupon_sql, [$coupon_code], "s");
        
        if ($coupon_result && $coupon_result->num_rows > 0) {
            $coupon = $coupon_result->fetch_assoc();
            
            $this->db->insert('coupon_usage', [
                'coupon_id' => $coupon['id'],
                'user_id' => $user_id,
                'order_id' => $order_id
            ]);
        }
    }

    private function clearUserCart($user_id) {
        $this->db->executeQuery(
            "DELETE FROM shopping_carts WHERE user_id = ?",
            [$user_id], "i"
        );
    }

    private function createPaymentTransaction($order_id, $order_data) {
        $transaction_id = 'TXN' . time() . '_' . rand(1000, 9999);
        
        $this->db->insert('payment_transactions', [
            'order_id' => $order_id,
            'transaction_type' => 'payment',
            'payment_method' => $order_data['payment_method'],
            'transaction_id' => $transaction_id,
            'amount' => $order_data['total_amount'] ?? 0,
            'status' => 'pending',
            'customer_email' => $order_data['email'] ?? '',
            'customer_phone' => $order_data['phone'] ?? '',
            'metadata' => json_encode([
                'order_number' => $order_data['order_number'] ?? '',
                'payment_data' => $order_data['payment_data'] ?? []
            ])
        ]);
        
        return $transaction_id;
    }

    private function createOrderNotification($user_id, $order_id, $order_number) {
        $this->db->insert('notifications', [
            'user_id' => $user_id,
            'notification_type' => 'order_created',
            'title' => 'Pedido Criado',
            'message' => "Seu pedido #{$order_number} foi criado com sucesso!",
            'action_url' => "/orders/{$order_id}",
            'icon' => 'fas fa-shopping-bag'
        ]);
    }

    private function createStatusNotification($order_id, $status) {
        $order = $this->getOrderDetails($order_id);
        
        $status_messages = [
            'confirmed' => 'Pedido Confirmado',
            'processing' => 'Pedido em Processamento',
            'shipped' => 'Pedido Enviado',
            'delivered' => 'Pedido Entregue',
            'cancelled' => 'Pedido Cancelado'
        ];
        
        if (isset($status_messages[$status])) {
            $this->db->insert('notifications', [
                'user_id' => $order['customer_id'],
                'notification_type' => 'order_status_update',
                'title' => $status_messages[$status],
                'message' => "Seu pedido #{$order['order_number']} foi atualizado para: " . 
                           $this->getStatusLabel($status),
                'action_url' => "/orders/{$order_id}",
                'icon' => 'fas fa-truck'
            ]);
        }
    }

    private function createActivityLog($user_id, $action, $entity_type, $entity_id, $details = []) {
        $this->db->insert('activity_logs', [
            'user_id' => $user_id,
            'action' => $action,
            'entity_type' => $entity_type,
            'entity_id' => $entity_id,
            'details' => json_encode($details),
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? '',
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? ''
        ]);
    }

    private function refundPayment($order_id) {
        $order = $this->getOrderDetails($order_id);
        
        $refund_id = 'REF' . time() . '_' . rand(1000, 9999);
        
        $this->db->insert('payment_transactions', [
            'order_id' => $order_id,
            'transaction_type' => 'refund',
            'payment_method' => $order['payment_method'],
            'transaction_id' => $refund_id,
            'amount' => $order['total_amount'],
            'status' => 'pending',
            'metadata' => json_encode(['reason' => 'order_cancelled'])
        ]);
    }

    private function validateStatusTransition($from, $to) {
        $valid_transitions = [
            'pending' => ['confirmed', 'cancelled'],
            'confirmed' => ['processing', 'cancelled'],
            'processing' => ['shipped', 'cancelled'],
            'shipped' => ['delivered'],
            'delivered' => ['refunded'],
            'cancelled' => [],
            'refunded' => []
        ];
        
        return in_array($to, $valid_transitions[$from] ?? []);
    }

    private function getProductDetails($product_id) {
        $sql = "SELECT p.*, u.store_name FROM products p 
                LEFT JOIN users u ON p.seller_id = u.id 
                WHERE p.id = ?";
        
        $result = $this->db->executeQuery($sql, [$product_id], "i");
        
        if ($result && $result->num_rows > 0) {
            return $result->fetch_assoc();
        }
        
        return null;
    }

    private function formatOrder($order) {
        return [
            'id' => $order['id'],
            'order_number' => $order['order_number'],
            'customer_id' => $order['customer_id'],
            'customer_name' => $order['customer_name'],
            'customer_email' => $order['customer_email'],
            'customer_phone' => $order['customer_phone'],
            'total_amount' => floatval($order['total_amount']),
            'subtotal_amount' => floatval($order['subtotal_amount']),
            'tax_amount' => floatval($order['tax_amount']),
            'shipping_amount' => floatval($order['shipping_amount']),
            'discount_amount' => floatval($order['discount_amount']),
            'payment_method' => $order['payment_method'],
            'payment_status' => $order['payment_status'],
            'shipping_address' => json_decode($order['shipping_address'], true),
            'billing_address' => json_decode($order['billing_address'], true),
            'shipping_method' => $order['shipping_method'],
            'tracking_number' => $order['tracking_number'],
            'status' => $order['status'],
            'status_label' => $this->getStatusLabel($order['status']),
            'notes' => $order['notes'],
            'items' => $order['items'] ?? [],
            'transactions' => $order['transactions'] ?? [],
            'created_at' => $order['created_at'],
            'updated_at' => $order['updated_at'],
            'shipped_at' => $order['shipped_at'],
            'delivered_at' => $order['delivered_at'],
            'cancelled_at' => $order['cancelled_at']
        ];
    }

    private function getStatusLabel($status) {
        $labels = [
            'pending' => 'Pendente',
            'confirmed' => 'Confirmado',
            'processing' => 'Em Processamento',
            'shipped' => 'Enviado',
            'delivered' => 'Entregue',
            'cancelled' => 'Cancelado',
            'refunded' => 'Reembolsado'
        ];
        
        return $labels[$status] ?? $status;
    }
}

// Handler da API
$method = $_SERVER['REQUEST_METHOD'];
$orderAPI = new OrderAPI();

switch ($method) {
    case 'GET':
        // Verificar autenticação
        $headers = getallheaders();
        $token = str_replace('Bearer ', '', $headers['Authorization'] ?? '');
        
        $user = $orderAPI->auth->getCurrentUser($token);
        if (!$user) {
            ApiResponse::error("Não autorizado", 401);
        }
        
        if (isset($_GET['id'])) {
            $order = $orderAPI->getOrderDetails($_GET['id'], $user['id']);
            
            if (!$order) {
                ApiResponse::error("Pedido não encontrado", 404);
            }
            
            ApiResponse::send($order);
        } else {
            $params = $_GET;
            $orders = $orderAPI->getUserOrders($user['id'], $params);
            ApiResponse::send($orders);
        }
        break;
        
    case 'POST':
        $headers = getallheaders();
        $token = str_replace('Bearer ', '', $headers['Authorization'] ?? '');
        
        $user = $orderAPI->auth->getCurrentUser($token);
        if (!$user) {
            ApiResponse::error("Não autorizado", 401);
        }
        
        $data = json_decode(file_get_contents('php://input'), true);
        
        try {
            $result = $orderAPI->createOrder($user['id'], $data);
            ApiResponse::send($result, 201);
        } catch (Exception $e) {
            ApiResponse::error($e->getMessage(), 400);
        }
        break;
        
    case 'PUT':
        $headers = getallheaders();
        $token = str_replace('Bearer ', '', $headers['Authorization'] ?? '');
        
        $user = $orderAPI->auth->getCurrentUser($token);
        if (!$user) {
            ApiResponse::error("Não autorizado", 401);
        }
        
        $data = json_decode(file_get_contents('php://input'), true);
        $order_id = $_GET['id'] ?? 0;
        
        if (!$order_id) {
            ApiResponse::error("ID do pedido não fornecido", 400);
        }
        
        if (isset($data['status'])) {
            try {
                $is_admin = $user['user_type'] === 'admin';
                $order = $orderAPI->updateOrderStatus($order_id, $data['status'], $user['id'], $is_admin);
                ApiResponse::send($order);
            } catch (Exception $e) {
                ApiResponse::error($e->getMessage(), 400);
            }
        } elseif (isset($data['action']) && $data['action'] === 'cancel') {
            try {
                $reason = $data['reason'] ?? '';
                $order = $orderAPI->cancelOrder($order_id, $user['id'], $reason);
                ApiResponse::send($order);
            } catch (Exception $e) {
                ApiResponse::error($e->getMessage(), 400);
            }
        } else {
            ApiResponse::error("Ação não especificada", 400);
        }
        break;
        
    default:
        ApiResponse::error("Método não permitido", 405);
        break;
}
?>