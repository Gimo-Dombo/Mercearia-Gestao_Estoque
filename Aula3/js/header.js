document.addEventListener('DOMContentLoaded', function() {
    // Menu mobile
    const menuToggle = document.querySelector('.menu-toggle');
    const navMenu = document.querySelector('.nav-menu');
    
    menuToggle.addEventListener('click', function() {
        navMenu.classList.toggle('active');
    });
    
    // Dropdown de redes sociais
    const socialToggle = document.querySelector('.social-toggle');
    const socialMenu = document.querySelector('.social-menu');
    
    socialToggle.addEventListener('click', function(e) {
        e.stopPropagation();
        socialMenu.style.display = socialMenu.style.display === 'block' ? 'none' : 'block';
    });
    
    document.addEventListener('click', function() {
        socialMenu.style.display = 'none';
    });
    
    // Dropdown de perfil
    const userProfile = document.querySelector('.user-profile');
    const profileMenu = document.querySelector('.profile-menu');
    
    userProfile.addEventListener('click', function(e) {
        e.stopPropagation();
        profileMenu.style.display = profileMenu.style.display === 'block' ? 'none' : 'block';
    });
    
    // Notificações em tempo real (exemplo com Socket.IO)
    if (typeof io !== 'undefined') {
        const socket = io();
        
        // Atualizar contador de notificações
        socket.on('nova_notificacao', function(data) {
            const badge = document.querySelector('.notification-badge');
            if (badge) {
                const currentCount = parseInt(badge.textContent) || 0;
                badge.textContent = currentCount + 1;
                badge.style.display = 'block';
                
                // Mostrar notificação
                if (Notification.permission === 'granted') {
                    new Notification('Nova notificação', {
                        body: data.mensagem,
                        icon: 'img/notification-icon.png'
                    });
                }
            }
        });
        
        // Atualizar contador de mensagens
        socket.on('nova_mensagem', function(data) {
            const chatBadge = document.querySelector('#chat-toggle .notification-badge');
            if (chatBadge) {
                const currentCount = parseInt(chatBadge.textContent) || 0;
                chatBadge.textContent = currentCount + 1;
                chatBadge.style.display = 'block';
            }
        });
    }
    
    // Compartilhamento em redes sociais
    document.querySelectorAll('.social-item').forEach(item => {
        item.addEventListener('click', function(e) {
            e.preventDefault();
            const network = this.getAttribute('data-network');
            const url = encodeURIComponent(window.location.href);
            const title = encodeURIComponent(document.title);
            
            switch(network) {
                case 'facebook':
                    window.open(`https://www.facebook.com/sharer/sharer.php?u=${url}`, '_blank');
                    break;
                case 'instagram':
                    // Instagram não permite compartilhamento direto
                    window.open('https://www.instagram.com/', '_blank');
                    break;
                case 'whatsapp':
                    window.open(`https://wa.me/?text=${title}%20${url}`, '_blank');
                    break;
            }
        });
    });
});