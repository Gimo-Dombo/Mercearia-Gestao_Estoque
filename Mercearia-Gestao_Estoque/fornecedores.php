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
$categoria = $_GET['categoria'] ?? '';

// Construir query com filtros
$where_conditions = ["f.ativo = TRUE"];
$params = [];
$param_types = "";

if ($search) {
    $where_conditions[] = "(f.nome LIKE ? OR f.email LIKE ? OR f.telefone LIKE ? OR f.cpf_cnpj LIKE ? OR f.nome_contato LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $param_types .= "sssss";
}

if ($status) {
    $where_conditions[] = "f.status = ?";
    $params[] = $status;
    $param_types .= "s";
}

if ($categoria) {
    $where_conditions[] = "f.categoria = ?";
    $params[] = $categoria;
    $param_types .= "s";
}

$where_clause = implode(" AND ", $where_conditions);

// Buscar fornecedores
$query = "SELECT f.*, 
                 COUNT(p.id) as total_produtos,
                 SUM(p.estoque_atual * p.preco_custo) as valor_estoque,
                 MAX(p.data_cadastro) as ultima_entrada,
                 DATEDIFF(NOW(), MAX(p.data_cadastro)) as dias_sem_fornecer,
                 CASE 
                    WHEN COUNT(p.id) = 0 THEN 'novo'
                    WHEN DATEDIFF(NOW(), MAX(p.data_cadastro)) > 90 THEN 'inativo'
                    WHEN DATEDIFF(NOW(), MAX(p.data_cadastro)) > 30 THEN 'ocioso'
                    ELSE 'ativo'
                 END as status_fornecedor
          FROM fornecedores f
          LEFT JOIN produtos p ON f.id = p.fornecedor_id
          WHERE $where_clause
          GROUP BY f.id
          ORDER BY f.nome";

$stmt = $mysqli->prepare($query);
if ($params) {
    $stmt->bind_param($param_types, ...$params);
}
$stmt->execute();
$fornecedores = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Estatísticas dos fornecedores
$query = "SELECT 
            COUNT(*) as total_fornecedores,
            COUNT(CASE WHEN f.data_cadastro >= DATE_SUB(NOW(), INTERVAL 30 DAY) THEN 1 END) as novos_fornecedores,
            COUNT(DISTINCT p.fornecedor_id) as fornecedores_ativos,
            COUNT(p.id) as total_produtos_fornecidos,
            SUM(p.estoque_atual * p.preco_custo) as valor_total_estoque,
            AVG(p.preco_custo) as preco_medio
          FROM fornecedores f
          LEFT JOIN produtos p ON f.id = p.fornecedor_id
          WHERE f.ativo = TRUE";

$estatisticas = $mysqli->query($query)->fetch_assoc();

// Fornecedores mais importantes (top 5 por valor em estoque)
$query = "SELECT 
            f.nome,
            f.email,
            f.telefone,
            COUNT(p.id) as total_produtos,
            SUM(p.estoque_atual * p.preco_custo) as valor_estoque,
            MAX(p.data_cadastro) as ultima_entrada
          FROM fornecedores f
          JOIN produtos p ON f.id = p.fornecedor_id
          WHERE f.ativo = TRUE
          GROUP BY f.id, f.nome, f.email, f.telefone
          ORDER BY valor_estoque DESC
          LIMIT 5";

$fornecedores_top = $mysqli->query($query)->fetch_all(MYSQLI_ASSOC);

// Categorias de fornecedores
$categorias = $mysqli->query("SELECT DISTINCT categoria FROM fornecedores WHERE categoria IS NOT NULL AND ativo = TRUE ORDER BY categoria")->fetch_all(MYSQLI_ASSOC);

// Próximos vencimentos de contratos (próximos 30 dias)
$query = "SELECT 
            nome,
            telefone,
            email,
            data_vencimento_contrato,
            DATEDIFF(data_vencimento_contrato, NOW()) as dias_para_vencer
          FROM fornecedores 
          WHERE data_vencimento_contrato BETWEEN NOW() AND DATE_ADD(NOW(), INTERVAL 30 DAY)
          AND ativo = TRUE
          ORDER BY data_vencimento_contrato";

$vencimentos_proximos = $mysqli->query($query)->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestão de Fornecedores - Sistema de Caixa</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="stylesheet" href="css/fornecedores.css">
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="page-header">
            <div class="header-content">
                <h1><i class="fas fa-truck-loading"></i> Gestão de Fornecedores</h1>
                <p class="page-subtitle">Gerencie seus parceiros de negócios</p>
            </div>
            <div class="header-actions">
                <button class="btn btn-outline" onclick="toggleAdvancedFilters()">
                    <i class="fas fa-filter"></i> Filtros
                </button>
                <a href="cadastrar_fornecedor.php" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Novo Fornecedor
                </a>
                <button class="btn btn-success" onclick="exportarFornecedores()">
                    <i class="fas fa-file-export"></i> Exportar
                </button>
                <button class="btn btn-info" onclick="showRelatorioModal()">
                    <i class="fas fa-chart-bar"></i> Relatório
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
                               placeholder="Nome, email, telefone ou CNPJ...">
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
                        <label>Categoria</label>
                        <select name="categoria" class="form-control">
                            <option value="">Todas as categorias</option>
                            <?php foreach ($categorias as $cat): ?>
                                <option value="<?= $cat['categoria'] ?>" 
                                    <?= $categoria == $cat['categoria'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($cat['categoria']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="filter-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-search"></i> Aplicar Filtros
                        </button>
                        <a href="fornecedores.php" class="btn btn-secondary">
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
                    <i class="fas fa-truck"></i>
                </div>
                <div class="metric-content">
                    <div class="metric-value"><?= $estatisticas['total_fornecedores'] ?></div>
                    <div class="metric-label">Total de Fornecedores</div>
                    <div class="metric-trend">
                        <i class="fas fa-user-plus"></i>
                        <?= $estatisticas['novos_fornecedores'] ?> novos (30 dias)
                    </div>
                </div>
            </div>

            <div class="metric-card success">
                <div class="metric-icon">
                    <i class="fas fa-boxes"></i>
                </div>
                <div class="metric-content">
                    <div class="metric-value"><?= $estatisticas['fornecedores_ativos'] ?></div>
                    <div class="metric-label">Fornecedores Ativos</div>
                    <div class="metric-trend">
                        <i class="fas fa-cube"></i>
                        <?= $estatisticas['total_produtos_fornecidos'] ?> produtos
                    </div>
                </div>
            </div>

            <div class="metric-card warning">
                <div class="metric-icon">
                    <i class="fas fa-money-bill-wave"></i>
                </div>
                <div class="metric-content">
                    <div class="metric-value">MZN <?= number_format($estatisticas['valor_total_estoque'] ?? 0, 0, ',', '.') ?></div>
                    <div class="metric-label">Valor em Estoque</div>
                    <div class="metric-trend">
                        <i class="fas fa-tag"></i>
                        Preço médio: MZN <?= number_format($estatisticas['preco_medio'] ?? 0, 2, ',', '.') ?>
                    </div>
                </div>
            </div>

            <div class="metric-card danger">
                <div class="metric-icon">
                    <i class="fas fa-calendar-times"></i>
                </div>
                <div class="metric-content">
                    <div class="metric-value"><?= count($vencimentos_proximos) ?></div>
                    <div class="metric-label">Contratos a Vencer</div>
                    <div class="metric-trend">
                        <i class="fas fa-exclamation-circle"></i>
                        Próximos 30 dias
                    </div>
                </div>
            </div>
        </div>

        <!-- Gráficos e Análises -->
        <div class="charts-grid">
            <div class="chart-card large">
                <div class="chart-header">
                    <h3><i class="fas fa-chart-bar"></i> Distribuição por Categoria</h3>
                </div>
                <div class="chart-container">
                    <canvas id="categoriasChart"></canvas>
                </div>
            </div>

            <div class="chart-card">
                <div class="chart-header">
                    <h3><i class="fas fa-chart-pie"></i> Status dos Fornecedores</h3>
                </div>
                <div class="chart-container">
                    <canvas id="statusFornecedoresChart"></canvas>
                </div>
            </div>

            <div class="chart-card">
                <div class="chart-header">
                    <h3><i class="fas fa-trophy"></i> Top Fornecedores</h3>
                </div>
                <div class="chart-container">
                    <canvas id="topFornecedoresChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Alertas e Insights -->
        <div class="alerts-grid">
            <?php 
            $fornecedores_inativos = array_filter($fornecedores, function($f) { 
                return $f['status_fornecedor'] == 'inativo'; 
            });
            ?>
            <?php if (count($fornecedores_inativos) > 0): ?>
            <div class="alert-card warning">
                <div class="alert-icon">
                    <i class="fas fa-exclamation-triangle"></i>
                </div>
                <div class="alert-content">
                    <h4>Fornecedores Inativos</h4>
                    <p><?= count($fornecedores_inativos) ?> fornecedores não fornecem há mais de 90 dias</p>
                    <button class="btn btn-sm btn-outline" onclick="filtrarInativos()">Ver Fornecedores</button>
                </div>
            </div>
            <?php endif; ?>

            <?php if (count($vencimentos_proximos) > 0): ?>
            <div class="alert-card danger">
                <div class="alert-icon">
                    <i class="fas fa-calendar-times"></i>
                </div>
                <div class="alert-content">
                    <h4>Contratos a Vencer</h4>
                    <p><?= count($vencimentos_proximos) ?> contratos vencem nos próximos 30 dias</p>
                    <button class="btn btn-sm btn-outline" onclick="mostrarVencimentos()">Ver Contratos</button>
                </div>
            </div>
            <?php endif; ?>

            <div class="alert-card info">
                <div class="alert-icon">
                    <i class="fas fa-chart-line"></i>
                </div>
                <div class="alert-content">
                    <h4>Oportunidade de Negociação</h4>
                    <p>Fornecedores ociosos podem oferecer melhores condições</p>
                    <button class="btn btn-sm btn-outline" onclick="contatarFornecedoresOciosos()">Contatar</button>
                </div>
            </div>

            <div class="alert-card success">
                <div class="alert-icon">
                    <i class="fas fa-star"></i>
                </div>
                <div class="alert-content">
                    <h4>Fornecedores Estratégicos</h4>
                    <p><?= count($fornecedores_top) ?> fornecedores representam grande parte do estoque</p>
                    <button class="btn btn-sm btn-outline" onclick="mostrarFornecedoresEstrategicos()">Ver Estratégicos</button>
                </div>
            </div>
        </div>

        <!-- Lista de Fornecedores -->
        <div class="suppliers-section">
            <div class="section-header">
                <h3><i class="fas fa-list"></i> Lista de Fornecedores</h3>
                <span class="badge"><?= count($fornecedores) ?> fornecedores</span>
            </div>

            <div class="table-responsive">
                <table class="suppliers-table">
                    <thead>
                        <tr>
                            <th>Fornecedor</th>
                            <th>Contato</th>
                            <th>Categoria</th>
                            <th>Produtos</th>
                            <th>Valor Estoque</th>
                            <th>Última Entrega</th>
                            <th>Avaliação</th>
                            <th>Status</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($fornecedores as $fornecedor): ?>
                            <tr class="status-<?= $fornecedor['status_fornecedor'] ?>">
                                <td>
                                    <div class="supplier-info">
                                        <div class="supplier-name"><?= htmlspecialchars($fornecedor['nome']) ?></div>
                                        <?php if ($fornecedor['cpf_cnpj']): ?>
                                            <div class="supplier-document"><?= $fornecedor['cpf_cnpj'] ?></div>
                                        <?php endif; ?>
                                        <?php if ($fornecedor['nome_contato']): ?>
                                            <div class="supplier-contact-person">
                                                <i class="fas fa-user"></i>
                                                <?= htmlspecialchars($fornecedor['nome_contato']) ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td>
                                    <div class="contact-info">
                                        <?php if ($fornecedor['email']): ?>
                                            <div class="contact-email">
                                                <i class="fas fa-envelope"></i>
                                                <?= htmlspecialchars($fornecedor['email']) ?>
                                            </div>
                                        <?php endif; ?>
                                        <?php if ($fornecedor['telefone']): ?>
                                            <div class="contact-phone">
                                                <i class="fas fa-phone"></i>
                                                <?= htmlspecialchars($fornecedor['telefone']) ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td>
                                    <?php if ($fornecedor['categoria']): ?>
                                        <span class="category-badge"><?= htmlspecialchars($fornecedor['categoria']) ?></span>
                                    <?php else: ?>
                                        <span class="category-badge none">Não categorizado</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <span class="products-count"><?= $fornecedor['total_produtos'] ?></span>
                                </td>
                                <td class="text-right">
                                    <span class="stock-value">MZN <?= number_format($fornecedor['valor_estoque'] ?? 0, 2, ',', '.') ?></span>
                                </td>
                                <td class="text-center">
                                    <?php if ($fornecedor['ultima_entrada']): ?>
                                        <span class="last-delivery">
                                            <?= date('d/m/Y', strtotime($fornecedor['ultima_entrada'])) ?>
                                        </span>
                                        <div class="days-ago">
                                            <?= $fornecedor['dias_sem_fornecer'] ?> dias
                                        </div>
                                    <?php else: ?>
                                        <span class="no-delivery">Nunca forneceu</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <div class="rating-stars">
                                        <?php
                                        $avaliacao = $fornecedor['avaliacao'] ?? 0;
                                        for ($i = 1; $i <= 5; $i++):
                                            $class = $i <= $avaliacao ? 'fas fa-star' : 'far fa-star';
                                        ?>
                                            <i class="<?= $class ?>"></i>
                                        <?php endfor; ?>
                                    </div>
                                    <div class="rating-value"><?= number_format($avaliacao, 1) ?></div>
                                </td>
                                <td>
                                    <span class="status-badge <?= $fornecedor['status_fornecedor'] ?>">
                                        <i class="fas fa-circle"></i>
                                        <?= ucfirst($fornecedor['status_fornecedor']) ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <button class="btn-action btn-edit" 
                                                onclick="editarFornecedor(<?= $fornecedor['id'] ?>)"
                                                title="Editar Fornecedor">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button class="btn-action btn-products" 
                                                onclick="verProdutos(<?= $fornecedor['id'] ?>)"
                                                title="Ver Produtos">
                                            <i class="fas fa-boxes"></i>
                                        </button>
                                        <button class="btn-action btn-message" 
                                                onclick="enviarMensagem(<?= $fornecedor['id'] ?>)"
                                                title="Enviar Mensagem">
                                            <i class="fas fa-envelope"></i>
                                        </button>
                                        <button class="btn-action btn-chart" 
                                                onclick="analiseFornecedor(<?= $fornecedor['id'] ?>)"
                                                title="Análise do Fornecedor">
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
            <!-- Fornecedores Mais Importantes -->
            <div class="sidebar-card">
                <div class="card-header">
                    <h4><i class="fas fa-crown"></i> Fornecedores Estratégicos</h4>
                </div>
                <div class="card-body">
                    <div class="strategic-list">
                        <?php foreach ($fornecedores_top as $index => $fornecedor): ?>
                            <div class="strategic-item">
                                <div class="strategic-rank">#<?= $index + 1 ?></div>
                                <div class="strategic-info">
                                    <div class="strategic-name"><?= htmlspecialchars($fornecedor['nome']) ?></div>
                                    <div class="strategic-details">
                                        <span>MZN <?= number_format($fornecedor['valor_estoque'], 0, ',', '.') ?></span>
                                        <span><?= $fornecedor['total_produtos'] ?> produtos</span>
                                    </div>
                                </div>
                                <div class="strategic-actions">
                                    <button class="btn-strategic" onclick="editarFornecedorFromStrategic('<?= $fornecedor['nome'] ?>')">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Contratos a Vencer -->
            <div class="sidebar-card">
                <div class="card-header">
                    <h4><i class="fas fa-calendar-times"></i> Contratos a Vencer</h4>
                </div>
                <div class="card-body">
                    <div class="contracts-list">
                        <?php if (count($vencimentos_proximos) > 0): ?>
                            <?php foreach ($vencimentos_proximos as $contrato): ?>
                                <div class="contract-item">
                                    <div class="contract-date">
                                        <?= date('d/m', strtotime($contrato['data_vencimento_contrato'])) ?>
                                    </div>
                                    <div class="contract-info">
                                        <div class="contract-name"><?= htmlspecialchars($contrato['nome']) ?></div>
                                        <div class="contract-days">
                                            <?= $contrato['dias_para_vencer'] ?> dias
                                        </div>
                                    </div>
                                    <button class="btn-contract" onclick="renovarContrato('<?= $contrato['nome'] ?>', '<?= $contrato['telefone'] ?>')">
                                        <i class="fas fa-sync-alt"></i>
                                    </button>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="empty-state">
                                <i class="fas fa-calendar-check"></i>
                                <p>Nenhum contrato a vencer</p>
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
                        <button class="btn-quick-action" onclick="importarFornecedores()">
                            <i class="fas fa-file-import"></i>
                            <span>Importar Fornecedores</span>
                        </button>
                        <button class="btn-quick-action" onclick="exportarRelatorio()">
                            <i class="fas fa-file-export"></i>
                            <span>Exportar Relatório</span>
                        </button>
                        <button class="btn-quick-action" onclick="enviarLembretePagamento()">
                            <i class="fas fa-bell"></i>
                            <span>Lembretes</span>
                        </button>
                        <button class="btn-quick-action" onclick="avaliarFornecedores()">
                            <i class="fas fa-star"></i>
                            <span>Avaliar</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal de Relatório -->
    <div id="relatorioModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-chart-bar"></i> Relatório de Fornecedores</h3>
                <button class="close-modal">&times;</button>
            </div>
            <div class="modal-body">
                <div class="report-options">
                    <div class="option-group">
                        <label>Período</label>
                        <select class="form-control">
                            <option value="30">Últimos 30 dias</option>
                            <option value="90">Últimos 90 dias</option>
                            <option value="365">Últimos 12 meses</option>
                            <option value="custom">Personalizado</option>
                        </select>
                    </div>
                    <div class="option-group">
                        <label>Tipo de Relatório</label>
                        <select class="form-control">
                            <option value="completo">Relatório Completo</option>
                            <option value="estratégicos">Fornecedores Estratégicos</option>
                            <option value="inativos">Fornecedores Inativos</option>
                            <option value="contratos">Contratos e Renovações</option>
                        </select>
                    </div>
                    <div class="option-group">
                        <label>Formato</label>
                        <div class="format-options">
                            <label class="radio-label">
                                <input type="radio" name="format" value="pdf" checked>
                                <span class="radiomark"></span>
                                PDF
                            </label>
                            <label class="radio-label">
                                <input type="radio" name="format" value="excel">
                                <span class="radiomark"></span>
                                Excel
                            </label>
                            <label class="radio-label">
                                <input type="radio" name="format" value="csv">
                                <span class="radiomark"></span>
                                CSV
                            </label>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="fecharModal()">Cancelar</button>
                <button type="button" class="btn btn-primary" onclick="gerarRelatorio()">Gerar Relatório</button>
            </div>
        </div>
    </div>

    <script src="js/fornecedores.js"></script>
    <script>
        // Inicializar gráficos
        document.addEventListener('DOMContentLoaded', function() {
            inicializarGraficosFornecedores();
        });

        function inicializarGraficosFornecedores() {
            // Gráfico será implementado no fornecedores.js
        }
    </script>
</body>
</html>