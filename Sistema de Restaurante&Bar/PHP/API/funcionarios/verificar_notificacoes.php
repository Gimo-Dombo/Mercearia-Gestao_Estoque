<?php
include '../../Conexao-e-Acesso-Seguranca/conexao.php';

session_start();

header('Content-Type: application/json');

if (!isset($_SESSION['usuario_id'])) {
    echo json_encode(['novas_notificacoes' => 0]);
    exit;
}

// Obter a última vez que o usuário verificou notificações
$ultima_verificacao = $_SESSION['ultima_verificacao_notificacoes'] ?? date('Y-m-d H:i:s');

// Verificar novas notificações (exemplo: pedidos prontos para garçons)
$query = "";
$cargo = $_SESSION['cargo'] ?? '';

switch ($cargo) {
    case 'garcom':
        $query = "SELECT COUNT(*) as total FROM itens_comanda 
                 WHERE status = 'pronto' AND hora_pronto > ?";
        break;
    case 'cozinha':
        $query = "SELECT COUNT(*) as total FROM itens_comanda 
                 WHERE status = 'pendente' AND hora_pedido > ?";
        break;
    default:
        $query = "SELECT 0 as total";
}

$stmt = $mysqli->prepare($query);
if ($cargo === 'garcom' || $cargo === 'cozinha') {
    $stmt->bind_param('s', $ultima_verificacao);
}
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();

// Atualizar última verificação
$_SESSION['ultima_verificacao_notificacoes'] = date('Y-m-d H:i:s');

echo json_encode([
    'novas_notificacoes' => $row['total'],
    'mensagem' => $row['total'] > 0 ? 
        "Você tem {$row['total']} novos itens para atender" : 
        ""
]);

?>