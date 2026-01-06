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

// Carregar configurações do portfólio
$query_config = "SELECT * FROM configuracoes_portfolio WHERE usuario_id = ?";
$stmt_config = $mysqli->prepare($query_config);
$stmt_config->bind_param("i", $usuario_id);
$stmt_config->execute();
$configuracoes = $stmt_config->get_result()->fetch_assoc();

if (!$configuracoes) {
    // Configurações padrão
    $configuracoes = [
        'cor_principal' => '#1a73e8',
        'cor_secundaria' => '#f8f9fa',
        'cor_texto' => '#333333',
        'fonte' => 'Segoe UI, Tahoma, Geneva, Verdana, sans-serif',
        'layout' => 'classico',
        'mostrar_sobre' => 1,
        'mostrar_habilidades' => 1,
        'mostrar_experiencia' => 1,
        'mostrar_portfolio' => 1,
        'mostrar_contato' => 1
    ];
}

// Carregar habilidades
$query_habilidades = "SELECT * FROM habilidades WHERE usuario_id = ? ORDER BY categoria, ordem";
$stmt_habilidades = $mysqli->prepare($query_habilidades);
$stmt_habilidades->bind_param("i", $usuario_id);
$stmt_habilidades->execute();
$habilidades_result = $stmt_habilidades->get_result();
$habilidades = [];

while ($habilidade = $habilidades_result->fetch_assoc()) {
    $habilidades[$habilidade['categoria']][] = $habilidade;
}

// Carregar experiências
$query_experiencias = "SELECT * FROM experiencias WHERE usuario_id = ? ORDER BY data_inicio DESC";
$stmt_experiencias = $mysqli->prepare($query_experiencias);
$stmt_experiencias->bind_param("i", $usuario_id);
$stmt_experiencias->execute();
$experiencias = $stmt_experiencias->get_result();

// Carregar projetos
$query_projetos = "SELECT * FROM projetos WHERE usuario_id = ? ORDER BY destaque DESC, data_criacao DESC";
$stmt_projetos = $mysqli->prepare($query_projetos);
$stmt_projetos->bind_param("i", $usuario_id);
$stmt_projetos->execute();
$projetos = $stmt_projetos->get_result();

// Carregar redes sociais
$query_redes = "SELECT * FROM redes_sociais WHERE usuario_id = ? AND visivel = 1 ORDER BY ordem";
$stmt_redes = $mysqli->prepare($query_redes);
$stmt_redes->bind_param("i", $usuario_id);
$stmt_redes->execute();
$redes_sociais = $stmt_redes->get_result();

// Processar formulário de atualização
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['atualizar_perfil'])) {
    $nome = $mysqli->real_escape_string($_POST['nome'] ?? $usuario['nome']);
    $email = $mysqli->real_escape_string($_POST['email'] ?? $usuario['email']);
    $telefone = $mysqli->real_escape_string($_POST['telefone'] ?? $usuario['telefone']);
    $sobre_mim = $mysqli->real_escape_string($_POST['sobre_mim'] ?? $usuario['sobre_mim']);
    
    // Processar foto de perfil
    $foto_perfil = $usuario['foto_perfil'];
    if (isset($_FILES['foto_perfil']) && $_FILES['foto_perfil']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = 'uploads/perfil/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        
        $extensao = strtolower(pathinfo($_FILES['foto_perfil']['name'], PATHINFO_EXTENSION));
        $nome_arquivo = 'perfil_' . $usuario_id . '_' . time() . '.' . $extensao;
        $caminho_completo = $upload_dir . $nome_arquivo;
        
        if (move_uploaded_file($_FILES['foto_perfil']['tmp_name'], $caminho_completo)) {
            if ($foto_perfil && file_exists($foto_perfil)) {
                unlink($foto_perfil);
            }
            $foto_perfil = $caminho_completo;
        }
    }
    
    // Atualizar no banco de dados
    $query_update = "UPDATE usuarios SET 
                    nome = ?, 
                    email = ?, 
                    telefone = ?,
                    sobre_mim = ?,
                    foto_perfil = ?,
                    data_atualizacao = NOW() 
                    WHERE id = ?";
    
    $stmt_update = $mysqli->prepare($query_update);
    $stmt_update->bind_param("sssssi", $nome, $email, $telefone, $sobre_mim, $foto_perfil, $usuario_id);
    
    if ($stmt_update->execute()) {
        $_SESSION['mensagem_sucesso'] = "Perfil atualizado com sucesso!";
        // Atualizar dados na sessão
        $usuario['nome'] = $nome;
        $usuario['email'] = $email;
        $usuario['telefone'] = $telefone;
        $usuario['sobre_mim'] = $sobre_mim;
        $usuario['foto_perfil'] = $foto_perfil;
        
        // Registrar atividade
        $acao = "Atualizou o perfil do portfólio";
        $query_log = "INSERT INTO logs (usuario_id, acao, data_registro) VALUES (?, ?, NOW())";
        $stmt_log = $mysqli->prepare($query_log);
        $stmt_log->bind_param("is", $usuario_id, $acao);
        $stmt_log->execute();
        
        header("Location: portfolio.php");
        exit();
    } else {
        $_SESSION['mensagem_erro'] = "Erro ao atualizar perfil: " . $mysqli->error;
        header("Location: portfolio.php");
        exit();
    }
}

// Processar adição/edição de projetos
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['salvar_projeto'])) {
    $projeto_id = intval($_POST['projeto_id'] ?? 0);
    $titulo = $mysqli->real_escape_string($_POST['titulo']);
    $descricao = $mysqli->real_escape_string($_POST['descricao']);
    $categoria = $mysqli->real_escape_string($_POST['categoria']);
    $url = $mysqli->real_escape_string($_POST['url'] ?? '');
    $destaque = isset($_POST['destaque']) ? 1 : 0;
    
    if ($projeto_id > 0) {
        // Atualizar projeto existente
        $query = "UPDATE projetos SET 
                 titulo = ?, 
                 descricao = ?, 
                 categoria = ?, 
                 url = ?,
                 destaque = ?,
                 data_atualizacao = NOW() 
                 WHERE id = ? AND usuario_id = ?";
        $stmt = $mysqli->prepare($query);
        $stmt->bind_param("sssssii", $titulo, $descricao, $categoria, $url, $destaque, $projeto_id, $usuario_id);
    } else {
        // Criar novo projeto
        $query = "INSERT INTO projetos 
                 (usuario_id, titulo, descricao, categoria, url, destaque, data_criacao) 
                 VALUES (?, ?, ?, ?, ?, ?, NOW())";
        $stmt = $mysqli->prepare($query);
        $stmt->bind_param("issssi", $usuario_id, $titulo, $descricao, $categoria, $url, $destaque);
    }
    
    if ($stmt->execute()) {
        $projeto_id = $projeto_id > 0 ? $projeto_id : $mysqli->insert_id;
        
        // Processar imagem do projeto
        if (isset($_FILES['imagem']) && $_FILES['imagem']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = 'uploads/projetos/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            
            $extensao = strtolower(pathinfo($_FILES['imagem']['name'], PATHINFO_EXTENSION));
            $nome_arquivo = 'projeto_' . $projeto_id . '_' . time() . '.' . $extensao;
            $caminho_completo = $upload_dir . $nome_arquivo;
            
            if (move_uploaded_file($_FILES['imagem']['tmp_name'], $caminho_completo)) {
                // Atualizar caminho da imagem no banco
                $query_img = "UPDATE projetos SET imagem = ? WHERE id = ?";
                $stmt_img = $mysqli->prepare($query_img);
                $stmt_img->bind_param("si", $caminho_completo, $projeto_id);
                $stmt_img->execute();
            }
        }
        
        $_SESSION['mensagem_sucesso'] = "Projeto " . ($projeto_id > 0 ? "atualizado" : "adicionado") . " com sucesso!";
        header("Location: portfolio.php");
        exit();
    } else {
        $_SESSION['mensagem_erro'] = "Erro ao salvar projeto: " . $mysqli->error;
        header("Location: portfolio.php");
        exit();
    }
}

// Processar exclusão de projeto
if (isset($_GET['excluir_projeto'])) {
    $projeto_id = intval($_GET['excluir_projeto']);
    
    // Obter informações do projeto para excluir a imagem
    $query_projeto = "SELECT imagem FROM projetos WHERE id = ? AND usuario_id = ?";
    $stmt_projeto = $mysqli->prepare($query_projeto);
    $stmt_projeto->bind_param("ii", $projeto_id, $usuario_id);
    $stmt_projeto->execute();
    $projeto = $stmt_projeto->get_result()->fetch_assoc();
    
    if ($projeto && $projeto['imagem'] && file_exists($projeto['imagem'])) {
        unlink($projeto['imagem']);
    }
    
    // Excluir projeto
    $query_delete = "DELETE FROM projetos WHERE id = ? AND usuario_id = ?";
    $stmt_delete = $mysqli->prepare($query_delete);
    $stmt_delete->bind_param("ii", $projeto_id, $usuario_id);
    
    if ($stmt_delete->execute()) {
        $_SESSION['mensagem_sucesso'] = "Projeto excluído com sucesso!";
    } else {
        $_SESSION['mensagem_erro'] = "Erro ao excluir projeto: " . $mysqli->error;
    }
    
    header("Location: portfolio.php");
    exit();
}

// Verificar se está em modo de edição
$modo_edicao = isset($_GET['editar']);
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portfólio - <?= htmlspecialchars($usuario['nome']) ?></title>
    <link rel="stylesheet" href="css/portifolio1a.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        :root {
            --primary-color: <?= $configuracoes['cor_principal'] ?>;
            --primary-dark: <?= adjustBrightness($configuracoes['cor_principal'], -20) ?>;
            --secondary-color: <?= $configuracoes['cor_secundaria'] ?>;
            --text-color: <?= $configuracoes['cor_texto'] ?>;
            --light-text: #777;
            --white: #ffffff;
            --shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            --transition: all 0.3s ease;
        }
    </style>
</head>
<body class="<?= $modo_edicao ? 'edit-mode' : '' ?>">
    <!-- Botão de alternar modo edição -->
    <div class="edit-toggle pulse" onclick="toggleEditMode()">
        <i class="fas fa-<?= $modo_edicao ? 'times' : 'edit' ?>"></i>
    </div>

    <!-- Modal para edição de projetos -->
    <div id="projectModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title" id="modalTitle">Adicionar Projeto</h3>
                <button class="close" onclick="closeModal()">&times;</button>
            </div>
            <form id="projectForm" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="projeto_id" id="projeto_id" value="0">
                <input type="hidden" name="salvar_projeto" value="1">
                
                <div class="form-group">
                    <label for="titulo">Título*</label>
                    <input type="text" name="titulo" id="titulo" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label for="descricao">Descrição*</label>
                    <textarea name="descricao" id="descricao" class="form-control" required></textarea>
                </div>
                
                <div class="form-group">
                    <label for="categoria">Categoria*</label>
                    <input type="text" name="categoria" id="categoria" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label for="url">URL (opcional)</label>
                    <input type="url" name="url" id="url" class="form-control">
                </div>
                
                <div class="form-group">
                    <label for="imagem">Imagem do Projeto</label>
                    <input type="file" name="imagem" id="imagem" class="form-control" accept="image/*">
                    <small>Tamanho máximo: 3MB. Formatos: JPG, PNG, GIF</small>
                </div>
                
                <div class="form-check">
                    <input type="checkbox" name="destaque" id="destaque" class="form-check-input">
                    <label for="destaque">Destacar este projeto</label>
                </div>
                
                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" onclick="closeModal()">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Salvar</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Header Section -->
    <header class="portfolio-header animated">
        <div class="header-content">
            <?php if (!empty($usuario['foto_perfil'])): ?>
                <img src="<?= htmlspecialchars($usuario['foto_perfil']) ?>" alt="Profile Photo" class="profile-avatar pulse">
            <?php else: ?>
                <div class="profile-avatar pulse" style="background-color: var(--white); display: flex; align-items: center; justify-content: center;">
                    <i class="fas fa-user" style="font-size: 3rem; color: var(--primary-color);"></i>
                </div>
            <?php endif; ?>
            
            <h1 class="profile-name"><?= htmlspecialchars($usuario['nome']) ?></h1>
            <h2 class="profile-title"><?= htmlspecialchars(ucfirst($usuario['cargo'])) ?></h2>
            
            <div class="social-links">
                <?php while ($rede = $redes_sociais->fetch_assoc()): ?>
                    <a href="<?= htmlspecialchars($rede['url']) ?>" class="social-link" target="_blank">
                        <i class="fab fa-<?= htmlspecialchars($rede['tipo']) ?>"></i>
                    </a>
                <?php endwhile; ?>
            </div>
            
            <a href="#contact" class="contact-btn pulse">Contate-me</a>
        </div>
    </header>

    <!-- Main Content -->
    <div class="container">
        <!-- Mensagens de feedback -->
        <?php if (isset($_SESSION['mensagem_sucesso'])): ?>
            <div class="alert alert-success">
                <?= htmlspecialchars($_SESSION['mensagem_sucesso']); unset($_SESSION['mensagem_sucesso']); ?>
            </div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['mensagem_erro'])): ?>
            <div class="alert alert-danger">
                <?= htmlspecialchars($_SESSION['mensagem_erro']); unset($_SESSION['mensagem_erro']); ?>
            </div>
        <?php endif; ?>

        <!-- About Section -->
        <section id="about" class="section animated">
            <h3 class="section-title">Sobre Mim</h3>
            
            <?php if ($modo_edicao): ?>
                <form method="POST" enctype="multipart/form-data">
                    <div class="form-group">
                        <label for="foto_perfil">Foto de Perfil</label>
                        <input type="file" name="foto_perfil" id="foto_perfil" class="form-control" accept="image/*">
                        <small>Tamanho máximo: 2MB. Formatos: JPG, PNG, GIF</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="nome">Nome Completo*</label>
                        <input type="text" name="nome" id="nome" class="form-control" value="<?= htmlspecialchars($usuario['nome']) ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="email">Email*</label>
                        <input type="email" name="email" id="email" class="form-control" value="<?= htmlspecialchars($usuario['email']) ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="telefone">Telefone</label>
                        <input type="text" name="telefone" id="telefone" class="form-control" value="<?= htmlspecialchars($usuario['telefone'] ?? '') ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="sobre_mim">Sobre Mim*</label>
                        <textarea name="sobre_mim" id="sobre_mim" class="form-control" required><?= htmlspecialchars($usuario['sobre_mim'] ?? '') ?></textarea>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" name="atualizar_perfil" class="btn btn-primary">Salvar Alterações</button>
                    </div>
                </form>
            <?php else: ?>
                <div class="about-text">
                    <p><?= nl2br(htmlspecialchars($usuario['sobre_mim'] ?? '')) ?></p>
                </div>
                
                <div class="info-grid">
                    <div class="info-item">
                        <div class="info-icon">
                            <i class="fas fa-envelope"></i>
                        </div>
                        <div>
                            <h4>Email</h4>
                            <p><?= htmlspecialchars($usuario['email']) ?></p>
                        </div>
                    </div>
                    
                    <div class="info-item">
                        <div class="info-icon">
                            <i class="fas fa-phone"></i>
                        </div>
                        <div>
                            <h4>Telefone</h4>
                            <p><?= !empty($usuario['telefone']) ? htmlspecialchars($usuario['telefone']) : 'Não informado' ?></p>
                        </div>
                    </div>
                    
                    <div class="info-item">
                        <div class="info-icon">
                            <i class="fas fa-briefcase"></i>
                        </div>
                        <div>
                            <h4>Cargo</h4>
                            <p><?= htmlspecialchars(ucfirst($usuario['cargo'])) ?></p>
                        </div>
                    </div>
                    
                    <div class="info-item">
                        <div class="info-icon">
                            <i class="fas fa-map-marker-alt"></i>
                        </div>
                        <div>
                            <h4>Localização</h4>
                            <p>
                                <?= !empty($usuario['bairro']) ? htmlspecialchars($usuario['bairro']) . ', ' : '' ?>
                                <?= !empty($usuario['distrito']) ? htmlspecialchars($usuario['distrito']) . ', ' : '' ?>
                                <?= !empty($usuario['provincia']) ? htmlspecialchars($usuario['provincia']) : '' ?>
                            </p>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </section>

        <!-- Skills Section -->
        <?php if ($configuracoes['mostrar_habilidades']): ?>
        <section id="skills" class="section animated">
            <h3 class="section-title">Habilidades</h3>
            
            <?php if ($modo_edicao): ?>
                <div class="alert alert-info">
                    <p>Edição de habilidades disponível na área administrativa completa.</p>
                </div>
            <?php endif; ?>
            
            <div class="skills-container">
                <?php foreach ($habilidades as $categoria => $items): ?>
                    <div class="skill-category">
                        <h4><?= htmlspecialchars($categoria) ?></h4>
                        
                        <?php foreach ($items as $habilidade): ?>
                            <div class="skill-item">
                                <div class="skill-name">
                                    <span><?= htmlspecialchars($habilidade['nome']) ?></span>
                                    <span><?= $habilidade['nivel'] ?>%</span>
                                </div>
                                <div class="skill-bar">
                                    <div class="skill-progress" style="width: <?= $habilidade['nivel'] ?>%"></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>

        <!-- Experience Section -->
        <?php if ($configuracoes['mostrar_experiencia']): ?>
        <section id="experience" class="section animated">
            <h3 class="section-title">Experiência Profissional</h3>
            
            <?php if ($modo_edicao): ?>
                <div class="alert alert-info">
                    <p>Edição de experiências disponível na área administrativa completa.</p>
                </div>
            <?php endif; ?>
            
            <div class="timeline">
                <?php if ($experiencias->num_rows > 0): ?>
                    <?php while ($experiencia = $experiencias->fetch_assoc()): ?>
                        <div class="timeline-item">
                            <div class="timeline-icon">
                                <i class="fas fa-briefcase"></i>
                            </div>
                            <div class="timeline-content">
                                <div class="timeline-date">
                                    <?= date('m/Y', strtotime($experiencia['data_inicio'])) ?> - 
                                    <?= $experiencia['atual'] ? 'Atual' : date('m/Y', strtotime($experiencia['data_fim'])) ?>
                                </div>
                                <h4 class="timeline-title"><?= htmlspecialchars($experiencia['cargo']) ?></h4>
                                <div class="timeline-company"><?= htmlspecialchars($experiencia['empresa']) ?></div>
                                <?php if (!empty($experiencia['descricao'])): ?>
                                    <p class="timeline-description"><?= nl2br(htmlspecialchars($experiencia['descricao'])) ?></p>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p>Nenhuma experiência profissional cadastrada.</p>
                <?php endif; ?>
            </div>
        </section>
        <?php endif; ?>

        <!-- Portfolio Section -->
        <?php if ($configuracoes['mostrar_portfolio']): ?>
        <section id="portfolio" class="section animated">
            <h3 class="section-title">Portfólio</h3>
            
            <?php if ($modo_edicao): ?>
                <button class="btn btn-primary add-project" onclick="openModal()">
                    <i class="fas fa-plus"></i> Adicionar Projeto
                </button>
            <?php endif; ?>
            
            <div class="portfolio-grid">
                <?php if ($projetos->num_rows > 0): ?>
                    <?php while ($projeto = $projetos->fetch_assoc()): ?>
                        <div class="portfolio-item">
                            <?php if (!empty($projeto['imagem'])): ?>
                                <img src="<?= htmlspecialchars($projeto['imagem']) ?>" alt="<?= htmlspecialchars($projeto['titulo']) ?>" class="portfolio-img">
                            <?php else: ?>
                                <div class="portfolio-img" style="background-color: #eee; display: flex; align-items: center; justify-content: center;">
                                    <i class="fas fa-image" style="font-size: 3rem; color: #aaa;"></i>
                                </div>
                            <?php endif; ?>
                            
                            <div class="portfolio-overlay">
                                <h4 class="portfolio-title"><?= htmlspecialchars($projeto['titulo']) ?></h4>
                                <p class="portfolio-category"><?= htmlspecialchars($projeto['categoria']) ?></p>
                                <?php if (!empty($projeto['url'])): ?>
                                    <a href="<?= htmlspecialchars($projeto['url']) ?>" class="portfolio-link" target="_blank">Ver Projeto</a>
                                <?php endif; ?>
                                
                                <?php if ($modo_edicao): ?>
                                    <div style="margin-top: 1rem; display: flex; gap: 0.5rem;">
                                        <button class="btn btn-sm btn-primary" onclick="editProject(<?= $projeto['id'] ?>, '<?= addslashes($projeto['titulo']) ?>', '<?= addslashes($projeto['descricao']) ?>', '<?= addslashes($projeto['categoria']) ?>', '<?= addslashes($projeto['url']) ?>', <?= $projeto['destaque'] ? 'true' : 'false' ?>)">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button class="btn btn-sm btn-danger" onclick="confirmDelete(<?= $projeto['id'] ?>)">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p>Nenhum projeto cadastrado no portfólio.</p>
                <?php endif; ?>
            </div>
        </section>
        <?php endif; ?>

        <!-- Contact Section -->
        <?php if ($configuracoes['mostrar_contato']): ?>
        <section id="contact" class="section animated">
            <h3 class="section-title">Contato</h3>
            
            <div class="contact-container">
                <div class="contact-info">
                    <div class="info-item">
                        <div class="info-icon">
                            <i class="fas fa-envelope"></i>
                        </div>
                        <div>
                            <h4>Email</h4>
                            <p><?= htmlspecialchars($usuario['email']) ?></p>
                        </div>
                    </div>
                    
                    <div class="info-item">
                        <div class="info-icon">
                            <i class="fas fa-phone"></i>
                        </div>
                        <div>
                            <h4>Telefone</h4>
                            <p><?= !empty($usuario['telefone']) ? htmlspecialchars($usuario['telefone']) : 'Não informado' ?></p>
                        </div>
                    </div>
                    
                    <div class="info-item">
                        <div class="info-icon">
                            <i class="fas fa-map-marker-alt"></i>
                        </div>
                        <div>
                            <h4>Localização</h4>
                            <p>
                                <?= !empty($usuario['bairro']) ? htmlspecialchars($usuario['bairro']) . ', ' : '' ?>
                                <?= !empty($usuario['distrito']) ? htmlspecialchars($usuario['distrito']) . ', ' : '' ?>
                                <?= !empty($usuario['provincia']) ? htmlspecialchars($usuario['provincia']) : '' ?>
                            </p>
                        </div>
                    </div>
                </div>
                
                <div class="contact-form">
                    <form method="POST" id="contactForm">
                        <div class="form-group">
                            <label for="contact_name">Seu Nome*</label>
                            <input type="text" name="name" id="contact_name" class="form-control" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="contact_email">Seu Email*</label>
                            <input type="email" name="email" id="contact_email" class="form-control" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="contact_subject">Assunto*</label>
                            <input type="text" name="subject" id="contact_subject" class="form-control" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="contact_message">Mensagem*</label>
                            <textarea name="message" id="contact_message" class="form-control" required></textarea>
                        </div>
                        
                        <button type="submit" class="btn btn-primary">Enviar Mensagem</button>
                    </form>
                </div>
            </div>
        </section>
        <?php endif; ?>
    </div>

    <!-- Footer -->
    <footer class="portfolio-footer">
        <div class="footer-text">
            <p>&copy; <?= date('Y') ?> <?= htmlspecialchars($usuario['nome']) ?>. Todos os direitos reservados.</p>
        </div>
        
        <div class="social-links">
            <?php $redes_sociais->data_seek(0); // Reset pointer ?>
            <?php while ($rede = $redes_sociais->fetch_assoc()): ?>
                <a href="<?= htmlspecialchars($rede['url']) ?>" class="social-link" target="_blank">
                    <i class="fab fa-<?= htmlspecialchars($rede['tipo']) ?>"></i>
                </a>
            <?php endwhile; ?>
        </div>
        
        <a href="#" class="back-to-top pulse"><i class="fas fa-arrow-up"></i></a>
    </footer>

    <script>
        // Alternar modo de edição
        function toggleEditMode() {
            if (window.location.href.includes('editar')) {
                window.location.href = 'portfolio.php';
            } else {
                window.location.href = 'portfolio.php?editar=1';
            }
        }
        
        // Modal de projetos
        function openModal() {
            document.getElementById('projectModal').style.display = 'flex';
            document.getElementById('modalTitle').textContent = 'Adicionar Projeto';
            document.getElementById('projeto_id').value = '0';
            document.getElementById('projectForm').reset();
        }
        
        function closeModal() {
            document.getElementById('projectModal').style.display = 'none';
        }
        
        function editProject(id, titulo, descricao, categoria, url, destaque) {
            document.getElementById('projectModal').style.display = 'flex';
            document.getElementById('modalTitle').textContent = 'Editar Projeto';
            document.getElementById('projeto_id').value = id;
            document.getElementById('titulo').value = titulo;
            document.getElementById('descricao').value = descricao;
            document.getElementById('categoria').value = categoria;
            document.getElementById('url').value = url;
            document.getElementById('destaque').checked = destaque;
        }
        
        function confirmDelete(id) {
            if (confirm('Tem certeza que deseja excluir este projeto?')) {
                window.location.href = 'portfolio.php?excluir_projeto=' + id;
            }
        }
        
        // Smooth scrolling
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function(e) {
                e.preventDefault();
                
                const targetId = this.getAttribute('href');
                const targetElement = document.querySelector(targetId);
                
                if (targetElement) {
                    window.scrollTo({
                        top: targetElement.offsetTop - 80,
                        behavior: 'smooth'
                    });
                }
            });
        });
        
        // Back to top button
        const backToTop = document.querySelector('.back-to-top');
        if (backToTop) {
            window.addEventListener('scroll', function() {
                if (window.pageYOffset > 300) {
                    backToTop.style.display = 'inline-block';
                } else {
                    backToTop.style.display = 'none';
                }
            });
        }
        
        // Formulário de contato
        document.getElementById('contactForm').addEventListener('submit', function(e) {
            e.preventDefault();
            alert('Mensagem enviada com sucesso! (Simulação)');
            this.reset();
        });
        
        // Animar barras de habilidade quando a seção for visível
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const skillBars = entry.target.querySelectorAll('.skill-progress');
                    skillBars.forEach(bar => {
                        const width = bar.parentElement.previousElementSibling.lastElementChild.textContent;
                        bar.style.width = '0';
                        setTimeout(() => {
                            bar.style.width = width;
                        }, 100);
                    });
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.5 });
        
        const skillsSection = document.getElementById('skills');
        if (skillsSection) {
            observer.observe(skillsSection);
        }
    </script>
</body>
</html>

<?php
// Função para ajustar brilho da cor (usada para gerar cores mais escuras)
function adjustBrightness($hex, $steps) {
    $steps = max(-255, min(255, $steps));
    
    $hex = str_replace('#', '', $hex);
    if (strlen($hex) == 3) {
        $hex = str_repeat(substr($hex, 0, 1), 2) . str_repeat(substr($hex, 1, 1), 2) . str_repeat(substr($hex, 2, 1), 2);
    }
    
    $r = hexdec(substr($hex, 0, 2));
    $g = hexdec(substr($hex, 2, 2));
    $b = hexdec(substr($hex, 4, 2));
    
    $r = max(0, min(255, $r + $steps));
    $g = max(0, min(255, $g + $steps));
    $b = max(0, min(255, $b + $steps));
    
    $r_hex = str_pad(dechex($r), 2, '0', STR_PAD_LEFT);
    $g_hex = str_pad(dechex($g), 2, '0', STR_PAD_LEFT);
    $b_hex = str_pad(dechex($b), 2, '0', STR_PAD_LEFT);
    
    return '#' . $r_hex . $g_hex . $b_hex;
}
?>