class EmojiPicker {
    constructor(options) {
        this.options = Object.assign({
            rootElement: document.body,
            onEmojiSelect: () => {},
            position: 'absolute',
            zIndex: 1000,
            emojiCategories: ['smileys', 'people', 'nature', 'food', 'activities', 'travel', 'objects', 'symbols', 'flags'],
            emojiSize: '24px',
            emojiPerRow: 8,
            pickerWidth: '300px',
            pickerHeight: '350px',
            theme: 'light'
        }, options);
        
        this.pickerVisible = false;
        this.emojiData = this.loadEmojiData();
        this.createPickerElement();
    }
    
    loadEmojiData() {
        // Esta é uma lista simplificada de emojis
        // Em uma aplicação real, você usaria um conjunto completo de emojis
        return [
            { emoji: '😀', name: 'grinning face', category: 'smileys' },
            { emoji: '😃', name: 'grinning face with big eyes', category: 'smileys' },
            { emoji: '😄', name: 'grinning face with smiling eyes', category: 'smileys' },
            { emoji: '😁', name: 'beaming face with smiling eyes', category: 'smileys' },
            { emoji: '😆', name: 'grinning squinting face', category: 'smileys' },
            { emoji: '😅', name: 'grinning face with sweat', category: 'smileys' },
            { emoji: '🤣', name: 'rolling on the floor laughing', category: 'smileys' },
            { emoji: '😂', name: 'face with tears of joy', category: 'smileys' },
            { emoji: '🙂', name: 'slightly smiling face', category: 'smileys' },
            { emoji: '🙃', name: 'upside-down face', category: 'smileys' },
            { emoji: '😉', name: 'winking face', category: 'smileys' },
            { emoji: '😊', name: 'smiling face with smiling eyes', category: 'smileys' },
            { emoji: '😇', name: 'smiling face with halo', category: 'smileys' },
            { emoji: '🥰', name: 'smiling face with hearts', category: 'smileys' },
            { emoji: '😍', name: 'smiling face with heart-eyes', category: 'smileys' },
            { emoji: '🤩', name: 'star-struck', category: 'smileys' },
            { emoji: '😘', name: 'face blowing a kiss', category: 'smileys' },
            { emoji: '😗', name: 'kissing face', category: 'smileys' },
            { emoji: '😚', name: 'kissing face with closed eyes', category: 'smileys' },
            { emoji: '😙', name: 'kissing face with smiling eyes', category: 'smileys' },
            { emoji: '🥲', name: 'smiling face with tear', category: 'smileys' },
            { emoji: '😋', name: 'face savoring food', category: 'smileys' },
            { emoji: '😛', name: 'face with tongue', category: 'smileys' },
            { emoji: '😜', name: 'winking face with tongue', category: 'smileys' },
            { emoji: '🤪', name: 'zany face', category: 'smileys' },
            { emoji: '😝', name: 'squinting face with tongue', category: 'smileys' },
            { emoji: '🤑', name: 'money-mouth face', category: 'smileys' },
            { emoji: '🤗', name: 'hugging face', category: 'smileys' },
            { emoji: '🤭', name: 'face with hand over mouth', category: 'smileys' },
            { emoji: '🤫', name: 'shushing face', category: 'smileys' },
            { emoji: '🤔', name: 'thinking face', category: 'smileys' },
            { emoji: '🤐', name: 'zipper-mouth face', category: 'smileys' },
            { emoji: '🤨', name: 'face with raised eyebrow', category: 'smileys' },
            { emoji: '😐', name: 'neutral face', category: 'smileys' },
            { emoji: '😑', name: 'expressionless face', category: 'smileys' },
            { emoji: '😶', name: 'face without mouth', category: 'smileys' },
            { emoji: '😏', name: 'smirking face', category: 'smileys' },
            { emoji: '😒', name: 'unamused face', category: 'smileys' },
            { emoji: '🙄', name: 'face with rolling eyes', category: 'smileys' },
            { emoji: '😬', name: 'grimacing face', category: 'smileys' },
            { emoji: '🤥', name: 'lying face', category: 'smileys' },
            { emoji: '😌', name: 'relieved face', category: 'smileys' },
            { emoji: '😔', name: 'pensive face', category: 'smileys' },
            { emoji: '😪', name: 'sleepy face', category: 'smileys' },
            { emoji: '🤤', name: 'drooling face', category: 'smileys' },
            { emoji: '😴', name: 'sleeping face', category: 'smileys' },
            { emoji: '😷', name: 'face with medical mask', category: 'smileys' },
            { emoji: '🤒', name: 'face with thermometer', category: 'smileys' },
            { emoji: '🤕', name: 'face with head-bandage', category: 'smileys' },
            { emoji: '🤢', name: 'nauseated face', category: 'smileys' },
            { emoji: '🤮', name: 'face vomiting', category: 'smileys' },
            { emoji: '🤧', name: 'sneezing face', category: 'smileys' },
            { emoji: '🥵', name: 'hot face', category: 'smileys' },
            { emoji: '🥶', name: 'cold face', category: 'smileys' },
            { emoji: '🥴', name: 'woozy face', category: 'smileys' },
            { emoji: '😵', name: 'dizzy face', category: 'smileys' },
            { emoji: '🤯', name: 'exploding head', category: 'smileys' },
            { emoji: '🤠', name: 'cowboy hat face', category: 'smileys' },
            { emoji: '🥳', name: 'partying face', category: 'smileys' },
            { emoji: '😎', name: 'smiling face with sunglasses', category: 'smileys' },
            { emoji: '🤓', name: 'nerd face', category: 'smileys' },
            { emoji: '🧐', name: 'face with monocle', category: 'smileys' },
            { emoji: '😕', name: 'confused face', category: 'smileys' },
            { emoji: '😟', name: 'worried face', category: 'smileys' },
            { emoji: '🙁', name: 'slightly frowning face', category: 'smileys' },
            { emoji: '☹️', name: 'frowning face', category: 'smileys' },
            { emoji: '😮', name: 'face with open mouth', category: 'smileys' },
            { emoji: '😯', name: 'hushed face', category: 'smileys' },
            { emoji: '😲', name: 'astonished face', category: 'smileys' },
            { emoji: '😳', name: 'flushed face', category: 'smileys' },
            { emoji: '🥺', name: 'pleading face', category: 'smileys' },
            { emoji: '😦', name: 'frowning face with open mouth', category: 'smileys' },
            { emoji: '😧', name: 'anguished face', category: 'smileys' },
            { emoji: '😨', name: 'fearful face', category: 'smileys' },
            { emoji: '😰', name: 'anxious face with sweat', category: 'smileys' },
            { emoji: '😥', name: 'sad but relieved face', category: 'smileys' },
            { emoji: '😢', name: 'crying face', category: 'smileys' },
            { emoji: '😭', name: 'loudly crying face', category: 'smileys' },
            { emoji: '😱', name: 'face screaming in fear', category: 'smileys' },
            { emoji: '😖', name: 'confounded face', category: 'smileys' },
            { emoji: '😣', name: 'persevering face', category: 'smileys' },
            { emoji: '😞', name: 'disappointed face', category: 'smileys' },
            { emoji: '😓', name: 'downcast face with sweat', category: 'smileys' },
            { emoji: '😩', name: 'weary face', category: 'smileys' },
            { emoji: '😫', name: 'tired face', category: 'smileys' },
            { emoji: '🥱', name: 'yawning face', category: 'smileys' },
            { emoji: '😤', name: 'face with steam from nose', category: 'smileys' },
            { emoji: '😡', name: 'pouting face', category: 'smileys' },
            { emoji: '😠', name: 'angry face', category: 'smileys' },
            { emoji: '🤬', name: 'face with symbols on mouth', category: 'smileys' },
            { emoji: '😈', name: 'smiling face with horns', category: 'smileys' },
            { emoji: '👿', name: 'angry face with horns', category: 'smileys' },
            { emoji: '💀', name: 'skull', category: 'smileys' },
            { emoji: '☠️', name: 'skull and crossbones', category: 'smileys' },
            { emoji: '💩', name: 'pile of poo', category: 'smileys' },
            { emoji: '🤡', name: 'clown face', category: 'smileys' },
            { emoji: '👹', name: 'ogre', category: 'smileys' },
            { emoji: '👺', name: 'goblin', category: 'smileys' },
            { emoji: '👻', name: 'ghost', category: 'smileys' },
            { emoji: '👽', name: 'alien', category: 'smileys' },
            { emoji: '👾', name: 'alien monster', category: 'smileys' },
            { emoji: '🤖', name: 'robot face', category: 'smileys' },
            { emoji: '😺', name: 'grinning cat', category: 'smileys' },
            { emoji: '😸', name: 'grinning cat with smiling eyes', category: 'smileys' },
            { emoji: '😹', name: 'cat with tears of joy', category: 'smileys' },
            { emoji: '😻', name: 'smiling cat with heart-eyes', category: 'smileys' },
            { emoji: '😼', name: 'cat with wry smile', category: 'smileys' },
            { emoji: '😽', name: 'kissing cat', category: 'smileys' },
            { emoji: '🙀', name: 'weary cat', category: 'smileys' },
            { emoji: '😿', name: 'crying cat', category: 'smileys' },
            { emoji: '😾', name: 'pouting cat', category: 'smileys' },
            { emoji: '🙈', name: 'see-no-evil monkey', category: 'smileys' },
            { emoji: '🙉', name: 'hear-no-evil monkey', category: 'smileys' },
            { emoji: '🙊', name: 'speak-no-evil monkey', category: 'smileys' },
            { emoji: '💋', name: 'kiss mark', category: 'smileys' },
            { emoji: '💌', name: 'love letter', category: 'smileys' },
            { emoji: '💘', name: 'heart with arrow', category: 'smileys' },
            { emoji: '💝', name: 'heart with ribbon', category: 'smileys' },
            { emoji: '💖', name: 'sparkling heart', category: 'smileys' },
            { emoji: '💗', name: 'growing heart', category: 'smileys' },
            { emoji: '💓', name: 'beating heart', category: 'smileys' },
            { emoji: '💞', name: 'revolving hearts', category: 'smileys' },
            { emoji: '💕', name: 'two hearts', category: 'smileys' },
            { emoji: '💟', name: 'heart decoration', category: 'smileys' },
            { emoji: '❣️', name: 'heart exclamation', category: 'smileys' },
            { emoji: '💔', name: 'broken heart', category: 'smileys' },
            { emoji: '❤️', name: 'red heart', category: 'smileys' },
            { emoji: '🧡', name: 'orange heart', category: 'smileys' },
            { emoji: '💛', name: 'yellow heart', category: 'smileys' },
            { emoji: '💚', name: 'green heart', category: 'smileys' },
            { emoji: '💙', name: 'blue heart', category: 'smileys' },
            { emoji: '💜', name: 'purple heart', category: 'smileys' },
            { emoji: '🤎', name: 'brown heart', category: 'smileys' },
            { emoji: '🖤', name: 'black heart', category: 'smileys' },
            { emoji: '🤍', name: 'white heart', category: 'smileys' },
            { emoji: '💯', name: 'hundred points', category: 'smileys' },
            { emoji: '💢', name: 'anger symbol', category: 'smileys' },
            { emoji: '💥', name: 'collision', category: 'smileys' },
            { emoji: '💫', name: 'dizzy', category: 'smileys' },
            { emoji: '💦', name: 'sweat droplets', category: 'smileys' },
            { emoji: '💨', name: 'dashing away', category: 'smileys' },
            { emoji: '🕳️', name: 'hole', category: 'smileys' },
            { emoji: '💣', name: 'bomb', category: 'smileys' },
            { emoji: '💬', name: 'speech balloon', category: 'smileys' },
            { emoji: '👁️‍🗨️', name: 'eye in speech bubble', category: 'smileys' },
            { emoji: '🗨️', name: 'left speech bubble', category: 'smileys' },
            { emoji: '🗯️', name: 'right anger bubble', category: 'smileys' },
            { emoji: '💭', name: 'thought balloon', category: 'smileys' },
            { emoji: '💤', name: 'zzz', category: 'smileys' }
        ];
    }
    
    createPickerElement() {
        this.pickerElement = document.createElement('div');
        this.pickerElement.className = 'emoji-picker';
        this.pickerElement.style.display = 'none';
        this.pickerElement.style.position = this.options.position;
        this.pickerElement.style.zIndex = this.options.zIndex;
        this.pickerElement.style.width = this.options.pickerWidth;
        this.pickerElement.style.height = this.options.pickerHeight;
        this.pickerElement.style.backgroundColor = this.options.theme === 'dark' ? '#2d2d2d' : '#ffffff';
        this.pickerElement.style.borderRadius = '8px';
        this.pickerElement.style.boxShadow = '0 5px 15px rgba(0, 0, 0, 0.2)';
        this.pickerElement.style.overflow = 'hidden';
        
        // Create tabs for categories
        const tabsContainer = document.createElement('div');
        tabsContainer.style.display = 'flex';
        tabsContainer.style.borderBottom = `1px solid ${this.options.theme === 'dark' ? '#444' : '#eee'}`;
        
        this.options.emojiCategories.forEach(category => {
            const tab = document.createElement('button');
            tab.textContent = this.getCategoryName(category);
            tab.style.flex = '1';
            tab.style.padding = '10px';
            tab.style.border = 'none';
            tab.style.background = 'none';
            tab.style.cursor = 'pointer';
            tab.style.fontSize = '12px';
            tab.style.color = this.options.theme === 'dark' ? '#fff' : '#333';
            
            tab.addEventListener('click', () => {
                this.showCategory(category);
                tabsContainer.querySelectorAll('button').forEach(btn => {
                    btn.style.fontWeight = 'normal';
                });
                tab.style.fontWeight = 'bold';
            });
            
            tabsContainer.appendChild(tab);
        });
        
        this.pickerElement.appendChild(tabsContainer);
        
        // Create emoji container
        this.emojiContainer = document.createElement('div');
        this.emojiContainer.style.height = 'calc(100% - 40px)';
        this.emojiContainer.style.overflowY = 'auto';
        this.emojiContainer.style.padding = '10px';
        this.emojiContainer.style.display = 'grid';
        this.emojiContainer.style.gridTemplateColumns = `repeat(${this.options.emojiPerRow}, 1fr)`;
        this.emojiContainer.style.gap = '5px';
        
        this.pickerElement.appendChild(this.emojiContainer);
        
        // Add to DOM
        this.options.rootElement.appendChild(this.pickerElement);
        
        // Show first category by default
        this.showCategory(this.options.emojiCategories[0]);
    }
    
    getCategoryName(category) {
        const names = {
            'smileys': '😀',
            'people': '🧑',
            'nature': '🐻',
            'food': '🍎',
            'activities': '⚽',
            'travel': '🚗',
            'objects': '💡',
            'symbols': '❤️',
            'flags': '🏳️'
        };
        
        return names[category] || category;
    }
    
    showCategory(category) {
        this.emojiContainer.innerHTML = '';
        
        const emojis = this.emojiData.filter(e => e.category === category);
        
        emojis.forEach(emoji => {
            const emojiElement = document.createElement('button');
            emojiElement.textContent = emoji.emoji;
            emojiElement.style.fontSize = this.options.emojiSize;
            emojiElement.style.background = 'none';
            emojiElement.style.border = 'none';
            emojiElement.style.cursor = 'pointer';
            emojiElement.style.padding = '5px';
            emojiElement.style.borderRadius = '4px';
            emojiElement.title = emoji.name;
            
            emojiElement.addEventListener('mouseenter', () => {
                emojiElement.style.backgroundColor = this.options.theme === 'dark' ? '#444' : '#eee';
            });
            
            emojiElement.addEventListener('mouseleave', () => {
                emojiElement.style.backgroundColor = 'transparent';
            });
            
            emojiElement.addEventListener('click', () => {
                this.options.onEmojiSelect(emoji.emoji);
                this.hide();
            });
            
            this.emojiContainer.appendChild(emojiElement);
        });
    }
    
    toggle(x, y) {
        if (this.pickerVisible) {
            this.hide();
        } else {
            this.show(x, y);
        }
    }
    
    show(x, y) {
        this.pickerElement.style.display = 'block';
        this.pickerElement.style.left = `${x}px`;
        this.pickerElement.style.top = `${y}px`;
        this.pickerVisible = true;
        
        // Close picker when clicking outside
        this.outsideClickHandler = (e) => {
            if (!this.pickerElement.contains(e.target)) {
                this.hide();
            }
        };
        
        document.addEventListener('mousedown', this.outsideClickHandler);
    }
    
    hide() {
        this.pickerElement.style.display = 'none';
        this.pickerVisible = false;
        document.removeEventListener('mousedown', this.outsideClickHandler);
    }
}