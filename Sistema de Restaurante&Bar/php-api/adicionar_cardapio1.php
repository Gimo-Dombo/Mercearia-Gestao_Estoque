<?php
session_start();

// Configuração da conexão com o banco de dados
require_once '../PHP/Conexao-e-Acesso-Seguranca/conexao.php';

// Verifica se a conexão foi estabelecida
if (!$mysqli) {
    die("Erro na conexão com o banco de dados: " . $mysqli->connect_error);
}

// Funções de segurança
function sanitizeInput($data) {
    return htmlspecialchars(strip_tags(trim($data)), ENT_QUOTES, 'UTF-8');
}

function validateImage($file) {
    $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    $maxSize = 5 * 1024 * 1024; // 5MB
    
    if ($file['error'] !== UPLOAD_ERR_OK && $file['error'] !== UPLOAD_ERR_NO_FILE) {
        throw new Exception("Erro no upload da imagem: " . $file['error']);
    }
    
    if ($file['size'] > $maxSize) {
        throw new Exception("Tamanho da imagem excede o limite de 5MB");
    }
    
    if ($file['error'] === UPLOAD_ERR_OK) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);
        
        if (!in_array($mime, $allowedTypes)) {
            throw new Exception("Tipo de arquivo não permitido. Use JPG, PNG, GIF ou WEBP");
        }
    }
    
    return true;
}

// Função para upload de imagens
function uploadImagem($imagem, $imagemAtual = null) {
    try {
        // Se não houver nova imagem e existir uma imagem atual, mantém a atual
        if ($imagem['error'] === UPLOAD_ERR_NO_FILE && $imagemAtual) {
            return $imagemAtual;
        }
        
        // Valida a nova imagem
        validateImage($imagem);
        
        // Cria o diretório se não existir
        if (!file_exists('uploads')) {
            mkdir('uploads', 0777, true);
        }
        
        // Gera um nome único para o arquivo
        $ext = pathinfo($imagem['name'], PATHINFO_EXTENSION);
        $nomeUnico = uniqid() . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
        $caminho = 'uploads/' . $nomeUnico;
        
        // Move o arquivo para o diretório de uploads
        if (move_uploaded_file($imagem['tmp_name'], $caminho)) {
            // Remove a imagem antiga se existir
            if ($imagemAtual && file_exists($imagemAtual)) {
                unlink($imagemAtual);
            }
            return $caminho;
        }
        
        throw new Exception("Falha ao mover o arquivo enviado");
    } catch (Exception $e) {
        $_SESSION['erro'] = $e->getMessage();
        return null;
    }
}

// Função para verificar permissões (nova funcionalidade)
function verificarPermissao($nivelRequerido = 1) {
    if (!isset($_SESSION['usuario']) || $_SESSION['usuario']['nivel_acesso'] < $nivelRequerido) {
        $_SESSION['erro'] = "Você não tem permissão para acessar esta funcionalidade";
        header("Location: index.php");
        exit;
    }
}

// Funções de CRUD genéricas
function listarItens($mysqli, $tabela, $ordenacao = "categoria, nome") {
    $itens = [];
    $query = "SELECT * FROM $tabela ORDER BY $ordenacao";
    
    if ($result = $mysqli->query($query)) {
        while ($row = $result->fetch_assoc()) {
            $itens[] = $row;
        }
        $result->free();
    } else {
        $_SESSION['erro'] = "Erro ao listar itens: " . $mysqli->error;
    }
    
    return $itens;
}

function buscarItem($mysqli, $tabela, $id, $campoId = 'id') {
    $query = "SELECT * FROM $tabela WHERE $campoId = ?";
    $stmt = $mysqli->prepare($query);
    
    if (!$stmt) {
        $_SESSION['erro'] = "Erro ao preparar consulta: " . $mysqli->error;
        return null;
    }
    
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    return $result->fetch_assoc();
}

function removerItem($mysqli, $tabela, $id, $campoId = 'id') {
    // Primeiro obtemos o item para remover a imagem associada
    $item = buscarItem($mysqli, $tabela, $id, $campoId);
    
    $query = "DELETE FROM $tabela WHERE $campoId = ?";
    $stmt = $mysqli->prepare($query);
    
    if (!$stmt) {
        $_SESSION['erro'] = "Erro ao preparar exclusão: " . $mysqli->error;
        return false;
    }
    
    $stmt->bind_param("i", $id);
    $result = $stmt->execute();
    
    if ($result && $item && isset($item['imagem']) && file_exists($item['imagem'])) {
        unlink($item['imagem']);
    } elseif ($result && $item && isset($item['foto_principal']) && file_exists($item['foto_principal'])) {
        unlink($item['foto_principal']);
    }
    
    return $result;
}

// Funções específicas para Cardápio do Dia
function adicionarItemCardapioDia($mysqli, $dados, $imagem) {
    $dados = array_map('sanitizeInput', $dados);
    
    try {
        $caminhoImagem = uploadImagem($imagem);
        if ($imagem['error'] === UPLOAD_ERR_OK && !$caminhoImagem) {
            return false;
        }
        
        $stmt = $mysqli->prepare("INSERT INTO cardapio_dia (nome, descricao, preco, categoria, imagem, tempo_preparo, custo, destaque, disponivel) 
                                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        
        if (!$stmt) {
            throw new Exception("Erro ao preparar a query: " . $mysqli->error);
        }
        
        $destaque = isset($dados['destaque']) ? 1 : 0;
        $disponivel = isset($dados['disponivel']) ? 1 : 0;
        
        $stmt->bind_param("ssdsisiii", 
            $dados['nome'],
            $dados['descricao'],
            $dados['preco'],
            $dados['categoria'],
            $caminhoImagem,
            $dados['tempo_preparo'],
            $dados['custo'],
            $destaque,
            $disponivel
        );
        
        if ($stmt->execute()) {
            return $mysqli->insert_id;
        }
        
        throw new Exception("Erro ao executar a query: " . $stmt->error);
    } catch (Exception $e) {
        $_SESSION['erro'] = $e->getMessage();
        return false;
    }
}

function atualizarItemCardapioDia($mysqli, $id, $dados, $imagem = null) {
    $dados = array_map('sanitizeInput', $dados);
    
    try {
        // Obtém o item atual para manter a imagem existente se não for enviada uma nova
        $itemAtual = buscarItem($mysqli, 'cardapio_dia', $id);
        $caminhoImagem = $itemAtual['imagem'] ?? null;
        
        if ($imagem && $imagem['error'] === UPLOAD_ERR_OK) {
            $novaImagem = uploadImagem($imagem, $caminhoImagem);
            if ($novaImagem) {
                $caminhoImagem = $novaImagem;
            }
        }
        
        $query = "UPDATE cardapio_dia SET 
                 nome = ?, 
                 descricao = ?, 
                 preco = ?, 
                 categoria = ?, 
                 imagem = ?, 
                 tempo_preparo = ?, 
                 custo = ?, 
                 destaque = ?, 
                 disponivel = ?
                 WHERE id = ?";
        
        $stmt = $mysqli->prepare($query);
        
        if (!$stmt) {
            throw new Exception("Erro ao preparar a query: " . $mysqli->error);
        }
        
        $destaque = isset($dados['destaque']) ? 1 : 0;
        $disponivel = isset($dados['disponivel']) ? 1 : 0;
        
        $stmt->bind_param("ssdsisiii", 
            $dados['nome'],
            $dados['descricao'],
            $dados['preco'],
            $dados['categoria'],
            $caminhoImagem,
            $dados['tempo_preparo'],
            $dados['custo'],
            $destaque,
            $disponivel,
            $id
        );
        
        return $stmt->execute();
    } catch (Exception $e) {
        $_SESSION['erro'] = $e->getMessage();
        return false;
    }
}

// Funções específicas para Cardápio do Bar (similares às do Cardápio do Dia)
function adicionarItemCardapioBar($mysqli, $dados, $imagem) {
    // Implementação similar à adicionarItemCardapioDia
    // ...
}

function atualizarItemCardapioBar($mysqli, $id, $dados, $imagem = null) {
    // Implementação similar à atualizarItemCardapioDia
    // ...
}

// Funções específicas para Produtos
function adicionarProduto($mysqli, $dados, $imagem) {
    $dados = array_map('sanitizeInput', $dados);
    
    try {
        $caminhoImagem = uploadImagem($imagem);
        if ($imagem['error'] === UPLOAD_ERR_OK && !$caminhoImagem) {
            return false;
        }
        
        $stmt = $mysqli->prepare("INSERT INTO produtos (nome_produto, descricao, preco_venda, categoria, foto_principal, quantidade_estoque, preco_compra, destaque, disponivel) 
                                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        
        if (!$stmt) {
            throw new Exception("Erro ao preparar a query: " . $mysqli->error);
        }
        
        $destaque = isset($dados['destaque']) ? 1 : 0;
        $disponivel = isset($dados['disponivel']) ? 1 : 0;
        
        $stmt->bind_param("ssdsiiiii", 
            $dados['nome_produto'],
            $dados['descricao'],
            $dados['preco_venda'],
            $dados['categoria'],
            $caminhoImagem,
            $dados['quantidade_estoque'],
            $dados['preco_compra'],
            $destaque,
            $disponivel
        );
        
        if ($stmt->execute()) {
            return $mysqli->insert_id;
        }
        
        throw new Exception("Erro ao executar a query: " . $stmt->error);
    } catch (Exception $e) {
        $_SESSION['erro'] = $e->getMessage();
        return false;
    }
}

function atualizarProduto($mysqli, $id, $dados, $imagem = null) {
    $dados = array_map('sanitizeInput', $dados);
    
    try {
        // Obtém o produto atual para manter a imagem existente se não for enviada uma nova
        $produtoAtual = buscarItem($mysqli, 'produtos', $id, 'id_produto');
        $caminhoImagem = $produtoAtual['foto_principal'] ?? null;
        
        if ($imagem && $imagem['error'] === UPLOAD_ERR_OK) {
            $novaImagem = uploadImagem($imagem, $caminhoImagem);
            if ($novaImagem) {
                $caminhoImagem = $novaImagem;
            }
        }
        
        $query = "UPDATE produtos SET 
                 nome_produto = ?, 
                 descricao = ?, 
                 preco_venda = ?, 
                 categoria = ?, 
                 foto_principal = ?, 
                 quantidade_estoque = ?, 
                 preco_compra = ?, 
                 destaque = ?, 
                 disponivel = ?
                 WHERE id_produto = ?";
        
        $stmt = $mysqli->prepare($query);
        
        if (!$stmt) {
            throw new Exception("Erro ao preparar a query: " . $mysqli->error);
        }
        
        $destaque = isset($dados['destaque']) ? 1 : 0;
        $disponivel = isset($dados['disponivel']) ? 1 : 0;
        
        $stmt->bind_param("ssdsiiiii", 
            $dados['nome_produto'],
            $dados['descricao'],
            $dados['preco_venda'],
            $dados['categoria'],
            $caminhoImagem,
            $dados['quantidade_estoque'],
            $dados['preco_compra'],
            $destaque,
            $disponivel,
            $id
        );
        
        return $stmt->execute();
    } catch (Exception $e) {
        $_SESSION['erro'] = $e->getMessage();
        return false;
    }
}

// Processamento de formulários
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['acao'])) {
        try {
            $mensagem = "";
            $sucesso = false;
            
            // Verifica CSRF token (nova funcionalidade de segurança)
            if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
                throw new Exception("Token de segurança inválido");
            }
            
            switch ($_POST['acao']) {
                case 'adicionar_cardapio_dia':
                    $required = ['nome', 'descricao', 'preco', 'categoria'];
                    foreach ($required as $field) {
                        if (empty($_POST[$field])) {
                            throw new Exception("O campo $field é obrigatório");
                        }
                    }
                    
                    if (!is_numeric($_POST['preco']) || $_POST['preco'] <= 0) {
                        throw new Exception("Preço inválido");
                    }
                    
                    if ($_FILES['imagem']['error'] === UPLOAD_ERR_NO_FILE) {
                        throw new Exception("Imagem é obrigatória");
                    }
                    
                    $sucesso = adicionarItemCardapioDia($mysqli, $_POST, $_FILES['imagem']);
                    $mensagem = "Item adicionado com sucesso!";
                    break;
                    
                case 'editar_cardapio_dia':
                    if (empty($_POST['id'])) {
                        throw new Exception("ID do item não especificado");
                    }
                    
                    $sucesso = atualizarItemCardapioDia($mysqli, $_POST['id'], $_POST, $_FILES['imagem']);
                    $mensagem = "Item atualizado com sucesso!";
                    break;
                    
                case 'remover_cardapio_dia':
                    if (empty($_POST['id'])) {
                        throw new Exception("ID do item não especificado");
                    }
                    
                    $sucesso = removerItem($mysqli, 'cardapio_dia', $_POST['id']);
                    $mensagem = "Item removido com sucesso!";
                    break;
                    
                case 'adicionar_cardapio_bar':
                    // Validação similar ao cardápio do dia
                    // ...
                    break;
                    
                case 'editar_cardapio_bar':
                    // Validação similar ao cardápio do dia
                    // ...
                    break;
                    
                case 'remover_cardapio_bar':
                    // Validação similar ao cardápio do dia
                    // ...
                    break;
                    
                case 'adicionar_produto':
                    $required = ['nome_produto', 'descricao', 'preco_venda', 'categoria', 'quantidade_estoque', 'preco_compra'];
                    foreach ($required as $field) {
                        if (empty($_POST[$field])) {
                            throw new Exception("O campo $field é obrigatório");
                        }
                    }
                    
                    if (!is_numeric($_POST['preco_venda']) || $_POST['preco_venda'] <= 0) {
                        throw new Exception("Preço de venda inválido");
                    }
                    
                    if (!is_numeric($_POST['preco_compra']) || $_POST['preco_compra'] <= 0) {
                        throw new Exception("Preço de compra inválido");
                    }
                    
                    if (!is_numeric($_POST['quantidade_estoque']) || $_POST['quantidade_estoque'] < 0) {
                        throw new Exception("Quantidade em estoque inválida");
                    }
                    
                    if ($_FILES['foto_principal']['error'] === UPLOAD_ERR_NO_FILE) {
                        throw new Exception("Foto principal é obrigatória");
                    }
                    
                    $sucesso = adicionarProduto($mysqli, $_POST, $_FILES['foto_principal']);
                    $mensagem = "Produto adicionado com sucesso!";
                    break;
                    
                case 'editar_produto':
                    if (empty($_POST['id_produto'])) {
                        throw new Exception("ID do produto não especificado");
                    }
                    
                    $sucesso = atualizarProduto($mysqli, $_POST['id_produto'], $_POST, $_FILES['foto_principal']);
                    $mensagem = "Produto atualizado com sucesso!";
                    break;
                    
                case 'remover_produto':
                    if (empty($_POST['id_produto'])) {
                        throw new Exception("ID do produto não especificado");
                    }
                    
                    $sucesso = removerItem($mysqli, 'produtos', $_POST['id_produto'], 'id_produto');
                    $mensagem = "Produto removido com sucesso!";
                    break;
                    
                default:
                    throw new Exception("Ação inválida");
            }
            
            if ($sucesso) {
                $_SESSION['mensagem'] = $mensagem;
            } else {
                throw new Exception("Falha ao processar a ação: " . ($mysqli->error ?? "Erro desconhecido"));
            }
            
            header("Location: " . $_SERVER['PHP_SELF']);
            exit;
            
        } catch (Exception $e) {
            $_SESSION['erro'] = $e->getMessage();
            header("Location: " . $_SERVER['PHP_SELF']);
            exit;
        }
    }
}

// Gera um token CSRF para proteção contra ataques (nova funcionalidade)
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Verifica se é uma requisição AJAX para carregar um item
if (isset($_GET['ajax']) && $_GET['ajax'] === 'carregar_item' && isset($_GET['tipo']) && isset($_GET['id'])) {
    header('Content-Type: application/json');
    
    $tabelas = [
        'cardapio_dia' => 'cardapio_dia',
        'cardapio_bar' => 'cardapio_bar',
        'produto' => 'produtos'
    ];
    
    if (!array_key_exists($_GET['tipo'], $tabelas)) {
        echo json_encode(['erro' => 'Tipo inválido']);
        exit;
    }
    
    $tabela = $tabelas[$_GET['tipo']];
    $campoId = ($_GET['tipo'] === 'produto') ? 'id_produto' : 'id';
    
    $item = buscarItem($mysqli, $tabela, $_GET['id'], $campoId);
    
    if ($item) {
        echo json_encode($item);
    } else {
        echo json_encode(['erro' => 'Item não encontrado']);
    }
    exit;
}

// Verifica logout
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: login.php");
    exit;
}

// Obtém dados para exibição
$cardapioDia = listarItens($mysqli, 'cardapio_dia');
$cardapioBar = listarItens($mysqli, 'cardapio_bar');
$produtos = listarItens($mysqli, 'produtos', 'categoria, nome_produto');


function carregarItem($mysqli, $tipo, $id) {
    try {
        switch ($tipo) {
            case 'cardapio_dia':
                $query = "SELECT * FROM cardapio_dia WHERE id = ?";
                break;
            case 'cardapio_bar':
                $query = "SELECT * FROM cardapio_bar WHERE id = ?";
                break;
            case 'produto':
                $query = "SELECT * FROM produtos WHERE id_produto = ?";
                break;
            default:
                throw new Exception("Tipo de item inválido");
        }
        
        $stmt = $mysqli->prepare($query);
        if (!$stmt) {
            throw new Exception("Erro ao preparar consulta: " . $mysqli->error);
        }
        
        $stmt->bind_param("i", $id);
        if (!$stmt->execute()) {
            throw new Exception("Erro ao executar consulta: " . $stmt->error);
        }
        
        $result = $stmt->get_result();
        $item = $result->fetch_assoc();
        
        if (!$item) {
            throw new Exception("Item não encontrado");
        }
        
        return $item;
    } catch (Exception $e) {
        // Log the error for debugging
        error_log("Erro ao carregar item: " . $e->getMessage());
        return ['error' => $e->getMessage()];
    }
}

// AJAX endpoint
if (isset($_GET['ajax']) && $_GET['ajax'] === 'carregar_item' && isset($_GET['tipo']) && isset($_GET['id'])) {
    header('Content-Type: application/json');
    try {
        $id = filter_var($_GET['id'], FILTER_VALIDATE_INT);
        if ($id === false) {
            throw new Exception("ID inválido");
        }
        
        $item = carregarItem($mysqli, $_GET['tipo'], $id);
        echo json_encode($item ?: ['error' => 'Item não encontrado']);
    } catch (Exception $e) {
        echo json_encode(['error' => $e->getMessage()]);
    }
    exit;
}


?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Painel Administrativo - Restaurante</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        /* Estilos mantidos iguais ao original */
        :root {
            --primary-color: #1e88e5;
            --primary-dark: #1565c0;
            --primary-light: #42a5f5;
            --secondary-color: #f5f5f5;
            --accent-color: #ff9800;
            --text-color: #333;
            --text-light: #777;
            --white: #ffffff;
            --shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            --transition: all 0.3s ease;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background-color: var(--secondary-color);
            color: var(--text-color);
            line-height: 1.6;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }

        header {
            background-color: var(--white);
            box-shadow: var(--shadow);
            padding: 15px 0;
            margin-bottom: 30px;
            border-radius: 8px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--primary-dark);
            text-decoration: none;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .logout-btn {
            background-color: var(--primary-color);
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 4px;
            cursor: pointer;
            transition: var(--transition);
        }

        .logout-btn:hover {
            background-color: var(--primary-dark);
        }

        .tabs {
            display: flex;
            margin-bottom: 30px;
            flex-wrap: wrap;
            border-bottom: 1px solid #ddd;
        }

        .tab-btn {
            padding: 12px 24px;
            background: none;
            border: none;
            font-size: 1rem;
            font-weight: 500;
            color: var(--text-light);
            cursor: pointer;
            transition: var(--transition);
            position: relative;
        }

        .tab-btn.active {
            color: var(--primary-dark);
            font-weight: 600;
        }

        .tab-btn.active::after {
            content: '';
            position: absolute;
            bottom: -1px;
            left: 0;
            width: 100%;
            height: 3px;
            background-color: var(--primary-color);
        }

        .tab-btn:hover {
            color: var(--primary-color);
        }

        .tab-content {
            display: none;
            animation: fadeIn 0.5s ease;
        }

        .tab-content.active {
            display: block;
        }

        .card {
            background-color: var(--white);
            border-radius: 8px;
            box-shadow: var(--shadow);
            padding: 25px;
            margin-bottom: 30px;
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--primary-light);
        }

        .card-title {
            color: var(--primary-dark);
            font-size: 1.5rem;
        }

        .btn {
            padding: 10px 20px;
            background-color: var(--primary-color);
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            transition: var(--transition);
            text-decoration: none;
            display: inline-block;
            font-size: 0.9rem;
        }

        .btn:hover {
            background-color: var(--primary-dark);
        }

        .btn-secondary {
            background-color: #6c757d;
        }

        .btn-secondary:hover {
            background-color: #5a6268;
        }

        .btn-danger {
            background-color: #dc3545;
        }

        .btn-danger:hover {
            background-color: #c82333;
        }

        .btn-sm {
            padding: 5px 10px;
            font-size: 0.8rem;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }

        th, td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }

        th {
            background-color: var(--primary-light);
            color: var(--white);
            font-weight: 600;
        }

        tr:hover {
            background-color: rgba(0, 0, 0, 0.02);
        }

        .img-thumbnail {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: 4px;
        }

        .badge {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 4px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .badge-success {
            background-color: #28a745;
            color: white;
        }

        .badge-danger {
            background-color: #dc3545;
            color: white;
        }

        .badge-warning {
            background-color: #ffc107;
            color: #212529;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
        }

        .form-control {
            width: 100%;
            padding: 10px 15px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 1rem;
            transition: var(--transition);
        }

        .form-control:focus {
            border-color: var(--primary-color);
            outline: none;
            box-shadow: 0 0 0 3px rgba(30, 136, 229, 0.2);
        }

        .form-check {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .form-check-input {
            width: 18px;
            height: 18px;
        }

        .alert {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 4px;
        }

        .alert-success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alert-danger {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            overflow: auto;
            animation: fadeIn 0.3s;
        }

        .modal-content {
            background-color: var(--white);
            margin: 5% auto;
            padding: 25px;
            border-radius: 8px;
            width: 90%;
            max-width: 800px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.3);
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 1px solid #eee;
        }

        .modal-title {
            font-size: 1.5rem;
            color: var(--primary-dark);
        }

        .close {
            color: var(--text-light);
            font-size: 1.5rem;
            font-weight: bold;
            cursor: pointer;
            transition: var(--transition);
        }

        .close:hover {
            color: var(--text-color);
        }

        .modal-footer {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            margin-top: 20px;
            padding-top: 15px;
            border-top: 1px solid #eee;
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        .login-container {
            max-width: 400px;
            margin: 50px auto;
            background-color: var(--white);
            padding: 30px;
            border-radius: 8px;
            box-shadow: var(--shadow);
        }

        .login-title {
            text-align: center;
            margin-bottom: 30px;
            color: var(--primary-dark);
        }

        /* Novos estilos adicionados */
        .img-placeholder {
            width: 80px;
            height: 80px;
            background-color: #f0f0f0;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 4px;
            color: #999;
        }

        .text-muted {
            color: var(--text-light);
            font-size: 0.8rem;
        }

        .preview-image {
            max-width: 200px;
            max-height: 200px;
            margin-top: 10px;
            display: none;
        }

        @media (max-width: 768px) {
            .container {
                padding: 10px;
            }
            
            .tab-btn {
                padding: 10px 15px;
                font-size: 0.9rem;
            }
            
            th, td {
                padding: 8px 10px;
                font-size: 0.9rem;
            }
            
            .modal-content {
                width: 95%;
                margin: 10% auto;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <a href="index.php" class="logo">Restaurante Admin</a>
            <div class="user-info">
                <span>Administrador</span>
                <button class="logout-btn" onclick="window.location.href='?logout'">
                    <i class="fas fa-sign-out-alt"></i> Sair
                </button>
            </div>
        </header>
        
        <?php if (isset($_SESSION['mensagem'])): ?>
            <div class="alert alert-success">
                <?= $_SESSION['mensagem'] ?>
                <?php unset($_SESSION['mensagem']); ?>
            </div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['erro'])): ?>
            <div class="alert alert-danger">
                <?= $_SESSION['erro'] ?>
                <?php unset($_SESSION['erro']); ?>
            </div>
        <?php endif; ?>
        
        <div class="tabs">
            <button class="tab-btn active" data-tab="cardapio-dia">Cardápio do Dia</button>
            <button class="tab-btn" data-tab="cardapio-bar">Cardápio do Bar</button>
            <button class="tab-btn" data-tab="produtos">Produtos</button>
            <button class="tab-btn" data-tab="relatorios">Relatórios</button>
        </div>
        
        <!-- Cardápio do Dia -->
        <div class="tab-content active" id="cardapio-dia">
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Cardápio do Dia</h2>
                    <button class="btn" onclick="abrirModal('adicionar', 'cardapio_dia')">
                        <i class="fas fa-plus"></i> Adicionar Item
                    </button>
                </div>
                
                <table>
                    <thead>
                        <tr>
                            <th>Imagem</th>
                            <th>Nome</th>
                            <th>Descrição</th>
                            <th>Preço</th>
                            <th>Categoria</th>
                            <th>Status</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($cardapioDia as $item): ?>
                            <tr>
                                <td>
                                    <?php if ($item['imagem']): ?>
                                        <img src="<?= htmlspecialchars($item['imagem']) ?>" class="img-thumbnail" alt="<?= htmlspecialchars($item['nome']) ?>">
                                    <?php else: ?>
                                        <div class="img-placeholder">
                                            <i class="fas fa-utensils"></i>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td><?= htmlspecialchars($item['nome']) ?></td>
                                <td><?= htmlspecialchars($item['descricao']) ?></td>
                                <td>MZN <?= number_format($item['preco'] ?? 0, 2, ',', '.') ?></td>
                                <td><?= htmlspecialchars($item['categoria']) ?></td>
                                <td>
                                    <?php if ($item['disponivel']): ?>
                                        <span class="badge badge-success">Disponível</span>
                                    <?php else: ?>
                                        <span class="badge badge-danger">Indisponível</span>
                                    <?php endif; ?>
                                    <?php if ($item['destaque']): ?>
                                        <span class="badge badge-warning">Destaque</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <button class="btn btn-sm" onclick="abrirModal('editar', 'cardapio_dia', <?= $item['id'] ?>)">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button class="btn btn-sm btn-danger" onclick="confirmarRemocao('cardapio_dia', <?= $item['id'] ?>)">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <!-- Cardápio do Bar -->
        <div class="tab-content" id="cardapio-bar">
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Cardápio do Bar</h2>
                    <button class="btn" onclick="abrirModal('adicionar', 'cardapio_bar')">
                        <i class="fas fa-plus"></i> Adicionar Item
                    </button>
                </div>
                
                <table>
                    <thead>
                        <tr>
                            <th>Imagem</th>
                            <th>Nome</th>
                            <th>Descrição</th>
                            <th>Preço</th>
                            <th>Categoria</th>
                            <th>Status</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($cardapioBar as $item): ?>
                            <tr>
                                <td>
                                    <?php if ($item['imagem']): ?>
                                        <img src="<?= htmlspecialchars($item['imagem']) ?>" class="img-thumbnail" alt="<?= htmlspecialchars($item['nome']) ?>">
                                    <?php else: ?>
                                        <div class="img-placeholder">
                                            <i class="fas fa-glass-martini-alt"></i>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td><?= htmlspecialchars($item['nome']) ?></td>
                                <td><?= htmlspecialchars($item['descricao']) ?></td>
                                <td>MZN <?= number_format($item['preco'] ?? 0, 2, ',', '.') ?></td>
                                <td><?= htmlspecialchars($item['categoria']) ?></td>
                                <td>
                                    <?php if ($item['disponivel']): ?>
                                        <span class="badge badge-success">Disponível</span>
                                    <?php else: ?>
                                        <span class="badge badge-danger">Indisponível</span>
                                    <?php endif; ?>
                                    <?php if ($item['destaque']): ?>
                                        <span class="badge badge-warning">Destaque</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <button class="btn btn-sm" onclick="abrirModal('editar', 'cardapio_bar', <?= $item['id'] ?>)">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button class="btn btn-sm btn-danger" onclick="confirmarRemocao('cardapio_bar', <?= $item['id'] ?>)">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <!-- Produtos -->
        <div class="tab-content" id="produtos">
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Produtos</h2>
                    <button class="btn" onclick="abrirModal('adicionar', 'produto')">
                        <i class="fas fa-plus"></i> Adicionar Produto
                    </button>
                </div>
                
                <table>
                    <thead>
                        <tr>
                            <th>Imagem</th>
                            <th>Nome</th>
                            <th>Descrição</th>
                            <th>Preço</th>
                            <th>Estoque</th>
                            <th>Categoria</th>
                            <th>Status</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($produtos as $produto): ?>
                            <tr>
                                <td>
                                    <?php if ($produto['foto_principal']): ?>
                                        <img src="<?= htmlspecialchars($produto['foto_principal']) ?>" class="img-thumbnail" alt="<?= htmlspecialchars($produto['nome_produto']) ?>">
                                    <?php else: ?>
                                        <div class="img-placeholder">
                                            <i class="fas fa-box"></i>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td><?= htmlspecialchars($produto['nome_produto']) ?></td>
                                <td><?= htmlspecialchars($produto['descricao']) ?></td>
                                <td>MZN <?= number_format($produto['preco_venda'], 2, ',', '.') ?></td>
                                <td><?= $produto['quantidade_estoque'] ?></td>
                                <td><?= htmlspecialchars($produto['categoria']) ?></td>
                                <td>
                                    <?php if ($produto['disponivel']): ?>
                                        <span class="badge badge-success">Disponível</span>
                                    <?php else: ?>
                                        <span class="badge badge-danger">Indisponível</span>
                                    <?php endif; ?>
                                    <?php if ($produto['destaque']): ?>
                                        <span class="badge badge-warning">Destaque</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <button class="btn btn-sm" onclick="abrirModal('editar', 'produto', <?= $produto['id_produto'] ?>)">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button class="btn btn-sm btn-danger" onclick="confirmarRemocao('produto', <?= $produto['id_produto'] ?>)">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <!-- Relatórios (nova funcionalidade) -->
        <div class="tab-content" id="relatorios">
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Relatórios</h2>
                </div>
                
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header">
                                    <h3>Produtos em Baixo Estoque</h3>
                                </div>
                                <div class="card-body">
                                    <table class="table">
                                        <thead>
                                            <tr>
                                                <th>Produto</th>
                                                <th>Estoque</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php
                                            $baixoEstoque = listarItens($mysqli, 'produtos', 'quantidade_estoque ASC', "quantidade_estoque < 10 AND disponivel = 1");
                                            foreach ($baixoEstoque as $produto): ?>
                                                <tr>
                                                    <td><?= htmlspecialchars($produto['nome_produto']) ?></td>
                                                    <td class="<?= $produto['quantidade_estoque'] < 5 ? 'text-danger' : 'text-warning' ?>">
                                                        <?= $produto['quantidade_estoque'] ?>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header">
                                    <h3>Itens Mais Vendidos</h3>
                                </div>
                                <div class="card-body">
                                    <p class="text-muted">Relatório em desenvolvimento</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Modal para adicionar/editar -->
    <div id="modalForm" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title" id="modalTitle">Adicionar Item</h3>
                <span class="close" onclick="fecharModal()">&times;</span>
            </div>
            
            <form id="formItem" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="acao" id="formAcao">
                <input type="hidden" name="id" id="formId">
                <input type="hidden" name="id_produto" id="formIdProduto">
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                
                <div class="form-group">
                    <label class="form-label">Nome</label>
                    <input type="text" name="nome" id="formNome" class="form-control" required>
                    <input type="text" name="nome_produto" id="formNomeProduto" class="form-control" style="display: none;" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Descrição</label>
                    <textarea name="descricao" id="formDescricao" class="form-control" rows="3"></textarea>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Preço</label>
                    <input type="number" name="preco" id="formPreco" class="form-control" step="0.01" min="0" required>
                    <input type="number" name="preco_venda" id="formPrecoVenda" class="form-control" step="0.01" min="0" style="display: none;" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Categoria</label>
                    <select name="categoria" id="formCategoria" class="form-control" required>
                        <option value="">Selecione uma categoria</option>
                        <?php
                        // Categorias para cardápio
                        $categoriasCardapio = ['Entradas', 'Pratos Principais', 'Sobremesas', 'Bebidas', 'Acompanhamentos'];
                        foreach ($categoriasCardapio as $categoria): ?>
                            <option value="<?= htmlspecialchars($categoria) ?>" class="categoria-cardapio"><?= htmlspecialchars($categoria) ?></option>
                        <?php endforeach; ?>
                        
                        <!-- Categorias para produtos -->
                        <option value="Bebidas" class="categoria-produto" style="display: none;">Bebidas</option>
                        <option value="Limpeza" class="categoria-produto" style="display: none;">Limpeza</option>
                        <option value="Utensílios" class="categoria-produto" style="display: none;">Utensílios</option>
                        <option value="Alimentos" class="categoria-produto" style="display: none;">Alimentos</option>
                        <option value="Outros" class="categoria-produto" style="display: none;">Outros</option>
                    </select>
                </div>
                
                <div class="form-group" id="groupTempoPreparo">
                    <label class="form-label">Tempo de Preparo (minutos)</label>
                    <input type="number" name="tempo_preparo" id="formTempoPreparo" class="form-control" min="0">
                </div>
                
                <div class="form-group" id="groupCusto">
                    <label class="form-label">Custo</label>
                    <input type="number" name="custo" id="formCusto" class="form-control" step="0.01" min="0">
                </div>
                
                <div class="form-group" id="groupQuantidadeEstoque">
                    <label class="form-label">Quantidade em Estoque</label>
                    <input type="number" name="quantidade_estoque" id="formQuantidadeEstoque" class="form-control" min="0">
                </div>
                
                <div class="form-group" id="groupPrecoCompra">
                    <label class="form-label">Preço de Compra</label>
                    <input type="number" name="preco_compra" id="formPrecoCompra" class="form-control" step="0.01" min="0">
                </div>
                
                <div class="form-group">
                    <label class="form-label" id="labelImagem">Imagem</label>
                    <input type="file" name="imagem" id="formImagem" class="form-control" accept="image/*" onchange="previewImage(this, 'previewImagem')">
                    <input type="file" name="foto_principal" id="formFotoPrincipal" class="form-control" accept="image/*" style="display: none;" onchange="previewImage(this, 'previewFotoPrincipal')">
                    <small class="text-muted">Formatos aceitos: JPG, PNG, GIF, WEBP (até 5MB)</small>
                    <img id="previewImagem" class="preview-image" src="" alt="Pré-visualização">
                    <img id="previewFotoPrincipal" class="preview-image" src="" alt="Pré-visualização" style="display: none;">
                </div>
                
                <div class="form-group">
                    <div class="form-check">
                        <input type="checkbox" name="destaque" id="formDestaque" class="form-check-input">
                        <label class="form-label">Destaque</label>
                    </div>
                </div>
                
                <div class="form-group">
                    <div class="form-check">
                        <input type="checkbox" name="disponivel" id="formDisponivel" class="form-check-input" checked>
                        <label class="form-label">Disponível</label>
                    </div>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="fecharModal()">Cancelar</button>
                    <button type="submit" class="btn">Salvar</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Modal de confirmação -->
    <div id="modalConfirmacao" class="modal">
        <div class="modal-content" style="max-width: 500px;">
            <div class="modal-header">
                <h3 class="modal-title">Confirmar Exclusão</h3>
                <span class="close" onclick="fecharModalConfirmacao()">&times;</span>
            </div>
            
            <div style="padding: 20px;">
                <p>Tem certeza que deseja remover este item?</p>
                <p class="text-muted">Esta ação não pode ser desfeita.</p>
            </div>
            
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="fecharModalConfirmacao()">Cancelar</button>
                <form id="formRemocao" method="POST" style="display: inline;">
                    <input type="hidden" name="acao" id="formAcaoRemocao">
                    <input type="hidden" name="id" id="formIdRemocao">
                    <input type="hidden" name="id_produto" id="formIdProdutoRemocao">
                    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                    <button type="submit" class="btn btn-danger">Remover</button>
                </form>
            </div>
        </div>
    </div>
    
    <script>
        // Tabs functionality
        const tabBtns = document.querySelectorAll('.tab-btn');
        const tabContents = document.querySelectorAll('.tab-content');
        
        tabBtns.forEach(btn => {
            btn.addEventListener('click', () => {
                const tabId = btn.getAttribute('data-tab');
                
                // Remove active class from all buttons and contents
                tabBtns.forEach(b => b.classList.remove('active'));
                tabContents.forEach(c => c.classList.remove('active'));
                
                // Add active class to clicked button and corresponding content
                btn.classList.add('active');
                document.getElementById(tabId).classList.add('active');
            });
        });
        
        // Modal functions
        function abrirModal(acao, tipo, id = null) {
            const modal = document.getElementById('modalForm');
            const modalTitle = document.getElementById('modalTitle');
            const formAcao = document.getElementById('formAcao');
            const formId = document.getElementById('formId');
            const formIdProduto = document.getElementById('formIdProduto');
            const formNome = document.getElementById('formNome');
            const formNomeProduto = document.getElementById('formNomeProduto');
            const formPreco = document.getElementById('formPreco');
            const formPrecoVenda = document.getElementById('formPrecoVenda');
            const formImagem = document.getElementById('formImagem');
            const formFotoPrincipal = document.getElementById('formFotoPrincipal');
            const groupTempoPreparo = document.getElementById('groupTempoPreparo');
            const groupCusto = document.getElementById('groupCusto');
            const groupQuantidadeEstoque = document.getElementById('groupQuantidadeEstoque');
            const groupPrecoCompra = document.getElementById('groupPrecoCompra');
            const labelImagem = document.getElementById('labelImagem');
            const previewImagem = document.getElementById('previewImagem');
            const previewFotoPrincipal = document.getElementById('previewFotoPrincipal');
            
            // Reset form
            document.getElementById('formItem').reset();
            previewImagem.style.display = 'none';
            previewFotoPrincipal.style.display = 'none';
            
            // Mostrar/ocultar campos específicos
            const isProduto = tipo === 'produto';
            
            // Alternar entre campos de produto e cardápio
            formNome.style.display = isProduto ? 'none' : 'block';
            formNomeProduto.style.display = isProduto ? 'block' : 'none';
            formPreco.style.display = isProduto ? 'none' : 'block';
            formPrecoVenda.style.display = isProduto ? 'block' : 'none';
            formImagem.style.display = isProduto ? 'none' : 'block';
            formFotoPrincipal.style.display = isProduto ? 'block' : 'none';
            groupTempoPreparo.style.display = isProduto ? 'none' : 'block';
            groupCusto.style.display = isProduto ? 'none' : 'block';
            groupQuantidadeEstoque.style.display = isProduto ? 'block' : 'none';
            groupPrecoCompra.style.display = isProduto ? 'block' : 'none';
            labelImagem.textContent = isProduto ? 'Foto Principal' : 'Imagem';
            previewImagem.style.display = isProduto ? 'none' : 'none';
            previewFotoPrincipal.style.display = isProduto ? 'none' : 'none';
            
            // Mostrar categorias apropriadas
            document.querySelectorAll('.categoria-cardapio').forEach(el => {
                el.style.display = isProduto ? 'none' : 'block';
            });
            document.querySelectorAll('.categoria-produto').forEach(el => {
                el.style.display = isProduto ? 'block' : 'none';
            });
            
            if (acao === 'adicionar') {
                modalTitle.textContent = isProduto ? 'Adicionar Produto' : 'Adicionar Item';
                formAcao.value = isProduto ? 'adicionar_produto' : `adicionar_${tipo}`;
                formId.value = '';
                formIdProduto.value = '';
            } else if (acao === 'editar' && id) {
                modalTitle.textContent = isProduto ? 'Editar Produto' : 'Editar Item';
                formAcao.value = isProduto ? 'editar_produto' : `editar_${tipo}`;
                
                // Carregar dados do item via AJAX
                fetch(`?ajax=carregar_item&tipo=${tipo}&id=${id}`)
                    .then(response => response.json())
                    .then(data => {
                        if (!data) {
                            throw new Error('Item não encontrado');
                        }
                        
                        if (isProduto) {
                            formIdProduto.value = data.id_produto;
                            formNomeProduto.value = data.nome_produto;
                            formDescricao.value = data.descricao;
                            formPrecoVenda.value = data.preco_venda;
                            formCategoria.value = data.categoria;
                            formQuantidadeEstoque.value = data.quantidade_estoque;
                            formPrecoCompra.value = data.preco_compra;
                            formDestaque.checked = data.destaque == 1;
                            formDisponivel.checked = data.disponivel == 1;
                            
                            // Mostrar pré-visualização da imagem se existir
                            if (data.foto_principal) {
                                previewFotoPrincipal.src = data.foto_principal;
                                previewFotoPrincipal.style.display = 'block';
                            }
                        } else {
                            formId.value = data.id;
                            formNome.value = data.nome;
                            formDescricao.value = data.descricao;
                            formPreco.value = data.preco;
                            formCategoria.value = data.categoria;
                            formTempoPreparo.value = data.tempo_preparo;
                            formCusto.value = data.custo;
                            formDestaque.checked = data.destaque == 1;
                            formDisponivel.checked = data.disponivel == 1;
                            
                            // Mostrar pré-visualização da imagem se existir
                            if (data.imagem) {
                                previewImagem.src = data.imagem;
                                previewImagem.style.display = 'block';
                            }
                        }
                    })
                    .catch(error => {
                        console.error('Erro ao carregar dados:', error);
                        alert('Erro ao carregar dados do item: ' + error.message);
                    });
            }
            
            modal.style.display = 'block';
        }
        
        function fecharModal() {
            document.getElementById('modalForm').style.display = 'none';
        }
        
        function confirmarRemocao(tipo, id) {
            const modal = document.getElementById('modalConfirmacao');
            const formAcao = document.getElementById('formAcaoRemocao');
            const formId = document.getElementById('formIdRemocao');
            const formIdProduto = document.getElementById('formIdProdutoRemocao');
            
            if (tipo === 'produto') {
                formAcao.value = 'remover_produto';
                formIdProduto.value = id;
                formId.value = '';
            } else {
                formAcao.value = `remover_${tipo}`;
                formId.value = id;
                formIdProduto.value = '';
            }
            
            modal.style.display = 'block';
        }
        
        function fecharModalConfirmacao() {
            document.getElementById('modalConfirmacao').style.display = 'none';
        }
        
        // Pré-visualização de imagem (nova funcionalidade)
        function previewImage(input, previewId) {
            const preview = document.getElementById(previewId);
            const file = input.files[0];
            
            if (file) {
                const reader = new FileReader();
                
                reader.onload = function(e) {
                    preview.src = e.target.result;
                    preview.style.display = 'block';
                }
                
                reader.readAsDataURL(file);
            } else {
                preview.src = '';
                preview.style.display = 'none';
            }
        }
        
        // Form validation
        document.getElementById('formItem').addEventListener('submit', function(e) {
            const tipo = document.getElementById('formAcao').value.includes('produto') ? 'produto' : 'cardapio';
            let isValid = true;
            
            // Validate name
            const nomeField = tipo === 'produto' ? 'formNomeProduto' : 'formNome';
            if (!document.getElementById(nomeField).value.trim()) {
                alert('O nome é obrigatório');
                isValid = false;
            }
            
            // Validate price
            const precoField = tipo === 'produto' ? 'formPrecoVenda' : 'formPreco';
            const preco = parseFloat(document.getElementById(precoField).value);
            if (isNaN(preco) || preco <= 0) {
                alert('Preço inválido');
                isValid = false;
            }
            
            // Validate category
            if (!document.getElementById('formCategoria').value.trim()) {
                alert('A categoria é obrigatória');
                isValid = false;
            }
            
            // Additional validation for products
            if (tipo === 'produto') {
                const estoque = parseInt(document.getElementById('formQuantidadeEstoque').value);
                if (isNaN(estoque) || estoque < 0) {
                    alert('Quantidade em estoque inválida');
                    isValid = false;
                }
                
                const precoCompra = parseFloat(document.getElementById('formPrecoCompra').value);
                if (isNaN(precoCompra) || precoCompra <= 0) {
                    alert('Preço de compra inválido');
                    isValid = false;
                }
            }
            
            if (!isValid) {
                e.preventDefault();
            }
        });
        
        // Close modals when clicking outside
        window.onclick = function(event) {
            if (event.target.className === 'modal') {
                event.target.style.display = 'none';
            }
        }


        


    </script>
</body>
</html>