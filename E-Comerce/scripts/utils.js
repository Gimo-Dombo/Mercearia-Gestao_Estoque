// scripts/utils.js - Utilitários do sistema

class Utils {
    // Notificações Toast
    static showToast(message, type = 'success', options = {}) {
        toastr.options = {
            closeButton: true,
            progressBar: true,
            positionClass: 'toast-top-right',
            timeOut: 3000,
            ...options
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
    
    // Validações
    static validateEmail(email) {
        const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return re.test(email);
    }
    
    static validatePhone(phone) {
        const re = /^\+?[\d\s-]{10,}$/;
        return re.test(phone);
    }
    
    static validateURL(url) {
        try {
            new URL(url);
            return true;
        } catch {
            return false;
        }
    }
    
    static checkPasswordStrength(password) {
        let strength = 0;
        
        // Length
        if (password.length >= 8) strength++;
        
        // Contains lowercase
        if (password.match(/[a-z]+/)) strength++;
        
        // Contains uppercase
        if (password.match(/[A-Z]+/)) strength++;
        
        // Contains numbers
        if (password.match(/[0-9]+/)) strength++;
        
        // Contains special characters
        if (password.match(/[$@#&!]+/)) strength++;
        
        return strength;
    }
    
    // Formatação
    static formatPrice(price) {
        return new Intl.NumberFormat('pt-AO', {
            style: 'currency',
            currency: 'AOA',
            minimumFractionDigits: 2
        }).format(price);
    }
    
    static formatDate(date, format = 'short') {
        const d = new Date(date);
        
        const formats = {
            short: d.toLocaleDateString('pt-AO'),
            medium: d.toLocaleDateString('pt-AO', {
                day: '2-digit',
                month: '2-digit',
                year: 'numeric'
            }),
            long: d.toLocaleDateString('pt-AO', {
                day: '2-digit',
                month: 'long',
                year: 'numeric'
            }),
            datetime: d.toLocaleDateString('pt-AO', {
                day: '2-digit',
                month: '2-digit',
                year: 'numeric',
                hour: '2-digit',
                minute: '2-digit'
            })
        };
        
        return formats[format] || d.toLocaleDateString();
    }
    
    static timeAgo(date) {
        const now = new Date();
        const then = new Date(date);
        const diff = now - then;
        
        const seconds = Math.floor(diff / 1000);
        const minutes = Math.floor(seconds / 60);
        const hours = Math.floor(minutes / 60);
        const days = Math.floor(hours / 24);
        const months = Math.floor(days / 30);
        const years = Math.floor(days / 365);
        
        if (years > 0) return `${years} ano${years > 1 ? 's' : ''} atrás`;
        if (months > 0) return `${months} mês${months > 1 ? 'es' : ''} atrás`;
        if (days > 0) return `${days} dia${days > 1 ? 's' : ''} atrás`;
        if (hours > 0) return `${hours} hora${hours > 1 ? 's' : ''} atrás`;
        if (minutes > 0) return `${minutes} minuto${minutes > 1 ? 's' : ''} atrás`;
        return 'agora mesmo';
    }
    
    // Local Storage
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
        const data = localStorage.getItem('user_data');
        return data ? JSON.parse(data) : null;
    }
    
    static setUserData(data) {
        localStorage.setItem('user_data', JSON.stringify(data));
    }
    
    static getCartData() {
        const data = localStorage.getItem('cart_data');
        return data ? JSON.parse(data) : [];
    }
    
    static setCartData(data) {
        localStorage.setItem('cart_data', JSON.stringify(data));
    }
    
    static clearCartData() {
        localStorage.removeItem('cart_data');
    }
    
    // Autenticação
    static isAuthenticated() {
        return !!this.getAuthToken();
    }
    
    static isSeller() {
        const user = this.getUserData();
        return user && user.user_type === 'seller';
    }
    
    static isAdmin() {
        const user = this.getUserData();
        return user && user.user_type === 'admin';
    }
    
    // Formulários
    static showLoading(button) {
        if (!button) return;
        
        button.disabled = true;
        const text = button.querySelector('.btn-text');
        const loader = button.querySelector('.btn-loader');
        
        if (text) text.style.display = 'none';
        if (loader) loader.style.display = 'inline-block';
    }
    
    static hideLoading(button) {
        if (!button) return;
        
        button.disabled = false;
        const text = button.querySelector('.btn-text');
        const loader = button.querySelector('.btn-loader');
        
        if (text) text.style.display = 'inline-block';
        if (loader) loader.style.display = 'none';
    }
    
    static showError(fieldId, message) {
        const errorElement = document.getElementById(`${fieldId}Error`);
        const inputElement = document.getElementById(fieldId);
        
        if (errorElement) {
            errorElement.textContent = message;
            errorElement.classList.add('show');
        }
        
        if (inputElement) {
            inputElement.classList.add('error');
        }
    }
    
    static clearError(fieldId) {
        const errorElement = document.getElementById(`${fieldId}Error`);
        const inputElement = document.getElementById(fieldId);
        
        if (errorElement) {
            errorElement.textContent = '';
            errorElement.classList.remove('show');
        }
        
        if (inputElement) {
            inputElement.classList.remove('error');
        }
    }
    
    static clearFormErrors(formId) {
        const form = document.getElementById(formId);
        if (!form) return;
        
        form.querySelectorAll('.error-message').forEach(el => {
            el.classList.remove('show');
            el.textContent = '';
        });
        
        form.querySelectorAll('.error').forEach(el => {
            el.classList.remove('error');
        });
    }
    
    // Requisições API
    static async apiRequest(endpoint, method = 'GET', data = null) {
        const token = this.getAuthToken();
        const headers = {
            'Content-Type': 'application/json'
        };
        
        if (token) {
            headers['Authorization'] = `Bearer ${token}`;
        }
        
        const options = {
            method: method,
            headers: headers,
            credentials: 'include'
        };
        
        if (data && (method === 'POST' || method === 'PUT' || method === 'PATCH')) {
            options.body = JSON.stringify(data);
        }
        
        try {
            const response = await fetch(`api/${endpoint}`, options);
            const result = await response.json();
            
            if (!response.ok) {
                if (response.status === 401) {
                    this.removeAuthToken();
                    window.location.reload();
                }
                throw result;
            }
            
            return result;
        } catch (error) {
            console.error('API Request Error:', error);
            throw error;
        }
    }
    
    static async apiFormRequest(endpoint, formData) {
        const token = this.getAuthToken();
        const headers = {};
        
        if (token) {
            headers['Authorization'] = `Bearer ${token}`;
        }
        
        try {
            const response = await fetch(`api/${endpoint}`, {
                method: 'POST',
                headers: headers,
                body: formData
            });
            
            const result = await response.json();
            
            if (!response.ok) {
                if (response.status === 401) {
                    this.removeAuthToken();
                    window.location.reload();
                }
                throw result;
            }
            
            return result;
        } catch (error) {
            console.error('API Form Request Error:', error);
            throw error;
        }
    }
    
    // Debounce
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
    
    // Throttle
    static throttle(func, limit) {
        let inThrottle;
        return function() {
            const args = arguments;
            const context = this;
            if (!inThrottle) {
                func.apply(context, args);
                inThrottle = true;
                setTimeout(() => inThrottle = false, limit);
            }
        };
    }
    
    // Cookies
    static setCookie(name, value, days) {
        let expires = '';
        if (days) {
            const date = new Date();
            date.setTime(date.getTime() + (days * 24 * 60 * 60 * 1000));
            expires = '; expires=' + date.toUTCString();
        }
        document.cookie = name + '=' + (value || '') + expires + '; path=/';
    }
    
    static getCookie(name) {
        const nameEQ = name + '=';
        const ca = document.cookie.split(';');
        for (let i = 0; i < ca.length; i++) {
            let c = ca[i];
            while (c.charAt(0) === ' ') c = c.substring(1, c.length);
            if (c.indexOf(nameEQ) === 0) return c.substring(nameEQ.length, c.length);
        }
        return null;
    }
    
    static eraseCookie(name) {
        document.cookie = name + '=; Max-Age=-99999999;';
    }
    
    // URL Parameters
    static getUrlParams() {
        const params = new URLSearchParams(window.location.search);
        const result = {};
        for (const [key, value] of params) {
            result[key] = value;
        }
        return result;
    }
    
    static updateUrlParams(params) {
        const url = new URL(window.location);
        Object.keys(params).forEach(key => {
            url.searchParams.set(key, params[key]);
        });
        window.history.pushState({}, '', url);
    }
    
    // String utilities
    static slugify(text) {
        return text
            .toLowerCase()
            .replace(/[^\w\s-]/g, '')
            .replace(/[\s_-]+/g, '-')
            .replace(/^-+|-+$/g, '');
    }
    
    static truncate(text, length, suffix = '...') {
        if (text.length <= length) return text;
        return text.substring(0, length).trim() + suffix;
    }
    
    static capitalize(text) {
        return text.charAt(0).toUpperCase() + text.slice(1).toLowerCase();
    }
    
    // Number utilities
    static randomInt(min, max) {
        return Math.floor(Math.random() * (max - min + 1)) + min;
    }
    
    static formatNumber(number) {
        return new Intl.NumberFormat('pt-AO').format(number);
    }
    
    // Array utilities
    static shuffleArray(array) {
        const newArray = [...array];
        for (let i = newArray.length - 1; i > 0; i--) {
            const j = Math.floor(Math.random() * (i + 1));
            [newArray[i], newArray[j]] = [newArray[j], newArray[i]];
        }
        return newArray;
    }
    
    static uniqueArray(array) {
        return [...new Set(array)];
    }
    
    // Object utilities
    static deepClone(obj) {
        return JSON.parse(JSON.stringify(obj));
    }
    
    static mergeObjects(...objects) {
        return objects.reduce((merged, obj) => {
            return { ...merged, ...obj };
        }, {});
    }
    
    // DOM utilities
    static scrollToElement(selector, offset = 0) {
        const element = document.querySelector(selector);
        if (element) {
            const elementPosition = element.getBoundingClientRect().top;
            const offsetPosition = elementPosition + window.pageYOffset - offset;
            
            window.scrollTo({
                top: offsetPosition,
                behavior: 'smooth'
            });
        }
    }
    
    static toggleClass(element, className) {
        if (element.classList.contains(className)) {
            element.classList.remove(className);
        } else {
            element.classList.add(className);
        }
    }
    
    static isElementInViewport(el) {
        const rect = el.getBoundingClientRect();
        return (
            rect.top >= 0 &&
            rect.left >= 0 &&
            rect.bottom <= (window.innerHeight || document.documentElement.clientHeight) &&
            rect.right <= (window.innerWidth || document.documentElement.clientWidth)
        );
    }
    
    // File utilities
    static formatFileSize(bytes) {
        if (bytes === 0) return '0 Bytes';
        
        const k = 1024;
        const sizes = ['Bytes', 'KB', 'MB', 'GB'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        
        return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
    }
    
    static readFileAsDataURL(file) {
        return new Promise((resolve, reject) => {
            const reader = new FileReader();
            reader.onload = (e) => resolve(e.target.result);
            reader.onerror = (e) => reject(e);
            reader.readAsDataURL(file);
        });
    }
    
    // Validation utilities
    static validateForm(form) {
        const inputs = form.querySelectorAll('input, select, textarea');
        let isValid = true;
        
        inputs.forEach(input => {
            if (input.hasAttribute('required') && !input.value.trim()) {
                this.showError(input.id, 'Este campo é obrigatório');
                isValid = false;
            }
        });
        
        return isValid;
    }
    
    // Date utilities
    static getCurrentDate() {
        return new Date().toISOString().split('T')[0];
    }
    
    static addDays(date, days) {
        const result = new Date(date);
        result.setDate(result.getDate() + days);
        return result;
    }
    
    static getDayName(date, locale = 'pt-AO') {
        return date.toLocaleDateString(locale, { weekday: 'long' });
    }
    
    static getMonthName(date, locale = 'pt-AO') {
        return date.toLocaleDateString(locale, { month: 'long' });
    }
    
    // Color utilities
    static hexToRgb(hex) {
        const result = /^#?([a-f\d]{2})([a-f\d]{2})([a-f\d]{2})$/i.exec(hex);
        return result ? {
            r: parseInt(result[1], 16),
            g: parseInt(result[2], 16),
            b: parseInt(result[3], 16)
        } : null;
    }
    
    static rgbToHex(r, g, b) {
        return '#' + [r, g, b].map(x => {
            const hex = x.toString(16);
            return hex.length === 1 ? '0' + hex : hex;
        }).join('');
    }
    
    static lightenColor(hex, percent) {
        const rgb = this.hexToRgb(hex);
        if (!rgb) return hex;
        
        const amount = Math.round(2.55 * percent);
        const r = Math.min(255, rgb.r + amount);
        const g = Math.min(255, rgb.g + amount);
        const b = Math.min(255, rgb.b + amount);
        
        return this.rgbToHex(r, g, b);
    }
    
    static darkenColor(hex, percent) {
        const rgb = this.hexToRgb(hex);
        if (!rgb) return hex;
        
        const amount = Math.round(2.55 * percent);
        const r = Math.max(0, rgb.r - amount);
        const g = Math.max(0, rgb.g - amount);
        const b = Math.max(0, rgb.b - amount);
        
        return this.rgbToHex(r, g, b);
    }
}

// Export para uso global
if (typeof window !== 'undefined') {
    window.Utils = Utils;
}