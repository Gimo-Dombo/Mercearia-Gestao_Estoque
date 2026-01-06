<?php
function getUsuarioLogado($mysqli, $uid) {
    $stmt = $mysqli->prepare("SELECT * FROM usuarios WHERE id = ?");
    $stmt->bind_param("i", $uid);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_assoc();
}

function getNotificacoes($mysqli, $uid) {
    $notificacoes = [];
    $stmt = $mysqli->prepare("SELECT * FROM notificacoes WHERE usuario_id = ? OR usuario_id IS NULL ORDER BY data DESC LIMIT 5");
    $stmt->bind_param("i", $uid);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($n = $result->fetch_assoc()) {
        $notificacoes[] = $n;
    }
    
    return $notificacoes;
}

function getNumNovasNotificacoes($mysqli, $uid) {
    $stmt = $mysqli->prepare("SELECT COUNT(*) as total FROM notificacoes WHERE usuario_id = ? AND lida = 0");
    $stmt->bind_param("i", $uid);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_assoc()['total'];
}

function getEstatisticas($mysqli) {
    // Consultas mais robustas com comparação período anterior
    $funcionarios = $mysqli->query("SELECT COUNT(*) as total FROM usuarios WHERE cargo LIKE 'funcionario%'")->fetch_assoc()['total'];
    $funcionariosMesPassado = $mysqli->query("SELECT COUNT(*) as total FROM usuarios WHERE cargo LIKE 'funcionario%' AND created_at < DATE_SUB(CURDATE(), INTERVAL 1 MONTH)")->fetch_assoc()['total'];
    
    $faturamento = $mysqli->query("SELECT SUM(valor_total) as total FROM pagamentos WHERE DATE(data_pagamento) = CURDATE()")->fetch_assoc()['total'] ?? 0;
    $faturamentoOntem = $mysqli->query("SELECT SUM(valor_total) as total FROM pagamentos WHERE DATE(data_pagamento) = DATE_SUB(CURDATE(), INTERVAL 1 DAY)")->fetch_assoc()['total'] ?? 0;
    
    return [
        'funcionarios' => $funcionarios,
        'funcionarios_variacao' => $funcionariosMesPassado ? round((($funcionarios - $funcionariosMesPassado)/$funcionariosMesPassado)*100) : 0,
        'presentes' => $mysqli->query("SELECT COUNT(*) as total FROM presencas WHERE data = CURDATE() AND status = 'presente'")->fetch_assoc()['total'],
        'faltas' => $mysqli->query("SELECT COUNT(*) as total FROM presencas WHERE data = CURDATE() AND status = 'falta'")->fetch_assoc()['total'],
        'horas_extras' => $mysqli->query("SELECT SUM(horas_extras) as total FROM pontos WHERE MONTH(data) = MONTH(CURDATE())")->fetch_assoc()['total'] ?? 0,
        'mesas_ocupadas' => $mysqli->query("SELECT COUNT(*) as total FROM mesas WHERE status = 'ocupada'")->fetch_assoc()['total'],
        'total_mesas' => $mysqli->query("SELECT COUNT(*) as total FROM mesas")->fetch_assoc()['total'],
        'pedidos_hoje' => $mysqli->query("SELECT COUNT(*) as total FROM pedidos WHERE DATE(data_pedido) = CURDATE()")->fetch_assoc()['total'],
        'faturamento' => $faturamento,
        'faturamento_variacao' => $faturamentoOntem ? round((($faturamento - $faturamentoOntem)/$faturamentoOntem)*100) : 0,
        'produtividade' => calcularProdutividade($mysqli),
        'produtividade_variacao' => calcularVariacaoProdutividade($mysqli)
    ];
}

function getEventos($mysqli) {
    $eventos = [];
    $res = $mysqli->query("SELECT * FROM eventos WHERE data >= CURDATE() ORDER BY data ASC LIMIT 5");
    while ($e = $res->fetch_assoc()) {
        $eventos[] = $e;
    }
    return $eventos;
}

/* function fetchTickets($mysqli) {
    $tickets = [];
    $res = $mysqli->query("SELECT * FROM tickets WHERE status = 'aberto' ORDER BY prioridade DESC, data_abertura ASC LIMIT 5");
    
    while ($t = $res->fetch_assoc()) {
        $tickets[] = $t;
    }
    
    return $tickets;
} */

/* fetchMessages function removed to avoid redeclaration error. */

if (!function_exists('fetchTables')) {
    function fetchTables($mysqli) {
        $tables = [];
        $res = $mysqli->query("SELECT * FROM mesas ORDER BY numero");
        
        while ($t = $res->fetch_assoc()) {
            $tables[] = $t;
        }
        
        return $tables;
    }
}

function getRelatoriosMensais($mysqli) {
    // Retorna dados dos últimos 30 dias para os gráficos
    $dias = [];
    $faturamento = [];
    $pedidos = [];
    
    for ($i = 29; $i >= 0; $i--) {
        $date = date('Y-m-d', strtotime("-$i days"));
        $dias[] = date('d/m', strtotime($date));
        
        $res = $mysqli->query("SELECT SUM(valor_total) as total FROM pagamentos WHERE DATE(data_pagamento) = '$date'");
        $faturamento[] = $res->fetch_assoc()['total'] ?? 0;
        
        $res = $mysqli->query("SELECT COUNT(*) as total FROM pedidos WHERE DATE(data_pedido) = '$date'");
        $pedidos[] = $res->fetch_assoc()['total'] ?? 0;
    }
    
    return [
        'dias' => $dias,
        'faturamento' => $faturamento,
        'pedidos' => $pedidos
    ];
}

function getTarefasUsuario($mysqli, $userId) {
    $tarefas = [];
    $stmt = $mysqli->prepare("SELECT * FROM tarefas WHERE usuario_id = ? AND concluida = 0 ORDER BY prazo ASC LIMIT 5");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($t = $result->fetch_assoc()) {
        $tarefas[] = $t;
    }
    
    return $tarefas;
}

function getEquipe($mysqli) {
    $equipe = [];
    $res = $mysqli->query("
        SELECT u.id, u.nome, u.cargo, u.avatar, 
               (SELECT COUNT(*) FROM presencas p WHERE p.usuario_id = u.id AND p.data = CURDATE() AND p.status = 'presente') as presente
        FROM usuarios u
        WHERE u.cargo LIKE 'funcionario%'
        ORDER BY u.nome
        LIMIT 5
    ");
    
    while ($e = $res->fetch_assoc()) {
        $equipe[] = $e;
    }
    
    return $equipe;
}

function getProdutosMaisVendidos($mysqli, $limit = 5) {
    $produtos = [];
    $res = $mysqli->query("
        SELECT p.id, p.nome, 
               SUM(ip.quantidade) as quantidade_vendida,
               SUM(ip.quantidade * ip.preco_unitario) as total_vendido
        FROM itens_pedido ip    
        JOIN produtos p ON ip.produto_id = p.id
        JOIN pedidos ped ON ip.pedido_id = ped.id
        WHERE ped.status = 'finalizado' AND ped.data_pedido >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)     
        GROUP BY p.id
        ORDER BY quantidade_vendida DESC    
        LIMIT $limit
    "); 
    while ($p = $res->fetch_assoc()) {
        $produtos[] = $p;
    }   
    return $produtos;
}
function calcularProdutividade($mysqli) {
    $res = $mysqli->query("SELECT COUNT(*) as total FROM pontos WHERE MONTH(data) = MONTH(CURDATE())");
    $totalPontos = $res->fetch_assoc()['total'] ?? 0;
    
    $res = $mysqli->query("SELECT COUNT(*) as total FROM presencas WHERE MONTH(data) = MONTH(CURDATE()) AND status = 'presente'");
    $totalPresentes = $res->fetch_assoc()['total'] ?? 0;
    
    return $totalPontos > 0 ? round(($totalPresentes / $totalPontos) * 100, 2) : 0;
}       
function calcularVariacaoProdutividade($mysqli) {
    $res = $mysqli->query("SELECT COUNT(*) as total FROM pontos WHERE MONTH(data) = MONTH(CURDATE()) - 1");
    $totalPontosMesAnterior = $res->fetch_assoc()['total'] ?? 0;
    
    $res = $mysqli->query("SELECT COUNT(*) as total FROM presencas WHERE MONTH(data) = MONTH(CURDATE()) - 1 AND status = 'presente'");
    $totalPresentesMesAnterior = $res->fetch_assoc()['total'] ?? 0;
    
    if ($totalPontosMesAnterior == 0) return 0;
    
    $produtividadeAtual = calcularProdutividade($mysqli);
    $produtividadeAnterior = $totalPresentesMesAnterior > 0 ? round(($totalPresentesMesAnterior / $totalPontosMesAnterior) * 100, 2) : 0;
    
    return round((($produtividadeAtual - $produtividadeAnterior) / $produtividadeAnterior) * 100, 2);
}   
function getUltimosPedidos($mysqli, $limit = 5) {
    $pedidos = [];
    $res = $mysqli->query("
        SELECT p.id, p.data_pedido, p.status, 
               SUM(ip.quantidade * ip.preco_unitario) as total
        FROM pedidos p
        JOIN itens_pedido ip ON p.id = ip.pedido_id
        WHERE p.data_pedido >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
        GROUP BY p.id
        ORDER BY p.data_pedido DESC
        LIMIT $limit
    ");
    
    while ($ped = $res->fetch_assoc()) {
        $pedidos[] = $ped;
    }
    
    return $pedidos;
}       
function getUltimasVendas($mysqli, $limit = 5) {
    $vendas = [];
    $res = $mysqli->query("
        SELECT v.id, v.data_venda, v.total, u.nome as vendedor
        FROM vendas v
        JOIN usuarios u ON v.vendedor_id = u.id
        WHERE v.data_venda >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
        ORDER BY v.data_venda DESC
        LIMIT $limit
    ");
    
    while ($venda = $res->fetch_assoc()) {
        $vendas[] = $venda;
    }
    
    return $vendas;
}   
function getUltimosLogs($mysqli, $limit = 5) {
    $logs = [];
    $res = $mysqli->query("
        SELECT l.*, u.nome as usuario_nome 
        FROM logs_atividade l
        JOIN usuarios u ON l.funcionario_id = u.id
        ORDER BY l.data_hora DESC
        LIMIT $limit
    ");
    
    while ($log = $res->fetch_assoc()) {
        $logs[] = $log;
    }
    
    return $logs;
}   
function getUltimasMensagens($mysqli, $userId, $limit = 5) {
    $mensagens = [];
    $stmt = $mysqli->prepare("
        SELECT m.*, u.nome as remetente_nome 
        FROM mensagens m
        JOIN usuarios u ON m.remetente_id = u.id
        WHERE m.destinatario_id = ?
        ORDER BY m.data_envio DESC
        LIMIT ?
    ");
    $stmt->bind_param("ii", $userId, $limit);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($msg = $result->fetch_assoc()) {
        $mensagens[] = $msg;
    }
    
    return $mensagens;
}       
function getUltimasTarefas($mysqli, $userId, $limit = 5) {
    $tarefas = [];
    $stmt = $mysqli->prepare("SELECT * FROM tarefas WHERE usuario_id = ? AND concluida = 0 ORDER BY prazo ASC LIMIT ?");
    $stmt->bind_param("ii", $userId, $limit);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($tarefa = $result->fetch_assoc()) {
        $tarefas[] = $tarefa;
    }
    
    return $tarefas;
}       
function getUltimasNotificacoes($mysqli, $userId, $limit = 5) {
    $notificacoes = [];
    $stmt = $mysqli->prepare("SELECT * FROM notificacoes WHERE usuario_id = ? OR usuario_id IS NULL ORDER BY data DESC LIMIT ?");
    $stmt->bind_param("ii", $userId, $limit);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($notificacao = $result->fetch_assoc()) {
        $notificacoes[] = $notificacao;
    }
    
    return $notificacoes;
}   
function getUltimasPresencas($mysqli, $userId, $limit = 5) {
    $presencas = [];
    $stmt = $mysqli->prepare("
        SELECT p.*, u.nome as usuario_nome 
        FROM presencas p
        JOIN usuarios u ON p.usuario_id = u.id
        WHERE p.usuario_id = ?
        ORDER BY p.data DESC
        LIMIT ?
    ");
    $stmt->bind_param("ii", $userId, $limit);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($presenca = $result->fetch_assoc()) {
        $presencas[] = $presenca;
    }
    
    return $presencas;
}       
function getUltimosPontos($mysqli, $userId, $limit = 5) {
    $pontos = [];
    $stmt = $mysqli->prepare("
        SELECT p.*, u.nome as usuario_nome 
        FROM pontos p
        JOIN usuarios u ON p.usuario_id = u.id
        WHERE p.usuario_id = ?
        ORDER BY p.data DESC
        LIMIT ?
    ");
    $stmt->bind_param("ii", $userId, $limit);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($ponto = $result->fetch_assoc()) {
        $pontos[] = $ponto;
    }
    
    return $pontos;
}       
function getUltimosEventos($mysqli, $limit = 5) {
    $eventos = [];
    $res = $mysqli->query("SELECT * FROM eventos WHERE data >= CURDATE() ORDER BY data ASC LIMIT $limit");
    
    while ($evento = $res->fetch_assoc()) {
        $eventos[] = $evento;
    }
    
    return $eventos;
}       
function getUltimasMesas($mysqli, $limit = 5) {
    $mesas = [];
    $res = $mysqli->query("SELECT * FROM mesas ORDER BY numero LIMIT $limit");
    
    while ($mesa = $res->fetch_assoc()) {
        $mesas[] = $mesa;
    }
    
    return $mesas;
}   
function getUltimosProdutos($mysqli, $limit = 5) {
    $produtos = [];
    $res = $mysqli->query("
        SELECT p.*, SUM(ip.quantidade) as total_vendido
        FROM produtos p
        LEFT JOIN itens_pedido ip ON p.id = ip.produto_id
        GROUP BY p.id
        ORDER BY total_vendido DESC
        LIMIT $limit
    ");
    
    while ($produto = $res->fetch_assoc()) {
        $produtos[] = $produto;
    }
    
    return $produtos;
}   