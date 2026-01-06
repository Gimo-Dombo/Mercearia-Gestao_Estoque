<?php
session_start();
require_once 'database.php';

// Verificar se o usuário está autenticado
if (!isset($_SESSION['usuario_id'])) {
    header('Location: login.php');
    exit();
}  

// Obter o ID do usuário autenticado
$usuario_id = $_SESSION['usuario_id'];

// Buscar as informações do usuário autenticado
$sqlUsuario = "SELECT id, nome, nome_utilizador, data_nascimento, tipo_carta, email, telefone, foto_perfil 
               FROM usuarios 
               WHERE id = $usuario_id AND tipo_usuario = 'motorista' 
               LIMIT 1";
$resultUsuario = mysqli_query($conn, $sqlUsuario);

if (!$resultUsuario || mysqli_num_rows($resultUsuario) === 0) {
    $_SESSION['erro'] = "Usuário não encontrado ou não é do tipo 'motorista'.";
    header('Location: index.php');
    exit();
}

$usuario = mysqli_fetch_assoc($resultUsuario);

// Verificar se o motorista já finalizou o cadastro
$sqlVerificarCadastro = "SELECT id FROM motoristas1 WHERE usuario_id = $usuario_id";
$resultVerificar = mysqli_query($conn, $sqlVerificarCadastro);

if (mysqli_num_rows($resultVerificar) > 0) {
    $_SESSION['info'] = "Seu cadastro já foi finalizado anteriormente.";
    header('Location: dashboard_motorista.php');
    exit();
}

// Buscar as viaturas disponíveis
$sqlViaturas = "SELECT id, modelo, matricula, tipo_veiculo, capacidade 
                FROM viaturas 
                WHERE status = 'ativo' AND (motorista_id IS NULL OR motorista_id = 0)
                ORDER BY modelo";
$resultViaturas = mysqli_query($conn, $sqlViaturas);

// Buscar terminais disponíveis
$sqlTerminais = "SELECT DISTINCT nome FROM terminais WHERE status = 'ativo' ORDER BY nome";
$resultTerminais = mysqli_query($conn, $sqlTerminais);

// Buscar bairros disponíveis
$sqlBairros = "SELECT DISTINCT nome FROM bairros ORDER BY nome";
$resultBairros = mysqli_query($conn, $sqlBairros);

// Processar o formulário se for submetido
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Coletar e validar dados do formulário
    $dados = [
        'usuario_id' => $usuario_id,
        'data_aquisicao_carta' => mysqli_real_escape_string($conn, $_POST['data_aquisicao_carta']),
        'local_aquisicao_carta' => mysqli_real_escape_string($conn, $_POST['local_aquisicao_carta']),
        'ano_inicio_transporte' => intval($_POST['ano_inicio_transporte']),
        'bairro' => mysqli_real_escape_string($conn, $_POST['bairro']),
        'terminal_partida' => mysqli_real_escape_string($conn, $_POST['terminal_partida']),
        'terminal_destino' => mysqli_real_escape_string($conn, $_POST['terminal_destino']),
        'viatura_id' => intval($_POST['viatura_id']),
        'bi_numero' => mysqli_real_escape_string($conn, $_POST['bi_numero']),
        'bi_validade' => mysqli_real_escape_string($conn, $_POST['bi_validade']),
        'telefone_alternativo' => mysqli_real_escape_string($conn, $_POST['telefone_alternativo']),
        'emergencia_contacto' => mysqli_real_escape_string($conn, $_POST['emergencia_contacto']),
        'emergencia_nome' => mysqli_real_escape_string($conn, $_POST['emergencia_nome'])
    ];
    
    // Processar upload da foto
    $foto_perfil = $usuario['foto_perfil'];
    if (isset($_FILES['foto_perfil']) && $_FILES['foto_perfil']['error'] === UPLOAD_ERR_OK) {
        $diretorio = "uploads/motoristas/";
        if (!file_exists($diretorio)) {
            mkdir($diretorio, 0777, true);
        }
        
        $extensao = pathinfo($_FILES['foto_perfil']['name'], PATHINFO_EXTENSION);
        $nome_arquivo = "motorista_" . $usuario_id . "_" . time() . "." . $extensao;
        $caminho_completo = $diretorio . $nome_arquivo;
        
        // Verificar se é uma imagem
        $tipo = $_FILES['foto_perfil']['type'];
        if (strpos($tipo, 'image') !== false) {
            if (move_uploaded_file($_FILES['foto_perfil']['tmp_name'], $caminho_completo)) {
                $foto_perfil = $caminho_completo;
                
                // Atualizar foto no perfil do usuário
                $sqlAtualizarFoto = "UPDATE usuarios SET foto_perfil = '$caminho_completo' WHERE id = $usuario_id";
                mysqli_query($conn, $sqlAtualizarFoto);
                $_SESSION['foto_perfil'] = $caminho_completo;
            }
        }
    }
    
    $dados['foto_perfil'] = $foto_perfil;
    
    try {
        // Iniciar transação
        mysqli_begin_transaction($conn);
        
        // Inserir dados do motorista
        $sqlInserir = "INSERT INTO motoristas1 
                      (usuario_id, data_aquisicao_carta, local_aquisicao_carta, ano_inicio_transporte, 
                       bairro, terminal_partida, terminal_destino, viatura_id, foto_perfil, bi_numero, 
                       bi_validade, telefone_alternativo, emergencia_contacto, emergencia_nome) 
                      VALUES (
                          {$dados['usuario_id']}, 
                          '{$dados['data_aquisicao_carta']}', 
                          '{$dados['local_aquisicao_carta']}', 
                          {$dados['ano_inicio_transporte']}, 
                          '{$dados['bairro']}', 
                          '{$dados['terminal_partida']}', 
                          '{$dados['terminal_destino']}', 
                          {$dados['viatura_id']}, 
                          '{$dados['foto_perfil']}',
                          '{$dados['bi_numero']}',
                          '{$dados['bi_validade']}',
                          '{$dados['telefone_alternativo']}',
                          '{$dados['emergencia_contacto']}',
                          '{$dados['emergencia_nome']}'
                      )";
        
        if (mysqli_query($conn, $sqlInserir)) {
            $motorista_id = mysqli_insert_id($conn);
            
            // Atualizar a viatura com o motorista
            $sqlAtualizarViatura = "UPDATE viaturas SET motorista_id = $usuario_id WHERE id = {$dados['viatura_id']}";
            mysqli_query($conn, $sqlAtualizarViatura);
            
            // Atualizar tipo de usuário para motorista (se necessário)
            $sqlAtualizarUsuario = "UPDATE usuarios SET tipo_usuario = 'motorista' WHERE id = $usuario_id";
            mysqli_query($conn, $sqlAtualizarUsuario);
            
            // Registrar atividade
            $sqlAtividade = "INSERT INTO atividades (usuario_id, descricao, data_criacao) 
                            VALUES ($usuario_id, 'Cadastro de motorista finalizado', NOW())";
            mysqli_query($conn, $sqlAtividade);
            
            // Confirmar transação
            mysqli_commit($conn);
            
            $_SESSION['sucesso'] = "Cadastro finalizado com sucesso! Bem-vindo ao sistema.";
            header('Location: dashboard_motorista22.php');
            exit();
        } else {
            throw new Exception("Erro ao salvar dados do motorista: " . mysqli_error($conn));
        }
        
    } catch (Exception $e) {
        mysqli_rollback($conn);
        $erro = "Erro ao processar cadastro: " . $e->getMessage();
    }
}

// Calcular idade
$dataNascimento = new DateTime($usuario['data_nascimento']);
$hoje = new DateTime();
$idade = $hoje->diff($dataNascimento)->y;
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Finalizar Cadastro de Motorista - Xhalunga Transportes</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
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

        /* Header */
        .header {
            background: linear-gradient(135deg, var(--primary-blue), var(--dark-blue));
            color: var(--white);
            padding: 20px;
            box-shadow: var(--shadow);
            text-align: center;
        }

        .header h1 {
            font-size: 2rem;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .header p {
            opacity: 0.9;
        }

        /* Main Container */
        .main-container {
            max-width: 1000px;
            margin: 0 auto;
            padding: 20px;
        }

        /* Progress Steps */
        .progress-steps {
            display: flex;
            justify-content: space-between;
            margin-bottom: 30px;
            position: relative;
        }

        .progress-steps::before {
            content: '';
            position: absolute;
            top: 20px;
            left: 0;
            right: 0;
            height: 4px;
            background-color: var(--medium-gray);
            z-index: 1;
        }

        .progress-bar {
            position: absolute;
            top: 20px;
            left: 0;
            height: 4px;
            background-color: var(--primary-blue);
            z-index: 2;
            transition: var(--transition);
            width: 0%;
        }

        .step {
            position: relative;
            z-index: 3;
            text-align: center;
            width: 100px;
        }

        .step-number {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background-color: var(--white);
            border: 3px solid var(--medium-gray);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 10px;
            font-weight: bold;
            transition: var(--transition);
        }

        .step.active .step-number {
            border-color: var(--primary-blue);
            background-color: var(--primary-blue);
            color: var(--white);
        }

        .step.completed .step-number {
            border-color: var(--success);
            background-color: var(--success);
            color: var(--white);
        }

        .step-text {
            font-size: 0.9rem;
            color: var(--dark-gray);
        }

        .step.active .step-text {
            color: var(--primary-blue);
            font-weight: 500;
        }

        /* Form Container */
        .form-container {
            background-color: var(--white);
            border-radius: var(--radius);
            padding: 30px;
            box-shadow: var(--shadow);
            margin-bottom: 30px;
        }

        .form-section {
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 1px solid var(--light-gray);
        }

        .form-section:last-child {
            border-bottom: none;
            margin-bottom: 0;
        }

        .form-section-title {
            color: var(--primary-blue);
            margin-bottom: 20px;
            font-size: 1.3rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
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

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid var(--medium-gray);
            border-radius: var(--radius);
            font-size: 1rem;
            transition: var(--transition);
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            border-color: var(--primary-blue);
            outline: none;
            box-shadow: 0 0 0 3px rgba(26, 75, 140, 0.1);
        }

        .form-group input[readonly] {
            background-color: var(--light-gray);
            cursor: not-allowed;
        }

        .info-text {
            font-size: 0.9rem;
            color: var(--dark-gray);
            margin-top: 5px;
        }

        .btn {
            padding: 12px 25px;
            border: none;
            border-radius: var(--radius);
            font-size: 1rem;
            font-weight: 500;
            cursor: pointer;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-primary {
            background-color: var(--primary-blue);
            color: var(--white);
        }

        .btn-primary:hover {
            background-color: var(--secondary-blue);
        }

        .btn-block {
            width: 100%;
            justify-content: center;
        }

        /* Alert */
        .alert {
            padding: 15px 20px;
            border-radius: var(--radius);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .alert-error {
            background-color: rgba(220, 53, 69, 0.2);
            color: var(--danger);
            border-left: 4px solid var(--danger);
        }

        /* Profile Preview */
        .profile-preview {
            text-align: center;
            margin-bottom: 20px;
        }

        .profile-img-preview {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            border: 3px solid var(--primary-blue);
            object-fit: cover;
            margin-bottom: 15px;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .form-grid {
                grid-template-columns: 1fr;
            }
            
            .progress-steps {
                flex-direction: column;
                gap: 20px;
                align-items: flex-start;
            }
            
            .progress-steps::before {
                display: none;
            }
            
            .progress-bar {
                display: none;
            }
            
            .step {
                display: flex;
                align-items: center;
                gap: 15px;
                width: 100%;
            }
            
            .step-text {
                text-align: left;
            }
        }
    </style>
</head>
<body>
    <header class="header">
        <h1><i class="fas fa-user-check"></i> Finalizar Cadastro de Motorista</h1>
        <p>Complete seu cadastro para começar a utilizar o sistema</p>
    </header>

    <div class="main-container">
        <!-- Progress Steps -->
        <div class="progress-steps">
            <div class="progress-bar" id="progressBar"></div>
            <div class="step active" id="step1">
                <div class="step-number">1</div>
                <div class="step-text">Dados Pessoais</div>
            </div>
            <div class="step" id="step2">
                <div class="step-number">2</div>
                <div class="step-text">Documentação</div>
            </div>
            <div class="step" id="step3">
                <div class="step-number">3</div>
                <div class="step-text">Viatura</div>
            </div>
            <div class="step" id="step4">
                <div class="step-number">4</div>
                <div class="step-text">Finalizar</div>
            </div>
        </div>

        <!-- Alert Messages -->
        <?php if (isset($erro)): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i> <?php echo $erro; ?>
            </div>
        <?php endif; ?>

        <form id="form-cadastro-motorista" enctype="multipart/form-data" method="POST" action="">
            <div class="form-container">
                <!-- Seção 1: Dados Pessoais -->
                <div class="form-section">
                    <h2 class="form-section-title"><i class="fas fa-user"></i> Dados Pessoais</h2>
                    
                    <div class="profile-preview">
                        <img src="<?php echo htmlspecialchars($usuario['foto_perfil']); ?>" alt="Foto de Perfil" class="profile-img-preview" id="profilePreview">
                        <p>Pré-visualização da foto de perfil</p>
                    </div>
                    
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="nome">Nome Completo:</label>
                            <input type="text" id="nome" name="nome" value="<?php echo htmlspecialchars($usuario['nome']); ?>" readonly>
                        </div>
                        
                        <div class="form-group">
                            <label for="nome_utilizador">Nome de Utilizador:</label>
                            <input type="text" id="nome_utilizador" name="nome_utilizador" value="<?php echo htmlspecialchars($usuario['nome_utilizador']); ?>" readonly>
                        </div>
                    </div>
                    
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="data_nascimento">Data de Nascimento:</label>
                            <input type="date" id="data_nascimento" name="data_nascimento" value="<?php echo htmlspecialchars($usuario['data_nascimento']); ?>" readonly>
                            <p class="info-text">Idade: <?php echo $idade; ?> anos</p>
                        </div>
                        
                        <div class="form-group">
                            <label for="tipo_carta">Tipo de Carta:</label>
                            <input type="text" id="tipo_carta" name="tipo_carta" value="<?php echo htmlspecialchars($usuario['tipo_carta']); ?>" readonly>
                        </div>
                    </div>
                    
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="email">Email:</label>
                            <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($usuario['email']); ?>" readonly>
                        </div>
                        
                        <div class="form-group">
                            <label for="telefone">Telefone:</label>
                            <input type="text" id="telefone" name="telefone" value="<?php echo htmlspecialchars($usuario['telefone']); ?>" readonly>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="foto_perfil">Foto de Perfil:</label>
                        <input type="file" id="foto_perfil" name="foto_perfil" accept="image/*" required>
                        <p class="info-text">Formatos aceites: JPG, PNG, GIF. Tamanho máximo: 2MB</p>
                    </div>
                </div>
                
                <!-- Seção 2: Documentação -->
                <div class="form-section">
                    <h2 class="form-section-title"><i class="fas fa-id-card"></i> Documentação</h2>
                    
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="data_aquisicao_carta">Data de Aquisição da Carta:</label>
                            <input type="date" id="data_aquisicao_carta" name="data_aquisicao_carta" required max="<?php echo date('Y-m-d'); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="local_aquisicao_carta">Local de Aquisição da Carta:</label>
                            <input type="text" id="local_aquisicao_carta" name="local_aquisicao_carta" required placeholder="Ex: Maputo">
                        </div>
                    </div>
                    
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="ano_inicio_transporte">Ano de Início no Transporte:</label>
                            <input type="number" id="ano_inicio_transporte" name="ano_inicio_transporte" required min="1950" max="<?php echo date('Y'); ?>" value="<?php echo date('Y') - 5; ?>">
                            <p class="info-text">Anos de Experiência: <span id="anos_experiencia">5</span> anos</p>
                        </div>
                        
                        <div class="form-group">
                            <label for="bairro">Bairro de Residência:</label>
                            <select id="bairro" name="bairro" required>
                                <option value="">Selecione o bairro</option>
                                <?php while ($bairro = mysqli_fetch_assoc($resultBairros)): ?>
                                    <option value="<?php echo htmlspecialchars($bairro['nome']); ?>"><?php echo htmlspecialchars($bairro['nome']); ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="bi_numero">Número do Bilhete de Identidade:</label>
                            <input type="text" id="bi_numero" name="bi_numero" required placeholder="Ex: 1234567LA078">
                        </div>
                        
                        <div class="form-group">
                            <label for="bi_validade">Validade do BI:</label>
                            <input type="date" id="bi_validade" name="bi_validade" required min="<?php echo date('Y-m-d'); ?>">
                        </div>
                    </div>
                    
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="telefone_alternativo">Telefone Alternativo:</label>
                            <input type="text" id="telefone_alternativo" name="telefone_alternativo" placeholder="+258 84 123 4567">
                        </div>
                    </div>
                </div>
                
                <!-- Seção 3: Dados de Emergência -->
                <div class="form-section">
                    <h2 class="form-section-title"><i class="fas fa-exclamation-triangle"></i> Contacto de Emergência</h2>
                    
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="emergencia_nome">Nome do Contacto de Emergência:</label>
                            <input type="text" id="emergencia_nome" name="emergencia_nome" required placeholder="Nome completo">
                        </div>
                        
                        <div class="form-group">
                            <label for="emergencia_contacto">Telefone de Emergência:</label>
                            <input type="text" id="emergencia_contacto" name="emergencia_contacto" required placeholder="+258 84 123 4567">
                        </div>
                    </div>
                </div>
                
                <!-- Seção 4: Viatura e Terminais -->
                <div class="form-section">
                    <h2 class="form-section-title"><i class="fas fa-bus"></i> Viatura e Terminais</h2>
                    
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="terminal_partida">Terminal de Partida:</label>
                            <select id="terminal_partida" name="terminal_partida" required>
                                <option value="">Selecione o terminal de partida</option>
                                <?php 
                                mysqli_data_seek($resultTerminais, 0);
                                while ($terminal = mysqli_fetch_assoc($resultTerminais)): ?>
                                    <option value="<?php echo htmlspecialchars($terminal['nome']); ?>"><?php echo htmlspecialchars($terminal['nome']); ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="terminal_destino">Terminal de Destino:</label>
                            <select id="terminal_destino" name="terminal_destino" required>
                                <option value="">Selecione o terminal de destino</option>
                                <?php 
                                mysqli_data_seek($resultTerminais, 0);
                                while ($terminal = mysqli_fetch_assoc($resultTerminais)): ?>
                                    <option value="<?php echo htmlspecialchars($terminal['nome']); ?>"><?php echo htmlspecialchars($terminal['nome']); ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="viatura_id">Selecione a sua Viatura:</label>
                        <select id="viatura_id" name="viatura_id" required>
                            <option value="">Selecione uma viatura</option>
                            <?php 
                            mysqli_data_seek($resultViaturas, 0);
                            while ($viatura = mysqli_fetch_assoc($resultViaturas)): ?>
                                <option value="<?php echo $viatura['id']; ?>" data-capacidade="<?php echo $viatura['capacidade']; ?>">
                                    <?php echo $viatura['matricula'] . ' - ' . $viatura['modelo'] . ' (' . $viatura['tipo_veiculo'] . ', ' . $viatura['capacidade'] . ' lugares)'; ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                </div>
                
                <button type="submit" class="btn btn-primary btn-block">
                    <i class="fas fa-check-circle"></i> Finalizar Cadastro
                </button>
            </div>
        </form>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        $(document).ready(function() {
            // Calcular anos de experiência
            $('#ano_inicio_transporte').on('input', function() {
                const anoAtual = new Date().getFullYear();
                const anos = anoAtual - $(this).val();
                $('#anos_experiencia').text(anos);
            });
            
            // Pré-visualização da foto de perfil
            $('#foto_perfil').on('change', function(e) {
                const file = e.target.files[0];
                if (file) {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        $('#profilePreview').attr('src', e.target.result);
                    }
                    reader.readAsDataURL(file);
                }
            });
            
            // Validação do formulário
            $('#form-cadastro-motorista').on('submit', function(e) {
                let valid = true;
                let currentSection = '';
                
                // Validar cada campo obrigatório
                $(this).find('input[required], select[required]').each(function() {
                    if (!$(this).val()) {
                        valid = false;
                        currentSection = $(this).closest('.form-section');
                        $(this).addClass('error');
                    } else {
                        $(this).removeClass('error');
                    }
                });
                
                if (!valid) {
                    e.preventDefault();
                    alert('Por favor, preencha todos os campos obrigatórios.');
                    
                    // Rolar para a seção com erro
                    if (currentSection) {
                        $('html, body').animate({
                            scrollTop: $(currentSection).offset().top - 100
                        }, 500);
                    }
                }
            });
            
            // Atualizar barra de progresso
            function updateProgress() {
                const totalFields = $('#form-cadastro-motorista input[required], #form-cadastro-motorista select[required]').length;
                const filledFields = $('#form-cadastro-motorista input[required][value!=""], #form-cadastro-motorista select[required][value!=""]').length;
                
                const progress = (filledFields / totalFields) * 100;
                $('#progressBar').css('width', progress + '%');
                
                // Atualizar etapas
                if (progress >= 75) {
                    $('#step4').addClass('active');
                    $('#step3').addClass('completed');
                } else if (progress >= 50) {
                    $('#step3').addClass('active');
                    $('#step2').addClass('completed');
                } else if (progress >= 25) {
                    $('#step2').addClass('active');
                    $('#step1').addClass('completed');
                }
            }
            
            // Atualizar progresso ao preencher campos
            $('#form-cadastro-motorista input, #form-cadastro-motorista select').on('input change', updateProgress);
            
            // Inicializar progresso
            updateProgress();
        });
    </script>
</body>
</html>
<?php mysqli_close($conn); ?>