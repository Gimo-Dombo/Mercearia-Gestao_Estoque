document.addEventListener('DOMContentLoaded', function() {
    // Abrir modal de itens
    document.querySelectorAll('.btn-adicionar-item').forEach(btn => {
        btn.addEventListener('click', function() {
            const comandaId = this.closest('.comanda-card').dataset.comandaId;
            abrirModalItens(comandaId);
        });
    });
    
    // Abrir comanda
    document.querySelectorAll('.btn-abrir-comanda').forEach(btn => {
        btn.addEventListener('click', function() {
            const mesaId = this.dataset.mesaId;
            abrirComanda(mesaId);
        });
    });
    
    // Fechar comanda
    document.querySelectorAll('.btn-fechar-comanda').forEach(btn => {
        btn.addEventListener('click', function() {
            const comandaId = this.closest('.comanda-card').dataset.comandaId;
            if(confirm('Tem certeza que deseja fechar esta comanda?')) {
                fecharComanda(comandaId);
            }
        });
    });
    
    // Fechar modal
    document.querySelectorAll('.close-modal').forEach(btn => {
        btn.addEventListener('click', function() {
            document.querySelectorAll('.modal').forEach(modal => {
                modal.style.display = 'none';
            });
        });
    });
    
    // Mostrar campo de troco se for dinheiro
    document.getElementById('forma-pagamento').addEventListener('change', function() {
        const trocoGroup = document.getElementById('troco-group');
        if(this.value === 'dinheiro') {
            trocoGroup.style.display = 'block';
        } else {
            trocoGroup.style.display = 'none';
        }
    });
});

function abrirModalItens(comandaId) {
    fetch(`get_cardapio.php?comanda_id=${comandaId}`)
        .then(response => response.text())
        .then(html => {
            document.querySelector('.cardapio-container').innerHTML = html;
            document.getElementById('modal-itens').style.display = 'block';
        });
}

function abrirComanda(mesaId) {
    fetch('abrir_comanda.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            mesa_id: mesaId,
            funcionario_id: <?= $_SESSION['usuario_id'] ?>
        })
    })
    .then(response => response.json())
    .then(data => {
        if(data.success) {
            location.reload();
        } else {
            alert('Erro ao abrir comanda: ' + data.message);
        }
    });
}


function fecharComanda(comandaId) {
    fetch('fechar_comanda.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            comanda_id: comandaId
        })
    })
    .then(response => response.json())
    .then(data => {
        if(data.success) {
            location.reload();
        } else {
            alert('Erro ao fechar comanda: ' + data.message);
        }
    });
}