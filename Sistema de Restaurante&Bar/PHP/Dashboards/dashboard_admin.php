<?php
session_start();
require __DIR__ . '/../Conexao-e-Acesso-Seguranca/conexao.php';

// Verifica se o usuário está logado

if (!isset($_SESSION['usuario_id'])) {
    header("Location: ./../Login-RegistoUtilizadores/login.html ");
    exit;
}

    

// Obtém dados do usuário
$uid = (int)$_SESSION['usuario_id'];
$sql = "SELECT * FROM usuarios WHERE id = $uid";
$res = $mysqli->query($sql);

if ($res->num_rows === 0) {
    die("Usuário não encontrado");
}

$user = $res->fetch_assoc();

// Função para upload de imagem
function upload_imagem($file, $prefixo = '') {
    $diretorio = __DIR__ . '/../../../uploads/';
    if (!is_dir($diretorio)) {
        mkdir($diretorio, 0755, true);
    }

    $extensao = pathinfo($file['name'], PATHINFO_EXTENSION);
    $nome_arquivo = $prefixo . '_' . time() . '.' . $extensao;
    $caminho_completo = $diretorio . $nome_arquivo;

    // Verifica se é uma imagem válida
    $check = getimagesize($file['tmp_name']);
    if ($check === false) {
        return false;
    }

    // Limita o tamanho do arquivo (5MB)
    if ($file['size'] > 5000000) {
        return false;
    }

    // Tipos de arquivo permitidos
    $tipos_permitidos = ['jpg', 'jpeg', 'png', 'gif'];
    if (!in_array(strtolower($extensao), $tipos_permitidos)) {
        return false;
    }

    if (move_uploaded_file($file['tmp_name'], $caminho_completo)) {
        return $nome_arquivo;
    }

    return false;
}

// Função para obter notificações
function getNotificacoes($mysqli, $uid, $limit = 5) {
    $query = "SELECT n.*, 
                     CASE 
                         WHEN n.tipo = 'pedido' THEN 'fa-exclamation-circle'
                         WHEN n.tipo = 'cliente' THEN 'fa-users'
                         WHEN n.tipo = 'sistema' THEN 'fa-tools'
                         ELSE 'fa-info-circle'
                     END as icone
              FROM notificacoes n
              WHERE n.lida = 0 AND (n.usuario_id = ? OR n.usuario_id IS NULL)
              ORDER BY n.data_criacao DESC
              LIMIT ?";
    
    $stmt = $mysqli->prepare($query);
    $stmt->bind_param("ii", $uid, $limit);
    $stmt->execute();
    return $stmt->get_result();
}

// Função para registrar logs
function registrarLog($mysqli, $usuario_id, $acao, $detalhes = null, $tipo = 'info') {
    $ip = $_SERVER['REMOTE_ADDR'];
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    $pagina = $_SERVER['REQUEST_URI'] ?? '';
    
    $stmt = $mysqli->prepare("
        INSERT INTO logs (usuario_id, acao, detalhes, tipo, ip_address, user_agent, pagina) 
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");
    
    $detalhes_json = $detalhes ? json_encode($detalhes) : null;
    $stmt->bind_param("issssss", $usuario_id, $acao, $detalhes_json, $tipo, $ip, $user_agent, $pagina);
    return $stmt->execute();
}

// Função para verificar alertas do sistema
function verificarAlertasSistema($mysqli) {
    // Alertas de estoque baixo
    $estoque_baixo = $mysqli->query("
        SELECT COUNT(*) as total FROM produtos 
        WHERE quantidade_estoque <= estoque_minimo
    ")->fetch_assoc()['total'];
    
    if ($estoque_baixo > 0) {
        $mensagem = "$estoque_baixo produto(s) com estoque abaixo do mínimo";
        $mysqli->query("INSERT INTO alertas (titulo, mensagem, prioridade, tipo) 
                        VALUES ('Estoque Baixo', '$mensagem', 2, 'estoque')
                        ON DUPLICATE KEY UPDATE mensagem = '$mensagem'");
    }

    // Alertas de pedidos pendentes
    $pedidos_pendentes = $mysqli->query("
        SELECT COUNT(*) as total FROM pedidos 
        WHERE status = 'pendente' AND data_pedido < NOW() - INTERVAL 24 HOUR
    ")->fetch_assoc()['total'];
    
    if ($pedidos_pendentes > 0) {
        $mensagem = "$pedidos_pendentes pedido(s) pendente(s) há mais de 24h";
        $mysqli->query("INSERT INTO alertas (titulo, mensagem, prioridade, tipo) 
                        VALUES ('Pedidos Atrasados', '$mensagem', 3, 'pedido')
                        ON DUPLICATE KEY UPDATE mensagem = '$mensagem'");
    }
}

// Verifica alertas do sistema
verificarAlertasSistema($mysqli);

// Atualização de perfil
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Validação de dados
    $nome = $mysqli->real_escape_string(trim($_POST['nome']));
    $idade = (int)$_POST['idade'];
    $residencia = $mysqli->real_escape_string(trim($_POST['bairro']));
    $celular = $mysqli->real_escape_string(trim($_POST['celular']));
    
    // Upload de foto de perfil
    $foto_perfil = $user['foto_perfil'];
    if (!empty($_FILES['foto_perfil']['name'])) {
        $nova_foto = upload_imagem($_FILES['foto_perfil'], 'perfil_'.$uid);
        if ($nova_foto !== false) {
            // Remove a foto antiga se existir
            if (!empty($foto_perfil) && file_exists(__DIR__ . '/../../../uploads/' . $foto_perfil)) {
                unlink(__DIR__ . '/../../../uploads/' . $foto_perfil);
            }
            $foto_perfil = $nova_foto;
        } else {
            $_SESSION['mensagem'] = ['tipo' => 'erro', 'texto' => 'Erro no upload da imagem. Verifique o formato e tamanho (máx. 5MB).'];
        }
    }

    // Atualiza senha se fornecida
    $senha_atualizada = '';
    if (!empty($_POST['senha_atual']) && !empty($_POST['nova_senha'])) {
        if (password_verify($_POST['senha_atual'], $user['senha'])) {
            $nova_senha_hash = password_hash($_POST['nova_senha'], PASSWORD_DEFAULT);
            $senha_atualizada = ", senha = '$nova_senha_hash'";
            $_SESSION['mensagem'] = ['tipo' => 'sucesso', 'texto' => 'Senha atualizada com sucesso!'];
        } else {
            $_SESSION['mensagem'] = ['tipo' => 'erro', 'texto' => 'Senha atual incorreta.'];
        }
    }

    // Atualiza o perfil no banco de dados
    $sql = "UPDATE usuarios SET 
                nome = '$nome',
                idade = $idade,
                bairro = '$residencia',
                celular = '$celular',
                foto_perfil = '$foto_perfil'
                $senha_atualizada
            WHERE id = $uid";

    if ($mysqli->query($sql)) {
        $_SESSION['mensagem'] = ['tipo' => 'sucesso', 'texto' => 'Perfil atualizado com sucesso!'];
        
        // Atualiza os dados na sessão
        $_SESSION['usuario_nome'] = $nome;
        $_SESSION['usuario_foto'] = $foto_perfil;
        
        // Registra a alteração no log
        registrarLog($mysqli, $uid, "Atualizou o perfil", [
            'nome_antigo' => $user['nome'],
            'nome_novo' => $nome,
            'idade_antiga' => $user['idade'],
            'idade_nova' => $idade
        ]);
        
        // Recarrega os dados do usuário
        $res = $mysqli->query("SELECT * FROM usuarios WHERE id = $uid");
        $user = $res->fetch_assoc();
    } else {
        $_SESSION['mensagem'] = ['tipo' => 'erro', 'texto' => 'Erro ao atualizar perfil: ' . $mysqli->error];
    }
    
    header("Location: dashboard_admin.php");
    exit;
}

// Obtém estatísticas do sistema
$estatisticas = [
    'pedidos_hoje' => $mysqli->query("SELECT COUNT(*) FROM pedidos WHERE DATE(data_pedido) = CURDATE()")->fetch_row()[0],
    'faturamento_mes' => $mysqli->query("SELECT COALESCE(SUM(valor_total), 0) FROM pedidos WHERE MONTH(data_pedido) = MONTH(CURDATE())")->fetch_row()[0],
    'usuarios_ativos' => $mysqli->query("SELECT COUNT(*) FROM usuarios WHERE ultimo_login >= DATE_SUB(NOW(), INTERVAL 30 DAY)")->fetch_row()[0],
    'alertas' => $mysqli->query("SELECT COUNT(*) FROM alertas WHERE resolvido = 0")->fetch_row()[0],
    'novos_clientes' => $mysqli->query("SELECT COUNT(*) FROM clientes WHERE DATE(data_cadastro) = CURDATE()")->fetch_row()[0]
];

// Obtém notificações
$notificacoes = getNotificacoes($mysqli, $uid);
$total_notificacoes = $mysqli->query("
    SELECT COUNT(*) as total FROM notificacoes 
    WHERE lida = 0 AND (usuario_id = $uid OR usuario_id IS NULL)
")->fetch_assoc()['total'];

// Obtém os últimos pedidos
$ultimos_pedidos = $mysqli->query("
    SELECT p.id, c.nome as cliente, p.valor_total, p.status, p.data_pedido 
    FROM pedidos p
    JOIN clientes c ON p.cliente_id = c.id
    ORDER BY p.data_pedido DESC
    LIMIT 5
");

// Obtém métricas para o gráfico
$metricas_mensais = [];
$result = $mysqli->query("
    SELECT 
        MONTH(data_pedido) as mes,
        SUM(valor_total) as faturamento,
        COUNT(*) as pedidos
    FROM pedidos
    WHERE YEAR(data_pedido) = YEAR(CURDATE())
    GROUP BY MONTH(data_pedido)
    ORDER BY mes
");

while ($row = $result->fetch_assoc()) {
    $metricas_mensais[] = $row;
}

// Obtém alertas do sistema
$alertas = $mysqli->query("
    SELECT * FROM alertas 
    WHERE resolvido = 0 
    ORDER BY prioridade DESC, data_criacao DESC 
    LIMIT 3
");

// Obtém atividades recentes
$atividades = $mysqli->query("
    SELECT * FROM logs 
    WHERE usuario_id = $uid 
    ORDER BY data DESC 
    LIMIT 5
");

// Carrega configurações do dashboard
$config_user = $mysqli->query("
    SELECT layout, tema FROM dashboard_config 
    WHERE usuario_id = $uid
")->fetch_assoc() ?? ['layout' => 'grid', 'tema' => 'claro'];

// Carrega widgets do usuário
$user_widgets = [];
$result = $mysqli->query("
    SELECT widget_id, posicao, config 
    FROM usuario_widgets 
    WHERE usuario_id = $uid
    ORDER BY posicao
");

while ($row = $result->fetch_assoc()) {
    $user_widgets[$row['posicao']] = [
        'id' => $row['widget_id'],
        'config' => json_decode($row['config'], true)
    ];
}

// Widgets disponíveis
$widgets_disponiveis = [
    'estatisticas' => [
        'titulo' => 'Estatísticas Principais',
        'icon' => 'fa-chart-pie'
    ],
    'pedidos' => [
        'titulo' => 'Últimos Pedidos',
        'icon' => 'fa-shopping-cart'
    ],
    'grafico' => [
        'titulo' => 'Desempenho Mensal',
        'icon' => 'fa-chart-line'
    ],
    'perfil' => [
        'titulo' => 'Configurações do Perfil',
        'icon' => 'fa-user-cog'
    ],
    'atividades' => [
        'titulo' => 'Atividades Recentes',
        'icon' => 'fa-history'
    ],
    'alertas' => [
        'titulo' => 'Alertas do Sistema',
        'icon' => 'fa-exclamation-triangle'
    ]
];

// Se for a primeira vez, usa um layout padrão
if (empty($user_widgets)) {
    $user_widgets = [
        1 => ['id' => 'estatisticas', 'config' => []],
        2 => ['id' => 'pedidos', 'config' => []],
        3 => ['id' => 'grafico', 'config' => []],
        4 => ['id' => 'perfil', 'config' => []],
        5 => ['id' => 'atividades', 'config' => []],
        6 => ['id' => 'alertas', 'config' => []]
    ];
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Painel Administrativo | <?= htmlspecialchars($user['nome']) ?></title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Playfair+Display:wght@700&display=swap">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../../CSS/admin1.css">
  <!--  <style>
        :root {
            --bg-color: <?= $config_user['tema'] == 'escuro' ? '#1a1a2e' : ($config_user['tema'] == 'verde' ? '#f0fff4' : '#f8f9fa') ?>;
            --text-color: <?= $config_user['tema'] == 'escuro' ? '#e6e6e6' : ($config_user['tema'] == 'verde' ? '#2d3748' : '#333') ?>;
            --primary-color: <?= $config_user['tema'] == 'escuro' ? '#0ea5e9' : ($config_user['tema'] == 'verde' ? '#38a169' : '#4a6cf7') ?>;
            --sidebar-bg: <?= $config_user['tema'] == 'escuro' ? '#16213e' : ($config_user['tema'] == 'verde' ? '#2f855a' : '#2c3e50') ?>;
            --sidebar-text: <?= $config_user['tema'] == 'escuro' ? '#e2e8f0' : ($config_user['tema'] == 'verde' ? '#f7fafc' : '#ecf0f1') ?>;
        }

        .password-toggle {
            position: relative;
        }
        .password-toggle i {
            position: absolute;
            right: 10px;
            top: 35px;
            cursor: pointer;
        }
        .strength-meter {
            height: 5px;
            margin-top: 5px;
            background: #eee;
            border-radius: 3px;
            overflow: hidden;
        }
        .strength-meter span {
            display: block;
            height: 100%;
            width: 0;
            background: transparent;
            transition: width 0.3s, background 0.3s;
        }

        /* Widgets arrastáveis */
        .dashboard-grid {
            display: grid;
            gap: 20px;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            padding: 20px;
        }

        .dashboard-widget {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            padding: 20px;
            transition: transform 0.2s, box-shadow 0.2s;
            cursor: move;
        }

        .dashboard-widget.dragging {
            opacity: 0.5;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
            transform: scale(1.02);
        }

        /* Notificações interativas */
        .notification-item {
            transition: background 0.2s;
            cursor: pointer;
            padding: 10px;
            border-bottom: 1px solid #eee;
        }

        .notification-item:hover {
            background: #f9f9f9;
        }

        .notification-item i {
            margin-right: 10px;
            color: var(--primary-color);
        }

        /* Alertas prioritários */
        .alert-item.priority-3 {
            border-left: 4px solid #ff4757;
        }

        .alert-item.priority-2 {
            border-left: 4px solid #ffa502;
        }

        .alert-item.priority-1 {
            border-left: 4px solid #2ed573;
        }

        /* Animações */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .dashboard-widget {
            animation: fadeIn 0.3s ease-out forwards;
        }
    </style>   -->

</head>
<body class="admin-dashboard theme-<?= $config_user['tema'] ?>">
    <div class="admin-container">
        <!-- Sidebar -->
        <aside class="admin-sidebar">
            <div class="profile-card">
                <div class="profile-image">
                    <img src="<?= htmlspecialchars($user['foto_perfil'] ? 'uploads/'.$user['foto_perfil'] : 'img/default-profile.jpg') ?>" alt="Foto de Perfil">
                    <form id="form-foto" method="post" enctype="multipart/form-data">
                        <input type="file" name="foto_perfil" id="foto-perfil" accept="image/*">
                        <label for="foto-perfil" class="edit-icon"><i class="fas fa-camera"></i></label>
                    </form>
                </div>
                <h3><?= htmlspecialchars($user['nome']) ?></h3>
                <p class="role-badge"><?= htmlspecialchars(ucfirst($user['cargo'])) ?></p>
                <p class="last-login">Último login: 
                    <?php 
                        if (!empty($user['ultimo_login'])) {
                            echo date('d/m/Y H:i', strtotime($user['ultimo_login']));
                        } else {
                            echo 'Nunca';
                        }
                    ?>
                </p>
            </div>

            <nav class="admin-menu">
                <ul>
                    <li class="active"><a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                    <li><a href="../API/cardapio/gerenciar.php"><i class="fas fa-utensils"></i> Cardápio</a></li>
                    <li><a href="../API/pedidos/lista.php"><i class="fas fa-receipt"></i> Pedidos <span class="badge"><?= $estatisticas['pedidos_hoje'] ?></span></a></li>
                    <li><a href="../API/clientes/"><i class="fas fa-users"></i> Clientes <span class="badge"><?= $estatisticas['novos_clientes'] ?></span></a></li>
                    <li><a href="../API/funcionarios/"><i class="fas fa-users-cog"></i> Funcionários</a></li>
                    <li><a href="../API/relatorios/"><i class="fas fa-chart-bar"></i> Relatórios</a></li>
                    <li><a href="../API/comunicacao/"><i class="fas fa-comments"></i> Comunicação</a></li>
                    <li><a href="../API/configuracoes/"><i class="fas fa-cog"></i> Configurações</a></li>
                </ul>
            </nav>

            <div class="system-status">
                <h4>Status do Sistema</h4>
                <div class="status-item <?= $estatisticas['alertas'] > 0 ? 'warning' : 'success' ?>">
                    <i class="fas fa-<?= $estatisticas['alertas'] > 0 ? 'exclamation-triangle' : 'check-circle' ?>"></i>
                    <span><?= $estatisticas['alertas'] > 0 ? $estatisticas['alertas'].' alertas' : 'Tudo ok' ?></span>
                </div>
                <div class="status-item info">
                    <i class="fas fa-server"></i>
                    <span>Versão 2.1.0</span>
                </div>
            </div>
        </aside>

        <!-- Main Content -->
        <main class="admin-main">
            <header class="admin-header">
                <div class="header-left">
                    <h1>Painel Administrativo</h1>
                    <p class="welcome-message">Bem-vindo, <?= htmlspecialchars($user['nome']) ?></p>
                    <p class="current-date"><?= date('d/m/Y - H:i') ?></p>
                </div>
                <div class="header-right">
                    <div class="notifications">
                        <i class="fas fa-bell"></i>
                        <?php if ($total_notificacoes > 0): ?>
                            <span class="badge"><?= $total_notificacoes ?></span>
                        <?php endif; ?>
                        <div class="notifications-dropdown">
                            <?php if ($notificacoes->num_rows > 0): ?>
                                <?php while ($notif = $notificacoes->fetch_assoc()): ?>
                                    <div class="notification-item" data-id="<?= $notif['id'] ?>">
                                        <i class="fas <?= $notif['icone'] ?>"></i>
                                        <div>
                                            <p><?= htmlspecialchars($notif['mensagem']) ?></p>
                                            <small><?= date('d/m H:i', strtotime($notif['data_criacao'])) ?></small>
                                        </div>
                                    </div>
                                <?php endwhile; ?>
                                <a href="notificacoes/" class="see-all">Ver todas (<?= $total_notificacoes ?>)</a>
                            <?php else: ?>
                                <div class="notification-item empty">
                                    <i class="fas fa-bell-slash"></i>
                                    <p>Nenhuma notificação nova</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <a href="php/logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Sair</a>
                </div>
            </header>

            <?php if (isset($_SESSION['mensagem'])): ?>
                <div class="alert alert-<?= $_SESSION['mensagem']['tipo'] ?>">
                    <?= $_SESSION['mensagem']['texto'] ?>
                </div>
                <?php unset($_SESSION['mensagem']); ?>
            <?php endif; ?>

            <div class="dashboard-grid">
                <?php foreach ($user_widgets as $posicao => $widget): ?>
                    <?php if ($widget['id'] == 'estatisticas'): ?>
                        <!-- Widget Estatísticas -->
                        <div class="dashboard-widget" data-widget-id="estatisticas">
                            <h2><i class="fas fa-chart-pie"></i> Estatísticas Principais</h2>
                            <div class="widget-stats">
                                <div class="stat-card revenue">
                                    <div class="stat-icon"><i class="fas fa-money-bill-wave"></i></div>
                                    <div class="stat-info">
                                        <h3>Faturamento</h3>
                                        <p class="stat-value">MZN <?= number_format($estatisticas['faturamento_mes'] ?? 0, 2, ',', '.') ?></p>
                                        <p class="stat-period">este mês</p>
                                    </div>
                                </div>

                                <div class="stat-card orders">
                                    <div class="stat-icon"><i class="fas fa-clipboard-list"></i></div>
                                    <div class="stat-info">
                                        <h3>Pedidos</h3>
                                        <p class="stat-value"><?= $estatisticas['pedidos_hoje'] ?></p>
                                        <p class="stat-period">hoje</p>
                                    </div>
                                </div>

                                <div class="stat-card users">
                                    <div class="stat-icon"><i class="fas fa-users"></i></div>
                                    <div class="stat-info">
                                        <h3>Clientes</h3>
                                        <p class="stat-value"><?= $estatisticas['novos_clientes'] ?></p>
                                        <p class="stat-period">novos hoje</p>
                                    </div>
                                </div>
                            </div>
                        </div>

                    <?php elseif ($widget['id'] == 'pedidos'): ?>
                        <!-- Widget Últimos Pedidos -->
                        <div class="dashboard-widget" data-widget-id="pedidos">
                            <h2><i class="fas fa-receipt"></i> Últimos Pedidos</h2>
                            <div class="orders-table">
                                <table>
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Cliente</th>
                                            <th>Valor</th>
                                            <th>Status</th>
                                            <th>Data</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php 
                                        $pedidos_widget = $mysqli->query("
                                            SELECT p.id, c.nome as cliente, p.valor_total, p.status, p.data_pedido 
                                            FROM pedidos p
                                            JOIN clientes c ON p.cliente_id = c.id
                                            ORDER BY p.data_pedido DESC
                                            LIMIT 5
                                        ");
                                        while ($pedido = $pedidos_widget->fetch_assoc()): ?>
                                        <tr>
                                            <td>#<?= $pedido['id'] ?></td>
                                            <td><?= htmlspecialchars($pedido['cliente']) ?></td>
                                            <td>R$ <?= number_format($pedido['valor_total'], 2, ',', '.') ?></td>
                                            <td><span class="status-badge <?= strtolower($pedido['status']) ?>"><?= $pedido['status'] ?></span></td>
                                            <td><?= date('d/m/Y H:i', strtotime($pedido['data_pedido'])) ?></td>
                                        </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                                <a href="pedidos/lista.php" class="see-all">Ver todos os pedidos</a>
                            </div>
                        </div>

                    <?php elseif ($widget['id'] == 'grafico'): ?>
                        <!-- Widget Gráfico -->
                        <div class="dashboard-widget" data-widget-id="grafico">
                            <h2><i class="fas fa-chart-line"></i> Desempenho Mensal</h2>
                            <div class="chart-container">
                                <canvas id="revenueChart"></canvas>
                            </div>
                        </div>

                    <?php elseif ($widget['id'] == 'perfil'): ?>
                        <!-- Widget Perfil -->
                        <div class="dashboard-widget" data-widget-id="perfil">
                            <h2><i class="fas fa-user-cog"></i> Configurações do Perfil</h2>
                            <form method="post" enctype="multipart/form-data" class="profile-form">
                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="nome">Nome Completo</label>
                                        <input type="text" id="nome" name="nome" value="<?= htmlspecialchars($user['nome'] ?? '') ?>" required>
                                    </div>
                                    <div class="form-group">
                                        <label for="idade">Idade</label>
                                        <input type="number" id="idade" name="idade" value="<?= htmlspecialchars((string)($user['idade'] ?? '')) ?>">
                                    </div>
                                </div>

                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="residencia">Bairro/Residência</label>
                                        <input type="text" id="residencia" name="bairro" value="<?= htmlspecialchars($user['residencia'] ?? '') ?>">
                                    </div>
                                    <div class="form-group">
                                        <label for="celular">Celular</label>
                                        <input type="text" id="celular" name="celular" value="<?= htmlspecialchars($user['celular'] ?? '') ?>" data-mask="(00) 00000-0000">
                                    </div>
                                </div>

                                <div class="form-row">
                                    <div class="form-group password-toggle">
                                        <label for="senha_atual">Senha Atual</label>
                                        <input type="password" id="senha_atual" name="senha_atual">
                                        <i class="fas fa-eye toggle-password"></i>
                                    </div>
                                    <div class="form-group password-toggle">
                                        <label for="nova_senha">Nova Senha</label>
                                        <input type="password" id="nova_senha" name="nova_senha">
                                        <i class="fas fa-eye toggle-password"></i>
                                        <div class="strength-meter"><span id="password-strength"></span></div>
                                    </div>
                                </div>

                                <div class="form-actions">
                                    <button type="submit" class="btn-primary">
                                        <i class="fas fa-save"></i> Atualizar Perfil
                                    </button>
                                </div>
                            </form>
                        </div>

                    <?php elseif ($widget['id'] == 'atividades'): ?>
                        <!-- Widget Atividades -->
                        <div class="dashboard-widget" data-widget-id="atividades">
                            <h2><i class="fas fa-history"></i> Atividades Recentes</h2>
                            <div class="activity-list">
                                <?php
                                $atividades_widget = $mysqli->query("
                                    SELECT * FROM logs 
                                    WHERE usuario_id = $uid 
                                    ORDER BY data DESC 
                                    LIMIT 5
                                ");
                                while ($log = $atividades_widget->fetch_assoc()):
                                ?>
                                    <div class="activity-item">
                                        <div class="activity-icon">
                                            <i class="fas fa-<?= 
                                                strpos($log['acao'], 'login') !== false ? 'sign-in-alt' : 
                                                (strpos($log['acao'], 'atualizou') !== false ? 'edit' : 'info-circle')
                                            ?>"></i>
                                        </div>
                                        <div class="activity-details">
                                            <p class="activity-text"><?= htmlspecialchars($log['acao']) ?></p>
                                            <p class="activity-time"><?= date('d/m/Y H:i', strtotime($log['data'] ?? '')) ?></p>
                                        </div>
                                    </div>
                                <?php endwhile; ?>
                                <a href="#" class="see-all">Ver todas as atividades</a>
                            </div>
                        </div>

                    <?php elseif ($widget['id'] == 'alertas'): ?>
                        <!-- Widget Alertas -->
                        <div class="dashboard-widget" data-widget-id="alertas">
                            <h2><i class="fas fa-exclamation-triangle"></i> Alertas do Sistema</h2>
                            <div class="alerts-list">
                                <?php
                                $alertas_widget = $mysqli->query("
                                    SELECT * FROM alertas 
                                    WHERE resolvido = 0 
                                    ORDER BY prioridade DESC, data_criacao DESC 
                                    LIMIT 3
                                ");
                                if ($alertas_widget->num_rows > 0):
                                    while ($alerta = $alertas_widget->fetch_assoc()):
                                ?>
                                        <div class="alert-item priority-<?= $alerta['prioridade'] ?>">
                                            <div class="alert-icon">
                                                <i class="fas fa-<?= 
                                                    $alerta['prioridade'] == 3 ? 'exclamation-circle' : 
                                                    ($alerta['prioridade'] == 2 ? 'exclamation-triangle' : 'info-circle')
                                                ?>"></i>
                                            </div>
                                            <div class="alert-content">
                                                <h4><?= htmlspecialchars($alerta['titulo']) ?></h4>
                                                <p><?= htmlspecialchars($alerta['mensagem']) ?></p>
                                                <div class="alert-meta">
                                                    <span class="alert-date"><?= date('d/m/Y H:i', strtotime($alerta['data_criacao'])) ?></span>
                                                    <a href="#" class="alert-action" data-id="<?= $alerta['id'] ?>">Resolver</a>
                                                </div>
                                            </div>
                                        </div>
                                <?php 
                                    endwhile;
                                else:
                                ?>
                                    <div class="no-alerts">
                                        <i class="fas fa-check-circle"></i>
                                        <p>Nenhum alerta pendente</p>
                                    </div>
                                <?php endif; ?>
                                <a href="#" class="see-all">Ver todos os alertas</a>
                            </div>
                        </div>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
        </main>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/vanilla-masker@1.1.1/build/vanilla-masker.min.js"></script>
    <script>
        class DashboardManager {
            constructor() {
                this.initDragAndDrop();
                this.initRealTimeUpdates();
                this.initNotificationHandlers();
                this.initChart();
                this.initPasswordToggle();
                this.initPhoneMask();
                this.initProfilePhotoUpload();
            }
            
            initDragAndDrop() {
                const container = document.querySelector('.dashboard-grid');
                const items = container.querySelectorAll('.dashboard-widget');
                
                items.forEach(item => {
                    item.draggable = true;
                    
                    item.addEventListener('dragstart', () => {
                        item.classList.add('dragging');
                    });
                    
                    item.addEventListener('dragend', () => {
                        item.classList.remove('dragging');
                        this.saveWidgetsPosition();
                    });
                });
                
                container.addEventListener('dragover', e => {
                    e.preventDefault();
                    const dragging = document.querySelector('.dragging');
                    const afterElement = this.getDragAfterElement(container, e.clientY);
                    
                    if (afterElement) {
                        container.insertBefore(dragging, afterElement);
                    } else {
                        container.appendChild(dragging);
                    }
                });
            }
            
            getDragAfterElement(container, y) {
                const elements = [...container.querySelectorAll('.dashboard-widget:not(.dragging)')];
                
                return elements.reduce((closest, child) => {
                    const box = child.getBoundingClientRect();
                    const offset = y - box.top - box.height / 2;
                    
                    if (offset < 0 && offset > closest.offset) {
                        return { offset: offset, element: child };
                    } else {
                        return closest;
                    }
                }, { offset: Number.NEGATIVE_INFINITY }).element;
            }
            
            saveWidgetsPosition() {
                const widgets = [];
                document.querySelectorAll('.dashboard-widget').forEach((item, index) => {
                    widgets.push({
                        id: item.dataset.widgetId,
                        config: {} // Poderia incluir configurações específicas
                    });
                });
                
                fetch('api/dashboard.php?action=update_widgets', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify(widgets)
                });
            }
            
            initRealTimeUpdates() {
                // Atualiza estatísticas a cada 5 minutos
                setInterval(() => this.updateStats(), 300000);
                
                // Atualiza notificações a cada 2 minutos
                setInterval(() => this.updateNotifications(), 120000);
            }
            
            async updateStats() {
                try {
                    const response = await fetch('api/dashboard.php?action=get_stats');
                    const data = await response.json();
                    
                    if (data.pedidos_hoje !== undefined) {
                        document.querySelector('.stat-card.orders .stat-value').textContent = data.pedidos_hoje;
                    }
                    
                    if (data.faturamento_mes !== undefined) {
                        document.querySelector('.stat-card.revenue .stat-value').textContent = 
                            'MZN ' + new Intl.NumberFormat('pt-BR').format(data.faturamento_mes);
                    }
                    
                    if (data.novos_clientes !== undefined) {
                        document.querySelector('.stat-card.users .stat-value').textContent = data.novos_clientes;
                    }
                } catch (error) {
                    console.error('Erro ao atualizar estatísticas:', error);
                }
            }
            
            updateNotifications() {
                fetch('../API/api/notificacoes.php?action=count')
                    .then(response => response.json())
                    .then(data => {
                        const badge = document.querySelector('.notifications .badge');
                        if (data.total > 0) {
                            badge.textContent = data.total;
                            badge.style.display = 'flex';
                        } else {
                            badge.style.display = 'none';
                        }
                    });
            }
            
            initNotificationHandlers() {
                // Marcar como lida ao clicar
                document.querySelectorAll('.notification-item').forEach(item => {
                    item.addEventListener('click', function() {
                        const notifId = this.dataset.id;
                        if (notifId) {
                            fetch(`api/notificacoes.php?action=read&id=${notifId}`);
                            this.remove();
                        }
                    });
                });
                
                // Resolver alertas
                document.querySelectorAll('.alert-action').forEach(btn => {
                    btn.addEventListener('click', function(e) {
                        e.preventDefault();
                        const alertId = this.dataset.id;
                        
                        if (confirm('Marcar este alerta como resolvido?')) {
                            fetch(`api/dashboard.php?action=dismiss_alert&id=${alertId}`)
                                .then(() => this.closest('.alert-item').remove());
                        }
                    });
                });
            }
            
            initChart() {
                // Dados para o gráfico
                const meses = ['Jan', 'Fev', 'Mar', 'Abr', 'Mai', 'Jun', 'Jul', 'Ago', 'Set', 'Out', 'Nov', 'Dez'];
                const faturamento = [0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0];
                const pedidos = [0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0];
                
                // Preenche os dados com as métricas do banco de dados
                <?php foreach ($metricas_mensais as $metrica): ?>
                    faturamento[<?= $metrica['mes']-1 ?>] = <?= $metrica['faturamento'] ?? 0 ?>;
                    pedidos[<?= $metrica['mes']-1 ?>] = <?= $metrica['pedidos'] ?? 0 ?>;
                <?php endforeach; ?>
                
                // Gráfico de faturamento mensal
                const ctx = document.getElementById('revenueChart');
                if (ctx) {
                    new Chart(ctx, {
                        type: 'bar',
                        data: {
                            labels: meses,
                            datasets: [
                                {
                                    label: 'Faturamento (MZN)',
                                    data: faturamento,
                                    backgroundColor: 'rgba(54, 162, 235, 0.5)',
                                    borderColor: 'rgba(54, 162, 235, 1)',
                                    borderWidth: 1,
                                    yAxisID: 'y'
                                },
                                {
                                    label: 'Pedidos',
                                    data: pedidos,
                                    type: 'line',
                                    borderColor: 'rgba(255, 99, 132, 1)',
                                    backgroundColor: 'rgba(255, 99, 132, 0.1)',
                                    borderWidth: 2,
                                    pointRadius: 4,
                                    pointBackgroundColor: 'rgba(255, 99, 132, 1)',
                                    yAxisID: 'y1'
                                }
                            ]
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
                                            let label = context.dataset.label || '';
                                            if (label.includes('Faturamento')) {
                                                label += ': MZN ' + context.raw.toLocaleString('pt-BR', {minimumFractionDigits: 2});
                                            } else {
                                                label += ': ' + context.raw;
                                            }
                                            return label;
                                        }
                                    }
                                }
                            },
                            scales: {
                                y: {
                                    type: 'linear',
                                    display: true,
                                    position: 'left',
                                    title: {
                                        display: true,
                                        text: 'Faturamento (MZN)'
                                    }
                                },
                                y1: {
                                    type: 'linear',
                                    display: true,
                                    position: 'right',
                                    grid: {
                                        drawOnChartArea: false,
                                    },
                                    title: {
                                        display: true,
                                        text: 'Número de Pedidos'
                                    }
                                }
                            }
                        }
                    });
                }
            }
            
            initPasswordToggle() {
                // Toggle password visibility
                document.querySelectorAll('.toggle-password').forEach(function(icon) {
                    icon.addEventListener('click', function() {
                        const input = this.previousElementSibling;
                        if (input.type === 'password') {
                            input.type = 'text';
                            this.classList.remove('fa-eye');
                            this.classList.add('fa-eye-slash');
                        } else {
                            input.type = 'password';
                            this.classList.remove('fa-eye-slash');
                            this.classList.add('fa-eye');
                        }
                    });
                });
                
                // Password strength meter
                const novaSenhaInput = document.getElementById('nova_senha');
                if (novaSenhaInput) {
                    novaSenhaInput.addEventListener('input', function() {
                        const password = this.value;
                        const strengthBar = document.getElementById('password-strength');
                        let strength = 0;
                        
                        // Verifica o comprimento
                        if (password.length >= 8) strength += 1;
                        if (password.length >= 12) strength += 1;
                        
                        // Verifica caracteres especiais
                        if (/[!@#$%^&*(),.?":{}|<>]/.test(password)) strength += 1;
                        
                        // Verifica números
                        if (/\d/.test(password)) strength += 1;
                        
                        // Verifica maiúsculas e minúsculas
                        if (/[a-z]/.test(password) && /[A-Z]/.test(password)) strength += 1;
                        
                        // Atualiza a barra de força
                        let width = strength * 20;
                        let color = '#ff0000'; // Vermelho
                        
                        if (strength >= 4) {
                            color = '#4CAF50'; // Verde
                        } else if (strength >= 2) {
                            color = '#FFC107'; // Amarelo
                        }
                        
                        strengthBar.style.width = width + '%';
                        strengthBar.style.backgroundColor = color;
                    });
                }
            }
            
            initPhoneMask() {
                // Aplica máscara no campo de celular
                const celularInput = document.getElementById('celular');
                if (celularInput && typeof VMasker !== 'undefined') {
                    VMasker(celularInput).maskPattern('(99) 99999-9999');
                }
            }
            
            initProfilePhotoUpload() {
                // Upload de foto de perfil
                const fotoPerfilInput = document.getElementById('foto-perfil');
                if (fotoPerfilInput) {
                    fotoPerfilInput.addEventListener('change', function() {
                        if (this.files && this.files[0]) {
                            document.getElementById('form-foto').submit();
                        }
                    });
                }
            }
        }

        // Inicializa quando o DOM estiver pronto
        document.addEventListener('DOMContentLoaded', () => {
            new DashboardManager();
        });
    </script>
</body>
</html>