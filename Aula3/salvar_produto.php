<?php
require_once 'db.php';
require_once 'funcoes.php';

// Verifica se é POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: produtos.php');
    exit;
}

// Inicia sessão para mensagens
session_start();

// Dados básicos do produto
$dados = [
    'id' => isset($_POST['id']) ? filter_var($_POST['id'], FILTER_SANITIZE_NUMBER_INT) : null,
    'nome' => filter_input(INPUT_POST, 'nome', FILTER_SANITIZE_STRING),
    'categoria_id' => filter_input(INPUT_POST, 'categoria_id', FILTER_SANITIZE_NUMBER_INT),
    'descricao' => filter_input(INPUT_POST, 'descricao', FILTER_SANITIZE_STRING),
    'tipo_quantidade' => filter_input(INPUT_POST, 'tipo_quantidade', FILTER_SANITIZE_STRING),
    'quantidade_por_embalagem' => filter_input(INPUT_POST, 'quantidade_por_embalagem', FILTER_SANITIZE_NUMBER_INT),
    'quantidade_estoque' => filter_input(INPUT_POST, 'quantidade_estoque', FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION),
    'preco_custo' => filter_input(INPUT_POST, 'preco_custo', FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION),
    'preco_venda' => filter_input(INPUT_POST, 'preco_venda', FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION),
    'codigo_barras' => filter_input(INPUT_POST, 'codigo_barras', FILTER_SANITIZE_STRING),
    'unidade_medida' => filter_input(INPUT_POST, 'unidade_medida', FILTER_SANITIZE_STRING),
    'estoque_minimo' => filter_input(INPUT_POST, 'estoque_minimo', FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION),
    'margem_lucro' => filter_input(INPUT_POST, 'margem_lucro', FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION),
    'fornecedor_id' => filter_input(INPUT_POST, 'fornecedor_id', FILTER_SANITIZE_NUMBER_INT),
    'data_validade' => filter_input(INPUT_POST, 'data_validade', FILTER_SANITIZE_STRING),
    'observacoes' => filter_input(INPUT_POST, 'observacoes', FILTER_SANITIZE_STRING),
    'ativo' => isset($_POST['ativo']) ? 1 : 0
];

// Validações básicas
if (empty($dados['nome']) || empty($dados['categoria_id']) || empty($dados['tipo_quantidade']) || 
    empty($dados['unidade_medida']) || $dados['quantidade_estoque'] === false || 
    $dados['preco_custo'] === false || $dados['preco_venda'] === false) {
    
    $_SESSION['erro'] = 'Preencha todos os campos obrigatórios corretamente.';
    header('Location: formulario_produto.php' . ($dados['id'] ? '?id=' . $dados['id'] : ''));
    exit;
}

// Processamento da imagem
$imagemNome = null;
$removerImagem = isset($_POST['remover_imagem']);
$diretorio = '../uploads/produtos/';

if (!$removerImagem && isset($_FILES['imagem']) && $_FILES['imagem']['error'] === UPLOAD_ERR_OK) {
    // Configurações do upload
    $extensao = pathinfo($_FILES['imagem']['name'], PATHINFO_EXTENSION);
    $extensoesPermitidas = ['jpg', 'jpeg', 'png', 'gif'];
    
    // Verifica extensão
    if (!in_array(strtolower($extensao), $extensoesPermitidas)) {
        $_SESSION['erro'] = 'Tipo de arquivo não permitido. Use apenas JPG, PNG ou GIF.';
        header('Location: formulario_produto.php' . ($dados['id'] ? '?id=' . $dados['id'] : ''));
        exit;
    }
    
    // Verifica tamanho (máximo 2MB)
    if ($_FILES['imagem']['size'] > 2097152) {
        $_SESSION['erro'] = 'O arquivo é muito grande. Tamanho máximo permitido: 2MB.';
        header('Location: formulario_produto.php' . ($dados['id'] ? '?id=' . $dados['id'] : ''));
        exit;
    }
    
    // Gera nome único para o arquivo
    $imagemNome = uniqid('prod_') . '.' . $extensao;
    
    // Move o arquivo para o diretório
    if (!move_uploaded_file($_FILES['imagem']['tmp_name'], $diretorio . $imagemNome)) {
        $_SESSION['erro'] = 'Erro ao fazer upload da imagem.';
        header('Location: formulario_produto.php' . ($dados['id'] ? '?id=' . $dados['id'] : ''));
        exit;
    }
    
    // Se for edição e tiver imagem antiga, remove a antiga
    if ($dados['id']) {
        $produto = buscarProdutoPorId($dados['id']);
        if ($produto && !empty($produto['imagem'])) {
            $caminhoImagemAntiga = $diretorio . $produto['imagem'];
            if (file_exists($caminhoImagemAntiga)) {
                unlink($caminhoImagemAntiga);
            }
        }
    }
} elseif ($removerImagem && $dados['id']) {
    // Remove a imagem existente se marcado para remover
    $produto = buscarProdutoPorId($dados['id']);
    if ($produto && !empty($produto['imagem'])) {
        $caminhoImagem = $diretorio . $produto['imagem'];
        if (file_exists($caminhoImagem)) {
            unlink($caminhoImagem);
        }
    }
    $imagemNome = null;
} elseif ($dados['id']) {
    // Mantém a imagem existente se não for enviada nova nem marcada para remover
    $produto = buscarProdutoPorId($dados['id']);
    $imagemNome = $produto['imagem'] ?? null;
}

// Adiciona a imagem aos dados se houver
if ($imagemNome !== null) {
    $dados['imagem'] = $imagemNome;
} elseif ($removerImagem) {
    $dados['imagem'] = null;
}

// Salva no banco de dados
try {
    if ($dados['id']) {
        // Atualização
        $resultado = atualizarProduto($dados);
        $mensagem = 'Produto atualizado com sucesso!';
    } else {
        // Inserção
        $resultado = adicionarProduto($dados);
        $mensagem = 'Produto cadastrado com sucesso!';
    }
    
    if ($resultado) {
        $_SESSION['sucesso'] = $mensagem;
        header('Location: produtos.php');
        exit;
    } else {
        throw new Exception('Erro ao salvar no banco de dados. ' . $mysqli->error);
    }
} catch (Exception $e) {
    // Se ocorrer erro, remove a imagem que foi enviada (se houver)
    if ($imagemNome && file_exists($diretorio . $imagemNome)) {
        unlink($diretorio . $imagemNome);
    }
    
    $_SESSION['erro'] = 'Erro ao salvar o produto: ' . $e->getMessage();
    header('Location: formulario_produto.php' . ($dados['id'] ? '?id=' . $dados['id'] : ''));
    exit;
}