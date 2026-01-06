document.addEventListener('DOMContentLoaded', function() {
    // Função para copiar detalhes do log
    function setupCopyButtons() {
        const copyButtons = document.querySelectorAll('.copy-btn');
        
        copyButtons.forEach(button => {
            button.addEventListener('click', function() {
                const detailRow = this.closest('.detail-row');
                const valueElement = detailRow.querySelector('.detail-value');
                let textToCopy = valueElement.textContent.trim();
                
                // Se for um JSON formatado, pegar o texto original
                if (valueElement.querySelector('pre')) {
                    textToCopy = valueElement.querySelector('pre').textContent;
                }
                
                navigator.clipboard.writeText(textToCopy).then(() => {
                    // Feedback visual
                    const originalText = this.innerHTML;
                    this.innerHTML = '<i class="fas fa-check"></i> Copiado!';
                    
                    setTimeout(() => {
                        this.innerHTML = originalText;
                    }, 2000);
                }).catch(err => {
                    console.error('Erro ao copiar texto: ', err);
                });
            });
        });
    }
    
    // Função para expandir/collapsar seções longas
    function setupExpandableSections() {
        const expandableSections = document.querySelectorAll('.expandable');
        
        expandableSections.forEach(section => {
            const toggleBtn = document.createElement('button');
            toggleBtn.className = 'expand-btn btn btn-sm btn-secondary';
            toggleBtn.innerHTML = '<i class="fas fa-expand"></i> Expandir';
            
            section.parentNode.insertBefore(toggleBtn, section);
            
            toggleBtn.addEventListener('click', function() {
                section.classList.toggle('expanded');
                
                if (section.classList.contains('expanded')) {
                    this.innerHTML = '<i class="fas fa-compress"></i> Reduzir';
                } else {
                    this.innerHTML = '<i class="fas fa-expand"></i> Expandir';
                }
            });
        });
    }
    
    // Inicializar funções
    setupCopyButtons();
    setupExpandableSections();
    
    // Adicionar botões de cópia dinamicamente
    const detailRows = document.querySelectorAll('.detail-row');
    detailRows.forEach(row => {
        const copyBtn = document.createElement('button');
        copyBtn.className = 'copy-btn btn btn-xs btn-secondary';
        copyBtn.innerHTML = '<i class="fas fa-copy"></i>';
        copyBtn.title = 'Copiar para área de transferência';
        
        const valueCell = row.querySelector('.detail-value');
        if (valueCell && valueCell.textContent.trim() !== 'N/A' && 
            valueCell.textContent.trim() !== 'Nenhuma' && 
            valueCell.textContent.trim() !== 'Nenhum') {
            valueCell.appendChild(copyBtn);
        }
    });
    
    // Marcar como lido se houver um ID de log
    const logId = new URLSearchParams(window.location.search).get('id');
    if (logId) {
        fetch(`api/marcar_log_lido.php?id=${logId}`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            }
        }).catch(error => console.error('Erro ao marcar log como lido:', error));
    }
});