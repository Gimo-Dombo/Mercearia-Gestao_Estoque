/**
 * Emoji Picker - Versão leve e customizável
 * Versão 1.2.0
 */
class EmojiPicker {
    constructor(options) {
        this.options = {
            trigger: null,
            rootElement: document.body,
            position: 'top-end',
            onSelect: () => {},
            ...options
        };

        this.emojiCategories = [
            { name: 'smileys', icon: '😀' },
            { name: 'animals', icon: '🐻' },
            { name: 'food', icon: '🍎' },
            { name: 'activities', icon: '⚽' },
            { name: 'travel', icon: '✈️' },
            { name: 'objects', icon: '💡' },
            { name: 'symbols', icon: '❤️' },
            { name: 'flags', icon: '🏳️' }
        ];

        this.emojis = this._loadEmojis();
        this.isOpen = false;
        this.pickerElement = null;

        this._init();
    }

    _init() {
        // Criar elemento do picker
        this.pickerElement = document.createElement('div');
        this.pickerElement.className = 'emoji-picker';
        this.pickerElement.style.display = 'none';
        
        // Adicionar estrutura do picker
        this.pickerElement.innerHTML = `
            <div class="emoji-picker-header">
                <div class="emoji-categories"></div>
                <input type="text" class="emoji-search" placeholder="Buscar emoji...">
            </div>
            <div class="emoji-container"></div>
        `;

        this.options.rootElement.appendChild(this.pickerElement);

        // Popular categorias
        const categoriesContainer = this.pickerElement.querySelector('.emoji-categories');
        this.emojiCategories.forEach(category => {
            const categoryBtn = document.createElement('button');
            categoryBtn.className = 'emoji-category';
            categoryBtn.dataset.category = category.name;
            categoryBtn.innerHTML = category.icon;
            categoryBtn.addEventListener('click', () => this._showCategory(category.name));
            categoriesContainer.appendChild(categoryBtn);
        });

        // Configurar busca
        const searchInput = this.pickerElement.querySelector('.emoji-search');
        searchInput.addEventListener('input', (e) => this._searchEmojis(e.target.value));

        // Mostrar primeira categoria
        this._showCategory(this.emojiCategories[0].name);

        // Configurar trigger
        if (this.options.trigger) {
            this.options.trigger.addEventListener('click', (e) => {
                e.stopPropagation();
                this.toggle();
            });
        }

        // Fechar ao clicar fora
        document.addEventListener('click', (e) => {
            if (!this.pickerElement.contains(e.target) {
                this.close();
            }
        });
    }

    _loadEmojis() {
        // Emojis básicos - na prática, você pode carregar de um JSON externo
        return {
            smileys: ['😀', '😃', '😄', '😁', '😆', '😅', '😂', '🤣', '😊', '😇'],
            animals: ['🐶', '🐱', '🐭', '🐹', '🐰', '🦊', '🐻', '🐼', '🦁', '🐮'],
            food: ['🍏', '🍎', '🍐', '🍊', '🍋', '🍌', '🍉', '🍇', '🍓', '🍈'],
            activities: ['⚽', '🏀', '🏈', '⚾', '🎾', '🏐', '🏉', '🎱', '🏓', '🏸'],
            travel: ['🚗', '🚕', '🚙', '🚌', '🚎', '🏎', '🚓', '🚑', '🚒', '✈️'],
            objects: ['⌚', '📱', '💻', '⌨️', '🖥', '🖨', '🖱', '🖲', '💽', '💾'],
            symbols: ['❤️', '🧡', '💛', '💚', '💙', '💜', '🖤', '🤍', '🤎', '💔'],
            flags: ['🏳️', '🏴', '🏁', '🚩', '🏳️‍🌈', '🏴‍☠️', '🇦🇫', '🇧🇷', '🇨🇦', '🇺🇸']
        };
    }

    _showCategory(categoryName) {
        const emojiContainer = this.pickerElement.querySelector('.emoji-container');
        emojiContainer.innerHTML = '';
        
        // Ativar categoria selecionada
        this.pickerElement.querySelectorAll('.emoji-category').forEach(btn => {
            btn.classList.toggle('active', btn.dataset.category === categoryName);
        });

        // Adicionar emojis
        this.emojis[categoryName]?.forEach(emoji => {
            const emojiBtn = document.createElement('button');
            emojiBtn.className = 'emoji-btn';
            emojiBtn.innerHTML = emoji;
            emojiBtn.addEventListener('click', () => {
                this.options.onSelect(emoji);
                this.close();
            });
            emojiContainer.appendChild(emojiBtn);
        });
    }

    _searchEmojis(query) {
        if (!query) {
            this._showCategory(this.emojiCategories[0].name);
            return;
        }

        const emojiContainer = this.pickerElement.querySelector('.emoji-container');
        emojiContainer.innerHTML = '';

        const results = [];
        Object.entries(this.emojis).forEach(([category, emojis]) => {
            emojis.forEach(emoji => {
                // Simples busca por emoji (em implementação real, use dados de nome/descrição)
                if (emoji.includes(query)) {
                    results.push(emoji);
                }
            });
        });

        if (results.length > 0) {
            results.forEach(emoji => {
                const emojiBtn = document.createElement('button');
                emojiBtn.className = 'emoji-btn';
                emojiBtn.innerHTML = emoji;
                emojiBtn.addEventListener('click', () => {
                    this.options.onSelect(emoji);
                    this.close();
                });
                emojiContainer.appendChild(emojiBtn);
            });
        } else {
            emojiContainer.innerHTML = '<p class="no-results">Nenhum emoji encontrado</p>';
        }
    }

    toggle() {
        if (this.isOpen) {
            this.close();
        } else {
            this.open();
        }
    }

    open() {
        if (this.isOpen) return;

        this.isOpen = true;
        this.pickerElement.style.display = 'block';
        
        // Posicionar o picker
        this._positionPicker();
    }

    close() {
        if (!this.isOpen) return;

        this.isOpen = false;
        this.pickerElement.style.display = 'none';
    }

    _positionPicker() {
        if (!this.options.trigger) return;

        const triggerRect = this.options.trigger.getBoundingClientRect();
        const pickerRect = this.pickerElement.getBoundingClientRect();
        
        let top, left;

        switch (this.options.position) {
            case 'top-start':
                top = triggerRect.top - pickerRect.height - 10;
                left = triggerRect.left;
                break;
            case 'top-end':
                top = triggerRect.top - pickerRect.height - 10;
                left = triggerRect.right - pickerRect.width;
                break;
            case 'bottom-start':
                top = triggerRect.bottom + 10;
                left = triggerRect.left;
                break;
            case 'bottom-end':
                top = triggerRect.bottom + 10;
                left = triggerRect.right - pickerRect.width;
                break;
            default:
                top = triggerRect.bottom + 10;
                left = triggerRect.right - pickerRect.width;
        }

        this.pickerElement.style.top = `${top}px`;
        this.pickerElement.style.left = `${left}px`;
    }
}

// Exportar para uso global
window.EmojiPicker = EmojiPicker;