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
     * Cria uma nova notificação com dados reais
     */
    public function criarNotificacao($usuario_id, $titulo, $mensagem, $tipo, $url = '', $dados_extras = null) {
        // Se dados_extras for fornecido, serializa para JSON
        $dados_json = $dados_extras ? json_encode($dados_extras) : null;
        
        $sql = "INSERT INTO notificacoes (usuario_id, titulo, mensagem, tipo, data_criacao, url, dados_extras) 
                VALUES (?, ?, ?, ?, NOW(), ?, ?)";
        $stmt = $this->mysqli->prepare($sql);
        $stmt->bind_param("isssss", $usuario_id, $titulo, $mensagem, $tipo, $url, $dados_json);
        
        $result = $stmt->execute();
        
        if ($result && !empty($usuario_id)) {
            $this->enviarNotificacaoTempoReal($usuario_id, [
                'id' => $stmt->insert_id,
                'titulo' => $titulo,
                'mensagem' => $mensagem,
                'tipo' => $tipo,
                'url' => $url,
                'data_criacao' => date('Y-m-d H:i:s'),
                'dados_extras' => $dados_extras
            ]);
        }
        
        return $result;
    }
    
    /**
     * Envia notificação em tempo real via Server-Sent Events
     */
    private function enviarNotificacaoTempoReal($usuario_id, $dados) {
        // Registrar em arquivo de log para consumo pelo SSE
        $log_data = [
            'usuario_id' => $usuario_id,
            'notificacao' => $dados,
            'timestamp' => time()
        ];
        
        $log_file = __DIR__ . '/notificacoes_sse.log';
        file_put_contents($log_file, json_encode($log_data) . "\n", FILE_APPEND | LOCK_EX);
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
     * Remove notificações antigas (mais de 30 dias)
     */
    public function limparNotificacoesAntigas($usuario_id = null) {
        $sql = "DELETE FROM notificacoes 
                WHERE data_criacao < DATE_SUB(NOW(), INTERVAL 30 DAY)";
        
        if ($usuario_id) {
            $sql .= " AND usuario_id = ?";
            $stmt = $this->mysqli->prepare($sql);
            $stmt->bind_param("i", $usuario_id);
        } else {
            $stmt = $this->mysqli->prepare($sql);
        }
        
        return $stmt->execute();
    }
    
    /**
     * Obtém notificações do usuário com dados reais
     */
    public function obterNotificacoes($usuario_id, $limit = 20, $nao_lidas = false, $offset = 0) {
        $sql = "SELECT n.*, 
                       u.nome as usuario_nome,
                       u.foto_perfil as usuario_foto
                FROM notificacoes n
                LEFT JOIN usuarios u ON n.usuario_id = u.id
                WHERE n.usuario_id = ?";
        
        if ($nao_lidas) {
            $sql .= " AND n.lida = 0";
        }
        
        $sql .= " ORDER BY n.data_criacao DESC LIMIT ? OFFSET ?";
        
        $stmt = $this->mysqli->prepare($sql);
        $stmt->bind_param("iii", $usuario_id, $limit, $offset);
        $stmt->execute();
        
        $notificacoes = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        
        // Processar dados extras
        foreach ($notificacoes as &$notificacao) {
            if (!empty($notificacao['dados_extras'])) {
                $notificacao['dados_extras'] = json_decode($notificacao['dados_extras'], true);
            }
        }
        
        return $notificacoes;
    }
    
    /**
     * Obtém estatísticas de notificações com dados reais
     */
    public function obterEstatisticas($usuario_id) {
        $sql = "SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN lida = 0 THEN 1 ELSE 0 END) as nao_lidas,
                SUM(CASE WHEN tipo = 'venda' THEN 1 ELSE 0 END) as vendas,
                SUM(CASE WHEN tipo = 'estoque' THEN 1 ELSE 0 END) as estoque,
                SUM(CASE WHEN tipo = 'sistema' THEN 1 ELSE 0 END) as sistema,
                SUM(CASE WHEN tipo = 'financeiro' THEN 1 ELSE 0 END) as financeiro,
                SUM(CASE WHEN tipo = 'cliente' THEN 1 ELSE 0 END) as cliente,
                SUM(CASE WHEN tipo = 'outro' THEN 1 ELSE 0 END) as outros,
                MAX(data_criacao) as ultima_notificacao
                FROM notificacoes 
                WHERE usuario_id = ?";
        
        $stmt = $this->mysqli->prepare($sql);
        $stmt->bind_param("i", $usuario_id);
        $stmt->execute();
        
        return $stmt->get_result()->fetch_assoc();
    }
    
    /**
     * Verifica estoque baixo com dados reais
     */
    public function verificarEstoqueBaixo($usuario_admin = 1) {
        $sql = "SELECT p.id, p.nome, p.quantidade_estoque, p.estoque_minimo, 
                       p.unidade_medida, f.nome as fornecedor
                FROM produtos p
                LEFT JOIN fornecedores f ON p.fornecedor_id = f.id
                WHERE p.quantidade_estoque <= p.estoque_minimo 
                AND p.ativo = 1
                AND p.quantidade_estoque > 0";
        
        $result = $this->mysqli->query($sql);
        $produtos = $result->fetch_all(MYSQLI_ASSOC);
        
        foreach ($produtos as $produto) {
            $titulo = "⏳ Estoque Baixo: " . $produto['nome'];
            $mensagem = "O produto " . $produto['nome'] . " está com estoque crítico. \n";
            $mensagem .= "Quantidade atual: " . $produto['quantidade_estoque'] . " " . $produto['unidade_medida'] . "\n";
            $mensagem .= "Mínimo recomendado: " . $produto['estoque_minimo'] . " " . $produto['unidade_medida'];
            
            if ($produto['fornecedor']) {
                $mensagem .= "\nFornecedor: " . $produto['fornecedor'];
            }
            
            $this->criarNotificacao(
                $usuario_admin, 
                $titulo, 
                $mensagem, 
                'estoque',
                'produtos.php?acao=editar&id=' . $produto['id'],
                [
                    'produto_id' => $produto['id'],
                    'quantidade_atual' => $produto['quantidade_estoque'],
                    'estoque_minimo' => $produto['estoque_minimo'],
                    'fornecedor' => $produto['fornecedor']
                ]
            );
        }
        
        return count($produtos);
    }
    
    /**
     * Verifica produtos com estoque zerado
     */
    public function verificarEstoqueZerado($usuario_admin = 1) {
        $sql = "SELECT p.id, p.nome, p.unidade_medida, f.nome as fornecedor
                FROM produtos p
                LEFT JOIN fornecedores f ON p.fornecedor_id = f.id
                WHERE p.quantidade_estoque = 0 
                AND p.ativo = 1";
        
        $result = $this->mysqli->query($sql);
        $produtos = $result->fetch_all(MYSQLI_ASSOC);
        
        foreach ($produtos as $produto) {
            $titulo = "❌ Estoque Zerado: " . $produto['nome'];
            $mensagem = "O produto " . $produto['nome'] . " está com estoque zerado. \n";
            $mensagem .= "É necessário fazer um pedido de reposição urgentemente.";
            
            if ($produto['fornecedor']) {
                $mensagem .= "\nFornecedor: " . $produto['fornecedor'];
            }
            
            $this->criarNotificacao(
                $usuario_admin, 
                $titulo, 
                $mensagem, 
                'estoque',
                'produtos.php?acao=editar&id=' . $produto['id'],
                [
                    'produto_id' => $produto['id'],
                    'fornecedor' => $produto['fornecedor'],
                    'urgente' => true
                ]
            );
        }
        
        return count($produtos);
    }
    
    /**
     * Verifica pedidos de reposição pendentes com dados reais
     */
    public function verificarPedidosReposicao($usuario_admin = 1) {
        $sql = "SELECT pr.id, pr.data_pedido, p.nome as produto_nome, 
                       u.nome as solicitante, pr.quantidade, pr.status
                FROM pedidos_reposicao pr
                JOIN produtos p ON pr.produto_id = p.id
                JOIN usuarios u ON pr.usuario_id = u.id
                WHERE pr.status = 'pendente'";
        
        $result = $this->mysqli->query($sql);
        $pedidos = $result->fetch_all(MYSQLI_ASSOC);
        
        if (count($pedidos) > 0) {
            $titulo = "📦 Pedidos de Reposição Pendentes";
            $mensagem = "Existem " . count($pedidos) . " pedidos de reposição pendentes de aprovação:\n\n";
            
            foreach ($pedidos as $pedido) {
                $mensagem .= "• " . $pedido['produto_nome'] . " - " . $pedido['quantidade'] . " unidades\n";
                $mensagem .= "  Solicitante: " . $pedido['solicitante'] . "\n";
                $mensagem .= "  Data: " . date('d/m/Y', strtotime($pedido['data_pedido'])) . "\n\n";
            }
            
            $this->criarNotificacao(
                $usuario_admin, 
                $titulo, 
                $mensagem, 
                'estoque',
                'pedidos_reposicao.php?status=pendente',
                [
                    'total_pedidos' => count($pedidos),
                    'pedidos' => $pedidos
                ]
            );
        }
        
        return count($pedidos);
    }
    
    /**
     * Notifica sobre nova venda com dados reais
     */
    public function notificarVenda($venda_id, $usuario_id) {
        // Obter detalhes completos da venda
        $sql = "SELECT v.*, u.nome as atendente, u.foto_perfil,
                       c.nome as cliente_nome, c.telefone as cliente_telefone,
                       COUNT(iv.id) as total_itens
                FROM vendas v 
                JOIN usuarios u ON v.usuario_id = u.id
                LEFT JOIN clientes c ON v.cliente_id = c.id
                LEFT JOIN itens_venda iv ON v.id = iv.venda_id
                WHERE v.id = ?
                GROUP BY v.id";
        
        $stmt = $this->mysqli->prepare($sql);
        $stmt->bind_param("i", $venda_id);
        $stmt->execute();
        $venda = $stmt->get_result()->fetch_assoc();
        
        if ($venda) {
            $titulo = "💰 Nova Venda #" . $venda_id;
            $mensagem = "Venda realizada por " . $venda['atendente'] . "\n";
            $mensagem .= "Valor: " . number_format($venda['valor_final'], 2, ',', '.') . " MZN\n";
            $mensagem .= "Itens: " . $venda['total_itens'] . " produtos\n";
            
            if ($venda['cliente_nome']) {
                $mensagem .= "Cliente: " . $venda['cliente_nome'];
            }
            
            $this->criarNotificacao(
                $usuario_id, 
                $titulo, 
                $mensagem, 
                'venda',
                'vendas.php?acao=detalhes&id=' . $venda_id,
                [
                    'venda_id' => $venda_id,
                    'valor' => $venda['valor_final'],
                    'cliente' => $venda['cliente_nome'],
                    'itens' => $venda['total_itens'],
                    'metodo_pagamento' => $venda['metodo_pagamento']
                ]
            );
            
            // Notificar gerentes sobre vendas importantes
            $this->notificarGerentesVenda($venda_id, $venda);
        }
    }
    
    /**
     * Notifica gerentes sobre vendas importantes com dados reais
     */
    private function notificarGerentesVenda($venda_id, $venda) {
        // Notificar gerentes sobre vendas acima de 5000 MZN
        if ($venda['valor_final'] > 5000) {
            $sql = "SELECT id, nome FROM usuarios 
                    WHERE nivel_acesso IN ('admin', 'gerente') 
                    AND id != ? 
                    AND ativo = 1";
            $stmt = $this->mysqli->prepare($sql);
            $stmt->bind_param("i", $venda['usuario_id']);
            $stmt->execute();
            $gerentes = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            
            $titulo = "🎯 Venda Importante #" . $venda_id;
            $mensagem = "Venda de alto valor realizada!\n";
            $mensagem .= "Valor: " . number_format($venda['valor_final'], 2, ',', '.') . " MZN\n";
            $mensagem .= "Atendente: " . $venda['atendente'] . "\n";
            
            if ($venda['cliente_nome']) {
                $mensagem .= "Cliente: " . $venda['cliente_nome'];
            }
            
            foreach ($gerentes as $gerente) {
                $this->criarNotificacao(
                    $gerente['id'], 
                    $titulo, 
                    $mensagem, 
                    'venda',
                    'vendas.php?acao=detalhes&id=' . $venda_id,
                    [
                        'venda_id' => $venda_id,
                        'valor' => $venda['valor_final'],
                        'atendente' => $venda['atendente'],
                        'cliente' => $venda['cliente_nome'],
                        'importante' => true
                    ]
                );
            }
        }
    }
    
    /**
     * Notifica sobre pagamentos pendentes com dados reais
     */
    public function verificarPagamentosPendentes($usuario_admin = 1) {
        $sql = "SELECT p.*, v.id as venda_id, v.valor_final,
                       c.nome as cliente_nome, c.telefone
                FROM pagamentos p
                JOIN vendas v ON p.venda_id = v.id
                LEFT JOIN clientes c ON v.cliente_id = c.id
                WHERE p.status = 'pendente'";
        
        $result = $this->mysqli->query($sql);
        $pagamentos = $result->fetch_all(MYSQLI_ASSOC);
        
        if (count($pagamentos) > 0) {
            $titulo = "💳 Pagamentos Pendentes";
            $mensagem = "Existem " . count($pagamentos) . " pagamentos pendentes:\n\n";
            
            $total_pendente = 0;
            foreach ($pagamentos as $pagamento) {
                $mensagem .= "• Venda #" . $pagamento['venda_id'] . " - ";
                $mensagem .= number_format($pagamento['valor'], 2, ',', '.') . " MZN\n";
                
                if ($pagamento['cliente_nome']) {
                    $mensagem .= "  Cliente: " . $pagamento['cliente_nome'] . "\n";
                }
                
                $mensagem .= "  Método: " . ucfirst(str_replace('_', ' ', $pagamento['metodo'])) . "\n\n";
                
                $total_pendente += $pagamento['valor'];
            }
            
            $mensagem .= "Total pendente: " . number_format($total_pendente, 2, ',', '.') . " MZN";
            
            $this->criarNotificacao(
                $usuario_admin, 
                $titulo, 
                $mensagem, 
                'financeiro',
                'pagamentos.php?status=pendente',
                [
                    'total_pagamentos' => count($pagamentos),
                    'total_valor' => $total_pendente,
                    'pagamentos' => $pagamentos
                ]
            );
        }
        
        return count($pagamentos);
    }
    
    /**
     * Notifica sobre login no sistema com dados reais
     */
    public function notificarLogin($usuario_id, $ip, $user_agent) {
        $sql = "SELECT nome, foto_perfil FROM usuarios WHERE id = ?";
        $stmt = $this->mysqli->prepare($sql);
        $stmt->bind_param("i", $usuario_id);
        $stmt->execute();
        $usuario = $stmt->get_result()->fetch_assoc();
        
        if ($usuario) {
            $titulo = "🔐 Login Realizado";
            $mensagem = "Olá " . $usuario['nome'] . "!\n";
            $mensagem .= "Seu login foi realizado com sucesso.\n";
            $mensagem .= "IP: " . $ip . "\n";
            $mensagem .= "Data: " . date('d/m/Y H:i:s');
            
            // Detectar dispositivo
            $dispositivo = 'Computador';
            if (strpos($user_agent, 'Mobile') !== false) {
                $dispositivo = 'Mobile';
            } elseif (strpos($user_agent, 'Tablet') !== false) {
                $dispositivo = 'Tablet';
            }
            
            $this->criarNotificacao(
                $usuario_id, 
                $titulo, 
                $mensagem, 
                'sistema',
                '',
                [
                    'ip' => $ip,
                    'dispositivo' => $dispositivo,
                    'user_agent' => $user_agent,
                    'hora_login' => date('H:i:s')
                ]
            );
        }
    }
    
    /**
     * Notifica sobre tentativa de acesso não autorizado com dados reais
     */
    public function notificarTentativaAcesso($email, $ip, $user_agent) {
        $titulo = "🚫 Tentativa de Acesso Não Autorizado";
        $mensagem = "Tentativa de acesso com credenciais inválidas:\n";
        $mensagem .= "Email: " . $email . "\n";
        $mensagem .= "IP: " . $ip . "\n";
        $mensagem .= "Data: " . date('d/m/Y H:i:s') . "\n";
        $mensagem .= "Dispositivo: " . $user_agent;
        
        // Enviar para administradores
        $sql = "SELECT id FROM usuarios WHERE nivel_acesso = 'admin' AND ativo = 1";
        $result = $this->mysqli->query($sql);
        $admins = $result->fetch_all(MYSQLI_ASSOC);
        
        foreach ($admins as $admin) {
            $this->criarNotificacao(
                $admin['id'], 
                $titulo, 
                $mensagem, 
                'seguranca',
                'logs.php?tipo=seguranca',
                [
                    'email_tentativa' => $email,
                    'ip' => $ip,
                    'user_agent' => $user_agent,
                    'timestamp' => time()
                ]
            );
        }
    }
    
    /**
     * Notifica sobre cadastro de novo usuário com dados reais
     */
    public function notificarCadastroUsuario($novo_usuario_id, $usuario_criador_id) {
        $sql = "SELECT nome, email, nivel_acesso, foto_perfil FROM usuarios WHERE id = ?";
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
            $titulo = "👥 Novo Usuário Cadastrado";
            $mensagem = "O usuário " . $usuario_criador['nome'] . " cadastrou:\n";
            $mensagem .= "Nome: " . $novo_usuario['nome'] . "\n";
            $mensagem .= "Email: " . $novo_usuario['email'] . "\n";
            $mensagem .= "Nível: " . ucfirst($novo_usuario['nivel_acesso']) . "\n";
            $mensagem .= "Data: " . date('d/m/Y H:i');
            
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
                    'usuarios.php?acao=editar&id=' . $novo_usuario_id,
                    [
                        'novo_usuario' => $novo_usuario,
                        'criador' => $usuario_criador['nome'],
                        'data_cadastro' => date('Y-m-d H:i:s')
                    ]
                );
            }
        }
    }
    
    /**
     * Notifica sobre produtos próximos do vencimento com dados reais
     */
    public function verificarProdutosVencimento($dias_antes = 7) {
        $sql = "SELECT p.id, p.nome, p.data_validade, p.quantidade_estoque,
                       p.unidade_medida, f.nome as fornecedor
                FROM produtos p
                LEFT JOIN fornecedores f ON p.fornecedor_id = f.id
                WHERE p.data_validade IS NOT NULL 
                AND p.data_validade <= DATE_ADD(CURDATE(), INTERVAL ? DAY)
                AND p.data_validade >= CURDATE()
                AND p.ativo = 1
                ORDER BY p.data_validade ASC";
        
        $stmt = $this->mysqli->prepare($sql);
        $stmt->bind_param("i", $dias_antes);
        $stmt->execute();
        $result = $stmt->get_result();
        $produtos = $result->fetch_all(MYSQLI_ASSOC);
        
        // Agrupar por data de vencimento
        $produtos_por_data = [];
        foreach ($produtos as $produto) {
            $data_validade = date('Y-m-d', strtotime($produto['data_validade']));
            $produtos_por_data[$data_validade][] = $produto;
        }
        
        // Notificar administradores e gerentes
        $sql = "SELECT id FROM usuarios WHERE nivel_acesso IN ('admin', 'gerente') AND ativo = 1";
        $result = $this->mysqli->query($sql);
        $usuarios = $result->fetch_all(MYSQLI_ASSOC);
        
        foreach ($produtos_por_data as $data => $produtos_data) {
            $dias_restantes = floor((strtotime($data) - time()) / (60 * 60 * 24));
            
            $titulo = "⚠️ Produtos Vencendo em " . $dias_restantes . " dias";
            $mensagem = "Os seguintes produtos vencem em " . $dias_restantes . " dias (" . 
                       date('d/m/Y', strtotime($data)) . "):\n\n";
            
            foreach ($produtos_data as $produto) {
                $mensagem .= "• " . $produto['nome'] . " - " . $produto['quantidade_estoque'] . " " . $produto['unidade_medida'] . "\n";
                
                if ($produto['fornecedor']) {
                    $mensagem .= "  Fornecedor: " . $produto['fornecedor'] . "\n";
                }
                
                $mensagem .= "\n";
            }
            
            foreach ($usuarios as $usuario) {
                $this->criarNotificacao(
                    $usuario['id'], 
                    $titulo, 
                    $mensagem, 
                    'estoque',
                    'produtos.php?vencimento=' . $data,
                    [
                        'data_vencimento' => $data,
                        'dias_restantes' => $dias_restantes,
                        'total_produtos' => count($produtos_data),
                        'produtos' => $produtos_data
                    ]
                );
            }
        }
        
        return count($produtos);
    }
    
    /**
     * Notifica sobre promoções próximas do término com dados reais
     */
    public function verificarPromocoesTermino($dias_antes = 3) {
        $sql = "SELECT p.id, p.titulo, p.data_fim, p.desconto,
                       pr.nome as produto_nome, pr.preco_venda,
                       ROUND(pr.preco_venda * (1 - p.desconto/100), 2) as preco_promocional
                FROM promocoes p
                JOIN produtos pr ON p.produto_id = pr.id
                WHERE p.data_fim IS NOT NULL 
                AND p.data_fim <= DATE_ADD(CURDATE(), INTERVAL ? DAY)
                AND p.data_fim >= CURDATE()
                AND p.ativo = 1
                ORDER BY p.data_fim ASC";
        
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
            
            $titulo = "🏷️ Promoção Terminando em " . $dias_restantes . " dias";
            $mensagem = "A promoção '" . $promocao['titulo'] . "' termina em " . $dias_restantes . " dias\n";
            $mensagem .= "Produto: " . $promocao['produto_nome'] . "\n";
            $mensagem .= "Desconto: " . $promocao['desconto'] . "%\n";
            $mensagem .= "Preço normal: " . number_format($promocao['preco_venda'], 2, ',', '.') . " MZN\n";
            $mensagem .= "Preço promocional: " . number_format($promocao['preco_promocional'], 2, ',', '.') . " MZN\n";
            $mensagem .= "Data final: " . date('d/m/Y', strtotime($promocao['data_fim']));
            
            foreach ($usuarios as $usuario) {
                $this->criarNotificacao(
                    $usuario['id'], 
                    $titulo, 
                    $mensagem, 
                    'marketing',
                    'promocoes.php?acao=editar&id=' . $promocao['id'],
                    [
                        'promocao_id' => $promocao['id'],
                        'dias_restantes' => $dias_restantes,
                        'desconto' => $promocao['desconto'],
                        'produto' => $promocao['produto_nome'],
                        'preco_promocional' => $promocao['preco_promocional']
                    ]
                );
            }
        }
        
        return count($promocoes);
    }
    
    /**
     * Notifica sobre clientes aniversariantes
     */
    public function notificarAniversariantes($usuario_admin = 1) {
        $sql = "SELECT id, nome, telefone, email, data_nascimento
                FROM clientes 
                WHERE MONTH(data_nascimento) = MONTH(CURDATE())
                AND DAY(data_nascimento) = DAY(CURDATE())
                AND ativo = 1";
        
        $result = $this->mysqli->query($sql);
        $clientes = $result->fetch_all(MYSQLI_ASSOC);
        
        if (count($clientes) > 0) {
            $titulo = "🎂 Clientes Aniversariantes de Hoje";
            $mensagem = "Os seguintes clientes estão completando anos hoje:\n\n";
            
            foreach ($clientes as $cliente) {
                $idade = date('Y') - date('Y', strtotime($cliente['data_nascimento']));
                $mensagem .= "• " . $cliente['nome'] . " - " . $idade . " anos\n";
                
                if ($cliente['telefone']) {
                    $mensagem .= "  Tel: " . $cliente['telefone'] . "\n";
                }
                
                if ($cliente['email']) {
                    $mensagem .= "  Email: " . $cliente['email'] . "\n";
                }
                
                $mensagem .= "\n";
            }
            
            $mensagem .= "Que tal enviar uma mensagem de parabéns?";
            
            $this->criarNotificacao(
                $usuario_admin, 
                $titulo, 
                $mensagem, 
                'cliente',
                'clientes.php?aniversariantes=hoje',
                [
                    'total_clientes' => count($clientes),
                    'clientes' => $clientes,
                    'data' => date('d/m/Y')
                ]
            );
        }
        
        return count($clientes);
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
    
    if (isset($_POST['limpar_antigas'])) {
        $sistemaNotificacoes->limparNotificacoesAntigas($usuario_id);
        $_SESSION['mensagem'] = "Notificações antigas removidas!";
        $_SESSION['tipo_mensagem'] = "success";
        header("Location: notificacoes.php");
        exit();
    }
    
    // API para notificações em tempo real
    if (isset($_POST['ajax'])) {
        if ($_POST['ajax'] == 'get_notificacoes') {
            $pagina = $_POST['pagina'] ?? 1;
            $limite = $_POST['limite'] ?? 10;
            $offset = ($pagina - 1) * $limite;
            $filtro = $_POST['filtro'] ?? 'todas';
            
            $nao_lidas = ($filtro === 'nao-lidas');
            $notificacoes = $sistemaNotificacoes->obterNotificacoes($usuario_id, $limite, $nao_lidas, $offset);
            $estatisticas = $sistemaNotificacoes->obterEstatisticas($usuario_id);
            
            echo json_encode([
                'notificacoes' => $notificacoes,
                'total_nao_lidas' => $estatisticas['nao_lidas'] ?? 0,
                'estatisticas' => $estatisticas,
                'pagina' => $pagina,
                'tem_mais' => count($notificacoes) === $limite
            ]);
            exit;
        }
    }
}

// Obter parâmetros de filtro
$filtro = $_GET['filtro'] ?? 'todas';
$pagina = max(1, intval($_GET['pagina'] ?? 1));
$limite = 20;
$offset = ($pagina - 1) * $limite;

// Obter notificações do usuário
$nao_lidas = ($filtro === 'nao-lidas');
$notificacoes = $sistemaNotificacoes->obterNotificacoes($usuario_id, $limite, $nao_lidas, $offset);
$estatisticas = $sistemaNotificacoes->obterEstatisticas($usuario_id);
$quantidade_nao_lidas = $estatisticas['nao_lidas'] ?? 0;

// Obter nome da mercearia das configurações
$config_result = $mysqli->query("SELECT nome_mercearia, logo_path FROM configuracoes LIMIT 1");
$config = $config_result->fetch_assoc();
$nome_mercearia = $config['nome_mercearia'] ?? 'Mercearia Sistema';
$logo_mercearia = $config['logo_path'] ?? '';

// Verificar se é uma requisição SSE
if (isset($_GET['sse']) && $_GET['sse'] == '1') {
    header('Content-Type: text/event-stream');
    header('Cache-Control: no-cache');
    header('Connection: keep-alive');
    
    // Timeout de 1 hora para SSE
    set_time_limit(3600);
    
    $ultimo_id = $_SERVER['HTTP_LAST_EVENT_ID'] ?? 0;
    
    while (true) {
        // Verificar novas notificações para o usuário
        $novas_notificacoes = $sistemaNotificacoes->obterNotificacoes($usuario_id, 10, true, 0);
        
        if (count($novas_notificacoes) > 0) {
            foreach ($novas_notificacoes as $notificacao) {
                if ($notificacao['id'] > $ultimo_id) {
                    echo "id: " . $notificacao['id'] . "\n";
                    echo "event: nova-notificacao\n";
                    echo "data: " . json_encode($notificacao) . "\n\n";
                    ob_flush();
                    flush();
                    $ultimo_id = $notificacao['id'];
                }
            }
        }
        
        // Dormir por 5 segundos antes de verificar novamente
        sleep(5);
    }
    
    exit;
}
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
            --rosa: #e91e63;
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
            line-height: 1.6;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        
        header {
            background: linear-gradient(135deg, var(--azul-principal), var(--azul-escuro));
            color: var(--branco);
            padding: 15px 0;
            margin-bottom: 25px;
            position: sticky;
            top: 0;
            z-index: 1000;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0 20px;
        }
        
        .logo {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 24px;
            font-weight: bold;
        }
        
        .logo-img {
            width: 40px;
            height: 40px;
            border-radius: 8px;
            object-fit: cover;
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(45deg, var(--azul-principal), var(--roxo));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            font-size: 16px;
        }
        
        .notificacao-badge {
            background: linear-gradient(45deg, var(--vermelho), var(--laranja));
            color: white;
            border-radius: 50%;
            width: 25px;
            height: 25px;
            display: flex;
            justify-content: center;
            align-items: center;
            font-size: 12px;
            font-weight: bold;
            position: relative;
            cursor: pointer;
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.1); }
            100% { transform: scale(1); }
        }
        
        .page-title {
            margin-bottom: 25px;
            color: var(--azul-escuro);
            border-bottom: 2px solid var(--azul-claro);
            padding-bottom: 15px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
        }
        
        .page-title h1 {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .estatisticas {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 25px;
        }
        
        .estatistica-item {
            background: linear-gradient(135deg, var(--branco), #f8f9fa);
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            text-align: center;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            border: 1px solid #e9ecef;
        }
        
        .estatistica-item:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 20px rgba(0,0,0,0.12);
        }
        
        .estatistica-numero {
            font-size: 28px;
            font-weight: bold;
            margin-bottom: 8px;
            background: linear-gradient(135deg, var(--azul-principal), var(--azul-escuro));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .estatistica-titulo {
            font-size: 14px;
            color: var(--cinza-escuro);
            font-weight: 500;
        }
        
        .filtros {
            display: flex;
            gap: 12px;
            margin-bottom: 25px;
            flex-wrap: wrap;
            padding: 15px;
            background: var(--branco);
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.06);
        }
        
        .filtro-btn {
            padding: 10px 20px;
            border: 2px solid var(--azul-claro);
            border-radius: 25px;
            background: var(--branco);
            cursor: pointer;
            transition: all 0.3s ease;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .filtro-btn.active, .filtro-btn:hover {
            background: linear-gradient(135deg, var(--azul-principal), var(--azul-escuro));
            color: var(--branco);
            border-color: var(--azul-principal);
            transform: translateY(-2px);
        }
        
        .filtro-btn i {
            font-size: 14px;
        }
        
        .actions {
            display: flex;
            gap: 15px;
            margin-bottom: 25px;
            flex-wrap: wrap;
        }
        
        .btn {
            padding: 12px 20px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
            font-size: 14px;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, var(--azul-principal), var(--azul-escuro));
            color: var(--branco);
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(30, 136, 229, 0.3);
        }
        
        .btn-secondary {
            background: var(--branco);
            color: var(--cinza-escuro);
            border: 2px solid #e9ecef;
        }
        
        .btn-secondary:hover {
            background: #f8f9fa;
            border-color: var(--azul-claro);
            transform: translateY(-2px);
        }
        
        .btn-success {
            background: linear-gradient(135deg, var(--verde), #2e7d32);
            color: white;
        }
        
        .btn-danger {
            background: linear-gradient(135deg, var(--vermelho), #c62828);
            color: white;
        }
        
        .btn-warning {
            background: linear-gradient(135deg, var(--laranja), #ef6c00);
            color: white;
        }
        
        .btn-info {
            background: linear-gradient(135deg, var(--roxo), #6a1b9a);
            color: white;
        }
        
        .notificacoes-list {
            background: var(--branco);
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            overflow: hidden;
            margin-bottom: 30px;
        }
        
        .notificacao-item {
            padding: 20px;
            border-bottom: 1px solid #f1f3f4;
            display: flex;
            gap: 15px;
            align-items: flex-start;
            transition: all 0.3s ease;
            position: relative;
        }
        
        .notificacao-item:hover {
            background: #fafbfc;
            transform: translateX(5px);
        }
        
        .notificacao-item:last-child {
            border-bottom: none;
        }
        
        .notificacao-item.nao-lida {
            background: linear-gradient(90deg, #e3f2fd 0%, #f8fbff 100%);
            border-left: 4px solid var(--azul-principal);
        }
        
        .notificacao-icone {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            flex-shrink: 0;
        }
        
        .icone-venda {
            background: linear-gradient(135deg, #c8e6c9, #4caf50);
            color: white;
        }
        
        .icone-estoque {
            background: linear-gradient(135deg, #ffecb3, #ff9800);
            color: white;
        }
        
        .icone-sistema {
            background: linear-gradient(135deg, #bbdefb, #2196f3);
            color: white;
        }
        
        .icone-financeiro {
            background: linear-gradient(135deg, #f8bbd0, #e91e63);
            color: white;
        }
        
        .icone-cliente {
            background: linear-gradient(135deg, #e1bee7, #9c27b0);
            color: white;
        }
        
        .icone-seguranca {
            background: linear-gradient(135deg, #ffcdd2, #f44336);
            color: white;
        }
        
        .icone-marketing {
            background: linear-gradient(135deg, #ffe0b2, #ff9800);
            color: white;
        }
        
        .notificacao-conteudo {
            flex: 1;
            min-width: 0;
        }
        
        .notificacao-titulo {
            font-weight: 600;
            margin-bottom: 8px;
            color: var(--azul-escuro);
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }
        
        .notificacao-mensagem {
            margin-bottom: 10px;
            color: var(--cinza-escuro);
            white-space: pre-line;
            line-height: 1.5;
        }
        
        .notificacao-dados {
            background: #f8f9fa;
            padding: 12px;
            border-radius: 8px;
            margin: 10px 0;
            font-size: 13px;
            border-left: 3px solid var(--azul-claro);
        }
        
        .dado-item {
            display: flex;
            justify-content: space-between;
            padding: 4px 0;
            border-bottom: 1px solid #eee;
        }
        
        .dado-item:last-child {
            border-bottom: none;
        }
        
        .dado-label {
            font-weight: 500;
            color: var(--azul-escuro);
        }
        
        .dado-valor {
            color: var(--cinza-escuro);
        }
        
        .notificacao-meta {
            display: flex;
            align-items: center;
            gap: 15px;
            font-size: 12px;
            color: #6c757d;
            margin-top: 10px;
        }
        
        .notificacao-data {
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .notificacao-acoes {
            display: flex;
            gap: 8px;
            flex-shrink: 0;
        }
        
        .btn-sm {
            padding: 8px 12px;
            font-size: 12px;
            border-radius: 6px;
        }
        
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #6c757d;
        }
        
        .empty-state i {
            font-size: 64px;
            margin-bottom: 20px;
            display: block;
            opacity: 0.5;
        }
        
        .empty-state h3 {
            margin-bottom: 10px;
            color: var(--azul-escuro);
        }
        
        .empty-state p {
            margin-bottom: 20px;
        }
        
        .paginacao {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 10px;
            margin: 30px 0;
        }
        
        .btn-pagina {
            padding: 8px 16px;
            border: 1px solid #dee2e6;
            background: var(--branco);
            color: var(--azul-principal);
            border-radius: 6px;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .btn-pagina.active {
            background: var(--azul-principal);
            color: var(--branco);
            border-color: var(--azul-principal);
        }
        
        .btn-pagina:hover:not(.active) {
            background: #f8f9fa;
            border-color: var(--azul-principal);
        }
        
        .loading {
            text-align: center;
            padding: 40px;
        }
        
        .loading-spinner {
            display: inline-block;
            width: 40px;
            height: 40px;
            border: 4px solid #f3f3f3;
            border-top: 4px solid var(--azul-principal);
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        .notificacao-toast {
            position: fixed;
            top: 20px;
            right: 20px;
            background: var(--branco);
            border-left: 4px solid var(--azul-principal);
            border-radius: 8px;
            padding: 16px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.15);
            max-width: 400px;
            z-index: 10000;
            display: flex;
            gap: 12px;
            animation: slideIn 0.3s ease-out forwards;
        }
        
        .notificacao-toast.fade-out {
            animation: slideOut 0.3s ease-in forwards;
        }
        
        .notificacao-toast .icone {
            font-size: 20px;
            flex-shrink: 0;
        }
        
        .notificacao-toast .conteudo {
            flex: 1;
        }
        
        .notificacao-toast .titulo {
            font-weight: 600;
            margin-bottom: 5px;
            color: var(--azul-escuro);
        }
        
        .notificacao-toast .mensagem {
            font-size: 14px;
            color: var(--cinza-escuro);
        }
        
        .notificacao-toast .fechar {
            background: none;
            border: none;
            cursor: pointer;
            font-size: 18px;
            color: #6c757d;
            padding: 0;
            width: 24px;
            height: 24px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 4px;
            transition: background 0.3s ease;
        }
        
        .notificacao-toast .fechar:hover {
            background: #f8f9fa;
            color: var(--vermelho);
        }
        
        @keyframes slideIn {
            from { 
                transform: translateX(100%); 
                opacity: 0; 
            }
            to { 
                transform: translateX(0); 
                opacity: 1; 
            }
        }
        
        @keyframes slideOut {
            from { 
                transform: translateX(0); 
                opacity: 1; 
            }
            to { 
                transform: translateX(100%); 
                opacity: 0; 
            }
        }
        
        .badge {
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
        }
        
        .badge-novo {
            background: var(--vermelho);
            color: white;
        }
        
        .badge-urgente {
            background: var(--laranja);
            color: white;
        }
        
        .badge-info {
            background: var(--azul-principal);
            color: white;
        }
        
        @media (max-width: 768px) {
            .container {
                padding: 15px;
            }
            
            .header-content {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }
            
            .user-info {
                justify-content: center;
            }
            
            .estatisticas {
                grid-template-columns: 1fr;
            }
            
            .filtros {
                justify-content: center;
            }
            
            .notificacao-item {
                flex-direction: column;
                gap: 12px;
            }
            
            .notificacao-acoes {
                align-self: flex-end;
            }
            
            .actions {
                justify-content: center;
            }
            
            .btn {
                width: 100%;
                justify-content: center;
            }
        }
        
        @media (max-width: 480px) {
            .page-title {
                flex-direction: column;
                text-align: center;
            }
            
            .filtros {
                flex-direction: column;
            }
            
            .filtro-btn {
                width: 100%;
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <header>
        <div class="container header-content">
            <div class="logo">
                <?php if (!empty($logo_mercearia)): ?>
                    <img src="<?php echo $logo_mercearia; ?>" alt="<?php echo $nome_mercearia; ?>" class="logo-img">
                <?php endif; ?>
                <span><?php echo $nome_mercearia; ?></span>
            </div>
            <div class="user-info">
                <div class="user-avatar">
                    <?php echo strtoupper(substr($_SESSION['usuario_nome'] ?? 'U', 0, 1)); ?>
                </div>
                <span><?php echo $_SESSION['usuario_nome'] ?? 'Usuário'; ?></span>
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
    
    <div class="container">
        <div class="page-title">
            <h1><i class="fas fa-bell"></i> Sistema de Notificações</h1>
            <div id="atualizar-container">
                <button class="btn btn-secondary" id="btn-atualizar">
                    <i class="fas fa-sync-alt"></i> Atualizar
                </button>
            </div>
        </div>
        
        <!-- Estatísticas -->
        <div class="estatisticas">
            <div class="estatistica-item">
                <div class="estatistica-numero"><?php echo $estatisticas['total'] ?? 0; ?></div>
                <div class="estatistica-titulo">Total de Notificações</div>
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
            <div class="estatistica-item">
                <div class="estatistica-numero"><?php echo $estatisticas['sistema'] ?? 0; ?></div>
                <div class="estatistica-titulo">Sistema</div>
            </div>
        </div>
        
        <!-- Filtros -->
        <div class="filtros">
            <button class="filtro-btn <?php echo $filtro === 'todas' ? 'active' : ''; ?>" data-filtro="todas">
                <i class="fas fa-layer-group"></i> Todas
            </button>
            <button class="filtro-btn <?php echo $filtro === 'nao-lidas' ? 'active' : ''; ?>" data-filtro="nao-lidas">
                <i class="fas fa-envelope"></i> Não Lidas
            </button>
            <button class="filtro-btn <?php echo $filtro === 'venda' ? 'active' : ''; ?>" data-filtro="venda">
                <i class="fas fa-shopping-cart"></i> Vendas
            </button>
            <button class="filtro-btn <?php echo $filtro === 'estoque' ? 'active' : ''; ?>" data-filtro="estoque">
                <i class="fas fa-boxes"></i> Estoque
            </button>
            <button class="filtro-btn <?php echo $filtro === 'sistema' ? 'active' : ''; ?>" data-filtro="sistema">
                <i class="fas fa-cog"></i> Sistema
            </button>
            <button class="filtro-btn <?php echo $filtro === 'financeiro' ? 'active' : ''; ?>" data-filtro="financeiro">
                <i class="fas fa-money-bill-wave"></i> Financeiro
            </button>
        </div>
        
        <!-- Ações -->
        <div class="actions">
            <form method="POST" style="display: inline;">
                <button type="submit" name="marcar_todas_lidas" class="btn btn-success">
                    <i class="fas fa-check-double"></i> Marcar Todas como Lidas
                </button>
            </form>
            <form method="POST" style="display: inline;">
                <button type="submit" name="limpar_antigas" class="btn btn-warning" 
                        onclick="return confirm('Tem certeza que deseja limpar notificações antigas?')">
                    <i class="fas fa-broom"></i> Limpar Antigas
                </button>
            </form>
            <a href="dashboard.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Voltar ao Dashboard
            </a>
        </div>
        
        <!-- Lista de Notificações -->
        <div class="notificacoes-list" id="lista-notificacoes">
            <?php if (count($notificacoes) > 0): ?>
                <?php foreach ($notificacoes as $notificacao): ?>
                    <?php
                    $icone_class = 'icone-' . $notificacao['tipo'];
                    $icone = 'fa-info-circle';
                    
                    switch ($notificacao['tipo']) {
                        case 'venda':
                            $icone = 'fa-shopping-cart';
                            break;
                        case 'estoque':
                            $icone = 'fa-boxes';
                            break;
                        case 'sistema':
                            $icone = 'fa-cog';
                            break;
                        case 'financeiro':
                            $icone = 'fa-money-bill-wave';
                            break;
                        case 'cliente':
                            $icone = 'fa-users';
                            break;
                        case 'seguranca':
                            $icone = 'fa-shield-alt';
                            break;
                        case 'marketing':
                            $icone = 'fa-bullhorn';
                            break;
                    }
                    ?>
                    
                    <div class="notificacao-item <?php echo $notificacao['lida'] ? '' : 'nao-lida'; ?>" 
                         data-tipo="<?php echo $notificacao['tipo']; ?>" 
                         data-id="<?php echo $notificacao['id']; ?>">
                        
                        <div class="notificacao-icone <?php echo $icone_class; ?>">
                            <i class="fas <?php echo $icone; ?>"></i>
                        </div>
                        
                        <div class="notificacao-conteudo">
                            <div class="notificacao-titulo">
                                <?php echo $notificacao['titulo']; ?>
                                <?php if (!$notificacao['lida']): ?>
                                    <span class="badge badge-novo">NOVO</span>
                                <?php endif; ?>
                                <?php if (isset($notificacao['dados_extras']['urgente']) && $notificacao['dados_extras']['urgente']): ?>
                                    <span class="badge badge-urgente">URGENTE</span>
                                <?php endif; ?>
                            </div>
                            
                            <div class="notificacao-mensagem">
                                <?php echo nl2br(htmlspecialchars($notificacao['mensagem'])); ?>
                            </div>
                            
                            <?php if (!empty($notificacao['dados_extras'])): ?>
                                <div class="notificacao-dados">
                                    <?php foreach ($notificacao['dados_extras'] as $key => $value): ?>
                                        <?php if (!is_array($value) && $key !== 'urgente'): ?>
                                            <div class="dado-item">
                                                <span class="dado-label"><?php echo ucfirst(str_replace('_', ' ', $key)); ?>:</span>
                                                <span class="dado-valor">
                                                    <?php 
                                                    if (is_numeric($value) && strpos($key, 'valor') !== false) {
                                                        echo 'MZN ' . number_format($value, 2, ',', '.');
                                                    } elseif (is_bool($value)) {
                                                        echo $value ? 'Sim' : 'Não';
                                                    } else {
                                                        echo htmlspecialchars($value);
                                                    }
                                                    ?>
                                                </span>
                                            </div>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                            
                            <div class="notificacao-meta">
                                <div class="notificacao-data">
                                    <i class="far fa-clock"></i>
                                    <?php echo date('d/m/Y H:i', strtotime($notificacao['data_criacao'])); ?>
                                </div>
                                
                                <?php if ($notificacao['usuario_nome']): ?>
                                    <div class="notificacao-usuario">
                                        <i class="far fa-user"></i>
                                        <?php echo $notificacao['usuario_nome']; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="notificacao-acoes">
                            <?php if (!$notificacao['lida']): ?>
                                <form method="POST" style="display: inline;" class="form-marcar-lida">
                                    <input type="hidden" name="notificacao_id" value="<?php echo $notificacao['id']; ?>">
                                    <button type="button" name="marcar_lida" class="btn btn-success btn-sm btn-marcar-lida">
                                        <i class="fas fa-check"></i> Lida
                                    </button>
                                </form>
                            <?php endif; ?>
                            
                            <?php if (!empty($notificacao['url'])): ?>
                                <a href="<?php echo $notificacao['url']; ?>" class="btn btn-primary btn-sm">
                                    <i class="fas fa-external-link-alt"></i> Ver
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty-state">
                    <i class="far fa-bell-slash"></i>
                    <h3>Nenhuma notificação</h3>
                    <p>Você não possui notificações no momento.</p>
                    <?php if ($filtro !== 'todas'): ?>
                        <a href="?filtro=todas" class="btn btn-primary">
                            <i class="fas fa-eye"></i> Ver Todas as Notificações
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Paginação -->
        <?php if (count($notificacoes) > 0): ?>
            <div class="paginacao">
                <?php if ($pagina > 1): ?>
                    <a href="?filtro=<?php echo $filtro; ?>&pagina=<?php echo $pagina - 1; ?>" class="btn-pagina">
                        <i class="fas fa-chevron-left"></i> Anterior
                    </a>
                <?php endif; ?>
                
                <span class="btn-pagina active">Página <?php echo $pagina; ?></span>
                
                <?php if (count($notificacoes) === $limite): ?>
                    <a href="?filtro=<?php echo $filtro; ?>&pagina=<?php echo $pagina + 1; ?>" class="btn-pagina">
                        Próxima <i class="fas fa-chevron-right"></i>
                    </a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const usuarioId = <?php echo $usuario_id; ?>;
        let eventoSource = null;
        
        // Iniciar conexão SSE para notificações em tempo real
        function iniciarSSE() {
            if (typeof(EventSource) !== "undefined") {
                eventoSource = new EventSource("notificacoes.php?sse=1");
                
                eventoSource.onmessage = function(event) {
                    const data = JSON.parse(event.data);
                    console.log("Nova notificação recebida:", data);
                    
                    // Atualizar badge
                    const badge = document.getElementById('badge-notificacoes');
                    if (badge) {
                        const currentCount = parseInt(badge.textContent) || 0;
                        badge.textContent = currentCount + 1;
                    }
                    
                    // Mostrar toast notification
                    mostrarToastNotificacao(data);
                };
                
                eventoSource.onerror = function(error) {
                    console.error("Erro na conexão SSE:", error);
                    // Tentar reconectar após 5 segundos
                    setTimeout(iniciarSSE, 5000);
                };
            }
        }
        
        // Mostrar toast de notificação
        function mostrarToastNotificacao(notificacao) {
            const toast = document.createElement('div');
            toast.className = 'notificacao-toast';
            
            const iconeClass = 'icone-' + notificacao.tipo;
            const icone = obterIconePorTipo(notificacao.tipo);
            
            toast.innerHTML = `
                <div class="icone ${iconeClass}">
                    <i class="fas ${icone}"></i>
                </div>
                <div class="conteudo">
                    <div class="titulo">${notificacao.titulo}</div>
                    <div class="mensagem">${notificacao.mensagem}</div>
                </div>
                <button class="fechar">&times;</button>
            `;
            
            document.body.appendChild(toast);
            
            // Fechar toast
            const btnFechar = toast.querySelector('.fechar');
            btnFechar.addEventListener('click', function() {
                toast.classList.add('fade-out');
                setTimeout(() => toast.remove(), 300);
            });
            
            // Fechar automaticamente após 8 segundos
            setTimeout(() => {
                if (toast.parentNode) {
                    toast.classList.add('fade-out');
                    setTimeout(() => toast.remove(), 300);
                }
            }, 8000);
        }
        
        function obterIconePorTipo(tipo) {
            const icones = {
                'venda': 'fa-shopping-cart',
                'estoque': 'fa-boxes',
                'sistema': 'fa-cog',
                'financeiro': 'fa-money-bill-wave',
                'cliente': 'fa-users',
                'seguranca': 'fa-shield-alt',
                'marketing': 'fa-bullhorn'
            };
            return icones[tipo] || 'fa-info-circle';
        }
        
        // Marcar notificação como lida via AJAX
        document.querySelectorAll('.btn-marcar-lida').forEach(btn => {
            btn.addEventListener('click', function() {
                const form = this.closest('form');
                const notificacaoId = form.querySelector('input[name="notificacao_id"]').value;
                const notificacaoItem = form.closest('.notificacao-item');
                
                fetch('notificacoes.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'marcar_lida=true&notificacao_id=' + notificacaoId
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        notificacaoItem.classList.remove('nao-lida');
                        form.remove();
                        
                        // Atualizar contador
                        const badge = document.getElementById('badge-notificacoes');
                        if (badge) {
                            const currentCount = parseInt(badge.textContent) || 0;
                            badge.textContent = Math.max(0, currentCount - 1);
                        }
                    }
                })
                .catch(error => {
                    console.error('Erro:', error);
                    alert('Erro ao marcar notificação como lida.');
                });
            });
        });
        
        // Filtrar notificações
        document.querySelectorAll('.filtro-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const filtro = this.dataset.filtro;
                window.location.href = `?filtro=${filtro}`;
            });
        });
        
        // Botão de atualizar
        document.getElementById('btn-atualizar').addEventListener('click', function() {
            this.disabled = true;
            this.innerHTML = '<i class="fas fa-sync-alt fa-spin"></i> Atualizando...';
            
            setTimeout(() => {
                window.location.reload();
            }, 500);
        });
        
        // Carregar mais notificações com scroll infinito
        let carregando = false;
        let paginaAtual = <?php echo $pagina; ?>;
        let temMaisNotificacoes = <?php echo count($notificacoes) === $limite ? 'true' : 'false'; ?>;
        
        window.addEventListener('scroll', function() {
            if (carregando || !temMaisNotificacoes) return;
            
            const scrollY = window.scrollY || window.pageYOffset;
            const windowHeight = window.innerHeight;
            const bodyHeight = document.body.offsetHeight;
            const threshold = 100;
            
            if (scrollY + windowHeight >= bodyHeight - threshold) {
                carregarMaisNotificacoes();
            }
        });
        
        function carregarMaisNotificacoes() {
            carregando = true;
            paginaAtual++;
            
            const filtro = '<?php echo $filtro; ?>';
            
            fetch('notificacoes.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `ajax=get_notificacoes&pagina=${paginaAtual}&limite=<?php echo $limite; ?>&filtro=${filtro}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.notificacoes.length > 0) {
                    data.notificacoes.forEach(notificacao => {
                        const notificacaoElement = criarElementoNotificacao(notificacao);
                        document.getElementById('lista-notificacoes').appendChild(notificacaoElement);
                    });
                    
                    temMaisNotificacoes = data.tem_mais;
                } else {
                    temMaisNotificacoes = false;
                }
                
                carregando = false;
            })
            .catch(error => {
                console.error('Erro ao carregar mais notificações:', error);
                carregando = false;
                paginaAtual--;
            });
        }
        
        function criarElementoNotificacao(notificacao) {
            // Implementar a criação do elemento de notificação
            // Similar ao HTML PHP existente, mas em JavaScript
            const div = document.createElement('div');
            div.className = `notificacao-item ${notificacao.lida ? '' : 'nao-lida'}`;
            div.dataset.tipo = notificacao.tipo;
            div.dataset.id = notificacao.id;
            
            // ... código para criar o conteúdo da notificação
            return div;
        }
        
        // Iniciar SSE
        iniciarSSE();
        
        // Keyboard shortcuts
        document.addEventListener('keydown', function(e) {
            // F5 para atualizar
            if (e.key === 'F5') {
                e.preventDefault();
                document.getElementById('btn-atualizar').click();
            }
            
            // Escape para fechar toasts
            if (e.key === 'Escape') {
                document.querySelectorAll('.notificacao-toast').forEach(toast => {
                    toast.classList.add('fade-out');
                    setTimeout(() => toast.remove(), 300);
                });
            }
        });
    });
    </script>
</body>
</html>