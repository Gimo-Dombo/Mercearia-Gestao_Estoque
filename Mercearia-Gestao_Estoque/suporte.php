<?php
session_start();
require 'db.php';
require 'auth.php';

// Verificar se o usuário é administrador
if ($_SESSION['nivel_acesso'] !== 'admin') {
    header("Location: acesso_negado.php");
    exit();
}

// Processar formulário de suporte
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        $action = $_POST['action'];
        
        switch ($action) {
            case 'create_ticket':
                $assunto = $mysqli->real_escape_string($_POST['assunto']);
                $categoria = $mysqli->real_escape_string($_POST['categoria']);
                $prioridade = $mysqli->real_escape_string($_POST['prioridade']);
                $descricao = $mysqli->real_escape_string($_POST['descricao']);
                $usuario_id = $_SESSION['usuario_id'];
                
                $query = "INSERT INTO tickets_suporte (assunto, categoria, prioridade, descricao, usuario_id, status) 
                          VALUES ('$assunto', '$categoria', '$prioridade', '$descricao', $usuario_id, 'aberto')";
                
                if ($mysqli->query($query)) {
                    $ticket_id = $mysqli->insert_id;
                    $sucesso = "Ticket de suporte criado com sucesso! ID: #" . $ticket_id;
                    
                    // Registrar no log
                    $mysqli->query("INSERT INTO logs_sistema (acao, usuario, detalhes) 
                                   VALUES ('Criou ticket de suporte', '{$_SESSION['nome']}', 'Ticket: $assunto')");
                    
                    // Enviar notificação por email (simulado)
                    $this->enviarNotificacaoTicket($ticket_id, $assunto, $prioridade);
                } else {
                    $erro = "Erro ao criar ticket: " . $mysqli->error;
                }
                break;
                
            case 'update_status':
                $ticket_id = intval($_POST['ticket_id']);
                $novo_status = $mysqli->real_escape_string($_POST['novo_status']);
                
                $query = "UPDATE tickets_suporte SET status = '$novo_status' WHERE id = $ticket_id";
                if ($mysqli->query($query)) {
                    $sucesso = "Status do ticket #$ticket_id atualizado para " . ucfirst($novo_status);
                } else {
                    $erro = "Erro ao atualizar status: " . $mysqli->error;
                }
                break;
        }
    }
}

// Obter tickets existentes com paginação
$pagina = isset($_GET['pagina']) ? max(1, intval($_GET['pagina'])) : 1;
$limite = 10;
$offset = ($pagina - 1) * $limite;

$tickets_query = "
    SELECT t.*, u.nome as usuario_nome 
    FROM tickets_suporte t 
    JOIN usuarios u ON t.usuario_id = u.id 
    ORDER BY t.data_criacao DESC
    LIMIT $limite OFFSET $offset
";
$tickets = $mysqli->query($tickets_query)->fetch_all(MYSQLI_ASSOC);

// Contar total de tickets para paginação
$total_tickets = $mysqli->query("SELECT COUNT(*) as total FROM tickets_suporte")->fetch_assoc()['total'];
$total_paginas = ceil($total_tickets / $limite);

// Estatísticas de suporte
$stats = $mysqli->query("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 'aberto' THEN 1 ELSE 0 END) as abertos,
        SUM(CASE WHEN status = 'em_andamento' THEN 1 ELSE 0 END) as em_andamento,
        SUM(CASE WHEN status = 'resolvido' THEN 1 ELSE 0 END) as resolvidos,
        SUM(CASE WHEN prioridade = 'urgente' THEN 1 ELSE 0 END) as urgentes,
        SUM(CASE WHEN data_criacao >= DATE_SUB(NOW(), INTERVAL 7 DAY) THEN 1 ELSE 0 END) as ultima_semana
    FROM tickets_suporte
")->fetch_assoc();

// Obter categorias mais comuns
$categorias_comuns = $mysqli->query("
    SELECT categoria, COUNT(*) as total 
    FROM tickets_suporte 
    GROUP BY categoria 
    ORDER BY total DESC 
    LIMIT 5
")->fetch_all(MYSQLI_ASSOC);

// ... código anterior mantido ...

// Processar ações AJAX
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax_action'])) {
    header('Content-Type: application/json');
    
    switch ($_POST['ajax_action']) {
        case 'get_ticket_details':
            $ticket_id = intval($_POST['ticket_id']);
            $ticket = $mysqli->query("
                SELECT t.*, u.nome as usuario_nome, u.email as usuario_email 
                FROM tickets_suporte t 
                JOIN usuarios u ON t.usuario_id = u.id 
                WHERE t.id = $ticket_id
            ")->fetch_assoc();
            
            if ($ticket) {
                // Obter respostas do ticket
                $respostas = $mysqli->query("
                    SELECT r.*, u.nome as autor_nome 
                    FROM ticket_respostas r 
                    JOIN usuarios u ON r.autor_id = u.id 
                    WHERE r.ticket_id = $ticket_id 
                    ORDER BY r.data_criacao ASC
                ")->fetch_all(MYSQLI_ASSOC);
                
                echo json_encode([
                    'success' => true,
                    'ticket' => $ticket,
                    'respostas' => $respostas
                ]);
            } else {
                echo json_encode(['success' => false, 'error' => 'Ticket não encontrado']);
            }
            exit;
            
        case 'add_response':
            $ticket_id = intval($_POST['ticket_id']);
            $resposta = $mysqli->real_escape_string($_POST['resposta']);
            $autor_id = $_SESSION['usuario_id'];
            
            $query = "INSERT INTO ticket_respostas (ticket_id, autor_id, resposta) 
                      VALUES ($ticket_id, $autor_id, '$resposta')";
            
            if ($mysqli->query($query)) {
                // Atualizar data de modificação do ticket
                $mysqli->query("UPDATE tickets_suporte SET data_modificacao = NOW() WHERE id = $ticket_id");
                
                echo json_encode(['success' => true, 'message' => 'Resposta adicionada com sucesso']);
            } else {
                echo json_encode(['success' => false, 'error' => $mysqli->error]);
            }
            exit;
            
        case 'get_ticket_stats':
            $stats_detalhados = $mysqli->query("
                SELECT 
                    categoria,
                    COUNT(*) as total,
                    AVG(TIMESTAMPDIFF(HOUR, data_criacao, data_modificacao)) as tempo_medio_resolucao
                FROM tickets_suporte 
                WHERE status = 'resolvido'
                GROUP BY categoria
            ")->fetch_all(MYSQLI_ASSOC);
            
            echo json_encode(['success' => true, 'stats' => $stats_detalhados]);
            exit;
    }
}

// ... resto do código anterior ...

// Função para enviar notificação (simulada)
function enviarNotificacaoTicket($ticket_id, $assunto, $prioridade) {
    // Em produção, isso enviaria um email real
    error_log("Notificação: Novo ticket #$ticket_id criado - $assunto (Prioridade: $prioridade)");
    return true;
}
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Suporte - Sistema Mercearia</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/suporte.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <?php include 'includes/header_admin1.php'; ?>

    <div class="container">
        <div class="page-header">
            <h1><i class="fas fa-headset"></i> Sistema de Suporte</h1>
            <p>Central de ajuda e suporte técnico</p>
        </div>

        <!-- Estatísticas Rápidas -->
        <div class="support-stats">
            <div class="stat-card">
                <div class="stat-icon total">
                    <i class="fas fa-ticket-alt"></i>
                </div>
                <div class="stat-content">
                    <h3><?= $stats['total'] ?></h3>
                    <p>Total de Tickets</p>
                    <small><?= $stats['ultima_semana'] ?> esta semana</small>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon open">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="stat-content">
                    <h3><?= $stats['abertos'] ?></h3>
                    <p>Tickets Abertos</p>
                    <small>Aguardando atendimento</small>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon progress">
                    <i class="fas fa-spinner"></i>
                </div>
                <div class="stat-content">
                    <h3><?= $stats['em_andamento'] ?></h3>
                    <p>Em Andamento</p>
                    <small>Em análise</small>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon urgent">
                    <i class="fas fa-exclamation-triangle"></i>
                </div>
                <div class="stat-content">
                    <h3><?= $stats['urgentes'] ?></h3>
                    <p>Urgentes</p>
                    <small>Prioridade máxima</small>
                </div>
            </div>
        </div>

        <div class="support-content">
            <!-- Formulário de Novo Ticket -->
            <div class="support-form-section">
                <div class="section-header">
                    <h2><i class="fas fa-plus-circle"></i> Novo Ticket de Suporte</h2>
                    <button type="button" class="btn btn-outline" onclick="toggleForm()">
                        <i class="fas fa-chevron-down"></i>
                    </button>
                </div>
                
                <?php if (isset($sucesso)): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> <?= $sucesso ?>
                </div>
                <?php endif; ?>
                
                <?php if (isset($erro)): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle"></i> <?= $erro ?>
                </div>
                <?php endif; ?>

                <form method="POST" class="support-form" id="ticketForm">
                    <input type="hidden" name="action" value="create_ticket">
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="assunto">Assunto *</label>
                            <input type="text" id="assunto" name="assunto" required 
                                   placeholder="Descreva brevemente o problema" maxlength="255">
                            <div class="char-counter">
                                <span id="assuntoCounter">0</span>/255
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="categoria">Categoria *</label>
                            <select id="categoria" name="categoria" required>
                                <option value="">Selecione uma categoria</option>
                                <option value="problema_tecnico">Problema Técnico</option>
                                <option value="duvida_funcionalidade">Dúvida sobre Funcionalidade</option>
                                <option value="sugestao_melhoria">Sugestão de Melhoria</option>
                                <option value="problema_pagamento">Problema com Pagamento</option>
                                <option value="bug_sistema">Bug no Sistema</option>
                                <option value="configuracao">Configuração</option>
                                <option value="outro">Outro</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="prioridade">Prioridade *</label>
                            <select id="prioridade" name="prioridade" required>
                                <option value="baixa">Baixa</option>
                                <option value="media" selected>Média</option>
                                <option value="alta">Alta</option>
                                <option value="urgente">Urgente</option>
                            </select>
                            <div class="priority-info" id="priorityInfo">
                                <i class="fas fa-info-circle"></i>
                                <span>Prazo estimado: 2-3 dias úteis</span>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="anexo">Anexar Arquivo (Opcional)</label>
                            <div class="file-upload">
                                <input type="file" id="anexo" name="anexo" accept=".jpg,.jpeg,.png,.pdf,.doc,.docx">
                                <label for="anexo" class="btn btn-outline">
                                    <i class="fas fa-paperclip"></i> Escolher Arquivo
                                </label>
                                <span class="file-name" id="fileName">Nenhum arquivo selecionado</span>
                            </div>
                            <small>Formatos: JPG, PNG, PDF, DOC • Máx: 5MB</small>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="descricao">Descrição Detalhada *</label>
                        <textarea id="descricao" name="descricao" rows="6" required 
                                  placeholder="Descreva o problema em detalhes. Inclua passos para reproduzir o erro, se aplicável."></textarea>
                        <div class="char-counter">
                            <span id="descricaoCounter">0</span> caracteres
                        </div>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary" id="submitBtn">
                            <i class="fas fa-paper-plane"></i> Enviar Ticket
                        </button>
                        <button type="reset" class="btn btn-secondary">
                            <i class="fas fa-undo"></i> Limpar
                        </button>
                        <button type="button" class="btn btn-outline" onclick="salvarRascunho()">
                            <i class="fas fa-save"></i> Salvar Rascunho
                        </button>
                    </div>
                </form>
            </div>

            <!-- Insights e Análises -->
            <div class="insights-section">
                <div class="section-header">
                    <h2><i class="fas fa-chart-bar"></i> Insights do Suporte</h2>
                </div>
                <div class="insights-grid">
                    <div class="insight-card">
                        <h4>Categorias Mais Comuns</h4>
                        <div class="categories-list">
                            <?php foreach ($categorias_comuns as $categoria): ?>
                            <div class="category-item">
                                <span class="category-name"><?= ucfirst(str_replace('_', ' ', $categoria['categoria'])) ?></span>
                                <span class="category-count"><?= $categoria['total'] ?></span>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div class="insight-card">
                        <h4>Tempo Médio de Resposta</h4>
                        <div class="response-time">
                            <div class="time-metric">
                                <span class="time-value">4.2h</span>
                                <span class="time-label">Primeira resposta</span>
                            </div>
                            <div class="time-metric">
                                <span class="time-value">18.5h</span>
                                <span class="time-label">Resolução total</span>
                            </div>
                        </div>
                    </div>
                    <div class="insight-card">
                        <h4>Satisfação do Cliente</h4>
                        <div class="satisfaction">
                            <div class="satisfaction-score">
                                <span class="score">4.7</span>
                                <span class="score-max">/5.0</span>
                            </div>
                            <div class="satisfaction-stars">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i class="fas fa-star <?= $i <= 4 ? 'active' : '' ?>"></i>
                                <?php endfor; ?>
                            </div>
                            <small>Baseado em 47 avaliações</small>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Lista de Tickets Existentes -->
            <div class="tickets-section">
                <div class="section-header">
                    <h2><i class="fas fa-list"></i> Tickets Recentes</h2>
                    <div class="section-actions">
                        <div class="search-box">
                            <input type="text" id="ticketSearch" placeholder="Buscar tickets...">
                            <i class="fas fa-search"></i>
                        </div>
                        <div class="filter-buttons">
                            <button class="btn btn-secondary active" data-filter="todos">Todos</button>
                            <button class="btn btn-warning" data-filter="aberto">Abertos</button>
                            <button class="btn btn-info" data-filter="em_andamento">Em Andamento</button>
                            <button class="btn btn-success" data-filter="resolvido">Resolvidos</button>
                            <button class="btn btn-danger" data-filter="urgente">Urgentes</button>
                        </div>
                    </div>
                </div>

                <div class="tickets-list" id="ticketsList">
                    <?php foreach ($tickets as $ticket): ?>
                    <div class="ticket-item" data-status="<?= $ticket['status'] ?>" data-priority="<?= $ticket['prioridade'] ?>" data-id="<?= $ticket['id'] ?>">
                        <div class="ticket-header">
                            <div class="ticket-info">
                                <h4>
                                    <span class="ticket-id">#<?= $ticket['id'] ?></span>
                                    <?= htmlspecialchars($ticket['assunto']) ?>
                                    <?php if ($ticket['prioridade'] === 'urgente'): ?>
                                        <span class="urgent-badge"><i class="fas fa-bolt"></i> URGENTE</span>
                                    <?php endif; ?>
                                </h4>
                                <div class="ticket-meta">
                                    <span class="ticket-category category-<?= $ticket['categoria'] ?>">
                                        <i class="fas fa-tag"></i> <?= ucfirst(str_replace('_', ' ', $ticket['categoria'])) ?>
                                    </span>
                                    <span class="ticket-priority priority-<?= $ticket['prioridade'] ?>">
                                        <i class="fas fa-flag"></i> <?= ucfirst($ticket['prioridade']) ?>
                                    </span>
                                    <span class="ticket-date">
                                        <i class="far fa-clock"></i> <?= date('d/m/Y H:i', strtotime($ticket['data_criacao'])) ?>
                                    </span>
                                    <span class="ticket-user">
                                        <i class="fas fa-user"></i> <?= $ticket['usuario_nome'] ?>
                                    </span>
                                </div>
                            </div>
                            <div class="ticket-status">
                                <span class="status-badge status-<?= $ticket['status'] ?>">
                                    <?= ucfirst(str_replace('_', ' ', $ticket['status'])) ?>
                                </span>
                                <div class="ticket-actions-dropdown">
                                    <button class="btn-icon" onclick="toggleDropdown(this)">
                                        <i class="fas fa-ellipsis-v"></i>
                                    </button>
                                    <div class="dropdown-menu">
                                        <button onclick="verDetalhesTicket(<?= $ticket['id'] ?>)">
                                            <i class="fas fa-eye"></i> Ver Detalhes
                                        </button>
                                        <button onclick="responderTicket(<?= $ticket['id'] ?>)">
                                            <i class="fas fa-reply"></i> Responder
                                        </button>
                                        <button onclick="atribuirTicket(<?= $ticket['id'] ?>)">
                                            <i class="fas fa-user-plus"></i> Atribuir
                                        </button>
                                        <?php if ($ticket['status'] === 'aberto'): ?>
                                        <button onclick="alterarStatus(<?= $ticket['id'] ?>, 'em_andamento')">
                                            <i class="fas fa-play"></i> Iniciar
                                        </button>
                                        <?php elseif ($ticket['status'] === 'em_andamento'): ?>
                                        <button onclick="alterarStatus(<?= $ticket['id'] ?>, 'resolvido')">
                                            <i class="fas fa-check"></i> Resolver
                                        </button>
                                        <?php endif; ?>
                                        <button class="danger" onclick="fecharTicket(<?= $ticket['id'] ?>)">
                                            <i class="fas fa-times"></i> Fechar
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="ticket-body">
                            <p><?= nl2br(htmlspecialchars($ticket['descricao'])) ?></p>
                        </div>
                        <div class="ticket-footer">
                            <div class="ticket-stats">
                                <span class="stat"><i class="fas fa-comment"></i> 2 respostas</span>
                                <span class="stat"><i class="fas fa-eye"></i> 15 visualizações</span>
                                <span class="stat"><i class="fas fa-clock"></i> <?= $this->calcularTempoDecorrido($ticket['data_criacao']) ?></span>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <!-- Paginação -->
                <?php if ($total_paginas > 1): ?>
                <div class="pagination">
                    <?php if ($pagina > 1): ?>
                        <a href="?pagina=<?= $pagina - 1 ?>" class="page-link">
                            <i class="fas fa-chevron-left"></i> Anterior
                        </a>
                    <?php endif; ?>
                    
                    <?php for ($i = 1; $i <= $total_paginas; $i++): ?>
                        <a href="?pagina=<?= $i ?>" class="page-link <?= $i == $pagina ? 'active' : '' ?>">
                            <?= $i ?>
                        </a>
                    <?php endfor; ?>
                    
                    <?php if ($pagina < $total_paginas): ?>
                        <a href="?pagina=<?= $pagina + 1 ?>" class="page-link">
                            Próxima <i class="fas fa-chevron-right"></i>
                        </a>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Recursos de Ajuda -->
        <div class="help-resources">
            <h2><i class="fas fa-life-ring"></i> Recursos de Ajuda</h2>
            <div class="resources-grid">
                <div class="resource-card">
                    <i class="fas fa-book"></i>
                    <h3>Documentação</h3>
                    <p>Guia completo do sistema com tutoriais e exemplos</p>
                    <a href="#" class="btn btn-outline">Acessar</a>
                </div>
                <div class="resource-card">
                    <i class="fas fa-video"></i>
                    <h3>Videoaulas</h3>
                    <p>Tutoriais em vídeo para aprender a usar o sistema</p>
                    <a href="#" class="btn btn-outline">Assistir</a>
                </div>
                <div class="resource-card">
                    <i class="fas fa-question-circle"></i>
                    <h3>FAQ</h3>
                    <p>Perguntas frequentes e soluções comuns</p>
                    <a href="#" class="btn btn-outline">Ver FAQ</a>
                </div>
                <div class="resource-card">
                    <i class="fas fa-phone-alt"></i>
                    <h3>Contato Direto</h3>
                    <p>+258 84 123 4567<br>suporte@mercearia.co.mz</p>
                    <a href="#" class="btn btn-outline">Contatar</a>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal de Detalhes do Ticket -->
    <div id="ticketModal" class="modal">
        <div class="modal-content modal-lg">
            <div class="modal-header">
                <h3><i class="fas fa-ticket-alt"></i> Detalhes do Ticket</h3>
                <button class="close-modal">&times;</button>
            </div>
            <div class="modal-body" id="ticketModalContent">
                <!-- Conteúdo carregado via JavaScript -->
            </div>
        </div>
    </div>


    
<!-- Adicionar estas seções antes do fechamento do body -->

<!-- Modal de Estatísticas Detalhadas -->
<div id="statsModal" class="modal">
    <div class="modal-content modal-lg">
        <div class="modal-header">
            <h3><i class="fas fa-chart-line"></i> Estatísticas Detalhadas</h3>
            <button class="close-modal">&times;</button>
        </div>
        <div class="modal-body">
            <div class="stats-tabs">
                <button class="tab-button active" data-tab="categorias">Por Categoria</button>
                <button class="tab-button" data-tab="tempos">Tempos de Resposta</button>
                <button class="tab-button" data-tab="analise">Análise de Tendências</button>
            </div>
            
            <div class="tab-content active" id="categoriasTab">
                <div class="stats-grid" id="categoriasStats">
                    <!-- Carregado via JavaScript -->
                </div>
            </div>
            
            <div class="tab-content" id="temposTab">
                <div class="time-metrics" id="timeMetrics">
                    <!-- Carregado via JavaScript -->
                </div>
            </div>
            
            <div class="tab-content" id="analiseTab">
                <div class="trend-analysis" id="trendAnalysis">
                    <!-- Carregado via JavaScript -->
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal de Configurações -->
<div id="settingsModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class="fas fa-cog"></i> Configurações do Suporte</h3>
            <button class="close-modal">&times;</button>
        </div>
        <div class="modal-body">
            <form id="settingsForm">
                <div class="form-group">
                    <label>Notificações por Email</label>
                    <div class="switch-group">
                        <label class="switch">
                            <input type="checkbox" name="notificacoes_email" checked>
                            <span class="slider"></span>
                        </label>
                        <span>Receber notificações de novos tickets</span>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Limite de Tickets por Página</label>
                    <select name="limite_tickets" class="form-control">
                        <option value="10">10 tickets</option>
                        <option value="25" selected>25 tickets</option>
                        <option value="50">50 tickets</option>
                        <option value="100">100 tickets</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Assinatura de Resposta</label>
                    <textarea name="assinatura" rows="3" placeholder="Sua assinatura para respostas..." class="form-control"></textarea>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Salvar Configurações</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Template para Resposta Rápida -->
<div id="quickResponseTemplate" style="display: none;">
    <div class="quick-response">
        <h4>Respostas Rápidas</h4>
        <div class="response-buttons">
            <button class="btn btn-outline" data-response="Obrigado pelo seu ticket. Estamos analisando o problema e retornaremos em breve.">
                Resposta Padrão
            </button>
            <button class="btn btn-outline" data-response="Precisamos de mais informações para ajudar com seu problema. Poderia fornecer mais detalhes?">
                Solicitar Mais Informações
            </button>
            <button class="btn btn-outline" data-response="Este problema já foi identificado e nossa equipe está trabalhando na solução.">
                Problema Conhecido
            </button>
            <button class="btn btn-outline" data-response="Verificamos e o problema foi resolvido. Por favor, confirme se está funcionando corretamente.">
                Problema Resolvido
            </button>
        </div>
    </div>
</div>

    <?php include 'includes/footer.php'; ?>

    <script src="js/suporte.js"></script>
</body>
</html>

<?php
// Função auxiliar para calcular tempo decorrido
function calcularTempoDecorrido($data) {
    $agora = new DateTime();
    $data_ticket = new DateTime($data);
    $diferenca = $agora->diff($data_ticket);
    
    if ($diferenca->d > 0) {
        return $diferenca->d . ' dias atrás';
    } elseif ($diferenca->h > 0) {
        return $diferenca->h . ' horas atrás';
    } else {
        return $diferenca->i . ' minutos atrás';
    }
}
?>