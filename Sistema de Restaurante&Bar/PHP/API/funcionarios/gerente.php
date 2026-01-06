<?php
session_start();
include '../../Conexao-e-Acesso-Seguranca/conexao.php';
require '../../Conexao-e-Acesso-Seguranca/acesso.php';
require '../../Conexao-e-Acesso-Seguranca/funcoes_logs.php';
require '../../../../funcoes_restaurantes.php';

// Verificar acesso - apenas gerente pode acessar
verificar_acesso(['gerente']);
$uid = (int)$_SESSION['usuario_id'];
$user = $mysqli->query("SELECT id, nome, cargo, email, celular, bairro, foto_perfil FROM usuarios WHERE id=$uid")->fetch_assoc();

// Processar formulários de gerenciamento
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    processarFormulariosGerenciamento($mysqli, $uid);
}

// Obter dados para o dashboard de gerenciamento
$dados = obterDadosGerenciamento($mysqli);

function processarFormulariosGerenciamento($mysqli, $uid) {
    // Processar alteração de status do restaurante
    if (isset($_POST['alterar_status_restaurante'])) {
        $novo_status = (int)$_POST['novo_status'];
        $mysqli->query("UPDATE configuracoes SET status_restaurante = $novo_status");
        registrarLog($mysqli, $uid, "Alterou status do restaurante para " . ($novo_status ? 'Aberto' : 'Fechado'));
        header("Location: ".$_SERVER['PHP_SELF']);
        exit;
    }
    
    // Processar atualização de horários
    if (isset($_POST['atualizar_horarios'])) {
        $horarios = [
            'seg_sex' => $mysqli->real_escape_string($_POST['seg_sex']),
            'sabado' => $mysqli->real_escape_string($_POST['sabado']),
            'domingo' => $mysqli->real_escape_string($_POST['domingo'])
        ];
        
        $mysqli->query("UPDATE configuracoes SET 
            horario_seg_sex = '{$horarios['seg_sex']}',
            horario_sabado = '{$horarios['sabado']}',
            horario_domingo = '{$horarios['domingo']}'
        ");
        
        registrarLog($mysqli, $uid, "Atualizou horários de funcionamento");
        header("Location: ".$_SERVER['PHP_SELF']."?sucesso=Horários atualizados");
        exit;
    }
}

function obterDadosGerenciamento($mysqli) {
    $dados = [];
    
    // Configurações do restaurante
    $config = $mysqli->query("SELECT status_restaurante, horario_seg_sex, horario_sabado, horario_domingo FROM configuracoes LIMIT 1")->fetch_assoc();
    $dados['config'] = $config ?: [
        'status_restaurante' => 1,
        'horario_seg_sex' => '08:00 - 22:00',
        'horario_sabado' => '09:00 - 23:00',
        'horario_domingo' => '10:00 - 21:00'
    ];
    
    // Estatísticas
    $dados['estatisticas'] = $mysqli->query("
        SELECT 
            (SELECT COUNT(*) FROM usuarios WHERE cargo IN ('funcionario','funcionario-plus')) as total_funcionarios,
            (SELECT COUNT(*) FROM pedidos WHERE DATE(data_pedido) = CURDATE()) as pedidos_hoje,
            (SELECT SUM(valor_total) FROM pedidos WHERE DATE(data_pedido) = CURDATE() AND status = 'concluido') as faturamento_hoje,
            (SELECT COUNT(*) FROM produtos WHERE quantidade_estoque <= estoque_minimo) as estoque_baixo
    ")->fetch_assoc();
    
    // Alertas e notificações
    $dados['alertas'] = $mysqli->query("
        SELECT 
            (SELECT COUNT(*) FROM pedidos WHERE status = 'pendente') as pedidos_pendentes,
            (SELECT COUNT(*) FROM reservas WHERE DATE(data_reserva) = CURDATE()) as reservas_hoje,
            (SELECT COUNT(*) FROM produtos WHERE quantidade_estoque <= 0) as produtos_esgotados
    ")->fetch_assoc();
    
    return $dados;
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gerenciamento - Restaurante & Bar</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="./../../css/admin4.css">
    <link rel="stylesheet" href="./../../../css/mais_vendido1.css">
    <style>
        .status-indicator {
            display: inline-block;
            width: 15px;
            height: 15px;
            border-radius: 50%;
            margin-right: 8px;
        }
        .status-aberto {
            background-color: #28a745;
        }
        .status-fechado {
            background-color: #dc3545;
        }
        .config-card {
            background: #fff;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .config-card h3 {
            margin-top: 0;
            color: #333;
            border-bottom: 1px solid #eee;
            padding-bottom: 10px;
        }
        .horarios-form .form-group {
            margin-bottom: 15px;
        }
        .horarios-form label {
            display: block;
            margin-bottom: 5px;
            font-weight: 600;
        }
        .horarios-form input {
            width: 100%;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
        }
    </style>
</head>
<body class="dashboard-gerente">

<!-- Sidebar (mesma estrutura do seu dashboard principal) -->
<aside class="sidebar">
    <div class="sidebar-header">
        <div class="logo">
            <img src="img/logo-restaurante.png" alt="Restaurante & Bar">
            <span class="nome-restaurante">Restaurante & Bar</span>
        </div>
        <button class="sidebar-toggle"><i class="fas fa-bars"></i></button>
    </div>

    <div class="user-profile">
        <img src="<?= htmlspecialchars($user['foto_perfil'] ?? 'img/default-avatar.jpg') ?>" alt="Foto do Usuário">
        <div class="user-info">
            <h4><?= htmlspecialchars($user['nome'] ?? 'Usuário') ?></h4>
            <span class="cargo"><?= ucfirst(htmlspecialchars($user['cargo'] ?? 'cargo')) ?></span>
        </div>
    </div>

    <nav class="sidebar-nav">
        <ul>
            <li><a href=".../../../dashboard_gerente.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
            <li class="active"><a href=".../../../dashboard_gerente1.php"><i class="fas fa-cog"></i> Gerenciamento</a></li>
            <li><a href=".../../../funcionarios/funcionarios.php"><i class="fas fa-users"></i> Funcionários</a></li>
            <li><a href=".../../../funcionarios/mural.php"><i class="fas fa-comment-alt"></i> Mural</a></li>
            <li class="menu-section">Restaurante</li>
            <li><a href=".../../../cardapio/cardapio.php"><i class="fas fa-utensils"></i> Cardápio</a></li>
            <li><a href="../mesas/mesas.php"><i class="fas fa-chair"></i> Mesas</a></li>
            <li><a href=".../../../pedidos/pedidos.php"><i class="fas fa-receipt"></i> Pedidos</a></li>
            <li class="menu-section">Bar</li>
            <li><a href="../bebidas/bebidas.php"><i class="fas fa-glass-martini-alt"></i> Bebidas</a></li>
            <li><a href="../estoque/estoque-bar.php"><i class="fas fa-warehouse"></i> Estoque Bar</a></li>
            <li class="menu-section">Administração</li>
            <li><a href=".../../../relatorios/relatorios.php"><i class="fas fa-chart-line"></i> Relatórios</a></li>
            <li><a href=".../../../configuracoes/configuracoes.php"><i class="fas fa-cog"></i> Configurações</a></li>
        </ul>
    </nav>

    <div class="sidebar-footer">
        <a href="../logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Sair</a>
    </div>
</aside>

<!-- Main Content -->
<main class="main-content">
    <header class="main-header">
        <h1><i class="fas fa-cog"></i> Painel de Gerenciamento</h1>
        <div class="header-actions">
            <div class="notifications">
                <i class="fas fa-bell"></i>
                <span class="badge"><?= $dados['alertas']['pedidos_pendentes'] ?? 0 ?></span>
            </div>
        </div>
    </header>

    <!-- Status do Restaurante -->
    <section class="config-card">
        <h3>Status do Restaurante</h3>
        <div class="status-info">
            <p>
                <span class="status-indicator status-<?= $dados['config']['status_restaurante'] ? 'aberto' : 'fechado' ?>"></span>
                Status atual: <strong><?= $dados['config']['status_restaurante'] ? 'Aberto' : 'Fechado' ?></strong>
            </p>
            
            <form method="POST" class="status-form">
                <input type="hidden" name="alterar_status_restaurante" value="1">
                <div class="form-group">
                    <label>Alterar status:</label>
                    <select name="novo_status" class="form-control">
                        <option value="1" <?= $dados['config']['status_restaurante'] ? 'selected' : '' ?>>Aberto</option>
                        <option value="0" <?= !$dados['config']['status_restaurante'] ? 'selected' : '' ?>>Fechado</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary">Atualizar Status</button>
            </form>
        </div>
    </section>

    <!-- Horários de Funcionamento -->
    <section class="config-card">
        <h3>Horários de Funcionamento</h3>
        <form method="POST" class="horarios-form" id="horariosForm">
            <input type="hidden" name="atualizar_horarios" value="1">
            
            <div class="form-group">
                <label for="seg_sex">Segunda a Sexta:</label>
                <input type="text" id="seg_sex" name="seg_sex" 
                       value="<?= htmlspecialchars($dados['config']['horario_seg_sex']) ?>" 
                       placeholder="Ex: 08:00 - 22:00" required>
            </div>
            
            <div class="form-group">
                <label for="sabado">Sábado:</label>
                <input type="text" id="sabado" name="sabado" 
                       value="<?= htmlspecialchars($dados['config']['horario_sabado']) ?>" 
                       placeholder="Ex: 09:00 - 23:00" required>
            </div>
            
            <div class="form-group">
                <label for="domingo">Domingo:</label>
                <input type="text" id="domingo" name="domingo" 
                       value="<?= htmlspecialchars($dados['config']['horario_domingo']) ?>" 
                       placeholder="Ex: 10:00 - 21:00" required>
            </div>
            
            <button type="submit" class="btn btn-primary">Salvar Horários</button>
        </form>
    </section>

    <!-- Estatísticas Rápidas -->
    <section class="stats-section">
        <div class="stat-card">
            <div class="stat-icon bg-primary">
                <i class="fas fa-users"></i>
            </div>
            <div class="stat-info">
                <h3><?= $dados['estatisticas']['total_funcionarios'] ?? 0 ?></h3>
                <p>Funcionários</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon bg-success">
                <i class="fas fa-utensils"></i>
            </div>
            <div class="stat-info">
                <h3><?= $dados['estatisticas']['pedidos_hoje'] ?? 0 ?></h3>
                <p>Pedidos Hoje</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon bg-warning">
                <i class="fas fa-exclamation-triangle"></i>
            </div>
            <div class="stat-info">
                <h3><?= $dados['estatisticas']['estoque_baixo'] ?? 0 ?></h3>
                <p>Itens em Falta</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon bg-info">
                <i class="fas fa-money-bill-wave"></i>
            </div>
            <div class="stat-info">
                <h3>MZN <?= number_format((float)($dados['estatisticas']['faturamento_hoje'] ?? 0), 2, ',', '.') ?></h3>
                <p>Faturamento Hoje</p>
            </div>
        </div>
    </section>

    <!-- Alertas e Ações Rápidas -->
    <section class="config-card">
        <h3>Alertas e Ações Rápidas</h3>
        
        <div class="alertas-grid">
            <div class="alerta-card <?= ($dados['alertas']['pedidos_pendentes'] ?? 0) > 0 ? 'alerta-urgente' : '' ?>">
                <i class="fas fa-receipt"></i>
                <h4><?= $dados['alertas']['pedidos_pendentes'] ?? 0 ?> Pedidos Pendentes</h4>
                <a href="../pedidos/pedidos.php?status=pendente" class="btn btn-sm">Ver Pedidos</a>
            </div>
            
            <div class="alerta-card <?= ($dados['alertas']['produtos_esgotados'] ?? 0) > 0 ? 'alerta-urgente' : '' ?>">
                <i class="fas fa-box-open"></i>
                <h4><?= $dados['alertas']['produtos_esgotados'] ?? 0 ?> Produtos Esgotados</h4>
                <a href="../estoque/estoque-bar.php?filter=esgotados" class="btn btn-sm">Ver Estoque</a>
            </div>
            
            <div class="alerta-card">
                <i class="fas fa-calendar-day"></i>
                <h4><?= $dados['alertas']['reservas_hoje'] ?? 0 ?> Reservas Hoje</h4>
                <a href="../reservas/reservas.php?data=<?= date('Y-m-d') ?>" class="btn btn-sm">Ver Reservas</a>
            </div>
        </div>
    </section>
</main>

<!-- JavaScript -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
$(document).ready(function() {
    // Toggle sidebar
    $('.sidebar-toggle').click(function() {
        $('.sidebar').toggleClass('active');
    });
    
    // Validação do formulário de horários
    $('#horariosForm').submit(function(e) {
        let valid = true;
        
        // Validar formato dos horários (simplificado)
        $('input[name="seg_sex"], input[name="sabado"], input[name="domingo"]').each(function() {
            const value = $(this).val().trim();
            if (!value.match(/^\d{2}:\d{2}\s*-\s*\d{2}:\d{2}$/)) {
                alert('Formato de horário inválido. Use o formato: HH:MM - HH:MM');
                $(this).focus();
                valid = false;
                return false;
            }
        });
        
        return valid;
    });
    
    // Notificações
    $('.notifications').click(function() {
        // Aqui você pode implementar um dropdown com as notificações
        alert('Você tem <?= $dados['alertas']['pedidos_pendentes'] ?? 0 ?> pedidos pendentes');
    });
});
</script>
</body>
</html>