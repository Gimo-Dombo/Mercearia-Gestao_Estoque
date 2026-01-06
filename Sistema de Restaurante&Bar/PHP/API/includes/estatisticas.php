<?php
// Estatísticas do sistema
$estatisticas = [
    'pedidos_hoje' => $mysqli->query("SELECT COUNT(*) FROM pedidos WHERE DATE(data_pedido) = CURDATE()")->fetch_row()[0],
    'faturamento_mes' => $mysqli->query("SELECT COALESCE(SUM(valor_total), 0) FROM pedidos WHERE MONTH(data_pedido) = MONTH(CURDATE())")->fetch_row()[0],
    'usuarios_ativos' => $mysqli->query("SELECT COUNT(*) FROM usuarios WHERE ultimo_login >= DATE_SUB(NOW(), INTERVAL 30 DAY)")->fetch_row()[0],
    'alertas' => $mysqli->query("SELECT COUNT(*) FROM alertas WHERE resolvido = 0")->fetch_row()[0],
    'novos_clientes' => $mysqli->query("SELECT COUNT(*) FROM clientes WHERE DATE(data_cadastro) = CURDATE()")->fetch_row()[0]
];
?>