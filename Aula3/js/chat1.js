document.addEventListener('DOMContentLoaded', function() {
    // Elementos do DOM
    const elements = {
        contacts: document.querySelectorAll('.contact'),
        backToContacts: document.getElementById('back-to-contacts'),
        currentChatAvatar: document.getElementById('current-chat-avatar'),
        currentChatUser: document.getElementById('current-chat-user'),
        messagesContainer: document.getElementById('messages-container'),
        messageInput: document.getElementById('message-input'),
        sendMessage: document.getElementById('send-message'),
        attachFile: document.getElementById('attach-file'),
        attachImage: document.getElementById('attach-image'),
        fileInput: document.getElementById('file-input'),
        imageInput: document.getElementById('image-input'),
        newChatBtn: document.getElementById('new-chat'),
        newChatModal: document.getElementById('new-chat-modal'),
        closeModal: document.querySelector('.close-modal'),
        userItems: document.querySelectorAll('.user-item'),
        contactSearch: document.getElementById('contact-search'),
        contactsList: document.getElementById('contacts-list'),
        userList: document.getElementById('user-list')
    };

    let currentChatUserId = null;
    let socket = null;

    // Inicializar Socket.IO
    function initSocket() {
        socket = io();

        socket.on('connect', () => {
            console.log('Conectado ao servidor de chat');
            socket.emit('register', { userId: currentUserId });
        });

        socket.on('new_message', (data) => {
            if (data.senderId === currentChatUserId) {
                addMessage(data, false);
                markMessagesAsRead(currentChatUserId);
            } else {
                updateUnreadCount(data.senderId, 1);
                showNotification(data.senderName, data.message);
            }
        });

        socket.on('user_status', (data) => {
            updateUserStatus(data.userId, data.status);
        });
    }

    // Carregar mensagens do chat
    function loadChat(userId, userName, userAvatar) {
        currentChatUserId = userId;
        elements.currentChatUser.textContent = userName;
        elements.currentChatAvatar.src = userAvatar;
        
        document.querySelector('.contact-list').style.display = 'none';
        document.querySelector('.conversation-area').style.display = 'flex';
        
        fetch(`../api/get_messages.php?user_id=${userId}`)
            .then(response => response.json())
            .then(messages => {
                elements.messagesContainer.innerHTML = '';
                
                if (messages.length === 0) {
                    elements.messagesContainer.innerHTML = `
                        <div class="no-messages">
                            <i class="fas fa-comments"></i>
                            <p>Nenhuma mensagem com ${userName} ainda</p>
                        </div>
                    `;
                } else {
                    messages.forEach(msg => {
                        addMessage(msg, msg.remetente_id == currentUserId);
                    });
                    
                    elements.messagesContainer.scrollTop = elements.messagesContainer.scrollHeight;
                }
                
                markMessagesAsRead(userId);
                elements.messageInput.disabled = false;
                elements.sendMessage.disabled = false;
            });
    }

    // Adicionar mensagem ao chat
    function addMessage(message, isSender) {
        const messageDiv = document.createElement('div');
        messageDiv.className = `message ${isSender ? 'sent' : 'received'}`;
        
        let content = '';
        if (message.tipo === 'texto') {
            content = `<p>${escapeHtml(message.mensagem)}</p>`;
        } else if (message.tipo === 'imagem') {
            content = `<img src="../uploads/${message.arquivo}" alt="Imagem enviada">`;
        } else if (message.tipo === 'arquivo') {
            content = `
                <div class="file-message">
                    <i class="fas fa-file"></i>
                    <div>
                        <a href="../uploads/${message.arquivo}" download>${message.arquivo}</a>
                        <span>${formatFileSize(message.tamanho)}</span>
                    </div>
                </div>
            `;
        }
        
        messageDiv.innerHTML = `
            <div class="message-content">
                ${content}
                <span class="message-time">${formatTime(message.data_envio)}</span>
            </div>
        `;
        
        elements.messagesContainer.appendChild(messageDiv);
        elements.messagesContainer.scrollTop = elements.messagesContainer.scrollHeight;
    }

    // Enviar mensagem
    function sendMessage() {
        const message = elements.messageInput.value.trim();
        if (!message || !currentChatUserId) return;
        
        socket.emit('send_message', {
            senderId: currentUserId,
            senderName: currentUserName,
            receiverId: currentChatUserId,
            message: message,
            type: 'texto'
        });
        
        // Adicionar mensagem localmente
        addMessage({
            mensagem: message,
            tipo: 'texto',
            data_envio: new Date().toISOString(),
            remetente_id: currentUserId
        }, true);
        
        elements.messageInput.value = '';
    }

    // Upload de arquivo
    function uploadFile(file, type) {
        const formData = new FormData();
        formData.append('file', file);
        formData.append('receiver_id', currentChatUserId);
        formData.append('type', type);
        
        fetch('../api/upload_message_file.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                socket.emit('send_message', {
                    senderId: currentUserId,
                    senderName: currentUserName,
                    receiverId: currentChatUserId,
                    message: data.message || '',
                    type: type,
                    file: data.filename,
                    size: file.size
                });
                
                addMessage({
                    mensagem: data.message || '',
                    tipo: type,
                    data_envio: new Date().toISOString(),
                    remetente_id: currentUserId,
                    arquivo: data.filename,
                    tamanho: file.size
                }, true);
            } else {
                alert('Erro ao enviar arquivo: ' + data.error);
            }
        });
    }

    // Marcar mensagens como lidas
    function markMessagesAsRead(userId) {
        fetch(`../api/mark_messages_read.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ sender_id: userId })
        });
        
        updateUnreadCount(userId, 0);
    }

    // Atualizar contador de mensagens não lidas
    function updateUnreadCount(userId, increment) {
        const contact = document.querySelector(`.contact[data-userid="${userId}"]`);
        if (contact) {
            let unreadElement = contact.querySelector('.unread-count');
            let currentCount = unreadElement ? parseInt(unreadElement.textContent) : 0;
            
            const newCount = Math.max(0, currentCount + increment);
            
            if (newCount > 0) {
                if (!unreadElement) {
                    unreadElement = document.createElement('span');
                    unreadElement.className = 'unread-count';
                    contact.querySelector('.message-info').appendChild(unreadElement);
                }
                unreadElement.textContent = newCount;
            } else if (unreadElement) {
                unreadElement.remove();
            }
        }
    }

    // Mostrar notificação
    function showNotification(sender, message) {
        if (Notification.permission === 'granted') {
            new Notification(`Nova mensagem de ${sender}`, {
                body: message.length > 50 ? message.substring(0, 50) + '...' : message,
                icon: '../img/notification-icon.png'
            });
        }
    }

    // Funções auxiliares
    function formatTime(dateString) {
        const date = new Date(dateString);
        return date.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
    }

    function formatFileSize(bytes) {
        if (bytes === 0) return '0 Bytes';
        const k = 1024;
        const sizes = ['Bytes', 'KB', 'MB', 'GB'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
    }

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    // Event listeners
    elements.contacts.forEach(contact => {
        contact.addEventListener('click', () => {
            const userId = contact.getAttribute('data-userid');
            const userName = contact.querySelector('h4').textContent;
            const userAvatar = contact.querySelector('img').src;
            
            loadChat(userId, userName, userAvatar);
        });
    });

    elements.backToContacts.addEventListener('click', () => {
        document.querySelector('.contact-list').style.display = 'block';
        document.querySelector('.conversation-area').style.display = 'none';
        currentChatUserId = null;
    });

    elements.sendMessage.addEventListener('click', sendMessage);
    elements.messageInput.addEventListener('keypress', (e) => {
        if (e.key === 'Enter') {
            sendMessage();
        }
    });

    elements.attachFile.addEventListener('click', () => elements.fileInput.click());
    elements.attachImage.addEventListener('click', () => elements.imageInput.click());

    elements.fileInput.addEventListener('change', (e) => {
        const file = e.target.files[0];
        if (file && currentChatUserId) {
            uploadFile(file, 'arquivo');
        }
        e.target.value = '';
    });

    elements.imageInput.addEventListener('change', (e) => {
        const file = e.target.files[0];
        if (file && currentChatUserId) {
            if (!file.type.match('image.*')) {
                alert('Por favor, selecione um arquivo de imagem.');
                return;
            }
            uploadFile(file, 'imagem');
        }
        e.target.value = '';
    });

    elements.newChatBtn.addEventListener('click', () => {
        elements.newChatModal.style.display = 'block';
    });

    elements.closeModal.addEventListener('click', () => {
        elements.newChatModal.style.display = 'none';
    });

    elements.userItems.forEach(user => {
        user.addEventListener('click', () => {
            const userId = user.getAttribute('data-userid');
            const userName = user.querySelector('h4').textContent;
            const userAvatar = user.querySelector('img').src;
            
            elements.newChatModal.style.display = 'none';
            loadChat(userId, userName, userAvatar);
        });
    });

    // Pesquisa de contatos
    elements.contactSearch.addEventListener('input', (e) => {
        const searchTerm = e.target.value.toLowerCase();
        const contacts = elements.contactsList.querySelectorAll('.contact');
        
        contacts.forEach(contact => {
            const name = contact.querySelector('h4').textContent.toLowerCase();
            if (name.includes(searchTerm)) {
                contact.style.display = 'flex';
            } else {
                contact.style.display = 'none';
            }
        });
    });

    // Fechar modal ao clicar fora
    window.addEventListener('click', (e) => {
        if (e.target === elements.newChatModal) {
            elements.newChatModal.style.display = 'none';
        }
    });

    // Solicitar permissão para notificações
    if ('Notification' in window && Notification.permission !== 'denied') {
        Notification.requestPermission();
    }

    // Inicializar Socket.IO
    initSocket();
});