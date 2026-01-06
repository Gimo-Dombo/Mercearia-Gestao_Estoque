<?php
// mesas.php
require __DIR__ . '../../Conexao-e-Acesso-Seguranca/conexao.php';
require_once './../patrao/funcoes.php';

// Verificar autenticação
/* if (!isset($_SESSION['usuario_id']) || $_SESSION['cargo'] != 'patrao') {
    header('Location: ./../../../../login.html');
    exit();
} */
session_start();

// Função para buscar mesas do banco de dados
function fetchTablesLocal($mysqli) {
    $query = "SELECT m.*, 
              CASE 
                WHEN m.status = 'ocupada' THEN c.nome 
                WHEN m.status = 'reservada' THEN cl.nome 
                ELSE NULL 
              END AS cliente_nome
              FROM mesas m
              LEFT JOIN clientes c ON m.cliente_id = c.id AND m.status = 'ocupada'
              LEFT JOIN clientes cl ON m.cliente_reserva_id = cl.id AND m.status = 'reservada'
              ORDER BY m.numero";
    $result = $mysqli->query($query);
    $mesas = [];
    while ($row = $result->fetch_assoc()) {
        $mesas[] = $row;
    }
    return $mesas;
}

// Buscar estatísticas de mesas
function getEstatisticasMesas($mysqli) {
    $stats = [
        'mesas_total' => 0,
        'mesas_ocupadas' => 0,
        'mesas_reservadas' => 0,
        'mesas_livres' => 0
    ];
    $query = "SELECT 
              COUNT(*) as total,
              SUM(CASE WHEN status = 'ocupada' THEN 1 ELSE 0 END) as ocupadas,
              SUM(CASE WHEN status = 'reservada' THEN 1 ELSE 0 END) as reservadas,
              SUM(CASE WHEN status = 'livre' THEN 1 ELSE 0 END) as livres
              FROM mesas";
    $result = $mysqli->query($query);
    if ($row = $result->fetch_assoc()) {
        $stats = [
            'mesas_total' => $row['total'],
            'mesas_ocupadas' => $row['ocupadas'],
            'mesas_reservadas' => $row['reservadas'],
            'mesas_livres' => $row['livres']
        ];
    }
    return $stats;
}

// Buscar dados
$mesas = fetchTablesLocal($mysqli);
$estatisticas = getEstatisticasMesas($mysqli);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Patrão Dashboard</title>
    <link rel="stylesheet" href="./../../css/mesas.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="./../../css/patrao3.css">
</head>
<body>
<div class="container">
    <header>
        <h1>Dashboard do Patrão</h1>
        <nav>
            <ul>
                <li><a href="dashboard.php">Dashboard</a></li>
                <li><a href="pedidos.php">Pedidos</a></li>
                <li><a href="mesas.php" class="active">Mesas</a></li>
                <li><a href="clientes.php">Clientes</a></li>
                <li><a href="relatorios.php">Relatórios</a></li>
            </ul>
        </nav>
    </header>

    <main>
        <section class="dashboard-section">
            <h2>Bem-vindo, Patrão <?= htmlspecialchars(isset($_SESSION['nome']) ? $_SESSION['nome'] : 'Usuário') ?></h2>
            <p>Gerencie suas mesas e clientes de forma eficiente.</p>
        </section>
        <section class="dashboard-section">
            <h2>Estatísticas Rápidas</h2>
            <div class="stats-grid">
                <div class="stat-item">
                    <h3><?= $estatisticas['mesas_total'] ?></h3>
                    <p>Total de Mesas</p>
                </div>
                <div class="stat-item">
                    <h3><?= $estatisticas['mesas_ocupadas'] ?></h3>
                    <p>Mesas Ocupadas</p>
                </div>
                <div class="stat-item">
                    <h3><?= $estatisticas['mesas_reservadas'] ?></h3>
                    <p>Mesas Reservadas</p>
                </div>
                <div class="stat-item">
                    <h3><?= $estatisticas['mesas_livres'] ?></h3>
                    <p>Mesas Livres</p>
                </div>
            </div>
        </section>

        <!-- Status das Mesas -->
        <section class="card tables-card">
            <div class="card-header">
                <h3><i class="fas fa-chair"></i> Status das Mesas</h3>
                <div class="header-badges">
                    <span class="badge bg-danger"><?= $estatisticas['mesas_ocupadas'] ?> ocupadas</span>
                    <span class="badge bg-warning"><?= $estatisticas['mesas_reservadas'] ?> reservadas</span>
                    <span class="badge bg-success"><?= $estatisticas['mesas_livres'] ?> livres</span>
                </div>
            </div>
            <div class="card-body">
                <div class="tables-controls">
                    <div class="search-box">
                        <input type="text" id="tableSearch" placeholder="Buscar mesa...">
                        <i class="fas fa-search"></i>
                    </div>
                    <button class="btn-sm" id="addTableBtn">
                        <i class="fas fa-plus"></i> Adicionar Mesa
                    </button>
                </div>
                <div class="tables-grid">
                    <?php foreach ($mesas as $mesa): ?>
                        <div class="table-item status-<?= $mesa['status'] ?>" data-id="<?= $mesa['id'] ?>">
                            <div class="table-number">Mesa <?= $mesa['numero'] ?></div>
                            <div class="table-info">
                                <span class="table-status"><?= ucfirst($mesa['status']) ?></span>
                                <?php if ($mesa['status'] == 'ocupada'): ?>
                                    <span class="table-time"><?= date('H:i', strtotime($mesa['hora_ocupacao'])) ?></span>
                                    <span class="table-client"><?= htmlspecialchars($mesa['cliente_nome'] ?? '') ?></span>
                                <?php elseif ($mesa['status'] == 'reservada'): ?>
                                    <span class="table-time"><?= date('H:i', strtotime($mesa['hora_reserva'])) ?></span>
                                    <span class="table-client"><?= htmlspecialchars($mesa['cliente_nome'] ?? '') ?></span>
                                <?php endif; ?>
                                <span class="table-capacity"><?= $mesa['capacidade'] ?> pessoas</span>
                            </div>
                            <div class="table-actions">
                                <?php if ($mesa['status'] == 'ocupada'): ?>
                                    <button class="btn-icon btn-free-table" data-table="<?= $mesa['id'] ?>" title="Liberar mesa">
                                        <i class="fas fa-check"></i>
                                    </button>
                                    <button class="btn-icon btn-table-details" data-table="<?= $mesa['id'] ?>" title="Ver detalhes">
                                        <i class="fas fa-info-circle"></i>
                                    </button>
                                <?php elseif ($mesa['status'] == 'reservada'): ?>
                                    <button class="btn-icon btn-confirm-reservation" data-table="<?= $mesa['id'] ?>" title="Confirmar reserva">
                                        <i class="fas fa-user-check"></i>
                                    </button>
                                    <button class="btn-icon btn-cancel-reservation" data-table="<?= $mesa['id'] ?>" title="Cancelar reserva">
                                        <i class="fas fa-times"></i>
                                    </button>
                                <?php else: ?>
                                    <button class="btn-icon btn-occupy-table" data-table="<?= $mesa['id'] ?>" title="Ocupar mesa">
                                        <i class="fas fa-user-plus"></i>
                                    </button>
                                    <button class="btn-icon btn-reserve-table" data-table="<?= $mesa['id'] ?>" title="Reservar mesa">
                                        <i class="fas fa-calendar-plus"></i>
                                    </button>
                                <?php endif; ?>
                                <button class="btn-icon btn-edit-table" data-table="<?= $mesa['id'] ?>" title="Editar mesa">
                                    <i class="fas fa-edit"></i>
                                </button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="card-footer">
                <a href="mesas_gerenciamento.php" class="btn-link">Gerenciamento Completo</a>
            </div>
        </section>
    </main>

    <footer>
        <p>&copy; 2023 Sistema de Restaurante. Todos os direitos reservados.</p>
        <nav>
            <ul>
                <li><a href="sobre.php">Sobre</a></li>
                <li><a href="contato.php">Contato</a></li>
                <li><a href="politica.php">Política de Privacidade</a></li>
            </ul>
        </nav>
    </footer>
</div>

<!-- Modais -->
<?php include 'modais/mesa_modais.php'; ?>

<!-- JavaScript -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/js/all.min.js"></script>
<script src="./../js/mesas.js"></script>
</body>
</html>
