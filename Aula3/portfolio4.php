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

// Carregar dados do portfólio
$portfolio_data = [
    'sobre_mim' => [],
    'habilidades' => [
        'tecnicas' => [],
        'profissionais' => [],
        'idiomas' => []
    ],
    'experiencia' => [
        'atual' => null,
        'anteriores' => [],
        'primeira' => null
    ],
    'formacao' => [],
    'areas_atuacao' => [],
    'desportos' => [],
    'hobbies' => [],
    'contato' => [],
    'projetos' => [],
    'redes_sociais' => []
];

// Carregar habilidades
$query_habilidades = "SELECT * FROM habilidades WHERE usuario_id = ? ORDER BY categoria, ordem";
$stmt_habilidades = $mysqli->prepare($query_habilidades);
$stmt_habilidades->bind_param("i", $usuario_id);
$stmt_habilidades->execute();
$habilidades_result = $stmt_habilidades->get_result();

while ($habilidade = $habilidades_result->fetch_assoc()) {
    $portfolio_data['habilidades'][$habilidade['categoria']][] = $habilidade;
}

// Carregar experiências profissionais
$query_experiencias = "SELECT * FROM experiencias WHERE usuario_id = ? ORDER BY data_inicio DESC";
$stmt_experiencias = $mysqli->prepare($query_experiencias);
$stmt_experiencias->bind_param("i", $usuario_id);
$stmt_experiencias->execute();
$experiencias_result = $stmt_experiencias->get_result();
$experiencias = [];

while ($exp = $experiencias_result->fetch_assoc()) {
    $experiencias[] = $exp;
}

// Organizar experiências
if (count($experiencias) > 0) {
    $portfolio_data['experiencia']['atual'] = $experiencias[0];
    
    if (count($experiencias) > 1) {
        $portfolio_data['experiencia']['anteriores'] = array_slice($experiencias, 1, -1);
        $portfolio_data['experiencia']['primeira'] = end($experiencias);
    }
}

// Carregar formação acadêmica
$query_formacao = "SELECT * FROM formacao WHERE usuario_id = ? ORDER BY data_conclusao DESC";
$stmt_formacao = $mysqli->prepare($query_formacao);
$stmt_formacao->bind_param("i", $usuario_id);
$stmt_formacao->execute();
$formacao_result = $stmt_formacao->get_result();

while ($form = $formacao_result->fetch_assoc()) {
    $portfolio_data['formacao'][] = $form;
}

// Carregar áreas de atuação
$query_areas = "SELECT * FROM areas_atuacao WHERE usuario_id = ?";
$stmt_areas = $mysqli->prepare($query_areas);
$stmt_areas->bind_param("i", $usuario_id);
$stmt_areas->execute();
$areas_result = $stmt_areas->get_result();

while ($area = $areas_result->fetch_assoc()) {
    $portfolio_data['areas_atuacao'][] = $area;
}

// Carregar desportos
$query_desportos = "SELECT * FROM desportos WHERE usuario_id = ?";
$stmt_desportos = $mysqli->prepare($query_desportos);
$stmt_desportos->bind_param("i", $usuario_id);
$stmt_desportos->execute();
$desportos_result = $stmt_desportos->get_result();

while ($desporto = $desportos_result->fetch_assoc()) {
    $portfolio_data['desportos'][] = $desporto;
}

// Carregar hobbies
$query_hobbies = "SELECT * FROM hobbies WHERE usuario_id = ?";
$stmt_hobbies = $mysqli->prepare($query_hobbies);
$stmt_hobbies->bind_param("i", $usuario_id);
$stmt_hobbies->execute();
$hobbies_result = $stmt_hobbies->get_result();

while ($hobby = $hobbies_result->fetch_assoc()) {
    $portfolio_data['hobbies'][] = $hobby;
}

// Carregar redes sociais
$query_redes = "SELECT * FROM redes_sociais WHERE usuario_id = ?";
$stmt_redes = $mysqli->prepare($query_redes);
$stmt_redes->bind_param("i", $usuario_id);
$stmt_redes->execute();
$redes_result = $stmt_redes->get_result();

while ($rede = $redes_result->fetch_assoc()) {
    $portfolio_data['redes_sociais'][] = $rede;
}

// Carregar projetos
$query_projetos = "SELECT * FROM projetos WHERE usuario_id = ? ORDER BY destaque DESC, data_criacao DESC";
$stmt_projetos = $mysqli->prepare($query_projetos);
$stmt_projetos->bind_param("i", $usuario_id);
$stmt_projetos->execute();
$projetos_result = $stmt_projetos->get_result();

while ($projeto = $projetos_result->fetch_assoc()) {
    $portfolio_data['projetos'][] = $projeto;
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portfólio - <?= htmlspecialchars($usuario['nome']) ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-blue: #1a73e8;
            --dark-blue: #0d47a1;
            --light-blue: #e8f4fd;
            --white: #ffffff;
            --light-gray: #f8f9fa;
            --text-dark: #333333;
            --text-light: #777777;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            color: var(--text-dark);
            background-color: var(--white);
            line-height: 1.6;
        }
        
        /* Cabeçalho */
        .header {
            background-color: var(--primary-blue);
            color: var(--white);
            padding: 3rem 0;
            margin-bottom: 2rem;
            background: linear-gradient(135deg, var(--primary-blue), var(--dark-blue));
        }
        
        .profile-img {
            width: 180px;
            height: 180px;
            object-fit: cover;
            border-radius: 50%;
            border: 5px solid var(--white);
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.2);
        }
        
        .profile-name {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
            text-shadow: 1px 1px 3px rgba(0, 0, 0, 0.2);
        }
        
        .profile-title {
            font-size: 1.2rem;
            opacity: 0.9;
            margin-bottom: 1.5rem;
        }
        
        .social-icons a {
            color: var(--white);
            font-size: 1.5rem;
            margin: 0 0.5rem;
            transition: all 0.3s ease;
            display: inline-block;
        }
        
        .social-icons a:hover {
            color: var(--light-blue);
            transform: translateY(-3px) scale(1.1);
        }
        
        /* Seções */
        .section {
            padding: 4rem 0;
            border-bottom: 1px solid rgba(0, 0, 0, 0.05);
        }
        
        .section-title {
            color: var(--primary-blue);
            font-weight: 700;
            margin-bottom: 2rem;
            position: relative;
            padding-bottom: 0.5rem;
        }
        
        .section-title:after {
            content: '';
            position: absolute;
            left: 0;
            bottom: 0;
            width: 60px;
            height: 4px;
            background-color: var(--primary-blue);
            border-radius: 2px;
        }
        
        /* Sobre Mim */
        .about-text {
            font-size: 1.1rem;
            color: var(--text-dark);
        }
        
        /* Habilidades */
        .skill-item {
            margin-bottom: 1.5rem;
        }
        
        .skill-name {
            margin-bottom: 0.5rem;
            font-weight: 600;
            display: flex;
            justify-content: space-between;
        }
        
        .skill-bar {
            height: 10px;
            background-color: var(--light-gray);
            border-radius: 5px;
            overflow: hidden;
        }
        
        .skill-progress {
            height: 100%;
            background-color: var(--primary-blue);
            border-radius: 5px;
            transition: width 1.5s ease-in-out;
        }
        
        /* Experiência */
        .experience-item {
            margin-bottom: 2.5rem;
            padding-bottom: 1.5rem;
            border-bottom: 1px dashed var(--light-gray);
            position: relative;
            padding-left: 2rem;
        }
        
        .experience-item:before {
            content: '';
            position: absolute;
            left: 0;
            top: 0.5rem;
            width: 15px;
            height: 15px;
            border-radius: 50%;
            background-color: var(--primary-blue);
        }
        
        .experience-item:last-child {
            border-bottom: none;
            margin-bottom: 0;
            padding-bottom: 0;
        }
        
        .experience-title {
            font-weight: 600;
            color: var(--primary-blue);
            margin-bottom: 0.25rem;
        }
        
        .experience-company {
            font-weight: 600;
            margin-bottom: 0.25rem;
        }
        
        .experience-period {
            color: var(--text-light);
            font-size: 0.9rem;
            margin-bottom: 0.5rem;
            display: inline-block;
            background-color: var(--light-blue);
            padding: 0.2rem 0.8rem;
            border-radius: 20px;
        }
        
        .experience-description {
            line-height: 1.7;
        }
        
        /* Formação */
        .education-item {
            margin-bottom: 2rem;
            padding-bottom: 1.5rem;
            border-bottom: 1px dashed var(--light-gray);
        }
        
        .education-item:last-child {
            border-bottom: none;
        }
        
        .education-degree {
            font-weight: 600;
            color: var(--primary-blue);
            margin-bottom: 0.25rem;
        }
        
        .education-institution {
            font-weight: 600;
            margin-bottom: 0.25rem;
        }
        
        .education-period {
            color: var(--text-light);
            font-size: 0.9rem;
            margin-bottom: 0.5rem;
        }
        
        /* Áreas de Atuação */
        .areas-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
        }
        
        .area-card {
            background-color: var(--white);
            padding: 2rem;
            border-radius: 8px;
            text-align: center;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
            border: 1px solid rgba(0, 0, 0, 0.05);
        }
        
        .area-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
        }
        
        .area-icon {
            font-size: 2.5rem;
            color: var(--primary-blue);
            margin-bottom: 1rem;
        }
        
        .area-title {
            font-weight: 600;
            margin-bottom: 0.5rem;
        }
        
        /* Projetos */
        .project-card {
            border: none;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
            margin-bottom: 1.5rem;
            height: 100%;
            background-color: var(--white);
            border: 1px solid rgba(0, 0, 0, 0.05);
        }
        
        .project-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
        }
        
        .project-img {
            height: 200px;
            object-fit: cover;
            width: 100%;
        }
        
        .project-img-placeholder {
            height: 200px;
            display: flex;
            align-items: center;
            justify-content: center;
            background-color: var(--light-blue);
            color: var(--primary-blue);
        }
        
        .project-body {
            padding: 1.5rem;
        }
        
        .project-title {
            font-weight: 600;
            color: var(--primary-blue);
            margin-bottom: 0.5rem;
        }
        
        .project-category {
            font-size: 0.9rem;
            color: var(--text-light);
            margin-bottom: 0.75rem;
            display: inline-block;
            background-color: var(--light-blue);
            padding: 0.2rem 0.8rem;
            border-radius: 20px;
        }
        
        /* Contato */
        .contact-info {
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
        }
        
        .contact-icon {
            color: var(--primary-blue);
            font-size: 1.5rem;
            margin-right: 1rem;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background-color: var(--light-blue);
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        /* Rodapé */
        .footer {
            background-color: var(--primary-blue);
            color: var(--white);
            padding: 3rem 0;
            text-align: center;
            background: linear-gradient(135deg, var(--primary-blue), var(--dark-blue));
        }
        
        .footer-links a {
            color: var(--white);
            margin: 0 1rem;
            text-decoration: none;
            transition: all 0.3s ease;
        }
        
        .footer-links a:hover {
            color: var(--light-blue);
            text-decoration: underline;
        }
        
        /* Responsividade */
        @media (max-width: 768px) {
            .profile-img {
                width: 150px;
                height: 150px;
                margin-bottom: 1.5rem;
            }
            
            .profile-name {
                font-size: 2rem;
                text-align: center;
            }
            
            .profile-title {
                text-align: center;
            }
            
            .social-icons {
                justify-content: center;
            }
            
            .section {
                padding: 3rem 0;
            }
        }
    </style>
</head>
<body>
    <!-- Cabeçalho -->
    <header class="header">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-4 text-center text-md-start mb-4 mb-md-0">
                    <?php if (!empty($usuario['foto_perfil'])): ?>
                        <img src="<?= htmlspecialchars($usuario['foto_perfil']) ?>" class="profile-img" alt="Foto de Perfil">
                    <?php else: ?>
                        <div class="profile-img d-inline-flex align-items-center justify-content-center bg-light">
                            <i class="fas fa-user fa-4x text-muted"></i>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="col-md-8 text-center text-md-start">
                    <h1 class="profile-name"><?= htmlspecialchars($usuario['nome']) ?></h1>
                    <p class="profile-title"><?= htmlspecialchars($usuario['cargo'] ?? 'Profissional') ?></p>
                    
                    <div class="social-icons">
                        <?php foreach ($portfolio_data['redes_sociais'] as $rede): ?>
                            <?php if ($rede['tipo'] === 'linkedin'): ?>
                                <a href="<?= htmlspecialchars($rede['url']) ?>" target="_blank" title="LinkedIn"><i class="fab fa-linkedin"></i></a>
                            <?php elseif ($rede['tipo'] === 'github'): ?>
                                <a href="<?= htmlspecialchars($rede['url']) ?>" target="_blank" title="GitHub"><i class="fab fa-github"></i></a>
                            <?php elseif ($rede['tipo'] === 'facebook'): ?>
                                <a href="<?= htmlspecialchars($rede['url']) ?>" target="_blank" title="Facebook"><i class="fab fa-facebook"></i></a>
                            <?php elseif ($rede['tipo'] === 'instagram'): ?>
                                <a href="<?= htmlspecialchars($rede['url']) ?>" target="_blank" title="Instagram"><i class="fab fa-instagram"></i></a>
                            <?php elseif ($rede['tipo'] === 'twitter'): ?>
                                <a href="<?= htmlspecialchars($rede['url']) ?>" target="_blank" title="Twitter"><i class="fab fa-twitter"></i></a>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <main class="container">
        <!-- Sobre Mim -->
        <section class="section">
            <div class="row">
                <div class="col-lg-8">
                    <h2 class="section-title">Sobre Mim</h2>
                    <p class="about-text"><?= nl2br(htmlspecialchars($usuario['sobre_mim'] ?? 'Informe um pouco sobre você na edição do seu portfólio.')) ?></p>
                </div>
                <div class="col-lg-4">
                    <h2 class="section-title">Contato</h2>
                    <div class="contact-info">
                        <div class="contact-icon">
                            <i class="fas fa-envelope"></i>
                        </div>
                        <p><?= htmlspecialchars($usuario['email']) ?></p>
                    </div>
                    <?php if (!empty($usuario['telefone'])): ?>
                        <div class="contact-info">
                            <div class="contact-icon">
                                <i class="fas fa-phone"></i>
                            </div>
                            <p><?= htmlspecialchars($usuario['telefone']) ?></p>
                        </div>
                    <?php endif; ?>
                    <?php if (!empty($usuario['pais'])): ?>
                        <div class="contact-info">
                            <div class="contact-icon">
                                <i class="fas fa-map-marker-alt"></i>
                            </div>
                            <p>
                                <?= htmlspecialchars($usuario['pais']) ?>
                                <?= !empty($usuario['provincia']) ? ', ' . htmlspecialchars($usuario['provincia']) : '' ?>
                                <?= !empty($usuario['distrito']) ? ', ' . htmlspecialchars($usuario['distrito']) : '' ?>
                                <?= !empty($usuario['bairro']) ? ', ' . htmlspecialchars($usuario['bairro']) : '' ?>
                            </p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </section>

        <!-- Habilidades -->
        <section class="section">
            <h2 class="section-title">Minhas Habilidades</h2>
            
            <!-- Habilidades Técnicas -->
            <h4 class="mt-4 mb-3" style="color: var(--primary-blue);"><i class="fas fa-code me-2"></i>Técnicas</h4>
            <div class="row">
                <?php foreach ($portfolio_data['habilidades']['tecnicas'] as $habilidade): ?>
                    <div class="col-md-6 skill-item">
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
            
            <!-- Habilidades Profissionais -->
            <h4 class="mt-5 mb-3" style="color: var(--primary-blue);"><i class="fas fa-briefcase me-2"></i>Profissionais</h4>
            <div class="row">
                <?php foreach ($portfolio_data['habilidades']['profissionais'] as $habilidade): ?>
                    <div class="col-md-6 skill-item">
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
            
            <!-- Idiomas -->
            <h4 class="mt-5 mb-3" style="color: var(--primary-blue);"><i class="fas fa-language me-2"></i>Idiomas</h4>
            <div class="row">
                <?php foreach ($portfolio_data['habilidades']['idiomas'] as $habilidade): ?>
                    <div class="col-md-6 skill-item">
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
        </section>

        <!-- Experiência Profissional -->
        <section class="section">
            <h2 class="section-title">Experiência Profissional</h2>
            
            <!-- Experiência Atual -->
            <?php if (!empty($portfolio_data['experiencia']['atual'])): ?>
                <div class="experience-item">
                    <h4 class="experience-title"><?= htmlspecialchars($portfolio_data['experiencia']['atual']['cargo']) ?></h4>
                    <h5 class="experience-company"><?= htmlspecialchars($portfolio_data['experiencia']['atual']['empresa']) ?></h5>
                    <span class="experience-period">
                        <?= date('M/Y', strtotime($portfolio_data['experiencia']['atual']['data_inicio'])) ?> - Atual
                    </span>
                    <p class="experience-description"><?= nl2br(htmlspecialchars($portfolio_data['experiencia']['atual']['descricao'])) ?></p>
                </div>
            <?php endif; ?>
            
            <!-- Experiências Anteriores -->
            <?php foreach ($portfolio_data['experiencia']['anteriores'] as $experiencia): ?>
                <div class="experience-item">
                    <h4 class="experience-title"><?= htmlspecialchars($experiencia['cargo']) ?></h4>
                    <h5 class="experience-company"><?= htmlspecialchars($experiencia['empresa']) ?></h5>
                    <span class="experience-period">
                        <?= date('M/Y', strtotime($experiencia['data_inicio'])) ?> - <?= date('M/Y', strtotime($experiencia['data_fim'])) ?>
                    </span>
                    <p class="experience-description"><?= nl2br(htmlspecialchars($experiencia['descricao'])) ?></p>
                </div>
            <?php endforeach; ?>
            
            <!-- Primeira Experiência -->
            <?php if (!empty($portfolio_data['experiencia']['primeira'])): ?>
                <div class="experience-item">
                    <h4 class="experience-title"><?= htmlspecialchars($portfolio_data['experiencia']['primeira']['cargo']) ?></h4>
                    <h5 class="experience-company"><?= htmlspecialchars($portfolio_data['experiencia']['primeira']['empresa']) ?></h5>
                    <span class="experience-period">
                        <?= date('M/Y', strtotime($portfolio_data['experiencia']['primeira']['data_inicio'])) ?> - <?= date('M/Y', strtotime($portfolio_data['experiencia']['primeira']['data_fim'])) ?>
                    </span>
                    <p class="experience-description"><?= nl2br(htmlspecialchars($portfolio_data['experiencia']['primeira']['descricao'])) ?></p>
                </div>
            <?php endif; ?>
        </section>

        <!-- Formação Acadêmica -->
        <section class="section">
            <h2 class="section-title">Formação Acadêmica</h2>
            
            <?php foreach ($portfolio_data['formacao'] as $formacao): ?>
                <div class="education-item">
                    <h4 class="education-degree"><?= htmlspecialchars($formacao['curso']) ?></h4>
                    <h5 class="education-institution"><?= htmlspecialchars($formacao['instituicao']) ?></h5>
                    <p class="education-period">
                        <?= date('Y', strtotime($formacao['data_inicio'])) ?> - <?= date('Y', strtotime($formacao['data_conclusao'])) ?>
                        <?php if (!empty($formacao['media'])): ?>
                            | Média: <?= htmlspecialchars($formacao['media']) ?>
                        <?php endif; ?>
                    </p>
                </div>
            <?php endforeach; ?>
        </section>

        <!-- Áreas de Atuação -->
        <section class="section">
            <h2 class="section-title">Áreas de Atuação</h2>
            <div class="areas-grid">
                <div class="area-card">
                    <div class="area-icon">
                        <i class="fas fa-briefcase"></i>
                    </div>
                    <h5 class="area-title">Atual</h5>
                    <p>
                        <?php 
                        $area_atual = array_values(array_filter($portfolio_data['areas_atuacao'], function($a) { return $a['tipo'] === 'atual'; }));
                        echo !empty($area_atual) ? htmlspecialchars($area_atual[0]['area']) : 'Não informado';
                        ?>
                    </p>
                </div>
                
                <div class="area-card">
                    <div class="area-icon">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <h5 class="area-title">Mais Experiência</h5>
                    <p>
                        <?php 
                        $area_experiencia = array_values(array_filter($portfolio_data['areas_atuacao'], function($a) { return $a['tipo'] === 'experiencia'; }));
                        echo !empty($area_experiencia) ? htmlspecialchars($area_experiencia[0]['area']) : 'Não informado';
                        ?>
                    </p>
                </div>
                
                <div class="area-card">
                    <div class="area-icon">
                        <i class="fas fa-lightbulb"></i>
                    </div>
                    <h5 class="area-title">Sem Formação</h5>
                    <ul class="list-unstyled">
                        <?php 
                        $areas_sem_formacao = array_values(array_filter($portfolio_data['areas_atuacao'], function($a) { return $a['tipo'] === 'sem_formacao'; }));
                        if (!empty($areas_sem_formacao)) {
                            foreach ($areas_sem_formacao as $area) {
                                echo '<li>' . htmlspecialchars($area['area']) . '</li>';
                            }
                        } else {
                            echo '<li>Nenhuma área informada</li>';
                        }
                        ?>
                    </ul>
                </div>
            </div>
        </section>

        <!-- Desportos e Hobbies -->
        <section class="section">
            <h2 class="section-title">Interesses Pessoais</h2>
            <div class="row">
                <div class="col-md-6 mb-4 mb-md-0">
                    <div class="card h-100 border-0 shadow-sm">
                        <div class="card-body">
                            <h4 class="text-center mb-4" style="color: var(--primary-blue);">
                                <i class="fas fa-running me-2"></i>Desportos
                            </h4>
                            <ul class="list-unstyled">
                                <?php if (!empty($portfolio_data['desportos'])): ?>
                                    <?php foreach ($portfolio_data['desportos'] as $desporto): ?>
                                        <li class="mb-2">
                                            <i class="fas fa-check-circle me-2" style="color: var(--primary-blue);"></i>
                                            <?= htmlspecialchars($desporto['desporto']) ?>
                                        </li>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <li class="text-muted">Nenhum desporto informado</li>
                                <?php endif; ?>
                            </ul>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <div class="card h-100 border-0 shadow-sm">
                        <div class="card-body">
                            <h4 class="text-center mb-4" style="color: var(--primary-blue);">
                                <i class="fas fa-heart me-2"></i>Hobbies
                            </h4>
                            <ul class="list-unstyled">
                                <?php if (!empty($portfolio_data['hobbies'])): ?>
                                    <?php foreach ($portfolio_data['hobbies'] as $hobby): ?>
                                        <li class="mb-2">
                                            <i class="fas fa-check-circle me-2" style="color: var(--primary-blue);"></i>
                                            <?= htmlspecialchars($hobby['hobby']) ?>
                                        </li>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <li class="text-muted">Nenhum hobby informado</li>
                                <?php endif; ?>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Projetos -->
        <section class="section">
            <h2 class="section-title">Projetos Realizados</h2>
            <div class="row">
                <?php if (!empty($portfolio_data['projetos'])): ?>
                    <?php foreach ($portfolio_data['projetos'] as $projeto): ?>
                        <div class="col-lg-4 col-md-6 mb-4">
                            <div class="project-card">
                                <?php if (!empty($projeto['imagem'])): ?>
                                    <img src="<?= htmlspecialchars($projeto['imagem']) ?>" class="project-img" alt="<?= htmlspecialchars($projeto['titulo']) ?>">
                                <?php else: ?>
                                    <div class="project-img-placeholder">
                                        <i class="fas fa-image fa-3x"></i>
                                    </div>
                                <?php endif; ?>
                                <div class="project-body">
                                    <h5 class="project-title"><?= htmlspecialchars($projeto['titulo']) ?></h5>
                                    <span class="project-category"><?= htmlspecialchars($projeto['categoria']) ?></span>
                                    <p><?= nl2br(htmlspecialchars($projeto['descricao'])) ?></p>
                                    <?php if (!empty($projeto['url'])): ?>
                                        <a href="<?= htmlspecialchars($projeto['url']) ?>" target="_blank" class="btn btn-sm btn-outline-primary">
                                            Ver Projeto <i class="fas fa-external-link-alt ms-1"></i>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="col-12">
                        <p class="text-muted">Nenhum projeto cadastrado ainda.</p>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    </main>

    <!-- Rodapé -->
    <footer class="footer">
        <div class="container">
            <h3 class="mb-3"><?= htmlspecialchars($usuario['nome']) ?></h3>
            <div class="footer-links mb-4">
                <a href="#sobre">Sobre</a>
                <a href="#habilidades">Habilidades</a>
                <a href="#experiencia">Experiência</a>
                <a href="#projetos">Projetos</a>
                <a href="#contato">Contato</a>
            </div>
            <div class="social-icons mb-4">
                <?php foreach ($portfolio_data['redes_sociais'] as $rede): ?>
                    <?php if ($rede['tipo'] === 'linkedin'): ?>
                        <a href="<?= htmlspecialchars($rede['url']) ?>" target="_blank"><i class="fab fa-linkedin"></i></a>
                    <?php elseif ($rede['tipo'] === 'github'): ?>
                        <a href="<?= htmlspecialchars($rede['url']) ?>" target="_blank"><i class="fab fa-github"></i></a>
                    <?php elseif ($rede['tipo'] === 'facebook'): ?>
                        <a href="<?= htmlspecialchars($rede['url']) ?>" target="_blank"><i class="fab fa-facebook"></i></a>
                    <?php elseif ($rede['tipo'] === 'instagram'): ?>
                        <a href="<?= htmlspecialchars($rede['url']) ?>" target="_blank"><i class="fab fa-instagram"></i></a>
                    <?php elseif ($rede['tipo'] === 'twitter'): ?>
                        <a href="<?= htmlspecialchars($rede['url']) ?>" target="_blank"><i class="fab fa-twitter"></i></a>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
            <p class="mb-0">© <?= date('Y') ?> Todos os direitos reservados.</p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Animar barras de habilidades quando a seção for visualizada
        document.addEventListener('DOMContentLoaded', function() {
            const animateSkillBars = () => {
                const skillBars = document.querySelectorAll('.skill-progress');
                
                skillBars.forEach(bar => {
                    const width = bar.style.width;
                    bar.style.width = '0';
                    
                    const observer = new IntersectionObserver((entries) => {
                        entries.forEach(entry => {
                            if (entry.isIntersecting) {
                                setTimeout(() => {
                                    entry.target.style.width = width;
                                }, 200);
                                observer.unobserve(entry.target);
                            }
                        });
                    });
                    
                    observer.observe(bar);
                });
            };
            
            animateSkillBars();
            
            // Suavizar rolagem para links âncora
            document.querySelectorAll('a[href^="#"]').forEach(anchor => {
                anchor.addEventListener('click', function(e) {
                    e.preventDefault();
                    
                    const targetId = this.getAttribute('href');
                    if (targetId === '#') return;
                    
                    const targetElement = document.querySelector(targetId);
                    if (targetElement) {
                        window.scrollTo({
                            top: targetElement.offsetTop - 80,
                            behavior: 'smooth'
                        });
                    }
                });
            });
        });
    </script>
</body>
</html>