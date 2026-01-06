<?php
// notificacoes.php
session_start();
require_once 'db.php'; // Arquivo de conexão com o banco

class SistemaNotificacoes {
    private $mysqli;
    
    public function __construct($mysqli) {
        $this->mysqli = $mysqli;
    }
    
    /**
     * Cria uma nova notificação
     */
    public function criarNotificacao($usuario_id, $titulo, $mensagem, $tipo, $url = '') {
        $sql = "INSERT INTO notificacoes (usuario_id, titulo, mensagem, tipo, data_criacao, url) 
                VALUES (?, ?, ?, ?, NOW(), ?)";
        $stmt = $this->mysqli->prepare($sql);
        $stmt->bind_param("issss", $usuario_id, $titulo, $mensagem, $tipo, $url);
        
        $result = $stmt->execute();
        
        // Se for uma notificação em tempo real, enviar via WebSocket (se disponível)
        if ($result && defined('WS_SERVER') && !empty($usuario_id)) {
            $this->enviarNotificacaoTempoReal($usuario_id, [
                'titulo' => $titulo,
                'mensagem' => $mensagem,
                'tipo' => $tipo,
                'url' => $url
            ]);
        }
        
        return $result;
    }
    
    /**
     * Envia notificação em tempo real (simulação - implementação real depende do servidor WebSocket)
     */
    private function enviarNotificacaoTempoReal($usuario_id, $dados) {
        // Em uma implementação real, isso se conectaria a um servidor WebSocket
        // Para este exemplo, vamos apenas registrar no console
        error_log("Notificação em tempo real para usuário $usuario_id: " . json_encode($dados));
    }
    
    /**
     * Marca notificação como lida
     */
    public function marcarComoLida($notificacao_id, $usuario_id) {
        $sql = "UPDATE notificacoes SET lida = 1, data_leitura = NOW() 
                WHERE id = ? AND usuario_id = ?";
        $stmt = $this->mysqli->prepare($sql);
        $stmt->bind_param("ii", $notificacao_id, $usuario_id);
        
        return $stmt->execute();
    }
    
    /**
     * Marca todas as notificações como lidas
     */
    public function marcarTodasComoLidas($usuario_id) {
        $sql = "UPDATE notificacoes SET lida = 1, data_leitura = NOW() 
                WHERE usuario_id = ? AND lida = 0";
        $stmt = $this->mysqli->prepare($sql);
        $stmt->bind_param("i", $usuario_id);
        
        return $stmt->execute();
    }
    
    /**
     * Obtém notificações do usuário
     */
    public function obterNotificacoes($usuario_id, $limit = 10, $nao_lidas = false) {
        $sql = "SELECT * FROM notificacoes WHERE usuario_id = ?";
        
        if ($nao_lidas) {
            $sql .= " AND lida = 0";
        }
        
        $sql .= " ORDER BY data_criacao DESC LIMIT ?";
        
        $stmt = $this->mysqli->prepare($sql);
        $stmt->bind_param("ii", $usuario_id, $limit);
        $stmt->execute();
        
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }
    
    /**
     * Obtém estatísticas de notificações
     */
    public function obterEstatisticas($usuario_id) {
        $sql = "SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN lida = 0 THEN 1 ELSE 0 END) as nao_lidas,
                SUM(CASE WHEN tipo = 'venda' THEN 1 ELSE 0 END) as vendas,
                SUM(CASE WHEN tipo = 'estoque' THEN 1 ELSE 0 END) as estoque,
                SUM(CASE WHEN tipo = 'sistema' THEN 1 ELSE 0 END) as sistema,
                SUM(CASE WHEN tipo = 'outro' THEN 1 ELSE 0 END) as outros
                FROM notificacoes 
                WHERE usuario_id = ?";
        
        $stmt = $this->mysqli->prepare($sql);
        $stmt->bind_param("i", $usuario_id);
        $stmt->execute();
        
        return $stmt->get_result()->fetch_assoc();
    }
    
    /**
     * Verifica estoque baixo e cria notificações
     */
    public function verificarEstoqueBaixo($usuario_admin = 1) {
        $sql = "SELECT id, nome, quantidade_estoque, estoque_minimo 
                FROM produtos 
                WHERE quantidade_estoque <= estoque_minimo AND ativo = 1";
        
        $result = $this->mysqli->query($sql);
        $produtos = $result->fetch_all(MYSQLI_ASSOC);
        
        foreach ($produtos as $produto) {
            $titulo = "Estoque Baixo: " . $produto['nome'];
            $mensagem = "O produto " . $produto['nome'] . " está com estoque baixo. 
                         Quantidade atual: " . $produto['quantidade_estoque'] . 
                         ", Mínimo: " . $produto['estoque_minimo'];
            
            $this->criarNotificacao(
                $usuario_admin, 
                $titulo, 
                $mensagem, 
                'estoque',
                'produtos.php?acao=editar&id=' . $produto['id']
            );
        }
        
        return count($produtos);
    }
    
    /**
     * Verifica pedidos de reposição pendentes
     */
    public function verificarPedidosReposicao($usuario_admin = 1) {
        $sql = "SELECT COUNT(*) as total FROM pedidos_reposicao WHERE status = 'pendente'";
        $result = $this->mysqli->query($sql);
        $row = $result->fetch_assoc();
        
        if ($row['total'] > 0) {
            $titulo = "Pedidos de Reposição Pendentes";
            $mensagem = "Existem " . $row['total'] . " pedidos de reposição pendentes de aprovação.";
            
            $this->criarNotificacao(
                $usuario_admin, 
                $titulo, 
                $mensagem, 
                'estoque',
                'pedidos_reposicao.php?status=pendente'
            );
        }
        
        return $row['total'];
    }
    
    /**
     * Notifica sobre nova venda
     */
    public function notificarVenda($venda_id, $usuario_id) {
        // Obter detalhes da venda
        $sql = "SELECT v.*, u.nome as atendente 
                FROM vendas v 
                JOIN usuarios u ON v.usuario_id = u.id 
                WHERE v.id = ?";
        
        $stmt = $this->mysqli->prepare($sql);
        $stmt->bind_param("i", $venda_id);
        $stmt->execute();
        $venda = $stmt->get_result()->fetch_assoc();
        
        if ($venda) {
            $titulo = "Nova Venda Realizada";
            $mensagem = "Venda #" . $venda_id . " realizada por " . $venda['atendente'] . 
                       " no valor de " . number_format($venda['valor_final'], 2, ',', '.') . " MZN";
            
            $this->criarNotificacao(
                $usuario_id, 
                $titulo, 
                $mensagem, 
                'venda',
                'vendas.php?acao=detalhes&id=' . $venda_id
            );
            
            // Notificar gerentes também
            $this->notificarGerentesVenda($venda_id, $venda);
        }
    }
    
    /**
     * Notifica gerentes sobre vendas importantes
     */
    private function notificarGerentesVenda($venda_id, $venda) {
        // Notificar gerentes sobre vendas acima de 5000 MZN
        if ($venda['valor_final'] > 5000) {
            $sql = "SELECT id FROM usuarios WHERE nivel_acesso IN ('admin', 'gerente') AND id != ?";
            $stmt = $this->mysqli->prepare($sql);
            $stmt->bind_param("i", $venda['usuario_id']);
            $stmt->execute();
            $gerentes = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            
            $titulo = "Venda Importante Realizada";
            $mensagem = "Venda importante #" . $venda_id . " no valor de " . 
                       number_format($venda['valor_final'], 2, ',', '.') . " MZN";
            
            foreach ($gerentes as $gerente) {
                $this->criarNotificacao(
                    $gerente['id'], 
                    $titulo, 
                    $mensagem, 
                    'venda',
                    'vendas.php?acao=detalhes&id=' . $venda_id
                );
            }
        }
    }
    
    /**
     * Notifica sobre pagamentos pendentes
     */
    public function verificarPagamentosPendentes($usuario_admin = 1) {
        $sql = "SELECT COUNT(*) as total FROM pagamentos WHERE status = 'pendente'";
        $result = $this->mysqli->query($sql);
        $row = $result->fetch_assoc();
        
        if ($row['total'] > 0) {
            $titulo = "Pagamentos Pendentes";
            $mensagem = "Existem " . $row['total'] . " pagamentos pendentes de processamento.";
            
            $this->criarNotificacao(
                $usuario_admin, 
                $titulo, 
                $mensagem, 
                'sistema',
                'pagamentos.php?status=pendente'
            );
        }
        
        return $row['total'];
    }
    
    /**
     * Notifica sobre login no sistema
     */
    public function notificarLogin($usuario_id, $ip) {
        $sql = "SELECT nome FROM usuarios WHERE id = ?";
        $stmt = $this->mysqli->prepare($sql);
        $stmt->bind_param("i", $usuario_id);
        $stmt->execute();
        $usuario = $stmt->get_result()->fetch_assoc();
        
        if ($usuario) {
            $titulo = "Login no Sistema";
            $mensagem = "O usuário " . $usuario['nome'] . " fez login no sistema. IP: " . $ip;
            
            $this->criarNotificacao(
                $usuario_id, 
                $titulo, 
                $mensagem, 
                'sistema'
            );
        }
    }
    
    /**
     * Notifica sobre tentativa de acesso não autorizado
     */
    public function notificarTentativaAcesso($email, $ip) {
        $titulo = "Tentativa de Acesso Não Autorizado";
        $mensagem = "Tentativa de acesso com email: " . $email . " IP: " . $ip;
        
        // Enviar para administradores
        $sql = "SELECT id FROM usuarios WHERE nivel_acesso = 'admin'";
        $result = $this->mysqli->query($sql);
        $admins = $result->fetch_all(MYSQLI_ASSOC);
        
        foreach ($admins as $admin) {
            $this->criarNotificacao(
                $admin['id'], 
                $titulo, 
                $mensagem, 
                'sistema',
                'logs.php?tipo=seguranca'
            );
        }
    }
    
    /**
     * Notifica sobre cadastro de novo usuário
     */
    public function notificarCadastroUsuario($novo_usuario_id, $usuario_criador_id) {
        $sql = "SELECT nome FROM usuarios WHERE id = ?";
        $stmt = $this->mysqli->prepare($sql);
        $stmt->bind_param("i", $novo_usuario_id);
        $stmt->execute();
        $novo_usuario = $stmt->get_result()->fetch_assoc();
        
        $sql = "SELECT nome FROM usuarios WHERE id = ?";
        $stmt = $this->mysqli->prepare($sql);
        $stmt->bind_param("i", $usuario_criador_id);
        $stmt->execute();
        $usuario_criador = $stmt->get_result()->fetch_assoc();
        
        if ($novo_usuario && $usuario_criador) {
            $titulo = "Novo Usuário Cadastrado";
            $mensagem = "O usuário " . $usuario_criador['nome'] . " cadastrou o novo usuário: " . $novo_usuario['nome'];
            
            // Notificar administradores
            $sql = "SELECT id FROM usuarios WHERE nivel_acesso = 'admin'";
            $result = $this->mysqli->query($sql);
            $admins = $result->fetch_all(MYSQLI_ASSOC);
            
            foreach ($admins as $admin) {
                $this->criarNotificacao(
                    $admin['id'], 
                    $titulo, 
                    $mensagem, 
                    'sistema',
                    'usuarios.php?acao=editar&id=' . $novo_usuario_id
                );
            }
        }
    }
    
    /**
     * Notifica sobre produtos próximos do vencimento
     */
    public function verificarProdutosVencimento($dias_antes = 7) {
        $sql = "SELECT id, nome, data_validade 
                FROM produtos 
                WHERE data_validade IS NOT NULL 
                AND data_validade <= DATE_ADD(CURDATE(), INTERVAL ? DAY)
                AND data_validade >= CURDATE()
                AND ativo = 1";
        
        $stmt = $this->mysqli->prepare($sql);
        $stmt->bind_param("i", $dias_antes);
        $stmt->execute();
        $result = $stmt->get_result();
        $produtos = $result->fetch_all(MYSQLI_ASSOC);
        
        // Notificar administradores e gerentes
        $sql = "SELECT id FROM usuarios WHERE nivel_acesso IN ('admin', 'gerente')";
        $result = $this->mysqli->query($sql);
        $usuarios = $result->fetch_all(MYSQLI_ASSOC);
        
        foreach ($produtos as $produto) {
            $dias_restantes = floor((strtotime($produto['data_validade']) - time()) / (60 * 60 * 24));
            
            $titulo = "Produto Próximo do Vencimento";
            $mensagem = "O produto " . $produto['nome'] . " vence em " . $dias_restantes . " dias (" . 
                       date('d/m/Y', strtotime($produto['data_validade'])) . ")";
            
            foreach ($usuarios as $usuario) {
                $this->criarNotificacao(
                    $usuario['id'], 
                    $titulo, 
                    $mensagem, 
                    'estoque',
                    'produtos.php?acao=editar&id=' . $produto['id']
                );
            }
        }
        
        return count($produtos);
    }
    
    /**
     * Notifica sobre promoções próximas do término
     */
    public function verificarPromocoesTermino($dias_antes = 3) {
        $sql = "SELECT p.id, p.titulo, p.data_fim, pr.nome as produto
                FROM promocoes p
                JOIN produtos pr ON p.produto_id = pr.id
                WHERE p.data_fim IS NOT NULL 
                AND p.data_fim <= DATE_ADD(CURDATE(), INTERVAL ? DAY)
                AND p.data_fim >= CURDATE()
                AND p.ativo = 1";
        
        $stmt = $this->mysqli->prepare($sql);
        $stmt->bind_param("i", $dias_antes);
        $stmt->execute();
        $result = $stmt->get_result();
        $promocoes = $result->fetch_all(MYSQLI_ASSOC);
        
        // Notificar administradores e gerentes
        $sql = "SELECT id FROM usuarios WHERE nivel_acesso IN ('admin', 'gerente')";
        $result = $this->mysqli->query($sql);
        $usuarios = $result->fetch_all(MYSQLI_ASSOC);
        
        foreach ($promocoes as $promocao) {
            $dias_restantes = floor((strtotime($promocao['data_fim']) - time()) / (60 * 60 * 24));
            
            $titulo = "Promoção Terminando em Breve";
            $mensagem = "A promoção '" . $promocao['titulo'] . "' para o produto " . 
                       $promocao['produto'] . " termina em " . $dias_restantes . " dias";
            
            foreach ($usuarios as $usuario) {
                $this->criarNotificacao(
                    $usuario['id'], 
                    $titulo, 
                    $mensagem, 
                    'sistema',
                    'promocoes.php?acao=editar&id=' . $promocao['id']
                );
            }
        }
        
        return count($promocoes);
    }
}

// Verifica se a conexão com o banco está disponível
if (!isset($mysqli)) {
    die("Erro de conexão com o banco de dados.");
}

// Verifica se o usuário está logado
if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit();
}

$usuario_id = $_SESSION['usuario_id'];
$sistemaNotificacoes = new SistemaNotificacoes($mysqli);

// Processar ações
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['marcar_lida']) && isset($_POST['notificacao_id'])) {
        $sistemaNotificacoes->marcarComoLida($_POST['notificacao_id'], $usuario_id);
        echo json_encode(['success' => true]);
        exit;
    }
    
    if (isset($_POST['marcar_todas_lidas'])) {
        $sistemaNotificacoes->marcarTodasComoLidas($usuario_id);
        header("Location: notificacoes.php");
        exit();
    }
    
    // API para notificações em tempo real
    if (isset($_POST['ajax']) && $_POST['ajax'] == 'get_notificacoes') {
        $nao_lidas = $sistemaNotificacoes->obterNotificacoes($usuario_id, 10, true);
        $estatisticas = $sistemaNotificacoes->obterEstatisticas($usuario_id);
        
        echo json_encode([
            'nao_lidas' => $nao_lidas,
            'total_nao_lidas' => count($nao_lidas),
            'estatisticas' => $estatisticas
        ]);
        exit;
    }
}

// Obter notificações do usuário
$notificacoes = $sistemaNotificacoes->obterNotificacoes($usuario_id, 20);
$nao_lidas = $sistemaNotificacoes->obterNotificacoes($usuario_id, 0, true);
$quantidade_nao_lidas = count($nao_lidas);
$estatisticas = $sistemaNotificacoes->obterEstatisticas($usuario_id);

// Obter nome da mercearia das configurações
$config_result = $mysqli->query("SELECT nome_mercearia FROM configuracoes LIMIT 1");
$config = $config_result->fetch_assoc();
$nome_mercearia = $config['nome_mercearia'] ?? 'Mercearia Sistema';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Notificações - <?php echo $nome_mercearia; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --azul-principal: #1e88e5;
            --azul-escuro: #0d47a1;
            --azul-claro: #bbdefb;
            --branco: #ffffff;
            --cinza-claro: #f5f5f5;
            --cinza-escuro: #424242;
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
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        
        header {
            background-color: var(--azul-principal);
            color: var(--branco);
            padding: 15px 0;
            margin-bottom: 20px;
            position: sticky;
            top: 0;
            z-index: 1000;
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
        
        .notificacao-badge {
            background-color: #f44336;
            color: white;
            border-radius: 50%;
            width: 25px;
            height: 25px;
            display: flex;
            justify-content: center;
            align-items: center;
            font-size: 14px;
            position: relative;
            cursor: pointer;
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
            display: flex;
            gap: 15px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }
        
        .estatistica-item {
            background-color: var(--branco);
            border-radius: 8px;
            padding: 15px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            flex: 1;
            min-width: 200px;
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
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }
        
        .filtro-btn {
            padding: 8px 15px;
            border: 1px solid var(--azul-claro);
            border-radius: 20px;
            background: var(--branco);
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .filtro-btn.active, .filtro-btn:hover {
            background: var(--azul-principal);
            color: var(--branco);
        }
        
        .actions {
            margin-bottom: 20px;
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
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
        
        .btn-danger {
            background-color: #f44336;
            color: white;
        }
        
        .btn-danger:hover {
            background-color: #d32f2f;
        }
        
        .notificacoes-list {
            background-color: var(--branco);
            border-radius: 5px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        
        .notificacao-item {
            padding: 15px;
            border-bottom: 1px solid #eee;
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            transition: background-color 0.3s;
        }
        
        .notificacao-item:hover {
            background-color: #f9f9f9;
        }
        
        .notificacao-item:last-child {
            border-bottom: none;
        }
        
        .notificacao-item.nao-lida {
            background-color: #e3f2fd;
            border-left: 4px solid var(--azul-principal);
        }
        
        .notificacao-conteudo {
            flex: 1;
        }
        
        .notificacao-titulo {
            font-weight: bold;
            margin-bottom: 5px;
            color: var(--azul-escuro);
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .notificacao-mensagem {
            margin-bottom: 5px;
            color: var(--cinza-escuro);
        }
        
        .notificacao-data {
            font-size: 12px;
            color: #757575;
        }
        
        .notificacao-acoes {
            display: flex;
            gap: 10px;
        }
        
        .btn-sm {
            padding: 5px 10px;
            font-size: 12px;
        }
        
        .empty-state {
            text-align: center;
            padding: 40px;
            color: #9e9e9e;
        }
        
        .empty-state i {
            font-size: 48px;
            margin-bottom: 15px;
            display: block;
        }
        
        .tipo-badge {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: bold;
        }
        
        .tipo-venda {
            background-color: #c8e6c9;
            color: #2e7d32;
        }
        
        .tipo-estoque {
            background-color: #ffecb3;
            color: #f57c00;
        }
        
        .tipo-sistema {
            background-color: #bbdefb;
            color: #1565c0;
        }
        
        .tipo-outro {
            background-color: #e1bee7;
            color: #7b1fa2;
        }
        
        .notificacao-toast {
            position: fixed;
            top: 20px;
            right: 20px;
            background: white;
            border-left: 4px solid var(--azul-principal);
            border-radius: 4px;
            padding: 15px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
            max-width: 350px;
            z-index: 10000;
            display: flex;
            gap: 10px;
            animation: slideIn 0.3s forwards;
        }
        
        .notificacao-toast.fade-out {
            animation: slideOut 0.3s forwards;
        }
        
        .notificacao-toast.conteudo {
            flex: 1;
        }
        
        .notificacao-toast.fechar {
            background: none;
            border: none;
            cursor: pointer;
            font-size: 16px;
            color: #999;
        }
        
        @keyframes slideIn {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
        
        @keyframes slideOut {
            from { transform: translateX(0); opacity: 1; }
            to { transform: translateX(100%); opacity: 0; }
        }
        
        .loading {
            text-align: center;
            padding: 20px;
        }
        
        .loading::after {
            content: "";
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid #f3f3f3;
            border-top: 3px solid var(--azul-principal);
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        @media (max-width: 768px) {
            .notificacao-item {
                flex-direction: column;
            }
            
            .notificacao-acoes {
                margin-top: 10px;
                align-self: flex-end;
            }
            
            .estatistica-item {
                min-width: 100%;
            }
        }
    </style>
</head>
<body>

<?php include 'includes/header_admin1.php'; ?>

<!--
    <header>
        <div class="container header-content">
            <div class="logo"><?php echo $nome_mercearia; ?></div>
            <div class="user-info">
                <span>Olá, <?php echo $_SESSION['usuario_nome'] ?? 'Usuário'; ?></span>
                <a href="notificacoes.php" class="notificacao-badge" title="Notificações" id="badge-notificacoes">
                    <?php echo $quantidade_nao_lidas; ?>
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
    -->
    
    <div class="container">
        <div class="page-title">
            <h1><i class="fas fa-bell"></i> Notificações</h1>
            <div id="atualizar-container">
                <button class="btn btn-secondary btn-sm" id="btn-atualizar">
                    <i class="fas fa-sync-alt"></i> Atualizar
                </button>
            </div>
        </div>
        
        <div class="estatisticas">
            <div class="estatistica-item">
                <div class="estatistica-numero"><?php echo $estatisticas['total'] ?? 0; ?></div>
                <div class="estatistica-titulo">Total</div>
            </div>
            <div class="estatistica-item">
                <div class="estatistica-numero"><?php echo $estatisticas['nao_lidas'] ?? 0; ?></div>
                <div class="estatistica-titulo">Não Lidas</div>
            </div>
            <div class="estatistica-item">
                <div class="estatistica-numero"><?php echo $estatisticas['vendas'] ?? 0; ?></div>
                <div class="estatistica-titulo">Vendas</div>
            </div>
            <div class="estatistica-item">
                <div class="estatistica-numero"><?php echo $estatisticas['estoque'] ?? 0; ?></div>
                <div class="estatistica-titulo">Estoque</div>
            </div>
        </div>
        
        <div class="filtros">
            <button class="filtro-btn active" data-filtro="todas">Todas</button>
            <button class="filtro-btn" data-filtro="nao-lidas">Não Lidas</button>
            <button class="filtro-btn" data-filtro="venda">Vendas</button>
            <button class="filtro-btn" data-filtro="estoque">Estoque</button>
            <button class="filtro-btn" data-filtro="sistema">Sistema</button>
        </div>
        
        <div class="actions">
            <form method="POST" style="display: inline;">
                <button type="submit" name="marcar_todas_lidas" class="btn btn-primary">
                    <i class="fas fa-check-double"></i> Marcar Todas como Lidas
                </button>
            </form>
            <button class="btn btn-danger" id="btn-limpar-todas">
                <i class="fas fa-trash"></i> Limpar Todas
            </button>
            <a href="dashboard.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Voltar ao Dashboard
            </a>
        </div>
        
        <div class="notificacoes-list" id="lista-notificacoes">
            <?php if (count($notificacoes) > 0): ?>
                <?php foreach ($notificacoes as $notificacao): ?>
                    <div class="notificacao-item <?php echo $notificacao['lida'] ? '' : 'nao-lida'; ?>" data-tipo="<?php echo $notificacao['tipo']; ?>">
                        <div class="notificacao-conteudo">
                            <div class="notificacao-titulo">
                                <span class="tipo-badge tipo-<?php echo $notificacao['tipo']; ?>">
                                    <?php echo ucfirst($notificacao['tipo']); ?>
                                </span>
                                <?php echo $notificacao['titulo']; ?>
                            </div>
                            <div class="notificacao-mensagem">
                                <?php echo $notificacao['mensagem']; ?>
                            </div>
                            <div class="notificacao-data">
                                <?php echo date('d/m/Y H:i', strtotime($notificacao['data_criacao'])); ?>
                            </div>
                        </div>
                        <div class="notificacao-acoes">
                            <?php if (!$notificacao['lida']): ?>
                                <form method="POST" style="display: inline;" class="form-marcar-lida">
                                    <input type="hidden" name="notificacao_id" value="<?php echo $notificacao['id']; ?>">
                                    <button type="button" name="marcar_lida" class="btn btn-primary btn-sm btn-marcar-lida">
                                        <i class="fas fa-check"></i> Marcar como Lida
                                    </button>
                                </form>
                            <?php endif; ?>
                            <?php if (!empty($notificacao['url'])): ?>
                                <a href="<?php echo $notificacao['url']; ?>" class="btn btn-secondary btn-sm">
                                    <i class="fas fa-external-link-alt"></i> Ver Detalhes
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-bell-slash"></i>
                    <h3>Nenhuma notificação</h3>
                    <p>Você não possui notificações no momento.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
    $(document).ready(function() {
        // Variáveis globais
        let intervaloAtualizacao;
        const usuarioId = <?php echo $usuario_id; ?>;
        
        // Função para atualizar notificações
        function atualizarNotificacoes() {
            $.ajax({
                url: 'notificacoes_admin.php',
                type: 'POST',
                data: {
                    ajax: 'get_notificacoes'
                },
                success: function(response) {
                    const data = JSON.parse(response);
                    atualizarBadge(data.total_nao_lidas);
                    // Aqui você pode atualizar a lista de notificações se necessário
                }
            });
        }
        
        // Atualizar badge de notificações
        function atualizarBadge(numero) {
            $('#badge-notificacoes').text(numero);
        }
        
        // Marcar notificação como lida via AJAX
        $('.btn-marcar-lida').on('click', function() {
            const form = $(this).closest('form');
            const notificacaoId = form.find('input[name="notificacao_id"]').val();
            const notificacaoItem = form.closest('.notificacao-item');
            
            $.ajax({
                url: 'notificacoes_admin.php',
                type: 'POST',
                data: {
                    marcar_lida: true,
                    notificacao_id: notificacaoId
                },
                success: function() {
                    notificacaoItem.removeClass('nao-lida');
                    form.remove();
                    atualizarNotificacoes(); // Atualizar contador
                }
            });
        });
        
        // Filtrar notificações
        $('.filtro-btn').on('click', function() {
            const filtro = $(this).data('filtro');
            
            // Ativar botão clicado e desativar outros
            $('.filtro-btn').removeClass('active');
            $(this).addClass('active');
            
            // Mostrar/ocultar notificações com base no filtro
            $('.notificacao-item').each(function() {
                if (filtro === 'todas') {
                    $(this).show();
                } else if (filtro === 'nao-lidas') {
                    $(this).toggle($(this).hasClass('nao-lida'));
                } else {
                    $(this).toggle($(this).data('tipo') === filtro);
                }
            });
        });
        
        // Botão de atualizar
        $('#btn-atualizar').on('click', function() {
            const btn = $(this);
            btn.prop('disabled', true).html('<i class="fas fa-sync-alt fa-spin"></i> Atualizando...');
            
            // Recarregar a página após um breve delay para ver a animação
            setTimeout(function() {
                location.reload();
            }, 500);
        });
        
        // Botão para limpar todas as notificações
        $('#btn-limpar-todas').on('click', function() {
            if (confirm('Tem certeza que deseja limpar todas as notificações? Esta ação não pode ser desfeita.')) {
                // Implementar lógica para limpar notificações
                alert('Funcionalidade de limpar todas as notificações será implementada em breve.');
            }
        });
        
        // Iniciar atualização automática a cada 30 segundos
        intervaloAtualizacao = setInterval(atualizarNotificacoes, 30000);
        
        // Simular notificações em tempo real (para demonstração)
        function simularNotificacaoTempoReal() {
            const tipos = ['venda', 'estoque', 'sistema'];
            const tipo = tipos[Math.floor(Math.random() * tipos.length)];
            
            const titulos = {
                'venda': 'Nova Venda Realizada',
                'estoque': 'Alerta de Estoque Baixo',
                'sistema': 'Atualização do Sistema'
            };
            
            const mensagens = {
                'venda': 'Uma nova venda foi registrada no valor de 2.500,00 MZN',
                'estoque': 'O produto Arroz está com estoque abaixo do mínimo',
                'sistema': 'Backup do sistema realizado com sucesso'
            };
            
            // Criar toast de notificação
            criarToastNotificacao(titulos[tipo], mensagens[tipo], tipo);
            
            // Atualizar contador
            const badge = $('#badge-notificacoes');
            badge.text(parseInt(badge.text()) + 1);
        }
        
        // Criar toast de notificação
        function criarToastNotificacao(titulo, mensagem, tipo) {
            const toast = $('<div>').addClass('notificacao-toast');
            const icon = tipo === 'venda' ? 'fa-shopping-cart' : 
                        tipo === 'estoque' ? 'fa-boxes' : 'fa-info-circle';
            
            toast.html(`
                <i class="fas ${icon} fa-2x tipo-${tipo}"></i>
                <div class="conteudo">
                    <div class="notificacao-titulo">${titulo}</div>
                    <div class="notificacao-mensagem">${mensagem}</div>
                </div>
                <button class="fechar">&times;</button>
            `);
            
            $('body').append(toast);
            
            // Fechar toast após 5 segundos
            setTimeout(() => {
                toast.addClass('fade-out');
                setTimeout(() => toast.remove(), 300);
            }, 5000);
            
            // Fechar ao clicar no botão
            toast.find('.fechar').on('click', function() {
                toast.addClass('fade-out');
                setTimeout(() => toast.remove(), 300);
            });
        }
        
        // Simular notificação a cada 60 segundos (apenas para demonstração)
        // setInterval(simularNotificacaoTempoReal, 60000);
        
        // Para demonstração, vamos simular uma notificação após 3 segundos
        setTimeout(simularNotificacaoTempoReal, 3000);
    });
    </script>
</body>
</html>