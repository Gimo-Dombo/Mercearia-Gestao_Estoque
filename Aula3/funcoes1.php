<?php
/**
 * Funções para manipulação de produtos no banco de dados - MySQLi version
 */

/**
 * Busca um produto pelo ID
 */
function buscarProdutoPorId($id) {
    global $mysqli;
    
    $stmt = $mysqli->prepare("SELECT * FROM produtos WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    return $result->fetch_assoc();
}

/**
 * Busca todas as categorias
 */
function buscarCategorias() {
    global $mysqli;
    
    $result = $mysqli->query("SELECT id, nome FROM categorias WHERE ativo = 1 ORDER BY nome");
    $categorias = [];
    while ($row = $result->fetch_assoc()) {
        $categorias[] = $row;
    }
    return $categorias;
}

/**
 * Busca todos os fornecedores
 */
function buscarFornecedores() {
    global $mysqli;
    
    $result = $mysqli->query("SELECT id, nome FROM fornecedores WHERE ativo = 1 ORDER BY nome");
    $fornecedores = [];
    while ($row = $result->fetch_assoc()) {
        $fornecedores[] = $row;
    }
    return $fornecedores;
}

/**
 * Adiciona um novo produto
 */
function adicionarProduto($dados) {
    global $mysqli;
    
    $sql = "INSERT INTO produtos (
        nome, categoria_id, descricao, tipo_quantidade, quantidade_por_embalagem,
        quantidade_estoque, preco_custo, preco_venda, codigo_barras, unidade_medida,
        estoque_minimo, margem_lucro, fornecedor_id, data_validade, observacoes, ativo, imagem
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    
    $stmt = $mysqli->prepare($sql);
    if (!$stmt) {
        return false;
    }
    
    $stmt->bind_param(
        "sissidddssidsssis", 
        $dados['nome'],
        $dados['categoria_id'],
        $dados['descricao'],
        $dados['tipo_quantidade'],
        $dados['quantidade_por_embalagem'],
        $dados['quantidade_estoque'],
        $dados['preco_custo'],
        $dados['preco_venda'],
        $dados['codigo_barras'],
        $dados['unidade_medida'],
        $dados['estoque_minimo'],
        $dados['margem_lucro'],
        $dados['fornecedor_id'],
        $dados['data_validade'],
        $dados['observacoes'],
        $dados['ativo'],
        $dados['imagem'] ?? null
    );
    
    $result = $stmt->execute();
    
    if ($result) {
        $produto_id = $stmt->insert_id;
        registrarLogProduto($produto_id, 'criacao', 'Produto criado com sucesso');
        registrarLogSistema('produtos', $produto_id, 'criacao', 'Novo produto cadastrado');
    }
    
    return $result;
}

/**
 * Atualiza um produto existente
 */
function atualizarProduto($dados) {
    global $mysqli;
    
    $sql = "UPDATE produtos SET
        nome = ?,
        categoria_id = ?,
        descricao = ?,
        tipo_quantidade = ?,
        quantidade_por_embalagem = ?,
        quantidade_estoque = ?,
        preco_custo = ?,
        preco_venda = ?,
        codigo_barras = ?,
        unidade_medida = ?,
        estoque_minimo = ?,
        margem_lucro = ?,
        fornecedor_id = ?,
        data_validade = ?,
        observacoes = ?,
        ativo = ?,
        data_atualizacao = NOW()" .
        (isset($dados['imagem']) ? ", imagem = ?" : "") . "
    WHERE id = ?";
    
    $stmt = $mysqli->prepare($sql);
    if (!$stmt) {
        return false;
    }
    
    $params = [
        $dados['nome'],
        $dados['categoria_id'],
        $dados['descricao'],
        $dados['tipo_quantidade'],
        $dados['quantidade_por_embalagem'],
        $dados['quantidade_estoque'],
        $dados['preco_custo'],
        $dados['preco_venda'],
        $dados['codigo_barras'],
        $dados['unidade_medida'],
        $dados['estoque_minimo'],
        $dados['margem_lucro'],
        $dados['fornecedor_id'],
        $dados['data_validade'],
        $dados['observacoes'],
        $dados['ativo']
    ];
    
    if (isset($dados['imagem'])) {
        $params[] = $dados['imagem'];
    }
    
    $params[] = $dados['id'];
    
    $types = str_repeat('s', count($params));
    $stmt->bind_param($types, ...$params);
    
    $result = $stmt->execute();
    
    if ($result) {
        registrarLogProduto($dados['id'], 'edicao', 'Produto atualizado');
        registrarLogSistema('produtos', $dados['id'], 'edicao', 'Produto atualizado');
    }
    
    return $result;
}

/**
 * Registra log específico de produtos
 */
function registrarLogProduto($produto_id, $acao, $descricao) {
    global $mysqli;
    
    // Obter informações do usuário da sessão
    session_start();
    $usuario_id = $_SESSION['usuario_id'] ?? 0;
    $cliente_id = $_SESSION['cliente_id'] ?? 0;
    
    $sql = "INSERT INTO logs_produtos (
        produto_id, usuario_id, acao, descricao, data_log, cliente_id
    ) VALUES (?, ?, ?, ?, NOW(), ?)";
    
    $stmt = $mysqli->prepare($sql);
    $stmt->bind_param("iissi", $produto_id, $usuario_id, $acao, $descricao, $cliente_id);
    $stmt->execute();
}

/**
 * Registra log geral do sistema
 */
function registrarLogSistema($tabela_afetada, $registro_id, $acao, $mensagem, $tipo = 'info') {
    global $mysqli;
    
    // Obter informações do usuário e ambiente
    session_start();
    $usuario_id = $_SESSION['usuario_id'] ?? 0;
    $cliente_id = $_SESSION['cliente_id'] ?? 0;
    $ip = $_SERVER['REMOTE_ADDR'];
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    
    $sql = "INSERT INTO logs (
        usuario_id, acao, descricao, data_log, ip, cliente_id, tabela_afetada, 
        registro_id, user_agent, tipo, detalhes, mensagem, data_registro
    ) VALUES (?, ?, ?, NOW(), ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
    
    $detalhes = json_encode([
        'tabela' => $tabela_afetada,
        'registro_id' => $registro_id,
        'acao' => $acao,
        'mensagem' => $mensagem
    ]);
    
    $stmt = $mysqli->prepare($sql);
    $stmt->bind_param(
        "isssiissssss", 
        $usuario_id, 
        $acao, 
        $mensagem, 
        $ip, 
        $cliente_id, 
        $tabela_afetada, 
        $registro_id, 
        $user_agent, 
        $tipo, 
        $detalhes, 
        $mensagem
    );
    $stmt->execute();
}

