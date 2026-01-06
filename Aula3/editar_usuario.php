<?php
require 'db.php';
//require 'auth.php';
//requireNivelAcesso('admin');

$usuario_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$edicao_propria = false;

// Verificar se está editando seu próprio perfil

if ($usuario_id === $_SESSION['usuario_id']) {
    $edicao_propria = true;
}
if ($edicao_propria && $_SESSION['nivel_acesso'] !== 'admin') {
    header("Location: acesso_negado.php");
    exit();
}
// Buscar dados do usuário
$usuario = null;
if ($usuario_id > 0) {
    $stmt = $mysqli->prepare("SELECT id, nome, email, username, apelido, data_nascimento, sexo, 
                             pais_id, provincia_id, distrito_id, bairro_id, foto_perfil, nivel_acesso, cargo, ativo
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
        'nome' => trim($_POST['nome']),
        'email' => trim($_POST['email']),
        'username' => trim($_POST['username']),
        'apelido' => trim($_POST['apelido'] ?? ''),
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
    
    // Se não houver erros, salvar
    if (empty($erros)) {
        if ($usuario_id > 0) {
            // Atualizar usuário existente
            $stmt = $mysqli->prepare("UPDATE usuarios SET 
                nome = ?, email = ?, username = ?, apelido = ?, data_nascimento = ?, 
                sexo = ?, pais = ?, provincia = ?, distrito = ?, bairro = ?, 
                foto_perfil = ?, nivel_acesso = ?, cargo = ?, ativo = ?
                WHERE id = ?");
            
            $stmt->bind_param("sssssssssssssii", 
                $dados['nome'], $dados['email'], $dados['username'], $dados['apelido'], 
                $dados['data_nascimento'], $dados['sexo'], $dados['pais'], $dados['provincia'], 
                $dados['distrito'], $dados['bairro'], $foto_perfil, $dados['nivel_acesso'], 
                $dados['cargo'], $dados['ativo'], $usuario_id);
        } else {
            // Criar novo usuário (senha padrão)
            $senha_hash = password_hash('senha123', PASSWORD_DEFAULT);
            $stmt = $mysqli->prepare("INSERT INTO usuarios (
                nome, email, username, senha, apelido, data_nascimento, sexo, 
                pais, provincia, distrito, bairro, foto_perfil, nivel_acesso, cargo, ativo
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            
            $stmt->bind_param("ssssssssssssssi", 
                $dados['nome'], $dados['email'], $dados['username'], $senha_hash, $dados['apelido'], 
                $dados['data_nascimento'], $dados['sexo'], $dados['pais'], $dados['provincia'], 
                $dados['distrito'], $dados['bairro'], $foto_perfil, $dados['nivel_acesso'], 
                $dados['cargo'], $dados['ativo']);
        }
        
        if ($stmt->execute()) {
            $sucesso = $usuario_id > 0 ? "Usuário atualizado com sucesso!" : "Usuário criado com sucesso!";
            
            if (!$usuario_id) {
                $usuario_id = $stmt->insert_id;
                // Enviar e-mail com instruções para definir senha
                // sendPasswordSetupEmail($dados['email'], $dados['nome']);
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
            
            // Redirecionar se for novo usuário
            if (!$usuario_id && isset($_POST['continuar'])) {
                header("Location: editar_usuario.php?id=$usuario_id");
                exit();
            }
        } else {
            $erros[] = "Erro ao salvar usuário: " . $stmt->error;
        }
    }
}

// Lista de países (exemplo)
$paises = ['Moçambique', 'Angola', 'África do Sul', 'Portugal', 'Brasil'];
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $usuario ? 'Editar' : 'Novo' ?> Usuário - Sistema Mercearia</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/dashboard.css">
    <link rel="stylesheet" href="css/index.css">
    <link rel="stylesheet" href="css/mobile.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <?php include 'includes/header_admin1.php'; ?>
    
    <div class="container">
        <div class="page-header">
            <h1><i class="fas fa-user-edit"></i> <?= $usuario ? 'Editar Usuário' : 'Novo Usuário' ?></h1>
            <a href="gerenciar_usuarios.php" class="btn btn-outline"><i class="fas fa-arrow-left"></i> Voltar</a>
        </div>
        
        <?php if ($sucesso): ?>
        <div class="alert alert-success">
            <?= $sucesso ?>
        </div>
        <?php endif; ?>
        
        <?php if (!empty($erros)): ?>
        <div class="alert alert-danger">
            <ul>
                <?php foreach ($erros as $erro): ?>
                <li><?= $erro ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
        <?php endif; ?>
        
        <form method="POST" enctype="multipart/form-data" class="user-form">
            <div class="form-grid">
                <div class="form-section">
                    <h2><i class="fas fa-id-card"></i> Informações Pessoais</h2>
                    
                    <div class="form-group">
                        <label for="nome">Nome Completo *</label>
                        <input type="text" id="nome" name="nome" required 
                               value="<?= htmlspecialchars($usuario['nome'] ?? $_POST['nome'] ?? '') ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="email">E-mail *</label>
                        <input type="email" id="email" name="email" required 
                               value="<?= htmlspecialchars($usuario['email'] ?? $_POST['email'] ?? '') ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="username">Username *</label>
                        <input type="text" id="username" name="username" required 
                               value="<?= htmlspecialchars($usuario['username'] ?? $_POST['username'] ?? '') ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="apelido">Apelido</label>
                        <input type="text" id="apelido" name="apelido" 
                               value="<?= htmlspecialchars($usuario['apelido'] ?? $_POST['apelido'] ?? '') ?>">
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="data_nascimento">Data de Nascimento</label>
                            <input type="date" id="data_nascimento" name="data_nascimento" 
                                   value="<?= htmlspecialchars($usuario['data_nascimento'] ?? $_POST['data_nascimento'] ?? '') ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="sexo">Sexo</label>
                            <select id="sexo" name="sexo">
                                <option value="">Selecione...</option>
                                <option value="masculino" <?= ($usuario['sexo'] ?? $_POST['sexo'] ?? '') === 'masculino' ? 'selected' : '' ?>>Masculino</option>
                                <option value="feminino" <?= ($usuario['sexo'] ?? $_POST['sexo'] ?? '') === 'feminino' ? 'selected' : '' ?>>Feminino</option>
                                <option value="outro" <?= ($usuario['sexo'] ?? $_POST['sexo'] ?? '') === 'outro' ? 'selected' : '' ?>>Outro</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="foto_perfil">Foto de Perfil</label>
                        <input type="file" id="foto_perfil" name="foto_perfil" accept="image/*">
                        <small>Formatos: JPG, PNG (Max. 2MB)</small>
                        
                        <?php if (!empty($usuario['foto_perfil'])): ?>
                        <div class="current-photo">
                            <img src="uploads/profiles/<?= $usuario['foto_perfil'] ?>" alt="Foto atual">
                            <label>
                                <input type="checkbox" name="remover_foto"> Remover foto
                            </label>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="form-section">
                    <h2><i class="fas fa-address-card"></i> Informações Profissionais</h2>
                    
                    <?php if (!$edicao_propria): ?>
                    <div class="form-group">
                        <label for="nivel_acesso">Nível de Acesso *</label>
                        <select id="nivel_acesso" name="nivel_acesso" required>
                            <option value="funcionario" <?= ($usuario['nivel_acesso'] ?? $_POST['nivel_acesso'] ?? '') === 'funcionario' ? 'selected' : '' ?>>Funcionário</option>
                            <option value="gerente" <?= ($usuario['nivel_acesso'] ?? $_POST['nivel_acesso'] ?? '') === 'gerente' ? 'selected' : '' ?>>Gerente</option>
                            <option value="admin" <?= ($usuario['nivel_acesso'] ?? $_POST['nivel_acesso'] ?? '') === 'admin' ? 'selected' : '' ?>>Administrador</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="cargo">Cargo</label>
                        <input type="text" id="cargo" name="cargo" 
                               value="<?= htmlspecialchars($usuario['cargo'] ?? $_POST['cargo'] ?? '') ?>">
                    </div>
                    
                    <div class="form-group checkbox-group">
                        <input type="checkbox" id="ativo" name="ativo" value="1" 
                            <?= ($usuario['ativo'] ?? 1) ? 'checked' : '' ?>>
                        <label for="ativo">Usuário ativo</label>
                    </div>
                    <?php endif; ?>
                    
                    <h2><i class="fas fa-map-marker-alt"></i> Localização</h2>
                    
                    <div class="form-group">
                        <label for="pais">País</label>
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
                        <label for="provincia">Província</label>
                        <input type="text" id="provincia" name="provincia" 
                               value="<?= htmlspecialchars($usuario['provincia'] ?? $_POST['provincia'] ?? '') ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="distrito">Distrito</label>
                        <input type="text" id="distrito" name="distrito" 
                               value="<?= htmlspecialchars($usuario['distrito'] ?? $_POST['distrito'] ?? '') ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="bairro">Bairro</label>
                        <input type="text" id="bairro" name="bairro" 
                               value="<?= htmlspecialchars($usuario['bairro'] ?? $_POST['bairro'] ?? '') ?>">
                    </div>
                </div>
            </div>
            
            <div class="form-actions">
                <button type="submit" name="salvar" class="btn btn-primary">
                    <i class="fas fa-save"></i> Salvar
                </button>
                
                <?php if (!$usuario): ?>
                <button type="submit" name="continuar" class="btn btn-secondary">
                    <i class="fas fa-save"></i> Salvar e Continuar
                </button>
                <?php endif; ?>
                
                <?php if ($usuario && !$edicao_propria): ?>
                <a href="redefinir_senha.php?id=<?= $usuario['id'] ?>" class="btn btn-warning">
                    <i class="fas fa-key"></i> Redefinir Senha
                </a>
                <?php endif; ?>
                
                <a href="<?= $usuario ? 'gerenciar_usuarios.php' : 'editar_usuario.php' ?>" class="btn btn-outline">
                    Cancelar
                </a>
            </div>
        </form>
    </div>
    
    <?php include 'includes/footer.php'; ?>
</body>
</html>