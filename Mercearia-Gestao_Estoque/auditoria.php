<?php
session_start();
require 'db.php';
require 'auth.php';

// Verificar se o usuário é administrador

if ($_SESSION['nivel_acesso'] !== 'admin') {
    header("Location: acesso_negado.php");
    exit();
}
    

// Filtros
$tipo = isset($_GET['tipo']) ? $_GET['tipo'] : '';
$usuario_id = isset($_GET['usuario_id']) ? (int)$_GET['usuario_id'] : 0;
$data_inicio = isset($_GET['data_inicio']) ? $_GET['data_inicio'] : '';
$data_fim = isset($_GET['data_fim']) ? $_GET['data_fim'] : '';

// Paginação
$pagina = isset($_GET['pagina']) ? (int)$_GET['pagina'] : 1;
$por_pagina = 20;
$offset = ($pagina - 1) * $por_pagina;

// Consulta auditoria
$query = "SELECT SQL_CALC_FOUND_ROWS a.*, u.nome as usuario_nome 
          FROM auditoria a
          LEFT JOIN usuarios u ON a.usuario_id = u.id
          WHERE 1=1";
$params = [];
$types = '';

if ($tipo) {
    $query .= " AND a.tipo = ?";
    $params[] = $tipo;
    $types .= 's';
}

if ($usuario_id > 0) {
    $query .= " AND a.usuario_id = ?";
    $params[] = $usuario_id;
    $types .= 'i';
}

if ($data_inicio) {
    $query .= " AND DATE(a.data_registro) >= ?";
    $params[] = $data_inicio;
    $types .= 's';
}

if ($data_fim) {
    $query .= " AND DATE(a.data_registro) <= ?";
    $params[] = $data_fim;
    $types .= 's';
}

$query .= " ORDER BY a.data_registro DESC LIMIT $offset, $por_pagina";

$stmt = $mysqli->prepare($query);
if ($params) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$registros = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Obter o total de registros para paginação
$total_registros = $mysqli->query("SELECT FOUND_ROWS()")->fetch_row()[0];
$total_paginas = ceil($total_registros / $por_pagina);

// Obter lista de usuários para o filtro
$usuarios = $mysqli->query("SELECT id, nome FROM usuarios ORDER BY nome")->fetch_all(MYSQLI_ASSOC);

// Tipos de auditoria disponíveis
$tipos_auditoria = ['login', 'logout', 'alteracao', 'exclusao', 'criacao', 'acesso', 'configuracao'];
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Auditoria do Sistema - Admin</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/dashboard.css">
    <link rel="stylesheet" href="css/index.css">
    <link rel="stylesheet" href="css/mobile.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <?php include 'includes/header_admin1.php'; ?>
    
    <div class="container">
        <h1><i class="fas fa-shield-alt"></i> Auditoria do Sistema</h1>
        
        <!-- Filtros -->
        <div class="card filter-card">
            <div class="card-body">
                <form method="get" action="">
                    <div class="form-row">
                        <div class="form-group col-md-3">
                            <label for="tipo">Tipo de Evento</label>
                            <select class="form-control" id="tipo" name="tipo">
                                <option value="">Todos</option>
                                <?php foreach ($tipos_auditoria as $tipo_opcao): ?>
                                    <option value="<?= $tipo_opcao ?>" <?= $tipo === $tipo_opcao ? 'selected' : '' ?>>
                                        <?= ucfirst($tipo_opcao) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group col-md-3">
                            <label for="usuario_id">Usuário</label>
                            <select class="form-control" id="usuario_id" name="usuario_id">
                                <option value="0">Todos</option>
                                <?php foreach ($usuarios as $usuario): ?>
                                    <option value="<?= $usuario['id'] ?>" <?= $usuario_id == $usuario['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($usuario['nome']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group col-md-3">
                            <label for="data_inicio">Data Início</label>
                            <input type="date" class="form-control" id="data_inicio" name="data_inicio" value="<?= htmlspecialchars($data_inicio) ?>">
                        </div>
                        <div class="form-group col-md-3">
                            <label for="data_fim">Data Fim</label>
                            <input type="date" class="form-control" id="data_fim" name="data_fim" value="<?= htmlspecialchars($data_fim) ?>">
                        </div>
                    </div>
                    <div class="form-row mt-3">
                        <div class="form-group col-md-12">
                            <button type="submit" class="btn btn-primary"><i class="fas fa-filter"></i> Filtrar</button>
                            <a href="auditoria.php" class="btn btn-secondary"><i class="fas fa-broom"></i> Limpar</a>
                        </div>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Tabela de registros -->
        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead class="thead-dark">
                            <tr>
                                <th>Data/Hora</th>
                                <th>Usuário</th>
                                <th>Tipo</th>
                                <th>Descrição</th>
                                <th>IP</th>
                                <th>Detalhes</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($registros)): ?>
                                <tr>
                                    <td colspan="6" class="text-center">Nenhum registro de auditoria encontrado</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($registros as $registro): ?>
                                    <tr>
                                        <td><?= htmlspecialchars(date('d/m/Y H:i', strtotime($registro['data_registro']))) ?></td>
                                        <td><?= htmlspecialchars($registro['usuario_nome'] ?? 'Sistema') ?></td>
                                        <td><span class="badge badge-<?= 
                                            $registro['tipo'] === 'login' ? 'success' : 
                                            ($registro['tipo'] === 'logout' ? 'info' : 
                                            ($registro['tipo'] === 'alteracao' ? 'warning' : 
                                            ($registro['tipo'] === 'exclusao' ? 'danger' : 'primary'))) 
                                            ?>"><?= htmlspecialchars($registro['tipo']) ?></span></td>
                                        <td><?= htmlspecialchars($registro['descricao']) ?></td>
                                        <td><?= htmlspecialchars($registro['ip']) ?></td>
                                        <td>
                                            <button class="btn btn-sm btn-info btn-detalhes" data-id="<?= $registro['id'] ?>">
                                                <i class="fas fa-info-circle"></i>
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- Paginação -->
                <?php if ($total_paginas > 1): ?>
                    <nav aria-label="Page navigation" class="mt-4">
                        <ul class="pagination justify-content-center">
                            <?php if ($pagina > 1): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['pagina' => $pagina - 1])) ?>" aria-label="Anterior">
                                        <span aria-hidden="true">&laquo;</span>
                                    </a>
                                </li>
                            <?php endif; ?>
                            
                            <?php for ($i = 1; $i <= $total_paginas; $i++): ?>
                                <li class="page-item <?= $i == $pagina ? 'active' : '' ?>">
                                    <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['pagina' => $i])) ?>"><?= $i ?></a>
                                </li>
                            <?php endfor; ?>
                            
                            <?php if ($pagina < $total_paginas): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['pagina' => $pagina + 1])) ?>" aria-label="Próximo">
                                        <span aria-hidden="true">&raquo;</span>
                                    </a>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </nav>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Modal Detalhes -->
    <div class="modal fade" id="detalhesModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Detalhes do Registro de Auditoria</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body" id="modal-body-content">
                    Carregando detalhes...
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Fechar</button>
                </div>
            </div>
        </div>
    </div>
    
    <?php include 'includes/footer.php'; ?>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        $(document).ready(function() {
            // Mostrar detalhes do registro
            $('.btn-detalhes').click(function() {
                var id = $(this).data('id');
                $.ajax({
                    url: 'ajax/get_auditoria_details.php',
                    type: 'GET',
                    data: {id: id},
                    success: function(response) {
                        $('#modal-body-content').html(response);
                        $('#detalhesModal').modal('show');
                    },
                    error: function() {
                        $('#modal-body-content').html('<div class="alert alert-danger">Erro ao carregar detalhes.</div>');
                        $('#detalhesModal').modal('show');
                    }
                });
            });
        });
    </script>
</body>
</html>