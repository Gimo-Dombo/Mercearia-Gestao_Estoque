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
        $sql = "SELECT n.*, 
                       (SELECT nome FROM usuarios WHERE id = n.usuario_id) as remetente
                FROM notificacoes n 
                WHERE n.usuario_id = ?";
        
        if ($nao_lidas) {
            $sql .= " AND n.lida = 0";
        }
        
        $sql .= " ORDER BY n.data_criacao DESC LIMIT ?";
        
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
                SUM(CASE WHEN tipo = 'outro' THEN 1 ELSE 0 END) as outros,
                SUM(CASE WHEN lida = 0 AND tipo = 'venda' THEN 1 ELSE 0 END) as vendas_nao_lidas,
                SUM(CASE WHEN lida = 0 AND tipo = 'estoque' THEN 1 ELSE 0 END) as estoque_nao_lidas,
                SUM(CASE WHEN lida = 0 AND tipo = 'sistema' THEN 1 ELSE 0 END) as sistema_nao_lidas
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
        $sql = "SELECT id, nome, quantidade_estoque, estoque_minimo, unidade_medida
                FROM produtos 
                WHERE quantidade_estoque <= estoque_minimo 
                AND ativo = 1 
                AND quantidade_estoque > 0";
        
        $result = $this->mysqli->query($sql);
        $produtos = $result->fetch_all(MYSQLI_ASSOC);
        
        foreach ($produtos as $produto) {
            $titulo = "⚠️ Estoque Baixo: " . $produto['nome'];
            $mensagem = "O produto " . $produto['nome'] . " está com estoque baixo. 
                         Quantidade atual: " . $produto['quantidade_estoque'] . " " . $produto['unidade_medida'] . 
                         ", Mínimo: " . $produto['estoque_minimo'] . " " . $produto['unidade_medida'];
            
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
     * Verifica produtos com estoque zerado
     */
    public function verificarEstoqueZerado($usuario_admin = 1) {
        $sql = "SELECT id, nome, unidade_medida
                FROM produtos 
                WHERE quantidade_estoque = 0 
                AND ativo = 1";
        
        $result = $this->mysqli->query($sql);
        $produtos = $result->fetch_all(MYSQLI_ASSOC);
        
        foreach ($produtos as $produto) {
            $titulo = "🚫 Estoque Esgotado: " . $produto['nome'];
            $mensagem = "O produto " . $produto['nome'] . " está com estoque zerado. 
                         É necessário fazer um pedido de reposição urgente.";
            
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
            $titulo = "📦 Pedidos de Reposição Pendentes";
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
        $sql = "SELECT v.*, u.nome as atendente, c.nome as cliente_nome
                FROM vendas v 
                JOIN usuarios u ON v.usuario_id = u.id 
                LEFT JOIN clientes c ON v.cliente_id = c.id
                WHERE v.id = ?";
        
        $stmt = $this->mysqli->prepare($sql);
        $stmt->bind_param("i", $venda_id);
        $stmt->execute();
        $venda = $stmt->get_result()->fetch_assoc();
        
        if ($venda) {
            $cliente_info = $venda['cliente_nome'] ? " para " . $venda['cliente_nome'] : "";
            $titulo = "💰 Nova Venda #" . $venda_id;
            $mensagem = "Venda realizada por " . $venda['atendente'] . $cliente_info . 
                       " no valor de " . number_format($venda['valor_final'], 2, ',', '.') . " MZN";
            
            $this->criarNotificacao(
                $usuario_id, 
                $titulo, 
                $mensagem, 
                'venda',
                'vendas.php?acao=detalhes&id=' . $venda_id
            );
            
            // Notificar gerentes também para vendas importantes
            $this->notificarGerentesVenda($venda_id, $venda);
        }
    }
    
    /**
     * Notifica gerentes sobre vendas importantes
     */
    private function notificarGerentesVenda($venda_id, $venda) {
        // Notificar gerentes sobre vendas acima de 5000 MZN
        if ($venda['valor_final'] > 5000) {
            $sql = "SELECT id FROM usuarios WHERE nivel_acesso IN ('admin', 'gerente') AND id != ? AND ativo = 1";
            $stmt = $this->mysqli->prepare($sql);
            $stmt->bind_param("i", $venda['usuario_id']);
            $stmt->execute();
            $gerentes = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            
            $titulo = "🎯 Venda Importante #" . $venda_id;
            $mensagem = "Venda de alto valor realizada: " . 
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
            $titulo = "💳 Pagamentos Pendentes";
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
            $titulo = "🔐 Login no Sistema";
            $mensagem = "O usuário " . $usuario['nome'] . " fez login no sistema. IP: " . $ip . " - " . date('d/m/Y H:i');
            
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
        $titulo = "🚫 Tentativa de Acesso Não Autorizado";
        $mensagem = "Tentativa de acesso com email: " . $email . " IP: " . $ip . " - " . date('d/m/Y H:i:s');
        
        // Enviar para administradores
        $sql = "SELECT id FROM usuarios WHERE nivel_acesso = 'admin' AND ativo = 1";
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
            $titulo = "👤 Novo Usuário Cadastrado";
            $mensagem = "O usuário " . $usuario_criador['nome'] . " cadastrou o novo usuário: " . $novo_usuario['nome'];
            
            // Notificar administradores
            $sql = "SELECT id FROM usuarios WHERE nivel_acesso = 'admin' AND ativo = 1";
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
        $sql = "SELECT id FROM usuarios WHERE nivel_acesso IN ('admin', 'gerente') AND ativo = 1";
        $result = $this->mysqli->query($sql);
        $usuarios = $result->fetch_all(MYSQLI_ASSOC);
        
        foreach ($produtos as $produto) {
            $dias_restantes = floor((strtotime($produto['data_validade']) - time()) / (60 * 60 * 24));
            
            $titulo = "⏰ Produto Próximo do Vencimento: " . $produto['nome'];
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
     * Notifica sobre produtos vencidos
     */
    public function verificarProdutosVencidos() {
        $sql = "SELECT id, nome, data_validade 
                FROM produtos 
                WHERE data_validade IS NOT NULL 
                AND data_validade < CURDATE()
                AND ativo = 1";
        
        $result = $this->mysqli->query($sql);
        $produtos = $result->fetch_all(MYSQLI_ASSOC);
        
        // Notificar administradores e gerentes
        $sql = "SELECT id FROM usuarios WHERE nivel_acesso IN ('admin', 'gerente') AND ativo = 1";
        $result = $this->mysqli->query($sql);
        $usuarios = $result->fetch_all(MYSQLI_ASSOC);
        
        foreach ($produtos as $produto) {
            $titulo = "❌ Produto Vencido: " . $produto['nome'];
            $mensagem = "O produto " . $produto['nome'] . " está vencido desde " . 
                       date('d/m/Y', strtotime($produto['data_validade']));
            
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
        $sql = "SELECT id FROM usuarios WHERE nivel_acesso IN ('admin', 'gerente') AND ativo = 1";
        $result = $this->mysqli->query($sql);
        $usuarios = $result->fetch_all(MYSQLI_ASSOC);
        
        foreach ($promocoes as $promocao) {
            $dias_restantes = floor((strtotime($promocao['data_fim']) - time()) / (60 * 60 * 24));
            
            $titulo = "🏷️ Promoção Terminando: " . $promocao['titulo'];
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
    
    /**
     * Notifica sobre caixa aberto há muito tempo
     */
    public function verificarCaixaAbertoLongo($horas_limite = 12) {
        $sql = "SELECT c.id, c.data_abertura, u.nome as usuario
                FROM caixa c
                JOIN usuarios u ON c.usuario_id = u.id
                WHERE c.status = 'aberto' 
                AND c.data_abertura <= DATE_SUB(NOW(), INTERVAL ? HOUR)";
        
        $stmt = $this->mysqli->prepare($sql);
        $stmt->bind_param("i", $horas_limite);
        $stmt->execute();
        $result = $stmt->get_result();
        $caixas = $result->fetch_all(MYSQLI_ASSOC);
        
        // Notificar administradores
        $sql = "SELECT id FROM usuarios WHERE nivel_acesso = 'admin' AND ativo = 1";
        $result = $this->mysqli->query($sql);
        $admins = $result->fetch_all(MYSQLI_ASSOC);
        
        foreach ($caixas as $caixa) {
            $horas_aberto = round((time() - strtotime($caixa['data_abertura'])) / 3600, 1);
            
            $titulo = "⏰ Caixa Aberto há Muito Tempo";
            $mensagem = "O caixa do usuário " . $caixa['usuario'] . " está aberto há " . $horas_aberto . " horas";
            
            foreach ($admins as $admin) {
                $this->criarNotificacao(
                    $admin['id'], 
                    $titulo, 
                    $mensagem, 
                    'sistema',
                    'caixa.php?acao=detalhes&id=' . $caixa['id']
                );
            }
        }
        
        return count($caixas);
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
    
    if (isset($_POST['excluir_notificacao']) && isset($_POST['notificacao_id'])) {
        $sql = "DELETE FROM notificacoes WHERE id = ? AND usuario_id = ?";
        $stmt = $mysqli->prepare($sql);
        $stmt->bind_param("ii", $_POST['notificacao_id'], $usuario_id);
        $stmt->execute();
        
        header("Location: notificacoes.php");
        exit();
    }
    
    if (isset($_POST['excluir_todas_lidas'])) {
        $sql = "DELETE FROM notificacoes WHERE usuario_id = ? AND lida = 1";
        $stmt = $mysqli->prepare($sql);
        $stmt->bind_param("i", $usuario_id);
        $stmt->execute();
        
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

// Verificar se há notificações do sistema pendentes
$notificacoes_sistema_nao_lidas = $estatisticas['sistema_nao_lidas'] ?? 0;
$notificacoes_estoque_nao_lidas = $estatisticas['estoque_nao_lidas'] ?? 0;
$notificacoes_vendas_nao_lidas = $estatisticas['vendas_nao_lidas'] ?? 0;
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
            --verde: #4caf50;
            --vermelho: #f44336;
            --laranja: #ff9800;
            --roxo: #9c27b0;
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
            transition: transform 0.2s;
            cursor: pointer;
        }
        
        .estatistica-item:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.15);
        }
        
        .estatistica-numero {
            font-size: 28px;
            font-weight: bold;
            margin-bottom: 5px;
        }
        
        .estatistica-titulo {
            font-size: 14px;
            color: var(--cinza-escuro);
        }
        
        .estatistica-total .estatistica-numero {
            color: var(--azul-principal);
        }
        
        .estatistica-nao-lidas .estatistica-numero {
            color: var(--vermelho);
        }
        
        .estatistica-vendas .estatistica-numero {
            color: var(--verde);
        }
        
        .estatistica-estoque .estatistica-numero {
            color: var(--laranja);
        }
        
        .filtros {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            flex-wrap: wrap;
            background-color: var(--branco);
            padding: 15px;
            border-radius: 8px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        
        .filtro-btn {
            padding: 10px 20px;
            border: 2px solid var(--azul-claro);
            border-radius: 25px;
            background: var(--branco);
            cursor: pointer;
            transition: all 0.3s;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .filtro-btn.active, .filtro-btn:hover {
            background: var(--azul-principal);
            color: var(--branco);
            border-color: var(--azul-principal);
        }
        
        .filtro-btn .badge {
            background-color: var(--vermelho);
            color: white;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
        }
        
        .actions {
            margin-bottom: 20px;
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            background-color: var(--branco);
            padding: 15px;
            border-radius: 8px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        
        .btn {
            padding: 12px 20px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: bold;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        .btn-primary {
            background-color: var(--azul-principal);
            color: var(--branco);
        }
        
        .btn-primary:hover {
            background-color: var(--azul-escuro);
            transform: translateY(-1px);
        }
        
        .btn-secondary {
            background-color: var(--cinza-claro);
            color: var(--cinza-escuro);
            border: 1px solid #ccc;
        }
        
        .btn-secondary:hover {
            background-color: #e0e0e0;
            transform: translateY(-1px);
        }
        
        .btn-danger {
            background-color: var(--vermelho);
            color: white;
        }
        
        .btn-danger:hover {
            background-color: #d32f2f;
            transform: translateY(-1px);
        }
        
        .btn-success {
            background-color: var(--verde);
            color: white;
        }
        
        .notificacoes-list {
            background-color: var(--branco);
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        
        .notificacao-item {
            padding: 20px;
            border-bottom: 1px solid #eee;
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            transition: all 0.3s;
            position: relative;
        }
        
        .notificacao-item:hover {
            background-color: #f9f9f9;
            transform: translateX(5px);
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
            padding-right: 15px;
        }
        
        .notificacao-titulo {
            font-weight: bold;
            margin-bottom: 8px;
            color: var(--azul-escuro);
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 16px;
        }
        
        .notificacao-mensagem {
            margin-bottom: 8px;
            color: var(--cinza-escuro);
            line-height: 1.5;
        }
        
        .notificacao-info {
            display: flex;
            gap: 15px;
            font-size: 12px;
            color: #757575;
        }
        
        .notificacao-acoes {
            display: flex;
            gap: 10px;
        }
        
        .notificacao-acoes button {
            background: none;
            border: none;
            cursor: pointer;
            color: #757575;
            font-size: 14px;
            transition: color 0.3s;
        }
        
        .notificacao-acoes button:hover {
            color: var(--azul-principal);
        }
        
        .notificacao-venda {
            border-left-color: var(--verde);
        }
        
        .notificacao-estoque {
            border-left-color: var(--laranja);
        }
        
        .notificacao-sistema {
            border-left-color: var(--roxo);
        }
        
        .notificacao-outro {
            border-left-color: var(--cinza-escuro);
        }
        
        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: #757575;
        }
        
        .empty-state i {
            font-size: 48px;
            margin-bottom: 15px;
            color: #e0e0e0;
        }
        
        .empty-state h3 {
            margin-bottom: 10px;
            color: #9e9e9e;
        }
        
        .tipo-badge {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: bold;
        }
        
        .badge-venda {
            background-color: #e8f5e9;
            color: var(--verde);
        }
        
        .badge-estoque {
            background-color: #fff3e0;
            color: var(--laranja);
        }
        
        .badge-sistema {
            background-color: #f3e5f5;
            color: var(--roxo);
        }
        
        .badge-outro {
            background-color: #f5f5f5;
            color: var(--cinza-escuro);
        }
        
        .notificacao-url {
            color: var(--azul-principal);
            text-decoration: none;
            font-size: 14px;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        
        .notificacao-url:hover {
            text-decoration: underline;
        }
        
        @media (max-width: 768px) {
            .estatisticas {
                grid-template-columns: 1fr 1fr;
            }
            
            .notificacao-item {
                flex-direction: column;
                gap: 15px;
            }
            
            .notificacao-acoes {
                align-self: flex-end;
            }
            
            .filtros {
                flex-direction: column;
            }
            
            .filtro-btn {
                width: 100%;
                justify-content: center;
            }
        }
        
        @media (max-width: 480px) {
            .estatisticas {
                grid-template-columns: 1fr;
            }
            
            .actions {
                flex-direction: column;
            }
            
            .btn {
                width: 100%;
                justify-content: center;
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
                <a href="dashboard.php" class="btn btn-secondary">Voltar ao Dashboard</a>
            </div>
        </div>
    </header>
    -->
    
    <div class="container">
        <div class="page-title">
            <h1><i class="fas fa-bell"></i> Sistema de Notificações</h1>
            <span class="notificacao-badge" id="badge-notificacoes"><?php echo $quantidade_nao_lidas; ?></span>
        </div>
        
        <div class="estatisticas">
            <div class="estatistica-item estatistica-total">
                <div class="estatistica-numero"><?php echo $estatisticas['total'] ?? 0; ?></div>
                <div class="estatistica-titulo">Total de Notificações</div>
            </div>
            
            <div class="estatistica-item estatistica-nao-lidas">
                <div class="estatistica-numero"><?php echo $estatisticas['nao_lidas'] ?? 0; ?></div>
                <div class="estatistica-titulo">Não Lidas</div>
            </div>
            
            <div class="estatistica-item estatistica-vendas">
                <div class="estatistica-numero"><?php echo $estatisticas['vendas'] ?? 0; ?></div>
                <div class="estatistica-titulo">Notificações de Vendas</div>
            </div>
            
            <div class="estatistica-item estatistica-estoque">
                <div class="estatistica-numero"><?php echo $estatisticas['estoque'] ?? 0; ?></div>
                <div class="estatistica-titulo">Notificações de Estoque</div>
            </div>
        </div>
        
        <div class="filtros">
            <button class="filtro-btn active" data-filtro="todas">
                <i class="fas fa-list"></i> Todas
                <span class="badge"><?php echo $estatisticas['total'] ?? 0; ?></span>
            </button>
            
            <button class="filtro-btn" data-filtro="nao-lidas">
                <i class="fas fa-envelope"></i> Não Lidas
                <span class="badge"><?php echo $estatisticas['nao_lidas'] ?? 0; ?></span>
            </button>
            
            <button class="filtro-btn" data-filtro="vendas">
                <i class="fas fa-shopping-cart"></i> Vendas
                <span class="badge"><?php echo $estatisticas['vendas'] ?? 0; ?></span>
            </button>
            
            <button class="filtro-btn" data-filtro="estoque">
                <i class="fas fa-boxes"></i> Estoque
                <span class="badge"><?php echo $estatisticas['estoque'] ?? 0; ?></span>
            </button>
            
            <button class="filtro-btn" data-filtro="sistema">
                <i class="fas fa-cog"></i> Sistema
                <span class="badge"><?php echo $estatisticas['sistema'] ?? 0; ?></span>
            </button>
        </div>
        
        <div class="actions">
            <form method="POST" style="display: inline;">
                <button type="submit" name="marcar_todas_lidas" class="btn btn-primary">
                    <i class="fas fa-check-double"></i> Marcar Todas como Lidas
                </button>
            </form>
            
            <form method="POST" style="display: inline;">
                <button type="submit" name="excluir_todas_lidas" class="btn btn-danger" 
                        onclick="return confirm('Tem certeza que deseja excluir todas as notificações lidas?')">
                    <i class="fas fa-trash"></i> Excluir Notificações Lidas
                </button>
            </form>
            
            <button class="btn btn-secondary" id="btn-atualizar">
                <i class="fas fa-sync"></i> Atualizar
            </button>
        </div>
        
        <div class="notificacoes-list">
            <?php if (count($notificacoes) > 0): ?>
                <?php foreach ($notificacoes as $notificacao): ?>
                    <div class="notificacao-item <?php echo $notificacao['lida'] ? '' : 'nao-lida'; ?> notificacao-<?php echo $notificacao['tipo']; ?>">
                        <div class="notificacao-conteudo">
                            <div class="notificacao-titulo">
                                <?php echo $notificacao['titulo']; ?>
                                <span class="tipo-badge badge-<?php echo $notificacao['tipo']; ?>">
                                    <?php echo ucfirst($notificacao['tipo']); ?>
                                </span>
                            </div>
                            
                            <div class="notificacao-mensagem">
                                <?php echo nl2br($notificacao['mensagem']); ?>
                            </div>
                            
                            <div class="notificacao-info">
                                <span><i class="far fa-clock"></i> <?php echo date('d/m/Y H:i', strtotime($notificacao['data_criacao'])); ?></span>
                                
                                <?php if ($notificacao['lida'] && $notificacao['data_leitura']): ?>
                                    <span><i class="far fa-eye"></i> Lida em: <?php echo date('d/m/Y H:i', strtotime($notificacao['data_leitura'])); ?></span>
                                <?php endif; ?>
                                
                                <?php if (!empty($notificacao['url'])): ?>
                                    <a href="<?php echo $notificacao['url']; ?>" class="notificacao-url">
                                        <i class="fas fa-external-link-alt"></i> Ver detalhes
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="notificacao-acoes">
                            <?php if (!$notificacao['lida']): ?>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="notificacao_id" value="<?php echo $notificacao['id']; ?>">
                                    <button type="submit" name="marcar_lida" title="Marcar como lida">
                                        <i class="far fa-check-circle"></i>
                                    </button>
                                </form>
                            <?php endif; ?>
                            
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="notificacao_id" value="<?php echo $notificacao['id']; ?>">
                                <button type="submit" name="excluir_notificacao" title="Excluir notificação" 
                                        onclick="return confirm('Tem certeza que deseja excluir esta notificação?')">
                                    <i class="far fa-trash-alt"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty-state">
                    <i class="far fa-bell-slash"></i>
                    <h3>Nenhuma notificação encontrada</h3>
                    <p>Quando você receber notificações, elas aparecerão aqui.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Filtros de notificações
        document.querySelectorAll('.filtro-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const filtro = this.getAttribute('data-filtro');
                
                // Atualizar botão ativo
                document.querySelectorAll('.filtro-btn').forEach(b => b.classList.remove('active'));
                this.classList.add('active');
                
                // Filtrar notificações (simulação - em produção seria uma requisição ao servidor)
                document.querySelectorAll('.notificacao-item').forEach(item => {
                    if (filtro === 'todas') {
                        item.style.display = 'flex';
                    } else if (filtro === 'nao-lidas') {
                        if (item.classList.contains('nao-lida')) {
                            item.style.display = 'flex';
                        } else {
                            item.style.display = 'none';
                        }
                    } else {
                        if (item.classList.contains('notificacao-' + filtro)) {
                            item.style.display = 'flex';
                        } else {
                            item.style.display = 'none';
                        }
                    }
                });
            });
        });
        
        // Atualizar página
        document.getElementById('btn-atualizar').addEventListener('click', function() {
            location.reload();
        });
        
        // Atualização automática a cada 30 segundos
        setInterval(function() {
            // Atualizar contador de notificações não lidas
            fetch('notificacoes.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'ajax=get_notificacoes'
            })
            .then(response => response.json())
            .then(data => {
                document.getElementById('badge-notificacoes').textContent = data.total_nao_lidas;
            })
            .catch(error => console.error('Erro ao atualizar notificações:', error));
        }, 30000);
    </script>
</body>
</html>