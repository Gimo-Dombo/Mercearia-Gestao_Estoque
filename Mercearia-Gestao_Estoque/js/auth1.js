document.addEventListener('DOMContentLoaded', function() {
  // Verificar disponibilidade de username
  const usernameInput = document.getElementById('username');
  if (usernameInput) {
    usernameInput.addEventListener('blur', function() {
      const username = this.value.trim();
      if (username.length < 3) {
        document.getElementById('username-availability').textContent = 'Mínimo 3 caracteres';
        return;
      }
      
      // Simulação de verificação (substituir por chamada AJAX real)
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
      
      // Simulação de verificação (substituir por chamada AJAX real)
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
      
      // Verificar comprimento
      if (password.length >= 8) strength += 1;
      
      // Verificar letras maiúsculas e minúsculas
      if (/[a-z]/.test(password) && /[A-Z]/.test(password)) strength += 1;
      
      // Verificar números
      if (/\d/.test(password)) strength += 1;
      
      // Verificar caracteres especiais
      if (/[^a-zA-Z0-9]/.test(password)) strength += 1;
      
      // Atualizar UI
      strengthBar.parentElement.className = `password-strength strength-${strength}`;
      
      switch(strength) {
        case 0:
          strengthText.textContent = 'Muito fraca';
          strengthText.style.color = 'red';
          break;
        case 1:
          strengthText.textContent = 'Fraca';
          strengthText.style.color = 'orangered';
          break;
        case 2:
          strengthText.textContent = 'Moderada';
          strengthText.style.color = 'orange';
          break;
        case 3:
          strengthText.textContent = 'Forte';
          strengthText.style.color = 'green';
          break;
        case 4:
          strengthText.textContent = 'Muito forte';
          strengthText.style.color = 'darkgreen';
          break;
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
          const distritoContainer = document.getElementById('distrito-container');
          distritoContainer.innerHTML = `
            <label for="distrito">Distrito *</label>
            <select id="distrito" name="distrito" required>
            <optgroup label ="Maputo Cidade">
              <option value="">Selecione o Distrito</option>
              <option value="KaMphumo">KaMphumo</option>
              <option value="Nlhamankulu">Nlhamankulu</option>
              <option value="KaMaxakeni">KaMaxakeni</option>
              <option value="KaMavota">KaMavota</option>
              <option value="KaMubukwana">KaMubukwana</option>
              <option value="KaTembe">KaTembe</option>
              <option value="KaNyaka">KaNyaka</option>
              </optgroup>

              <optgroup label ="Maputo Provincia">
              <option value="">Selecione o Distrito</option>
              <option value="Boane">Boane</option>
              <option value="Magude">Magude</option>
              <option value="Manhiça">Manhiça</option>
              <option value="Marracuene>Marracuene</option>
              <option value="Matutuine">Matutuine</option>
              <option value="Moamba">Moamba</option>
              <option value="Namaacha">Namaacha</option>
              </optgroup>

                <optgroup label ="Gaza">
              <option value="">Selecione o Distrito</option>
              <option value="Bilene">Bilene</option>
              <option value="Chibuto">Chibuto</option>
              <option value="Chicualacuala">Chicualacuala</option>
              <option value="Chigubo">Chigubo</option>
              <option value="Chókwè">Chókwè</option>
              <option value="Guijá">Guijá</option>
              <option value="Mabalane">Mabalane</option>
              <option value="Manjacaze">Manjacaze</option>
              <option value="Massangena">Massangena</option>
              <option value="Massingir">Massingir</option>
              <option value="Xai-Xai">Xai-Xai</option>
              </optgroup>

                <optgroup label ="Inhambane">
              <option value="">Selecione o Distrito</option>
              <option value="Funhalouro">Funhalouro</option>
              <option value="Govuro">Govuro</option>
              <option value="Homoine">Chicualacuala</option>
              <option value="Inharrime">Chigubo</option>
              <option value="Inhassoro">Inhassoro</option>
              <option value="Jangamo">Jangamo</option>
              <option value="Mabote">Mabote</option>
              <option value="Massinga">Massinga</option>
              <option value="Morrumbene">Morrumbene</option>
              <option value="Panda">Panda</option>
              <option value="Vilankulo">Vilankulo</option>
              <option value="Zavala">Zavala</option>
              </optgroup>

              <optgroup label ="Sofala">
              <option value="">Selecione o Distrito</option>
              <option value="Beira">Beira</option>
              <option value="Búzi">Búzi</option>
              <option value="Caia">Caia</option>
              <option value="Chemba">Chemba</option>
              <option value="Cheringoma">Cheringoma</option>
              <option value="Chibabava">Chibabava</option>
              <option value="Dondo">Dondo</option>
              <option value="Gorongosa">Gorongosa</option>
              <option value="Machanga">Machanga</option>
              <option value="Maringué">Maringué</option>
              <option value="Marromeu">Marromeu</option>
              <option value="Muanza">Muanza</option>
               <option value="Nhamatanda">Nhamatanda</option>
              </optgroup>

                <optgroup label ="Manica">
              <option value="">Selecione o Distrito</option>
              <option value="Bárue">Bárue</option>
              <option value="Gondola">Gondola</option>
              <option value="Guro">Guro</option>
              <option value="Machaze">Machaze</option>
              <option value="Macossa">Macossa</option>
              <option value="Manica">Manica</option>
              <option value="Mossurize">Mossurize</option>
              <option value="Sussundenga">Sussundenga</option>
              <option value="Tambara">Tambara</option>
              <option value="Vanduzi">Vanduzi</option>
              </optgroup>

                <optgroup label ="Tete">
              <option value="">Selecione o Distrito</option>
              <option value="Angónia">Angónia</option>
              <option value="Cahora-Bassa">Cahora-Bassa</option>
              <option value="Changara">Changara</option>
              <option value="Chifunde">Chifunde</option>
              <option value="Chiuta">Chiuta</option>
              <option value="Macanga">Macanga</option>
              <option value="Magoé">Magoé</option>
              <option value="Marávia">Marávia</option>
              <option value="Moatize">Moatize</option>
              <option value="Mutarara">Mutarara</option>
              <option value="Tete">Tete</option>
              <option value="Zumbo">Zumbo</option>
               <option value="Nhamatanda">Nhamatanda</option>
              </optgroup>

               <optgroup label ="Zambézia">
              <option value="">Selecione o Distrito</option>
              <option value="Alto Molócue">Alto Molócue</option>
              <option value="Chinde">Chinde</option>
              <option value="Gilé">CGilé</option>
              <option value="Gurué">Gurué</option>
              <option value="Ile">Ile</option>
              <option value="Inhassunge">Inhassunge</option>
              <option value="Luabo">Luabo</option>
              <option value="Lugela">Lugela</option>
              <option value="Maganja da Costa">Maganja da Costa</option>
              <option value="Milange">Milange</option>
              <option value="Mocuba">Mocuba</option>
              <option value="Mopeia">Mopeia</option>
              <option value="Morrumbala">Morrumbala</option>
              <option value="Namacurra">Namacurra</option>
              <option value="Namarroi">Namarroi</option>
              <option value="Nicoadala">Nicoadala</option>
              <option value="Pebane">Pebane</option>  
             <option value="Quelimane">Quelimane</option>
              </optgroup>

                <optgroup label ="Nampula">
              <option value="">Selecione o Distrito</option>
              <option value="Angoche">Angoche</option>
              <option value="Eráti">Eráti</option>
              <option value="Ilha de Moçambique">Ilha de Moçambique</option>
              <option value="Lalaua">Lalaua</option>
              <option value="Larde">Larde</option>
              <option value="Liúpo">Liúpo</option>
              <option value="Malema">Malema</option>
              <option value="Meconta">Meconta</option>
              <option value="Mecubúri">Mecubúri</option>
              <option value="Memba">Memba</option>
              <option value="Mogincual">Mogincual</option>
              <option value="Mogovolas">Mogovolas</option>
              <option value="Moma">Moma</option>
              <option value="Monapo">Monapo</option>
              <option value="Mossuril">Mossuril</option>
              <option value="Muecate">Muecate</option>
              <option value="Murrupula">Murrupula</option>  
             <option value="Nacala-a-Velha">Nacala-a-Velha</option>
             <option value="Nacala-Porto">Nacala-Porto</option>
             <option value="Nampula">Nampula</option>
             <option value="Rapale">Rapale</option>
             <option value="Ribáuè">Ribáuè</option>
              </optgroup>

                   <optgroup label ="Cabo Delgado">
              <option value="">Selecione o Distrito</option>
              <option value="Ancuabe">Ancuabe</option>
              <option value="Balama">Balama</option>
              <option value="Chiúre">Chiúre</option>
              <option value="Ibo">Ibo</option>
              <option value="Macomia">Macomia</option>
              <option value="Mecúfi">Mecúfi</option>
              <option value="Meluco">Meluco</option>
              <option value="Mocímboa da Praia">Mocímboa da Praia</option>
              <option value="Montepuez">Montepuez</option>
              <option value="Mueda">Mueda</option>
              <option value="Muidumbe">Muidumbe</option>
              <option value="Namuno">Namuno</option>
              <option value="Nangade">Nangade</option>
              <option value="Palma">Palma</option>
              <option value="Pemba">Pemba</option>
              <option value="Quissanga">Quissanga</option>
              </optgroup>

                           <optgroup label ="Niassa">
              <option value="">Selecione o Distrito</option>
              <option value="Cuamba">Cuamba</option>
              <option value="Lago">Lago</option>
              <option value="Lichinga">Lichinga</option>
              <option value="Majune">Majune</option>
              <option value="Mandimba">Mandimba</option>
              <option value="Marrupa">Marrupa</option>
              <option value="Maúa">Maúa</option>
              <option value="Mavago">Mavago</option>
              <option value="Mecanhelas">Mecanhelas</option>
              <option value="Mecula">Mecula</option>
              <option value="Metarica">Metarica</option>
              <option value="Muembe">Muembe</option>
              <option value="Ngauma">Ngauma</option>
              <option value="Nipepe">Nipepe</option>
              <option value="Sanga">Sanga</option>
              </optgroup>
            </select>
          `;
          distritoContainer.classList.add('active');
          
          // Adicionar listener para bairros
          document.getElementById('distrito').addEventListener('change', function() {
            const bairroContainer = document.getElementById('bairro-container');
            bairroContainer.innerHTML = `
              <label for="bairro">Bairro *</label>
              <select id="bairro" name="bairro" required>
                <option value="">Selecione o Bairro</option>
                <option value="Bairro 1">Bairro 1</option>
                <option value="Bairro 2">Bairro 2</option>
                <option value="Bairro 3">Bairro 3</option>
              </select>
            `;
            bairroContainer.classList.add('active');
          });
        });
      } else {
        provinciaContainer.innerHTML = '';
        provinciaContainer.classList.remove('active');
        document.getElementById('distrito-container').innerHTML = '';
        document.getElementById('distrito-container').classList.remove('active');
        document.getElementById('bairro-container').innerHTML = '';
        document.getElementById('bairro-container').classList.remove('active');
      }
    });
  }
});