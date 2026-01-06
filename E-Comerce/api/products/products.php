<?php
// api/products/products.php
require_once '../config/database.php';

class ProductAPI {
    private $db;
    private $auth;

    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
        $this->auth = new Auth($this->db);
    }

    // Listar produtos com filtros
    public function getProducts($params = []) {
        $page = isset($params['page']) ? max(1, intval($params['page'])) : 1;
        $limit = isset($params['limit']) ? min(50, max(1, intval($params['limit']))) : 20;
        $offset = ($page - 1) * $limit;
        
        $where = ["p.status = 'active'"];
        $bind_params = [];
        $bind_types = "";
        
        // Filtros
        if (!empty($params['category'])) {
            $where[] = "c.slug = ?";
            $bind_params[] = $params['category'];
            $bind_types .= "s";
        }
        
        if (!empty($params['seller'])) {
            $where[] = "u.store_slug = ?";
            $bind_params[] = $params['seller'];
            $bind_types .= "s";
        }
        
        if (!empty($params['min_price'])) {
            $where[] = "p.price >= ?";
            $bind_params[] = floatval($params['min_price']);
            $bind_types .= "d";
        }
        
        if (!empty($params['max_price'])) {
            $where[] = "p.price <= ?";
            $bind_params[] = floatval($params['max_price']);
            $bind_types .= "d";
        }
        
        if (!empty($params['brand'])) {
            $where[] = "p.brand = ?";
            $bind_params[] = $params['brand'];
            $bind_types .= "s";
        }
        
        if (!empty($params['search'])) {
            $where[] = "(p.name LIKE ? OR p.description LIKE ? OR p.brand LIKE ?)";
            $search_term = "%" . $params['search'] . "%";
            $bind_params[] = $search_term;
            $bind_params[] = $search_term;
            $bind_params[] = $search_term;
            $bind_types .= "sss";
        }
        
        // Ordenação
        $order_by = "p.created_at DESC";
        if (!empty($params['sort'])) {
            switch ($params['sort']) {
                case 'price_asc':
                    $order_by = "p.price ASC";
                    break;
                case 'price_desc':
                    $order_by = "p.price DESC";
                    break;
                case 'newest':
                    $order_by = "p.created_at DESC";
                    break;
                case 'popular':
                    $order_by = "p.total_sales DESC";
                    break;
                case 'rating':
                    $order_by = "p.rating DESC";
                    break;
            }
        }
        
        // Query para contar total
        $count_sql = "SELECT COUNT(*) as total FROM products p 
                     LEFT JOIN categories c ON p.category_id = c.id 
                     LEFT JOIN users u ON p.seller_id = u.id 
                     WHERE " . implode(" AND ", $where);
        
        $count_result = $this->db->executeQuery($count_sql, $bind_params, $bind_types);
        $total = $count_result->fetch_assoc()['total'];
        
        // Query para dados
        $sql = "SELECT p.*, 
                       c.name as category_name,
                       c.slug as category_slug,
                       u.store_name,
                       u.store_slug,
                       u.avatar_url as seller_avatar,
                       pi.image_url as primary_image
                FROM products p 
                LEFT JOIN categories c ON p.category_id = c.id 
                LEFT JOIN users u ON p.seller_id = u.id 
                LEFT JOIN product_images pi ON p.id = pi.product_id AND pi.is_primary = 1
                WHERE " . implode(" AND ", $where) . "
                ORDER BY $order_by 
                LIMIT ? OFFSET ?";
        
        $bind_params[] = $limit;
        $bind_params[] = $offset;
        $bind_types .= "ii";
        
        $result = $this->db->executeQuery($sql, $bind_params, $bind_types);
        
        $products = [];
        while ($row = $result->fetch_assoc()) {
            $products[] = $this->formatProduct($row);
        }
        
        return ApiResponse::paginate($products, $total, $page, $limit);
    }

    // Obter detalhes do produto
    public function getProduct($slug) {
        $sql = "SELECT p.*, 
                       c.name as category_name,
                       c.slug as category_slug,
                       u.store_name,
                       u.store_slug,
                       u.avatar_url as seller_avatar,
                       u.rating as seller_rating,
                       u.total_ratings as seller_total_ratings
                FROM products p 
                LEFT JOIN categories c ON p.category_id = c.id 
                LEFT JOIN users u ON p.seller_id = u.id 
                WHERE p.slug = ? AND p.status = 'active'";
        
        $result = $this->db->executeQuery($sql, [$slug], "s");
        
        if (!$result || $result->num_rows === 0) {
            ApiResponse::error("Produto não encontrado", 404);
        }
        
        $product = $result->fetch_assoc();
        
        // Incrementar contador de visualizações
        $this->db->executeQuery(
            "UPDATE products SET view_count = view_count + 1 WHERE id = ?",
            [$product['id']], "i"
        );
        
        // Obter imagens
        $images_result = $this->db->executeQuery(
            "SELECT * FROM product_images WHERE product_id = ? ORDER BY display_order, is_primary DESC",
            [$product['id']], "i"
        );
        
        $product['images'] = [];
        while ($image = $images_result->fetch_assoc()) {
            $product['images'][] = $image;
        }
        
        // Obter atributos
        $attrs_result = $this->db->executeQuery(
            "SELECT * FROM product_attributes WHERE product_id = ? ORDER BY display_order",
            [$product['id']], "i"
        );
        
        $product['attributes'] = [];
        while ($attr = $attrs_result->fetch_assoc()) {
            $product['attributes'][] = $attr;
        }
        
        // Obter variações
        $vars_result = $this->db->executeQuery(
            "SELECT * FROM product_variations WHERE product_id = ? ORDER BY is_default DESC",
            [$product['id']], "i"
        );
        
        $product['variations'] = [];
        while ($var = $vars_result->fetch_assoc()) {
            $product['variations'][] = $var;
        }
        
        // Obter produtos relacionados (mesma categoria)
        $related_result = $this->db->executeQuery(
            "SELECT p.*, pi.image_url as primary_image 
             FROM products p 
             LEFT JOIN product_images pi ON p.id = pi.product_id AND pi.is_primary = 1
             WHERE p.category_id = ? AND p.id != ? AND p.status = 'active' 
             LIMIT 4",
            [$product['category_id'], $product['id']], "ii"
        );
        
        $product['related_products'] = [];
        while ($related = $related_result->fetch_assoc()) {
            $product['related_products'][] = $this->formatProduct($related);
        }
        
        // Obter avaliações
        $reviews_result = $this->db->executeQuery(
            "SELECT r.*, u.name, u.avatar_url 
             FROM reviews r 
             LEFT JOIN users u ON r.user_id = u.id 
             WHERE r.product_id = ? AND r.status = 'approved' 
             ORDER BY r.created_at DESC 
             LIMIT 10",
            [$product['id']], "i"
        );
        
        $product['reviews'] = [];
        while ($review = $reviews_result->fetch_assoc()) {
            $product['reviews'][] = $review;
        }
        
        return $this->formatProduct($product);
    }

    // Criar produto (apenas vendedores)
    public function createProduct($data, $seller_id) {
        // Validar dados obrigatórios
        $required = ['name', 'price', 'category_id'];
        foreach ($required as $field) {
            if (empty($data[$field])) {
                ApiResponse::error("Campo obrigatório faltando: $field", 400);
            }
        }
        
        // Gerar slug único
        $slug = $this->generateSlug($data['name']);
        
        // Preparar dados do produto
        $product_data = [
            'seller_id' => $seller_id,
            'name' => trim($data['name']),
            'slug' => $slug,
            'description' => $data['description'] ?? '',
            'short_description' => $data['short_description'] ?? '',
            'price' => floatval($data['price']),
            'compare_price' => !empty($data['compare_price']) ? floatval($data['compare_price']) : null,
            'category_id' => intval($data['category_id']),
            'brand' => $data['brand'] ?? '',
            'quantity' => intval($data['quantity'] ?? 0),
            'sku' => $data['sku'] ?? '',
            'barcode' => $data['barcode'] ?? '',
            'status' => $data['status'] ?? 'draft',
            'condition' => $data['condition'] ?? 'new'
        ];
        
        // Iniciar transação
        $this->db->beginTransaction();
        
        try {
            // Inserir produto
            $product_id = $this->db->insert('products', $product_data);
            
            if (!$product_id) {
                throw new Exception("Falha ao criar produto: " . $this->db->getLastError());
            }
            
            // Inserir imagens
            if (!empty($data['images']) && is_array($data['images'])) {
                foreach ($data['images'] as $index => $image) {
                    $image_data = [
                        'product_id' => $product_id,
                        'image_url' => $image['url'],
                        'thumbnail_url' => $image['thumbnail'] ?? '',
                        'alt_text' => $image['alt'] ?? '',
                        'display_order' => $index,
                        'is_primary' => ($index === 0) ? 1 : 0
                    ];
                    $this->db->insert('product_images', $image_data);
                }
            }
            
            // Inserir atributos
            if (!empty($data['attributes']) && is_array($data['attributes'])) {
                foreach ($data['attributes'] as $attr) {
                    if (!empty($attr['name']) && !empty($attr['value'])) {
                        $attr_data = [
                            'product_id' => $product_id,
                            'attribute_name' => $attr['name'],
                            'attribute_value' => $attr['value'],
                            'display_order' => $attr['order'] ?? 0
                        ];
                        $this->db->insert('product_attributes', $attr_data);
                    }
                }
            }
            
            // Inserir variações
            if (!empty($data['variations']) && is_array($data['variations'])) {
                foreach ($data['variations'] as $var) {
                    $var_data = [
                        'product_id' => $product_id,
                        'sku' => $var['sku'] ?? '',
                        'combination' => $var['combination'] ?? '',
                        'price' => !empty($var['price']) ? floatval($var['price']) : null,
                        'quantity' => intval($var['quantity'] ?? 0),
                        'image_url' => $var['image_url'] ?? '',
                        'is_default' => $var['is_default'] ?? 0
                    ];
                    $this->db->insert('product_variations', $var_data);
                }
            }
            
            $this->db->commit();
            
            // Retornar produto criado
            $product = $this->getProductByID($product_id);
            ApiResponse::send($product, 201);
            
        } catch (Exception $e) {
            $this->db->rollback();
            ApiResponse::error($e->getMessage(), 500);
        }
    }

    // Atualizar produto
    public function updateProduct($product_id, $data, $seller_id) {
        // Verificar se o produto pertence ao vendedor
        $check_sql = "SELECT id FROM products WHERE id = ? AND seller_id = ?";
        $check_result = $this->db->executeQuery($check_sql, [$product_id, $seller_id], "ii");
        
        if (!$check_result || $check_result->num_rows === 0) {
            ApiResponse::error("Produto não encontrado ou sem permissão", 404);
        }
        
        // Preparar dados para atualização
        $update_data = [];
        if (isset($data['name'])) $update_data['name'] = trim($data['name']);
        if (isset($data['description'])) $update_data['description'] = $data['description'];
        if (isset($data['price'])) $update_data['price'] = floatval($data['price']);
        if (isset($data['quantity'])) $update_data['quantity'] = intval($data['quantity']);
        if (isset($data['status'])) $update_data['status'] = $data['status'];
        
        if (!empty($update_data)) {
            $this->db->update('products', $update_data, ['id' => $product_id]);
        }
        
        $product = $this->getProductByID($product_id);
        ApiResponse::send($product);
    }

    // Deletar produto (soft delete)
    public function deleteProduct($product_id, $seller_id) {
        // Verificar se o produto pertence ao vendedor
        $check_sql = "SELECT id FROM products WHERE id = ? AND seller_id = ?";
        $check_result = $this->db->executeQuery($check_sql, [$product_id, $seller_id], "ii");
        
        if (!$check_result || $check_result->num_rows === 0) {
            ApiResponse::error("Produto não encontrado ou sem permissão", 404);
        }
        
        // Soft delete
        $this->db->executeQuery(
            "UPDATE products SET status = 'inactive' WHERE id = ?",
            [$product_id], "i"
        );
        
        ApiResponse::send(['message' => 'Produto removido com sucesso']);
    }

    // Buscar produtos por texto
    public function searchProducts($query, $params = []) {
        $page = isset($params['page']) ? max(1, intval($params['page'])) : 1;
        $limit = isset($params['limit']) ? min(50, max(1, intval($params['limit']))) : 20;
        $offset = ($page - 1) * $limit;
        
        $search_term = "%" . $this->db->escape($query) . "%";
        
        // Contar total
        $count_sql = "SELECT COUNT(*) as total 
                     FROM products p 
                     WHERE p.status = 'active' 
                     AND (p.name LIKE ? OR p.description LIKE ? OR p.brand LIKE ?)";
        
        $count_result = $this->db->executeQuery($count_sql, [$search_term, $search_term, $search_term], "sss");
        $total = $count_result->fetch_assoc()['total'];
        
        // Buscar produtos
        $sql = "SELECT p.*, 
                       c.name as category_name,
                       u.store_name,
                       pi.image_url as primary_image,
                       MATCH(p.name, p.description, p.short_description, p.brand) AGAINST(? IN BOOLEAN MODE) as relevance
                FROM products p 
                LEFT JOIN categories c ON p.category_id = c.id 
                LEFT JOIN users u ON p.seller_id = u.id 
                LEFT JOIN product_images pi ON p.id = pi.product_id AND pi.is_primary = 1
                WHERE p.status = 'active' 
                AND (p.name LIKE ? OR p.description LIKE ? OR p.brand LIKE ?)
                ORDER BY relevance DESC, p.total_sales DESC
                LIMIT ? OFFSET ?";
        
        $result = $this->db->executeQuery(
            $sql, 
            [$query, $search_term, $search_term, $search_term, $limit, $offset],
            "ssssii"
        );
        
        $products = [];
        while ($row = $result->fetch_assoc()) {
            $products[] = $this->formatProduct($row);
        }
        
        // Sugestões de busca
        $suggestions = $this->getSearchSuggestions($query);
        
        return [
            'products' => ApiResponse::paginate($products, $total, $page, $limit),
            'suggestions' => $suggestions,
            'search_term' => $query
        ];
    }

    // Métodos auxiliares
    private function formatProduct($product) {
        return [
            'id' => $product['id'],
            'uuid' => $product['uuid'],
            'name' => $product['name'],
            'slug' => $product['slug'],
            'description' => $product['description'],
            'short_description' => $product['short_description'],
            'price' => floatval($product['price']),
            'compare_price' => $product['compare_price'] ? floatval($product['compare_price']) : null,
            'currency' => 'AOA',
            'category' => [
                'id' => $product['category_id'],
                'name' => $product['category_name'] ?? '',
                'slug' => $product['category_slug'] ?? ''
            ],
            'seller' => [
                'id' => $product['seller_id'],
                'store_name' => $product['store_name'],
                'store_slug' => $product['store_slug'],
                'avatar' => $product['seller_avatar'],
                'rating' => floatval($product['seller_rating'] ?? 0),
                'total_ratings' => intval($product['seller_total_ratings'] ?? 0)
            ],
            'images' => $product['images'] ?? [],
            'attributes' => $product['attributes'] ?? [],
            'variations' => $product['variations'] ?? [],
            'brand' => $product['brand'],
            'quantity' => intval($product['quantity']),
            'rating' => floatval($product['rating']),
            'total_ratings' => intval($product['total_ratings']),
            'total_sales' => intval($product['total_sales']),
            'view_count' => intval($product['view_count']),
            'condition' => $product['condition'],
            'sku' => $product['sku'],
            'requires_shipping' => boolval($product['requires_shipping']),
            'is_featured' => boolval($product['is_featured']),
            'created_at' => $product['created_at'],
            'updated_at' => $product['updated_at']
        ];
    }

    private function getProductByID($id) {
        $sql = "SELECT p.*, 
                       c.name as category_name,
                       c.slug as category_slug,
                       u.store_name,
                       u.store_slug,
                       u.avatar_url as seller_avatar
                FROM products p 
                LEFT JOIN categories c ON p.category_id = c.id 
                LEFT JOIN users u ON p.seller_id = u.id 
                WHERE p.id = ?";
        
        $result = $this->db->executeQuery($sql, [$id], "i");
        return $result->fetch_assoc();
    }

    private function generateSlug($name) {
        $slug = preg_replace('/[^a-z0-9]+/', '-', strtolower($name));
        $slug = trim($slug, '-');
        
        // Verificar se slug já existe
        $counter = 1;
        $original_slug = $slug;
        
        while ($this->slugExists($slug)) {
            $slug = $original_slug . '-' . $counter;
            $counter++;
        }
        
        return $slug;
    }

    private function slugExists($slug) {
        $sql = "SELECT id FROM products WHERE slug = ?";
        $result = $this->db->executeQuery($sql, [$slug], "s");
        return $result && $result->num_rows > 0;
    }

    private function getSearchSuggestions($query) {
        $search_term = $this->db->escape($query) . "%";
        
        // Sugestões de categorias
        $cat_sql = "SELECT name, slug FROM categories 
                   WHERE name LIKE ? AND is_active = 1 
                   LIMIT 5";
        $cat_result = $this->db->executeQuery($cat_sql, [$search_term], "s");
        
        $suggestions = ['categories' => []];
        while ($cat = $cat_result->fetch_assoc()) {
            $suggestions['categories'][] = $cat;
        }
        
        // Sugestões de marcas
        $brand_sql = "SELECT DISTINCT brand FROM products 
                     WHERE brand LIKE ? AND status = 'active' 
                     LIMIT 5";
        $brand_result = $this->db->executeQuery($brand_sql, [$search_term], "s");
        
        $suggestions['brands'] = [];
        while ($brand = $brand_result->fetch_assoc()) {
            if (!empty($brand['brand'])) {
                $suggestions['brands'][] = $brand['brand'];
            }
        }
        
        return $suggestions;
    }
}

// Handler da API
$method = $_SERVER['REQUEST_METHOD'];
$productAPI = new ProductAPI();

switch ($method) {
    case 'GET':
        $params = $_GET;
        
        if (isset($_GET['slug'])) {
            $data = $productAPI->getProduct($_GET['slug']);
        } elseif (isset($_GET['search'])) {
            $data = $productAPI->searchProducts($_GET['search'], $params);
        } else {
            $data = $productAPI->getProducts($params);
        }
        
        ApiResponse::send($data);
        break;
        
    case 'POST':
        // Verificar autenticação
        $headers = getallheaders();
        $token = str_replace('Bearer ', '', $headers['Authorization'] ?? '');
        
        $user = $productAPI->auth->getCurrentUser($token);
        if (!$user || $user['user_type'] !== 'seller') {
            ApiResponse::error("Não autorizado", 401);
        }
        
        $data = json_decode(file_get_contents('php://input'), true);
        $productAPI->createProduct($data, $user['id']);
        break;
        
    case 'PUT':
        $headers = getallheaders();
        $token = str_replace('Bearer ', '', $headers['Authorization'] ?? '');
        
        $user = $productAPI->auth->getCurrentUser($token);
        if (!$user || $user['user_type'] !== 'seller') {
            ApiResponse::error("Não autorizado", 401);
        }
        
        $data = json_decode(file_get_contents('php://input'), true);
        $product_id = $_GET['id'] ?? 0;
        
        if (!$product_id) {
            ApiResponse::error("ID do produto não fornecido", 400);
        }
        
        $productAPI->updateProduct($product_id, $data, $user['id']);
        break;
        
    case 'DELETE':
        $headers = getallheaders();
        $token = str_replace('Bearer ', '', $headers['Authorization'] ?? '');
        
        $user = $productAPI->auth->getCurrentUser($token);
        if (!$user || $user['user_type'] !== 'seller') {
            ApiResponse::error("Não autorizado", 401);
        }
        
        $product_id = $_GET['id'] ?? 0;
        
        if (!$product_id) {
            ApiResponse::error("ID do produto não fornecido", 400);
        }
        
        $productAPI->deleteProduct($product_id, $user['id']);
        break;
        
    default:
        ApiResponse::error("Método não permitido", 405);
        break;
}
?>