document.addEventListener('DOMContentLoaded', function() {
  // Objeto com todos os distritos por província
  const distritosPorProvincia = {
    // Sul
    'Maputo Cidade': ['KaMphumo', 'Nlhamankulu', 'KaMaxakeni', 'KaMavota', 'KaMubukwana', 'KaTembe', 'KaNyaka'],
    'Maputo Província': ['Boane', 'Magude', 'Manhiça', 'Marracuene', 'Matutuine', 'Moamba', 'Namaacha'],
    'Gaza': ['Bilene', 'Chibuto', 'Chicualacuala', 'Chigubo', 'Chókwè', 'Guijá', 'Mabalane', 'Manjacaze', 'Massangena', 'Massingir', 'Xai-Xai'],
    'Inhambane': ['Funhalouro', 'Govuro', 'Homoine', 'Inharrime', 'Inhassoro', 'Jangamo', 'Mabote', 'Massinga', 'Morrumbene', 'Panda', 'Vilankulo', 'Zavala'],
    
    // Centro
    'Sofala': ['Beira', 'Búzi', 'Caia', 'Chemba', 'Cheringoma', 'Chibabava', 'Dondo', 'Gorongosa', 'Machanga', 'Maringué', 'Marromeu', 'Muanza', 'Nhamatanda'],
    'Manica': ['Bárue', 'Gondola', 'Guro', 'Machaze', 'Macossa', 'Manica', 'Mossurize', 'Sussundenga', 'Tambara', 'Vanduzi'],
    'Tete': ['Angónia', 'Cahora-Bassa', 'Changara', 'Chifunde', 'Chiuta', 'Macanga', 'Magoé', 'Marávia', 'Moatize', 'Mutarara', 'Tete', 'Zumbo'],
    'Zambézia': ['Alto Molócue', 'Chinde', 'Gilé', 'Gurué', 'Ile', 'Inhassunge', 'Luabo', 'Lugela', 'Maganja da Costa', 'Milange', 'Mocuba', 'Mopeia', 'Morrumbala', 'Namacurra', 'Namarroi', 'Nicoadala', 'Pebane', 'Quelimane'],
    
    // Norte
    'Nampula': ['Angoche', 'Eráti', 'Ilha de Moçambique', 'Lalaua', 'Larde', 'Liúpo', 'Malema', 'Meconta', 'Mecubúri', 'Memba', 'Mogincual', 'Mogovolas', 'Moma', 'Monapo', 'Mossuril', 'Muecate', 'Murrupula', 'Nacala-a-Velha', 'Nacala-Porto', 'Nampula', 'Rapale', 'Ribáuè'],
    'Cabo Delgado': ['Ancuabe', 'Balama', 'Chiúre', 'Ibo', 'Macomia', 'Mecúfi', 'Meluco', 'Mocímboa da Praia', 'Montepuez', 'Mueda', 'Muidumbe', 'Namuno', 'Nangade', 'Palma', 'Pemba', 'Quissanga'],
    'Niassa': ['Cuamba', 'Lago', 'Lichinga', 'Majune', 'Mandimba', 'Marrupa', 'Maúa', 'Mavago', 'Mecanhelas', 'Mecula', 'Metarica', 'Muembe', 'Ngauma', 'Nipepe', 'Sanga']
  };

  // Objeto com todos os bairros por distrito
  const bairrosPorDistrito = {
    // Maputo Cidade
    'KaMphumo': ['Central A', 'Central B', 'Central C', 'Sommerschield', 'Polana', 'Coop', 'Alto Maé'],
    'Nlhamankulu': ['Alto Maé', 'Malhangalene', 'Coop', 'Xipamanine', 'Minkadjuine', 'Chamanculo', 'Museu'],
    'KaMaxakeni': ['Costa do Sol', 'Triunfo', 'Jardim', 'Feriassoro e Brito', 'Milagre', 'Polana Caniço', 'Sommerschield'],
    'KaMavota': ['Mavalane', 'FPLM', 'Laulane', '3 de Fevereiro', 'Mahotas', 'Zimpeto', 'Albazine', 'George Dimitrov'],
    'KaMubukwana': ['Magoanine', 'Jardim', 'George Dimitrov', 'Inhagoia', 'Munhava', 'Chamanculo', 'Maxaquene'],
    'KaTembe': ['Tembe', 'Incassane', 'Guachene', 'Necasse', 'Mazivila', 'Ncumbe'],
    'KaNyaka': ['Inguide', 'Ribjene', 'Nhaquene', 'Tequesse', 'Chale'],
    
    // Maputo Província
    'Boane': ['Boane Sede', 'Matsinho', 'Messano', 'Tihovene', 'Matsavana'],
    'Magude': ['Magude Sede', 'Mahel', 'Mapulanguene', 'Motaze', 'Panjane'],
    'Manhiça': ['Manhiça Sede', 'Calanga', 'Ilha Josina Machel', 'Maluana', 'Xinavane'],
    'Marracuene': ['Marracuene Sede', 'Machubo', 'Muntanhane', 'Nhongonhane', 'Chiluane'],
    'Matutuine': ['Bela Vista', 'Catuane', 'Zitundo', 'Mazivila', 'Nalazi'],
    'Moamba': ['Moamba Sede', 'Pessene', 'Sabie', 'Lebelene', 'Namaacha'],
    'Namaacha': ['Namaacha Sede', 'Changalane', 'Lumbo', 'Mahanhane', 'Matsapha'],
    
    // Gaza (exemplo)
    'Xai-Xai': ['Xai-Xai Sede', 'Chongoene', 'Praia do Xai-Xai', 'Zongoene', 'Chidenguele'],
    'Chókwè': ['Chókwè Sede', 'Lionde', 'Macarretane', 'Xilembene', 'Guijá'],
    
    // Inhambane (exemplo)
    'Vilankulo': ['Vilankulo Sede', 'Bazaruto', 'Mucovo', 'Pambarra', 'Chicomo'],
    'Inharrime': ['Inharrime Sede', 'Nhamacoa', 'Mocumbi', 'Zimane', 'Panda'],
    
    // Sofala (exemplo)
    'Beira': ['Macuti', 'Munhava', 'Matacuane', 'Pontagêa', 'Esturro', 'Maquinino', 'Inhamízua'],
    'Dondo': ['Dondo Sede', 'Mafambisse', 'Nhampoca', 'Bandua', 'Guara-Guara'],
    
    // Manica (exemplo)
    'Manica': ['Manica Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Chimoio': ['Chimoio Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    
    // Tete (exemplo)
    'Tete': ['Tete Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Moatize': ['Moatize Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    
    // Zambézia (exemplo)
    'Quelimane': ['Quelimane Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Mocuba': ['Mocuba Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    
    // Nampula (exemplo)
    'Nampula': ['Nampula Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Nacala-Porto': ['Nacala-Porto Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    
    // Cabo Delgado (exemplo)
    'Pemba': ['Pemba Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Montepuez': ['Montepuez Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    
    // Niassa (exemplo)
    'Lichinga': ['Lichinga Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Cuamba': ['Cuamba Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha']
  };

  // Função para mostrar distritos
  function mostrarDistritos(provincia) {
    const distritoContainer = document.getElementById('distrito-container');
    const distritoSelect = document.getElementById('distrito');
    
    distritoSelect.innerHTML = '<option value="">Selecione o Distrito</option>';
    
    if (!provincia) {
      distritoContainer.classList.remove('active');
      document.getElementById('bairro-container').innerHTML = '';
      document.getElementById('bairro-container').classList.remove('active');
      document.getElementById('endereco-detalhes').style.display = 'none';
      return;
    }
    
    distritoContainer.classList.add('active');
    
    if (distritosPorProvincia[provincia]) {
      distritosPorProvincia[provincia].forEach(distrito => {
        const option = document.createElement('option');
        option.value = distrito;
        option.textContent = distrito;
        distritoSelect.appendChild(option);
      });
    }
  }

  // Função para mostrar bairros
  function mostrarBairros(distrito) {
    const bairroContainer = document.getElementById('bairro-container');
    const bairroSelect = document.getElementById('bairro');
    
    bairroSelect.innerHTML = '<option value="">Selecione o Bairro</option>';
    
    if (!distrito) {
      bairroContainer.classList.remove('active');
      document.getElementById('endereco-detalhes').style.display = 'none';
      return;
    }
    
    bairroContainer.classList.add('active');
    
    if (bairrosPorDistrito[distrito]) {
      bairrosPorDistrito[distrito].forEach(bairro => {
        const option = document.createElement('option');
        option.value = bairro;
        option.textContent = bairro;
        bairroSelect.appendChild(option);
      });
      
      // Mostrar campos de endereço detalhado quando um bairro for selecionado
      document.getElementById('endereco-detalhes').style.display = 'block';
    }
  }

  // Verificar disponibilidade de username
  const usernameInput = document.getElementById('username');
  if (usernameInput) {
    usernameInput.addEventListener('blur', function() {
      const username = this.value.trim();
      if (username.length < 3) {
        document.getElementById('username-availability').textContent = 'Mínimo 3 caracteres';
        return;
      }
      
      // Simulação de verificação - substituir por chamada AJAX real
      setTimeout(() => {
        const available = Math.random() > 0.5;
        const availabilityEl = document.getElementById('username-availability');
        availabilityEl.textContent = available ? 'Disponível' : 'Indisponível';
        availabilityEl.style.color = available ? 'green' : 'red';
      }, 500);
    });
  }
  
  // Verificar disponibilidade de email
  const emailInput = document.getElementById('email');
  if (emailInput) {
    emailInput.addEventListener('blur', function() {
      const email = this.value.trim();
      if (!email.includes('@')) {
        document.getElementById('email-availability').textContent = 'E-mail inválido';
        return;
      }
      
      // Simulação de verificação - substituir por chamada AJAX real
      setTimeout(() => {
        const available = Math.random() > 0.5;
        const availabilityEl = document.getElementById('email-availability');
        availabilityEl.textContent = available ? 'Disponível' : 'Indisponível';
        availabilityEl.style.color = available ? 'green' : 'red';
      }, 500);
    });
  }
  
  // Mostrar/ocultar senha
  document.querySelectorAll('.toggle-password').forEach(button => {
    button.addEventListener('click', function() {
      const input = this.parentElement.querySelector('input');
      const icon = this.querySelector('i');
      
      if (input.type === 'password') {
        input.type = 'text';
        icon.classList.remove('fa-eye');
        icon.classList.add('fa-eye-slash');
      } else {
        input.type = 'password';
        icon.classList.remove('fa-eye-slash');
        icon.classList.add('fa-eye');
      }
    });
  });
  
  // Validar força da senha
  const passwordInput = document.getElementById('senha');
  if (passwordInput) {
    passwordInput.addEventListener('input', function() {
      const password = this.value;
      const strengthText = document.getElementById('password-strength-text');
      const strengthBar = document.querySelector('.strength-bar');
      
      let strength = 0;
      
      if (password.length >= 8) strength += 1;
      if (/[a-z]/.test(password) && /[A-Z]/.test(password)) strength += 1;
      if (/\d/.test(password)) strength += 1;
      if (/[^a-zA-Z0-9]/.test(password)) strength += 1;
      
      strengthBar.parentElement.className = `password-strength strength-${strength}`;
      
      switch(strength) {
        case 0: strengthText.textContent = 'Muito fraca'; strengthText.style.color = 'red'; break;
        case 1: strengthText.textContent = 'Fraca'; strengthText.style.color = 'orangered'; break;
        case 2: strengthText.textContent = 'Moderada'; strengthText.style.color = 'orange'; break;
        case 3: strengthText.textContent = 'Forte'; strengthText.style.color = 'green'; break;
        case 4: strengthText.textContent = 'Muito forte'; strengthText.style.color = 'darkgreen'; break;
      }
    });
  }
  
  // Verificar correspondência de senhas
  const confirmPasswordInput = document.getElementById('confirmar_senha');
  if (confirmPasswordInput) {
    confirmPasswordInput.addEventListener('input', function() {
      const password = passwordInput.value;
      const confirmPassword = this.value;
      const matchText = document.getElementById('password-match');
      
      if (confirmPassword.length === 0) {
        matchText.textContent = '';
        return;
      }
      
      if (password === confirmPassword) {
        matchText.textContent = 'Senhas coincidem';
        matchText.style.color = 'green';
      } else {
        matchText.textContent = 'Senhas não coincidem';
        matchText.style.color = 'red';
      }
    });
  }
  
  // Carregar províncias quando Moçambique for selecionado
  const paisSelect = document.getElementById('pais');
  if (paisSelect) {
    paisSelect.addEventListener('change', function() {
      const provinciaContainer = document.getElementById('provincia-container');
      
      if (this.value === 'Moçambique') {
        provinciaContainer.innerHTML = `
          <label for="provincia">Província *</label>
          <select id="provincia" name="provincia" required>
            <option value="">Selecione a Província</option>
            <optgroup label="Sul">
              <option value="Maputo Cidade">Maputo Cidade</option>
              <option value="Maputo Província">Maputo Província</option>
              <option value="Gaza">Gaza</option>
              <option value="Inhambane">Inhambane</option>
            </optgroup>
            <optgroup label="Centro">
              <option value="Sofala">Sofala</option>
              <option value="Manica">Manica</option>
              <option value="Tete">Tete</option>
              <option value="Zambézia">Zambézia</option>
            </optgroup>
            <optgroup label="Norte">
              <option value="Nampula">Nampula</option>
              <option value="Cabo Delgado">Cabo Delgado</option>
              <option value="Niassa">Niassa</option>
            </optgroup>
          </select>
        `;
        provinciaContainer.classList.add('active');
        
        // Adicionar listener para distritos
        document.getElementById('provincia').addEventListener('change', function() {
          mostrarDistritos(this.value);
          
          // Adicionar listener para bairros
          document.getElementById('distrito').addEventListener('change', function() {
            mostrarBairros(this.value);
          });
        });
      } else {
        provinciaContainer.innerHTML = '';
        provinciaContainer.classList.remove('active');
        document.getElementById('distrito-container').innerHTML = '';
        document.getElementById('distrito-container').classList.remove('active');
        document.getElementById('bairro-container').innerHTML = '';
        document.getElementById('bairro-container').classList.remove('active');
        document.getElementById('endereco-detalhes').style.display = 'none';
      }
    });
  }
});