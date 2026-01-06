<?php
session_start();
require 'db.php';

if (isset($_GET['id'])) {
    $produto_id = intval($_GET['id']);
    
    $query = "
        SELECT p.*, c.nome as categoria_nome,
               pr.desconto_percentual, pr.data_inicio, pr.data_fim
        FROM produtos p
        LEFT JOIN categorias c ON p.categoria_id = c.id
        LEFT JOIN promocoes pr ON p.promocao_id = pr.id AND pr.ativo = 1 
               AND CURDATE() BETWEEN pr.data_inicio AND pr.data_fim
        WHERE p.id = $produto_id
    ";
    
    $result = $mysqli->query($query);
    
    if ($result && $produto = $result->fetch_assoc()) {
        ?>
        <div class="product-detail">
            <div class="detail-header">
                <h2><?= htmlspecialchars($produto['nome']) ?></h2>
                <span class="product-category"><?= $produto['categoria_nome'] ?></span>
            </div>
            
            <div class="detail-content">
                <div class="detail-image">
                    <img src="<?= $produto['imagem'] ?: 'images/produto-sem-imagem.jpg' ?>" 
                         alt="<?= htmlspecialchars($produto['nome']) ?>"
                         onerror="this.src='images/produto-sem-imagem.jpg'">
                </div>
                
                <div class="detail-info">
                    <div class="product-pricing">
                        <?php if ($produto['desconto_percentual']): ?>
                        <div class="price-old"><?= number_format($produto['preco'], 2, ',', '.') ?> MZN</div>
                        <div class="price-new"><?= number_format($produto['preco'] * (1 - $produto['desconto_percentual']/100), 2, ',', '.') ?> MZN</div>
                        <div class="discount-badge">-<?= $produto['desconto_percentual'] ?>%</div>
                        <?php else: ?>
                        <div class="price-normal"><?= number_format($produto['preco'], 2, ',', '.') ?> MZN</div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="product-stock">
                        <?php if ($produto['quantidade_estoque'] > 10): ?>
                        <span class="stock-available"><i class="fas fa-check"></i> Em stock (<?= $produto['quantidade_estoque'] ?> unidades)</span>
                        <?php elseif ($produto['quantidade_estoque'] > 0): ?>
                        <span class="stock-low"><i class="fas fa-exclamation-triangle"></i> Últimas unidades (<?= $produto['quantidade_estoque'] ?> restantes)</span>
                        <?php else: ?>
                        <span class="stock-out"><i class="fas fa-times"></i> Esgotado</span>
                        <?php endif; ?>
                    </div>
                    
                    <div class="product-description-full">
                        <h4>Descrição</h4>
                        <p><?= nl2br(htmlspecialchars($produto['descricao'] ?? 'Sem descrição disponível.')) ?></p>
                    </div>
                    
                    <?php if ($produto['peso']): ?>
                    <div class="product-weight">
                        <strong>Peso:</strong> <?= $produto['peso'] ?> kg
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($produto['data_validade']): ?>
                    <div class="product-expiry">
                        <strong>Validade:</strong> <?= date('d/m/Y', strtotime($produto['data_validade'])) ?>
                    </div>
                    <?php endif; ?>
                    
                    <form method="POST" action="dashboard_cliente.php" class="add-to-cart-form">
                        <input type="hidden" name="produto_id" value="<?= $produto['id'] ?>">
                        <div class="quantity-controls">
                            <label>Quantidade:</label>
                            <button type="button" class="btn-quantity minus">-</button>
                            <input type="number" name="quantidade" value="1" min="1" max="<?= $produto['quantidade_estoque'] ?>">
                            <button type="button" class="btn-quantity plus">+</button>
                        </div>
                        <button type="submit" name="adicionar_carrinho" 
                                class="btn btn-primary btn-add-cart"
                                <?= $produto['quantidade_estoque'] == 0 ? 'disabled' : '' ?>>
                            <i class="fas fa-shopping-cart"></i> 
                            <?= $produto['quantidade_estoque'] == 0 ? 'Esgotado' : 'Adicionar ao Carrinho' ?>
                        </button>
                    </form>
                </div>
            </div>
        </div>
        <?php
    } else {
        echo '<div class="error">Produto não encontrado.</div>';
    }
} else {
    echo '<div class="error">ID do produto não especificado.</div>';
}
?>