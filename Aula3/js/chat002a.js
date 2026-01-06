document.addEventListener('DOMContentLoaded', function() {
    // Toggle theme
    const toggleThemeBtn = document.getElementById('toggle-theme');
    toggleThemeBtn.addEventListener('click', function() {
        const currentTheme = document.documentElement.getAttribute('data-theme');
        const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
        document.documentElement.setAttribute('data-theme', newTheme);
        
        // Save preference to server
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
    });

    // Tab switching
    const tabBtns = document.querySelectorAll('.tab-btn');
    tabBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            const tabName = this.getAttribute('data-tab');
            
            // Update active tab button
            tabBtns.forEach(b => b.classList.remove('active'));
            this.classList.add('active');
            
            // Update active tab content
            document.querySelectorAll('.tab-content').forEach(content => {
                content.classList.remove('active');
            });
            document.getElementById(`${tabName}-tab`).classList.add('active');
        });
    });

    // Modal tabs
    const modalTabs = document.querySelectorAll('.modal-tab');
    modalTabs.forEach(tab => {
        tab.addEventListener('click', function() {
            const tabName = this.getAttribute('data-tab');
            
            // Update active modal tab
            modalTabs.forEach(t => t.classList.remove('active'));
            this.classList.add('active');
            
            // Update active modal content
            document.querySelectorAll('.modal-tab-content').forEach(content => {
                content.classList.remove('active');
            });
            document.getElementById(`modal-${tabName}-tab`).classList.add('active');
        });
    });

    // Message input auto-resize
    const messageInput = document.getElementById('message-input');
    messageInput.addEventListener('input', function() {
        this.style.height = 'auto';
        this.style.height = (this.scrollHeight) + 'px';
        
        // Toggle send button state
        document.getElementById('btn-send-message').disabled = this.value.trim() === '';
    });

    // Send message on Enter (but allow Shift+Enter for new line)
    messageInput.addEventListener('keydown', function(e) {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            sendMessage();
        }
    });

    // Send message button
    document.getElementById('btn-send-message').addEventListener('click', sendMessage);

    function sendMessage() {
        const message = messageInput.value.trim();
        if (message === '') return;
        
        // Here you would send the message to the server
        console.log('Message sent:', message);
        
        // Clear input and reset height
        messageInput.value = '';
        messageInput.style.height = 'auto';
        document.getElementById('btn-send-message').disabled = true;
    }

    // Emoji picker
    const emojiPickerBtn = document.getElementById('btn-emoji-picker');
    const picker = new EmojiPicker({
        rootElement: document.body,
        onEmojiSelect: emoji => {
            messageInput.value += emoji;
            messageInput.focus();
        }
    });

    emojiPickerBtn.addEventListener('click', function() {
        const rect = this.getBoundingClientRect();
        picker.toggle(rect.left, rect.top + rect.height);
    });

    // Close modals
    document.querySelectorAll('.close-modal').forEach(btn => {
        btn.addEventListener('click', function() {
            this.closest('.modal').classList.remove('active');
        });
    });

    // Audio recorder
    const audioRecorder = document.getElementById('audio-recorder');
    const startRecordingBtn = document.getElementById('btn-record-audio');
    const stopRecordingBtn = document.getElementById('btn-stop-recording');
    const cancelRecordingBtn = document.getElementById('btn-cancel-recording');
    const recordingTime = document.getElementById('recording-time');
    
    let mediaRecorder;
    let audioChunks = [];
    let recordingInterval;
    let seconds = 0;

    startRecordingBtn.addEventListener('click', async function() {
        try {
            const stream = await navigator.mediaDevices.getUserMedia({ audio: true });
            mediaRecorder = new MediaRecorder(stream);
            
            mediaRecorder.ondataavailable = event => {
                audioChunks.push(event.data);
            };
            
            mediaRecorder.onstop = () => {
                const audioBlob = new Blob(audioChunks, { type: 'audio/wav' });
                // Here you would send the audio blob to the server
                console.log('Audio recorded:', audioBlob);
                
                // Reset
                audioChunks = [];
                clearInterval(recordingInterval);
                seconds = 0;
                recordingTime.textContent = '00:00';
            };
            
            mediaRecorder.start();
            audioRecorder.classList.add('active');
            
            // Update timer
            recordingInterval = setInterval(() => {
                seconds++;
                const mins = Math.floor(seconds / 60).toString().padStart(2, '0');
                const secs = (seconds % 60).toString().padStart(2, '0');
                recordingTime.textContent = `${mins}:${secs}`;
            }, 1000);
            
        } catch (error) {
            console.error('Error recording audio:', error);
            showNotification('error', 'Não foi possível acessar o microfone');
        }
    });

    stopRecordingBtn.addEventListener('click', function() {
        if (mediaRecorder && mediaRecorder.state !== 'inactive') {
            mediaRecorder.stop();
            audioRecorder.classList.remove('active');
            
            // Stop all tracks
            mediaRecorder.stream.getTracks().forEach(track => track.stop());
        }
    });

    cancelRecordingBtn.addEventListener('click', function() {
        if (mediaRecorder && mediaRecorder.state !== 'inactive') {
            mediaRecorder.stop();
            audioRecorder.classList.remove('active');
            
            // Stop all tracks
            mediaRecorder.stream.getTracks().forEach(track => track.stop());
            
            // Reset
            audioChunks = [];
            clearInterval(recordingInterval);
            seconds = 0;
            recordingTime.textContent = '00:00';
        }
    });

    // Show notification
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
        
        // Remove after animation
        setTimeout(() => {
            notification.remove();
        }, 3000);
    }

    // Load conversations (simulated)
    setTimeout(() => {
        const conversationsTab = document.getElementById('conversas-tab');
        conversationsTab.innerHTML = `
            <div class="conversation active">
                <img src="../assets/avatar1.jpg" alt="João Silva">
                <div class="conversation-info">
                    <h4>João Silva</h4>
                    <p>Olá, como vai?</p>
                </div>
                <div class="conversation-meta">
                    <span class="time">10:30</span>
                    <span class="unread">2</span>
                </div>
            </div>
            <div class="conversation">
                <img src="../assets/avatar2.jpg" alt="Maria Souza">
                <div class="conversation-info">
                    <h4>Maria Souza</h4>
                    <p>Reunião amanhã às 10h</p>
                </div>
                <div class="conversation-meta">
                    <span class="time">Ontem</span>
                </div>
            </div>
        `;
        
        // Add click event to conversations
        document.querySelectorAll('.conversation').forEach(conv => {
            conv.addEventListener('click', function() {
                document.querySelectorAll('.conversation').forEach(c => c.classList.remove('active'));
                this.classList.add('active');
                
                // Update chat header
                const name = this.querySelector('h4').textContent;
                const avatar = this.querySelector('img').src;
                
                const chatHeader = document.getElementById('chat-header');
                chatHeader.innerHTML = `
                    <div class="chat-user">
                        <img src="${avatar}" alt="${name}">
                        <h3>${name}</h3>
                    </div>
                    <button class="btn-icon" id="btn-info-panel">
                        <i class="fas fa-ellipsis-v"></i>
                    </button>
                `;
                
                // Load messages (simulated)
                loadMessages();
                
                // Toggle info panel
                document.getElementById('btn-info-panel').addEventListener('click', function() {
                    document.getElementById('chat-info-panel').classList.toggle('active');
                });
            });
        });
    }, 500);

    function loadMessages() {
        const chatMessages = document.getElementById('chat-messages');
        chatMessages.innerHTML = `
            <div class="message received">
                <img src="../assets/avatar1.jpg" alt="João Silva">
                <div class="message-content">
                    <p>Olá, como vai?</p>
                    <span class="message-time">10:30</span>
                </div>
            </div>
            <div class="message received">
                <img src="../assets/avatar1.jpg" alt="João Silva">
                <div class="message-content">
                    <p>Temos aquela reunião amanhã, lembra?</p>
                    <span class="message-time">10:31</span>
                </div>
            </div>
            <div class="message sent">
                <div class="message-content">
                    <p>Oi João! Tudo bem, e com você?</p>
                    <span class="message-time">10:35</span>
                </div>
            </div>
            <div class="message sent">
                <div class="message-content">
                    <p>Sim, já estou preparado para a reunião.</p>
                    <span class="message-time">10:36</span>
                </div>
            </div>
        `;
        
        // Scroll to bottom
        chatMessages.scrollTop = chatMessages.scrollHeight;
    }

    // Close info panel
    document.getElementById('btn-close-panel').addEventListener('click', function() {
        document.getElementById('chat-info-panel').classList.remove('active');
    });
});


// Adicione estas funções ao seu arquivo chat002.js

// Variável global para armazenar a conversa atual
let currentConversation = null;

// Função para carregar usuários disponíveis
async function loadAvailableUsers() {
    try {
        const response = await fetch('../api/get_users.php');
        const users = await response.json();
        
        const usersTab = document.getElementById('modal-users-tab');
        usersTab.innerHTML = '';
        
        users.forEach(user => {
            if (user.id !== <?= $usuario_id ?>) { // Não mostrar o usuário atual
                const userElement = document.createElement('div');
                userElement.className = 'user-item';
                userElement.innerHTML = `
                    <img src="${user.foto_perfil || 'assets/avatar-placeholder.png'}" alt="${user.nome}">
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

// Função para iniciar nova conversa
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
        
        // Fechar modal e carregar a nova conversa
        document.getElementById('modal-new-chat').classList.remove('active');
        selectConversation(conversation.id);
        
    } catch (error) {
        console.error('Error starting conversation:', error);
        showNotification('error', 'Erro ao iniciar conversa');
    }
}

// Função para selecionar uma conversa
async function selectConversation(conversationId) {
    try {
        // Carregar detalhes da conversa
        const response = await fetch(`../api/get_conversation.php?id=${conversationId}`);
        const conversation = await response.json();
        
        currentConversation = conversation;
        
        // Atualizar cabeçalho do chat
        const chatHeader = document.getElementById('chat-header');
        chatHeader.innerHTML = `
            <div class="chat-user">
                <img src="${conversation.participant.foto_perfil || 'assets/avatar-placeholder.png'}" 
                     alt="${conversation.participant.nome}">
                <h3>${conversation.participant.nome}</h3>
            </div>
            <button class="btn-icon" id="btn-info-panel">
                <i class="fas fa-ellipsis-v"></i>
            </button>
        `;
        
        // Carregar mensagens
        await loadMessages(conversationId);
        
        // Adicionar evento para o botão do painel de informações
        document.getElementById('btn-info-panel').addEventListener('click', function() {
            document.getElementById('chat-info-panel').classList.toggle('active');
            loadConversationInfo(conversationId);
        });
        
    } catch (error) {
        console.error('Error selecting conversation:', error);
        showNotification('error', 'Erro ao carregar conversa');
    }
}

// Função para carregar informações da conversa
async function loadConversationInfo(conversationId) {
    const infoPanel = document.querySelector('.info-panel-content');
    infoPanel.innerHTML = '<p>Carregando informações...</p>';
    
    try {
        const response = await fetch(`../api/get_conversation_info.php?id=${conversationId}`);
        const info = await response.json();
        
        infoPanel.innerHTML = `
            <div class="participant-info">
                <img src="${info.participant.foto_perfil || 'assets/avatar-placeholder.png'}" 
                     alt="${info.participant.nome}">
                <h4>${info.participant.nome}</h4>
                <p>${info.participant.email}</p>
                <p>Membro desde: ${new Date(info.participant.created_at).toLocaleDateString()}</p>
            </div>
            <div class="conversation-meta">
                <p>Conversa iniciada em: ${new Date(info.created_at).toLocaleString()}</p>
                <p>Total de mensagens: ${info.message_count}</p>
            </div>
        `;
    } catch (error) {
        console.error('Error loading conversation info:', error);
        infoPanel.innerHTML = '<p>Erro ao carregar informações</p>';
    }
}

// Modifique o evento DOMContentLoaded para incluir o botão de nova conversa
document.addEventListener('DOMContentLoaded', function() {
    // ... (código existente)
    
    // Adicionar evento para abrir modal de nova conversa
    document.getElementById('btn-new-chat').addEventListener('click', function() {
        document.getElementById('modal-new-chat').classList.add('active');
        loadAvailableUsers();
    });
    
    // Fechar modal quando clicar no X
    document.querySelector('.modal-new-chat .close-modal').addEventListener('click', function() {
        document.getElementById('modal-new-chat').classList.remove('active');
    });
});