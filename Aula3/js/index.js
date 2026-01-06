document.addEventListener('DOMContentLoaded', function() {
  // Animações ao rolar a página
  const animateOnScroll = () => {
    const elements = document.querySelectorAll('.card, .recent-sales');
    
    elements.forEach(element => {
      const elementPosition = element.getBoundingClientRect().top;
      const screenPosition = window.innerHeight / 1.3;
      
      if (elementPosition < screenPosition) {
        element.style.opacity = '1';
        element.style.transform = 'translateY(0)';
      }
    });
  };
  
  // Inicializa elementos com opacidade 0 para animação
  const initAnimations = () => {
    const elements = document.querySelectorAll('.card, .recent-sales');
    elements.forEach((el, index) => {
      el.style.opacity = '0';
      el.style.transform = 'translateY(20px)';
      el.style.transition = `all 0.5s ease ${index * 0.1}s`;
    });
    
    // Dispara animação após pequeno delay
    setTimeout(() => {
      animateOnScroll();
    }, 100);
  };
  
  // Menu responsivo
  const setupMobileMenu = () => {
    const menuToggle = document.querySelector('.menu-toggle');
    const navMenu = document.querySelector('.nav-menu');
    
    if (menuToggle && navMenu) {
      menuToggle.addEventListener('click', () => {
        navMenu.classList.toggle('active');
        menuToggle.classList.toggle('active');
      });
    }
  };
  
  // Cards interativos
  const setupCards = () => {
    const cards = document.querySelectorAll('.card');
    cards.forEach(card => {
      card.addEventListener('click', () => {
        // Adiciona efeito de clique
        card.style.transform = 'scale(0.98)';
        setTimeout(() => {
          card.style.transform = '';
        }, 200);
        
        // Aqui você pode adicionar ação ao clicar no card
        console.log(`Card ${card.querySelector('h3').textContent} clicado`);
        // Você pode redirecionar ou abrir um modal, por exemplo
        // window.location.href = 'link_para_acao.html';
        // Ou, se for um card de vendas, você pode abrir detalhes da venda  
        // window.location.href = `detalhes_venda.php?id=${card.dataset.id}`;
        // Ou qualquer outra ação que desejar   
        // Exemplo: abrir detalhes da venda
        // window.location.href = `detalhes_venda.php?id=${card.dataset.id}`;   
        });
      card.addEventListener('mouseenter', () => {   
        // Efeito de hover
        card.style.boxShadow = '0 4px 20px rgba(0,0, 0, 0.1)';
        });
      card.addEventListener('mouseleave', () => {   
        // Remove efeito de hover
        card.style.boxShadow = '';  
        }   
        }); 
    };  
        // Por exemplo, abrir um modal com mais informações
      });
    });
  };

   card.addEventListener('mouseenter', () => {   
        // Efeito de hover
        card.style.boxShadow = '0 4px 20px rgba(0,0, 0, 0.1)';
        });
      card.addEventListener('mouseleave', () => {   
        // Remove efeito de hover
        card.style.boxShadow = '';  
        }   
        }); 
    };
  
  // Botões de ação
  const setupButtons = () => {
    const buttons = document.querySelectorAll('.btn');
    buttons.forEach(button => {
      button.addEventListener('click', function(e) {
        // Efeito de onda
        const x = e.clientX - e.target.getBoundingClientRect().left;
        const y = e.clientY - e.target.getBoundingClientRect().top;
        const ripple = document.createElement('span');
        ripple.classList.add('ripple');
        ripple.style.left = `${x}px`;
        ripple.style.top = `${y}px`;
        this.appendChild(ripple);
        
        setTimeout(() => {
          ripple.remove();
        }, 1000);
        
        // Aqui você pode adicionar ações específicas para cada botão
        console.log(`Botão ${this.textContent.trim()} clicado`);
      });
    });
  };
  
  // Inicializa tudo
  initAnimations();
  setupMobileMenu();
  setupCards();
  setupButtons();
  
  // Adiciona listener para animação ao rolar
  window.addEventListener('scroll', animateOnScroll);
  
  // Adiciona estilo para o efeito ripple
  const style = document.createElement('style');
  style.textContent = `
    .ripple {
      position: absolute;
      background: rgba(255, 255, 255, 0.4);
      border-radius: 50%;
      transform: scale(0);
      animation: ripple 0.6s linear;
      pointer-events: none;
    }
    
    @keyframes ripple {
      to {
        transform: scale(4);
        opacity: 0;
      }
    }
  `;
  document.head.appendChild(style);
});