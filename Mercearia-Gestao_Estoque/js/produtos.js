// produtos.js - Funcionalidades avançadas para gerenciamento de produtos

class ProdutoManager {
    constructor() {
        this.init();
    }

    init() {
        this.setupEventListeners();
        this.setupRealTimeValidation();
        this.setupImageUpload();
        this.updateSummary();
        this.setupAutoSave();
    }

    setupEventListeners() {
        // Máscara para preço
        document.getElementById('preco').addEventListener('input', (e) => {
            this.formatPrice(e.target);
        });

        // Validação de estoque mínimo
        document.getElementById('quantidade').addEventListener('input', (e) => {
            this.validateStock(e.target);
        });

        document.getElementById('estoque_minimo').addEventListener('input', (e) => {
            this.validateStock(e.target);
        });

        // Atualizar resumo em tempo real
        const inputsToWatch = ['nome', 'preco', 'quantidade', 'estoque_minimo', 'categoria_id'];
        inputsToWatch.forEach(id => {
            const element = document.getElementById(id);
            if (element) {
                element.addEventListener('input', () => this.updateSummary());
                element.addEventListener('change', () => this.updateSummary());
            }
        });

        // Scanner de código de barras (simulado)
        document.getElementById('codigo_barras').addEventListener('keydown', (e) => {
            if (e.key === 'Enter') {
                this.simulateBarcodeScan();
            }
        });

        // Modal de preview
        this.setupPreviewModal();
    }

    setupRealTimeValidation() {
        // Validação de nome único (simulada)
        document.getElementById('nome').addEventListener('blur', (e) => {
            this.validateProductName(e.target.value);
        });

        // Validação de data de validade
        document.getElementById('data_validade').addEventListener('change', (e) => {
            this.validateExpiryDate(e.target.value);
        });
    }

    setupImageUpload() {
        const imageInput = document.getElementById('imagem');
        const imagePreview = document.getElementById('imagePreview');

        imageInput.addEventListener('change', (e) => {
            const file = e.target.files[0];
            if (file) {
                this.previewImage(file, imagePreview);
            }
        });

        // Drag and drop
        imagePreview.addEventListener('dragover', (e) => {
            e.preventDefault();
            imagePreview.style.borderColor = 'var(--primary-color)';
            imagePreview.style.backgroundColor = 'var(--primary-light)';
        });

        imagePreview.addEventListener('dragleave', (e) => {
            e.preventDefault();
            imagePreview.style.borderColor = '';
            imagePreview.style.backgroundColor = '';
        });

        imagePreview.addEventListener('drop', (e) => {
            e.preventDefault();
            imagePreview.style.borderColor = '';
            imagePreview.style.backgroundColor = '';
            
            const file = e.dataTransfer.files[0];
            if (file && file.type.startsWith('image/')) {
                imageInput.files = e.dataTransfer.files;
                this.previewImage(file, imagePreview);
            }
        });
    }

    previewImage(file, previewElement) {
        if (file.size > 2 * 1024 * 1024) {
            this.showNotification('A imagem deve ter no máximo 2MB', 'error');
            return;
        }

        const reader = new FileReader();
        reader.onload = (e) => {
            previewElement.innerHTML = '';
            const img = document.createElement('img');
            img.src = e.target.result;
            img.alt = 'Preview da imagem do produto';
            previewElement.appendChild(img);
            previewElement.classList.add('has-image');
        };
        reader.readAsDataURL(file);
    }

    formatPrice(input) {
        let value = input.value.replace(/[^\d,]/g, '');
        
        // Garantir que há apenas uma vírgula
        const parts = value.split(',');
        if (parts.length > 2) {
            value = parts[0] + ',' + parts.slice(1).join('');
        }
        
        // Limitar a 2 casas decimais
        if (parts[1] && parts[1].length > 2) {
            value = parts[0] + ',' + parts[1].substring(0, 2);
        }
        
        input.value = value;
    }

    validateStock(input) {
        const quantidade = document.getElementById('quantidade');
        const estoqueMinimo = document.getElementById('estoque_minimo');
        
        if (quantidade.value && estoqueMinimo.value) {
            const quant = parseInt(quantidade.value);
            const min = parseInt(estoqueMinimo.value);
            
            if (quant < min) {
                this.showFieldWarning(quantidade, 'Estoque abaixo do mínimo definido');
            } else {
                this.clearFieldWarning(quantidade);
            }
            
            if (min < 1) {
                this.showFieldError(estoqueMinimo, 'Estoque mínimo deve ser pelo menos 1');
            } else {
                this.clearFieldError(estoqueMinimo);
            }
        }
    }

    validateProductName(nome) {
        if (nome.length < 2) {
            this.showFieldError(document.getElementById('nome'), 'Nome muito curto');
            return;
        }

        if (nome.length > 255) {
            this.showFieldError(document.getElementById('nome'), 'Nome muito longo');
            return;
        }

        // Simular verificação de nome único
        this.simulateNameCheck(nome);
    }

    async simulateNameCheck(nome) {
        // Simular API call
        await new Promise(resolve => setTimeout(resolve, 500));
        
        const nomesExistentes = ['Arroz', 'Feijão', 'Açúcar', 'Óleo']; // Simulação
        if (nomesExistentes.includes(nome)) {
            this.showFieldWarning(document.getElementById('nome'), 
                'Já existe um produto com este nome');
        } else {
            this.showFieldSuccess(document.getElementById('nome'), 'Nome disponível');
        }
    }

    validateExpiryDate(data) {
        if (!data) return;
        
        const hoje = new Date().toISOString().split('T')[0];
        if (data < hoje) {
            this.showFieldError(document.getElementById('data_validade'), 
                'Data de validade não pode ser no passado');
        } else {
            this.clearFieldError(document.getElementById('data_validade'));
        }
    }

    updateSummary() {
        const nome = document.getElementById('nome').value || '-';
        const preco = document.getElementById('preco').value ? 
            `MZN ${parseFloat(document.getElementById('preco').value.replace(',', '.')).toFixed(2)}` : '-';
        const quantidade = document.getElementById('quantidade').value || '0';
        const categoriaSelect = document.getElementById('categoria_id');
        const categoria = categoriaSelect.options[categoriaSelect.selectedIndex]?.text || '-';

        document.getElementById('summaryNome').textContent = nome;
        document.getElementById('summaryPreco').textContent = preco;
        document.getElementById('summaryEstoque').textContent = `${quantidade} unidades`;
        document.getElementById('summaryCategoria').textContent = categoria;

        // Atualizar status do estoque
        this.updateStockStatus(quantidade);
    }

    updateStockStatus(quantidade) {
        const estoqueMinimo = document.getElementById('estoque_minimo').value;
        const summaryEstoque = document.getElementById('summaryEstoque');
        
        if (quantidade && estoqueMinimo) {
            const quant = parseInt(quantidade);
            const min = parseInt(estoqueMinimo);
            
            summaryEstoque.className = 'summary-value';
            if (quant < min) {
                summaryEstoque.classList.add('estoque-baixo');
            } else if (quant > min * 3) {
                summaryEstoque.classList.add('estoque-alto');
            } else {
                summaryEstoque.classList.add('estoque-adequado');
            }
        }
    }

    gerarCodigoBarras() {
        const codigo = '789' + Math.random().toString().slice(2, 11);
        document.getElementById('codigo_barras').value = codigo;
        this.showNotification('Código de barras gerado automaticamente', 'success');
    }

    simulateBarcodeScan() {
        const input = document.getElementById('codigo_barras');
        if (!input.value.trim()) {
            this.showNotification('Posicione o produto no scanner...', 'info');
            
            // Simular scan após 2 segundos
            setTimeout(() => {
                const codigo = '789' + Math.random().toString().slice(2, 11);
                input.value = codigo;
                this.showNotification('Código de barras lido com sucesso!', 'success');
                
                // Preencher automaticamente alguns campos baseados no código
                this.autoFillFromBarcode(codigo);
            }, 2000);
        }
    }

    autoFillFromBarcode(codigo) {
        // Simular busca de informações do produto pelo código de barras
        const produtosPreCadastrados = {
            '789123456789': { nome: 'Arroz Tipo 1', preco: '25,90', categoria: '2' },
            '789987654321': { nome: 'Feijão Carioca', preco: '8,50', categoria: '2' },
            '789456123789': { nome: 'Açúcar Refinado', preco: '4,25', categoria: '3' }
        };

        const produto = produtosPreCadastrados[codigo];
        if (produto) {
            document.getElementById('nome').value = produto.nome;
            document.getElementById('preco').value = produto.preco;
            document.getElementById('categoria_id').value = produto.categoria;
            this.showNotification('Informações do produto carregadas automaticamente', 'success');
            this.updateSummary();
        }
    }

    setupPreviewModal() {
        const modal = document.getElementById('previewModal');
        const closeBtn = modal.querySelector('.close-modal');
        
        closeBtn.addEventListener('click', () => {
            modal.style.display = 'none';
        });

        window.addEventListener('click', (e) => {
            if (e.target === modal) {
                modal.style.display = 'none';
            }
        });
    }

    previewProduto() {
        const formData = this.getFormData();
        const previewContent = this.generatePreview(formData);
        
        document.getElementById('previewContent').innerHTML = previewContent;
        document.getElementById('previewModal').style.display = 'flex';
    }

    getFormData() {
        return {
            nome: document.getElementById('nome').value,
            descricao: document.getElementById('descricao').value,
            preco: document.getElementById('preco').value,
            quantidade: document.getElementById('quantidade').value,
            estoque_minimo: document.getElementById('estoque_minimo').value,
            categoria: document.getElementById('categoria_id').options[document.getElementById('categoria_id').selectedIndex]?.text,
            data_validade: document.getElementById('data_validade').value,
            codigo_barras: document.getElementById('codigo_barras').value,
            unidade_medida: document.getElementById('unidade_medida').value,
            peso: document.getElementById('peso').value,
            dimensoes: document.getElementById('dimensoes').value,
            imagem: document.getElementById('imagePreview').querySelector('img')?.src || null
        };
    }

    generatePreview(data) {
        return `
            <div class="preview-content">
                <div class="preview-image">
                    ${data.imagem ? 
                        `<img src="${data.imagem}" alt="${data.nome}">` : 
                        `<i class="fas fa-box-open"></i>`
                    }
                </div>
                <div class="preview-details">
                    <h3 class="preview-title">${data.nome || 'Nome do Produto'}</h3>
                    ${data.descricao ? `<p class="preview-description">${data.descricao}</p>` : ''}
                    
                    <div class="preview-price">
                        ${data.preco ? `MZN ${parseFloat(data.preco.replace(',', '.')).toFixed(2)}` : 'MZN 0,00'}
                    </div>
                    
                    <div class="preview-meta">
                        <div class="meta-item">
                            <span class="meta-label">Estoque</span>
                            <span class="meta-value">${data.quantidade || '0'} ${data.unidade_medida || 'un'}</span>
                        </div>
                        <div class="meta-item">
                            <span class="meta-label">Estoque Mínimo</span>
                            <span class="meta-value">${data.estoque_minimo || '0'}</span>
                        </div>
                        <div class="meta-item">
                            <span class="meta-label">Categoria</span>
                            <span class="meta-value">${data.categoria || 'Não definida'}</span>
                        </div>
                        ${data.data_validade ? `
                        <div class="meta-item">
                            <span class="meta-label">Validade</span>
                            <span class="meta-value">${new Date(data.data_validade).toLocaleDateString('pt-PT')}</span>
                        </div>` : ''}
                    </div>
                    
                    ${data.codigo_barras ? `
                    <div class="barcode-preview">
                        ${data.codigo_barras}
                    </div>` : ''}
                </div>
            </div>
        `;
    }

    setupAutoSave() {
        let autoSaveTimeout;
        const form = document.querySelector('.form-produto');
        
        form.addEventListener('input', () => {
            clearTimeout(autoSaveTimeout);
            autoSaveTimeout = setTimeout(() => {
                this.autoSaveDraft();
            }, 2000);
        });
    }

    autoSaveDraft() {
        const formData = this.getFormData();
        localStorage.setItem('produto_draft', JSON.stringify(formData));
        
        // Mostrar indicador de salvamento
        this.showAutoSaveIndicator();
    }

    showAutoSaveIndicator() {
        let indicator = document.getElementById('autoSaveIndicator');
        if (!indicator) {
            indicator = document.createElement('div');
            indicator.id = 'autoSaveIndicator';
            indicator.style.cssText = `
                position: fixed;
                bottom: 20px;
                right: 20px;
                background: var(--success-color);
                color: white;
                padding: 0.5rem 1rem;
                border-radius: var(--border-radius);
                font-size: 0.875rem;
                z-index: 1000;
                animation: slideInUp 0.3s ease-out;
            `;
            document.body.appendChild(indicator);
        }
        
        indicator.innerHTML = '<i class="fas fa-save"></i> Rascunho salvo';
        indicator.style.display = 'block';
        
        setTimeout(() => {
            indicator.style.display = 'none';
        }, 2000);
    }

    loadDraft() {
        const draft = localStorage.getItem('produto_draft');
        if (draft) {
            if (confirm('Encontramos um rascunho não salvo. Deseja restaurar?')) {
                const data = JSON.parse(draft);
                this.populateForm(data);
                this.showNotification('Rascunho restaurado com sucesso', 'success');
            } else {
                localStorage.removeItem('produto_draft');
            }
        }
    }

    populateForm(data) {
        if (data.nome) document.getElementById('nome').value = data.nome;
        if (data.descricao) document.getElementById('descricao').value = data.descricao;
        if (data.preco) document.getElementById('preco').value = data.preco;
        if (data.quantidade) document.getElementById('quantidade').value = data.quantidade;
        if (data.estoque_minimo) document.getElementById('estoque_minimo').value = data.estoque_minimo;
        if (data.categoria) {
            const options = document.getElementById('categoria_id').options;
            for (let option of options) {
                if (option.text === data.categoria) {
                    option.selected = true;
                    break;
                }
            }
        }
        // ... preencher outros campos
    }

    // Métodos de utilidade
    showFieldError(field, message) {
        this.clearFieldStatus(field);
        field.classList.add('error');
        
        const feedback = document.createElement('div');
        feedback.className = 'form-feedback error';
        feedback.innerHTML = `<i class="fas fa-exclamation-circle"></i> ${message}`;
        field.parentNode.appendChild(feedback);
    }

    showFieldWarning(field, message) {
        this.clearFieldStatus(field);
        field.classList.add('warning');
        
        const feedback = document.createElement('div');
        feedback.className = 'form-feedback warning';
        feedback.innerHTML = `<i class="fas fa-exclamation-triangle"></i> ${message}`;
        field.parentNode.appendChild(feedback);
    }

    showFieldSuccess(field, message) {
        this.clearFieldStatus(field);
        field.classList.add('success');
        
        const feedback = document.createElement('div');
        feedback.className = 'form-feedback success';
        feedback.innerHTML = `<i class="fas fa-check-circle"></i> ${message}`;
        field.parentNode.appendChild(feedback);
    }

    clearFieldStatus(field) {
        field.classList.remove('error', 'warning', 'success');
        const existingFeedback = field.parentNode.querySelector('.form-feedback');
        if (existingFeedback) {
            existingFeedback.remove();
        }
    }

    clearFieldError(field) {
        field.classList.remove('error');
        const existingFeedback = field.parentNode.querySelector('.form-feedback.error');
        if (existingFeedback) {
            existingFeedback.remove();
        }
    }

    showNotification(message, type = 'info') {
        // Usar o sistema de notificações global se disponível
        if (window.showNotification) {
            window.showNotification(message, type);
        } else {
            // Fallback simples
            const notification = document.createElement('div');
            notification.className = `alert alert-${type}`;
            notification.innerHTML = `
                <i class="fas fa-${this.getNotificationIcon(type)}"></i>
                ${message}
            `;
            notification.style.cssText = `
                position: fixed;
                top: 20px;
                right: 20px;
                z-index: 1000;
                animation: slideInRight 0.3s ease-out;
            `;
            
            document.body.appendChild(notification);
            
            setTimeout(() => {
                notification.remove();
            }, 5000);
        }
    }

    getNotificationIcon(type) {
        const icons = {
            success: 'check-circle',
            error: 'exclamation-circle',
            warning: 'exclamation-triangle',
            info: 'info-circle'
        };
        return icons[type] || 'info-circle';
    }
}

// Funções globais
function limparImagem() {
    document.getElementById('imagem').value = '';
    document.getElementById('imagePreview').innerHTML = `
        <i class="fas fa-camera"></i>
        <span>Nenhuma imagem selecionada</span>
    `;
    document.getElementById('imagePreview').classList.remove('has-image');
}

function limparFormulario() {
    if (confirm('Tem certeza que deseja limpar todos os campos?')) {
        document.querySelector('.form-produto').reset();
        limparImagem();
        localStorage.removeItem('produto_draft');
        window.produtoManager.updateSummary();
        window.produtoManager.showNotification('Formulário limpo com sucesso', 'success');
    }
}

function gerarCodigoBarras() {
    window.produtoManager.gerarCodigoBarras();
}

function previewProduto() {
    window.produtoManager.previewProduto();
}

// Inicializar quando o DOM estiver carregado
document.addEventListener('DOMContentLoaded', () => {
    window.produtoManager = new ProdutoManager();
    window.produtoManager.loadDraft();
});


// Continuação do produtos.js - Funcionalidades avançadas

class AdvancedProdutoManager extends ProdutoManager {
    constructor() {
        super();
        this.initAdvancedFeatures();
    }

    initAdvancedFeatures() {
        this.setupBulkOperations();
        this.setupImportExport();
        this.setupAdvancedValidation();
        this.setupInventoryAlerts();
        this.setupProductTemplates();
        this.setupAnalytics();
    }

    setupBulkOperations() {
        // Duplicar produto
        this.setupProductDuplication();
        
        // Operações em lote
        this.setupBatchOperations();
    }

    setupProductDuplication() {
        const duplicateBtn = document.createElement('button');
        duplicateBtn.type = 'button';
        duplicateBtn.className = 'btn btn-outline';
        duplicateBtn.innerHTML = '<i class="fas fa-copy"></i> Duplicar';
        duplicateBtn.onclick = () => this.duplicateProduct();
        
        document.querySelector('.form-actions').prepend(duplicateBtn);
    }

    duplicateProduct() {
        const formData = this.getFormData();
        
        // Limpar ID e código de barras para novo produto
        formData.nome = `${formData.nome} - Cópia`;
        formData.codigo_barras = '';
        
        this.populateForm(formData);
        this.showNotification('Produto duplicado com sucesso. Verifique os dados antes de salvar.', 'info');
    }

    setupBatchOperations() {
        // Adicionar botão para criar múltiplos produtos
        const batchBtn = document.createElement('button');
        batchBtn.type = 'button';
        batchBtn.className = 'btn btn-outline';
        batchBtn.innerHTML = '<i class="fas fa-layer-group"></i> Adicionar Múltiplos';
        batchBtn.onclick = () => this.showBatchModal();
        
        document.querySelector('.form-actions').prepend(batchBtn);
    }

    showBatchModal() {
        const modalContent = `
            <div class="batch-modal">
                <h4><i class="fas fa-layer-group"></i> Adicionar Múltiplos Produtos</h4>
                <p>Adicione vários produtos de uma vez usando o formato abaixo:</p>
                
                <div class="batch-format">
                    <strong>Formato esperado (CSV):</strong>
                    <code>Nome;Descrição;Preço;Quantidade;Estoque Mínimo;Categoria</code>
                </div>
                
                <textarea id="batchProducts" rows="10" placeholder="Arroz;Arroz branco tipo 1;25.90;100;10;Grãos e Cereais
Feijão;Feijão carioca;8.50;50;5;Grãos e Cereais
Açúcar;Açúcar refinado;4.25;80;8;Mercearia" class="batch-textarea"></textarea>
                
                <div class="batch-preview" id="batchPreview"></div>
                
                <div class="batch-actions">
                    <button type="button" class="btn btn-secondary" onclick="this.parseBatchProducts()">
                        <i class="fas fa-eye"></i> Pré-visualizar
                    </button>
                    <button type="button" class="btn btn-primary" onclick="this.processBatchProducts()">
                        <i class="fas fa-save"></i> Processar
                    </button>
                    <button type="button" class="btn btn-outline" onclick="this.closeModal()">
                        <i class="fas fa-times"></i> Cancelar
                    </button>
                </div>
            </div>
        `;

        this.showCustomModal('Adicionar Múltiplos Produtos', modalContent);
    }

    parseBatchProducts() {
        const batchText = document.getElementById('batchProducts').value;
        const preview = document.getElementById('batchPreview');
        
        if (!batchText.trim()) {
            preview.innerHTML = '<div class="alert alert-warning">Nenhum dado para processar</div>';
            return;
        }

        const lines = batchText.split('\n').filter(line => line.trim());
        const products = [];

        preview.innerHTML = `
            <div class="batch-results">
                <h5>Pré-visualização (${lines.length} produtos encontrados)</h5>
                <div class="table-responsive">
                    <table class="batch-table">
                        <thead>
                            <tr>
                                <th>Nome</th>
                                <th>Descrição</th>
                                <th>Preço</th>
                                <th>Estoque</th>
                                <th>Categoria</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody id="batchTableBody"></tbody>
                    </table>
                </div>
            </div>
        `;

        const tableBody = document.getElementById('batchTableBody');
        let validProducts = 0;

        lines.forEach((line, index) => {
            const parts = line.split(';');
            const product = {
                nome: parts[0]?.trim(),
                descricao: parts[1]?.trim(),
                preco: parts[2]?.trim(),
                quantidade: parts[3]?.trim(),
                estoque_minimo: parts[4]?.trim(),
                categoria: parts[5]?.trim(),
                isValid: this.validateBatchProduct(parts)
            };

            products.push(product);

            const row = document.createElement('tr');
            row.className = product.isValid ? 'valid' : 'invalid';
            row.innerHTML = `
                <td>${product.nome || '-'}</td>
                <td>${product.descricao || '-'}</td>
                <td>${product.preco ? `MZN ${product.preco}` : '-'}</td>
                <td>${product.quantidade || '0'}</td>
                <td>${product.categoria || '-'}</td>
                <td>
                    <i class="fas ${product.isValid ? 'fa-check-circle success' : 'fa-times-circle danger'}"></i>
                    ${product.isValid ? 'Válido' : 'Inválido'}
                </td>
            `;

            tableBody.appendChild(row);
            if (product.isValid) validProducts++;
        });

        // Atualizar contador
        const resultsHeader = preview.querySelector('h5');
        resultsHeader.textContent = `Pré-visualização (${validProducts} válidos de ${lines.length} produtos)`;
    }

    validateBatchProduct(parts) {
        if (parts.length < 3) return false;
        if (!parts[0]?.trim()) return false; // Nome obrigatório
        if (!parts[2]?.trim() || isNaN(parseFloat(parts[2]))) return false; // Preço válido
        
        return true;
    }

    async processBatchProducts() {
        const batchText = document.getElementById('batchProducts').value;
        const lines = batchText.split('\n').filter(line => line.trim());
        const validProducts = [];

        // Validar todos os produtos primeiro
        lines.forEach(line => {
            const parts = line.split(';');
            if (this.validateBatchProduct(parts)) {
                validProducts.push({
                    nome: parts[0].trim(),
                    descricao: parts[1]?.trim() || '',
                    preco: parts[2].trim(),
                    quantidade: parts[3]?.trim() || '0',
                    estoque_minimo: parts[4]?.trim() || '5',
                    categoria: parts[5]?.trim() || 'Geral'
                });
            }
        });

        if (validProducts.length === 0) {
            this.showNotification('Nenhum produto válido para processar', 'error');
            return;
        }

        // Mostrar confirmação
        if (!confirm(`Deseja adicionar ${validProducts.length} produtos?`)) {
            return;
        }

        // Processar em lote
        this.showBatchProgress(validProducts.length);
        
        for (let i = 0; i < validProducts.length; i++) {
            const product = validProducts[i];
            await this.saveBatchProduct(product, i);
            this.updateBatchProgress(i + 1, validProducts.length);
        }

        this.hideBatchProgress();
        this.showNotification(`${validProducts.length} produtos adicionados com sucesso!`, 'success');
        this.closeModal();
    }

    async saveBatchProduct(product, index) {
        // Simular API call
        return new Promise(resolve => {
            setTimeout(() => {
                console.log('Produto salvo:', product);
                resolve(true);
            }, 500);
        });
    }

    showBatchProgress(total) {
        const progressHTML = `
            <div id="batchProgress" class="batch-progress">
                <div class="progress-header">
                    <h5><i class="fas fa-sync-alt fa-spin"></i> Processando Produtos</h5>
                    <span id="progressText">0/${total}</span>
                </div>
                <div class="progress-bar">
                    <div class="progress-fill" id="progressFill" style="width: 0%"></div>
                </div>
            </div>
        `;

        document.body.insertAdjacentHTML('beforeend', progressHTML);
    }

    updateBatchProgress(current, total) {
        const progressFill = document.getElementById('progressFill');
        const progressText = document.getElementById('progressText');
        
        if (progressFill && progressText) {
            const percentage = (current / total) * 100;
            progressFill.style.width = `${percentage}%`;
            progressText.textContent = `${current}/${total}`;
        }
    }

    hideBatchProgress() {
        const progress = document.getElementById('batchProgress');
        if (progress) {
            progress.remove();
        }
    }

    setupImportExport() {
        this.setupCSVImport();
        this.setupExcelExport();
    }

    setupCSVImport() {
        const importBtn = document.createElement('button');
        importBtn.type = 'button';
        importBtn.className = 'btn btn-outline';
        importBtn.innerHTML = '<i class="fas fa-file-import"></i> Importar CSV';
        importBtn.onclick = () => this.showImportModal();
        
        document.querySelector('.form-actions').prepend(importBtn);
    }

    showImportModal() {
        const modalContent = `
            <div class="import-modal">
                <h4><i class="fas fa-file-import"></i> Importar Produtos via CSV</h4>
                
                <div class="import-steps">
                    <div class="step active">
                        <i class="fas fa-download"></i>
                        <span>1. Fazer Download do Template</span>
                    </div>
                    <div class="step">
                        <i class="fas fa-edit"></i>
                        <span>2. Preencher com seus dados</span>
                    </div>
                    <div class="step">
                        <i class="fas fa-upload"></i>
                        <span>3. Fazer Upload do arquivo</span>
                    </div>
                </div>

                <div class="import-actions">
                    <button type="button" class="btn btn-secondary" onclick="this.downloadTemplate()">
                        <i class="fas fa-download"></i> Baixar Template
                    </button>
                    
                    <div class="file-upload-area" id="fileUploadArea">
                        <i class="fas fa-cloud-upload-alt"></i>
                        <p>Arraste o arquivo CSV aqui ou clique para selecionar</p>
                        <input type="file" id="csvFile" accept=".csv" style="display: none;">
                        <button type="button" class="btn btn-outline" onclick="document.getElementById('csvFile').click()">
                            Selecionar Arquivo
                        </button>
                    </div>
                </div>

                <div class="import-preview" id="importPreview" style="display: none;">
                    <h5>Pré-visualização do Import</h5>
                    <div id="importPreviewContent"></div>
                </div>
            </div>
        `;

        this.showCustomModal('Importar Produtos', modalContent);
        this.setupFileUpload();
    }

    downloadTemplate() {
        const csvContent = "Nome;Descrição;Preço;Quantidade;Estoque Mínimo;Categoria;Unidade Medida;Código Barras\nArroz Tipo 1;Arroz branco premium;25.90;100;10;Grãos e Cereais;kg;789123456789\nFeijão Carioca;Feijão de ótima qualidade;8.50;50;5;Grãos e Cereais;kg;789987654321";
        
        const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
        const link = document.createElement('a');
        const url = URL.createObjectURL(blob);
        
        link.setAttribute('href', url);
        link.setAttribute('download', 'template_produtos.csv');
        link.style.visibility = 'hidden';
        
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
        
        this.showNotification('Template baixado com sucesso!', 'success');
    }

    setupFileUpload() {
        const fileInput = document.getElementById('csvFile');
        const uploadArea = document.getElementById('fileUploadArea');

        uploadArea.addEventListener('dragover', (e) => {
            e.preventDefault();
            uploadArea.classList.add('dragover');
        });

        uploadArea.addEventListener('dragleave', (e) => {
            e.preventDefault();
            uploadArea.classList.remove('dragover');
        });

        uploadArea.addEventListener('drop', (e) => {
            e.preventDefault();
            uploadArea.classList.remove('dragover');
            
            const file = e.dataTransfer.files[0];
            if (file && file.name.endsWith('.csv')) {
                fileInput.files = e.dataTransfer.files;
                this.handleFileUpload(file);
            }
        });

        fileInput.addEventListener('change', (e) => {
            const file = e.target.files[0];
            if (file) {
                this.handleFileUpload(file);
            }
        });
    }

    handleFileUpload(file) {
        const reader = new FileReader();
        
        reader.onload = (e) => {
            const csvContent = e.target.result;
            this.previewCSVImport(csvContent);
        };
        
        reader.readAsText(file);
    }

    previewCSVImport(csvContent) {
        const lines = csvContent.split('\n').filter(line => line.trim());
        const headers = lines[0].split(';');
        const products = lines.slice(1).map(line => {
            const values = line.split(';');
            const product = {};
            
            headers.forEach((header, index) => {
                product[header.toLowerCase()] = values[index]?.trim();
            });
            
            return product;
        });

        this.showImportPreview(products);
    }

    showImportPreview(products) {
        const preview = document.getElementById('importPreview');
        const previewContent = document.getElementById('importPreviewContent');
        
        preview.style.display = 'block';
        
        previewContent.innerHTML = `
            <div class="import-summary">
                <p><strong>${products.length}</strong> produtos encontrados no arquivo</p>
                <div class="table-responsive">
                    <table class="import-table">
                        <thead>
                            <tr>
                                <th>Nome</th>
                                <th>Preço</th>
                                <th>Estoque</th>
                                <th>Categoria</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${products.map(product => `
                                <tr>
                                    <td>${product.nome || '-'}</td>
                                    <td>${product.preço ? `MZN ${product.preço}` : '-'}</td>
                                    <td>${product.quantidade || '0'}</td>
                                    <td>${product.categoria || '-'}</td>
                                    <td>
                                        <i class="fas fa-check-circle success"></i>
                                        Pronto para importar
                                    </td>
                                </tr>
                            `).join('')}
                        </tbody>
                    </table>
                </div>
                
                <div class="import-confirm">
                    <button type="button" class="btn btn-primary" onclick="this.confirmImport(${JSON.stringify(products).replace(/"/g, '&quot;')})">
                        <i class="fas fa-check"></i> Confirmar Importação
                    </button>
                </div>
            </div>
        `;
    }

    setupExcelExport() {
        const exportBtn = document.createElement('button');
        exportBtn.type = 'button';
        exportBtn.className = 'btn btn-outline';
        exportBtn.innerHTML = '<i class="fas fa-file-export"></i> Exportar';
        exportBtn.onclick = () => this.exportProducts();
        
        document.querySelector('.form-actions').prepend(exportBtn);
    }

    exportProducts() {
        const formData = this.getFormData();
        const exportData = {
            'Nome do Produto': formData.nome,
            'Descrição': formData.descricao,
            'Preço': formData.preco,
            'Quantidade em Estoque': formData.quantidade,
            'Estoque Mínimo': formData.estoque_minimo,
            'Categoria': formData.categoria,
            'Data de Validade': formData.data_validade,
            'Código de Barras': formData.codigo_barras,
            'Unidade de Medida': formData.unidade_medida,
            'Peso (kg)': formData.peso,
            'Dimensões': formData.dimensoes
        };

        // Criar CSV
        const csvContent = Object.keys(exportData)
            .map(key => `${key};${exportData[key] || ''}`)
            .join('\n');

        const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
        const link = document.createElement('a');
        const url = URL.createObjectURL(blob);
        
        link.setAttribute('href', url);
        link.setAttribute('download', `produto_${formData.nome || 'export'}.csv`);
        link.style.visibility = 'hidden';
        
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
        
        this.showNotification('Dados do produto exportados com sucesso!', 'success');
    }

    setupAdvancedValidation() {
        // Validação de preço competitivo
        this.setupPriceValidation();
        
        // Validação de estoque inteligente
        this.setupSmartStockValidation();
    }

    setupPriceValidation() {
        const precoInput = document.getElementById('preco');
        
        precoInput.addEventListener('blur', () => {
            const preco = parseFloat(precoInput.value.replace(',', '.'));
            if (preco) {
                this.checkCompetitivePrice(preco);
            }
        });
    }

    async checkCompetitivePrice(preco) {
        // Simular consulta a preços de mercado
        const precosMedios = {
            'Arroz': 24.90,
            'Feijão': 8.20,
            'Açúcar': 4.10,
            'Óleo': 12.50,
            'Leite': 5.80
        };

        const nomeProduto = document.getElementById('nome').value.toLowerCase();
        let produtoSimilar = null;

        for (const [produto, precoMedio] of Object.entries(precosMedios)) {
            if (nomeProduto.includes(produto.toLowerCase())) {
                produtoSimilar = { nome: produto, precoMedio };
                break;
            }
        }

        if (produtoSimilar) {
            const diferenca = ((preco - produtoSimilar.precoMedio) / produtoSimilar.precoMedio) * 100;
            
            if (diferenca > 20) {
                this.showNotification(
                    `Preço ${diferenca.toFixed(1)}% acima da média de mercado para ${produtoSimilar.nome}`,
                    'warning'
                );
            } else if (diferenca < -15) {
                this.showNotification(
                    `Preço ${Math.abs(diferenca).toFixed(1)}% abaixo da média de mercado - Ótima oportunidade!`,
                    'success'
                );
            }
        }
    }

    setupSmartStockValidation() {
        const quantidadeInput = document.getElementById('quantidade');
        const estoqueMinimoInput = document.getElementById('estoque_minimo');
        
        const updateStockRecommendation = () => {
            const quantidade = parseInt(quantidadeInput.value) || 0;
            const estoqueMinimo = parseInt(estoqueMinimoInput.value) || 0;
            
            if (quantidade > 0 && estoqueMinimo > 0) {
                this.provideStockRecommendation(quantidade, estoqueMinimo);
            }
        };

        quantidadeInput.addEventListener('input', updateStockRecommendation);
        estoqueMinimoInput.addEventListener('input', updateStockRecommendation);
    }

    provideStockRecommendation(quantidade, estoqueMinimo) {
        const diasEstoque = Math.floor((quantidade / estoqueMinimo) * 30); // Estimativa
        
        let recomendacao = '';
        let tipo = 'info';

        if (diasEstoque < 15) {
            recomendacao = `Estoque baixo - apenas ${diasEstoque} dias de suprimento`;
            tipo = 'warning';
        } else if (diasEstoque > 90) {
            recomendacao = `Estoque alto - ${diasEstoque} dias de suprimento (risco de obsolescência)`;
            tipo = 'warning';
        } else if (diasEstoque > 60) {
            recomendacao = `Estoque adequado - ${diasEstoque} dias de suprimento`;
            tipo = 'success';
        } else {
            recomendacao = `Estoque ideal - ${diasEstoque} dias de suprimento`;
            tipo = 'success';
        }

        // Mostrar recomendação
        this.showStockRecommendation(recomendacao, tipo);
    }

    showStockRecommendation(mensagem, tipo) {
        let recomendacaoElement = document.getElementById('stockRecommendation');
        
        if (!recomendacaoElement) {
            recomendacaoElement = document.createElement('div');
            recomendacaoElement.id = 'stockRecommendation';
            recomendacaoElement.className = `stock-recommendation ${tipo}`;
            
            const estoqueSection = document.querySelector('[class*="estoque"]');
            if (estoqueSection) {
                estoqueSection.appendChild(recomendacaoElement);
            }
        }

        recomendacaoElement.innerHTML = `
            <i class="fas fa-${tipo === 'success' ? 'check-circle' : 'exclamation-triangle'}"></i>
            ${mensagem}
        `;
        recomendacaoElement.className = `stock-recommendation ${tipo}`;
    }

    setupInventoryAlerts() {
        // Alertas de validade
        this.setupExpiryAlerts();
        
        // Alertas de estoque crítico
        this.setupCriticalStockAlerts();
    }

    setupExpiryAlerts() {
        const dataValidadeInput = document.getElementById('data_validade');
        
        dataValidadeInput.addEventListener('change', () => {
            const dataValidade = new Date(dataValidadeInput.value);
            const hoje = new Date();
            const diferencaDias = Math.floor((dataValidade - hoje) / (1000 * 60 * 60 * 24));
            
            if (diferencaDias >= 0 && diferencaDias <= 30) {
                this.showNotification(
                    `Atenção: Produto vence em ${diferencaDias} dias`,
                    'warning'
                );
            }
        });
    }

    setupCriticalStockAlerts() {
        const quantidadeInput = document.getElementById('quantidade');
        const estoqueMinimoInput = document.getElementById('estoque_minimo');
        
        const checkCriticalStock = () => {
            const quantidade = parseInt(quantidadeInput.value) || 0;
            const estoqueMinimo = parseInt(estoqueMinimoInput.value) || 0;
            
            if (quantidade > 0 && estoqueMinimo > 0 && quantidade <= estoqueMinimo) {
                this.showCriticalStockAlert(quantidade, estoqueMinimo);
            }
        };

        quantidadeInput.addEventListener('input', checkCriticalStock);
        estoqueMinimoInput.addEventListener('input', checkCriticalStock);
    }

    showCriticalStockAlert(quantidade, estoqueMinimo) {
        const alertHTML = `
            <div class="critical-alert">
                <i class="fas fa-exclamation-triangle"></i>
                <div class="alert-content">
                    <strong>Estoque Crítico!</strong>
                    <p>Quantidade atual (${quantidade}) está no limite do estoque mínimo (${estoqueMinimo})</p>
                </div>
                <button class="btn btn-warning btn-sm" onclick="this.quickReorder()">
                    <i class="fas fa-truck"></i> Pedir Mais
                </button>
            </div>
        `;

        // Inserir alerta antes do formulário
        const form = document.querySelector('.form-produto');
        form.insertAdjacentHTML('beforebegin', alertHTML);
    }

    quickReorder() {
        const produto = document.getElementById('nome').value;
        const quantidade = document.getElementById('quantidade').value;
        const estoqueMinimo = document.getElementById('estoque_minimo').value;
        
        const pedidoQuantidade = Math.max(estoqueMinimo * 3, 50); // Pedir pelo menos 3x o mínimo ou 50 unidades
        
        this.showNotification(
            `Pedido gerado: ${pedidoQuantidade} unidades de ${produto}`,
            'success'
        );
        
        // Remover alerta
        const alert = document.querySelector('.critical-alert');
        if (alert) alert.remove();
    }

    // Métodos utilitários avançados
    showCustomModal(title, content) {
        const modal = document.createElement('div');
        modal.className = 'modal';
        modal.innerHTML = `
            <div class="modal-content modal-lg">
                <div class="modal-header">
                    <h3>${title}</h3>
                    <button class="close-modal">&times;</button>
                </div>
                <div class="modal-body">
                    ${content}
                </div>
            </div>
        `;

        document.body.appendChild(modal);
        modal.style.display = 'flex';

        // Configurar fechamento
        const closeBtn = modal.querySelector('.close-modal');
        closeBtn.onclick = () => modal.remove();

        modal.addEventListener('click', (e) => {
            if (e.target === modal) {
                modal.remove();
            }
        });

        return modal;
    }

    closeModal() {
        const modal = document.querySelector('.modal');
        if (modal) {
            modal.remove();
        }
    }
}

// Inicializar versão avançada
document.addEventListener('DOMContentLoaded', () => {
    window.produtoManager = new AdvancedProdutoManager();
});
