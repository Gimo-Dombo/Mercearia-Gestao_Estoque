<?php
require_once 'db.php';
session_start();
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mercearia - Exibição de Produtos</title>
    <link rel="stylesheet" href="css/index02a.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>
<body>
    <div class="container">
        <header>
            <h1>Mercearia Dombo </h1>
            <div class="modes">
                <button id="fullscreen-mode">Modo Tela Cheia</button>
                <button id="grid-mode">Modo Grade</button>
                <button id="mixed-mode">Modo Misto</button>
            </div>
        </header>
        
        <main id="display-area">
            <!-- Os produtos serão carregados aqui via AJAX -->
        </main>
        
        <footer>
            <div class="clock" id="clock"></div>
            <div class="date" id="date"></div>
        </footer>
    </div>
    
    <script src="js/index02a.js"></script>
</body>
</html>