<?php
include '../../Conexao-e-Acesso-Seguranca/conexao.php';
//require __DIR__ . '/../../../../acesso.php';

// Verificar permissões
//verificar_acesso(['administrador', 'patrao']);

// Filtros
$filtros = [
    'usuario' => isset($_GET['usuario']) ? (int)$_GET['usuario'] : null,
    'data_inicio' => isset($_GET['data_inicio']) ? $_GET['data_inicio'] : null,
    'data_fim' => isset($_GET['data_fim']) ? $_GET['data_fim'] : null,
    'busca' => isset($_GET['busca']) ? $mysqli->real_escape_string($_GET['busca']) : null
];

// Construir query com filtros
$query = "SELECT l.*, u.nome as usuario_nome FROM logs l LEFT JOIN usuarios u ON l.usuario_id = u.id WHERE 1=1";
$params = [];

if ($filtros['usuario']) {
    $query .= " AND l.usuario_id = ?";
    $params[] = $filtros['usuario'];
}

if ($filtros['data_inicio']) {
    $query .= " AND DATE(l.data) >= ?";
    $params[] = $filtros['data_inicio'];
}

if ($filtros['data_fim']) {
    $query .= " AND DATE(l.data) <= ?";
    $params[] = $filtros['data_fim'];
}

if ($filtros['busca']) {
    $query .= " AND l.descricao LIKE ?";
    $params[] = '%' . $filtros['busca'] . '%';
}

$query .= " ORDER BY l.data DESC";

// Preparar e executar query
$stmt = $mysqli->prepare($query);
if ($params) {
    $types = str_repeat('s', count($params));
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
$logs = $result->fetch_all(MYSQLI_ASSOC);

// Obter lista de usuários para filtro
$usuarios = $mysqli->query("SELECT id, nome FROM usuarios ORDER BY nome");
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Logs do Sistema</title>
    <link rel="stylesheet" href="../../../CSS/plus.css">
    <link rel="stylesheet" href="../../../CSS/plus2.css">
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body>

<div class="admin-container">
    <h2>Logs do Sistema</h2>
    
    <!-- Filtros -->
    <div class="card filtros">
        <h3>Filtrar Logs</h3>
        <form method="GET" class="form-filtros">
            <div class="form-row">
                <div class="form-group">
                    <label for="usuario">Usuário:</label>
                    <select id="usuario" name="usuario">
                        <option value="">Todos</option>
                        <?php while ($usuario = $usuarios->fetch_assoc()): ?>
                        <option value="<?= $usuario['id'] ?>" <?= $filtros['usuario'] == $usuario['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($usuario['nome']) ?>
                        </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="data_inicio">Data Início:</label>
                    <input type="date" id="data_inicio" name="data_inicio" value="<?= $filtros['data_inicio'] ?>">
                </div>
                
                <div class="form-group">
                    <label for="data_fim">Data Fim:</label>
                    <input type="date" id="data_fim" name="data_fim" value="<?= $filtros['data_fim'] ?>">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group busca">
                    <label for="busca">Buscar:</label>
                    <input type="text" id="busca" name="busca" placeholder="Pesquisar nos logs..." value="<?= htmlspecialchars($filtros['busca'] ?? '') ?>">
                    <button type="submit" class="btn-buscar">
                        <i class="lucide lucide-search"></i>
                    </button>
                </div>
                
                <a href="admin_logs.php" class="btn-limpar">Limpar Filtros</a>
            </div>
        </form>
    </div>
    
    <!-- Lista de Logs -->
    <div class="card">
        <div class="logs-header">
            <h3>Registos de Atividade</h3>
            <div class="total-logs">Total: <?= count($logs) ?> registos</div>
        </div>
        
        <div class="logs-container">
            <?php if (empty($logs)): ?>
                <p class="sem-logs">Nenhum registro encontrado com os filtros aplicados.</p>
            <?php else: ?>
                <table class="tabela-logs">
                    <thead>
                        <tr>
                            <th>Data/Hora</th>
                            <th>Usuário</th>
                            <th>Ação</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($logs as $log): ?>
                        <tr>
                            <td><?= date('d/m/Y H:i:s', strtotime($log['data'] ?? '')) ?></td>
                            <td><?= $log['usuario_nome'] ?? 'Sistema' ?></td>
                            <td><?= htmlspecialchars($log['descricao'] ?? '') ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
        
        <!-- Paginação (simplificada) -->
        <div class="paginacao">
            <button class="btn-pagina" disabled>Anterior</button>
            <span class="pagina-atual">Página 1</span>
            <button class="btn-pagina">Próxima</button>
        </div>
    </div>
</div>

</body>
</html>