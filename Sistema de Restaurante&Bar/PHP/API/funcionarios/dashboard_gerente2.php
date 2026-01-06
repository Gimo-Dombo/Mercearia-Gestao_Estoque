<?php
session_start();
include '../../Conexao-e-Acesso-Seguranca/conexao.php';
require '../../Conexao-e-Acesso-Seguranca/acesso.php';
require '../../Conexao-e-Acesso-Seguranca/funcoes_logs.php';
// require '../../../funcoes_restaurantes.php';

// Verificar acesso e obter dados do usuário
verificar_acesso(['gerente','funcionario-plus']);
$uid = (int)$_SESSION['usuario_id'];
$user = $mysqli->query("SELECT id, nome, cargo, email, celular, bairro, foto_perfil FROM usuarios WHERE id=$uid")->fetch_assoc();

// Processamento de formulários
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    processarFormularios($mysqli, $uid);
}

// Obter dados para o dashboard
$dadosDashboard = obterDadosDashboard($mysqli);

// Funções de processamento
function processarFormularios($mysqli, $uid) {
    if (isset($_POST['alterar_cargo'])) {
        processarAlteracaoCargo($mysqli, $uid);
    }
    
    if (isset($_POST['modo_plus'])) {
        processarModoPlus($mysqli, $uid);
    }
    
    if (isset($_POST['adicionar_funcionario'])) {
        processarNovoFuncionario($mysqli, $uid);
    }
}

function processarAlteracaoCargo($mysqli, $uid) {
    $id_funcionario = (int)$_POST['id_funcionario'];
    $novo_cargo = $mysqli->real_escape_string($_POST['novo_cargo']);
    
    if (in_array($novo_cargo, ['funcionario', 'funcionario-plus'])) {
        $mysqli->query("UPDATE usuarios SET cargo = '$novo_cargo' WHERE id = $id_funcionario");
        registrarLog($mysqli, $uid, "Alterou cargo do funcionário ID $id_funcionario para $novo_cargo");
        header("Location: ".$_SERVER['PHP_SELF']);
        exit;
    }
}

function processarModoPlus($mysqli, $uid) {
    $id_funcionario = (int)$_POST['id_funcionario'];
    $modo_plus = (int)$_POST['modo_plus'];
    
    $mysqli->query("UPDATE usuarios SET modo_plus = $modo_plus WHERE id = $id_funcionario");
    registrarLog($mysqli, $uid, "Alterou modo plus do funcionário ID $id_funcionario");
    echo json_encode(['status' => 'sucesso']);
    exit;
}

function processarNovoFuncionario($mysqli, $uid) {
    // Validar e sanitizar dados
    $dados = validarDadosFuncionario();
    
    if (isset($dados['erro'])) {
        header("Location: ../funcionarios.php?erro=" . urlencode($dados['erro']));
        exit;
    }
    
    // Verificar se usuário/email já existem
    if (verificarExistenciaUsuario($mysqli, $dados['nome_utilizador'], $dados['email'])) {
        header("Location: ../funcionarios.php?erro=" . urlencode($dados['erro']));
        exit;
    }
    
    // Inserir novo funcionário
    $resultado = inserirFuncionario($mysqli, $dados);
    
    if ($resultado['sucesso']) {
        registrarLog($mysqli, $uid, "Cadastrou novo funcionário: " . $dados['nome'] . " (ID: " . $resultado['id'] . ")");
        header("Location: ../funcionarios.php?sucesso=Funcionário cadastrado com sucesso");
    } else {
        header("Location: ../funcionarios.php?erro=Erro ao cadastrar funcionário");
    }
    exit;
}

function validarDadosFuncionario() {
    $dados = [
        'nome' => filter_input(INPUT_POST, 'nome', FILTER_SANITIZE_STRING),
        'apelido' => filter_input(INPUT_POST, 'apelido', FILTER_SANITIZE_STRING),
        'nome_utilizador' => filter_input(INPUT_POST, 'nome_utilizador', FILTER_SANITIZE_STRING),
        'email' => filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL),
        'data_nascimento' => filter_input(INPUT_POST, 'data_nascimento', FILTER_SANITIZE_STRING),
        'celular' => filter_input(INPUT_POST, 'celular', FILTER_SANITIZE_STRING),
        'cargo' => filter_input(INPUT_POST, 'cargo', FILTER_SANITIZE_STRING),
        'bairro' => filter_input(INPUT_POST, 'bairro', FILTER_SANITIZE_STRING),
        'contrato' => filter_input(INPUT_POST, 'contrato', FILTER_SANITIZE_STRING),
        'outros_contrato' => filter_input(INPUT_POST, 'outros_contrato', FILTER_SANITIZE_STRING),
        'senha' => $_POST['senha'] // Não sanitizar a senha
    ];
    
    // Validar campos obrigatórios
    foreach (['nome', 'nome_utilizador', 'email', 'data_nascimento', 'celular', 'cargo', 'bairro', 'contrato', 'senha'] as $campo) {
        if (empty($dados[$campo])) {
            return ['erro' => 'Preencha todos os campos obrigatórios'];
        }
    }
    
    // Validações específicas
    if (!filter_var($dados['email'], FILTER_VALIDATE_EMAIL)) {
        return ['erro' => 'Email inválido'];
    }
    
    if (!preg_match('/^[0-9]{9}$/', $dados['celular'])) {
        return ['erro' => 'Celular deve conter 9 dígitos'];
    }
    
    if (strlen($dados['senha']) < 6) {
        return ['erro' => 'A senha deve ter pelo menos 6 caracteres'];
    }
    
    if ($dados['contrato'] === 'outros' && empty($dados['outros_contrato'])) {
        return ['erro' => 'Especifique o tipo de contrato'];
    }
    
    return $dados;
}

function verificarExistenciaUsuario($mysqli, $nome_utilizador, $email) {
    $query = $mysqli->prepare("SELECT id FROM usuarios WHERE nome_utilizador = ? OR email = ?");
    $query->bind_param('ss', $nome_utilizador, $email);
    $query->execute();
    $result = $query->get_result();
    
    if ($result->num_rows > 0) {
        return ['erro' => 'Nome de usuário ou email já cadastrado'];
    }
    return false;
}

function inserirFuncionario($mysqli, $dados) {
    $senha_hash = password_hash($dados['senha'], PASSWORD_DEFAULT);
    $contrato_final = ($dados['contrato'] === 'outros') ? $dados['outros_contrato'] : $dados['contrato'];
    
    $query = $mysqli->prepare("INSERT INTO usuarios 
        (nome, apelido, nome_utilizador, email, senha, data_nascimento, celular, bairro, cargo, contrato, outros_contrato, data_cadastro) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
    
    $query->bind_param('sssssssssss', 
        $dados['nome'], 
        $dados['apelido'], 
        $dados['nome_utilizador'], 
        $dados['email'], 
        $senha_hash, 
        $dados['data_nascimento'], 
        $dados['celular'], 
        $dados['bairro'], 
        $dados['cargo'], 
        $dados['contrato'], 
        $dados['outros_contrato']
    );
    
    if ($query->execute()) {
        return ['sucesso' => true, 'id' => $mysqli->insert_id];
    } else {
        error_log("Erro ao cadastrar funcionário: " . $mysqli->error);
        return ['sucesso' => false];
    }
}

function obterDadosDashboard($mysqli) {
    try {
        $dados = [
            'funcionarios' => $mysqli->query("SELECT id, nome, cargo, modo_plus FROM usuarios WHERE cargo NOT IN ('gerente','patrao')"),
            'logs' => buscarLogs($mysqli),
            'estatisticas' => obterEstatisticasRestaurante($mysqli),
            'pedidos_pendentes' => obterPedidosPendentes($mysqli),
            'estoque_baixo' => verificarEstoqueBaixo($mysqli)
        ];
        
        // Valores padrão para estatísticas
        $dados['estatisticas']['faturamento'] = $dados['estatisticas']['faturamento'] ?? 0;
        $dados['estatisticas']['pedidos_hoje'] = $dados['estatisticas']['pedidos_hoje'] ?? 0;
        $dados['estatisticas']['total_funcionarios'] = $dados['estatisticas']['total_funcionarios'] ?? 0;
        
        return $dados;
    } catch (Exception $e) {
        error_log("Erro ao carregar dados do dashboard: " . $e->getMessage());
        return [
            'funcionarios' => [],
            'logs' => [],
            'estatisticas' => ['faturamento' => 0, 'pedidos_hoje' => 0, 'total_funcionarios' => 0],
            'pedidos_pendentes' => [],
            'estoque_baixo' => []
        ];
    }
}

// Extrair dados para a view
$funcionarios = $dadosDashboard['funcionarios'];
$logs = $dadosDashboard['logs'];
$estatisticas = $dadosDashboard['estatisticas'];
$pedidos_pendentes = $dadosDashboard['pedidos_pendentes'];
$estoque_baixo = $dadosDashboard['estoque_baixo'];
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Gerente - Restaurante & Bar</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="./../css/admin4.css">
    <link rel="stylesheet" href="./../../css/mais_vendido1.css">
    <link rel="stylesheet" href="./../../css/botoes.css">
</head>
<body class="dashboard-gerente">

<!-- Sidebar -->
<aside class="sidebar">
    <div class="sidebar-header">
        <div class="logo">
            <img src="img/logo-restaurante.png" alt="Restaurante & Bar">
            <span class="nome-restaurante">Restaurante & Bar</span>
        </div>
        <button class="sidebar-toggle"><i class="fas fa-bars"></i></button>
    </div>

    <div class="user-profile">
        <img src="<?= htmlspecialchars($user['foto_perfil'] ?? 'img/default-avatar.jpg') ?>" alt="Foto do Usuário">
        <div class="user-info">
            <h4><?= htmlspecialchars($user['nome'] ?? 'Usuário') ?></h4>
            <span class="cargo"><?= ucfirst(htmlspecialchars($user['cargo'] ?? 'cargo')) ?></span>
        </div>
    </div>

    <nav class="sidebar-nav">
        <ul>
            <li class="active"><a href="#"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
            <li><a href=".../../funcionarios/funcionarios.php"><i class="fas fa-users"></i> Funcionários</a></li>
            <li><a href=".../../funcionarios/mural.php"><i class="fas fa-comment-alt"></i> Mural</a></li>
            <li class="menu-section"><a href=".../../funcionarios/gerente.php">Gerenciamento</a></li>
            <li class="menu-section">Restaurante</li>
            <li><a href="cardapio.php"><i class="fas fa-utensils"></i> Cardápio</a></li>
            <li><a href="mesas.php"><i class="fas fa-chair"></i> Mesas</a></li>
            <li><a href="pedidos.php"><i class="fas fa-receipt"></i> Pedidos</a></li>
            <li class="menu-section">Bar</li>
            <li><a href="bebidas.php"><i class="fas fa-glass-martini-alt"></i> Bebidas</a></li>
            <li><a href=".../../cardapio/estoque-bar.php"><i class="fas fa-warehouse"></i> Estoque Bar</a></li>
            <li class="menu-section">Administração</li>
            <li><a href=".../../relatorios/relatorios.php"><i class="fas fa-chart-line"></i> Relatórios</a></li>
            <li><a href=".../../configuracoes/configuracoes.php"><i class="fas fa-cog"></i> Configurações</a></li>
        </ul>
    </nav>

    <div class="sidebar-footer">
        <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Sair</a>
    </div>
</aside>

<!-- Main Content -->
<main class="main-content">
    <header class="main-header">
        <h1>Dashboard Gerente</h1>
        <div class="header-actions">
            <div class="notifications">
                <i class="fas fa-bell"></i>
                <span class="badge"><?= count($pedidos_pendentes) ?></span>
            </div>
            <div class="search-box">
                <input type="text" placeholder="Pesquisar...">
                <i class="fas fa-search"></i>
            </div>
        </div>
    </header>

    <!-- Stats Section -->
    <section class="stats-section">
        <div class="stat-card">
            <div class="stat-icon bg-primary">
                <i class="fas fa-users"></i>
            </div>
            <div class="stat-info">
                <h3><?= $estatisticas['total_funcionarios'] ?></h3>
                <p>Funcionários</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon bg-success">
                <i class="fas fa-utensils"></i>
            </div>
            <div class="stat-info">
                <h3><?= $estatisticas['pedidos_hoje'] ?></h3>
                <p>Pedidos Hoje</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon bg-warning">
                <i class="fas fa-exclamation-triangle"></i>
            </div>
            <div class="stat-info">
                <h3><?= count($estoque_baixo) ?></h3>
                <p>Itens em Falta</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon bg-info">
                <i class="fas fa-money-bill-wave"></i>
            </div>
            <div class="stat-info">
                <h3>MZN <?= number_format((float)$estatisticas['faturamento'], 2, ',', '.') ?></h3>
                <p>Faturamento Hoje</p>
            </div>
        </div>
    </section>

    <!-- Pending Orders Section -->
    <section class="pending-orders">
        <div class="section-header">
            <h2>Pedidos Pendentes</h2>
            <a href="pedidos.php" class="view-all">Ver Todos</a>
        </div>
        
        <div class="orders-grid">
            <?php if (empty($pedidos_pendentes)): ?>
                <div class="no-orders">Nenhum pedido pendente</div>
            <?php else: ?>
                <?php foreach ($pedidos_pendentes as $pedido): ?>
                <div class="order-card">
                    <div class="order-header">
                        <span class="order-id">#<?= htmlspecialchars($pedido['id'] ?? '') ?></span>
                        <span class="order-time">
                            <?= isset($pedido['data_pedido']) ? date('H:i', strtotime($pedido['data_pedido'])) : '--:--' ?>
                        </span>
                    </div>
                    <div class="order-body">
                        <p class="order-client"><?= htmlspecialchars($pedido['nome_cliente'] ?? 'Cliente não informado') ?></p>
                        <p class="order-items">
                            <?= isset($pedido['prato']) ? count(explode(',', $pedido['prato'])) : 0 ?> itens
                        </p>
                    </div>
                    <div class="order-footer">
                        <span class="order-status"><?= ucfirst($pedido['status'] ?? 'pendente') ?></span>
                        <span class="order-value">MZN <?= number_format((float)($pedido['valor_total'] ?? 0), 2, ',', '.') ?></span>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </section>

    <!-- Staff Management Section -->
    <section class="staff-section">
        <div class="section-header">
            <h2>Gestão de Funcionários</h2>
            <button class="btn-add" id="addStaffBtn"><i class="fas fa-plus"></i> Adicionar</button>
        </div>
        
        <div class="table-responsive">
            <table class="staff-table">
                <thead>
                    <tr>
                        <th>Nome</th>
                        <th>Cargo</th>
                        <th>Status</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($funcionarios && $funcionarios->num_rows > 0): ?>
                        <?php while ($func = $funcionarios->fetch_assoc()): ?>
                        <tr>
                            <td>
                                <div class="staff-info">
                                    <img src="img/default-avatar.jpg" alt="<?= htmlspecialchars($func['nome']) ?>">
                                    <span><?= htmlspecialchars($func['nome']) ?></span>
                                </div>
                            </td>
                            <td><?= ucfirst(htmlspecialchars($func['cargo'])) ?></td>
                            <td>
                                <label class="switch">
                                    <input type="checkbox" class="status-toggle" data-id="<?= $func['id'] ?>" <?= $func['modo_plus'] ? 'checked' : '' ?>>
                                    <span class="slider"></span>
                                </label>
                            </td>
                            <td>
                               
                                <div class="action-buttons">
    <button class="btn-edit" data-id="<?= $func['id'] ?>" title="Editar">
        <i class="fas fa-edit"></i>
    </button>
    <button class="btn-delete" data-id="<?= $func['id'] ?>" title="Excluir">
        <i class="fas fa-trash"></i>
    </button>
</div>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" class="no-data">Nenhum funcionário encontrado</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <!-- Activity Logs Section -->
    <section class="logs-section">
        <div class="section-header">
            <h2>Últimas Atividades</h2>
        </div>
        
        <div class="logs-list">
            <?php if (empty($logs)): ?>
                <div class="no-logs">Nenhuma atividade recente</div>
            <?php else: ?>
                <?php foreach ($logs as $log): ?>
                <div class="log-item">
                    <div class="log-icon">
                        <i class="fas fa-<?= isset($log['tipo']) && $log['tipo'] === 'acesso' ? 'sign-in-alt' : 'info-circle' ?>"></i>
                    </div>
                    <div class="log-content">
                        <p class="log-desc">
                            <?= !empty($log['descricao']) ? htmlspecialchars($log['descricao']) : '<em>Atividade sem descrição</em>' ?>
                        </p>
                        <span class="log-time">
                            <?php
                                if (!empty($log['data'])) {
                                    $date = date_create($log['data']);
                                    echo $date ? date_format($date, 'd/m/Y H:i') : '<em>Data inválida</em>';
                                } else {
                                    echo '<em>Sem data</em>';
                                }
                            ?>
                        </span>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </section>
</main>

<!-- Add Staff Modal -->
<div class="modal" id="addStaffModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Adicionar Funcionário</h3>
            <button class="close-modal">&times;</button>
        </div>
        <div class="modal-body">
            <form id="addStaffForm" action="./funcionarios/processar_funcionario.php" method="POST">
                <input type="hidden" name="adicionar_funcionario" value="1">
                
                <div class="form-group">
                    <label for="nome">Nome Completo</label>
                    <input type="text" id="nome" name="nome" required>
                </div>

                <div class="form-group">
                    <label for="apelido">Apelido</label>
                    <input type="text" id="apelido" name="apelido" required>
                </div>

                <div class="form-group">
                    <label for="nome_utilizador">Nome do Utilizador</label>
                    <input type="text" id="nome_utilizador" name="nome_utilizador" required>
                </div>

                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" required>
                </div>

                <div class="form-group">
                    <label for="data_nascimento">Data de Nascimento</label>
                    <input type="date" id="data_nascimento" name="data_nascimento" required>
                </div>
                
                <div class="form-group">
                    <label for="celular">Celular</label>
                    <input type="tel" id="celular" name="celular" required pattern="[0-9]{9}" placeholder="Ex: 841234567">  
                </div>

                <div class="form-group">
                    <label for="cargo">Cargo</label>
                    <select id="cargo" name="cargo" required>
                        <option value="funcionario-interacao">Funcionário - Interação</option>
                        <option value="funcionario-plus">Funcionário Plus</option>
                        <option value="funcionario-balcao">Funcionário - Balcão</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="bairro">Bairro</label>
                    <input type="text" id="bairro" name="bairro" required>  
                </div>

                <div class="form-group">
                    <label for="contrato">Tipo de Contrato</label>
                    <select id="contrato" name="contrato" required>
                        <option value="probatorio">Probatório (90 dias)</option>
                        <option value="interno-normal">Interno (Normal)</option>
                        <option value="interno-indeterminado">Interno (Indeterminado)</option>
                        <option value="prestar-servicos">Prestação de Serviços</option>
                        <option value="outros">Outros</option>
                    </select>
                    <div id="outrosContratoContainer" style="display: none; margin-top: 10px;">
                        <input type="text" id="outros_contrato" name="outros_contrato" placeholder="Especifique o tipo de contrato">
                    </div>
                </div>

                <div class="form-group">
                    <label for="senha">Senha Temporária</label>
                    <input type="password" id="senha" name="senha" required minlength="6">
                </div>
                <button type="submit" class="btn-submit">Cadastrar</button>
            </form>

            <!-- Modal de Edição -->
<div class="modal" id="editStaffModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Editar Funcionário</h3>
            <button class="close-modal">&times;</button>
        </div>
        <div class="modal-body">
            <form id="editStaffForm">
                <input type="hidden" name="id" id="edit_id">
                <input type="hidden" name="editar_funcionario" value="1">
                
                <div class="form-group">
                    <label for="edit_nome">Nome Completo</label>
                    <input type="text" id="edit_nome" name="nome" required>
                </div>

                <div class="form-group">
                    <label for="edit_apelido">Apelido</label>
                    <input type="text" id="edit_apelido" name="apelido">
                </div>

                <div class="form-group">
                    <label for="edit_email">Email</label>
                    <input type="email" id="edit_email" name="email" required>
                </div>

                <div class="form-group">
                    <label for="edit_celular">Celular</label>
                    <input type="tel" id="edit_celular" name="celular" required pattern="[0-9]{9}">
                </div>

                <div class="form-group">
                    <label for="edit_cargo">Cargo</label>
                    <select id="edit_cargo" name="cargo" required>
                        <option value="funcionario">Funcionário</option>
                        <option value="funcionario-plus">Funcionário Plus</option>
                        <option value="funcionario-balcao">Funcionário Balcão</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="edit_bairro">Bairro</label>
                    <input type="text" id="edit_bairro" name="bairro" required>
                </div>

                <button type="submit" class="btn-submit">Salvar Alterações</button>
            </form>
        </div>
    </div>
</div>

<!-- Modal de Confirmação de Exclusão -->
<div class="modal" id="deleteConfirmModal">
    <div class="modal-content small">
        <div class="modal-header">
            <h3>Confirmar Exclusão</h3>
            <button class="close-modal">&times;</button>
        </div>
        <div class="modal-body">
            <p>Tem certeza que deseja excluir este funcionário?</p>
            <input type="hidden" id="delete_id">
            <div class="modal-actions">
                <button class="btn-cancel">Cancelar</button>
                <button class="btn-confirm-delete">Excluir</button>
            </div>
        </div>
    </div>
</div>

            <script>
            $(document).ready(function() {
                // Envio do formulário de adição de funcionário
                $('#addStaffForm').submit(function(e) {
                    e.preventDefault();
                    const $form = $(this);
                    $form.find('button[type="submit"]').prop('disabled', true);
                    
                    // Coletar dados do formulário
                    const formData = new FormData(this);
                    
                    // Se o contrato não for "outros", remover o campo outros_contrato
                    if ($('#contrato').val() !== 'outros') {
                        formData.delete('outros_contrato');
                    }
                    
                    // Enviar via AJAX
                    $.ajax({
                        url: './funcionarios/processar_funcionario.php',
                        type: 'POST',
                        data: formData,
                        processData: false,
                        contentType: false,
                        success: function(response) {
                            // Redirecionamento é feito pelo PHP
                            // Se quiser tratamento adicional aqui, pode verificar a URL de redirecionamento
                        },
                        error: function(xhr, status, error) {
                            alert('Erro na comunicação com o servidor');
                            $form.find('button[type="submit"]').prop('disabled', false);
                        }
                    });
                });
                
                // Mostrar/ocultar campo "outros_contrato" conforme seleção
                $('#contrato').change(function() {
                    if ($(this).val() === 'outros') {
                        $('#outrosContratoContainer').show();
                        $('#outros_contrato').prop('required', true);
                    } else {
                        $('#outrosContratoContainer').hide();
                        $('#outros_contrato').prop('required', false);
                    }
                });
            });
            </script>
        </div>
    </div>
</div>

<!-- JavaScript -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
$(document).ready(function() {
    // Toggle employee status
    $('.status-toggle').change(function() {
        const id = $(this).data('id');
        const status = $(this).is(':checked') ? 1 : 0;
        
        $.post('./funcionarios/atualizar_status.php', {
            id_funcionario: id,
            modo_plus: status
        }, function(response) {
            if (response.status !== 'sucesso') {
                alert('Erro ao atualizar status');
                $(this).prop('checked', !status);
            }
        }.bind(this), 'json').fail(function() {
            alert('Erro na comunicação com o servidor');
            $(this).prop('checked', !status);
        }.bind(this));
    });
    
    // Modal functions
    $('#addStaffBtn').click(function() {
        $('#addStaffModal').fadeIn();
    });
    
    $('.close-modal').click(function() {
        $('#addStaffModal').fadeOut();
    });
    
    // Contract type toggle
    $('#contrato').change(function() {
        if ($(this).val() === 'outros') {
            $('#outrosContratoContainer').show();
            $('#outros_contrato').prop('required', true);
        } else {
            $('#outrosContratoContainer').hide();
            $('#outros_contrato').prop('required', false);
        }
    });
    
    // Theme toggle
    const themeToggle = localStorage.getItem('theme') === 'dark';
    if (themeToggle) {
        $('body').addClass('dark-theme');
    }
    
    $('#themeToggle').change(function() {
        $('body').toggleClass('dark-theme');
        localStorage.setItem('theme', $(this).is(':checked') ? 'dark' : 'light');
    });
    
    // Responsive sidebar
    $('.sidebar-toggle').click(function() {
        $('.sidebar').toggleClass('active');
    });
    
    // Form submission
    $('#addStaffForm').submit(function(e) {
        e.preventDefault();
        const $form = $(this);
        $form.find('button[type="submit"]').prop('disabled', true);
        
        // Remove outros_contrato if not needed
        if ($('#contrato').val() !== 'outros') {
            $form.find('[name="outros_contrato"]').remove();
        }
        
        $.ajax({
            url: $form.attr('action'),
            type: 'POST',
            data: $form.serialize(),
            success: function(response) {
                // Redirect is handled by PHP
            },
            error: function(xhr, status, error) {
                alert('Erro na comunicação com o servidor');
                $form.find('button[type="submit"]').prop('disabled', false);
            }
        });
    });
});
</script>
<script src="./funcionarios/buscar_funcionario.js"></script>
</body>
</html>