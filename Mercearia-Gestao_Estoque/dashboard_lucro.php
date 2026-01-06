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
$usuario_id = $_SESSION['usuario_id'] ?? 0;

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
$energia = 0;
$agua = 0;
$materiais = 0;

// Buscar funcionários cadastrados no sistema
$queryFuncionarios = "SELECT id, nome, cargo, salario_base, ativo FROM funcionarios WHERE ativo = 1";
$resultFuncionarios = $mysqli->query($queryFuncionarios);
$funcionariosCadastrados = $resultFuncionarios->fetch_all(MYSQLI_ASSOC);

// Buscar despesas de energia e água
$queryServicos = "SELECT tipo, valor, periodo, data_registro FROM despesas_servicos 
                  WHERE data_registro BETWEEN ? AND ? 
                  ORDER BY data_registro DESC";
$stmt = $mysqli->prepare($queryServicos);
$stmt->bind_param("ss", $dataInicio, $dataFim);
$stmt->execute();
$despesasServicos = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Buscar materiais de uso geral
$queryMateriais = "SELECT nome, quantidade, valor_unitario, periodo_uso, quantidade_diaria, 
                   data_registro FROM materiais_uso 
                   WHERE data_registro BETWEEN ? AND ? 
                   ORDER BY data_registro DESC";
$stmt = $mysqli->prepare($queryMateriais);
$stmt->bind_param("ss", $dataInicio, $dataFim);
$stmt->execute();
$materiaisUso = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

if (isset($_POST['calcular'])) {
    // Aluguel
    if (isset($_POST['aluguel_valor']) && $_POST['aluguel_valor'] > 0) {
        $aluguelValor = (float)$_POST['aluguel_valor'];
        $aluguelPeriodo = $_POST['aluguel_periodo'];
        
        switch ($aluguelPeriodo) {
            case 'diario':
                $aluguel = $aluguelValor * 30;
                break;
            case 'semanal':
                $aluguel = $aluguelValor * 4;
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
    
    // Funcionários - dos cadastrados no sistema
    if (isset($_POST['funcionarios_selecionados'])) {
        foreach ($_POST['funcionarios_selecionados'] as $funcionarioId) {
            $funcionarioId = (int)$funcionarioId;
            foreach ($funcionariosCadastrados as $func) {
                if ($func['id'] == $funcionarioId) {
                    $funcionarios += $func['salario_base'];
                    $despesasAdicionais += $func['salario_base'];
                    break;
                }
            }
        }
    }
    
    // Funcionários adicionais (não cadastrados)
    if (isset($_POST['funcionarios_adicionais'])) {
        foreach ($_POST['funcionarios_adicionais'] as $funcionario) {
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
    
    // Energia
    if (isset($_POST['energia_valor']) && $_POST['energia_valor'] > 0) {
        $energiaValor = (float)$_POST['energia_valor'];
        $energiaPeriodo = $_POST['energia_periodo'];
        
        switch ($energiaPeriodo) {
            case 'diario':
                $energia = $energiaValor * 30;
                break;
            case 'semanal':
                $energia = $energiaValor * 4;
                break;
            case 'mensal':
                $energia = $energiaValor;
                break;
        }
        
        $despesasAdicionais += $energia;
        
        // Registrar no banco
        $query = "INSERT INTO despesas_servicos (tipo, valor, periodo, data_registro) VALUES ('energia', ?, ?, NOW())";
        $stmt = $mysqli->prepare($query);
        $stmt->bind_param("ds", $energiaValor, $energiaPeriodo);
        $stmt->execute();
    }
    
    // Água
    if (isset($_POST['agua_valor']) && $_POST['agua_valor'] > 0) {
        $aguaValor = (float)$_POST['agua_valor'];
        $aguaPeriodo = $_POST['agua_periodo'];
        
        switch ($aguaPeriodo) {
            case 'diario':
                $agua = $aguaValor * 30;
                break;
            case 'semanal':
                $agua = $aguaValor * 4;
                break;
            case 'mensal':
                $agua = $aguaValor;
                break;
        }
        
        $despesasAdicionais += $agua;
        
        // Registrar no banco
        $query = "INSERT INTO despesas_servicos (tipo, valor, periodo, data_registro) VALUES ('agua', ?, ?, NOW())";
        $stmt = $mysqli->prepare($query);
        $stmt->bind_param("ds", $aguaValor, $aguaPeriodo);
        $stmt->execute();
    }
    
    // Materiais de uso geral
    if (isset($_POST['materiais'])) {
        foreach ($_POST['materiais'] as $material) {
            if (!empty($material['nome']) && isset($material['valor']) && $material['valor'] > 0) {
                $valorMaterial = (float)$material['valor'];
                $quantidade = isset($material['quantidade']) ? (float)$material['quantidade'] : 1;
                $periodoUso = $material['periodo_uso'] ?? 'mensal';
                $quantidadeDiaria = isset($material['quantidade_diaria']) ? (float)$material['quantidade_diaria'] : 0;
                
                $valorTotal = $valorMaterial * $quantidade;
                
                // Calcular custo mensal baseado no período de uso
                switch ($periodoUso) {
                    case 'diario':
                        if ($quantidadeDiaria > 0) {
                            $valorMensal = $valorTotal * $quantidadeDiaria * 30;
                        } else {
                            $valorMensal = $valorTotal * 30;
                        }
                        break;
                    case 'semanal':
                        $valorMensal = $valorTotal * 4;
                        break;
                    case 'mensal':
                        $valorMensal = $valorTotal;
                        break;
                    default:
                        $valorMensal = $valorTotal;
                }
                
                $materiais += $valorMensal;
                $despesasAdicionais += $valorMensal;
                
                // Registrar no banco
                $query = "INSERT INTO materiais_uso (nome, quantidade, valor_unitario, periodo_uso, quantidade_diaria, data_registro) 
                         VALUES (?, ?, ?, ?, ?, NOW())";
                $stmt = $mysqli->prepare($query);
                $stmt->bind_param("sddsd", $material['nome'], $quantidade, $valorMaterial, $periodoUso, $quantidadeDiaria);
                $stmt->execute();
            }
        }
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
    
    // Registrar a perda
    $perdasDetalhes[] = [
        'produto_id' => $produtoId,
        'quantidade' => $quantidade,
        'motivo' => $motivo,
        'observacao' => $observacao,
        'valor' => $valorPerda
    ];
}

// Ajustar lucro líquido considerando perdas
$lucroLiquidoAjustado = $lucroLiquido - $perdas;

// Obter lista de produtos para o dropdown de perdas
$queryProdutos = "SELECT id, nome FROM produtos WHERE ativo = 1 ORDER BY nome";
$resultProdutos = $mysqli->query($queryProdutos);
$produtos = $resultProdutos->fetch_all(MYSQLI_ASSOC);

// Dados para gráficos
$queryVendasPorDia = "SELECT DATE(data_venda) as data, SUM(total) as total 
                      FROM vendas 
                      WHERE status = 'concluida' 
                      AND data_venda BETWEEN ? AND ?
                      GROUP BY DATE(data_venda)
                      ORDER BY data";
$stmt = $mysqli->prepare($queryVendasPorDia);
$stmt->bind_param("ss", $dataInicio, $dataFim);
$stmt->execute();
$vendasPorDia = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Margem de lucro por categoria
$queryMargemCategoria = "SELECT c.nome, 
                        SUM(iv.subtotal) - SUM(p.preco_compra * iv.quantidade) as lucro,
                        SUM(iv.subtotal) as receita
                        FROM itens_venda iv
                        JOIN produtos p ON iv.produto_id = p.id
                        JOIN categorias c ON p.categoria_id = c.id
                        JOIN vendas v ON iv.venda_id = v.id
                        WHERE v.status = 'concluida'
                        AND v.data_venda BETWEEN ? AND ?
                        GROUP BY c.id
                        ORDER BY lucro DESC";
$stmt = $mysqli->prepare($queryMargemCategoria);
$stmt->bind_param("ss", $dataInicio, $dataFim);
$stmt->execute();
$margemCategoria = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Calcular totais de serviços
$energiaTotal = 0;
$aguaTotal = 0;
foreach ($despesasServicos as $servico) {
    if ($servico['tipo'] == 'energia') {
        $energiaTotal += $servico['valor'];
    } elseif ($servico['tipo'] == 'agua') {
        $aguaTotal += $servico['valor'];
    }
}

// Calcular totais de materiais
$materiaisTotal = 0;
foreach ($materiaisUso as $material) {
    $valorUnitario = $material['valor_unitario'];
    $quantidade = $material['quantidade'];
    $periodoUso = $material['periodo_uso'];
    $quantidadeDiaria = $material['quantidade_diaria'];
    
    $valorTotal = $valorUnitario * $quantidade;
    
    switch ($periodoUso) {
        case 'diario':
            if ($quantidadeDiaria > 0) {
                $materiaisTotal += $valorTotal * $quantidadeDiaria * 30;
            } else {
                $materiaisTotal += $valorTotal * 30;
            }
            break;
        case 'semanal':
            $materiaisTotal += $valorTotal * 4;
            break;
        case 'mensal':
            $materiaisTotal += $valorTotal;
            break;
    }
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard de Lucros - Sistema Mercearia</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root {
            --primary-color: #1a73e8;
            --primary-dark: #0d62d9;
            --success-color: #34a853;
            --warning-color: #f9ab00;
            --danger-color: #ea4335;
            --info-color: #4285f4;
            --purple-color: #9334e8;
            
            --text-primary: #202124;
            --text-secondary: #5f6368;
            --text-light: #80868b;
            
            --bg-primary: #ffffff;
            --bg-secondary: #f8f9fa;
            --bg-tertiary: #e8f0fe;
            
            --border-light: #dadce0;
            --border-medium: #e8eaed;
            
            --shadow-sm: 0 1px 3px rgba(0,0,0,0.12), 0 1px 2px rgba(0,0,0,0.24);
            --shadow-md: 0 4px 6px rgba(0,0,0,0.1), 0 1px 3px rgba(0,0,0,0.08);
            --shadow-lg: 0 10px 25px rgba(0,0,0,0.1), 0 5px 10px rgba(0,0,0,0.05);
            
            --border-radius: 8px;
            --border-radius-lg: 12px;
            
            --transition: all 0.3s ease;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            color: var(--text-primary);
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            line-height: 1.6;
            min-height: 100vh;
        }

        .main-content {
            padding: 20px;
            max-width: 1400px;
            margin: 0 auto;
        }

        /* Header da Página */
        .page-header {
            background: var(--bg-primary);
            border-radius: var(--border-radius-lg);
            box-shadow: var(--shadow-lg);
            padding: 2rem;
            margin-bottom: 2rem;
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .page-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--primary-color), var(--success-color), var(--warning-color));
        }

        .page-header h1 {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--primary-color);
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 1rem;
        }

        .page-header p {
            color: var(--text-secondary);
            font-size: 1.1rem;
        }

        /* Cartões de Métricas */
        .stats-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: var(--bg-primary);
            border-radius: var(--border-radius-lg);
            box-shadow: var(--shadow-md);
            padding: 1.5rem;
            display: flex;
            align-items: center;
            gap: 1rem;
            transition: var(--transition);
            position: relative;
            overflow: hidden;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
        }

        .stat-card.total::before { background: var(--primary-color); }
        .stat-card.revenue::before { background: var(--success-color); }
        .stat-card.average::before { background: var(--warning-color); }
        .stat-card.customers::before { background: var(--info-color); }
        .stat-card.discounts::before { background: var(--purple-color); }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: var(--border-radius);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: white;
            flex-shrink: 0;
        }

        .stat-card.total .stat-icon { background: var(--primary-color); }
        .stat-card.revenue .stat-icon { background: var(--success-color); }
        .stat-card.average .stat-icon { background: var(--warning-color); }
        .stat-card.customers .stat-icon { background: var(--info-color); }
        .stat-card.discounts .stat-icon { background: var(--purple-color); }

        .stat-content h3 {
            font-size: 1.8rem;
            font-weight: 700;
            margin-bottom: 0.25rem;
            color: var(--text-primary);
        }

        .stat-content p {
            color: var(--text-secondary);
            font-size: 0.9rem;
            margin: 0;
        }

        /* Filtros */
        .filters-section {
            background: var(--bg-primary);
            border-radius: var(--border-radius-lg);
            box-shadow: var(--shadow-md);
            padding: 2rem;
            margin-bottom: 2rem;
            transition: var(--transition);
        }

        .filters-section:hover {
            box-shadow: var(--shadow-lg);
        }

        .filter-form {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
        }

        .form-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }

        .form-group label {
            font-weight: 600;
            color: var(--text-secondary);
            font-size: 0.9rem;
        }

        .form-group input,
        .form-group select {
            padding: 0.75rem 1rem;
            border: 2px solid var(--border-light);
            border-radius: var(--border-radius);
            font-size: 0.9rem;
            transition: var(--transition);
            background: var(--bg-primary);
        }

        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(26, 115, 232, 0.1);
        }

        .form-actions {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
            justify-content: center;
            padding-top: 1rem;
            border-top: 1px solid var(--border-light);
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem 1.5rem;
            border: 2px solid transparent;
            border-radius: var(--border-radius);
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            transition: var(--transition);
            font-size: 0.9rem;
        }

        .btn-primary {
            background: var(--primary-color);
            color: white;
        }

        .btn-primary:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }

        .btn-success {
            background: var(--success-color);
            color: white;
        }

        .btn-success:hover {
            background: #2d9248;
            transform: translateY(-2px);
        }

        .btn-secondary {
            background: var(--bg-secondary);
            color: var(--text-primary);
            border-color: var(--border-light);
        }

        .btn-secondary:hover {
            background: var(--border-medium);
        }

        .btn-outline {
            background: transparent;
            border-color: var(--border-light);
            color: var(--text-primary);
        }

        .btn-outline:hover {
            background: var(--bg-secondary);
            border-color: var(--primary-color);
        }

        /* Gráficos */
        .charts-section {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        @media (max-width: 1200px) {
            .charts-section {
                grid-template-columns: 1fr;
            }
        }

        .chart-container {
            background: var(--bg-primary);
            border-radius: var(--border-radius-lg);
            box-shadow: var(--shadow-md);
            padding: 1.5rem;
            transition: var(--transition);
        }

        .chart-container:hover {
            box-shadow: var(--shadow-lg);
        }

        .chart-container.large {
            grid-column: 1 / -1;
        }

        .chart-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }

        .chart-header h3 {
            color: var(--text-primary);
            font-size: 1.1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin: 0;
        }

        .chart-wrapper {
            position: relative;
            height: 300px;
        }

        /* Seções do Formulário */
        .form-section {
            background: var(--bg-secondary);
            border-radius: var(--border-radius);
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            border-left: 4px solid var(--primary-color);
        }

        .form-section h5 {
            color: var(--text-primary);
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        /* Tabelas */
        .table-responsive {
            border-radius: var(--border-radius);
            overflow: hidden;
            box-shadow: var(--shadow-sm);
        }

        .table th {
            background: var(--bg-secondary);
            font-weight: 600;
            color: var(--text-secondary);
            border-bottom: 2px solid var(--border-light);
        }

        .positive {
            color: var(--success-color);
        }

        .negative {
            color: var(--danger-color);
        }

        /* Animações */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .fade-in {
            animation: fadeIn 0.6s ease-out;
        }

        /* Responsividade */
        @media (max-width: 768px) {
            .main-content {
                padding: 10px;
            }
            
            .page-header {
                padding: 1.5rem;
            }
            
            .page-header h1 {
                font-size: 2rem;
            }
            
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .stats-cards {
                grid-template-columns: 1fr;
            }
            
            .form-actions {
                flex-direction: column;
            }
            
            .btn {
                width: 100%;
                justify-content: center;
            }
        }

        /* Checkbox personalizado */
        .form-check-input:checked {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }

        /* Badges */
        .badge {
            font-size: 0.75em;
            padding: 0.35em 0.65em;
        }
    </style>
</head>
<body>

<?php include 'includes/header_admin1.php'; ?>

<main class="main-content">
    <div class="page-header fade-in">
        <h1><i class="bi bi-graph-up-arrow"></i> Dashboard de Lucros</h1>
        <p>Análise detalhada de lucratividade e desempenho financeiro</p>
    </div>

    <!-- Cartões de Métricas -->
    <div class="stats-cards">
        <div class="stat-card total fade-in">
            <div class="stat-icon">
                <i class="bi bi-currency-dollar"></i>
            </div>
            <div class="stat-content">
                <h3><?= number_format($totalVendas, 2, ',', '.') ?> MT</h3>
                <p>Vendas Brutas</p>
            </div>
        </div>
        <div class="stat-card revenue fade-in">
            <div class="stat-icon">
                <i class="bi bi-graph-up"></i>
            </div>
            <div class="stat-content">
                <h3 class="<?= $lucroBruto >= 0 ? 'positive' : 'negative' ?>">
                    <?= number_format($lucroBruto, 2, ',', '.') ?> MT
                </h3>
                <p>Lucro Bruto</p>
            </div>
        </div>
        <div class="stat-card average fade-in">
            <div class="stat-icon">
                <i class="bi bi-cash-stack"></i>
            </div>
            <div class="stat-content">
                <h3 class="<?= $lucroLiquidoAjustado >= 0 ? 'positive' : 'negative' ?>">
                    <?= number_format($lucroLiquidoAjustado, 2, ',', '.') ?> MT
                </h3>
                <p>Lucro Líquido</p>
            </div>
        </div>
        <div class="stat-card customers fade-in">
            <div class="stat-icon">
                <i class="bi bi-box-seam"></i>
            </div>
            <div class="stat-content">
                <h3><?= number_format($valorAtivos, 2, ',', '.') ?> MT</h3>
                <p>Valor dos Ativos</p>
            </div>
        </div>
    </div>

    <!-- Filtros -->
    <div class="filters-section fade-in">
        <form method="POST" class="filter-form">
            <div class="form-row">
                <div class="form-group">
                    <label for="data_inicio"><i class="bi bi-calendar"></i> Data Início</label>
                    <input type="date" class="form-control" id="data_inicio" name="data_inicio" value="<?= $dataInicio ?>" required>
                </div>
                <div class="form-group">
                    <label for="data_fim"><i class="bi bi-calendar"></i> Data Fim</label>
                    <input type="date" class="form-control" id="data_fim" name="data_fim" value="<?= $dataFim ?>" required>
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" name="filtrar" class="btn btn-primary">
                    <i class="bi bi-funnel"></i> Aplicar Filtros
                </button>
                <button type="button" onclick="exportarRelatorio()" class="btn btn-success">
                    <i class="bi bi-file-earmark-excel"></i> Exportar Relatório
                </button>
                <button type="button" onclick="imprimirRelatorio()" class="btn btn-secondary">
                    <i class="bi bi-printer"></i> Imprimir
                </button>
            </div>
        </form>
    </div>

    <!-- Gráficos -->
    <div class="charts-section">
        <div class="chart-container">
            <div class="chart-header">
                <h3><i class="bi bi-bar-chart"></i> Vendas por Dia</h3>
                <button onclick="toggleChartType('vendasChart')" class="btn btn-outline btn-sm">
                    <i class="bi bi-arrow-repeat"></i> Alternar
                </button>
            </div>
            <div class="chart-wrapper">
                <canvas id="vendasChart"></canvas>
            </div>
        </div>

        <div class="chart-container">
            <div class="chart-header">
                <h3><i class="bi bi-pie-chart"></i> Margem por Categoria</h3>
            </div>
            <div class="chart-wrapper">
                <canvas id="margemCategoriaChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Formulário de Despesas -->
    <div class="card mt-4">
        <div class="card-header bg-primary text-white">
            <i class="bi bi-calculator"></i> Cálculo de Despesas e Lucros
        </div>
        <div class="card-body">
            <form method="POST" id="despesasForm">
                
                <!-- Funcionários Cadastrados -->
                <div class="form-section">
                    <h5><i class="bi bi-people"></i> Funcionários Cadastrados</h5>
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Selecionar</th>
                                    <th>Nome</th>
                                    <th>Cargo</th>
                                    <th>Salário Base</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($funcionariosCadastrados as $funcionario): ?>
                                <tr>
                                    <td>
                                        <input type="checkbox" name="funcionarios_selecionados[]" 
                                               value="<?= $funcionario['id'] ?>" 
                                               class="form-check-input funcionario-checkbox"
                                               data-salario="<?= $funcionario['salario_base'] ?>">
                                    </td>
                                    <td><?= htmlspecialchars($funcionario['nome']) ?></td>
                                    <td><?= htmlspecialchars($funcionario['cargo']) ?></td>
                                    <td><?= number_format($funcionario['salario_base'], 2, ',', '.') ?> MT</td>
                                    <td>
                                        <span class="badge bg-<?= $funcionario['ativo'] ? 'success' : 'danger' ?>">
                                            <?= $funcionario['ativo'] ? 'Ativo' : 'Inativo' ?>
                                        </span>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-2">
                        <strong>Total Selecionado: </strong>
                        <span id="totalSalarios">0,00 MT</span>
                    </div>
                </div>

                <!-- Funcionários Adicionais -->
                <div class="form-section">
                    <h5><i class="bi bi-person-plus"></i> Funcionários Adicionais</h5>
                    <div id="funcionarios-adicionais-container">
                        <?php if (isset($_POST['funcionarios_adicionais'])): ?>
                            <?php foreach ($_POST['funcionarios_adicionais'] as $index => $funcionario): ?>
                                <div class="funcionario-adicional-item">
                                    <div class="row g-3">
                                        <div class="col-md-5">
                                            <label class="form-label">Cargo</label>
                                            <select class="form-select" name="funcionarios_adicionais[<?= $index ?>][cargo]">
                                                <option value="">Selecione...</option>
                                                <option value="simples" <?= ($funcionario['cargo'] ?? '') == 'simples' ? 'selected' : '' ?>>Funcionário Simples</option>
                                                <option value="gerente" <?= ($funcionario['cargo'] ?? '') == 'gerente' ? 'selected' : '' ?>>Gerente</option>
                                                <option value="limpeza" <?= ($funcionario['cargo'] ?? '') == 'limpeza' ? 'selected' : '' ?>>Limpeza</option>
                                                <option value="outro" <?= ($funcionario['cargo'] ?? '') == 'outro' ? 'selected' : '' ?>>Outro</option>
                                            </select>
                                        </div>
                                        <div class="col-md-5">
                                            <label class="form-label">Salário (MT)</label>
                                            <input type="number" step="0.01" class="form-control" name="funcionarios_adicionais[<?= $index ?>][salario]" value="<?= $funcionario['salario'] ?? '' ?>">
                                        </div>
                                        <div class="col-md-2 d-flex align-items-end">
                                            <button type="button" class="btn btn-danger btn-sm remove-funcionario-adicional">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </div>
                                    </div>
                                    <?php if (($funcionario['cargo'] ?? '') == 'outro'): ?>
                                        <div class="row mt-2">
                                            <div class="col-md-12">
                                                <label class="form-label">Especificar Cargo</label>
                                                <input type="text" class="form-control" name="funcionarios_adicionais[<?= $index ?>][outro_cargo]" value="<?= $funcionario['outro_cargo'] ?? '' ?>">
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="funcionario-adicional-item">
                                <div class="row g-3">
                                    <div class="col-md-5">
                                        <label class="form-label">Cargo</label>
                                        <select class="form-select" name="funcionarios_adicionais[0][cargo]">
                                            <option value="">Selecione...</option>
                                            <option value="simples">Funcionário Simples</option>
                                            <option value="gerente">Gerente</option>
                                            <option value="limpeza">Limpeza</option>
                                            <option value="outro">Outro</option>
                                        </select>
                                    </div>
                                    <div class="col-md-5">
                                        <label class="form-label">Salário (MT)</label>
                                        <input type="number" step="0.01" class="form-control" name="funcionarios_adicionais[0][salario]">
                                    </div>
                                    <div class="col-md-2 d-flex align-items-end">
                                        <button type="button" class="btn btn-danger btn-sm remove-funcionario-adicional">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                    <button type="button" id="add-funcionario-adicional" class="btn btn-secondary btn-sm mt-2">
                        <i class="bi bi-plus-circle"></i> Adicionar Funcionário
                    </button>
                </div>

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
                
                <!-- Serviços Públicos -->
                <div class="form-section">
                    <h5><i class="bi bi-lightning-charge"></i> Serviços Públicos</h5>
                    
                    <!-- Energia -->
                    <div class="row g-3 mb-3">
                        <div class="col-md-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="energia_check" name="energia_check" <?= isset($_POST['energia_valor']) ? 'checked' : '' ?>>
                                <label class="form-check-label" for="energia_check">Energia</label>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <label for="energia_valor" class="form-label">Valor</label>
                            <input type="number" step="0.01" class="form-control" id="energia_valor" name="energia_valor" value="<?= isset($_POST['energia_valor']) ? $_POST['energia_valor'] : '' ?>">
                        </div>
                        <div class="col-md-5">
                            <label for="energia_periodo" class="form-label">Período</label>
                            <select class="form-select" id="energia_periodo" name="energia_periodo">
                                <option value="diario" <?= (isset($_POST['energia_periodo']) && $_POST['energia_periodo'] == 'diario') ? 'selected' : '' ?>>Diário</option>
                                <option value="semanal" <?= (isset($_POST['energia_periodo']) && $_POST['energia_periodo'] == 'semanal') ? 'selected' : '' ?>>Semanal</option>
                                <option value="mensal" <?= (isset($_POST['energia_periodo']) && $_POST['energia_periodo'] == 'mensal') ? 'selected' : '' ?>>Mensal</option>
                            </select>
                        </div>
                    </div>
                    
                    <!-- Água -->
                    <div class="row g-3">
                        <div class="col-md-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="agua_check" name="agua_check" <?= isset($_POST['agua_valor']) ? 'checked' : '' ?>>
                                <label class="form-check-label" for="agua_check">Água</label>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <label for="agua_valor" class="form-label">Valor</label>
                            <input type="number" step="0.01" class="form-control" id="agua_valor" name="agua_valor" value="<?= isset($_POST['agua_valor']) ? $_POST['agua_valor'] : '' ?>">
                        </div>
                        <div class="col-md-5">
                            <label for="agua_periodo" class="form-label">Período</label>
                            <select class="form-select" id="agua_periodo" name="agua_periodo">
                                <option value="diario" <?= (isset($_POST['agua_periodo']) && $_POST['agua_periodo'] == 'diario') ? 'selected' : '' ?>>Diário</option>
                                <option value="semanal" <?= (isset($_POST['agua_periodo']) && $_POST['agua_periodo'] == 'semanal') ? 'selected' : '' ?>>Semanal</option>
                                <option value="mensal" <?= (isset($_POST['agua_periodo']) && $_POST['agua_periodo'] == 'mensal') ? 'selected' : '' ?>>Mensal</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Materiais de Uso Geral -->
                <div class="form-section">
                    <h5><i class="bi bi-box-seam"></i> Materiais de Uso Geral</h5>
                    <div id="materiais-container">
                        <?php if (isset($_POST['materiais'])): ?>
                            <?php foreach ($_POST['materiais'] as $index => $material): ?>
                                <div class="material-item">
                                    <div class="row g-3">
                                        <div class="col-md-3">
                                            <label class="form-label">Nome do Material</label>
                                            <input type="text" class="form-control" name="materiais[<?= $index ?>][nome]" value="<?= $material['nome'] ?? '' ?>">
                                        </div>
                                        <div class="col-md-2">
                                            <label class="form-label">Quantidade</label>
                                            <input type="number" step="0.01" class="form-control" name="materiais[<?= $index ?>][quantidade]" value="<?= $material['quantidade'] ?? '' ?>">
                                        </div>
                                        <div class="col-md-2">
                                            <label class="form-label">Valor Unitário</label>
                                            <input type="number" step="0.01" class="form-control" name="materiais[<?= $index ?>][valor]" value="<?= $material['valor'] ?? '' ?>">
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label">Período de Uso</label>
                                            <select class="form-select material-periodo" name="materiais[<?= $index ?>][periodo_uso]">
                                                <option value="diario" <?= ($material['periodo_uso'] ?? '') == 'diario' ? 'selected' : '' ?>>Diário</option>
                                                <option value="semanal" <?= ($material['periodo_uso'] ?? '') == 'semanal' ? 'selected' : '' ?>>Semanal</option>
                                                <option value="mensal" <?= ($material['periodo_uso'] ?? '') == 'mensal' ? 'selected' : '' ?>>Mensal</option>
                                            </select>
                                        </div>
                                        <div class="col-md-2 d-flex align-items-end">
                                            <button type="button" class="btn btn-danger btn-sm remove-material">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </div>
                                    </div>
                                    <div class="row mt-2 quantidade-diaria-container" style="display: <?= ($material['periodo_uso'] ?? '') == 'diario' ? 'block' : 'none' ?>;">
                                        <div class="col-md-4">
                                            <label class="form-label">Quantidade Diária</label>
                                            <input type="number" step="0.01" class="form-control" name="materiais[<?= $index ?>][quantidade_diaria]" value="<?= $material['quantidade_diaria'] ?? '' ?>">
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="material-item">
                                <div class="row g-3">
                                    <div class="col-md-3">
                                        <label class="form-label">Nome do Material</label>
                                        <input type="text" class="form-control" name="materiais[0][nome]">
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label">Quantidade</label>
                                        <input type="number" step="0.01" class="form-control" name="materiais[0][quantidade]" value="1">
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label">Valor Unitário</label>
                                        <input type="number" step="0.01" class="form-control" name="materiais[0][valor]">
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label">Período de Uso</label>
                                        <select class="form-select material-periodo" name="materiais[0][periodo_uso]">
                                            <option value="diario">Diário</option>
                                            <option value="semanal">Semanal</option>
                                            <option value="mensal" selected>Mensal</option>
                                        </select>
                                    </div>
                                    <div class="col-md-2 d-flex align-items-end">
                                        <button type="button" class="btn btn-danger btn-sm remove-material">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </div>
                                </div>
                                <div class="row mt-2 quantidade-diaria-container" style="display: none;">
                                    <div class="col-md-4">
                                        <label class="form-label">Quantidade Diária</label>
                                        <input type="number" step="0.01" class="form-control" name="materiais[0][quantidade_diaria]" value="1">
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                    <button type="button" id="add-material" class="btn btn-secondary btn-sm mt-2">
                        <i class="bi bi-plus-circle"></i> Adicionar Material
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

    <!-- Resumo Financeiro Detalhado -->
    <div class="card mt-4">
        <div class="card-header bg-success text-white">
            <i class="bi bi-cash-stack"></i> Resumo Financeiro Detalhado
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-6">
                    <h5>Receitas</h5>
                    <table class="table table-sm">
                        <tr>
                            <td>Vendas Brutas:</td>
                            <td class="text-end"><?= number_format($totalVendas, 2, ',', '.') ?> MT</td>
                        </tr>
                        <tr>
                            <td>Custo dos Produtos:</td>
                            <td class="text-end"><?= number_format($custoProdutos, 2, ',', '.') ?> MT</td>
                        </tr>
                        <tr class="table-success">
                            <td><strong>Lucro Bruto:</strong></td>
                            <td class="text-end"><strong><?= number_format($lucroBruto, 2, ',', '.') ?> MT</strong></td>
                        </tr>
                    </table>
                </div>
                <div class="col-md-6">
                    <h5>Despesas</h5>
                    <table class="table table-sm">
                        <tr>
                            <td>Funcionários:</td>
                            <td class="text-end"><?= number_format($funcionarios, 2, ',', '.') ?> MT</td>
                        </tr>
                        <tr>
                            <td>Aluguel:</td>
                            <td class="text-end"><?= number_format($aluguel, 2, ',', '.') ?> MT</td>
                        </tr>
                        <tr>
                            <td>Energia:</td>
                            <td class="text-end"><?= number_format($energia, 2, ',', '.') ?> MT</td>
                        </tr>
                        <tr>
                            <td>Água:</td>
                            <td class="text-end"><?= number_format($agua, 2, ',', '.') ?> MT</td>
                        </tr>
                        <tr>
                            <td>Materiais:</td>
                            <td class="text-end"><?= number_format($materiais, 2, ',', '.') ?> MT</td>
                        </tr>
                        <tr>
                            <td>Horas Extras:</td>
                            <td class="text-end"><?= number_format($horasExtras, 2, ',', '.') ?> MT</td>
                        </tr>
                        <tr>
                            <td>Perdas:</td>
                            <td class="text-end"><?= number_format($perdas, 2, ',', '.') ?> MT</td>
                        </tr>
                        <tr class="table-danger">
                            <td><strong>Total Despesas:</strong></td>
                            <td class="text-end"><strong><?= number_format($despesasAdicionais + $perdas, 2, ',', '.') ?> MT</strong></td>
                        </tr>
                    </table>
                </div>
            </div>
            <div class="row mt-3">
                <div class="col-12">
                    <div class="alert <?= $lucroLiquidoAjustado >= 0 ? 'alert-success' : 'alert-danger' ?> text-center">
                        <h4 class="alert-heading">
                            <?= $lucroLiquidoAjustado >= 0 ? '✅ Lucro Líquido:' : '❌ Prejuízo Líquido:' ?>
                        </h4>
                        <h3><?= number_format(abs($lucroLiquidoAjustado), 2, ',', '.') ?> MT</h3>
                        <p class="mb-0">
                            Vendas (<?= number_format($totalVendas, 2, ',', '.') ?> MT) - 
                            Despesas (<?= number_format($despesasAdicionais + $perdas + $custoProdutos, 2, ',', '.') ?> MT)
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Histórico de Despesas -->
    <div class="row mt-4">
        <div class="col-md-6">
            <div class="card h-100">
                <div class="card-header">
                    <i class="bi bi-lightning-charge"></i> Histórico de Serviços Públicos
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Tipo</th>
                                    <th>Valor</th>
                                    <th>Período</th>
                                    <th>Data</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($despesasServicos as $servico): ?>
                                <tr>
                                    <td>
                                        <span class="badge bg-<?= $servico['tipo'] == 'energia' ? 'warning' : 'info' ?>">
                                            <?= ucfirst($servico['tipo']) ?>
                                        </span>
                                    </td>
                                    <td><?= number_format($servico['valor'], 2, ',', '.') ?> MT</td>
                                    <td><?= ucfirst($servico['periodo']) ?></td>
                                    <td><?= date('d/m/Y', strtotime($servico['data_registro'])) ?></td>
                                </tr>
                                <?php endforeach; ?>
                                <?php if (empty($despesasServicos)): ?>
                                <tr>
                                    <td colspan="4" class="text-center text-muted">Nenhum registro encontrado</td>
                                </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-6">
            <div class="card h-100">
                <div class="card-header">
                    <i class="bi bi-box-seam"></i> Histórico de Materiais
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Material</th>
                                    <th>Qtd</th>
                                    <th>Valor</th>
                                    <th>Uso</th>
                                    <th>Data</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($materiaisUso as $material): ?>
                                <tr>
                                    <td><?= htmlspecialchars($material['nome']) ?></td>
                                    <td><?= number_format($material['quantidade'], 2, ',', '.') ?></td>
                                    <td><?= number_format($material['valor_unitario'], 2, ',', '.') ?> MT</td>
                                    <td>
                                        <span class="badge bg-secondary">
                                            <?= ucfirst($material['periodo_uso']) ?>
                                            <?php if ($material['periodo_uso'] == 'diario' && $material['quantidade_diaria'] > 0): ?>
                                                (<?= $material['quantidade_diaria'] ?>/dia)
                                            <?php endif; ?>
                                        </span>
                                    </td>
                                    <td><?= date('d/m/Y', strtotime($material['data_registro'])) ?></td>
                                </tr>
                                <?php endforeach; ?>
                                <?php if (empty($materiaisUso)): ?>
                                <tr>
                                    <td colspan="5" class="text-center text-muted">Nenhum registro encontrado</td>
                                </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Produtos -->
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
</main>

<?php include 'includes/footer1.php'; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Gráfico de Vendas por Dia
    const vendasCtx = document.getElementById('vendasChart').getContext('2d');
    let vendasChart = new Chart(vendasCtx, {
        type: 'bar',
        data: {
            labels: <?= json_encode(array_map(function($item) {
                return date('d/m', strtotime($item['data']));
            }, $vendasPorDia)) ?>,
            datasets: [{
                label: 'Vendas (MT)',
                data: <?= json_encode(array_column($vendasPorDia, 'total')) ?>,
                backgroundColor: 'rgba(78, 115, 223, 0.8)',
                borderColor: 'rgba(78, 115, 223, 1)',
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: true,
                    position: 'top'
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return 'Vendas: ' + context.parsed.y.toLocaleString('pt-PT', {
                                minimumFractionDigits: 2
                            }) + ' MT';
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            return value.toLocaleString('pt-PT', {
                                minimumFractionDigits: 2
                            }) + ' MT';
                        }
                    }
                }
            }
        }
    });

    // Gráfico de Margem por Categoria
    const margemCategoriaCtx = document.getElementById('margemCategoriaChart').getContext('2d');
    const margemCategoriaChart = new Chart(margemCategoriaCtx, {
        type: 'doughnut',
        data: {
            labels: <?= json_encode(array_column($margemCategoria, 'nome')) ?>,
            datasets: [{
                data: <?= json_encode(array_column($margemCategoria, 'lucro')) ?>,
                backgroundColor: [
                    '#1a73e8', '#34a853', '#f9ab00', '#ea4335', '#9334e8',
                    '#00bcd4', '#ff9800', '#4caf50', '#9c27b0', '#607d8b'
                ],
                borderWidth: 2,
                borderColor: '#ffffff'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        boxWidth: 12,
                        padding: 15
                    }
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            const label = context.label || '';
                            const value = context.raw || 0;
                            const total = context.dataset.data.reduce((a, b) => a + b, 0);
                            const percentage = Math.round((value / total) * 100);
                            return `${label}: ${value.toLocaleString('pt-PT', {minimumFractionDigits: 2})} MT (${percentage}%)`;
                        }
                    }
                }
            }
        }
    });

    // Alternar tipo de gráfico
    function toggleChartType(chartId) {
        if (vendasChart.config.type === 'bar') {
            vendasChart.config.type = 'line';
            vendasChart.update();
        } else {
            vendasChart.config.type = 'bar';
            vendasChart.update();
        }
    }

    // Calcular total de salários selecionados
    function calcularTotalSalarios() {
        const checkboxes = document.querySelectorAll('.funcionario-checkbox:checked');
        let total = 0;
        
        checkboxes.forEach(checkbox => {
            total += parseFloat(checkbox.dataset.salario) || 0;
        });
        
        document.getElementById('totalSalarios').textContent = total.toLocaleString('pt-PT', {
            minimumFractionDigits: 2
        }) + ' MT';
    }

    // Adicionar funcionário adicional
    document.getElementById('add-funcionario-adicional').addEventListener('click', function() {
        const container = document.getElementById('funcionarios-adicionais-container');
        const index = container.children.length;
        
        const div = document.createElement('div');
        div.className = 'funcionario-adicional-item';
        div.innerHTML = `
            <div class="row g-3">
                <div class="col-md-5">
                    <label class="form-label">Cargo</label>
                    <select class="form-select" name="funcionarios_adicionais[${index}][cargo]">
                        <option value="">Selecione...</option>
                        <option value="simples">Funcionário Simples</option>
                        <option value="gerente">Gerente</option>
                        <option value="limpeza">Limpeza</option>
                        <option value="outro">Outro</option>
                    </select>
                </div>
                <div class="col-md-5">
                    <label class="form-label">Salário (MT)</label>
                    <input type="number" step="0.01" class="form-control" name="funcionarios_adicionais[${index}][salario]">
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button type="button" class="btn btn-danger btn-sm remove-funcionario-adicional">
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
                        <input type="text" class="form-control" name="funcionarios_adicionais[${index}][outro_cargo]">
                    </div>
                `;
                
                if (!div.querySelector('.row.mt-2')) {
                    div.appendChild(outroDiv);
                }
            } else {
                const outroDiv = div.querySelector('.row.mt-2');
                if (outroDiv) {
                    div.removeChild(outroDiv);
                }
            }
        });
    });
    
    // Remover funcionário adicional
    document.addEventListener('click', function(e) {
        if (e.target.classList.contains('remove-funcionario-adicional')) {
            const item = e.target.closest('.funcionario-adicional-item');
            if (document.querySelectorAll('.funcionario-adicional-item').length > 1) {
                item.remove();
            } else {
                alert('Você deve ter pelo menos um funcionário adicional.');
            }
        }
    });

    // Adicionar material
    document.getElementById('add-material').addEventListener('click', function() {
        const container = document.getElementById('materiais-container');
        const index = container.children.length;
        
        const div = document.createElement('div');
        div.className = 'material-item';
        div.innerHTML = `
            <div class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">Nome do Material</label>
                    <input type="text" class="form-control" name="materiais[${index}][nome]">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Quantidade</label>
                    <input type="number" step="0.01" class="form-control" name="materiais[${index}][quantidade]" value="1">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Valor Unitário</label>
                    <input type="number" step="0.01" class="form-control" name="materiais[${index}][valor]">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Período de Uso</label>
                    <select class="form-select material-periodo" name="materiais[${index}][periodo_uso]">
                        <option value="diario">Diário</option>
                        <option value="semanal">Semanal</option>
                        <option value="mensal" selected>Mensal</option>
                    </select>
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button type="button" class="btn btn-danger btn-sm remove-material">
                        <i class="bi bi-trash"></i>
                    </button>
                </div>
            </div>
            <div class="row mt-2 quantidade-diaria-container" style="display: none;">
                <div class="col-md-4">
                    <label class="form-label">Quantidade Diária</label>
                    <input type="number" step="0.01" class="form-control" name="materiais[${index}][quantidade_diaria]" value="1">
                </div>
            </div>
        `;
        
        container.appendChild(div);
        
        // Adicionar evento para mostrar/ocultar quantidade diária
        const select = div.querySelector('.material-periodo');
        select.addEventListener('change', function() {
            const quantidadeDiariaContainer = div.querySelector('.quantidade-diaria-container');
            if (this.value === 'diario') {
                quantidadeDiariaContainer.style.display = 'block';
            } else {
                quantidadeDiariaContainer.style.display = 'none';
            }
        });
    });
    
    // Remover material
    document.addEventListener('click', function(e) {
        if (e.target.classList.contains('remove-material')) {
            const item = e.target.closest('.material-item');
            if (document.querySelectorAll('.material-item').length > 1) {
                item.remove();
            } else {
                alert('Você deve ter pelo menos um material.');
            }
        }
    });
    
    // Mostrar/ocultar campos baseado em checkboxes
    document.getElementById('aluguel_check').addEventListener('change', function() {
        const aluguelFields = document.querySelectorAll('#aluguel_valor, #aluguel_periodo');
        aluguelFields.forEach(field => {
            field.disabled = !this.checked;
        });
    });
    
    document.getElementById('energia_check').addEventListener('change', function() {
        const energiaFields = document.querySelectorAll('#energia_valor, #energia_periodo');
        energiaFields.forEach(field => {
            field.disabled = !this.checked;
        });
    });
    
    document.getElementById('agua_check').addEventListener('change', function() {
        const aguaFields = document.querySelectorAll('#agua_valor, #agua_periodo');
        aguaFields.forEach(field => {
            field.disabled = !this.checked;
        });
    });
    
    document.getElementById('horas_extras_check').addEventListener('change', function() {
        document.getElementById('horas_extras_valor').disabled = !this.checked;
    });
    
    // Inicializar campos desabilitados
    document.addEventListener('DOMContentLoaded', function() {
        // Campos de aluguel
        document.getElementById('aluguel_valor').disabled = !document.getElementById('aluguel_check').checked;
        document.getElementById('aluguel_periodo').disabled = !document.getElementById('aluguel_check').checked;
        
        // Campos de energia
        document.getElementById('energia_valor').disabled = !document.getElementById('energia_check').checked;
        document.getElementById('energia_periodo').disabled = !document.getElementById('energia_check').checked;
        
        // Campos de água
        document.getElementById('agua_valor').disabled = !document.getElementById('agua_check').checked;
        document.getElementById('agua_periodo').disabled = !document.getElementById('agua_check').checked;
        
        // Campo de horas extras
        document.getElementById('horas_extras_valor').disabled = !document.getElementById('horas_extras_check').checked;
        
        // Calcular salários iniciais
        calcularTotalSalarios();
        
        // Adicionar eventos aos checkboxes de funcionários
        document.querySelectorAll('.funcionario-checkbox').forEach(checkbox => {
            checkbox.addEventListener('change', calcularTotalSalarios);
        });
        
        // Adicionar eventos aos selects de período de materiais
        document.querySelectorAll('.material-periodo').forEach(select => {
            select.addEventListener('change', function() {
                const container = this.closest('.material-item').querySelector('.quantidade-diaria-container');
                if (this.value === 'diario') {
                    container.style.display = 'block';
                } else {
                    container.style.display = 'none';
                }
            });
        });
    });

    // Validação de datas
    document.getElementById('data_inicio').addEventListener('change', function() {
        const dataFim = document.getElementById('data_fim');
        if (this.value > dataFim.value) {
            dataFim.value = this.value;
        }
    });

    document.getElementById('data_fim').addEventListener('change', function() {
        const dataInicio = document.getElementById('data_inicio');
        if (this.value < dataInicio.value) {
            dataInicio.value = this.value;
        }
    });

    // Exportar relatório
    function exportarRelatorio() {
        alert('Relatório exportado com sucesso!');
        // Em produção: window.location.href = 'exportar_lucros.php?' + new URLSearchParams(new FormData(document.querySelector('form')));
    }

    // Imprimir relatório
    function imprimirRelatorio() {
        window.print();
    }

    // Animações de entrada
    document.addEventListener('DOMContentLoaded', function() {
        const elements = document.querySelectorAll('.fade-in');
        elements.forEach((el, index) => {
            el.style.animationDelay = `${index * 0.1}s`;
        });
    });

    // Efeitos de hover nos cartões
    document.querySelectorAll('.stat-card').forEach(card => {
        card.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-5px) scale(1.02)';
        });
        
        card.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0) scale(1)';
        });
    });
</script>
</body>
</html>