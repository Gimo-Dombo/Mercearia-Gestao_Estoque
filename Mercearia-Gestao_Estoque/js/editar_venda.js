// editar_venda.js - Funcionalidades para Edição de Vendas

class EditarVendaManager {
    constructor() {
        this.itemCount = <?= count($itens_venda) ?>;
        this.init();
    }

    init() {
        this.setupEventListeners();
        this.calcularTotalGeral();
    }

    setupEventListeners() {
        // Event listeners para cálculos em tempo real
        document.addEventListener('input', this.debounce(() => {
            this.calcularTotalGeral();
        }, 300));
    }

    adicionarItem() {
        const container = document.getElementById('itensContainer');
        const newIndex = this.itemCount++;
        
        const itemHTML = `
            <div class="item-row" data-index="${newIndex}">
                <div class="item-grid">
                    <div class="form-group">
                        <label>Produto</label>
                        <select name="itens[${newIndex}][produto_id]" 
                                class="form-control select-produto" required 
                                onchange="editarVendaManager.atualizarProduto(this, ${newIndex})">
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
                        <input type="number" name="itens[${newIndex}][quantidade]" 
                               class="form-control quantidade" 
                               value="1" 
                               min="0.001" step="0.001" required
                               onchange="editarVendaManager.calcularTotalItem(${newIndex})">
                    </div>
                    
                    <div class="form-group">
                        <label>Preço Unitário</label>
                        <input type="number" name="itens[${newIndex}][preco_unitario]" 
                               class="form-control preco-unitario" 
                               value="0" 
                               min="0" step="0.01" required
                               onchange="editarVendaManager.calcularTotalItem(${newIndex})">
                    </div>
                    
                    <div class="form-group">
                        <label>Total</label>
                        <input type="text" class="form-control total-item" 
                               value="MZN 0,00" readonly>
                    </div>
                    
                    <div class="form-group item-actions">
                        <label>&nbsp;</label>
                        <button type="button" class="btn btn-danger btn-sm" 
                                onclick="editarVendaManager.removerItem(this)">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </div>
            </div>
        `;
        
        container.insertAdjacentHTML('beforeend', itemHTML);
        
        // Animar entrada do novo item
        const newItem = container.lastElementChild;
        newItem.style.opacity = '0';
        newItem.style.transform = 'translateY(-10px)';
        
        requestAnimationFrame(() => {
            newItem.style.transition = 'all 0.3s ease';
            newItem.style.opacity = '1';
            newItem.style.transform = 'translateY(0)';
        });
    }

    removerItem(button) {
        const itemRow = button.closest('.item-row');
        const container = document.getElementById('itensContainer');
        
        if (container.children.length <= 1) {
            alert('A venda deve ter pelo menos um item.');
            return;
        }
        
        // Animar saída do item
        itemRow.style.transition = 'all 0.3s ease';
        itemRow.style.opacity = '0';
        itemRow.style.transform = 'translateX(-100%)';
        
        setTimeout(() => {
            itemRow.remove();
            this.calcularTotalGeral();
            this.renumerarItens();
        }, 300);
    }

    renumerarItens() {
        const container = document.getElementById('itensContainer');
        const items = container.querySelectorAll('.item-row');
        
        items.forEach((item, index) => {
            const inputs = item.querySelectorAll('[name]');
            inputs.forEach(input => {
                const name = input.getAttribute('name');
                const newName = name.replace(/itens\[\d+\]/, `itens[${index}]`);
                input.setAttribute('name', newName);
            });
            
            // Atualizar event listeners
            const quantidadeInput = item.querySelector('.quantidade');
            const precoInput = item.querySelector('.preco-unitario');
            const produtoSelect = item.querySelector('.select-produto');
            
            quantidadeInput.setAttribute('onchange', `editarVendaManager.calcularTotalItem(${index})`);
            precoInput.setAttribute('onchange', `editarVendaManager.calcularTotalItem(${index})`);
            produtoSelect.setAttribute('onchange', `editarVendaManager.atualizarProduto(this, ${index})`);
            
            item.setAttribute('data-index', index);
        });
        
        this.itemCount = items.length;
    }

    atualizarProduto(select, index) {
        const selectedOption = select.options[select.selectedIndex];
        const preco = selectedOption.getAttribute('data-preco');
        const estoque = selectedOption.getAttribute('data-estoque');
        
        const itemRow = select.closest('.item-row');
        const precoInput = itemRow.querySelector('.preco-unitario');
        const quantidadeInput = itemRow.querySelector('.quantidade');
        
        if (preco && preco > 0) {
            precoInput.value = parseFloat(preco).toFixed(2);
        }
        
        // Validar estoque
        if (estoque && parseFloat(quantidadeInput.value) > parseFloat(estoque)) {
            alert(`Estoque insuficiente! Disponível: ${estoque}`);
            quantidadeInput.value = estoque;
        }
        
        this.calcularTotalItem(index);
    }

    calcularTotalItem(index) {
        const itemRow = document.querySelector(`.item-row[data-index="${index}"]`);
        if (!itemRow) return;
        
        const quantidadeInput = itemRow.querySelector('.quantidade');
        const precoInput = itemRow.querySelector('.preco-unitario');
        const totalInput = itemRow.querySelector('.total-item');
        
        const quantidade = parseFloat(quantidadeInput.value) || 0;
        const preco = parseFloat(precoInput.value) || 0;
        const total = quantidade * preco;
        
        totalInput.value = `MZN ${total.toLocaleString('pt-PT', {minimumFractionDigits: 2})}`;
        
        this.calcularTotalGeral();
    }

    calcularTotalGeral() {
        let subtotal = 0;
        
        // Calcular subtotal dos itens
        const totalInputs = document.querySelectorAll('.total-item');
        totalInputs.forEach(input => {
            const valorTexto = input.value.replace('MZN ', '').replace(/\./g, '').replace(',', '.');
            const valor = parseFloat(valorTexto) || 0;
            subtotal += valor;
        });
        
        // Obter desconto e acréscimo
        const descontoInput = document.querySelector('input[name="desconto"]');
        const acrescimoInput = document.querySelector('input[name="acrescimo"]');
        
        const desconto = parseFloat(descontoInput.value) || 0;
        const acrescimo = parseFloat(acrescimoInput.value) || 0;
        
        // Calcular total geral
        const totalGeral = subtotal - desconto + acrescimo;
        
        // Atualizar displays
        document.getElementById('subtotal').textContent = 
            `MZN ${subtotal.toLocaleString('pt-PT', {minimumFractionDigits: 2})}`;
        document.getElementById('totalGeral').textContent = 
            `MZN ${totalGeral.toLocaleString('pt-PT', {minimumFractionDigits: 2})}`;
    }

    validarFormulario() {
        const itensContainer = document.getElementById('itensContainer');
        const itens = itensContainer.querySelectorAll('.item-row');
        
        if (itens.length === 0) {
            alert('Adicione pelo menos um item à venda.');
            return false;
        }
        
        let valido = true;
        itens.forEach((item, index) => {
            const produtoSelect = item.querySelector('.select-produto');
            const quantidadeInput = item.querySelector('.quantidade');
            const precoInput = item.querySelector('.preco-unitario');
            
            if (!produtoSelect.value) {
                alert(`Selecione um produto para o item ${index + 1}`);
                valido = false;
                return;
            }
            
            if (!quantidadeInput.value || parseFloat(quantidadeInput.value) <= 0) {
                alert(`Informe uma quantidade válida para o item ${index + 1}`);
                valido = false;
                return;
            }
            
            if (!precoInput.value || parseFloat(precoInput.value) <= 0) {
                alert(`Informe um preço válido para o item ${index + 1}`);
                valido = false;
                return;
            }
        });
        
        return valido;
    }

    debounce(func, wait) {
        let timeout;
        return function executedFunction(...args) {
            const later = () => {
                clearTimeout(timeout);
                func(...args);
            };
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
        };
    }

    // Métodos para integração com gráficos
    atualizarGraficos() {
        // Em produção, atualizaria os gráficos com novos dados
        console.log('Atualizando gráficos...');
    }

    // Exportar dados para relatório
    exportarParaRelatorio() {
        const dados = {
            venda_id: <?= $venda_id ?>,
            itens: this.obterDadosItens(),
            totais: this.obterDadosTotais()
        };
        
        return dados;
    }

    obterDadosItens() {
        const itens = [];
        const itemRows = document.querySelectorAll('.item-row');
        
        itemRows.forEach(row => {
            const produtoSelect = row.querySelector('.select-produto');
            const quantidadeInput = row.querySelector('.quantidade');
            const precoInput = row.querySelector('.preco-unitario');
            
            itens.push({
                produto_id: produtoSelect.value,
                produto_nome: produtoSelect.options[produtoSelect.selectedIndex]?.text,
                quantidade: quantidadeInput.value,
                preco_unitario: precoInput.value
            });
        });
        
        return itens;
    }

    obterDadosTotais() {
        return {
            subtotal: document.getElementById('subtotal').textContent,
            desconto: document.querySelector('input[name="desconto"]').value,
            acrescimo: document.querySelector('input[name="acrescimo"]').value,
            total: document.getElementById('totalGeral').textContent
        };
    }
}

// Funções globais
function adicionarItem() {
    window.editarVendaManager.adicionarItem();
}

function removerItem(button) {
    window.editarVendaManager.removerItem(button);
}

function calcularTotalItem(index) {
    window.editarVendaManager.calcularTotalItem(index);
}

function atualizarProduto(select, index) {
    window.editarVendaManager.atualizarProduto(select, index);
}

function calcularTotalGeral() {
    window.editarVendaManager.calcularTotalGeral();
}

function validarFormulario() {
    return window.editarVendaManager.validarFormulario();
}

// Inicializar quando o DOM estiver carregado
document.addEventListener('DOMContentLoaded', function() {
    window.editarVendaManager = new EditarVendaManager();
    
    // Adicionar validação ao formulário
    const form = document.getElementById('formEditarVenda');
    if (form) {
        form.addEventListener('submit', function(e) {
            if (!validarFormulario()) {
                e.preventDefault();
                return false;
            }
        });
    }
});

// Adicionar CSS para animações
const additionalStyles = `
.item-row {
    transition: all 0.3s ease;
}

.btn {
    transition: all 0.3s ease;
}

.form-control {
    transition: all 0.3s ease;
}

@keyframes pulse {
    0% { transform: scale(1); }
    50% { transform: scale(1.05); }
    100% { transform: scale(1); }
}

.btn-pulse {
    animation: pulse 0.5s ease;
}
`;

const styleSheet = document.createElement('style');
styleSheet.textContent = additionalStyles;
document.head.appendChild(styleSheet);