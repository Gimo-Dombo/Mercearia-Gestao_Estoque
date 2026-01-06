document.addEventListener('DOMContentLoaded', function() {
    // Elementos da interface
    const chatMessages = document.getElementById('chat-messages');
    const mensagemTexto = document.getElementById('mensagem-texto');
    const btnEnviar = document.getElementById('btn-enviar');
    const contatos = document.querySelectorAll('.contato');
    const modalContatos = document.getElementById('modal-contatos');
    const btnNovaConversa = document.getElementById('nova-conversa');
    const closeModal = document.querySelectorAll('.close-modal');
    const modalContatosList = document.getElementById('modal-contatos-list');
    const buscaContato = document.getElementById('busca-contato-modal');
    const buscarContatoSidebar = document.getElementById('buscar-contato');
    const btnImagem = document.getElementById('btn-imagem');
    const btnArquivo = document.getElementById('btn-arquivo');
    const btnVideo = document.getElementById('btn-video');
    const btnAudio = document.getElementById('btn-audio');
    const btnEmoji = document.getElementById('btn-emoji');
    const fileInput = document.getElementById('file-input');
    const imageInput = document.getElementById('image-input');
    const audioInput = document.getElementById('audio-input');
    const modalImagem = document.getElementById('modal-imagem');
    const imagemAmpliada = document.getElementById('imagem-ampliada');
    const downloadImage = document.getElementById('download-image');
    const modalConfirmacao = document.getElementById('modal-confirmacao');
    const atualizarContatosBtn = document.getElementById('atualizar-contatos');
    const chatHeaderInfo = document.getElementById('chat-header-info');
    const selecioneContato = document.querySelector('.selecione-contato');
    
    // Variáveis de estado
    let usuarioId = <?= $_SESSION['usuario_id'] ?? 0 ?>;
    let destinatarioId = null;
    let destinatarioNome = null;
    let destinatarioAvatar = null;
    let socket = null;
    let emojiPicker = null;
    
    // Inicializar WebSocket
    function initWebSocket() {
        const protocol = window.location.protocol === 'https:' ? 'wss://' : 'ws://';
        const host = window.location.host;
        const wsUrl = protocol + host + '/ws-chat';
        
        socket = new WebSocket(wsUrl);
        
        socket.onopen = function(e) {
            console.log('Conexão WebSocket estabelecida');
            // Enviar identificação do usuário
            socket.send(JSON.stringify({
                type: 'register',
                userId: usuarioId
            }));
        };
        
        socket.onmessage = function(event) {
            const data = JSON.parse(event.data);
            
            if (data.type === 'message') {
                handleNewMessage(data.message);
            } else if (data.type === 'status') {
                updateUserStatus(data.userId, data.status);
            } else if (data.type === 'typing') {
                showTypingIndicator(data.userId);
            }
        };
        
        socket.onclose = function(event) {
            console.log('Conexão WebSocket fechada:', event);
            showToast('Conexão perdida. Tentando reconectar...', 'warning');
            // Tentar reconectar após 5 segundos
            setTimeout(initWebSocket, 5000);
        };
        
        socket.onerror = function(error) {
            console.error('Erro WebSocket:', error);
            showToast('Erro na conexão', 'error');
        };
    }
    
    // Inicializar emoji picker
    function initEmojiPicker() {
        emojiPicker = new EmojiPicker({
            trigger: btnEmoji,
            rootElement: document.body,
            onSelect: (emoji) => {
                insertAtCursor(mensagemTexto, emoji);
            }
        });
    }
    
    // Função para inserir texto/emoji na posição do cursor
    function insertAtCursor(textarea, text) {
        const startPos = textarea.selectionStart;
        const endPos = textarea.selectionEnd;
        const beforeText = textarea.value.substring(0, startPos);
        const afterText = textarea.value.substring(endPos, textarea.value.length);
        
        textarea.value = beforeText + text + afterText;
        textarea.selectionStart = startPos + text.length;
        textarea.selectionEnd = startPos + text.length;
        textarea.focus();
        
        // Disparar evento de input para redimensionamento
        const event = new Event('input', { bubbles: true });
        textarea.dispatchEvent(event);
    }
    
    // Auto-ajustar altura do textarea
    function adjustTextareaHeight() {
        mensagemTexto.style.height = 'auto';
        mensagemTexto.style.height = (mensagemTexto.scrollHeight) + 'px';
    }
    
    // Mostrar notificação toast
    function showToast(message, type = 'info') {
        const toast = document.createElement('div');
        toast.className = `toast ${type}`;
        toast.textContent = message;
        document.body.appendChild(toast);
        
        setTimeout(() => {
            toast.classList.add('show');
        }, 10);
        
        setTimeout(() => {
            toast.classList.remove('show');
            setTimeout(() => {
                toast.remove();
            }, 300);
        }, 3000);
    }
    
    // Atualizar status do usuário na lista de contatos
    function updateUserStatus(userId, status) {
        const contatoElements = document.querySelectorAll(`.contato[data-user-id="${userId}"], .modal-contato[data-user-id="${userId}"]`);
        
        contatoElements.forEach(el => {
            const avatar = el.querySelector('.contato-avatar, .modal-contato-avatar');
            if (status === 'online') {
                avatar.classList.add('online');
                if (el.querySelector('.contato-status')) {
                    el.querySelector('.contato-status').textContent = 'Online';
                }
            } else {
                avatar.classList.remove('online');
                if (el.querySelector('.contato-status')) {
                    el.querySelector('.contato-status').textContent = 'Offline';
                }
            }
        });
    }
    
    // Mostrar indicador de "digitando"
    function showTypingIndicator(userId) {
        if (userId !== destinatarioId) return;
        
        const typingIndicator = document.getElementById('typing-indicator');
        if (!typingIndicator) {
            const typingElement = document.createElement('div');
            typingElement.id = 'typing-indicator';
            typingElement.className = 'typing-indicator';
            typingElement.innerHTML = `
                <div class="typing-dots">
                    <span></span>
                    <span></span>
                    <span></span>
                </div>
                <p>Digitando...</p>
            `;
            chatMessages.appendChild(typingElement);
            scrollParaBaixo();
        }
        
        // Limpar após 3 segundos
        clearTimeout(window.typingTimeout);
        window.typingTimeout = setTimeout(() => {
            const indicator = document.getElementById('typing-indicator');
            if (indicator) {
                indicator.remove();
            }
        }, 3000);
    }
    
    // Carregar mensagens do chat
    function carregarMensagens(destinatarioId) {
        if (!destinatarioId) return;
        
        fetch(`api/mensagens.php?destinatario_id=${destinatarioId}`)
            .then(response => response.json())
            .then(mensagens => {
                chatMessages.innerHTML = '';
                
                if (mensagens.length === 0) {
                    const noMessages = document.createElement('div');
                    noMessages.className = 'no-messages';
                    noMessages.innerHTML = `
                        <i class="fas fa-comment-slash"></i>
                        <p>Nenhuma mensagem ainda</p>
                        <small>Envie uma mensagem para iniciar a conversa</small>
                    `;
                    chatMessages.appendChild(noMessages);
                    return;
                }
                
                mensagens.forEach(mensagem => {
                    adicionarMensagem(mensagem);
                });
                
                scrollParaBaixo();
                marcarMensagensComoLidas(destinatarioId);
            })
            .catch(error => {
                console.error('Erro ao carregar mensagens:', error);
                showToast('Erro ao carregar mensagens', 'error');
            });
    }
    
    // Adicionar mensagem à interface
    function adicionarMensagem(mensagem) {
        // Remover indicador de "digitando" se existir
        const typingIndicator = document.getElementById('typing-indicator');
        if (typingIndicator) typingIndicator.remove();
        
        const isRemetente = mensagem.remetente_id == usuarioId;
        const mensagemElement = document.createElement('div');
        mensagemElement.className = `mensagem ${isRemetente ? 'enviada' : 'recebida'}`;
        
        let conteudo = '';
        if (mensagem.tipo === 'texto') {
            conteudo = `<div class="mensagem-texto">${formatarMensagem(mensagem.mensagem)}</div>`;
        } else if (mensagem.tipo === 'imagem') {
            conteudo = `
                <div class="mensagem-imagem">
                    <img src="uploads/${mensagem.arquivo}" alt="Imagem enviada" 
                         onclick="ampliarImagem('uploads/${mensagem.arquivo}')">
                </div>
            `;
        } else if (mensagem.tipo === 'arquivo') {
            const extensao = mensagem.arquivo.split('.').pop().toLowerCase();
            const icones = {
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
                mov: 'file-video'
            };
            
            const icone = icones[extensao] || 'file';
            
            conteudo = `
                <div class="mensagem-arquivo">
                    <div class="arquivo-info">
                        <i class="fas fa-${icone}"></i>
                        <div>
                            <p class="nome-arquivo">${mensagem.arquivo}</p>
                            <p class="tamanho-arquivo">${formatarTamanhoArquivo(mensagem.tamanho)}</p>
                        </div>
                    </div>
                    <a href="uploads/${mensagem.arquivo}" download class="btn-download">
                        <i class="fas fa-download"></i>
                    </a>
                </div>
            `;
        } else if (mensagem.tipo === 'audio') {
            conteudo = `
                <div class="mensagem-audio">
                    <audio controls>
                        <source src="uploads/${mensagem.arquivo}" type="audio/mpeg">
                        Seu navegador não suporta o elemento de áudio.
                    </audio>
                </div>
            `;
        }
        
        mensagemElement.innerHTML = `
            <div class="mensagem-cabecalho">
                <img src="${isRemetente ? 
                    (mensagem.remetente_foto || 'assets/avatar-placeholder.png') : 
                    (mensagem.destinatario_foto || 'assets/avatar-placeholder.png')}" 
                     alt="${isRemetente ? mensagem.remetente_nome : mensagem.destinatario_nome}">
                <span>${isRemetente ? 'Você' : mensagem.remetente_nome}</span>
            </div>
            <div class="mensagem-conteudo">
                ${conteudo}
                <div class="mensagem-hora">${formatarHora(mensagem.data_envio)}</div>
            </div>
        `;
        
        chatMessages.appendChild(mensagemElement);
        scrollParaBaixo();
    }
    
    // Formatadores
    function formatarHora(dataString) {
        const data = new Date(dataString);
        return data.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
    }
    
    function formatarMensagem(texto) {
        // URLs para links clicáveis
        texto = texto.replace(/(https?:\/\/[^\s]+)/g, '<a href="$1" target="_blank">$1</a>');
        
        // Quebras de linha
        texto = texto.replace(/\n/g, '<br>');
        
        return texto;
    }
    
    function formatarTamanhoArquivo(bytes) {
        if (bytes === 0) return '0 Bytes';
        const k = 1024;
        const sizes = ['Bytes', 'KB', 'MB', 'GB'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        return parseFloat((bytes / Math.pow(k, i)).toFixed(1)) + ' ' + sizes[i];
    }
    
    // Enviar mensagem
    function enviarMensagem() {
        const texto = mensagemTexto.value.trim();
        if (!texto || !destinatarioId) return;
        
        const mensagem = {
            type: 'message',
            remetente_id: usuarioId,
            destinatario_id: destinatarioId,
            mensagem: texto,
            tipo: 'texto'
        };
        
        // Enviar via WebSocket
        if (socket && socket.readyState === WebSocket.OPEN) {
            socket.send(JSON.stringify(mensagem));
        }
        
        // Enviar via AJAX para persistência
        fetch('api/mensagens.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(mensagem)
        })
        .then(response => response.json())
        .then(data => {
            mensagemTexto.value = '';
            adjustTextareaHeight();
            adicionarMensagem(data);
        })
        .catch(error => {
            console.error('Erro ao enviar mensagem:', error);
            showToast('Erro ao enviar mensagem', 'error');
        });
    }
    
    // Enviar arquivo
    function enviarArquivo(arquivo, tipo) {
        if (!destinatarioId) {
            showToast('Selecione um contato primeiro', 'warning');
            return;
        }
        
        const formData = new FormData();
        formData.append('arquivo', arquivo);
        formData.append('remetente_id', usuarioId);
        formData.append('destinatario_id', destinatarioId);
        formData.append('tipo', tipo);
        
        showToast('Enviando arquivo...', 'info');
        
        fetch('api/upload.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const mensagem = {
                    remetente_id: usuarioId,
                    destinatario_id: destinatarioId,
                    mensagem: tipo === 'imagem' ? 'Imagem enviada' : 'Arquivo enviado',
                    tipo: tipo,
                    arquivo: data.filename,
                    tamanho: arquivo.size
                };
                
                // Enviar via WebSocket
                if (socket && socket.readyState === WebSocket.OPEN) {
                    socket.send(JSON.stringify({
                        type: 'message',
                        ...mensagem
                    }));
                }
                
                // Adicionar à interface
                adicionarMensagem({
                    ...mensagem,
                    data_envio: new Date().toISOString(),
                    remetente_nome: 'Você',
                    remetente_foto: document.querySelector('.user-avatar')?.src || 'assets/avatar-placeholder.png',
                    destinatario_nome: destinatarioNome,
                    destinatario_foto: destinatarioAvatar
                });
                
                showToast('Arquivo enviado com sucesso', 'success');
            } else {
                showToast('Erro ao enviar arquivo: ' + data.message, 'error');
            }
        })
        .catch(error => {
            console.error('Erro ao enviar arquivo:', error);
            showToast('Erro ao enviar arquivo', 'error');
        });
    }
    
    // Marcar mensagens como lidas
    function marcarMensagensComoLidas(destinatarioId) {
        fetch('api/mensagens.php', {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                destinatario_id: usuarioId,
                remetente_id: destinatarioId
            })
        })
        .then(() => {
            // Atualizar contador de mensagens não lidas na interface
            const contatoElement = document.querySelector(`.contato[data-user-id="${destinatarioId}"]`);
            if (contatoElement) {
                const badge = contatoElement.querySelector('.badge');
                if (badge) badge.remove();
            }
        })
        .catch(error => console.error('Erro ao marcar mensagens como lidas:', error));
    }
    
    // Atualizar lista de contatos
    function atualizarContatos() {
        fetch('api/contatos.php')
            .then(response => response.json())
            .then(contatos => {
                const contatosContainer = document.getElementById('chat-contatos');
                contatosContainer.innerHTML = '';
                
                contatos.forEach(contato => {
                    const contatoElement = document.createElement('div');
                    contatoElement.className = `contato ${contato.online ? 'online' : ''}`;
                    contatoElement.dataset.userId = contato.id;
                    contatoElement.dataset.nome = contato.nome;
                    
                    contatoElement.innerHTML = `
                        <div class="contato-avatar ${contato.online ? 'online' : ''}">
                            <img src="${contato.foto_perfil || 'assets/avatar-placeholder.png'}" 
                                 alt="${contato.nome}">
                        </div>
                        <div class="contato-info">
                            <h4>${contato.nome}</h4>
                            <p class="ultima-msg">${contato.ultima_msg_texto || ''}</p>
                        </div>
                        ${contato.nao_lidas > 0 ? `<span class="badge">${contato.nao_lidas}</span>` : ''}
                        <div class="contato-hora">${formatarHora(contato.ultima_msg_data)}</div>
                    `;
                    
                    contatosContainer.appendChild(contatoElement);
                    
                    // Adicionar evento de clique
                    contatoElement.addEventListener('click', function() {
                        selecionarContato(contato.id, contato.nome, contato.foto_perfil);
                    });
                });
                
                // Selecionar o primeiro contato se não houver seleção atual
                if (!destinatarioId && contatos.length > 0) {
                    selecionarContato(contatos[0].id, contatos[0].nome, contatos[0].foto_perfil);
                }
            })
            .catch(error => {
                console.error('Erro ao atualizar contatos:', error);
                showToast('Erro ao carregar contatos', 'error');
            });
    }
    
    // Selecionar contato
    function selecionarContato(id, nome, avatar) {
        destinatarioId = id;
        destinatarioNome = nome;
        destinatarioAvatar = avatar || 'assets/avatar-placeholder.png';
        
        // Atualizar header do chat
        chatHeaderInfo.innerHTML = `
            <div class="chat-header-user">
                <img src="${destinatarioAvatar}" alt="${destinatarioNome}">
                <div>
                    <h3>${destinatarioNome}</h3>
                    <p class="user-status">Online</p>
                </div>
            </div>
            <div class="chat-header-actions">
                <button id="btn-info-contato" title="Informações"><i class="fas fa-info-circle"></i></button>
                <button id="btn-chamada-video" title="Chamada de vídeo"><i class="fas fa-video"></i></button>
                <button id="btn-chamada-voz" title="Chamada de voz"><i class="fas fa-phone"></i></button>
            </div>
        `;
        
        // Remover destaque de todos os contatos
        document.querySelectorAll('.contato').forEach(c => c.classList.remove('active'));
        
        // Destacar contato selecionado
        const contatoSelecionado = document.querySelector(`.contato[data-user-id="${id}"]`);
        if (contatoSelecionado) {
            contatoSelecionado.classList.add('active');
        }
        
        // Carregar mensagens
        carregarMensagens(id);
    }
    
    // Rolagem automática para baixo
    function scrollParaBaixo() {
        chatMessages.scrollTop = chatMessages.scrollHeight;
    }
    
    // Função global para ampliar imagens
    window.ampliarImagem = function(src) {
        imagemAmpliada.src = src;
        downloadImage.onclick = function() {
            const link = document.createElement('a');
            link.href = src;
            link.download = src.split('/').pop();
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        };
        modalImagem.style.display = 'block';
    };
    
    // Event Listeners
    btnEnviar.addEventListener('click', enviarMensagem);
    
    mensagemTexto.addEventListener('keypress', function(e) {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            enviarMensagem();
        }
    });
    
    mensagemTexto.addEventListener('input', function() {
        adjustTextareaHeight();
        
        // Enviar sinal de "digitando"
        if (socket && socket.readyState === WebSocket.OPEN && destinatarioId) {
            socket.send(JSON.stringify({
                type: 'typing',
                userId: usuarioId,
                destinatarioId: destinatarioId
            }));
        }
    });
    
    // Selecionar contato
    document.addEventListener('click', function(e) {
        if (e.target.closest('.contato')) {
            const contato = e.target.closest('.contato');
            const userId = contato.dataset.userId;
            const userName = contato.dataset.nome;
            const userAvatar = contato.querySelector('img').src;
            
            selecionarContato(userId, userName, userAvatar);
        }
    });
    
    // Nova conversa
    btnNovaConversa.addEventListener('click', function() {
        modalContatos.style.display = 'block';
    });
    
    // Fechar modais
    closeModal.forEach(btn => {
        btn.addEventListener('click', function() {
            modalContatos.style.display = 'none';
            modalImagem.style.display = 'none';
            modalConfirmacao.style.display = 'none';
        });
    });
    
    // Clicar fora do modal para fechar
    window.addEventListener('click', function(event) {
        if (event.target == modalContatos) {
            modalContatos.style.display = 'none';
        }
        if (event.target == modalImagem) {
            modalImagem.style.display = 'none';
        }
        if (event.target == modalConfirmacao) {
            modalConfirmacao.style.display = 'none';
        }
    });
    
    // Buscar contatos no modal
    buscaContato.addEventListener('input', function() {
        const termo = this.value.toLowerCase();
        const contatos = modalContatosList.querySelectorAll('.modal-contato');
        
        contatos.forEach(contato => {
            const nome = contato.dataset.nome.toLowerCase();
            if (nome.includes(termo)) {
                contato.style.display = 'flex';
            } else {
                contato.style.display = 'none';
            }
        });
    });
    
    // Buscar contatos na sidebar
    buscarContatoSidebar.addEventListener('input', function() {
        const termo = this.value.toLowerCase();
        const contatos = document.querySelectorAll('.contato');
        
        contatos.forEach(contato => {
            const nome = contato.dataset.nome.toLowerCase();
            if (nome.includes(termo)) {
                contato.style.display = 'flex';
            } else {
                contato.style.display = 'none';
            }
        });
    });
    
    // Enviar imagem
    btnImagem.addEventListener('click', function() {
        imageInput.click();
    });
    
    imageInput.addEventListener('change', function() {
        if (this.files && this.files.length > 0) {
            Array.from(this.files).forEach(file => {
                if (file.type.startsWith('image/')) {
                    enviarArquivo(file, 'imagem');
                } else {
                    showToast('Por favor, selecione apenas imagens', 'warning');
                }
            });
            this.value = '';
        }
    });
    
    // Enviar arquivo
    btnArquivo.addEventListener('click', function() {
        fileInput.click();
    });
    
    fileInput.addEventListener('change', function() {
        if (this.files && this.files[0]) {
            enviarArquivo(this.files[0], 'arquivo');
            this.value = '';
        }
    });
    
    // Enviar áudio
    btnAudio.addEventListener('click', function() {
        audioInput.click();
    });
    
    audioInput.addEventListener('change', function() {
        if (this.files && this.files[0]) {
            if (this.files[0].type.startsWith('audio/')) {
                enviarArquivo(this.files[0], 'audio');
            } else {
                showToast('Por favor, selecione um arquivo de áudio', 'warning');
            }
            this.value = '';
        }
    });
    
    // Atualizar contatos
    atualizarContatosBtn.addEventListener('click', function() {
        this.classList.add('rotating');
        atualizarContatos();
        setTimeout(() => {
            this.classList.remove('rotating');
        }, 1000);
    });
    
    // Inicializações
    initWebSocket();
    initEmojiPicker();
    adjustTextareaHeight();
    
    // Atualizar contatos a cada 30 segundos
    setInterval(atualizarContatos, 30000);
    
    // Selecionar o primeiro contato ao carregar
    setTimeout(() => {
        const primeiroContato = document.querySelector('.contato');
        if (primeiroContato && !destinatarioId) {
            primeiroContato.click();
        }
    }, 500);
});