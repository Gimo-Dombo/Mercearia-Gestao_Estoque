<?php
session_start();
include '../../Conexao-e-Acesso-Seguranca/conexao.php';
//require __DIR__ . '/../../../acesso.php';
// Verificar se o usuário está logado
//verificar_acesso(['funcionario-balcao', 'gerente', 'atendente', 'cozinha']);

// Configurar cabeçalho para retornar JSON
header('Content-Type: application/json');

// Obter o ID do usuário atual
$usuario_id = $_SESSION['usuario_id'];

// Obter o tipo de usuário para filtrar notificações relevantes
$stmt = $mysqli->prepare("SELECT tipo FROM usuarios WHERE id = ?");
$stmt->bind_param('i', $usuario_id);
$stmt->execute();
$result = $stmt->get_result();
$usuario = $result->fetch_assoc();
$tipo_usuario = $usuario['tipo'];
$stmt->close();

// Array para armazenar as notificações
$notificacoes = [];

try {
    // 1. Notificações de pedidos (depende do tipo de usuário)
    switch ($tipo_usuario) {
        case 'funcionario-balcao':
            // Pedidos confirmados aguardando preparo
            $stmt = $mysqli->prepare("SELECT COUNT(*) as total FROM pedidos WHERE estado = 'confirmado' AND DATE(data_pedido) = CURDATE()");
            break;
            
        case 'cozinha':
            // Pedidos em preparo ou prontos para entrega
            $stmt = $mysqli->prepare("SELECT COUNT(*) as total FROM pedidos WHERE estado IN ('preparando', 'pronto') AND DATE(data_pedido) = CURDATE()");
            break;
            
        case 'atendente':
            // Mesas ocupadas e pedidos em aberto
            $stmt = $mysqli->prepare("
                SELECT (
                    SELECT COUNT(*) FROM mesas WHERE status = 'ocupada'
                ) + (
                    SELECT COUNT(*) FROM pedidos WHERE estado = 'aberto' AND DATE(data_pedido) = CURDATE()
                ) as total
            ");
            break;
            
        case 'gerente':
            // Todas as notificações importantes
            $stmt = $mysqli->prepare("
                SELECT (
                    SELECT COUNT(*) FROM pedidos WHERE estado = 'cancelado' AND DATE(data_pedido) = CURDATE()
                ) + (
                    SELECT COUNT(*) FROM pedidos WHERE estado = 'entregue' AND DATE(data_entrega) = CURDATE()
                ) as total
            ");
            break;
            
        default:
            $stmt = false;
    }

    if ($stmt) {
        $stmt->execute();
        $result = $stmt->get_result();
        $pedidos = $result->fetch_assoc();
        $stmt->close();
        
        if ($pedidos['total'] > 0) {
            $notificacoes[] = [
                'tipo' => 'pedidos',
                'quantidade' => $pedidos['total'],
                'mensagem' => gerarMensagemPedidos($tipo_usuario, $pedidos['total'])
            ];
        }
    }

    // 2. Notificações de mesas (para atendentes e gerentes)
    if (in_array($tipo_usuario, ['atendente', 'gerente'])) {
        $stmt = $mysqli->prepare("
            SELECT COUNT(*) as total 
            FROM mesas 
            WHERE status = 'reservada' AND DATE(data_reserva) = CURDATE()
        ");
        $stmt->execute();
        $result = $stmt->get_result();
        $mesas = $result->fetch_assoc();
        $stmt->close();
        
        if ($mesas['total'] > 0) {
            $notificacoes[] = [
                'tipo' => 'mesas',
                'quantidade' => $mesas['total'],
                'mensagem' => "{$mesas['total']} mesa(s) reservada(s) para hoje"
            ];
        }
    }

    // 3. Notificações do sistema (para gerentes)
    if ($tipo_usuario === 'gerente') {
        // Verificar estoque baixo
        $stmt = $mysqli->prepare("
            SELECT COUNT(*) as total 
            FROM produtos 
            WHERE estoque_atual <= estoque_minimo
        ");
        $stmt->execute();
        $result = $stmt->get_result();
        $estoque = $result->fetch_assoc();
        $stmt->close();
        
        if ($estoque['total'] > 0) {
            $notificacoes[] = [
                'tipo' => 'estoque',
                'quantidade' => $estoque['total'],
                'mensagem' => "{$estoque['total']} produto(s) com estoque baixo"
            ];
        }
    }

    // Retornar as notificações
    echo json_encode([
        'success' => true,
        'count' => array_sum(array_column($notificacoes, 'quantidade')),
        'notificacoes' => $notificacoes,
        'timestamp' => time()
    ]);

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Erro ao verificar notificações: ' . $e->getMessage()
    ]);
}

// Função auxiliar para gerar mensagens de pedidos baseadas no tipo de usuário
function gerarMensagemPedidos($tipo_usuario, $quantidade) {
    switch ($tipo_usuario) {
        case 'funcionario-balcao':
            return "$quantidade pedido(s) confirmado(s) aguardando preparo";
        case 'cozinha':
            return "$quantidade pedido(s) aguardando preparo/entrega";
        case 'atendente':
            return "$quantidade mesa(s) ocupada(s) ou pedido(s) em aberto";
        case 'gerente':
            return "$quantidade pedido(s) cancelado(s) ou entregue(s) hoje";
        default:
            return "$quantidade nova(s) atividade(s)";
    }
}