<?php
session_start();
include 'db.php';

if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit();
}

// Configuração de timezone
date_default_timezone_set('Africa/Maputo');

// Buscar dados para os selects
$categorias = $mysqli->query("SELECT id, nome, cor FROM categorias WHERE ativo = TRUE ORDER BY nome")->fetch_all(MYSQLI_ASSOC);
$fornecedores = $mysqli->query("SELECT id, nome FROM fornecedores WHERE ativo = TRUE ORDER BY nome")->fetch_all(MYSQLI_ASSOC);

// Processar formulário
$sucesso = false;
$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $mysqli->begin_transaction();

        // Coletar dados do formulário
        $nome = trim($_POST['nome']);
        $codigo_barras = trim($_POST['codigo_barras'] ?? '');
        $descricao = trim($_POST['descricao'] ?? '');
        $categoria_id = $_POST['categoria_id'] ?: NULL;
        $fornecedor_id = $_POST['fornecedor_id'] ?: NULL;
        
        // Preços
        $preco_custo = floatval(str_replace(['.', ','], ['', '.'], $_POST['preco_custo']));
        $preco_venda = floatval(str_replace(['.', ','], ['', '.'], $_POST['preco_venda']));
        
        // Estoque
        $estoque_atual = floatval($_POST['estoque_atual'] ?? 0);
        $estoque_minimo = floatval($_POST['estoque_minimo'] ?? 0);
        
        // Tributação
        $ncm = trim($_POST['ncm'] ?? '');
        $cest = trim($_POST['cest'] ?? '');
        $origem = $_POST['origem'] ?? '0';
        
        // Status
        $ativo = isset($_POST['ativo']) ? 1 : 0;
        $controla_estoque = isset($_POST['controla_estoque']) ? 1 : 0;

        // Validações
        if (empty($nome)) {
            throw new Exception("O nome do produto é obrigatório.");
        }

        if ($preco_custo <= 0) {
            throw new Exception("O preço de custo deve ser maior que zero.");
        }

        if ($preco_venda <= 0) {
            throw new Exception("O preço de venda deve ser maior que zero.");
        }

        if ($preco_venda < $preco_custo) {
            throw new Exception("O preço de venda não pode ser menor que o preço de custo.");
        }

        // Verificar se código de barras já existe
        if (!empty($codigo_barras)) {
            $query = "SELECT id FROM produtos WHERE codigo_barras = ? AND ativo = TRUE";
            $stmt = $mysqli->prepare($query);
            $stmt->bind_param("s", $codigo_barras);
            $stmt->execute();
            
            if ($stmt->get_result()->num_rows > 0) {
                throw new Exception("Já existe um produto cadastrado com este código de barras.");
            }
        }

        // Calcular margem de lucro
        $margem_lucro = (($preco_venda - $preco_custo) / $preco_custo) * 100;
        $lucro_unitario = $preco_venda - $preco_custo;

        // Inserir produto
        $query = "INSERT INTO produtos (
                    nome, codigo_barras, descricao, categoria_id, fornecedor_id,
                    preco_custo, preco_venda, margem_lucro, lucro_unitario,
                    estoque_atual, estoque_minimo, ncm, cest, origem,
                    ativo, controla_estoque, usuario_cadastro
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $mysqli->prepare($query);
        $stmt->bind_param(
            "sssiiddddiisssiii", 
            $nome, $codigo_barras, $descricao, $categoria_id, $fornecedor_id,
            $preco_custo, $preco_venda, $margem_lucro, $lucro_unitario,
            $estoque_atual, $estoque_minimo, $ncm, $cest, $origem,
            $ativo, $controla_estoque, $_SESSION['usuario_id']
        );

        if (!$stmt->execute()) {
            throw new Exception("Erro ao cadastrar produto: " . $stmt->error);
        }

        $produto_id = $stmt->insert_id;

        // Registrar movimentação de estoque se houver estoque inicial
        if ($estoque_atual > 0) {
            $query = "INSERT INTO movimentacoes_estoque (
                        produto_id, tipo_movimentacao, quantidade, motivo,
                        usuario_id, data_movimentacao
                    ) VALUES (?, 'entrada', ?, 'Estoque inicial', ?, NOW())";
            
            $stmt = $mysqli->prepare($query);
            $stmt->bind_param("idi", $produto_id, $estoque_atual, $_SESSION['usuario_id']);
            $stmt->execute();
        }

        $mysqli->commit();
        $sucesso = true;
        
        // Redirecionar ou mostrar sucesso
        $_SESSION['sucesso'] = "Produto cadastrado com sucesso!";
        header("Location: estoque.php");
        exit();

    } catch (Exception $e) {
        $mysqli->rollback();
        $erro = $e->getMessage();
    }
}

// Gerar código de barras automático se não existir
function gerarCodigoBarras() {
    return '789' . str_pad(mt_rand(1, 999999999), 9, '0', STR_PAD_LEFT);
}
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cadastrar Produto - Sistema de Caixa</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="stylesheet" href="css/cadastrar_produto.css">
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="page-header">
            <div class="header-content">
                <h1><i class="fas fa-plus-circle"></i> Cadastrar Novo Produto</h1>
                <p class="page-subtitle">Adicione um novo produto ao catálogo do sistema</p>
            </div>
            <div class="header-actions">
                <a href="estoque.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Voltar ao Estoque
                </a>
                <button type="submit" form="formProduto" class="btn btn-primary">
                    <i class="fas fa-save"></i> Salvar Produto
                </button>
                <button type="button" class="btn btn-outline" onclick="limparFormulario()">
                    <i class="fas fa-eraser"></i> Limpar
                </button>
            </div>
        </div>

        <!-- Alertas -->
        <?php if ($erro): ?>
            <div class="alert alert-danger">
                <div class="alert-icon">
                    <i class="fas fa-exclamation-circle"></i>
                </div>
                <div class="alert-content">
                    <h4>Erro no Cadastro</h4>
                    <p><?= htmlspecialchars($erro) ?></p>
                </div>
                <button class="alert-close" onclick="this.parentElement.remove()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        <?php endif; ?>

        <?php if ($sucesso): ?>
            <div class="alert alert-success">
                <div class="alert-icon">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="alert-content">
                    <h4>Sucesso!</h4>
                    <p>Produto cadastrado com sucesso.</p>
                </div>
                <button class="alert-close" onclick="this.parentElement.remove()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        <?php endif; ?>

        <div class="content-grid">
            <!-- Formulário Principal -->
            <div class="form-section">
                <form id="formProduto" method="POST" class="product-form">
                    <div class="form-grid">
                        <!-- Informações Básicas -->
                        <div class="form-card">
                            <div class="card-header">
                                <h3><i class="fas fa-info-circle"></i> Informações Básicas</h3>
                            </div>
                            <div class="card-body">
                                <div class="form-row">
                                    <div class="form-group full-width">
                                        <label for="nome">Nome do Produto *</label>
                                        <input type="text" id="nome" name="nome" class="form-control" 
                                               value="<?= htmlspecialchars($_POST['nome'] ?? '') ?>" 
                                               required maxlength="255" placeholder="Digite o nome completo do produto">
                                        <div class="form-help">Nome completo do produto como será exibido no sistema</div>
                                    </div>
                                </div>

                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="codigo_barras">Código de Barras</label>
                                        <div class="input-with-action">
                                            <input type="text" id="codigo_barras" name="codigo_barras" 
                                                   class="form-control" maxlength="13"
                                                   value="<?= htmlspecialchars($_POST['codigo_barras'] ?? gerarCodigoBarras()) ?>"
                                                   placeholder="Código EAN-13">
                                            <button type="button" class="input-action" onclick="gerarCodigoBarras()" 
                                                    title="Gerar código aleatório">
                                                <i class="fas fa-sync-alt"></i>
                                            </button>
                                        </div>
                                        <div class="form-help">Código EAN-13 (opcional)</div>
                                    </div>

                                    <div class="form-group">
                                        <label for="categoria_id">Categoria</label>
                                        <select id="categoria_id" name="categoria_id" class="form-control">
                                            <option value="">Selecione uma categoria</option>
                                            <?php foreach ($categorias as $categoria): ?>
                                                <option value="<?= $categoria['id'] ?>" 
                                                    <?= ($_POST['categoria_id'] ?? '') == $categoria['id'] ? 'selected' : '' ?>
                                                    style="color: <?= $categoria['cor'] ?>;">
                                                    <?= htmlspecialchars($categoria['nome']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <div class="form-help">
                                            <a href="cadastrar_categoria.php" target="_blank" class="link-help">
                                                <i class="fas fa-plus"></i> Nova categoria
                                            </a>
                                        </div>
                                    </div>
                                </div>

                                <div class="form-row">
                                    <div class="form-group full-width">
                                        <label for="descricao">Descrição</label>
                                        <textarea id="descricao" name="descricao" class="form-control" 
                                                  rows="3" placeholder="Descrição detalhada do produto..."><?= htmlspecialchars($_POST['descricao'] ?? '') ?></textarea>
                                        <div class="form-help">Informações adicionais sobre o produto</div>
                                    </div>
                                </div>

                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="fornecedor_id">Fornecedor</label>
                                        <select id="fornecedor_id" name="fornecedor_id" class="form-control">
                                            <option value="">Selecione um fornecedor</option>
                                            <?php foreach ($fornecedores as $fornecedor): ?>
                                                <option value="<?= $fornecedor['id'] ?>" 
                                                    <?= ($_POST['fornecedor_id'] ?? '') == $fornecedor['id'] ? 'selected' : '' ?>>
                                                    <?= htmlspecialchars($fornecedor['nome']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <div class="form-help">
                                            <a href="cadastrar_fornecedor.php" target="_blank" class="link-help">
                                                <i class="fas fa-plus"></i> Novo fornecedor
                                            </a>
                                        </div>
                                    </div>

                                    <div class="form-group">
                                        <label for="origem">Origem do Produto</label>
                                        <select id="origem" name="origem" class="form-control">
                                            <option value="0" <?= ($_POST['origem'] ?? '0') == '0' ? 'selected' : '' ?>>0 - Nacional</option>
                                            <option value="1" <?= ($_POST['origem'] ?? '0') == '1' ? 'selected' : '' ?>>1 - Estrangeira - Importação direta</option>
                                            <option value="2" <?= ($_POST['origem'] ?? '0') == '2' ? 'selected' : '' ?>>2 - Estrangeira - Adquirida no mercado interno</option>
                                        </select>
                                        <div class="form-help">Origem para fins fiscais</div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Preços e Valores -->
                        <div class="form-card">
                            <div class="card-header">
                                <h3><i class="fas fa-tags"></i> Preços e Valores</h3>
                            </div>
                            <div class="card-body">
                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="preco_custo">Preço de Custo *</label>
                                        <div class="input-with-prefix">
                                            <span class="input-prefix">MZN</span>
                                            <input type="text" id="preco_custo" name="preco_custo" 
                                                   class="form-control money" 
                                                   value="<?= htmlspecialchars($_POST['preco_custo'] ?? '0,00') ?>" 
                                                   required>
                                        </div>
                                        <div class="form-help">Custo de aquisição do produto</div>
                                    </div>

                                    <div class="form-group">
                                        <label for="preco_venda">Preço de Venda *</label>
                                        <div class="input-with-prefix">
                                            <span class="input-prefix">MZN</span>
                                            <input type="text" id="preco_venda" name="preco_venda" 
                                                   class="form-control money" 
                                                   value="<?= htmlspecialchars($_POST['preco_venda'] ?? '0,00') ?>" 
                                                   required>
                                        </div>
                                        <div class="form-help">Preço de venda ao consumidor</div>
                                    </div>

                                    <div class="form-group">
                                        <label>Margem de Lucro</label>
                                        <div class="calculated-value">
                                            <span id="margem_lucro">0,00%</span>
                                        </div>
                                        <div class="form-help">Calculada automaticamente</div>
                                    </div>
                                </div>

                                <div class="form-row">
                                    <div class="form-group">
                                        <label>Lucro Unitário</label>
                                        <div class="calculated-value">
                                            <span id="lucro_unitario">MZN 0,00</span>
                                        </div>
                                        <div class="form-help">Diferença entre venda e custo</div>
                                    </div>

                                    <div class="form-group">
                                        <label for="markup">Markup Desejado</label>
                                        <div class="input-with-suffix">
                                            <input type="number" id="markup" class="form-control" 
                                                   min="0" max="1000" step="0.1" value="50">
                                            <span class="input-suffix">%</span>
                                        </div>
                                        <div class="form-help">
                                            <button type="button" class="btn-link" onclick="aplicarMarkup()">
                                                Aplicar ao preço de venda
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Estoque -->
                        <div class="form-card">
                            <div class="card-header">
                                <h3><i class="fas fa-boxes"></i> Controle de Estoque</h3>
                            </div>
                            <div class="card-body">
                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="estoque_atual">Estoque Atual</label>
                                        <input type="number" id="estoque_atual" name="estoque_atual" 
                                               class="form-control" min="0" step="0.001"
                                               value="<?= htmlspecialchars($_POST['estoque_atual'] ?? '0') ?>">
                                        <div class="form-help">Quantidade inicial em estoque</div>
                                    </div>

                                    <div class="form-group">
                                        <label for="estoque_minimo">Estoque Mínimo</label>
                                        <input type="number" id="estoque_minimo" name="estoque_minimo" 
                                               class="form-control" min="0" step="0.001"
                                               value="<?= htmlspecialchars($_POST['estoque_minimo'] ?? '0') ?>">
                                        <div class="form-help">Alerta quando estoque chegar neste nível</div>
                                    </div>
                                </div>

                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="ncm">NCM</label>
                                        <input type="text" id="ncm" name="ncm" class="form-control" 
                                               maxlength="8" placeholder="Código NCM"
                                               value="<?= htmlspecialchars($_POST['ncm'] ?? '') ?>">
                                        <div class="form-help">Código da Nomenclatura Comum do Mercosul</div>
                                    </div>

                                    <div class="form-group">
                                        <label for="cest">CEST</label>
                                        <input type="text" id="cest" name="cest" class="form-control" 
                                               maxlength="7" placeholder="Código CEST"
                                               value="<?= htmlspecialchars($_POST['cest'] ?? '') ?>">
                                        <div class="form-help">Código Especificador da Substituição Tributária</div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Configurações -->
                        <div class="form-card">
                            <div class="card-header">
                                <h3><i class="fas fa-cog"></i> Configurações</h3>
                            </div>
                            <div class="card-body">
                                <div class="settings-grid">
                                    <div class="setting-item">
                                        <label class="checkbox-label">
                                            <input type="checkbox" name="ativo" value="1" 
                                                   <?= isset($_POST['ativo']) ? 'checked' : 'checked' ?>>
                                            <span class="checkmark"></span>
                                            <div class="setting-content">
                                                <strong>Produto Ativo</strong>
                                                <span>Produto visível e disponível para venda</span>
                                            </div>
                                        </label>
                                    </div>

                                    <div class="setting-item">
                                        <label class="checkbox-label">
                                            <input type="checkbox" name="controla_estoque" value="1" 
                                                   <?= isset($_POST['controla_estoque']) ? 'checked' : 'checked' ?>>
                                            <span class="checkmark"></span>
                                            <div class="setting-content">
                                                <strong>Controlar Estoque</strong>
                                                <span>Controle automático de entrada e saída</span>
                                            </div>
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Sidebar com Preview e Informações -->
            <div class="sidebar-section">
                <!-- Preview do Produto -->
                <div class="preview-card">
                    <div class="preview-header">
                        <h4><i class="fas fa-eye"></i> Prévia do Produto</h4>
                    </div>
                    <div class="preview-body">
                        <div class="product-preview">
                            <div class="preview-image">
                                <i class="fas fa-box"></i>
                            </div>
                            <div class="preview-info">
                                <h5 id="preview-nome">Nome do Produto</h5>
                                <div class="preview-price" id="preview-preco">MZN 0,00</div>
                                <div class="preview-stock" id="preview-estoque">Estoque: 0 unidades</div>
                                <div class="preview-status">
                                    <span class="status-badge active" id="preview-status">Ativo</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Análise de Rentabilidade -->
                <div class="analysis-card">
                    <div class="analysis-header">
                        <h4><i class="fas fa-chart-line"></i> Análise de Rentabilidade</h4>
                    </div>
                    <div class="analysis-body">
                        <div class="analysis-item">
                            <div class="analysis-label">Margem de Lucro</div>
                            <div class="analysis-value" id="analysis-margem">0%</div>
                        </div>
                        <div class="analysis-item">
                            <div class="analysis-label">Lucro por Unidade</div>
                            <div class="analysis-value" id="analysis-lucro">MZN 0,00</div>
                        </div>
                        <div class="analysis-item">
                            <div class="analysis-label">Rentabilidade</div>
                            <div class="analysis-value">
                                <span id="analysis-rentabilidade" class="rating">-</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Gráfico de Margem -->
                <div class="chart-card">
                    <div class="chart-header">
                        <h4><i class="fas fa-chart-pie"></i> Distribuição de Valor</h4>
                    </div>
                    <div class="chart-container">
                        <canvas id="valorChart"></canvas>
                    </div>
                </div>

                <!-- Dicas Rápidas -->
                <div class="tips-card">
                    <div class="tips-header">
                        <h4><i class="fas fa-lightbulb"></i> Dicas</h4>
                    </div>
                    <div class="tips-body">
                        <div class="tip-item">
                            <i class="fas fa-info-circle"></i>
                            <span>Preencha o código de barras para agilizar as vendas</span>
                        </div>
                        <div class="tip-item">
                            <i class="fas fa-exclamation-triangle"></i>
                            <span>Defina um estoque mínimo para receber alertas</span>
                        </div>
                        <div class="tip-item">
                            <i class="fas fa-chart-line"></i>
                            <span>Mantenha a margem de lucro acima de 30%</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="js/cadastrar_produto.js"></script>
    <script>
        // Inicializar gráfico
        document.addEventListener('DOMContentLoaded', function() {
            inicializarGraficoValor();
            atualizarPreview();
            atualizarCalculos();
        });

        function inicializarGraficoValor() {
            const ctx = document.getElementById('valorChart').getContext('2d');
            window.valorChart = new Chart(ctx, {
                type: 'doughnut',
                data: {
                    labels: ['Custo', 'Lucro'],
                    datasets: [{
                        data: [100, 0],
                        backgroundColor: ['#ea4335', '#34a853'],
                        borderWidth: 2,
                        borderColor: '#ffffff'
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: {
                            position: 'bottom'
                        },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    const label = context.label || '';
                                    const value = context.parsed;
                                    return `${label}: ${value}%`;
                                }
                            }
                        }
                    },
                    cutout: '70%'
                }
            });
        }

        function atualizarGraficoValor(custo, lucro) {
            if (window.valorChart) {
                const total = custo + lucro;
                const percentualCusto = total > 0 ? (custo / total) * 100 : 100;
                const percentualLucro = total > 0 ? (lucro / total) * 100 : 0;

                window.valorChart.data.datasets[0].data = [percentualCusto, percentualLucro];
                window.valorChart.update();
            }
        }
    </script>
</body>
</html>