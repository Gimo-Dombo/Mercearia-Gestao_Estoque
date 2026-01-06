// Configurações globais
const config = {
    apiBaseUrl: 'api/',
    websocketUrl: `ws://${window.location.host}/ws-chat`,
    maxFileSize: 25 * 1024 * 1024, // 25MB
    messageHistoryLimit: 50,
    notificationTimeout: 5000,
    audioBitrate: 128,
    videoQuality: 'hd' // 'hd' ou 'sd'
};

// Estado da aplicação
const state = {
    currentUser: {
        id: <?= $usuario_id ?>,
        name: '<?= addslashes($usuario['nome']) ?>',
        avatar: '<?= addslashes($usuario['foto_perfil'] ?? 'assets/avatar-placeholder.png') ?>'
    },
    activeConversation: null,
    activeTab: 'conversas',
    conversations: [],
    contacts: [],
    archivedConversations: [],
    selectedMessages: [],
    replyToMessage: null,
    socket: null,
    peerConnection: null,
    mediaStream: null,
    audioRecorder: null,
    recordingStartTime: null,
    recordingTimer: null,
    emojiPicker: null,
    notificationPermission: Notification.permission,
    currentTheme: localStorage.getItem('theme') || 'light',
    typingTimeout: null,
    isTyping: false
};

// Elementos da DOM
const elements = {
    chatContainer: document.querySelector('.chat-container'),
    sidebar: document.querySelector('.chat-sidebar'),
    chatMain: document.querySelector('.chat-main'),
    chatHeader: document.getElementById('chat-header'),
    chatMessages: document.getElementById('chat-messages'),
    messageInput: document.getElementById('message-input'),
    btnSendMessage: document.getElementById('btn-send-message'),
    btnEmojiPicker: document.getElementById('btn-emoji-picker'),
    btnUploadFile: document.getElementById('btn-upload-file'),
    btnUploadImage: document.getElementById('btn-upload-image'),
    btnRecordAudio: document.getElementById('btn-record-audio'),
    btnMoreOptions: document.getElementById('btn-more-options'),
    replyPreview: document.getElementById('reply-preview'),
    infoPanel: document.getElementById('chat-info-panel'),
    btnClosePanel: document.getElementById('btn-close-panel'),
    audioRecorder: document.getElementById('audio-recorder'),
    recordingTime: document.getElementById('recording-time'),
    btnStopRecording: document.getElementById('btn-stop-recording'),
    btnCancelRecording: document.getElementById('btn-cancel-recording'),
    recorderVisualizer: document.getElementById('recorder-visualizer'),
    notificationCenter: document.getElementById('notification-center'),
    toggleThemeBtn: document.getElementById('toggle-theme'),
    sidebarSearch: document.getElementById('sidebar-search'),
    modalNewChat: document.getElementById('modal-new-chat'),
    modalSearch: document.getElementById('modal-search'),
    modalUsersTab: document.getElementById('modal-users-tab'),
    modalMediaViewer: document.getElementById('modal-media-viewer'),
    mediaContainer: document.getElementById('media-container'),
    btnDownloadMedia: document.getElementById('btn-download-media')
};

// Inicialização da aplicação
document.addEventListener('DOMContentLoaded', () => {
    initTheme();
    initSocketConnection();
    initEventListeners();
    initEmojiPicker();
    loadInitialData();
    checkNotificationPermission();
    registerServiceWorker();
});

// Funções de inicialização
function initTheme() {
    document.documentElement.setAttribute('data-theme', state.currentTheme);
    localStorage.setItem('theme', state.currentTheme);
    
    const icon = elements.toggleThemeBtn.querySelector('i');
    icon.className = state.currentTheme === 'dark' ? 'fas fa-sun' : 'fas fa-moon';
}

function initSocketConnection() {
    state.socket = new WebSocket(config.websocketUrl);
    
    state.socket.onopen = () => {
        console.log('WebSocket conectado');
        authenticateSocket();
    };
    
    state.socket.onmessage = (event) => {
        const data = JSON.parse(event.data);
        handleSocketMessage(data);
    };
    
    state.socket.onclose = () => {
        console.log('WebSocket desconectado');
        setTimeout(initSocketConnection, 5000);
    };
    
    state.socket.onerror = (error) => {
        console.error('Erro no WebSocket:', error);
    };
}

function authenticateSocket() {
    if (state.socket.readyState === WebSocket.OPEN) {
        state.socket.send(JSON.stringify({
            type: 'auth',
            userId: state.currentUser.id,
            token: '<?= addslashes($_SESSION['token'] ?? '') ?>'
        }));
    }
}

function initEventListeners() {
    // Eventos de entrada de mensagem
    elements.messageInput.addEventListener('input', handleMessageInput);
    elements.messageInput.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            sendMessage();
        }
    });
    
    elements.btnSendMessage.addEventListener('click', sendMessage);
    
    // Eventos de upload de arquivos
    elements.btnUploadFile.addEventListener('click', () => {
        const input = document.createElement('input');
        input.type = 'file';
        input.multiple = true;
        input.accept = '*';
        input.onchange = (e) => handleFileUpload(e.target.files, 'file');
        input.click();
    });
    
    elements.btnUploadImage.addEventListener('click', () => {
        const input = document.createElement('input');
        input.type = 'file';
        input.multiple = true;
        input.accept = 'image/*';
        input.onchange = (e) => handleFileUpload(e.target.files, 'image');
        input.click();
    });
    
    // Eventos de gravação de áudio
    elements.btnRecordAudio.addEventListener('click', startAudioRecording);
    elements.btnStopRecording.addEventListener('click', stopAudioRecording);
    elements.btnCancelRecording.addEventListener('click', cancelAudioRecording);
    
    // Eventos de interface
    elements.toggleThemeBtn.addEventListener('click', toggleTheme);
    elements.btnClosePanel.addEventListener('click', () => {
        elements.infoPanel.classList.remove('active');
    });
    
    // Eventos de abas
    document.querySelectorAll('.tab-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            const tab = btn.dataset.tab;
            switchTab(tab);
        });
    });
    
    // Eventos de modal
    document.querySelectorAll('.modal-tab').forEach(tab => {
        tab.addEventListener('click', () => {
            const tabName = tab.dataset.tab;
            switchModalTab(tabName);
        });
    });
    
    // Fechar modais ao clicar fora
    window.addEventListener('click', (e) => {
        if (e.target.classList.contains('modal')) {
            e.target.style.display = 'none';
        }
    });
}

function initEmojiPicker() {
    state.emojiPicker = new EmojiPicker({
        trigger: elements.btnEmojiPicker,
        rootElement: elements.chatContainer,
        onSelect: (emoji) => {
            insertAtCursor(elements.messageInput, emoji);
        }
    });
}

// Funções principais
function loadInitialData() {
    Promise.all([
        fetchConversations(),
        fetchContacts(),
        fetchArchivedConversations()
    ]).then(() => {
        renderConversationList();
        renderContactList();
        renderArchivedConversations();
        
        // Selecionar primeira conversa se existir
        if (state.conversations.length > 0) {
            selectConversation(state.conversations[0].id);
        }
    });
}

async function fetchConversations() {
    try {
        const response = await fetch(`${config.apiBaseUrl}conversations.php`);
        const data = await response.json();
        state.conversations = data;
    } catch (error) {
        console.error('Erro ao carregar conversas:', error);
        showNotification('Erro ao carregar conversas', 'error');
    }
}

async function fetchContacts() {
    try {
        const response = await fetch(`${config.apiBaseUrl}contacts.php`);
        const data = await response.json();
        state.contacts = data;
    } catch (error) {
        console.error('Erro ao carregar contatos:', error);
        showNotification('Erro ao carregar contatos', 'error');
    }
}

async function fetchArchivedConversations() {
    try {
        const response = await fetch(`${config.apiBaseUrl}conversations.php?archived=1`);
        const data = await response.json();
        state.archivedConversations = data;
    } catch (error) {
        console.error('Erro ao carregar conversas arquivadas:', error);
        showNotification('Erro ao carregar conversas arquivadas', 'error');
    }
}

function renderConversationList() {
    const container = document.getElementById('conversas-tab');
    container.innerHTML = '';
    
    if (state.conversations.length === 0) {
        container.innerHTML = '<p class="no-results">Nenhuma conversa encontrada</p>';
        return;
    }
    
    state.conversations.forEach(conversation => {
        const lastMessage = conversation.last_message || {};
        const unreadCount = conversation.unread_count || 0;
        const isOnline = conversation.is_online || false;
        
        const conversationElement = document.createElement('div');
        conversationElement.className = `conversation ${conversation.id === state.activeConversation?.id ? 'active' : ''}`;
        conversationElement.dataset.conversationId = conversation.id;
        
        conversationElement.innerHTML = `
            <div class="conversation-avatar ${isOnline ? 'online' : ''}">
                <img src="${conversation.avatar || 'assets/avatar-placeholder.png'}" 
                     alt="${conversation.name}">
                ${unreadCount > 0 ? `<span class="badge">${unreadCount}</span>` : ''}
            </div>
            <div class="conversation-info">
                <h4>${conversation.name}</h4>
                <p class="last-message">${lastMessage.text ? truncate(lastMessage.text, 30) : ''}</p>
            </div>
            <div class="conversation-meta">
                <span class="time">${lastMessage.time ? formatTime(lastMessage.time) : ''}</span>
                ${lastMessage.status === 'sent' ? '<i class="fas fa-check"></i>' : ''}
                ${lastMessage.status === 'delivered' ? '<i class="fas fa-check-double"></i>' : ''}
                ${lastMessage.status === 'read' ? '<i class="fas fa-check-double" style="color: #4CAF50;"></i>' : ''}
            </div>
        `;
        
        conversationElement.addEventListener('click', () => {
            selectConversation(conversation.id);
        });
        
        container.appendChild(conversationElement);
    });
}

function selectConversation(conversationId) {
    const conversation = state.conversations.find(c => c.id === conversationId) || 
                       state.archivedConversations.find(c => c.id === conversationId);
    
    if (!conversation) return;
    
    state.activeConversation = conversation;
    updateChatHeader(conversation);
    loadMessages(conversationId);
    
    // Marcar como lida
    if (conversation.unread_count > 0) {
        markAsRead(conversationId);
    }
    
    // Atualizar lista de conversas
    renderConversationList();
    renderArchivedConversations();
}

function updateChatHeader(conversation) {
    elements.chatHeader.innerHTML = `
        <div class="header-content">
            <div class="header-user">
                <div class="user-avatar ${conversation.is_online ? 'online' : ''}">
                    <img src="${conversation.avatar || 'assets/avatar-placeholder.png'}" 
                         alt="${conversation.name}">
                </div>
                <div class="user-info">
                    <h3>${conversation.name}</h3>
                    <p class="user-status">${conversation.is_online ? 'Online' : 'Offline'}</p>
                </div>
            </div>
            <div class="header-actions">
                <button class="btn-action" id="btn-call-voice" title="Chamada de voz">
                    <i class="fas fa-phone"></i>
                </button>
                <button class="btn-action" id="btn-call-video" title="Chamada de vídeo">
                    <i class="fas fa-video"></i>
                </button>
                <button class="btn-action" id="btn-conversation-info" title="Informações">
                    <i class="fas fa-info-circle"></i>
                </button>
            </div>
        </div>
    `;
    
    // Adicionar eventos aos botões
    document.getElementById('btn-call-voice')?.addEventListener('click', () => {
        startVoiceCall(conversation.id);
    });
    
    document.getElementById('btn-call-video')?.addEventListener('click', () => {
        startVideoCall(conversation.id);
    });
    
    document.getElementById('btn-conversation-info')?.addEventListener('click', () => {
        showConversationInfo(conversation.id);
    });
}

async function loadMessages(conversationId, olderThan = null) {
    try {
        let url = `${config.apiBaseUrl}messages.php?conversation_id=${conversationId}`;
        if (olderThan) {
            url += `&older_than=${olderThan}`;
        }
        
        const response = await fetch(url);
        const messages = await response.json();
        
        if (olderThan) {
            // Carregamento de mensagens mais antigas
            prependMessages(messages);
        } else {
            // Carregamento inicial
            renderMessages(messages);
        }
        
        // Habilitar scroll infinito se houver mais mensagens
        if (messages.length >= config.messageHistoryLimit) {
            enableInfiniteScroll();
        }
    } catch (error) {
        console.error('Erro ao carregar mensagens:', error);
        showNotification('Erro ao carregar mensagens', 'error');
    }
}

function renderMessages(messages) {
    elements.chatMessages.innerHTML = '';
    
    if (messages.length === 0) {
        elements.chatMessages.innerHTML = `
            <div class="no-messages">
                <i class="fas fa-comment-slash"></i>
                <p>Nenhuma mensagem ainda</p>
                <small>Envie uma mensagem para iniciar a conversa</small>
            </div>
        `;
        return;
    }
    
    messages.forEach(message => {
        appendMessage(message);
    });
    
    scrollToBottom();
}

function appendMessage(message) {
    const messageElement = createMessageElement(message);
    elements.chatMessages.appendChild(messageElement);
    
    // Rolagem automática apenas para novas mensagens
    if (message.is_new) {
        scrollToBottom();
    }
}

function prependMessages(messages) {
    const fragment = document.createDocumentFragment();
    const firstMessageId = parseInt(elements.chatMessages.firstChild?.dataset.messageId);
    
    messages.reverse().forEach(message => {
        if (!firstMessageId || message.id < firstMessageId) {
            const messageElement = createMessageElement(message);
            fragment.appendChild(messageElement);
        }
    });
    
    if (fragment.children.length > 0) {
        elements.chatMessages.insertBefore(fragment, elements.chatMessages.firstChild);
        
        // Manter a posição de scroll
        const firstNewMessage = elements.chatMessages.firstChild;
        const scrollOffset = firstNewMessage.offsetHeight * messages.length;
        
        setTimeout(() => {
            elements.chatMessages.scrollTop = scrollOffset;
        }, 0);
    }
}

function createMessageElement(message) {
    const isCurrentUser = message.sender_id === state.currentUser.id;
    const messageDate = new Date(message.created_at);
    const formattedTime = formatTime(messageDate);
    
    const messageElement = document.createElement('div');
    messageElement.className = `message ${isCurrentUser ? 'sent' : 'received'} ${message.type}`;
    messageElement.dataset.messageId = message.id;
    
    // Elementos comuns a todos os tipos de mensagem
    let messageContent = `
        <div class="message-header">
            <span class="message-sender">${isCurrentUser ? 'Você' : message.sender_name}</span>
            <span class="message-time">${formattedTime}</span>
        </div>
    `;
    
    // Conteúdo específico por tipo de mensagem
    switch (message.type) {
        case 'text':
            messageContent += `
                <div class="message-content">
                    ${formatMessageText(message.content)}
                </div>
            `;
            break;
            
        case 'image':
            messageContent += `
                <div class="message-content">
                    <img src="uploads/${message.file_path}" alt="Imagem enviada" 
                         onclick="viewMedia('image', 'uploads/${message.file_path}')">
                </div>
            `;
            break;
            
        case 'file':
            const fileExt = message.file_path.split('.').pop().toLowerCase();
            const fileIcon = getFileIcon(fileExt);
            
            messageContent += `
                <div class="message-content">
                    <div class="file-message">
                        <i class="fas fa-${fileIcon}"></i>
                        <div class="file-info">
                            <a href="uploads/${message.file_path}" download="${message.file_name}">
                                ${message.file_name}
                            </a>
                            <span class="file-size">${formatFileSize(message.file_size)}</span>
                        </div>
                    </div>
                </div>
            `;
            break;
            
        case 'audio':
            messageContent += `
                <div class="message-content">
                    <audio controls>
                        <source src="uploads/${message.file_path}" type="audio/mpeg">
                        Seu navegador não suporta o elemento de áudio.
                    </audio>
                </div>
            `;
            break;
            
        case 'video':
            messageContent += `
                <div class="message-content">
                    <video controls>
                        <source src="uploads/${message.file_path}" type="video/mp4">
                        Seu navegador não suporta o elemento de vídeo.
                    </video>
                </div>
            `;
            break;
    }
    
    // Status da mensagem (apenas para mensagens enviadas)
    if (isCurrentUser) {
        messageContent += `
            <div class="message-status">
                ${message.status === 'sent' ? '<i class="fas fa-check"></i>' : ''}
                ${message.status === 'delivered' ? '<i class="fas fa-check-double"></i>' : ''}
                ${message.status === 'read' ? '<i class="fas fa-check-double" style="color: #4CAF50;"></i>' : ''}
            </div>
        `;
    }
    
    // Ações da mensagem
    messageContent += `
        <div class="message-actions">
            <button class="btn-message-action" data-action="reply" title="Responder">
                <i class="fas fa-reply"></i>
            </button>
            <button class="btn-message-action" data-action="react" title="Reagir">
                <i class="far fa-smile"></i>
            </button>
            <button class="btn-message-action" data-action="more" title="Mais opções">
                <i class="fas fa-ellipsis-h"></i>
            </button>
        </div>
    `;
    
    messageElement.innerHTML = messageContent;
    
    // Adicionar eventos
    messageElement.querySelectorAll('.btn-message-action').forEach(btn => {
        btn.addEventListener('click', (e) => {
            e.stopPropagation();
            const action = btn.dataset.action;
            handleMessageAction(action, message);
        });
    });
    
    return messageElement;
}

function handleMessageAction(action, message) {
    switch (action) {
        case 'reply':
            setReplyMessage(message);
            break;
            
        case 'react':
            showReactionPicker(message);
            break;
            
        case 'more':
            showMessageOptions(message);
            break;
    }
}

function setReplyMessage(message) {
    state.replyToMessage = message;
    
    elements.replyPreview.innerHTML = `
        <div class="reply-content">
            <div class="reply-header">
                <span>Respondendo a ${message.sender_id === state.currentUser.id ? 'você' : message.sender_name}</span>
                <button class="btn-close-reply" id="btn-close-reply">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="reply-message">
                ${message.type === 'text' ? 
                    truncate(message.content, 50) : 
                    `[${getMessageTypeLabel(message.type)}]`}
            </div>
        </div>
    `;
    
    elements.replyPreview.style.display = 'block';
    
    document.getElementById('btn-close-reply')?.addEventListener('click', () => {
        state.replyToMessage = null;
        elements.replyPreview.style.display = 'none';
    });
    
    elements.messageInput.focus();
}

function sendMessage() {
    const content = elements.messageInput.value.trim();
    if (!content && !state.replyToMessage) return;
    
    const messageData = {
        conversation_id: state.activeConversation.id,
        sender_id: state.currentUser.id,
        content: content,
        type: 'text',
        reply_to: state.replyToMessage?.id || null
    };
    
    // Enviar via WebSocket
    if (state.socket && state.socket.readyState === WebSocket.OPEN) {
        state.socket.send(JSON.stringify({
            type: 'message',
            ...messageData
        }));
    }
    
    // Enviar via API para persistência
    fetch(`${config.apiBaseUrl}messages.php`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify(messageData)
    })
    .then(response => response.json())
    .then(message => {
        // Adicionar à interface
        appendMessage({
            ...message,
            is_new: true,
            status: 'sent'
        });
        
        // Limpar input
        elements.messageInput.value = '';
        elements.messageInput.style.height = 'auto';
        elements.btnSendMessage.disabled = true;
        
        // Limpar resposta
        if (state.replyToMessage) {
            state.replyToMessage = null;
            elements.replyPreview.style.display = 'none';
        }
    })
    .catch(error => {
        console.error('Erro ao enviar mensagem:', error);
        showNotification('Erro ao enviar mensagem', 'error');
    });
}

// Funções auxiliares
function formatMessageText(text) {
    // URLs para links
    text = text.replace(/(https?:\/\/[^\s]+)/g, '<a href="$1" target="_blank">$1</a>');
    
    // Quebras de linha
    text = text.replace(/\n/g, '<br>');
    
    // Código (```code```)
    text = text.replace(/```([^`]+)```/g, '<pre><code>$1</code></pre>');
    
    // Negrito (**texto**)
    text = text.replace(/\*\*([^*]+)\*\*/g, '<strong>$1</strong>');
    
    // Itálico (*texto*)
    text = text.replace(/\*([^*]+)\*/g, '<em>$1</em>');
    
    return text;
}

function formatTime(date) {
    return date.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
}

function formatFileSize(bytes) {
    if (bytes === 0) return '0 Bytes';
    const k = 1024;
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(1)) + ' ' + sizes[i];
}

function getFileIcon(ext) {
    const icons = {
        pdf: 'file-pdf',
        doc: 'file-word',
        docx: 'file-word',
        xls: 'file-excel',
        xlsx: 'file-excel',
        ppt: 'file-powerpoint',
        pptx: 'file-powerpoint',
        txt: 'file-alt',
        zip: 'file-archive',
        rar: 'file-archive',
        mp3: 'file-audio',
        wav: 'file-audio',
        mp4: 'file-video',
        mov: 'file-video',
        jpg: 'file-image',
        jpeg: 'file-image',
        png: 'file-image',
        gif: 'file-image'
    };
    
    return icons[ext] || 'file';
}

function getMessageTypeLabel(type) {
    const labels = {
        text: 'Mensagem',
        image: 'Imagem',
        file: 'Arquivo',
        audio: 'Áudio',
        video: 'Vídeo'
    };
    
    return labels[type] || 'Mensagem';
}

function truncate(text, length) {
    return text.length > length ? text.substring(0, length) + '...' : text;
}

function scrollToBottom() {
    elements.chatMessages.scrollTop = elements.chatMessages.scrollHeight;
}

function enableInfiniteScroll() {
    elements.chatMessages.addEventListener('scroll', () => {
        if (elements.chatMessages.scrollTop === 0) {
            const oldestMessage = elements.chatMessages.firstChild;
            if (oldestMessage) {
                loadMessages(state.activeConversation.id, oldestMessage.dataset.messageId);
            }
        }
    });
}

// Funções de notificação
function checkNotificationPermission() {
    if (state.notificationPermission !== 'granted' && Notification.permission !== 'denied') {
        Notification.requestPermission().then(permission => {
            state.notificationPermission = permission;
        });
    }
}

function showNotification(title, message, type = 'info') {
    if (state.notificationPermission === 'granted') {
        new Notification(title, {
            body: message,
            icon: 'assets/notification-icon.png'
        });
    } else {
        // Fallback para notificações na interface
        const notification = document.createElement('div');
        notification.className = `notification ${type}`;
        notification.innerHTML = `
            <div class="notification-icon">
                <i class="fas fa-${type === 'error' ? 'exclamation-circle' : 
                                   type === 'success' ? 'check-circle' : 
                                   type === 'warning' ? 'exclamation-triangle' : 'info-circle'}"></i>
            </div>
            <div class="notification-content">
                <h4>${title}</h4>
                <p>${message}</p>
            </div>
            <button class="notification-close">
                <i class="fas fa-times"></i>
            </button>
        `;
        
        elements.notificationCenter.appendChild(notification);
        
        notification.querySelector('.notification-close').addEventListener('click', () => {
            notification.remove();
        });
        
        setTimeout(() => {
            notification.remove();
        }, config.notificationTimeout);
    }
}

// Funções de gravação de áudio
async function startAudioRecording() {
    try {
        const stream = await navigator.mediaDevices.getUserMedia({ audio: true });
        state.mediaStream = stream;
        
        state.audioRecorder = new RecordRTCPromisesHandler(stream, {
            type: 'audio',
            mimeType: 'audio/webm',
            desiredSampRate: 16000,
            numberOfAudioChannels: 1,
            bufferSize: 16384,
            recorderType: RecordRTC.StereoAudioRecorder
        });
        
        state.recordingStartTime = Date.now();
        state.audioRecorder.startRecording();
        
        // Atualizar tempo de gravação
        state.recordingTimer = setInterval(updateRecordingTime, 1000);
        
        // Mostrar visualizador de áudio
        showAudioVisualizer(stream);
        
        // Mostrar interface de gravação
        elements.audioRecorder.style.display = 'block';
    } catch (error) {
        console.error('Erro ao iniciar gravação:', error);
        showNotification('Erro ao iniciar gravação', 'error');
    }
}

function updateRecordingTime() {
    const elapsed = Math.floor((Date.now() - state.recordingStartTime) / 1000);
    const minutes = Math.floor(elapsed / 60).toString().padStart(2, '0');
    const seconds = (elapsed % 60).toString().padStart(2, '0');
    elements.recordingTime.textContent = `${minutes}:${seconds}`;
}

function showAudioVisualizer(stream) {
    const audioContext = new (window.AudioContext || window.webkitAudioContext)();
    const analyser = audioContext.createAnalyser();
    const microphone = audioContext.createMediaStreamSource(stream);
    const javascriptNode = audioContext.createScriptProcessor(2048, 1, 1);
    
    analyser.smoothingTimeConstant = 0.8;
    analyser.fftSize = 1024;
    
    microphone.connect(analyser);
    analyser.connect(javascriptNode);
    javascriptNode.connect(audioContext.destination);
    
    javascriptNode.onaudioprocess = () => {
        const array = new Uint8Array(analyser.frequencyBinCount);
        analyser.getByteFrequencyData(array);
        
        // Criar visualização simples
        let values = '';
        for (let i = 0; i < array.length; i++) {
            if (i % 10 === 0) { // Amostrar a cada 10 itens para performance
                const height = Math.floor(array[i] / 4);
                values += `<div class="audio-bar" style="height: ${height}px"></div>`;
            }
        }
        
        elements.recorderVisualizer.innerHTML = values;
    };
}

async function stopAudioRecording() {
    if (!state.audioRecorder) return;
    
    try {
        // Parar gravação
        await state.audioRecorder.stopRecording();
        clearInterval(state.recordingTimer);
        
        // Obter blob de áudio
        const blob = await state.audioRecorder.getBlob();
        
        // Parar streams
        state.mediaStream.getTracks().forEach(track => track.stop());
        
        // Esconder interface de gravação
        elements.audioRecorder.style.display = 'none';
        elements.recorderVisualizer.innerHTML = '';
        
        // Enviar áudio
        uploadAudio(blob);
    } catch (error) {
        console.error('Erro ao parar gravação:', error);
        showNotification('Erro ao parar gravação', 'error');
    }
}

function cancelAudioRecording() {
    if (!state.audioRecorder) return;
    
    // Parar gravação e limpar
    state.audioRecorder.stopRecording();
    clearInterval(state.recordingTimer);
    state.mediaStream.getTracks().forEach(track => track.stop());
    
    // Esconder interface
    elements.audioRecorder.style.display = 'none';
    elements.recorderVisualizer.innerHTML = '';
    
    // Limpar estado
    state.audioRecorder = null;
    state.mediaStream = null;
}

async function uploadAudio(blob) {
    const formData = new FormData();
    const filename = `audio_${Date.now()}.webm`;
    
    formData.append('audio', blob, filename);
    formData.append('conversation_id', state.activeConversation.id);
    formData.append('sender_id', state.currentUser.id);
    
    try {
        const response = await fetch(`${config.apiBaseUrl}upload_audio.php`, {
            method: 'POST',
            body: formData
        });
        
        const message = await response.json();
        
        // Adicionar à interface
        appendMessage({
            ...message,
            is_new: true,
            status: 'sent'
        });
    } catch (error) {
        console.error('Erro ao enviar áudio:', error);
        showNotification('Erro ao enviar áudio', 'error');
    }
}

// Funções de chamadas WebRTC
function startVoiceCall(recipientId) {
    // Implementação simplificada - na prática, você usaria um servidor de sinalização
    showNotification('Chamada de voz', `Iniciando chamada para ${getContactName(recipientId)}`, 'info');
    
    // Aqui você implementaria a lógica WebRTC completa
    // Consulte o arquivo webrtc.js para uma implementação mais detalhada
}

function startVideoCall(recipientId) {
    showNotification('Chamada de vídeo', `Iniciando vídeo chamada para ${getContactName(recipientId)}`, 'info');
    
    // Implementação WebRTC seria similar à chamada de voz, mas com vídeo
}

function getContactName(contactId) {
    const contact = state.contacts.find(c => c.id === contactId) || 
                   state.conversations.find(c => c.id === contactId);
    return contact?.name || 'Usuário';
}

// Funções de manipulação de temas
function toggleTheme() {
    state.currentTheme = state.currentTheme === 'dark' ? 'light' : 'dark';
    document.documentElement.setAttribute('data-theme', state.currentTheme);
    localStorage.setItem('theme', state.currentTheme);
    
    const icon = elements.toggleThemeBtn.querySelector('i');
    icon.className = state.currentTheme === 'dark' ? 'fas fa-sun' : 'fas fa-moon';
}

// Funções de manipulação de abas
function switchTab(tabName) {
    state.activeTab = tabName;
    
    // Atualizar UI
    document.querySelectorAll('.tab-btn').forEach(btn => {
        btn.classList.toggle('active', btn.dataset.tab === tabName);
    });
    
    document.querySelectorAll('.tab-content').forEach(content => {
        content.classList.toggle('active', content.id === `${tabName}-tab`);
    });
}

function switchModalTab(tabName) {
    document.querySelectorAll('.modal-tab').forEach(tab => {
        tab.classList.toggle('active', tab.dataset.tab === tabName);
    });
    
    document.querySelectorAll('.modal-tab-content').forEach(content => {
        content.classList.toggle('active', content.id === `modal-${tabName}-tab`);
    });
}

// Funções de manipulação de arquivos
async function handleFileUpload(files, type) {
    if (!files || files.length === 0) return;
    
    // Verificar tamanho dos arquivos
    for (let i = 0; i < files.length; i++) {
        if (files[i].size > config.maxFileSize) {
            showNotification('Arquivo muito grande', `O arquivo ${files[i].name} excede o limite de ${config.maxFileSize / 1024 / 1024}MB`, 'error');
            return;
        }
    }
    
    // Upload de múltiplos arquivos
    for (let i = 0; i < files.length; i++) {
        await uploadFile(files[i], type);
    }
}

async function uploadFile(file, type) {
    const formData = new FormData();
    formData.append('file', file);
    formData.append('conversation_id', state.activeConversation.id);
    formData.append('sender_id', state.currentUser.id);
    formData.append('type', type);
    
    try {
        const response = await fetch(`${config.apiBaseUrl}upload.php`, {
            method: 'POST',
            body: formData
        });
        
        const message = await response.json();
        
        // Adicionar à interface
        appendMessage({
            ...message,
            is_new: true,
            status: 'sent'
        });
    } catch (error) {
        console.error('Erro ao enviar arquivo:', error);
        showNotification('Erro ao enviar arquivo', 'error');
    }
}

// Funções de manipulação de mensagens
function markAsRead(conversationId) {
    fetch(`${config.apiBaseUrl}messages.php`, {
        method: 'PUT',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({
            conversation_id: conversationId,
            user_id: state.currentUser.id
        })
    })
    .then(() => {
        // Atualizar contador não lido na interface
        const conversation = state.conversations.find(c => c.id === conversationId);
        if (conversation) {
            conversation.unread_count = 0;
            renderConversationList();
        }
    })
    .catch(error => {
        console.error('Erro ao marcar como lido:', error);
    });
}

function showConversationInfo(conversationId) {
    // Carregar informações detalhadas da conversa
    fetch(`${config.apiBaseUrl}conversation_info.php?id=${conversationId}`)
        .then(response => response.json())
        .then(info => {
            elements.infoPanel.querySelector('.info-panel-content').innerHTML = `
                <div class="info-section">
                    <h4>Participantes</h4>
                    <div class="participants-list">
                        ${info.participants.map(p => `
                            <div class="participant">
                                <img src="${p.avatar || 'assets/avatar-placeholder.png'}" 
                                     alt="${p.name}">
                                <span>${p.name}</span>
                                ${p.is_online ? '<span class="online-dot"></span>' : ''}
                            </div>
                        `).join('')}
                    </div>
                </div>
                <div class="info-section">
                    <h4>Mídias Compartilhadas</h4>
                    <div class="media-grid">
                        ${info.media.slice(0, 6).map(m => `
                            <div class="media-thumbnail" onclick="viewMedia('${m.type}', 'uploads/${m.path}')">
                                ${m.type === 'image' ? 
                                    `<img src="uploads/${m.path}" alt="Imagem">` : 
                                    `<i class="fas fa-${getFileIcon(m.path.split('.').pop())}"></i>`}
                            </div>
                        `).join('')}
                        ${info.media.length > 6 ? `
                            <div class="media-thumbnail more" onclick="showAllMedia('${conversationId}')">
                                +${info.media.length - 6}
                            </div>
                        ` : ''}
                    </div>
                </div>
                <div class="info-actions">
                    <button class="btn-action" id="btn-archive-conversation">
                        <i class="fas fa-archive"></i> Arquivar
                    </button>
                    <button class="btn-action danger" id="btn-delete-conversation">
                        <i class="fas fa-trash"></i> Excluir
                    </button>
                </div>
            `;
            
            // Adicionar eventos
            document.getElementById('btn-archive-conversation')?.addEventListener('click', () => {
                archiveConversation(conversationId);
            });
            
            document.getElementById('btn-delete-conversation')?.addEventListener('click', () => {
                confirmDeleteConversation(conversationId);
            });
            
            // Mostrar painel
            elements.infoPanel.classList.add('active');
        })
        .catch(error => {
            console.error('Erro ao carregar informações:', error);
            showNotification('Erro ao carregar informações', 'error');
        });
}

function archiveConversation(conversationId) {
    fetch(`${config.apiBaseUrl}conversations.php`, {
        method: 'PUT',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({
            id: conversationId,
            archived: true
        })
    })
    .then(response => response.json())
    .then(() => {
        showNotification('Conversa arquivada', 'A conversa foi movida para o arquivo', 'success');
        loadInitialData(); // Recarregar dados
        elements.infoPanel.classList.remove('active');
    })
    .catch(error => {
        console.error('Erro ao arquivar conversa:', error);
        showNotification('Erro ao arquivar conversa', 'error');
    });
}

function confirmDeleteConversation(conversationId) {
    const confirm = window.confirm('Tem certeza que deseja excluir esta conversa? Esta ação não pode ser desfeita.');
    if (confirm) {
        deleteConversation(conversationId);
    }
}

function deleteConversation(conversationId) {
    fetch(`${config.apiBaseUrl}conversations.php?id=${conversationId}`, {
        method: 'DELETE'
    })
    .then(response => response.json())
    .then(() => {
        showNotification('Conversa excluída', 'A conversa foi removida permanentemente', 'success');
        loadInitialData(); // Recarregar dados
        elements.infoPanel.classList.remove('active');
    })
    .catch(error => {
        console.error('Erro ao excluir conversa:', error);
        showNotification('Erro ao excluir conversa', 'error');
    });
}

// Funções globais (expostas para uso em outros arquivos)
window.viewMedia = function(type, path) {
    elements.mediaContainer.innerHTML = '';
    
    if (type === 'image') {
        elements.mediaContainer.innerHTML = `<img src="${path}" alt="Imagem">`;
    } else if (type === 'video') {
        elements.mediaContainer.innerHTML = `
            <video controls autoplay>
                <source src="${path}" type="video/mp4">
                Seu navegador não suporta o elemento de vídeo.
            </video>
        `;
    } else {
        elements.mediaContainer.innerHTML = `
            <div class="unsupported-media">
                <i class="fas fa-file-download"></i>
                <p>Este tipo de mídia não pode ser visualizado</p>
                <a href="${path}" download class="btn-download">
                    <i class="fas fa-download"></i> Baixar arquivo
                </a>
            </div>
        `;
    }
    
    elements.modalMediaViewer.style.display = 'block';
    
    // Configurar botão de download
    elements.btnDownloadMedia.onclick = () => {
        const link = document.createElement('a');
        link.href = path;
        link.download = path.split('/').pop();
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    };
};

window.showAllMedia = function(conversationId) {
    // Implementação para mostrar todas as mídias em uma visualização separada
    console.log('Mostrar todas as mídias para a conversa:', conversationId);
};

// Service Worker para notificações offline
function registerServiceWorker() {
    if ('serviceWorker' in navigator) {
        navigator.serviceWorker.register('sw.js')
            .then(registration => {
                console.log('ServiceWorker registrado com sucesso:', registration.scope);
            })
            .catch(error => {
                console.error('Falha ao registrar ServiceWorker:', error);
            });
    }
}