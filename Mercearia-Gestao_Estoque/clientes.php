<?php
session_start();
include 'db.php';

if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit();
}

// Configuração de timezone
date_default_timezone_set('Africa/Maputo');

// Filtros e busca
$search = $_GET['search'] ?? '';
$status = $_GET['status'] ?? '';
$data_inicio = $_GET['data_inicio'] ?? '';
$data_fim = $_GET['data_fim'] ?? '';

// Construir query com filtros
$where_conditions = ["c.ativo = TRUE"];
$params = [];
$param_types = "";

if ($search) {
    $where_conditions[] = "(c.nome LIKE ? OR c.email LIKE ? OR c.telefone LIKE ? OR c.cpf_cnpj LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $param_types .= "ssss";
}

if ($status) {
    $where_conditions[] = "c.status = ?";
    $params[] = $status;
    $param_types .= "s";
}

if ($data_inicio && $data_fim) {
    $where_conditions[] = "DATE(c.data_cadastro) BETWEEN ? AND ?";
    $params[] = $data_inicio;
    $params[] = $data_fim;
    $param_types .= "ss";
}

$where_clause = implode(" AND ", $where_conditions);

// Buscar clientes
$query = "SELECT c.*, 
                 COUNT(v.id) as total_vendas,
                 SUM(v.total) as total_gasto,
                 MAX(v.data_venda) as ultima_compra,
                 AVG(v.total) as ticket_medio,
                 DATEDIFF(NOW(), MAX(v.data_venda)) as dias_sem_comprar,
                 CASE 
                    WHEN COUNT(v.id) = 0 THEN 'novo'
                    WHEN DATEDIFF(NOW(), MAX(v.data_venda)) > 90 THEN 'inativo'
                    WHEN DATEDIFF(NOW(), MAX(v.data_venda)) > 30 THEN 'ocioso'
                    ELSE 'ativo'
                 END as status_cliente
          FROM clientes c
          LEFT JOIN vendas v ON c.id = v.cliente_id
          WHERE $where_clause
          GROUP BY c.id
          ORDER BY c.nome";

$stmt = $mysqli->prepare($query);
if ($params) {
    $stmt->bind_param($param_types, ...$params);
}
$stmt->execute();
$clientes = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Estatísticas dos clientes
$query = "SELECT 
            COUNT(*) as total_clientes,
            COUNT(CASE WHEN c.data_cadastro >= DATE_SUB(NOW(), INTERVAL 30 DAY) THEN 1 END) as novos_clientes,
            COUNT(DISTINCT v.cliente_id) as clientes_ativos,
            AVG(v.total) as ticket_medio_geral,
            SUM(v.total) as faturamento_total,
            COUNT(CASE WHEN v.data_venda >= DATE_SUB(NOW(), INTERVAL 30 DAY) THEN 1 END) as compras_30_dias
          FROM clientes c
          LEFT JOIN vendas v ON c.id = v.cliente_id
          WHERE c.ativo = TRUE";

$estatisticas = $mysqli->query($query)->fetch_assoc();

// Clientes mais valiosos (top 5 por faturamento)
$query = "SELECT 
            c.nome,
            c.email,
            c.telefone,
            COUNT(v.id) as total_compras,
            SUM(v.total) as total_gasto,
            MAX(v.data_venda) as ultima_compra
          FROM clientes c
          JOIN vendas v ON c.id = v.cliente_id
          WHERE c.ativo = TRUE
          GROUP BY c.id, c.nome, c.email, c.telefone
          ORDER BY total_gasto DESC
          LIMIT 5";

$clientes_top = $mysqli->query($query)->fetch_all(MYSQLI_ASSOC);

// Aniversariantes do mês
$query = "SELECT 
            nome,
            telefone,
            email,
            DATE_FORMAT(data_nascimento, '%d/%m') as aniversario,
            TIMESTAMPDIFF(YEAR, data_nascimento, CURDATE()) as idade
          FROM clientes 
          WHERE MONTH(data_nascimento) = MONTH(NOW()) 
          AND ativo = TRUE
          ORDER BY DAY(data_nascimento)";

$aniversariantes = $mysqli->query($query)->fetch_all(MYSQLI_ASSOC);

// Evolução de cadastros (últimos 6 meses)
$query = "SELECT 
            DATE_FORMAT(data_cadastro, '%Y-%m') as mes,
            COUNT(*) as novos_clientes
          FROM clientes 
          WHERE data_cadastro >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
          AND ativo = TRUE
          GROUP BY DATE_FORMAT(data_cadastro, '%Y-%m')
          ORDER BY mes";

$evolucao_cadastros = $mysqli->query($query)->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestão de Clientes - Sistema de Caixa</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="stylesheet" href="css/clientes.css">
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="page-header">
            <div class="header-content">
                <h1><i class="fas fa-users"></i> Gestão de Clientes</h1>
                <p class="page-subtitle">Gerencie o relacionamento com seus clientes</p>
            </div>
            <div class="header-actions">
                <button class="btn btn-outline" onclick="toggleAdvancedFilters()">
                    <i class="fas fa-filter"></i> Filtros
                </button>
                <a href="cadastrar_cliente.php" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Novo Cliente
                </a>
                <button class="btn btn-success" onclick="exportarClientes()">
                    <i class="fas fa-file-export"></i> Exportar
                </button>
                <button class="btn btn-info" onclick="showCampaignModal()">
                    <i class="fas fa-bullhorn"></i> Campanha
                </button>
            </div>
        </div>

        <!-- Filtros Avançados -->
        <div class="filters-panel" id="filtersPanel">
            <form method="GET" class="advanced-filters">
                <div class="filter-grid">
                    <div class="filter-group">
                        <label>Pesquisar</label>
                        <input type="text" name="search" class="form-control" 
                               value="<?= htmlspecialchars($search) ?>" 
                               placeholder="Nome, email, telefone ou CPF/CNPJ...">
                    </div>

                    <div class="filter-group">
                        <label>Status</label>
                        <select name="status" class="form-control">
                            <option value="">Todos os status</option>
                            <option value="ativo" <?= $status == 'ativo' ? 'selected' : '' ?>>Ativos</option>
                            <option value="ocioso" <?= $status == 'ocioso' ? 'selected' : '' ?>>Ociosos</option>
                            <option value="inativo" <?= $status == 'inativo' ? 'selected' : '' ?>>Inativos</option>
                            <option value="novo" <?= $status == 'novo' ? 'selected' : '' ?>>Novos</option>
                        </select>
                    </div>

                    <div class="filter-group">
                        <label>Data Início Cadastro</label>
                        <input type="date" name="data_inicio" class="form-control" value="<?= $data_inicio ?>">
                    </div>

                    <div class="filter-group">
                        <label>Data Fim Cadastro</label>
                        <input type="date" name="data_fim" class="form-control" value="<?= $data_fim ?>">
                    </div>

                    <div class="filter-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-search"></i> Aplicar Filtros
                        </button>
                        <a href="clientes.php" class="btn btn-secondary">
                            <i class="fas fa-undo"></i> Limpar
                        </a>
                    </div>
                </div>
            </form>
        </div>

        <!-- Métricas Principais -->
        <div class="metrics-grid">
            <div class="metric-card primary">
                <div class="metric-icon">
                    <i class="fas fa-users"></i>
                </div>
                <div class="metric-content">
                    <div class="metric-value"><?= $estatisticas['total_clientes'] ?></div>
                    <div class="metric-label">Total de Clientes</div>
                    <div class="metric-trend">
                        <i class="fas fa-user-plus"></i>
                        <?= $estatisticas['novos_clientes'] ?> novos (30 dias)
                    </div>
                </div>
            </div>

            <div class="metric-card success">
                <div class="metric-icon">
                    <i class="fas fa-shopping-cart"></i>
                </div>
                <div class="metric-content">
                    <div class="metric-value"><?= $estatisticas['clientes_ativos'] ?></div>
                    <div class="metric-label">Clientes Ativos</div>
                    <div class="metric-trend">
                        <i class="fas fa-chart-line"></i>
                        <?= $estatisticas['compras_30_dias'] ?> compras (30 dias)
                    </div>
                </div>
            </div>

            <div class="metric-card warning">
                <div class="metric-icon">
                    <i class="fas fa-money-bill-wave"></i>
                </div>
                <div class="metric-content">
                    <div class="metric-value">MZN <?= number_format($estatisticas['faturamento_total'] ?? 0, 0, ',', '.') ?></div>
                    <div class="metric-label">Faturamento Total</div>
                    <div class="metric-trend">
                        <i class="fas fa-receipt"></i>
                        Ticket médio: MZN <?= number_format($estatisticas['ticket_medio_geral'] ?? 0, 2, ',', '.') ?>
                    </div>
                </div>
            </div>

            <div class="metric-card info">
                <div class="metric-icon">
                    <i class="fas fa-birthday-cake"></i>
                </div>
                <div class="metric-content">
                    <div class="metric-value"><?= count($aniversariantes) ?></div>
                    <div class="metric-label">Aniversariantes</div>
                    <div class="metric-trend">
                        <i class="fas fa-calendar"></i>
                        Aniversariantes deste mês
                    </div>
                </div>
            </div>
        </div>

        <!-- Gráficos e Análises -->
        <div class="charts-grid">
            <div class="chart-card large">
                <div class="chart-header">
                    <h3><i class="fas fa-chart-line"></i> Evolução de Cadastros</h3>
                </div>
                <div class="chart-container">
                    <canvas id="evolucaoCadastrosChart"></canvas>
                </div>
            </div>

            <div class="chart-card">
                <div class="chart-header">
                    <h3><i class="fas fa-chart-pie"></i> Distribuição por Status</h3>
                </div>
                <div class="chart-container">
                    <canvas id="statusClientesChart"></canvas>
                </div>
            </div>

            <div class="chart-card">
                <div class="chart-header">
                    <h3><i class="fas fa-trophy"></i> Top Clientes</h3>
                </div>
                <div class="chart-container">
                    <canvas id="topClientesChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Alertas e Insights -->
        <div class="alerts-grid">
            <?php 
            $clientes_inativos = array_filter($clientes, function($c) { 
                return $c['status_cliente'] == 'inativo'; 
            });
            ?>
            <?php if (count($clientes_inativos) > 0): ?>
            <div class="alert-card warning">
                <div class="alert-icon">
                    <i class="fas fa-exclamation-triangle"></i>
                </div>
                <div class="alert-content">
                    <h4>Clientes Inativos</h4>
                    <p><?= count($clientes_inativos) ?> clientes não compram há mais de 90 dias</p>
                    <button class="btn btn-sm btn-outline" onclick="filtrarInativos()">Ver Clientes</button>
                </div>
            </div>
            <?php endif; ?>

            <?php if (count($aniversariantes) > 0): ?>
            <div class="alert-card info">
                <div class="alert-icon">
                    <i class="fas fa-birthday-cake"></i>
                </div>
                <div class="alert-content">
                    <h4>Aniversariantes do Mês</h4>
                    <p><?= count($aniversariantes) ?> clientes fazem aniversário este mês</p>
                    <button class="btn btn-sm btn-outline" onclick="mostrarAniversariantes()">Ver Lista</button>
                </div>
            </div>
            <?php endif; ?>

            <div class="alert-card success">
                <div class="alert-icon">
                    <i class="fas fa-chart-line"></i>
                </div>
                <div class="alert-content">
                    <h4>Oportunidade de Vendas</h4>
                    <p>Clientes ociosos podem ser reativados com ofertas especiais</p>
                    <button class="btn btn-sm btn-outline" onclick="criarCampanhaOciosos()">Criar Campanha</button>
                </div>
            </div>

            <div class="alert-card primary">
                <div class="alert-icon">
                    <i class="fas fa-star"></i>
                </div>
                <div class="alert-content">
                    <h4>Clientes VIP</h4>
                    <p><?= count($clientes_top) ?> clientes representam grande parte do faturamento</p>
                    <button class="btn btn-sm btn-outline" onclick="mostrarClientesVIP()">Ver VIPs</button>
                </div>
            </div>
        </div>

        <!-- Lista de Clientes -->
        <div class="clients-section">
            <div class="section-header">
                <h3><i class="fas fa-list"></i> Lista de Clientes</h3>
                <span class="badge"><?= count($clientes) ?> clientes</span>
            </div>

            <div class="table-responsive">
                <table class="clients-table">
                    <thead>
                        <tr>
                            <th>Cliente</th>
                            <th>Contato</th>
                            <th>Vendas</th>
                            <th>Total Gasto</th>
                            <th>Última Compra</th>
                            <th>Ticket Médio</th>
                            <th>Status</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($clientes as $cliente): ?>
                            <tr class="status-<?= $cliente['status_cliente'] ?>">
                                <td>
                                    <div class="client-info">
                                        <div class="client-name"><?= htmlspecialchars($cliente['nome']) ?></div>
                                        <?php if ($cliente['cpf_cnpj']): ?>
                                            <div class="client-document"><?= $cliente['cpf_cnpj'] ?></div>
                                        <?php endif; ?>
                                        <?php if ($cliente['data_nascimento']): ?>
                                            <div class="client-birthday">
                                                <i class="fas fa-birthday-cake"></i>
                                                <?= date('d/m', strtotime($cliente['data_nascimento'])) ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td>
                                    <div class="contact-info">
                                        <?php if ($cliente['email']): ?>
                                            <div class="contact-email">
                                                <i class="fas fa-envelope"></i>
                                                <?= htmlspecialchars($cliente['email']) ?>
                                            </div>
                                        <?php endif; ?>
                                        <?php if ($cliente['telefone']): ?>
                                            <div class="contact-phone">
                                                <i class="fas fa-phone"></i>
                                                <?= htmlspecialchars($cliente['telefone']) ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td class="text-center">
                                    <span class="sales-count"><?= $cliente['total_vendas'] ?></span>
                                </td>
                                <td class="text-right">
                                    <span class="total-spent">MZN <?= number_format($cliente['total_gasto'] ?? 0, 2, ',', '.') ?></span>
                                </td>
                                <td class="text-center">
                                    <?php if ($cliente['ultima_compra']): ?>
                                        <span class="last-purchase">
                                            <?= date('d/m/Y', strtotime($cliente['ultima_compra'])) ?>
                                        </span>
                                        <div class="days-ago">
                                            <?= $cliente['dias_sem_comprar'] ?> dias
                                        </div>
                                    <?php else: ?>
                                        <span class="no-purchase">Nunca comprou</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-right">
                                    <?php if ($cliente['ticket_medio']): ?>
                                        <span class="ticket-average">MZN <?= number_format($cliente['ticket_medio'], 2, ',', '.') ?></span>
                                    <?php else: ?>
                                        <span class="ticket-average">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="status-badge <?= $cliente['status_cliente'] ?>">
                                        <i class="fas fa-circle"></i>
                                        <?= ucfirst($cliente['status_cliente']) ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <button class="btn-action btn-edit" 
                                                onclick="editarCliente(<?= $cliente['id'] ?>)"
                                                title="Editar Cliente">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button class="btn-action btn-history" 
                                                onclick="verHistorico(<?= $cliente['id'] ?>)"
                                                title="Histórico de Compras">
                                            <i class="fas fa-history"></i>
                                        </button>
                                        <button class="btn-action btn-message" 
                                                onclick="enviarMensagem(<?= $cliente['id'] ?>)"
                                                title="Enviar Mensagem">
                                            <i class="fas fa-envelope"></i>
                                        </button>
                                        <button class="btn-action btn-chart" 
                                                onclick="analiseCliente(<?= $cliente['id'] ?>)"
                                                title="Análise do Cliente">
                                            <i class="fas fa-chart-bar"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Painel Lateral -->
        <div class="sidebar-panels">
            <!-- Clientes Mais Valiosos -->
            <div class="sidebar-card">
                <div class="card-header">
                    <h4><i class="fas fa-crown"></i> Clientes VIP</h4>
                </div>
                <div class="card-body">
                    <div class="vip-list">
                        <?php foreach ($clientes_top as $index => $cliente): ?>
                            <div class="vip-item">
                                <div class="vip-rank">#<?= $index + 1 ?></div>
                                <div class="vip-info">
                                    <div class="vip-name"><?= htmlspecialchars($cliente['nome']) ?></div>
                                    <div class="vip-details">
                                        <span>MZN <?= number_format($cliente['total_gasto'], 0, ',', '.') ?></span>
                                        <span><?= $cliente['total_compras'] ?> compras</span>
                                    </div>
                                </div>
                                <div class="vip-actions">
                                    <button class="btn-vip" onclick="editarClienteFromVIP('<?= $cliente['nome'] ?>')">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Aniversariantes -->
            <div class="sidebar-card">
                <div class="card-header">
                    <h4><i class="fas fa-birthday-cake"></i> Aniversariantes</h4>
                </div>
                <div class="card-body">
                    <div class="birthday-list">
                        <?php if (count($aniversariantes) > 0): ?>
                            <?php foreach ($aniversariantes as $aniversariante): ?>
                                <div class="birthday-item">
                                    <div class="birthday-date"><?= $aniversariante['aniversario'] ?></div>
                                    <div class="birthday-info">
                                        <div class="birthday-name"><?= htmlspecialchars($aniversariante['nome']) ?></div>
                                        <div class="birthday-age"><?= $aniversariante['idade'] ?> anos</div>
                                    </div>
                                    <button class="btn-birthday" onclick="parabenizarCliente('<?= $aniversariante['nome'] ?>', '<?= $aniversariante['telefone'] ?>')">
                                        <i class="fas fa-gift"></i>
                                    </button>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="empty-state">
                                <i class="fas fa-birthday-cake"></i>
                                <p>Nenhum aniversariante este mês</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Ações Rápidas -->
            <div class="sidebar-card">
                <div class="card-header">
                    <h4><i class="fas fa-bolt"></i> Ações Rápidas</h4>
                </div>
                <div class="card-body">
                    <div class="quick-actions">
                        <button class="btn-quick-action" onclick="importarClientes()">
                            <i class="fas fa-file-import"></i>
                            <span>Importar Clientes</span>
                        </button>
                        <button class="btn-quick-action" onclick="exportarRelatorio()">
                            <i class="fas fa-file-export"></i>
                            <span>Exportar Relatório</span>
                        </button>
                        <button class="btn-quick-action" onclick="enviarNewsletter()">
                            <i class="fas fa-newspaper"></i>
                            <span>Newsletter</span>
                        </button>
                        <button class="btn-quick-action" onclick="limparBase()">
                            <i class="fas fa-trash"></i>
                            <span>Limpar Inativos</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal de Campanha -->
    <div id="campaignModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-bullhorn"></i> Criar Campanha de Marketing</h3>
                <button class="close-modal">&times;</button>
            </div>
            <div class="modal-body">
                <form id="campaignForm">
                    <div class="form-grid">
                        <div class="form-group">
                            <label>Nome da Campanha</label>
                            <input type="text" name="campaign_name" class="form-control" 
                                   placeholder="Ex: Promoção de Verão" required>
                        </div>
                        <div class="form-group">
                            <label>Segmento de Clientes</label>
                            <select name="segment" class="form-control" required>
                                <option value="">Selecione um segmento</option>
                                <option value="all">Todos os clientes</option>
                                <option value="inactive">Clientes inativos</option>
                                <option value="vip">Clientes VIP</option>
                                <option value="new">Novos clientes</option>
                                <option value="birthday">Aniversariantes</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Mensagem</label>
                            <textarea name="message" class="form-control" rows="4" 
                                      placeholder="Digite a mensagem da campanha..." required></textarea>
                        </div>
                        <div class="form-group">
                            <label>Canal de Envio</label>
                            <div class="channel-options">
                                <label class="checkbox-label">
                                    <input type="checkbox" name="channels[]" value="email">
                                    <span class="checkmark"></span>
                                    E-mail
                                </label>
                                <label class="checkbox-label">
                                    <input type="checkbox" name="channels[]" value="sms">
                                    <span class="checkmark"></span>
                                    SMS
                                </label>
                                <label class="checkbox-label">
                                    <input type="checkbox" name="channels[]" value="whatsapp">
                                    <span class="checkmark"></span>
                                    WhatsApp
                                </label>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="fecharModal()">Cancelar</button>
                <button type="button" class="btn btn-primary" onclick="salvarCampanha()">Criar Campanha</button>
            </div>
        </div>
    </div>

    <script src="js/clientes.js"></script>
    <script>
        // Inicializar gráficos
        document.addEventListener('DOMContentLoaded', function() {
            inicializarGraficosClientes();
        });

        function inicializarGraficosClientes() {
            // Gráfico de Evolução de Cadastros
            const ctxEvolucao = document.getElementById('evolucaoCadastrosChart').getContext('2d');
            new Chart(ctxEvolucao, {
                type: 'line',
                data: {
                    labels: <?= json_encode(array_column($evolucao_cadastros, 'mes')) ?>,
                    datasets: [{
                        label: 'Novos Clientes',
                        data: <?= json_encode(array_column($evolucao_cadastros, 'novos_clientes')) ?>,
                        borderColor: '#1a73e8',
                        backgroundColor: 'rgba(26, 115, 232, 0.1)',
                        borderWidth: 3,
                        fill: true,
                        tension: 0.4
                    }]
                },
                options: {
                    responsive: true,
                    scales: {
                        y: {
                            beginAtZero: true
                        }
                    }
                }
            });

            // Outros gráficos serão implementados no clientes.js
        }
    </script>
</body>
</html>