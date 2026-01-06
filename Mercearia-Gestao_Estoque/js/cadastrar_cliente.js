// cadastrar_cliente.js - Sistema de Cadastro de Clientes

class CadastroClienteManager {
    constructor() {
        this.init();
    }

    init() {
        this.setupEventListeners();
        this.setupMasks();
        this.setupRealTimeUpdates();
        this.setupAutoComplete();
    }

    setupEventListeners() {
        // Atualizar preview em tempo real
        const inputs = ['nome', 'cpf_cnpj', 'email', 'telefone', 'celular', 'logradouro', 'numero', 'bairro', 'cidade', 'estado'];
        inputs.forEach(input => {
            const element = document.getElementById(input);
            if (element) {
                element.addEventListener('input', () => this.atualizarPreview());
            }
        });

        // Cálculos de idade e segmento
        const dataNascimento = document.getElementById('data_nascimento');
        const rendaMensal = document.getElementById('renda_mensal');
        
        if (dataNascimento) {
            dataNascimento.addEventListener('change', () => this.atualizarAnalise());
        }
        
        if (rendaMensal) {
            rendaMensal.addEventListener('input', () => this.atualizarAnalise());
        }

        // Validação do formulário
        const form = document.getElementById('formCliente');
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

    setupAutoComplete() {
        // Em produção, implementaria autocomplete para CEP, cidade, etc.
    }

    atualizarPreview() {
        const nome = document.getElementById('nome').value || 'Nome do Cliente';
        const cpfCnpj = document.getElementById('cpf_cnpj').value || '-';
        const email = document.getElementById('email').value;
        const telefone = document.getElementById('telefone').value || document.getElementById('celular').value;
        const logradouro = document.getElementById('logradouro').value;
        const numero = document.getElementById('numero').value;
        const bairro = document.getElementById('bairro').value;
        const cidade = document.getElementById('cidade').value;
        const estado = document.getElementById('estado').value;

        // Atualizar elementos do preview
        const previewNome = document.getElementById('preview-nome');
        const previewDocument = document.getElementById('preview-document');
        const previewEmail = document.getElementById('preview-email');
        const previewPhone = document.getElementById('preview-phone');
        const previewAddress = document.getElementById('preview-address');

        if (previewNome) previewNome.textContent = nome;
        
        if (previewDocument) {
            const tipo = document.getElementById('tipo').value;
            const label = tipo === 'juridica' ? 'CNPJ' : 'CPF';
            previewDocument.textContent = `${label}: ${cpfCnpj}`;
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
        
        if (previewAddress) {
            const addressSpan = previewAddress.querySelector('span');
            if (logradouro && numero && cidade && estado) {
                addressSpan.textContent = `${logradouro}, ${numero} - ${bairro}, ${cidade}/${estado}`;
                previewAddress.style.opacity = '1';
            } else {
                addressSpan.textContent = 'Endereço não informado';
                previewAddress.style.opacity = '0.6';
            }
        }
    }

    atualizarAnalise() {
        const dataNascimento = document.getElementById('data_nascimento').value;
        const rendaMensal = this.parseMoney(document.getElementById('renda_mensal').value);
        
        // Calcular idade
        let idade = '-';
        let segmento = '-';
        let rendaFormatada = '-';
        let potencial = '-';
        let potencialClass = '';

        if (dataNascimento) {
            const hoje = new Date();
            const nascimento = new Date(dataNascimento);
            let idadeCalculada = hoje.getFullYear() - nascimento.getFullYear();
            
            const mes = hoje.getMonth();
            const dia = hoje.getDate();
            if (mes < nascimento.getMonth() || (mes === nascimento.getMonth() && dia < nascimento.getDate())) {
                idadeCalculada--;
            }
            
            idade = `${idadeCalculada} anos`;
            
            // Definir segmento por idade
            if (idadeCalculada < 25) segmento = 'Jovem';
            else if (idadeCalculada < 45) segmento = 'Adulto';
            else if (idadeCalculada < 60) segmento = 'Maduro';
            else segmento = 'Sênior';
        }

        // Formatar renda
        if (rendaMensal > 0) {
            rendaFormatada = `MZN ${rendaMensal.toLocaleString('pt-PT', {minimumFractionDigits: 2})}`;
            
            // Definir potencial por renda
            if (rendaMensal > 10000) {
                potencial = 'Excelente';
                potencialClass = 'excelente';
            } else if (rendaMensal > 5000) {
                potencial = 'Bom';
                potencialClass = 'bom';
            } else {
                potencial = 'Regular';
                potencialClass = 'regular';
            }
        }

        // Atualizar análise
        this.atualizarDisplay('analysis-segmento', segmento);
        this.atualizarDisplay('analysis-renda', rendaFormatada);
        this.atualizarDisplay('analysis-idade', idade);
        
        const potencialElement = document.getElementById('analysis-potencial');
        if (potencialElement) {
            potencialElement.textContent = potencial;
            potencialElement.className = `rating ${potencialClass}`;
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
                logradouro: 'Rua das Flores',
                bairro: 'Centro',
                cidade: 'São Paulo',
                estado: 'SP'
            };
            
            document.getElementById('logradouro').value = enderecoMock.logradouro;
            document.getElementById('bairro').value = enderecoMock.bairro;
            document.getElementById('cidade').value = enderecoMock.cidade;
            document.getElementById('estado').value = enderecoMock.estado;
            
            this.atualizarPreview();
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
        const dataNascimento = document.getElementById('data_nascimento').value;

        let errors = [];

        // Validações
        if (!nome) {
            errors.push('O nome do cliente é obrigatório.');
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

        if (dataNascimento && !this.validarDataNascimento(dataNascimento)) {
            errors.push('Data de nascimento inválida.');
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

    validarDataNascimento(data) {
        const nascimento = new Date(data);
        const hoje = new Date();
        return nascimento < hoje;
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
        const form = document.getElementById('formCliente');
        form.insertAdjacentHTML('beforebegin', errorHtml);

        // Rolagem para o primeiro erro
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    limparFormulario() {
        if (confirm('Tem certeza que deseja limpar todos os campos do formulário?')) {
            document.getElementById('formCliente').reset();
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
    window.cadastroClienteManager.toggleTipoPessoa();
}

function buscarCEP() {
    window.cadastroClienteManager.buscarCEP();
}

function limparFormulario() {
    window.cadastroClienteManager.limparFormulario();
}

function atualizarPreview() {
    window.cadastroClienteManager.atualizarPreview();
}

// Inicializar quando o DOM estiver carregado
document.addEventListener('DOMContentLoaded', function() {
    window.cadastroClienteManager = new CadastroClienteManager();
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
    background: rgba(255, 255, 255, 0.9);
    display: none;
    align-items: center;
    justify-content: center;
    z-index: 9999;
    flex-direction: column;
    gap: 1rem;
}

.loading-content {
    text-align: center;
}

.loading-spinner {
    width: 40px;
    height: 40px;
    border: 4px solid #f3f3f3;
    border-top: 4px solid #1a73e8;
    border-radius: 50%;
    animation: spin 1s linear infinite;
    margin: 0 auto 1rem;
}

@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

.notification {
    position: fixed;
    top: 20px;
    right: 20px;
    background: white;
    border-radius: 8px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
    padding: 1rem 1.5rem;
    display: flex;
    align-items: center;
    gap: 1rem;
    z-index: 10000;
    transform: translateX(400px);
    transition: transform 0.3s ease;
    border-left: 4px solid #1a73e8;
}

.notification.show {
    transform: translateX(0);
}

.notification.info {
    border-left-color: #1a73e8;
}

.notification.success {
    border-left-color: #34a853;
}

.notification.warning {
    border-left-color: #f9ab00;
}

.notification.error {
    border-left-color: #ea4335;
}

.notification-content {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    flex: 1;
}

.notification-close {
    background: none;
    border: none;
    font-size: 1.2rem;
    cursor: pointer;
    color: #5f6368;
}

.notification-close:hover {
    color: #202124;
}

@media (max-width: 768px) {
    .notification {
        left: 20px;
        right: 20px;
        transform: translateY(-100px);
    }
    
    .notification.show {
        transform: translateY(0);
    }
}
`;

const styleSheet = document.createElement('style');
styleSheet.textContent = additionalStyles;
document.head.appendChild(styleSheet);