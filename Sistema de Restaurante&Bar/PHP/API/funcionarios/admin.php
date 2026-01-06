<?php
include '../../Conexao-e-Acesso-Seguranca/conexao.php';
//require __DIR__ . '/../../../../acesso.php';

// Verificar permissões específicas para admin
//$controleAcesso->verificarPermissao(['administrador']);
//verificar_acesso(['funcionario-plus', 'gerente', 'patrao']);

// Estatísticas do sistema
$estatisticas = [
    'usuarios' => $mysqli->query("SELECT COUNT(*) as total FROM usuarios")->fetch_assoc()['total'],
    'comandas_hoje' => $mysqli->query("SELECT COUNT(*) as total FROM comandas WHERE DATE(data_abertura) = CURDATE()")->fetch_assoc()['total'],
    'vendas_hoje' => $mysqli->query("SELECT SUM(valor_total) as total FROM pagamentos WHERE DATE(data_pagamento) = CURDATE()")->fetch_assoc()['total'] ?? 0,
    'itens_cardapio' => $mysqli->query("SELECT COUNT(*) as total FROM itens_cardapio WHERE ativo = TRUE")->fetch_assoc()['total']
];

// Últimos logs do sistema
$logs = $mysqli->query("SELECT * FROM logs ORDER BY data DESC LIMIT 10");

// include 'header.php';
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Gerente</title>
   
     <link rel="stylesheet" href="../../../CSS/plus.css">
   <link rel="stylesheet" href="../../../CSS/plus1.css">


    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body>

<div class="admin-container">
    <h2>Painel de Controle do Sistema</h2>
    
    <!-- Estatísticas -->
    <div class="estatisticas-grid">
        <div class="estatistica-card">
            <div class="estatistica-valor"><?= $estatisticas['usuarios'] ?></div>
            <div class="estatistica-label">Usuários</div>
        </div>
        <div class="estatistica-card">
            <div class="estatistica-valor"><?= $estatisticas['comandas_hoje'] ?></div>
            <div class="estatistica-label">Comandas Hoje</div>
        </div>
        <div class="estatistica-card">
            <div class="estatistica-valor">MZN <?= number_format($estatisticas['vendas_hoje'], 2, ',', '.') ?></div>
            <div class="estatistica-label">Vendas Hoje</div>
        </div>
        <div class="estatistica-card">
            <div class="estatistica-valor"><?= $estatisticas['itens_cardapio'] ?></div>
            <div class="estatistica-label">Itens no Cardápio</div>
        </div>
    </div>
    
    <!-- Seções de Administração -->
    <div class="admin-grid">
        <!-- Gerenciar Usuários -->
        <section class="card admin-section">
            <h3>Gerenciar Usuários</h3>
            <div class="admin-actions">
                <a href="admin_usuarios.php" class="admin-action-link">
                    <i class="lucide lucide-users"></i>
                    <span>Ver Todos</span>
                </a>
                <a href="admin_novo_usuario.php" class="admin-action-link">
                    <i class="lucide lucide-user-plus"></i>
                    <span>Adicionar Novo</span>
                </a>
            </div>
        </section>
        
        <!-- Gerenciar Cardápio -->
        <section class="card admin-section">
            <h3>Gerenciar Cardápio</h3>
            <div class="admin-actions">
                <a href="admin_cardapio.php" class="admin-action-link">
                    <i class="lucide lucide-utensils"></i>
                    <span>Ver Cardápio</span>
                </a>
                <a href="admin_novo_item.php" class="admin-action-link">
                    <i class="lucide lucide-plus-circle"></i>
                    <span>Adicionar Item</span>
                </a>
            </div>
        </section>
        
        <!-- Configurações -->
        <section class="card admin-section">
            <h3>Configurações do Sistema</h3>
            <div class="admin-actions">
                <a href="admin_configuracoes.php" class="admin-action-link">
                    <i class="lucide lucide-settings"></i>
                    <span>Configurações</span>
                </a>
                <a href="admin_backup.php" class="admin-action-link">
                    <i class="lucide lucide-hard-drive"></i>
                    <span>Backup</span>
                </a>
            </div>
        </section>
        
        <!-- Logs do Sistema -->
        <section class="card admin-section">
            <h3>Últimos Logs do Sistema</h3>
            <div class="logs-list">
                <?php while($log = $logs->fetch_assoc()): ?>
                <div class="log-item">
                    <div class="log-data"><?= date('d/m H:i', strtotime($log['data'] ?? '')) ?></div>
                    <div class="log-mensagem"><?= $log['descricao'] ?></div>
                </div>
                <?php endwhile; ?>
            </div>
            <a href="admin_logs.php" class="admin-action-link ver-todos">
                <i class="lucide lucide-list"></i>
                <span>Ver Todos</span>
            </a>
        </section>
    </div>
</div>

</body>

</html>