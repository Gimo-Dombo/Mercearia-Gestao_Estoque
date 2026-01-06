<?php
include('database.php');
session_start();

// Verificar se o usuário é administrador e está logado
if (!isset($_SESSION['usuario_id']) || $_SESSION['tipo_usuario'] !== 'admin') {
    header('Location: login.php');
    exit();
}

// Buscar informações do usuário logado
$usuario_id = $_SESSION['usuario_id'];
$sql_usuario = "SELECT * FROM usuarios WHERE id = '$usuario_id'";
$result_usuario = $conn->query($sql_usuario);

if ($result_usuario->num_rows > 0) {
    $dados_usuario = $result_usuario->fetch_assoc();
} else {
    echo "Erro: Usuário não encontrado.";
    exit();
}

// Processar alteração de dados
$mensagem = '';
$tipo_mensagem = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['alterar_dados'])) {
    $nome = $conn->real_escape_string(trim($_POST['nome']));
    $genero = $conn->real_escape_string(trim($_POST['genero']));
    $provincia = $conn->real_escape_string(trim($_POST['provincia']));
    $cidade = $conn->real_escape_string(trim($_POST['cidade']));
    $email = $conn->real_escape_string(trim($_POST['email']));
    $telefone = $conn->real_escape_string(trim($_POST['telefone']));
    $biografia = $conn->real_escape_string(trim($_POST['biografia']));

    // Validações
    if (empty($nome) || empty($email)) {
        $mensagem = "Nome e email são obrigatórios!";
        $tipo_mensagem = "erro";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $mensagem = "Formato de email inválido!";
        $tipo_mensagem = "erro";
    } else {
        $sql_update = "UPDATE usuarios SET nome = '$nome', genero = '$genero', provincia = '$provincia', 
                      cidade = '$cidade', email = '$email', telefone = '$telefone', biografia = '$biografia' 
                      WHERE id = '$usuario_id'";
        
        if ($conn->query($sql_update)) {
            $mensagem = "Dados alterados com sucesso!";
            $tipo_mensagem = "sucesso";
            
            // Atualizar dados na sessão
            $_SESSION['nome'] = $nome;
            $_SESSION['email'] = $email;
            
            // Recarregar dados do usuário
            $result_usuario = $conn->query($sql_usuario);
            $dados_usuario = $result_usuario->fetch_assoc();
        } else {
            $mensagem = "Erro ao alterar dados: " . $conn->error;
            $tipo_mensagem = "erro";
        }
    }
}

// Processar alteração de foto do perfil
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['alterar_foto'])) {
    if (isset($_FILES['foto_perfil']) && $_FILES['foto_perfil']['error'] === UPLOAD_ERR_OK) {
        $foto = $_FILES['foto_perfil'];
        
        // Verificar se é uma imagem
        $check = getimagesize($foto["tmp_name"]);
        if($check === false) {
            $mensagem = "O arquivo não é uma imagem.";
            $tipo_mensagem = "erro";
        } else {
            // Verificar tamanho do arquivo (máximo 5MB)
            if ($foto["size"] > 5000000) {
                $mensagem = "A imagem é muito grande. Máximo permitido: 5MB.";
                $tipo_mensagem = "erro";
            } else {
                $extensao = strtolower(pathinfo($foto['name'], PATHINFO_EXTENSION));
                $extensoes_permitidas = array("jpg", "jpeg", "png", "gif");
                
                if (in_array($extensao, $extensoes_permitidas)) {
                    $nome_arquivo = "perfil_" . $usuario_id . "_" . time() . "." . $extensao;
                    $caminho_pasta = "uploads/perfis/";
                    
                    // Criar pasta se não existir
                    if (!file_exists($caminho_pasta)) {
                        mkdir($caminho_pasta, 0777, true);
                    }
                    
                    $caminho_arquivo = $caminho_pasta . $nome_arquivo;
                    
                    if (move_uploaded_file($foto['tmp_name'], $caminho_arquivo)) {
                        // Excluir foto anterior se existir
                        if (!empty($dados_usuario['foto_perfil']) && file_exists($dados_usuario['foto_perfil'])) {
                            unlink($dados_usuario['foto_perfil']);
                        }
                        
                        $sql_update_foto = "UPDATE usuarios SET foto_perfil = '$caminho_arquivo' WHERE id = '$usuario_id'";
                        if ($conn->query($sql_update_foto)) {
                            $mensagem = "Foto do perfil atualizada com sucesso!";
                            $tipo_mensagem = "sucesso";
                            
                            // Atualizar foto na sessão
                            $_SESSION['foto_perfil'] = $caminho_arquivo;
                            
                            // Recarregar dados do usuário
                            $result_usuario = $conn->query($sql_usuario);
                            $dados_usuario = $result_usuario->fetch_assoc();
                        } else {
                            $mensagem = "Erro ao atualizar foto do perfil: " . $conn->error;
                            $tipo_mensagem = "erro";
                        }
                    } else {
                        $mensagem = "Erro ao fazer upload da foto.";
                        $tipo_mensagem = "erro";
                    }
                } else {
                    $mensagem = "Apenas arquivos JPG, JPEG, PNG e GIF são permitidos.";
                    $tipo_mensagem = "erro";
                }
            }
        }
    } else {
        $mensagem = "Nenhuma foto foi selecionada ou ocorreu um erro no upload.";
        $tipo_mensagem = "erro";
    }
}

// Processar alteração de senha
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['alterar_senha'])) {
    $senha_atual = $conn->real_escape_string(trim($_POST['senha_atual']));
    $nova_senha = $conn->real_escape_string(trim($_POST['nova_senha']));
    $confirmar_senha = $conn->real_escape_string(trim($_POST['confirmar_senha']));
    
    // Verificar se a senha atual está correta
    $sql_senha = "SELECT senha FROM usuarios WHERE id = '$usuario_id'";
    $result_senha = $conn->query($sql_senha);
    $usuario = $result_senha->fetch_assoc();
    
    if (!password_verify($senha_atual, $usuario['senha'])) {
        $mensagem = "Senha atual incorreta!";
        $tipo_mensagem = "erro";
    } elseif ($nova_senha !== $confirmar_senha) {
        $mensagem = "As novas senhas não coincidem!";
        $tipo_mensagem = "erro";
    } elseif (strlen($nova_senha) < 6) {
        $mensagem = "A nova senha deve ter pelo menos 6 caracteres!";
        $tipo_mensagem = "erro";
    } else {
        $senha_hash = password_hash($nova_senha, PASSWORD_DEFAULT);
        $sql_update_senha = "UPDATE usuarios SET senha = '$senha_hash' WHERE id = '$usuario_id'";
        
        if ($conn->query($sql_update_senha)) {
            $mensagem = "Senha alterada com sucesso!";
            $tipo_mensagem = "sucesso";
        } else {
            $mensagem = "Erro ao alterar senha: " . $conn->error;
            $tipo_mensagem = "erro";
        }
    }
}

// Buscar estatísticas do administrador
$sql_estatisticas = "SELECT 
                    (SELECT COUNT(*) FROM usuarios) as total_usuarios,
                    (SELECT COUNT(*) FROM usuarios WHERE tipo_usuario = 'proprietario') as total_proprietarios,
                    (SELECT COUNT(*) FROM usuarios WHERE tipo_usuario = 'cliente') as total_clientes,
                    (SELECT COUNT(*) FROM rotas) as total_rotas,
                    (SELECT COUNT(*) FROM viaturas) as total_viaturas";
                    
$result_estatisticas = $conn->query($sql_estatisticas);
$estatisticas = $result_estatisticas->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Perfil do Administrador - Xhalunga Transportes</title>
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
        }

        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 6px 12px rgba(0, 0, 0, 0.15);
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

        /* Tabs */
        .tabs {
            display: flex;
            margin-bottom: 20px;
            border-bottom: 2px solid var(--light-blue);
        }

        .tab {
            padding: 12px 20px;
            cursor: pointer;
            background: none;
            border: none;
            font-weight: 500;
            color: var(--dark-gray);
            transition: var(--transition);
            border-bottom: 3px solid transparent;
        }

        .tab.active {
            color: var(--primary-blue);
            border-bottom-color: var(--primary-blue);
        }

        .tab-content {
            display: none;
        }

        .tab-content.active {
            display: block;
        }

        /* Formulários */
        .form-container {
            background-color: var(--white);
            border-radius: var(--radius);
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: var(--shadow);
        }

        .form-container h3 {
            color: var(--primary-blue);
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--light-blue);
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: var(--dark-gray);
        }

        .form-group input, .form-group select, .form-group textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid var(--medium-gray);
            border-radius: var(--radius);
            transition: var(--transition);
        }

        .form-group input:focus, .form-group select:focus, .form-group textarea:focus {
            outline: none;
            border-color: var(--primary-blue);
            box-shadow: 0 0 0 3px rgba(26, 75, 140, 0.1);
        }

        /* Perfil Section */
        .perfil-container {
            display: flex;
            flex-direction: column;
            align-items: center;
            margin-bottom: 30px;
        }

        .foto-perfil {
            position: relative;
            margin-bottom: 20px;
        }

        .foto-perfil img {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid var(--white);
            box-shadow: var(--shadow);
        }

        .foto-perfil .edit-overlay {
            position: absolute;
            bottom: 10px;
            right: 10px;
            background-color: var(--primary-blue);
            color: white;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: var(--transition);
        }

        .foto-perfil .edit-overlay:hover {
            background-color: var(--secondary-blue);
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
            
            .form-grid {
                grid-template-columns: 1fr;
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
            
            .tabs {
                flex-direction: column;
            }
            
            .tab {
                width: 100%;
                text-align: center;
            }
            
            .cards-container {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <header class="top-bar">
        <h1><i class="fas fa-user-cog"></i> Xhalunga Transportes</h1>
        <div class="user-info">
            <img src="<?php echo !empty($dados_usuario['foto_perfil']) ? htmlspecialchars($dados_usuario['foto_perfil']) : 'imagens/al-elmes-Ri7fRm0PRCc-unsplash.jpg'; ?>" alt="Foto do Usuário" class="profile-img-small">
            <span>Bem-vindo, <?php echo htmlspecialchars($dados_usuario['nome']); ?></span>
            <a href="admin_dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
            <a href="?logout=true"><i class="fas fa-sign-out-alt"></i> Sair</a>
        </div>
    </header>
    
    <div class="main-container">
        <aside class="sidebar">
            <ul>
                <li><a href="admin_dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                <li><a href="painel_administrativo.php"><i class="fas fa-cogs"></i> Painel Administrativo</a></li>
                <li><a href="admin_usuarios.php"><i class="fas fa-users"></i> Administrar Utilizadores</a></li>
                <li><a href="manage_vehicles.php"><i class="fas fa-bus"></i> Gerir Viaturas</a></li>
                <li><a href="api_rota2.php"><i class="fas fa-route"></i> Administrar Rotas</a></li>
                <li><a href="relatorio_fatura4.php"><i class="fas fa-file-invoice-dollar"></i> Relatório de Faturamento</a></li>
                <li><a href="admin_visualizar.php"><i class="fas fa-eye"></i> Visualizar</a></li>
                <li><a href="listar_notificacoes.php"><i class="fas fa-bell"></i> Notificações</a></li>
                <li><a href="admin_perfil.php" class="active"><i class="fas fa-user"></i> Meu Perfil</a></li>
            </ul>
        </aside>
        
        <main class="content">
            <section class="welcome-section">
                <h2>Perfil do Administrador</h2>
                <h6>Gerencie suas informações pessoais e preferências</h6>
            </section>
            
            <!-- Alertas -->
            <?php if (!empty($mensagem)): ?>
                <div class="alert <?php echo $tipo_mensagem === 'sucesso' ? 'alert-success' : 'alert-error'; ?>">
                    <i class="fas <?php echo $tipo_mensagem === 'sucesso' ? 'fa-check-circle' : 'fa-exclamation-circle'; ?>"></i> 
                    <?php echo $mensagem; ?>
                </div>
            <?php endif; ?>
            
            <!-- Cards de Estatísticas -->
            <div class="cards-container">
                <div class="card">
                    <h3><i class="fas fa-users"></i> Total de Usuários</h3>
                    <div class="stats-number"><?php echo $estatisticas['total_usuarios'] ?? 0; ?></div>
                    <div class="stats-label">Usuários cadastrados</div>
                </div>
                
                <div class="card">
                    <h3><i class="fas fa-user-tie"></i> Proprietários</h3>
                    <div class="stats-number"><?php echo $estatisticas['total_proprietarios'] ?? 0; ?></div>
                    <div class="stats-label">Proprietários cadastrados</div>
                </div>
                
                <div class="card">
                    <h3><i class="fas fa-user-friends"></i> Clientes</h3>
                    <div class="stats-number"><?php echo $estatisticas['total_clientes'] ?? 0; ?></div>
                    <div class="stats-label">Clientes cadastrados</div>
                </div>
                
                <div class="card">
                    <h3><i class="fas fa-route"></i> Rotas</h3>
                    <div class="stats-number"><?php echo $estatisticas['total_rotas'] ?? 0; ?></div>
                    <div class="stats-label">Rotas cadastradas</div>
                </div>
            </div>
            
            <!-- Tabs -->
            <div class="tabs">
                <button class="tab active" onclick="openTab(event, 'informacoes')">Informações Pessoais</button>
                <button class="tab" onclick="openTab(event, 'foto')">Foto do Perfil</button>
                <button class="tab" onclick="openTab(event, 'senha')">Alterar Senha</button>
            </div>
            
            <!-- Tab: Informações Pessoais -->
            <div id="informacoes" class="tab-content active">
                <div class="form-container">
                    <h3><i class="fas fa-user-edit"></i> Editar Informações Pessoais</h3>
                    <form method="POST">
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="nome">Nome Completo *</label>
                                <input type="text" id="nome" name="nome" value="<?php echo htmlspecialchars($dados_usuario['nome']); ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="genero">Gênero</label>
                                <select id="genero" name="genero">
                                    <option value="">Selecione...</option>
                                    <option value="Masculino" <?php echo ($dados_usuario['genero'] ?? '') === 'Masculino' ? 'selected' : ''; ?>>Masculino</option>
                                    <option value="Feminino" <?php echo ($dados_usuario['genero'] ?? '') === 'Feminino' ? 'selected' : ''; ?>>Feminino</option>
                                    <option value="Outro" <?php echo ($dados_usuario['genero'] ?? '') === 'Outro' ? 'selected' : ''; ?>>Outro</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="email">Email *</label>
                                <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($dados_usuario['email']); ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="telefone">Telefone</label>
                                <input type="tel" id="telefone" name="telefone" value="<?php echo htmlspecialchars($dados_usuario['telefone'] ?? ''); ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="provincia">Província</label>
                                <input type="text" id="provincia" name="provincia" value="<?php echo htmlspecialchars($dados_usuario['provincia']); ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="cidade">Cidade</label>
                                <input type="text" id="cidade" name="cidade" value="<?php echo htmlspecialchars($dados_usuario['cidade']); ?>">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="biografia">Biografia</label>
                            <textarea id="biografia" name="biografia" rows="3" placeholder="Escreva uma breve descrição sobre você..."><?php echo htmlspecialchars($dados_usuario['biografia'] ?? ''); ?></textarea>
                        </div>
                        
                        <button type="submit" name="alterar_dados" class="btn btn-success">
                            <i class="fas fa-check"></i> Salvar Alterações
                        </button>
                    </form>
                </div>
            </div>
            
            <!-- Tab: Foto do Perfil -->
            <div id="foto" class="tab-content">
                <div class="form-container">
                    <h3><i class="fas fa-camera"></i> Alterar Foto do Perfil</h3>
                    
                    <div class="perfil-container">
                        <div class="foto-perfil">
                            <img src="<?php echo !empty($dados_usuario['foto_perfil']) ? htmlspecialchars($dados_usuario['foto_perfil']) : 'imagens/al-elmes-Ri7fRm0PRCc-unsplash.jpg'; ?>" alt="Foto do Perfil">
                        </div>
                    </div>
                    
                    <form method="POST" enctype="multipart/form-data">
                        <div class="form-group">
                            <label for="foto_perfil">Selecionar Nova Foto</label>
                            <input type="file" id="foto_perfil" name="foto_perfil" accept="image/*" required>
                            <small>Formatos permitidos: JPG, JPEG, PNG, GIF. Tamanho máximo: 5MB.</small>
                        </div>
                        
                        <button type="submit" name="alterar_foto" class="btn btn-success">
                            <i class="fas fa-upload"></i> Alterar Foto
                        </button>
                    </form>
                </div>
            </div>
            
            <!-- Tab: Alterar Senha -->
            <div id="senha" class="tab-content">
                <div class="form-container">
                    <h3><i class="fas fa-lock"></i> Alterar Senha</h3>
                    <form method="POST">
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="senha_atual">Senha Atual *</label>
                                <input type="password" id="senha_atual" name="senha_atual" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="nova_senha">Nova Senha *</label>
                                <input type="password" id="nova_senha" name="nova_senha" required>
                                <small>A senha deve ter pelo menos 6 caracteres.</small>
                            </div>
                            
                            <div class="form-group">
                                <label for="confirmar_senha">Confirmar Nova Senha *</label>
                                <input type="password" id="confirmar_senha" name="confirmar_senha" required>
                            </div>
                        </div>
                        
                        <button type="submit" name="alterar_senha" class="btn btn-success">
                            <i class="fas fa-key"></i> Alterar Senha
                        </button>
                    </form>
                </div>
            </div>
        </main>
    </div>

    <script>
        function openTab(evt, tabName) {
            // Esconde todos os conteúdos das tabs
            var tabcontent = document.getElementsByClassName("tab-content");
            for (var i = 0; i < tabcontent.length; i++) {
                tabcontent[i].classList.remove("active");
            }
            
            // Remove a classe active de todas as tabs
            var tablinks = document.getElementsByClassName("tab");
            for (var i = 0; i < tablinks.length; i++) {
                tablinks[i].classList.remove("active");
            }
            
            // Mostra a tab atual e adiciona a classe active ao botão
            document.getElementById(tabName).classList.add("active");
            evt.currentTarget.classList.add("active");
        }

        // Validação básica dos formulários
        document.addEventListener('DOMContentLoaded', function() {
            const forms = document.querySelectorAll('form');
            forms.forEach(form => {
                form.addEventListener('submit', function(e) {
                    let valid = true;
                    const requiredFields = form.querySelectorAll('[required]');
                    
                    requiredFields.forEach(field => {
                        if (!field.value.trim()) {
                            valid = false;
                            field.style.borderColor = 'var(--danger)';
                        } else {
                            field.style.borderColor = '';
                        }
                    });
                    
                    // Validação específica para o formulário de senha
                    if (form.querySelector('#nova_senha') && form.querySelector('#confirmar_senha')) {
                        const novaSenha = form.querySelector('#nova_senha').value;
                        const confirmarSenha = form.querySelector('#confirmar_senha').value;
                        
                        if (novaSenha !== confirmarSenha) {
                            valid = false;
                            alert('As senhas não coincidem!');
                            form.querySelector('#confirmar_senha').style.borderColor = 'var(--danger)';
                        }
                        
                        if (novaSenha.length < 6) {
                            valid = false;
                            alert('A nova senha deve ter pelo menos 6 caracteres!');
                            form.querySelector('#nova_senha').style.borderColor = 'var(--danger)';
                        }
                    }
                    
                    if (!valid) {
                        e.preventDefault();
                    }
                });
            });
        });
    </script>
</body>
</html>