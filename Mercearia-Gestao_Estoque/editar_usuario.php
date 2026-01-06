<?php
require 'db.php';
//require 'auth.php';
//requireNivelAcesso('admin');

$usuario_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$edicao_propria = false;

// Verificar se está editando seu próprio perfil
if ($usuario_id === ($_SESSION['usuario_id'] ?? 0)) {
    $edicao_propria = true;
}

if ($edicao_propria && ($_SESSION['nivel_acesso'] ?? '') !== 'admin') {
    header("Location: acesso_negado.php");
    exit();
}

// Buscar dados do usuário
$usuario = null;
if ($usuario_id > 0) {
    $stmt = $mysqli->prepare("SELECT id, nome, email, username, apelido, data_nascimento, sexo, 
                             pais, provincia, distrito, bairro, foto_perfil, nivel_acesso, cargo, ativo,
                             telefone, data_cadastro, ultimo_login
                             FROM usuarios WHERE id = ?");
    $stmt->bind_param("i", $usuario_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $usuario = $result->fetch_assoc();
    
    if (!$usuario) {
        header("Location: gerenciar_usuarios.php");
        exit();
    }
}

// Processar formulário
$erros = [];
$sucesso = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $dados = [
        'nome' => trim($_POST['nome'] ?? ''),
        'email' => trim($_POST['email'] ?? ''),
        'username' => trim($_POST['username'] ?? ''),
        'apelido' => trim($_POST['apelido'] ?? ''),
        'telefone' => trim($_POST['telefone'] ?? ''),
        'data_nascimento' => $_POST['data_nascimento'] ?? null,
        'sexo' => $_POST['sexo'] ?? null,
        'pais' => $_POST['pais'] ?? null,
        'provincia' => $_POST['provincia'] ?? null,
        'distrito' => $_POST['distrito'] ?? null,
        'bairro' => $_POST['bairro'] ?? null,
        'nivel_acesso' => $_POST['nivel_acesso'] ?? 'funcionario',
        'cargo' => trim($_POST['cargo'] ?? ''),
        'ativo' => isset($_POST['ativo']) ? 1 : 0
    ];
    
    // Validações
    if (empty($dados['nome'])) {
        $erros[] = "O nome é obrigatório";
    }
    
    if (empty($dados['email'])) {
        $erros[] = "O e-mail é obrigatório";
    } elseif (!filter_var($dados['email'], FILTER_VALIDATE_EMAIL)) {
        $erros[] = "E-mail inválido";
    } else {
        // Verificar se e-mail já existe (exceto para o próprio usuário)
        $stmt = $mysqli->prepare("SELECT id FROM usuarios WHERE email = ? AND id != ?");
        $stmt->bind_param("si", $dados['email'], $usuario_id);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $erros[] = "Este e-mail já está em uso por outro usuário";
        }
    }
    
    if (empty($dados['username'])) {
        $erros[] = "O username é obrigatório";
    } else {
        // Verificar se username já existe (exceto para o próprio usuário)
        $stmt = $mysqli->prepare("SELECT id FROM usuarios WHERE username = ? AND id != ?");
        $stmt->bind_param("si", $dados['username'], $usuario_id);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $erros[] = "Este username já está em uso por outro usuário";
        }
    }
    
    // Processar foto de perfil
    $foto_perfil = $usuario['foto_perfil'] ?? null;
    if (isset($_FILES['foto_perfil']) && $_FILES['foto_perfil']['error'] === UPLOAD_ERR_OK) {
        $upload = uploadProfilePicture($_FILES['foto_perfil']);
        if (!$upload['success']) {
            $erros[] = $upload['message'];
        } else {
            $foto_perfil = $upload['filename'];
            // Remover foto antiga se existir
            if ($usuario && $usuario['foto_perfil']) {
                @unlink('uploads/profiles/' . $usuario['foto_perfil']);
            }
        }
    }
    
    // Remover foto se solicitado
    if (isset($_POST['remover_foto']) && $usuario && $usuario['foto_perfil']) {
        @unlink('uploads/profiles/' . $usuario['foto_perfil']);
        $foto_perfil = null;
    }
    
    // Se não houver erros, salvar
    if (empty($erros)) {
        if ($usuario_id > 0) {
            // Atualizar usuário existente
            $stmt = $mysqli->prepare("UPDATE usuarios SET 
                nome = ?, email = ?, username = ?, apelido = ?, telefone = ?, data_nascimento = ?, 
                sexo = ?, pais = ?, provincia = ?, distrito = ?, bairro = ?, 
                foto_perfil = ?, nivel_acesso = ?, cargo = ?, ativo = ?
                WHERE id = ?");
            
            $stmt->bind_param("sssssssssssssssi", 
                $dados['nome'], $dados['email'], $dados['username'], $dados['apelido'], 
                $dados['telefone'], $dados['data_nascimento'], $dados['sexo'], $dados['pais'], 
                $dados['provincia'], $dados['distrito'], $dados['bairro'], $foto_perfil, 
                $dados['nivel_acesso'], $dados['cargo'], $dados['ativo'], $usuario_id);
        } else {
            // Criar novo usuário (senha padrão)
            $senha_hash = password_hash('senha123', PASSWORD_DEFAULT);
            $stmt = $mysqli->prepare("INSERT INTO usuarios (
                nome, email, username, senha, apelido, telefone, data_nascimento, sexo, 
                pais, provincia, distrito, bairro, foto_perfil, nivel_acesso, cargo, ativo
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            
            $stmt->bind_param("sssssssssssssssi", 
                $dados['nome'], $dados['email'], $dados['username'], $senha_hash, $dados['apelido'], 
                $dados['telefone'], $dados['data_nascimento'], $dados['sexo'], $dados['pais'], 
                $dados['provincia'], $dados['distrito'], $dados['bairro'], $foto_perfil, 
                $dados['nivel_acesso'], $dados['cargo'], $dados['ativo']);
        }
        
        if ($stmt->execute()) {
            $sucesso = $usuario_id > 0 ? "Usuário atualizado com sucesso!" : "Usuário criado com sucesso!";
            
            if (!$usuario_id) {
                $usuario_id = $stmt->insert_id;
                // Redirecionar para a página de edição do novo usuário
                if (isset($_POST['continuar'])) {
                    header("Location: editar_usuario.php?id=$usuario_id");
                    exit();
                }
            }
            
            // Atualizar sessão se estiver editando próprio perfil
            if ($edicao_propria) {
                $_SESSION['nome_usuario'] = $dados['nome'];
                $_SESSION['email'] = $dados['email'];
                $_SESSION['username'] = $dados['username'];
                if ($foto_perfil) {
                    $_SESSION['foto_perfil'] = $foto_perfil;
                }
            }
            
            // Recarregar dados do usuário
            if ($usuario_id > 0) {
                $stmt = $mysqli->prepare("SELECT * FROM usuarios WHERE id = ?");
                $stmt->bind_param("i", $usuario_id);
                $stmt->execute();
                $result = $stmt->get_result();
                $usuario = $result->fetch_assoc();
            }
        } else {
            $erros[] = "Erro ao salvar usuário: " . $stmt->error;
        }
    }
}

// Lista de países
$paises = ['Moçambique', 'Angola', 'África do Sul', 'Portugal', 'Brasil', 'Outro'];

// Função para upload de foto (simulada)
function uploadProfilePicture($file) {
    $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
    $max_size = 2 * 1024 * 1024; // 2MB
    
    if (!in_array($file['type'], $allowed_types)) {
        return ['success' => false, 'message' => 'Tipo de arquivo não permitido'];
    }
    
    if ($file['size'] > $max_size) {
        return ['success' => false, 'message' => 'Arquivo muito grande (máx. 2MB)'];
    }
    
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = uniqid() . '.' . $extension;
    $upload_path = 'uploads/profiles/' . $filename;
    
    if (!is_dir('uploads/profiles')) {
        mkdir('uploads/profiles', 0777, true);
    }
    
    if (move_uploaded_file($file['tmp_name'], $upload_path)) {
        return ['success' => true, 'filename' => $filename];
    } else {
        return ['success' => false, 'message' => 'Erro ao fazer upload'];
    }
}
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $usuario ? 'Editar' : 'Novo' ?> Usuário - Sistema Mercearia</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        :root {
            --primary-color: #3498db;
            --success-color: #27ae60;
            --warning-color: #f39c12;
            --danger-color: #e74c3c;
            --dark-color: #2c3e50;
            --light-color: #ecf0f1;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            color: #333;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }

        /* Header */
        .page-header {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 15px;
            padding: 2rem;
            margin-bottom: 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 8px 32px rgba(0,0,0,0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .page-header h1 {
            color: var(--dark-color);
            font-size: 2.2rem;
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .page-header h1 i {
            color: var(--primary-color);
        }

        /* Alertas */
        .alert {
            padding: 1rem 1.5rem;
            border-radius: 10px;
            margin-bottom: 2rem;
            border-left: 4px solid;
        }

        .alert-success {
            background: #d4edda;
            border-color: var(--success-color);
            color: #155724;
        }

        .alert-danger {
            background: #f8d7da;
            border-color: var(--danger-color);
            color: #721c24;
        }

        .alert ul {
            margin: 0.5rem 0 0 1rem;
        }

        /* Form Grid */
        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
            margin-bottom: 2rem;
        }

        @media (max-width: 968px) {
            .form-grid {
                grid-template-columns: 1fr;
            }
        }

        .form-section {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 15px;
            padding: 2rem;
            box-shadow: 0 8px 32px rgba(0,0,0,0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .form-section h2 {
            color: var(--dark-color);
            margin-bottom: 1.5rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid #f1f3f4;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 1.3rem;
        }

        .form-section h2 i {
            color: var(--primary-color);
        }

        /* Form Groups */
        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: var(--dark-color);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .form-group label i {
            color: var(--primary-color);
            width: 16px;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 2px solid #e1e8ed;
            border-radius: 8px;
            font-size: 1rem;
            transition: all 0.3s ease;
            background: white;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.1);
        }

        .form-group small {
            display: block;
            margin-top: 0.25rem;
            color: #666;
            font-size: 0.875rem;
        }

        /* Form Row */
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }

        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
            }
        }

        /* Checkbox Group */
        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .checkbox-group input[type="checkbox"] {
            width: auto;
            transform: scale(1.2);
        }

        .checkbox-group label {
            margin-bottom: 0;
            font-weight: normal;
        }

        /* Photo Upload */
        .photo-upload {
            border: 2px dashed #bdc3c7;
            border-radius: 8px;
            padding: 1.5rem;
            text-align: center;
            transition: border-color 0.3s ease;
        }

        .photo-upload:hover {
            border-color: var(--primary-color);
        }

        .photo-upload i {
            font-size: 3rem;
            color: #bdc3c7;
            margin-bottom: 1rem;
            display: block;
        }

        .current-photo {
            margin-top: 1rem;
            text-align: center;
        }

        .current-photo img {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid var(--primary-color);
            margin-bottom: 1rem;
        }

        /* User Info Card */
        .user-info-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 15px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 8px 32px rgba(0,0,0,0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .user-info-grid {
            display: grid;
            grid-template-columns: auto 1fr;
            gap: 2rem;
            align-items: start;
        }

        .user-avatar {
            text-align: center;
        }

        .user-avatar img {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid var(--primary-color);
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        .user-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
        }

        .detail-item {
            padding: 1rem;
            background: #f8f9fa;
            border-radius: 8px;
            border-left: 4px solid var(--primary-color);
        }

        .detail-label {
            font-size: 0.875rem;
            color: #666;
            margin-bottom: 0.25rem;
        }

        .detail-value {
            font-weight: 600;
            color: var(--dark-color);
        }

        /* Botões */
        .btn {
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            justify-content: center;
        }

        .btn-primary {
            background: var(--primary-color);
            color: white;
        }

        .btn-primary:hover {
            background: #2980b9;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(52, 152, 219, 0.3);
        }

        .btn-secondary {
            background: var(--success-color);
            color: white;
        }

        .btn-secondary:hover {
            background: #219a52;
        }

        .btn-warning {
            background: var(--warning-color);
            color: white;
        }

        .btn-warning:hover {
            background: #e67e22;
        }

        .btn-outline {
            background: transparent;
            border: 2px solid #bdc3c7;
            color: #7f8c8d;
        }

        .btn-outline:hover {
            border-color: var(--primary-color);
            color: var(--primary-color);
        }

        .btn-danger {
            background: var(--danger-color);
            color: white;
        }

        .btn-danger:hover {
            background: #c0392b;
        }

        /* Form Actions */
        .form-actions {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 15px;
            padding: 2rem;
            display: flex;
            gap: 1rem;
            justify-content: flex-end;
            box-shadow: 0 8px 32px rgba(0,0,0,0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            flex-wrap: wrap;
        }

        @media (max-width: 768px) {
            .form-actions {
                justify-content: center;
            }
        }

        /* Toast */
        .toast {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 1rem 1.5rem;
            border-radius: 10px;
            color: white;
            z-index: 1100;
            transform: translateX(400px);
            transition: transform 0.3s ease;
            max-width: 350px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .toast.show {
            transform: translateX(0);
        }

        .toast.success {
            background: var(--success-color);
        }

        .toast.error {
            background: var(--danger-color);
        }

        .toast i {
            font-size: 1.25rem;
        }

        /* Loading */
        .btn-loading {
            position: relative;
            color: transparent !important;
        }

        .btn-loading::after {
            content: '';
            position: absolute;
            width: 16px;
            height: 16px;
            top: 50%;
            left: 50%;
            margin-left: -8px;
            margin-top: -8px;
            border: 2px solid rgba(255,255,255,0.3);
            border-radius: 50%;
            border-top-color: white;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            to {
                transform: rotate(360deg);
            }
        }

        /* Badges */
        .badge {
            padding: 0.35rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .badge.admin {
            background: var(--danger-color);
            color: white;
        }

        .badge.gerente {
            background: var(--warning-color);
            color: white;
        }

        .badge.funcionario {
            background: var(--success-color);
            color: white;
        }

        .status-badge {
            padding: 0.35rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .status-badge.active {
            background: #d4edda;
            color: #155724;
        }

        .status-badge.inactive {
            background: #f8d7da;
            color: #721c24;
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="page-header">
            <h1><i class="fas fa-user-edit"></i> <?= $usuario ? 'Editar Usuário' : 'Novo Usuário' ?></h1>
            <a href="gerenciar_usuarios.php" class="btn btn-outline">
                <i class="fas fa-arrow-left"></i> Voltar para Lista
            </a>
        </div>

        <!-- Toast Container -->
        <div id="toastContainer"></div>

        <?php if ($sucesso): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i> <?= $sucesso ?>
        </div>
        <?php endif; ?>
        
        <?php if (!empty($erros)): ?>
        <div class="alert alert-danger">
            <i class="fas fa-exclamation-triangle"></i>
            <strong>Erros encontrados:</strong>
            <ul>
                <?php foreach ($erros as $erro): ?>
                <li><?= $erro ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
        <?php endif; ?>

        <!-- Informações do Usuário (apenas para edição) -->
        <?php if ($usuario): ?>
        <div class="user-info-card">
            <div class="user-info-grid">
                <div class="user-avatar">
                    <?php if ($usuario['foto_perfil']): ?>
                        <img src="uploads/profiles/<?= $usuario['foto_perfil'] ?>" alt="Foto de perfil">
                    <?php else: ?>
                        <img src="https://ui-avatars.com/api/?name=<?= urlencode($usuario['nome']) ?>&size=150&background=3498db&color=fff" alt="Avatar">
                    <?php endif; ?>
                </div>
                <div class="user-details">
                    <div class="detail-item">
                        <div class="detail-label"><i class="fas fa-id-card"></i> ID do Usuário</div>
                        <div class="detail-value">#<?= $usuario['id'] ?></div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label"><i class="fas fa-user-tag"></i> Nível de Acesso</div>
                        <div class="detail-value">
                            <span class="badge <?= $usuario['nivel_acesso'] ?>">
                                <?= ucfirst($usuario['nivel_acesso']) ?>
                            </span>
                        </div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label"><i class="fas fa-calendar"></i> Data de Cadastro</div>
                        <div class="detail-value"><?= date('d/m/Y H:i', strtotime($usuario['data_cadastro'])) ?></div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label"><i class="fas fa-clock"></i> Último Login</div>
                        <div class="detail-value">
                            <?= $usuario['ultimo_login'] ? date('d/m/Y H:i', strtotime($usuario['ultimo_login'])) : 'Nunca logou' ?>
                        </div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label"><i class="fas fa-circle"></i> Status</div>
                        <div class="detail-value">
                            <span class="status-badge <?= $usuario['ativo'] ? 'active' : 'inactive' ?>">
                                <i class="fas fa-<?= $usuario['ativo'] ? 'check' : 'times' ?>"></i>
                                <?= $usuario['ativo'] ? 'Ativo' : 'Inativo' ?>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
        
        <form method="POST" enctype="multipart/form-data" id="userForm">
            <div class="form-grid">
                <!-- Informações Pessoais -->
                <div class="form-section">
                    <h2><i class="fas fa-id-card"></i> Informações Pessoais</h2>
                    
                    <div class="form-group">
                        <label for="nome"><i class="fas fa-user"></i> Nome Completo *</label>
                        <input type="text" id="nome" name="nome" required 
                               value="<?= htmlspecialchars($usuario['nome'] ?? $_POST['nome'] ?? '') ?>"
                               placeholder="Digite o nome completo">
                    </div>
                    
                    <div class="form-group">
                        <label for="email"><i class="fas fa-envelope"></i> E-mail *</label>
                        <input type="email" id="email" name="email" required 
                               value="<?= htmlspecialchars($usuario['email'] ?? $_POST['email'] ?? '') ?>"
                               placeholder="exemplo@email.com">
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="username"><i class="fas fa-at"></i> Username *</label>
                            <input type="text" id="username" name="username" required 
                                   value="<?= htmlspecialchars($usuario['username'] ?? $_POST['username'] ?? '') ?>"
                                   placeholder="nome.usuario">
                        </div>
                        
                        <div class="form-group">
                            <label for="telefone"><i class="fas fa-phone"></i> Telefone</label>
                            <input type="tel" id="telefone" name="telefone" 
                                   value="<?= htmlspecialchars($usuario['telefone'] ?? $_POST['telefone'] ?? '') ?>"
                                   placeholder="+258 84 123 4567">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="apelido"><i class="fas fa-signature"></i> Apelido</label>
                        <input type="text" id="apelido" name="apelido" 
                               value="<?= htmlspecialchars($usuario['apelido'] ?? $_POST['apelido'] ?? '') ?>"
                               placeholder="Apelido (opcional)">
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="data_nascimento"><i class="fas fa-birthday-cake"></i> Data de Nascimento</label>
                            <input type="date" id="data_nascimento" name="data_nascimento" 
                                   value="<?= htmlspecialchars($usuario['data_nascimento'] ?? $_POST['data_nascimento'] ?? '') ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="sexo"><i class="fas fa-venus-mars"></i> Sexo</label>
                            <select id="sexo" name="sexo">
                                <option value="">Selecione...</option>
                                <option value="masculino" <?= ($usuario['sexo'] ?? $_POST['sexo'] ?? '') === 'masculino' ? 'selected' : '' ?>>Masculino</option>
                                <option value="feminino" <?= ($usuario['sexo'] ?? $_POST['sexo'] ?? '') === 'feminino' ? 'selected' : '' ?>>Feminino</option>
                                <option value="outro" <?= ($usuario['sexo'] ?? $_POST['sexo'] ?? '') === 'outro' ? 'selected' : '' ?>>Outro</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="foto_perfil"><i class="fas fa-camera"></i> Foto de Perfil</label>
                        <div class="photo-upload">
                            <i class="fas fa-cloud-upload-alt"></i>
                            <input type="file" id="foto_perfil" name="foto_perfil" accept="image/*" 
                                   onchange="previewImage(this)">
                            <small>Clique para selecionar ou arraste uma imagem</small>
                            <small>Formatos: JPG, PNG, GIF (Max. 2MB)</small>
                        </div>
                        
                        <?php if (!empty($usuario['foto_perfil'])): ?>
                        <div class="current-photo">
                            <p><strong>Foto atual:</strong></p>
                            <img src="uploads/profiles/<?= $usuario['foto_perfil'] ?>" alt="Foto atual" id="currentPhoto">
                            <div class="checkbox-group">
                                <input type="checkbox" id="remover_foto" name="remover_foto" value="1">
                                <label for="remover_foto">Remover foto atual</label>
                            </div>
                        </div>
                        <?php endif; ?>
                        
                        <div id="imagePreview" style="display: none; margin-top: 1rem; text-align: center;">
                            <p><strong>Pré-visualização:</strong></p>
                            <img id="preview" src="#" alt="Pré-visualização" style="max-width: 150px; max-height: 150px; border-radius: 8px;">
                        </div>
                    </div>
                </div>
                
                <!-- Informações Profissionais e Localização -->
                <div class="form-section">
                    <h2><i class="fas fa-briefcase"></i> Informações Profissionais</h2>
                    
                    <?php if (!$edicao_propria): ?>
                    <div class="form-group">
                        <label for="nivel_acesso"><i class="fas fa-user-tag"></i> Nível de Acesso *</label>
                        <select id="nivel_acesso" name="nivel_acesso" required>
                            <option value="funcionario" <?= ($usuario['nivel_acesso'] ?? $_POST['nivel_acesso'] ?? '') === 'funcionario' ? 'selected' : '' ?>>Funcionário</option>
                            <option value="gerente" <?= ($usuario['nivel_acesso'] ?? $_POST['nivel_acesso'] ?? '') === 'gerente' ? 'selected' : '' ?>>Gerente</option>
                            <option value="admin" <?= ($usuario['nivel_acesso'] ?? $_POST['nivel_acesso'] ?? '') === 'admin' ? 'selected' : '' ?>>Administrador</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="cargo"><i class="fas fa-user-tie"></i> Cargo</label>
                        <input type="text" id="cargo" name="cargo" 
                               value="<?= htmlspecialchars($usuario['cargo'] ?? $_POST['cargo'] ?? '') ?>"
                               placeholder="Ex: Vendedor, Gerente, etc.">
                    </div>
                    
                    <div class="form-group checkbox-group">
                        <input type="checkbox" id="ativo" name="ativo" value="1" 
                            <?= ($usuario['ativo'] ?? 1) ? 'checked' : '' ?>>
                        <label for="ativo"><i class="fas fa-check-circle"></i> Usuário ativo</label>
                    </div>
                    <?php endif; ?>
                    
                    <h2><i class="fas fa-map-marker-alt"></i> Localização</h2>
                    
                    <div class="form-group">
                        <label for="pais"><i class="fas fa-globe"></i> País</label>
                        <select id="pais" name="pais">
                            <option value="">Selecione...</option>
                            <?php foreach ($paises as $pais): ?>
                            <option value="<?= $pais ?>" <?= ($usuario['pais'] ?? $_POST['pais'] ?? '') === $pais ? 'selected' : '' ?>>
                                <?= $pais ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="provincia"><i class="fas fa-map"></i> Província</label>
                        <input type="text" id="provincia" name="provincia" 
                               value="<?= htmlspecialchars($usuario['provincia'] ?? $_POST['provincia'] ?? '') ?>"
                               placeholder="Nome da província">
                    </div>
                    
                    <div class="form-group">
                        <label for="distrito"><i class="fas fa-map-pin"></i> Distrito</label>
                        <input type="text" id="distrito" name="distrito" 
                               value="<?= htmlspecialchars($usuario['distrito'] ?? $_POST['distrito'] ?? '') ?>"
                               placeholder="Nome do distrito">
                    </div>
                    
                    <div class="form-group">
                        <label for="bairro"><i class="fas fa-location-dot"></i> Bairro</label>
                        <input type="text" id="bairro" name="bairro" 
                               value="<?= htmlspecialchars($usuario['bairro'] ?? $_POST['bairro'] ?? '') ?>"
                               placeholder="Nome do bairro">
                    </div>
                </div>
            </div>
            
            <div class="form-actions">
                <button type="submit" name="salvar" class="btn btn-primary" id="submitBtn">
                    <i class="fas fa-save"></i> <?= $usuario ? 'Atualizar' : 'Criar' ?> Usuário
                </button>
                
                <?php if (!$usuario): ?>
                <button type="submit" name="continuar" class="btn btn-secondary" id="continueBtn">
                    <i class="fas fa-save"></i> Salvar e Continuar
                </button>
                <?php endif; ?>
                
                <?php if ($usuario && !$edicao_propria): ?>
                <a href="redefinir_senha.php?id=<?= $usuario['id'] ?>" class="btn btn-warning">
                    <i class="fas fa-key"></i> Redefinir Senha
                </a>
                <?php endif; ?>
                
                <a href="<?= $usuario ? 'gerenciar_usuarios.php' : 'editar_usuario.php' ?>" class="btn btn-outline">
                    <i class="fas fa-times"></i> Cancelar
                </a>

                <?php if ($usuario && !$edicao_propria): ?>
                <button type="button" class="btn btn-danger" id="deleteBtn" data-user-id="<?= $usuario['id'] ?>" data-user-name="<?= htmlspecialchars($usuario['nome']) ?>">
                    <i class="fas fa-trash"></i> Excluir
                </button>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const userForm = document.getElementById('userForm');
            const submitBtn = document.getElementById('submitBtn');
            const continueBtn = document.getElementById('continueBtn');
            const deleteBtn = document.getElementById('deleteBtn');
            const toastContainer = document.getElementById('toastContainer');
            const imagePreview = document.getElementById('imagePreview');
            const preview = document.getElementById('preview');
            const currentPhoto = document.getElementById('currentPhoto');
            const removerFoto = document.getElementById('remover_foto');

            // Função para mostrar toast
            function showToast(message, type = 'success') {
                const toast = document.createElement('div');
                toast.className = `toast ${type}`;
                toast.innerHTML = `
                    <i class="fas ${type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'}"></i>
                    <div>${message}</div>
                `;
                
                toastContainer.appendChild(toast);
                
                setTimeout(() => toast.classList.add('show'), 100);
                
                setTimeout(() => {
                    toast.classList.remove('show');
                    setTimeout(() => {
                        if (toast.parentNode) {
                            toast.parentNode.removeChild(toast);
                        }
                    }, 300);
                }, 5000);
            }

            // Preview de imagem
            window.previewImage = function(input) {
                if (input.files && input.files[0]) {
                    const reader = new FileReader();
                    
                    reader.onload = function(e) {
                        preview.src = e.target.result;
                        imagePreview.style.display = 'block';
                        
                        if (currentPhoto) {
                            currentPhoto.style.display = 'none';
                        }
                    };
                    
                    reader.readAsDataURL(input.files[0]);
                }
            };

            // Validação do formulário
            userForm.addEventListener('submit', function(e) {
                let isValid = true;
                const requiredFields = userForm.querySelectorAll('[required]');
                
                requiredFields.forEach(field => {
                    if (!field.value.trim()) {
                        isValid = false;
                        field.style.borderColor = '#e74c3c';
                        showToast(`O campo "${field.previousElementSibling?.textContent || field.name}" é obrigatório`, 'error');
                    } else {
                        field.style.borderColor = '#e1e8ed';
                    }
                });

                // Validação de e-mail
                const emailField = document.getElementById('email');
                if (emailField.value && !isValidEmail(emailField.value)) {
                    isValid = false;
                    emailField.style.borderColor = '#e74c3c';
                    showToast('Por favor, insira um e-mail válido', 'error');
                }

                if (!isValid) {
                    e.preventDefault();
                    showToast('Por favor, corrija os erros no formulário', 'error');
                } else {
                    // Adicionar loading state
                    if (e.submitter === submitBtn) {
                        submitBtn.classList.add('btn-loading');
                    } else if (e.submitter === continueBtn) {
                        continueBtn.classList.add('btn-loading');
                    }
                }
            });

            function isValidEmail(email) {
                const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                return re.test(email);
            }

            // Remover foto
            if (removerFoto) {
                removerFoto.addEventListener('change', function() {
                    if (this.checked) {
                        imagePreview.style.display = 'none';
                        if (currentPhoto) {
                            currentPhoto.style.opacity = '0.5';
                        }
                    } else {
                        if (currentPhoto) {
                            currentPhoto.style.opacity = '1';
                        }
                    }
                });
            }

            // Excluir usuário
            if (deleteBtn) {
                deleteBtn.addEventListener('click', function() {
                    const userId = this.dataset.userId;
                    const userName = this.dataset.userName;
                    
                    if (confirm(`Tem certeza que deseja excluir o usuário "${userName}"? Esta ação não pode ser desfeita.`)) {
                        // Simular exclusão (substitua pela URL real)
                        showToast(`Usuário "${userName}" excluído com sucesso`, 'success');
                        setTimeout(() => {
                            window.location.href = 'gerenciar_usuarios.php';
                        }, 2000);
                    }
                });
            }

            // Auto-save draft (opcional)
            let saveTimeout;
            userForm.addEventListener('input', function() {
                clearTimeout(saveTimeout);
                saveTimeout = setTimeout(() => {
                    const formData = new FormData(userForm);
                    // Implementar auto-save se necessário
                }, 2000);
            });

            // Mostrar mensagens do PHP
            <?php if (isset($_SESSION['success'])): ?>
                showToast('<?= addslashes($_SESSION['success']) ?>', 'success');
                <?php unset($_SESSION['success']); ?>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['error'])): ?>
                showToast('<?= addslashes($_SESSION['error']) ?>', 'error');
                <?php unset($_SESSION['error']); ?>
            <?php endif; ?>

            // Focar no primeiro campo
            document.getElementById('nome')?.focus();
        });
    </script>
</body>
</html>