<?php
header('Content-Type: application/json');
require_once '../db.php';
require_once '../includes/autenticacao.php';

if (!isset($_SESSION['usuario_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Não autorizado']);
    exit;
}

$usuario_id = $_SESSION['usuario_id'];

// Buscar contatos recentes com última mensagem e contagem de mensagens não lidas
$query = "
    SELECT 
        u.id,
        u.nome,
        u.foto_perfil,
        u.ultimo_login,
        MAX(m.data_envio) as ultima_msg_data,
        (SELECT COUNT(*) FROM mensagens 
         WHERE destinatario_id = ? AND remetente_id = u.id AND lida = 0) as nao_lidas,
        (SELECT m2.mensagem FROM mensagens m2 
         WHERE (m2.remetente_id = u.id AND m2.destinatario_id = ?) 
         OR (m2.remetente_id = ? AND m2.destinatario_id = u.id)
         ORDER BY m2.data_envio DESC LIMIT 1) as ultima_msg_texto,
        (SELECT m2.tipo FROM mensagens m2 
         WHERE (m2.remetente_id = u.id AND m2.destinatario_id = ?) 
         OR (m2.remetente_id = ? AND m2.destinatario_id = u.id)
         ORDER BY m2.data_envio DESC LIMIT 1) as ultima_msg_tipo
    FROM usuarios u
    JOIN mensagens m ON (u.id = m.remetente_id OR u.id = m.destinatario_id)
    WHERE (m.remetente_id = ? OR m.destinatario_id = ?) AND u.id != ?
    GROUP BY u.id
    ORDER BY ultima_msg_data DESC
    LIMIT 20
";

$stmt = $mysqli->prepare($query);
$stmt->bind_param("iiiiiiii", 
    $usuario_id, 
    $usuario_id, $usuario_id,
    $usuario_id, $usuario_id,
    $usuario_id, $usuario_id,
    $usuario_id
);
$stmt->execute();
$result = $stmt->get_result();

$contatos = [];
while ($row = $result->fetch_assoc()) {
    // Determinar status online (simplificado - considerar 5 minutos como online)
    $ultimoLogin = strtotime($row['ultimo_login']);
    $row['online'] = (time() - $ultimoLogin) < 300; // 300 segundos = 5 minutos
    
    // Formatar última mensagem
    if ($row['ultima_msg_tipo'] === 'imagem') {
        $row['ultima_msg_texto'] = '📷 Imagem';
    } elseif ($row['ultima_msg_tipo'] === 'arquivo') {
        $row['ultima_msg_texto'] = '📄 Arquivo';
    }
    
    // Remover campos desnecessários
    unset($row['ultimo_login']);
    unset($row['ultima_msg_tipo']);
    
    $contatos[] = $row;
}

// Ordenar contatos: online primeiro, depois pelo mais recente
usort($contatos, function($a, $b) {
    if ($a['online'] === $b['online']) {
        return strtotime($b['ultima_msg_data']) - strtotime($a['ultima_msg_data']);
    }
    return $a['online'] ? -1 : 1;
});

echo json_encode($contatos);
?>