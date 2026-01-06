<?php
session_start();
require 'db.php';
require 'auth.php';

// Verificar se o usuário está logado
if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit();
}

// Carregar dados do usuário
$usuario_id = $_SESSION['usuario_id'];
$query = "SELECT * FROM usuarios WHERE id = ?";
$stmt = $mysqli->prepare($query);
$stmt->bind_param("i", $usuario_id);
$stmt->execute();
$result = $stmt->get_result();
$usuario = $result->fetch_assoc();

if (!$usuario) {
    die("Usuário não encontrado!");
}

// Carregar estatísticas do usuário
$query_stats = "SELECT 
    COUNT(DISTINCT v.id) as total_vendas,
    SUM(v.total) as valor_total_vendas,
    COUNT(DISTINCT p.id) as produtos_cadastrados,
    COUNT(DISTINCT c.id) as clientes_cadastrados
FROM usuarios u
LEFT JOIN vendas v ON u.id = v.usuario_id AND DATE(v.data_venda) = CURDATE()
LEFT JOIN produtos p ON u.id = p.usuario_cadastro
LEFT JOIN clientes c ON u.id = c.usuario_cadastro
WHERE u.id = ?";

$stmt_stats = $mysqli->prepare($query_stats);
$stmt_stats->bind_param("i", $usuario_id);
$stmt_stats->execute();
$estatisticas = $stmt_stats->get_result()->fetch_assoc();

// Carregar atividades do usuário
$query_atividades = "SELECT * FROM atividades WHERE usuario_id = ? ORDER BY data_hora DESC LIMIT 10";
$stmt_atividades = $mysqli->prepare($query_atividades);
$stmt_atividades->bind_param("i", $usuario_id);
$stmt_atividades->execute();
$atividades = $stmt_atividades->get_result();

// Carregar notificações
$query_notificacoes = "SELECT * FROM notificacoes WHERE usuario_id = ? AND lida = 0 ORDER BY data_criacao DESC LIMIT 5";
$stmt_notificacoes = $mysqli->prepare($query_notificacoes);
$stmt_notificacoes->bind_param("i", $usuario_id);
$stmt_notificacoes->execute();
$notificacoes = $stmt_notificacoes->get_result();

// Processar atualização do perfil
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'update_profile':
                atualizarPerfil($mysqli, $usuario, $usuario_id);
                break;
            case 'update_preferences':
                atualizarPreferencias($mysqli, $usuario_id);
                break;
            case 'update_security':
                atualizarSeguranca($mysqli, $usuario, $usuario_id);
                break;
        }
    }
}

function atualizarPerfil($mysqli, $usuario, $usuario_id) {
    $nome = $mysqli->real_escape_string($_POST['nome']);
    $email = $mysqli->real_escape_string($_POST['email']);
    $apelido = $mysqli->real_escape_string($_POST['apelido']);
    $data_nascimento = $mysqli->real_escape_string($_POST['data_nascimento']);
    $sexo = $mysqli->real_escape_string($_POST['sexo']);
    $username = $mysqli->real_escape_string($_POST['username']);
    $pais = $mysqli->real_escape_string($_POST['pais']);
    $provincia = $mysqli->real_escape_string($_POST['provincia']);
    $distrito = $mysqli->real_escape_string($_POST['distrito']);
    $bairro = $mysqli->real_escape_string($_POST['bairro']);
    $telefone = $mysqli->real_escape_string($_POST['telefone']);
    $biografia = $mysqli->real_escape_string($_POST['biografia']);
    
    // Atualizar foto de perfil se enviada
    $foto_perfil = $usuario['foto_perfil'];
    if (isset($_FILES['foto_perfil']) && $_FILES['foto_perfil']['error'] === UPLOAD_ERR_OK) {
        $foto_perfil = uploadFotoPerfil($_FILES['foto_perfil'], $usuario_id, $foto_perfil);
    }
    
    // Atualizar dados no banco
    $query_update = "UPDATE usuarios SET 
                    nome = ?, 
                    email = ?, 
                    apelido = ?, 
                    data_nascimento = ?, 
                    sexo = ?, 
                    username = ?, 
                    pais = ?, 
                    provincia = ?, 
                    distrito = ?, 
                    bairro = ?, 
                    telefone = ?,
                    biografia = ?,
                    foto_perfil = ?, 
                    data_atualizacao = NOW() 
                    WHERE id = ?";
    
    $stmt_update = $mysqli->prepare($query_update);
    $stmt_update->bind_param("sssssssssssssi", 
        $nome, $email, $apelido, $data_nascimento, $sexo, 
        $username, $pais, $provincia, $distrito, $bairro, $telefone, $biografia, $foto_perfil, $usuario_id);
    
    if ($stmt_update->execute()) {
        // Registrar atividade
        registrarAtividade($mysqli, $usuario_id, "atualizou o perfil");
        
        $_SESSION['mensagem_sucesso'] = "Perfil atualizado com sucesso!";
        $_SESSION['usuario_nome'] = $nome;
    } else {
        $_SESSION['mensagem_erro'] = "Erro ao atualizar perfil: " . $mysqli->error;
    }
    
    header("Location: perfil.php");
    exit();
}

function atualizarPreferencias($mysqli, $usuario_id) {
    $tema = $mysqli->real_escape_string($_POST['tema']);
    $notificacoes_email = isset($_POST['notificacoes_email']) ? 1 : 0;
    $notificacoes_sistema = isset($_POST['notificacoes_sistema']) ? 1 : 0;
    $idioma = $mysqli->real_escape_string($_POST['idioma']);
    $fuso_horario = $mysqli->real_escape_string($_POST['fuso_horario']);
    
    $query = "UPDATE usuarios SET 
              tema = ?,
              notificacoes_email = ?,
              notificacoes_sistema = ?,
              idioma = ?,
              fuso_horario = ?
              WHERE id = ?";
    
    $stmt = $mysqli->prepare($query);
    $stmt->bind_param("siissi", $tema, $notificacoes_email, $notificacoes_sistema, $idioma, $fuso_horario, $usuario_id);
    
    if ($stmt->execute()) {
        $_SESSION['mensagem_sucesso'] = "Preferências atualizadas com sucesso!";
    } else {
        $_SESSION['mensagem_erro'] = "Erro ao atualizar preferências: " . $mysqli->error;
    }
    
    header("Location: perfil.php");
    exit();
}

function atualizarSeguranca($mysqli, $usuario, $usuario_id) {
    $senha_atual = $_POST['senha_atual'];
    $nova_senha = $_POST['nova_senha'];
    $confirmar_senha = $_POST['confirmar_senha'];
    
    // Verificar senha atual
    if (!password_verify($senha_atual, $usuario['senha'])) {
        $_SESSION['mensagem_erro'] = "Senha atual incorreta!";
        header("Location: perfil.php");
        exit();
    }
    
    if ($nova_senha !== $confirmar_senha) {
        $_SESSION['mensagem_erro'] = "As novas senhas não coincidem!";
        header("Location: perfil.php");
        exit();
    }
    
    $senha_hash = password_hash($nova_senha, PASSWORD_DEFAULT);
    
    $query = "UPDATE usuarios SET senha = ? WHERE id = ?";
    $stmt = $mysqli->prepare($query);
    $stmt->bind_param("si", $senha_hash, $usuario_id);
    
    if ($stmt->execute()) {
        // Registrar atividade
        registrarAtividade($mysqli, $usuario_id, "alterou a senha");
        
        $_SESSION['mensagem_sucesso'] = "Senha alterada com sucesso!";
    } else {
        $_SESSION['mensagem_erro'] = "Erro ao alterar senha: " . $mysqli->error;
    }
    
    header("Location: perfil.php");
    exit();
}

function uploadFotoPerfil($file, $usuario_id, $foto_antiga) {
    $upload_dir = 'uploads/perfil/';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }
    
    $extensao = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $extensoes_permitidas = ['jpg', 'jpeg', 'png', 'gif'];
    
    if (!in_array($extensao, $extensoes_permitidas)) {
        $_SESSION['mensagem_erro'] = "Formato de arquivo não permitido!";
        return $foto_antiga;
    }
    
    if ($file['size'] > 5 * 1024 * 1024) { // 5MB
        $_SESSION['mensagem_erro'] = "Arquivo muito grande! Máximo 5MB.";
        return $foto_antiga;
    }
    
    $nome_arquivo = 'perfil_' . $usuario_id . '_' . time() . '.' . $extensao;
    $caminho_completo = $upload_dir . $nome_arquivo;
    
    if (move_uploaded_file($file['tmp_name'], $caminho_completo)) {
        // Remover foto antiga se existir
        if ($foto_antiga && file_exists($foto_antiga)) {
            unlink($foto_antiga);
        }
        return $caminho_completo;
    }
    
    return $foto_antiga;
}

function registrarAtividade($mysqli, $usuario_id, $acao) {
    $query = "INSERT INTO atividades (usuario_id, acao) VALUES (?, ?)";
    $stmt = $mysqli->prepare($query);
    $stmt->bind_param("is", $usuario_id, $acao);
    $stmt->execute();
}
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Meu Perfil - <?= htmlspecialchars($_SESSION['configuracoes']['nome_mercearia'] ?? 'Sistema') ?></title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/perfil.css">
    <link rel="stylesheet" href="css/perfil1.css">
    <link rel="stylesheet" href="css/index.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        :root {
            --primary-color: #1a73e8;
            --secondary-color: #34a853;
            --warning-color: #f9ab00;
            --danger-color: #ea4335;
            --dark-color: #202124;
            --light-color: #f8f9fa;
            --gray-color: #5f6368;
        }

        .profile-container {
            max-width: 1200px;
            margin: 20px auto;
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 25px rgba(0,0,0,0.1);
            overflow: hidden;
        }

        .profile-header {
            background: linear-gradient(135deg, var(--primary-color), #0d62d9);
            color: white;
            padding: 30px;
            text-align: center;
        }

        .profile-content {
            display: grid;
            grid-template-columns: 300px 1fr;
            gap: 0;
        }

        .profile-sidebar {
            background: #f8f9fa;
            padding: 30px;
            border-right: 1px solid #e1e5e9;
        }

        .profile-main {
            padding: 30px;
        }

        .profile-picture {
            text-align: center;
            margin-bottom: 20px;
        }

        .profile-picture img {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            object-fit: cover;
            border: 5px solid white;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .default-avatar {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            background: var(--primary-color);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 48px;
            margin: 0 auto;
            border: 5px solid white;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .stats-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            margin: 25px 0;
        }

        .stat-card {
            background: white;
            padding: 15px;
            border-radius: 10px;
            text-align: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            border-left: 4px solid var(--primary-color);
        }

        .stat-value {
            font-size: 24px;
            font-weight: 700;
            color: var(--primary-color);
            margin-bottom: 5px;
        }

        .stat-label {
            font-size: 12px;
            color: var(--gray-color);
        }

        .tab-navigation {
            display: flex;
            background: #f8f9fa;
            border-bottom: 1px solid #e1e5e9;
            padding: 0 30px;
        }

        .tab-button {
            padding: 15px 25px;
            border: none;
            background: none;
            cursor: pointer;
            font-weight: 500;
            color: var(--gray-color);
            border-bottom: 3px solid transparent;
            transition: all 0.3s ease;
        }

        .tab-button.active {
            color: var(--primary-color);
            border-bottom-color: var(--primary-color);
        }

        .tab-content {
            display: none;
        }

        .tab-content.active {
            display: block;
        }

        .form-section {
            background: white;
            padding: 25px;
            border-radius: 10px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            border: 1px solid #e1e5e9;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 20px;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: var(--dark-color);
        }

        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e1e5e9;
            border-radius: 8px;
            font-size: 14px;
            transition: border-color 0.3s ease;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary-color);
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 12px 25px;
            border: none;
            border-radius: 8px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
        }

        .btn-primary {
            background: var(--primary-color);
            color: white;
        }

        .btn-primary:hover {
            background: #0d62d9;
            transform: translateY(-2px);
        }

        .activities-list {
            max-height: 400px;
            overflow-y: auto;
        }

        .activity-item {
            display: flex;
            align-items: center;
            padding: 15px;
            border-bottom: 1px solid #e1e5e9;
            transition: background 0.3s ease;
        }

        .activity-item:hover {
            background: #f8f9fa;
        }

        .activity-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: var(--primary-color);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            margin-right: 15px;
        }

        .notifications-panel {
            position: fixed;
            top: 80px;
            right: 20px;
            width: 350px;
            background: white;
            border-radius: 10px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            z-index: 1000;
            display: none;
        }

        .notification-item {
            padding: 15px;
            border-bottom: 1px solid #e1e5e9;
            cursor: pointer;
        }

        .notification-item:hover {
            background: #f8f9fa;
        }

        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin: 25px 0;
        }

        .quick-action-card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            border: 1px solid #e1e5e9;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .quick-action-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            border-color: var(--primary-color);
        }

        .quick-action-icon {
            font-size: 32px;
            color: var(--primary-color);
            margin-bottom: 10px;
        }

        @media (max-width: 768px) {
            .profile-content {
                grid-template-columns: 1fr;
            }
            
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .tab-navigation {
                flex-direction: column;
            }
            
            .quick-actions {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <?php include 'includes/header_admin1.php'; ?>

    <div class="container">
        <div class="profile-container">
            <div class="profile-header">
                <h1><i class="fas fa-user-cog"></i> Painel do Administrador</h1>
                <p>Gerencie seu perfil e atividades no sistema</p>
            </div>
            
            <?php if (isset($_SESSION['mensagem_erro'])): ?>
                <div class="alert alert-danger">
                    <?= htmlspecialchars($_SESSION['mensagem_erro']); unset($_SESSION['mensagem_erro']); ?>
                </div>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['mensagem_sucesso'])): ?>
                <div class="alert alert-success">
                    <?= htmlspecialchars($_SESSION['mensagem_sucesso']); unset($_SESSION['mensagem_sucesso']); ?>
                </div>
            <?php endif; ?>

            <div class="tab-navigation">
                <button class="tab-button active" onclick="openTab('overview')">
                    <i class="fas fa-chart-line"></i> Visão Geral
                </button>
                <button class="tab-button" onclick="openTab('profile')">
                    <i class="fas fa-user-edit"></i> Perfil
                </button>
                <button class="tab-button" onclick="openTab('security')">
                    <i class="fas fa-shield-alt"></i> Segurança
                </button>
                <button class="tab-button" onclick="openTab('preferences')">
                    <i class="fas fa-cog"></i> Preferências
                </button>
                <button class="tab-button" onclick="openTab('activities')">
                    <i class="fas fa-history"></i> Atividades
                </button>
            </div>
            
            <div class="profile-content">
                <div class="profile-sidebar">
                    <div class="profile-picture">
                        <?php if (!empty($usuario['foto_perfil'])): ?>
                            <img src="<?= htmlspecialchars($usuario['foto_perfil']) ?>" alt="Foto de Perfil" id="profileImage">
                        <?php else: ?>
                            <div class="default-avatar">
                                <i class="fas fa-user"></i>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="profile-info">
                        <h3><?= htmlspecialchars($usuario['nome']) ?></h3>
                        <p><i class="fas fa-envelope"></i> <?= htmlspecialchars($usuario['email']) ?></p>
                        <p><i class="fas fa-user-tag"></i> <?= htmlspecialchars(ucfirst($usuario['nivel_acesso'])) ?></p>
                        <p><i class="fas fa-calendar-alt"></i> Membro desde: <?= date('d/m/Y', strtotime($usuario['data_cadastro'])) ?></p>
                        
                        <?php if (!empty($usuario['biografia'])): ?>
                            <div class="biografia">
                                <h4>Biografia</h4>
                                <p><?= htmlspecialchars($usuario['biografia']) ?></p>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="stats-grid">
                        <div class="stat-card">
                            <div class="stat-value"><?= $estatisticas['total_vendas'] ?? 0 ?></div>
                            <div class="stat-label">Vendas Hoje</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-value">MZN <?= number_format($estatisticas['valor_total_vendas'] ?? 0, 2, ',', '.') ?></div>
                            <div class="stat-label">Valor Vendido</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-value"><?= $estatisticas['produtos_cadastrados'] ?? 0 ?></div>
                            <div class="stat-label">Produtos</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-value"><?= $estatisticas['clientes_cadastrados'] ?? 0 ?></div>
                            <div class="stat-label">Clientes</div>
                        </div>
                    </div>

                    <div class="quick-actions">
                        <div class="quick-action-card" onclick="window.location.href='dashboard.php'">
                            <div class="quick-action-icon">
                                <i class="fas fa-tachometer-alt"></i>
                            </div>
                            <h4>Dashboard</h4>
                            <p>Painel Principal</p>
                        </div>
                        <div class="quick-action-card" onclick="window.location.href='relatorio_vendas.php'">
                            <div class="quick-action-icon">
                                <i class="fas fa-chart-bar"></i>
                            </div>
                            <h4>Relatórios</h4>
                            <p>Ver Estatísticas</p>
                        </div>
                        <div class="quick-action-card" onclick="window.location.href='configuracoes.php'">
                            <div class="quick-action-icon">
                                <i class="fas fa-cogs"></i>
                            </div>
                            <h4>Configurações</h4>
                            <p>Sistema</p>
                        </div>
                    </div>
                </div>
                
                <div class="profile-main">
                    <!-- Tab: Visão Geral -->
                    <div id="overview" class="tab-content active">
                        <div class="form-section">
                            <h3><i class="fas fa-chart-pie"></i> Resumo do Dia</h3>
                            <div class="stats-grid">
                                <div class="stat-card" style="border-left-color: var(--secondary-color);">
                                    <div class="stat-value" style="color: var(--secondary-color);">
                                        <?= $estatisticas['total_vendas'] ?? 0 ?>
                                    </div>
                                    <div class="stat-label">Vendas Realizadas</div>
                                </div>
                                <div class="stat-card" style="border-left-color: var(--primary-color);">
                                    <div class="stat-value">
                                        MZN <?= number_format($estatisticas['valor_total_vendas'] ?? 0, 2, ',', '.') ?>
                                    </div>
                                    <div class="stat-label">Faturamento</div>
                                </div>
                            </div>
                        </div>

                        <div class="form-section">
                            <h3><i class="fas fa-bell"></i> Notificações Recentes</h3>
                            <?php if ($notificacoes->num_rows > 0): ?>
                                <div class="activities-list">
                                    <?php while ($notificacao = $notificacoes->fetch_assoc()): ?>
                                        <div class="activity-item">
                                            <div class="activity-icon" style="background: var(--warning-color);">
                                                <i class="fas fa-bell"></i>
                                            </div>
                                            <div class="activity-content">
                                                <p><?= htmlspecialchars($notificacao['mensagem']) ?></p>
                                                <small><?= date('d/m/Y H:i', strtotime($notificacao['data_criacao'])) ?></small>
                                            </div>
                                        </div>
                                    <?php endwhile; ?>
                                </div>
                            <?php else: ?>
                                <p class="no-activities">Nenhuma notificação não lida.</p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Tab: Perfil -->
                    <div id="profile" class="tab-content">
                        <form method="POST" enctype="multipart/form-data" class="profile-form">
                            <input type="hidden" name="action" value="update_profile">
                            
                            <div class="form-section">
                                <h3><i class="fas fa-camera"></i> Foto de Perfil</h3>
                                <div class="form-group">
                                    <input type="file" name="foto_perfil" id="foto_perfil" accept="image/*" class="form-control">
                                    <small>Formatos: JPG, PNG, GIF (Máx. 5MB)</small>
                                </div>
                            </div>
                            
                            <div class="form-section">
                                <h3><i class="fas fa-user-edit"></i> Informações Pessoais</h3>
                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="nome">Nome Completo*</label>
                                        <input type="text" name="nome" id="nome" value="<?= htmlspecialchars($usuario['nome']) ?>" required class="form-control">
                                    </div>
                                    <div class="form-group">
                                        <label for="apelido">Apelido</label>
                                        <input type="text" name="apelido" id="apelido" value="<?= htmlspecialchars($usuario['apelido'] ?? '') ?>" class="form-control">
                                    </div>
                                </div>
                                
                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="email">Email*</label>
                                        <input type="email" name="email" id="email" value="<?= htmlspecialchars($usuario['email']) ?>" required class="form-control">
                                    </div>
                                    <div class="form-group">
                                        <label for="username">Username</label>
                                        <input type="text" name="username" id="username" value="<?= htmlspecialchars($usuario['username'] ?? '') ?>" class="form-control">
                                    </div>
                                </div>
                                
                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="data_nascimento">Data de Nascimento</label>
                                        <input type="date" name="data_nascimento" id="data_nascimento" value="<?= htmlspecialchars($usuario['data_nascimento'] ?? '') ?>" class="form-control">
                                    </div>
                                    <div class="form-group">
                                        <label for="sexo">Sexo</label>
                                        <select name="sexo" id="sexo" class="form-control">
                                            <option value="">Selecione</option>
                                            <option value="masculino" <?= ($usuario['sexo'] ?? '') === 'masculino' ? 'selected' : '' ?>>Masculino</option>
                                            <option value="feminino" <?= ($usuario['sexo'] ?? '') === 'feminino' ? 'selected' : '' ?>>Feminino</option>
                                            <option value="outro" <?= ($usuario['sexo'] ?? '') === 'outro' ? 'selected' : '' ?>>Outro</option>
                                        </select>
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label for="telefone">Telefone</label>
                                    <input type="text" name="telefone" id="telefone" value="<?= htmlspecialchars($usuario['telefone'] ?? '') ?>" class="form-control">
                                </div>

                                <div class="form-group">
                                    <label for="biografia">Biografia</label>
                                    <textarea name="biografia" id="biografia" rows="4" class="form-control" placeholder="Conte um pouco sobre você..."><?= htmlspecialchars($usuario['biografia'] ?? '') ?></textarea>
                                </div>
                            </div>
                            
                            <div class="form-section">
                                <h3><i class="fas fa-map-marker-alt"></i> Localização</h3>
                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="pais">País</label>
                                        <input type="text" name="pais" id="pais" value="<?= htmlspecialchars($usuario['pais'] ?? '') ?>" class="form-control">
                                    </div>
                                    <div class="form-group">
                                        <label for="provincia">Província</label>
                                        <input type="text" name="provincia" id="provincia" value="<?= htmlspecialchars($usuario['provincia'] ?? '') ?>" class="form-control">
                                    </div>
                                </div>
                                
                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="distrito">Distrito</label>
                                        <input type="text" name="distrito" id="distrito" value="<?= htmlspecialchars($usuario['distrito'] ?? '') ?>" class="form-control">
                                    </div>
                                    <div class="form-group">
                                        <label for="bairro">Bairro</label>
                                        <input type="text" name="bairro" id="bairro" value="<?= htmlspecialchars($usuario['bairro'] ?? '') ?>" class="form-control">
                                    </div>
                                </div>
                            </div>
                            
                            <div class="form-actions">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save"></i> Salvar Alterações
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- Tab: Segurança -->
                    <div id="security" class="tab-content">
                        <form method="POST" class="profile-form">
                            <input type="hidden" name="action" value="update_security">
                            
                            <div class="form-section">
                                <h3><i class="fas fa-lock"></i> Alterar Senha</h3>
                                
                                <div class="form-group">
                                    <label for="senha_atual">Senha Atual*</label>
                                    <input type="password" name="senha_atual" id="senha_atual" required class="form-control">
                                </div>
                                
                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="nova_senha">Nova Senha*</label>
                                        <input type="password" name="nova_senha" id="nova_senha" minlength="6" required class="form-control">
                                    </div>
                                    
                                    <div class="form-group">
                                        <label for="confirmar_senha">Confirmar Nova Senha*</label>
                                        <input type="password" name="confirmar_senha" id="confirmar_senha" minlength="6" required class="form-control">
                                    </div>
                                </div>
                            </div>
                            
                            <div class="form-actions">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-key"></i> Alterar Senha
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- Tab: Preferências -->
                    <div id="preferences" class="tab-content">
                        <form method="POST" class="profile-form">
                            <input type="hidden" name="action" value="update_preferences">
                            
                            <div class="form-section">
                                <h3><i class="fas fa-palette"></i> Aparência</h3>
                                
                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="tema">Tema</label>
                                        <select name="tema" id="tema" class="form-control">
                                            <option value="claro" <?= ($usuario['tema'] ?? 'claro') === 'claro' ? 'selected' : '' ?>>Claro</option>
                                            <option value="escuro" <?= ($usuario['tema'] ?? '') === 'escuro' ? 'selected' : '' ?>>Escuro</option>
                                            <option value="auto" <?= ($usuario['tema'] ?? '') === 'auto' ? 'selected' : '' ?>>Automático</option>
                                        </select>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label for="idioma">Idioma</label>
                                        <select name="idioma" id="idioma" class="form-control">
                                            <option value="pt" <?= ($usuario['idioma'] ?? 'pt') === 'pt' ? 'selected' : '' ?>>Português</option>
                                            <option value="en" <?= ($usuario['idioma'] ?? '') === 'en' ? 'selected' : '' ?>>English</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="form-section">
                                <h3><i class="fas fa-bell"></i> Notificações</h3>
                                
                                <div class="form-group">
                                    <div class="checkbox-group">
                                        <input type="checkbox" name="notificacoes_email" id="notificacoes_email" <?= ($usuario['notificacoes_email'] ?? 1) ? 'checked' : '' ?>>
                                        <label for="notificacoes_email">Receber notificações por email</label>
                                    </div>
                                </div>
                                
                                <div class="form-group">
                                    <div class="checkbox-group">
                                        <input type="checkbox" name="notificacoes_sistema" id="notificacoes_sistema" <?= ($usuario['notificacoes_sistema'] ?? 1) ? 'checked' : '' ?>>
                                        <label for="notificacoes_sistema">Notificações do sistema</label>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="form-section">
                                <h3><i class="fas fa-clock"></i> Fuso Horário</h3>
                                
                                <div class="form-group">
                                    <select name="fuso_horario" id="fuso_horario" class="form-control">
                                        <option value="Africa/Maputo" <?= ($usuario['fuso_horario'] ?? 'Africa/Maputo') === 'Africa/Maputo' ? 'selected' : '' ?>>Maputo (UTC+2)</option>
                                        <option value="UTC" <?= ($usuario['fuso_horario'] ?? '') === 'UTC' ? 'selected' : '' ?>>UTC</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="form-actions">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save"></i> Salvar Preferências
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- Tab: Atividades -->
                    <div id="activities" class="tab-content">
                        <div class="form-section">
                            <h3><i class="fas fa-history"></i> Histórico de Atividades</h3>
                            
                            <?php if ($atividades->num_rows > 0): ?>
                                <div class="activities-list">
                                    <?php while ($atividade = $atividades->fetch_assoc()): ?>
                                        <div class="activity-item">
                                            <div class="activity-icon">
                                                <?php 
                                                $icon = 'fa-info-circle';
                                                if (strpos($atividade['acao'], 'login') !== false) $icon = 'fa-sign-in-alt';
                                                elseif (strpos($atividade['acao'], 'logout') !== false) $icon = 'fa-sign-out-alt';
                                                elseif (strpos($atividade['acao'], 'atualizou') !== false) $icon = 'fa-edit';
                                                elseif (strpos($atividade['acao'], 'adicionou') !== false) $icon = 'fa-plus';
                                                elseif (strpos($atividade['acao'], 'removeu') !== false) $icon = 'fa-trash';
                                                ?>
                                                <i class="fas <?= $icon ?>"></i>
                                            </div>
                                            <div class="activity-content">
                                                <p><?= htmlspecialchars($atividade['acao']) ?></p>
                                                <small><?= date('d/m/Y H:i', strtotime($atividade['data_hora'])) ?></small>
                                            </div>
                                        </div>
                                    <?php endwhile; ?>
                                </div>
                            <?php else: ?>
                                <p class="no-activities">Nenhuma atividade registrada ainda.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <?php include 'includes/footer.php'; ?>
    
    <script>
        // Sistema de abas
        function openTab(tabName) {
            // Esconder todas as abas
            const tabContents = document.querySelectorAll('.tab-content');
            tabContents.forEach(tab => tab.classList.remove('active'));
            
            // Remover active de todas as tabs
            const tabButtons = document.querySelectorAll('.tab-button');
            tabButtons.forEach(button => button.classList.remove('active'));
            
            // Mostrar aba selecionada
            document.getElementById(tabName).classList.add('active');
            
            // Ativar tab selecionada
            event.currentTarget.classList.add('active');
        }

        // Preview da foto de perfil
        document.getElementById('foto_perfil')?.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(event) {
                    const profileImage = document.getElementById('profileImage');
                    if (profileImage) {
                        profileImage.src = event.target.result;
                    } else {
                        const defaultAvatar = document.querySelector('.default-avatar');
                        if (defaultAvatar) {
                            defaultAvatar.innerHTML = `<img src="${event.target.result}" alt="Foto de Perfil" id="profileImage">`;
                        }
                    }
                };
                reader.readAsDataURL(file);
            }
        });

        // Validação de senha
        document.querySelectorAll('form').forEach(form => {
            form.addEventListener('submit', function(e) {
                if (this.querySelector('#nova_senha') && this.querySelector('#confirmar_senha')) {
                    const senha = document.getElementById('nova_senha').value;
                    const confirmarSenha = document.getElementById('confirmar_senha').value;
                    
                    if (senha && senha !== confirmarSenha) {
                        alert('As senhas não coincidem!');
                        e.preventDefault();
                    }
                }
            });
        });

        // Atualização em tempo real do preview do tema
        document.getElementById('tema')?.addEventListener('change', function(e) {
            // Aqui você pode adicionar uma prévia do tema
            console.log('Tema selecionado:', e.target.value);
        });

        // Carregar aba salva
        const savedTab = localStorage.getItem('selectedTab') || 'overview';
        openTab(savedTab);

        // Salvar aba selecionada
        document.querySelectorAll('.tab-button').forEach(button => {
            button.addEventListener('click', function() {
                const tabName = this.getAttribute('onclick').match(/'([^']+)'/)[1];
                localStorage.setItem('selectedTab', tabName);
            });
        });

        // Animações suaves
        document.addEventListener('DOMContentLoaded', function() {
            const elements = document.querySelectorAll('.profile-container, .form-section');
            elements.forEach((element, index) => {
                element.style.opacity = '0';
                element.style.transform = 'translateY(20px)';
                
                setTimeout(() => {
                    element.style.transition = 'all 0.5s ease';
                    element.style.opacity = '1';
                    element.style.transform = 'translateY(0)';
                }, index * 100);
            });
        });
    </script>
</body>
</html>