<?php
session_start();
require_once 'config.php';

$erro = '';
$sucesso = '';

// Processar formulário de cliente
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cadastrar'])) {
    $nome = trim($_POST['nome']);
    $telefone = trim($_POST['telefone']);
    $email = trim($_POST['email']);
    $endereco = trim($_POST['endereco']);
    
    if (empty($nome)) {
        $erro = "Nome do cliente é obrigatório!";
    } else {
        $sql = "INSERT INTO clientes (nome, telefone, email, endereco) 
                VALUES (?, ?, ?, ?)";
        $stmt = $mysqli->prepare($sql);
        $stmt->bind_param("ssss", $nome, $telefone, $email, $endereco);
        
        if ($stmt->execute()) {
            $sucesso = "Cliente cadastrado com sucesso!";
            registrarLog($mysqli, null, $_SESSION['usuario_id'], 'cadastro_cliente', "Cliente cadastrado: $nome");
        } else {
            $erro = "Erro ao cadastrar cliente!";
        }
    }
}

// Listar clientes
$clientes = [];
$sql = "SELECT id, nome, telefone, email FROM clientes WHERE ativo = TRUE ORDER BY nome";
if ($result = $mysqli->query($sql)) {
    $clientes = $result->fetch_all(MYSQLI_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cadastro de Clientes</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-8">

                            <ul class="nav nav-tabs">
                    <li class="nav-item">
                        <a class="nav-link active" href="cadastrar_produto.php">
                            <i class="bi bi-box-seam"></i> Cadastrar Produto
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="cadastrar_fornecedor.php">
                            <i class="bi bi-truck"></i> Cadastrar Fornecedor
                        </a>
                    </li>

                     <li class="nav-item">
                        <a class="nav-link" href="clientes.php">
                            <i class="bi bi-truck"></i> Cadastrar Cliente
                        </a>
                    </li>

                </ul>

                <div class="card mt-4">
                    <div class="card-header bg-primary text-white">
                        <h3><i class="bi bi-people"></i> Cadastro de Clientes</h3>
                    </div>
                    <div class="card-body">
                        <?php if ($erro): ?>
                            <div class="alert alert-danger"><?= $erro ?></div>
                        <?php endif; ?>
                        
                        <?php if ($sucesso): ?>
                            <div class="alert alert-success"><?= $sucesso ?></div>
                        <?php endif; ?>
                        
                        <form method="POST">
                            <div class="mb-3">
                                <label for="nome" class="form-label">Nome</label>
                                <input type="text" class="form-control" id="nome" name="nome" required>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="telefone" class="form-label">Telefone</label>
                                    <input type="text" class="form-control" id="telefone" name="telefone">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="email" class="form-label">E-mail</label>
                                    <input type="email" class="form-control" id="email" name="email">
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="endereco" class="form-label">Endereço</label>
                                <textarea class="form-control" id="endereco" name="endereco" rows="2"></textarea>
                            </div>
                            
                            <div class="d-grid gap-2">
                                <button type="submit" name="cadastrar" class="btn btn-primary">
                                    <i class="bi bi-save"></i> Cadastrar Cliente
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
                
                <div class="card mt-4">
                    <div class="card-header bg-secondary text-white">
                        <h4><i class="bi bi-list-ul"></i> Clientes Cadastrados</h4>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Nome</th>
                                        <th>Telefone</th>
                                        <th>E-mail</th>
                                        <th>Ações</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($clientes as $cliente): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($cliente['nome']) ?></td>
                                            <td><?= htmlspecialchars($cliente['telefone']) ?></td>
                                            <td><?= htmlspecialchars($cliente['email']) ?></td>
                                            <td>
                                                <a href="editar_cliente.php?id=<?= $cliente['id'] ?>" class="btn btn-sm btn-warning">
                                                    <i class="bi bi-pencil"></i>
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
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>