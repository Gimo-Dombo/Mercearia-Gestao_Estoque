class NotificationSystem {
    constructor() {
        this.socket = new WebSocket(`ws://${window.location.hostname}:8080`);
        this.notificationCenter = document.getElementById('notification-center');
        this.setupWebSocket();
    }

    setupWebSocket() {
        this.socket.onmessage = (event) => {
            const data = JSON.parse(event.data);
            
            if (data.type === 'alert') {
                this.showAlert(data.data);
                this.updateNotificationBadge();
            }
        };

        this.socket.onclose = () => {
            setTimeout(() => {
                new NotificationSystem(); // Reconectar
            }, 5000);
        };
    }

    showAlert(alertData) {
        const alert = document.createElement('div');
        alert.className = 'notification-alert';
        alert.innerHTML = `
            <strong>Atividade Suspeita:</strong>
            <p>Usuário: ${alertData.user}</p>
            <p>Ação: ${alertData.action}</p>
            <p>Motivo: ${alertData.reason}</p>
            <small>${alertData.time}</small>
        `;
        
        this.notificationCenter.prepend(alert);
        this.playAlertSound();
    }

    playAlertSound() {
        const audio = new Audio('notification.mp3');
        audio.play().catch(e => console.log("Autoplay bloqueado:", e));
    }

    updateNotificationBadge() {
        const badge = document.getElementById('notification-badge');
        const count = parseInt(badge.textContent) || 0;
        badge.textContent = count + 1;
        badge.style.display = 'inline-block';
    }

    markAsRead() {
        document.getElementById('notification-badge').style.display = 'none';
        fetch('api.php?action=mark_notifications_read')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    console.log("Notificações marcadas como lidas");
                }
            });
    }
}

// Inicializar quando o DOM estiver pronto
document.addEventListener('DOMContentLoaded', () => {
    if (window.Notification && Notification.permission !== "granted") {
        Notification.requestPermission();
    }
    
    new NotificationSystem();
});