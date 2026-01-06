// validacao.js - Enhanced version
document.addEventListener('DOMContentLoaded', function() {
    // Initialize mask for barcode
    initMasks();
    
    // Setup automatic price calculation
    setupPriceCalculation();
    
    // Initialize form validation
    initFormValidation();
    
    // Manage supplier field (optional)
    setupSupplierField();
    
    // Image upload validation
    setupImageValidation();
    
    // Additional features
    setupQuantityTypeToggle();
    setupRealTimeValidation();
});

function initMasks() {
    // Barcode mask (EAN-13 format)
    const barcodeField = document.getElementById('codigo_barras');
    if (barcodeField) {
        barcodeField.addEventListener('input', function(e) {
            let value = this.value.replace(/\D/g, '');
            if (value.length > 13) value = value.substring(0, 13);
            this.value = value;
        });
    }
    
    // Currency formatting
    const currencyFields = ['preco_custo', 'preco_venda'];
    currencyFields.forEach(id => {
        const field = document.getElementById(id);
        if (field) {
            field.addEventListener('blur', function() {
                this.value = parseFloat(this.value || 0).toFixed(2);
            });
        }
    });
}

function setupPriceCalculation() {
    const precoCusto = document.getElementById('preco_custo');
    const margemLucro = document.getElementById('margem_lucro');
    const precoVenda = document.getElementById('preco_venda');

    if (precoCusto && margemLucro && precoVenda) {
        const calculate = () => {
            const custo = parseFloat(precoCusto.value) || 0;
            const margem = parseFloat(margemLucro.value) || 0;
            
            if (custo > 0 && margem > 0) {
                const preco = custo * (1 + (margem / 100));
                precoVenda.value = preco.toFixed(2);
            }
        };

        [precoCusto, margemLucro].forEach(el => {
            el.addEventListener('input', calculate);
        });
        
        // Also calculate when page loads if values exist
        if (precoCusto.value || margemLucro.value) {
            calculate();
        }
    }
}

function initFormValidation() {
    const formProduto = document.getElementById('form-produto');
    if (!formProduto) return;

    formProduto.addEventListener('submit', function(e) {
        let isValid = true;
        const errorMessages = [];
        
        // Validate required fields
        document.querySelectorAll('[required]').forEach(field => {
            if (!field.value.trim()) {
                field.classList.add('error');
                isValid = false;
                errorMessages.push(`O campo "${field.labels[0].textContent.replace('*', '').trim()}" é obrigatório`);
            } else {
                field.classList.remove('error');
            }
        });
        
        // Validate prices
        const precoVenda = document.getElementById('preco_venda');
        if (precoVenda && parseFloat(precoVenda.value) <= 0) {
            precoVenda.classList.add('error');
            errorMessages.push('O preço de venda deve ser maior que zero');
            isValid = false;
        }
        
        // Validate quantity
        const quantidade = document.getElementById('quantidade_estoque');
        if (quantidade && parseFloat(quantidade.value) < 0) {
            quantidade.classList.add('error');
            errorMessages.push('A quantidade em estoque não pode ser negativa');
            isValid = false;
        }
        
        // Validate expiration date if provided
        const dataValidade = document.getElementById('data_validade');
        if (dataValidade && dataValidade.value) {
            const today = new Date();
            today.setHours(0, 0, 0, 0);
            const expDate = new Date(dataValidade.value);
            
            if (expDate < today) {
                dataValidade.classList.add('error');
                errorMessages.push('A data de validade não pode ser no passado');
                isValid = false;
            }
        }
        
        if (!isValid) {
            e.preventDefault();
            showErrorMessages(errorMessages);
        }
    });
}

function showErrorMessages(messages) {
    // Remove existing error messages
    const existingAlerts = document.querySelectorAll('.alert-error-list');
    existingAlerts.forEach(el => el.remove());
    
    if (messages.length === 0) return;
    
    const errorList = document.createElement('div');
    errorList.className = 'alert-error-list';
    errorList.innerHTML = `
        <div class="alert alert-error">
            <strong>Erros no formulário:</strong>
            <ul>
                ${messages.map(msg => `<li>${msg}</li>`).join('')}
            </ul>
        </div>
    `;
    
    const form = document.getElementById('form-produto') || document.querySelector('main');
    form.prepend(errorList);
    
    // Scroll to errors
    errorList.scrollIntoView({ behavior: 'smooth' });
}

function setupSupplierField() {
    const fornecedorSelect = document.getElementById('fornecedor_id');
    if (!fornecedorSelect) return;

    const container = fornecedorSelect.closest('.form-group');
    const novoFornecedorHTML = `
        <div id="novo-fornecedor-container" style="display: none; margin-top: 10px;">
            <label for="novo_fornecedor">Informe o fornecedor (não cadastrado)</label>
            <input type="text" id="novo_fornecedor" name="novo_fornecedor" class="form-control" 
                   placeholder="Nome do fornecedor">
            <small class="text-muted">Este fornecedor não será salvo no cadastro principal</small>
        </div>
    `;
    container.insertAdjacentHTML('beforeend', novoFornecedorHTML);

    fornecedorSelect.addEventListener('change', function() {
        const novoFornecedorContainer = document.getElementById('novo-fornecedor-container');
        if (this.value === '') {
            novoFornecedorContainer.style.display = 'block';
        } else {
            novoFornecedorContainer.style.display = 'none';
            document.getElementById('novo_fornecedor').value = '';
        }
    });

    // Trigger change event on load
    fornecedorSelect.dispatchEvent(new Event('change'));
}

function setupImageValidation() {
    const inputImagem = document.getElementById('imagem');
    if (!inputImagem) return;

    inputImagem.addEventListener('change', function() {
        const file = this.files[0];
        if (!file) return;

        // Validate file type
        const validTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        if (!validTypes.includes(file.type)) {
            alert('Por favor, selecione uma imagem nos formatos: JPEG, PNG, GIF ou WebP.');
            this.value = '';
            return;
        }

        // Validate file size (max 2MB)
        if (file.size > 2097152) {
            alert('A imagem deve ter no máximo 2MB.');
            this.value = '';
            return;
        }

        // Preview image
        previewImage(file);
    });
}

function previewImage(file) {
    const previewContainer = document.getElementById('image-preview-container');
    if (!previewContainer) return;

    const reader = new FileReader();
    reader.onload = function(e) {
        previewContainer.innerHTML = `
            <div class="image-preview">
                <p>Pré-visualização:</p>
                <img src="${e.target.result}" alt="Pré-visualização da imagem" style="max-width: 200px;">
                <button type="button" class="btn btn-sm btn-remove-image">Remover imagem</button>
            </div>
        `;
        
        // Add event for remove button
        const removeBtn = previewContainer.querySelector('.btn-remove-image');
        if (removeBtn) {
            removeBtn.addEventListener('click', function() {
                document.getElementById('imagem').value = '';
                previewContainer.innerHTML = '';
            });
        }
    };
    reader.readAsDataURL(file);
}

function setupQuantityTypeToggle() {
    const tipoQuantidade = document.getElementById('tipo_quantidade');
    const qtdEmbalagemGroup = document.getElementById('quantidade_por_embalagem').closest('.form-group');
    
    if (tipoQuantidade && qtdEmbalagemGroup) {
        const toggleVisibility = () => {
            if (tipoQuantidade.value === 'unidade') {
                qtdEmbalagemGroup.style.display = 'none';
            } else {
                qtdEmbalagemGroup.style.display = 'flex';
            }
        };
        
        tipoQuantidade.addEventListener('change', toggleVisibility);
        toggleVisibility(); // Initial call
    }
}

function setupRealTimeValidation() {
    // Add real-time validation for required fields
    document.querySelectorAll('[required]').forEach(field => {
        field.addEventListener('input', function() {
            if (this.value.trim()) {
                this.classList.remove('error');
            } else {
                this.classList.add('error');
            }
        });
    });
    
    // Validate numbers are positive
    document.querySelectorAll('input[type="number"][min="0"]').forEach(field => {
        field.addEventListener('input', function() {
            if (parseFloat(this.value) < 0) {
                this.classList.add('error');
            } else {
                this.classList.remove('error');
            }
        });
    });
}