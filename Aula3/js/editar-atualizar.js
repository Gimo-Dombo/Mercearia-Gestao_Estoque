// validacao.js
document.addEventListener('DOMContentLoaded', function() {
    // Máscaras para campos específicos
    if (typeof Mascara !== 'undefined') {
        // Aplica máscara para código de barras (se necessário)
        if (document.getElementById('codigo_barras')) {
            Mascara.aplicar(document.getElementById('codigo_barras'), '9999999999999');
        }
    }

    // Cálculo automático do preço de venda baseado no custo e margem
    const precoCusto = document.getElementById('preco_custo');
    const margemLucro = document.getElementById('margem_lucro');
    const precoVenda = document.getElementById('preco_venda');

    if (precoCusto && margemLucro && precoVenda) {
        [precoCusto, margemLucro].forEach(el => {
            el.addEventListener('input', calcularPrecoVenda);
        });
    }

    function calcularPrecoVenda() {
        const custo = parseFloat(precoCusto.value) || 0;
        const margem = parseFloat(margemLucro.value) || 0;
        
        if (custo > 0 && margem > 0) {
            const preco = custo * (1 + (margem / 100));
            precoVenda.value = preco.toFixed(2);
        }
    }

    // Validação do formulário
    const formProduto = document.getElementById('form-produto');
    if (formProduto) {
        formProduto.addEventListener('submit', function(e) {
            let valid = true;

            // Validação básica dos campos obrigatórios
            const requiredFields = formProduto.querySelectorAll('[required]');
            requiredFields.forEach(field => {
                if (!field.value.trim()) {
                    field.style.borderColor = 'red';
                    valid = false;
                } else {
                    field.style.borderColor = '';
                }
            });

            // Validação específica para preços
            if (precoVenda && parseFloat(precoVenda.value) <= 0) {
                alert('O preço de venda deve ser maior que zero');
                valid = false;
            }

            if (!valid) {
                e.preventDefault();
                alert('Por favor, preencha todos os campos obrigatórios corretamente.');
            }
        });
    }

    // Gerenciamento do campo de fornecedor
    const fornecedorSelect = document.getElementById('fornecedor_id');
    if (fornecedorSelect) {
        // Cria container para o campo de fornecedor não cadastrado
        const fornecedorContainer = fornecedorSelect.parentNode;
        const novoFornecedorHTML = `
            <div id="novo-fornecedor-container" style="display: none; margin-top: 10px;">
                <label for="novo_fornecedor">Nome do Fornecedor (não cadastrado)</label>
                <input type="text" id="novo_fornecedor" name="novo_fornecedor" class="form-control">
                <small>Este fornecedor não será salvo no cadastro de fornecedores</small>
            </div>
        `;
        fornecedorContainer.insertAdjacentHTML('afterend', novoFornecedorHTML);

        // Mostra/oculta campo conforme seleção
        fornecedorSelect.addEventListener('change', function() {
            const novoFornecedorContainer = document.getElementById('novo-fornecedor-container');
            if (this.value === '') {
                novoFornecedorContainer.style.display = 'block';
            } else {
                novoFornecedorContainer.style.display = 'none';
                document.getElementById('novo_fornecedor').value = '';
            }
        });

        // Dispara o evento change para estado inicial
        fornecedorSelect.dispatchEvent(new Event('change'));
    }

    // Validação de imagem
    const inputImagem = document.getElementById('imagem');
    if (inputImagem) {
        inputImagem.addEventListener('change', function() {
            const file = this.files[0];
            if (file) {
                // Verifica o tipo do arquivo
                const validTypes = ['image/jpeg', 'image/png', 'image/gif'];
                if (!validTypes.includes(file.type)) {
                    alert('Por favor, selecione uma imagem no formato JPEG, PNG ou GIF.');
                    this.value = '';
                    return;
                }

                // Verifica o tamanho do arquivo (max 2MB)
                if (file.size > 2097152) {
                    alert('A imagem deve ter no máximo 2MB.');
                    this.value = '';
                }
            }
        });
    }
});

// mask.js
const Mascara = {
    aplicar: function(elemento, padrao) {
        elemento.addEventListener('input', function(e) {
            let valor = this.value.replace(/\D/g, '');
            let novoValor = '';
            
            for (let i = 0, j = 0; i < padrao.length; i++) {
                if (padrao[i] === '9') {
                    if (valor[j]) {
                        novoValor += valor[j++];
                    } else {
                        break;
                    }
                } else {
                    novoValor += padrao[i];
                }
            }
            
            this.value = novoValor;
        });
    }
};