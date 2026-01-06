document.addEventListener('DOMContentLoaded', function() {
    // Atualizar pedidos prontos a cada 30 segundos
    setInterval(atualizarPedidosProntos, 30000);
    
    // Botão entregar pedido
    document.addEventListener('click', function(e) {
        if (e.target.classList.contains('btn-entregar-pedido')) {
            const itemId = e.target.closest('.pedido-card').dataset.itemId;
            atualizarStatusPedido(itemId, 'entregue');
        }
        
        if (e.target.classList.contains('btn-ver-itens')) {
            const comandaId = e.target.closest('.comanda-card').dataset.comandaId;
            abrirModalItensComanda(comandaId);
        }
    });
    
    // Fechar modal
    document.querySelectorAll('.close-modal').forEach(btn => {
        btn.addEventListener('click', function() {
            document.getElementById('modal-itens-comanda').style.display = 'none';
        });
    });
});

function atualizarPedidosProntos() {
    fetch('php/get_pedidos_prontos.php')
        .then(response => response.json())
        .then(data => {
            // Atualizar lista de pedidos prontos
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

function abrirModalItensComanda(comandaId) {
    fetch(`php/get_itens_comanda.php?comanda_id=${comandaId}`)
        .then(response => response.text())
        .then(html => {
            document.querySelector('.itens-container').innerHTML = html;
            document.getElementById('modal-itens-comanda').style.display = 'block';
        });
}