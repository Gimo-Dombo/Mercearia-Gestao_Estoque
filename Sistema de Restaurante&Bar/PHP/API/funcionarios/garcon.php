<?php
include '../../Conexao-e-Acesso-Seguranca/conexao.php';
//require __DIR__ . '/../../../../acesso.php';

// Verificar permissões específicas para garçom
//$controleAcesso->verificarPermissao(['garcom', 'atendimento']);
//verificar_acesso(['funcionario-plus', 'gerente', 'patrao']);

// Obter pedidos prontos para entrega
$pedidos_prontos = $mysqli->query("
    SELECT ic.*, ic.id as item_id, i.nome as item_nome,
           c.id as comanda_id, m.numero as mesa_numero,
           TIME(ic.hora_pronto) as hora_pronto
    FROM itens_comanda ic
    JOIN itens_cardapio i ON ic.item_cardapio_id = i.id
    JOIN comandas c ON ic.comanda_id = c.id
    JOIN mesas m ON c.mesa_id = m.id
    WHERE ic.status = 'pronto'
    ORDER BY ic.hora_pronto ASC
");

// Obter comandas ativas
$comandas_ativas = $mysqli->query("
    SELECT c.*, m.numero as mesa_numero
    FROM comandas c
    JOIN mesas m ON c.mesa_id = m.id
    WHERE c.status = 'aberta'
    ORDER BY c.data_abertura ASC
");

// include 'header.php';
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Gerente</title>
    <link rel="stylesheet" href="../../../CSS/estilo7bbb2.css">
    <link rel="stylesheet" href="../../../CSS/plus.css">
    <link rel="stylesheet" href="../../../CSS/admin5b.css">
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body>

<div class="garcom-container">
    <h2>Painel do Garçom</h2>
    
    <div class="grid-garcom">
        <!-- Pedidos Prontos -->
        <section class="card pedidos-prontos">
            <h3>Pedidos Prontos para Entrega</h3>
            <div class="pedidos-list">
                <?php while($pedido = $pedidos_prontos->fetch_assoc()): ?>
                <div class="pedido-card" data-item-id="<?= $pedido['item_id'] ?>">
                    <div class="pedido-header">
                        <span class="pedido-mesa">Mesa <?= $pedido['mesa_numero'] ?></span>
                        <span class="pedido-hora">Pronto às <?= $pedido['hora_pronto'] ?></span>
                    </div>
                    <div class="pedido-info">
                        <h4><?= $pedido['item_nome'] ?></h4>
                        <?php if(!empty($pedido['observacoes'])): ?>
                        <p class="pedido-obs">Obs: <?= $pedido['observacoes'] ?></p>
                        <?php endif; ?>
                    </div>
                    <div class="pedido-actions">
                        <button class="btn-entregar-pedido">Marcar como Entregue</button>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
        </section>
        
        <!-- Comandas Ativas -->
        <section class="card comandas-ativas">
            <h3>Comandas Ativas</h3>
            <div class="comandas-list">
                <?php while($comanda = $comandas_ativas->fetch_assoc()): ?>
                <div class="comanda-card" data-comanda-id="<?= $comanda['id'] ?>">
                    <div class="comanda-header">
                        <span class="comanda-mesa">Mesa <?= $comanda['mesa_numero'] ?></span>
                        <span class="comanda-hora">Aberta às <?= date('H:i', strtotime($comanda['data_abertura'])) ?></span>
                    </div>
                    <div class="comanda-total">
                        <span>Total: R$ <?= number_format($comanda['total'], 2, ',', '.') ?></span>
                    </div>
                    <div class="comanda-actions">
                        <button class="btn-ver-itens">Ver Itens</button>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
        </section>
    </div>
    
    <!-- Modal Itens Comanda -->
    <div id="modal-itens-comanda" class="modal">
        <div class="modal-content">
            <span class="close-modal">&times;</span>
            <h3>Itens da Comanda</h3>
            <div class="itens-container">
                <!-- Será preenchido via JavaScript -->
            </div>
        </div>
    </div>
</div>

<script src="garcon.js"></script>
              
</body>
             
             </html>