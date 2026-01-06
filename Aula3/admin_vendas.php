<?php
// admin_vendas.php - Gestão de Vendas
session_start();
require_once 'db.php';

// Verificar autenticação e permissões
if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit();
}

$usuario_id = $_SESSION['usuario_id'];
$nivel_acesso = $_SESSION['nivel_acesso'] ?? '';

if (!in_array($nivel_acesso, ['admin', 'gerente'])) {
    header("Location: acesso_negado.php");
    exit();
}

// Obter configurações
$config_result = $mysqli->query("SELECT nome_mercearia, moeda FROM configuracoes LIMIT 1");
$config = $config_result->fetch_assoc();
$nome_mercearia = $config['nome_mercearia'] ?? 'Mercearia Excelência';
$moeda = $config['moeda'] ?? 'MZN';

// Processar filtros
$status = $_GET['status'] ?? 'todas';
$data_inicio = $_GET['data_inicio'] ?? date('Y-m-01');
$data_fim = $_GET['data_fim'] ?? date('Y-m-d');
$vendedor_id = $_GET['vendedor_id'] ?? '';
$cliente_id = $_GET['cliente_id'] ?? '';

// Obter lista de vendas
$sql = "SELECT v.*, c.nome as cliente_nome, u.nome as vendedor_nome,
               COUNT(iv.id) as total_itens
        FROM vendas v
        LEFT JOIN clientes c ON v.cliente_id = c.id
        LEFT JOIN usuarios u ON v.usuario_id = u.id
        LEFT JOIN itens_venda iv ON v.id = iv.venda_id
        WHERE 1=1";

$params = [];
$types = '';

if ($status !== 'todas') {
    $sql .= " AND v.status = ?";
    $params[] = $status;
    $types .= 's';
}

if (!empty($data_inicio)) {
    $sql .= " AND DATE(v.data_venda) >= ?";
    $params[] = $data_inicio;
    $types .= 's';
}

if (!empty($data_fim)) {
    $sql .= " AND DATE(v.data_venda) <= ?";
    $params[] = $data_fim;
    $types .= 's';
}

if (!empty($vendedor_id)) {
    $sql .= " AND v.usuario_id = ?";
    $params[] = $vendedor_id;
    $types .= 'i';
}

if (!empty($cliente_id)) {
    $sql .= " AND v.cliente_id = ?";
    $params[] = $cliente_id;
    $types .= 'i';
}

$sql .= " GROUP BY v.id ORDER BY v.data_venda DESC";

$stmt = $mysqli->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$vendas = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Obter vendedores para filtro
$sql_vendedores = "SELECT id, nome FROM usuarios WHERE ativo = 1 AND nivel_acesso IN ('admin', 'gerente', 'funcionario') ORDER BY nome";
$vendedores = $mysqli->query($sql_vendedores)->fetch_all(MYSQLI_ASSOC);

// Obter clientes para filtro
$sql_clientes = "SELECT id, nome FROM clientes WHERE ativo = 1 ORDER BY nome";
$clientes = $mysqli->query($sql_clientes)->fetch_all(MYSQLI_ASSOC);

// Estatísticas
$sql_stats = "SELECT 
              COUNT(*) as total_vendas,
              SUM(CASE WHEN status = 'concluida' THEN valor_final ELSE 0 END) as total_valor,
              SUM(CASE WHEN status = 'concluida' THEN 1 ELSE 0 END) as vendas_concluidas,
              SUM(CASE WHEN status = 'pendente' THEN 1 ELSE 0 END) as vendas_pendentes,
              SUM(CASE WHEN status = 'cancelada' THEN 1 ELSE 0 END) as vendas_canceladas
              FROM vendas";

if (!empty($data_inicio) || !empty($data_fim)) {
    $sql_stats .= " WHERE 1=1";
    if (!empty($data_inicio)) {
        $sql_stats .= " AND DATE(data_venda) >= '$data_inicio'";
    }
    if (!empty($data_fim)) {
        $sql_stats .= " AND DATE(data_venda) <= '$data_fim'";
    }
}

$estatisticas = $mysqli->query($sql_stats)->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestão de Vendas - <?php echo $nome_mercearia; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Estilos consistentes com admin.php */
        :root {
            --azul-principal: #1e88e5;
            --azul-escuro: #0d47a1;
            --branco: #ffffff;
            --cinza-claro: #f5f5f5;
            --cinza-escuro: #424242;
            --verde: #4caf50;
            --vermelho: #f44336;
            --laranja: #ff9800;
        }
        
        .admin-container {
            display: flex;
            min-height: 100vh;
        }
        
        .sidebar {
            width: 250px;
            background: var(--azul-escuro);
            color: var(--branco);
            padding: 20px 0;
        }
        
        .main-content {
            flex: 1;
            padding: 20px;
        }
        
        .admin-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 15px;
            border-bottom: 2px solid var(--cinza-claro);
        }
        
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
        }
        
        .btn-primary {
            background: var(--azul-principal);
            color: var(--branco);
        }
        
        .filtros {
            background: var(--branco);
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 30px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
        }
        
        .filtros-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
        }
        
        .form-group {
            margin-bottom: 15px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--azul-escuro);
        }
        
        .form-control {
            width: 100%;
            padding: 10px;
            border: 2px solid #e9ecef;
            border-radius: 6px;
            font-size: 14px;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: var(--branco);
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            text-align: center;
        }
        
        .stat-value {
            font-size: 24px;
            font-weight: bold;
            margin-bottom: 5px;
        }
        
        .stat-label {
            color: var(--cinza-escuro);
            font-size: 14px;
        }
        
        .table-container {
            background: var(--branco);
            border-radius: 10px;
            padding: 25px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            overflow-x: auto;
        }
        
        .table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .table th, .table td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid var(--cinza-claro);
        }
        
        .table th {
            background: var(--azul-claro);
            font-weight: 600;
            color: var(--azul-escuro);
        }
        
        .status-badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .status-success {
            background: #e8f5e9;
            color: #2e7d32;
        }
        
        .status-warning {
            background: #fff3e0;
            color: #ef6c00;
        }
        
        .status-danger {
            background: #ffebee;
            color: #c62828;
        }
        
        @media (max-width: 768px) {
            .filtros-grid {
                grid-template-columns: 1fr;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <!-- Sidebar (igual ao admin.php) -->
        <aside class="sidebar">
            <!-- Conteúdo igual ao do admin.php -->
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <div class="admin-header">
                <h1><i class="fas fa-shopping-cart"></i> Gestão de Vendas</h1>
                <a href="admin_vendas.php?acao=nova" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Nova Venda
                </a>
            </div>

            <!-- Filtros -->
            <div class="filtros">
                <form method="GET" class="filtros-grid">
                    <div class="form-group">
                        <label for="status">Status</label>
                        <select name="status" id="status" class="form-control">
                            <option value="todas" <?php echo $status === 'todas' ? 'selected' : ''; ?>>Todas as Vendas</option>
                            <option value="concluida" <?php echo $status === 'concluida' ? 'selected' : ''; ?>>Concluídas</option>
                            <option value="pendente" <?php echo $status === 'pendente' ? 'selected' : ''; ?>>Pendentes</option>
                            <option value="cancelada" <?php echo $status === 'cancelada' ? 'selected' : ''; ?>>Canceladas</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="data_inicio">Data Início</label>
                        <input type="date" name="data_inicio" id="data_inicio" class="form-control" value="<?php echo $data_inicio; ?>">
                    </div>
                                        <div class="form-group">
                        <label for="data_fim">Data Fim</label>
                        <input type="date" name="data_fim" id="data_fim" class="form-control" value="<?php echo $data_fim; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="vendedor_id">Vendedor</label>
                        <select name="vendedor_id" id="vendedor_id" class="form-control">
                            <option value="">Todos os Vendedores</option>
                            <?php foreach ($vendedores as $vendedor): ?>
                                <option value="<?php echo $vendedor['id']; ?>" <?php echo $vendedor_id == $vendedor['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($vendedor['nome']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="cliente_id">Cliente</label>
                        <select name="cliente_id" id="cliente_id" class="form-control">
                            <option value="">Todos os Clientes</option>
                            <?php foreach ($clientes as $cliente): ?>
                                <option value="<?php echo $cliente['id']; ?>" <?php echo $cliente_id == $cliente['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($cliente['nome']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group" style="grid-column: 1 / -1;">
                        <button type="submit" class="btn btn-primary" style="width: 100%;">
                            <i class="fas fa-filter"></i> Aplicar Filtros
                        </button>
                    </div>
                </form>
            </div>

            <!-- Estatísticas -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-value"><?php echo $estatisticas['total_vendas']; ?></div>
                    <div class="stat-label">Total de Vendas</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-value"><?php echo number_format($estatisticas['total_valor'], 2, ',', '.'); ?> <?php echo $moeda; ?></div>
                    <div class="stat-label">Valor Total</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-value"><?php echo $estatisticas['vendas_concluidas']; ?></div>
                    <div class="stat-label">Vendas Concluídas</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-value"><?php echo $estatisticas['vendas_pendentes']; ?></div>
                    <div class="stat-label">Vendas Pendentes</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-value"><?php echo $estatisticas['vendas_canceladas']; ?></div>
                    <div class="stat-label">Vendas Canceladas</div>
                </div>
            </div>

            <!-- Tabela de Vendas -->
            <div class="table-container">
                <div class="table-header">
                    <h3>Lista de Vendas</h3>
                    <span><?php echo count($vendas); ?> vendas encontradas</span>
                </div>
                
                <?php if (count($vendas) > 0): ?>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Nº Venda</th>
                                <th>Data</th>
                                <th>Cliente</th>
                                <th>Vendedor</th>
                                <th>Itens</th>
                                <th>Valor Total</th>
                                <th>Status</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($vendas as $venda): ?>
                                <tr>
                                    <td>#<?php echo $venda['id']; ?></td>
                                    <td><?php echo date('d/m/Y H:i', strtotime($venda['data_venda'])); ?></td>
                                    <td><?php echo htmlspecialchars($venda['cliente_nome'] ?? 'Consumidor Final'); ?></td>
                                    <td><?php echo htmlspecialchars($venda['vendedor_nome']); ?></td>
                                    <td><?php echo $venda['total_itens']; ?></td>
                                    <td><?php echo number_format($venda['valor_final'], 2, ',', '.'); ?> <?php echo $moeda; ?></td>
                                    <td>
                                        <span class="status-badge status-<?php 
                                            echo $venda['status'] === 'concluida' ? 'success' : 
                                                 ($venda['status'] === 'pendente' ? 'warning' : 'danger');
                                        ?>">
                                            <?php echo ucfirst($venda['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div style="display: flex; gap: 5px;">
                                            <a href="admin_vendas.php?acao=detalhes&id=<?php echo $venda['id']; ?>" class="btn btn-primary" style="padding: 5px 10px; font-size: 12px;">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <?php if ($venda['status'] === 'pendente' && in_array($nivel_acesso, ['admin', 'gerente'])): ?>
                                                <a href="admin_vendas.php?acao=concluir&id=<?php echo $venda['id']; ?>" class="btn btn-success" style="padding: 5px 10px; font-size: 12px;">
                                                    <i class="fas fa-check"></i>
                                                </a>
                                                <a href="admin_vendas.php?acao=cancelar&id=<?php echo $venda['id']; ?>" class="btn btn-danger" style="padding: 5px 10px; font-size: 12px;">
                                                    <i class="fas fa-times"></i>
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div style="text-align: center; padding: 40px;">
                        <i class="fas fa-search" style="font-size: 3rem; color: #6c757d; margin-bottom: 20px;"></i>
                        <h3 style="color: var(--azul-escuro); margin-bottom: 10px;">Nenhuma venda encontrada</h3>
                        <p style="color: var(--cinza-escuro);">Tente ajustar os filtros de busca.</p>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <script>
    // Script para melhorar a experiência do usuário
    document.addEventListener('DOMContentLoaded', function() {
        // Auto-submit ao alterar alguns filtros
        document.getElementById('status').addEventListener('change', function() {
            this.form.submit();
        });
        
        // Validação de datas
        document.getElementById('data_inicio').addEventListener('change', function() {
            const dataFim = document.getElementById('data_fim');
            if (this.value && dataFim.value && this.value > dataFim.value) {
                alert('Data de início não pode ser maior que data de fim!');
                this.value = '';
            }
        });
        
        document.getElementById('data_fim').addEventListener('change', function() {
            const dataInicio = document.getElementById('data_inicio');
            if (this.value && dataInicio.value && this.value < dataInicio.value) {
                alert('Data de fim não pode ser menor que data de início!');
                this.value = '';
            }
        });
    });
    </script>
</body>
</html>
