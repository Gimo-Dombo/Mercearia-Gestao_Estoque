<?php
require 'db.php';
//require 'auth.php';
//requireNivelAcesso('admin');

// Paginação
$pagina = isset($_GET['pagina']) ? (int)$_GET['pagina'] : 1;
$por_pagina = 10;
$offset = ($pagina - 1) * $por_pagina;

// Filtros
$filtro = isset($_GET['filtro']) ? $_GET['filtro'] : '';
$nivel_acesso = isset($_GET['nivel_acesso']) ? $_GET['nivel_acesso'] : '';

// Consulta usuários
$query = "SELECT SQL_CALC_FOUND_ROWS id, nome, email, username, nivel_acesso, data_cadastro, ativo 
          FROM usuarios 
          WHERE (nome LIKE ? OR email LIKE ? OR username LIKE ?)";
$params = ["%$filtro%", "%$filtro%", "%$filtro%"];

if ($nivel_acesso) {
    $query .= " AND nivel_acesso = ?";
    $params[] = $nivel_acesso;
}

$query .= " ORDER BY data_cadastro DESC LIMIT $offset, $por_pagina";

$stmt = $mysqli->prepare($query);
$stmt->bind_param(str_repeat('s', count($params)), ...$params);
$stmt->execute();
$usuarios = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Total de usuários para paginação
$total_usuarios = $mysqli->query("SELECT FOUND_ROWS()")->fetch_row()[0];
$total_paginas = ceil($total_usuarios / $por_pagina);
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gerenciar Usuários - Sistema Mercearia</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/dashboard_admin.css">
    <link rel="stylesheet" href="css/index.css">
    <link rel="stylesheet" href="css/dashboard.css">
    <link rel="stylesheet" href="css/mobile.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <?php include 'includes/header_admin1.php'; ?>
    
    <div class="container">
        <div class="page-header">
            <h1><i class="fas fa-users"></i> Gerenciar Usuários</h1>
            <a href="editar_usuario.php" class="btn btn-primary"><i class="fas fa-plus"></i> Novo Usuário</a>
        </div>
        
        <div class="filtros-card">
            <form method="GET" class="filtros-form">
                <div class="form-group">
                    <input type="text" name="filtro" placeholder="Buscar por nome, e-mail ou username" value="<?= htmlspecialchars($filtro) ?>">
                </div>
                <div class="form-group">
                    <select name="nivel_acesso">
                        <option value="">Todos os níveis</option>
                        <option value="admin" <?= $nivel_acesso === 'admin' ? 'selected' : '' ?>>Administrador</option>
                        <option value="gerente" <?= $nivel_acesso === 'gerente' ? 'selected' : '' ?>>Gerente</option>
                        <option value="funcionario" <?= $nivel_acesso === 'funcionario' ? 'selected' : '' ?>>Funcionário</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-secondary"><i class="fas fa-filter"></i> Filtrar</button>
                <a href="gerenciar_usuarios.php" class="btn btn-outline">Limpar</a>
            </form>
        </div>
        
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nome</th>
                        <th>E-mail</th>
                        <th>Username</th>
                        <th>Nível</th>
                        <th>Cadastro</th>
                        <th>Status</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($usuarios as $usuario): ?>
                    <tr>
                        <td><?= $usuario['id'] ?></td>
                        <td><?= htmlspecialchars($usuario['nome']) ?></td>
                        <td><?= htmlspecialchars($usuario['email']) ?></td>
                        <td><?= htmlspecialchars($usuario['username']) ?></td>
                        <td>
                            <span class="badge <?= $usuario['nivel_acesso'] ?>">
                                <?= ucfirst($usuario['nivel_acesso']) ?>
                            </span>
                        </td>
                        <td><?= date('d/m/Y', strtotime($usuario['data_cadastro'])) ?></td>
                        <td>
                            <span class="status-badge <?= $usuario['ativo'] ? 'active' : 'inactive' ?>">
                                <?= $usuario['ativo'] ? 'Ativo' : 'Inativo' ?>
                            </span>
                        </td>
                        <td class="actions">
                            <a href="editar_usuario.php?id=<?= $usuario['id'] ?>" class="btn btn-sm btn-primary" title="Editar">
                                <i class="fas fa-edit"></i>
                            </a>
                            <?php if ($usuario['id'] != $_SESSION['usuario_id'] ): ?>
                            <form action="alterar_status_usuario.php" method="POST" class="inline-form">
                                <input type="hidden" name="id" value="<?= $usuario['id'] ?>">
                                <input type="hidden" name="acao" value="<?= $usuario['ativo'] ? 'desativar' : 'ativar' ?>">
                                <button type="submit" class="btn btn-sm <?= $usuario['ativo'] ? 'btn-warning' : 'btn-success' ?>" title="<?= $usuario['ativo'] ? 'Desativar' : 'Ativar' ?>">
                                    <i class="fas <?= $usuario['ativo'] ? 'fa-user-slash' : 'fa-user-check' ?>"></i>
                                </button>
                            </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <?php if ($total_paginas > 1): ?>
        <div class="pagination">
            <?php if ($pagina > 1): ?>
            <a href="?<?= http_build_query(array_merge($_GET, ['pagina' => $pagina - 1])) ?>" class="btn btn-outline">
                <i class="fas fa-chevron-left"></i> Anterior
            </a>
            <?php endif; ?>
            
            <span>Página <?= $pagina ?> de <?= $total_paginas ?></span>
            
            <?php if ($pagina < $total_paginas): ?>
            <a href="?<?= http_build_query(array_merge($_GET, ['pagina' => $pagina + 1])) ?>" class="btn btn-outline">
                Próxima <i class="fas fa-chevron-right"></i>
            </a>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
    
    <?php include 'includes/footer.php'; ?>
</body>
</html>