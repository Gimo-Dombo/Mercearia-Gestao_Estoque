<?php
require 'db.php';
require 'auth.php';

// Redirecionar se já estiver logado
if (isset($_SESSION['usuario_id'])) {
    redirecionarPorNivel();
}

$erroLogin = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $emailOuUsuario = $mysqli->real_escape_string($_POST['emailOuUsuario']);
    $senha = $_POST['senha'];

    $query = "SELECT id, nome, email, senha, nivel_acesso FROM usuarios 
              WHERE (email = '$emailOuUsuario' OR username = '$emailOuUsuario') AND ativo = 1";
    $result = $mysqli->query($query);

    if ($result && $result->num_rows === 1) {
        $usuario = $result->fetch_assoc();
        
        if (password_verify($senha, $usuario['senha'])) {
            $_SESSION['usuario_id'] = $usuario['id'];
            $_SESSION['nome'] = $usuario['nome'];
            $_SESSION['email'] = $usuario['email'];
            $_SESSION['nivel_acesso'] = $usuario['nivel_acesso'];
            
            redirecionarPorNivel();
        } else {
            $erroLogin = "Senha incorreta!";
        }
    } else {
        $erroLogin = "Usuário não encontrado ou inativo!";
    }
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">
    <link rel="stylesheet" href="css/style3.css">
     <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <div class="login-container">
        <h1>Login</h1>
        <?php if ($erroLogin): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($erroLogin) ?></div>
        <?php endif; ?>
        <form method="POST">
            <input type="text" name="emailOuUsuario" placeholder="Email ou Usuário" required>
            <input type="password" name="senha" placeholder="Senha" required>
            <button type="submit" name="login">Entrar</button>
        </form>
    </div>

     <script>
        const container = document.getElementById('login-form');
        const signupLink = document.getElementById('signup-link');
        const signinLink = document.getElementById('signin-link');
        const toggleBtn = document.getElementById('toggle-btn');
        
        // Animações ao alternar entre login e cadastro
        signupLink.addEventListener('click', () => {
            container.classList.add('active');
            animateFormElements('signup-form');
        });
        
        signinLink.addEventListener('click', () => {
            container.classList.remove('active');
            animateFormElements('signin-form');
        });
        
        toggleBtn.addEventListener('click', () => {
            const isActive = container.classList.toggle('active');
            const formType = isActive ? 'signup-form' : 'signin-form';
            animateFormElements(formType);
        });
        
        function animateFormElements(formType) {
            const form = document.querySelector(`.${formType}`);
            const elements = form.querySelectorAll('input, select, button, .link');
            
            elements.forEach((el, index) => {
                setTimeout(() => {
                    el.classList.add('animate__animated', 'animate__fadeIn');
                    el.style.animationDelay = `${index * 0.1}s`;
                    
                    // Remove a classe após a animação para poder reutilizar
                    setTimeout(() => {
                        el.classList.remove('animate__animated', 'animate__fadeIn');
                        el.style.animationDelay = '';
                    }, 1000);
                }, 50);
            });
        }
        
        // Verificar se há mensagem de sucesso no cadastro e mostrar o formulário de login
        <?php if(isset($sucessoCadastro)): ?>
            setTimeout(() => {
                container.classList.add('active');
                animateFormElements('signin-form');
            }, 1000);
        <?php endif; ?>
        
        // Lógica para os selects dinâmicos
        const paisSelect = document.getElementById('pais');
        const provinciaContainer = document.getElementById('provinciaContainer');
        const distritoContainer = document.getElementById('distritoContainer');
        const bairroContainer = document.getElementById('bairroContainer');
        const distritoSelect = document.getElementById('distrito');
        const bairroSelect = document.getElementById('bairro');
        
        // Dados fictícios - substitua pelos dados reais do seu banco de dados
        const distritosPorProvincia = <?php echo json_encode($distritosPorProvincia); ?>;
        const bairrosPorDistrito = <?php echo json_encode($bairrosPorDistrito); ?>;
        
        paisSelect.addEventListener('change', function() {
            if (this.value === 'Moçambique') {
                provinciaContainer.classList.add('show');
                
                // Adiciona evento para os radios de província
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
                distritoSelect.disabled = true;
                bairroSelect.disabled = true;
            }
        });
        
        function updateDistritos(provincia) {
            distritoContainer.classList.add('show');
            distritoSelect.disabled = false;
            distritoSelect.innerHTML = '<option value="">Selecione o Distrito</option>';
            
            if (distritosPorProvincia[provincia]) {
                distritosPorProvincia[provincia].forEach(distrito => {
                    const option = document.createElement('option');
                    option.value = distrito;
                    option.textContent = distrito;
                    distritoSelect.appendChild(option);
                });
            }
            
            // Limpa os bairros quando muda o distrito
            bairroContainer.classList.remove('show');
            bairroSelect.disabled = true;
            bairroSelect.innerHTML = '<option value="">Selecione o Bairro</option>';
            
            // Adiciona evento para o select de distrito
            distritoSelect.addEventListener('change', function() {
                if (this.value) {
                    updateBairros(this.value);
                }
            });
        }
        
        function updateBairros(distrito) {
            bairroContainer.classList.add('show');
            bairroSelect.disabled = false;
            bairroSelect.innerHTML = '<option value="">Selecione o Bairro</option>';
            
            if (bairrosPorDistrito[distrito]) {
                bairrosPorDistrito[distrito].forEach(bairro => {
                    const option = document.createElement('option');
                    option.value = bairro;
                    option.textContent = bairro;
                    bairroSelect.appendChild(option);
                });
            }
        }
        
        // Efeito de hover nos cards de província
        document.addEventListener('DOMContentLoaded', function() {
            const provinciaRadios = document.querySelectorAll('input[name="provincia"]');
            
            provinciaRadios.forEach(radio => {
                const label = document.querySelector(`label[for="${radio.id}"]`);
                
                label.style.display = 'inline-block';
                label.style.padding = '8px 15px';
                label.style.margin = '5px';
                label.style.borderRadius = '20px';
                label.style.backgroundColor = '#f0f8ff';
                label.style.cursor = 'pointer';
                label.style.transition = 'all 0.3s ease';
                
                label.addEventListener('mouseenter', function() {
                    this.style.backgroundColor = '#d4e6ff';
                    this.style.transform = 'translateY(-3px)';
                    this.style.boxShadow = '0 5px 15px rgba(0,0,0,0.1)';
                });
                
                label.addEventListener('mouseleave', function() {
                    if (!radio.checked) {
                        this.style.backgroundColor = '#f0f8ff';
                    }
                    this.style.transform = '';
                    this.style.boxShadow = '';
                });
                
                radio.addEventListener('change', function() {
                    // Remove o destaque de todos os labels
                    provinciaRadios.forEach(r => {
                        const lbl = document.querySelector(`label[for="${r.id}"]`);
                        lbl.style.backgroundColor = '#f0f8ff';
                    });
                    
                    // Destaca o label selecionado
                    if (this.checked) {
                        label.style.backgroundColor = '#1e90ff';
                        label.style.color = 'white';
                    }
                });
            });
        });
    </script>
</body>
</html>