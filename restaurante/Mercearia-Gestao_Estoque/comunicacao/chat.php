<?php
session_start();
require '../auth.php';
require '../db.php';

// Verificar se o usuário está logado
if (!isset($_SESSION['usuario_id'])) {
    header("Location: ../login.php");
    exit();
}

// Obter lista de usuários (exceto o atual)
$usuarios = $mysqli->query("
    SELECT id, nome, foto_perfil, nivel_acesso, 
           (SELECT COUNT(*) FROM mensagens WHERE remetente_id = usuarios.id AND destinatario_id = {$_SESSION['usuario_id']} AND lida = 0) as nao_lidas
    FROM usuarios 
    WHERE id != {$_SESSION['usuario_id']} AND ativo = 1
    ORDER BY nome
")->fetch_all(MYSQLI_ASSOC);

// Obter conversas recentes
$conversas = $mysqli->query("
    SELECT 
        m.*,
        u.nome as remetente_nome,
        u.foto_perfil as remetente_foto,
        (SELECT COUNT(*) FROM mensagens WHERE remetente_id = m.remetente_id AND destinatario_id = {$_SESSION['usuario_id']} AND lida = 0) as nao_lidas
    FROM mensagens m
    JOIN usuarios u ON m.remetente_id = u.id
    WHERE m.id IN (
        SELECT MAX(id) 
        FROM mensagens 
        WHERE destinatario_id = {$_SESSION['usuario_id']} OR remetente_id = {$_SESSION['usuario_id']}
        GROUP BY LEAST(remetente_id, destinatario_id), GREATEST(remetente_id, destinatario_id)
    )
    ORDER BY m.data_envio DESC
")->fetch_all(MYSQLI_ASSOC);

// Obter o ID do usuário atual para o JavaScript
$currentUserId = $_SESSION['usuario_id'];
$currentUserName = $_SESSION['nome'];
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chat - Sistema Mercearia</title>
    <link rel="stylesheet" href="../css/chat.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <div class="chat-container">
        <!-- Lista de contatos -->
        <div class="contact-list">
            <div class="chat-header">
                <h3>Conversas</h3>
                <button id="new-chat"><i class="fas fa-plus"></i></button>
            </div>
            
            <div class="search-box">
                <input type="text" id="contact-search" placeholder="Pesquisar contato...">
                <i class="fas fa-search"></i>
            </div>
            
            <div class="contacts" id="contacts-list">
                <?php foreach ($conversas as $conversa): 
                    $outroUsuarioId = $conversa['remetente_id'] == $_SESSION['usuario_id'] ? $conversa['destinatario_id'] : $conversa['remetente_id'];
                    $outroUsuario = array_filter($usuarios, function($u) use ($outroUsuarioId) {
                        return $u['id'] == $outroUsuarioId;
                    });
                    $outroUsuario = reset($outroUsuario);
                ?>
                <div class="contact" data-userid="<?= $outroUsuarioId ?>">
                    <img src="../<?= $outroUsuario['foto_perfil'] ?? 'img/default-user.png' ?>" alt="<?= htmlspecialchars($outroUsuario['nome']) ?>">
                    <div class="contact-info">
                        <h4><?= htmlspecialchars($outroUsuario['nome']) ?></h4>
                        <p class="last-message"><?= htmlspecialchars(substr($conversa['mensagem'], 0, 30) . (strlen($conversa['mensagem']) > 30 ? '...' : '')) ?></p>
                    </div>
                    <div class="message-info">
                        <span class="time"><?= date('H:i', strtotime($conversa['data_envio'])) ?></span>
                        <?php if ($conversa['nao_lidas'] > 0): ?>
                        <span class="unread-count"><?= $conversa['nao_lidas'] ?></span>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        
        <!-- Área de conversa -->
        <div class="conversation-area">
            <div class="conversation-header">
                <div id="back-to-contacts"><i class="fas fa-arrow-left"></i></div>
                <div class="user-info">
                    <img id="current-chat-avatar" src="../img/default-user.png" alt="Usuário">
                    <h3 id="current-chat-user">Selecione uma conversa</h3>
                </div>
                <div class="call-options">
                    <button id="voice-call"><i class="fas fa-phone"></i></button>
                    <button id="video-call"><i class="fas fa-video"></i></button>
                </div>
            </div>
            
            <div class="messages" id="messages-container">
                <div class="no-chat-selected">
                    <i class="fas fa-comment-dots"></i>
                    <p>Selecione uma conversa para começar a enviar mensagens</p>
                </div>
            </div>
            
            <div class="message-input">
                <div class="attachment-options">
                    <button id="attach-file"><i class="fas fa-paperclip"></i></button>
                    <button id="attach-image"><i class="fas fa-image"></i></button>
                </div>
                <input type="text" id="message-input" placeholder="Digite sua mensagem..." disabled>
                <button id="send-message" disabled><i class="fas fa-paper-plane"></i></button>
                
                <input type="file" id="file-input" style="display: none;">
                <input type="file" id="image-input" accept="image/*" style="display: none;">
            </div>
        </div>
        
        <!-- Modal para nova conversa -->
        <div class="modal" id="new-chat-modal">
            <div class="modal-content">
                <span class="close-modal">&times;</span>
                <h3>Nova Conversa</h3>
                <div class="user-list" id="user-list">
                    <?php foreach ($usuarios as $usuario): ?>
                    <div class="user-item" data-userid="<?= $usuario['id'] ?>">
                        <img src="../<?= $usuario['foto_perfil'] ?? 'img/default-user.png' ?>" alt="<?= htmlspecialchars($usuario['nome']) ?>">
                        <div class="user-info">
                            <h4><?= htmlspecialchars($usuario['nome']) ?></h4>
                            <p><?= ucfirst($usuario['nivel_acesso']) ?></p>
                        </div>
                        <?php if ($usuario['nao_lidas'] > 0): ?>
                        <span class="unread-count"><?= $usuario['nao_lidas'] ?></span>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Variáveis globais para o JavaScript
        const currentUserId = <?= $currentUserId ?>;
        const currentUserName = "<?= addslashes($currentUserName) ?>";
        const baseUrl = "../";
    </script>
    
    <script src="https://cdn.socket.io/4.5.0/socket.io.min.js"></script>
    <script src="../js/chat.js"></script>
</body>
</html>