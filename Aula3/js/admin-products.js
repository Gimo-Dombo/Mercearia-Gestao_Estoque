/**
 * Script de administração para produtos
 * Funcionalidades para ativar produtos e imprimir códigos de barras
 */

document.addEventListener('DOMContentLoaded', function() {
    // Ativar produto
    document.querySelectorAll('.btn-activate').forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            const productId = this.getAttribute('data-id');
            
            if (confirm('Tem certeza que deseja ativar este produto?')) {
                activateProduct(productId);
            }
        });
    });

    // Imprimir código de barras
    document.querySelectorAll('.btn-print-barcode').forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            const productId = this.getAttribute('data-id');
            printBarcode(productId);
        });
    });

    // Verificar estoque baixo e mostrar alerta
    checkLowStock();
});

/**
 * Ativa um produto via AJAX
 */
function activateProduct(productId) {
    fetch(`../api/ativar_produto.php?id=${productId}`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(response => {
        if (!response.ok) {
            throw new Error('Erro na rede');
        }
        return response.json();
    })
    .then(data => {
        if (data.success) {
            showAlert('success', 'Produto ativado com sucesso!');
            setTimeout(() => location.reload(), 1500);
        } else {
            showAlert('error', data.message || 'Erro ao ativar produto');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showAlert('error', 'Erro ao comunicar com o servidor');
    });
}

/**
 * Abre janela para impressão de código de barras
 */
function printBarcode(productId) {
    const printWindow = window.open(
        `../imprimir_codigo_barras.php?id=${productId}`,
        '_blank',
        'width=600,height=600'
    );
    
    if (!printWindow) {
        showAlert('warning', 'Permita pop-ups para imprimir o código de barras');
    }
}

/**
 * Verifica estoque baixo e mostra alerta se necessário
 */
function checkLowStock() {
    const stockAlert = document.querySelector('.stock-alert');
    if (stockAlert) {
        // Animação pulsante para alerta de estoque
        setInterval(() => {
            stockAlert.style.transform = stockAlert.style.transform === 'scale(1.05)' ? 'scale(1)' : 'scale(1.05)';
        }, 1000);
    }
}

/**
 * Mostra alerta na tela
 */
function showAlert(type, message) {
    const alertDiv = document.createElement('div');
    alertDiv.className = `admin-alert admin-alert-${type}`;
    alertDiv.textContent = message;
    
    document.body.appendChild(alertDiv);
    
    setTimeout(() => {
        alertDiv.classList.add('fade-out');
        setTimeout(() => alertDiv.remove(), 500);
    }, 3000);
}

// Adiciona estilos dinâmicos para os alertas
const alertStyles = document.createElement('style');
alertStyles.textContent = `
    .admin-alert {
        position: fixed;
        top: 20px;
        right: 20px;
        padding: 15px 25px;
        border-radius: 5px;
        color: white;
        font-weight: 500;
        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        z-index: 1000;
        opacity: 1;
        transition: opacity 0.5s ease;
    }
    
    .admin-alert-success {
        background-color: #4CAF50;
    }
    
    .admin-alert-error {
        background-color: #F44336;
    }
    
    .admin-alert-warning {
        background-color: #FF9800;
    }
    
    .fade-out {
        opacity: 0 !important;
    }
`;
document.head.appendChild(alertStyles);