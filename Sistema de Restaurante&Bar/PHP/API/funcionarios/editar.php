<?php
session_start();
include '../../Conexao-e-Acesso-Seguranca/conexao.php';


// Verificação de autenticação
if (!isset($_SESSION['usuario_id'])) {
    header("Location: ./../../../login.html");
    exit;
}

// Verifica se o ID do funcionário foi passado e é válido
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    $_SESSION['mensagem'] = ['tipo' => 'erro', 'texto' => 'ID do funcionário inválido!'];
    header("Location: index.php");
    exit;
}

$id = (int)$_GET['id'];
$current_user_id = (int)$_SESSION['usuario_id'];

// Busca os dados do funcionário com prepared statement
$sql = "SELECT * FROM usuarios WHERE id = ?";
$stmt = $mysqli->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $_SESSION['mensagem'] = ['tipo' => 'erro', 'texto' => 'Funcionário não encontrado!'];
    header("Location: index.php");
    exit;
}

$funcionario = $result->fetch_assoc();
$stmt->close();

// Processa o formulário de edição
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validação de CSRF token (adicionar na sessão no login)
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $_SESSION['mensagem'] = ['tipo' => 'erro', 'texto' => 'Token de segurança inválido!'];
        header("Location: editar.php?id=$id");
        exit;
    }

    // Dados básicos - sanitização e validação
    $nome = trim($mysqli->real_escape_string($_POST['nome'] ?? ''));
    $apelido = trim($mysqli->real_escape_string($_POST['apelido'] ?? ''));
    $usuario = trim($mysqli->real_escape_string($_POST['usuario'] ?? ''));
    $email = trim($mysqli->real_escape_string($_POST['email'] ?? ''));
    $data_nascimento = !empty($_POST['data_nascimento']) ? "'".$mysqli->real_escape_string($_POST['data_nascimento'])."'" : "NULL";
    $bairro = trim($mysqli->real_escape_string($_POST['bairro'] ?? ''));
    $celular = trim($mysqli->real_escape_string($_POST['celular'] ?? ''));
    $nuit = trim($mysqli->real_escape_string($_POST['nuit'] ?? ''));
    $cartao_saude = trim($mysqli->real_escape_string($_POST['cartao_saude'] ?? ''));
    
    // Dados profissionais
    $cargo = $mysqli->real_escape_string($_POST['cargo'] ?? 'funcionario');
    $tipo = trim($mysqli->real_escape_string($_POST['tipo'] ?? ''));
    $modo_gerente = isset($_POST['modo_gerente']) ? 1 : 0;
    $estado = $mysqli->real_escape_string($_POST['estado'] ?? '');
    $data_admissao = !empty($_POST['data_admissao']) ? "'".$mysqli->real_escape_string($_POST['data_admissao'])."'" : "NULL";
    $data_contratacao = !empty($_POST['data_contratacao']) ? "'".$mysqli->real_escape_string($_POST['data_contratacao'])."'" : "NULL";
    $salario_base = (float)($_POST['salario_base'] ?? 0);
    $turno = $mysqli->real_escape_string($_POST['turno'] ?? 'laboral');
    $nivel_acesso = $mysqli->real_escape_string($_POST['nivel_acesso'] ?? 'funcionario');
    $status = $mysqli->real_escape_string($_POST['status'] ?? 'ativo');
    $modo_plus = isset($_POST['modo_plus']) ? 1 : 0;

    // Validações básicas
    if (empty($nome) || empty($email)) {
        $_SESSION['mensagem'] = ['tipo' => 'erro', 'texto' => 'Nome e e-mail são obrigatórios!'];
        header("Location: editar.php?id=$id");
        exit;
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['mensagem'] = ['tipo' => 'erro', 'texto' => 'E-mail inválido!'];
        header("Location: editar.php?id=$id");
        exit;
    }

    // Verifica se o nome de usuário já existe para outro usuário
    $checkUsuarioSql = "SELECT id FROM usuarios WHERE usuario = ? AND id != ? LIMIT 1";
    $checkStmt = $mysqli->prepare($checkUsuarioSql);
    $checkStmt->bind_param("si", $usuario, $id);
    $checkStmt->execute();
    $checkResult = $checkStmt->get_result();
    
    if ($checkResult && $checkResult->num_rows > 0) {
        $_SESSION['mensagem'] = ['tipo' => 'erro', 'texto' => 'Nome de usuário já está em uso por outro funcionário!'];
        header("Location: editar.php?id=$id");
        exit;
    }
    $checkStmt->close();

    // Verifica se o e-mail já existe para outro usuário    
    $checkEmailSql = "SELECT id FROM usuarios WHERE email = ? AND id != ? LIMIT 1"; 
    $checkEmailStmt = $mysqli->prepare($checkEmailSql); 
    $checkEmailStmt->bind_param("si", $email, $id); 
    $checkEmailStmt->execute(); 
    $checkEmailResult = $checkEmailStmt->get_result();  
    if ($checkEmailResult && $checkEmailResult->num_rows > 0) {
        $_SESSION['mensagem'] = ['tipo' => 'erro', 'texto' => 'E-mail já está em uso por outro funcionário!'];
        header("Location: editar.php?id=$id");
        exit;
    }   
    $checkEmailStmt->close();   

    
    // Verifica se foi enviada uma nova senha
    $senha_sql = "";
    if (!empty($_POST['senha'])) {
        if (strlen($_POST['senha']) < 6) {
            $_SESSION['mensagem'] = ['tipo' => 'erro', 'texto' => 'A senha deve ter pelo menos 6 caracteres!'];
            header("Location: editar.php?id=$id");
            exit;
        }
        $senha = password_hash($_POST['senha'], PASSWORD_DEFAULT);
        $senha_sql = ", senha = ?";
    }
    
    // Monta a query de atualização com prepared statement
    $sql = "UPDATE usuarios SET 
            nome = ?,
            apelido = ?,
            usuario = ?,
            email = ?,
            data_nascimento = $data_nascimento,
            bairro = ?,
            celular = ?,
            nuit = ?,
            cartao_saude = ?,
            cargo = ?,
            tipo = ?,
            modo_gerente = ?,
            estado = ?,
            data_admissao = $data_admissao,
            data_contratacao = $data_contratacao,
            salario_base = ?,
            turno = ?,
            nivel_acesso = ?,
            status = ?,
            modo_plus = ?
            $senha_sql
            WHERE id = ?";
    
    $stmt = $mysqli->prepare($sql);
    
    if (!empty($senha_sql)) {
        $stmt->bind_param("sssssssssssssdsssii", 
            $nome, $apelido, $usuario, $email, $bairro, $celular, $nuit, 
            $cartao_saude, $cargo, $tipo, $modo_gerente, $estado, $salario_base, 
            $turno, $nivel_acesso, $status, $modo_plus, $senha, $id);
    } else {
        $stmt->bind_param("ssssssssssssdsssii", 
            $nome, $apelido, $usuario, $email, $bairro, $celular, $nuit, 
            $cartao_saude, $cargo, $tipo, $modo_gerente, $estado, $salario_base, 
            $turno, $nivel_acesso, $status, $modo_plus, $id);
    }
    
    if ($stmt->execute()) {
        $_SESSION['mensagem'] = ['tipo' => 'sucesso', 'texto' => 'Funcionário atualizado com sucesso!'];
    } else {
        $_SESSION['mensagem'] = ['tipo' => 'erro', 'texto' => 'Erro ao atualizar funcionário: ' . $stmt->error];
    }
    
    $stmt->close();
    header("Location: index.php");
    exit;
}

// Gera token CSRF se não existir
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Funcionário | <?= htmlspecialchars($funcionario['nome']) ?></title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">
      <link rel="stylesheet" href="../../../CSS/admin5b.css">
    <style>
        /* Estilos melhorados para os botões */
        .form-actions {
            display: flex;
            justify-content: flex-end;
            gap: 1rem;
            margin-top: 2rem;
            padding-top: 1.5rem;
            border-top: 1px solid #eee;
        }
        
        .btn {
            padding: 0.8rem 1.5rem;
            border-radius: 8px;
            font-weight: 500;
            font-size: 0.9rem;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            cursor: pointer;
            border: none;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        
        .btn i {
            font-size: 0.9em;
        }
        
        .btn-secondary {
            background: #f1f3f5;
            color: #495057;
        }
        
        .btn-secondary:hover {
            background: #e9ecef;
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
        
        .btn-primary {
            background: #4dabf7;
            color: white;
        }
        
        .btn-primary:hover {
            background: #339af0;
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(77, 171, 247, 0.3);
        }
        
        .btn-danger {
            background: #ff6b6b;
            color: white;
        }
        
        .btn-danger:hover {
            background: #fa5252;
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(255, 107, 107, 0.3);
        }
        
        /* Efeito de loading */
        .btn-loading {
            position: relative;
            color: transparent !important;
            pointer-events: none;
        }
        
        .btn-loading::after {
            content: "";
            position: absolute;
            width: 16px;
            height: 16px;
            top: 50%;
            left: 50%;
            margin: -8px 0 0 -8px;
            border: 2px solid rgba(255,255,255,0.3);
            border-top-color: white;
            border-radius: 50%;
            animation: spin 0.8s linear infinite;
        }
        
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
        
        /* Animações */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .animate-fade-in {
            animation: fadeIn 0.5s ease-out forwards;
        }
        
        /* Layout responsivo */
        @media (max-width: 768px) {
            .form-actions {
                flex-direction: column;
            }
            
            .btn {
                width: 100%;
                justify-content: center;
            }
        }
    </style>
</head>
<body class="admin-dashboard">
    <div class="admin-container">
        <main class="admin-main">
            <header class="admin-header animate-fade-in" style="animation-delay: 0.1s">
                <div class="header-left">
                    <h1><i class="fas fa-user-edit"></i> Editar Funcionário</h1>
                    <p class="welcome-message">Editando: <?= htmlspecialchars($funcionario['nome']) ?></p>
                </div>
                <a href="index.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Voltar
                </a>
            </header>

            <?php if (isset($_SESSION['mensagem'])): ?>
                <div class="alert alert-<?= $_SESSION['mensagem']['tipo'] ?> animate-fade-in" style="animation-delay: 0.2s">
                    <?= $_SESSION['mensagem']['texto'] ?>
                </div>
                <?php unset($_SESSION['mensagem']); ?>
            <?php endif; ?>

            <form method="POST" class="form-edit">
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                
                <!-- Seção de Informações Pessoais -->
                <section class="form-section animate-fade-in" style="animation-delay: 0.3s">
                    <h3><i class="fas fa-user-circle"></i> Informações Pessoais</h3>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="nome">Nome Completo*</label>
                            <input type="text" id="nome" name="nome" value="<?= htmlspecialchars($funcionario['nome']) ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="apelido">Apelido</label>
                            <input type="text" id="apelido" name="apelido" value="<?= htmlspecialchars($funcionario['apelido'] ?? '') ?>">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="usuario">Nome de Usuário</label>
                            <input type="text" id="usuario" name="usuario" value="<?= htmlspecialchars($funcionario['usuario'] ?? '') ?>">
                        </div>
                        <div class="form-group">
                            <label for="email">E-mail*</label>
                            <input type="email" id="email" name="email" value="<?= htmlspecialchars($funcionario['email'] ?? '') ?>" required>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="data_nascimento">Data de Nascimento</label>
                            <input type="date" id="data_nascimento" name="data_nascimento" value="<?= htmlspecialchars($funcionario['data_nascimento'] ?? '') ?>">
                        </div>
                        <div class="form-group">
                            <label for="idade">Idade</label>
                            <input type="number" id="idade" name="idade" value="<?= htmlspecialchars($funcionario['idade'] ?? '') ?>">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="celular">Celular</label>
                            <input type="text" id="celular" name="celular" value="<?= htmlspecialchars($funcionario['celular'] ?? '') ?>">
                        </div>
                        <div class="form-group">
                            <label for="nuit">NUIT</label>
                            <input type="text" id="nuit" name="nuit" value="<?= htmlspecialchars($funcionario['nuit'] ?? '') ?>">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="cartao_saude">Cartão de Saúde</label>
                            <input type="text" id="cartao_saude" name="cartao_saude" value="<?= htmlspecialchars($funcionario['cartao_saude'] ?? '') ?>">
                        </div>
                        <div class="form-group">
                            <label for="senha">Nova Senha (deixe em branco para manter)</label>
                            <input type="password" id="senha" name="senha" placeholder="Mínimo 6 caracteres">
                        </div>
                    </div>
                </section>

                <!-- Seção de Endereço -->
                <section class="form-section animate-fade-in" style="animation-delay: 0.4s">
                    <h3><i class="fas fa-map-marker-alt"></i> Endereço</h3>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="bairro">Bairro</label>
                            <input type="text" id="bairro" name="bairro" value="<?= htmlspecialchars($funcionario['bairro'] ?? '') ?>">
                        </div>
                        <div class="form-group">
                            <label for="estado">Estado</label>
                            <input type="text" id="estado" name="estado" value="<?= htmlspecialchars($funcionario['estado'] ?? '') ?>">
                        </div>
                    </div>
                </section>

                <!-- Seção de Informações Profissionais -->
                <section class="form-section animate-fade-in" style="animation-delay: 0.5s">
                    <h3><i class="fas fa-briefcase"></i> Informações Profissionais</h3>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="cargo">Cargo*</label>
                            <select id="cargo" name="cargo" required>
                                <option value="funcionario-plus" <?= ($funcionario['cargo'] ?? '') === 'funcionario-plus' ? 'selected' : '' ?>>Funcionário Plus</option>
                                <option value="funcionario-balcao" <?= ($funcionario['cargo'] ?? '') === 'funcionario-balcao' ? 'selected' : '' ?>>Funcionário Balcão</option>
                                <option value="funcionario-interacao" <?= ($funcionario['cargo'] ?? '') === 'funcionario-interacao' ? 'selected' : '' ?>>Funcionário Interação</option>
                                <option value="gerente" <?= ($funcionario['cargo'] ?? '') === 'gerente' ? 'selected' : '' ?>>Gerente</option>
                                <option value="patrao" <?= ($funcionario['cargo'] ?? '') === 'patrao' ? 'selected' : '' ?>>Patrão</option>
                                <option value="administrador" <?= ($funcionario['cargo'] ?? '') === 'administrador' ? 'selected' : '' ?>>Administrador</option>
                                <option value="outros" <?= ($funcionario['cargo'] ?? '') === 'outros' ? 'selected' : '' ?>>Outros</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="nivel_acesso">Nível de Acesso</label>
                            <select id="nivel_acesso" name="nivel_acesso">
                                <option value="funcionario-interacao" <?= ($funcionario['nivel_acesso'] ?? '') === 'funcionario-interacao' ? 'selected' : '' ?>>Funcionário Interação</option>
                                <option value="funcionario-balcao" <?= ($funcionario['nivel_acesso'] ?? '') === 'funcionario-balcao' ? 'selected' : '' ?>>Funcionário Balcão</option>
                                <option value="funcionario-plus" <?= ($funcionario['nivel_acesso'] ?? '') === 'funcionario-plus' ? 'selected' : '' ?>>Funcionário Plus</option>
                                <option value="gerente" <?= ($funcionario['nivel_acesso'] ?? '') === 'gerente' ? 'selected' : '' ?>>Gerente</option>
                                <option value="patrao" <?= ($funcionario['nivel_acesso'] ?? '') === 'patrao' ? 'selected' : '' ?>>Patrão</option>
                                <option value="admin" <?= ($funcionario['nivel_acesso'] ?? '') === 'admin' ? 'selected' : '' ?>>Admin</option>
                                <option value="administrador" <?= ($funcionario['nivel_acesso'] ?? '') === 'administrador' ? 'selected' : '' ?>>Administrador</option>
                                <option value="dep-rh" <?= ($funcionario['nivel_acesso'] ?? '') === 'dep-rh' ? 'selected' : '' ?>>Departamento RH</option>
                                <option value="dep-tic" <?= ($funcionario['nivel_acesso'] ?? '') === 'dep-tic' ? 'selected' : '' ?>>Departamento TIC</option>
                                <option value="dep-outros" <?= ($funcionario['nivel_acesso'] ?? '') === 'dep-outros' ? 'selected' : '' ?>>Outros Departamentos</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="tipo">Tipo</label>
                            <input type="text" id="tipo" name="tipo" value="<?= htmlspecialchars($funcionario['tipo'] ?? '') ?>">
                        </div>
                        <div class="form-group">
                            <label for="turno">Turno</label>
                            <select id="turno" name="turno">
                                <option value="laboral" <?= ($funcionario['turno'] ?? '') === 'laboral' ? 'selected' : '' ?>>Laboral</option>
                                <option value="pois-laboral" <?= ($funcionario['turno'] ?? '') === 'pois-laboral' ? 'selected' : '' ?>>Pós-Laboral</option>
                                <option value="meio-turno-manha" <?= ($funcionario['turno'] ?? '') === 'meio-turno-manha' ? 'selected' : '' ?>>Meio Turno Manhã</option>
                                <option value="meio-turno-tarde" <?= ($funcionario['turno'] ?? '') === 'meio-turno-tarde' ? 'selected' : '' ?>>Meio Turno Tarde</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="data_admissao">Data de Admissão</label>
                            <input type="date" id="data_admissao" name="data_admissao" value="<?= htmlspecialchars($funcionario['data_admissao'] ?? '') ?>">
                        </div>
                        <div class="form-group">
                            <label for="data_contratacao">Data de Contratação</label>
                            <input type="date" id="data_contratacao" name="data_contratacao" value="<?= htmlspecialchars($funcionario['data_contratacao'] ?? '') ?>">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="salario_base">Salário Base</label>
                            <input type="number" step="0.01" id="salario_base" name="salario_base" value="<?= htmlspecialchars($funcionario['salario_base'] ?? '0') ?>">
                        </div>
                        <div class="form-group">
                            <label for="status">Status</label>
                            <select id="status" name="status">
                                <option value="ativo" <?= ($funcionario['status'] ?? '') === 'ativo' ? 'selected' : '' ?>>Ativo</option>
                                <option value="inativo" <?= ($funcionario['status'] ?? '') === 'inativo' ? 'selected' : '' ?>>Inativo</option>
                                <option value="suspenso" <?= ($funcionario['status'] ?? '') === 'suspenso' ? 'selected' : '' ?>>Suspenso</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Modo Gerente</label>
                            <div class="checkbox-wrapper">
                                <label class="toggle-switch">
                                    <input type="checkbox" name="modo_gerente" <?= ($funcionario['modo_gerente'] ?? 0) ? 'checked' : '' ?>>
                                    <span class="toggle-slider"></span>
                                </label>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Modo Plus</label>
                            <div class="checkbox-wrapper">
                                <label class="toggle-switch">
                                    <input type="checkbox" name="modo_plus" <?= ($funcionario['modo_plus'] ?? 0) ? 'checked' : '' ?>>
                                    <span class="toggle-slider"></span>
                                </label>
                            </div>
                        </div>
                    </div>
                </section>

                <div class="form-actions animate-fade-in" style="animation-delay: 0.6s">
                    <a href="index.php" class="btn btn-secondary">
                        <i class="fas fa-times"></i> Cancelar
                    </a>
                    
                    <?php if($funcionario['id'] != $current_user_id): ?>
                    <a href="excluir.php?id=<?= $funcionario['id'] ?>" class="btn btn-danger" id="btn-excluir">
                        <i class="fas fa-trash-alt"></i> Excluir
                    </a>
                    <?php endif; ?>
                    
                    <button type="submit" class="btn btn-primary" id="btn-salvar">
                        <i class="fas fa-save"></i> Salvar Alterações
                    </button>
                </div>
            </form>
        </main>
    </div>
<script src="botoes.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
    <script>
    $(document).ready(function() {
        // Confirmação antes de excluir
        $('#btn-excluir').on('click', function(e) {
            if (!confirm('Tem certeza que deseja excluir este funcionário?\nEsta ação não pode ser desfeita.')) {
                e.preventDefault();
            }
        });
        
        // Validação do formulário
        $('form').on('submit', function(e) {
            let isValid = true;
            const $btn = $('#btn-salvar');
            
            // Validação básica
            if ($('#nome').val().trim() === '') {
                alert('O nome é obrigatório!');
                isValid = false;
            }
            
            if ($('#email').val().trim() === '' || !$('#email').val().includes('@')) {
                alert('Por favor, insira um e-mail válido!');
                isValid = false;
            }
            
            if ($('#senha').val().length > 0 && $('#senha').val().length < 6) {
                alert('A senha deve ter pelo menos 6 caracteres!');
                isValid = false;
            }
            
            if (isValid) {
                $btn.addClass('btn-loading');
                $btn.prop('disabled', true);
            } else {
                e.preventDefault();
            }
            
            return isValid;
        });
        
        // Efeito hover nos botões
        $('.btn').hover(
            function() {
                $(this).css('transform', 'translateY(-2px)');
            },
            function() {
                $(this).css('transform', 'translateY(0)');
            }
        );
        
        // Máscara para campos específicos
        $('#celular').on('input', function() {
            $(this).val($(this).val().replace(/\D/g, ''));
        });
    });
    </script>
</body>
</html>