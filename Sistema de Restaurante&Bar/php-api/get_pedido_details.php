<?php
include '../PHP/Conexao-e-Acesso-Seguranca/conexao.php';

// Verificar se o ID do pedido foi fornecido
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die('<div class="alert alert-danger">ID do pedido inválido.</div>');
}

$pedido_id = intval($_GET['id']);

// Obter informações básicas do pedido
$query = $mysqli->prepare("
    SELECT p.*, u.nome as funcionario_nome, 
           IFNULL(m.nome, CONCAT('Mesa ', p.mesa_numero)) as mesa_nome_completo
    FROM pedidos p
    LEFT JOIN usuarios u ON p.funcionario_balcao_id = u.id
    LEFT JOIN mesas m ON p.mesa_id = m.id
    WHERE p.id = ?
");
$query->bind_param("i", $pedido_id);
$query->execute();
$result = $query->get_result();

if ($result->num_rows === 0) {
    die('<div class="alert alert-danger">Pedido não encontrado.</div>');
}

$pedido = $result->fetch_assoc();

// Obter itens do pedido
$query_itens = $mysqli->prepare("
    SELECT pi.*, 
           IF(pi.tipo_cardapio = 'dia', cd.nome, cb.nome) as item_nome,
           IF(pi.tipo_cardapio = 'dia', cd.descricao, cb.descricao) as item_descricao
    FROM pedidos_itens pi
    LEFT JOIN cardapio_dia cd ON pi.tipo_cardapio = 'dia' AND pi.item_id = cd.id
    LEFT JOIN cardapio_bar cb ON pi.tipo_cardapio = 'bar' AND pi.item_id = cb.id
    WHERE pi.pedido_id = ?
");
$query_itens->bind_param("i", $pedido_id);
$query_itens->execute();
$itens = $query_itens->get_result();
?>

<div class="pedido-detalhes">
    <div class="info-pedido">
        <p><strong>Código:</strong> <?= htmlspecialchars($pedido['codigo_pedido']) ?></p>
        <p><strong>Cliente:</strong> <?= htmlspecialchars($pedido['nome_cliente']) ?></p>
        <p><strong>Telefone:</strong> <?= htmlspecialchars($pedido['cliente_telefone']) ?></p>
        <p><strong>Endereço:</strong> <?= htmlspecialchars($pedido['cliente_endereco']) ?></p>
        <p><strong>Tipo:</strong> <?= ucfirst(htmlspecialchars($pedido['tipo_pedido'])) ?></p>
        
        <?php if ($pedido['mesa_id']): ?>
            <p><strong>Mesa:</strong> <?= htmlspecialchars($pedido['mesa_nome_completo']) ?></p>
            <p><strong>Ocupantes:</strong> <?= $pedido['ocupantes'] ?></p>
        <?php endif; ?>
        
        <p><strong>Status:</strong> 
            <span class="pedido-status status-<?= strtolower($pedido['status']) ?>">
                <?= ucfirst(htmlspecialchars($pedido['status'])) ?>
            </span>
        </p>
        
        <p><strong>Data/Hora:</strong> <?= date('d/m/Y H:i', strtotime($pedido['data_pedido'])) ?></p>
        <p><strong>Total:</strong> MZN <?= number_format($pedido['valor_total'], 2, ',', '.') ?></p>
        <p><strong>Observações:</strong> <?= htmlspecialchars($pedido['observacoes']) ?></p>
    </div>
    
    <div class="itens-pedido" style="margin-top: 20px;">
        <h4>Itens do Pedido</h4>
        <table style="width: 100%; border-collapse: collapse;">
            <thead>
                <tr style="background-color: #f5f5f5;">
                    <th style="padding: 8px; text-align: left;">Item</th>
                    <th style="padding: 8px; text-align: right;">Quant.</th>
                    <th style="padding: 8px; text-align: right;">Preço</th>
                    <th style="padding: 8px; text-align: right;">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($item = $itens->fetch_assoc()): ?>
                    <tr style="border-bottom: 1px solid #eee;">
                        <td style="padding: 8px;">
                            <strong><?= htmlspecialchars($item['item_nome']) ?></strong>
                            <small><?= htmlspecialchars($item['item_descricao']) ?></small>
                        </td>
                        <td style="padding: 8px; text-align: right;"><?= $item['quantidade'] ?></td>
                        <td style="padding: 8px; text-align: right;">MZN <?= number_format($item['preco_unitario'], 2, ',', '.') ?></td>
                        <td style="padding: 8px; text-align: right;">MZN <?= number_format($item['valor_total'], 2, ',', '.') ?></td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="3" style="padding: 8px; text-align: right;"><strong>Total</strong></td>
                    <td style="padding: 8px; text-align: right;"><strong>MZN <?= number_format($pedido['valor_total'], 2, ',', '.') ?></strong></td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>