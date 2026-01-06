<?php
require 'db.php';

/**
 * Verifica se o usuário está logado
 * Redireciona para a página de login se não estiver autenticado
 */
function requireAuth() {
    if (!isset($_SESSION['usuario_id'])) {
        $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
        header("Location: login.php");
        exit();
    }
}

/**
 * Verifica o nível de acesso do usuário
 * @param string $nivel_requerido Nível de acesso requerido (admin, gerente, funcionario)
 */
function requireNivelAcesso($nivel_requerido) {
    requireAuth();
    
    if ($_SESSION['nivel_acesso'] !== $nivel_requerido) {
        registrarLog([
            'acao' => 'Tentativa de acesso não autorizado',
            'descricao' => 'Tentativa de acesso à página restrita',
            'tipo' => 'seguranca',
            'tabela_afetada' => 'usuarios',
            'registro_id' => $_SESSION['usuario_id']
        ]);
        header("Location: acesso_negado.php");
        exit();
    }
}

/**
 * Verifica múltiplos níveis de acesso
 * @param array $niveis_aceitos Array com os níveis de acesso permitidos
 */
function requireAnyNivelAcesso($niveis_aceitos) {
    requireAuth();
    
    if (!in_array($_SESSION['nivel_acesso'], $niveis_aceitos)) {
        registrarLog([
            'acao' => 'Tentativa de acesso não autorizado',
            'descricao' => 'Tentativa de acesso à página restrita',
            'tipo' => 'seguranca',
            'tabela_afetada' => 'usuarios',
            'registro_id' => $_SESSION['usuario_id']
        ]);
        header("Location: acesso_negado.php");
        exit();
    }
}

/**
 * Verifica credenciais de login
 * @param string $username Nome de usuário
 * @param string $senha Senha não criptografada
 * @return array|false Retorna array com dados do usuário ou false se falhar
 */
function verificarCredenciais($username, $senha) {
    global $mysqli;
    
    $stmt = $mysqli->prepare("SELECT id, nome, username, email, senha, nivel_acesso, ativo FROM usuarios WHERE username = ? OR email = ? LIMIT 1");
    $stmt->bind_param("ss", $username, $username);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 1) {
        $usuario = $result->fetch_assoc();
        
        if (password_verify($senha, $usuario['senha'])) {
            if ($usuario['ativo']) {
                unset($usuario['senha']);
                return $usuario;
            } else {
                registrarLog([
                    'acao' => 'Tentativa de login de conta desativada',
                    'descricao' => 'Tentativa de login com conta desativada: ' . $username,
                    'tipo' => 'seguranca',
                    'tabela_afetada' => 'usuarios'
                ]);
            }
        }
    }
    
    return false;
}

/**
 * Cria sessão de usuário
 * @param array $usuario Dados do usuário
 */
function criarSessaoUsuario($usuario) {
    $_SESSION['usuario_id'] = $usuario['id'];
    $_SESSION['nome_usuario'] = $usuario['nome'];
    $_SESSION['username'] = $usuario['username'];
    $_SESSION['email'] = $usuario['email'];
    $_SESSION['nivel_acesso'] = $usuario['nivel_acesso'];
    $_SESSION['ultimo_acesso'] = time();
    
    // Atualizar último login no banco de dados
    global $mysqli;
    $mysqli->query("UPDATE usuarios SET ultimo_login = NOW() WHERE id = {$usuario['id']}");
    
    registrarLog([
        'acao' => 'Login realizado',
        'descricao' => 'Usuário fez login no sistema',
        'tipo' => 'info',
        'tabela_afetada' => 'usuarios',
        'registro_id' => $usuario['id']
    ]);
}

/**
 * Gera token para "Lembrar-me"
 * @param int $usuario_id ID do usuário
 * @return string Token gerado
 */
function gerarTokenLembrarMe($usuario_id) {
    global $mysqli;
    
    // Gerar token único
    $token = bin2hex(random_bytes(32));
    $expira = date('Y-m-d H:i:s', strtotime('+30 days'));
    
    $stmt = $mysqli->prepare("INSERT INTO tokens_lembrar (usuario_id, token, expira) VALUES (?, ?, ?)");
    $stmt->bind_param("iss", $usuario_id, $token, $expira);
    $stmt->execute();
    
    registrarLog([
        'acao' => 'Token "Lembrar-me" gerado',
        'descricao' => 'Novo token "Lembrar-me" criado para o usuário',
        'tipo' => 'info',
        'tabela_afetada' => 'tokens_lembrar',
        'registro_id' => $usuario_id
    ]);
    
    return $token;
}

/**
 * Verifica token "Lembrar-me"
 * @param string $token Token a ser verificado
 * @return array|false Retorna dados do usuário ou false se inválido
 */
function verificarTokenLembrarMe($token) {
    global $mysqli;
    
    $stmt = $mysqli->prepare("SELECT t.usuario_id, u.nome, u.username, u.email, u.nivel_acesso 
                             FROM tokens_lembrar t
                             JOIN usuarios u ON t.usuario_id = u.id
                             WHERE t.token = ? AND t.expira > NOW() AND u.ativo = 1");
    $stmt->bind_param("s", $token);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 1) {
        $usuario = $result->fetch_assoc();
        
        // Renovar token
        $novo_token = gerarTokenLembrarMe($usuario['usuario_id']);
        setcookie('lembrar_token', $novo_token, time() + (30 * 24 * 3600), '/', '', true, true);
        
        // Remover token antigo
        $mysqli->query("DELETE FROM tokens_lembrar WHERE token = '$token'");
        
        registrarLog([
            'acao' => 'Token "Lembrar-me" verificado',
            'descricao' => 'Token "Lembrar-me" verificado e renovado',
            'tipo' => 'info',
            'tabela_afetada' => 'tokens_lembrar',
            'registro_id' => $usuario['usuario_id']
        ]);
        
        return $usuario;
    }
    
    // Token inválido - remover cookie
    setcookie('lembrar_token', '', time() - 3600, '/');
    
    registrarLog([
        'acao' => 'Token "Lembrar-me" inválido',
        'descricao' => 'Tentativa de autenticação com token inválido ou expirado',
        'tipo' => 'seguranca',
        'tabela_afetada' => 'tokens_lembrar'
    ]);
    
    return false;
}

/**
 * Encerra a sessão do usuário
 */
function logout() {
    // Registrar log de logout
    if (isset($_SESSION['usuario_id'])) {
        registrarLog([
            'acao' => 'Logout realizado',
            'descricao' => 'Usuário fez logout do sistema',
            'tipo' => 'info',
            'tabela_afetada' => 'usuarios',
            'registro_id' => $_SESSION['usuario_id']
        ]);
    }
    
    // Remover token "Lembrar-me" se existir
    if (isset($_COOKIE['lembrar_token'])) {
        global $mysqli;
        $token = $_COOKIE['lembrar_token'];
        $mysqli->query("DELETE FROM tokens_lembrar WHERE token = '$token'");
        setcookie('lembrar_token', '', time() - 3600, '/');
        
        registrarLog([
            'acao' => 'Token "Lembrar-me" removido',
            'descricao' => 'Token "Lembrar-me" removido durante logout',
            'tipo' => 'info',
            'tabela_afetada' => 'tokens_lembrar'
        ]);
    }
    
    // Destruir sessão
    session_unset();
    session_destroy();
    
    // Redirecionar para login
    header("Location: login.php");
    exit();
}

/**
 * Verifica se o e-mail já está cadastrado
 * @param string $email E-mail a verificar
 * @return bool True se existir, False caso contrário
 */
function checkEmailExists($email) {
    global $mysqli;
    
    $stmt = $mysqli->prepare("SELECT id FROM usuarios WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->store_result();
    
    return $stmt->num_rows > 0;
}

/**
 * Verifica se o username já está cadastrado
 * @param string $username Username a verificar
 * @return bool True se existir, False caso contrário
 */
function checkUsernameExists($username) {
    global $mysqli;
    
    $stmt = $mysqli->prepare("SELECT id FROM usuarios WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $stmt->store_result();
    
    return $stmt->num_rows > 0;
}

/**
 * Gera token para verificação de e-mail
 * @return string Token gerado
 */
function generateToken() {
    return bin2hex(random_bytes(32));
}

/**
 * Verifica força da senha
 * @param string $senha Senha a ser avaliada
 * @return int Nível de força (0-4)
 */
function passwordStrength($senha) {
    $strength = 0;
    
    // Comprimento mínimo
    if (strlen($senha) >= 8) $strength++;
    
    // Contém letras maiúsculas e minúsculas
    if (preg_match('/[a-z]/', $senha) && preg_match('/[A-Z]/', $senha)) $strength++;
    
    // Contém números
    if (preg_match('/\d/', $senha)) $strength++;
    
    // Contém caracteres especiais
    if (preg_match('/[^a-zA-Z0-9]/', $senha)) $strength++;
    
    return $strength;
}

/**
 * Redireciona usuário logado para dashboard apropriado
 */
function redirectLoggedInUser() {
    if (isset($_SESSION['usuario_id'])) {
        switch ($_SESSION['nivel_acesso']) {
            case 'admin':
                header("Location: dashboard_admin.php");
                break;
            case 'gerente':
                header("Location: dashboard_gerente.php");
                break;
            default:
                header("Location: dashboard.php");
        }
        exit();
    }
}

/**
 * Registra uma mensagem de log no sistema
 * @param mixed $dados Pode ser uma string com a mensagem ou um array com os dados do log
 * @param string $tipo Tipo de log (info, aviso, erro, seguranca) - apenas quando $dados é string
 * @param int|null $usuario_id ID do usuário relacionado (opcional) - apenas quando $dados é string
 * @return bool Retorna true se o log foi registrado com sucesso
 */
function registrarLog($dados, $tipo = 'info', $usuario_id = null) {
    global $mysqli;
    
    // Se $dados for string, converter para o formato array
    if (is_string($dados)) {
        $dados = [
            'acao' => $dados,
            'mensagem' => $dados,
            'tipo' => $tipo,
            'usuario_id' => $usuario_id ?? ($_SESSION['usuario_id'] ?? null)
        ];
    }
    
    // Campos obrigatórios com valores padrão
    $dadosPadrao = [
        'usuario_id' => $_SESSION['usuario_id'] ?? null,
        'acao' => 'Ação não especificada',
        'descricao' => '',
        'data_log' => date('Y-m-d H:i:s'),
        'ip' => $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0',
        'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'Desconhecido',
        'tipo' => 'info',
        'data_registro' => date('Y-m-d H:i:s'),
        'mensagem' => '',
        'tabela_afetada' => null,
        'registro_id' => null,
        'cliente_id' => null,
        'detalhes' => null
    ];
    
    // Mesclar os dados fornecidos com os padrões
    $dados = array_merge($dadosPadrao, $dados);
    
    // Preparar os campos e valores para a query
    $campos = [];
    $valores = [];
    $tipos = '';
    $params = [];
    
    foreach ($dados as $campo => $valor) {
        // Ignorar campos não existentes na tabela
        if (!in_array($campo, ['id', 'data_registro', 'data_log', 'usuario_id', 'acao', 'descricao', 
                              'ip', 'cliente_id', 'tabela_afetada', 'registro_id', 'user_agent', 
                              'tipo', 'detalhes', 'mensagem'])) {
            continue;
        }
        
        $campos[] = $campo;
        $valores[] = "?";
        
        if (is_int($valor)) {
            $tipos .= 'i';
        } elseif (is_float($valor)) {
            $tipos .= 'd';
        } else {
            $tipos .= 's';
        }
        
        $params[] = $valor;
    }
    
    // Construir e executar a query
    $query = "INSERT INTO logs (" . implode(', ', $campos) . ") VALUES (" . implode(', ', $valores) . ")";
    $stmt = $mysqli->prepare($query);
    
    if ($stmt) {
        $stmt->bind_param($tipos, ...$params);
        $result = $stmt->execute();
        $stmt->close();
        return $result;
    }
    
    // Em caso de erro, registrar no log do PHP
    error_log("Falha ao preparar query de log: " . $mysqli->error);
    return false;
}