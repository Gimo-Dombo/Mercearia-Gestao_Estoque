class WebRTCManager {
    constructor() {
        this.peerConnection = null;
        this.localStream = null;
        this.remoteStream = null;
        this.configuration = {
            iceServers: [
                { urls: 'stun:stun.l.google.com:19302' },
                // Você pode adicionar mais servidores ICE/TURN aqui
            ]
        };
    }

    async startLocalStream(videoElementId) {
        try {
            this.localStream = await navigator.mediaDevices.getUserMedia({
                video: true,
                audio: true
            });
            
            const videoElement = document.getElementById(videoElementId);
            if (videoElement) {
                videoElement.srcObject = this.localStream;
            }
            
            return this.localStream;
        } catch (error) {
            console.error('Error accessing media devices:', error);
            throw error;
        }
    }

    async createPeerConnection() {
        this.peerConnection = new RTCPeerConnection(this.configuration);
        
        // Add local stream to connection
        if (this.localStream) {
            this.localStream.getTracks().forEach(track => {
                this.peerConnection.addTrack(track, this.localStream);
            });
        }
        
        // Set up remote stream
        this.remoteStream = new MediaStream();
        this.peerConnection.ontrack = event => {
            event.streams[0].getTracks().forEach(track => {
                this.remoteStream.addTrack(track);
            });
        };
        
        // ICE candidate handling
        this.peerConnection.onicecandidate = event => {
            if (event.candidate) {
                // Envie o candidato ICE para o peer remoto via seu canal de sinalização
                console.log('New ICE candidate:', event.candidate);
            }
        };
        
        return this.peerConnection;
    }

    async createOffer() {
        if (!this.peerConnection) {
            await this.createPeerConnection();
        }
        
        const offer = await this.peerConnection.createOffer();
        await this.peerConnection.setLocalDescription(offer);
        
        return offer;
    }

    async createAnswer() {
        if (!this.peerConnection) {
            await this.createPeerConnection();
        }
        
        const answer = await this.peerConnection.createAnswer();
        await this.peerConnection.setLocalDescription(answer);
        
        return answer;
    }

    async setRemoteDescription(description) {
        if (!this.peerConnection) {
            await this.createPeerConnection();
        }
        
        await this.peerConnection.setRemoteDescription(
            new RTCSessionDescription(description)
        );
    }

    async addICECandidate(candidate) {
        if (!this.peerConnection) {
            await this.createPeerConnection();
        }
        
        await this.peerConnection.addIceCandidate(
            new RTCIceCandidate(candidate)
        );
    }

    endCall() {
        if (this.peerConnection) {
            this.peerConnection.close();
            this.peerConnection = null;
        }
        
        if (this.localStream) {
            this.localStream.getTracks().forEach(track => track.stop());
            this.localStream = null;
        }
    }

    toggleVideo(enabled) {
        if (this.localStream) {
            const videoTrack = this.localStream.getVideoTracks()[0];
            if (videoTrack) {
                videoTrack.enabled = enabled;
            }
        }
    }

    toggleAudio(enabled) {
        if (this.localStream) {
            const audioTrack = this.localStream.getAudioTracks()[0];
            if (audioTrack) {
                audioTrack.enabled = enabled;
            }
        }
    }
}

// Exemplo de uso:
// const webrtc = new WebRTCManager();
// await webrtc.startLocalStream('local-video');
// const offer = await webrtc.createOffer();
// // Envie a oferta para o peer remoto via seu canal de sinalização