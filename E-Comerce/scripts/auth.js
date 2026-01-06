/**
 * Authentication System
 * Sistema completo de autenticação e gestão de usuários
 */

class AuthSystem {
    constructor() {
        this.currentUser = null;
        this.token = null;
        this.isAuthenticated = false;
        this.init();
    }

    init() {
        this.loadUser();
        this.setupEventListeners();
        this.setupAuthForms();
        this.updateUI();
    }

    loadUser() {
        try {
            const userData = localStorage.getItem('xhalunga_user');
            const token = localStorage.getItem('xhalunga_token');
            
            if (userData && token) {
                this.currentUser = JSON.parse(userData);
                this.token = token;
                this.isAuthenticated = true;
            }
        } catch (error) {
            console.error('Error loading user:', error);
            this.logout();
        }
    }

    setupEventListeners() {
        // Login trigger
        document.querySelectorAll('#loginBtn, #loginTrigger').forEach(btn => {
            btn?.addEventListener('click', (e) => {
                e.preventDefault();
                this.showAuthModal('login');
            });
        });

        // Register trigger
        document.querySelectorAll('#registerBtn, #registerTrigger').forEach(btn => {
            btn?.addEventListener('click', (e) => {
                e.preventDefault();
                this.showAuthModal('register');
            });
        });

        // Seller registration
        document.getElementById('startSellingBtn')?.addEventListener('click', (e) => {
            e.preventDefault();
            this.showAuthModal('seller');
        });

        // Logout
        document.getElementById('logoutBtn')?.addEventListener('click', (e) => {
            e.preventDefault();
            this.logout();
        });

        // Close modals
        document.querySelectorAll('.close-modal').forEach(closeBtn => {
            closeBtn.addEventListener('click', () => {
                this.closeAuthModal();
            });
        });

        // Close modals on outside click
        document.querySelectorAll('.modal').forEach(modal => {
            modal.addEventListener('click', (e) => {
                if (e.target === modal) {
                    this.closeAuthModal();
                }
            });
        });

        // Switch tabs
        document.addEventListener('click', (e) => {
            if (e.target.classList.contains('tab-btn')) {
                const tab = e.target.dataset.tab;
                this.switchAuthTab(tab);
            }
        });

        // Forgot password
        document.getElementById('forgotPasswordLink')?.addEventListener('click', (e) => {
            e.preventDefault();
            this.showForgotPasswordModal();
        });

        // Back to login
        document.getElementById('backToLogin')?.addEventListener('click', (e) => {
            e.preventDefault();
            this.showAuthModal('login');
        });

        // Social login
        document.querySelectorAll('.social-btn').forEach(btn => {
            btn.addEventListener('click', (e) => {
                const provider = e.target.classList.contains('google') ? 'google' : 'facebook';
                this.socialLogin(provider);
            });
        });
    }

    setupAuthForms() {
        // Login form
        const loginForm = document.getElementById('loginForm');
        if (loginForm) {
            loginForm.addEventListener('submit', (e) => {
                e.preventDefault();
                this.handleLogin();
            });
        }

        // Register form
        const registerForm = document.getElementById('registerForm');
        if (registerForm) {
            registerForm.addEventListener('submit', (e) => {
                e.preventDefault();
                this.handleRegister();
            });
        }

        // Seller form
        const sellerForm = document.getElementById('sellerForm');
        if (sellerForm) {
            sellerForm.addEventListener('submit', (e) => {
                e.preventDefault();
                this.handleSellerRegister();
            });
        }

        // Forgot password form
        const forgotForm = document.getElementById('forgotPasswordForm');
        if (forgotForm) {
            forgotForm.addEventListener('submit', (e) => {
                e.preventDefault();
                this.handleForgotPassword();
            });
        }

        // Password toggle
        document.querySelectorAll('.toggle-password').forEach(btn => {
            btn.addEventListener('click', (e) => {
                const targetId = e.target.closest('.toggle-password').dataset.target;
                this.togglePasswordVisibility(targetId);
            });
        });

        // Password strength
        const passwordInput = document.getElementById('regPassword');
        if (passwordInput) {
            passwordInput.addEventListener('input', (e) => {
                this.checkPasswordStrength(e.target.value);
            });
        }
    }

    async handleLogin() {
        const email = document.getElementById('loginEmail').value.trim();
        const password = document.getElementById('loginPassword').value;
        const rememberMe = document.getElementById('rememberMe')?.checked || false;

        // Validação
        if (!this.validateEmail(email)) {
            this.showError('loginEmailError', 'Por favor, insira um email válido');
            return;
        }

        if (!password) {
            this.showError('loginPasswordError', 'Por favor, insira sua senha');
            return;
        }

        // Mostrar loading
        this.setLoading('loginSubmitBtn', true);

        try {
            // Simulação de API call
            await this.mockApiCall(1000);

            // Verificar credenciais (em produção, seria uma chamada à API)
            const users = JSON.parse(localStorage.getItem('xhalunga_users') || '[]');
            const user = users.find(u => u.email === email && u.password === this.hashPassword(password));

            if (!user) {
                throw new Error('Credenciais inválidas');
            }

            // Login bem-sucedido
            const userData = {
                id: user.id,
                name: user.name,
                email: user.email,
                type: user.type || 'customer',
                phone: user.phone,
                avatar: user.avatar || `https://ui-avatars.com/api/?name=${encodeURIComponent(user.name)}&background=4CAF50&color=fff`,
                joined: user.joined || new Date().toISOString(),
                settings: user.settings || {}
            };

            const token = this.generateToken(userData);

            // Salvar dados
            if (rememberMe) {
                localStorage.setItem('xhalunga_user', JSON.stringify(userData));
                localStorage.setItem('xhalunga_token', token);
            } else {
                sessionStorage.setItem('xhalunga_user', JSON.stringify(userData));
                sessionStorage.setItem('xhalunga_token', token);
            }

            this.currentUser = userData;
            this.token = token;
            this.isAuthenticated = true;

            // Atualizar UI
            this.updateUI();
            this.closeAuthModal();

            // Mostrar mensagem de sucesso
            this.showToast(`Bem-vindo de volta, ${user.name}!`, 'success');

            // Redirecionar se necessário
            const redirect = this.getRedirectUrl();
            if (redirect) {
                setTimeout(() => {
                    window.location.href = redirect;
                }, 1500);
            }

        } catch (error) {
            this.showError('loginForm', 'Email ou senha incorretos');
            console.error('Login error:', error);
        } finally {
            this.setLoading('loginSubmitBtn', false);
        }
    }

    async handleRegister() {
        const firstName = document.getElementById('regFirstName').value.trim();
        const lastName = document.getElementById('regLastName').value.trim();
        const email = document.getElementById('regEmail').value.trim();
        const phone = document.getElementById('regPhone').value.trim();
        const password = document.getElementById('regPassword').value;
        const confirmPassword = document.getElementById('regConfirmPassword').value;
        const acceptTerms = document.getElementById('acceptTerms').checked;
        const marketingOptIn = document.getElementById('marketingOptIn')?.checked || false;

        // Validação
        const errors = [];

        if (!firstName) errors.push({ field: 'regFirstNameError', message: 'Por favor, insira seu primeiro nome' });
        if (!lastName) errors.push({ field: 'regLastNameError', message: 'Por favor, insira seu sobrenome' });
        if (!this.validateEmail(email)) errors.push({ field: 'regEmailError', message: 'Por favor, insira um email válido' });
        if (!this.validatePhone(phone)) errors.push({ field: 'regPhoneError', message: 'Por favor, insira um número de telefone válido' });
        if (!this.validatePassword(password)) errors.push({ field: 'regPasswordError', message: 'A senha deve ter pelo menos 8 caracteres' });
        if (password !== confirmPassword) errors.push({ field: 'regConfirmPasswordError', message: 'As senhas não coincidem' });
        if (!acceptTerms) errors.push({ field: 'termsError', message: 'Você deve aceitar os termos de uso' });

        if (errors.length > 0) {
            errors.forEach(error => this.showError(error.field, error.message));
            return;
        }

        // Mostrar loading
        this.setLoading('registerSubmitBtn', true);

        try {
            // Simulação de API call
            await this.mockApiCall(1500);

            // Verificar se email já existe
            const users = JSON.parse(localStorage.getItem('xhalunga_users') || '[]');
            if (users.some(u => u.email === email)) {
                throw new Error('Este email já está registrado');
            }

            // Criar novo usuário
            const newUser = {
                id: Date.now(),
                name: `${firstName} ${lastName}`,
                email: email,
                phone: phone,
                password: this.hashPassword(password),
                type: 'customer',
                avatar: `https://ui-avatars.com/api/?name=${encodeURIComponent(firstName + ' ' + lastName)}&background=4CAF50&color=fff`,
                joined: new Date().toISOString(),
                settings: {
                    emailNotifications: true,
                    marketingEmails: marketingOptIn,
                    currency: 'MZN',
                    language: 'pt'
                },
                addresses: [],
                paymentMethods: [],
                orders: [],
                wishlist: []
            };

            // Salvar usuário
            users.push(newUser);
            localStorage.setItem('xhalunga_users', JSON.stringify(users));

            // Login automático
            const userData = {
                id: newUser.id,
                name: newUser.name,
                email: newUser.email,
                type: newUser.type,
                phone: newUser.phone,
                avatar: newUser.avatar,
                joined: newUser.joined,
                settings: newUser.settings
            };

            const token = this.generateToken(userData);

            localStorage.setItem('xhalunga_user', JSON.stringify(userData));
            localStorage.setItem('xhalunga_token', token);

            this.currentUser = userData;
            this.token = token;
            this.isAuthenticated = true;

            // Atualizar UI
            this.updateUI();
            this.closeAuthModal();

            // Mostrar mensagem de sucesso
            this.showToast(`Conta criada com sucesso! Bem-vindo(a), ${firstName}!`, 'success');

            // Redirecionar para dashboard
            setTimeout(() => {
                window.location.href = 'dashboard.html';
            }, 1500);

        } catch (error) {
            this.showError('registerForm', error.message || 'Erro ao criar conta');
            console.error('Registration error:', error);
        } finally {
            this.setLoading('registerSubmitBtn', false);
        }
    }

    async handleSellerRegister() {
        const storeName = document.getElementById('sellerStoreName').value.trim();
        const firstName = document.getElementById('sellerFirstName').value.trim();
        const lastName = document.getElementById('sellerLastName').value.trim();
        const email = document.getElementById('sellerEmail').value.trim();
        const phone = document.getElementById('sellerPhone').value.trim();
        const country = document.getElementById('sellerCountry').value;
        const category = document.getElementById('sellerCategory').value;
        const taxId = document.getElementById('sellerTaxId').value.trim();
        const password = document.getElementById('sellerPassword').value;
        const confirmPassword = document.getElementById('sellerConfirmPassword').value;
        const acceptTerms = document.getElementById('sellerAcceptTerms').checked;

        // Validação
        const errors = [];

        if (!storeName) errors.push({ field: 'sellerStoreNameError', message: 'Por favor, insira o nome da loja' });
        if (!firstName) errors.push({ field: 'sellerFirstNameError', message: 'Por favor, insira seu nome' });
        if (!lastName) errors.push({ field: 'sellerLastNameError', message: 'Por favor, insira seu sobrenome' });
        if (!this.validateEmail(email)) errors.push({ field: 'sellerEmailError', message: 'Por favor, insira um email válido' });
        if (!this.validatePhone(phone)) errors.push({ field: 'sellerPhoneError', message: 'Por favor, insira um número de telefone válido' });
        if (!country) errors.push({ field: 'sellerCountryError', message: 'Por favor, selecione um país' });
        if (!category) errors.push({ field: 'sellerCategoryError', message: 'Por favor, selecione uma categoria' });
        if (!taxId) errors.push({ field: 'sellerTaxIdError', message: 'Por favor, insira seu NIF/BI' });
        if (!this.validatePassword(password)) errors.push({ field: 'sellerPasswordError', message: 'A senha deve ter pelo menos 8 caracteres' });
        if (password !== confirmPassword) errors.push({ field: 'sellerConfirmPasswordError', message: 'As senhas não coincidem' });
        if (!acceptTerms) errors.push({ field: 'sellerTermsError', message: 'Você deve aceitar o contrato do vendedor' });

        if (errors.length > 0) {
            errors.forEach(error => this.showError(error.field, error.message));
            return;
        }

        // Mostrar loading
        this.setLoading('sellerSubmitBtn', true);

        try {
            // Simulação de API call
            await this.mockApiCall(2000);

            // Verificar se email já existe
            const users = JSON.parse(localStorage.getItem('xhalunga_users') || '[]');
            const sellers = JSON.parse(localStorage.getItem('xhalunga_sellers') || '[]');

            if (users.some(u => u.email === email)) {
                throw new Error('Este email já está registrado');
            }

            if (sellers.some(s => s.taxId === taxId)) {
                throw new Error('Este NIF/BI já está registrado');
            }

            // Criar novo vendedor
            const newSeller = {
                id: Date.now(),
                storeName: storeName,
                name: `${firstName} ${lastName}`,
                email: email,
                phone: phone,
                password: this.hashPassword(password),
                type: 'seller',
                country: country,
                category: category,
                taxId: taxId,
                avatar: `https://ui-avatars.com/api/?name=${encodeURIComponent(storeName)}&background=FF9800&color=fff`,
                storeLogo: null,
                joined: new Date().toISOString(),
                status: 'pending', // pending, approved, rejected, suspended
                verification: {
                    documents: [],
                    verified: false,
                    verificationDate: null
                },
                settings: {
                    commissionRate: 10, // 10% commission
                    payoutMethod: null,
                    payoutSchedule: 'weekly',
                    notifications: true
                },
                stats: {
                    totalSales: 0,
                    totalRevenue: 0,
                    totalProducts: 0,
                    totalOrders: 0,
                    rating: 0,
                    reviews: 0
                },
                storeSettings: {
                    description: '',
                    policies: {},
                    shipping: {},
                    returnPolicy: {}
                }
            };

            // Criar usuário correspondente
            const newUser = {
                id: newSeller.id,
                name: newSeller.name,
                email: newSeller.email,
                phone: newSeller.phone,
                password: newSeller.password,
                type: 'seller',
                avatar: newSeller.avatar,
                joined: newSeller.joined,
                settings: {
                    emailNotifications: true,
                    marketingEmails: false,
                    currency: 'MZN',
                    language: 'pt'
                }
            };

            // Salvar dados
            users.push(newUser);
            sellers.push(newSeller);

            localStorage.setItem('xhalunga_users', JSON.stringify(users));
            localStorage.setItem('xhalunga_sellers', JSON.stringify(sellers));

            // Login automático
            const userData = {
                id: newUser.id,
                name: newUser.name,
                email: newUser.email,
                type: newUser.type,
                phone: newUser.phone,
                avatar: newUser.avatar,
                joined: newUser.joined,
                settings: newUser.settings,
                storeId: newSeller.id
            };

            const token = this.generateToken(userData);

            localStorage.setItem('xhalunga_user', JSON.stringify(userData));
            localStorage.setItem('xhalunga_token', token);

            this.currentUser = userData;
            this.token = token;
            this.isAuthenticated = true;

            // Atualizar UI
            this.updateUI();
            this.closeAuthModal();

            // Mostrar mensagem de sucesso
            this.showToast(`Registro de vendedor enviado! Em breve entraremos em contato.`, 'success');

            // Redirecionar para dashboard do vendedor
            setTimeout(() => {
                window.location.href = 'vendor/dashboard.html';
            }, 1500);

        } catch (error) {
            this.showError('sellerForm', error.message || 'Erro ao registrar como vendedor');
            console.error('Seller registration error:', error);
        } finally {
            this.setLoading('sellerSubmitBtn', false);
        }
    }

    async handleForgotPassword() {
        const email = document.getElementById('forgotEmail').value.trim();

        if (!this.validateEmail(email)) {
            this.showError('forgotEmailError', 'Por favor, insira um email válido');
            return;
        }

        // Mostrar loading
        this.setLoading('forgotSubmitBtn', true);

        try {
            // Simulação de API call
            await this.mockApiCall(1500);

            // Verificar se email existe
            const users = JSON.parse(localStorage.getItem('xhalunga_users') || '[]');
            const userExists = users.some(u => u.email === email);

            if (userExists) {
                // Em produção, enviar email de recuperação
                this.showToast('Email de recuperação enviado! Verifique sua caixa de entrada.', 'success');
                this.closeAuthModal();
            } else {
                throw new Error('Email não encontrado');
            }

        } catch (error) {
            this.showError('forgotEmailError', error.message);
        } finally {
            this.setLoading('forgotSubmitBtn', false);
        }
    }

    async socialLogin(provider) {
        try {
            this.showToast(`Conectando com ${provider === 'google' ? 'Google' : 'Facebook'}...`, 'info');

            // Simulação de autenticação social
            await this.mockApiCall(2000);

            // Dados mockados do usuário
            const userData = {
                id: Date.now(),
                name: provider === 'google' ? 'Usuário Google' : 'Usuário Facebook',
                email: `${provider}@example.com`,
                type: 'customer',
                avatar: `https://ui-avatars.com/api/?name=${encodeURIComponent(provider)}&background=2196F3&color=fff`,
                joined: new Date().toISOString(),
                settings: {
                    emailNotifications: true,
                    marketingEmails: false,
                    currency: 'MZN',
                    language: 'pt'
                }
            };

            const token = this.generateToken(userData);

            // Salvar dados
            localStorage.setItem('xhalunga_user', JSON.stringify(userData));
            localStorage.setItem('xhalunga_token', token);

            this.currentUser = userData;
            this.token = token;
            this.isAuthenticated = true;

            // Atualizar UI
            this.updateUI();
            this.closeAuthModal();

            // Mostrar mensagem de sucesso
            this.showToast(`Login com ${provider === 'google' ? 'Google' : 'Facebook'} realizado com sucesso!`, 'success');

        } catch (error) {
            this.showError('loginForm', `Erro ao conectar com ${provider}`);
            console.error('Social login error:', error);
        }
    }

    logout() {
        // Confirmar logout
        if (!confirm('Tem certeza que deseja sair?')) return;

        // Limpar dados
        localStorage.removeItem('xhalunga_user');
        localStorage.removeItem('xhalunga_token');
        sessionStorage.removeItem('xhalunga_user');
        sessionStorage.removeItem('xhalunga_token');

        // Resetar estado
        this.currentUser = null;
        this.token = null;
        this.isAuthenticated = false;

        // Atualizar UI
        this.updateUI();

        // Mostrar mensagem
        this.showToast('Sessão terminada com sucesso', 'info');

        // Redirecionar para home se não estiver lá
        if (!window.location.href.includes('index.html')) {
            setTimeout(() => {
                window.location.href = 'index.html';
            }, 1000);
        }
    }

    updateUI() {
        const userMenu = document.getElementById('userMenu');
        const loginBtn = document.getElementById('loginBtn');
        const registerBtn = document.getElementById('registerBtn');
        const userAvatar = document.getElementById('userAvatar');
        const userDisplayName = document.getElementById('userDisplayName');
        const userEmail = document.getElementById('userEmail');

        if (this.isAuthenticated && this.currentUser) {
            // Usuário logado
            if (userMenu) userMenu.style.display = 'block';
            if (loginBtn) loginBtn.style.display = 'none';
            if (registerBtn) registerBtn.style.display = 'none';

            if (userAvatar) {
                userAvatar.innerHTML = `<img src="${this.currentUser.avatar}" alt="${this.currentUser.name}">`;
            }

            if (userDisplayName) {
                userDisplayName.textContent = this.currentUser.name;
            }

            if (userEmail) {
                userEmail.textContent = this.currentUser.email;
            }

            // Atualizar links específicos do tipo de usuário
            const vendorDashboardLink = document.querySelector('a[href="vendor/dashboard.html"]');
            if (vendorDashboardLink) {
                vendorDashboardLink.style.display = this.currentUser.type === 'seller' ? 'flex' : 'none';
            }

        } else {
            // Usuário não logado
            if (userMenu) userMenu.style.display = 'none';
            if (loginBtn) loginBtn.style.display = 'block';
            if (registerBtn) registerBtn.style.display = 'block';
        }
    }

    showAuthModal(tab = 'login') {
        const modal = document.getElementById('authModal');
        if (modal) {
            modal.classList.add('active');
            document.body.style.overflow = 'hidden';
            this.switchAuthTab(tab);
        }
    }

    closeAuthModal() {
        const modal = document.getElementById('authModal');
        const forgotModal = document.getElementById('forgotPasswordModal');
        
        if (modal) {
            modal.classList.remove('active');
        }
        
        if (forgotModal) {
            forgotModal.classList.remove('active');
        }
        
        document.body.style.overflow = '';
        
        // Limpar formulários
        this.clearForms();
    }

    showForgotPasswordModal() {
        this.closeAuthModal();
        const modal = document.getElementById('forgotPasswordModal');
        if (modal) {
            modal.classList.add('active');
            document.body.style.overflow = 'hidden';
        }
    }

    switchAuthTab(tab) {
        // Atualizar botões da tab
        document.querySelectorAll('.tab-btn').forEach(btn => {
            btn.classList.toggle('active', btn.dataset.tab === tab);
        });

        // Atualizar conteúdo da tab
        document.querySelectorAll('.tab-content').forEach(content => {
            content.classList.toggle('active', content.id === `${tab}Tab`);
        });
    }

    clearForms() {
        // Limpar todos os formulários
        document.querySelectorAll('.auth-form input, .auth-form select').forEach(input => {
            input.value = '';
        });

        // Limpar erros
        document.querySelectorAll('.error-message').forEach(error => {
            error.textContent = '';
            error.classList.remove('show');
        });

        // Resetar validação
        document.querySelectorAll('.form-control').forEach(input => {
            input.classList.remove('error', 'success');
        });

        // Resetar força da senha
        const strengthBar = document.querySelector('.strength-bar');
        const strengthText = document.querySelector('.strength-text');
        if (strengthBar && strengthText) {
            strengthBar.style.width = '0%';
            strengthText.textContent = 'Força da senha';
        }
    }

    validateEmail(email) {
        const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return re.test(email);
    }

    validatePhone(phone) {
        // Validação simples para telefones moçambicanos
        const re = /^(\+258|258)?\s?8[2-7][0-9]{7}$/;
        return re.test(phone.replace(/\s/g, ''));
    }

    validatePassword(password) {
        // Pelo menos 8 caracteres
        return password.length >= 8;
    }

    checkPasswordStrength(password) {
        const strengthBar = document.querySelector('.strength-bar');
        const strengthText = document.querySelector('.strength-text');
        
        if (!strengthBar || !strengthText) return;

        let strength = 0;
        let text = 'Fraca';
        let color = '#f44336';

        // Verificar comprimento
        if (password.length >= 8) strength += 25;
        if (password.length >= 12) strength += 25;

        // Verificar complexidade
        if (/[a-z]/.test(password)) strength += 10;
        if (/[A-Z]/.test(password)) strength += 10;
        if (/[0-9]/.test(password)) strength += 10;
        if (/[^A-Za-z0-9]/.test(password)) strength += 20;

        // Determinar texto e cor
        if (strength >= 60) {
            text = 'Forte';
            color = '#4CAF50';
        } else if (strength >= 30) {
            text = 'Média';
            color = '#FF9800';
        }

        // Atualizar UI
        strengthBar.style.width = `${Math.min(strength, 100)}%`;
        strengthBar.style.background = color;
        strengthText.textContent = text;
        strengthText.style.color = color;
    }

    togglePasswordVisibility(targetId) {
        const input = document.getElementById(targetId);
        const button = document.querySelector(`[data-target="${targetId}"]`);
        
        if (input && button) {
            const type = input.getAttribute('type') === 'password' ? 'text' : 'password';
            input.setAttribute('type', type);
            
            const icon = button.querySelector('i');
            if (icon) {
                icon.className = type === 'password' ? 'fas fa-eye' : 'fas fa-eye-slash';
            }
        }
    }

    showError(fieldId, message) {
        const errorElement = document.getElementById(fieldId);
        if (errorElement) {
            errorElement.textContent = message;
            errorElement.classList.add('show');
            
            // Destacar campo com erro
            const input = document.getElementById(fieldId.replace('Error', ''));
            if (input) {
                input.classList.add('error');
                input.focus();
            }
        } else {
            // Para erros gerais do formulário
            const form = document.getElementById(fieldId);
            if (form) {
                this.showToast(message, 'error');
            }
        }
    }

    clearError(fieldId) {
        const errorElement = document.getElementById(fieldId);
        if (errorElement) {
            errorElement.textContent = '';
            errorElement.classList.remove('show');
            
            const input = document.getElementById(fieldId.replace('Error', ''));
            if (input) {
                input.classList.remove('error');
            }
        }
    }

    setLoading(buttonId, isLoading) {
        const button = document.getElementById(buttonId);
        if (!button) return;

        const btnText = button.querySelector('.btn-text');
        const btnLoader = button.querySelector('.btn-loader');

        if (isLoading) {
            button.disabled = true;
            if (btnText) btnText.style.display = 'none';
            if (btnLoader) btnLoader.style.display = 'inline-block';
        } else {
            button.disabled = false;
            if (btnText) btnText.style.display = 'inline-block';
            if (btnLoader) btnLoader.style.display = 'none';
        }
    }

    generateToken(userData) {
        // Em produção, usar JWT ou método seguro
        return btoa(JSON.stringify({
            ...userData,
            iat: Date.now(),
            exp: Date.now() + (7 * 24 * 60 * 60 * 1000) // 7 dias
        }));
    }

    hashPassword(password) {
        // Em produção, usar bcrypt ou método seguro
        return btoa(password);
    }

    verifyToken(token) {
        try {
            const decoded = JSON.parse(atob(token));
            if (decoded.exp < Date.now()) {
                return null;
            }
            return decoded;
        } catch (error) {
            return null;
        }
    }

    async mockApiCall(delay = 1000) {
        return new Promise(resolve => setTimeout(resolve, delay));
    }

    getRedirectUrl() {
        const urlParams = new URLSearchParams(window.location.search);
        return urlParams.get('redirect');
    }

    requireAuth(redirectTo = 'index.html') {
        if (!this.isAuthenticated) {
            // Salvar URL atual para redirecionamento após login
            const currentUrl = window.location.pathname + window.location.search;
            localStorage.setItem('redirect_after_login', currentUrl);
            
            // Redirecionar para login
            window.location.href = `${redirectTo}?redirect=${encodeURIComponent(currentUrl)}`;
            return false;
        }
        return true;
    }

    requireSeller(redirectTo = 'index.html') {
        if (!this.requireAuth(redirectTo)) return false;
        
        if (this.currentUser.type !== 'seller') {
            this.showToast('Acesso restrito a vendedores', 'error');
            window.location.href = redirectTo;
            return false;
        }
        return true;
    }

    showToast(message, type = 'info') {
        const toast = document.createElement('div');
        toast.className = `toast toast-${type}`;
        toast.innerHTML = `
            <div class="toast-content">
                <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'exclamation-circle' : 'info-circle'}"></i>
                <span>${message}</span>
            </div>
            <button class="toast-close">&times;</button>
        `;

        const container = document.getElementById('toastContainer') || this.createToastContainer();
        container.appendChild(toast);

        setTimeout(() => {
            toast.classList.add('fade-out');
            setTimeout(() => toast.remove(), 300);
        }, 5000);

        const closeBtn = toast.querySelector('.toast-close');
        closeBtn.addEventListener('click', () => toast.remove());
    }

    createToastContainer() {
        const container = document.createElement('div');
        container.id = 'toastContainer';
        container.className = 'toast-container';
        document.body.appendChild(container);
        return container;
    }

    // API Methods (para integração com backend real)
    async apiLogin(email, password) {
        try {
            const response = await fetch('/api/auth/login', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({ email, password })
            });

            if (!response.ok) {
                throw new Error('Login failed');
            }

            const data = await response.json();
            return data;
        } catch (error) {
            throw error;
        }
    }

    async apiRegister(userData) {
        try {
            const response = await fetch('/api/auth/register', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify(userData)
            });

            if (!response.ok) {
                throw new Error('Registration failed');
            }

            const data = await response.json();
            return data;
        } catch (error) {
            throw error;
        }
    }

    async apiForgotPassword(email) {
        try {
            const response = await fetch('/api/auth/forgot-password', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({ email })
            });

            if (!response.ok) {
                throw new Error('Password reset failed');
            }

            const data = await response.json();
            return data;
        } catch (error) {
            throw error;
        }
    }

    // User management
    async updateProfile(profileData) {
        if (!this.requireAuth()) return;

        try {
            const response = await fetch('/api/user/profile', {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                    'Authorization': `Bearer ${this.token}`
                },
                body: JSON.stringify(profileData)
            });

            if (!response.ok) {
                throw new Error('Update failed');
            }

            const data = await response.json();
            
            // Atualizar usuário local
            this.currentUser = { ...this.currentUser, ...data.user };
            localStorage.setItem('xhalunga_user', JSON.stringify(this.currentUser));
            
            return data;
        } catch (error) {
            throw error;
        }
    }

    async changePassword(currentPassword, newPassword) {
        if (!this.requireAuth()) return;

        try {
            const response = await fetch('/api/user/change-password', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Authorization': `Bearer ${this.token}`
                },
                body: JSON.stringify({ currentPassword, newPassword })
            });

            if (!response.ok) {
                throw new Error('Password change failed');
            }

            return await response.json();
        } catch (error) {
            throw error;
        }
    }

    // Session management
    refreshToken() {
        if (!this.token || !this.currentUser) return;

        const newToken = this.generateToken(this.currentUser);
        this.token = newToken;
        localStorage.setItem('xhalunga_token', newToken);
    }

    checkSession() {
        if (!this.token) return false;

        const decoded = this.verifyToken(this.token);
        if (!decoded) {
            this.logout();
            return false;
        }

        // Refresh token se estiver próximo de expirar
        if (decoded.exp - Date.now() < 3600000) { // 1 hora
            this.refreshToken();
        }

        return true;
    }
}

// Initialize when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    window.AuthSystem = new AuthSystem();
    
    // Verificar sessão a cada 5 minutos
    setInterval(() => {
        window.AuthSystem.checkSession();
    }, 5 * 60 * 1000);
});

// Export for use in other modules
if (typeof module !== 'undefined' && module.exports) {
    module.exports = AuthSystem;
}