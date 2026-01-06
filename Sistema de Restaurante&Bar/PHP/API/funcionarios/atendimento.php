<?php
session_start();
include '../../Conexao-e-Acesso-Seguranca/conexao.php';
//require __DIR__ . '/../../../../acesso.php';

// Verificar permissões específicas para atendimento
//$controleAcesso->verificarPermissao(['atendimento_balcao', 'garcom']);
//verificar_acesso(['funcionario-plus', 'gerente', 'patrao']);

// Obter mesas disponíveis
$mesas = $mysqli->query("SELECT * FROM mesas WHERE status = 'livre'");

// Obter comandas abertas
$comandas = false;
if (isset($_SESSION['usuario_id'])) {
    $usuario_id = (int)$_SESSION['usuario_id'];
    $comandas = $mysqli->query("
        SELECT c.*, m.numero as mesa_numero 
        FROM comandas c
        JOIN mesas m ON c.mesa_id = m.id
        WHERE c.status = 'aberta' AND c.funcionario_id = $usuario_id
    ");
}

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
    <link rel="stylesheet" href="../../../CSS/plus2.css">
     <link rel="stylesheet" href="../../../CSS//admin5b.css">
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body>

<div class="atendimento-container">
    <h2>Atendimento ao Cliente</h2>
    
    <div class="grid-atendimento">
        <!-- Seção de Mesas -->
        <section class="card mesas">
            <h3>Mesas Disponíveis</h3>
            <div class="mesas-grid">
                <?php while($mesa = $mesas->fetch_assoc()): ?>
                <div class="mesa-card" data-mesa-id="<?= $mesa['id'] ?>">
                    <div class="mesa-numero"><?= $mesa['numero'] ?></div>
                    <div class="mesa-info">
                        <span>Capacidade: <?= $mesa['capacidade'] ?></span>
                        <span>Local: <?= ucfirst($mesa['localizacao']) ?></span>
                    </div>
                    <button class="btn-abrir-comanda" data-mesa-id="<?= $mesa['id'] ?>">Abrir Comanda</button>
                </div>
                <?php endwhile; ?>
            </div>
            <div class="comandas-list">
                <?php if($comandas && $comandas->num_rows > 0): ?>
                    <?php while($comanda = $comandas->fetch_assoc()): ?>
                    <div class="comanda-card" data-comanda-id="<?= $comanda['id'] ?>">
                        <div class="comanda-header">
                            <span class="comanda-mesa">Mesa <?= $comanda['mesa_numero'] ?></span>
                            <span class="comanda-hora"><?= date('H:i', strtotime($comanda['data_abertura'])) ?></span>
                        </div>
                        <div class="comanda-actions">
                            <button class="btn-adicionar-item">Adicionar Item</button>
                            <button class="btn-fechar-comanda">Fechar Comanda</button>
                        </div>
                    </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p class="sem-comandas">Nenhuma comanda aberta</p>
                <?php endif; ?>
            </div>
        </section>
    </div>
    
    <!-- Modal para Adicionar Itens -->
    <div id="modal-itens" class="modal">
        <div class="modal-content">
            <span class="close-modal">&times;</span>
            <h3>Adicionar Itens à Comanda</h3>
            <div class="cardapio-container">
                <!-- Categorias serão carregadas via AJAX -->
            </div>
        </div>
    </div>
</div>
 <script src="atendimento.js"></script>
</body>

</html>
