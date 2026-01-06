/**
 * mask.js - Máscaras para campos do formulário
 */
document.addEventListener('DOMContentLoaded', function() {
    // Máscara para código de barras (EAN-13)
    const codigoBarras = document.getElementById('codigo_barras');
    if (codigoBarras) {
        codigoBarras.addEventListener('input', function(e) {
            // Remove tudo que não é dígito
            let valor = this.value.replace(/\D/g, '');
            
            // Limita a 13 caracteres
            if (valor.length > 13) {
                valor = valor.substring(0, 13);
            }
            
            this.value = valor;
        });
    }
    
    // Máscara para preços (formatação monetária)
    const formatarPreco = function(campo) {
        campo.addEventListener('blur', function() {
            let valor = parseFloat(this.value.replace(/[^\d,]/g, '').replace(',', '.'));
            
            if (isNaN(valor)) {
                valor = 0;
            }
            
            this.value = valor.toFixed(2);
        });
    };
    
    const precoCusto = document.getElementById('preco_custo');
    const precoVenda = document.getElementById('preco_venda');
    
    if (precoCusto) formatarPreco(precoCusto);
    if (precoVenda) formatarPreco(precoVenda);
    
    // Máscara para porcentagem (margem de lucro)
    const margemLucro = document.getElementById('margem_lucro');
    if (margemLucro) {
        margemLucro.addEventListener('blur', function() {
            let valor = parseFloat(this.value);
            
            if (isNaN(valor)) {
                valor = 0;
            } else if (valor > 1000) {
                valor = 1000;
            } else if (valor < 0) {
                valor = 0;
            }
            
            this.value = valor.toFixed(2);
        });
    }
    
    // Máscara para quantidade (sempre positivo)
    const camposQuantidade = [
        'quantidade_por_embalagem',
        'quantidade_estoque',
        'estoque_minimo'
    ];
    
    camposQuantidade.forEach(function(id) {
        const campo = document.getElementById(id);
        if (campo) {
            campo.addEventListener('blur', function() {
                let valor = parseFloat(this.value);
                
                if (isNaN(valor)) {
                    valor = 0;
                } else if (valor < 0) {
                    valor = 0;
                }
                
                this.value = valor;
            });
        }
    });
});