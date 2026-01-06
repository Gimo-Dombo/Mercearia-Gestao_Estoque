<?php
session_start();
require 'db.php';
require 'auth.php';

// Verificar se o usuário é admin
if ($_SESSION['nivel_acesso'] !== 'admin') {
    header("Location: acesso_negado.php");
    exit();
}

// Processar ações
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['adicionar_promocao'])) {
        $titulo = $mysqli->real_escape_string($_POST['titulo']);
        $descricao = $mysqli->real_escape_string($_POST['descricao'] ?? '');
        $desconto_percentual = floatval($_POST['desconto_percentual']);
        $data_inicio = $mysqli->real_escape_string($_POST['data_inicio']);
        $data_fim = $mysqli->real_escape_string($_POST['data_fim']);
        $produto_id = intval($_POST['produto_id']);
        
        // Verificar datas
        if (strtotime($data_inicio) >= strtotime($data_fim)) {
            $erro = "A data de início deve ser anterior à data de fim.";
        } else {
            $mysqli->query("
                INSERT INTO promocoes (titulo, descricao, desconto_percentual, data_inicio, data_fim, produto_id)
                VALUES ('$titulo', '$descricao', $desconto_percentual, '$data_inicio', '$data_fim', $produto_id)
            ");
            
            // Atualizar o produto com a promoção
            $promocao_id = $mysqli->insert_id;
            $mysqli->query("UPDATE produtos SET promocao_id = $promocao_id WHERE id = $produto_id");
            
            $sucesso = "Promoção adicionada com sucesso!";
        }
        
    } elseif (isset($_POST['editar_promocao'])) {
        $promocao_id = intval($_POST['promocao_id']);
        $titulo = $mysqli->real_escape_string($_POST['titulo']);
        $descricao = $mysqli->real_escape_string($_POST['descricao'] ?? '');
        $desconto_percentual = floatval($_POST['desconto_percentual']);
        $data_inicio = $mysqli->real_escape_string($_POST['data_inicio']);
        $data_fim = $mysqli->real_escape_string($_POST['data_fim']);
        $ativo = isset($_POST['ativo']) ? 1 : 0;
        
        // Verificar datas
        if (strtotime($data_inicio) >= strtotime($data_fim)) {
            $erro = "A data de início deve ser anterior à data de fim.";
        } else {
            $mysqli->query("
                UPDATE promocoes 
                SET titulo = '$titulo', descricao = '$descricao', 
                    desconto_percentual = $desconto_percentual, data_inicio = '$data_inicio', 
                    data_fim = '$data_fim', ativo = $ativo
                WHERE id = $promocao_id
            ");
            $sucesso = "Promoção atualizada com sucesso!";
        }
        
    } elseif (isset($_POST['excluir_promocao'])) {
        $promocao_id = intval($_POST['promocao_id']);
        
        // Remover referência da promoção nos produtos
        $mysqli->query("UPDATE produtos SET promocao_id = NULL WHERE promocao_id = $promocao_id");
        
        // Excluir promoção
        $mysqli->query("DELETE FROM promocoes WHERE id = $promocao_id");
        
        $sucesso = "Promoção excluída com sucesso!";
    }
}

// Obter promoções com informações do produto
$promocoes = $mysqli->query("
    SELECT pr.*, p.nome as produto_nome, p.preco_venda as produto_preco,
           CASE 
               WHEN CURDATE() BETWEEN pr.data_inicio AND pr.data_fim AND pr.ativo = 1 THEN 'ativa'
               WHEN CURDATE() < pr.data_inicio THEN 'agendada'
               WHEN CURDATE() > pr.data_fim THEN 'expirada'
               ELSE 'inativa'
           END as status_atual
    FROM promocoes pr
    LEFT JOIN produtos p ON pr.produto_id = p.id
    ORDER BY pr.data_inicio DESC, pr.data_fim DESC
")->fetch_all(MYSQLI_ASSOC);

// Obter produtos para o formulário
$produtos = $mysqli->query("
    SELECT id, nome, preco_venda as preco 
    FROM produtos 
    WHERE ativo = 1 AND promocao_id IS NULL
    ORDER BY nome
")->fetch_all(MYSQLI_ASSOC);

// Estatísticas
$estatisticas = $mysqli->query("
    SELECT 
        COUNT(*) as total_promocoes,
        SUM(CASE WHEN CURDATE() BETWEEN data_inicio AND data_fim AND ativo = 1 THEN 1 ELSE 0 END) as promocoes_ativas,
        SUM(CASE WHEN CURDATE() < data_inicio THEN 1 ELSE 0 END) as promocoes_agendadas,
        SUM(CASE WHEN CURDATE() > data_fim THEN 1 ELSE 0 END) as promocoes_expiradas
    FROM promocoes
")->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestão de Promoções - Sistema Mercearia</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/promocoes.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <?php include 'includes/header_admin.php'; ?>

    <div class="container">
        <div class="page-header">
            <h1><i class="fas fa-percentage"></i> Gestão de Promoções</h1>
            <p>Crie e gerencie promoções para seus produtos</p>
        </div>

        <?php if (isset($sucesso)): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i> <?= $sucesso ?>
        </div>
        <?php endif; ?>

        <?php if (isset($erro)): ?>
        <div class="alert alert-danger">
            <i class="fas fa-exclamation-circle"></i> <?= $erro ?>
        </div>
        <?php endif; ?>

        <!-- Estatísticas -->
        <div class="stats-cards">
            <div class="stat-card">
                <div class="stat-icon total">
                    <i class="fas fa-percentage"></i>
                </div>
                <div class="stat-content">
                    <h3><?= $estatisticas['total_promocoes'] ?></h3>
                    <p>Total de Promoções</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon active">
                    <i class="fas fa-bolt"></i>
                </div>
                <div class="stat-content">
                    <h3><?= $estatisticas['promocoes_ativas'] ?></h3>
                    <p>Ativas Agora</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon scheduled">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="stat-content">
                    <h3><?= $estatisticas['promocoes_agendadas'] ?></h3>
                    <p>Agendadas</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon expired">
                    <i class="fas fa-history"></i>
                </div>
                <div class="stat-content">
                    <h3><?= $estatisticas['promocoes_expiradas'] ?></h3>
                    <p>Expiradas</p>
                </div>
            </div>
        </div>

        <div class="content-header">
            <div class="header-actions">
                <button class="btn btn-primary" onclick="abrirModalAdicionar()">
                    <i class="fas fa-plus"></i> Nova Promoção
                </button>
            </div>
        </div>

        <!-- Lista de Promoções -->
        <div class="promocoes-container">
            <?php if (empty($promocoes)): ?>
            <div class="empty-state">
                <i class="fas fa-percentage"></i>
                <h3>Nenhuma promoção encontrada</h3>
                <p>Comece criando sua primeira promoção.</p>
            </div>
            <?php else: ?>
            <div class="promocoes-grid">
                <?php foreach ($promocoes as $promocao): 
                    $preco_com_desconto = $promocao['produto_preco'] * (1 - $promocao['desconto_percentual']/100);
                ?>
                <div class="promocao-card status-<?= $promocao['status_atual'] ?>">
                    <div class="promocao-header">
                        <h3><?= htmlspecialchars($promocao['titulo']) ?></h3>
                        <span class="status-badge status-<?= $promocao['status_atual'] ?>">
                            <?= ucfirst($promocao['status_atual']) ?>
                        </span>
                    </div>
                    
                    <div class="promocao-product">
                        <strong>Produto:</strong> <?= $promocao['produto_nome'] ?>
                    </div>
                    
                    <div class="promocao-pricing">
                        <div class="original-price">
                            <?= number_format($promocao['produto_preco'], 2, ',', '.') ?> MZN
                        </div>
                        <div class="discount-price">
                            <?= number_format($preco_com_desconto, 2, ',', '.') ?> MZN
                        </div>
                        <div class="discount-badge">
                            -<?= $promocao['desconto_percentual'] ?>%
                        </div>
                    </div>
                    
                    <?php if ($promocao['descricao']): ?>
                    <p class="promocao-description"><?= htmlspecialchars($promocao['descricao']) ?></p>
                    <?php endif; ?>
                    
                    <div class="promocao-dates">
                        <div class="date-item">
                            <i class="fas fa-play-circle"></i>
                            <span>Início: <?= date('d/m/Y', strtotime($promocao['data_inicio'])) ?></span>
                        </div>
                        <div class="date-item">
                            <i class="fas fa-stop-circle"></i>
                            <span>Fim: <?= date('d/m/Y', strtotime($promocao['data_fim'])) ?></span>
                        </div>
                    </div>
                    
                    <div class="promocao-actions">
                        <button class="btn btn-sm btn-outline" onclick="editarPromocao(<?= $promocao['id'] ?>)">
                            <i class="fas fa-edit"></i> Editar
                        </button>
                        <button class="btn btn-sm btn-danger" onclick="excluirPromocao(<?= $promocao['id'] ?>)">
                            <i class="fas fa-trash"></i> Excluir
                        </button>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Modal Adicionar/Editar Promoção -->
    <div id="modalPromocao" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 id="modalTitle">Adicionar Nova Promoção</h3>
                <span class="close">&times;</span>
            </div>
            <form method="POST" id="formPromocao">
                <input type="hidden" id="promocao_id" name="promocao_id">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="titulo">Título da Promoção *</label>
                        <input type="text" id="titulo" name="titulo" required 
                               placeholder="Ex: Promoção de Verão, Desconto Relâmpago">
                    </div>
                    
                    <div class="form-group">
                        <label for="descricao">Descrição (Opcional)</label>
                        <textarea id="descricao" name="descricao" 
                                  placeholder="Descrição detalhada da promoção..." 
                                  rows="3"></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="produto_id">Produto *</label>
                        <select id="produto_id" name="produto_id" required>
                            <option value="">Selecionar produto</option>
                            <?php foreach ($produtos as $produto): ?>
                            <option value="<?= $produto['id'] ?>" data-preco="<?= $produto['preco'] ?>">
                                <?= htmlspecialchars($produto['nome']) ?> - <?= number_format($produto['preco'], 2, ',', '.') ?> MZN
                            </option>
                            <?php endforeach; ?>
                        </select>
                        <small>Nota: Apenas produtos sem promoção ativa são mostrados</small>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="desconto_percentual">Desconto (%) *</label>
                            <input type="number" id="desconto_percentual" name="desconto_percentual" 
                                   min="1" max="90" required 
                                   placeholder="Ex: 10, 20, 30">
                            <small>Máximo: 90%</small>
                        </div>
                        <div class="form-group">
                            <label>Preço com Desconto</label>
                            <div id="preco_com_desconto" class="discount-preview">
                                Selecione um produto e insira o desconto
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="data_inicio">Data de Início *</label>
                            <input type="date" id="data_inicio" name="data_inicio" required 
                                   min="<?= date('Y-m-d') ?>">
                        </div>
                        <div class="form-group">
                            <label for="data_fim">Data de Fim *</label>
                            <input type="date" id="data_fim" name="data_fim" required 
                                   min="<?= date('Y-m-d') ?>">
                        </div>
                    </div>
                    
                    <div class="form-group" id="ativoField" style="display: none;">
                        <label class="checkbox-label">
                            <input type="checkbox" id="ativo" name="ativo" value="1" checked>
                            <span class="checkmark"></span>
                            Promoção ativa
                        </label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="fecharModal()">Cancelar</button>
                    <button type="submit" class="btn btn-primary" name="adicionar_promocao" id="submitBtn">
                        Adicionar Promoção
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal de Confirmação de Exclusão -->
    <div id="modalConfirmar" class="modal">
        <div class="modal-content confirm-modal">
            <div class="modal-header">
                <h3>Confirmar Exclusão</h3>
            </div>
            <div class="modal-body">
                <p>Tem certeza que deseja excluir esta promoção?</p>
                <p class="warning-text">Esta ação não pode ser desfeita.</p>
            </div>
            <div class="modal-footer">
                <form method="POST" id="formExcluir">
                    <input type="hidden" id="excluir_promocao_id" name="promocao_id">
                    <button type="button" class="btn btn-secondary" onclick="fecharModalConfirmar()">Cancelar</button>
                    <button type="submit" class="btn btn-danger" name="excluir_promocao">Excluir</button>
                </form>
            </div>
        </div>
    </div>

    <script>
        // Calcular preço com desconto
        function calcularPrecoComDesconto() {
            const produtoSelect = document.getElementById('produto_id');
            const descontoInput = document.getElementById('desconto_percentual');
            const preview = document.getElementById('preco_com_desconto');
            
            if (produtoSelect.value && descontoInput.value) {
                const precoOriginal = parseFloat(produtoSelect.selectedOptions[0].getAttribute('data-preco'));
                const desconto = parseFloat(descontoInput.value);
                const precoComDesconto = precoOriginal * (1 - desconto/100);
                
                preview.innerHTML = `
                    <strong>${precoComDesconto.toFixed(2)} MZN</strong>
                    <small>De: ${precoOriginal.toFixed(2)} MZN</small>
                `;
            }
        }

        document.getElementById('produto_id').addEventListener('change', calcularPrecoComDesconto);
        document.getElementById('desconto_percentual').addEventListener('input', calcularPrecoComDesconto);

        function abrirModalAdicionar() {
            document.getElementById('modalTitle').textContent = 'Adicionar Nova Promoção';
            document.getElementById('submitBtn').textContent = 'Adicionar Promoção';
            document.getElementById('submitBtn').name = 'adicionar_promocao';
            document.getElementById('formPromocao').reset();
            document.getElementById('promocao_id').value = '';
            document.getElementById('preco_com_desconto').innerHTML = 'Selecione um produto e insira o desconto';
            document.getElementById('ativoField').style.display = 'none';
            document.getElementById('modalPromocao').style.display = 'block';
        }

        function editarPromocao(promocaoId) {
            fetch(`ajax_detalhes_promocao.php?id=${promocaoId}`)
                .then(response => response.json())
                .then(promocao => {
                    document.getElementById('modalTitle').textContent = 'Editar Promoção';
                    document.getElementById('submitBtn').textContent = 'Atualizar Promoção';
                    document.getElementById('submitBtn').name = 'editar_promocao';
                    document.getElementById('promocao_id').value = promocao.id;
                    document.getElementById('titulo').value = promocao.titulo;
                    document.getElementById('descricao').value = promocao.descricao || '';
                    document.getElementById('desconto_percentual').value = promocao.desconto_percentual;
                    document.getElementById('data_inicio').value = promocao.data_inicio;
                    document.getElementById('data_fim').value = promocao.data_fim;
                    document.getElementById('ativo').checked = promocao.ativo == 1;
                    document.getElementById('ativoField').style.display = 'block';
                    
                    // Calcular e mostrar preço com desconto
                    calcularPrecoComDesconto();
                    
                    document.getElementById('modalPromocao').style.display = 'block';
                })
                .catch(error => {
                    console.error('Erro:', error);
                    alert('Erro ao carregar dados da promoção');
                });
        }

        function excluirPromocao(promocaoId) {
            document.getElementById('excluir_promocao_id').value = promocaoId;
            document.getElementById('modalConfirmar').style.display = 'block';
        }

        function fecharModal() {
            document.getElementById('modalPromocao').style.display = 'none';
        }

        function fecharModalConfirmar() {
            document.getElementById('modalConfirmar').style.display = 'none';
        }

        // Fechar modais ao clicar fora
        window.addEventListener('click', function(event) {
            const modalPromocao = document.getElementById('modalPromocao');
            const modalConfirmar = document.getElementById('modalConfirmar');
            
            if (event.target === modalPromocao) {
                modalPromocao.style.display = 'none';
            }
            if (event.target === modalConfirmar) {
                modalConfirmar.style.display = 'none';
            }
        });

        // Validar datas
        document.getElementById('data_inicio').addEventListener('change', function() {
            const dataFim = document.getElementById('data_fim');
            if (this.value) {
                dataFim.min = this.value;
            }
        });
    </script>
</body>
</html>