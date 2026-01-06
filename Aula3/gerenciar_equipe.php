<?php
session_start();
require 'db.php';
require 'auth.php';

// Verificar se é gerente

if ($_SESSION['nivel_acesso'] !== 'gerente') {
    header("Location: acesso_negado.php");
    exit();
}
    

// Obter membros da equipe
$equipe = $mysqli->query("
    SELECT u.id, u.nome, u.email, u.data_cadastro, 
           COUNT(v.id) as total_vendas, SUM(v.total) as valor_vendas
    FROM usuarios u
    LEFT JOIN vendas v ON v.usuario_id = u.id AND MONTH(v.data_venda) = MONTH(CURRENT_DATE())
    WHERE u.gerente_id = {$_SESSION['usuario_id']}
    GROUP BY u.id
    ORDER BY u.nome
")->fetch_all(MYSQLI_ASSOC);

// Processar formulário de adicionar membro
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['adicionar_membro'])) {
    $email = $mysqli->real_escape_string($_POST['email']);
    
    // Verificar se usuário existe
    $usuario = $mysqli->query("SELECT id FROM usuarios WHERE email = '$email'")->fetch_assoc();
    
    if ($usuario) {
        $mysqli->query("UPDATE usuarios SET gerente_id = {$_SESSION['usuario_id']} WHERE id = {$usuario['id']}");
        header("Location: gerenciar_equipe.php?success=1");
        exit();
    } else {
        $error = "Usuário não encontrado";
    }
}
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gerenciar Equipe</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/dashboard.css">
    <link rel="stylesheet" href="css/index.css">
    <link rel="stylesheet" href="css/mobile.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container">
        <h1><i class="fas fa-users"></i> Gerenciar Equipe</h1>
        
        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success">Membro adicionado com sucesso!</div>
        <?php endif; ?>
        
        <div class="card">
            <div class="card-body">
                <h2>Adicionar Membro à Equipe</h2>
                <form method="POST" id="form-adicionar">
                    <div class="form-group">
                        <label for="email">E-mail do Usuário</label>
                        <input type="email" id="email" name="email" class="form-control" required>
                        <?php if (isset($error)): ?>
                            <div class="text-danger"><?= $error ?></div>
                        <?php endif; ?>
                    </div>
                    <button type="submit" name="adicionar_membro" class="btn btn-primary">
                        <i class="fas fa-user-plus"></i> Adicionar
                    </button>
                </form>
            </div>
        </div>
        
        <div class="card mt-4">
            <div class="card-body">
                <h2>Membros da Equipe</h2>
                <div class="table-responsive">
                    <table class="table" id="tabela-equipe">
                        <thead>
                            <tr>
                                <th>Nome</th>
                                <th>E-mail</th>
                                <th>Cadastro</th>
                                <th>Vendas (Mês)</th>
                                <th>Valor (Mês)</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($equipe as $membro): ?>
                            <tr>
                                <td><?= htmlspecialchars($membro['nome']) ?></td>
                                <td><?= htmlspecialchars($membro['email']) ?></td>
                                <td><?= date('d/m/Y', strtotime($membro['data_cadastro'])) ?></td>
                                <td><?= $membro['total_vendas'] ?></td>
                                <td><?= number_format($membro['valor_vendas'], 2, ',', '.') ?> MZN</td>
                                <td>
                                    <a href="#" class="btn btn-sm btn-info btn-visualizar" data-id="<?= $membro['id'] ?>">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="#" class="btn btn-sm btn-danger btn-remover" data-id="<?= $membro['id'] ?>">
                                        <i class="fas fa-user-minus"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <?php include 'includes/footer.php'; ?>
    
    <!-- Modal Visualizar Membro -->
    <div class="modal fade" id="modalMembro" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Detalhes do Membro</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body" id="detalhes-membro">
                    Carregando...
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Fechar</button>
                </div>
            </div>
        </div>
    </div>
    
    <script src="js/script.js"></script>
</body>
</html>