<?php
require 'db.php';
//require 'auth.php';
//requireAnyNivelAcesso(['admin', 'gerente']);

// Verificar se a requisição é POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: gerenciar_produtos1.php");
    exit();
}

// Validar parâmetros
if (!isset($_POST['id']) || !isset($_POST['acao'])) {
    $_SESSION['erro'] = "Parâmetros inválidos para alteração de status";
    header("Location: gerenciar_produtos1.php");
    exit();
}

$produto_id = (int)$_POST['id'];
$acao = $_POST['acao'];

// Validar ação
if (!in_array($acao, ['ativar', 'desativar'])) {
    $_SESSION['erro'] = "Ação inválida";
    header("Location: gerenciar_produtos.php");
    exit();
}

// Verificar se o produto existe
$stmt = $mysqli->prepare("SELECT id, nome FROM produtos WHERE id = ?");
$stmt->bind_param("i", $produto_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $_SESSION['erro'] = "Produto não encontrado";
    header("Location: gerenciar_produtos1.php");
    exit();
}

$produto = $result->fetch_assoc();

// Atualizar status do produto
$novo_status = $acao === 'ativar' ? 1 : 0;
$stmt = $mysqli->prepare("UPDATE produtos SET ativo = ? WHERE id = ?");
$stmt->bind_param("ii", $novo_status, $produto_id);

if ($stmt->execute()) {
    // Registrar log da operação
    $acao_desc = $acao === 'ativar' ? 'Ativação' : 'Desativação';
    registrarLog([
        'acao' => 'Alteração Status Produto',
        'descricao' => "$acao_desc do produto #{$produto_id} - {$produto['nome']}",
        'tipo' => 'info',
        'tabela_afetada' => 'produtos',
        'registro_id' => $produto_id
    ]);
    
    $_SESSION['sucesso'] = "Produto " . ($acao === 'ativar' ? "ativado" : "desativado") . " com sucesso!";
} else {
    $_SESSION['erro'] = "Erro ao " . ($acao === 'ativar' ? "ativar" : "desativar") . " produto: " . $mysqli->error;
}


/**
 * Função alternativa de registro de log
 */
function registrarLog($dados) {
    global $mysqli;
    
    $camposPadrao = [
        'usuario_id' => $_SESSION['usuario_id'] ?? null,
        'acao' => $dados['acao'] ?? 'Ação não especificada',
        'descricao' => $dados['descricao'] ?? '',
        'ip' => $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0',
        'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'Desconhecido',
        'tipo' => $dados['tipo'] ?? 'info',
        'tabela_afetada' => $dados['tabela_afetada'] ?? null,
        'registro_id' => $dados['registro_id'] ?? null
    ];
    
    $query = "INSERT INTO logs (usuario_id, acao, descricao, ip, user_agent, tipo, tabela_afetada, registro_id) 
              VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = $mysqli->prepare($query);
    
    if ($stmt) {
        $stmt->bind_param(
            "issssssi", 
            $camposPadrao['usuario_id'],
            $camposPadrao['acao'],
            $camposPadrao['descricao'],
            $camposPadrao['ip'],
            $camposPadrao['user_agent'],
            $camposPadrao['tipo'],
            $camposPadrao['tabela_afetada'],
            $camposPadrao['registro_id']
        );
        return $stmt->execute();
    }
    
    return false;
}


// Redirecionar de volta para a página de gerenciamento
header("Location: gerenciar_produtos1.php");
exit();