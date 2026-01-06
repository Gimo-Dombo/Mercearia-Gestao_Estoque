document.addEventListener('DOMContentLoaded', function() {
    // Atualizar pedidos a cada 30 segundos
    setInterval(atualizarPedidos, 30000);
    
    // Botões de ação
    document.addEventListener('click', function(e) {
        if (e.target.classList.contains('btn-iniciar-preparo')) {
            const itemId = e.target.closest('.pedido-card').dataset.itemId;
            atualizarStatusPedido(itemId, 'preparando');
        }
        
        if (e.target.classList.contains('btn-finalizar-preparo')) {
            const itemId = e.target.closest('.pedido-card').dataset.itemId;
            atualizarStatusPedido(itemId, 'pronto');
        }
    });
});

function atualizarPedidos() {
    fetch('php/get_pedidos_cozinha.php')
        .then(response => response.json())
        .then(data => {
            // Atualizar lista de pedidos pendentes/preparando
            // E lista de pedidos prontos
        });
}

function atualizarStatusPedido(itemId, novoStatus) {
    fetch('php/atualizar_pedido.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            item_id: itemId,
            novo_status: novoStatus
        })
    })
    .then(response => response.json())
    .then(data => {
        if(data.success) {
            location.reload();
        } else {
            alert('Erro ao atualizar pedido: ' + data.message);
        }
    });
}