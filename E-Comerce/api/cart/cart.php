<?php
// api/cart/cart.php
require_once '../config/database.php';

class CartAPI {
    private $db;
    private $auth;

    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
        $this->auth = new Auth($this->db);
    }

    // Obter carrinho do usuário
    public function getCart($user_id = null, $session_id = null) {
        $cart = $this->loadCart($user_id, $session_id);
        
        if (!$cart) {
            return ['items' => [], 'total' => 0, 'count' => 0];
        }
        
        $items = json_decode($cart['items'], true);
        $cart_items = [];
        $total = 0;
        $count = 0;
        
        foreach ($items as $item) {
            $product = $this->getProductDetails($item['product_id']);
            
            if ($product && $product['status'] === 'active' && $product['quantity'] > 0) {
                $quantity = min($item['quantity'], $product['quantity']);
                $item_total = $quantity * $product['price'];
                
                $cart_items[] = [
                    'product_id' => $product['id'],
                    'name' => $product['name'],
                    'slug' => $product['slug'],
                    'price' => $product['price'],
                    'compare_price' => $product['compare_price'],
                    'image' => $product['primary_image'],
                    'quantity' => $quantity,
                    'max_quantity' => $product['quantity'],
                    'item_total' => $item_total,
                    'seller_id' => $product['seller_id'],
                    'seller_name' => $product['store_name']
                ];
                
                $total += $item_total;
                $count += $quantity;
            }
        }
        
        // Atualizar carrinho removendo itens indisponíveis
        $this->updateCartItems($user_id, $session_id, $cart_items);
        
        return [
            'items' => $cart_items,
            'total' => $total,
            'count' => $count,
            'cart_id' => $cart['id']
        ];
    }

    // Adicionar item ao carrinho
    public function addToCart($product_id, $quantity = 1, $user_id = null, $session_id = null) {
        $product = $this->getProductDetails($product_id);
        
        if (!$product || $product['status'] !== 'active') {
            ApiResponse::error("Produto não disponível", 400);
        }
        
        if ($product['quantity'] < $quantity) {
            ApiResponse::error("Quantidade insuficiente em estoque", 400);
        }
        
        $cart = $this->loadCart($user_id, $session_id);
        
        if ($cart) {
            $items = json_decode($cart['items'], true);
        } else {
            $items = [];
            
            // Criar novo carrinho
            $cart_id = $this->db->insert('shopping_carts', [
                'user_id' => $user_id,
                'session_id' => $session_id,
                'items' => '[]',
                'expires_at' => date('Y-m-d H:i:s', strtotime('+30 days'))
            ]);
            
            $cart = ['id' => $cart_id, 'items' => '[]'];
        }
        
        // Verificar se produto já está no carrinho
        $found = false;
        foreach ($items as &$item) {
            if ($item['product_id'] == $product_id) {
                $new_quantity = $item['quantity'] + $quantity;
                
                if ($new_quantity > $product['quantity']) {
                    ApiResponse::error("Quantidade máxima em estoque: " . $product['quantity'], 400);
                }
                
                $item['quantity'] = $new_quantity;
                $found = true;
                break;
            }
        }
        
        if (!$found) {
            $items[] = [
                'product_id' => $product_id,
                'quantity' => $quantity,
                'added_at' => date('Y-m-d H:i:s')
            ];
        }
        
        // Atualizar carrinho
        $this->db->update('shopping_carts', 
            ['items' => json_encode($items)], 
            ['id' => $cart['id']]
        );
        
        $cart_data = $this->getCart($user_id, $session_id);
        
        return [
            'message' => 'Produto adicionado ao carrinho',
            'cart' => $cart_data
        ];
    }

    // Atualizar quantidade do item
    public function updateCartItem($product_id, $quantity, $user_id = null, $session_id = null) {
        $product = $this->getProductDetails($product_id);
        
        if (!$product || $product['status'] !== 'active') {
            ApiResponse::error("Produto não disponível", 400);
        }
        
        if ($quantity < 1) {
            return $this->removeFromCart($product_id, $user_id, $session_id);
        }
        
        if ($quantity > $product['quantity']) {
            ApiResponse::error("Quantidade máxima em estoque: " . $product['quantity'], 400);
        }
        
        $cart = $this->loadCart($user_id, $session_id);
        
        if (!$cart) {
            ApiResponse::error("Carrinho não encontrado", 404);
        }
        
        $items = json_decode($cart['items'], true);
        $updated = false;
        
        foreach ($items as &$item) {
            if ($item['product_id'] == $product_id) {
                $item['quantity'] = $quantity;
                $updated = true;
                break;
            }
        }
        
        if (!$updated) {
            ApiResponse::error("Produto não encontrado no carrinho", 404);
        }
        
        $this->db->update('shopping_carts', 
            ['items' => json_encode($items)], 
            ['id' => $cart['id']]
        );
        
        $cart_data = $this->getCart($user_id, $session_id);
        
        return [
            'message' => 'Carrinho atualizado',
            'cart' => $cart_data
        ];
    }

    // Remover item do carrinho
    public function removeFromCart($product_id, $user_id = null, $session_id = null) {
        $cart = $this->loadCart($user_id, $session_id);
        
        if (!$cart) {
            ApiResponse::error("Carrinho não encontrado", 404);
        }
        
        $items = json_decode($cart['items'], true);
        $new_items = [];
        
        foreach ($items as $item) {
            if ($item['product_id'] != $product_id) {
                $new_items[] = $item;
            }
        }
        
        $this->db->update('shopping_carts', 
            ['items' => json_encode($new_items)], 
            ['id' => $cart['id']]
        );
        
        $cart_data = $this->getCart($user_id, $session_id);
        
        return [
            'message' => 'Produto removido do carrinho',
            'cart' => $cart_data
        ];
    }

    // Limpar carrinho
    public function clearCart($user_id = null, $session_id = null) {
        $cart = $this->loadCart($user_id, $session_id);
        
        if (!$cart) {
            ApiResponse::error("Carrinho não encontrado", 404);
        }
        
        $this->db->update('shopping_carts', 
            ['items' => '[]'], 
            ['id' => $cart['id']]
        );
        
        return ['message' => 'Carrinho limpo'];
    }

    // Mesclar carrinho de sessão com carrinho do usuário
    public function mergeCart($session_id, $user_id) {
        $session_cart = $this->loadCart(null, $session_id);
        $user_cart = $this->loadCart($user_id, null);
        
        if (!$session_cart) {
            return $this->getCart($user_id, null);
        }
        
        $session_items = json_decode($session_cart['items'], true);
        
        if (!$user_cart) {
            // Criar carrinho do usuário
            $this->db->insert('shopping_carts', [
                'user_id' => $user_id,
                'session_id' => null,
                'items' => json_encode($session_items),
                'expires_at' => date('Y-m-d H:i:s', strtotime('+30 days'))
            ]);
            
            // Excluir carrinho da sessão
            $this->db->executeQuery(
                "DELETE FROM shopping_carts WHERE id = ?",
                [$session_cart['id']], "i"
            );
        } else {
            $user_items = json_decode($user_cart['items'], true);
            $merged_items = $user_items;
            
            // Mesclar itens
            foreach ($session_items as $session_item) {
                $found = false;
                foreach ($merged_items as &$user_item) {
                    if ($user_item['product_id'] == $session_item['product_id']) {
                        $product = $this->getProductDetails($session_item['product_id']);
                        if ($product) {
                            $new_quantity = min(
                                $user_item['quantity'] + $session_item['quantity'],
                                $product['quantity']
                            );
                            $user_item['quantity'] = $new_quantity;
                        }
                        $found = true;
                        break;
                    }
                }
                
                if (!$found) {
                    $merged_items[] = $session_item;
                }
            }
            
            // Atualizar carrinho do usuário
            $this->db->update('shopping_carts', 
                ['items' => json_encode($merged_items)], 
                ['id' => $user_cart['id']]
            );
            
            // Excluir carrinho da sessão
            $this->db->executeQuery(
                "DELETE FROM shopping_carts WHERE id = ?",
                [$session_cart['id']], "i"
            );
        }
        
        return $this->getCart($user_id, null);
    }

    // Métodos auxiliares
    private function loadCart($user_id = null, $session_id = null) {
        if ($user_id) {
            $sql = "SELECT * FROM shopping_carts WHERE user_id = ? ORDER BY updated_at DESC LIMIT 1";
            $result = $this->db->executeQuery($sql, [$user_id], "i");
        } elseif ($session_id) {
            $sql = "SELECT * FROM shopping_carts WHERE session_id = ? ORDER BY updated_at DESC LIMIT 1";
            $result = $this->db->executeQuery($sql, [$session_id], "s");
        } else {
            return null;
        }
        
        if ($result && $result->num_rows > 0) {
            $cart = $result->fetch_assoc();
            
            // Verificar se expirou
            if ($cart['expires_at'] && strtotime($cart['expires_at']) < time()) {
                $this->db->executeQuery(
                    "DELETE FROM shopping_carts WHERE id = ?",
                    [$cart['id']], "i"
                );
                return null;
            }
            
            return $cart;
        }
        
        return null;
    }

    private function getProductDetails($product_id) {
        $sql = "SELECT p.*, 
                       pi.image_url as primary_image,
                       u.store_name
                FROM products p
                LEFT JOIN product_images pi ON p.id = pi.product_id AND pi.is_primary = 1
                LEFT JOIN users u ON p.seller_id = u.id
                WHERE p.id = ?";
        
        $result = $this->db->executeQuery($sql, [$product_id], "i");
        
        if ($result && $result->num_rows > 0) {
            return $result->fetch_assoc();
        }
        
        return null;
    }

    private function updateCartItems($user_id, $session_id, $valid_items) {
        $cart = $this->loadCart($user_id, $session_id);
        
        if (!$cart) return;
        
        $new_items = [];
        foreach ($valid_items as $item) {
            $new_items[] = [
                'product_id' => $item['product_id'],
                'quantity' => $item['quantity'],
                'added_at' => date('Y-m-d H:i:s')
            ];
        }
        
        $this->db->update('shopping_carts', 
            ['items' => json_encode($new_items)], 
            ['id' => $cart['id']]
        );
    }
}

// Handler da API
$method = $_SERVER['REQUEST_METHOD'];
$cartAPI = new CartAPI();

// Obter sessão ou usuário
$session_id = $_COOKIE['session_id'] ?? session_id();
$user_id = null;

$headers = getallheaders();
$token = str_replace('Bearer ', '', $headers['Authorization'] ?? '');

if ($token) {
    $user = $cartAPI->auth->getCurrentUser($token);
    if ($user) {
        $user_id = $user['id'];
    }
}

// Se não tem session_id, criar um
if (!isset($_COOKIE['session_id'])) {
    setcookie('session_id', $session_id, time() + (86400 * 30), '/');
}

switch ($method) {
    case 'GET':
        $data = $cartAPI->getCart($user_id, $session_id);
        ApiResponse::send($data);
        break;
        
    case 'POST':
        $data = json_decode(file_get_contents('php://input'), true);
        
        if (isset($data['action']) && $data['action'] === 'merge' && $user_id) {
            $result = $cartAPI->mergeCart($session_id, $user_id);
            ApiResponse::send($result);
        } elseif (isset($data['product_id'])) {
            $quantity = $data['quantity'] ?? 1;
            $result = $cartAPI->addToCart($data['product_id'], $quantity, $user_id, $session_id);
            ApiResponse::send($result);
        } else {
            ApiResponse::error("Dados inválidos", 400);
        }
        break;
        
    case 'PUT':
        $data = json_decode(file_get_contents('php://input'), true);
        
        if (isset($data['product_id']) && isset($data['quantity'])) {
            $result = $cartAPI->updateCartItem($data['product_id'], $data['quantity'], $user_id, $session_id);
            ApiResponse::send($result);
        } else {
            ApiResponse::error("Dados inválidos", 400);
        }
        break;
        
    case 'DELETE':
        $data = json_decode(file_get_contents('php://input'), true);
        
        if (isset($_GET['product_id'])) {
            $result = $cartAPI->removeFromCart($_GET['product_id'], $user_id, $session_id);
            ApiResponse::send($result);
        } elseif (isset($_GET['clear']) && $_GET['clear'] === 'true') {
            $result = $cartAPI->clearCart($user_id, $session_id);
            ApiResponse::send($result);
        } else {
            ApiResponse::error("Parâmetros inválidos", 400);
        }
        break;
        
    default:
        ApiResponse::error("Método não permitido", 405);
        break;
}
?>