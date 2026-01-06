document.addEventListener('DOMContentLoaded', function() {
    // Variáveis globais
    let currentConversation = null;
    const userId = <?= $usuario_id ?>;

    // Elementos da DOM
    const elements = {
        toggleTheme: document.getElementById('toggle-theme'),
        tabBtns: document.querySelectorAll('.tab-btn'),
        tabContents: document.querySelectorAll('.tab-content'),
        messageInput: document.getElementById('message-input'),
        sendBtn: document.getElementById('btn-send-message'),
        newChatBtn: document.getElementById('btn-new-chat'),
        modalNewChat: document.getElementById('modal-new-chat'),
        closeModal: document.querySelector('.modal-new-chat .close-modal'),
        chatHeader: document.getElementById('chat-header'),
        chatMessages: document.getElementById('chat-messages'),
        infoPanel: document.getElementById('chat-info-panel'),
        closePanelBtn: document.getElementById('btn-close-panel')
    };

    // Inicialização
    initThemeToggle();
    initTabs();
    initMessageInput();
    initNewChat();
    loadConversations();

    // Funções de inicialização
    function initThemeToggle() {
        elements.toggleTheme.addEventListener('click', toggleTheme);
    }

    function initTabs() {
        elements.tabBtns.forEach(btn => {
            btn.addEventListener('click', function() {
                const tabName = this.getAttribute('data-tab');
                
                // Update active tab button
                elements.tabBtns.forEach(b => b.classList.remove('active'));
                this.classList.add('active');
                
                // Update active tab content
                elements.tabContents.forEach(content => {
                    content.classList.remove('active');
                });
                document.getElementById(`${tabName}-tab`).classList.add('active');
            });
        });
    }

    function initMessageInput() {
        elements.messageInput.addEventListener('input', function() {
            this.style.height = 'auto';
            this.style.height = (this.scrollHeight) + 'px';
            elements.sendBtn.disabled = this.value.trim() === '';
        });

        elements.messageInput.addEventListener('keydown', function(e) {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                sendMessage();
            }
        });

        elements.sendBtn.addEventListener('click', sendMessage);
    }

    function initNewChat() {
        elements.newChatBtn.addEventListener('click', function() {
            elements.modalNewChat.classList.add('active');
            loadAvailableUsers();
        });

        elements.closeModal.addEventListener('click', function() {
            elements.modalNewChat.classList.remove('active');
        });
    }

    // Funções principais
    async function loadAvailableUsers() {
        try {
            const response = await fetch('../api/get_users.php');
            const users = await response.json();
            
            const usersTab = document.getElementById('modal-users-tab');
            usersTab.innerHTML = '';
            
            users.forEach(user => {
                if (user.id !== userId) {
                    const userElement = document.createElement('div');
                    userElement.className = 'user-item';
                    userElement.innerHTML = `
                        <img src="${user.foto_perfil || '../assets/avatar-placeholder.png'}" alt="${user.nome}">
                        <div class="user-info">
                            <h4>${user.nome}</h4>
                            <p>${user.email}</p>
                        </div>
                    `;
                    userElement.addEventListener('click', () => startNewConversation(user.id));
                    usersTab.appendChild(userElement);
                }
            });
        } catch (error) {
            console.error('Error loading users:', error);
            showNotification('error', 'Erro ao carregar usuários');
        }
    }

    async function startNewConversation(userId) {
        try {
            const response = await fetch('../api/create_conversation.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ participant_id: userId })
            });
            
            const conversation = await response.json();
            
            elements.modalNewChat.classList.remove('active');
            selectConversation(conversation.id);
            
        } catch (error) {
            console.error('Error starting conversation:', error);
            showNotification('error', 'Erro ao iniciar conversa');
        }
    }

    async function loadConversations() {
        try {
            const response = await fetch(`../api/get_conversations.php?user_id=${userId}`);
            const conversations = await response.json();
            
            const conversationsTab = document.getElementById('conversas-tab');
            conversationsTab.innerHTML = '';
            
            conversations.forEach(conv => {
                const convElement = document.createElement('div');
                convElement.className = 'conversation';
                convElement.innerHTML = `
                    <img src="${conv.participant.foto_perfil || '../assets/avatar-placeholder.png'}" alt="${conv.participant.nome}">
                    <div class="conversation-info">
                        <h4>${conv.participant.nome}</h4>
                        <p>${conv.last_message || 'Nenhuma mensagem'}</p>
                    </div>
                    <div class="conversation-meta">
                        <span class="time">${formatTime(conv.updated_at)}</span>
                        ${conv.unread_count > 0 ? `<span class="unread">${conv.unread_count}</span>` : ''}
                    </div>
                `;
                convElement.addEventListener('click', () => selectConversation(conv.id));
                conversationsTab.appendChild(convElement);
            });
        } catch (error) {
            console.error('Error loading conversations:', error);
            showNotification('error', 'Erro ao carregar conversas');
        }
    }

    async function selectConversation(conversationId) {
        try {
            const response = await fetch(`../api/get_conversation.php?id=${conversationId}`);
            const conversation = await response.json();
            
            currentConversation = conversation;
            
            // Update chat header
            elements.chatHeader.innerHTML = `
                <div class="chat-user">
                    <img src="${conversation.participant.foto_perfil || '../assets/avatar-placeholder.png'}" 
                         alt="${conversation.participant.nome}">
                    <h3>${conversation.participant.nome}</h3>
                </div>
                <button class="btn-icon" id="btn-info-panel">
                    <i class="fas fa-ellipsis-v"></i>
                </button>
            `;
            
            // Load messages
            await loadMessages(conversationId);
            
            // Add event for info panel button
            document.getElementById('btn-info-panel').addEventListener('click', function() {
                elements.infoPanel.classList.toggle('active');
                loadConversationInfo(conversationId);
            });
            
        } catch (error) {
            console.error('Error selecting conversation:', error);
            showNotification('error', 'Erro ao carregar conversa');
        }
    }

    async function loadMessages(conversationId) {
        try {
            const response = await fetch(`../api/get_messages.php?conversation_id=${conversationId}`);
            const messages = await response.json();
            
            elements.chatMessages.innerHTML = '';
            
            messages.forEach(msg => {
                const isCurrentUser = msg.sender_id == userId;
                const messageElement = document.createElement('div');
                messageElement.className = `message ${isCurrentUser ? 'sent' : 'received'}`;
                
                if (!isCurrentUser) {
                    messageElement.innerHTML = `
                        <img src="${msg.sender.foto_perfil || '../assets/avatar-placeholder.png'}" alt="${msg.sender.nome}">
                    `;
                }
                
                const contentElement = document.createElement('div');
                contentElement.className = 'message-content';
                contentElement.innerHTML = `
                    <p>${msg.content}</p>
                    <span class="message-time">${formatTime(msg.created_at)}</span>
                `;
                
                messageElement.appendChild(contentElement);
                elements.chatMessages.appendChild(messageElement);
            });
            
            // Scroll to bottom
            elements.chatMessages.scrollTop = elements.chatMessages.scrollHeight;
            
        } catch (error) {
            console.error('Error loading messages:', error);
            showNotification('error', 'Erro ao carregar mensagens');
        }
    }

    async function loadConversationInfo(conversationId) {
        const infoPanel = document.querySelector('.info-panel-content');
        infoPanel.innerHTML = '<p>Carregando informações...</p>';
        
        try {
            const response = await fetch(`../api/get_conversation_info.php?id=${conversationId}`);
            const info = await response.json();
            
            infoPanel.innerHTML = `
                <div class="participant-info">
                    <img src="${info.participant.foto_perfil || '../assets/avatar-placeholder.png'}" 
                         alt="${info.participant.nome}">
                    <h4>${info.participant.nome}</h4>
                    <p>${info.participant.email}</p>
                    <p>Membro desde: ${formatDate(info.participant.created_at)}</p>
                </div>
                <div class="conversation-meta">
                    <p>Conversa iniciada em: ${formatDateTime(info.created_at)}</p>
                    <p>Total de mensagens: ${info.message_count}</p>
                </div>
            `;
        } catch (error) {
            console.error('Error loading conversation info:', error);
            infoPanel.innerHTML = '<p>Erro ao carregar informações</p>';
        }
    }

    async function sendMessage() {
        const message = elements.messageInput.value.trim();
        if (message === '' || !currentConversation) return;
        
        try {
            const response = await fetch('../api/send_message.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    conversation_id: currentConversation.id,
                    content: message
                })
            });
            
            const result = await response.json();
            
            if (result.success) {
                elements.messageInput.value = '';
                elements.messageInput.style.height = 'auto';
                elements.sendBtn.disabled = true;
                await loadMessages(currentConversation.id);
            } else {
                throw new Error(result.error || 'Erro ao enviar mensagem');
            }
        } catch (error) {
            console.error('Error sending message:', error);
            showNotification('error', 'Erro ao enviar mensagem');
        }
    }

    // Funções auxiliares
    function toggleTheme() {
        const currentTheme = document.documentElement.getAttribute('data-theme');
        const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
        document.documentElement.setAttribute('data-theme', newTheme);
        
        // Save theme preference
        fetch('../api/update_user_preferences.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ theme: newTheme })
        });
        
        // Update icon
        const icon = this.querySelector('i');
        icon.className = newTheme === 'dark' ? 'fas fa-sun' : 'fas fa-moon';
    }

    function formatTime(dateString) {
        const date = new Date(dateString);
        return date.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
    }

    function formatDate(dateString) {
        const date = new Date(dateString);
        return date.toLocaleDateString();
    }

    function formatDateTime(dateString) {
        const date = new Date(dateString);
        return date.toLocaleString();
    }

    function showNotification(type, message) {
        const notificationCenter = document.getElementById('notification-center');
        const notification = document.createElement('div');
        notification.className = `notification ${type}`;
        
        let icon;
        switch(type) {
            case 'success': icon = 'fas fa-check-circle'; break;
            case 'error': icon = 'fas fa-exclamation-circle'; break;
            case 'warning': icon = 'fas fa-exclamation-triangle'; break;
            default: icon = 'fas fa-info-circle';
        }
        
        notification.innerHTML = `<i class="${icon}"></i><span>${message}</span>`;
        notificationCenter.appendChild(notification);
        
        setTimeout(() => {
            notification.remove();
        }, 3000);
    }
});