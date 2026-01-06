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

// Carregar atividades do usuário
$query_atividades = "SELECT * FROM atividades WHERE usuario_id = ? ORDER BY data_hora DESC LIMIT 10";
$stmt_atividades = $mysqli->prepare($query_atividades);
$stmt_atividades->bind_param("i", $usuario_id);
$stmt_atividades->execute();
$atividades = $stmt_atividades->get_result();

// Processar atualização do perfil
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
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
    
    // Verificar se a senha foi alterada
    $senha = $usuario['senha'];
    if (!empty($_POST['senha'])) {
        if ($_POST['senha'] === $_POST['confirmar_senha']) {
            $senha = password_hash($_POST['senha'], PASSWORD_DEFAULT);
        } else {
            $_SESSION['mensagem_erro'] = "As senhas não coincidem!";
            header("Location: perfil.php");
            exit();
        }
    }
    
    // Atualizar foto de perfil se enviada
    $foto_perfil = $usuario['foto_perfil'];
    if (isset($_FILES['foto_perfil']) && $_FILES['foto_perfil']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = 'uploads/perfil/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        
        $extensao = pathinfo($_FILES['foto_perfil']['name'], PATHINFO_EXTENSION);
        $nome_arquivo = 'perfil_' . $usuario_id . '_' . time() . '.' . $extensao;
        $caminho_completo = $upload_dir . $nome_arquivo;
        
        if (move_uploaded_file($_FILES['foto_perfil']['tmp_name'], $caminho_completo)) {
            // Remover foto antiga se existir
            if ($foto_perfil && file_exists($foto_perfil)) {
                unlink($foto_perfil);
            }
            $foto_perfil = $caminho_completo;
        }
    }
    
    // Atualizar dados no banco
    $query_update = "UPDATE usuarios SET 
                    nome = ?, 
                    email = ?, 
                    senha = ?, 
                    apelido = ?, 
                    data_nascimento = ?, 
                    sexo = ?, 
                    username = ?, 
                    pais = ?, 
                    provincia = ?, 
                    distrito = ?, 
                    bairro = ?, 
                    foto_perfil = ?, 
                    data_atualizacao = NOW() 
                    WHERE id = ?";
    
    $stmt_update = $mysqli->prepare($query_update);
    $stmt_update->bind_param("ssssssssssssi", 
        $nome, $email, $senha, $apelido, $data_nascimento, $sexo, 
        $username, $pais, $provincia, $distrito, $bairro, $foto_perfil, $usuario_id);
    
    if ($stmt_update->execute()) {
        $_SESSION['mensagem_sucesso'] = "Perfil atualizado com sucesso!";
        $_SESSION['usuario_nome'] = $nome;
        
        // Atualizar dados na sessão
        $usuario['nome'] = $nome;
        $usuario['email'] = $email;
        $usuario['apelido'] = $apelido;
        $usuario['data_nascimento'] = $data_nascimento;
        $usuario['sexo'] = $sexo;
        $usuario['username'] = $username;
        $usuario['pais'] = $pais;
        $usuario['provincia'] = $provincia;
        $usuario['distrito'] = $distrito;
        $usuario['bairro'] = $bairro;
        $usuario['foto_perfil'] = $foto_perfil;
        
        header("Location: perfil.php");
        exit();
    } else {
        $_SESSION['mensagem_erro'] = "Erro ao atualizar perfil: " . $mysqli->error;
        header("Location: perfil.php");
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Meu Perfil - <?= htmlspecialchars($_SESSION['configuracoes']['nome_mercearia']) ?></title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/perfil.css">
    <link rel="stylesheet" href="css/perfil1.css">
    <link rel="stylesheet" href="css/index.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <?php include 'includes/header_admin1.php'; ?>

    <div class="container">
        <div class="profile-container animated">
            <div class="profile-header">
                <h1><i class="fas fa-user-circle"></i> Meu Perfil</h1>
                <p>Gerencie suas informações pessoais e atividades no sistema</p>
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
            
            <div class="profile-content">
                <div class="profile-sidebar">
                    <div class="profile-picture">
                        <?php if (!empty($usuario['foto_perfil'])): ?>
                            <img src="<?= htmlspecialchars($usuario['foto_perfil']) ?>" alt="Foto de Perfil">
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
                    </div>
                </div>
                
                <div class="profile-main">
                    <form method="POST" enctype="multipart/form-data" class="profile-form">
                        <div class="form-section">
                            <h3><i class="fas fa-user-edit"></i> Informações Pessoais</h3>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="foto_perfil">Foto de Perfil</label>
                                    <input type="file" name="foto_perfil" id="foto_perfil" accept="image/*">
                                </div>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="nome">Nome Completo*</label>
                                    <input type="text" name="nome" id="nome" value="<?= htmlspecialchars($usuario['nome']) ?>" required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="apelido">Apelido</label>
                                    <input type="text" name="apelido" id="apelido" value="<?= htmlspecialchars($usuario['apelido'] ?? '') ?>">
                                </div>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="email">Email*</label>
                                    <input type="email" name="email" id="email" value="<?= htmlspecialchars($usuario['email']) ?>" required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="username">Username</label>
                                    <input type="text" name="username" id="username" value="<?= htmlspecialchars($usuario['username'] ?? '') ?>">
                                </div>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="data_nascimento">Data de Nascimento</label>
                                    <input type="date" name="data_nascimento" id="data_nascimento" value="<?= htmlspecialchars($usuario['data_nascimento'] ?? '') ?>">
                                </div>
                                
                                <div class="form-group">
                                    <label for="sexo">Sexo</label>
                                    <select name="sexo" id="sexo">
                                        <option value="">Selecione</option>
                                        <option value="masculino" <?= ($usuario['sexo'] ?? '') === 'masculino' ? 'selected' : '' ?>>Masculino</option>
                                        <option value="feminino" <?= ($usuario['sexo'] ?? '') === 'feminino' ? 'selected' : '' ?>>Feminino</option>
                                        <option value="outro" <?= ($usuario['sexo'] ?? '') === 'outro' ? 'selected' : '' ?>>Outro</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-section">
                            <h3><i class="fas fa-lock"></i> Segurança</h3>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="senha">Nova Senha</label>
                                    <input type="password" name="senha" id="senha" minlength="6">
                                    <small>Deixe em branco para manter a senha atual</small>
                                </div>
                                
                                <div class="form-group">
                                    <label for="confirmar_senha">Confirmar Nova Senha</label>
                                    <input type="password" name="confirmar_senha" id="confirmar_senha" minlength="6">
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-section">
                            <h3><i class="fas fa-map-marker-alt"></i> Localização</h3>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="pais">País</label>
                                    <input type="text" name="pais" id="pais" value="<?= htmlspecialchars($usuario['pais'] ?? '') ?>">
                                </div>
                                
                                <div class="form-group">
                                    <label for="provincia">Província</label>
                                    <input type="text" name="provincia" id="provincia" value="<?= htmlspecialchars($usuario['provincia'] ?? '') ?>">
                                </div>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="distrito">Distrito</label>
                                    <input type="text" name="distrito" id="distrito" value="<?= htmlspecialchars($usuario['distrito'] ?? '') ?>">
                                </div>
                                
                                <div class="form-group">
                                    <label for="bairro">Bairro</label>
                                    <input type="text" name="bairro" id="bairro" value="<?= htmlspecialchars($usuario['bairro'] ?? '') ?>">
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary ripple">
    <i class="fas fa-save"></i> Salvar Alterações
</button>
<a href="gerenciar_usuarios.php" class="btn btn-secondary ripple">
    <i class="fas fa-arrow-left"></i> Voltar
</a>
<a href="portfolio.php" class="btn btn-secondary ripple">
    <i class="fas fa-arrow-left"></i> Meu Portfolio
</a>
                        </div>
                    </form>
                    
                    <div class="activities-section">
                        <h3><i class="fas fa-history"></i> Atividades Recentes</h3>
                        
                        <?php if ($atividades->num_rows > 0): ?>
                            <ul class="activities-list">
                                <?php while ($atividade = $atividades->fetch_assoc()): ?>
                                    <li class="activity-item">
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
                                    </li>
                                <?php endwhile; ?>
                            </ul>
                        <?php else: ?>
                            <p class="no-activities">Nenhuma atividade registrada ainda.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <?php include 'includes/footer.php'; ?>
    
    <script>
        // Validação de senha
        document.querySelector('.profile-form').addEventListener('submit', function(e) {
            const senha = document.getElementById('senha').value;
            const confirmarSenha = document.getElementById('confirmar_senha').value;
            
            if (senha && senha !== confirmarSenha) {
                alert('As senhas não coincidem!');
                e.preventDefault();
            }
        });
        
        // Preview da foto de perfil
        document.getElementById('foto_perfil').addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(event) {
                    const profilePicture = document.querySelector('.profile-picture img');
                    if (profilePicture) {
                        profilePicture.src = event.target.result;
                    } else {
                        const defaultAvatar = document.querySelector('.profile-picture .default-avatar');
                        if (defaultAvatar) {
                            defaultAvatar.innerHTML = `<img src="${event.target.result}" alt="Foto de Perfil">`;
                        }
                    }
                };
                reader.readAsDataURL(file);
            }
        });
    </script>
</body>
</html>