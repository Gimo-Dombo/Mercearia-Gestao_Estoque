<?php
session_start();
require 'db.php';
require 'auth.php';

// Verificar se o usuário é funcionário
if (!in_array($_SESSION['nivel_acesso'], ['admin', 'funcionario'])) {
    header("Location: acesso_negado.php");
    exit();
}

// Configurações
date_default_timezone_set('Africa/Maputo');

// Obter mesas
$mesas = $mysqli->query("
    SELECT m.*, 
           (SELECT COUNT(*) FROM pedidos p WHERE p.mesa_id = m.id AND p.status = 'ativo') as pedidos_ativos
    FROM mesas m 
    ORDER BY m.numero
")->fetch_all(MYSQLI_ASSOC);

// Obter categorias de produtos
$categorias = $mysqli->query("SELECT * FROM categorias WHERE ativo = 1")->fetch_all(MYSQLI_ASSOC);

// Processar ações
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['criar_pedido'])) {
        $mesa_id = intval($_POST['mesa_id']);
        $cliente_nome = $mysqli->real_escape_string($_POST['cliente_nome']);
        $observacoes = $mysqli->real_escape_string($_POST['observacoes']);
        $funcionario_id = $_SESSION['usuario_id'];
        
        // Criar pedido
        $mysqli->query("
            INSERT INTO pedidos (mesa_id, cliente_nome, observacoes, funcionario_id, status)
            VALUES ($mesa_id, '$cliente_nome', '$observacoes', $funcionario_id, 'ativo')
        ");
        
        $pedido_id = $mysqli->insert_id;
        $sucesso = "Pedido #$pedido_id criado com sucesso para a Mesa $mesa_id";
        
    } elseif (isset($_POST['adicionar_item'])) {
        $pedido_id = intval($_POST['pedido_id']);
        $produto_id = intval($_POST['produto_id']);
        $quantidade = intval($_POST['quantidade']);
        $observacoes = $mysqli->real_escape_string($_POST['observacoes_item']);
        
        // Verificar produto
        $produto = $mysqli->query("SELECT * FROM produtos WHERE id = $produto_id")->fetch_assoc();
        
        if ($produto) {
            $mysqli->query("
                INSERT INTO itens_pedido (pedido_id, produto_id, quantidade, preco_unitario, observacoes)
                VALUES ($pedido_id, $produto_id, $quantidade, {$produto['preco']}, '$observacoes')
            ");
            
            $sucesso = "Item adicionado ao pedido #$pedido_id";
        }
        
    } elseif (isset($_POST['finalizar_pedido'])) {
        $pedido_id = intval($_POST['pedido_id']);
        
        // Calcular total
        $total = $mysqli->query("
            SELECT SUM(quantidade * preco_unitario) as total 
            FROM itens_pedido 
            WHERE pedido_id = $pedido_id
        ")->fetch_assoc()['total'];
        
        // Criar venda
        $mysqli->query("
            INSERT INTO vendas (pedido_id, total, usuario_id, status)
            VALUES ($pedido_id, $total, {$_SESSION['usuario_id']}, 'pendente')
        ");
        
        $venda_id = $mysqli->insert_id;
        
        // Atualizar status do pedido
        $mysqli->query("UPDATE pedidos SET status = 'finalizado' WHERE id = $pedido_id");
        
        $sucesso = "Pedido #$pedido_id finalizado. Venda #$venda_id criada para pagamento.";
    }
}

// Obter pedidos ativos
$pedidos_ativos = $mysqli->query("
    SELECT p.*, m.numero as mesa_numero, u.nome as funcionario_nome,
           (SELECT SUM(ip.quantidade * ip.preco_unitario) FROM itens_pedido ip WHERE ip.pedido_id = p.id) as total
    FROM pedidos p
    JOIN mesas m ON p.mesa_id = m.id
    JOIN usuarios u ON p.funcionario_id = u.id
    WHERE p.status = 'ativo'
    ORDER BY p.data_criacao DESC
")->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestão de Mesas - Sistema Mercearia</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/dashboard_funcionario.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <?php include 'includes/header_funcionario.php'; ?>

    <div class="container">
        <div class="page-header">
            <h1><i class="fas fa-concierge-bell"></i> Gestão de Mesas</h1>
            <p>Bem-vindo, <?= htmlspecialchars($_SESSION['nome']) ?></p>
        </div>

        <?php if (isset($sucesso)): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i> <?= $sucesso ?>
        </div>
        <?php endif; ?>

        <div class="dashboard-layout">
            <!-- Sidebar de Mesas -->
            <div class="mesas-sidebar">
                <div class="sidebar-header">
                    <h3><i class="fas fa-chair"></i> Mesas</h3>
                    <button class="btn btn-primary" onclick="abrirModalCriarPedido()">
                        <i class="fas fa-plus"></i> Novo Pedido
                    </button>
                </div>
                
                <div class="mesas-grid">
                    <?php foreach ($mesas as $mesa): ?>
                    <div class="mesa-card <?= $mesa['pedidos_ativos'] > 0 ? 'ocupada' : 'disponivel' ?>" 
                         onclick="selecionarMesa(<?= $mesa['id'] ?>)"
                         data-mesa-id="<?= $mesa['id'] ?>">
                        <div class="mesa-status"></div>
                        <div class="mesa-info">
                            <h4>Mesa <?= $mesa['numero'] ?></h4>
                            <p>Capacidade: <?= $mesa['capacidade'] ?> pessoas</p>
                            <?php if ($mesa['pedidos_ativos'] > 0): ?>
                            <span class="mesa-pedidos"><?= $mesa['pedidos_ativos'] ?> pedido(s)</span>
                            <?php endif; ?>
                        </div>
                        <div class="mesa-actions">
                            <?php if ($mesa['pedidos_ativos'] > 0): ?>
                            <i class="fas fa-utensils"></i>
                            <?php else: ?>
                            <i class="fas fa-circle"></i>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Área Principal -->
            <div class="main-content">
                <!-- Pedidos Ativos -->
                <div class="pedidos-section">
                    <div class="section-header">
                        <h3><i class="fas fa-list"></i> Pedidos Ativos</h3>
                        <div class="section-stats">
                            <span class="stat-badge"><?= count($pedidos_ativos) ?> ativos</span>
                        </div>
                    </div>

                    <div class="pedidos-grid">
                        <?php foreach ($pedidos_ativos as $pedido): ?>
                        <div class="pedido-card" data-pedido-id="<?= $pedido['id'] ?>">
                            <div class="pedido-header">
                                <div class="pedido-info">
                                    <h4>Pedido #<?= $pedido['id'] ?></h4>
                                    <span class="pedido-mesa">Mesa <?= $pedido['mesa_numero'] ?></span>
                                </div>
                                <div class="pedido-meta">
                                    <span class="pedido-total"><?= number_format($pedido['total'], 2, ',', '.') ?> MZN</span>
                                    <span class="pedido-tempo"><?= date('H:i', strtotime($pedido['data_criacao'])) ?></span>
                                </div>
                            </div>
                            
                            <div class="pedido-cliente">
                                <i class="fas fa-user"></i>
                                <?= htmlspecialchars($pedido['cliente_nome']) ?>
                            </div>
                            
                            <?php if ($pedido['observacoes']): ?>
                            <div class="pedido-observacoes">
                                <strong>Observações:</strong> <?= htmlspecialchars($pedido['observacoes']) ?>
                            </div>
                            <?php endif; ?>
                            
                            <div class="pedido-itens">
                                <h5>Itens do Pedido:</h5>
                                <?php
                                $itens = $mysqli->query("
                                    SELECT ip.*, p.nome as produto_nome 
                                    FROM itens_pedido ip 
                                    JOIN produtos p ON ip.produto_id = p.id 
                                    WHERE ip.pedido_id = {$pedido['id']}
                                ")->fetch_all(MYSQLI_ASSOC);
                                ?>
                                <ul>
                                    <?php foreach ($itens as $item): ?>
                                    <li>
                                        <span class="item-quantidade"><?= $item['quantidade'] ?>x</span>
                                        <span class="item-nome"><?= htmlspecialchars($item['produto_nome']) ?></span>
                                        <span class="item-preco"><?= number_format($item['preco_unitario'] * $item['quantidade'], 2, ',', '.') ?> MZN</span>
                                        <?php if ($item['observacoes']): ?>
                                        <span class="item-obs">(<?= htmlspecialchars($item['observacoes']) ?>)</span>
                                        <?php endif; ?>
                                    </li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                            
                            <div class="pedido-actions">
                                <button class="btn btn-success" onclick="adicionarItemPedido(<?= $pedido['id'] ?>)">
                                    <i class="fas fa-plus"></i> Adicionar Item
                                </button>
                                <button class="btn btn-primary" onclick="finalizarPedido(<?= $pedido['id'] ?>)">
                                    <i class="fas fa-cash-register"></i> Finalizar Pedido
                                </button>
                                <button class="btn btn-outline" onclick="imprimirComanda(<?= $pedido['id'] ?>)">
                                    <i class="fas fa-print"></i> Imprimir
                                </button>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        
                        <?php if (empty($pedidos_ativos)): ?>
                        <div class="empty-state">
                            <i class="fas fa-concierge-bell"></i>
                            <h4>Nenhum pedido ativo</h4>
                            <p>Clique em "Novo Pedido" para começar</p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Cardápio Rápido -->
                <div class="cardapio-section">
                    <div class="section-header">
                        <h3><i class="fas fa-utensils"></i> Cardápio Rápido</h3>
                    </div>
                    
                    <div class="categorias-tabs">
                        <?php foreach ($categorias as $categoria): ?>
                        <button class="tab-btn <?= $categoria['id'] == 1 ? 'active' : '' ?>" 
                                data-categoria="<?= $categoria['id'] ?>">
                            <?= htmlspecialchars($categoria['nome']) ?>
                        </button>
                        <?php endforeach; ?>
                    </div>
                    
                    <div class="produtos-grid">
                        <?php
                        $produtos = $mysqli->query("
                            SELECT p.*, c.nome as categoria_nome
                            FROM produtos p
                            JOIN categorias c ON p.categoria_id = c.id
                            WHERE p.ativo = 1
                            ORDER BY c.nome, p.nome
                        ")->fetch_all(MYSQLI_ASSOC);
                        
                        foreach ($produtos as $produto):
                        ?>
                        <div class="produto-card" data-categoria="<?= $produto['categoria_id'] ?>">
                            <div class="produto-image">
                                <img src="<?= $produto['imagem'] ?: 'images/produto-sem-imagem.jpg' ?>" 
                                     alt="<?= htmlspecialchars($produto['nome']) ?>">
                            </div>
                            <div class="produto-info">
                                <h5><?= htmlspecialchars($produto['nome']) ?></h5>
                                <p class="produto-descricao"><?= htmlspecialchars(substr($produto['descricao'], 0, 60)) ?>...</p>
                                <div class="produto-preco">
                                    <?= number_format($produto['preco'], 2, ',', '.') ?> MZN
                                </div>
                            </div>
                            <button class="btn btn-sm btn-primary" 
                                    onclick="adicionarItemRapido(<?= $produto['id'] ?>, '<?= htmlspecialchars($produto['nome']) ?>')">
                                <i class="fas fa-plus"></i>
                            </button>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Criar Pedido -->
    <div id="modalCriarPedido" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Novo Pedido</h3>
                <span class="close">&times;</span>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="mesa_id">Mesa *</label>
                        <select id="mesa_id" name="mesa_id" required>
                            <option value="">Selecionar Mesa</option>
                            <?php foreach ($mesas as $mesa): ?>
                            <?php if ($mesa['pedidos_ativos'] == 0): ?>
                            <option value="<?= $mesa['id'] ?>">Mesa <?= $mesa['numero'] ?> (<?= $mesa['capacidade'] ?> lugares)</option>
                            <?php endif; ?>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="cliente_nome">Nome do Cliente *</label>
                        <input type="text" id="cliente_nome" name="cliente_nome" required 
                               placeholder="Nome do cliente ou 'Consumidor Final'">
                    </div>
                    <div class="form-group">
                        <label for="observacoes">Observações</label>
                        <textarea id="observacoes" name="observacoes" 
                                  placeholder="Observações especiais..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="fecharModal('modalCriarPedido')">Cancelar</button>
                    <button type="submit" name="criar_pedido" class="btn btn-primary">Criar Pedido</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Adicionar Item -->
    <div id="modalAdicionarItem" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Adicionar Item ao Pedido</h3>
                <span class="close">&times;</span>
            </div>
            <form method="POST">
                <input type="hidden" id="pedido_id_item" name="pedido_id">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="produto_id">Produto *</label>
                        <select id="produto_id" name="produto_id" required>
                            <option value="">Selecionar Produto</option>
                            <?php foreach ($produtos as $produto): ?>
                            <option value="<?= $produto['id'] ?>">
                                <?= htmlspecialchars($produto['nome']) ?> - <?= number_format($produto['preco'], 2, ',', '.') ?> MZN
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="quantidade">Quantidade *</label>
                        <input type="number" id="quantidade" name="quantidade" value="1" min="1" required>
                    </div>
                    <div class="form-group">
                        <label for="observacoes_item">Observações do Item</label>
                        <textarea id="observacoes_item" name="observacoes_item" 
                                  placeholder="Ex: Sem cebola, bem passado, etc..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="fecharModal('modalAdicionarItem')">Cancelar</button>
                    <button type="submit" name="adicionar_item" class="btn btn-primary">Adicionar Item</button>
                </div>
            </form>
        </div>
    </div>

    <?php include 'includes/footer.php'; ?>

    <script>
        // Modal functions
        function abrirModalCriarPedido() {
            document.getElementById('modalCriarPedido').style.display = 'block';
        }

        function adicionarItemPedido(pedidoId) {
            document.getElementById('pedido_id_item').value = pedidoId;
            document.getElementById('modalAdicionarItem').style.display = 'block';
        }

        function fecharModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }

        // Close modals
        document.querySelectorAll('.close').forEach(closeBtn => {
            closeBtn.addEventListener('click', function() {
                this.closest('.modal').style.display = 'none';
            });
        });

        // Tabs do cardápio
        document.querySelectorAll('.tab-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                // Ativar tab
                document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
                this.classList.add('active');
                
                // Filtrar produtos
                const categoriaId = this.getAttribute('data-categoria');
                document.querySelectorAll('.produto-card').forEach(card => {
                    if (categoriaId === 'all' || card.getAttribute('data-categoria') === categoriaId) {
                        card.style.display = 'block';
                    } else {
                        card.style.display = 'none';
                    }
                });
            });
        });

        // Adicionar item rápido
        function adicionarItemRapido(produtoId, produtoNome) {
            if (confirm(`Adicionar "${produtoNome}" a qual pedido?`)) {
                const pedidoId = prompt('Digite o ID do pedido:');
                if (pedidoId) {
                    // Aqui você implementaria a adição rápida via AJAX
                    alert(`Produto adicionado ao pedido #${pedidoId}`);
                }
            }
        }

        // Finalizar pedido
        function finalizarPedido(pedidoId) {
            if (confirm(`Deseja finalizar o pedido #${pedidoId}?`)) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="pedido_id" value="${pedidoId}">
                    <input type="hidden" name="finalizar_pedido" value="1">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }

        // Imprimir comanda
        function imprimirComanda(pedidoId) {
            window.open(`imprimir_comanda.php?id=${pedidoId}`, '_blank');
        }

        // Selecionar mesa
        function selecionarMesa(mesaId) {
            document.querySelectorAll('.mesa-card').forEach(card => {
                card.classList.remove('selected');
            });
            document.querySelector(`[data-mesa-id="${mesaId}"]`).classList.add('selected');
            
            // Aqui você pode carregar os pedidos da mesa selecionada
        }

        // Atualização automática
        setInterval(() => {
            // Atualizar status das mesas e pedidos
            console.log('Atualizando dados...');
        }, 30000);
    </script>
</body>
</html>