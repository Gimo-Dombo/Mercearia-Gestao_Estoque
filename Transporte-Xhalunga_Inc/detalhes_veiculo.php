<?php
session_start();
if (!isset($_SESSION['usuario_id']) || $_SESSION['tipo_usuario'] !== 'proprietario') {
    header("HTTP/1.1 401 Unauthorized");
    exit();
}

// Conexão com o banco de dados
include 'database.php';

// Verificar se o ID do veículo foi fornecido
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("HTTP/1.1 400 Bad Request");
    exit("ID do veículo não fornecido ou inválido");
}

$veiculo_id = intval($_GET['id']);
$proprietario_id = $_SESSION['usuario_id'];

// Consultar detalhes do veículo
$query = "SELECT v.*, 
                 m.nome as motorista_nome, 
                 m.telefone_contato as motorista_telefone,
                 c.nome as cobrador_nome,
                 c.telefone_contato as cobrador_telefone,
                 (SELECT COUNT(*) FROM viagem WHERE viatura_id = v.id AND status = 'concluída') as total_viagens_concluidas,
                 (SELECT COUNT(*) FROM viagem WHERE viatura_id = v.id AND status = 'em andamento') as viagens_em_andamento
          FROM viaturas v
          LEFT JOIN motoristas1 m ON v.motorista_id = m.id
          LEFT JOIN cobradores c ON v.cobrador_id = c.id
          WHERE v.id = ? AND v.proprietario_id = ?";

$stmt = $conn->prepare($query);
$stmt->bind_param("ii", $veiculo_id, $proprietario_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header("HTTP/1.1 404 Not Found");
    exit("Veículo não encontrado");
}

$veiculo = $result->fetch_assoc();

// Consultar última manutenção
$queryManutencao = "SELECT data_manutencao, tipo, descricao, custo 
                   FROM manutencoes 
                   WHERE viatura_id = ? 
                   ORDER BY data_manutencao DESC 
                   LIMIT 1";
$stmtManutencao = $conn->prepare($queryManutencao);
$stmtManutencao->bind_param("i", $veiculo_id);
$stmtManutencao->execute();
$manutencao = $stmtManutencao->get_result()->fetch_assoc();

// Consultar próxima viagem
$queryProximaViagem = "SELECT vg.*, r.nome_rota, r.ponto_partida, r.ponto_destino
                      FROM viagem vg
                      LEFT JOIN rota r ON vg.rota_id = r.id
                      WHERE vg.viatura_id = ? AND vg.horario_partida > NOW()
                      ORDER BY vg.horario_partida ASC
                      LIMIT 1";
$stmtViagem = $conn->prepare($queryProximaViagem);
$stmtViagem->bind_param("i", $veiculo_id);
$stmtViagem->execute();
$proximaViagem = $stmtViagem->get_result()->fetch_assoc();

$conn->close();
?>

<div class="detalhes-veiculo">
    <h3>Informações do Veículo</h3>
    <div class="info-grid">
        <div class="info-item">
            <strong>Matrícula:</strong> <?php echo htmlspecialchars($veiculo['matricula']); ?>
        </div>
        <div class="info-item">
            <strong>Tipo:</strong> <?php echo htmlspecialchars(ucfirst(str_replace('_', ' ', $veiculo['tipo_veiculo']))); ?>
        </div>
        <div class="info-item">
            <strong>Modelo:</strong> <?php echo htmlspecialchars($veiculo['modelo'] ?? 'Não informado'); ?>
        </div>
        <div class="info-item">
            <strong>Cor:</strong> <?php echo htmlspecialchars($veiculo['cor'] ?? 'Não informada'); ?>
        </div>
        <div class="info-item">
            <strong>Ano de Fabricação:</strong> <?php echo htmlspecialchars($veiculo['ano_fabrico'] ?? 'Não informado'); ?>
        </div>
        <div class="info-item">
            <strong>Capacidade:</strong> <?php echo htmlspecialchars($veiculo['capacidade']); ?> lugares
        </div>
        <div class="info-item">
            <strong>Status:</strong> 
            <span class="status-badge <?php echo $veiculo['status'] === 'ativo' ? 'status-active' : 'status-inactive'; ?>">
                <?php echo $veiculo['status'] === 'ativo' ? 'Ativo' : 'Inativo'; ?>
            </span>
        </div>
    </div>

    <h3>Equipe</h3>
    <div class="info-grid">
        <div class="info-item">
            <strong>Motorista:</strong> 
            <?php echo $veiculo['motorista_nome'] ? htmlspecialchars($veiculo['motorista_nome']) . ' (' . htmlspecialchars($veiculo['motorista_telefone'] ?? 'Sem telefone') . ')' : 'Não atribuído'; ?>
        </div>
        <div class="info-item">
            <strong>Cobrador:</strong> 
            <?php echo $veiculo['cobrador_nome'] ? htmlspecialchars($veiculo['cobrador_nome']) . ' (' . htmlspecialchars($veiculo['cobrador_telefone'] ?? 'Sem telefone') . ')' : 'Não atribuído'; ?>
        </div>
    </div>

    <h3>Estatísticas</h3>
    <div class="info-grid">
        <div class="info-item">
            <strong>Viagens Concluídas:</strong> <?php echo $veiculo['total_viagens_concluidas']; ?>
        </div>
        <div class="info-item">
            <strong>Viagens em Andamento:</strong> <?php echo $veiculo['viagens_em_andamento']; ?>
        </div>
    </div>

    <?php if ($manutencao): ?>
    <h3>Última Manutenção</h3>
    <div class="info-grid">
        <div class="info-item">
            <strong>Data:</strong> <?php echo date('d/m/Y', strtotime($manutencao['data_manutencao'])); ?>
        </div>
        <div class="info-item">
            <strong>Tipo:</strong> <?php echo htmlspecialchars($manutencao['tipo']); ?>
        </div>
        <div class="info-item">
            <strong>Descrição:</strong> <?php echo htmlspecialchars($manutencao['descricao']); ?>
        </div>
        <div class="info-item">
            <strong>Custo:</strong> <?php echo number_format($manutencao['custo'], 2, ',', '.'); ?> MT
        </div>
    </div>
    <?php endif; ?>

    <?php if ($proximaViagem): ?>
    <h3>Próxima Viagem</h3>
    <div class="info-grid">
        <div class="info-item">
            <strong>Rota:</strong> <?php echo htmlspecialchars($proximaViagem['nome_rota'] ?? $proximaViagem['ponto_partida'] . ' - ' . $proximaViagem['ponto_destino']); ?>
        </div>
        <div class="info-item">
            <strong>Partida:</strong> <?php echo date('d/m/Y H:i', strtotime($proximaViagem['horario_partida'])); ?>
        </div>
        <div class="info-item">
            <strong>Chegada Prevista:</strong> <?php echo date('d/m/Y H:i', strtotime($proximaViagem['horario_chegada'])); ?>
        </div>
    </div>
    <?php endif; ?>

    <div class="action-buttons" style="margin-top: 20px;">
        <a href="editar_veiculo.php?id=<?php echo $veiculo_id; ?>" class="btn btn-editar">
            <i class="fas fa-edit"></i> Editar Veículo
        </a>
        <a href="relatorio_veiculo.php?id=<?php echo $veiculo_id; ?>" class="btn btn-detalhes">
            <i class="fas fa-chart-bar"></i> Relatório Completo
        </a>
    </div>
</div>

<style>
.detalhes-veiculo h3 {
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
</style>