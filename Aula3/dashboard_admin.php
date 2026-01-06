<?php
session_start();
require 'db.php';
require 'auth.php';

// Verificar se o usuário é administrador
if ($_SESSION['nivel_acesso'] !== 'admin') {
    header("Location: acesso_negado.php");
    exit();
}

// Obter estatísticas
$stats = [];
$queries = [
    'total_usuarios' => "SELECT COUNT(*) as total FROM usuarios",
    'total_produtos' => "SELECT COUNT(*) as total FROM produtos WHERE ativo = 1",
    'total_vendas_mes' => "SELECT SUM(total) as total FROM vendas WHERE MONTH(data_venda) = MONTH(CURRENT_DATE())",
    'produtos_baixo_estoque' => "SELECT COUNT(*) as total FROM produtos WHERE quantidade_estoque < estoque_minimo AND ativo = 1",
    'produtos_vencidos' => "SELECT COUNT(*) as total FROM produtos WHERE data_validade < CURRENT_DATE() AND ativo = 1",
    'produtos_sem_venda' => "SELECT COUNT(*) as total FROM produtos WHERE id NOT IN (SELECT produto_id FROM itens_venda) AND ativo = 1",
    'promocoes_ativas' => "SELECT COUNT(*) as total FROM promocoes 
                          WHERE data_inicio <= CURRENT_DATE() 
                          AND data_fim >= CURRENT_DATE()"
];

// Executar todas as queries
foreach ($queries as $key => $query) {
    $result = $mysqli->query($query);
    $stats[$key] = $result ? $result->fetch_assoc()['total'] : 0;
}

// Obter dados para filtro
$filtro_data = isset($_GET['data']) ? $_GET['data'] : date('Y-m-d');

// Últimas vendas (filtradas por data)
$ultimas_vendas = $mysqli->query("
    SELECT v.id, v.data_venda, v.total, u.nome as vendedor 
    FROM vendas v JOIN usuarios u ON v.usuario_id = u.id 
    WHERE DATE(v.data_venda) = '$filtro_data'
    ORDER BY v.data_venda DESC LIMIT 5
")->fetch_all(MYSQLI_ASSOC);

// Últimas atividades (sem filtro)
$ultimas_atividades = $mysqli->query("
    SELECT v.id, v.data_venda, v.total, u.nome as vendedor 
    FROM vendas v JOIN usuarios u ON v.usuario_id = u.id 
    ORDER BY v.data_venda DESC LIMIT 5
")->fetch_all(MYSQLI_ASSOC);

$ultimos_usuarios = $mysqli->query("
    SELECT id, nome, email, data_cadastro 
    FROM usuarios 
    ORDER BY data_cadastro DESC LIMIT 5
")->fetch_all(MYSQLI_ASSOC);

// Calcular máximo de vendas para gráfico (exemplo)
$max_vendas = max($stats['total_vendas_mes'], 10000); // Valor mínimo de 10,000 para evitar divisão por zero
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - Sistema Mercearia</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/dashboard_admin.css">
    <link rel="stylesheet" href="css/dashboard1.css">
    <link rel="stylesheet" href="css/dashboard.css">
    <link rel="stylesheet" href="css/index.css">
    <link rel="stylesheet" href="css/mobile.css">
    <link rel="stylesheet" href="css/mobile_admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <?php include 'includes/header_admin1.php'; ?>

    <div class="container">
        <h1>Painel de Administração</h1>
        <p>Bem-vindo, <?= htmlspecialchars($_SESSION['nome']) ?> (Admin)</p>
        
        <div class="card-container">
            <div class="card admin-card">
                <div class="card-icon blue">
                    <i class="fas fa-users"></i>
                </div>
                <div class="card-content">
                    <h3>Usuários</h3>
                    <p><?= $stats['total_usuarios'] ?></p>
                    <a href="gerenciar_usuarios.php" class="btn btn-sm btn-secondary">Gerenciar</a>
                </div>
            </div>
            
            <div class="card admin-card">
                <div class="card-icon green">
                    <i class="fas fa-boxes"></i>
                </div>
                <div class="card-content">
                    <h3>Produtos</h3>
                    <p><?= $stats['total_produtos'] ?></p>
                    <a href="gerenciar_produtos.php" class="btn btn-sm btn-secondary">Gerenciar</a>
                </div>
            </div>
            
            <div class="card admin-card">
                <div class="card-icon orange">
                    <i class="fas fa-money-bill-wave"></i>
                </div>
                <div class="card-content">
                    <h3>Vendas (Mês)</h3>
                    <p><?= number_format($stats['total_vendas_mes'] ?? 0, 2, ',', '.') ?> MZN</p>
                    <a href="relatorios_admin.php" class="btn btn-sm btn-secondary">Ver Relatórios</a>
                </div>
            </div>
            
            <div class="card admin-card">
                <div class="card-icon red">
                    <i class="fas fa-exclamation-triangle"></i>
                </div>
                <div class="card-content">
                    <h3>Estoque Baixo</h3>
                    <p><?= $stats['produtos_baixo_estoque'] ?></p>
                    <a href="estoque_baixo_admin.php" class="btn btn-sm btn-secondary">Ver Lista</a>
                </div>
            </div>

            <div class="card admin-card">
                <div class="card-icon purple">
                    <i class="fas fa-percentage"></i>
                </div>
                <div class="card-content">
                    <h3>Promoções Ativas</h3>
                    <p><?= $stats['promocoes_ativas'] ?></p>
                    <a href="gerenciar_promocoes.php" class="btn btn-sm btn-secondary">Gerenciar</a>
                </div>
            </div>
        </div>

        <div class="grid-container">
            <div class="recent-activity">
                <h2><i class="fas fa-shopping-cart"></i> Últimas Vendas</h2>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Data</th>
                            <th>Valor</th>
                            <th>Vendedor</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($ultimas_vendas as $venda): ?>
                        <tr>
                            <td><?= $venda['id'] ?></td>
                            <td><?= date('d/m/Y H:i', strtotime($venda['data_venda'])) ?></td>
                            <td><?= number_format($venda['total'], 2, ',', '.') ?> MZN</td>
                            <td><?= $venda['vendedor'] ?></td>
                            <td>
                                <a href="detalhes_venda.php?id=<?= $venda['id'] ?>" class="btn btn-xs btn-primary">
                                    <i class="fas fa-eye"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <div class="recent-activity">
                <h2><i class="fas fa-user-plus"></i> Últimos Usuários</h2>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nome</th>
                            <th>Email</th>
                            <th>Cadastro</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($ultimos_usuarios as $usuario): ?>
                        <tr>
                            <td><?= $usuario['id'] ?></td>
                            <td><?= $usuario['nome'] ?></td>
                            <td><?= $usuario['email'] ?></td>
                            <td><?= date('d/m/Y', strtotime($usuario['data_cadastro'])) ?></td>
                            <td>
                                <a href="editar_usuario.php?id=<?= $usuario['id'] ?>" class="btn btn-xs btn-secondary">
                                    <i class="fas fa-edit"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <div class="admin-tools">
            <h2><i class="fas fa-tools"></i> Ferramentas Administrativas</h2>
            <div class="tools-grid">
                <a href="backup.php" class="tool-card">
                    <i class="fas fa-database"></i>
                    <span>Backup do Sistema</span>
                </a>
                <a href="configuracoes.php" class="tool-card">
                    <i class="fas fa-cog"></i>
                    <span>Configurações</span>
                </a>
                <a href="logs.php" class="tool-card">
                    <i class="fas fa-clipboard-list"></i>
                    <span>Logs do Sistema</span>
                </a>
                <a href="auditoria.php" class="tool-card">
                    <i class="fas fa-shield-alt"></i>
                    <span>Auditoria</span>
                </a>
                <a href="controle_acessos.php" class="tool-card">
                    <i class="fas fa-user-shield"></i>
                    <span>Controle de Acessos</span>
                </a>
                <a href="gerenciar_tags.php" class="tool-card">
                    <i class="fas fa-tags"></i>
                    <span>Gerenciar Tags</span>
                </a>
            </div>
        </div>

        <div class="admin-tools">
            <h2><i class="fas fa-chart-bar"></i> Desempenho Mensal</h2>
            <div class="performance-chart">
                <div class="chart-bar" style="height: <?= ($stats['total_vendas_mes']/$max_vendas)*100 ?>%">
                    <span><?= number_format($stats['total_vendas_mes'] ?? 0, 2, ',', '.') ?> MZN</span>
                </div>
            </div>
        </div>
    </div>
    
    <?php include 'includes/footer.php'; ?>
</body>
</html>