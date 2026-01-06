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
                    <?php
                    // Carrega as informações da empresa
                    $configEmpresa = [];
                    if (file_exists('config/empresa_config.json')) {
                        $configEmpresa = json_decode(file_get_contents('config/empresa_config.json'), true);
                    }
                    ?>
                    <p><?= $configEmpresa['sobre'] ?? 'Sistema de Gestão de Estoque e Vendas desenvolvido para otimizar processos empresariais.' ?></p>
                    <div class="social-links">
                        <a href="https://facebook.com/gimodombo" target="_blank"><i class="fab fa-facebook"></i></a>
                        <a href="#"><i class="fab fa-twitter"></i></a>
                        <a href="https://instagram.com/gimodombo" target="_blank"><i class="fab fa-instagram"></i></a>
                        <a href="https://linkedin.com/in/gimodombo" target="_blank"><i class="fab fa-linkedin"></i></a>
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
                        <li><i class="fas fa-map-marker-alt"></i> <?= $configEmpresa['endereco'] ?? 'Matola-Muhalaze' ?></li>
                        <li><i class="fas fa-phone"></i> <?= $configEmpresa['telefone'] ?? '848860487' ?></li>
                        <li><i class="fas fa-envelope"></i> <?= $configEmpresa['email'] ?? 'dombo1gimo@gmail.com' ?></li>
                    </ul>
                </div>
            </div>
            
            <div class="footer-bottom">
                <p>&copy; <?= date('Y') ?> <?= $configEmpresa['nome'] ?? 'Sistema de Gestão de Estoque' ?>. Todos os direitos reservados.</p>
                <div class="footer-links">
                    <a href="politica-privacidade.php">Política de Privacidade</a>
                    <a href="/termos.php">Termos de Serviço</a>
                </div>
            </div>
        </div>
    </footer>

    <!-- Scripts -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="../js/main.js"></script>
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
            
            // FAQ functionality
            $('.faq-question').click(function() {
                $(this).toggleClass('active');
                $(this).next('.faq-answer').slideToggle();
            });
        });
        
        // Função para exibir mensagens de sucesso/erro
        function showMessage(type, message) {
            const alertDiv = $('<div>').addClass(`alert alert-${type}`).text(message);
            $('main.container').prepend(alertDiv);
            setTimeout(() => alertDiv.fadeOut(), 5000);
        }
        
        // Verifica se há mensagem na URL
        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.has('success')) {
            showMessage('success', 'Operação realizada com sucesso!');
        }
        if (urlParams.has('error')) {
            showMessage('danger', urlParams.get('error'));
        }
    </script>
</body>
</html>