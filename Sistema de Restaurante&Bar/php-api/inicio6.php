<?php
// require_once 'conexao.php';
include '../PHP/Conexao-e-Acesso-Seguranca/conexao.php';

header('Content-Type: application/json');

// Função para lidar com erros
function handleError($message) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $message]);
    exit();
}

// Operações CRUD para Cardápio do Dia
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // Listar itens do cardápio do dia
    if (isset($_GET['action']) && $_GET['action'] === 'listar_cardapio') {
        try {
            $stmt = $mysqli->prepare("SELECT * FROM cardapio_dia WHERE ativo = 1 ORDER BY nome");
            $stmt->execute();
            $result = $stmt->get_result();
            $itens = $result->fetch_all(MYSQLI_ASSOC);
            echo json_encode(['success' => true, 'data' => $itens]);
        } catch (Exception $e) {
            handleError("Erro ao listar cardápio: " . $e->getMessage());
        }
    }
    
    // Listar itens do bar
    elseif (isset($_GET['action']) && $_GET['action'] === 'listar_bar') {
        try {
            $stmt = $mysqli->prepare("SELECT * FROM cardapio_bar WHERE ativo = 1 ORDER BY nome");
            $stmt->execute();
            $result = $stmt->get_result();
            $itens = $result->fetch_all(MYSQLI_ASSOC);
            echo json_encode(['success' => true, 'data' => $itens]);
        } catch (Exception $e) {
            handleError("Erro ao listar cardápio do bar: " . $e->getMessage());
        }
    }
    
    // Buscar item específico para edição
    elseif (isset($_GET['action']) && isset($_GET['id']) && $_GET['action'] === 'buscar_item') {
        $tabela = $_GET['tipo'] === 'dia' ? 'cardapio_dia' : 'cardapio_bar';
        $id = (int)$_GET['id'];
        
        try {
            $stmt = $mysqli->prepare("SELECT * FROM $tabela WHERE id = ?");
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $result = $stmt->get_result();
            $item = $result->fetch_assoc();
            
            if ($item) {
                echo json_encode(['success' => true, 'data' => $item]);
            } else {
                handleError("Item não encontrado");
            }
        } catch (Exception $e) {
            handleError("Erro ao buscar item: " . $e->getMessage());
        }
    }
}

// Operações POST (criação e atualização)
elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Inserir novo item no cardápio do dia
    if (isset($_POST['action']) && $_POST['action'] === 'inserir_cardapio') {
        $dados = json_decode(file_get_contents('php://input'), true);
        
        try {
            $stmt = $mysqli->prepare("INSERT INTO cardapio_dia (nome, categoria, descricao, preco, ativo, disponivel) VALUES (?, ?, ?, ?, 1, 1)");
            $stmt->bind_param('sssd', $dados['nome'], $dados['categoria'], $dados['descricao'], $dados['preco']);
            $stmt->execute();
            
            echo json_encode(['success' => true, 'message' => 'Item adicionado com sucesso', 'id' => $stmt->insert_id]);
        } catch (Exception $e) {
            handleError("Erro ao inserir item: " . $e->getMessage());
        }
    }
    
    // Inserir novo item no cardápio do bar
    elseif (isset($_POST['action']) && $_POST['action'] === 'inserir_bar') {
        $dados = json_decode(file_get_contents('php://input'), true);
        
        try {
            $stmt = $mysqli->prepare("INSERT INTO cardapio_bar (nome, categoria, descricao, preco, ativo) VALUES (?, ?, ?, ?, 1)");
            $stmt->bind_param('sssd', $dados['nome'], $dados['categoria'], $dados['descricao'], $dados['preco']);
            $stmt->execute();
            
            echo json_encode(['success' => true, 'message' => 'Item adicionado com sucesso', 'id' => $stmt->insert_id]);
        } catch (Exception $e) {
            handleError("Erro ao inserir item no bar: " . $e->getMessage());
        }
    }
    
    // Atualizar item do cardápio do dia
    elseif (isset($_POST['action']) && $_POST['action'] === 'atualizar_cardapio') {
        $dados = json_decode(file_get_contents('php://input'), true);
        
        try {
            $stmt = $mysqli->prepare("UPDATE cardapio_dia SET nome = ?, categoria = ?, descricao = ?, preco = ? WHERE id = ?");
            $stmt->bind_param('sssdi', $dados['nome'], $dados['categoria'], $dados['descricao'], $dados['preco'], $dados['id']);
            $stmt->execute();
            
            echo json_encode(['success' => true, 'message' => 'Item atualizado com sucesso']);
        } catch (Exception $e) {
            handleError("Erro ao atualizar item: " . $e->getMessage());
        }
    }
    
    // Atualizar item do bar
    elseif (isset($_POST['action']) && $_POST['action'] === 'atualizar_bar') {
        $dados = json_decode(file_get_contents('php://input'), true);
        
        try {
            $stmt = $mysqli->prepare("UPDATE cardapio_bar SET nome = ?, categoria = ?, descricao = ?, preco = ? WHERE id = ?");
            $stmt->bind_param('sssdi', $dados['nome'], $dados['categoria'], $dados['descricao'], $dados['preco'], $dados['id']);
            $stmt->execute();
            
            echo json_encode(['success' => true, 'message' => 'Item do bar atualizado com sucesso']);
        } catch (Exception $e) {
            handleError("Erro ao atualizar item do bar: " . $e->getMessage());
        }
    }
}

// Operações DELETE
elseif ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    parse_str(file_get_contents('php://input'), $_DELETE);
    
    // Remover item do cardápio do dia
    if (isset($_DELETE['action']) && $_DELETE['action'] === 'remover_cardapio') {
        $id = (int)$_DELETE['id'];
        
        try {
            $stmt = $mysqli->prepare("UPDATE cardapio_dia SET ativo = 0 WHERE id = ?");
            $stmt->bind_param('i', $id);
            $stmt->execute();
            
            echo json_encode(['success' => true, 'message' => 'Item removido com sucesso']);
        } catch (Exception $e) {
            handleError("Erro ao remover item: " . $e->getMessage());
        }
    }
    
    // Remover item do bar
    elseif (isset($_DELETE['action']) && $_DELETE['action'] === 'remover_bar') {
        $id = (int)$_DELETE['id'];
        
        try {
            $stmt = $mysqli->prepare("UPDATE cardapio_bar SET ativo = 0 WHERE id = ?");
            $stmt->bind_param('i', $id);
            $stmt->execute();
            
            echo json_encode(['success' => true, 'message' => 'Item do bar removido com sucesso']);
        } catch (Exception $e) {
            handleError("Erro ao remover item do bar: " . $e->getMessage());
        }
    }
}
?>



<!DOCTYPE html>
<html lang="pt">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>🍽️ Restaurante & Bar</title>
  <link rel="stylesheet" href="CSS/estilo3a.css">

</head>
<body>

  <header>
    <h1>🍽️ Restaurante & Bar</h1>
  </header>

  <aside>
    <nav>
      <ul>
        <li><a href="#">🏠 Início</a></li>
        <li><a href="#menu_cardapio">📖 Cardápio</a></li>
        <li><a href="#menu_bar">🍹 Bar</a></li>
        <li><a href="#">🛒 Pedidos Online</a></li>
        <li><a href="#">📍 Localização</a></li>
        <li><a href="#">📞 Contato / Reservas</a></li>
        <li><a href="#">👤 Área do Cliente</a></li>
      </ul>
    </nav>
  </aside>

  <main>
    <div class="C">
      <div class="C1">
        <!-- Formulário para inserir o Cardápio do Dia -->
        <section id="menu_cardapio">
          <h2>Inserir Cardápio do Dia</h2>
          <form id="formCardapioDia" enctype="multipart/form-data" method="POST" action="inserir_cardapio1.php">
            <label for="categoria">Categoria:</label>
            <select id="categoria" name="categoria" required>
              <option value="Entrada">Entradas</option>
              <option value="Prato Principal">Pratos Principais</option>
              <option value="Lanche/Sanduíche">Lanches e Sanduíches</option>
              <option value="Bebida">Bebidas</option>
              <option value="Sobremesa">Sobremesas</option>
            </select>
            <input type="text" name="nome" placeholder="Nome do Prato" required>
            <input type="number" step="0.01" name="preco" placeholder="Preço (MZN)" required>
            <label class="file-label" for="file_cardapio">📷 Escolher Imagem</label>
            <input type="file" name="imagem" id="file_cardapio" accept="image/*" required>
            <textarea name="descricao" placeholder="Descrição" required></textarea>
            <button type="submit">Adicionar Prato do Dia</button>
          </form>
        </section>
      </div>

      <div class="C2">
        <!-- Formulário para inserir o Cardápio do Bar -->
        <section id="menu_bar">
          <h2>Inserir Cardápio do Bar</h2>
          <form id="formCardapioBar" enctype="multipart/form-data" method="POST" action="inserir_bar1.php">
            <label for="categoria">Categoria:</label>
            <select id="categoria" name="categoria" required>
              <option value="Cocktail Clássico">Cocktails Clássicos</option>
              <option value="Shot/Especial">Shots e Especiais</option>
              <option value="Combo">Combos</option>
            </select>
            <input type="text" name="nome" placeholder="Nome da Bebida" required>
            <input type="number" step="0.01" name="preco" placeholder="Preço (MZN)" required>
            <label class="file-label" for="file_bar">📷 Escolher Imagem</label>
            <input type="file" name="imagem" id="file_bar" accept="image/*" required>
            <textarea name="descricao" placeholder="Descrição" required></textarea>
            <button type="submit">Adicionar Bebida</button>
          </form>
        </section>
      </div>
    </div>

    <!-- Área para exibir o Cardápio do Dia -->
    <section id="exibir_cardapio">
      <h2>Pratos do Dia</h2>
      <div id="lista_cardapio" class="grid"></div>
    </section>

    <!-- Área para exibir o Cardápio do Bar -->
    <section id="exibir_bar">
      <h2>Menu do Bar</h2>
      <div id="lista_bar" class="grid">
       
          
      </div>
    </section>

    <!-- Área para atualizar o Cardápio do Dia -->
    <section id="update_cardapio_dia">
      <h2>Atualizar Cardápio do Dia</h2>
      <label for="selectUpdateCardapio">Selecione um Prato:</label>
      <select id="selectUpdateCardapio">
        <option value="">Selecione um prato</option>
      </select>

      

      <form id="formAtualizaCardapioDia" enctype="multipart/form-data" method="POST" action="atualizar_cardapio.php">
        <input type="hidden" name="id" id="update_id">

        <label for="update_categoria">Categoria:</label>
        <select name="categoria" id="update_categoria" required>
          <option value="Entrada">Entradas</option>
          <option value="Prato Principal">Pratos Principais</option>
          <option value="Lanche/Sanduíche">Lanches e Sanduíches</option>
          <option value="Bebida">Bebidas</option>
          <option value="Sobremesa">Sobremesas</option>
        </select>

        <input type="text" name="nome" id="update_nome" placeholder="Nome do Prato" required>
        <input type="number" step="0.01" name="preco" placeholder="Preço (MZN)" required>
        <textarea name="descricao" id="update_descricao" placeholder="Descrição" required></textarea>

        <label class="file-label" for="update_imagem">📷 Atualizar Imagem (opcional)</label>
        <input type="file" name="imagem" id="update_imagem" accept="image/*">

        <button type="submit">Atualizar Cardápio do Dia</button>
      </form>

      <div id="updateMessage"></div>
    </section>

    <h3>Atualizar Cardápio do Bar</h3>
<form id="formAtualizarBar" enctype="multipart/form-data">
  <label for="selectUpdateBar">Selecionar item do bar:</label>
  
  <select id="selectUpdateBar">
    <option value="">Selecione uma bebida</option>
  </select>

  <label for="categoria">Categoria:</label>
  <input type="text" name="categoria" id="categoria" required>

  <label for="nome">Nome:</label>
  <input type="text" name="nome" id="nome" required>

  <input type="number" step="0.01" name="preco" placeholder="Preço (MZN)" required>

  <label for="descricao">Descrição:</label>
  <textarea name="descricao" id="descricao" required></textarea>

  <label for="imagem">Imagem:</label>
  <input type="file" name="imagem" id="imagem">

  <button type="submit">Atualizar</button>
</form>

<div id="mensagem"></div>

  </main>

  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <script src="JS/cardapio1.js"></script>
</body>
</html>
