/**
 * produtos.js - Funcionalidades para o formulário de produtos
 */

document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('form-produto');
    const precoCusto = document.getElementById('preco_custo');
    const margemLucro = document.getElementById('margem_lucro');
    const precoVenda = document.getElementById('preco_venda');
    
    // Calcula preço de venda quando muda preço de custo ou margem
    if (precoCusto && margemLucro && precoVenda) {
        [precoCusto, margemLucro].forEach(input => {
            input.addEventListener('input', calcularPrecoVenda);
        });
    }
    
    // Validação do formulário
    if (form) {
        form.addEventListener('submit', function(e) {
            // Validação adicional pode ser adicionada aqui
            // Por exemplo, verificar se preço de venda é maior que custo
            
            if (parseFloat(precoVenda.value) < parseFloat(precoCusto.value)) {
                alert('O preço de venda deve ser maior ou igual ao preço de custo!');
                e.preventDefault();
                return false;
            }
            
            return true;
        });
    }
    
    // Visualização da imagem antes do upload
    const inputImagem = document.getElementById('imagem');
    if (inputImagem) {
        inputImagem.addEventListener('change', function() {
            const file = this.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    // Remove preview anterior se existir
                    const previewAntigo = document.querySelector('.imagem-preview');
                    if (previewAntigo) previewAntigo.remove();
                    
                    // Cria novo preview
                    const preview = document.createElement('div');
                    preview.className = 'imagem-preview';
                    preview.innerHTML = `
                        <p>Nova imagem selecionada:</p>
                        <img src="${e.target.result}" alt="Preview da imagem" width="150">
                    `;
                    
                    // Insere após o input
                    inputImagem.parentNode.insertBefore(preview, inputImagem.nextSibling);
                }
                reader.readAsDataURL(file);
            }
        });
    }
});

/**
 * Calcula o preço de venda baseado no custo e margem
 */
function calcularPrecoVenda() {
    const custo = parseFloat(precoCusto.value) || 0;
    const margem = parseFloat(margemLucro.value) || 0;
    
    if (custo > 0 && margem > 0) {
        const venda = custo * (1 + (margem / 100));
        precoVenda.value = venda.toFixed(2);
    }
}