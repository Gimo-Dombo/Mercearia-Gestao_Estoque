// Verificar notificações a cada 30 segundos
setInterval(verificarNotificacoes, 30000);

function verificarNotificacoes() {
    fetch('php/verificar_notificacoes.php')
        .then(response => response.json())
        .then(data => {
            if (data.novas_notificacoes) {
                mostrarNotificacao(data.mensagem);
                
                // Atualizar contador de notificações
                const contador = document.getElementById('contador-notificacoes');
                if (contador) {
                    const atual = parseInt(contador.textContent) || 0;
                    contador.textContent = atual + data.novas_notificacoes;
                    contador.style.display = 'block';
                }
            }
        });
}

function mostrarNotificacao(mensagem) {
    // Criar elemento de notificação
    const notificacao = document.createElement('div');
    notificacao.className = 'notificacao';
    notificacao.textContent = mensagem;
    
    // Adicionar ao corpo do documento
    document.body.appendChild(notificacao);
    
    // Remover após 5 segundos
    setTimeout(() => {
        notificacao.remove();
    }, 5000);
}

