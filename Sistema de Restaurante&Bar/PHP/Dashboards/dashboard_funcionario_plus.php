<?php
// Inicialização da sessão e includes
session_start();
require __DIR__ . '/../Conexao-e-Acesso-Seguranca/conexao.php';
//require __DIR__ . '/../../../acesso.php';
//require __DIR__ . '/../../../funcoes_logs.php';

$uid = (int)$_SESSION['usuario_id'];
$res = $mysqli->query("SELECT nome, cargo FROM usuarios WHERE id = $uid");
$current_user = $res->fetch_assoc();
echo "<p>Usuário atual: {$current_user['nome']} ({$current_user['cargo']})</p>";

// Verificação de acesso
//verificar_acesso(['funcionario-plus', 'gerente', 'patrao']);

// Obter informações do usuário logado
$uid = (int)$_SESSION['usuario_id'];
$sql = "SELECT * FROM usuarios WHERE id = $uid";
$res = $mysqli->query($sql);
$user = $res->fetch_assoc();

// Processamento de alteração de cargo
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['alterar_cargo'])) {
    $id_funcionario = (int)$_POST['id_funcionario'];
    $novo_cargo = $_POST['novo_cargo'];

    if (in_array($novo_cargo, ['funcionario-interacao', 'funcionario-plus'])) {
        $stmt = $mysqli->prepare("UPDATE usuarios SET cargo = ? WHERE id = ?");
        $stmt->bind_param('si', $novo_cargo, $id_funcionario);
        $stmt->execute();
        $stmt->close();
        header("Location: ".$_SERVER['PHP_SELF']);
        exit();
    }
}

// Obter lista de funcionários (exceto gerentes e patrão)
$lista = $mysqli->query("SELECT id, nome, cargo FROM usuarios WHERE cargo NOT IN ('gerente','patrao')");
if (!$lista) {
    die("Erro na consulta: " . $mysqli->error);
}

// Processamento do modo plus (via AJAX)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['modo_plus'])) {
    header('Content-Type: application/json');
    $id_funcionario = (int)$_POST['id_funcionario'];
    $modo_plus = (int)$_POST['modo_plus'];

    $stmt = $mysqli->prepare("UPDATE usuarios SET modo_plus = ? WHERE id = ?");
    if ($stmt->execute([$modo_plus, $id_funcionario])) {
        echo json_encode(['status' => 'sucesso', 'mensagem' => 'Status atualizado com sucesso.']);
    } else {
        echo json_encode(['status' => 'erro', 'mensagem' => 'Erro ao atualizar.']);
    }
    exit();
}

// Obter logs do sistema
//$logs = buscarLogs($mysqli);
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Gerente</title>
     <link rel="stylesheet" href="../../CSS/plus.css">
  <link rel="stylesheet" href="../../CSS/admin5b.css">

    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body>
    <!-- Sidebar -->
    <aside class="sidebar">
        <div class="logo">
            <span class="icon">🍽️</span>
            <span class="title">Restaurante & Bar</span>
        </div>
        <nav>
            <a href="#"><i class="lucide lucide-home"></i> Dashboard</a>
            <a href="#"><i class="lucide lucide-users"></i> Funcionários</a>
            <a href="./funcionarios/caixa_balcao.php"><i class="lucide lucide-users"></i> Registo no Caixa</a>
                   <a href="./funcionarios/admin.php"><i class="lucide lucide-calendar"></i> Admin </a>  
            <a href="./funcionarios/atendimento.php"><i class="lucide lucide-user"></i> Atendimento </a>
            <a href="./funcionarios/caixa.php"><i class="lucide lucide-edit"></i> Caixa </a>
            <a href="./funcionarios/cozinha.php"><i class="lucide lucide-box"></i> Cozinha </a>
            <a href="./funcionarios/garcon.php"><i class="lucide lucide-clock"></i> Garcon </a>
            <a href="./funcionarios/relatorios.php"><i class="lucide lucide-sun"></i> Relatorios </a>
  
            <a href="dashboard_patrao.php"><i class="lucide lucide-file-bar-chart"></i> Relatórios</a>
            <a href="logout.php"><i class="lucide lucide-log-out"></i> Sair</a>
        </nav>
        <div class="theme-toggle">
            <label class="switch">
                <input type="checkbox" id="themeToggle">
                <span class="slider"></span>
            </label>
            <span>Tema Escuro</span>
        </div>
    </aside>

    <!-- Conteúdo principal -->
    <main class="main-content">
        <h1>Olá, Gerente <?= htmlspecialchars($user['nome'], ENT_QUOTES, 'UTF-8') ?></h1>

        <!-- Sessão de Feedback -->
        <?php if (!empty($mensagem)) : ?>
            <div class="mensagem"><?= htmlspecialchars($mensagem, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <div class="container-flex">
            <!-- Formulário de Perfil -->
            <form method="POST" action="atualizar_perfil.php" class="perfil-form">
                <fieldset>
                    <legend>Seu Perfil</legend>
                    <label for="nome">Nome:</label>
                    <input type="text" id="nome" name="nome" value="<?= htmlspecialchars($user['nome'], ENT_QUOTES, 'UTF-8') ?>" required>

                    <label for="celular">Celular:</label>
                    <input type="text" id="celular" name="celular" value="<?= htmlspecialchars($user['celular'], ENT_QUOTES, 'UTF-8') ?>" required>

                    <label for="bairro">Bairro:</label>
                    <input type="text" id="bairro" name="bairro" value="<?= htmlspecialchars($user['bairro'], ENT_QUOTES, 'UTF-8') ?>" required>

                    <label for="email">Email (não editável):</label>
                    <input type="email" id="email" name="email" value="<?= htmlspecialchars($user['email'], ENT_QUOTES, 'UTF-8') ?>" readonly>

                    <button type="submit">Atualizar</button>
                </fieldset>
            </form>

            <!-- Formulário de Senha -->
            <form method="POST" action="atualizar_senha.php" class="senha-form">
                <fieldset>
                    <legend>Alterar Senha</legend>
                    <label for="senha_atual">Senha Atual:</label>
                    <input type="password" id="senha_atual" name="senha_atual" required>

                    <label for="nova_senha">Nova Senha:</label>
                    <input type="password" id="nova_senha" name="nova_senha" required>

                    <label for="confirma">Confirmar Nova Senha:</label>
                    <input type="password" id="confirma" name="confirma" required>

                    <button type="submit">Alterar Senha</button>
                </fieldset>
            </form>
        </div>

        <!-- Lista de Funcionários -->
        <section class="lista-funcionarios">
            <h2>Lista de Funcionários</h2>
            <table>
                <thead>
                    <tr>
                        <th>Nome</th>
                        <th>Cargo Atual</th>
                        <th>Alterar Cargo</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($func = $lista->fetch_assoc()) : ?>
                        <tr>
                            <td><?= htmlspecialchars($func['nome'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($func['cargo'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td>
                                <form method="POST" class="cargo-form">
                                    <input type="hidden" name="id_funcionario" value="<?= $func['id'] ?>">
                                    <select name="novo_cargo" onchange="this.form.submit()">
                                        <option value="">Selecionar</option>
                                        <option value="funcionario" <?= $func['cargo'] === 'funcionario' ? 'selected' : '' ?>>Funcionário</option>
                                        <option value="funcionario-plus" <?= $func['cargo'] === 'funcionario-plus' ? 'selected' : '' ?>>Funcionário Plus</option>
                                    </select>
                                    <input type="hidden" name="alterar_cargo" value="1">
                                </form>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </section>

        <!-- Logs do Sistema -->
        <section class="logs">
            <h2>Logs do Sistema</h2>
            <ul>
                <?php foreach ($logs as $log) : ?>
                    <li><?= htmlspecialchars($log['data'], ENT_QUOTES, 'UTF-8') ?> - <?= htmlspecialchars($log['descricao'], ENT_QUOTES, 'UTF-8') ?></li>
                <?php endforeach; ?>
            </ul>
        </section>
    </main>

    <!-- Scripts -->
    <script>
        // Tema Escuro
        document.addEventListener('DOMContentLoaded', function() {
            const toggle = document.getElementById('themeToggle');
            
            // Carregar preferência do tema
            const tema = localStorage.getItem('tema');
            if (tema === 'escuro') {
                document.body.classList.add('dark');
                toggle.checked = true;
            }
            
            // Alternar tema
            toggle.addEventListener('change', () => {
                document.body.classList.toggle('dark', toggle.checked);
                localStorage.setItem('tema', toggle.checked ? 'escuro' : 'claro');
            });
        });
    </script>
</body>
</html>