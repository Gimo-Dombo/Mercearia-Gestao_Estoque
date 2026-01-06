// cadastrar_fornecedor.js - Sistema de Cadastro de Fornecedores

class CadastroFornecedorManager {
    constructor() {
        this.init();
    }

    init() {
        this.setupEventListeners();
        this.setupMasks();
        this.setupRealTimeUpdates();
    }

    setupEventListeners() {
        // Atualizar preview em tempo real
        const inputs = ['nome', 'cpf_cnpj', 'categoria', 'email', 'telefone', 'prazo_entrega', 'limite_credito', 'fornecedor_preferencial', 'ativo'];
        inputs.forEach(input => {
            const element = document.getElementById(input);
            if (element) {
                element.addEventListener('input', () => this.atualizarPreview());
                element.addEventListener('change', () => this.atualizarPreview());
            }
        });

        // Validação do formulário
        const form = document.getElementById('formFornecedor');
        if (form) {
            form.addEventListener('submit', (e) => this.validarFormulario(e));
        }

        // Buscar CEP
        const cepInput = document.getElementById('cep');
        if (cepInput) {
            cepInput.addEventListener('blur', () => this.buscarCEP());
        }
    }

    setupMasks() {
        // Máscara de CPF/CNPJ
        const cpfCnpjInput = document.getElementById('cpf_cnpj');
        if (cpfCnpjInput) {
            cpfCnpjInput.addEventListener('input', (e) => {
                let value = e.target.value.replace(/\D/g, '');
                
                if (value.length <= 11) {
                    // CPF
                    value = value.replace(/(\d{3})(\d)/, '$1.$2');
                    value = value.replace(/(\d{3})(\d)/, '$1.$2');
                    value = value.replace(/(\d{3})(\d{1,2})$/, '$1-$2');
                } else {
                    // CNPJ
                    value = value.replace(/^(\d{2})(\d)/, '$1.$2');
                    value = value.replace(/^(\d{2})\.(\d{3})(\d)/, '$1.$2.$3');
                    value = value.replace(/\.(\d{3})(\d)/, '.$1/$2');
                    value = value.replace(/(\d{4})(\d)/, '$1-$2');
                }
                
                e.target.value = value;
            });
        }

        // Máscara de telefone
        const phoneInputs = document.querySelectorAll('.phone');
        phoneInputs.forEach(input => {
            input.addEventListener('input', (e) => {
                let value = e.target.value.replace(/\D/g, '');
                
                if (value.length <= 10) {
                    // Telefone fixo
                    value = value.replace(/(\d{2})(\d)/, '($1) $2');
                    value = value.replace(/(\d{4})(\d)/, '$1-$2');
                } else {
                    // Celular
                    value = value.replace(/(\d{2})(\d)/, '($1) $2');
                    value = value.replace(/(\d{5})(\d)/, '$1-$2');
                }
                
                e.target.value = value;
            });
        });

        // Máscara de CEP
        const cepInput = document.getElementById('cep');
        if (cepInput) {
            cepInput.addEventListener('input', (e) => {
                let value = e.target.value.replace(/\D/g, '');
                value = value.replace(/^(\d{5})(\d)/, '$1-$2');
                e.target.value = value;
            });
        }

        // Máscara de moeda
        const moneyInputs = document.querySelectorAll('.money');
        moneyInputs.forEach(input => {
            input.addEventListener('input', (e) => {
                let value = e.target.value.replace(/\D/g, '');
                value = (value / 100).toFixed(2);
                value = value.replace('.', ',');
                value = value.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
                
                if (value === '0,00') {
                    e.target.value = '';
                } else {
                    e.target.value = value;
                }
            });

            input.addEventListener('blur', (e) => {
                if (e.target.value) {
                    let value = e.target.value.replace(/\D/g, '');
                    value = (value / 100).toFixed(2);
                    value = value.replace('.', ',');
                    value = value.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
                    e.target.value = value;
                }
            });
        });
    }

    setupRealTimeUpdates() {
        // Atualizações em tempo real para melhor UX
        setInterval(() => {
            this.atualizarAnalise();
        }, 1000);
    }

    atualizarPreview() {
        const nome = document.getElementById('nome').value || 'Nome do Fornecedor';
        const cpfCnpj = document.getElementById('cpf_cnpj').value || '-';
        const categoria = document.getElementById('categoria').value;
        const email = document.getElementById('email').value;
        const telefone = document.getElementById('telefone').value || document.getElementById('celular').value;
        const prazoEntrega = document.getElementById('prazo_entrega').value;
        const limiteCredito = document.getElementById('limite_credito').value;
        const fornecedorPreferencial = document.getElementById('fornecedor_preferencial').checked;
        const ativo = document.getElementById('ativo').checked;

        // Atualizar elementos do preview
        const previewNome = document.getElementById('preview-nome');
        const previewDocument = document.getElementById('preview-document');
        const previewCategoria = document.getElementById('preview-categoria');
        const previewEmail = document.getElementById('preview-email');
        const previewPhone = document.getElementById('preview-phone');
        const previewPrazo = document.getElementById('preview-prazo');
        const previewCredito = document.getElementById('preview-credito');
        const previewStatus = document.getElementById('preview-status');
        const previewPreferencial = document.getElementById('preview-preferencial');

        if (previewNome) previewNome.textContent = nome;
        
        if (previewDocument) {
            const tipo = document.getElementById('tipo').value;
            const label = tipo === 'juridica' ? 'CNPJ' : 'CPF';
            previewDocument.textContent = `${label}: ${cpfCnpj}`;
        }
        
        if (previewCategoria) {
            previewCategoria.textContent = categoria ? `Categoria: ${categoria}` : 'Categoria: -';
        }
        
        if (previewEmail) {
            const emailSpan = previewEmail.querySelector('span');
            emailSpan.textContent = email || 'E-mail não informado';
            previewEmail.style.opacity = email ? '1' : '0.6';
        }
        
        if (previewPhone) {
            const phoneSpan = previewPhone.querySelector('span');
            phoneSpan.textContent = telefone || 'Telefone não informado';
            previewPhone.style.opacity = telefone ? '1' : '0.6';
        }
        
        if (previewPrazo) {
            const prazoSpan = previewPrazo.querySelector('span');
            prazoSpan.textContent = prazoEntrega ? `Prazo: ${prazoEntrega} dias` : 'Prazo: - dias';
        }
        
        if (previewCredito) {
            const creditoSpan = previewCredito.querySelector('span');
            const valor = limiteCredito || '0,00';
            creditoSpan.textContent = `Crédito: MZN ${valor}`;
        }
        
        if (previewStatus) {
            previewStatus.textContent = ativo ? 'Ativo' : 'Inativo';
            previewStatus.className = `status-badge ${ativo ? 'active' : 'inactive'}`;
        }
        
        if (previewPreferencial) {
            if (fornecedorPreferencial) {
                previewPreferencial.classList.remove('hidden');
            } else {
                previewPreferencial.classList.add('hidden');
            }
        }
    }

    atualizarAnalise() {
        const categoria = document.getElementById('categoria').value;
        const prazoEntrega = document.getElementById('prazo_entrega').value;
        const limiteCredito = this.parseMoney(document.getElementById('limite_credito').value);
        const fornecedorPreferencial = document.getElementById('fornecedor_preferencial').checked;

        // Atualizar análise
        this.atualizarDisplay('analysis-categoria', categoria || '-');
        this.atualizarDisplay('analysis-prazo', prazoEntrega ? `${prazoEntrega} dias` : '-');
        
        const creditoFormatado = limiteCredito > 0 ? `MZN ${limiteCredito.toLocaleString('pt-PT', {minimumFractionDigits: 2})}` : '-';
        this.atualizarDisplay('analysis-credito', creditoFormatado);
        
        // Classificação baseada nos dados
        let classificacao = '-';
        let classificacaoClass = 'regular';
        
        if (fornecedorPreferencial) {
            classificacao = 'Excelente';
            classificacaoClass = 'excelente';
        } else if (limiteCredito > 10000) {
            classificacao = 'Bom';
            classificacaoClass = 'bom';
        } else if (categoria && prazoEntrega) {
            classificacao = 'Regular';
            classificacaoClass = 'regular';
        }

        const classificacaoElement = document.getElementById('analysis-classificacao');
        if (classificacaoElement) {
            classificacaoElement.textContent = classificacao;
            classificacaoElement.className = `rating ${classificacaoClass}`;
        }
    }

    atualizarDisplay(elementId, value) {
        const element = document.getElementById(elementId);
        if (element) {
            element.textContent = value;
        }
    }

    parseMoney(value) {
        if (!value) return 0;
        const cleanValue = value.replace(/\./g, '').replace(',', '.');
        return parseFloat(cleanValue) || 0;
    }

    async buscarCEP() {
        const cepInput = document.getElementById('cep');
        const cep = cepInput.value.replace(/\D/g, '');
        
        if (cep.length !== 8) {
            return;
        }

        this.showLoading('Buscando CEP...');

        try {
            // Em produção, usaria a API dos Correios ou ViaCEP
            // Simulação de busca
            await new Promise(resolve => setTimeout(resolve, 1000));
            
            // Dados mockados para exemplo
            const enderecoMock = {
                logradouro: 'Avenida Paulista',
                bairro: 'Bela Vista',
                cidade: 'São Paulo',
                estado: 'SP'
            };
            
            document.getElementById('logradouro').value = enderecoMock.logradouro;
            document.getElementById('bairro').value = enderecoMock.bairro;
            document.getElementById('cidade').value = enderecoMock.cidade;
            document.getElementById('estado').value = enderecoMock.estado;
            
            this.mostrarNotificacao('CEP encontrado com sucesso!', 'success');
            
        } catch (error) {
            this.mostrarNotificacao('Erro ao buscar CEP. Preencha manualmente.', 'error');
            console.error('Erro ao buscar CEP:', error);
        } finally {
            this.hideLoading();
        }
    }

    validarFormulario(e) {
        const nome = document.getElementById('nome').value.trim();
        const tipo = document.getElementById('tipo').value;
        const cpfCnpj = document.getElementById('cpf_cnpj').value;
        const email = document.getElementById('email').value;

        let errors = [];

        // Validações
        if (!nome) {
            errors.push('O nome do fornecedor é obrigatório.');
        }

        if (cpfCnpj) {
            if (tipo === 'fisica' && !this.validarCPF(cpfCnpj)) {
                errors.push('CPF inválido.');
            } else if (tipo === 'juridica' && !this.validarCNPJ(cpfCnpj)) {
                errors.push('CNPJ inválido.');
            }
        }

        if (email && !this.validarEmail(email)) {
            errors.push('E-mail inválido.');
        }

        if (errors.length > 0) {
            e.preventDefault();
            this.mostrarErrosValidacao(errors);
            return false;
        }

        return true;
    }

    validarCPF(cpf) {
        cpf = cpf.replace(/\D/g, '');
        return cpf.length === 11;
    }

    validarCNPJ(cnpj) {
        cnpj = cnpj.replace(/\D/g, '');
        return cnpj.length === 14;
    }

    validarEmail(email) {
        const regex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return regex.test(email);
    }

    mostrarErrosValidacao(errors) {
        const errorHtml = errors.map(error => 
            `<div class="alert alert-danger">
                <div class="alert-icon">
                    <i class="fas fa-exclamation-circle"></i>
                </div>
                <div class="alert-content">
                    <p>${error}</p>
                </div>
                <button class="alert-close" onclick="this.parentElement.remove()">
                    <i class="fas fa-times"></i>
                </button>
            </div>`
        ).join('');

        // Inserir antes do formulário
        const form = document.getElementById('formFornecedor');
        form.insertAdjacentHTML('beforebegin', errorHtml);

        // Rolagem para o primeiro erro
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    limparFormulario() {
        if (confirm('Tem certeza que deseja limpar todos os campos do formulário?')) {
            document.getElementById('formFornecedor').reset();
            this.atualizarPreview();
            this.atualizarAnalise();
            this.mostrarNotificacao('Formulário limpo com sucesso!', 'success');
        }
    }

    // Utilitários
    showLoading(message = 'Processando...') {
        let loader = document.getElementById('loadingOverlay');
        
        if (!loader) {
            loader = document.createElement('div');
            loader.id = 'loadingOverlay';
            loader.innerHTML = `
                <div class="loading-content">
                    <div class="loading-spinner"></div>
                    <p>${message}</p>
                </div>
            `;
            document.body.appendChild(loader);
        }
        
        loader.style.display = 'flex';
    }

    hideLoading() {
        const loader = document.getElementById('loadingOverlay');
        if (loader) {
            loader.style.display = 'none';
        }
    }

    mostrarNotificacao(mensagem, tipo = 'info') {
        const notification = document.createElement('div');
        notification.className = `notification ${tipo}`;
        notification.innerHTML = `
            <div class="notification-content">
                <i class="fas fa-${this.getNotificationIcon(tipo)}"></i>
                <span>${mensagem}</span>
            </div>
            <button class="notification-close" onclick="this.parentElement.remove()">&times;</button>
        `;
        
        document.body.appendChild(notification);
        
        // Animar entrada
        setTimeout(() => notification.classList.add('show'), 100);
        
        // Auto-remover após 5 segundos
        setTimeout(() => {
            notification.classList.remove('show');
            setTimeout(() => notification.remove(), 300);
        }, 5000);
    }

    getNotificationIcon(tipo) {
        const icons = {
            'info': 'info-circle',
            'success': 'check-circle',
            'warning': 'exclamation-triangle',
            'error': 'times-circle'
        };
        return icons[tipo] || 'info-circle';
    }
}

// Funções globais
function toggleTipoPessoa() {
    window.cadastroFornecedorManager.toggleTipoPessoa();
}

function buscarCEP() {
    window.cadastroFornecedorManager.buscarCEP();
}

function limparFormulario() {
    window.cadastroFornecedorManager.limparFormulario();
}

function atualizarPreview() {
    window.cadastroFornecedorManager.atualizarPreview();
}

// Inicializar quando o DOM estiver carregado
document.addEventListener('DOMContentLoaded', function() {
    window.cadastroFornecedorManager = new CadastroFornecedorManager();
});

// Adicionar estilos para notificações e loading
const additionalStyles = `
.form-group:has(.form-control:invalid:not(:focus):not(:placeholder-shown)) {
    animation: shake 0.5s ease-in-out;
}

@keyframes shake {
    0%, 100% { transform: translateX(0); }
    25% { transform: translateX(-5px); }
    75% { transform: translateX(5px); }
}

.loading-overlay {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.5); 
    display: flex;
    justify-content: center;
    align-items: center;
    z-index: 1000;
}   
.loading-content {
    text-align: center; 
    color: #fff;
}
.loading-spinner {
    border: 8px solid #f3f3f3;  
    border-top: 8px solid #3498db;  
    border-radius: 50%; 
    width: 60px;
    height: 60px;
    animation: spin 1s linear infinite;
    margin: 0 auto 10px;    
}
@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}   
.notification {
    position: fixed;    
    top: 20px;    
    right: 20px;    
    background: #333;    
    color: #fff;    
    padding: 15px 20px;    
    border-radius: 5px;    
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    opacity: 0;    
    transform: translateY(-20px);   
    transition: opacity 0.3s ease, transform 0.3s ease;
    z-index: 1001;  
}
.notification.show {
    opacity: 1;
    transform: translateY(0);
}
.notification.info { background: #3498db; }     
.notification.success { background: #2ecc71; }     
.notification.warning { background: #f39c12; }     
.notification.error { background: #e74c3c; }    
.notification-close {    
    background: none;
    border: none;    
    color: #fff;    
    font-size: 16px;    
    cursor: pointer;    
    position: absolute;    
    top: 5px;   
    right: 10px; 
}
`;
const styleSheet = document.createElement("style");
styleSheet.type = "text/css";
styleSheet.innerText = additionalStyles;
document.head.appendChild(styleSheet);