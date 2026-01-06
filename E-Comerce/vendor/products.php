<!-- vendor/products.php -->
<?php
session_start();
require_once '../api/config/database.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);

// Verificar autenticação
if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.html");
    exit();
}

$user_id = $_SESSION['user_id'];
$user_type = $_SESSION['user_type'];

if ($user_type !== 'seller') {
    header("Location: ../index.html");
    exit();
}

// Obter produtos do vendedor
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

$sql = "SELECT p.*, 
               c.name as category_name,
               COUNT(pi.id) as image_count,
               (SELECT COUNT(*) FROM order_items oi WHERE oi.product_id = p.id) as total_sales
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.id
        LEFT JOIN product_images pi ON p.id = pi.product_id
        WHERE p.seller_id = ?
        GROUP BY p.id
        ORDER BY p.created_at DESC
        LIMIT ? OFFSET ?";

$stmt = $db->prepare($sql);
$stmt->bind_param("iii", $user_id, $limit, $offset);
$stmt->execute();
$result = $stmt->get_result();

// Contar total de produtos
$count_sql = "SELECT COUNT(*) as total FROM products WHERE seller_id = ?";
$count_stmt = $db->prepare($count_sql);
$count_stmt->bind_param("i", $user_id);
$count_stmt->execute();
$count_result = $count_stmt->get_result();
$total_products = $count_result->fetch_assoc()['total'];
$total_pages = ceil($total_products / $limit);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Meus Produtos - FashionHub</title>
    <link rel="stylesheet" href="../styles/main.css">
    <link rel="stylesheet" href="../styles/dashboard.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
</head>
<body>
    <div class="dashboard-container">
        <!-- Sidebar -->
        <?php include 'sidebar.php'; ?>
        
        <!-- Main Content -->
        <div class="dashboard-main">
            <div class="dashboard-header">
                <h1>Meus Produtos</h1>
                <button id="addProductBtn" class="btn-primary">
                    <i class="fas fa-plus"></i> Adicionar Produto
                </button>
            </div>
            
            <!-- Filtros -->
            <div class="filters-bar">
                <div class="search-filter">
                    <input type="text" id="productSearch" placeholder="Buscar produtos...">
                    <button id="searchBtn"><i class="fas fa-search"></i></button>
                </div>
                
                <div class="filter-group">
                    <select id="statusFilter">
                        <option value="">Todos os Status</option>
                        <option value="draft">Rascunho</option>
                        <option value="active">Ativo</option>
                        <option value="inactive">Inativo</option>
                        <option value="out_of_stock">Sem Estoque</option>
                    </select>
                    
                    <select id="categoryFilter">
                        <option value="">Todas Categorias</option>
                        <?php
                        $cat_sql = "SELECT * FROM categories WHERE is_active = 1 ORDER BY name";
                        $cat_result = $db->query($cat_sql);
                        while ($category = $cat_result->fetch_assoc()) {
                            echo "<option value=\"{$category['id']}\">{$category['name']}</option>";
                        }
                        ?>
                    </select>
                    
                    <button id="applyFilters" class="btn-outline">Aplicar</button>
                    <button id="resetFilters" class="btn-outline">Limpar</button>
                </div>
            </div>
            
            <!-- Tabela de Produtos -->
            <div class="dashboard-section">
                <div class="table-responsive">
                    <table class="products-table">
                        <thead>
                            <tr>
                                <th>Produto</th>
                                <th>Categoria</th>
                                <th>Preço</th>
                                <th>Estoque</th>
                                <th>Vendas</th>
                                <th>Status</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody id="productsTableBody">
                            <?php if ($result->num_rows > 0): ?>
                                <?php while ($product = $result->fetch_assoc()): ?>
                                    <tr data-id="<?php echo $product['id']; ?>">
                                        <td>
                                            <div class="product-cell">
                                                <?php
                                                // Obter imagem principal
                                                $img_sql = "SELECT image_url FROM product_images WHERE product_id = ? AND is_primary = 1 LIMIT 1";
                                                $img_stmt = $db->prepare($img_sql);
                                                $img_stmt->bind_param("i", $product['id']);
                                                $img_stmt->execute();
                                                $img_result = $img_stmt->get_result();
                                                $image = $img_result->fetch_assoc();
                                                $image_url = $image ? $image['image_url'] : 'https://via.placeholder.com/100';
                                                ?>
                                                <img src="<?php echo htmlspecialchars($image_url); ?>" 
                                                     alt="<?php echo htmlspecialchars($product['name']); ?>"
                                                     onerror="this.src='https://via.placeholder.com/100'">
                                                <div>
                                                    <strong><?php echo htmlspecialchars($product['name']); ?></strong>
                                                    <p class="product-sku">SKU: <?php echo $product['sku'] ?: 'N/A'; ?></p>
                                                </div>
                                            </div>
                                        </td>
                                        <td><?php echo htmlspecialchars($product['category_name']); ?></td>
                                        <td>
                                            <span class="product-price"><?php echo number_format($product['price'], 2, ',', '.'); ?> Kz</span>
                                            <?php if ($product['compare_price']): ?>
                                                <br><span class="compare-price"><?php echo number_format($product['compare_price'], 2, ',', '.'); ?> Kz</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="stock-quantity <?php echo $product['quantity'] > 10 ? 'in-stock' : ($product['quantity'] > 0 ? 'low-stock' : 'out-of-stock'); ?>">
                                                <?php echo $product['quantity']; ?> unidades
                                            </span>
                                        </td>
                                        <td>
                                            <span class="sales-count"><?php echo $product['total_sales']; ?></span>
                                        </td>
                                        <td>
                                            <span class="status-badge status-<?php echo $product['status']; ?>">
                                                <?php 
                                                $status_labels = [
                                                    'draft' => 'Rascunho',
                                                    'active' => 'Ativo',
                                                    'inactive' => 'Inativo',
                                                    'out_of_stock' => 'Sem Estoque'
                                                ];
                                                echo $status_labels[$product['status']] ?? $product['status'];
                                                ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="action-buttons">
                                                <button class="btn-small btn-outline view-product" 
                                                        data-id="<?php echo $product['id']; ?>"
                                                        title="Ver">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                                <button class="btn-small btn-outline edit-product" 
                                                        data-id="<?php echo $product['id']; ?>"
                                                        title="Editar">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <button class="btn-small btn-outline delete-product" 
                                                        data-id="<?php echo $product['id']; ?>"
                                                        title="Excluir">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" class="text-center">
                                        <div class="empty-state">
                                            <i class="fas fa-box-open"></i>
                                            <p>Nenhum produto encontrado</p>
                                            <button id="addFirstProduct" class="btn-primary">
                                                <i class="fas fa-plus"></i> Adicionar Primeiro Produto
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- Paginação -->
                <?php if ($total_pages > 1): ?>
                <div class="pagination">
                    <?php if ($page > 1): ?>
                        <a href="?page=<?php echo $page - 1; ?>" class="page-link">
                            <i class="fas fa-chevron-left"></i> Anterior
                        </a>
                    <?php endif; ?>
                    
                    <div class="page-numbers">
                        <?php 
                        $start = max(1, $page - 2);
                        $end = min($total_pages, $page + 2);
                        
                        for ($i = $start; $i <= $end; $i++): 
                        ?>
                            <a href="?page=<?php echo $i; ?>" 
                               class="page-number <?php echo $i == $page ? 'active' : ''; ?>">
                                <?php echo $i; ?>
                            </a>
                        <?php endfor; ?>
                    </div>
                    
                    <?php if ($page < $total_pages): ?>
                        <a href="?page=<?php echo $page + 1; ?>" class="page-link">
                            Próxima <i class="fas fa-chevron-right"></i>
                        </a>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Modal de Adicionar/Editar Produto -->
    <div id="productModal" class="modal">
        <div class="modal-content" style="max-width: 900px; max-height: 90vh; overflow-y: auto;">
            <span class="close-modal">&times;</span>
            <h2 id="modalTitle">Adicionar Novo Produto</h2>
            
            <form id="productForm" enctype="multipart/form-data">
                <input type="hidden" id="productId" name="id">
                
                <div class="form-tabs">
                    <div class="tab-buttons">
                        <button type="button" class="tab-btn active" data-tab="basic">Informações Básicas</button>
                        <button type="button" class="tab-btn" data-tab="images">Imagens</button>
                        <button type="button" class="tab-btn" data-tab="attributes">Atributos</button>
                        <button type="button" class="tab-btn" data-tab="variations">Variações</button>
                        <button type="button" class="tab-btn" data-tab="seo">SEO</button>
                    </div>
                    
                    <div class="tab-content active" id="basicTab">
                        <div class="form-row">
                            <div class="form-group full-width">
                                <label for="productName">Nome do Produto *</label>
                                <input type="text" id="productName" name="name" required>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="productCategory">Categoria *</label>
                                <select id="productCategory" name="category_id" required>
                                    <option value="">Selecione uma categoria</option>
                                    <?php
                                    $cat_sql = "SELECT * FROM categories WHERE is_active = 1 ORDER BY name";
                                    $cat_result = $db->query($cat_sql);
                                    while ($category = $cat_result->fetch_assoc()) {
                                        echo "<option value=\"{$category['id']}\">{$category['name']}</option>";
                                    }
                                    ?>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="productBrand">Marca</label>
                                <input type="text" id="productBrand" name="brand">
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="productPrice">Preço * (AOA)</label>
                                <input type="number" id="productPrice" name="price" step="0.01" min="0" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="productComparePrice">Preço de Comparação (AOA)</label>
                                <input type="number" id="productComparePrice" name="compare_price" step="0.01" min="0">
                                <small>Mostrará como "preço antigo" riscado</small>
                            </div>
                            
                            <div class="form-group">
                                <label for="productQuantity">Quantidade em Estoque *</label>
                                <input type="number" id="productQuantity" name="quantity" min="0" required>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="productSKU">SKU</label>
                                <input type="text" id="productSKU" name="sku">
                            </div>
                            
                            <div class="form-group">
                                <label for="productBarcode">Código de Barras</label>
                                <input type="text" id="productBarcode" name="barcode">
                            </div>
                            
                            <div class="form-group">
                                <label for="productCondition">Condição</label>
                                <select id="productCondition" name="condition">
                                    <option value="new">Novo</option>
                                    <option value="used">Usado</option>
                                    <option value="refurbished">Recondicionado</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="productShortDescription">Descrição Curta</label>
                            <textarea id="productShortDescription" name="short_description" rows="2" maxlength="500"></textarea>
                            <small>Até 500 caracteres</small>
                        </div>
                        
                        <div class="form-group">
                            <label for="productDescription">Descrição Completa</label>
                            <textarea id="productDescription" name="description" rows="5"></textarea>
                        </div>
                    </div>
                    
                    <div class="tab-content" id="imagesTab">
                        <div class="form-group">
                            <label>Imagens do Produto</label>
                            <div class="image-upload-area" id="imageUploadArea">
                                <div class="upload-instructions">
                                    <i class="fas fa-cloud-upload-alt"></i>
                                    <p>Arraste e solte imagens aqui ou clique para selecionar</p>
                                    <p class="upload-hint">Recomendado: 800x800px, JPG ou PNG, máximo 5MB por imagem</p>
                                </div>
                                <input type="file" id="imageUpload" multiple accept="image/*" style="display: none;">
                            </div>
                            
                            <div class="image-preview" id="imagePreview"></div>
                            
                            <div class="image-notes">
                                <p><i class="fas fa-info-circle"></i> A primeira imagem será usada como imagem principal</p>
                                <p><i class="fas fa-mouse-pointer"></i> Arraste para reordenar as imagens</p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="tab-content" id="attributesTab">
                        <div class="form-group">
                            <label>Atributos do Produto</label>
                            <div class="attributes-container" id="attributesContainer">
                                <!-- Atributos serão adicionados dinamicamente -->
                            </div>
                            <button type="button" id="addAttributeBtn" class="btn-outline">
                                <i class="fas fa-plus"></i> Adicionar Atributo
                            </button>
                        </div>
                    </div>
                    
                    <div class="tab-content" id="variationsTab">
                        <div class="form-group">
                            <label>Variações do Produto</label>
                            <div class="variations-container" id="variationsContainer">
                                <!-- Variações serão adicionadas dinamicamente -->
                            </div>
                            <button type="button" id="addVariationBtn" class="btn-outline">
                                <i class="fas fa-plus"></i> Adicionar Variação
                            </button>
                        </div>
                    </div>
                    
                    <div class="tab-content" id="seoTab">
                        <div class="form-group">
                            <label for="seoTitle">Título SEO</label>
                            <input type="text" id="seoTitle" name="seo_title">
                            <small>Aparece nos resultados de busca. Deixe em branco para usar o nome do produto.</small>
                        </div>
                        
                        <div class="form-group">
                            <label for="seoDescription">Descrição SEO</label>
                            <textarea id="seoDescription" name="seo_description" rows="3" maxlength="160"></textarea>
                            <small>Máximo 160 caracteres. Aparece nos resultados de busca.</small>
                        </div>
                        
                        <div class="form-group">
                            <label for="seoKeywords">Palavras-chave SEO</label>
                            <input type="text" id="seoKeywords" name="seo_keywords">
                            <small>Separe por vírgulas. Ex: roupa, moda, verão</small>
                        </div>
                    </div>
                </div>
                
                <div class="form-actions">
                    <button type="button" id="saveDraftBtn" class="btn-outline">Salvar Rascunho</button>
                    <button type="submit" id="publishBtn" class="btn-primary">Publicar Produto</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Scripts -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script src="../scripts/products-management.js"></script>
    <script>
    $(document).ready(function() {
        // Inicializar Select2
        $('#productCategory, #statusFilter, #categoryFilter').select2({
            width: '100%'
        });
        
        // Abrir modal para adicionar produto
        $('#addProductBtn, #addFirstProduct').click(function() {
            $('#modalTitle').text('Adicionar Novo Produto');
            $('#productForm')[0].reset();
            $('#productId').val('');
            $('#productModal').fadeIn();
        });
        
        // Fechar modal
        $('.close-modal').click(function() {
            $('#productModal').fadeOut();
        });
        
        // Alternar abas
        $('.tab-btn').click(function() {
            const tabId = $(this).data('tab');
            
            $('.tab-btn').removeClass('active');
            $(this).addClass('active');
            
            $('.tab-content').removeClass('active');
            $(`#${tabId}Tab`).addClass('active');
        });
        
        // Adicionar atributo
        $('#addAttributeBtn').click(function() {
            const attributeHtml = `
                <div class="attribute-row">
                    <input type="text" class="attribute-name" placeholder="Nome do atributo (ex: Cor, Tamanho)" required>
                    <input type="text" class="attribute-value" placeholder="Valor (ex: Vermelho, M)" required>
                    <input type="number" class="attribute-order" placeholder="Ordem" value="0" min="0">
                    <button type="button" class="btn-small btn-outline remove-attribute">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            `;
            $('#attributesContainer').append(attributeHtml);
        });
        
        // Remover atributo
        $(document).on('click', '.remove-attribute', function() {
            $(this).closest('.attribute-row').remove();
        });
        
        // Adicionar variação
        $('#addVariationBtn').click(function() {
            const variationHtml = `
                <div class="variation-row">
                    <input type="text" class="variation-sku" placeholder="SKU da variação">
                    <input type="text" class="variation-combination" placeholder="Combinação (ex: Vermelho/M)" required>
                    <input type="number" class="variation-price" placeholder="Preço" step="0.01" min="0">
                    <input type="number" class="variation-quantity" placeholder="Quantidade" min="0">
                    <input type="text" class="variation-image" placeholder="URL da imagem">
                    <div class="variation-actions">
                        <label>
                            <input type="checkbox" class="variation-default"> Padrão
                        </label>
                        <button type="button" class="btn-small btn-outline remove-variation">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                </div>
            `;
            $('#variationsContainer').append(variationHtml);
        });
        
        // Remover variação
        $(document).on('click', '.remove-variation', function() {
            $(this).closest('.variation-row').remove();
        });
        
        // Upload de imagens
        const imageUploadArea = document.getElementById('imageUploadArea');
        const imageUpload = document.getElementById('imageUpload');
        const imagePreview = document.getElementById('imagePreview');
        
        imageUploadArea.addEventListener('click', () => imageUpload.click());
        
        imageUploadArea.addEventListener('dragover', (e) => {
            e.preventDefault();
            imageUploadArea.classList.add('dragover');
        });
        
        imageUploadArea.addEventListener('dragleave', () => {
            imageUploadArea.classList.remove('dragover');
        });
        
        imageUploadArea.addEventListener('drop', (e) => {
            e.preventDefault();
            imageUploadArea.classList.remove('dragover');
            
            const files = e.dataTransfer.files;
            handleImageFiles(files);
        });
        
        imageUpload.addEventListener('change', (e) => {
            handleImageFiles(e.target.files);
        });
        
        function handleImageFiles(files) {
            for (let file of files) {
                if (!file.type.match('image.*')) continue;
                
                const reader = new FileReader();
                reader.onload = function(e) {
                    const imageItem = document.createElement('div');
                    imageItem.className = 'image-item';
                    imageItem.innerHTML = `
                        <img src="${e.target.result}" alt="Preview">
                        <div class="image-actions">
                            <button type="button" class="btn-small btn-outline set-primary">
                                <i class="fas fa-star"></i>
                            </button>
                            <button type="button" class="btn-small btn-outline remove-image">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                        <input type="hidden" name="images[]" value="${e.target.result}">
                    `;
                    imagePreview.appendChild(imageItem);
                    
                    // Tornar arrastável
                    makeImageDraggable(imageItem);
                };
                reader.readAsDataURL(file);
            }
        }
        
        function makeImageDraggable(element) {
            element.draggable = true;
            
            element.addEventListener('dragstart', (e) => {
                e.dataTransfer.setData('text/plain', '');
                element.classList.add('dragging');
            });
            
            element.addEventListener('dragend', () => {
                element.classList.remove('dragging');
                updateImageOrder();
            });
        }
        
        imagePreview.addEventListener('dragover', (e) => {
            e.preventDefault();
            const dragging = document.querySelector('.dragging');
            const afterElement = getDragAfterElement(imagePreview, e.clientY);
            
            if (afterElement == null) {
                imagePreview.appendChild(dragging);
            } else {
                imagePreview.insertBefore(dragging, afterElement);
            }
        });
        
        function getDragAfterElement(container, y) {
            const draggableElements = [...container.querySelectorAll('.image-item:not(.dragging)')];
            
            return draggableElements.reduce((closest, child) => {
                const box = child.getBoundingClientRect();
                const offset = y - box.top - box.height / 2;
                
                if (offset < 0 && offset > closest.offset) {
                    return { offset: offset, element: child };
                } else {
                    return closest;
                }
            }, { offset: Number.NEGATIVE_INFINITY }).element;
        }
        
        // Definir imagem como principal
        $(document).on('click', '.set-primary', function() {
            $('.image-item').removeClass('primary');
            $('.set-primary').html('<i class="fas fa-star"></i>');
            
            $(this).closest('.image-item').addClass('primary');
            $(this).html('<i class="fas fa-star" style="color: #ffd700;"></i>');
        });
        
        // Remover imagem
        $(document).on('click', '.remove-image', function() {
            $(this).closest('.image-item').remove();
            updateImageOrder();
        });
        
        function updateImageOrder() {
            $('.image-item').each(function(index) {
                if (index === 0 && !$(this).hasClass('primary')) {
                    $(this).find('.set-primary').trigger('click');
                }
            });
        }
        
        // Salvar produto
        $('#productForm').submit(function(e) {
            e.preventDefault();
            
            const formData = new FormData();
            const productData = {
                name: $('#productName').val(),
                category_id: $('#productCategory').val(),
                brand: $('#productBrand').val(),
                price: $('#productPrice').val(),
                compare_price: $('#productComparePrice').val(),
                quantity: $('#productQuantity').val(),
                sku: $('#productSKU').val(),
                barcode: $('#productBarcode').val(),
                condition: $('#productCondition').val(),
                short_description: $('#productShortDescription').val(),
                description: $('#productDescription').val(),
                seo_title: $('#seoTitle').val(),
                seo_description: $('#seoDescription').val(),
                seo_keywords: $('#seoKeywords').val(),
                status: 'active'
            };
            
            // Coletar imagens
            const images = [];
            $('.image-item').each(function(index) {
                const imageUrl = $(this).find('img').attr('src');
                const isPrimary = $(this).hasClass('primary') || index === 0;
                images.push({
                    url: imageUrl,
                    is_primary: isPrimary,
                    order: index
                });
            });
            productData.images = images;
            
            // Coletar atributos
            const attributes = [];
            $('.attribute-row').each(function() {
                attributes.push({
                    name: $(this).find('.attribute-name').val(),
                    value: $(this).find('.attribute-value').val(),
                    order: $(this).find('.attribute-order').val()
                });
            });
            productData.attributes = attributes;
            
            // Coletar variações
            const variations = [];
            $('.variation-row').each(function() {
                variations.push({
                    sku: $(this).find('.variation-sku').val(),
                    combination: $(this).find('.variation-combination').val(),
                    price: $(this).find('.variation-price').val(),
                    quantity: $(this).find('.variation-quantity').val(),
                    image_url: $(this).find('.variation-image').val(),
                    is_default: $(this).find('.variation-default').is(':checked')
                });
            });
            productData.variations = variations;
            
            const productId = $('#productId').val();
            const url = productId ? 
                `../api/products/products.php?id=${productId}` : 
                '../api/products/products.php';
            const method = productId ? 'PUT' : 'POST';
            
            $.ajax({
                url: url,
                method: method,
                data: JSON.stringify(productData),
                contentType: 'application/json',
                headers: {
                    'Authorization': 'Bearer <?php echo $_SESSION['token'] ?? ''; ?>'
                },
                success: function(response) {
                    alert('Produto salvo com sucesso!');
                    $('#productModal').fadeOut();
                    location.reload();
                },
                error: function(xhr) {
                    alert('Erro ao salvar produto: ' + xhr.responseText);
                }
            });
        });
        
        // Salvar como rascunho
        $('#saveDraftBtn').click(function() {
            $('#productForm input[name="status"]').val('draft');
            $('#productForm').submit();
        });
        
        // Visualizar produto
        $('.view-product').click(function() {
            const productId = $(this).data('id');
            window.open(`../product.php?id=${productId}`, '_blank');
        });
        
        // Editar produto
        $('.edit-product').click(function() {
            const productId = $(this).data('id');
            
            $.ajax({
                url: `../api/products/products.php?id=${productId}`,
                method: 'GET',
                success: function(product) {
                    $('#modalTitle').text('Editar Produto');
                    $('#productId').val(product.id);
                    $('#productName').val(product.name);
                    $('#productCategory').val(product.category.id).trigger('change');
                    $('#productBrand').val(product.brand);
                    $('#productPrice').val(product.price);
                    $('#productComparePrice').val(product.compare_price);
                    $('#productQuantity').val(product.quantity);
                    $('#productSKU').val(product.sku);
                    $('#productBarcode').val(product.barcode);
                    $('#productCondition').val(product.condition);
                    $('#productShortDescription').val(product.short_description);
                    $('#productDescription').val(product.description);
                    $('#seoTitle').val(product.seo_title);
                    $('#seoDescription').val(product.seo_description);
                    $('#seoKeywords').val(product.seo_keywords);
                    
                    // Carregar imagens
                    $('#imagePreview').empty();
                    product.images.forEach((image, index) => {
                        const imageItem = document.createElement('div');
                        imageItem.className = `image-item ${image.is_primary ? 'primary' : ''}`;
                        imageItem.innerHTML = `
                            <img src="${image.image_url}" alt="Preview">
                            <div class="image-actions">
                                <button type="button" class="btn-small btn-outline set-primary">
                                    <i class="fas fa-star${image.is_primary ? '" style="color: #ffd700;' : ''}"></i>
                                </button>
                                <button type="button" class="btn-small btn-outline remove-image">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                            <input type="hidden" name="images[]" value="${image.image_url}">
                        `;
                        imagePreview.appendChild(imageItem);
                        makeImageDraggable(imageItem);
                    });
                    
                    // Carregar atributos
                    $('#attributesContainer').empty();
                    product.attributes.forEach(attr => {
                        const attributeHtml = `
                            <div class="attribute-row">
                                <input type="text" class="attribute-name" value="${attr.attribute_name}" required>
                                <input type="text" class="attribute-value" value="${attr.attribute_value}" required>
                                <input type="number" class="attribute-order" value="${attr.display_order}" min="0">
                                <button type="button" class="btn-small btn-outline remove-attribute">
                                    <i class="fas fa-times"></i>
                                </button>
                            </div>
                        `;
                        $('#attributesContainer').append(attributeHtml);
                    });
                    
                    // Carregar variações
                    $('#variationsContainer').empty();
                    product.variations.forEach(varItem => {
                        const variationHtml = `
                            <div class="variation-row">
                                <input type="text" class="variation-sku" value="${varItem.sku || ''}" placeholder="SKU da variação">
                                <input type="text" class="variation-combination" value="${varItem.combination || ''}" required placeholder="Combinação">
                                <input type="number" class="variation-price" value="${varItem.price || ''}" step="0.01" min="0" placeholder="Preço">
                                <input type="number" class="variation-quantity" value="${varItem.quantity || 0}" min="0" placeholder="Quantidade">
                                <input type="text" class="variation-image" value="${varItem.image_url || ''}" placeholder="URL da imagem">
                                <div class="variation-actions">
                                    <label>
                                        <input type="checkbox" class="variation-default" ${varItem.is_default ? 'checked' : ''}> Padrão
                                    </label>
                                    <button type="button" class="btn-small btn-outline remove-variation">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </div>
                            </div>
                        `;
                        $('#variationsContainer').append(variationHtml);
                    });
                    
                    $('#productModal').fadeIn();
                },
                error: function() {
                    alert('Erro ao carregar produto');
                }
            });
        });
        
        // Deletar produto
        $('.delete-product').click(function() {
            if (!confirm('Tem certeza que deseja excluir este produto?')) return;
            
            const productId = $(this).data('id');
            const row = $(this).closest('tr');
            
            $.ajax({
                url: `../api/products/products.php?id=${productId}`,
                method: 'DELETE',
                headers: {
                    'Authorization': 'Bearer <?php echo $_SESSION['token'] ?? ''; ?>'
                },
                success: function() {
                    row.fadeOut(300, function() {
                        $(this).remove();
                        if ($('#productsTableBody tr').length === 0) {
                            location.reload();
                        }
                    });
                },
                error: function() {
                    alert('Erro ao excluir produto');
                }
            });
        });
    });
    </script>
</body>
</html>