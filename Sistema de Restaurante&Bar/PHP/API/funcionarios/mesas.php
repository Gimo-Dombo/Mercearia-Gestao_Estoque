<?php
session_start();
include '../../Conexao-e-Acesso-Seguranca/conexao.php';

// Verificar autenticação
if (!isset($_SESSION['usuario_id'])) {
    header("Location: ../../login.php");
    exit();
}

$usuario_id = $_SESSION['usuario_id'];
$turno_id = $_SESSION['turno_caixa_aberto'] ?? null;

// Processar ações
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['liberar_mesa'])) {
        $mesa_id = (int)$_POST['mesa_id'];
        
        // Liberar a mesa
        $stmt = $mysqli->prepare("UPDATE mesas SET status = 'livre' WHERE id = ?");
        $stmt->bind_param("i", $mesa_id);
        
        if ($stmt->execute()) {
            // Atualizar status do pedido associado se existir
            $mysqli->query("UPDATE pedidos SET status = 'finalizado' WHERE mesa_id = $mesa_id AND status NOT IN ('cancelado', 'finalizado')");
            
            registrar_log($usuario_id, "Mesa #$mesa_id liberada");
            header("Location: mesas.php?sucesso=Mesa liberada com sucesso");
            exit();
        } else {
            $erro = "Erro ao liberar mesa: " . $mysqli->error;
        }
    }
    
    if (isset($_POST['fazer_pedido_mesa'])) {
        $mesa_id = (int)$_POST['mesa_id'];
        $cliente_id = isset($_POST['cliente_id']) && $_POST['cliente_id'] !== '' ? (int)$_POST['cliente_id'] : null;
        $nome_cliente = $mysqli->real_escape_string($_POST['nome_cliente'] ?? 'Cliente Anônimo');
        $observacoes = $mysqli->real_escape_string($_POST['observacoes'] ?? '');
        
        // Verificar se a mesa está realmente ocupada
        $result = $mysqli->query("SELECT status FROM mesas WHERE id = $mesa_id");
        $mesa = $result->fetch_assoc();
        
        if ($mesa['status'] != 'ocupada') {
            $erro = "Esta mesa não está ocupada";
        } else {
            // Criar novo pedido para a mesa
            $codigo_pedido = 'PED-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -6));
            
            $stmt = $mysqli->prepare("INSERT INTO pedidos (
                codigo_pedido, mesa_id, cliente_id, usuario_id, nome_cliente,
                tipo_pedido, status, data_pedido, observacoes, turno_id
            ) VALUES (?, ?, ?, ?, ?, 'mesa', 'pendente', NOW(), ?, ?)");
            
            $stmt->bind_param("siiissi", $codigo_pedido, $mesa_id, $cliente_id, $usuario_id, $nome_cliente, $observacoes, $turno_id);
            
            if ($stmt->execute()) {
                $pedido_id = $stmt->insert_id;
                registrar_log($usuario_id, "Novo pedido #$pedido_id criado para mesa #$mesa_id");
                header("Location: adicionar_itens_pedido.php?pedido_id=$pedido_id");
                exit();
            } else {
                $erro = "Erro ao criar pedido: " . $mysqli->error;
            }
        }
    }
    
    if (isset($_POST['reservar_mesa'])) {
    $mesa_id = (int)$_POST['mesa_id'];
    $cliente_id = isset($_POST['cliente_id']) && $_POST['cliente_id'] !== '' ? (int)$_POST['cliente_id'] : null;
    $nome_cliente = $mysqli->real_escape_string($_POST['nome_cliente'] ?? 'Cliente Anônimo');
    $telefone = $mysqli->real_escape_string($_POST['telefone'] ?? ''); // Adicione esta linha
    $hora_reserva_raw = $_POST['hora_reserva'];
    $hora_reserva = null;
    if (!empty($hora_reserva_raw)) {
        // Convert 'YYYY-MM-DDTHH:MM' to 'YYYY-MM-DD HH:MM:00'
        $dt = DateTime::createFromFormat('Y-m-d\TH:i', $hora_reserva_raw);
        if ($dt) {
            $hora_reserva = $dt->format('Y-m-d H:i:00');
        }
    }
    $hora_reserva = $mysqli->real_escape_string($hora_reserva);
    $observacoes = $mysqli->real_escape_string($_POST['observacoes'] ?? '');

    // Verificar disponibilidade da mesa
    $result = $mysqli->query("SELECT status FROM mesas WHERE id = $mesa_id");
    $mesa = $result->fetch_assoc();
    
    if ($mesa['status'] != 'livre') {
        $erro = "Esta mesa não está disponível para reserva";
    } else {
        // Criar reserva
        $stmt = $mysqli->prepare("INSERT INTO reservas (
            mesa_id, cliente_id, usuario_id, hora_reserva, nome_cliente,
            telefone, status, observacoes, data_criacao
        ) VALUES (?, ?, ?, ?, ?, ?, 'pendente', ?, NOW())");
        
        $stmt->bind_param("iisssss", $mesa_id, $cliente_id, $usuario_id, $hora_reserva, $nome_cliente, $telefone, $observacoes);
        
        if ($stmt->execute()) {
            // ... resto do código
        }
    }
}
}

// Obter dados para exibição
$mesas_ocupadas = $mysqli->query("
    SELECT m.*, p.id as pedido_id, p.nome_cliente, p.valor_total, p.status as pedido_status,
           c.nome as cliente_nome, c.telefone as cliente_telefone
    FROM mesas m
    LEFT JOIN pedidos p ON m.id = p.mesa_id AND p.status NOT IN ('cancelado', 'finalizado')
    LEFT JOIN clientes c ON p.cliente_id = c.id
    WHERE m.status = 'ocupada'
    ORDER BY m.numero
");

$clientes = $mysqli->query("SELECT id, nome, telefone FROM clientes WHERE ativo = 1 ORDER BY nome");

// Buscar itens do cardápio para o modal de adicionar itens
$cardapio_dia = $mysqli->query("SELECT id, nome, preco, categoria FROM cardapio_dia WHERE disponivel = 1 AND ativo = 1 ORDER BY categoria, nome");
$cardapio_bar = $mysqli->query("SELECT id, nome, preco, categoria FROM cardapio_bar WHERE ativo = 1 ORDER BY categoria, nome");

// Funções auxiliares
function registrar_log($usuario_id, $mensagem) {
    global $mysqli;
    $stmt = $mysqli->prepare("INSERT INTO logs_caixa (id_funcionario, mensagem, data_log) VALUES (?, ?, NOW())");
    $stmt->bind_param('is', $usuario_id, $mensagem);
    $stmt->execute();
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestão de Mesas - Restaurante</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .mesa-card {
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 15px;
            transition: all 0.3s;
        }
        .mesa-card:hover {
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        .mesa-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
            padding-bottom: 10px;
            border-bottom: 1px solid #eee;
        }
        .mesa-status-indicator {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            display: inline-block;
            margin-right: 5px;
        }
        .ocupada {
            background-color: #dc3545;
        }
        .reservada {
            background-color: #ffc107;
        }
        .livre {
            background-color: #28a745;
        }
        .badge-status {
            font-size: 0.8rem;
            padding: 5px 8px;
        }
        .cardapio-category {
            margin-bottom: 20px;
        }
        .cardapio-item {
            padding: 10px;
            border: 1px solid #eee;
            margin-bottom: 5px;
            border-radius: 4px;
        }
    </style>
</head>
<body>
    <div class="container py-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="h3">
                <i class="fas fa-utensils"></i> Gestão de Mesas
            </h1>
            <a href="caixa_balcao.php" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left"></i> Voltar
            </a>
        </div>

        <?php if (isset($_GET['sucesso'])): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> <?= htmlspecialchars($_GET['sucesso']) ?>
            </div>
        <?php endif; ?>

        <?php if (isset($erro)): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($erro) ?>
            </div>
        <?php endif; ?>

        <div class="row">
            <div class="col-md-8">
                <!-- Mesas Ocupadas -->
                <div class="card mb-4">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h2 class="h5 mb-0">
                            <i class="fas fa-chair"></i> Mesas Ocupadas
                        </h2>
                        <span class="badge bg-danger">
                            <?= $mesas_ocupadas->num_rows ?> ocupadas
                        </span>
                    </div>
                    <div class="card-body">
                        <?php if ($mesas_ocupadas->num_rows > 0): ?>
                            <?php while ($mesa = $mesas_ocupadas->fetch_assoc()): ?>
                                <div class="mesa-card">
                                    <div class="mesa-header">
                                        <h3 class="h6 mb-0">
                                            Mesa <?= $mesa['numero'] ?> - <?= $mesa['nome'] ?>
                                            <span class="badge bg-secondary">Capacidade: <?= $mesa['capacidade'] ?></span>
                                        </h3>
                                        <div class="mesa-status">
                                            <div class="mesa-status-indicator ocupada"></div>
                                            <small>Ocupada</small>
                                        </div>
                                    </div>
                                    
                                    <?php if ($mesa['pedido_id']): ?>
                                        <div class="mesa-info">
                                            <p>
                                                <strong>Cliente:</strong> 
                                                <?= htmlspecialchars($mesa['nome_cliente'] ?? $mesa['cliente_nome']) ?>
                                                <?php if ($mesa['cliente_telefone']): ?>
                                                    <small>(<?= htmlspecialchars($mesa['cliente_telefone']) ?>)</small>
                                                <?php endif; ?>
                                            </p>
                                            <p>
                                                <strong>Status Pedido:</strong> 
                                                <span class="badge <?= 
                                                    $mesa['pedido_status'] == 'pendente' ? 'bg-warning' : 
                                                    ($mesa['pedido_status'] == 'confirmado' ? 'bg-success' : 'bg-info')
                                                ?>">
                                                    <?= ucfirst($mesa['pedido_status']) ?>
                                                </span>
                                            </p>
                                            <p>
                                                <strong>Valor:</strong> 
                                                MZN <?= number_format($mesa['valor_total'] ?? 0, 2, ',', '.') ?>
                                            </p>
                                            
                                            <div class="d-flex justify-content-between mt-3">
                                                <a href="detalhes_pedido.php?id=<?= $mesa['pedido_id'] ?>" 
                                                   class="btn btn-sm btn-primary">
                                                    <i class="fas fa-eye"></i> Ver Pedido
                                                </a>
                                                
                                                <button class="btn btn-sm btn-success" 
                                                        data-bs-toggle="modal" 
                                                        data-bs-target="#modalNovoPedido"
                                                        data-mesa-id="<?= $mesa['id'] ?>">
                                                    <i class="fas fa-plus"></i> Novo Pedido
                                                </button>
                                                
                                                <form method="POST" style="display: inline;">
                                                    <input type="hidden" name="mesa_id" value="<?= $mesa['id'] ?>">
                                                    <button type="submit" name="liberar_mesa" 
                                                            class="btn btn-sm btn-danger"
                                                            onclick="return confirm('Liberar esta mesa?')">
                                                        <i class="fas fa-door-open"></i> Liberar Mesa
                                                    </button>
                                                </form>
                                            </div>
                                        </div>
                                    <?php else: ?>
                                        <div class="alert alert-warning mb-3">
                                            Mesa sem pedido registrado.
                                        </div>
                                        
                                        <div class="d-flex justify-content-between">
                                            <button class="btn btn-sm btn-success" 
                                                    data-bs-toggle="modal" 
                                                    data-bs-target="#modalNovoPedido"
                                                    data-mesa-id="<?= $mesa['id'] ?>">
                                                <i class="fas fa-plus"></i> Criar Pedido
                                            </button>
                                            
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="mesa_id" value="<?= $mesa['id'] ?>">
                                                <button type="submit" name="liberar_mesa" 
                                                        class="btn btn-sm btn-danger"
                                                        onclick="return confirm('Liberar esta mesa?')">
                                                    <i class="fas fa-door-open"></i> Liberar Mesa
                                                </button>
                                            </form>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <div class="alert alert-success">
                                <i class="fas fa-check-circle"></i> Todas as mesas estão livres.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4">
                <!-- Reservar Mesa -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h2 class="h5 mb-0">
                            <i class="fas fa-calendar-check"></i> Reservar Mesa
                        </h2>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <div class="mb-3">
                                <label for="mesa_id_reserva" class="form-label">Mesa</label>
                                <select class="form-select" id="mesa_id_reserva" name="mesa_id" required>
                                    <option value="">Selecione uma mesa...</option>
                                    <?php 
                                    $mesas_livres = $mysqli->query("SELECT * FROM mesas WHERE status = 'livre' ORDER BY numero");
                                    while ($mesa = $mesas_livres->fetch_assoc()): ?>
                                        <option value="<?= $mesa['id'] ?>">
                                            Mesa <?= $mesa['numero'] ?> - <?= $mesa['nome'] ?> 
                                            (Capacidade: <?= $mesa['capacidade'] ?>)
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <label for="cliente_id_reserva" class="form-label">Cliente</label>
                                <select class="form-select" id="cliente_id_reserva" name="cliente_id">
                                    <option value="">Cliente Anônimo</option>
                                    <?php 
                                    $clientes = $mysqli->query("SELECT id, nome, telefone FROM clientes WHERE ativo = 1 ORDER BY nome");
                                    while ($cliente = $clientes->fetch_assoc()): ?>
                                        <option value="<?= $cliente['id'] ?>">
                                            <?= htmlspecialchars($cliente['nome']) ?> 
                                            (<?= htmlspecialchars($cliente['telefone']) ?>)
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <label for="nome_cliente_reserva" class="form-label">Nome do Cliente (se anônimo)</label>
                                <input type="text" class="form-control" id="nome_cliente_reserva" name="nome_cliente" placeholder="Nome do cliente">
                            </div>
                            
                            <div class="mb-3">
                                <label for="hora_reserva" class="form-label">Data/Hora da Reserva</label>
                                <input type="datetime-local" class="form-control" id="hora_reserva" name="hora_reserva" required>
                            </div>
                            
                            <div class="mb-3">
                                <label for="observacoes_reserva" class="form-label">Observações</label>
                                <textarea class="form-control" id="observacoes_reserva" name="observacoes" rows="2"></textarea>
                            </div>
                            
                            <button type="submit" name="reservar_mesa" class="btn btn-primary w-100">
                                <i class="fas fa-save"></i> Reservar Mesa
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal para Novo Pedido -->
    <div class="modal fade" id="modalNovoPedido" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Novo Pedido para Mesa</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" id="formNovoPedido">
                    <input type="hidden" name="mesa_id" id="modal_mesa_id">
                    
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="cliente_id_pedido" class="form-label">Cliente</label>
                            <select class="form-select" id="cliente_id_pedido" name="cliente_id">
                                <option value="">Cliente Anônimo</option>
                                <?php 
                                $clientes = $mysqli->query("SELECT id, nome, telefone FROM clientes WHERE ativo = 1 ORDER BY nome");
                                while ($cliente = $clientes->fetch_assoc()): ?>
                                    <option value="<?= $cliente['id'] ?>">
                                        <?= htmlspecialchars($cliente['nome']) ?> 
                                        (<?= htmlspecialchars($cliente['telefone']) ?>)
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label for="nome_cliente_pedido" class="form-label">Nome do Cliente (se anônimo)</label>
                            <input type="text" class="form-control" id="nome_cliente_pedido" name="nome_cliente" placeholder="Nome do cliente">
                        </div>
                        
                        <div class="mb-3">
                            <label for="observacoes_pedido" class="form-label">Observações</label>
                            <textarea class="form-control" id="observacoes_pedido" name="observacoes" rows="3"></textarea>
                        </div>
                    </div>
                    
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" name="fazer_pedido_mesa" class="btn btn-primary">
                            <i class="fas fa-check"></i> Criar Pedido
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal para Adicionar Itens ao Pedido -->
    <div class="modal fade" id="modalAdicionarItens" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Adicionar Itens ao Pedido</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <ul class="nav nav-tabs" id="cardapioTabs" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active" id="dia-tab" data-bs-toggle="tab" data-bs-target="#dia" type="button" role="tab" aria-controls="dia" aria-selected="true">Cardápio do Dia</button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="bar-tab" data-bs-toggle="tab" data-bs-target="#bar" type="button" role="tab" aria-controls="bar" aria-selected="false">Cardápio do Bar</button>
                        </li>
                    </ul>
                    
                    <div class="tab-content" id="cardapioTabsContent">
                        <div class="tab-pane fade show active" id="dia" role="tabpanel" aria-labelledby="dia-tab">
                            <?php
                            $current_category = '';
                            while ($item = $cardapio_dia->fetch_assoc()):
                                if ($item['categoria'] != $current_category):
                                    if ($current_category != '') echo '</div>';
                                    $current_category = $item['categoria'];
                                    echo '<div class="cardapio-category mt-3">';
                                    echo '<h5 class="mb-3">' . htmlspecialchars($current_category) . '</h5>';
                                endif;
                            ?>
                                <div class="cardapio-item d-flex justify-content-between align-items-center">
                                    <div>
                                        <strong><?= htmlspecialchars($item['nome']) ?></strong>
                                        <div class="text-muted small">MZN <?= number_format($item['preco'], 2, ',', '.') ?></div>
                                    </div>
                                    <button class="btn btn-sm btn-outline-primary adicionar-item" 
                                            data-item-id="<?= $item['id'] ?>" 
                                            data-item-nome="<?= htmlspecialchars($item['nome']) ?>"
                                            data-item-preco="<?= $item['preco'] ?>"
                                            data-tipo-cardapio="dia">
                                        <i class="fas fa-plus"></i> Adicionar
                                    </button>
                                </div>
                            <?php
                            endwhile;
                            if ($current_category != '') echo '</div>';
                            ?>
                        </div>
                        
                        <div class="tab-pane fade" id="bar" role="tabpanel" aria-labelledby="bar-tab">
                            <?php
                            $current_category = '';
                            while ($item = $cardapio_bar->fetch_assoc()):
                                if ($item['categoria'] != $current_category):
                                    if ($current_category != '') echo '</div>';
                                    $current_category = $item['categoria'];
                                    echo '<div class="cardapio-category mt-3">';
                                    echo '<h5 class="mb-3">' . htmlspecialchars($current_category) . '</h5>';
                                endif;
                            ?>
                                <div class="cardapio-item d-flex justify-content-between align-items-center">
                                    <div>
                                        <strong><?= htmlspecialchars($item['nome']) ?></strong>
                                        <div class="text-muted small">MZN <?= number_format($item['preco'], 2, ',', '.') ?></div>
                                    </div>
                                    <button class="btn btn-sm btn-outline-primary adicionar-item" 
                                            data-item-id="<?= $item['id'] ?>" 
                                            data-item-nome="<?= htmlspecialchars($item['nome']) ?>"
                                            data-item-preco="<?= $item['preco'] ?>"
                                            data-tipo-cardapio="bar">
                                        <i class="fas fa-plus"></i> Adicionar
                                    </button>
                                </div>
                            <?php
                            endwhile;
                            if ($current_category != '') echo '</div>';
                            ?>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fechar</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        $(document).ready(function() {
            // Configurar modal de novo pedido
            $('#modalNovoPedido').on('show.bs.modal', function(event) {
                const button = $(event.relatedTarget);
                const mesaId = button.data('mesa-id');
                $('#modal_mesa_id').val(mesaId);
                
                // Atualizar título do modal
                $(this).find('.modal-title').text('Novo Pedido para Mesa ' + mesaId);
            });
            
            // Configurar data/hora atual como padrão para reservas
            const now = new Date();
            const timeString = now.getHours().toString().padStart(2, '0') + ':' + 
                              now.getMinutes().toString().padStart(2, '0');
            const dateString = now.toISOString().substring(0, 10);
            $('#hora_reserva').val(dateString + 'T' + timeString);
            
            // Mostrar/ocultar campo nome cliente baseado na seleção
            $('#cliente_id_pedido, #cliente_id_reserva').change(function() {
                const isAnonimo = $(this).val() === '';
                const nomeField = $(this).attr('id') === 'cliente_id_pedido' 
                    ? $('#nome_cliente_pedido') 
                    : $('#nome_cliente_reserva');
                
                if (isAnonimo) {
                    nomeField.show().prop('required', true);
                } else {
                    nomeField.hide().prop('required', false);
                }
            }).trigger('change');
        });
    </script>
</body>
</html>