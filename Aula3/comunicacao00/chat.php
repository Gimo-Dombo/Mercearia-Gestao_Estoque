<?php

require_once '../db.php';
require_once '../includes/cabecalho.php';

if (!isset($_SESSION['usuario_id'])) {
    header('Location: ../login.php');
    exit;
}

$usuario_id = $_SESSION['usuario_id'];
$usuario_nome = $_SESSION['usuario_nome'];
?>

<link rel="stylesheet" href="../css/cabecalho.css">
<link rel="stylesheet" href="../css/index00.css">
<link rel="stylesheet" href="../css/index.css">
<div class="chat-container">
    <div class="chat-sidebar">
        <div class="chat-header">
            <h2>Conversas</h2>
            <button id="nova-conversa" class="btn btn-primary">Nova Conversa</button>
        </div>
        <div class="chat-contatos">
            <?php
            // Buscar contatos recentes - MySQLi
            $query = "
                SELECT DISTINCT u.id, u.nome, u.foto_perfil, 
                       (SELECT MAX(data_envio) FROM mensagens 
                        WHERE (remetente_id = u.id AND destinatario_id = ?) 
                        OR (remetente_id = ? AND destinatario_id = u.id)) as ultima_msg
                FROM usuarios u
                JOIN mensagens m ON u.id = m.remetente_id OR u.id = m.destinatario_id
                WHERE (m.remetente_id = ? OR m.destinatario_id = ?) AND u.id != ?
                ORDER BY ultima_msg DESC
                LIMIT 10
            ";
            
            $stmt = $mysqli->prepare($query);
            $stmt->bind_param("iiiii", $usuario_id, $usuario_id, $usuario_id, $usuario_id, $usuario_id);
            $stmt->execute();
            $result = $stmt->get_result();
            
            while ($contato = $result->fetch_assoc()) {
                echo '<div class="contato" data-user-id="' . $contato['id'] . '">';
                echo '<div class="contato-avatar">';
                echo '<img src="' . ($contato['foto_perfil'] ? htmlspecialchars($contato['foto_perfil']) : 'assets/avatar-placeholder.png') . '" alt="' . htmlspecialchars($contato['nome']) . '">';
                echo '</div>';
                echo '<div class="contato-info">';
                echo '<h4>' . htmlspecialchars($contato['nome']) . '</h4>';
                echo '<p class="contato-status">Online</p>';
                echo '</div>';
                echo '</div>';
            }
            ?>
        </div>
    </div>
    
    <div class="chat-main">
        <div class="chat-messages" id="chat-messages">
            <!-- Mensagens serão carregadas aqui via AJAX -->
        </div>
        
        <div class="chat-input">
            <div class="input-options">
                <button id="btn-imagem" title="Enviar imagem"><i class="fas fa-image"></i></button>
                <button id="btn-arquivo" title="Enviar arquivo"><i class="fas fa-paperclip"></i></button>
                <button id="btn-video" title="Chamada de vídeo"><i class="fas fa-video"></i></button>
                <button id="btn-audio" title="Gravar áudio"><i class="fas fa-microphone"></i></button>
                <input type="file" id="file-input" style="display: none;" accept="image/*,.pdf,.doc,.docx">
                <input type="file" id="image-input" style="display: none;" accept="image/*">
            </div>
            <textarea id="mensagem-texto" placeholder="Digite sua mensagem..."></textarea>
            <button id="btn-enviar" class="btn btn-primary">Enviar</button>
        </div>
    </div>
</div>

<!-- Modal para nova conversa -->
<div id="modal-contatos" class="modal">
    <div class="modal-content">
        <span class="close-modal">&times;</span>
        <h2>Selecione um contato</h2>
        <input type="text" id="busca-contato" placeholder="Buscar contato...">
        <div class="modal-contatos-list">
            <?php
            // Buscar todos os usuários exceto o atual - MySQLi
            $query = "SELECT id, nome, foto_perfil FROM usuarios WHERE id != ? ORDER BY nome";
            $stmt = $mysqli->prepare($query);
            $stmt->bind_param("i", $usuario_id);
            $stmt->execute();
            $result = $stmt->get_result();
            
            while ($contato = $result->fetch_assoc()) {
                echo '<div class="modal-contato" data-user-id="' . $contato['id'] . '">';
                echo '<div class="modal-contato-avatar">';
                echo '<img src="' . ($contato['foto_perfil'] ? htmlspecialchars($contato['foto_perfil']) : 'assets/avatar-placeholder.png') . '" alt="' . htmlspecialchars($contato['nome']) . '">';
                echo '</div>';
                echo '<div class="modal-contato-info">';
                echo '<h4>' . htmlspecialchars($contato['nome']) . '</h4>';
                echo '</div>';
                echo '</div>';
            }
            ?>
        </div>
    </div>
</div>

<!-- Modal para visualização de imagem -->
<div id="modal-imagem" class="modal">
    <div class="modal-content">
        <span class="close-modal">&times;</span>
        <img id="imagem-ampliada" src="" alt="Imagem ampliada">
    </div>
</div>

<script src="../js/chat00.js"></script>
<?php require_once '../includes/rodape.php'; ?>