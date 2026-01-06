<?php
require 'db.php';
//require 'auth.php';
//requireNivelAcesso('admin');

// Filtros
$tipo = $_GET['tipo'] ?? '';
$usuario_id = isset($_GET['usuario_id']) ? (int)$_GET['usuario_id'] : 0;
$data_inicio = $_GET['data_inicio'] ?? '';
$data_fim = $_GET['data_fim'] ?? '';

// Paginação
$pagina = isset($_GET['pagina']) ? (int)$_GET['pagina'] : 1;
$por_pagina = 20;
$offset = ($pagina - 1) * $por_pagina;

// Consulta logs
$query = "SELECT SQL_CALC_FOUND_ROWS l.*, u.nome as usuario_nome 
          FROM logs l
          LEFT JOIN usuarios u ON l.usuario_id = u.id
          WHERE 1=1";
$params = [];
$types = '';

if ($tipo) {
    $query .= " AND l.tipo = ?";
    $params[] = $tipo;
    $types .= 's';
}

if ($usuario_id > 0) {
    $query .= " AND l.usuario_id = ?";
    $params[] = $usuario_id;
    $types .= 'i';
}

if ($data_inicio) {
    $query .= " AND DATE(l.data_log) >= ?";
    $params[] = $data_inicio;
    $types .= 's';
}

if ($data_fim) {
    $query .= " AND DATE(l.data_log) <= ?";
    $params[] = $data_fim;
    $types .= 's';
}

$query .= " ORDER BY l.data_log DESC LIMIT $offset, $por_pagina";

$stmt = $mysqli->prepare($query);
if ($params) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$logs = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Obter o total de registros para paginação
$total_registros = $mysqli->query("SELECT FOUND_ROWS()")->fetch_row()[0];
$total_paginas = ceil($total_registros / $por_pagina);

// Obter lista de usuários para o filtro
$usuarios = $mysqli->query("SELECT id, nome FROM usuarios ORDER BY nome")->fetch_all(MYSQLI_ASSOC);

// Tipos de logs disponíveis
$tipos_log = ['login', 'logout', 'alteracao', 'exclusao', 'criacao', 'backup', 'restauracao', 'erro'];

// Estatísticas
$estatisticas = $mysqli->query("
    SELECT 
        COUNT(*) as total_logs,
        COUNT(DISTINCT usuario_id) as usuarios_ativos,
        COUNT(CASE WHEN tipo = 'login' THEN 1 END) as total_logins,
        COUNT(CASE WHEN tipo = 'erro' THEN 1 END) as total_erros,
        MAX(data_log) as ultimo_log
    FROM logs
")->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Logs do Sistema - Sistema Mercearia</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        :root {
            --primary-color: #6366f1;
            --primary-dark: #4f46e5;
            --primary-light: #8b5cf6;
            --secondary-color: #64748b;
            --success-color: #10b981;
            --warning-color: #f59e0b;
            --danger-color: #ef4444;
            --info-color: #06b6d4;
            --dark-color: #1e293b;
            --light-color: #f8fafc;
            
            --gradient-primary: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            --gradient-success: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
            --gradient-warning: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            --gradient-danger: linear-gradient(135deg, #fd746c 0%, #ff9068 100%);
            
            --shadow-sm: 0 1px 3px rgba(0,0,0,0.12), 0 1px 2px rgba(0,0,0,0.24);
            --shadow-md: 0 4px 6px rgba(0,0,0,0.1), 0 1px 3px rgba(0,0,0,0.08);
            --shadow-lg: 0 10px 25px rgba(0,0,0,0.1), 0 5px 10px rgba(0,0,0,0.05);
            --shadow-xl: 0 20px 40px rgba(0,0,0,0.15);
            
            --border-radius: 12px;
            --border-radius-lg: 16px;
            --border-radius-xl: 20px;
            
            --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            background-attachment: fixed;
            color: var(--dark-color);
            font-family: 'Inter', 'Segoe UI', system-ui, -apple-system, sans-serif;
            min-height: 100vh;
        }

        .dashboard-container {
            min-height: 100vh;
            padding: 20px;
            position: relative;
        }

        .dashboard-container::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            height: 100vh;
            background: linear-gradient(135deg, rgba(102, 126, 234, 0.1) 0%, rgba(118, 75, 162, 0.1) 100%);
            z-index: -1;
        }

        .dashboard-header {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: var(--border-radius-lg);
            box-shadow: var(--shadow-lg);
            padding: 1.5rem 2rem;
            margin-bottom: 2rem;
            border: 1px solid rgba(255, 255, 255, 0.2);
            position: relative;
            overflow: hidden;
        }

        .dashboard-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--gradient-primary);
        }

        .welcome-section h1 {
            font-size: 2.2rem;
            font-weight: 800;
            background: var(--gradient-primary);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 0.5rem;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: var(--border-radius);
            box-shadow: var(--shadow-md);
            padding: 1.5rem;
            text-align: center;
            transition: var(--transition);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
        }

        .stat-number {
            font-size: 2rem;
            font-weight: 800;
            margin-bottom: 0.5rem;
        }

        .stat-card.total .stat-number { color: var(--primary-color); }
        .stat-card.usuarios .stat-number { color: var(--success-color); }
        .stat-card.logins .stat-number { color: var(--info-color); }
        .stat-card.erros .stat-number { color: var(--danger-color); }

        .filtros-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: var(--border-radius-lg);
            box-shadow: var(--shadow-md);
            padding: 1.5rem;
            margin-bottom: 2rem;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .filtros-form {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            align-items: end;
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        .form-label {
            font-weight: 600;
            margin-bottom: 0.5rem;
            color: var(--dark-color);
        }

        .form-control, .form-select {
            padding: 0.75rem 1rem;
            border: 2px solid #e2e8f0;
            border-radius: var(--border-radius);
            font-size: 0.9rem;
            transition: var(--transition);
            background: rgba(255, 255, 255, 0.8);
        }

        .form-control:focus, .form-select:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
        }

        .info-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: var(--border-radius-lg);
            box-shadow: var(--shadow-md);
            padding: 1.5rem;
            transition: var(--transition);
            border: 1px solid rgba(255, 255, 255, 0.2);
            margin-bottom: 1.5rem;
        }

        .info-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
            padding-bottom: 0.75rem;
            border-bottom: 2px solid var(--light-color);
        }

        .card-header h4 {
            color: var(--dark-color);
            font-size: 1.1rem;
            font-weight: 600;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .table-responsive {
            border-radius: var(--border-radius);
            overflow: hidden;
            box-shadow: var(--shadow-sm);
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            background: white;
        }

        .data-table th {
            background: var(--light-color);
            font-weight: 600;
            color: var(--secondary-color);
            border: none;
            padding: 1rem;
            text-align: left;
        }

        .data-table td {
            padding: 1rem;
            border-bottom: 1px solid #f1f5f9;
            vertical-align: middle;
        }

        .data-table tbody tr {
            transition: var(--transition);
        }

        .data-table tbody tr:hover {
            background: #f8fafc;
        }

        .badge {
            padding: 0.5rem 0.75rem;
            border-radius: var(--border-radius);
            font-size: 0.75rem;
            font-weight: 600;
        }

        .badge-login { background: var(--success-color); color: white; }
        .badge-logout { background: var(--secondary-color); color: white; }
        .badge-alteracao { background: var(--warning-color); color: white; }
        .badge-exclusao { background: var(--danger-color); color: white; }
        .badge-criacao { background: var(--info-color); color: white; }
        .badge-backup { background: #8b5cf6; color: white; }
        .badge-restauracao { background: #06b6d4; color: white; }
        .badge-erro { background: #ef4444; color: white; }

        .btn {
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: var(--border-radius);
            font-size: 0.9rem;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .btn-primary {
            background: var(--primary-color);
            color: white;
        }

        .btn-primary:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }

        .btn-outline {
            background: transparent;
            border: 2px solid var(--secondary-color);
            color: var(--secondary-color);
        }

        .btn-outline:hover {
            background: var(--secondary-color);
            color: white;
        }

        .pagination {
            margin-top: 1.5rem;
        }

        .page-link {
            border: none;
            border-radius: var(--border-radius);
            margin: 0 0.25rem;
            color: var(--secondary-color);
            font-weight: 600;
        }

        .page-item.active .page-link {
            background: var(--primary-color);
            border-color: var(--primary-color);
        }

        .export-buttons {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
        }

        .log-details {
            max-width: 300px;
            word-wrap: break-word;
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .fade-in-up {
            animation: fadeInUp 0.6s ease-out;
        }

        @media (max-width: 768px) {
            .dashboard-container {
                padding: 10px;
            }

            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .filtros-form {
                grid-template-columns: 1fr;
            }

            .export-buttons {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <!-- Header -->
        <div class="dashboard-header fade-in-up">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <div class="welcome-section">
                        <h1>Logs do Sistema 📊</h1>
                        <p class="text-muted">Monitoramento completo de atividades do sistema</p>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="user-menu justify-content-end">
                        <a href="dashboard.php" class="btn btn-outline me-2">
                            <i class="bi bi-arrow-left"></i> Voltar
                        </a>
                        <div class="export-buttons">
                            <button type="button" class="btn btn-success" onclick="logsManager.exportar('pdf')">
                                <i class="bi bi-file-pdf"></i> PDF
                            </button>
                            <button type="button" class="btn btn-warning" onclick="logsManager.exportar('excel')">
                                <i class="bi bi-file-spreadsheet"></i> Excel
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Estatísticas -->
        <div class="stats-grid fade-in-up">
            <div class="stat-card total">
                <div class="stat-number"><?= number_format($estatisticas['total_logs']) ?></div>
                <div>Total de Logs</div>
            </div>
            <div class="stat-card usuarios">
                <div class="stat-number"><?= number_format($estatisticas['usuarios_ativos']) ?></div>
                <div>Usuários Ativos</div>
            </div>
            <div class="stat-card logins">
                <div class="stat-number"><?= number_format($estatisticas['total_logins']) ?></div>
                <div>Logins</div>
            </div>
            <div class="stat-card erros">
                <div class="stat-number"><?= number_format($estatisticas['total_erros']) ?></div>
                <div>Erros</div>
            </div>
        </div>

        <!-- Filtros -->
        <div class="filtros-card fade-in-up">
            <form method="GET" class="filtros-form">
                <div class="form-group">
                    <label class="form-label" for="tipo">Tipo de Log</label>
                    <select class="form-select" id="tipo" name="tipo">
                        <option value="">Todos os tipos</option>
                        <?php foreach ($tipos_log as $tipo_opcao): ?>
                            <option value="<?= $tipo_opcao ?>" <?= $tipo === $tipo_opcao ? 'selected' : '' ?>>
                                <?= ucfirst($tipo_opcao) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label class="form-label" for="usuario_id">Usuário</label>
                    <select class="form-select" id="usuario_id" name="usuario_id">
                        <option value="0">Todos os usuários</option>
                        <?php foreach ($usuarios as $usuario): ?>
                            <option value="<?= $usuario['id'] ?>" <?= $usuario_id == $usuario['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($usuario['nome']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label class="form-label" for="data_inicio">Data Início</label>
                    <input type="date" class="form-control" id="data_inicio" name="data_inicio" 
                           value="<?= htmlspecialchars($data_inicio) ?>">
                </div>
                
                <div class="form-group">
                    <label class="form-label" for="data_fim">Data Fim</label>
                    <input type="date" class="form-control" id="data_fim" name="data_fim" 
                           value="<?= htmlspecialchars($data_fim) ?>">
                </div>
                
                <div class="form-group">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-filter"></i> Aplicar Filtros
                    </button>
                    <a href="?" class="btn btn-outline">Limpar</a>
                </div>
            </form>
        </div>

        <!-- Tabela de Logs -->
        <div class="info-card fade-in-up">
            <div class="card-header">
                <h4><i class="bi bi-list-check"></i> Registros de Atividade</h4>
                <span class="text-muted"><?= number_format($total_registros) ?> registros encontrados</span>
            </div>

            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Data/Hora</th>
                            <th>Usuário</th>
                            <th>Tipo</th>
                            <th>Descrição</th>
                            <th>IP</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($logs)): ?>
                            <tr>
                                <td colspan="5" class="text-center py-4">
                                    <i class="bi bi-inbox" style="font-size: 2rem; color: #cbd5e1;"></i>
                                    <p class="text-muted mt-2">Nenhum log encontrado</p>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($logs as $log): ?>
                                <tr>
                                    <td>
                                        <strong><?= date('d/m/Y', strtotime($log['data_log'])) ?></strong>
                                        <br>
                                        <small class="text-muted"><?= date('H:i:s', strtotime($log['data_log'])) ?></small>
                                    </td>
                                    <td>
                                        <?php if ($log['usuario_nome']): ?>
                                            <span class="fw-bold"><?= htmlspecialchars($log['usuario_nome']) ?></span>
                                        <?php else: ?>
                                            <span class="text-muted">Sistema</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge badge-<?= $log['tipo'] ?>">
                                            <?= ucfirst($log['tipo']) ?>
                                        </span>
                                    </td>
                                    <td class="log-details">
                                        <?= htmlspecialchars($log['descricao'] ?? 'Nenhuma descrição') ?>
                                    </td>
                                    <td>
                                        <code><?= htmlspecialchars($log['ip'] ?? '' ) ?></code>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Paginação -->
            <?php if ($total_paginas > 1): ?>
                <nav aria-label="Navegação de páginas" class="mt-4">
                    <ul class="pagination justify-content-center">
                        <?php if ($pagina > 1): ?>
                            <li class="page-item">
                                <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['pagina' => $pagina - 1])) ?>" aria-label="Anterior">
                                    <i class="bi bi-chevron-left"></i>
                                </a>
                            </li>
                        <?php endif; ?>
                        
                        <?php 
                        $inicio = max(1, $pagina - 2);
                        $fim = min($total_paginas, $pagina + 2);
                        
                        for ($i = $inicio; $i <= $fim; $i++): ?>
                            <li class="page-item <?= $i == $pagina ? 'active' : '' ?>">
                                <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['pagina' => $i])) ?>">
                                    <?= $i ?>
                                </a>
                            </li>
                        <?php endfor; ?>
                        
                        <?php if ($pagina < $total_paginas): ?>
                            <li class="page-item">
                                <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['pagina' => $pagina + 1])) ?>" aria-label="Próxima">
                                    <i class="bi bi-chevron-right"></i>
                                </a>
                            </li>
                        <?php endif; ?>
                    </ul>
                </nav>
            <?php endif; ?>
        </div>

        <!-- Informações do Sistema -->
        <div class="info-card fade-in-up">
            <div class="card-header">
                <h4><i class="bi bi-info-circle"></i> Informações do Sistema</h4>
            </div>
            <div class="row">
                <div class="col-md-6">
                    <h6>Última Atividade</h6>
                    <p class="mb-2">
                        <i class="bi bi-clock text-primary"></i>
                        <?= $estatisticas['ultimo_log'] ? date('d/m/Y H:i:s', strtotime($estatisticas['ultimo_log'])) : 'Nenhuma atividade' ?>
                    </p>
                </div>
                <div class="col-md-6">
                    <h6>Exportar Dados</h6>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-sm btn-outline-primary" onclick="logsManager.exportarLogs('30dias')">
                            Últimos 30 dias
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-success" onclick="logsManager.exportarLogs('todos')">
                            Todos os logs
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Sistema Avançado de Gerenciamento de Logs
        class LogsManager {
            constructor() {
                this.init();
            }

            init() {
                this.bindEvents();
                this.initializeAutoRefresh();
            }

            bindEvents() {
                // Auto-submit ao alterar filtros
                document.getElementById('tipo').addEventListener('change', () => {
                    this.atualizarLogs();
                });

                document.getElementById('usuario_id').addEventListener('change', () => {
                    this.atualizarLogs();
                });

                // Atalhos de teclado
                document.addEventListener('keydown', (e) => {
                    if (e.ctrlKey || e.metaKey) {
                        switch(e.key) {
                            case 'f':
                                e.preventDefault();
                                document.getElementById('tipo').focus();
                                break;
                            case 'e':
                                e.preventDefault();
                                this.exportar('excel');
                                break;
                        }
                    }
                });
            }

            initializeAutoRefresh() {
                // Atualizar automaticamente a cada 30 segundos
                setInterval(() => {
                    this.atualizarLogs();
                }, 30000);
            }

            atualizarLogs() {
                // Em produção, isso faria uma requisição AJAX para atualizar os dados
                this.mostrarToast('Atualizando logs...', 'info');
            }

            exportar(formato) {
                const filtros = new URLSearchParams(window.location.search);
                filtros.set('export', formato);
                
                this.mostrarToast(`Gerando relatório em ${formato.toUpperCase()}...`, 'info');
                
                // Simulação de geração de relatório
                setTimeout(() => {
                    window.open(`exportar_logs.php?${filtros.toString()}`, '_blank');
                    this.mostrarToast('Relatório gerado com sucesso!', 'success');
                }, 1500);
            }

            exportarLogs(periodo) {
                const filtros = new URLSearchParams(window.location.search);
                
                if (periodo === '30dias') {
                    const data30DiasAtras = new Date();
                    data30DiasAtras.setDate(data30DiasAtras.getDate() - 30);
                    filtros.set('data_inicio', data30DiasAtras.toISOString().split('T')[0]);
                }
                
                filtros.set('export', 'excel');
                filtros.set('periodo', periodo);
                
                this.mostrarToast(`Exportando logs do ${periodo === '30dias' ? 'últimos 30 dias' : 'período completo'}...`, 'info');
                
                setTimeout(() => {
                    window.open(`exportar_logs.php?${filtros.toString()}`, '_blank');
                    this.mostrarToast('Exportação concluída!', 'success');
                }, 1500);
            }

            mostrarToast(mensagem, tipo = 'info', duracao = 5000) {
                const toast = document.createElement('div');
                toast.className = `toast align-items-center text-bg-${tipo} border-0 position-fixed`;
                toast.style.cssText = 'top: 20px; right: 20px; z-index: 9999;';
                toast.innerHTML = `
                    <div class="d-flex">
                        <div class="toast-body">${mensagem}</div>
                        <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
                    </div>
                `;
                
                document.body.appendChild(toast);
                const bsToast = new bootstrap.Toast(toast);
                bsToast.show();
                
                toast.addEventListener('hidden.bs.toast', () => {
                    toast.remove();
                });

                if (duracao > 0) {
                    setTimeout(() => bsToast.hide(), duracao);
                }
            }
        }

        // Inicializar gerenciador de logs
        const logsManager = new LogsManager();

        // Mostrar atalhos disponíveis
        document.addEventListener('keydown', (e) => {
            if (e.key === 'F1') {
                e.preventDefault();
                logsManager.mostrarToast(`
                    <strong>Atalhos do Teclado:</strong><br>
                    Ctrl+F - Focar nos Filtros<br>
                    Ctrl+E - Exportar Excel<br>
                    F1 - Ajuda
                `, 'info', 8000);
            }
        });

        // Auto-refresh indicator
        setInterval(() => {
            const indicator = document.createElement('div');
            indicator.className = 'position-fixed bottom-0 end-0 m-3';
            indicator.innerHTML = `
                <div class="alert alert-info alert-dismissible fade show" role="alert">
                    <i class="bi bi-arrow-clockwise"></i> Dados atualizados automaticamente
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            `;
            document.body.appendChild(indicator);
            
            setTimeout(() => {
                indicator.remove();
            }, 3000);
        }, 30000);
    </script>
</body>
</html>