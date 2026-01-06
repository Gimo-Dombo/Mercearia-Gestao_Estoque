// scripts/notifications.js
$(document).ready(function() {
    // Sistema de Notificações
    let notificationSocket = null;
    let notifications = [];
    
    // Inicializar sistema de notificações
    function initNotificationSystem() {
        loadNotifications();
        setupNotificationSocket();
        renderNotificationBadge();
    }
    
    // Carregar notificações do localStorage
    function loadNotifications() {
        const savedNotifications = localStorage.getItem('fashionhub_notifications');
        if (savedNotifications) {
            notifications = JSON.parse(savedNotifications);
        }
    }
    
    // Salvar notificações no localStorage
    function saveNotifications() {
        localStorage.setItem('fashionhub_notifications', JSON.stringify(notifications));
    }
    
    // Configurar WebSocket para notificações
    function setupNotificationSocket() {
        // Em produção, conectar a um servidor WebSocket real
        console.log("Sistema de notificações inicializado");
        
        // Simular novas notificações
        setInterval(() => {
            if (appState.isLoggedIn && Math.random() > 0.8) {
                const notificationTypes = [
                    {
                        type: 'new_product',
                        title: 'Novo Produto Disponível',
                        message: 'Um vendedor que você segue adicionou um novo produto.',
                        icon: 'fas fa-box'
                    },
                    {
                        type: 'price_drop',
                        title: 'Redução de Preço',
                        message: 'Um produto na sua lista de desejos teve redução de preço.',
                        icon: 'fas fa-tag'
                    },
                    {
                        type: 'live_started',
                        title: 'Live Iniciada',
                        message: 'Um vendedor que você segue iniciou uma live.',
                        icon: 'fas fa-video'
                    },
                    {
                        type: 'order_update',
                        title: 'Atualização do Pedido',
                        message: 'Seu pedido foi atualizado.',
                        icon: 'fas fa-shipping-fast'
                    }
                ];
                
                const randomType = notificationTypes[Math.floor(Math.random() * notificationTypes.length)];
                addNotification(randomType);
            }
        }, 30000); // A cada 30 segundos
    }
    
    // Adicionar notificação
    function addNotification(notificationData) {
        const notification = {
            id: Date.now(),
            type: notificationData.type,
            title: notificationData.title,
            message: notificationData.message,
            icon: notificationData.icon,
            timestamp: new Date().toISOString(),
            read: false
        };
        
        notifications.unshift(notification); // Adicionar no início
        saveNotifications();
        renderNotificationBadge();
        showNotificationToast(notification);
    }
    
    // Mostrar toast de notificação
    function showNotificationToast(notification) {
        const toastHTML = `
            <div class="notification-toast" data-id="${notification.id}">
                <div class="toast-icon">
                    <i class="${notification.icon}"></i>
                </div>
                <div class="toast-content">
                    <h4>${notification.title}</h4>
                    <p>${notification.message}</p>
                    <span class="toast-time">Agora mesmo</span>
                </div>
                <button class="toast-close">&times;</button>
            </div>
        `;
        
        const $toast = $(toastHTML);
        $('#notificationContainer').append($toast);
        
        // Mostrar toast
        setTimeout(() => {
            $toast.addClass('show');
        }, 100);
        
        // Auto-remover após 5 segundos
        setTimeout(() => {
            $toast.removeClass('show');
            setTimeout(() => $toast.remove(), 300);
        }, 5000);
        
        // Fechar toast
        $toast.find('.toast-close').click(function() {
            $toast.removeClass('show');
            setTimeout(() => $toast.remove(), 300);
        });
        
        // Clicar no toast marca como lida
        $toast.click(function() {
            markAsRead(notification.id);
            openNotificationsPanel();
        });
    }
    
    // Renderizar badge de notificações
    function renderNotificationBadge() {
        const unreadCount = notifications.filter(n => !n.read).length;
        
        if (unreadCount > 0) {
            if ($('#notificationBadge').length === 0) {
                $('#cartBtn').after(`
                    <a href="#" id="notificationsBtn" class="notification-btn">
                        <i class="fas fa-bell"></i>
                        <span id="notificationBadge" class="notification-count">${unreadCount}</span>
                    </a>
                `);
                
                // Configurar evento do botão
                $('#notificationsBtn').click(function(e) {
                    e.preventDefault();
                    openNotificationsPanel();
                });
            } else {
                $('#notificationBadge').text(unreadCount);
            }
        } else if ($('#notificationBadge').length > 0) {
            $('#notificationBadge').text('');
        }
    }
    
    // Abrir painel de notificações
    function openNotificationsPanel() {
        const panelHTML = `
            <div id="notificationsPanel" class="notifications-panel">
                <div class="panel-header">
                    <h3>Notificações</h3>
                    <button class="panel-close">&times;</button>
                </div>
                <div class="panel-content">
                    <div class="notifications-list" id="notificationsList">
                        ${generateNotificationsList()}
                    </div>
                    ${notifications.length === 0 ? 
                        '<div class="empty-notifications"><p>Nenhuma notificação</p></div>' : 
                        '<button id="markAllReadBtn" class="btn-small btn-outline">Marcar todas como lidas</button>'
                    }
                </div>
            </div>
            <div class="panel-overlay"></div>
        `;
        
        $('body').append(panelHTML);
        
        // Mostrar painel
        setTimeout(() => {
            $('#notificationsPanel').addClass('show');
            $('.panel-overlay').addClass('show');
        }, 10);
        
        // Configurar eventos
        $('.panel-close, .panel-overlay').click(function() {
            closeNotificationsPanel();
        });
        
        $('#markAllReadBtn').click(function() {
            markAllAsRead();
        });
        
        // Marcar como lida ao clicar
        $('.notification-item:not(.read)').click(function() {
            const notificationId = $(this).data('id');
            markAsRead(notificationId);
            $(this).removeClass('unread').addClass('read');
            renderNotificationBadge();
        });
    }
    
    // Fechar painel de notificações
    function closeNotificationsPanel() {
        $('#notificationsPanel').removeClass('show');
        $('.panel-overlay').removeClass('show');
        
        setTimeout(() => {
            $('#notificationsPanel').remove();
            $('.panel-overlay').remove();
        }, 300);
    }
    
    // Gerar lista de notificações
    function generateNotificationsList() {
        if (notifications.length === 0) {
            return '';
        }
        
        let html = '';
        notifications.forEach(notification => {
            const timeAgo = getTimeAgo(notification.timestamp);
            const unreadClass = !notification.read ? 'unread' : 'read';
            
            html += `
                <div class="notification-item ${unreadClass}" data-id="${notification.id}">
                    <div class="notification-icon">
                        <i class="${notification.icon}"></i>
                    </div>
                    <div class="notification-content">
                        <h4>${notification.title}</h4>
                        <p>${notification.message}</p>
                        <span class="notification-time">${timeAgo}</span>
                    </div>
                </div>
            `;
        });
        
        return html;
    }
    
    // Marcar notificação como lida
    function markAsRead(notificationId) {
        const notification = notifications.find(n => n.id === notificationId);
        if (notification && !notification.read) {
            notification.read = true;
            saveNotifications();
            renderNotificationBadge();
        }
    }
    
    // Marcar todas como lidas
    function markAllAsRead() {
        notifications.forEach(notification => {
            notification.read = true;
        });
        
        saveNotifications();
        renderNotificationBadge();
        $('#notificationsList').html(generateNotificationsList());
    }
    
    // Calcular tempo relativo
    function getTimeAgo(timestamp) {
        const now = new Date();
        const past = new Date(timestamp);
        const diffMs = now - past;
        const diffMins = Math.floor(diffMs / 60000);
        const diffHours = Math.floor(diffMs / 3600000);
        const diffDays = Math.floor(diffMs / 86400000);
        
        if (diffMins < 1) {
            return 'Agora mesmo';
        } else if (diffMins < 60) {
            return `Há ${diffMins} min`;
        } else if (diffHours < 24) {
            return `Há ${diffHours} h`;
        } else if (diffDays < 7) {
            return `Há ${diffDays} dia${diffDays > 1 ? 's' : ''}`;
        } else {
            return past.toLocaleDateString();
        }
    }
    
    // Container para toasts
    if ($('#notificationContainer').length === 0) {
        $('body').append('<div id="notificationContainer"></div>');
    }
    
    // Inicializar sistema
    initNotificationSystem();
    
    // Adicionar CSS para notificações
    const notificationCSS = `
        <style>
            .notification-btn {
                position: relative;
                display: flex;
                align-items: center;
                text-decoration: none;
                color: var(--dark-color);
            }
            
            .notification-count {
                position: absolute;
                top: -8px;
                right: -8px;
                background-color: var(--primary-color);
                color: white;
                border-radius: 50%;
                width: 18px;
                height: 18px;
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 0.7rem;
                font-weight: 600;
            }
            
            #notificationContainer {
                position: fixed;
                top: 20px;
                right: 20px;
                z-index: 9999;
                display: flex;
                flex-direction: column;
                gap: 10px;
                max-width: 350px;
            }
            
            .notification-toast {
                background-color: white;
                border-radius: 8px;
                padding: 15px;
                box-shadow: 0 5px 15px rgba(0,0,0,0.2);
                display: flex;
                align-items: flex-start;
                gap: 15px;
                transform: translateX(400px);
                transition: transform 0.3s ease;
                cursor: pointer;
                border-left: 4px solid var(--primary-color);
            }
            
            .notification-toast.show {
                transform: translateX(0);
            }
            
            .toast-icon {
                width: 40px;
                height: 40px;
                background-color: rgba(255, 107, 107, 0.1);
                border-radius: 50%;
                display: flex;
                align-items: center;
                justify-content: center;
                color: var(--primary-color);
                font-size: 1.2rem;
            }
            
            .toast-content {
                flex: 1;
            }
            
            .toast-content h4 {
                font-size: 0.9rem;
                margin-bottom: 5px;
                color: var(--dark-color);
            }
            
            .toast-content p {
                font-size: 0.8rem;
                color: var(--gray-color);
                margin-bottom: 5px;
                line-height: 1.4;
            }
            
            .toast-time {
                font-size: 0.7rem;
                color: #999;
            }
            
            .toast-close {
                background: none;
                border: none;
                color: #999;
                font-size: 1.2rem;
                cursor: pointer;
                padding: 0;
                width: 20px;
                height: 20px;
            }
            
            .notifications-panel {
                position: fixed;
                top: 0;
                right: -400px;
                width: 380px;
                height: 100vh;
                background-color: white;
                box-shadow: -5px 0 15px rgba(0,0,0,0.1);
                z-index: 1003;
                transition: right 0.3s ease;
                display: flex;
                flex-direction: column;
            }
            
            .notifications-panel.show {
                right: 0;
            }
            
            .panel-overlay {
                position: fixed;
                top: 0;
                left: 0;
                right: 0;
                bottom: 0;
                background-color: rgba(0,0,0,0.5);
                z-index: 1002;
                opacity: 0;
                transition: opacity 0.3s ease;
                pointer-events: none;
            }
            
            .panel-overlay.show {
                opacity: 1;
                pointer-events: all;
            }
            
            .panel-header {
                padding: 20px;
                border-bottom: 1px solid #eee;
                display: flex;
                justify-content: space-between;
                align-items: center;
            }
            
            .panel-header h3 {
                font-size: 1.2rem;
                color: var(--dark-color);
            }
            
            .panel-close {
                background: none;
                border: none;
                font-size: 1.5rem;
                color: var(--gray-color);
                cursor: pointer;
                padding: 0;
                width: 30px;
                height: 30px;
            }
            
            .panel-content {
                flex: 1;
                overflow-y: auto;
                padding: 20px;
            }
            
            .notifications-list {
                margin-bottom: 20px;
            }
            
            .notification-item {
                display: flex;
                align-items: flex-start;
                gap: 15px;
                padding: 15px;
                border-radius: 8px;
                margin-bottom: 10px;
                cursor: pointer;
                transition: background-color 0.3s;
            }
            
            .notification-item:hover {
                background-color: #f8f9fa;
            }
            
            .notification-item.unread {
                background-color: rgba(33, 150, 243, 0.05);
                border-left: 3px solid #2196f3;
            }
            
            .notification-icon {
                width: 40px;
                height: 40px;
                background-color: #f8f9fa;
                border-radius: 50%;
                display: flex;
                align-items: center;
                justify-content: center;
                color: var(--primary-color);
            }
            
            .notification-content {
                flex: 1;
            }
            
            .notification-content h4 {
                font-size: 0.9rem;
                margin-bottom: 5px;
                color: var(--dark-color);
            }
            
            .notification-content p {
                font-size: 0.8rem;
                color: var(--gray-color);
                margin-bottom: 5px;
                line-height: 1.4;
            }
            
            .notification-time {
                font-size: 0.7rem;
                color: #999;
            }
            
            .empty-notifications {
                text-align: center;
                padding: 40px 20px;
                color: var(--gray-color);
            }
            
            @media (max-width: 480px) {
                .notifications-panel {
                    width: 100%;
                    right: -100%;
                }
                
                #notificationContainer {
                    max-width: calc(100vw - 40px);
                }
            }
        </style>
    `;
    
    $('head').append(notificationCSS);
});