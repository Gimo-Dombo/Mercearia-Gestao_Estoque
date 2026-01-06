<?php
require 'db.php';
//require 'auth.php';
//requireNivelAcesso('admin');

// Verificar se é uma requisição POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
    $acao = isset($_POST['acao']) ? $_POST['acao'] : '';
    
    if ($id > 0 && in_array($acao, ['ativar', 'desativar'])) {
        // Prevenir que o usuário desative a si mesmo
        if ($id == ($_SESSION['usuario_id'] ?? 0)) {
            $_SESSION['error'] = "Você não pode alterar seu próprio status!";
            header('Location: gerenciar_usuarios.php');
            exit();
        }
        
        $novo_status = $acao === 'ativar' ? 1 : 0;
        
        // Atualizar status do usuário
        $query = "UPDATE usuarios SET ativo = ? WHERE id = ?";
        $stmt = $mysqli->prepare($query);
        $stmt->bind_param('ii', $novo_status, $id);
        
        if ($stmt->execute()) {
            $_SESSION['success'] = "Usuário " . ($acao === 'ativar' ? 'ativado' : 'desativado') . " com sucesso!";
            
            // Registrar a ação no log (se a tabela existir)
            try {
                $log_query = "INSERT INTO logs_usuarios (usuario_id, acao, descricao, admin_id) 
                             VALUES (?, ?, ?, ?)";
                $log_stmt = $mysqli->prepare($log_query);
                $descricao = $acao === 'ativar' ? 'Usuário ativado no sistema' : 'Usuário desativado no sistema';
                $admin_id = $_SESSION['usuario_id'] ?? null;
                $log_stmt->bind_param('issi', $id, $acao, $descricao, $admin_id);
                $log_stmt->execute();
            } catch (Exception $e) {
                // Ignora erro se a tabela de logs não existir
                error_log("Erro ao registrar log: " . $e->getMessage());
            }
        } else {
            $_SESSION['error'] = "Erro ao alterar status do usuário: " . $mysqli->error;
        }
        
        $stmt->close();
    } else {
        $_SESSION['error'] = "Parâmetros inválidos!";
    }
    
    // Redirecionar de volta para a página de gerenciamento
    header('Location: gerenciar_usuarios.php');
    exit();
} else {
    // Se não for POST, redirecionar
    header('Location: gerenciar_usuarios.php');
    exit();
}
?>