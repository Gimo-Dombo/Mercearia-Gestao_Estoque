<?php
include '../../Conexao-e-Acesso-Seguranca/conexao.php';
//require __DIR__ . '/../../../../acesso.php';

// Verificar permissões específicas para relatórios
//$controleAcesso->verificarPermissao(['gerente', 'administrador']);
//verificar_acesso(['funcionario-plus', 'gerente', 'patrao']);

// Filtros padrão
$data_inicio = date('Y-m-01'); // Primeiro dia do mês
$data_fim = date('Y-m-d');     // Hoje

// Processar filtros se enviados
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data_inicio = $_POST['data_inicio'];
    $data_fim = $_POST['data_fim'];
}

// Obter dados para os relatórios
$vendas_por_periodo = $mysqli->query("
    SELECT DATE(data_pagamento) as data, SUM(valor_base) as total
    FROM pagamentos
    WHERE DATE(data_pagamento) BETWEEN '$data_inicio' AND '$data_fim'
    GROUP BY DATE(data_pagamento)
    ORDER BY data
");

$produtos_mais_vendidos = $mysqli->query("
    SELECT i.nome, COUNT(ic.id) as quantidade, SUM(i.preco) as total
    FROM itens_comanda ic
    JOIN itens_cardapio i ON ic.item_cardapio_id = i.id
    JOIN comandas c ON ic.comanda_id = c.id
    WHERE c.status = 'fechada' AND DATE(c.data_fechamento) BETWEEN '$data_inicio' AND '$data_fim'
    GROUP BY i.id
    ORDER BY quantidade DESC
    LIMIT 10
");

$formas_pagamento = $mysqli->query("
    SELECT forma_pagamento, COUNT(*) as quantidade, SUM(valor_base) as total
    FROM pagamentos
    WHERE DATE(data_pagamento) BETWEEN '$data_inicio' AND '$data_fim'
    GROUP BY forma_pagamento
");

// include 'header.php';
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Gerente</title>
    <link rel="stylesheet" href="../../../CSS/estilo7bbb2.css">
    <link rel="stylesheet" href="../../../CSS/plus.css">
    <link rel="stylesheet" href="../../../CSS/admin5b.css">
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body>

<div class="relatorios-container">
    <h2>Relatórios Gerenciais</h2>
    
    <!-- Filtros -->
    <form method="POST" class="filtros-form">
        <div class="form-group">
            <label for="data_inicio">Data Início:</label>
            <input type="date" id="data_inicio" name="data_inicio" value="<?= $data_inicio ?>">
        </div>
        <div class="form-group">
            <label for="data_fim">Data Fim:</label>
            <input type="date" id="data_fim" name="data_fim" value="<?= $data_fim ?>">
        </div>
        <button type="submit" class="btn-filtrar">Filtrar</button>
    </form>
    
    <!-- Gráficos e Tabelas -->
    <div class="grid-relatorios">
        <!-- Vendas por Período -->
        <section class="card vendas-periodo">
            <h3>Vendas por Período</h3>
            <div class="grafico-container">
                <canvas id="graficoVendas"></canvas>
            </div>
        </section>
        
        <!-- Produtos Mais Vendidos -->
        <section class="card produtos-vendidos">
            <h3>Produtos Mais Vendidos</h3>
            <table class="tabela-relatorio">
                <thead>
                    <tr>
                        <th>Produto</th>
                        <th>Quantidade</th>
                        <th>Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($produto = $produtos_mais_vendidos->fetch_assoc()): ?>
                    <tr>
                        <td><?= $produto['nome'] ?></td>
                        <td><?= $produto['quantidade'] ?></td>
                        <td>R$ <?= number_format($produto['total'], 2, ',', '.') ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </section>
        
        <!-- Formas de Pagamento -->
        <section class="card formas-pagamento">
            <h3>Formas de Pagamento</h3>
            <div class="grafico-container">
                <canvas id="graficoPagamentos"></canvas>
            </div>
        </section>
    </div>
    
    <!-- Botão Exportar -->
    <div class="exportar-container">
        <button class="btn-exportar" id="btn-exportar-pdf">Exportar para PDF</button>
        <button class="btn-exportar" id="btn-exportar-excel">Exportar para Excel</button>
    </div>
</div>

<!-- Incluir Chart.js para gráficos -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="relatorios.js"></script>

</body>

</html>