        </main>

           <head>
    <!-- Outras tags meta -->
    <link rel="stylesheet" href="../css/global.css">
    <link rel="stylesheet" href="../css/rodape.css"> <!-- Para contato.php -->
</head>

    <footer class="main-footer">
        <div class="container">
            <div class="footer-grid">
                <div class="footer-col">
                    <h3>Sobre Nós</h3>
                    <p>Sistema de Gestão de Estoque e Vendas desenvolvido para otimizar processos empresariais.</p>
                    <div class="social-links">
                        <a href="#"><i class="fab fa-facebook"></i></a>
                        <a href="#"><i class="fab fa-twitter"></i></a>
                        <a href="#"><i class="fab fa-instagram"></i></a>
                        <a href="#"><i class="fab fa-linkedin"></i></a>
                    </div>
                </div>
                
                <div class="footer-col">
                    <h3>Links Úteis</h3>
                    <ul>
                        <li><a href="index00.php">Início</a></li>
                        <li><a href="produtos.php">Produtos</a></li>
                        <li><a href="contato.php">Contato</a></li>
                        <li><a href="sobre.php">Sobre</a></li>
                        <li><a href="termos.php">Termos de Uso</a></li>
                    </ul>
                </div>
                
                <div class="footer-col">
                    <h3>Suporte</h3>
                    <ul>
                        <li><a href="faq.php">FAQ</a></li>
                        <li><a href="ajuda.php">Ajuda</a></li>
                        <li><a href="contato.php">Contato Técnico</a></li>
                    </ul>
                </div>
                
                <div class="footer-col">
                    <h3>Contato</h3>
                    <ul class="contact-info">
                        <li><i class="fas fa-map-marker-alt"></i> Av. Exemplo, 1234 - Cidade</li>
                        <li><i class="fas fa-phone"></i> (00) 1234-5678</li>
                        <li><i class="fas fa-envelope"></i> contato@sistemaestoque.com</li>
                    </ul>
                </div>
            </div>
            
            <div class="footer-bottom">
                <p>&copy; <?= date('Y') ?> Sistema de Gestão de Estoque. Todos os direitos reservados.</p>
                <div class="footer-links">
                    <a href="politica-privacidade.php">Política de Privacidade</a>
                    <a href="termos.php">Termos de Serviço</a>
                </div>
            </div>
        </div>
    </footer>

    <script src="js/main.js"></script>
    <script>
        // Menu mobile
        $(document).ready(function() {
            $('.mobile-menu-btn').click(function() {
                $('.mobile-menu').toggleClass('active');
            });
            
            // Dropdown do usuário
            $('.dropdown-btn').click(function(e) {
                e.stopPropagation();
                $(this).siblings('.dropdown-content').toggleClass('show');
            });
            
            // Fechar dropdown ao clicar fora
            $(document).click(function() {
                $('.dropdown-content').removeClass('show');
            });
        });
    </script>
</body>
</html>