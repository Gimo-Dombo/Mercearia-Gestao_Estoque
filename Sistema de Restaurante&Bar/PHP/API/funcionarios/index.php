<?php
session_start();
include '../../Conexao-e-Acesso-Seguranca/conexao.php';

// Verificação de segurança reforçada
if (!isset($_SESSION['usuario_id'])) {
    header("Location:./../../../login.html");
    exit();
}

// Verificação de cargo (descomente se necessário)
/*
if (!in_array($_SESSION['usuario_cargo'], ['administrador', 'gerente', 'rh'])) {
    header("Location: /dashboard.php");
    exit();
}
*/

// Proteção contra CSRF
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Obter informações do usuário atual com prepared statement
$uid = (int)$_SESSION['usuario_id'];
$stmt = $mysqli->prepare("SELECT id, nome, email, cargo, ativo FROM usuarios WHERE id = ?");
$stmt->bind_param("i", $uid);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user) {
    session_destroy();
    header("Location:./../../../login.html");
    exit();
}

// CRUD de Funcionários
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verificação CSRF
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $_SESSION['mensagem'] = ['tipo' => 'erro', 'texto' => 'Token de segurança inválido!'];
        header("Location: index.php");
        exit();
    }

    if (isset($_POST['adicionar'])) {
        // Validação dos dados
        $required = ['nome', 'email', 'senha', 'cargo', 'nivel_acesso'];
        foreach ($required as $field) {
            if (empty($_POST[$field])) {
                $_SESSION['mensagem'] = ['tipo' => 'erro', 'texto' => "O campo $field é obrigatório!"];
                header("Location: index.php");
                exit();
            }
        }

        // Sanitização
        $nome = $mysqli->real_escape_string(trim($_POST['nome']));
        $email = $mysqli->real_escape_string(trim($_POST['email']));
        $cargo = $mysqli->real_escape_string($_POST['cargo']);
        $nivel_acesso = $mysqli->real_escape_string($_POST['nivel_acesso']);
        $status = isset($_POST['status']) && $_POST['status'] === 'ativo' ? 1 : 0;
        
        // Verificar se email já existe
        $stmt = $mysqli->prepare("SELECT id FROM usuarios WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $_SESSION['mensagem'] = ['tipo' => 'erro', 'texto' => 'Este e-mail já está cadastrado!'];
            header("Location: index.php");
            exit();
        }
        $stmt->close();

        // Hash da senha
        $senha = password_hash($_POST['senha'], PASSWORD_DEFAULT);
        
        // Inserção com prepared statement
        $stmt = $mysqli->prepare("INSERT INTO usuarios 
            (nome, email, senha, cargo, nivel_acesso, ativo, ultimo_login, data_criacao) 
            VALUES (?, ?, ?, ?, ?, ?, NULL, NOW())");
        $stmt->bind_param("sssssi", $nome, $email, $senha, $cargo, $nivel_acesso, $status);
        
        if ($stmt->execute()) {
            $_SESSION['mensagem'] = ['tipo' => 'sucesso', 'texto' => 'Funcionário adicionado com sucesso!'];
            
            // Registrar ação no log (implemente sua tabela de logs)
            // logAction($uid, "Adicionou funcionário: $nome ($email)");
        } else {
            $_SESSION['mensagem'] = ['tipo' => 'erro', 'texto' => 'Erro ao adicionar funcionário!'];
        }
        $stmt->close();
    }
    
    header("Location: index.php");
    exit();
}

// Listar funcionários com paginação
$pagina = isset($_GET['pagina']) ? (int)$_GET['pagina'] : 1;
$por_pagina = 10;
$offset = ($pagina - 1) * $por_pagina;

// Consulta com contagem total para paginação
$total_funcionarios = $mysqli->query("SELECT COUNT(*) as total FROM usuarios")->fetch_assoc()['total'];
$total_paginas = ceil($total_funcionarios / $por_pagina);

$funcionarios = $mysqli->query("
    SELECT id, nome, email, cargo, ativo, ultimo_login 
    FROM usuarios 
    ORDER BY cargo, nome 
    LIMIT $offset, $por_pagina
");
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gerenciar Funcionários | <?= htmlspecialchars($user['nome'], ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/toastify-js/src/toastify.min.css">
     <link rel="stylesheet" href="../../../CSS/admin5bb.css">
    <link rel="stylesheet" href="../../../CSS/admin5.css">
    
</head>
<body class="admin-dashboard">
    <div class="admin-container">
        <main class="admin-main">
            <header class="admin-header">
                <div class="header-left">
                    <h1>Gerenciar Funcionários</h1>
                    <p class="welcome-message">Bem-vindo, <?= htmlspecialchars($user['nome'], ENT_QUOTES, 'UTF-8') ?></p>
                </div>
                <div class="header-right">
                    <button class="btn-primary" id="abrir-modal">
                        <i class="fas fa-plus"></i> Adicionar Funcionário
                    </button>
                </div>
            </header>

            <?php if (isset($_SESSION['mensagem'])): ?>
                <div class="alert alert-<?= $_SESSION['mensagem']['tipo'] ?>">
                    <?= htmlspecialchars($_SESSION['mensagem']['texto'], ENT_QUOTES, 'UTF-8') ?>
                </div>
                <?php unset($_SESSION['mensagem']); ?>
            <?php endif; ?>

            <div class="search-container">
                <input type="text" id="search-input" placeholder="Pesquisar funcionários...">
            </div>

            <div class="funcionarios-grid">
                <section class="funcionarios-section">
                    <div class="funcionarios-table">
                        <table id="funcionarios-table">
                            <thead>
                                <tr>
                                    <th>Nome</th>
                                    <th>E-mail</th>
                                    <th>Cargo</th>
                                    <th>Último Login</th>
                                    <th>Status</th>
                                    <th>Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($funcionario = $funcionarios->fetch_assoc()): ?>
                                <tr data-id="<?= $funcionario['id'] ?>">
                                    <td>
                                        <?= htmlspecialchars($funcionario['nome'], ENT_QUOTES, 'UTF-8') ?>
                                        <?= $funcionario['id'] == $uid ? '<span class="badge">Você</span>' : '' ?>
                                    </td>
                                    <td><?= htmlspecialchars($funcionario['email'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= ucfirst(htmlspecialchars($funcionario['cargo'], ENT_QUOTES, 'UTF-8')) ?></td>
                                    <td>
                                        <?= $funcionario['ultimo_login'] ? date('d/m/Y H:i', strtotime($funcionario['ultimo_login'])) : 'Nunca' ?>
                                    </td>
                                    <td>
                                        <span class="status-badge <?= $funcionario['ativo'] ? 'ativo' : 'inativo' ?>">
                                            <?= $funcionario['ativo'] ? 'Ativo' : 'Inativo' ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="editar.php?id=<?= $funcionario['id'] ?>" class="btn-editar" title="Editar">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <?php if ($funcionario['id'] != $uid): ?>
                                        <a href="excluir.php?id=<?= $funcionario['id'] ?>" class="btn-excluir" title="Excluir" onclick="return confirm('Tem certeza que deseja excluir este funcionário?')">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                        <button class="btn-toggle-status" data-id="<?= $funcionario['id'] ?>" title="<?= $funcionario['ativo'] ? 'Desativar' : 'Ativar' ?>">
                                            <i class="fas fa-power-off"></i>
                                        </button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Paginação -->
                    <?php if ($total_paginas > 1): ?>
                    <div class="pagination">
                        <?php if ($pagina > 1): ?>
                            <a href="?pagina=<?= $pagina - 1 ?>">&laquo;</a>
                        <?php endif; ?>

                        <?php for ($i = 1; $i <= $total_paginas; $i++): ?>
                            <a href="?pagina=<?= $i ?>" <?= $i == $pagina ? 'class="active"' : '' ?>><?= $i ?></a>
                        <?php endfor; ?>

                        <?php if ($pagina < $total_paginas): ?>
                            <a href="?pagina=<?= $pagina + 1 ?>">&raquo;</a>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                </section>
            </div>
        </main>
    </div>

    <!-- Modal Adicionar Funcionário -->
    <div class="modal" id="modal-funcionario">
        <div class="modal-content">
            <span class="close-modal">&times;</span>
            <h2>Adicionar Novo Funcionário</h2>
            
            <form method="POST" id="form-funcionario">
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                
                <!-- Dados Básicos -->
                <div class="form-row">
                    <div class="form-group">
                        <label for="nome">Nome Completo*</label>
                        <input type="text" id="nome" name="nome" required minlength="3">
                    </div>
                    <div class="form-group">
                        <label for="apelido">Apelido</label>
                        <input type="text" id="apelido" name="apelido">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="email">E-mail*</label>
                        <input type="email" id="email" name="email" required>
                        <small class="error-message" id="email-error"></small>
                    </div>
                    <div class="form-group">
                        <label for="usuario">Nome de Usuário</label>
                        <input type="text" id="usuario" name="usuario">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="senha">Senha*</label>
                        <input type="password" id="senha" name="senha" required minlength="6">
                        <small class="form-text">Mínimo de 6 caracteres</small>
                    </div>
                    <div class="form-group">
                        <label for="confirmar_senha">Confirmar Senha*</label>
                        <input type="password" id="confirmar_senha" name="confirmar_senha" required>
                        <small class="error-message" id="senha-error"></small>
                    </div>
                </div>

                <!-- Informações Profissionais -->
                <div class="form-row">
                    <div class="form-group">
                        <label for="cargo">Cargo*</label>
                        <select id="cargo" name="cargo" required>
                            <option value="">Selecione um cargo</option>
                            <option value="funcionario">Funcionário</option>
                            <option value="funcionario-plus">Funcionário Plus</option>
                            <option value="funcionario-balcao">Funcionário Balcão</option>
                            <option value="funcionario-interacao">Funcionário Interação</option>
                            <option value="gerente">Gerente</option>
                            <option value="administrador">Administrador</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="nivel_acesso">Nível de Acesso*</label>
                        <select id="nivel_acesso" name="nivel_acesso" required>
                            <option value="">Selecione um nível</option>
                            <option value="basico">Básico</option>
                            <option value="intermediario">Intermediário</option>
                            <option value="avancado">Avançado</option>
                            <option value="admin">Administrador</option>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="turno">Turno</label>
                        <select id="turno" name="turno">
                            <option value="laboral">Laboral</option>
                            <option value="pois-laboral">Pós-Laboral</option>
                            <option value="meio-turno-manha">Meio Turno (Manhã)</option>
                            <option value="meio-turno-tarde">Meio Turno (Tarde)</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="status">Status*</label>
                        <select id="status" name="status" required>
                            <option value="ativo" selected>Ativo</option>
                            <option value="inativo">Inativo</option>
                        </select>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="button" class="btn-secondary" id="cancelar">Cancelar</button>
                    <button type="submit" class="btn-primary" name="adicionar" id="btn-submit">Adicionar Funcionário</button>
                </div>
            </form>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/toastify-js"></script>
    <script src="../../js/admin.js"></script>
    <script src="botoes.js"></script>
    <script>
        // Modal
        const modal = document.getElementById('modal-funcionario');
        const btnAbrir = document.getElementById('abrir-modal');
        const btnFechar = document.querySelector('.close-modal');
        const btnCancelar = document.getElementById('cancelar');
        
        btnAbrir.addEventListener('click', () => {
            modal.style.display = 'block';
            document.getElementById('nome').focus();
        });
        
        const fecharModal = () => {
            modal.style.display = 'none';
            document.getElementById('form-funcionario').reset();
            $('.error-message').text('');
        };
        
        btnFechar.addEventListener('click', fecharModal);
        btnCancelar.addEventListener('click', fecharModal);
        
        // Fechar modal ao clicar fora
        window.addEventListener('click', (event) => {
            if (event.target === modal) {
                fecharModal();
            }
        });

        // Validação de formulário
        $(document).ready(function() {
            // Validação de email
            $('#email').on('blur', function() {
                const email = $(this).val();
                if (email.length > 0 && !isValidEmail(email)) {
                    $('#email-error').text('Por favor, insira um e-mail válido');
                } else {
                    $('#email-error').text('');
                }
            });

            // Validação de senha
            $('#confirmar_senha').on('keyup', function() {
                const senha = $('#senha').val();
                const confirmarSenha = $(this).val();
                
                if (confirmarSenha.length > 0 && senha !== confirmarSenha) {
                    $('#senha-error').text('As senhas não coincidem');
                    $('#btn-submit').prop('disabled', true);
                } else {
                    $('#senha-error').text('');
                    $('#btn-submit').prop('disabled', false);
                }
            });

            // Pesquisa em tempo real
            $('#search-input').on('keyup', function() {
                const value = $(this).val().toLowerCase();
                $('#funcionarios-table tbody tr').filter(function() {
                    $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1)
                });
            });

            // Alternar status do funcionário
            $('.btn-toggle-status').on('click', function() {
                const id = $(this).data('id');
                const btn = $(this);
                
                if (confirm('Tem certeza que deseja alterar o status deste funcionário?')) {
                    $.post('toggle_status.php', { id: id }, function(response) {
                        if (response.success) {
                            // Atualizar visualização
                            const badge = btn.closest('tr').find('.status-badge');
                            if (response.newStatus) {
                                badge.removeClass('inativo').addClass('ativo').text('Ativo');
                                btn.attr('title', 'Desativar');
                            } else {
                                badge.removeClass('ativo').addClass('inativo').text('Inativo');
                                btn.attr('title', 'Ativar');
                            }
                            
                            Toastify({
                                text: "Status alterado com sucesso!",
                                duration: 3000,
                                close: true,
                                gravity: "top",
                                position: "right",
                                backgroundColor: "#28a745",
                            }).showToast();
                        } else {
                            Toastify({
                                text: "Erro ao alterar status: " + response.message,
                                duration: 3000,
                                close: true,
                                gravity: "top",
                                position: "right",
                                backgroundColor: "#dc3545",
                            }).showToast();
                        }
                    }, 'json').fail(function() {
                        Toastify({
                            text: "Erro na comunicação com o servidor",
                            duration: 3000,
                            close: true,
                            gravity: "top",
                            position: "right",
                            backgroundColor: "#dc3545",
                        }).showToast();
                    });
                }
            });
        });

        function isValidEmail(email) {
            const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            return re.test(email);
        }
    </script>
</body>
</html>