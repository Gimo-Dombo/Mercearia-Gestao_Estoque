document.addEventListener('DOMContentLoaded', function() {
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
    
    // Gaza
    'Bilene': ['Bilene Sede', 'Macia', 'Messano', 'Praia do Bilene', 'Chissano'],
    'Chibuto': ['Chibuto Sede', 'Godide', 'Lionde', 'Malehice', 'Chaimite'],
    'Chicualacuala': ['Chicualacuala Sede', 'Mapai', 'Pafuri', 'Mabalane', 'Canicado'],
    'Chigubo': ['Chigubo Sede', 'Ntlavane', 'Mubangoene', 'Chigubo', 'Muzamane'],
    'Chókwè': ['Chókwè Sede', 'Lionde', 'Macarretane', 'Xilembene', 'Guijá'],
    'Guijá': ['Guijá Sede', 'Canicado', 'Chivonguene', 'Nalazi', 'Chigubo'],
    'Mabalane': ['Mabalane Sede', 'Combomune', 'Ngala', 'Ntlavane', 'Chicualacuala'],
    'Manjacaze': ['Manjacaze Sede', 'Chibabel', 'Chidenguele', 'Chizumbane', 'Xilembene'],
    'Massangena': ['Massangena Sede', 'Chitobe', 'Mpai', 'Chigubo', 'Ntlavane'],
    'Massingir': ['Massingir Sede', 'Mavodze', 'Chissano', 'Canicado', 'Macarretane'],
    'Xai-Xai': ['Xai-Xai Sede', 'Chongoene', 'Praia do Xai-Xai', 'Zongoene', 'Chidenguele'],
    
    // Inhambane
    'Funhalouro': ['Funhalouro Sede', 'Tome', 'Dindela', 'Mangue', 'Nhanombe'],
    'Govuro': ['Govuro Sede', 'Save', 'Nhachengue', 'Bandua', 'Dindela'],
    'Homoine': ['Homoine Sede', 'Panda', 'Inharrime', 'Zimane', 'Mocumbi'],
    'Inharrime': ['Inharrime Sede', 'Nhamacoa', 'Mocumbi', 'Zimane', 'Panda'],
    'Inhassoro': ['Inhassoro Sede', 'Bazaruto', 'Vilanculos', 'Mucovo', 'Pambarra'],
    'Jangamo': ['Jangamo Sede', 'Nhachengue', 'Mocumbi', 'Zimane', 'Panda'],
    'Mabote': ['Mabote Sede', 'Zimane', 'Nhachengue', 'Save', 'Bandua'],
    'Massinga': ['Massinga Sede', 'Chicomo', 'Zimane', 'Nhachengue', 'Save'],
    'Morrumbene': ['Morrumbene Sede', 'Chicomo', 'Zimane', 'Nhachengue', 'Save'],
    'Panda': ['Panda Sede', 'Zimane', 'Nhachengue', 'Save', 'Bandua'],
    'Vilankulo': ['Vilankulo Sede', 'Bazaruto', 'Mucovo', 'Pambarra', 'Chicomo'],
    'Zavala': ['Zavala Sede', 'Quissico', 'Chicomo', 'Zimane', 'Nhachengue'],
    
    // Sofala
    'Beira': ['Macuti', 'Munhava', 'Matacuane', 'Pontagêa', 'Esturro', 'Maquinino', 'Inhamízua'],
    'Búzi': ['Búzi Sede', 'Estaquinha', 'Bandua', 'Nhampoca', 'Guara-Guara'],
    'Caia': ['Caia Sede', 'Murraça', 'Sena', 'Chupanga', 'Muanza'],
    'Chemba': ['Chemba Sede', 'Chiramba', 'Murraça', 'Nhampoca', 'Bandua'],
    'Cheringoma': ['Cheringoma Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Chibabava': ['Chibabava Sede', 'Goonda', 'Nhampoca', 'Bandua', 'Guara-Guara'],
    'Dondo': ['Dondo Sede', 'Mafambisse', 'Nhampoca', 'Bandua', 'Guara-Guara'],
    'Gorongosa': ['Gorongosa Sede', 'Vanduzi', 'Nhampoca', 'Bandua', 'Guara-Guara'],
    'Machanga': ['Machanga Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Maringué': ['Maringué Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Marromeu': ['Marromeu Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Muanza': ['Muanza Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Nhamatanda': ['Nhamatanda Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    
    // Manica
    'Bárue': ['Bárue Sede', 'Bandua', 'Nhampoca', 'Guara-Guara', 'Estaquinha'],
    'Gondola': ['Gondola Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Guro': ['Guro Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Machaze': ['Machaze Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Macossa': ['Macossa Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Manica': ['Manica Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Mossurize': ['Mossurize Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Sussundenga': ['Sussundenga Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Tambara': ['Tambara Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Vanduzi': ['Vanduzi Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    
    // Tete
    'Angónia': ['Angónia Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Cahora-Bassa': ['Cahora-Bassa Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Changara': ['Changara Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Chifunde': ['Chifunde Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Chiuta': ['Chiuta Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Macanga': ['Macanga Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Magoé': ['Magoé Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Marávia': ['Marávia Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Moatize': ['Moatize Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Mutarara': ['Mutarara Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Tete': ['Tete Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Zumbo': ['Zumbo Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    
    // Zambézia
    'Alto Molócue': ['Alto Molócue Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Chinde': ['Chinde Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Gilé': ['Gilé Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Gurué': ['Gurué Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Ile': ['Ile Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Inhassunge': ['Inhassunge Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Luabo': ['Luabo Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Lugela': ['Lugela Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Maganja da Costa': ['Maganja da Costa Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Milange': ['Milange Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Mocuba': ['Mocuba Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Mopeia': ['Mopeia Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Morrumbala': ['Morrumbala Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Namacurra': ['Namacurra Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Namarroi': ['Namarroi Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Nicoadala': ['Nicoadala Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Pebane': ['Pebane Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Quelimane': ['Quelimane Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    
    // Nampula
    'Angoche': ['Angoche Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Eráti': ['Eráti Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Ilha de Moçambique': ['Ilha de Moçambique Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Lalaua': ['Lalaua Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Larde': ['Larde Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Liúpo': ['Liúpo Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Malema': ['Malema Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Meconta': ['Meconta Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Mecubúri': ['Mecubúri Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Memba': ['Memba Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Mogincual': ['Mogincual Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Mogovolas': ['Mogovolas Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Moma': ['Moma Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Monapo': ['Monapo Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Mossuril': ['Mossuril Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Muecate': ['Muecate Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Murrupula': ['Murrupula Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Nacala-a-Velha': ['Nacala-a-Velha Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Nacala-Porto': ['Nacala-Porto Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Nampula': ['Nampula Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Rapale': ['Rapale Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Ribáuè': ['Ribáuè Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    
    // Cabo Delgado
    'Ancuabe': ['Ancuabe Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Balama': ['Balama Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Chiúre': ['Chiúre Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Ibo': ['Ibo Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Macomia': ['Macomia Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Mecúfi': ['Mecúfi Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Meluco': ['Meluco Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Mocímboa da Praia': ['Mocímboa da Praia Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Montepuez': ['Montepuez Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Mueda': ['Mueda Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Muidumbe': ['Muidumbe Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Namuno': ['Namuno Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Nangade': ['Nangade Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Palma': ['Palma Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Pemba': ['Pemba Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Quissanga': ['Quissanga Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    
    // Niassa
    'Cuamba': ['Cuamba Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Lago': ['Lago Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Lichinga': ['Lichinga Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Majune': ['Majune Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Mandimba': ['Mandimba Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Marrupa': ['Marrupa Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Maúa': ['Maúa Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Mavago': ['Mavago Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Mecanhelas': ['Mecanhelas Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Mecula': ['Mecula Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Metarica': ['Metarica Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Muembe': ['Muembe Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Ngauma': ['Ngauma Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Nipepe': ['Nipepe Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha'],
    'Sanga': ['Sanga Sede', 'Nhampoca', 'Bandua', 'Guara-Guara', 'Estaquinha']
};

  // Função para mostrar bairros baseado no distrito selecionado
  function mostrarBairros(distrito) {
    const bairroContainer = document.getElementById('bairro-container');
    const bairroSelect = document.getElementById('bairro');
    
    // Limpa opções anteriores
    bairroSelect.innerHTML = '<option value="">Selecione o Bairro</option>';
    
    if (!distrito) {
      bairroContainer.classList.remove('active');
      return;
    }
    
    bairroContainer.classList.add('active');
    
    // Adiciona bairros ao select
    if (bairrosPorDistrito[distrito]) {
      bairrosPorDistrito[distrito].forEach(bairro => {
        const option = document.createElement('option');
        option.value = bairro;
        option.textContent = bairro;
        bairroSelect.appendChild(option);
      });
    } else {
      // Para distritos sem bairros definidos
      const option = document.createElement('option');
      option.value = 'N/A';
      option.textContent = 'Selecione o Distrito primeiro';
      bairroSelect.appendChild(option);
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
              <option value="">Selecione o Distrito</option>
              ${this.value === 'Maputo Cidade' ? `
                <optgroup label="Maputo Cidade">
                  <option value="KaMphumo">KaMphumo</option>
                  <option value="Nlhamankulu">Nlhamankulu</option>
                  <option value="KaMaxakeni">KaMaxakeni</option>
                  <option value="KaMavota">KaMavota</option>
                  <option value="KaMubukwana">KaMubukwana</option>
                  <option value="KaTembe">KaTembe</option>
                  <option value="KaNyaka">KaNyaka</option>
                </optgroup>
              ` : ''}
              
              ${this.value === 'Maputo Província' ? `
                <optgroup label="Maputo Província">
                  <option value="Boane">Boane</option>
                  <option value="Magude">Magude</option>
                  <option value="Manhiça">Manhiça</option>
                  <option value="Marracuene">Marracuene</option>
                  <option value="Matutuine">Matutuine</option>
                  <option value="Moamba">Moamba</option>
                  <option value="Namaacha">Namaacha</option>
                </optgroup>
              ` : ''}
              
              <!-- Adicione os outros grupos de opções para outras províncias aqui -->
            </select>
          `;
          distritoContainer.classList.add('active');
          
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
      }
    });
  }
});