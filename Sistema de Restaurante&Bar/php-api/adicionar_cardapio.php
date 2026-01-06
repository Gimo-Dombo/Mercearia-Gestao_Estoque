<?php
session_start();

// Configuração da conexão com o banco de dados
include '../PHP/Conexao-e-Acesso-Seguranca/conexao.php';
// Certifique-se de que $pdo está definido no arquivo de conexão


// Funções de autenticação
/* function fazerLogin($mysqli, $email, $senha) {
    $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE email = ?");
    $stmt->execute([$email]);
    $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($usuario && password_verify($senha, $usuario['senha'])) {
        $_SESSION['usuario'] = $usuario;
        return true;
    return false;
    

function estaLogado() {
    return isset($_SESSION['usuario']);

/*

function fazerLogout() {
    session_destroy();
    header("Location: login.php");
    exit;
}   */

function listarCardapioDia($pdo) {
    $stmt = $pdo->query("SELECT * FROM cardapio_dia ORDER BY categoria, nome");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
function adicionarItemCardapioDia($pdo, $dados, $imagem) {
    $caminhoImagem = uploadImagem($imagem);
    
    $stmt = $pdo->prepare("INSERT INTO cardapio_dia (nome, descricao, preco, categoria, imagem, tempo_preparo, custo, destaque, disponivel) 
                          VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([
        $dados['nome'],
        $dados['descricao'],
        $dados['preco'],
        $dados['categoria'],
        $caminhoImagem,
        $dados['tempo_preparo'],
        $dados['custo'],
        isset($dados['destaque']) ? 1 : 0,
        isset($dados['disponivel']) ? 1 : 0
    ]);
    
    return $pdo->lastInsertId();
    return $pdo->lastInsertId();
}
function atualizarItemCardapioDia($pdo, $id, $dados, $imagem = null) {
    $valores = [];
    
    foreach ($dados as $campo => $valor) {
        if ($campo !== 'id') {
            $campos[] = "$campo = ?";
            $valores[] = $valor;
        }
    }
    
    if ($imagem && $imagem['error'] === UPLOAD_ERR_OK) {
        $caminhoImagem = uploadImagem($imagem);
        $campos[] = "imagem = ?";
        $valores[] = $caminhoImagem;
    }
    
    $valores[] = $id;
    
    $sql = "UPDATE cardapio_dia SET " . implode(', ', $campos) . " WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    return $stmt->execute($valores);
}
    return $stmt->execute($valores);
}
function removerItemCardapioDia($pdo, $id) {
}

function listarCardapioBar($pdo) {
    $stmt = $pdo->query("SELECT * FROM cardapio_bar ORDER BY categoria, nome");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
function adicionarItemCardapioBar($pdo, $dados, $imagem) {
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
function adicionarItemCardapioBar($pdo, $dados, $imagem) {
    $stmt->execute([
        $dados['nome'],
        $dados['descricao'],
        $dados['preco'],
        $dados['categoria'],
        $caminhoImagem,
        $dados['tempo_preparo'],
        $dados['custo'],
        isset($dados['destaque']) ? 1 : 0,
        isset($dados['disponivel']) ? 1 : 0
    ]);
    
    return $pdo->lastInsertId();
}
}
function atualizarItemCardapioBar($pdo, $id, $dados, $imagem = null) {
    $campos = [];
    return $pdo->lastInsertId();
}
function atualizarItemCardapioBar($pdo, $id, $dados, $imagem = null) {
            $campos[] = "$campo = ?";
            $valores[] = $valor;
        }
    }
    
    if ($imagem && $imagem['error'] === UPLOAD_ERR_OK) {
        $caminhoImagem = uploadImagem($imagem);
        $campos[] = "imagem = ?";
        $valores[] = $caminhoImagem;
    }
    
    $valores[] = $id;
    
    $sql = "UPDATE cardapio_bar SET " . implode(', ', $campos) . " WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    return $stmt->execute($valores);
}
}
function removerItemCardapioBar($pdo, $id) {
    $stmt = $pdo->prepare("DELETE FROM cardapio_bar WHERE id = ?");
    return $stmt->execute([$id]);
    return $stmt->execute($valores);
}
function removerItemCardapioBar($pdo, $id) {
    $stmt = $pdo->query("SELECT * FROM produtos ORDER BY categoria, nome_produto");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
    return $stmt->execute([$id]);
}
    $caminhoImagem = uploadImagem($imagem);
    
    $stmt = $pdo->prepare("INSERT INTO produtos (nome_produto, descricao, preco_venda, categoria, foto_principal, quantidade_estoque, preco_compra, destaque, disponivel) 
                          VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
function adicionarProduto($pdo, $dados, $imagem) {
        $dados['categoria'],
        $caminhoImagem,
        $dados['quantidade_estoque'],
        $dados['preco_compra'],
        isset($dados['destaque']) ? 1 : 0,
        isset($dados['disponivel']) ? 1 : 0
    ]);
    
    return $pdo->lastInsertId();
}
}
function atualizarProduto($pdo, $id, $dados, $imagem = null) {
    $campos = [];
    $valores = [];
    
    foreach ($dados as $campo => $valor) {
        if ($campo !== 'id_produto') {
    return $pdo->lastInsertId();
}
function atualizarProduto($pdo, $id, $dados, $imagem = null) {
    
    if ($imagem && $imagem['error'] === UPLOAD_ERR_OK) {
        $caminhoImagem = uploadImagem($imagem);
        $campos[] = "foto_principal = ?";
        $valores[] = $caminhoImagem;
    }
    
    $valores[] = $id;
    
    $sql = "UPDATE produtos SET " . implode(', ', $campos) . " WHERE id_produto = ?";
    $stmt = $pdo->prepare($sql);
    return $stmt->execute($valores);
}
}
function removerProduto($pdo, $id) {
    $stmt = $pdo->prepare("DELETE FROM produtos WHERE id_produto = ?");
    return $stmt->execute([$id]);
}
}

// Função auxiliar para upload de imagens
    return $stmt->execute($valores);
}
function removerProduto($pdo, $id) {
    
    $extensao = pathinfo($imagem['name'], PATHINFO_EXTENSION);
    $nomeUnico = uniqid() . '.' . $extensao;
    $caminho = 'uploads/' . $nomeUnico;
    
    if (!move_uploaded_file($imagem['tmp_name'], $caminho)) {
        return null;
    }
    
    return $caminho;
}
// Processamento de formulários
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['acao'])) {
        try {
            switch ($_POST['acao']) {
                case 'adicionar_cardapio_dia':
                    $id = adicionarItemCardapioDia($pdo, $_POST, $_FILES['imagem']);
                    $_SESSION['mensagem'] = "Item adicionado com sucesso!";
                    break;
                    
                case 'editar_cardapio_dia':
                    atualizarItemCardapioDia($pdo, $_POST['id'], $_POST, $_FILES['imagem']);
                    $_SESSION['mensagem'] = "Item atualizado com sucesso!";
                    break;
                    
                case 'remover_cardapio_dia':
                    removerItemCardapioDia($pdo, $_POST['id']);
                    $_SESSION['mensagem'] = "Item removido com sucesso!";
                    break;
                    
                case 'adicionar_cardapio_bar':
                    $id = adicionarItemCardapioBar($pdo, $_POST, $_FILES['imagem']);
                    $_SESSION['mensagem'] = "Item adicionado com sucesso!";
                    break;
                    
                case 'editar_cardapio_bar':
                    atualizarItemCardapioBar($pdo, $_POST['id'], $_POST, $_FILES['imagem']);
                    $_SESSION['mensagem'] = "Item atualizado com sucesso!";
                    break;
                    
                case 'remover_cardapio_bar':
                    removerItemCardapioBar($pdo, $_POST['id']);
                    $_SESSION['mensagem'] = "Item removido com sucesso!";
                    break;
                    
                case 'adicionar_produto':
                    $id = adicionarProduto($pdo, $_POST, $_FILES['foto_principal']);
                    $_SESSION['mensagem'] = "Produto adicionado com sucesso!";
                    break;
                    
                case 'editar_produto':
                    atualizarProduto($pdo, $_POST['id_produto'], $_POST, $_FILES['foto_principal']);
                    $_SESSION['mensagem'] = "Produto atualizado com sucesso!";
                    break;
                    
                case 'remover_produto':
                    removerProduto($pdo, $_POST['id_produto']);
                    $_SESSION['mensagem'] = "Produto removido com sucesso!";
                    break;
                    
                case 'login':
                    if (fazerLogin($pdo, $_POST['email'], $_POST['senha'])) {
                        header("Location: index.php");
                        exit;
                    } else {
                        $_SESSION['erro'] = "Email ou senha incorretos!";
                    }
                    break;
            }
            
            header("Location: " . $_SERVER['PHP_SELF']);
            exit;
        } catch (PDOException $e) {
            $_SESSION['erro'] = "Erro ao processar a ação: " . $e->getMessage();
        }
    }
}
}

// Verificar autenticação
/* if (!estaLogado() && basename($_SERVER['PHP_SELF']) !== 'login.php') {
    header("Location: login.php");
    exit;
}   */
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
    <?php if (basename($_SERVER['PHP_SELF']) === 'login.php'): ?>
        <div class="login-container">
            <h1 class="login-title">Painel Administrativo</h1>
            
            <?php if (isset($_SESSION['erro'])): ?>
                <div class="alert alert-danger">
                    <?= $_SESSION['erro'] ?>
                    <?php unset($_SESSION['erro']); ?>
                </div>
            <?php endif; ?>
            
            <form method="POST">
                <input type="hidden" name="acao" value="login">
                
                <div class="form-group">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Senha</label>
                    <input type="password" name="senha" class="form-control" required>
                </div>
                
                <button type="submit" class="btn" style="width: 100%;">Entrar</button>
            </form>
        </div>
    <?php else: ?>
        <div class="container">
            <header>
                <a href="index.php" class="logo">Restaurante Admin</a>
                <div class="user-info">
                    <span>
                        <?php if (isset($_SESSION['usuario']) && isset($_SESSION['usuario']['nome'])): ?>
                            <?= htmlspecialchars($_SESSION['usuario']['nome']) ?>
                        <?php else: ?>
                            Visitante
                        <?php endif; ?>
                    </span>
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
                            <?php foreach (listarCardapioDia($pdo) as $item): ?>
                                <tr>
                                    <td>
                                        <?php if ($item['imagem']): ?>
                                            <img src="<?= $item['imagem'] ?>" class="img-thumbnail" alt="<?= htmlspecialchars($item['nome']) ?>">
                                        <?php else: ?>
                                            <div style="width: 80px; height: 80px; background-color: #eee; display: flex; align-items: center; justify-content: center;">
                                                <i class="fas fa-utensils" style="font-size: 1.5rem; color: #999;"></i>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= htmlspecialchars($item['nome']) ?></td>
                                    <td><?= htmlspecialchars($item['descricao']) ?></td>
                                    <td>MZN <?= number_format($item['preco'], 2, ',', '.') ?></td>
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
                            <?php foreach (listarCardapioBar($pdo) as $item): ?>
                                <tr>
                                    <td>
                                        <?php if ($item['imagem']): ?>
                                            <img src="<?= $item['imagem'] ?>" class="img-thumbnail" alt="<?= htmlspecialchars($item['nome']) ?>">
                                        <?php else: ?>
                                            <div style="width: 80px; height: 80px; background-color: #eee; display: flex; align-items: center; justify-content: center;">
                                                <i class="fas fa-glass-martini-alt" style="font-size: 1.5rem; color: #999;"></i>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= htmlspecialchars($item['nome']) ?></td>
                                    <td><?= htmlspecialchars($item['descricao']) ?></td>
                                    <td>MZN <?= number_format($item['preco'], 2, ',', '.') ?></td>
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
                            <?php foreach (listarProdutos($pdo) as $produto): ?>
                                <tr>
                                    <td>
                                        <?php if ($produto['foto_principal']): ?>
                                            <img src="<?= $produto['foto_principal'] ?>" class="img-thumbnail" alt="<?= htmlspecialchars($produto['nome_produto']) ?>">
                                        <?php else: ?>
                                            <div style="width: 80px; height: 80px; background-color: #eee; display: flex; align-items: center; justify-content: center;">
                                                <i class="fas fa-box" style="font-size: 1.5rem; color: #999;"></i>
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
                    
                    <div class="form-group">
                        <label class="form-label">Nome</label>
                        <input type="text" name="nome" id="formNome" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Descrição</label>
                        <textarea name="descricao" id="formDescricao" class="form-control" rows="3"></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Preço</label>
                        <input type="number" name="preco" id="formPreco" class="form-control" step="0.01" min="0" required>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Categoria</label>
                        <input type="text" name="categoria" id="formCategoria" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Tempo de Preparo (minutos)</label>
                        <input type="number" name="tempo_preparo" id="formTempoPreparo" class="form-control" min="0">
                    </div>
                    
                    <div class="form-group">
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
                        <input type="file" name="imagem" id="formImagem" class="form-control" accept="image/*,video/*">
                        <input type="file" name="foto_principal" id="formFotoPrincipal" class="form-control" accept="image/*,video/*" style="display: none;">
                        <small class="text-muted">Formatos aceitos: JPG, PNG, GIF, MP4, WEBM</small>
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
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="fecharModalConfirmacao()">Cancelar</button>
                    <form id="formRemocao" method="POST" style="display: inline;">
                        <input type="hidden" name="acao" id="formAcaoRemocao">
                        <input type="hidden" name="id" id="formIdRemocao">
                        <input type="hidden" name="id_produto" id="formIdProdutoRemocao">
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
                const formImagem = document.getElementById('formImagem');
                const formFotoPrincipal = document.getElementById('formFotoPrincipal');
                const groupQuantidadeEstoque = document.getElementById('groupQuantidadeEstoque');
                const groupPrecoCompra = document.getElementById('groupPrecoCompra');
                const labelImagem = document.getElementById('labelImagem');
                
                // Reset form
                document.getElementById('formItem').reset();
                
                // Configurar para o tipo correto
                if (tipo === 'produto') {
                    formImagem.style.display = 'none';
                    formFotoPrincipal.style.display = 'block';
                    groupQuantidadeEstoque.style.display = 'block';
                    groupPrecoCompra.style.display = 'block';
                    labelImagem.textContent = 'Foto Principal';
                } else {
                    formImagem.style.display = 'block';
                    formFotoPrincipal.style.display = 'none';
                    groupQuantidadeEstoque.style.display = 'none';
                    groupPrecoCompra.style.display = 'none';
                    labelImagem.textContent = 'Imagem';
                }
                
                if (acao === 'adicionar') {
                    modalTitle.textContent = tipo === 'produto' ? 'Adicionar Produto' : 'Adicionar Item';
                    formAcao.value = tipo === 'produto' ? 'adicionar_produto' : `adicionar_${tipo}`;
                    formId.value = '';
                    formIdProduto.value = '';
                } else if (acao === 'editar' && id) {
                    modalTitle.textContent = tipo === 'produto' ? 'Editar Produto' : 'Editar Item';
                    formAcao.value = tipo === 'produto' ? 'editar_produto' : `editar_${tipo}`;
                    
                    // Carregar dados do item
                    fetch(`carregar_item.php?tipo=${tipo}&id=${id}`)
                        .then(response => response.json())
                        .then(data => {
                            if (tipo === 'produto') {
                                document.getElementById('formNome').value = data.nome_produto;
                                document.getElementById('formDescricao').value = data.descricao;
                                document.getElementById('formPreco').value = data.preco_venda;
                                document.getElementById('formCategoria').value = data.categoria;
                                document.getElementById('formQuantidadeEstoque').value = data.quantidade_estoque;
                                document.getElementById('formPrecoCompra').value = data.preco_compra;
                                document.getElementById('formIdProduto').value = data.id_produto;
                                document.getElementById('formDestaque').checked = data.destaque == 1;
                                document.getElementById('formDisponivel').checked = data.disponivel == 1;
                            } else {
                                document.getElementById('formNome').value = data.nome;
                                document.getElementById('formDescricao').value = data.descricao;
                                document.getElementById('formPreco').value = data.preco;
                                document.getElementById('formCategoria').value = data.categoria;
                                document.getElementById('formTempoPreparo').value = data.tempo_preparo;
                                document.getElementById('formCusto').value = data.custo;
                                document.getElementById('formId').value = data.id;
                                document.getElementById('formDestaque').checked = data.destaque == 1;
                                document.getElementById('formDisponivel').checked = data.disponivel == 1;
                            }
                        });
                }
                
                modal.style.display = 'block';
            }
            
            function fecharModal() {
                document.getElementById('modalForm').style.display = 'none';
            }
            
            // Confirmation modal functions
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
            
            // Close modals when clicking outside
            window.addEventListener('click', (event) => {
                if (event.target === document.getElementById('modalForm')) {
                    fecharModal();
                }
                if (event.target === document.getElementById('modalConfirmacao')) {
                    fecharModalConfirmacao();
                }
            });
            
            // Logout
            if (window.location.search.includes('logout')) {
                window.location.href = 'login.php';
            }
        </script>
    <?php endif; ?>
</body>
</html>