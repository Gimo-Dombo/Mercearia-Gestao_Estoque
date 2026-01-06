<?php
session_start();
include 'db.php';

if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit();
}

// Verificar se o usuário tem permissão para abrir caixa
$usuario_id = $_SESSION['usuario_id'];
$nivel_acesso = $_SESSION['nivel_acesso'] ?? '';
if (!in_array($nivel_acesso, ['admin', 'gerente', 'funcionario'])) {
    $_SESSION['erro'] = "Você não tem permissão para abrir o caixa";
    header("Location: index.php");
    exit();
}

// Verificar se já existe caixa aberto para este usuário
$caixa_aberto = $mysqli->query("SELECT id FROM caixa WHERE usuario_id = $usuario_id AND status = 'aberto' LIMIT 1");

if ($caixa_aberto->num_rows > 0) {
    $_SESSION['aviso'] = "Você já tem um caixa aberto";
    header("Location: caixa.php");
    exit();
}

// Processar abertura do caixa
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $valor_inicial = (float)str_replace(',', '.', $_POST['valor_inicial']);
        $observacoes = $mysqli->real_escape_string($_POST['observacoes'] ?? '');

        // Validações
        if ($valor_inicial < 0) {
            throw new Exception("O valor inicial não pode ser negativo");
        }

        // Inserir no banco de dados
        $query = "INSERT INTO caixa (usuario_id, valor_inicial, observacoes, status) 
                  VALUES (?, ?, ?, 'aberto')";
        $stmt = $mysqli->prepare($query);
        $stmt->bind_param("ids", $usuario_id, $valor_inicial, $observacoes);

        if (!$stmt->execute()) {
            throw new Exception("Erro ao abrir o caixa: " . $stmt->error);
        }

        $_SESSION['sucesso'] = "Caixa aberto com sucesso";
        header("Location: caixa.php");
        exit();

    } catch (Exception $e) {
        $_SESSION['erro'] = $e->getMessage();
        header("Location: abrir_caixa.php");
        exit();
    }
}

// Obter informações do usuário para exibição
$usuario = $mysqli->query("SELECT nome, apelido FROM usuarios WHERE id = $usuario_id")->fetch_assoc();
$data_atual = date('d/m/Y H:i:s');
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Abrir Caixa - Sistema de Vendas</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/index.css">
    <link rel="stylesheet" href="css/abrir_caixa.css">
    lin
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        .caixa-container {
            max-width: 600px;
            margin: 2rem auto;
            padding: 2rem;
            background: #fff;
            border-radius: 8px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        .caixa-header {
            text-align: center;
            margin-bottom: 2rem;
        }
        .caixa-info {
            margin-bottom: 1.5rem;
            padding: 1rem;
            background: #f8f9fa;
            border-radius: 5px;
        }
        .form-group {
            margin-bottom: 1.5rem;
        }
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: bold;
        }
        .form-control {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #ced4da;
            border-radius: 4px;
            font-size: 1rem;
        }
        .btn {
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 1rem;
            transition: background 0.3s;
        }
        .btn-primary {
            background: #007bff;
            color: white;
        }
        .btn-primary:hover {
            background: #0069d9;
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container">
        <div class="caixa-container">
            <div class="caixa-header">
                <h1><i class="fas fa-cash-register"></i> Abertura de Caixa</h1>
            </div>
            
            <?php if (isset($_SESSION['erro'])): ?>
                <div class="alert alert-danger"><?= $_SESSION['erro'] ?></div>
                <?php unset($_SESSION['erro']); ?>
            <?php endif; ?>
            
            <div class="caixa-info">
                <p><strong>Responsável:</strong> <?= htmlspecialchars($usuario['nome']) ?> (<?= htmlspecialchars($usuario['apelido']) ?>)</p>
                <p><strong>Data/Hora:</strong> <?= $data_atual ?></p>
            </div>
            
            <form method="POST">
                <div class="form-group">
                    <label for="valor_inicial">Valor Inicial (MZN)</label>
                    <input type="text" id="valor_inicial" name="valor_inicial" class="form-control" 
                           placeholder="0,00" required pattern="^\d+([\,\.]\d{1,2})?$">
                    <small class="form-text">Digite o valor em dinheiro disponível no caixa</small>
                </div>
                
                <div class="form-group">
                    <label for="observacoes">Observações</label>
                    <textarea id="observacoes" name="observacoes" class="form-control" rows="3"></textarea>
                </div>
                
                <div class="form-group text-right">
                    <a href="index.php" class="btn btn-secondary">Cancelar</a>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-lock-open"></i> Abrir Caixa
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <?php include 'includes/footer.php'; ?>
    
    <script>
        // Formatação do valor monetário
        document.getElementById('valor_inicial').addEventListener('blur', function(e) {
            let value = e.target.value.replace('.', '').replace(',', '.');
            value = parseFloat(value).toFixed(2);
            e.target.value = value.replace('.', ',');
        });
        
        // Validação do formulário
        document.querySelector('form').addEventListener('submit', function(e) {
            const valor = document.getElementById('valor_inicial').value;
            if (!valor || isNaN(valor.replace(',', '.'))) {
                e.preventDefault();
                alert('Por favor, insira um valor válido para o caixa');
            }
        });
    </script>
</body>
</html>