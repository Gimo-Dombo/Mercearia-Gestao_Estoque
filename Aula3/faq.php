<?php include 'includes/cabecalho.php'; ?>

<head>
    <!-- Outras tags meta -->
    <link rel="stylesheet" href="css/global.css">
    <link rel="stylesheet" href="css/faq.css"> <!-- Para contato.php -->
    <link rel="stylesheet" href="css/cabecalho1.css">
    <link rel="stylesheet" href="css/rodape.css">
</head>

<main class="container">
    <h1>Perguntas Frequentes (FAQ)</h1>
    
    <div class="faq-container">
        <div class="faq-item">
            <button class="faq-question">Como redefinir minha senha?</button>
            <div class="faq-answer">
                <p>Na página de login, clique em "Esqueci minha senha" e siga as instruções enviadas para seu e-mail cadastrado.</p>
            </div>
        </div>
        
        <div class="faq-item">
            <button class="faq-question">Como atualizar informações da empresa?</button>
            <div class="faq-answer">
                <p>Acesse "Configurações > Empresa" para editar as informações cadastradas. Apenas usuários com permissão de administrador podem fazer alterações.</p>
            </div>
        </div>
        
        <div class="faq-item">
            <button class="faq-question">O sistema possui backup automático?</button>
            <div class="faq-answer">
                <p>Sim, o sistema realiza backups diários automaticamente. Você também pode gerar backups manuais em "Configurações > Backup".</p>
            </div>
        </div>
        
        <div class="faq-item">
            <button class="faq-question">Como adicionar novos usuários?</button>
            <div class="faq-answer">
                <p>Administradores podem adicionar usuários em "Configurações > Usuários". Cada usuário receberá um e-mail com instruções para ativar sua conta.</p>
            </div>
        </div>
    </div>
</main>

<script>
    // Script para mostrar/esconder respostas do FAQ
    document.querySelectorAll('.faq-question').forEach(question => {
        question.addEventListener('click', () => {
            const answer = question.nextElementSibling;
            answer.style.display = answer.style.display === 'block' ? 'none' : 'block';
            question.classList.toggle('active');
        });
    });
</script>

<?php include 'includes/rodape.php'; ?>