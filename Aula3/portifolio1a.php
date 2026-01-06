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

// Carregar atividades do usuário para a seção de histórico
$query_atividades = "SELECT * FROM logs WHERE usuario_id = ? ORDER BY data_registro DESC LIMIT 5";
$stmt_atividades = $mysqli->prepare($query_atividades);
$stmt_atividades->bind_param("i", $usuario_id);
$stmt_atividades->execute();
$atividades = $stmt_atividades->get_result();

// Carregar projetos do portfólio
$query_projetos = "SELECT * FROM projetos WHERE usuario_id = ? ORDER BY data_criacao DESC";
$stmt_projetos = $mysqli->prepare($query_projetos);
$stmt_projetos->bind_param("i", $usuario_id);
$stmt_projetos->execute();
$projetos = $stmt_projetos->get_result();

// Processar atualização do perfil
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Dados básicos
    $nome = $mysqli->real_escape_string($_POST['nome'] ?? $usuario['nome']);
    $email = $mysqli->real_escape_string($_POST['email'] ?? $usuario['email']);
    $apelido = $mysqli->real_escape_string($_POST['apelido'] ?? $usuario['apelido']);
    $data_nascimento = $mysqli->real_escape_string($_POST['data_nascimento'] ?? $usuario['data_nascimento']);
    $sexo = $mysqli->real_escape_string($_POST['sexo'] ?? $usuario['sexo']);
    $username = $mysqli->real_escape_string($_POST['username'] ?? $usuario['username']);
    $pais = $mysqli->real_escape_string($_POST['pais'] ?? $usuario['pais']);
    $provincia = $mysqli->real_escape_string($_POST['provincia'] ?? $usuario['provincia']);
    $distrito = $mysqli->real_escape_string($_POST['distrito'] ?? $usuario['distrito']);
    $bairro = $mysqli->real_escape_string($_POST['bairro'] ?? $usuario['bairro']);
    $telefone = $mysqli->real_escape_string($_POST['telefone'] ?? $usuario['telefone']);
    $sobre_mim = $mysqli->real_escape_string($_POST['sobre_mim'] ?? $usuario['sobre_mim']);
    
    // Processar senha
    $senha = $usuario['senha'];
    if (!empty($_POST['senha'])) {
        if ($_POST['senha'] === $_POST['confirmar_senha']) {
            $senha = password_hash($_POST['senha'], PASSWORD_DEFAULT);
        } else {
            $_SESSION['mensagem_erro'] = "As senhas não coincidem!";
            header("Location: portfolio.php");
            exit();
        }
    }
    
    // Processar foto de perfil
    $foto_perfil = $usuario['foto_perfil'];
    if (isset($_FILES['foto_perfil']) && $_FILES['foto_perfil']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = 'uploads/perfil/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        
        // Validar tipo de arquivo
        $extensao = strtolower(pathinfo($_FILES['foto_perfil']['name'], PATHINFO_EXTENSION));
        $extensoes_permitidas = ['jpg', 'jpeg', 'png', 'gif'];
        
        if (!in_array($extensao, $extensoes_permitidas)) {
            $_SESSION['mensagem_erro'] = "Formato de arquivo não permitido. Use JPG, PNG ou GIF.";
            header("Location: portfolio.php");
            exit();
        }
        
        // Validar tamanho do arquivo (máximo 2MB)
        if ($_FILES['foto_perfil']['size'] > 2097152) {
            $_SESSION['mensagem_erro'] = "O arquivo é muito grande. Tamanho máximo: 2MB.";
            header("Location: portfolio.php");
            exit();
        }
        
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
    
    // Processar projetos do portfólio
    $projetos_atualizados = [];
    if (isset($_POST['projetos'])) {
        foreach ($_POST['projetos'] as $projeto_id => $dados_projeto) {
            $projeto_id = intval($projeto_id);
            $titulo = $mysqli->real_escape_string($dados_projeto['titulo']);
            $descricao = $mysqli->real_escape_string($dados_projeto['descricao']);
            $categoria = $mysqli->real_escape_string($dados_projeto['categoria']);
            
            // Verificar se é um projeto existente ou novo
            if ($projeto_id > 0) {
                $query_update_projeto = "UPDATE projetos SET 
                                        titulo = ?, 
                                        descricao = ?, 
                                        categoria = ?, 
                                        data_atualizacao = NOW() 
                                        WHERE id = ? AND usuario_id = ?";
                $stmt_update = $mysqli->prepare($query_update_projeto);
                $stmt_update->bind_param("sssii", $titulo, $descricao, $categoria, $projeto_id, $usuario_id);
                $stmt_update->execute();
                $projetos_atualizados[] = $projeto_id;
            } else {
                $query_insert_projeto = "INSERT INTO projetos 
                                        (usuario_id, titulo, descricao, categoria, data_criacao, data_atualizacao) 
                                        VALUES (?, ?, ?, ?, NOW(), NOW())";
                $stmt_insert = $mysqli->prepare($query_insert_projeto);
                $stmt_insert->bind_param("isss", $usuario_id, $titulo, $descricao, $categoria);
                $stmt_insert->execute();
                $projetos_atualizados[] = $mysqli->insert_id;
            }
            
            // Processar imagem do projeto se enviada
            if (isset($_FILES['projetos'][$projeto_id]['imagem']) && $_FILES['projetos'][$projeto_id]['imagem']['error'] === UPLOAD_ERR_OK) {
                $projeto_id = $projeto_id > 0 ? $projeto_id : $mysqli->insert_id;
                $this->processarImagemProjeto($projeto_id, $_FILES['projetos'][$projeto_id]['imagem'], $mysqli, $usuario_id);
            }
        }
    }
    
    // Remover projetos não incluídos no formulário
    $query_remover_projetos = "DELETE FROM projetos WHERE usuario_id = ?";
    if (!empty($projetos_atualizados)) {
        $query_remover_projetos .= " AND id NOT IN (" . implode(",", $projetos_atualizados) . ")";
    }
    $stmt_remover = $mysqli->prepare($query_remover_projetos);
    $stmt_remover->bind_param("i", $usuario_id);
    $stmt_remover->execute();
    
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
                    telefone = ?,
                    sobre_mim = ?,
                    data_atualizacao = NOW() 
                    WHERE id = ?";
    
    $stmt_update = $mysqli->prepare($query_update);
    $stmt_update->bind_param("ssssssssssssssi", 
        $nome, $email, $senha, $apelido, $data_nascimento, $sexo, 
        $username, $pais, $provincia, $distrito, $bairro, $foto_perfil, $telefone, $sobre_mim, $usuario_id);
    
    if ($stmt_update->execute()) {
        // Registrar atividade
        $acao = "Atualizou o perfil do portfólio";
        $query_log = "INSERT INTO logs (usuario_id, acao, data_registro) VALUES (?, ?, NOW())";
        $stmt_log = $mysqli->prepare($query_log);
        $stmt_log->bind_param("is", $usuario_id, $acao);
        $stmt_log->execute();
        
        $_SESSION['mensagem_sucesso'] = "Portfólio atualizado com sucesso!";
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
        $usuario['telefone'] = $telefone;
        $usuario['sobre_mim'] = $sobre_mim;
        
        header("Location: portfolio.php");
        exit();
    } else {
        $_SESSION['mensagem_erro'] = "Erro ao atualizar portfólio: " . $mysqli->error;
        header("Location: portfolio.php");
        exit();
    }
}

// Função para processar imagem do projeto
function processarImagemProjeto($projeto_id, $arquivo_imagem, $mysqli, $usuario_id) {
    $upload_dir = 'uploads/projetos/';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }
    
    // Validar tipo de arquivo
    $extensao = strtolower(pathinfo($arquivo_imagem['name'], PATHINFO_EXTENSION));
    $extensoes_permitidas = ['jpg', 'jpeg', 'png', 'gif'];
    
    if (!in_array($extensao, $extensoes_permitidas)) {
        $_SESSION['mensagem_erro'] = "Formato de arquivo não permitido para projeto. Use JPG, PNG ou GIF.";
        header("Location: portfolio.php");
        exit();
    }
    
    // Validar tamanho do arquivo (máximo 3MB)
    if ($arquivo_imagem['size'] > 3145728) {
        $_SESSION['mensagem_erro'] = "O arquivo do projeto é muito grande. Tamanho máximo: 3MB.";
        header("Location: portfolio.php");
        exit();
    }
    
    $nome_arquivo = 'projeto_' . $projeto_id . '_' . time() . '.' . $extensao;
    $caminho_completo = $upload_dir . $nome_arquivo;
    
    if (move_uploaded_file($arquivo_imagem['tmp_name'], $caminho_completo)) {
        // Obter imagem atual do projeto
        $query_imagem = "SELECT imagem FROM projetos WHERE id = ? AND usuario_id = ?";
        $stmt_imagem = $mysqli->prepare($query_imagem);
        $stmt_imagem->bind_param("ii", $projeto_id, $usuario_id);
        $stmt_imagem->execute();
        $result_imagem = $stmt_imagem->get_result();
        $projeto = $result_imagem->fetch_assoc();
        
        // Remover imagem antiga se existir
        if ($projeto && $projeto['imagem'] && file_exists($projeto['imagem'])) {
            unlink($projeto['imagem']);
        }
        
        // Atualizar caminho da imagem no banco
        $query_update_imagem = "UPDATE projetos SET imagem = ? WHERE id = ? AND usuario_id = ?";
        $stmt_update_imagem = $mysqli->prepare($query_update_imagem);
        $stmt_update_imagem->bind_param("sii", $caminho_completo, $projeto_id, $usuario_id);
        $stmt_update_imagem->execute();
    }
}

// Carregar habilidades do banco de dados
$query_habilidades = "SELECT * FROM habilidades WHERE usuario_id = ?";
$stmt_habilidades = $mysqli->prepare($query_habilidades);
$stmt_habilidades->bind_param("i", $usuario_id);
$stmt_habilidades->execute();
$habilidades_result = $stmt_habilidades->get_result();
$habilidades = [];

while ($habilidade = $habilidades_result->fetch_assoc()) {
    $habilidades[$habilidade['categoria']][] = $habilidade;
}

// Carregar experiências profissionais
$query_experiencias = "SELECT * FROM experiencias WHERE usuario_id = ? ORDER BY data_inicio DESC";
$stmt_experiencias = $mysqli->prepare($query_experiencias);
$stmt_experiencias->bind_param("i", $usuario_id);
$stmt_experiencias->execute();
$experiencias = $stmt_experiencias->get_result();

// Se o usuário não tiver informações de "sobre mim", usar um texto padrão
if (empty($usuario['sobre_mim'])) {
    $usuario['sobre_mim'] = "Profissional dedicado com experiência em " . htmlspecialchars($usuario['cargo']) . 
                            ", atuando na área com comprometimento e buscando constantemente aprimorar minhas habilidades.";
}
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portfólio Profissional - <?= htmlspecialchars($usuario['nome']) ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        /* [Manter todo o CSS anterior] */
        /* Adicionar apenas estilos específicos para o formulário de edição */
        
        .edit-mode .editable {
            background-color: #f8f9fa;
            padding: 0.5rem;
            border-radius: 4px;
            border: 1px dashed #ccc;
            margin-bottom: 0.5rem;
        }
        
        .edit-mode textarea.editable {
            width: 100%;
            min-height: 100px;
        }
        
        .edit-toggle {
            position: fixed;
            bottom: 20px;
            right: 20px;
            background-color: var(--primary-color);
            color: white;
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.2);
            z-index: 1000;
            transition: var(--transition);
        }
        
        .edit-toggle:hover {
            background-color: var(--primary-dark);
            transform: scale(1.1);
        }
        
        .form-actions {
            display: flex;
            justify-content: flex-end;
            gap: 1rem;
            margin-top: 2rem;
            padding-top: 1rem;
            border-top: 1px solid #eee;
        }
        
        .btn {
            padding: 0.8rem 1.5rem;
            border-radius: 4px;
            border: none;
            cursor: pointer;
            font-weight: 600;
            transition: var(--transition);
        }
        
        .btn-primary {
            background-color: var(--primary-color);
            color: white;
        }
        
        .btn-primary:hover {
            background-color: var(--primary-dark);
        }
        
        .btn-secondary {
            background-color: #6c757d;
            color: white;
        }
        
        .btn-secondary:hover {
            background-color: #5a6268;
        }
        
        .project-form {
            margin-bottom: 2rem;
            padding: 1rem;
            background-color: #f8f9fa;
            border-radius: 8px;
        }
        
        .add-project {
            margin-bottom: 1.5rem;
        }
    </style>
</head>
<body class="<?= isset($_GET['edit']) ? 'edit-mode' : '' ?>">
    <!-- Botão de alternar modo edição -->
    <div class="edit-toggle pulse" onclick="toggleEditMode()">
        <i class="fas fa-<?= isset($_GET['edit']) ? 'times' : 'edit' ?>"></i>
    </div>

    <!-- [Manter todo o HTML anterior] -->
    <!-- Modificar as seções para incluir formulários quando em modo de edição -->
    
    <!-- Exemplo de modificação para a seção "Sobre Mim" -->
    <section id="about" class="section animated">
        <h3 class="section-title">Sobre Mim</h3>
        
        <?php if (isset($_GET['edit'])): ?>
            <form method="POST" enctype="multipart/form-data">
                <div class="form-group">
                    <label for="sobre_mim">Sobre Mim</label>
                    <textarea name="sobre_mim" id="sobre_mim" class="form-control"><?= htmlspecialchars($usuario['sobre_mim']) ?></textarea>
                </div>
                
                <!-- [Outros campos do formulário] -->
                
                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" onclick="window.location.href='portfolio.php'">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Salvar</button>
                </div>
            </form>
        <?php else: ?>
            <div class="about-text">
                <p><?= nl2br(htmlspecialchars($usuario['sobre_mim'])) ?></p>
            </div>
            
            <div class="info-grid">
                <!-- [Manter os info-items] -->
            </div>
        <?php endif; ?>
    </section>

    <!-- [Repetir padrão para outras seções] -->

    <script>
        // [Manter scripts anteriores]
        
        // Alternar modo de edição
        function toggleEditMode() {
            if (window.location.href.includes('edit')) {
                window.location.href = 'portfolio.php';
            } else {
                window.location.href = 'portfolio.php?edit=1';
            }
        }
        
        // Inicializar barras de habilidade com valores do banco de dados
        document.addEventListener('DOMContentLoaded', function() {
            <?php foreach ($habilidades as $categoria => $items): ?>
                <?php foreach ($items as $habilidade): ?>
                    const progressBar = document.getElementById('skill-<?= $habilidade['id'] ?>');
                    if (progressBar) {
                        progressBar.style.width = '0';
                        setTimeout(() => {
                            progressBar.style.width = '<?= $habilidade['nivel'] ?>%';
                        }, 100);
                    }
                <?php endforeach; ?>
            <?php endforeach; ?>
        });
    </script>
</body>
</html>