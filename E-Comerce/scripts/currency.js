class CurrencyConverter {
    static currentCurrency = 'MZN';
    static exchangeRates = {
        'MZN': 1,
        'USD': 64.5,    // 1 USD = 64.5 MZN
        'ZAR': 3.4,     // 1 ZAR = 3.4 MZN
        'EUR': 70.2     // 1 EUR = 70.2 MZN
    };
    static currencySymbols = {
        'MZN': 'MT',
        'USD': '$',
        'ZAR': 'R',
        'EUR': '€'
    };

    static init() {
        // Load saved currency preference
        const savedCurrency = localStorage.getItem('preferredCurrency');
        if (savedCurrency) {
            this.currentCurrency = savedCurrency;
        }

        // Update UI
        this.updateCurrencyDisplay();
        
        // Set up event listeners
        this.setupEventListeners();
        
        // Fetch latest exchange rates
        this.fetchExchangeRates();
        
        // Convert all prices on page
        this.convertAllPrices();
    }

    static setupEventListeners() {
        // Currency dropdown
        document.querySelectorAll('.currency-option').forEach(option => {
            option.addEventListener('click', (e) => {
                const currency = e.currentTarget.dataset.currency;
                this.setCurrency(currency);
            });
        });

        // Update currency button
        const currencyBtn = document.getElementById('currencyBtn');
        if (currencyBtn) {
            currencyBtn.addEventListener('click', () => {
                const dropdown = currencyBtn.nextElementSibling;
                dropdown.style.display = dropdown.style.display === 'block' ? 'none' : 'block';
            });

            // Close dropdown when clicking outside
            document.addEventListener('click', (e) => {
                if (!currencyBtn.contains(e.target)) {
                    const dropdown = currencyBtn.nextElementSibling;
                    dropdown.style.display = 'none';
                }
            });
        }
    }

    static async fetchExchangeRates() {
        try {
            // You can use a free exchange rate API here
            // Example with ExchangeRate-API
            const response = await fetch('https://api.exchangerate-api.com/v4/latest/USD');
            const data = await response.json();
            
            // Update rates (assuming base is USD)
            this.exchangeRates.USD = 1;
            this.exchangeRates.MZN = data.rates.MZN || 64.5;
            this.exchangeRates.ZAR = data.rates.ZAR || 17.5;
            this.exchangeRates.EUR = data.rates.EUR || 0.92;
            
            // Update rate display
            this.updateRateDisplay();
            
            // Reconvert prices
            this.convertAllPrices();
            
        } catch (error) {
            console.log('Using default exchange rates');
            // Use default rates if API fails
        }
    }

    static setCurrency(currency) {
        this.currentCurrency = currency;
        localStorage.setItem('preferredCurrency', currency);
        
        // Update UI
        this.updateCurrencyDisplay();
        this.updateRateDisplay();
        
        // Convert all prices
        this.convertAllPrices();
        
        // Close dropdown
        document.querySelector('.currency-dropdown-content').style.display = 'none';
    }

    static updateCurrencyDisplay() {
        const currencyBtn = document.getElementById('currencyBtn');
        if (currencyBtn) {
            const flag = this.getFlagEmoji(this.currentCurrency);
            const code = this.currentCurrency;
            
            currencyBtn.innerHTML = `
                <span class="currency-flag">${flag}</span>
                <span class="currency-code">${code}</span>
                <i class="fas fa-chevron-down"></i>
            `;
        }
    }

    static updateRateDisplay() {
        const rateElement = document.getElementById('currentRate');
        if (rateElement) {
            let rateText = '';
            switch(this.currentCurrency) {
                case 'MZN':
                    rateText = `1 USD ≈ ${this.exchangeRates.MZN.toFixed(2)} MZN`;
                    break;
                case 'USD':
                    rateText = `1 USD = 1 USD`;
                    break;
                case 'ZAR':
                    const zarToUsd = 1 / this.exchangeRates.ZAR;
                    rateText = `1 USD ≈ ${(this.exchangeRates.MZN / this.exchangeRates.ZAR).toFixed(2)} ZAR`;
                    break;
                case 'EUR':
                    const eurToUsd = 1 / this.exchangeRates.EUR;
                    rateText = `1 EUR ≈ ${(this.exchangeRates.MZN / this.exchangeRates.EUR).toFixed(2)} MZN`;
                    break;
            }
            rateElement.textContent = rateText;
        }
    }

    static convertAllPrices() {
        // Convert price elements
        document.querySelectorAll('[data-price-mzn]').forEach(element => {
            const priceInMZN = parseFloat(element.dataset.priceMzn);
            const convertedPrice = this.convertPrice(priceInMZN);
            const symbol = this.currencySymbols[this.currentCurrency];
            
            element.innerHTML = `
                <span class="current-price">${symbol} ${convertedPrice.toFixed(2)}</span>
                ${this.currentCurrency !== 'MZN' ? 
                    `<small class="original-price">MT ${priceInMZN.toFixed(2)}</small>` : 
                    ''
                }
            `;
        });

        // Update cart totals
        this.updateCartTotal();
    }

    static convertPrice(priceInMZN) {
        const rate = this.exchangeRates[this.currentCurrency];
        return priceInMZN / rate;
    }

    static formatPrice(price, currency = null) {
        const targetCurrency = currency || this.currentCurrency;
        const rate = this.exchangeRates[targetCurrency];
        const symbol = this.currencySymbols[targetCurrency];
        const convertedPrice = price / rate;
        
        return `${symbol} ${convertedPrice.toFixed(2)}`;
    }

    static getFlagEmoji(currency) {
        const flags = {
            'MZN': '🇲🇿',
            'USD': '🇺🇸',
            'ZAR': '🇿🇦',
            'EUR': '🇪🇺'
        };
        return flags[currency] || '🏳️';
    }

    static updateCartTotal() {
        const cartTotalElement = document.querySelector('.cart-total-price');
        if (cartTotalElement) {
            const totalInMZN = parseFloat(cartTotalElement.dataset.totalMzn || 0);
            const convertedTotal = this.convertPrice(totalInMZN);
            const symbol = this.currencySymbols[this.currentCurrency];
            
            cartTotalElement.textContent = `${symbol} ${convertedTotal.toFixed(2)}`;
        }
    }
}

// Initialize when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    CurrencyConverter.init();
});

// Make it available globally
window.CurrencyConverter = CurrencyConverter;