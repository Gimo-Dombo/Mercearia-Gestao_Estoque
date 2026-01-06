<?php
require_once '../db.php';
require_once '../includes/cabecalho.php';
require_once '../includes/autenticacao.php';

// Verificar autenticação
if (!verificarAutenticacao()) {
    header('Location: ../login.php');
    exit;
}

$usuario_id = $_SESSION['usuario_id'];
$usuario_nome = $_SESSION['usuario_nome'];
?>

<link rel="stylesheet" href="../css/index.css">
<link rel="stylesheet" href="../css/cabecalho.css">
<link rel="stylesheet" href="../css/index00.css">
<link rel="stylesheet" href="../css/chat00.css">


<link rel="stylesheet" href="css/chat.css">
<div class="chat-container">
    <div class="chat-sidebar">
        <div class="chat-header">
            <h2>Conversas</h2>
            <div class="chat-actions">
                <button id="nova-conversa" class="btn btn-primary" title="Nova conversa">
                    <i class="fas fa-plus"></i>
                </button>
                <button id="atualizar-contatos" class="btn btn-secondary" title="Atualizar lista">
                    <i class="fas fa-sync-alt"></i>
                </button>
            </div>
        </div>
        
        <div class="chat-search">
            <input type="text" id="buscar-contato" placeholder="Buscar contato...">
        </div>
        
        <div class="chat-contatos" id="chat-contatos">
            <?php
            // Consulta melhorada para contatos
            $query = "
                SELECT 
                    u.id, u.nome, u.foto_perfil, u.ultimo_login,
                    (SELECT COUNT(*) FROM mensagens 
                     WHERE destinatario_id = ? AND remetente_id = u.id AND lida = 0) as nao_lidas,
                    (SELECT m.mensagem FROM mensagens m 
                     WHERE (m.remetente_id = u.id AND m.destinatario_id = ?) 
                     OR (m.remetente_id = ? AND m.destinatario_id = u.id)
                     ORDER BY m.data_envio DESC LIMIT 1) as ultima_msg,
                    (SELECT m.data_envio FROM mensagens m 
                     WHERE (m.remetente_id = u.id AND m.destinatario_id = ?) 
                     OR (m.remetente_id = ? AND m.destinatario_id = u.id)
                     ORDER BY m.data_envio DESC LIMIT 1) as ultima_msg_data
                FROM usuarios u
                JOIN mensagens m ON (u.id = m.remetente_id OR u.id = m.destinatario_id)
                WHERE (m.remetente_id = ? OR m.destinatario_id = ?) AND u.id != ?
                GROUP BY u.id
                ORDER BY ultima_msg_data DESC
                LIMIT 15
            ";
            
            $stmt = $mysqli->prepare($query);
            $stmt->bind_param("iiiiiiii", 
                $usuario_id, $usuario_id, $usuario_id, $usuario_id, $usuario_id, 
                $usuario_id, $usuario_id, $usuario_id
            );
            $stmt->execute();
            $result = $stmt->get_result();
            
            while ($contato = $result->fetch_assoc()):
                $online = (time() - strtotime($contato['ultimo_login'])) < 300; // 5 minutos
            ?>
                <div class="contato" data-user-id="<?= $contato['id'] ?>" 
                     data-nome="<?= htmlspecialchars($contato['nome']) ?>">
                    <div class="contato-avatar <?= $online ? 'online' : '' ?>">
                        <img src="<?= $contato['foto_perfil'] ? htmlspecialchars($contato['foto_perfil']) : 'assets/avatar-placeholder.png' ?>" 
                             alt="<?= htmlspecialchars($contato['nome']) ?>">
                    </div>
                    <div class="contato-info">
                        <h4><?= htmlspecialchars($contato['nome']) ?></h4>
                        <p class="ultima-msg"><?= 
                            strlen($contato['ultima_msg']) > 30 ? 
                            substr($contato['ultima_msg'], 0, 30) . '...' : 
                            $contato['ultima_msg'] 
                        ?></p>
                    </div>
                    <?php if ($contato['nao_lidas'] > 0): ?>
                        <span class="badge"><?= $contato['nao_lidas'] ?></span>
                    <?php endif; ?>
                    <div class="contato-hora"><?= 
                        date('H:i', strtotime($contato['ultima_msg_data'])) 
                    ?></div>
                </div>
            <?php endwhile; ?>
        </div>
    </div>
    
    <div class="chat-main">
        <div class="chat-header-info" id="chat-header-info">
            <div class="selecione-contato">
                <i class="fas fa-comments"></i>
                <p>Selecione um contato para começar a conversar</p>
            </div>
        </div>
        
        <div class="chat-messages" id="chat-messages">
            <!-- Mensagens serão carregadas aqui via AJAX -->
        </div>
        
        <div class="chat-input">
            <div class="input-options">
                <button id="btn-imagem" title="Enviar imagem"><i class="fas fa-image"></i></button>
                <button id="btn-arquivo" title="Enviar arquivo"><i class="fas fa-paperclip"></i></button>
                <button id="btn-video" title="Chamada de vídeo"><i class="fas fa-video"></i></button>
                <button id="btn-audio" title="Gravar áudio"><i class="fas fa-microphone"></i></button>
                <button id="btn-emoji" title="Inserir emoji"><i class="far fa-smile"></i></button>
                <input type="file" id="file-input" style="display: none;" accept="image/*,.pdf,.doc,.docx,.txt">
                <input type="file" id="image-input" style="display: none;" accept="image/*" multiple>
                <input type="file" id="audio-input" style="display: none;" accept="audio/*">
            </div>
            <div class="message-box">
                <textarea id="mensagem-texto" placeholder="Digite sua mensagem..." rows="1"></textarea>
                <button id="btn-enviar" class="btn btn-primary" title="Enviar mensagem">
                    <i class="fas fa-paper-plane"></i>
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal para nova conversa -->
<div id="modal-contatos" class="modal">
    <div class="modal-content">
        <span class="close-modal">&times;</span>
        <h2>Selecione um contato</h2>
        <input type="text" id="busca-contato-modal" placeholder="Buscar contato...">
        <div class="modal-contatos-list" id="modal-contatos-list">
            <?php
            $query = "SELECT id, nome, foto_perfil, ultimo_login FROM usuarios WHERE id != ? ORDER BY nome";
            $stmt = $mysqli->prepare($query);
            $stmt->bind_param("i", $usuario_id);
            $stmt->execute();
            $result = $stmt->get_result();
            
            while ($contato = $result->fetch_assoc()):
                $online = (time() - strtotime($contato['ultimo_login'])) < 300;
            ?>
                <div class="modal-contato" data-user-id="<?= $contato['id'] ?>" 
                     data-nome="<?= htmlspecialchars($contato['nome']) ?>">
                    <div class="modal-contato-avatar <?= $online ? 'online' : '' ?>">
                        <img src="<?= $contato['foto_perfil'] ? htmlspecialchars($contato['foto_perfil']) : 'assets/avatar-placeholder.png' ?>" 
                             alt="<?= htmlspecialchars($contato['nome']) ?>">
                    </div>
                    <div class="modal-contato-info">
                        <h4><?= htmlspecialchars($contato['nome']) ?></h4>
                        <p class="contato-status"><?= $online ? 'Online' : 'Offline' ?></p>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
    </div>
</div>

<!-- Modal para visualização de imagem -->
<div id="modal-imagem" class="modal">
    <div class="modal-content">
        <span class="close-modal">&times;</span>
        <img id="imagem-ampliada" src="" alt="Imagem ampliada">
        <div class="image-actions">
            <button id="download-image" class="btn btn-secondary">
                <i class="fas fa-download"></i> Baixar
            </button>
        </div>
    </div>
</div>

<!-- Modal de confirmação -->
<div id="modal-confirmacao" class="modal">
    <div class="modal-content small">
        <h3 id="confirmacao-titulo"></h3>
        <p id="confirmacao-mensagem"></p>
        <div class="modal-botoes">
            <button id="confirmacao-cancelar" class="btn btn-secondary">Cancelar</button>
            <button id="confirmacao-ok" class="btn btn-primary">Confirmar</button>
        </div>
    </div>
</div>

<script src="../js/chat001.js"></script>
<script src="../js/chat00.js"></script>
<?php require_once '../includes/rodape.php'; ?>