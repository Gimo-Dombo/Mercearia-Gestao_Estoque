<?php
require 'db.php';
//require 'auth.php';
//requireAnyNivelAcesso(['admin', 'gerente', 'funcionario']);

// Verificar se o ID do produto foi fornecido
if (!isset($_GET['id'])) {
    $_SESSION['erro'] = "Produto não especificado";
    header("Location: gerenciar_produtos1.php");
    exit();
}

$produto_id = (int)$_GET['id'];

// Obter informações do produto
$stmt = $mysqli->prepare("SELECT p.id, p.nome, p.quantidade_estoque, p.estoque_minimo, p.tipo_quantidade, 
                                 c.nome as categoria, p.preco_custo, p.preco_venda
                          FROM produtos p
                          LEFT JOIN categorias c ON p.categoria_id = c.id
                          WHERE p.id = ?");
$stmt->bind_param("i", $produto_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $_SESSION['erro'] = "Produto não encontrado";
    header("Location: gerenciar_produtos1.php");
    exit();
}

$produto = $result->fetch_assoc();

// Processar o formulário de reabastecimento
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $mysqli->begin_transaction();
        
        $quantidade = (float)$_POST['quantidade'];
        $preco_custo = isset($_POST['preco_custo']) ? (float)$_POST['preco_custo'] : $produto['preco_custo'];
        $observacoes = $mysqli->real_escape_string($_POST['observacoes'] ?? '');
        
        // Validar quantidade
        if ($quantidade <= 0) {
            throw new Exception("Quantidade deve ser maior que zero");
        }
        
        // Atualizar estoque do produto
        $stmt = $mysqli->prepare("UPDATE produtos SET 
                                 quantidade_estoque = quantidade_estoque + ?, 
                                 preco_custo = ?
                                 WHERE id = ?");
        $stmt->bind_param("ddi", $quantidade, $preco_custo, $produto_id);
        
        if (!$stmt->execute()) {
            throw new Exception("Erro ao atualizar estoque: " . $stmt->error);
        }
        
        // Registrar o reabastecimento no histórico
        $stmt = $mysqli->prepare("INSERT INTO historico_estoque 
                                 (produto_id, usuario_id, quantidade, preco_custo, tipo_movimento, observacoes) 
                                 VALUES (?, ?, ?, ?, 'entrada', ?)");
        $stmt->bind_param("iidds", $produto_id, $_SESSION['usuario_id'], $quantidade, $preco_custo, $observacoes);
        
        if (!$stmt->execute()) {
            throw new Exception("Erro ao registrar histórico: " . $stmt->error);
        }
        
        $mysqli->commit();
        
        // Registrar log
        registrarLog([
            'acao' => 'Reabastecimento de estoque',
            'descricao' => "Reabastecido {$quantidade} {$produto['tipo_quantidade']} do produto {$produto['nome']}",
            'tipo' => 'info',
            'tabela_afetada' => 'produtos',
            'registro_id' => $produto_id
        ]);
        
        $_SESSION['sucesso'] = "Estoque reabastecido com sucesso!";
        header("Location: gerenciar_produtos1.php");
        exit();
        
    } catch (Exception $e) {
        $mysqli->rollback();
        $_SESSION['erro'] = $e->getMessage();
        header("Location: reabastecer.php?id=$produto_id");
        exit();
    }
}

// Obter histórico de reabastecimentos
$historico = $mysqli->query("
    SELECT h.*, u.nome as usuario_nome 
    FROM historico_estoque h
    JOIN usuarios u ON h.usuario_id = u.id
    WHERE h.produto_id = $produto_id AND h.tipo_movimento = 'entrada'
    ORDER BY h.data_movimento DESC
    LIMIT 10
")->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reabastecer Produto - Sistema de Estoque</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/index.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        .produto-info {
            background-color: #f8f9fa;
            border-radius: 8px;
            padding: 1.5rem;
            margin-bottom: 2rem;
        }
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 1rem;
        }
        .info-item {
            background-color: white;
            padding: 1rem;
            border-radius: 6px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
        }
        .info-label {
            font-size: 0.9rem;
            color: #6c757d;
            margin-bottom: 0.25rem;
        }
        .info-value {
            font-size: 1.1rem;
            font-weight: 500;
        }
        .stock-low {
            color: #dc3545;
            font-weight: bold;
        }
        .stock-ok {
            color: #28a745;
        }
        .form-reabastecer {
            background-color: white;
            border-radius: 8px;
            padding: 1.5rem;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        .historico-title {
            margin-top: 2rem;
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 1px solid #dee2e6;
        }
        .historico-table {
            width: 100%;
            border-collapse: collapse;
        }
        .historico-table th, .historico-table td {
            padding: 0.75rem;
            border: 1px solid #dee2e6;
            text-align: left;
        }
        .historico-table th {
            background-color: #f8f9fa;
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container">
        <div class="page-header">
            <h1><i class="fas fa-boxes"></i> Reabastecer Produto</h1>
            <a href="gerenciar_produtos.php" class="btn btn-outline">
                <i class="fas fa-arrow-left"></i> Voltar
            </a>
        </div>
        
        <?php if (isset($_SESSION['erro'])): ?>
            <div class="alert alert-danger"><?= $_SESSION['erro'] ?></div>
            <?php unset($_SESSION['erro']); ?>
        <?php endif; ?>
        
        <div class="produto-info">
            <h2><?= htmlspecialchars($produto['nome']) ?></h2>
            <p class="text-muted"><?= htmlspecialchars($produto['categoria'] ?? 'Sem categoria') ?></p>
            
            <div class="info-grid">
                <div class="info-item">
                    <div class="info-label">Estoque Atual</div>
                    <div class="info-value <?= $produto['quantidade_estoque'] < $produto['estoque_minimo'] ? 'stock-low' : 'stock-ok' ?>">
                        <?= $produto['quantidade_estoque'] ?> <?= $produto['tipo_quantidade'] ?>
                    </div>
                </div>
                
                <div class="info-item">
                    <div class="info-label">Estoque Mínimo</div>
                    <div class="info-value"><?= $produto['estoque_minimo'] ?> <?= $produto['tipo_quantidade'] ?></div>
                </div>
                
                <div class="info-item">
                    <div class="info-label">Preço de Custo</div>
                    <div class="info-value"><?= number_format($produto['preco_custo'], 2, ',', '.') ?> MZN</div>
                </div>
                
                <div class="info-item">
                    <div class="info-label">Preço de Venda</div>
                    <div class="info-value"><?= number_format($produto['preco_venda'], 2, ',', '.') ?> MZN</div>
                </div>
            </div>
        </div>
        
        <div class="form-reabastecer">
            <h3><i class="fas fa-cart-plus"></i> Registrar Reabastecimento</h3>
            
            <form method="POST">
                <div class="form-group">
                    <label for="quantidade">Quantidade a Adicionar</label>
                    <input type="number" id="quantidade" name="quantidade" step="0.01" min="0.01" required 
                           class="form-control" placeholder="Quantidade em <?= $produto['tipo_quantidade'] ?>">
                </div>
                
                <div class="form-group">
                    <label for="preco_custo">Novo Preço de Custo (opcional)</label>
                    <input type="number" id="preco_custo" name="preco_custo" step="0.01" min="0" 
                           class="form-control" placeholder="<?= number_format($produto['preco_custo'], 2, ',', '.') ?>" 
                           value="<?= number_format($produto['preco_custo'], 2, ',', '.') ?>">
                </div>
                
                <div class="form-group">
                    <label for="observacoes">Observações</label>
                    <textarea id="observacoes" name="observacoes" class="form-control" rows="3"></textarea>
                </div>
                
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Confirmar Reabastecimento
                </button>
            </form>
        </div>
        
        <?php if (!empty($historico)): ?>
            <div class="historico-title">
                <h3><i class="fas fa-history"></i> Últimos Reabastecimentos</h3>
            </div>
            
            <div class="table-responsive">
                <table class="historico-table">
                    <thead>
                        <tr>
                            <th>Data</th>
                            <th>Quantidade</th>
                            <th>Preço Custo</th>
                            <th>Responsável</th>
                            <th>Observações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($historico as $movimento): ?>
                        <tr>
                            <td><?= date('d/m/Y H:i', strtotime($movimento['data_movimento'])) ?></td>
                            <td><?= $movimento['quantidade'] ?> <?= $produto['tipo_quantidade'] ?></td>
                            <td><?= number_format($movimento['preco_custo'], 2, ',', '.') ?> MZN</td>
                            <td><?= htmlspecialchars($movimento['usuario_nome']) ?></td>
                            <td><?= htmlspecialchars($movimento['observacoes']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
    
    <?php include 'includes/footer.php'; ?>
    
    <script>
        // Formatação automática do preço
        document.getElementById('preco_custo').addEventListener('blur', function(e) {
            let value = e.target.value.replace('.', '').replace(',', '.');
            value = parseFloat(value).toFixed(2);
            e.target.value = value.replace('.', ',');
        });
        
        // Validação do formulário
        document.querySelector('form').addEventListener('submit', function(e) {
            const quantidade = parseFloat(document.getElementById('quantidade').value);
            if (isNaN(quantidade) || quantidade <= 0) {
                e.preventDefault();
                alert('Por favor, insira uma quantidade válida');
                return false;
            }
            
            const precoCusto = document.getElementById('preco_custo').value;
            if (precoCusto && parseFloat(precoCusto.replace(',', '.')) <= 0) {
                e.preventDefault();
                alert('O preço de custo deve ser maior que zero');
                return false;
            }
            
            return true;
        });
    </script>
</body>
</html>