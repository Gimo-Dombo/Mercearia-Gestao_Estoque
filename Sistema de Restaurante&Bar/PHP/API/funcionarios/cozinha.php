<?php
include '../../Conexao-e-Acesso-Seguranca/conexao.php';
//require __DIR__ . '/../../../../acesso.php';

// Verificar permissões específicas para cozinha
//$controleAcesso->verificarPermissao(['caixa', 'gerente']);
//verificar_acesso(['funcionario-plus', 'gerente', 'patrao']);

// Obter pedidos pendentes
$pedidos = $mysqli->query("
    SELECT ic.*, ic.id as item_id, i.nome as item_nome, i.tempo_preparo_estimado,
           c.id as comanda_id, m.numero as mesa_numero,
           TIME(ic.hora_pedido) as hora_pedido
    FROM itens_comanda ic
    JOIN itens_cardapio i ON ic.item_cardapio_id = i.id
    JOIN comandas c ON ic.comanda_id = c.id
    JOIN mesas m ON c.mesa_id = m.id
    WHERE ic.status IN ('pendente', 'preparando')
    ORDER BY ic.hora_pedido ASC
");

// include 'header.php';
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Gerente</title>
    <link rel="stylesheet" href="estilo7bbb2.css">
    <link rel="stylesheet" href="../../css/plus.css">
    <link rel="stylesheet" href="../css/admin5b.css">
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body>

<div class="cozinha-container">
    <h2>Painel da Cozinha</h2>
    
    <div class="pedidos-grid">
        <!-- Pedidos Pendentes -->
        <section class="card pedidos-pendentes">
            <h3>Pedidos Pendentes</h3>
            <div class="pedidos-list">
                <?php while($pedido = $pedidos->fetch_assoc()): ?>
                <div class="pedido-card" data-item-id="<?= $pedido['item_id'] ?>">
                    <div class="pedido-header">
                        <span class="pedido-mesa">Mesa <?= $pedido['mesa_numero'] ?></span>
                        <span class="pedido-hora"><?= $pedido['hora_pedido'] ?></span>
                    </div>
                    <div class="pedido-info">
                        <h4><?= $pedido['item_nome'] ?></h4>
                        <p class="pedido-tempo">Tempo estimado: <?= $pedido['tempo_preparo_estimado'] ?> min</p>
                        <?php if(!empty($pedido['observacoes'])): ?>
                        <p class="pedido-obs">Obs: <?= $pedido['observacoes'] ?></p>
                        <?php endif; ?>
                    </div>
                    <div class="pedido-actions">
                        <?php if($pedido['status'] == 'pendente'): ?>
                        <button class="btn-iniciar-preparo">Iniciar Preparo</button>
                        <?php else: ?>
                        <button class="btn-finalizar-preparo">Finalizar Preparo</button>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
        </section>
        
        <!-- Pedidos Prontos -->
        <section class="card pedidos-prontos">
            <h3>Pedidos Prontos para Entrega</h3>
            <div class="pedidos-list" id="pedidos-prontos-list">
                <!-- Será preenchido via JavaScript -->
            </div>
        </section>
    </div>
</div>

<script src="cozinha.js"></script>

</body>

</html>