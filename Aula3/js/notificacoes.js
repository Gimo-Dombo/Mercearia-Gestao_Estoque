document.addEventListener('DOMContentLoaded', function() {
    // Deletar notificação individual
    document.querySelectorAll('.delete-notification').forEach(button => {
        button.addEventListener('click', function() {
            const notificationId = this.dataset.id;
            if (confirm('Deseja realmente excluir esta notificação?')) {
                fetch(`api/delete_notification.php?id=${notificationId}`, {
                    method: 'DELETE',
                    headers: {
                        'Content-Type': 'application/json'
                    }
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        this.closest('.notification-item').remove();
                        updateNotificationCount(-1);
                    } else {
                        alert('Erro ao excluir notificação: ' + (data.error || 'Erro desconhecido'));
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Erro ao excluir notificação');
                });
            }
        });
    });
    
    // Marcar todas como lidas
    document.getElementById('mark-all-read').addEventListener('click', function() {
        fetch('api/mark_notifications_read.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                document.querySelectorAll('.notification-item.unread').forEach(item => {
                    item.classList.remove('unread');
                });
                updateNotificationCount(-data.count);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Erro ao marcar notificações como lidas');
        });
    });
    
    // Deletar todas as notificações
    document.getElementById('delete-all').addEventListener('click', function() {
        if (confirm('Deseja realmente excluir TODAS as notificações?')) {
            fetch('api/delete_all_notifications.php', {
                method: 'DELETE',
                headers: {
                    'Content-Type': 'application/json'
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    document.querySelector('.notifications-container').innerHTML = `
                        <div class="empty-notifications">
                            <i class="fas fa-bell-slash"></i>
                            <p>Nenhuma notificação encontrada</p>
                        </div>
                    `;
                    updateNotificationCount(-data.count);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Erro ao excluir notificações');
            });
        }
    });
    
    // Atualizar contador de notificações no header
    function updateNotificationCount(change) {
        const badge = document.querySelector('.notification-badge');
        if (!badge) return;
        
        let count = parseInt(badge.textContent) || 0;
        count += change;
        
        if (count <= 0) {
            badge.remove();
        } else {
            badge.textContent = count;
            if (!badge.parentNode.contains(badge)) {
                document.querySelector('.nav-item .fa-bell').parentNode.appendChild(badge);
            }
        }
    }
});