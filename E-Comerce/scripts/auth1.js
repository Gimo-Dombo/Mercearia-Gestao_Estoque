// scripts/auth.js
class AuthManager {
    constructor() {
        this.initializeEventListeners();
        this.checkAuthStatus();
    }
    
    initializeEventListeners() {
        // Botões de login/registro
        $('#loginBtn').click((e) => {
            e.preventDefault();
            if (Utils.isAuthenticated()) {
                this.toggleUserMenu();
            } else {
                this.openAuthModal('login');
            }
        });
        
        $('#registerBtn').click((e) => {
            e.preventDefault();
            this.openAuthModal('register');
        });
        
        $('#becomeSellerBtn').click((e) => {
            e.preventDefault();
            if (Utils.isAuthenticated()) {
                window.location.href = 'vendor/register.php';
            } else {
                this.openAuthModal('seller');
            }
        });
        
        // Fechar modal
        $('.close-modal').click(() => {
            this.closeAllModals();
        });
        
        $(window).click((e) => {
            if ($(e.target).hasClass('modal')) {
                this.closeAllModals();
            }
        });
        
        // Tabs do modal
        $('.tab-btn').click((e) => {
            const tab = $(e.target).data('tab');
            this.switchTab(tab);
        });
        
        // Formulários
        $('#loginForm').submit((e) => this.handleLogin(e));
        $('#registerForm').submit((e) => this.handleRegister(e));
        $('#sellerForm').submit((e) => this.handleSellerRegister(e));
        $('#forgotPasswordForm').submit((e) => this.handleForgotPassword(e));
        
        // Links adicionais
        $('#forgotPasswordLink').click((e) => {
            e.preventDefault();
            this.openForgotPasswordModal();
        });
        
        $('#backToLogin').click((e) => {
            e.preventDefault();
            this.closeAllModals();
            this.openAuthModal('login');
        });
        
        $('#logoutBtn').click((e) => {
            e.preventDefault();
            this.handleLogout();
        });
        
        // Validação em tempo real
        this.initializeRealTimeValidation();
    }
    
    openAuthModal(tab = 'login') {
        $('#authModal').fadeIn();
        this.switchTab(tab);
    }
    
    openForgotPasswordModal() {
        this.closeAllModals();
        $('#forgotPasswordModal').fadeIn();
    }
    
    closeAllModals() {
        $('.modal').fadeOut();
    }
    
    switchTab(tab) {
        // Remover active de todos
        $('.tab-btn').removeClass('active');
        $('.tab-content').removeClass('active');
        
        // Adicionar active aos selecionados
        $(`.tab-btn[data-tab="${tab}"]`).addClass('active');
        $(`#${tab}Tab`).addClass('active');
    }
    
    toggleUserMenu() {
        const dropdown = $('.dropdown-menu');
        dropdown.fadeToggle();
    }
    
    checkAuthStatus() {
        if (Utils.isAuthenticated()) {
            this.showUserMenu();
        }
    }
    
    showUserMenu() {
        const userData = Utils.getUserData();
        if (userData) {
            $('#loginBtn, #registerBtn').hide();
            $('#userMenu').show();
            
            // Atualizar informações do usuário
            $('#userDisplayName').text(userData.name || 'Usuário');
            $('#userEmail').text(userData.email || '');
            
            if (userData.avatar) {
                $('#userAvatar img').attr('src', userData.avatar);
            } else {
                $('#userAvatar img').attr('src', 
                    `https://ui-avatars.com/api/?name=${encodeURIComponent(userData.name)}&background=ff6b6b&color=fff`
                );
            }
        }
    }
    
    hideUserMenu() {
        $('#userMenu').hide();
        $('#loginBtn, #registerBtn').show();
    }
    
    async handleLogin(e) {
        e.preventDefault();
        const button = $('#loginSubmitBtn')[0];
        Utils.showLoading(button);
        Utils.clearErrors('loginForm');
        
        const email = $('#loginEmail').val();
        const password = $('#loginPassword').val();
        const rememberMe = $('#rememberMe').is(':checked');
        
        // Validação
        let hasError = false;
        
        if (!Utils.validateEmail(email)) {
            Utils.showError('loginEmail', 'Email inválido');
            hasError = true;
        }
        
        if (password.length < 6) {
            Utils.showError('loginPassword', 'Senha deve ter pelo menos 6 caracteres');
            hasError = true;
        }
        
        if (hasError) {
            Utils.hideLoading(button);
            return;
        }
        
        try {
            const response = await $.ajax({
                url: 'api/users/login.php',
                method: 'POST',
                data: {
                    email: email,
                    password: password,
                    remember_me: rememberMe
                }
            });
            
            if (response.success) {
                // Salvar token e dados do usuário
                Utils.setAuthToken(response.token);
                Utils.setUserData(response.user);
                
                // Fechar modal e mostrar mensagem
                this.closeAllModals();
                Utils.showToast('Login realizado com sucesso!', 'success');
                
                // Atualizar interface
                this.showUserMenu();
                
                // Verificar se precisa redirecionar
                if (response.user.user_type === 'seller') {
                    setTimeout(() => {
                        window.location.href = 'vendor/dashboard.php';
                    }, 1000);
                }
            } else {
                Utils.showToast(response.message || 'Erro ao fazer login', 'error');
            }
        } catch (error) {
            Utils.showToast(error.message || 'Erro ao conectar com o servidor', 'error');
            if (error.errors) {
                Object.keys(error.errors).forEach(field => {
                    Utils.showError(`login${field.charAt(0).toUpperCase() + field.slice(1)}`, error.errors[field]);
                });
            }
        } finally {
            Utils.hideLoading(button);
        }
    }
    
    async handleRegister(e) {
        e.preventDefault();
        const button = $('#registerSubmitBtn')[0];
        Utils.showLoading(button);
        Utils.clearErrors('registerForm');
        
        const formData = {
            first_name: $('#regFirstName').val(),
            last_name: $('#regLastName').val(),
            email: $('#regEmail').val(),
            phone: $('#regPhone').val(),
            password: $('#regPassword').val(),
            confirm_password: $('#regConfirmPassword').val(),
            accept_terms: $('#acceptTerms').is(':checked'),
            marketing_opt_in: $('#marketingOptIn').is(':checked')
        };
        
        // Validação
        let hasError = false;
        
        if (!formData.first_name.trim()) {
            Utils.showError('regFirstName', 'Primeiro nome é obrigatório');
            hasError = true;
        }
        
        if (!formData.last_name.trim()) {
            Utils.showError('regLastName', 'Sobrenome é obrigatório');
            hasError = true;
        }
        
        if (!Utils.validateEmail(formData.email)) {
            Utils.showError('regEmail', 'Email inválido');
            hasError = true;
        }
        
        if (!Utils.validatePhone(formData.phone)) {
            Utils.showError('regPhone', 'Telefone inválido');
            hasError = true;
        }
        
        const passwordStrength = Utils.checkPasswordStrength(formData.password);
        if (formData.password.length < 8) {
            Utils.showError('regPassword', 'Senha deve ter pelo menos 8 caracteres');
            hasError = true;
        } else if (passwordStrength < 3) {
            Utils.showError('regPassword', 'Senha muito fraca. Use letras maiúsculas, minúsculas e números');
            hasError = true;
        }
        
        if (formData.password !== formData.confirm_password) {
            Utils.showError('regConfirmPassword', 'As senhas não coincidem');
            hasError = true;
        }
        
        if (!formData.accept_terms) {
            Utils.showError('terms', 'Você deve aceitar os termos e condições');
            hasError = true;
        }
        
        if (hasError) {
            Utils.hideLoading(button);
            return;
        }
        
        try {
            const response = await $.ajax({
                url: 'api/users/register.php',
                method: 'POST',
                data: formData
            });
            
            if (response.success) {
                // Mostrar mensagem de sucesso
                Utils.showToast('Conta criada com sucesso! Verifique seu email.', 'success');
                
                // Fechar modal
                this.closeAllModals();
                
                // Mostrar modal de verificação
                $('#verificationEmail').text(formData.email);
                $('#emailVerificationModal').fadeIn();
                
            } else {
                Utils.showToast(response.message || 'Erro ao criar conta', 'error');
            }
        } catch (error) {
            Utils.showToast(error.message || 'Erro ao conectar com o servidor', 'error');
            if (error.errors) {
                Object.keys(error.errors).forEach(field => {
                    const fieldId = `reg${field.charAt(0).toUpperCase() + field.slice(1)}`;
                    Utils.showError(fieldId, error.errors[field]);
                });
            }
        } finally {
            Utils.hideLoading(button);
        }
    }
    
    async handleSellerRegister(e) {
        e.preventDefault();
        const button = $('#sellerSubmitBtn')[0];
        Utils.showLoading(button);
        Utils.clearErrors('sellerForm');
        
        const formData = {
            store_name: $('#sellerStoreName').val(),
            first_name: $('#sellerFirstName').val(),
            last_name: $('#sellerLastName').val(),
            email: $('#sellerEmail').val(),
            phone: $('#sellerPhone').val(),
            country: $('#sellerCountry').val(),
            category: $('#sellerCategory').val(),
            tax_id: $('#sellerTaxId').val(),
            password: $('#sellerPassword').val(),
            confirm_password: $('#sellerConfirmPassword').val(),
            accept_terms: $('#sellerAcceptTerms').is(':checked')
        };
        
        // Validação
        let hasError = false;
        
        if (!formData.store_name.trim()) {
            Utils.showError('sellerStoreName', 'Nome da loja é obrigatório');
            hasError = true;
        }
        
        if (!formData.first_name.trim()) {
            Utils.showError('sellerFirstName', 'Seu nome é obrigatório');
            hasError = true;
        }
        
        if (!Utils.validateEmail(formData.email)) {
            Utils.showError('sellerEmail', 'Email inválido');
            hasError = true;
        }
        
        if (!Utils.validatePhone(formData.phone)) {
            Utils.showError('sellerPhone', 'Telefone inválido');
            hasError = true;
        }
        
        if (!formData.country) {
            Utils.showError('sellerCountry', 'Selecione o país');
            hasError = true;
        }
        
        if (!formData.category) {
            Utils.showError('sellerCategory', 'Selecione a categoria');
            hasError = true;
        }
        
        if (!formData.tax_id.trim()) {
            Utils.showError('sellerTaxId', 'NIF/BI é obrigatório');
            hasError = true;
        }
        
        if (formData.password.length < 8) {
            Utils.showError('sellerPassword', 'Senha deve ter pelo menos 8 caracteres');
            hasError = true;
        }
        
        if (formData.password !== formData.confirm_password) {
            Utils.showError('sellerConfirmPassword', 'As senhas não coincidem');
            hasError = true;
        }
        
        if (!formData.accept_terms) {
            Utils.showError('sellerTerms', 'Você deve aceitar o contrato do vendedor');
            hasError = true;
        }
        
        if (hasError) {
            Utils.hideLoading(button);
            return;
        }
        
        try {
            const response = await $.ajax({
                url: 'api/users/register-seller.php',
                method: 'POST',
                data: formData
            });
            
            if (response.success) {
                Utils.showToast('Cadastro de vendedor realizado! Aguarde aprovação.', 'success');
                this.closeAllModals();
                
                // Redirecionar para área do vendedor após aprovação
                if (response.redirect) {
                    setTimeout(() => {
                        window.location.href = response.redirect;
                    }, 2000);
                }
            } else {
                Utils.showToast(response.message || 'Erro ao cadastrar vendedor', 'error');
            }
        } catch (error) {
            Utils.showToast(error.message || 'Erro ao conectar com o servidor', 'error');
            if (error.errors) {
                Object.keys(error.errors).forEach(field => {
                    const fieldId = `seller${field.charAt(0).toUpperCase() + field.slice(1)}`;
                    Utils.showError(fieldId, error.errors[field]);
                });
            }
        } finally {
            Utils.hideLoading(button);
        }
    }
    
    async handleForgotPassword(e) {
        e.preventDefault();
        const button = $('#forgotSubmitBtn')[0];
        Utils.showLoading(button);
        Utils.clearErrors('forgotPasswordForm');
        
        const email = $('#forgotEmail').val();
        
        if (!Utils.validateEmail(email)) {
            Utils.showError('forgotEmail', 'Email inválido');
            Utils.hideLoading(button);
            return;
        }
        
        try {
            const response = await $.ajax({
                url: 'api/users/forgot-password.php',
                method: 'POST',
                data: { email: email }
            });
            
            if (response.success) {
                Utils.showToast('Email de recuperação enviado!', 'success');
                this.closeAllModals();
            } else {
                Utils.showToast(response.message || 'Erro ao enviar email', 'error');
            }
        } catch (error) {
            Utils.showToast(error.message || 'Erro ao conectar com o servidor', 'error');
        } finally {
            Utils.hideLoading(button);
        }
    }
    
    handleLogout() {
        $.ajax({
            url: 'api/users/logout.php',
            method: 'POST',
            success: () => {
                Utils.removeAuthToken();
                Utils.showToast('Logout realizado com sucesso', 'success');
                this.hideUserMenu();
                setTimeout(() => {
                    window.location.reload();
                }, 1000);
            }
        });
    }
    
    initializeRealTimeValidation() {
        // Validação de senha em tempo real
        $('#regPassword, #sellerPassword').on('input', function() {
            const password = $(this).val();
            const strength = Utils.checkPasswordStrength(password);
            const strengthBar = $(this).siblings('.password-strength').find('.strength-bar');
            const strengthText = $(this).siblings('.password-strength').find('.strength-text');
            
            let width = '0%';
            let color = '#ff4757';
            let text = 'Muito fraca';
            
            if (strength === 1) {
                width = '20%';
                text = 'Fraca';
            } else if (strength === 2) {
                width = '40%';
                text = 'Razoável';
            } else if (strength === 3) {
                width = '60%';
                color = '#ffa502';
                text = 'Boa';
            } else if (strength === 4) {
                width = '80%';
                color = '#2ed573';
                text = 'Forte';
            } else if (strength === 5) {
                width = '100%';
                color = '#2ed573';
                text = 'Muito forte';
            }
            
            strengthBar.css({
                'width': width,
                'background-color': color
            });
            strengthText.text(text);
        });
        
        // Validação de email em tempo real
        $('#regEmail, #sellerEmail, #loginEmail').on('blur', function() {
            const email = $(this).val();
            const fieldId = $(this).attr('id');
            
            if (email && !Utils.validateEmail(email)) {
                Utils.showError(fieldId, 'Email inválido');
            }
        });
        
        // Validação de telefone
        $('#regPhone, #sellerPhone').on('blur', function() {
            const phone = $(this).val();
            const fieldId = $(this).attr('id');
            
            if (phone && !Utils.validatePhone(phone)) {
                Utils.showError(fieldId, 'Telefone inválido');
            }
        });
    }
}

// Inicializar quando o documento estiver pronto
$(document).ready(function() {
    window.authManager = new AuthManager();
});