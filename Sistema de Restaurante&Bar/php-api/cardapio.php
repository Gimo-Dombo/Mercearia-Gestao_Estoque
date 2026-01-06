<?php
//require_once 'conexao.php';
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