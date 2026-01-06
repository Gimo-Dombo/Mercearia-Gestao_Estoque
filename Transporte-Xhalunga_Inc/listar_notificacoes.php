<?php
include 'database.php';
session_start();

// Verificar se o usuário está logado
if (!isset($_SESSION['usuario_id'])) {
    header('Location: login.php');
    exit();
}

$usuarioId = $_SESSION['usuario_id'];
$tipoUsuario = $_SESSION['tipo_usuario'] ?? '';
$nomeUsuario = $_SESSION['nome'] ?? '';
$fotoPerfil = $_SESSION['foto_perfil'] ?? 'imagens/al-elmes-Ri7fRm0PRCc-unsplash.jpg';

// Processar marcação de notificação como lida
if (isset($_GET['marcar_lida'])) {
    $notificacaoId = intval($_GET['marcar_lida']);
    $sql = "UPDATE notificacoes SET status = 'lida', data_leitura = NOW() WHERE id = $notificacaoId AND usuario_id = $usuarioId";
    if (mysqli_query($conn, $sql)) {
        $mensagem = "Notificação marcada como lida!";
        $tipoMensagem = "sucesso";
    } else {
        $mensagem = "Erro ao marcar notificação como lida: " . mysqli_error($conn);
        $tipoMensagem = "erro";
    }
}

// Processar marcação de todas as notificações como lidas
if (isset($_GET['marcar_todas_lidas'])) {
    $sql = "UPDATE notificacoes SET status = 'lida', data_leitura = NOW() WHERE usuario_id = $usuarioId AND status = 'pendente'";
    if (mysqli_query($conn, $sql)) {
        $mensagem = "Todas as notificações marcadas como lidas!";
        $tipoMensagem = "sucesso";
    } else {
        $mensagem = "Erro ao marcar notificações como lidas: " . mysqli_error($conn);
        $tipoMensagem = "erro";
    }
}

// Processar exclusão de notificação
if (isset($_GET['excluir_notificacao'])) {
    $notificacaoId = intval($_GET['excluir_notificacao']);
    $sql = "DELETE FROM notificacoes WHERE id = $notificacaoId AND usuario_id = $usuarioId";
    if (mysqli_query($conn, $sql)) {
        $mensagem = "Notificação excluída com sucesso!";
        $tipoMensagem = "sucesso";
    } else {
        $mensagem = "Erro ao excluir notificação: " . mysqli_error($conn);
        $tipoMensagem = "erro";
    }
}

// Processar exclusão de todas as notificações lidas
if (isset($_GET['excluir_todas_lidas'])) {
    $sql = "DELETE FROM notificacoes WHERE usuario_id = $usuarioId AND status = 'lida'";
    if (mysqli_query($conn, $sql)) {
        $mensagem = "Todas as notificações lidas foram excluídas!";
        $tipoMensagem = "sucesso";
    } else {
        $mensagem = "Erro ao excluir notificações: " . mysqli_error($conn);
        $tipoMensagem = "erro";
    }
}

// Filtrar notificações
$filtro = $_GET['filtro'] ?? 'todas';
$pesquisa = $_GET['pesquisa'] ?? '';

// Construir a query base
$sql = "SELECT id, titulo, mensagem, tipo, status, data_envio, data_leitura, link 
        FROM notificacoes 
        WHERE usuario_id = $usuarioId";

// Aplicar filtros
if ($filtro === 'pendentes') {
    $sql .= " AND status = 'pendente'";
} elseif ($filtro === 'lidas') {
    $sql .= " AND status = 'lida'";
}

if (!empty($pesquisa)) {
    $pesquisa = mysqli_real_escape_string($conn, $pesquisa);
    $sql .= " AND (titulo LIKE '%$pesquisa%' OR mensagem LIKE '%$pesquisa%')";
}

$sql .= " ORDER BY data_envio DESC";

$result = mysqli_query($conn, $sql);

// Contar notificações por status
$sql_count = "SELECT status, COUNT(*) as total FROM notificacoes WHERE usuario_id = $usuarioId GROUP BY status";
$result_count = mysqli_query($conn, $sql_count);
$contadores = ['pendente' => 0, 'lida' => 0, 'total' => 0];

while ($row = mysqli_fetch_assoc($result_count)) {
    $contadores[$row['status']] = $row['total'];
    $contadores['total'] += $row['total'];
}

// Código de logout
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: index.php');
    exit();
}
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notificações - Xhalunga Transportes</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <style>
        :root {
            --primary-blue: #1a4b8c;
            --secondary-blue: #2d68b2;
            --light-blue: #e6f0ff;
            --accent-blue: #3a7bd5;
            --dark-blue: #0f2e56;
            --white: #ffffff;
            --light-gray: #f5f7fa;
            --medium-gray: #d1d8e0;
            --dark-gray: #68758e;
            --success: #28a745;
            --warning: #ffc107;
            --danger: #dc3545;
            --info: #17a2b8;
            --shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            --radius: 8px;
            --transition: all 0.3s ease;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background-color: var(--light-gray);
            color: #333;
            line-height: 1.6;
        }

        /* Top Bar */
        .top-bar {
            background: linear-gradient(135deg, var(--primary-blue), var(--dark-blue));
            color: var(--white);
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: var(--shadow);
            position: sticky;
            top: 0;
            z-index: 1000;
        }

        .top-bar h1 {
            font-size: 1.8rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .profile-img-small {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            border: 2px solid var(--white);
            object-fit: cover;
        }

        .user-info span {
            font-weight: 500;
        }

        .user-info a {
            color: var(--white);
            text-decoration: none;
            padding: 8px 15px;
            background-color: rgba(255, 255, 255, 0.2);
            border-radius: 20px;
            transition: var(--transition);
        }

        .user-info a:hover {
            background-color: rgba(255, 255, 255, 0.3);
        }

        /* Main Container */
        .main-container {
            display: flex;
            min-height: calc(100vh - 70px);
        }

        /* Sidebar */
        .sidebar {
            width: 280px;
            background: linear-gradient(to bottom, var(--secondary-blue), var(--primary-blue));
            color: var(--white);
            padding: 20px 0;
            box-shadow: var(--shadow);
            position: sticky;
            top: 70px;
            height: calc(100vh - 70px);
            overflow-y: auto;
        }

        .sidebar ul {
            list-style: none;
        }

        .sidebar li {
            margin-bottom: 5px;
        }

        .sidebar a {
            display: flex;
            align-items: center;
            padding: 12px 20px;
            color: var(--white);
            text-decoration: none;
            transition: var(--transition);
            border-left: 4px solid transparent;
        }

        .sidebar a i {
            margin-right: 15px;
            width: 20px;
            text-align: center;
        }

        .sidebar a:hover, .sidebar a.active {
            background-color: rgba(255, 255, 255, 0.1);
            border-left-color: var(--white);
        }

        /* Main Content */
        .content {
            flex: 1;
            padding: 30px;
        }

        .welcome-section {
            background: linear-gradient(to right, var(--primary-blue), var(--accent-blue));
            color: white;
            padding: 25px;
            border-radius: var(--radius);
            margin-bottom: 25px;
            box-shadow: var(--shadow);
        }

        .welcome-section h2 {
            color: white;
            margin-bottom: 10px;
            font-size: 1.8rem;
        }

        .welcome-section h6 {
            color: rgba(255, 255, 255, 0.9);
            margin-bottom: 15px;
            font-weight: 500;
        }

        /* Alertas */
        .alert {
            padding: 15px;
            border-radius: var(--radius);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .alert-success {
            background-color: rgba(40, 167, 69, 0.2);
            color: var(--success);
            border-left: 4px solid var(--success);
        }

        .alert-error {
            background-color: rgba(220, 53, 69, 0.2);
            color: var(--danger);
            border-left: 4px solid var(--danger);
        }

        /* Cards de Estatísticas */
        .cards-container {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 25px;
        }

        .card {
            background-color: var(--white);
            border-radius: var(--radius);
            padding: 20px;
            box-shadow: var(--shadow);
            transition: var(--transition);
            text-align: center;
            cursor: pointer;
        }

        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 6px 12px rgba(0, 0, 0, 0.15);
        }

        .card.active {
            border: 2px solid var(--primary-blue);
        }

        .card h3 {
            color: var(--primary-blue);
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--light-blue);
            font-size: 1rem;
        }

        .stats-number {
            font-size: 2.5rem;
            font-weight: bold;
            color: var(--primary-blue);
            margin-bottom: 5px;
        }

        .stats-label {
            color: var(--dark-gray);
            font-size: 0.9rem;
        }

        /* Filtros e Pesquisa */
        .filtros-container {
            background-color: var(--white);
            border-radius: var(--radius);
            padding: 20px;
            margin-bottom: 25px;
            box-shadow: var(--shadow);
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            align-items: center;
        }

        .filtro-group {
            display: flex;
            gap: 10px;
            align-items: center;
        }

        .filtro-btn {
            padding: 8px 15px;
            border: 1px solid var(--medium-gray);
            border-radius: var(--radius);
            background-color: var(--white);
            cursor: pointer;
            transition: var(--transition);
        }

        .filtro-btn:hover, .filtro-btn.active {
            background-color: var(--primary-blue);
            color: var(--white);
        }

        .search-box {
            position: relative;
            flex-grow: 1;
        }

        .search-box input {
            width: 100%;
            padding: 10px 15px 10px 40px;
            border: 1px solid var(--medium-gray);
            border-radius: var(--radius);
        }

        .search-box i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--dark-gray);
        }

        /* Lista de Notificações */
        .notificacoes-container {
            background-color: var(--white);
            border-radius: var(--radius);
            overflow: hidden;
            box-shadow: var(--shadow);
        }

        .notificacao-item {
            padding: 20px;
            border-bottom: 1px solid var(--light-gray);
            display: flex;
            gap: 15px;
            transition: var(--transition);
        }

        .notificacao-item:last-child {
            border-bottom: none;
        }

        .notificacao-item:hover {
            background-color: var(--light-blue);
        }

        .notificacao-item.pendente {
            background-color: rgba(255, 193, 7, 0.1);
            border-left: 4px solid var(--warning);
        }

        .notificacao-item.pendente:hover {
            background-color: rgba(255, 193, 7, 0.2);
        }

        .notificacao-icon {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .notificacao-icon.info {
            background-color: rgba(23, 162, 184, 0.2);
            color: var(--info);
        }

        .notificacao-icon.success {
            background-color: rgba(40, 167, 69, 0.2);
            color: var(--success);
        }

        .notificacao-icon.warning {
            background-color: rgba(255, 193, 7, 0.2);
            color: var(--warning);
        }

        .notificacao-icon.danger {
            background-color: rgba(220, 53, 69, 0.2);
            color: var(--danger);
        }

        .notificacao-content {
            flex-grow: 1;
        }

        .notificacao-titulo {
            font-weight: 600;
            margin-bottom: 5px;
            color: var(--dark-blue);
        }

        .notificacao-mensagem {
            color: var(--dark-gray);
            margin-bottom: 10px;
        }

        .notificacao-meta {
            display: flex;
            gap: 15px;
            font-size: 0.85rem;
            color: var(--dark-gray);
        }

        .notificacao-status {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 12px;
            font-size: 0.75rem;
            font-weight: 500;
        }

        .status-pendente {
            background-color: rgba(255, 193, 7, 0.2);
            color: var(--warning);
        }

        .status-lida {
            background-color: rgba(40, 167, 69, 0.2);
            color: var(--success);
        }

        .notificacao-acoes {
            display: flex;
            gap: 10px;
            flex-shrink: 0;
        }

        /* Botões */
        .btn {
            background-color: var(--primary-blue);
            color: var(--white);
            border: none;
            padding: 12px 25px;
            border-radius: var(--radius);
            cursor: pointer;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-weight: 500;
        }

        .btn:hover {
            background-color: var(--secondary-blue);
        }

        .btn-success {
            background-color: var(--success);
        }

        .btn-success:hover {
            background-color: #218838;
        }

        .btn-warning {
            background-color: var(--warning);
            color: #212529;
        }

        .btn-warning:hover {
            background-color: #e0a800;
        }

        .btn-danger {
            background-color: var(--danger);
        }

        .btn-danger:hover {
            background-color: #c82333;
        }

        .btn-sm {
            padding: 8px 15px;
            font-size: 0.9rem;
        }

        .btn-icon {
            padding: 8px;
            width: 36px;
            height: 36px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        /* Ações em Lote */
        .acoes-lote {
            background-color: var(--white);
            border-radius: var(--radius);
            padding: 15px 20px;
            margin-bottom: 25px;
            box-shadow: var(--shadow);
            display: flex;
            gap: 15px;
            align-items: center;
        }

        /* Paginação */
        .paginacao {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin-top: 25px;
        }

        .paginacao a {
            padding: 8px 15px;
            border: 1px solid var(--medium-gray);
            border-radius: var(--radius);
            color: var(--dark-gray);
            text-decoration: none;
            transition: var(--transition);
        }

        .paginacao a:hover, .paginacao a.ativa {
            background-color: var(--primary-blue);
            color: var(--white);
            border-color: var(--primary-blue);
        }

        /* Responsive Design */
        @media (max-width: 992px) {
            .main-container {
                flex-direction: column;
            }
            
            .sidebar {
                width: 100%;
                height: auto;
                position: relative;
                top: 0;
            }
            
            .sidebar ul {
                display: flex;
                flex-wrap: wrap;
                justify-content: center;
            }
            
            .sidebar li {
                flex: 1 0 auto;
            }
            
            .filtros-container {
                flex-direction: column;
                align-items: stretch;
            }
            
            .filtro-group {
                flex-wrap: wrap;
            }
        }

        @media (max-width: 768px) {
            .top-bar {
                flex-direction: column;
                text-align: center;
                gap: 10px;
                padding: 15px;
            }
            
            .user-info {
                flex-direction: column;
            }
            
            .content {
                padding: 15px;
            }
            
            .notificacao-item {
                flex-direction: column;
            }
            
            .notificacao-acoes {
                align-self: flex-end;
            }
            
            .acoes-lote {
                flex-direction: column;
                align-items: stretch;
            }
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: var(--dark-gray);
        }

        .empty-state i {
            font-size: 3rem;
            margin-bottom: 15px;
            color: var(--medium-gray);
        }

        .empty-state p {
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <header class="top-bar">
        <h1><i class="fas fa-bell"></i> Xhalunga Transportes</h1>
        <div class="user-info">
            <img src="<?php echo htmlspecialchars($fotoPerfil); ?>" alt="Foto do Usuário" class="profile-img-small">
            <span>Bem-vindo, <?php echo htmlspecialchars($nomeUsuario); ?></span>
            <a href="?logout=true"><i class="fas fa-sign-out-alt"></i> Sair</a>
        </div>
    </header>
    
    <div class="main-container">
        <aside class="sidebar">
            <ul>
                <li><a href="proprietario_dashboardExp.php"><i class="fas fa-tachometer-alt"></i> Visão Geral</a></li>
                <li><a href="painel_administrativo.php"><i class="fas fa-cogs"></i> Painel Administrativo</a></li>
                <li><a href="admin_usuarios.php"><i class="fas fa-users"></i> Administrar Utilizadores</a></li>
                <li><a href="manage_vehicles.php"><i class="fas fa-bus"></i> Gerir Viaturas</a></li>
                <li><a href="api_rota2.php"><i class="fas fa-route"></i> Administrar Rotas</a></li>
                <li><a href="relatorio_fatura4.php"><i class="fas fa-file-invoice-dollar"></i> Relatório de Faturamento</a></li>
                <li><a href="admin_visualizar.php"><i class="fas fa-eye"></i> Visualizar</a></li>
                <li><a href="listar_notificacoes.php" class="active"><i class="fas fa-bell"></i> Notificações</a></li>
                <li><a href="admin_perfil.php"><i class="fas fa-user"></i> Meu Perfil</a></li>
            </ul>
        </aside>
        
        <main class="content">
            <section class="welcome-section">
                <h2>Minhas Notificações</h2>
                <h6>Gerencie e visualize todas as suas notificações</h6>
            </section>
            
            <!-- Alertas -->
            <?php if (!empty($mensagem)): ?>
                <div class="alert <?php echo $tipoMensagem === 'sucesso' ? 'alert-success' : 'alert-error'; ?>">
                    <i class="fas <?php echo $tipoMensagem === 'sucesso' ? 'fa-check-circle' : 'fa-exclamation-circle'; ?>"></i> 
                    <?php echo $mensagem; ?>
                </div>
            <?php endif; ?>
            
            <!-- Cards de Estatísticas -->
            <div class="cards-container">
                <a href="?filtro=todas" class="card <?php echo $filtro === 'todas' ? 'active' : ''; ?>">
                    <h3><i class="fas fa-bell"></i> Total de Notificações</h3>
                    <div class="stats-number"><?php echo $contadores['total']; ?></div>
                    <div class="stats-label">Todas as notificações</div>
                </a>
                
                <a href="?filtro=pendentes" class="card <?php echo $filtro === 'pendentes' ? 'active' : ''; ?>">
                    <h3><i class="fas fa-envelope"></i> Não Lidas</h3>
                    <div class="stats-number"><?php echo $contadores['pendente']; ?></div>
                    <div class="stats-label">Notificações pendentes</div>
                </a>
                
                <a href="?filtro=lidas" class="card <?php echo $filtro === 'lidas' ? 'active' : ''; ?>">
                    <h3><i class="fas fa-envelope-open"></i> Lidas</h3>
                    <div class="stats-number"><?php echo $contadores['lida']; ?></div>
                    <div class="stats-label">Notificações lidas</div>
                </a>
            </div>
            
            <!-- Filtros e Pesquisa -->
            <div class="filtros-container">
                <div class="filtro-group">
                    <a href="?filtro=todas" class="filtro-btn <?php echo $filtro === 'todas' ? 'active' : ''; ?>">Todas</a>
                    <a href="?filtro=pendentes" class="filtro-btn <?php echo $filtro === 'pendentes' ? 'active' : ''; ?>">Pendentes</a>
                    <a href="?filtro=lidas" class="filtro-btn <?php echo $filtro === 'lidas' ? 'active' : ''; ?>">Lidas</a>
                </div>
                
                <form method="GET" class="search-box">
                    <i class="fas fa-search"></i>
                    <input type="text" name="pesquisa" placeholder="Pesquisar notificações..." value="<?php echo htmlspecialchars($pesquisa); ?>">
                    <input type="hidden" name="filtro" value="<?php echo $filtro; ?>">
                </form>
            </div>
            
            <!-- Ações em Lote -->
            <div class="acoes-lote">
                <span>Ações em lote:</span>
                <a href="?filtro=<?php echo $filtro; ?>&marcar_todas_lidas=true" class="btn btn-success btn-sm" 
                   onclick="return confirm('Tem certeza que deseja marcar TODAS as notificações como lidas?')">
                    <i class="fas fa-check-double"></i> Marcar Todas como Lidas
                </a>
                <a href="?filtro=<?php echo $filtro; ?>&excluir_todas_lidas=true" class="btn btn-danger btn-sm" 
                   onclick="return confirm('Tem certeza que deseja excluir TODAS as notificações lidas? Esta ação não pode ser desfeita.')">
                    <i class="fas fa-trash"></i> Excluir Todas as Lidas
                </a>
            </div>
            
            <!-- Lista de Notificações -->
            <div class="notificacoes-container">
                <?php if (mysqli_num_rows($result) > 0): ?>
                    <?php while ($row = mysqli_fetch_assoc($result)): 
                        $iconClass = 'info';
                        if ($row['tipo'] === 'success') $iconClass = 'success';
                        if ($row['tipo'] === 'warning') $iconClass = 'warning';
                        if ($row['tipo'] === 'danger') $iconClass = 'danger';
                    ?>
                        <div class="notificacao-item <?php echo $row['status'] === 'pendente' ? 'pendente' : ''; ?>">
                            <div class="notificacao-icon <?php echo $iconClass; ?>">
                                <i class="fas 
                                    <?php echo $row['tipo'] === 'success' ? 'fa-check-circle' : ''; ?>
                                    <?php echo $row['tipo'] === 'warning' ? 'fa-exclamation-triangle' : ''; ?>
                                    <?php echo $row['tipo'] === 'danger' ? 'fa-exclamation-circle' : ''; ?>
                                    <?php echo empty($row['tipo']) || $row['tipo'] === 'info' ? 'fa-info-circle' : ''; ?>
                                "></i>
                            </div>
                            
                            <div class="notificacao-content">
                                <div class="notificacao-titulo"><?php echo htmlspecialchars($row['titulo'] ?? 'Notificação'); ?></div>
                                <div class="notificacao-mensagem"><?php echo htmlspecialchars($row['mensagem']); ?></div>
                                <div class="notificacao-meta">
                                    <span><i class="far fa-clock"></i> <?php echo date('d/m/Y H:i', strtotime($row['data_envio'])); ?></span>
                                    <?php if ($row['status'] === 'lida' && !empty($row['data_leitura'])): ?>
                                        <span><i class="far fa-eye"></i> Lida em: <?php echo date('d/m/Y H:i', strtotime($row['data_leitura'])); ?></span>
                                    <?php endif; ?>
                                    <span class="notificacao-status status-<?php echo $row['status']; ?>">
                                        <?php echo $row['status'] === 'pendente' ? 'Não lida' : 'Lida'; ?>
                                    </span>
                                </div>
                            </div>
                            
                            <div class="notificacao-acoes">
                                <?php if ($row['status'] === 'pendente'): ?>
                                    <a href="?filtro=<?php echo $filtro; ?>&marcar_lida=<?php echo $row['id']; ?>" class="btn btn-success btn-icon" 
                                       title="Marcar como lida">
                                        <i class="fas fa-check"></i>
                                    </a>
                                <?php endif; ?>
                                
                                <?php if (!empty($row['link'])): ?>
                                    <a href="<?php echo htmlspecialchars($row['link']); ?>" class="btn btn-primary btn-icon" 
                                       title="Ver detalhes">
                                        <i class="fas fa-external-link-alt"></i>
                                    </a>
                                <?php endif; ?>
                                
                                <a href="?filtro=<?php echo $filtro; ?>&excluir_notificacao=<?php echo $row['id']; ?>" class="btn btn-danger btn-icon" 
                                   title="Excluir notificação" 
                                   onclick="return confirm('Tem certeza que deseja excluir esta notificação?')">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-bell-slash"></i>
                        <h3>Nenhuma notificação encontrada</h3>
                        <p>Você não possui notificações <?php echo $filtro !== 'todas' ? $filtro : ''; ?> no momento.</p>
                        <?php if (!empty($pesquisa)): ?>
                            <a href="?" class="btn btn-primary">Limpar pesquisa</a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- Paginação (pode ser implementada posteriormente) -->
            <!-- <div class="paginacao">
                <a href="#" class="ativa">1</a>
                <a href="#">2</a>
                <a href="#">3</a>
                <a href="#">></a>
            </div> -->
        </main>
    </div>

    <script>
        // Pesquisa em tempo real (opcional)
        document.addEventListener('DOMContentLoaded', function() {
            const searchInput = document.querySelector('input[name="pesquisa"]');
            const searchForm = document.querySelector('.search-box');
            
            // Opcional: enviar formulário automaticamente após digitar
            let searchTimeout;
            searchInput.addEventListener('input', function() {
                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(function() {
                    searchForm.submit();
                }, 800);
            });
            
            // Marcar notificação como lida ao clicar nela (se for pendente)
            const notificacoes = document.querySelectorAll('.notificacao-item.pendente');
            notificacoes.forEach(notificacao => {
                notificacao.addEventListener('click', function(e) {
                    // Evitar ação se clicou em um link/botão
                    if (e.target.tagName === 'A' || e.target.closest('a')) {
                        return;
                    }
                    
                    const link = notificacao.querySelector('a[href*="marcar_lida"]');
                    if (link) {
                        window.location.href = link.href;
                    }
                });
            });
        });
    </script>
</body>
</html>