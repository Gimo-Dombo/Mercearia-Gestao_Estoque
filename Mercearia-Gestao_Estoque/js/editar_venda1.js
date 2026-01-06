// Sistema de Gerenciamento de Vendas
class VendaManager {
    constructor() {
        this.itemCount = <?= count($itens_venda) ?>;
        this.init();
    }

    init() {
        this.calcularTotalGeral();
        this.bindEvents();
    }

    bindEvents() {
        // Validação do formulário
        document.getElementById('formEditarVenda').addEventListener('submit', (e) => {
            if (!this.validarFormulario()) {
                e.preventDefault();
                this.mostrarToast('Por favor, corrija os erros no formulário', 'error');
            }
        });
    }

    adicionarItem() {
        const container = document.getElementById('itensContainer');
        const index = this.itemCount++;
        
        const itemHTML = `
            <div class="item-row" data-index="${index}">
                <div class="item-grid">
                    <div class="form-group">
                        <label>Produto</label>
                        <select name="itens[${index}][produto_id]" 
                                class="form-control select-produto" required 
                                onchange="vendaManager.atualizarProduto(this, ${index})">
                            <option value="">Selecione um produto</option>
                            <?php foreach ($produtos as $produto): ?>
                                <option value="<?= $produto['id'] ?>" 
                                    data-preco="<?= $produto['preco_venda'] ?>"
                                    data-estoque="<?= $produto['estoque_atual'] ?>">
                                    <?= htmlspecialchars($produto['nome']) ?> 
                                    - MZN <?= number_format($produto['preco_venda'], 2, ',', '.') ?>
                                    (Estoque: <?= $produto['estoque_atual'] ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Quantidade</label>
                        <input type="number" name="itens[${index}][quantidade]" 
                               class="form-control quantidade" 
                               value="1" 
                               min="0.001" step="0.001" required
                               onchange="vendaManager.calcularTotalItem(${index})">
                    </div>
                    
                    <div class="form-group">
                        <label>Preço Unitário</label>
                        <input type="number" name="itens[${index}][preco_unitario]" 
                               class="form-control preco-unitario" 
                               value="0" 
                               min="0" step="0.01" required
                               onchange="vendaManager.calcularTotalItem(${index})">
                    </div>
                    
                    <div class="form-group">
                        <label>Total</label>
                        <input type="text" class="form-control total-item" 
                               value="MZN 0,00" readonly>
                    </div>
                    
                    <div class="form-group item-actions">
                        <label>&nbsp;</label>
                        <button type="button" class="btn btn-danger btn-sm" 
                                onclick="vendaManager.removerItem(this)">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </div>
            </div>
        `;
        
        container.insertAdjacentHTML('beforeend', itemHTML);
    }

    removerItem(button) {
        const itemRow = button.closest('.item-row');
        if (document.querySelectorAll('.item-row').length > 1) {
            itemRow.remove();
            this.calcularTotalGeral();
        } else {
            this.mostrarToast('A venda deve ter pelo menos um item', 'warning');
        }
    }

    atualizarProduto(select, index) {
        const selectedOption = select.options[select.selectedIndex];
        const preco = selectedOption.getAttribute('data-preco');
        const estoque = selectedOption.getAttribute('data-estoque');
        
        const itemRow = document.querySelector(`[data-index="${index}"]`);
        const precoInput = itemRow.querySelector('.preco-unitario');
        const quantidadeInput = itemRow.querySelector('.quantidade');
        
        if (preco) {
            precoInput.value = parseFloat(preco).toFixed(2);
            quantidadeInput.max = estoque;
        }
        
        this.calcularTotalItem(index);
    }

    calcularTotalItem(index) {
        const itemRow = document.querySelector(`[data-index="${index}"]`);
        const quantidade = parseFloat(itemRow.querySelector('.quantidade').value) || 0;
        const precoUnitario = parseFloat(itemRow.querySelector('.preco-unitario').value) || 0;
        const totalItem = quantidade * precoUnitario;
        
        itemRow.querySelector('.total-item').value = `MZN ${totalItem.toFixed(2).replace('.', ',')}`;
        this.calcularTotalGeral();
    }

    calcularTotalGeral() {
        let subtotal = 0;
        
        document.querySelectorAll('.item-row').forEach(row => {
            const quantidade = parseFloat(row.querySelector('.quantidade').value) || 0;
            const precoUnitario = parseFloat(row.querySelector('.preco-unitario').value) || 0;
            subtotal += quantidade * precoUnitario;
        });
        
        const desconto = parseFloat(document.querySelector('input[name="desconto"]').value) || 0;
        const acrescimo = parseFloat(document.querySelector('input[name="acrescimo"]').value) || 0;
        const totalGeral = subtotal - desconto + acrescimo;
        
        document.getElementById('subtotal').textContent = `MZN ${subtotal.toFixed(2).replace('.', ',')}`;
        document.getElementById('totalGeral').textContent = `MZN ${totalGeral.toFixed(2).replace('.', ',')}`;
    }

    validarFormulario() {
        let isValid = true;
        
        // Verificar se há pelo menos um item
        const itens = document.querySelectorAll('.item-row');
        if (itens.length === 0) {
            this.mostrarToast('Adicione pelo menos um item à venda', 'error');
            isValid = false;
        }
        
        // Verificar se todos os itens estão preenchidos
        itens.forEach((item, index) => {
            const produtoSelect = item.querySelector('.select-produto');
            const quantidade = item.querySelector('.quantidade');
            const preco = item.querySelector('.preco-unitario');
            
            if (!produtoSelect.value) {
                this.mostrarToast(`Selecione um produto para o item ${index + 1}`, 'error');
                isValid = false;
            }
            
            if (!quantidade.value || parseFloat(quantidade.value) <= 0) {
                this.mostrarToast(`Informe uma quantidade válida para o item ${index + 1}`, 'error');
                isValid = false;
            }
            
            if (!preco.value || parseFloat(preco.value) <= 0) {
                this.mostrarToast(`Informe um preço válido para o item ${index + 1}`, 'error');
                isValid = false;
            }
        });
        
        return isValid;
    }

    mostrarToast(mensagem, tipo = 'info') {
        // Implementar sistema de toast notifications
        alert(mensagem);
    }
}

// Inicializar gerenciador de vendas
const vendaManager = new VendaManager();

// Funções globais para chamadas inline
function adicionarItem() {
    vendaManager.adicionarItem();
}

function atualizarProduto(select, index) {
    vendaManager.atualizarProduto(select, index);
}

function calcularTotalItem(index) {
    vendaManager.calcularTotalItem(index);
}

function removerItem(button) {
    vendaManager.removerItem(button);
}

function calcularTotalGeral() {
    vendaManager.calcularTotalGeral();
}