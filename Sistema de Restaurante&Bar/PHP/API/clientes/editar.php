<?php
session_start();
include '../../Conexao-e-Acesso-Seguranca/conexao.php';

if (!isset($_SESSION['usuario_id'])) {
    header("Location: ./../../../login.html");
    exit;
}

$uid = (int)$_SESSION['usuario_id'];
$sql = "SELECT * FROM usuarios WHERE id = $uid";
$res = $mysqli->query($sql);
$user = $res->fetch_assoc();

// Verifica se foi passado um ID válido
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    $_SESSION['mensagem'] = ['tipo' => 'erro', 'texto' => 'ID do cliente inválido!'];
    header("Location: index.php");
    exit;
}

$cliente_id = (int)$_GET['id'];

// Busca os dados do cliente
$sql_cliente = "SELECT * FROM clientes WHERE id = $cliente_id";
$res_cliente = $mysqli->query($sql_cliente);

if ($res_cliente->num_rows === 0) {
    $_SESSION['mensagem'] = ['tipo' => 'erro', 'texto' => 'Cliente não encontrado!'];
    header("Location: index.php");
    exit;
}

$cliente = $res_cliente->fetch_assoc();

// Processa o formulário de edição
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['atualizar'])) {
        $nome = $mysqli->real_escape_string($_POST['nome']);
        $email = $mysqli->real_escape_string($_POST['email']);
        $telefone = $mysqli->real_escape_string($_POST['telefone']);
        $endereco = $mysqli->real_escape_string($_POST['endereco']);
        $cidade = $mysqli->real_escape_string($_POST['cidade']);
        $estado = $mysqli->real_escape_string($_POST['estado']);

        $sql_update = "UPDATE clientes SET 
                      nome = '$nome',
                      email = '$email',
                      telefone = '$telefone',
                      endereco = '$endereco',
                      cidade = '$cidade',
                      estado = '$estado'
                      WHERE id = $cliente_id";

        if ($mysqli->query($sql_update)) {
            $_SESSION['mensagem'] = ['tipo' => 'sucesso', 'texto' => 'Cliente atualizado com sucesso!'];
            header("Location: index.php");
            exit;
        } else {
            $_SESSION['mensagem'] = ['tipo' => 'erro', 'texto' => 'Erro ao atualizar cliente: ' . $mysqli->error];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Cliente | <?= htmlspecialchars($user['nome']) ?></title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../../../CSS/admin5.css">
    <link rel="stylesheet" href="../../../CSS/inserir_mesa3.css">
       
</head>
<body class="admin-dashboard">
    <div class="admin-container">
        <main class="admin-main">
            <header class="admin-header">
                <div class="header-left">
                    <h1>Editar Cliente</h1>
                    <p class="welcome-message">Bem-vindo, <?= htmlspecialchars($user['nome']) ?></p>
                </div>
                <div class="header-right">
                    <a href="index.php" class="btn-secondary">
                        <i class="fas fa-arrow-left"></i> Voltar
                    </a>
                </div>
            </header>

            <?php if (isset($_SESSION['mensagem'])): ?>
                <div class="alert alert-<?= $_SESSION['mensagem']['tipo'] ?>">
                    <i class="fas <?= $_SESSION['mensagem']['tipo'] === 'sucesso' ? 'fa-check-circle' : 'fa-exclamation-circle' ?>"></i>
                    <?= $_SESSION['mensagem']['texto'] ?>
                </div>
                <?php unset($_SESSION['mensagem']); ?>
            <?php endif; ?>

            <div class="clientes-grid">
                <section class="clientes-section">
                    <form method="POST">
                        <div class="form-group">
                            <label for="nome">Nome Completo</label>
                            <input type="text" id="nome" name="nome" value="<?= htmlspecialchars($cliente['nome']) ?>" required>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="email">E-mail</label>
                                <input type="email" id="email" name="email" value="<?= htmlspecialchars($cliente['email']) ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="telefone">Telefone</label>
                                <input type="text" id="telefone" name="telefone" value="<?= htmlspecialchars($cliente['telefone']) ?>">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="endereco">Endereço</label>
                            <input type="text" id="endereco" name="endereco" value="<?= htmlspecialchars($cliente['endereco']) ?>">
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="cidade">Cidade</label>
                                <input type="text" id="cidade" name="cidade" value="<?= htmlspecialchars($cliente['cidade']) ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="estado">Estado</label>
                                <input type="text" id="estado" name="estado" maxlength="2" value="<?= htmlspecialchars($cliente['estado'] ?? "") ?>">
                            </div>
                        </div>
                        
                        <div class="form-actions">
                            <button type="button" class="btn-secondary" onclick="window.location.href='index.php'">
                                <i class="fas fa-times"></i> Cancelar
                            </button>
                            <button type="submit" class="btn-primary" name="atualizar">
                                <i class="fas fa-save"></i> Salvar Alterações
                            </button>
                        </div>
                    </form>
                </section>
            </div>
        </main>
    </div>

    <script src="../../js/admin.js"></script>
     <script src="admin5a.js"></script>
    <script>
        // Efeito de foco no primeiro campo ao carregar a página
        document.addEventListener('DOMContentLoaded', function() {
            const firstInput = document.querySelector('form input');
            if (firstInput) {
                firstInput.focus();
                firstInput.select();
            }
        });

        // Animação ao enviar o formulário
        const form = document.querySelector('form');
        if (form) {
            form.addEventListener('submit', function() {
                const submitBtn = document.querySelector('button[name="atualizar"]');
                if (submitBtn) {
                    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Salvando...';
                    submitBtn.disabled = true;
                }
            });
        }
    </script>
</body>
</html>