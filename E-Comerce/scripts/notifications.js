// scripts/notifications.js
class NotificationSystem {
    constructor() {
        this.ws = null;
        this.reconnectAttempts = 0;
        this.maxReconnectAttempts = 5;
        this.reconnectDelay = 3000;
        this.notifications = [];
        this.unreadCount = 0;
        this.userId = null;
        this.token = null;
    }
    
    init(userId, token) {
        this.userId = userId;
        this.token = token;
        
        this.loadNotifications();
        this.connectWebSocket();
        this.setupEventListeners();
        this.renderNotificationBadge();
    }
    
    connectWebSocket() {
        const protocol = window.location.protocol === 'https:' ? 'wss:' : 'ws:';
        const wsUrl = `${protocol}//${window.location.host}/ws/notifications?token=${this.token}`;
        
        this.ws = new WebSocket(wsUrl);
        
        this.ws.onopen = () => {
            console.log('WebSocket conectado');
            this.reconnectAttempts = 0;
            
            // Enviar identificação do usuário
            this.ws.send(JSON.stringify({
                type: 'identify',
                user_id: this.userId
            }));
        };
        
        this.ws.onmessage = (event) => {
            const data = JSON.parse(event.data);
            this.handleMessage(data);
        };
        
        this.ws.onclose = () => {
            console.log('WebSocket desconectado');
            this.attemptReconnect();
        };
        
        this.ws.onerror = (error) => {
            console.error('WebSocket error:', error);
        };
    }
    
    attemptReconnect() {
        if (this.reconnectAttempts < this.maxReconnectAttempts) {
            this.reconnectAttempts++;
            console.log(`Tentando reconectar... (${this.reconnectAttempts}/${this.maxReconnectAttempts})`);
            
            setTimeout(() => {
                this.connectWebSocket();
            }, this.reconnectDelay * this.reconnectAttempts);
        } else {
            console.error('Falha na reconexão do WebSocket');
            // Mudar para polling
            this.startPolling();
        }
    }
    
    startPolling() {
        console.log('Iniciando polling de notificações...');
        
        // Verificar novas notificações a cada 30 segundos
        setInterval(() => {
            this.fetchNotifications();
        }, 30000);
    }
    
    handleMessage(data) {
        switch (data.type) {
            case 'notification':
                this.addNotification(data.notification);
                break;
                
            case 'order_update':
                this.showOrderUpdate(data.order);
                break;
                
            case 'chat_message':
                this.showChatMessage(data.message);
                break;
                
            case 'live_stream_started':
                this.showLiveStreamNotification(data.stream);
                break;
                
            case 'system_alert':
                this.showSystemAlert(data.alert);
                break;
        }
    }
    
    async fetchNotifications() {
        try {
            const response = await fetch(`/api/notifications.php?user_id=${this.userId}`, {
                headers: {
                    'Authorization': `Bearer ${this.token}`
                }
            });
            
            const data = await response.json();
            
            if (data.success) {
                this.notifications = data.data.notifications;
                this.unreadCount = data.data.unread_count;
                this.renderNotificationBadge();
            }
        } catch (error) {
            console.error('Erro ao buscar notificações:', error);
        }
    }
    
    async loadNotifications() {
        await this.fetchNotifications();
    }
    
    addNotification(notification) {
        // Adicionar no início da lista
        this.notifications.unshift(notification);
        
        if (!notification.is_read) {
            this.unreadCount++;
        }
        
        this.renderNotificationBadge();
        this.showNotificationToast(notification);
        
        // Salvar no localStorage
        this.saveToLocalStorage();
    }
    
    showNotificationToast(notification) {
        const toast = document.createElement('div');
        toast.className = 'notification-toast';
        toast.dataset.id = notification.id;
        
        toast.innerHTML = `
            <div class="toast-icon">
                <i class="${notification.icon || 'fas fa-bell'}"></i>
            </div>
            <div class="toast-content">
                <h4>${notification.title}</h4>
                <p>${notification.message}</p>
                <span class="toast-time">Agora mesmo</span>
            </div>
            <button class="toast-close">&times;</button>
        `;
        
        document.getElementById('notificationContainer').appendChild(toast);
        
        // Mostrar toast
        setTimeout(() => {
            toast.classList.add('show');
        }, 100);
        
        // Auto-remover após 5 segundos
        setTimeout(() => {
            toast.classList.remove('show');
            setTimeout(() => toast.remove(), 300);
        }, 5000);
        
        // Fechar toast
        toast.querySelector('.toast-close').addEventListener('click', () => {
            toast.classList.remove('show');
            setTimeout(() => toast.remove(), 300);
        });
        
        // Clicar no toast marca como lida
        toast.addEventListener('click', () => {
            this.markAsRead(notification.id);
            this.openNotificationsPanel();
        });
    }
    
    showOrderUpdate(order) {
        const notification = {
            id: 'order_' + order.id + '_' + Date.now(),
            title: 'Atualização do Pedido',
            message: `Pedido #${order.order_number} foi atualizado para: ${this.getOrderStatusLabel(order.status)}`,
            icon: 'fas fa-shopping-bag',
            action_url: `/orders/${order.id}`,
            is_read: false,
            created_at: new Date().toISOString()
        };
        
        this.addNotification(notification);
    }
    
    showChatMessage(message) {
        // Se o usuário não estiver na página do chat, mostrar notificação
        if (!window.location.pathname.includes('/chat/')) {
            const notification = {
                id: 'chat_' + message.id,
                title: 'Nova Mensagem',
                message: `${message.user_name}: ${message.message.substring(0, 50)}...`,
                icon: 'fas fa-comment',
                action_url: `/chat/${message.stream_id}`,
                is_read: false,
                created_at: message.created_at
            };
            
            this.addNotification(notification);
        }
    }
    
    showLiveStreamNotification(stream) {
        const notification = {
            id: 'live_' + stream.id,
            title: 'Live Iniciada',
            message: `${stream.seller_name} iniciou uma live: ${stream.title}`,
            icon: 'fas fa-video',
            action_url: `/live/${stream.id}`,
            is_read: false,
            created_at: new Date().toISOString()
        };
        
        this.addNotification(notification);
    }
    
    showSystemAlert(alert) {
        const notification = {
            id: 'system_' + Date.now(),
            title: alert.title || 'Alerta do Sistema',
            message: alert.message,
            icon: alert.icon || 'fas fa-exclamation-triangle',
            action_url: alert.action_url,
            is_read: false,
            created_at: new Date().toISOString()
        };
        
        this.addNotification(notification);
    }
    
    getOrderStatusLabel(status) {
        const labels = {
            'pending': 'Pendente',
            'confirmed': 'Confirmado',
            'processing': 'Em Processamento',
            'shipped': 'Enviado',
            'delivered': 'Entregue',
            'cancelled': 'Cancelado'
        };
        
        return labels[status] || status;
    }
    
    renderNotificationBadge() {
        const badge = document.getElementById('notificationBadge');
        const bell = document.querySelector('.notification-bell');
        
        if (badge) {
            badge.textContent = this.unreadCount;
            badge.style.display = this.unreadCount > 0 ? 'flex' : 'none';
        }
        
        if (bell && this.unreadCount > 0) {
            bell.classList.add('has-notifications');
        } else if (bell) {
            bell.classList.remove('has-notifications');
        }
    }
    
    openNotificationsPanel() {
        if (document.getElementById('notificationsPanel')) {
            return;
        }
        
        const panel = document.createElement('div');
        panel.id = 'notificationsPanel';
        panel.className = 'notifications-panel';
        
        panel.innerHTML = `
            <div class="panel-header">
                <h3>Notificações</h3>
                <div class="panel-actions">
                    <button id="markAllReadBtn" class="btn-small btn-outline">
                        Marcar todas como lidas
                    </button>
                    <button class="panel-close">&times;</button>
                </div>
            </div>
            <div class="panel-content">
                <div class="notifications-list">
                    ${this.generateNotificationsList()}
                </div>
                ${this.notifications.length === 0 ? 
                    '<div class="empty-notifications"><p>Nenhuma notificação</p></div>' : ''}
            </div>
        `;
        
        document.body.appendChild(panel);
        
        // Mostrar panel
        setTimeout(() => {
            panel.classList.add('show');
        }, 10);
        
        // Configurar eventos
        panel.querySelector('.panel-close').addEventListener('click', () => {
            this.closeNotificationsPanel();
        });
        
        panel.querySelector('#markAllReadBtn')?.addEventListener('click', () => {
            this.markAllAsRead();
        });
        
        // Clicar fora para fechar
        document.addEventListener('click', (e) => {
            if (!panel.contains(e.target) && !e.target.closest('.notification-bell')) {
                this.closeNotificationsPanel();
            }
        });
    }
    
    closeNotificationsPanel() {
        const panel = document.getElementById('notificationsPanel');
        if (panel) {
            panel.classList.remove('show');
            setTimeout(() => panel.remove(), 300);
        }
    }
    
    generateNotificationsList() {
        if (this.notifications.length === 0) {
            return '';
        }
        
        let html = '';
        
        this.notifications.forEach(notification => {
            const timeAgo = this.getTimeAgo(notification.created_at);
            const unreadClass = !notification.is_read ? 'unread' : '';
            
            html += `
                <div class="notification-item ${unreadClass}" data-id="${notification.id}">
                    <div class="notification-icon">
                        <i class="${notification.icon || 'fas fa-bell'}"></i>
                    </div>
                    <div class="notification-content">
                        <h4>${notification.title}</h4>
                        <p>${notification.message}</p>
                        <span class="notification-time">${timeAgo}</span>
                    </div>
                    ${!notification.is_read ? 
                        '<div class="notification-dot"></div>' : ''}
                </div>
            `;
        });
        
        return html;
    }
    
    getTimeAgo(timestamp) {
        const now = new Date();
        const past = new Date(timestamp);
        const diff = now - past;
        
        const minute = 60 * 1000;
        const hour = 60 * minute;
        const day = 24 * hour;
        const week = 7 * day;
        
        if (diff < minute) {
            return 'Agora mesmo';
        } else if (diff < hour) {
            const minutes = Math.floor(diff / minute);
            return `há ${minutes} min`;
        } else if (diff < day) {
            const hours = Math.floor(diff / hour);
            return `há ${hours} h`;
        } else if (diff < week) {
            const days = Math.floor(diff / day);
            return `há ${days} dia${days > 1 ? 's' : ''}`;
        } else {
            return past.toLocaleDateString('pt-BR');
        }
    }
    
    async markAsRead(notificationId) {
        try {
            const response = await fetch(`/api/notifications/mark-read.php`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Authorization': `Bearer ${this.token}`
                },
                body: JSON.stringify({ notification_id: notificationId })
            });
            
            const data = await response.json();
            
            if (data.success) {
                const notification = this.notifications.find(n => n.id === notificationId);
                if (notification && !notification.is_read) {
                    notification.is_read = true;
                    this.unreadCount--;
                    this.renderNotificationBadge();
                }
            }
        } catch (error) {
            console.error('Erro ao marcar como lida:', error);
        }
    }
    
    async markAllAsRead() {
        try {
            const response = await fetch(`/api/notifications/mark-all-read.php`, {
                method: 'POST',
                headers: {
                    'Authorization': `Bearer ${this.token}`
                }
            });
            
            const data = await response.json();
            
            if (data.success) {
                this.notifications.forEach(notification => {
                    notification.is_read = true;
                });
                
                this.unreadCount = 0;
                this.renderNotificationBadge();
                this.closeNotificationsPanel();
            }
        } catch (error) {
            console.error('Erro ao marcar todas como lidas:', error);
        }
    }
    
    saveToLocalStorage() {
        try {
            localStorage.setItem('notifications', JSON.stringify(this.notifications));
            localStorage.setItem('notifications_unread', this.unreadCount.toString());
        } catch (error) {
            console.error('Erro ao salvar notificações:', error);
        }
    }
    
    loadFromLocalStorage() {
        try {
            const saved = localStorage.getItem('notifications');
            const unread = localStorage.getItem('notifications_unread');
            
            if (saved) {
                this.notifications = JSON.parse(saved);
                this.unreadCount = parseInt(unread) || 0;
            }
        } catch (error) {
            console.error('Erro ao carregar notificações:', error);
        }
    }
    
    setupEventListeners() {
        // Botão de notificações
        document.addEventListener('click', (e) => {
            const bell = e.target.closest('.notification-bell');
            if (bell) {
                e.preventDefault();
                this.openNotificationsPanel();
            }
        });
        
        // Clicar em uma notificação
        document.addEventListener('click', (e) => {
            const notificationItem = e.target.closest('.notification-item');
            if (notificationItem) {
                const notificationId = notificationItem.dataset.id;
                const notification = this.notifications.find(n => n.id === notificationId);
                
                if (notification) {
                    this.markAsRead(notificationId);
                    
                    if (notification.action_url) {
                        window.location.href = notification.action_url;
                    }
                }
            }
        });
        
        // Atualizar notificações periodicamente
        setInterval(() => {
            this.fetchNotifications();
        }, 60000); // A cada minuto
    }
}

// Inicializar sistema de notificações
let notificationSystem = null;

document.addEventListener('DOMContentLoaded', () => {
    const userId = document.body.dataset.userId;
    const token = document.body.dataset.userToken;
    
    if (userId && token) {
        notificationSystem = new NotificationSystem();
        notificationSystem.init(userId, token);
        window.notificationSystem = notificationSystem;
    }
});