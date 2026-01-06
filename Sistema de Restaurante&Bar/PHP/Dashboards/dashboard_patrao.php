<?php
// Configurações iniciais
session_start();
require __DIR__ . '/../Conexao-e-Acesso-Seguranca/conexao.php';
require_once '../API/patrao/funcoes.php';


// Verificação de autenticação
 /*  if (!isset($_SESSION['usuario_id']) || $_SESSION['cargo'] != 'patrao') {
    header('Location: ./../../../login.html');
    exit();
} */

// Dados do usuário logado
$uid = (int)$_SESSION['usuario_id'];
$usuarioLogado = getUsuarioLogado($mysqli, $uid);

if (!$usuarioLogado) {
    session_destroy();
    header('Location: ./../../../login.html');
    exit();
}

// Carregar dados para o dashboard
$notificacoes = getNotificacoes($mysqli, $uid);
$numNovasNotificacoes = getNumNovasNotificacoes($mysqli, $uid);
$estatisticas = getEstatisticas($mysqli);
// Garante que 'mesas_total' está definido para evitar erros de índice indefinido
if (!isset($estatisticas['mesas_total'])) {
    $estatisticas['mesas_total'] = 0;
}
// Garante que 'ocupacao_tendencia' está definido e não é nulo para evitar warnings e deprecated
if (!isset($estatisticas['ocupacao_tendencia']) || $estatisticas['ocupacao_tendencia'] === null) {
    $estatisticas['ocupacao_tendencia'] = 0;
}
// Garante que 'pedidos_tendencia' está definido e não é nulo para evitar warnings e deprecated
if (!isset($estatisticas['pedidos_tendencia']) || $estatisticas['pedidos_tendencia'] === null) {
    $estatisticas['pedidos_tendencia'] = 0;
}
// Garante que 'faturamento_tendencia' está definido e não é nulo para evitar warnings e deprecated
if (!isset($estatisticas['faturamento_tendencia']) || $estatisticas['faturamento_tendencia'] === null) {
    $estatisticas['faturamento_tendencia'] = 0;
}
$eventos = getEventos($mysqli);
// Defina a função fetchTickets caso não exista
if (!function_exists('fetchTickets')) {
    function fetchTickets($mysqli) {
        $tickets = [];
        $sql = "SELECT id, titulo, descricao, prioridade, status, departamento, data_abertura FROM tickets WHERE status != 'fechado' ORDER BY data_abertura DESC LIMIT 10";
        if ($result = $mysqli->query($sql)) {
            while ($row = $result->fetch_assoc()) {
                $tickets[] = $row;
            }
            $result->free();
        }
        return $tickets;
    }
}
$tickets = fetchTickets($mysqli);

// Defina a função fetchMessages caso não exista
if (!function_exists('fetchMessages')) {
    function fetchMessages($mysqli, $uid) {
        $mensagens = [];
        $sql = "SELECT m.id, m.conteudo, m.data_envio, m.lida, u.nome AS remetente, u.foto AS remetente_foto
                FROM mensagens m
                JOIN usuarios u ON m.remetente_id = u.id
                WHERE m.destinatario_id = ?
                ORDER BY m.data_envio DESC
                LIMIT 10";
        if ($stmt = $mysqli->prepare($sql)) {
            $stmt->bind_param('i', $uid);
            $stmt->execute();
            $result = $stmt->get_result();
            while ($row = $result->fetch_assoc()) {
                $mensagens[] = $row;
            }
            $stmt->close();
        }
        return $mensagens;
    }
}

$mensagens = fetchMessages($mysqli, $uid);
$mesas = fetchTables($mysqli);
$relatorios = getRelatoriosMensais($mysqli);
if (!isset($relatorios['total_faturamento'])) {
    $relatorios['total_faturamento'] = 0;
}
if (!isset($relatorios['ticket_medio'])) {
    $relatorios['ticket_medio'] = 0;
}
if (!isset($relatorios['clientes_atendidos'])) {
    $relatorios['clientes_atendidos'] = 0;
}
$tarefas = getTarefasUsuario($mysqli, $uid);

// Função auxiliar para formatar valores monetários em MZN
if (!function_exists('formatarMoeda')) {
    function formatarMoeda($valor) {
        return 'MZN ' . number_format((float)$valor, 2, ',', '.');
    }
}

// Função auxiliar para limitar o texto a um certo número de caracteres
if (!function_exists('limitarTexto')) {
    function limitarTexto($texto, $limite = 50) {
        $texto = strip_tags((string)$texto);
        if (mb_strlen($texto) > $limite) {
            return mb_substr($texto, 0, $limite) . '...';
        }
        return $texto;
    }
}

// Função auxiliar para formatar datas
if (!function_exists('formatarData')) {
    function formatarData($data, $formato = 'd/m/Y H:i') {
        if (empty($data) || $data === '0000-00-00 00:00:00') {
            return '';
        }
        $timestamp = strtotime($data);
        if ($timestamp === false) {
            return $data;
        }
        return date($formato, $timestamp);
    }
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Patrão Dashboard</title>
    
    <!-- CSS -->
    <link rel="stylesheet" href="../../CSS/patrao3.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- JavaScript Libraries -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/moment"></script>
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/index.global.min.js"></script>
</head>
<body class="<?= isset($_COOKIE['darkMode']) && $_COOKIE['darkMode'] === 'true' ? 'dark-mode' : '' ?>">
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="logo">
            <span class="icon">🍽️</span>
            <span class="title">Sistema Patrão</span>
        </div>
        
        <nav>
            <a href="#" class="active"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
            <a href="mural3.php"><i class="fas fa-users"></i> Funcionários</a>
            <a href="dashboard_gerente111gestaoFunc.php"><i class="fas fa-user-tie"></i> Gestão de Funcionários</a>
            <a href="php2/estoque3.html"><i class="fas fa-boxes"></i> Produtos</a>
                        <a href="./../API/configuracoes/inserir_mesa.php"><i class="fas fa-user-tie"></i> Gestão de Mesas</a>
            <a href="financeiro.php"><i class="fas fa-chart-line"></i> Financeiro</a>
            <a href="relatorios.php"><i class="fas fa-file-alt"></i> Relatórios</a>
            <a href="./dashboard_patrao2.php"><i class="fas fa-cog"></i> Configurações2</a>
            <a href="./dashboard_patrao1.php"><i class="fas fa-cog"></i> Configurações</a>
            <a href="logout2.php" class="logout"><i class="fas fa-sign-out-alt"></i> Sair</a>
        </nav>
        
        <div class="sidebar-footer">
            <div class="user-info">
                <img src="<?= htmlspecialchars($usuarioLogado['foto'] ?? './../img/default-user.png') ?>" alt="User Photo">
                <div>
                    <span class="user-name"><?= htmlspecialchars($usuarioLogado['nome']) ?></span>
                    <span class="user-role">Patrão</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Conteúdo principal -->
    <main class="main-content">
        <!-- Header -->
        <header class="dashboard-header">
            <div class="header-left">
                <button class="menu-toggle"><i class="fas fa-bars"></i></button>
                <h1>Dashboard</h1>
            </div>
            
            <div class="header-right">
                <div class="current-date">
                    <i class="fas fa-calendar-day"></i>
                    <?= date('d/m/Y - l') ?>
                </div>
                
                <div class="header-actions">
                    <button class="btn-icon" id="themeToggle" title="Alternar tema">
                        <i class="fas fa-moon"></i>
                    </button>
                    
                    <div class="notifications-dropdown">
                        <button class="btn-icon" id="notificationsBtn" title="Notificações">
                            <i class="fas fa-bell"></i>
                            <?php if ($numNovasNotificacoes > 0): ?>
                                <span class="notification-badge"><?= $numNovasNotificacoes ?></span>
                            <?php endif; ?>
                        </button>
                        <div class="dropdown-content">
                            <div class="dropdown-header">
                                <h4>Notificações</h4>
                                <a href="#" class="mark-all-read">Marcar todas como lidas</a>
                            </div>
                            <div class="notifications-list">
                                <?php foreach (array_slice($notificacoes, 0, 5) as $notificacao): ?>
                                    <div class="notification-item <?= $notificacao['lida'] ? '' : 'unread' ?>">
                                        <div class="notification-icon">
                                            <i class="fas fa-<?= $notificacao['tipo'] === 'urgente' ? 'exclamation-circle' : 'info-circle' ?>"></i>
                                        </div>
                                        <div class="notification-content">
                                            <p><?= htmlspecialchars($notificacao['mensagem']) ?></p>
                                            <small><?= formatarData($notificacao['data']) ?></small>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <div class="dropdown-footer">
                                <a href="notificacoes.php">Ver todas</a>
                            </div>
                        </div>
                    </div>
                    
                    <div class="user-dropdown">
                        <button class="user-btn">
                            <img src="<?= htmlspecialchars($usuarioLogado['foto'] ?? './../img/default-user.png') ?>" alt="User">
                            <span><?= htmlspecialchars(explode(' ', $usuarioLogado['nome'])[0]) ?></span>
                        </button>
                        <div class="dropdown-content">
                            <a href="perfil.php"><i class="fas fa-user"></i> Meu Perfil</a>
                            <a href="configuracoes.php"><i class="fas fa-cog"></i> Configurações</a>
                            <div class="dropdown-divider"></div>
                            <a href="logout2.php"><i class="fas fa-sign-out-alt"></i> Sair</a>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <!-- Seção de Estatísticas -->
        <section class="stats-section">
            <div class="section-header">
                <h2><i class="fas fa-chart-bar"></i> Estatísticas Rápidas</h2>
                <select id="statsPeriod" class="period-select">
                    <option value="today">Hoje</option>
                    <option value="week">Esta Semana</option>
                    <option value="month" selected>Este Mês</option>
                    <option value="year">Este Ano</option>
                </select>
            </div>
            
            <div class="stats-grid">
                <!-- Card 1: Funcionários -->
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-info">
                        <div class="stat-value"><?= $estatisticas['funcionarios'] ?></div>
                        <div class="stat-label">Funcionários</div>
                    </div>
                    <div class="stat-trend up">
                        <i class="fas fa-arrow-up"></i> 5%
                    </div>
                </div>
                
                <!-- Card 2: Faturamento -->
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-money-bill-wave"></i>
                    </div>
                    <div class="stat-info">
                        <div class="stat-value"><?= formatarMoeda($estatisticas['faturamento']) ?></div>
                        <div class="stat-label">Faturamento</div>
                    </div>
                    <div class="stat-trend <?= $estatisticas['faturamento_tendencia'] >= 0 ? 'up' : 'down' ?>">
                        <i class="fas fa-arrow-<?= $estatisticas['faturamento_tendencia'] >= 0 ? 'up' : 'down' ?>"></i> 
                        <?= abs($estatisticas['faturamento_tendencia']) ?>%
                    </div>
                </div>
                
                <!-- Card 3: Pedidos -->
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-clipboard-list"></i>
                    </div>
                    <div class="stat-info">
                        <div class="stat-value"><?= $estatisticas['pedidos_hoje'] ?></div>
                        <div class="stat-label">Pedidos Hoje</div>
                    </div>
                    <div class="stat-trend <?= $estatisticas['pedidos_tendencia'] >= 0 ? 'up' : 'down' ?>">
                        <i class="fas fa-arrow-<?= $estatisticas['pedidos_tendencia'] >= 0 ? 'up' : 'down' ?>"></i> 
                        <?= abs($estatisticas['pedidos_tendencia']) ?>%
                    </div>
                </div>
                
                <!-- Card 4: Mesas Ocupadas -->
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-utensils"></i>
                    </div>
                    <div class="stat-info">
                        <div class="stat-value"><?= $estatisticas['mesas_ocupadas'] ?>/<?= $estatisticas['mesas_total'] ?></div>
                        <div class="stat-label">Mesas Ocupadas</div>
                    </div>
                    <div class="stat-trend <?= $estatisticas['ocupacao_tendencia'] >= 0 ? 'up' : 'down' ?>">
                        <i class="fas fa-arrow-<?= $estatisticas['ocupacao_tendencia'] >= 0 ? 'up' : 'down' ?>"></i> 
                        <?= abs($estatisticas['ocupacao_tendencia']) ?>%
                    </div>
                </div>
            </div>
        </section>

        <!-- Dashboard Grid -->
        <div class="dashboard-grid">
            <!-- Calendário e Eventos -->
            <section class="card calendar-card">
                <div class="card-header">
                    <h3><i class="fas fa-calendar-alt"></i> Agenda</h3>
                    <div class="card-actions">
                        <button class="btn-icon" id="prevMonth"><i class="fas fa-chevron-left"></i></button>
                        <span id="currentMonth"><?= date('F Y') ?></span>
                        <button class="btn-icon" id="nextMonth"><i class="fas fa-chevron-right"></i></button>
                        <button class="btn-sm" id="addEvent"><i class="fas fa-plus"></i> Evento</button>
                    </div>
                </div>
                <div class="card-body">
                    <div id="mini-calendar"></div>
                    <div class="events-list">
                        <h4>Próximos Eventos</h4>
                        <?php if (empty($eventos)): ?>
                            <p class="no-events">Nenhum evento agendado</p>
                        <?php else: ?>
                            <?php foreach ($eventos as $evento): ?>
                                <div class="event-item">
                                    <div class="event-date">
                                        <span class="day"><?= date('d', strtotime($evento['data'])) ?></span>
                                        <span class="month"><?= date('M', strtotime($evento['data'])) ?></span>
                                    </div>
                                    <div class="event-info">
                                        <h4><?= htmlspecialchars($evento['titulo']) ?></h4>
                                        <p><?= htmlspecialchars($evento['descricao']) ?></p>
                                        <div class="event-time">
                                            <i class="fas fa-clock"></i> 
                                            <?= date('H:i', strtotime($evento['hora_inicio'])) ?> - 
                                            <?= date('H:i', strtotime($evento['hora_fim'])) ?>
                                        </div>
                                    </div>
                                    <button class="btn-icon event-action" data-event-id="<?= $evento['id'] ?>">
                                        <i class="fas fa-ellipsis-v"></i>
                                    </button>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </section>

            <!-- Gráficos de Relatórios -->
            <section class="card reports-card">
                <div class="card-header">
                    <h3><i class="fas fa-chart-line"></i> Relatórios</h3>
                    <select id="reportType" class="period-select">
                        <option value="daily">Diário</option>
                        <option value="weekly">Semanal</option>
                        <option value="monthly" selected>Mensal</option>
                        <option value="yearly">Anual</option>
                    </select>
                </div>
                <div class="card-body">
                    <div class="tabs">
                        <button class="tab-btn active" data-tab="financeiro">Financeiro</button>
                        <button class="tab-btn" data-tab="vendas">Vendas</button>
                        <button class="tab-btn" data-tab="clientes">Clientes</button>
                    </div>
                    
                    <div class="tab-content active" id="financeiro">
                        <canvas id="faturamentoChart"></canvas>
                    </div>
                    
                    <div class="tab-content" id="vendas">
                        <canvas id="vendasChart"></canvas>
                    </div>
                    
                    <div class="tab-content" id="clientes">
                        <canvas id="clientesChart"></canvas>
                    </div>
                    
                    <div class="report-summary">
                        <div class="summary-item">
                            <span class="summary-label">Total Faturamento</span>
                            <span class="summary-value"><?= formatarMoeda($relatorios['total_faturamento']) ?></span>
                        </div>
                        <div class="summary-item">
                            <span class="summary-label">Ticket Médio</span>
                            <span class="summary-value"><?= formatarMoeda($relatorios['ticket_medio']) ?></span>
                        </div>
                        <div class="summary-item">
                            <span class="summary-label">Clientes Atendidos</span>
                            <span class="summary-value"><?= $relatorios['clientes_atendidos'] ?></span>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Tickets de Suporte -->
            <section class="card tickets-card">
                <div class="card-header">
                    <h3><i class="fas fa-ticket-alt"></i> Tickets Recentes</h3>
                    <span class="badge"><?= count($tickets) ?> abertos</span>
                </div>
                <div class="card-body">
                    <div class="tickets-list">
                        <?php if (empty($tickets)): ?>
                            <p class="no-tickets">Nenhum ticket aberto</p>
                        <?php else: ?>
                            <?php foreach ($tickets as $ticket): ?>
                                <div class="ticket-item priority-<?= $ticket['prioridade'] ?>">
                                    <div class="ticket-header">
                                        <span class="ticket-id">#<?= $ticket['id'] ?></span>
                                        <span class="ticket-date"><?= formatarData($ticket['data_abertura'], 'd/m H:i') ?></span>
                                    </div>
                                    <h4><?= htmlspecialchars($ticket['titulo']) ?></h4>
                                    <p><?= htmlspecialchars(limitarTexto($ticket['descricao'], 50)) ?>...</p>
                                    <div class="ticket-footer">
                                        <span class="ticket-status"><?= ucfirst($ticket['status']) ?></span>
                                        <span class="ticket-department"><?= $ticket['departamento'] ?></span>
                                        <a href="ticket.php?id=<?= $ticket['id'] ?>" class="btn-link">Ver detalhes</a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                    <div class="card-footer">
                        <a href="tickets.php" class="btn-link">Ver todos os tickets</a>
                    </div>
                </div>
            </section>

            <!-- Mensagens -->
            <section class="card messages-card">
                <div class="card-header">
                    <h3><i class="fas fa-envelope"></i> Mensagens</h3>
                    <button class="btn-sm" id="newMessage"><i class="fas fa-plus"></i> Nova Mensagem</button>
                </div>
                <div class="card-body">
                    <div class="messages-list">
                        <?php if (empty($mensagens)): ?>
                            <p class="no-messages">Nenhuma mensagem recente</p>
                        <?php else: ?>
                            <?php foreach ($mensagens as $msg): ?>
                                <div class="message-item <?= $msg['lida'] ? '' : 'unread' ?>">
                                    <div class="message-sender">
                                        <img src="<?= htmlspecialchars($msg['remetente_foto'] ?? './../img/default-user.png') ?>" alt="Sender">
                                        <span><?= htmlspecialchars($msg['remetente']) ?></span>
                                    </div>
                                    <div class="message-content">
                                        <p><?= htmlspecialchars(limitarTexto($msg['conteudo'], 60)) ?>...</p>
                                        <small><?= formatarData($msg['data_envio'], 'H:i') ?></small>
                                    </div>
                                    <button class="btn-icon message-action" data-message-id="<?= $msg['id'] ?>">
                                        <i class="fas fa-ellipsis-v"></i>
                                    </button>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </section>

            <!-- Status das Mesas -->
            <section class="card tables-card">
                <div class="card-header">
                    <h3><i class="fas fa-chair"></i> Status das Mesas</h3>
                    <span class="badge"><?= $estatisticas['mesas_ocupadas'] ?> ocupadas</span>
                </div>
                <div class="card-body">
                    <div class="tables-grid">
                        <?php foreach ($mesas as $mesa): ?>
                            <div class="table-item status-<?= $mesa['status'] ?>">
                                <div class="table-number">Mesa <?= $mesa['numero'] ?></div>
                                <div class="table-info">
                                    <span class="table-status"><?= ucfirst($mesa['status']) ?></span>
                                    <?php if ($mesa['status'] == 'ocupada'): ?>
                                        <span class="table-time"><?= date('H:i', strtotime($mesa['hora_ocupacao'])) ?></span>
                                        <span class="table-capacity"><?= $mesa['capacidade'] ?> pessoas</span>
                                    <?php endif; ?>
                                </div>
                                <div class="table-actions">
                                    <?php if ($mesa['status'] == 'ocupada'): ?>
                                        <button class="btn-icon btn-free-table" data-table="<?= $mesa['id'] ?>" title="Liberar mesa">
                                            <i class="fas fa-check"></i>
                                        </button>
                                        <button class="btn-icon btn-table-details" data-table="<?= $mesa['id'] ?>" title="Ver detalhes">
                                            <i class="fas fa-info-circle"></i>
                                        </button>
                                    <?php else: ?>
                                        <button class="btn-icon btn-occupy-table" data-table="<?= $mesa['id'] ?>" title="Ocupar mesa">
                                            <i class="fas fa-user-plus"></i>
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="card-footer">
                        <a href="./../API/api/mesa.php" class="btn-link">Gerenciar mesas</a>
                    </div>
                </div>
            </section>

            <!-- Minhas Tarefas -->
            <section class="card tasks-card">
                <div class="card-header">
                    <h3><i class="fas fa-tasks"></i> Minhas Tarefas</h3>
                    <button class="btn-sm" id="addTask"><i class="fas fa-plus"></i> Nova Tarefa</button>
                </div>
                <div class="card-body">
                    <div class="tasks-list">
                        <?php if (empty($tarefas)): ?>
                            <p class="no-tasks">Nenhuma tarefa pendente</p>
                        <?php else: ?>
                            <?php foreach ($tarefas as $tarefa): ?>
                                <div class="task-item priority-<?= $tarefa['prioridade'] ?>">
                                    <label class="task-checkbox">
                                        <input type="checkbox" <?= $tarefa['concluida'] ? 'checked' : '' ?> data-task-id="<?= $tarefa['id'] ?>">
                                        <span class="checkmark"></span>
                                    </label>
                                    <div class="task-content">
                                        <h4><?= htmlspecialchars($tarefa['titulo']) ?></h4>
                                        <p><?= htmlspecialchars(limitarTexto($tarefa['descricao'], 40)) ?></p>
                                        <div class="task-meta">
                                            <span class="task-date">
                                                <i class="fas fa-calendar-alt"></i> 
                                                <?= formatarData($tarefa['data_limite'], 'd/m/Y') ?>
                                            </span>
                                            <span class="task-priority"><?= ucfirst($tarefa['prioridade']) ?></span>
                                        </div>
                                    </div>
                                    <button class="btn-icon task-action" data-task-id="<?= $tarefa['id'] ?>">
                                        <i class="fas fa-ellipsis-v"></i>
                                    </button>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </section>
        </div>

        <!-- Modal para Novo Evento -->
        <div id="eventModal" class="modal">
            <div class="modal-content">
                <div class="modal-header">
                    <h3>Adicionar Novo Evento</h3>
                    <button class="close-modal">&times;</button>
                </div>
                <div class="modal-body">
                    <form id="eventForm">
                        <div class="form-group">
                            <label for="eventTitle">Título</label>
                            <input type="text" id="eventTitle" required>
                        </div>
                        <div class="form-group">
                            <label for="eventDescription">Descrição</label>
                            <textarea id="eventDescription" rows="3"></textarea>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="eventDate">Data</label>
                                <input type="date" id="eventDate" required>
                            </div>
                            <div class="form-group">
                                <label for="eventStartTime">Hora Início</label>
                                <input type="time" id="eventStartTime" required>
                            </div>
                            <div class="form-group">
                                <label for="eventEndTime">Hora Fim</label>
                                <input type="time" id="eventEndTime" required>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="eventColor">Cor</label>
                            <select id="eventColor">
                                <option value="#3498db" selected>Azul</option>
                                <option value="#e74c3c">Vermelho</option>
                                <option value="#2ecc71">Verde</option>
                                <option value="#f39c12">Amarelo</option>
                                <option value="#9b59b6">Roxo</option>
                            </select>
                        </div>
                        <div class="form-actions">
                            <button type="submit" class="btn-primary">Salvar Evento</button>
                            <button type="button" class="btn-secondary close-modal">Cancelar</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Modal para Nova Tarefa -->
        <div id="taskModal" class="modal">
            <div class="modal-content">
                <div class="modal-header">
                    <h3>Adicionar Nova Tarefa</h3>
                    <button class="close-modal">&times;</button>
                </div>
                <div class="modal-body">
                    <form id="taskForm">
                        <div class="form-group">
                            <label for="taskTitle">Título</label>
                            <input type="text" id="taskTitle" required>
                        </div>
                        <div class="form-group">
                            <label for="taskDescription">Descrição</label>
                            <textarea id="taskDescription" rows="3"></textarea>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="taskDueDate">Data Limite</label>
                                <input type="date" id="taskDueDate" required>
                            </div>
                            <div class="form-group">
                                <label for="taskPriority">Prioridade</label>
                                <select id="taskPriority" required>
                                    <option value="baixa">Baixa</option>
                                    <option value="media" selected>Média</option>
                                    <option value="alta">Alta</option>
                                </select>
                            </div>
                        </div>
                        <div class="form-actions">
                            <button type="submit" class="btn-primary">Salvar Tarefa</button>
                            <button type="button" class="btn-secondary close-modal">Cancelar</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </main>

    <!-- JavaScript -->
   <script src="./../../JS/patrao1.js"></script>
    <script src="./../../JS/patrao.js"></script>
    <script>
        // Inicialização dos gráficos
        document.addEventListener('DOMContentLoaded', function() {
            // Gráfico de Faturamento
            const ctxFaturamento = document.getElementById('faturamentoChart').getContext('2d');
            const faturamentoChart = new Chart(ctxFaturamento, {
                type: 'line',
                data: {
                    labels: <?= json_encode($relatorios['meses']) ?>,
                    datasets: [{
                        label: 'Faturamento (MZN)',
                        data: <?= json_encode($relatorios['valores_faturamento']) ?>,
                        backgroundColor: 'rgba(52, 152, 219, 0.2)',
                        borderColor: 'rgba(52, 152, 219, 1)',
                        borderWidth: 2,
                        tension: 0.4,
                        fill: true
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: {
                            position: 'top',
                        },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    return ' ' + context.parsed.y.toLocaleString('pt-BR', {
                                        style: 'currency',
                                        currency: 'MZN'
                                    });
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                callback: function(value) {
                                    return value.toLocaleString('pt-BR', {
                                        style: 'currency',
                                        currency: 'MZN'
                                    });
                                }
                            }
                        }
                    }
                }
            });

            // Gráfico de Vendas
            const ctxVendas = document.getElementById('vendasChart').getContext('2d');
            const vendasChart = new Chart(ctxVendas, {
                type: 'bar',
                data: {
                    labels: <?= json_encode($relatorios['categorias_vendas']) ?>,
                    datasets: [{
                        label: 'Quantidade Vendida',
                        data: <?= json_encode($relatorios['quantidades_vendas']) ?>,
                        backgroundColor: 'rgba(46, 204, 113, 0.7)',
                        borderColor: 'rgba(46, 204, 113, 1)',
                        borderWidth: 1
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

            // Gráfico de Clientes
            const ctxClientes = document.getElementById('clientesChart').getContext('2d');
            const clientesChart = new Chart(ctxClientes, {
                type: 'doughnut',
                data: {
                    labels: ['Novos', 'Recorrentes', 'Inativos'],
                    datasets: [{
                        data: <?= json_encode($relatorios['dados_clientes']) ?>,
                        backgroundColor: [
                            'rgba(52, 152, 219, 0.7)',
                            'rgba(155, 89, 182, 0.7)',
                            'rgba(231, 76, 60, 0.7)'
                        ],
                        borderColor: [
                            'rgba(52, 152, 219, 1)',
                            'rgba(155, 89, 182, 1)',
                            'rgba(231, 76, 60, 1)'
                        ],
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: {
                            position: 'bottom',
                        }
                    }
                }
            });

            // Inicializar calendário
            const calendarEl = document.getElementById('mini-calendar');
            const calendar = new FullCalendar.Calendar(calendarEl, {
                initialView: 'dayGridMonth',
                headerToolbar: false,
                height: 'auto',
                locale: 'pt',
                firstDay: 1,
                dayMaxEvents: true,
                events: <?= json_encode(array_map(function($evento) {
                    return [
                        'title' => $evento['titulo'],
                        'start' => $evento['data'] . 'T' . $evento['hora_inicio'],
                        'end' => $evento['data'] . 'T' . $evento['hora_fim'],
                        'color' => $evento['cor'] ?? '#3498db'
                    ];
                }, $eventos)) ?>
            });
            calendar.render();

            // Atualizar mês atual no calendário
            document.getElementById('currentMonth').textContent = 
                calendar.view.title;

            // Navegação do calendário
            document.getElementById('prevMonth').addEventListener('click', function() {
                calendar.prev();
                document.getElementById('currentMonth').textContent = 
                    calendar.view.title;
            });

            document.getElementById('nextMonth').addEventListener('click', function() {
                calendar.next();
                document.getElementById('currentMonth').textContent = 
                    calendar.view.title;
            });

            // Alternar abas de relatórios
            document.querySelectorAll('.tab-btn').forEach(btn => {
                btn.addEventListener('click', function() {
                    const tabId = this.getAttribute('data-tab');
                    
                    // Atualizar botão ativo
                    document.querySelectorAll('.tab-btn').forEach(b => 
                        b.classList.remove('active'));
                    this.classList.add('active');
                    
                    // Atualizar conteúdo ativo
                    document.querySelectorAll('.tab-content').forEach(content => {
                        content.classList.remove('active');
                        if (content.id === tabId) {
                            content.classList.add('active');
                        }
                    });
                });
            });

            // Alternar tema
            const themeToggle = document.getElementById('themeToggle');
            themeToggle.addEventListener('click', function() {
                document.body.classList.toggle('dark-mode');
                localStorage.setItem('darkMode', document.body.classList.contains('dark-mode'));
                
                // Atualizar ícone
                const icon = this.querySelector('i');
                if (document.body.classList.contains('dark-mode')) {
                    icon.classList.replace('fa-moon', 'fa-sun');
                } else {
                    icon.classList.replace('fa-sun', 'fa-moon');
                }
            });

            // Verificar tema salvo
            if (localStorage.getItem('darkMode') === 'true') {
                document.body.classList.add('dark-mode');
                themeToggle.querySelector('i').classList.replace('fa-moon', 'fa-sun');
            }

            // Modal de Evento
            const eventModal = document.getElementById('eventModal');
            document.getElementById('addEvent').addEventListener('click', function() {
                eventModal.style.display = 'block';
            });

            document.querySelectorAll('.close-modal').forEach(btn => {
                btn.addEventListener('click', function() {
                    eventModal.style.display = 'none';
                    document.getElementById('taskModal').style.display = 'none';
                });
            });

            // Modal de Tarefa
            const taskModal = document.getElementById('taskModal');
            document.getElementById('addTask').addEventListener('click', function() {
                taskModal.style.display = 'block';
            });

            // Fechar modais ao clicar fora
            window.addEventListener('click', function(event) {
                if (event.target === eventModal) {
                    eventModal.style.display = 'none';
                }
                if (event.target === taskModal) {
                    taskModal.style.display = 'none';
                }
            });

            // Formulário de Evento
            document.getElementById('eventForm').addEventListener('submit', function(e) {
                e.preventDefault();
                // Aqui você adicionaria a lógica para salvar o evento
                alert('Evento salvo com sucesso!');
                eventModal.style.display = 'none';
                this.reset();
            });

            // Formulário de Tarefa
            document.getElementById('taskForm').addEventListener('submit', function(e) {
                e.preventDefault();
                // Aqui você adicionaria a lógica para salvar a tarefa
                alert('Tarefa salva com sucesso!');
                taskModal.style.display = 'none';
                this.reset();
            });

            // Atualizar estatísticas com base no período selecionado
            document.getElementById('statsPeriod').addEventListener('change', function() {
                const period = this.value;
                // Aqui você adicionaria a lógica para buscar estatísticas do período selecionado
                console.log('Período selecionado:', period);
            });

            // Atualizar relatórios com base no tipo selecionado
            document.getElementById('reportType').addEventListener('change', function() {
                const type = this.value;
                // Aqui você adicionaria a lógica para buscar relatórios do tipo selecionado
                console.log('Tipo de relatório selecionado:', type);
            });
        });
    </script>
</body>
</html>