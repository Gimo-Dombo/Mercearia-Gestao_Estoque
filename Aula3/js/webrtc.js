// Configurações WebRTC
const rtcConfig = {
    iceServers: [
        { urls: 'stun:stun.l.google.com:19302' },
        { urls: 'stun:stun1.l.google.com:19302' },
        // Adicione seus próprios servidores TURN/STUN se necessário
    ]
};

// Elementos da DOM para chamadas
const callElements = {
    callContainer: document.getElementById('call-container'),
    localVideo: document.getElementById('local-video'),
    remoteVideo: document.getElementById('remote-video'),
    callControls: document.getElementById('call-controls'),
    btnEndCall: document.getElementById('btn-end-call'),
    btnToggleMute: document.getElementById('btn-toggle-mute'),
    btnToggleVideo: document.getElementById('btn-toggle-video')
};

// Estado da chamada
const callState = {
    peerConnection: null,
    localStream: null,
    remoteStream: null,
    isCaller: false,
    isMuted: false,
    isVideoOff: false,
    currentCallId: null
};

// Inicializar chamada
async function startCall(recipientId, isVideo) {
    try {
        callState.isCaller = true;
        callState.currentCallId = generateCallId();
        
        // Obter stream de mídia local
        const constraints = {
            audio: true,
            video: isVideo ? { width: 1280, height: 720 } : false
        };
        
        callState.localStream = await navigator.mediaDevices.getUserMedia(constraints);
        
        // Configurar elementos de vídeo
        if (isVideo) {
            callElements.localVideo.srcObject = callState.localStream;
            callElements.localVideo.style.display = 'block';
        }
        
        // Criar conexão peer-to-peer
        callState.peerConnection = new RTCPeerConnection(rtcConfig);
        
        // Adicionar stream local à conexão
        callState.localStream.getTracks().forEach(track => {
            callState.peerConnection.addTrack(track, callState.localStream);
        });
        
        // Configurar eventos ICE
        callState.peerConnection.onicecandidate = (event) => {
            if (event.candidate) {
                // Enviar candidato ICE para o destinatário via WebSocket
                sendSignalingMessage({
                    type: 'ice-candidate',
                    callId: callState.currentCallId,
                    candidate: event.candidate,
                    recipientId: recipientId
                });
            }
        };
        
        // Configurar stream remoto
        callState.peerConnection.ontrack = (event) => {
            if (!callElements.remoteVideo.srcObject) {
                callState.remoteStream = new MediaStream();
                callElements.remoteVideo.srcObject = callState.remoteStream;
                callElements.remoteVideo.style.display = 'block';
            }
            event.streams[0].getTracks().forEach(track => {
                callState.remoteStream.addTrack(track);
            });
        };
        
        // Criar oferta
        const offer = await callState.peerConnection.createOffer();
        await callState.peerConnection.setLocalDescription(offer);
        
        // Enviar oferta para o destinatário
        sendSignalingMessage({
            type: 'offer',
            callId: callState.currentCallId,
            offer: offer,
            isVideo: isVideo,
            recipientId: recipientId
        });
        
        // Mostrar interface de chamada
        showCallInterface(isVideo);
        
    } catch (error) {
        console.error('Erro ao iniciar chamada:', error);
        endCall();
        showNotification(`Erro ao iniciar ${isVideo ? 'vídeo chamada' : 'chamada de voz'}`, 'error');
    }
}

// Responder a chamada
async function answerCall(callId, offer, isVideo) {
    try {
        callState.currentCallId = callId;
        
        // Obter stream de mídia local
        const constraints = {
            audio: true,
            video: isVideo ? { width: 1280, height: 720 } : false
        };
        
        callState.localStream = await navigator.mediaDevices.getUserMedia(constraints);
        
        // Configurar elementos de vídeo
        if (isVideo) {
            callElements.localVideo.srcObject = callState.localStream;
            callElements.localVideo.style.display = 'block';
        }
        
        // Criar conexão peer-to-peer
        callState.peerConnection = new RTCPeerConnection(rtcConfig);
        
        // Adicionar stream local à conexão
        callState.localStream.getTracks().forEach(track => {
            callState.peerConnection.addTrack(track, callState.localStream);
        });
        
        // Configurar eventos ICE
        callState.peerConnection.onicecandidate = (event) => {
            if (event.candidate) {
                // Enviar candidato ICE para o chamador via WebSocket
                sendSignalingMessage({
                    type: 'ice-candidate',
                    callId: callState.currentCallId,
                    candidate: event.candidate,
                    recipientId: getCallerId()
                });
            }
        };
        
        // Configurar stream remoto
        callState.peerConnection.ontrack = (event) => {
            if (!callElements.remoteVideo.srcObject) {
                callState.remoteStream = new MediaStream();
                callElements.remoteVideo.srcObject = callState.remoteStream;
                callElements.remoteVideo.style.display = 'block';
            }
            event.streams[0].getTracks().forEach(track => {
                callState.remoteStream.addTrack(track);
            });
        };
        
        // Processar oferta recebida
        await callState.peerConnection.setRemoteDescription(new RTCSessionDescription(offer));
        
        // Criar resposta
        const answer = await callState.peerConnection.createAnswer();
        await callState.peerConnection.setLocalDescription(answer);
        
        // Enviar resposta para o chamador
        sendSignalingMessage({
            type: 'answer',
            callId: callState.currentCallId,
            answer: answer,
            recipientId: getCallerId()
        });
        
        // Mostrar interface de chamada
        showCallInterface(isVideo);
        
    } catch (error) {
        console.error('Erro ao responder chamada:', error);
        endCall();
        showNotification(`Erro ao responder ${isVideo ? 'vídeo chamada' : 'chamada de voz'}`, 'error');
    }
}

// Processar mensagens de sinalização
function handleSignalingMessage(message) {
    if (!callState.peerConnection) return;
    
    switch (message.type) {
        case 'offer':
            // Processar oferta (para o receptor)
            if (!callState.isCaller) {
                answerCall(message.callId, message.offer, message.isVideo);
            }
            break;
            
        case 'answer':
            // Processar resposta (para o chamador)
            if (callState.isCaller) {
                callState.peerConnection.setRemoteDescription(new RTCSessionDescription(message.answer));
            }
            break;
            
        case 'ice-candidate':
            // Adicionar candidato ICE
            if (callState.peerConnection.remoteDescription) {
                callState.peerConnection.addIceCandidate(new RTCIceCandidate(message.candidate));
            }
            break;
            
        case 'end-call':
            // Chamada encerrada pelo outro participante
            endCall();
            showNotification('Chamada encerrada', 'info');
            break;
    }
}

// Encerrar chamada
function endCall() {
    // Enviar mensagem de encerramento se for o iniciador
    if (callState.isCaller && callState.currentCallId) {
        sendSignalingMessage({
            type: 'end-call',
            callId: callState.currentCallId,
            recipientId: getRecipientId()
        });
    }
    
    // Encerrar streams
    if (callState.localStream) {
        callState.localStream.getTracks().forEach(track => track.stop());
    }
    
    if (callState.remoteStream) {
        callState.remoteStream.getTracks().forEach(track => track.stop());
    }
    
    // Fechar conexão peer-to-peer
    if (callState.peerConnection) {
        callState.peerConnection.close();
    }
    
    // Limpar elementos de vídeo
    callElements.localVideo.srcObject = null;
    callElements.remoteVideo.srcObject = null;
    
    // Esconder interface de chamada
    hideCallInterface();
    
    // Resetar estado
    callState.peerConnection = null;
    callState.localStream = null;
    callState.remoteStream = null;
    callState.isCaller = false;
    callState.isMuted = false;
    callState.isVideoOff = false;
    callState.currentCallId = null;
}

// Alternar mudo
function toggleMute() {
    if (!callState.localStream) return;
    
    callState.isMuted = !callState.isMuted;
    callState.localStream.getAudioTracks().forEach(track => {
        track.enabled = !callState.isMuted;
    });
    
    callElements.btnToggleMute.innerHTML = callState.isMuted ? 
        '<i class="fas fa-microphone-slash"></i>' : 
        '<i class="fas fa-microphone"></i>';
}

// Alternar vídeo
function toggleVideo() {
    if (!callState.localStream) return;
    
    callState.isVideoOff = !callState.isVideoOff;
    callState.localStream.getVideoTracks().forEach(track => {
        track.enabled = !callState.isVideoOff;
    });
    
    callElements.btnToggleVideo.innerHTML = callState.isVideoOff ? 
        '<i class="fas fa-video-slash"></i>' : 
        '<i class="fas fa-video"></i>';
    
    callElements.localVideo.style.display = callState.isVideoOff ? 'none' : 'block';
}

// Mostrar interface de chamada
function showCallInterface(isVideo) {
    callElements.callContainer.style.display = 'flex';
    callElements.remoteVideo.style.display = isVideo ? 'block' : 'none';
    
    // Configurar controles
    callElements.btnToggleMute.innerHTML = '<i class="fas fa-microphone"></i>';
    callElements.btnToggleVideo.innerHTML = isVideo ? '<i class="fas fa-video"></i>' : '<i class="fas fa-video-slash"></i>';
    callElements.btnToggleVideo.style.display = isVideo ? 'block' : 'none';
    
    // Adicionar eventos
    callElements.btnEndCall.onclick = endCall;
    callElements.btnToggleMute.onclick = toggleMute;
    callElements.btnToggleVideo.onclick = toggleVideo;
}

// Esconder interface de chamada
function hideCallInterface() {
    callElements.callContainer.style.display = 'none';
}

// Funções auxiliares
function generateCallId() {
    return Math.random().toString(36).substring(2, 15) + Math.random().toString(36).substring(2, 15);
}

function sendSignalingMessage(message) {
    if (state.socket && state.socket.readyState === WebSocket.OPEN) {
        state.socket.send(JSON.stringify(message));
    }
}

function getCallerId() {
    // Implementação depende da sua lógica de chamadas
    return null;
}

function getRecipientId() {
    // Implementação depende da sua lógica de chamadas
    return null;
}

// Exportar funções para uso no chat.js
window.startVoiceCall = (recipientId) => startCall(recipientId, false);
window.startVideoCall = (recipientId) => startCall(recipientId, true);
window.handleSignalingMessage = handleSignalingMessage;