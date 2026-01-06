<?php
session_start();
include 'db.php';

if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit();
}

$clientes = [];
$cliente_edit = null;

// Buscar clientes
$query = "SELECT * FROM clientes WHERE ativo = TRUE ORDER BY nome";
$result = $mysqli->query($query);
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $clientes[] = $row;
    }
}

// Adicionar/Editar cliente
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = trim($_POST['nome']);
    $email = trim($_POST['email']);
    $telefone = trim($_POST['telefone']);
    $endereco = trim($_POST['endereco']);
    
    if (isset($_POST['cliente_id'])) {
        // Editar cliente
        $cliente_id = $_POST['cliente_id'];
        $query = "UPDATE clientes SET nome = ?, email = ?, telefone = ?, endereco = ? WHERE id = ?";
        $stmt = $mysqli->prepare($query);
        $stmt->bind_param("ssssi", $nome, $email, $telefone, $endereco, $cliente_id);
    } else {
        // Novo cliente
        $query = "INSERT INTO clientes (nome, email, telefone, endereco) VALUES (?, ?, ?, ?)";
        $stmt = $mysqli->prepare($query);
        $stmt->bind_param("ssss", $nome, $email, $telefone, $endereco);
    }
    
    if ($stmt->execute()) {
        header("Location: clientes.php?sucesso=1");
        exit();
    }
}

// Carregar cliente para edição
if (isset($_GET['editar'])) {
    $cliente_id = $_GET['editar'];
    $query = "SELECT * FROM clientes WHERE id = ?";
    $stmt = $mysqli->prepare($query);
    $stmt->bind_param("i", $cliente_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $cliente_edit = $result->fetch_assoc();
}

// Inativar cliente
if (isset($_GET['inativar'])) {
    $cliente_id = $_GET['inativar'];
    $query = "UPDATE clientes SET ativo = FALSE WHERE id = ?";
    $stmt = $mysqli->prepare($query);
    $stmt->bind_param("i", $cliente_id);
    $stmt->execute();
    header("Location: clientes.php?sucesso=1");
    exit();
}
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestão de Clientes - Sistema de Caixa</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Roboto', sans-serif;
        }

        body {
            background: #f5f7fa;
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
        }

        .header {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            margin-bottom: 30px;
            text-align: center;
        }

        .header h1 {
            color: #1a73e8;
            margin-bottom: 10px;
        }

        .grid {
            display: grid;
            grid-template-columns: 1fr 2fr;
            gap: 30px;
        }

        .form-section {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            height: fit-content;
            position: sticky;
            top: 20px;
        }

        .list-section {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-control {
            width: 100%;
            padding: 12px;
            border: 2px solid #e1e5e9;
            border-radius: 8px;
            font-size: 14px;
            transition: border-color 0.3s ease;
        }

        .form-control:focus {
            outline: none;
            border-color: #1a73e8;
        }

        .btn {
            padding: 12px 25px;
            border: none;
            border-radius: 8px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .btn-primary {
            background: #1a73e8;
            color: white;
        }

        .btn-primary:hover {
            background: #0d62d9;
        }

        .btn-secondary {
            background: #6c757d;
            color: white;
        }

        .btn-secondary:hover {
            background: #5a6268;
        }

        .btn-danger {
            background: #ea4335;
            color: white;
        }

        .btn-danger:hover {
            background: #d33426;
        }

        .btn-block {
            width: 100%;
        }

        .clientes-list {
            display: grid;
            gap: 15px;
        }

        .cliente-card {
            display: flex;
            justify-content: between;
            align-items: center;
            padding: 20px;
            border: 1px solid #e1e5e9;
            border-radius: 10px;
            transition: all 0.3s ease;
        }

        .cliente-card:hover {
            border-color: #1a73e8;
            box-shadow: 0 3px 10px rgba(0,0,0,0.1);
        }

        .cliente-info {
            flex: 1;
        }

        .cliente-nome {
            font-weight: 600;
            margin-bottom: 5px;
            color: #333;
        }

        .cliente-detalhes {
            font-size: 13px;
            color: #666;
        }

        .cliente-actions {
            display: flex;
            gap: 10px;
        }

        .action-btn {
            padding: 8px 12px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 12px;
            text-decoration: none;
            display: inline-block;
            text-align: center;
        }

        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: #666;
        }

        .empty-state i {
            font-size: 48px;
            margin-bottom: 15px;
            opacity: 0.5;
        }

        .alert {
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
            text-align: center;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .search-box {
            position: relative;
            margin-bottom: 20px;
        }

        .search-box input {
            padding-left: 40px;
        }

        .search-box i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #666;
        }

        @media (max-width: 768px) {
            .grid {
                grid-template-columns: 1fr;
            }
            
            .form-section {
                position: static;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1><i class="fas fa-users"></i> Gestão de Clientes</h1>
            <p>Cadastre e gerencie seus clientes</p>
        </div>

        <?php if (isset($_GET['sucesso'])): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> Operação realizada com sucesso!
            </div>
        <?php endif; ?>

        <div class="grid">
            <!-- Formulário -->
            <div class="form-section">
                <h3 style="margin-bottom: 20px; color: #333;">
                    <i class="fas fa-<?php echo $cliente_edit ? 'edit' : 'plus'; ?>"></i>
                    <?php echo $cliente_edit ? 'Editar Cliente' : 'Novo Cliente'; ?>
                </h3>

                <form method="POST" action="">
                    <?php if ($cliente_edit): ?>
                        <input type="hidden" name="cliente_id" value="<?php echo $cliente_edit['id']; ?>">
                    <?php endif; ?>

                    <div class="form-group">
                        <label>Nome Completo *</label>
                        <input type="text" name="nome" class="form-control" 
                               value="<?php echo $cliente_edit['nome'] ?? ''; ?>" required>
                    </div>

                    <div class="form-group">
                        <label>E-mail</label>
                        <input type="email" name="email" class="form-control" 
                               value="<?php echo $cliente_edit['email'] ?? ''; ?>">
                    </div>

                    <div class="form-group">
                        <label>Telefone</label>
                        <input type="text" name="telefone" class="form-control" 
                               value="<?php echo $cliente_edit['telefone'] ?? ''; ?>"
                               oninput="formatPhone(this)">
                    </div>

                    <div class="form-group">
                        <label>Endereço</label>
                        <textarea name="endereco" class="form-control" rows="3"><?php echo $cliente_edit['endereco'] ?? ''; ?></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary btn-block">
                        <i class="fas fa-save"></i> 
                        <?php echo $cliente_edit ? 'Atualizar Cliente' : 'Cadastrar Cliente'; ?>
                    </button>

                    <?php if ($cliente_edit): ?>
                        <a href="clientes.php" class="btn btn-secondary btn-block" style="margin-top: 10px;">
                            <i class="fas fa-times"></i> Cancelar Edição
                        </a>
                    <?php endif; ?>
                </form>
            </div>

            <!-- Lista de Clientes -->
            <div class="list-section">
                <div class="search-box">
                    <i class="fas fa-search"></i>
                    <input type="text" id="search" class="form-control" placeholder="Buscar cliente...">
                </div>

                <?php if (empty($clientes)): ?>
                    <div class="empty-state">
                        <i class="fas fa-users"></i>
                        <h3>Nenhum cliente cadastrado</h3>
                        <p>Comece cadastrando seu primeiro cliente.</p>
                    </div>
                <?php else: ?>
                    <div class="clientes-list" id="clientes-list">
                        <?php foreach ($clientes as $cliente): ?>
                            <div class="cliente-card">
                                <div class="cliente-info">
                                    <div class="cliente-nome"><?php echo htmlspecialchars($cliente['nome']); ?></div>
                                    <div class="cliente-detalhes">
                                        <?php if ($cliente['email']): ?>
                                            <i class="fas fa-envelope"></i> <?php echo $cliente['email']; ?> 
                                        <?php endif; ?>
                                        <?php if ($cliente['telefone']): ?>
                                            | <i class="fas fa-phone"></i> <?php echo $cliente['telefone']; ?>
                                        <?php endif; ?>
                                        <?php if ($cliente['endereco']): ?>
                                            | <i class="fas fa-map-marker-alt"></i> <?php echo substr($cliente['endereco'], 0, 30); ?>...
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="cliente-actions">
                                    <a href="?editar=<?php echo $cliente['id']; ?>" class="action-btn" 
                                       style="background: #1a73e8; color: white;">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="?inativar=<?php echo $cliente['id']; ?>" class="action-btn" 
                                       style="background: #ea4335; color: white;"
                                       onclick="return confirm('Tem certeza que deseja inativar este cliente?')">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        function formatPhone(input) {
            let value = input.value.replace(/\D/g, '');
            
            if (value.length > 11) {
                value = value.substring(0, 11);
            }
            
            if (value.length > 6) {
                value = value.replace(/(\d{2})(\d{5})(\d{4})/, '($1) $2-$3');
            } else if (value.length > 2) {
                value = value.replace(/(\d{2})(\d{0,5})/, '($1) $2');
            } else if (value.length > 0) {
                value = value.replace(/(\d{0,2})/, '($1');
            }
            
            input.value = value;
        }

        // Busca em tempo real
        document.getElementById('search').addEventListener('input', function(e) {
            const searchTerm = e.target.value.toLowerCase();
            const clientes = document.querySelectorAll('.cliente-card');
            
            clientes.forEach(cliente => {
                const nome = cliente.querySelector('.cliente-nome').textContent.toLowerCase();
                if (nome.includes(searchTerm)) {
                    cliente.style.display = 'flex';
                } else {
                    cliente.style.display = 'none';
                }
            });
        });

        // Auto-focus no primeiro campo
        document.querySelector('input[name="nome"]')?.focus();
    </script>
</body>
</html>