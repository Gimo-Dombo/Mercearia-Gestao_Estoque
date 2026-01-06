<?php
// pagamentos.php
session_start();
require_once 'db.php';

// Verificar se o usuário está logado e tem permissão
if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit();
}

// Verificar permissões (apadmin e gerentes podem acessar)
$usuario_id = $_SESSION['usuario_id'];
$nivel_acesso = $_SESSION['nivel_acesso'] ?? '';
if (!in_array($nivel_acesso, ['admin', 'gerente'])) {
    header("Location: acesso_negado.php");
    exit();
}

// Obter configurações da mercearia
$config_result = $mysqli->query("SELECT nome_mercearia, moeda FROM configuracoes LIMIT 1");
$config = $config_result->fetch_assoc();
$nome_mercearia = $config['nome_mercearia'] ?? 'Mercearia Sistema';
$moeda = $config['moeda'] ?? 'MZN';

// Processar filtros
$status = $_GET['status'] ?? 'todos';
$data_inicio = $_GET['data_inicio'] ?? '';
$data_fim = $_GET['data_fim'] ?? '';
$metodo = $_GET['metodo'] ?? '';

// Construir query base
$sql = "SELECT p.*, v.id as venda_id, v.data_venda, v.valor_final, 
               u.nome as atendente, c.nome as cliente
        FROM pagamentos p
        LEFT JOIN vendas v ON p.venda_id = v.id
        LEFT JOIN usuarios u ON v.usuario_id = u.id
        LEFT JOIN clientes c ON v.cliente_id = c.id
        WHERE 1=1";

$params = [];
$types = '';

// Aplicar filtros
if ($status !== 'todos') {
    $sql .= " AND p.status = ?";
    $params[] = $status;
    $types .= 's';
}

if (!empty($data_inicio)) {
    $sql .= " AND DATE(p.data_pagamento) >= ?";
    $params[] = $data_inicio;
    $types .= 's';
}

if (!empty($data_fim)) {
    $sql .= " AND DATE(p.data_pagamento) <= ?";
    $params[] = $data_fim;
    $types .= 's';
}

if (!empty($metodo)) {
    $sql .= " AND p.metodo = ?";
    $params[] = $metodo;
    $types .= 's';
}

$sql .= " ORDER BY p.data_pagamento DESC";

// Preparar e executar query
$stmt = $mysqli->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$pagamentos = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Estatísticas
$sql_stats = "SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN status = 'pendente' THEN 1 ELSE 0 END) as pendentes,
    SUM(CASE WHEN status = 'concluido' THEN 1 ELSE 0 END) as concluidos,
    SUM(CASE WHEN status = 'cancelado' THEN 1 ELSE 0 END) as cancelados,
    SUM(CASE WHEN status = 'concluido' THEN valor ELSE 0 END) as total_valor
FROM pagamentos";

if (!empty($data_inicio) || !empty($data_fim)) {
    $sql_stats .= " WHERE 1=1";
    if (!empty($data_inicio)) {
        $sql_stats .= " AND DATE(data_pagamento) >= '$data_inicio'";
    }
    if (!empty($data_fim)) {
        $sql_stats .= " AND DATE(data_pagamento) <= '$data_fim'";
    }
}

$stats_result = $mysqli->query($sql_stats);
$estatisticas = $stats_result->fetch_assoc();

// Processar ações
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['atualizar_status'])) {
        $pagamento_id = $_POST['pagamento_id'];
        $novo_status = $_POST['novo_status'];
        
        $sql_update = "UPDATE pagamentos SET status = ? WHERE id = ?";
        $stmt_update = $mysqli->prepare($sql_update);
        $stmt_update->bind_param("si", $novo_status, $pagamento_id);
        
        if ($stmt_update->execute()) {
            $_SESSION['mensagem'] = "Status do pagamento atualizado com sucesso!";
            $_SESSION['tipo_mensagem'] = "success";
        } else {
            $_SESSION['mensagem'] = "Erro ao atualizar status do pagamento.";
            $_SESSION['tipo_mensagem'] = "error";
        }
        
        header("Location: pagamentos.php");
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestão de Pagamentos - <?php echo $nome_mercearia; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --azul-principal: #1e88e5;
            --azul-escuro: #0d47a1;
            --azul-claro: #bbdefb;
            --branco: #ffffff;
            --cinza-claro: #f5f5f5;
            --cinza-escuro: #424242;
            --verde: #4caf50;
            --vermelho: #f44336;
            --laranja: #ff9800;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background-color: var(--cinza-claro);
            color: var(--cinza-escuro);
        }
        
        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px;
        }
        
        header {
            background-color: var(--azul-principal);
            color: var(--branco);
            padding: 15px 0;
            margin-bottom: 20px;
        }
        
        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .logo {
            font-size: 24px;
            font-weight: bold;
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .page-title {
            margin-bottom: 20px;
            color: var(--azul-escuro);
            border-bottom: 2px solid var(--azul-claro);
            padding-bottom: 10px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .estatisticas {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }
        
        .estatistica-item {
            background-color: var(--branco);
            border-radius: 8px;
            padding: 20px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            text-align: center;
        }
        
        .estatistica-numero {
            font-size: 24px;
            font-weight: bold;
            color: var(--azul-principal);
        }
        
        .estatistica-titulo {
            font-size: 14px;
            color: var(--cinza-escuro);
        }
        
        .filtros {
            background-color: var(--branco);
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        
        .filtros-form {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
        }
        
        .form-group {
            display: flex;
            flex-direction: column;
        }
        
        .form-group label {
            margin-bottom: 5px;
            font-weight: bold;
            font-size: 14px;
        }
        
        .form-control {
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
        }
        
        .btn {
            padding: 10px 15px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-weight: bold;
            transition: background-color 0.3s;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .btn-primary {
            background-color: var(--azul-principal);
            color: var(--branco);
        }
        
        .btn-primary:hover {
            background-color: var(--azul-escuro);
        }
        
        .btn-secondary {
            background-color: var(--cinza-claro);
            color: var(--cinza-escuro);
            border: 1px solid #ccc;
        }
        
        .btn-secondary:hover {
            background-color: #e0e0e0;
        }
        
        .btn-success {
            background-color: var(--verde);
            color: white;
        }
        
        .btn-danger {
            background-color: var(--vermelho);
            color: white;
        }
        
        .btn-warning {
            background-color: var(--laranja);
            color: white;
        }
        
        .tabela-container {
            background-color: var(--branco);
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            overflow-x: auto;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        th, td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }
        
        th {
            background-color: var(--azul-claro);
            font-weight: bold;
            color: var(--azul-escuro);
        }
        
        tr:hover {
            background-color: #f9f9f9;
        }
        
        .status-badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
        }
        
        .status-pendente {
            background-color: #ffecb3;
            color: #f57c00;
        }
        
        .status-concluido {
            background-color: #c8e6c9;
            color: #2e7d32;
        }
        
        .status-cancelado {
            background-color: #ffcdd2;
            color: #d32f2f;
        }
        
        .status-processando {
            background-color: #bbdefb;
            color: #1565c0;
        }
        
        .metodo-badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            background-color: #e3f2fd;
            color: #1565c0;
        }
        
        .acoes {
            display: flex;
            gap: 5px;
        }
        
        .btn-sm {
            padding: 5px 10px;
            font-size: 12px;
        }
        
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
        }
        
        .modal-content {
            background-color: var(--branco);
            margin: 10% auto;
            padding: 20px;
            border-radius: 8px;
            width: 400px;
            max-width: 90%;
        }
        
        .modal-header {
            display: flex;
            justify-content: between;
            align-items: center;
            margin-bottom: 15px;
        }
        
        .close {
            color: #aaa;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
        }
        
        .close:hover {
            color: black;
        }
        
        .mensagem {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 4px;
            display: none;
        }
        
        .mensagem.success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
            display: block;
        }
        
        .mensagem.error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
            display: block;
        }
        
        @media (max-width: 768px) {
            .filtros-form {
                grid-template-columns: 1fr;
            }
            
            .estatisticas {
                grid-template-columns: 1fr;
            }
            
            .acoes {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <header>
        <div class="container header-content">
            <div class="logo"><?php echo $nome_mercearia; ?></div>
            <div class="user-info">
                <span>Olá, <?php echo $_SESSION['usuario_nome'] ?? 'Usuário'; ?></span>
                <a href="notificacoes.php" class="btn btn-secondary btn-sm">
                    <i class="fas fa-bell"></i> Notificações
                </a>
                <a href="dashboard.php" class="btn btn-secondary btn-sm">
                    <i class="fas fa-tachometer-alt"></i> Dashboard
                </a>
                <a href="logout.php" class="btn btn-secondary btn-sm">
                    <i class="fas fa-sign-out-alt"></i> Sair
                </a>
            </div>
        </div>
    </header>
    
    <div class="container">
        <div class="page-title">
            <h1><i class="fas fa-credit-card"></i> Gestão de Pagamentos</h1>
            <a href="vendas.php" class="btn btn-primary">
                <i class="fas fa-plus"></i> Nova Venda
            </a>
        </div>
        
        <!-- Mensagens -->
        <?php if (isset($_SESSION['mensagem'])): ?>
            <div class="mensagem <?php echo $_SESSION['tipo_mensagem']; ?>">
                <?php echo $_SESSION['mensagem']; unset($_SESSION['mensagem']); unset($_SESSION['tipo_mensagem']); ?>
            </div>
        <?php endif; ?>
        
        <!-- Estatísticas -->
        <div class="estatisticas">
            <div class="estatistica-item">
                <div class="estatistica-numero"><?php echo $estatisticas['total']; ?></div>
                <div class="estatistica-titulo">Total de Pagamentos</div>
            </div>
            <div class="estatistica-item">
                <div class="estatistica-numero"><?php echo $estatisticas['pendentes']; ?></div>
                <div class="estatistica-titulo">Pendentes</div>
            </div>
            <div class="estatistica-item">
                <div class="estatistica-numero"><?php echo $estatisticas['concluidos']; ?></div>
                <div class="estatistica-titulo">Concluídos</div>
            </div>
            <div class="estatistica-item">
                <div class="estatistica-numero"><?php echo number_format($estatisticas['total_valor'] ?? 0, 2, ',', '.'); ?> <?php echo $moeda; ?></div>
                <div class="estatistica-titulo">Valor Total</div>
            </div>
        </div>
        
        <!-- Filtros -->
        <div class="filtros">
            <form method="GET" class="filtros-form">
                <div class="form-group">
                    <label for="status">Status</label>
                    <select name="status" id="status" class="form-control">
                        <option value="todos" <?php echo $status === 'todos' ? 'selected' : ''; ?>>Todos</option>
                        <option value="pendente" <?php echo $status === 'pendente' ? 'selected' : ''; ?>>Pendente</option>
                        <option value="processando" <?php echo $status === 'processando' ? 'selected' : ''; ?>>Processando</option>
                        <option value="concluido" <?php echo $status === 'concluido' ? 'selected' : ''; ?>>Concluído</option>
                        <option value="cancelado" <?php echo $status === 'cancelado' ? 'selected' : ''; ?>>Cancelado</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="metodo">Método</label>
                    <select name="metodo" id="metodo" class="form-control">
                        <option value="">Todos</option>
                        <option value="dinheiro" <?php echo $metodo === 'dinheiro' ? 'selected' : ''; ?>>Dinheiro</option>
                        <option value="cartao_credito" <?php echo $metodo === 'cartao_credito' ? 'selected' : ''; ?>>Cartão Crédito</option>
                        <option value="cartao_debito" <?php echo $metodo === 'cartao_debito' ? 'selected' : ''; ?>>Cartão Débito</option>
                        <option value="pix" <?php echo $metodo === 'pix' ? 'selected' : ''; ?>>PIX</option>
                        <option value="transferencia" <?php echo $metodo === 'transferencia' ? 'selected' : ''; ?>>Transferência</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="data_inicio">Data Início</label>
                    <input type="date" name="data_inicio" id="data_inicio" class="form-control" value="<?php echo $data_inicio; ?>">
                </div>
                
                <div class="form-group">
                    <label for="data_fim">Data Fim</label>
                    <input type="date" name="data_fim" id="data_fim" class="form-control" value="<?php echo $data_fim; ?>">
                </div>
                
                <div class="form-group" style="grid-column: 1 / -1; text-align: center;">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-filter"></i> Filtrar
                    </button>
                    <a href="pagamentos.php" class="btn btn-secondary">
                        <i class="fas fa-times"></i> Limpar
                    </a>
                </div>
            </form>
        </div>
        
        <!-- Tabela de Pagamentos -->
        <div class="tabela-container">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Venda</th>
                        <th>Cliente</th>
                        <th>Valor</th>
                        <th>Método</th>
                        <th>Status</th>
                        <th>Data</th>
                        <th>Atendente</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($pagamentos) > 0): ?>
                        <?php foreach ($pagamentos as $pagamento): ?>
                            <tr>
                                <td>#<?php echo $pagamento['id']; ?></td>
                                <td>#<?php echo $pagamento['venda_id']; ?></td>
                                <td><?php echo $pagamento['cliente'] ?? 'Não informado'; ?></td>
                                <td><?php echo number_format($pagamento['valor'], 2, ',', '.'); ?> <?php echo $moeda; ?></td>
                                <td><span class="metodo-badge"><?php echo ucfirst(str_replace('_', ' ', $pagamento['metodo'])); ?></span></td>
                                <td>
                                    <span class="status-badge status-<?php echo $pagamento['status']; ?>">
                                        <?php echo ucfirst($pagamento['status']); ?>
                                    </span>
                                </td>
                                <td><?php echo date('d/m/Y H:i', strtotime($pagamento['data_pagamento'])); ?></td>
                                <td><?php echo $pagamento['atendente']; ?></td>
                                <td class="acoes">
                                    <button class="btn btn-primary btn-sm btn-alterar-status" 
                                            data-id="<?php echo $pagamento['id']; ?>"
                                            data-status="<?php echo $pagamento['status']; ?>">
                                        <i class="fas fa-edit"></i> Alterar
                                    </button>
                                    <a href="vendas.php?acao=detalhes&id=<?php echo $pagamento['venda_id']; ?>" 
                                       class="btn btn-secondary btn-sm">
                                        <i class="fas fa-eye"></i> Ver
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="9" style="text-align: center; padding: 20px;">
                                Nenhum pagamento encontrado com os filtros aplicados.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal Alterar Status -->
    <div id="modalStatus" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Alterar Status do Pagamento</h2>
                <span class="close">&times;</span>
            </div>
            <form method="POST" id="formStatus">
                <input type="hidden" name="pagamento_id" id="pagamento_id">
                <input type="hidden" name="atualizar_status" value="1">
                
                <div class="form-group">
                    <label for="novo_status">Novo Status</label>
                    <select name="novo_status" id="novo_status" class="form-control" required>
                        <option value="pendente">Pendente</option>
                        <option value="processando">Processando</option>
                        <option value="concluido">Concluído</option>
                        <option value="cancelado">Cancelado</option>
                    </select>
                </div>
                
                <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 15px;">
                    <i class="fas fa-save"></i> Salvar Alteração
                </button>
            </form>
        </div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Modal functionality
        const modal = document.getElementById('modalStatus');
        const closeBtn = document.querySelector('.close');
        const statusButtons = document.querySelectorAll('.btn-alterar-status');
        
        statusButtons.forEach(button => {
            button.addEventListener('click', function() {
                const pagamentoId = this.getAttribute('data-id');
                const currentStatus = this.getAttribute('data-status');
                
                document.getElementById('pagamento_id').value = pagamentoId;
                document.getElementById('novo_status').value = currentStatus;
                
                modal.style.display = 'block';
            });
        });
        
        closeBtn.addEventListener('click', function() {
            modal.style.display = 'none';
        });
        
        window.addEventListener('click', function(event) {
            if (event.target === modal) {
                modal.style.display = 'none';
            }
        });
        
        // Auto-hide messages
        const messages = document.querySelectorAll('.mensagem');
        messages.forEach(message => {
            setTimeout(() => {
                message.style.display = 'none';
            }, 5000);
        });
    });
    </script>
</body>
</html>