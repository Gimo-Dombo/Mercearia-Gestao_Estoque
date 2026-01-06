<?php
include 'database.php';
session_start();

// Verificar se o usuário está autenticado
if (!isset($_SESSION['tipo_usuario']) || ($_SESSION['tipo_usuario'] !== 'admin' && $_SESSION['tipo_usuario'] !== 'proprietario')) {
    header('Location: login.php');
    exit();
}

// Obter parâmetros de filtro
$filtro_data_inicio = isset($_GET['data_inicio']) ? $_GET['data_inicio'] : date('Y-m-01');
$filtro_data_fim = isset($_GET['data_fim']) ? $_GET['data_fim'] : date('Y-m-t');
$filtro_viatura = isset($_GET['viatura_id']) ? intval($_GET['viatura_id']) : '';

// Consulta (mesma do relatório principal)
$sql = "SELECT 
            r.viatura_id, 
            v.matricula,
            v.tipo_veiculo,
            COUNT(*) AS total_passageiros, 
            SUM(r.preco) AS faturamento,
            r.passageiro_nome,
            r.data_reserva,
            r.data_confirmacao,
            rt.ponto_partida,
            rt.ponto_destino,
            u.nome as motorista_nome
        FROM reserva r
        LEFT JOIN viaturas v ON r.viatura_id = v.id
        LEFT JOIN rota rt ON r.rota_id = rt.id
        LEFT JOIN usuarios u ON r.motorista_id = u.id
        WHERE r.status = 'confirmada'";

// Aplicar filtros
if (!empty($filtro_data_inicio) && !empty($filtro_data_fim)) {
    $sql .= " AND r.data_confirmacao BETWEEN '$filtro_data_inicio' AND '$filtro_data_fim 23:59:59'";
}

if (!empty($filtro_viatura)) {
    $sql .= " AND r.viatura_id = $filtro_viatura";
}

$sql .= " GROUP BY r.viatura_id, r.passageiro_nome, r.data_reserva, r.data_confirmacao
          ORDER BY r.data_confirmacao DESC, r.viatura_id";

$result = mysqli_query($conn, $sql);

// Configurar headers para download do Excel
header('Content-Type: application/vnd.ms-excel');
header('Content-Disposition: attachment; filename="relatorio_reservas_' . date('Y-m-d') . '.xls"');

// Gerar conteúdo do Excel
echo "Relatório de Reservas - Xhalunga Transportes\n";
echo "Período: " . date('d/m/Y', strtotime($filtro_data_inicio)) . " a " . date('d/m/Y', strtotime($filtro_data_fim)) . "\n\n";

echo "Viatura\t";
echo "Tipo\t";
echo "Passageiro\t";
echo "Partida\t";
echo "Destino\t";
echo "Motorista\t";
echo "Data Reserva\t";
echo "Data Confirmação\t";
echo "Passageiros\t";
echo "Faturamento (MZN)\n";

if (mysqli_num_rows($result) > 0) {
    while ($row = mysqli_fetch_assoc($result)) {
        echo $row['matricula'] . "\t";
        echo $row['tipo_veiculo'] . "\t";
        echo $row['passageiro_nome'] . "\t";
        echo $row['ponto_partida'] . "\t";
        echo $row['ponto_destino'] . "\t";
        echo $row['motorista_nome'] . "\t";
        echo date('d/m/Y H:i', strtotime($row['data_reserva'])) . "\t";
        echo date('d/m/Y H:i', strtotime($row['data_confirmacao'])) . "\t";
        echo $row['total_passageiros'] . "\t";
        echo number_format($row['faturamento'], 2, ',', '.') . "\n";
    }
}

exit;
?>