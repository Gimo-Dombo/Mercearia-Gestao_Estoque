document.addEventListener('DOMContentLoaded', function() {
    const produtosList = document.querySelector('.produtos-list');
    const itensVenda = document.getElementById('itens-venda');
    const vendaTotal = document.getElementById('venda-total');
    const itensJson = document.getElementById('itens-json');
    const produtoSearch = document.getElementById('produto-search');
    const finalizarVenda = document.getElementById('finalizar-venda');
    
    let itens = [];
    let total = 0;
    
    // Busca de produtos
    produtoSearch.addEventListener('input', function() {
        const termo = this.value.toLowerCase();
        document.querySelectorAll('.produto-item').forEach(item => {
            const nome = item.querySelector('span').textContent.toLowerCase();
            item.style.display = nome.includes(termo) ? 'block' : 'none';
        });
    });
    
    // Adicionar produto
    produtosList.addEventListener('click', function(e) {
        if (e.target.classList.contains('add-produto')) {
            const produtoItem = e.target.closest('.produto-item');
            const id = parseInt(produtoItem.dataset.id);
            const preco = parseFloat(produtoItem.dataset.preco);
            const estoque = parseInt(produtoItem.dataset.estoque);
            
            // Verificar se já existe no carrinho
            const itemExistente = itens.find(item => item.id === id);
            
            if (itemExistente) {
                if (itemExistente.quantidade >= estoque) {
                    alert('Quantidade em estoque insuficiente');
                    return;
                }
                itemExistente.quantidade += 1;
                itemExistente.subtotal = itemExistente.quantidade * preco;
            } else {
                itens.push({
                    id: id,
                    nome: produtoItem.querySelector('span').textContent,
                    preco: preco,
                    quantidade: 1,
                    subtotal: preco
                });
            }
            
            atualizarItens();
        }
    });
    
    // Atualizar lista de itens
    function atualizarItens() {
        itensVenda.innerHTML = '';
        total = 0;
        
        if (itens.length === 0) {
            itensVenda.innerHTML = '<p class="empty-message">Nenhum produto adicionado</p>';
            finalizarVenda.disabled = true;
        } else {
            itens.forEach((item, index) => {
                total += item.subtotal;
                
                const itemElement = document.createElement('div');
                itemElement.className = 'item-venda';
                itemElement.innerHTML = `
                    <span>${item.nome}</span>
                    <div class="item-controls">
                        <input type="number" min="1" value="${item.quantidade}" 
                               data-index="${index}" class="item-quantidade">
                        <span>${item.subtotal.toFixed(2)} MZN</span>
                        <button type="button" data-index="${index}" class="btn btn-sm btn-remover">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                `;
                itensVenda.appendChild(itemElement);
            });
            
            finalizarVenda.disabled = false;
        }
        
        vendaTotal.textContent = total.toFixed(2);
        itensJson.value = JSON.stringify(itens);
    }
    
    // Alterar quantidade
    itensVenda.addEventListener('change', function(e) {
        if (e.target.classList.contains('item-quantidade')) {
            const index = parseInt(e.target.dataset.index);
            const novaQuantidade = parseInt(e.target.value);
            
            if (novaQuantidade < 1) {
                e.target.value = itens[index].quantidade;
                return;
            }
            
            itens[index].quantidade = novaQuantidade;
            itens[index].subtotal = novaQuantidade * itens[index].preco;
            atualizarItens();
        }
    });
    
    // Remover item
    itensVenda.addEventListener('click', function(e) {
        if (e.target.classList.contains('btn-remover') || e.target.closest('.btn-remover')) {
            const index = parseInt(e.target.dataset.index || e.target.closest('.btn-remover').dataset.index);
            itens.splice(index, 1);
            atualizarItens();
        }
    });
    
    // Cancelar venda
    document.getElementById('cancelar-venda').addEventListener('click', function() {
        if (confirm('Deseja realmente cancelar esta venda?')) {
            window.location.href = 'vendas.php';
        }
    });
});