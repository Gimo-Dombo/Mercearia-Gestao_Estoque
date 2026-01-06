<?php
session_start();
if (!isset($_SESSION['usuario_id']) || $_SESSION['tipo_usuario'] !== 'proprietario') {
    header("HTTP/1.1 401 Unauthorized");
    exit();
}

// Conexão com o banco de dados
$host = "localhost";
$usuario = "root";
$senha = "230213jd";
$banco = "xhalunga_transportes";

$conexao = new mysqli($host, $usuario, $senha, $banco);

if ($conexao->connect_error) {
    header("HTTP/1.1 500 Internal Server Error");
    exit("Erro de conexão: " . $conexao->connect_error);
}

// Verificar se o ID da viagem foi fornecido
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("HTTP/1.1 400 Bad Request");
    exit("ID da viagem não fornecido ou inválido");
}

$viagem_id = intval($_GET['id']);
$proprietario_id = $_SESSION['usuario_id'];

// Consultar detalhes da viagem
$query = "SELECT vg.*, 
                 v.matricula, 
                 v.tipo_veiculo,
                 v.capacidade,
                 m.nome as motorista_nome, 
                 m.telefone_contato as motorista_telefone,
                 c.nome as cobrador_nome,
                 c.telefone_contato as cobrador_telefone,
                 r.nome_rota, 
                 r.ponto_partida, 
                 r.ponto_destino,
                 r.distancia_km,
                 r.custo_total,
                 (SELECT COUNT(*) FROM reserva WHERE tarefa_id = vg.id AND status = 'confirmada') as passageiros_confirmados,
                 (SELECT SUM(preco) FROM reserva WHERE tarefa_id = vg.id AND status = 'confirmada') as receita_total
          FROM viagem vg
          JOIN viaturas v ON vg.viatura_id = v.id
          LEFT JOIN motoristas1 m ON vg.motorista_id = m.id
          LEFT JOIN cobradores c ON vg.cobrador_id = c.id
          LEFT JOIN rota r ON vg.rota_id = r.id
          WHERE vg.id = ? AND v.proprietario_id = ?";

$stmt = $conexao->prepare($query);
$stmt->bind_param("ii", $viagem_id, $proprietario_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header("HTTP/1.1 404 Not Found");
    exit("Viagem não encontrada");
}

$viagem = $result->fetch_assoc();

// Consultar paragens da viagem
$queryParagens = "SELECT nome, hora_paragem, tempo_paragem, embarques, desembarques
                 FROM paragens_viagem
                 WHERE viagem_id = ?
                 ORDER BY hora_paragem ASC";
$stmtParagens = $conexao->prepare($queryParagens);
$stmtParagens->bind_param("i", $viagem_id);
$stmtParagens->execute();
$paragens = $stmtParagens->get_result();

// Consultar reservas confirmadas
$queryReservas = "SELECT r.passageiro_nome, r.preco, r.data_reserva, r.observacoes
                 FROM reserva r
                 WHERE r.tarefa_id = ? AND r.status = 'confirmada'
                 ORDER BY r.data_reserva DESC";
$stmtReservas = $conexao->prepare($queryReservas);
$stmtReservas->bind_param("i", $viagem_id);
$stmtReservas->execute();
$reservas = $stmtReservas->get_result();

$conexao->close();

// Determinar classe do status
$badge_class = '';
if ($viagem['status'] === 'concluída') $badge_class = 'status-completed';
else if ($viagem['status'] === 'em andamento') $badge_class = 'status-active';
else if ($viagem['status'] === 'pendente') $badge_class = 'status-pending';
else if ($viagem['status'] === 'cancelada') $badge_class = 'status-inactive';
?>

<div class="detalhes-viagem">
    <h3>Informações da Viagem</h3>
    <div class="info-grid">
        <div class="info-item">
            <strong>Rota:</strong> <?php echo htmlspecialchars($viagem['nome_rota'] ?? $viagem['ponto_partida'] . ' - ' . $viagem['ponto_destino']); ?>
        </div>
        <div class="info-item">
            <strong>Status:</strong> 
            <span class="status-badge <?php echo $badge_class; ?>">
                <?php echo htmlspecialchars(ucfirst($viagem['status'])); ?>
            </span>
        </div>
        <div class="info-item">
            <strong>Partida:</strong> <?php echo date('d/m/Y H:i', strtotime($viagem['horario_partida'])); ?>
        </div>
        <div class="info-item">
            <strong>Chegada:</strong> <?php echo date('d/m/Y H:i', strtotime($viagem['horario_chegada'])); ?>
        </div>
        <div class="info-item">
            <strong>Distância:</strong> <?php echo number_format($viagem['distancia_km'], 1, ',', '.'); ?> km
        </div>
        <div class="info-item">
            <strong>Custo Estimado:</strong> <?php echo number_format($viagem['custo_total'], 2, ',', '.'); ?> MT
        </div>
    </div>

    <h3>Veículo</h3>
    <div class="info-grid">
        <div class="info-item">
            <strong>Matrícula:</strong> <?php echo htmlspecialchars($viagem['matricula']); ?>
        </div>
        <div class="info-item">
            <strong>Tipo:</strong> <?php echo htmlspecialchars(ucfirst(str_replace('_', ' ', $viagem['tipo_veiculo']))); ?>
        </div>
        <div class="info-item">
            <strong>Capacidade:</strong> <?php echo htmlspecialchars($viagem['capacidade']); ?> lugares
        </div>
    </div>

    <h3>Equipe</h3>
    <div class="info-grid">
        <div class="info-item">
            <strong>Motorista:</strong> 
            <?php echo $viagem['motorista_nome'] ? htmlspecialchars($viagem['motorista_nome']) . ' (' . htmlspecialchars($viagem['motorista_telefone'] ?? 'Sem telefone') . ')' : 'Não atribuído'; ?>
        </div>
        <div class="info-item">
            <strong>Cobrador:</strong> 
            <?php echo $viagem['cobrador_nome'] ? htmlspecialchars($viagem['cobrador_nome']) . ' (' . htmlspecialchars($viagem['cobrador_telefone'] ?? 'Sem telefone') . ')' : 'Não atribuído'; ?>
        </div>
    </div>

    <h3>Passageiros e Receita</h3>
    <div class="info-grid">
        <div class="info-item">
            <strong>Passageiros Confirmados:</strong> <?php echo $viagem['passageiros_confirmados']; ?> / <?php echo $viagem['capacidade']; ?>
        </div>
        <div class="info-item">
            <strong>Taxa de Ocupação:</strong> <?php echo round(($viagem['passageiros_confirmados'] / $viagem['capacidade']) * 100); ?>%
        </div>
        <div class="info-item">
            <strong>Receita Total:</strong> <?php echo number_format($viagem['receita_total'] ?? 0, 2, ',', '.'); ?> MT
        </div>
        <div class="info-item">
            <strong>Lucro Estimado:</strong> 
            <?php 
            $lucro = ($viagem['receita_total'] ?? 0) - $viagem['custo_total'];
            $lucro_class = $lucro >= 0 ? 'text-success' : 'text-danger';
            ?>
            <span class="<?php echo $lucro_class; ?>">
                <?php echo number_format($lucro, 2, ',', '.'); ?> MT
            </span>
        </div>
    </div>

    <?php if ($paragens->num_rows > 0): ?>
    <h3>Paragens Programadas</h3>
    <div class="table-responsive">
        <table class="table-paragens">
            <thead>
                <tr>
                    <th>Paragem</th>
                    <th>Hora</th>
                    <th>Tempo (min)</th>
                    <th>Embarques</th>
                    <th>Desembarques</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($paragem = $paragens->fetch_assoc()): ?>
                <tr>
                    <td><?php echo htmlspecialchars($paragem['nome']); ?></td>
                    <td><?php echo date('H:i', strtotime($paragem['hora_paragem'])); ?></td>
                    <td><?php echo $paragem['tempo_paragem']; ?></td>
                    <td><?php echo $paragem['embarques']; ?></td>
                    <td><?php echo $paragem['desembarques']; ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>

    <?php if ($reservas->num_rows > 0): ?>
    <h3>Reservas Confirmadas</h3>
    <div class="table-responsive">
        <table class="table-reservas">
            <thead>
                <tr>
                    <th>Passageiro</th>
                    <th>Preço</th>
                    <th>Data da Reserva</th>
                    <th>Observações</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($reserva = $reservas->fetch_assoc()): ?>
                <tr>
                    <td><?php echo htmlspecialchars($reserva['passageiro_nome']); ?></td>
                    <td><?php echo number_format($reserva['preco'], 2, ',', '.'); ?> MT</td>
                    <td><?php echo date('d/m/Y H:i', strtotime($reserva['data_reserva'])); ?></td>
                    <td><?php echo htmlspecialchars($reserva['observacoes'] ?? '-'); ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>

    <div class="action-buttons" style="margin-top: 20px;">
        <a href="editar_viagem.php?id=<?php echo $viagem_id; ?>" class="btn btn-editar">
            <i class="fas fa-edit"></i> Editar Viagem
        </a>
        <a href="relatorio_viagem.php?id=<?php echo $viagem_id; ?>" class="btn btn-detalhes">
            <i class="fas fa-file-pdf"></i> Relatório PDF
        </a>
    </div>
</div>

<style>
.detalhes-viagem h3 {
    color: var(--primary-blue);
    margin: 20px 0 15px 0;
    padding-bottom: 10px;
    border-bottom: 2px solid var(--light-blue);
}

.info-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 15px;
    margin-bottom: 20px;
}

.info-item {
    background-color: var(--light-gray);
    padding: 12px;
    border-radius: var(--radius);
    border-left: 4px solid var(--secondary-blue);
}

.table-responsive {
    overflow-x: auto;
    margin-bottom: 20px;
}

.table-paragens, .table-reservas {
    width: 100%;
    border-collapse: collapse;
    background-color: var(--white);
    border-radius: var(--radius);
    overflow: hidden;
}

.table-paragens th, .table-paragens td,
.table-reservas th, .table-reservas td {
    padding: 12px;
    text-align: left;
    border-bottom: 1px solid var(--light-gray);
}

.table-paragens th, .table-reservas th {
    background-color: var(--light-blue);
    color: var(--primary-blue);
    font-weight: 600;
}

.text-success {
    color: var(--success);
}

.text-danger {
    color: var(--danger);
}
</style>