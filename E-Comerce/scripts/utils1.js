// scripts/utils.js
class Utils {
    static showToast(message, type = 'success') {
        toastr.options = {
            closeButton: true,
            progressBar: true,
            positionClass: 'toast-top-right',
            timeOut: 3000
        };
        
        switch(type) {
            case 'success':
                toastr.success(message);
                break;
            case 'error':
                toastr.error(message);
                break;
            case 'warning':
                toastr.warning(message);
                break;
            case 'info':
                toastr.info(message);
                break;
        }
    }
    
    static validateEmail(email) {
        const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return re.test(email);
    }
    
    static validatePhone(phone) {
        const re = /^\+?[\d\s-]{10,}$/;
        return re.test(phone);
    }
    
    static formatPrice(price) {
        return new Intl.NumberFormat('pt-AO', {
            style: 'currency',
            currency: 'AOA'
        }).format(price);
    }
    
    static formatDate(date) {
        return new Date(date).toLocaleDateString('pt-AO', {
            day: '2-digit',
            month: '2-digit',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        });
    }
    
    static debounce(func, wait) {
        let timeout;
        return function executedFunction(...args) {
            const later = () => {
                clearTimeout(timeout);
                func(...args);
            };
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
        };
    }
    
    static getAuthToken() {
        return localStorage.getItem('auth_token');
    }
    
    static setAuthToken(token) {
        localStorage.setItem('auth_token', token);
    }
    
    static removeAuthToken() {
        localStorage.removeItem('auth_token');
        localStorage.removeItem('user_data');
    }
    
    static getUserData() {
        const userData = localStorage.getItem('user_data');
        return userData ? JSON.parse(userData) : null;
    }
    
    static setUserData(userData) {
        localStorage.setItem('user_data', JSON.stringify(userData));
    }
    
    static isAuthenticated() {
        return !!this.getAuthToken();
    }
    
    static checkPasswordStrength(password) {
        let strength = 0;
        
        if (password.length >= 8) strength++;
        if (password.match(/[a-z]+/)) strength++;
        if (password.match(/[A-Z]+/)) strength++;
        if (password.match(/[0-9]+/)) strength++;
        if (password.match(/[$@#&!]+/)) strength++;
        
        return strength;
    }
    
    static showLoading(button) {
        button.disabled = true;
        button.querySelector('.btn-text').style.display = 'none';
        button.querySelector('.btn-loader').style.display = 'inline-block';
    }
    
    static hideLoading(button) {
        button.disabled = false;
        button.querySelector('.btn-text').style.display = 'inline-block';
        button.querySelector('.btn-loader').style.display = 'none';
    }
    
    static showError(field, message) {
        const errorElement = document.getElementById(`${field}Error`);
        if (errorElement) {
            errorElement.textContent = message;
            errorElement.classList.add('show');
            document.getElementById(field).classList.add('error');
        }
    }
    
    static clearErrors(formId) {
        const form = document.getElementById(formId);
        form.querySelectorAll('.error-message').forEach(el => {
            el.classList.remove('show');
            el.textContent = '';
        });
        form.querySelectorAll('.error').forEach(el => {
            el.classList.remove('error');
        });
    }
    
    static apiRequest(url, method = 'GET', data = null) {
        return new Promise((resolve, reject) => {
            $.ajax({
                url: `api/${url}`,
                method: method,
                data: data,
                headers: {
                    'Authorization': `Bearer ${this.getAuthToken()}`
                },
                success: function(response) {
                    resolve(response);
                },
                error: function(xhr) {
                    if (xhr.status === 401) {
                        this.removeAuthToken();
                        window.location.reload();
                    }
                    reject(xhr.responseJSON || { message: 'Erro na requisição' });
                }.bind(this)
            });
        });
    }
}