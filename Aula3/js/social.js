document.addEventListener('DOMContentLoaded', function() {
    // Elementos do DOM
    const socialToggle = document.querySelector('.social-toggle');
    const socialMenu = document.querySelector('.social-menu');
    
    // Mostrar/ocultar menu de redes sociais
    socialToggle.addEventListener('click', function(e) {
        e.stopPropagation();
        socialMenu.style.display = socialMenu.style.display === 'block' ? 'none' : 'block';
    });
    
    // Fechar menu ao clicar fora
    document.addEventListener('click', function() {
        socialMenu.style.display = 'none';
    });
    
    // Compartilhar no Facebook
    document.querySelector('.facebook').addEventListener('click', function(e) {
        e.preventDefault();
        shareOnFacebook();
    });
    
    // Compartilhar no Instagram
    document.querySelector('.instagram').addEventListener('click', function(e) {
        e.preventDefault();
        shareOnInstagram();
    });
    
    // Compartilhar no WhatsApp
    document.querySelector('.whatsapp').addEventListener('click', function(e) {
        e.preventDefault();
        shareOnWhatsApp();
    });
    
    // Compartilhar no LinkedIn
    document.querySelector('.linkedin').addEventListener('click', function(e) {
        e.preventDefault();
        shareOnLinkedIn();
    });
    
    // Funções de compartilhamento
    function shareOnFacebook() {
        const url = encodeURIComponent(window.location.href);
        window.open(`https://www.facebook.com/sharer/sharer.php?u=${url}`, '_blank');
    }
    
    function shareOnInstagram() {
        // Instagram não permite compartilhamento direto, então abrimos o perfil
        window.open('https://www.instagram.com/', '_blank');
    }
    
    function shareOnWhatsApp() {
        const text = encodeURIComponent('Confira este incrível sistema de mercearia!');
        const url = encodeURIComponent(window.location.href);
        window.open(`https://wa.me/?text=${text}%20${url}`, '_blank');
    }
    
    function shareOnLinkedIn() {
        const url = encodeURIComponent(window.location.href);
        window.open(`https://www.linkedin.com/sharing/share-offsite/?url=${url}`, '_blank');
    }
    
    // Publicar status/stories
    const statusForm = document.getElementById('status-form');
    if (statusForm) {
        statusForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            
            fetch('api/post_status.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Status publicado com sucesso!');
                    this.reset();
                    loadStatusUpdates();
                } else {
                    alert('Erro ao publicar status: ' + data.error);
                }
            });
        });
    }
    
    // Carregar atualizações de status
    function loadStatusUpdates() {
        fetch('api/get_status_updates.php')
            .then(response => response.json())
            .then(posts => {
                const container = document.getElementById('status-updates');
                if (container) {
                    container.innerHTML = posts.map(post => `
                        <div class="status-post">
                            <div class="post-header">
                                <img src="${post.foto_perfil || 'img/default-user.png'}" alt="${post.nome}">
                                <div>
                                    <h4>${post.nome}</h4>
                                    <small>${new Date(post.data_publicacao).toLocaleString()}</small>
                                </div>
                            </div>
                            <div class="post-content">
                                ${post.texto ? `<p>${post.texto}</p>` : ''}
                                ${post.imagem ? `<img src="uploads/${post.imagem}" alt="Imagem do post">` : ''}
                                ${post.video ? `
                                    <video controls>
                                        <source src="uploads/${post.video}" type="video/mp4">
                                        Seu navegador não suporta o elemento de vídeo.
                                    </video>
                                ` : ''}
                            </div>
                            <div class="post-actions">
                                <button class="like-btn" data-post-id="${post.id}">
                                    <i class="fas fa-thumbs-up"></i> Curtir (${post.curtidas})
                                </button>
                                <button class="comment-btn" data-post-id="${post.id}">
                                    <i class="fas fa-comment"></i> Comentar
                                </button>
                                <button class="share-btn" data-post-id="${post.id}">
                                    <i class="fas fa-share"></i> Compartilhar
                                </button>
                            </div>
                        </div>
                    `).join('');
                }
            });
    }
    
    // Carregar status inicialmente
    loadStatusUpdates();
});