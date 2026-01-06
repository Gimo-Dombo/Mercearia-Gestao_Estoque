<?php
session_start();
include '../../Conexao-e-Acesso-Seguranca/conexao.php';

// Verifica se o usuário está logado
if (!isset($_SESSION['usuario_id'])) {
    header("Location: ../../../login.html");
    exit;
}

$uid = (int)$_SESSION['usuario_id'];

// Busca dados do usuário
$sql = "SELECT id, nome, email, cargo, foto_perfil, ultimo_login, data_cadastro FROM usuarios WHERE id = ?";
$stmt = $mysqli->prepare($sql);
$stmt->bind_param("i", $uid);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user) {
    session_destroy();
    header("Location: ../../../login.html?error=invalid_user");
    exit;
}

// Proteção CSRF
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Processar atualização do perfil
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verifica CSRF
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $_SESSION['mensagem'] = ['tipo' => 'erro', 'texto' => 'Token de segurança inválido!'];
        header("Location: index.php");
        exit;
    }

    // Atualizar informações básicas
    if (isset($_POST['atualizar_perfil'])) {
        $nome = $mysqli->real_escape_string($_POST['nome']);
        $email = $mysqli->real_escape_string($_POST['email']);
        
        // Verifica se o email já existe para outro usuário
        $sql = "SELECT id FROM usuarios WHERE email = ? AND id != ?";
        $stmt = $mysqli->prepare($sql);
        $stmt->bind_param("si", $email, $uid);
        $stmt->execute();
        
        if ($stmt->get_result()->num_rows > 0) {
            $_SESSION['mensagem'] = ['tipo' => 'erro', 'texto' => 'Este email já está em uso por outro usuário!'];
        } else {
            $sql = "UPDATE usuarios SET nome = ?, email = ? WHERE id = ?";
            $stmt = $mysqli->prepare($sql);
            $stmt->bind_param("ssi", $nome, $email, $uid);
            
            if ($stmt->execute()) {
                $_SESSION['mensagem'] = ['tipo' => 'sucesso', 'texto' => 'Perfil atualizado com sucesso!'];
                // Atualiza os dados na sessão
                $_SESSION['usuario_nome'] = $nome;
                $_SESSION['usuario_email'] = $email;
                $user['nome'] = $nome;
                $user['email'] = $email;
            } else {
                $_SESSION['mensagem'] = ['tipo' => 'erro', 'texto' => 'Erro ao atualizar perfil!'];
            }
        }
        $stmt->close();
    }
    
    // Atualizar senha
    if (isset($_POST['alterar_senha'])) {
        $senha_atual = $_POST['senha_atual'];
        $nova_senha = $_POST['nova_senha'];
        $confirma_senha = $_POST['confirma_senha'];
        
        // Verifica se a senha atual está correta
        $sql = "SELECT senha FROM usuarios WHERE id = ?";
        $stmt = $mysqli->prepare($sql);
        $stmt->bind_param("i", $uid);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        
        if (!password_verify($senha_atual, $result['senha'])) {
            $_SESSION['mensagem'] = ['tipo' => 'erro', 'texto' => 'Senha atual incorreta!'];
        } elseif ($nova_senha !== $confirma_senha) {
            $_SESSION['mensagem'] = ['tipo' => 'erro', 'texto' => 'As novas senhas não coincidem!'];
        } else {
            $hash_senha = password_hash($nova_senha, PASSWORD_BCRYPT);
            $sql = "UPDATE usuarios SET senha = ? WHERE id = ?";
            $stmt = $mysqli->prepare($sql);
            $stmt->bind_param("si", $hash_senha, $uid);
            
            if ($stmt->execute()) {
                $_SESSION['mensagem'] = ['tipo' => 'sucesso', 'texto' => 'Senha alterada com sucesso!'];
            } else {
                $_SESSION['mensagem'] = ['tipo' => 'erro', 'texto' => 'Erro ao alterar senha!'];
            }
            $stmt->close();
        }
    }
    
    // Atualizar foto de perfil
    if (isset($_POST['atualizar_foto'])) {
        if (isset($_FILES['foto_perfil']) && $_FILES['foto_perfil']['error'] === UPLOAD_ERR_OK) {
            $extensao = pathinfo($_FILES['foto_perfil']['name'], PATHINFO_EXTENSION);
            $extensoes_validas = ['jpg', 'jpeg', 'png', 'gif'];
            
            if (in_array(strtolower($extensao), $extensoes_validas)) {
                $nome_arquivo = 'perfil_' . $uid . '_' . time() . '.' . $extensao;
                $caminho_destino = '../../../uploads/' . $nome_arquivo;
                
                if (move_uploaded_file($_FILES['foto_perfil']['tmp_name'], $caminho_destino)) {
                    // Remove a foto antiga se existir e não for a padrão
                    if (!empty($user['foto_perfil']) && $user['foto_perfil'] !== 'default-avatar.jpg') {
                        @unlink('../../../uploads/' . $user['foto_perfil']);
                    }
                    
                    $sql = "UPDATE usuarios SET foto_perfil = ? WHERE id = ?";
                    $stmt = $mysqli->prepare($sql);
                    $stmt->bind_param("si", $nome_arquivo, $uid);
                    
                    if ($stmt->execute()) {
                        $_SESSION['mensagem'] = ['tipo' => 'sucesso', 'texto' => 'Foto de perfil atualizada com sucesso!'];
                        $_SESSION['usuario_foto'] = $nome_arquivo;
                        $user['foto_perfil'] = $nome_arquivo;
                    } else {
                        $_SESSION['mensagem'] = ['tipo' => 'erro', 'texto' => 'Erro ao atualizar foto no banco de dados!'];
                        @unlink($caminho_destino);
                    }
                    $stmt->close();
                } else {
                    $_SESSION['mensagem'] = ['tipo' => 'erro', 'texto' => 'Erro ao mover o arquivo enviado!'];
                }
            } else {
                $_SESSION['mensagem'] = ['tipo' => 'erro', 'texto' => 'Formato de arquivo inválido! Use JPG, PNG ou GIF.'];
            }
        } else {
            $_SESSION['mensagem'] = ['tipo' => 'erro', 'texto' => 'Nenhuma imagem foi enviada ou ocorreu um erro no upload!'];
        }
    }
    
    header("Location: index.php");
    exit;
}

// Buscar estatísticas do usuário
$sql_pedidos = "SELECT COUNT(*) as total_pedidos FROM pedidos WHERE usuario_id = ?";
$stmt = $mysqli->prepare($sql_pedidos);
$stmt->bind_param("i", $uid);
$stmt->execute();
$estatisticas['total_pedidos'] = $stmt->get_result()->fetch_assoc()['total_pedidos'];
$stmt->close();

$sql_ultimo_pedido = "SELECT data_pedido FROM pedidos WHERE usuario_id = ? ORDER BY data_pedido DESC LIMIT 1";
$stmt = $mysqli->prepare($sql_ultimo_pedido);
$stmt->bind_param("i", $uid);
$stmt->execute();
$ultimo_pedido = $stmt->get_result()->fetch_assoc();
$estatisticas['ultimo_pedido'] = $ultimo_pedido ? date('d/m/Y H:i', strtotime($ultimo_pedido['data_pedido'])) : 'Nenhum pedido';
$stmt->close();

// Configurações do sistema
$configs = [];
$result = $mysqli->query("SELECT chave, valor FROM configuracoes");
while ($row = $result->fetch_assoc()) {
    $configs[$row['chave']] = $row['valor'];
}
?>
<!DOCTYPE html>
<html lang="pt-BR" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Perfil do Usuário">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <meta name="csrf-token" content="<?= $_SESSION['csrf_token'] ?>">
    
    <title>Meu Perfil | <?= htmlspecialchars($configs['nome_empresa'] ?? 'Sistema') ?></title>
    
    <!-- Fontes -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
    
    <!-- Ícones -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- CSS Principal -->
    <link rel="stylesheet" href="../../css/admin.css?v=<?= $configs['versao_sistema'] ?? '1.0.0' ?>">
    <link rel="stylesheet" href="../../../CSS/admin.css">
     <link rel="stylesheet" href="../../../CSS/admin5.css">
    
    <!-- CSS específico para a página de perfil -->
    <style>
        .profile-page {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .profile-header {
            display: flex;
            align-items: center;
            margin-bottom: 30px;
        }
        
        .profile-avatar {
            position: relative;
            margin-right: 30px;
        }
        
        .profile-avatar img {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            object-fit: cover;
            border: 5px solid #fff;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .profile-avatar-edit {
            position: absolute;
            bottom: 10px;
            right: 10px;
            background: #4e73df;
            color: white;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            box-shadow: 0 2px 5px rgba(0,0,0,0.2);
        }
        
        .profile-info h2 {
            margin: 0;
            font-size: 28px;
            color: #333;
        }
        
        .profile-role {
            display: inline-block;
            padding: 4px 12px;
            background: #f8f9fa;
            border-radius: 20px;
            font-size: 14px;
            margin: 5px 0;
            color: #6c757d;
        }
        
        .profile-details {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 10px;
        }
        
        .profile-detail {
            display: flex;
            align-items: center;
            font-size: 14px;
            color: #6c757d;
        }
        
        .profile-detail i {
            margin-right: 5px;
            color: #4e73df;
        }
        
        .profile-sections {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
        }
        
        .profile-card {
            background: #fff;
            border-radius: 10px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            margin-bottom: 30px;
        }
        
        .profile-card h3 {
            margin-top: 0;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 1px solid #eee;
            color: #4e73df;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: #555;
        }
        
        .form-control {
            width: 100%;
            padding: 10px 15px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
            transition: border 0.3s;
        }
        
        .form-control:focus {
            border-color: #4e73df;
            outline: none;
        }
        
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            font-size: 14px;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .btn-primary {
            background: #4e73df;
            color: white;
        }
        
        .btn-primary:hover {
            background: #3a5bbf;
        }
        
        .btn-secondary {
            background: #f8f9fa;
            color: #333;
        }
        
        .btn-secondary:hover {
            background: #e9ecef;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }
        
        .stat-card {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            text-align: center;
        }
        
        .stat-card h4 {
            margin: 0 0 5px 0;
            font-size: 14px;
            color: #6c757d;
        }
        
        .stat-card p {
            margin: 0;
            font-size: 24px;
            font-weight: 600;
            color: #4e73df;
        }
        
        @media (max-width: 768px) {
            .profile-header {
                flex-direction: column;
                text-align: center;
            }
            
            .profile-avatar {
                margin-right: 0;
                margin-bottom: 20px;
            }
            
            .profile-sections {
                grid-template-columns: 1fr;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body class="admin-dashboard">
    <!-- Loading overlay -->
    <div id="loading-overlay">
        <div class="spinner"></div>
    </div>
    
    <div class="admin-container">
        <!-- Sidebar -->
        <aside class="admin-sidebar" id="admin-sidebar">
            <div class="sidebar-header">
                <div class="logo-container">
                    <span class="logo-text"><?= htmlspecialchars($configs['nome_empresa'] ?? 'Admin') ?></span>
                </div>
                <button class="sidebar-toggle" id="sidebar-toggle">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <div class="profile-card">
                <div class="profile-image">
                    <img src="<?= htmlspecialchars($user['foto_perfil'] ? '/uploads/' . $user['foto_perfil'] : '/assets/img/default-avatar.jpg') ?>" 
                         alt="Foto de <?= htmlspecialchars($user['nome']) ?>">
                    <form id="form-foto" method="post" enctype="multipart/form-data" class="ajax-form">
                        <input type="file" name="foto_perfil" id="foto-perfil" accept="image/*">
                        <label for="foto-perfil" class="edit-icon" title="Alterar foto">
                            <i class="fas fa-camera"></i>
                        </label>
                        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                        <input type="hidden" name="action" value="update_profile_pic">
                    </form>
                </div>
                <div class="profile-info">
                    <h3><?= htmlspecialchars($user['nome']) ?></h3>
                    <p class="role-badge badge-<?= $user['cargo'] ?>">
                        <?= htmlspecialchars(ucfirst($user['cargo'])) ?>
                    </p>
                    <p class="profile-email">
                        <i class="fas fa-envelope"></i> <?= htmlspecialchars($user['email']) ?>
                    </p>
                </div>
            </div>

            <nav class="admin-menu" id="admin-menu">
                <ul>
                    <li class="">
                        <a href="/php/dashboards/dashboard.php">
                            <i class="fas fa-tachometer-alt"></i>
                            <span class="menu-text">Dashboard</span>
                        </a>
                    </li>
                    
                    <li class="menu-section">Gerenciamento</li>
                    
                    <li class="">
                        <a href="/php/dashboards/cardapio/gerenciar.php">
                            <i class="fas fa-utensils"></i>
                            <span class="menu-text">Cardápio</span>
                        </a>
                    </li>
                    
                    <li class="">
                        <a href="/php/dashboards/pedidos/lista.php">
                            <i class="fas fa-receipt"></i>
                            <span class="menu-text">Pedidos</span>
                        </a>
                    </li>
                    
                    <li class="">
                        <a href="/php/dashboards/clientes/">
                            <i class="fas fa-users"></i>
                            <span class="menu-text">Clientes</span>
                        </a>
                    </li>
                    
                    <li class="menu-section">Administração</li>
                    
                    <li class="">
                        <a href="/php/dashboards/funcionarios/">
                            <i class="fas fa-users-cog"></i>
                            <span class="menu-text">Funcionários</span>
                        </a>
                    </li>
                    
                    <li class="">
                        <a href="/php/dashboards/relatorios/">
                            <i class="fas fa-chart-bar"></i>
                            <span class="menu-text">Relatórios</span>
                        </a>
                    </li>
                    
                    <li class="">
                        <a href="/php/dashboards/comunicacao/">
                            <i class="fas fa-comments"></i>
                            <span class="menu-text">Comunicação</span>
                        </a>
                    </li>
                    
                    <li class="">
                        <a href="/php/dashboards/configuracoes/">
                            <i class="fas fa-cog"></i>
                            <span class="menu-text">Configurações</span>
                        </a>
                    </li>
                </ul>
            </nav>

            <div class="system-status">
                <h4>Status do Sistema</h4>
                <div class="status-item success">
                    <i class="fas fa-check-circle"></i>
                    <span>Tudo ok</span>
                </div>
                <div class="status-item info">
                    <i class="fas fa-server"></i>
                    <span>v<?= $configs['versao_sistema'] ?? '1.0.0' ?></span>
                </div>
            </div>
            
            <div class="sidebar-footer">
                <button class="btn-collapse" id="sidebar-collapse">
                    <i class="fas fa-chevron-left"></i>
                    <span>Recolher</span>
                </button>
            </div>
        </aside>
        
        <main class="admin-main">
            <header class="admin-header">
                <div class="header-left">
                    <div class="mobile-menu-toggle">
                        <i class="fas fa-bars"></i>
                    </div>
                    <h1>Meu Perfil</h1>
                    <p class="welcome-message">
                        Bem-vindo, <strong><?= htmlspecialchars($user['nome']) ?></strong>
                        <span class="last-login">Último acesso: <?= date('d/m/Y H:i', strtotime($user['ultimo_login'])) ?></span>
                    </p>
                </div>
                
                <div class="header-right">
                    <div class="theme-toggle">
                        <i class="fas fa-moon"></i>
                        <i class="fas fa-sun"></i>
                    </div>
                    
                    <div class="notifications-dropdown-container">
                        <div class="notifications" id="notifications-bell">
                            <i class="fas fa-bell"></i>
                            <span class="badge pulse" id="notification-count">0</span>
                        </div>
                        <div class="notifications-dropdown" id="notifications-dropdown">
                            <div class="dropdown-header">
                                <h4>Notificações</h4>
                                <a href="#" class="mark-all-read">Marcar todas como lidas</a>
                            </div>
                            <div class="notifications-list" id="notifications-list">
                                <div class="loading-notifications">
                                    <i class="fas fa-spinner fa-spin"></i>
                                </div>
                            </div>
                            <div class="dropdown-footer">
                                <a href="/php/dashboards/comunicacao/">Ver todas</a>
                            </div>
                        </div>
                    </div>
                    
                    <div class="user-dropdown">
                        <div class="user-avatar">
                            <img src="<?= htmlspecialchars($user['foto_perfil'] ? '/uploads/' . $user['foto_perfil'] : '/assets/img/default-avatar.jpg') ?>" 
                                 alt="<?= htmlspecialchars($user['nome']) ?>">
                        </div>
                        <span class="user-name"><?= htmlspecialchars(explode(' ', $user['nome'])[0]) ?></span>
                        <i class="fas fa-chevron-down"></i>
                        
                        <div class="user-dropdown-menu">
                            <a href="/php/dashboards/perfil/">
                                <i class="fas fa-user"></i> Meu Perfil
                            </a>
                            <a href="/php/dashboards/configuracoes/">
                                <i class="fas fa-cog"></i> Configurações
                            </a>
                            <div class="dropdown-divider"></div>
                            <a href="/php/logout.php" class="logout-link">
                                <i class="fas fa-sign-out-alt"></i> Sair
                            </a>
                        </div>
                    </div>
                </div>
            </header>

            <?php if (isset($_SESSION['mensagem'])): ?>
                <div class="alert alert-<?= $_SESSION['mensagem']['tipo'] ?> alert-dismissible">
                    <?= $_SESSION['mensagem']['texto'] ?>
                    <button type="button" class="close-alert" aria-label="Fechar">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <?php unset($_SESSION['mensagem']); ?>
            <?php endif; ?>

            <div class="profile-page">
                <div class="profile-header">
                    <div class="profile-avatar">
                        <img src="<?= htmlspecialchars($user['foto_perfil'] ? '/uploads/' . $user['foto_perfil'] : '/assets/img/default-avatar.jpg') ?>" 
                             alt="Foto de perfil de <?= htmlspecialchars($user['nome']) ?>">
                        <form id="avatar-form" method="post" enctype="multipart/form-data" class="profile-avatar-edit">
                            <input type="file" name="foto_perfil" id="avatar-upload" accept="image/*" style="display: none;">
                            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                            <input type="hidden" name="atualizar_foto" value="1">
                            <label for="avatar-upload" style="cursor: pointer;">
                                <i class="fas fa-camera"></i>
                            </label>
                        </form>
                    </div>
                    <div class="profile-info">
                        <h2><?= htmlspecialchars($user['nome']) ?></h2>
                        <span class="profile-role"><?= htmlspecialchars(ucfirst($user['cargo'])) ?></span>
                        <div class="profile-details">
                            <span class="profile-detail">
                                <i class="fas fa-envelope"></i> <?= htmlspecialchars($user['email']) ?>
                            </span>
                            <span class="profile-detail">
                                <i class="fas fa-calendar-alt"></i> Membro desde <?= date('d/m/Y', strtotime($user['data_cadastro'])) ?>
                            </span>
                            <span class="profile-detail">
                                <i class="fas fa-clock"></i> Último acesso: <?= date('d/m/Y H:i', strtotime($user['ultimo_login'])) ?>
                                <?php if (!empty($user['foto_perfil'])): ?>
                                    <span class="profile-detail">
                                        <img src="<?= htmlspecialchars('/uploads/' . $user['foto_perfil']) ?>" alt="Foto de perfil" style="width:32px;height:32px;border-radius:50%;margin-left:10px;vertical-align:middle;">
                                    </span>
                                <?php endif; ?>
                            </span>
                        </div>
                    </div>
                </div>

                <div class="profile-sections">
                    <div class="profile-section">
                        <div class="profile-card">
                            <h3>Estatísticas</h3>
                            <div class="stats-grid">
                                <div class="stat-card">
                                    <h4>Total de Pedidos</h4>
                                    <p><?= $estatisticas['total_pedidos'] ?></p>
                                </div>
                                <div class="stat-card">
                                    <h4>Último Pedido</h4>
                                    <p><?= $estatisticas['ultimo_pedido'] ?></p>
                                </div>
                            </div>
                        </div>

                        <div class="profile-card">
                            <h3>Alterar Senha</h3>
                            <form method="POST" id="form-senha">
                                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                                
                                <div class="form-group">
                                    <label for="senha_atual">Senha Atual</label>
                                    <input type="password" id="senha_atual" name="senha_atual" class="form-control" required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="nova_senha">Nova Senha</label>
                                    <input type="password" id="nova_senha" name="nova_senha" class="form-control" required minlength="6">
                                </div>
                                
                                <div class="form-group">
                                    <label for="confirma_senha">Confirmar Nova Senha</label>
                                    <input type="password" id="confirma_senha" name="confirma_senha" class="form-control" required minlength="6">
                                </div>
                                
                                <div class="form-actions">
                                    <button type="submit" name="alterar_senha" class="btn btn-primary">Alterar Senha</button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <div class="profile-section">
                        <div class="profile-card">
                            <h3>Informações do Perfil</h3>
                            <form method="POST" id="form-perfil">
                                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                                
                                <div class="form-group">
                                    <label for="nome">Nome Completo</label>
                                    <input type="text" id="nome" name="nome" class="form-control" value="<?= htmlspecialchars($user['nome']) ?>" required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="email">Email</label>
                                    <input type="email" id="email" name="email" class="form-control" value="<?= htmlspecialchars($user['email']) ?>" required>
                                </div>

                                <div class="form-group">
                                    <label for="foto_perfil">Foto de Perfil</label>
                                    <input type="file" id="foto_perfil" name="foto_perfil" class="form-control" accept="image/*">
                                    <small>Formatos permitidos: JPG, PNG, GIF.</small>
                                </div>

                                <div class="form-group">
                                    <label for="cargo">Cargo</label>
                                    <input type="text" id="cargo" class="form-control" value="<?= htmlspecialchars(ucfirst($user['cargo'])) ?>" disabled>
                                </div>
                                
                                <div class="form-actions">
                                    <button type="submit" name="atualizar_perfil" class="btn btn-primary">Atualizar Perfil</button>
                                </div>
                            </form>
                        </div>

                        <div class="profile-card">
                            <h3>Atividade Recente</h3>
                            <p>Seu histórico de atividades aparecerá aqui em breve.</p>
                            <!-- Espaço reservado para futura implementação de histórico de atividades -->
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script src="../../js/admin.js"></script>
    <script>
        // Controle do sidebar
        document.addEventListener('DOMContentLoaded', function() {
            const sidebar = document.getElementById('admin-sidebar');
            const toggleBtn = document.getElementById('sidebar-toggle');
            const collapseBtn = document.getElementById('sidebar-collapse');
            const mobileToggle = document.querySelector('.mobile-menu-toggle');
            
            // Toggle mobile menu
            mobileToggle.addEventListener('click', function() {
                sidebar.classList.add('mobile-open');
            });
            
            toggleBtn.addEventListener('click', function() {
                sidebar.classList.remove('mobile-open');
            });
            
            // Collapse/expand sidebar
            collapseBtn.addEventListener('click', function() {
                document.body.classList.toggle('sidebar-collapsed');
                localStorage.setItem('sidebarCollapsed', document.body.classList.contains('sidebar-collapsed'));
                
                const icon = this.querySelector('i');
                if (document.body.classList.contains('sidebar-collapsed')) {
                    icon.classList.remove('fa-chevron-left');
                    icon.classList.add('fa-chevron-right');
                    this.querySelector('span').textContent = 'Expandir';
                } else {
                    icon.classList.remove('fa-chevron-right');
                    icon.classList.add('fa-chevron-left');
                    this.querySelector('span').textContent = 'Recolher';
                }
            });
            
            // Restaurar estado do sidebar
            if (localStorage.getItem('sidebarCollapsed') === 'true') {
                document.body.classList.add('sidebar-collapsed');
                collapseBtn.querySelector('i').classList.remove('fa-chevron-left');
                collapseBtn.querySelector('i').classList.add('fa-chevron-right');
                collapseBtn.querySelector('span').textContent = 'Expandir';
            }
            
            // Toggle de tema
            const themeToggle = document.querySelector('.theme-toggle');
            themeToggle.addEventListener('click', function() {
                document.body.classList.toggle('dark-mode');
                localStorage.setItem('darkMode', document.body.classList.contains('dark-mode'));
            });
            
            // Restaurar tema
            if (localStorage.getItem('darkMode') === 'true') {
                document.body.classList.add('dark-mode');
            }
            
            // Notificações dropdown
            const notificationsBell = document.getElementById('notifications-bell');
            const notificationsDropdown = document.getElementById('notifications-dropdown');
            
            notificationsBell.addEventListener('click', function(e) {
                e.stopPropagation();
                notificationsDropdown.classList.toggle('show');
                
                // Carregar notificações
                if (notificationsDropdown.classList.contains('show')) {
                    fetchNotifications();
                }
            });
            
            // Fechar dropdown quando clicar fora
            document.addEventListener('click', function() {
                notificationsDropdown.classList.remove('show');
            });
            
            function fetchNotifications() {
                fetch('/php/api/notificacoes.php')
                    .then(response => response.json())
                    .then(data => {
                        const notificationsList = document.getElementById('notifications-list');
                        notificationsList.innerHTML = '';
                        
                        if (data.length === 0) {
                            notificationsList.innerHTML = '<div class="no-notifications">Nenhuma notificação</div>';
                            return;
                        }
                        
                        data.forEach(notification => {
                            const notificationItem = document.createElement('div');
                            notificationItem.className = `notification-item ${notification.lida ? '' : 'unread'}`;
                            notificationItem.innerHTML = `
                                <div class="notification-icon">
                                    <i class="fas fa-${notification.icone}"></i>
                                </div>
                                <div class="notification-content">
                                    <p>${notification.mensagem}</p>
                                    <small>${notification.data}</small>
                                </div>
                            `;
                            notificationsList.appendChild(notificationItem);
                        });
                    });
            }
            
            // Atualizar contador de notificações
            function updateNotificationCount() {
                fetch('/php/api/notificacoes.php?count=true')
                    .then(response => response.json())
                    .then(data => {
                        const countElement = document.getElementById('notification-count');
                        countElement.textContent = data.count > 0 ? data.count : '';
                    });
            }
            
            // Atualizar a cada 5 minutos
            updateNotificationCount();
            setInterval(updateNotificationCount, 300000);
            
            // Upload de foto de perfil
            const avatarUpload = document.getElementById('avatar-upload');
            avatarUpload.addEventListener('change', function() {
                if (this.files && this.files[0]) {
                    const form = document.getElementById('avatar-form');
                    const formData = new FormData(form);
                    
                    fetch('', {
                        method: 'POST',
                        body: formData
                    }).then(response => {
                        if (response.ok) {
                            window.location.reload();
                        }
                    });
                }
            });
            
            // Validação do formulário de senha
            const formSenha = document.getElementById('form-senha');
            formSenha.addEventListener('submit', function(e) {
                const novaSenha = document.getElementById('nova_senha').value;
                const confirmaSenha = document.getElementById('confirma_senha').value;
                
                if (novaSenha !== confirmaSenha) {
                    e.preventDefault();
                    alert('As senhas não coincidem!');
                }
            });
        });
    </script>
</body>
</html>