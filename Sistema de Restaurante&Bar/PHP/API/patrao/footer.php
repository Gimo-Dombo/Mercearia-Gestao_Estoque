        </div> <!-- Fecha content-wrapper -->
        
        <!-- Footer -->
        <footer class="main-footer">
            <div class="footer-left">
                <p>&copy; <?= date('Y') ?> RestauranteSys. Todos os direitos reservados.</p>
            </div>
            
            <div class="footer-right">
                <nav class="footer-nav">
                    <a href="sobre.php">Sobre</a>
                    <a href="termos.php">Termos</a>
                    <a href="privacidade.php">Privacidade</a>
                    <a href="contato.php">Contato</a>
                    <a href="ajuda.php">Ajuda</a>
                </nav>
                
                <div class="social-links">
                    <a href="#" class="social-link"><i class="fab fa-facebook-f"></i></a>
                    <a href="#" class="social-link"><i class="fab fa-instagram"></i></a>
                    <a href="#" class="social-link"><i class="fab fa-twitter"></i></a>
                </div>
            </div>
        </footer>
    </div> <!-- Fecha container principal iniciado no header -->
    
    <!-- Modal Genérico -->
    <div id="genericModal" class="modal">
        <div class="modal-content">
            <span class="close-modal">&times;</span>
            <div class="modal-body" id="modalBody">
                <!-- Conteúdo será inserido via JavaScript -->
            </div>
        </div>
    </div>
    
    <!-- JavaScript Principal -->
    <script src="./../../js/patrao.js"></script>
    
    <!-- JavaScript Específico da Página -->
    <?php if (isset($pageJS)): ?>
    <script src="js/<?= $pageJS ?>"></script>
    <?php endif; ?>
    
    <!-- Scripts Adicionais -->
    <?php if (isset($additionalJS)): ?>
    <?php foreach ($additionalJS as $jsFile): ?>
    <script src="js/<?= $jsFile ?>"></script>
    <?php endforeach; ?>
    <?php endif; ?>
    
    <!-- Inicialização de Scripts -->
    <script>
        // Inicializa tooltips
        $(function () {
            $('[data-toggle="tooltip"]').tooltip()
        });
        
        // Ativa popovers
        $(function () {
            $('[data-toggle="popover"]').popover()
        });
        
        // Fecha popovers ao clicar fora
        $('body').on('click', function (e) {
            if ($(e.target).data('toggle') !== 'popover'
                && $(e.target).parents('[data-toggle="popover"]').length === 0
                && $(e.target).parents('.popover.in').length === 0) { 
                $('[data-toggle="popover"]').popover('hide');
            }
        });
        
        // Tema escuro
        const themeToggle = document.getElementById('themeToggle');
        if (themeToggle) {
            themeToggle.addEventListener('change', function() {
                document.body.classList.toggle('dark-mode', this.checked);
                localStorage.setItem('darkMode', this.checked);
                
                // Atualiza via AJAX a preferência do usuário
                fetch('api/update-theme.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({ darkMode: this.checked }),
                });
            });
            
            // Carrega preferência salva
            if (localStorage.getItem('darkMode') === 'true') {
                document.body.classList.add('dark-mode');
                themeToggle.checked = true;
            }
        }
    </script>
</body>
</html>