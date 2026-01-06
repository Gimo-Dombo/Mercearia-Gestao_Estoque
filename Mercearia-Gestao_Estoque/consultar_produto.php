<?php
session_start();
include 'db.php';

if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit();
}

$produto = null;
$mensagem = '';

// Consultar por código de barras ou nome
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $busca = trim($_POST['busca']);
    
    if (!empty($busca)) {
        $query = "SELECT p.*, c.nome as categoria 
                 FROM produtos p 
                 LEFT JOIN categorias c ON p.categoria_id = c.id 
                 WHERE (p.codigo_barras = ? OR p.nome LIKE ?) AND p.ativo = TRUE";
        $stmt = $mysqli->prepare($query);
        $busca_like = "%$busca%";
        $stmt->bind_param("ss", $busca, $busca_like);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $produto = $result->fetch_assoc();
        } else {
            $mensagem = "Produto não encontrado.";
        }
    }
}

// Consulta rápida por código de barras via GET
if (isset($_GET['codigo'])) {
    $codigo = $_GET['codigo'];
    $query = "SELECT * FROM produtos WHERE codigo_barras = ? AND ativo = TRUE";
    $stmt = $mysqli->prepare($query);
    $stmt->bind_param("s", $codigo);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $produto = $result->fetch_assoc();
    }
}
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Consultar Produto - Sistema de Caixa</title>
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
            max-width: 800px;
            margin: 0 auto;
        }

        .header {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            text-align: center;
            margin-bottom: 30px;
        }

        .header h1 {
            color: #1a73e8;
            margin-bottom: 10px;
        }

        .search-box {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-control {
            width: 100%;
            padding: 15px;
            border: 2px solid #e1e5e9;
            border-radius: 10px;
            font-size: 16px;
            transition: border-color 0.3s ease;
        }

        .form-control:focus {
            outline: none;
            border-color: #1a73e8;
        }

        .btn {
            padding: 15px 30px;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .btn-primary {
            background: #1a73e8;
            color: white;
        }

        .btn-primary:hover {
            background: #0d62d9;
            transform: translateY(-2px);
        }

        .btn-block {
            width: 100%;
        }

        .product-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            overflow: hidden;
        }

        .product-header {
            background: linear-gradient(135deg, #1a73e8, #0d62d9);
            color: white;
            padding: 30px;
            text-align: center;
        }

        .product-body {
            padding: 30px;
        }

        .product-info {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 30px;
        }

        .info-item {
            padding: 15px;
            background: #f8f9fa;
            border-radius: 10px;
        }

        .info-label {
            font-size: 12px;
            color: #666;
            margin-bottom: 5px;
        }

        .info-value {
            font-size: 16px;
            font-weight: 500;
        }

        .stock-alert {
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            color: #856404;
            padding: 15px;
            border-radius: 10px;
            text-align: center;
            margin-bottom: 20px;
        }

        .stock-critical {
            background: #f8d7da;
            border: 1px solid #f5c6cb;
            color: #721c24;
        }

        .actions {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }

        .alert {
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
            text-align: center;
        }

        .alert-warning {
            background: #fff3cd;
            color: #856404;
            border: 1px solid #ffeaa7;
        }

        .barcode-scanner {
            text-align: center;
            margin-bottom: 20px;
        }

        .scanner-btn {
            background: #f8f9fa;
            border: 2px dashed #dee2e6;
            padding: 20px;
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .scanner-btn:hover {
            border-color: #1a73e8;
            background: #e8f0fe;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1><i class="fas fa-search"></i> Consultar Produto</h1>
            <p>Busque produtos por código de barras ou nome</p>
        </div>

        <div class="search-box">
            <form method="POST" action="">
                <div class="form-group">
                    <label for="busca" style="display: block; margin-bottom: 10px; font-weight: 500;">
                        Código de Barras ou Nome do Produto
                    </label>
                    <input type="text" id="busca" name="busca" class="form-control" 
                           placeholder="Digite o código de barras ou nome do produto..." 
                           value="<?php echo $_POST['busca'] ?? ''; ?>" required autofocus>
                </div>

                <button type="submit" class="btn btn-primary btn-block">
                    <i class="fas fa-search"></i> Consultar Produto
                </button>
            </form>

            <div class="barcode-scanner" style="margin-top: 20px;">
                <div class="scanner-btn" onclick="iniciarScanner()">
                    <i class="fas fa-camera" style="font-size: 48px; color: #666; margin-bottom: 10px;"></i>
                    <br>
                    <span>Ler Código de Barras</span>
                </div>
            </div>
        </div>

        <?php if ($mensagem): ?>
            <div class="alert alert-warning">
                <i class="fas fa-exclamation-triangle"></i> <?php echo $mensagem; ?>
            </div>
        <?php endif; ?>

        <?php if ($produto): ?>
            <div class="product-card">
                <div class="product-header">
                    <h2><?php echo htmlspecialchars($produto['nome']); ?></h2>
                    <p><?php echo $produto['categoria'] ?? 'Sem categoria'; ?></p>
                </div>

                <div class="product-body">
                    <?php if ($produto['quantidade_estoque'] < 5): ?>
                        <div class="stock-alert <?php echo $produto['quantidade_estoque'] < 2 ? 'stock-critical' : ''; ?>">
                            <i class="fas fa-exclamation-triangle"></i>
                            <strong>Estoque <?php echo $produto['quantidade_estoque'] < 2 ? 'Crítico' : 'Baixo'; ?></strong><br>
                            Restam apenas <?php echo $produto['quantidade_estoque']; ?> unidades em estoque
                        </div>
                    <?php endif; ?>

                    <div class="product-info">
                        <div class="info-item">
                            <div class="info-label">Código de Barras</div>
                            <div class="info-value"><?php echo $produto['codigo_barras'] ?: 'Não informado'; ?></div>
                        </div>

                        <div class="info-item">
                            <div class="info-label">Preço de Venda</div>
                            <div class="info-value" style="color: #34a853; font-size: 18px;">
                                MZN <?php echo number_format($produto['preco_venda'], 2, ',', '.'); ?>
                            </div>
                        </div>

                        <div class="info-item">
                            <div class="info-label">Estoque Atual</div>
                            <div class="info-value" style="color: <?php echo $produto['quantidade_estoque'] < 5 ? '#ea4335' : '#34a853'; ?>">
                                <?php echo $produto['quantidade_estoque']; ?> unidades
                            </div>
                        </div>

                        <div class="info-item">
                            <div class="info-label">Preço de Custo</div>
                            <div class="info-value">
                                MZN <?php echo number_format($produto['preco_custo'], 2, ',', '.'); ?>
                            </div>
                        </div>
                    </div>

                    <?php if ($produto['descricao']): ?>
                        <div class="info-item">
                            <div class="info-label">Descrição</div>
                            <div class="info-value"><?php echo htmlspecialchars($produto['descricao']); ?></div>
                        </div>
                    <?php endif; ?>

                    <div class="actions">
                        <a href="vendas_rapidas.php?codigo=<?php echo $produto['codigo_barras']; ?>" 
                           class="btn btn-primary" style="text-decoration: none; text-align: center;">
                            <i class="fas fa-cash-register"></i> Vender Produto
                        </a>
                        
                        <a href="dashboard.php" class="btn" 
                           style="background: #6c757d; color: white; text-decoration: none; text-align: center;">
                            <i class="fas fa-arrow-left"></i> Voltar
                        </a>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <script>
        function iniciarScanner() {
            alert('Funcionalidade de scanner será implementada. Por enquanto, digite o código manualmente.');
        }

        // Focar no campo de busca automaticamente
        document.getElementById('busca')?.focus();

        // Atalho Ctrl+F para focar na busca
        document.addEventListener('keydown', function(e) {
            if (e.ctrlKey && e.key === 'f') {
                e.preventDefault();
                document.getElementById('busca').focus();
            }
        });
    </script>
</body>
</html>