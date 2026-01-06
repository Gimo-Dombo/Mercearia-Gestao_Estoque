<?php
session_start();
include '../../Conexao-e-Acesso-Seguranca/conexao.php';

if (!isset($_SESSION['usuario_id'])) {
    header("Location: ./../../../login.html");
    exit;
}

$uid = (int)$_SESSION['usuario_id'];
$sql = "SELECT id, nome, email, cargo, foto_perfil, ultimo_login FROM usuarios WHERE id = ?";
$stmt = $mysqli->prepare($sql);
$stmt->bind_param("i", $uid);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user) {
    session_destroy();
    header("Location: ./../../../login.html?error=invalid_user");
    exit;
}

// Proteção CSRF
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Atualiza último acesso
$mysqli->query("UPDATE usuarios SET ultimo_login = NOW() WHERE id = $uid");

// CRUD do Cardápio
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verifica CSRF
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $_SESSION['mensagem'] = ['tipo' => 'erro', 'texto' => 'Token de segurança inválido!'];
        header("Location: gerenciar.php");
        exit;
    }

    // Adicionar Produto
    if (isset($_POST['adicionar'])) {
        $requiredFields = ['nome_produto', 'descricao', 'categoria', 'preco', 'categoria_id'];
        foreach ($requiredFields as $field) {
            if (empty($_POST[$field])) {
                $_SESSION['mensagem'] = ['tipo' => 'erro', 'texto' => "O campo $field é obrigatório!"];
                header("Location: gerenciar.php");
                exit;
            }
        }

        // Preparar dados
        $nome = $mysqli->real_escape_string($_POST['nome_produto']);
        $descricao = $mysqli->real_escape_string($_POST['descricao']);
        $categoria = $mysqli->real_escape_string($_POST['categoria']);
        $preco = (float)$_POST['preco'];
        $custo = (float)($_POST['custo'] ?? 0);
        $estoque = (int)($_POST['estoque'] ?? 0);
        $categoria_id = (int)$_POST['categoria_id'];

        // Verifica se categoria existe
        $stmt = $mysqli->prepare("SELECT id FROM categorias WHERE id = ?");
        $stmt->bind_param("i", $categoria_id);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($res->num_rows === 0) {
            $_SESSION['mensagem'] = ['tipo' => 'erro', 'texto' => 'Categoria selecionada não existe!'];
            header("Location: gerenciar.php");
            exit;
        }

        // Inserir produto
        $sql = "INSERT INTO produtos (
                    nome_produto, descricao, categoria, preco, custo, quantidade_estoque, 
                    categoria_id, data_cadastro, ativo, disponivel, controlar_estoque, 
                    created_at, updated_at
                ) VALUES (
                    ?, ?, ?, ?, ?, ?, ?, NOW(), 1, 1, 1, NOW(), NOW()
                )";

        $stmt = $mysqli->prepare($sql);
        $stmt->bind_param("sssddii", $nome, $descricao, $categoria, $preco, $custo, $estoque, $categoria_id);

        if ($stmt->execute()) {
            $_SESSION['mensagem'] = ['tipo' => 'sucesso', 'texto' => 'Produto adicionado com sucesso!'];
        } else {
            $_SESSION['mensagem'] = ['tipo' => 'erro', 'texto' => 'Erro ao adicionar produto: ' . $stmt->error];
        }
        $stmt->close();
    }

    // Editar Produto
    if (isset($_POST['editar'])) {
        $id = (int)$_POST['id'];
        $nome = $mysqli->real_escape_string($_POST['nome_produto']);
        $descricao = $mysqli->real_escape_string($_POST['descricao']);
        $categoria = $mysqli->real_escape_string($_POST['categoria']);
        $preco = (float)$_POST['preco'];
        $custo = (float)($_POST['custo'] ?? 0);
        $estoque = (int)($_POST['estoque'] ?? 0);

        $sql = "UPDATE produtos SET 
                nome_produto=?, descricao=?, categoria=?, preco=?, custo=?, quantidade_estoque=?, updated_at=NOW()
                WHERE id_produto=?";

        $stmt = $mysqli->prepare($sql);
        $stmt->bind_param("sssddii", $nome, $descricao, $categoria, $preco, $custo, $estoque, $id);

        if ($stmt->execute()) {
            $_SESSION['mensagem'] = ['tipo' => 'sucesso', 'texto' => 'Produto atualizado com sucesso!'];
        } else {
            $_SESSION['mensagem'] = ['tipo' => 'erro', 'texto' => 'Erro ao atualizar produto: ' . $stmt->error];
        }
        $stmt->close();
    }

    // Excluir Produto
    if (isset($_POST['excluir'])) {
        $id = (int)$_POST['id'];
        $stmt = $mysqli->prepare("DELETE FROM produtos WHERE id_produto = ?");
        $stmt->bind_param("i", $id);

        if ($stmt->execute()) {
            $_SESSION['mensagem'] = ['tipo' => 'sucesso', 'texto' => 'Produto excluído com sucesso!'];
        } else {
            $_SESSION['mensagem'] = ['tipo' => 'erro', 'texto' => 'Erro ao excluir produto: ' . $stmt->error];
        }
        $stmt->close();
    }

    header("Location: gerenciar.php");
    exit;
}

// Listar produtos
$produtos = $mysqli->query("SELECT * FROM produtos ORDER BY categoria, nome_produto");

// Listar categorias para o formulário
$categorias = $mysqli->query("SELECT id, nome FROM categorias ORDER BY nome");
?>


<!-- O resto do HTML permanece o mesmo, apenas atualize os nomes dos campos conforme a tabela produtos -->
<!DOCTYPE html>
<html lang="pt-BR" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Gerenciamento de Cardápio">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <meta name="csrf-token" content="<?= $_SESSION['csrf_token'] ?>">

    <title>Gerenciar Cardápio | <?= htmlspecialchars($configs['nome_empresa'] ?? 'Sistema') ?></title>

    <!-- Fontes Google -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- CSS Principal do Admin -->
    <link rel="stylesheet" href="../../css/admin5bb.css?v=<?= $configs['versao_sistema'] ?? '1.0.0' ?>">
    <link rel="stylesheet" href="../../../CSS/admin5bb.css">

    <!-- Adaptação para admin1.css -->
    <style>
        body, html {
            font-family: 'Poppins', Arial, sans-serif;
            background: var(--admin-bg, #f6f7fb);
            margin: 0;
            padding: 0;
        }
        .admin-container {
            display: flex;
            min-height: 100vh;
        }
        .admin-sidebar {
            background: var(--sidebar-bg, #232946);
            color: #fff;
            width: 260px;
            min-width: 220px;
            transition: width 0.2s;
        }
        .admin-main {
            flex: 1;
            background: #fff;
            padding: 2rem 2.5rem;
        }
        .admin-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: #fff;
            padding: 1.2rem 0 1.2rem 0;
            border-bottom: 1px solid #e5e7eb;
        }
        .cardapio-table table {
            width: 100%;
            border-collapse: collapse;
            background: #fff;
            border-radius: 8px;
            overflow: hidden;
        }
        .cardapio-table th, .cardapio-table td {
            padding: 0.85rem 1rem;
            text-align: left;
            border-bottom: 1px solid #e5e7eb;
        }
        .cardapio-table th {
            background: #f3f4f6;
            font-weight: 600;
        }
        .btn-primary, .btn-secondary {
            font-family: inherit;
            border: none;
            border-radius: 4px;
            padding: 0.6em 1.2em;
            font-size: 1em;
            cursor: pointer;
            transition: background 0.2s;
        }
        .btn-primary {
            background: #232946;
            color: #fff;
        }
        .btn-primary:hover {
            background: #1a1f3c;
        }
        .btn-secondary {
            background: #e5e7eb;
            color: #232946;
        }
        .btn-secondary:hover {
            background: #d1d5db;
        }
        .btn-editar, .btn-excluir {
            background: none;
            border: none;
            cursor: pointer;
            color: #232946;
            font-size: 1.1em;
            margin-right: 0.5em;
        }
        .btn-excluir {
            color: #e63946;
        }
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0; top: 0; right: 0; bottom: 0;
            background: rgba(44, 44, 84, 0.18);
            align-items: center;
            justify-content: center;
        }
        .modal-content {
            background: #fff;
            border-radius: 8px;
            padding: 2rem 2.5rem;
            max-width: 420px;
            margin: auto;
            position: relative;
            box-shadow: 0 8px 32px rgba(44,44,84,0.12);
        }
        .close-modal {
            position: absolute;
            right: 1.2rem;
            top: 1.2rem;
            font-size: 1.3em;
            color: #232946;
            cursor: pointer;
        }
        .form-group label {
            font-weight: 500;
            margin-bottom: 0.3em;
            display: block;
        }
        .form-group input, .form-group textarea {
            width: 100%;
            padding: 0.5em 0.8em;
            border: 1px solid #e5e7eb;
            border-radius: 4px;
            font-size: 1em;
            margin-bottom: 1em;
            background: #f9fafb;
        }
        .form-row {
            display: flex;
            gap: 1.2em;
        }
        .form-row .form-group {
            flex: 1;
        }
        .form-actions {
            display: flex;
            justify-content: flex-end;
            gap: 1em;
            margin-top: 1.2em;
        }
        .alert {
            padding: 1em 1.5em;
            border-radius: 4px;
            margin-bottom: 1.5em;
            font-size: 1em;
        }
        .alert-sucesso, .alert-success {
            background: #d1fae5;
            color: #065f46;
        }
        .alert-erro, .alert-error {
            background: #fee2e2;
            color: #991b1b;
        }
        .alert-dismissible .close-alert {
            background: none;
            border: none;
            float: right;
            font-size: 1.1em;
            color: inherit;
            cursor: pointer;
        }
        @media (max-width: 900px) {
            .admin-main {
                padding: 1rem 0.5rem;
            }
            .modal-content {
                padding: 1.2rem 0.8rem;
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
                            <span class="badge badge-primary"><?= $estatisticas['alertas'] > 0 ? $estatisticas['alertas'] : '' ?></span>
                        </a>
                    </li>
                    
                    <li class="menu-section">Gerenciamento</li>
                    
                    <li class="active">
                        <a href="/php/dashboards/cardapio/gerenciar.php">
                            <i class="fas fa-utensils"></i>
                            <span class="menu-text">Cardápio</span>
                        </a>
                    </li>
                    
                    <li class="">
                        <a href="/php/dashboards/pedidos/lista.php">
                            <i class="fas fa-receipt"></i>
                            <span class="menu-text">Pedidos</span>
                            <span class="badge badge-warning"><?= $estatisticas['pedidos_hoje'] > 0 ? $estatisticas['pedidos_hoje'] : '' ?></span>
                        </a>
                    </li>
                    
                    <li class="">
                        <a href="/php/dashboards/clientes/">
                            <i class="fas fa-users"></i>
                            <span class="menu-text">Clientes</span>
                            <span class="badge badge-success"><?= $estatisticas['novos_clientes'] > 0 ? $estatisticas['novos_clientes'] : '' ?></span>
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
                <div class="status-item <?= $estatisticas['alertas'] > 0 ? 'warning' : 'success' ?>">
                    <i class="fas fa-<?= $estatisticas['alertas'] > 0 ? 'exclamation-triangle' : 'check-circle' ?>"></i>
                    <span><?= $estatisticas['alertas'] > 0 ? $estatisticas['alertas'].' alertas' : 'Tudo ok' ?></span>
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
                    <h1>Gerenciar Cardápio</h1>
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
                                <a href="../../api/notificacoes.php" class="mark-all-read">Marcar todas como lidas</a>
                            </div>
                            <div class="notifications-list" id="notifications-list">
                                <div class="loading-notifications">
                                    <i class="fas fa-spinner fa-spin"></i>
                                </div>
                            </div>
                            <div class="dropdown-footer">
                                <a href="./../comunicacao/">Ver todas</a>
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
                            <a href="./../perfil/">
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

            <div class="cardapio-grid">
                <section class="cardapio-section">
                    <div class="section-header">
                        <h2><i class="fas fa-utensils"></i> Itens do Cardápio</h2>
                        <button class="btn-primary" id="abrir-modal">
                            <i class="fas fa-plus"></i> Adicionar Item
                        </button>
                    </div>
                    
                    <div class="cardapio-table">
                        <table>
                            <thead>
                                <tr>
                                    <th>Nome</th>
                                    <th>Descrição</th>
                                    <th>Categoria</th>
                                    <th>Preço</th>
                                    <th>Estoque</th>
                                    <th>Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($produto = $produtos->fetch_assoc()): ?>
                                <tr>
                                    <td><?= htmlspecialchars($produto['nome_produto'] ?? '') ?></td>
                                    <td><?= htmlspecialchars($produto['descricao']?? '' ) ?></td>
                                    <td><?= htmlspecialchars($produto['categoria'] ?? '') ?></td>
                                    <td>MZN <?= number_format($produto['preco'] ?? 0, 2, ',', '.') ?></td>
                                    <td><?= $produto['quantidade_estoque'] ?? '' ?></td>
                                    <td>
                                        <button class="btn-editar" data-id="<?= $produto['id_produto'] ?>">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button class="btn-excluir" data-id="<?= $produto['id_produto'] ?>">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>
        </main>
    </div>

    <!-- Modal Adicionar/Editar -->
    <div class="modal" id="modal-produto">
        <div class="modal-content">
            <span class="close-modal">&times;</span>
            <h2 id="modal-titulo">Adicionar Novo Item</h2>
            
            <form method="POST" id="form-produto">
                <input type="hidden" name="id" id="produto-id">
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                
                <div class="form-group">
                    <label for="nome">Nome do Item</label>
                    <input type="text" id="nome" name="nome_produto" required>
                </div>
                
                <div class="form-group">
                    <label for="descricao">Descrição</label>
                    <textarea id="descricao" name="descricao" rows="3"></textarea>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                   <label>Categoria (ID):</label>
    <select name="categoria_id" required>
        <option value="">Selecione uma categoria</option>
        <?php while ($cat = $categorias->fetch_assoc()): ?>
            <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['nome']) ?></option>
        <?php endwhile; ?>
    </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="preco">Preço (MZN)</label>
                        <input type="number" id="preco" name="preco" step="0.01" min="0" required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="custo">Custo (MZN)</label>
                        <input type="number" id="custo" name="custo" step="0.01" min="0">
                    </div>
                    
                    <div class="form-group">
                        <label for="estoque">Estoque</label>
                        <input type="number" id="estoque" name="estoque" min="0">
                    </div>
                </div>
                
                <div class="form-actions">
                    <button type="button" class="btn-secondary" id="cancelar">Cancelar</button>
                    <button type="submit" class="btn-primary" name="adicionar" id="btn-submit">Adicionar Item</button>
                </div>
            </form>
        </div>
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
        });

        // Lógica para o modal e CRUD
        const modal = document.getElementById('modal-produto');
        const btnAbrir = document.getElementById('abrir-modal');
        const btnFechar = document.querySelector('.close-modal');
        const btnCancelar = document.getElementById('cancelar');
        const form = document.getElementById('form-produto');
        const btnSubmit = document.getElementById('btn-submit');
        const modalTitulo = document.getElementById('modal-titulo');
        
        // Abrir modal para adicionar
        btnAbrir.addEventListener('click', () => {
            form.reset();
            form.querySelector('input[name="id"]').value = '';
            btnSubmit.name = 'adicionar';
            btnSubmit.textContent = 'Adicionar Item';
            modalTitulo.textContent = 'Adicionar Novo Item';
            modal.style.display = 'block';
        });
        
        // Fechar modal
        function fecharModal() {
            modal.style.display = 'none';
        }
        
        btnFechar.addEventListener('click', fecharModal);
        btnCancelar.addEventListener('click', fecharModal);
        
        // Abrir modal para editar
        document.querySelectorAll('.btn-editar').forEach(btn => {
            btn.addEventListener('click', () => {
                const id = btn.getAttribute('data-id');
                
                fetch(`produto.php?id=${id}`)
                    .then(response => response.json())
                    .then(produto => {
                        document.getElementById('produto-id').value = produto.id;
                        document.getElementById('nome').value = produto.nome;
                        document.getElementById('descricao').value = produto.descricao;
                        document.getElementById('categoria').value = produto.categoria;
                        document.getElementById('preco').value = produto.preco;
                        document.getElementById('custo').value = produto.custo;
                        document.getElementById('estoque').value = produto.estoque;
                        
                        btnSubmit.name = 'editar';
                        btnSubmit.textContent = 'Salvar Alterações';
                        modalTitulo.textContent = 'Editar Item';
                        modal.style.display = 'block';
                    });
            });
        });
        
        // Excluir produto
        document.querySelectorAll('.btn-excluir').forEach(btn => {
            btn.addEventListener('click', () => {
                if (confirm('Tem certeza que deseja excluir este item?')) {
                    const id = btn.getAttribute('data-id');
                    
                    const formData = new FormData();
                    formData.append('id', id);
                    formData.append('excluir', true);
                    formData.append('csrf_token', '<?= $_SESSION['csrf_token'] ?>');
                    
                    fetch('gerenciar.php', {
                        method: 'POST',
                        body: formData
                    }).then(() => window.location.reload());
                }
            });
        });
    </script>
</body>
</html>