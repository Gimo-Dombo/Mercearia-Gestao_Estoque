document.addEventListener('DOMContentLoaded', function() {
    // Toggle password visibility
    const togglePasswordButtons = document.querySelectorAll('.toggle-password');
    togglePasswordButtons.forEach(button => {
        button.addEventListener('click', function() {
            const input = this.previousElementSibling;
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
    
    // Check password strength
    const passwordInput = document.getElementById('senha');
    if (passwordInput) {
        passwordInput.addEventListener('input', function() {
            const strengthBar = document.querySelector('.strength-bar');
            const strengthText = document.getElementById('password-strength-text');
            const password = this.value;
            let strength = 0;
            
            // Length
            if (password.length >= 8) strength++;
            
            // Contains numbers
            if (/\d/.test(password)) strength++;
            
            // Contains lowercase and uppercase
            if (/[a-z]/.test(password) && /[A-Z]/.test(password)) strength++;
            
            // Contains special chars
            if (/[^a-zA-Z0-9]/.test(password)) strength++;
            
            // Update UI
            strengthBar.parentElement.className = 'password-strength strength-' + strength;
            
            switch(strength) {
                case 0:
                    strengthText.textContent = 'Muito fraca';
                    break;
                case 1:
                    strengthText.textContent = 'Fraca';
                    break;
                case 2:
                    strengthText.textContent = 'Moderada';
                    break;
                case 3:
                    strengthText.textContent = 'Forte';
                    break;
                case 4:
                    strengthText.textContent = 'Muito forte';
                    break;
            }
        });
    }
    
    // Check password match
    const confirmPasswordInput = document.getElementById('confirmar_senha');
    if (confirmPasswordInput && passwordInput) {
        confirmPasswordInput.addEventListener('input', function() {
            const matchText = document.getElementById('password-match');
            if (this.value !== passwordInput.value) {
                matchText.textContent = 'As senhas não coincidem';
                matchText.style.color = 'var(--error-color)';
            } else {
                matchText.textContent = 'As senhas coincidem';
                matchText.style.color = 'var(--success-color)';
            }
        });
    }
    
    // Check username availability
    const usernameInput = document.getElementById('username');
    if (usernameInput) {
        usernameInput.addEventListener('blur', function() {
            const availabilityText = document.getElementById('username-availability');
            if (this.value.length < 3) {
                availabilityText.textContent = 'Mínimo 3 caracteres';
                availabilityText.style.color = 'var(--error-color)';
                return;
            }
            
            // Simulate AJAX request
            setTimeout(() => {
                // In a real app, you would make an AJAX request to check availability
                const takenUsernames = ['admin', 'user', 'test'];
                if (takenUsernames.includes(this.value.toLowerCase())) {
                    availabilityText.textContent = 'Nome de usuário indisponível';
                    availabilityText.style.color = 'var(--error-color)';
                } else {
                    availabilityText.textContent = 'Nome de usuário disponível';
                    availabilityText.style.color = 'var(--success-color)';
                }
            }, 500);
        });
    }
    
    // Check email availability
    const emailInput = document.getElementById('email');
    if (emailInput) {
        emailInput.addEventListener('blur', function() {
            const availabilityText = document.getElementById('email-availability');
            if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(this.value)) {
                availabilityText.textContent = 'E-mail inválido';
                availabilityText.style.color = 'var(--error-color)';
                return;
            }
            
            // Simulate AJAX request
            setTimeout(() => {
                // In a real app, you would make an AJAX request to check availability
                const takenEmails = ['admin@example.com', 'user@example.com'];
                if (takenEmails.includes(this.value.toLowerCase())) {
                    availabilityText.textContent = 'E-mail já cadastrado';
                    availabilityText.style.color = 'var(--error-color)';
                } else {
                    availabilityText.textContent = 'E-mail disponível';
                    availabilityText.style.color = 'var(--success-color)';
                }
            }, 500);
        });
    }
    
    // Dynamic location selects
    const paisSelect = document.getElementById('pais');
    const provinciaContainer = document.getElementById('provincia-container');
    const distritoContainer = document.getElementById('distrito-container');
    const bairroContainer = document.getElementById('bairro-container');
    
    if (paisSelect) {
        paisSelect.addEventListener('change', function() {
            if (this.value === 'Moçambique') {
                // Load provinces
                const provincias = {
                    'Sul': ['Maputo Cidade', 'Maputo Província', 'Gaza', 'Inhambane'],
                    'Centro': ['Sofala', 'Manica', 'Tete', 'Zambézia'],
                    'Norte': ['Nampula', 'Cabo Delgado', 'Niassa']
                };
                
                let html = '<div class="form-group"><label>Província</label>';
                
                for (const [region, provinces] of Object.entries(provincias)) {
                    html += `<div class="province-group"><h4>Zona ${region}</h4><div class="radio-group">`;
                    
                    provinces.forEach(province => {
                        const id = `prov_${province.replace(/\s+/g, '_')}`;
                        html += `
                            <input type="radio" name="provincia" id="${id}" value="${province}" class="radio-option">
                            <label for="${id}" class="radio-label">${province}</label>
                        `;
                    });
                    
                    html += '</div></div>';
                }
                
                html += '</div>';
                provinciaContainer.innerHTML = html;
                provinciaContainer.classList.add('show');
                
                // Add event listeners to province radios
                document.querySelectorAll('input[name="provincia"]').forEach(radio => {
                    radio.addEventListener('change', function() {
                        if (this.checked) {
                            updateDistritos(this.value);
                        }
                    });
                });
            } else {
                provinciaContainer.classList.remove('show');
                distritoContainer.classList.remove('show');
                bairroContainer.classList.remove('show');
            }
        });
    }
    
    function updateDistritos(provincia) {
        // In a real app, you would fetch this data from the server
        const distritosPorProvincia = {
            'Maputo Cidade': ['KaMpfumo', 'Nlhamankulu', 'KaMaxakeni', 'KaMavota', 'KaMubukwana', 'KaTembe', 'KaNyaka'],
            'Maputo Província': ['Boane', 'Magude', 'Manhiça', 'Marracuene', 'Matutuine', 'Moamba', 'Namaacha'],
            'Gaza': ['Bilene', 'Chibuto', 'Chicualacuala', 'Chigubo', 'Chókwè', 'Guijá', 'Mabalane', 'Manjacaze', 'Massangena', 'Massingir', 'Xai-Xai'],
            'Inhambane': ['Funhalouro', 'Govuro', 'Homoine', 'Inharrime', 'Inhassoro', 'Jangamo', 'Mabote', 'Massinga', 'Morrumbene', 'Panda', 'Vilankulo', 'Zavala'],
            'Sofala': ['Beira', 'Búzi', 'Caia', 'Chemba', 'Cheringoma', 'Chibabava', 'Dondo', 'Gorongosa', 'Machanga', 'Maringué', 'Marromeu', 'Muanza', 'Nhamatanda'],
            'Manica': ['Bárue', 'Gondola', 'Guro', 'Machaze', 'Macossa', 'Manica', 'Mossurize', 'Sussundenga', 'Tambara', 'Vanduzi'],
            'Tete': ['Angónia', 'Cahora-Bassa', 'Changara', 'Chifunde', 'Chiuta', 'Macanga', 'Magoé', 'Marávia', 'Moatize', 'Mutarara', 'Tete', 'Zumbo'],
            'Zambézia': ['Alto Molócue', 'Chinde', 'Gilé', 'Gurué', 'Ile', 'Inhassunge', 'Luabo', 'Lugela', 'Maganja da Costa', 'Milange', 'Mocuba', 'Mopeia', 'Morrumbala', 'Namacurra', 'Namarroi', 'Nicoadala', 'Pebane', 'Quelimane'],
            'Nampula': ['Angoche', 'Eráti', 'Ilha de Moçambique', 'Lalaua', 'Larde', 'Liúpo', 'Malema', 'Meconta', 'Mecubúri', 'Memba', 'Mogincual', 'Mogovolas', 'Moma', 'Monapo', 'Mossuril', 'Muecate', 'Murrupula', 'Nacala-a-Velha', 'Nacala-Porto', 'Nampula', 'Rapale', 'Ribáuè'],
            'Cabo Delgado': ['Ancuabe', 'Balama', 'Chiúre', 'Ibo', 'Macomia', 'Mecúfi', 'Meluco', 'Mocímboa da Praia', 'Montepuez', 'Mueda', 'Muidumbe', 'Namuno', 'Nangade', 'Palma', 'Pemba', 'Quissanga'],
            'Niassa': ['Cuamba', 'Lago', 'Lichinga', 'Majune', 'Mandimba', 'Marrupa', 'Maúa', 'Mavago', 'Mecanhelas', 'Mecula', 'Metarica', 'Muembe', 'Ngauma', 'Nipepe', 'Sanga']
        };
        
        const distritos = distritosPorProvincia[provincia] || [];
        
        let html = '<div class="form-group"><label for="distrito">Distrito</label><select id="distrito" name="distrito" class="form-control">';
        html += '<option value="">Selecione o Distrito</option>';
        
        distritos.forEach(distrito => {
            html += `<option value="${distrito}">${distrito}</option>`;
        });
        
        html += '</select></div>';
        distritoContainer.innerHTML = html;
        distritoContainer.classList.add('show');
        bairroContainer.classList.remove('show');
        
        // Add event listener to distrito select
        const distritoSelect = document.getElementById('distrito');
        if (distritoSelect) {
            distritoSelect.addEventListener('change', function() {
                if (this.value) {
                    updateBairros(this.value);
                }
            });
        }
    }
    
    function updateBairros(distrito) {
        // In a real app, you would fetch this data from the server
        const bairrosPorDistrito = {
            'KaMpfumo': ['Central', 'Alto Maé', 'Malhangalene', 'Polana', 'Coop'],
            'Nlhamankulu': ['Minkadjuine', 'Urbanização', 'Museu', 'Malanga', 'Chamanculo'],
            'KaMaxakeni': ['Maxaquene A', 'Maxaquene B', 'Maxaquene C', 'Maxaquene D', 'Polana Caniço', 'Polana Caniço A', 'Polana Caniço B', 'Mavalane'],
            'KaMavota': ['Mahotas', 'Ferroviário', 'Laulane', 'Hulene'],
            'KaMubukwana': ['Magoanine B', 'Magoanine A', 'Magoanine C', 'CMC'],
            'KaTembe': ['Katembe', 'Elisa', 'Salamanga'],
            'KaNyaka': ['Nyaca'],
            'Boane': ['Boane Vila', 'Matola Rio', 'Tchumene', 'Mahanhane'],
            'Magude': ['Magude Sede', 'Mapulanguene', 'Motaze', 'Panjane'],
            'Manhiça': ['Manhiça Vila', 'Ilha Josina Machel', 'Xinavane', 'Calanga'],
            'Marracuene': ['Marracuene Vila', 'Machubo', 'Muntanhane', 'Chiluane'],
            'Matutuine': ['Bela Vista', 'Catuane', 'Zitundo', 'Machangulo'],
            'Moamba': ['Moamba Vila', 'Pessene', 'Sabie', 'Namaacha'],
            'Namaacha': ['Namaacha Vila', 'Changalane', 'Lissemate', 'Matsinho']
        };
        
        const bairros = bairrosPorDistrito[distrito] || [];
        
        let html = '<div class="form-group"><label for="bairro">Bairro</label><select id="bairro" name="bairro" class="form-control">';
        html += '<option value="">Selecione o Bairro</option>';
        
        bairros.forEach(bairro => {
            html += `<option value="${bairro}">${bairro}</option>`;
        });
        
        html += '</select></div>';
        bairroContainer.innerHTML = html;
        bairroContainer.classList.add('show');
    }
    
    // Preview profile picture
    const fotoPerfilInput = document.getElementById('foto_perfil');
    if (fotoPerfilInput) {
        fotoPerfilInput.addEventListener('change', function() {
            const file = this.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    // Create preview if it doesn't exist
                    let preview = document.getElementById('foto-preview');
                    if (!preview) {
                        preview = document.createElement('div');
                        preview.id = 'foto-preview';
                        preview.style.marginTop = '10px';
                        fotoPerfilInput.parentNode.appendChild(preview);
                    }
                    
                    preview.innerHTML = `
                        <img src="${e.target.result}" style="max-width: 100px; max-height: 100px; border-radius: 50%; border: 2px solid var(--primary-color);">
                        <button type="button" id="remove-foto" style="background: var(--error-color); color: white; border: none; border-radius: 50%; width: 25px; height: 25px; margin-left: 5px; cursor: pointer;">×</button>
                    `;
                    
                    // Add event to remove button
                    document.getElementById('remove-foto').addEventListener('click', function() {
                        fotoPerfilInput.value = '';
                        preview.innerHTML = '';
                    });
                }
                reader.readAsDataURL(file);
            }
        });
    }
    
    // Form validation
    const forms = document.querySelectorAll('.auth-form');
    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            let valid = true;
            
            // Check required fields
            const requiredInputs = this.querySelectorAll('[required]');
            requiredInputs.forEach(input => {
                if (!input.value.trim()) {
                    input.style.borderColor = 'var(--error-color)';
                    valid = false;
                    
                    // Add error message if not exists
                    if (!input.nextElementSibling || !input.nextElementSibling.classList.contains('error-message')) {
                        const error = document.createElement('small');
                        error.className = 'error-message';
                        error.style.color = 'var(--error-color)';
                        error.textContent = 'Este campo é obrigatório';
                        input.parentNode.insertBefore(error, input.nextSibling);
                    }
                } else {
                    input.style.borderColor = '';
                    const error = input.nextElementSibling;
                    if (error && error.classList.contains('error-message')) {
                        error.remove();
                    }
                }
            });
            
            // Check terms checkbox
            const termos = this.querySelector('#termos');
            if (termos && !termos.checked) {
                termos.parentNode.style.color = 'var(--error-color)';
                valid = false;
                
                if (!termos.nextElementSibling || !termos.nextElementSibling.classList.contains('error-message')) {
                    const error = document.createElement('small');
                    error.className = 'error-message';
                    error.style.color = 'var(--error-color)';
                    error.textContent = 'Você deve aceitar os termos';
                    termos.parentNode.appendChild(error);
                }
            } else if (termos) {
                termos.parentNode.style.color = '';
                const error = termos.parentNode.querySelector('.error-message');
                if (error) error.remove();
            }
            
            if (!valid) {
                e.preventDefault();
                
                // Scroll to first error
                const firstError = this.querySelector('.error-message');
                if (firstError) {
                    firstError.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
            }
        });
    });
});