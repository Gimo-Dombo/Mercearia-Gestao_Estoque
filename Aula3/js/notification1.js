class NotificationPoller {
    constructor() {
        this.lastId = 0;
        this.pollInterval = 5000; // 5 segundos
        this.init();
    }

    init() {
        this.poll();
        setInterval(() => this.poll(), this.pollInterval);
    }

    poll() {
        fetch(`notification_polling.php?last_id=${this.lastId}`)
            .then(response => response.json())
            .then(data => {
                if (data.notifications && data.notifications.length > 0) {
                    this.lastId = data.last_id;
                    this.handleNotifications(data.notifications);
                }
            });
    }

    handleNotifications(notifications) {
        notifications.forEach(notification => {
            this.showAlert(notification);
            this.updateNotificationBadge();
        });
    }

    showAlert(notification) {
        const alert = document.createElement('div');
        alert.className = 'notification-alert';
        alert.innerHTML = `
            <strong>Atividade Suspeita:</strong>
            <p>Usuário: ${notification.usuario_nome}</p>
            <p>Ação: ${notification.acao}</p>
            <p>Motivo: ${notification.suspicion}</p>
            <small>${notification.data_hora}</small>
        `;
        
        document.getElementById('notification-center').prepend(alert);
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
}

// Inicializar quando o DOM estiver pronto
document.addEventListener('DOMContentLoaded', () => {
    new NotificationPoller();
});