document.addEventListener('DOMContentLoaded', function() {
    // Animação de cards ao entrar na viewport
    const animateOnScroll = () => {
        const cards = document.querySelectorAll('.card');
        const windowHeight = window.innerHeight;
        
        cards.forEach(card => {
            const cardPosition = card.getBoundingClientRect().top;
            const animationPoint = windowHeight - 100;
            
            if (cardPosition < animationPoint) {
                card.style.opacity = '1';
                card.style.transform = 'translateY(0)';
            }
        });
    };
    
    // Configuração inicial para cards
    const cards = document.querySelectorAll('.card');
    cards.forEach((card, index) => {
        card.style.opacity = '0';
        card.style.transform = 'translateY(20px)';
        card.style.transition = `all 0.5s ease ${index * 0.1}s`;
    });
    
    window.addEventListener('scroll', animateOnScroll);
    animateOnScroll(); // Executa uma vez ao carregar
    
    // Tooltips
    const tooltips = document.querySelectorAll('.tooltip');
    tooltips.forEach(tooltip => {
        tooltip.addEventListener('mouseenter', function() {
            const tooltipText = this.querySelector('.tooltip-text');
            tooltipText.style.visibility = 'visible';
            tooltipText.style.opacity = '1';
        });
        
        tooltip.addEventListener('mouseleave', function() {
            const tooltipText = this.querySelector('.tooltip-text');
            tooltipText.style.visibility = 'hidden';
            tooltipText.style.opacity = '0';
        });
    });
    
    // Modal
    const modalTriggers = document.querySelectorAll('[data-modal-target]');
    const modals = document.querySelectorAll('.modal-overlay');
    const modalCloseButtons = document.querySelectorAll('.modal-close');
    
    modalTriggers.forEach(trigger => {
        trigger.addEventListener('click', function() {
            const target = this.getAttribute('data-modal-target');
            const modal = document.querySelector(target);
            modal.classList.add('active');
            document.body.style.overflow = 'hidden';
        });
    });
    
    modalCloseButtons.forEach(button => {
        button.addEventListener('click', function() {
            const modal = this.closest('.modal-overlay');
            modal.classList.remove('active');
            document.body.style.overflow = 'auto';
        });
    });
    
    modals.forEach(modal => {
        modal.addEventListener('click', function(e) {
            if (e.target === this) {
                this.classList.remove('active');
                document.body.style.overflow = 'auto';
            }
        });
    });
    
    // Adicionar funcionário
    const addFuncionarioBtn = document.getElementById('add-funcionario');
    const funcionariosContainer = document.getElementById('funcionarios-container');
    
    if (addFuncionarioBtn && funcionariosContainer) {
        addFuncionarioBtn.addEventListener('click', function() {
            const index = funcionariosContainer.children.length;
            const div = document.createElement('div');
            div.className = 'funcionario-item hover-float';
            div.innerHTML = `
                <div class="row g-3">
                    <div class="col-md-5">
                        <label class="form-label">Cargo</label>
                        <select class="form-select" name="funcionarios[${index}][cargo]">
                            <option value="">Selecione...</option>
                            <option value="simples">Funcionário Simples</option>
                            <option value="gerente">Gerente</option>
                            <option value="limpeza">Limpeza</option>
                            <option value="outro">Outro</option>
                        </select>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label">Salário (MT)</label>
                        <input type="number" step="0.01" class="form-control" name="funcionarios[${index}][salario]">
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <button type="button" class="btn btn-danger btn-sm remove-funcionario">
                            <i class="bi bi-trash"></i>
                        </button>
                    </div>
                </div>
            `;
            
            funcionariosContainer.appendChild(div);
            
            // Animar a entrada do novo item
            div.style.opacity = '0';
            div.style.transform = 'translateY(20px)';
            setTimeout(() => {
                div.style.opacity = '1';
                div.style.transform = 'translateY(0)';
            }, 10);
            
            // Adicionar evento para mostrar campo "Outro cargo"
            const select = div.querySelector('select');
            select.addEventListener('change', function() {
                if (this.value === 'outro') {
                    if (!div.querySelector('.outro-cargo-row')) {
                        const outroDiv = document.createElement('div');
                        outroDiv.className = 'row mt-2 outro-cargo-row';
                        outroDiv.innerHTML = `
                            <div class="col-md-12">
                                <label class="form-label">Especificar Cargo</label>
                                <input type="text" class="form-control" name="funcionarios[${index}][outro_cargo]">
                            </div>
                        `;
                        div.appendChild(outroDiv);
                        
                        // Animar a entrada
                        outroDiv.style.opacity = '0';
                        outroDiv.style.height = '0';
                        setTimeout(() => {
                            outroDiv.style.opacity = '1';
                            outroDiv.style.height = 'auto';
                        }, 10);
                    }
                } else {
                    const outroDiv = div.querySelector('.outro-cargo-row');
                    if (outroDiv) {
                        outroDiv.style.opacity = '0';
                        outroDiv.style.height = '0';
                        setTimeout(() => {
                            div.removeChild(outroDiv);
                        }, 300);
                    }
                }
            });
        });
        
        // Remover funcionário
        document.addEventListener('click', function(e) {
            if (e.target.classList.contains('remove-funcionario') {
                const item = e.target.closest('.funcionario-item');
                if (document.querySelectorAll('.funcionario-item').length > 1) {
                    item.style.opacity = '0';
                    item.style.height = item.offsetHeight + 'px';
                    
                    setTimeout(() => {
                        item.style.height = '0';
                        item.style.padding = '0';
                        item.style.margin = '0';
                        
                        setTimeout(() => {
                            item.remove();
                            
                            // Reindexar os funcionários
                            const items = funcionariosContainer.querySelectorAll('.funcionario-item');
                            items.forEach((item, index) => {
                                // Atualizar os nomes dos campos
                                const select = item.querySelector('select');
                                if (select) select.name = `funcionarios[${index}][cargo]`;
                                
                                const inputSalario = item.querySelector('input[type="number"]');
                                if (inputSalario) inputSalario.name = `funcionarios[${index}][salario]`;
                                
                                const inputOutro = item.querySelector('input[type="text"]');
                                if (inputOutro) inputOutro.name = `funcionarios[${index}][outro_cargo]`;
                            });
                        }, 300);
                    }, 10);
                } else {
                    // Feedback visual
                    item.classList.add('shake-animation');
                    setTimeout(() => {
                        item.classList.remove('shake-animation');
                    }, 500);
                    
                    // Exibir mensagem
                    const alert = document.createElement('div');
                    alert.className = 'alert alert-warning mt-2';
                    alert.textContent = 'Você deve ter pelo menos um funcionário.';
                    item.appendChild(alert);
                    
                    setTimeout(() => {
                        alert.remove();
                    }, 3000);
                }
            }
        });
    }
    
    // Mostrar/ocultar campos de aluguel
    const aluguelCheck = document.getElementById('aluguel_check');
    if (aluguelCheck) {
        aluguelCheck.addEventListener('change', function() {
            const aluguelFields = document.querySelectorAll('#aluguel_valor, #aluguel_periodo');
            aluguelFields.forEach(field => {
                field.disabled = !this.checked;
                if (this.checked) {
                    field.classList.add('glow-on-hover');
                } else {
                    field.classList.remove('glow-on-hover');
                }
            });
        });
    }
    
    // Mostrar/ocultar campo de horas extras
    const horasExtrasCheck = document.getElementById('horas_extras_check');
    if (horasExtrasCheck) {
        horasExtrasCheck.addEventListener('change', function() {
            const horasExtrasValor = document.getElementById('horas_extras_valor');
            horasExtrasValor.disabled = !this.checked;
            if (this.checked) {
                horasExtrasValor.classList.add('glow-on-hover');
            } else {
                horasExtrasValor.classList.remove('glow-on-hover');
            }
        });
    }
    
    // Inicializar campos desabilitados
    if (aluguelCheck) {
        document.getElementById('aluguel_valor').disabled = !aluguelCheck.checked;
        document.getElementById('aluguel_periodo').disabled = !aluguelCheck.checked;
    }
    
    if (horasExtrasCheck) {
        document.getElementById('horas_extras_valor').disabled = !horasExtrasCheck.checked;
    }
    
    // Efeito de digitação para títulos
    const typeWriter = (element, text, speed = 100) => {
        let i = 0;
        element.textContent = '';
        const typing = () => {
            if (i < text.length) {
                element.textContent += text.charAt(i);
                i++;
                setTimeout(typing, speed);
            }
        };
        typing();
    };
    
    const pageTitle = document.querySelector('.page-title');
    if (pageTitle) {
        const originalText = pageTitle.textContent;
        pageTitle.textContent = '';
        setTimeout(() => {
            typeWriter(pageTitle, originalText);
        }, 500);
    }
    
    // Progress bars animation
    const progressBars = document.querySelectorAll('.progress-bar');
    progressBars.forEach(bar => {
        const width = bar.getAttribute('aria-valuenow');
        bar.style.width = '0';
        setTimeout(() => {
            bar.style.width = `${width}%`;
        }, 300);
    });
    
    // Smooth scroll para links internos
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function(e) {
            e.preventDefault();
            const target = document.querySelector(this.getAttribute('href'));
            if (target) {
                window.scrollTo({
                    top: target.offsetTop - 80,
                    behavior: 'smooth'
                });
            }
        });
    });
    
    // Atualizar valores em tempo real
    const updateCalculations = () => {
        // Aqui você pode adicionar lógica para atualizar cálculos em tempo real
        // Exemplo: atualizar total de despesas conforme campos são preenchidos
    };
    
    // Observar mudanças nos campos de formulário
    document.querySelectorAll('input, select').forEach(element => {
        element.addEventListener('input', updateCalculations);
        element.addEventListener('change', updateCalculations);
    });
    
    // Efeito de hover nos botões
    const buttons = document.querySelectorAll('.btn');
    buttons.forEach(button => {
        button.addEventListener('mouseenter', function() {
            this.classList.add('hover-float');
        });
        
        button.addEventListener('mouseleave', function() {
            this.classList.remove('hover-float');
        });
    });
    
    // Carregar gráficos (se houver)
    if (typeof Chart !== 'undefined') {
        // Exemplo de gráfico - você pode personalizar conforme necessário
        const ctx = document.getElementById('salesChart');
        if (ctx) {
            new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: ['Jan', 'Fev', 'Mar', 'Abr', 'Mai', 'Jun'],
                    datasets: [{
                        label: 'Vendas Mensais',
                        data: [12000, 19000, 15000, 18000, 21000, 23000],
                        backgroundColor: 'rgba(26, 115, 232, 0.7)',
                        borderColor: 'rgba(26, 115, 232, 1)',
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    scales: {
                        y: {
                            beginAtZero: true
                        }
                    },
                    animation: {
                        duration: 2000
                    }
                }
            });
        }
    }
});

// Adicionar classe shake animation ao CSS
const style = document.createElement('style');
style.textContent = `
    @keyframes shake {
        0%, 100% { transform: translateX(0); }
        10%, 30%, 50%, 70%, 90% { transform: translateX(-5px); }
        20%, 40%, 60%, 80% { transform: translateX(5px); }
    }
    
    .shake-animation {
        animation: shake 0.5s cubic-bezier(.36,.07,.19,.97) both;
    }
`;
document.head.appendChild(style);