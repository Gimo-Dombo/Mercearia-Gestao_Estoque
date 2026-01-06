<?php include 'includes/cabecalho.php'; ?>

<head>
    <!-- Outras tags meta -->
    <link rel="stylesheet" href="css/global.css">
    <link rel="stylesheet" href="css/contato.css"> <!-- Para contato.php -->
    <link rel="stylesheet" href="css/cabecalho1.css">
    <link rel="stylesheet" href="css/rodape.css">
</head>

<main class="container">
    <h1>Contato</h1>
    
    <div class="contact-container">
        <div class="contact-info">
            <h2>Informações de Contato</h2>
            <ul>
                <li><i class="fas fa-map-marker-alt"></i> Matola-Muhalaze</li>
                <li><i class="fas fa-phone"></i> 848860487</li>
                <li><i class="fas fa-envelope"></i> dombo1gimo@gmail.com</li>
            </ul>
            
            <div class="social-media">
                <h3>Redes Sociais</h3>
                <a href="https://facebook.com/gimodombo" target="_blank"><i class="fab fa-facebook"></i></a>
                <a href="https://linkedin.com/in/gimodombo" target="_blank"><i class="fab fa-linkedin"></i></a>
                <a href="https://instagram.com/gimodombo" target="_blank"><i class="fab fa-instagram"></i></a>
            </div>
        </div>
        
        <div class="contact-form">
            <h2>Envie-nos uma Mensagem</h2>
            <form action="enviar_contato.php" method="POST">
                <div class="form-group">
                    <label for="nome">Nome:</label>
                    <input type="text" id="nome" name="nome" required>
                </div>
                
                <div class="form-group">
                    <label for="email">E-mail:</label>
                    <input type="email" id="email" name="email" required>
                </div>
                
                <div class="form-group">
                    <label for="assunto">Assunto:</label>
                    <input type="text" id="assunto" name="assunto" required>
                </div>
                
                <div class="form-group">
                    <label for="mensagem">Mensagem:</label>
                    <textarea id="mensagem" name="mensagem" rows="5" required></textarea>
                </div>
                
                <button type="submit" class="btn">Enviar Mensagem</button>
            </form>
        </div>
    </div>
</main>

<?php include 'includes/rodape.php'; ?>