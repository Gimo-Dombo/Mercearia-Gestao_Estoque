document.addEventListener('DOMContentLoaded', function() {
    const socket = io();
    let currentChatUserId = null;
    let localStream = null;
    let peerConnection = null;
    const configuration = { iceServers: [{ urls: 'stun:stun.l.google.com:19302' }] };

    // Elementos do DOM
    const elements = {
        chatToggle: document.getElementById('chat-toggle'),
        chatNotification: document.getElementById('chat-notification'),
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
        voiceCall: document.getElementById('voice-call'),
        videoCall: document.getElementById('video-call'),
        videoCallContainer: document.getElementById('video-call-container'),
        localVideo: document.getElementById('local-video'),
        remoteVideo: document.getElementById('remote-video'),
        endCall: document.getElementById('end-call'),
        toggleMic: document.getElementById('toggle-mic'),
        toggleCamera: document.getElementById('toggle-camera'),
        screenShare: document.getElementById('screen-share'),
        remoteUserName: document.getElementById('remote-user-name')
    };

    // Inicializar Socket.IO
    socket.on('connect', () => {
        console.log('Conectado ao servidor de chat');
        socket.emit('register', { userId: <?= $_SESSION['usuario_id'] ?> });
    });

    // Receber nova mensagem
    socket.on('new_message', (data) => {
        if (data.senderId === currentChatUserId) {
            addMessage(data, false);
            markMessagesAsRead(currentChatUserId);
        } else {
            updateUnreadCount(data.senderId, 1);
            showNotification(data.senderName, data.message);
        }
    });

    // Receber atualização de status
    socket.on('user_status', (data) => {
        updateUserStatus(data.userId, data.status);
    });

    // Receber oferta de chamada
    socket.on('call_offer', async (data) => {
        const accept = confirm(`${data.callerName} está chamando você. Deseja atender?`);
        
        if (accept) {
            try {
                // Configurar stream local
                localStream = await navigator.mediaDevices.getUserMedia({ video: true, audio: true });
                elements.localVideo.srcObject = localStream;
                
                // Criar conexão peer
                peerConnection = new RTCPeerConnection(configuration);
                
                // Adicionar stream local
                localStream.getTracks().forEach(track => {
                    peerConnection.addTrack(track, localStream);
                });
                
                // Configurar eventos ICE
                peerConnection.onicecandidate = (event) => {
                    if (event.candidate) {
                        socket.emit('ice_candidate', {
                            targetUserId: data.callerId,
                            candidate: event.candidate
                        });
                    }
                };
                
                // Receber stream remoto
                peerConnection.ontrack = (event) => {
                    elements.remoteVideo.srcObject = event.streams[0];
                };
                
                // Receber oferta e criar resposta
                await peerConnection.setRemoteDescription(data.offer);
                const answer = await peerConnection.createAnswer();
                await peerConnection.setLocalDescription(answer);
                
                // Enviar resposta
                socket.emit('call_answer', {
                    callerId: data.callerId,
                    answer: answer
                });
                
                // Mostrar interface de chamada
                elements.remoteUserName.textContent = data.callerName;
                elements.videoCallContainer.style.display = 'block';
                
            } catch (error) {
                console.error('Erro ao atender chamada:', error);
                alert('Erro ao iniciar chamada. Verifique suas permissões de câmera e microfone.');
            }
        } else {
            socket.emit('call_rejected', { callerId: data.callerId });
        }
    });

    // Receber resposta de chamada
    socket.on('call_answer', async (data) => {
        await peerConnection.setRemoteDescription(data.answer);
    });

    // Receber candidato ICE
    socket.on('ice_candidate', (data) => {
        if (peerConnection) {
            peerConnection.addIceCandidate(new RTCIceCandidate(data.candidate));
        }
    });

    // Chamada rejeitada
    socket.on('call_rejected', () => {
        alert('A chamada foi rejeitada pelo destinatário.');
        endCall();
    });

    // Chamada encerrada
    socket.on('call_ended', () => {
        alert('A chamada foi encerrada pelo outro participante.');
        endCall();
    });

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

    elements.fileInput.addEventListener('change', handleFileUpload);
    elements.imageInput.addEventListener('change', handleImageUpload);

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

    elements.voiceCall.addEventListener('click', startVoiceCall);
    elements.videoCall.addEventListener('click', startVideoCall);
    elements.endCall.addEventListener('click', endCall);
    elements.toggleMic.addEventListener('click', toggleMic);
    elements.toggleCamera.addEventListener('click', toggleCamera);
    elements.screenShare.addEventListener('click', toggleScreenShare);

    // Funções do chat
    function loadChat(userId, userName, userAvatar) {
        currentChatUserId = userId;
        elements.currentChatUser.textContent = userName;
        elements.currentChatAvatar.src = userAvatar;
        
        document.querySelector('.contact-list').style.display = 'none';
        document.querySelector('.conversation-area').style.display = 'flex';
        
        fetch(`api/get_messages.php?user_id=${userId}`)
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
                        addMessage(msg, msg.remetente_id == <?= $_SESSION['usuario_id'] ?>);
                    });
                    
                    elements.messagesContainer.scrollTop = elements.messagesContainer.scrollHeight;
                }
                
                markMessagesAsRead(userId);
                elements.messageInput.disabled = false;
                elements.sendMessage.disabled = false;
            });
    }

    function addMessage(message, isSender) {
        const messageDiv = document.createElement('div');
        messageDiv.className = `message ${isSender ? 'sent' : 'received'}`;
        
        let content = '';
        if (message.tipo === 'texto') {
            content = `<p>${message.mensagem}</p>`;
        } else if (message.tipo === 'imagem') {
            content = `<img src="uploads/${message.arquivo}" alt="Imagem enviada">`;
        } else if (message.tipo === 'arquivo') {
            content = `
                <div class="file-message">
                    <i class="fas fa-file"></i>
                    <div>
                        <a href="uploads/${message.arquivo}" download>${message.arquivo}</a>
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

    function sendMessage() {
        const message = elements.messageInput.value.trim();
        if (!message || !currentChatUserId) return;
        
        socket.emit('send_message', {
            senderId: <?= $_SESSION['usuario_id'] ?>,
            senderName: '<?= $_SESSION['nome'] ?>',
            receiverId: currentChatUserId,
            message: message,
            type: 'texto'
        });
        
        // Adicionar mensagem localmente (será substituída pela resposta do servidor)
        addMessage({
            mensagem: message,
            tipo: 'texto',
            data_envio: new Date().toISOString(),
            remetente_id: <?= $_SESSION['usuario_id'] ?>
        }, true);
        
        elements.messageInput.value = '';
    }

    function handleFileUpload(e) {
        const file = e.target.files[0];
        if (!file || !currentChatUserId) return;
        
        uploadFile(file, 'arquivo');
    }

    function handleImageUpload(e) {
        const file = e.target.files[0];
        if (!file || !currentChatUserId) return;
        
        if (!file.type.match('image.*')) {
            alert('Por favor, selecione um arquivo de imagem.');
            return;
        }
        
        uploadFile(file, 'imagem');
    }

    function uploadFile(file, type) {
        const formData = new FormData();
        formData.append('file', file);
        formData.append('receiver_id', currentChatUserId);
        formData.append('type', type);
        
        fetch('api/upload_message_file.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                socket.emit('send_message', {
                    senderId: <?= $_SESSION['usuario_id'] ?>,
                    senderName: '<?= $_SESSION['nome'] ?>',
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
                    remetente_id: <?= $_SESSION['usuario_id'] ?>,
                    arquivo: data.filename,
                    tamanho: file.size
                }, true);
            } else {
                alert('Erro ao enviar arquivo: ' + data.error);
            }
        });
    }

    // Funções de chamada
    async function startVoiceCall() {
        if (!currentChatUserId) return;
        
        try {
            localStream = await navigator.mediaDevices.getUserMedia({ audio: true });
            startCall(false);
        } catch (error) {
            console.error('Erro ao iniciar chamada de voz:', error);
            alert('Erro ao acessar o microfone. Verifique suas permissões.');
        }
    }

    async function startVideoCall() {
        if (!currentChatUserId) return;
        
        try {
            localStream = await navigator.mediaDevices.getUserMedia({ video: true, audio: true });
            elements.localVideo.srcObject = localStream;
            startCall(true);
        } catch (error) {
            console.error('Erro ao iniciar chamada de vídeo:', error);
            alert('Erro ao acessar câmera/microfone. Verifique suas permissões.');
        }
    }

    async function startCall(isVideo) {
        try {
            // Criar conexão peer
            peerConnection = new RTCPeerConnection(configuration);
            
            // Adicionar stream local
            localStream.getTracks().forEach(track => {
                peerConnection.addTrack(track, localStream);
            });
            
            // Configurar eventos ICE
            peerConnection.onicecandidate = (event) => {
                if (event.candidate) {
                    socket.emit('ice_candidate', {
                        targetUserId: currentChatUserId,
                        candidate: event.candidate
                    });
                }
            };
            
            // Receber stream remoto
            peerConnection.ontrack = (event) => {
                elements.remoteVideo.srcObject = event.streams[0];
            };
            
            // Criar oferta
            const offer = await peerConnection.createOffer();
            await peerConnection.setLocalDescription(offer);
            
            // Enviar oferta
            socket.emit('call_offer', {
                callerId: <?= $_SESSION['usuario_id'] ?>,
                callerName: '<?= $_SESSION['nome'] ?>',
                calleeId: currentChatUserId,
                offer: offer,
                isVideo: isVideo
            });
            
            // Mostrar interface de chamada
            elements.remoteUserName.textContent = elements.currentChatUser.textContent;
            elements.videoCallContainer.style.display = 'block';
            
        } catch (error) {
            console.error('Erro ao iniciar chamada:', error);
            endCall();
        }
    }

    function endCall() {
        if (peerConnection) {
            peerConnection.close();
            peerConnection = null;
        }
        
        if (localStream) {
            localStream.getTracks().forEach(track => track.stop());
            localStream = null;
        }
        
        elements.localVideo.srcObject = null;
        elements.remoteVideo.srcObject = null;
        elements.videoCallContainer.style.display = 'none';
        
        socket.emit('end_call', { targetUserId: currentChatUserId });
    }

    function toggleMic() {
        if (localStream) {
            const audioTrack = localStream.getAudioTracks()[0];
            audioTrack.enabled = !audioTrack.enabled;
            elements.toggleMic.classList.toggle('muted', !audioTrack.enabled);
        }
    }

    function toggleCamera() {
        if (localStream) {
            const videoTrack = localStream.getVideoTracks()[0];
            videoTrack.enabled = !videoTrack.enabled;
            elements.toggleCamera.classList.toggle('muted', !videoTrack.enabled);
        }
    }

    async function toggleScreenShare() {
        try {
            if (localStream.getVideoTracks()[0].enabled) {
                const screenStream = await navigator.mediaDevices.getDisplayMedia({ video: true });
                const screenTrack = screenStream.getVideoTracks()[0];
                
                // Substituir track de vídeo
                const sender = peerConnection.getSenders().find(s => s.track.kind === 'video');
                sender.replaceTrack(screenTrack);
                
                // Parar track anterior
                localStream.getVideoTracks()[0].stop();
                
                // Adicionar evento para quando o usuário parar de compartilhar
                screenTrack.onended = () => {
                    const cameraStream = await navigator.mediaDevices.getUserMedia({ video: true });
                    const cameraTrack = cameraStream.getVideoTracks()[0];
                    sender.replaceTrack(cameraTrack);
                    cameraStream.getTracks().forEach(t => t !== cameraTrack && t.stop());
                };
            }
        } catch (error) {
            console.error('Erro ao compartilhar tela:', error);
        }
    }

    // Funções auxiliares
    function markMessagesAsRead(userId) {
        fetch(`api/mark_messages_read.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ sender_id: userId })
        });
        
        updateUnreadCount(userId, 0);
    }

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
        
        // Atualizar contador total
        const totalUnread = Array.from(document.querySelectorAll('.unread-count'))
            .reduce((sum, el) => sum + parseInt(el.textContent), 0);
        
        elements.chatNotification.textContent = totalUnread;
        elements.chatNotification.style.display = totalUnread > 0 ? 'block' : 'none';
    }

    function updateUserStatus(userId, status) {
        const contact = document.querySelector(`.contact[data-userid="${userId}"]`);
        if (contact) {
            contact.classList.toggle('online', status === 'online');
            contact.classList.toggle('offline', status === 'offline');
        }
    }

    function showNotification(sender, message) {
        if (Notification.permission === 'granted') {
            new Notification(`Nova mensagem de ${sender}`, {
                body: message.length > 50 ? message.substring(0, 50) + '...' : message,
                icon: 'img/notification-icon.png'
            });
        }
    }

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

    // Solicitar permissão para notificações
    if ('Notification' in window && Notification.permission !== 'denied') {
        Notification.requestPermission();
    }
});