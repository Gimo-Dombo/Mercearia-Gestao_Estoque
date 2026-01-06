document.addEventListener('DOMContentLoaded', function() {
    const usuarioId = <?= $_SESSION['usuario_id'] ?? 0 ?>;
    let destinatarioId = null;
    const chatMessages = document.getElementById('chat-messages');
    const mensagemTexto = document.getElementById('mensagem-texto');
    const btnEnviar = document.getElementById('btn-enviar');
    const contatos = document.querySelectorAll('.contato');
    const modalContatos = document.getElementById('modal-contatos');
    const btnNovaConversa = document.getElementById('nova-conversa');
    const closeModal = document.querySelectorAll('.close-modal');
    const modalContatosList = document.querySelectorAll('.modal-contato');
    const buscaContato = document.getElementById('busca-contato');
    const btnImagem = document.getElementById('btn-imagem');
    const btnArquivo = document.getElementById('btn-arquivo');
    const fileInput = document.getElementById('file-input');
    const imageInput = document.getElementById('image-input');
    const modalImagem = document.getElementById('modal-imagem');
    
    // WebSocket para chat em tempo real
    const socket = new WebSocket('ws://seuservidor.com/chat');
    
    // Funções auxiliares
    function formatarData(dataStr) {
        const data = new Date(dataStr);
        return data.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
    }
    
    function scrollParaBaixo() {
        chatMessages.scrollTop = chatMessages.scrollHeight;
    }
    
    function adicionarMensagem(mensagem) {
        const isRemetente = mensagem.remetente_id == usuarioId;
        const mensagemElement = document.createElement('div');
        mensagemElement.className = `mensagem ${isRemetente ? 'enviada' : 'recebida'}`;
        
        let conteudo = '';
        if (mensagem.tipo === 'texto') {
            conteudo = `<div class="mensagem-texto">${mensagem.mensagem}</div>`;
        } else if (mensagem.tipo === 'imagem') {
            conteudo = `
                <div class="mensagem-imagem">
                    <img src="uploads/${mensagem.arquivo}" alt="Imagem enviada" 
                         onclick="ampliarImagem('uploads/${mensagem.arquivo}')">
                </div>
            `;
        } else if (mensagem.tipo === 'arquivo') {
            conteudo = `
                <div class="mensagem-arquivo">
                    <a href="uploads/${mensagem.arquivo}" download>
                        <i class="fas fa-file-download"></i> ${mensagem.arquivo}
                    </a>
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
                <div class="mensagem-hora">${formatarData(mensagem.data_envio)}</div>
            </div>
        `;
        
        chatMessages.appendChild(mensagemElement);
        scrollParaBaixo();
    }
    
    function carregarMensagens(destinatario) {
        if (!destinatario) return;
        
        fetch(`api/mensagens.php?destinatario_id=${destinatario}`)
            .then(response => response.json())
            .then(mensagens => {
                chatMessages.innerHTML = '';
                mensagens.forEach(mensagem => {
                    adicionarMensagem(mensagem);
                });
                scrollParaBaixo();
                marcarMensagensComoLidas(destinatario);
            })
            .catch(error => console.error('Erro ao carregar mensagens:', error));
    }
    
    function marcarMensagensComoLidas(destinatario) {
        fetch('api/mensagens.php', {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                remetente_id: destinatario,
                destinatario_id: usuarioId
            })
        }).catch(error => console.error('Erro ao marcar mensagens como lidas:', error));
    }
    
    function enviarMensagem() {
        const texto = mensagemTexto.value.trim();
        if (!texto || !destinatarioId) return;
        
        const mensagem = {
            remetente_id: usuarioId,
            destinatario_id: destinatarioId,
            mensagem: texto,
            tipo: 'texto'
        };
        
        // Enviar via WebSocket
        socket.send(JSON.stringify(mensagem));
        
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
            adicionarMensagem(data);
        })
        .catch(error => console.error('Erro ao enviar mensagem:', error));
    }
    
    // Event Listeners
    btnEnviar.addEventListener('click', enviarMensagem);
    mensagemTexto.addEventListener('keypress', function(e) {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            enviarMensagem();
        }
    });
    
    // Selecionar contato
    contatos.forEach(contato => {
        contato.addEventListener('click', function() {
            destinatarioId = this.getAttribute('data-user-id');
            carregarMensagens(destinatarioId);
            
            // Destacar contato selecionado
            contatos.forEach(c => c.classList.remove('active'));
            this.classList.add('active');
        });
    });
    
    // Carregar mensagens do primeiro contato por padrão
    if (contatos.length > 0) {
        contatos[0].click();
    }
    
    // Função global para ampliar imagens
    window.ampliarImagem = function(src) {
        document.getElementById('imagem-ampliada').src = src;
        modalImagem.style.display = 'block';
    };
});