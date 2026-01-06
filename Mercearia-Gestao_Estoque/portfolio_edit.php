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

// Carregar todos os dados do portfólio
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

// Processar formulário de atualização
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verificar qual seção está sendo atualizada
    $section = $_POST['section'] ?? '';
    
    try {
        $mysqli->begin_transaction();
        
        switch ($section) {
            case 'sobre_mim':
                // Processar atualização dos dados básicos
                $nome = $mysqli->real_escape_string($_POST['nome']);
                $apelido = $mysqli->real_escape_string($_POST['apelido']);
                $data_nascimento = $mysqli->real_escape_string($_POST['data_nascimento']);
                $sobre = $mysqli->real_escape_string($_POST['sobre']);
                
                // Processar foto de perfil
                $foto_perfil = $usuario['foto_perfil'];
                if (isset($_FILES['foto_perfil']) && $_FILES['foto_perfil']['error'] === UPLOAD_ERR_OK) {
                    $foto_perfil = uploadFotoPerfil($_FILES['foto_perfil'], $usuario_id, $foto_perfil);
                }
                
                $query = "UPDATE usuarios SET 
                         nome = ?, 
                         apelido = ?, 
                         data_nascimento = ?, 
                         sobre_mim = ?,
                         foto_perfil = ?,
                         data_atualizacao = NOW() 
                         WHERE id = ?";
                
                $stmt = $mysqli->prepare($query);
                $stmt->bind_param("sssssi", $nome, $apelido, $data_nascimento, $sobre, $foto_perfil, $usuario_id);
                $stmt->execute();
                
                $_SESSION['mensagem_sucesso'] = "Dados pessoais atualizados com sucesso!";
                break;
                
            case 'habilidades':
                // Processar habilidades
                processarHabilidades($mysqli, $usuario_id, $_POST);
                $_SESSION['mensagem_sucesso'] = "Habilidades atualizadas com sucesso!";
                break;
                
            case 'experiencia':
                // Processar experiências
                processarExperiencias($mysqli, $usuario_id, $_POST);
                $_SESSION['mensagem_sucesso'] = "Experiências profissionais atualizadas com sucesso!";
                break;
                
            case 'formacao':
                // Processar formação
                processarFormacao($mysqli, $usuario_id, $_POST);
                $_SESSION['mensagem_sucesso'] = "Formação acadêmica atualizada com sucesso!";
                break;
                
            case 'areas_atuacao':
                // Processar áreas de atuação
                processarAreasAtuacao($mysqli, $usuario_id, $_POST);
                $_SESSION['mensagem_sucesso'] = "Áreas de atuação atualizadas com sucesso!";
                break;
                
            case 'desportos_hobbies':
                // Processar desportos e hobbies
                processarDesportosHobbies($mysqli, $usuario_id, $_POST);
                $_SESSION['mensagem_sucesso'] = "Desportos e hobbies atualizados com sucesso!";
                break;
                
            case 'contato':
                // Processar contato
                processarContato($mysqli, $usuario_id, $_POST);
                $_SESSION['mensagem_sucesso'] = "Informações de contato atualizadas com sucesso!";
                break;
                
            case 'projetos':
                // Processar projetos
                processarProjetos($mysqli, $usuario_id, $_POST, $_FILES);
                $_SESSION['mensagem_sucesso'] = "Projetos atualizados com sucesso!";
                break;
        }
        
        $mysqli->commit();
        header("Location: portfolio_edit.php");
        exit();
        
    } catch (Exception $e) {
        $mysqli->rollback();
        $_SESSION['mensagem_erro'] = "Erro ao atualizar: " . $e->getMessage();
        header("Location: portfolio_edit.php");
        exit();
    }
}

// Funções auxiliares para processamento dos dados
function uploadFotoPerfil($file, $usuario_id, $foto_atual) {
    $upload_dir = 'uploads/perfil/';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }
    
    $extensao = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $nome_arquivo = 'perfil_' . $usuario_id . '_' . time() . '.' . $extensao;
    $caminho_completo = $upload_dir . $nome_arquivo;
    
    if (move_uploaded_file($file['tmp_name'], $caminho_completo)) {
        if ($foto_atual && file_exists($foto_atual)) {
            unlink($foto_atual);
        }
        return $caminho_completo;
    }
    
    return $foto_atual;
}

/*
function processarHabilidades($mysqli, $usuario_id, $post_data) {
    // Limpar habilidades existentes
    $query_delete = "DELETE FROM habilidades WHERE usuario_id = ?";
    $stmt_delete = $mysqli->prepare($query_delete);
    $stmt_delete->bind_param("i", $usuario_id);
    $stmt_delete->execute();
    
    // Inserir novas habilidades
    if (!empty($post_data['habilidades'])) {
        $query_insert = "INSERT INTO habilidades 
                        (usuario_id, nome, categoria, nivel, destaque, ordem) 
                        VALUES (?, ?, ?, ?, ?, ?)";
        $stmt_insert = $mysqli->prepare($query_insert);
        
        foreach ($post_data['habilidades'] as $categoria => $habilidades) {
            $ordem = 0;
            foreach ($habilidades as $hab) {
                if (!empty($hab['nome'])) {
                    $stmt_insert->bind_param(
                        "issdii",
                        $usuario_id,
                        $hab['nome'],
                        $categoria,
                        $hab['nivel'],
                        $hab['destaque'] ?? 0,
                        $ordem++
                    );
                    $stmt_insert->execute();
                }
            }
        }
    }
}
    */

function processarHabilidades($mysqli, $usuario_id, $post_data) {
    // Limpar habilidades existentes
    $query_delete = "DELETE FROM habilidades WHERE usuario_id = ?";
    $stmt_delete = $mysqli->prepare($query_delete);
    $stmt_delete->bind_param("i", $usuario_id);
    $stmt_delete->execute();
    
    // Inserir novas habilidades
    if (!empty($post_data['habilidades'])) {
        $query_insert = "INSERT INTO habilidades 
                        (usuario_id, nome, categoria, nivel, destaque, ordem) 
                        VALUES (?, ?, ?, ?, ?, ?)";
        $stmt_insert = $mysqli->prepare($query_insert);
        
        foreach ($post_data['habilidades'] as $categoria => $habilidades) {
            $ordem = 0;
            foreach ($habilidades as $hab) {
                if (!empty($hab['nome'])) {
                    $params = [
                        $usuario_id,
                        $hab['nome'],
                        $categoria,
                        $hab['nivel'],
                        isset($hab['destaque']) ? 1 : 0,
                        $ordem++
                    ];
                    
                    $types = "issdii";
                    $stmt_insert->bind_param($types, ...$params);
                    $stmt_insert->execute();
                }
            }
        }
    }
}



function processarExperiencias($mysqli, $usuario_id, $post_data) {
    // Limpar experiências existentes
    $query_delete = "DELETE FROM experiencias WHERE usuario_id = ?";
    $stmt_delete = $mysqli->prepare($query_delete);
    $stmt_delete->bind_param("i", $usuario_id);
    $stmt_delete->execute();
    


    // Inserir novas experiências
    $query_insert = "INSERT INTO experiencias 
                    (usuario_id, cargo, empresa, data_inicio, data_fim, atual, descricao) 
                    VALUES (?, ?, ?, ?, ?, ?, ?)";
    $stmt_insert = $mysqli->prepare($query_insert);
    
    // Experiência atual
    if (!empty($post_data['empresa_atual'])) {
        $atual = 1;
        $data_fim = null;
        
        $stmt_insert->bind_param(
            "issssis",
            $usuario_id,
            $post_data['cargo_atual'],
            $post_data['empresa_atual'],
            $post_data['inicio_atual'],
            $data_fim,
            $atual,
            $post_data['descricao_atual']
        );
        $stmt_insert->execute();
    }
    



    // Experiências anteriores
    if (!empty($post_data['empresas_anteriores'])) {
        $atual = 0;
        foreach ($post_data['empresas_anteriores'] as $index => $empresa) {
            if (!empty($empresa)) {
                $stmt_insert->bind_param(
                    "issssis",
                    $usuario_id,
                    $post_data['cargos_anteriores'][$index],
                    $empresa,
                    $post_data['inicios_anteriores'][$index],
                    $post_data['fins_anteriores'][$index],
                    $atual,
                    $post_data['descricoes_anteriores'][$index]
                );
                $stmt_insert->execute();
            }
        }
    }
    

    
    
    // Primeira experiência
    if (!empty($post_data['primeira_empresa'])) {
        $atual = 0;
        
        $stmt_insert->bind_param(
            "issssis",
            $usuario_id,
            $post_data['primeiro_cargo'],
            $post_data['primeira_empresa'],
            $post_data['inicio_primeira'],
            $post_data['fim_primeira'],
            $atual,
            $post_data['descricao_primeira']
        );
        $stmt_insert->execute();
    }
}

function processarFormacao($mysqli, $usuario_id, $post_data) {
    // Limpar formação existente
    $query_delete = "DELETE FROM formacao WHERE usuario_id = ?";
    $stmt_delete = $mysqli->prepare($query_delete);
    $stmt_delete->bind_param("i", $usuario_id);
    $stmt_delete->execute();
    
    // Inserir nova formação
    if (!empty($post_data['instituicoes'])) {
        $query_insert = "INSERT INTO formacao 
                        (usuario_id, instituicao, nivel, curso, data_inicio, data_conclusao, media, duracao) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt_insert = $mysqli->prepare($query_insert);
        
        foreach ($post_data['instituicoes'] as $index => $instituicao) {
            if (!empty($instituicao)) {
                // Calcular duração automaticamente
                $duracao = '';
                if (!empty($post_data['inicios'][$index]) && !empty($post_data['conclusoes'][$index])) {
                    $inicio = new DateTime($post_data['inicios'][$index]);
                    $fim = new DateTime($post_data['conclusoes'][$index]);
                    $interval = $inicio->diff($fim);
                    $duracao = $interval->format('%y anos e %m meses');
                }
                
                $stmt_insert->bind_param(
                    "isssssds",
                    $usuario_id,
                    $instituicao,
                    $post_data['niveis'][$index],
                    $post_data['cursos'][$index],
                    $post_data['inicios'][$index],
                    $post_data['conclusoes'][$index],
                    $post_data['medias'][$index],
                    $duracao
                );
                $stmt_insert->execute();
            }
        }
    }
}

function processarAreasAtuacao($mysqli, $usuario_id, $post_data) {
    // Limpar áreas existentes
    $query_delete = "DELETE FROM areas_atuacao WHERE usuario_id = ?";
    $stmt_delete = $mysqli->prepare($query_delete);
    $stmt_delete->bind_param("i", $usuario_id);
    $stmt_delete->execute();
    
    // Inserir novas áreas
    if (!empty($post_data['areas'])) {
        $query_insert = "INSERT INTO areas_atuacao 
                        (usuario_id, area, tipo) 
                        VALUES (?, ?, ?)";
        $stmt_insert = $mysqli->prepare($query_insert);
        
        // Área atual
        $stmt_insert->bind_param(
            "iss",
            $usuario_id,
            $post_data['area_atual'],
            'atual'
        );
        $stmt_insert->execute();
        
        // Área com mais experiência
        $stmt_insert->bind_param(
            "iss",
            $usuario_id,
            $post_data['area_experiencia'],
            'experiencia'
        );
        $stmt_insert->execute();
        
        // Áreas sem formação
        foreach ($post_data['areas_sem_formacao'] as $area) {
            if (!empty($area)) {
                $stmt_insert->bind_param(
                    "iss",
                    $usuario_id,
                    $area,
                    'sem_formacao'
                );
                $stmt_insert->execute();
            }
        }
    }
}

function processarDesportosHobbies($mysqli, $usuario_id, $post_data) {
    // Limpar desportos existentes
    $query_delete = "DELETE FROM desportos WHERE usuario_id = ?";
    $stmt_delete = $mysqli->prepare($query_delete);
    $stmt_delete->bind_param("i", $usuario_id);
    $stmt_delete->execute();
    
    // Inserir novos desportos
    if (!empty($post_data['desportos'])) {
        $query_insert = "INSERT INTO desportos 
                        (usuario_id, desporto) 
                        VALUES (?, ?)";
        $stmt_insert = $mysqli->prepare($query_insert);
        
        foreach ($post_data['desportos'] as $desporto) {
            if (!empty($desporto)) {
                $stmt_insert->bind_param(
                    "is",
                    $usuario_id,
                    $desporto
                );
                $stmt_insert->execute();
            }
        }
    }
    
    // Limpar hobbies existentes
    $query_delete = "DELETE FROM hobbies WHERE usuario_id = ?";
    $stmt_delete = $mysqli->prepare($query_delete);
    $stmt_delete->bind_param("i", $usuario_id);
    $stmt_delete->execute();
    
    // Inserir novos hobbies
    if (!empty($post_data['hobbies'])) {
        $query_insert = "INSERT INTO hobbies 
                        (usuario_id, hobby) 
                        VALUES (?, ?)";
        $stmt_insert = $mysqli->prepare($query_insert);
        
        foreach ($post_data['hobbies'] as $hobby) {
            if (!empty($hobby)) {
                $stmt_insert->bind_param(
                    "is",
                    $usuario_id,
                    $hobby
                );
                $stmt_insert->execute();
            }
        }
    }
}

function processarContato($mysqli, $usuario_id, $post_data) {
    $query = "UPDATE usuarios SET 
             email = ?, 
             telefone = ?, 
             pais = ?, 
             provincia = ?, 
             distrito = ?, 
             bairro = ?,
             data_atualizacao = NOW() 
             WHERE id = ?";
    
    $stmt = $mysqli->prepare($query);
    $stmt->bind_param(
        "ssssssi",
        $post_data['email'],
        $post_data['telefone'],
        $post_data['pais'],
        $post_data['provincia'],
        $post_data['distrito'],
        $post_data['bairro'],
        $usuario_id
    );
    $stmt->execute();
    
    // Processar redes sociais
    $query_delete = "DELETE FROM redes_sociais WHERE usuario_id = ?";
    $stmt_delete = $mysqli->prepare($query_delete);
    $stmt_delete->bind_param("i", $usuario_id);
    $stmt_delete->execute();
    
    if (!empty($post_data['redes_sociais'])) {
        $query_insert = "INSERT INTO redes_sociais 
                        (usuario_id, tipo, url) 
                        VALUES (?, ?, ?)";
        $stmt_insert = $mysqli->prepare($query_insert);
        
        foreach ($post_data['redes_sociais'] as $tipo => $url) {
            if (!empty($url)) {
                $stmt_insert->bind_param(
                    "iss",
                    $usuario_id,
                    $tipo,
                    $url
                );
                $stmt_insert->execute();
            }
        }
    }
}

function processarProjetos($mysqli, $usuario_id, $post_data, $files) {
    // Processar projetos existentes
    if (!empty($post_data['projetos_existentes'])) {
        $query_update = "UPDATE projetos SET 
                        titulo = ?, 
                        descricao = ?, 
                        categoria = ?, 
                        url = ?,
                        destaque = ?,
                        data_atualizacao = NOW() 
                        WHERE id = ? AND usuario_id = ?";
        $stmt_update = $mysqli->prepare($query_update);
        
        foreach ($post_data['projetos_existentes'] as $id => $projeto) {
            $destaque = isset($projeto['destaque']) ? 1 : 0;
            
            $stmt_update->bind_param(
                "ssssiii",
                $projeto['titulo'],
                $projeto['descricao'],
                $projeto['categoria'],
                $projeto['url'],
                $destaque,
                $id,
                $usuario_id
            );
            $stmt_update->execute();
            
            // Processar imagem se foi enviada
            if (isset($files['projetos_existentes']['name'][$id]['imagem']) && 
                $files['projetos_existentes']['error'][$id]['imagem'] === UPLOAD_ERR_OK) {
                uploadImagemProjeto($mysqli, $id, $files['projetos_existentes']['tmp_name'][$id]['imagem'], $usuario_id);
            }
        }
    }
    
    // Processar novos projetos
    if (!empty($post_data['novos_projetos'])) {
        $query_insert = "INSERT INTO projetos 
                        (usuario_id, titulo, descricao, categoria, url, destaque, data_criacao) 
                        VALUES (?, ?, ?, ?, ?, ?, NOW())";
        $stmt_insert = $mysqli->prepare($query_insert);
        
        foreach ($post_data['novos_projetos'] as $index => $projeto) {
            if (!empty($projeto['titulo'])) {
                $destaque = isset($projeto['destaque']) ? 1 : 0;
                
                $stmt_insert->bind_param(
                    "issssi",
                    $usuario_id,
                    $projeto['titulo'],
                    $projeto['descricao'],
                    $projeto['categoria'],
                    $projeto['url'],
                    $destaque
                );
                $stmt_insert->execute();
                
                $projeto_id = $mysqli->insert_id;
                
                // Processar imagem se foi enviada
                if (isset($files['novos_projetos']['name'][$index]['imagem']) && 
                    $files['novos_projetos']['error'][$index]['imagem'] === UPLOAD_ERR_OK) {
                    uploadImagemProjeto($mysqli, $projeto_id, $files['novos_projetos']['tmp_name'][$index]['imagem'], $usuario_id);
                }
            }
        }
    }
    
    // Processar exclusão de projetos
    if (!empty($post_data['excluir_projetos'])) {
        $query_delete = "DELETE FROM projetos WHERE id = ? AND usuario_id = ?";
        $stmt_delete = $mysqli->prepare($query_delete);
        
        foreach ($post_data['excluir_projetos'] as $id) {
            // Obter caminho da imagem para excluir
            $query_img = "SELECT imagem FROM projetos WHERE id = ? AND usuario_id = ?";
            $stmt_img = $mysqli->prepare($query_img);
            $stmt_img->bind_param("ii", $id, $usuario_id);
            $stmt_img->execute();
            $result = $stmt_img->get_result();
            $projeto = $result->fetch_assoc();
            
            if ($projeto && $projeto['imagem'] && file_exists($projeto['imagem'])) {
                unlink($projeto['imagem']);
            }
            
            $stmt_delete->bind_param("ii", $id, $usuario_id);
            $stmt_delete->execute();
        }
    }
}

function uploadImagemProjeto($mysqli, $projeto_id, $file_tmp, $usuario_id) {
    $upload_dir = 'uploads/projetos/';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }
    
    // Obter extensão do arquivo original (já validado)
    $extensao = pathinfo($_FILES['novos_projetos']['name'][$index]['imagem'], PATHINFO_EXTENSION);
    $nome_arquivo = 'projeto_' . $projeto_id . '_' . time() . '.' . $extensao;
    $caminho_completo = $upload_dir . $nome_arquivo;
    
    if (move_uploaded_file($file_tmp, $caminho_completo)) {
        // Obter imagem atual para excluir
        $query_img = "SELECT imagem FROM projetos WHERE id = ? AND usuario_id = ?";
        $stmt_img = $mysqli->prepare($query_img);
        $stmt_img->bind_param("ii", $projeto_id, $usuario_id);
        $stmt_img->execute();
        $result = $stmt_img->get_result();
        $projeto = $result->fetch_assoc();
        
        if ($projeto && $projeto['imagem'] && file_exists($projeto['imagem'])) {
            unlink($projeto['imagem']);
        }
        
        // Atualizar caminho da imagem no banco
        $query_update = "UPDATE projetos SET imagem = ? WHERE id = ? AND usuario_id = ?";
        $stmt_update = $mysqli->prepare($query_update);
        $stmt_update->bind_param("sii", $caminho_completo, $projeto_id, $usuario_id);
        $stmt_update->execute();
    }
}
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Portfólio - <?= htmlspecialchars($usuario['nome']) ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #1a73e8;
            --primary-dark: #0d47a1;
            --secondary-color: #f8f9fa;
            --text-color: #333;
            --light-text: #777;
            --white: #ffffff;
            --shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            --transition: all 0.3s ease;
        }
        
        body {
            background-color: var(--secondary-color);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .nav-pills .nav-link.active {
            background-color: var(--primary-color);
        }
        
        .nav-pills .nav-link {
            color: var(--text-color);
        }
        
        .card {
            border: none;
            box-shadow: var(--shadow);
            margin-bottom: 20px;
        }
        
        .card-header {
            background-color: var(--primary-color);
            color: white;
        }
        
        .btn-primary {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }
        
        .btn-primary:hover {
            background-color: var(--primary-dark);
            border-color: var(--primary-dark);
        }
        
        .profile-img {
            width: 150px;
            height: 150px;
            object-fit: cover;
            border-radius: 50%;
            border: 5px solid white;
            box-shadow: var(--shadow);
        }
        
        .project-img-preview {
            max-width: 100%;
            max-height: 200px;
            object-fit: contain;
        }
        
        .form-section {
            margin-bottom: 30px;
            padding: 20px;
            background-color: white;
            border-radius: 5px;
            box-shadow: var(--shadow);
        }
        
        .skill-bar {
            height: 20px;
            background-color: #e9ecef;
            border-radius: 4px;
            overflow: hidden;
        }
        
        .skill-progress {
            height: 100%;
            background-color: var(--primary-color);
            width: 0;
            transition: width 1s ease-in-out;
        }


        .education-item {
            margin-bottom: 2rem;
            padding-bottom: 1.5rem;
            border-bottom: 1px solid #eee;
        }
        
        .education-item:last-child {
            border-bottom: none;
        }
        
        .education-degree {
            font-weight: 600;
            color: var(--primary-color);
            margin-bottom: 0.25rem;
        }
        
        .education-institution {
            font-weight: 600;
            margin-bottom: 0.25rem;
        }
        
        .education-period {
            color: var(--light-text);
            font-size: 0.9rem;
            margin-bottom: 0.5rem;
        }
        
        .education-description {
            line-height: 1.6;
        }
        
        .areas-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
        }
        
        .area-card {
            background-color: var(--secondary-color);
            padding: 1.5rem;
            border-radius: 8px;
            text-align: center;
            box-shadow: var(--shadow);
            transition: var(--transition);
        }
        
        .area-card:hover {
            transform: translateY(-5px);
        }
        
        .area-icon {
            font-size: 2rem;
            color: var(--primary-color);
            margin-bottom: 1rem;
        }
        
        .interests-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
        }
        
        .interest-category {
            background-color: var(--secondary-color);
            padding: 1.5rem;
            border-radius: 8px;
            box-shadow: var(--shadow);
        }
        
        .interest-category h4 {
            color: var(--primary-color);
            margin-bottom: 1rem;
            text-align: center;
        }
        
        .interest-list {
            list-style-type: none;
            padding: 0;
        }
        
        .interest-list li {
            padding: 0.5rem 0;
            border-bottom: 1px solid #eee;
            display: flex;
            align-items: center;
        }
        
        .interest-list li:last-child {
            border-bottom: none;
        }
        
        .interest-list li i {
            margin-right: 0.5rem;
            color: var(--primary-color);
        }

    </style>
</head>
<body>
    <div class="container-fluid py-4">
        <div class="row">
            <div class="col-md-3">
                <div class="card">
                    <div class="card-header text-center">
                        <h4>Menu de Edição</h4>
                    </div>
                    <div class="card-body">
                        <div class="text-center mb-4">
                            <?php if (!empty($usuario['foto_perfil'])): ?>
                                <img src="<?= htmlspecialchars($usuario['foto_perfil']) ?>" class="profile-img mb-3" alt="Foto de Perfil">
                            <?php else: ?>
                                <div class="profile-img mb-3 d-flex align-items-center justify-content-center bg-light">
                                    <i class="fas fa-user fa-3x text-muted"></i>
                                </div>
                            <?php endif; ?>
                            <h5><?= htmlspecialchars($usuario['nome']) ?></h5>
                            <p class="text-muted"><?= htmlspecialchars($usuario['cargo']) ?></p>
                        </div>
                        
                        <ul class="nav nav-pills flex-column" id="editTabs" role="tablist">
                            <li class="nav-item">
                                <a class="nav-link active" id="sobre-tab" data-bs-toggle="pill" href="#sobre" role="tab">Sobre Mim</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" id="habilidades-tab" data-bs-toggle="pill" href="#habilidades" role="tab">Habilidades</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" id="experiencia-tab" data-bs-toggle="pill" href="#experiencia" role="tab">Experiência</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" id="formacao-tab" data-bs-toggle="pill" href="#formacao" role="tab">Formação</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" id="areas-tab" data-bs-toggle="pill" href="#areas" role="tab">Áreas de Atuação</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" id="desportos-tab" data-bs-toggle="pill" href="#desportos" role="tab">Desportos & Hobbies</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" id="contato-tab" data-bs-toggle="pill" href="#contato" role="tab">Contato</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" id="projetos-tab" data-bs-toggle="pill" href="#projetos" role="tab">Projetos</a>
                            </li>
                        </ul>
                        
                        <div class="mt-3">
                            <a href="portfolio.php" class="btn btn-outline-primary w-100">
                                <i class="fas fa-eye me-2"></i>Visualizar Portfólio
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-9">
                <?php if (isset($_SESSION['mensagem_sucesso'])): ?>
                    <div class="alert alert-success alert-dismissible fade show">
                        <?= htmlspecialchars($_SESSION['mensagem_sucesso']); unset($_SESSION['mensagem_sucesso']); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <?php if (isset($_SESSION['mensagem_erro'])): ?>
                    <div class="alert alert-danger alert-dismissible fade show">
                        <?= htmlspecialchars($_SESSION['mensagem_erro']); unset($_SESSION['mensagem_erro']); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <div class="tab-content" id="editTabsContent">
                    <!-- Sobre Mim -->
                    <div class="tab-pane fade show active" id="sobre" role="tabpanel">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">Editar Sobre Mim</h5>
                            </div>
                            <div class="card-body">
                                <form method="POST" enctype="multipart/form-data">
                                    <input type="hidden" name="section" value="sobre_mim">
                                    
                                    <div class="row mb-4">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="nome">Nome Completo</label>
                                                <input type="text" class="form-control" id="nome" name="nome" value="<?= htmlspecialchars($usuario['nome']) ?>" required>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="apelido">Apelido</label>
                                                <input type="text" class="form-control" id="apelido" name="apelido" value="<?= htmlspecialchars($usuario['apelido'] ?? '') ?>">
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="row mb-4">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="data_nascimento">Data de Nascimento</label>
                                                <input type="date" class="form-control" id="data_nascimento" name="data_nascimento" value="<?= htmlspecialchars($usuario['data_nascimento'] ?? '') ?>">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="foto_perfil">Foto de Perfil</label>
                                                <input type="file" class="form-control" id="foto_perfil" name="foto_perfil" accept="image/*">
                                                <small class="text-muted">Formatos: JPG, PNG. Tamanho máximo: 2MB</small>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="form-group mb-4">
                                        <label for="sobre">Sobre Mim</label>
                                        <textarea class="form-control" id="sobre" name="sobre" rows="6" required><?= htmlspecialchars($usuario['sobre_mim'] ?? '') ?></textarea>
                                    </div>
                                    
                                    <div class="text-end">
                                        <button type="submit" class="btn btn-primary">Salvar Alterações</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Habilidades -->
                    <div class="tab-pane fade" id="habilidades" role="tabpanel">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">Editar Habilidades</h5>
                            </div>
                            <div class="card-body">
                                <form method="POST">
                                    <input type="hidden" name="section" value="habilidades">
                                    
                                    <h6 class="mb-3">Habilidades Técnicas</h6>
                                    <div id="habilidades-tecnicas-container">
                                        <?php if (!empty($portfolio_data['habilidades']['tecnicas'])): ?>
                                            <?php foreach ($portfolio_data['habilidades']['tecnicas'] as $index => $hab): ?>
                                                <div class="row mb-3 habilidade-item">
                                                    <div class="col-md-5">
                                                        <input type="text" class="form-control" name="habilidades[tecnicas][<?= $index ?>][nome]" value="<?= htmlspecialchars($hab['nome']) ?>" placeholder="Nome da habilidade" required>
                                                    </div>
                                                    <div class="col-md-5">
                                                        <input type="range" class="form-range" name="habilidades[tecnicas][<?= $index ?>][nivel]" min="0" max="100" value="<?= $hab['nivel'] ?>" oninput="updateSkillValue(this)">
                                                        <small class="text-muted">Nível: <span class="skill-value"><?= $hab['nivel'] ?></span>%</small>
                                                    </div>
                                                    <div class="col-md-2">
                                                        <div class="form-check">
                                                            <input class="form-check-input" type="checkbox" name="habilidades[tecnicas][<?= $index ?>][destaque]" id="destaque-tec-<?= $index ?>" <?= $hab['destaque'] ? 'checked' : '' ?>>
                                                            <label class="form-check-label" for="destaque-tec-<?= $index ?>">Destaque</label>
                                                        </div>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <div class="row mb-3 habilidade-item">
                                                <div class="col-md-5">
                                                    <input type="text" class="form-control" name="habilidades[tecnicas][0][nome]" placeholder="Nome da habilidade" required>
                                                </div>
                                                <div class="col-md-5">
                                                    <input type="range" class="form-range" name="habilidades[tecnicas][0][nivel]" min="0" max="100" value="50" oninput="updateSkillValue(this)">
                                                    <small class="text-muted">Nível: <span class="skill-value">50</span>%</small>
                                                </div>
                                                <div class="col-md-2">
                                                    <div class="form-check">
                                                        <input class="form-check-input" type="checkbox" name="habilidades[tecnicas][0][destaque]" id="destaque-tec-0">
                                                        <label class="form-check-label" for="destaque-tec-0">Destaque</label>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <button type="button" class="btn btn-sm btn-outline-primary mb-4" onclick="addHabilidade('tecnicas')">
                                        <i class="fas fa-plus me-1"></i>Adicionar Habilidade
                                    </button>
                                    
                                    <h6 class="mb-3">Habilidades Profissionais</h6>
                                    <div id="habilidades-profissionais-container">
                                        <?php if (!empty($portfolio_data['habilidades']['profissionais'])): ?>
                                            <?php foreach ($portfolio_data['habilidades']['profissionais'] as $index => $hab): ?>
                                                <div class="row mb-3 habilidade-item">
                                                    <div class="col-md-5">
                                                        <input type="text" class="form-control" name="habilidades[profissionais][<?= $index ?>][nome]" value="<?= htmlspecialchars($hab['nome']) ?>" placeholder="Nome da habilidade" required>
                                                    </div>
                                                    <div class="col-md-5">
                                                        <input type="range" class="form-range" name="habilidades[profissionais][<?= $index ?>][nivel]" min="0" max="100" value="<?= $hab['nivel'] ?>" oninput="updateSkillValue(this)">
                                                        <small class="text-muted">Nível: <span class="skill-value"><?= $hab['nivel'] ?></span>%</small>
                                                    </div>
                                                    <div class="col-md-2">
                                                        <div class="form-check">
                                                            <input class="form-check-input" type="checkbox" name="habilidades[profissionais][<?= $index ?>][destaque]" id="destaque-prof-<?= $index ?>" <?= $hab['destaque'] ? 'checked' : '' ?>>
                                                            <label class="form-check-label" for="destaque-prof-<?= $index ?>">Destaque</label>
                                                        </div>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <div class="row mb-3 habilidade-item">
                                                <div class="col-md-5">
                                                    <input type="text" class="form-control" name="habilidades[profissionais][0][nome]" placeholder="Nome da habilidade" required>
                                                </div>
                                                <div class="col-md-5">
                                                    <input type="range" class="form-range" name="habilidades[profissionais][0][nivel]" min="0" max="100" value="50" oninput="updateSkillValue(this)">
                                                    <small class="text-muted">Nível: <span class="skill-value">50</span>%</small>
                                                </div>
                                                <div class="col-md-2">
                                                    <div class="form-check">
                                                        <input class="form-check-input" type="checkbox" name="habilidades[profissionais][0][destaque]" id="destaque-prof-0">
                                                        <label class="form-check-label" for="destaque-prof-0">Destaque</label>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <button type="button" class="btn btn-sm btn-outline-primary mb-4" onclick="addHabilidade('profissionais')">
                                        <i class="fas fa-plus me-1"></i>Adicionar Habilidade
                                    </button>
                                    
                                    <h6 class="mb-3">Idiomas</h6>
                                    <div id="habilidades-idiomas-container">
                                        <?php if (!empty($portfolio_data['habilidades']['idiomas'])): ?>
                                            <?php foreach ($portfolio_data['habilidades']['idiomas'] as $index => $hab): ?>
                                                <div class="row mb-3 habilidade-item">
                                                    <div class="col-md-5">
                                                        <input type="text" class="form-control" name="habilidades[idiomas][<?= $index ?>][nome]" value="<?= htmlspecialchars($hab['nome']) ?>" placeholder="Nome do idioma" required>
                                                    </div>
                                                    <div class="col-md-5">
                                                        <input type="range" class="form-range" name="habilidades[idiomas][<?= $index ?>][nivel]" min="0" max="100" value="<?= $hab['nivel'] ?>" oninput="updateSkillValue(this)">
                                                        <small class="text-muted">Nível: <span class="skill-value"><?= $hab['nivel'] ?></span>%</small>
                                                    </div>
                                                    <div class="col-md-2">
                                                        <div class="form-check">
                                                            <input class="form-check-input" type="checkbox" name="habilidades[idiomas][<?= $index ?>][destaque]" id="destaque-idioma-<?= $index ?>" <?= $hab['destaque'] ? 'checked' : '' ?>>
                                                            <label class="form-check-label" for="destaque-idioma-<?= $index ?>">Destaque</label>
                                                        </div>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <div class="row mb-3 habilidade-item">
                                                <div class="col-md-5">
                                                    <input type="text" class="form-control" name="habilidades[idiomas][0][nome]" placeholder="Nome do idioma" required>
                                                </div>
                                                <div class="col-md-5">
                                                    <input type="range" class="form-range" name="habilidades[idiomas][0][nivel]" min="0" max="100" value="50" oninput="updateSkillValue(this)">
                                                    <small class="text-muted">Nível: <span class="skill-value">50</span>%</small>
                                                </div>
                                                <div class="col-md-2">
                                                    <div class="form-check">
                                                        <input class="form-check-input" type="checkbox" name="habilidades[idiomas][0][destaque]" id="destaque-idioma-0">
                                                        <label class="form-check-label" for="destaque-idioma-0">Destaque</label>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <button type="button" class="btn btn-sm btn-outline-primary mb-4" onclick="addHabilidade('idiomas')">
                                        <i class="fas fa-plus me-1"></i>Adicionar Idioma
                                    </button>
                                    
                                    <div class="text-end">
                                        <button type="submit" class="btn btn-primary">Salvar Alterações</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Experiência Profissional -->
                    <div class="tab-pane fade" id="experiencia" role="tabpanel">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">Editar Experiência Profissional</h5>
                            </div>
                            <div class="card-body">
                                <form method="POST">
                                    <input type="hidden" name="section" value="experiencia">
                                    
                                    <h6 class="mb-3">Empresa Atual</h6>
                                    <div class="row mb-4">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="empresa_atual">Empresa</label>
                                                <input type="text" class="form-control" id="empresa_atual" name="empresa_atual" value="<?= !empty($portfolio_data['experiencia']['atual']) ? htmlspecialchars($portfolio_data['experiencia']['atual']['empresa']) : '' ?>">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="cargo_atual">Cargo</label>
                                                <input type="text" class="form-control" id="cargo_atual" name="cargo_atual" value="<?= !empty($portfolio_data['experiencia']['atual']) ? htmlspecialchars($portfolio_data['experiencia']['atual']['cargo']) : '' ?>">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row mb-4">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="inicio_atual">Data de Início</label>
                                                <input type="date" class="form-control" id="inicio_atual" name="inicio_atual" value="<?= !empty($portfolio_data['experiencia']['atual']) ? htmlspecialchars($portfolio_data['experiencia']['atual']['data_inicio']) : '' ?>">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="form-group mb-4">
                                        <label for="descricao_atual">Descrição das Responsabilidades</label>
                                        <textarea class="form-control" id="descricao_atual" name="descricao_atual" rows="3"><?= !empty($portfolio_data['experiencia']['atual']) ? htmlspecialchars($portfolio_data['experiencia']['atual']['descricao']) : '' ?></textarea>
                                    </div>
                                    
                                    <h6 class="mb-3">Empresas Anteriores</h6>
                                    <div id="empresas-anteriores-container">
                                        <?php if (!empty($portfolio_data['experiencia']['anteriores'])): ?>
                                            <?php foreach ($portfolio_data['experiencia']['anteriores'] as $index => $exp): ?>
                                                <div class="empresa-anterior mb-4 p-3 border rounded">
                                                    <div class="row">
                                                        <div class="col-md-5">
                                                            <div class="form-group">
                                                                <label>Empresa</label>
                                                                <input type="text" class="form-control" name="empresas_anteriores[]" value="<?= htmlspecialchars($exp['empresa']) ?>">
                                                            </div>
                                                        </div>
                                                        <div class="col-md-5">
                                                            <div class="form-group">
                                                                <label>Cargo</label>
                                                                <input type="text" class="form-control" name="cargos_anteriores[]" value="<?= htmlspecialchars($exp['cargo']) ?>">
                                                            </div>
                                                        </div>
                                                        <div class="col-md-2 d-flex align-items-end">
                                                            <button type="button" class="btn btn-sm btn-outline-danger w-100" onclick="removeEmpresaAnterior(this)">
                                                                <i class="fas fa-trash"></i>
                                                            </button>
                                                        </div>
                                                    </div>
                                                    <div class="row mt-2">
                                                        <div class="col-md-6">
                                                            <div class="form-group">
                                                                <label>Data de Início</label>
                                                                <input type="date" class="form-control" name="inicios_anteriores[]" value="<?= htmlspecialchars($exp['data_inicio']) ?>">
                                                            </div>
                                                        </div>
                                                        <div class="col-md-6">
                                                            <div class="form-group">
                                                                <label>Data de Saída</label>
                                                                <input type="date" class="form-control" name="fins_anteriores[]" value="<?= htmlspecialchars($exp['data_fim']) ?>">
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="form-group mt-2">
                                                        <label>Descrição</label>
                                                        <textarea class="form-control" name="descricoes_anteriores[]" rows="2"><?= htmlspecialchars($exp['descricao']) ?></textarea>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </div>
                                    <button type="button" class="btn btn-sm btn-outline-primary mb-4" onclick="addEmpresaAnterior()">
                                        <i class="fas fa-plus me-1"></i>Adicionar Empresa Anterior
                                    </button>
                                    
                                    <h6 class="mb-3">Primeira Experiência Profissional</h6>
                                    <div class="row mb-4">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="primeira_empresa">Empresa</label>
                                                <input type="text" class="form-control" id="primeira_empresa" name="primeira_empresa" value="<?= !empty($portfolio_data['experiencia']['primeira']) ? htmlspecialchars($portfolio_data['experiencia']['primeira']['empresa']) : '' ?>">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="primeiro_cargo">Cargo</label>
                                                <input type="text" class="form-control" id="primeiro_cargo" name="primeiro_cargo" value="<?= !empty($portfolio_data['experiencia']['primeira']) ? htmlspecialchars($portfolio_data['experiencia']['primeira']['cargo']) : '' ?>">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row mb-4">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="inicio_primeira">Data de Início</label>
                                                <input type="date" class="form-control" id="inicio_primeira" name="inicio_primeira" value="<?= !empty($portfolio_data['experiencia']['primeira']) ? htmlspecialchars($portfolio_data['experiencia']['primeira']['data_inicio']) : '' ?>">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="fim_primeira">Data de Saída</label>
                                                <input type="date" class="form-control" id="fim_primeira" name="fim_primeira" value="<?= !empty($portfolio_data['experiencia']['primeira']) ? htmlspecialchars($portfolio_data['experiencia']['primeira']['data_fim']) : '' ?>">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="form-group mb-4">
                                        <label for="descricao_primeira">Descrição</label>
                                        <textarea class="form-control" id="descricao_primeira" name="descricao_primeira" rows="3"><?= !empty($portfolio_data['experiencia']['primeira']) ? htmlspecialchars($portfolio_data['experiencia']['primeira']['descricao']) : '' ?></textarea>
                                    </div>
                                    
                                    <div class="text-end">
                                        <button type="submit" class="btn btn-primary">Salvar Alterações</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Formação Acadêmica -->
                    <div class="tab-pane fade" id="formacao" role="tabpanel">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">Editar Formação Acadêmica</h5>
                            </div>
                            <div class="card-body">
                                <form method="POST">
                                    <input type="hidden" name="section" value="formacao">
                                    
                                    <div id="formacao-container">
                                        <?php if (!empty($portfolio_data['formacao'])): ?>
                                            <?php foreach ($portfolio_data['formacao'] as $index => $form): ?>
                                                <div class="formacao-item mb-4 p-3 border rounded">
                                                    <div class="row">
                                                        <div class="col-md-6">
                                                            <div class="form-group">
                                                                <label>Instituição de Ensino</label>
                                                                <input type="text" class="form-control" name="instituicoes[]" value="<?= htmlspecialchars($form['instituicao']) ?>" required>
                                                            </div>
                                                        </div>
                                                        <div class="col-md-6">
                                                            <div class="form-group">
                                                                <label>Nível de Formação</label>
                                                                <select class="form-select" name="niveis[]" required>
                                                                    <option value="pre-basico" <?= $form['nivel'] === 'pre-basico' ? 'selected' : '' ?>>Pré-Básico</option>
                                                                    <option value="basico" <?= $form['nivel'] === 'basico' ? 'selected' : '' ?>>Básico</option>
                                                                    <option value="medio" <?= $form['nivel'] === 'medio' ? 'selected' : '' ?>>Médio</option>
                                                                    <option value="bacharelato" <?= $form['nivel'] === 'bacharelato' ? 'selected' : '' ?>>Bacharelato</option>
                                                                    <option value="superior" <?= $form['nivel'] === 'superior' ? 'selected' : '' ?>>Superior</option>
                                                                </select>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="row mt-2">
                                                        <div class="col-md-6">
                                                            <div class="form-group">
                                                                <label>Curso</label>
                                                                <input type="text" class="form-control" name="cursos[]" value="<?= htmlspecialchars($form['curso']) ?>" required>
                                                            </div>
                                                        </div>
                                                        <div class="col-md-6">
                                                            <div class="form-group">
                                                                <label>Média Final</label>
                                                                <input type="number" class="form-control" name="medias[]" min="0" max="20" step="0.1" value="<?= htmlspecialchars($form['media']) ?>">
                                                                <small class="text-muted">
                                                                    <?php 
                                                                    if ($form['media'] >= 19) echo "Muito Excelente";
                                                                    elseif ($form['media'] >= 16) echo "Excelente";
                                                                    elseif ($form['media'] >= 14) echo "Muito Bom";
                                                                    elseif ($form['media'] >= 10) echo "Bom";
                                                                    else echo "Insuficiente";
                                                                    ?>
                                                                </small>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="row mt-2">
                                                        <div class="col-md-6">
                                                            <div class="form-group">
                                                                <label>Ano de Início</label>
                                                                <input type="date" class="form-control" name="inicios[]" value="<?= htmlspecialchars($form['data_inicio']) ?>" required>
                                                            </div>
                                                        </div>
                                                        <div class="col-md-6">
                                                            <div class="form-group">
                                                                <label>Ano de Conclusão</label>
                                                                <input type="date" class="form-control" name="conclusoes[]" value="<?= htmlspecialchars($form['data_conclusao']) ?>" required>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="mt-2 text-end">
                                                        <button type="button" class="btn btn-sm btn-outline-danger" onclick="removeFormacao(this)">
                                                            <i class="fas fa-trash me-1"></i>Remover
                                                        </button>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <div class="formacao-item mb-4 p-3 border rounded">
                                                <div class="row">
                                                    <div class="col-md-6">
                                                        <div class="form-group">
                                                            <label>Instituição de Ensino</label>
                                                            <input type="text" class="form-control" name="instituicoes[]" required>
                                                        </div>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <div class="form-group">
                                                            <label>Nível de Formação</label>
                                                            <select class="form-select" name="niveis[]" required>
                                                                <option value="pre-basico">Pré-Básico</option>
                                                                <option value="basico">Básico</option>
                                                                <option value="medio">Médio</option>
                                                                <option value="bacharelato">Bacharelato</option>
                                                                <option value="superior">Superior</option>
                                                            </select>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="row mt-2">
                                                    <div class="col-md-6">
                                                        <div class="form-group">
                                                            <label>Curso</label>
                                                            <input type="text" class="form-control" name="cursos[]" required>
                                                        </div>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <div class="form-group">
                                                            <label>Média Final</label>
                                                            <input type="number" class="form-control" name="medias[]" min="0" max="20" step="0.1">
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="row mt-2">
                                                    <div class="col-md-6">
                                                        <div class="form-group">
                                                            <label>Ano de Início</label>
                                                            <input type="date" class="form-control" name="inicios[]" required>
                                                        </div>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <div class="form-group">
                                                            <label>Ano de Conclusão</label>
                                                            <input type="date" class="form-control" name="conclusoes[]" required>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="mt-2 text-end">
                                                    <button type="button" class="btn btn-sm btn-outline-danger" onclick="removeFormacao(this)">
                                                        <i class="fas fa-trash me-1"></i>Remover
                                                    </button>
                                                </div>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <button type="button" class="btn btn-sm btn-outline-primary mb-4" onclick="addFormacao()">
                                        <i class="fas fa-plus me-1"></i>Adicionar Formação
                                    </button>
                                    
                                    <div class="text-end">
                                        <button type="submit" class="btn btn-primary">Salvar Alterações</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Áreas de Atuação -->
                    <div class="tab-pane fade" id="areas" role="tabpanel">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">Editar Áreas de Atuação</h5>
                            </div>
                            <div class="card-body">
                                <form method="POST">
                                    <input type="hidden" name="section" value="areas_atuacao">
                                    
                                    <div class="form-group mb-4">
                                        <label for="area_atual">Área em que atua atualmente</label>
                                        <input type="text" class="form-control" id="area_atual" name="area_atual" value="<?= !empty($portfolio_data['areas_atuacao']) ? htmlspecialchars(array_values(array_filter($portfolio_data['areas_atuacao'], function($a) { return $a['tipo'] === 'atual'; }))[0]['area'] ?? '') : '' ?>" required>
                                    </div>
                                    
                                    <div class="form-group mb-4">
                                        <label for="area_experiencia">Área com mais experiência</label>
                                        <input type="text" class="form-control" id="area_experiencia" name="area_experiencia" value="<?= !empty($portfolio_data['areas_atuacao']) ? htmlspecialchars(array_values(array_filter($portfolio_data['areas_atuacao'], function($a) { return $a['tipo'] === 'experiencia'; }))[0]['area'] ?? '') : '' ?>" required>
                                    </div>
                                    
                                    <h6 class="mb-3">Áreas que pratica sem formação acadêmica</h6>
                                    <div id="areas-sem-formacao-container">
                                        <?php if (!empty($portfolio_data['areas_atuacao'])): ?>
                                            <?php $areas_sem_formacao = array_values(array_filter($portfolio_data['areas_atuacao'], function($a) { return $a['tipo'] === 'sem_formacao'; })); ?>
                                            <?php foreach ($areas_sem_formacao as $index => $area): ?>
                                                <div class="row mb-3">
                                                    <div class="col-md-10">
                                                        <input type="text" class="form-control" name="areas_sem_formacao[]" value="<?= htmlspecialchars($area['area']) ?>">
                                                    </div>
                                                    <div class="col-md-2">
                                                        <button type="button" class="btn btn-sm btn-outline-danger w-100" onclick="removeAreaSemFormacao(this)">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </div>
                                    <button type="button" class="btn btn-sm btn-outline-primary mb-4" onclick="addAreaSemFormacao()">
                                        <i class="fas fa-plus me-1"></i>Adicionar Área
                                    </button>
                                    
                                    <div class="text-end">
                                        <button type="submit" class="btn btn-primary">Salvar Alterações</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Desportos e Hobbies -->
                    <div class="tab-pane fade" id="desportos" role="tabpanel">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">Editar Desportos e Hobbies</h5>
                            </div>
                            <div class="card-body">
                                <form method="POST">
                                    <input type="hidden" name="section" value="desportos_hobbies">
                                    
                                    <h6 class="mb-3">Desportos que pratica</h6>
                                    <div id="desportos-container">
                                        <?php if (!empty($portfolio_data['desportos'])): ?>
                                            <?php foreach ($portfolio_data['desportos'] as $index => $desporto): ?>
                                                <div class="row mb-3">
                                                    <div class="col-md-10">
                                                        <select class="form-select" name="desportos[]">
                                                            <option value="Futebol" <?= $desporto['desporto'] === 'Futebol' ? 'selected' : '' ?>>Futebol</option>
                                                            <option value="Voleibol" <?= $desporto['desporto'] === 'Voleibol' ? 'selected' : '' ?>>Voleibol</option>
                                                            <option value="Andebol" <?= $desporto['desporto'] === 'Andebol' ? 'selected' : '' ?>>Andebol</option>
                                                            <option value="Cricket" <?= $desporto['desporto'] === 'Cricket' ? 'selected' : '' ?>>Cricket</option>
                                                            <option value="Basketbol" <?= $desporto['desporto'] === 'Basketbol' ? 'selected' : '' ?>>Basketbol</option>
                                                            <option value="Outro">Outro</option>
                                                        </select>
                                                    </div>
                                                    <div class="col-md-2">
                                                        <button type="button" class="btn btn-sm btn-outline-danger w-100" onclick="removeDesporto(this)">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </div>
                                    <button type="button" class="btn btn-sm btn-outline-primary mb-4" onclick="addDesporto()">
                                        <i class="fas fa-plus me-1"></i>Adicionar Desporto
                                    </button>
                                    
                                    <h6 class="mb-3">Hobbies</h6>
                                    <div id="hobbies-container">
                                        <?php if (!empty($portfolio_data['hobbies'])): ?>
                                            <?php foreach ($portfolio_data['hobbies'] as $index => $hobby): ?>
                                                <div class="row mb-3">
                                                    <div class="col-md-10">
                                                        <input type="text" class="form-control" name="hobbies[]" value="<?= htmlspecialchars($hobby['hobby']) ?>">
                                                    </div>
                                                    <div class="col-md-2">
                                                        <button type="button" class="btn btn-sm btn-outline-danger w-100" onclick="removeHobby(this)">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </div>
                                    <button type="button" class="btn btn-sm btn-outline-primary mb-4" onclick="addHobby()">
                                        <i class="fas fa-plus me-1"></i>Adicionar Hobby
                                    </button>
                                    
                                    <div class="text-end">
                                        <button type="submit" class="btn btn-primary">Salvar Alterações</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Contato -->
                    <div class="tab-pane fade" id="contato" role="tabpanel">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">Editar Informações de Contato</h5>
                            </div>
                            <div class="card-body">
                                <form method="POST">
                                    <input type="hidden" name="section" value="contato">
                                    
                                    <div class="row mb-4">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="email">Email</label>
                                                <input type="email" class="form-control" id="email" name="email" value="<?= htmlspecialchars($usuario['email']) ?>" required>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="telefone">Telefone</label>
                                                <input type="tel" class="form-control" id="telefone" name="telefone" value="<?= htmlspecialchars($usuario['telefone'] ?? '') ?>">
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="row mb-4">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="pais">País</label>
                                                <input type="text" class="form-control" id="pais" name="pais" value="<?= htmlspecialchars($usuario['pais'] ?? '') ?>">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="provincia">Província</label>
                                                <input type="text" class="form-control" id="provincia" name="provincia" value="<?= htmlspecialchars($usuario['provincia'] ?? '') ?>">
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="row mb-4">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="distrito">Distrito</label>
                                                <input type="text" class="form-control" id="distrito" name="distrito" value="<?= htmlspecialchars($usuario['distrito'] ?? '') ?>">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="bairro">Bairro</label>
                                                <input type="text" class="form-control" id="bairro" name="bairro" value="<?= htmlspecialchars($usuario['bairro'] ?? '') ?>">
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <h6 class="mb-3">Redes Sociais</h6>
                                    <div class="row mb-4">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="facebook"><i class="fab fa-facebook me-2"></i>Facebook</label>
                                                <input type="url" class="form-control" id="facebook" name="redes_sociais[facebook]" value="<?= !empty($portfolio_data['redes_sociais']) ? htmlspecialchars(array_values(array_filter($portfolio_data['redes_sociais'], function($r) { return $r['tipo'] === 'facebook'; }))[0]['url'] ?? '') : '' ?>">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="instagram"><i class="fab fa-instagram me-2"></i>Instagram</label>
                                                <input type="url" class="form-control" id="instagram" name="redes_sociais[instagram]" value="<?= !empty($portfolio_data['redes_sociais']) ? htmlspecialchars(array_values(array_filter($portfolio_data['redes_sociais'], function($r) { return $r['tipo'] === 'instagram'; }))[0]['url'] ?? '') : '' ?>">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row mb-4">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="linkedin"><i class="fab fa-linkedin me-2"></i>LinkedIn</label>
                                                <input type="url" class="form-control" id="linkedin" name="redes_sociais[linkedin]" value="<?= !empty($portfolio_data['redes_sociais']) ? htmlspecialchars(array_values(array_filter($portfolio_data['redes_sociais'], function($r) { return $r['tipo'] === 'linkedin'; }))[0]['url'] ?? '') : '' ?>">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="twitter"><i class="fab fa-twitter me-2"></i>Twitter</label>
                                                <input type="url" class="form-control" id="twitter" name="redes_sociais[twitter]" value="<?= !empty($portfolio_data['redes_sociais']) ? htmlspecialchars(array_values(array_filter($portfolio_data['redes_sociais'], function($r) { return $r['tipo'] === 'twitter'; }))[0]['url'] ?? '') : '' ?>">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row mb-4">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="github"><i class="fab fa-github me-2"></i>GitHub</label>
                                                <input type="url" class="form-control" id="github" name="redes_sociais[github]" value="<?= !empty($portfolio_data['redes_sociais']) ? htmlspecialchars(array_values(array_filter($portfolio_data['redes_sociais'], function($r) { return $r['tipo'] === 'github'; }))[0]['url'] ?? '') : '' ?>">
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="text-end">
                                        <button type="submit" class="btn btn-primary">Salvar Alterações</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Projetos -->
                    <div class="tab-pane fade" id="projetos" role="tabpanel">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">Editar Projetos</h5>
                            </div>
                            <div class="card-body">
                                <form method="POST" enctype="multipart/form-data">
                                    <input type="hidden" name="section" value="projetos">
                                    
                                    <h6 class="mb-3">Projetos Existentes</h6>
                                    <div id="projetos-container">
                                        <?php if (!empty($portfolio_data['projetos'])): ?>
                                            <?php foreach ($portfolio_data['projetos'] as $projeto): ?>
                                                <div class="projeto-item mb-4 p-3 border rounded">
                                                    <input type="hidden" name="projetos_existentes[<?= $projeto['id'] ?>][id]" value="<?= $projeto['id'] ?>">
                                                    
                                                    <div class="row">
                                                        <div class="col-md-6">
                                                            <div class="form-group">
                                                                <label>Título</label>
                                                                <input type="text" class="form-control" name="projetos_existentes[<?= $projeto['id'] ?>][titulo]" value="<?= htmlspecialchars($projeto['titulo']) ?>" required>
                                                            </div>
                                                        </div>
                                                        <div class="col-md-6">
                                                            <div class="form-group">
                                                                <label>Categoria</label>
                                                                <input type="text" class="form-control" name="projetos_existentes[<?= $projeto['id'] ?>][categoria]" value="<?= htmlspecialchars($projeto['categoria']) ?>" required>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    
                                                    <div class="row mt-2">
                                                        <div class="col-md-6">
                                                            <div class="form-group">
                                                                <label>URL do Projeto (opcional)</label>
                                                                <input type="url" class="form-control" name="projetos_existentes[<?= $projeto['id'] ?>][url]" value="<?= htmlspecialchars($projeto['url'] ?? '') ?>">
                                                            </div>
                                                        </div>
                                                        <div class="col-md-6">
                                                            <div class="form-check mt-4 pt-2">
                                                                <input class="form-check-input" type="checkbox" name="projetos_existentes[<?= $projeto['id'] ?>][destaque]" id="destaque-<?= $projeto['id'] ?>" <?= $projeto['destaque'] ? 'checked' : '' ?>>
                                                                <label class="form-check-label" for="destaque-<?= $projeto['id'] ?>">Destacar este projeto</label>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    
                                                    <div class="form-group mt-2">
                                                        <label>Descrição</label>
                                                        <textarea class="form-control" name="projetos_existentes[<?= $projeto['id'] ?>][descricao]" rows="3" required><?= htmlspecialchars($projeto['descricao']) ?></textarea>
                                                    </div>
                                                    
                                                    <div class="row mt-2">
                                                        <div class="col-md-6">
                                                            <div class="form-group">
                                                                <label>Imagem do Projeto</label>
                                                                <input type="file" class="form-control" name="projetos_existentes[<?= $projeto['id'] ?>][imagem]" accept="image/*">
                                                                <small class="text-muted">Formatos: JPG, PNG. Tamanho máximo: 3MB</small>
                                                            </div>
                                                        </div>
                                                        <div class="col-md-6">
                                                            <?php if (!empty($projeto['imagem'])): ?>
                                                                <label>Pré-visualização</label>
                                                                <div>
                                                                    <img src="<?= htmlspecialchars($projeto['imagem']) ?>" class="project-img-preview img-thumbnail">
                                                                </div>
                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
                                                    
                                                    <div class="mt-2 text-end">
                                                        <div class="form-check form-check-inline">
                                                            <input class="form-check-input" type="checkbox" name="excluir_projetos[]" value="<?= $projeto['id'] ?>" id="excluir-<?= $projeto['id'] ?>">
                                                            <label class="form-check-label text-danger" for="excluir-<?= $projeto['id'] ?>">Excluir projeto</label>
                                                        </div>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <p class="text-muted">Nenhum projeto cadastrado ainda.</p>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <h6 class="mb-3 mt-5">Adicionar Novos Projetos</h6>
                                    <div id="novos-projetos-container">
                                        <div class="novo-projeto-item mb-4 p-3 border rounded">
                                            <div class="row">
                                                <div class="col-md-6">
                                                    <div class="form-group">
                                                        <label>Título</label>
                                                        <input type="text" class="form-control" name="novos_projetos[0][titulo]">
                                                    </div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="form-group">
                                                        <label>Categoria</label>
                                                        <input type="text" class="form-control" name="novos_projetos[0][categoria]">
                                                    </div>
                                                </div>
                                            </div>
                                            
                                            <div class="row mt-2">
                                                <div class="col-md-6">
                                                    <div class="form-group">
                                                        <label>URL do Projeto (opcional)</label>
                                                        <input type="url" class="form-control" name="novos_projetos[0][url]">
                                                    </div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="form-check mt-4 pt-2">
                                                        <input class="form-check-input" type="checkbox" name="novos_projetos[0][destaque]" id="destaque-novo-0">
                                                        <label class="form-check-label" for="destaque-novo-0">Destacar este projeto</label>
                                                    </div>
                                                </div>
                                            </div>
                                            
                                            <div class="form-group mt-2">
                                                <label>Descrição</label>
                                                <textarea class="form-control" name="novos_projetos[0][descricao]" rows="3"></textarea>
                                            </div>
                                            
                                            <div class="form-group mt-2">
                                                <label>Imagem do Projeto</label>
                                                <input type="file" class="form-control" name="novos_projetos[0][imagem]" accept="image/*">
                                                <small class="text-muted">Formatos: JPG, PNG. Tamanho máximo: 3MB</small>
                                            </div>
                                            
                                            <div class="mt-2 text-end">
                                                <button type="button" class="btn btn-sm btn-outline-danger" onclick="removeNovoProjeto(this)">
                                                    <i class="fas fa-trash me-1"></i>Remover
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                    <button type="button" class="btn btn-sm btn-outline-primary mb-4" onclick="addNovoProjeto()">
                                        <i class="fas fa-plus me-1"></i>Adicionar Projeto
                                    </button>
                                    
                                    <div class="text-end">
                                        <button type="submit" class="btn btn-primary">Salvar Alterações</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Atualizar valor exibido do nível de habilidade
        function updateSkillValue(input) {
            const valueSpan = input.parentElement.querySelector('.skill-value');
            valueSpan.textContent = input.value;
        }
        
        // Adicionar nova habilidade
        function addHabilidade(categoria) {
            const container = document.getElementById(`habilidades-${categoria}-container`);
            const count = container.querySelectorAll('.habilidade-item').length;
            
            const newItem = document.createElement('div');
            newItem.className = 'row mb-3 habilidade-item';
            newItem.innerHTML = `
                <div class="col-md-5">
                    <input type="text" class="form-control" name="habilidades[${categoria}][${count}][nome]" placeholder="${categoria === 'idiomas' ? 'Nome do idioma' : 'Nome da habilidade'}" required>
                </div>
                <div class="col-md-5">
                    <input type="range" class="form-range" name="habilidades[${categoria}][${count}][nivel]" min="0" max="100" value="50" oninput="updateSkillValue(this)">
                    <small class="text-muted">Nível: <span class="skill-value">50</span>%</small>
                </div>
                <div class="col-md-2">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="habilidades[${categoria}][${count}][destaque]" id="destaque-${categoria}-${count}">
                        <label class="form-check-label" for="destaque-${categoria}-${count}">Destaque</label>
                    </div>
                </div>
            `;
            
            container.appendChild(newItem);
        }
        
        // Adicionar empresa anterior
        function addEmpresaAnterior() {
            const container = document.getElementById('empresas-anteriores-container');
            const count = container.querySelectorAll('.empresa-anterior').length;
            
            const newItem = document.createElement('div');
            newItem.className = 'empresa-anterior mb-4 p-3 border rounded';
            newItem.innerHTML = `
                <div class="row">
                    <div class="col-md-5">
                        <div class="form-group">
                            <label>Empresa</label>
                            <input type="text" class="form-control" name="empresas_anteriores[]">
                        </div>
                    </div>
                    <div class="col-md-5">
                        <div class="form-group">
                            <label>Cargo</label>
                            <input type="text" class="form-control" name="cargos_anteriores[]">
                        </div>
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <button type="button" class="btn btn-sm btn-outline-danger w-100" onclick="removeEmpresaAnterior(this)">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </div>
                <div class="row mt-2">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Data de Início</label>
                            <input type="date" class="form-control" name="inicios_anteriores[]">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Data de Saída</label>
                            <input type="date" class="form-control" name="fins_anteriores[]">
                        </div>
                    </div>
                </div>
                <div class="form-group mt-2">
                    <label>Descrição</label>
                    <textarea class="form-control" name="descricoes_anteriores[]" rows="2"></textarea>
                </div>
            `;
            
            container.appendChild(newItem);
        }
        
        // Remover empresa anterior
        function removeEmpresaAnterior(button) {
            button.closest('.empresa-anterior').remove();
        }
        
        // Adicionar formação acadêmica
        function addFormacao() {
            const container = document.getElementById('formacao-container');
            const count = container.querySelectorAll('.formacao-item').length;
            
            const newItem = document.createElement('div');
            newItem.className = 'formacao-item mb-4 p-3 border rounded';
            newItem.innerHTML = `
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Instituição de Ensino</label>
                            <input type="text" class="form-control" name="instituicoes[]" required>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Nível de Formação</label>
                            <select class="form-select" name="niveis[]" required>
                                <option value="pre-basico">Pré-Básico</option>
                                <option value="basico">Básico</option>
                                <option value="medio">Médio</option>
                                <option value="bacharelato">Bacharelato</option>
                                <option value="superior">Superior</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="row mt-2">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Curso</label>
                            <input type="text" class="form-control" name="cursos[]" required>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Média Final</label>
                            <input type="number" class="form-control" name="medias[]" min="0" max="20" step="0.1">
                        </div>
                    </div>
                </div>
                <div class="row mt-2">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Ano de Início</label>
                            <input type="date" class="form-control" name="inicios[]" required>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Ano de Conclusão</label>
                            <input type="date" class="form-control" name="conclusoes[]" required>
                        </div>
                    </div>
                </div>
                <div class="mt-2 text-end">
                    <button type="button" class="btn btn-sm btn-outline-danger" onclick="removeFormacao(this)">
                        <i class="fas fa-trash me-1"></i>Remover
                    </button>
                </div>
            `;
            
            container.appendChild(newItem);
        }
        
        // Remover formação acadêmica
        function removeFormacao(button) {
            button.closest('.formacao-item').remove();
        }
        
        // Adicionar área sem formação
        function addAreaSemFormacao() {
            const container = document.getElementById('areas-sem-formacao-container');
            const count = container.querySelectorAll('.row').length;
            
            const newItem = document.createElement('div');
            newItem.className = 'row mb-3';
            newItem.innerHTML = `
                <div class="col-md-10">
                    <input type="text" class="form-control" name="areas_sem_formacao[]">
                </div>
                <div class="col-md-2">
                    <button type="button" class="btn btn-sm btn-outline-danger w-100" onclick="removeAreaSemFormacao(this)">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
            `;
            
            container.appendChild(newItem);
        }
        
        // Remover área sem formação
        function removeAreaSemFormacao(button) {
            button.closest('.row').remove();
        }
        
        // Adicionar desporto
        function addDesporto() {
            const container = document.getElementById('desportos-container');
            const count = container.querySelectorAll('.row').length;
            
            const newItem = document.createElement('div');
            newItem.className = 'row mb-3';
            newItem.innerHTML = `
                <div class="col-md-10">
                    <select class="form-select" name="desportos[]">
                        <option value="Futebol">Futebol</option>
                        <option value="Voleibol">Voleibol</option>
                        <option value="Andebol">Andebol</option>
                        <option value="Cricket">Cricket</option>
                        <option value="Basketbol">Basketbol</option>
                        <option value="Outro">Outro</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="button" class="btn btn-sm btn-outline-danger w-100" onclick="removeDesporto(this)">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
            `;
            
            container.appendChild(newItem);
        }
        
        // Remover desporto
        function removeDesporto(button) {
            button.closest('.row').remove();
        }
        
        // Adicionar hobby
        function addHobby() {
            const container = document.getElementById('hobbies-container');
            const count = container.querySelectorAll('.row').length;
            
            const newItem = document.createElement('div');
            newItem.className = 'row mb-3';
            newItem.innerHTML = `
                <div class="col-md-10">
                    <input type="text" class="form-control" name="hobbies[]">
                </div>
                <div class="col-md-2">
                    <button type="button" class="btn btn-sm btn-outline-danger w-100" onclick="removeHobby(this)">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
            `;
            
            container.appendChild(newItem);
        }
        
        // Remover hobby
        function removeHobby(button) {
            button.closest('.row').remove();
        }
        
        // Adicionar novo projeto
        function addNovoProjeto() {
            const container = document.getElementById('novos-projetos-container');
            const count = container.querySelectorAll('.novo-projeto-item').length;
            
            const newItem = document.createElement('div');
            newItem.className = 'novo-projeto-item mb-4 p-3 border rounded';
            newItem.innerHTML = `
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Título</label>
                            <input type="text" class="form-control" name="novos_projetos[${count}][titulo]">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Categoria</label>
                            <input type="text" class="form-control" name="novos_projetos[${count}][categoria]">
                        </div>
                    </div>
                </div>
                
                <div class="row mt-2">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>URL do Projeto (opcional)</label>
                            <input type="url" class="form-control" name="novos_projetos[${count}][url]">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-check mt-4 pt-2">
                            <input class="form-check-input" type="checkbox" name="novos_projetos[${count}][destaque]" id="destaque-novo-${count}">
                            <label class="form-check-label" for="destaque-novo-${count}">Destacar este projeto</label>
                        </div>
                    </div>
                </div>
                
                <div class="form-group mt-2">
                    <label>Descrição</label>
                    <textarea class="form-control" name="novos_projetos[${count}][descricao]" rows="3"></textarea>
                </div>
                
                <div class="form-group mt-2">
                    <label>Imagem do Projeto</label>
                    <input type="file" class="form-control" name="novos_projetos[${count}][imagem]" accept="image/*">
                    <small class="text-muted">Formatos: JPG, PNG. Tamanho máximo: 3MB</small>
                </div>
                
                <div class="mt-2 text-end">
                    <button type="button" class="btn btn-sm btn-outline-danger" onclick="removeNovoProjeto(this)">
                        <i class="fas fa-trash me-1"></i>Remover
                    </button>
                </div>
            `;
            
            container.appendChild(newItem);
        }
        
        // Remover novo projeto
        function removeNovoProjeto(button) {
            button.closest('.novo-projeto-item').remove();
        }
        
        // Ativar tooltips
        document.addEventListener('DOMContentLoaded', function() {
            const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
            tooltipTriggerList.map(function (tooltipTriggerEl) {
                return new bootstrap.Tooltip(tooltipTriggerEl);
            });
        });
    </script>
</body>
</html>