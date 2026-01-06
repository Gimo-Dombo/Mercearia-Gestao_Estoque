// Efeito de loading ao clicar em botões
document.querySelectorAll('.btn').forEach(button => {
    button.addEventListener('click', function(e) {
        if (this.classList.contains('btn-loading')) return;
        
        // Simular ação demorada apenas para demonstração
        if (this.type === 'submit' || this.classList.contains('btn-action-primary')) {
            this.classList.add('btn-loading');
            setTimeout(() => {
                this.classList.remove('btn-loading');
            }, 2000);
        }
    });
});

// Efeito de hover 3D nos botões
document.querySelectorAll('.btn').forEach(btn => {
    btn.addEventListener('mousemove', function(e) {
        const x = e.pageX - this.offsetLeft;
        const y = e.pageY - this.offsetTop;
        
        this.style.setProperty('--x', `${x}px`);
        this.style.setProperty('--y', `${y}px`);
        
        // Efeito de inclinação 3D
        const rect = this.getBoundingClientRect();
        const localX = e.clientX - rect.left;
        const localY = e.clientY - rect.top;
        
        const centerX = rect.width / 2;
        const centerY = rect.height / 2;
        
        const angleX = (localY - centerY) / 10;
        const angleY = (centerX - localX) / 10;
        
        this.style.transform = `translateY(-3px) rotateX(${angleX}deg) rotateY(${angleY}deg)`;
    });
    
    btn.addEventListener('mouseleave', function() {
        this.style.transform = 'translateY(0) rotateX(0) rotateY(0)';
    });
});

// Confirmação de exclusão
document.getElementById('btn-excluir')?.addEventListener('click', function(e) {
    if (!confirm('Tem certeza que deseja excluir este funcionário?\nEsta ação não pode ser desfeita.')) {
        e.preventDefault();
    } else {
        this.classList.add('deleting');
        setTimeout(() => {
            this.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Excluindo...';
        }, 500);
    }
});

// Efeito hover 3D melhorado
const buttons = document.querySelectorAll('.btn');
buttons.forEach(btn => {
    btn.addEventListener('mousemove', function(e) {
        const rect = this.getBoundingClientRect();
        const x = e.clientX - rect.left;
        const y = e.clientY - rect.top;
        
        const centerX = rect.width / 2;
        const centerY = rect.height / 2;
        
        const angleX = (y - centerY) / 10;
        const angleY = (centerX - x) / 10;
        
        this.style.transform = `translateY(-3px) rotateX(${angleX}deg) rotateY(${angleY}deg)`;
        this.style.boxShadow = `${-angleY}px ${angleX}px 15px rgba(0,0,0,0.1)`;
    });
    
    btn.addEventListener('mouseleave', function() {
        this.style.transform = 'translateY(0) rotateX(0) rotateY(0)';
        this.style.boxShadow = '0 4px 15px rgba(0, 0, 0, 0.1)';
    });
});