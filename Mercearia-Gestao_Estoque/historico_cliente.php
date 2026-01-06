<?php
session_start();
include 'db.php';

if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit();
}

$cliente_id = $_GET['id'] ?? null;

if (!$cliente_id) {
    header("Location: clientes.php");
    exit();
}

// Buscar dados do cliente
$query = "SELECT * FROM clientes WHERE id = ? AND ativo = TRUE";
$stmt = $mysqli->prepare($query);
$stmt->bind_param("i", $cliente_id);
$stmt->execute();
$result = $stmt->get_result();
$cliente = $result->fetch_assoc();

if (!$cliente) {
    $_SESSION['erro'] = "Cliente não encontrado.";
    header("Location: clientes.php");
    exit();
}

// Buscar histórico de compras
$query = "SELECT 
            v.*,
            u.nome as vendedor,
            COUNT(vd.id) as total_itens,
            SUM(vd.quantidade * vd.preco_unitario) as valor_total
          FROM vendas v
          LEFT JOIN usuarios u ON v.usuario_id = u.id
          LEFT JOIN venda_detalhes vd ON v.id = vd.venda_id
          WHERE v.cliente_id = ?
          GROUP BY v.id
          ORDER BY v.data_venda DESC
          LIMIT 50";

$stmt = $mysqli->prepare($query);
$stmt->bind_param("i", $cliente_id);
$stmt->execute();
$compras = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Calcular estatísticas
$query = "SELECT 
            COUNT(*) as total_compras,
            SUM(total) as valor_total_compras,
            AVG(total) as valor_medio_compra,
            MIN(data_venda) as primeira_compra,
            MAX(data_venda) as ultima_compra
          FROM vendas 
          WHERE cliente_id = ? AND status = 'concluida'";

$stmt = $mysqli->prepare($query);
$stmt->bind_param("i", $cliente_id);
$stmt->execute();
$estatisticas = $stmt->get_result()->fetch_assoc();

// Buscar produtos mais comprados
$query = "SELECT 
            p.nome,
            p.codigo_barras,
            SUM(vd.quantidade) as total_quantidade,
            SUM(vd.quantidade * vd.preco_unitario) as total_valor
          FROM venda_detalhes vd
          JOIN produtos p ON vd.produto_id = p.id
          JOIN vendas v ON vd.venda_id = v.id
          WHERE v.cliente_id = ?
          GROUP BY p.id
          ORDER BY total_quantidade DESC
          LIMIT 10";

$stmt = $mysqli->prepare($query);
$stmt->bind_param("i", $cliente_id);
$stmt->execute();
$produtos_frequentes = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Histórico do Cliente - Sistema de Caixa</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="css/cadastrar_cliente.css">
    <style>
        .metrics-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .metric-card {
            background: white;
            padding: 1.5rem;
            border-radius: var(--border-radius-lg);
            box-shadow: var(--shadow-md);
            text-align: center;
        }

        .metric-value {
            font-size: 2rem;
            font-weight: 700;
            color: var(--primary-color);
            margin-bottom: 0.5rem;
        }

        .metric-label {
            color: var(--text-secondary);
            font-size: 0.9rem;
        }

        .table-container {
            background: white;
            border-radius: var(--border-radius-lg);
            box-shadow: var(--shadow-md);
            overflow: hidden;
        }

        .table-header {
            padding: 1.5rem;
            border-bottom: 1px solid var(--border-light);
            background: var(--bg-secondary);
        }

        .table-body {
            overflow-x: auto;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
        }

        .data-table th {
            background: var(--bg-secondary);
            padding: 1rem;
            text-align: left;
            font-weight: 600;
            color: var(--text-secondary);
            font-size: 0.9rem;
            border-bottom: 1px solid var(--border-light);
        }

        .data-table td {
            padding: 1rem;
            border-bottom: 1px solid var(--border-light);
            font-size: 0.9rem;
        }

        .data-table tr:hover {
            background: var(--bg-tertiary);
        }

        .badge {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .badge-success {
            background: var(--success-color);
            color: white;
        }

        .badge-warning {
            background: var(--warning-color);
            color: white;
        }

        .badge-danger {
            background: var(--danger-color);
            color: white;
        }

        .product-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1rem;
        }

        .product-card {
            background: var(--bg-secondary);
            padding: 1rem;
            border-radius: var(--border-radius);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .product-info h5 {
            margin: 0 0 0.25rem 0;
            color: var(--text-primary);
        }

        .product-stats {
            text-align: right;
        }

        .product-quantity {
            font-weight: 700;
            color: var(--primary-color);
        }

        .product-value {
            color: var(--text-secondary);
            font-size: 0.8rem;
        }

        .empty-state {
            text-align: center;
            padding: 3rem;
            color: var(--text-light);
        }

        .empty-state i {
            font-size: 3rem;
            margin-bottom: 1rem;
            color: var(--border-light);
        }

        .tabs {
            display: flex;
            border-bottom: 1px solid var(--border-light);
            margin-bottom: 2rem;
        }

        .tab {
            padding: 1rem 2rem;
            background: none;
            border: none;
            cursor: pointer;
            font-weight: 600;
            color: var(--text-secondary);
            border-bottom: 3px solid transparent;
            transition: all 0.3s ease;
        }

        .tab.active {
            color: var(--primary-color);
            border-bottom-color: var(--primary-color);
        }

        .tab-content {
            display: none;
        }

        .tab-content.active {
            display: block;
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="page-header">
            <div class="header-content">
                <h1><i class="fas fa-history"></i> Histórico do Cliente</h1>
                <p class="page-subtitle">Histórico completo de compras e atividades de <?= htmlspecialchars($cliente['nome']) ?></p>
            </div>
            <div class="header-actions">
                <a href="clientes.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Voltar aos Clientes
                </a>
                <a href="editar_cliente.php?id=<?= $cliente_id ?>" class="btn btn-outline">
                    <i class="fas fa-edit"></i> Editar Cliente
                </a>
                <a href="analise_cliente.php?id=<?= $cliente_id ?>" class="btn btn-outline">
                    <i class="fas fa-chart-line"></i> Análise
                </a>
            </div>
        </div>

        <!-- Métricas -->
        <div class="metrics-grid">
            <div class="metric-card">
                <div class="metric-value"><?= $estatisticas['total_compras'] ?? 0 ?></div>
                <div class="metric-label">Total de Compras</div>
            </div>
            <div class="metric-card">
                <div class="metric-value">MZN <?= number_format($estatisticas['valor_total_compras'] ?? 0, 2, ',', '.') ?></div>
                <div class="metric-label">Valor Total Gasto</div>
            </div>
            <div class="metric-card">
                <div class="metric-value">MZN <?= number_format($estatisticas['valor_medio_compra'] ?? 0, 2, ',', '.') ?></div>
                <div class="metric-label">Ticket Médio</div>
            </div>
            <div class="metric-card">
                <div class="metric-value">
                    <?= $estatisticas['ultima_compra'] ? date('d/m/Y', strtotime($estatisticas['ultima_compra'])) : '-' ?>
                </div>
                <div class="metric-label">Última Compra</div>
            </div>
        </div>

        <!-- Tabs -->
        <div class="tabs">
            <button class="tab active" onclick="openTab(event, 'compras')">
                <i class="fas fa-shopping-cart"></i> Histórico de Compras
            </button>
            <button class="tab" onclick="openTab(event, 'produtos')">
                <i class="fas fa-boxes"></i> Produtos Frequentes
            </button>
            <button class="tab" onclick="openTab(event, 'comportamento')">
                <i class="fas fa-chart-bar"></i> Comportamento
            </button>
        </div>

        <!-- Tab: Histórico de Compras -->
        <div id="compras" class="tab-content active">
            <div class="table-container">
                <div class="table-header">
                    <h3><i class="fas fa-receipt"></i> Últimas Compras</h3>
                </div>
                <div class="table-body">
                    <?php if (empty($compras)): ?>
                        <div class="empty-state">
                            <i class="fas fa-shopping-cart"></i>
                            <h3>Nenhuma compra encontrada</h3>
                            <p>Este cliente ainda não realizou nenhuma compra no sistema.</p>
                        </div>
                    <?php else: ?>
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Data</th>
                                    <th>Nº Venda</th>
                                    <th>Itens</th>
                                    <th>Valor Total</th>
                                    <th>Vendedor</th>
                                    <th>Status</th>
                                    <th>Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($compras as $compra): ?>
                                <tr>
                                    <td><?= date('d/m/Y H:i', strtotime($compra['data_venda'])) ?></td>
                                    <td>#<?= str_pad($compra['id'], 6, '0', STR_PAD_LEFT) ?></td>
                                    <td><?= $compra['total_itens'] ?> itens</td>
                                    <td>MZN <?= number_format($compra['valor_total'] ?? 0.00, 2, ',', '.') ?></td>
                                    <td><?= htmlspecialchars($compra['vendedor'] ?? '') ?></td>
                                    <td>
                                        <span class="badge badge-<?= 
                                            $compra['status'] == 'concluida' ? 'success' : 
                                            ($compra['status'] == 'pendente' ? 'warning' : 'danger')
                                        ?>">
                                            <?= ucfirst($compra['status']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="detalhes_venda.php?id=<?= $compra['id'] ?>" class="btn btn-outline" style="padding: 0.25rem 0.5rem; font-size: 0.8rem;">
                                            <i class="fas fa-eye"></i> Ver
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Tab: Produtos Frequentes -->
        <div id="produtos" class="tab-content">
            <div class="table-container">
                <div class="table-header">
                    <h3><i class="fas fa-star"></i> Produtos Mais Comprados</h3>
                </div>
                <div class="table-body">
                    <?php if (empty($produtos_frequentes)): ?>
                        <div class="empty-state">
                            <i class="fas fa-box-open"></i>
                            <h3>Nenhum produto comprado</h3>
                            <p>Este cliente ainda não comprou nenhum produto.</p>
                        </div>
                    <?php else: ?>
                        <div class="product-grid" style="padding: 1.5rem;">
                            <?php foreach ($produtos_frequentes as $produto): ?>
                            <div class="product-card">
                                <div class="product-info">
                                    <h5><?= htmlspecialchars($produto['nome']) ?></h5>
                                    <small><?= $produto['codigo_barras'] ?></small>
                                </div>
                                <div class="product-stats">
                                    <div class="product-quantity"><?= $produto['total_quantidade'] ?> un</div>
                                    <div class="product-value">MZN <?= number_format($produto['total_valor'], 2, ',', '.') ?></div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Tab: Comportamento -->
        <div id="comportamento" class="tab-content">
            <div class="content-grid">
                <div class="form-section">
                    <div class="form-grid">
                        <!-- Padrão de Compra -->
                        <div class="form-card">
                            <div class="card-header">
                                <h3><i class="fas fa-shopping-basket"></i> Padrão de Compra</h3>
                            </div>
                            <div class="card-body">
                                <div class="analysis-item">
                                    <div class="analysis-label">Frequência de Compra</div>
                                    <div class="analysis-value">
                                        <?php
                                        if ($estatisticas['total_compras'] > 0 && $estatisticas['primeira_compra']) {
                                            $dias = (strtotime($estatisticas['ultima_compra']) - strtotime($estatisticas['primeira_compra'])) / (60 * 60 * 24);
                                            $frequencia = $dias > 0 ? $estatisticas['total_compras'] / max(1, $dias) * 30 : 0;
                                            
                                            if ($frequencia > 4) echo 'Muito Frequente';
                                            elseif ($frequencia > 2) echo 'Frequente';
                                            elseif ($frequencia > 0.5) echo 'Moderado';
                                            else echo 'Ocasional';
                                        } else {
                                            echo 'Não definido';
                                        }
                                        ?>
                                    </div>
                                </div>
                                <div class="analysis-item">
                                    <div class="analysis-label">Ticket Médio</div>
                                    <div class="analysis-value">MZN <?= number_format($estatisticas['valor_medio_compra'] ?? 0, 2, ',', '.') ?></div>
                                </div>
                                <div class="analysis-item">
                                    <div class="analysis-label">Valor Total Gasto</div>
                                    <div class="analysis-value">MZN <?= number_format($estatisticas['valor_total_compras'] ?? 0, 2, ',', '.') ?></div>
                                </div>
                            </div>
                        </div>

                        <!-- Preferências -->
                        <div class="form-card">
                            <div class="card-header">
                                <h3><i class="fas fa-heart"></i> Preferências</h3>
                            </div>
                            <div class="card-body">
                                <div class="analysis-item">
                                    <div class="analysis-label">Categoria Preferida</div>
                                    <div class="analysis-value">-</div>
                                </div>
                                <div class="analysis-item">
                                    <div class="analysis-label">Horário de Compra</div>
                                    <div class="analysis-value">-</div>
                                </div>
                                <div class="analysis-item">
                                    <div class="analysis-label">Dia da Semana</div>
                                    <div class="analysis-value">-</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="sidebar-section">
                    <!-- Resumo do Cliente -->
                    <div class="preview-card">
                        <div class="preview-header">
                            <h4><i class="fas fa-user"></i> Resumo do Cliente</h4>
                        </div>
                        <div class="preview-body">
                            <div class="client-preview">
                                <div class="preview-avatar">
                                    <i class="fas fa-user"></i>
                                </div>
                                <div class="preview-info">
                                    <h5><?= htmlspecialchars($cliente['nome']) ?></h5>
                                    <div class="preview-document">
                                        <?= $cliente['tipo'] == 'juridica' ? 'CNPJ' : 'CPF' ?>: <?= $cliente['cpf_cnpj'] ?: '-' ?>
                                    </div>
                                    <div class="preview-contact">
                                        <div class="contact-item">
                                            <i class="fas fa-envelope"></i>
                                            <span><?= $cliente['email'] ?: 'E-mail não informado' ?></span>
                                        </div>
                                        <div class="contact-item">
                                            <i class="fas fa-phone"></i>
                                            <span><?= $cliente['celular'] ?: $cliente['telefone'] ?: 'Telefone não informado' ?></span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Insights -->
                    <div class="tips-card">
                        <div class="tips-header">
                            <h4><i class="fas fa-lightbulb"></i> Insights</h4>
                        </div>
                        <div class="tips-body">
                            <?php if ($estatisticas['total_compras'] == 0): ?>
                            <div class="tip-item">
                                <i class="fas fa-info-circle"></i>
                                <span>Cliente ainda não realizou compras. Considere enviar uma oferta de boas-vindas.</span>
                            </div>
                            <?php else: ?>
                                <?php if ((strtotime($estatisticas['ultima_compra']) - strtotime($estatisticas['primeira_compra'])) / (60 * 60 * 24) > 90): ?>
                                <div class="tip-item">
                                    <i class="fas fa-clock"></i>
                                    <span>Cliente inativo há mais de 3 meses. Considere reengajamento.</span>
                                </div>
                                <?php endif; ?>
                                
                                <?php if ($estatisticas['valor_medio_compra'] > 1000): ?>
                                <div class="tip-item">
                                    <i class="fas fa-crown"></i>
                                    <span>Cliente de alto valor. Merece atenção especial.</span>
                                </div>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function openTab(evt, tabName) {
            // Esconder todos os conteúdos das tabs
            const tabcontents = document.getElementsByClassName("tab-content");
            for (let i = 0; i < tabcontents.length; i++) {
                tabcontents[i].classList.remove("active");
            }

            // Remover classe active de todas as tabs
            const tabs = document.getElementsByClassName("tab");
            for (let i = 0; i < tabs.length; i++) {
                tabs[i].classList.remove("active");
            }

            // Mostrar a tab atual e adicionar classe active
            document.getElementById(tabName).classList.add("active");
            evt.currentTarget.classList.add("active");
        }

        // Carregar gráficos quando a tab de comportamento for aberta
        document.addEventListener('DOMContentLoaded', function() {
            const comportamentoTab = document.querySelector('[onclick="openTab(event, \'comportamento\')"]');
            if (comportamentoTab) {
                comportamentoTab.addEventListener('click', function() {
                    setTimeout(loadBehaviorCharts, 100);
                });
            }
        });

        function loadBehaviorCharts() {
            // Em produção, carregaria gráficos reais aqui
            console.log('Carregando gráficos de comportamento...');
        }
    </script>
</body>
</html>