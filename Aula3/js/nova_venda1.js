document.addEventListener('DOMContentLoaded', function() {
    // Selecionar elementos
    const produtoItems = document.querySelectorAll('.produto-item');
    const itensVenda = document.getElementById('itens-venda');
    const vendaTotal = document.getElementById('venda-total');
    const itensJson = document.getElementById('itens-json');
    const finalizarVenda = document.getElementById('finalizar-venda');
    const produtoSearch = document.getElementById('produto-search');
    
    // Array para armazenar itens da venda
    let itens = [];
    
    // Adicionar produto à venda
    produtoItems.forEach(item => {
        const addButton = item.querySelector('.add-produto');
        
        addButton.addEventListener('click', function() {
            const id = parseInt(item.dataset.id);
            const nome = item.querySelector('.produto-nome').textContent;
            const preco = parseFloat(item.dataset.preco);
            const estoque = parseInt(item.dataset.estoque);
            
            // Verificar se já existe na venda
            const existingItem = itens.find(i => i.id === id);
            
            if (existingItem) {
                if (existingItem.quantidade >= estoque) {
                    alert('Quantidade em estoque insuficiente!');
                    return;
                }
                existingItem.quantidade += 1;
                existingItem.subtotal = existingItem.quantidade * preco;
            } else {
                if (estoque < 1) {
                    alert('Produto sem estoque disponível!');
                    return;
                }
                itens.push({
                    id: id,
                    nome: nome,
                    preco: preco,
                    quantidade: 1,
                    subtotal: preco
                });
            }
            
            updateItensVenda();
        });
    });
    
    // Atualizar lista de itens da venda
    function updateItensVenda() {
        // Calcular total
        const total = itens.reduce((sum, item) => sum + item.subtotal, 0);
        
        // Atualizar total
        vendaTotal.textContent = total.toFixed(2).replace('.', ',');
        
        // Atualizar JSON hidden
        itensJson.value = JSON.stringify(itens);
        
        // Habilitar/desabilitar botão finalizar
        finalizarVenda.disabled = itens.length === 0;
        
        // Atualizar lista visual
        if (itens.length === 0) {
            itensVenda.innerHTML = '<p class="empty-message">Nenhum produto adicionado</p>';
            return;
        }
        
        let html = '';
        itens.forEach((item, index) => {
            html += `
                <div class="item-venda" data-id="${item.id}">
                    <div class="item-info">
                        <div class="item-nome">${item.nome}</div>
                        <div class="item-preco">${item.preco.toFixed(2).replace('.', ',')} MZN/un</div>
                    </div>
                    <input type="number" class="item-quantidade" min="1" value="${item.quantidade}" 
                           data-index="${index}">
                    <div class="item-subtotal">${item.subtotal.toFixed(2).replace('.', ',')} MZN</div>
                    <i class="fas fa-times remove-item" data-index="${index}"></i>
                </div>
            `;
        });
        
        itensVenda.innerHTML = html;
        
        // Adicionar eventos aos novos elementos
        document.querySelectorAll('.item-quantidade').forEach(input => {
            input.addEventListener('change', function() {
                const index = parseInt(this.dataset.index);
                const newQuantity = parseInt(this.value);
                
                if (newQuantity < 1) {
                    this.value = 1;
                    return;
                }
                
                itens[index].quantidade = newQuantity;
                itens[index].subtotal = newQuantity * itens[index].preco;
                updateItensVenda();
            });
        });
        
        document.querySelectorAll('.remove-item').forEach(icon => {
            icon.addEventListener('click', function() {
                const index = parseInt(this.dataset.index);
                itens.splice(index, 1);
                updateItensVenda();
            });
        });
    }
    
    // Busca de produtos
    produtoSearch.addEventListener('input', function() {
        const searchTerm = this.value.toLowerCase();
        
        produtoItems.forEach(item => {
            const nome = item.querySelector('.produto-nome').textContent.toLowerCase();
            if (nome.includes(searchTerm)) {
                item.style.display = 'flex';
            } else {
                item.style.display = 'none';
            }
        });
    });
    
    // Cancelar venda
    document.getElementById('cancelar-venda').addEventListener('click', function() {
        if (itens.length > 0 && !confirm('Deseja realmente cancelar esta venda?')) {
            return;
        }
        window.location.href = 'vendas.php';
    });
});