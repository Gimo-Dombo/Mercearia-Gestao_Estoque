document.addEventListener('DOMContentLoaded', function() {
  // Validação do formulário de usuário
  const userForm = document.getElementById('user-settings');
  if (userForm) {
    userForm.addEventListener('submit', function(e) {
      e.preventDefault();
      
      const newPassword = document.getElementById('new-password').value;
      const confirmPassword = document.getElementById('confirm-password').value;
      
      if (newPassword && newPassword !== confirmPassword) {
        alert('As senhas não coincidem!');
        return;
      }
      
      // Simulação de salvamento
      setTimeout(() => {
        alert('Configurações do usuário salvas com sucesso!');
      }, 1000);
    });
  }
  
  // Validação do formulário da loja
  const storeForm = document.getElementById('store-settings');
  if (storeForm) {
    storeForm.addEventListener('submit', function(e) {
      e.preventDefault();
      
      // Simulação de salvamento
      setTimeout(() => {
        alert('Configurações da mercearia salvas com sucesso!');
      }, 1000);
    });
  }
  
  // Botão de reiniciar sistema
  const resetBtn = document.getElementById('reset-system');
  if (resetBtn) {
    resetBtn.addEventListener('click', function() {
      if (confirm('Tem certeza que deseja reiniciar o sistema? Todos os dados serão perdidos!')) {
        // Simulação de reset
        setTimeout(() => {
          alert('Sistema reiniciado com sucesso!');
        }, 1500);
      }
    });
  }
  
  // Botões de exportar/importar
  document.getElementById('export-data').addEventListener('click', function() {
    alert('Dados exportados com sucesso!');
  });
  
  document.getElementById('import-data').addEventListener('click', function() {
    alert('Selecione o arquivo para importar os dados.');
  });
});