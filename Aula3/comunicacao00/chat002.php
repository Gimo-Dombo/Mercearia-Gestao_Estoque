<?php
require_once '../db.php';
require_once '../includes/cabecalho.php';
require_once '../includes/autenticacao.php';

// Verificar autenticação e permissões
if (!verificarAutenticacao()) {
    header('Location: ../login.php');
    exit;
}

// Obter configurações do usuário
$usuario_id = $_SESSION['usuario_id'];
$stmt = $mysqli->prepare("SELECT * FROM usuarios WHERE id = ?");
$stmt->bind_param("i", $usuario_id);
$stmt->execute();
$usuario = $stmt->get_result()->fetch_assoc();
?>

<link rel="stylesheet" href="../css/index.css">
<link rel="stylesheet" href="../css/index00.css">
<link rel="stylesheet" href="../css/cabecalho.css">
<link rel="stylesheet" href="../css/chat002.css">
<!DOCTYPE html>
<html lang="pt-BR" data-theme="<?= $usuario['tema'] ?? 'light' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chat Avançado | Sistema de Gestão</title>
    <link rel="stylesheet" href="css/chat.css">
    <link rel="stylesheet" href="../css/chat002.css">
    <link rel="stylesheet" href="css/emoji-picker.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="chat-container">
        <!-- Sidebar melhorada -->
        <div class="chat-sidebar">
            <div class="sidebar-header">
                <div class="user-profile">
                    <img src="<?= htmlspecialchars($usuario['foto_perfil'] ?? 'assets/avatar-placeholder.png') ?>" 
                         alt="<?= htmlspecialchars($usuario['nome']) ?>">
                    <h3><?= htmlspecialchars($usuario['nome']) ?></h3>
                </div>
                <button id="toggle-theme" class="btn-icon">
                    <i class="fas fa-moon"></i>
                </button>
            </div>

            <div class="sidebar-tabs">
    <button class="tab-btn active" data-tab="conversas"><i class="fas fa-comments"></i> Conversas</button>
    <button class="tab-btn" data-tab="contatos"><i class="fas fa-users"></i> Contatos</button>
    <button class="tab-btn" data-tab="arquivadas"><i class="fas fa-archive"></i> Arquivadas</button>
    <button class="btn-icon" id="btn-new-chat" title="Nova conversa">
        <i class="fas fa-plus"></i>
    </button>
</div>

            <div class="sidebar-search">
                <input type="text" placeholder="Pesquisar..." id="sidebar-search">
                <i class="fas fa-search"></i>
            </div>

            <div class="tab-content active" id="conversas-tab">
                <!-- Lista de conversas será preenchida via JavaScript -->
            </div>

            <div class="tab-content" id="contatos-tab">
                <!-- Lista de contatos será preenchida via JavaScript -->
            </div>

            <div class="tab-content" id="arquivadas-tab">
                <!-- Conversas arquivadas serão preenchidas via JavaScript -->
            </div>
        </div>

        <!-- Área principal do chat -->
        <div class="chat-main">
            <div class="chat-header" id="chat-header">
                <div class="header-placeholder">
                    <i class="fas fa-comments"></i>
                    <p>Selecione uma conversa para começar</p>
                </div>
            </div>

            <div class="chat-messages" id="chat-messages">
                <!-- Mensagens serão carregadas aqui via JavaScript -->
            </div>

            <div class="chat-input-container">
                <div class="message-options">
                    <button class="btn-option" id="btn-upload-file" title="Enviar arquivo">
                        <i class="fas fa-paperclip"></i>
                    </button>
                    <button class="btn-option" id="btn-upload-image" title="Enviar imagem">
                        <i class="fas fa-image"></i>
                    </button>
                    <button class="btn-option" id="btn-record-audio" title="Gravar áudio">
                        <i class="fas fa-microphone"></i>
                    </button>
                    <button class="btn-option" id="btn-emoji-picker" title="Emojis">
                        <i class="far fa-smile"></i>
                    </button>
                    <button class="btn-option" id="btn-more-options" title="Mais opções">
                        <i class="fas fa-ellipsis-h"></i>
                    </button>
                </div>

                <div class="input-wrapper">
                    <div class="reply-preview" id="reply-preview">
                        <!-- Pré-visualização de resposta será inserida aqui -->
                    </div>
                    <div class="message-input">
                        <textarea id="message-input" placeholder="Digite sua mensagem..." rows="1"></textarea>
                        <button id="btn-send-message" class="btn-send" disabled>
                            <i class="fas fa-paper-plane"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Painel de informações da conversa -->
        <div class="chat-info-panel" id="chat-info-panel">
            <div class="info-panel-header">
                <h3>Detalhes da Conversa</h3>
                <button class="btn-close-panel" id="btn-close-panel">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="info-panel-content">
                <!-- Conteúdo será preenchido dinamicamente -->
            </div>
        </div>
    </div>

    <!-- Modais -->
    <div id="modal-new-chat" class="modal">
        <div class="modal-content">
            <span class="close-modal">&times;</span>
            <h2>Nova Conversa</h2>
            <div class="modal-tabs">
                <button class="modal-tab active" data-tab="users">Usuários</button>
                <button class="modal-tab" data-tab="groups">Grupos</button>
            </div>
            <input type="text" id="modal-search" placeholder="Pesquisar...">
            <div class="modal-tab-content active" id="modal-users-tab">
                <!-- Lista de usuários será preenchida via JavaScript -->
            </div>
            <div class="modal-tab-content" id="modal-groups-tab">
                <!-- Lista de grupos será preenchida via JavaScript -->
            </div>
        </div>
    </div>

    <div id="modal-media-viewer" class="modal">
        <div class="modal-content large">
            <span class="close-modal">&times;</span>
            <div class="media-container" id="media-container">
                <!-- Conteúdo de mídia será inserido aqui -->
            </div>
            <div class="media-actions">
                <button id="btn-download-media" class="btn-action">
                    <i class="fas fa-download"></i> Baixar
                </button>
                <button id="btn-share-media" class="btn-action">
                    <i class="fas fa-share"></i> Compartilhar
                </button>
            </div>
        </div>
    </div>

    <!-- Componente de gravação de áudio -->
    <div class="audio-recorder" id="audio-recorder">
        <div class="recorder-header">
            <h3>Gravando Áudio</h3>
            <div class="recording-time" id="recording-time">00:00</div>
        </div>
        <div class="recorder-visualizer" id="recorder-visualizer">
            <!-- Ondas de áudio serão renderizadas aqui -->
        </div>
        <div class="recorder-actions">
            <button id="btn-cancel-recording" class="btn-recorder danger">
                <i class="fas fa-times"></i> Cancelar
            </button>
            <button id="btn-stop-recording" class="btn-recorder success">
                <i class="fas fa-stop"></i> Parar
            </button>
        </div>
    </div>

    <!-- Notificações -->
    <div class="notification-center" id="notification-center"></div>

    <!-- Scripts -->
    <script src="../js/libs/emoji-picker.js"></script>
    <script src="../js/libs/emoji-picker1.js"></script>
    <script src="../js/libs/recordrtc.min.js"></script>
    <script src="../js/libs/webrtc-adapter.js"></script>
    <script src="../js/chat002.js"></script>
    <script src="..js/chat002a.js"></script>
    <script src="../js/webrtc.js"></script>
      <script src="../js/webrtc1.js"></script>
</body>
</html>