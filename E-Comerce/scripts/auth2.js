// scripts/auth.js - Sistema de autenticação completo

class AuthSystem {
    constructor() {
        this.currentUser = null;
        this.init();
    }
    
    init() {
        this.checkAuth();
        this.setupEventListeners();
        this.setupFormValidations();
    }
    
    checkAuth() {
        const token = Utils.getAuthToken();
        if (token) {
            this.validateToken(token);
        }
    }
    
    async validateToken(token) {
        try {
            const response = await Utils.apiRequest('users/validate.php');
            if (response.success) {
                this.currentUser = response.user;
                this.updateUI();
            } else {
                Utils.removeAuthToken();
            }
        } catch (error) {
            console.error('Erro na validação do token:', error);
        }
    }
    
    updateUI() {
        if (this.currentUser) {
            this.showUserMenu();
            this.updateCartCount();
            this.updateWishlistCount();
        } else {
            this.showAuthButtons();
        }
    }
    
    showUserMenu() {
        $('#loginBtn, #registerBtn').hide();
        $('#userMenu').show();
        
        const user = this.currentUser;
        $('#userDisplayName').text(user.name || 'Usuário');
        $('#userEmail').text(user.email || '');
        
        const avatarUrl = user.avatar || 
            `https://ui-avatars.com/api/?name=${encodeURIComponent(user.name)}&background=ff6b6b&color=fff`;
        $('#userAvatar img').attr('src', avatarUrl);
    }
    
    showAuthButtons() {
        $('#userMenu').hide();
        $('#loginBtn, #registerBtn').show();
    }
    
    setupEventListeners() {
        // Botões de autenticação
        $('#loginBtn').click((e) => {
            e.preventDefault();
            this.openAuthModal('login');
        });
        
        $('#registerBtn').click((e) => {
            e.preventDefault();
            this.openAuthModal('register');
        });
        
        $('#becomeSellerBtn').click((e) => {
            e.preventDefault();
            if (this.currentUser) {
                window.location.href = 'vendor/register.php';
            } else {
                this.openAuthModal('seller');
            }
        });
        
        // Logout
        $('#logoutBtn').click((e) => {
            e.preventDefault();
            this.handleLogout();
        });
        
        // Modais
        $('.close-modal').click(() => this.closeModals());
        $(window).click((e) => {
            if ($(e.target).hasClass('modal')) {
                this.closeModals();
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
        
        // Links
        $('#forgotPasswordLink').click((e) => {
            e.preventDefault();
            this.openForgotPasswordModal();
        });
        
        $('#backToLogin').click((e) => {
            e.preventDefault();
            this.closeModals();
            this.openAuthModal('login');
        });
    }
    
    openAuthModal(tab = 'login') {
        $('#authModal').fadeIn();
        this.switchTab(tab);
    }
    
    openForgotPasswordModal() {
        this.closeModals();
        $('#forgotPasswordModal').fadeIn();
    }
    
    closeModals() {
        $('.modal').fadeOut();
    }
    
    switchTab(tab) {
        $('.tab-btn').removeClass('active');
        $('.tab-content').removeClass('active');
        
        $(`.tab-btn[data-tab="${tab}"]`).addClass('active');
        $(`#${tab}Tab`).addClass('active');
    }
    
    setupFormValidations() {
        // Validação em tempo real do email
        $('#regEmail, #sellerEmail, #loginEmail').on('blur', function() {
            const email = $(this).val();
            if (email && !Utils.validateEmail(email)) {
                Utils.showError($(this).attr('id'), 'Email inválido');
            } else {
                Utils.clearError($(this).attr('id'));
            }
        });
        
        // Validação de telefone
        $('#regPhone, #sellerPhone').on('blur', function() {
            const phone = $(this).val();
            if (phone && !Utils.validatePhone(phone)) {
                Utils.showError($(this).attr('id'), 'Telefone inválido');
            } else {
                Utils.clearError($(this).attr('id'));
            }
        });
        
        // Força da senha
        $('#regPassword, #sellerPassword').on('input', function() {
            const password = $(this).val();
            const strength = Utils.checkPasswordStrength(password);
            this.updatePasswordStrength(strength);
        });
        
        // Mostrar/ocultar senha
        $('.toggle-password').click(function() {
            const target = $(this).data('target');
            const input = $(`#${target}`);
            const type = input.attr('type') === 'password' ? 'text' : 'password';
            input.attr('type', type);
            $(this).find('i').toggleClass('fa-eye fa-eye-slash');
        });
    }
    
    updatePasswordStrength(strength) {
        const strengthBar = $('.strength-bar');
        const strengthText = $('.strength-text');
        
        let width = '0%';
        let color = '#ff4757';
        let text = 'Muito fraca';
        
        switch(strength) {
            case 1:
                width = '20%';
                text = 'Fraca';
                break;
            case 2:
                width = '40%';
                text = 'Razoável';
                break;
            case 3:
                width = '60%';
                color = '#ffa502';
                text = 'Boa';
                break;
            case 4:
                width = '80%';
                color = '#2ed573';
                text = 'Forte';
                break;
            case 5:
                width = '100%';
                color = '#2ed573';
                text = 'Muito forte';
                break;
        }
        
        strengthBar.css({
            'width': width,
            'background-color': color
        });
        strengthText.text(text);
    }
    
    async handleLogin(e) {
        e.preventDefault();
        const button = $('#loginSubmitBtn');
        Utils.showLoading(button);
        Utils.clearFormErrors('loginForm');
        
        const formData = {
            email: $('#loginEmail').val(),
            password: $('#loginPassword').val(),
            remember_me: $('#rememberMe').is(':checked')
        };
        
        // Validação
        let isValid = true;
        
        if (!Utils.validateEmail(formData.email)) {
            Utils.showError('loginEmail', 'Email inválido');
            isValid = false;
        }
        
        if (formData.password.length < 6) {
            Utils.showError('loginPassword', 'Senha deve ter pelo menos 6 caracteres');
            isValid = false;
        }
        
        if (!isValid) {
            Utils.hideLoading(button);
            return;
        }
        
        try {
            const response = await $.ajax({
                url: 'api/users/login.php',
                method: 'POST',
                data: formData
            });
            
            if (response.success) {
                Utils.setAuthToken(response.token);
                Utils.setUserData(response.user);
                this.currentUser = response.user;
                
                Utils.showToast('Login realizado com sucesso!', 'success');
                this.closeModals();
                this.updateUI();
                
                // Redirecionar se for vendedor
                if (response.user.user_type === 'seller') {
                    setTimeout(() => {
                        window.location.href = 'vendor/dashboard.php';
                    }, 1000);
                }
            } else {
                Utils.showToast(response.message, 'error');
            }
        } catch (error) {
            const errors = error.responseJSON?.errors;
            if (errors) {
                Object.keys(errors).forEach(field => {
                    Utils.showError(`login${field.charAt(0).toUpperCase() + field.slice(1)}`, errors[field]);
                });
            } else {
                Utils.showToast(error.responseJSON?.message || 'Erro ao fazer login', 'error');
            }
        } finally {
            Utils.hideLoading(button);
        }
    }
    
    async handleRegister(e) {
        e.preventDefault();
        const button = $('#registerSubmitBtn');
        Utils.showLoading(button);
        Utils.clearFormErrors('registerForm');
        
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
        let isValid = true;
        
        if (!formData.first_name.trim()) {
            Utils.showError('regFirstName', 'Primeiro nome é obrigatório');
            isValid = false;
        }
        
        if (!formData.last_name.trim()) {
            Utils.showError('regLastName', 'Sobrenome é obrigatório');
            isValid = false;
        }
        
        if (!Utils.validateEmail(formData.email)) {
            Utils.showError('regEmail', 'Email inválido');
            isValid = false;
        }
        
        if (!Utils.validatePhone(formData.phone)) {
            Utils.showError('regPhone', 'Telefone inválido');
            isValid = false;
        }
        
        const passwordStrength = Utils.checkPasswordStrength(formData.password);
        if (formData.password.length < 8) {
            Utils.showError('regPassword', 'Senha deve ter pelo menos 8 caracteres');
            isValid = false;
        } else if (passwordStrength < 3) {
            Utils.showError('regPassword', 'Senha muito fraca. Use letras maiúsculas, minúsculas e números');
            isValid = false;
        }
        
        if (formData.password !== formData.confirm_password) {
            Utils.showError('regConfirmPassword', 'As senhas não coincidem');
            isValid = false;
        }
        
        if (!formData.accept_terms) {
            Utils.showError('terms', 'Você deve aceitar os termos e condições');
            isValid = false;
        }
        
        if (!isValid) {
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
                Utils.showToast('Conta criada com sucesso! Verifique seu email.', 'success');
                this.closeModals();
                
                // Mostrar modal de verificação
                $('#verificationEmail').text(formData.email);
                $('#emailVerificationModal').fadeIn();
                
                // Login automático após verificação
                Utils.setAuthToken(response.token);
                Utils.setUserData(response.user);
                this.currentUser = response.user;
                this.updateUI();
            } else {
                Utils.showToast(response.message, 'error');
            }
        } catch (error) {
            const errors = error.responseJSON?.errors;
            if (errors) {
                Object.keys(errors).forEach(field => {
                    const fieldId = `reg${field.charAt(0).toUpperCase() + field.slice(1)}`;
                    Utils.showError(fieldId, errors[field]);
                });
            } else {
                Utils.showToast(error.responseJSON?.message || 'Erro ao criar conta', 'error');
            }
        } finally {
            Utils.hideLoading(button);
        }
    }
    
    async handleSellerRegister(e) {
        e.preventDefault();
        const button = $('#sellerSubmitBtn');
        Utils.showLoading(button);
        Utils.clearFormErrors('sellerForm');
        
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
        let isValid = true;
        const requiredFields = [
            'store_name', 'first_name', 'last_name', 'email', 'phone',
            'country', 'category', 'tax_id', 'password'
        ];
        
        requiredFields.forEach(field => {
            if (!formData[field]) {
                const fieldId = `seller${field.charAt(0).toUpperCase() + field.slice(1)}`;
                Utils.showError(fieldId, 'Este campo é obrigatório');
                isValid = false;
            }
        });
        
        if (!Utils.validateEmail(formData.email)) {
            Utils.showError('sellerEmail', 'Email inválido');
            isValid = false;
        }
        
        if (!Utils.validatePhone(formData.phone)) {
            Utils.showError('sellerPhone', 'Telefone inválido');
            isValid = false;
        }
        
        if (formData.password.length < 8) {
            Utils.showError('sellerPassword', 'Senha deve ter pelo menos 8 caracteres');
            isValid = false;
        }
        
        if (formData.password !== formData.confirm_password) {
            Utils.showError('sellerConfirmPassword', 'As senhas não coincidem');
            isValid = false;
        }
        
        if (!formData.accept_terms) {
            Utils.showError('sellerTerms', 'Você deve aceitar o contrato do vendedor');
            isValid = false;
        }
        
        if (!isValid) {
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
                this.closeModals();
                
                Utils.setAuthToken(response.token);
                Utils.setUserData(response.user);
                this.currentUser = response.user;
                this.updateUI();
                
                if (response.redirect) {
                    setTimeout(() => {
                        window.location.href = response.redirect;
                    }, 2000);
                }
            } else {
                Utils.showToast(response.message, 'error');
            }
        } catch (error) {
            const errors = error.responseJSON?.errors;
            if (errors) {
                Object.keys(errors).forEach(field => {
                    const fieldId = `seller${field.charAt(0).toUpperCase() + field.slice(1)}`;
                    Utils.showError(fieldId, errors[field]);
                });
            } else {
                Utils.showToast(error.responseJSON?.message || 'Erro ao cadastrar vendedor', 'error');
            }
        } finally {
            Utils.hideLoading(button);
        }
    }
    
    async handleForgotPassword(e) {
        e.preventDefault();
        const button = $('#forgotSubmitBtn');
        Utils.showLoading(button);
        Utils.clearFormErrors('forgotPasswordForm');
        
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
                this.closeModals();
            } else {
                Utils.showToast(response.message, 'error');
            }
        } catch (error) {
            Utils.showToast(error.responseJSON?.message || 'Erro ao enviar email', 'error');
        } finally {
            Utils.hideLoading(button);
        }
    }
    
    async handleLogout() {
        try {
            await $.ajax({
                url: 'api/users/logout.php',
                method: 'POST'
            });
            
            Utils.removeAuthToken();
            this.currentUser = null;
            
            Utils.showToast('Logout realizado com sucesso', 'success');
            this.showAuthButtons();
            
            setTimeout(() => {
                window.location.reload();
            }, 1000);
        } catch (error) {
            Utils.showToast('Erro ao fazer logout', 'error');
        }
    }
    
    async updateCartCount() {
        try {
            const response = await Utils.apiRequest('cart/count.php');
            if (response.success) {
                $('#cartCount').text(response.count);
            }
        } catch (error) {
            console.error('Erro ao atualizar contador do carrinho:', error);
        }
    }
    
    async updateWishlistCount() {
        try {
            const response = await Utils.apiRequest('wishlist/count.php');
            if (response.success) {
                $('#wishlistCount').text(response.count);
            }
        } catch (error) {
            console.error('Erro ao atualizar contador da wishlist:', error);
        }
    }
}

// Inicializar quando o documento estiver pronto
$(document).ready(function() {
    window.authSystem = new AuthSystem();
});