document.addEventListener('DOMContentLoaded', function() {
    // Variáveis globais
    const produtosList = document.querySelector('.produtos-list');
    const itensVenda = document.getElementById('itens-venda');
    const vendaTotal = document.getElementById('venda-total');
    const itensJson = document.getElementById('itens-json');
    const finalizarVenda = document.getElementById('finalizar-venda');
    const produtoSearch = document.getElementById('produto-search');
    let itens = [];
    
    // Adicionar produto à venda
    produtosList.addEventListener('click', function(e) {
        if (e.target.classList.contains('add-produto') || e.target.closest('.add-produto')) {
            const produtoItem = e.target.closest('.produto-item');
            const produtoId = parseInt(produtoItem.dataset.id);
            const produtoNome = produtoItem.querySelector('.produto-nome').textContent;
            const produtoPreco = parseFloat(produtoItem.dataset.preco);
            const produtoEstoque = parseInt(produtoItem.dataset.estoque);
            
            // Verificar se já está na lista
            const itemExistente = itens.find(item => item.id === produtoId);
            
            if (itemExistente) {
                if (itemExistente.quantidade >= produtoEstoque) {
                    alert('Não há estoque suficiente para este produto!');
                    return;
                }
                itemExistente.quantidade += 1;
                itemExistente.subtotal = itemExistente.quantidade * itemExistente.preco;
            } else {
                if (produtoEstoque < 1) {
                    alert('Produto sem estoque disponível!');
                    return;
                }
                itens.push({
                    id: produtoId,
                    nome: produtoNome,
                    preco: produtoPreco,
                    quantidade: 1,
                    subtotal: produtoPreco
                });
            }
            
            atualizarItensVenda();
        }
    });
    
    // Remover item da venda
    itensVenda.addEventListener('click', function(e) {
        if (e.target.classList.contains('remove-item') || e.target.closest('.remove-item')) {
            const itemId = parseInt(e.target.closest('.item-venda').dataset.id);
            itens = itens.filter(item => item.id !== itemId);
            atualizarItensVenda();
        }
        
        if (e.target.classList.contains('increase-qty') || e.target.closest('.increase-qty')) {
            const itemId = parseInt(e.target.closest('.item-venda').dataset.id);
            const item = itens.find(item => item.id === itemId);
            const produtoItem = document.querySelector(`.produto-item[data-id="${itemId}"]`);
            const produtoEstoque = parseInt(produtoItem.dataset.estoque);
            
            if (item.quantidade >= produtoEstoque) {
                alert('Não há estoque suficiente para este produto!');
                return;
            }
            
            item.quantidade += 1;
            item.subtotal = item.quantidade * item.preco;
            atualizarItensVenda();
        }
        
        if (e.target.classList.contains('decrease-qty') || e.target.closest('.decrease-qty')) {
            const itemId = parseInt(e.target.closest('.item-venda').dataset.id);
            const item = itens.find(item => item.id === itemId);
            
            if (item.quantidade > 1) {
                item.quantidade -= 1;
                item.subtotal = item.quantidade * item.preco;
            } else {
                itens = itens.filter(item => item.id !== itemId);
            }
            
            atualizarItensVenda();
        }
    });
    
    // Atualizar lista de itens e total
    function atualizarItensVenda() {
        // Limpar lista
        itensVenda.innerHTML = '';
        
        if (itens.length === 0) {
            itensVenda.innerHTML = '<p class="empty-message">Nenhum produto adicionado</p>';
            finalizarVenda.disabled = true;
            vendaTotal.textContent = '0,00';
            itensJson.value = '[]';
            return;
        }
        
        // Adicionar itens
        let total = 0;
        
        itens.forEach(item => {
            total += item.subtotal;
            
            const itemElement = document.createElement('div');
            itemElement.className = 'item-venda';
            itemElement.dataset.id = item.id;
            itemElement.innerHTML = `
                <div class="item-info">
                    <span class="item-nome">${item.nome}</span>
                    <span class="item-preco">${item.preco.toFixed(2).replace('.', ',')} MZN/un</span>
                </div>
                <div class="item-qty">
                    <button type="button" class="btn btn-xs btn-secondary decrease-qty">
                        <i class="fas fa-minus"></i>
                    </button>
                    <span>${item.quantidade}</span>
                    <button type="button" class="btn btn-xs btn-secondary increase-qty">
                        <i class="fas fa-plus"></i>
                    </button>
                </div>
                <div class="item-subtotal">
                    ${item.subtotal.toFixed(2).replace('.', ',')} MZN
                </div>
                <div class="item-actions">
                    <button type="button" class="btn btn-xs btn-danger remove-item">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
            `;
            
            itensVenda.appendChild(itemElement);
        });
        
        // Atualizar total
        vendaTotal.textContent = total.toFixed(2).replace('.', ',');
        finalizarVenda.disabled = false;
        itensJson.value = JSON.stringify(itens);
    }
    
    // Busca de produtos
    produtoSearch.addEventListener('input', function() {
        const searchTerm = this.value.toLowerCase();
        const produtos = document.querySelectorAll('.produto-item');
        
        produtos.forEach(produto => {
            const nome = produto.querySelector('.produto-nome').textContent.toLowerCase();
            if (nome.includes(searchTerm)) {
                produto.style.display = 'block';
            } else {
                produto.style.display = 'none';
            }
        });
    });
    
    // Cancelar venda
    document.getElementById('cancelar-venda').addEventListener('click', function() {
        if (itens.length > 0 && !confirm('Deseja realmente cancelar esta venda? Todos os itens serão removidos.')) {
            return;
        }
        
        itens = [];
        atualizarItensVenda();
        document.getElementById('venda-form').reset();
    });
    
    // Simular leitor de código de barras
    document.getElementById('scan-barcode').addEventListener('click', function() {
        // Em produção, integrar com leitor real
        const codigo = prompt('Digite o código de barras ou escaneie:');
        if (codigo) {
            produtoSearch.value = codigo;
            produtoSearch.dispatchEvent(new Event('input'));
        }
    });
    
    // Validar formulário antes de enviar
    document.getElementById('venda-form').addEventListener('submit', function(e) {
        if (itens.length === 0) {
            e.preventDefault();
            alert('Adicione pelo menos um produto para finalizar a venda!');
            return;
        }
        
        if (!document.getElementById('forma_pagamento').value) {
            e.preventDefault();
            alert('Selecione a forma de pagamento!');
            return;
        }
    });
});