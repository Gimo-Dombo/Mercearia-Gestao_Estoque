// Efeito de confete
function createConfetti() {
  const colors = ['#6c5ce7', '#00cec9', '#00b894', '#0984e3', '#fdcb6e', '#d63031'];
  const confettiContainer = document.createElement('div');
  confettiContainer.className = 'confetti';
  
  for (let i = 0; i < 100; i++) {
    const confetti = document.createElement('div');
    confetti.className = 'confetti-piece';
    confetti.style.left = Math.random() * 100 + 'vw';
    confetti.style.top = -10 + 'px';
    confetti.style.backgroundColor = colors[Math.floor(Math.random() * colors.length)];
    confetti.style.animationDelay = Math.random() * 2 + 's';
    confetti.style.width = Math.random() * 10 + 5 + 'px';
    confetti.style.height = Math.random() * 10 + 5 + 'px';
    confetti.style.borderRadius = Math.random() > 0.5 ? '50%' : '0';
    confettiContainer.appendChild(confetti);
  }
  
  document.body.appendChild(confettiContainer);
  
  setTimeout(() => {
    confettiContainer.remove();
  }, 3000);
}

// Ativar confete em ações de sucesso
document.querySelectorAll('.btn-primary').forEach(btn => {
  btn.addEventListener('click', function(e) {
    if (!this.classList.contains('no-confetti')) {
      createConfetti();
    }
  });
});

// Efeito de onda nos botões
document.querySelectorAll('.btn').forEach(btn => {
  btn.addEventListener('click', function(e) {
    const x = e.clientX - e.target.getBoundingClientRect().left;
    const y = e.clientY - e.target.getBoundingClientRect().top;
    
    const wave = document.createElement('span');
    wave.className = 'wave';
    wave.style.left = x + 'px';
    wave.style.top = y + 'px';
    
    this.appendChild(wave);
    
    setTimeout(() => {
      wave.remove();
    }, 1000);
  });
});

// Efeito de digitação nos títulos
function initTypingEffect() {
  const typingElements = document.querySelectorAll('.typing-effect');
  
  typingElements.forEach(el => {
    const text = el.textContent;
    el.textContent = '';
    el.style.width = '0';
    el.style.borderRight = '3px solid ' + getComputedStyle(el).color;
    
    setTimeout(() => {
      el.textContent = text;
      el.style.animation = 'typing 2s steps(40, end), blink-caret 0.75s step-end infinite';
    }, 500);
  });
}

// Inicializar quando o DOM estiver pronto
document.addEventListener('DOMContentLoaded', function() {
  initTypingEffect();
  
  // Efeito hover 3D nos cards
  document.querySelectorAll('.detalhe-card').forEach(card => {
    card.addEventListener('mousemove', function(e) {
      const xAxis = (window.innerWidth / 2 - e.pageX) / 15;
      const yAxis = (window.innerHeight / 2 - e.pageY) / 15;
      this.style.transform = `rotateY(${xAxis}deg) rotateX(${yAxis}deg)`;
    });
    
    card.addEventListener('mouseenter', function() {
      this.style.transition = 'none';
    });
    
    card.addEventListener('mouseleave', function() {
      this.style.transition = 'transform 0.5s ease';
      this.style.transform = 'rotateY(0) rotateX(0)';
    });
  });
});