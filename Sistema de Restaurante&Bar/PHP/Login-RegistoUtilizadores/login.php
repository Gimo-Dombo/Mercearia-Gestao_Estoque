<?php
session_start();
require_once './../Conexao-e-Acesso-Seguranca/conexao.php';

// Segurança no cabeçalho
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('X-XSS-Protection: 1; mode=block');

// Permitir apenas POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: login.php?erro=metodo_invalido");
    exit();
}

// Obter e limpar dados do formulário
$login = isset($_POST['email']) ? $mysqli->real_escape_string(trim($_POST['email'])) : '';
$senha = $_POST['senha'] ?? '';

if (empty($login) || empty($senha)) {
    header("Location: login.php?erro=campos_vazios");
    exit();
}

// Buscar usuário
$sql = "SELECT id, nome, email, usuario, senha, cargo, modo_gerente FROM usuarios WHERE email = ? OR usuario = ? LIMIT 1";
$stmt = $mysqli->prepare($sql);
if (!$stmt) {
    error_log("Erro na preparação: " . $mysqli->error);
    header("Location: login.php?erro=erro_sistema");
    exit();
}
$stmt->bind_param("ss", $login, $login);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header("Location: login.php?erro=credenciais_invalidas");
    exit();
}
$user = $result->fetch_assoc();

// Verificar senha
if (!password_verify($senha, $user['senha'])) {
    error_log("Login inválido para: " . $login);
    header("Location: login.php?erro=credenciais_invalidas");
    exit();
}

// Variáveis importantes
$uid = (int)$user['id'];
$nome = $user['nome'];
$cargo = $user['cargo'];
$ip = $_SERVER['REMOTE_ADDR'] ?? 'Desconhecido';
$userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'Indefinido';
$dataAtual = date('Y-m-d');
$horaAtual = date('Y-m-d H:i:s');

// Registrar presença
$sqlP = "INSERT INTO presencas (usuario_id, data, status) VALUES (?, ?, 'presente')
         ON DUPLICATE KEY UPDATE status = 'presente'";
if ($stmtP = $mysqli->prepare($sqlP)) {
    $stmtP->bind_param("is", $uid, $dataAtual);
    $stmtP->execute();
    $stmtP->close();
}

// Salvar sessão
$_SESSION['usuario_id'] = $uid;
$_SESSION['cargo'] = $cargo;
$_SESSION['modo_gerente'] = $user['modo_gerente'];
$_SESSION['last_activity'] = time();

// Log: Atividade
$sqlLog1 = "INSERT INTO logs_atividade (funcionario_id, nome_funcionario, acao, setor, data_hora)
            VALUES (?, ?, 'Login no sistema', 'Autenticação', ?)";
if ($stmtLog1 = $mysqli->prepare($sqlLog1)) {
    $stmtLog1->bind_param("iss", $uid, $nome, $horaAtual);
    $stmtLog1->execute();
    $stmtLog1->close();
}

// Log: Geral
$sqlLog2 = "INSERT INTO logs (usuario_id, acao, descricao, ip_address, user_agent, created_at, data, detalhes, tipo, pagina)
            VALUES (?, 'Login', 'Login efetuado com sucesso', ?, ?, NOW(), NOW(), 'Login bem-sucedido', 'autenticacao', 'login.php')";
if ($stmtLog2 = $mysqli->prepare($sqlLog2)) {
    $stmtLog2->bind_param("iss", $uid, $ip, $userAgent);
    $stmtLog2->execute();
    $stmtLog2->close();
}

// Log: Acessos
$sqlLog3 = "INSERT INTO logs_acessos (usuario_id, ip, user_agent, data) VALUES (?, ?, ?, NOW())";
if ($stmtLog3 = $mysqli->prepare($sqlLog3)) {
    $stmtLog3->bind_param("iss", $uid, $ip, $userAgent);
    $stmtLog3->execute();
    $stmtLog3->close();
}

// Redirecionar conforme cargo
$redirecionamentos = [
    'administrador' => '../Dashboards/dashboard_admin.php',
    'patrao' => 'organizar-Sistema-Restaurante/php/dashboards/dashboard_patrao.php',
    'gerente' => 'organizar-Sistema-Restaurante/php/dashboards/dashboard_gerente.php',
    'funcionario-plus' => '../Dashboards/dashboard_funcionario_plus.php',
    'funcionario-interacao' => '../Dashboards/dashboard_funcionario_interacao.php',
    'funcionario-balcao' => '../Dashboards/funcionario_balcao.php'
];
$paginaDestino = $redirecionamentos[$cargo] ?? 'dashboard_padrao.php';
header("Location: $paginaDestino");
exit();
