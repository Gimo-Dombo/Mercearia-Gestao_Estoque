// scripts/live.js
$(document).ready(function() {
    // Sistema de Live Streaming
    let currentStream = null;
    let chatSocket = null;
    let peerConnection = null;
    let localStream = null;

    // Inicializar sistema de lives
    function initLiveSystem() {
        setupWebSocket();
        setupMediaDevices();
    }

    // Configurar WebSocket para chat
    function setupWebSocket() {
        // Em produção, use um servidor WebSocket real
        // Esta é uma simulação para demonstração
        console.log("WebSocket configurado para chat em tempo real");
        
        // Simulação de mensagens recebidas
        setInterval(() => {
            if ($('#livePlayer').is(':visible') && Math.random() > 0.7) {
                const users = ['Maria', 'João', 'Ana', 'Carlos', 'Sofia', 'Pedro'];
                const messages = [
                    'Adorei esse produto!',
                    'Tem em outras cores?',
                    'Qual o material?',
                    'Pode mostrar melhor?',
                    'Como funciona o frete?',
                    'Tem desconto para mais unidades?',
                    'Excelente qualidade!',
                    'Quando chega o novo estoque?'
                ];
                
                const randomUser = users[Math.floor(Math.random() * users.length)];
                const randomMessage = messages[Math.floor(Math.random() * messages.length)];
                
                addChatMessage(randomUser, randomMessage, false);
            }
        }, 5000);
    }

    // Configurar dispositivos de mídia
    function setupMediaDevices() {
        // Verificar se o navegador suporta acesso à câmera
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            console.warn('Acesso à câmera não suportado');
            return;
        }
    }

    // Iniciar uma live
    function startLiveStream() {
        if (!appState.isLoggedIn) {
            showNotification('Por favor, faça login para iniciar uma live.', 'warning');
            $('#authModal').fadeIn();
            return;
        }

        if (!appState.currentUser.isSeller) {
            showNotification('Apenas vendedores podem iniciar lives.', 'warning');
            return;
        }

        // Solicitar permissão para câmera e microfone
        navigator.mediaDevices.getUserMedia({ 
            video: true, 
            audio: true 
        })
        .then(stream => {
            localStream = stream;
            showLiveSetupModal(stream);
        })
        .catch(error => {
            console.error('Erro ao acessar dispositivos de mídia:', error);
            showNotification('Erro ao acessar câmera/microfone. Verifique as permissões.', 'error');
        });
    }

    // Mostrar modal de configuração de live
    function showLiveSetupModal(stream) {
        const modalHTML = `
            <div id="liveSetupModal" class="modal">
                <div class="modal-content" style="max-width: 700px;">
                    <span class="close-modal">&times;</span>
                    <h2>Configurar Live</h2>
                    
                    <div class="live-setup-container">
                        <div class="video-preview">
                            <video id="previewVideo" autoplay muted></video>
                        </div>
                        
                        <div class="live-settings">
                            <div class="form-group">
                                <label for="liveTitle">Título da Live</label>
                                <input type="text" id="liveTitle" placeholder="Ex: Lançamento Nova Coleção" value="Minha Live de Vendas">
                            </div>
                            
                            <div class="form-group">
                                <label for="liveCategory">Categoria</label>
                                <select id="liveCategory">
                                    <option value="fashion">Moda</option>
                                    <option value="beauty">Beleza</option>
                                    <option value="accessories">Acessórios</option>
                                    <option value="shoes">Calçados</option>
                                    <option value="other">Outros</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="liveDescription">Descrição</label>
                                <textarea id="liveDescription" rows="3" placeholder="Descreva o que você vai mostrar na live..."></textarea>
                            </div>
                            
                            <div class="form-group">
                                <label>Dispositivos</label>
                                <div class="device-controls">
                                    <button id="toggleVideo" class="btn-small btn-primary">
                                        <i class="fas fa-video"></i> Câmera Ligada
                                    </button>
                                    <button id="toggleAudio" class="btn-small btn-primary">
                                        <i class="fas fa-microphone"></i> Áudio Ligado
                                    </button>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label>Produtos em Destaque</label>
                                <div id="liveProductsList" class="products-list">
                                    <!-- Produtos serão adicionados aqui -->
                                </div>
                                <button id="addProductBtn" class="btn-small btn-outline">
                                    <i class="fas fa-plus"></i> Adicionar Produto
                                </button>
                            </div>
                            
                            <div class="form-actions">
                                <button id="startBroadcastBtn" class="btn-primary">
                                    <i class="fas fa-play-circle"></i> Iniciar Transmissão
                                </button>
                                <button id="cancelLiveBtn" class="btn-outline">Cancelar</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        `;

        $('body').append(modalHTML);
        
        // Configurar preview do vídeo
        const previewVideo = document.getElementById('previewVideo');
        previewVideo.srcObject = stream;
        
        // Mostrar modal
        $('#liveSetupModal').fadeIn();
        
        // Configurar eventos
        setupLiveModalEvents(stream);
    }

    // Configurar eventos do modal de live
    function setupLiveModalEvents(stream) {
        $('#liveSetupModal .close-modal, #cancelLiveBtn').click(function() {
            stopLocalStream();
            $('#liveSetupModal').remove();
        });

        // Toggle vídeo
        $('#toggleVideo').click(function() {
            const videoTrack = stream.getVideoTracks()[0];
            if (videoTrack) {
                videoTrack.enabled = !videoTrack.enabled;
                $(this).toggleClass('btn-primary btn-outline');
                $(this).html(videoTrack.enabled ? 
                    '<i class="fas fa-video"></i> Câmera Ligada' : 
                    '<i class="fas fa-video-slash"></i> Câmera Desligada');
            }
        });

        // Toggle áudio
        $('#toggleAudio').click(function() {
            const audioTrack = stream.getAudioTracks()[0];
            if (audioTrack) {
                audioTrack.enabled = !audioTrack.enabled;
                $(this).toggleClass('btn-primary btn-outline');
                $(this).html(audioTrack.enabled ? 
                    '<i class="fas fa-microphone"></i> Áudio Ligado' : 
                    '<i class="fas fa-microphone-slash"></i> Áudio Desligado');
            }
        });

        // Adicionar produto
        $('#addProductBtn').click(function() {
            showProductSelectionModal();
        });

        // Iniciar transmissão
        $('#startBroadcastBtn').click(function() {
            const title = $('#liveTitle').val();
            const category = $('#liveCategory').val();
            const description = $('#liveDescription').val();
            
            if (!title.trim()) {
                showNotification('Por favor, insira um título para a live.', 'warning');
                return;
            }
            
            startBroadcast(title, category, description, stream);
        });
    }

    // Parar stream local
    function stopLocalStream() {
        if (localStream) {
            localStream.getTracks().forEach(track => track.stop());
            localStream = null;
        }
    }

    // Mostrar modal de seleção de produtos
    function showProductSelectionModal() {
        // Em produção, buscar produtos do vendedor via API
        const sellerProducts = sampleProducts.slice(0, 4);
        
        let productsHTML = '';
        sellerProducts.forEach(product => {
            productsHTML += `
                <div class="product-select-item" data-id="${product.id}">
                    <img src="${product.image}" alt="${product.name}">
                    <div>
                        <h4>${product.name}</h4>
                        <p>${product.price.toFixed(2)} Kz</p>
                    </div>
                    <button class="btn-small btn-primary add-to-live">Adicionar</button>
                </div>
            `;
        });
        
        const modalHTML = `
            <div id="productSelectModal" class="modal">
                <div class="modal-content" style="max-width: 600px;">
                    <span class="close-modal">&times;</span>
                    <h2>Selecionar Produtos para a Live</h2>
                    <div class="product-select-grid">
                        ${productsHTML}
                    </div>
                </div>
            </div>
        `;
        
        $('body').append(modalHTML);
        $('#productSelectModal').fadeIn();
        
        // Configurar eventos
        $('#productSelectModal .close-modal').click(function() {
            $('#productSelectModal').remove();
        });
        
        $('.add-to-live').click(function() {
            const productId = $(this).closest('.product-select-item').data('id');
            const product = sampleProducts.find(p => p.id === productId);
            
            if (product) {
                addProductToLive(product);
                $('#productSelectModal').remove();
            }
        });
    }

    // Adicionar produto à live
    function addProductToLive(product) {
        const productHTML = `
            <div class="live-product-item" data-id="${product.id}">
                <img src="${product.image}" alt="${product.name}">
                <div>
                    <h4>${product.name}</h4>
                    <p>${product.price.toFixed(2)} Kz</p>
                </div>
                <button class="btn-small btn-outline remove-product">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        `;
        
        $('#liveProductsList').append(productHTML);
        
        // Evento para remover produto
        $('.remove-product').off('click').on('click', function() {
            $(this).closest('.live-product-item').remove();
        });
    }

    // Iniciar transmissão
    function startBroadcast(title, category, description, stream) {
        // Em produção, enviaria para servidor de streaming
        // Aqui é uma simulação
        
        const liveStream = {
            id: Date.now(),
            title: title,
            streamer: appState.currentUser.name,
            category: category,
            description: description,
            viewers: 0,
            products: [],
            startTime: new Date()
        };
        
        currentStream = liveStream;
        
        // Fechar modal de setup
        $('#liveSetupModal').remove();
        
        // Mostrar interface de transmissão
        showBroadcastInterface(stream);
        
        // Adicionar à lista de streams ativas
        addToActiveStreams(liveStream);
        
        showNotification('Live iniciada com sucesso!', 'success');
    }

    // Mostrar interface de transmissão
    function showBroadcastInterface(stream) {
        const broadcastHTML = `
            <div id="broadcastInterface" class="modal" style="background: #1a1a1a;">
                <div class="broadcast-container">
                    <div class="broadcast-header">
                        <h3><i class="fas fa-circle" style="color: #ff0000;"></i> TRANSMITINDO AO VIVO</h3>
                        <div class="broadcast-stats">
                            <span id="viewerCount">0</span> espectadores
                            <span id="streamDuration">00:00:00</span>
                        </div>
                    </div>
                    
                    <div class="broadcast-content">
                        <div class="broadcast-video">
                            <video id="broadcastVideo" autoplay muted></video>
                            <div class="broadcast-overlay">
                                <div class="stream-info">
                                    <h2 id="broadcastTitle">${currentStream.title}</h2>
                                    <p id="broadcastStreamer">${currentStream.streamer}</p>
                                </div>
                            </div>
                        </div>
                        
                        <div class="broadcast-sidebar">
                            <div class="sidebar-section">
                                <h4><i class="fas fa-comments"></i> Chat</h4>
                                <div class="chat-container">
                                    <div class="chat-messages" id="broadcastChat"></div>
                                    <div class="chat-input">
                                        <input type="text" id="broadcastChatInput" placeholder="Digite uma mensagem...">
                                        <button id="sendBroadcastMessage"><i class="fas fa-paper-plane"></i></button>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="sidebar-section">
                                <h4><i class="fas fa-shopping-cart"></i> Produtos</h4>
                                <div class="broadcast-products" id="broadcastProducts">
                                    <!-- Produtos em destaque -->
                                </div>
                                <button id="showProductModal" class="btn-small btn-outline">
                                    <i class="fas fa-plus"></i> Adicionar Produto
                                </button>
                            </div>
                            
                            <div class="sidebar-section">
                                <h4><i class="fas fa-cog"></i> Controles</h4>
                                <div class="broadcast-controls">
                                    <button id="toggleBroadcastVideo" class="btn-control btn-primary">
                                        <i class="fas fa-video"></i>
                                    </button>
                                    <button id="toggleBroadcastAudio" class="btn-control btn-primary">
                                        <i class="fas fa-microphone"></i>
                                    </button>
                                    <button id="shareScreenBtn" class="btn-control btn-outline">
                                        <i class="fas fa-desktop"></i>
                                    </button>
                                    <button id="endBroadcastBtn" class="btn-control btn-danger">
                                        <i class="fas fa-stop"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        `;
        
        $('body').append(broadcastHTML);
        
        // Configurar vídeo de transmissão
        const broadcastVideo = document.getElementById('broadcastVideo');
        broadcastVideo.srcObject = stream;
        
        // Mostrar interface
        $('#broadcastInterface').fadeIn();
        
        // Configurar eventos
        setupBroadcastEvents(stream);
        
        // Iniciar contadores
        startViewerCounter();
        startStreamTimer();
    }

    // Configurar eventos da transmissão
    function setupBroadcastEvents(stream) {
        // Encerrar transmissão
        $('#endBroadcastBtn').click(function() {
            if (confirm('Tem certeza que deseja encerrar a transmissão?')) {
                endBroadcast();
            }
        });

        // Toggle vídeo/áudio
        $('#toggleBroadcastVideo').click(function() {
            const videoTrack = stream.getVideoTracks()[0];
            if (videoTrack) {
                videoTrack.enabled = !videoTrack.enabled;
                $(this).toggleClass('btn-primary btn-outline');
                $(this).find('i').toggleClass('fa-video fa-video-slash');
            }
        });

        $('#toggleBroadcastAudio').click(function() {
            const audioTrack = stream.getAudioTracks()[0];
            if (audioTrack) {
                audioTrack.enabled = !audioTrack.enabled;
                $(this).toggleClass('btn-primary btn-outline');
                $(this).find('i').toggleClass('fa-microphone fa-microphone-slash');
            }
        });

        // Compartilhar tela
        $('#shareScreenBtn').click(function() {
            startScreenShare();
        });

        // Chat
        $('#sendBroadcastMessage').click(sendBroadcastMessage);
        $('#broadcastChatInput').keypress(function(e) {
            if (e.which === 13) {
                sendBroadcastMessage();
            }
        });

        // Adicionar produto
        $('#showProductModal').click(function() {
            showProductSelectionModal();
        });
    }

    // Encerrar transmissão
    function endBroadcast() {
        if (localStream) {
            localStream.getTracks().forEach(track => track.stop());
            localStream = null;
        }
        
        // Remover da lista de streams ativas
        removeFromActiveStreams(currentStream.id);
        
        // Fechar interface
        $('#broadcastInterface').remove();
        
        // Resetar estado
        currentStream = null;
        
        showNotification('Transmissão encerrada com sucesso!', 'success');
    }

    // Adicionar stream à lista ativa
    function addToActiveStreams(stream) {
        // Em produção, enviaria para o servidor
        // Aqui atualizamos apenas a interface localmente
        
        const streamCard = `
            <div class="stream-card" data-id="${stream.id}">
                <div class="stream-thumbnail">
                    <img src="https://images.unsplash.com/photo-1515378791036-0648a3ef77b2?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80" alt="${stream.title}">
                    <div class="live-badge"><i class="fas fa-circle"></i> AO VIVO</div>
                </div>
                <div class="stream-info">
                    <h4 class="stream-title">${stream.title}</h4>
                    <div class="stream-meta">
                        <span><i class="fas fa-user"></i> ${stream.streamer}</span>
                        <span><i class="fas fa-eye"></i> <span class="viewer-count">0</span></span>
                    </div>
                    <button class="btn-primary btn-small watch-stream" data-id="${stream.id}" style="width: 100%; margin-top: 10px;">
                        <i class="fas fa-play"></i> Assistir
                    </button>
                </div>
            </div>
        `;
        
        $('#streamsContainer').prepend(streamCard);
    }

    // Remover stream da lista ativa
    function removeFromActiveStreams(streamId) {
        $(`.stream-card[data-id="${streamId}"]`).remove();
    }

    // Iniciar contador de espectadores (simulação)
    function startViewerCounter() {
        let viewers = 0;
        
        // Simular aumento gradual de espectadores
        const interval = setInterval(() => {
            if (!currentStream) {
                clearInterval(interval);
                return;
            }
            
            viewers += Math.floor(Math.random() * 3);
            $('#viewerCount').text(viewers);
            $(`.stream-card[data-id="${currentStream.id}"] .viewer-count`).text(viewers);
        }, 5000);
    }

    // Iniciar timer da stream
    function startStreamTimer() {
        let seconds = 0;
        
        const timer = setInterval(() => {
            if (!currentStream) {
                clearInterval(timer);
                return;
            }
            
            seconds++;
            const hours = Math.floor(seconds / 3600);
            const minutes = Math.floor((seconds % 3600) / 60);
            const secs = seconds % 60;
            
            $('#streamDuration').text(
                `${hours.toString().padStart(2, '0')}:${minutes.toString().padStart(2, '0')}:${secs.toString().padStart(2, '0')}`
            );
        }, 1000);
    }

    // Enviar mensagem no chat da transmissão
    function sendBroadcastMessage() {
        const messageInput = $('#broadcastChatInput');
        const message = messageInput.val().trim();
        
        if (message) {
            addChatMessage(appState.currentUser.name, message, true);
            messageInput.val('');
        }
    }

    // Adicionar mensagem ao chat
    function addChatMessage(user, message, isBroadcaster = false) {
        const messageClass = isBroadcaster ? 'broadcaster-message' : 'viewer-message';
        const messageHTML = `
            <div class="chat-message ${messageClass}">
                <strong>${user}:</strong> ${message}
                <span class="message-time">${new Date().toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'})}</span>
            </div>
        `;
        
        $('#broadcastChat').append(messageHTML);
        $('#broadcastChat').scrollTop($('#broadcastChat')[0].scrollHeight);
    }

    // Compartilhar tela
    function startScreenShare() {
        navigator.mediaDevices.getDisplayMedia({ 
            video: true, 
            audio: true 
        })
        .then(screenStream => {
            // Combinar stream de tela com áudio
            const broadcastVideo = document.getElementById('broadcastVideo');
            broadcastVideo.srcObject = screenStream;
            
            // Substituir stream local
            if (localStream) {
                localStream.getTracks().forEach(track => track.stop());
            }
            localStream = screenStream;
            
            showNotification('Compartilhamento de tela ativado!', 'success');
        })
        .catch(error => {
            console.error('Erro ao compartilhar tela:', error);
            showNotification('Erro ao compartilhar tela.', 'error');
        });
    }

    // Assitir uma live como espectador
    $(document).on('click', '.watch-stream', function() {
        const streamId = $(this).data('id');
        const streamCard = $(this).closest('.stream-card');
        const streamTitle = streamCard.find('.stream-title').text();
        const streamer = streamCard.find('.stream-meta span:first').text().replace(' ', '');
        const viewers = streamCard.find('.viewer-count').text();
        
        openLiveViewer(streamId, streamTitle, streamer, viewers);
    });

    // Abrir visualizador de live
    function openLiveViewer(streamId, title, streamer, viewers) {
        $('#streamTitle').text(title);
        $('#streamerName').text(streamer);
        $('#streamerViewers').text(`${viewers} espectadores`);
        
        // Simular stream de vídeo (em produção seria um stream real)
        const liveVideo = document.getElementById('liveVideo');
        
        // Para demonstração, usar um vídeo de placeholder
        if (!liveVideo.src) {
            liveVideo.src = 'https://commondatastorage.googleapis.com/gtv-videos-bucket/sample/BigBuckBunny.mp4';
            liveVideo.play();
        }
        
        // Carregar chat
        loadSampleChat();
        
        // Mostrar player
        $('#livePlayer').fadeIn();
    }

    // Evento para o botão "Iniciar Live"
    $('#startLiveBtn').click(function(e) {
        e.preventDefault();
        startLiveStream();
    });

    // Inicializar sistema de lives
    initLiveSystem();
});