<?php
session_start();
require __DIR__ . '/../../../conexao.php';

header('Content-Type: application/json');

if (!isset($_SESSION['usuario_id'])) {
    echo json_encode(['error' => 'Não autorizado']);
    exit;
}

$uid = (int)$_SESSION['usuario_id'];
$action = $_GET['action'] ?? '';

try {
    switch ($action) {
        case 'get_stats':
            // Retorna estatísticas atualizadas
            $stats = [
                'pedidos_hoje' => $mysqli->query("SELECT COUNT(*) FROM pedidos WHERE DATE(data_pedido) = CURDATE()")->fetch_row()[0],
                'faturamento_mes' => $mysqli->query("SELECT COALESCE(SUM(valor_total), 0) FROM pedidos WHERE MONTH(data_pedido) = MONTH(CURDATE())")->fetch_row()[0],
                'novos_clientes' => $mysqli->query("SELECT COUNT(*) FROM clientes WHERE DATE(data_cadastro) = CURDATE()")->fetch_row()[0]
            ];
            echo json_encode($stats);
            break;
            
        case 'dismiss_alert':
            // Marca alerta como resolvido
            $id = (int)$_GET['id'];
            $mysqli->query("UPDATE alertas SET resolvido = 1 WHERE id = $id");
            echo json_encode(['success' => true]);
            break;
            
        case 'update_widgets':
            // Atualiza a posição dos widgets
            $widgets = json_decode(file_get_contents('php://input'), true);
            
            $mysqli->query("DELETE FROM usuario_widgets WHERE usuario_id = $uid");
            $stmt = $mysqli->prepare("INSERT INTO usuario_widgets (usuario_id, widget_id, posicao, config) VALUES (?, ?, ?, ?)");
            
            foreach ($widgets as $pos => $widget) {
                $config = json_encode($widget['config'] ?? []);
                $stmt->bind_param("isis", $uid, $widget['id'], $pos, $config);
                $stmt->execute();
            }
            
            echo json_encode(['success' => true]);
            break;
            
        default:
            echo json_encode(['error' => 'Ação inválida']);
    }
} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}

$mysqli->close();