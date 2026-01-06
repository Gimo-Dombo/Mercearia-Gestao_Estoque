// scripts/live.js - Sistema de Live Streaming

class LiveStreamSystem {
    constructor() {
        this.currentStream = null;
        this.chatSocket = null;
        this.streamInterval = null;
        this.init();
    }
    
    init() {
        this.setupEventListeners();
        this.loadActiveStreams();
        this.setupLiveNotifications();
    }
    
    setupEventListeners() {
        // Botão para assistir live
        $(document).on('click', '.watch-stream-btn', (e) => {
            const streamId = $(e.currentTarget).data('stream');
            this.watchStream(streamId);
        });
        
        // Botão para fechar player
        $('#closePlayer').click(() => {
            this.closeStreamPlayer();
        });
        
        // Botão para enviar mensagem no chat
        $('#sendMessageBtn').click(() => {
            this.sendChatMessage();
        });
        
        $('#chatInput').on('keypress', (e) => {
            if (e.which === 13) {
                this.sendChatMessage();
            }
        });
        
        // Botão para seguir streamer
        $('#followBtn').click(() => {
            this.followStreamer();
        });
        
        // Botão para compartilhar stream
        $('#shareStreamBtn').click(() => {
            this.shareStream();
        });
        
        // Botão para iniciar live (vendedores)
        $('#startLiveBtn').click((e) => {
            e.preventDefault();
            this.startLiveStream();
        });
    }
    
    async loadActiveStreams() {
        try {
            const response = await Utils.apiRequest('live/streams.php');
            if (response.success) {
                this.displayStreams(response.streams);
                this.updateLiveIndicator(response.streams.length > 0);
            }
        } catch (error) {
            console.error('Erro ao carregar streams:', error);
        }
    }
    
    displayStreams(streams) {
        const container = $('#streamsContainer');
        
        if (streams.length === 0) {
            container.html(`
                <div class="no-streams">
                    <i class="fas fa-video-slash"></i>
                    <p>Nenhuma live no momento</p>
                </div>
            `);
            return;
        }
        
        let html = '';
        streams.forEach(stream => {
            html += `
                <div class="stream-card" data-stream="${stream.id}">
                    <div class="stream-thumbnail">
                        <img src="${stream.thumbnail}" alt="${stream.title}">
                        <span class="live-badge">LIVE</span>
                        <div class="viewer-count">
                            <i class="fas fa-eye"></i> ${stream.viewers}
                        </div>
                    </div>
                    <div class="stream-info">
                        <div class="streamer-info">
                            <img src="${stream.avatar}" alt="${stream.streamer_name}">
                            <div>
                                <h4 class="stream-title">${stream.title}</h4>
                                <p class="streamer-name">${stream.streamer_name}</p>
                            </div>
                        </div>
                        <div class="stream-stats">
                            <span><i class="fas fa-shopping-bag"></i> ${stream.products_count} produtos</span>
                            <span><i class="fas fa-comments"></i> ${stream.chat_messages}</span>
                        </div>
                        <button class="btn-primary watch-stream-btn" data-stream="${stream.id}">
                            Assistir
                        </button>
                    </div>
                </div>
            `;
        });
        
        container.html(html);
    }
    
    async watchStream(streamId) {
        try {
            const response = await Utils.apiRequest(`live/stream.php?id=${streamId}`);
            if (response.success) {
                this.currentStream = response.stream;
                this.openStreamPlayer();
                this.connectToChat();
                this.updateViewerCount();
            }
        } catch (error) {
            Utils.showToast('Erro ao carregar stream', 'error');
        }
    }
    
    openStreamPlayer() {
        if (!this.currentStream) return;
        
        // Atualizar informações do player
        $('#streamTitle').text(this.currentStream.title);
        $('#streamerName').text(this.currentStream.streamer_name);
        $('#streamerAvatar').attr('src', this.currentStream.avatar);
        $('#streamerViewers').text(`${this.currentStream.viewers} espectadores`);
        
        // Configurar botão de seguir
        const followBtn = $('#followBtn');
        if (this.currentStream.is_following) {
            followBtn.html('<i class="fas fa-check"></i> Seguindo');
            followBtn.removeClass('btn-outline').addClass('btn-primary');
        } else {
            followBtn.html('Seguir');
            followBtn.removeClass('btn-primary').addClass('btn-outline');
        }
        
        // Carregar produtos da live
        this.loadStreamProducts();
        
        // Mostrar player
        $('#livePlayer').fadeIn();
        
        // Iniciar atualização de contagem de espectadores
        this.startViewerCountUpdate();
    }
    
    closeStreamPlayer() {
        $('#livePlayer').fadeOut();
        
        // Desconectar do chat
        this.disconnectFromChat();
        
        // Parar atualização de espectadores
        this.stopViewerCountUpdate();
        
        // Limpar stream atual
        this.currentStream = null;
    }
    
    connectToChat() {
        if (!this.currentStream) return;
        
        // Em produção, usar WebSocket real
        // Aqui é uma simulação
        
        this.chatSocket = {
            send: (message) => {
                console.log('Chat message sent:', message);
                // Em produção, enviar via WebSocket
            },
            close: () => {
                console.log('Chat disconnected');
            }
        };
        
        // Simular mensagens do chat
        this.simulateChatMessages();
    }
    
    disconnectFromChat() {
        if (this.chatSocket) {
            this.chatSocket.close();
            this.chatSocket = null;
        }
    }
    
    simulateChatMessages() {
        const messages = [
            "Bem-vindo à live!",
            "Produtos incríveis hoje!",
            "Alguém já comprou esse produto?",
            "Qual o material da camisa?",
            "Tem em outras cores?",
            "Frete grátis?",
            "Quando chega o estoque?",
            "Ótima qualidade!",
            "Preço especial hoje!",
            "Vou comprar agora!"
        ];
        
        const users = ["João", "Maria", "Pedro", "Ana", "Carlos", "Sofia", "Miguel", "Laura"];
        
        // Adicionar algumas mensagens iniciais
        for (let i = 0; i < 5; i++) {
            setTimeout(() => {
                this.addChatMessage(
                    users[Math.floor(Math.random() * users.length)],
                    messages[Math.floor(Math.random() * messages.length)]
                );
            }, i * 1000);
        }
        
        // Continuar adicionando mensagens aleatórias
        this.chatInterval = setInterval(() => {
            if (Math.random() > 0.7) { // 30% de chance de nova mensagem
                this.addChatMessage(
                    users[Math.floor(Math.random() * users.length)],
                    messages[Math.floor(Math.random() * messages.length)]
                );
            }
        }, 3000);
    }
    
    addChatMessage(user, message) {
        const chatMessages = $('#chatMessages');
        const messageElement = `
            <div class="chat-message">
                <div class="message-user">
                    <strong>${user}:</strong>
                </div>
                <div class="message-content">
                    ${message}
                </div>
                <div class="message-time">
                    ${new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })}
                </div>
            </div>
        `;
        
        chatMessages.append(messageElement);
        
        // Rolar para a última mensagem
        chatMessages.scrollTop(chatMessages[0].scrollHeight);
        
        // Atualizar contador de mensagens
        const currentCount = parseInt($('.online-count').text().match(/\d+/)[0]);
        $('.online-count').text(`${currentCount + 1} online`);
    }
    
    async sendChatMessage() {
        const input = $('#chatInput');
        const message = input.val().trim();
        
        if (!message) return;
        
        if (!Utils.isAuthenticated()) {
            Utils.showToast('Faça login para participar do chat', 'warning');
            return;
        }
        
        try {
            const response = await Utils.apiRequest('live/chat.php', 'POST', {
                stream_id: this.currentStream.id,
                message: message
            });
            
            if (response.success) {
                const user = Utils.getUserData();
                this.addChatMessage(user.name, message);
                input.val('');
            }
        } catch (error) {
            Utils.showToast('Erro ao enviar mensagem', 'error');
        }
    }
    
    async followStreamer() {
        if (!Utils.isAuthenticated()) {
            Utils.showToast('Faça login para seguir o streamer', 'warning');
            return;
        }
        
        const isFollowing = this.currentStream.is_following;
        const endpoint = isFollowing ? 'unfollow.php' : 'follow.php';
        
        try {
            const response = await Utils.apiRequest(`live/${endpoint}`, 'POST', {
                streamer_id: this.currentStream.streamer_id
            });
            
            if (response.success) {
                this.currentStream.is_following = !isFollowing;
                
                const followBtn = $('#followBtn');
                if (this.currentStream.is_following) {
                    followBtn.html('<i class="fas fa-check"></i> Seguindo');
                    followBtn.removeClass('btn-outline').addClass('btn-primary');
                    Utils.showToast('Streamer seguido com sucesso!', 'success');
                } else {
                    followBtn.html('Seguir');
                    followBtn.removeClass('btn-primary').addClass('btn-outline');
                    Utils.showToast('Deixou de seguir o streamer', 'info');
                }
            }
        } catch (error) {
            Utils.showToast('Erro ao atualizar seguimento', 'error');
        }
    }
    
    async shareStream() {
        if (!navigator.share) {
            // Fallback para copiar link
            const url = window.location.origin + '/live.php?id=' + this.currentStream.id;
            navigator.clipboard.writeText(url).then(() => {
                Utils.showToast('Link copiado para a área de transferência!', 'success');
            });
            return;
        }
        
        try {
            await navigator.share({
                title: this.currentStream.title,
                text: 'Assista a esta live no FashionHub!',
                url: window.location.origin + '/live.php?id=' + this.currentStream.id
            });
        } catch (error) {
            console.log('Erro ao compartilhar:', error);
        }
    }
    
    async loadStreamProducts() {
        if (!this.currentStream) return;
        
        try {
            const response = await Utils.apiRequest(`live/products.php?stream_id=${this.currentStream.id}`);
            if (response.success) {
                this.displayStreamProducts(response.products);
            }
        } catch (error) {
            console.error('Erro ao carregar produtos da live:', error);
        }
    }
    
    displayStreamProducts(products) {
        const container = $('#liveProductsCarousel');
        
        if (products.length === 0) {
            container.html('<p>Nenhum produto nesta live</p>');
            return;
        }
        
        let html = '';
        products.forEach(product => {
            html += `
                <div class="stream-product-card">
                    <div class="product-image">
                        <img src="${product.image_url}" alt="${product.name}">
                    </div>
                    <div class="product-info">
                        <h5>${product.name}</h5>
                        <div class="product-price">
                            ${Utils.formatPrice(product.discount_price || product.price)}
                        </div>
                        <button class="btn-small add-to-cart-from-stream" 
                                data-product="${product.id}">
                            <i class="fas fa-shopping-cart"></i>
                        </button>
                    </div>
                </div>
            `;
        });
        
        container.html(html);
        
        // Configurar carrossel
        if (typeof Swiper !== 'undefined') {
            new Swiper('#liveProductsCarousel', {
                slidesPerView: 'auto',
                spaceBetween: 10,
                freeMode: true
            });
        }
    }
    
    startViewerCountUpdate() {
        this.streamInterval = setInterval(() => {
            this.updateViewerCount();
        }, 10000); // Atualizar a cada 10 segundos
    }
    
    stopViewerCountUpdate() {
        if (this.streamInterval) {
            clearInterval(this.streamInterval);
            this.streamInterval = null;
        }
    }
    
    async updateViewerCount() {
        if (!this.currentStream) return;
        
        try {
            const response = await Utils.apiRequest(`live/viewers.php?stream_id=${this.currentStream.id}`);
            if (response.success) {
                this.currentStream.viewers = response.viewers;
                $('#streamerViewers').text(`${response.viewers} espectadores`);
                $('.online-count').text(`${response.viewers} online`);
            }
        } catch (error) {
            console.error('Erro ao atualizar contagem de espectadores:', error);
        }
    }
    
    updateLiveIndicator(hasActiveStreams) {
        const liveDot = $('.live-dot');
        if (hasActiveStreams) {
            liveDot.show();
        } else {
            liveDot.hide();
        }
    }
    
    async startLiveStream() {
        if (!Utils.isAuthenticated()) {
            Utils.showToast('Faça login para iniciar uma live', 'warning');
            return;
        }
        
        if (!Utils.isSeller()) {
            Utils.showToast('Apenas vendedores podem iniciar lives', 'warning');
            return;
        }
        
        // Verificar se o vendedor tem permissão para fazer lives
        try {
            const response = await Utils.apiRequest('live/check-permission.php');
            
            if (response.success) {
                if (response.can_stream) {
                    window.location.href = 'vendor/live/create.php';
                } else {
                    Utils.showToast(response.message, 'warning');
                }
            }
        } catch (error) {
            Utils.showToast('Erro ao verificar permissão', 'error');
        }
    }
    
    // Eventos do produto na live
    $(document).on('click', '.add-to-cart-from-stream', (e) => {
        e.preventDefault();
        const productId = $(e.currentTarget).data('product');
        this.addProductFromStream(productId);
    });
    
    async addProductFromStream(productId) {
        try {
            const response = await Utils.apiRequest('cart/add.php', 'POST', {
                product_id: productId,
                quantity: 1
            });
            
            if (response.success) {
                Utils.showToast('Produto adicionado ao carrinho!', 'success');
                
                // Atualizar contador do carrinho
                const count = parseInt($('#cartCount').text()) + 1;
                $('#cartCount').text(count).addClass('has-items');
            }
        } catch (error) {
            Utils.showToast('Erro ao adicionar produto', 'error');
        }
    }
    
    // Notificações de live
    setupLiveNotifications() {
        if (!('Notification' in window)) {
            console.log('Este navegador não suporta notificações desktop');
            return;
        }
        
        if (Notification.permission === 'granted') {
            this.scheduleLiveNotifications();
        } else if (Notification.permission !== 'denied') {
            Notification.requestPermission().then(permission => {
                if (permission === 'granted') {
                    this.scheduleLiveNotifications();
                }
            });
        }
    }
    
    async scheduleLiveNotifications() {
        // Verificar lives programadas
        try {
            const response = await Utils.apiRequest('live/scheduled.php');
            if (response.success && response.streams.length > 0) {
                response.streams.forEach(stream => {
                    const streamTime = new Date(stream.scheduled_time);
                    const now = new Date();
                    const timeUntilStream = streamTime - now;
                    
                    if (timeUntilStream > 0 && timeUntilStream <= 3600000) { // 1 hora antes
                        setTimeout(() => {
                            this.showLiveNotification(stream);
                        }, timeUntilStream - 1800000); // 30 minutos antes
                    }
                });
            }
        } catch (error) {
            console.error('Erro ao agendar notificações:', error);
        }
    }
    
    showLiveNotification(stream) {
        const notification = new Notification('Live do FashionHub', {
            body: `${stream.title} começa em 30 minutos!`,
            icon: stream.avatar
        });
        
        notification.onclick = () => {
            window.focus();
            this.watchStream(stream.id);
            notification.close();
        };
    }
    
    // Recursos avançados
    setupStreamQualitySelector() {
        // Em produção, implementar seleção de qualidade
        $('#streamQuality').change((e) => {
            const quality = $(e.target).val();
            this.changeStreamQuality(quality);
        });
    }
    
    changeStreamQuality(quality) {
        // Implementar mudança de qualidade do stream
        console.log('Mudando qualidade para:', quality);
    }
    
    setupStreamRecording() {
        // Em produção, implementar gravação de streams
        $('#recordStreamBtn').click(() => {
            this.toggleStreamRecording();
        });
    }
    
    toggleStreamRecording() {
        // Implementar gravação de stream
        console.log('Alternando gravação do stream');
    }
    
    setupModerationTools() {
        // Em produção, implementar ferramentas de moderação
        if (this.currentStream && this.currentStream.is_moderator) {
            this.showModerationTools();
        }
    }
    
    showModerationTools() {
        // Mostrar ferramentas de moderação para moderadores
        const chatInput = $('#chatInput');
        chatInput.after(`
            <div class="moderation-tools">
                <button class="btn-small" id="clearChatBtn">Limpar Chat</button>
                <button class="btn-small" id="timeoutUserBtn">Timeout</button>
                <button class="btn-small" id="banUserBtn">Banir</button>
            </div>
        `);
    }
    
    // Estatísticas em tempo real
    setupRealTimeStats() {
        this.statsInterval = setInterval(() => {
            this.updateRealTimeStats();
        }, 5000);
    }
    
    async updateRealTimeStats() {
        if (!this.currentStream) return;
        
        try {
            const response = await Utils.apiRequest(`live/stats.php?stream_id=${this.currentStream.id}`);
            if (response.success) {
                this.displayRealTimeStats(response.stats);
            }
        } catch (error) {
            console.error('Erro ao atualizar estatísticas:', error);
        }
    }
    
    displayRealTimeStats(stats) {
        // Atualizar estatísticas em tempo real
        $('#totalViewers').text(stats.total_viewers);
        $('#peakViewers').text(stats.peak_viewers);
        $('#chatRate').text(stats.chat_messages_per_minute + '/min');
        $('#productClicks').text(stats.product_clicks);
        $('#conversionRate').text(stats.conversion_rate + '%');
    }
}

// Inicializar sistema de live streaming
$(document).ready(function() {
    window.liveStreamSystem = new LiveStreamSystem();
});