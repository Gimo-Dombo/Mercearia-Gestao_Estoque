<?php
// Funções utilitárias
function getUsuario($id) {
    global $mysqli;
    $stmt = $mysqli->prepare("SELECT * FROM usuarios WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

// Notificações
function criarNotificacao($usuario_id, $mensagem) {
    global $mysqli;
    $stmt = $mysqli->prepare("INSERT INTO notificacoes (usuario_id, mensagem) VALUES (?, ?)");
    $stmt->bind_param("is", $usuario_id, $mensagem);
    return $stmt->execute();
}

// Controle de ponto
function registrarPonto($usuario_id, $tipo) {
    global $mysqli;
    $data = date('Y-m-d');
    $hora = date('H:i:s');
    
    if ($tipo == 'entrada') {
        $stmt = $mysqli->prepare("INSERT INTO pontos (usuario_id, data, entrada) VALUES (?, ?, ?)");
    } else {
        $stmt = $mysqli->prepare("UPDATE pontos SET saida = ? WHERE usuario_id = ? AND data = ? AND saida IS NULL");
    }
    
    $stmt->bind_param($tipo == 'entrada' ? "iss" : "sis", $tipo == 'entrada' ? $usuario_id : $hora, $tipo == 'entrada' ? $data : $usuario_id, $tipo == 'entrada' ? $hora : $data);
    return $stmt->execute();
}
?>