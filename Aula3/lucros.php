<?php
session_start();
require 'db.php';

// Verificar se o usuário está logado
/*
if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit();
}
// Verificar se o usuário é gerente

if ($_SESSION['nivel_acesso'] !== 'gerente' && $_SESSION['nivel_acesso'] !== 'admin') {
    header("Location: acesso_negado.php");
    exit();
}

// Verificar se o usuário tem permissão para acessar esta página
require 'auth.php';
requireNivelAcesso('gerente') ;
requireNivelAcesso('admin');
*/

// Verificar se usuário_id está definido na sessão ou definir um padrão
$usuario_id = $_SESSION['usuario_id'] ?? 0; // Usar 0 como fallback
// Processar filtro de datas
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['filtrar'])) {
    $dataInicio = $_POST['data_inicio'];
    $dataFim = $_POST['data_fim'];
} else {
    // Definir período padrão (este mês)
    $dataInicio = date('Y-m-01');
    $dataFim = date('Y-m-t');
}   
// Consultar vendas no período
$queryVendas = "SELECT SUM(total) as total_vendas FROM vendas 
                WHERE status = 'concluida' 
                AND data_venda BETWEEN ? AND ?";
$stmt = $mysqli->prepare($queryVendas);
$stmt->bind_param("ss", $dataInicio, $dataFim);
$stmt->execute();
$resultVendas = $stmt->get_result();
$totalVendas = $resultVendas->fetch_assoc()['total_vendas'] ?? 0;
// Consultar custo dos produtos vendidos

// Definir período padrão (este mês)
$dataInicio = date('Y-m-01');
$dataFim = date('Y-m-t');

// Processar filtro de datas
if (isset($_POST['filtrar'])) {
    $dataInicio = $_POST['data_inicio'];
    $dataFim = $_POST['data_fim'];
}

// Calcular vendas no período
$queryVendas = "SELECT SUM(total) as total_vendas FROM vendas 
                WHERE status = 'concluida' 
                AND data_venda BETWEEN ? AND ?";
$stmt = $mysqli->prepare($queryVendas);
$stmt->bind_param("ss", $dataInicio, $dataFim);
$stmt->execute();
$resultVendas = $stmt->get_result();
$totalVendas = $resultVendas->fetch_assoc()['total_vendas'] ?? 0;

// Calcular custo dos produtos vendidos
$queryCusto = "SELECT SUM(p.preco_compra * iv.quantidade) as custo_total
               FROM itens_venda iv
               JOIN produtos p ON iv.produto_id = p.id
               JOIN vendas v ON iv.venda_id = v.id
               WHERE v.status = 'concluida'
               AND v.data_venda BETWEEN ? AND ?";
$stmt = $mysqli->prepare($queryCusto);
$stmt->bind_param("ss", $dataInicio, $dataFim);
$stmt->execute();
$resultCusto = $stmt->get_result();
$custoProdutos = $resultCusto->fetch_assoc()['custo_total'] ?? 0;

// Calcular lucro bruto
$lucroBruto = $totalVendas - $custoProdutos;

// Processar despesas adicionais
$despesasAdicionais = 0;
$aluguel = 0;
$funcionarios = 0;
$horasExtras = 0;

if (isset($_POST['calcular'])) {
    // Aluguel
    if (isset($_POST['aluguel_valor']) && $_POST['aluguel_valor'] > 0) {
        $aluguelValor = (float)$_POST['aluguel_valor'];
        $aluguelPeriodo = $_POST['aluguel_periodo'];
        
        switch ($aluguelPeriodo) {
            case 'diario':
                $aluguel = $aluguelValor * 30; // Aproximação mensal
                break;
            case 'semanal':
                $aluguel = $aluguelValor * 4; // Aproximação mensal
                break;
            case 'quinzenal':
                $aluguel = $aluguelValor * 2;
                break;
            case 'mensal':
                $aluguel = $aluguelValor;
                break;
            case 'trimestral':
                $aluguel = $aluguelValor / 3;
                break;
            case 'semestral':
                $aluguel = $aluguelValor / 6;
                break;
            case 'anual':
                $aluguel = $aluguelValor / 12;
                break;
        }
        
        $despesasAdicionais += $aluguel;
    }
    
    // Funcionários
    if (isset($_POST['funcionarios'])) {
        foreach ($_POST['funcionarios'] as $funcionario) {
            if (!empty($funcionario['cargo']) && isset($funcionario['salario'])) {
                $salario = (float)$funcionario['salario'];
                $funcionarios += $salario;
                $despesasAdicionais += $salario;
            }
        }
    }
    
    // Horas extras
    if (isset($_POST['horas_extras_valor']) && $_POST['horas_extras_valor'] > 0) {
        $horasExtras = (float)$_POST['horas_extras_valor'];
        $despesasAdicionais += $horasExtras;
    }
}

// Calcular lucro líquido
$lucroLiquido = $lucroBruto - $despesasAdicionais;

// Obter produtos mais vendidos
$queryProdutosVendidos = "SELECT p.id, p.nome, SUM(iv.quantidade) as quantidade_vendida, 
                         SUM(iv.subtotal) as total_vendido, 
                         SUM(iv.subtotal) - SUM(p.preco_compra * iv.quantidade) as lucro
                         FROM itens_venda iv
                         JOIN produtos p ON iv.produto_id = p.id
                         JOIN vendas v ON iv.venda_id = v.id
                         WHERE v.status = 'concluida'
                         AND v.data_venda BETWEEN ? AND ?
                         GROUP BY p.id
                         ORDER BY quantidade_vendida DESC
                         LIMIT 5";
$stmt = $mysqli->prepare($queryProdutosVendidos);
$stmt->bind_param("ss", $dataInicio, $dataFim);
$stmt->execute();
$produtosMaisVendidos = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Obter produtos com mais lucro
$queryProdutosLucrativos = "SELECT p.id, p.nome, 
                           SUM(iv.subtotal) - SUM(p.preco_compra * iv.quantidade) as lucro
                           FROM itens_venda iv
                           JOIN produtos p ON iv.produto_id = p.id
                           JOIN vendas v ON iv.venda_id = v.id
                           WHERE v.status = 'concluida'
                           AND v.data_venda BETWEEN ? AND ?
                           GROUP BY p.id
                           ORDER BY lucro DESC
                           LIMIT 5";
$stmt = $mysqli->prepare($queryProdutosLucrativos);
$stmt->bind_param("ss", $dataInicio, $dataFim);
$stmt->execute();
$produtosMaisLucrativos = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Obter produtos menos vendidos
$queryProdutosMenosVendidos = "SELECT p.id, p.nome, SUM(iv.quantidade) as quantidade_vendida
                              FROM itens_venda iv
                              JOIN produtos p ON iv.produto_id = p.id
                              JOIN vendas v ON iv.venda_id = v.id
                              WHERE v.status = 'concluida'
                              AND v.data_venda BETWEEN ? AND ?
                              GROUP BY p.id
                              ORDER BY quantidade_vendida ASC
                              LIMIT 5";
$stmt = $mysqli->prepare($queryProdutosMenosVendidos);
$stmt->bind_param("ss", $dataInicio, $dataFim);
$stmt->execute();
$produtosMenosVendidos = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Calcular ativos (estoque atual)
$queryAtivos = "SELECT SUM(preco_compra * quantidade_estoque) as valor_ativos 
               FROM produtos 
               WHERE ativo = 1";
$resultAtivos = $mysqli->query($queryAtivos);
$valorAtivos = $resultAtivos->fetch_assoc()['valor_ativos'] ?? 0;

// Processar perdas (produtos estragados/defeituosos)
$perdas = 0;
$perdasDetalhes = [];

if (isset($_POST['adicionar_perda'])) {
    $produtoId = $_POST['produto_id'];
    $quantidade = (float)$_POST['quantidade'];
    $motivo = $_POST['motivo'];
    $observacao = $_POST['observacao'];
    
    // Obter preço de compra do produto
    $queryProduto = "SELECT preco_compra FROM produtos WHERE id = ?";
    $stmt = $mysqli->prepare($queryProduto);
    $stmt->bind_param("i", $produtoId);
    $stmt->execute();
    $resultProduto = $stmt->get_result();
    $precoCompra = $resultProduto->fetch_assoc()['preco_compra'];
    
    $valorPerda = $precoCompra * $quantidade;
    $perdas += $valorPerda;
    
    // Registrar a perda (em um sistema real, você gravaria no banco de dados)
    $perdasDetalhes[] = [
        'produto_id' => $produtoId,
        'quantidade' => $quantidade,
        'motivo' => $motivo,
        'observacao' => $observacao,
        'valor' => $valorPerda
    ];
    
    // Atualizar estoque (em um sistema real)
    // $queryUpdate = "UPDATE produtos SET quantidade_estoque = quantidade_estoque - ? WHERE id = ?";
    // $stmt = $mysqli->prepare($queryUpdate);
    // $stmt->bind_param("di", $quantidade, $produtoId);
    // $stmt->execute();
}

// Ajustar lucro líquido considerando perdas
$lucroLiquidoAjustado = $lucroLiquido - $perdas;

// Obter lista de produtos para o dropdown de perdas
$queryProdutos = "SELECT id, nome FROM produtos WHERE ativo = 1 ORDER BY nome";
$resultProdutos = $mysqli->query($queryProdutos);
$produtos = $resultProdutos->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cálculo de Investimentos e Lucros</title>
     <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="css/lucros.css">
    <link rel="stylesheet" href="css/indexbb.css">
    <link rel="stylesheet" href="css/mobile.css">
  
</head>
<body>

<?php include 'includes/header_gerente1.php'; ?>

    <main class="main-content">

    <div class="container-fluid py-4">
        <h1 class="text-center mb-4">Cálculo de Investimentos e Lucros</h1>
        
        <!-- Filtro de datas -->
        <div class="card mb-4">
            <div class="card-header">
                <i class="bi bi-calendar"></i> Filtrar Período
            </div>
            <div class="card-body">
                <form method="POST" class="row g-3">
                    <div class="col-md-5">
                        <label for="data_inicio" class="form-label">Data Início</label>
                        <input type="date" class="form-control" id="data_inicio" name="data_inicio" value="<?= $dataInicio ?>" required>
                    </div>
                    <div class="col-md-5">
                        <label for="data_fim" class="form-label">Data Fim</label>
                        <input type="date" class="form-control" id="data_fim" name="data_fim" value="<?= $dataFim ?>" required>
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <button type="submit" name="filtrar" class="btn btn-primary w-100">
                            <i class="bi bi-funnel"></i> Filtrar
                        </button>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Resumo Financeiro -->
        <div class="row">
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header bg-success text-white">
                        <i class="bi bi-currency-dollar"></i> Vendas Brutas
                    </div>
                    <div class="card-body">
                        <h3 class="card-title text-center"><?= number_format($totalVendas, 2, ',', '.') ?> MT</h3>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header bg-info text-white">
                        <i class="bi bi-graph-up"></i> Lucro Bruto
                    </div>
                    <div class="card-body">
                        <h3 class="card-title text-center <?= $lucroBruto >= 0 ? 'positive' : 'negative' ?>">
                            <?= number_format($lucroBruto, 2, ',', '.') ?> MT
                        </h3>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <i class="bi bi-cash-stack"></i> Lucro Líquido
                    </div>
                    <div class="card-body">
                        <h3 class="card-title text-center <?= $lucroLiquidoAjustado >= 0 ? 'positive' : 'negative' ?>">
                            <?= number_format($lucroLiquidoAjustado, 2, ',', '.') ?> MT
                        </h3>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Formulário de Despesas -->
        <div class="card mt-4">
            <div class="card-header">
                <i class="bi bi-calculator"></i> Adicionar Despesas
            </div>
            <div class="card-body">
                <form method="POST">
                    <!-- Aluguel -->
                    <div class="form-section">
                        <h5><i class="bi bi-shop"></i> Aluguel do Espaço</h5>
                        <div class="row g-3">
                            <div class="col-md-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="aluguel_check" name="aluguel_check" <?= isset($_POST['aluguel_valor']) ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="aluguel_check">Incluir aluguel</label>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <label for="aluguel_valor" class="form-label">Valor</label>
                                <input type="number" step="0.01" class="form-control" id="aluguel_valor" name="aluguel_valor" value="<?= isset($_POST['aluguel_valor']) ? $_POST['aluguel_valor'] : '' ?>">
                            </div>
                            <div class="col-md-5">
                                <label for="aluguel_periodo" class="form-label">Período</label>
                                <select class="form-select" id="aluguel_periodo" name="aluguel_periodo">
                                    <option value="diario" <?= (isset($_POST['aluguel_periodo']) && $_POST['aluguel_periodo'] == 'diario') ? 'selected' : '' ?>>Diário</option>
                                    <option value="semanal" <?= (isset($_POST['aluguel_periodo']) && $_POST['aluguel_periodo'] == 'semanal') ? 'selected' : '' ?>>Semanal</option>
                                    <option value="quinzenal" <?= (isset($_POST['aluguel_periodo']) && $_POST['aluguel_periodo'] == 'quinzenal') ? 'selected' : '' ?>>Quinzenal</option>
                                    <option value="mensal" <?= (isset($_POST['aluguel_periodo']) && $_POST['aluguel_periodo'] == 'mensal') ? 'selected' : '' ?>>Mensal</option>
                                    <option value="trimestral" <?= (isset($_POST['aluguel_periodo']) && $_POST['aluguel_periodo'] == 'trimestral') ? 'selected' : '' ?>>Trimestral</option>
                                    <option value="semestral" <?= (isset($_POST['aluguel_periodo']) && $_POST['aluguel_periodo'] == 'semestral') ? 'selected' : '' ?>>Semestral</option>
                                    <option value="anual" <?= (isset($_POST['aluguel_periodo']) && $_POST['aluguel_periodo'] == 'anual') ? 'selected' : '' ?>>Anual</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Funcionários -->
                    <div class="form-section">
                        <h5><i class="bi bi-people"></i> Pagamento de Funcionários</h5>
                        <div id="funcionarios-container">
                            <?php if (isset($_POST['funcionarios'])): ?>
                                <?php foreach ($_POST['funcionarios'] as $index => $funcionario): ?>
                                    <div class="funcionario-item">
                                        <div class="row g-3">
                                            <div class="col-md-5">
                                                <label class="form-label">Cargo</label>
                                                <select class="form-select" name="funcionarios[<?= $index ?>][cargo]">
                                                    <option value="">Selecione...</option>
                                                    <option value="simples" <?= ($funcionario['cargo'] ?? '') == 'simples' ? 'selected' : '' ?>>Funcionário Simples</option>
                                                    <option value="gerente" <?= ($funcionario['cargo'] ?? '') == 'gerente' ? 'selected' : '' ?>>Gerente</option>
                                                    <option value="limpeza" <?= ($funcionario['cargo'] ?? '') == 'limpeza' ? 'selected' : '' ?>>Limpeza</option>
                                                    <option value="outro" <?= ($funcionario['cargo'] ?? '') == 'outro' ? 'selected' : '' ?>>Outro</option>
                                                </select>
                                            </div>
                                            <div class="col-md-5">
                                                <label class="form-label">Salário (MT)</label>
                                                <input type="number" step="0.01" class="form-control" name="funcionarios[<?= $index ?>][salario]" value="<?= $funcionario['salario'] ?? '' ?>">
                                            </div>
                                            <div class="col-md-2 d-flex align-items-end">
                                                <button type="button" class="btn btn-danger btn-sm remove-funcionario">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </div>
                                        </div>
                                        <?php if (($funcionario['cargo'] ?? '') == 'outro'): ?>
                                            <div class="row mt-2">
                                                <div class="col-md-12">
                                                    <label class="form-label">Especificar Cargo</label>
                                                    <input type="text" class="form-control" name="funcionarios[<?= $index ?>][outro_cargo]" value="<?= $funcionario['outro_cargo'] ?? '' ?>">
                                                </div>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="funcionario-item">
                                    <div class="row g-3">
                                        <div class="col-md-5">
                                            <label class="form-label">Cargo</label>
                                            <select class="form-select" name="funcionarios[0][cargo]">
                                                <option value="">Selecione...</option>
                                                <option value="simples">Funcionário Simples</option>
                                                <option value="gerente">Gerente</option>
                                                <option value="limpeza">Limpeza</option>
                                                <option value="outro">Outro</option>
                                            </select>
                                        </div>
                                        <div class="col-md-5">
                                            <label class="form-label">Salário (MT)</label>
                                            <input type="number" step="0.01" class="form-control" name="funcionarios[0][salario]">
                                        </div>
                                        <div class="col-md-2 d-flex align-items-end">
                                            <button type="button" class="btn btn-danger btn-sm remove-funcionario">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                        <button type="button" id="add-funcionario" class="btn btn-secondary btn-sm add-funcionario">
                            <i class="bi bi-plus-circle"></i> Adicionar Funcionário
                        </button>
                    </div>
                    
                    <!-- Horas Extras -->
                    <div class="form-section">
                        <h5><i class="bi bi-clock"></i> Horas Extras</h5>
                        <div class="row g-3">
                            <div class="col-md-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="horas_extras_check" name="horas_extras_check" <?= isset($_POST['horas_extras_valor']) ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="horas_extras_check">Incluir horas extras</label>
                                </div>
                            </div>
                            <div class="col-md-9">
                                <label for="horas_extras_valor" class="form-label">Valor Total (MT)</label>
                                <input type="number" step="0.01" class="form-control" id="horas_extras_valor" name="horas_extras_valor" value="<?= isset($_POST['horas_extras_valor']) ? $_POST['horas_extras_valor'] : '' ?>">
                            </div>
                        </div>
                    </div>
                    
                    <!-- Perdas -->
                    <div class="form-section">
                        <h5><i class="bi bi-exclamation-triangle"></i> Perdas (Produtos Estragados/Defeituosos)</h5>
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label for="produto_id" class="form-label">Produto</label>
                                <select class="form-select" id="produto_id" name="produto_id">
                                    <option value="">Selecione um produto...</option>
                                    <?php foreach ($produtos as $produto): ?>
                                        <option value="<?= $produto['id'] ?>"><?= htmlspecialchars($produto['nome']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label for="quantidade" class="form-label">Quantidade</label>
                                <input type="number" step="0.01" class="form-control" id="quantidade" name="quantidade">
                            </div>
                            <div class="col-md-3">
                                <label for="motivo" class="form-label">Motivo</label>
                                <select class="form-select" id="motivo" name="motivo">
                                    <option value="validade">Validade</option>
                                    <option value="defeito_fabrico">Defeito de Fabricação</option>
                                    <option value="defeito_interno">Defeito Causado Internamente</option>
                                    <option value="acidente">Acidentado</option>
                                    <option value="roubo">Roubo</option>
                                    <option value="sabotagem">Sabotagem</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label for="observacao" class="form-label">Observação</label>
                                <input type="text" class="form-control" id="observacao" name="observacao">
                            </div>
                        </div>
                        <div class="mt-3">
                            <button type="submit" name="adicionar_perda" class="btn btn-warning">
                                <i class="bi bi-plus-circle"></i> Adicionar Perda
                            </button>
                        </div>
                    </div>
                    
                    <!-- Botão Calcular -->
                    <div class="text-center mt-4">
                        <button type="submit" name="calcular" class="btn btn-primary btn-lg">
                            <i class="bi bi-calculator"></i> Calcular Lucros
                        </button>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Detalhes das Despesas -->
        <div class="card mt-4">
            <div class="card-header">
                <i class="bi bi-receipt"></i> Detalhes das Despesas
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-4">
                        <h5>Aluguel</h5>
                        <p><?= number_format($aluguel, 2, ',', '.') ?> MT</p>
                    </div>
                    <div class="col-md-4">
                        <h5>Funcionários</h5>
                        <p><?= number_format($funcionarios, 2, ',', '.') ?> MT</p>
                    </div>
                    <div class="col-md-4">
                        <h5>Horas Extras</h5>
                        <p><?= number_format($horasExtras, 2, ',', '.') ?> MT</p>
                    </div>
                </div>
                <div class="row mt-3">
                    <div class="col-md-12">
                        <h5>Perdas</h5>
                        <?php if (!empty($perdasDetalhes)): ?>
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Produto</th>
                                        <th>Quantidade</th>
                                        <th>Motivo</th>
                                        <th>Observação</th>
                                        <th>Valor</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($perdasDetalhes as $perda): ?>
                                        <tr>
                                            <td>
                                                <?php 
                                                    $produtoNome = '';
                                                    foreach ($produtos as $produto) {
                                                        if ($produto['id'] == $perda['produto_id']) {
                                                            $produtoNome = $produto['nome'];
                                                            break;
                                                        }
                                                    }
                                                    echo htmlspecialchars($produtoNome);
                                                ?>
                                            </td>
                                            <td><?= $perda['quantidade'] ?></td>
                                            <td><?= htmlspecialchars($perda['motivo']) ?></td>
                                            <td><?= htmlspecialchars($perda['observacao']) ?></td>
                                            <td><?= number_format($perda['valor'], 2, ',', '.') ?> MT</td>
                                        </tr>
                                    <?php endforeach; ?>
                                    <tr class="table-warning">
                                        <td colspan="4" class="text-end"><strong>Total Perdas:</strong></td>
                                        <td><strong><?= number_format($perdas, 2, ',', '.') ?> MT</strong></td>
                                    </tr>
                                </tbody>
                            </table>
                        <?php else: ?>
                            <p>Nenhuma perda registrada.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Produtos mais vendidos -->
        <div class="row mt-4">
            <div class="col-md-4">
                <div class="card h-100">
                    <div class="card-header bg-primary text-white">
                        <i class="bi bi-trophy"></i> Produtos Mais Vendidos
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Produto</th>
                                        <th>Quantidade</th>
                                        <th>Total Vendido</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($produtosMaisVendidos as $produto): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($produto['nome']) ?></td>
                                            <td><?= number_format($produto['quantidade_vendida'], 2, ',', '.') ?></td>
                                            <td><?= number_format($produto['total_vendido'], 2, ',', '.') ?> MT</td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="card h-100">
                    <div class="card-header bg-success text-white">
                        <i class="bi bi-currency-dollar"></i> Produtos Mais Lucrativos
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Produto</th>
                                        <th>Lucro</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($produtosMaisLucrativos as $produto): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($produto['nome']) ?></td>
                                            <td class="<?= $produto['lucro'] >= 0 ? 'positive' : 'negative' ?>">
                                                <?= number_format($produto['lucro'], 2, ',', '.') ?> MT
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="card h-100">
                    <div class="card-header bg-warning text-dark">
                        <i class="bi bi-exclamation-triangle"></i> Produtos Menos Vendidos
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Produto</th>
                                        <th>Quantidade</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($produtosMenosVendidos as $produto): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($produto['nome']) ?></td>
                                            <td><?= number_format($produto['quantidade_vendida'], 2, ',', '.') ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Ativos (estoque) -->
        <div class="card mt-4">
            <div class="card-header bg-info text-white">
                <i class="bi bi-box-seam"></i> Valor dos Ativos (Estoque Atual)
            </div>
            <div class="card-body">
                <h3 class="text-center"><?= number_format($valorAtivos, 2, ',', '.') ?> MT</h3>
            </div>
        </div>
    </div>

    </main>

    <?php include 'includes/footer1.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Adicionar funcionário
        document.getElementById('add-funcionario').addEventListener('click', function() {
            const container = document.getElementById('funcionarios-container');
            const index = container.children.length;
            
            const div = document.createElement('div');
            div.className = 'funcionario-item';
            div.innerHTML = `
                <div class="row g-3">
                    <div class="col-md-5">
                        <label class="form-label">Cargo</label>
                        <select class="form-select" name="funcionarios[${index}][cargo]">
                            <option value="">Selecione...</option>
                            <option value="simples">Funcionário Simples</option>
                            <option value="gerente">Gerente</option>
                            <option value="limpeza">Limpeza</option>
                            <option value="outro">Outro</option>
                        </select>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label">Salário (MT)</label>
                        <input type="number" step="0.01" class="form-control" name="funcionarios[${index}][salario]">
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <button type="button" class="btn btn-danger btn-sm remove-funcionario">
                            <i class="bi bi-trash"></i>
                        </button>
                    </div>
                </div>

                
            `;
            
            container.appendChild(div);
            
            // Adicionar evento para mostrar campo "Outro cargo" quando selecionado
            const select = div.querySelector('select');
            select.addEventListener('change', function() {
                if (this.value === 'outro') {
                    const outroDiv = document.createElement('div');
                    outroDiv.className = 'row mt-2';
                    outroDiv.innerHTML = `
                        <div class="col-md-12">
                            <label class="form-label">Especificar Cargo</label>
                            <input type="text" class="form-control" name="funcionarios[${index}][outro_cargo]">
                        </div>
                    `;
                    
                    // Verificar se já existe um campo "outro cargo" antes de adicionar
                    if (!div.querySelector('.row.mt-2')) {
                        div.appendChild(outroDiv);
                    }
                } else {
                    // Remover campo "outro cargo" se existir
                    const outroDiv = div.querySelector('.row.mt-2');
                    if (outroDiv) {
                        div.removeChild(outroDiv);
                    }
                }
            });
        });
        
        // Remover funcionário
        document.addEventListener('click', function(e) {
            if (e.target.classList.contains('remove-funcionario')) {
                const item = e.target.closest('.funcionario-item');
                if (document.querySelectorAll('.funcionario-item').length > 1) {
                    item.remove();
                    
                    // Reindexar os funcionários
                    const container = document.getElementById('funcionarios-container');
                    const items = container.querySelectorAll('.funcionario-item');
                    items.forEach((item, index) => {
                        // Atualizar os nomes dos campos
                        const select = item.querySelector('select');
                        select.name = `funcionarios[${index}][cargo]`;
                        
                        const inputSalario = item.querySelector('input[type="number"]');
                        if (inputSalario) inputSalario.name = `funcionarios[${index}][salario]`;
                        
                        const inputOutro = item.querySelector('input[type="text"]');
                        if (inputOutro) inputOutro.name = `funcionarios[${index}][outro_cargo]`;
                    });
                } else {
                    alert('Você deve ter pelo menos um funcionário.');
                }
            }
        });
        
        // Mostrar/ocultar campos de aluguel
        document.getElementById('aluguel_check').addEventListener('change', function() {
            const aluguelFields = document.querySelectorAll('#aluguel_valor, #aluguel_periodo');
            aluguelFields.forEach(field => {
                field.disabled = !this.checked;
            });
        });
        
        // Mostrar/ocultar campo de horas extras
        document.getElementById('horas_extras_check').addEventListener('change', function() {
            document.getElementById('horas_extras_valor').disabled = !this.checked;
        });
        
        // Inicializar campos desabilitados
        document.addEventListener('DOMContentLoaded', function() {
            document.getElementById('aluguel_valor').disabled = !document.getElementById('aluguel_check').checked;
            document.getElementById('aluguel_periodo').disabled = !document.getElementById('aluguel_check').checked;
            document.getElementById('horas_extras_valor').disabled = !document.getElementById('horas_extras_check').checked;
        });
    </script>
    <script src="js/interactive.js"></script>
</body>
</html>